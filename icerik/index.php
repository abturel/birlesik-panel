<?php
// Admin ana sayfasi (yalniz admin). Tum veri sunucudan gelir; tarayicida kalici veri tutulmaz.
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';

$veri = ky_ana_veri();
$sip = $veri['sip']; $oz = $veri['ozet'];
$bekleyen = ky_etiket_bekleyenler($sip);
$gonderilen = ky_etiket_gonderilenler($sip);
$cariler = ky_cariler();
$odeme = ky_odeme_ozeti();
$ad = (string)($_SESSION['ad'] ?? $_SESSION['kadi'] ?? 'Yönetici');
$ilkAd = explode(' ', trim($ad))[0];
$ara = trim((string)($_GET['ara'] ?? ''));
$sonuc = $ara !== '' ? ky_siparis_ara($ara) : [];

$sekmeler = [
  'geciken' => ['Geciken', array_values(array_filter($sip, static fn($o) => $o['geciken'])), $oz['geciken']],
  'bugun'   => ['Bugün', array_values(array_filter($sip, static fn($o) => $o['fark'] === 0)), $oz['bugun']],
  'yarin'   => ['Yarın', array_values(array_filter($sip, static fn($o) => $o['fark'] === 1)), $oz['yarin']],
  'tumu'    => ['Tümü', $sip, $oz['aktif']],
];
$ilk = 'tumu';
foreach (['geciken', 'bugun', 'yarin'] as $k) if ($sekmeler[$k][2] > 0) { $ilk = $k; break; }
$asamaSatirlari = [
  ['Sırada', 'sira', $oz['sirada'], ''],
  ['Üretimde', 'katman', $oz['uretimde'], ' yogun'],
  ['Folyo bekleyen', 'makas', $oz['folyo_bekleyen'], ''],
  ['Beklemede', 'saat', $oz['beklemede'], ''],
  ['Kargoya hazır', 'kargo', $oz['hazir'], ' hazir'],
];
$en = max(1, ...array_column($asamaSatirlari, 2));
$avRenk = ['e', 'h', 'm', 's'];
$app = static fn(string $p) => ky_e(ky_app_url($p));

$ozetYazi = [];
if ($oz['bugun'] > 0) $ozetYazi[] = '<b>' . $oz['bugun'] . ' sipariş bugün teslim</b>';
if ($oz['yarin'] > 0) $ozetYazi[] = $oz['yarin'] . ' sipariş yarın';
$ozetYazi[] = $oz['geciken'] . ' sipariş gecikmede';

/** Etiket onizlemesi: "Ayşe & Ahmet" -> iki satir */
$onizle = static function (array $o): string {
  $p = preg_split('/\s*&\s*/u', $o['cift'], 2);
  $kisa = $o['tarih'] ? date('d.m', strtotime($o['tarih'])) : '';
  return ky_e($p[0]) . (isset($p[1]) ? '<br>&amp; ' . ky_e($p[1]) : '') . ($kisa !== '' ? '<small>' . ky_e($kisa) . '</small>' : '');
};
$folyoSinif = static fn(string $r): string => ['Gold' => 'folyo--altin', 'Gümüş' => 'folyo--gumus', 'Rose Gold' => 'folyo--rose'][$r] ?? '';

ky_ui_baslat('Ana sayfa', 'ana');
?>
  <header class="ust">
    <div>
      <h1><?= ky_e(ky_selam()) ?> <?= ky_e($ilkAd) ?></h1>
      <p><?= ky_e(ky_bugun_yazi()) ?> · <?= implode(', ', $ozetYazi) ?></p>
    </div>
    <form class="alan" method="get" action="<?= $app('index.php') ?>" role="search">
      <?= ky_ui_ikon('ara') ?><input name="ara" value="<?= ky_e($ara) ?>" placeholder="Sipariş no, isim" maxlength="60" aria-label="Sipariş ara" id="ust-ara" autocomplete="off"><span class="kbd">Ctrl K</span>
    </form>
    <a class="dg dg--ikon zil-nokta" href="<?= $app('ac.php?m=siparisler&bildirim=1') ?>" aria-label="Bildirimler"><?= ky_ui_ikon('zil') ?></a>
    <a class="dg dg--yeni" href="<?= $app('ac.php?m=siparisler&yeni=1') ?>"><?= ky_ui_ikon('arti') ?>Yeni sipariş</a>
  </header>

<?php if ($ara !== ''): ?>
  <section class="sonuc" aria-labelledby="sn-bas">
    <div class="bas"><h2 id="sn-bas">“<?= ky_e($ara) ?>” için sonuçlar</h2><span class="say"><?= count($sonuc) ?> sipariş</span></div>
<?php if (!$sonuc): ?>
    <p class="bos-not">Eşleşen sipariş yok.</p>
<?php endif; foreach ($sonuc as $r): $ay = ky_detay_ayristir((string)$r['detaylar'], (string)$r['musteri_adi']); $hedef = $ay['cift'] !== '' ? $ay['cift'] : (string)$r['siparis_no']; ?>
    <a class="sonuc-sat" href="<?= $app('ac.php?m=siparisler&ara=' . rawurlencode($hedef)) ?>"><b><?= ky_e($r['siparis_no']) ?></b><span><?= ky_e($ay['cift'] ?: $r['musteri_adi']) ?></span><small><?= ky_e($r['urun_tipi']) ?><?= $ay['tarih'] ? ' · ' . ky_e(ky_tarih_tr($ay['tarih'])) : '' ?></small></a>
<?php endforeach; ?>
  </section>
<?php endif; ?>

  <!-- ETİKET & ÜRETİM -->
  <section class="etiket" aria-labelledby="et-bas">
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
<?php foreach (array_slice($bekleyen, 0, 6) as $o): [$cs, $ct] = ky_gecikme_cip($o['fark'], $o['tarih'], $o['hazir']); $satir = ky_etiket_satiri($o); ?>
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
        <span class="ozet" id="secili-ozet"><b>0 seçili</b><?= count($bekleyen) > 6 ? ' · ' . (count($bekleyen) - 6) . ' sipariş daha' : '' ?></span>
        <button type="button" class="dg dg--kucuk" id="hepsini-sec">Tümünü seç</button>
        <button type="button" class="dg dg--ana dg--kucuk" id="secilenleri-gonder" disabled><?= ky_ui_ikon('indir', 'i-sm') ?>Seçilenleri çıkar</button>
      </div>
<?php endif; ?>
<?php if ($gonderilen): ?>
      <details class="gonderilen">
        <summary>Etiketi çıkarılanlar <b><?= count($gonderilen) ?></b></summary>
<?php foreach (array_slice($gonderilen, 0, 8) as $o): ?>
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

  <div class="izgara">
    <section aria-labelledby="sip-bas">
      <div class="bas"><h2 id="sip-bas">Teslim durumu</h2><span class="say"><?= (int)$oz['aktif'] ?> açık sipariş</span><span class="bosluk"></span><a href="<?= $app('siparisler.php') ?>">Tüm siparişler<?= ky_ui_ikon('sag', 'i-sm') ?></a></div>
      <div class="sekme" role="tablist">
<?php foreach ($sekmeler as $k => $s): ?>
        <button type="button" role="tab" data-sekme="<?= $k ?>" class="<?= $k === $ilk ? 'on' : '' ?>" aria-selected="<?= $k === $ilk ? 'true' : 'false' ?>"><?= ky_e($s[0]) ?> <b><?= (int)$s[2] ?></b></button>
<?php endforeach; ?>
      </div>
<?php foreach ($sekmeler as $k => $s): $liste = $s[1]; $n = $s[2]; ?>
      <div class="tablo panel-liste" data-panel="<?= $k ?>" role="tabpanel"<?= $k === $ilk ? '' : ' hidden' ?>>
        <div class="sat baslik"><span>Sipariş</span><span>Müşteri / Çift</span><span>Ürün</span><span>Aşama</span><span>Teslim</span><span></span><span></span></div>
<?php if (!$liste): ?>
        <p class="bos-not">Bu grupta sipariş yok.</p>
<?php endif; foreach (array_slice($liste, 0, 8) as $o): [$cs, $ct] = ky_gecikme_cip($o['fark'], $o['tarih'], $o['hazir']); $hedef = $o['cift'] !== '' ? $o['cift'] : $o['no']; ?>
        <div class="sat">
          <div class="no"><?= ky_e($o['no']) ?><?php if ($o['kaynak'] !== ''): ?><small><?= ky_e($o['kaynak']) ?></small><?php endif; ?></div>
          <div class="musteri"><a href="<?= $app('ac.php?m=siparisler&ara=' . rawurlencode($hedef)) ?>"><b><?= ky_e($o['cift'] ?: $o['musteri']) ?></b></a><?php if ($o['cift'] !== '' && !preg_match('/^ky-\d/i', $o['musteri'])): ?><small><?= ky_e($o['musteri']) ?></small><?php endif; ?></div>
          <div class="urun-hucre"><?= ky_e($o['urun']) ?><?php if ($o['uyari'] !== ''): ?><div class="uyari-not"><?= ky_ui_ikon('uyari') ?><?= ky_e(mb_strimwidth($o['uyari'], 0, 48, '…', 'UTF-8')) ?></div><?php endif; ?></div>
          <div class="asama-hucre"><div class="iz" aria-hidden="true"><?php
            $t = max(0, min(6, $o['toplam'])); $su = $o['hazir'] ? -1 : $o['biten'];
            for ($x = 0; $x < $t; $x++) echo '<span class="' . ($o['hazir'] || $x < $o['biten'] ? 'ok' : ($x === $su ? 'su' : '')) . '"></span>';
          ?></div><div class="asama-ad"><?= ky_e($o['asama']) ?></div></div>
          <span class="cip <?= ky_e($cs) ?>"><?= ky_e($ct) ?></span>
          <?php if ($o['atanan'] !== ''): ?><span class="av av--<?= $avRenk[$o['atanan_id'] % 4] ?>" title="<?= ky_e($o['atanan']) ?>"><?= ky_e(mb_strtoupper(mb_substr($o['atanan'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span><?php else: ?><span></span><?php endif; ?>
          <?php if ($o['cift'] !== ''): ?><button type="button" class="dg dg--sade dg--ikon" data-id="<?= (int)$o['id'] ?>" data-tek="<?= ky_e(ky_etiket_satiri($o)) ?>" aria-label="Etiket çıkar"><?= ky_ui_ikon('etiket') ?></button><?php else: ?><span></span><?php endif; ?>
        </div>
<?php endforeach; ?>
<?php if ($n > 8): ?>
        <p class="bos-not"><?= $n - 8 ?> sipariş daha var. <a href="<?= $app('siparisler.php') ?>" style="color:var(--marka);font-weight:600">Tüm siparişler</a></p>
<?php endif; ?>
      </div>
<?php endforeach; ?>
    </section>

    <aside>
      <div class="bas"><h2>Aşama özeti</h2><span class="say"><?= (int)$oz['aktif'] ?> açık iş</span></div>
      <div class="akis">
<?php foreach ($asamaSatirlari as $as): ?>
        <div class="ak<?= $as[3] ?>"><span class="ak-ik"><?= ky_ui_ikon($as[1]) ?></span><div><b><?= ky_e($as[0]) ?></b><div class="cubuk"><i style="width:<?= (int)round($as[2] / $en * 100) ?>%"></i></div></div><span class="n"><?= (int)$as[2] ?></span></div>
<?php endforeach; ?>
      </div>
      <div class="not-list">
        <a class="nl" href="<?= $app('ac.php?m=odeme-takvimi') ?>"><span class="ak-ik"><?= ky_ui_ikon('takvim') ?></span><p><b>Ödeme takvimi:</b> <?php
          $par = [];
          if ($odeme['gec'] > 0) $par[] = $odeme['gec'] . ' ödeme gecikmiş';
          if ($odeme['yakin'] > 0) $par[] = '7 gün içinde ' . $odeme['yakin'] . ' ödeme';
          if (!$par) $par[] = $odeme['en_yakin'] ? 'sıradaki vade ' . ky_tarih_kisa($odeme['en_yakin']) : 'bekleyen ödeme yok';
          echo ky_e(implode(', ', $par));
        ?></p></a>
        <a class="nl" href="<?= $app('ac.php?m=kargo') ?>"><span class="ak-ik"><?= ky_ui_ikon('kargo') ?></span><p><b>Kargo:</b> <?= (int)$oz['hazir'] ?> sipariş kargoya hazır</p></a>
<?php if ($oz['beklemede'] > 0): ?>
        <a class="nl" href="<?= $app('siparisler.php?sekme=beklemede') ?>"><span class="ak-ik"><?= ky_ui_ikon('saat') ?></span><p><b>Beklemede:</b> <?= (int)$oz['beklemede'] ?> sipariş</p></a>
<?php endif; ?>
      </div>
    </aside>
  </div>

<?php require_once __DIR__ . '/app/depo.php'; echo ky_depo_boot('ana'); ?>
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
  function yolla(satirlar, idler) { liste.value = satirlar.join('\n'); document.getElementById('et-ids').value = (idler || []).join(','); form.submit(); }
  document.addEventListener('click', function (e) {
    var t = e.target.closest ? e.target.closest('[data-tek]') : null;
    if (t) { yolla([t.getAttribute('data-tek')], [t.getAttribute('data-id')]); }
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
  if (sg) sg.addEventListener('click', function () { (function () { var sec = kutular.filter(function (k) { return k.checked; }); yolla(sec.map(function (k) { return k.getAttribute('data-satir'); }), sec.map(function (k) { return k.getAttribute('data-id'); })); })(); });

  /* ---- Özel model baskı: PDF'i etiket aracının kendi kodu üretir (gizli iframe + postMessage) ---- */
  (function () {
    var ET = <?= json_encode(ky_app_url('modules/etiket/index.php'), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var $ = function (id) { return document.getElementById(id); };
    var birak = $('birak'), dosya = $('ozel-dosya'), listeEl = $('ozel-liste'), adet = $('ozel-adet'), cari = $('ozel-cari'),
        yeniBtn = $('ozel-yeni'), yeniKutu = $('ozel-yeni-kutu'), yAd = $('ozel-yc-ad'), durum = $('ozel-durum'), uret = $('ozel-uret');
    var dosyalar = [], yeni = false, calisiyor = false, sonUrl = null;
    // Taslak sunucuda (api/ozel-baski.php): dosyalar, adet, cari ve son PDF baska cihazdan da acilir
    var OB = <?= json_encode(ky_app_url('api/ozel-baski.php'), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>, CSRF = <?= json_encode(csrf_token()) ?>, sonPdf = null, alanZaman = null;
    function obIste(islem, govde) {
      var o = { method: govde ? 'POST' : 'GET', credentials: 'same-origin', headers: { 'Accept': 'application/json' } };
      if (govde) { o.headers['X-CSRF-Token'] = CSRF; if (govde instanceof FormData) o.body = govde; else { o.headers['Content-Type'] = 'application/json'; o.body = JSON.stringify(govde); } }
      return fetch(OB + '?islem=' + islem, o).then(function (r) { return r.json().catch(function () { return null; }).then(function (j) { if (!r.ok || !j || !j.ok) throw new Error((j && j.error) || ('HTTP ' + r.status)); return j; }); });
    }
    function obUrl(id, indir) { return OB + '?islem=dosya&id=' + encodeURIComponent(id) + (indir ? '&indir=1' : ''); }
    function dosyaAl(d) { return fetch(obUrl(d.id), { credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.blob(); }).then(function (b) { return { id: d.id, name: d.ad, file: new File([b], d.ad, { type: b.type }) }; }); }
    function alanlariKaydet() {
      clearTimeout(alanZaman);
      alanZaman = setTimeout(function () {
        obIste('alanlar', { adet: parseInt(adet.value, 10) || 1, cari: cari.value, yeni: yeni ? { ad: yAd.value, tel: $('ozel-yc-tel').value, fiyat: $('ozel-yc-fiyat').value } : null })
          .catch(function (e) { yaz('Seçimler sunucuya kaydedilemedi: ' + e.message, 'hata'); });
      }, 600);
    }
    function pdfGoster(p) {
      sonPdf = p; if (!p) return;
      durum.hidden = false; durum.className = 'ozel-durum tamam'; durum.textContent = '';
      var t = document.createElement('span'); t.textContent = 'Son PDF: ' + (p.sayfa || '?') + ' sayfa' + (p.cari ? ' · ' + p.cari : '') + ' · ' + (p.zaman || '') + '. ';
      var a = document.createElement('a'); a.href = obUrl(p.id, true); a.className = 'dg dg--kucuk'; a.id = 'ozel-indir'; a.textContent = 'PDF’i indir';
      var y = document.createElement('button'); y.type = 'button'; y.className = 'dg dg--kucuk dg--sade'; y.textContent = 'Yeni baskı (dosyaları temizle)';
      y.addEventListener('click', function () {
        if (!confirm('Yüklenen tasarımlar ve son PDF sunucudan silinsin mi?')) return;
        obIste('temizle', {}).then(function () { dosyalar = []; sonPdf = null; adet.value = 1; durum.hidden = true; ciz(); }).catch(function (e) { yaz(e.message, 'hata'); });
      });
      durum.appendChild(t); durum.appendChild(a); durum.appendChild(document.createTextNode(' ')); durum.appendChild(y);
    }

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
        x.addEventListener('click', function () { dosyalar.splice(i, 1); ciz(); if (f.id) obIste('sil', { id: f.id }).catch(function (e) { yaz('Sunucudan silinemedi: ' + e.message, 'hata'); }); });
        s.appendChild(x); listeEl.appendChild(s);
      });
      birak.classList.toggle('dolu', dosyalar.length > 0);
      gecerli();
    }
    function ekle(liste) {
      var fd = new FormData(), yeniler = [];
      [].forEach.call(liste, function (f) {
        if (/^image\//.test(f.type) || /\.(png|jpe?g|webp|gif|zip)$/i.test(f.name)) { fd.append('dosya[]', f, f.name); yeniler.push(f); }
      });
      if (!yeniler.length) return;
      yaz('Dosyalar sunucuya yükleniyor…'); uret.disabled = true;
      obIste('yukle', fd).then(function (j) {
        var bilinen = {}; dosyalar.forEach(function (d) { if (d.id) bilinen[d.id] = 1; });
        var gelen = j.t.dosyalar.filter(function (d) { return !bilinen[d.id]; });
        gelen.forEach(function (d, i) { var f = yeniler.find(function (x) { return x.name === d.ad; }) || yeniler[i]; dosyalar.push({ id: d.id, name: d.ad, file: f }); });
        if (j.hatalar && j.hatalar.length) yaz(j.hatalar.join(' · '), 'hata'); else if (sonPdf) pdfGoster(sonPdf); else durum.hidden = true;
        ciz();
      }).catch(function (e) { yaz('Yüklenemedi: ' + e.message, 'hata'); gecerli(); });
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
    adet.addEventListener('input', function () { gecerli(); alanlariKaydet(); }); cari.addEventListener('change', function () { gecerli(); alanlariKaydet(); });
    yAd.addEventListener('input', function () { gecerli(); alanlariKaydet(); });
    $('ozel-yc-tel').addEventListener('input', alanlariKaydet); $('ozel-yc-fiyat').addEventListener('input', alanlariKaydet);
    yeniBtn.addEventListener('click', function () {
      yeni = !yeni; yeniKutu.hidden = !yeni; cari.disabled = yeni; yeniBtn.textContent = yeni ? 'Var olan cari' : '+ Yeni cari';
      if (yeni) yAd.focus(); gecerli(); alanlariKaydet();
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
          var veri = { ky: 'ozel-baski', files: dosyalar.map(function (d) { return d.file; }), adet: parseInt(adet.value, 10) || 1 };
          if (yeni) veri.yeniCari = { name: yAd.value.trim(), phone: $('ozel-yc-tel').value, price: $('ozel-yc-fiyat').value }; else veri.cariId = cari.value;
          fr.contentWindow.postMessage(veri, location.origin);
        } else if (d.tip === 'durum') { yaz(d.m + '…');
        } else if (d.tip === 'hata') { kapat(); yaz(d.m, 'hata');
        } else if (d.tip === 'bitti') {
          var blob = new Blob([d.bytes], { type: 'application/pdf' }); sonUrl = URL.createObjectURL(blob);
          cariyiGuncelle(d.cariler || [], d.cari && d.cari.id);
          if (yeni) { yeniBtn.click(); }
          durum.hidden = false; durum.className = 'ozel-durum tamam'; durum.textContent = '';
          var t = document.createElement('span'); t.textContent = d.sheets + ' sayfa PDF hazır · ' + (d.cari && d.cari.name || '') + ' carisine kaydedildi' + (d.kayit ? '' : ' (sunucu kaydı doğrulanamadı, Etiket aracında cariyi kontrol et)') + '. PDF sunucuya kaydediliyor… ';
          var a = document.createElement('a'); a.href = sonUrl; a.download = d.fname || 'ky-home-baski.pdf'; a.className = 'dg dg--kucuk'; a.id = 'ozel-indir'; a.textContent = 'PDF’i indir';
          durum.appendChild(t); durum.appendChild(a);
          kapat(); a.click();
          var pf = new FormData(); pf.append('pdf', blob, d.fname || 'ky-home-baski.pdf'); pf.append('ad', d.fname || 'ky-home-baski.pdf'); pf.append('sayfa', d.sheets || 0); pf.append('cari', (d.cari && d.cari.name) || '');
          obIste('pdf', pf).then(function (j) { pdfGoster(j.t.pdf); alanlariKaydet(); }).catch(function (e) { t.textContent = t.textContent.replace('PDF sunucuya kaydediliyor… ', 'PDF sunucuya kaydedilemedi (' + e.message + '); bu cihazdan indir. '); });
        }
      }
      window.addEventListener('message', al);
      zamanAsimi = setTimeout(function () { if (!bitti) { kapat(); yaz('Etiket aracı açılamadı. Sayfayı yenileyip tekrar dene.', 'hata'); } }, 40000);
      document.body.appendChild(fr);
    });
    // Kaldigin yerden: sunucudaki taslagi yukle
    ciz();
    obIste('durum').then(function (j) {
      var t = j.t; adet.value = t.adet || 1;
      if (t.yeni && t.yeni.ad) { yeniBtn.click(); yAd.value = t.yeni.ad; $('ozel-yc-tel').value = t.yeni.tel || ''; $('ozel-yc-fiyat').value = t.yeni.fiyat || '0'; }
      else if (t.cari) cari.value = t.cari;
      if (t.pdf) pdfGoster(t.pdf);
      if (!t.dosyalar.length) { gecerli(); return; }
      yaz(t.dosyalar.length + ' tasarım sunucudan getiriliyor…');
      return Promise.all(t.dosyalar.map(dosyaAl)).then(function (l) { dosyalar = l; if (t.pdf) pdfGoster(t.pdf); else durum.hidden = true; ciz(); });
    }).catch(function (e) { yaz('Kayıtlı taslak getirilemedi: ' + e.message, 'hata'); });
  })();

  var sek = [].slice.call(document.querySelectorAll('[data-sekme]')), paneller = [].slice.call(document.querySelectorAll('[data-panel]'));
  sek.forEach(function (b) {
    b.addEventListener('click', function () {
      var k = b.getAttribute('data-sekme');
      sek.forEach(function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-selected', on ? 'true' : 'false'); });
      paneller.forEach(function (p) { p.hidden = p.getAttribute('data-panel') !== k; });
    });
  });
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); document.getElementById('ust-ara').focus(); }
  });
})();
</script>
<?php ky_ui_bitir('ana');
