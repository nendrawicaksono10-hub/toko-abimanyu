/** galeri.js - GalFoto: klik foto kecil untuk menampilkannya besar (FR-45). */
(function () {
  'use strict';
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-galeri]').forEach((g) => {
      const utama = g.querySelector('[data-galeri-utama]');
      const thumbs = g.querySelectorAll('[data-galeri-thumb]');
      thumbs.forEach((t) => t.addEventListener('click', () => {
        if (utama) utama.src = t.dataset.galeriThumb;
        thumbs.forEach((x) => { x.classList.remove('border-primary', 'border-2'); x.classList.add('border-border-warm'); });
        t.classList.add('border-primary', 'border-2');
        t.classList.remove('border-border-warm');
      }));
    });
  });
})();
