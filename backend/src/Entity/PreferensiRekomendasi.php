<?php
namespace App\Entity;

/**
 * Value object preferensi pelanggan (tidak disimpan di basis data).
 */
class PreferensiRekomendasi
{
    private string $ruangan = '';
    private string $kebutuhan = '';
    private ?float $budgetMin = null;
    private ?float $budgetMax = null;
    private string $gaya = '';
    private string $material = '';
    private string $ukuran = '';

    /** Bentuk objek preferensi dari input form (UI-4). */
    public static function ambilPreferensi(array $input): self
    {
        $p = new self();
        $s = fn(string $k) => is_string($input[$k] ?? null) ? mb_substr(trim($input[$k]), 0, 100) : '';
        $p->ruangan = $s('ruangan');
        $p->kebutuhan = $s('kebutuhan');
        $p->gaya = $s('gaya');
        $p->material = $s('material');
        $p->ukuran = $s('ukuran');
        foreach (['budgetMin' => 'budget_min', 'budgetMax' => 'budget_max'] as $prop => $key) {
            $v = is_string($input[$key] ?? null) ? trim($input[$key]) : '';
            $num = $v === '' ? null : \App\Core\Validator::toNumber($v);
            $p->$prop = $num;
        }
        return $p;
    }

    /** Untuk menampilkan ringkasan kriteria pada hasil (UI-5). */
    public function ringkasan(): array
    {
        $r = [$this->ruangan];
        foreach ([$this->kebutuhan, $this->gaya, $this->material, $this->ukuran] as $v) {
            if ($v !== '') {
                $r[] = $v;
            }
        }
        $r[] = rupiah($this->budgetMin ?? 0) . ' – ' . rupiah($this->budgetMax ?? 0);
        return $r;
    }

    /** Bentuk entity dari baris hasil query. */
    public static function fromArray(array $row): self
    {
        $e = new self();
        if (isset($row['ruangan'])) { $e->ruangan = (string) $row['ruangan']; }
        if (isset($row['kebutuhan'])) { $e->kebutuhan = (string) $row['kebutuhan']; }
        if (array_key_exists('budgetMin', $row)) { $e->budgetMin = $row['budgetMin'] === null ? null : (float) $row['budgetMin']; }
        if (array_key_exists('budgetMax', $row)) { $e->budgetMax = $row['budgetMax'] === null ? null : (float) $row['budgetMax']; }
        if (isset($row['gaya'])) { $e->gaya = (string) $row['gaya']; }
        if (isset($row['material'])) { $e->material = (string) $row['material']; }
        if (isset($row['ukuran'])) { $e->ukuran = (string) $row['ukuran']; }
        return $e;
    }

    public function toArray(): array
    {
        return [
            'ruangan' => $this->ruangan,
            'kebutuhan' => $this->kebutuhan,
            'budgetMin' => $this->budgetMin,
            'budgetMax' => $this->budgetMax,
            'gaya' => $this->gaya,
            'material' => $this->material,
            'ukuran' => $this->ukuran,
        ];
    }

    public function getRuangan(): string
    {
        return $this->ruangan;
    }

    public function setRuangan(string $ruangan): void
    {
        $this->ruangan = $ruangan;
    }

    public function getKebutuhan(): string
    {
        return $this->kebutuhan;
    }

    public function setKebutuhan(string $kebutuhan): void
    {
        $this->kebutuhan = $kebutuhan;
    }

    public function getBudgetMin(): ?float
    {
        return $this->budgetMin;
    }

    public function setBudgetMin(?float $budgetMin): void
    {
        $this->budgetMin = $budgetMin;
    }

    public function getBudgetMax(): ?float
    {
        return $this->budgetMax;
    }

    public function setBudgetMax(?float $budgetMax): void
    {
        $this->budgetMax = $budgetMax;
    }

    public function getGaya(): string
    {
        return $this->gaya;
    }

    public function setGaya(string $gaya): void
    {
        $this->gaya = $gaya;
    }

    public function getMaterial(): string
    {
        return $this->material;
    }

    public function setMaterial(string $material): void
    {
        $this->material = $material;
    }

    public function getUkuran(): string
    {
        return $this->ukuran;
    }

    public function setUkuran(string $ukuran): void
    {
        $this->ukuran = $ukuran;
    }
}
