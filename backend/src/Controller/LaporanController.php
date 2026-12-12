<?php
namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repository\PesananRepository;

/**
 * Use case #13 Melihat Laporan Penjualan (FR-18) & ekspor PDF/Excel (FR-46, Algoritma #6).
 */
class LaporanController
{
    private PesananRepository $pesananRepo;

    public function __construct()
    {
        $this->pesananRepo = new PesananRepository();
    }

    /** UI-21 Halaman Laporan Penjualan. */
    public function generateLaporan(): void
    {
        $awal = Request::query('awal', date('Y-m-01'));
        $akhir = Request::query('akhir', date('Y-m-d'));
        $error = $this->validasiPeriode($awal, $akhir);
        $rekap = $error ? [] : $this->pesananRepo->rekapPeriode($awal, $akhir);
        Response::view('admin/laporan/index', [
            'title' => 'Laporan Penjualan',
            'awal'  => $awal,
            'akhir' => $akhir,
            'error' => $error,
            'rekap' => $rekap,
            'total' => $this->hitungTotal($rekap),
        ], 'admin');
    }

    /** Kedua tanggal wajib, format valid, awal tidak setelah akhir. */
    public function validasiPeriode(string $awal, string $akhir): ?string
    {
        $valid = fn($d) => ($x = \DateTime::createFromFormat('!Y-m-d', $d)) && $x->format('Y-m-d') === $d;
        if ($awal === '' || $akhir === '') {
            return 'Tanggal mulai dan tanggal akhir wajib diisi.';
        }
        if (!$valid($awal) || !$valid($akhir)) {
            return 'Format tanggal tidak valid.';
        }
        if ($awal > $akhir) {
            return 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.';
        }
        return null;
    }

    private function hitungTotal(array $rekap): array
    {
        return [
            'transaksi'  => array_sum(array_column($rekap, 'jumlahTransaksi')),
            'pendapatan' => array_sum(array_column($rekap, 'pendapatan')),
        ];
    }

    /** GET /admin/laporan/ekspor?awal=&akhir=&format=pdf|xlsx */
    public function eksporLaporan(): void
    {
        $awal = Request::query('awal');
        $akhir = Request::query('akhir');
        $format = Request::query('format');
        $kembali = '/admin/laporan?' . http_build_query(['awal' => $awal, 'akhir' => $akhir]);

        if (!in_array($format, ['pdf', 'xlsx'], true)) {
            Session::flash('gagal', 'Format ekspor tidak dikenal. Pilih PDF atau Excel (.xlsx).');
            Response::redirect($kembali);
        }
        if ($err = $this->validasiPeriode($awal, $akhir)) {
            Session::flash('gagal', $err);
            Response::redirect($kembali);
        }
        $rekap = $this->pesananRepo->rekapPeriode($awal, $akhir);
        $this->buatBerkas($rekap, $this->hitungTotal($rekap), $format, $awal, $akhir, $kembali);
    }

    /** Algoritma #6 langkah 4-6: berkas dikirim langsung ke browser, tidak disimpan di server. */
    public function buatBerkas(array $rekap, array $total, string $format, string $awal, string $akhir, string $kembali): void
    {
        $nama = "laporan-penjualan_{$awal}_{$akhir}.{$format}";
        if ($format === 'pdf') {
            if (!class_exists(\Dompdf\Dompdf::class)) {
                Session::flash('gagal', 'Pustaka Dompdf belum terpasang. Jalankan "composer install" di folder backend.');
                Response::redirect($kembali);
            }
            $html = View::render('admin/laporan/pdf', compact('rekap', 'total', 'awal', 'akhir'), null);
            $pdf = new \Dompdf\Dompdf(['isRemoteEnabled' => false, 'defaultFont' => 'Helvetica']);
            $pdf->loadHtml($html, 'UTF-8');
            $pdf->setPaper('A4', 'portrait');
            $pdf->render();
            $output = $pdf->output();
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $nama . '"');
            header('Content-Length: ' . strlen($output));
            header('Cache-Control: private, no-store');
            echo $output;
            exit;
        }

        if (!class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            Session::flash('gagal', 'Pustaka PhpSpreadsheet belum terpasang. Jalankan "composer install" di folder backend.');
            Response::redirect($kembali);
        }
        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $book->getProperties()->setCreator('Toko Abimanyu')->setTitle('Laporan Penjualan');
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Laporan Penjualan');
        $sheet->setCellValue('A1', 'Laporan Penjualan Toko Abimanyu');
        $sheet->setCellValue('A2', 'Periode: ' . tanggalIndo($awal, false) . ' s/d ' . tanggalIndo($akhir, false));
        $sheet->setCellValue('A3', 'Dicetak: ' . tanggalIndo(date('Y-m-d H:i:s')));
        $sheet->fromArray(['Tanggal', 'Jumlah Transaksi', 'Pendapatan'], null, 'A5');
        $r = 6;
        foreach ($rekap as $row) {
            $sheet->setCellValue("A{$r}", \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(strtotime($row['tanggal'] . ' 00:00:00')));
            $sheet->setCellValue("B{$r}", $row['jumlahTransaksi']);
            $sheet->setCellValue("C{$r}", $row['pendapatan']);
            $r++;
        }
        $akhirData = max(6, $r - 1);
        $sheet->setCellValue("A{$r}", 'Total');
        if ($rekap) {
            $sheet->setCellValue("B{$r}", "=SUM(B6:B{$akhirData})");
            $sheet->setCellValue("C{$r}", "=SUM(C6:C{$akhirData})");
        } else {
            $sheet->setCellValue("B{$r}", 0);
            $sheet->setCellValue("C{$r}", 0);
        }
        $sheet->getStyle("A6:A{$akhirData}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $sheet->getStyle("C6:C{$r}")->getNumberFormat()->setFormatCode('"Rp" #,##0');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A5:C5')->getFont()->setBold(true);
        $sheet->getStyle("A{$r}:C{$r}")->getFont()->setBold(true);
        foreach (['A' => 16, 'B' => 20, 'C' => 22] as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $nama . '"');
        header('Cache-Control: private, no-store');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');
        exit;
    }
}
