<?php
namespace App\Controller;

use App\Core\AksesPesanan;
use App\Core\Config;
use App\Core\ErrorHandler;
use App\Core\ImageUploader;
use App\Core\Paginator;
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
 * PembayaranController
 * - Use case #14 Melakukan Pembayaran (UI-11, UI-12, FR-32..34, FR-39, FR-43)
 * - Use case #15 Memverifikasi Pembayaran (UI-13, FR-35, FR-36, FR-38, FR-40) - Algoritma #5
 * Tidak ada payment gateway / API pembayaran: sistem hanya mencatat metode, status, dan bukti.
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

    // ==================================================================
    // PELANGGAN
    // ==================================================================

    /**
     * Instruksi pembayaran sesuai metode + batas waktu bayar (FR-32, FR-43).
     * Data tujuan pembayaran diambil dari berkas konfigurasi.
     */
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
            'metode'       => $metode,
            'bank'         => $cfg,
            'qris'         => url($cfg['qris_gambar'] ?? 'assets/img/qris.png'),
            'batasBayar'   => $tampilBatas ? $batas : null,
            'lewatBatas'   => $tampilBatas && strtotime($batas) < time(),
            'bolehKonfirmasi' => $pembayaran && $pembayaran->bolehKonfirmasi() && $pesanan->getStatus() !== 'Dibatalkan',
        ];
    }

    /** GET /pembayaran/{id} - UI-11 Halaman Pembayaran. */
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

    /** GET /pembayaran/{id}/konfirmasi - UI-12 Form Konfirmasi Pembayaran. */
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

    /** POST /pembayaran/{id}/konfirmasi - Algoritma #5 langkah 1-5. */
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
            $file = ImageUploader::store($bukti, $dir); // langkah 3: nama acak, direktori privat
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
            $p->getStatus() === 'Dibatalkan'                     => 'Pesanan ini sudah dibatalkan sehingga pembayaran tidak dapat dikonfirmasi.',
            $b->isCod()                                          => 'Pesanan dengan metode Bayar di Tempat (COD) tidak memerlukan unggah bukti pembayaran.',
            $b->getStatusPembayaran() === 'Menunggu Verifikasi'  => 'Bukti pembayaran sudah dikirim dan sedang menunggu verifikasi admin.',
            $b->getStatusPembayaran() === 'Lunas'                => 'Pembayaran pesanan ini sudah Lunas.',
            default                                              => 'Konfirmasi pembayaran tidak tersedia untuk pesanan ini.',
        };
    }

    // ==================================================================
    // ADMIN (UI-13)
    // ==================================================================

    /** GET /admin/pembayaran - daftar pembayaran dengan filter status. */
    public function getDaftarPembayaran(?int $detailId = null): void
    {
        $status = Request::query('status');
        if ($status !== '' && !in_array($status, Pembayaran::STATUS, true)) {
            $status = '';
        }
        $q = mb_substr(Request::query('q'), 0, 100);
        $total = $this->pembayaranRepo->hitungAll($status, $q);
        $pg = new Paginator($total, (int) Config::get('toko.admin_per_halaman', 20), Request::queryInt('hal'));

        $detail = null;
        if ($detailId !== null) {
            $detail = $this->getRiwayat($detailId);
            if ($detail === null) {
                Response::notFound('Data pembayaran tidak ditemukan.');
            }
        }
        Response::view('admin/pembayaran/index', [
            'title'     => 'Verifikasi Pembayaran',
            'daftar'    => $this->pembayaranRepo->findAll($status, $q, $pg->perHalaman, $pg->offset),
            'perStatus' => $this->pembayaranRepo->hitungPerStatus(),
            'status'    => $status,
            'q'         => $q,
            'pg'        => $pg,
            'detail'    => $detail,
        ], 'admin');
    }

    /** GET /admin/pembayaran/{id} - daftar + panel bukti & riwayat (FR-40). */
    public function detail(int $id): void
    {
        $this->getDaftarPembayaran($id);
    }

    public function getRiwayat(int $idPesanan): ?array
    {
        $pesanan = $this->pesananRepo->findById($idPesanan);
        $pembayaran = $pesanan ? $this->pembayaranRepo->findByPesanan($idPesanan) : null;
        if (!$pembayaran) {
            return null;
        }
        $s = $pembayaran->getStatusPembayaran();
        $bolehVerifikasi = $pesanan->getStatus() !== 'Dibatalkan'
            && ($s === 'Menunggu Verifikasi' || ($pembayaran->isCod() && $s === 'Belum Dibayar'));
        return [
            'pesanan'          => $pesanan,
            'pembayaran'       => $pembayaran,
            'riwayat'          => array_reverse($this->pembayaranRepo->findRiwayat((int) $pembayaran->getIdPembayaran())),
            'bolehTerima'      => $bolehVerifikasi,
            'bolehTolak'       => $bolehVerifikasi && $s === 'Menunggu Verifikasi',
        ];
    }

    /** POST /admin/pembayaran/{id}/terima */
    public function terimaPembayaran(int $idPesanan): void
    {
        $this->verifikasi($idPesanan, 'Lunas');
    }

    /** POST /admin/pembayaran/{id}/tolak */
    public function tolakPembayaran(int $idPesanan): void
    {
        $this->verifikasi($idPesanan, 'Ditolak');
    }

    /** Algoritma #5 langkah 6-10. */
    private function verifikasi(int $idPesanan, string $hasil): void
    {
        $kembali = '/admin/pembayaran/' . $idPesanan;
        $catatan = mb_substr(Request::post('catatan'), 0, 255);
        if ($hasil === 'Ditolak' && $catatan === '') {
            Session::flash('gagal', 'Alasan penolakan wajib diisi pada kolom Catatan Admin.');
            Response::redirect($kembali);
        }
        $admin = (string) adminLogin();
        $pdo = \App\Core\Database::get();
        $statusPesananBerubah = false;
        try {
            $pdo->beginTransaction();
            $row = $this->pembayaranRepo->findByPesananForUpdate($idPesanan);
            if ($row === null) {
                $pdo->rollBack();
                Response::notFound('Data pembayaran tidak ditemukan.');
            }
            if ($row['statusPesanan'] === 'Dibatalkan') {
                $pdo->rollBack();
                Session::flash('gagal', 'Pembayaran tidak dapat diverifikasi karena pesanan sudah Dibatalkan.');
                Response::redirect($kembali);
            }
            $statusSah = $row['statusPembayaran'] === 'Menunggu Verifikasi'
                || ($hasil === 'Lunas' && $row['metode'] === 'COD' && $row['statusPembayaran'] === 'Belum Dibayar');
            if (!$statusSah || !$this->pembayaranRepo->updateVerifikasi((int) $row['idPembayaran'], $hasil, $hasil === 'Ditolak' ? $catatan : null)) {
                $pdo->rollBack();
                Session::flash('gagal', 'Pembayaran tidak dapat diverifikasi: status pembayaran saat ini "' . $row['statusPembayaran'] . '".');
                Response::redirect($kembali);
            }
            $this->pembayaranRepo->updateHasilRiwayat((int) $row['idPembayaran'], $hasil, $catatan !== '' ? $catatan : null);

            // FR-38: non-COD Lunas + pesanan Menunggu Konfirmasi -> Diproses otomatis.
            if ($hasil === 'Lunas' && $row['metode'] !== 'COD' && $row['statusPesanan'] === 'Menunggu Konfirmasi') {
                $this->pesananRepo->updateStatus($idPesanan, 'Diproses');
                $this->pesananRepo->simpanRiwayatStatus($idPesanan, 'Menunggu Konfirmasi', 'Diproses', $admin);
                $statusPesananBerubah = true;
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            ErrorHandler::log($e);
            Session::flash('gagal', 'Verifikasi pembayaran gagal disimpan. Silakan coba lagi.');
            Response::redirect($kembali);
        }
        $pesan = 'Pembayaran ' . kodePesanan($idPesanan) . ($hasil === 'Lunas' ? ' diterima (Lunas).' : ' ditolak.');
        if ($statusPesananBerubah) {
            $pesan .= ' Status pesanan otomatis menjadi Diproses.';
        }
        Session::flash('sukses', $pesan);
        Response::redirect($kembali);
    }

    /**
     * GET /admin/bukti/{file} - bukti pembayaran hanya ditampilkan kepada admin (NFR-05).
     */
    public function lihatBukti(string $file): void
    {
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $file) || !$this->pembayaranRepo->buktiTercatat($file)) {
            Response::notFound('Berkas bukti tidak ditemukan.');
        }
        $path = Config::get('path.upload_bukti') . '/' . $file;
        if (!is_file($path)) {
            // Degradasi wajar: tampilkan gambar pengganti.
            header('Content-Type: image/svg+xml');
            header('Cache-Control: private, no-store');
            echo '<svg xmlns="http://www.w3.org/2000/svg" width="400" height="300"><rect width="100%" height="100%" fill="#F4F4F4"/><text x="50%" y="50%" text-anchor="middle" font-family="sans-serif" font-size="14" fill="#666">Berkas bukti tidak tersedia</text></svg>';
            exit;
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            Response::notFound('Berkas bukti tidak ditemukan.');
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: private, no-store');
        header('Content-Disposition: inline; filename="' . $file . '"');
        readfile($path);
        exit;
    }
}
