# Toko Abimanyu — Website E-Commerce & Sistem Rekomendasi Produk (Progres Sprint 1–4)

Implementasi dokumen **SKPL-DPPL SKPL-0001 Revisi D** (Website E-Commerce & Sistem Rekomendasi Produk UMKM Perabotan Rumah) pada tahap penyelesaian **Sprint 1 hingga Sprint 4**.

| Lapisan    | Teknologi |
|------------|-----------|
| Backend    | PHP 8.1+ native (tanpa framework), PDO + prepared statement, pola **Boundary – Controller – Repository – Entity** |
| Basis data | MySQL 8.0 / MariaDB 10.4+ (InnoDB, utf8mb4) — 10 tabel (9 sesuai kamus data + `keranjang`) |
| Frontend   | HTML (template PHP) + **Tailwind CSS v4** (dikompilasi jadi 1 file CSS) + JavaScript murni |

> **Mulai cepat (XAMPP, tanpa Composer / Node.js):**
> 1. Clone repositori ini atau klik **Code → Download ZIP**, lalu letakkan folder `toko-abimanyu/` di dalam `htdocs` XAMPP.
> 2. Buat database `toko_abimanyu` di phpMyAdmin, lalu impor `backend/database/schema.sql` diikuti `backend/database/seed.sql`.
> 3. Buka `http://localhost/toko-abimanyu/` (konfigurasi bawaan XAMPP di `backend/config/config.php` sudah disertakan).
>
> Panduan lengkap: baca **[docs/SETUP.md](docs/SETUP.md)**.

---

## Status Progres Backlog

### Selesai (Sprint 1 – Sprint 4)

- **Sprint 1 — Fondasi, Autentikasi & Kategori (`PBI-01` s.d. `PBI-09`):**
  - Struktur proyek berlapis (`backend/`, `frontend/`, `public/`, `docs/`), konfigurasi di luar `public/`.
  - Skema basis data 10 tabel (`schema.sql`) + data awal admin, 8 kategori, 32 produk contoh, dan 9 pesanan contoh (`seed.sql`).
  - Koneksi PDO prepared statement + penanganan error terpusat (`ErrorHandler`, halaman `404` & `500`).
  - Layout responsif HP/tablet/desktop (`pelanggan`, `admin`, `polos`).
  - Login admin (`password_verify`, regenerasi sesi, rate limit), proteksi halaman admin + token CSRF, dan logout admin.
  - Manajemen kategori admin (tambah, ubah, hapus dengan validasi kategori terpakai sesuai SKPL Revisi D).
- **Sprint 2 — Katalog & Manajemen Produk (`PBI-10` s.d. `PBI-17`):**
  - Manajemen produk admin (tambah, ubah tanpa menimpa stok tersedia, hapus dengan proteksi riwayat pesanan) + unggah foto utama (JPG/PNG/WebP maks. 2 MB, validasi isi berkas, nama acak).
  - Halaman beranda (produk unggulan & kategori populer), katalog produk aktif, detail produk, pencarian nama produk (`FR-03`), dan filter per kategori.
  - Ubah password admin dengan verifikasi password lama & penyimpanan hash.
- **Sprint 3 — Stok, Keranjang Reservasi & Checkout (`PBI-18` s.d. `PBI-26`, `PBI-52` s.d. `PBI-54`):**
  - Manajemen stok produk admin (`Stok Tersedia` + kolom `Di Keranjang`) + peringatan stok menipis (`ambang_stok_menipis = 5`).
  - Pengelolaan atribut rekomendasi (`ruangan`, `gaya`, `material`, `ukuran`, dan dimensi P × L × T) pada form produk & halaman `/admin/atribut`.
  - Nonaktifkan/aktifkan kembali produk (`PBI-52`), pagination (12 katalog / 20 admin) & urutan katalog (`PBI-53`).
  - Keranjang belanja dengan **reservasi stok 30 menit** di tabel `keranjang` (maks. 5 unit/produk, maks. 30 aksi/10 menit, pelepasan otomatis di `bootstrap.php` + cron opsional `backend/cron/lepas-reservasi.php`; detail di **[docs/KERANJANG-RESERVASI.md](docs/KERANJANG-RESERVASI.md)**).
  - Form checkout + metode pembayaran (`Transfer Bank`, `QRIS`, `COD`), Kebijakan Privasi & normalisasi WA (`PBI-54`), anti-spam (`PBI-25`), transaksi atomik pesanan, konfirmasi `ORD-nnnnnn`, dan tombol WhatsApp otomatis (`PBI-26`).
- **Sprint 4 — Pembayaran Pelanggan, Cek Status & Kelola Pesanan Admin (`PBI-27` s.d. `PBI-35`, `PBI-55`, `PBI-56`):**
  - Pembuatan baris `pembayaran` otomatis (`Belum Dibayar`) dalam transaksi checkout (`PBI-27`).
  - Halaman instruksi pembayaran (`/pembayaran/{id}`) sesuai metode Transfer Bank, QRIS, atau COD beserta batas waktu pembayaran 24 jam (`PBI-28`, `PBI-55`).
  - Unggah bukti pembayaran non-COD (`/pembayaran/{id}/konfirmasi`) dengan validasi tipe/ukuran & penyimpanan privat di `backend/storage/bukti/` (`PBI-29`), serta riwayat bukti pembayaran yang tidak saling menimpa (`PBI-30`).
  - Halaman Cek Status Pesanan pelanggan (`/cek-status`) berdasarkan nomor pesanan + nomor WhatsApp, menampilkan status pesanan, status pembayaran, instruksi/unggah bukti, dan linimasa status (`PBI-33`, `PBI-56`).
  - Panel Admin **Kelola Pesanan** (`/admin/pesanan`) dengan filter status, pencarian, penanda **Lewat batas bayar** (> 24 jam), rincian pesanan + linimasa status, serta ubah status sesuai Tabel 4.10 dengan aturan non-COD hanya boleh *Diproses* setelah pembayaran *Lunas* (`PBI-31`, `PBI-32`, `PBI-34`, `PBI-55`, `PBI-56`).

### Direncanakan pada Sprint Berikutnya (Sprint 5 – Sprint 6)
- **Sprint 5:** Verifikasi pembayaran admin (`/admin/pembayaran`, terima/tolak bukti, `PBI-36`), pengembalian stok otomatis saat pembatalan (`PBI-37`), mesin rekomendasi rule-based (`PBI-38`–`PBI-40`), pengujian keamanan menyeluruh (`PBI-41`), dashboard admin (`PBI-42`), dan galeri 5 foto produk (`PBI-57`).
- **Sprint 6:** Laporan penjualan & ekspor PDF/Excel (`PBI-43`, `PBI-58`), optimasi performa, pengujian menyeluruh & SUS, backup otomatis, dan deployment hosting.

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
│   ├── routes.php               ← daftar URL Sprint 1–4 → Controller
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
│   │   ├── Entity/              ← Admin, Kategori, Produk, Pesanan, DetailPesanan, Pembayaran, RiwayatPembayaran, RiwayatStatusPesanan
│   │   ├── Repository/          ← AdminRepository, KategoriRepository, ProdukRepository, KeranjangRepository, PesananRepository, DetailPesananRepository, PembayaranRepository
│   │   └── Controller/          ← AuthController, ProdukController, StokController, KeranjangController, PesananController, PembayaranController
│   ├── storage/
│   │   ├── bukti/               ← bukti pembayaran unggahan pelanggan (privat, di luar public/)
│   │   ├── logs/                ← log kesalahan server (`app.log`)
│   │   └── ratelimit/           ← jejak anti-spam checkout, login, cek status
│   └── .htaccess                ← memblokir akses langsung browser
│
├── frontend/                    ← FRONTEND (tampilan)
│   ├── views/                   ← template HTML/PHP (lapisan Boundary)
│   │   ├── layouts/             ← kerangka halaman pelanggan, admin, polos
│   │   ├── partials/            ← kartu produk, pagination, badge, flash, instruksi-pembayaran, form-konfirmasi, riwayat-pembayaran, ...
│   │   ├── pelanggan/           ← beranda, katalog, produk, keranjang, checkout, pembayaran, cek-status, halaman
│   │   ├── admin/               ← auth, produk, kategori, stok, atribut, pesanan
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
│   │   ├── js/                  ← core.js, keranjang.js, unggah.js
│   │   ├── fonts/               ← font di-host sendiri (tanpa CDN)
│   │   └── img/                 ← favicon.svg, qris.png
│   └── uploads/
│       ├── .htaccess            ← mematikan eksekusi skrip di folder unggahan
│       └── produk/              ← foto utama produk unggahan admin
│
├── docs/
│   ├── SETUP.md                 ← panduan instalasi lokal (XAMPP & PHP built-in server)
│   ├── FITUR-DAN-KERUNUTAN.md   ← peta PBI/FR/NFR Sprint 1–4 → file kode
│   └── KERANJANG-RESERVASI.md   ← dokumentasi & skenario uji keranjang reservasi stok
├── .editorconfig
├── .gitattributes
├── .gitignore
├── .htaccess                    ← agar folder proyek bisa langsung ditaruh di htdocs
└── README.md
```

Detail keterkaitan PBI & kebutuhan SKPL → kode: lihat **[docs/FITUR-DAN-KERUNUTAN.md](docs/FITUR-DAN-KERUNUTAN.md)**.
