/* Dosyadan sablon (Ahmet, 16.12.2026): SVG cozumleyici, folyo studyolari ve Etiket Studyosu ortak. window.KySablonDosya
   - CorelDRAW ciktisi dahil: <style> siniflari (fil0, fnt0) tarayicinin hesapladigi stilden okunur; olcu width/height (mm) + viewBox.
   - Metinler: icerik, font, punto (mm), hiza, konum (mm), kutu, renk + alan tahmini ({gelin} gibi yer tutucu varsa kesin).
   - Sekiller (cerceve, sus): metinsiz, stilleri satira yazilmis temiz SVG (sekilSvg) -> folyo yol nesnesi ya da etiket zemini.
   - Guvenlik: script/foreignObject/olay oznitelikleri/dis baglantilar/gomulu resimler atilir; hicbir sey sunucuya gonderilmez. */
(function () {
  'use strict';
  var BIRIM = { mm: 1, cm: 10, in: 25.4, pt: 25.4 / 72, pc: 25.4 / 6, px: 25.4 / 96, '': 25.4 / 96 };
  var SEKIL = 'path,rect,circle,ellipse,polygon,polyline,line';
  var IZINLI = /^(svg|g|path|rect|circle|ellipse|polygon|polyline|line|text|tspan|title|desc)$/;
  /* alan anahtari -> ad. tepsi: tepsi folyosu yazisi (siparisteki kisisellestirme metni) */
  var ALANLAR = [
    ['gelin', 'Gelin'], ['damat', 'Damat'], ['cift', 'Çift isimleri (Gelin & Damat)'], ['tarih', 'Tarih'],
    ['soz_tepsisi', 'Söz tepsisi yazısı', 1], ['damat_tepsisi', 'Damat tepsisi yazısı', 1], ['fincan_bardagi', 'Fincan bardağı', 1],
    ['fincan_tabagi', 'Fincan tabağı', 1], ['damat_pecetesi', 'Peçete', 1], ['cezve', 'Cezve', 1], ['yuzuk', 'Yüzük kutusu yazısı', 1],
    ['bas_harf', 'Baş harfler (G & D)'], ['sabit', 'Sabit metin (değişmez)']
  ];
  var YER = { gelin: 'gelin', damat: 'damat', cift: 'cift', isimler: 'cift', tarih: 'tarih', soz_tepsisi: 'soz_tepsisi', damat_tepsisi: 'damat_tepsisi',
    fincan: 'fincan_bardagi', fincan_bardagi: 'fincan_bardagi', tabak: 'fincan_tabagi', fincan_tabagi: 'fincan_tabagi', pecete: 'damat_pecetesi',
    damat_pecetesi: 'damat_pecetesi', cezve: 'cezve', yuzuk: 'yuzuk', kutu_1: 'yuzuk', kutu_2: 'yuzuk', bas_harf: 'bas_harf', bas1: 'bas_harf', bas2: 'bas_harf' };
  var YER_RE = /\{\s*([a-z0-9_]+)\s*\}/gi;

  function olcu(s) { var m = String(s || '').trim().match(/^([\d.]+)\s*(mm|cm|in|pt|pc|px)?$/i); return m ? { v: +m[1], u: (m[2] || '').toLowerCase() } : null; }
  function hex(c) { var m = String(c || '').match(/rgba?\((\d+),\s*(\d+),\s*(\d+)/); return m ? '#' + [m[1], m[2], m[3]].map(function (x) { return ('0' + (+x).toString(16)).slice(-2); }).join('') : (/^#[0-9a-f]{6}$/i.test(c) ? c.toLowerCase() : '#161616'); }
  function anahtar(s) { return String(s || '').toLocaleLowerCase('tr').replace(/['"]/g, '').replace(/[-_\s]+/g, '').replace(/(regular|normal|personaluseonly|std|pro)$/g, ''); }

  /** Metindeki yer tutucular -> alan (tek alan) ya da 'karma' (birden cok); yoksa null */
  function yerTutucu(metin) {
    var bul = {}, m; YER_RE.lastIndex = 0;
    while ((m = YER_RE.exec(metin))) { var a = YER[m[1].toLowerCase()]; if (a) bul[a] = 1; }
    var k = Object.keys(bul); return k.length === 1 && metin.replace(YER_RE, '').trim() === '' ? k[0] : (k.length ? 'karma' : null);
  }
  /** Yer tutucu yoksa metinden tahmin (Ahmet degistirebilir) */
  function tahmin(metin) {
    var y = yerTutucu(metin); if (y) return y;
    var t = metin.trim().toLocaleLowerCase('tr');
    if (/^gelin( ismi| adı)?$/.test(t)) return 'gelin';
    if (/^damat( ismi| adı)?$/.test(t)) return 'damat';
    if (/^\d{1,2}\s*[./-]\s*\d{1,2}\s*[./-]\s*\d{2,4}$/.test(t) || /^tarih$/.test(t)) return 'tarih';
    if (/^[\p{L}]\s*&\s*[\p{L}]$/u.test(t)) return 'bas_harf';
    if (/^[\p{L} ]{2,}\s*&\s*[\p{L} ]{2,}$/u.test(t)) return 'cift';
    return 'sabit';
  }

  function satirlar(t) {
    var ts = t.querySelectorAll('tspan'); if (!ts.length) return [t.textContent];
    var gr = [], sonY = null;
    ts.forEach(function (s) {
      if (s.querySelector('tspan')) return;
      var y = s.getAttribute('y'), yeni = y !== null && y !== sonY && gr.length; if (y !== null) sonY = y;
      if (yeni || !gr.length) gr.push(s.textContent); else gr[gr.length - 1] += s.textContent;
    });
    return gr;
  }
  function ilkKonum(t, ad) {
    var v = t.getAttribute(ad); if (v === null) { var s = t.querySelector('tspan[' + ad + ']'); v = s ? s.getAttribute(ad) : '0'; }
    return parseFloat(String(v).split(/[\s,]+/)[0]) || 0;
  }

  /** SVG metnini cozumle. Donus: {mmW, mmH, metinler:[...], sekil:{dolu,kontur,acik,beyaz}, egri, uyarilar, sekilSvg(opts)} */
  function analiz(raw) {
    raw = String(raw || '');
    if (raw.length > 8000000) throw new Error('SVG çok büyük (en fazla 8 MB).');
    if (/<!ENTITY/i.test(raw)) throw new Error('SVG içinde ENTITY tanımı var; desteklenmiyor.');
    raw = raw.replace(/<!DOCTYPE[^>[]*(\[[^\]]*\])?\s*>/i, '');
    var doc = new DOMParser().parseFromString(raw, 'image/svg+xml');
    if (doc.querySelector('parsererror') || doc.documentElement.localName !== 'svg') throw new Error('Geçerli bir SVG dosyası değil.');
    var uyarilar = [], resim = 0;
    doc.querySelectorAll('*').forEach(function (el) {
      var ad = el.localName.toLowerCase();
      if (/^(script|foreignobject|iframe|object|embed|audio|video|animate|set|animatetransform|animatemotion)$/.test(ad)) { el.remove(); return; }
      if (ad === 'image') { resim++; el.remove(); return; }
      [].slice.call(el.attributes).forEach(function (a) {
        if (/^on/i.test(a.name) || (a.localName === 'href' && !/^#/.test(a.value)) || /url\s*\(\s*['"]?(?!#)/i.test(a.value) || /javascript:/i.test(a.value)) el.removeAttribute(a.name);
      });
      if (ad === 'style') el.textContent = el.textContent.replace(/@import[^;]*;?/gi, '').replace(/url\s*\(\s*['"]?(?!#)[^)]*\)/gi, 'none');
    });
    if (resim) uyarilar.push('SVG içindeki ' + resim + ' gömülü resim atlandı (yalnız yazı ve vektör şekiller alınır).');
    var svg = document.importNode(doc.documentElement, true);
    var vb = (svg.getAttribute('viewBox') || '').trim().split(/[\s,]+/).map(Number), w = olcu(svg.getAttribute('width')), h = olcu(svg.getAttribute('height'));
    var vbX = vb.length === 4 ? vb[0] : 0, vbY = vb.length === 4 ? vb[1] : 0, vbW = vb.length === 4 ? vb[2] : (w ? w.v : 0), vbH = vb.length === 4 ? vb[3] : (h ? h.v : 0);
    if (!(vbW > 0 && vbH > 0)) throw new Error('SVG ölçüsü okunamadı (viewBox ya da genişlik/yükseklik yok).');
    var mmW, mmH;
    if (w && h) { mmW = w.v * BIRIM[w.u]; mmH = h.v * BIRIM[h.u]; if (!w.u || w.u === 'px') uyarilar.push('SVG ölçüsü mm değil (px); 96 dpi varsayıldı. CorelDRAW’da dışa aktarırken birimi mm bırakın.'); }
    else { mmW = vbW * 25.4 / 96; mmH = vbH * 25.4 / 96; uyarilar.push('SVG’de genişlik/yükseklik yok; 96 dpi varsayıldı, ölçüyü kontrol edin.'); }
    var k = mmW / vbW;
    var px = 4, kap = document.createElement('div');
    kap.style.cssText = 'position:absolute;left:-20000px;top:0;visibility:hidden;pointer-events:none';
    svg.setAttribute('width', Math.round(mmW * px)); svg.setAttribute('height', Math.round(mmH * px)); svg.setAttribute('viewBox', vbX + ' ' + vbY + ' ' + vbW + ' ' + vbH);
    svg.setAttribute('preserveAspectRatio', 'none');
    kap.appendChild(svg); document.body.appendChild(kap);
    try {
      var kok = svg.getScreenCTM().inverse();
      var mm = function (M, x, y) { var p = svg.createSVGPoint(); p.x = x; p.y = y; p = p.matrixTransform(M); return { x: (p.x - vbX) * k, y: (p.y - vbY) * k }; };
      var metinler = [];
      svg.querySelectorAll('text').forEach(function (t) {
        var sat = satirlar(t).map(function (s) { return s.replace(/\s+/g, ' ').trim(); }).filter(Boolean); if (!sat.length) return;
        var cs = getComputedStyle(t), M = kok.multiply(t.getScreenCTM()), olcek = Math.sqrt(M.a * M.a + M.b * M.b);
        var a = mm(M, ilkKonum(t, 'x'), ilkKonum(t, 'y')), b = t.getBBox();
        var kose = [[b.x, b.y], [b.x + b.width, b.y], [b.x, b.y + b.height], [b.x + b.width, b.y + b.height]].map(function (q) { return mm(M, q[0], q[1]); });
        var xs = kose.map(function (q) { return q.x; }), ys = kose.map(function (q) { return q.y; });
        var metin = sat.join('\n'), font = String(cs.fontFamily || '').split(',')[0].replace(/['"]/g, '').trim();
        metinler.push({ i: metinler.length, metin: metin, font: font, kalin: (parseInt(cs.fontWeight, 10) || 400) >= 600, italik: cs.fontStyle === 'italic',
          punto: (parseFloat(cs.fontSize) || 12) * olcek * k, hiza: ({ middle: 'middle', end: 'end' })[cs.textAnchor] || 'start',
          ax: a.x, ay: a.y, kutu: { x: Math.min.apply(0, xs), y: Math.min.apply(0, ys), w: Math.max.apply(0, xs) - Math.min.apply(0, xs), h: Math.max.apply(0, ys) - Math.min.apply(0, ys) },
          rot: Math.round(Math.atan2(M.b, M.a) * 1800 / Math.PI) / 10, renk: hex(cs.fill), alan: tahmin(metin), yer: yerTutucu(metin) });
      });
      var sekil = { dolu: 0, kontur: 0, acik: 0, beyaz: 0 };
      var sekiller = [].slice.call(svg.querySelectorAll(SEKIL)).filter(function (el) { return !el.closest('text,defs,clipPath,mask,symbol,pattern,marker'); });
      sekiller.forEach(function (el) {
        var cs = getComputedStyle(el), dolu = cs.fill !== 'none' && parseFloat(cs.fillOpacity) !== 0, kontur = cs.stroke !== 'none' && parseFloat(cs.strokeWidth) > 0;
        if (dolu && /^#fff(fff)?$/.test(hex(cs.fill)) && !kontur) sekil.beyaz++;
        else if (dolu) sekil.dolu++; else if (kontur) sekil.kontur++;
        if (el.localName === 'line' || el.localName === 'polyline' || (el.localName === 'path' && !/z\s*$/i.test(el.getAttribute('d') || '') && !dolu)) sekil.acik++;
      });
      var egri = !metinler.length && sekiller.length > 0;
      if (egri) uyarilar.push('Bu dosyada yazı (text) yok; metinler eğriye çevrilmiş görünüyor. CorelDRAW’da METİNLERİ EĞRİYE ÇEVİRMEDEN kaydedin (Dışa aktar → SVG, “Metni: metin olarak”). Şekiller sabit parça olarak alınabilir.');
      // Sekil SVG'si: metinler yok, stiller satira yazili, yalniz izinli ogeler (folyo motoru ve etiket zemini icin)
      var stil = sekiller.map(function (el) { var cs = getComputedStyle(el); return { el: el, fill: cs.fill, fr: cs.fillRule, st: cs.stroke, sw: parseFloat(cs.strokeWidth) || 0, op: cs.opacity }; });
      var sekilSvg = function (opt) {
        opt = opt || {};
        stil.forEach(function (s, i) { s.el.setAttribute('data-ks', i); });
        var c = svg.cloneNode(true); stil.forEach(function (s) { s.el.removeAttribute('data-ks'); });
        c.querySelectorAll('[data-ks]').forEach(function (el) {
          var s = stil[+el.getAttribute('data-ks')]; el.removeAttribute('data-ks');
          var beyaz = s.fill !== 'none' && /^#fff(fff)?$/.test(hex(s.fill)) && !(s.st !== 'none' && s.sw > 0);
          if (opt.beyazAtla && beyaz) { el.remove(); return; }
          el.setAttribute('fill', s.fill === 'none' ? 'none' : hex(s.fill)); el.setAttribute('fill-rule', s.fr || 'nonzero');
          if (s.st !== 'none' && s.sw > 0) { el.setAttribute('stroke', hex(s.st)); el.setAttribute('stroke-width', s.sw); } else el.removeAttribute('stroke');
        });
        c.querySelectorAll('text').forEach(function (el) { el.remove(); });
        [].slice.call(c.querySelectorAll('*')).reverse().forEach(function (el) { if (!IZINLI.test(el.localName)) el.remove(); });
        c.querySelectorAll('*').forEach(function (el) { el.removeAttribute('class'); el.removeAttribute('style'); });
        c.removeAttribute('class'); c.removeAttribute('style'); c.removeAttribute('preserveAspectRatio');
        c.setAttribute('width', mmW.toFixed(3) + 'mm'); c.setAttribute('height', mmH.toFixed(3) + 'mm');
        var bos = !c.querySelector(SEKIL);
        return bos ? '' : new XMLSerializer().serializeToString(c);
      };
      return { mmW: mmW, mmH: mmH, metinler: metinler, sekil: sekil, sekilSayi: sekiller.length, egri: egri, uyarilar: uyarilar, sekilSvg: sekilSvg };
    } finally { kap.remove(); }
  }

  /** Font adini listedeki fonta esler: [{id, ad}] -> id | null */
  function fontEsle(ad, liste) {
    var a = anahtar(ad); if (!a) return null;
    for (var i = 0; i < liste.length; i++) if (anahtar(liste[i].ad) === a) return liste[i].id;
    for (var j = 0; j < liste.length; j++) { var b = anahtar(liste[j].ad); if (b.length > 3 && (a.indexOf(b) === 0 || b.indexOf(a) === 0)) return liste[j].id; }
    return null;
  }

  window.KySablonDosya = { ALANLAR: ALANLAR, analiz: analiz, fontEsle: fontEsle, tahmin: tahmin, yerTutucu: yerTutucu, YER: YER };
})();
