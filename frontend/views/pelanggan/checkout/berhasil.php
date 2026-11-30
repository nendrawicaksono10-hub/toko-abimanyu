<?php
/**
 * UI-3 Notifikasi/Popup Konfirmasi Pesanan (MsgSukses, BtnLanjutBayar, BtnTutup).
 * @var \App\Entity\Pesanan $pesanan
 * @var \App\Entity\DetailPesanan[] $items
 * @var \App\Entity\Pembayaran $pembayaran
 * @var string $tautanWA
 */
$cod = $pembayaran?->isCod();
?>
<div class="wadah">
  <?= \App\Core\View::partial('partials/langkah-checkout', ['langkah' => 2, 'label' => 'Pesanan Berhasil']) ?>
</div>
<div class="fixed inset-0 z-[55] bg-ink/40 backdrop-blur-[2px] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judul-berhasil">
  <div class="w-full max-w-lg bg-surface-card rounded-3xl border border-border-warm shadow-[0_8px_30px_rgba(0,0,0,0.08)] overflow-hidden max-h-[92vh] flex flex-col">
    <div class="p-space-lg md:p-space-xl flex flex-col items-center text-center gap-3 border-b border-border-warm bg-surface-subtle">
      <span class="w-14 h-14 rounded-full bg-primary text-on-primary flex items-center justify-center"><span class="material-symbols-outlined text-[30px]">check</span></span>
      <h1 id="judul-berhasil" class="font-headline-sm text-headline-sm md:text-headline-md text-ink">Pesanan Berhasil</h1>
      <p class="font-body-sm text-body-sm text-secondary">Simpan nomor pesanan berikut untuk mengecek status pesanan.</p>
      <div class="flex items-center gap-2 mt-1">
        <span class="px-4 py-2 rounded-full bg-primary text-on-primary font-label-md text-label-md tracking-wider" data-salin-teks><?= e($pesanan->getKodePesanan()) ?></span>
        <button type="button" class="btn-sekunder btn-kecil" data-salin="<?= e($pesanan->getKodePesanan()) ?>"><span class="material-symbols-outlined text-[16px]">content_copy</span>Salin</button>
      </div>
    </div>
    <div class="p-space-lg md:p-space-xl flex flex-col gap-3 overflow-y-auto">
      <dl class="grid grid-cols-2 gap-y-2 font-body-sm text-body-sm">
        <dt class="text-secondary">Nama pemesan</dt><dd class="text-right text-ink"><?= e($pesanan->getNamaPelanggan()) ?></dd>
        <dt class="text-secondary">Metode pembayaran</dt><dd class="text-right text-ink"><?= e($pembayaran?->getMetode()) ?></dd>
        <dt class="text-secondary">Status pesanan</dt><dd class="text-right"><?= \App\Core\View::partial('partials/badge', ['status' => $pesanan->getStatus()]) ?></dd>
        <dt class="text-secondary">Total</dt><dd class="text-right font-label-md text-label-md text-ink"><?= rupiah($pesanan->getTotalHarga()) ?></dd>
      </dl>
      <p class="font-caption text-caption text-secondary normal-case tracking-normal">
        <?= $cod ? 'Pembayaran dilakukan saat barang diterima. Admin akan menghubungi Anda melalui WhatsApp untuk konfirmasi pengiriman.'
                 : 'Selesaikan pembayaran dalam ' . (int) config('toko.batas_waktu_bayar_jam', 24) . ' jam, lalu unggah bukti pembayaran pada halaman pembayaran.' ?>
      </p>
      <div class="flex flex-col gap-2 pt-2">
        <a href="<?= e(url('pembayaran/' . $pesanan->getIdPesanan())) ?>" class="btn-primer w-full">Lanjut ke Pembayaran <span class="material-symbols-outlined text-[18px]">arrow_forward</span></a>
        <a href="<?= e($tautanWA) ?>" target="_blank" rel="noopener" class="btn-sekunder w-full"><span class="material-symbols-outlined text-[18px]">chat</span>Konfirmasi via WhatsApp</a>
        <a href="<?= e(url('cek-status/' . $pesanan->getIdPesanan())) ?>" class="btn w-full py-2.5 text-secondary hover:text-ink">OK, Tutup</a>
      </div>
    </div>
  </div>
</div>
<div class="h-[60vh]"></div>
