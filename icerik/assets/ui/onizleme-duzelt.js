/* Önizleme + düzeltme: tuval düzenleyici (17.12.2026; tuval 18.12.2026, Ahmet "Canva gibi").
   Çizimi çağıran taraf yapar (etiket: Etiket Sistemi'nin kendi drawTpl'i); burada yalnız seçim çerçevesi, tutamaçlar, kılavuzlar ve
   cetvel ekrana çizilir. Her değişiklik bir AYAR olarak (şablona göre fark + ek yazılar) kaydedilir ve resim aynı kodla yeniden çizilir:
   ekranda görünen = PDF. Folyo çıktıları da aynı bağdaştırıcıyla kullanabilsin diye içerikten bağımsızdır.

   var iz = kyOnizDuzelt(kok, {
     mmEn: 37,                                   // gerçek ölçü (mm); kare
     ciz(oge) -> Promise<{resim, sorunlar:[{d, m, zon, kutu, duzelt}], bolgeler:[{k, ad, al, pt, font, b, sabit, gizli, ek}],
                          kutular:[{zon, t, k:[x0,y0,x1,y1] 0-1}], olcek:{zon: oran}, fontlar:[ad]}>,
     ayarKaydet(oge) -> Promise,                 // oge.ayar = {z:{bolge:{pt,ls,dx,dy,lh,fit,gizle}}, ek:[{id,t,f,pt,r,b,i,ls,x,y}]}
     metinKaydet(oge, alan, deger) -> Promise,   // oge.metinler'i günceller (isim/tarih; orijinal korunur)
     sablonaUygula(oge) -> Promise,
     hazir: { liste() -> [metin], kaydet([metin]) -> Promise },   // "+ Metin" kısa listesi (sunucuda)
     renkler: [{ad, r}],                          // ek yazı renkleri; r:'auto' = konsept rengi
     ekHtml(oge) -> string, degisti()
   });
   Tuval: tıkla = seç (çerçeve + köşe tutamaçları), sürükle = taşı (ortaya ve diğer yazılara mıknatıs, pembe kılavuz; Alt ile kapalı),
   köşe = oranlı büyüt/küçült, çift tıkla = yerinde düzenle. Klavye: oklar 0,5 mm (Shift 0,1), + / − punto, Delete sil,
   Ctrl+D çoğalt, Ctrl+Z / Ctrl+Y geri / ileri al, Esc seçimi bırak, Enter yazıyı düzenle. */
(function () {
  'use strict';
  var OZ = {
    pt: { ad: 'Punto', birim: 'pt', adim: 0.5, ond: 1, eksi: '−', arti: '+' },
    ls: { ad: 'Harf aralığı', birim: 'mm', adim: 0.1, ond: 1, eksi: '−', arti: '+' },
    dx: { ad: 'Yatay', birim: 'mm', adim: 0.5, ond: 1, eksi: '←', arti: '→', eksiAd: 'sola', artiAd: 'sağa' },
    dy: { ad: 'Dikey', birim: 'mm', adim: 0.5, ond: 1, eksi: '↑', arti: '↓', eksiAd: 'yukarı', artiAd: 'aşağı' },
    lh: { ad: 'Satır aralığı', birim: '', adim: 0.05, ond: 2, eksi: '−', arti: '+' }
  };
  var SINIR = { pt: [-30, 30], ls: [-3, 5], dx: [-18, 18], dy: [-18, 18], lh: [-1, 1.5] };
  var EK_ALAN = { pt: 'pt', ls: 'ls', dx: 'x', dy: 'y' }, EK_SINIR = { pt: [2, 60], ls: [-3, 5], x: [-18.5, 18.5], y: [0, 37] };
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function sayi(v, ond) { return (Math.round(v * Math.pow(10, ond)) / Math.pow(10, ond)).toFixed(ond).replace('.', ','); }
  function isaretli(v, ond) { var r = Math.round(v * Math.pow(10, ond)) / Math.pow(10, ond); return (r > 0 ? '+' : (r < 0 ? '−' : '')) + sayi(Math.abs(r), ond); }
  function yuvarla(v, n) { var k = Math.pow(10, n == null ? 2 : n); return Math.round(v * k) / k; }
  function sinirla(v, s) { return Math.max(s[0], Math.min(s[1], v)); }
  function pct(v) { return (v * 100).toFixed(3) + '%'; }

  window.kyOnizDuzelt = function (kok, cfg) {
    var liste = [], bekleyen = Promise.resolve(), MM = cfg.mmEn || 37;
    var RENK = cfg.renkler || [{ ad: 'Konsept rengi', r: 'auto' }, { ad: 'Gold', r: '#b0892c' }, { ad: 'Gümüş', r: '#8a8d92' }, { ad: 'Siyah', r: '#1d1d1d' }];
    kok.classList.add('od');
    // aynı kök yeniden kurulursa (pencere her açılışta) eski dinleyiciler kalkar
    if (kok._odKaldir) kok._odKaldir();
    var sok = new AbortController(); kok._odKaldir = function () { sok.abort(); };
    function dinle(el, tur, fn) { el.addEventListener(tur, fn, { signal: sok.signal }); }

    /* ---------- model ---------- */
    function ayarHazir(o) { if (!o.ayar || typeof o.ayar !== 'object' || Array.isArray(o.ayar)) o.ayar = {}; if (!o.ayar.z || Array.isArray(o.ayar.z)) o.ayar.z = {}; if (!Array.isArray(o.ayar.ek)) o.ayar.ek = []; return o.ayar; }
    function z(o, k) { var a = ayarHazir(o); return a.z[k] || (a.z[k] = {}); }
    function ekBul(o, k) { if (!k || k.indexOf('ek_') !== 0) return null; var id = k.slice(3); return ayarHazir(o).ek.filter(function (e) { return e.id === id; })[0] || null; }
    function bolge(o, k) { return (o.bolgeler || []).filter(function (x) { return x.k === k; })[0] || null; }
    function deger(o, k, f) {
      var e = ekBul(o, k); if (e) return +e[EK_ALAN[f]] || 0;
      var a = o.ayar && o.ayar.z && o.ayar.z[k]; return a && a[f] != null ? a[f] : 0;
    }
    function ptGor(o, k) { var e = ekBul(o, k); if (e) return +e.pt || 6; var b = bolge(o, k); return b ? (b.pt + deger(o, k, 'pt')) : 0; } // nominal punto
    function temizle(o) {
      var a = ayarHazir(o), zz = a.z;
      Object.keys(zz).forEach(function (k) { Object.keys(zz[k]).forEach(function (f) { if (zz[k][f] === 0 && f !== 'fit') delete zz[k][f]; }); if (!Object.keys(zz[k]).length) delete zz[k]; });
      a.ek = a.ek.filter(function (e) { return e && String(e.t || '').trim(); });
    }
    function yeniId(o) { var id; do { id = Math.random().toString(36).slice(2, 8).replace(/[^a-z0-9]/g, 'x') || 'e1'; } while (ekBul(o, 'ek_' + id)); return id; }
    function zonKutu(o, k) {
      var b = null; (o.kutular || []).forEach(function (x) { if (x.zon !== k) return; var q = x.k; b = b ? [Math.min(b[0], q[0]), Math.min(b[1], q[1]), Math.max(b[2], q[2]), Math.max(b[3], q[3])] : q.slice(); });
      return b;
    }
    function secilebilir(o) { var g = {}; (o.kutular || []).forEach(function (x) { if (x.zon && bolge(o, x.zon)) g[x.zon] = 1; }); return Object.keys(g); }
    function metinMap(o) { var m = {}; (o.metinler || []).forEach(function (x) { m[x.alan] = x.deger; }); return m; }

    /* ---------- geçmiş (geri / ileri al) ---------- */
    function anlik(o) { return JSON.stringify({ a: ayarHazir(o), m: metinMap(o) }); }
    function gecmisKaydet(o, grup) { // değişiklikten ÖNCE çağrılır; aynı gruptaki ardışık adımlar (ok tuşu vb.) tek adım
      var t = Date.now(); o.gecmis = o.gecmis || []; o.ileri = [];
      if (grup && o._gGrup === grup && t - o._gZaman < 900) { o._gZaman = t; return; }
      o._gGrup = grup || null; o._gZaman = t; o.gecmis.push(anlik(o)); if (o.gecmis.length > 80) o.gecmis.shift();
      dugmeDurum(o);
    }
    function durumaDon(o, st) {
      st = JSON.parse(st); o.ayar = st.a; ayarHazir(o); o._gGrup = null;
      if (o.secili && o.secili.indexOf('ek_') === 0 && !ekBul(o, o.secili)) { o.secili = null; o.seciliElle = false; }
      var simdi = metinMap(o), is = Promise.resolve(), metin = false;
      Object.keys(st.m || {}).forEach(function (al) { if (st.m[al] !== simdi[al]) { metin = true; is = is.then(function () { return cfg.metinKaydet(o, al, st.m[al]); }); } });
      boyaAyar(o); kaydet(o);
      if (!metin) { ciz(o); return; }
      var p = is.then(function () { metinYenile(o); return ciz(o); }, function (e) { durumYaz(o, e.message, true); });
      bekleyen = Promise.all([bekleyen, p]);
    }
    function geriAl(o) {
      if (!(o.gecmis || []).length) return;
      var ileri = (o.ileri || []).concat([anlik(o)]); durumaDon(o, o.gecmis.pop()); o.ileri = ileri; dugmeDurum(o); durumYaz(o, 'Geri alındı');
    }
    function ileriAl(o) {
      if (!(o.ileri || []).length) return;
      var ileri = o.ileri.slice(), s = ileri.pop(); o.gecmis.push(anlik(o)); durumaDon(o, s); o.ileri = ileri; dugmeDurum(o); durumYaz(o, 'Yinelendi');
    }
    function dugmeDurum(o) {
      var k = kart(o); if (!k) return; var g = k.querySelector('[data-od-geri]'), i = k.querySelector('[data-od-ileri]');
      if (g) g.disabled = !(o.gecmis || []).length; if (i) i.disabled = !(o.ileri || []).length;
      var s = !!(o.secili && zonKutu(o, o.secili)), e = ekBul(o, o.secili), b = bolge(o, o.secili);
      k.querySelectorAll('.od-arac [data-od-hizala], .od-arac [data-od-cogalt]').forEach(function (x) { x.disabled = !s; });
      var sil = k.querySelector('.od-arac [data-od-sil]'); if (sil) sil.disabled = !(e || (b && b.sabit && !b.gizli));
    }

    /* ---------- HTML ---------- */
    var cetvelHtml = (function () {
      var x = '', y = '';
      for (var i = 0; i <= MM; i++) {
        var u = i % 5 === 0, p = pct(i / MM);
        x += '<i class="od-ct' + (u ? ' od-ct--u' : '') + '" style="left:' + p + '"></i>' + (u && i && i < MM ? '<b style="left:' + p + '">' + i + '</b>' : '');
        y += '<i class="od-ct' + (u ? ' od-ct--u' : '') + '" style="top:' + p + '"></i>' + (u && i && i < MM ? '<b style="top:' + p + '">' + i + '</b>' : '');
      }
      return { x: x, y: y };
    })();
    function kartHtml(o) {
      return '<article class="od-kart" data-od="' + esc(o.id) + '" id="od-' + esc(o.id) + '">' +
        '<header class="od-bas"><div class="od-ad"><b>' + esc(o.baslik) + '</b><small>' + esc(o.alt || '') + (o.kod ? ' · <span class="od-kod">' + esc(o.kod) + '</span>' : '') + '</small></div>' +
        '<div class="od-ek">' + (cfg.ekHtml ? cfg.ekHtml(o) : '') + '</div></header>' +
        (o.hata ? '<p class="od-hata-yok">' + esc(o.hata) + ' — bu sipariş baskıya girmez.</p>' :
        '<div class="od-ic"><div class="od-sol">' +
          '<div class="od-arac" role="toolbar" aria-label="Tuval araçları">' +
            '<span class="od-ekle-k"><button type="button" class="od-ab od-ab--ana" data-od-ekle aria-haspopup="true" aria-expanded="false">+ Metin</button><div class="od-menu" hidden></div></span>' +
            '<button type="button" class="od-ab" data-od-geri title="Geri al (Ctrl+Z)" aria-label="Geri al" disabled>↶</button>' +
            '<button type="button" class="od-ab" data-od-ileri title="İleri al (Ctrl+Y)" aria-label="İleri al" disabled>↷</button>' +
            '<button type="button" class="od-ab" data-od-hizala="x" title="Seçili yazıyı yatayda ortala" disabled>Yatay ortala</button>' +
            '<button type="button" class="od-ab" data-od-hizala="y" title="Seçili yazıyı dikeyde ortala" disabled>Dikey ortala</button>' +
            '<button type="button" class="od-ab" data-od-cogalt title="Çoğalt (Ctrl+D)" disabled>Çoğalt</button>' +
            '<button type="button" class="od-ab" data-od-sil title="Sil (Delete)" disabled>Sil</button>' +
            '<button type="button" class="od-ab" data-od-buyut title="Büyüt / küçült" aria-label="Önizlemeyi büyüt / küçült">⤢</button>' +
          '</div>' +
          '<div class="od-sahne-k"><div class="od-cetvel od-cetvel--x" aria-hidden="true">' + cetvelHtml.x + '<span class="od-cb" hidden></span></div>' +
            '<div class="od-cetvel od-cetvel--y" aria-hidden="true">' + cetvelHtml.y + '<span class="od-cb" hidden></span></div>' +
            '<div class="od-sahne od-resim" tabindex="0" role="application" aria-label="' + esc(o.baslik) + ' etiketi: yazıya tıklayıp seçin ve sürükleyin; çift tıklayınca yazı düzenlenir">' +
              '<img alt="" draggable="false" hidden><span class="od-yukleniyor">Çiziliyor…</span><i class="od-pay" aria-hidden="true"></i>' +
              '<div class="od-kutular" aria-hidden="true"></div><i class="od-uzeri" hidden></i><div class="od-kilavuz" aria-hidden="true"></div>' +
              '<div class="od-secim" hidden><i class="od-tut" data-od-tut="nw"></i><i class="od-tut" data-od-tut="ne"></i><i class="od-tut" data-od-tut="sw"></i><i class="od-tut" data-od-tut="se"></i></div>' +
            '</div></div>' +
          '<p class="od-durum" aria-live="polite"></p></div>' +
        '<div class="od-sag"><ul class="od-sorun"></ul><div class="od-metin"></div><div class="od-ayar" tabindex="0" aria-label="Seçili yazının ayarları: ok tuşları 0,5 mm kaydırır, + / − punto"></div></div></div>') +
        '</article>';
    }

    function metinHtml(o) {
      if (!o.metinler || !o.metinler.length) return '';
      return '<div class="od-alanlar">' + o.metinler.map(function (m) {
        return '<label><span>' + esc(m.ad) + '</span><input type="text" value="' + esc(m.deger) + '" data-od-metin="' + esc(m.alan) + '" maxlength="60" autocomplete="off" spellcheck="false">' +
          (m.orijinal ? '<small>Müşterinin yazdığı: ' + esc(m.orijinal) + '</small>' : '') + '</label>';
      }).join('') + '</div>';
    }
    function metinYenile(o) { var k = kart(o); if (!k) return; var mt = k.querySelector('.od-metin'); if (mt) { mt.innerHTML = metinHtml(o); mt.dataset.kuruldu = '1'; } }

    function adimHtml(f, goster, ad) {
      var oz = OZ[f];
      return '<div class="od-satir"><span class="od-et">' + (ad || oz.ad) + '</span><button type="button" class="od-adim" data-od-f="' + f + '" data-od-y="-1" aria-label="' + oz.ad + ' ' + (oz.eksiAd || 'azalt') + '">' + oz.eksi + '</button>' +
        '<output>' + goster + '</output><button type="button" class="od-adim" data-od-f="' + f + '" data-od-y="1" aria-label="' + oz.ad + ' ' + (oz.artiAd || 'artır') + '">' + oz.arti + '</button></div>';
    }
    function ayarHtml(o) {
      var b = o.bolgeler || []; if (!b.length) return '';
      var var_ = function (k) { return b.some(function (x) { return x.k === k; }); };
      if (!o.seciliElle) { // kullanıcı seçmediyse: sorunlu satır, yoksa isimler, yoksa ilk satır
        var sz = (o.sorunlar || []).filter(function (x) { return x.zon && var_(x.zon); }).sort(function (x, y) { return (x.d === 'hata' ? 0 : 1) - (y.d === 'hata' ? 0 : 1); })[0];
        o.secili = sz ? sz.zon : (var_(o.secili) ? o.secili : (var_('names') ? 'names' : b[0].k));
      } else if (!var_(o.secili)) o.secili = b[0].k;
      var sb = bolge(o, o.secili), e = ekBul(o, o.secili);
      var h = '<div class="od-satirlar" role="tablist" aria-label="Yazı">' + b.map(function (x) {
        var ayarli = !x.ek && o.ayar && o.ayar.z && o.ayar.z[x.k] && Object.keys(o.ayar.z[x.k]).length;
        return '<button type="button" role="tab" class="od-hap' + (x.k === o.secili ? ' on' : '') + (x.gizli ? ' od-hap--gizli' : '') + (x.ek ? ' od-hap--ek' : '') + '" aria-selected="' + (x.k === o.secili) + '" data-od-sec="' + esc(x.k) + '">' +
          esc(x.ad) + (x.gizli ? ' (basılmıyor)' : '') + (ayarli ? ' •' : '') + '</button>';
      }).join('') + '</div>';
      if (sb && sb.gizli) {
        return h + '<p class="od-ipucu">Bu şablon yazısı bu siparişte basılmıyor.</p><div class="od-ayar-alt"><button type="button" class="dg dg--kucuk" data-od-geri-getir>Geri getir</button></div>';
      }
      h += '<div class="od-kontrol">';
      if (e) {
        var fl = (o.fontlar || []).slice(); if (fl.indexOf(e.f) < 0) fl.push(e.f);
        h += '<label class="od-genis"><span class="od-et">Metin</span><input type="text" value="' + esc(e.t) + '" data-od-ekmetin maxlength="60" autocomplete="off"></label>';
        h += '<label class="od-genis"><span class="od-et">Font</span><select data-od-ekfont>' + fl.map(function (f) { return '<option' + (f === e.f ? ' selected' : '') + '>' + esc(f) + '</option>'; }).join('') + '</select></label>';
        h += adimHtml('pt', sayi(+e.pt || 6, 1) + ' pt') + adimHtml('ls', isaretli(+e.ls || 0, 1) + ' mm') +
          adimHtml('dx', isaretli(+e.x || 0, 1) + ' mm', 'Yatay (ortaya göre)') + adimHtml('dy', sayi(+e.y || 0, 1) + ' mm', 'Dikey (üstten)');
        h += '<div class="od-genis od-renkler" role="group" aria-label="Renk ve stil"><span class="od-et">Renk</span>' + RENK.map(function (r) {
          return '<button type="button" class="od-renk' + ((e.r || 'auto') === r.r ? ' on' : '') + '" data-od-renk="' + esc(r.r) + '" title="' + esc(r.ad) + '" aria-label="' + esc(r.ad) + '" aria-pressed="' + ((e.r || 'auto') === r.r) + '">' +
            (r.r === 'auto' ? '<span class="od-renk-oto">Konsept</span>' : '<i style="background:' + esc(r.r) + '"></i>') + '</button>';
        }).join('') + '<label class="od-renk od-renk--oz' + (e.r && e.r !== 'auto' && !RENK.some(function (r) { return r.r === e.r; }) ? ' on' : '') + '" title="Başka renk"><input type="color" value="' + esc(e.r && e.r !== 'auto' ? e.r : '#1d1d1d') + '" data-od-renkoz aria-label="Başka renk"></label>' +
          '<button type="button" class="od-stil' + (e.b ? ' on' : '') + '" data-od-stil="b" aria-pressed="' + !!e.b + '" title="Kalın" aria-label="Kalın"><b>K</b></button>' +
          '<button type="button" class="od-stil' + (e.i ? ' on' : '') + '" data-od-stil="i" aria-pressed="' + !!e.i + '" title="İtalik" aria-label="İtalik"><i>İ</i></button></div>';
      } else if (sb) {
        sb.al.forEach(function (f) {
          if (f === 'fit') { h += '<label class="od-onay"><input type="checkbox" data-od-fit' + (o.ayar.z[sb.k] && o.ayar.z[sb.k].fit === 0 ? '' : ' checked') + '> Sığdır / otomatik küçült</label>'; return; }
          var v = deger(o, sb.k, f);
          h += adimHtml(f, f === 'pt' ? sayi((sb.pt || 0) + v, 1) + ' pt' + (v ? ' <small>(' + isaretli(v, 1) + ')</small>' : '') : isaretli(v, OZ[f].ond) + (OZ[f].birim ? ' ' + OZ[f].birim : ''));
        });
      }
      h += '</div><div class="od-ayar-alt">' +
        (e ? '<button type="button" class="dg dg--kucuk dg--sade" data-od-cogalt>Çoğalt</button><button type="button" class="dg dg--kucuk dg--sade" data-od-sil>Metni sil</button>' :
          '<button type="button" class="dg dg--kucuk dg--sade" data-od-sifirla>Bu yazıyı sıfırla</button>' + (sb && sb.sabit ? '<button type="button" class="dg dg--kucuk dg--sade" data-od-sil>Bu siparişte basma</button>' : '')) +
        '<button type="button" class="dg dg--kucuk dg--sade" data-od-hepsi>Tümünü sıfırla</button>' +
        (cfg.sablonaUygula && o.sablonVar ? '<button type="button" class="dg dg--kucuk" data-od-sablona>Şablona da uygula</button>' : '') + '</div>' +
        '<p class="od-ipucu">Tuvalde: tıkla seç · sürükle taşı · köşeden büyüt · çift tıkla düzenle · oklar 0,5 mm (Shift 0,1) · Ctrl+Z geri al</p>';
      return h;
    }

    function sorunHtml(o) {
      var s = o.sorunlar || [];
      if (!s.length) return '<li class="od-tamam">Sorun görünmüyor</li>';
      return s.map(function (x, i) {
        return '<li class="od-s od-s--' + (x.d === 'hata' ? 'hata' : 'uyari') + '"><span>' + esc(x.m) + '</span>' +
          (x.duzelt ? '<button type="button" class="dg dg--kucuk dg--yumusak" data-od-duzelt="' + i + '">' + esc(x.duzelt.ad || 'Düzelt') + '</button>' : '') + '</li>';
      }).join('');
    }

    function kart(o) { return kok.querySelector('[data-od="' + CSS.escape(String(o.id)) + '"]'); }
    function hataVar(o) { return (o.sorunlar || []).some(function (x) { return x.d === 'hata'; }); }

    /* ---------- boyama ---------- */
    function kutuStil(q, pad) { pad = pad || 0; return 'left:' + pct(q[0] - pad) + ';top:' + pct(q[1] - pad) + ';width:' + pct(q[2] - q[0] + 2 * pad) + ';height:' + pct(q[3] - q[1] + 2 * pad); }
    function boya(o) {
      var k = kart(o); if (!k || o.hata) return;
      k.classList.toggle('od-kart--hata', hataVar(o));
      var img = k.querySelector('.od-sahne img'); if (o.resim) { img.src = o.resim; img.hidden = false; var y = k.querySelector('.od-yukleniyor'); if (y) y.remove(); }
      k.querySelector('.od-kutular').innerHTML = (o.sorunlar || []).filter(function (x) { return x.kutu; }).map(function (x) {
        return '<i class="od-kutu' + (x.d === 'hata' ? '' : ' od-kutu--uyari') + '" style="' + kutuStil(x.kutu, 0.004) + '"></i>';
      }).join('');
      k.querySelector('.od-sorun').innerHTML = sorunHtml(o);
      var mt = k.querySelector('.od-metin'); if (!mt.dataset.kuruldu) metinYenile(o);
      var ay = k.querySelector('.od-ayar'), anah = (o.bolgeler || []).map(function (x) { return x.k + (x.gizli ? '-' : ''); }).join(',');
      if ((!ay.innerHTML || ay.dataset.anah !== anah) && !ay.contains(document.activeElement)) { boyaAyar(o); ay.dataset.anah = anah; }
      if (!o._surukle) cerceve(o);
    }
    function cerceve(o, kutu) {
      var k = kart(o); if (!k || o.hata) return; var sec = k.querySelector('.od-secim'); if (!sec) return;
      var q = kutu || (o.secili && !o.cerceveYok ? zonKutu(o, o.secili) : null);
      var bx = k.querySelector('.od-cetvel--x .od-cb'), by = k.querySelector('.od-cetvel--y .od-cb');
      sec.hidden = !q; bx.hidden = by.hidden = !q;
      if (q) { sec.setAttribute('style', kutuStil(q, 0.008)); bx.style.left = pct(q[0]); bx.style.width = pct(q[2] - q[0]); by.style.top = pct(q[1]); by.style.height = pct(q[3] - q[1]); }
      dugmeDurum(o);
    }
    function durumYaz(o, t, hata) { var k = kart(o); if (!k) return; var p = k.querySelector('.od-durum'); if (!p) return; p.textContent = t || ''; p.classList.toggle('od-durum--hata', !!hata); }
    function boyaAyar(o) {
      var k = kart(o); if (!k || o.hata) return; var ay = k.querySelector('.od-ayar'), ae = document.activeElement;
      var odak = ay.contains(ae) && ae.hasAttribute('data-od-f') ? ae.getAttribute('data-od-f') + '|' + ae.getAttribute('data-od-y') : null;
      ay.innerHTML = ayarHtml(o); ay.hidden = !ay.innerHTML;
      if (odak) { var b = ay.querySelector('[data-od-f="' + odak.split('|')[0] + '"][data-od-y="' + odak.split('|')[1] + '"]'); (b || ay).focus(); }
      cerceve(o);
    }

    /* ---------- çizim + kayıt ---------- */
    function ciz(o) {
      var no = o._no = (o._no || 0) + 1;
      return cfg.ciz(o).then(function (r) {
        if (no !== o._no) return; // daha yeni istek var
        o.resim = r.resim; o.sorunlar = r.sorunlar || []; o.bolgeler = r.bolgeler || o.bolgeler; o.kutular = r.kutular || []; o.olcek = r.olcek || {};
        if (r.fontlar) o.fontlar = r.fontlar; if (r.sablonVar != null) o.sablonVar = r.sablonVar;
        boya(o);
        if (o._surukle) o._degistiBekle = true; else if (cfg.degisti) cfg.degisti(); // sürüklerken üstteki liste büyüyüp sahneyi kaydırmasın
      }).catch(function (e) { if (no === o._no) durumYaz(o, e.message, true); });
    }
    function cizGecikmeli(o) { clearTimeout(o._ct); o._ct = setTimeout(function () { ciz(o); }, 120); }
    function canliCiz(o) { // sürüklerken: aynı anda tek istek, hep en son durum çizilir
      if (o._ucus) { o._tekrar = true; return; }
      o._ucus = true; ciz(o).then(function () { o._ucus = false; if (o._tekrar) { o._tekrar = false; canliCiz(o); } });
    }
    function kaydet(o, hemen) { // ardışık değişiklikler tek kayıt; bekleyen() kapatmadan önce hepsini bekler
      clearTimeout(o._kt); durumYaz(o, 'Kaydedilecek…');
      if (!o._kp) { o._kp = new Promise(function (ok) { o._kok = ok; }); bekleyen = Promise.all([bekleyen, o._kp]); }
      o._kt = setTimeout(function () {
        var bitir = o._kok; o._kp = o._kok = null; temizle(o);
        Promise.resolve(cfg.ayarKaydet(o)).then(function () { durumYaz(o, 'Bu siparişe kaydedildi'); }, function (e) { durumYaz(o, 'Kaydedilemedi: ' + e.message, true); }).then(bitir);
      }, hemen ? 0 : 600);
    }
    function hemenKaydet() { liste.forEach(function (o) { if (o._kp) kaydet(o, true); }); return bekleyen; }
    function yansit(o) { boyaAyar(o); cizGecikmeli(o); kaydet(o); }

    /* ---------- değişiklikler ---------- */
    function ata(o, k, f, v) { // f: pt|ls|dx|dy|lh; v mutlak (şablon bölgesinde fark, ek yazıda değer)
      var e = ekBul(o, k);
      if (e) { var al = EK_ALAN[f]; if (!al) return; e[al] = yuvarla(sinirla(v, EK_SINIR[al]), 2); return; }
      var a = z(o, k); v = yuvarla(sinirla(v, SINIR[f]), 3);
      if (f === 'pt') { var b = bolge(o, k); if (b && b.pt + v < 3) v = yuvarla(3 - b.pt, 3); }
      if (Math.abs(v) < 1e-9) delete a[f]; else a[f] = v;
    }
    function degistir(o, k, f, fark, grup) {
      gecmisKaydet(o, grup || ('adim-' + k + f)); o.secili = k; o.seciliElle = true; o.cerceveYok = false;
      ata(o, k, f, deger(o, k, f) + fark); yansit(o);
    }
    function hizala(o, eksen) {
      var k = o.secili, q = zonKutu(o, k); if (!q) return;
      var f = eksen === 'x' ? 'dx' : 'dy', fark = (0.5 - (eksen === 'x' ? (q[0] + q[2]) / 2 : (q[1] + q[3]) / 2)) * MM;
      if (Math.abs(fark) < 0.05) { durumYaz(o, 'Zaten ortada'); return; }
      gecmisKaydet(o); ata(o, k, f, deger(o, k, f) + fark); yansit(o); durumYaz(o, (eksen === 'x' ? 'Yatayda' : 'Dikeyde') + ' ortalandı');
    }
    function bosY(o) { // yeni yazı için boş satır (mm)
      var ad = [31, 6, 33.5, 3.5, 18.5];
      for (var i = 0; i < ad.length; i++) { var y = ad[i] / MM, d = 2.2 / MM; if (!(o.kutular || []).some(function (x) { return x.k[1] < y + d && x.k[3] > y - d; })) return ad[i]; }
      return 31;
    }
    function varsayilanFont(o) { var d = bolge(o, 'date') || bolge(o, 'sub'); return (d && d.font) || 'Playfair Display'; }
    function ekle(o, metin, duzenle) {
      var a = ayarHazir(o); if (a.ek.length >= 8) { durumYaz(o, 'En fazla 8 ek yazı eklenebilir', true); return; }
      gecmisKaydet(o);
      var e = { id: yeniId(o), t: String(metin || 'Metin').slice(0, 60), f: varsayilanFont(o), pt: 7, r: 'auto', b: 0, i: 0, ls: 0, x: 0, y: bosY(o) };
      a.ek.push(e); o.secili = 'ek_' + e.id; o.seciliElle = true; o.cerceveYok = false;
      kaydet(o);
      ciz(o).then(function () { boyaAyar(o); if (duzenle) yerindeDuzenle(o, o.secili, null); });
    }
    function cogalt(o) {
      var k = o.secili, e = ekBul(o, k), q = zonKutu(o, k), a = ayarHazir(o); if (!q) return;
      if (a.ek.length >= 8) { durumYaz(o, 'En fazla 8 ek yazı eklenebilir', true); return; }
      var n;
      if (e) n = Object.assign({}, e, { id: yeniId(o), y: yuvarla(Math.min(37, (+e.y || 0) + 3), 1) });
      else {
        var b = bolge(o, k); if (!b) return;
        var t = (o.kutular || []).filter(function (x) { return x.zon === k; }).sort(function (p, r) { return p.k[1] - r.k[1] || p.k[0] - r.k[0]; }).map(function (x) { return x.t; }).join(' ');
        n = { id: yeniId(o), t: t.slice(0, 60), f: b.font || varsayilanFont(o), pt: yuvarla(ptGor(o, k) * ((o.olcek || {})[k] || 1), 1), r: 'auto', b: b.b ? 1 : 0, i: 0, ls: 0,
          x: yuvarla(((q[0] + q[2]) / 2 - 0.5) * MM, 1), y: yuvarla(Math.min(37, ((q[1] + q[3]) / 2) * MM + 3), 1) };
      }
      gecmisKaydet(o); a.ek.push(n); o.secili = 'ek_' + n.id; o.seciliElle = true; o.cerceveYok = false; kaydet(o);
      ciz(o).then(function () { boyaAyar(o); }); durumYaz(o, 'Çoğaltıldı (3 mm aşağıda)');
    }
    function sil(o) {
      var k = o.secili, e = ekBul(o, k), b = bolge(o, k);
      if (e) { gecmisKaydet(o); var a = ayarHazir(o); a.ek = a.ek.filter(function (x) { return x !== e; }); o.secili = null; o.seciliElle = false; o.cerceveYok = true; yansit(o); durumYaz(o, 'Yazı silindi (Ctrl+Z ile geri alınır)'); return; }
      if (b && b.sabit && !b.gizli) { gecmisKaydet(o); z(o, k).gizle = 1; o.cerceveYok = true; yansit(o); durumYaz(o, 'Bu şablon yazısı bu siparişte basılmayacak'); return; }
      durumYaz(o, 'İsim ve tarih alanları silinemez; metni sağdaki alandan düzeltin.', true);
    }

    /* ---------- yerinde düzenleme (çift tıkla / Enter) ---------- */
    function yerindeDuzenle(o, k, hit) {
      var kk = kart(o); if (!kk || !k) return; var sahne = kk.querySelector('.od-sahne'), e = ekBul(o, k), b = bolge(o, k), q = zonKutu(o, k);
      var m = metinMap(o), alanlar = null;
      if (e) alanlar = [{ al: '', ad: 'Metin', v: e.t }];
      else if (k === 'date') alanlar = [{ al: 'tarih', ad: 'Tarih', v: m.tarih }];
      else if (k === 'name1') alanlar = [{ al: 'gelin', ad: 'Gelin', v: m.gelin }];
      else if (k === 'name2') alanlar = [{ al: 'damat', ad: 'Damat', v: m.damat }];
      else if (k === 'names') {
        var sat = (o.kutular || []).filter(function (x) { return x.zon === 'names'; }).sort(function (p, r) { return p.k[1] - r.k[1]; });
        var i = hit ? sat.indexOf(hit) : -1, ust = sat.length === 3;
        if (ust && i === 0) alanlar = [{ al: 'gelin', ad: 'Gelin', v: m.gelin }];
        else if (ust && i === 2) alanlar = [{ al: 'damat', ad: 'Damat', v: m.damat }];
        else alanlar = [{ al: 'gelin', ad: 'Gelin', v: m.gelin }, { al: 'damat', ad: 'Damat', v: m.damat }];
      } else if (b && b.sabit) { durumYaz(o, 'Şablonun sabit yazısı burada değişmez: “Bu siparişte basma” deyip + Metin ile yenisini ekleyin.'); return; }
      else { durumYaz(o, 'Baş harfler isimden gelir; ismi sağdaki alandan düzeltin.'); return; }
      alanlar = alanlar.filter(function (x) { return x.al === '' || Object.prototype.hasOwnProperty.call(m, x.al); });
      if (!alanlar.length) { durumYaz(o, 'Bu yazının metni burada düzenlenemiyor.'); return; }
      var eski = sahne.querySelector('.od-yerinde'); if (eski) eski.remove();
      var d = document.createElement('div'); d.className = 'od-yerinde';
      q = q || [0.2, 0.45, 0.8, 0.55];
      var gen = Math.max(0.62, q[2] - q[0]); d.style.left = pct(Math.max(0, Math.min((q[0] + q[2]) / 2 - gen / 2, 1 - gen))); d.style.width = pct(gen);
      if (q[3] < 0.62) d.style.top = pct(q[3] + 0.01); else d.style.bottom = pct(1 - q[1] + 0.01);
      d.innerHTML = alanlar.map(function (x, j) { return '<label><span>' + esc(x.ad) + '</span><input type="text" maxlength="60" autocomplete="off" spellcheck="false" data-j="' + j + '" value="' + esc(x.v || '') + '"></label>'; }).join('') +
        '<small>Enter kaydet · Esc vazgeç</small>';
      sahne.appendChild(d); var ilk = d.querySelector('input'); ilk.focus(); ilk.select();
      var bitti = false;
      function kapat(kayit) {
        if (bitti) return; bitti = true;
        var yeni = Array.prototype.map.call(d.querySelectorAll('input'), function (x) { return x.value.trim(); }); d.remove(); sahne.focus({ preventScroll: true });
        if (!kayit) return;
        var deg = alanlar.map(function (x, j) { return { x: x, v: yeni[j] }; }).filter(function (y) { return y.v !== String(y.x.v || '').trim(); });
        if (!deg.length) return;
        if (e) { if (!deg[0].v) { sil(o); return; } gecmisKaydet(o); e.t = deg[0].v; yansit(o); return; }
        gecmisKaydet(o); durumYaz(o, 'Metin kaydediliyor…');
        var p = deg.reduce(function (pr, y) { return pr.then(function () { return cfg.metinKaydet(o, y.x.al, y.v); }); }, Promise.resolve())
          .then(function () { metinYenile(o); durumYaz(o, 'Metin düzeltildi (orijinal korunur)'); return ciz(o); }, function (er) { durumYaz(o, er.message, true); });
        bekleyen = Promise.all([bekleyen, p]);
      }
      d.addEventListener('keydown', function (ev) { ev.stopPropagation(); if (ev.key === 'Enter') { ev.preventDefault(); kapat(true); } else if (ev.key === 'Escape') { ev.preventDefault(); kapat(false); } });
      d.addEventListener('focusout', function () { setTimeout(function () { if (!d.contains(document.activeElement)) kapat(true); }, 0); });
      d.addEventListener('pointerdown', function (ev) { ev.stopPropagation(); });
    }

    /* ---------- tuval: seç / taşı / büyüt / kılavuz ---------- */
    function nokta(sahne, ev, r) { r = r || sahne.getBoundingClientRect(); return { x: (ev.clientX - r.left) / r.width, y: (ev.clientY - r.top) / r.height, w: r.width }; }
    function isabet(o, p, pad) { // içine düşülen en küçük kutu kazanır
      var en = null, enA = 9, satir = null;
      secilebilir(o).forEach(function (k) {
        var q = zonKutu(o, k); if (!q || p.x < q[0] - pad || p.x > q[2] + pad || p.y < q[1] - pad || p.y > q[3] + pad) return;
        var a = (q[2] - q[0]) * (q[3] - q[1]); if (a < enA) { enA = a; en = k; }
      });
      if (en) (o.kutular || []).forEach(function (x) { if (!satir && x.zon === en && p.y >= x.k[1] - pad && p.y <= x.k[3] + pad) satir = x; });
      return en ? { k: en, satir: satir } : null;
    }
    function kilavuzCiz(kk, cizgi) {
      kk.querySelector('.od-kilavuz').innerHTML = (cizgi || []).map(function (c) {
        return '<i class="od-kl od-kl--' + c.e + (c.orta ? ' od-kl--orta' : '') + '" style="' + (c.e === 'x' ? 'left:' : 'top:') + pct(c.v) + '"></i>';
      }).join('');
    }
    function miknatis(o, q, d, esik) { // q: başlangıç kutusu, d: {x,y} öteleme -> mıknatıslı öteleme + kılavuz çizgileri
      var cx = [{ v: 0.5, orta: 1 }], cy = [{ v: 0.5, orta: 1 }];
      secilebilir(o).forEach(function (k) { if (k === o._surukle.k) return; var r = zonKutu(o, k); if (!r) return;
        cx.push({ v: r[0] }, { v: (r[0] + r[2]) / 2 }, { v: r[2] }); cy.push({ v: r[1] }, { v: (r[1] + r[3]) / 2 }, { v: r[3] }); });
      var cizgi = [], son = { x: d.x, y: d.y };
      [['x', cx, [q[0], (q[0] + q[2]) / 2, q[2]]], ['y', cy, [q[1], (q[1] + q[3]) / 2, q[3]]]].forEach(function (t) {
        var en = null;
        t[1].forEach(function (c) { t[2].forEach(function (kn) {
          var f = c.v - (kn + d[t[0]]), af = Math.abs(f);
          if (af <= esik && (!en || af < en.af - 1e-6 || (Math.abs(af - en.af) <= 1e-6 && c.orta))) en = { f: f, af: af, c: c };
        }); });
        if (en) { son[t[0]] = d[t[0]] + en.f; cizgi.push({ e: t[0], v: en.c.v, orta: en.c.orta }); }
      });
      return { d: son, cizgi: cizgi };
    }
    function dokun(o, kk, ev) {
      var sahne = kk.querySelector('.od-sahne'), p = nokta(sahne, ev), tut = ev.target.closest('[data-od-tut]');
      menuKapat(kk);
      if (tut && o.secili) { surukleBasla(o, kk, sahne, ev, p, o.secili, tut.dataset.odTut); return; }
      var h = isabet(o, p, 6 / p.w);
      if (!h && o.secili && !o.cerceveYok) { var q = zonKutu(o, o.secili); if (q && p.x >= q[0] && p.x <= q[2] && p.y >= q[1] && p.y <= q[3]) h = { k: o.secili, satir: null }; }
      if (!h) { o.cerceveYok = true; cerceve(o); return; }
      var simdi = Date.now(), cift = o._sonDokun && o._sonDokun.k === h.k && simdi - o._sonDokun.t < 400;
      o._sonDokun = { k: h.k, t: simdi };
      var degisti = o.secili !== h.k || o.cerceveYok; o.secili = h.k; o.seciliElle = true; o.cerceveYok = false;
      if (degisti) boyaAyar(o); else cerceve(o);
      if (cift) { o._sonDokun = null; ev.preventDefault(); yerindeDuzenle(o, h.k, h.satir); return; }
      surukleBasla(o, kk, sahne, ev, p, h.k, null);
    }
    function surukleBasla(o, kk, sahne, ev, p, k, tut) {
      var q = zonKutu(o, k); if (!q) return;
      var e = ekBul(o, k), b = bolge(o, k); if (!e && !b) return;
      if (tut && !e && b.al.indexOf('pt') < 0) return;
      o._surukle = { r: sahne.getBoundingClientRect(), k: k, tut: tut, p0: p, q: q, dx0: deger(o, k, 'dx'), dy0: deger(o, k, 'dy'), pt0: ptGor(o, k), olc0: e ? 1 : ((o.olcek || {})[k] || 1), oynadi: false, pid: ev.pointerId };
      try { sahne.setPointerCapture(ev.pointerId); } catch (x) { /* yok */ }
    }
    function surukle(o, kk, ev) {
      var s = o._surukle; if (!s || ev.pointerId !== s.pid) return;
      var sahne = kk.querySelector('.od-sahne'), p = nokta(sahne, ev, s.r), q = s.q, yeni; // ölçü sürükleme başındaki
      if (!s.oynadi) { if (Math.abs(p.x - s.p0.x) * p.w < 3 && Math.abs(p.y - s.p0.y) * p.w < 3) return; s.oynadi = true; gecmisKaydet(o); kk.classList.add('od-kart--surukle'); }
      if (!s.tut) { // taşı
        var m = ev.altKey ? { d: { x: p.x - s.p0.x, y: p.y - s.p0.y }, cizgi: [] } : miknatis(o, q, { x: p.x - s.p0.x, y: p.y - s.p0.y }, 6 / p.w);
        ata(o, s.k, 'dx', s.dx0 + m.d.x * MM); ata(o, s.k, 'dy', s.dy0 + m.d.y * MM);
        var gx = (deger(o, s.k, 'dx') - s.dx0) / MM, gy = (deger(o, s.k, 'dy') - s.dy0) / MM; // sınırda kalan gerçek öteleme
        yeni = [q[0] + gx, q[1] + gy, q[2] + gx, q[3] + gy];
        kilavuzCiz(kk, m.cizgi);
        durumYaz(o, 'Yatay ' + isaretli(gx * MM, 1) + ' mm · Dikey ' + isaretli(gy * MM, 1) + ' mm' + (m.cizgi.some(function (c) { return c.orta; }) ? ' · ortada' : ''));
      } else { // köşe: oranlı büyüt / küçült (karşı köşe sabit)
        var A = { x: s.tut.indexOf('w') >= 0 ? q[2] : q[0], y: s.tut.indexOf('n') >= 0 ? q[3] : q[1] }, C = { x: s.tut.indexOf('w') >= 0 ? q[0] : q[2], y: s.tut.indexOf('n') >= 0 ? q[1] : q[3] };
        var vx = C.x - A.x, vy = C.y - A.y, l2 = vx * vx + vy * vy || 1e-6, kat = ((p.x - A.x) * vx + (p.y - A.y) * vy) / l2;
        var ek = ekBul(o, s.k), gorPt = s.pt0 * s.olc0;
        kat = Math.max((ek ? 2 : 3) / gorPt, Math.min(6, kat));
        var nPt = yuvarla(gorPt * kat, 1); kat = nPt / gorPt;
        var c0 = { x: (q[0] + q[2]) / 2, y: (q[1] + q[3]) / 2 }, c1 = { x: A.x + (c0.x - A.x) * kat, y: A.y + (c0.y - A.y) * kat };
        if (ek) ek.pt = sinirla(nPt, EK_SINIR.pt);
        else { var b = bolge(o, s.k); if (b.al.indexOf('fit') >= 0 && (kat > 1 || s.olc0 < 0.999)) z(o, s.k).fit = 0; ata(o, s.k, 'pt', nPt - b.pt); }
        ata(o, s.k, 'dx', s.dx0 + (c1.x - c0.x) * MM); ata(o, s.k, 'dy', s.dy0 + (c1.y - c0.y) * MM);
        yeni = [A.x + (q[0] - A.x) * kat, A.y + (q[1] - A.y) * kat, A.x + (q[2] - A.x) * kat, A.y + (q[3] - A.y) * kat];
        yeni = [Math.min(yeni[0], yeni[2]), Math.min(yeni[1], yeni[3]), Math.max(yeni[0], yeni[2]), Math.max(yeni[1], yeni[3])];
        durumYaz(o, 'Punto ' + sayi(nPt, 1) + ' pt');
      }
      cerceve(o, yeni); canliCiz(o);
    }
    function surukleBitir(o, kk, ev) {
      var s = o._surukle; if (!s || (ev && ev.pointerId !== s.pid)) return;
      o._surukle = null; kk.classList.remove('od-kart--surukle'); kilavuzCiz(kk, []);
      if (o._degistiBekle) { o._degistiBekle = false; if (cfg.degisti) cfg.degisti(); }
      if (!s.oynadi) { cerceve(o); return; }
      boyaAyar(o); kaydet(o); clearTimeout(o._ct);
      var son = function () { if (o._ucus) { setTimeout(son, 40); return; } ciz(o); }; son();
    }
    function uzerinde(o, kk, ev) {
      var u = kk.querySelector('.od-uzeri'); if (!u) return;
      var sahne = kk.querySelector('.od-sahne');
      if (ev.pointerType === 'touch' || !o.kutular) { u.hidden = true; return; }
      var p = nokta(sahne, ev), h = isabet(o, p, 4 / p.w), tut = ev.target.closest('[data-od-tut]');
      sahne.style.cursor = tut ? (/nw|se/.test(tut.dataset.odTut) ? 'nwse-resize' : 'nesw-resize') : (h ? 'move' : 'default');
      if (!h || (h.k === o.secili && !o.cerceveYok)) { u.hidden = true; return; }
      u.hidden = false; u.setAttribute('style', kutuStil(zonKutu(o, h.k), 0.008));
    }

    /* ---------- + Metin menüsü ---------- */
    function menuKapat(kk) { var m = kk && kk.querySelector('.od-menu'); if (m && !m.hidden) { m.hidden = true; kk.querySelector('[data-od-ekle]').setAttribute('aria-expanded', 'false'); } }
    function menuAc(o, kk, duzen) {
      var m = kk.querySelector('.od-menu'), l = (cfg.hazir && cfg.hazir.liste()) || [];
      m.innerHTML = duzen ?
        '<p class="od-menu-b">Sık kullanılan yazılar <small>(her satıra bir tane)</small></p><textarea rows="6" data-od-liste-alan aria-label="Sık kullanılan yazılar">' + esc(l.join('\n')) + '</textarea>' +
          '<div class="od-menu-alt"><button type="button" class="dg dg--kucuk dg--sade" data-od-liste-vazgec>Vazgeç</button><button type="button" class="dg dg--kucuk dg--ana" data-od-liste-kaydet>Kaydet</button></div>' :
        '<p class="od-menu-b">Hızlı ekle</p>' + l.map(function (t, i) { return '<button type="button" class="od-menu-o" data-od-hazir="' + i + '">' + esc(t) + '</button>'; }).join('') +
          '<button type="button" class="od-menu-o od-menu-o--bos" data-od-hazir="-1">Boş metin kutusu</button>' +
          (cfg.hazir && cfg.hazir.kaydet ? '<button type="button" class="od-menu-duz" data-od-liste>Listeyi düzenle</button>' : '');
      m.hidden = false; kk.querySelector('[data-od-ekle]').setAttribute('aria-expanded', 'true');
      var f = m.querySelector('textarea, button'); if (f) f.focus();
    }

    function ogeBul(el) { var k = el.closest('[data-od]'); if (!k) return null; var id = k.getAttribute('data-od'); return liste.filter(function (x) { return String(x.id) === id; })[0]; }

    /* ---------- olaylar ---------- */
    dinle(kok, 'pointerdown', function (ev) {
      var sahne = ev.target.closest('.od-sahne'); if (!sahne || ev.button > 0 || ev.target.closest('.od-yerinde')) return;
      var o = ogeBul(sahne); if (!o || o.hata || !o.kutular) return; dokun(o, sahne.closest('[data-od]'), ev);
    });
    dinle(kok, 'pointermove', function (ev) {
      var sahne = ev.target.closest('.od-sahne'); if (!sahne) return; var o = ogeBul(sahne); if (!o) return; var kk = sahne.closest('[data-od]');
      if (o._surukle) surukle(o, kk, ev); else uzerinde(o, kk, ev);
    });
    ['pointerup', 'pointercancel'].forEach(function (t) { dinle(kok, t, function (ev) { var sahne = ev.target.closest('.od-sahne'); if (!sahne) return; var o = ogeBul(sahne); if (o) surukleBitir(o, sahne.closest('[data-od]'), ev); }); });
    dinle(kok, 'pointerout', function (ev) { var sahne = ev.target.closest && ev.target.closest('.od-sahne'); if (sahne && !sahne.contains(ev.relatedTarget)) { var u = sahne.querySelector('.od-uzeri'); if (u) u.hidden = true; } });
    dinle(kok, 'dblclick', function (ev) { if (ev.target.closest('.od-sahne')) ev.preventDefault(); });

    dinle(kok, 'click', function (e) {
      var t = e.target.closest('button'); if (!t || !kok.contains(t)) return; var o = ogeBul(t); if (!o) return; var kk = kart(o);
      if (t.hasAttribute('data-od-buyut')) { kk.classList.toggle('od-kart--buyuk'); return; }
      if (t.hasAttribute('data-od-ekle')) { if (kk.querySelector('.od-menu').hidden) menuAc(o, kk); else menuKapat(kk); return; }
      if (t.dataset.odHazir != null) { var i = +t.dataset.odHazir, l = (cfg.hazir && cfg.hazir.liste()) || []; menuKapat(kk); if (i < 0) ekle(o, 'Metin', true); else ekle(o, l[i]); return; }
      if (t.hasAttribute('data-od-liste')) { menuAc(o, kk, true); return; }
      if (t.hasAttribute('data-od-liste-vazgec')) { menuAc(o, kk); return; }
      if (t.hasAttribute('data-od-liste-kaydet')) {
        var yeni = kk.querySelector('[data-od-liste-alan]').value.split('\n').map(function (x) { return x.trim(); }).filter(Boolean);
        t.disabled = true; Promise.resolve(cfg.hazir.kaydet(yeni)).then(function () { menuAc(o, kk); durumYaz(o, 'Liste kaydedildi (bütün siparişlerde geçerli)'); }, function (er) { t.disabled = false; durumYaz(o, er.message, true); });
        return;
      }
      if (t.hasAttribute('data-od-geri')) { geriAl(o); return; }
      if (t.hasAttribute('data-od-ileri')) { ileriAl(o); return; }
      if (t.dataset.odHizala) { hizala(o, t.dataset.odHizala); return; }
      if (t.hasAttribute('data-od-cogalt')) { cogalt(o); return; }
      if (t.hasAttribute('data-od-sil')) { sil(o); return; }
      if (t.hasAttribute('data-od-geri-getir')) { gecmisKaydet(o); delete z(o, o.secili).gizle; yansit(o); return; }
      if (t.dataset.odSec) { o.secili = t.dataset.odSec; o.seciliElle = true; o.cerceveYok = false; boyaAyar(o); return; }
      if (t.dataset.odF) { var f = t.dataset.odF; degistir(o, o.secili, f, (+t.dataset.odY) * OZ[f].adim); return; }
      if (t.dataset.odRenk) { var e1 = ekBul(o, o.secili); if (!e1) return; gecmisKaydet(o); e1.r = t.dataset.odRenk; yansit(o); return; }
      if (t.dataset.odStil) { var e2 = ekBul(o, o.secili); if (!e2) return; gecmisKaydet(o); e2[t.dataset.odStil] = e2[t.dataset.odStil] ? 0 : 1; yansit(o); return; }
      if (t.hasAttribute('data-od-sifirla')) { gecmisKaydet(o); if (o.ayar && o.ayar.z) delete o.ayar.z[o.secili]; yansit(o); return; }
      if (t.hasAttribute('data-od-hepsi')) { gecmisKaydet(o); o.ayar = { z: {}, ek: [] }; o.secili = null; o.seciliElle = false; yansit(o); return; }
      if (t.dataset.odDuzelt != null) {
        var d = (o.sorunlar || [])[+t.dataset.odDuzelt]; if (!d || !d.duzelt) return; var dz = d.duzelt; gecmisKaydet(o);
        ['pt', 'ls', 'dx', 'dy', 'lh'].forEach(function (g) { if (dz[g]) ata(o, dz.zon, g, deger(o, dz.zon, g) + dz[g]); });
        if (!ekBul(o, dz.zon)) { var a = z(o, dz.zon); if (dz.fit === 1) delete a.fit; else if (dz.fit === 0) a.fit = 0; }
        o.secili = dz.zon; o.seciliElle = true; o.cerceveYok = false; boyaAyar(o); ciz(o); kaydet(o); return;
      }
      if (t.hasAttribute('data-od-sablona')) {
        t.disabled = true; durumYaz(o, 'Şablona yazılıyor…');
        Promise.resolve(cfg.sablonaUygula(o)).then(function (r) { if (r === false) { durumYaz(o, ''); return; } o.gecmis = []; o.ileri = []; dugmeDurum(o); durumYaz(o, 'Şablona uygulandı'); }, function (er) { durumYaz(o, er.message, true); }).then(function () { t.disabled = false; });
      }
    });
    dinle(kok, 'input', function (e) {
      var t = e.target, o = ogeBul(t); if (!o) return;
      if (t.hasAttribute('data-od-ekmetin')) { var en = ekBul(o, o.secili); if (!en || !t.value.trim()) return; gecmisKaydet(o, 'ekmetin-' + en.id); en.t = t.value.trim().slice(0, 60); cizGecikmeli(o); kaydet(o); }
    });
    dinle(kok, 'change', function (e) {
      var t = e.target, o = ogeBul(t); if (!o) return;
      if (t.hasAttribute('data-od-fit')) { gecmisKaydet(o); var a = z(o, o.secili); if (t.checked) delete a.fit; else a.fit = 0; yansit(o); return; }
      if (t.hasAttribute('data-od-ekmetin')) { boyaAyar(o); return; }
      if (t.hasAttribute('data-od-ekfont')) { var e1 = ekBul(o, o.secili); if (!e1) return; gecmisKaydet(o); e1.f = t.value; yansit(o); return; }
      if (t.hasAttribute('data-od-renkoz')) { var e2 = ekBul(o, o.secili); if (!e2) return; gecmisKaydet(o); e2.r = t.value.toLowerCase(); yansit(o); return; }
      if (t.dataset.odMetin) {
        var alan = t.dataset.odMetin, eski = (o.metinler || []).filter(function (m) { return m.alan === alan; })[0];
        if (eski && eski.deger === t.value.trim()) return;
        gecmisKaydet(o); t.disabled = true; durumYaz(o, 'Metin kaydediliyor…');
        var p = Promise.resolve(cfg.metinKaydet(o, alan, t.value)).then(function () {
          metinYenile(o); durumYaz(o, 'Metin düzeltildi (orijinal korunur)'); return ciz(o);
        }, function (e2) { t.disabled = false; durumYaz(o, e2.message, true); });
        bekleyen = Promise.all([bekleyen, p]);
      }
    });
    dinle(kok, 'keydown', function (e) {
      if (!e.target.closest) return; var kk = e.target.closest('[data-od]'); if (!kk) return; var o = ogeBul(kk); if (!o || o.hata) return;
      var yazi = /INPUT|SELECT|TEXTAREA/.test(e.target.tagName), ctrl = e.ctrlKey || e.metaKey, tus = (e.key || '').toLowerCase();
      var menu = kk.querySelector('.od-menu');
      if (e.key === 'Escape' && menu && !menu.hidden) { e.preventDefault(); menuKapat(kk); kk.querySelector('[data-od-ekle]').focus(); return; }
      if (yazi) return;
      if (ctrl && (tus === 'z' || tus === 'y')) { e.preventDefault(); if (tus === 'y' || e.shiftKey) ileriAl(o); else geriAl(o); return; }
      var sahne = e.target.closest('.od-sahne'), ay = e.target.closest('.od-ayar'); if (!sahne && !ay) return;
      if (!o.secili) return;
      if (ctrl && tus === 'd') { e.preventDefault(); cogalt(o); return; }
      if (sahne && (e.key === 'Delete' || e.key === 'Backspace')) { e.preventDefault(); sil(o); return; }
      if (sahne && e.key === 'Escape') { o.cerceveYok = true; cerceve(o); return; }
      if (sahne && e.key === 'Enter') { e.preventDefault(); yerindeDuzenle(o, o.secili, null); return; }
      var adim = e.shiftKey ? 0.1 : 0.5, b = bolge(o, o.secili), ek = ekBul(o, o.secili); if (!b) return;
      var m = { ArrowLeft: ['dx', -adim], ArrowRight: ['dx', adim], ArrowUp: ['dy', -adim], ArrowDown: ['dy', adim], '+': ['pt', 0.5], '=': ['pt', 0.5], '-': ['pt', -0.5] }[e.key];
      if (!m || (!ek && b.al.indexOf(m[0]) < 0)) return; e.preventDefault(); degistir(o, o.secili, m[0], m[1], 'tus-' + o.secili);
    });
    dinle(document, 'pointerdown', function (ev) {
      if (!kok.isConnected) return;
      kok.querySelectorAll('.od-menu:not([hidden])').forEach(function (m) { if (!m.parentNode.contains(ev.target)) menuKapat(m.closest('[data-od]')); });
    });

    return {
      ekle: function (o) { ayarHazir(o); o.gecmis = []; o.ileri = []; liste.push(o); kok.insertAdjacentHTML('beforeend', kartHtml(o)); return o.hata ? Promise.resolve() : ciz(o); },
      ogeler: function () { return liste.slice(); },
      sorunlu: function () { return liste.filter(function (o) { return !o.hata && (o.sorunlar || []).length; }); },
      hataVar: hataVar,
      kart: kart,
      bekleyen: hemenKaydet,
      yenidenCiz: function (f) { return Promise.all(liste.filter(function (o) { return !o.hata && (!f || f(o)); }).map(ciz)); },
      boya: boyaAyar,
      kaydet: kaydet,
      temizle: function () { liste = []; kok.innerHTML = ''; bekleyen = Promise.resolve(); }
    };
  };
})();
