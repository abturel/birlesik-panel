/* Siparisler: folyo kesim motoru (modules/folyo-kesim: opentype + paper + engine.js) ortak yukleyici (window.kyFolyo) ve
   tek siparis "Folyo SVG" penceresi: tum folyo sablonlari bu siparisin isim/tarihiyle cizilir, secilenler (adetli) tek SVG'de
   yerlesir. Siparisin kendi kalemleri secili gelir. Indirince istege bagli siparisin folyo isleri "kesildi" olur.
   Metinler textContent ile; onizleme SVG'si yalniz motorun urettigi yol verisidir. Kalici veri tarayicida tutulmaz. */
(function () {
  'use strict';
  var cubuk = document.getElementById('sp-secim'), kok = cubuk ? cubuk.dataset.folyoKok : '', motor = null, yuklu = {};
  function betik(src) {
    return new Promise(function (ok, red) { var s = document.createElement('script'); s.src = kok + src; s.onload = ok; s.onerror = function () { red(new Error('Folyo motoru yüklenemedi.')); }; document.head.appendChild(s); });
  }
  var kyFolyo = window.kyFolyo = {
    motor: function () {
      if (!motor) motor = betik('vendor/opentype.min.js').then(function () { return betik('vendor/paper-core.min.js'); })
        .then(function () { return betik('engine.js?v=1.5.0'); }).then(function () { return window.FolyoEngine; });
      return motor;
    },
    /* motor fontlari sayfaya gore goreli adresten ister; burada modul adresinden onceden yuklenir */
    fontlar: function (E, sablonVerileri) {
      var ids = {};
      sablonVerileri.forEach(function (d) { (d.nodes || []).forEach(function (n) { if (n.type === 'text') ids[String(n.font)] = 1; }); });
      return Promise.all(Object.keys(ids).filter(function (id) { return !yuklu[id]; }).map(function (id) {
        var url = id === 'great' ? 'fonts/GreatVibes-Regular.ttf' : id === 'serif' ? 'fonts/NotoSerif-Regular.ttf' : 'api.php?action=font&id=' + encodeURIComponent(id);
        return fetch(kok + url, { credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw new Error('Font yüklenemedi: ' + id); return r.arrayBuffer(); })
          .then(function (b) { E.setFont(id, opentype.parse(b)); yuklu[id] = 1; });
      }));
    },
    indir: function (metin, ad) {
      var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([metin], { type: 'image/svg+xml;charset=utf-8' }));
      a.download = ad; document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 5000);
    },
    post: function (veri) {
      var f = new FormData(), l = document.getElementById('sp-aktif'); Object.keys(veri).forEach(function (k) { f.append(k, veri[k]); });
      f.append('csrf', l ? l.dataset.csrf : '');
      return fetch(location.pathname, { method: 'POST', credentials: 'same-origin', body: f }).then(function (r) { return r.json().catch(function () { return { ok: false, hata: 'Yanıt okunamadı.' }; }); })
        .then(function (j) { if (!j.ok) throw new Error(j.hata || 'İşlem yapılamadı.'); return j; });
    }
  };

  /* ---------------- tek siparis penceresi ---------------- */
  var dlg = document.getElementById('fs-dlg'), ic = document.getElementById('fs-ic');
  if (!dlg || !ic || !kok) return;
  var RENK = { gold: 'Gold', silver: 'Gümüş', black: 'Siyah', white: 'Beyaz', '': 'renk seçilmedi' };
  var sid = 0, ad = '', veri = null, E = null, sec = {}, kartlar = {}, msj, isimGir, tarihGir, indirBtn, sayac, kesildiSay, cizimNo = 0, degisti = false;

  function h(tag, at, kids) {
    var e = document.createElement(tag);
    for (var k in (at || {})) { if (k === 'text') e.textContent = at[k]; else if (k === 'class') e.className = at[k]; else if (at[k] !== false && at[k] != null) e.setAttribute(k, at[k]); }
    (kids || []).forEach(function (c) { if (c) e.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return e;
  }
  function bildir(t) { msj.textContent = t; msj.hidden = !t; }
  function tarihVar(d) { return (d.nodes || []).some(function (n) { return n.type === 'text' && n.text.indexOf('{tarih}') >= 0; }); }
  function isimler() {
    var p = isimGir.value.split('&'); return { name1: (p[0] || '').trim(), name2: p.slice(1).join(' ').trim() };
  }
  function seciliListe() { return veri.sablonlar.filter(function (t) { return sec[t.id]; }); }
  function sayacTazele() {
    var l = seciliListe(), n = l.reduce(function (a, t) { return a + sec[t.id].adet; }, 0);
    sayac.textContent = l.length ? l.length + ' şablon · ' + n + ' parça' : 'Şablon seçin';
    indirBtn.disabled = !l.length;
  }
  function svgYaz(kutu, r) { // motorun urettigi yol verisi -> onizleme
    kutu.innerHTML = E.svg([E.itemData(r.item)], r.width, r.height);
    var s = kutu.firstElementChild; if (s) { s.removeAttribute('width'); s.removeAttribute('height'); }
  }
  function onizle() { // tum kartlari sirayla ciz (arayuz donmasin diye aralikli)
    var no = ++cizimNo, v = isimler(), liste = veri.sablonlar.slice();
    (function sonraki() {
      if (no !== cizimNo || !liste.length) return;
      var t = liste.shift(), k = kartlar[t.id], tarihsiz = sec[t.id] ? sec[t.id].tarihsiz : false;
      E.render(t.data, { name1: v.name1, name2: v.name2, date: tarihsiz ? '' : tarihGir.value.trim() }, false).then(function (r) {
        svgYaz(k.kutu, r); r.item.remove(); k.kart.classList.remove('fs-kart--hata'); k.hata.hidden = true;
      }).catch(function (x) { k.kutu.textContent = ''; k.hata.textContent = x.message; k.hata.hidden = false; k.kart.classList.add('fs-kart--hata'); })
        .then(function () { setTimeout(sonraki, 0); });
    })();
  }
  function kart(t) {
    var s = sec[t.id], cb = h('input', { type: 'checkbox', checked: s ? 'checked' : false, 'aria-label': t.ad });
    var adet = h('input', { type: 'number', min: '1', max: '100', value: String(s ? s.adet : 1), 'aria-label': 'Adet: ' + t.ad });
    var tz = tarihVar(t.data) ? h('input', { type: 'checkbox', checked: s && s.tarihsiz ? 'checked' : false }) : null;
    var kutu = h('div', { class: 'fs-onizle', text: '…' }), hata = h('p', { class: 'fs-hata', hidden: 'hidden' });
    var siparisin = veri.kalemler.filter(function (k) { return k.sablon_id === t.id; })[0];
    var el = h('div', { class: 'fs-kart' + (s ? ' fs-kart--secili' : '') }, [
      h('label', { class: 'fs-kart-ust' }, [cb, h('b', { text: t.ad })]),
      kutu, hata,
      h('div', { class: 'fs-kart-alt' }, [
        h('label', { class: 'fy-adet' }, [h('span', { text: 'Adet' }), adet]),
        tz ? h('label', { class: 'fy-sec' }, [tz, h('span', { text: 'Tarihsiz' })]) : null,
        siparisin ? h('span', { class: 'cip cip--marka', text: siparisin.tur + (siparisin.kesildi ? ' · kesildi' : '') }) : null
      ])
    ]);
    function guncel() {
      if (cb.checked) sec[t.id] = { adet: Math.max(1, Math.min(100, parseInt(adet.value, 10) || 1)), tarihsiz: tz ? tz.checked : false }; else delete sec[t.id];
      el.classList.toggle('fs-kart--secili', cb.checked); sayacTazele();
    }
    cb.addEventListener('change', guncel);
    adet.addEventListener('input', function () { if (!cb.checked) cb.checked = true; guncel(); });
    if (tz) tz.addEventListener('change', function () { guncel(); tekCiz(t); });
    kartlar[t.id] = { kart: el, kutu: kutu, hata: hata, tz: tz };
    return el;
  }
  function tekCiz(t) {
    var v = isimler(), k = kartlar[t.id], tarihsiz = k.tz && k.tz.checked;
    E.render(t.data, { name1: v.name1, name2: v.name2, date: tarihsiz ? '' : tarihGir.value.trim() }, false)
      .then(function (r) { svgYaz(k.kutu, r); r.item.remove(); }).catch(function (x) { k.hata.textContent = x.message; k.hata.hidden = false; });
  }
  function indir() {
    var l = seciliListe(); if (!l.length) return;
    var v = isimler(); if (!v.name1) { bildir('İsim boş olamaz.'); return; }
    indirBtn.disabled = true; var eski = indirBtn.textContent; indirBtn.textContent = 'Yerleşiyor…';
    // Studyo basina ayri rulo (tepsi / cicek-cikolata), her biri kendi ayariyla
    var gr = {}; l.forEach(function (t) { var st = t.studyo || 'cicek_cikolata'; (gr[st] = gr[st] || []).push({ id: 's' + t.id, name1: v.name1, name2: v.name2,
      date_text: sec[t.id].tarihsiz ? '' : tarihGir.value.trim(), template_title: t.ad, template_data: t.data, quantity: sec[t.id].adet }); });
    var parcalar = [];
    Object.keys(gr).reduce(function (p, st) {
      return p.then(function () {
        var ay = (veri.ayarlar && veri.ayarlar[st]) || veri.ayar;
        return E.batch(gr[st], ay).then(function (r) {
          var dosya = ('folyo-' + (veri.no || sid) + (st === 'tepsi' ? '-tepsi' : '') + '-' + (veri.renk || 'renksiz')).replace(/[^\w.-]+/g, '-') + '.svg';
          kyFolyo.indir(r.svg, dosya);
          parcalar.push(r.count + ' parça, ' + ay.width + ' × ' + r.length.toFixed(0) + ' mm (' + dosya + ')');
          return new Promise(function (ok) { setTimeout(ok, 500); });
        });
      });
    }, Promise.resolve()).then(function () {
      var bilgi = 'SVG indirildi: ' + parcalar.join(' · ') + '.';
      var bekleyen = veri.kalemler.filter(function (k) { return k.job_id && !k.kesildi; }).map(function (k) { return k.job_id; });
      if (!kesildiSay.checked || !bekleyen.length) { bildir(bilgi); return; }
      return kyFolyo.post({ eylem: 'folyo_kesildi', ids: String(sid), isler: bekleyen.join(',') }).then(function () {
        veri.kalemler.forEach(function (k) { if (k.job_id) k.kesildi = true; }); degisti = true;
        bildir(bilgi + ' Siparişin folyosu "kesildi" işaretlendi.');
      });
    }).catch(function (x) { bildir(x.message); })
      .then(function () { indirBtn.textContent = eski; sayacTazele(); });
  }
  function ciz() {
    ic.textContent = ''; kartlar = {};
    var kapat = h('button', { type: 'button', class: 'dg dg--sade dg--ikon', 'aria-label': 'Kapat', text: '×' });
    kapat.addEventListener('click', function () { dlg.close(); });
    ic.appendChild(h('div', { class: 'fy-ust' }, [h('div', {}, [h('h2', { id: 'fs-baslik', text: ad }),
      h('small', { text: 'Folyo SVG' + (veri ? ' · ' + (veri.no || '') + ' · ' + RENK[veri.renk || ''] : '') })]), kapat]));
    msj = h('p', { class: 'fy-msj', role: 'status', hidden: 'hidden' }); ic.appendChild(msj);
    if (!veri) { ic.appendChild(h('p', { text: 'Şablonlar hazırlanıyor…' })); return; }
    isimGir = h('input', { type: 'text', maxlength: '405', value: veri.isim1 + (veri.isim2 ? ' & ' + veri.isim2 : '') });
    tarihGir = h('input', { type: 'text', maxlength: '40', value: veri.tarih, placeholder: 'gg.aa.yyyy' });
    var yenile = h('button', { type: 'button', class: 'dg dg--yumusak dg--kucuk', text: 'Önizlemeyi yenile' });
    yenile.addEventListener('click', onizle);
    [isimGir, tarihGir].forEach(function (i) { i.addEventListener('change', onizle); });
    ic.appendChild(h('div', { class: 'fy-satir' }, [
      h('label', { class: 'fs-isim' }, [h('span', { text: 'İsimler' }), isimGir]),
      h('label', {}, [h('span', { text: 'Tarih' }), tarihGir]), yenile]));
    ic.appendChild(h('p', { class: 'fy-not', text: 'Bu siparişin kendi folyoları seçili geldi. Başka şablon da işaretleyebilir, adet verebilirsiniz; seçtikleriniz tek SVG dosyasında yan yana yerleşir. Buradaki isim düzeltmesi yalnız bu çıktı içindir.' }));
    var izgara = h('div', { class: 'fs-izgara' }), grup = null;
    veri.sablonlar.forEach(function (t) {
      if (t.grup !== grup) { grup = t.grup; izgara.appendChild(h('h3', { class: 'fs-grup', text: grup || 'Grupsuz' })); }
      izgara.appendChild(kart(t));
    });
    ic.appendChild(izgara);
    sayac = h('b', {}); indirBtn = h('button', { type: 'button', class: 'dg dg--ana', text: 'SVG indir' });
    indirBtn.addEventListener('click', indir);
    kesildiSay = h('input', { type: 'checkbox', checked: 'checked' });
    var bekleyenVar = veri.kalemler.some(function (k) { return k.job_id && !k.kesildi; });
    ic.appendChild(h('div', { class: 'fs-alt' }, [sayac,
      bekleyenVar ? h('label', { class: 'fy-sec' }, [kesildiSay, h('span', { text: 'İndirince siparişin folyosu kesildi sayılsın' })]) : null, indirBtn]));
    sayacTazele(); onizle();
  }

  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-folyo-svg]'); if (!b) return;
    var li = b.closest('.sp'); sid = +li.dataset.id; ad = b.dataset.ad || ''; veri = null; sec = {}; degisti = false; cizimNo++;
    ciz(); if (!dlg.open) dlg.showModal();
    kyFolyo.post({ eylem: 'folyo_sablonlar', id: String(sid) }).then(function (j) {
      return kyFolyo.motor().then(function (m) { E = m; return kyFolyo.fontlar(E, j.sablonlar.map(function (t) { return t.data; })); }).then(function () { return j; });
    }).then(function (j) {
      veri = j;
      j.kalemler.forEach(function (k) { if (!k.sablon_id) return; if (sec[k.sablon_id]) sec[k.sablon_id].adet += k.adet; else sec[k.sablon_id] = { adet: k.adet, tarihsiz: k.tarihsiz }; });
      ciz();
      if (!j.sablonlar.length) bildir('Folyo kesimde hiç şablon yok.');
    }).catch(function (x) { bildir(x.message); });
  });
  dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
  dlg.addEventListener('close', function () { cizimNo++; if (degisti) location.reload(); }); // satirdaki Folyo rozeti tazelensin
})();
