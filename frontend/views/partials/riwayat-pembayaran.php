<?php
/**
 * TblRiwayatPembayaran / TblRiwayatPay - riwayat konfirmasi pembayaran (FR-34, FR-39).
 * Variabel: $riwayat (RiwayatPembayaran[]), $pesanan
 */
?>
<div class="overflow-x-auto">
  <table class="tabel min-w-[560px]">
    <thead><tr><th>Waktu Kirim</th><th>Pengirim</th><th>Tanggal Bayar</th><th>Hasil</th><th>Keterangan</th></tr></thead>
    <tbody>
      <?php foreach (array_reverse($riwayat) as $r): ?>
        <tr>
          <td><?= e(tanggalIndo($r->getWaktuKirim())) ?></td>
          <td><?= e($r->getNamaPengirim()) ?></td>
          <td><?= e(tanggalIndo($r->getTanggalBayar(), false)) ?></td>
          <td><?= \App\Core\View::partial('partials/badge', ['status' => $r->getHasil()]) ?></td>
          <td class="text-secondary"><?= $r->getHasil() === 'Ditolak' ? e($r->getCatatanAdmin()) : ($r->getHasil() === 'Lunas' ? 'Diterima admin' : 'Menunggu pemeriksaan admin') ?></td>
        </tr>
      <?php endforeach; ?>
      <tr>
        <td><?= e(tanggalIndo($pesanan->getTanggal())) ?></td>
        <td colspan="2" class="text-secondary">Tagihan dibuat saat checkout</td>
        <td><?= \App\Core\View::partial('partials/badge', ['status' => 'Belum Dibayar']) ?></td>
        <td class="text-secondary">Sistem</td>
      </tr>
    </tbody>
  </table>
</div>
