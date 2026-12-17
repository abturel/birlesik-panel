/* Önizleme + düzeltme: tuval düzenleyici (17.12.2026; tuval 18.12.2026; çoklu seçim, grup, döndürme, büyük tuval 19.12.2026 — Ahmet "Canva gibi").
   Çizimi çağıran taraf yapar (etiket: Etiket Sistemi'nin kendi drawTpl'i); burada yalnız seçim çerçevesi, tutamaçlar, kılavuzlar, ölçü
   etiketleri ve cetvel ekrana çizilir. Her değişiklik bir AYAR olarak (şablona göre fark + ek yazılar) kaydedilir ve resim aynı kodla
   yeniden çizilir: ekranda görünen = PDF. Folyo çıktıları da aynı bağdaştırıcıyla kullanabilsin diye içerikten bağımsızdır.

   var iz = kyOnizDuzelt(kok, {
     mmEn: 37,
     ciz(oge) -> Promise<{resim, sorunlar, bolgeler:[{k, ad, al, pt, font, b, sabit, gizli, ek, rot, sx}], kutular:[{zon, t, k:[x0,y0,x1,y1] 0-1}],
                          olcek:{zon: oran}, fontlar:[ad], gruplar:[[bolge]]}>,      // oge.boyut: istenen resim genişliği (px)
     ayarKaydet(oge) -> Promise,   // oge.ayar = {z:{bolge:{pt,ls,dx,dy,lh,fit,gizle,rot,sx}}, ek:[{id,t,f,pt,r,b,i,ls,x,y,rot,sx}], g:[[bolge]], kilit:[bolge]}
     metinKaydet(oge, alan, deger) -> Promise, sablonaUygula(oge) -> Promise,
     hazir: { liste(), kaydet([metin]) }, renkler: [{ad, r}], ekHtml(oge), degisti(),
     kayitMetni, hataSon   // isteğe bağlı: 'Bu satıra kaydedildi', 'bu satır baskıya girmez.' (Etiket Stüdyosu Toplu Liste)
   });
   Gruplar: ayar.g yoksa şablonun grupları (gruplar) geçerli; ayar.g = [] "bu siparişte grup yok" demektir.
   Kısayollar yardım kutusunda (?) ve aşağıdaki keydown'da. */
(function () {
  'use strict';
  var OZ = {
    pt: { ad: 'Punto', birim: 'pt', adim: 0.5, ond: 1, eksi: '−', arti: '+' },
    ls: { ad: 'Harf aralığı', birim: 'mm', adim: 0.1, ond: 1, eksi: '−', arti: '+' },
    dx: { ad: 'Yatay', birim: 'mm', adim: 0.5, ond: 1, eksi: '←', arti: '→', eksiAd: 'sola', artiAd: 'sağa' },
    dy: { ad: 'Dikey', birim: 'mm', adim: 0.5, ond: 1, eksi: '↑', arti: '↓', eksiAd: 'yukarı', artiAd: 'aşağı' },
    lh: { ad: 'Satır aralığı', birim: '', adim: 0.05, ond: 2, eksi: '−', arti: '+' },
    rot: { ad: 'Döndür', birim: '°', adim: 5, ond: 0, eksi: '↺', arti: '↻', eksiAd: 'sola', artiAd: 'sağa' },
    sx: { ad: 'Genişlik', birim: '%', adim: 0.05, ond: 0, eksi: '−', arti: '+', eksiAd: 'daralt', artiAd: 'genişlet' }
  };
  var SINIR = { pt: [-30, 30], ls: [-3, 5], dx: [-18, 18], dy: [-18, 18], lh: [-1, 1.5], rot: [-180, 180], sx: [0.3, 3] };
  var EK_ALAN = { pt: 'pt', ls: 'ls', dx: 'x', dy: 'y', rot: 'rot', sx: 'sx' }, EK_SINIR = { pt: [2, 60], ls: [-3, 5], x: [-18.5, 18.5], y: [0, 37], rot: [-180, 180], sx: [0.3, 3] };
  var GERCEK = 37 * 96 / 25.4; // 37 mm'nin CSS pikseli (%100)
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function sayi(v, ond) { return (Math.round(v * Math.pow(10, ond)) / Math.pow(10, ond)).toFixed(ond).replace('.', ','); }
  function isaretli(v, ond) { var r = Math.round(v * Math.pow(10, ond)) / Math.pow(10, ond); return (r > 0 ? '+' : (r < 0 ? '−' : '')) + sayi(Math.abs(r), ond); }
  function yuvarla(v, n) { var k = Math.pow(10, n == null ? 2 : n); return Math.round(v * k) / k; }
  function sinirla(v, s) { return Math.max(s[0], Math.min(s[1], v)); }
  function pct(v) { return (v * 100).toFixed(3) + '%'; }
  function aci(v) { v = ((v % 360) + 360) % 360; return v > 180 ? v - 360 : v; }
  function tekil(l) { var g = {}; return l.filter(function (k) { if (g[k]) return false; g[k] = 1; return true; }); }
  function birles(a, b) { return a ? [Math.min(a[0], b[0]), Math.min(a[1], b[1]), Math.max(a[2], b[2]), Math.max(a[3], b[3])] : b.slice(); }
  var KISAYOL = [
    ['Tıkla', 'seç'], ['Shift / Ctrl + tıkla', 'seçime ekle / çıkar'], ['Boş alanda sürükle', 'alan seçimi'], ['Sürükle', 'taşı'],
    ['Shift + sürükle', 'yalnız yatay / dikey'], ['Alt + sürükle', 'kopyasını taşı'], ['Alt basılı', 'mıknatıs kapalı'],
    ['Köşe tutamacı', 'oranlı büyüt'], ['Alt + köşe', 'merkez sabit'], ['Shift + köşe', 'oran kilidi açık (en / boy ayrı)'],
    ['Üstteki yuvarlak', 'döndür (Shift: 15°)'], ['Çift tıkla / Enter', 'metni düzenle'], ['Sağ tık', 'menü'],
    ['Oklar', '0,5 mm kaydır (Shift 0,1)'], ['+ / −', 'punto'], ['Ctrl+C / Ctrl+V', 'kopyala / yapıştır'], ['Ctrl+X', 'kes'], ['Ctrl+D', 'çoğalt'],
    ['Ctrl+A', 'tümünü seç'], ['Ctrl+G / Ctrl+Shift+G', 'grupla / grubu çöz'], ['Ctrl+] / Ctrl+[', 'öne / arkaya al'], ['Alt+Shift+L', 'kilitle / kilidi aç'],
    ['Delete', 'sil'], ['Ctrl+Z / Ctrl+Y', 'geri / ileri al'], ['Esc', 'seçimi bırak'], ['Ctrl + tekerlek', 'yakınlaştır'], ['?', 'bu kutu']
  ];

  window.kyOnizDuzelt = function (kok, cfg) {
    var liste = [], bekleyen = Promise.resolve(), MM = cfg.mmEn || 37, zoom = 1, pano = null;
    var RENK = cfg.renkler || [{ ad: 'Konsept rengi', r: 'auto' }, { ad: 'Gold', r: '#b0892c' }, { ad: 'Gümüş', r: '#8a8d92' }, { ad: 'Siyah', r: '#1d1d1d' }];
    kok.classList.add('od');
    if (kok._odKaldir) kok._odKaldir(); // aynı kök yeniden kurulursa (pencere her açılışta) eski dinleyiciler kalkar
    var sok = new AbortController(); kok._odKaldir = function () { sok.abort(); };
    function dinle(el, tur, fn, ek) { el.addEventListener(tur, fn, Object.assign({ signal: sok.signal }, ek || {})); }

    /* ---------- model ---------- */
    function ayarHazir(o) { if (!o.ayar || typeof o.ayar !== 'object' || Array.isArray(o.ayar)) o.ayar = {}; if (!o.ayar.z || Array.isArray(o.ayar.z)) o.ayar.z = {}; if (!Array.isArray(o.ayar.ek)) o.ayar.ek = []; return o.ayar; }
    function z(o, k) { var a = ayarHazir(o); return a.z[k] || (a.z[k] = {}); }
    function ekBul(o, k) { if (!k || k.indexOf('ek_') !== 0) return null; var id = k.slice(3); return ayarHazir(o).ek.filter(function (e) { return e.id === id; })[0] || null; }
    function bolge(o, k) { return (o.bolgeler || []).filter(function (x) { return x.k === k; })[0] || null; }
    function var_(o, k) { return k && k.indexOf('ek_') === 0 ? !!ekBul(o, k) : !!bolge(o, k); }
    function deger(o, k, f) {
      var bos = f === 'sx' ? 1 : 0, e = ekBul(o, k); if (e) { var v = e[EK_ALAN[f]]; return v == null || v === '' ? bos : +v; }
      var a = o.ayar && o.ayar.z && o.ayar.z[k]; return a && a[f] != null ? a[f] : bos;
    }
    function ptGor(o, k) { var e = ekBul(o, k); if (e) return +e.pt || 6; var b = bolge(o, k); return b ? (b.pt + deger(o, k, 'pt')) : 0; } // nominal punto
    function rotGor(o, k) { var e = ekBul(o, k); if (e) return +e.rot || 0; var b = bolge(o, k); return aci(((b && b.rot) || 0) + deger(o, k, 'rot')); }
    function sxGor(o, k) { var e = ekBul(o, k); if (e) return +e.sx || 1; var b = bolge(o, k); return ((b && b.sx) || 1) * deger(o, k, 'sx'); }
    function fontGor(o, k) { var e = ekBul(o, k); if (e) return e.f || 'Playfair Display'; var a = o.ayar && o.ayar.z && o.ayar.z[k], b = bolge(o, k); return (a && a.f) || (b && (b.fontS || b.font)) || ''; }
    function fontAta(o, keys, f) { // font değişince otomatik sığdırma yeniden açılır (fit kapatıldıysa)
      keys.forEach(function (k) {
        var e = ekBul(o, k); if (e) { e.f = f; return; }
        var b = bolge(o, k); if (!b || b.gizli) return; var a = z(o, k);
        if (f === (b.fontS || '')) delete a.f; else a.f = f;
        if (b.al.indexOf('fit') >= 0) delete a.fit;
      });
    }
    function fontluMu(o, k) { return !!(ekBul(o, k) || (bolge(o, k) && (bolge(o, k).fontS || bolge(o, k).font))); }
    function uygun(o, k, f) { if (ekBul(o, k)) return !!EK_ALAN[f]; var b = bolge(o, k); return !!b && (f === 'rot' || f === 'sx' || b.al.indexOf(f) >= 0); }
    function temizle(o) {
      var a = ayarHazir(o), zz = a.z;
      Object.keys(zz).forEach(function (k) { Object.keys(zz[k]).forEach(function (f) { if ((zz[k][f] === 0 && f !== 'fit') || (f === 'sx' && zz[k][f] === 1)) delete zz[k][f]; }); if (!Object.keys(zz[k]).length) delete zz[k]; });
      a.ek = a.ek.filter(function (e) { return e && String(e.t || '').trim(); });
      var var2 = function (k) { return k.indexOf('ek_') === 0 ? !!ekBul(o, k) : true; };
      if (Array.isArray(a.g)) a.g = a.g.map(function (g) { return tekil(g.filter(var2)); }).filter(function (g) { return g.length >= 2; });
      if (Array.isArray(a.kilit)) { a.kilit = tekil(a.kilit.filter(var2)); if (!a.kilit.length) delete a.kilit; }
    }
    function yeniId(o) { var id; do { id = Math.random().toString(36).slice(2, 8).replace(/[^a-z0-9]/g, 'x') || 'e1'; } while (ekBul(o, 'ek_' + id)); return id; }
    function zonKutu(o, k) { var b = null; (o.kutular || []).forEach(function (x) { if (x.zon === k) b = birles(b, x.k); }); return b; }
    function kutuBirles(o, keys) { var b = null; keys.forEach(function (k) { var q = zonKutu(o, k); if (q) b = birles(b, q); }); return b; }
    function secilebilir(o) { var g = {}; (o.kutular || []).forEach(function (x) { if (x.zon && var_(o, x.zon)) g[x.zon] = 1; }); return Object.keys(g); }
    function metinMap(o) { var m = {}; (o.metinler || []).forEach(function (x) { m[x.alan] = x.deger; }); return m; }
    function ad(o, k) { var b = bolge(o, k), e = ekBul(o, k); return e ? '“' + e.t + '”' : (b ? b.ad : k); }

    /* gruplar, kilit, seçim */
    function gruplar(o) { var a = ayarHazir(o), g = Array.isArray(a.g) ? a.g : (o.sablonGrup || []); return g.map(function (x) { return tekil(x.filter(function (k) { return var_(o, k); })); }).filter(function (x) { return x.length >= 2; }); }
    function grubu(o, k) { return gruplar(o).filter(function (g) { return g.indexOf(k) >= 0; })[0] || null; }
    function birim(o, k) { return grubu(o, k) || [k]; }
    function birimler(o, keys) { // seçimdeki taşıma birimleri: tamamı seçili grup tek birim
      var gor = {}, out = [];
      keys.forEach(function (k) { if (gor[k]) return; var g = grubu(o, k), u = g && g.every(function (x) { return keys.indexOf(x) >= 0; }) ? g : [k]; u.forEach(function (x) { gor[x] = 1; }); out.push(u); });
      return out;
    }
    function kilitli(o, k) { var a = ayarHazir(o); return Array.isArray(a.kilit) && a.kilit.indexOf(k) >= 0; }
    function secim(o) { o.secim = tekil((o.secim || []).filter(function (k) { return var_(o, k); })); return o.secim; }
    function sec(o, keys, aktif) {
      o.secim = tekil((keys || []).filter(function (k) { return var_(o, k); }));
      if (o.secim.length) { o.secili = aktif && o.secim.indexOf(aktif) >= 0 ? aktif : o.secim[0]; o.seciliElle = true; }
    }
    function secimKilitli(o) { return secim(o).some(function (k) { return kilitli(o, k); }); }

    /* ---------- geçmiş (geri / ileri al) ---------- */
    function anlik(o) { return JSON.stringify({ a: ayarHazir(o), m: metinMap(o) }); }
    function gecmisKaydet(o, grup) { // değişiklikten ÖNCE çağrılır; aynı gruptaki ardışık adımlar (ok tuşu vb.) tek adım
      var t = Date.now(); o.gecmis = o.gecmis || []; o.ileri = [];
      if (grup && o._gGrup === grup && t - o._gZaman < 900) { o._gZaman = t; return; }
      o._gGrup = grup || null; o._gZaman = t; o.gecmis.push(anlik(o)); if (o.gecmis.length > 80) o.gecmis.shift();
      dugmeDurum(o);
    }
    function durumaDon(o, st) {
      st = JSON.parse(st); o.ayar = st.a; ayarHazir(o); o._gGrup = null; secim(o);
      var simdi = metinMap(o), is = Promise.resolve(), metin = false;
      Object.keys(st.m || {}).forEach(function (al) { if (st.m[al] !== simdi[al]) { metin = true; is = is.then(function () { return cfg.metinKaydet(o, al, st.m[al]); }); } });
      boyaAyar(o); kaydet(o);
      if (!metin) { ciz(o); return; }
      var p = is.then(function () { metinYenile(o); return ciz(o); }, function (e) { durumYaz(o, e.message, true); });
      bekleyen = Promise.all([bekleyen, p]);
    }
    function geriAl(o) { if (!(o.gecmis || []).length) return; var ileri = (o.ileri || []).concat([anlik(o)]); durumaDon(o, o.gecmis.pop()); o.ileri = ileri; dugmeDurum(o); durumYaz(o, 'Geri alındı'); }
    function ileriAl(o) { if (!(o.ileri || []).length) return; var ileri = o.ileri.slice(), s = ileri.pop(); o.gecmis.push(anlik(o)); durumaDon(o, s); o.ileri = ileri; dugmeDurum(o); durumYaz(o, 'Yinelendi'); }
    function dugmeDurum(o) {
      var k = kart(o); if (!k) return;
      var g = k.querySelector('[data-od-geri]'), i = k.querySelector('[data-od-ileri]');
      if (g) g.disabled = !(o.gecmis || []).length; if (i) i.disabled = !(o.ileri || []).length;
      var s = secim(o).filter(function (x) { return zonKutu(o, x); }), bl = birimler(o, s), kl = s.some(function (x) { return kilitli(o, x); });
      var dis = function (sel, kapali) { k.querySelectorAll(sel).forEach(function (x) { x.disabled = kapali; }); };
      dis('[data-od-hizala]', !s.length || kl);
      dis('[data-od-hizala="ydag"], [data-od-hizala="ddag"]', bl.length < 3 || kl);
      dis('[data-od-grupla]', bl.length < 2);
      dis('[data-od-coz]', !s.some(function (x) { return grubu(o, x); }));
      dis('.od-hiza [data-od-cogalt], .od-hiza [data-od-kilit]', !s.length);
      dis('.od-hiza [data-od-sil]', !s.length || kl);
      var kb = k.querySelector('.od-hiza [data-od-kilit]'); if (kb) { var hep = s.length && s.every(function (x) { return kilitli(o, x); }); kb.textContent = hep ? 'Kilidi aç' : 'Kilitle'; kb.setAttribute('aria-pressed', hep ? 'true' : 'false'); }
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
    var IKON = { // basit çizgi ikonları (currentColor)
      sol: '<path d="M3 2v12M6 5h7M6 11h4"/>', yorta: '<path d="M8 2v12M4 5h8M5.5 11h5"/>', sag: '<path d="M13 2v12M3 5h7M6 11h4"/>',
      ust: '<path d="M2 3h12M5 6v7M11 6v4"/>', dorta: '<path d="M2 8h12M5 4v8M11 5.5v5"/>', alt: '<path d="M2 13h12M5 3v7M11 6v4"/>',
      ydag: '<path d="M2 3v10M14 3v10M6.5 5v6M9.5 5v6"/>', ddag: '<path d="M3 2h10M3 14h10M5 6.5h6M5 9.5h6"/>'
    };
    function ikon(n) { return '<svg viewBox="0 0 16 16" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true">' + IKON[n] + '</svg>'; }
    function hizaBtn(t, a, b) { return '<button type="button" class="od-ab od-ab--ik" data-od-hizala="' + t + '" title="' + esc(b) + '" aria-label="' + esc(b) + '" disabled>' + ikon(t) + '<span>' + esc(a) + '</span></button>'; }
    function kartHtml(o) {
      return '<article class="od-kart" data-od="' + esc(o.id) + '" id="od-' + esc(o.id) + '">' +
        '<header class="od-bas"><div class="od-ad"><b>' + esc(o.baslik) + '</b><small>' + esc(o.alt || '') + (o.kod ? ' · <span class="od-kod">' + esc(o.kod) + '</span>' : '') + '</small></div>' +
        '<div class="od-ek">' + (cfg.ekHtml ? cfg.ekHtml(o) : '') + '</div></header>' +
        (o.hata ? '<p class="od-hata-yok">' + esc(o.hata) + ' — ' + esc(cfg.hataSon || 'bu sipariş baskıya girmez.') + '</p>' :
        '<div class="od-ust" role="toolbar" aria-label="Tuval araçları">' +
          '<span class="od-ekle-k"><button type="button" class="od-ab od-ab--ana" data-od-ekle aria-haspopup="true" aria-expanded="false">+ Metin</button><div class="od-menu" hidden></div></span>' +
          '<button type="button" class="od-ab" data-od-geri title="Geri al (Ctrl+Z)" aria-label="Geri al" disabled>↶</button>' +
          '<button type="button" class="od-ab" data-od-ileri title="İleri al (Ctrl+Y)" aria-label="İleri al" disabled>↷</button>' +
          '<span class="od-ust-sec" aria-live="polite"></span>' +
          '<span class="od-zoom" role="group" aria-label="Yakınlaştırma"><button type="button" class="od-ab" data-od-zoom="-1" title="Uzaklaştır (Ctrl + tekerlek)" aria-label="Uzaklaştır">−</button>' +
            '<output class="od-zoom-y" title="Gerçek ölçüye göre">%</output><button type="button" class="od-ab" data-od-zoom="1" title="Yakınlaştır (Ctrl + tekerlek)" aria-label="Yakınlaştır">+</button>' +
            '<button type="button" class="od-ab" data-od-zoom="0" title="Etiketi alana sığdır">Sığdır</button></span>' +
          '<span class="od-yardim-k"><button type="button" class="od-ab" data-od-yardim aria-expanded="false" title="Kısayollar" aria-label="Kısayollar">?</button>' +
            '<div class="od-yardim" hidden><p class="od-menu-b">Kısayollar</p><dl>' + KISAYOL.map(function (x) { return '<dt>' + esc(x[0]) + '</dt><dd>' + esc(x[1]) + '</dd>'; }).join('') + '</dl></div></span>' +
        '</div>' +
        '<div class="od-gorunum"><div class="od-sahne-k"><div class="od-cetvel od-cetvel--x" aria-hidden="true">' + cetvelHtml.x + '<span class="od-cb" hidden></span></div>' +
          '<div class="od-cetvel od-cetvel--y" aria-hidden="true">' + cetvelHtml.y + '<span class="od-cb" hidden></span></div>' +
          '<div class="od-sahne od-resim" tabindex="0" role="application" aria-label="' + esc(o.baslik) + ' etiketi: yazıya tıklayıp seçin ve sürükleyin; Shift ile çoklu seçim; çift tıklayınca yazı düzenlenir; kısayollar için ?">' +
            '<img alt="" draggable="false" hidden><span class="od-yukleniyor">Çiziliyor…</span><i class="od-pay" aria-hidden="true"></i>' +
            '<div class="od-kutular" aria-hidden="true"></div><i class="od-uzeri" hidden></i><div class="od-uyeler" aria-hidden="true"></div><div class="od-kilavuz" aria-hidden="true"></div>' +
            '<i class="od-alan" hidden></i>' +
            '<div class="od-secim" hidden><i class="od-don-cubuk"></i><i class="od-tut od-tut--don" data-od-tut="rot" title="Döndür (Shift: 15°)"></i>' +
              '<i class="od-tut" data-od-tut="nw"></i><i class="od-tut" data-od-tut="ne"></i><i class="od-tut" data-od-tut="sw"></i><i class="od-tut" data-od-tut="se"></i><span class="od-kilit-r">Kilitli</span></div>' +
            '<span class="od-olcu" hidden></span>' +
          '</div></div></div>' +
        '<p class="od-durum" aria-live="polite"></p>' +
        '<div class="od-hiza" role="toolbar" aria-label="Hizalama ve düzen">' +
          hizaBtn('sol', 'Sola', 'Sola hizala') + hizaBtn('yorta', 'Ortala', 'Yatayda ortala (çoklu seçimde bütün seçim etiketin ortasına)') + hizaBtn('sag', 'Sağa', 'Sağa hizala') +
          '<i class="od-ayrac"></i>' + hizaBtn('ust', 'Üste', 'Üste hizala') + hizaBtn('dorta', 'Ortala', 'Dikeyde ortala (çoklu seçimde bütün seçim etiketin ortasına)') + hizaBtn('alt', 'Alta', 'Alta hizala') +
          '<i class="od-ayrac"></i>' + hizaBtn('ydag', 'Yatay dağıt', 'Yatayda araları eşit dağıt (en az 3 öğe)') + hizaBtn('ddag', 'Dikey dağıt', 'Dikeyde araları eşit dağıt (en az 3 öğe)') +
          '<i class="od-ayrac"></i><button type="button" class="od-ab" data-od-grupla title="Grupla (Ctrl+G)" disabled>Grupla</button>' +
          '<button type="button" class="od-ab" data-od-coz title="Grubu çöz (Ctrl+Shift+G)" disabled>Grubu çöz</button>' +
          '<button type="button" class="od-ab" data-od-cogalt title="Çoğalt (Ctrl+D)" disabled>Çoğalt</button>' +
          '<button type="button" class="od-ab" data-od-kilit title="Kilitle / kilidi aç (Alt+Shift+L)" aria-pressed="false" disabled>Kilitle</button>' +
          '<button type="button" class="od-ab" data-od-sil title="Sil (Delete)" disabled>Sil</button>' +
        '</div>' +
        '<div class="od-alt"><ul class="od-sorun"></ul><div class="od-metin"></div><div class="od-ayar" tabindex="0" aria-label="Seçili yazının ayarları: ok tuşları 0,5 mm kaydırır, + / − punto"></div></div>' +
        '<div class="od-sagmenu" role="menu" hidden></div><div class="od-fontsec" hidden></div>') +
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

    function adimHtml(f, goster, ad, hepsi) {
      var oz = OZ[f];
      return '<div class="od-satir"><span class="od-et">' + (ad || oz.ad) + '</span><button type="button" class="od-adim" data-od-f="' + f + '" data-od-y="-1"' + (hepsi ? ' data-od-hepsi' : '') + ' aria-label="' + oz.ad + ' ' + (oz.eksiAd || 'azalt') + '">' + oz.eksi + '</button>' +
        '<output>' + goster + '</output><button type="button" class="od-adim" data-od-f="' + f + '" data-od-y="1"' + (hepsi ? ' data-od-hepsi' : '') + ' aria-label="' + oz.ad + ' ' + (oz.artiAd || 'artır') + '">' + oz.arti + '</button></div>';
    }
    function fontBtnHtml(o, keys, alt) {
      keys = keys.filter(function (k) { return fontluMu(o, k); }); if (!keys.length) return '';
      var f = tekil(keys.map(function (k) { return fontGor(o, k); })), ad2 = f.length === 1 ? f[0] : 'Karışık fontlar';
      return '<button type="button" class="od-font-b" data-od-fontac="' + (alt ? 'alt' : 'ust') + '" aria-haspopup="listbox" title="Font seç (önizlemeli)"' + (f.length === 1 ? ' style="font-family:\'' + esc(ad2).replace(/'/g, '') + '\', serif"' : '') + '><span>' + esc(ad2) + '</span><i aria-hidden="true">▾</i></button>';
    }
    function ekStilHtml(o, e, kisa) {
      return (kisa ? '' : fontBtnHtml(o, ['ek_' + e.id], true)) +
        '<button type="button" class="od-stil' + (e.b ? ' on' : '') + '" data-od-stil="b" aria-pressed="' + !!e.b + '" title="Kalın" aria-label="Kalın"><b>K</b></button>' +
        '<button type="button" class="od-stil' + (e.i ? ' on' : '') + '" data-od-stil="i" aria-pressed="' + !!e.i + '" title="İtalik" aria-label="İtalik"><i>İ</i></button>';
    }
    function ustHtml(o) { // tuvalin üstündeki ince araç çubuğu: seçili öğenin hızlı ayarları
      var s = secim(o);
      if (!s.length) return '<span class="od-ust-ipucu">Yazıya tıklayın · Shift ile çoklu seçim · boş alanda sürükleyip alan seçin</span>';
      var e = s.length === 1 ? ekBul(o, s[0]) : null, pt = s.length === 1 ? sayi(ptGor(o, s[0]), 1) + ' pt' : s.length + ' öğe';
      return '<b class="od-ust-ad">' + esc(s.length === 1 ? ad(o, s[0]) : s.length + ' öğe seçili') + (s.some(function (k) { return kilitli(o, k); }) ? ' · kilitli' : '') + '</b>' +
        '<span class="od-ust-pt" role="group" aria-label="Punto"><button type="button" class="od-ab" data-od-f="pt" data-od-y="-1" data-od-hepsi aria-label="Punto azalt">−</button><output>' + pt + '</output>' +
        '<button type="button" class="od-ab" data-od-f="pt" data-od-y="1" data-od-hepsi aria-label="Punto artır">+</button></span>' + fontBtnHtml(o, s) + (e ? ekStilHtml(o, e, true) : '');
    }
    function ayarHtml(o) {
      var b = o.bolgeler || []; if (!b.length) return '';
      var vr = function (k) { return b.some(function (x) { return x.k === k; }); };
      if (!o.seciliElle) { // kullanıcı seçmediyse: sorunlu satır, yoksa isimler, yoksa ilk satır
        var sz = (o.sorunlar || []).filter(function (x) { return x.zon && vr(x.zon); }).sort(function (x, y) { return (x.d === 'hata' ? 0 : 1) - (y.d === 'hata' ? 0 : 1); })[0];
        o.secili = sz ? sz.zon : (vr(o.secili) ? o.secili : (vr('names') ? 'names' : b[0].k));
      } else if (!vr(o.secili)) o.secili = b[0].k;
      var s = secim(o), cok = s.length > 1;
      var h = '<div class="od-satirlar" role="tablist" aria-label="Yazı">' + b.map(function (x) {
        var ayarli = !x.ek && o.ayar && o.ayar.z && o.ayar.z[x.k] && Object.keys(o.ayar.z[x.k]).length, on = cok ? s.indexOf(x.k) >= 0 : x.k === o.secili;
        return '<button type="button" role="tab" class="od-hap' + (on ? ' on' : '') + (x.gizli ? ' od-hap--gizli' : '') + (x.ek ? ' od-hap--ek' : '') + (grubu(o, x.k) ? ' od-hap--grup' : '') + '" aria-selected="' + on + '" data-od-sec="' + esc(x.k) + '" title="Shift ile seçime ekle">' +
          esc(x.ad) + (x.gizli ? ' (basılmıyor)' : '') + (kilitli(o, x.k) ? ' 🔒' : '') + (ayarli ? ' •' : '') + '</button>';
      }).join('') + '</div>';
      if (cok) {
        return h + '<p class="od-coklu">' + s.length + ' öğe seçili' + (birimler(o, s).length === 1 ? ' (grup)' : '') + ': birlikte taşınır; aşağıdaki düğmeler hepsine uygulanır.</p><div class="od-kontrol">' +
          adimHtml('pt', 'hepsi', null, 1) + adimHtml('dx', 'birlikte', null, 1) + adimHtml('dy', 'birlikte', null, 1) + adimHtml('rot', 'hepsi', null, 1) + '</div>' +
          '<p class="od-ipucu">Tek öğeyi ayarlamak için yukarıdaki adına tıklayın (grup bozulmaz).</p>';
      }
      var sb = bolge(o, o.secili), e = ekBul(o, o.secili);
      if (sb && sb.gizli) return h + '<p class="od-ipucu">Bu şablon yazısı bu siparişte basılmıyor.</p><div class="od-ayar-alt"><button type="button" class="dg dg--kucuk" data-od-geri-getir>Geri getir</button></div>';
      h += '<div class="od-kontrol">';
      var rotSx = adimHtml('rot', sayi(rotGor(o, o.secili), 0) + '°') + adimHtml('sx', sayi(sxGor(o, o.secili) * 100, 0) + '%');
      if (e) {
        h += '<label class="od-genis"><span class="od-et">Metin</span><input type="text" value="' + esc(e.t) + '" data-od-ekmetin maxlength="60" autocomplete="off"></label>';
        h += '<div class="od-genis"><span class="od-et">Font</span>' + ekStilHtml(o, e) + '</div>';
        h += adimHtml('pt', sayi(+e.pt || 6, 1) + ' pt') + adimHtml('ls', isaretli(+e.ls || 0, 1) + ' mm') +
          adimHtml('dx', isaretli(+e.x || 0, 1) + ' mm', 'Yatay (ortaya göre)') + adimHtml('dy', sayi(+e.y || 0, 1) + ' mm', 'Dikey (üstten)') + rotSx;
        h += '<div class="od-genis od-renkler" role="group" aria-label="Renk"><span class="od-et">Renk</span>' + RENK.map(function (r) {
          return '<button type="button" class="od-renk' + ((e.r || 'auto') === r.r ? ' on' : '') + '" data-od-renk="' + esc(r.r) + '" title="' + esc(r.ad) + '" aria-label="' + esc(r.ad) + '" aria-pressed="' + ((e.r || 'auto') === r.r) + '">' +
            (r.r === 'auto' ? '<span class="od-renk-oto">Konsept</span>' : '<i style="background:' + esc(r.r) + '"></i>') + '</button>';
        }).join('') + '<label class="od-renk od-renk--oz' + (e.r && e.r !== 'auto' && !RENK.some(function (r) { return r.r === e.r; }) ? ' on' : '') + '" title="Başka renk"><input type="color" value="' + esc(e.r && e.r !== 'auto' ? e.r : '#1d1d1d') + '" data-od-renkoz aria-label="Başka renk"></label></div>';
      } else if (sb) {
        if (fontluMu(o, sb.k)) h += '<div class="od-genis"><span class="od-et">Font</span>' + fontBtnHtml(o, [sb.k], true) + '</div>';
        sb.al.forEach(function (f) {
          if (f === 'fit') { h += '<label class="od-onay"><input type="checkbox" data-od-fit' + (o.ayar.z[sb.k] && o.ayar.z[sb.k].fit === 0 ? '' : ' checked') + '> Sığdır / otomatik küçült</label>'; return; }
          var v = deger(o, sb.k, f);
          h += adimHtml(f, f === 'pt' ? sayi((sb.pt || 0) + v, 1) + ' pt' + (v ? ' <small>(' + isaretli(v, 1) + ')</small>' : '') : isaretli(v, OZ[f].ond) + (OZ[f].birim ? ' ' + OZ[f].birim : ''));
        });
        h += rotSx;
      }
      h += '</div><div class="od-ayar-alt">' +
        (e ? '<button type="button" class="dg dg--kucuk dg--sade" data-od-cogalt>Çoğalt</button><button type="button" class="dg dg--kucuk dg--sade" data-od-sil>Metni sil</button>' :
          '<button type="button" class="dg dg--kucuk dg--sade" data-od-sifirla>Bu yazıyı sıfırla</button>' + (sb && sb.sabit ? '<button type="button" class="dg dg--kucuk dg--sade" data-od-sil>Bu siparişte basma</button>' : '')) +
        '<button type="button" class="dg dg--kucuk dg--sade" data-od-hepsi-sifirla>Tümünü sıfırla</button>' +
        (cfg.sablonaUygula && o.sablonVar ? '<button type="button" class="dg dg--kucuk" data-od-sablona>Şablona da uygula</button>' : '') + '</div>';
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
      else ustBoya(o);
      if (!o._surukle || o._surukle.tur === 'dondur') cerceve(o);
    }
    function cerceve(o, kutu) {
      var k = kart(o); if (!k || o.hata) return; var sec = k.querySelector('.od-secim'); if (!sec) return;
      var s = secim(o), q = kutu || (s.length ? kutuBirles(o, s) : null), kl = s.some(function (x) { return kilitli(o, x); });
      var bx = k.querySelector('.od-cetvel--x .od-cb'), by = k.querySelector('.od-cetvel--y .od-cb');
      sec.hidden = !q; bx.hidden = by.hidden = !q; k.querySelector('.od-sahne').classList.toggle('od-sahne--secili', !!s.length); sec.classList.toggle('od-secim--kilit', kl); sec.classList.toggle('od-secim--grup', s.length > 1 && birimler(o, s).length === 1);
      if (q) { sec.setAttribute('style', kutuStil(q, 0.008)); bx.style.left = pct(q[0]); bx.style.width = pct(q[2] - q[0]); by.style.top = pct(q[1]); by.style.height = pct(q[3] - q[1]); }
      k.querySelector('.od-uyeler').innerHTML = !kutu && s.length > 1 ? s.map(function (x) { var r = zonKutu(o, x); return r ? '<i class="od-uye" style="' + kutuStil(r, 0.004) + '"></i>' : ''; }).join('') : '';
      dugmeDurum(o);
    }
    function durumYaz(o, t, hata) { var k = kart(o); if (!k) return; var p = k.querySelector('.od-durum'); if (!p) return; p.textContent = t || ''; p.classList.toggle('od-durum--hata', !!hata); }
    function ustBoya(o) {
      var k = kart(o); if (!k || o.hata) return; var u = k.querySelector('.od-ust-sec'); if (!u || u.contains(document.activeElement) && document.activeElement.tagName === 'SELECT') return;
      var ae = document.activeElement, odak = u.contains(ae) && ae.dataset.odY ? ae.dataset.odY : null;
      u.innerHTML = ustHtml(o);
      if (odak) { var b = u.querySelector('[data-od-y="' + odak + '"]'); if (b) b.focus(); }
    }
    function boyaAyar(o) {
      var k = kart(o); if (!k || o.hata) return; var ay = k.querySelector('.od-ayar'), ae = document.activeElement;
      var odak = ay.contains(ae) && ae.hasAttribute('data-od-f') ? ae.getAttribute('data-od-f') + '|' + ae.getAttribute('data-od-y') : null;
      ay.innerHTML = ayarHtml(o); ay.hidden = !ay.innerHTML;
      if (odak) { var b = ay.querySelector('[data-od-f="' + odak.split('|')[0] + '"][data-od-y="' + odak.split('|')[1] + '"]'); (b || ay).focus(); }
      ustBoya(o); cerceve(o);
    }

    /* ---------- yakınlaştırma: tuval alana sığar (Sığdır = %100 alan); + / − / Ctrl+tekerlek ---------- */
    function sigBoy() {
      var g = Array.prototype.filter.call(kok.querySelectorAll('.od-gorunum'), function (x) { return x.clientWidth > 0; })[0], w = (g ? g.clientWidth : kok.clientWidth) - 56; // gizli kartlar (tek tek gezinme) sayılmaz
      var sc = kaydirici(kok), h = sc && sc !== document.scrollingElement ? sc.clientHeight : window.innerHeight; // pencere gövdesi
      return Math.max(160, Math.min(w, Math.round(h - 150), 1000));
    }
    function kaydirici(el) { for (var p = el && el.parentElement; p; p = p.parentElement) { var s = getComputedStyle(p).overflowY; if (s === 'auto' || s === 'scroll') return p; } return document.scrollingElement; }
    function zoomUygula(yeni, ev) {
      var sahne = ev && ev.target.closest && ev.target.closest('.od-kart') && ev.target.closest('.od-kart').querySelector('.od-sahne'), ank = null;
      if (sahne && ev.clientX != null) { var r = sahne.getBoundingClientRect(); ank = { fx: (ev.clientX - r.left) / r.width, fy: (ev.clientY - r.top) / r.height, cx: ev.clientX, cy: ev.clientY }; }
      var fit = sigBoy(); zoom = sinirla(yeni, [Math.min(1, 120 / fit), Math.max(1, 4000 / fit)]);
      var boy = Math.round(Math.min(4000, fit * zoom));
      kok.style.setProperty('--od-boy', boy + 'px');
      kok.querySelectorAll('.od-zoom-y').forEach(function (x) { x.textContent = '%' + Math.round(boy / GERCEK * 100); });
      if (ank) {
        var r2 = sahne.getBoundingClientRect(), g = sahne.closest('.od-gorunum'), sc = kaydirici(g);
        g.scrollLeft += r2.left + ank.fx * r2.width - ank.cx; if (sc) sc.scrollTop += r2.top + ank.fy * r2.height - ank.cy;
      }
      var gerek = Math.min(1080, Math.ceil(boy * (window.devicePixelRatio || 1) / 120) * 120);
      liste.forEach(function (o) { if (!o.hata && gerek > (o.boyut || 0)) { o.boyut = gerek; if (o.resim) cizGecikmeli(o, 250); } });
    }
    var sonGen = 0;
    if (window.ResizeObserver) { var ro = new ResizeObserver(function () { var w = kok.clientWidth; if (w && Math.abs(w - sonGen) > 2) { sonGen = w; zoomUygula(zoom); } }); ro.observe(kok); sok.signal.addEventListener('abort', function () { ro.disconnect(); }); }

    /* ---------- çizim + kayıt ---------- */
    function ciz(o) {
      var no = o._no = (o._no || 0) + 1;
      return cfg.ciz(o).then(function (r) {
        if (no !== o._no) return; // daha yeni istek var
        o.resim = r.resim; o.sorunlar = r.sorunlar || []; o.bolgeler = r.bolgeler || o.bolgeler; o.kutular = r.kutular || []; o.olcek = r.olcek || {};
        if (r.fontlar) o.fontlar = r.fontlar; if (r.sablonVar != null) o.sablonVar = r.sablonVar; if (r.gruplar) o.sablonGrup = r.gruplar;
        boya(o);
        if (o._surukle) o._degistiBekle = true; else if (cfg.degisti) cfg.degisti(); // sürüklerken üstteki liste büyüyüp sahneyi kaydırmasın
      }).catch(function (e) { if (no === o._no) durumYaz(o, e.message, true); });
    }
    function cizGecikmeli(o, ms) { clearTimeout(o._ct); o._ct = setTimeout(function () { ciz(o); }, ms || 120); }
    function canliCiz(o) { // sürüklerken: aynı anda tek istek, hep en son durum çizilir
      if (o._ucus) { o._tekrar = true; return; }
      o._ucus = true; ciz(o).then(function () { o._ucus = false; if (o._tekrar) { o._tekrar = false; canliCiz(o); } });
    }
    function kaydet(o, hemen) { // ardışık değişiklikler tek kayıt; bekleyen() kapatmadan önce hepsini bekler
      clearTimeout(o._kt); durumYaz(o, 'Kaydedilecek…');
      if (!o._kp) { o._kp = new Promise(function (ok) { o._kok = ok; }); bekleyen = Promise.all([bekleyen, o._kp]); }
      o._kt = setTimeout(function () {
        var bitir = o._kok; o._kp = o._kok = null; temizle(o);
        Promise.resolve(cfg.ayarKaydet(o)).then(function () { durumYaz(o, cfg.kayitMetni || 'Bu siparişe kaydedildi'); }, function (e) { durumYaz(o, 'Kaydedilemedi: ' + e.message, true); }).then(bitir);
      }, hemen ? 0 : 600);
    }
    function hemenKaydet() { liste.forEach(function (o) { if (o._kp) kaydet(o, true); }); return bekleyen; }
    function yansit(o) { boyaAyar(o); cizGecikmeli(o); kaydet(o); }

    /* ---------- değişiklikler ---------- */
    function ata(o, k, f, v) { // v mutlak (şablon bölgesinde fark / çarpan, ek yazıda değer)
      if (f === 'rot') v = aci(v);
      var e = ekBul(o, k);
      if (e) {
        var al = EK_ALAN[f]; if (!al) return; e[al] = yuvarla(sinirla(v, EK_SINIR[al]), al === 'sx' ? 3 : 2);
        if ((al === 'rot' && !e.rot) || (al === 'sx' && Math.abs(e.sx - 1) < 1e-4)) delete e[al];
        return;
      }
      var a = z(o, k); v = yuvarla(sinirla(v, SINIR[f]), 3);
      if (f === 'pt') { var b = bolge(o, k); if (b && b.pt + v < 3) v = yuvarla(3 - b.pt, 3); }
      if (f === 'sx') { if (Math.abs(v - 1) < 1e-4) delete a.sx; else a.sx = v; return; }
      if (Math.abs(v) < 1e-9) delete a[f]; else a[f] = v;
    }
    function konumSinir(o, k, f) { return ekBul(o, k) ? EK_SINIR[EK_ALAN[f]] : SINIR[f]; }
    function taban(o, keys) {
      var t = {}; keys.forEach(function (k) { t[k] = { dx: deger(o, k, 'dx'), dy: deger(o, k, 'dy'), pt: ptGor(o, k), olc: ekBul(o, k) ? 1 : ((o.olcek || {})[k] || 1), rot: deger(o, k, 'rot'), rotG: rotGor(o, k), sx: deger(o, k, 'sx'), sxG: sxGor(o, k), q: zonKutu(o, k) }; });
      return t;
    }
    function ortakTasi(o, keys, tb, dx, dy) { // mm; hepsi birlikte sınırda durur (grup bozulmaz)
      var lx = -1e9, hx = 1e9, ly = -1e9, hy = 1e9;
      keys.forEach(function (k) { var a = konumSinir(o, k, 'dx'), b = konumSinir(o, k, 'dy'); lx = Math.max(lx, a[0] - tb[k].dx); hx = Math.min(hx, a[1] - tb[k].dx); ly = Math.max(ly, b[0] - tb[k].dy); hy = Math.min(hy, b[1] - tb[k].dy); });
      dx = sinirla(dx, [Math.min(lx, 0), Math.max(hx, 0)]); dy = sinirla(dy, [Math.min(ly, 0), Math.max(hy, 0)]);
      keys.forEach(function (k) { ata(o, k, 'dx', tb[k].dx + dx); ata(o, k, 'dy', tb[k].dy + dy); });
      return { x: dx, y: dy };
    }
    function degistir(o, k, f, fark, grup) {
      gecmisKaydet(o, grup || ('adim-' + k + f)); o.secili = k; o.seciliElle = true; if (secim(o).indexOf(k) < 0) sec(o, [k], k);
      ata(o, k, f, deger(o, k, f) + fark); yansit(o);
    }
    function degistirHepsi(o, f, fark, grup) { // seçimdeki her öğe (konum birlikte, sınırda grup bozulmaz)
      var s = secim(o); if (!s.length) return;
      if (s.some(function (k) { return kilitli(o, k); })) { durumYaz(o, 'Seçimde kilitli öğe var (Alt+Shift+L ile kilidi açın).', true); return; }
      gecmisKaydet(o, grup || ('hepsi-' + f));
      if (f === 'dx' || f === 'dy') ortakTasi(o, s, taban(o, s), f === 'dx' ? fark : 0, f === 'dy' ? fark : 0);
      else s.forEach(function (k) { if (uygun(o, k, f)) ata(o, k, f, deger(o, k, f) + fark); });
      yansit(o);
    }
    var SINIR_MM = 1 / 37; // hizalamada etiket kenarı yerine 1 mm güvenli pay
    function hizala(o, tip) {
      var s = secim(o).filter(function (k) { return zonKutu(o, k); }); if (!s.length) return;
      if (secimKilitli(o)) { durumYaz(o, 'Seçimde kilitli öğe var.', true); return; }
      var bl = birimler(o, s), Q = kutuBirles(o, s), tek = bl.length === 1, ad_ = { sol: 'Sola', sag: 'Sağa', ust: 'Üste', alt: 'Alta', yorta: 'Yatayda ortalandı', dorta: 'Dikeyde ortalandı', ydag: 'Yatayda eşit dağıtıldı', ddag: 'Dikeyde eşit dağıtıldı' }[tip];
      var hareket = []; // [birim, dx, dy] (0-1)
      if (tip === 'yorta' || tip === 'dorta') hareket.push([s, tip === 'yorta' ? 0.5 - (Q[0] + Q[2]) / 2 : 0, tip === 'dorta' ? 0.5 - (Q[1] + Q[3]) / 2 : 0]);
      else if (tip === 'ydag' || tip === 'ddag') {
        if (bl.length < 3) return;
        var x = tip === 'ydag', i0 = x ? 0 : 1, i1 = x ? 2 : 3;
        var l = bl.map(function (u) { return { u: u, q: kutuBirles(o, u) }; }).sort(function (a, b) { return (a.q[i0] + a.q[i1]) - (b.q[i0] + b.q[i1]); });
        var top = l.reduce(function (t, a) { return t + a.q[i1] - a.q[i0]; }, 0), bas = l[0].q[i0], son = l[l.length - 1].q[i1], ara = (son - bas - top) / (l.length - 1), p = bas;
        l.forEach(function (a) { var f = p - a.q[i0]; hareket.push([a.u, x ? f : 0, x ? 0 : f]); p += a.q[i1] - a.q[i0] + ara; });
      } else {
        var ref = tek ? { sol: SINIR_MM, sag: 1 - SINIR_MM, ust: SINIR_MM, alt: 1 - SINIR_MM }[tip] : { sol: Q[0], sag: Q[2], ust: Q[1], alt: Q[3] }[tip];
        bl.forEach(function (u) { var q = kutuBirles(o, u); hareket.push([u, tip === 'sol' ? ref - q[0] : (tip === 'sag' ? ref - q[2] : 0), tip === 'ust' ? ref - q[1] : (tip === 'alt' ? ref - q[3] : 0)]); });
      }
      if (hareket.every(function (h) { return Math.abs(h[1]) * MM < 0.05 && Math.abs(h[2]) * MM < 0.05; })) { durumYaz(o, 'Zaten hizalı'); return; }
      gecmisKaydet(o);
      hareket.forEach(function (h) { ortakTasi(o, h[0], taban(o, h[0]), h[1] * MM, h[2] * MM); });
      yansit(o); durumYaz(o, ad_ + (/landı|ıldı/.test(ad_) ? '' : ' hizalandı') + (tek && !/orta|dag/.test(tip) ? ' (1 mm pay)' : ''));
    }
    function bosY(o) { // yeni yazı için boş satır (mm)
      var ad2 = [31, 6, 33.5, 3.5, 18.5];
      for (var i = 0; i < ad2.length; i++) { var y = ad2[i] / MM, d = 2.2 / MM; if (!(o.kutular || []).some(function (x) { return x.k[1] < y + d && x.k[3] > y - d; })) return ad2[i]; }
      return 31;
    }
    function varsayilanFont(o) { var d = bolge(o, 'date') || bolge(o, 'sub'); return (d && d.font) || 'Playfair Display'; }
    function ekle(o, metin, duzenle) {
      var a = ayarHazir(o); if (a.ek.length >= 8) { durumYaz(o, 'En fazla 8 ek yazı eklenebilir', true); return; }
      gecmisKaydet(o);
      var e = { id: yeniId(o), t: String(metin || 'Metin').slice(0, 60), f: varsayilanFont(o), pt: 7, r: 'auto', b: 0, i: 0, ls: 0, x: 0, y: bosY(o) };
      a.ek.push(e); sec(o, ['ek_' + e.id]);
      kaydet(o);
      ciz(o).then(function () { boyaAyar(o); if (duzenle) yerindeDuzenle(o, 'ek_' + e.id, null); });
    }
    /* kopya: seçimi ek yazı biçimine çevirir (şablon yazısı da ek yazı olur); gruplar birlikte */
    function kopyaAl(o, keys) {
      var ogeler = [], gr = [];
      keys.forEach(function (k) {
        var e = ekBul(o, k), q = zonKutu(o, k); if (!q && !e) return;
        if (e) { ogeler.push({ k: k, e: Object.assign({}, e) }); return; }
        var b = bolge(o, k); if (!b) return;
        var t = (o.kutular || []).filter(function (x) { return x.zon === k; }).sort(function (p, r) { return p.k[1] - r.k[1] || p.k[0] - r.k[0]; }).map(function (x) { return x.t; }).join(' ');
        var n = { t: t.slice(0, 60), f: b.font || varsayilanFont(o), pt: yuvarla(ptGor(o, k) * ((o.olcek || {})[k] || 1), 1), r: 'auto', b: b.b ? 1 : 0, i: 0, ls: 0,
          x: yuvarla(((q[0] + q[2]) / 2 - 0.5) * MM, 2), y: yuvarla(((q[1] + q[3]) / 2) * MM, 2) };
        var rr = rotGor(o, k), sx = sxGor(o, k); if (rr) n.rot = rr; if (sx !== 1) n.sx = yuvarla(sx, 3);
        ogeler.push({ k: k, e: n });
      });
      gruplar(o).forEach(function (g) { var ic = g.map(function (k) { return ogeler.map(function (x) { return x.k; }).indexOf(k); }).filter(function (i) { return i >= 0; }); if (ic.length >= 2) gr.push(ic); });
      return { oge: o.id, ogeler: ogeler, gr: gr };
    }
    function yapistir(o, p, dyMm, mesaj) {
      if (!p || !p.ogeler.length) return null;
      var a = ayarHazir(o); if (a.ek.length + p.ogeler.length > 8) { durumYaz(o, 'En fazla 8 ek yazı eklenebilir', true); return null; }
      gecmisKaydet(o);
      var yeni = p.ogeler.map(function (x) {
        var e = Object.assign({}, x.e, { id: yeniId(o) }); if (dyMm) e.y = yuvarla(Math.min(37, (+e.y || 0) + dyMm), 2);
        a.ek.push(e); return 'ek_' + e.id;
      });
      if (p.gr.length) { var g = gruplar(o); p.gr.forEach(function (ic) { g.push(ic.map(function (i) { return yeni[i]; })); }); a.g = g; }
      sec(o, yeni); kaydet(o);
      ciz(o).then(function () { boyaAyar(o); }); if (mesaj) durumYaz(o, mesaj);
      return yeni;
    }
    function cogalt(o) { var s = secim(o); if (!s.length) return; yapistir(o, kopyaAl(o, s), 3, s.length > 1 ? 'Çoğaltıldı (3 mm aşağıda; şablon yazıları ek yazı oldu)' : 'Çoğaltıldı (3 mm aşağıda)'); }
    function kopyala(o) { var s = secim(o); if (!s.length) return false; pano = kopyaAl(o, s); durumYaz(o, s.length + ' öğe kopyalandı (Ctrl+V ile bu ya da başka etikete yapıştırılır)'); return true; }
    function yapistirPano(o) { if (!pano) { durumYaz(o, 'Önce bir öğe kopyalayın (Ctrl+C)'); return; } yapistir(o, pano, pano.oge === o.id ? 3 : 0, 'Yapıştırıldı'); }
    function sil(o) {
      var s = secim(o), a = ayarHazir(o), silinen = 0, gizlenen = 0, kalan = [];
      if (!s.length) return;
      if (s.some(function (k) { return kilitli(o, k); })) { durumYaz(o, 'Kilitli öğe silinmez; önce kilidi açın.', true); return; }
      gecmisKaydet(o);
      s.forEach(function (k) {
        var e = ekBul(o, k), b = bolge(o, k);
        if (e) { a.ek = a.ek.filter(function (x) { return x !== e; }); silinen++; }
        else if (b && b.sabit && !b.gizli) { z(o, k).gizle = 1; gizlenen++; }
        else kalan.push(k);
      });
      if (!silinen && !gizlenen) { o.gecmis.pop(); durumYaz(o, 'İsim, tarih ve baş harfler silinemez; metni aşağıdaki alandan düzeltin.', true); return; }
      sec(o, kalan); yansit(o);
      durumYaz(o, [silinen ? silinen + ' yazı silindi' : '', gizlenen ? gizlenen + ' şablon yazısı bu siparişte basılmayacak' : '', kalan.length ? 'isim/tarih silinmez' : ''].filter(Boolean).join(' · ') + ' (Ctrl+Z geri alır)');
    }
    function grupla(o) {
      var s = secim(o); if (birimler(o, s).length < 2) { durumYaz(o, 'Gruplamak için en az iki öğe seçin (Shift + tıkla).'); return; }
      gecmisKaydet(o); var a = ayarHazir(o);
      a.g = gruplar(o).filter(function (g) { return !g.some(function (k) { return s.indexOf(k) >= 0; }); }).concat([s.slice()]);
      boyaAyar(o); kaydet(o); durumYaz(o, s.length + ' öğe gruplandı: birlikte seçilir ve taşınır');
    }
    function grubuCoz(o) {
      var s = secim(o); if (!s.some(function (k) { return grubu(o, k); })) return;
      gecmisKaydet(o); var a = ayarHazir(o);
      a.g = gruplar(o).filter(function (g) { return !g.some(function (k) { return s.indexOf(k) >= 0; }); });
      boyaAyar(o); kaydet(o); durumYaz(o, 'Grup çözüldü');
    }
    function kilitle(o) {
      var s = secim(o); if (!s.length) return; var a = ayarHazir(o), l = Array.isArray(a.kilit) ? a.kilit.slice() : [], hep = s.every(function (k) { return l.indexOf(k) >= 0; });
      gecmisKaydet(o);
      l = hep ? l.filter(function (k) { return s.indexOf(k) < 0; }) : tekil(l.concat(s));
      if (l.length) a.kilit = l; else delete a.kilit;
      boyaAyar(o); kaydet(o); durumYaz(o, hep ? 'Kilit açıldı' : 'Kilitlendi: taşınmaz, büyümez, silinmez');
    }
    function katman(o, one) { // yalnız ek yazılar sıralanır (şablon yazıları hep altta çizilir)
      var s = secim(o), a = ayarHazir(o), ek = a.ek.filter(function (e) { return s.indexOf('ek_' + e.id) >= 0; });
      if (!ek.length) { durumYaz(o, 'Öne / arkaya alma yalnız eklenen yazılarda çalışır; şablon yazıları hep alttadır.'); return; }
      gecmisKaydet(o); var diger = a.ek.filter(function (e) { return ek.indexOf(e) < 0; });
      a.ek = one ? diger.concat(ek) : ek.concat(diger); yansit(o); durumYaz(o, one ? 'Öne getirildi' : 'Arkaya gönderildi');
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
      else { durumYaz(o, 'Baş harfler isimden gelir; ismi aşağıdaki alandan düzeltin.'); return; }
      alanlar = alanlar.filter(function (x) { return x.al === '' || Object.prototype.hasOwnProperty.call(m, x.al); });
      if (!alanlar.length) { durumYaz(o, 'Bu yazının metni burada düzenlenemiyor.'); return; }
      var eski = sahne.querySelector('.od-yerinde'); if (eski) eski.remove();
      var d = document.createElement('div'); d.className = 'od-yerinde';
      q = q || [0.2, 0.45, 0.8, 0.55];
      var gen = Math.max(0.5, q[2] - q[0]); d.style.left = pct(Math.max(0, Math.min((q[0] + q[2]) / 2 - gen / 2, 1 - gen))); d.style.width = pct(gen);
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
        if (e) { if (!deg[0].v) { sec(o, [k]); sil(o); return; } gecmisKaydet(o); e.t = deg[0].v; yansit(o); return; }
        gecmisKaydet(o); durumYaz(o, 'Metin kaydediliyor…');
        var p = deg.reduce(function (pr, y) { return pr.then(function () { return cfg.metinKaydet(o, y.x.al, y.v); }); }, Promise.resolve())
          .then(function () { metinYenile(o); durumYaz(o, 'Metin düzeltildi (orijinal korunur)'); return ciz(o); }, function (er) { durumYaz(o, er.message, true); });
        bekleyen = Promise.all([bekleyen, p]);
      }
      d.addEventListener('keydown', function (ev) { ev.stopPropagation(); if (ev.key === 'Enter') { ev.preventDefault(); kapat(true); } else if (ev.key === 'Escape') { ev.preventDefault(); kapat(false); } });
      d.addEventListener('focusout', function () { setTimeout(function () { if (!d.contains(document.activeElement)) kapat(true); }, 0); });
      d.addEventListener('pointerdown', function (ev) { ev.stopPropagation(); });
    }

    /* ---------- tuval: seç / taşı / büyüt / döndür / alan seçimi / kılavuz ---------- */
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
    function mmY(v) { return sayi(v * MM, 1); }
    function kilavuzCiz(kk, cizgi, olcu) {
      kk.querySelector('.od-kilavuz').innerHTML = (cizgi || []).map(function (c) {
        if (c.e === 'x' || c.e === 'y') return '<i class="od-kl od-kl--' + c.e + (c.orta ? ' od-kl--orta' : '') + '" style="' + (c.e === 'x' ? 'left:' : 'top:') + pct(c.v) + '"></i>';
        // mesafe: c.e 'mx' (yatay boşluk a..b, y'de) / 'my' (dikey boşluk a..b, x'te)
        var u = Math.abs(c.b - c.a); if (u * MM < 0.05) return '';
        var st = c.e === 'mx' ? 'left:' + pct(Math.min(c.a, c.b)) + ';width:' + pct(u) + ';top:' + pct(c.p) : 'top:' + pct(Math.min(c.a, c.b)) + ';height:' + pct(u) + ';left:' + pct(c.p);
        return '<i class="od-ms od-ms--' + c.e + (c.esit ? ' od-ms--esit' : '') + '" style="' + st + '"><b>' + mmY(u) + '</b></i>';
      }).join('');
      var ol = kk.querySelector('.od-olcu');
      if (!olcu) { ol.hidden = true; return; }
      ol.hidden = false; ol.textContent = olcu.t; var q = olcu.q;
      ol.style.left = pct((q[0] + q[2]) / 2); if (q[3] < 0.86) { ol.style.top = pct(q[3] + 0.02); ol.style.bottom = ''; } else { ol.style.top = ''; ol.style.bottom = pct(1 - q[1] + 0.02); }
    }
    function esitAday(R, q, d, eks) { // eşit aralık: taşınan kutunun ön kenarı için hedefler (eks 'x' | 'y')
      var i0 = eks === 'x' ? 0 : 1, i1 = i0 + 2, j0 = 1 - i0, j1 = j0 + 2, sh = eks === 'x' ? d.y : d.x, boy = q[i1] - q[i0], out = [];
      var r = R.filter(function (b) { return b[j0] < q[j1] + sh && b[j1] > q[j0] + sh; }).sort(function (a, b) { return a[i0] - b[i0]; });
      for (var i = 0; i + 1 < r.length; i++) {
        var A = r[i], B = r[i + 1], g = B[i0] - A[i1]; if (g <= 0.002) continue;
        var p = ((q[j0] + q[j1]) / 2 + sh);
        out.push({ t: B[i1] + g, m: [[A[i1], B[i0]], [B[i1], B[i1] + g]], p: p });
        out.push({ t: A[i0] - g - boy, m: [[A[i1], B[i0]], [A[i0] - g, A[i0]]], p: p });
      }
      for (var j = 0; j + 1 < r.length; j++) { // iki öğenin tam arası
        var A2 = r[j], B2 = r[j + 1], bos = B2[i0] - A2[i1] - boy; if (bos <= 0.004) continue;
        var t = A2[i1] + bos / 2; out.push({ t: t, m: [[A2[i1], t], [t + boy, B2[i0]]], p: ((q[j0] + q[j1]) / 2 + sh) });
      }
      return out;
    }
    function miknatis(o, q, d, esik, haric) { // q: başlangıç kutusu, d: {x,y} öteleme -> mıknatıslı öteleme + kılavuz çizgileri
      var R = secilebilir(o).filter(function (k) { return haric.indexOf(k) < 0; }).map(function (k) { return zonKutu(o, k); }).filter(Boolean);
      var cx = [{ v: 0.5, orta: 1 }], cy = [{ v: 0.5, orta: 1 }];
      R.forEach(function (r) { cx.push({ v: r[0] }, { v: (r[0] + r[2]) / 2 }, { v: r[2] }); cy.push({ v: r[1] }, { v: (r[1] + r[3]) / 2 }, { v: r[3] }); });
      var cizgi = [], son = { x: d.x, y: d.y };
      [['x', cx, [q[0], (q[0] + q[2]) / 2, q[2]], 0], ['y', cy, [q[1], (q[1] + q[3]) / 2, q[3]], 1]].forEach(function (t) {
        var en = null;
        t[1].forEach(function (c) { t[2].forEach(function (kn) {
          var f = c.v - (kn + d[t[0]]), af = Math.abs(f);
          if (af <= esik && (!en || af < en.af - 1e-6 || (Math.abs(af - en.af) <= 1e-6 && c.orta))) en = { f: f, af: af, c: c };
        }); });
        esitAday(R, q, d, t[0]).forEach(function (a) { var f = a.t - (q[t[3]] + d[t[0]]), af = Math.abs(f); if (af <= esik && (!en || af < en.af - 1e-6)) en = { f: f, af: af, es: a }; });
        if (!en) return;
        son[t[0]] = d[t[0]] + en.f;
        if (en.es) en.es.m.forEach(function (m) { cizgi.push({ e: t[0] === 'x' ? 'mx' : 'my', a: m[0], b: m[1], p: en.es.p, esit: 1 }); });
        else cizgi.push({ e: t[0], v: en.c.v, orta: en.c.orta });
      });
      return { d: son, cizgi: cizgi };
    }
    function mesafeler(o, Q, haric) { // taşınan kutunun dört yanındaki en yakın öğeye (yoksa etiket kenarına) boşluk
      var R = secilebilir(o).filter(function (k) { return haric.indexOf(k) < 0; }).map(function (k) { return zonKutu(o, k); }).filter(Boolean), out = [];
      var cxm = (Q[0] + Q[2]) / 2, cym = (Q[1] + Q[3]) / 2;
      var ust = 0, alt = 1, sol = 0, sag = 1;
      R.forEach(function (r) {
        if (r[0] < Q[2] && r[2] > Q[0]) { if (r[3] <= Q[1] + 1e-4) ust = Math.max(ust, r[3]); if (r[1] >= Q[3] - 1e-4) alt = Math.min(alt, r[1]); }
        if (r[1] < Q[3] && r[3] > Q[1]) { if (r[2] <= Q[0] + 1e-4) sol = Math.max(sol, r[2]); if (r[0] >= Q[2] - 1e-4) sag = Math.min(sag, r[0]); }
      });
      out.push({ e: 'my', a: ust, b: Q[1], p: cxm }, { e: 'my', a: Q[3], b: alt, p: cxm }, { e: 'mx', a: sol, b: Q[0], p: cym }, { e: 'mx', a: Q[2], b: sag, p: cym });
      return out;
    }
    function dokun(o, kk, ev) {
      var sahne = kk.querySelector('.od-sahne'), p = nokta(sahne, ev), tut = ev.target.closest('[data-od-tut]');
      menuKapat(kk); sagMenuKapat(kk);
      var s = secim(o);
      if (tut && s.length) {
        if (secimKilitli(o)) { durumYaz(o, 'Kilitli: önce kilidi açın (Alt+Shift+L).'); return; }
        surukleBasla(o, kk, sahne, ev, p, tut.dataset.odTut === 'rot' ? 'dondur' : 'olcek', { tut: tut.dataset.odTut }); return;
      }
      var h = isabet(o, p, 6 / p.w), ek = ev.shiftKey || ev.ctrlKey || ev.metaKey;
      if (!h && s.length && !ek) { var q = kutuBirles(o, s); if (q && p.x >= q[0] && p.x <= q[2] && p.y >= q[1] && p.y <= q[3]) h = { k: o.secili && s.indexOf(o.secili) >= 0 ? o.secili : s[0], satir: null, icinde: 1 }; }
      if (!h) { surukleBasla(o, kk, sahne, ev, p, 'alan', { onceki: ek ? s.slice() : [] }); return; }
      var u = birim(o, h.k);
      if (ek) { // Shift / Ctrl + tık: birimi seçime ekle / çıkar
        var icinde = u.every(function (k) { return s.indexOf(k) >= 0; });
        sec(o, icinde ? s.filter(function (k) { return u.indexOf(k) < 0; }) : s.concat(u), icinde ? null : h.k); boyaAyar(o);
        if (!icinde) surukleBasla(o, kk, sahne, ev, p, 'tasi', {});
        return;
      }
      var simdi = Date.now(), cift = o._sonDokun && o._sonDokun.k === h.k && simdi - o._sonDokun.t < 400;
      o._sonDokun = { k: h.k, t: simdi };
      if (cift) { o._sonDokun = null; ev.preventDefault(); yerindeDuzenle(o, h.k, h.satir); return; }
      var zatenSecili = u.every(function (k) { return s.indexOf(k) >= 0; }), tekSec = null;
      if (zatenSecili && s.length > u.length) tekSec = u; // çoklu seçim içinde tık: sürüklemezse yalnız o birim seçilir
      else if (!zatenSecili) { sec(o, u, h.k); boyaAyar(o); }
      if (!h.icinde && o.secili !== h.k && secim(o).indexOf(h.k) >= 0 && u.length === 1) { o.secili = h.k; boyaAyar(o); }
      surukleBasla(o, kk, sahne, ev, p, 'tasi', { tekSec: tekSec, kopya: ev.altKey, tikK: h.k });
    }
    function surukleBasla(o, kk, sahne, ev, p, tur, ek) {
      var keys = tur === 'alan' ? [] : secim(o).slice(), q = keys.length ? kutuBirles(o, keys) : null;
      if (tur !== 'alan' && !q) return;
      o._surukle = Object.assign({ tur: tur, r: sahne.getBoundingClientRect(), keys: keys, p0: p, q: q, tb: taban(o, keys), oynadi: false, pid: ev.pointerId }, ek);
      try { sahne.setPointerCapture(ev.pointerId); } catch (x) { /* yok */ }
    }
    function surukle(o, kk, ev) {
      var s = o._surukle; if (!s || ev.pointerId !== s.pid) return;
      var sahne = kk.querySelector('.od-sahne'), p = nokta(sahne, ev, s.r), q = s.q, yeni = null, olcu = null, cizgi = [];
      if (!s.oynadi) {
        if (Math.abs(p.x - s.p0.x) * p.w < 3 && Math.abs(p.y - s.p0.y) * p.w < 3) return;
        s.oynadi = true; if (s.tur !== 'alan') { gecmisKaydet(o); kk.classList.add('od-kart--surukle'); }
        if (s.tur === 'tasi' && !s.kopya && s.keys.some(function (k) { return kilitli(o, k); })) { o._surukle = null; kk.classList.remove('od-kart--surukle'); o.gecmis.pop(); durumYaz(o, 'Kilitli öğe taşınmaz (Alt+Shift+L ile kilidi açın).'); return; }
        if (s.tur === 'tasi' && s.kopya) { // Alt + sürükle: kopyası taşınır, asıl yerinde kalır
          o._gGrup = null; o.gecmis.pop();
          var yk = yapistir(o, kopyaAl(o, s.keys), 0, null); if (!yk) { o._surukle = null; kk.classList.remove('od-kart--surukle'); return; }
          s.keys = yk; s.tb = taban(o, yk); s.tekSec = null;
          durumYaz(o, 'Kopya taşınıyor');
        }
      }
      var serbest = ev.altKey || ev.ctrlKey || ev.metaKey, esik = serbest ? -1 : 6 / p.w;
      if (s.tur === 'alan') {
        var A = [Math.min(s.p0.x, p.x), Math.min(s.p0.y, p.y), Math.max(s.p0.x, p.x), Math.max(s.p0.y, p.y)], al = kk.querySelector('.od-alan');
        al.hidden = false; al.setAttribute('style', kutuStil(A));
        var ic = secilebilir(o).filter(function (k) { var r = zonKutu(o, k); return r && r[0] < A[2] && r[2] > A[0] && r[1] < A[3] && r[3] > A[1]; });
        var hepsi = []; ic.forEach(function (k) { hepsi = hepsi.concat(birim(o, k)); });
        o.secim = tekil(s.onceki.concat(hepsi)); cerceve(o); return;
      }
      if (s.tur === 'tasi') {
        var d = { x: p.x - s.p0.x, y: p.y - s.p0.y };
        if (ev.shiftKey) { if (Math.abs(d.x) >= Math.abs(d.y)) d.y = 0; else d.x = 0; } // eksen kilidi
        var m = esik > 0 ? miknatis(o, q, d, esik, s.keys) : { d: d, cizgi: [] };
        if (ev.shiftKey) { if (!d.y) m.d.y = 0; if (!d.x) m.d.x = 0; m.cizgi = m.cizgi.filter(function (c) { return d.x ? (c.e === 'x' || c.e === 'mx') : (c.e === 'y' || c.e === 'my'); }); }
        var g = ortakTasi(o, s.keys, s.tb, m.d.x * MM, m.d.y * MM), gx = g.x / MM, gy = g.y / MM;
        yeni = [q[0] + gx, q[1] + gy, q[2] + gx, q[3] + gy];
        cizgi = m.cizgi.concat(m.cizgi.some(function (c) { return c.esit; }) ? [] : mesafeler(o, yeni, s.keys));
        olcu = { q: yeni, t: 'x ' + mmY(yeni[0]) + ' · y ' + mmY(yeni[1]) + ' mm' + (m.cizgi.some(function (c) { return c.orta; }) ? ' · ortada' : '') };
        durumYaz(o, 'Yatay ' + isaretli(g.x, 1) + ' mm · Dikey ' + isaretli(g.y, 1) + ' mm' + (serbest ? ' · mıknatıs kapalı' : ''));
      } else if (s.tur === 'olcek') { // köşe: oranlı (Shift: serbest) büyüt / küçült; Alt: merkez sabit
        var t = s.tut, merkez = ev.altKey, C = { x: t.indexOf('w') >= 0 ? q[0] : q[2], y: t.indexOf('n') >= 0 ? q[1] : q[3] };
        var A2 = merkez ? { x: (q[0] + q[2]) / 2, y: (q[1] + q[3]) / 2 } : { x: t.indexOf('w') >= 0 ? q[2] : q[0], y: t.indexOf('n') >= 0 ? q[3] : q[1] };
        var vx = s.p0.x - A2.x, vy = s.p0.y - A2.y, kx, ky; // tutulan noktaya göre (tutamaç payı sıçratmasın)
        var donuk = s.keys.some(function (k) { return Math.abs(s.tb[k].rotG) > 0.01; }), oranli = !ev.shiftKey || donuk;
        if (oranli) { var l2 = vx * vx + vy * vy || 1e-6; kx = ky = ((p.x - A2.x) * vx + (p.y - A2.y) * vy) / l2; }
        else { kx = Math.abs(vx) > 1e-4 ? (p.x - A2.x) / vx : 1; ky = Math.abs(vy) > 1e-4 ? (p.y - A2.y) / vy : 1; }
        kx = sinirla(kx, [0.05, 6]); ky = sinirla(ky, [0.05, 6]);
        s.keys.forEach(function (k) { var b0 = s.tb[k], min = (ekBul(o, k) ? 2 : 3) / (b0.pt * b0.olc); if (ky < min) ky = min; }); // en küçük punto
        if (oranli) kx = ky;
        if (s.keys.length === 1) { var b1 = s.tb[s.keys[0]], g1 = b1.pt * b1.olc, nP = yuvarla(g1 * ky, 1); var r1 = nP / g1 / ky; ky *= r1; if (oranli) kx = ky; }
        s.keys.forEach(function (k) {
          var b0 = s.tb[k], gor = b0.pt * b0.olc, nPt = yuvarla(gor * ky, 2), qq = b0.q || q, e = ekBul(o, k);
          var c0 = { x: (qq[0] + qq[2]) / 2, y: (qq[1] + qq[3]) / 2 }, c1 = { x: A2.x + (c0.x - A2.x) * kx, y: A2.y + (c0.y - A2.y) * ky };
          if (e) e.pt = yuvarla(sinirla(nPt, EK_SINIR.pt), 2);
          else { var b = bolge(o, k); if (b.al.indexOf('fit') >= 0 && (ky > 1 || b0.olc < 0.999)) z(o, k).fit = 0; ata(o, k, 'pt', nPt - b.pt); }
          if (!oranli) { var sxY = b0.sxG * kx / ky; ata(o, k, 'sx', e ? sxY : sxY / ((b0.sxG / b0.sx) || 1)); }
          ata(o, k, 'dx', b0.dx + (c1.x - c0.x) * MM); ata(o, k, 'dy', b0.dy + (c1.y - c0.y) * MM);
        });
        yeni = [A2.x + (q[0] - A2.x) * kx, A2.y + (q[1] - A2.y) * ky, A2.x + (q[2] - A2.x) * kx, A2.y + (q[3] - A2.y) * ky];
        yeni = [Math.min(yeni[0], yeni[2]), Math.min(yeni[1], yeni[3]), Math.max(yeni[0], yeni[2]), Math.max(yeni[1], yeni[3])];
        var tek1 = s.keys.length === 1 ? ' · ' + sayi(ptGor(o, s.keys[0]), 1) + ' pt' : ' · %' + Math.round(ky * 100);
        olcu = { q: yeni, t: mmY(yeni[2] - yeni[0]) + ' × ' + mmY(yeni[3] - yeni[1]) + ' mm' + tek1 };
        durumYaz(o, (oranli ? 'Oranlı' : 'Serbest (en / boy ayrı)') + (merkez ? ' · merkez sabit' : '') + (donuk && ev.shiftKey ? ' · dönük yazıda oran kilitli' : ''));
      } else if (s.tur === 'dondur') {
        var G = { x: (q[0] + q[2]) / 2, y: (q[1] + q[3]) / 2 }, a0 = Math.atan2(s.p0.y - G.y, s.p0.x - G.x), a1 = Math.atan2(p.y - G.y, p.x - G.x);
        var da = (a1 - a0) * 180 / Math.PI, ilk = s.keys.length === 1 ? s.tb[s.keys[0]].rotG : 0, hedef = aci(ilk + da);
        if (ev.shiftKey) hedef = Math.round(hedef / 15) * 15; else { var y90 = Math.round(hedef / 90) * 90; if (Math.abs(hedef - y90) < 4) hedef = y90; else hedef = Math.round(hedef); }
        da = hedef - ilk; var rad = da * Math.PI / 180, cs = Math.cos(rad), sn = Math.sin(rad);
        s.keys.forEach(function (k) {
          var b0 = s.tb[k]; ata(o, k, 'rot', b0.rot + da);
          if (s.keys.length > 1 && b0.q) { var c0 = { x: (b0.q[0] + b0.q[2]) / 2 - G.x, y: (b0.q[1] + b0.q[3]) / 2 - G.y }; ata(o, k, 'dx', b0.dx + (c0.x * cs - c0.y * sn - c0.x) * MM); ata(o, k, 'dy', b0.dy + (c0.x * sn + c0.y * cs - c0.y) * MM); }
        });
        olcu = { q: q, t: (s.keys.length === 1 ? sayi(aci(hedef), 0) : isaretli(aci(da), 0)) + '°' + (ev.shiftKey ? ' · 15° adım' : '') };
        durumYaz(o, 'Döndür: ' + olcu.t);
      }
      kilavuzCiz(kk, cizgi, olcu);
      if (yeni) cerceve(o, yeni);
      canliCiz(o);
    }
    function surukleBitir(o, kk, ev) {
      var s = o._surukle; if (!s || (ev && ev.pointerId !== s.pid)) return;
      o._surukle = null; kk.classList.remove('od-kart--surukle'); kilavuzCiz(kk, [], null);
      var al = kk.querySelector('.od-alan'); if (al) al.hidden = true;
      if (o._degistiBekle) { o._degistiBekle = false; if (cfg.degisti) cfg.degisti(); }
      if (s.tur === 'alan') { if (!s.oynadi) o.secim = s.onceki; secim(o); if (o.secim.length) o.secili = o.secim[0]; boyaAyar(o); return; }
      if (!s.oynadi) { if (s.tekSec) { sec(o, s.tekSec, s.tikK); boyaAyar(o); } else cerceve(o); return; }
      boyaAyar(o); kaydet(o); clearTimeout(o._ct);
      var son = function () { if (o._ucus) { setTimeout(son, 40); return; } ciz(o); }; son();
    }
    function uzerinde(o, kk, ev) {
      var u = kk.querySelector('.od-uzeri'); if (!u) return;
      var sahne = kk.querySelector('.od-sahne');
      if (ev.pointerType === 'touch' || !o.kutular) { u.hidden = true; return; }
      var p = nokta(sahne, ev), h = isabet(o, p, 4 / p.w), tut = ev.target.closest('[data-od-tut]');
      sahne.style.cursor = tut ? (tut.dataset.odTut === 'rot' ? 'grab' : (/nw|se/.test(tut.dataset.odTut) ? 'nwse-resize' : 'nesw-resize')) : (h ? (kilitli(o, h.k) ? 'not-allowed' : 'move') : 'default');
      var s = secim(o);
      if (!h || birim(o, h.k).every(function (k) { return s.indexOf(k) >= 0; })) { u.hidden = true; return; }
      u.hidden = false; u.setAttribute('style', kutuStil(kutuBirles(o, birim(o, h.k)), 0.008));
    }

    /* ---------- font seçici: her font kendi görünümüyle, arama, üzerine gelince tuvalde önizleme, yükleme ---------- */
    var fontListe = null, fontYuklu = {};
    function fontlariGetir(yenile) {
      if (!cfg.fontlar) return Promise.resolve((liste[0] && liste[0].fontlar || []).map(function (n) { return { ad: n }; }));
      if (!fontListe || yenile) fontListe = Promise.resolve(cfg.fontlar()).then(function (l) { fontYuz(l); return l; }, function (e) { fontListe = null; throw e; });
      return fontListe;
    }
    function fontYuz(l) { // yüklenen fontlar bu sayfada da görünsün (hazırlar cfg.fontCss ile)
      (l || []).forEach(function (f) {
        if (!f.url || fontYuklu[f.ad]) return; fontYuklu[f.ad] = 1;
        try { var ff = new FontFace(f.ad, 'url("' + f.url.replace(/"/g, '%22') + '")'); ff.load().then(function (x) { document.fonts.add(x); }, function () {}); } catch (x) { /* yok */ }
      });
    }
    function fontKapat(o, kk, onizKaldir) {
      var p = kk && kk.querySelector('.od-fontsec'); if (p) p.hidden = true;
      if (!o || !o._fSnap) return;
      if (onizKaldir && o._fOniz) { o.ayar = JSON.parse(o._fSnap); ciz(o); }
      o._fSnap = null; o._fOniz = null;
    }
    function fontAc(o, kk, btn) {
      var p = kk.querySelector('.od-fontsec'), keys = btn.dataset.odFontac === 'alt' ? [o.secili] : secim(o);
      keys = keys.filter(function (k) { return fontluMu(o, k); }); if (!keys.length) return;
      if (!p.hidden) { fontKapat(o, kk, true); return; }
      if (o._kp) kaydet(o, true); // önizleme bekleyen kaydı bozmasın
      o._fSnap = JSON.stringify(ayarHazir(o)); o._fKeys = keys; o._fOniz = null;
      var simdi = fontGor(o, keys[0]);
      p.innerHTML = '<input type="search" class="od-font-ara" placeholder="Font ara…" aria-label="Font ara" autocomplete="off" spellcheck="false">' +
        '<div class="od-font-l" role="listbox" aria-label="Fontlar"><p class="od-font-bos">Fontlar yükleniyor…</p></div>' +
        (cfg.fontYukle ? '<label class="od-font-yukle"><input type="file" accept=".ttf,.otf,.woff,.woff2" multiple data-od-fontdosya>+ Yeni font yükle (TTF / OTF)</label>' : '') +
        '<small class="od-font-not">' + (keys.length > 1 ? keys.length + ' öğeye uygulanır · ' : '') + 'Üzerine gelince tuvalde önizlenir</small>';
      var kr = kk.getBoundingClientRect(), br = btn.getBoundingClientRect();
      p.hidden = false;
      var sr = kk.querySelector('.od-sahne').getBoundingClientRect(), bos = sr.left - kr.left - 18 - 16; // yer varsa tuvalin solunda: önizleme örtülmesin
      if (bos >= 240) { p.style.width = Math.min(320, bos) + 'px'; p.style.left = Math.max(6, bos - Math.min(320, bos) + 6) + 'px'; }
      else { p.style.width = ''; p.style.left = Math.max(6, Math.min(br.left - kr.left, kr.width - p.offsetWidth - 6)) + 'px'; }
      p.style.top = (br.bottom - kr.top + 4) + 'px';
      p.querySelector('.od-font-ara').focus({ preventScroll: true });
      fontlariGetir().then(function (l) { fontListeBoya(p, l, simdi, ''); }, function (e) { p.querySelector('.od-font-l').innerHTML = '<p class="od-font-bos">' + esc(e.message) + '</p>'; });
    }
    function fontListeBoya(p, l, simdi, ara) {
      var q = (ara || '').toLocaleLowerCase('tr'), h = l.filter(function (f) { return !q || f.ad.toLocaleLowerCase('tr').indexOf(q) >= 0; }).map(function (f) {
        var on = f.ad === simdi, aile = esc(f.ad).replace(/'/g, '');
        return '<button type="button" role="option" class="od-font-o' + (on ? ' on' : '') + '" aria-selected="' + on + '" data-od-font="' + esc(f.ad) + '"><span style="font-family:\'' + aile + '\', serif">' + esc(f.ad) + '</span>' +
          '<small>' + (f.url ? 'yüklenen' : 'hazır') + '</small></button>';
      }).join('');
      p.querySelector('.od-font-l').innerHTML = h || '<p class="od-font-bos">Bu adda font yok</p>';
      p._l = l; p._simdi = simdi;
    }
    function fontOniz(o, ad) {
      if (!o._fSnap) return; if ((o._fOniz || null) === (ad || null)) return;
      o.ayar = JSON.parse(o._fSnap); if (ad) fontAta(o, o._fKeys, ad); o._fOniz = ad || null; canliCiz(o);
    }
    function fontSec(o, kk, ad) {
      if (!o._fSnap) return; var keys = o._fKeys;
      o.ayar = JSON.parse(o._fSnap); o._fSnap = null; o._fOniz = null; kk.querySelector('.od-fontsec').hidden = true;
      gecmisKaydet(o); fontAta(o, keys, ad); yansit(o); durumYaz(o, 'Font: ' + ad + ' (yalnız bu sipariş; şablona geçirmek için “Şablona da uygula”)');
    }

    /* ---------- menüler: + Metin, sağ tık, kısayollar ---------- */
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
    function sagMenuKapat(kk) { var m = kk && kk.querySelector('.od-sagmenu'); if (m) m.hidden = true; }
    function sagMenuAc(o, kk, ev) {
      var m = kk.querySelector('.od-sagmenu'), s = secim(o), bl = birimler(o, s), kl = s.length && s.every(function (k) { return kilitli(o, k); });
      var sat = function (ey, ad2, kisa, kapali) { return '<button type="button" role="menuitem" data-od-sm="' + ey + '"' + (kapali ? ' disabled' : '') + '><span>' + ad2 + '</span><kbd>' + kisa + '</kbd></button>'; };
      m.innerHTML = sat('kopyala', 'Kopyala', 'Ctrl+C', !s.length) + sat('yapistir', 'Yapıştır', 'Ctrl+V', !pano) + sat('cogalt', 'Çoğalt', 'Ctrl+D', !s.length) + sat('sil', 'Sil', 'Delete', !s.length || secimKilitli(o)) +
        '<hr>' + sat('one', 'Öne getir', 'Ctrl+]', !s.length) + sat('arka', 'Arkaya gönder', 'Ctrl+[', !s.length) +
        '<hr>' + sat('grupla', 'Grupla', 'Ctrl+G', bl.length < 2) + sat('coz', 'Grubu çöz', 'Ctrl+Shift+G', !s.some(function (k) { return grubu(o, k); })) +
        sat('kilit', kl ? 'Kilidi aç' : 'Kilitle', 'Alt+Shift+L', !s.length) + '<hr>' + sat('hepsi', 'Tümünü seç', 'Ctrl+A', false);
      var r = kk.getBoundingClientRect(); m.hidden = false;
      var x = ev.clientX - r.left, y = ev.clientY - r.top, w = m.offsetWidth, h = m.offsetHeight;
      m.style.left = Math.max(4, Math.min(x, r.width - w - 4)) + 'px'; m.style.top = Math.max(4, y + h > r.height ? y - h : y) + 'px';
      var f = m.querySelector('button:not(:disabled)'); if (f) f.focus({ preventScroll: true });
    }
    function yardimAc(kk, ac) {
      var y = kk.querySelector('.od-yardim'), b = kk.querySelector('[data-od-yardim]'); if (!y) return;
      ac = ac == null ? y.hidden : ac; y.hidden = !ac; b.setAttribute('aria-expanded', String(ac));
    }

    function ogeBul(el) { var k = el.closest('[data-od]'); if (!k) return null; var id = k.getAttribute('data-od'); return liste.filter(function (x) { return String(x.id) === id; })[0]; }
    function tumunuSec(o) { sec(o, secilebilir(o)); boyaAyar(o); durumYaz(o, secim(o).length + ' öğe seçildi'); }
    function birak(o) { o.secim = []; boyaAyar(o); }
    function eylem(o, kk, ey) {
      ({ kopyala: function () { kopyala(o); }, yapistir: function () { yapistirPano(o); }, cogalt: function () { cogalt(o); }, sil: function () { sil(o); },
        one: function () { katman(o, true); }, arka: function () { katman(o, false); }, grupla: function () { grupla(o); }, coz: function () { grubuCoz(o); },
        kilit: function () { kilitle(o); }, hepsi: function () { tumunuSec(o); } }[ey] || function () {})();
    }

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
    dinle(kok, 'pointerover', function (ev) { // font listesinde üzerine gelince tuvalde önizleme
      var b = ev.target.closest && ev.target.closest('[data-od-font]'); if (!b || ev.pointerType === 'touch') return; var o = ogeBul(b); if (o) fontOniz(o, b.dataset.odFont);
    });
    dinle(kok, 'pointerout', function (ev) {
      var l = ev.target.closest && ev.target.closest('.od-font-l'); if (!l || ev.pointerType === 'touch' || l.contains(ev.relatedTarget)) return; var o = ogeBul(l); if (o) fontOniz(o, null);
    });
    dinle(kok, 'dblclick', function (ev) { if (ev.target.closest('.od-sahne')) ev.preventDefault(); });
    dinle(kok, 'contextmenu', function (ev) {
      var sahne = ev.target.closest('.od-sahne'); if (!sahne || ev.target.closest('.od-yerinde')) return; var o = ogeBul(sahne); if (!o || !o.kutular) return;
      ev.preventDefault(); var kk = sahne.closest('[data-od]'), h = isabet(o, nokta(sahne, ev), 6 / sahne.getBoundingClientRect().width);
      if (h && secim(o).indexOf(h.k) < 0) { sec(o, birim(o, h.k), h.k); boyaAyar(o); }
      menuKapat(kk); sagMenuAc(o, kk, ev);
    });
    dinle(kok, 'wheel', function (ev) {
      if (!(ev.ctrlKey || ev.metaKey) || !ev.target.closest('.od-gorunum')) return;
      ev.preventDefault(); zoomUygula(zoom * Math.exp(-ev.deltaY * 0.0015), ev);
    }, { passive: false });

    dinle(kok, 'click', function (e) {
      var t = e.target.closest('button'); if (!t || !kok.contains(t)) return; var o = ogeBul(t); if (!o) return; var kk = kart(o);
      if (t.dataset.odFontac) { fontAc(o, kk, t); return; }
      if (t.dataset.odFont) { fontSec(o, kk, t.dataset.odFont); return; }
      if (t.dataset.odSm) { sagMenuKapat(kk); eylem(o, kk, t.dataset.odSm); kk.querySelector('.od-sahne').focus({ preventScroll: true }); return; }
      if (t.dataset.odZoom != null) { var zz = +t.dataset.odZoom; zoomUygula(zz === 0 ? 1 : zoom * (zz > 0 ? 1.25 : 0.8)); return; }
      if (t.hasAttribute('data-od-yardim')) { yardimAc(kk); return; }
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
      if (t.hasAttribute('data-od-grupla')) { grupla(o); return; }
      if (t.hasAttribute('data-od-coz')) { grubuCoz(o); return; }
      if (t.hasAttribute('data-od-kilit')) { kilitle(o); return; }
      if (t.hasAttribute('data-od-cogalt')) { if (!secim(o).length && o.secili) sec(o, [o.secili]); cogalt(o); return; }
      if (t.hasAttribute('data-od-sil')) { if (!secim(o).length && o.secili) sec(o, [o.secili]); sil(o); return; }
      if (t.hasAttribute('data-od-geri-getir')) { gecmisKaydet(o); delete z(o, o.secili).gizle; yansit(o); return; }
      if (t.dataset.odSec) {
        var k = t.dataset.odSec;
        if (e.shiftKey || e.ctrlKey || e.metaKey) { var s = secim(o); sec(o, s.indexOf(k) >= 0 ? s.filter(function (x) { return x !== k; }) : s.concat([k]), k); }
        else { sec(o, [k], k); o.secili = k; }
        boyaAyar(o); return;
      }
      if (t.dataset.odF) {
        var f = t.dataset.odF, fark = (+t.dataset.odY) * OZ[f].adim;
        if (t.hasAttribute('data-od-hepsi')) degistirHepsi(o, f, fark, 'hepsi-' + f); else degistir(o, o.secili, f, fark);
        return;
      }
      if (t.dataset.odRenk) { var e1 = ekBul(o, o.secili); if (!e1) return; gecmisKaydet(o); e1.r = t.dataset.odRenk; yansit(o); return; }
      if (t.dataset.odStil) { var e2 = ekBul(o, o.secili); if (!e2) return; gecmisKaydet(o); e2[t.dataset.odStil] = e2[t.dataset.odStil] ? 0 : 1; yansit(o); return; }
      if (t.hasAttribute('data-od-sifirla')) { gecmisKaydet(o); if (o.ayar && o.ayar.z) delete o.ayar.z[o.secili]; yansit(o); return; }
      if (t.hasAttribute('data-od-hepsi-sifirla')) { gecmisKaydet(o); o.ayar = { z: {}, ek: [] }; o.secim = []; o.seciliElle = false; yansit(o); return; }
      if (t.dataset.odDuzelt != null) {
        var d = (o.sorunlar || [])[+t.dataset.odDuzelt]; if (!d || !d.duzelt) return; var dz = d.duzelt; gecmisKaydet(o);
        ['pt', 'ls', 'dx', 'dy', 'lh'].forEach(function (g) { if (dz[g]) ata(o, dz.zon, g, deger(o, dz.zon, g) + dz[g]); });
        if (!ekBul(o, dz.zon)) { var a = z(o, dz.zon); if (dz.fit === 1) delete a.fit; else if (dz.fit === 0) a.fit = 0; }
        sec(o, [dz.zon], dz.zon); boyaAyar(o); ciz(o); kaydet(o); return;
      }
      if (t.hasAttribute('data-od-sablona')) {
        t.disabled = true; durumYaz(o, 'Şablona yazılıyor…');
        Promise.resolve(cfg.sablonaUygula(o)).then(function (r) { if (r === false) { durumYaz(o, ''); return; } o.gecmis = []; o.ileri = []; dugmeDurum(o); durumYaz(o, 'Şablona uygulandı (gruplar dahil)'); }, function (er) { durumYaz(o, er.message, true); }).then(function () { t.disabled = false; });
      }
    });
    dinle(kok, 'input', function (e) {
      var t = e.target, o = ogeBul(t); if (!o) return;
      if (t.classList.contains('od-font-ara')) { var fp = t.closest('.od-fontsec'); fontListeBoya(fp, fp._l || [], fp._simdi, t.value); return; }
      if (t.hasAttribute('data-od-ekmetin')) { var en = ekBul(o, o.secili); if (!en || !t.value.trim()) return; gecmisKaydet(o, 'ekmetin-' + en.id); en.t = t.value.trim().slice(0, 60); cizGecikmeli(o); kaydet(o); }
    });
    dinle(kok, 'change', function (e) {
      var t = e.target, o = ogeBul(t); if (!o) return;
      if (t.hasAttribute('data-od-fontdosya')) {
        var dos = Array.prototype.slice.call(t.files || []); t.value = ''; if (!dos.length || !cfg.fontYukle) return;
        var kk = kart(o), fp = kk.querySelector('.od-fontsec'), lst = fp.querySelector('.od-font-l'); lst.innerHTML = '<p class="od-font-bos">Font yükleniyor…</p>';
        Promise.resolve(cfg.fontYukle(dos)).then(function (r) {
          fontListe = Promise.resolve(r.fontlar); fontYuz(r.fontlar); fontListeBoya(fp, r.fontlar, fp._simdi, '');
          if (r.yeni && r.yeni.length) { durumYaz(o, r.yeni.join(', ') + ' font kütüphanesine eklendi'); document.fonts.load('20px "' + r.yeni[0] + '"').then(function () { fontSec(o, kk, r.yeni[0]); }, function () { fontSec(o, kk, r.yeni[0]); }); }
        }, function (er) { lst.innerHTML = '<p class="od-font-bos">' + esc(er.message) + '</p>'; durumYaz(o, er.message, true); });
        return;
      }
      if (t.hasAttribute('data-od-fit')) { gecmisKaydet(o); var a = z(o, o.secili); if (t.checked) delete a.fit; else a.fit = 0; yansit(o); return; }
      if (t.hasAttribute('data-od-ekmetin')) { boyaAyar(o); return; }
      if (t.hasAttribute('data-od-ekfont')) { var e1 = ekBul(o, o.secili); if (!e1) return; gecmisKaydet(o); e1.f = t.value; t.blur(); yansit(o); return; }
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
      var menu = kk.querySelector('.od-menu'), sm = kk.querySelector('.od-sagmenu'), yr = kk.querySelector('.od-yardim');
      if (e.key === 'Escape' && menu && !menu.hidden) { e.preventDefault(); menuKapat(kk); kk.querySelector('[data-od-ekle]').focus(); return; }
      var fsp = kk.querySelector('.od-fontsec');
      if (e.key === 'Escape' && fsp && !fsp.hidden) { e.preventDefault(); fontKapat(o, kk, true); return; }
      if (fsp && !fsp.hidden && /^Arrow(Up|Down)$/.test(e.key)) { // listede gez: odak = önizleme
        e.preventDefault(); var fb = Array.prototype.slice.call(fsp.querySelectorAll('[data-od-font]')), fi = fb.indexOf(document.activeElement);
        var hd = fb[fi < 0 ? 0 : (fi + (e.key === 'ArrowDown' ? 1 : -1) + fb.length) % fb.length]; if (hd) { hd.focus(); fontOniz(o, hd.dataset.odFont); } return;
      }
      if (e.key === 'Escape' && sm && !sm.hidden) { e.preventDefault(); sagMenuKapat(kk); kk.querySelector('.od-sahne').focus(); return; }
      if (e.key === 'Escape' && yr && !yr.hidden) { e.preventDefault(); yardimAc(kk, false); return; }
      if (yazi) return;
      if (sm && !sm.hidden && /^Arrow(Up|Down)$/.test(e.key)) {
        e.preventDefault(); var bs = Array.prototype.slice.call(sm.querySelectorAll('button:not(:disabled)')), i = bs.indexOf(document.activeElement);
        (bs[(i + (e.key === 'ArrowDown' ? 1 : -1) + bs.length) % bs.length] || bs[0]).focus(); return;
      }
      if (ctrl && (tus === 'z' || tus === 'y')) { e.preventDefault(); if (tus === 'y' || e.shiftKey) ileriAl(o); else geriAl(o); return; }
      if (e.key === '?' && !ctrl) { e.preventDefault(); yardimAc(kk); return; }
      var sahne = e.target.closest('.od-sahne'), ay = e.target.closest('.od-ayar'), arac = e.target.closest('.od-ust, .od-hiza, .od-sagmenu');
      if (!sahne && !ay && !arac) return;
      if (ctrl && tus === 'a') { e.preventDefault(); tumunuSec(o); return; }
      if (ctrl && tus === 'v') { e.preventDefault(); yapistirPano(o); return; }
      if (e.key === 'Escape') { if (secim(o).length) { e.preventDefault(); birak(o); } return; }
      if (!secim(o).length && ay && o.secili) sec(o, [o.secili]); // alt paneldeki seçili yazı
      if (!secim(o).length) return;
      if (ctrl && tus === 'c') { e.preventDefault(); kopyala(o); return; }
      if (ctrl && tus === 'x') { e.preventDefault(); if (kopyala(o)) sil(o); return; }
      if (ctrl && tus === 'd') { e.preventDefault(); cogalt(o); return; }
      if (ctrl && tus === 'g') { e.preventDefault(); if (e.shiftKey) grubuCoz(o); else grupla(o); return; }
      if (ctrl && (e.key === ']' || e.key === '[')) { e.preventDefault(); katman(o, e.key === ']'); return; }
      if (e.altKey && e.shiftKey && tus === 'l') { e.preventDefault(); kilitle(o); return; }
      if (arac) return; // araç çubuğunda yalnız kısayollar; oklar düğmelerde kalır
      if (sahne && (e.key === 'Delete' || e.key === 'Backspace')) { e.preventDefault(); sil(o); return; }
      if (sahne && e.key === 'Enter') { e.preventDefault(); yerindeDuzenle(o, o.secili && secim(o).indexOf(o.secili) >= 0 ? o.secili : secim(o)[0], null); return; }
      var adim = e.shiftKey ? 0.1 : 0.5;
      var m = { ArrowLeft: ['dx', -adim], ArrowRight: ['dx', adim], ArrowUp: ['dy', -adim], ArrowDown: ['dy', adim], '+': ['pt', 0.5], '=': ['pt', 0.5], '-': ['pt', -0.5] }[e.key];
      if (!m) return; e.preventDefault(); degistirHepsi(o, m[0], m[1], 'tus-' + m[0]);
    });
    dinle(document, 'pointerdown', function (ev) {
      if (!kok.isConnected) return;
      kok.querySelectorAll('.od-menu:not([hidden])').forEach(function (m) { if (!m.parentNode.contains(ev.target)) menuKapat(m.closest('[data-od]')); });
      kok.querySelectorAll('.od-sagmenu:not([hidden])').forEach(function (m) { if (!m.contains(ev.target)) m.hidden = true; });
      kok.querySelectorAll('.od-fontsec:not([hidden])').forEach(function (m) { if (m.contains(ev.target) || (ev.target.closest && ev.target.closest('[data-od-fontac]'))) return; var kk = m.closest('[data-od]'); fontKapat(ogeBul(kk), kk, true); });
      kok.querySelectorAll('.od-yardim:not([hidden])').forEach(function (m) { if (!m.parentNode.contains(ev.target)) yardimAc(m.closest('[data-od]'), false); });
    });
    dinle(window, 'resize', function () { zoomUygula(zoom); });

    return {
      ekle: function (o) {
        ayarHazir(o); o.gecmis = []; o.ileri = []; o.secim = []; liste.push(o); kok.insertAdjacentHTML('beforeend', kartHtml(o));
        zoomUygula(zoom);
        if (!o.boyut) o.boyut = Math.min(1080, Math.ceil(parseFloat(kok.style.getPropertyValue('--od-boy') || 420) * (window.devicePixelRatio || 1) / 120) * 120);
        if (!o.hata) ustBoya(o);
        return o.hata ? Promise.resolve() : ciz(o);
      },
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
