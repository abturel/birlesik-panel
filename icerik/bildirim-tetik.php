<?php
/**
 * Zamanlanmis bildirim tetigi (canlida cron yok; VPS cron'u cagirir — Ahmet onayi 18.12.2026).
 *   POST, baslik X-Tetik-Anahtar: <gizli>. Anahtarin sha256 ozeti storage/bildirim/tetik.sha256'da. Yanlis/eksik anahtar: 404.
 * Is: app/bildirim.php bl_calistir (saat geldiyse gunluk ozet + bugun/gecen icin ayri mesaj; tekrar gondermez). Yanit yalniz sayilar.
 */
require __DIR__ . '/app/auth.php';
require __DIR__ . '/app/bildirim.php';
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !bl_tetik_dogru((string)($_SERVER['HTTP_X_TETIK_ANAHTAR'] ?? ''))) { http_response_code(404); echo '{}'; exit; }
try {
  $n = bl_calistir(db(), ky_origin() . ky_app_url('tedarikciler.php'));
  if (isset($n['mesaj'])) { error_log('bildirim: ' . $n['mesaj']); $n['mesaj'] = mb_substr($n['mesaj'], 0, 160); }
  echo json_encode(['ok' => true] + $n, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  error_log('bildirim tetik: ' . $e->getMessage());
  http_response_code(500); echo json_encode(['ok' => false, 'hata' => 'Sunucu hatası.']);
}
