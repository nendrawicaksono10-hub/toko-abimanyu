<?php
namespace App\Controller;

use App\Core\Config;
use App\Core\Response;
use App\Entity\PreferensiRekomendasi;
use App\Repository\ProdukRepository;
use App\Service\MesinRekomendasi;

/**
 * Use case #2 Mendapatkan Rekomendasi Produk (FR-10, FR-25) - Algoritma #1.
 * UI-4 Form Preferensi & UI-5 Hasil Rekomendasi berada pada satu halaman.
 */
class RekomendasiController
{
    private MesinRekomendasi $mesinRekomendasi;
    private ProdukRepository $produkRepo;

    public function __construct()
    {
        $this->mesinRekomendasi = new MesinRekomendasi();
        $this->produkRepo = new ProdukRepository();
    }

    /** GET /rekomendasi (form) & GET /rekomendasi?cari=1&... (hasil) */
    public function index(): void
    {
        $budgetMaks = $this->batasBudget();
        $data = [
            'title'      => 'Rekomendasi Produk',
            'opsi'       => $this->opsiForm(),
            'budgetMaks' => $budgetMaks,
            'pref'       => null,
            'hasil'      => null,
            'pesan'      => null,
            'errors'     => [],
            'bobot'      => MesinRekomendasi::BOBOT,
        ];

        if (($_GET['cari'] ?? '') === '1') {
            $pref = PreferensiRekomendasi::ambilPreferensi($_GET);
            $data['pref'] = $pref;
            $errors = $this->validasiPreferensi($pref);
            if ($errors) {
                $data['errors'] = $errors;
                $data['pesan'] = 'Lengkapi pilihan wajib: ' . implode(' ', $errors);
            } else {
                $data['hasil'] = $this->prosesRekomendasi($pref);
            }
        }
        Response::view('pelanggan/rekomendasi/index', $data);
    }

    /** Algoritma #1 langkah 2: ruangan dan budget wajib & valid. */
    public function validasiPreferensi(PreferensiRekomendasi $p): array
    {
        $e = [];
        if ($p->getRuangan() === '') {
            $e['ruangan'] = 'Pilih jenis ruangan.';
        }
        $min = $p->getBudgetMin();
        $max = $p->getBudgetMax();
        if ($min === null || $max === null) {
            $e['budget'] = 'Tentukan rentang budget minimum dan maksimum.';
        } elseif ($min < 0 || $max < 0) {
            $e['budget'] = 'Budget tidak boleh negatif.';
        } elseif ($min > $max) {
            $e['budget'] = 'Budget minimum tidak boleh lebih besar dari budget maksimum.';
        }
        return $e;
    }

    /** Algoritma #1 langkah 3-10. */
    public function prosesRekomendasi(PreferensiRekomendasi $pref): array
    {
        $kandidat = $this->produkRepo->getKandidatRekomendasi((float) $pref->getBudgetMin(), (float) $pref->getBudgetMax());
        $this->mesinRekomendasi->setDaftarProduk($kandidat);
        return $this->mesinRekomendasi->proses($pref, (int) Config::get('toko.maks_rekomendasi', 10));
    }

    private function opsiForm(): array
    {
        $opsi = [];
        foreach (['ruangan', 'gaya', 'material', 'ukuran'] as $k) {
            $nilai = (array) Config::get('atribut.' . $k, []);
            foreach ($this->produkRepo->nilaiAtribut($k) as $v) {
                if (!in_array($v, $nilai, true)) {
                    $nilai[] = $v;
                }
            }
            $opsi[$k] = $nilai;
        }
        return $opsi;
    }

    /** Batas atas slider budget: harga tertinggi produk aktif, dibulatkan ke atas. */
    private function batasBudget(): int
    {
        $max = $this->produkRepo->hargaTertinggiAktif();
        $langkah = 500000;
        return max($langkah * 2, (int) (ceil($max / $langkah) * $langkah));
    }
}
