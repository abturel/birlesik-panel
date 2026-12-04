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
  function goster(k) {
    sekme = k;
    Array.prototype.forEach.call(sekmeler.querySelectorAll('button'), function (b) {
      var on = b.dataset.sekme === k; b.classList.toggle('on', on); b.setAttribute('aria-selected', on ? 'true' : 'false');
    });
    var bk = k === 'beklemede';
    aktif.hidden = bk; bekle.hidden = !bk;
    var liste = bk ? bekle : aktif, say = 0;
    Array.prototype.forEach.call(liste.children, function (li) {
      var sev = +li.dataset.sev, sabit = li.dataset.sabit === '1', g = bk || k === 'tumu' || (k === 'acil' && (sev === 0 || sabit)) || (k === 'hafta' && (sev <= 1 || sabit));
      li.hidden = !g; if (g) say++;
    });
    var sirala = k === 'tumu' || bk;
    aktif.classList.toggle('sp-sirala', sirala && !bk); bekle.classList.toggle('sp-sirala', sirala && bk);
    bos.hidden = say > 0;
    mesaj('');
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
    if (mb) { var ac = !li.classList.contains('acik'); li.classList.toggle('acik', ac); mb.setAttribute('aria-expanded', ac ? 'true' : 'false'); return; }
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
    var tb = e.target.closest('[data-tarih-ac]');
    if (tb) {
      var inp = li.querySelector('.sp-tarih-in'); inp.hidden = false; tb.hidden = true;
      inp.focus(); try { if (inp.showPicker) inp.showPicker(); } catch (x) {}
    }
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
(function () {
  var d = document.getElementById('gl-dlg'); if (!d || !d.showModal) return;
  document.addEventListener('click', function (e) {
    var k = e.target.closest('.ug[data-buyuk]'); if (!k) return;
    e.stopPropagation();
    document.getElementById('gl-img').src = k.dataset.buyuk; document.getElementById('gl-img').alt = k.dataset.ad || '';
    document.getElementById('gl-ad').textContent = k.dataset.ad || ''; d.showModal();
  });
  d.addEventListener('click', function (e) { if (e.target === d) d.close(); });
})();
