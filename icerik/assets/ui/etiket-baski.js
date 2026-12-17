/* Etiket baskısı: önizleme + düzeltme + PDF (17.12.2026; ilk sürüm 16.12.2026).
   "Etiket" (tek sipariş ya da toplu seçim) -> her siparişin etiketi gerçek ölçüde (büyütülebilir) görünür; yanında hızlı düzeltme:
   isim/tarih (Siparişler panelindeki yazım düzeltmesiyle aynı kayıt, orijinal korunur), her satır için punto, harf aralığı,
   yatay/dikey kaydırma, satır aralığı, sığdır. Düzeltme yalnız o siparişe kaydedilir (siparis_isaretleri 'etiket_ayar'; şablon bozulmaz);
   "Şablona da uygula" ayrı. Sorunlar (taşma, üst üste binme, kenara yakınlık, küçülme, ortalama) otomatik bulunur: kırmızı çerçeve +
   "Şunları kontrol et" listesi. Sonra toplu tek PDF (ARMS + KY kalıbı) indir / yazdır.
   Çizim, sorun tespiti ve PDF: Etiket Sistemi'nin kendi kodu (modules/etiket/index.php gizli çerçevede; etiket-ciz / etiket-baski köprüsü).
   Izgara: onizleme-duzelt.js (genel tuval düzenleyici: seç/sürükle/büyüt, kılavuz, yerinde düzenleme, + Metin, geri al; 18.12.2026;
   çoklu seçim, grup, hizalama, döndürme, kopyala/yapıştır, yakınlaştırma, etiketler alt alta 19.12.2026).
   Ek yazılar da ayarın parçasıdır (ayar.ek); PDF aynı drawTpl ile çizildiği için ekranda görünen = basılan.
   Sunucu: modules/atolye/api/etiket_zip_olustur.php bicim=bilgi | ayar | metin | isaretle | hazir_metin | kontrol (kontrol yalnız data-kontrol="1").
   Kullanım: <script src="etiket-baski.js" data-api="...etiket_zip_olustur.php" data-arac="...modules/etiket/index.php"></script>
   window.kyEtiketBaski.ac([id,...], {bitti: fn(idler), yedek: fn(atlananIdler)}) */
(function () {
  'use strict';
  var bu = document.currentScript, API = bu && bu.dataset.api, ARAC = bu && bu.dataset.arac;
  if (!API || !ARAC) return;
  var KONTROL = bu.dataset.kontrol === '1'; // önizleme sonucunu Siparişler hazırlık denetimine yaz (app/hazirlik.php)
  var KOK = bu.src.replace(/etiket-baski\.js.*$/, ''), SURUM = '?v=6' + (bu.src.indexOf('?') > 0 ? '-' + bu.src.split('?')[1].replace(/[^0-9a-z]/gi, '') : '');
  ['etiket-baski.css', 'onizleme-duzelt.css'].forEach(function (f) { var l = document.createElement('link'); l.rel = 'stylesheet'; l.href = KOK + f + SURUM; document.head.appendChild(l); });
  // font seçici fontları kendi görünümüyle gösterir: Etiket Sistemi'nin hazır fontları (yüklenenler seçicide FontFace ile)
  (function () { var l = document.createElement('link'); l.rel = 'stylesheet'; l.href = new URL('fonts/fonts.css', new URL(ARAC, location.href)).href; document.head.appendChild(l); })();
  var modul = null;
  function modulYukle() {
    if (window.kyOnizDuzelt) return Promise.resolve();
    return modul || (modul = new Promise(function (ok, red) { var s = document.createElement('script'); s.src = KOK + 'onizleme-duzelt.js' + SURUM; s.onload = ok; s.onerror = function () { modul = null; red(new Error('Önizleme modülü yüklenemedi.')); }; document.head.appendChild(s); }));
  }

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function post(veri) { return fetch(API, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(veri) }); }
  function json(r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok || j.hata) throw new Error(j.hata || 'İşlem yapılamadı.'); return j; }); }
  function $(id) { return document.getElementById(id); }

  /* ---- Etiket Sistemi köprüsü: gizli çerçeve; istekler numaralı, araç sırayla işler ---- */
  var kopru = null, istekNo = 0;
  function arac() {
    if (kopru) return kopru;
    kopru = new Promise(function (ok, red) {
      var fr = document.createElement('iframe'); fr.className = 'eb-yazici'; fr.title = 'Etiket Sistemi'; fr.src = ARAC;
      var t = setTimeout(function () { red(new Error('Etiket Sistemi açılamadı (zaman aşımı).')); }, 30000);
      window.addEventListener('message', function dinle(e) {
        if (e.origin !== location.origin || e.source !== fr.contentWindow || !e.data || e.data.ky !== 'etiket-baski-yanit' || e.data.tip !== 'hazir') return;
        clearTimeout(t); window.removeEventListener('message', dinle); ok(fr);
      });
      document.body.appendChild(fr);
    });
    kopru.catch(function () { kopru = null; });
    return kopru;
  }
  function sor(mesaj, durumFn) {
    return arac().then(function (fr) {
      return new Promise(function (ok, red) {
        var no = mesaj.no = ++istekNo;
        var t = setTimeout(function () { window.removeEventListener('message', dinle); red(new Error('Etiket Sistemi yanıt vermedi.')); }, 180000);
        function dinle(e) {
          if (e.origin !== location.origin || e.source !== fr.contentWindow || !e.data || e.data.ky !== 'etiket-baski-yanit' || e.data.no !== no) return;
          var d = e.data;
          if (d.tip === 'durum') { if (durumFn) durumFn(d.m); return; }
          clearTimeout(t); window.removeEventListener('message', dinle);
          if (d.tip === 'hata') red(new Error(d.m)); else ok(d);
        }
        window.addEventListener('message', dinle);
        fr.contentWindow.postMessage(mesaj, location.origin);
      });
    });
  }

  var dlg, durum = {}, iz = null;
  function kur() {
    if (dlg) return;
    dlg = document.createElement('dialog'); dlg.className = 'eb eb--genis'; dlg.setAttribute('aria-labelledby', 'eb-baslik');
    dlg.innerHTML =
      '<div class="eb-ust"><div><h2 id="eb-baslik">Etiket baskısı</h2><p class="eb-ozet" id="eb-ozet" aria-live="polite"></p></div>' +
      '<div class="eb-gorunum"><label class="eb-onay"><input type="checkbox" id="eb-sorunlu"> Yalnız sorunlular</label></div>' +
      '<button type="button" class="dg dg--ikon dg--sade" data-eb-kapat aria-label="Kapat">✕</button></div>' +
      '<div class="eb-govde">' +
      '<section class="eb-kontrol" id="eb-kontrol" hidden><h3>Şunları kontrol et</h3><ul id="eb-kontrol-liste"></ul></section>' +
      '<div id="eb-izgara" class="eb-izgara"></div>' +
      '<p class="eb-yedek" id="eb-yedek" hidden><button type="button" class="dg dg--kucuk dg--sade" id="eb-yedek-btn">Çıkmayanları etiket aracında aç</button></p>' +
      '</div>' +
      '<div class="eb-alt"><label class="eb-yer">Yerleşim<select id="eb-yerlesim">' +
      '<option value="sayfa">Her sipariş yeni sayfada (adet kadar, kalan boş)</option>' +
      '<option value="seq">Sırayla diz (art arda)</option>' +
      '<option value="fill">Sayfayı doldur (sipariş başına tam sayfa)</option></select></label>' +
      '<p class="eb-not"><b>Yazdırırken:</b> Ölçek <b>Gerçek boyut (%100)</b> · “Sayfaya sığdır” kapalı · Kenar boşluğu <b>Yok</b> · Kâğıt <b>329 × 483 mm</b>. Kalıp: ARMS işaretli boş şablon, üst/alt KY yazıları yerinde.</p>' +
      '<p class="eb-durum" id="eb-durum" role="status" hidden></p>' +
      '<div class="eb-dugmeler"><button type="button" class="dg" id="eb-indir">PDF indir</button><button type="button" class="dg dg--ana" id="eb-yazdir">Yazdır</button></div></div>';
    document.body.appendChild(dlg);
    dlg.querySelector('[data-eb-kapat]').addEventListener('click', function () { kapat(); });
    dlg.addEventListener('cancel', function (e) { e.preventDefault(); kapat(); });
    dlg.addEventListener('close', function () { document.documentElement.classList.remove('eb-kilit'); if (durum.bitti && durum.basilan) durum.bitti(durum.basilan); });
    dlg.addEventListener('input', function (e) { if (e.target.matches('[data-adet]')) ozet(); });
    dlg.addEventListener('change', function (e) {
      if (e.target.id === 'eb-yerlesim') ozet();
      if (e.target.id === 'eb-sorunlu') $('eb-izgara').classList.toggle('od--sorunlu', e.target.checked);
    });
    $('eb-yazdir').addEventListener('click', function () { pdf(true); });
    $('eb-indir').addEventListener('click', function () { pdf(false); });
    $('eb-kontrol-liste').addEventListener('click', function (e) {
      var b = e.target.closest('[data-git]'); if (!b) return; var k = $('od-' + b.dataset.git); if (!k) return;
      k.scrollIntoView({ behavior: 'smooth', block: 'center' }); var a = k.querySelector('.od-ayar'); if (a && !a.hidden) setTimeout(function () { a.focus({ preventScroll: true }); }, 300);
    });
    $('eb-yedek-btn').addEventListener('click', function () {
      var atla = durum.liste.filter(function (s) { return s.hata; }).map(function (s) { return s.id; });
      if (durum.yedek && atla.length) { kapat(); durum.yedek(atla); }
    });
  }
  function kapat() { // bekleyen düzeltme kayıtları bitmeden kapanmaz
    if (!iz) { dlg.close(); return; }
    bildir('Düzeltmeler kaydediliyor…'); iz.bekleyen().then(function () { bildir(''); dlg.close(); });
  }
  function bildir(t, hata) { var p = $('eb-durum'); p.textContent = t; p.hidden = !t; p.classList.toggle('eb-durum--hata', !!hata); }
  function mesgul(m) { $('eb-yazdir').disabled = $('eb-indir').disabled = m; }

  function adetler() { var o = {}; dlg.querySelectorAll('[data-adet]').forEach(function (i) { o[i.dataset.adet] = Math.max(0, parseInt(i.value, 10) || 0); }); return o; }
  function gecerli() { return (durum.liste || []).filter(function (s) { return !s.hata; }); }
  function sayfaSay(a) { // araçtaki dizilimle aynı
    var per = durum.per, ys = $('eb-yerlesim').value, g = gecerli();
    if (ys === 'seq') return Math.ceil(g.reduce(function (t, s) { return t + (a[s.id] || 0); }, 0) / per);
    return g.reduce(function (t, s) { return t + Math.ceil((a[s.id] || 0) / per); }, 0);
  }
  function hataliSay() { return iz ? gecerli().filter(function (s) { return iz.hataVar(s); }).length : 0; }
  function ozet() {
    if (!durum.liste) return;
    var a = adetler(), g = gecerli(), top = g.reduce(function (t, s) { return t + (a[s.id] || 0); }, 0), atla = durum.liste.length - g.length;
    var sayfa = sayfaSay(a), hs = hataliSay();
    if ($('eb-yerlesim').value === 'fill') top = sayfa * durum.per;
    $('eb-ozet').textContent = g.length + ' sipariş · ' + top + ' etiket · ' + sayfa + ' sayfa (' + durum.per + '’lik)' + (atla ? ' · ' + atla + ' sipariş çıkmayacak' : '') + (hs ? ' · ' + hs + ' etikette sorun' : '');
    mesgul(!g.length || !top || durum.yukleniyor);
    kontrolListesi();
  }
  function kontrolListesi() {
    var l = [];
    (durum.liste || []).forEach(function (s) {
      if (s.hata) { l.push({ s: s, x: { d: 'hata', m: s.hata + ' — baskıya girmez' } }); return; }
      (s.sorunlar || []).forEach(function (x) { l.push({ s: s, x: x }); }); if (s.not) l.push({ s: s, x: { d: 'uyari', m: s.not } });
    });
    l.sort(function (a, b) { return (a.x.d === 'hata' ? 0 : 1) - (b.x.d === 'hata' ? 0 : 1); });
    $('eb-kontrol').hidden = !l.length;
    $('eb-kontrol-liste').innerHTML = l.map(function (o) {
      return '<li class="eb-k eb-k--' + (o.x.d === 'hata' ? 'hata' : 'uyari') + '"><button type="button" data-git="' + esc(o.s.id) + '"><b>' + esc(o.s.no) + ' ' + esc(o.s.cift || o.s.isim || '') + '</b> — ' + esc(o.x.m) + '</button></li>';
    }).join('');
  }

  function yazdir(url) {
    var fr = document.createElement('iframe'); fr.className = 'eb-yazici'; fr.title = 'Baskı'; fr.src = url;
    fr.onload = function () {
      setTimeout(function () { try { fr.contentWindow.focus(); fr.contentWindow.print(); } catch (e) { window.open(url, '_blank', 'noopener'); } }, 400);
    };
    document.body.appendChild(fr);
    setTimeout(function () { fr.remove(); }, 10 * 60 * 1000);
  }
  function pdf(yazdirSonra) {
    var a = adetler(), g = gecerli(); if (!g.length) return;
    var hs = hataliSay();
    if (hs && !window.confirm(hs + ' etikette sorun işaretli (kırmızı çerçeve). Yine de basılsın mı?')) return;
    mesgul(true); bildir('PDF hazırlanıyor…');
    iz.bekleyen().then(function () {
      return sor({ ky: 'etiket-baski', yerlesim: $('eb-yerlesim').value, satirlar: g.map(function (s) { return { id: s.id, satir: s.satir, adet: a[s.id] || 0, ayar: s.ayar }; }) }, function (m) { bildir(m + '…'); });
    })
      .then(function (d) {
        var b = new Blob([d.bytes], { type: 'application/pdf' });
        if (durum.url) URL.revokeObjectURL(durum.url);
        durum.url = URL.createObjectURL(b);
        if (yazdirSonra) yazdir(durum.url);
        else { var l = document.createElement('a'); l.href = durum.url; l.download = 'etiket-baski-' + new Date().toISOString().slice(0, 16).replace(/[-:T]/g, '') + '.pdf'; document.body.appendChild(l); l.click(); l.remove(); }
        return post({ bicim: 'isaretle', ids: d.idler }).then(json).then(function () {
          durum.basilan = d.idler;
          bildir(d.toplam + ' etiket, ' + d.sayfa + ' sayfa hazır' + (yazdirSonra ? '; yazdırma penceresi açılıyor' : '') + '. “Etiket basıldı” işaretlendi.');
          var l2 = document.createElement('a'); l2.href = durum.url; l2.target = '_blank'; l2.rel = 'noopener'; l2.textContent = ' PDF’i yeni sekmede aç'; $('eb-durum').appendChild(l2);
        });
      })
      .catch(function (e) { bildir(e.message, true); })
      .then(function () { ozet(); });
  }

  /* Önizlemenin bulduğu sorunlar siparişe özetlenir (Siparişler "Kontrol bekliyor" denetimi; imza = satır + ayar). Değişmediyse gönderilmez. */
  function kontrolGonder(s, sorunlar) {
    if (!KONTROL) return;
    clearTimeout(s._kg);
    s._kg = setTimeout(function () {
      var h = sorunlar.filter(function (x) { return x.d === 'hata'; }), u = sorunlar.filter(function (x) { return x.d !== 'hata'; });
      var v = { bicim: 'kontrol', ids: [s.id], satir: s.satir, ayar: s.ayar, hata: h.length, uyari: u.length, m: h.concat(u).map(function (x) { return x.m; }).slice(0, 5) };
      var anah = JSON.stringify(v); if (anah === s._kgSon) return; s._kgSon = anah;
      post(v).catch(function () { s._kgSon = null; });
    }, 1500);
  }

  /* ---- önizleme ızgarası bağdaştırıcısı ---- */
  function izgaraKur() {
    iz = window.kyOnizDuzelt($('eb-izgara'), {
      mmEn: 37, mmBoy: 37,
      ciz: function (s) {
        return sor({ ky: 'etiket-ciz', boyut: s.boyut || 720, satirlar: [{ id: s.id, satir: s.satir, ayar: s.ayar }] }).then(function (d) {
          var x = d.satirlar[0] || {};
          if (x.hata) { s.hata = x.hata; ozet(); throw new Error(x.hata + ' — baskıya girmez'); }
          s.kod = x.sablon; s.not = x.not || ''; s.isim = x.isim;
          kontrolGonder(s, x.sorunlar || []);
          return x;
        });
      },
      ayarKaydet: function (s) { // yanıt gelene kadar yeni değişiklik olduysa yereldeki korunur (sonraki kayıt onu yazar)
        var giden = JSON.stringify(s.ayar);
        return post({ bicim: 'ayar', ids: [s.id], ayar: s.ayar }).then(json).then(function (j) { if (JSON.stringify(s.ayar) === giden) s.ayar = j.ayar || { z: {}, ek: [] }; });
      },
      hazir: {
        liste: function () { return durum.hazir || []; },
        kaydet: function (l) { return post({ bicim: 'hazir_metin', liste: l }).then(json).then(function (j) { durum.hazir = j.liste || []; }); }
      },
      fontlar: function () { return sor({ ky: 'etiket-fontlar' }).then(function (d) { return d.fontlar || []; }); },
      fontYukle: function (dosyalar) { return sor({ ky: 'etiket-font-ekle', dosyalar: dosyalar }).then(function (d) { return { fontlar: d.fontlar || [], yeni: d.yeni || [] }; }); },
      renkler: [{ ad: 'Konsept rengi (siparişin rengi)', r: 'auto' }, { ad: 'Gold', r: '#b0892c' }, { ad: 'Gümüş', r: '#8a8d92' }, { ad: 'Siyah', r: '#1d1d1d' }, { ad: 'Beyaz', r: '#ffffff' }],
      metinKaydet: function (s, alan, deger) {
        return post({ bicim: 'metin', ids: [s.id], alan: alan, deger: deger }).then(json).then(function (j) {
          s.metinler = j.metinler; if (j.satir) s.satir = j.satir; if (j.cift) s.cift = s.baslik = j.cift;
          var b = iz.kart(s) && iz.kart(s).querySelector('.od-ad b'); if (b) b.textContent = s.cift;
        });
      },
      sablonaUygula: function (s) {
        if (!window.confirm((s.kod || 'Bu') + ' şablonu bu düzeltmeyle değişecek; bu şablonu kullanan TÜM siparişlerin etiketleri etkilenir. Devam edilsin mi?')) return false;
        return iz.bekleyen().then(function () { return sor({ ky: 'etiket-sablona', satirlar: [{ id: s.id, satir: s.satir, ayar: s.ayar }] }); }).then(function () {
          s.ayar = { z: {} }; iz.boya(s); iz.kaydet(s, true); // fark artık şablonda: siparişteki fark sıfırlanır
          return iz.yenidenCiz(function (o) { return o.kod === s.kod; });
        });
      },
      ekHtml: function (s) {
        if (s.hata) return '<small>çıkmaz</small>';
        return '<label class="od-adet"><span>Adet</span><input type="number" min="0" max="' + (durum.per * 20) + '" value="' + (+s.adet) + '" data-adet="' + (+s.id) + '" aria-label="' + esc(s.cift) + ' etiket adedi"></label>' +
          '<small>' + (s.cikolata ? (+s.cikolata) + ' çikolata' : 'adet yok · ' + durum.per + '’lik') + '</small>';
      },
      degisti: function () { ozet(); }
    });
  }

  function ac(ids, sec) {
    ids = (ids || []).map(Number).filter(Boolean); if (!ids.length) return;
    kur(); durum = { bitti: sec && sec.bitti, yedek: sec && sec.yedek, url: durum.url, yukleniyor: true };
    $('eb-yedek').hidden = true; $('eb-izgara').innerHTML = '<p class="eb-bos">Etiketler hazırlanıyor…</p>'; $('eb-ozet').textContent = ''; $('eb-kontrol').hidden = true; bildir('');
    mesgul(true);
    if (!dlg.open) dlg.showModal();
    document.documentElement.classList.add('eb-kilit'); // arka sayfa kaymaz; pencere kendi içinde kayar
    Promise.all([post({ ids: ids, bicim: 'bilgi' }).then(json), modulYukle()])
      .then(function (r) {
        var j = r[0]; durum.per = j.per; durum.hazir = j.hazir_metin || [];
        durum.liste = j.siparisler.map(function (s) { return Object.assign({}, s, { baslik: s.cift || ('Sipariş ' + s.no), alt: s.no, hata: s.uyari || '', ayar: s.ayar || { z: {} } }); });
        $('eb-izgara').innerHTML = ''; izgaraKur();
        if (!durum.liste.length) { $('eb-izgara').innerHTML = '<p class="eb-bos">Sipariş bulunamadı.</p>'; return; }
        ozet();
        return Promise.all(durum.liste.map(function (s) { return iz.ekle(s); })); // kartlar sırayla dolar
      })
      .then(function () {
        durum.yukleniyor = false;
        $('eb-yedek').hidden = !(durum.yedek && durum.liste && durum.liste.some(function (s) { return s.hata; }));
        ozet();
      })
      .catch(function (e) { durum.yukleniyor = false; $('eb-izgara').innerHTML = ''; bildir(e.message, true); });
  }
  window.kyEtiketBaski = { ac: ac };
})();
