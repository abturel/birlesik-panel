<?php
// Kargoya verilenler (Ahmet 19.12.2026): Yurtici gonderisi acilan siparisler. Etiketi yeniden bas, Yurtici'de iptal (siparis listeye doner),
// teslim edilince Gonderilenlere tasi (mevcut arsiv akisi: modules/atolye/api/siparisler.php PUT gonder_onayli). Veri: kargo-api.php?api=liste.
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';
if (!ky_is_admin()) { http_response_code(403); exit('Yalnız yönetici.'); }
$v = static fn(string $f): string => '?v=' . (int)@filemtime(__DIR__ . '/assets/ui/' . $f);
$app = static fn(string $p): string => ky_e(ky_app_url($p));

ky_ui_baslat('Kargoya verilenler', 'kargo', ['alt_aktif' => 'kargoya-verilenler']);
?>
  <link rel="stylesheet" href="<?= $app('assets/ui/liste.css') . $v('liste.css') ?>">
  <link rel="stylesheet" href="<?= $app('assets/ui/kargo.css') . $v('kargo.css') ?>">
  <header class="ust">
    <div><h1>Kargoya verilenler</h1><p id="kv-alt">Yurtiçi gönderisi açılan siparişler</p></div>
    <div class="ls-ust-eylem"><a class="dg" href="<?= $app('ayarlar.php#kargo') ?>">Kargo ayarları</a></div>
  </header>

  <div class="ls-ozet" id="kv-ozet" aria-live="polite"></div>

  <div class="ls-arac">
    <div class="sekme" role="tablist" aria-label="Durum" id="kv-sekme">
      <button type="button" role="tab" data-sekme="aktif" class="on" aria-selected="true">Kargoda</button>
      <button type="button" role="tab" data-sekme="hata" aria-selected="false">Hatalı</button>
      <button type="button" role="tab" data-sekme="kapali" aria-selected="false">İptal / taşınan (30 gün)</button>
    </div>
    <label class="ls-ara"><?= ky_ui_ikon('ara') ?><input type="search" id="kv-ara" placeholder="Sipariş no, alıcı, kargo no, çift…" aria-label="Kargoya verilenlerde ara"></label>
  </div>
  <p class="ls-durum" id="kv-say" role="status" aria-live="polite"></p>

  <div class="ls-baslik kv-baslik" aria-hidden="true"><span></span><span>Kargo no</span><span>Sipariş / çift</span><span>Alıcı</span><span>Açılış</span><span></span></div>
  <ol class="ls-liste kv-liste" id="kv-liste"></ol>
  <p class="ls-yukleniyor" id="kv-yuk">Yükleniyor…</p>
  <p class="ls-bos" id="kv-bos" hidden>Bu görünümde gönderi yok.</p>

  <div class="kv-secim" id="kv-secim" hidden>
    <b id="kv-secim-say">0 seçili</b>
    <button type="button" class="dg dg--kucuk dg--ana" data-toplu="bas">Etiketleri bas</button>
    <button type="button" class="dg dg--kucuk" data-toplu="tasi" title="Teslim edilen siparişler Gönderilenler arşivine taşınır">Teslim edildi → Gönderilenler</button>
    <button type="button" class="dg dg--kucuk dg--sade" data-toplu="temizle">Seçimi temizle</button>
  </div>

  <script src="<?= $app('assets/ui/liste.js') . $v('liste.js') ?>"></script>
  <script>
  (function () {
    'use strict';
    var L = window.KyListe, esc = L.esc;
    var API = <?= json_encode(ky_app_url('kargo-api.php')) ?>, ETIKET = <?= json_encode(ky_app_url('kargo-etiket.php')) ?>, SIP = <?= json_encode(ky_app_url('modules/atolye/api/siparisler.php')) ?>;
    var CSRF = <?= json_encode(csrf_token()) ?>;
    var veri = [], liste = document.getElementById('kv-liste'), cubuk = document.getElementById('kv-secim');
    var f = L.filtre({ liste: liste, ara: document.getElementById('kv-ara'), sekmeler: document.getElementById('kv-sekme'), bos: document.getElementById('kv-bos'), ilkSekme: 'aktif',
      sayac: function (n) { document.getElementById('kv-say').textContent = n + ' gönderi gösteriliyor'; } });
    var ODEME = { gonderici: 'Gönderici öder', alici: 'Alıcı öder' }, DURUM = { iptal: 'İptal edildi', arsiv: 'Gönderilenlere taşındı' };
    function post(yol, g) { return L.api('POST', API + '?api=' + yol, g || {}, { 'X-CSRF-Token': CSRF }); }
    function bul(id) { return veri.find(function (x) { return String(x.id) === String(id); }); }
    function secili() { return Array.prototype.map.call(liste.querySelectorAll('input[data-sec]:checked'), function (i) { return +i.value; }); }
    function tazele() { var n = secili().length; cubuk.hidden = n === 0; document.getElementById('kv-secim-say').textContent = n + ' gönderi seçili'; }

    function ciz() {
      var say = { aktif: 0, hata: 0, kapali: 0, bugun: 0 };
      liste.innerHTML = veri.map(function (o) {
        var sk = o.durum === 'aktif' ? 'aktif' : o.durum === 'hata' ? 'hata' : 'kapali'; say[sk]++;
        if (o.durum === 'aktif' && L.gunFark(o.olusturma) === 0) say.bugun++;
        var cip = '<span class="kv-cip' + (o.odeme === 'alici' ? ' kv-cip--alici' : '') + '">' + esc(ODEME[o.odeme] || o.odeme) + '</span>'
          + (o.ortam !== 'canli' ? '<span class="kv-cip kv-cip--test">' + (o.ortam === 'sahte' ? 'Sahte' : 'Test') + '</span>' : '')
          + (o.durum === 'hata' ? '<span class="kv-cip kv-cip--hata">Hatalı</span>' : '') + (o.durum === 'aktif' ? '<span class="kv-cip' + (o.basim ? '' : ' kv-cip--hata') + '">' + (o.basim ? 'Etiket ' + o.basim + '× basıldı' : 'Etiket basılmadı') + '</span>' : '') + (DURUM[o.durum] ? '<span class="kv-cip">' + DURUM[o.durum] + '</span>' : '');
        var ey = '';
        if (o.durum === 'aktif') ey = '<button type="button" class="dg dg--kucuk dg--ana" data-bas="' + o.id + '">Etiketi bas</button>'
          + (o.siparis_id ? '<button type="button" class="dg dg--kucuk" data-tasi="' + o.id + '" title="Teslim edildi: Gönderilenler arşivine taşı">Teslim edildi</button>' : '')
          + '<button type="button" class="dg dg--kucuk dg--sade" data-iptal="' + o.id + '" title="Yurtiçi\'nde iptal et; sipariş listeye geri döner">İptal et</button>';
        else if (o.durum === 'hata') ey = '<button type="button" class="dg dg--kucuk" data-sorgula="' + o.id + '" title="Yanıt alınamadıysa gönderi Yurtiçi\'nde açılmış olabilir">Yurtiçi\'nde sorgula</button>'
          + '<button type="button" class="dg dg--kucuk dg--sade" data-iptal="' + o.id + '">Kapat</button>';
        else if (o.durum === 'arsiv') ey = '<button type="button" class="dg dg--kucuk dg--sade" data-bas="' + o.id + '">Etiketi bas</button>';
        return '<li class="ls-satir" tabindex="0" data-ac="' + o.id + '" data-sekme="' + sk + '" data-ara="' + esc([o.anahtar, o.siparis_no, o.alici, o.il, o.ilce, o.aciklama, o.urun].join(' ').toLocaleLowerCase('tr')) + '">'
          + '<span>' + (o.durum === 'aktif' ? '<input type="checkbox" class="kv-sec" data-sec value="' + o.id + '" aria-label="Seç: ' + esc(o.anahtar) + '">' : '') + '</span>'
          + '<span class="ls-a"><b class="kv-anahtar">' + esc(o.anahtar) + '</b><span>' + cip + '</span></span>'
          + '<span class="ls-a"><b>' + esc(o.aciklama || '—') + '</b><small class="ls-no">' + esc(o.siparis_no) + (o.urun ? ' · ' + esc(o.urun) : '') + '</small>'
          + (o.durum === 'hata' && o.mesaj ? '<span class="kv-mesaj">' + esc(o.mesaj) + '</span>' : '') + '</span>'
          + '<span class="ls-k">' + esc(o.alici) + '<span class="kv-soluk">' + esc(o.ilce + ' / ' + o.il) + '</span></span>'
          + '<span class="ls-k">' + esc(L.tarih(o.olusturma, true)) + '<span class="kv-soluk">' + esc(o.olusturan) + '</span></span>'
          + '<span class="kv-eylem">' + ey + '</span></li>';
      }).join('');
      document.getElementById('kv-ozet').innerHTML =
        '<div class="ls-kart"><b>' + say.aktif + '</b><span>Kargoda</span></div>' +
        '<div class="ls-kart ls-kart--tamam"><b>' + say.bugun + '</b><span>Bugün açılan</span></div>' +
        '<div class="ls-kart"><b>' + say.hata + '</b><span>Hatalı</span></div>';
      document.getElementById('kv-yuk').hidden = true;
      f.uygula(); tazele();
    }
    function yukle() {
      return L.api('GET', API + '?api=liste').then(function (d) { veri = d.liste || []; ciz(); })
        .catch(function (e) { document.getElementById('kv-yuk').textContent = e.message; });
    }
    function bas(ids) { window.open(ETIKET + '?yazdir=1&ids=' + ids.join(','), '_blank'); setTimeout(yukle, 1500); }
    function tasi(ids) {
      var g = ids.map(bul).filter(function (o) { return o && o.siparis_id && o.durum === 'aktif'; });
      if (!g.length) return;
      if (!L.onayla(g.length + ' gönderi teslim edildi sayılıp Gönderilenler arşivine taşınsın mı?')) return;
      var n = 0, hata = [];
      g.reduce(function (p, o) {
        return p.then(function () {
          return L.api('PUT', SIP, { id: o.siparis_id, gonder_onayli: true, teslim_tipi: 'kargo' }).then(function () { n++; })
            .catch(function (e) { hata.push(o.siparis_no + ': ' + e.message); });
        });
      }, Promise.resolve()).then(function () { L.bildir(n + ' gönderi Gönderilenler\'e taşındı.' + (hata.length ? ' Olmayan: ' + hata.join(' · ') : ''), hata.length > 0); yukle(); });
    }
    function iptal(id) {
      var o = bul(id); if (!o) return;
      var m = o.durum === 'hata' ? o.anahtar + ' kapatılsın mı? (Yurtiçi\'nde açıldıysa iptal edilir.)'
        : o.anahtar + ' Yurtiçi\'nde iptal edilsin mi? Sipariş listeye geri döner. (Kargo şubeye teslim edildiyse iptal edilemez.)';
      if (!L.onayla(m)) return;
      post('iptal', { id: +id }).then(function () { L.bildir('Gönderi iptal edildi, sipariş listeye döndü.'); yukle(); }).catch(function (e) { L.bildir(e.message, true); });
    }
    function sorgula(id) {
      post('sorgula', { id: +id }).then(function (j) { L.bildir(j.bulundu ? 'Yurtiçi\'nde kayıtlı: gönderi Kargoda sekmesine alındı.' : 'Yurtiçi\'nde açılmamış: kapatıldı, sipariş listede.'); yukle(); })
        .catch(function (e) { L.bildir(e.message, true); });
    }
    liste.addEventListener('change', function (e) { if (e.target.matches('input[data-sec]')) tazele(); });
    liste.addEventListener('click', function (e) {
      var b = e.target.closest('[data-bas],[data-tasi],[data-iptal],[data-sorgula]'); if (!b) return;
      if (b.hasAttribute('data-bas')) bas([+b.getAttribute('data-bas')]);
      if (b.hasAttribute('data-tasi')) tasi([+b.getAttribute('data-tasi')]);
      if (b.hasAttribute('data-iptal')) iptal(b.getAttribute('data-iptal'));
      if (b.hasAttribute('data-sorgula')) sorgula(b.getAttribute('data-sorgula'));
    });
    cubuk.addEventListener('click', function (e) {
      var b = e.target.closest('[data-toplu]'); if (!b) return;
      var k = b.getAttribute('data-toplu'), ids = secili();
      if (k === 'temizle') { liste.querySelectorAll('input[data-sec]:checked').forEach(function (i) { i.checked = false; }); tazele(); return; }
      if (!ids.length) return;
      if (k === 'bas') bas(ids);
      if (k === 'tasi') tasi(ids);
    });
    L.satirAc(liste, function (id) {
      var o = bul(id); if (!o) return;
      L.panel.ac(L.panel.ust(o.anahtar, esc(ODEME[o.odeme] || '') + (o.ortam !== 'canli' ? ' · ' + (o.ortam === 'sahte' ? 'sahte sunucu' : 'Yurtiçi test') : '')) +
        '<dl class="lp-dl"><dt>Sipariş</dt><dd>' + esc(o.siparis_no) + (o.urun ? ' · ' + esc(o.urun) : '') + '</dd><dt>Açıklama</dt><dd>' + esc(o.aciklama || '—') + '</dd>' +
        '<dt>Alıcı</dt><dd>' + esc(o.alici) + '</dd><dt>İlçe / il</dt><dd>' + esc(o.ilce + ' / ' + o.il) + '</dd>' +
        '<dt>Desi / parça</dt><dd>' + esc(String(o.desi).replace('.', ',')) + ' / ' + o.parca + '</dd><dt>Açan</dt><dd>' + esc(o.olusturan) + ' · ' + esc(L.tarih(o.olusturma, true)) + '</dd>' +
        (o.kapatma ? '<dt>' + esc(DURUM[o.durum] || 'Kapandı') + '</dt><dd>' + esc((o.kapatan ? o.kapatan + ' · ' : '') + L.tarih(o.kapatma, true)) + '</dd>' : '') +
        (o.mesaj ? '<dt>Yurtiçi</dt><dd>' + esc(o.mesaj) + '</dd>' : '') + '<dt>Etiket</dt><dd>' + (o.basim ? o.basim + ' kez basıldı' : 'Basılmadı') + '</dd></dl>' +
        '<div class="lp-alt"><button type="button" class="dg" data-lp-kapat>Kapat</button>' + (o.durum === 'aktif' || o.durum === 'arsiv' ? '<button type="button" class="dg dg--ana" data-lp-bas>Etiketi bas</button>' : '') + '</div>',
        function (k) { var b = k.querySelector('[data-lp-bas]'); if (b) b.addEventListener('click', function () { bas([o.id]); }); });
    });
    yukle();
  })();
  </script>
<?php ky_ui_bitir('kargo');
