<?php
/**
 * Acik tepsi siparislerinde yanlis cicek-cikolata kalem/folyo/etiketini duzeltir (app/kisisel.php ky_tepsi_duzelt).
 *   php bin/tepsi-duzelt.php --kuru   yalniz listeler
 *   php bin/tepsi-duzelt.php          uygular (tek islemde)
 * Cikti: siparis no + urun + degisiklik (musteri bilgisi yazilmaz).
 */
if (PHP_SAPI !== 'cli') exit(1);
require __DIR__ . '/../icerik/app/db.php';
require_once __DIR__ . '/../icerik/app/kisisel.php';
$kuru = in_array('--kuru', $argv, true);
$pdo = db(); $pdo->beginTransaction();
try { $r = ky_tepsi_duzelt($pdo, $kuru); $kuru ? $pdo->rollBack() : $pdo->commit(); }
catch (Throwable $e) { $pdo->rollBack(); fwrite(STDERR, 'HATA: ' . $e->getMessage() . "\n"); exit(1); }
echo ($kuru ? "[KURU] " : '') . count($r) . " tepsi siparişi\n";
foreach ($r as $satir) echo ' - ' . $satir . "\n";
