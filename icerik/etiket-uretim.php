<?php
// Etiket & Uretim: ozel model baski, isim/tarih etiketi ve etiket bekleyenler (eskiden ana sayfadaydi). Yalniz admin.
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';

$sip = ky_ana_veri()['sip'];
$bekleyen = ky_etiket_bekleyenler($sip);
$gonderilen = ky_etiket_gonderilenler($sip);
$cariler = ky_cariler();
$app = static fn(string $p) => ky_e(ky_app_url($p));
/** Etiket onizlemesi: "Ayşe & Ahmet" -> iki satir */
$onizle = static function (array $o): string {
  $p = preg_split('/\s*&\s*/u', $o['cift'], 2);
  $kisa = $o['tarih'] ? date('d.m', strtotime($o['tarih'])) : '';
  return ky_e($p[0]) . (isset($p[1]) ? '<br>&amp; ' . ky_e($p[1]) : '') . ($kisa !== '' ? '<small>' . ky_e($kisa) . '</small>' : '');
};
$folyoSinif = static fn(string $r): string => ['Gold' => 'folyo--altin', 'Gümüş' => 'folyo--gumus', 'Rose Gold' => 'folyo--rose'][$r] ?? '';

ky_ui_baslat('Etiket & Üretim', 'etiket');
?>
  <header class="ust">
    <div>
      <h1>Etiket &amp; Üretim</h1>
      <p><b><?= count($bekleyen) ?> sipariş etiket bekliyor</b> · özel model baskı PDF'i ya da isim/tarih etiketi</p>
    </div>
    <span class="bosluk"></span>
    <a class="dg dg--kucuk" href="<?= $app('ac.php?m=etiket') ?>"><?= ky_ui_ikon('etiket', 'i-sm') ?>Etiket aracı</a>
    <a class="dg dg--kucuk" href="<?= $app('ac.php?m=etiket-studyo') ?>">Etiket stüdyosu</a>
    <a class="dg dg--kucuk" href="<?= $app('ac.php?m=folyo-tepsi') ?>"><?= ky_ui_ikon('makas', 'i-sm') ?>Tepsi folyo</a>
    <a class="dg dg--kucuk" href="<?= $app('ac.php?m=folyo-kesim') ?>"><?= ky_ui_ikon('makas', 'i-sm') ?>Çiçek-çikolata folyo</a>
  </header>

  <!-- ETİKET & ÜRETİM -->
  <section class="etiket etiket--sayfa" aria-labelledby="et-bas">
    <div class="et-sol">
      <span class="ust-yazi"><?= ky_ui_ikon('etiket', 'i-sm') ?>Etiket &amp; üretim</span>
      <div class="et-sek" role="tablist" aria-label="Üretim türü">
        <button type="button" role="tab" data-etsek="ozel" class="on" aria-selected="true">Özel model baskı</button>
        <button type="button" role="tab" data-etsek="isim" aria-selected="false">İsim/tarih etiketi</button>
      </div>

      <div class="et-panel" data-etpanel="ozel" role="tabpanel">
        <h2 id="et-bas">Özel model baskı</h2>
        <p class="acik">Tasarımları bırak; 329 × 483 mm, 8 × 11 = 88’lik baskı PDF’i hazırlanır ve cariye yazılır.</p>
        <div class="birak" id="birak" tabindex="0" role="button" aria-label="Tasarım görsellerini ya da ZIP dosyasını seç">
          <?= ky_ui_ikon('indir', 'i-lg') ?>
          <b>Görselleri ya da ZIP’i buraya bırak</b>
          <span>Telefonda dokun, dosya seç</span>
        </div>
        <input type="file" id="ozel-dosya" accept="image/*,.zip,application/zip" multiple hidden>
        <div class="dosyalar" id="ozel-liste" aria-live="polite"></div>
        <div class="ozel-alanlar">
          <label class="ozel-k">Her tasarımdan kaç sayfa (88’lik)<input type="number" id="ozel-adet" value="1" min="1" max="99" inputmode="numeric"></label>
          <label class="ozel-k">Cari
            <span class="cari-sat"><select id="ozel-cari"><option value="">— Cari seçin —</option><?php foreach ($cariler as $c): ?><option value="<?= ky_e($c['id']) ?>"><?= ky_e($c['name']) ?></option><?php endforeach; ?></select>
            <button type="button" class="dg dg--kucuk" id="ozel-yeni">+ Yeni cari</button></span>
          </label>
        </div>
        <div class="yeni-cari" id="ozel-yeni-kutu" hidden>
          <label class="ozel-k">Cari adı<input type="text" id="ozel-yc-ad" maxlength="80" placeholder="Örn. Gül Çiçekçilik"></label>
          <div class="iki">
            <label class="ozel-k">Telefon (ops.)<input type="text" id="ozel-yc-tel" maxlength="30" inputmode="tel"></label>
            <label class="ozel-k">Sayfa fiyatı TL (ops.)<input type="number" id="ozel-yc-fiyat" step="0.01" min="0" value="0" inputmode="decimal"></label>
          </div>
        </div>
        <div class="ozel-durum" id="ozel-durum" aria-live="polite" hidden></div>
        <button type="button" class="dg dg--ana dg--buyuk" id="ozel-uret" disabled><?= ky_ui_ikon('yazici', 'i-sm') ?>Baskı PDF oluştur</button>
      </div>

      <form class="et-panel" data-etpanel="isim" method="post" action="<?= $app('ac.php?m=etiket') ?>" id="etiket-form" hidden>
        <?= csrf_field() ?>
        <input type="hidden" name="ids" id="et-ids" value="">
        <h2>İsim/tarih etiketi</h2>
        <p class="acik">WhatsApp’tan gelen satırı ya da ET satırını yapıştır; etiket aracı Toplu Liste’de açılır.</p>
        <textarea class="yapistir" name="liste" id="liste" rows="4" maxlength="20000" aria-label="Sipariş bilgisi" placeholder="ET-13 / Zeynep &amp; Emre / 14.12.2026 / Gold"></textarea>
        <div class="tanindi bos" id="tanindi" aria-live="polite">Henüz satır yok</div>
        <button type="submit" class="dg dg--ana dg--buyuk" id="et-gonder" disabled><?= ky_ui_ikon('indir') ?>Etiketi çıkar</button>
      </form>
    </div>

    <div class="et-sag">
      <div class="bas">
        <h2>Etiket bekleyenler</h2><span class="say"><?= count($bekleyen) ?> sipariş · yaklaşan teslim önce</span>
        <span class="bosluk"></span><a href="<?= $app('ac.php?m=etiket-studyo') ?>">Etiket Stüdyosu<?= ky_ui_ikon('sag', 'i-sm') ?></a>
      </div>
<?php if (!$bekleyen): ?>
      <p class="bos-not">Bekleyen etiket yok.</p>
<?php else: ?>
      <div class="kuyruk" id="kuyruk">
<?php foreach ($bekleyen as $o): [$cs, $ct] = ky_gecikme_cip($o['fark'], $o['tarih'], $o['hazir']); $satir = ky_etiket_satiri($o); ?>
        <div class="ks">
          <label class="kutu-sec"><input type="checkbox" data-id="<?= (int)$o['id'] ?>" data-satir="<?= ky_e($satir) ?>" aria-label="<?= ky_e($o['cift']) ?> seç"><span><?= ky_ui_ikon('tik') ?></span></label>
          <div class="et-on et--<?= 1 + $o['id'] % 4 ?>"><?= $onizle($o) ?></div>
          <div class="ad"><?= ky_e($o['cift']) ?><small><?= ky_e($o['no']) ?> · <?= ky_e($o['urun']) ?><?= $o['etiket_sayfa'] !== null ? ' · ' . (int)$o['etiket_sayfa'] . ' sayfa' : '' ?></small></div>
          <div class="kodsut"><?php if ($o['sablon_kod'] !== ''): ?><span class="kod"><?= ky_e($o['sablon_kod']) ?></span><?php endif; ?><?php if ($o['renk'] !== ''): ?><?= $o['sablon_kod'] !== '' ? ' · ' : '' ?><span class="folyo <?= $folyoSinif($o['renk']) ?>"><?= ky_e($o['renk']) ?></span><?php endif; ?></div>
          <span class="cip <?= ky_e($cs) ?>"><?= ky_e($ct) ?></span>
          <button type="button" class="dg dg--sade dg--ikon" data-id="<?= (int)$o['id'] ?>" data-tek="<?= ky_e($satir) ?>" aria-label="<?= ky_e($o['cift']) ?> için etiket çıkar"><?= ky_ui_ikon('indir') ?></button>
        </div>
<?php endforeach; ?>
      </div>
      <div class="et-alt">
        <span class="ozet" id="secili-ozet"><b>0 seçili</b></span>
        <button type="button" class="dg dg--kucuk" id="hepsini-sec">Tümünü seç</button>
        <button type="button" class="dg dg--ana dg--kucuk" id="secilenleri-gonder" disabled><?= ky_ui_ikon('indir', 'i-sm') ?>Seçilenleri çıkar</button>
      </div>
<?php endif; ?>
<?php if ($gonderilen): ?>
      <details class="gonderilen">
        <summary>Etiketi çıkarılanlar <b><?= count($gonderilen) ?></b></summary>
<?php foreach (array_slice($gonderilen, 0, 30) as $o): ?>
        <form class="gs" method="post" action="<?= $app('ac.php?m=etiket') ?>">
          <?= csrf_field() ?><input type="hidden" name="eylem" value="geri_al"><input type="hidden" name="ids" value="<?= (int)$o['id'] ?>">
          <span><b><?= ky_e($o['cift']) ?></b> <small><?= ky_e($o['no']) ?></small></span>
          <button type="submit" class="dg dg--sade dg--kucuk">Geri al</button>
        </form>
<?php endforeach; ?>
      </details>
<?php endif; ?>
    </div>
  </section>


<?php require_once __DIR__ . '/app/depo.php'; echo ky_depo_boot('ana'); ?>
<script src="<?= $app('assets/ui/etiket-baski.js') ?>?v=<?= (int)@filemtime(__DIR__ . '/assets/ui/etiket-baski.js') ?>" data-api="<?= $app('modules/atolye/api/etiket_zip_olustur.php') ?>" data-arac="<?= $app('modules/etiket/index.php') ?>"></script>
<script>
(function () {
  var liste = document.getElementById('liste'), form = document.getElementById('etiket-form'), gonder = document.getElementById('et-gonder'), tan = document.getElementById('tanindi');
  function say() {
    var n = liste.value.split('\n').filter(function (s) { return s.trim() !== ''; }).length;
    gonder.disabled = n === 0;
    tan.className = 'tanindi' + (n ? '' : ' bos');
    tan.textContent = n ? n + ' satır hazır · Toplu Liste’de açılacak' : 'Henüz satır yok';
  }
  // Yapistirilan satirlar sunucuda (baska cihazdan devam); gonderilince temizlenir
  if (!liste.value && KYDepo.getItem('ana_etiket_liste')) liste.value = KYDepo.getItem('ana_etiket_liste');
  liste.addEventListener('input', function () { say(); if (liste.value.trim()) KYDepo.setItem('ana_etiket_liste', liste.value); else KYDepo.removeItem('ana_etiket_liste'); });
  form.addEventListener('submit', function () { KYDepo.removeItem('ana_etiket_liste'); if (KYDepo.simdiKaydet) KYDepo.simdiKaydet(); });
  say();
  // Etiket -> onizleme + duzeltme + kaliba dizilmis baski PDF'i / yazdir (etiket-baski.js); pencere yoksa eski yol (etiket araci)
  function baski(idler, yedek) {
    if (!window.kyEtiketBaski) return yedek();
    window.kyEtiketBaski.ac(idler, { yedek: function (atla) { // sablonu olmayanlar: eski yol (metin satiri -> etiket araci)
      var k = kutular.filter(function (x) { return atla.indexOf(+x.getAttribute('data-id')) >= 0; });
      if (!k.length) { var t = document.querySelector('[data-tek][data-id="' + atla[0] + '"]'); if (t) return yolla([t.getAttribute('data-tek')], [atla[0]]); return; }
      yolla(k.map(function (x) { return x.getAttribute('data-satir'); }), k.map(function (x) { return x.getAttribute('data-id'); }));
    }, bitti: function () { KYDepo.removeItem('ana_etiket_secim'); if (KYDepo.simdiKaydet) KYDepo.simdiKaydet(); setTimeout(function () { location.reload(); }, 300); } });
  }
  function yolla(satirlar, idler) { liste.value = satirlar.join('\n'); document.getElementById('et-ids').value = (idler || []).join(','); form.submit(); }
  document.addEventListener('click', function (e) {
    var t = e.target.closest ? e.target.closest('[data-tek]') : null;
    if (t) { baski([t.getAttribute('data-id')], function () { yolla([t.getAttribute('data-tek')], [t.getAttribute('data-id')]); }); }
  });
  var kutular = [].slice.call(document.querySelectorAll('#kuyruk input[data-satir]')), ozet = document.getElementById('secili-ozet'), sg = document.getElementById('secilenleri-gonder'), hs = document.getElementById('hepsini-sec');
  var ek = ozet ? ozet.textContent.replace(/^\s*\d+ seçili/, '') : '';
  function guncelle() {
    var n = kutular.filter(function (k) { return k.checked; }).length;
    if (ozet) { ozet.textContent = ''; var b = document.createElement('b'); b.textContent = n + ' seçili'; ozet.appendChild(b); ozet.appendChild(document.createTextNode(ek)); }
    if (sg) sg.disabled = n === 0;
    if (hs) hs.textContent = n === kutular.length && n > 0 ? 'Seçimi kaldır' : 'Tümünü seç';
  }
  try { var eskiSec = JSON.parse(KYDepo.getItem('ana_etiket_secim') || '[]'); kutular.forEach(function (k) { if (eskiSec.indexOf(k.getAttribute('data-id')) >= 0) k.checked = true; }); } catch (e) {}
  function secimYaz() { var ids = kutular.filter(function (k) { return k.checked; }).map(function (k) { return k.getAttribute('data-id'); }); if (ids.length) KYDepo.setItem('ana_etiket_secim', JSON.stringify(ids)); else KYDepo.removeItem('ana_etiket_secim'); }
  kutular.forEach(function (k) { k.addEventListener('change', function () { guncelle(); secimYaz(); }); });
  if (hs) hs.addEventListener('click', function () { var hepsi = kutular.every(function (k) { return k.checked; }); kutular.forEach(function (k) { k.checked = !hepsi; }); guncelle(); secimYaz(); });
  guncelle();
  if (sg) sg.addEventListener('click', function () { var sec = kutular.filter(function (k) { return k.checked; }); baski(sec.map(function (k) { return k.getAttribute('data-id'); }), function () { yolla(sec.map(function (k) { return k.getAttribute('data-satir'); }), sec.map(function (k) { return k.getAttribute('data-id'); })); }); });

  /* ---- Özel model baskı: PDF'i etiket aracının kendi kodu üretir (gizli iframe + postMessage) ---- */
  (function () {
    var ET = <?= json_encode(ky_app_url('modules/etiket/index.php'), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var $ = function (id) { return document.getElementById(id); };
    var birak = $('birak'), dosya = $('ozel-dosya'), listeEl = $('ozel-liste'), adet = $('ozel-adet'), cari = $('ozel-cari'),
        yeniBtn = $('ozel-yeni'), yeniKutu = $('ozel-yeni-kutu'), yAd = $('ozel-yc-ad'), durum = $('ozel-durum'), uret = $('ozel-uret');
    var dosyalar = [], yeni = false, calisiyor = false, sonUrl = null;

    // sekmeler
    [].forEach.call(document.querySelectorAll('[data-etsek]'), function (b) {
      b.addEventListener('click', function () {
        var k = b.getAttribute('data-etsek');
        [].forEach.call(document.querySelectorAll('[data-etsek]'), function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-selected', on ? 'true' : 'false'); });
        [].forEach.call(document.querySelectorAll('[data-etpanel]'), function (p) { p.hidden = p.getAttribute('data-etpanel') !== k; });
      });
    });

    function gecerli() {
      var n = dosyalar.length > 0 && (parseInt(adet.value, 10) || 0) >= 1;
      var c = yeni ? yAd.value.trim() !== '' : cari.value !== '';
      uret.disabled = calisiyor || !(n && c);
    }
    function ciz() {
      listeEl.textContent = '';
      dosyalar.forEach(function (f, i) {
        var s = document.createElement('span'); s.className = 'dosya';
        var a = document.createElement('i'); a.textContent = f.name; s.appendChild(a);
        var x = document.createElement('button'); x.type = 'button'; x.setAttribute('aria-label', f.name + ' kaldır'); x.textContent = '×';
        x.addEventListener('click', function () { dosyalar.splice(i, 1); ciz(); });
        s.appendChild(x); listeEl.appendChild(s);
      });
      birak.classList.toggle('dolu', dosyalar.length > 0);
      gecerli();
    }
    function ekle(liste) {
      [].forEach.call(liste, function (f) {
        if (/^image\//.test(f.type) || /\.(png|jpe?g|webp|gif|zip)$/i.test(f.name)) dosyalar.push(f);
      });
      ciz();
    }
    function yaz(m, tur) {
      durum.hidden = false; durum.className = 'ozel-durum' + (tur ? ' ' + tur : ''); durum.textContent = m;
    }
    birak.addEventListener('click', function () { dosya.click(); });
    birak.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); dosya.click(); } });
    dosya.addEventListener('change', function () { ekle(dosya.files); dosya.value = ''; });
    ['dragenter', 'dragover'].forEach(function (ev) { birak.addEventListener(ev, function (e) { e.preventDefault(); birak.classList.add('surukle'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { birak.addEventListener(ev, function (e) { e.preventDefault(); birak.classList.remove('surukle'); }); });
    birak.addEventListener('drop', function (e) { if (e.dataTransfer && e.dataTransfer.files) ekle(e.dataTransfer.files); });
    adet.addEventListener('input', gecerli); cari.addEventListener('change', gecerli); yAd.addEventListener('input', gecerli);
    yeniBtn.addEventListener('click', function () {
      yeni = !yeni; yeniKutu.hidden = !yeni; cari.disabled = yeni; yeniBtn.textContent = yeni ? 'Var olan cari' : '+ Yeni cari';
      if (yeni) yAd.focus(); gecerli();
    });

    function cariyiGuncelle(liste, secili) {
      cari.textContent = '';
      var o0 = document.createElement('option'); o0.value = ''; o0.textContent = '— Cari seçin —'; cari.appendChild(o0);
      liste.slice().sort(function (a, b) { return a.name.localeCompare(b.name, 'tr'); }).forEach(function (c) {
        var o = document.createElement('option'); o.value = c.id; o.textContent = c.name; cari.appendChild(o);
      });
      cari.value = secili || '';
    }

    uret.addEventListener('click', function () {
      if (calisiyor) return;
      calisiyor = true; uret.disabled = true; yaz('Etiket aracı hazırlanıyor…');
      if (sonUrl) { URL.revokeObjectURL(sonUrl); sonUrl = null; }
      var fr = document.createElement('iframe'), bitti = false, zamanAsimi;
      fr.src = ET; fr.tabIndex = -1; fr.setAttribute('aria-hidden', 'true'); fr.title = 'Etiket aracı (arka plan)';
      fr.style.cssText = 'position:fixed;left:-9999px;top:0;width:1100px;height:800px;border:0;visibility:hidden';
      function kapat() { bitti = true; clearTimeout(zamanAsimi); window.removeEventListener('message', al); if (fr.parentNode) fr.parentNode.removeChild(fr); calisiyor = false; gecerli(); }
      function al(e) {
        if (e.origin !== location.origin || e.source !== fr.contentWindow) return;
        var d = e.data; if (!d || d.ky !== 'ozel-baski-yanit' || bitti) return;
        if (d.tip === 'hazir') {
          clearTimeout(zamanAsimi); zamanAsimi = setTimeout(function () { if (!bitti) { kapat(); yaz('İşlem zaman aşımına uğradı. Sayfayı yenileyip tekrar dene.', 'hata'); } }, 300000);
          var veri = { ky: 'ozel-baski', files: dosyalar, adet: parseInt(adet.value, 10) || 1 };
          if (yeni) veri.yeniCari = { name: yAd.value.trim(), phone: $('ozel-yc-tel').value, price: $('ozel-yc-fiyat').value }; else veri.cariId = cari.value;
          fr.contentWindow.postMessage(veri, location.origin);
        } else if (d.tip === 'durum') { yaz(d.m + '…');
        } else if (d.tip === 'hata') { kapat(); yaz(d.m, 'hata');
        } else if (d.tip === 'bitti') {
          var blob = new Blob([d.bytes], { type: 'application/pdf' }); sonUrl = URL.createObjectURL(blob);
          cariyiGuncelle(d.cariler || [], d.cari && d.cari.id);
          if (yeni) { yeniBtn.click(); }
          durum.hidden = false; durum.className = 'ozel-durum tamam'; durum.textContent = '';
          var t = document.createElement('span'); t.textContent = d.sheets + ' sayfa PDF hazır · ' + (d.cari && d.cari.name || '') + ' carisine kaydedildi' + (d.kayit ? '' : ' (sunucu kaydı doğrulanamadı, Etiket aracında cariyi kontrol et)') + '. ';
          var a = document.createElement('a'); a.href = sonUrl; a.download = d.fname || 'ky-home-baski.pdf'; a.className = 'dg dg--kucuk'; a.id = 'ozel-indir'; a.textContent = 'PDF’i indir';
          durum.appendChild(t); durum.appendChild(a);
          kapat(); a.click();
        }
      }
      window.addEventListener('message', al);
      zamanAsimi = setTimeout(function () { if (!bitti) { kapat(); yaz('Etiket aracı açılamadı. Sayfayı yenileyip tekrar dene.', 'hata'); } }, 40000);
      document.body.appendChild(fr);
    });
    ciz();
  })();

})();
</script>
<?php ky_ui_bitir('etiket');
