<?php
namespace App\Entity;

/**
 * Entity riwayat status pesanan (tabel riwayat_status_pesanan, Tabel 4.19). Tambah-saja.
 */
class RiwayatStatusPesanan
{
    private ?int $idRiwayatStatus = null;
    private int $idPesanan = 0;
    private string $statusLama = '';
    private string $statusBaru = '';
    private ?string $waktu = null;
    private string $oleh = '';

    public function getDetail(): array
    {
        return $this->toArray();
    }

    /** Bentuk entity dari baris hasil query. */
    public static function fromArray(array $row): self
    {
        $e = new self();
        if (array_key_exists('idRiwayatStatus', $row)) { $e->idRiwayatStatus = $row['idRiwayatStatus'] === null ? null : (int) $row['idRiwayatStatus']; }
        if (isset($row['idPesanan'])) { $e->idPesanan = (int) $row['idPesanan']; }
        if (isset($row['statusLama'])) { $e->statusLama = (string) $row['statusLama']; }
        if (isset($row['statusBaru'])) { $e->statusBaru = (string) $row['statusBaru']; }
        if (array_key_exists('waktu', $row)) { $e->waktu = $row['waktu'] === null ? null : (string) $row['waktu']; }
        if (isset($row['oleh'])) { $e->oleh = (string) $row['oleh']; }
        return $e;
    }

    public function toArray(): array
    {
        return [
            'idRiwayatStatus' => $this->idRiwayatStatus,
            'idPesanan' => $this->idPesanan,
            'statusLama' => $this->statusLama,
            'statusBaru' => $this->statusBaru,
            'waktu' => $this->waktu,
            'oleh' => $this->oleh,
        ];
    }

    public function getIdRiwayatStatus(): ?int
    {
        return $this->idRiwayatStatus;
    }

    public function setIdRiwayatStatus(?int $idRiwayatStatus): void
    {
        $this->idRiwayatStatus = $idRiwayatStatus;
    }

    public function getIdPesanan(): int
    {
        return $this->idPesanan;
    }

    public function setIdPesanan(int $idPesanan): void
    {
        $this->idPesanan = $idPesanan;
    }

    public function getStatusLama(): string
    {
        return $this->statusLama;
    }

    public function setStatusLama(string $statusLama): void
    {
        $this->statusLama = $statusLama;
    }

    public function getStatusBaru(): string
    {
        return $this->statusBaru;
    }

    public function setStatusBaru(string $statusBaru): void
    {
        $this->statusBaru = $statusBaru;
    }

    public function getWaktu(): ?string
    {
        return $this->waktu;
    }

    public function setWaktu(?string $waktu): void
    {
        $this->waktu = $waktu;
    }

    public function getOleh(): string
    {
        return $this->oleh;
    }

    public function setOleh(string $oleh): void
    {
        $this->oleh = $oleh;
    }
}
