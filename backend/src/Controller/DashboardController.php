<?php
namespace App\Controller;

use App\Core\Config;
use App\Core\Response;
use App\Repository\PembayaranRepository;
use App\Repository\PesananRepository;
use App\Repository\ProdukRepository;

/**
 * Use case #10 Mengelola Dashboard (FR-12, FR-24, UI-7).
 */
class DashboardController
{
    private ProdukRepository $produkRepo;
    private PesananRepository $pesananRepo;
    private PembayaranRepository $pembayaranRepo;

    public function __construct()
    {
        $this->produkRepo = new ProdukRepository();
        $this->pesananRepo = new PesananRepository();
        $this->pembayaranRepo = new PembayaranRepository();
    }

    public function getRingkasan(): void
    {
        $batasJam = (int) Config::get('toko.batas_waktu_bayar_jam', 24);
        $awalBulan = date('Y-m-01');
        Response::view('admin/dashboard/index', [
            'title'              => 'Dashboard',
            'produk'             => $this->produkRepo->hitungProduk(),
            'pesananBaru'        => $this->pesananRepo->hitungPesananBaru(),
            'menungguVerifikasi' => $this->pembayaranRepo->hitungMenungguVerifikasi(),
            'stokMenipis'        => (new StokController())->getDaftarStokMenipis(),
            'penjualanBulanIni'  => $this->pembayaranRepo->ringkasanPenjualan($awalBulan),
            'lewatBatas'         => $this->pesananRepo->hitungLewatBatas($batasJam),
            'pesananTerbaru'     => $this->pesananRepo->pesananTerbaru(6),
            'pembayaranMenunggu' => $this->pembayaranRepo->findAll('Menunggu Verifikasi', '', 5, 0),
            'ambang'             => (int) Config::get('toko.ambang_stok_menipis', 5),
        ], 'admin');
    }
}
