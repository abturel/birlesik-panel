/* Siparisler: toplu secim -> "Folyo SVG" (secili siparislerin folyolari dogrudan yerlesik SVG; renk basina dosya) ve "Etiket PDF"
   (etiket sablonlarindan, modules/atolye/api/etiket_zip_olustur.php bicim=pdf; indirilince etiket_basildi). Kalici veri tarayicida tutulmaz. */
(function () {
  'use strict';
  var cubuk = document.getElementById('sp-secim'); if (!cubuk) return;
  var say = document.getElementById('sp-secim-say'), durum = document.getElementById('sp-durum');
  function secili() { return Array.prototype.map.call(document.querySelectorAll('input[data-sec]:checked'), function (i) { return i.value; }); }
  function tazele() { var n = secili().length; cubuk.hidden = n === 0; say.textContent = n + ' sipariş seçili'; }
  function bildir(t) { if (!durum) return; durum.textContent = t; durum.hidden = false; }
  document.addEventListener('change', function (e) { if (e.target.matches && e.target.matches('input[data-sec]')) tazele(); });
  document.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('.sp-sec')) e.stopPropagation(); }, true);

  function etiket(duzen, btn, bicim) {
    bicim = bicim === 'png' ? 'png' : 'pdf';
    var ids = secili(); if (!ids.length) return;
    btn.disabled = true; var eski = btn.innerHTML; btn.textContent = 'Hazırlanıyor…';
    fetch(cubuk.dataset.etiketUrl, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ids: ids.map(Number), bicim: bicim, duzen: duzen, sablon_zorunlu: 1, isaretle: 1 }) })
      .then(function (r) {
        var hata = r.headers.get('X-Etiket-Hata'), adet = r.headers.get('X-Etiket-Adet');
        var tur = r.headers.get('Content-Type') || '';
        if (!r.ok || !/application\/pdf|image\/png|application\/zip/.test(tur))
          return r.json().catch(function () { return {}; }).then(function (j) { throw new Error((j.hata || 'Etiket oluşturulamadı.') + (j.hatalar && j.hatalar.length ? ' ' + j.hatalar.join(' · ') : '')); });
        return r.blob().then(function (b) {
          var a = document.createElement('a'); a.href = URL.createObjectURL(b);
          var ad = /filename="([^"]+)"/.exec(r.headers.get('Content-Disposition') || '');
          a.download = ad ? ad[1] : 'etiketler-' + new Date().toISOString().slice(0, 16).replace(/[-:T]/g, '') + (tur.indexOf('zip') >= 0 ? '.zip' : tur.indexOf('png') >= 0 ? '.png' : '.pdf');
          document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 2000);
          bildir(adet + ' siparişin etiketi indirildi ve "etiket basıldı" işaretlendi.' + (hata ? ' Çıkmayanlar: ' + decodeURIComponent(hata) : '') + ' Sayfayı yenileyince şerit güncellenir.');
        });
      })
      .catch(function (err) { bildir(err.message); })
      .then(function () { btn.disabled = false; btn.innerHTML = eski; });
  }

  /* ---- Folyo SVG: secili siparislerin folyo isleri -> folyo kesim modulunun motoru (paper.js + opentype) -> renk basina bir SVG ---- */
  var kyF = window.kyFolyo; // ortak motor yukleyici: siparis-folyo-svg.js
  function post(veri) { return kyF.post(veri); }
  var RENK = { gold: 'Gold', silver: 'Gümüş', black: 'Siyah', white: 'Beyaz', '': 'Renksiz' };
  function folyo(btn) {
    var ids = secili(); if (!ids.length) return;
    btn.disabled = true; var eski = btn.innerHTML; btn.textContent = 'Hazırlanıyor…';
    var cevap, E;
    post({ eylem: 'folyo_cikti', ids: ids.join(',') }).then(function (j) {
      cevap = j; if (!j.isler.length) throw new Error('Seçili siparişlerde kesilecek folyo yok.' + (j.eksik.length ? ' ' + j.eksik.join(' · ') : ''));
      return kyF.motor();
    }).then(function (e) {
      E = e; return kyF.fontlar(E, cevap.isler.map(function (j) { return j.template_data; }));
    }).then(function () {
      // Studyo (tepsi / cicek-cikolata) + renk basina ayri SVG; her studyo kendi rulo ayariyla
      var gruplar = {}; cevap.isler.forEach(function (j) { var r = (j.studyo || 'cicek_cikolata') + '|' + (j.template_data.color || ''); (gruplar[r] = gruplar[r] || []).push(j); });
      var renkler = Object.keys(gruplar), sonuc = [], tarih = new Date().toISOString().slice(0, 16).replace(/[-:]/g, '').replace('T', '-');
      return renkler.reduce(function (p, r, i) {
        return p.then(function () {
          btn.textContent = 'Yerleşiyor ' + (i + 1) + '/' + renkler.length + '…';
          var st = r.split('|')[0], renk = r.split('|')[1], ay = (cevap.ayarlar && cevap.ayarlar[st]) || cevap.ayar;
          return E.batch(gruplar[r], ay).then(function (res) {
            kyF.indir(res.svg, 'folyo-' + (st === 'tepsi' ? 'tepsi-' : '') + (renk || 'renksiz') + '-' + tarih + '.svg');
            sonuc.push((st === 'tepsi' ? 'Tepsi ' : '') + RENK[renk] + ': ' + res.count + ' parça, ' + ay.width + ' × ' + res.length.toFixed(0) + ' mm');
            return new Promise(function (ok) { setTimeout(ok, 600); }); // art arda indirmeler tarayicida karismasin
          });
        });
      }, Promise.resolve()).then(function () { return sonuc; });
    }).then(function (sonuc) {
      var tekrar = cevap.isler.filter(function (j) { return j.status === 'cut'; }).length;
      return post({ eylem: 'folyo_kesildi', ids: ids.join(','), isler: cevap.isler.map(function (j) { return j.id; }).join(',') }).then(function () {
        bildir('Folyo SVG indirildi (' + sonuc.join(' · ') + '). Folyolar "kesildi" işaretlendi.' + (tekrar ? ' ' + tekrar + ' iş daha önce de kesilmişti (yeniden çıktı).' : '') +
          (cevap.eksik.length ? ' Folyosu çıkmayan: ' + cevap.eksik.join(' · ') : ''));
      });
    }).catch(function (err) { bildir(err.message); })
      .then(function () { btn.disabled = false; btn.innerHTML = eski; });
  }

  cubuk.addEventListener('click', function (e) {
    var b = e.target.closest('[data-secim]'); if (!b) return;
    var k = b.dataset.secim, ids = secili();
    if (k === 'temizle') { document.querySelectorAll('input[data-sec]:checked').forEach(function (i) { i.checked = false; }); tazele(); return; }
    if (!ids.length) return;
    if (k === 'folyo') { folyo(b); return; }
    if (k === 'onayla') { // onay kilidi (app/hazirlik.php): kim + saat + veri ozeti
      b.disabled = true;
      post({ eylem: 'hazirlik', ids: ids.join(','), onay: 1 }).then(function (j) { bildir(j.adet + ' sipariş “Kontrol edildi” olarak işaretlendi.'); setTimeout(function () { location.reload(); }, 600); })
        .catch(function (err) { bildir(err.message); b.disabled = false; });
      return;
    }
    if (k === 'etiket') { // kaliba dizilmis baski PDF'i: indir / yazdir (etiket-baski.js)
      if (window.kyEtiketBaski) window.kyEtiketBaski.ac(ids, { bitti: function (idler) { bildir(idler.length + ' siparişin etiketi basıldı olarak işaretlendi. Sayfayı yenileyince şerit güncellenir.'); } });
      else etiket('tabaka', b);
    }
    if (k === 'etiket-tek') etiket('tek', b);
    if (k === 'etiket-png') etiket('tabaka', b, 'png');
    if (k === 'etiket-png-tek') etiket('tek', b, 'png');
  });
  /* ---- toplu asama (durum) / kisi atama: siparis API'si (klasik duzenlemeyle ayni: gecmis, bildirim) ---- */
  cubuk.addEventListener('change', function (e) {
    var sel = e.target.closest('select[data-toplu]'); if (!sel || sel.value === '') return;
    var alan = sel.dataset.toplu, deger = sel.value, ad = sel.options[sel.selectedIndex].text, ids = secili();
    if (!ids.length) { sel.value = ''; return; }
    if (!confirm(ids.length + ' siparişte ' + (alan === 'durum_id' ? 'aşama "' + ad + '"' : (deger === '0' ? 'atama kaldırılsın' : '"' + ad + '" atansın')) + (alan === 'durum_id' ? ' yapılsın' : '') + ' mı?')) { sel.value = ''; return; }
    sel.disabled = true; var n = 0, hata = [];
    ids.reduce(function (p, id) {
      return p.then(function () {
        var g = { id: +id }; g[alan] = alan === 'atanan_kullanici_id' && deger === '0' ? '' : +deger;
        return fetch(cubuk.dataset.api, { method: 'PUT', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(g) })
          .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok || j.hata) throw new Error(j.hata || 'Kaydedilemedi'); n++; }); })
          .catch(function (x) { hata.push('#' + id + ': ' + x.message); });
      });
    }, Promise.resolve()).then(function () {
      bildir(n + ' sipariş güncellendi.' + (hata.length ? ' Olmayan: ' + hata.join(' · ') : '') + ' Liste yenileniyor…');
      setTimeout(function () { location.reload(); }, hata.length ? 2500 : 700);
    });
  });
  tazele();
})();
