<?php
/** Template HTML untuk ekspor PDF (Dompdf, A4) - Algoritma #6 langkah 4. */
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
  @page { margin: 28mm 18mm 22mm 18mm; }
  body { font-family: Helvetica, Arial, sans-serif; font-size: 11pt; color: #1c1b1c; }
  h1 { font-family: Times, serif; font-size: 22pt; margin: 0 0 4pt 0; }
  .meta { color: #5e5e5e; font-size: 9.5pt; margin-bottom: 14pt; }
  table { width: 100%; border-collapse: collapse; }
  th { text-align: left; font-size: 8.5pt; text-transform: uppercase; letter-spacing: .5pt; color: #5e5e5e; border-bottom: 1px solid #18181b; padding: 7pt 6pt; }
  td { border-bottom: 1px solid #e5e5e5; padding: 7pt 6pt; }
  .r { text-align: right; } .c { text-align: center; }
  tfoot td { font-weight: bold; border-top: 1.5px solid #18181b; border-bottom: none; background: #f4f4f4; }
  .ringkas { margin: 0 0 16pt 0; }
  .ringkas td { border: 1px solid #e5e5e5; padding: 9pt; width: 50%; }
  .lbl { font-size: 8.5pt; color: #5e5e5e; text-transform: uppercase; }
  .val { font-size: 15pt; font-weight: bold; }
  .catatan { margin-top: 14pt; font-size: 8.5pt; color: #5e5e5e; }
</style>
</head>
<body>
  <h1>Laporan Penjualan</h1>
  <div class="meta">Toko Abimanyu &middot; Periode <?= e(tanggalIndo($awal, false, true)) ?> s/d <?= e(tanggalIndo($akhir, false, true)) ?> &middot; Dicetak <?= e(tanggalIndo(date('Y-m-d H:i:s'))) ?></div>
  <table class="ringkas"><tr>
    <td><div class="lbl">Total Transaksi Berhasil</div><div class="val"><?= $total['transaksi'] ?></div></td>
    <td><div class="lbl">Total Pendapatan Bersih</div><div class="val"><?= rupiah($total['pendapatan']) ?></div></td>
  </tr></table>
  <table>
    <thead><tr><th style="width:8%">No</th><th>Tanggal</th><th class="c">Jumlah Transaksi</th><th class="r">Pendapatan</th></tr></thead>
    <tbody>
      <?php foreach ($rekap as $i => $r): ?>
        <tr><td><?= $i + 1 ?></td><td><?= e(tanggalIndo($r['tanggal'], false)) ?></td><td class="c"><?= $r['jumlahTransaksi'] ?></td><td class="r"><?= rupiah($r['pendapatan']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$rekap): ?><tr><td colspan="4" class="c">Tidak ada transaksi pada periode ini.</td></tr><?php endif; ?>
    </tbody>
    <tfoot><tr><td colspan="2">Total</td><td class="c"><?= $total['transaksi'] ?></td><td class="r"><?= rupiah($total['pendapatan']) ?></td></tr></tfoot>
  </table>
  <p class="catatan">Total transaksi tidak menghitung pesanan Dibatalkan. Pendapatan hanya menghitung pesanan dengan pembayaran berstatus Lunas. Nilai belum termasuk ongkos kirim.</p>
</body>
</html>
