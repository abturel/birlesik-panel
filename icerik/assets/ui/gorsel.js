/* Ürün küçük resmi yüklenemezse (CDN/ağ) kırık ikon yerine baş harf. Dinamik eklenen (yoklama) görseller için yakalama aşamasında dinler. */
(function () {
  function yedek(img) {
    var k = img.parentNode; if (!k || !k.classList || !k.classList.contains('ug')) return;
    var h = document.createElement('span'); h.setAttribute('aria-hidden', 'true'); h.textContent = (img.alt || '?').charAt(0).toLocaleUpperCase('tr');
    k.classList.add('ug--yok'); k.removeAttribute('data-buyuk'); k.replaceChild(h, img);
  }
  document.addEventListener('error', function (e) { if (e.target && e.target.tagName === 'IMG') yedek(e.target); }, true);
  function tara() { document.querySelectorAll('.ug img').forEach(function (i) { if (i.complete && i.naturalWidth === 0) yedek(i); }); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', tara); else tara();
})();
