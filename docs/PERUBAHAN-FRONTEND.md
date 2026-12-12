# Perubahan Frontend terhadap Mockup UI

## Revisi November 2026 — desain "Earthy Warm Editorial"

Seluruh halaman disesuaikan dengan mockup baru (`stitch_toko_abimanyu_furniture_storefront`):

- **Tipografi:** EB Garamond (judul, serif) + Manrope (teks). Font di-host sendiri.
- **Warna:** hijau zaitun `#2B3528` (tombol utama), hijau hutan `#1f2a1d` (sidebar admin), latar krem `#F9F8F6`, kartu putih, garis hangat `#E6E2DA`, aksen sage `#dfe8d8`. Badge status: hijau (Lunas/Selesai), amber (Menunggu), merah (Ditolak/Dibatalkan).
- **Pelanggan:** header dengan navigasi *pill*, footer 4 kolom, hero beranda + kartu sorotan, ubin kategori, kartu produk dengan badge stok & tombol tambah cepat, toolbar katalog (cari + dropdown kategori + dropdown urutkan; revisi dosen 18 Nov 2026: deretan tombol kategori diganti dropdown agar lebih rapi), stepper checkout 2 langkah, kartu ringkasan putih, bagian **"Bagaimana Skor Kecocokan Dihitung?"** pada Rekomendasi (bobot asli Algoritma #1).
- **Admin:** sidebar hijau tua dengan grup *Katalog & Kurasi* / *Transaksi & Penjualan* + badge jumlah, topbar "Halo, admin" + tanggal + Kunjungi Toko, breadcrumb "Panel Pengelola", login dengan kartu putih + ikon gembok + bilah "Kembali ke Beranda Toko".

Elemen mockup baru yang **tidak dibuat** karena di luar SKPL: jurnal/artikel, testimoni, newsletter, "Tentang Kami", wishlist, rating bintang, SKU, ekspor CSV, ongkir/voucher, surat jalan, "Ingat perangkat", "Lupa password", kolom slug kategori.

Elemen yang **ditambahkan** pada revisi ini:
- Pencarian toleran (huruf besar/kecil diabaikan, per kata; katalog hanya pada nama produk).
- (Desember 2026) Form ubah produk: stok tersedia read-only dengan tautan ke Manajemen Stok. Isian "pindahkan ke kategori" dan label "produk dihapus" dihapus kembali sesuai SKPL Revisi D.
- Peringatan "password bawaan" dan "basis data belum dimigrasi" di panel admin.

---

## Versi awal (Oktober 2026)

Desain awal mengikuti `UI/design.md` (Light Monochromatic Editorial). SKPL 4.3 menyatakan mockup hanya ilustrasi; yang mengikat adalah tabel objek UI dan kebutuhan fungsional. Karena itu elemen mockup di luar ruang lingkup **dihapus**, dan halaman/objek yang diwajibkan tetapi belum ada **dibuat**.

## Dihapus (tidak sesuai SKPL)

| Halaman | Elemen dihapus | Alasan (SKPL) |
|---|---|---|
| Semua halaman pelanggan | Ikon akun/profil pelanggan | Pelanggan tanpa login (Tabel 2.1) |
| Beranda | Jurnal/artikel, newsletter email, "Gratis ongkir", "Garansi 30 hari", simulasi rekomendasi palsu | Tidak ada di FR; ongkir di luar sistem (2.5) |
| Beranda | 8 kategori statis berbahasa Inggris | Diganti Kategori Populer dari data (FR-01, maks. 6) |
| Katalog | Tombol wishlist (hati), titik varian warna, filter material | Varian & wishlist bukan ruang lingkup; filter hanya kategori (FR-04) |
| Detail produk | Harga coret, PPN, pilihan finishing, kode SKU, tab perawatan/garansi, B2B, "Beli Sekarang", produk serupa | Ilustratif (SKPL 4.3) |
| Keranjang/Checkout | Voucher, asuransi, ongkir, provinsi/kota, catatan pengiriman, VA otomatis/escrow | Tanpa payment gateway; ongkir di luar sistem (2.5) |
| Cek status | Bank asal pengirim, nominal, tanggal+jam, unggah PDF, nomor tiket, simulasi status, telepon/email | UI-12 hanya nama pengirim, tanggal, bukti JPG/PNG/WebP |
| Login admin | "Ingat sesi 30 hari", "Lupa password", login email, tab rute | Sesi 30 menit, tanpa lupa password (4.3.9) |
| Sidebar admin | "Pengaturan Toko", lonceng notifikasi | Pengaturan via berkas konfigurasi (2.5) |
| Dashboard | Catatan workshop, standar material, tombol unduh laporan harian | Bukan FR-12 |
| Manajemen produk | SKU, Ekspor CSV, filter status stok | Ekspor hanya laporan penjualan (2.5) |
| Kategori/stok | Slug, induk ruangan, deskripsi, status publikasi, draft, ekspor stok, perbarui massal, restock workshop | Kategori hanya `namaKategori` (Tabel 4.11) |
| Atribut rekomendasi | Kolom tag kata kunci, simulasi skor, progres atribut | Kebutuhan dicocokkan dengan nama produk/kategori (Algoritma #1) |
| Kelola pesanan | Nomor resi, ongkir, cetak surat jalan | Resi & kurir di luar sistem (2.5) |
| Laporan | Rata-rata pesanan, ongkir kargo, produk terjual, kategori terbanyak | Laporan per tanggal: transaksi & pendapatan (FR-46) |

## Ditambahkan (diwajibkan SKPL, belum ada mockup)

- **UI-3** Popup *Pesanan Berhasil* (ID ORD-nnnnnn, Lanjut ke Pembayaran, WhatsApp, OK/Tutup)
- **UI-11** Halaman Pembayaran (instruksi per metode, salin rekening, QRIS, batas bayar, status, riwayat)
- **UI-12** Form Konfirmasi Pembayaran (peringatan bayar ulang, pratinjau bukti)
- **UI-13** Halaman Verifikasi Pembayaran admin (filter, bukti, riwayat, catatan, terima/tolak)
- Halaman **Ubah Password** admin, **Kebijakan Privasi**, **404** dan **500**
- Checkbox **persetujuan data pribadi** (FR-41), **honeypot** anti-spam (FR-31)
- Tombol **Nonaktifkan/Aktifkan** produk (FR-42), galeri **1 + 4 foto** dengan hapus foto (FR-45)
- Penanda **Lewat batas bayar** (FR-43), **linimasa status** di admin & pelanggan (FR-47)
- Dropdown **Urutkan** katalog (FR-44), pagination 12/20
- Pesan galat per kolom, placeholder gambar, dialog konfirmasi hapus, toast keranjang
- Menu admin seluler (off-canvas) untuk tampilan responsif

## Penyesuaian teknis

- Tailwind tidak lagi lewat CDN, melainkan dikompilasi (Tailwind v4) menjadi `public/assets/css/app.css` sesuai SKPL 2.4.
- Font Google & ikon Material Symbols di-host sendiri di `public/assets/fonts/` agar tidak bergantung CDN.
- Gambar produk dari mockup (URL Google) tidak dipakai; foto diunggah admin. Produk tanpa foto menampilkan ikon pengganti sesuai kategori.
