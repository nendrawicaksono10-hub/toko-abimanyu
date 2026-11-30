-- =====================================================================
-- Migrasi Toko Abimanyu - Keranjang dengan reservasi stok (November 2026)
-- Jalankan SEKALI pada basis data yang sudah ada (phpMyAdmin > pilih toko_abimanyu > tab SQL).
-- Instalasi baru TIDAK perlu menjalankan berkas ini (schema.sql sudah memuatnya).
--
-- Catatan: mulai versi ini kolom produk.stok berarti "stok tersedia"
-- (stok fisik dikurangi barang yang sedang berada di keranjang pelanggan).
-- Isi keranjang lama yang tersimpan di session PHP tidak dipindahkan; pelanggan cukup
-- memasukkan ulang barangnya. Stok tidak perlu disesuaikan karena keranjang lama
-- belum pernah mengurangi stok.
-- =====================================================================

SET NAMES utf8mb4;

-- Keranjang belanja dengan reservasi stok (revisi November 2026).
-- idSesi = session_id() pelanggan. Stok langsung dikurangi saat barang masuk keranjang;
-- baris yang melewati kolom kedaluwarsa dilepas (stok dikembalikan) oleh lepasReservasiKedaluwarsa().
-- Akibatnya produk.stok berarti STOK TERSEDIA = stok fisik - unit yang sedang ada di keranjang.
CREATE TABLE IF NOT EXISTS keranjang (
  idKeranjang INT UNSIGNED NOT NULL AUTO_INCREMENT,
  idSesi VARCHAR(128) NOT NULL,
  idProduk INT UNSIGNED NOT NULL,
  jumlah INT UNSIGNED NOT NULL,
  kedaluwarsa DATETIME NOT NULL,
  PRIMARY KEY (idKeranjang),
  UNIQUE KEY uq_keranjang_sesi_produk (idSesi, idProduk),
  KEY idx_keranjang_kedaluwarsa (kedaluwarsa),
  CONSTRAINT chk_keranjang_jumlah CHECK (jumlah > 0),
  CONSTRAINT fk_keranjang_produk FOREIGN KEY (idProduk)
    REFERENCES produk (idProduk) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
