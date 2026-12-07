# Toko Abimanyu — Website E-Commerce & Sistem Rekomendasi Produk (Progres Sprint 1–5)

Implementasi dokumen **SKPL-DPPL SKPL-0001 Revisi D** (Website E-Commerce & Sistem Rekomendasi Produk UMKM Perabotan Rumah) pada tahap penyelesaian **Sprint 1 hingga Sprint 5**.

| Lapisan    | Teknologi |
|------------|-----------|
| Backend    | PHP 8.1+ native (tanpa framework), PDO + prepared statement, pola **Boundary – Controller – Repository – Entity** |
| Basis data | MySQL 8.0 / MariaDB 10.4+ (InnoDB, utf8mb4) — 10 tabel (9 sesuai kamus data + `keranjang`) |
| Frontend   | HTML (template PHP) + **Tailwind CSS v4** (dikompilasi jadi 1 file CSS) + JavaScript murni |

> **Mulai cepat (XAMPP, tanpa Composer / Node.js):**
> 1. Clone repositori ini atau klik **Code → Download ZIP**, lalu letakkan folder `toko-abimanyu/` di dalam `htdocs` XAMPP.
> 2. Buat database `toko_abimanyu` di phpMyAdmin, lalu impor `backend/database/schema.sql` diikuti `backend/database/seed.sql`.
> 3. Buka `http://localhost/toko-abimanyu/` (konfigurasi bawaan XAMPP di `backend/config/config.php` dan 6 gambar bukti contoh sudah disertakan).
>
> Panduan lengkap: baca **[docs/SETUP.md](docs/SETUP.md)**.

---

## Status Progres Backlog

### Selesai (Sprint 1 – Sprint 5)

- **Sprint 1 — Fondasi, Autentikasi & Kategori (`PBI-01` s.d. `PBI-09`):**
  - Struktur proyek berlapis (`backend/`, `frontend/`, `public/`, `docs/`), konfigurasi di luar `public/`.
  - Skema basis data 10 tabel (`schema.sql`) + data awal admin, 8 kategori, 32 produk contoh, dan 9 pesanan contoh (`seed.sql`).
  - Koneksi PDO prepared statement + penanganan error terpusat (`ErrorHandler`, halaman `404` & `500`), layout responsif HP/tablet/desktop.
  - Login admin (`password_verify`, regenerasi sesi, rate limit), proteksi halaman admin + token CSRF, logout, dan manajemen kategori admin sesuai SKPL Revisi D.
- **Sprint 2 — Katalog & Manajemen Produk (`PBI-10` s.d. `PBI-17`):**
  - Manajemen produk admin (tambah, ubah tanpa menimpa stok tersedia, hapus dengan proteksi riwayat pesanan) + unggah foto utama (JPG/PNG/WebP maks. 2 MB).
  - Beranda, katalog produk aktif, detail produk, pencarian nama produk (`FR-03`), filter kategori, dan ubah password admin.
- **Sprint 3 — Stok, Keranjang Reservasi & Checkout (`PBI-18` s.d. `PBI-26`, `PBI-52` s.d. `PBI-54`):**
  - Manajemen stok admin (`Stok Tersedia` + kolom `Di Keranjang`) + peringatan stok menipis (`ambang_stok_menipis = 5`), atribut rekomendasi (`/admin/atribut`), nonaktifkan/aktifkan produk (`PBI-52`), pagination & urutan katalog (`PBI-53`).
  - Keranjang belanja dengan **reservasi stok 30 menit** di tabel `keranjang` (maks. 5 unit/produk, maks. 30 aksi/10 menit, pelepasan otomatis di `bootstrap.php` + cron opsional `backend/cron/lepas-reservasi.php`; detail di **[docs/KERANJANG-RESERVASI.md](docs/KERANJANG-RESERVASI.md)**).
  - Checkout + metode pembayaran (`Transfer Bank`, `QRIS`, `COD`), Kebijakan Privasi & normalisasi WA (`PBI-54`), anti-spam (`PBI-25`), konfirmasi `ORD-nnnnnn`, dan tombol WhatsApp otomatis (`PBI-26`).
- **Sprint 4 — Pembayaran Pelanggan, Cek Status & Kelola Pesanan Admin (`PBI-27` s.d. `PBI-35`, `PBI-55`, `PBI-56`):**
  - Pembuatan data pembayaran otomatis saat checkout (`PBI-27`), halaman instruksi pembayaran + batas waktu 24 jam (`PBI-28`, `PBI-55`), unggah & riwayat bukti pembayaran (`PBI-29`, `PBI-30`).
  - Cek status pesanan pelanggan (`/cek-status`) + linimasa status (`PBI-33`, `PBI-56`), serta kelola & ubah status pesanan admin (`/admin/pesanan`) dengan penanda *Lewat batas bayar* dan aturan non-COD wajib Lunas (`PBI-31`, `PBI-32`, `PBI-34`).
- **Sprint 5 — Verifikasi Pembayaran, Rekomendasi, Dashboard, Galeri 5 Foto & Keamanan (`PBI-36` s.d. `PBI-42`, `PBI-57`):**
  - **Verifikasi Pembayaran Admin (`PBI-36`):** halaman `/admin/pembayaran`, filter status, pratinjau bukti privat lewat `/admin/bukti/{file}`, riwayat konfirmasi, tombol Terima (status `Lunas` & pesanan non-COD otomatis `Diproses`) dan Tolak wajib alasan.
  - **Pengembalian stok saat pembatalan (`PBI-37`):** pembatalan pesanan di `/admin/pesanan` otomatis mengembalikan stok seluruh item tepat satu kali dalam transaksi yang sama.
  - **Sistem Rekomendasi Produk (`PBI-38`–`PBI-40`):** form preferensi (`/rekomendasi`), kelas terpisah `MesinRekomendasi` (bobot ruangan +3, kebutuhan +3, gaya +2, material +2, ukuran +1; budget & stok disaring di query; skor 0 dieliminasi), dan tampilan hasil terurut kecocokan.
  - **Pengujian & penguatan keamanan (`PBI-41`):** audit SQLi, XSS, CSP, CSRF, brute force, IDOR, dan unggahan re-encode GD — lihat **[docs/ANALISIS-KEAMANAN.md](docs/ANALISIS-KEAMANAN.md)**.
  - **Dashboard Admin (`PBI-42`):** ringkasan operasional (`/admin`) mencakup total produk, pesanan masuk, pembayaran menunggu verifikasi, daftar stok menipis, penjualan bulan ini, serta daftar pesanan & verifikasi terbaru.
  - **Galeri 5 Foto Produk (`PBI-57`):** form produk admin menerima 1 foto utama + maksimal 4 foto tambahan (`foto_produk`) dengan tombol hapus foto tambahan, serta galeri thumbnail di halaman detail produk pelanggan (`galeri.js`).

### Direncanakan pada Sprint Terakhir (Sprint 6)
- **Sprint 6:** Laporan penjualan per periode & ekspor PDF/Excel (`PBI-43`, `PBI-58`), optimasi performa (`PBI-44`), pengujian menyeluruh & SUS (`PBI-45`, `PBI-48`, `PBI-51`), backup otomatis (`PBI-49`), serta deployment hosting & serah terima (`PBI-46`, `PBI-47`, `PBI-50`).

---

## Login admin awal

| URL | Username | Password |
|---|---|---|
| `http://localhost/toko-abimanyu/admin/login` | `admin` | `Abimanyu#2026` |

Segera ganti password lewat menu **Ubah Password** setelah login pertama.

---

## Struktur folder

```
toko-abimanyu/
├── backend/                     ← BACKEND (PHP) — tidak bisa diakses dari browser
│   ├── bootstrap.php            ← autoload, konfigurasi, sesi, error handler, lepas reservasi
│   ├── routes.php               ← daftar URL Sprint 1–5 → Controller
│   ├── config/
│   │   ├── config.example.php   ← templat konfigurasi
│   │   └── config.php           ← konfigurasi bawaan XAMPP
│   ├── cron/
│   │   └── lepas-reservasi.php  ← cron opsional pelepasan reservasi keranjang kedaluwarsa
│   ├── database/
│   │   ├── schema.sql           ← DDL 10 tabel + indeks (9 tabel SKPL + keranjang)
│   │   ├── seed.sql             ← data awal: admin, 8 kategori, 32 produk, 9 pesanan contoh
│   │   ├── migrasi-2026-11-keranjang.sql    ← migrasi tabel keranjang (untuk DB lama)
│   │   └── migrasi-2026-12-kembali-skpl.sql ← migrasi detail_pesanan kembali ke SKPL Revisi D
│   ├── src/
│   │   ├── Core/                ← Router, Database, Session, Csrf, Validator, ImageUploader, Paginator, RateLimiter, AksesPesanan, ...
│   │   ├── Entity/              ← Admin, Kategori, Produk, FotoProduk, PreferensiRekomendasi, Pesanan, DetailPesanan, Pembayaran, RiwayatPembayaran, RiwayatStatusPesanan
│   │   ├── Repository/          ← AdminRepository, KategoriRepository, ProdukRepository, KeranjangRepository, PesananRepository, DetailPesananRepository, PembayaranRepository
│   │   ├── Controller/          ← AuthController, DashboardController, ProdukController, StokController, KeranjangController, PesananController, PembayaranController, RekomendasiController
│   │   └── Service/
│   │       └── MesinRekomendasi.php   ← algoritma rule-based scoring (terpisah, NFR-08)
│   ├── storage/
│   │   ├── bukti/               ← bukti pembayaran privat (disertai 6 contoh bukti transfer)
│   │   ├── logs/                ← log kesalahan server (`app.log`)
│   │   └── ratelimit/           ← jejak anti-spam checkout, login, cek status
│   └── .htaccess                ← memblokir akses langsung browser
│
├── frontend/                    ← FRONTEND (tampilan)
│   ├── views/                   ← template HTML/PHP (lapisan Boundary)
│   │   ├── layouts/             ← kerangka halaman pelanggan, admin, polos
│   │   ├── partials/            ← kartu produk, pagination, badge, flash, instruksi-pembayaran, form-konfirmasi, riwayat-pembayaran, ...
│   │   ├── pelanggan/           ← beranda, katalog, produk, rekomendasi, keranjang, checkout, pembayaran, cek-status, halaman
│   │   ├── admin/               ← auth, dashboard, produk, kategori, stok, atribut, pesanan, pembayaran
│   │   └── errors/              ← 404 & 500
│   ├── tailwind/
│   │   └── app.css              ← sumber CSS + token desain
│   ├── package.json             ← perintah build Tailwind (opsional, pengembangan)
│   ├── package-lock.json
│   └── .htaccess                ← memblokir akses langsung browser
│
├── public/                      ← DOCUMENT ROOT (satu-satunya folder yang dibuka web server)
│   ├── index.php                ← front controller
│   ├── router.php               ← router untuk `php -S` (pengembangan)
│   ├── .htaccess
│   ├── assets/
│   │   ├── css/app.css          ← hasil kompilasi Tailwind (siap pakai)
│   │   ├── js/                  ← core.js, keranjang.js, galeri.js, unggah.js, rekomendasi.js
│   │   ├── fonts/               ← font di-host sendiri (tanpa CDN)
│   │   └── img/                 ← favicon.svg, qris.png
│   └── uploads/
│       ├── .htaccess            ← mematikan eksekusi skrip di folder unggahan
│       └── produk/              ← foto utama & galeri produk unggahan admin
│
├── docs/
│   ├── SETUP.md                 ← panduan instalasi lokal (XAMPP & PHP built-in server)
│   ├── FITUR-DAN-KERUNUTAN.md   ← peta PBI/FR/NFR Sprint 1–5 → file kode
│   ├── KERANJANG-RESERVASI.md   ← dokumentasi & skenario uji keranjang reservasi stok
│   └── ANALISIS-KEAMANAN.md     ← ringkasan audit keamanan & pengujian celah
├── .editorconfig
├── .gitattributes
├── .gitignore
├── .htaccess                    ← agar folder proyek bisa langsung ditaruh di htdocs
└── README.md
```

Detail keterkaitan PBI & kebutuhan SKPL → kode: lihat **[docs/FITUR-DAN-KERUNUTAN.md](docs/FITUR-DAN-KERUNUTAN.md)**.
