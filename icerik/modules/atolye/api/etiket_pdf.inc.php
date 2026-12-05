<?php
/**
 * Etiket PDF'i (kutuphane yok; JPEG gomulu, yalin PDF 1.4).
 * Tabaka: Etiket Sistemi'nin baski ayari (etiket_store kyhome_sheet_v1; varsayilan 329x483 mm, kare 37 mm, 8x11 = 88).
 * Her siparis etiket_sayfa kadar tabaka: tabakayi o siparisin etiketiyle doldurur (Etiket Sistemi "Tek tasarim -> sayfayi doldur").
 * duzen=tek: her siparise tek sayfa, sayfa = etiket olcusu (etiket yazicisi icin).
 */

/** Baski tabakasi ayari (mm). */
function ky_etiket_tabaka(PDO $pdo): array {
  $v = ['pw' => 329, 'ph' => 483, 'cell' => 37, 'cols' => 8, 'rows' => 11, 'mx' => 17, 'my' => 20, 'gap' => 0, 'marks' => true];
  try {
    $st = $pdo->prepare("SELECT v FROM etiket_store WHERE k = 'kyhome_sheet_v1'");
    $st->execute();
    $j = json_decode((string)$st->fetchColumn(), true);
    if (is_array($j)) foreach ($v as $k => $d) if (isset($j[$k]) && (is_numeric($j[$k]) || is_bool($j[$k]))) $v[$k] = is_bool($d) ? (bool)$j[$k] : (float)$j[$k];
  } catch (Throwable $e) {}
  $v['cols'] = max(1, min(40, (int)$v['cols'])); $v['rows'] = max(1, min(40, (int)$v['rows']));
  foreach (['pw', 'ph', 'cell'] as $k) $v[$k] = max(5, min(2000, (float)$v[$k]));
  return $v;
}

/**
 * @param array $cikti [{jpg, w, h, sayfa}] siparis basina bir etiket gorseli
 * @return string PDF baytlari
 */
function ky_etiket_pdf(array $cikti, array $t, string $duzen = 'tabaka'): string {
  $pt = static fn(float $mm): string => rtrim(rtrim(number_format($mm * 72 / 25.4, 3, '.', ''), '0'), '.');
  $obj = []; // 1-tabanli nesne govdeleri
  $ekle = static function (string $govde) use (&$obj): int { $obj[] = $govde; return count($obj); };
  $katalog = $ekle(''); $sayfalar = $ekle('');
  $kids = [];
  foreach ($cikti as $c) {
    $img = $ekle("<< /Type /XObject /Subtype /Image /Width {$c['w']} /Height {$c['h']} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length " . strlen($c['jpg']) . " >>\nstream\n" . $c['jpg'] . "\nendstream");
    $res = "<< /XObject << /Im0 $img 0 R >> >>";
    if ($duzen === 'tek') {
      $s = $t['cell'];
      $icerik = "q {$pt($s)} 0 0 {$pt($s)} 0 0 cm /Im0 Do Q";
      $st = $ekle('<< /Length ' . strlen($icerik) . " >>\nstream\n$icerik\nendstream");
      $kids[] = $ekle("<< /Type /Page /Parent $sayfalar 0 R /MediaBox [0 0 {$pt($s)} {$pt($s)}] /Resources $res /Contents $st 0 R >>");
      continue;
    }
    $c0 = $t['cell']; $g = $t['gap']; $parca = [];
    for ($r = 0; $r < $t['rows']; $r++) for ($k = 0; $k < $t['cols']; $k++) {
      $x = $t['mx'] + $k * ($c0 + $g); $yUst = $t['my'] + $r * ($c0 + $g);
      $y = $t['ph'] - $yUst - $c0; // PDF koordinati alttan
      $parca[] = "q {$pt($c0)} 0 0 {$pt($c0)} {$pt($x)} {$pt($y)} cm /Im0 Do Q";
    }
    if ($t['marks']) { // kesim isaretleri: izgaranin disinda, her kolon/satir sinirinda 4 mm cizgi
      $parca[] = '0 G 0.25 w';
      $gw = $t['cols'] * $c0 + ($t['cols'] - 1) * $g; $gh = $t['rows'] * $c0 + ($t['rows'] - 1) * $g;
      $x0 = $t['mx']; $yT = $t['ph'] - $t['my']; $yB = $yT - $gh;
      for ($k = 0; $k <= $t['cols']; $k++) { $x = $x0 + $k * ($c0 + $g) - ($k === $t['cols'] ? $g : 0);
        $parca[] = "{$pt($x)} {$pt($yT + 1)} m {$pt($x)} {$pt($yT + 5)} l S {$pt($x)} {$pt($yB - 1)} m {$pt($x)} {$pt($yB - 5)} l S"; }
      for ($r = 0; $r <= $t['rows']; $r++) { $y = $yT - $r * ($c0 + $g) + ($r === $t['rows'] ? $g : 0);
        $parca[] = "{$pt($x0 - 1)} {$pt($y)} m {$pt($x0 - 5)} {$pt($y)} l S {$pt($x0 + $gw + 1)} {$pt($y)} m {$pt($x0 + $gw + 5)} {$pt($y)} l S"; }
    }
    $icerik = implode("\n", $parca);
    $st = $ekle('<< /Length ' . strlen($icerik) . " >>\nstream\n$icerik\nendstream");
    for ($i = 0; $i < $c['sayfa']; $i++) // ayni icerik ve gorsel tekrar kullanilir (dosya kucuk kalir)
      $kids[] = $ekle("<< /Type /Page /Parent $sayfalar 0 R /MediaBox [0 0 {$pt($t['pw'])} {$pt($t['ph'])}] /Resources $res /Contents $st 0 R >>");
  }
  $obj[$katalog - 1] = "<< /Type /Catalog /Pages $sayfalar 0 R >>";
  $obj[$sayfalar - 1] = '<< /Type /Pages /Kids [' . implode(' ', array_map(static fn($k) => "$k 0 R", $kids)) . '] /Count ' . count($kids) . ' >>';
  $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n"; $ofs = [];
  foreach ($obj as $i => $g) { $ofs[] = strlen($out); $out .= ($i + 1) . " 0 obj\n$g\nendobj\n"; }
  $x = strlen($out);
  $out .= "xref\n0 " . (count($obj) + 1) . "\n0000000000 65535 f \n";
  foreach ($ofs as $o) $out .= sprintf("%010d 00000 n \n", $o);
  return $out . "trailer\n<< /Size " . (count($obj) + 1) . " /Root $katalog 0 R >>\nstartxref\n$x\n%%EOF\n";
}
