<?php
namespace App\Repository;

use App\Entity\DetailPesanan;

/**
 * Akses data tabel detail_pesanan (SKPL Tabel 4.14: idDetail, idPesanan, idProduk, jumlah, subtotal).
 */
class DetailPesananRepository extends Repository
{
    public function save(DetailPesanan $d): int
    {
        $st = $this->pdo->prepare('INSERT INTO detail_pesanan (idPesanan, idProduk, jumlah, subtotal) VALUES (?, ?, ?, ?)');
        $st->execute([$d->getIdPesanan(), $d->getIdProduk(), $d->getJumlah(), $d->getSubtotal()]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Item satu pesanan beserta nama, kategori, dan foto produk (JOIN).
     * Produk yang sudah tercatat di detail_pesanan tidak dapat dihapus (FK RESTRICT), jadi JOIN selalu menemukan produknya.
     * @return DetailPesanan[]
     */
    public function findByPesanan(int $idPesanan): array
    {
        $st = $this->pdo->prepare('SELECT d.idDetail, d.idPesanan, d.idProduk, d.jumlah, d.subtotal,
                p.nama AS namaProduk, p.fotoUrl, k.namaKategori
            FROM detail_pesanan d
            JOIN produk p ON p.idProduk = d.idProduk
            JOIN kategori k ON k.idKategori = p.idKategori
            WHERE d.idPesanan = ? ORDER BY d.idDetail');
        $st->execute([$idPesanan]);
        return array_map([DetailPesanan::class, 'fromArray'], $st->fetchAll());
    }
}
