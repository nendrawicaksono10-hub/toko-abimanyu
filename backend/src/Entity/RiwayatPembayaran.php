<?php
namespace App\Entity;

/**
 * Entity riwayat pembayaran (tabel riwayat_pembayaran, Tabel 4.17). Tambah-saja.
 */
class RiwayatPembayaran
{
    private ?int $idRiwayat = null;
    private int $idPembayaran = 0;
    private ?string $namaPengirim = null;
    private ?string $tanggalBayar = null;
    private string $buktiUrl = '';
    private ?string $waktuKirim = null;
    private string $hasil = 'Menunggu Verifikasi';
    private ?string $catatanAdmin = null;
    private ?string $waktuVerifikasi = null;

    public function getDetail(): array
    {
        return $this->toArray();
    }

    /** Bentuk entity dari baris hasil query. */
    public static function fromArray(array $row): self
    {
        $e = new self();
        if (array_key_exists('idRiwayat', $row)) { $e->idRiwayat = $row['idRiwayat'] === null ? null : (int) $row['idRiwayat']; }
        if (isset($row['idPembayaran'])) { $e->idPembayaran = (int) $row['idPembayaran']; }
        if (array_key_exists('namaPengirim', $row)) { $e->namaPengirim = $row['namaPengirim'] === null ? null : (string) $row['namaPengirim']; }
        if (array_key_exists('tanggalBayar', $row)) { $e->tanggalBayar = $row['tanggalBayar'] === null ? null : (string) $row['tanggalBayar']; }
        if (isset($row['buktiUrl'])) { $e->buktiUrl = (string) $row['buktiUrl']; }
        if (array_key_exists('waktuKirim', $row)) { $e->waktuKirim = $row['waktuKirim'] === null ? null : (string) $row['waktuKirim']; }
        if (isset($row['hasil'])) { $e->hasil = (string) $row['hasil']; }
        if (array_key_exists('catatanAdmin', $row)) { $e->catatanAdmin = $row['catatanAdmin'] === null ? null : (string) $row['catatanAdmin']; }
        if (array_key_exists('waktuVerifikasi', $row)) { $e->waktuVerifikasi = $row['waktuVerifikasi'] === null ? null : (string) $row['waktuVerifikasi']; }
        return $e;
    }

    public function toArray(): array
    {
        return [
            'idRiwayat' => $this->idRiwayat,
            'idPembayaran' => $this->idPembayaran,
            'namaPengirim' => $this->namaPengirim,
            'tanggalBayar' => $this->tanggalBayar,
            'buktiUrl' => $this->buktiUrl,
            'waktuKirim' => $this->waktuKirim,
            'hasil' => $this->hasil,
            'catatanAdmin' => $this->catatanAdmin,
            'waktuVerifikasi' => $this->waktuVerifikasi,
        ];
    }

    public function getIdRiwayat(): ?int
    {
        return $this->idRiwayat;
    }

    public function setIdRiwayat(?int $idRiwayat): void
    {
        $this->idRiwayat = $idRiwayat;
    }

    public function getIdPembayaran(): int
    {
        return $this->idPembayaran;
    }

    public function setIdPembayaran(int $idPembayaran): void
    {
        $this->idPembayaran = $idPembayaran;
    }

    public function getNamaPengirim(): ?string
    {
        return $this->namaPengirim;
    }

    public function setNamaPengirim(?string $namaPengirim): void
    {
        $this->namaPengirim = $namaPengirim;
    }

    public function getTanggalBayar(): ?string
    {
        return $this->tanggalBayar;
    }

    public function setTanggalBayar(?string $tanggalBayar): void
    {
        $this->tanggalBayar = $tanggalBayar;
    }

    public function getBuktiUrl(): string
    {
        return $this->buktiUrl;
    }

    public function setBuktiUrl(string $buktiUrl): void
    {
        $this->buktiUrl = $buktiUrl;
    }

    public function getWaktuKirim(): ?string
    {
        return $this->waktuKirim;
    }

    public function setWaktuKirim(?string $waktuKirim): void
    {
        $this->waktuKirim = $waktuKirim;
    }

    public function getHasil(): string
    {
        return $this->hasil;
    }

    public function setHasil(string $hasil): void
    {
        $this->hasil = $hasil;
    }

    public function getCatatanAdmin(): ?string
    {
        return $this->catatanAdmin;
    }

    public function setCatatanAdmin(?string $catatanAdmin): void
    {
        $this->catatanAdmin = $catatanAdmin;
    }

    public function getWaktuVerifikasi(): ?string
    {
        return $this->waktuVerifikasi;
    }

    public function setWaktuVerifikasi(?string $waktuVerifikasi): void
    {
        $this->waktuVerifikasi = $waktuVerifikasi;
    }
}
