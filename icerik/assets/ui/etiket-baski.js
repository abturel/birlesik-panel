/* Etiket baskısı penceresi (16.12.2026). "Etiket" (tek sipariş ya da toplu seçim) -> kalıba dizilmiş baskı PDF'i + yazdırma penceresi,
   aynı yerleşimden kesim dosyası (SignMaster CUT+ARMS için PDF "CutContour" ya da DXF).
   Sunucu: modules/atolye/api/etiket_zip_olustur.php (bicim=bilgi | pdf+duzen=kalip | kesim | kesim_ayar). Kalıcı veri tarayıcıda tutulmaz.
   Kullanım: <script src="etiket-baski.js" data-api="...etiket_zip_olustur.php"></script>; window.kyEtiketBaski.ac([id,...], {bitti: fn(idler)}) */
(function () {
  'use strict';
  var bu = document.currentScript, API = bu && bu.dataset.api;
  if (!API) return;
  (function () { var l = document.createElement('link'); l.rel = 'stylesheet'; l.href = bu.src.replace(/etiket-baski\.js/, 'etiket-baski.css'); document.head.appendChild(l); })();

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function post(veri) {
    return fetch(API, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(veri) });
  }
  function hataAl(r) {
    return r.json().catch(function () { return {}; }).then(function (j) { throw new Error((j.hata || 'İşlem yapılamadı.') + (j.hatalar && j.hatalar.length ? ' ' + j.hatalar.join(' · ') : '')); });
  }
  function indir(blob, ad) {
    var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = ad;
    document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 4000);
  }
  function dosyaAdi(r, yedek) { var m = /filename="([^"]+)"/.exec(r.headers.get('Content-Disposition') || ''); return m ? m[1] : yedek; }

  var dlg, durum = {};
  function kur() {
    if (dlg) return;
    dlg = document.createElement('dialog'); dlg.className = 'eb'; dlg.setAttribute('aria-labelledby', 'eb-baslik');
    dlg.innerHTML =
      '<div class="eb-ust"><div><h2 id="eb-baslik">Etiket baskısı</h2><p class="eb-ozet" id="eb-ozet" aria-live="polite"></p></div>' +
      '<button type="button" class="dg dg--ikon dg--sade" data-eb-kapat aria-label="Kapat">✕</button></div>' +
      '<div class="eb-govde">' +
      '<table class="eb-tablo"><thead><tr><th>Sipariş</th><th>Şablon</th><th class="eb-sag">Etiket</th></tr></thead><tbody id="eb-satirlar"></tbody></table>' +
      '<div class="eb-ayar">' +
      '<label>Yerleşim<select id="eb-yerlesim"><option value="sayfa">Her sipariş yeni sayfada</option><option value="satir">Art arda (yeni satırdan)</option></select></label>' +
      '<fieldset class="eb-kesim" id="eb-kesim"><legend>Kesim konturu</legend>' +
      '<label>Şekil<select id="eb-sekil"><option value="kare">Kare</option><option value="yuvarlak">Yuvarlak köşe</option><option value="daire">Daire</option></select></label>' +
      '<label>Ölçü (mm)<input id="eb-olcu" type="number" min="5" step="0.5"></label>' +
      '<label id="eb-kose-l">Köşe (mm)<input id="eb-kose" type="number" min="0" step="0.5"></label>' +
      '<label>Dosya<select id="eb-format"><option value="pdf">PDF (CutContour)</option><option value="dxf">DXF</option></select></label>' +
      '</fieldset></div>' +
      '<div class="eb-not"><b>Yazdırırken:</b> Ölçek <b>Gerçek boyut (%100)</b> · “Sayfaya sığdır” kapalı · Kenar boşluğu <b>Yok</b> · Kâğıt <b>329 × 483 mm</b>.' +
      ' Kalıp: ARMS işaretli boş şablon (köşe işaretleri ve KY yazıları yerinde).</div>' +
      '<p class="eb-durum" id="eb-durum" role="status" hidden></p>' +
      '<p class="eb-yedek" id="eb-yedek" hidden><button type="button" class="dg dg--kucuk dg--sade" id="eb-yedek-btn">Çıkmayanları etiket aracında aç</button></p>' +
      '</div>' +
      '<div class="eb-alt"><button type="button" class="dg" id="eb-kesim-btn">Kesim dosyası</button><span class="bosluk"></span>' +
      '<button type="button" class="dg" id="eb-indir">PDF indir</button><button type="button" class="dg dg--ana" id="eb-yazdir">Yazdır</button></div>';
    document.body.appendChild(dlg);
    dlg.querySelector('[data-eb-kapat]').addEventListener('click', function () { dlg.close(); });
    dlg.addEventListener('close', function () { if (durum.bitti && durum.basilan) durum.bitti(durum.basilan); });
    dlg.addEventListener('input', function (e) { if (e.target.matches('[data-adet], #eb-yerlesim')) ozet(); });
    dlg.addEventListener('change', function (e) { if (e.target.closest('#eb-kesim')) kesimKaydet(); if (e.target.id === 'eb-yerlesim') ozet(); });
    $('eb-yazdir').addEventListener('click', function () { pdf(true); });
    $('eb-indir').addEventListener('click', function () { pdf(false); });
    $('eb-kesim-btn').addEventListener('click', kesim);
    $('eb-yedek-btn').addEventListener('click', function () {
      var atla = durum.liste.filter(function (s) { return s.uyari; }).map(function (s) { return s.id; });
      if (durum.yedek && atla.length) { dlg.close(); durum.yedek(atla); }
    });
  }
  function $(id) { return document.getElementById(id); }
  function bildir(t, hata) { var p = $('eb-durum'); p.textContent = t; p.hidden = !t; p.classList.toggle('eb-durum--hata', !!hata); }
  function mesgul(m) { ['eb-yazdir', 'eb-indir', 'eb-kesim-btn'].forEach(function (id) { $(id).disabled = m; }); }

  function adetler() {
    var o = {}; dlg.querySelectorAll('[data-adet]').forEach(function (i) { o[i.dataset.adet] = Math.max(0, parseInt(i.value, 10) || 0); }); return o;
  }
  function gecerliIdler() { return durum.liste.filter(function (s) { return !s.uyari; }).map(function (s) { return s.id; }); }
  function sayfaSay(adt) { // sunucudaki ky_etiket_yerlesim ile ayni
    var per = durum.per, cols = durum.tabaka.cols, satir = $('eb-yerlesim').value === 'satir', s = 0, h = per;
    gecerliIdler().forEach(function (id) {
      var n = adt[id] || 0; if (!n) return;
      if (satir) { if (h % cols) h += cols - h % cols; } else h = per;
      for (var k = 0; k < n; k++) { if (h >= per) { s++; h = 0; } h++; }
    });
    return s;
  }
  function ozet() {
    var a = adetler(), ids = gecerliIdler(), top = ids.reduce(function (t, id) { return t + (a[id] || 0); }, 0), atla = durum.liste.length - ids.length;
    $('eb-ozet').textContent = ids.length + ' sipariş · ' + top + ' etiket · ' + sayfaSay(a) + ' sayfa (' + durum.per + '’lik)' + (atla ? ' · ' + atla + ' sipariş çıkmayacak' : '');
    var bos = !ids.length || !top; $('eb-yazdir').disabled = $('eb-indir').disabled = $('eb-kesim-btn').disabled = bos;
  }
  function kesimDoldur(k, yonetici) {
    $('eb-sekil').value = k.sekil; $('eb-olcu').value = k.olcu; $('eb-olcu').max = durum.tabaka.cell; $('eb-kose').value = k.kose; $('eb-format').value = k.bicim;
    $('eb-kose-l').hidden = k.sekil !== 'yuvarlak';
    dlg.querySelectorAll('#eb-kesim select:not(#eb-format), #eb-kesim input').forEach(function (x) { x.disabled = !yonetici; });
  }
  function kesimKaydet() {
    $('eb-kose-l').hidden = $('eb-sekil').value !== 'yuvarlak';
    if (!durum.yonetici) return;
    post({ bicim: 'kesim_ayar', kesim: { sekil: $('eb-sekil').value, olcu: parseFloat($('eb-olcu').value), kose: parseFloat($('eb-kose').value), bicim: $('eb-format').value } })
      .then(function (r) { return r.ok ? r.json() : hataAl(r); })
      .then(function (j) { kesimDoldur(j.kesim, true); })
      .catch(function (e) { bildir(e.message, true); });
  }

  function yazdir(url) {
    var fr = document.createElement('iframe'); fr.className = 'eb-yazici'; fr.title = 'Baskı'; fr.src = url;
    fr.onload = function () {
      setTimeout(function () {
        try { fr.contentWindow.focus(); fr.contentWindow.print(); }
        catch (e) { window.open(url, '_blank', 'noopener'); }
      }, 400);
    };
    document.body.appendChild(fr);
    setTimeout(function () { fr.remove(); }, 10 * 60 * 1000);
  }
  function pdf(yazdirSonra) {
    var ids = gecerliIdler(); if (!ids.length) return;
    mesgul(true); bildir('PDF hazırlanıyor…');
    post({ ids: ids, bicim: 'pdf', duzen: 'kalip', yerlesim: $('eb-yerlesim').value, adetler: adetler(), sablon_zorunlu: 1, isaretle: 1 })
      .then(function (r) {
        if (!r.ok || (r.headers.get('Content-Type') || '').indexOf('application/pdf') < 0) return hataAl(r);
        var idler = (r.headers.get('X-Etiket-Idler') || '').split(',').filter(Boolean).map(Number), hata = r.headers.get('X-Etiket-Hata');
        var sayfa = r.headers.get('X-Etiket-Sayfa'), top = r.headers.get('X-Etiket-Toplam');
        return r.blob().then(function (b) {
          durum.basilan = idler; durum.kesimIdler = idler;
          if (durum.url) URL.revokeObjectURL(durum.url);
          durum.url = URL.createObjectURL(b);
          if (yazdirSonra) yazdir(durum.url); else indir(b, dosyaAdi(r, 'etiket-baski.pdf'));
          bildir(top + ' etiket, ' + sayfa + ' sayfa hazır' + (yazdirSonra ? '; yazdırma penceresi açılıyor' : '') + '. “Etiket basıldı” işaretlendi.' +
            (hata ? ' Çıkmayanlar: ' + decodeURIComponent(hata) : '') + ' Sonra “Kesim dosyası” ile kesime gönderin.');
          var a = document.createElement('a'); a.href = durum.url; a.target = '_blank'; a.rel = 'noopener'; a.textContent = ' PDF’i yeni sekmede aç'; $('eb-durum').appendChild(a);
        });
      })
      .catch(function (e) { bildir(e.message, true); })
      .then(function () { mesgul(false); ozet(); });
  }
  function kesim() {
    var ids = durum.kesimIdler && durum.kesimIdler.length ? durum.kesimIdler : gecerliIdler(); if (!ids.length) return;
    mesgul(true); bildir('Kesim dosyası hazırlanıyor…');
    post({ ids: ids, bicim: 'kesim', format: $('eb-format').value, yerlesim: $('eb-yerlesim').value, adetler: adetler() })
      .then(function (r) {
        if (!r.ok) return hataAl(r);
        return r.blob().then(function (b) {
          indir(b, dosyaAdi(r, 'etiket-kesim'));
          var s = +r.headers.get('X-Etiket-Sayfa') || 1;
          bildir('Kesim dosyası indirildi' + (s > 1 ? ' (' + s + ' sayfa, her sayfa ayrı dosya, zip içinde)' : '') + '. SignMaster’da açın, ARMS ile kesin.');
        });
      })
      .catch(function (e) { bildir(e.message, true); })
      .then(function () { mesgul(false); ozet(); });
  }

  function ac(ids, sec) {
    ids = (ids || []).map(Number).filter(Boolean); if (!ids.length) return;
    kur(); durum = { bitti: sec && sec.bitti, yedek: sec && sec.yedek, basilan: null, kesimIdler: null, url: durum.url };
    $('eb-yedek').hidden = true;
    $('eb-satirlar').innerHTML = '<tr><td colspan="3" class="eb-bos">Yükleniyor…</td></tr>'; $('eb-ozet').textContent = ''; bildir('');
    mesgul(true);
    if (!dlg.open) dlg.showModal();
    post({ ids: ids, bicim: 'bilgi' })
      .then(function (r) { return r.ok ? r.json() : hataAl(r); })
      .then(function (j) {
        durum.liste = j.siparisler; durum.per = j.per; durum.tabaka = j.tabaka; durum.yonetici = !!j.yonetici;
        kesimDoldur(j.kesim, durum.yonetici);
        $('eb-satirlar').innerHTML = j.siparisler.map(function (s) {
          return '<tr' + (s.uyari ? ' class="eb-atla"' : '') + '><td><b>' + esc(s.cift) + '</b><small>' + esc(s.no) + (s.tarih ? ' · ' + esc(s.tarih) : '') + '</small>' +
            (s.uyari ? '<span class="cip cip--bugun">' + esc(s.uyari) + '</span>' : '') + '</td>' +
            '<td>' + (s.sablon ? '<span class="eb-kod">' + esc(s.sablon) + '</span>' : '—') + '</td>' +
            '<td class="eb-sag">' + (s.uyari ? '<small>çıkmaz</small>' : '<input type="number" min="0" max="' + (j.per * 20) + '" value="' + (+s.adet) + '" data-adet="' + (+s.id) + '" aria-label="' + esc(s.cift) + ' etiket adedi">' +
              (s.cikolata ? '<small>' + (+s.cikolata) + ' çikolata</small>' : '<small>adet yok · ' + j.per + '’lik sayfa</small>')) + '</td></tr>';
        }).join('') || '<tr><td colspan="3" class="eb-bos">Sipariş bulunamadı.</td></tr>';
        $('eb-yedek').hidden = !(durum.yedek && j.siparisler.some(function (s) { return s.uyari; }));
        if (!j.kalip) bildir('Kalıp dosyası okunamadı: sayfa kalıpsız (ARMS işaretleri olmadan) çıkar.', true);
        mesgul(false); ozet();
      })
      .catch(function (e) { $('eb-satirlar').innerHTML = ''; bildir(e.message, true); });
  }
  window.kyEtiketBaski = { ac: ac };
})();
