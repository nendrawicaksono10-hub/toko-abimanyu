<?php
namespace App\Controller;

use App\Core\AksesPesanan;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\ErrorHandler;
use App\Core\Paginator;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Entity\DetailPesanan;
use App\Entity\Pembayaran;
use App\Entity\Pesanan;
use App\Repository\DetailPesananRepository;
use App\Repository\KeranjangRepository;
use App\Repository\PembayaranRepository;
use App\Repository\PesananRepository;
use App\Repository\ProdukRepository;

/**
 * PesananController
 * - Use case #1 Melakukan Pemesanan (Algoritma #2)
 * - Use case #7 Mengecek Status Pesanan (FR-08, FR-34, FR-47)
 * - Use case #8 Menghubungi Admin via WhatsApp (FR-09)
 * - Use case #12 Mengelola & Memperbarui Pesanan (Algoritma #4)
 */
class PesananController
{
    private PesananRepository $pesananRepo;
    private DetailPesananRepository $detailRepo;
    private ProdukRepository $produkRepo;
    private PembayaranRepository $pembayaranRepo;
    private KeranjangRepository $keranjangRepo;

    public function __construct()
    {
        // Seluruh repository memakai koneksi PDO yang sama sehingga dapat berada
        // dalam satu transaksi basis data (BEGIN ... COMMIT/ROLLBACK).
        $this->pesananRepo = new PesananRepository();
        $this->detailRepo = new DetailPesananRepository();
        $this->produkRepo = new ProdukRepository();
        $this->pembayaranRepo = new PembayaranRepository();
        $this->keranjangRepo = new KeranjangRepository();
    }

    // ==================================================================
    // PELANGGAN - CHECKOUT (UI-2, UI-3)
    // ==================================================================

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

    /**
     * Validasi input pemesanan (FR-20, FR-41, Algoritma #2 langkah 2).
     */
    public function validasiInput(array $data): Validator
    {
        $v = new Validator($data);
        $v->required('nama', 'Nama lengkap')->maxLength('nama', 100, 'Nama lengkap');
        $v->required('kontak', 'Nomor WhatsApp');
        if ($v->value('kontak') !== '' && normalisasiKontak($v->value('kontak')) === null) {
            $v->add('kontak', 'Nomor WhatsApp harus berupa angka 8–15 digit (contoh: 081234567890).');
        }
        $v->required('alamat', 'Alamat pengiriman')->maxLength('alamat', 1000, 'Alamat pengiriman');
        $v->required('metode', 'Metode pembayaran')->in('metode', Pembayaran::METODE, 'Metode pembayaran');
        if (($data['setuju'] ?? '') !== '1') {
            $v->add('setuju', 'Anda perlu menyetujui Kebijakan Privasi untuk melanjutkan pesanan.');
        }
        return $v;
    }

    /** FR-22: total dihitung dari harga terkini basis data (bukan dari data peramban). */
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

    /** POST /checkout - Algoritma #2 Membuat Pesanan dan Mengurangi Stok Otomatis. */
    public function buatPesanan(): void
    {
        $data = $_POST;
        $tolakSpam = function (): never {
            Session::flash('gagal', 'Pesanan tidak dapat diproses saat ini. Silakan coba beberapa saat lagi.');
            Response::redirect('/checkout');
        };

        // A4 - honeypot terisi (pengiriman otomatis/bot)
        if (trim((string) ($data['website'] ?? '')) !== '') {
            $tolakSpam();
        }
        // A7 - pengiriman form ganda: token sekali pakai
        if (!Csrf::consumeFormToken('checkout', (string) ($data['_form'] ?? ''))) {
            $terakhir = (int) Session::get('pesanan_terakhir', 0);
            if ($terakhir && AksesPesanan::punya($terakhir)) {
                Response::redirect('/pesanan/' . $terakhir . '/berhasil');
            }
            $tolakSpam();
        }
        // FR-31 - maks. 3 pesanan per 10 menit per sesi/alamat IP
        $limiter = new RateLimiter('pesanan', (int) Config::get('toko.batas_pesanan', 3), 60 * (int) Config::get('toko.batas_pesanan_menit', 10));
        if ($limiter->terlampaui()) {
            Session::flashInput($data);
            Session::flash('gagal', 'Terlalu banyak pesanan dalam waktu singkat. Silakan coba beberapa saat lagi.');
            Response::redirect('/checkout');
        }

        // A1 - validasi kelengkapan & format
        $v = $this->validasiInput($data);
        if ($v->fails()) {
            Session::flashInput($data);
            Session::flashErrors($v->errors());
            Session::flash('gagal', 'Pesanan gagal: data pemesanan belum lengkap atau tidak valid.');
            Response::redirect('/checkout');
        }
        $kontak = (string) normalisasiKontak($v->value('kontak'));

        // Langkah 2-8 - satu transaksi basis data. Stok TIDAK dikurangi lagi di sini:
        // stok sudah direservasi saat barang dimasukkan ke keranjang.
        $idSesi = KeranjangController::idSesi();
        $pdo = \App\Core\Database::get();
        try {
            $this->keranjangRepo->beginTransaction();

            // Kunci isi keranjang yang masih berlaku. Bila waktu simpan habis bersamaan, salah satu
            // transaksi menunggu yang lain sehingga stok tidak dikembalikan ganda.
            $item = $this->keranjangRepo->findBySesiForUpdate($idSesi);
            $tidakTersedia = array_filter($item, fn($b) => !$b['aktif']);
            if (!$item || $tidakTersedia) {
                $this->keranjangRepo->rollback();
                Session::flash('gagal', 'Waktu simpan keranjang habis atau produk tidak tersedia. Silakan periksa kembali keranjang Anda.');
                Response::redirect('/keranjang');
            }

            // Total dihitung dari harga di basis data, bukan dari data yang dikirim browser.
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

            $this->pembayaranRepo->simpanAwal($idPesanan, $v->value('metode'));

            // Keranjang sesi dikosongkan; stok tidak berubah lagi.
            $this->keranjangRepo->hapusBySesi($idSesi);
            $this->keranjangRepo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            ErrorHandler::log($e); // A3 - catat di log server
            Session::flashInput($data);
            Session::flash('gagal', 'Pesanan gagal diproses. Silakan coba beberapa saat lagi.');
            Response::redirect('/checkout');
        }

        $limiter->catat();
        AksesPesanan::beri($idPesanan, $kontak);
        Session::set('pesanan_terakhir', $idPesanan);
        Response::redirect('/pesanan/' . $idPesanan . '/berhasil');
    }

    /** GET /pesanan/{id}/berhasil - UI-3 Notifikasi Pesanan Berhasil. */
    public function berhasil(int $id): void
    {
        if (!AksesPesanan::punya($id) || !($pesanan = $this->pesananRepo->findById($id))) {
            Response::redirect('/cek-status');
        }
        $items = $this->detailRepo->findByPesanan($id);
        $pembayaran = $this->pembayaranRepo->findByPesanan($id);
        Response::view('pelanggan/checkout/berhasil', [
            'title'      => 'Pesanan Berhasil',
            'pesanan'    => $pesanan,
            'items'      => $items,
            'pembayaran' => $pembayaran,
            'tautanWA'   => $this->buatTautanWA($pesanan, $items),
        ]);
    }

    // ==================================================================
    // PELANGGAN - CEK STATUS (UI-17)
    // ==================================================================

    /** GET /cek-status - form lacak pesanan. */
    public function formCekStatus(): void
    {
        Response::view('pelanggan/cek-status/index', [
            'title'  => 'Cek Status Pesanan',
            'old'    => Session::pullOld(),
            'errors' => Session::pullErrors(),
            'hasil'  => null,
        ]);
    }

    /** POST /cek-status - Query #2: ID pesanan + kontak harus cocok. */
    public function cekStatus(): void
    {
        // Anti tebak nomor pesanan: maks. 10 pencarian gagal per 10 menit per sesi & IP.
        $limiter = new RateLimiter('cekstatus', 10, 10 * 60);
        if ($limiter->terlampaui()) {
            $this->tolakCekStatus('Terlalu banyak percobaan. Silakan coba lagi dalam ' . $limiter->sisaMenit() . ' menit.');
        }
        $v = new Validator($_POST);
        $v->required('kode', 'Nomor pesanan')->required('kontak', 'Nomor WhatsApp pemesan');
        if ($v->fails()) {
            $this->tolakCekStatus('Nomor pesanan dan nomor WhatsApp pemesan wajib diisi.', $v->errors());
        }
        $id = parseKodePesanan($v->value('kode'));
        if ($id === null) {
            $this->tolakCekStatus('Format nomor pesanan tidak valid. Gunakan format ORD-000123 atau angkanya saja.', ['kode' => 'Format tidak valid.']);
        }
        $kontak = normalisasiKontak($v->value('kontak'));
        $pesanan = $kontak ? $this->pesananRepo->findByIdDanKontak($id, $kontak) : null;
        if ($pesanan === null) {
            $limiter->catat();
            $this->tolakCekStatus('Pesanan tidak ditemukan. Pastikan nomor pesanan dan nomor WhatsApp sesuai dengan data saat memesan.');
        }
        AksesPesanan::beri($id, (string) $kontak);
        Response::redirect('/cek-status/' . $id);
    }

    private function tolakCekStatus(string $pesan, array $errors = []): never
    {
        Session::flashInput(['kode' => Request::post('kode'), 'kontak' => Request::post('kontak')]);
        Session::flashErrors($errors);
        Session::flash('gagal', $pesan);
        Response::redirect('/cek-status');
    }

    /** GET /cek-status/{id} - hasil pelacakan (memerlukan akses sesi). */
    public function lihatStatus(int $id): void
    {
        $kontak = AksesPesanan::kontak($id);
        $pesanan = $kontak ? $this->pesananRepo->findByIdDanKontak($id, $kontak) : null;
        if ($pesanan === null) {
            Session::flash('info', 'Masukkan nomor pesanan dan nomor WhatsApp pemesan untuk melihat status pesanan.');
            Response::redirect('/cek-status');
        }
        $items = $this->detailRepo->findByPesanan($id);
        $pembayaran = $this->pembayaranRepo->findByPesanan($id);
        Response::view('pelanggan/cek-status/index', [
            'title'  => 'Status ' . $pesanan->getKodePesanan(),
            'old'    => ['kode' => $pesanan->getKodePesanan(), 'kontak' => $pesanan->getKontak()],
            'errors' => [],
            'hasil'  => [
                'pesanan'          => $pesanan,
                'items'            => $items,
                'pembayaran'       => $pembayaran,
                'riwayatStatus'    => $this->pesananRepo->findRiwayatStatus($id),
                'riwayatBayar'     => $pembayaran ? $this->pembayaranRepo->findRiwayat((int) $pembayaran->getIdPembayaran()) : [],
                'instruksi'        => (new PembayaranController())->siapkanInstruksi($pesanan, $pembayaran),
                'tautanWA'         => $this->buatTautanWA($pesanan, $items),
            ],
        ]);
    }

    /** FR-09: tautan wa.me dengan pesan otomatis berisi ID & ringkasan pesanan. */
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

    /** GET /kebijakan-privasi (FR-41). */
    public function kebijakanPrivasi(): void
    {
        Response::view('pelanggan/halaman/kebijakan-privasi', ['title' => 'Kebijakan Privasi']);
    }

    // ==================================================================
    // ADMIN - PESANAN (UI-20)
    // ==================================================================

    /** GET /admin/pesanan */
    public function getSemuaPesanan(?int $detailId = null): void
    {
        $status = Request::query('status');
        if ($status !== '' && !in_array($status, Pesanan::STATUS, true)) {
            $status = '';
        }
        $q = mb_substr(Request::query('q'), 0, 100);
        $batasJam = (int) Config::get('toko.batas_waktu_bayar_jam', 24);
        $total = $this->pesananRepo->hitungSemua($status, $q);
        $pg = new Paginator($total, (int) Config::get('toko.admin_per_halaman', 20), Request::queryInt('hal'));

        $detail = null;
        if ($detailId !== null) {
            $detail = $this->getDetailPesanan($detailId);
            if ($detail === null) {
                Response::notFound('Pesanan tidak ditemukan.');
            }
        }
        Response::view('admin/pesanan/index', [
            'title'       => 'Kelola Pesanan',
            'pesanan'     => $this->pesananRepo->findAll($status, $q, $pg->perHalaman, $pg->offset, $batasJam),
            'perStatus'   => $this->pesananRepo->hitungPerStatus(),
            'lewatBatas'  => $this->pesananRepo->hitungLewatBatas($batasJam),
            'status'      => $status,
            'q'           => $q,
            'pg'          => $pg,
            'detail'      => $detail,
        ], 'admin');
    }

    /** GET /admin/pesanan/{id} - daftar + jendela Detail Pesanan. */
    public function detail(int $id): void
    {
        $this->getSemuaPesanan($id);
    }

    public function getDetailPesanan(int $id): ?array
    {
        $pesanan = $this->pesananRepo->findById($id);
        if ($pesanan === null) {
            return null;
        }
        $pembayaran = $this->pembayaranRepo->findByPesanan($id);
        $lunasAtauCod = $pembayaran && ($pembayaran->isCod() || $pembayaran->getStatusPembayaran() === 'Lunas');
        $batasJam = (int) Config::get('toko.batas_waktu_bayar_jam', 24);
        $lewat = $pesanan->getStatus() === 'Menunggu Konfirmasi' && $pembayaran && !$pembayaran->isCod()
            && in_array($pembayaran->getStatusPembayaran(), ['Belum Dibayar', 'Ditolak'], true)
            && strtotime($pesanan->getTanggal()) < time() - $batasJam * 3600;
        return [
            'pesanan'       => $pesanan,
            'items'         => $this->detailRepo->findByPesanan($id),
            'pembayaran'    => $pembayaran,
            'riwayatStatus' => $this->pesananRepo->findRiwayatStatus($id),
            'transisi'      => Pesanan::TRANSISI[$pesanan->getStatus()] ?? [],
            'bolehDiproses' => $lunasAtauCod,
            'lewatBatas'    => $lewat,
        ];
    }

    /** Tabel 4.10: apakah perubahan status diizinkan. */
    public function validasiTransisi(string $dari, string $ke): bool
    {
        return in_array($ke, Pesanan::TRANSISI[$dari] ?? [], true);
    }

    /** POST /admin/pesanan/{id}/status - Algoritma #4. */
    public function updateStatus(int $id): void
    {
        $statusBaru = Request::post('status');
        $kembali = '/admin/pesanan/' . $id;
        if (!in_array($statusBaru, Pesanan::STATUS, true)) {
            Session::flash('gagal', 'Pilih status baru yang valid.');
            Response::redirect($kembali);
        }
        $admin = (string) adminLogin();
        $pdo = \App\Core\Database::get();
        try {
            $pdo->beginTransaction();
            $statusLama = $this->pesananRepo->findStatusForUpdate($id);
            if ($statusLama === null) {
                $pdo->rollBack();
                Response::notFound('Pesanan tidak ditemukan.');
            }
            if (!$this->validasiTransisi($statusLama, $statusBaru)) {
                $pdo->rollBack();
                Session::flash('gagal', "Perubahan status dari \"{$statusLama}\" ke \"{$statusBaru}\" tidak diizinkan.");
                Response::redirect($kembali);
            }
            if ($statusBaru === 'Diproses') {
                $bayar = $this->pembayaranRepo->findByPesanan($id);
                if (!$bayar || (!$bayar->isCod() && $bayar->getStatusPembayaran() !== 'Lunas')) {
                    $pdo->rollBack();
                    Session::flash('gagal', 'Pembayaran belum diverifikasi. Pesanan Transfer Bank/QRIS hanya dapat diproses setelah pembayaran Lunas.');
                    Response::redirect($kembali);
                }
            }
            $this->pesananRepo->updateStatus($id, $statusBaru);
            $this->pesananRepo->simpanRiwayatStatus($id, $statusLama, $statusBaru, $admin);
            if ($statusBaru === 'Dibatalkan') {
                $this->produkRepo->tambahStok($id); // FR-30: stok dikembalikan satu kali
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            ErrorHandler::log($e);
            Session::flash('gagal', 'Perubahan status gagal disimpan. Status dan stok tidak berubah.');
            Response::redirect($kembali);
        }
        $pesan = 'Status ' . kodePesanan($id) . " diperbarui: {$statusLama} → {$statusBaru}.";
        if ($statusBaru === 'Dibatalkan') {
            $pesan .= ' Stok seluruh item telah dikembalikan.';
        }
        Session::flash('sukses', $pesan);
        Response::redirect($kembali);
    }

    public function batalkanPesanan(int $id): void
    {
        $_POST['status'] = 'Dibatalkan';
        $this->updateStatus($id);
    }
}
