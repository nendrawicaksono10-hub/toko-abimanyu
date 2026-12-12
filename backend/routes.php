<?php
/**
 * Daftar rute aplikasi. Parameter ketiga true = halaman admin (wajib login).
 * Seluruh POST otomatis diperiksa token CSRF-nya oleh Router.
 */

use App\Controller\AuthController;
use App\Controller\DashboardController;
use App\Controller\KeranjangController;
use App\Controller\LaporanController;
use App\Controller\PembayaranController;
use App\Controller\PesananController;
use App\Controller\ProdukController;
use App\Controller\RekomendasiController;
use App\Controller\StokController;

/** @var \App\Core\Router $r */

// ---------------- Pelanggan (tanpa login) ----------------
$r->get('/',                              [ProdukController::class, 'getBeranda']);          // UI-14  FR-01
$r->get('/katalog',                       [ProdukController::class, 'getKatalog']);          // UI-15  FR-02..04, FR-44
$r->get('/produk/{id}',                   [ProdukController::class, 'getDetail']);           // UI-16  FR-05, FR-45
$r->get('/rekomendasi',                   [RekomendasiController::class, 'index']);          // UI-4/5 FR-10, FR-25

$r->get('/keranjang',                     [KeranjangController::class, 'index']);            // UI-1   FR-06
$r->post('/keranjang/tambah',             [KeranjangController::class, 'tambahItem']);
$r->post('/keranjang/ubah',               [KeranjangController::class, 'ubahJumlah']);
$r->post('/keranjang/hapus',              [KeranjangController::class, 'hapusItem']);

$r->get('/checkout',                      [PesananController::class, 'bukaCheckout']);       // UI-2   FR-07, FR-41
$r->post('/checkout',                     [PesananController::class, 'buatPesanan']);        //        Algoritma #2
$r->get('/pesanan/{id}/berhasil',         [PesananController::class, 'berhasil']);           // UI-3
$r->get('/kebijakan-privasi',             [PesananController::class, 'kebijakanPrivasi']);   //        FR-41

$r->get('/pembayaran/{id}',               [PembayaranController::class, 'getInstruksi']);    // UI-11  FR-32..34, FR-43
$r->get('/pembayaran/{id}/konfirmasi',    [PembayaranController::class, 'formKonfirmasi']);  // UI-12
$r->post('/pembayaran/{id}/konfirmasi',   [PembayaranController::class, 'konfirmasiPembayaran']); // FR-33, FR-39

$r->get('/cek-status',                    [PesananController::class, 'formCekStatus']);      // UI-17  FR-08
$r->post('/cek-status',                   [PesananController::class, 'cekStatus']);
$r->get('/cek-status/{id}',               [PesananController::class, 'lihatStatus']);        //        FR-34, FR-47

// ---------------- Admin: autentikasi ----------------
$r->get('/admin/login',                   [AuthController::class, 'formLogin']);             // UI-18  FR-11
$r->post('/admin/login',                  [AuthController::class, 'login']);
$r->post('/admin/logout',                 [AuthController::class, 'logout'], true);         //        FR-26
$r->get('/admin/password',                [AuthController::class, 'formUbahPassword'], true);//        FR-27
$r->post('/admin/password',               [AuthController::class, 'ubahPassword'], true);

// ---------------- Admin: operasional (wajib login) ----------------
$r->get('/admin',                         [DashboardController::class, 'getRingkasan'], true); // UI-7 FR-12, FR-24

$r->get('/admin/produk',                  [ProdukController::class, 'getDaftarProduk'], true); // UI-8 FR-13
$r->get('/admin/produk/tambah',           [ProdukController::class, 'formTambah'], true);      // UI-9
$r->post('/admin/produk',                 [ProdukController::class, 'tambah'], true);
$r->get('/admin/produk/{id}/ubah',        [ProdukController::class, 'formUbah'], true);
$r->post('/admin/produk/{id}',            [ProdukController::class, 'ubah'], true);
$r->post('/admin/produk/{id}/hapus',      [ProdukController::class, 'hapus'], true);
$r->post('/admin/produk/{id}/aktif',      [ProdukController::class, 'ubahStatusAktif'], true); // FR-42
$r->post('/admin/produk/{id}/foto/{idFoto}/hapus', [ProdukController::class, 'hapusFoto'], true); // FR-45

$r->get('/admin/kategori',                [ProdukController::class, 'kelolaKategori'], true);  // UI-10 FR-14
$r->post('/admin/kategori',               [ProdukController::class, 'simpanKategori'], true);
$r->post('/admin/kategori/{id}/hapus',    [ProdukController::class, 'hapusKategori'], true);

$r->get('/admin/stok',                    [StokController::class, 'getDaftarStok'], true);     // UI-6 FR-15, FR-24
$r->post('/admin/stok/{id}',              [StokController::class, 'updateStok'], true);

$r->get('/admin/atribut',                 [ProdukController::class, 'formAtribut'], true);     // UI-19 FR-19
$r->post('/admin/atribut/{id}',           [ProdukController::class, 'updateAtribut'], true);

$r->get('/admin/pesanan',                 [PesananController::class, 'getSemuaPesanan'], true); // UI-20 FR-16, FR-43
$r->get('/admin/pesanan/{id}',            [PesananController::class, 'detail'], true);          //       FR-47
$r->post('/admin/pesanan/{id}/status',    [PesananController::class, 'updateStatus'], true);    //       FR-17, FR-30, FR-38

$r->get('/admin/pembayaran',              [PembayaranController::class, 'getDaftarPembayaran'], true); // UI-13 FR-35
$r->get('/admin/pembayaran/{id}',         [PembayaranController::class, 'detail'], true);              //       FR-40
$r->post('/admin/pembayaran/{id}/terima', [PembayaranController::class, 'terimaPembayaran'], true);    //       FR-36, FR-38
$r->post('/admin/pembayaran/{id}/tolak',  [PembayaranController::class, 'tolakPembayaran'], true);
$r->get('/admin/bukti/{file}',            [PembayaranController::class, 'lihatBukti'], true);          //       NFR-05

$r->get('/admin/laporan',                 [LaporanController::class, 'generateLaporan'], true); // UI-21 FR-18
$r->get('/admin/laporan/ekspor',          [LaporanController::class, 'eksporLaporan'], true);   //       FR-46
