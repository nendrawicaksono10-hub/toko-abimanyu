# Peta Kebutuhan SKPL → Kode

Gunakan tabel ini untuk menelusuri setiap kebutuhan di SKPL-0001 Revisi D ke berkas kode yang merealisasikannya (berguna saat pengujian dan pemeliharaan).

Singkatan path: `C/` = `backend/src/Controller/`, `R/` = `backend/src/Repository/`, `V/` = `frontend/views/`.

## Kebutuhan fungsional

| FR | Kebutuhan | Rute | Controller / Repository | View |
|---|---|---|---|---|
| FR-01 | Beranda: 8 produk unggulan, 6 kategori populer | `GET /` | `C/ProdukController::getBeranda`, `R/ProdukRepository::getProdukUnggulan` (Query #10a), `R/KategoriRepository::getKategoriPopuler` (#10b) | `V/pelanggan/beranda/index.php` |
| FR-02 | Katalog 12/halaman, label Habis | `GET /katalog` | `ProdukController::getKatalog`, `ProdukRepository::search` | `V/pelanggan/katalog/index.php` |
| FR-03 | Pencarian nama produk (huruf besar/kecil diabaikan, per kata, karakter khusus aman) | `?q=` | `ProdukRepository::search` (`KOLOM_CARI = ['p.nama']`) + `Repository::filterKataKunci()` | idem |
| FR-04 | Filter kategori | `?kategori=` | `ProdukRepository::findByKategori/search` | idem |
| FR-05, FR-45 | Detail + galeri 5 foto | `GET /produk/{id}` | `ProdukController::getDetail`, `ProdukRepository::getFotoProduk` | `V/pelanggan/produk/detail.php`, `public/assets/js/galeri.js` |
| FR-06 | Keranjang (session) | `/keranjang*` | `C/KeranjangController` | `V/pelanggan/keranjang/index.php`, `js/keranjang.js` |
| FR-07, FR-20..23, FR-31, FR-37, FR-41 | Pemesanan (Algoritma #2) | `GET/POST /checkout` | `C/PesananController::buatPesanan` | `V/pelanggan/checkout/form.php`, `berhasil.php` |
| FR-08, FR-34, FR-47 | Cek status (ID + kontak, linimasa) | `/cek-status` | `PesananController::cekStatus/lihatStatus`, `PesananRepository::findByIdDanKontak` (Query #2), `findRiwayatStatus` (#13b) | `V/pelanggan/cek-status/index.php` |
| FR-09 | Tautan WhatsApp + pesan otomatis | – | `PesananController::buatTautanWA`, `waLink()` di `Core/helpers.php` | berhasil, pembayaran, cek-status, footer |
| FR-10, FR-25 | Rekomendasi (Algoritma #1) | `GET /rekomendasi` | `C/RekomendasiController`, `Service/MesinRekomendasi`, `ProdukRepository::getKandidatRekomendasi` (#3) | `V/pelanggan/rekomendasi/index.php`, `js/rekomendasi.js` |
| FR-11, FR-26, FR-27 | Login, logout, ubah password | `/admin/login`, `/admin/logout`, `/admin/password` | `C/AuthController`, `R/AdminRepository` | `V/admin/auth/*` |
| FR-12, FR-24 | Dashboard + stok menipis | `GET /admin` | `C/DashboardController`, `StokController::getDaftarStokMenipis` (#4) | `V/admin/dashboard/index.php` |
| FR-13, FR-28, FR-42, FR-45 | CRUD produk, foto, nonaktif | `/admin/produk*` | `ProdukController::getDaftarProduk/tambah/ubah/hapus/ubahStatusAktif/hapusFoto`, `Core/ImageUploader` | `V/admin/produk/index.php`, `form.php` |
| FR-14 | Kategori | `/admin/kategori*` | `ProdukController::kelolaKategori/simpanKategori/hapusKategori`, `R/KategoriRepository` | `V/admin/kategori/index.php` |
| FR-15, FR-29 | Stok + ambang dari konfigurasi | `/admin/stok*` | `C/StokController` (Algoritma #3) | `V/admin/stok/index.php` |
| FR-16, FR-17, FR-30, FR-38, FR-43 | Pesanan, alur status, kembalikan stok, lewat batas bayar | `/admin/pesanan*` | `PesananController::getSemuaPesanan/updateStatus` (Algoritma #4, Query #8, #11) | `V/admin/pesanan/index.php` |
| FR-18, FR-46 | Laporan + ekspor PDF/Excel | `/admin/laporan*` | `C/LaporanController` (Algoritma #6), `PesananRepository::rekapPeriode` (#7) | `V/admin/laporan/index.php`, `pdf.php` |
| FR-19 | Atribut rekomendasi | `/admin/atribut*` | `ProdukController::formAtribut/updateAtribut` | `V/admin/atribut/index.php` |
| FR-32, FR-33, FR-39, FR-43 | Instruksi bayar, konfirmasi, riwayat, batas bayar | `/pembayaran/{id}*` | `C/PembayaranController::getInstruksi/konfirmasiPembayaran` (Algoritma #5, Query #9) | `V/pelanggan/pembayaran/*`, `partials/instruksi-pembayaran.php`, `form-konfirmasi.php` |
| FR-35, FR-36, FR-38, FR-40 | Verifikasi pembayaran | `/admin/pembayaran*`, `/admin/bukti/{file}` | `PembayaranController::getDaftarPembayaran/terima/tolak/lihatBukti` | `V/admin/pembayaran/index.php` |
| FR-44 | Urutan katalog (daftar putih) | `?urut=` | `ProdukRepository::URUTAN` | katalog |

## Kebutuhan non-fungsional

| NFR | Penerapan |
|---|---|
| NFR-01 Usability | Alur katalog → detail → keranjang → checkout; pesan Bahasa Indonesia |
| NFR-02 Performa | Indeks DB sesuai Tabel 4.20, CSS Tailwind diperkecil, font di-host sendiri, caching statis di `public/.htaccess`, `loading="lazy"` |
| NFR-03 Keandalan | Transaksi BEGIN/COMMIT/ROLLBACK, `UPDATE ... WHERE stok >= ?` (Query #6), `SELECT ... FOR UPDATE` pada perubahan status & verifikasi |
| NFR-05 Keamanan | `password_hash/verify`, PDO prepared statement, `e()`/htmlspecialchars, token CSRF di semua POST (`Core/Router`), cookie HttpOnly+SameSite(+Secure), `session_regenerate_id`, sesi 30 menit, validasi unggahan dari isi berkas + nama acak, `uploads/.htaccess` tanpa eksekusi skrip, bukti di `backend/storage/bukti` hanya via `/admin/bukti/*`, config di luar `public/` |
| NFR-06 Pemeliharaan | Lapisan Boundary (views) – Controller – Repository – Entity, satu berkas per fitur |
| NFR-07 Skalabilitas | Pagination 12 (katalog) & 20 (admin), indeks |
| NFR-08 Ekstensibilitas | `Service/MesinRekomendasi` terpisah; bobot di konstanta `BOBOT` |
| NFR-09 Portabilitas | Responsif mobile-first, sidebar admin off-canvas di layar kecil |
| NFR-10 Pemulihan | `backend/scripts/backup.sh` + cron, retensi 7 salinan |
| NFR-11 Ketahanan | `Core/ErrorHandler` (log + halaman umum), validasi server di semua form/parameter, halaman 404, placeholder gambar, cegah double submit (token sekali pakai + JS) |

## Kelas perancangan (Tabel 4.9) → berkas

| Kelas SKPL | Berkas |
|---|---|
| Entity: Produk, Kategori, Pesanan, DetailPesanan, Admin, Pembayaran, RiwayatPembayaran, FotoProduk, RiwayatStatusPesanan, PreferensiRekomendasi | `backend/src/Entity/*.php` |
| ProdukRepository, KategoriRepository, PesananRepository, DetailPesananRepository, PembayaranRepository, AdminRepository | `backend/src/Repository/*.php` |
| ProdukController, RekomendasiController, PesananController, StokController, LaporanController, AuthController, KeranjangController, DashboardController, PembayaranController | `backend/src/Controller/*.php` |
| MesinRekomendasi | `backend/src/Service/MesinRekomendasi.php` |
| Boundary (HalamanKatalogView, HalamanCheckoutView, ... HalamanVerifikasiPembayaranView) | template di `frontend/views/` (satu folder per fitur) |

## Catatan interpretasi

- **Kebutuhan perabot (rekomendasi):** dianggap cocok bila *setiap kata* kata kunci muncul pada nama produk atau nama kategori (mis. "kursi jati" cocok dengan "Kursi Makan Kayu Jati").
- **Akses halaman pembayaran pelanggan:** tanpa login; akses diberikan pada sesi setelah checkout berhasil atau setelah ID pesanan + nomor kontak cocok di Cek Status.
- **Pembatasan pesanan:** maks. 3 pesanan / 10 menit, dihitung per sesi **dan** per alamat IP (jejak IP disimpan di berkas, bukan tabel, agar skema tetap 9 tabel).
- Pilihan dropdown atribut (ruangan/gaya/material) diambil dari `config.php` → `atribut` ditambah nilai yang sudah ada di database.

---

## Catatan revisi (Revisi D, Desember 2026)

Sesuai SKPL-0001 Revisi D, penyimpangan November 2026 untuk FR-03 (pencarian multi-kolom), FR-13 (hapus produk berriwayat), dan FR-14 (hapus kategori terpakai dengan pindah produk) **dibatalkan**:

| Kebutuhan | Implementasi sekarang |
|---|---|
| FR-03 Pencarian | Katalog pelanggan hanya mencari pada **nama produk** (per kata, huruf besar/kecil diabaikan, karakter `%`/`_` di-escape). Pencarian admin (produk & stok) tetap mencakup kategori/material/ruangan/gaya |
| FR-13, FR-42 Hapus produk | Produk yang sudah ada di `detail_pesanan` **ditolak**: "Produk Tidak Dapat Dihapus: produk ini sudah tercatat pada riwayat pesanan. Nonaktifkan produk agar tidak tampil di katalog." FK `fk_detail_produk ON DELETE RESTRICT` sebagai pengaman |
| FR-14 Hapus kategori | Kategori yang masih dipakai produk (aktif/nonaktif) **ditolak**: "Kategori Tidak Dapat Dihapus: kategori ini masih digunakan oleh N produk." |
| Tabel 4.14 detail_pesanan | Kembali ke `idDetail, idPesanan, idProduk NOT NULL, jumlah, subtotal`; nama/kategori/foto diambil lewat JOIN |
| UI-9 Form ubah produk | Stok tersedia read-only; perubahan stok lewat Manajemen Stok |

Penyimpangan yang masih berlaku:

| Kebutuhan | SKPL | Implementasi sekarang | Alasan |
|---|---|---|---|
| FR-06 Keranjang, Algoritma #2 Checkout | Keranjang di session; stok berkurang saat checkout | Keranjang di tabel `keranjang`; stok berkurang saat masuk keranjang dan disimpan 30 menit; checkout tidak mengurangi stok lagi | Permintaan mitra (reservasi stok); lihat docs/KERANJANG-RESERVASI.md |
