<?php
/**
 * tasarim/etiket-sablonlari/ icindeki KY-NN-altin.png / KY-NN-gumus.png resimlerini sablonlara baglar (panelde "Klasorden al" ile ayni).
 *   php bin/etiket-arkaplan-al.php --kuru            yalniz rapor
 *   php bin/etiket-arkaplan-al.php                   bagla (bos olanlar + yeni sablonlar; farkli resim degistirilmez)
 *   php bin/etiket-arkaplan-al.php --degistir=KY-05-altin.png   farkli resmi degistir (eskisi diskte kalir)
 *   php bin/etiket-arkaplan-al.php --yer-tut=27      KY-01..KY-27 arasinda olmayan sablonlari arka plansiz ac ("arka plan eksik")
 * Hicbir sey silinmez.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/icerik/app/db.php';
require_once dirname(__DIR__) . '/icerik/app/etiket_sablon.php';
$pdo = db();
$kuru = in_array('--kuru', $argv, true); $degistir = []; $yer = 0;
foreach ($argv as $a) {
  if (str_starts_with($a, '--degistir=')) $degistir[] = basename(substr($a, 11));
  if (str_starts_with($a, '--yer-tut=')) $yer = max(0, min(200, (int)substr($a, 10)));
}
if ($yer) {
  $ac = [];
  for ($i = 1; $i <= $yer; $i++) {
    $kod = sprintf('KY-%02d', $i);
    $st = $pdo->prepare('SELECT 1 FROM etiket_sablonlari WHERE kod = ?'); $st->execute([$kod]);
    if ($st->fetchColumn()) continue;
    if ($kuru) { $ac[] = $kod; continue; }
    [$id] = ky_etiket_sablon_ac($pdo, $kod);
    $n = ky_etiket_siparis_bagla($pdo, $id, $kod);
    $ac[] = $kod . ($n ? " ($n sipariş bağlandı)" : '');
  }
  echo ($kuru ? '[kuru] açılacak: ' : 'açılan (arka plan eksik): ') . ($ac ? implode(', ', $ac) : 'yok') . "\n";
}
$r = ky_etiket_klasor_tara($pdo, !$kuru, $degistir);
if (!$r['var']) { echo "Klasör yok: {$r['klasor']}\n"; exit; }
foreach ($r['satirlar'] as $s) printf("%-28s %-6s %-6s %5sx%-5s %-9s %s\n", $s['dosya'], $s['kod'], $s['renk'], $s['w'], $s['h'], $s['durum'], $s['mesaj']);
echo ($kuru ? '[kuru] ' : '') . json_encode($r['ozet'], JSON_UNESCAPED_UNICODE) . "\n";
