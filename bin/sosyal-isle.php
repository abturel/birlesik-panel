<?php
/**
 * Sosyal medya zamanlanmis isleri (canlida cron: 15 dakikada bir). ikas'tan YALNIZ OKUR.
 *   php bin/sosyal-isle.php            yeni urunleri tara + bekleyen paketleri hazirla (+ ayar ai_oto ise metin yaz)
 *   php bin/sosyal-isle.php --taramasiz yalniz bekleyen paketler
 * Ilk calismada mevcut urunler "yeni" sayilmaz (yalniz isaret konur).
 * Otomatik yayin (YouTube, TikTok, Pinterest, Google Isletme) Asama 3; yalniz canlida ve hesap baglaninca. Meta hic otomatik gitmez.
 * Ayrinti ve canliya alma: docs/sosyal-medya.md. Cikis kodu: 0 basarili, 1 hata.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/icerik/app/sosyal.php';
if (ikas_gelistirmede_kapali()) { fwrite(STDERR, "Gelistirme kopyasi: ikas okuma kapali.\n"); exit(0); }
if (!ikas_yapilandirildi()) { fwrite(STDERR, "ikas tanimli degil.\n"); exit(0); }
try {
  $r = sm_isle(db(), !in_array('--taramasiz', $argv, true), 5);
  echo date('Y-m-d H:i:s') . " yeni: {$r['yeni']}, hazirlanan: {$r['hazirlanan']}, metin: {$r['metin']}" . ($r['hata'] ? ', hata: ' . count($r['hata']) : '') . "\n";
  foreach ($r['hata'] as $h) fwrite(STDERR, "  $h\n");
  exit($r['hata'] ? 1 : 0);
} catch (Throwable $e) { fwrite(STDERR, 'sosyal: ' . $e->getMessage() . "\n"); exit(1); }
