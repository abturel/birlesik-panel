<?php
/**
 * ikas urun yazma anahtari + ac/kapa (app/ikas_yaz.php). Yalniz yonetici. Anahtar hicbir yanitta donmez (yalniz maske).
 *   GET  ?api=durum
 *   POST ?api=anahtar {client_id, client_secret} (kaydeder + test) | test | ac {acik} | stok {adet} | yayin {kanallar[], varsayilan} | sil   (X-CSRF-Token)
 */
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ikas_yaz.php';
$out = static function (array $d, int $kod = 200): never {
  http_response_code($kod); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
  echo json_encode($d, JSON_UNESCAPED_UNICODE); exit;
};
if (!ky_is_admin()) $out(['ok' => false, 'hata' => 'Yalnız yönetici.'], 403);
$api = (string)($_GET['api'] ?? '');
try {
  if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($api === 'durum') {
      $kan = []; try { require_once __DIR__ . '/app/urun_ekle.php'; $kan = array_values(array_filter(ue_magaza()['kanallar'] ?? [], static fn($k) => ($k['id'] ?? '') !== 'ADMIN' && ($k['type'] ?? '') !== 'ADMIN')); } catch (Throwable $e) {}
      $sec = iy_yayin_kanallari($kan);
      $out(['ok' => true, 'kanallar' => array_map(static fn($k) => ['id' => $k['id'], 'ad' => $k['name'], 'tur' => $k['type'], 'secili' => in_array($k['id'], $sec, true)], $kan)] + iy_durum());
    }
    $out(['ok' => false, 'hata' => 'bilinmeyen işlem'], 404);
  }
  ky_origin_guard();
  if (!csrf_valid()) $out(['ok' => false, 'hata' => 'Oturum süresi doldu, sayfayı yenileyin.'], 403);
  $b = json_decode((string)file_get_contents('php://input', false, null, 0, 10000), true) ?: [];
  switch ($api) {
    case 'anahtar':
      iy_anahtar_kaydet((string)($b['client_id'] ?? ''), (string)($b['client_secret'] ?? ''), (string)($_SESSION['kadi'] ?? ''));
      if (!ky_gelistirme()) iy_test();
      $out(['ok' => true] + iy_durum());
    case 'test':
      if (ky_gelistirme()) throw new RuntimeException('Geliştirme kopyası: ikas\'a bağlanılmaz.');
      if (!iy_tanimli()) throw new RuntimeException('Önce anahtarı girin.');
      iy_test(); $out(['ok' => true] + iy_durum());
    case 'ac': iy_ac_kapa(!empty($b['acik'])); $out(['ok' => true] + iy_durum());
    case 'stok': iy_stok_yaz((int)($b['adet'] ?? -1)); $out(['ok' => true] + iy_durum());
    case 'yayin': iy_yayin_yaz((array)($b['kanallar'] ?? []), !empty($b['varsayilan'])); $out(['ok' => true] + iy_durum());
    case 'sil': iy_anahtar_sil(); $out(['ok' => true] + iy_durum());
  }
  $out(['ok' => false, 'hata' => 'bilinmeyen işlem'], 404);
} catch (RuntimeException $e) {
  $out(['ok' => false, 'hata' => $e->getMessage()], 422);
} catch (Throwable $e) {
  error_log('ikas-yaz: ' . get_class($e));
  $out(['ok' => false, 'hata' => 'Sunucu hatası.'], 500);
}
