<?php
/**
 * UI-12 Form Konfirmasi Pembayaran (FR-33).
 * @var \App\Entity\Pesanan $pesanan
 * @var \App\Entity\Pembayaran $pembayaran
 * @var bool $adaRiwayat
 */
?>
<div class="wadah">
  <?= \App\Core\View::partial('partials/langkah-checkout', ['langkah' => 2, 'label' => 'Konfirmasi Pembayaran']) ?>
  <div class="max-w-2xl mx-auto">
    <span class="eyebrow"><?= e($pesanan->getKodePesanan()) ?> · <?= e($pembayaran->getMetode()) ?></span>
    <h1 class="font-display text-headline-lg-mobile md:text-headline-lg text-ink">Konfirmasi Pembayaran</h1>
    <p class="font-body-md text-body-md text-secondary mt-1">Unggah bukti pembayaran sebesar <strong class="text-ink"><?= rupiah($pesanan->getTotalHarga()) ?></strong>. Admin akan memverifikasi bukti Anda.</p>
    <div class="kartu p-space-lg md:p-space-xl mt-space-lg">
      <?= \App\Core\View::partial('partials/form-konfirmasi', [
          'pesanan' => $pesanan, 'adaRiwayat' => $adaRiwayat, 'old' => $old, 'errors' => $errors,
          'asal' => 'pembayaran', 'tombolBatal' => true,
      ]) ?>
    </div>
  </div>
</div>
