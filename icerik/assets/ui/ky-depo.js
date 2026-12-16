/* KYDepo: localStorage ile ayni (eszamanli) arayuz; kayitli anahtarlar sunucuda tutulur (app/depo.php).
   - Degerler sayfaya gomulu gelir (window.__KYDEPO); yazmalar biriktirilip sunucuya gider.
   - Tarayicida eski kopya varsa ilk acilista sunucuya tasinir (sunucuda farkli deger varsa "#yerel-yedek" olarak saklanir).
     Tasima basarili olunca isaretlenir; yerel kopya yalniz sunucu izin verdiginde (sil) silinir.
   - Listede olmayan anahtarlar tarayicida kalir (cihaza ozel). */
(function () {
  'use strict';
  var B = window.__KYDEPO || null, LS = null, bellek = {};
  try { LS = window.localStorage; LS.getItem('x'); } catch (e) { LS = null; }
  function yGet(k) { try { return LS ? LS.getItem(k) : (k in bellek ? bellek[k] : null); } catch (e) { return null; } }
  function ySet(k, v) { try { if (LS) LS.setItem(k, String(v)); else bellek[k] = String(v); } catch (e) {} }
  function yDel(k) { try { if (LS) LS.removeItem(k); else delete bellek[k]; } catch (e) {} }
  var yerel = { getItem: yGet, setItem: ySet, removeItem: yDel, sunucu: false };
  if (!B || B.hata) { window.KYDepo = yerel; if (B && B.hata) uyar('Kayıtlar sunucudan okunamadı; bu sayfada değişiklikler yalnız bu tarayıcıda kalır. Sayfayı yenile.'); return; }

  var K = B.k || {}, S = {}, kirli = {}, sonra = {}, zaman = null, yaziliyor = false, tekrar = null, uyari = '';
  Object.keys(B.v || {}).forEach(function (k) { S[k] = B.v[k]; });
  var GOC = 'kydepo_goc:';

  function el(id) { var e = document.getElementById(id); if (!e && document.body) { e = document.createElement('div'); e.id = id; document.body.appendChild(e); } return e; }
  function uyar(m) {
    uyari = m;
    var yap = function () {
      var e = el('kydepo-uyari'); if (!e) return;
      e.style.cssText = 'position:fixed;left:12px;right:12px;bottom:12px;z-index:2147483000;background:#1f2937;color:#fff;font:500 14px/1.4 system-ui,sans-serif;padding:10px 14px;border-radius:10px;' + (m ? '' : 'display:none');
      e.textContent = m;
    };
    if (document.body) yap(); else document.addEventListener('DOMContentLoaded', yap);
  }
  function gonder(k, v, keep) {
    return fetch(B.api, { method: 'POST', credentials: 'same-origin', keepalive: !!keep,
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': B.csrf, 'Accept': 'application/json' },
      body: JSON.stringify({ k: k, v: v }) })
      .then(function (r) { return r.json().catch(function () { return null; }).then(function (j) { if (!r.ok || !j || !j.ok) throw new Error((j && j.error) || ('HTTP ' + r.status)); return j; }); });
  }
  function bosalt() {
    if (yaziliyor) return;
    var ks = Object.keys(kirli); if (!ks.length) return;
    yaziliyor = true; var hata = null;
    var is = ks.map(function (k) {
      var deger = kirli[k].v; delete kirli[k];
      return gonder(k, deger).then(function () { if (sonra[k]) { sonra[k](); delete sonra[k]; } })
        .catch(function (e) { if (!(k in kirli)) kirli[k] = { v: deger }; hata = e; });
    });
    Promise.all(is).then(function () {
      yaziliyor = false;
      if (hata) { uyar('Sunucuya kaydedilemedi (' + hata.message + '). Değişiklikler bu sayfada duruyor; sayfayı kapatma, tekrar deniyorum…'); clearTimeout(tekrar); tekrar = setTimeout(bosalt, 8000); }
      else { if (uyari) uyar(''); if (Object.keys(kirli).length) planla(); }
    });
  }
  function planla() { clearTimeout(zaman); zaman = setTimeout(bosalt, 900); }
  function yaz(k, v) { kirli[k] = { v: v }; planla(); }

  var api = {
    sunucu: true,
    getItem: function (k) { k = String(k); if (!(k in K)) return yGet(k); return Object.prototype.hasOwnProperty.call(S, k) ? S[k] : null; },
    setItem: function (k, v) { k = String(k); v = String(v); if (!(k in K)) return ySet(k, v); if (S[k] === v) return; S[k] = v; yaz(k, v); },
    removeItem: function (k) { k = String(k); if (!(k in K)) return yDel(k); if (!(k in S)) return; delete S[k]; yaz(k, null); },
    simdiKaydet: bosalt
  };
  window.KYDepo = api;

  // Tek seferlik tasima: tarayicidaki eski kayitlar -> sunucu
  Object.keys(K).forEach(function (k) {
    var l = yGet(k); if (l === null) return;
    if (yGet(GOC + k) === '1') { if (B.sil) { yDel(k); yDel(GOC + k); } return; }
    var bitti = function () { ySet(GOC + k, '1'); if (B.sil) { yDel(k); yDel(GOC + k); } };
    if (!Object.prototype.hasOwnProperty.call(S, k)) { S[k] = l; sonra[k] = bitti; yaz(k, l); }
    else if (S[k] === l) bitti();
    else { var y = k + '#yerel-yedek'; sonra[y] = bitti; kirli[y] = { v: l }; planla(); }
  });

  // Sayfadan cikarken: kucuk kayitlar keepalive ile gider; buyuk kayit kaldiysa tarayici sorar
  function cikis() {
    clearTimeout(zaman);
    Object.keys(kirli).forEach(function (k) { var v = kirli[k].v; if (v === null || v.length < 60000) { delete kirli[k]; gonder(k, v, true).catch(function () {}); } });
    return Object.keys(kirli).length > 0;
  }
  window.addEventListener('beforeunload', function (e) { if (cikis()) { bosalt(); e.preventDefault(); e.returnValue = ''; } });
  window.addEventListener('pagehide', cikis);
})();
