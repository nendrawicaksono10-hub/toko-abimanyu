<?php
namespace App\Entity;

/**
 * Entity pembayaran (tabel pembayaran, Tabel 4.16). Relasi 1:1 dengan pesanan.
 */
class Pembayaran
{
    private ?int $idPembayaran = null;
    private int $idPesanan = 0;
    private string $metode = '';
    private string $statusPembayaran = 'Belum Dibayar';
    private ?string $namaPengirim = null;
    private ?string $tanggalBayar = null;
    private ?string $buktiUrl = null;
    private ?string $tanggalVerifikasi = null;
    private ?string $alasanPenolakan = null;

    public const METODE = ['Transfer Bank', 'QRIS', 'COD'];
    public const STATUS = ['Belum Dibayar', 'Menunggu Verifikasi', 'Lunas', 'Ditolak'];

    public function isCod(): bool
    {
        return $this->metode === 'COD';
    }

    /** Pelanggan boleh mengonfirmasi bila non-COD dan status Belum Dibayar/Ditolak (Algoritma #5). */
    public function bolehKonfirmasi(): bool
    {
        return !$this->isCod() && in_array($this->statusPembayaran, ['Belum Dibayar', 'Ditolak'], true);
    }

    public function getDetail(): array
    {
        return $this->toArray();
    }

    /** Bentuk entity dari baris hasil query. */
    public static function fromArray(array $row): self
    {
        $e = new self();
        if (array_key_exists('idPembayaran', $row)) { $e->idPembayaran = $row['idPembayaran'] === null ? null : (int) $row['idPembayaran']; }
        if (isset($row['idPesanan'])) { $e->idPesanan = (int) $row['idPesanan']; }
        if (isset($row['metode'])) { $e->metode = (string) $row['metode']; }
        if (isset($row['statusPembayaran'])) { $e->statusPembayaran = (string) $row['statusPembayaran']; }
        if (array_key_exists('namaPengirim', $row)) { $e->namaPengirim = $row['namaPengirim'] === null ? null : (string) $row['namaPengirim']; }
        if (array_key_exists('tanggalBayar', $row)) { $e->tanggalBayar = $row['tanggalBayar'] === null ? null : (string) $row['tanggalBayar']; }
        if (array_key_exists('buktiUrl', $row)) { $e->buktiUrl = $row['buktiUrl'] === null ? null : (string) $row['buktiUrl']; }
        if (array_key_exists('tanggalVerifikasi', $row)) { $e->tanggalVerifikasi = $row['tanggalVerifikasi'] === null ? null : (string) $row['tanggalVerifikasi']; }
        if (array_key_exists('alasanPenolakan', $row)) { $e->alasanPenolakan = $row['alasanPenolakan'] === null ? null : (string) $row['alasanPenolakan']; }
        return $e;
    }

    public function toArray(): array
    {
        return [
            'idPembayaran' => $this->idPembayaran,
            'idPesanan' => $this->idPesanan,
            'metode' => $this->metode,
            'statusPembayaran' => $this->statusPembayaran,
            'namaPengirim' => $this->namaPengirim,
            'tanggalBayar' => $this->tanggalBayar,
            'buktiUrl' => $this->buktiUrl,
            'tanggalVerifikasi' => $this->tanggalVerifikasi,
            'alasanPenolakan' => $this->alasanPenolakan,
        ];
    }

    public function getIdPembayaran(): ?int
    {
        return $this->idPembayaran;
    }

    public function setIdPembayaran(?int $idPembayaran): void
    {
        $this->idPembayaran = $idPembayaran;
    }

    public function getIdPesanan(): int
    {
        return $this->idPesanan;
    }

    public function setIdPesanan(int $idPesanan): void
    {
        $this->idPesanan = $idPesanan;
    }

    public function getMetode(): string
    {
        return $this->metode;
    }

    public function setMetode(string $metode): void
    {
        $this->metode = $metode;
    }

    public function getStatusPembayaran(): string
    {
        return $this->statusPembayaran;
    }

    public function setStatusPembayaran(string $statusPembayaran): void
    {
        $this->statusPembayaran = $statusPembayaran;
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

    public function getBuktiUrl(): ?string
    {
        return $this->buktiUrl;
    }

    public function setBuktiUrl(?string $buktiUrl): void
    {
        $this->buktiUrl = $buktiUrl;
    }

    public function getTanggalVerifikasi(): ?string
    {
        return $this->tanggalVerifikasi;
    }

    public function setTanggalVerifikasi(?string $tanggalVerifikasi): void
    {
        $this->tanggalVerifikasi = $tanggalVerifikasi;
    }

    public function getAlasanPenolakan(): ?string
    {
        return $this->alasanPenolakan;
    }

    public function setAlasanPenolakan(?string $alasanPenolakan): void
    {
        $this->alasanPenolakan = $alasanPenolakan;
    }
}
