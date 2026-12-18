<?php
// Admin ana sayfasi = kontrol paneli (yalniz admin). Isin durumu bir bakista; her kart ilgili sayfaya gider.
// Etiket & Uretim araci kendi sayfasinda: etiket-uretim.php. Tum veri sunucudan, yalniz okuma.
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';
require __DIR__ . '/app/ana_panel.php';

$veri = ky_ana_veri();
$sip = $veri['sip']; $oz = $veri['ozet'];
$etiketSay = count(ky_etiket_bekleyenler($sip));
$odeme = ky_odeme_ozeti();
$pv = ky_panel_veri($sip);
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

// Ozet kartlari: [baslik, sayi, alt yazi, ikon, adres, vurgu]
$tk = $pv['taksit'];
$td = $pv['tedarikci'];
$odemeGec = $odeme['gec'] + $tk['gec'] + $td['gec_adet']; $odemeYakin = $odeme['yakin'] + $tk['yakin'] + $td['yakin_adet'];
$tlKisa = static fn(int $k): string => number_format($k / 100, 0, ',', '.') . ' ₺';
$odemeAlt = [];
if ($odemeGec > 0) $odemeAlt[] = $odemeGec . ' gecikmiş';
if ($odemeYakin > 0) $odemeAlt[] = $odemeYakin . ' bu hafta';
if (!$odemeAlt) $odemeAlt[] = $odeme['en_yakin'] ? 'sıradaki vade ' . ky_tarih_kisa($odeme['en_yakin']) : 'bekleyen yok';
$ik = $pv['ikas'];
$kpi = [
  ['Geciken', $oz['geciken'], 'teslim tarihi geçmiş', 'saat', 'siparisler.php?sekme=acil', $oz['geciken'] > 0 ? 'gec' : ''],
  ['Bugün teslim', $oz['bugun'], 'bugün çıkması gereken', 'takvim', 'siparisler.php?sekme=acil', $oz['bugun'] > 0 ? 'marka' : ''],
  ['Yarın', $oz['yarin'], 'yarın teslim', 'takvim', 'siparisler.php?sekme=hafta', ''],
  ['Açık sipariş', $oz['aktif'], $oz['beklemede'] . ' beklemede · ' . $oz['tarihsiz'] . ' tarihsiz', 'siparis', 'siparisler.php?sekme=tumu', ''],
  ['Etiket bekleyen', $etiketSay, 'etiketi çıkarılacak', 'etiket', 'etiket-uretim.php', ''],
  ['Kargoya hazır', $oz['hazir'], 'bugün gönderilen: ' . $pv['gonderilen_bugun'], 'kargo', 'ac.php?m=kargo', $oz['hazir'] > 0 ? 'tamam' : ''],
  ['Ödemeler', $odemeGec + $odemeYakin, implode(' · ', $odemeAlt), 'odeme', 'ac.php?m=odeme-takvimi', $odemeGec > 0 ? 'uyari' : ''],
  ['ikas', $ik['ok'] === false ? 'Hata' : 'Bağlı', 'son çekim ' . ky_zaman_kisa($ik['zaman']), 'magaza', 'ikas.php', $ik['ok'] === false ? 'uyari' : ''],
];
$haftaEn = 1; foreach ($pv['hafta'] as $g) $haftaEn = max($haftaEn, $g['hazirlanan'], $g['kargolanan']);
$gunAd = ['Paz', 'Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt'];
$bugunIst = $pv['hafta'] ? end($pv['hafta']) : ['hazirlanan' => 0, 'kargolanan' => 0];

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
    <a class="dg dg--yeni" href="<?= $app('siparis-yeni.php') ?>"><?= ky_ui_ikon('arti') ?>Yeni sipariş</a>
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
  <section class="kpi" aria-label="Özet">
<?php foreach ($kpi as [$b, $n, $alt, $ikon, $href, $vurgu]): ?>
    <a class="kpi-k<?= $vurgu !== '' ? ' kpi-k--' . $vurgu : '' ?>" href="<?= $app($href) ?>">
      <span class="kpi-ust"><?= ky_ui_ikon($ikon, 'i-sm') ?><?= ky_e($b) ?></span>
      <b><?= ky_e((string)$n) ?></b>
      <small><?= ky_e($alt) ?></small>
    </a>
<?php endforeach; ?>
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
          <a class="dg dg--sade dg--ikon" href="<?= $app('siparis-yeni.php?id=' . (int)$o['id']) ?>" aria-label="Siparişi aç"><?= ky_ui_ikon('sag') ?></a>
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
    </aside>
  </div>
  <section class="pano" aria-label="Atölye">
    <a class="pk" href="<?= $app('ac.php?m=siparisler') ?>">
      <div class="pk-bas"><?= ky_ui_ikon('tik', 'i-sm') ?><h2>Yapılacaklar</h2><span class="say"><?= count($pv['todo']) ?> açık</span></div>
<?php if (!$pv['todo']): ?>      <p class="bos-not">Açık iş yok.</p>
<?php else: ?>      <ul class="pk-liste"><?php foreach (array_slice($pv['todo'], 0, 5) as $t): ?><li><?= $t['acil'] ? '<span class="cip cip--bugun">acil</span> ' : '' ?><?= ky_e(mb_strimwidth((string)$t['gorev'], 0, 70, '…', 'UTF-8')) ?></li><?php endforeach; ?></ul>
<?php endif; ?>
    </a>
    <a class="pk" href="<?= $app('ac.php?m=personel') ?>">
      <div class="pk-bas"><?= ky_ui_ikon('personel', 'i-sm') ?><h2>Personel işleri</h2><span class="say">açık iş</span></div>
<?php if (!$pv['personel']): ?>      <p class="bos-not">Açık iş yok.</p>
<?php else: ?>      <ul class="pk-liste pk-kisi"><?php foreach (array_slice($pv['personel'], 0, 6) as $p): ?><li><span class="av av--<?= $p['ad'] === '' ? 'bos' : $avRenk[$p['id'] % 4] ?>"><?= $p['ad'] === '' ? '–' : ky_e(mb_strtoupper(mb_substr($p['ad'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span><span class="ad"><?= ky_e($p['ad'] !== '' ? $p['ad'] : 'Atanmamış') ?></span><?php if ($p['geciken']): ?><span class="cip cip--gec"><?= (int)$p['geciken'] ?> geciken</span><?php endif; ?><span class="n"><?= (int)$p['is'] ?></span></li><?php endforeach; ?></ul>
<?php endif; ?>
    </a>
    <a class="pk" href="<?= $app('ac.php?m=siparisler&sekme=rapor') ?>">
      <div class="pk-bas"><?= ky_ui_ikon('katman', 'i-sm') ?><h2>Son 7 gün</h2><span class="say"><?= (int)$pv['gonderilen_hafta'] ?> gönderildi</span></div>
      <div class="hafta" role="img" aria-label="Son 7 günde hazırlanan ve kargolanan">
<?php foreach ($pv['hafta'] as $t => $g): ?>
        <div class="hg" title="<?= ky_e(date('d.m', strtotime($t))) ?>: <?= (int)$g['hazirlanan'] ?> hazırlanan, <?= (int)$g['kargolanan'] ?> kargolanan"><div class="hg-c"><i class="h1" style="height:<?= (int)round($g['hazirlanan'] / $haftaEn * 100) ?>%"></i><i class="h2" style="height:<?= (int)round($g['kargolanan'] / $haftaEn * 100) ?>%"></i></div><small><?= $gunAd[(int)date('w', strtotime($t))] ?></small></div>
<?php endforeach; ?>
      </div>
      <p class="pk-not"><i class="lj h1"></i>hazırlanan <i class="lj h2"></i>kargolanan</p>
    </a>
    <a class="pk" href="<?= $app('ac.php?m=malzeme') ?>">
      <div class="pk-bas"><?= ky_ui_ikon('kutu', 'i-sm') ?><h2>Malzeme eksikleri</h2><span class="say"><?= count($pv['malzeme']) ?></span></div>
<?php if (!$pv['malzeme']): ?>      <p class="bos-not">Eksik yazılmamış.</p>
<?php else: ?>      <ul class="pk-liste"><?php foreach (array_slice($pv['malzeme'], 0, 4) as $m): ?><li><?= ky_e(mb_strimwidth((string)$m['not_metni'], 0, 70, '…', 'UTF-8')) ?><small><?= ky_e((string)$m['ekleyen_kullanici']) ?> · <?= ky_e(ky_zaman_kisa((string)$m['olusturma_tarihi'])) ?></small></li><?php endforeach; ?></ul>
<?php endif; ?>
    </a>
    <a class="pk" href="<?= $app('tedarikciler.php') ?>">
      <div class="pk-bas"><?= ky_ui_ikon('odeme', 'i-sm') ?><h2>Tedarikçi borçları</h2><span class="say">toplam <?= ky_e($tlKisa((int)$td['toplam'])) ?></span></div>
      <div class="pk-sayi"><div><b<?= $td['gecen'] > 0 ? ' class="pk-gec"' : '' ?>><?= ky_e($tlKisa((int)$td['gecen'])) ?></b><small>vadesi geçen<?= $td['gec_adet'] ? ' (' . (int)$td['gec_adet'] . ')' : '' ?></small></div><div><b><?= ky_e($tlKisa((int)$td['hafta'])) ?></b><small>bu hafta ödenecek</small></div></div>
<?php if ($td['en_yakin']): ?>      <p class="pk-not">Sıradaki vade <?= ky_e(ky_tarih_kisa($td['en_yakin'])) ?> · <?= (int)$td['tedarikci'] ?> tedarikçiye borç</p>
<?php endif; ?>
    </a>
    <a class="pk" href="<?= $app('ac.php?m=emanet') ?>">
      <div class="pk-bas"><?= ky_ui_ikon('magaza', 'i-sm') ?><h2>Emanetler</h2><span class="say"><?= (int)$pv['emanet']['cari'] ?> cari</span></div>
      <div class="pk-sayi"><div><b><?= (int)$pv['emanet']['verdik'] ?></b><small>verdiğimiz</small></div><div><b><?= (int)$pv['emanet']['aldik'] ?></b><small>aldığımız</small></div></div>
    </a>
    <a class="pk" href="<?= $app('ac.php?m=siparisler&bildirim=1') ?>">
      <div class="pk-bas"><?= ky_ui_ikon('zil', 'i-sm') ?><h2>Son bildirimler</h2><span class="say">bugün <?= (int)$pv['bildirim_bugun'] ?></span></div>
<?php if (!$pv['bildirim']): ?>      <p class="bos-not">Bildirim yok.</p>
<?php else: ?>      <ul class="pk-liste"><?php foreach ($pv['bildirim'] as $b): ?><li><?= ky_e(mb_strimwidth(trim((string)preg_replace('/\s+/u', ' ', (string)$b['mesaj'])), 0, 80, '…', 'UTF-8')) ?><small><?= ky_e(ky_zaman_kisa((string)$b['tarih'])) ?></small></li><?php endforeach; ?></ul>
<?php endif; ?>
    </a>
    <a class="pk" href="<?= $app('sosyal.php') ?>">
      <div class="pk-bas"><?= ky_ui_ikon('urun', 'i-sm') ?><h2>Ürün &amp; içerik</h2></div>
      <ul class="pk-liste pk-satir">
        <li><span>ikas son sipariş çekimi</span><b><?= ky_e(ky_zaman_kisa($ik['zaman'])) ?><?= $ik['ok'] === false ? ' · hata' : '' ?></b></li>
        <li><span>Ürün kataloğu</span><b><?= ky_e(ky_zaman_kisa($ik['urun'])) ?></b></li>
        <li><span>Sosyal medya paketi</span><b><?= (int)$pv['sosyal']['hazir'] ?> hazır<?= $pv['sosyal']['hata'] ? ' · ' . (int)$pv['sosyal']['hata'] . ' hata' : '' ?></b></li>
        <li><span>Paylaşılmayı bekleyen</span><b><?= (int)$pv['sosyal']['bekleyen'] ?></b></li>
      </ul>
    </a>
    <a class="pk" href="<?= $app('ac.php?m=duyurular') ?>">
      <div class="pk-bas"><?= ky_ui_ikon('ev', 'i-sm') ?><h2>Atölye ekranı</h2></div>
      <ul class="pk-liste pk-satir">
        <li><span>Aktif duyuru</span><b><?= (int)$pv['duyuru'] ?></b></li>
        <li><span>Bugün hazırlanan</span><b><?= (int)$bugunIst['hazirlanan'] ?></b></li>
        <li><span>Bugün gönderilen</span><b><?= (int)$pv['gonderilen_bugun'] ?></b></li>
      </ul>
    </a>
  </section>
<script>
(function () {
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
