<?php
/**
 * UI-20 Halaman Manajemen dan Update Status Pesanan (FR-16, FR-17, FR-30, FR-38, FR-43, FR-47).
 * @var array $pesanan baris daftar
 * @var array $perStatus
 * @var int $lewatBatas
 * @var string $status, $q
 * @var \App\Core\Paginator $pg
 * @var ?array $detail
 */
$qs = ['status' => $status, 'q' => $q, 'hal' => $pg->halaman > 1 ? $pg->halaman : null];
?>
<?= \App\Core\View::partial('partials/admin-judul', [
    'eyebrow' => 'Manajemen Pesanan', 'judul' => 'Kelola Pesanan & Alur Status',
    'deskripsi' => 'Lihat seluruh pesanan, periksa rinciannya, dan perbarui status sesuai alur: Menunggu Konfirmasi → Diproses → Dikirim → Selesai.',
]) ?>

<?php if ($lewatBatas): ?>
  <div class="flex items-start gap-3 px-4 py-3 rounded-xl border border-primary bg-surface-muted">
    <span class="material-symbols-outlined">schedule</span>
    <p class="font-body-sm text-body-sm"><strong><?= $lewatBatas ?> pesanan</strong> Transfer Bank/QRIS melewati batas waktu pembayaran <?= (int) config('toko.batas_waktu_bayar_jam', 24) ?> jam dan ditandai <strong>Lewat batas bayar</strong>. Pesanan tersebut dapat dibatalkan; stok akan dikembalikan otomatis.</p>
  </div>
<?php endif; ?>

<section class="p-space-md rounded-xl bg-surface-subtle border border-border-warm flex flex-col xl:flex-row xl:items-center justify-between gap-3">
  <div class="flex gap-2 flex-wrap">
    <a href="<?= e(url('admin/pesanan', ['q' => $q])) ?>" class="chip px-4 py-1.5 font-label-sm text-label-sm <?= $status === '' ? 'bg-primary text-on-primary border-primary' : 'bg-surface-card border-border-warm hover:border-primary' ?>">Semua (<?= array_sum($perStatus) ?>)</a>
    <?php foreach ($perStatus as $s => $n): ?>
      <a href="<?= e(url('admin/pesanan', ['status' => $s, 'q' => $q])) ?>" class="chip px-4 py-1.5 font-label-sm text-label-sm <?= $status === $s ? 'bg-primary text-on-primary border-primary' : 'bg-surface-card border-border-warm hover:border-primary' ?>"><?= e($s) ?> (<?= $n ?>)</a>
    <?php endforeach; ?>
  </div>
  <form method="get" action="<?= e(url('admin/pesanan')) ?>" class="flex gap-2" role="search">
    <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
    <input name="q" type="search" value="<?= e($q) ?>" maxlength="100" placeholder="No. pesanan / nama pelanggan" class="input py-2 w-64" aria-label="Cari pesanan">
    <button class="btn-sekunder btn-kecil">Cari</button>
  </form>
</section>

<!-- TblPesanan -->
<section class="kartu overflow-hidden">
  <div class="overflow-x-auto">
    <table class="tabel min-w-[960px]">
      <thead><tr><th>No. Pesanan</th><th>Tanggal</th><th>Pelanggan</th><th class="text-right">Total</th><th>Status Pesanan</th><th>Pembayaran</th><th class="text-right">Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($pesanan as $p): ?>
          <tr>
            <td class="font-label-md text-label-md text-primary whitespace-nowrap"><?= e(kodePesanan((int) $p['idPesanan'])) ?></td>
            <td class="whitespace-nowrap"><?= e(tanggalIndo($p['tanggal'])) ?></td>
            <td><p class="font-label-sm text-label-sm"><?= e($p['namaPelanggan']) ?></p><p class="font-caption text-caption text-secondary"><?= e(formatKontak($p['kontak'])) ?></p></td>
            <td class="text-right font-label-sm text-label-sm whitespace-nowrap"><?= rupiah($p['totalHarga']) ?><p class="font-caption text-caption text-secondary font-normal"><?= (int) $p['jumlahItem'] ?> unit</p></td>
            <td><?= \App\Core\View::partial('partials/badge', ['status' => $p['status']]) ?></td>
            <td>
              <div class="flex flex-col items-start gap-1">
                <?= \App\Core\View::partial('partials/badge', ['status' => $p['statusPembayaran']]) ?>
                <span class="font-caption text-caption text-secondary normal-case tracking-normal"><?= e($p['metode']) ?></span>
                <?php if ((int) $p['lewatBatas'] === 1): ?><span class="chip bg-error-container text-on-error-container border-error-container"><span class="material-symbols-outlined text-[13px]">schedule</span>Lewat batas bayar</span><?php endif; ?>
              </div>
            </td>
            <td class="text-right"><a href="<?= e(url('admin/pesanan/' . $p['idPesanan'], $qs)) ?>" class="btn-sekunder btn-kecil">Detail Pesanan</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$pesanan): ?><tr><td colspan="7" class="text-center text-secondary py-space-xl">Tidak ada pesanan.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="px-space-md py-3 border-t border-border-warm flex flex-col md:flex-row md:items-center justify-between gap-3 bg-surface-subtle">
    <p class="font-body-sm text-body-sm text-secondary">Menampilkan <strong class="text-primary"><?= $pg->dari() ?>–<?= $pg->sampai() ?></strong> dari <strong class="text-primary"><?= $pg->total ?></strong> pesanan</p>
    <?= \App\Core\View::partial('partials/pagination', ['pg' => $pg, 'path' => 'admin/pesanan', 'query' => ['status' => $status, 'q' => $q]]) ?>
  </div>
</section>

<section class="p-space-lg rounded-xl bg-surface-subtle border border-border-warm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-lg">
  <?php foreach ([
      ['Verifikasi Pembayaran', 'Transfer Bank/QRIS diproses setelah pembayaran Lunas (otomatis saat diverifikasi). COD dapat langsung diproses.'],
      ['Diproses', 'Pesanan disiapkan. Ongkos kirim & jadwal dikonfirmasi ke pelanggan via WhatsApp.'],
      ['Dikirim', 'Barang dalam pengiriman. Pesanan tidak dapat dibatalkan lagi.'],
      ['Selesai', 'Barang diterima pelanggan. Status akhir.'],
  ] as $i => [$j, $t]): ?>
    <div class="flex gap-3"><span class="w-7 h-7 shrink-0 rounded-full bg-surface-card border border-border-warm flex items-center justify-center font-label-sm text-label-sm"><?= $i + 1 ?></span><div><p class="font-label-md text-label-md"><?= $j ?></p><p class="font-body-sm text-[12.5px] text-secondary"><?= $t ?></p></div></div>
  <?php endforeach; ?>
</section>

<?php if ($detail):
  /** @var \App\Entity\Pesanan $ps */ $ps = $detail['pesanan'];
  /** @var ?\App\Entity\Pembayaran $pb */ $pb = $detail['pembayaran'];
  $tutup = url('admin/pesanan', $qs);
?>
<!-- Jendela Detail Pesanan -->
<div class="fixed inset-0 z-[60] bg-ink/40 backdrop-blur-[2px] flex items-start sm:items-center justify-center p-3 sm:p-6 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="judul-detail" data-modal data-tutup-ke="<?= e($tutup) ?>">
  <div class="w-full max-w-3xl bg-surface-card rounded-2xl border border-border-warm shadow-[0_8px_30px_rgba(0,0,0,0.08)] overflow-hidden my-auto">
    <div class="px-space-lg py-space-md bg-surface-subtle border-b border-border-warm flex items-start justify-between gap-3">
      <div class="flex items-start gap-3">
        <span class="w-10 h-10 rounded-xl bg-surface-card border border-border-warm flex items-center justify-center shrink-0"><span class="material-symbols-outlined">receipt_long</span></span>
        <div>
          <h2 id="judul-detail" class="font-headline-sm text-headline-sm text-primary flex flex-wrap items-center gap-2">Detail Pesanan <?= e($ps->getKodePesanan()) ?> <?= \App\Core\View::partial('partials/badge', ['status' => $ps->getStatus()]) ?></h2>
          <p class="font-body-sm text-body-sm text-secondary">Diterima <?= e(tanggalIndo($ps->getTanggal())) ?></p>
        </div>
      </div>
      <a href="<?= e($tutup) ?>" class="p-2 rounded-full hover:bg-surface-muted" aria-label="Tutup"><span class="material-symbols-outlined">close</span></a>
    </div>

    <div class="p-space-lg flex flex-col gap-space-lg">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
        <!-- PnlPemesan -->
        <div class="p-space-md rounded-xl bg-surface-subtle border border-border-warm">
          <p class="eyebrow mb-1">Informasi Pemesan</p>
          <p class="font-label-md text-label-md"><?= e($ps->getNamaPelanggan()) ?></p>
          <p class="font-body-sm text-body-sm text-on-surface-variant"><?= e(formatKontak($ps->getKontak())) ?></p>
          <a href="<?= e(waLink('Halo ' . $ps->getNamaPelanggan() . ', kami dari Toko Abimanyu terkait pesanan ' . $ps->getKodePesanan() . '.', $ps->getKontak())) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-1 mt-2 font-label-sm text-label-sm underline underline-offset-4"><span class="material-symbols-outlined text-[16px]">chat</span>Hubungi pelanggan</a>
        </div>
        <div class="p-space-md rounded-xl bg-surface-subtle border border-border-warm">
          <p class="eyebrow mb-1">Alamat Pengiriman</p>
          <p class="font-body-sm text-body-sm whitespace-pre-line"><?= e($ps->getAlamat()) ?></p>
        </div>
      </div>

      <!-- TblRincianProduk -->
      <div>
        <p class="eyebrow mb-2">Rincian Produk</p>
        <div class="rounded-xl border border-border-warm overflow-hidden">
          <?php foreach ($detail['items'] as $d): ?>
            <div class="px-space-md py-3 flex items-center gap-3 border-b border-border-warm">
              <span class="w-10 h-10 rounded-lg bg-surface-subtle flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-[20px]"><?= e(ikonKategori($d->getNamaKategori())) ?></span></span>
              <div class="flex-1 min-w-0"><p class="font-label-md text-label-md truncate"><?= e($d->getNamaProduk()) ?></p><p class="font-caption text-caption text-secondary normal-case tracking-normal"><?= $d->getJumlah() ?> × <?= rupiah($d->getHargaSatuan()) ?></p></div>
              <span class="font-label-md text-label-md"><?= rupiah($d->getSubtotal()) ?></span>
            </div>
          <?php endforeach; ?>
          <div class="px-space-md py-3 bg-surface-subtle flex items-center justify-between"><span class="font-label-md text-label-md">Total Pesanan</span><span class="font-title-md text-title-md"><?= rupiah($ps->getTotalHarga()) ?></span></div>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
        <div class="p-space-md rounded-xl border border-border-warm flex flex-col gap-2">
          <p class="eyebrow">Pembayaran</p>
          <?php if ($pb): ?>
            <div class="flex items-center justify-between gap-2"><span class="font-body-sm text-body-sm"><?= e($pb->getMetode()) ?></span><?= \App\Core\View::partial('partials/badge', ['status' => $pb->getStatusPembayaran()]) ?></div>
            <?php if ($detail['lewatBatas']): ?><span class="chip bg-error-container text-on-error-container border-error-container w-fit">Lewat batas bayar</span><?php endif; ?>
            <a href="<?= e(url('admin/pembayaran/' . $ps->getIdPesanan())) ?>" class="font-label-sm text-label-sm underline underline-offset-4 w-fit">Lihat verifikasi pembayaran →</a>
          <?php endif; ?>
        </div>
        <!-- TlStatusAdmin -->
        <div class="p-space-md rounded-xl border border-border-warm">
          <p class="eyebrow mb-2">Riwayat Status Pesanan</p>
          <ul class="flex flex-col gap-2">
            <li class="flex gap-2 font-body-sm text-[13px]"><span class="w-2 h-2 mt-1.5 rounded-full bg-primary shrink-0"></span><span><strong>Menunggu Konfirmasi</strong> — pesanan dibuat<br><span class="text-secondary"><?= e(tanggalIndo($ps->getTanggal())) ?> · sistem</span></span></li>
            <?php foreach ($detail['riwayatStatus'] as $r): ?>
              <li class="flex gap-2 font-body-sm text-[13px]"><span class="w-2 h-2 mt-1.5 rounded-full bg-primary shrink-0"></span><span><strong><?= e($r->getStatusLama()) ?> → <?= e($r->getStatusBaru()) ?></strong><br><span class="text-secondary"><?= e(tanggalIndo($r->getWaktu())) ?> · oleh <?= e($r->getOleh()) ?></span></span></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>

      <!-- DdlStatusBaru + BtnSimpanStatus -->
      <?php if ($detail['transisi']): ?>
        <form method="post" action="<?= e(url('admin/pesanan/' . $ps->getIdPesanan() . '/status')) ?>" class="p-space-md rounded-xl bg-surface-subtle border border-border-warm flex flex-col gap-3" data-konfirmasi-pilihan>
          <?= csrf_field() ?>
          <div class="flex items-center justify-between gap-2"><p class="font-label-md text-label-md flex items-center gap-2"><span class="material-symbols-outlined text-[20px]">sync_alt</span>Ubah Status Pesanan</p><span class="font-caption text-caption text-secondary normal-case tracking-normal">Saat ini: <?= e($ps->getStatus()) ?></span></div>
          <div class="flex flex-col sm:flex-row gap-3">
            <label for="status-baru" class="sr-only">Pilih status baru</label>
            <select id="status-baru" name="status" class="input flex-1" required>
              <option value="">Pilih status baru</option>
              <?php foreach ($detail['transisi'] as $t): $terkunci = $t === 'Diproses' && !$detail['bolehDiproses']; ?>
                <option value="<?= e($t) ?>" <?= $terkunci ? 'disabled' : '' ?> <?= $t === 'Dibatalkan' ? 'data-peringatan="Batalkan pesanan ' . e($ps->getKodePesanan()) . '? Stok seluruh item akan dikembalikan dan status tidak dapat diubah lagi."' : '' ?>><?= e($t) ?><?= $terkunci ? ' — pembayaran belum Lunas' : '' ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn-primer">Simpan Perubahan Status</button>
          </div>
          <?php if (in_array('Diproses', $detail['transisi'], true) && !$detail['bolehDiproses']): ?>
            <p class="font-caption text-caption text-secondary normal-case tracking-normal">Status Diproses hanya tersedia bila pembayaran Lunas atau metode COD.</p>
          <?php endif; ?>
        </form>
      <?php else: ?>
        <p class="p-space-md rounded-xl bg-surface-subtle border border-border-warm font-body-sm text-body-sm text-secondary">Status <strong class="text-primary"><?= e($ps->getStatus()) ?></strong> adalah status akhir; tidak ada perubahan lanjutan.</p>
      <?php endif; ?>
    </div>
    <div class="px-space-lg py-space-md border-t border-border-warm flex justify-end">
      <a href="<?= e($tutup) ?>" class="btn-sekunder btn-kecil">Tutup</a>
    </div>
  </div>
</div>
<?php endif; ?>
