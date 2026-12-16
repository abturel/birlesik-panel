/* Folyo studyosu: "Dosyadan şablon oluştur" (Ahmet, 16.12.2026). SVG (CorelDRAW, mm, metinler eğriye çevrilmemiş) ->
   metinler alan atanarak yazı nesnesi, şekiller sabit kesim parçası. PNG/JPG kesimde kullanılamaz (Etiket Stüdyosu).
   Önizleme folyo motoruyla (window.FolyoEngine); kayıt mevcut API (template_save, tur_bagla, font_upload). */
(function () {
  'use strict';
  var E = window.FolyoEngine, K = window.KySablonDosya, STUDYO = window.FOLYO_STUDYO || 'cicek_cikolata';
  if (!E || !K) return;
  var TEPSI = { soz_tepsisi: 1, damat_tepsisi: 1, fincan_bardagi: 1, fincan_tabagi: 1, damat_pecetesi: 1, cezve: 1, yuzuk: 1 };
  var dlg, kok, durum = null, fontlar = [], turler = [], sablonlar = [], sayac = 0, PT = 25.4 / 72;
  /* Elle ölçü (Ahmet, 16.12.2026): SVG değerleri başlangıçtır; elle girilen her değer m.elle'ye yazılır, şablonda n.elle olarak saklanır
     ve "Mevcut şablonu güncelle"de yeni SVG'nin üstüne korunur. */
  function elleEkle(m, k) { m.elle = m.elle || []; if (m.elle.indexOf(k) < 0) m.elle.push(k); }
  var ELLE_AD = { font: 'font', size: 'punto', olcu: 'en/boy', maxw: 'azami en', maxh: 'azami boy', lh: 'satır aralığı', align: 'hiza', konum: 'konum', rotation: 'açı' };

  function h(tag, at, cocuk) {
    var el = document.createElement(tag);
    Object.keys(at || {}).forEach(function (k) { var v = at[k]; if (v === false || v == null) return; if (k === 'text') el.textContent = v; else if (k === 'class') el.className = v; else el.setAttribute(k, v === true ? '' : v); });
    (cocuk || []).forEach(function (c) { if (c) el.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return el;
  }
  function api(action, veri) {
    var o = veri === undefined ? {} : { method: 'POST', headers: { 'X-CSRF-Token': window.FOLYO_CSRF }, body: veri instanceof FormData ? veri : JSON.stringify(veri) };
    if (veri !== undefined && !(veri instanceof FormData)) o.headers['Content-Type'] = 'application/json';
    return fetch('api.php?studyo=' + encodeURIComponent(STUDYO) + '&action=' + action, o).then(function (r) {
      return r.json().catch(function () { throw new Error('Sunucu yanıtı okunamadı.'); }).then(function (j) { if (!r.ok || j.ok === false) throw new Error(j.error || 'İşlem yapılamadı.'); return j; });
    });
  }
  function fontListesi() {
    return api('load').then(function (j) {
      fontlar = [{ id: 'great', ad: 'Great Vibes' }, { id: 'serif', ad: 'Noto Serif' }].concat(j.fonts.map(function (f) { return { id: String(f.id), ad: f.name }; }));
      sablonlar = j.templates || [];
      if (kok) { var s = kok.querySelector('[data-hedef]'), v = s.value; s.length = 1; sablonlar.forEach(function (t) { s.appendChild(h('option', { value: t.id, text: 'Güncelle: ' + t.title + (t.data.dogrulanmadi ? ' (ölçü doğrulanmadı)' : '') })); }); s.value = v; }
    });
  }
  function mesaj(t, tur) { var m = kok.querySelector('[data-msj]'); m.textContent = t || ''; m.hidden = !t; m.className = 'dsy-msj' + (tur ? ' dsy-msj--' + tur : ''); }

  /* ---------- alan -> motor metni ---------- */
  function motorMetni(m) {
    if (m.yer) return m.metin.replace(/\{\s*([a-z0-9_]+)\s*\}/gi, function (t, ad) {
      var a = K.YER[ad.toLowerCase()];
      return a === 'gelin' ? '{isim1}' : a === 'damat' ? '{isim2}' : a === 'cift' ? '{isimler}' : a === 'tarih' ? '{tarih}' : TEPSI[a] ? '{isimler}'
        : a === 'bas_harf' ? (ad === 'bas1' ? '{bas1}' : ad === 'bas2' ? '{bas2}' : '{bas1} & {bas2}') : t;
    });
    switch (m.alan) {
      case 'gelin': return '{isim1}'; case 'damat': return '{isim2}'; case 'cift': return '{isimler}'; case 'tarih': return '{tarih}';
      case 'bas_harf': return /&/.test(m.metin) ? '{bas1} & {bas2}' : '{bas1}{bas2}';
      case 'sabit': return m.metin;
      default: return TEPSI[m.alan] ? '{isimler}' : m.metin;
    }
  }
  function sablon() {
    var d = durum, nodes = [];
    d.metinler.forEach(function (m) {
      if (m.atla) return;
      var n = { id: m.eskiId || 'd' + (++sayac) + Math.random().toString(36).slice(2, 8), type: 'text', text: motorMetni(m), font: m.fontId || 'great', size: Math.max(0.1, +(+m.punto > 0 ? +m.punto : m.svgPunto).toFixed(3)),
        x: +(m.konum ? m.konum.x : m.ax).toFixed(3), y: +(m.konum ? m.konum.y : m.kutu.y + m.kutu.h / 2).toFixed(3), rotation: m.rot || 0, alan: m.alan };
      if (m.hiza !== 'middle') n.align = m.hiza;
      if (+m.maxw > 0) n.maxw = +(+m.maxw).toFixed(2);
      if (+m.maxh > 0) n.maxh = +(+m.maxh).toFixed(2);
      if (+m.lh > 0) n.lh = +m.lh;
      if (m.kilit === false && (+m.en > 0 || +m.boy > 0)) n.esnek = Object.assign({}, +m.en > 0 ? { w: +m.en } : {}, +m.boy > 0 ? { h: +m.boy } : {});
      else if (+m.en > 0) n.measure = { axis: 'width', target: +m.en }; else if (+m.boy > 0) n.measure = { axis: 'height', target: +m.boy };
      if (m.elle && m.elle.length) n.elle = m.elle.slice();
      nodes.push(n);
    });
    if (d.sekiller && kok.querySelector('[data-sekil]').checked) d.sekiller.forEach(function (s) { nodes.push(Object.assign({}, s, { id: 'p' + (++sayac) + Math.random().toString(36).slice(2, 8) })); });
    var t = { category: kok.querySelector('[data-grup]').value.trim(), rank: 999999, model: 2, scope: 'natural', groups: [], axis: 'width', target: 80, nodes: nodes };
    var o = d.olcu; if (o && (+o.w > 0 || +o.h > 0)) t.olcu = o.kilit === false ? Object.assign({ kilit: false }, +o.w > 0 ? { w: +o.w } : {}, +o.h > 0 ? { h: +o.h } : {}) : (+o.w > 0 ? { kilit: true, w: +o.w } : { kilit: true, h: +o.h });
    var es = guncellenen(); if (es) { // guncelleme: eski sablonun grubu/sirasi ve uyeleri hala var olan gruplari kalir
      t.rank = es.data.rank != null ? es.data.rank : t.rank;
      var ids = {}; nodes.forEach(function (n) { ids[n.id] = 1; });
      t.groups = (es.data.groups || []).filter(function (g) { return g.ids.every(function (i) { return ids[i]; }); });
    }
    return t;
  }

  /* ---------- onizleme ---------- */
  var cizSira = 0;
  function onizle() {
    if (!durum) return;
    var no = ++cizSira, kutu = kok.querySelector('[data-onizle]'), bilgi = kok.querySelector('[data-olcu]');
    var t = sablon(); if (!t.nodes.length) { kutu.textContent = 'Önizlenecek nesne yok.'; return; }
    var tepsi = durum.metinler.some(function (m) { return !m.atla && TEPSI[m.alan]; });
    var o = kok.querySelector('[data-ornek]'), g = o.querySelector('[name=g]').value, dm = o.querySelector('[name=d]').value, tr = o.querySelector('[name=t]').value, mt = o.querySelector('[name=m]').value;
    var v = tepsi ? { name1: mt, name2: '', date: tr, names: mt } : { name1: g, name2: dm, date: tr };
    Promise.all(t.nodes.filter(function (n) { return n.type === 'text'; }).map(function (n) { return E.font(n.font); })).then(function () { return E.render(t, v, false); }).then(function (r) {
      if (no !== cizSira) { r.item.remove(); return; }
      kutu.innerHTML = E.cetvelSvg([E.itemData(r.item)], r.width, r.height); r.item.remove();
      var o = durum.olcu || {}; kok.querySelector('[data-tw]').placeholder = o.w ? '' : r.width.toFixed(1); kok.querySelector('[data-th]').placeholder = o.h ? '' : r.height.toFixed(1);
      bilgi.textContent = 'Çıktı: ' + r.width.toFixed(1) + ' × ' + r.height.toFixed(1) + ' mm (dosya sayfası ' + durum.mmW.toFixed(1) + ' × ' + durum.mmH.toFixed(1) + ' mm)';
    }).catch(function (x) { if (no === cizSira) { kutu.textContent = ''; bilgi.textContent = ''; mesaj(x.message, 'hata'); } });
  }

  /* ---------- metin tablosu ---------- */
  function fontSec(m) {
    var s = h('select', { 'aria-label': 'Font: ' + m.metin });
    fontlar.forEach(function (f) { s.appendChild(h('option', { value: f.id, text: f.ad, selected: f.id === m.fontId })); });
    s.addEventListener('change', function () { m.fontId = s.value; m.fontYok = false; tabloCiz(); onizle(); });
    return s;
  }
  function alanSec(m) {
    var s = h('select', { 'aria-label': 'Alan: ' + m.metin, disabled: m.yer === 'karma' });
    if (m.yer === 'karma') { s.appendChild(h('option', { text: 'Yer tutucular (otomatik)' })); return s; }
    var sira = K.ALANLAR.slice().sort(function (a, b) { return STUDYO === 'tepsi' ? (b[2] || 0) - (a[2] || 0) : (a[2] || 0) - (b[2] || 0); });
    sira.forEach(function (a) { s.appendChild(h('option', { value: a[0], text: a[1] + (m.yer === a[0] ? ' ✓ {…}' : ''), selected: a[0] === m.alan })); });
    s.addEventListener('change', function () { m.alan = s.value; tabloCiz(); onizle(); });
    return s;
  }
  function tabloCiz() {
    var g = kok.querySelector('[data-metinler]'); g.textContent = '';
    if (!durum.metinler.length) { g.appendChild(h('p', { class: 'hint', text: 'Bu dosyada düzenlenebilir yazı yok.' })); return; }
    var zam;
    function sayi(m, alan, etiket, elleK, adim, donus) { // donus: gosterim <-> saklama (punto pt <-> mm)
      var v = m[alan], gos = v === '' || v == null || !(+v > 0) ? '' : donus ? (+donus.gos(+v)).toFixed(1) : String(+(+v).toFixed(2));
      var i = h('input', { type: 'number', min: '0', max: '3000', step: adim || '0.5', value: gos, placeholder: alan === 'lh' ? '1.25' : 'serbest', 'aria-label': etiket + ': ' + m.metin });
      i.addEventListener('input', function () { m[alan] = i.value === '' ? '' : donus ? donus.sak(+i.value) : +i.value; elleEkle(m, elleK); clearTimeout(zam); zam = setTimeout(onizle, 250); });
      i.addEventListener('change', function () { tabloCiz(); });
      return h('label', {}, [etiket, i]);
    }
    durum.metinler.forEach(function (m) {
      var at = h('input', { type: 'checkbox', checked: !m.atla, 'aria-label': 'Kullan: ' + m.metin });
      at.addEventListener('change', function () { m.atla = !at.checked; onizle(); });
      var hz = h('select', { 'aria-label': 'Hizalama: ' + m.metin });
      [['middle', 'Orta'], ['start', 'Sola'], ['end', 'Sağa']].forEach(function (a) { hz.appendChild(h('option', { value: a[0], text: a[1], selected: a[0] === m.hiza })); });
      hz.addEventListener('change', function () { // hiza noktasi: kutunun kenari / ortasi
        var k = m.kutu; m.hiza = hz.value; m.ax = hz.value === 'start' ? k.x : hz.value === 'end' ? k.x + k.w : k.x + k.w / 2; if (m.konum) m.konum.x = m.ax; elleEkle(m, 'align'); onizle();
      });
      var kl = h('input', { type: 'checkbox', checked: m.kilit !== false, 'aria-label': 'Oran kilidi: ' + m.metin });
      kl.addEventListener('change', function () { m.kilit = kl.checked; if (m.kilit && +m.en > 0) m.boy = ''; elleEkle(m, 'olcu'); tabloCiz(); onizle(); });
      g.appendChild(h('div', { class: 'dsy-satir' + (m.atla ? ' dsy-satir--atla' : '') }, [
        h('label', { class: 'dsy-kullan' }, [at, h('b', { text: m.metin.replace(/\n/g, ' ⏎ ') })]),
        h('span', { class: 'dsy-bilgi', text: 'SVG: ' + (m.svgPunto / PT).toFixed(1) + ' pt · ' + ({ start: 'sola', middle: 'ortaya', end: 'sağa' })[m.svgHiza] + ' hizalı' + (m.rot ? ' · ' + m.rot + '°' : '') }),
        h('label', {}, ['Alan', alanSec(m)]),
        h('label', {}, ['Font', fontSec(m)]),
        sayi(m, 'punto', 'Punto (pt)', 'size', '0.5', { gos: function (v) { return v / PT; }, sak: function (v) { return v > 0 ? v * PT : m.svgPunto; } }),
        sayi(m, 'lh', 'Satır aralığı', 'lh', '0.05'),
        h('label', {}, ['Hizalama', hz]),
        sayi(m, 'maxw', 'Azami en (mm)', 'maxw'),
        sayi(m, 'maxh', 'Azami boy (mm)', 'maxh'),
        sayi(m, 'en', 'Sabit en (mm)', 'olcu', '0.1'),
        sayi(m, 'boy', 'Sabit boy (mm)', 'olcu', '0.1'),
        h('label', { class: 'inline dsy-kilit' }, [kl, 'En-boy oran kilidi']),
        m.elle && m.elle.length ? h('p', { class: 'dsy-elle', text: (m.korunan && m.korunan.length ? 'Eski şablondan korunan elle değerler: ' + m.korunan.map(function (k) { return ELLE_AD[k] || k; }).join(', ') + '. ' : '') + 'Elle: ' + m.elle.map(function (k) { return ELLE_AD[k] || k; }).join(', ') + ' (öncelikli).' }) : null,
        m.fontYok ? h('p', { class: 'dsy-uyari', text: 'SVG’deki “' + m.font + '” fontu stüdyoda yok. Aşağıdan yükleyin ya da listeden seçin.' }) : null
      ]));
    });
    var eksik = {}; durum.metinler.forEach(function (m) { if (m.fontYok && m.font) eksik[m.font] = 1; });
    var fy = kok.querySelector('[data-fontyukle]'); fy.hidden = !Object.keys(eksik).length;
    fy.querySelector('[data-fontad]').value = Object.keys(eksik)[0] || '';
  }

  /* ---------- dosya ---------- */
  function dosyaOku(f) {
    mesaj(''); durum = null;
    kok.querySelector('[data-sonuc]').hidden = true;
    if (/\.(png|jpe?g|webp)$/i.test(f.name) || /^image\/(png|jpeg|webp)$/.test(f.type)) {
      mesaj('PNG/JPG kesim folyosu için kullanılamaz: kesim makinesi vektör yol ister. Kesim şablonu için CorelDRAW’dan SVG verin (metinleri eğriye çevirmeden). PNG/JPG şablonlar etiket ve baskı içindir: Etiket Stüdyosu → Dosyadan şablon oluştur.', 'uyari');
      return;
    }
    if (!/\.svg$/i.test(f.name) && f.type !== 'image/svg+xml') { mesaj('SVG dosyası seçin.', 'hata'); return; }
    f.text().then(function (raw) {
      var a = K.analiz(raw);
      a.metinler.forEach(function (m) {
        m.fontId = K.fontEsle(m.font, fontlar); m.fontYok = !m.fontId; if (!m.fontId) m.fontId = fontlar[0].id;
        // azami en: SVG textLength yoksa sayfaya sigan en (hizaya gore), 1 mm pay
        var bos = m.hiza === 'middle' ? 2 * Math.min(m.ax, a.mmW - m.ax) : m.hiza === 'start' ? a.mmW - m.ax : m.ax;
        m.maxw = m.alan === 'sabit' ? '' : Math.max(m.kutu.w, bos - 2);
        m.svgPunto = m.punto; m.svgHiza = m.hiza; m.kilit = true; m.elle = [];
      });
      a.ham = JSON.parse(JSON.stringify(a.metinler)); a.olcu = { kilit: true };
      var uy = a.uyarilar.slice();
      a.sekiller = null;
      if (a.sekilSayi) {
        try {
          var svgS = a.sekilSvg({ beyazAtla: true });
          if (svgS) { var n = E.importSvg(svgS, 'great', { atla: true }); a.sekiller = n.length ? n : null;
            if (n.atlanan) uy.push(n.atlanan + ' şekil yalnız çizgi/kontur ya da açık çizgi olduğu için kesime alınmadı (CorelDRAW: Nesne → Konturu nesneye dönüştür).'); }
          if (a.sekil.beyaz) uy.push(a.sekil.beyaz + ' beyaz dolgulu şekil (zemin) kesime alınmadı.');
        } catch (x) { uy.push('Şekiller alınamadı: ' + x.message); }
      }
      durum = a;
      kok.querySelector('[data-ad]').value = f.name.replace(/\.svg$/i, '').replace(/[_-]+/g, ' ').trim().slice(0, 150);
      var ul = kok.querySelector('[data-uyarilar]'); ul.textContent = ''; uy.forEach(function (u) { ul.appendChild(h('li', { text: u })); }); ul.hidden = !uy.length;
      kok.querySelector('[data-ozet]').textContent = a.mmW.toFixed(1) + ' × ' + a.mmH.toFixed(1) + ' mm · ' + a.metinler.length + ' yazı · ' + (a.sekiller ? a.sekiller.length : 0) + ' kesilecek şekil';
      var sk = kok.querySelector('[data-sekil]'); sk.checked = !!a.sekiller; sk.disabled = !a.sekiller;
      kok.querySelector('[data-hedef]').value = ''; olcuAlanlari();
      tabloCiz(); kok.querySelector('[data-sonuc]').hidden = false; onizle();
    }).catch(function (x) { mesaj(x.message, 'hata'); });
  }

  /* ---------- mevcut sablonu guncelle: elle degerler korunur ---------- */
  function guncellenen() { var id = kok.querySelector('[data-hedef]').value; return id ? sablonlar.filter(function (t) { return String(t.id) === id; })[0] || null : null; }
  function hedefSec() {
    var es = guncellenen(); if (!durum) return;
    durum.metinler = JSON.parse(JSON.stringify(durum.ham)); durum.olcu = { kilit: true };
    durum.metinler.forEach(function (m) { delete m.eskiId; m.korunan = []; });
    if (es) {
      kok.querySelector('[data-ad]').value = es.title; kok.querySelector('[data-grup]').value = es.data.category || '';
      if (es.data.olcu) durum.olcu = JSON.parse(JSON.stringify(es.data.olcu));
      var eski = (es.data.nodes || []).filter(function (n) { return n.type === 'text'; }), kul = {}, sayi = 0;
      var bul = function (f) { for (var i = 0; i < eski.length; i++) if (!kul[i] && f(eski[i])) { kul[i] = 1; return eski[i]; } return null; };
      durum.metinler.forEach(function (m) {
        if (m.atla) return;
        var o = bul(function (n) { return n.alan && n.alan === m.alan; }) || bul(function (n) { return n.text === motorMetni(m); }) || bul(function () { return true; });
        if (!o) return;
        m.eskiId = o.id; var k = (o.elle || []).slice(); m.korunan = k; m.elle = k.slice();
        k.forEach(function (e) {
          if (e === 'font') { m.fontId = o.font; m.fontYok = false; }
          else if (e === 'size') m.punto = o.size;
          else if (e === 'olcu') { m.kilit = !o.esnek; m.en = o.esnek ? o.esnek.w || '' : o.measure && o.measure.axis === 'width' ? o.measure.target : ''; m.boy = o.esnek ? o.esnek.h || '' : o.measure && o.measure.axis === 'height' ? o.measure.target : ''; }
          else if (e === 'maxw') m.maxw = o.maxw || ''; else if (e === 'maxh') m.maxh = o.maxh || ''; else if (e === 'lh') m.lh = o.lh || '';
          else if (e === 'align') { m.hiza = o.align || 'middle'; m.ax = m.hiza === 'start' ? m.kutu.x : m.hiza === 'end' ? m.kutu.x + m.kutu.w : m.kutu.x + m.kutu.w / 2; } // konum yeni SVG'den (konum elle degilse)
          else if (e === 'konum') m.konum = { x: o.x, y: o.y };
          else if (e === 'rotation') m.rot = o.rotation || 0;
        });
        if (k.length) sayi++;
      });
      mesaj('“' + es.title + '” güncellenecek: ' + sayi + ' yazıda elle girilmiş değerler korunuyor; geri kalan ölçüler yeni SVG’den.' + (es.data.dogrulanmadi ? ' Kaydedince “ölçü doğrulanmadı” işareti kalkar.' : ''), 'tamam');
    } else mesaj('');
    olcuAlanlari(); tabloCiz(); onizle();
  }
  function olcuAlanlari() {
    var o = durum.olcu || {}; kok.querySelector('[data-tw]').value = o.w || ''; kok.querySelector('[data-th]').value = o.h || ''; kok.querySelector('[data-tk]').checked = o.kilit !== false;
  }
  function olcuDegis(son) {
    var w = +kok.querySelector('[data-tw]').value || 0, hh = +kok.querySelector('[data-th]').value || 0, kilit = kok.querySelector('[data-tk]').checked;
    durum.olcu = kilit ? (son === 'h' ? (hh > 0 ? { kilit: true, h: hh } : { kilit: true }) : (w > 0 ? { kilit: true, w: w } : hh > 0 ? { kilit: true, h: hh } : { kilit: true })) : { kilit: false, w: w || '', h: hh || '' };
    olcuAlanlari(); onizle();
  }

  function fontYukle() {
    var fi = kok.querySelector('[data-fontdosya]'), f = fi.files[0]; if (!f) { mesaj('Font dosyası (TTF/OTF) seçin.', 'hata'); return; }
    var ad = kok.querySelector('[data-fontad]').value.trim() || f.name.replace(/\.[^.]+$/, '');
    var fd = new FormData(); fd.append('font', f); fd.append('name', ad);
    api('font_upload', fd).then(function (j) {
      return fontListesi().then(function () {
        var yeni = String(j.id); durum.metinler.concat(durum.ham || []).forEach(function (m) { if (m.fontYok && K.fontEsle(m.font, [{ id: yeni, ad: ad }])) { m.fontId = yeni; m.fontYok = false; } });
        fi.value = ''; tabloCiz(); onizle(); mesaj('Font yüklendi: ' + ad, 'tamam');
      });
    }).catch(function (x) { mesaj(x.message, 'hata'); });
  }

  function kaydet(btn) {
    var ad = kok.querySelector('[data-ad]').value.trim(); if (!ad) { mesaj('Şablon adı yazın.', 'hata'); return; }
    var t = sablon(); if (!t.nodes.length) { mesaj('Şablonda nesne yok.', 'hata'); return; }
    if (durum.metinler.some(function (m) { return !m.atla && m.fontYok; }) && !confirm('Bazı yazıların fontu stüdyoda yok; seçili yedek fontla kaydedilsin mi?')) return;
    var tur = kok.querySelector('[data-tur]').value, es = guncellenen();
    if (es && !confirm('“' + es.title + '” şablonu bu SVG ile güncellensin mi? Elle girdiğiniz değerler korunur; kesilmiş işler değişmez.')) return;
    btn.disabled = true;
    api('template_save', { id: es ? es.id : 0, title: ad, data: t }).then(function (j) {
      return tur ? api('tur_bagla', { sablon_id: j.id, tur_id: +tur }).then(function () { return j; }) : j;
    }).then(function () {
      mesaj('Şablon ' + (es ? 'güncellendi' : 'kaydedildi') + (tur ? ' ve kaleme bağlandı' : '') + '. Ürün eşlemede seçilebilir. Sayfa yenileniyor…', 'tamam');
      setTimeout(function () { location.reload(); }, 900);
    }).catch(function (x) { mesaj(x.message, 'hata'); btn.disabled = false; });
  }

  function kur() {
    dlg = h('dialog', { class: 'editor-dialog dsy', 'aria-labelledby': 'dsy-baslik' });
    kok = h('div', { class: 'dsy-ic' });
    dlg.appendChild(kok);
    kok.innerHTML =
      '<div class="dialog-heading"><div><span class="eyebrow">DOSYADAN ŞABLON</span><h2 id="dsy-baslik"></h2></div><button type="button" data-kapat aria-label="Kapat">✕</button></div>' +
      '<div class="dsy-ust"><label class="dsy-dosya">SVG dosyası<input type="file" accept=".svg,image/svg+xml,.png,.jpg,.jpeg,image/png,image/jpeg" data-dosya></label>' +
      '<p class="hint">CorelDRAW: Dosya → Dışa aktar → SVG, birim mm, <b>metinler eğriye çevrilmeden</b>. Metne {gelin} {damat} {tarih} {soz_tepsisi} gibi yer tutucu yazarsanız alan kendiliğinden atanır. Kesim için yalnız SVG; PNG/JPG etiket içindir.</p></div>' +
      '<p class="dsy-msj" data-msj hidden role="status" aria-live="polite"></p>' +
      '<div data-sonuc hidden><p class="dsy-ozet" data-ozet></p><ul class="dsy-uyarilar" data-uyarilar hidden></ul>' +
      '<div class="dsy-govde"><div class="dsy-sol"><h3>Yazılar</h3><div data-metinler></div>' +
      '<div class="dsy-fontyukle" data-fontyukle hidden><b>Eksik fontu yükle</b><label>Font adı<input data-fontad maxlength="120"></label><label>TTF / OTF<input type="file" accept=".ttf,.otf" data-fontdosya></label><button type="button" data-fontyukle-btn>Fontu yükle</button></div>' +
      '<label class="inline"><input type="checkbox" data-sekil> Şekilleri (çerçeve, süs) sabit kesim parçası olarak ekle</label></div>' +
      '<div class="dsy-sag"><h3>Canlı önizleme</h3><div class="dsy-ornek" data-ornek><label>Gelin<input name="g" value="Cansu"></label><label>Damat<input name="d" value="Ahmet"></label><label>Tarih<input name="t" value="10.10.2026"></label><label>Tepsi/fincan yazısı<input name="m" value="Cansu &amp; Ahmet"></label>' +
      '<button type="button" data-uzun>Uzun isim dene</button><button type="button" data-kisa>Kısa isim</button></div>' +
      '<div class="dsy-onizle" data-onizle></div><p class="hint" data-olcu></p>' +
      '<fieldset class="olcu-elle"><legend>Şablon çıktı ölçüsü (elle, öncelikli)</legend><div class="dsy-olcu"><label>En (mm)<input type="number" min="0" max="3000" step="0.1" data-tw placeholder="serbest"></label><label>Boy (mm)<input type="number" min="0" max="3000" step="0.1" data-th placeholder="serbest"></label>' +
      '<label class="inline"><input type="checkbox" data-tk checked> En-boy oran kilidi</label></div><p class="hint">Boş bırakılırsa SVG’deki ölçü kullanılır. Kilit açıkken biri girilir, diğeri orantılı hesaplanır.</p></fieldset></div></div>' +
      '<div class="dsy-kaydet"><label>Kayıt<select data-hedef><option value="">Yeni şablon</option></select></label><label>Şablon adı<input data-ad maxlength="160"></label><label>Şablon grubu<input data-grup maxlength="120"></label>' +
      '<label>Kaleme bağla <small>(isteğe bağlı)</small><select data-tur><option value="">— bağlama —</option></select></label>' +
      '<button type="button" class="primary" data-kaydet>Şablonu kaydet</button></div></div>';
    kok.querySelector('#dsy-baslik').textContent = (STUDYO === 'tepsi' ? 'Tepsi' : 'Çiçek-Çikolata') + ' folyo şablonu oluştur';
    kok.querySelector('[data-grup]').value = STUDYO === 'tepsi' ? 'Tepsi' : '';
    document.body.appendChild(dlg);
    kok.querySelector('[data-kapat]').addEventListener('click', function () { dlg.close(); });
    kok.querySelector('[data-dosya]').addEventListener('change', function (e) { if (e.target.files[0]) dosyaOku(e.target.files[0]); });
    kok.querySelector('[data-fontyukle-btn]').addEventListener('click', fontYukle);
    kok.querySelector('[data-sekil]').addEventListener('change', onizle);
    kok.querySelector('[data-hedef]').addEventListener('change', hedefSec);
    kok.querySelector('[data-tw]').addEventListener('change', function () { olcuDegis('w'); });
    kok.querySelector('[data-th]').addEventListener('change', function () { olcuDegis('h'); });
    kok.querySelector('[data-tk]').addEventListener('change', function () { olcuDegis(durum && durum.olcu && durum.olcu.h && !durum.olcu.w ? 'h' : 'w'); });
    kok.querySelector('[data-kaydet]').addEventListener('click', function (e) { kaydet(e.currentTarget); });
    var ornek = kok.querySelector('[data-ornek]'), zam;
    ornek.addEventListener('input', function () { clearTimeout(zam); zam = setTimeout(onizle, 300); });
    var setO = function (g, d, m) { ornek.querySelector('[name=g]').value = g; ornek.querySelector('[name=d]').value = d; ornek.querySelector('[name=m]').value = m; onizle(); };
    kok.querySelector('[data-uzun]').addEventListener('click', function () { setO('Ayşegül Nurefşan', 'Muhammed Mustafa Kemal', 'Ayşegül Nurefşan & Muhammed Mustafa'); });
    kok.querySelector('[data-kisa]').addEventListener('click', function () { setO('Ece', 'Ali', 'Ece & Ali'); });
  }

  function ac() {
    if (!dlg) kur();
    mesaj(''); durum = null; kok.querySelector('[data-sonuc]').hidden = true; kok.querySelector('[data-dosya]').value = '';
    Promise.all([fontListesi(), api('turler').then(function (j) { turler = j.turler; })]).then(function () {
      var s = kok.querySelector('[data-tur]'); s.length = 1;
      turler.forEach(function (t) { s.appendChild(h('option', { value: t.id, text: t.ad + (t.sablon ? ' (şu an: ' + t.sablon + ')' : ' (şablonsuz)') })); });
    }).catch(function (x) { mesaj(x.message, 'hata'); });
    dlg.showModal();
  }

  function dugme() {
    var hedef = document.querySelector('.header-actions'); if (!hedef) return;
    var b = h('button', { type: 'button', id: 'dosyadanSablon', text: '⇪ Dosyadan şablon oluştur' });
    b.addEventListener('click', ac); hedef.insertBefore(b, hedef.children[1] || null);
    var ust = document.querySelector('#tab-templates .section-top');
    if (ust) { var b2 = h('button', { type: 'button', text: '⇪ Dosyadan şablon' }); b2.addEventListener('click', ac); ust.appendChild(b2); }
  }
  dugme();
  window.FolyoDosyadan = { ac: ac, _durum: function () { return durum; }, _sablon: sablon, _hedef: function (id) { kok.querySelector('[data-hedef]').value = String(id); hedefSec(); } };
})();
