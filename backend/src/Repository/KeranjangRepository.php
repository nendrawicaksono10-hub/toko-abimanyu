<?php
namespace App\Repository;

use App\Core\Config;

/**
 * KeranjangRepository - keranjang belanja dengan reservasi stok.
 *
 * Setiap baris = satu produk di keranjang satu sesi pelanggan (idSesi = session_id()).
 * Stok produk sudah dikurangi saat barang masuk keranjang, sehingga produk.stok berarti
 * "stok tersedia". Baris yang melewati kolom kedaluwarsa dilepas oleh
 * KeranjangController::lepasReservasiKedaluwarsa() (stok dikembalikan tepat satu kali).
 *
 * Memakai objek PDO yang SAMA dengan repository lain (Database::get()), sehingga
 * operasi keranjang + stok + pesanan dapat berada dalam satu transaksi.
 * Seluruh query memakai prepared statement.
 */
class KeranjangRepository extends Repository
{
    /** Lama waktu simpan (menit), dari konfigurasi BATAS_SIMPAN_KERANJANG_MENIT. */
    private function menit(): int
    {
        return max(1, (int) Config::get('toko.batas_simpan_keranjang_menit', 30));
    }

    /**
     * Isi keranjang yang masih berlaku (untuk tampilan).
     * @return array<int, array{idProduk:int, jumlah:int, kedaluwarsa:string, nama:string, harga:float}>
     */
    public function findBySesi(string $idSesi): array
    {
        $st = $this->pdo->prepare('SELECT k.idProduk, k.jumlah, k.kedaluwarsa, p.nama, p.harga
            FROM keranjang k JOIN produk p ON p.idProduk = k.idProduk
            WHERE k.idSesi = ? AND k.kedaluwarsa > NOW()
            ORDER BY k.idKeranjang');
        $st->execute([$idSesi]);
        return array_map(fn($r) => [
            'idProduk' => (int) $r['idProduk'], 'jumlah' => (int) $r['jumlah'], 'kedaluwarsa' => (string) $r['kedaluwarsa'],
            'nama' => (string) $r['nama'], 'harga' => (float) $r['harga'],
        ], $st->fetchAll());
    }

    /**
     * Isi keranjang yang masih berlaku, dikunci untuk checkout (di dalam transaksi).
     * @return array<int, array{idProduk:int, jumlah:int, harga:float, aktif:bool}>
     */
    public function findBySesiForUpdate(string $idSesi): array
    {
        $st = $this->pdo->prepare('SELECT k.idProduk, k.jumlah, p.harga, p.aktif
            FROM keranjang k JOIN produk p ON p.idProduk = k.idProduk
            WHERE k.idSesi = ? AND k.kedaluwarsa > NOW()
            ORDER BY k.idProduk FOR UPDATE');
        $st->execute([$idSesi]);
        return array_map(fn($r) => [
            'idProduk' => (int) $r['idProduk'], 'jumlah' => (int) $r['jumlah'],
            'harga' => (float) $r['harga'], 'aktif' => (bool) $r['aktif'],
        ], $st->fetchAll());
    }

    /** Jumlah satu item (dikunci). Null bila item tidak ada. */
    public function findItemForUpdate(string $idSesi, int $idProduk): ?int
    {
        $st = $this->pdo->prepare('SELECT jumlah FROM keranjang WHERE idSesi = ? AND idProduk = ? FOR UPDATE');
        $st->execute([$idSesi, $idProduk]);
        $v = $st->fetchColumn();
        return $v === false ? null : (int) $v;
    }

    /** Tambah item; bila produk sudah ada di keranjang sesi ini, jumlahnya dijumlahkan. */
    public function simpanItem(string $idSesi, int $idProduk, int $jumlah): void
    {
        $st = $this->pdo->prepare('INSERT INTO keranjang (idSesi, idProduk, jumlah, kedaluwarsa)
            VALUES (?, ?, ?, NOW() + INTERVAL ? MINUTE)
            ON DUPLICATE KEY UPDATE jumlah = jumlah + VALUES(jumlah)');
        $st->execute([$idSesi, $idProduk, $jumlah, $this->menit()]);
    }

    public function ubahJumlah(string $idSesi, int $idProduk, int $jumlahBaru): void
    {
        $st = $this->pdo->prepare('UPDATE keranjang SET jumlah = ? WHERE idSesi = ? AND idProduk = ?');
        $st->execute([$jumlahBaru, $idSesi, $idProduk]);
    }

    public function hapusItem(string $idSesi, int $idProduk): void
    {
        $st = $this->pdo->prepare('DELETE FROM keranjang WHERE idSesi = ? AND idProduk = ?');
        $st->execute([$idSesi, $idProduk]);
    }

    /** Seluruh item satu sesi berakhir pada waktu yang sama: sekarang + batas simpan. */
    public function perpanjang(string $idSesi): void
    {
        $st = $this->pdo->prepare('UPDATE keranjang SET kedaluwarsa = NOW() + INTERVAL ? MINUTE WHERE idSesi = ?');
        $st->execute([$this->menit(), $idSesi]);
    }

    public function hapusBySesi(string $idSesi): void
    {
        $st = $this->pdo->prepare('DELETE FROM keranjang WHERE idSesi = ?');
        $st->execute([$idSesi]);
    }

    /**
     * Baris yang waktu simpannya habis, dikunci (di dalam transaksi).
     * @return array<int, array{idKeranjang:int, idProduk:int, jumlah:int}>
     */
    public function findKedaluwarsaForUpdate(): array
    {
        $st = $this->pdo->prepare('SELECT idKeranjang, idProduk, jumlah FROM keranjang
            WHERE kedaluwarsa <= NOW() ORDER BY idProduk FOR UPDATE');
        $st->execute();
        return array_map(fn($r) => [
            'idKeranjang' => (int) $r['idKeranjang'], 'idProduk' => (int) $r['idProduk'], 'jumlah' => (int) $r['jumlah'],
        ], $st->fetchAll());
    }

    /** @param int[] $daftarId */
    public function hapusByIds(array $daftarId): void
    {
        $daftarId = array_values(array_unique(array_map('intval', $daftarId)));
        if (!$daftarId) {
            return;
        }
        $in = implode(',', array_fill(0, count($daftarId), '?'));
        $st = $this->pdo->prepare("DELETE FROM keranjang WHERE idKeranjang IN ({$in})");
        $st->execute($daftarId);
    }

    /**
     * Jumlah unit per produk yang sedang berada di keranjang (halaman stok admin).
     * @return array<int,int> idProduk => unit
     */
    public function getJumlahDiKeranjang(): array
    {
        $st = $this->pdo->prepare('SELECT p.idProduk, p.nama, p.stok, COALESCE(SUM(k.jumlah), 0) AS diKeranjang
            FROM produk p LEFT JOIN keranjang k ON k.idProduk = p.idProduk
            GROUP BY p.idProduk, p.nama, p.stok');
        $st->execute();
        $out = [];
        foreach ($st->fetchAll() as $r) {
            $out[(int) $r['idProduk']] = (int) $r['diKeranjang'];
        }
        return $out;
    }

    /** Total unit di keranjang sesi ini yang masih berlaku (ikon keranjang di header). */
    public function hitungUnit(string $idSesi): int
    {
        $st = $this->pdo->prepare('SELECT COALESCE(SUM(jumlah), 0) FROM keranjang WHERE idSesi = ? AND kedaluwarsa > NOW()');
        $st->execute([$idSesi]);
        return (int) $st->fetchColumn();
    }
}
