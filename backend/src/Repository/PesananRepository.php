<?php
namespace App\Repository;

use App\Entity\Pesanan;
use App\Entity\RiwayatStatusPesanan;

/**
 * Akses data tabel pesanan & riwayat_status_pesanan.
 */
class PesananRepository extends Repository
{
    public function save(Pesanan $p): int
    {
        $st = $this->pdo->prepare('INSERT INTO pesanan (tanggal, namaPelanggan, kontak, alamat, status, totalHarga)
            VALUES (NOW(), ?, ?, ?, ?, ?)');
        $st->execute([$p->getNamaPelanggan(), $p->getKontak(), $p->getAlamat(), $p->getStatus(), $p->getTotalHarga()]);
        return (int) $this->pdo->lastInsertId();
    }

    public function findById(int $id): ?Pesanan
    {
        $st = $this->pdo->prepare('SELECT * FROM pesanan WHERE idPesanan = ?');
        $st->execute([$id]);
        $row = $st->fetch();
        return $row ? Pesanan::fromArray($row) : null;
    }

    /** Query #2: ID pesanan DAN kontak wajib cocok (FR-08). */
    public function findByIdDanKontak(int $id, string $kontak): ?Pesanan
    {
        $st = $this->pdo->prepare('SELECT * FROM pesanan WHERE idPesanan = ? AND kontak = ?');
        $st->execute([$id, $kontak]);
        $row = $st->fetch();
        return $row ? Pesanan::fromArray($row) : null;
    }

    /** Algoritma #4 langkah 2: kunci baris pesanan selama transaksi. */
    public function findStatusForUpdate(int $id): ?string
    {
        $st = $this->pdo->prepare('SELECT status FROM pesanan WHERE idPesanan = ? FOR UPDATE');
        $st->execute([$id]);
        $s = $st->fetchColumn();
        return $s === false ? null : (string) $s;
    }

    public function updateStatus(int $id, string $status): void
    {
        $st = $this->pdo->prepare('UPDATE pesanan SET status = ? WHERE idPesanan = ?');
        $st->execute([$status, $id]);
    }

    /** Query #13(a): catat perubahan status dalam transaksi yang sama. */
    public function simpanRiwayatStatus(int $idPesanan, string $statusLama, string $statusBaru, string $oleh): void
    {
        $st = $this->pdo->prepare('INSERT INTO riwayat_status_pesanan (idPesanan, statusLama, statusBaru, waktu, oleh) VALUES (?, ?, ?, NOW(), ?)');
        $st->execute([$idPesanan, $statusLama, $statusBaru, $oleh]);
    }

    /**
     * Query #13(b): linimasa status suatu pesanan.
     * @return RiwayatStatusPesanan[]
     */
    public function findRiwayatStatus(int $idPesanan): array
    {
        $st = $this->pdo->prepare('SELECT * FROM riwayat_status_pesanan WHERE idPesanan = ? ORDER BY waktu, idRiwayatStatus');
        $st->execute([$idPesanan]);
        return array_map([RiwayatStatusPesanan::class, 'fromArray'], $st->fetchAll());
    }

    private function filterDaftar(string $status, string $kataKunci): array
    {
        $where = [];
        $params = [];
        if ($status !== '') {
            $where[] = 'p.status = ?';
            $params[] = $status;
        }
        if ($kataKunci !== '') {
            $id = parseKodePesanan($kataKunci);
            if ($id !== null) {
                $where[] = "(p.idPesanan = ? OR LOWER(p.namaPelanggan) LIKE ? ESCAPE '!')";
                $params[] = $id;
            } else {
                $where[] = "(LOWER(p.namaPelanggan) LIKE ? ESCAPE '!')";
            }
            $params[] = self::like($kataKunci);
        }
        return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
    }

    public function hitungSemua(string $status = '', string $kataKunci = ''): int
    {
        [$where, $params] = $this->filterDaftar($status, $kataKunci);
        $st = $this->pdo->prepare("SELECT COUNT(*) FROM pesanan p {$where}");
        $st->execute($params);
        return (int) $st->fetchColumn();
    }

    /**
     * Daftar pesanan admin (UI-20), terbaru di atas, beserta penanda Lewat batas bayar (Query #11).
     */
    public function findAll(string $status, string $kataKunci, int $limit, int $offset, int $batasJam): array
    {
        [$where, $params] = $this->filterDaftar($status, $kataKunci);
        $sql = "SELECT p.*, b.metode, b.statusPembayaran,
                  (p.status = 'Menunggu Konfirmasi' AND b.metode <> 'COD'
                     AND b.statusPembayaran IN ('Belum Dibayar','Ditolak')
                     AND p.tanggal < NOW() - INTERVAL {$batasJam} HOUR) AS lewatBatas,
                  (SELECT SUM(d.jumlah) FROM detail_pesanan d WHERE d.idPesanan = p.idPesanan) AS jumlahItem
                FROM pesanan p JOIN pembayaran b ON b.idPesanan = p.idPesanan
                {$where}
                ORDER BY p.tanggal DESC, p.idPesanan DESC
                LIMIT {$limit} OFFSET {$offset}";
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Jumlah pesanan per status (untuk tab filter admin). */
    public function hitungPerStatus(): array
    {
        $rows = $this->pdo->query('SELECT status, COUNT(*) AS n FROM pesanan GROUP BY status')->fetchAll();
        $out = array_fill_keys(Pesanan::STATUS, 0);
        foreach ($rows as $r) {
            $out[$r['status']] = (int) $r['n'];
        }
        return $out;
    }

    /** Query #11: jumlah pesanan lewat batas waktu pembayaran. */
    public function hitungLewatBatas(int $batasJam): int
    {
        $st = $this->pdo->query("SELECT COUNT(*) FROM pesanan p JOIN pembayaran b ON b.idPesanan = p.idPesanan
            WHERE p.status = 'Menunggu Konfirmasi' AND b.metode <> 'COD'
              AND b.statusPembayaran IN ('Belum Dibayar','Ditolak')
              AND p.tanggal < NOW() - INTERVAL {$batasJam} HOUR");
        return (int) $st->fetchColumn();
    }

    /** Pesanan masuk yang menunggu konfirmasi (dashboard, FR-12). */
    public function hitungPesananBaru(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM pesanan WHERE status = 'Menunggu Konfirmasi'")->fetchColumn();
    }

    /**
     * Query #7: rekap penjualan per tanggal.
     * Total transaksi mengecualikan pesanan Dibatalkan; pendapatan hanya pembayaran Lunas (FR-18).
     */
    public function rekapPeriode(string $awal, string $akhir): array
    {
        $st = $this->pdo->prepare("SELECT DATE(p.tanggal) AS tanggal,
                    COUNT(*) AS jumlahTransaksi,
                    COALESCE(SUM(CASE WHEN b.statusPembayaran = 'Lunas' THEN p.totalHarga ELSE 0 END), 0) AS pendapatan
                FROM pesanan p JOIN pembayaran b ON b.idPesanan = p.idPesanan
                WHERE p.status <> 'Dibatalkan'
                  AND p.tanggal >= ? AND p.tanggal < DATE_ADD(?, INTERVAL 1 DAY)
                GROUP BY DATE(p.tanggal)
                ORDER BY tanggal");
        $st->execute([$awal, $akhir]);
        return array_map(fn($r) => [
            'tanggal' => $r['tanggal'],
            'jumlahTransaksi' => (int) $r['jumlahTransaksi'],
            'pendapatan' => (float) $r['pendapatan'],
        ], $st->fetchAll());
    }

    /** Pesanan terbaru untuk dashboard. */
    public function pesananTerbaru(int $limit = 5): array
    {
        $st = $this->pdo->query("SELECT p.idPesanan, p.tanggal, p.namaPelanggan, p.totalHarga, p.status, b.metode, b.statusPembayaran
            FROM pesanan p JOIN pembayaran b ON b.idPesanan = p.idPesanan
            ORDER BY p.tanggal DESC, p.idPesanan DESC LIMIT {$limit}");
        return $st->fetchAll();
    }
}
