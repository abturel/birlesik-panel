/* Siparisler: toplu secim -> "Folyolari kes" (folyo kesim modulu, secili siparislerin isleri secili) ve "Etiket PDF"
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

  cubuk.addEventListener('click', function (e) {
    var b = e.target.closest('[data-secim]'); if (!b) return;
    var k = b.dataset.secim, ids = secili();
    if (k === 'temizle') { document.querySelectorAll('input[data-sec]:checked').forEach(function (i) { i.checked = false; }); tazele(); return; }
    if (!ids.length) return;
    if (k === 'folyo') { location.href = cubuk.dataset.folyoUrl + '&sip=' + ids.join(','); return; }
    if (k === 'etiket') etiket('tabaka', b);
    if (k === 'etiket-tek') etiket('tek', b);
    if (k === 'etiket-png') etiket('tabaka', b, 'png');
    if (k === 'etiket-png-tek') etiket('tek', b, 'png');
  });
  tazele();
})();
