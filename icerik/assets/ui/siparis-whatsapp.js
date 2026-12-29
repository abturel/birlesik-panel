/* Siparisi WhatsApp'a at (siparis-whatsapp.php). [data-wa="siparisId"] dugmesi: listedeki satir ve detay paneli.
   Telefon: navigator.share ile resim(ler) + metin birlikte (kisi/grup WhatsApp'ta secilir).
   Bilgisayar: kucuk pencere — onizleme, Metni kopyala, Resmi kopyala (panoya PNG), WhatsApp'ta ac (metin hazir, numara yok).
   Resim once ikas CDN'den (CORS), olmazsa giris korumali sunucu ucundan. Otomatik gonderim yok; kalici veri tutulmaz. */
(function () {
  'use strict';
  var kok = document.getElementById('sp-aktif');
  if (!kok || !kok.dataset.waApi) return;
  var API = kok.dataset.waApi, CSRF = kok.dataset.csrf, durum = document.getElementById('sp-durum');
  var dlg = null, mesgul = false;

  function e(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function bildir(t) { if (!durum) return; durum.textContent = t; durum.hidden = !t; if (t) setTimeout(function () { if (durum.textContent === t) durum.hidden = true; }, 6000); }
  function telefon() { return !!(navigator.share && window.matchMedia && matchMedia('(pointer: coarse)').matches); }

  function veriAl(id) {
    var f = new FormData(); f.append('id', id);
    return fetch(API, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-Token': CSRF, Accept: 'application/json' }, body: f })
      .then(function (r) { return r.json().catch(function () { return { ok: false, hata: 'Yanıt okunamadı.' }; }); })
      .then(function (j) { if (!j.ok) throw new Error(j.hata || 'Hazırlanamadı.'); return j; });
  }

  /* Resim blob'u: CDN (CORS) -> yedek sunucu ucu. Sonra tuvalden JPEG (paylasim) ve PNG (pano) uretilir. */
  function getir(u, kimlik) {
    return fetch(u, { mode: kimlik ? 'same-origin' : 'cors', credentials: kimlik ? 'same-origin' : 'omit', cache: 'force-cache' })
      .then(function (r) { if (!r.ok) throw new Error('resim ' + r.status); return r.blob(); })
      .then(function (b) { if (!/^image\//.test(b.type)) throw new Error('resim değil'); return b; });
  }
  function ciz(blob) {
    return new Promise(function (ok, hata) {
      var url = URL.createObjectURL(blob), img = new Image();
      img.onload = function () {
        var c = document.createElement('canvas'); c.width = img.naturalWidth; c.height = img.naturalHeight;
        var x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(img, 0, 0);
        URL.revokeObjectURL(url); ok(c);
      };
      img.onerror = function () { URL.revokeObjectURL(url); hata(new Error('resim çözülemedi')); };
      img.src = url;
    });
  }
  function tuvalBlob(c, tur, kalite) { return new Promise(function (ok, hata) { c.toBlob(function (b) { b ? ok(b) : hata(new Error('dönüştürülemedi')); }, tur, kalite); }); }
  function resimHazirla(u) { // {jpeg, png(promise), onizleme} ya da null
    if (!u.resim) return Promise.resolve(null);
    return getir(u.resim, false).catch(function () { return u.vekil ? getir(u.vekil, true) : Promise.reject(new Error('resim yok')); })
      .then(ciz).then(function (c) {
        return tuvalBlob(c, 'image/jpeg', 0.9).then(function (j) {
          var png = null;
          return { jpeg: j, onizleme: URL.createObjectURL(j), png: function () { return png || (png = tuvalBlob(c, 'image/png')); } };
        });
      }).catch(function () { return null; });
  }
  function dosyaAdi(no, i) { return ('siparis-' + no + (i ? '-' + (i + 1) : '')).replace(/[^\w.-]+/g, '-') + '.jpg'; }

  /* Telefon: dogrudan paylas; tarayici kullanici hareketini kaybettiyse (NotAllowedError) pencereden "Paylaş" ile */
  function paylasVerisi(p, resimler) {
    var dosyalar = [];
    resimler.forEach(function (r, i) { if (r) dosyalar.push(new File([r.jpeg], dosyaAdi(p.no, i), { type: 'image/jpeg' })); });
    var veri = { text: p.metin };
    try { if (dosyalar.length && navigator.share && navigator.canShare && navigator.canShare({ files: dosyalar, text: p.metin })) veri.files = dosyalar; } catch (x) { }
    return veri;
  }
  function paylas(p, resimler) {
    var veri = paylasVerisi(p, resimler);
    return navigator.share(veri).then(function () { return true; }, function (x) {
      if (x && x.name === 'AbortError') return true; // kullanici vazgecti
      throw x;
    });
  }

  function pencere(p, resimler, telefonda) {
    if (!dlg) {
      dlg = document.createElement('dialog'); dlg.className = 'fy wa'; dlg.setAttribute('aria-labelledby', 'wa-baslik');
      document.body.appendChild(dlg);
      dlg.addEventListener('click', function (ev) { if (ev.target === dlg) dlg.close(); });
      dlg.addEventListener('close', function () { dlg.querySelectorAll('img[data-blob]').forEach(function (i) { URL.revokeObjectURL(i.src); }); dlg.innerHTML = ''; });
    }
    var varR = resimler.filter(Boolean).length, cok = varR > 1;
    var g = p.urunler.map(function (u, i) {
      var r = resimler[i]; if (!r) return '';
      return '<figure class="wa-r"><img src="' + r.onizleme + '" data-blob alt="' + e(u.ad) + '" width="120" height="120">' +
        (cok ? '<button type="button" class="dg dg--kucuk dg--yumusak" data-wa-resim="' + i + '">Resmi kopyala</button>' : '') + '</figure>';
    }).join('');
    var eksik = p.urunler.some(function (u, i) { return u.resim && !resimler[i]; });
    var tekR = varR === 1 ? resimler.findIndex(Boolean) : -1;
    var payV = paylasVerisi(p, resimler), payBir = !!payV.files; // resim + metin tek paylasimda (Windows/Mac paylasim penceresi, telefon)
    var adimlar = varR ? '<ol class="wa-adim">' +
        '<li><span>Resmi kopyala</span>' + (tekR > -1 ? '<button type="button" class="dg dg--kucuk" data-wa-resim="' + tekR + '">' + ikon('urun') + 'Resmi kopyala</button>' : '<small>her resmin altındaki düğmeyle</small>') + '</li>' +
        '<li><span>WhatsApp’ta sohbeti aç, <kbd>Ctrl</kbd>+<kbd>V</kbd> ile resmi yapıştır</span><a class="dg dg--kucuk" data-wa-ac href="https://web.whatsapp.com/" target="_blank" rel="noopener noreferrer">' + ikon('whatsapp') + 'WhatsApp’ı aç</a></li>' +
        '<li><span>Metni kopyala, resmin <b>açıklama</b> kutusuna yapıştır, gönder</span><button type="button" class="dg dg--kucuk" data-wa-metin>' + ikon('yapistir') + 'Metni kopyala</button></li>' +
      '</ol>' : '';
    dlg.innerHTML = '<div class="fy-ic">' +
      '<header class="wa-ust"><h2 id="wa-baslik">WhatsApp’a at</h2><span class="wa-no">' + e(p.no) + '</span>' +
      '<button type="button" class="dg dg--sade dg--ikon" data-wa-kapat aria-label="Kapat">×</button></header>' +
      (g ? '<div class="wa-resimler">' + g + '</div>' : '<p class="wa-not">Bu siparişte ürün resmi yok; yalnız metin gönderilir.</p>') +
      (eksik ? '<p class="wa-not wa-not--uyari">Bir ürünün resmi indirilemedi.</p>' : '') +
      '<pre class="wa-metin" tabindex="0" aria-label="Mesaj metni">' + e(p.metin) + '</pre>' +
      '<p class="wa-msj" role="status" aria-live="polite"></p>' +
      (payBir ? '<div class="wa-alt"><button type="button" class="dg dg--ana" data-wa-paylas>' + ikon('whatsapp') + 'Resim + metni gönder</button></div>' +
        '<p class="wa-ipucu">Açılan pencerede <b>WhatsApp</b>’ı, sonra kişi ya da grubu seç; resim ve metin tek mesaj olarak gider.</p>' : '') +
      (varR ? (payBir ? '<details class="wa-elle"><summary>Paylaşımda WhatsApp çıkmıyorsa: kopyala-yapıştır</summary>' + adimlar + '</details>' : adimlar)
        : '<div class="wa-alt"><button type="button" class="dg dg--ana" data-wa-metin>' + ikon('yapistir') + 'Metni kopyala</button>' +
          '<a class="dg" data-wa-ac href="https://wa.me/?text=' + encodeURIComponent(p.metin) + '" target="_blank" rel="noopener noreferrer">' + ikon('whatsapp') + 'WhatsApp’ta aç</a></div>') +
      '<p class="wa-ipucu">Kişi ya da grubu WhatsApp’ta sen seçersin; mesaj otomatik gönderilmez.</p>' +
      '</div>';
    var msj = dlg.querySelector('.wa-msj');
    function yaz(t, hata) { msj.textContent = t; msj.classList.toggle('wa-msj--hata', !!hata); }
    dlg.onclick = function (ev) {
      if (ev.target === dlg || ev.target.closest('[data-wa-kapat]')) { dlg.close(); return; }
      if (ev.target.closest('[data-wa-metin]')) {
        metinKopyala(p.metin).then(function () { yaz('Metin kopyalandı. Resmin açıklama kutusuna Ctrl+V ile yapıştır.'); }, function () { yaz('Kopyalanamadı; metni seçip Ctrl+C ile kopyala.', true); sec(dlg.querySelector('.wa-metin')); });
        return;
      }
      var rb = ev.target.closest('[data-wa-resim]');
      if (rb) {
        var r = resimler[+rb.dataset.waResim]; if (!r) return;
        resimKopyala(r).then(function () { yaz('Resim kopyalandı. WhatsApp sohbetinde Ctrl+V ile yapıştır, sonra metni açıklamaya yapıştır.'); },
          function () { yaz('Bu tarayıcı resmi panoya kopyalayamıyor; resme sağ tıklayıp “Resmi kopyala”yı seç.', true); });
        return;
      }
      if (ev.target.closest('[data-wa-paylas]')) {
        paylas(p, resimler).then(function () { dlg.close(); }, function () { yaz('Paylaşım açılamadı; aşağıdaki kopyala-yapıştır adımlarını kullan.', true); var d = dlg.querySelector('.wa-elle'); if (d) d.open = true; });
      }
    };
    if (!dlg.open) dlg.showModal();
    var ilk = dlg.querySelector('[data-wa-paylas], [data-wa-metin]'); if (ilk) ilk.focus();
  }
  function ikon(ad) { return '<svg class="i" aria-hidden="true"><use href="#i-' + ad + '"/></svg>'; }
  function sec(el) { if (!el) return; var r = document.createRange(); r.selectNodeContents(el); var s = getSelection(); s.removeAllRanges(); s.addRange(r); }
  function metinKopyala(t) {
    if (navigator.clipboard && navigator.clipboard.writeText) return navigator.clipboard.writeText(t);
    return new Promise(function (ok, hata) {
      var a = document.createElement('textarea'); a.value = t; a.setAttribute('readonly', ''); a.style.position = 'fixed'; a.style.opacity = '0';
      document.body.appendChild(a); a.select(); var b = false; try { b = document.execCommand('copy'); } catch (x) {} a.remove(); b ? ok() : hata();
    });
  }
  function resimKopyala(r) {
    if (!window.ClipboardItem || !navigator.clipboard || !navigator.clipboard.write) return Promise.reject(new Error('desteklenmiyor'));
    return navigator.clipboard.write([new ClipboardItem({ 'image/png': r.png() })]); // Safari: soz (promise) ayni tikta verilmeli
  }

  document.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-wa]'); if (!b) return;
    ev.preventDefault(); ev.stopPropagation();
    if (mesgul) return; mesgul = true;
    var id = b.dataset.wa, tel = telefon();
    b.classList.add('yukleniyor'); b.setAttribute('aria-busy', 'true');
    var paket;
    veriAl(id).then(function (p) { paket = p; return Promise.all(p.urunler.map(resimHazirla)); })
      .then(function (resimler) {
        if (!tel) { pencere(paket, resimler, false); return; }
        return paylas(paket, resimler).then(function () { resimler.forEach(function (r) { if (r) URL.revokeObjectURL(r.onizleme); }); },
          function () { pencere(paket, resimler, true); }); // hareket suresi dolduysa tek dokunusla
      })
      .catch(function (x) { bildir('WhatsApp: ' + (x && x.message ? x.message : 'hazırlanamadı.')); })
      .then(function () { mesgul = false; b.classList.remove('yukleniyor'); b.removeAttribute('aria-busy'); });
  }, true);
})();
