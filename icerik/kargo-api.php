<?php
/**
 * Yurtici Kargo (app/kargo.php). Yalniz yonetici. Kullanici/sifre hicbir yanitta donmez (yalniz maske).
 *   GET  ?api=durum | taslak&ids=1,2 | liste
 *   POST ?api=ayar {...} | test {odeme} | kullanici_sil {odeme} | ac {id, t:{ad,tel,adres,il,ilce,desi,parca,odeme,aciklama}}
 *        | iptal {id} | sorgula {id} | basildi {ids[]}          (X-CSRF-Token)
 */
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/kargo.php';
$out = static function (array $d, int $kod = 200): never {
  http_response_code($kod); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
  echo json_encode($d, JSON_UNESCAPED_UNICODE); exit;
};
if (!ky_is_admin()) $out(['ok' => false, 'hata' => 'Yalnız yönetici.'], 403);
$api = (string)($_GET['api'] ?? '');
$pdo = db();
$kim = (string)($_SESSION['kadi'] ?? '');
$idler = static fn($v) => array_values(array_unique(array_filter(array_map('intval', is_array($v) ? $v : explode(',', (string)$v)), static fn($x) => $x > 0)));
try {
  if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($api === 'durum') $out(['ok' => true] + kg_durum());
    if ($api === 'taslak') {
      $ids = $idler($_GET['ids'] ?? '');
      if (!$ids || count($ids) > 100) $out(['ok' => false, 'hata' => 'Sipariş seçin (en fazla 100).'], 400);
      $d = kg_durum();
      $out(['ok' => true, 'taslaklar' => kg_taslaklar($pdo, $ids), 'ortam' => $d['ortam'], 'hazir' => $d['hazir'], 'eksik' => $d['eksik'], 'iller' => KG_ILLER,
            'odeme' => ['gonderici' => kg_odeme_acik('gonderici'), 'alici' => kg_odeme_acik('alici')], 'tablo' => kg_tablo_var($pdo)]);
    }
    if ($api === 'liste') $out(['ok' => true, 'liste' => kg_liste($pdo), 'ortam' => kg_ortam()]);
    $out(['ok' => false, 'hata' => 'bilinmeyen işlem'], 404);
  }
  ky_origin_guard();
  if (!csrf_valid()) $out(['ok' => false, 'hata' => 'Oturum süresi doldu, sayfayı yenileyin.'], 403);
  $b = json_decode((string)file_get_contents('php://input', false, null, 0, 20000), true) ?: [];
  $odeme = ($b['odeme'] ?? '') === 'alici' ? 'alici' : 'gonderici';
  switch ($api) {
    case 'ayar':
      kg_ayar_kaydet($b, $kim);
      $out(['ok' => true] + kg_durum());
    case 'test':
      $t = kg_test($odeme);
      $out(['ok' => true, 'sonuc' => $t] + kg_durum());
    case 'kullanici_sil':
      kg_kullanici_sil($odeme);
      $out(['ok' => true] + kg_durum());
    case 'ac':
      $d = kg_durum();
      if (!$d['hazir']) throw new RuntimeException('Önce Ayarlar › Kargo: ' . implode(', ', $d['eksik']) . '.');
      $r = kg_gonderi_ac($pdo, (int)($b['id'] ?? 0), (array)($b['t'] ?? []), $kim);
      $out($r + ['ortam' => kg_ortam()], $r['ok'] ? 200 : 422);
    case 'iptal':
      $r = kg_iptal($pdo, (int)($b['id'] ?? 0), $kim);
      $out($r, $r['ok'] ? 200 : 422);
    case 'sorgula':
      $r = kg_sorgula($pdo, (int)($b['id'] ?? 0));
      $out($r, $r['ok'] ? 200 : 422);
    case 'basildi':
      $ids = $idler($b['ids'] ?? []);
      if ($ids) $pdo->prepare('UPDATE kargo_gonderi SET basim = basim + 1 WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')')->execute($ids);
      $out(['ok' => true]);
  }
  $out(['ok' => false, 'hata' => 'bilinmeyen işlem'], 404);
} catch (RuntimeException $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  $out(['ok' => false, 'hata' => $e->getMessage()], 422);
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  error_log('kargo-api: ' . get_class($e) . ' ' . $e->getLine());
  $out(['ok' => false, 'hata' => 'Sunucu hatası.'], 500);
}
