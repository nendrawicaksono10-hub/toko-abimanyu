# Analisis Keamanan & Celah Program — Toko Abimanyu

Revisi November 2026. Dokumen ini merangkum hasil pemeriksaan seluruh kode (backend, template, JavaScript, skema basis data): celah yang ditemukan, perbaikan yang dibuat, dan risiko yang masih tersisa.

---

## 1. Celah fungsional (sejenis "riwayat ikut terhapus")

| # | Temuan | Dampak sebelum | Perbaikan |
|---|---|---|---|
| F1 | Penghapusan produk & kategori. | — | Sesuai SKPL Revisi D: produk berriwayat pesanan dan kategori yang masih dipakai **ditolak** (pesan MsgHapusDitolak / MsgKategoriDipakai); FK `RESTRICT` menjadi pengaman terakhir. Produk cukup dinonaktifkan. |
| F4 | Pencarian hanya mencocokkan frasa utuh dan peka huruf besar/kecil. | "MEJA" atau "meja  jati" tidak menemukan produk. | Pencarian per kata, huruf besar/kecil diabaikan, hanya pada nama produk untuk katalog (FR-03); admin tetap multi-kolom. |
| F6 | Keranjang berisi produk yang lalu dihapus/dinonaktifkan admin. | — (sudah aman sejak versi awal) | Checkout memeriksa ulang keberadaan, status aktif, dan stok dari basis data; stok dikurangi secara atomik (`UPDATE ... WHERE stok >= ?`). |

---

## 2. SQL Injection

**Hasil: tidak ditemukan celah.**

- Seluruh query yang memuat input pengguna memakai **PDO prepared statement** dengan `ATTR_EMULATE_PREPARES = false` (prepare asli di server MySQL) dan `ERRMODE_EXCEPTION`.
- Bagian query yang tidak bisa diikat sebagai parameter sudah dibatasi:
  - `ORDER BY` → daftar putih `ProdukRepository::URUTAN` (nilai dari pengguna hanya dipakai sebagai kunci array).
  - `LIMIT/OFFSET`, `INTERVAL n HOUR` → bilangan bulat dari kode/konfigurasi (`int`).
  - `IN (...)` → placeholder `?` yang dibuat sesuai jumlah, atau `intval` per elemen.
  - Nama kolom atribut → daftar putih (`ruangan`, `gaya`, `material`, `ukuran`).
- Karakter khusus `LIKE` (`%`, `_`) di-escape dengan karakter escape `!` yang dinyatakan eksplisit (`ESCAPE '!'`), sehingga aman di semua `sql_mode` (termasuk `NO_BACKSLASH_ESCAPES`).
- Uji: `katalog?q=' OR 1=1--`, `q=100%`, `q=a_b` → diperlakukan sebagai teks biasa (0 hasil, tanpa error).

## 3. Cross-Site Scripting (XSS)

- Semua keluaran dinamis di template melewati `e()` (`htmlspecialchars` + `ENT_QUOTES | ENT_SUBSTITUTE`, UTF-8). Pemeriksaan seluruh `<?= $...` tanpa `e()` hanya menemukan angka, kelas CSS tetap, atau HTML yang dibangun dari nilai ter-escape.
- Tidak ada skrip inline maupun atribut `onclick`/`onerror` (fallback gambar dipindah ke `core.js`).
- **Baru:** header **Content-Security-Policy** `script-src 'self'` — kalaupun suatu saat ada teks yang lolos escape, browser menolak menjalankan skrip sisipan.
- Pesan WhatsApp dibangun dengan `rawurlencode`.

## 4. CSRF & alur form

- Token CSRF 256-bit per sesi, diperiksa router untuk **setiap** POST (`hash_equals`).
- **Baru:** token diganti saat login dan otomatis baru setelah logout.
- Token sekali pakai mencegah pesanan ganda saat tombol diklik dua kali; cookie sesi `SameSite=Lax`.

## 5. Autentikasi & sesi admin

| Kontrol | Status |
|---|---|
| Password di-hash (bcrypt, `password_hash`) | Sudah ada; **baru:** `password_needs_rehash` memperbarui hash otomatis bila standar PHP naik |
| Pesan login tidak membedakan username/password salah; waktu verifikasi disamakan | Sudah ada |
| **Batas percobaan login: 5 kali gagal / 15 menit per sesi & per IP** | **Baru** |
| `session_regenerate_id` setelah login & ganti password | Sudah ada |
| Cookie `HttpOnly`, `SameSite=Lax`, `Secure` saat HTTPS, `use_strict_mode` | Sudah ada |
| Sesi berakhir 30 menit tanpa aktivitas; halaman admin `no-store` | Sudah ada |
| **Peringatan bila masih memakai password bawaan** `Abimanyu#2026` | **Baru** |

## 6. Kontrol akses (IDOR)

- Semua rute `/admin/*` melewati middleware `AuthController::cekSesi`.
- Halaman pesanan/pembayaran pelanggan hanya bisa dibuka setelah membuktikan **nomor pesanan + nomor WhatsApp** (disimpan di sesi oleh `AksesPesanan`); mengganti angka ID di URL tidak membuka pesanan orang lain.
- **Baru:** pencarian Cek Status dibatasi **10 kali gagal / 10 menit** agar nomor pesanan tidak bisa ditebak beruntun.
- Bukti pembayaran disimpan **di luar** `public/` dan hanya dilayani lewat `/admin/bukti/{file}` (nama harus 32 heksa + ekstensi gambar dan tercatat di basis data; **baru:** tipe isi diperiksa ulang sebelum dikirim).

## 7. Unggahan berkas

- Tipe diperiksa dari **isi** berkas (`finfo` + `getimagesize`), bukan ekstensi; hanya JPG/PNG/WebP; maks. 2 MB; nama berkas diacak 128-bit.
- Folder `uploads/` diberi `.htaccess` yang mematikan eksekusi PHP.
- **Baru:** batas resolusi 24 MP (mencegah *decompression bomb*) dan **re-encode dengan GD** sehingga metadata EXIF (mis. lokasi GPS dari HP) dan sisipan kode di dalam gambar terbuang.

## 8. Kebocoran informasi & header

- **Baru:** `display_errors` selalu mati; detail teknis di halaman error hanya tampil bila `env = development` **dan** diakses dari komputer server sendiri (`127.0.0.1`). Pengunjung dari HP/jaringan lain hanya melihat pesan umum.
- **Baru:** header `X-Powered-By` dihapus, ditambah `Permissions-Policy` dan `Strict-Transport-Security` (saat HTTPS).
- Sudah ada: `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, folder `backend/` diblokir `.htaccess`.

## 9. Race condition & integritas data

- Pengurangan stok atomik di dalam transaksi; produk dikunci berurutan berdasarkan ID untuk menghindari deadlock.
- Verifikasi pembayaran memakai `SELECT ... FOR UPDATE` sehingga dua admin tidak bisa memproses bukti yang sama bersamaan.
- Harga & total selalu dihitung ulang di server dari basis data (harga dari browser diabaikan).

## 10. Anti-spam

- Honeypot + batas 3 pesanan / 10 menit per sesi & IP (FR-31), batas login, batas cek status.

---

## 11. Risiko yang masih tersisa & rekomendasi

| Risiko | Tingkat | Rekomendasi |
|---|---|---|
| Password MySQL `root` kosong (bawaan XAMPP) | Tinggi bila komputer dapat diakses jaringan | Di hosting, buat user MySQL khusus dengan password kuat dan isi di `config.php`. |
| Password admin bawaan belum diganti | Tinggi | Ganti segera (panel sudah menampilkan peringatan). |
| Situs berjalan di HTTP (tanpa SSL) | Sedang | Di hosting aktifkan SSL lalu set `force_https => true` dan `env => production`. |
| Pembatas percobaan berbasis IP; pengguna di balik satu IP (Wi-Fi kantor) berbagi kuota | Rendah | Bila perlu, longgarkan angka di `AuthController`/`PesananController`. |
| `X-Forwarded-Proto` dipercaya untuk deteksi HTTPS | Rendah | Hanya berpengaruh pada flag cookie `Secure`; abaikan di XAMPP, sesuaikan bila memakai proxy. |
| CSP masih mengizinkan `style-src 'unsafe-inline'` | Rendah | Diperlukan untuk beberapa atribut `style` (lebar bar). Skrip tetap dikunci. |
| Tidak ada 2FA admin | Rendah | Di luar ruang lingkup SKPL. |
| Cadangan basis data tidak otomatis | Sedang | Lakukan Export phpMyAdmin rutin (mis. mingguan). |

## 12. Cara menguji ulang

1. Pencarian: `meja`, `MEJA`, `  meja   jati `, `kayu jati minimalis` → hasil sama untuk huruf besar/kecil.
2. SQLi: `katalog?q=' OR 1=1--` → 0 hasil, tanpa error.
3. Login salah 6 kali → muncul "Terlalu banyak percobaan login gagal".
4. Hapus produk yang ada di pesanan lama → ditolak dengan pesan "Produk Tidak Dapat Dihapus…"; pesanan lama tetap tampil utuh.
5. Header: `curl -I http://localhost/toko-abimanyu/` → ada `Content-Security-Policy`, tidak ada `X-Powered-By`.
