/* Ortak liste sayfasi yardimcilari (liste.css ile). Kalici veri tarayicida tutulmaz; her sey mevcut API'lerden.
   window.KyListe: api, esc, tarih, para, bildir, panel (ac/kapat), filtre (arama + sekme + secim), onayla. */
(function () {
  'use strict';
  var L = {};
  L.esc = function (v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  /* JSON API. Eski atolye API'leri hata icin {hata:"..."} doner; yeni API'ler {ok:false,error}. Ikisi de Error olarak firlatilir. */
  L.api = function (method, url, veri, basliklar) {
    var o = { method: method || 'GET', credentials: 'same-origin', cache: 'no-store', headers: Object.assign({ Accept: 'application/json' }, basliklar || {}) };
    if (veri instanceof FormData) o.body = veri;
    else if (veri !== undefined && veri !== null) { o.headers['Content-Type'] = 'application/json'; o.body = JSON.stringify(veri); }
    return fetch(url, o).then(function (r) {
      return r.text().then(function (t) {
        var j = null; try { j = t ? JSON.parse(t) : null; } catch (e) { throw new Error(r.ok ? 'Sunucu yanıtı okunamadı.' : 'İşlem yapılamadı (' + r.status + ').'); }
        if (j && typeof j === 'object' && !Array.isArray(j) && (j.hata || j.ok === false)) throw new Error(j.hata || j.error || 'İşlem yapılamadı.');
        if (!r.ok) throw new Error('İşlem yapılamadı (' + r.status + ').');
        return j;
      });
    });
  };
  var AY = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];
  /* '2026-12-16' ya da '2026-12-16 14:05:00' -> '16 Ara 2026' (+ saat) */
  L.tarih = function (s, saatli) {
    if (!s) return '';
    var m = String(s).match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/); if (!m) return String(s);
    return (+m[3]) + ' ' + AY[+m[2] - 1] + ' ' + m[1] + (saatli && m[4] ? ' ' + m[4] + ':' + m[5] : '');
  };
  L.gunFark = function (s) { // bugune gore gun (negatif = gecmis)
    var m = String(s || '').match(/^(\d{4})-(\d{2})-(\d{2})/); if (!m) return null;
    var b = new Date(); b.setHours(0, 0, 0, 0);
    return Math.round((new Date(+m[1], +m[2] - 1, +m[3]) - b) / 86400000);
  };
  L.para = function (n) { var v = Number(n) || 0; return v.toLocaleString('tr-TR', { minimumFractionDigits: v % 1 ? 2 : 0, maximumFractionDigits: 2 }) + ' ₺'; };

  var bz;
  L.bildir = function (msg, hata) {
    var b = document.querySelector('.ls-bildirim');
    if (!b) { b = document.createElement('div'); b.className = 'ls-bildirim'; b.setAttribute('role', 'status'); b.setAttribute('aria-live', 'polite'); document.body.appendChild(b); }
    b.textContent = msg; b.className = 'ls-bildirim' + (hata ? ' ls-bildirim--hata' : ''); b.hidden = false;
    clearTimeout(bz); bz = setTimeout(function () { b.hidden = true; }, hata ? 6000 : 3000);
  };
  L.onayla = function (msg) { return window.confirm(msg); };

  /* Sag panel: tek <dialog class="lp">; icerik HTML. Kapat dugmesi [data-lp-kapat]. */
  var dlg;
  L.panel = {
    ac: function (html, sonra) {
      if (!dlg) {
        dlg = document.createElement('dialog'); dlg.className = 'lp'; dlg.setAttribute('aria-labelledby', 'lp-baslik');
        dlg.innerHTML = '<div class="lp-ic"></div>'; document.body.appendChild(dlg);
        dlg.addEventListener('click', function (e) { if (e.target === dlg || e.target.closest('[data-lp-kapat]')) dlg.close(); });
      }
      dlg.firstChild.innerHTML = html; if (!dlg.open) dlg.showModal();
      var h = dlg.querySelector('h2'); if (h) h.id = 'lp-baslik';
      if (sonra) sonra(dlg.firstChild);
      return dlg.firstChild;
    },
    kapat: function () { if (dlg && dlg.open) dlg.close(); },
    ust: function (baslik, alt) {
      return '<div class="lp-ust"><div><h2>' + L.esc(baslik) + '</h2>' + (alt ? '<p>' + alt + '</p>' : '') + '</div><button type="button" class="dg dg--sade dg--ikon lp-kapat" data-lp-kapat aria-label="Kapat">×</button></div>';
    }
  };

  /* Filtre: satirlar [data-ara] (kucuk harf metin) ve istege bagli [data-sekme] / data-* ile suzulur.
     opt: {liste, ara(input), sekmeler(kok), secimler:[{el, alan}], bos(el), sayac(fn)} */
  L.filtre = function (opt) {
    var sekme = opt.ilkSekme || '';
    function norm(s) { return String(s || '').toLocaleLowerCase('tr').normalize('NFD').replace(/[̀-ͯ]/g, ''); }
    function uygula() {
      var q = opt.ara ? norm(opt.ara.value.trim()) : '', n = 0;
      var satirlar = (opt.liste.length !== undefined ? Array.prototype.slice.call(opt.liste) : [opt.liste]).reduce(function (a, l) { return a.concat(Array.prototype.slice.call(l.children)); }, []);
      satirlar.forEach(function (s) {
        var ok = (!q || norm(s.getAttribute('data-ara')).indexOf(q) >= 0) && (!sekme || (' ' + (s.getAttribute('data-sekme') || '') + ' ').indexOf(' ' + sekme + ' ') >= 0);
        (opt.secimler || []).forEach(function (f) { if (ok && f.el.value !== '' && s.getAttribute('data-' + f.alan) !== f.el.value) ok = false; });
        s.hidden = !ok; if (ok) n++;
      });
      if (opt.bos) opt.bos.hidden = n > 0;
      if (opt.sayac) opt.sayac(n);
    }
    if (opt.ara) opt.ara.addEventListener('input', uygula);
    (opt.secimler || []).forEach(function (f) { f.el.addEventListener('change', uygula); });
    if (opt.sekmeler) opt.sekmeler.addEventListener('click', function (e) {
      var b = e.target.closest('[data-sekme]'); if (!b) return;
      sekme = b.getAttribute('data-sekme');
      opt.sekmeler.querySelectorAll('[data-sekme]').forEach(function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-selected', on ? 'true' : 'false'); });
      uygula();
    });
    return { uygula: uygula, sekme: function (s) { if (s !== undefined) sekme = s; return sekme; } };
  };

  /* Satira tiklayinca / Enter ile ac: liste uzerinde [data-ac] satirlari. Dugme ve baglantilara tiklama satiri acmaz. */
  L.satirAc = function (liste, fn) {
    liste.addEventListener('click', function (e) { var s = e.target.closest('[data-ac]'); if (!s || e.target.closest('button, a, input, select, label, textarea')) return; fn(s.getAttribute('data-ac'), s); });
    liste.addEventListener('keydown', function (e) { if (e.key !== 'Enter') return; var s = e.target.closest('[data-ac]'); if (s && e.target === s) { e.preventDefault(); fn(s.getAttribute('data-ac'), s); } });
  };
  window.KyListe = L;
})();
