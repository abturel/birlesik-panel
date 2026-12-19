/* Ayarlar › Kargo (Yurtiçi): kutu #kargo-ayar (data-api = kargo-api.php, data-csrf). Kullanıcı adı/şifre kaydedildikten sonra gösterilmez (yalnız maske). */
(function () {
  'use strict';
  var k = document.getElementById('kargo-ayar'); if (!k) return;
  var API = k.getAttribute('data-api'), CSRF = k.getAttribute('data-csrf'), g = k.querySelector('.kg-govde');
  var OD = { gonderici: ['gk', 'Gönderici ödemeli (standart)'], alici: ['ak', 'Alıcı ödemeli (isteğe bağlı)'] };
  function e(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function iste(yol, govde) {
    return fetch(API + '?api=' + yol, govde ? { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF }, body: JSON.stringify(govde) } : { credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok || !j.ok) throw new Error(j.hata || 'İşlem yapılamadı.'); return j; }); });
  }
  function ciz(d, msj, hata) {
    var gn = d.gonderici || {}, h = '<form class="kg-ayar" autocomplete="off">';
    if (d.gelistirme) h += '<p class="kg-bant">Bu geliştirme kopyası: Yurtiçi\'ne hiç bağlanılmaz, sahte sunucu yanıt verir. Gerçek bilgiler canlı panelde (kypanel) girilir.</p>';
    h += '<div class="kg-durum"><span class="cip">' + (d.ortam === 'canli' ? 'Canlı: gerçek gönderi' : d.ortam === 'test' ? 'Test ortamı (YKTEST)' : 'Sahte sunucu') + '</span>'
      + (d.hazir ? '<span class="cip">Etiket çıkarmaya hazır</span>' : '<span class="cip kg-kotu">Eksik: ' + e(d.eksik.join(', ')) + '</span>')
      + (d.kaydeden ? '<small>Son kayıt: ' + e(d.kaydeden) + '</small>' : '') + '</div>';
    h += '<fieldset><legend>Bağlantı</legend><div class="kg-ortam" role="radiogroup" aria-label="Ortam">'
      + '<label><input type="radio" name="ortam" value="test"' + (d.ortam_ayar !== 'canli' ? ' checked' : '') + '> Test (Yurtiçi test sunucusu; gerçek gönderi açılmaz)</label>'
      + '<label><input type="radio" name="ortam" value="canli"' + (d.ortam_ayar === 'canli' ? ' checked' : '') + '> Canlı (gerçek gönderi)</label></div>'
      + '<label>Cari kod (müşteri kodu)<input name="cari_kod" value="' + e(d.cari_kod) + '" maxlength="30" spellcheck="false"></label>'
      + '<p class="kg-not">Test ortamında alıcının adı, telefonu ve adresi Yurtiçi\'ne gitmez (yerine deneme bilgisi), etiket "TEST" yazılı basılır. Her şey yolundaysa Canlı\'ya geçin.</p></fieldset>';
    Object.keys(OD).forEach(function (od) {
      var u = (d.kullanici || {})[od] || {}, p = OD[od][0], t = u.test;
      h += '<fieldset><legend>' + OD[od][1] + '</legend>'
        + '<label>Web servis kullanıcı adı<input name="' + p + '_kul" autocomplete="off" spellcheck="false" placeholder="' + (u.tanimli ? 'Kayıtlı: ' + e(u.maske) + ' (değiştirmek için yazın)' : '') + '"></label>'
        + '<label>Şifre<input name="' + p + '_sifre" type="password" autocomplete="new-password" placeholder="' + (u.tanimli ? '•••••• (kayıtlı)' : '') + '"></label>'
        + (t ? '<p class="kg-test ' + (t.ok ? '' : 'kg-kotu') + '">' + (t.ok ? '✓ ' : '⚠ ') + e(t.not) + ' <small>' + e(t.zaman) + '</small></p>' : '')
        + (u.tanimli ? '<div class="kg-satir"><button type="button" class="dg dg--kucuk" data-kg="test" data-od="' + od + '">Bağlantıyı dene</button>'
          + '<button type="button" class="dg dg--kucuk dg--sade" data-kg="sil" data-od="' + od + '">Kaldır</button></div>' : '')
        + (od === 'alici' ? '<p class="kg-not">Yurtiçi genelde ödeme tipine göre ayrı web servis kullanıcısı verir. Girilmezse siparişte "Alıcı öder" seçilemez (testte seçilebilir).</p>'
          : '<p class="kg-not">Selfservis giriş bilgilerinizi deneyebilirsiniz: "Bağlantıyı dene" kabul etmezse Yurtiçi\'nden "web servis kullanıcı adı ve şifresi" isteyin. Deneme gönderi açmaz.</p>')
        + '</fieldset>';
    });
    var il = (d.iller || []).map(function (x) { return '<option' + (x === gn.il ? ' selected' : '') + '>' + e(x) + '</option>'; }).join('');
    h += '<fieldset><legend>Gönderici (etikette görünür)</legend>'
      + '<label>Ünvan<input name="g_unvan" value="' + e(gn.unvan) + '" maxlength="80"></label>'
      + '<label>Telefon<input name="g_tel" value="' + e(gn.tel) + '" maxlength="20" inputmode="tel"></label>'
      + '<label class="kg-genis">Adres<input name="g_adres" value="' + e(gn.adres) + '" maxlength="200"></label>'
      + '<label>İlçe<input name="g_ilce" value="' + e(gn.ilce) + '" maxlength="40"></label>'
      + '<label>İl<select name="g_il"><option value="">Seçin…</option>' + il + '</select></label></fieldset>';
    h += '<fieldset><legend>Varsayılan</legend><label>Desi<input name="desi" value="' + e(String(d.desi).replace('.', ',')) + '" inputmode="decimal" maxlength="6"></label>'
      + '<p class="kg-not">Ürünün ikas\'taki desisi varsa o gelir; yoksa bu değer. Her siparişte etiket çıkarmadan önce değiştirilebilir.</p></fieldset>';
    h += '<div class="kg-satir"><button type="submit" class="dg dg--ana">Kaydet</button></div>';
    if (msj) h += '<p class="kg-msj ' + (hata ? 'kg-kotu' : '') + '" role="status">' + e(msj) + '</p>';
    h += '</form>';
    g.innerHTML = h; bagla();
  }
  function yukle(msj, hata) { iste('durum').then(function (d) { ciz(d, msj, hata); }).catch(function (x) { g.innerHTML = '<p class="kg-kotu">' + e(x.message) + '</p>'; }); }
  function bagla() {
    var f = g.querySelector('form');
    f.onsubmit = function (ev) {
      ev.preventDefault();
      var v = function (n) { return f.elements[n] ? f.elements[n].value : ''; };
      var ortam = (f.querySelector('input[name="ortam"]:checked') || {}).value || 'test';
      if (ortam === 'canli' && !confirm('Canlı ortamda "Kargo etiketi" Yurtiçi\'nde GERÇEK gönderi açar. Kaydedilsin mi?')) return;
      var b = f.querySelector('button[type="submit"]'); b.disabled = true; b.textContent = 'Kaydediliyor…';
      var govde = { ortam: ortam, cari_kod: v('cari_kod'), desi: v('desi'), gk_kul: v('gk_kul'), gk_sifre: v('gk_sifre'), ak_kul: v('ak_kul'), ak_sifre: v('ak_sifre'),
        gonderici: { unvan: v('g_unvan'), tel: v('g_tel'), adres: v('g_adres'), ilce: v('g_ilce'), il: v('g_il') } };
      ['gk_sifre', 'ak_sifre'].forEach(function (n) { f.elements[n].value = ''; });
      iste('ayar', govde).then(function (d) { ciz(d, 'Kaydedildi.'); }).catch(function (x) { b.disabled = false; b.textContent = 'Kaydet'; yukle(x.message, true); });
    };
    g.querySelectorAll('[data-kg]').forEach(function (b) {
      b.onclick = function () {
        var od = b.getAttribute('data-od');
        if (b.getAttribute('data-kg') === 'sil') {
          if (!confirm(OD[od][1] + ' kullanıcı adı ve şifresi silinsin mi?' + (od === 'gonderici' ? ' Ortam Test\'e döner.' : ''))) return;
          iste('kullanici_sil', { odeme: od }).then(function (d) { ciz(d, 'Silindi.'); }).catch(function (x) { yukle(x.message, true); });
          return;
        }
        b.disabled = true; b.textContent = 'Deneniyor…';
        iste('test', { odeme: od }).then(function (d) { ciz(d, d.sonuc && d.sonuc.ok ? 'Bağlantı başarılı.' : 'Bağlantı başarısız: ' + (d.sonuc ? d.sonuc.not : ''), !(d.sonuc && d.sonuc.ok)); })
          .catch(function (x) { yukle(x.message, true); });
      };
    });
  }
  yukle();
})();
