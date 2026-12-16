<?php
/**
 * Ozel model baski taslagi (ana sayfa, yalniz yonetici). Baska cihazdan girince kalinan yerden devam edilir.
 * Dosyalar: storage/ozel-baski/<kullanici_id>/ ; kayit: kullanici_depo 'ozel_baski'
 *   GET  ?islem=durum                      -> {ok, t:{dosyalar:[{id,ad,boyut}], adet, cari, yeni, pdf}}
 *   GET  ?islem=dosya&id=..[&indir=1]      -> dosya
 *   POST ?islem=yukle   (multipart dosya[])-> {ok, t}
 *   POST ?islem=sil     {id}               -> {ok, t}
 *   POST ?islem=alanlar {adet, cari, yeni} -> {ok, t}
 *   POST ?islem=pdf     (multipart pdf, sayfa, ad, cari) -> {ok, t}
 *   POST ?islem=temizle                    -> {ok, t}   (yeni baski: dosyalar ve PDF silinir)
 * POST'larda X-CSRF-Token zorunlu.
 */
ob_start();
require __DIR__ . '/../app/depo.php';

const OZ_DOSYA_MAX = 30000000, OZ_PDF_MAX = 80000000, OZ_EN_COK = 60;

function oz_out(array $d, int $code = 200): never {
  if (ob_get_level()) ob_end_clean();
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit;
}
function oz_dizin(): string {
  $d = dirname(__DIR__) . '/storage/ozel-baski/' . (int)$_SESSION['uid'];
  if (!is_dir($d) && !@mkdir($d, 0770, true)) throw new RuntimeException('Depolama klasörü açılamadı.');
  return $d;
}
function oz_taslak(): array {
  $v = ky_depo_oku(['ozel_baski'])['ozel_baski'] ?? null;
  $t = $v ? json_decode($v, true) : null;
  $t = is_array($t) ? $t : [];
  return ['dosyalar' => array_values((array)($t['dosyalar'] ?? [])), 'adet' => max(1, min(99, (int)($t['adet'] ?? 1))),
          'cari' => (string)($t['cari'] ?? ''), 'yeni' => is_array($t['yeni'] ?? null) ? $t['yeni'] : null, 'pdf' => is_array($t['pdf'] ?? null) ? $t['pdf'] : null];
}
function oz_kaydet(array $t): array { ky_depo_yaz('ozel_baski', json_encode($t, JSON_UNESCAPED_UNICODE)); return $t; }
function oz_yol(string $id): ?string {
  if (!preg_match('/^[a-f0-9]{20}\.(png|jpe?g|webp|gif|zip|pdf)$/', $id)) return null;
  $p = oz_dizin() . '/' . $id; return is_file($p) ? $p : null;
}

if (!ky_is_admin()) oz_out(['ok' => false, 'error' => 'Yetkisiz.'], ky_logged_in() ? 403 : 401);
$islem = (string)($_GET['islem'] ?? '');
try {
  if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    if ($islem === 'durum') oz_out(['ok' => true, 't' => oz_taslak()]);
    if ($islem === 'dosya') {
      $id = (string)($_GET['id'] ?? ''); $p = oz_yol($id);
      if (!$p) oz_out(['ok' => false, 'error' => 'Dosya yok.'], 404);
      $t = oz_taslak(); $ad = 'dosya';
      foreach ($t['dosyalar'] as $d) if (($d['id'] ?? '') === $id) $ad = (string)$d['ad'];
      if (($t['pdf']['id'] ?? '') === $id) $ad = (string)($t['pdf']['ad'] ?? 'ky-home-baski.pdf');
      $tip = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif', 'zip' => 'application/zip', 'pdf' => 'application/pdf'][pathinfo($p, PATHINFO_EXTENSION)];
      if (ob_get_level()) ob_end_clean();
      header('Content-Type: ' . $tip);
      header('Content-Length: ' . filesize($p));
      header('Cache-Control: private, no-store');
      header('X-Content-Type-Options: nosniff');
      header('Content-Disposition: ' . (!empty($_GET['indir']) ? 'attachment' : 'inline') . "; filename*=UTF-8''" . rawurlencode($ad));
      readfile($p); exit;
    }
    oz_out(['ok' => false, 'error' => 'Bilinmeyen işlem.'], 404);
  }

  ky_origin_guard();
  if (!csrf_valid()) oz_out(['ok' => false, 'error' => 'Oturum süresi doldu, sayfayı yenileyin.'], 403);
  $t = oz_taslak();

  if ($islem === 'yukle') {
    $f = $_FILES['dosya'] ?? null;
    if (!$f || !is_array($f['name'])) oz_out(['ok' => false, 'error' => 'Dosya gelmedi (çok büyük olabilir).'], 400);
    $hatalar = [];
    foreach ($f['name'] as $i => $ad) {
      $ad = mb_substr(basename((string)$ad), 0, 150);
      if (count($t['dosyalar']) >= OZ_EN_COK) { $hatalar[] = 'En çok ' . OZ_EN_COK . ' dosya.'; break; }
      if ((int)$f['error'][$i] !== UPLOAD_ERR_OK) { $hatalar[] = $ad . ': yüklenemedi (çok büyük olabilir)'; continue; }
      if ((int)$f['size'][$i] > OZ_DOSYA_MAX) { $hatalar[] = $ad . ': 30 MB sınırı'; continue; }
      $uz = strtolower(pathinfo($ad, PATHINFO_EXTENSION)); if ($uz === 'jpeg') $uz = 'jpg';
      $mime = (string)(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name'][$i]);
      $izin = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif', 'zip' => 'application/zip'];
      if (!isset($izin[$uz]) || ($mime !== $izin[$uz] && !($uz === 'zip' && $mime === 'application/x-zip-compressed'))) { $hatalar[] = $ad . ': yalnız görsel ya da ZIP'; continue; }
      $id = bin2hex(random_bytes(10)) . '.' . $uz;
      if (!move_uploaded_file($f['tmp_name'][$i], oz_dizin() . '/' . $id)) { $hatalar[] = $ad . ': kaydedilemedi'; continue; }
      $t['dosyalar'][] = ['id' => $id, 'ad' => $ad, 'boyut' => (int)$f['size'][$i]];
    }
    oz_kaydet($t);
    oz_out(['ok' => true, 't' => $t, 'hatalar' => $hatalar]);
  }

  $b = json_decode((string)file_get_contents('php://input', false, null, 0, 65536), true);
  $b = is_array($b) ? $b : $_POST;

  if ($islem === 'sil') {
    $id = (string)($b['id'] ?? '');
    $t['dosyalar'] = array_values(array_filter($t['dosyalar'], fn($d) => ($d['id'] ?? '') !== $id));
    if ($p = oz_yol($id)) @unlink($p);
    oz_out(['ok' => true, 't' => oz_kaydet($t)]);
  }
  if ($islem === 'alanlar') {
    $t['adet'] = max(1, min(99, (int)($b['adet'] ?? 1)));
    $t['cari'] = mb_substr((string)($b['cari'] ?? ''), 0, 64);
    $y = is_array($b['yeni'] ?? null) ? $b['yeni'] : null;
    $t['yeni'] = $y ? ['ad' => mb_substr((string)($y['ad'] ?? ''), 0, 80), 'tel' => mb_substr((string)($y['tel'] ?? ''), 0, 30), 'fiyat' => mb_substr((string)($y['fiyat'] ?? ''), 0, 12)] : null;
    oz_out(['ok' => true, 't' => oz_kaydet($t)]);
  }
  if ($islem === 'pdf') {
    $f = $_FILES['pdf'] ?? null;
    if (!$f || (int)$f['error'] !== UPLOAD_ERR_OK || (int)$f['size'] > OZ_PDF_MAX) oz_out(['ok' => false, 'error' => 'PDF sunucuya yüklenemedi (çok büyük olabilir).'], 400);
    if ((string)(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) !== 'application/pdf') oz_out(['ok' => false, 'error' => 'PDF değil.'], 422);
    $id = bin2hex(random_bytes(10)) . '.pdf';
    if (!move_uploaded_file($f['tmp_name'], oz_dizin() . '/' . $id)) throw new RuntimeException('PDF kaydedilemedi.');
    if (!empty($t['pdf']['id']) && ($p = oz_yol((string)$t['pdf']['id']))) @unlink($p);
    $t['pdf'] = ['id' => $id, 'ad' => mb_substr(basename((string)($_POST['ad'] ?? 'ky-home-baski.pdf')), 0, 120), 'sayfa' => (int)($_POST['sayfa'] ?? 0),
                 'cari' => mb_substr((string)($_POST['cari'] ?? ''), 0, 80), 'zaman' => date('Y-m-d H:i')];
    $t['yeni'] = null;
    oz_out(['ok' => true, 't' => oz_kaydet($t)]);
  }
  if ($islem === 'temizle') {
    foreach ($t['dosyalar'] as $d) if ($p = oz_yol((string)($d['id'] ?? ''))) @unlink($p);
    if (!empty($t['pdf']['id']) && ($p = oz_yol((string)$t['pdf']['id']))) @unlink($p);
    oz_out(['ok' => true, 't' => oz_kaydet(['dosyalar' => [], 'adet' => 1, 'cari' => $t['cari'], 'yeni' => null, 'pdf' => null])]);
  }
  oz_out(['ok' => false, 'error' => 'Bilinmeyen işlem.'], 404);
} catch (RuntimeException $e) {
  oz_out(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (Throwable $e) {
  error_log('ozel-baski api: ' . $e->getMessage());
  oz_out(['ok' => false, 'error' => 'Sunucu hatası.'], 500);
}
