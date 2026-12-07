<?php
/**
 * UI-14 Halaman Beranda (FR-01).
 * @var \App\Entity\Produk[] $produkUnggulan  maks. 8 produk aktif terlaris (atau terbaru)
 * @var \App\Entity\Kategori[] $kategoriPopuler maks. 6 kategori terlaris
 */
$sorotan = $produkUnggulan[0] ?? null;
?>
<!-- HERO -->
<section class="wadah pt-space-xl lg:pt-space-2xl">
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-xl lg:gap-space-2xl items-center">
    <div class="lg:col-span-6 flex flex-col items-start gap-space-lg">
      <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-sage text-on-sage font-caption text-[11.5px] normal-case tracking-normal">
        <span class="material-symbols-outlined text-[16px]">verified</span>Perabot kayu solid · Karya pengrajin UMKM
      </span>
      <h1 class="font-display text-headline-lg-mobile sm:text-headline-lg lg:text-display text-ink">
        Dirancang untuk Kenyamanan.<br>
        <span class="italic text-primary-hover">Dibuat untuk Kehidupan.</span>
      </h1>
      <p class="font-body-lg text-body-lg text-secondary max-w-xl">Temukan meja, kursi, lemari, dan rak untuk setiap sudut rumah Anda — pesan langsung dari katalog dan bayar dengan cara yang Anda pilih.</p>
      <div class="flex flex-wrap items-center gap-space-md">
        <a href="<?= e(url('katalog')) ?>" class="btn-primer">Belanja Sekarang</a>
        <a href="<?= e(url('rekomendasi')) ?>" class="btn-sekunder"><span class="material-symbols-outlined text-[18px]">auto_awesome</span>Eksplor Rekomendasi</a>
      </div>
    </div>
    <div class="lg:col-span-6">
      <?php if ($sorotan): ?>
      <a href="<?= e(url('produk/' . $sorotan->getIdProduk())) ?>" class="relative block w-full aspect-[4/3] rounded-3xl overflow-hidden bg-surface-muted border border-border-warm group">
        <div class="w-full h-full group-hover:scale-[1.02] transition-transform duration-700">
          <?= \App\Core\View::partial('partials/foto-produk', ['foto' => $sorotan->getFotoUrl(), 'kategori' => $sorotan->getNamaKategori(), 'alt' => $sorotan->getNama(), 'ikonKelas' => 'text-[120px]']) ?>
        </div>
        <span class="absolute top-4 left-4 bg-surface-card/90 backdrop-blur-sm px-3 py-1 rounded-full border border-border-warm font-caption text-caption text-ink">Produk Unggulan</span>
        <div class="absolute bottom-4 left-4 right-4 sm:right-auto sm:w-[300px] bg-surface-card/95 backdrop-blur-md rounded-2xl p-space-md border border-border-warm shadow-melayang">
          <span class="eyebrow text-[10.5px]"><?= e($sorotan->getNamaKategori()) ?> · <?= e($sorotan->getRuangan()) ?></span>
          <p class="font-display text-[19px] text-ink leading-snug mt-0.5"><?= e($sorotan->getNama()) ?></p>
          <div class="flex items-center justify-between mt-2">
            <span class="angka font-bold text-ink"><?= rupiah($sorotan->getHarga()) ?></span>
            <span class="font-label-sm text-label-sm text-primary flex items-center gap-1">Detail <span class="material-symbols-outlined text-[16px]">arrow_forward</span></span>
          </div>
        </div>
      </a>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php if ($kategoriPopuler): ?>
<!-- KATEGORI POPULER (ListKategori) -->
<section class="wadah pt-space-3xl">
  <div class="flex items-end justify-between pb-space-lg gap-4 border-b border-border-warm">
    <div>
      <span class="eyebrow">Kategori Populer</span>
      <h2 class="font-display text-headline-md text-ink mt-1">Kategori Ruang &amp; Furnitur</h2>
    </div>
    <a href="<?= e(url('katalog')) ?>" class="font-label-sm text-label-sm text-secondary hover:text-ink flex items-center gap-1 shrink-0">Semua Kategori <span class="material-symbols-outlined text-[16px]">arrow_forward</span></a>
  </div>
  <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-space-md pt-space-lg">
    <?php foreach ($kategoriPopuler as $k): ?>
      <a href="<?= e(url('katalog', ['kategori' => $k->getIdKategori()])) ?>" class="flex flex-col items-center justify-center gap-space-sm p-space-md rounded-2xl bg-surface-card border border-border-warm hover:border-primary hover:shadow-melayang transition-all group text-center">
        <span class="w-12 h-12 rounded-xl bg-surface-subtle border border-border-warm flex items-center justify-center group-hover:bg-sage transition-colors">
          <span class="material-symbols-outlined text-primary text-[26px]"><?= e(ikonKategori($k->getNamaKategori())) ?></span>
        </span>
        <span class="font-label-sm text-label-sm text-ink leading-tight"><?= e($k->getNamaKategori()) ?></span>
        <span class="font-caption text-[11px] text-secondary normal-case tracking-normal"><?= $k->getJumlahProduk() ?> produk</span>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- PRODUK UNGGULAN (ListUnggulan) -->
<section class="wadah pt-space-3xl">
  <div class="flex flex-col md:flex-row md:items-end justify-between mb-space-lg gap-space-md">
    <div>
      <span class="eyebrow">Pilihan Pelanggan</span>
      <h2 class="font-display text-headline-md text-ink mt-1">Produk Unggulan</h2>
      <p class="font-body-sm text-body-sm text-secondary mt-1">Produk yang paling banyak dipesan pelanggan Toko Abimanyu.</p>
    </div>
    <a href="<?= e(url('katalog')) ?>" class="font-label-sm text-label-sm text-ink border-b border-primary pb-0.5 flex items-center gap-1 w-fit">Lihat Semua Katalog <span class="material-symbols-outlined text-[16px]">arrow_forward</span></a>
  </div>
  <?php if ($produkUnggulan): ?>
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-gutter-desktop">
      <?php foreach ($produkUnggulan as $p): ?>
        <?= \App\Core\View::partial('partials/kartu-produk', ['p' => $p]) ?>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="kartu p-space-xl text-center text-secondary">Belum ada produk yang ditampilkan.</p>
  <?php endif; ?>
</section>

<!-- BANNER REKOMENDASI -->
<section class="wadah pt-space-3xl">
  <div class="rounded-3xl bg-forest text-on-primary overflow-hidden grid grid-cols-1 lg:grid-cols-12">
    <div class="lg:col-span-7 p-space-lg md:p-space-2xl flex flex-col gap-space-md items-start">
      <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-on-primary/10 font-caption text-[11.5px] normal-case tracking-normal"><span class="material-symbols-outlined text-[15px]">auto_awesome</span>Sistem Rekomendasi Produk</span>
      <h2 class="font-display text-headline-md md:text-headline-lg">Temukan Perabot Sesuai Ruangan &amp; Budget Anda.</h2>
      <p class="font-body-md text-body-md text-on-forest-muted max-w-xl">Pilih ruangan dan kisaran budget, lalu tambahkan gaya, material, atau ukuran yang Anda inginkan. Sistem mencocokkan preferensi Anda dengan atribut setiap produk dan mengurutkannya berdasarkan skor kecocokan.</p>
      <ul class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2 font-body-sm text-body-sm">
        <li class="flex items-center gap-2"><span class="material-symbols-outlined text-[18px]">check_circle</span>Kecocokan ruangan &amp; kebutuhan</li>
        <li class="flex items-center gap-2"><span class="material-symbols-outlined text-[18px]">check_circle</span>Penyaring rentang budget</li>
        <li class="flex items-center gap-2"><span class="material-symbols-outlined text-[18px]">check_circle</span>Gaya, material &amp; ukuran</li>
        <li class="flex items-center gap-2"><span class="material-symbols-outlined text-[18px]">check_circle</span>Hanya produk yang stoknya tersedia</li>
      </ul>
      <a href="<?= e(url('rekomendasi')) ?>" class="btn mt-2 px-7 py-3 bg-surface-card text-ink hover:bg-surface-subtle">Mulai Rekomendasi <span class="material-symbols-outlined text-[18px]">arrow_forward</span></a>
    </div>
    <div class="lg:col-span-5 bg-primary p-space-lg md:p-space-xl flex flex-col justify-center gap-2">
      <span class="eyebrow text-on-forest-muted">Bobot Kecocokan</span>
      <?php foreach (['Ruangan' => 3, 'Kebutuhan perabot' => 3, 'Gaya / desain' => 2, 'Material' => 2, 'Ukuran' => 1] as $l => $b): ?>
        <div class="flex items-center justify-between py-2.5 border-b border-on-primary/10 last:border-0">
          <span class="font-body-sm text-body-sm"><?= $l ?></span>
          <span class="font-label-md text-label-md">+<?= $b ?> poin</span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- KEUNGGULAN LAYANAN -->
<section class="wadah pt-space-3xl">
  <div class="kartu p-space-lg grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-lg">
    <?php foreach ([
        ['payments', 'Transfer, QRIS, atau COD', 'Pilih metode pembayaran saat checkout, lalu unggah bukti bayar dengan mudah.'],
        ['package_2', 'Lacak Pesanan Mandiri', 'Cek status pesanan dan pembayaran dengan nomor pesanan & nomor WhatsApp.'],
        ['tune', 'Rekomendasi Sesuai Budget', 'Dapatkan daftar produk yang paling cocok dengan kebutuhan ruangan Anda.'],
        ['chat', 'Hubungi via WhatsApp', 'Tanyakan produk, ongkos kirim, atau pesanan langsung kepada admin.'],
    ] as [$ikon, $judul, $teks]): ?>
      <div class="flex items-start gap-3">
        <span class="w-10 h-10 shrink-0 rounded-full bg-sage text-on-sage flex items-center justify-center"><span class="material-symbols-outlined text-[20px]"><?= $ikon ?></span></span>
        <div>
          <p class="font-display text-[17px] text-ink"><?= $judul ?></p>
          <p class="font-body-sm text-[13px] text-secondary mt-0.5"><?= $teks ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>
