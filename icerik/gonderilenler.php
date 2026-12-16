<?php
// Gonderilenler (yeni tasarim, 16.12.2026). Veri ve isleyis degismedi: modules/atolye/api/gonderilenler.php
// (GET liste; PUT {id} = aktif listeye geri al, yalniz admin).
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';
$v = static fn(string $f): string => '?v=' . (int)@filemtime(__DIR__ . '/assets/ui/' . $f);
$app = static fn(string $p): string => ky_e(ky_app_url($p));

ky_ui_baslat('Gönderilenler', 'siparisler', ['alt_aktif' => 'gonderilenler']);
?>
  <link rel="stylesheet" href="<?= $app('assets/ui/liste.css') . $v('liste.css') ?>">
  <style>.gn-liste, .gn-baslik { --sut: minmax(0, 1.6fr) minmax(0, 1fr) 110px 150px 100px; }</style>
  <header class="ust">
    <div><h1>Gönderilenler</h1><p id="gn-alt">Kargolanan / teslim edilen siparişler</p></div>
  </header>

  <div class="ls-ozet" id="gn-ozet" aria-live="polite"></div>

  <div class="ls-arac">
    <div class="sekme" role="tablist" aria-label="Zaman" id="gn-sekme">
      <button type="button" role="tab" data-sekme="" class="on" aria-selected="true">Tümü</button>
      <button type="button" role="tab" data-sekme="bugun" aria-selected="false">Bugün</button>
      <button type="button" role="tab" data-sekme="hafta" aria-selected="false">Son 7 gün</button>
      <button type="button" role="tab" data-sekme="ay" aria-selected="false">Son 30 gün</button>
    </div>
    <select class="ls-filtre" id="gn-urun" aria-label="Ürün"><option value="">Tüm ürünler</option></select>
    <label class="ls-ara"><?= ky_ui_ikon('ara') ?><input type="search" id="gn-ara" placeholder="Sipariş no, çift, ürün…" aria-label="Gönderilenlerde ara"></label>
  </div>
  <p class="ls-durum" id="gn-say" role="status" aria-live="polite"></p>

  <div class="ls-baslik gn-baslik" aria-hidden="true"><span>Çift / sipariş</span><span>Ürün</span><span>Onaylayan</span><span>Gönderim</span><span></span></div>
  <ol class="ls-liste gn-liste" id="gn-liste"></ol>
  <p class="ls-yukleniyor" id="gn-yuk">Yükleniyor…</p>
  <p class="ls-bos" id="gn-bos" hidden>Bu filtreye uyan gönderilen sipariş yok.</p>

  <script src="<?= $app('assets/ui/liste.js') . $v('liste.js') ?>"></script>
  <script>
  (function () {
    'use strict';
    var L = window.KyListe, API = <?= json_encode(ky_app_url('modules/atolye/api/gonderilenler.php')) ?>, veri = [];
    var liste = document.getElementById('gn-liste'), urunSec = document.getElementById('gn-urun');
    var f = L.filtre({ liste: liste, ara: document.getElementById('gn-ara'), sekmeler: document.getElementById('gn-sekme'), bos: document.getElementById('gn-bos'),
      secimler: [{ el: urunSec, alan: 'urun' }], sayac: function (n) { document.getElementById('gn-say').textContent = n + ' sipariş gösteriliyor'; } });
    function bul(id) { return veri.find(function (x) { return String(x.id) === String(id); }); }

    function ciz() {
      var s = { bugun: 0, hafta: 0, ay: 0 }, urunler = {};
      liste.innerHTML = veri.map(function (o) {
        var g = L.gunFark(o.gonderilme), sk = [];
        if (g === 0) { sk.push('bugun'); s.bugun++; }
        if (g !== null && g >= -6) { sk.push('hafta'); s.hafta++; }
        if (g !== null && g >= -29) { sk.push('ay'); s.ay++; }
        var u = String(o.urun_tipi || '').trim(); if (u) urunler[u] = (urunler[u] || 0) + 1;
        return '<li class="ls-satir" tabindex="0" data-ac="' + o.id + '" data-sekme="' + sk.join(' ') + '" data-urun="' + L.esc(u) + '" data-ara="' + L.esc([o.siparis_no, o.musteri_adi, u, o.onaylayan].join(' ')) + '">' +
          '<span class="ls-a"><b>' + L.esc(o.musteri_adi || '—') + '</b><small class="ls-no">' + L.esc(o.siparis_no || '') + '</small></span>' +
          '<span class="ls-k">' + L.esc(u || '—') + '</span>' +
          '<span class="ls-k ls-m-gizle">' + L.esc(o.onaylayan || '—') + '</span>' +
          '<span class="ls-k">' + L.esc(L.tarih(o.gonderilme, true)) + '</span>' +
          '<span class="ls-eylem"><button type="button" class="dg dg--kucuk dg--sade" data-geri="' + o.id + '" title="Siparişi aktif listeye (Hazırlanıyor) geri al">↩ Geri al</button></span></li>';
      }).join('');
      var secili = urunSec.value; urunSec.length = 1;
      Object.keys(urunler).sort(function (a, b) { return a.localeCompare(b, 'tr'); }).forEach(function (u) { var o = document.createElement('option'); o.value = u; o.textContent = u + ' (' + urunler[u] + ')'; urunSec.appendChild(o); });
      urunSec.value = secili;
      document.getElementById('gn-ozet').innerHTML =
        '<div class="ls-kart"><b>' + veri.length + '</b><span>Toplam gönderilen</span></div>' +
        '<div class="ls-kart ls-kart--tamam"><b>' + s.bugun + '</b><span>Bugün</span></div>' +
        '<div class="ls-kart"><b>' + s.hafta + '</b><span>Son 7 gün</span></div>' +
        '<div class="ls-kart"><b>' + s.ay + '</b><span>Son 30 gün</span></div>';
      document.getElementById('gn-yuk').hidden = true;
      f.uygula();
    }
    function yukle() {
      return L.api('GET', API).then(function (d) { veri = Array.isArray(d) ? d : []; ciz(); })
        .catch(function (e) { document.getElementById('gn-yuk').textContent = e.message; });
    }
    function geriAl(id) {
      var o = bul(id); if (!o) return;
      if (!L.onayla((o.siparis_no || '') + ' numaralı sipariş aktif listeye (Hazırlanıyor) geri alınsın mı?')) return;
      L.api('PUT', API, { id: +id }).then(function () { L.panel.kapat(); L.bildir('Sipariş aktif listeye geri alındı.'); yukle(); })
        .catch(function (e) { L.bildir(e.message, true); });
    }
    liste.addEventListener('click', function (e) { var b = e.target.closest('[data-geri]'); if (b) geriAl(b.getAttribute('data-geri')); });
    var ONC = { normal: 'Normal', oncelikli: 'Öncelikli', acil: 'Acil', cok_acil: 'Çok acil' };
    L.satirAc(liste, function (id) {
      var o = bul(id); if (!o) return;
      var adim = o.adimlar && typeof o.adimlar === 'object' ? Object.keys(o.adimlar).filter(function (k) { return o.adimlar[k]; }).length : 0;
      var b = function (baslik, metin) { return metin && String(metin).trim() ? '<div class="lp-b"><h3>' + baslik + '</h3><p class="lp-metin">' + L.esc(metin) + '</p></div>' : ''; };
      L.panel.ac(L.panel.ust(o.musteri_adi || 'Sipariş', '<span class="ls-no">' + L.esc(o.siparis_no || '') + '</span>') +
        '<dl class="lp-dl"><dt>Ürün</dt><dd>' + L.esc(o.urun_tipi || '—') + '</dd><dt>Gönderim</dt><dd>' + L.esc(L.tarih(o.gonderilme, true)) + '</dd>' +
        '<dt>Onaylayan</dt><dd>' + L.esc(o.onaylayan || '—') + '</dd><dt>Öncelik</dt><dd>' + L.esc(ONC[o.oncelik] || o.oncelik || '—') + '</dd>' +
        '<dt>Tamamlanan adım</dt><dd>' + adim + '</dd></dl>' +
        b('Detaylar', o.detaylar) + b('Notlar', o.notlar) + b('Uyarı notu', o.uyari_notu) +
        '<div class="lp-alt"><button type="button" class="dg" data-lp-kapat>Kapat</button><button type="button" class="dg" data-lp-geri>↩ Aktif listeye geri al</button></div>',
        function (k) { k.querySelector('[data-lp-geri]').addEventListener('click', function () { geriAl(o.id); }); });
    });
    yukle();
  })();
  </script>
<?php ky_ui_bitir('siparisler');
