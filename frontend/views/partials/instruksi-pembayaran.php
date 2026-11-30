<?php
/**
 * LblInstruksi / ImgQris / BtnSalinRekening / LblBatasBayar (UI-11).
 * Variabel: $instruksi (dari PembayaranController::siapkanInstruksi), $pesanan, $pembayaran
 */
$m = $instruksi['metode'];
$b = $instruksi['bank'];
?>
<div class="flex flex-col gap-space-md">
  <?php if ($m === 'Transfer Bank'): ?>
    <div class="rounded-xl border border-border-warm bg-surface-card p-space-md flex flex-col gap-3">
      <div class="flex items-center gap-3">
        <span class="px-2 py-1 rounded-md bg-primary text-on-primary font-caption text-caption"><?= e($b['bank_nama']) ?></span>
        <span class="font-label-md text-label-md"><?= e($b['bank_lengkap']) ?></span>
      </div>
      <div>
        <span class="eyebrow">Nomor rekening tujuan</span>
        <div class="mt-1 flex items-center justify-between gap-3 rounded-lg bg-surface-muted border border-border-warm px-4 py-3">
          <span class="font-title-lg text-title-lg tracking-[0.12em] text-ink"><?= e($b['nomor_rekening']) ?></span>
          <button type="button" class="btn-sekunder btn-kecil" data-salin="<?= e($b['nomor_rekening']) ?>"><span class="material-symbols-outlined text-[16px]">content_copy</span>Salin</button>
        </div>
      </div>
      <dl class="grid grid-cols-2 gap-3 font-body-sm text-body-sm">
        <div><dt class="text-secondary">Atas nama</dt><dd class="font-label-md text-label-md"><?= e($b['atas_nama']) ?></dd></div>
        <div><dt class="text-secondary">Nominal tepat</dt><dd class="font-label-md text-label-md"><?= rupiah($pesanan->getTotalHarga()) ?></dd></div>
      </dl>
    </div>
    <ol class="list-decimal pl-5 font-body-sm text-[13px] text-secondary space-y-1">
      <li>Transfer sesuai nominal tepat ke rekening di atas.</li>
      <li>Simpan bukti transfer (tangkapan layar atau foto struk).</li>
      <li>Klik <strong class="text-ink">Saya Sudah Membayar</strong> dan unggah bukti tersebut.</li>
    </ol>
  <?php elseif ($m === 'QRIS'): ?>
    <div class="rounded-xl border border-border-warm bg-surface-card p-space-md flex flex-col items-center gap-3 text-center">
      <span class="font-label-md text-label-md">QRIS · <?= e($b['qris_nama']) ?></span>
      <img src="<?= e($instruksi['qris']) ?>" alt="Kode QRIS <?= e($b['qris_nama']) ?>" class="w-56 h-auto rounded-lg border border-border-warm">
      <p class="font-body-sm text-[13px] text-secondary">Pindai kode di atas dengan aplikasi m-banking atau dompet digital, lalu bayar sebesar <strong class="text-ink"><?= rupiah($pesanan->getTotalHarga()) ?></strong>. Simpan bukti pembayaran untuk diunggah.</p>
    </div>
  <?php else: ?>
    <div class="rounded-xl border border-border-warm bg-surface-card p-space-md flex items-start gap-3">
      <span class="material-symbols-outlined text-[24px]">local_shipping</span>
      <div>
        <p class="font-label-md text-label-md text-ink">Bayar di Tempat (COD)</p>
        <p class="font-body-sm text-[13px] text-secondary mt-1">Siapkan pembayaran sebesar <strong class="text-ink"><?= rupiah($pesanan->getTotalHarga()) ?></strong> saat barang diterima. Anda tidak perlu mengunggah bukti pembayaran. Admin akan mengonfirmasi pengiriman melalui WhatsApp.</p>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($instruksi['batasBayar']): ?>
    <div class="flex items-start gap-2 rounded-xl px-4 py-3 border <?= $instruksi['lewatBatas'] ? 'bg-error-container/60 border-error-container text-on-error-container' : 'bg-surface-muted border-border-warm' ?>">
      <span class="material-symbols-outlined text-[20px]">schedule</span>
      <p class="font-body-sm text-body-sm">
        <?php if ($instruksi['lewatBatas']): ?>
          Batas waktu pembayaran telah lewat (<?= e(tanggalIndo($instruksi['batasBayar'])) ?>). Pesanan dapat dibatalkan admin. Hubungi admin via WhatsApp bila Anda sudah membayar.
        <?php else: ?>
          Bayar sebelum <strong><?= e(tanggalIndo($instruksi['batasBayar'])) ?></strong>.
        <?php endif; ?>
      </p>
    </div>
  <?php endif; ?>
</div>
