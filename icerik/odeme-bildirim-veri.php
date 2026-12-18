<?php
/**
 * Odeme bildirimi verisi — SALT OKUNUR uc (Ahmet, 18.12.2026). Gonderim VPS'te, masaustu panelin mevcut Telegram botuyla yapilir;
 * bot token'i bu sunucuya hic gelmez. VPS: bin/vps-odeme-bildirim.js (cron).
 *   POST, baslik X-Tetik-Anahtar: <gizli>. Anahtarin yalniz sha256 ozeti storage/bildirim/tetik.sha256'da. Yanlis/eksik anahtar: 404.
 *   Yanit: {saat, tarih, ozet:{anahtar, metin}, ayri:[{anahtar, metin}], kalem}. Veritabanina yazmaz (yalniz son cekim zamani dosyaya); musteri kisisel verisi icermez (tedarikci/odeme adlari, tutarlar).
 */
require __DIR__ . '/app/auth.php';
require __DIR__ . '/app/bildirim.php';
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !bl_tetik_dogru((string)($_SERVER['HTTP_X_TETIK_ANAHTAR'] ?? ''))) { http_response_code(404); echo '{}'; exit; }
try {
  bl_son_cekim(date('Y-m-d H:i')); // panelde "son kontrol" gosterimi icin (yalniz zaman)
  echo json_encode(['ok' => true] + bl_veri(db(), ky_origin() . ky_app_url('tedarikciler.php')), JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  error_log('odeme bildirim veri: ' . $e->getMessage());
  http_response_code(500); echo json_encode(['ok' => false, 'hata' => 'Sunucu hatası.']);
}
