<?php
/**
 * Etiket aracı kalıcı depo API'si (yalnız admin).
 *   GET  api.php?action=get_all           -> {ok, items:{anahtar:{v, updated_at, updated_by}}}
 *   POST api.php?action=set  (JSON gövde {key, value}; value=null anahtarı siler)
 *        başlık X-CSRF-Token zorunlu.
 * Anahtarlar beyaz listededir; değer metindir (uygulamanın yazdığı ham JSON / PDF data URL).
 */
require __DIR__ . '/../../app/auth.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_login(); // oturumsuz 401, personel 403 (JSON; /api yolu)

const ETIKET_MAX_BYTES = 12000000; // anahtar başına
const ETIKET_KEYS = [
  'kyhome_lib_v6'      => 'list',   // şablon kütüphanesi
  'kyhome_sheet_v1'    => 'object', // sayfa ayarı
  'kyhome_kalip_v1'    => 'pdfurl', // yüklenen baskı kalıbı (PDF data URL)
  'kyhome_cariler_v1'  => 'list',   // cariler
  'kyhome_fonts_v1'    => 'list',   // yüklenen özel fontlar
];

function etiket_out(array $d, int $code = 200): never {
  http_response_code($code);
  echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit;
}

$action = $_GET['action'] ?? '';
try {
  if ($action === 'get_all' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $items = [];
    foreach (db()->query('SELECT k, v, updated_at, updated_by FROM etiket_store') as $r) {
      if (!isset(ETIKET_KEYS[$r['k']])) continue;
      $items[$r['k']] = ['v' => $r['v'], 'updated_at' => $r['updated_at'], 'updated_by' => $r['updated_by']];
    }
    etiket_out(['ok' => true, 'items' => $items ?: new stdClass()]);
  }
  if ($action === 'set' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    ky_origin_guard();
    if (!csrf_valid()) etiket_out(['ok' => false, 'error' => 'CSRF'], 403);
    $raw = file_get_contents('php://input', false, null, 0, ETIKET_MAX_BYTES + 4096);
    $b = json_decode((string)$raw, true);
    if (!is_array($b) || !isset($b['key']) || !is_string($b['key'])) etiket_out(['ok' => false, 'error' => 'Geçersiz istek.'], 400);
    $key = $b['key'];
    if (!isset(ETIKET_KEYS[$key])) etiket_out(['ok' => false, 'error' => 'Bilinmeyen anahtar.'], 400);
    $val = $b['value'] ?? null;
    if ($val === null) {
      db()->prepare('DELETE FROM etiket_store WHERE k=?')->execute([$key]);
      etiket_out(['ok' => true, 'deleted' => true]);
    }
    if (!is_string($val)) etiket_out(['ok' => false, 'error' => 'Değer metin olmalı.'], 400);
    if (strlen($val) > ETIKET_MAX_BYTES) etiket_out(['ok' => false, 'error' => 'Veri çok büyük (en çok 12 MB).'], 413);
    $tip = ETIKET_KEYS[$key];
    if ($tip === 'pdfurl') {
      if (!str_starts_with($val, 'data:application/pdf;base64,')) etiket_out(['ok' => false, 'error' => 'Kalıp PDF olmalı.'], 422);
    } else {
      $j = json_decode($val, true);
      $ok = is_array($j) && ($tip === 'list' ? array_is_list($j) : !array_is_list($j) || $j === []);
      if (!$ok) etiket_out(['ok' => false, 'error' => 'Veri biçimi geçersiz.'], 422);
    }
    db()->prepare('INSERT INTO etiket_store (k, v, updated_by) VALUES (?,?,?) ON DUPLICATE KEY UPDATE v=VALUES(v), updated_by=VALUES(updated_by)')
        ->execute([$key, $val, mb_substr((string)($_SESSION['kadi'] ?? ''), 0, 60)]);
    $t = db()->prepare('SELECT updated_at FROM etiket_store WHERE k=?'); $t->execute([$key]);
    etiket_out(['ok' => true, 'updated_at' => $t->fetchColumn()]);
  }
  etiket_out(['ok' => false, 'error' => 'Bilinmeyen işlem.'], 404);
} catch (Throwable $e) {
  error_log('etiket api: ' . $e->getMessage());
  etiket_out(['ok' => false, 'error' => 'Sunucu hatası.'], 500);
}
