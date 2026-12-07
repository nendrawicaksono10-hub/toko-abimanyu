<?php
namespace App\Service;

use App\Entity\PreferensiRekomendasi;
use App\Entity\Produk;

/**
 * MesinRekomendasi - Algoritma #1 Rule-Based Scoring (FR-25, NFR-08).
 *
 * Dipisahkan dari logika utama agar kelak dapat diganti dengan model lain
 * (mis. content-based / collaborative filtering) tanpa mengubah struktur data.
 *
 * Budget TIDAK menjadi komponen skor: penyaringan budget & stok dilakukan
 * oleh basis data (Query #3) sebelum produk masuk ke mesin ini.
 */
class MesinRekomendasi
{
    /** Bobot kecocokan (konstanta). Ubah nilai di sini untuk menyesuaikan bobot. */
    public const BOBOT = [
        'ruangan'   => 3,
        'kebutuhan' => 3,
        'gaya'      => 2,
        'material'  => 2,
        'ukuran'    => 1,
    ];

    /** @var Produk[] */
    private array $daftarProduk = [];

    /** @return Produk[] */
    public function getDaftarProduk(): array
    {
        return $this->daftarProduk;
    }

    /** @param Produk[] $daftarProduk */
    public function setDaftarProduk(array $daftarProduk): void
    {
        $this->daftarProduk = $daftarProduk;
    }

    /**
     * Langkah 5: hitung skor kecocokan satu produk (tanpa membedakan huruf besar/kecil).
     * Kriteria opsional yang kosong dilewati.
     * @return array{skor:int, cocok:string[]}
     */
    public function hitungSkorKecocokan(Produk $produk, PreferensiRekomendasi $pref): array
    {
        $skor = 0;
        $cocok = [];
        $sama = fn(string $a, string $b) => mb_strtolower(trim($a)) === mb_strtolower(trim($b));

        if ($pref->getRuangan() !== '' && $sama($produk->getRuangan(), $pref->getRuangan())) {
            $skor += self::BOBOT['ruangan'];
            $cocok[] = 'ruangan';
        }
        if ($pref->getKebutuhan() !== '' && $this->kebutuhanCocok($produk, $pref->getKebutuhan())) {
            $skor += self::BOBOT['kebutuhan'];
            $cocok[] = 'kebutuhan';
        }
        if ($pref->getGaya() !== '' && $sama($produk->getGaya(), $pref->getGaya())) {
            $skor += self::BOBOT['gaya'];
            $cocok[] = 'gaya';
        }
        if ($pref->getMaterial() !== '' && $sama($produk->getMaterial(), $pref->getMaterial())) {
            $skor += self::BOBOT['material'];
            $cocok[] = 'material';
        }
        if ($pref->getUkuran() !== '' && $sama($produk->getUkuran(), $pref->getUkuran())) {
            $skor += self::BOBOT['ukuran'];
            $cocok[] = 'ukuran';
        }
        return ['skor' => $skor, 'cocok' => $cocok];
    }

    /**
     * Kebutuhan dianggap cocok bila kata kunci muncul pada nama produk atau nama kategori.
     * Untuk kata kunci lebih dari satu kata, setiap kata harus muncul (mis. "kursi jati"
     * cocok dengan "Kursi Makan Kayu Jati").
     */
    private function kebutuhanCocok(Produk $produk, string $kebutuhan): bool
    {
        $teks = mb_strtolower($produk->getNama() . ' ' . $produk->getNamaKategori());
        $kata = preg_split('/\s+/u', mb_strtolower(trim($kebutuhan)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (!$kata) {
            return false;
        }
        foreach ($kata as $k) {
            if (!str_contains($teks, $k)) {
                return false;
            }
        }
        return true;
    }

    /** Total bobot kriteria yang diisi pelanggan (penyebut persentase, langkah 8). */
    public function totalBobot(PreferensiRekomendasi $pref): int
    {
        $total = 0;
        foreach (self::BOBOT as $kriteria => $bobot) {
            $getter = 'get' . ucfirst($kriteria);
            if ($pref->$getter() !== '') {
                $total += $bobot;
            }
        }
        return $total;
    }

    /**
     * Langkah 4-10: beri skor, eliminasi skor 0, urutkan, hitung persentase, ambil N teratas.
     * @return array<int, array{produk:Produk, skor:int, persen:int, cocok:string[]}>
     */
    public function proses(PreferensiRekomendasi $pref, int $maks = 10): array
    {
        $totalBobot = max(1, $this->totalBobot($pref));
        $hasil = [];
        foreach ($this->daftarProduk as $produk) {
            ['skor' => $skor, 'cocok' => $cocok] = $this->hitungSkorKecocokan($produk, $pref);
            if ($skor === 0) {
                continue; // langkah 6: eliminasi skor 0
            }
            $hasil[] = [
                'produk' => $produk,
                'skor'   => $skor,
                'persen' => (int) round($skor / $totalBobot * 100),
                'cocok'  => $cocok,
            ];
        }
        // Langkah 7: skor tertinggi; seri -> harga termurah -> nama.
        usort($hasil, function ($a, $b) {
            return [$b['skor'], $a['produk']->getHarga(), mb_strtolower($a['produk']->getNama())]
               <=> [$a['skor'], $b['produk']->getHarga(), mb_strtolower($b['produk']->getNama())];
        });
        return array_slice($hasil, 0, $maks);
    }
}
