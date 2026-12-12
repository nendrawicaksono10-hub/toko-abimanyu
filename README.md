# Toko Abimanyu — Website E-Commerce & Sistem Rekomendasi Produk

Implementasi dokumen **SKPL-DPPL SKPL-0001 Revisi D** (Website E-Commerce & Sistem Rekomendasi Produk UMKM Perabotan Rumah).

| Lapisan   | Teknologi |
|-----------|-----------|
| Backend   | PHP 8.1+ native (tanpa framework), PDO + prepared statement, pola **Boundary – Controller – Repository – Entity** |
| Basis data| MySQL 8.0 / MariaDB 10.4+ (InnoDB, utf8mb4) — 10 tabel (9 sesuai kamus data + `keranjang`) |
| Frontend  | HTML (template PHP) + **Tailwind CSS v4** (dikompilasi jadi 1 file CSS) + JavaScript murni |
| Ekspor    | Dompdf (PDF) & PhpSpreadsheet (Excel .xlsx) via Composer — **sudah disertakan di `backend/vendor/`** |

> **Mulai cepat:** baca **[docs/SETUP.md](docs/SETUP.md)** — langkah lengkap dari instalasi XAMPP sampai website berjalan.
>
> **Siap langsung dijalankan di XAMPP (tanpa Composer / Node.js):**
> 1. Clone repositori ini atau klik **Code → Download ZIP**, lalu letakkan folder `toko-abimanyu/` di `htdocs` XAMPP.
> 2. Buat database `toko_abimanyu` di phpMyAdmin, lalu impor `backend/database/schema.sql` dan `backend/database/seed.sql`.
> 3. Buka `http://localhost/toko-abimanyu/` (konfigurasi bawaan XAMPP di `backend/config/config.php` dan pustaka `backend/vendor/` sudah disertakan).
>
> **Sudah memakai versi sebelumnya?** Ikuti **SETUP.md bagian 10c** (`backend/database/migrasi-2026-11-keranjang.sql`) dan **10d** (`backend/database/migrasi-2026-12-kembali-skpl.sql` bila pernah menjalankan migrasi November lama).

### Revisi Desember 2026 — Penyesuaian SKPL-0001 Revisi D

- Produk yang sudah tercatat di riwayat pesanan **tidak dapat dihapus** (nonaktifkan saja); kategori yang masih dipakai produk **tidak dapat dihapus** (FR-13, FR-14, FR-42).
- `detail_pesanan` kembali sesuai Tabel 4.14. **Basis data yang pernah menjalankan `migrasi-2026-11.sql` wajib menjalankan `backend/database/migrasi-2026-12-kembali-skpl.sql`** (lihat SETUP.md bagian 10d).
- Form ubah produk tidak lagi menimpa stok tersedia; stok diubah lewat menu Manajemen Stok.
- Pencarian katalog pelanggan hanya berdasarkan nama produk (FR-03, Query #1); pencarian admin tetap mencakup kategori/material/ruangan/gaya.

### Revisi 30 November 2026 — Keranjang dengan reservasi stok

- Stok langsung berkurang saat produk masuk keranjang; barang disimpan **30 menit** sejak keranjang terakhir diubah, lalu otomatis dikembalikan bila tidak di-checkout.
- Maks. 5 unit per produk dan 30 aksi keranjang per 10 menit. Checkout tidak mengurangi stok lagi.
- Halaman Stok admin menampilkan kolom **Di Keranjang**; nilai yang diisi admin adalah **stok tersedia**.
- **Instalasi lama wajib menjalankan** `backend/database/migrasi-2026-11-keranjang.sql` (lihat SETUP.md bagian 10c). Detail & cara uji 8 kasus: **[docs/KERANJANG-RESERVASI.md](docs/KERANJANG-RESERVASI.md)**.

### Revisi November 2026

- Tampilan baru "Earthy Warm Editorial" untuk seluruh halaman pelanggan & admin ([docs/PERUBAHAN-FRONTEND.md](docs/PERUBAHAN-FRONTEND.md)).
- Pencarian tidak lagi sensitif: huruf besar/kecil diabaikan dan kata dicocokkan satu per satu (sejak Revisi D hanya pada nama produk untuk katalog pelanggan).
- Penguatan keamanan: batas percobaan login & cek status, CSP, rotasi token CSRF, re-encode gambar unggahan, detail error hanya untuk akses lokal. Lihat **[docs/ANALISIS-KEAMANAN.md](docs/ANALISIS-KEAMANAN.md)**.

---

## Login admin awal

| URL | Username | Password |
|-----|----------|----------|
| `http://localhost/toko-abimanyu/admin/login` | `admin` | `Abimanyu#2026` |

Segera ganti password lewat menu **Ubah Password** setelah login pertama.

---

## Struktur folder

```
toko-abimanyu/
├── backend/                 ← BACKEND (PHP) — tidak bisa diakses dari browser
│   ├── bootstrap.php        ← autoload, konfigurasi, sesi, error handler
│   ├── routes.php           ← daftar seluruh URL → Controller
│   ├── config/
│   │   ├── config.example.php
│   │   └── config.php       ← kredensial DB, rekening, QRIS, WhatsApp, ambang stok, batas keranjang
│   ├── cron/
│   │   └── lepas-reservasi.php ← cron opsional pelepasan reservasi keranjang kedaluwarsa
│   ├── database/
│   │   ├── schema.sql       ← DDL 10 tabel + indeks (SKPL 4.6 + keranjang)
│   │   ├── seed.sql         ← data awal: admin, 8 kategori, 32 produk, 9 pesanan contoh
│   │   ├── migrasi-2026-11-keranjang.sql    ← migrasi tabel keranjang untuk instalasi lama
│   │   └── migrasi-2026-12-kembali-skpl.sql ← migrasi kembali ke SKPL Revisi D (bila perlu)
│   ├── src/
│   │   ├── Core/            ← infrastruktur: Router, Database, Session, Csrf, Validator, ImageUploader, ...
│   │   ├── Entity/          ← Produk, Kategori, Pesanan, DetailPesanan, Pembayaran, RiwayatPembayaran, ...
│   │   ├── Repository/      ← akses data per tabel (SQL ada di sini)
│   │   ├── Controller/      ← logika per fitur (Produk, Keranjang, Pesanan, Pembayaran, Rekomendasi, Stok, Laporan, Auth, Dashboard)
│   │   └── Service/
│   │       └── MesinRekomendasi.php   ← algoritma rule-based scoring (terpisah, NFR-08)
│   ├── storage/
│   │   ├── bukti/           ← bukti pembayaran (PRIVAT, hanya admin)
│   │   ├── logs/app.log     ← log kesalahan server
│   │   └── ratelimit/       ← jejak anti-spam pesanan
│   ├── scripts/backup.sh    ← backup harian DB + unggahan (NFR-10)
│   ├── composer.json
│   └── vendor/              ← Dompdf & PhpSpreadsheet (sudah terpasang)
│
├── frontend/                ← FRONTEND (tampilan)
│   ├── views/               ← template HTML/PHP (lapisan Boundary)
│   │   ├── layouts/         ← kerangka halaman pelanggan, admin, polos
│   │   ├── partials/        ← komponen bersama (kartu produk, pagination, badge, ...)
│   │   ├── pelanggan/       ← satu folder per fitur: beranda, katalog, produk, keranjang,
│   │   │                       checkout, pembayaran, cek-status, rekomendasi, halaman
│   │   ├── admin/           ← auth, dashboard, produk, kategori, stok, atribut,
│   │   │                       pesanan, pembayaran, laporan
│   │   └── errors/          ← 404 & 500
│   ├── tailwind/app.css     ← sumber CSS + token desain (warna, font, spasi)
│   └── package.json         ← perintah build Tailwind (hanya untuk pengembangan)
│
├── public/                  ← DOCUMENT ROOT (satu-satunya folder yang dibuka web server)
│   ├── index.php            ← front controller
│   ├── router.php           ← router untuk `php -S` (pengembangan)
│   ├── .htaccess
│   ├── assets/
│   │   ├── css/app.css      ← hasil kompilasi Tailwind (sudah jadi)
│   │   ├── js/              ← JS per fitur: core, keranjang, galeri, unggah, rekomendasi
│   │   ├── fonts/           ← font di-host sendiri (tanpa CDN)
│   │   └── img/             ← favicon, qris.png (GANTI dengan QRIS asli)
│   └── uploads/produk/      ← foto produk (eksekusi skrip dimatikan)
│
├── docs/
│   ├── SETUP.md             ← panduan instalasi & deployment
│   ├── FITUR-DAN-KERUNUTAN.md ← peta FR/UI/kelas SKPL → file kode
│   ├── KERANJANG-RESERVASI.md ← dokumentasi & uji keranjang reservasi stok
│   ├── ANALISIS-KEAMANAN.md ← ringkasan audit keamanan & mitigasi celah
│   └── PERUBAHAN-FRONTEND.md  ← apa yang dihapus/ditambah dari mockup
├── .editorconfig
├── .gitattributes
├── .gitignore
└── .htaccess                ← agar folder proyek bisa langsung ditaruh di htdocs
```

### Alur satu permintaan

```
Browser → public/index.php → bootstrap (lepas reservasi kedaluwarsa) → Router (cek CSRF & sesi admin)
       → Controller (validasi, logika, transaksi)
       → Repository (SQL via PDO) ↔ MySQL
       → View di frontend/views (Boundary) → HTML ke browser
```

Contoh fitur **checkout**: `routes.php` (`POST /checkout`) → `PesananController::buatPesanan()` → `KeranjangRepository::findBySesiForUpdate()`, `PesananRepository`, `DetailPesananRepository`, `PembayaranRepository`, `KeranjangRepository::hapusBySesi()` → view `frontend/views/pelanggan/checkout/berhasil.php`.

---

## Ringkasan fitur

**Pelanggan (tanpa login):** beranda (produk unggulan & kategori populer), katalog 12/halaman dengan pencarian, filter kategori & urutan, detail produk + galeri 5 foto, keranjang (tabel keranjang, disimpan 30 menit), checkout dengan persetujuan privasi & anti-spam, pembayaran Transfer Bank / QRIS / COD + unggah bukti, cek status pesanan (ID + nomor WA) dengan linimasa, rekomendasi produk rule-based, tautan WhatsApp otomatis, halaman Kebijakan Privasi.

**Admin:** login/logout/ubah password (sesi 30 menit), dashboard, CRUD produk + foto + nonaktifkan, kategori, stok + peringatan stok menipis, atribut rekomendasi, kelola pesanan + alur status + pengembalian stok + penanda lewat batas bayar, verifikasi pembayaran + riwayat bukti, laporan penjualan + ekspor PDF/Excel.

Detail per kebutuhan (FR-01 s.d. FR-47, NFR-01 s.d. NFR-11): lihat **[docs/FITUR-DAN-KERUNUTAN.md](docs/FITUR-DAN-KERUNUTAN.md)**.

---

## Pengaturan yang wajib disesuaikan

Semua di `backend/config/config.php`:

- `db` — nama database, user, password MySQL
- `whatsapp` — nomor WA admin, format `628xxxxxxxxxx`
- `pembayaran` — nama bank, nomor rekening, atas nama
- `public/assets/img/qris.png` — **ganti** dengan gambar QRIS asli milik toko
- `app.env` → `production` dan `app.force_https` → `true` saat sudah di hosting ber-SSL
