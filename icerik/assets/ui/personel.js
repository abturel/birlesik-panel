/* Personel ekrani: parca islemleri (ustlen / tamam / geri al). Sunucu tek kaynak: her islemden sonra sayfa parcalari yeniden cekilir. */
(function () {
  'use strict';
  var sayfa = document.getElementById('sayfa');
  if (!sayfa) return;
  var csrf = sayfa.getAttribute('data-csrf'), url = sayfa.getAttribute('data-url');
  var toast = document.getElementById('toast'), toastYazi = document.getElementById('toast-yazi'), toastGeri = document.getElementById('toast-geri');
  var sekme = 'is', son = null, zaman = null, mesgul = false;

  function goster(k) {
    sekme = k;
    Array.prototype.forEach.call(document.querySelectorAll('.pano'), function (p) { p.hidden = p.getAttribute('data-pano') !== k; });
    Array.prototype.forEach.call(document.querySelectorAll('#sekme button'), function (b) {
      var on = b.getAttribute('data-sekme') === k; b.classList.toggle('on', on); b.setAttribute('aria-selected', on ? 'true' : 'false');
    });
    Array.prototype.forEach.call(document.querySelectorAll('.alt-cubuk button'), function (b) { b.classList.toggle('aktif', b.getAttribute('data-sekme') === k); });
  }

  function bildir(yazi, hata, geri) {
    toastYazi.textContent = yazi; toast.classList.toggle('toast--hata', !!hata); toast.hidden = false;
    son = geri || null; toastGeri.hidden = !geri;
    clearTimeout(zaman); zaman = setTimeout(function () { toast.hidden = true; son = null; }, geri ? 8000 : 5000);
  }

  function yenile() {
    return fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'text/html' }, cache: 'no-store' })
      .then(function (r) { if (r.redirected || !r.ok) { location.reload(); throw new Error('oturum'); } return r.text(); })
      .then(function (h) {
        var d = new DOMParser().parseFromString(h, 'text/html');
        ['ust', 'sekme', 'icerik'].forEach(function (id) { var y = d.getElementById(id), e = document.getElementById(id); if (y && e) e.innerHTML = y.innerHTML; });
        goster(sekme);
      }).catch(function () {});
  }

  function gonder(eylem, sid, pid) {
    if (mesgul) return Promise.resolve();
    mesgul = true;
    var f = new URLSearchParams(); f.append('eylem', eylem); f.append('sid', sid); f.append('pid', pid);
    return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf, 'Accept': 'application/json' }, body: f })
      .then(function (r) { return r.json().catch(function () { return { ok: false, hata: 'Yanıt okunamadı.' }; }); })
      .then(function (j) {
        if (j.ok) {
          var geri = eylem === 'geri_al' ? null : function () { gonder('geri_al', sid, pid); };
          bildir(j.mesaj || 'Kaydedildi.', false, geri);
        } else bildir(j.hata || 'Kaydedilemedi.', true);
        return yenile();
      })
      .catch(function () { bildir('Bağlantı hatası, tekrar deneyin.', true); })
      .then(function () { mesgul = false; });
  }

  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-eylem]');
    if (b) { b.disabled = true; gonder(b.getAttribute('data-eylem'), b.getAttribute('data-sid'), b.getAttribute('data-pid')); return; }
    var s = e.target.closest('[data-sekme]');
    if (s) goster(s.getAttribute('data-sekme'));
  });
  toastGeri.addEventListener('click', function () { var g = son; toast.hidden = true; son = null; if (g) g(); });

  /* Baska kisilerin islemleri de gorunsun: 30 sn'de bir sessizce yenile (islem sirasinda degil) */
  setInterval(function () { if (!mesgul && !document.hidden) yenile(); }, 30000);
  goster('is');
})();
