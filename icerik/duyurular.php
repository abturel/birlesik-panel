<?php
// Duyurular (yeni tasarim, 16.12.2026). Veri ve isleyis degismedi: modules/atolye/api/duyurular.php
// (GET liste; POST yeni; PUT duzenle / aktif; DELETE sil). Aktif duyuru atolye ekraninda (monitor) popup olarak gorunur.
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';
$v = static fn(string $f): string => '?v=' . (int)@filemtime(__DIR__ . '/assets/ui/' . $f);
$app = static fn(string $p): string => ky_e(ky_app_url($p));

ky_ui_baslat('Duyurular', 'personel', ['alt_aktif' => 'duyurular']);
?>
  <link rel="stylesheet" href="<?= $app('assets/ui/liste.css') . $v('liste.css') ?>">
  <style>.dy-liste, .dy-baslik { --sut: minmax(0, 1.8fr) 110px 150px 90px 170px; }</style>
  <header class="ust">
    <div><h1>Duyurular</h1><p>Aktif duyurular atölye ekranında açılır pencere olarak görünür</p></div>
    <span class="bosluk"></span>
    <button type="button" class="dg dg--ana" id="dy-yeni"><?= ky_ui_ikon('arti') ?>Yeni duyuru</button>
  </header>

  <div class="ls-ozet" id="dy-ozet" aria-live="polite"></div>

  <div class="ls-arac">
    <div class="sekme" role="tablist" aria-label="Durum" id="dy-sekme">
      <button type="button" role="tab" data-sekme="" class="on" aria-selected="true">Tümü</button>
      <button type="button" role="tab" data-sekme="aktif" aria-selected="false">Aktif</button>
      <button type="button" role="tab" data-sekme="pasif" aria-selected="false">Pasif</button>
    </div>
    <label class="ls-ara"><?= ky_ui_ikon('ara') ?><input type="search" id="dy-ara" placeholder="Başlık, metin…" aria-label="Duyurularda ara"></label>
  </div>

  <div class="ls-baslik dy-baslik" aria-hidden="true"><span>Duyuru</span><span>Durum</span><span>Tarih</span><span>Süre</span><span></span></div>
  <ol class="ls-liste dy-liste" id="dy-liste"></ol>
  <p class="ls-yukleniyor" id="dy-yuk">Yükleniyor…</p>
  <p class="ls-bos" id="dy-bos" hidden>Duyuru yok.</p>

  <script src="<?= $app('assets/ui/liste.js') . $v('liste.js') ?>"></script>
  <script>
  (function () {
    'use strict';
    var L = window.KyListe, API = <?= json_encode(ky_app_url('modules/atolye/api/duyurular.php')) ?>, veri = [];
    var liste = document.getElementById('dy-liste');
    var f = L.filtre({ liste: liste, ara: document.getElementById('dy-ara'), sekmeler: document.getElementById('dy-sekme'), bos: document.getElementById('dy-bos') });
    function bul(id) { return veri.find(function (x) { return String(x.id) === String(id); }); }
    function ciz() {
      var aktif = 0;
      liste.innerHTML = veri.map(function (d) {
        var a = +d.aktif === 1; if (a) aktif++;
        return '<li class="ls-satir' + (a ? '' : ' ls--soluk') + '" tabindex="0" data-ac="' + d.id + '" data-sekme="' + (a ? 'aktif' : 'pasif') + '" data-ara="' + L.esc(d.baslik + ' ' + d.icerik) + '">' +
          '<span class="ls-a"><b>' + L.esc(d.baslik) + '</b><small>' + L.esc(d.icerik) + '</small></span>' +
          '<span class="ls-k"><span class="cip' + (a ? ' cip--tamam' : '') + '">' + (a ? 'Aktif' : 'Pasif') + '</span></span>' +
          '<span class="ls-k">' + L.esc(L.tarih(d.olusturma, true)) + '</span>' +
          '<span class="ls-k ls-m-gizle">' + (+d.popup_sure || 8) + ' sn</span>' +
          '<span class="ls-eylem"><button type="button" class="dg dg--kucuk dg--sade" data-aktif="' + d.id + '">' + (a ? 'Pasif yap' : 'Aktif yap') + '</button><button type="button" class="dg dg--kucuk dg--sade" data-duzenle="' + d.id + '">Düzenle</button></span></li>';
      }).join('');
      document.getElementById('dy-ozet').innerHTML = '<div class="ls-kart"><b>' + veri.length + '</b><span>Duyuru</span></div>' +
        '<div class="ls-kart ls-kart--tamam"><b>' + aktif + '</b><span>Aktif</span></div><div class="ls-kart"><b>' + (veri.length - aktif) + '</b><span>Pasif</span></div>';
      document.getElementById('dy-yuk').hidden = true;
      f.uygula();
    }
    function yukle() {
      return L.api('GET', API).then(function (d) { veri = Array.isArray(d) ? d : []; ciz(); })
        .catch(function (e) { document.getElementById('dy-yuk').textContent = e.message; });
    }
    function aktifDegis(id) {
      var d = bul(id); if (!d) return;
      L.api('PUT', API, { id: +id, aktif: +d.aktif === 1 ? 0 : 1 }).then(function () { L.panel.kapat(); L.bildir(+d.aktif === 1 ? 'Duyuru pasif yapıldı.' : 'Duyuru aktif yapıldı.'); yukle(); })
        .catch(function (e) { L.bildir(e.message, true); });
    }
    function sil(id) {
      var d = bul(id); if (!d || !L.onayla('“' + d.baslik + '” duyurusu silinsin mi?')) return;
      L.api('DELETE', API + '?id=' + encodeURIComponent(id)).then(function () { L.panel.kapat(); L.bildir('Duyuru silindi.'); yukle(); })
        .catch(function (e) { L.bildir(e.message, true); });
    }
    function form(d) {
      L.panel.ac(L.panel.ust(d ? 'Duyuruyu düzenle' : 'Yeni duyuru', d ? L.esc(L.tarih(d.olusturma, true)) + ' · ' + L.esc(d.olusturan || '') : 'Yayınlanınca atölye ekranında görünür') +
        '<form class="lp-form" id="dy-form"><label>Başlık<input name="baslik" maxlength="200" required value="' + L.esc(d ? d.baslik : '') + '"></label>' +
        '<label>Metin<textarea name="icerik" rows="6" required>' + L.esc(d ? d.icerik : '') + '</textarea></label>' +
        '<label>Ekranda kalma süresi (sn)<input name="popup_sure" type="number" min="3" max="60" value="' + (d ? (+d.popup_sure || 8) : 8) + '"></label>' +
        '<p class="lp-hata" data-hata hidden></p></form>' +
        '<div class="lp-alt">' + (d ? '<button type="button" class="dg" data-lp-sil>Sil</button><button type="button" class="dg" data-lp-aktif>' + (+d.aktif === 1 ? 'Pasif yap' : 'Aktif yap') + '</button>' : '<button type="button" class="dg" data-lp-kapat>Vazgeç</button>') +
        '<button type="submit" form="dy-form" class="dg dg--ana">' + (d ? 'Kaydet' : 'Yayınla') + '</button></div>',
        function (k) {
          var fm = k.querySelector('#dy-form');
          if (d) { k.querySelector('[data-lp-sil]').addEventListener('click', function () { sil(d.id); }); k.querySelector('[data-lp-aktif]').addEventListener('click', function () { aktifDegis(d.id); }); }
          fm.addEventListener('submit', function (e) {
            e.preventDefault();
            var b = fm.baslik.value.trim(), ic = fm.icerik.value.trim(), s = parseInt(fm.popup_sure.value, 10) || 8, h = k.querySelector('[data-hata]');
            if (!b || !ic) { h.textContent = 'Başlık ve metin zorunlu.'; h.hidden = false; return; }
            var veri = { baslik: b, icerik: ic, popup_sure: s }; if (d) veri.id = +d.id;
            L.api(d ? 'PUT' : 'POST', API, veri).then(function () { L.panel.kapat(); L.bildir(d ? 'Duyuru güncellendi.' : 'Duyuru yayınlandı.'); yukle(); })
              .catch(function (x) { h.textContent = x.message; h.hidden = false; });
          });
          fm.baslik.focus();
        });
    }
    document.getElementById('dy-yeni').addEventListener('click', function () { form(null); });
    liste.addEventListener('click', function (e) {
      var a = e.target.closest('[data-aktif]'), dz = e.target.closest('[data-duzenle]');
      if (a) aktifDegis(a.getAttribute('data-aktif')); if (dz) form(bul(dz.getAttribute('data-duzenle')));
    });
    L.satirAc(liste, function (id) { form(bul(id)); });
    yukle();
  })();
  </script>
<?php ky_ui_bitir('personel');
