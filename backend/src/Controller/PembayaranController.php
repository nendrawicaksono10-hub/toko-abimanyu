<?php
namespace App\Controller;

use App\Core\AksesPesanan;
use App\Core\Config;
use App\Core\ErrorHandler;
use App\Core\ImageUploader;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Entity\Pembayaran;
use App\Entity\Pesanan;
use App\Repository\DetailPesananRepository;
use App\Repository\PembayaranRepository;
use App\Repository\PesananRepository;

/**
 * PembayaranController (Progres Sprint 4: PBI-28, PBI-29, PBI-30, PBI-55).
 * Halaman instruksi pembayaran, batas waktu 24 jam, unggah bukti, dan riwayat pembayaran pelanggan.
 */
class PembayaranController
{
    private PembayaranRepository $pembayaranRepo;
    private PesananRepository $pesananRepo;

    public function __construct()
    {
        $this->pembayaranRepo = new PembayaranRepository();
        $this->pesananRepo = new PesananRepository();
    }

    /** Instruksi pembayaran sesuai metode + batas waktu bayar 24 jam (PBI-28, PBI-55). */
    public function siapkanInstruksi(Pesanan $pesanan, ?Pembayaran $pembayaran): array
    {
        $metode = $pembayaran?->getMetode() ?? '';
        $cfg = Config::get('pembayaran');
        $jam = (int) Config::get('toko.batas_waktu_bayar_jam', 24);
        $batas = date('Y-m-d H:i:s', strtotime($pesanan->getTanggal()) + $jam * 3600);
        $tampilBatas = $metode !== 'COD' && $pembayaran
            && in_array($pembayaran->getStatusPembayaran(), ['Belum Dibayar', 'Ditolak'], true)
            && $pesanan->getStatus() !== 'Dibatalkan';
        return [
            'metode'          => $metode,
            'bank'            => $cfg,
            'qris'            => url($cfg['qris_gambar'] ?? 'assets/img/qris.png'),
            'batasBayar'      => $tampilBatas ? $batas : null,
            'lewatBatas'      => $tampilBatas && strtotime($batas) < time(),
            'bolehKonfirmasi' => $pembayaran && $pembayaran->bolehKonfirmasi() && $pesanan->getStatus() !== 'Dibatalkan',
        ];
    }

    /** GET /pembayaran/{id} - UI-11 Halaman Pembayaran (PBI-28, PBI-30, PBI-55). */
    public function getInstruksi(int $id): void
    {
        [$pesanan, $pembayaran] = $this->muatPesananPelanggan($id);
        $items = (new DetailPesananRepository())->findByPesanan($id);
        Response::view('pelanggan/pembayaran/index', [
            'title'      => 'Pembayaran ' . $pesanan->getKodePesanan(),
            'pesanan'    => $pesanan,
            'pembayaran' => $pembayaran,
            'items'      => $items,
            'riwayat'    => $this->pembayaranRepo->findRiwayat((int) $pembayaran->getIdPembayaran()),
            'instruksi'  => $this->siapkanInstruksi($pesanan, $pembayaran),
            'tautanWA'   => (new PesananController())->buatTautanWA($pesanan, $items),
        ]);
    }

    /** GET /pembayaran/{id}/konfirmasi - UI-12 Form Konfirmasi Pembayaran (PBI-29). */
    public function formKonfirmasi(int $id): void
    {
        [$pesanan, $pembayaran] = $this->muatPesananPelanggan($id);
        $instruksi = $this->siapkanInstruksi($pesanan, $pembayaran);
        if (!$instruksi['bolehKonfirmasi']) {
            Session::flash('info', $this->alasanTidakBolehKonfirmasi($pesanan, $pembayaran));
            Response::redirect('/pembayaran/' . $id);
        }
        Response::view('pelanggan/pembayaran/konfirmasi', [
            'title'      => 'Konfirmasi Pembayaran',
            'pesanan'    => $pesanan,
            'pembayaran' => $pembayaran,
            'adaRiwayat' => count($this->pembayaranRepo->findRiwayat((int) $pembayaran->getIdPembayaran())) > 0,
            'old'        => Session::pullOld(),
            'errors'     => Session::pullErrors(),
        ]);
    }

    public function validasiInput(array $data): Validator
    {
        $v = new Validator($data);
        $v->required('namaPengirim', 'Nama pengirim')->maxLength('namaPengirim', 100, 'Nama pengirim');
        $v->required('tanggalBayar', 'Tanggal pembayaran')->date('tanggalBayar', 'Tanggal pembayaran', true);
        return $v;
    }

    /** POST /pembayaran/{id}/konfirmasi - Unggah bukti & catat riwayat (PBI-29, PBI-30). */
    public function konfirmasiPembayaran(int $id): void
    {
        $asal = Request::post('asal') === 'cek-status' ? '/cek-status/' . $id : '/pembayaran/' . $id . '/konfirmasi';
        [$pesanan, $pembayaran] = $this->muatPesananPelanggan($id);

        $v = $this->validasiInput($_POST);
        $bukti = Request::file('bukti');
        if ($err = ImageUploader::validate($bukti, 'Bukti pembayaran')) {
            $v->add('bukti', $err);
        }
        if (!$this->siapkanInstruksi($pesanan, $pembayaran)['bolehKonfirmasi']) {
            Session::flash('gagal', $this->alasanTidakBolehKonfirmasi($pesanan, $pembayaran));
            Response::redirect('/pembayaran/' . $id);
        }
        if ($v->fails()) {
            Session::flashInput($_POST);
            Session::flashErrors($v->errors());
            Session::flash('gagal', 'Konfirmasi belum dapat dikirim: ' . $v->firstError());
            Response::redirect($asal);
        }

        $dir = (string) Config::get('path.upload_bukti');
        $file = null;
        $pdo = \App\Core\Database::get();
        try {
            $file = ImageUploader::store($bukti, $dir);
            $pdo->beginTransaction();
            $row = $this->pembayaranRepo->findByPesananForUpdate($id);
            $ok = $row
                && $row['statusPesanan'] !== 'Dibatalkan'
                && $row['kontak'] === AksesPesanan::kontak($id)
                && $this->pembayaranRepo->updateKonfirmasi((int) $row['idPembayaran'], $v->value('namaPengirim'), $v->value('tanggalBayar'), $file);
            if (!$ok) {
                $pdo->rollBack();
                ImageUploader::delete($file, $dir);
                Session::flash('gagal', 'Konfirmasi pembayaran tidak dapat diproses untuk status pesanan/pembayaran saat ini.');
                Response::redirect('/pembayaran/' . $id);
            }
            $this->pembayaranRepo->simpanRiwayat((int) $row['idPembayaran'], $v->value('namaPengirim'), $v->value('tanggalBayar'), $file);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            ImageUploader::delete($file, $dir);
            ErrorHandler::log($e);
            Session::flashInput($_POST);
            Session::flash('gagal', 'Konfirmasi pembayaran gagal disimpan. Silakan coba beberapa saat lagi.');
            Response::redirect($asal);
        }
        Session::flash('sukses', 'Konfirmasi pembayaran terkirim. Status pembayaran kini Menunggu Verifikasi — admin akan memeriksa bukti Anda.');
        Response::redirect(Request::post('asal') === 'cek-status' ? '/cek-status/' . $id : '/pembayaran/' . $id);
    }

    public function unggahBukti(int $id): void
    {
        $this->konfirmasiPembayaran($id);
    }

    /** @return array{0: Pesanan, 1: Pembayaran} */
    private function muatPesananPelanggan(int $id): array
    {
        $kontak = AksesPesanan::kontak($id);
        $pesanan = $kontak ? $this->pesananRepo->findByIdDanKontak($id, $kontak) : null;
        $pembayaran = $pesanan ? $this->pembayaranRepo->findByPesanan($id) : null;
        if (!$pesanan || !$pembayaran) {
            Session::flash('info', 'Masukkan nomor pesanan dan nomor WhatsApp pemesan untuk membuka halaman pembayaran.');
            Response::redirect('/cek-status');
        }
        return [$pesanan, $pembayaran];
    }

    private function alasanTidakBolehKonfirmasi(Pesanan $p, Pembayaran $b): string
    {
        return match (true) {
            $p->getStatus() === 'Dibatalkan'                    => 'Pesanan ini sudah dibatalkan sehingga pembayaran tidak dapat dikonfirmasi.',
            $b->isCod()                                         => 'Pesanan dengan metode Bayar di Tempat (COD) tidak memerlukan unggah bukti pembayaran.',
            $b->getStatusPembayaran() === 'Menunggu Verifikasi' => 'Bukti pembayaran sudah dikirim dan sedang menunggu verifikasi admin.',
            $b->getStatusPembayaran() === 'Lunas'               => 'Pembayaran pesanan ini sudah Lunas.',
            default                                             => 'Konfirmasi pembayaran tidak tersedia untuk pesanan ini.',
        };
    }
}
