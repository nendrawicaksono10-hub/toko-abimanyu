<?php
namespace App\Repository;

use App\Entity\Pembayaran;
use App\Entity\RiwayatPembayaran;

/**
 * Akses data tabel pembayaran & riwayat_pembayaran (Query #9).
 */
class PembayaranRepository extends Repository
{
    /** FR-37: data pembayaran awal berstatus Belum Dibayar (dalam transaksi pesanan). */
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

    /** Algoritma #5 langkah 7: baca pembayaran + status pesanan dengan penguncian baris. */
    public function findByPesananForUpdate(int $idPesanan): ?array
    {
        $st = $this->pdo->prepare('SELECT b.*, p.status AS statusPesanan, p.kontak
            FROM pembayaran b JOIN pesanan p ON p.idPesanan = b.idPesanan
            WHERE b.idPesanan = ? FOR UPDATE');
        $st->execute([$idPesanan]);
        $row = $st->fetch();
        return $row ?: null;
    }

    /** Query #9(a): konfirmasi pelanggan -> Menunggu Verifikasi. */
    public function updateKonfirmasi(int $idPembayaran, string $namaPengirim, string $tanggalBayar, string $buktiUrl): bool
    {
        $st = $this->pdo->prepare("UPDATE pembayaran
            SET namaPengirim = ?, tanggalBayar = ?, buktiUrl = ?, statusPembayaran = 'Menunggu Verifikasi',
                alasanPenolakan = NULL, tanggalVerifikasi = NULL
            WHERE idPembayaran = ? AND metode <> 'COD' AND statusPembayaran IN ('Belum Dibayar','Ditolak')");
        $st->execute([$namaPengirim, $tanggalBayar, $buktiUrl, $idPembayaran]);
        return $st->rowCount() === 1;
    }

    /**
     * Query #9(b) Lunas / #9(c) Ditolak. Klausa WHERE mencegah perubahan dari status yang tidak semestinya.
     */
    public function updateVerifikasi(int $idPembayaran, string $hasil, ?string $alasan): bool
    {
        if ($hasil === 'Lunas') {
            $st = $this->pdo->prepare("UPDATE pembayaran SET statusPembayaran = 'Lunas', tanggalVerifikasi = NOW(), alasanPenolakan = NULL
                WHERE idPembayaran = ? AND (statusPembayaran = 'Menunggu Verifikasi' OR (metode = 'COD' AND statusPembayaran = 'Belum Dibayar'))");
            $st->execute([$idPembayaran]);
        } else {
            $st = $this->pdo->prepare("UPDATE pembayaran SET statusPembayaran = 'Ditolak', tanggalVerifikasi = NOW(), alasanPenolakan = ?
                WHERE idPembayaran = ? AND statusPembayaran = 'Menunggu Verifikasi'");
            $st->execute([$alasan, $idPembayaran]);
        }
        return $st->rowCount() === 1;
    }

    /** Query #9(e): tambah satu baris riwayat (tidak menimpa riwayat sebelumnya). */
    public function simpanRiwayat(int $idPembayaran, string $namaPengirim, string $tanggalBayar, string $buktiUrl): void
    {
        $st = $this->pdo->prepare("INSERT INTO riwayat_pembayaran (idPembayaran, namaPengirim, tanggalBayar, buktiUrl, waktuKirim, hasil)
            VALUES (?, ?, ?, ?, NOW(), 'Menunggu Verifikasi')");
        $st->execute([$idPembayaran, $namaPengirim, $tanggalBayar, $buktiUrl]);
    }

    /** Query #9(f): isi hasil & catatan pada baris riwayat terbaru yang masih menunggu. */
    public function updateHasilRiwayat(int $idPembayaran, string $hasil, ?string $catatan): void
    {
        $st = $this->pdo->prepare("UPDATE riwayat_pembayaran SET hasil = ?, catatanAdmin = ?, waktuVerifikasi = NOW()
            WHERE idPembayaran = ? AND hasil = 'Menunggu Verifikasi'
            ORDER BY idRiwayat DESC LIMIT 1");
        $st->execute([$hasil, $catatan, $idPembayaran]);
    }

    /**
     * Query #9(g): seluruh riwayat konfirmasi suatu pembayaran.
     * @return RiwayatPembayaran[]
     */
    public function findRiwayat(int $idPembayaran): array
    {
        $st = $this->pdo->prepare('SELECT * FROM riwayat_pembayaran WHERE idPembayaran = ? ORDER BY waktuKirim, idRiwayat');
        $st->execute([$idPembayaran]);
        return array_map([RiwayatPembayaran::class, 'fromArray'], $st->fetchAll());
    }

    /** Pastikan nama berkas bukti memang tercatat (dipakai saat menyajikan berkas ke admin). */
    public function buktiTercatat(string $file): bool
    {
        $st = $this->pdo->prepare('SELECT 1 FROM riwayat_pembayaran WHERE buktiUrl = ? UNION SELECT 1 FROM pembayaran WHERE buktiUrl = ? LIMIT 1');
        $st->execute([$file, $file]);
        return (bool) $st->fetchColumn();
    }

    private function filter(string $status, string $kataKunci): array
    {
        $where = [];
        $params = [];
        if ($status !== '') {
            $where[] = 'b.statusPembayaran = ?';
            $params[] = $status;
        }
        if ($kataKunci !== '') {
            $id = parseKodePesanan($kataKunci);
            if ($id !== null) {
                $where[] = "(p.idPesanan = ? OR LOWER(p.namaPelanggan) LIKE ? ESCAPE '!')";
                $params[] = $id;
            } else {
                $where[] = "LOWER(p.namaPelanggan) LIKE ? ESCAPE '!'";
            }
            $params[] = self::like($kataKunci);
        }
        return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
    }

    public function hitungAll(string $status = '', string $kataKunci = ''): int
    {
        [$where, $params] = $this->filter($status, $kataKunci);
        $st = $this->pdo->prepare("SELECT COUNT(*) FROM pembayaran b JOIN pesanan p ON p.idPesanan = b.idPesanan {$where}");
        $st->execute($params);
        return (int) $st->fetchColumn();
    }

    /** FR-35: daftar pembayaran beserta metode, status, bukti; dapat difilter status. */
    public function findAll(string $status, string $kataKunci, int $limit, int $offset): array
    {
        [$where, $params] = $this->filter($status, $kataKunci);
        $order = "FIELD(b.statusPembayaran, 'Menunggu Verifikasi', 'Belum Dibayar', 'Ditolak', 'Lunas'), p.tanggal DESC";
        $st = $this->pdo->prepare("SELECT b.*, p.namaPelanggan, p.totalHarga, p.tanggal, p.status AS statusPesanan,
                (SELECT COUNT(*) FROM riwayat_pembayaran r WHERE r.idPembayaran = b.idPembayaran) AS jumlahRiwayat
            FROM pembayaran b JOIN pesanan p ON p.idPesanan = b.idPesanan
            {$where} ORDER BY {$order} LIMIT {$limit} OFFSET {$offset}");
        $st->execute($params);
        return $st->fetchAll();
    }

    public function hitungMenungguVerifikasi(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM pembayaran WHERE statusPembayaran = 'Menunggu Verifikasi'")->fetchColumn();
    }

    public function hitungPerStatus(): array
    {
        $rows = $this->pdo->query('SELECT statusPembayaran AS s, COUNT(*) AS n FROM pembayaran GROUP BY statusPembayaran')->fetchAll();
        $out = array_fill_keys(Pembayaran::STATUS, 0);
        foreach ($rows as $r) {
            $out[$r['s']] = (int) $r['n'];
        }
        return $out;
    }

    /** Ringkasan penjualan (dashboard): transaksi & pendapatan Lunas sejak tanggal tertentu. */
    public function ringkasanPenjualan(string $sejak): array
    {
        $st = $this->pdo->prepare("SELECT COUNT(*) AS transaksi,
                COALESCE(SUM(CASE WHEN b.statusPembayaran = 'Lunas' THEN p.totalHarga ELSE 0 END), 0) AS pendapatan
            FROM pesanan p JOIN pembayaran b ON b.idPesanan = p.idPesanan
            WHERE p.status <> 'Dibatalkan' AND p.tanggal >= ?");
        $st->execute([$sejak]);
        $r = $st->fetch();
        return ['transaksi' => (int) $r['transaksi'], 'pendapatan' => (float) $r['pendapatan']];
    }
}
