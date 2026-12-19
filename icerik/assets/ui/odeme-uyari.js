/* Odeme uyarisi: ust bar -> liste; odeme kontrolu (zorunlu tur) -> vadesi gelenler icin Odendi / Kismi / Ertele. ZORLAMAZ (Ahmet 19.12.2026):
   pencere her zaman kapatilir; kapatilinca sunucuya bildirilir (api=kapat), tekrar saati sonra yeniden hatirlatir.
   Veri ve kurallar sunucuda (odeme-uyari.php, app/odeme_uyari.php). Tarayicida kalici veri tutulmaz. Sunucu hatasinda pencere kilitlemez. */
(function () {
  'use strict';
  var bar = document.getElementById('ou-bar'); if (!bar || !window.HTMLDialogElement) return;
  var API = bar.getAttribute('data-api'), EK = bar.getAttribute('data-ek'), CSRF = bar.getAttribute('data-csrf');
  var TEKRAR = +bar.getAttribute('data-tekrar') || 3, ERT_UYARI = +bar.getAttribute('data-ertele-uyari') || 2;
  var AY = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];
  var d, veri = null, zorunlu = false, sekme = 'bekleyen', bitti = {}; // bitti: anahtar -> mesaj (bu pencerede yapilanlar)

  function E(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function tarih(g) { if (!g) return ''; var p = String(g).slice(0, 10).split('-'); return (+p[2]) + ' ' + AY[+p[1] - 1]; }
  function tl(k, birim) { if (k == null) return 'tutar yok'; return (k / 100).toLocaleString('tr-TR', { minimumFractionDigits: k % 100 ? 2 : 0, maximumFractionDigits: 2 }) + ' ' + (birim && birim !== 'TL' ? birim : '₺'); }
  function girdi(k) { return k == null ? '' : (k / 100).toFixed(2).replace('.', ','); }
  function gunEkle(g, n) { var t = new Date(g + 'T12:00:00'); t.setDate(t.getDate() + n); return t.toISOString().slice(0, 10); }
  function api(yol, govde) {
    var o = { credentials: 'same-origin', headers: { 'X-CSRF-Token': CSRF, 'Accept': 'application/json' } };
    if (govde) { o.method = 'POST'; o.body = govde; }
    return fetch(API + '?api=' + yol, o).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok || !j.ok) throw new Error(j.hata || 'İşlem yapılamadı (' + r.status + ').'); return j; });
    });
  }

  function kur() {
    d = document.createElement('dialog'); d.className = 'ou-d'; d.setAttribute('aria-labelledby', 'ou-baslik');
    document.body.appendChild(d);
    d.addEventListener('close', kapandi);
    d.addEventListener('click', tikla);
    d.addEventListener('submit', gonder);
    d.addEventListener('change', function (e) { if (e.target.name === 'yontem') { var c = e.target.form.querySelector('.ou-cek'); if (c) c.hidden = e.target.value !== 'cek'; } });
  }
  function kapandi() { if (zorunlu) { zorunlu = false; api('kapat', new FormData()).catch(function () {}); } if (Object.keys(bitti).length) location.reload(); }
  function kalanTur() { return (veri ? veri.tur : []).filter(function (a) { return !bitti[a]; }); }

  function ac(z) {
    zorunlu = !!z; sekme = 'bekleyen'; bitti = {};
    if (!d) kur();
    d.innerHTML = '<div class="ou-ic"><p class="ou-bos">Yükleniyor…</p></div>';
    if (!d.open) d.showModal();
    return api('liste').then(function (j) {
      veri = j;
      if (zorunlu && !j.tur.length) zorunlu = false; // baska biri islemis
      ciz();
    }).catch(function (e) { zorunlu = false; d.innerHTML = '<div class="ou-ic"><p class="ou-hata">' + E(e.message) + '</p></div><div class="ou-alt"><span class="ou-kalan"></span><button type="button" class="dg" data-kapat>Kapat</button></div>'; });
  }

  function ciz() {
    var tur = veri.tur, kal = kalanTur();
    var ust = zorunlu
      ? '<div class="ou-ust"><div><h2 id="ou-baslik">Ödeme kontrolü</h2><p>Vadesi gelen ve geçen ' + tur.length + ' kayıt var: ödendi, kısmi ödendi ya da ertele. İstersen şimdi kapat; ' + TEKRAR + ' saat sonra yeniden hatırlatılır.</p></div><button type="button" class="dg dg--sade" data-kapat aria-label="Kapat">✕</button></div>'
      : '<div class="ou-ust"><div><h2 id="ou-baslik">Ödemeler</h2><p>' + E(veri.bar || 'Vadesi gelen ödeme yok') + '</p></div><button type="button" class="dg dg--sade" data-kapat aria-label="Kapat">✕</button></div>' +
        '<div class="ou-sekme" role="tablist">' + [['bekleyen', 'İşlem bekleyen (' + veri.kalemler.length + ')'], ['yakin', 'Yaklaşan (' + veri.yakin.length + ')'], ['gecmis', 'Geçmiş']].map(function (s) {
          return '<button type="button" role="tab" data-sekme="' + s[0] + '" class="' + (sekme === s[0] ? 'on' : '') + '" aria-selected="' + (sekme === s[0]) + '">' + s[1] + '</button>'; }).join('') + '</div>';
    var ic;
    if (sekme === 'gecmis') ic = '<p class="ou-bos">Yükleniyor…</p>';
    else {
      var l = sekme === 'yakin' ? veri.yakin : (zorunlu ? veri.kalemler.filter(function (x) { return tur.indexOf(x.anahtar) >= 0 || bitti[x.anahtar]; }) : veri.kalemler);
      Object.keys(bitti).forEach(function (a) { if (!l.some(function (x) { return x.anahtar === a; }) && bitti[a].x && sekme === 'bekleyen') l = l.concat([bitti[a].x]); });
      l = l.slice().sort(function (a, b) { return a.vade < b.vade ? -1 : a.vade > b.vade ? 1 : (a.gelir === b.gelir ? 0 : a.gelir ? 1 : -1); });
      ic = l.length ? l.map(kart).join('') : '<p class="ou-bos">' + (sekme === 'yakin' ? 'Önümüzdeki 3 günde vadesi gelen yok.' : 'İşlem bekleyen ödeme yok. ✓') + '</p>';
    }
    var alt = zorunlu
      ? '<div class="ou-alt"><span class="ou-kalan">' + (kal.length ? 'Kalan: ' + kal.length + ' kayıt' : 'Hepsi işlendi. ✓') + '</span><button type="button" class="dg' + (kal.length ? '' : ' dg--ana') + '" data-kapat>' + (kal.length ? 'Sonra hatırlat' : 'Tamam') + '</button></div>'
      : '<div class="ou-alt"><span class="ou-kalan"></span><button type="button" class="dg" data-kapat>Kapat</button></div>';
    d.innerHTML = ust + '<div class="ou-ic">' + ic + '</div>' + alt;
    if (sekme === 'gecmis') gecmis();
  }

  function kart(x) {
    var b = bitti[x.anahtar];
    var gun = x.gun < 0 ? '<span class="ou-gec">' + (-x.gun) + ' gün geçti</span>' : x.gun === 0 ? '<span class="ou-bugun">Bugün</span>' : '<span>' + x.gun + ' gün sonra</span>';
    var ert = x.erteleme ? '<span class="ou-ert' + (x.erteleme > ERT_UYARI ? ' ou-ert--cok' : '') + '">' + x.erteleme + ' kez ertelendi' + (x.erteleme > ERT_UYARI ? ' — tekrar ertelemeyin' : '') + '</span>' : '';
    var h = '<article class="ou-k' + (b ? ' ou-k--bitti' : '') + '" data-a="' + E(x.anahtar) + '">' +
      '<div class="ou-k-ust"><div class="ou-k-ad"><b>' + E(x.ad) + '</b>' + (x.aciklama ? '<small>' + E(x.aciklama) + '</small>' : '') + '</div><span class="ou-k-tutar">' + E(tl(x.tutar, x.birim)) + '</span></div>' +
      '<div class="ou-k-meta"><span class="ou-cip">' + E(x.tur) + '</span>' + (x.cari ? '<span class="ou-cip" title="Cari / haftalık ödeme: ödeme kontrolünde sorulmaz">cari</span>' : '') + '<span>Vade ' + E(tarih(x.vade)) + '</span>' + gun + ert +
        (x.url && !zorunlu ? '<a href="' + E(x.url) + '">Kaydı aç</a>' : '') + '</div>';
    if (b) return h + '<p class="ou-bitti">✓ ' + E(b.m) + '</p></article>';
    if (sekme === 'yakin' && x.gun > 0) return h + '</article>';
    var g = x.gelir;
    return h + '<div class="ou-k-dg">' +
      '<button type="button" class="dg" data-f="odendi">' + (x.kaynak === 'tc' ? 'Ödendi (karşılığı vardı)' : g ? 'Tahsil edildi' : 'Ödendi') + '</button>' +
      (x.kismi ? '<button type="button" class="dg" data-f="kismi">' + (g ? 'Kısmi tahsil' : 'Kısmi ödendi') + '</button>' : '') +
      '<button type="button" class="dg" data-f="ertele">Ertele</button></div></article>';
  }

  function form(k, x, tip) {
    var eski = k.querySelector('.ou-f'); if (eski) eski.remove();
    Array.prototype.forEach.call(k.querySelectorAll('[data-f]'), function (b) { b.classList.toggle('on', b.getAttribute('data-f') === tip); });
    var bugun = veri.bugun, h;
    if (tip === 'ertele') {
      h = '<form class="ou-f" data-tip="ertele" novalidate>' +
        (x.erteleme >= ERT_UYARI ? '<p class="ou-not ou-not--uyari">Bu ödeme daha önce ' + x.erteleme + ' kez ertelendi. Tekrar ertelemek yerine ödemeyi planlayın.</p>' : '') +
        '<label>Yeni tarih<input type="date" name="yeni_tarih" required min="' + gunEkle(bugun, 1) + '" value="' + gunEkle(bugun, 7) + '"></label>' +
        '<div class="ou-gen"><span class="ou-hizli">' + [1, 3, 7, 14, 30].map(function (n) { return '<button type="button" data-gun="' + n + '">+' + n + ' gün</button>'; }).join('') + '</span></div>' +
        '<label class="ou-gen">Not (isteğe bağlı)<textarea name="sebep" maxlength="500" placeholder="Örn. haftalık ödemede kapanacak"></textarea></label>' +
        '<p class="ou-not">Ertelemeler geçmişte görünür.</p><ul class="ou-onceki" hidden></ul>';
    } else {
      var kismi = tip === 'kismi', tutarSor = kismi || x.tutar == null, g = x.gelir;
      h = '<form class="ou-f" data-tip="' + tip + '" novalidate>' +
        (tutarSor ? '<label>' + (kismi ? (g ? 'Tahsil edilen' : 'Ödenen') + ' tutar' : 'Tutar') + ' (₺)<input name="tutar" inputmode="decimal" required placeholder="' + (x.tutar != null ? 'Kalan ' + E(girdi(x.tutar)) : '0,00') + '"></label>'
          : '<p class="ou-not ou-gen">' + (g ? 'Tahsil edilen' : 'Ödenen') + ': <b>' + E(tl(x.tutar, x.birim)) + '</b></p>') +
        '<label>' + (g ? 'Tahsil' : 'Ödeme') + ' tarihi<input type="date" name="tarih" required max="' + bugun + '" value="' + bugun + '"></label>' +
        (x.kaynak === 'tv' ? '<label>Yöntem<select name="yontem" required><option value="havale">Havale/EFT</option><option value="nakit">Nakit</option><option value="kart">Kredi kartı</option><option value="cek">Çek</option></select></label>' +
          '<label class="ou-cek" hidden>Çek vadesi<input type="date" name="cek_vade" min="' + bugun + '"></label>' : '') +
        '<label class="ou-gen">Açıklama (isteğe bağlı)<input name="aciklama" maxlength="500"></label>' +
        '<label class="ou-gen">Dekont (isteğe bağlı · PDF/JPG/PNG)<input type="file" name="dosya" accept="application/pdf,image/jpeg,image/png,image/webp"></label>';
    }
    h += '<p class="ou-hata ou-gen" hidden></p><div class="ou-f-dg"><button type="submit" class="dg dg--ana">' + (tip === 'ertele' ? 'Ertele' : 'Kaydet') + '</button><button type="button" class="dg dg--sade" data-vazgec>Vazgeç</button></div></form>';
    k.insertAdjacentHTML('beforeend', h);
    var f = k.querySelector('.ou-f'); var ilk = f.querySelector('input:not([type=date]):not([type=file]), textarea'); if (ilk && tip !== 'ertele') ilk.focus();
    if (tip === 'ertele' && x.erteleme) api('gecmis&anahtar=' + encodeURIComponent(x.anahtar)).then(function (j) {
      var u = f.querySelector('.ou-onceki'), e = j.gecmis.filter(function (g) { return g.islem === 'ertele'; });
      if (!e.length) return; u.hidden = false;
      u.innerHTML = e.map(function (g) { return '<li>' + E(tarih(g.eski)) + ' → ' + E(tarih(g.yeni)) + (g.sebep ? ': ' + E(g.sebep) : '') + ' <small>(' + E(g.kim) + ')</small></li>'; }).join('');
    }).catch(function () {});
  }

  function bul(a) { return veri.kalemler.concat(veri.yakin).filter(function (x) { return x.anahtar === a; })[0]; }
  function tikla(e) {
    var t = e.target;
    if (t.closest('[data-kapat]')) { d.close(); return; }
    var s = t.closest('[data-sekme]'); if (s) { sekme = s.getAttribute('data-sekme'); ciz(); return; }
    var k = t.closest('.ou-k'); if (!k) return;
    var x = bul(k.getAttribute('data-a'));
    var fb = t.closest('[data-f]'); if (fb && x) { form(k, x, fb.getAttribute('data-f')); return; }
    if (t.closest('[data-vazgec]')) { var f = k.querySelector('.ou-f'); if (f) f.remove(); Array.prototype.forEach.call(k.querySelectorAll('[data-f]'), function (b) { b.classList.remove('on'); }); return; }
    var g = t.closest('[data-gun]'); if (g) { k.querySelector('[name=yeni_tarih]').value = gunEkle(veri.bugun, +g.getAttribute('data-gun')); }
  }
  function gonder(e) {
    var f = e.target.closest('.ou-f'); if (!f) return; e.preventDefault();
    var k = f.closest('.ou-k'), x = bul(k.getAttribute('data-a')), tip = f.getAttribute('data-tip'), hata = f.querySelector('.ou-hata');
    function goster(m) { hata.textContent = m; hata.hidden = !m; }
    if (f.tutar && !f.tutar.value.trim()) return goster('Tutarı girin.');
    if (f.yontem && f.yontem.value === 'cek' && !f.cek_vade.value) return goster('Çek vadesini girin.');
    var fd = new FormData(f); fd.append('anahtar', x.anahtar);
    if (f.dosya && !f.dosya.files.length) fd.delete('dosya');
    var btn = f.querySelector('[type=submit]'); btn.disabled = true; goster('');
    api(tip, fd).then(function (j) {
      var m = tip === 'ertele' ? tarih(f.yeni_tarih.value) + ' tarihine ertelendi' + (j.sonuc.sayi > ERT_UYARI ? ' · ' + j.sonuc.sayi + '. erteleme!' : '')
        : tip === 'kismi' ? 'Kısmi ' + (x.gelir ? 'tahsilat' : 'ödeme') + ' kaydedildi (' + f.tutar.value + ' ₺)' : (x.gelir ? 'Tahsil edildi' : 'Ödendi') + ' olarak kaydedildi';
      bitti[x.anahtar] = { m: m, x: x };
      var tur = veri.tur; veri = j; veri.tur = zorunlu ? tur : j.tur; // turdaki sira korunur; kalan hesabi bitti ile
      if (bar.querySelector('.ou-bar-m')) bar.querySelector('.ou-bar-m').textContent = j.bar || 'Vadesi gelen ödeme kalmadı ✓';
      if (!j.bar) bar.className = 'ou-bar ou-bar--bugun';
      ciz();
    }).catch(function (er) { btn.disabled = false; goster(er.message); if (/artık açık değil/.test(er.message)) api('liste').then(function (j) { veri.kalemler = j.kalemler; }); });
  }
  function gecmis() {
    api('gecmis').then(function (j) {
      var ic = d.querySelector('.ou-ic'); if (!ic || sekme !== 'gecmis') return;
      var AD = { odendi: 'Ödendi', kismi: 'Kısmi', ertele: 'Ertelendi' };
      ic.innerHTML = j.gecmis.length ? j.gecmis.map(function (g) {
        var det = g.islem === 'ertele' ? tarih(g.eski) + ' → ' + tarih(g.yeni) + (g.sebep ? ' · ' + g.sebep : '') : (g.tutar != null ? tl(g.tutar) : '') + (g.sebep ? ' · ' + g.sebep : '');
        return '<div class="ou-g"><time>' + E(tarih(g.zaman)) + ' ' + E(String(g.zaman).slice(11, 16)) + '</time><div><span class="ou-cip">' + E(AD[g.islem] || g.islem) + '</span> <b>' + E(g.baslik) + '</b>' +
          (g.islem === 'ertele' && g.erteleme > ERT_UYARI ? ' <span class="ou-ert ou-ert--cok">' + g.erteleme + ' kez ertelendi</span>' : '') + '</div>' +
          '<p>' + E(det) + ' · ' + E(g.kim) + (g.ek_id ? ' · <a href="' + E(EK + g.ek_id) + '" target="_blank" rel="noopener">dekont</a>' : '') + '</p></div>';
      }).join('') : '<p class="ou-bos">Son 90 günde kayıt yok.</p>';
    }).catch(function (e) { var ic = d.querySelector('.ou-ic'); if (ic) ic.innerHTML = '<p class="ou-hata">' + E(e.message) + '</p>'; });
  }

  bar.addEventListener('click', function () { ac(false); });
  if (bar.getAttribute('data-zorunlu') === '1') ac(true);
})();
