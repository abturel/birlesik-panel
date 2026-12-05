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
    btn.disabled = true; var eski = btn.textContent; btn.textContent = 'Hazırlanıyor…';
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
      .then(function () { btn.disabled = false; btn.textContent = eski; });
  }

  /* ---- Folyo SVG: secili siparislerin folyo isleri -> folyo kesim modulunun motoru (paper.js + opentype) -> renk basina bir SVG ---- */
  var kok = cubuk.dataset.folyoKok, motor = null;
  function betik(src) { return new Promise(function (ok, red) { var s = document.createElement('script'); s.src = kok + src; s.onload = ok; s.onerror = function () { red(new Error('Folyo motoru yüklenemedi.')); }; document.head.appendChild(s); }); }
  function motorYukle() {
    if (!motor) motor = betik('vendor/opentype.min.js').then(function () { return betik('vendor/paper-core.min.js'); })
      .then(function () { return betik('engine.js?v=1.4.0'); }).then(function () { return window.FolyoEngine; });
    return motor;
  }
  function fontYukle(E, ids) { // motor fontlari sayfaya gore goreli adresten alir; burada modul adresinden onceden yuklenir
    return Promise.all(ids.map(function (id) {
      var url = id === 'great' ? 'fonts/GreatVibes-Regular.ttf' : id === 'serif' ? 'fonts/NotoSerif-Regular.ttf' : 'api.php?action=font&id=' + encodeURIComponent(id);
      return fetch(kok + url, { credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw new Error('Font yüklenemedi: ' + id); return r.arrayBuffer(); })
        .then(function (b) { E.setFont(id, opentype.parse(b)); });
    }));
  }
  function post(veri) {
    var f = new FormData(); Object.keys(veri).forEach(function (k) { f.append(k, veri[k]); });
    f.append('csrf', (document.getElementById('sp-aktif') || {}).dataset ? document.getElementById('sp-aktif').dataset.csrf : '');
    return fetch(location.pathname, { method: 'POST', credentials: 'same-origin', body: f }).then(function (r) { return r.json(); })
      .then(function (j) { if (!j.ok) throw new Error(j.hata || 'İşlem yapılamadı.'); return j; });
  }
  var RENK = { gold: 'Gold', silver: 'Gümüş', black: 'Siyah', white: 'Beyaz', '': 'Renksiz' };
  function folyo(btn) {
    var ids = secili(); if (!ids.length) return;
    btn.disabled = true; var eski = btn.textContent; btn.textContent = 'Hazırlanıyor…';
    var cevap, E;
    post({ eylem: 'folyo_cikti', ids: ids.join(',') }).then(function (j) {
      cevap = j; if (!j.isler.length) throw new Error('Seçili siparişlerde kesilecek folyo yok.' + (j.eksik.length ? ' ' + j.eksik.join(' · ') : ''));
      return motorYukle();
    }).then(function (e) {
      E = e; var f = {};
      cevap.isler.forEach(function (j) { (j.template_data.nodes || []).forEach(function (n) { if (n.type === 'text') f[String(n.font)] = 1; }); });
      return fontYukle(E, Object.keys(f));
    }).then(function () {
      var gruplar = {}; cevap.isler.forEach(function (j) { var r = j.template_data.color || ''; (gruplar[r] = gruplar[r] || []).push(j); });
      var renkler = Object.keys(gruplar), sonuc = [], tarih = new Date().toISOString().slice(0, 16).replace(/[-:]/g, '').replace('T', '-');
      return renkler.reduce(function (p, r, i) {
        return p.then(function () {
          btn.textContent = 'Yerleşiyor ' + (i + 1) + '/' + renkler.length + '…';
          return E.batch(gruplar[r], cevap.ayar).then(function (res) {
            var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([res.svg], { type: 'image/svg+xml;charset=utf-8' }));
            a.download = 'folyo-' + (r || 'renksiz') + '-' + tarih + '.svg'; document.body.appendChild(a); a.click();
            setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 5000);
            sonuc.push(RENK[r] + ': ' + res.count + ' parça, ' + cevap.ayar.width + ' × ' + res.length.toFixed(0) + ' mm');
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
      .then(function () { btn.disabled = false; btn.textContent = eski; });
  }

  cubuk.addEventListener('click', function (e) {
    var b = e.target.closest('[data-secim]'); if (!b) return;
    var k = b.dataset.secim, ids = secili();
    if (k === 'temizle') { document.querySelectorAll('input[data-sec]:checked').forEach(function (i) { i.checked = false; }); tazele(); return; }
    if (!ids.length) return;
    if (k === 'folyo') { folyo(b); return; }
    if (k === 'etiket') etiket('tabaka', b);
    if (k === 'etiket-tek') etiket('tek', b);
    if (k === 'etiket-png') etiket('tabaka', b, 'png');
    if (k === 'etiket-png-tek') etiket('tek', b, 'png');
  });
  tazele();
})();
