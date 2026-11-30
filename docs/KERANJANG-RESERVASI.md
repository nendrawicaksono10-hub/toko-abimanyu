# Keranjang dengan Reservasi Stok

Revisi 30 November 2026.

## Ringkasan perubahan

| Sebelumnya | Sekarang |
|---|---|
| Isi keranjang di `$_SESSION['keranjang']` | Tabel `keranjang` (session hanya pengenal: `idSesi = session_id()`) |
| Stok berkurang saat checkout | Stok berkurang **saat barang masuk keranjang** |
| Keranjang tidak punya batas waktu | Barang disimpan **30 menit sejak keranjang terakhir diubah**; habis → stok kembali otomatis, item dihapus |
| Tanpa batas jumlah | Maks. **5 unit per produk**, maks. **30 aksi keranjang per 10 menit** per sesi/alamat IP |
| `produk.stok` = stok fisik | `produk.stok` = **stok tersedia** = stok fisik − unit di keranjang |

## Berkas yang dibuat / diubah

| Berkas | Isi perubahan |
|---|---|
| `backend/database/migrasi-2026-11-keranjang.sql` (baru) | Membuat tabel `keranjang` pada database lama (aman dijalankan ulang: `IF NOT EXISTS`) |
| `backend/database/schema.sql` | Tabel `keranjang` untuk instalasi baru (+ `DROP TABLE IF EXISTS keranjang`) |
| `backend/src/Repository/KeranjangRepository.php` (baru) | `findBySesi`, `findBySesiForUpdate`, `findItemForUpdate`, `simpanItem`, `ubahJumlah`, `hapusItem`, `perpanjang`, `hapusBySesi`, `findKedaluwarsaForUpdate`, `hapusByIds`, `getJumlahDiKeranjang` (+ `hitungUnit` untuk ikon keranjang). Transaksi: `beginTransaction/commit/rollback` dari kelas dasar `Repository` (PDO yang sama) |
| `backend/src/Repository/ProdukRepository.php` | `kurangiStokAtomik()` kini mengembalikan jumlah baris terdampak; tambah `kembalikanStok()`. `tambahStok($idPesanan)` untuk pembatalan tidak diubah |
| `backend/src/Controller/KeranjangController.php` | Atribut `keranjangRepo`; `tambahItem`, `ubahJumlah`, `hapusItem` dalam transaksi; `lepasReservasiKedaluwarsa()` |
| `backend/src/Controller/PesananController.php` | Atribut `keranjangRepo`; `buatPesanan` membaca keranjang `FOR UPDATE`, **tidak** mengurangi stok, lalu `hapusBySesi` |
| `backend/src/Controller/StokController.php` | Atribut `keranjangRepo`; data kolom "Di Keranjang" |
| `backend/bootstrap.php` | Memanggil `lepasReservasiKedaluwarsa()` di awal setiap permintaan (gagal → dicatat di log, permintaan lanjut) |
| `backend/cron/lepas-reservasi.php` (baru, opsional) | Untuk cron setiap 5 menit |
| `backend/config/config.php`, `config.example.php` | `batas_simpan_keranjang_menit` 30, `maks_unit_per_produk` 5, `maks_aksi_keranjang` 30, `maks_aksi_keranjang_menit` 10, `session_gc_maxlifetime` 7200 |
| `backend/src/Core/Session.php` | `session.gc_maxlifetime` minimal 7200 detik |
| `backend/src/Core/helpers.php` | `jumlahKeranjang()` membaca tabel `keranjang` |
| `frontend/views/pelanggan/keranjang/index.php` | Label "Barang disimpan sampai pukul HH.MM", input 1–5 |
| `frontend/views/pelanggan/produk/detail.php` | Input jumlah 1–5, "Stok tersedia" |
| `frontend/views/pelanggan/checkout/form.php` | Label waktu simpan di ringkasan |
| `frontend/views/admin/stok/index.php` | Kolom "Stok Tersedia" + "Di Keranjang" dan keterangan |
| `public/assets/js/keranjang.js` | Memperbarui jam simpan setelah aksi AJAX |

## Alur transaksi

**Tambah ke keranjang:** validasi (jumlah ≥ 1, total produk itu ≤ 5, batas 30 aksi) → `BEGIN` → kunci item sesi ini → `kurangiStokAtomik` (0 baris = "Stok tidak mencukupi", `ROLLBACK`) → `simpanItem` → `perpanjang` (seluruh item sesi berakhir bersamaan) → `COMMIT`.

**Ubah jumlah:** `BEGIN` → `findItemForUpdate` → selisih > 0: `kurangiStokAtomik(selisih)`; selisih < 0: `kembalikanStok(-selisih)` → `ubahJumlah` → `perpanjang` → `COMMIT`.

**Hapus item:** `BEGIN` → `findItemForUpdate` → `kembalikanStok(jumlah)` → `hapusItem` → `COMMIT`.

**Waktu simpan habis:** di awal setiap permintaan, `BEGIN` → `findKedaluwarsaForUpdate` → `kembalikanStok` per baris → `hapusByIds` → `COMMIT`.

**Checkout:** validasi form → `BEGIN` → `findBySesiForUpdate` → kosong / ada produk nonaktif: `ROLLBACK`, "Waktu simpan keranjang habis atau produk tidak tersedia", ke keranjang → total dari harga basis data → INSERT pesanan, detail_pesanan, pembayaran → `hapusBySesi` → `COMMIT`.

### Mengapa checkout dan kedaluwarsa tidak bisa "dobel"

Checkout mengunci baris keranjang yang **belum** kedaluwarsa (`FOR UPDATE`), pelepasan mengunci baris yang **sudah** kedaluwarsa (`FOR UPDATE`). Bila keduanya menyasar baris yang sama, salah satu menunggu yang lain. Setelah yang pertama `COMMIT`, barisnya sudah terhapus, sehingga yang kedua tidak menemukan apa-apa:
- checkout menang → pesanan tersimpan, keranjang terhapus, pelepasan tidak mengembalikan apa pun;
- pelepasan menang → stok kembali satu kali, keranjang kosong, checkout ditolak.

Deadlock (kode 1213) atau lock wait timeout (1205) pada aksi keranjang diulang satu kali secara otomatis; selebihnya di-`ROLLBACK` dan dicatat di log.

## Catatan penting

- **Admin mengisi stok tersedia.** Contoh: di gudang ada 10 unit dan kolom *Di Keranjang* menunjukkan 2 → isi **8**. Bila admin mengisi 10, saat reservasi 2 unit itu kedaluwarsa, stok menjadi 12.
- **Login admin di browser yang sama** dengan keranjang belanja akan mengganti ID sesi (keamanan). Keranjang lama tidak hilang begitu saja: stoknya kembali otomatis setelah 30 menit.
- **Produk dinonaktifkan** saat ada di keranjang pelanggan: reservasi tetap ada hingga dihapus pelanggan atau kedaluwarsa, lalu stok kembali ke produk tersebut. Checkout ditolak.
- **Produk dihapus** saat ada di keranjang: baris keranjang ikut terhapus (`ON DELETE CASCADE`).
- **Cron opsional** (cPanel → Cron Jobs): `*/5 * * * * php /home/USER/toko-abimanyu/backend/cron/lepas-reservasi.php`. Tanpa cron pun stok tetap kembali, tetapi hanya saat ada pengunjung membuka halaman.

---

## Cara menguji 8 kasus wajib

Persiapan: login admin di satu browser, dan buka toko di **dua browser berbeda** (mis. Chrome dan Firefox, atau satu jendela biasa + satu jendela penyamaran) sebagai Pelanggan A dan B. Pantau angka di **Admin → Stok** (kolom *Stok Tersedia* dan *Di Keranjang*) atau di phpMyAdmin tabel `produk` dan `keranjang`.

Untuk kasus yang menunggu waktu habis, ubah sementara `backend/config/config.php` → `'batas_simpan_keranjang_menit' => 2`. **Kembalikan ke 30 setelah selesai.**

| # | Langkah | Hasil yang benar |
|---|---|---|
| 1 | Admin → Stok: set satu produk = **1**. Pelanggan A dan B membuka detail produk itu, klik **Tambah ke Keranjang** hampir bersamaan | Hanya satu berhasil; yang lain mendapat "Stok tidak mencukupi". Stok = 0, Di Keranjang = 1, tidak pernah negatif |
| 2 | (batas 2 menit) Pelanggan A menambah 3 unit (stok 10 → 7). Tunggu > 2 menit tanpa mengubah keranjang, lalu buka halaman apa saja (beberapa kali) | Stok kembali **tepat** 10 (tidak 13), Di Keranjang 0, halaman keranjang A kosong |
| 3 | (batas 2 menit) A menambah 2 unit, buka Checkout dan isi form. Tepat menjelang jam di label "Barang disimpan sampai…", klik **Buat Pesanan** sementara B me-refresh halaman | Hanya satu: pesanan tersimpan (stok tetap −2, keranjang kosong) **atau** ditolak "Waktu simpan keranjang habis…" (stok kembali satu kali). Tidak ada pesanan tanpa detail/pembayaran |
| 4 | Tambah 2 unit (stok −2) → ubah jumlah ke 4 (stok −2 lagi) → ubah ke 1 (stok +3) → Hapus (stok +1) | Stok kembali ke nilai awal; Di Keranjang 0 |
| 5 | Isi jumlah 6 lalu Tambah; atau tambah 4 lalu 2; atau ubah jumlah ke 6. Lalu lakukan >30 kali tambah/hapus dalam 10 menit | "Maksimal 5 unit per produk di keranjang." / "Terlalu banyak perubahan keranjang…". Stok tidak berubah pada aksi yang ditolak |
| 6 | Tambah produk X, catat jam di label. Tunggu beberapa menit, tambah produk Y | Label berubah menjadi sekarang + 30 menit dan berlaku untuk **kedua** produk (di phpMyAdmin kolom `kedaluwarsa` keduanya sama) |
| 7a | A memasukkan produk ke keranjang dan membuka form Checkout. Admin menonaktifkan produk itu (Produk → Nonaktifkan). A klik **Buat Pesanan** | Ditolak, kembali ke keranjang dengan pesan "Waktu simpan keranjang habis atau produk tidak tersedia" |
| 7b | Produk ada di keranjang, admin menghapus produk (yang belum pernah dipesan) | Tidak ada error; baris di tabel `keranjang` ikut hilang; halaman keranjang A tetap terbuka normal |
| 8 | Tambah beberapa produk (catat stok), checkout sampai "Pesanan Berhasil" | Stok **sama** dengan sebelum checkout (tidak berkurang dua kali), ikon keranjang kosong, tabel `keranjang` untuk sesi itu kosong |

Pembatalan pesanan oleh admin (Pesanan → Batalkan) tetap mengembalikan stok seperti sebelumnya.

### Hasil uji otomatis (30 Nov 2026, MariaDB 10.11, PHP 8)

| # | Hasil |
|---|---|
| 1 | 10 kali percobaan paralel: selalu tepat 1 berhasil, stok 0, Di Keranjang 1 |
| 2 | Stok 10 → 7 → 10 setelah 3 permintaan pasca-kedaluwarsa (tidak ganda). Diuji juga dengan waktu sungguhan (batas 1 menit) |
| 3 | 12 kali checkout tepat saat kedaluwarsa: 7× tersimpan (stok −2), 5× ditolak (stok kembali tepat 10), 0 pesanan parsial |
| 4 | Tambah 2 → 8, ubah ke 4 → 6, ubah ke 1 → 9, hapus → 10 |
| 5 | 6 unit, 4+2 unit, ubah ke 6, aksi ke-31: semua ditolak, stok tetap |
| 6 | Kedua item kedaluwarsa = sekarang + 1800 detik; label halaman sama dengan kolom |
| 7 | Checkout produk nonaktif ditolak; hapus produk → baris keranjang terhapus, tanpa error |
| 8 | Stok sebelum = sesudah checkout; total dari harga basis data; ikon keranjang kosong |

Selain itu: migrasi diuji pada database versi sebelumnya (dua kali dijalankan, tanpa error), `CHECK (jumlah > 0)` menolak jumlah 0, pembatalan pesanan mengembalikan stok, dan skrip cron melepas reservasi kedaluwarsa.
