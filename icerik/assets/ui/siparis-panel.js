/* Siparisler: satira tiklayinca sagdan detay paneli. Listede olmayanlar burada: parca ilerlemesi, notlar, folyolar + ciktilari,
   odeme, gecmis, duzenle. Parca verisi sayfadaki JSON'dan; notlar/folyo/gecmis siparisler.php eylem=detay (yalniz okuma).
   Cikti butonlari satirdakiyle ayni (siparis-cikti.js). Metinler kacirilir; kalici veri tarayicida tutulmaz. */
(function () {
  'use strict';
  var dlg = document.getElementById('dp'), ic = document.getElementById('dp-ic'), veriEl = document.getElementById('sp-panel');
  var csrfEl = document.getElementById('sp-aktif');
  if (!dlg || !ic || !veriEl || !csrfEl) return;
  var V = JSON.parse(veriEl.textContent), acikId = 0, istekNo = 0;
  var e = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var ikon = function (ad) { return '<svg class="i" aria-hidden="true"><use href="#i-' + ad + '"/></svg>'; };
  var PARCA = { tamam: ['tamam', 'ok'], ustlendi: ['yapılıyor', 'yap'], bosta: ['bekliyor', 'bek'] };
  var FOLYO = { bekliyor: 'bekliyor', kuyrukta: 'kesim kuyruğunda', kesildi: 'kesildi' };
  var ALAN = { musteri_adi: 'Çift', detaylar: 'Detay', etkinlik_tarihi: 'Tarih', notlar: 'Notlar', uyari_notu: 'Uyarı notu', oncelik: 'Öncelik', durum_id: 'Durum',
    atanan_kullanici_id: 'Atanan', metal_renk: 'Konsept rengi', etiket_sablon_id: 'Etiket şablonu', urun_tipi: 'Ürün', ikas_urun: 'ikas ürünü', folyo: 'Folyo', manuel_sira: 'Sıra' };
  function zaman(t) { var m = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/.exec(t || ''); return m ? m[3] + '.' + m[2] + ' ' + m[4] + ':' + m[5] : ''; }

  function post(veri) {
    var f = new URLSearchParams(); Object.keys(veri).forEach(function (k) { f.append(k, veri[k]); });
    return fetch(location.pathname, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-Token': csrfEl.dataset.csrf, Accept: 'application/json' }, body: f })
      .then(function (r) { return r.json().catch(function () { return { ok: false, hata: 'Yanıt okunamadı.' }; }); })
      .then(function (j) { if (!j.ok) throw new Error(j.hata || 'Yüklenemedi.'); return j; });
  }

  function bolum(baslik, govde, ek) { return '<section class="dp-b"><h3>' + baslik + (ek ? '<small>' + ek + '</small>' : '') + '</h3>' + govde + '</section>'; }

  function ciz(id, d) {
    var o = V.siparis[id]; if (!o) return;
    var biten = o.parcalar.filter(function (p) { return p.durum === 'tamam'; }).length;
    var h = '<header class="dp-ust">' +
      '<span class="dp-g">' + (o.gorsel ? '<img src="' + e(o.gorsel) + '" alt="">' : ikon('urun')) + '</span>' +
      '<div class="dp-ust-m"><h2 id="dp-ad">' + e(o.ad) + '</h2><p>' + e(d ? d.no : '') + (o.ikas ? ' · <span class="sr-ik">' + ikon('magaza') + '</span> ikas' + (d && d.ikas_no ? ' ' + e(d.ikas_no) : '') : '') + '</p></div>' +
      '<button type="button" class="dg dg--sade dg--ikon dp-kapat" aria-label="Kapat">×</button></header>';
    h += '<div class="dp-ozet"><span class="rz ' + e(o.rozet[0]) + '">' + e(o.rozet[1]) + '</span>' + (o.tarih ? '<span>' + e(o.tarih) + '</span>' : '') +
      '<span class="cip">' + e(o.asama) + '</span>' + (o.oncelik !== 'normal' ? '<span class="sr-onc sr-onc--' + e(o.oncelik) + '">' + e(o.oncelik.replace('_', ' ')) + '</span>' : '') + '</div>';
    h += '<dl class="dp-dl"><dt>Ürün</dt><dd>' + e(o.urun) + (o.kategori ? '<small>' + e(o.kategori) + '</small>' : '') + '</dd>' +
      '<dt>Atanan</dt><dd>' + (o.atanan ? e(o.atanan) : '<span class="soluk">Atanmadı</span>') + '</dd>' +
      '<dt>Konsept</dt><dd>' + e(o.renk || '—') + '</dd>' +
      (d ? '<dt>Etiket</dt><dd>' + e(d.etiket.sablon || 'varsayılan şablon') + (d.etiket.sayfa != null ? ' · ' + d.etiket.sayfa + ' sayfa' : '') + (d.etiket.cikolata != null ? ' · ' + d.etiket.cikolata + ' çikolata' : '') + '</dd>' : '') + '</dl>';

    // kalemler (parca ilerlemesi)
    h += bolum('Kalemler', o.parcalar.length ? '<ul class="dp-parca">' + o.parcalar.map(function (p) {
      var t = PARCA[p.durum] || ['', 'bek'];
      return '<li class="dp-p dp-p--' + t[1] + '"><span class="dp-p-ik">' + (p.durum === 'tamam' ? ikon('tik') : '') + '</span><b>' + e(p.ad) + '</b><small>' + e(t[0]) + (p.kim ? ' · ' + e(p.kim) : '') + (p.zaman ? ' · ' + e(zaman(p.zaman)) : '') + '</small></li>';
    }).join('') + '</ul>' : '<p class="dp-bos">Parça tanımı yok.</p>', o.parcalar.length ? biten + '/' + o.parcalar.length + ' tamam' : '');

    if (!d) { ic.innerHTML = h + '<p class="dp-bos">Yükleniyor…</p>'; return; }

    // notlar
    var not = '';
    if (d.uyari) not += '<p class="dp-uyari">' + ikon('uyari') + '<span>' + e(d.uyari).replace(/\n/g, '<br>') + '</span></p>';
    if (d.musteri_notu) not += '<blockquote class="dp-musteri"><small>Müşteri notu</small>' + e(d.musteri_notu) + '</blockquote>';
    if (d.notlar.length) not += '<ul class="dp-not">' + d.notlar.map(function (n) { return '<li>' + e(n) + '</li>'; }).join('') + '</ul>';
    h += bolum('Notlar', not || '<p class="dp-bos">Not yok.</p>');

    // folyolar + cikti
    var satirCikti = document.querySelector('.sp-cikti[data-sid="' + id + '"]');
    var etiketOk = satirCikti && satirCikti.querySelector('[data-ck=etiket].ci--ok');
    var c = '<div class="sp-cikti dp-cikti" data-sid="' + id + '" data-no="' + e(d.no) + '">' +
      '<button type="button" class="ck' + (etiketOk ? ' ck--ok' : '') + '" data-ck="etiket">' + ikon(etiketOk ? 'tik' : 'etiket') + 'Etiket</button>';
    d.kalemler.forEach(function (k) {
      var ok = k.durum === 'kesildi';
      c += '<button type="button" class="ck' + (ok ? ' ck--ok' : '') + '" data-ck="folyo" aria-label="' + e(k.tur) + '" data-kalem="' + k.id + '"' + (k.is ? '' : ' disabled data-bos') + '>' + ikon(ok ? 'tik' : 'makas') + e(k.tur) + (k.adet > 1 ? ' <small>×' + k.adet + '</small>' : '') + '</button>';
    });
    if (d.kalemler.some(function (k) { return k.is; })) c += '<button type="button" class="ck ck--tumu" data-ck="tumu">' + ikon('indir') + 'Tümü</button>';
    c += '</div>';
    var fl = d.kalemler.length ? '<ul class="dp-folyo">' + d.kalemler.map(function (k) {
      return '<li><b>' + e(k.tur) + (k.adet > 1 ? ' ×' + k.adet : '') + '</b><small>' + e(k.metin) + ' · ' + e(FOLYO[k.durum] || k.durum) + (k.is ? '' : ' · iş oluşmadı') + '</small></li>';
    }).join('') + '</ul>' : (satirCikti && satirCikti.querySelector('.ci--eksik') ? '<p class="dp-uyari">' + ikon('uyari') + '<span>Ürünün folyo eşlemesi yok. <a href="' + e(satirCikti.querySelector('.ci--eksik').getAttribute('href')) + '">Ürün eşlemede aç →</a></span></p>' : '<p class="dp-bos">Folyo yok.</p>');
    h += bolum('Folyolar ve çıktı', c + fl + '<button type="button" class="dg dg--kucuk dg--yumusak dp-ayar" data-folyo-panel>' + ikon('ayar') + 'Folyo & etiket ayarı</button>');

    // odeme
    h += bolum('Ödeme', '<p class="dp-bos">Ödeme bilgisi ikas\'tan henüz çekilmiyor' + (d.web_no ? ' · web sipariş no: ' + e(d.web_no) : '') + '.</p>');

    // gecmis
    h += bolum('Geçmiş', '<ol class="dp-gecmis">' + d.gecmis.map(function (g) {
      var a = ALAN[g.alan] || g.alan, ye = g.alan === 'folyo' || !g.eski ? e(g.yeni) : e(g.eski) + ' → ' + e(g.yeni);
      return '<li><small>' + e(zaman(g.zaman)) + (g.kim ? ' · ' + e(g.kim) : '') + '</small><span><b>' + e(a) + '</b> ' + ye + '</span></li>';
    }).join('') + '<li><small>' + e(zaman(d.olusturma)) + '</small><span><b>Oluşturuldu</b></span></li></ol>');

    h += '<footer class="dp-alt"><a class="dg dg--ana" href="' + e(V.duzenle + id) + '">' + ikon('siparis') + 'Düzenle</a></footer>';
    ic.innerHTML = h;
  }

  window.kyPanel = function (id) {
    if (!V.siparis[id]) return;
    acikId = id; var no = ++istekNo;
    document.querySelectorAll('.sp.secili').forEach(function (x) { x.classList.remove('secili'); });
    var li = document.querySelector('.sp[data-id="' + id + '"]'); if (li) li.classList.add('secili');
    ciz(id, null); if (!dlg.open) dlg.showModal();
    post({ eylem: 'detay', id: String(id) }).then(function (d) { if (no === istekNo) ciz(id, d); })
      .catch(function (x) { if (no === istekNo) ic.insertAdjacentHTML('beforeend', '<p class="dp-uyari">' + e(x.message) + '</p>'); });
  };
  ic.addEventListener('click', function (ev) {
    if (ev.target.closest('.dp-kapat')) { dlg.close(); return; }
    if (ev.target.closest('[data-folyo-panel]')) { // mevcut Folyo & etiket penceresi (siparis-folyo.js) satirdaki dugmeyle acilir
      var b = document.querySelector('.sp[data-id="' + acikId + '"] [data-folyo]'); dlg.close(); if (b) b.click();
    }
  });
  dlg.addEventListener('click', function (ev) { if (ev.target === dlg) dlg.close(); });
  dlg.addEventListener('close', function () { document.querySelectorAll('.sp.secili').forEach(function (x) { x.classList.remove('secili'); }); });
})();
