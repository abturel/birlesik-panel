<?php
// Raporlar (yeni tasarim, 16.12.2026). Yalniz okuma, ayni uclar: modules/atolye/api/rapor.php (genel, personel)
// ve api/istatistik.php (bugun, rapor&gun). Klasik ekrandaki kartlar + durum + personel + gunluk tablo; urun dagilimi de (genel uc zaten donduruyordu).
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';
$v = static fn(string $f): string => '?v=' . (int)@filemtime(__DIR__ . '/assets/ui/' . $f);
$app = static fn(string $p): string => ky_e(ky_app_url($p));

ky_ui_baslat('Raporlar', 'siparisler', ['alt_aktif' => 'rapor']);
?>
  <link rel="stylesheet" href="<?= $app('assets/ui/liste.css') . $v('liste.css') ?>">
  <style>.rp-liste, .rp-baslik { --sut: minmax(0, 1fr) 120px 120px 120px; } .rp-liste .ls-k--sag b { color: var(--yazi); } .ls-ozet { grid-template-columns: repeat(auto-fit, minmax(128px, 1fr)); }</style>
  <header class="ust">
    <div><h1>Raporlar</h1><p>Atölye üretim ve sipariş özeti</p></div>
  </header>

  <div class="ls-ozet" id="rp-ozet" aria-live="polite"><p class="ls-yukleniyor">Yükleniyor…</p></div>

  <div class="ls-iki">
    <section class="ls-kutu"><h2>Aşamaya göre siparişler</h2><div id="rp-durum"></div></section>
    <section class="ls-kutu"><h2>Ürüne göre siparişler</h2><div id="rp-urun"></div></section>
  </div>
  <div class="ls-iki">
    <section class="ls-kutu"><h2>Personel · tamamlanan aşama</h2><p class="hint" style="margin:0 0 6px;color:var(--soluk);font-size:var(--fs-xs)">Açık ve gönderilmiş siparişlerdeki tüm işaretli aşamalar</p><div id="rp-personel"></div></section>
    <section>
      <div class="ls-arac" style="margin-bottom:8px">
        <h2 style="font-size:var(--fs-md);margin-right:auto">Günlük üretim</h2>
        <div class="sekme" role="tablist" aria-label="Dönem" id="rp-gun">
          <button type="button" role="tab" data-gun="7" class="on" aria-selected="true">7 gün</button>
          <button type="button" role="tab" data-gun="30" aria-selected="false">30 gün</button>
          <button type="button" role="tab" data-gun="90" aria-selected="false">90 gün</button>
        </div>
      </div>
      <div class="ls-baslik rp-baslik" aria-hidden="true"><span>Gün</span><span style="text-align:right">Hazırlanan</span><span style="text-align:right">Kargolanan</span><span style="text-align:right">Toplam</span></div>
      <ol class="ls-liste rp-liste" id="rp-tablo"></ol>
      <p class="ls-bos" id="rp-tablo-bos" hidden>Bu dönemde kayıt yok.</p>
    </section>
  </div>

  <script src="<?= $app('assets/ui/liste.js') . $v('liste.js') ?>"></script>
  <script>
  (function () {
    'use strict';
    var L = window.KyListe, R = <?= json_encode(ky_app_url('modules/atolye/api/rapor.php')) ?>, I = <?= json_encode(ky_app_url('modules/atolye/api/istatistik.php')) ?>;
    function cubuklar(el, satirlar) {
      if (!satirlar.length) { el.innerHTML = '<p class="ls-bos">Veri yok.</p>'; return; }
      var mx = Math.max.apply(null, satirlar.map(function (s) { return s[1]; }).concat([1]));
      el.innerHTML = satirlar.map(function (s) {
        return '<div class="ls-cubuk"><span>' + L.esc(s[0]) + '</span><span class="ls-cubuk-iz" aria-hidden="true"><i style="width:' + Math.round(s[1] / mx * 100) + '%"></i></span><b>' + s[1] + '</b></div>';
      }).join('');
    }
    function kart(n, ad, sinif) { return '<div class="ls-kart' + (sinif ? ' ' + sinif : '') + '"><b>' + (n || 0) + '</b><span>' + ad + '</span></div>'; }
    Promise.all([L.api('GET', R + '?tip=genel'), L.api('GET', I + '?tip=bugun').catch(function () { return {}; }), L.api('GET', R + '?tip=personel').catch(function () { return []; })])
      .then(function (r) {
        var g = r[0] || {}, b = r[1] || {}, p = r[2] || [];
        document.getElementById('rp-ozet').innerHTML = kart(g.aktif, 'Kayıtlı sipariş (arşiv aşaması dahil)') + kart(g.acil, 'Acil / çok acil', 'ls-kart--bugun') + kart(g.oncelikli, 'Öncelikli') +
          kart(g.uyarili, 'Uyarı notlu') + kart(g.arsiv, 'Gönderilen (toplam)', 'ls-kart--tamam') + kart(b.hazirlanan, 'Bugün hazırlanan') + kart(b.kargolanan, 'Bugün kargolanan');
        cubuklar(document.getElementById('rp-durum'), (g.durumlar || []).map(function (d) { return [d.ad, +d.sayi || 0]; }));
        cubuklar(document.getElementById('rp-urun'), (g.urunler || []).map(function (d) { return [d.urun_tipi || 'Belirtilmemiş', +d.sayi || 0]; }));
        cubuklar(document.getElementById('rp-personel'), (Array.isArray(p) ? p : []).map(function (d) { return [d.kullanici, +d.asama_sayisi || 0]; }));
      }).catch(function (e) { document.getElementById('rp-ozet').innerHTML = '<p class="ls-bos">' + L.esc(e.message) + '</p>'; });

    function gunluk(gun) {
      L.api('GET', I + '?tip=rapor&gun=' + gun).then(function (rows) {
        rows = Array.isArray(rows) ? rows : [];
        var t = { h: 0, k: 0 };
        document.getElementById('rp-tablo').innerHTML = rows.map(function (r) {
          var h = +r.hazirlanan || 0, k = +r.kargolanan || 0, bugun = L.gunFark(r.tarih) === 0; t.h += h; t.k += k;
          return '<li class="ls-satir"><span class="ls-a"><b>' + (bugun ? 'Bugün · ' : '') + L.esc(new Date(r.tarih + 'T00:00:00').toLocaleDateString('tr-TR', { weekday: 'short', day: 'numeric', month: 'short' })) + '</b></span>' +
            '<span class="ls-k ls-k--sag">' + h + '</span><span class="ls-k ls-k--sag">' + k + '</span><span class="ls-k ls-k--sag"><b>' + (h + k) + '</b></span></li>';
        }).join('') + (rows.length ? '<li class="ls-satir"><span class="ls-a"><b>Toplam</b></span><span class="ls-k ls-k--sag"><b>' + t.h + '</b></span><span class="ls-k ls-k--sag"><b>' + t.k + '</b></span><span class="ls-k ls-k--sag"><b>' + (t.h + t.k) + '</b></span></li>' : '');
        document.getElementById('rp-tablo-bos').hidden = rows.length > 0;
      }).catch(function (e) { L.bildir(e.message, true); });
    }
    document.getElementById('rp-gun').addEventListener('click', function (e) {
      var b = e.target.closest('[data-gun]'); if (!b) return;
      this.querySelectorAll('[data-gun]').forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
      gunluk(+b.getAttribute('data-gun'));
    });
    gunluk(7);
  })();
  </script>
<?php ky_ui_bitir('siparisler');
