/* Siparisler > secim cubugu > "Kargo etiketi": secili siparisler icin kontrol penceresi (alici, adres, il/ilce, desi, parca, odeme, aciklama = cift isimleri)
   -> sirayla Yurtici gonderisi (kargo-api.php?api=ac) -> 10x10 etiket sayfasi (kargo-etiket.php?yazdir=1). Gonderisi acilan siparis listeden duser.
   Kalici veri tarayicida tutulmaz. */
(function () {
  'use strict';
  var cubuk = document.getElementById('sp-secim'); if (!cubuk) return;
  var API = cubuk.getAttribute('data-kargo-api'), ETIKET = cubuk.getAttribute('data-kargo-etiket'), AYAR = cubuk.getAttribute('data-kargo-ayar'), CSRF = cubuk.getAttribute('data-csrf');
  if (!API) return;
  var dlg = document.createElement('dialog'); dlg.className = 'kd'; dlg.setAttribute('aria-labelledby', 'kd-baslik'); document.body.appendChild(dlg);
  var veri = null, calisiyor = false, acilan = [];
  var ODEME = { gonderici: 'Gönderici öder', alici: 'Alıcı öder' };
  var ORTAM = {
    canli: 'Canlı: Yurtiçi\'nde gerçek gönderi açılır.',
    test: 'Test ortamı: Yurtiçi test sunucusu (YKTEST). Gerçek gönderi açılmaz; alıcının adı, telefonu ve adresi yerine deneme bilgisi gider. Etiket "TEST" yazılı basılır.',
    sahte: 'Geliştirme kopyası: Yurtiçi\'ne bağlanılmaz, sahte sunucu yanıt verir. Etiket "TEST" yazılı basılır.'
  };
  function e(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function secili() { return Array.prototype.map.call(document.querySelectorAll('input[data-sec]:checked'), function (i) { return i.value; }); }
  function iste(yol, govde) {
    return fetch(API + '?api=' + yol, govde ? { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF }, body: JSON.stringify(govde) } : { credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return { hata: 'Sunucu yanıtı okunamadı.' }; }).then(function (j) { if (!r.ok && !('ok' in j && j.gonderi_id)) { var x = new Error(j.hata || 'İşlem yapılamadı.'); x.j = j; throw x; } return j; }); });
  }
  function kapat() { if (calisiyor) return; dlg.close(); document.documentElement.classList.remove('eb-kilit'); if (acilan.length) location.reload(); }
  dlg.addEventListener('cancel', function (ev) { ev.preventDefault(); kapat(); });

  function telNorm(t) { var d = String(t || '').replace(/\D/g, ''); if (d.length === 12 && d.indexOf('90') === 0) d = d.slice(2); if (d.length === 11 && d[0] === '0') d = d.slice(1); return d.length === 10 ? d : ''; }
  function denetle(t) {
    var s = {}, harf = (String(t.ad).match(/\p{L}/gu) || []).length;
    if (String(t.ad).trim().length < 5 || harf < 4) s.ad = 'Alıcı adı en az 5 karakter.';
    if (!telNorm(t.tel)) s.tel = 'Telefon 10 haneli olmalı.';
    var a = String(t.adres).trim(); if (a.length < 5) s.adres = 'Adres en az 5 karakter.'; else if (a.length > 200) s.adres = 'Adres en çok 200 karakter.';
    if (veri.iller.indexOf(t.il) < 0) s.il = 'İl seçin.';
    if (String(t.ilce).trim().length < 2) s.ilce = 'İlçe yazın.';
    var d = parseFloat(String(t.desi).replace(',', '.')); if (!(d > 0 && d <= 500)) s.desi = 'Desi 0–500.';
    var p = parseInt(t.parca, 10); if (!(p >= 1 && p <= 20)) s.parca = 'Parça 1–20.';
    if (!veri.odeme[t.odeme]) s.odeme = ODEME[t.odeme] + ' için Yurtiçi kullanıcısı girilmedi (Ayarlar › Kargo).';
    return s;
  }
  function kartOku(kart) {
    var t = {}; kart.querySelectorAll('[data-a]').forEach(function (i) { t[i.getAttribute('data-a')] = i.value; });
    var od = kart.querySelector('input[name^="kd-od-"]:checked'); t.odeme = od ? od.value : 'gonderici';
    return t;
  }
  function kartDenetle(kart) {
    var s = denetle(kartOku(kart));
    kart.querySelectorAll('[data-s]').forEach(function (m) { var k = m.getAttribute('data-s'); m.textContent = s[k] || ''; m.hidden = !s[k]; });
    kart.querySelectorAll('[data-a]').forEach(function (i) { i.setAttribute('aria-invalid', s[i.getAttribute('data-a')] ? 'true' : 'false'); });
    kart.classList.toggle('kd-sorunlu', Object.keys(s).length > 0);
    return Object.keys(s).length === 0;
  }
  function say() {
    var kartlar = dlg.querySelectorAll('.kd-kart[data-id]:not(.kd-atla):not(.kd-bitti)'), n = 0;
    kartlar.forEach(function (k) { if (k.querySelector('[data-dahil]').checked && kartDenetle(k)) n++; });
    var b = dlg.querySelector('[data-kd="gonder"]'); if (b) { b.disabled = n === 0 || calisiyor || !veri.hazir; b.textContent = 'Gönderiyi aç ve etiketi bas (' + n + ')'; }
    return n;
  }

  function kartHtml(t) {
    var id = t.id, il = veri.iller.map(function (x) { return '<option' + (x === t.il ? ' selected' : '') + '>' + e(x) + '</option>'; }).join('');
    if (t.mevcut) return '<article class="kd-kart kd-atla"><div class="kd-kb"><b>#' + e(t.siparis_no) + '</b><span>' + e(t.urun) + '</span></div>'
      + '<p class="kd-uyari">Bu siparişin açık gönderisi var (' + e(t.mevcut) + '). Atlanır; etiketi Kargoya verilenler\'den basılır.</p></article>';
    var od = Object.keys(ODEME).map(function (k) {
      return '<label class="kd-od' + (veri.odeme[k] ? '' : ' kd-od-kapali') + '"><input type="radio" name="kd-od-' + id + '" value="' + k + '"' + (t.odeme === k ? ' checked' : '') + (veri.odeme[k] ? '' : ' disabled') + '> ' + ODEME[k] + '</label>';
    }).join('');
    var alan = function (ad, etiket, deger, ek) { return '<label class="kd-alan kd-' + ad + '"><span>' + etiket + '</span><input data-a="' + ad + '" value="' + e(deger) + '"' + (ek || '') + '><small data-s="' + ad + '" hidden></small></label>'; };
    return '<article class="kd-kart" data-id="' + id + '">'
      + '<div class="kd-kb"><label class="kd-dahil"><input type="checkbox" data-dahil checked aria-label="Bu siparişi gönder"> <b>#' + e(t.siparis_no) + '</b></label><span>' + e(t.urun) + '</span>'
      + '<div class="kd-odeme" role="radiogroup" aria-label="Kargo ücretini kim öder">' + od + '</div></div>'
      + '<small class="kd-uyari" data-s="odeme" hidden></small>'
      + '<div class="kd-izgara">'
      + alan('ad', 'Alıcı adı soyadı', t.ad, ' autocomplete="off" maxlength="120"')
      + alan('tel', 'Telefon', t.tel, ' inputmode="tel" autocomplete="off" maxlength="20"')
      + '<label class="kd-alan kd-adres"><span>Adres (il/ilçe hariç)</span><textarea data-a="adres" rows="2" maxlength="250">' + e(t.adres) + '</textarea><small data-s="adres" hidden></small></label>'
      + alan('ilce', 'İlçe', t.ilce, ' maxlength="60" autocomplete="off"')
      + '<label class="kd-alan kd-il"><span>İl</span><select data-a="il"><option value="">Seçin…</option>' + il + '</select><small data-s="il" hidden></small></label>'
      + alan('desi', 'Desi', String(t.desi).replace('.', ','), ' inputmode="decimal" maxlength="6"')
      + alan('parca', 'Parça', t.parca, ' type="number" min="1" max="20"')
      + alan('aciklama', 'Açıklama (çift isimleri)', t.aciklama, ' maxlength="200"')
      + '</div><p class="kd-sonuc" hidden></p></article>';
  }

  function ciz() {
    var ortam = '<p class="kd-ortam kd-ortam--' + e(veri.ortam) + '">' + e(ORTAM[veri.ortam] || '') + '</p>';
    var eksik = veri.hazir ? '' : '<p class="kd-uyari kd-eksik">Önce Ayarlar › Kargo: ' + e(veri.eksik.join(', ')) + '. <a href="' + e(AYAR) + '">Ayarları aç</a></p>';
    var tablo = veri.tablo ? '' : '<p class="kd-uyari kd-eksik">Kargo tablosu henüz kurulmadı (migration 022).</p>';
    dlg.innerHTML = '<div class="kd-ust"><div><h2 id="kd-baslik">Yurtiçi kargo etiketi</h2><p class="kd-ozet">' + veri.taslaklar.length + ' sipariş · bilgileri kontrol edin, gerekirse düzeltin</p></div>'
      + '<button type="button" class="dg dg--sade dg--kucuk" data-kd="kapat" aria-label="Kapat">✕</button></div>'
      + '<div class="kd-govde">' + ortam + eksik + tablo + veri.taslaklar.map(kartHtml).join('') + '</div>'
      + '<div class="kd-alt"><p class="kd-durum" role="status" aria-live="polite"></p><div class="kd-dugme">'
      + '<button type="button" class="dg" data-kd="kapat">Vazgeç</button><button type="button" class="dg dg--ana" data-kd="gonder">Gönderiyi aç ve etiketi bas</button></div></div>';
    say();
  }
  dlg.addEventListener('input', function (ev) { if (ev.target.closest('.kd-kart')) say(); });
  dlg.addEventListener('change', function (ev) { if (ev.target.closest('.kd-kart')) say(); });
  dlg.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-kd]'); if (!b) return;
    var k = b.getAttribute('data-kd');
    if (k === 'kapat') kapat();
    if (k === 'gonder') gonder();
    if (k === 'etiket') etiketAc(acilan);
  });

  function etiketAc(ids, pencere) {
    var url = ETIKET + '?yazdir=1&ids=' + ids.join(',');
    if (pencere && !pencere.closed) pencere.location.href = url; else window.open(url, '_blank');
  }
  function gonder() {
    if (calisiyor || say() === 0) return;
    var kartlar = Array.prototype.filter.call(dlg.querySelectorAll('.kd-kart[data-id]:not(.kd-bitti)'), function (k) { return k.querySelector('[data-dahil]').checked && kartDenetle(k); });
    var canli = veri.ortam === 'canli';
    if (canli && !confirm(kartlar.length + ' sipariş için Yurtiçi\'nde GERÇEK gönderi açılacak. Devam edilsin mi?')) return;
    calisiyor = true; say();
    var durum = dlg.querySelector('.kd-durum'), hatalar = 0, yeni = [];
    var pencere = window.open('about:blank', '_blank'); // acilir pencere engeline takilmasin diye tiklamada acilir
    if (pencere) pencere.document.write('<p style="font:16px Arial;padding:30px">Yurtiçi gönderileri açılıyor, etiketler birazdan burada…</p>');
    kartlar.reduce(function (p, kart, i) {
      return p.then(function () {
        durum.textContent = (i + 1) + '/' + kartlar.length + ' gönderi açılıyor…';
        var son = kart.querySelector('.kd-sonuc');
        kart.querySelectorAll('input, select, textarea').forEach(function (x) { x.disabled = true; });
        return iste('ac', { id: +kart.getAttribute('data-id'), t: kartOku(kart) }).then(function (j) {
          if (!j.ok) throw Object.assign(new Error(j.hata || 'Açılamadı'), { j: j });
          yeni.push(j.gonderi_id); acilan.push(j.gonderi_id); kart.classList.add('kd-bitti');
          son.className = 'kd-sonuc kd-tamam'; son.textContent = '✓ Gönderi açıldı · ' + j.anahtar; son.hidden = false;
        }).catch(function (x) {
          hatalar++; son.className = 'kd-sonuc kd-uyari'; son.textContent = '⚠ ' + x.message; son.hidden = false;
          if (!(x.j && x.j.belirsiz)) kart.querySelectorAll('input, select, textarea').forEach(function (y) { y.disabled = false; });
        });
      });
    }, Promise.resolve()).then(function () {
      calisiyor = false;
      if (yeni.length) etiketAc(yeni, pencere); else if (pencere) pencere.close();
      durum.innerHTML = e(yeni.length + ' gönderi açıldı' + (yeni.length ? ', siparişler listeden düştü (Kargo › Kargoya verilenler).' : '.') + (hatalar ? ' ' + hatalar + ' sipariş açılamadı: düzeltip yeniden deneyin.' : ''))
        + (acilan.length ? ' <button type="button" class="dg dg--kucuk" data-kd="etiket">Etiketleri yeniden aç</button>' : '');
      say();
      var gb = dlg.querySelector('[data-kd="gonder"]'); if (gb && !dlg.querySelector('.kd-kart[data-id]:not(.kd-atla):not(.kd-bitti)')) gb.hidden = true;
      var vz = dlg.querySelector('.kd-dugme [data-kd="kapat"]'); if (vz && acilan.length) vz.textContent = 'Kapat ve listeyi yenile';
    });
  }

  function ac(ids) {
    acilan = []; veri = null;
    dlg.innerHTML = '<div class="kd-govde"><p class="kd-ozet">Yükleniyor…</p></div>';
    if (!dlg.open) dlg.showModal(); document.documentElement.classList.add('eb-kilit');
    iste('taslak&ids=' + ids.join(',')).then(function (j) { veri = j; ciz(); })
      .catch(function (x) { dlg.innerHTML = '<div class="kd-govde"><p class="kd-uyari">' + e(x.message) + '</p><button type="button" class="dg" data-kd="kapat">Kapat</button></div>'; });
  }
  cubuk.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-kargo]'); if (!b) return;
    var ids = secili(); if (ids.length) ac(ids);
  });
  window.kyKargoGonder = { ac: ac };
})();
