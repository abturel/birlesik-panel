<?php
/**
 * Siparis kategorilerini doldurur (yalniz kategori_id BOS olanlar; hicbir veri silinmez / ezilmez).
 *   php bin/kategori-eslestir.php --kuru   yazmadan say
 *   php bin/kategori-eslestir.php          uygula
 * ikas siparisi -> urunun ikas kategorisi (oncelik kurali); eski elle siparis -> onayli eski deger eslemesi (app/kategori.php).
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/icerik/app/kategori.php';
$kuru = in_array('--kuru', $argv, true);
$r = ky_kategori_doldur(db(), $kuru);
echo ($kuru ? '[kuru, kaydedilmedi] ' : '') . "ikas urunuyle eslesen: {$r['ikas']}, eski deger eslemesiyle: {$r['eski']}\n";
echo 'Eslesmeyen (elle/eski, urun_tipi aynen kaldi): ' . array_sum($r['eslesmedi']) . "\n";
foreach ($r['eslesmedi'] as $ut => $n) echo "  $n\t" . ($ut === '' ? '(bos)' : $ut) . "\n";
echo 'Eslesmeyen ikas siparisi (urunun secilebilir kategorisi yok): ' . array_sum($r['eslesmedi_ikas']) . "\n";
foreach ($r['eslesmedi_ikas'] as $ut => $n) echo "  $n\t" . ($ut === '' ? '(bos)' : $ut) . "\n";
