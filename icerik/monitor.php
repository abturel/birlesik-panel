<?php
/**
 * Atolye monitoru (1920x1080, koyu): tek siparis LISTESI (yapilmasi gerekenler, ky_siparis_sirala sirasiyla; sayfa sayfa doner), ustte kayan duyuru seridi,
 * altta canli hareket seridi. Tasarim: tasarim/monitor.html. 20 sn'de bir ?json=1 ile yenilenir (sayfa yenilenmez).
 * Giris: salt-okunur monitor anahtari (?k=..., DB'de yalniz SHA-256 ozeti; Admin -> monitor_ayar.php) ya da admin oturumu.
 * Yalniz monitor verisi okunur; musteri telefonu/adresi/fiyat bu dosyada hic secilmez.
 */
require __DIR__ . '/app/auth.php';
require __DIR__ . '/app/parca.php';

header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex');
header('Referrer-Policy: no-referrer'); // anahtar URL'de; baska sitelere sizmasin
header('Cache-Control: no-store');
$json = isset($_GET['json']);
$k = (string)($_GET['k'] ?? '');
$izin = ky_is_admin() || ($k !== '' && !ky_throttle_blocked(20, 900, 'monitor-anahtar') && ky_monitor_anahtar_gecerli($k));
if (!$izin) {
  if ($k !== '') ky_throttle_fail('monitor-anahtar');
  http_response_code(403);
  if ($json) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok' => false, 'hata' => 'Erişim yok.']); }
  else { header('Content-Type: text/plain; charset=utf-8'); echo "403 - Monitör anahtarı gerekli."; }
  exit;
}

/** Monitor verisi: yapilmasi gereken siparisler (ky_siparis_sirala sirasi), duyurular, hareketler. Musteri iletisim bilgisi YOK. */
function ky_monitor_veri(): array {
  $sip = ky_parca_zenginlestir(ky_ana_veri()['sip']); // zaten tek kuralla sirali (beklemede olanlar sonda)
  $liste = [];
  $bekle = 0;
  $adim = ['etiket' => 0, 'folyo' => 0, 'paket' => 0]; // is seridinde sirasi gelmis siparisler (ky_is_seridi)
  foreach ($sip as $o) {
    if ($o['bekle']) { $bekle++; continue; }
    $sr = ky_serit_siradaki($o['serit'] ?? []);
    if ($sr && isset($adim[$sr['k']])) $adim[$sr['k']]++;
    if ($o['hazir']) continue;
    if ($o['parcalar'] && !array_filter($o['parcalar'], static fn($x) => $x['durum'] !== 'tamam')) continue; // hepsi tamam
    $liste[] = $o;
  }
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
  return ['liste' => $liste, 'bekle' => $bekle, 'adim' => $adim, 'duyuru' => $duyuru, 'hareket' => $hareket, 'bugun_biten' => count(ky_parca_bugun())];
}

function ky_monitor_once(int $z): string {
  $d = max(0, time() - $z);
  if ($d < 60) return 'şimdi';
  if ($d < 3600) return intdiv($d, 60) . ' dk önce';
  if ($d < 86400) return intdiv($d, 3600) . ' sa önce';
  return intdiv($d, 86400) . ' gün önce';
}

/** Parca: bitmis (soluk + tik) / yapiliyor ("Cikolata · Devran", vurgulu) / bosta (cerceveli "bekliyor") */
function ky_monitor_cip(array $p): string {
  if ($p['durum'] === 'tamam') return '<span class="pc pc--tamam"><svg class="i"><use href="#i-tik"/></svg>' . ky_e($p['ad']) . '</span>';
  if ($p['durum'] === 'ustlendi') return '<span class="pc pc--yap"><b>' . ky_e($p['ad']) . '</b> · ' . ky_e($p['kim']) . '</span>';
  return '<span class="pc pc--bos">' . ky_e($p['ad']) . ' <em>bekliyor</em></span>';
}

function ky_monitor_parcalar(array $v): array {
  $acil = 0; $pano = '';
  foreach ($v['liste'] as $i => $s) {
    $sev = ky_aciliyet($s['fark'], (string)$s['oncelik'], false);
    if ($sev === 0) $acil++;
    $f = $s['fark'];
    if ($f === null) $r = 'Tarih yok';
    elseif ($f < 0) $r = min(99, -$f) . ' gün geçti';
    elseif ($f === 0) $r = 'Bugün';
    else $r = $f . ' gün kaldı';
    $ad = $s['cift'] !== '' ? $s['cift'] : $s['musteri'];
    $pano .= '<article class="sat sev' . $sev . ($f !== null && $f < 0 ? ' gec' : '') . '"><div class="sn">' . ($i + 1) . '</div>'
           . '<div class="rz"><span>' . ky_e($r) . '</span>' . ($s['tarih'] ? '<small>' . ky_e(ky_tarih_kisa($s['tarih'])) . '</small>' : '') . '</div>'
           . '<div class="gv">' . ky_urun_gorsel($s['gorsel'], $s['urun'], 72, 'ug--mn') . '<div class="gv-m"><h3>' . ky_e($ad) . '</h3><p>' . ky_e($s['urun']) . ' <i>#' . ky_e($s['no']) . '</i></p>' . ($s['not'] ? '<p class="nt">' . ky_e(mb_strimwidth(implode(' · ', $s['not']), 0, 110, '…', 'UTF-8')) . '</p>' : '') . ky_serit_html($s['serit'] ?? [], 'is-serit--mn') . '</div></div>'
           . '<div class="pr">' . ($s['parcalar'] ? implode('', array_map('ky_monitor_cip', $s['parcalar'])) : '<span class="pc pc--bos">Parça tanımsız</span>');
    if ($s['uyari'] !== '') $pano .= '<div class="not"><svg class="i"><use href="#i-not"/></svg>' . ky_e(mb_strimwidth($s['uyari'], 0, 80, '…', 'UTF-8')) . '</div>';
    $pano .= '</div></article>';
  }
  if ($pano === '') $pano = '<div class="bos">Yapılacak sipariş yok</div>';
  $ust = '<div class="oz oz--gec"><b>' . $acil . '</b><span>acil</span></div>'
       . '<div class="oz"><b>' . count($v['liste']) . '</b><span>bekleyen sipariş</span></div>';
  // Is sirasi: etiket -> folyo -> (uretim) -> paket. Sifir olan gosterilmez.
  foreach (['etiket' => 'etiket bekliyor', 'folyo' => 'folyo bekliyor', 'paket' => 'paket bekliyor'] as $k => $y)
    if (!empty($v['adim'][$k])) $ust .= '<div class="oz oz--adim"><b>' . (int)$v['adim'][$k] . '</b><span>' . $y . '</span></div>';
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
<link rel="stylesheet" href="<?= $app('assets/ui/ortak.css') . $v('ortak.css') ?>">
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
  <main class="liste" id="pano"><?= $p['pano'] ?></main>
  <div class="sayfa" id="sayfa" hidden></div>
  <footer class="serit" id="serit"><?= $p['serit'] ?></footer>
</div>
<script src="<?= $app('assets/ui/gorsel.js') ?>"></script>
<script src="<?= $app('assets/ui/monitor.js') . $v('monitor.js') ?>"></script>
</body>
</html>
