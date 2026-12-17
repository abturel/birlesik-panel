/* Önizleme + hızlı düzeltme ızgarası (17.12.2026). Şimdilik etiket baskısı (etiket-baski.js) kullanır; folyo çıktıları da aynı
   bağdaştırıcı arayüzüyle kullanabilsin diye içerikten bağımsızdır: çizimi, kaydı ve sorun tespitini çağıran taraf verir.

   var iz = kyOnizDuzelt(kokEleman, {
     mmEn: 37, mmBoy: 37,                       // gerçek ölçü (önizleme CSS mm ile bu ölçüde gösterilir)
     ciz: function (oge) -> Promise<{resim, sorunlar:[{d:'hata'|'uyari', m, zon, kutu:[x0,y0,x1,y1] 0-1, duzelt:{zon, dx|dy|pt|ls|lh, ad}}], bolgeler:[{k, ad, al:['pt','ls','dx','dy','lh','fit'], pt}]}>,
     ayarKaydet: function (oge) -> Promise,     // oge.ayar = {z:{bolge:{pt,ls,dx,dy,lh,fit}}} (şablona göre fark)
     metinKaydet: function (oge, alan, deger) -> Promise,  // oge.metinler'i günceller
     sablonaUygula: function (oge) -> Promise,  // farkı şablona yazar (çağıran onay ister)
     ekHtml: function (oge) -> string,          // kart başlığının sağı (ör. adet kutusu)
     degisti: function () {}                    // sorun sayısı / içerik değişti
   });
   iz.ekle(oge)  // oge: {id, baslik, alt, kod, not, hata, metinler:[{alan, ad, deger, orijinal}], ayar}
   iz.ogeler(), iz.sorunlu(), iz.bekleyen() (kayıt bekleyen Promise), iz.yenidenCiz(filtreFn) */
(function () {
  'use strict';
  var OZ = {
    pt: { ad: 'Punto', birim: 'pt', adim: 0.5, ond: 1, eksi: '−', arti: '+' },
    ls: { ad: 'Harf aralığı', birim: 'mm', adim: 0.1, ond: 1, eksi: '−', arti: '+' },
    dx: { ad: 'Yatay', birim: 'mm', adim: 0.5, ond: 1, eksi: '←', arti: '→', eksiAd: 'sola', artiAd: 'sağa' },
    dy: { ad: 'Dikey', birim: 'mm', adim: 0.5, ond: 1, eksi: '↑', arti: '↓', eksiAd: 'yukarı', artiAd: 'aşağı' },
    lh: { ad: 'Satır aralığı', birim: '', adim: 0.05, ond: 2, eksi: '−', arti: '+' }
  };
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function sayi(v, ond) { return (Math.round(v * Math.pow(10, ond)) / Math.pow(10, ond)).toFixed(ond).replace('.', ','); }
  function isaretli(v, ond) { return (v > 0 ? '+' : '') + sayi(v, ond); }

  window.kyOnizDuzelt = function (kok, cfg) {
    var liste = [], bekleyen = Promise.resolve();
    kok.classList.add('od');

    function z(oge, k) { oge.ayar = oge.ayar && oge.ayar.z ? oge.ayar : { z: {} }; return oge.ayar.z[k] || (oge.ayar.z[k] = {}); }
    function deger(oge, k, f) { var a = oge.ayar && oge.ayar.z && oge.ayar.z[k]; return a && a[f] != null ? a[f] : 0; }
    function temizle(oge) { var zz = oge.ayar && oge.ayar.z; if (!zz) return; Object.keys(zz).forEach(function (k) { Object.keys(zz[k]).forEach(function (f) { if (zz[k][f] === 0 && f !== 'fit') delete zz[k][f]; }); if (!Object.keys(zz[k]).length) delete zz[k]; }); }

    function kartHtml(oge) {
      return '<article class="od-kart" data-od="' + esc(oge.id) + '" id="od-' + esc(oge.id) + '">' +
        '<header class="od-bas"><div class="od-ad"><b>' + esc(oge.baslik) + '</b><small>' + esc(oge.alt || '') + (oge.kod ? ' · <span class="od-kod">' + esc(oge.kod) + '</span>' : '') + '</small></div>' +
        '<div class="od-ek">' + (cfg.ekHtml ? cfg.ekHtml(oge) : '') + '</div></header>' +
        (oge.hata ? '<p class="od-hata-yok">' + esc(oge.hata) + ' — bu sipariş baskıya girmez.</p>' :
        '<div class="od-ic"><div class="od-sol"><button type="button" class="od-resim" data-od-buyut aria-label="Önizlemeyi büyüt / küçült"><span class="od-yukleniyor">Çiziliyor…</span></button>' +
          '<p class="od-durum" aria-live="polite"></p></div>' +
        '<div class="od-sag"><ul class="od-sorun"></ul><div class="od-metin"></div><div class="od-ayar" tabindex="0" aria-label="Yazı ayarı: ok tuşları 0,5 mm kaydırır, + / − punto"></div></div></div>') +
        '</article>';
    }

    function metinHtml(oge) {
      if (!oge.metinler || !oge.metinler.length) return '';
      return '<div class="od-alanlar">' + oge.metinler.map(function (m) {
        return '<label><span>' + esc(m.ad) + '</span><input type="text" value="' + esc(m.deger) + '" data-od-metin="' + esc(m.alan) + '" maxlength="60" autocomplete="off" spellcheck="false">' +
          (m.orijinal ? '<small>Müşterinin yazdığı: ' + esc(m.orijinal) + '</small>' : '') + '</label>';
      }).join('') + '</div>';
    }

    function ayarHtml(oge) {
      var b = oge.bolgeler || []; if (!b.length) return '';
      var var_ = function (k) { return b.some(function (x) { return x.k === k; }); };
      if (!oge.seciliElle) { // kullanıcı seçmediyse: sorunlu satır, yoksa isimler, yoksa ilk satır
        var sz = (oge.sorunlar || []).filter(function (x) { return x.zon && var_(x.zon); }).sort(function (x, y) { return (x.d === 'hata' ? 0 : 1) - (y.d === 'hata' ? 0 : 1); })[0];
        oge.secili = sz ? sz.zon : (var_(oge.secili) ? oge.secili : (var_('names') ? 'names' : b[0].k));
      } else if (!var_(oge.secili)) oge.secili = b[0].k;
      var sb = b.filter(function (x) { return x.k === oge.secili; })[0];
      var h = '<div class="od-satirlar" role="tablist" aria-label="Satır">' + b.map(function (x) {
        var ayarli = oge.ayar && oge.ayar.z && oge.ayar.z[x.k] && Object.keys(oge.ayar.z[x.k]).length;
        return '<button type="button" role="tab" class="od-hap' + (x.k === oge.secili ? ' on' : '') + '" aria-selected="' + (x.k === oge.secili) + '" data-od-sec="' + esc(x.k) + '">' + esc(x.ad) + (ayarli ? ' •' : '') + '</button>';
      }).join('') + '</div><div class="od-kontrol">';
      sb.al.forEach(function (f) {
        if (f === 'fit') { h += '<label class="od-onay"><input type="checkbox" data-od-fit' + (oge.ayar.z[sb.k] && oge.ayar.z[sb.k].fit === 0 ? '' : ' checked') + '> Sığdır / otomatik küçült</label>'; return; }
        var o = OZ[f], v = deger(oge, sb.k, f), goster = f === 'pt' ? sayi((sb.pt || 0) + v, 1) + ' pt' + (v ? ' <small>(' + isaretli(v, 1) + ')</small>' : '') : isaretli(v, o.ond) + (o.birim ? ' ' + o.birim : '');
        h += '<div class="od-satir"><span class="od-et">' + o.ad + '</span><button type="button" class="od-adim" data-od-f="' + f + '" data-od-y="-1" aria-label="' + o.ad + ' ' + (o.eksiAd || 'azalt') + '">' + o.eksi + '</button>' +
          '<output>' + goster + '</output><button type="button" class="od-adim" data-od-f="' + f + '" data-od-y="1" aria-label="' + o.ad + ' ' + (o.artiAd || 'artır') + '">' + o.arti + '</button></div>';
      });
      h += '</div><div class="od-ayar-alt"><button type="button" class="dg dg--kucuk dg--sade" data-od-sifirla>Bu satırı sıfırla</button>' +
        '<button type="button" class="dg dg--kucuk dg--sade" data-od-hepsi>Tümünü sıfırla</button>' +
        (cfg.sablonaUygula && oge.sablonVar ? '<button type="button" class="dg dg--kucuk" data-od-sablona>Şablona da uygula</button>' : '') + '</div>' +
        '<p class="od-ipucu">Ok tuşları: 0,5 mm kaydır (Shift ile 0,1) · + / −: punto</p>';
      return h;
    }

    function sorunHtml(oge) {
      var s = oge.sorunlar || [];
      if (!s.length) return '<li class="od-tamam">Sorun görünmüyor</li>';
      return s.map(function (x, i) {
        return '<li class="od-s od-s--' + (x.d === 'hata' ? 'hata' : 'uyari') + '"><span>' + esc(x.m) + '</span>' +
          (x.duzelt ? '<button type="button" class="dg dg--kucuk dg--yumusak" data-od-duzelt="' + i + '">' + esc(x.duzelt.ad || 'Düzelt') + '</button>' : '') + '</li>';
      }).join('');
    }

    function kart(oge) { return kok.querySelector('[data-od="' + CSS.escape(String(oge.id)) + '"]'); }
    function hataVar(oge) { return (oge.sorunlar || []).some(function (x) { return x.d === 'hata'; }); }

    function boya(oge) {
      var k = kart(oge); if (!k || oge.hata) return;
      k.classList.toggle('od-kart--hata', hataVar(oge));
      var r = k.querySelector('.od-resim');
      r.innerHTML = (oge.resim ? '<img src="' + esc(oge.resim) + '" alt="' + esc(oge.baslik) + ' etiket önizlemesi">' : '') +
        (oge.sorunlar || []).filter(function (x) { return x.d === 'hata' && x.kutu; }).map(function (x) {
          var q = x.kutu; return '<i class="od-kutu" style="left:' + (q[0] * 100) + '%;top:' + (q[1] * 100) + '%;width:' + ((q[2] - q[0]) * 100) + '%;height:' + ((q[3] - q[1]) * 100) + '%"></i>';
        }).join('');
      k.querySelector('.od-sorun').innerHTML = sorunHtml(oge);
      var mt = k.querySelector('.od-metin'); if (!mt.dataset.kuruldu) { mt.innerHTML = metinHtml(oge); mt.dataset.kuruldu = '1'; }
      var ay = k.querySelector('.od-ayar'); ay.innerHTML = ayarHtml(oge); ay.hidden = !ay.innerHTML;
    }
    function durumYaz(oge, t, hata) { var k = kart(oge); if (!k) return; var p = k.querySelector('.od-durum'); if (!p) return; p.textContent = t || ''; p.classList.toggle('od-durum--hata', !!hata); }

    function ciz(oge) {
      var no = oge._no = (oge._no || 0) + 1;
      return cfg.ciz(oge).then(function (r) {
        if (no !== oge._no) return; // daha yeni istek var
        oge.resim = r.resim; oge.sorunlar = r.sorunlar || []; oge.bolgeler = r.bolgeler || oge.bolgeler; if (r.sablonVar != null) oge.sablonVar = r.sablonVar;
        boya(oge); if (cfg.degisti) cfg.degisti();
      }).catch(function (e) { if (no === oge._no) durumYaz(oge, e.message, true); });
    }
    function cizGecikmeli(oge) { clearTimeout(oge._ct); oge._ct = setTimeout(function () { ciz(oge); }, 120); }
    function kaydetGecikmeli(oge, hemen) { // ardışık değişiklikler tek kayıt; bekleyen() kapatmadan önce hepsini bekler
      clearTimeout(oge._kt); durumYaz(oge, 'Kaydedilecek…');
      if (!oge._kp) { oge._kp = new Promise(function (ok) { oge._kok = ok; }); bekleyen = Promise.all([bekleyen, oge._kp]); }
      oge._kt = setTimeout(function () {
        var bitir = oge._kok; oge._kp = oge._kok = null; temizle(oge);
        Promise.resolve(cfg.ayarKaydet(oge)).then(function () { durumYaz(oge, 'Bu siparişe kaydedildi'); }, function (e) { durumYaz(oge, 'Kaydedilemedi: ' + e.message, true); }).then(bitir);
      }, hemen ? 0 : 600);
    }
    function hemenKaydet() { liste.forEach(function (o) { if (o._kp) kaydetGecikmeli(o, true); }); return bekleyen; }
    function degistir(oge, k, f, fark) {
      oge.secili = k; oge.seciliElle = true; var a = z(oge, k); a[f] = Math.round(((a[f] || 0) + fark) * 1000) / 1000;
      if (f === 'pt') { var b = (oge.bolgeler || []).filter(function (x) { return x.k === k; })[0]; if (b && b.pt + a[f] < 3) a[f] = 3 - b.pt; }
      if (Math.abs(a[f]) < 1e-9) delete a[f];
      boyaAyar(oge); cizGecikmeli(oge); kaydetGecikmeli(oge);
    }
    function boyaAyar(oge) { var k = kart(oge); if (!k) return; var ay = k.querySelector('.od-ayar'); var odak = ay.contains(document.activeElement) ? document.activeElement.getAttribute('data-od-f') + '|' + document.activeElement.getAttribute('data-od-y') : null;
      ay.innerHTML = ayarHtml(oge);
      if (odak) { var b = ay.querySelector('[data-od-f="' + odak.split('|')[0] + '"][data-od-y="' + odak.split('|')[1] + '"]'); (b || ay).focus(); } }
    function oge(el) { var k = el.closest('[data-od]'); if (!k) return null; var id = k.getAttribute('data-od'); return liste.filter(function (x) { return String(x.id) === id; })[0]; }

    kok.addEventListener('click', function (e) {
      var t = e.target.closest('button'); if (!t || !kok.contains(t)) return; var o = oge(t); if (!o) return;
      if (t.hasAttribute('data-od-buyut')) { kart(o).classList.toggle('od-kart--buyuk'); return; }
      if (t.dataset.odSec) { o.secili = t.dataset.odSec; o.seciliElle = true; boyaAyar(o); return; }
      if (t.dataset.odF) { var f = t.dataset.odF; degistir(o, o.secili, f, (+t.dataset.odY) * OZ[f].adim); return; }
      if (t.hasAttribute('data-od-sifirla')) { if (o.ayar && o.ayar.z) delete o.ayar.z[o.secili]; boyaAyar(o); cizGecikmeli(o); kaydetGecikmeli(o); return; }
      if (t.hasAttribute('data-od-hepsi')) { o.ayar = { z: {} }; boyaAyar(o); cizGecikmeli(o); kaydetGecikmeli(o); return; }
      if (t.dataset.odDuzelt != null) {
        var d = (o.sorunlar || [])[+t.dataset.odDuzelt]; if (!d || !d.duzelt) return; var dz = d.duzelt, a = z(o, dz.zon);
        ['pt', 'ls', 'dx', 'dy', 'lh'].forEach(function (f) { if (dz[f]) a[f] = Math.round(((a[f] || 0) + dz[f]) * 1000) / 1000; });
        if (dz.fit === 1) delete a.fit; else if (dz.fit === 0) a.fit = 0;
        o.secili = dz.zon; o.seciliElle = true; boyaAyar(o); ciz(o); kaydetGecikmeli(o); return;
      }
      if (t.hasAttribute('data-od-sablona')) {
        t.disabled = true; durumYaz(o, 'Şablona yazılıyor…');
        Promise.resolve(cfg.sablonaUygula(o)).then(function (r) { if (r === false) { durumYaz(o, ''); return; } durumYaz(o, 'Şablona uygulandı'); }, function (e) { durumYaz(o, e.message, true); }).then(function () { t.disabled = false; });
      }
    });
    kok.addEventListener('change', function (e) {
      var t = e.target, o = oge(t); if (!o) return;
      if (t.hasAttribute('data-od-fit')) { var a = z(o, o.secili); if (t.checked) delete a.fit; else a.fit = 0; boyaAyar(o); cizGecikmeli(o); kaydetGecikmeli(o); return; }
      if (t.dataset.odMetin) {
        var alan = t.dataset.odMetin, eski = (o.metinler || []).filter(function (m) { return m.alan === alan; })[0];
        if (eski && eski.deger === t.value.trim()) return;
        t.disabled = true; durumYaz(o, 'Metin kaydediliyor…');
        var p = Promise.resolve(cfg.metinKaydet(o, alan, t.value)).then(function () {
          var mt = kart(o).querySelector('.od-metin'); mt.innerHTML = metinHtml(o); durumYaz(o, 'Metin düzeltildi (orijinal korunur)'); return ciz(o);
        }, function (e2) { t.disabled = false; durumYaz(o, e2.message, true); });
        bekleyen = Promise.all([bekleyen, p]);
      }
    });
    kok.addEventListener('keydown', function (e) {
      var ay = e.target.closest && e.target.closest('.od-ayar'); if (!ay || /INPUT|SELECT|TEXTAREA/.test(e.target.tagName)) return;
      var o = oge(ay); if (!o || !o.secili) return; var adim = e.shiftKey ? 0.1 : 0.5, b = (o.bolgeler || []).filter(function (x) { return x.k === o.secili; })[0]; if (!b) return;
      var m = { ArrowLeft: ['dx', -adim], ArrowRight: ['dx', adim], ArrowUp: ['dy', -adim], ArrowDown: ['dy', adim], '+': ['pt', 0.5], '=': ['pt', 0.5], '-': ['pt', -0.5] }[e.key];
      if (!m || b.al.indexOf(m[0]) < 0) return; e.preventDefault(); degistir(o, o.secili, m[0], m[1]);
    });

    return {
      ekle: function (o) { o.ayar = o.ayar && o.ayar.z ? o.ayar : { z: {} }; liste.push(o); kok.insertAdjacentHTML('beforeend', kartHtml(o)); return o.hata ? Promise.resolve() : ciz(o); },
      ogeler: function () { return liste.slice(); },
      sorunlu: function () { return liste.filter(function (o) { return !o.hata && (o.sorunlar || []).length; }); },
      hataVar: hataVar,
      kart: kart,
      bekleyen: hemenKaydet,
      yenidenCiz: function (f) { return Promise.all(liste.filter(function (o) { return !o.hata && (!f || f(o)); }).map(ciz)); },
      boya: boyaAyar,
      kaydet: kaydetGecikmeli,
      temizle: function () { liste = []; kok.innerHTML = ''; bekleyen = Promise.resolve(); }
    };
  };
})();
