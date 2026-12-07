<?php
/**
 * UI-13 Halaman Verifikasi Pembayaran (FR-35, FR-36, FR-38, FR-40).
 * @var array $daftar, $perStatus
 * @var string $status, $q
 * @var \App\Core\Paginator $pg
 * @var ?array $detail {pesanan, pembayaran, riwayat, bolehTerima, bolehTolak}
 */
$qs = ['status' => $status, 'q' => $q, 'hal' => $pg->halaman > 1 ? $pg->halaman : null];
?>
<?= \App\Core\View::partial('partials/admin-judul', [
    'eyebrow' => 'Keuangan', 'judul' => 'Verifikasi Pembayaran',
    'deskripsi' => 'Periksa bukti pembayaran pelanggan, cocokkan dengan mutasi rekening/QRIS, lalu terima atau tolak. Tanpa payment gateway.',
    'aksi' => '<span class="chip px-4 py-2 bg-primary text-on-primary border-primary font-label-sm text-label-sm"><span class="material-symbols-outlined text-[16px]">schedule</span>' . ($perStatus['Menunggu Verifikasi'] ?? 0) . ' menunggu verifikasi</span>',
]) ?>

<section class="p-space-md rounded-xl bg-surface-subtle border border-border-warm flex flex-col xl:flex-row xl:items-center justify-between gap-3">
  <!-- DdlFilterStatus -->
  <form method="get" action="<?= e(url('admin/pembayaran')) ?>" class="flex flex-wrap items-center gap-2" data-auto-submit>
    <label for="filter-status" class="font-label-sm text-label-sm text-secondary">Filter status</label>
    <select id="filter-status" name="status" class="input py-2 w-56">
      <option value="">Semua (<?= array_sum($perStatus) ?>)</option>
      <?php foreach ($perStatus as $s => $n): ?><option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?> (<?= $n ?>)</option><?php endforeach; ?>
    </select>
    <?php if ($q): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
    <noscript><button class="btn-sekunder btn-kecil">Terapkan</button></noscript>
  </form>
  <form method="get" action="<?= e(url('admin/pembayaran')) ?>" class="flex gap-2" role="search">
    <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
    <input name="q" type="search" value="<?= e($q) ?>" maxlength="100" placeholder="No. pesanan / nama pelanggan" class="input py-2 w-64" aria-label="Cari pembayaran">
    <button class="btn-sekunder btn-kecil">Cari</button>
  </form>
</section>

<!-- TblPembayaran -->
<section class="kartu overflow-hidden">
  <div class="overflow-x-auto">
    <table class="tabel min-w-[900px]">
      <thead><tr><th>No. Pesanan</th><th>Pelanggan</th><th>Metode</th><th class="text-right">Total</th><th>Tanggal Bayar</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($daftar as $b): ?>
          <tr class="<?= $detail && (int) $b['idPesanan'] === $detail['pesanan']->getIdPesanan() ? 'bg-surface-subtle' : '' ?>">
            <td class="font-label-md text-label-md text-primary"><?= e(kodePesanan((int) $b['idPesanan'])) ?><?php if ($b['statusPesanan'] === 'Dibatalkan'): ?><p class="font-caption text-caption text-error font-normal">Pesanan dibatalkan</p><?php endif; ?></td>
            <td><p><?= e($b['namaPelanggan']) ?></p><p class="font-caption text-caption text-secondary normal-case tracking-normal"><?= e(tanggalIndo($b['tanggal'])) ?></p></td>
            <td><span class="chip border-border-warm text-on-surface-variant"><span class="material-symbols-outlined text-[14px]"><?= $b['metode'] === 'QRIS' ? 'qr_code_2' : ($b['metode'] === 'COD' ? 'local_shipping' : 'account_balance') ?></span><?= e($b['metode']) ?></span></td>
            <td class="text-right font-label-sm text-label-sm whitespace-nowrap"><?= rupiah($b['totalHarga']) ?></td>
            <td><?= e(tanggalIndo($b['tanggalBayar'], false)) ?><?php if ((int) $b['jumlahRiwayat'] > 1): ?><p class="font-caption text-caption text-secondary normal-case tracking-normal"><?= (int) $b['jumlahRiwayat'] ?>× konfirmasi</p><?php endif; ?></td>
            <td><?= \App\Core\View::partial('partials/badge', ['status' => $b['statusPembayaran']]) ?></td>
            <td class="text-right"><a href="<?= e(url('admin/pembayaran/' . $b['idPesanan'], $qs)) ?>" class="btn-sekunder btn-kecil"><?= $b['statusPembayaran'] === 'Menunggu Verifikasi' ? 'Periksa' : 'Lihat' ?></a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$daftar): ?><tr><td colspan="7" class="text-center text-secondary py-space-xl">Tidak ada data pembayaran.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="px-space-md py-3 border-t border-border-warm flex flex-col md:flex-row md:items-center justify-between gap-3 bg-surface-subtle">
    <p class="font-body-sm text-body-sm text-secondary">Menampilkan <strong class="text-primary"><?= $pg->dari() ?>–<?= $pg->sampai() ?></strong> dari <strong class="text-primary"><?= $pg->total ?></strong> pembayaran</p>
    <?= \App\Core\View::partial('partials/pagination', ['pg' => $pg, 'path' => 'admin/pembayaran', 'query' => ['status' => $status, 'q' => $q]]) ?>
  </div>
</section>

<?php if ($detail):
  /** @var \App\Entity\Pesanan $ps */ $ps = $detail['pesanan'];
  /** @var \App\Entity\Pembayaran $pb */ $pb = $detail['pembayaran'];
  $tutup = url('admin/pembayaran', $qs);
  $buktiTerbaru = $pb->getBuktiUrl();
?>
<div class="fixed inset-0 z-[60] bg-ink/40 backdrop-blur-[2px] flex items-start sm:items-center justify-center p-3 sm:p-6 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="judul-bayar" data-modal data-tutup-ke="<?= e($tutup) ?>">
  <div class="w-full max-w-4xl bg-surface-card rounded-2xl border border-border-warm shadow-[0_8px_30px_rgba(0,0,0,0.08)] overflow-hidden my-auto">
    <div class="px-space-lg py-space-md bg-surface-subtle border-b border-border-warm flex items-start justify-between gap-3">
      <div>
        <h2 id="judul-bayar" class="font-headline-sm text-headline-sm text-primary flex flex-wrap items-center gap-2">Pembayaran <?= e($ps->getKodePesanan()) ?> <?= \App\Core\View::partial('partials/badge', ['status' => $pb->getStatusPembayaran()]) ?></h2>
        <p class="font-body-sm text-body-sm text-secondary"><?= e($ps->getNamaPelanggan()) ?> · <?= e($pb->getMetode()) ?> · <?= rupiah($ps->getTotalHarga()) ?> · Pesanan <?= e($ps->getStatus()) ?></p>
      </div>
      <a href="<?= e($tutup) ?>" class="p-2 rounded-full hover:bg-surface-muted" aria-label="Tutup"><span class="material-symbols-outlined">close</span></a>
    </div>
    <div class="p-space-lg grid grid-cols-1 lg:grid-cols-12 gap-space-lg">
      <!-- ImgBukti -->
      <div class="lg:col-span-5 flex flex-col gap-3">
        <p class="eyebrow">Bukti Pembayaran Terbaru</p>
        <?php if ($buktiTerbaru): ?>
          <a href="<?= e(url('admin/bukti/' . $buktiTerbaru)) ?>" target="_blank" rel="noopener" class="block rounded-xl border border-border-warm overflow-hidden bg-surface-subtle group" title="Klik untuk memperbesar">
            <img src="<?= e(url('admin/bukti/' . $buktiTerbaru)) ?>" alt="Bukti pembayaran <?= e($ps->getKodePesanan()) ?>" class="w-full max-h-[420px] object-contain group-hover:opacity-90">
          </a>
          <dl class="grid grid-cols-2 gap-2 font-body-sm text-body-sm">
            <dt class="text-secondary">Nama pengirim</dt><dd><?= e($pb->getNamaPengirim()) ?></dd>
            <dt class="text-secondary">Tanggal bayar</dt><dd><?= e(tanggalIndo($pb->getTanggalBayar(), false)) ?></dd>
          </dl>
        <?php else: ?>
          <div class="aspect-[4/3] rounded-xl border border-dashed border-border-warm bg-surface-subtle flex flex-col items-center justify-center text-center p-space-md gap-2">
            <span class="material-symbols-outlined text-[36px] text-outline"><?= $pb->isCod() ? 'local_shipping' : 'hourglass_empty' ?></span>
            <p class="font-body-sm text-body-sm text-secondary"><?= $pb->isCod() ? 'Metode COD tidak memiliki bukti unggahan. Tandai Lunas setelah uang diterima.' : 'Pelanggan belum mengunggah bukti pembayaran.' ?></p>
          </div>
        <?php endif; ?>
        <a href="<?= e(url('admin/pesanan/' . $ps->getIdPesanan())) ?>" class="btn-sekunder btn-kecil w-fit"><span class="material-symbols-outlined text-[16px]">receipt_long</span>Lihat Pesanan</a>
      </div>

      <div class="lg:col-span-7 flex flex-col gap-space-md">
        <?php if ($pb->getStatusPembayaran() === 'Ditolak' && $pb->getAlasanPenolakan()): ?>
          <p class="px-4 py-3 rounded-xl bg-error-container/60 border border-error-container text-on-error-container font-body-sm text-body-sm">Ditolak: <?= e($pb->getAlasanPenolakan()) ?></p>
        <?php endif; ?>

        <?php if ($detail['bolehTerima']): ?>
          <!-- TxtCatatanAdmin + BtnTerima / BtnTolak -->
          <form method="post" class="p-space-md rounded-xl bg-surface-subtle border border-border-warm flex flex-col gap-3" data-form-verifikasi>
            <?= csrf_field() ?>
            <p class="font-label-md text-label-md">Keputusan Verifikasi</p>
            <div>
              <label for="catatan" class="label">Catatan Admin <span class="text-secondary font-normal">(wajib saat menolak)</span></label>
              <textarea id="catatan" name="catatan" rows="2" maxlength="255" class="input" placeholder="mis. Nominal transfer kurang / Kelebihan bayar Rp10.000 akan dikembalikan"></textarea>
            </div>
            <p class="font-caption text-caption text-secondary normal-case tracking-normal">Periksa riwayat dan mutasi rekening sebelum menerima. Sistem tidak mendeteksi pembayaran ganda; kelebihan bayar dikembalikan di luar sistem.</p>
            <div class="flex flex-wrap gap-3">
              <button type="submit" formaction="<?= e(url('admin/pembayaran/' . $ps->getIdPesanan() . '/terima')) ?>" class="btn-primer"><span class="material-symbols-outlined text-[18px]">check</span><?= $pb->isCod() ? 'Tandai Lunas (uang diterima)' : 'Terima Pembayaran' ?></button>
              <?php if ($detail['bolehTolak']): ?>
                <button type="submit" formaction="<?= e(url('admin/pembayaran/' . $ps->getIdPesanan() . '/tolak')) ?>" class="btn-bahaya" data-tolak><span class="material-symbols-outlined text-[18px]">close</span>Tolak</button>
              <?php endif; ?>
            </div>
          </form>
        <?php elseif ($ps->getStatus() === 'Dibatalkan'): ?>
          <p class="px-4 py-3 rounded-xl bg-surface-muted border border-border-warm font-body-sm text-body-sm">Pesanan sudah <strong>Dibatalkan</strong> — pembayaran tidak dapat diverifikasi. Pengembalian dana (bila ada) dilakukan di luar sistem.</p>
        <?php else: ?>
          <p class="px-4 py-3 rounded-xl bg-surface-muted border border-border-warm font-body-sm text-body-sm">Tidak ada tindakan verifikasi untuk status <strong><?= e($pb->getStatusPembayaran()) ?></strong>.</p>
        <?php endif; ?>

        <!-- TblRiwayatBukti -->
        <div>
          <p class="eyebrow mb-2">Riwayat Bukti Pesanan</p>
          <?php if ($detail['riwayat']): ?>
          <div class="overflow-x-auto rounded-xl border border-border-warm">
            <table class="tabel min-w-[540px]">
              <thead><tr><th>Waktu Kirim</th><th>Pengirim</th><th>Bukti</th><th>Hasil</th><th>Catatan</th></tr></thead>
              <tbody>
                <?php foreach ($detail['riwayat'] as $r): ?>
                  <tr>
                    <td class="whitespace-nowrap"><?= e(tanggalIndo($r->getWaktuKirim())) ?><p class="font-caption text-caption text-secondary normal-case tracking-normal">Bayar: <?= e(tanggalIndo($r->getTanggalBayar(), false)) ?></p></td>
                    <td><?= e($r->getNamaPengirim()) ?></td>
                    <td><a href="<?= e(url('admin/bukti/' . $r->getBuktiUrl())) ?>" target="_blank" rel="noopener" class="font-label-sm text-label-sm underline underline-offset-4 whitespace-nowrap">Lihat ↗</a></td>
                    <td><?= \App\Core\View::partial('partials/badge', ['status' => $r->getHasil()]) ?></td>
                    <td class="text-secondary"><?= e($r->getCatatanAdmin() ?? '-') ?><?php if ($r->getWaktuVerifikasi()): ?><p class="font-caption text-caption normal-case tracking-normal"><?= e(tanggalIndo($r->getWaktuVerifikasi())) ?></p><?php endif; ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php else: ?>
            <p class="font-body-sm text-body-sm text-secondary">Belum ada riwayat konfirmasi.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
