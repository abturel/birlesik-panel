<?php
/**
 * Konumu hic ayarlanmamis (437 varsayilaninda kalan) buyuk tuvalli etiket sablonlarina olcekli baslangic konumu yazar.
 * Yalniz ayarlar sutunu; elle ayarlanmis sablonlara dokunmaz. Once yedek alin.
 *   php bin/etiket-sablon-olcekle.php --kuru   yazmadan listele
 *   php bin/etiket-sablon-olcekle.php          uygula
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/icerik/app/db.php';
require_once dirname(__DIR__) . '/icerik/app/etiket_sablon.php';
$kuru = in_array('--kuru', $argv, true);
$pdo = db(); $n = 0;
$yaz = $pdo->prepare('UPDATE etiket_sablonlari SET ayarlar = ? WHERE id = ?');
foreach ($pdo->query('SELECT id, kod, genislik, ayarlar FROM etiket_sablonlari ORDER BY sira, id')->fetchAll(PDO::FETCH_ASSOC) as $t) {
  $w = (int)$t['genislik'];
  if ($w === 437 || ky_etiket_konum_durumu($t['ayarlar'], $w) !== 'varsayilan') continue;
  $a = json_decode((string)$t['ayarlar'], true) ?: [];
  foreach (ky_etiket_olcekli($w) as $k => $v) $a[$k] = array_merge($a[$k] ?? ['align' => 'center', 'stroke' => 0, 'stroke_color' => '', 'font' => ''], $v);
  echo ($kuru ? '[kuru] ' : '') . "{$t['kod']} ({$w}px): olcekli baslangic konumu\n";
  if (!$kuru) $yaz->execute([json_encode($a, JSON_UNESCAPED_UNICODE), $t['id']]);
  $n++;
}
echo "Toplam: $n sablon\n";
