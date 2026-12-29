/* Siparis listesi: sekmeler, surukle-birak / yukari-asagi siralama, sabitleme, oncelik, tarih.
   Tum yazmalar siparisler.php'ye CSRF'li POST; basarida sayfa yenilenir (sunucu sirasi tek kaynak). */
(function () {
  'use strict';
  var aktif = document.getElementById('sp-aktif'), bekle = document.getElementById('sp-bekle');
  var bos = document.getElementById('sp-bos'), durum = document.getElementById('sp-durum');
  var sekmeler = document.getElementById('sp-sekme');
  if (!aktif || !sekmeler) return;
  var csrf = aktif.getAttribute('data-csrf');
  var sekme = sekmeler.querySelector('.on').dataset.sekme;

  function mesaj(t) { durum.textContent = t; durum.hidden = !t; }

  function gonder(veri) {
    var f = new URLSearchParams(); for (var k in veri) f.append(k, veri[k]);
    return fetch(location.pathname, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf, 'Accept': 'application/json' }, body: f })
      .then(function (r) { return r.json().catch(function () { return { ok: false, hata: 'Yanıt okunamadı.' }; }); })
      .then(function (j) { if (!j.ok) throw new Error(j.hata || 'Kaydedilemedi.'); return j; });
  }
  function yenile() { location.href = location.pathname + '?sekme=' + encodeURIComponent(sekme); }
  function hata(e) { mesaj(e && e.message ? e.message : 'Kaydedilemedi.'); }

  /* ---- sekmeler ---- */
  var araEl = document.getElementById('sp-ara'), araQ = '', hzk = '';
  var hzArac = document.getElementById('sp-hz-arac'), hzOnay = document.getElementById('sp-hz-onayla');
  /* 'Son gelen' sekmesi: ikas'taki sira (verilme zamani yeni -> eski); diger sekmeler sunucu sirasina doner */
  [aktif, bekle].forEach(function (l) { Array.prototype.forEach.call(l.children, function (li, i) { li.dataset.i = i; }); });
  function diz(liste, son) {
    var a = Array.prototype.slice.call(liste.children);
    a.sort(son ? function (x, y) { return (+y.dataset.gelis - +x.dataset.gelis) || (+x.dataset.i - +y.dataset.i); } : function (x, y) { return +x.dataset.i - +y.dataset.i; });
    a.forEach(function (li) { liste.appendChild(li); });
  }
  function goster(k) {
    if ((k === 'son') !== (sekme === 'son') || !goster.ilk) { diz(aktif, k === 'son'); goster.ilk = 1; }
    sekme = k;
    Array.prototype.forEach.call(sekmeler.querySelectorAll('button'), function (b) {
      var on = b.dataset.sekme === k; b.classList.toggle('on', on); b.setAttribute('aria-selected', on ? 'true' : 'false');
    });
    var bk = k === 'beklemede';
    aktif.hidden = bk; bekle.hidden = !bk;
    var liste = bk ? bekle : aktif, say = 0;
    Array.prototype.forEach.call(liste.children, function (li) {
      var sev = +li.dataset.sev, sabit = li.dataset.sabit === '1', g = bk || k === 'tumu' || k === 'son' || (k === 'acil' && (sev === 0 || sabit)) || (k === 'hafta' && (sev <= 1 || sabit)) ||
        (k === 'kontrol' && li.dataset.hz === 'kontrol' && (!hzk || (' ' + li.dataset.hzk + ' ').indexOf(' ' + hzk + ' ') >= 0)) || (k === 'hazirk' && li.dataset.hz === 'hazir');
      if (araQ) g = (li.dataset.ara || '').indexOf(araQ) >= 0 && (bk || true); // aramada sekme yerine tum grup
      li.hidden = !g; if (g) say++;
    });
    var sirala = (k === 'tumu' || bk) && !araQ;
    aktif.classList.toggle('sp-sirala', sirala && !bk); bekle.classList.toggle('sp-sirala', sirala && bk);
    bos.hidden = say > 0;
    if (hzArac) { hzArac.hidden = k !== 'kontrol' && k !== 'hazirk'; hzArac.querySelector('#sp-hz-tur').hidden = k !== 'kontrol'; hzOnay.hidden = k !== 'hazirk' || !say; }
    mesaj('');
  }
  if (araEl) araEl.addEventListener('input', function () { araQ = araEl.value.trim().toLowerCase(); goster(sekme); });
  if (araEl && araEl.value.trim()) { araQ = araEl.value.trim().toLowerCase(); goster(sekme); } // ?ara= ile gelindi
  if (hzArac) {
    hzArac.addEventListener('click', function (e) {
      var b = e.target.closest('[data-hzk-sec]');
      if (b) { hzk = b.dataset.hzkSec; hzArac.querySelectorAll('[data-hzk-sec]').forEach(function (x) { x.classList.toggle('on', x === b); }); goster(sekme); return; }
      if (e.target.closest('#sp-hz-onayla')) { // Hazir sekmesinde gorunenlerin hepsi: denetimde sorun yok -> onay kilidi
        var ids = Array.prototype.filter.call(aktif.children, function (li) { return !li.hidden && li.dataset.hz === 'hazir'; }).map(function (li) { return li.dataset.id; });
        if (!ids.length || !window.confirm(ids.length + ' sipariş “Kontrol edildi” olarak işaretlensin mi?')) return;
        mesaj('Kaydediliyor…'); gonder({ eylem: 'hazirlik', ids: ids.join(','), onay: 1 }).then(yenile).catch(hata);
      }
    });
  }
  sekmeler.addEventListener('click', function (e) {
    var b = e.target.closest('button[data-sekme]'); if (b) goster(b.dataset.sekme);
  });

  /* ---- siralama kaydi: ilk n satir sabitlenir (suruklenen + ondan onceki ve onceden sabit olanlar) ---- */
  function kaydet(liste, tasinan) {
    var li = Array.prototype.slice.call(liste.children), n = li.indexOf(tasinan) + 1;
    li.forEach(function (x, i) { if (x !== tasinan && x.dataset.sabit === '1') n = Math.max(n, i + 1); });
    mesaj('Kaydediliyor…');
    gonder({ eylem: 'sirala', ids: li.map(function (x) { return x.dataset.id; }).join(','), n: n }).then(yenile).catch(hata);
  }

  /* ---- surukle-birak (fare); dokunmatikte Yukari/Asagi dugmeleri ---- */
  var surukle = null;
  document.addEventListener('pointerdown', function (e) {
    var t = e.target.closest('[data-tut]'); if (!t) return;
    var li = t.closest('.sp'); li.draggable = true; li.dataset.hazir = '1';
  });
  document.addEventListener('pointerup', function () {
    document.querySelectorAll('.sp[data-hazir]').forEach(function (li) { if (!surukle) { li.draggable = false; delete li.dataset.hazir; } });
  });
  document.addEventListener('dragstart', function (e) {
    var li = e.target.closest ? e.target.closest('.sp') : null;
    if (!li || !li.dataset.hazir) { return; }
    surukle = li; li.classList.add('sp--tasiniyor');
    e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', li.dataset.id); } catch (x) {}
  });
  document.addEventListener('dragover', function (e) {
    if (!surukle) return;
    var liste = surukle.parentNode, hedef = e.target.closest ? e.target.closest('.sp') : null;
    if (!hedef || hedef.parentNode !== liste || hedef === surukle) { if (liste.contains(e.target)) e.preventDefault(); return; }
    e.preventDefault();
    var r = hedef.getBoundingClientRect();
    liste.insertBefore(surukle, e.clientY < r.top + r.height / 2 ? hedef : hedef.nextSibling);
  });
  document.addEventListener('drop', function (e) { if (surukle) e.preventDefault(); });
  document.addEventListener('dragend', function () {
    if (!surukle) return;
    var li = surukle; surukle = null; li.classList.remove('sp--tasiniyor'); li.draggable = false; delete li.dataset.hazir;
    kaydet(li.parentNode, li);
  });

  /* ---- satir dugmeleri ---- */
  document.addEventListener('click', function (e) {
    var li = e.target.closest('.sp'); if (!li) return;
    var id = li.dataset.id;
    var mb = e.target.closest('[data-menu]');
    if (mb) { var ic = li.querySelector('.sr-menu-ic'), ac = ic.hidden; menuKapat(); ic.hidden = !ac; li.classList.toggle('menu-acik', ac); mb.setAttribute('aria-expanded', ac ? 'true' : 'false'); return; }
    var yon = e.target.closest('[data-yon]');
    if (yon) {
      var liste = li.parentNode, d = +yon.dataset.yon, kom = d < 0 ? li.previousElementSibling : li.nextElementSibling;
      if (!kom) return;
      liste.insertBefore(li, d < 0 ? kom : kom.nextSibling);
      kaydet(liste, li); return;
    }
    if (e.target.closest('[data-sabit-btn]')) {
      mesaj('Kaydediliyor…');
      gonder({ eylem: li.dataset.sabit === '1' ? 'kaldir' : 'sabitle', id: id }).then(yenile).catch(hata); return;
    }
    // satira tiklayinca sag panel (etkilesimli ogeler haric)
    if (!e.target.closest('button, a, input, select, label, .sr-menu-ic, .sp-cikti') && window.kyPanel) window.kyPanel(+id);
  });
  function menuKapat() {
    document.querySelectorAll('.sr-menu-ic:not([hidden])').forEach(function (m) { m.hidden = true; var l = m.closest('.sp'); l.classList.remove('menu-acik'); var b = l.querySelector('[data-menu]'); if (b) b.setAttribute('aria-expanded', 'false'); });
  }
  document.addEventListener('click', function (e) { if (!e.target.closest('.sr-menu')) menuKapat(); }, true);
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') menuKapat();
    if (e.key === 'Enter' && e.target.matches && e.target.matches('li.sp') && window.kyPanel) window.kyPanel(+e.target.dataset.id);
  });
  document.addEventListener('change', function (e) {
    var li = e.target.closest('.sp'); if (!li) return;
    if (e.target.matches('[data-oncelik]')) {
      mesaj('Kaydediliyor…'); gonder({ eylem: 'oncelik', id: li.dataset.id, deger: e.target.value }).then(yenile).catch(hata);
    } else if (e.target.matches('.sp-tarih-in') && e.target.value) {
      mesaj('Kaydediliyor…'); gonder({ eylem: 'tarih', id: li.dataset.id, tarih: e.target.value }).then(yenile).catch(hata);
    }
  });

  goster(sekme);
})();

/* ---- ürün görseli: tıklayınca büyük (yedek: gorsel.js) ---- */
(function () { // pencere (gl-dlg) betikten sonra geldigi icin tiklama aninda aranir
  document.addEventListener('click', function (e) {
    var d = document.getElementById('gl-dlg');
    if (d && e.target === d) { d.close(); return; }
    var k = e.target.closest('.ug[data-buyuk]'); if (!k || !d || !d.showModal) return;
    e.stopPropagation(); e.preventDefault(); // satirin detay panelini acmasin (yakalama asamasi)
    var img = document.getElementById('gl-img'), kucuk = k.dataset.buyuk, buyuk = kucuk.replace(/\/image_\d{2,4}\.webp$/, '/image_1080.webp');
    img.src = kucuk; img.alt = k.dataset.ad || ''; // once onbellekteki kucuk, sonra buyuk surum
    if (buyuk !== kucuk) { var y = new Image(); y.onload = function () { if (img.src === kucuk || img.src.indexOf(kucuk) >= 0) img.src = buyuk; }; y.src = buyuk; }
    document.getElementById('gl-ad').textContent = k.dataset.ad || ''; d.showModal();
  }, true);
})();
