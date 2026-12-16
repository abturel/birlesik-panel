<?php
// Degisiklik gecmisi (yeni tasarim, 16.12.2026). Yalniz okuma: modules/atolye/api/rapor.php?tip=gecmis&bas&bit (en fazla 500 kayit).
// Not: klasik sekme api/siparis_gecmis.php'yi siparis kimligi olmadan cagiriyordu ve hep bos donuyordu.
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';
$v = static fn(string $f): string => '?v=' . (int)@filemtime(__DIR__ . '/assets/ui/' . $f);
$app = static fn(string $p): string => ky_e(ky_app_url($p));

ky_ui_baslat('Değişiklik geçmişi', 'siparisler', ['alt_aktif' => 'gecmis']);
?>
  <link rel="stylesheet" href="<?= $app('assets/ui/liste.css') . $v('liste.css') ?>">
  <style>
    .gc-liste, .gc-baslik { --sut: 130px minmax(0, 1.2fr) 150px minmax(0, 1.6fr) 110px; }
    .gc-deg { display: flex; gap: 6px; align-items: baseline; min-width: 0; }
    .gc-deg s { color: var(--soluk); text-decoration-color: var(--cizgi-2); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 45%; }
    .gc-deg span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .gc-tarih { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
    .gc-tarih label { font-size: var(--fs-xs); font-weight: 600; color: var(--soluk); display: flex; gap: 6px; align-items: center; }
  </style>
  <header class="ust">
    <div><h1>Değişiklik geçmişi</h1><p>Siparişlerde kim, neyi, ne zaman değiştirdi</p></div>
  </header>

  <div class="ls-ozet" id="gc-ozet" aria-live="polite"></div>

  <div class="ls-arac">
    <div class="sekme" role="tablist" aria-label="Dönem" id="gc-donem">
      <button type="button" role="tab" data-gun="0" aria-selected="false">Bugün</button>
      <button type="button" role="tab" data-gun="6" class="on" aria-selected="true">Son 7 gün</button>
      <button type="button" role="tab" data-gun="29" aria-selected="false">Son 30 gün</button>
    </div>
    <div class="gc-tarih"><label>Başlangıç<input type="date" class="ls-filtre" id="gc-bas"></label><label>Bitiş<input type="date" class="ls-filtre" id="gc-bit"></label></div>
    <select class="ls-filtre" id="gc-kim" aria-label="Kişi"><option value="">Tüm kişiler</option></select>
    <select class="ls-filtre" id="gc-alan" aria-label="Alan"><option value="">Tüm alanlar</option></select>
    <label class="ls-ara"><?= ky_ui_ikon('ara') ?><input type="search" id="gc-ara" placeholder="Sipariş no, çift, değer…" aria-label="Geçmişte ara"></label>
  </div>
  <p class="ls-durum" id="gc-say" role="status" aria-live="polite"></p>

  <div class="ls-baslik gc-baslik" aria-hidden="true"><span>Tarih</span><span>Sipariş</span><span>Alan</span><span>Değişiklik</span><span>Kim</span></div>
  <ol class="ls-liste gc-liste" id="gc-liste"></ol>
  <p class="ls-yukleniyor" id="gc-yuk">Yükleniyor…</p>
  <p class="ls-bos" id="gc-bos" hidden>Bu aralıkta kayıt yok.</p>

  <script src="<?= $app('assets/ui/liste.js') . $v('liste.js') ?>"></script>
  <script>
  (function () {
    'use strict';
    var L = window.KyListe, API = <?= json_encode(ky_app_url('modules/atolye/api/rapor.php')) ?>, veri = [];
    var liste = document.getElementById('gc-liste'), kim = document.getElementById('gc-kim'), alan = document.getElementById('gc-alan');
    var bas = document.getElementById('gc-bas'), bit = document.getElementById('gc-bit');
    var f = L.filtre({ liste: liste, ara: document.getElementById('gc-ara'), bos: document.getElementById('gc-bos'),
      secimler: [{ el: kim, alan: 'kim' }, { el: alan, alan: 'alan' }], sayac: function (n) { document.getElementById('gc-say').textContent = n + ' kayıt gösteriliyor' + (veri.length >= 500 ? ' (en yeni 500 kayıt; aralığı daraltın)' : ''); } });
    function ymd(d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
    function aralik(gun) { var b = new Date(); bit.value = ymd(b); b.setDate(b.getDate() - gun); bas.value = ymd(b); }
    function secenek(sel, sayac) {
      var v = sel.value; sel.length = 1;
      Object.keys(sayac).sort(function (a, b) { return a.localeCompare(b, 'tr'); }).forEach(function (k) { var o = document.createElement('option'); o.value = k; o.textContent = k + ' (' + sayac[k] + ')'; sel.appendChild(o); });
      sel.value = v;
    }
    function ciz() {
      var kimS = {}, alanS = {}, sip = {};
      liste.innerHTML = veri.map(function (g, i) {
        var k = g.kullanici_adi || '—', a = g.degisen_alan || '—';
        kimS[k] = (kimS[k] || 0) + 1; alanS[a] = (alanS[a] || 0) + 1; sip[g.siparis_id] = 1;
        return '<li class="ls-satir" tabindex="0" data-ac="' + i + '" data-kim="' + L.esc(k) + '" data-alan="' + L.esc(a) + '" data-ara="' + L.esc([g.siparis_no, g.musteri_adi, a, g.eski_deger, g.yeni_deger, k].join(' ')) + '">' +
          '<span class="ls-k">' + L.esc(L.tarih(g.tarih, true)) + '</span>' +
          '<span class="ls-a"><b>' + L.esc(g.musteri_adi || 'Silinmiş / gönderilmiş sipariş') + '</b><small class="ls-no">' + L.esc(g.siparis_no || ('#' + g.siparis_id)) + '</small></span>' +
          '<span class="ls-k">' + L.esc(a) + '</span>' +
          '<span class="ls-k gc-deg">' + (g.eski_deger ? '<s>' + L.esc(g.eski_deger) + '</s>→' : '') + '<span>' + L.esc(g.yeni_deger || '—') + '</span></span>' +
          '<span class="ls-k">' + L.esc(k) + '</span></li>';
      }).join('');
      secenek(kim, kimS); secenek(alan, alanS);
      var enKim = Object.keys(kimS).sort(function (a, b) { return kimS[b] - kimS[a]; })[0], enAlan = Object.keys(alanS).sort(function (a, b) { return alanS[b] - alanS[a]; })[0];
      document.getElementById('gc-ozet').innerHTML =
        '<div class="ls-kart"><b>' + veri.length + '</b><span>Değişiklik</span></div>' +
        '<div class="ls-kart"><b>' + Object.keys(sip).length + '</b><span>Sipariş</span></div>' +
        '<div class="ls-kart"><b>' + L.esc(enKim || '—') + '</b><span>En çok değiştiren</span></div>' +
        '<div class="ls-kart"><b>' + L.esc(enAlan || '—') + '</b><span>En çok değişen alan</span></div>';
      document.getElementById('gc-yuk').hidden = true;
      f.uygula();
    }
    function yukle() {
      document.getElementById('gc-yuk').hidden = false; document.getElementById('gc-yuk').textContent = 'Yükleniyor…';
      return L.api('GET', API + '?tip=gecmis&bas=' + encodeURIComponent(bas.value) + '&bit=' + encodeURIComponent(bit.value))
        .then(function (d) { veri = Array.isArray(d) ? d : []; ciz(); })
        .catch(function (e) { document.getElementById('gc-yuk').textContent = e.message; });
    }
    document.getElementById('gc-donem').addEventListener('click', function (e) {
      var b = e.target.closest('[data-gun]'); if (!b) return;
      this.querySelectorAll('[data-gun]').forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
      aralik(+b.getAttribute('data-gun')); yukle();
    });
    [bas, bit].forEach(function (i) { i.addEventListener('change', function () { document.querySelectorAll('#gc-donem [data-gun]').forEach(function (x) { x.classList.remove('on'); x.setAttribute('aria-selected', 'false'); }); if (bas.value && bit.value) yukle(); }); });
    L.satirAc(liste, function (i) {
      var g = veri[+i]; if (!g) return;
      L.panel.ac(L.panel.ust(g.musteri_adi || 'Sipariş', '<span class="ls-no">' + L.esc(g.siparis_no || ('#' + g.siparis_id)) + '</span>') +
        '<dl class="lp-dl"><dt>Tarih</dt><dd>' + L.esc(L.tarih(g.tarih, true)) + '</dd><dt>Kim</dt><dd>' + L.esc(g.kullanici_adi || '—') + '</dd><dt>Alan</dt><dd>' + L.esc(g.degisen_alan || '—') + '</dd></dl>' +
        '<div class="lp-b"><h3>Eski değer</h3><p class="lp-metin">' + (g.eski_deger ? L.esc(g.eski_deger) : '<span class="ls--soluk">—</span>') + '</p></div>' +
        '<div class="lp-b"><h3>Yeni değer</h3><p class="lp-metin">' + (g.yeni_deger ? L.esc(g.yeni_deger) : '<span class="ls--soluk">—</span>') + '</p></div>' +
        '<div class="lp-alt"><button type="button" class="dg" data-lp-kapat>Kapat</button></div>');
    });
    aralik(6); yukle();
  })();
  </script>
<?php ky_ui_bitir('siparisler');
