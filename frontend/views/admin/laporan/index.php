<?php
/**
 * UI-21 Halaman Laporan Penjualan (FR-18, FR-46).
 * @var string $awal, $akhir
 * @var ?string $error
 * @var array $rekap [{tanggal, jumlahTransaksi, pendapatan}]
 * @var array $total {transaksi, pendapatan}
 */
$cepat = [
    'Bulan Ini'  => [date('Y-m-01'), date('Y-m-d')],
    'Bulan Lalu' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month'))],
    '30 Hari'    => [date('Y-m-d', strtotime('-29 days')), date('Y-m-d')],
    'Tahun Ini'  => [date('Y-01-01'), date('Y-m-d')],
];
$ekspor = fn($f) => url('admin/laporan/ekspor', ['awal' => $awal, 'akhir' => $akhir, 'format' => $f]);
?>
<?= \App\Core\View::partial('partials/admin-judul', [
    'eyebrow' => 'Laporan Penjualan & Finansial', 'judul' => 'Laporan Penjualan',
    'deskripsi' => 'Rekap jumlah transaksi dan pendapatan per tanggal pada periode terpilih. Dapat diekspor ke PDF atau Excel.',
]) ?>

<section class="p-space-lg rounded-xl bg-surface-subtle border border-border-warm flex flex-col gap-space-md">
  <form method="get" action="<?= e(url('admin/laporan')) ?>" class="flex flex-col lg:flex-row lg:items-end gap-space-md" novalidate>
    <div class="grid grid-cols-2 gap-3 flex-1 max-w-xl">
      <div><label for="awal" class="label">Tanggal Mulai <span class="text-error">*</span></label><input id="awal" name="awal" type="date" required value="<?= e($awal) ?>" class="input"></div>
      <div><label for="akhir" class="label">Tanggal Akhir <span class="text-error">*</span></label><input id="akhir" name="akhir" type="date" required value="<?= e($akhir) ?>" class="input"></div>
    </div>
    <div class="flex flex-wrap gap-3">
      <!-- BtnTampilkan -->
      <button type="submit" class="btn-primer"><span class="material-symbols-outlined text-[18px]">refresh</span>Tampilkan Laporan</button>
      <!-- BtnEkspor -->
      <?php if (!$error): ?>
        <a href="<?= e($ekspor('pdf')) ?>" class="btn-sekunder"><span class="material-symbols-outlined text-[18px]">picture_as_pdf</span>Ekspor PDF</a>
        <a href="<?= e($ekspor('xlsx')) ?>" class="btn-sekunder"><span class="material-symbols-outlined text-[18px]">table_view</span>Ekspor Excel</a>
      <?php endif; ?>
    </div>
  </form>
  <div class="flex flex-wrap gap-2">
    <?php foreach ($cepat as $lab => [$a, $b]): $on = $a === $awal && $b === $akhir; ?>
      <a href="<?= e(url('admin/laporan', ['awal' => $a, 'akhir' => $b])) ?>" class="chip px-4 py-1.5 font-label-sm text-label-sm <?= $on ? 'bg-primary text-on-primary border-primary' : 'bg-surface-card border-border-warm hover:border-primary' ?>"><?= $lab ?></a>
    <?php endforeach; ?>
  </div>
  <?php if ($error): ?><p class="pesan-galat text-body-sm" role="alert"><?= e($error) ?></p><?php endif; ?>
</section>

<?php if (!$error): ?>
<section class="grid grid-cols-1 md:grid-cols-2 gap-4">
  <!-- LblTotalTransaksi -->
  <div class="p-space-lg rounded-xl border border-border-warm flex flex-col gap-3">
    <div class="flex items-start justify-between"><span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary">Total Transaksi Berhasil</span><span class="w-9 h-9 rounded-lg border border-border-warm flex items-center justify-center"><span class="material-symbols-outlined text-[20px]">receipt_long</span></span></div>
    <p class="font-display text-headline-lg text-primary"><?= $total['transaksi'] ?> <span class="font-body-md text-body-md text-secondary">transaksi</span></p>
    <p class="font-body-sm text-[12.5px] text-secondary pt-3 border-t border-border-warm">Pesanan berstatus Dibatalkan tidak dihitung.</p>
  </div>
  <!-- LblPendapatan -->
  <div class="p-space-lg rounded-xl border border-primary bg-surface-subtle flex flex-col gap-3">
    <div class="flex items-start justify-between"><span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary">Total Pendapatan Bersih</span><span class="w-9 h-9 rounded-lg bg-primary text-on-primary flex items-center justify-center"><span class="material-symbols-outlined text-[20px]">account_balance_wallet</span></span></div>
    <p class="font-display text-headline-md md:text-headline-lg text-primary"><?= rupiah($total['pendapatan']) ?></p>
    <p class="font-body-sm text-[12.5px] text-secondary pt-3 border-t border-border-warm">Hanya pesanan dengan pembayaran berstatus Lunas.</p>
  </div>
</section>

<section class="p-space-md rounded-xl bg-surface-subtle border border-border-warm flex items-start gap-3">
  <span class="material-symbols-outlined">info</span>
  <ul class="font-body-sm text-body-sm text-on-surface-variant grid grid-cols-1 md:grid-cols-3 gap-x-6 gap-y-1 list-disc pl-4">
    <li>Total transaksi tidak menghitung pesanan <strong>Dibatalkan</strong>.</li>
    <li>Pendapatan hanya dari pembayaran berstatus <strong>Lunas</strong>.</li>
    <li>Total belum termasuk ongkos kirim (diatur di luar sistem).</li>
  </ul>
</section>

<!-- TblRincianHarian -->
<section class="kartu overflow-hidden">
  <div class="p-space-lg border-b border-border-warm">
    <h2 class="font-headline-sm text-headline-sm text-primary">Rincian Penjualan Harian</h2>
    <p class="font-body-sm text-body-sm text-secondary">Periode <?= e(tanggalIndo($awal, false, true)) ?> s/d <?= e(tanggalIndo($akhir, false, true)) ?></p>
  </div>
  <div class="overflow-x-auto">
    <table class="tabel min-w-[520px]">
      <thead><tr><th class="w-14">No</th><th>Tanggal</th><th class="text-center">Jumlah Transaksi</th><th class="text-right">Pendapatan</th></tr></thead>
      <tbody>
        <?php foreach ($rekap as $i => $r): ?>
          <tr><td class="text-secondary"><?= $i + 1 ?></td><td><?= e(tanggalIndo($r['tanggal'], false)) ?></td><td class="text-center"><span class="chip border-border-warm"><?= $r['jumlahTransaksi'] ?> transaksi</span></td><td class="text-right font-label-sm text-label-sm"><?= rupiah($r['pendapatan']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$rekap): ?><tr><td colspan="4" class="text-center text-secondary py-space-xl">Tidak ada transaksi pada periode ini.</td></tr><?php endif; ?>
      </tbody>
      <tfoot>
        <tr class="bg-surface-subtle"><td colspan="2" class="px-4 py-4 font-label-md text-label-md uppercase tracking-wider">Total Keseluruhan</td><td class="px-4 py-4 text-center font-label-md text-label-md"><?= $total['transaksi'] ?> transaksi</td><td class="px-4 py-4 text-right font-title-md text-title-md"><?= rupiah($total['pendapatan']) ?></td></tr>
      </tfoot>
    </table>
  </div>
</section>
<?php endif; ?>
