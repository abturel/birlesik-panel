/* Etiket Stüdyosu: "Dosyadan şablon oluştur" (Ahmet, 16.12.2026).
   - SVG (CorelDRAW, mm): yazılar alan atanmış yazı katmanı, şekiller (çerçeve, süs) 40 × 40 mm PNG zemine çizilir.
   - PNG/JPG: resim zemin olur; yazı alanları fareyle kutu çizilerek işaretlenir (istenirse yapay zekâ önerir; ücretli, yalnız düğmeyle).
   - Uzun isim: katmanın azami genişliği (maxWidth) aşılırsa yazı orantılı küçülür (engine.js fitText).
   Kayıt mevcut template_upload ile (zemin PNG + sahne). Kalıcı veri tarayıcıda tutulmaz. */
(function () {
  'use strict';
  var E = window.LabelEngine, K = window.KySablonDosya;
  if (!E || !K) return;
  var U = 10, SIZE = E.SIZE; // 1 mm = 10 birim; sayfa 400 birim = 40 mm
  var BAG = { gelin: 'name1', damat: 'name2', cift: 'names', tarih: 'date', bas_harf: 'initials', sabit: '' };
  var VARSAYILAN = { name1: 'Gelin', name2: 'Damat', names: 'Gelin & Damat', date: '', initials: 'G & D' };
  var ALAN = K.ALANLAR.filter(function (a) { return a[0] in BAG; });
  var dlg, kok, cv, ctx, fontlar = [], zemin = null, zeminBlob = null, katman = [], cizim = null, seciliK = -1, sayac = 0, resimMod = false;

  function h(tag, at, cocuk) {
    var el = document.createElement(tag);
    Object.keys(at || {}).forEach(function (k) { var v = at[k]; if (v === false || v == null) return; if (k === 'text') el.textContent = v; else if (k === 'class') el.className = v; else el.setAttribute(k, v === true ? '' : v); });
    (cocuk || []).forEach(function (c) { if (c) el.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return el;
  }
  function api(action, veri) {
    var o = { method: 'POST', headers: { 'X-CSRF-Token': window.ES_CSRF }, body: veri instanceof FormData ? veri : JSON.stringify(veri) };
    if (!(veri instanceof FormData)) o.headers['Content-Type'] = 'application/json';
    return fetch('api.php?action=' + action, veri === undefined ? {} : o).then(function (r) {
      return r.json().catch(function () { throw new Error('Sunucu yanıtı okunamadı.'); }).then(function (j) { if (!r.ok || j.ok === false) throw new Error(j.error || 'İşlem yapılamadı.'); return j; });
    });
  }
  function mesaj(t, tur) { var m = kok.querySelector('[data-msj]'); m.textContent = t || ''; m.hidden = !t; m.className = 'esd-msj' + (tur ? ' esd-msj--' + tur : ''); }
  var yuklu = {};
  function fontHazir(f) {
    if (yuklu[f]) return yuklu[f];
    yuklu[f] = ['GreatVibes', 'NotoSerif', 'Arial'].indexOf(f) >= 0 ? document.fonts.load('40px "' + f + '"')
      : new FontFace(E.fontFamily({ font: f }), 'url("media.php?file=' + encodeURIComponent(f) + '")').load().then(function (face) { document.fonts.add(face); });
    return yuklu[f].catch(function () { delete yuklu[f]; });
  }

  /* ---------- sahne ---------- */
  function ornekMetin(k) {
    var o = kok.querySelector('[data-ornek]'), g = o.querySelector('[name=g]').value.trim(), d = o.querySelector('[name=d]').value.trim(), t = o.querySelector('[name=t]').value.trim();
    var b = BAG[k.alan];
    return b === 'name1' ? g : b === 'name2' ? d : b === 'names' ? [g, d].filter(Boolean).join(' & ') : b === 'date' ? t
      : b === 'initials' ? [g, d].filter(Boolean).map(function (s) { return s.charAt(0).toLocaleUpperCase('tr'); }).join(' & ') : k.metin;
  }
  function yazi(k, metin) {
    return { id: k.id, locked: false, text: metin, binding: BAG[k.alan], x: +k.x.toFixed(2), y: +k.y.toFixed(2), size: Math.max(3, Math.min(300, +k.size.toFixed(2))), rotation: k.rot || 0, lineHeight: 1.2,
      font: k.font, color: k.renk || '#161616', align: k.hiza, bold: !!k.kalin, italic: !!k.italik, maxWidth: Math.max(0, Math.min(800, +(k.maxWidth || 0).toFixed(1))) };
  }
  function sahne(onizleme) {
    return { background: zemin ? '__zemin' : '', transparent: false, images: [], texts: katman.filter(function (k) { return !k.atla; }).map(function (k) {
      return yazi(k, onizleme ? ornekMetin(k) : (BAG[k.alan] ? VARSAYILAN[BAG[k.alan]] : k.metin));
    }) };
  }
  function ciz() {
    if (!ctx) return;
    var s = sahne(true);
    Promise.all(s.texts.map(function (t) { return fontHazir(t.font); })).then(function () {
      E.draw(ctx, { scene: s }, function () { return zemin; });
      ctx.save(); ctx.scale(E.PIXELS / SIZE, E.PIXELS / SIZE);
      katman.forEach(function (k, i) { if (!k.kutu) return; ctx.setLineDash([4, 3]); ctx.lineWidth = i === seciliK ? 2 : 1; ctx.strokeStyle = '#1e3a8a'; ctx.strokeRect(k.kutu.x, k.kutu.y, k.kutu.w, k.kutu.h);
        ctx.setLineDash([]); ctx.fillStyle = '#1e3a8a'; ctx.font = 'bold 11px sans-serif'; ctx.textAlign = 'left'; ctx.fillText(String(i + 1), k.kutu.x + 2, k.kutu.y + 12); });
      if (cizim) { ctx.setLineDash([4, 3]); ctx.strokeStyle = '#1e3a8a'; ctx.lineWidth = 1; ctx.strokeRect(cizim.x, cizim.y, cizim.w, cizim.h); }
      ctx.restore();
    });
  }

  /* ---------- katman listesi ---------- */
  function liste() {
    var g = kok.querySelector('[data-katman]'); g.textContent = '';
    if (!katman.length) { g.appendChild(h('p', { class: 'hint', text: resimMod ? 'Önizlemede yazı gelecek yere fareyle kutu çizin ya da yapay zekâdan öneri isteyin.' : 'Bu dosyada yazı yok.' })); return; }
    katman.forEach(function (k, i) {
      var al = h('select', { 'aria-label': 'Alan ' + (i + 1) });
      ALAN.forEach(function (a) { al.appendChild(h('option', { value: a[0], text: a[1] + (k.yer === a[0] ? ' ✓ {…}' : ''), selected: a[0] === k.alan })); });
      al.addEventListener('change', function () { k.alan = al.value; liste(); ciz(); });
      var fs = h('select', { 'aria-label': 'Font ' + (i + 1) });
      fontlar.forEach(function (f) { fs.appendChild(h('option', { value: f.id, text: f.ad, selected: f.id === k.font })); });
      fs.addEventListener('change', function () { k.font = fs.value; k.fontYok = false; liste(); ciz(); });
      var mt = h('input', { value: k.metin, maxlength: '200', 'aria-label': 'Sabit metin ' + (i + 1), disabled: k.alan !== 'sabit' });
      mt.addEventListener('input', function () { k.metin = mt.value; ciz(); });
      var mw = h('input', { type: 'number', min: '0', max: '80', step: '0.5', value: k.maxWidth ? (k.maxWidth / U).toFixed(1) : '', 'aria-label': 'Azami en mm ' + (i + 1) });
      mw.addEventListener('change', function () { k.maxWidth = (+mw.value || 0) * U; ciz(); });
      var sz = h('input', { type: 'number', min: '0.5', max: '30', step: '0.1', value: (k.size / U).toFixed(1), 'aria-label': 'Yazı boyu mm ' + (i + 1) });
      sz.addEventListener('change', function () { k.size = Math.max(0.3, +sz.value || 1) * U; ciz(); });
      var sil = h('button', { type: 'button', class: 'danger', text: 'Sil' });
      sil.addEventListener('click', function () { katman.splice(i, 1); seciliK = -1; liste(); ciz(); });
      var satir = h('div', { class: 'esd-satir' + (i === seciliK ? ' esd-satir--secili' : '') }, [
        h('b', { text: (i + 1) + '. ' + (k.kaynak === 'svg' ? '“' + k.metin.replace(/\n/g, ' ⏎ ') + '”' : 'Kutu' + (k.ai ? ' (yapay zekâ önerisi)' : '')) }),
        h('label', {}, ['Alan', al]), h('label', {}, ['Font', fs]), h('label', {}, ['Sabit metin', mt]), h('label', {}, ['Yazı boyu (mm)', sz]), h('label', {}, ['Azami en (mm)', mw]), sil,
        k.fontYok ? h('p', { class: 'esd-uyari', text: 'SVG’deki “' + k.fontAd + '” fontu stüdyoda yok: soldaki Fontlar bölümünden yükleyin (sonra bu pencereyi yeniden açın) ya da listeden seçin.' }) : null
      ]);
      satir.addEventListener('mouseenter', function () { seciliK = i; ciz(); });
      g.appendChild(satir);
    });
  }

  /* ---------- kutu cizme (PNG/JPG ve ek alan) ---------- */
  function birim(e) { var r = cv.getBoundingClientRect(); return { x: (e.clientX - r.left) * SIZE / r.width, y: (e.clientY - r.top) * SIZE / r.height }; }
  function kutudanKatman(b, alan, metin, ai) {
    var size = Math.max(30, Math.min(b.h * 0.72, 120));
    katman.push({ id: 'k' + (++sayac) + Date.now().toString(36), kaynak: 'kutu', ai: !!ai, alan: alan || 'cift', metin: metin || '', kutu: b, x: b.x + b.w / 2, y: b.y + b.h / 2,
      size: size, hiza: 'center', maxWidth: b.w, font: alan === 'tarih' ? 'NotoSerif' : 'GreatVibes', renk: '#161616' });
  }
  function kutuOlaylari() {
    var bas = null;
    cv.addEventListener('pointerdown', function (e) { if (!zemin && !katman.length) return; bas = birim(e); cizim = { x: bas.x, y: bas.y, w: 0, h: 0 }; try { cv.setPointerCapture(e.pointerId); } catch (x) { /* yoksay */ } });
    cv.addEventListener('pointermove', function (e) { if (!bas) return; var p = birim(e); cizim = { x: Math.min(bas.x, p.x), y: Math.min(bas.y, p.y), w: Math.abs(p.x - bas.x), h: Math.abs(p.y - bas.y) }; ciz(); });
    cv.addEventListener('pointerup', function () {
      if (!bas) return; var b = cizim; bas = null; cizim = null;
      if (b && b.w > 12 && b.h > 6) { kutudanKatman(b, katman.some(function (k) { return k.alan === 'cift'; }) ? 'tarih' : 'cift'); seciliK = katman.length - 1; liste(); }
      ciz();
    });
  }

  /* ---------- dosya ---------- */
  function sifirla() { zemin = null; zeminBlob = null; katman = []; seciliK = -1; resimMod = false; kok.querySelector('[data-uyarilar]').hidden = true; kok.querySelector('[data-ai]').hidden = true; }
  function pngYap(kaynak, w, hh) { var c = document.createElement('canvas'); c.width = w; c.height = hh; c.getContext('2d').drawImage(kaynak, 0, 0, w, hh); return c; }
  function blobAl(c) { return new Promise(function (ok) { c.toBlob(ok, 'image/png'); }); }
  function resimYukle(url) { return new Promise(function (ok, red) { var im = new Image(); im.onload = function () { ok(im); }; im.onerror = function () { red(new Error('Görsel okunamadı.')); }; im.src = url; }); }

  function svgOku(f) {
    return f.text().then(function (raw) {
      var a = K.analiz(raw), s = Math.min(40 / a.mmW, 40 / a.mmH), ox = (40 - a.mmW * s) / 2, oy = (40 - a.mmH * s) / 2, uy = a.uyarilar.slice();
      if (Math.abs(a.mmW - 40) > 0.5 || Math.abs(a.mmH - 40) > 0.5) uy.push('Dosya ' + a.mmW.toFixed(1) + ' × ' + a.mmH.toFixed(1) + ' mm; etiket 40 × 40 mm olduğu için orantılı ' + (s < 1 ? 'küçültüldü' : 'büyütüldü') + '.');
      a.metinler.forEach(function (m) {
        var size = m.punto * s * U, n = m.metin.split('\n').length, fid = K.fontEsle(m.font, fontlar);
        var bos = m.hiza === 'middle' ? 2 * Math.min(m.ax, a.mmW - m.ax) : m.hiza === 'start' ? a.mmW - m.ax : m.ax;
        katman.push({ id: 'k' + (++sayac) + Date.now().toString(36), kaynak: 'svg', alan: m.alan in BAG ? m.alan : 'sabit', yer: m.yer, metin: m.metin,
          x: (ox + m.ax * s) * U, y: (oy + m.ay * s) * U - size * 0.32 + (n - 1) / 2 * size * 1.2, size: size, rot: m.rot,
          hiza: ({ start: 'left', middle: 'center', end: 'right' })[m.hiza], maxWidth: m.alan === 'sabit' ? 0 : Math.max(m.kutu.w, bos - 2) * s * U,
          font: fid || 'GreatVibes', fontYok: !fid, fontAd: m.font, renk: m.renk, kalin: m.kalin, italik: m.italik });
        if (!(m.alan in BAG)) uy.push('“' + m.metin + '” tepsi/folyo alanı; etikette sabit metin olarak alındı.');
      });
      var svgS = a.sekilSvg(), c = document.createElement('canvas'); c.width = E.PIXELS; c.height = E.PIXELS;
      var bitti = function () { zemin = c; return blobAl(c).then(function (b) { zeminBlob = b; return uy; }); };
      if (!svgS) return bitti();
      var url = URL.createObjectURL(new Blob([svgS], { type: 'image/svg+xml' })), px = E.PIXELS / 40;
      return resimYukle(url).then(function (im) { c.getContext('2d').drawImage(im, ox * px, oy * px, a.mmW * s * px, a.mmH * s * px); URL.revokeObjectURL(url); return bitti(); },
        function () { URL.revokeObjectURL(url); uy.push('Şekiller zemine çizilemedi.'); return bitti(); });
    });
  }
  function resimOku(f) {
    resimMod = true;
    var url = URL.createObjectURL(f);
    return resimYukle(url).then(function (im) {
      URL.revokeObjectURL(url);
      var w = im.naturalWidth, hh = im.naturalHeight, k = Math.min(1, 2400 / Math.max(w, hh)), c = pngYap(im, Math.round(w * k), Math.round(hh * k));
      zemin = c; kok.querySelector('[data-ai]').hidden = false;
      var uy = []; if (Math.abs(w / hh - 1) > 0.03) uy.push('Görsel kare değil; 40 × 40 mm etikete ortalanır, kalan alan boş kalır.');
      if (Math.max(w, hh) < 472) uy.push('Görsel küçük (' + w + ' × ' + hh + ' px); baskıda bulanık olabilir. En az 472 × 472 px önerilir.');
      return blobAl(c).then(function (b) { zeminBlob = b; return uy; });
    });
  }
  function dosyaSec(f) {
    mesaj(''); sifirla(); kok.querySelector('[data-sonuc]').hidden = true;
    var svg = /\.svg$/i.test(f.name) || f.type === 'image/svg+xml', res = /^image\/(png|jpeg|webp)$/.test(f.type) || /\.(png|jpe?g|webp)$/i.test(f.name);
    if (!svg && !res) { mesaj('SVG, PNG ya da JPG seçin.', 'hata'); return; }
    if (f.size > 10000000) { mesaj('Dosya en fazla 10 MB olabilir.', 'hata'); return; }
    (svg ? svgOku(f) : resimOku(f)).then(function (uy) {
      kok.querySelector('[data-ad]').value = f.name.replace(/\.[^.]+$/, '').replace(/[_-]+/g, ' ').trim().slice(0, 150);
      var ul = kok.querySelector('[data-uyarilar]'); ul.textContent = ''; uy.forEach(function (u) { ul.appendChild(h('li', { text: u })); }); ul.hidden = !uy.length;
      kok.querySelector('[data-ipucu]').textContent = svg ? 'Yazılar SVG’den alındı; ek yazı alanı için önizlemede kutu çizebilirsiniz.' : 'Yazı gelecek yerleri önizlemede fareyle kutu çizerek işaretleyin.';
      kok.querySelector('[data-sonuc]').hidden = false; liste(); ciz();
    }).catch(function (x) { mesaj(x.message, 'hata'); });
  }

  function aiOner(btn) {
    if (!zemin) return;
    if (!confirm('Görsel yapay zekâya (OpenAI, sunucudaki anahtar) gönderilecek; ücretli bir istektir. Devam edilsin mi?')) return;
    var k = Math.min(1, 1024 / Math.max(zemin.width, zemin.height)), c = pngYap(zemin, Math.round(zemin.width * k), Math.round(zemin.height * k));
    btn.disabled = true; mesaj('Yapay zekâ alanları arıyor…');
    api('ai_alan', { image: c.toDataURL('image/jpeg', 0.85) }).then(function (j) {
      var b = E.fitImage(zemin.width, zemin.height);
      katman = katman.filter(function (x) { return !x.ai; });
      j.alanlar.forEach(function (a) { kutudanKatman({ x: b.x + a.x * b.w, y: b.y + a.y * b.h, w: a.w * b.w, h: a.h * b.h }, a.alan, a.metin, true); });
      liste(); ciz();
      mesaj(j.alanlar.length ? j.alanlar.length + ' alan önerildi; kutuları ve alanları kontrol edip düzeltin.' + (j.notlar ? ' Not: ' + j.notlar : '') : 'Yapay zekâ alan bulamadı; kutuları elle çizin.', 'tamam');
    }).catch(function (x) { mesaj(x.message, 'hata'); }).then(function () { btn.disabled = false; });
  }

  function kaydet(btn) {
    var ad = kok.querySelector('[data-ad]').value.trim(); if (!ad) { mesaj('Şablon adı yazın.', 'hata'); return; }
    if (!zeminBlob) { mesaj('Önce dosya seçin.', 'hata'); return; }
    var s = sahne(false); s.background = ''; if (!s.texts.length && !confirm('Şablonda yazı alanı yok; yalnız zemin olarak kaydedilsin mi?')) return;
    var fd = new FormData(); fd.append('name', ad); fd.append('file', zeminBlob, 'sablon.png'); fd.append('scene', JSON.stringify(s));
    btn.disabled = true;
    api('template_upload', fd).then(function () { mesaj('Şablon kaydedildi. Sayfa yenileniyor…', 'tamam'); setTimeout(function () { location.reload(); }, 900); })
      .catch(function (x) { mesaj(x.message, 'hata'); btn.disabled = false; });
  }

  function kur() {
    dlg = h('dialog', { class: 'esd', 'aria-labelledby': 'esd-baslik' }); kok = h('div', { class: 'esd-ic' }); dlg.appendChild(kok);
    kok.innerHTML =
      '<div class="esd-bas"><div><small>DOSYADAN ŞABLON</small><h2 id="esd-baslik">Etiket şablonu oluştur</h2></div><button type="button" data-kapat aria-label="Kapat">✕</button></div>' +
      '<div class="esd-ust"><label>SVG, PNG ya da JPG<input type="file" accept=".svg,.png,.jpg,.jpeg,.webp,image/svg+xml,image/png,image/jpeg,image/webp" data-dosya></label>' +
      '<p class="esd-not">SVG (CorelDRAW, mm, <b>metinler eğriye çevrilmeden</b>): yazılar alan olarak, çerçeve/süs zemin olarak alınır; {gelin} {damat} {tarih} yer tutucuları kendiliğinden eşlenir. ' +
      'PNG/JPG: resim zemin olur, yazı alanlarını kutu çizerek işaretlersiniz. Bu şablonlar etiket ve baskı içindir; kesim folyosu için folyo stüdyosuna SVG verin.</p></div>' +
      '<p class="esd-msj" data-msj hidden role="status" aria-live="polite"></p>' +
      '<div data-sonuc hidden><ul class="esd-uyarilar" data-uyarilar hidden></ul><div class="esd-govde">' +
      '<div class="esd-sol"><canvas width="' + E.PIXELS + '" height="' + E.PIXELS + '" class="esd-tuval" aria-label="Önizleme: yazı alanı için kutu çizin"></canvas><p class="esd-not" data-ipucu></p>' +
      '<div class="esd-ornek" data-ornek><label>Gelin<input name="g" value="Cansu"></label><label>Damat<input name="d" value="Ahmet"></label><label>Tarih<input name="t" value="10.10.2026"></label></div>' +
      '<div class="esd-dugmeler"><button type="button" data-uzun>Uzun isim dene</button><button type="button" data-kisa>Kısa isim</button><button type="button" data-ai hidden>✦ Yapay zekâ ile alan öner</button></div></div>' +
      '<div class="esd-sag"><h3>Yazı alanları</h3><div data-katman></div></div></div>' +
      '<div class="esd-kaydet"><label>Şablon adı (kodu)<input data-ad maxlength="150" placeholder="ET-30 · Pembe çiçek"></label><button type="button" class="primary" data-kaydet>Şablonu kaydet</button></div></div>';
    document.body.appendChild(dlg);
    cv = kok.querySelector('canvas'); ctx = cv.getContext('2d'); kutuOlaylari();
    kok.querySelector('[data-kapat]').addEventListener('click', function () { dlg.close(); });
    kok.querySelector('[data-dosya]').addEventListener('change', function (e) { if (e.target.files[0]) dosyaSec(e.target.files[0]); });
    kok.querySelector('[data-kaydet]').addEventListener('click', function (e) { kaydet(e.currentTarget); });
    kok.querySelector('[data-ai]').addEventListener('click', function (e) { aiOner(e.currentTarget); });
    var o = kok.querySelector('[data-ornek]'), zam; o.addEventListener('input', function () { clearTimeout(zam); zam = setTimeout(ciz, 200); });
    var set = function (g, d) { o.querySelector('[name=g]').value = g; o.querySelector('[name=d]').value = d; ciz(); };
    kok.querySelector('[data-uzun]').addEventListener('click', function () { set('Ayşegül Nurefşan', 'Muhammed Mustafa Kemal'); });
    kok.querySelector('[data-kisa]').addEventListener('click', function () { set('Ece', 'Ali'); });
  }
  function ac() {
    if (!dlg) kur();
    mesaj(''); sifirla(); kok.querySelector('[data-sonuc]').hidden = true; kok.querySelector('[data-dosya]').value = '';
    fetch('api.php?action=load').then(function (r) { return r.json(); }).then(function (j) {
      fontlar = [{ id: 'GreatVibes', ad: 'Great Vibes' }, { id: 'NotoSerif', ad: 'Noto Serif' }, { id: 'Arial', ad: 'Arial' }].concat((j.fonts || []).map(function (f) { return { id: f.file, ad: f.name }; }));
    }).catch(function () { mesaj('Font listesi alınamadı.', 'hata'); });
    dlg.showModal();
  }
  var yer = document.getElementById('manageTemplates') || document.getElementById('addTemplate');
  if (yer) { var b = h('button', { type: 'button', class: 'wide', id: 'dosyadanSablon', text: '⇪ Dosyadan şablon oluştur' }); b.addEventListener('click', ac); yer.insertAdjacentElement('afterend', b); }
  window.EtiketDosyadan = { ac: ac, _katman: function () { return katman; }, _sahne: sahne };
})();
