<?php
// Emanetler (yeni tasarim, 16.12.2026). Veri ve isleyis degismedi: modules/atolye/api/emanetler.php (GET/POST/PUT/DELETE).
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';
$v = static fn(string $f): string => '?v=' . (int)@filemtime(__DIR__ . '/assets/ui/' . $f);
$app = static fn(string $p): string => ky_e(ky_app_url($p));

ky_ui_baslat('Emanetler', 'personel', ['alt_aktif' => 'emanet']);
?>
  <link rel="stylesheet" href="<?= $app('assets/ui/liste.css') . $v('liste.css') ?>">
  <style>
    .em-liste, .em-baslik { --sut: minmax(0, 1fr) 170px 90px 150px 130px 130px; }
    .em-kapali { opacity: .65; }
    .em-fcari { min-height: 40px; max-width: 220px; padding: 0 12px; border: 1px solid var(--cizgi-2); border-radius: 999px; background: var(--yuzey); font: inherit; font-size: var(--fs-sm); color: var(--yazi); }
    @media (max-width: 760px) { .em-fcari { max-width: none; flex: 1 1 100%; min-height: 44px; } }
    .em-ayrac { grid-column: 1 / -1; }
    @media (max-width: 760px) { .em-yeni-cari { flex-direction: column; align-items: stretch; } }
  </style>
  <header class="ust">
    <div><h1>Emanetler</h1><p id="em-alt">Dükkânlara verilen ve alınan emanetler</p></div>
  </header>

  <div class="ls-ozet" id="em-ozet" aria-live="polite"></div>

  <form class="ls-form" id="em-form" autocomplete="off">
    <label>Yön
      <select id="em-tip"><option value="verdik">Verilen</option><option value="aldik">Alınan</option></select>
    </label>
    <label>Cari / dükkân
      <select id="em-cari" required><option value="">Seç</option></select>
    </label>
    <label>Ne alındı / verildi?<input id="em-malzeme" maxlength="500" required placeholder="Örn. 3 adet cam fanus"></label>
    <label>Alan ismi<input id="em-kisi" maxlength="200" required placeholder="Kim aldı / verdi"></label>
    <button class="dg dg--ana" type="submit"><?= ky_ui_ikon('arti') ?>Kaydet</button>
  </form>
  <form class="ls-form em-yeni-cari" id="em-cari-form" autocomplete="off">
    <label>Yeni cari / dükkân aç<input id="em-yeni-cari" maxlength="200" placeholder="Örn. A Dükkanı, Balme, Pleksi Ustası"></label>
    <button class="dg" type="submit">Cari aç</button>
  </form>

  <div class="ls-arac">
    <div class="sekme" role="tablist" aria-label="Durum" id="em-sekme">
      <button type="button" role="tab" data-sekme="acik" class="on" aria-selected="true">Açık</button>
      <button type="button" role="tab" data-sekme="kapandi" aria-selected="false">Kapalı</button>
      <button type="button" role="tab" data-sekme="" aria-selected="false">Tümü</button>
    </div>
    <select id="em-fcari" class="em-fcari" aria-label="Cariye göre süz"><option value="">Tüm cariler</option></select>
    <label class="ls-ara"><?= ky_ui_ikon('ara') ?><input type="search" id="em-ara" placeholder="Malzeme, kişi, cari…" aria-label="Emanetlerde ara"></label>
  </div>

  <div class="ls-baslik em-baslik" aria-hidden="true"><span>Malzeme</span><span>Cari</span><span>Yön</span><span>Alan kişi</span><span>Tarih</span><span></span></div>
  <ol class="ls-liste em-liste" id="em-liste"></ol>
  <p class="ls-yukleniyor" id="em-yuk">Yükleniyor…</p>
  <p class="ls-bos" id="em-bos" hidden>Bu görünümde emanet yok.</p>

  <script src="<?= $app('assets/ui/liste.js') . $v('liste.js') ?>"></script>
  <script>
  (function () {
    'use strict';
    var L = window.KyListe, API = <?= json_encode(ky_app_url('modules/atolye/api/emanetler.php')) ?>, veri = [], cariler = [];
    var liste = document.getElementById('em-liste'), fc = document.getElementById('em-fcari'), sc = document.getElementById('em-cari');
    var f = L.filtre({ liste: liste, ara: document.getElementById('em-ara'), sekmeler: document.getElementById('em-sekme'),
      secimler: [{ el: fc, alan: 'cari' }], bos: document.getElementById('em-bos'), ilkSekme: 'acik' });
    function tip(e) { return e.islem_tipi_norm === 'aldik' ? 'Alınan' : 'Verilen'; }
    function acik(e) { return (e.durum || 'acik') === 'acik'; }
    function bul(id) { return veri.find(function (x) { return String(x.id) === String(id); }); }

    function cariDoldur(secili) {
      var sec = secili !== undefined ? String(secili) : sc.value, fs = fc.value;
      sc.innerHTML = '<option value="">Seç</option>' + cariler.map(function (c) {
        return '<option value="' + L.esc(c.id) + '">' + L.esc(c.cari_adi) + (Number(c.acik_sayi) > 0 ? ' (' + L.esc(c.acik_sayi) + ')' : '') + '</option>'; }).join('');
      fc.innerHTML = '<option value="">Tüm cariler</option>' + cariler.map(function (c) {
        return '<option value="' + L.esc(c.id) + '">' + L.esc(c.cari_adi) + '</option>'; }).join('');
      sc.value = sec; fc.value = fs;
    }
    function ciz() {
      var ac = 0, kp = 0;
      liste.innerHTML = veri.map(function (e) {
        var a = acik(e); if (a) ac++; else kp++;
        var cari = e.cari_adi || e.cari_dukkan || '—';
        return '<li class="ls-satir' + (a ? '' : ' em-kapali') + '" tabindex="0" data-ac="' + L.esc(e.id) + '" data-sekme="' + (a ? 'acik' : 'kapandi') + '" data-cari="' + L.esc(e.cari_id || '') + '" data-ara="' + L.esc([e.malzeme, e.kisi_adi, cari, e.ekleyen_kullanici].join(' ')) + '">' +
          '<span class="ls-a"><b title="' + L.esc(e.malzeme) + '">' + L.esc(e.malzeme) + '</b></span>' +
          '<span class="ls-k">' + L.esc(cari) + '</span>' +
          '<span class="ls-k">' + tip(e) + '</span>' +
          '<span class="ls-k">' + L.esc(e.kisi_adi || '—') + '</span>' +
          '<span class="ls-k">' + L.esc(L.tarih(a ? e.olusturma_tarihi : e.kapanma_tarihi)) + (a ? '' : ' · kapandı') + '</span>' +
          '<span class="ls-eylem">' + (a ? '<button type="button" class="dg dg--kucuk" data-kapat="' + L.esc(e.id) + '">Teslim alındı</button>' : '') + '</span></li>';
      }).join('');
      document.getElementById('em-ozet').innerHTML =
        '<div class="ls-kart"><b>' + ac + '</b><span>Açık emanet</span></div>' +
        '<div class="ls-kart"><b>' + kp + '</b><span>Kapanan</span></div>' +
        '<div class="ls-kart"><b>' + cariler.length + '</b><span>Cari sayısı</span></div>';
      document.getElementById('em-yuk').hidden = true;
      f.uygula();
    }
    function yukle(secili) {
      return Promise.all([L.api('GET', API + '?mode=cariler'), L.api('GET', API + '?durum=tum&limit=300')]).then(function (r) {
        cariler = Array.isArray(r[0]) ? r[0] : []; veri = Array.isArray(r[1]) ? r[1] : [];
        cariDoldur(secili); ciz();
      }).catch(function (e) { document.getElementById('em-yuk').hidden = false; document.getElementById('em-yuk').textContent = e.message; });
    }
    function kapat(id) {
      var e = bul(id); if (!e || !L.onayla('“' + e.malzeme + '” teslim alındı olarak kapatılsın mı?')) return;
      L.api('PUT', API, { id: Number(id) }).then(function () { L.panel.kapat(); L.bildir('Emanet kapandı.'); yukle(); })
        .catch(function (x) { L.bildir(x.message, true); });
    }
    function sil(id) {
      var e = bul(id); if (!e || !L.onayla('“' + e.malzeme + '” emanet kaydı silinsin mi?')) return;
      L.api('DELETE', API + '?id=' + encodeURIComponent(id)).then(function () { L.panel.kapat(); L.bildir('Emanet kaydı silindi.'); yukle(); })
        .catch(function (x) { L.bildir(x.message, true); });
    }
    document.getElementById('em-form').addEventListener('submit', function (ev) {
      ev.preventDefault();
      var cid = sc.value, m = document.getElementById('em-malzeme'), k = document.getElementById('em-kisi');
      if (!cid || !m.value.trim() || !k.value.trim()) { L.bildir('Cari, malzeme ve alan ismi zorunlu.', true); return; }
      var b = ev.submitter; if (b) b.disabled = true;
      L.api('POST', API, { islem_tipi: document.getElementById('em-tip').value, cari_id: parseInt(cid, 10), malzeme: m.value.trim(), kisi_adi: k.value.trim() })
        .then(function () { m.value = ''; k.value = ''; L.bildir('Emanet kaydı eklendi.'); return yukle(cid); })
        .catch(function (x) { L.bildir(x.message, true); }).then(function () { if (b) b.disabled = false; });
    });
    document.getElementById('em-cari-form').addEventListener('submit', function (ev) {
      ev.preventDefault();
      var i = document.getElementById('em-yeni-cari'), ad = i.value.trim();
      if (!ad) { L.bildir('Cari / dükkân adı yaz.', true); return; }
      L.api('POST', API, { mode: 'cari', cari_adi: ad }).then(function (r) { i.value = ''; L.bildir('Cari açıldı.'); return yukle(r.id); })
        .catch(function (x) { L.bildir(x.message, true); });
    });
    liste.addEventListener('click', function (ev) { var b = ev.target.closest('[data-kapat]'); if (b) kapat(b.getAttribute('data-kapat')); });
    L.satirAc(liste, function (id) {
      var e = bul(id); if (!e) return;
      var a = acik(e);
      L.panel.ac(L.panel.ust('Emanet', L.esc(a ? 'Açık' : 'Kapandı')) +
        '<p class="lp-metin">' + L.esc(e.malzeme) + '</p>' +
        '<dl class="lp-dl"><dt>Cari / dükkân</dt><dd>' + L.esc(e.cari_adi || e.cari_dukkan || '—') + '</dd>' +
        '<dt>Yön</dt><dd>' + tip(e) + '</dd>' +
        '<dt>Alan kişi</dt><dd>' + L.esc(e.kisi_adi || '—') + '</dd>' +
        '<dt>Kaydeden</dt><dd>' + L.esc(e.ekleyen_kullanici || '—') + '</dd>' +
        '<dt>Tarih</dt><dd>' + L.esc(L.tarih(e.olusturma_tarihi, true)) + '</dd>' +
        (a ? '' : '<dt>Kapanış</dt><dd>' + L.esc(L.tarih(e.kapanma_tarihi, true)) + '</dd><dt>Kapatan</dt><dd>' + L.esc(e.kapatan_kullanici || '—') + '</dd>') + '</dl>' +
        '<div class="lp-alt"><button type="button" class="dg" data-lp-kapat>Kapat</button>' +
        (a ? '<button type="button" class="dg dg--ana" data-lp-kapatma>Teslim alındı</button>' : '') +
        '<button type="button" class="dg" data-lp-sil>Sil</button></div>',
        function (k) {
          var kb = k.querySelector('[data-lp-kapatma]'); if (kb) kb.addEventListener('click', function () { kapat(e.id); });
          k.querySelector('[data-lp-sil]').addEventListener('click', function () { sil(e.id); });
        });
    });
    yukle();
  })();
  </script>
<?php ky_ui_bitir('personel');
