<?php
// Kargo / magaza teslim (yeni tasarim, 16.12.2026). Veri ve isleyis degismedi: modules/atolye/api/siparisler.php (GET aktif, PUT) ve sablonlar.php.
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';
$v = static fn(string $f): string => '?v=' . (int)@filemtime(__DIR__ . '/assets/ui/' . $f);
$app = static fn(string $p): string => ky_e(ky_app_url($p));

ky_ui_baslat('Kargo', 'kargo', ['alt_aktif' => 'kargo']);
?>
  <link rel="stylesheet" href="<?= $app('assets/ui/liste.css') . $v('liste.css') ?>">
  <style>
    .kg-liste, .kg-baslik { --sut: 130px minmax(0, 1fr) 120px 110px 100px 190px; }
    .kg-asama { display: flex; flex-wrap: wrap; gap: 6px; }
    .kg-asama .dg[aria-pressed="true"] { background: var(--marka-50, var(--zemin-2)); color: var(--marka-koyu); border-color: var(--marka-200); }
    .kg-not { margin: 0; font-size: var(--fs-sm); white-space: pre-wrap; overflow-wrap: anywhere; }
    @media (max-width: 760px) { .kg-liste, .kg-baslik { --sut: 1fr; } }
  </style>
  <header class="ust">
    <div><h1>Kargo / mağaza teslim</h1><p>Hazır siparişlerin paketleme, onay ve gönderim akışı</p></div>
    <div class="ls-ust-eylem"><button type="button" class="dg" id="kg-yenile">Yenile</button></div>
  </header>

  <div class="ls-ozet" id="kg-ozet" aria-live="polite"></div>

  <div class="ls-arac">
    <div class="sekme" role="tablist" aria-label="Akış" id="kg-sekme">
      <button type="button" role="tab" data-sekme="" class="on" aria-selected="true">Tümü</button>
      <button type="button" role="tab" data-sekme="hazir" aria-selected="false">Hazır</button>
      <button type="button" role="tab" data-sekme="paketleme" aria-selected="false">Paketleme</button>
      <button type="button" role="tab" data-sekme="onayli" aria-selected="false">Onaylı</button>
      <button type="button" role="tab" data-sekme="magaza_teslim" aria-selected="false">Mağaza teslim</button>
    </div>
    <label class="ls-ara"><?= ky_ui_ikon('ara') ?><input type="search" id="kg-ara" placeholder="Sipariş no, çift, ürün…" aria-label="Kargoda ara"></label>
  </div>

  <div class="ls-baslik kg-baslik" aria-hidden="true"><span>Sipariş</span><span>Çift / ürün</span><span>Aşama</span><span>Tarih</span><span>Atanan</span><span></span></div>
  <ol class="ls-liste kg-liste" id="kg-liste"></ol>
  <p class="ls-yukleniyor" id="kg-yuk">Yükleniyor…</p>
  <p class="ls-bos" id="kg-bos" hidden>Bu görünümde sipariş yok.</p>

  <script src="<?= $app('assets/ui/liste.js') . $v('liste.js') ?>"></script>
  <script>
  (function () {
    'use strict';
    var L = window.KyListe, esc = L.esc;
    var API = <?= json_encode(ky_app_url('modules/atolye/api/siparisler.php')) ?>, API_SAB = <?= json_encode(ky_app_url('modules/atolye/api/sablonlar.php')) ?>;
    var KADI = <?= json_encode($_SESSION['kadi'] ?? ($_SESSION['kullanici'] ?? '')) ?>;
    var veri = [], sablonlar = [], acikId = null;
    var AD = { hazir: 'Hazır', paketleme: 'Paketleme', onayli: 'Onaylı', magaza_teslim: 'Mağaza teslim' };
    var liste = document.getElementById('kg-liste');
    var f = L.filtre({ liste: liste, ara: document.getElementById('kg-ara'), sekmeler: document.getElementById('kg-sekme'), bos: document.getElementById('kg-bos') });

    function akis(o) {
      var v = String(o.kargo_akis || '').toLocaleLowerCase('tr-TR').trim();
      if (v === 'paketleme' || v === 'paketlendi') return 'paketleme';
      if (v === 'onayli' || v === 'onaylı') return 'onayli';
      if (v === 'magaza_teslim' || v === 'magaza teslim' || v === 'magazateslim') return 'magaza_teslim';
      return 'hazir';
    }
    function hazirMi(o) {
      var ad = String(o.durum_ad || '').toLocaleLowerCase('tr-TR').trim();
      return ad === 'hazır' || ad === 'hazir' || Number(o.durum_id) === 3;
    }
    function json(x) { if (typeof x === 'string') { try { return JSON.parse(x); } catch (e) { return null; } } return x; }
    /* Asama listesi: urun sablonu; sablonsuzsa siparisin kendi parcalari (klasik ekranla ayni kural). */
    function asamalar(o) {
      var s = sablonlar.find(function (x) { return x.urun_tipi === o.urun_tipi; });
      if (s && Array.isArray(s.asamalar) && s.asamalar.length) return s.asamalar;
      var sira = json(o.parca_sirasi), adm = json(o.adimlar);
      var anahtar = Object.keys(adm && typeof adm === 'object' ? adm : {}), out = [];
      (Array.isArray(sira) ? sira : []).forEach(function (k) { k = String(k); if (anahtar.indexOf(k) >= 0 && out.indexOf(k) < 0) out.push(k); });
      anahtar.forEach(function (k) { if (out.indexOf(k) < 0) out.push(k); });
      return out.map(function (k) { return { id: k, label: k }; });
    }
    function temiz(x) { return String(x || '').replace(/\s+/g, ' ').trim().replace(/[\s,;:.-]+$/, '').trim(); }
    function eksik(x) { x = temiz(x); return !x || /(&|\+|\bve)$/i.test(x); }
    function parse(det) {
      det = String(det || '').trim(); var cift = '', tarih = '';
      var m = det.match(/(\d{1,2}[.\-\/]\d{1,2}[.\-\/]\d{2,4})$/);
      if (m) { tarih = m[1]; cift = temiz(det.replace(m[1], '').replace(/[,\-–]+$/, '')); }
      else cift = det;
      return { cift: cift, tarih: tarih };
    }
    function cift(o) {
      var d = parse(o.detaylar), raw = '';
      var ham = String(o.whatsapp_raw || o.raw_whatsapp || o.mesaj || '').trim();
      if (ham) { ham.split(/\n+/).map(temiz).filter(Boolean).some(function (l) { if (/\d{1,2}[.\-\/]\d{1,2}[.\-\/]\d{2,4}/.test(l)) return false; if (/[&+]/.test(l) || /\sve\s/i.test(l)) { raw = l; return true; } return false; }); }
      var ad = [raw, d.cift, o.cift_isim, o.cift_adi, o.detaylar, o.musteri_adi].filter(Boolean).map(temiz);
      var sec = ad.find(function (x) { return x && !eksik(x) && (/[&+]/.test(x) || /\sve\s/i.test(x)); }) || ad.find(function (x) { return x && !eksik(x); }) || ad[0] || '';
      if (eksik(sec)) {
        var k = [o.alici_adi, o.musteri_adi, o.ad_soyad, o.isim].map(function (x) { return String(x || '').trim(); }).find(function (x) { return x && !/^KY[-_]/i.test(x); });
        if (k && sec) sec = temiz(sec + ' ' + temiz(k.split(/\s+/)[0]));
      }
      return sec;
    }
    function bul(id) { return veri.find(function (x) { return Number(x.id) === Number(id); }); }
    function sonraki(o) {
      var a = akis(o);
      if (a === 'hazir') return { t: 'Paketlendi', fn: ['akis', 'paketleme'] };
      if (a === 'paketleme') return { t: 'Onaylandı', fn: ['akis', 'onayli'] };
      if (a === 'onayli') return { t: 'Kargoya verildi', fn: ['gonder', 'kargo'] };
      return { t: 'Teslim alındı', fn: ['gonder', 'magaza_teslim'] };
    }

    function ciz() {
      var say = { hazir: 0, paketleme: 0, onayli: 0, magaza_teslim: 0 };
      liste.innerHTML = veri.map(function (o) {
        var a = akis(o); say[a]++;
        var tarih = o.etkinlik_tarihi || '', g = L.gunFark(tarih), s = sonraki(o);
        var c = cift(o) || '—';
        var cls = 'ls-satir' + (g !== null && g < 0 ? ' ls--gec' : (g === 0 ? ' ls--bugun' : ''));
        return '<li class="' + cls + '" tabindex="0" data-ac="' + o.id + '" data-sekme="' + a + '" data-ara="' + esc([c, o.siparis_no, o.musteri_adi, o.alici_adi, o.urun_tipi, o.detaylar, o.notlar, o.uyari_notu, AD[a]].join(' ')) + '">' +
          '<span class="ls-no">' + esc(o.siparis_no) + '</span>' +
          '<span class="ls-a"><b title="' + esc(c) + '">' + esc(c) + '</b><small class="ls-k">' + esc(o.urun_tipi || '') + '</small></span>' +
          '<span class="ls-k">' + esc(AD[a]) + '</span>' +
          '<span class="ls-k">' + esc(tarih ? L.tarih(tarih) : (parse(o.detaylar).tarih || '—')) + '</span>' +
          '<span class="ls-k ls-m-gizle">' + esc(o.atanan_ad || '—') + '</span>' +
          '<span class="ls-eylem"><button type="button" class="dg dg--kucuk" data-hizli="' + o.id + '">' + esc(s.t) + '</button></span></li>';
      }).join('');
      document.getElementById('kg-ozet').innerHTML = ['hazir', 'paketleme', 'onayli', 'magaza_teslim'].map(function (k) {
        return '<div class="ls-kart"><b>' + say[k] + '</b><span>' + AD[k] + '</span></div>';
      }).join('');
      document.getElementById('kg-yuk').hidden = true;
      f.uygula();
    }
    function yukle() {
      var p = sablonlar.length ? Promise.resolve() : L.api('GET', API_SAB).then(function (s) { sablonlar = Array.isArray(s) ? s : []; }).catch(function () {});
      return p.then(function () { return L.api('GET', API + '?filtre=aktif'); })
        .then(function (d) { veri = (Array.isArray(d) ? d : []).filter(hazirMi); ciz(); if (acikId !== null && bul(acikId)) panel(acikId, true); })
        .catch(function (e) { var y = document.getElementById('kg-yuk'); y.hidden = false; y.textContent = e.message; });
    }

    function akisGuncelle(id, yeni) {
      return L.api('PUT', API, { id: id, kargo_akis: yeni }).then(function () { var o = bul(id); if (o) o.kargo_akis = yeni; ciz(); if (acikId !== null && bul(acikId)) panel(acikId, true); L.bildir('Akış güncellendi: ' + AD[yeni]); })
        .catch(function (e) { L.bildir(e.message, true); });
    }
    function gonder(id, tip) {
      var o = bul(id); if (!o) return;
      var msg = (o.siparis_no || '') + (tip === 'magaza_teslim' ? ' siparişi teslim alındı olarak gönderilenlere taşınsın mı?' : ' siparişi kargoya verildi olarak gönderilenlere taşınsın mı?');
      if (!L.onayla(msg)) return;
      L.api('PUT', API, { id: id, gonder_onayli: true, teslim_tipi: tip }).then(function () {
        veri = veri.filter(function (x) { return Number(x.id) !== Number(id); }); acikId = null; L.panel.kapat(); ciz();
        L.bildir(tip === 'magaza_teslim' ? 'Teslim alındı, gönderilenlere taşındı.' : 'Kargoya verildi, gönderilenlere taşındı.');
      }).catch(function (e) { L.bildir(e.message, true); });
    }
    function yap(id, fn) { if (fn[0] === 'akis') akisGuncelle(id, fn[1]); else gonder(id, fn[1]); }
    function adim(id, stepId) {
      var o = bul(id); if (!o) return;
      var ad = json(o.adimlar) || {}, simdiki = !!ad[stepId], yeni = !simdiki;
      if (simdiki && !L.onayla((o.siparis_no || '') + ' siparişinde bu aşama geri alınsın mı?\n\nAşama eksik kalacağı için sipariş Hazırlanıyor durumuna döner ve ana listeye geçer.')) return;
      var tum = asamalar(o).map(function (s) { return s.id; }), ob = {}; ob[stepId] = yeni;
      L.api('PUT', API, { id: id, adimlar: ob, tum_asamalar: tum }).then(function () {
        L.bildir(yeni ? 'Aşama işaretlendi.' : 'Aşama geri alındı, ana listeye dönecek.');
        return yukle();
      }).catch(function (e) { L.bildir(e.message, true); });
    }

    function panel(id, yenile) {
      var o = bul(id); if (!o) return; acikId = o.id;
      var a = akis(o), s = sonraki(o), ad = json(o.adimlar) || {}, ak = json(o.adim_kullanici) || {};
      var tel = o.telefon || o.alici_telefon || '', adres = o.adres || o.alici_adres || '', telRaw = String(tel).replace(/[^\d+]/g, '');
      var st = asamalar(o), tamam = st.filter(function (x) { return !!ad[x.id]; }).length;
      var asamaHtml = st.length ? '<div class="kg-asama">' + st.map(function (x) {
        var d = !!ad[x.id], kim = d && ak[x.id] ? ' · ' + ak[x.id] : '';
        return '<button type="button" class="dg dg--kucuk" aria-pressed="' + d + '" data-adim="' + esc(x.id) + '">' + (d ? '✓ ' : '') + esc(x.label || x.id) + esc(kim) + '</button>';
      }).join('') + '</div><p class="ls-k">Tik kaldırılırsa sipariş ana listeye döner.</p>' : '<p class="ls-k">Bu ürün için aşama şablonu bulunamadı.</p>';
      var html = L.panel.ust(o.siparis_no || 'Sipariş', esc(AD[a]) + (o.urun_tipi ? ' · ' + esc(o.urun_tipi) : '')) +
        (o.uyari_notu && String(o.uyari_notu).trim() ? '<p class="lp-metin"><b>Uyarı:</b> ' + esc(o.uyari_notu) + '</p>' : '') +
        '<dl class="lp-dl"><dt>Çift</dt><dd>' + esc(cift(o) || '—') + '</dd>' +
        '<dt>Alıcı</dt><dd>' + esc(o.alici_adi || o.musteri_adi || '—') + '</dd>' +
        '<dt>Telefon</dt><dd>' + esc(tel || '—') + '</dd>' +
        '<dt>Adres</dt><dd>' + esc(adres || '—') + '</dd>' +
        '<dt>Tarih</dt><dd>' + esc(o.etkinlik_tarihi ? L.tarih(o.etkinlik_tarihi) : (parse(o.detaylar).tarih || '—')) + '</dd>' +
        '<dt>Atanan</dt><dd>' + esc(o.atanan_ad || '—') + '</dd></dl>' +
        (o.detaylar ? '<div class="lp-b"><h3>Detaylar</h3><p class="kg-not">' + esc(o.detaylar) + '</p></div>' : '') +
        (o.notlar && String(o.notlar).trim() ? '<div class="lp-b"><h3>Not</h3><p class="kg-not">' + esc(o.notlar) + '</p></div>' : '') +
        '<div class="lp-b"><h3>Aşamalar ' + tamam + '/' + st.length + '</h3>' + asamaHtml + '</div>' +
        '<div class="lp-alt">' + (telRaw ? '<a class="dg" href="tel:' + esc(telRaw) + '">Ara</a>' : '') +
        (a !== 'hazir' ? '<button type="button" class="dg" data-lp-hazir>Hazıra al</button>' : '') +
        (a === 'onayli' ? '<button type="button" class="dg" data-lp-magaza>Mağaza teslim</button>' : '') +
        '<button type="button" class="dg dg--ana" data-lp-ileri>' + esc(s.t) + '</button></div>';
      L.panel.ac(html, function (k) {
        var h = k.querySelector('[data-lp-hazir]'); if (h) h.addEventListener('click', function () { akisGuncelle(o.id, 'hazir'); });
        var m = k.querySelector('[data-lp-magaza]'); if (m) m.addEventListener('click', function () { akisGuncelle(o.id, 'magaza_teslim'); });
        k.querySelector('[data-lp-ileri]').addEventListener('click', function () { yap(o.id, s.fn); });
        k.querySelectorAll('[data-adim]').forEach(function (b) { b.addEventListener('click', function () { adim(o.id, b.getAttribute('data-adim')); }); });
      });
    }
    liste.addEventListener('click', function (e) { var b = e.target.closest('[data-hizli]'); if (b) { var o = bul(b.getAttribute('data-hizli')); if (o) yap(o.id, sonraki(o).fn); } });
    L.satirAc(liste, function (id) { panel(id); });
    document.addEventListener('close', function (e) { if (e.target && e.target.classList && e.target.classList.contains('lp')) acikId = null; }, true);
    document.getElementById('kg-yenile').addEventListener('click', function () { yukle().then(function () { L.bildir('Liste güncellendi.'); }); });
    yukle();
    setInterval(yukle, 30000);
  })();
  </script>
<?php ky_ui_bitir('kargo');
