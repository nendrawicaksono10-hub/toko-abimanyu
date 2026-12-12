# Panduan Setup Toko Abimanyu

Dokumen ini menjelaskan **apa saja yang harus diinstal** dan **langkah demi langkah** sampai website berjalan di komputer Anda (localhost), lalu cara memindahkannya ke hosting.

---

## 1. Yang perlu diinstal

| Perangkat lunak | Wajib? | Untuk apa | Catatan |
|---|---|---|---|
| **XAMPP 8.2.x** (atau 8.1+) | **Wajib** | Apache + PHP + MySQL/MariaDB + phpMyAdmin | Unduh di apachefriends.org. Alternatif: Laragon. |
| Browser modern (Chrome/Firefox/Edge) | Wajib | Membuka website | |
| Text editor (VS Code) | Disarankan | Mengubah konfigurasi/kode | |
| Node.js 18+ | Opsional | **Hanya** bila Anda mengubah class Tailwind di template | CSS jadi sudah disertakan |
| Composer | Opsional | **Hanya** bila ingin memasang ulang Dompdf/PhpSpreadsheet | Folder `backend/vendor/` sudah disertakan |

Persyaratan PHP: versi **8.1 atau lebih baru** dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `zip` (langkah 3).

---

## 2. Letakkan folder proyek

1. Ekstrak zip.
2. Salin folder **`toko-abimanyu`** ke folder htdocs XAMPP:
   - Windows: `C:\xampp\htdocs\toko-abimanyu`
   - macOS: `/Applications/XAMPP/htdocs/toko-abimanyu`
   - Linux: `/opt/lampp/htdocs/toko-abimanyu`

Pastikan isinya langsung `backend/`, `frontend/`, `public/`, `docs/` (bukan `toko-abimanyu/toko-abimanyu/...`).

---

## 3. Aktifkan ekstensi PHP yang dibutuhkan

1. Buka **XAMPP Control Panel** → baris *Apache* → tombol **Config** → **PHP (php.ini)**.
2. Cari baris berikut dan **hapus tanda `;`** di depannya (bila ada):
   ```ini
   extension=gd
   extension=zip
   extension=mbstring
   extension=fileinfo
   extension=pdo_mysql
   ```
3. Pastikan batas unggah cukup (bawaan XAMPP biasanya sudah cukup):
   ```ini
   upload_max_filesize = 8M
   post_max_size = 40M
   ```
4. Simpan, lalu **Stop** dan **Start** ulang Apache.

---

## 4. Jalankan Apache dan MySQL

Di XAMPP Control Panel klik **Start** pada **Apache** dan **MySQL** sampai keduanya berwarna hijau.

> Port 80 bentrok (mis. dengan Skype/IIS)? Ubah port Apache, lalu buka situs dengan `http://localhost:8080/...`.

---

## 5. Buat database & impor tabel

1. Buka `http://localhost/phpmyadmin`.
2. Klik **New/Baru** → nama database: **`toko_abimanyu`** → collation **`utf8mb4_unicode_ci`** → **Create**.
3. Pilih database `toko_abimanyu` → tab **Import** → pilih berkas
   `toko-abimanyu/backend/database/schema.sql` → **Go/Kirim**.
4. Ulangi tab **Import** untuk berkas `backend/database/seed.sql` (admin, kategori, 32 produk contoh, 9 pesanan contoh).

Hasilnya 10 tabel: `admin, kategori, produk, foto_produk, pesanan, detail_pesanan, pembayaran, riwayat_pembayaran, riwayat_status_pesanan, keranjang`.

---

## 6. Periksa konfigurasi

Buka `backend/config/config.php`. Untuk XAMPP standar, nilai bawaan sudah sesuai:

```php
'db' => [
    'host'     => '127.0.0.1',
    'port'     => 3306,
    'database' => 'toko_abimanyu',
    'username' => 'root',
    'password' => '',          // XAMPP bawaan: kosong
],
```

Sesuaikan juga (boleh nanti):

| Kunci | Isi |
|---|---|
| `whatsapp` | Nomor WA admin, format `6281234567890` (tanpa `+`) |
| `pembayaran.bank_nama`, `nomor_rekening`, `atas_nama` | Rekening tujuan transfer |
| `pembayaran.qris_gambar` | Ganti berkas `public/assets/img/qris.png` dengan QRIS asli |
| `toko.ambang_stok_menipis` | Ambang Stok Menipis (bawaan 5) |
| `toko.batas_waktu_bayar_jam` | Batas waktu bayar Transfer/QRIS (bawaan 24) |
| `toko.sesi_admin_menit` | Sesi admin berakhir tanpa aktivitas (bawaan 30) |
| `atribut` | Pilihan dropdown ruangan / gaya / material / ukuran |

---

## 7. Buka website

| Halaman | URL |
|---|---|
| Toko (pelanggan) | `http://localhost/toko-abimanyu/` |
| Panel admin | `http://localhost/toko-abimanyu/admin/login` |

Login admin awal: **`admin` / `Abimanyu#2026`** → langsung ganti di menu **Ubah Password**.

Coba alur lengkap:
1. Katalog → buka produk → **Tambah ke Keranjang** → **Checkout** → isi data → **Buat Pesanan**.
2. **Lanjut ke Pembayaran** → **Saya Sudah Membayar** → unggah gambar bukti (JPG/PNG/WebP ≤ 2 MB).
3. Masuk admin → **Pembayaran** → **Periksa** → **Terima** → status pesanan otomatis *Diproses*.
4. **Pesanan** → Detail → ubah ke *Dikirim* → *Selesai*.
5. Kembali ke toko → **Cek Status** dengan nomor pesanan + nomor WA → lihat linimasa.
6. Admin → **Laporan Penjualan** → **Ekspor PDF / Excel**.

---

## 8. (Alternatif) Tanpa XAMPP Apache — server bawaan PHP

Bila PHP & MySQL sudah terpasang di PATH:

```bash
cd toko-abimanyu
php -S localhost:8000 -t public public/router.php
```

Buka `http://localhost:8000/`. (Hanya untuk pengembangan.)

---

## 9. Mengubah tampilan (Tailwind CSS) — opsional

CSS siap pakai ada di `public/assets/css/app.css`. Bila Anda menambah/mengubah class Tailwind di `frontend/views/**`:

```bash
cd toko-abimanyu/frontend
npm install          # sekali saja
npm run dev          # mode pantau: CSS dikompilasi ulang setiap menyimpan berkas
npm run build        # versi produksi (diperkecil) sebelum diunggah ke hosting
```

Token desain (warna, font, spasi, radius) ada di `frontend/tailwind/app.css` pada blok `@theme`.

## 10. Memasang ulang pustaka PHP — opsional

```bash
cd toko-abimanyu/backend
composer install --no-dev --optimize-autoloader
```

---

## 10b. Memperbarui instalasi lama (revisi November 2026)

Bila Anda **sudah** memasang versi sebelumnya dan database sudah berisi data:

1. **Cadangkan dulu**: phpMyAdmin → pilih database `toko_abimanyu` → tab **Export** → **Go** (simpan berkas .sql).
2. Simpan salinan `backend/config/config.php` lama Anda (berisi nomor WA, rekening, password MySQL) dan `public/assets/img/qris.png` bila sudah diganti.
3. Hapus folder `toko-abimanyu` lama di `htdocs`, lalu ekstrak zip baru di tempat yang sama.
4. Kembalikan `config.php` dan `qris.png` milik Anda ke lokasinya.
5. Kembalikan juga isi folder unggahan bila ada: `public/uploads/produk/` (foto produk) dan `backend/storage/bukti/` (bukti bayar).
6. ~~Jalankan `migrasi-2026-11.sql`~~ — **usang**, lewati langkah ini (lihat 10d).
7. Buka panel admin dan pastikan halaman berjalan normal.

> Instalasi **baru** tidak perlu migrasi: `schema.sql` sudah memuat perubahan ini.

> **Catatan Desember 2026:** langkah 6 (`migrasi-2026-11.sql`) kini **usang** dan tidak perlu dijalankan lagi. Bila pernah dijalankan, ikuti bagian 10d untuk mengembalikan struktur sesuai SKPL Revisi D.

---

## 10c. Memperbarui ke keranjang dengan reservasi stok (revisi 30 November 2026)

1. Cadangkan database (phpMyAdmin → Export) dan simpan `config.php`, `qris.png`, `public/uploads/produk/`, `backend/storage/bukti/` seperti bagian 10b.
2. Ganti folder proyek dengan versi baru, lalu kembalikan berkas-berkas tadi.
3. Di `config.php` lama Anda, **tambahkan** baris berikut di dalam bagian `'toko' => [ ... ]` (atau salin dari `config.example.php`):
   ```php
   'batas_simpan_keranjang_menit' => 30,
   'maks_unit_per_produk'         => 5,
   'maks_aksi_keranjang'          => 30,
   'maks_aksi_keranjang_menit'    => 10,
   'session_gc_maxlifetime'       => 7200,
   ```
   (Jika lupa, aplikasi tetap memakai nilai bawaan yang sama.)
4. phpMyAdmin → database `toko_abimanyu` → tab **SQL** → jalankan isi `backend/database/migrasi-2026-11-keranjang.sql`. Bila migrasi 10b belum pernah dijalankan, jalankan `migrasi-2026-11.sql` lebih dulu.
5. (Opsional, hosting) buat cron setiap 5 menit: `php /path/toko-abimanyu/backend/cron/lepas-reservasi.php`.

Mulai versi ini angka stok di panel admin berarti **stok tersedia** (stok fisik dikurangi barang di keranjang pelanggan). Penjelasan dan cara menguji: `docs/KERANJANG-RESERVASI.md`.

---

## 10d. Kembali ke SKPL Revisi D (Desember 2026)

Hanya untuk basis data yang **pernah** menjalankan `migrasi-2026-11.sql` (bagian 10b). Instalasi baru dan basis data yang belum pernah menjalankannya tidak perlu langkah ini. `migrasi-2026-11.sql` kini **usang**; jangan dijalankan lagi.

1. phpMyAdmin → database `toko_abimanyu` → tab **SQL**, jalankan dulu:
   ```sql
   SELECT COUNT(*) FROM detail_pesanan WHERE idProduk IS NULL;
   ```
   Jika hasilnya **lebih dari 0**, berhenti: ada pesanan yang produknya sudah terhapus. Laporkan ke tim sebelum melanjutkan.
2. Jika hasilnya **0**: cadangkan basis data (tab **Export**).
3. Jalankan isi `backend/database/migrasi-2026-12-kembali-skpl.sql` **sekali**.

Setelah migrasi, `detail_pesanan` berisi `idDetail, idPesanan, idProduk (NOT NULL), jumlah, subtotal` dengan FK `ON DELETE RESTRICT`, sehingga produk yang sudah pernah dipesan tidak dapat dihapus.

> Cara cepat mengetahui apakah migrasi 10b pernah dijalankan: buka tabel `detail_pesanan` → tab **Structure**. Bila ada kolom `namaProduk`, jalankan bagian ini.

---

## 11. Masalah umum

| Gejala | Penyebab & solusi |
|---|---|
| Semua halaman selain beranda **404 Not Found** | `mod_rewrite` mati atau `AllowOverride None`. Di `C:\xampp\apache\conf\httpd.conf` pastikan `LoadModule rewrite_module ...` tidak diberi `#`, dan blok `<Directory "C:/xampp/htdocs">` memakai `AllowOverride All`. Restart Apache. |
| Halaman "Layanan Sedang Gangguan" | MySQL belum Start, nama database salah, atau password MySQL tidak sesuai `config.php`. |
| Tampilan berantakan tanpa gaya | Akses lewat `http://localhost/toko-abimanyu/` (bukan membuka berkas langsung). Pastikan `public/assets/css/app.css` ada. |
| Ekspor PDF/Excel gagal | Ekstensi `gd`/`zip` belum aktif (langkah 3), atau folder `backend/vendor` terhapus (jalankan `composer install`). |
| Unggah foto ditolak | Hanya JPG/PNG/WebP maks. 2 MB; jenis berkas diperiksa dari isinya. |
| "Terlalu banyak pesanan dalam waktu singkat" | Proteksi anti-spam (maks. 3 pesanan/10 menit). Tunggu 10 menit, atau hapus isi `backend/storage/ratelimit/` saat pengujian. |
| Ingin melihat detail error | `config.php` → `'env' => 'development'` **dan** buka dari komputer server itu sendiri (`localhost`). Dari HP/komputer lain detail tidak pernah ditampilkan. Log lengkap di `backend/storage/logs/app.log`. |
| "Terlalu banyak percobaan login gagal" | Proteksi brute force: 5 kali salah dalam 15 menit. Tunggu 15 menit, atau hapus isi `backend/storage/ratelimit/`. |
| Cek Status: "Terlalu banyak percobaan" | 10 pencarian gagal dalam 10 menit. Tunggu, atau hapus isi `backend/storage/ratelimit/`. |
| Error "Unknown column 'namaProduk'" atau checkout gagal setelah update | Struktur `detail_pesanan` belum sesuai — lihat bagian 10d. |
| "Produk Tidak Dapat Dihapus" | Sesuai SKPL FR-13: produk sudah tercatat di riwayat pesanan. Gunakan tombol **Nonaktifkan**. |
| "Kategori Tidak Dapat Dihapus" | Kategori masih dipakai produk (aktif maupun nonaktif). Pindahkan produk lewat form ubah produk, atau biarkan kategorinya. |
| Error "Table 'toko_abimanyu.keranjang' doesn't exist" | Migrasi keranjang belum dijalankan — lihat bagian 10c. |
| "Terlalu banyak perubahan keranjang" | Batas 30 aksi keranjang per 10 menit. Tunggu, atau hapus isi `backend/storage/ratelimit/`. |
| Stok admin terlihat berkurang padahal belum ada pesanan | Normal: barang sedang di keranjang pelanggan (lihat kolom *Di Keranjang*). Stok kembali otomatis setelah 30 menit bila tidak di-checkout. |

---

## 12. Lupa password admin

Sistem sengaja tidak menyediakan "lupa password" (SKPL 2.5). Reset oleh pengembang:

1. Buat hash di terminal (XAMPP: tombol **Shell**):
   ```bash
   php -r "echo password_hash('PasswordBaru123!', PASSWORD_DEFAULT), PHP_EOL;"
   ```
2. phpMyAdmin → tabel `admin` → tab SQL:
   ```sql
   UPDATE admin SET password = '<hasil hash>' WHERE username = 'admin';
   ```

Menambah admin lain: `INSERT INTO admin (username, password) VALUES ('nama', '<hash>');`

---

## 13. Sebelum dipakai sungguhan: hapus data contoh

Pesanan & produk contoh berguna untuk uji coba. Sebelum serah terima ke mitra:

```sql
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE riwayat_status_pesanan; TRUNCATE riwayat_pembayaran; TRUNCATE pembayaran;
TRUNCATE detail_pesanan; TRUNCATE pesanan;
TRUNCATE foto_produk; TRUNCATE produk;     -- hapus juga produk contoh bila perlu
SET FOREIGN_KEY_CHECKS = 1;
```

Lalu kosongkan `backend/storage/bukti/` (kecuali `.gitkeep`).

---

## 14. Deployment ke hosting (cPanel / VPS)

1. **Hosting**: PHP 8.1+, MySQL 8 / MariaDB, SSL, cron job, phpMyAdmin. Domain atas nama mitra.
2. **Unggah** seluruh folder proyek (FTP/File Manager/Git). Paling aman:
   - Letakkan proyek di luar `public_html`, mis. `/home/akun/toko-abimanyu/`.
   - Arahkan **document root** domain ke `/home/akun/toko-abimanyu/public` (menu *Domains* di cPanel).
   - Bila document root tidak bisa diubah: unggah seluruh proyek ke dalam `public_html/` — berkas `.htaccess` akar otomatis mengarahkan ke `public/` dan memblokir `backend/` serta `frontend/`.
3. **Database**: buat database + user khusus (hak akses hanya ke database itu), impor `schema.sql` lalu `seed.sql` (atau hanya bagian admin & kategori).
4. **Konfigurasi** `backend/config/config.php`:
   ```php
   'env' => 'production',      // sembunyikan detail error
   'force_https' => true,      // alihkan HTTP → HTTPS
   ```
   dan isi kredensial DB, rekening, QRIS, WhatsApp.
5. **Izin folder**: `public/uploads/produk/`, `backend/storage/bukti/`, `backend/storage/logs/`, `backend/storage/ratelimit/` harus dapat ditulis PHP (755/775).
6. **SSL**: aktifkan Let's Encrypt/AutoSSL di cPanel.
7. **Backup harian (NFR-10)**: sunting variabel di `backend/scripts/backup.sh`, lalu buat cron:
   ```
   0 2 * * * /home/akun/toko-abimanyu/backend/scripts/backup.sh >> /home/akun/backup.log 2>&1
   ```
   Skrip menyimpan 7 salinan terakhir; salin hasilnya ke penyimpanan lain secara berkala dan uji pemulihan (impor `.sql.gz` ke database uji) minimal sekali.
8. Uji dari ponsel & desktop: katalog, checkout, pembayaran, panel admin.
