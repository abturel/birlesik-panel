/* Atolye monitoru: 20 sn'de bir JSON ile yeniler (sayfa yenilenmez); yalniz degisen bolum yeniden cizilir. */
(function () {
  'use strict';
  var ekran = document.getElementById('ekran');
  if (!ekran) return;
  var url = location.pathname + ekran.getAttribute('data-yenile');
  var bolum = { ust: 'ozet', pano: 'pano', duyuru: 'duyuru', serit: 'serit' };
  var son = document.getElementById('son'), saat = document.getElementById('saat'), serit = document.getElementById('serit');

  function iki(n) { return (n < 10 ? '0' : '') + n; }
  function hhmm() { var d = new Date(); return iki(d.getHours()) + ':' + iki(d.getMinutes()); }
  function tik() { saat.textContent = hhmm(); }
  tik(); son.textContent = hhmm(); setInterval(tik, 1000);

  /* Sutuna sigmayan kartlari gizle, "+N siparis daha" yaz (kartlar sutun yuksekligini asmasin) */
  function sigdir() {
    Array.prototype.forEach.call(document.querySelectorAll('.sutun'), function (s) {
      var kartlar = Array.prototype.slice.call(s.querySelectorAll('.kart')), toplam = +s.getAttribute('data-toplam') || kartlar.length;
      var d = s.querySelector('.daha'); if (!d) { d = document.createElement('div'); d.className = 'daha'; s.appendChild(d); }
      kartlar.forEach(function (k) { k.hidden = false; }); d.hidden = true;
      var gorunen = kartlar.length;
      if (toplam > gorunen) { d.hidden = false; d.textContent = '+' + (toplam - gorunen) + ' sipariş daha'; }
      while (gorunen > 1 && s.scrollHeight > s.clientHeight + 1) {
        gorunen--; kartlar[gorunen].hidden = true; d.hidden = false; d.textContent = '+' + (toplam - gorunen) + ' sipariş daha';
      }
    });
  }

  function yenile() {
    fetch(url, { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json' } })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (j) {
        if (!j.ok) throw new Error('hata');
        Object.keys(bolum).forEach(function (k) {
          var e = document.getElementById(bolum[k]);
          if (e && e.getAttribute('data-son') !== j[k]) {   // ayni icerikse dokunma (duyuru kaymasi sifirlanmasin)
            e.innerHTML = j[k]; e.setAttribute('data-son', j[k]);
            if (k === 'duyuru') e.hidden = j[k] === '';
          }
        });
        sigdir();
        son.textContent = hhmm(); serit.classList.remove('cevrimdisi');
      })
      .catch(function () { serit.classList.add('cevrimdisi'); });
  }
  setInterval(yenile, 20000);
  sigdir(); if (document.fonts && document.fonts.ready) document.fonts.ready.then(sigdir); window.addEventListener('resize', sigdir);
})();
