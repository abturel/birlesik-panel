/* Tarayicidan OpenAI'ye istek atan eski moduller (blog, meta, trendyol, ikas) icin MERKEZI model (Ayarlar → Yapay zekâ modeli).
   Model adi kodda sabit yazilmaz: ai-model.php?api=model (sunucu kaldirilmis modelde yedege gecer). Hata mesajlari Turkce; ham JSON gosterilmez. */
(function () {
  'use strict';
  var URL_ = new URL('../../ai-model.php', document.currentScript ? document.currentScript.src : location.href).href, p = null;
  window.kyAiModel = function (yenile) {
    if (!p || yenile) p = fetch(URL_ + '?api=model' + (yenile ? '&yenile=1' : ''), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : {}; }).then(function (j) { if (!j.model) throw new Error('Yapay zekâ modeli alınamadı; sayfayı yenileyin.'); return j.model; })
      .catch(function (e) { p = null; throw e; });
    return p;
  };
  /** fetch yanitindan Turkce hata metni; model kaldirilmissa sunucudan yedek modeli ister. */
  window.kyAiHata = function (res) {
    return res.text().catch(function () { return ''; }).then(function (t) {
      var m = ''; try { var e = JSON.parse(t); m = (e.error && e.error.message) || ''; } catch (x) {}
      var s = res.status, l = m.toLowerCase();
      if (s === 401) return 'OpenAI anahtarı geçersiz (AI Ayarları).';
      if (s === 429) return /quota|credit|billing/.test(l) ? 'OpenAI hesabında kredi kalmamış. platform.openai.com → Settings → Billing bölümünden bakiye ekleyin.' : 'OpenAI istek sınırı doldu; biraz sonra tekrar deneyin.';
      if (l.indexOf('deprecated') >= 0 || l.indexOf('does not exist') >= 0 || l.indexOf('model_not_found') >= 0 || (s === 404 && l.indexOf('model') >= 0))
        return window.kyAiModel(true).then(function (y) { return 'Seçili yapay zekâ modeli artık kullanılamıyor; yedek modele (' + y + ') geçildi. Tekrar deneyin.'; },
          function () { return 'Seçili yapay zekâ modeli artık kullanılamıyor. Ayarlar → Yapay zekâ modeli bölümünden başka bir model seçin.'; });
      if (s >= 500) return 'OpenAI şu an yanıt veremiyor (' + s + '). Biraz sonra tekrar deneyin.';
      return 'Yapay zekâ isteği tamamlanamadı (' + s + ')' + (m ? ': ' + m.slice(0, 140) : '') + '.';
    });
  };
})();
