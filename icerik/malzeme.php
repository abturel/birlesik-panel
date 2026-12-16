<?php
// Malzeme eksikleri (yeni tasarim, 16.12.2026). Veri ve isleyis degismedi: modules/atolye/api/malzeme_notlari.php (GET/POST/DELETE).
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';
$v = static fn(string $f): string => '?v=' . (int)@filemtime(__DIR__ . '/assets/ui/' . $f);
$app = static fn(string $p): string => ky_e(ky_app_url($p));

ky_ui_baslat('Malzeme eksikleri', 'personel', ['alt_aktif' => 'malzeme']);
?>
  <link rel="stylesheet" href="<?= $app('assets/ui/liste.css') . $v('liste.css') ?>">
  <style>.ml-liste, .ml-baslik { --sut: minmax(0, 1fr) 160px 150px 90px; }</style>
  <header class="ust">
    <div><h1>Malzeme eksikleri</h1><p id="ml-alt">Atölyede biten / alınacak malzemeler</p></div>
  </header>

  <div class="ls-ozet" id="ml-ozet" aria-live="polite"></div>

  <form class="ls-form" id="ml-form" autocomplete="off">
    <label>Yeni eksik malzeme<input id="ml-not" maxlength="1000" placeholder="Örn. 2 top gold kurdele, 50 adet cam kutu" required></label>
    <button class="dg dg--ana" type="submit"><?= ky_ui_ikon('arti') ?>Ekle</button>
  </form>

  <div class="ls-arac">
    <div class="sekme" role="tablist" aria-label="Zaman" id="ml-sekme">
      <button type="button" role="tab" data-sekme="" class="on" aria-selected="true">Tümü</button>
      <button type="button" role="tab" data-sekme="bugun" aria-selected="false">Bugün</button>
      <button type="button" role="tab" data-sekme="hafta" aria-selected="false">Son 7 gün</button>
    </div>
    <label class="ls-ara"><?= ky_ui_ikon('ara') ?><input type="search" id="ml-ara" placeholder="Malzeme, ekleyen…" aria-label="Malzeme eksiklerinde ara"></label>
  </div>

  <div class="ls-baslik ml-baslik" aria-hidden="true"><span>Malzeme</span><span>Ekleyen</span><span>Tarih</span><span></span></div>
  <ol class="ls-liste ml-liste" id="ml-liste"></ol>
  <p class="ls-yukleniyor" id="ml-yuk">Yükleniyor…</p>
  <p class="ls-bos" id="ml-bos" hidden>Eksik malzeme notu yok.</p>

  <script src="<?= $app('assets/ui/liste.js') . $v('liste.js') ?>"></script>
  <script>
  (function () {
    'use strict';
    var L = window.KyListe, API = <?= json_encode(ky_app_url('modules/atolye/api/malzeme_notlari.php')) ?>, veri = [];
    var liste = document.getElementById('ml-liste');
    var f = L.filtre({ liste: liste, ara: document.getElementById('ml-ara'), sekmeler: document.getElementById('ml-sekme'), bos: document.getElementById('ml-bos') });

    function ciz() {
      var bugun = 0, hafta = 0;
      liste.innerHTML = veri.map(function (n) {
        var g = L.gunFark(n.olusturma_tarihi), sk = [];
        if (g === 0) { sk.push('bugun'); bugun++; }
        if (g !== null && g >= -6) { sk.push('hafta'); hafta++; }
        return '<li class="ls-satir" tabindex="0" data-ac="' + n.id + '" data-sekme="' + sk.join(' ') + '" data-ara="' + L.esc(n.not_metni + ' ' + (n.ekleyen_kullanici || '')) + '">' +
          '<span class="ls-a"><b title="' + L.esc(n.not_metni) + '">' + L.esc(n.not_metni) + '</b></span>' +
          '<span class="ls-k">' + L.esc(n.ekleyen_kullanici || '—') + '</span>' +
          '<span class="ls-k">' + L.esc(L.tarih(n.olusturma_tarihi, true)) + '</span>' +
          '<span class="ls-eylem"><button type="button" class="dg dg--kucuk dg--sade" data-sil="' + n.id + '">Sil</button></span></li>';
      }).join('');
      document.getElementById('ml-ozet').innerHTML =
        '<div class="ls-kart"><b>' + veri.length + '</b><span>Açık not</span></div>' +
        '<div class="ls-kart"><b>' + bugun + '</b><span>Bugün eklenen</span></div>' +
        '<div class="ls-kart"><b>' + hafta + '</b><span>Son 7 gün</span></div>';
      document.getElementById('ml-yuk').hidden = true;
      f.uygula();
    }
    function yukle() {
      return L.api('GET', API + '?limit=200').then(function (d) { veri = Array.isArray(d) ? d : []; ciz(); })
        .catch(function (e) { document.getElementById('ml-yuk').textContent = e.message; });
    }
    function sil(id) {
      var n = veri.find(function (x) { return String(x.id) === String(id); });
      if (!n || !L.onayla('“' + n.not_metni + '” silinsin mi?')) return;
      L.api('DELETE', API + '?id=' + encodeURIComponent(id)).then(function () { L.panel.kapat(); L.bildir('Malzeme notu silindi.'); yukle(); })
        .catch(function (e) { L.bildir(e.message, true); });
    }
    document.getElementById('ml-form').addEventListener('submit', function (e) {
      e.preventDefault();
      var i = document.getElementById('ml-not'), t = i.value.trim(); if (!t) return;
      var b = e.submitter; if (b) b.disabled = true;
      L.api('POST', API, { not_metni: t }).then(function () { i.value = ''; L.bildir('Malzeme notu eklendi.'); return yukle(); })
        .catch(function (x) { L.bildir(x.message, true); }).then(function () { if (b) b.disabled = false; });
    });
    liste.addEventListener('click', function (e) { var b = e.target.closest('[data-sil]'); if (b) sil(b.getAttribute('data-sil')); });
    L.satirAc(liste, function (id) {
      var n = veri.find(function (x) { return String(x.id) === String(id); }); if (!n) return;
      L.panel.ac(L.panel.ust('Eksik malzeme', L.esc(L.tarih(n.olusturma_tarihi, true))) +
        '<p class="lp-metin">' + L.esc(n.not_metni) + '</p>' +
        '<dl class="lp-dl"><dt>Ekleyen</dt><dd>' + L.esc(n.ekleyen_kullanici || '—') + '</dd><dt>Tarih</dt><dd>' + L.esc(L.tarih(n.olusturma_tarihi, true)) + '</dd></dl>' +
        '<div class="lp-alt"><button type="button" class="dg" data-lp-kapat>Kapat</button><button type="button" class="dg" data-lp-sil>Alındı · sil</button></div>',
        function (k) { k.querySelector('[data-lp-sil]').addEventListener('click', function () { sil(n.id); }); });
    });
    yukle();
  })();
  </script>
<?php ky_ui_bitir('personel');
