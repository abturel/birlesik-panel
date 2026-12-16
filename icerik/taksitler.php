<?php
// Atölye taksitleri (yeni tasarim, 16.12.2026). Veri ve isleyis degismedi: modules/atolye/api/odemeler.php (GET/POST/PUT/DELETE).
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';
$v = static fn(string $f): string => '?v=' . (int)@filemtime(__DIR__ . '/assets/ui/' . $f);
$app = static fn(string $p): string => ky_e(ky_app_url($p));

ky_ui_baslat('Atölye taksitleri', 'odeme', ['alt_aktif' => 'atolye-odemeler']);
?>
  <link rel="stylesheet" href="<?= $app('assets/ui/liste.css') . $v('liste.css') ?>">
  <style>
    .tk-liste, .tk-baslik { --sut: minmax(0, 1.6fr) 70px 150px 130px 96px; }
    .tk-plan-liste, .tk-plan-baslik { --sut: minmax(0, 1.6fr) 120px 120px 120px 80px; }
    .tk-gun { margin: 14px 0 6px; font-size: 13px; font-weight: 650; color: var(--yazi-2); }
    .tk-nav { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
    .tk-nav[hidden] { display: none; }
    .tk-nav b { flex: 1; text-align: center; font-size: var(--fs-md); }
    .tk-onizle { font-size: var(--fs-sm); color: var(--yazi-2); margin: 0; }
    .tk-gun-sec { display: flex; gap: 6px; flex-wrap: wrap; }
    @media (max-width: 720px) { .tk-nav[hidden] { display: none; }
    .tk-nav b { text-align: left; } }
  </style>
  <header class="ust">
    <div><h1>Atölye taksitleri</h1><p>Müşteri ödeme planları ve taksitler</p></div>
    <div class="ls-ust-eylem"><button type="button" class="dg dg--ana" id="tk-yeni"><?= ky_ui_ikon('arti') ?>Yeni plan</button></div>
  </header>

  <div class="ls-ozet" id="tk-ozet" aria-live="polite"></div>

  <div class="ls-arac">
    <div class="sekme" role="tablist" aria-label="Durum" id="tk-sekme">
      <button type="button" role="tab" data-sekme="bekliyor" class="on" aria-selected="true">Bekleyen</button>
      <button type="button" role="tab" data-sekme="gecikmis" aria-selected="false">Gecikmiş</button>
      <button type="button" role="tab" data-sekme="odendi" aria-selected="false">Ödenen</button>
      <button type="button" role="tab" data-sekme="" aria-selected="false">Tümü</button>
      <button type="button" role="tab" data-gorunum="planlar" aria-selected="false">Planlar</button>
      <button type="button" role="tab" data-gorunum="takvim" aria-selected="false">Takvim</button>
    </div>
    <select class="ls-filtre" id="tk-vade" aria-label="Vade aralığı">
      <option value="">Tüm vadeler</option>
      <option value="0">Bugün</option>
      <option value="1">Yarın</option>
      <option value="3">3 gün içinde</option>
      <option value="7">7 gün içinde</option>
      <option value="30">30 gün içinde</option>
    </select>
    <label class="ls-ara"><?= ky_ui_ikon('ara') ?><input type="search" id="tk-ara" placeholder="Müşteri, açıklama…" aria-label="Taksitlerde ara"></label>
  </div>

  <div id="tk-nav" class="tk-nav" hidden>
    <button type="button" class="dg dg--kucuk" id="tk-onceki">← Önceki</button><b id="tk-ay"></b><button type="button" class="dg dg--kucuk" id="tk-sonraki">Sonraki →</button>
  </div>

  <div id="tk-taksit-kok">
    <div class="ls-baslik tk-baslik" aria-hidden="true"><span>Müşteri</span><span>Taksit</span><span>Vade</span><span style="text-align:right">Tutar</span><span>Durum</span></div>
    <ol class="ls-liste tk-liste" id="tk-liste"></ol>
  </div>
  <div id="tk-takvim-kok" hidden></div>
  <div id="tk-plan-kok" hidden>
    <div class="ls-baslik tk-plan-baslik" aria-hidden="true"><span>Müşteri</span><span style="text-align:right">Toplam</span><span style="text-align:right">Tahsil</span><span style="text-align:right">Kalan</span><span>Taksit</span></div>
    <ol class="ls-liste tk-plan-liste" id="tk-plan-liste"></ol>
  </div>
  <p class="ls-yukleniyor" id="tk-yuk">Yükleniyor…</p>
  <p class="ls-bos" id="tk-bos" hidden>Bu görünümde kayıt yok.</p>

  <script src="<?= $app('assets/ui/liste.js') . $v('liste.js') ?>"></script>
  <script>
  (function () {
    'use strict';
    var L = window.KyListe, E = L.esc, API = <?= json_encode(ky_app_url('modules/atolye/api/odemeler.php')) ?>;
    var planlar = [], satirlar = [], gorunum = 'taksit', takYil, takAy;
    var AYLAR = ['', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    var DURUM = { bekliyor: 'Bekliyor', odendi: 'Ödendi', gecikmis: 'Gecikmiş' };
    var liste = document.getElementById('tk-liste'), planListe = document.getElementById('tk-plan-liste'), bos = document.getElementById('tk-bos');
    var bugunS = (function () { var d = new Date(); return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); })();
    takYil = +bugunS.slice(0, 4); takAy = +bugunS.slice(5, 7);

    function para(v, pb) { var n = Number(v) || 0; return n.toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + (pb || 'TL'); }
    function etkin(t) { return (t.durum === 'bekliyor' && String(t.vade_tarihi) < bugunS) ? 'gecikmis' : t.durum; } // sunucu isaretlemesi gecikse de gecikmis gorunur
    function topla(arr) { // para birimine gore toplam -> metin
      var m = {}; arr.forEach(function (x) { m[x.pb] = (m[x.pb] || 0) + (Number(x.tutar) || 0); });
      var k = Object.keys(m); if (!k.length) return '0 TL';
      return k.map(function (p) { return para(m[p], p).replace(',00 ', ' '); }).join(' · ');
    }
    function cip(d) {
      return d === 'gecikmis' ? '<span class="cip cip--gec">Gecikmiş</span>' : d === 'odendi' ? '<span class="cip cip--tamam">Ödendi</span>' : '<span class="cip cip--marka">Bekliyor</span>';
    }
    function planBul(id) { return planlar.find(function (p) { return String(p.id) === String(id); }); }

    function yukle() {
      return L.api('PUT', API, { aksiyon: 'gecikmis_guncelle' }).catch(function () {}).then(function () { return L.api('GET', API); })
        .then(function (pl) {
          pl = Array.isArray(pl) ? pl : [];
          return Promise.all(pl.map(function (p) { return L.api('GET', API + '?tip=plan_detay&plan_id=' + encodeURIComponent(p.id)).then(function (d) { p.taksitler = d.taksitler || []; return p; }); }));
        })
        .then(function (pl) { planlar = pl; document.getElementById('tk-yuk').hidden = true; ciz(); })
        .catch(function (e) { document.getElementById('tk-yuk').hidden = false; document.getElementById('tk-yuk').textContent = e.message; });
    }

    function duzles() {
      satirlar = [];
      planlar.forEach(function (p) { (p.taksitler || []).forEach(function (t) { satirlar.push({ t: t, p: p, d: etkin(t) }); }); });
      satirlar.sort(function (a, b) { return String(a.t.vade_tarihi).localeCompare(String(b.t.vade_tarihi)) || (a.t.taksit_no - b.t.taksit_no); });
    }
    function vadeMetni(t, d) {
      var g = L.gunFark(t.vade_tarihi), s = L.tarih(t.vade_tarihi);
      if (d === 'odendi') return s;
      if (g === 0) return s + ' · bugün'; if (g === 1) return s + ' · yarın';
      return s;
    }

    function ozet() {
      var ay = bugunS.slice(0, 7), aybu = [], gec = [], kalan = [], odenen = [], yak = 0;
      satirlar.forEach(function (r) {
        var x = { tutar: r.t.tutar, pb: r.p.para_birimi || 'TL' };
        if (r.d === 'odendi') odenen.push(x);
        else { kalan.push(x); if (String(r.t.vade_tarihi).slice(0, 7) === ay) aybu.push(x); }
        if (r.d === 'gecikmis') gec.push(x);
        var g = L.gunFark(r.t.vade_tarihi); if (r.d === 'bekliyor' && g !== null && g >= 0 && g <= 7) yak++;
      });
      document.getElementById('tk-ozet').innerHTML =
        '<div class="ls-kart"><b>' + E(topla(aybu)) + '</b><span>Bu ay ödenecek</span></div>' +
        '<div class="ls-kart' + (gec.length ? ' ls-kart--gec' : '') + '"><b>' + E(topla(gec)) + '</b><span>Gecikmiş (' + gec.length + ')</span></div>' +
        '<div class="ls-kart"><b>' + yak + '</b><span>7 gün içinde</span></div>' +
        '<div class="ls-kart"><b>' + E(topla(kalan)) + '</b><span>Kalan toplam</span></div>' +
        '<div class="ls-kart ls-kart--tamam"><b>' + E(topla(odenen)) + '</b><span>Ödenen</span></div>';
    }

    var f = L.filtre({ liste: liste, ara: document.getElementById('tk-ara'), sekmeler: document.getElementById('tk-sekme'), bos: bos, ilkSekme: 'bekliyor' });
    var vadeSel = document.getElementById('tk-vade');

    function ciz() {
      duzles(); ozet();
      liste.innerHTML = satirlar.map(function (r) {
        var t = r.t, p = r.p, g = L.gunFark(t.vade_tarihi);
        var vg = (g !== null && g >= 0) ? String(g) : '';
        return '<li class="ls-satir' + (r.d === 'gecikmis' ? ' ls--gec' : '') + (r.d === 'odendi' ? ' ls--soluk' : '') + '" tabindex="0" data-ac="' + t.id + '" data-sekme="' + r.d + '" data-gun="' + vg + '" data-durum="' + r.d + '" data-ara="' + E((p.musteri_adi || '') + ' ' + (p.aciklama || '') + ' ' + (t.not_alani || '')) + '">' +
          '<span class="ls-a"><b title="' + E(p.musteri_adi) + '">' + E(p.musteri_adi) + '</b>' + (p.aciklama ? '<small>' + E(p.aciklama) + '</small>' : '') + '</span>' +
          '<span class="ls-k">' + E(t.taksit_no) + '/' + E(p.taksit_sayisi) + '</span>' +
          '<span class="ls-k">' + E(vadeMetni(t, r.d)) + '</span>' +
          '<span class="ls-k ls-k--sag ls-tutar">' + E(para(t.tutar, p.para_birimi)) + '</span>' +
          '<span class="ls-k">' + cip(r.d) + '</span></li>';
      }).join('');
      planListe.innerHTML = planlar.map(function (p) {
        var ts = p.taksitler || [], pb = p.para_birimi || 'TL', topT = 0, tah = 0, gec = 0;
        ts.forEach(function (t) { var n = Number(t.tutar) || 0; topT += n; if (t.durum === 'odendi') tah += n; if (etkin(t) === 'gecikmis') gec++; });
        return '<li class="ls-satir' + (gec ? ' ls--gec' : '') + '" tabindex="0" data-ac="' + p.id + '" data-ara="' + E((p.musteri_adi || '') + ' ' + (p.aciklama || '')) + '">' +
          '<span class="ls-a"><b title="' + E(p.musteri_adi) + '">' + E(p.musteri_adi) + '</b>' + (p.aciklama ? '<small>' + E(p.aciklama) + '</small>' : '') + '</span>' +
          '<span class="ls-k ls-k--sag ls-tutar">' + E(para(topT, pb)) + '</span>' +
          '<span class="ls-k ls-k--sag">' + E(para(tah, pb)) + '</span>' +
          '<span class="ls-k ls-k--sag">' + E(para(topT - tah, pb)) + '</span>' +
          '<span class="ls-k">' + ts.length + ' taksit' + (gec ? ' <span class="cip cip--gec">' + gec + ' gecikmiş</span>' : '') + '</span></li>';
      }).join('');
      filtreUygula();
    }

    function filtreUygula() {
      if (gorunum === 'taksit') {
        f.uygula();
        var vg = vadeSel.value;
        if (vg !== '') {
          var n = 0;
          Array.prototype.forEach.call(liste.children, function (s) {
            if (s.hidden) return;
            var g = s.getAttribute('data-gun'), ok = s.getAttribute('data-durum') === 'bekliyor' && g !== '' && +g <= +vg;
            if (vg === '1') ok = s.getAttribute('data-durum') === 'bekliyor' && g === '1';
            if (vg === '0') ok = s.getAttribute('data-durum') === 'bekliyor' && g === '0';
            s.hidden = !ok; if (ok) n++;
          });
          bos.hidden = n > 0;
        }
      } else if (gorunum === 'planlar') {
        var q = norm(document.getElementById('tk-ara').value.trim()), n2 = 0;
        Array.prototype.forEach.call(planListe.children, function (s) { var ok = !q || norm(s.getAttribute('data-ara')).indexOf(q) >= 0; s.hidden = !ok; if (ok) n2++; });
        bos.hidden = n2 > 0;
      }
    }
    function norm(s) { return String(s || '').toLocaleLowerCase('tr').normalize('NFD').replace(/[̀-ͯ]/g, ''); }
    document.getElementById('tk-ara').addEventListener('input', function () { if (gorunum !== 'taksit') filtreUygula(); });
    vadeSel.addEventListener('change', filtreUygula);
    document.getElementById('tk-sekme').addEventListener('click', function (e) {
      var b = e.target.closest('button'); if (!b) return;
      var gv = b.getAttribute('data-gorunum') || 'taksit';
      Array.prototype.forEach.call(this.querySelectorAll('button'), function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-selected', on ? 'true' : 'false'); });
      gorunumSec(gv);
      if (gv === 'taksit') setTimeout(filtreUygula, 0);
    });
    function gorunumSec(gv) {
      gorunum = gv;
      document.getElementById('tk-taksit-kok').hidden = gv !== 'taksit';
      document.getElementById('tk-plan-kok').hidden = gv !== 'planlar';
      document.getElementById('tk-takvim-kok').hidden = gv !== 'takvim';
      document.getElementById('tk-nav').hidden = gv !== 'takvim';
      vadeSel.hidden = gv !== 'taksit';
      document.getElementById('tk-ara').closest('label').hidden = gv === 'takvim';
      bos.hidden = true;
      if (gv === 'takvim') takvimCiz(); else filtreUygula();
    }

    // Takvim: secili ay icin vade gunlerine gore gruplu liste (tip=takvim ile ayni veri, API'den)
    function takvimCiz() {
      document.getElementById('tk-ay').textContent = AYLAR[takAy] + ' ' + takYil;
      var kok = document.getElementById('tk-takvim-kok');
      L.api('GET', API + '?tip=takvim&yil=' + takYil + '&ay=' + takAy).then(function (d) {
        d = Array.isArray(d) ? d : [];
        if (!d.length) { kok.innerHTML = ''; bos.hidden = false; bos.textContent = AYLAR[takAy] + ' ayında vadesi gelen taksit yok.'; return; }
        bos.hidden = true;
        var gr = {}; d.forEach(function (t) { (gr[t.vade_tarihi] = gr[t.vade_tarihi] || []).push(t); });
        kok.innerHTML = Object.keys(gr).sort().map(function (g) {
          return '<h3 class="tk-gun">' + E(L.tarih(g)) + (g === bugunS ? ' · bugün' : '') + '</h3><ol class="ls-liste tk-liste" style="border-radius:var(--k)">' + gr[g].map(function (t) {
            var dd = etkin(t);
            return '<li class="ls-satir' + (dd === 'gecikmis' ? ' ls--gec' : '') + (dd === 'odendi' ? ' ls--soluk' : '') + '" tabindex="0" data-ac="' + t.id + '">' +
              '<span class="ls-a"><b>' + E(t.musteri_adi) + '</b></span><span class="ls-k">' + E(t.taksit_no) + '. taksit</span><span class="ls-k"></span>' +
              '<span class="ls-k ls-k--sag ls-tutar">' + E(para(t.tutar, t.para_birimi)) + '</span><span class="ls-k">' + cip(dd) + '</span></li>';
          }).join('') + '</ol>';
        }).join('');
        bos.textContent = 'Bu görünümde kayıt yok.';
      }).catch(function (e) { L.bildir(e.message, true); });
    }
    document.getElementById('tk-onceki').addEventListener('click', function () { takAy--; if (takAy < 1) { takAy = 12; takYil--; } takvimCiz(); });
    document.getElementById('tk-sonraki').addEventListener('click', function () { takAy++; if (takAy > 12) { takAy = 1; takYil++; } takvimCiz(); });

    // ---- Panel ----
    var aktif = { tip: null, id: null };
    function taksitBul(id) { var r = satirlar.find(function (x) { return String(x.t.id) === String(id); }); return r || null; }
    function hata(k, m) { var h = k.querySelector('.lp-hata'); if (h) { h.textContent = m || ''; h.hidden = !m; } }

    function taksitPanel(id) {
      var r = taksitBul(id); if (!r) return; aktif = { tip: 'taksit', id: id };
      var t = r.t, p = r.p, pb = p.para_birimi || 'TL';
      var digerleri = (p.taksitler || []).map(function (x) {
        var d = etkin(x);
        return '<li' + (String(x.id) === String(t.id) ? ' style="font-weight:650"' : '') + '><span>' + E(x.taksit_no) + '. · ' + E(L.tarih(x.vade_tarihi)) + ' <small>' + (d === 'gecikmis' ? 'gecikmiş' : d === 'odendi' ? 'ödendi' : '') + '</small></span><span class="ls-tutar">' + E(para(x.tutar, pb)) + '</span></li>';
      }).join('');
      L.panel.ac(L.panel.ust(p.musteri_adi, E(t.taksit_no) + '/' + E(p.taksit_sayisi) + '. taksit · ' + cip(r.d)) +
        '<dl class="lp-dl"><dt>Vade</dt><dd>' + E(L.tarih(t.vade_tarihi)) + '</dd><dt>Tutar</dt><dd><b class="ls-tutar">' + E(para(t.tutar, pb)) + '</b></dd>' +
        '<dt>Ödeme tarihi</dt><dd>' + E(t.odeme_tarihi ? L.tarih(t.odeme_tarihi, true) : '—') + '</dd><dt>Not</dt><dd>' + E(t.not_alani || '—') + '</dd>' +
        '<dt>Plan</dt><dd>' + E(p.aciklama || '—') + '</dd><dt>Plan toplamı</dt><dd>' + E(para(p.toplam_tutar, pb)) + '</dd></dl>' +
        '<div class="lp-b"><h3>Plandaki taksitler</h3><ul class="lp-liste">' + digerleri + '</ul></div>' +
        '<p class="lp-hata" hidden></p>' +
        '<div class="lp-alt">' +
          (r.d === 'odendi' ? '<button type="button" class="dg dg--ana" data-i="geri">Geri al</button>' : '<button type="button" class="dg dg--ana" data-i="ode">Ödendi</button>') +
          '<button type="button" class="dg" data-i="duzenle">Düzenle</button><button type="button" class="dg" data-i="sil">Sil</button><button type="button" class="dg" data-i="plan">Planı aç</button></div>',
        function (k) {
          k.querySelector('.lp-alt').addEventListener('click', function (e) {
            var b = e.target.closest('[data-i]'); if (!b) return; var i = b.getAttribute('data-i');
            if (i === 'ode') durum(t.id, 'odendi', 'Ödeme kaydedildi.');
            else if (i === 'geri') durum(t.id, 'bekliyor', 'Geri alındı.');
            else if (i === 'duzenle') taksitForm(r);
            else if (i === 'sil') taksitSil(r);
            else if (i === 'plan') planPanel(p.id);
          });
        });
    }
    function durum(id, d, msg) {
      L.api('PUT', API, { aksiyon: 'taksit_durum', taksit_id: id, durum: d }).then(function () { L.bildir(msg); return yenile(); })
        .catch(function (e) { L.bildir(e.message, true); });
    }
    function taksitSil(r) {
      if (!L.onayla(r.p.musteri_adi + ' — ' + r.t.taksit_no + '. taksit (' + para(r.t.tutar, r.p.para_birimi) + ') silinsin mi?')) return;
      L.api('DELETE', API + '?tip=taksit&id=' + encodeURIComponent(r.t.id)).then(function () { L.panel.kapat(); L.bildir('Taksit silindi.'); return yenile(true); })
        .catch(function (e) { L.bildir(e.message, true); });
    }
    function yenile(kapali) {
      return yukle().then(function () {
        if (kapali) return;
        if (aktif.tip === 'taksit' && taksitBul(aktif.id)) taksitPanel(aktif.id);
        else if (aktif.tip === 'plan' && planBul(aktif.id)) planPanel(aktif.id);
        else L.panel.kapat();
        if (gorunum === 'takvim') takvimCiz();
      });
    }

    function taksitForm(r) {
      var t = r.t;
      L.panel.ac(L.panel.ust('Taksit düzenle', E(r.p.musteri_adi) + ' · ' + E(t.taksit_no) + '. taksit') +
        '<form class="lp-form" autocomplete="off"><div class="lp-ikili"><label>Vade tarihi<input type="date" name="vade" required value="' + E(String(t.vade_tarihi).slice(0, 10)) + '"></label>' +
        '<label>Tutar (' + E(r.p.para_birimi || 'TL') + ')<input type="number" name="tutar" step="0.01" min="0" required value="' + E(t.tutar) + '"></label></div>' +
        '<label>Not<input name="not" maxlength="500" value="' + E(t.not_alani || '') + '"></label><p class="lp-hata" hidden></p>' +
        '<div class="lp-alt"><button type="submit" class="dg dg--ana">Kaydet</button><button type="button" class="dg" data-geri>Vazgeç</button></div></form>',
        function (k) {
          k.querySelector('[data-geri]').addEventListener('click', function () { taksitPanel(t.id); });
          k.querySelector('form').addEventListener('submit', function (e) {
            e.preventDefault(); var fm = e.target, vt = fm.vade.value, tur = parseFloat(fm.tutar.value);
            if (!vt || !(tur > 0)) return hata(k, 'Tarih ve tutar zorunlu.');
            L.api('PUT', API, { aksiyon: 'taksit_duzenle', taksit_id: t.id, vade_tarihi: vt, tutar: tur, not_alani: fm['not'].value })
              .then(function () { L.bildir('Taksit güncellendi.'); return yenile(); }).catch(function (x) { hata(k, x.message); });
          });
        });
    }

    function planPanel(id) {
      var p = planBul(id); if (!p) return; aktif = { tip: 'plan', id: id };
      var pb = p.para_birimi || 'TL', ts = p.taksitler || [];
      var satir = ts.map(function (x) {
        var d = etkin(x);
        return '<li><span>' + E(x.taksit_no) + '. · ' + E(L.tarih(x.vade_tarihi)) + ' ' + cip(d) + '</span><span><b class="ls-tutar">' + E(para(x.tutar, pb)) + '</b> <button type="button" class="dg dg--kucuk dg--sade" data-ac="' + x.id + '">Aç</button></span></li>';
      }).join('');
      L.panel.ac(L.panel.ust(p.musteri_adi, E(p.aciklama || 'Ödeme planı')) +
        '<dl class="lp-dl"><dt>Toplam</dt><dd><b class="ls-tutar">' + E(para(p.toplam_tutar, pb)) + '</b></dd><dt>Taksit sayısı</dt><dd>' + E(p.taksit_sayisi) + '</dd><dt>İlk vade</dt><dd>' + E(L.tarih(p.baslangic_tarihi)) + '</dd><dt>Oluşturan</dt><dd>' + E(p.olusturan || '—') + '</dd></dl>' +
        '<div class="lp-b"><h3>Taksitler</h3><ul class="lp-liste">' + (satir || '<li>Taksit yok.</li>') + '</ul></div>' +
        '<div class="lp-alt"><button type="button" class="dg dg--ana" data-i="ekle">Taksit ekle</button><button type="button" class="dg" data-i="duzenle">Planı düzenle</button><button type="button" class="dg" data-i="sil">Planı sil</button></div>',
        function (k) {
          k.addEventListener('click', function (e) {
            var a = e.target.closest('[data-ac]'); if (a) return taksitPanel(a.getAttribute('data-ac'));
            var b = e.target.closest('[data-i]'); if (!b) return; var i = b.getAttribute('data-i');
            if (i === 'ekle') taksitEkleForm(p); else if (i === 'duzenle') planDuzenleForm(p); else if (i === 'sil') planSil(p);
          });
        });
    }
    function planSil(p) {
      if (!L.onayla(p.musteri_adi + ' planı ve tüm taksitleri silinsin mi?')) return;
      L.api('DELETE', API + '?tip=plan&id=' + encodeURIComponent(p.id)).then(function () { L.panel.kapat(); L.bildir('Plan silindi.'); return yenile(true); })
        .catch(function (e) { L.bildir(e.message, true); });
    }
    function pbSecenek(sec) { return ['TL', 'USD', 'EUR'].map(function (x) { return '<option' + (x === sec ? ' selected' : '') + '>' + x + '</option>'; }).join(''); }
    function planDuzenleForm(p) {
      L.panel.ac(L.panel.ust('Planı düzenle', E(p.musteri_adi)) +
        '<form class="lp-form" autocomplete="off"><label>Müşteri adı<input name="ad" required maxlength="100" value="' + E(p.musteri_adi) + '"></label>' +
        '<label>Açıklama<input name="ac" value="' + E(p.aciklama || '') + '"></label>' +
        '<label>Para birimi<select name="pb">' + pbSecenek(p.para_birimi || 'TL') + '</select></label><p class="lp-hata" hidden></p>' +
        '<div class="lp-alt"><button type="submit" class="dg dg--ana">Kaydet</button><button type="button" class="dg" data-geri>Vazgeç</button></div></form>',
        function (k) {
          k.querySelector('[data-geri]').addEventListener('click', function () { planPanel(p.id); });
          k.querySelector('form').addEventListener('submit', function (e) {
            e.preventDefault(); var fm = e.target; if (!fm.ad.value.trim()) return hata(k, 'Müşteri adı zorunlu.');
            L.api('PUT', API, { aksiyon: 'plan_duzenle', plan_id: p.id, musteri_adi: fm.ad.value.trim(), aciklama: fm.ac.value, para_birimi: fm.pb.value })
              .then(function () { L.bildir('Plan güncellendi.'); return yenile(); }).catch(function (x) { hata(k, x.message); });
          });
        });
    }
    function taksitEkleForm(p) {
      L.panel.ac(L.panel.ust('Taksit ekle', E(p.musteri_adi)) +
        '<form class="lp-form" autocomplete="off"><div class="lp-ikili"><label>Vade tarihi<input type="date" name="vade" required value="' + bugunS + '"></label>' +
        '<label>Tutar (' + E(p.para_birimi || 'TL') + ')<input type="number" name="tutar" step="0.01" min="0" required></label></div><p class="lp-hata" hidden></p>' +
        '<div class="lp-alt"><button type="submit" class="dg dg--ana">Ekle</button><button type="button" class="dg" data-geri>Vazgeç</button></div></form>',
        function (k) {
          k.querySelector('[data-geri]').addEventListener('click', function () { planPanel(p.id); });
          k.querySelector('form').addEventListener('submit', function (e) {
            e.preventDefault(); var fm = e.target, tur = parseFloat(fm.tutar.value);
            if (!fm.vade.value || !(tur > 0)) return hata(k, 'Tarih ve tutar zorunlu.');
            L.api('POST', API, { aksiyon: 'taksit_olustur', plan_id: p.id, vade_tarihi: fm.vade.value, tutar: tur })
              .then(function () { L.bildir('Taksit eklendi.'); return yenile(); }).catch(function (x) { hata(k, x.message); });
          });
        });
    }
    function yeniPlanForm() {
      aktif = { tip: null, id: null };
      L.panel.ac(L.panel.ust('Yeni ödeme planı', 'Taksitler aylık olarak otomatik oluşturulur') +
        '<form class="lp-form" autocomplete="off"><label>Müşteri adı<input name="ad" required maxlength="100" placeholder="Ad Soyad"></label>' +
        '<label>Açıklama<input name="ac" placeholder="Sipariş / hizmet açıklaması"></label>' +
        '<div class="lp-ikili"><label>Toplam tutar<input type="number" name="tutar" step="0.01" min="0" required></label><label>Para birimi<select name="pb">' + pbSecenek('TL') + '</select></label></div>' +
        '<div class="lp-ikili"><label>Taksit sayısı<input type="number" name="ts" min="1" max="60" value="1" required></label><label>İlk vade tarihi<input type="date" name="bt" required value="' + bugunS + '"></label></div>' +
        '<p class="tk-onizle" id="tk-onizle"></p><p class="lp-hata" hidden></p>' +
        '<div class="lp-alt"><button type="submit" class="dg dg--ana">Oluştur</button><button type="button" class="dg" data-lp-kapat>İptal</button></div></form>',
        function (k) {
          var fm = k.querySelector('form'), on = k.querySelector('#tk-onizle');
          function onizle() {
            var tt = parseFloat(fm.tutar.value) || 0, ts = parseInt(fm.ts.value, 10) || 0;
            on.textContent = (tt > 0 && ts > 0) ? ts + ' taksit × ' + para(Math.round(tt / ts * 100) / 100, fm.pb.value) + ' = ' + para(tt, fm.pb.value) + ' (aylık)' : '';
          }
          fm.addEventListener('input', onizle); fm.addEventListener('change', onizle);
          fm.addEventListener('submit', function (e) {
            e.preventDefault(); var tt = parseFloat(fm.tutar.value), ts = parseInt(fm.ts.value, 10);
            if (!fm.ad.value.trim() || !(tt > 0) || !(ts >= 1) || !fm.bt.value) return hata(k, 'Tüm zorunlu alanları doldurun.');
            var btn = e.submitter; if (btn) btn.disabled = true;
            L.api('POST', API, { aksiyon: 'plan', musteri_adi: fm.ad.value.trim(), aciklama: fm.ac.value, toplam_tutar: tt, taksit_sayisi: ts, baslangic_tarihi: fm.bt.value, para_birimi: fm.pb.value })
              .then(function () { L.panel.kapat(); L.bildir('Plan oluşturuldu.'); return yukle(); })
              .catch(function (x) { hata(k, x.message); if (btn) btn.disabled = false; });
          });
        });
    }

    document.getElementById('tk-yeni').addEventListener('click', yeniPlanForm);
    L.satirAc(liste, taksitPanel);
    L.satirAc(planListe, planPanel);
    L.satirAc(document.getElementById('tk-takvim-kok'), taksitPanel);
    yukle();
  })();
  </script>
<?php ky_ui_bitir('odeme');
