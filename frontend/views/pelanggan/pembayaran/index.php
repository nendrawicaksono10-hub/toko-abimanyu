<?php
/**
 * UI-11 Halaman Pembayaran (FR-32, FR-33, FR-34, FR-43).
 * @var \App\Entity\Pesanan $pesanan
 * @var \App\Entity\Pembayaran $pembayaran
 * @var \App\Entity\RiwayatPembayaran[] $riwayat
 * @var array $instruksi
 * @var string $tautanWA
 */
$id = $pesanan->getIdPesanan();
$dibatalkan = $pesanan->getStatus() === 'Dibatalkan';
?>
<div class="wadah">
  <?= \App\Core\View::partial('partials/langkah-checkout', ['langkah' => 2, 'label' => 'Pembayaran']) ?>

  <div class="pb-space-xl border-b border-border-warm mb-space-xl flex flex-col md:flex-row md:items-end justify-between gap-space-md">
    <div>
      <span class="eyebrow">Halaman Pembayaran</span>
      <h1 class="font-display text-headline-lg-mobile md:text-headline-lg text-ink">Pembayaran Pesanan</h1>
    </div>
    <a href="<?= e(url('cek-status/' . $id)) ?>" class="btn-sekunder btn-kecil w-fit"><span class="material-symbols-outlined text-[16px]">receipt_long</span>Cek Status Pesanan</a>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-xl items-start">
    <!-- Ringkasan (LblIdPesanan, LblTotalBayar, LblMetode, BadgeStatusBayar) -->
    <section class="lg:col-span-5 kartu-muted p-space-lg flex flex-col gap-space-md">
      <div class="flex items-center justify-between gap-3">
        <span class="px-3 py-1.5 rounded-lg bg-primary text-on-primary font-label-md text-label-md tracking-wider"><?= e($pesanan->getKodePesanan()) ?></span>
        <?= \App\Core\View::partial('partials/badge', ['status' => $pembayaran->getStatusPembayaran()]) ?>
      </div>
      <dl class="flex flex-col gap-2 font-body-sm text-body-sm">
        <div class="flex justify-between gap-3"><dt class="text-secondary">Tanggal pesan</dt><dd><?= e(tanggalIndo($pesanan->getTanggal())) ?></dd></div>
        <div class="flex justify-between gap-3"><dt class="text-secondary">Metode pembayaran</dt><dd class="font-label-md text-label-md"><?= e($pembayaran->getMetode()) ?></dd></div>
        <div class="flex justify-between gap-3"><dt class="text-secondary">Status pesanan</dt><dd><?= e($pesanan->getStatus()) ?></dd></div>
      </dl>
      <div class="pt-space-md border-t border-border-warm flex items-end justify-between">
        <span class="font-body-sm text-body-sm text-secondary">Total Pembayaran</span>
        <span class="angka text-[24px] leading-tight font-bold text-ink"><?= rupiah($pesanan->getTotalHarga()) ?></span>
      </div>
      <?php if ($pembayaran->getStatusPembayaran() === 'Ditolak' && $pembayaran->getAlasanPenolakan()): ?>
        <div class="rounded-xl px-4 py-3 bg-error-container/60 border border-error-container text-on-error-container">
          <p class="font-label-md text-label-md">Pembayaran ditolak</p>
          <p class="font-body-sm text-body-sm">Alasan: <?= e($pembayaran->getAlasanPenolakan()) ?></p>
        </div>
      <?php elseif ($pembayaran->getStatusPembayaran() === 'Menunggu Verifikasi'): ?>
        <p class="font-body-sm text-body-sm text-secondary">Bukti pembayaran Anda sedang diperiksa admin. Status akan berubah menjadi <strong class="text-ink">Lunas</strong> setelah diverifikasi.</p>
      <?php elseif ($pembayaran->getStatusPembayaran() === 'Lunas'): ?>
        <p class="font-body-sm text-body-sm text-secondary">Pembayaran telah diterima. Terima kasih!</p>
      <?php endif; ?>
      <a href="<?= e($tautanWA) ?>" target="_blank" rel="noopener" class="btn-sekunder w-full"><span class="material-symbols-outlined text-[18px]">chat</span>Kirim via WhatsApp</a>
    </section>

    <!-- LblInstruksi -->
    <section class="lg:col-span-7 kartu p-space-lg md:p-space-xl flex flex-col gap-space-lg">
      <div class="flex items-start justify-between gap-3">
        <div>
          <h2 class="font-headline-sm text-headline-sm text-ink">Instruksi Pembayaran</h2>
          <p class="font-body-sm text-body-sm text-secondary">Pembayaran manual — tanpa payment gateway.</p>
        </div>
        <span class="material-symbols-outlined text-secondary">verified_user</span>
      </div>
      <?php if ($dibatalkan): ?>
        <div class="rounded-xl px-4 py-3 bg-surface-muted border border-border-warm">
          <p class="font-label-md text-label-md">Pesanan dibatalkan</p>
          <p class="font-body-sm text-body-sm text-secondary">Pesanan ini sudah dibatalkan sehingga pembayaran tidak dapat dikonfirmasi. Hubungi admin bila ada pertanyaan.</p>
        </div>
      <?php else: ?>
        <?= \App\Core\View::partial('partials/instruksi-pembayaran', compact('instruksi', 'pesanan', 'pembayaran')) ?>
        <?php if ($instruksi['bolehKonfirmasi']): ?>
          <!-- BtnKonfirmasiBayar -->
          <a href="<?= e(url('pembayaran/' . $id . '/konfirmasi')) ?>" class="btn-primer w-full">Saya Sudah Membayar <span class="material-symbols-outlined text-[18px]">arrow_forward</span></a>
        <?php endif; ?>
      <?php endif; ?>
    </section>
  </div>

  <?php if (!$pembayaran->isCod()): ?>
  <!-- TblRiwayatPembayaran -->
  <section class="mt-space-xl kartu p-space-lg md:p-space-xl flex flex-col gap-space-md">
    <div>
      <h2 class="font-headline-sm text-headline-sm text-ink">Riwayat Pembayaran</h2>
      <p class="font-body-sm text-body-sm text-secondary">Seluruh konfirmasi pembayaran untuk pesanan <?= e($pesanan->getKodePesanan()) ?>.</p>
    </div>
    <?= \App\Core\View::partial('partials/riwayat-pembayaran', ['riwayat' => $riwayat, 'pesanan' => $pesanan]) ?>
  </section>
  <?php endif; ?>
</div>
