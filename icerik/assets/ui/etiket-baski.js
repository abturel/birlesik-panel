/* Etiket baskısı penceresi (16.12.2026). "Etiket" (tek sipariş ya da toplu seçim) -> etiketler ARMS işaretli 329×483 kalıba dizilmiş PDF:
   indir ya da yazdır. Etiketi ve PDF'i Etiket Sistemi'nin kendi kodu üretir (modules/etiket/index.php gizli çerçevede, "etiket-baski" köprüsü):
   Toplu Liste / Özel model baskıyla birebir aynı çizim ve yerleşim. Sunucu yalnız sipariş bilgisi ve "etiket basıldı" işareti
   (modules/atolye/api/etiket_zip_olustur.php bicim=bilgi | isaretle). Kalıcı veri tarayıcıda tutulmaz.
   Kullanım: <script src="etiket-baski.js" data-api="...etiket_zip_olustur.php" data-arac="...modules/etiket/index.php"></script>
   window.kyEtiketBaski.ac([id,...], {bitti: fn(idler), yedek: fn(atlananIdler)}) */
(function () {
  'use strict';
  var bu = document.currentScript, API = bu && bu.dataset.api, ARAC = bu && bu.dataset.arac;
  if (!API || !ARAC) return;
  (function () { var l = document.createElement('link'); l.rel = 'stylesheet'; l.href = bu.src.replace(/etiket-baski\.js/, 'etiket-baski.css'); document.head.appendChild(l); })();

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function post(veri) { return fetch(API, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(veri) }); }
  function json(r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok || j.hata) throw new Error(j.hata || 'İşlem yapılamadı.'); return j; }); }
  function $(id) { return document.getElementById(id); }

  /* ---- Etiket Sistemi köprüsü: gizli çerçeve ---- */
  var kopru = null;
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
        var t = setTimeout(function () { window.removeEventListener('message', dinle); red(new Error('Etiket Sistemi yanıt vermedi.')); }, 180000);
        function dinle(e) {
          if (e.origin !== location.origin || e.source !== fr.contentWindow || !e.data || e.data.ky !== 'etiket-baski-yanit') return;
          var d = e.data;
          if (d.tip === 'durum') { if (durumFn) durumFn(d.m); return; }
          if (d.tip === 'hazir') return;
          clearTimeout(t); window.removeEventListener('message', dinle);
          if (d.tip === 'hata') red(new Error(d.m)); else ok(d);
        }
        window.addEventListener('message', dinle);
        fr.contentWindow.postMessage(mesaj, location.origin);
      });
    });
  }

  var dlg, durum = {};
  function kur() {
    if (dlg) return;
    dlg = document.createElement('dialog'); dlg.className = 'eb'; dlg.setAttribute('aria-labelledby', 'eb-baslik');
    dlg.innerHTML =
      '<div class="eb-ust"><div><h2 id="eb-baslik">Etiket baskısı</h2><p class="eb-ozet" id="eb-ozet" aria-live="polite"></p></div>' +
      '<button type="button" class="dg dg--ikon dg--sade" data-eb-kapat aria-label="Kapat">✕</button></div>' +
      '<div class="eb-govde">' +
      '<table class="eb-tablo"><thead><tr><th>Sipariş</th><th>Etiket</th><th class="eb-sag">Adet</th></tr></thead><tbody id="eb-satirlar"></tbody></table>' +
      '<div class="eb-ayar"><label>Yerleşim<select id="eb-yerlesim">' +
      '<option value="sayfa">Her sipariş yeni sayfada (adet kadar, kalan boş)</option>' +
      '<option value="seq">Sırayla diz (art arda)</option>' +
      '<option value="fill">Sayfayı doldur (sipariş başına tam sayfa)</option></select></label></div>' +
      '<div class="eb-not"><b>Yazdırırken:</b> Ölçek <b>Gerçek boyut (%100)</b> · “Sayfaya sığdır” kapalı · Kenar boşluğu <b>Yok</b> · Kâğıt <b>329 × 483 mm</b>.' +
      ' Kalıp: ARMS işaretli boş şablon (köşe işaretleri ve KY yazıları yerinde).</div>' +
      '<p class="eb-durum" id="eb-durum" role="status" hidden></p>' +
      '<p class="eb-yedek" id="eb-yedek" hidden><button type="button" class="dg dg--kucuk dg--sade" id="eb-yedek-btn">Çıkmayanları etiket aracında aç</button></p>' +
      '</div>' +
      '<div class="eb-alt"><span class="bosluk"></span><button type="button" class="dg" id="eb-indir">PDF indir</button><button type="button" class="dg dg--ana" id="eb-yazdir">Yazdır</button></div>';
    document.body.appendChild(dlg);
    dlg.querySelector('[data-eb-kapat]').addEventListener('click', function () { dlg.close(); });
    dlg.addEventListener('close', function () { if (durum.bitti && durum.basilan) durum.bitti(durum.basilan); });
    dlg.addEventListener('input', function (e) { if (e.target.matches('[data-adet]')) ozet(); });
    dlg.addEventListener('change', function (e) { if (e.target.id === 'eb-yerlesim') ozet(); });
    $('eb-yazdir').addEventListener('click', function () { pdf(true); });
    $('eb-indir').addEventListener('click', function () { pdf(false); });
    $('eb-yedek-btn').addEventListener('click', function () {
      var atla = durum.liste.filter(function (s) { return s.hata; }).map(function (s) { return s.id; });
      if (durum.yedek && atla.length) { dlg.close(); durum.yedek(atla); }
    });
  }
  function bildir(t, hata) { var p = $('eb-durum'); p.textContent = t; p.hidden = !t; p.classList.toggle('eb-durum--hata', !!hata); }
  function mesgul(m) { $('eb-yazdir').disabled = $('eb-indir').disabled = m; }

  function adetler() { var o = {}; dlg.querySelectorAll('[data-adet]').forEach(function (i) { o[i.dataset.adet] = Math.max(0, parseInt(i.value, 10) || 0); }); return o; }
  function gecerli() { return durum.liste.filter(function (s) { return !s.hata; }); }
  function sayfaSay(a) { // araçtaki dizilimle aynı
    var per = durum.per, ys = $('eb-yerlesim').value, g = gecerli();
    if (ys === 'seq') return Math.ceil(g.reduce(function (t, s) { return t + (a[s.id] || 0); }, 0) / per);
    return g.reduce(function (t, s) { return t + Math.ceil((a[s.id] || 0) / per); }, 0);
  }
  function ozet() {
    if (!durum.liste) return;
    var a = adetler(), g = gecerli(), top = g.reduce(function (t, s) { return t + (a[s.id] || 0); }, 0), atla = durum.liste.length - g.length;
    var sayfa = sayfaSay(a);
    if ($('eb-yerlesim').value === 'fill') top = sayfa * durum.per;
    $('eb-ozet').textContent = g.length + ' sipariş · ' + top + ' etiket · ' + sayfa + ' sayfa (' + durum.per + '’lik)' + (atla ? ' · ' + atla + ' sipariş çıkmayacak' : '');
    mesgul(!g.length || !top);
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
    mesgul(true); bildir('PDF hazırlanıyor…');
    sor({ ky: 'etiket-baski', yerlesim: $('eb-yerlesim').value, satirlar: g.map(function (s) { return { id: s.id, satir: s.satir, adet: a[s.id] || 0 }; }) }, function (m) { bildir(m + '…'); })
      .then(function (d) {
        var b = new Blob([d.bytes], { type: 'application/pdf' });
        if (durum.url) URL.revokeObjectURL(durum.url);
        durum.url = URL.createObjectURL(b);
        if (yazdirSonra) yazdir(durum.url);
        else { var l = document.createElement('a'); l.href = durum.url; l.download = 'etiket-baski-' + new Date().toISOString().slice(0, 16).replace(/[-:T]/g, '') + '.pdf'; document.body.appendChild(l); l.click(); l.remove(); }
        return post({ bicim: 'isaretle', ids: d.idler }).then(json).then(function () {
          durum.basilan = d.idler;
          bildir(d.toplam + ' etiket, ' + d.sayfa + ' sayfa hazır' + (yazdirSonra ? '; yazdırma penceresi açılıyor' : '') + '. “Etiket basıldı” işaretlendi.' +
            (d.kalip ? '' : ' Dikkat: kalıp okunamadı, sayfa kalıpsız çıktı.'), !d.kalip);
          var l2 = document.createElement('a'); l2.href = durum.url; l2.target = '_blank'; l2.rel = 'noopener'; l2.textContent = ' PDF’i yeni sekmede aç'; $('eb-durum').appendChild(l2);
        });
      })
      .catch(function (e) { bildir(e.message, true); })
      .then(function () { ozet(); });
  }

  function ac(ids, sec) {
    ids = (ids || []).map(Number).filter(Boolean); if (!ids.length) return;
    kur(); durum = { bitti: sec && sec.bitti, yedek: sec && sec.yedek, url: durum.url };
    $('eb-yedek').hidden = true; $('eb-satirlar').innerHTML = '<tr><td colspan="3" class="eb-bos">Etiketler hazırlanıyor…</td></tr>'; $('eb-ozet').textContent = ''; bildir('');
    mesgul(true);
    if (!dlg.open) dlg.showModal();
    post({ ids: ids, bicim: 'bilgi' }).then(json)
      .then(function (j) {
        durum.per = j.per;
        var okunacak = j.siparisler.filter(function (s) { return !s.uyari; }).map(function (s) { return { id: s.id, satir: s.satir }; });
        return (okunacak.length ? sor({ ky: 'etiket-kontrol', satirlar: okunacak }) : Promise.resolve({ satirlar: [] })).then(function (k) {
          var kon = {}; k.satirlar.forEach(function (x) { kon[x.id] = x; });
          durum.liste = j.siparisler.map(function (s) { var x = kon[s.id] || {}; return Object.assign({}, s, x, { hata: s.uyari || x.hata || '' }); });
        });
      })
      .then(function () {
        $('eb-satirlar').innerHTML = durum.liste.map(function (s) {
          return '<tr' + (s.hata ? ' class="eb-atla"' : '') + '><td><b>' + esc(s.cift || s.isim) + '</b><small>' + esc(s.no) + '</small>' +
            (s.hata ? '<span class="cip cip--bugun">' + esc(s.hata) + '</span>' : '') + (s.not ? '<span class="cip cip--bugun">' + esc(s.not) + '</span>' : '') + '</td>' +
            '<td>' + (s.hata ? '—' : '<span class="eb-et">' + (s.onizleme ? '<img src="' + esc(s.onizleme) + '" alt="" width="56" height="56">' : '') +
              '<span><span class="eb-kod">' + esc(s.sablon) + '</span><small>' + esc(s.isim) + (s.tarih ? ' · ' + esc(s.tarih) : '') + (s.renk ? ' · ' + esc(s.renk) : '') + '</small></span></span>') + '</td>' +
            '<td class="eb-sag">' + (s.hata ? '<small>çıkmaz</small>' : '<input type="number" min="0" max="' + (durum.per * 20) + '" value="' + (+s.adet) + '" data-adet="' + (+s.id) + '" aria-label="' + esc(s.cift) + ' etiket adedi">' +
              (s.cikolata ? '<small>' + (+s.cikolata) + ' çikolata</small>' : '<small>adet yok · ' + durum.per + '’lik sayfa</small>')) + '</td></tr>';
        }).join('') || '<tr><td colspan="3" class="eb-bos">Sipariş bulunamadı.</td></tr>';
        $('eb-yedek').hidden = !(durum.yedek && durum.liste.some(function (s) { return s.hata; }));
        ozet();
      })
      .catch(function (e) { $('eb-satirlar').innerHTML = ''; bildir(e.message, true); });
  }
  window.kyEtiketBaski = { ac: ac };
})();
