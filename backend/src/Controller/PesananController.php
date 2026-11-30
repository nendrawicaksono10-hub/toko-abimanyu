<?php
namespace App\Controller;

use App\Core\AksesPesanan;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\ErrorHandler;
use App\Core\RateLimiter;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Entity\DetailPesanan;
use App\Entity\Pesanan;
use App\Repository\DetailPesananRepository;
use App\Repository\KeranjangRepository;
use App\Repository\PesananRepository;
use App\Repository\ProdukRepository;

/**
 * PesananController (Progres Sprint 3 — SKPL Revisi D + Keranjang Reservasi Stok)
 * - Checkout & validasi pemesanan + persetujuan privasi (PBI-22, PBI-54)
 * - Simpan pesanan & kosongkan reservasi keranjang dalam satu transaksi (PBI-23)
 * - Halaman konfirmasi pesanan ORD-nnnnnn & anti-spam (PBI-24, PBI-25)
 * - Tautan WhatsApp ke admin (PBI-26)
 */
class PesananController
{
    public const METODE_PEMBAYARAN = ['Transfer Bank', 'QRIS', 'COD'];

    private PesananRepository $pesananRepo;
    private DetailPesananRepository $detailRepo;
    private ProdukRepository $produkRepo;
    private KeranjangRepository $keranjangRepo;

    public function __construct()
    {
        $this->pesananRepo = new PesananRepository();
        $this->detailRepo = new DetailPesananRepository();
        $this->produkRepo = new ProdukRepository();
        $this->keranjangRepo = new KeranjangRepository();
    }

    /** GET /checkout - UI-2 Form Data Pemesanan. */
    public function bukaCheckout(): void
    {
        $isi = (new KeranjangController())->getIsiKeranjang();
        if ($isi['items'] === []) {
            Session::flash('info', 'Keranjang belanja masih kosong. Tambahkan produk terlebih dahulu.');
            Response::redirect('/keranjang');
        }
        if ($isi['adaMasalah']) {
            Session::flash('gagal', 'Ada produk di keranjang yang sedang tidak tersedia. Hapus produk tersebut sebelum checkout.');
            Response::redirect('/keranjang');
        }
        Response::view('pelanggan/checkout/form', [
            'title'     => 'Checkout',
            'isi'       => $isi,
            'old'       => Session::pullOld(),
            'errors'    => Session::pullErrors(),
            'formToken' => Csrf::formToken('checkout'),
        ]);
    }

    /** Validasi input pemesanan (FR-20, FR-41). */
    public function validasiInput(array $data): Validator
    {
        $v = new Validator($data);
        $v->required('nama', 'Nama lengkap')->maxLength('nama', 100, 'Nama lengkap');
        $v->required('kontak', 'Nomor WhatsApp');
        if ($v->value('kontak') !== '' && normalisasiKontak($v->value('kontak')) === null) {
            $v->add('kontak', 'Nomor WhatsApp harus berupa angka 8–15 digit (contoh: 081234567890).');
        }
        $v->required('alamat', 'Alamat pengiriman')->maxLength('alamat', 1000, 'Alamat pengiriman');
        $v->required('metode', 'Metode pembayaran')->in('metode', self::METODE_PEMBAYARAN, 'Metode pembayaran');
        if (($data['setuju'] ?? '') !== '1') {
            $v->add('setuju', 'Anda perlu menyetujui Kebijakan Privasi untuk melanjutkan pesanan.');
        }
        return $v;
    }

    /** FR-22: total dihitung dari harga terkini basis data. */
    public function hitungTotalOtomatis(array $item, array $produk): float
    {
        $total = 0.0;
        foreach ($item as $id => $jumlah) {
            $total += $produk[$id]->getHarga() * $jumlah;
        }
        return round($total, 2);
    }

    public function formatKodePesanan(int $id): string
    {
        return kodePesanan($id);
    }

    /** POST /checkout - Simpan pesanan dari reservasi keranjang dalam satu transaksi. */
    public function buatPesanan(): void
    {
        $data = $_POST;
        $tolakSpam = function (): never {
            Session::flash('gagal', 'Pesanan tidak dapat diproses saat ini. Silakan coba beberapa saat lagi.');
            Response::redirect('/checkout');
        };

        // Honeypot anti-spam (PBI-25 / FR-31)
        if (trim((string) ($data['website'] ?? '')) !== '') {
            $tolakSpam();
        }
        // Cegah pengiriman form ganda dengan token sekali pakai
        if (!Csrf::consumeFormToken('checkout', (string) ($data['_form'] ?? ''))) {
            $terakhir = (int) Session::get('pesanan_terakhir', 0);
            if ($terakhir && AksesPesanan::punya($terakhir)) {
                Response::redirect('/pesanan/' . $terakhir . '/berhasil');
            }
            $tolakSpam();
        }
        // Batas frekuensi pesanan per sesi/alamat IP (PBI-25 / FR-31)
        $limiter = new RateLimiter('pesanan', (int) Config::get('toko.batas_pesanan', 3), 60 * (int) Config::get('toko.batas_pesanan_menit', 10));
        if ($limiter->terlampaui()) {
            Session::flashInput($data);
            Session::flash('gagal', 'Terlalu banyak pesanan dalam waktu singkat. Silakan coba beberapa saat lagi.');
            Response::redirect('/checkout');
        }

        // Validasi kelengkapan & format
        $v = $this->validasiInput($data);
        if ($v->fails()) {
            Session::flashInput($data);
            Session::flashErrors($v->errors());
            Session::flash('gagal', 'Pesanan gagal: data pemesanan belum lengkap atau tidak valid.');
            Response::redirect('/checkout');
        }
        $kontak = (string) normalisasiKontak($v->value('kontak'));

        // Satu transaksi basis data. Stok TIDAK dikurangi lagi di sini karena
        // sudah direservasi secara atomik saat barang dimasukkan ke keranjang.
        $idSesi = KeranjangController::idSesi();
        $pdo = \App\Core\Database::get();
        try {
            $this->keranjangRepo->beginTransaction();

            $item = $this->keranjangRepo->findBySesiForUpdate($idSesi);
            $tidakTersedia = array_filter($item, fn($b) => !$b['aktif']);
            if (!$item || $tidakTersedia) {
                $this->keranjangRepo->rollback();
                Session::flash('gagal', 'Waktu simpan keranjang habis atau produk tidak tersedia. Silakan periksa kembali keranjang Anda.');
                Response::redirect('/keranjang');
            }

            $total = 0.0;
            foreach ($item as $b) {
                $total += $b['harga'] * $b['jumlah'];
            }
            $total = round($total, 2);

            $pesanan = new Pesanan();
            $pesanan->setNamaPelanggan($v->value('nama'));
            $pesanan->setKontak($kontak);
            $pesanan->setAlamat($v->value('alamat'));
            $pesanan->setStatus('Menunggu Konfirmasi');
            $pesanan->setTotalHarga($total);
            $idPesanan = $this->pesananRepo->save($pesanan);

            foreach ($item as $b) {
                $d = new DetailPesanan();
                $d->setIdPesanan($idPesanan);
                $d->setIdProduk($b['idProduk']);
                $d->setJumlah($b['jumlah']);
                $d->hitungSubtotal($b['harga']);
                $this->detailRepo->save($d);
            }

            $this->keranjangRepo->hapusBySesi($idSesi);
            $this->keranjangRepo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            ErrorHandler::log($e);
            Session::flashInput($data);
            Session::flash('gagal', 'Pesanan gagal diproses. Silakan coba beberapa saat lagi.');
            Response::redirect('/checkout');
        }

        $limiter->catat();
        AksesPesanan::beri($idPesanan, $kontak);
        Session::set('pesanan_terakhir', $idPesanan);
        Session::set('metode_pesanan_' . $idPesanan, $v->value('metode'));
        Response::redirect('/pesanan/' . $idPesanan . '/berhasil');
    }

    /** GET /pesanan/{id}/berhasil - UI-3 Notifikasi Pesanan Berhasil (PBI-24). */
    public function berhasil(int $id): void
    {
        if (!AksesPesanan::punya($id) || !($pesanan = $this->pesananRepo->findById($id))) {
            Response::redirect('/katalog');
        }
        $items = $this->detailRepo->findByPesanan($id);
        $metode = (string) Session::get('metode_pesanan_' . $id, 'Transfer Bank');
        Response::view('pelanggan/checkout/berhasil', [
            'title'    => 'Pesanan Berhasil',
            'pesanan'  => $pesanan,
            'items'    => $items,
            'metode'   => $metode,
            'tautanWA' => $this->buatTautanWA($pesanan, $items),
        ]);
    }

    /** FR-09 (PBI-26): tautan wa.me dengan pesan otomatis berisi ID & ringkasan pesanan. */
    public function buatTautanWA(Pesanan $pesanan, array $items): string
    {
        $baris = [];
        foreach ($items as $d) {
            /** @var DetailPesanan $d */
            $baris[] = '- ' . $d->getNamaProduk() . ' x' . $d->getJumlah() . ' = ' . rupiah($d->getSubtotal());
        }
        $pesan = "Halo Toko Abimanyu, saya ingin menanyakan/mengonfirmasi pesanan {$pesanan->getKodePesanan()}.\n"
            . "Nama: {$pesanan->getNamaPelanggan()}\n"
            . "Ringkasan pesanan:\n" . implode("\n", $baris) . "\n"
            . 'Total: ' . rupiah($pesanan->getTotalHarga());
        return waLink($pesan);
    }

    /** GET /kebijakan-privasi (PBI-54 / FR-41). */
    public function kebijakanPrivasi(): void
    {
        Response::view('pelanggan/halaman/kebijakan-privasi', ['title' => 'Kebijakan Privasi']);
    }
}
