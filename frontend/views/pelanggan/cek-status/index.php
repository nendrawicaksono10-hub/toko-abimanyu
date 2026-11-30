<?php
/**
 * UI-17 Halaman Cek Status Pesanan (FR-08, FR-09, FR-34, FR-47).
 * @var array $old, $errors
 * @var ?array $hasil {pesanan, items, pembayaran, riwayatStatus, riwayatBayar, instruksi, tautanWA}
 */
$err = fn($k) => isset($errors[$k]) ? '<p class="pesan-galat">' . e($errors[$k]) . '</p>' : '';
?>
<div class="wadah pt-space-lg">
  <nav class="font-caption text-caption text-secondary mb-space-md" aria-label="Breadcrumb">
    <a href="<?= e(url('/')) ?>" class="hover:text-ink">Beranda</a> <span class="mx-1">/</span>
    <span class="text-ink font-semibold">Cek Status Pesanan</span>
  </nav>
  <h1 class="font-display text-headline-lg-mobile md:text-headline-lg text-ink">Status Pesanan &amp; Konfirmasi Pembayaran</h1>
  <p class="font-body-md text-body-md text-secondary mt-2 max-w-2xl">Masukkan nomor pesanan dan nomor WhatsApp yang dipakai saat memesan untuk melihat status pesanan, instruksi pembayaran, dan mengunggah bukti bayar.</p>

  <!-- Form lacak -->
  <form method="post" action="<?= e(url('cek-status')) ?>" class="mt-space-lg kartu p-space-lg flex flex-col gap-space-md" novalidate>
    <?= csrf_field() ?>
    <div class="grid grid-cols-1 md:grid-cols-12 gap-space-md items-start">
      <div class="md:col-span-5">
        <label for="kode" class="label">Nomor Pesanan (Order ID) <span class="text-error">*</span></label>
        <div class="relative">
          <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[18px] text-secondary">receipt_long</span>
          <input id="kode" name="kode" type="text" maxlength="20" required value="<?= old($old, 'kode') ?>" placeholder="ORD-000123" class="input pl-10 uppercase<?= isset($errors['kode']) ? ' input-galat' : '' ?>">
        </div>
        <?= $err('kode') ?>
      </div>
      <div class="md:col-span-4">
        <label for="kontak-cek" class="label">Nomor WhatsApp Pemesan <span class="text-error">*</span></label>
        <div class="flex">
          <span class="inline-flex items-center px-3 rounded-l-lg border border-r-0 border-border-warm bg-surface-subtle font-label-sm text-label-sm text-secondary">+62</span>
          <input id="kontak-cek" name="kontak" type="tel" inputmode="tel" maxlength="20" required value="<?= old($old, 'kontak') ?>" placeholder="0812 3456 7890" class="input rounded-l-none<?= isset($errors['kontak']) ? ' input-galat' : '' ?>">
        </div>
        <?= $err('kontak') ?>
      </div>
      <div class="md:col-span-3 md:pt-[26px]">
        <button type="submit" class="btn-primer w-full">Lacak Pesanan <span class="material-symbols-outlined text-[18px]">arrow_forward</span></button>
      </div>
    </div>
    <p class="font-caption text-caption text-secondary normal-case tracking-normal flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px]">info</span>Nomor pesanan tercantum pada halaman konfirmasi setelah checkout (format ORD-000123, boleh diisi angkanya saja).</p>
  </form>

  <?php if ($hasil):
    /** @var \App\Entity\Pesanan $ps */
    $ps = $hasil['pesanan'];
    /** @var \App\Entity\Pembayaran $pb */
    $pb = $hasil['pembayaran'];
    $alur = ['Menunggu Konfirmasi', 'Diproses', 'Dikirim', 'Selesai'];
    $posisi = array_search($ps->getStatus(), $alur, true);
    $waktu = ['Menunggu Konfirmasi' => $ps->getTanggal()];
    foreach ($hasil['riwayatStatus'] as $r) {
        $waktu[$r->getStatusBaru()] = $r->getWaktu();
    }
    $tampilBayar = $hasil['instruksi']['bolehKonfirmasi'];
  ?>
  <!-- LblRingkasan -->
  <section class="mt-space-xl kartu overflow-hidden">
    <div class="p-space-lg bg-surface-subtle border-b border-border-warm flex flex-col md:flex-row md:items-center justify-between gap-space-md">
      <div class="flex flex-col gap-2">
        <div class="flex flex-wrap items-center gap-3">
          <span class="px-3 py-1 rounded-md bg-primary text-on-primary font-label-md text-label-md tracking-wider"><?= e($ps->getKodePesanan()) ?></span>
          <span class="font-caption text-caption text-secondary normal-case tracking-normal">Dipesan pada <?= e(tanggalIndo($ps->getTanggal())) ?></span>
        </div>
        <p class="font-body-sm text-body-sm text-on-surface flex flex-wrap items-center gap-x-2">
          <span class="material-symbols-outlined text-[16px]">person</span><?= e($ps->getNamaPelanggan()) ?>
          <span class="text-outline">•</span><?= e(formatKontak($ps->getKontak())) ?>
          <span class="text-outline">•</span><?= count($hasil['items']) ?> produk
        </p>
      </div>
      <div class="flex flex-col md:items-end gap-2">
        <span class="eyebrow">Total Tagihan</span>
        <span class="angka text-[24px] leading-tight font-bold text-ink"><?= rupiah($ps->getTotalHarga()) ?></span>
      </div>
    </div>
    <div class="p-space-lg grid grid-cols-1 sm:grid-cols-2 gap-space-md border-b border-border-warm">
      <div class="flex items-center justify-between sm:justify-start gap-3"><span class="font-body-sm text-body-sm text-secondary">Status pesanan</span><?= \App\Core\View::partial('partials/badge', ['status' => $ps->getStatus()]) ?></div>
      <div class="flex items-center justify-between sm:justify-start gap-3"><span class="font-body-sm text-body-sm text-secondary">Status pembayaran (<?= e($pb->getMetode()) ?>)</span><?= \App\Core\View::partial('partials/badge', ['status' => $pb->getStatusPembayaran()]) ?></div>
      <?php if ($pb->getStatusPembayaran() === 'Ditolak' && $pb->getAlasanPenolakan()): ?>
        <p class="sm:col-span-2 font-body-sm text-body-sm text-on-error-container bg-error-container/60 border border-error-container rounded-lg px-3 py-2">Alasan penolakan: <?= e($pb->getAlasanPenolakan()) ?></p>
      <?php endif; ?>
    </div>

    <!-- TlStatus: progres -->
    <div class="p-space-lg">
      <?php if ($ps->getStatus() === 'Dibatalkan'): ?>
        <div class="rounded-xl px-4 py-3 bg-surface-muted border border-border-warm flex items-center gap-3 mb-space-lg">
          <span class="material-symbols-outlined">cancel</span>
          <p class="font-body-sm text-body-sm">Pesanan ini <strong>dibatalkan</strong><?= isset($waktu['Dibatalkan']) ? ' pada ' . e(tanggalIndo($waktu['Dibatalkan'])) : '' ?>.</p>
        </div>
      <?php else: ?>
        <ol class="grid grid-cols-4 gap-2 mb-space-lg">
          <?php foreach ($alur as $i => $s): $selesai = $posisi !== false && $i <= $posisi; ?>
            <li class="flex flex-col items-center text-center gap-2 relative">
              <?php if ($i > 0): ?><span class="absolute top-4 right-1/2 w-full h-px <?= $selesai ? 'bg-primary' : 'bg-border-warm' ?> -z-0" aria-hidden="true"></span><?php endif; ?>
              <span class="relative z-10 w-8 h-8 rounded-full flex items-center justify-center <?= $selesai ? 'bg-primary text-on-primary' : 'bg-surface-card border border-border-warm text-secondary' ?>">
                <?php if ($selesai): ?><span class="material-symbols-outlined text-[18px]">check</span><?php else: ?><span class="font-caption text-caption"><?= $i + 1 ?></span><?php endif; ?>
              </span>
              <span class="font-label-sm text-[12px] sm:text-label-sm <?= $selesai ? 'text-ink' : 'text-secondary' ?>"><?= e($s) ?></span>
              <span class="font-caption text-[10.5px] text-secondary normal-case tracking-normal hidden sm:block"><?= isset($waktu[$s]) ? e(tanggalIndo($waktu[$s])) : '' ?></span>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
      <h2 class="eyebrow text-ink mb-2">Linimasa Status Pesanan</h2>
      <ul class="flex flex-col">
        <li class="flex gap-3 pb-3 border-l border-border-warm pl-4 relative">
          <span class="absolute -left-1.5 top-1 w-3 h-3 rounded-full bg-primary"></span>
          <div><p class="font-label-sm text-label-sm">Menunggu Konfirmasi — pesanan dibuat</p><p class="font-caption text-caption text-secondary normal-case tracking-normal"><?= e(tanggalIndo($ps->getTanggal())) ?></p></div>
        </li>
        <?php foreach ($hasil['riwayatStatus'] as $r): ?>
          <li class="flex gap-3 pb-3 border-l border-border-warm pl-4 relative">
            <span class="absolute -left-1.5 top-1 w-3 h-3 rounded-full bg-primary"></span>
            <div><p class="font-label-sm text-label-sm"><?= e($r->getStatusLama()) ?> → <?= e($r->getStatusBaru()) ?></p><p class="font-caption text-caption text-secondary normal-case tracking-normal"><?= e(tanggalIndo($r->getWaktu())) ?></p></div>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>

    <!-- Rincian item -->
    <div class="px-space-lg pb-space-lg">
      <h2 class="eyebrow text-ink mb-2">Rincian Produk</h2>
      <ul class="divide-y divide-border-warm border border-border-warm rounded-xl">
        <?php foreach ($hasil['items'] as $d): ?>
          <li class="px-4 py-3 flex items-center justify-between gap-3 font-body-sm text-body-sm">
            <span><?= e($d->getNamaProduk()) ?> <span class="text-secondary">× <?= $d->getJumlah() ?></span></span>
            <span class="font-label-sm text-label-sm"><?= rupiah($d->getSubtotal()) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>

  <?php if ($tampilBayar): ?>
  <!-- PnlPembayaran -->
  <section class="mt-space-xl grid grid-cols-1 lg:grid-cols-12 gap-space-xl items-start">
    <div class="lg:col-span-5 kartu-muted p-space-lg flex flex-col gap-space-md">
      <div class="flex items-start justify-between">
        <div><h2 class="font-headline-sm text-headline-sm text-ink">Instruksi Pembayaran</h2><p class="font-body-sm text-body-sm text-secondary"><?= e($pb->getMetode()) ?></p></div>
        <span class="material-symbols-outlined text-secondary">verified_user</span>
      </div>
      <?= \App\Core\View::partial('partials/instruksi-pembayaran', ['instruksi' => $hasil['instruksi'], 'pesanan' => $ps, 'pembayaran' => $pb]) ?>
      <a href="<?= e(url('pembayaran/' . $ps->getIdPesanan())) ?>" class="btn-sekunder w-full">Buka Halaman Pembayaran</a>
    </div>
    <div class="lg:col-span-7 kartu p-space-lg md:p-space-xl flex flex-col gap-space-md">
      <div><h2 class="font-headline-sm text-headline-sm text-ink">Unggah Bukti Pembayaran</h2><p class="font-body-sm text-body-sm text-secondary">Bukti akan diperiksa admin. Status berubah menjadi Menunggu Verifikasi setelah terkirim.</p></div>
      <?= \App\Core\View::partial('partials/form-konfirmasi', ['pesanan' => $ps, 'adaRiwayat' => count($hasil['riwayatBayar']) > 0, 'asal' => 'cek-status']) ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- TblRiwayatPay + BtnWhatsApp -->
  <section class="mt-space-xl kartu p-space-lg md:p-space-xl flex flex-col gap-space-md">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-3">
      <div><h2 class="font-headline-sm text-headline-sm text-ink">Riwayat Aktivitas &amp; Log Pembayaran</h2><p class="font-body-sm text-body-sm text-secondary">Catatan konfirmasi pembayaran untuk pesanan <?= e($ps->getKodePesanan()) ?>.</p></div>
    </div>
    <?= \App\Core\View::partial('partials/riwayat-pembayaran', ['riwayat' => $hasil['riwayatBayar'], 'pesanan' => $ps]) ?>
    <div class="mt-space-sm rounded-xl bg-surface-subtle border border-border-warm p-space-md flex flex-col md:flex-row md:items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <span class="w-9 h-9 rounded-full bg-primary text-on-primary flex items-center justify-center"><span class="material-symbols-outlined text-[18px]">support_agent</span></span>
        <div><p class="font-label-md text-label-md">Ada pertanyaan tentang pesanan ini?</p><p class="font-body-sm text-[13px] text-secondary">Hubungi admin melalui WhatsApp — pesan otomatis berisi nomor dan ringkasan pesanan.</p></div>
      </div>
      <a href="<?= e($hasil['tautanWA']) ?>" target="_blank" rel="noopener" class="btn-primer btn-kecil"><span class="material-symbols-outlined text-[16px]">chat</span>Konfirmasi Cepat via WhatsApp</a>
    </div>
  </section>
  <?php endif; ?>
</div>
