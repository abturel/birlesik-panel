<?php
// Admin ana sayfasi (yalniz admin). Tum veri sunucudan gelir; tarayicida kalici veri tutulmaz.
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';

$veri = ky_ana_veri();
$sip = $veri['sip']; $oz = $veri['ozet'];
$bekleyen = ky_etiket_bekleyenler($sip);
$odeme = ky_odeme_ozeti();
$ad = (string)($_SESSION['ad'] ?? $_SESSION['kadi'] ?? 'Yönetici');
$ilkAd = explode(' ', trim($ad))[0];
$ara = trim((string)($_GET['ara'] ?? ''));
$sonuc = $ara !== '' ? ky_siparis_ara($ara) : [];

$sekmeler = [
  'geciken' => ['Geciken', array_values(array_filter($sip, static fn($o) => $o['fark'] !== null && $o['fark'] < 0)), $oz['geciken']],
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

  <!-- ETİKET ÇIKAR -->
  <section class="etiket" aria-labelledby="et-bas">
    <form class="et-sol" method="post" action="<?= $app('ac.php?m=etiket') ?>" id="etiket-form">
      <?= csrf_field() ?>
      <span class="ust-yazi"><?= ky_ui_ikon('etiket', 'i-sm') ?>Etiket &amp; üretim</span>
      <h2 id="et-bas">Etiket çıkar</h2>
      <p class="acik">WhatsApp’tan gelen satırı ya da ET satırını yapıştır; etiket aracı Toplu Liste’de açılır.</p>
      <textarea class="yapistir" name="liste" id="liste" rows="4" maxlength="20000" aria-label="Sipariş bilgisi" placeholder="ET-13 / Zeynep &amp; Emre / 14.12.2026 / Gold"></textarea>
      <div class="tanindi bos" id="tanindi" aria-live="polite">Henüz satır yok</div>
      <button type="submit" class="dg dg--ana dg--buyuk" id="et-gonder" disabled><?= ky_ui_ikon('indir') ?>Etiketi çıkar</button>
    </form>

    <div class="et-sag">
      <div class="bas">
        <h2>Etiket bekleyenler</h2><span class="say"><?= count($bekleyen) ?> sipariş · yaklaşan teslim önce</span>
        <span class="bosluk"></span><a href="<?= $app('ac.php?m=etiket-studyo') ?>">Etiket Stüdyosu<?= ky_ui_ikon('sag', 'i-sm') ?></a>
      </div>
<?php if (!$bekleyen): ?>
      <p class="bos-not">Bekleyen etiket yok.</p>
<?php else: ?>
      <div class="kuyruk" id="kuyruk">
<?php foreach (array_slice($bekleyen, 0, 6) as $o): [$cs, $ct] = ky_gecikme_cip($o['fark'], $o['tarih']); $satir = ky_etiket_satiri($o); ?>
        <div class="ks">
          <label class="kutu-sec"><input type="checkbox" data-satir="<?= ky_e($satir) ?>" aria-label="<?= ky_e($o['cift']) ?> seç"><span><?= ky_ui_ikon('tik') ?></span></label>
          <div class="et-on et--<?= 1 + $o['id'] % 4 ?>"><?= $onizle($o) ?></div>
          <div class="ad"><?= ky_e($o['cift']) ?><small><?= ky_e($o['no']) ?> · <?= ky_e($o['urun']) ?></small></div>
          <div class="kodsut"><?php if ($o['sablon_kod'] !== ''): ?><span class="kod"><?= ky_e($o['sablon_kod']) ?></span><?php endif; ?><?php if ($o['renk'] !== ''): ?><?= $o['sablon_kod'] !== '' ? ' · ' : '' ?><span class="folyo <?= $folyoSinif($o['renk']) ?>"><?= ky_e($o['renk']) ?></span><?php endif; ?></div>
          <span class="cip <?= ky_e($cs) ?>"><?= ky_e($ct) ?></span>
          <button type="button" class="dg dg--sade dg--ikon" data-tek="<?= ky_e($satir) ?>" aria-label="<?= ky_e($o['cift']) ?> için etiket çıkar"><?= ky_ui_ikon('indir') ?></button>
        </div>
<?php endforeach; ?>
      </div>
      <div class="et-alt">
        <span class="ozet" id="secili-ozet"><b>0 seçili</b><?= count($bekleyen) > 6 ? ' · ' . (count($bekleyen) - 6) . ' sipariş daha' : '' ?></span>
        <button type="button" class="dg dg--kucuk" id="hepsini-sec">Tümünü seç</button>
        <button type="button" class="dg dg--ana dg--kucuk" id="secilenleri-gonder" disabled><?= ky_ui_ikon('indir', 'i-sm') ?>Seçilenleri çıkar</button>
      </div>
<?php endif; ?>
    </div>
  </section>

  <div class="izgara">
    <section aria-labelledby="sip-bas">
      <div class="bas"><h2 id="sip-bas">Teslim durumu</h2><span class="say"><?= (int)$oz['aktif'] ?> açık sipariş</span><span class="bosluk"></span><a href="<?= $app('ac.php?m=siparisler') ?>">Tüm siparişler<?= ky_ui_ikon('sag', 'i-sm') ?></a></div>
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
<?php endif; foreach (array_slice($liste, 0, 8) as $o): [$cs, $ct] = ky_gecikme_cip($o['fark'], $o['tarih']); $hedef = $o['cift'] !== '' ? $o['cift'] : $o['no']; ?>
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
          <?php if ($o['cift'] !== ''): ?><button type="button" class="dg dg--sade dg--ikon" data-tek="<?= ky_e(ky_etiket_satiri($o)) ?>" aria-label="Etiket çıkar"><?= ky_ui_ikon('etiket') ?></button><?php else: ?><span></span><?php endif; ?>
        </div>
<?php endforeach; ?>
<?php if ($n > 8): ?>
        <p class="bos-not"><?= $n - 8 ?> sipariş daha var. <a href="<?= $app('ac.php?m=siparisler') ?>" style="color:var(--marka);font-weight:600">Tüm siparişler</a></p>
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
        <a class="nl" href="<?= $app('ac.php?m=siparisler') ?>"><span class="ak-ik"><?= ky_ui_ikon('saat') ?></span><p><b>Beklemede:</b> <?= (int)$oz['beklemede'] ?> sipariş</p></a>
<?php endif; ?>
      </div>
    </aside>
  </div>

<script>
(function () {
  var liste = document.getElementById('liste'), form = document.getElementById('etiket-form'), gonder = document.getElementById('et-gonder'), tan = document.getElementById('tanindi');
  function say() {
    var n = liste.value.split('\n').filter(function (s) { return s.trim() !== ''; }).length;
    gonder.disabled = n === 0;
    tan.className = 'tanindi' + (n ? '' : ' bos');
    tan.textContent = n ? n + ' satır hazır · Toplu Liste’de açılacak' : 'Henüz satır yok';
  }
  liste.addEventListener('input', say); say();
  function yolla(satirlar) { liste.value = satirlar.join('\n'); form.submit(); }
  document.addEventListener('click', function (e) {
    var t = e.target.closest ? e.target.closest('[data-tek]') : null;
    if (t) { yolla([t.getAttribute('data-tek')]); }
  });
  var kutular = [].slice.call(document.querySelectorAll('#kuyruk input[data-satir]')), ozet = document.getElementById('secili-ozet'), sg = document.getElementById('secilenleri-gonder'), hs = document.getElementById('hepsini-sec');
  var ek = ozet ? ozet.textContent.replace(/^\s*\d+ seçili/, '') : '';
  function guncelle() {
    var n = kutular.filter(function (k) { return k.checked; }).length;
    if (ozet) { ozet.textContent = ''; var b = document.createElement('b'); b.textContent = n + ' seçili'; ozet.appendChild(b); ozet.appendChild(document.createTextNode(ek)); }
    if (sg) sg.disabled = n === 0;
    if (hs) hs.textContent = n === kutular.length && n > 0 ? 'Seçimi kaldır' : 'Tümünü seç';
  }
  kutular.forEach(function (k) { k.addEventListener('change', guncelle); });
  if (hs) hs.addEventListener('click', function () { var hepsi = kutular.every(function (k) { return k.checked; }); kutular.forEach(function (k) { k.checked = !hepsi; }); guncelle(); });
  if (sg) sg.addEventListener('click', function () { yolla(kutular.filter(function (k) { return k.checked; }).map(function (k) { return k.getAttribute('data-satir'); })); });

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
