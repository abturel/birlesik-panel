<?php
/**
 * Sunucu deposu API (app/depo.php).
 *   GET  depo.php?grup=atolye            -> {ok, v:{anahtar:deger}}
 *   POST depo.php  {k, v}  (v=null siler) -> {ok}     X-CSRF-Token zorunlu
 * Kullaniciya ozel anahtarlar: oturum acmis herkes (personel dahil) yalniz kendi kaydini; ortak: yalniz yonetici.
 */
ob_start();
require __DIR__ . '/../app/depo.php';

function depo_out(array $d, int $code = 200): never {
  if (ob_get_level()) ob_end_clean();
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  header('X-Robots-Tag: noindex, nofollow');
  echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit;
}

if (!ky_logged_in()) depo_out(['ok' => false, 'error' => 'Oturum gerekli.'], 401);
try {
  if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $g = KY_DEPO[(string)($_GET['grup'] ?? '')] ?? null;
    if (!$g) depo_out(['ok' => false, 'error' => 'Bilinmeyen grup.'], 404);
    $anahtar = array_merge($g['k'], ky_is_admin() ? $g['o'] : []);
    depo_out(['ok' => true, 'v' => ky_depo_oku($anahtar) ?: new stdClass()]);
  }
  ky_origin_guard();
  if (!csrf_valid()) depo_out(['ok' => false, 'error' => 'Oturum süresi doldu, sayfayı yenileyin.'], 403);
  $raw = file_get_contents('php://input', false, null, 0, KY_DEPO_MAX + 65536);
  $b = json_decode((string)$raw, true);
  if (!is_array($b) || !is_string($b['k'] ?? null)) depo_out(['ok' => false, 'error' => 'Geçersiz istek.'], 400);
  $v = $b['v'] ?? null;
  if ($v !== null && !is_string($v)) depo_out(['ok' => false, 'error' => 'Değer metin olmalı.'], 400);
  ky_depo_yaz($b['k'], $v);
  depo_out(['ok' => true]);
} catch (RuntimeException $e) {
  depo_out(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (Throwable $e) {
  error_log('depo api: ' . $e->getMessage());
  depo_out(['ok' => false, 'error' => 'Sunucu hatası.'], 500);
}
