<?php
/**
 * Dashboard admin (FR-12) + UI-7 Notifikasi Stok Menipis (FR-24).
 * @var array $produk {total, aktif, nonaktif}
 * @var int $pesananBaru, $menungguVerifikasi, $lewatBatas, $ambang
 * @var \App\Entity\Produk[] $stokMenipis
 * @var array $penjualanBulanIni {transaksi, pendapatan}
 * @var array $pesananTerbaru, $pembayaranMenunggu
 */
$bulan = BULAN_PANJANG_ID[(int) date('n')] . ' ' . date('Y');
$kpi = [
    ['Total Produk', $produk['total'], 'inventory_2', $produk['aktif'] . ' aktif · ' . $produk['nonaktif'] . ' nonaktif', 'admin/produk'],
    ['Pesanan Masuk', $pesananBaru, 'shopping_bag', 'Menunggu konfirmasi' . ($lewatBatas ? " · {$lewatBatas} lewat batas bayar" : ''), 'admin/pesanan?status=' . rawurlencode('Menunggu Konfirmasi')],
    ['Menunggu Verifikasi', $menungguVerifikasi, 'schedule', 'Pembayaran perlu diperiksa', 'admin/pembayaran?status=' . rawurlencode('Menunggu Verifikasi')],
    ['Stok Menipis', count($stokMenipis), 'warning', 'Stok di bawah ' . $ambang . ' unit', 'admin/stok?status=menipis'],
];
?>
<?= \App\Core\View::partial('partials/admin-judul', [
    'eyebrow' => 'Ringkasan Operasional',
    'judul'   => 'Dashboard',
    'deskripsi' => 'Pantau produk, pesanan masuk, pembayaran yang menunggu verifikasi, stok menipis, dan penjualan.',
    'aksi'    => '<a href="' . e(url('admin/laporan')) . '" class="btn-sekunder btn-kecil"><span class="material-symbols-outlined text-[18px]">bar_chart</span>Laporan Penjualan</a>'
               . '<a href="' . e(url('admin/produk/tambah')) . '" class="btn-primer btn-kecil"><span class="material-symbols-outlined text-[18px]">add</span>Tambah Produk</a>',
]) ?>

<!-- KPI -->
<section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
  <?php foreach ($kpi as [$label, $nilai, $ikon, $ket, $link]): ?>
    <a href="<?= e(url($link)) ?>" class="p-5 rounded-xl bg-surface-card border border-border-warm hover:border-primary transition-colors flex flex-col justify-between gap-4">
      <div class="flex items-start justify-between">
        <span class="font-label-sm text-label-sm text-secondary uppercase tracking-wider"><?= e($label) ?></span>
        <span class="w-8 h-8 rounded-full bg-surface-subtle flex items-center justify-center"><span class="material-symbols-outlined text-[18px]"><?= $ikon ?></span></span>
      </div>
      <div class="font-headline-md text-headline-md text-primary leading-none"><?= $nilai ?></div>
      <p class="font-body-sm text-[12.5px] text-secondary pt-3 border-t border-border-warm"><?= e($ket) ?></p>
    </a>
  <?php endforeach; ?>
</section>

<!-- Penjualan bulan ini -->
<section class="grid grid-cols-1 md:grid-cols-2 gap-4">
  <div class="p-5 rounded-xl bg-surface-subtle border border-border-warm flex items-center justify-between gap-4">
    <div><span class="eyebrow">Transaksi · <?= e($bulan) ?></span><p class="font-headline-md text-headline-md text-primary mt-1"><?= $penjualanBulanIni['transaksi'] ?></p><p class="font-body-sm text-[12.5px] text-secondary">Tidak termasuk pesanan Dibatalkan</p></div>
    <span class="material-symbols-outlined text-[36px] text-outline">receipt_long</span>
  </div>
  <div class="p-5 rounded-xl bg-surface-subtle border border-border-warm flex items-center justify-between gap-4">
    <div><span class="eyebrow">Pendapatan · <?= e($bulan) ?></span><p class="font-headline-md text-headline-sm md:text-headline-md text-primary mt-1"><?= rupiah($penjualanBulanIni['pendapatan']) ?></p><p class="font-body-sm text-[12.5px] text-secondary">Hanya pembayaran berstatus Lunas</p></div>
    <span class="material-symbols-outlined text-[36px] text-outline">payments</span>
  </div>
</section>

<!-- UI-7 ListStokMenipis -->
<?php if ($stokMenipis): ?>
<section class="p-space-lg rounded-xl border border-primary bg-surface-subtle flex flex-col lg:flex-row lg:items-start justify-between gap-space-lg">
  <div class="flex items-start gap-4">
    <span class="w-10 h-10 shrink-0 rounded-lg bg-primary text-on-primary flex items-center justify-center"><span class="material-symbols-outlined">priority_high</span></span>
    <div>
      <h2 class="font-title-md text-title-md text-primary">Peringatan Stok Menipis: <?= count($stokMenipis) ?> produk</h2>
      <p class="font-body-sm text-body-sm text-secondary">Stok di bawah ambang batas <?= $ambang ?> unit (nilai dari berkas konfigurasi).</p>
      <ul class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-1.5">
        <?php foreach (array_slice($stokMenipis, 0, 10) as $p): ?>
          <li class="flex items-center gap-2 font-body-sm text-body-sm">
            <span class="w-1.5 h-1.5 rounded-full <?= $p->getStok() === 0 ? 'bg-error' : 'bg-primary' ?>"></span>
            <?= e($p->getNama()) ?> <span class="text-secondary">(<?= $p->getStok() === 0 ? 'Habis' : 'sisa ' . $p->getStok() . ' unit' ?>)</span>
            <?php if (!$p->getAktif()): ?><span class="chip border-border-warm text-secondary text-[10px] py-0">nonaktif</span><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php if (count($stokMenipis) > 10): ?><p class="font-caption text-caption text-secondary mt-2 normal-case tracking-normal">+<?= count($stokMenipis) - 10 ?> produk lainnya</p><?php endif; ?>
    </div>
  </div>
  <!-- BtnKeStok -->
  <a href="<?= e(url('admin/stok?status=menipis')) ?>" class="btn-primer btn-kecil shrink-0"><span class="material-symbols-outlined text-[18px]">warehouse</span>Kelola Stok</a>
</section>
<?php endif; ?>

<section class="grid grid-cols-1 2xl:grid-cols-12 gap-space-lg items-start">
  <!-- Pembayaran menunggu verifikasi -->
  <div class="2xl:col-span-7 kartu overflow-hidden">
    <div class="p-space-lg flex items-center justify-between gap-3 border-b border-border-warm">
      <div><h2 class="font-headline-sm text-headline-sm text-primary">Pembayaran Menunggu Verifikasi</h2><p class="font-body-sm text-body-sm text-secondary">Periksa bukti dan cocokkan dengan mutasi rekening.</p></div>
      <span class="chip bg-surface-subtle border-border-warm text-primary"><span class="w-1.5 h-1.5 rounded-full bg-primary"></span><?= $menungguVerifikasi ?> menunggu</span>
    </div>
    <?php if ($pembayaranMenunggu): ?>
      <div class="overflow-x-auto">
        <table class="tabel min-w-[560px]">
          <thead><tr><th>No. Pesanan</th><th>Pelanggan</th><th>Metode</th><th class="text-right">Total</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($pembayaranMenunggu as $b): ?>
              <tr>
                <td class="font-label-sm text-label-sm"><?= e(kodePesanan((int) $b['idPesanan'])) ?></td>
                <td><?= e($b['namaPelanggan']) ?><div class="font-caption text-caption text-secondary normal-case tracking-normal">Bayar: <?= e(tanggalIndo($b['tanggalBayar'], false)) ?></div></td>
                <td><span class="chip border-border-warm text-on-surface-variant"><?= e($b['metode']) ?></span></td>
                <td class="text-right font-label-sm text-label-sm"><?= rupiah($b['totalHarga']) ?></td>
                <td class="text-right"><a href="<?= e(url('admin/pembayaran/' . $b['idPesanan'])) ?>" class="btn-sekunder btn-kecil">Periksa</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="p-space-lg font-body-sm text-body-sm text-secondary">Tidak ada pembayaran yang menunggu verifikasi.</p>
    <?php endif; ?>
  </div>

  <!-- Pesanan terbaru -->
  <div class="2xl:col-span-5 kartu-muted p-space-lg flex flex-col gap-3">
    <div class="flex items-center justify-between"><h2 class="font-title-md text-title-md text-primary">Pesanan Terbaru</h2><a href="<?= e(url('admin/pesanan')) ?>" class="font-label-sm text-label-sm underline underline-offset-4">Semua</a></div>
    <?php foreach ($pesananTerbaru as $ps): ?>
      <a href="<?= e(url('admin/pesanan/' . $ps['idPesanan'])) ?>" class="p-3 rounded-xl bg-surface-card border border-border-warm hover:border-primary flex items-center justify-between gap-3">
        <div class="min-w-0">
          <p class="font-label-sm text-label-sm"><?= e(kodePesanan((int) $ps['idPesanan'])) ?> · <?= e($ps['namaPelanggan']) ?></p>
          <p class="font-caption text-caption text-secondary normal-case tracking-normal"><?= e(tanggalIndo($ps['tanggal'])) ?> · <?= rupiah($ps['totalHarga']) ?></p>
        </div>
        <?= \App\Core\View::partial('partials/badge', ['status' => $ps['status']]) ?>
      </a>
    <?php endforeach; ?>
    <?php if (!$pesananTerbaru): ?><p class="font-body-sm text-body-sm text-secondary">Belum ada pesanan.</p><?php endif; ?>
  </div>
</section>
