/* Siparisler: satir cikti butonlari. Etiket -> bu siparisin etiket PDF'i (tabaka; etiket_zip_olustur.php, indirince "etiket basildi").
   Folyo kalemi -> yalniz o kalemin SVG'si (folyo_cikti kalem=; folyo kesim motoru window.kyFolyo; indirince is "kesildi",
   siparisin "folyo basildi" isareti mevcut esitlemeyle gunceller). Tumu -> etiket + butun folyolar. Kalici veri tarayicida tutulmaz. */
(function () {
  'use strict';
  var cubuk = document.getElementById('sp-secim'), durum = document.getElementById('sp-durum');
  if (!cubuk || !window.kyFolyo) return;
  var kyF = window.kyFolyo, ETIKET_URL = cubuk.dataset.etiketUrl;
  var RENK = { gold: 'gold', silver: 'gumus', black: 'siyah', white: 'beyaz', '': 'renksiz' };
  function bildir(t) { if (!durum) return; durum.textContent = t; durum.hidden = !t; }
  function ikon(b, ad) { var u = b.querySelector('use'); if (u) u.setAttribute('href', '#i-' + ad); }
  function tamamla(b) { if (!b) return; if (b.classList.contains('ci')) { b.classList.add('ci--ok'); return; } b.classList.add('ck--ok'); ikon(b, 'tik'); }
  function dosyaAdi(s) { return String(s).replace(/[^\w.-]+/g, '-').replace(/-+/g, '-'); }

  function etiket(sid, no) {
    return fetch(ETIKET_URL, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ids: [sid], bicim: 'pdf', duzen: 'tabaka', sablon_zorunlu: 1, isaretle: 1 }) })
      .then(function (r) {
        var tur = r.headers.get('Content-Type') || '';
        if (!r.ok || !/application\/pdf|application\/zip/.test(tur))
          return r.json().catch(function () { return {}; }).then(function (j) { throw new Error((j.hata || 'Etiket oluşturulamadı.') + (j.hatalar && j.hatalar.length ? ' ' + j.hatalar.join(' · ') : '')); });
        return r.blob().then(function (b) {
          var a = document.createElement('a'); a.href = URL.createObjectURL(b);
          var ad = /filename="([^"]+)"/.exec(r.headers.get('Content-Disposition') || '');
          a.download = ad ? ad[1] : dosyaAdi('etiket-' + no) + (tur.indexOf('zip') >= 0 ? '.zip' : '.pdf');
          document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 2000);
          var h = r.headers.get('X-Etiket-Hata'); if (h) throw new Error(decodeURIComponent(h));
        });
      });
  }

  /* kalem: siparis_folyo id (yalniz o kalem) ya da 0 (siparisin butun folyolari) */
  function folyo(sid, kalem, no) {
    var cevap, E, veri = { eylem: 'folyo_cikti', ids: String(sid) }; if (kalem) veri.kalem = String(kalem);
    return kyF.post(veri).then(function (j) {
      cevap = j; if (!j.isler.length) throw new Error('Kesilecek folyo yok.' + (j.eksik.length ? ' ' + j.eksik.join(' · ') : ''));
      return kyF.motor();
    }).then(function (e) { E = e; return kyF.fontlar(E, cevap.isler.map(function (j) { return j.template_data; })); })
      .then(function () {
        // Studyo (tepsi / cicek-cikolata) + renk basina ayri SVG; her studyo kendi rulo ayariyla
        var gruplar = {}; cevap.isler.forEach(function (j) { var r = (j.studyo || 'cicek_cikolata') + '|' + (j.template_data.color || ''); (gruplar[r] = gruplar[r] || []).push(j); });
        var ek = kalem ? '-' + (cevap.isler[0].tur || 'folyo') : '';
        return Object.keys(gruplar).reduce(function (p, r) {
          return p.then(function () {
            var st = r.split('|')[0], renk = r.split('|')[1];
            return E.batch(gruplar[r], (cevap.ayarlar && cevap.ayarlar[st]) || cevap.ayar).then(function (res) {
              kyF.indir(res.svg, dosyaAdi('folyo-' + no + ek + (st === 'tepsi' ? '-tepsi' : '') + '-' + (RENK[renk] || renk)) + '.svg');
              return new Promise(function (ok) { setTimeout(ok, 500); }); // art arda indirmeler karismasin
            });
          });
        }, Promise.resolve());
      }).then(function () {
        return kyF.post({ eylem: 'folyo_kesildi', ids: String(sid), isler: cevap.isler.map(function (j) { return j.id; }).join(',') })
          .then(function () { return cevap.isler; });
      });
  }

  document.addEventListener('click', function (e) {
    var b = e.target.closest('.sp-cikti [data-ck]'); if (!b || b.disabled) return;
    e.preventDefault();
    var sid = +b.closest('.sp-cikti').dataset.sid, no = b.closest('.sp-cikti').dataset.no || String(sid);
    var tur = b.dataset.ck, satir = b.closest('.sp-cikti');
    // Etiket: kaliba dizilmis baski PDF'i + yazdirma + kesim dosyasi penceresi (etiket-baski.js); "Tumu"nde folyolar asagida inmeye devam eder
    if (tur !== 'folyo' && window.kyEtiketBaski) {
      window.kyEtiketBaski.ac([sid], { bitti: function () { tamamla(satir.querySelector('[data-ck=etiket]')); esitle(sid, satir); bildir('Etiket basıldı olarak işaretlendi.'); } });
      if (tur === 'etiket' || !satir.querySelector('[data-ck=folyo]')) return;
      tur = 'folyolar';
    }
    var hepsi = Array.prototype.slice.call(satir.querySelectorAll('[data-ck]'));
    hepsi.forEach(function (x) { x.disabled = true; }); b.classList.add('yukleniyor');
    bildir('Hazırlanıyor…');
    var is;
    if (tur === 'etiket') is = etiket(sid, no).then(function () { tamamla(b); return 'Etiket indirildi, "etiket basıldı" işaretlendi.'; });
    else if (tur === 'folyo') is = folyo(sid, +b.dataset.kalem, no).then(function () { tamamla(b); return (b.getAttribute('aria-label') || b.textContent.trim()) + ' folyosu indirildi, kesildi sayıldı.'; });
    else if (tur === 'folyolar') is = folyo(sid, 0, no).then(function () { satir.querySelectorAll('[data-ck=folyo]:not([data-bos])').forEach(tamamla); return 'Folyolar indirildi; etiket baskı penceresinde.'; });
    else is = etiket(sid, no).then(function () { tamamla(satir.querySelector('[data-ck=etiket]')); }, function (x) { return 'Etiket: ' + x.message; })
      .then(function (etiketHata) {
        if (!satir.querySelector('[data-ck=folyo]')) return etiketHata || 'Etiket indirildi.';
        return folyo(sid, 0, no).then(function () {
          satir.querySelectorAll('[data-ck=folyo]:not([data-bos])').forEach(tamamla);
          return (etiketHata ? etiketHata + ' · ' : 'Etiket ve ') + 'folyolar indirildi.';
        });
      });
    is.then(function (m) { bildir(m); esitle(sid, satir); }, function (x) { bildir(x.message); })
      .then(function () {
        b.classList.remove('yukleniyor');
        hepsi.forEach(function (x) { x.disabled = x.dataset.ck === 'folyo' && x.hasAttribute('data-bos'); });
      });
  });
  /* panel ve satir ayni siparisin butonlarini birlikte gunceller */
  function esitle(sid, kaynak) {
    var ok = {}; kaynak.querySelectorAll('[data-ck]').forEach(function (x) { if (x.classList.contains('ck--ok') || x.classList.contains('ci--ok')) ok[x.dataset.ck + (x.dataset.kalem || '')] = 1; });
    document.querySelectorAll('.sp-cikti[data-sid="' + sid + '"]').forEach(function (c) { if (c === kaynak) return; c.querySelectorAll('[data-ck]').forEach(function (x) { if (ok[x.dataset.ck + (x.dataset.kalem || '')]) tamamla(x); }); });
  }
  // is olusmamis (devre disi) folyo butonlarini isaretle: islem sonrasi tekrar acilmasin
  document.querySelectorAll('.sp-cikti [data-ck=folyo][disabled]').forEach(function (x) { x.setAttribute('data-bos', ''); });
})();
