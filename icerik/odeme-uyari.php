<?php
/**
 * Odeme uyarisi API'si (yalniz yonetici; app/odeme_uyari.php). Kabuktaki ust bar + zorunlu pencere (assets/ui/odeme-uyari.js) kullanir.
 *   GET  ?api=liste            -> vadesi gelen/gecen kalemler (+3 gun icinde yaklasanlar), bu turun kalemleri, zorunlu mu
 *   GET  ?api=gecmis[&anahtar] -> Odendi / Kismi / Ertele gecmisi
 *   POST ?api=odendi | kismi   (multipart: anahtar, tarih, tutar, yontem, cek_vade, aciklama, dosya)
 *   POST ?api=ertele           (multipart ya da JSON: anahtar, yeni_tarih, sebep [istege bagli])
 *   POST ?api=kapat            -> pencere kapatildi; tekrar saati sonra yeniden hatirlatir
 */
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/odeme_uyari.php';
$pdo = db();
$out = static function (array $d, int $kod = 200): never {
  http_response_code($kod);
  header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff');
  echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit;
};
$liste = static function () use ($pdo): array {
  $k = ou_kalemler($pdo, td_bugun(), 3);
  $tur = ou_tur_kalemleri($k);
  if (!$tur && !empty($_SESSION['ou']['islenen'])) $_SESSION['ou'] = ['son' => time(), 'islenen' => []];
  $ac = array_values(array_filter($k, static fn($x) => $x['gun'] <= 0));
  return ['ok' => true, 'bugun' => td_bugun(), 'kalemler' => $ac, 'yakin' => array_values(array_filter($k, static fn($x) => $x['gun'] > 0)),
          'tur' => array_column($tur, 'anahtar'), 'ozet' => ou_ozet($k), 'bar' => ou_bar_metni(ou_ozet($k)), 'zorunlu' => ou_zorunlu_mu($k)];
};
$api = (string)($_GET['api'] ?? '');
try {
  if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($api === 'liste') $out($liste());
    if ($api === 'gecmis') $out(['ok' => true, 'gecmis' => ou_gecmis($pdo, isset($_GET['anahtar']) ? (string)$_GET['anahtar'] : null)]);
    $out(['ok' => false, 'hata' => 'bilinmeyen işlem'], 404);
  }
  ky_origin_guard();
  if (!csrf_valid()) $out(['ok' => false, 'hata' => 'Oturum süresi doldu, sayfayı yenileyin.'], 403);
  $kim = (string)($_SESSION['kadi'] ?? '');
  $b = $_POST;
  if (!$b && str_starts_with((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) $b = json_decode((string)file_get_contents('php://input', false, null, 0, 100000), true) ?: [];
  if ($api === 'kapat') { ou_tur_kapat(); $out(['ok' => true]); }
  $anahtar = (string)($b['anahtar'] ?? '');
  $sonuc = match ($api) {
    'odendi', 'kismi' => ['islem' => ou_odendi($pdo, $b, $_FILES['dosya'] ?? null, $kim, $api === 'kismi')],
    'ertele' => ou_ertele($pdo, $b, $kim),
    default => $out(['ok' => false, 'hata' => 'bilinmeyen işlem'], 404),
  };
  ou_tur_isle($anahtar, ou_kalemler($pdo, td_bugun()));
  $out(['ok' => true, 'sonuc' => $sonuc] + $liste());
} catch (RuntimeException $e) {
  $out(['ok' => false, 'hata' => $e->getMessage()], 422);
} catch (Throwable $e) {
  error_log('odeme uyari: ' . $e->getMessage());
  $out(['ok' => false, 'hata' => 'Sunucu hatası.'], 500);
}
