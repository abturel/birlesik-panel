<?php
/**
 * Atolye monitoru (1920x1080, koyu): 6 ortak sutun (Sirada, Etiket, Folyo, Montaj, Paket, Kargo), ustte kayan duyuru seridi,
 * altta canli hareket seridi. Tasarim: tasarim/monitor.html. 20 sn'de bir ?json=1 ile yenilenir (sayfa yenilenmez).
 * Giris: salt-okunur monitor anahtari (?k=..., DB'de yalniz SHA-256 ozeti; Admin -> monitor_ayar.php) ya da admin oturumu.
 * Yalniz monitor verisi okunur; musteri telefonu/adresi/fiyat bu dosyada hic secilmez. Sutun eslemesi: app/parca.php (ky_monitor_*).
 */
require __DIR__ . '/app/auth.php';
require __DIR__ . '/app/parca.php';

header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex');
header('Referrer-Policy: no-referrer'); // anahtar URL'de; baska sitelere sizmasin
header('Cache-Control: no-store');
$json = isset($_GET['json']);
$k = (string)($_GET['k'] ?? '');
$izin = ky_is_admin() || ($k !== '' && !ky_throttle_blocked(20, 900) && ky_monitor_anahtar_gecerli($k));
if (!$izin) {
  if ($k !== '') ky_throttle_fail('monitor-anahtar');
  http_response_code(403);
  if ($json) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok' => false, 'hata' => 'Erişim yok.']); }
  else { header('Content-Type: text/plain; charset=utf-8'); echo "403 - Monitör anahtarı gerekli."; }
  exit;
}

/** Monitor verisi: sutunlar (anahtar => kartlar), ozet, duyurular, hareketler. Musteri iletisim bilgisi YOK. */
function ky_monitor_veri(): array {
  $sip = ky_parca_zenginlestir(ky_ana_veri()['sip']);
  $sut = [];
  foreach (KY_MONITOR_SUTUNLAR as $a => $_) $sut[$a] = [];
  $bekle = 0;
  foreach ($sip as $o) {
    if ($o['bekle']) { $bekle++; continue; }
    $sut[ky_monitor_siparis_sutun($o)][] = $o;
  }
  $ozet = ky_ana_veri()['ozet'];
  $pdo = db();
  $duyuru = [];
  try { foreach ($pdo->query('SELECT baslik, icerik FROM duyurular WHERE aktif = 1 ORDER BY id DESC LIMIT 10') as $d) $duyuru[] = ['b' => (string)$d['baslik'], 'i' => (string)$d['icerik']]; } catch (Throwable $e) {}
  $hareket = [];
  try {
    $q = $pdo->query("SELECT g.tarih, g.kullanici_adi, g.degisen_alan, g.yeni_deger, s.siparis_no, s.musteri_adi, s.detaylar
                      FROM siparis_gecmis g JOIN siparisler s ON s.id = g.siparis_id ORDER BY g.id DESC LIMIT 8");
    $ad = ky_kullanici_adlari();
    foreach ($q as $r) {
      $ay = ky_detay_ayristir((string)$r['detaylar'], (string)$r['musteri_adi']);
      $cift = $ay['cift'] !== '' ? $ay['cift'] : (string)$r['musteri_adi'];
      $kim = $ad['kadi'][(string)$r['kullanici_adi']] ?? (string)$r['kullanici_adi'];
      $yeni = (string)$r['yeni_deger'];
      $metin = match ((string)$r['degisen_alan']) {
        'parca_ustlen' => "$cift · $yeni üstlendi",
        'parca_tamam' => "$cift · $yeni tamam",
        'parca_geri_ustlen' => "$cift · $yeni boşa alındı",
        'parca_geri_tamam' => "$cift · $yeni tamamı geri alındı",
        'oncelik' => "$cift · öncelik " . (KY_ONCELIK_AD[$yeni] ?? $yeni),
        'etkinlik_tarihi' => "$cift · söz tarihi güncellendi",
        default => "$cift · güncellendi",
      };
      $hareket[] = ['kim' => $kim, 'metin' => $metin, 'z' => (int)strtotime((string)$r['tarih'])];
    }
  } catch (Throwable $e) {}
  return ['sut' => $sut, 'ozet' => $ozet, 'bekle' => $bekle, 'duyuru' => $duyuru, 'hareket' => $hareket, 'bugun_biten' => count(ky_parca_bugun())];
}

function ky_monitor_once(int $z): string {
  $d = max(0, time() - $z);
  if ($d < 60) return 'şimdi';
  if ($d < 3600) return intdiv($d, 60) . ' dk önce';
  if ($d < 86400) return intdiv($d, 3600) . ' sa önce';
  return intdiv($d, 86400) . ' gün önce';
}

/** Parca cipi: tamam / yapiyor (kim) / bosta */
function ky_monitor_cip(array $p): string {
  $s = $p['durum'] === 'tamam' ? 'tamam' : ($p['durum'] === 'ustlendi' ? 'yap' : 'bos');
  $k = $p['durum'] === 'ustlendi' ? ' · ' . $p['kim'] : ($p['durum'] === 'tamam' && $p['kim'] !== '' ? ' · ' . $p['kim'] : '');
  return '<span class="pc pc--' . $s . '">' . ky_e($p['ad'] . $k) . '</span>';
}

function ky_monitor_parcalar(array $v): array {
  $o = $v['ozet'];
  $kargo = count($v['sut']['kargo']);
  $ust = '<div class="oz oz--gec"><svg class="i"><use href="#i-uyari"/></svg><b>' . (int)$o['geciken'] . '</b><span>gecikmede</span></div>'
       . '<div class="oz oz--bugun"><svg class="i"><use href="#i-saat"/></svg><b>' . (int)$o['bugun'] . '</b><span>bugün teslim</span></div>'
       . '<div class="oz oz--tamam"><svg class="i"><use href="#i-kargo"/></svg><b>' . $kargo . '</b><span>kargoya hazır</span></div>';
  $ikon = ['sira' => 'sira', 'etiket' => 'etiket', 'folyo' => 'makas', 'montaj' => 'hediye', 'paket' => 'kutu', 'kargo' => 'kargo'];
  $pano = '';
  foreach (KY_MONITOR_SUTUNLAR as $a => $ad) {
    $l = $v['sut'][$a];
    $pano .= '<section class="sutun' . ($a === 'kargo' ? ' hazir' : '') . '" data-toplam="' . count($l) . '"><div class="sb"><svg class="i"><use href="#i-' . $ikon[$a] . '"/></svg><h2>' . ky_e($ad) . '</h2><em>' . count($l) . '</em></div>';
    $kap = 12; // en fazla; ekrana sigan kadarini monitor.js birakir, kalani "+N siparis daha" olur
    foreach (array_slice($l, 0, $kap) as $s) {
      $f = $s['fark'];
      if ($a === 'kargo') { $sinif = 'hazir'; $yazi = 'KARGOYA HAZIR'; $ic = 'tik'; }
      elseif ($f === null) { $sinif = ''; $yazi = 'TARİH YOK'; $ic = ''; }
      elseif ($f < 0) { $sinif = 'gec'; $yazi = min(99, -$f) . ' GÜN GECİKTİ'; $ic = 'uyari'; }
      elseif ($f === 0) { $sinif = 'bugun'; $yazi = 'BUGÜN'; $ic = 'saat'; }
      elseif ($f === 1) { $sinif = 'yarin'; $yazi = 'YARIN'; $ic = ''; }
      else { $sinif = ''; $yazi = mb_strtoupper(ky_tarih_kisa($s['tarih']), 'UTF-8'); $ic = ''; }
      $ad2 = $s['cift'] !== '' ? $s['cift'] : $s['musteri'];
      $pano .= '<article class="kart ' . $sinif . '"><div class="kh"><span class="tarih">' . ($ic ? '<svg class="i"><use href="#i-' . $ic . '"/></svg>' : '') . ky_e($yazi) . '</span></div>'
             . '<h3>' . ky_e($ad2) . '</h3><p><span class="urun">' . ky_e($s['urun']) . '</span><span class="no">#' . ky_e($s['no']) . '</span></p>';
      if ($s['uyari'] !== '') $pano .= '<div class="not"><svg class="i"><use href="#i-not"/></svg>' . ky_e(mb_strimwidth($s['uyari'], 0, 70, '…', 'UTF-8')) . '</div>';
      if ($a !== 'kargo' && $s['parcalar']) $pano .= '<div class="parca">' . implode('', array_map('ky_monitor_cip', $s['parcalar'])) . '</div>';
      $pano .= '</article>';
    }
    if (!$l) $pano .= '<div class="bos">Boş</div>';
    $pano .= '</section>';
  }
  $duyuru = '';
  if ($v['duyuru']) {
    $parca = '';
    foreach ($v['duyuru'] as $d) $parca .= '<span class="dy-oge"><b>' . ky_e($d['b']) . '</b>' . ($d['i'] !== '' ? ' ' . ky_e($d['i']) : '') . '</span>';
    $duyuru = '<div class="dy-ic"><svg class="i"><use href="#i-zil"/></svg><div class="dy-kayan"><div class="dy-sera" style="--sn:' . max(30, mb_strlen(strip_tags($parca)) / 5) . 's">' . $parca . $parca . '</div></div></div>';
  }
  $serit = '<span class="canli">Canlı</span>';
  foreach (array_slice($v['hareket'], 0, 3) as $h) $serit .= '<span class="hr"><b>' . ky_e($h['kim']) . '</b> · ' . ky_e($h['metin']) . ' · ' . ky_e(ky_monitor_once($h['z'])) . '</span>';
  if (!$v['hareket']) $serit .= '<span class="hr">Henüz işlem yok</span>';
  $serit .= '<span class="sag">Bugün biten parça <b>' . (int)$v['bugun_biten'] . '</b>' . ($v['bekle'] > 0 ? ' · Beklemede <b>' . (int)$v['bekle'] . '</b>' : '') . '</span>';
  return ['ust' => $ust, 'pano' => $pano, 'duyuru' => $duyuru, 'serit' => $serit];
}

$veri = ky_monitor_veri();
$p = ky_monitor_parcalar($veri);
if ($json) {
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['ok' => true, 'ust' => $p['ust'], 'pano' => $p['pano'], 'duyuru' => $p['duyuru'], 'serit' => $p['serit']], JSON_UNESCAPED_UNICODE); exit;
}
$app = static fn(string $x) => ky_e(ky_app_url($x));
$v = static fn(string $f) => '?v=' . (int)@filemtime(__DIR__ . '/assets/ui/' . $f);
header('Content-Type: text/html; charset=utf-8');
?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=1920">
<meta name="robots" content="noindex,nofollow">
<meta name="referrer" content="no-referrer">
<title>Atölye monitörü · KY Home</title>
<link rel="icon" href="data:,">
<link rel="stylesheet" href="<?= $app('assets/ui/ortak.css') ?>">
<link rel="stylesheet" href="<?= $app('assets/ui/monitor.css') . $v('monitor.css') ?>">
</head>
<body>
<script src="<?= $app('assets/ui/ikonlar.js') ?>"></script>
<div class="ekran" id="ekran" data-yenile="<?= ky_e('?json=1' . ($k !== '' ? '&k=' . rawurlencode($k) : '')) ?>">
  <div class="duyuru" id="duyuru"<?= $p['duyuru'] === '' ? ' hidden' : '' ?>><?= $p['duyuru'] ?></div>
  <header class="ust">
    <div class="marka"><i>KY</i><div><b>Atölye</b><span id="tarih-yazi"><?= ky_e(ky_bugun_yazi()) ?></span></div></div>
    <div class="ozet" id="ozet"><?= $p['ust'] ?></div>
    <div class="saat"><b id="saat"><?= date('H:i') ?></b><span>son güncelleme <span id="son">…</span></span></div>
  </header>
  <main class="pano" id="pano"><?= $p['pano'] ?></main>
  <footer class="serit" id="serit"><?= $p['serit'] ?></footer>
</div>
<script src="<?= $app('assets/ui/monitor.js') . $v('monitor.js') ?>"></script>
</body>
</html>
