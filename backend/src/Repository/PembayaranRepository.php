<?php
namespace App\Repository;

use App\Entity\Pembayaran;
use App\Entity\RiwayatPembayaran;

/**
 * Akses data tabel pembayaran & riwayat_pembayaran (Progres Sprint 4: PBI-27..30).
 */
class PembayaranRepository extends Repository
{
    /** PBI-27 (FR-37): data pembayaran awal berstatus Belum Dibayar dalam transaksi pesanan. */
    public function simpanAwal(int $idPesanan, string $metode): int
    {
        $st = $this->pdo->prepare("INSERT INTO pembayaran (idPesanan, metode, statusPembayaran) VALUES (?, ?, 'Belum Dibayar')");
        $st->execute([$idPesanan, $metode]);
        return (int) $this->pdo->lastInsertId();
    }

    public function save(Pembayaran $b): int
    {
        return $this->simpanAwal($b->getIdPesanan(), $b->getMetode());
    }

    public function findByPesanan(int $idPesanan): ?Pembayaran
    {
        $st = $this->pdo->prepare('SELECT * FROM pembayaran WHERE idPesanan = ?');
        $st->execute([$idPesanan]);
        $row = $st->fetch();
        return $row ? Pembayaran::fromArray($row) : null;
    }

    /** Baca pembayaran + status pesanan dengan penguncian baris. */
    public function findByPesananForUpdate(int $idPesanan): ?array
    {
        $st = $this->pdo->prepare('SELECT b.*, p.status AS statusPesanan, p.kontak
            FROM pembayaran b JOIN pesanan p ON p.idPesanan = b.idPesanan
            WHERE b.idPesanan = ? FOR UPDATE');
        $st->execute([$idPesanan]);
        $row = $st->fetch();
        return $row ?: null;
    }

    /** PBI-29 (FR-33): konfirmasi pelanggan -> Menunggu Verifikasi. */
    public function updateKonfirmasi(int $idPembayaran, string $namaPengirim, string $tanggalBayar, string $buktiUrl): bool
    {
        $st = $this->pdo->prepare("UPDATE pembayaran
            SET namaPengirim = ?, tanggalBayar = ?, buktiUrl = ?, statusPembayaran = 'Menunggu Verifikasi',
                alasanPenolakan = NULL, tanggalVerifikasi = NULL
            WHERE idPembayaran = ? AND metode <> 'COD' AND statusPembayaran IN ('Belum Dibayar','Ditolak')");
        $st->execute([$namaPengirim, $tanggalBayar, $buktiUrl, $idPembayaran]);
        return $st->rowCount() === 1;
    }

    /** PBI-30 (FR-39): tambah satu baris riwayat (tidak menimpa riwayat sebelumnya). */
    public function simpanRiwayat(int $idPembayaran, string $namaPengirim, string $tanggalBayar, string $buktiUrl): void
    {
        $st = $this->pdo->prepare("INSERT INTO riwayat_pembayaran (idPembayaran, namaPengirim, tanggalBayar, buktiUrl, waktuKirim, hasil)
            VALUES (?, ?, ?, ?, NOW(), 'Menunggu Verifikasi')");
        $st->execute([$idPembayaran, $namaPengirim, $tanggalBayar, $buktiUrl]);
    }

    /**
     * PBI-30 (FR-39): seluruh riwayat konfirmasi suatu pembayaran.
     * @return RiwayatPembayaran[]
     */
    public function findRiwayat(int $idPembayaran): array
    {
        $st = $this->pdo->prepare('SELECT * FROM riwayat_pembayaran WHERE idPembayaran = ? ORDER BY waktuKirim, idRiwayat');
        $st->execute([$idPembayaran]);
        return array_map([RiwayatPembayaran::class, 'fromArray'], $st->fetchAll());
    }
}
