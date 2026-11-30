<?php
/**
 * UI-12 Form Konfirmasi Pembayaran (dipakai di halaman konfirmasi & cek status).
 * Variabel: $pesanan, $adaRiwayat (bool), $old, $errors, $asal ('pembayaran'|'cek-status'), $tombolBatal (bool)
 */
$old = $old ?? [];
$errors = $errors ?? [];
$err = fn($k) => isset($errors[$k]) ? '<p class="pesan-galat">' . e($errors[$k]) . '</p>' : '';
$maks = (int) config('toko.maks_ukuran_unggah_mb', 2);
?>
<form method="post" action="<?= e(url('pembayaran/' . $pesanan->getIdPesanan() . '/konfirmasi')) ?>" enctype="multipart/form-data" class="flex flex-col gap-space-md" data-cegah-ganda novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="asal" value="<?= e($asal ?? 'pembayaran') ?>">
  <input type="hidden" name="MAX_FILE_SIZE" value="<?= $maks * 1024 * 1024 ?>">

  <?php if (!empty($adaRiwayat)): ?>
    <!-- MsgPeringatanBayarUlang -->
    <div class="flex items-start gap-2 rounded-xl px-4 py-3 bg-surface-muted border border-primary">
      <span class="material-symbols-outlined text-[20px]">warning</span>
      <p class="font-body-sm text-body-sm">Pastikan pembayaran sebelumnya benar-benar gagal sebelum membayar lagi.</p>
    </div>
  <?php endif; ?>

  <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
    <div>
      <label for="namaPengirim" class="label">Nama Pengirim <span class="text-error">*</span></label>
      <input id="namaPengirim" name="namaPengirim" type="text" maxlength="100" required value="<?= old($old, 'namaPengirim') ?>" class="input<?= isset($errors['namaPengirim']) ? ' input-galat' : '' ?>" placeholder="Nama pemilik rekening/akun">
      <?= $err('namaPengirim') ?>
    </div>
    <div>
      <label for="tanggalBayar" class="label">Tanggal Pembayaran <span class="text-error">*</span></label>
      <input id="tanggalBayar" name="tanggalBayar" type="date" required max="<?= date('Y-m-d') ?>" value="<?= old($old, 'tanggalBayar', date('Y-m-d')) ?>" class="input<?= isset($errors['tanggalBayar']) ? ' input-galat' : '' ?>">
      <?= $err('tanggalBayar') ?>
    </div>
  </div>

  <div>
    <span class="label">Bukti Pembayaran <span class="text-error">*</span></span>
    <label class="flex flex-col items-center justify-center gap-2 p-space-lg rounded-xl border-2 border-dashed <?= isset($errors['bukti']) ? 'border-error' : 'border-border-warm' ?> hover:border-primary bg-surface-subtle cursor-pointer text-center" data-unggah>
      <img data-pratinjau alt="Pratinjau bukti" class="hidden max-h-56 rounded-lg border border-border-warm">
      <span class="material-symbols-outlined text-[28px] text-secondary" data-ikon-unggah>cloud_upload</span>
      <span class="font-label-md text-label-md" data-nama-berkas>Klik untuk memilih berkas bukti</span>
      <span class="font-caption text-caption text-secondary normal-case tracking-normal">Format JPG, PNG, atau WebP · maksimal <?= $maks ?> MB</span>
      <input name="bukti" type="file" accept="image/jpeg,image/png,image/webp" required class="sr-only" data-input-gambar data-maks-mb="<?= $maks ?>">
    </label>
    <?= $err('bukti') ?>
  </div>

  <div class="flex flex-col sm:flex-row gap-3">
    <button type="submit" class="btn-primer flex-1" data-tombol-kirim>Kirim Konfirmasi <span class="material-symbols-outlined text-[18px]">send</span></button>
    <?php if (!empty($tombolBatal)): ?>
      <a href="<?= e(url('pembayaran/' . $pesanan->getIdPesanan())) ?>" class="btn-sekunder">Batal</a>
    <?php endif; ?>
  </div>
</form>
