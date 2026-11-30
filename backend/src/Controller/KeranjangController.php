<?php
namespace App\Controller;

use App\Core\Config;
use App\Core\ErrorHandler;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Entity\Produk;
use App\Repository\KeranjangRepository;
use App\Repository\ProdukRepository;

/**
 * Use case #6 Mengelola Keranjang Belanja (FR-06) - dengan reservasi stok.
 *
 * - Isi keranjang disimpan di tabel `keranjang` (bukan $_SESSION); session hanya pengenal (idSesi).
 * - Stok langsung dikurangi saat barang masuk keranjang (produk.stok = stok tersedia).
 * - Barang disimpan BATAS_SIMPAN_KERANJANG_MENIT sejak keranjang terakhir diubah; setiap perubahan
 *   memperpanjang waktu simpan seluruh keranjang.
 * - Waktu simpan habis -> lepasReservasiKedaluwarsa() mengembalikan stok tepat satu kali dan menghapus item.
 */
class KeranjangController
{
    private ProdukRepository $produkRepo;
    private KeranjangRepository $keranjangRepo;

    public function __construct()
    {
        $this->produkRepo = new ProdukRepository();
        $this->keranjangRepo = new KeranjangRepository();
    }

    /** Pengenal keranjang pelanggan. */
    public static function idSesi(): string
    {
        return (string) session_id();
    }

    /** UI-1 Halaman Keranjang Belanja. */
    public function index(): void
    {
        Response::view('pelanggan/keranjang/index', [
            'title' => 'Keranjang Belanja',
            'isi'   => $this->getIsiKeranjang(),
        ]);
    }

    /**
     * Isi keranjang yang masih berlaku beserta data produk terkini.
     * @return array{items: array, total: float, jumlahUnit: int, adaMasalah: bool, kedaluwarsa: ?string}
     */
    public function getIsiKeranjang(): array
    {
        $baris = $this->keranjangRepo->findBySesi(self::idSesi());
        $produk = $this->produkRepo->getHargaByIds(array_column($baris, 'idProduk'));
        $items = [];
        $total = 0.0;
        $unit = 0;
        $adaMasalah = false;
        $kedaluwarsa = null;

        foreach ($baris as $b) {
            $id = $b['idProduk'];
            $jumlah = $b['jumlah'];
            /** @var Produk|null $p */
            $p = $produk[$id] ?? null;
            $masalah = ($p === null || !$p->getAktif())
                ? 'Produk sedang tidak tersedia. Hapus dari keranjang untuk melanjutkan.'
                : null;
            $subtotal = $b['harga'] * $jumlah;
            if ($masalah === null) {
                $total += $subtotal;
                $unit += $jumlah;
            } else {
                $adaMasalah = true;
            }
            $kedaluwarsa = $kedaluwarsa === null ? $b['kedaluwarsa'] : min($kedaluwarsa, $b['kedaluwarsa']);
            $items[] = ['idProduk' => $id, 'produk' => $p, 'jumlah' => $jumlah, 'subtotal' => $subtotal, 'masalah' => $masalah];
        }
        return ['items' => $items, 'total' => $total, 'jumlahUnit' => $unit, 'adaMasalah' => $adaMasalah, 'kedaluwarsa' => $kedaluwarsa];
    }

    public function hitungTotal(): float
    {
        return $this->getIsiKeranjang()['total'];
    }

    /** POST /keranjang/tambah */
    public function tambahItem(): void
    {
        $id = (int) Request::post('idProduk');
        $jumlah = $this->jumlahValid(Request::post('jumlah', '1'));
        $maks = $this->maksUnit();
        if ($jumlah === null) {
            $this->gagal('Jumlah harus berupa bilangan bulat minimal 1.');
        }
        $this->cekBatasAksi();
        if ($id <= 0 || $this->produkRepo->findById($id, true) === null) {
            $this->gagal('Produk tidak ditemukan atau sedang tidak tersedia.');
        }
        $idSesi = self::idSesi();

        $hasil = $this->transaksi(function () use ($idSesi, $id, $jumlah, $maks): string {
            // Kunci baris item sesi ini agar dua tab/klik bersamaan tidak melewati batas 5 unit.
            $lama = (int) $this->keranjangRepo->findItemForUpdate($idSesi, $id);
            if ($lama + $jumlah > $maks) {
                return 'Maksimal ' . $maks . ' unit per produk di keranjang' . ($lama ? ' (sudah ' . $lama . ' unit di keranjang).' : '.');
            }
            if ($this->produkRepo->kurangiStokAtomik($id, $jumlah) === 0) {
                return 'Stok tidak mencukupi';
            }
            $this->keranjangRepo->simpanItem($idSesi, $id, $jumlah);
            $this->keranjangRepo->perpanjang($idSesi);
            return '';
        });
        if ($hasil !== '') {
            $this->gagal($hasil);
        }
        $p = $this->produkRepo->findById($id);
        $this->sukses(($p ? $p->getNama() : 'Produk') . ' ditambahkan ke keranjang.', '/keranjang');
    }

    /** POST /keranjang/ubah */
    public function ubahJumlah(): void
    {
        $id = (int) Request::post('idProduk');
        $jumlahBaru = $this->jumlahValid(Request::post('jumlah'));
        $maks = $this->maksUnit();
        if ($jumlahBaru === null) {
            $this->gagal('Jumlah harus berupa bilangan bulat minimal 1.');
        }
        if ($jumlahBaru > $maks) {
            $this->gagal('Maksimal ' . $maks . ' unit per produk di keranjang.');
        }
        $this->cekBatasAksi();
        $idSesi = self::idSesi();

        $hasil = $this->transaksi(function () use ($idSesi, $id, $jumlahBaru): string {
            $lama = $this->keranjangRepo->findItemForUpdate($idSesi, $id);
            if ($lama === null) {
                return 'Item tidak ada di keranjang (waktu simpan mungkin sudah habis).';
            }
            $selisih = $jumlahBaru - $lama;
            if ($selisih > 0 && $this->produkRepo->kurangiStokAtomik($id, $selisih) === 0) {
                return 'Stok tidak mencukupi';
            }
            if ($selisih < 0) {
                $this->produkRepo->kembalikanStok($id, -$selisih);
            }
            $this->keranjangRepo->ubahJumlah($idSesi, $id, $jumlahBaru);
            $this->keranjangRepo->perpanjang($idSesi);
            return '';
        });
        if ($hasil !== '') {
            $this->gagal($hasil);
        }
        $this->sukses('Jumlah diperbarui.', '/keranjang');
    }

    /** POST /keranjang/hapus */
    public function hapusItem(): void
    {
        $id = (int) Request::post('idProduk');
        $this->cekBatasAksi();
        $idSesi = self::idSesi();

        $this->transaksi(function () use ($idSesi, $id): string {
            $jumlah = $this->keranjangRepo->findItemForUpdate($idSesi, $id);
            if ($jumlah !== null) {
                $this->produkRepo->kembalikanStok($id, $jumlah);
                $this->keranjangRepo->hapusItem($idSesi, $id);
            }
            return '';
        });
        $this->sukses('Item dihapus dari keranjang.', '/keranjang');
    }

    /**
     * Lepas reservasi yang waktu simpannya habis: stok dikembalikan tepat satu kali, item dihapus.
     * Dipanggil di bootstrap pada awal setiap permintaan (dan opsional oleh cron).
     * Kegagalan hanya dicatat di log; permintaan tetap dilanjutkan.
     * @return int jumlah baris keranjang yang dilepas
     */
    public function lepasReservasiKedaluwarsa(): int
    {
        try {
            $this->keranjangRepo->beginTransaction();
            $baris = $this->keranjangRepo->findKedaluwarsaForUpdate();
            foreach ($baris as $b) {
                $this->produkRepo->kembalikanStok($b['idProduk'], $b['jumlah']);
            }
            $this->keranjangRepo->hapusByIds(array_column($baris, 'idKeranjang'));
            $this->keranjangRepo->commit();
            return count($baris);
        } catch (\Throwable $e) {
            try { $this->keranjangRepo->rollback(); } catch (\Throwable) { /* tidak ada transaksi aktif */ }
            ErrorHandler::log($e);
            return 0;
        }
    }

    // ------------------------------------------------------------------

    /** Total unit di keranjang sesi ini (ikon keranjang). */
    public static function jumlahUnit(): int
    {
        try {
            return (new KeranjangRepository())->hitungUnit(self::idSesi());
        } catch (\Throwable) {
            return 0;
        }
    }

    /** Jumlah produk ini yang sudah ada di keranjang sesi ini. */
    public function jumlahDiKeranjang(int $idProduk): int
    {
        foreach ($this->keranjangRepo->findBySesi(self::idSesi()) as $b) {
            if ($b['idProduk'] === $idProduk) {
                return $b['jumlah'];
            }
        }
        return 0;
    }

    private function maksUnit(): int
    {
        return max(1, (int) Config::get('toko.maks_unit_per_produk', 5));
    }

    /** MAKS_AKSI_KERANJANG per 10 menit per sesi/alamat IP. Aksi yang ditolak tidak mengubah stok. */
    private function cekBatasAksi(): void
    {
        $limiter = new RateLimiter(
            'keranjang',
            (int) Config::get('toko.maks_aksi_keranjang', 30),
            60 * (int) Config::get('toko.maks_aksi_keranjang_menit', 10)
        );
        if ($limiter->terlampaui()) {
            $this->gagal('Terlalu banyak perubahan keranjang dalam waktu singkat. Silakan coba lagi dalam ' . $limiter->sisaMenit() . ' menit.');
        }
        $limiter->catat();
    }

    /**
     * Jalankan $fn dalam satu transaksi. $fn mengembalikan '' bila sukses (COMMIT) atau pesan
     * galat (ROLLBACK). Deadlock/lock wait diulang sekali; kegagalan lain dicatat di log.
     */
    private function transaksi(callable $fn): string
    {
        for ($coba = 1; ; $coba++) {
            try {
                $this->keranjangRepo->beginTransaction();
                $pesan = $fn();
                $pesan === '' ? $this->keranjangRepo->commit() : $this->keranjangRepo->rollback();
                return $pesan;
            } catch (\PDOException $e) {
                try { $this->keranjangRepo->rollback(); } catch (\Throwable) { /* abaikan */ }
                $kode = (int) ($e->errorInfo[1] ?? 0);
                if ($coba < 2 && in_array($kode, [1213, 1205], true)) { // deadlock / lock wait timeout
                    continue;
                }
                ErrorHandler::log($e);
                return 'Keranjang gagal diperbarui. Silakan coba lagi.';
            }
        }
    }

    private function jumlahValid(string $v): ?int
    {
        if (!preg_match('/^\d{1,4}$/', trim($v))) {
            return null;
        }
        $n = (int) $v;
        return $n >= 1 ? $n : null;
    }

    private function sukses(string $pesan, string $redirect): never
    {
        if (Request::wantsJson()) {
            $isi = $this->getIsiKeranjang();
            $items = [];
            foreach ($isi['items'] as $it) {
                $items[$it['idProduk']] = [
                    'jumlah' => $it['jumlah'], 'subtotal' => rupiah($it['subtotal']), 'masalah' => $it['masalah'],
                    'stok'   => $it['produk'] ? $it['produk']->getStok() : 0,
                ];
            }
            Response::json('success', [
                'jumlahKeranjang' => jumlahKeranjang(),
                'total'           => rupiah($isi['total']),
                'jumlahUnit'      => $isi['jumlahUnit'],
                'adaMasalah'      => $isi['adaMasalah'],
                'kosong'          => $isi['items'] === [],
                'items'           => $items,
                'disimpanSampai'  => $isi['kedaluwarsa'] ? date('H.i', strtotime($isi['kedaluwarsa'])) : null,
            ], $pesan);
        }
        Session::flash('sukses', $pesan);
        Request::post('kembali') === '1' ? Response::back($redirect) : Response::redirect($redirect);
    }

    private function gagal(string $pesan): never
    {
        if (Request::wantsJson()) {
            Response::json('error', ['jumlahKeranjang' => jumlahKeranjang()], $pesan, 422);
        }
        Session::flash('gagal', $pesan);
        Response::back('/keranjang');
    }
}
