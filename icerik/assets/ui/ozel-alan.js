/* ikas urun ozel alanlari: tiklanabilir cipler (tek / coklu secim). Yeni urun ekrani ve Ayarlar > Ozel alan sablonlari kullanir.
   KyOzelAlan.ciz(kap, tanimlar, secim, {kaynak, kapali}) -> { deger() }  secim: { alanId: {o:[secenekId], v:'', k:'anlatim'|'sablon'|'kategori'|'kopya'|'elle'} } */
(function () {
  'use strict';
  var ONERI = { anlatim: '✨ anlatımdan önerildi', sablon: '✨ kategori şablonundan', kategori: '✨ aynı kategorideki ürünlerden', kopya: 'benzer üründen kopyalandı' };
  function e(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function kopya(o) { return JSON.parse(JSON.stringify(o || {})); }

  function ciz(kap, tanim, secim, op) {
    op = op || {}; var S = kopya(secim);
    if (Array.isArray(S)) S = {};
    function alanHtml(a) {
      var x = S[a.id] || {}, k = op.kaynak && x.k && ONERI[x.k] ? x.k : '', oneri = k && k !== 'kopya';
      var bas = '<div class="oa-ad"><b>' + e(a.ad) + '</b><small>' + (a.tur === 'cip' ? (a.coklu ? 'çoklu seçim' : 'tek seçim') : '') + '</small>'
        + (k ? '<small class="oa-k' + (oneri ? ' oa-k--oneri' : '') + '">' + e(ONERI[k]) + '</small>' : '') + '</div>';
      var ic = '';
      if (a.tur === 'cip') ic = a.secenekler.map(function (s) {
        var on = (x.o || []).indexOf(s.id) >= 0;
        return '<button type="button" class="oa-cip' + (on ? ' on' : '') + (on && oneri ? ' oa-cip--oneri' : '') + '" data-a="' + e(a.id) + '" data-s="' + e(s.id) + '" aria-pressed="' + on + '"' + (op.kapali ? ' disabled' : '') + '>' + e(s.ad) + '</button>';
      }).join('') || '<small class="oa-yok">ikas\'ta seçenek yok</small>';
      else if (a.tur === 'evethayir') ic = [['true', 'Evet'], ['false', 'Hayır']].map(function (v) {
        var on = x.v === v[0];
        return '<button type="button" class="oa-cip' + (on ? ' on' : '') + '" data-a="' + e(a.id) + '" data-v="' + v[0] + '" aria-pressed="' + on + '"' + (op.kapali ? ' disabled' : '') + '>' + v[1] + '</button>';
      }).join('');
      else if (a.tur === 'metin' || a.tur === 'sayi') ic = '<input class="oa-metin" data-a="' + e(a.id) + '" value="' + e(x.v || '') + '"' + (a.tur === 'sayi' ? ' inputmode="decimal"' : '') + ' maxlength="500" aria-label="' + e(a.ad) + '"' + (op.kapali ? ' disabled' : '') + '>';
      else ic = '<small class="oa-yok">Bu alan türü (' + e(a.tip) + ') burada seçilemez; ikas panelinden doldurun.</small>';
      return '<div class="oa-alan" data-alan="' + e(a.id) + '">' + bas + '<div class="oa-cipler">' + ic + '</div></div>';
    }
    function hepsi() { kap.innerHTML = tanim.length ? tanim.map(alanHtml).join('') : '<p class="oa-yok">ikas\'ta özel alan tanımlı değil.</p>'; }
    function yenile(id) { var a = tanim.filter(function (t) { return t.id === id; })[0], el = kap.querySelector('.oa-alan[data-alan="' + id + '"]'); if (a && el) el.outerHTML = alanHtml(a); }
    kap.onclick = function (ev) {
      var b = ev.target.closest('.oa-cip'); if (!b || b.disabled) return;
      var id = b.getAttribute('data-a'), a = tanim.filter(function (t) { return t.id === id; })[0]; if (!a) return;
      var x = S[id] || { o: [] };
      if (b.hasAttribute('data-v')) { var v = b.getAttribute('data-v'); x = x.v === v ? {} : { v: v }; }
      else {
        var s = b.getAttribute('data-s'), o = (x.o || []).slice(), i = o.indexOf(s);
        if (i >= 0) o.splice(i, 1); else if (a.coklu) o.push(s); else o = [s];
        x = { o: o };
      }
      x.k = 'elle';
      if ((x.o && x.o.length) || x.v) S[id] = x; else delete S[id];
      yenile(id);
      if (op.degisti) op.degisti();
    };
    kap.oninput = function (ev) {
      var t = ev.target.closest('.oa-metin'); if (!t) return;
      var id = t.getAttribute('data-a'); if (t.value.trim()) S[id] = { v: t.value, k: 'elle' }; else delete S[id];
      if (op.degisti) op.degisti();
    };
    hepsi();
    return {
      deger: function () { return kopya(S); },
      ayarla: function (yeni) { S = kopya(yeni); if (Array.isArray(S)) S = {}; hepsi(); }
    };
  }
  window.KyOzelAlan = { ciz: ciz };
})();
