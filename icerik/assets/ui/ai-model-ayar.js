/* Ayarlar: merkezi yapay zeka modeli karti (#ai-ayar, data-api=ai-model.php). */
  (function () {
    var k = document.getElementById('ai-ayar'), API = k.getAttribute('data-api'), CSRF = k.getAttribute('data-csrf');
    var sel = k.querySelector('select'), kay = k.querySelector('[data-ai=kaydet]'), not = k.querySelector('.ai-not'), uy = k.querySelector('.ai-uyari');
    function e(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
    function iste(yol, govde) {
      return fetch(API + '?api=' + yol, govde ? { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF }, body: JSON.stringify(govde) } : { credentials: 'same-origin' })
        .then(function (r) { return r.json().then(function (j) { if (!r.ok || !j.ok) throw new Error(j.hata || 'İşlem yapılamadı.'); return j; }); });
    }
    function ciz(d) {
      var l = d.liste || [], var_ = l.some(function (m) { return m.id === d.model; });
      var sec = (var_ || !l.length ? '' : '<option value="' + e(d.model) + '" selected>' + e(d.model) + ' (kullanılamıyor)</option>') +
        l.map(function (m) { var kucuk = /mini|nano/.test(m.id);
          return '<option value="' + e(m.id) + '"' + (m.id === d.model ? ' selected' : '') + '>' + e(m.id) + (m.id === d.varsayilan ? ' — önerilen' : kucuk ? ' (küçük sınıf)' : '') + ' · ' + e(m.tarih) + '</option>'; }).join('');
      sel.innerHTML = sec || '<option value="' + e(d.model) + '">' + e(d.model) + '</option>'; sel.disabled = !l.length; kay.disabled = true;
      not.textContent = d.liste_hata ? d.liste_hata : 'Seçili: ' + d.model + ' · Önerilen: ' + d.varsayilan + ' (ucuz, metin + görsel). Otomatik yedek sırası: ' + d.yedekler.join(' → ') + '.';
      if (d.uyari) { uy.hidden = false; uy.innerHTML = '<span>⚠ ' + e(d.uyari.metin) + ' <small>(' + e(d.uyari.zaman) + ')</small></span><button type="button" class="dg dg--kucuk dg--sade" data-ai="kapat">Tamam</button>'; }
      else uy.hidden = true;
    }
    function hata(x) { not.textContent = x.message; }
    sel.addEventListener('change', function () { kay.disabled = false; });
    k.addEventListener('click', function (ev) {
      var b = ev.target.closest('[data-ai]'); if (!b) return; var i = b.getAttribute('data-ai'); b.disabled = true;
      var p = i === 'kaydet' ? iste('kaydet', { model: sel.value }) : i === 'yenile' ? iste('yenile', {}) : iste('uyari_kapat', {});
      p.then(function (d) { ciz(d); if (i === 'kaydet') not.textContent = 'Kaydedildi: ' + d.model + '. Tüm modüller bu modeli kullanacak.'; }).catch(hata).then(function () { if (i !== 'kaydet') b.disabled = false; });
    });
    iste('durum').then(ciz).catch(hata);
  })();
