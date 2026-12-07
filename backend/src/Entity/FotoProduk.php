<?php
namespace App\Entity;

/**
 * Entity foto tambahan produk (tabel foto_produk, Tabel 4.18).
 */
class FotoProduk
{
    private ?int $idFoto = null;
    private int $idProduk = 0;
    private string $fotoUrl = '';
    private int $urutan = 1;

    public function getDetail(): array
    {
        return $this->toArray();
    }

    /** Bentuk entity dari baris hasil query. */
    public static function fromArray(array $row): self
    {
        $e = new self();
        if (array_key_exists('idFoto', $row)) { $e->idFoto = $row['idFoto'] === null ? null : (int) $row['idFoto']; }
        if (isset($row['idProduk'])) { $e->idProduk = (int) $row['idProduk']; }
        if (isset($row['fotoUrl'])) { $e->fotoUrl = (string) $row['fotoUrl']; }
        if (isset($row['urutan'])) { $e->urutan = (int) $row['urutan']; }
        return $e;
    }

    public function toArray(): array
    {
        return [
            'idFoto' => $this->idFoto,
            'idProduk' => $this->idProduk,
            'fotoUrl' => $this->fotoUrl,
            'urutan' => $this->urutan,
        ];
    }

    public function getIdFoto(): ?int
    {
        return $this->idFoto;
    }

    public function setIdFoto(?int $idFoto): void
    {
        $this->idFoto = $idFoto;
    }

    public function getIdProduk(): int
    {
        return $this->idProduk;
    }

    public function setIdProduk(int $idProduk): void
    {
        $this->idProduk = $idProduk;
    }

    public function getFotoUrl(): string
    {
        return $this->fotoUrl;
    }

    public function setFotoUrl(string $fotoUrl): void
    {
        $this->fotoUrl = $fotoUrl;
    }

    public function getUrutan(): int
    {
        return $this->urutan;
    }

    public function setUrutan(int $urutan): void
    {
        $this->urutan = $urutan;
    }
}
