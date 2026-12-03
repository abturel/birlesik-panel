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

  /* Liste sayfalama: ekrana sigan kadar satir bir sayfa; 12 sn'de bir sonraki sayfa */
  var liste = document.getElementById('pano'), sayfaEl = document.getElementById('sayfa'), sayfalar = [], aktif = 0, donus = null;
  function goster() {
    sayfalar.forEach(function (s, i) { s.forEach(function (e) { e.hidden = i !== aktif; }); });
    if (sayfalar.length > 1) { sayfaEl.hidden = false; sayfaEl.textContent = (aktif + 1) + '/' + sayfalar.length; } else sayfaEl.hidden = true;
  }
  function sayfala() {
    var satirlar = Array.prototype.slice.call(liste.querySelectorAll('.sat'));
    satirlar.forEach(function (e) { e.hidden = false; });
    sayfalar = []; var cur = [], h = 0, max = liste.clientHeight, bosluk = 10;
    satirlar.forEach(function (e) {
      var eh = e.offsetHeight + bosluk;
      if (cur.length && h + eh - bosluk > max) { sayfalar.push(cur); cur = []; h = 0; }
      cur.push(e); h += eh;
    });
    if (cur.length) sayfalar.push(cur);
    if (aktif >= sayfalar.length) aktif = 0;
    goster();
  }
  function donSonraki() { if (sayfalar.length > 1) { aktif = (aktif + 1) % sayfalar.length; goster(); } }
  setInterval(donSonraki, 12000);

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
        sayfala();
        son.textContent = hhmm(); serit.classList.remove('cevrimdisi');
      })
      .catch(function () { serit.classList.add('cevrimdisi'); });
  }
  setInterval(yenile, 20000);
  sayfala(); if (document.fonts && document.fonts.ready) document.fonts.ready.then(sayfala); window.addEventListener('resize', sayfala);
})();
