-- =====================================================================
-- Migrasi Toko Abimanyu - kembali ke SKPL-0001 Revisi D (Desember 2026)
--
-- Untuk siapa: basis data yang PERNAH menjalankan migrasi-2026-11.sql
-- (tabel detail_pesanan memiliki kolom namaProduk, namaKategori, hargaSatuan
--  dan idProduk boleh NULL). Instalasi baru dari schema.sql TIDAK perlu berkas ini.
--
-- Tujuan: detail_pesanan kembali sesuai Tabel 4.14
--   idDetail, idPesanan, idProduk INT UNSIGNED NOT NULL, jumlah, subtotal,
--   FK fk_detail_produk -> produk(idProduk) ON DELETE RESTRICT ON UPDATE CASCADE
-- sehingga produk yang sudah tercatat di riwayat pesanan tidak dapat dihapus (FR-13).
--
-- LANGKAH 0 - WAJIB DIPERIKSA DULU (jalankan terpisah di tab SQL phpMyAdmin):
--
--     SELECT COUNT(*) FROM detail_pesanan WHERE idProduk IS NULL;
--
-- Jika hasilnya > 0, JANGAN lanjutkan: ada pesanan yang produknya sudah terhapus
-- (nama produknya hanya tersimpan di kolom namaProduk yang akan dihapus migrasi ini).
-- Laporkan ke tim terlebih dahulu.
-- Jika hasilnya 0, cadangkan basis data (tab Export), lalu jalankan sisa berkas ini SEKALI.
-- (Bila langkah 0 dilewati padahal ada baris NULL, langkah 2 akan berhenti dengan
--  "Data truncated for column 'idProduk'" setelah FK lama dilepas. Pulihkan dari cadangan
--  dan laporkan ke tim; jangan mengisi idProduk secara asal.)
-- =====================================================================

SET NAMES utf8mb4;

-- 1) Lepas foreign key lama (ON DELETE SET NULL)
ALTER TABLE detail_pesanan DROP FOREIGN KEY fk_detail_produk;

-- 2) idProduk wajib diisi; hapus kolom salinan
ALTER TABLE detail_pesanan
  MODIFY idProduk INT UNSIGNED NOT NULL,
  DROP COLUMN namaProduk,
  DROP COLUMN namaKategori,
  DROP COLUMN hargaSatuan;

-- 3) Foreign key sesuai SKPL: produk berriwayat tidak dapat dihapus
ALTER TABLE detail_pesanan
  ADD CONSTRAINT fk_detail_produk FOREIGN KEY (idProduk)
    REFERENCES produk (idProduk) ON DELETE RESTRICT ON UPDATE CASCADE;
