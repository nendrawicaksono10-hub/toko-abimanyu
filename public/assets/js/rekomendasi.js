/** rekomendasi.js - RangeBudget: sinkronisasi slider ganda dengan input angka (UI-4). */
(function () {
  'use strict';
  const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-rentang-budget]').forEach((w) => {
      const maks = Number(w.dataset.maks);
      const rMin = w.querySelector('[data-range=min]'), rMax = w.querySelector('[data-range=max]');
      const nMin = w.querySelector('[data-angka=min]'), nMax = w.querySelector('[data-angka=max]');
      const label = w.querySelector('[data-label-budget]'), track = w.querySelector('[data-track-aktif]');
      const gambar = () => {
        const a = Math.min(Number(nMin.value) || 0, maks), b = Math.min(Number(nMax.value) || 0, maks);
        track.style.left = (Math.min(a, b) / maks * 100) + '%';
        track.style.width = (Math.abs(b - a) / maks * 100) + '%';
        label.textContent = rupiah(nMin.value || 0) + ' – ' + rupiah(nMax.value || 0);
      };
      rMin.addEventListener('input', () => { if (Number(rMin.value) > Number(rMax.value)) rMin.value = rMax.value; nMin.value = rMin.value; gambar(); });
      rMax.addEventListener('input', () => { if (Number(rMax.value) < Number(rMin.value)) rMax.value = rMin.value; nMax.value = rMax.value; gambar(); });
      nMin.addEventListener('input', () => { rMin.value = Math.min(Number(nMin.value) || 0, maks); gambar(); });
      nMax.addEventListener('input', () => { rMax.value = Math.min(Number(nMax.value) || 0, maks); gambar(); });
      gambar();
    });
    // Gulir ke hasil setelah pencarian
    const hasil = document.getElementById('hasil');
    if (hasil && new URLSearchParams(location.search).get('cari') === '1') hasil.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
})();
