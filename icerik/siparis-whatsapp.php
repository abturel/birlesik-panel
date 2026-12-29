<?php
/**
 * Siparisi WhatsApp'a atma (app/whatsapp.php). Giris korumali, yalniz okuma; mesaj gondermez, loglamaz.
 *  POST id + csrf          -> JSON {ok, no, metin, urunler:[{ad, adet, resim, vekil}]}
 *  GET  id + resim=i       -> i. urunun resmi (siparisin ana gorseli diskten, yoksa ikas CDN'den; tarayici CORS'a takilirsa yedek). Adres istemciden alinmaz.
 */
require __DIR__ . '/app/auth.php';
require_login();
require_once __DIR__ . '/app/whatsapp.php';

header('X-Content-Type-Options: nosniff');
$id = (int)($_REQUEST['id'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && isset($_GET['resim'])) {
  $r = $id > 0 ? wa_resim_indir(db(), $id, max(0, (int)$_GET['resim'])) : null;
  if (!$r) { http_response_code(404); header('Cache-Control: no-store'); exit; }
  header('Content-Type: ' . $r[1]);
  header('Content-Length: ' . strlen($r[0]));
  header('Cache-Control: private, max-age=3600');
  header("Content-Security-Policy: default-src 'none'");
  echo $r[0];
  exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$cik = static function (array $d, int $kod = 200): never { http_response_code($kod); echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit; };
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') $cik(['ok' => false, 'hata' => 'Geçersiz istek.'], 405);
if (!csrf_valid()) $cik(['ok' => false, 'hata' => 'Oturum süresi doldu, sayfayı yenileyin.'], 403);
if ($id <= 0) $cik(['ok' => false, 'hata' => 'Sipariş yok.'], 400);
try {
  $p = wa_paket(db(), $id);
  if (!$p) $cik(['ok' => false, 'hata' => 'Sipariş bulunamadı.'], 404);
  $vekil = ky_app_url('siparis-whatsapp.php');
  foreach ($p['urunler'] as $i => &$u) $u['vekil'] = $u['resim'] !== '' ? $vekil . '?id=' . $id . '&resim=' . $i : '';
  unset($u);
  $cik(['ok' => true] + $p);
} catch (Throwable $e) {
  error_log('siparis-whatsapp.php: ' . get_class($e)); // icerik (kisisel veri) loglanmaz
  $cik(['ok' => false, 'hata' => 'Hazırlanamadı.'], 500);
}
