<?php
/**
 * Merkezi yapay zekâ modeli ayari (app/ai_model.php). Yalniz yonetici.
 *   GET  ?api=model[&yenile=1] -> {model}  (tarayici modulleri: blog, meta, trendyol, ikas)
 *   GET  ?api=durum            -> secili model, varsayilan, yedekler, erisilebilen liste, son otomatik gecis uyarisi
 *   POST ?api=kaydet {model} | yenile | uyari_kapat
 */
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ai_model.php';
$out = static function (array $d, int $kod = 200): never {
  http_response_code($kod); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
  echo json_encode($d, JSON_UNESCAPED_UNICODE); exit;
};
$durum = static function (bool $yenile = false): array {
  $liste = []; $hata = null;
  try { $liste = ky_ai_modeller($yenile); } catch (Throwable $e) { $hata = $e instanceof RuntimeException ? $e->getMessage() : 'Model listesi alınamadı.'; }
  return ['ok' => true, 'model' => ky_ai_model(), 'varsayilan' => KY_AI_VARSAYILAN, 'yedekler' => KY_AI_YEDEKLER, 'liste' => $liste, 'liste_hata' => $hata, 'uyari' => ky_ai_uyari()];
};
$api = (string)($_GET['api'] ?? '');
try {
  if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($api === 'model') $out(['ok' => true, 'model' => ky_ai_model_gecerli(!empty($_GET['yenile']))]);
    if ($api === 'durum') $out($durum());
    $out(['ok' => false, 'hata' => 'bilinmeyen işlem'], 404);
  }
  ky_origin_guard();
  if (!csrf_valid()) $out(['ok' => false, 'hata' => 'Oturum süresi doldu, sayfayı yenileyin.'], 403);
  $b = json_decode((string)file_get_contents('php://input', false, null, 0, 10000), true) ?: [];
  if ($api === 'kaydet') {
    $m = trim((string)($b['model'] ?? ''));
    $l = array_column(ky_ai_modeller(), 'id');
    if ($l && !in_array($m, $l, true)) throw new RuntimeException('Bu model hesabınızda kullanılamıyor; listeden seçin.');
    ky_ai_model_yaz($m); ky_ai_uyari_sil();
    $out($durum());
  }
  if ($api === 'yenile') $out($durum(true));
  if ($api === 'uyari_kapat') { ky_ai_uyari_sil(); $out($durum()); }
  $out(['ok' => false, 'hata' => 'bilinmeyen işlem'], 404);
} catch (RuntimeException $e) {
  $out(['ok' => false, 'hata' => $e->getMessage()], 422);
} catch (Throwable $e) {
  error_log('ai-model: ' . $e->getMessage());
  $out(['ok' => false, 'hata' => 'Sunucu hatası.'], 500);
}
