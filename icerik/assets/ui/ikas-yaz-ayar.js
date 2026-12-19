/* Ayarlar: ikas urun yazma anahtari (kutu: #ikas-yaz, data-api, data-csrf). Anahtar kaydedildikten sonra gosterilmez. */
(function () {
  var k = document.getElementById('ikas-yaz'); if (!k) return;
  var API = k.getAttribute('data-api'), CSRF = k.getAttribute('data-csrf'), g = k.querySelector('.iy-govde');
  function e(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function iste(yol, govde) {
    return fetch(API + '?api=' + yol, govde ? { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF }, body: JSON.stringify(govde) } : { credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok || !j.ok) throw new Error(j.hata || 'İşlem yapılamadı.'); return j; }); });
  }
  function ciz(d, msj, hata) {
    var h = '';
    if (d.gelistirme) h += '<p class="iy-bant">Bu geliştirme kopyası: ikas\'a yazma her zaman kapalı. Anahtar canlı panelde (kypanel) girilir.</p>';
    h += '<div class="iy-durum"><span class="cip">' + (d.tanimli ? 'Anahtar kayıtlı · Client ID ' + e(d.id_maske) : 'Anahtar girilmedi') + '</span>'
      + '<span class="cip ' + (d.yazabilir ? 'iy-acik' : '') + '">' + (d.yazabilir ? 'Gönderme AÇIK' : 'Gönderme kapalı') + '</span>'
      + (d.kaydeden ? '<small>Son kayıt: ' + e(d.kaydeden) + '</small>' : '') + '</div>';
    var t = d.test;
    if (t) h += '<div class="iy-test"><b>' + (t.ok ? '✓ Bağlantı testi başarılı' : '⚠ Bağlantı testi başarısız') + '</b> <small>' + e(t.zaman) + '</small><ul>'
      + t.adimlar.map(function (a) { return '<li class="' + (a.ok ? '' : 'iy-kotu') + '">' + (a.ok ? '✓ ' : '✗ ') + e(a.ad) + ': ' + e(a.not) + '</li>'; }).join('') + '</ul><p>' + e(t.not) + '</p></div>';
    h += '<form class="iy-form" autocomplete="off"><b>' + (d.tanimli ? 'Anahtarı değiştir' : 'Anahtarı gir') + '</b>'
      + '<label>Client ID<input name="client_id" autocomplete="off" spellcheck="false" required></label>'
      + '<label>Client Secret<input name="client_secret" type="password" autocomplete="new-password" spellcheck="false" required></label>'
      + '<button class="dg dg--ana" type="submit">Kaydet ve test et</button></form>';
    if (d.tanimli) h += '<div class="iy-satir"><button type="button" class="dg" data-iy="test">Bağlantıyı yeniden test et</button>'
      + '<label class="iy-anahtar"><input type="checkbox" data-iy="ac" ' + (d.acik ? 'checked' : '') + (d.gelistirme ? ' disabled' : '') + '> ikas\'a gönderme açık</label>'
      + '<label class="iy-stok">Yeni ürün stoğu<input type="number" min="0" max="100000" value="' + e(d.stok) + '" data-iy="stok"></label>'
      + '<button type="button" class="dg dg--sade" data-iy="sil">Anahtarı kaldır</button></div>';
    if (d.tanimli || d.gelistirme) h += '<div class="iy-yayin"><b>Yayınlama</b><p>Yeni ürün ekranında <i>Hemen yayınla</i> işaretlenirse ürün bu kanallarda görünür açılır; işaretlenmezse gizli açılır.</p>'
      + ((d.kanallar || []).length ? '<div class="iy-satir">' + d.kanallar.map(function (k) { return '<label class="iy-anahtar"><input type="checkbox" data-iy-kanal value="' + e(k.id) + '" ' + (k.secili ? 'checked' : '') + '> ' + e(k.ad) + ' <small>' + e(k.tur === 'STOREFRONT' ? 'site' : k.tur) + '</small></label>'; }).join('') + '</div>' : '<p class="iy-kotu">Satış kanalları ikas\'tan okunamadı.</p>')
      + '<label class="iy-anahtar"><input type="checkbox" data-iy-yv ' + (d.yayin_varsayilan ? 'checked' : '') + '> Gönderirken <i>Hemen yayınla</i> işaretli gelsin</label></div>';
    if (msj) h += '<p class="iy-msj ' + (hata ? 'iy-kotu' : '') + '" role="status">' + e(msj) + '</p>';
    g.innerHTML = h; bagla(d);
  }
  function calis(p, basari) { return p.then(function (d) { ciz(d, basari); }).catch(function (er) { yukle(er.message); }); }
  function yukle(hata) { iste('durum').then(function (d) { ciz(d, hata, !!hata); }).catch(function (er) { g.innerHTML = '<p class="iy-kotu">' + e(er.message) + '</p>'; }); }
  function bagla(d) {
    var f = g.querySelector('.iy-form');
    f.onsubmit = function (ev) {
      ev.preventDefault(); var b = f.querySelector('button'); b.disabled = true; b.textContent = 'Kaydediliyor ve test ediliyor…';
      var v = { client_id: f.client_id.value.trim(), client_secret: f.client_secret.value.trim() };
      f.client_secret.value = '';
      calis(iste('anahtar', v), 'Anahtar şifreli kaydedildi. Gönderme güvenlik için kapalı; test başarılıysa kutuyu işaretleyerek açın.');
    };
    var x;
    if ((x = g.querySelector('[data-iy=test]'))) x.onclick = function () { x.disabled = true; x.textContent = 'Test ediliyor…'; calis(iste('test', {}), 'Test tamamlandı.'); };
    if ((x = g.querySelector('[data-iy=ac]'))) x.onchange = function () {
      var ac = this.checked;
      if (ac && !confirm('ikas\'a gönderme açılsın mı?\n\nYeni ürün ekranındaki "ikas\'a gönder" düğmesi çalışır hale gelir; ürünler ikas\'ta GİZLİ açılır.')) { this.checked = false; return; }
      calis(iste('ac', { acik: ac }), ac ? 'Gönderme açıldı.' : 'Gönderme kapatıldı.');
    };
    if ((x = g.querySelector('[data-iy=stok]'))) x.onchange = function () { calis(iste('stok', { adet: +this.value }), 'Stok varsayılanı kaydedildi.'); };
    var yayin = function () {
      var k = [].slice.call(g.querySelectorAll('[data-iy-kanal]:checked')).map(function (c) { return c.value; }), yv = g.querySelector('[data-iy-yv]');
      iste('yayin', { kanallar: k, varsayilan: !!(yv && yv.checked) }).then(function () { yukle(); }).catch(function (er) { yukle(er.message); });
    };
    [].forEach.call(g.querySelectorAll('[data-iy-kanal], [data-iy-yv]'), function (c) { c.onchange = yayin; });
    if ((x = g.querySelector('[data-iy=sil]'))) x.onclick = function () { if (confirm('ikas yazma anahtarı panelden kaldırılsın mı? (ikas\'taki uygulama silinmez.)')) calis(iste('sil', {}), 'Anahtar kaldırıldı.'); };
  }
  yukle();
})();
