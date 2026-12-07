<?php
/**
 * UI-4 Form Preferensi Rekomendasi & UI-5 Halaman Hasil Rekomendasi (FR-10, FR-25).
 * @var array $opsi ruangan/gaya/material/ukuran
 * @var int $budgetMaks
 * @var ?\App\Entity\PreferensiRekomendasi $pref
 * @var ?array $hasil daftar ['produk','skor','persen','cocok']
 * @var array $errors, $bobot
 */
$v = fn(string $getter, $default = '') => $pref ? $pref->$getter() : $default;
$bMin = (int) ($pref?->getBudgetMin() ?? 0);
$bMax = (int) ($pref?->getBudgetMax() ?? $budgetMaks);
$langkah = 50000;
$labelCocok = ['ruangan' => 'Ruangan sesuai', 'kebutuhan' => 'Sesuai kebutuhan', 'gaya' => 'Gaya sesuai', 'material' => 'Material sesuai', 'ukuran' => 'Ukuran sesuai'];
$sel = function (string $name, string $label, array $items, string $nilai, bool $wajib = false, string $kosong = 'Semua / bebas') use ($errors) {
    $h = '<div><label for="' . $name . '" class="label">' . e($label) . ($wajib ? ' <span class="text-error">*</span>' : ' <span class="text-secondary font-normal">(opsional)</span>') . '</label>';
    $h .= '<select id="' . $name . '" name="' . $name . '" class="input' . (isset($errors[$name]) ? ' input-galat' : '') . '"' . ($wajib ? ' required' : '') . '>';
    $h .= '<option value="">' . e($wajib ? 'Pilih ' . mb_strtolower($label) : $kosong) . '</option>';
    foreach ($items as $it) {
        $h .= '<option value="' . e($it) . '"' . ($it === $nilai ? ' selected' : '') . '>' . e($it) . '</option>';
    }
    $h .= '</select>' . (isset($errors[$name]) ? '<p class="pesan-galat">' . e($errors[$name]) . '</p>' : '') . '</div>';
    return $h;
};
?>
<div class="wadah pt-space-lg">
  <div class="text-center max-w-3xl mx-auto flex flex-col items-center gap-3">
    <nav class="font-caption text-caption text-secondary" aria-label="Breadcrumb"><a href="<?= e(url('/')) ?>" class="hover:text-ink">Beranda</a> <span class="mx-1">/</span> <span class="text-ink font-semibold">Rekomendasi</span></nav>
    <span class="chip bg-surface-subtle border-border-warm text-ink"><span class="material-symbols-outlined text-[14px]">auto_awesome</span>Sistem Rekomendasi Produk</span>
    <h1 class="font-display text-headline-lg-mobile md:text-headline-lg text-ink">Rekomendasi Perabot Rumah</h1>
    <p class="font-body-md text-body-md text-secondary">Sesuaikan pilihan perabot berdasarkan tipe ruangan, kisaran budget, gaya, material, dan ukuran. Sistem menghitung skor kecocokan setiap produk berdasarkan preferensi Anda.</p>
  </div>

  <!-- UI-4 -->
  <form id="form-rekomendasi" method="get" action="<?= e(url('rekomendasi')) ?>" class="mt-space-xl max-w-5xl mx-auto kartu shadow-lembut p-space-lg md:p-space-xl flex flex-col gap-space-lg" novalidate>
    <input type="hidden" name="cari" value="1">
    <div class="flex items-center justify-between gap-3 pb-space-md border-b border-border-warm">
      <div class="flex items-center gap-3">
        <span class="w-10 h-10 rounded-xl bg-surface-subtle flex items-center justify-center"><span class="material-symbols-outlined text-[20px]">tune</span></span>
        <div><h2 class="font-display text-headline-sm text-ink">Tentukan Preferensi Kebutuhan Hunian</h2><p class="font-body-sm text-[13px] text-secondary">Ruangan dan budget wajib diisi.</p></div>
      </div>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-space-lg">
      <?= $sel('ruangan', 'Jenis Ruangan', $opsi['ruangan'], $v('getRuangan'), true) ?>
      <div>
        <label for="kebutuhan" class="label">Kebutuhan Perabot <span class="text-secondary font-normal">(opsional)</span></label>
        <div class="relative">
          <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[18px] text-secondary">search</span>
          <input id="kebutuhan" name="kebutuhan" type="text" maxlength="100" value="<?= e($v('getKebutuhan')) ?>" placeholder="mis. meja makan, kursi, rak" class="input pl-10">
        </div>
      </div>

      <!-- RangeBudget -->
      <div class="md:col-span-2 rounded-2xl bg-surface-subtle border border-border-warm p-space-md" data-rentang-budget data-maks="<?= $budgetMaks ?>">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
          <span class="label mb-0">Kisaran Budget <span class="text-error">*</span></span>
          <span class="chip bg-surface-card border-border-warm text-ink font-label-sm text-label-sm" data-label-budget><?= rupiah($bMin) ?> – <?= rupiah($bMax) ?></span>
        </div>
        <div class="relative h-8">
          <div class="absolute top-1/2 -translate-y-1/2 inset-x-0 h-1 rounded-full bg-border-warm"></div>
          <div class="absolute top-1/2 -translate-y-1/2 h-1 rounded-full bg-primary" data-track-aktif></div>
          <input type="range" aria-label="Budget minimum" min="0" max="<?= $budgetMaks ?>" step="<?= $langkah ?>" value="<?= min($bMin, $budgetMaks) ?>" class="slider-budget" data-range="min">
          <input type="range" aria-label="Budget maksimum" min="0" max="<?= $budgetMaks ?>" step="<?= $langkah ?>" value="<?= min($bMax, $budgetMaks) ?>" class="slider-budget" data-range="max">
        </div>
        <div class="grid grid-cols-2 gap-space-md mt-2">
          <div>
            <label for="budget_min" class="font-caption text-caption text-secondary">Minimum (Rp)</label>
            <input id="budget_min" name="budget_min" type="number" min="0" step="1000" inputmode="numeric" value="<?= $bMin ?>" class="input<?= isset($errors['budget']) ? ' input-galat' : '' ?>" data-angka="min">
          </div>
          <div>
            <label for="budget_max" class="font-caption text-caption text-secondary">Maksimum (Rp)</label>
            <input id="budget_max" name="budget_max" type="number" min="0" step="1000" inputmode="numeric" value="<?= $bMax ?>" class="input<?= isset($errors['budget']) ? ' input-galat' : '' ?>" data-angka="max">
          </div>
        </div>
        <?= isset($errors['budget']) ? '<p class="pesan-galat">' . e($errors['budget']) . '</p>' : '' ?>
      </div>

      <?= $sel('gaya', 'Gaya / Desain', $opsi['gaya'], $v('getGaya')) ?>
      <?= $sel('material', 'Material', $opsi['material'], $v('getMaterial')) ?>
      <?= $sel('ukuran', 'Ukuran', $opsi['ukuran'], $v('getUkuran')) ?>
      <div class="flex items-end gap-3">
        <a href="<?= e(url('rekomendasi')) ?>" class="btn-sekunder flex-1">Reset</a>
        <!-- BtnCariRekomendasi -->
        <button type="submit" class="btn-primer flex-[2]">Cari Rekomendasi <span class="material-symbols-outlined text-[18px]">arrow_forward</span></button>
      </div>
    </div>
  </form>

  <?php if ($hasil !== null): ?>
  <!-- UI-5 -->
  <section id="hasil" class="mt-space-2xl scroll-mt-28">
    <div class="py-3 border-y border-border-warm flex flex-col md:flex-row md:items-center justify-between gap-3">
      <p class="font-label-sm text-label-sm flex flex-wrap items-center gap-2">
        <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
        Menampilkan <?= count($hasil) ?> rekomendasi teratas untuk kriteria:
        <span class="chip bg-surface-subtle border-border-warm text-on-surface-variant normal-case tracking-normal"><?= e(implode(' • ', $pref->ringkasan())) ?></span>
      </p>
      <!-- BtnUbahPreferensi -->
      <a href="#form-rekomendasi" class="btn-sekunder btn-kecil w-fit"><span class="material-symbols-outlined text-[16px]">edit</span>Ubah Preferensi</a>
    </div>

    <?php if ($hasil): ?>
      <div class="flex items-end justify-between mt-space-xl mb-space-lg">
        <div><h2 class="font-headline-sm text-headline-sm md:text-headline-md text-ink">Hasil Rekomendasi</h2><p class="font-body-sm text-body-sm text-secondary">Diurutkan berdasarkan skor kecocokan tertinggi.</p></div>
      </div>
      <!-- ListRekomendasi -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-lg">
        <?php foreach ($hasil as $i => $h): $p = $h['produk']; ?>
          <article class="bg-surface-card border <?= $i === 0 ? 'border-primary' : 'border-border-warm' ?> rounded-3xl p-3 sm:p-4 flex flex-col hover:shadow-melayang transition-all">
            <a href="<?= e(url('produk/' . $p->getIdProduk())) ?>" class="relative block aspect-[4/3] rounded-xl overflow-hidden bg-surface-subtle">
              <?= \App\Core\View::partial('partials/foto-produk', ['foto' => $p->getFotoUrl(), 'kategori' => $p->getNamaKategori(), 'alt' => $p->getNama()]) ?>
              <span class="absolute top-3 left-3 chip backdrop-blur-md bg-surface-card/90 border-border-warm text-ink"><span class="material-symbols-outlined text-[14px] text-success">verified</span>Skor <?= $h['persen'] ?>%<?= $i === 0 ? ' · Terbaik' : '' ?></span>
            </a>
            <div class="pt-3 flex flex-col gap-2 flex-1">
              <span class="eyebrow text-[11px]"><?= e($p->getRuangan()) ?> · <?= e($p->getNamaKategori()) ?></span>
              <h3 class="font-display text-[18px] leading-snug text-ink"><?= e($p->getNama()) ?></h3>
              <ul class="font-body-sm text-[12.5px] text-secondary space-y-0.5">
                <li>• <?= e($p->getMaterial()) ?> · <?= e($p->getGaya()) ?></li>
                <li>• <?= e($p->getDimensi()) ?> (<?= e($p->getUkuran()) ?>)</li>
              </ul>
              <div class="rounded-lg bg-surface-subtle border border-border-warm px-3 py-2 font-body-sm text-[12px] text-on-surface flex flex-wrap gap-x-2 gap-y-1">
                <?php foreach ($h['cocok'] as $c): ?><span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">check</span><?= e($labelCocok[$c]) ?></span><?php endforeach; ?>
                <span class="text-secondary">· <?= $h['skor'] ?> poin</span>
              </div>
              <p class="angka text-[18px] font-bold text-ink mt-auto pt-2"><?= rupiah($p->getHarga()) ?></p>
              <div class="flex gap-2">
                <a href="<?= e(url('produk/' . $p->getIdProduk())) ?>" class="btn-sekunder btn-kecil flex-1">Lihat Detail</a>
                <form method="post" action="<?= e(url('keranjang/tambah')) ?>" data-tambah-keranjang>
                  <?= csrf_field() ?><input type="hidden" name="idProduk" value="<?= $p->getIdProduk() ?>"><input type="hidden" name="jumlah" value="1"><input type="hidden" name="kembali" value="1">
                  <button type="submit" class="btn-primer btn-kecil" aria-label="Tambah <?= e($p->getNama()) ?> ke keranjang"><span class="material-symbols-outlined text-[16px]">add_shopping_cart</span></button>
                </form>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <!-- LblKosong -->
      <div class="mt-space-xl kartu-muted p-space-2xl text-center flex flex-col items-center gap-3">
        <span class="material-symbols-outlined text-[44px] text-outline">search_off</span>
        <h2 class="font-headline-sm text-headline-sm text-ink">Produk tidak ditemukan</h2>
        <p class="font-body-md text-body-md text-secondary max-w-md">Belum ada produk yang sesuai preferensi Anda. Coba longgarkan kriteria, misalnya perlebar rentang budget atau kosongkan gaya/material.</p>
        <a href="#form-rekomendasi" class="btn-primer mt-2">Ubah Preferensi</a>
      </div>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <!-- Transparansi penilaian (Algoritma #1) -->
  <section class="mt-space-3xl rounded-3xl bg-surface-muted border border-border-warm p-space-lg md:p-space-2xl">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-3 mb-space-lg">
      <div><span class="eyebrow">Transparansi Penilaian</span><h2 class="font-display text-headline-sm md:text-headline-md text-ink mt-1">Bagaimana Skor Kecocokan Dihitung?</h2></div>
      <p class="font-body-sm text-body-sm text-secondary max-w-md">Persentase = skor produk ÷ total bobot kriteria yang Anda isi × 100. Hanya produk dalam rentang budget dan berstok yang dinilai.</p>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-space-md">
      <?php foreach (['ruangan' => ['Ruangan', 'meeting_room'], 'kebutuhan' => ['Kebutuhan perabot', 'search'], 'gaya' => ['Gaya / desain', 'palette'], 'material' => ['Material', 'forest'], 'ukuran' => ['Ukuran', 'straighten']] as $k => [$l, $ik]): ?>
        <div class="kartu p-space-md flex flex-col gap-2">
          <div class="flex items-center justify-between"><span class="angka text-[26px] font-bold text-ink">+<?= $bobot[$k] ?></span><span class="w-9 h-9 rounded-xl bg-surface-subtle flex items-center justify-center"><span class="material-symbols-outlined text-[18px]"><?= $ik ?></span></span></div>
          <p class="font-display text-[17px] text-ink"><?= $l ?></p>
          <div class="h-1 rounded-full bg-surface-muted overflow-hidden"><div class="h-full bg-primary" style="width: <?= (int) round($bobot[$k] / 3 * 100) ?>%"></div></div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="mt-space-3xl rounded-3xl bg-surface-muted border border-border-warm p-space-lg md:p-space-2xl flex flex-col md:flex-row md:items-center justify-between gap-space-lg">
    <div class="max-w-xl">
      <span class="eyebrow">Butuh Bantuan?</span>
      <h2 class="font-headline-sm text-headline-sm md:text-headline-md text-ink mt-1">Belum Menemukan yang Pas?</h2>
      <p class="font-body-sm text-body-sm text-secondary mt-2">Tanyakan langsung kepada admin Toko Abimanyu tentang ukuran, material, atau ketersediaan produk.</p>
    </div>
    <a href="<?= e(waLink('Halo Toko Abimanyu, saya butuh rekomendasi perabot.')) ?>" target="_blank" rel="noopener" class="btn-primer"><span class="material-symbols-outlined text-[18px]">chat</span>Konsultasi via WhatsApp</a>
  </section>
</div>
