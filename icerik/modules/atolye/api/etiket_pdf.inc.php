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

/** PNG'ye fiziksel olcu (dpi) yazar: "gercek boyut" baskida dogru mm cikar. */
function ky_png_dpi(string $png, float $dpi): string {
  if (substr($png, 0, 8) !== "\x89PNG\r\n\x1a\n" || substr($png, 12, 4) !== 'IHDR') return $png;
  $ppm = (int)round($dpi / 0.0254);
  $veri = 'pHYs' . pack('NNC', $ppm, $ppm, 1);
  $parca = pack('N', 9) . $veri . pack('N', crc32($veri));
  $i = strpos($png, 'pHYs', 33);
  if ($i !== false && $i < 200) return substr($png, 0, $i - 4) . $parca . substr($png, $i + 4 + 9 + 4); // GD'nin yazdigi (96 dpi) degisir
  return substr($png, 0, 33) . $parca . substr($png, 33); // yoksa IHDR'den hemen sonra
}

/** Tek etiket PNG: etiket olcusu (cell mm) icin dpi yazilir. */
function ky_etiket_tek_png(array $c, array $t): string {
  return ky_png_dpi($c['png'], $c['w'] / ($t['cell'] / 25.4));
}

/**
 * Tabaka PNG (PDF tabakasiyla ayni yerlesim: etiket_store kyhome_sheet_v1), $dpi cozunurlukte, beyaz zemin, kesim isaretleri.
 * Yerlesim ayari degisince bu da degisir (Ahmet tabaka/yerlesim olculerini sonra verecek).
 */
function ky_etiket_tabaka_png(array $c, array $t, int $dpi = 300): string {
  @ini_set('memory_limit', '768M'); // 329x483 mm @300 dpi ~ 3886x5705 px
  $px = static fn(float $mm): int => (int)round($mm / 25.4 * $dpi);
  $W = $px($t['pw']); $H = $px($t['ph']); $cs = $px($t['cell']);
  $sheet = imagecreatetruecolor($W, $H); imagefill($sheet, 0, 0, imagecolorallocate($sheet, 255, 255, 255));
  $lbl = imagecreatefromstring($c['png']);
  $tek = imagecreatetruecolor($cs, $cs); imagefill($tek, 0, 0, imagecolorallocate($tek, 255, 255, 255)); imagealphablending($tek, true);
  imagecopyresampled($tek, $lbl, 0, 0, 0, 0, $cs, $cs, imagesx($lbl), imagesy($lbl)); imagedestroy($lbl);
  $adim = $t['cell'] + $t['gap'];
  for ($r = 0; $r < $t['rows']; $r++) for ($k = 0; $k < $t['cols']; $k++)
    imagecopy($sheet, $tek, $px($t['mx'] + $k * $adim), $px($t['my'] + $r * $adim), 0, 0, $cs, $cs);
  imagedestroy($tek);
  if ($t['marks']) { // PDF ile ayni: izgara disinda her kolon/satir sinirinda 4 mm cizgi (1 mm bosluk)
    $siyah = imagecolorallocate($sheet, 0, 0, 0); imagesetthickness($sheet, max(1, (int)round($dpi / 300)));
    $gw = $t['cols'] * $t['cell'] + ($t['cols'] - 1) * $t['gap']; $gh = $t['rows'] * $t['cell'] + ($t['rows'] - 1) * $t['gap'];
    for ($k = 0; $k <= $t['cols']; $k++) { $x = $px($t['mx'] + $k * $adim - ($k === $t['cols'] ? $t['gap'] : 0));
      imageline($sheet, $x, $px($t['my'] - 5), $x, $px($t['my'] - 1), $siyah); imageline($sheet, $x, $px($t['my'] + $gh + 1), $x, $px($t['my'] + $gh + 5), $siyah); }
    for ($r = 0; $r <= $t['rows']; $r++) { $y = $px($t['my'] + $r * $adim - ($r === $t['rows'] ? $t['gap'] : 0));
      imageline($sheet, $px($t['mx'] - 5), $y, $px($t['mx'] - 1), $y, $siyah); imageline($sheet, $px($t['mx'] + $gw + 1), $y, $px($t['mx'] + $gw + 5), $y, $siyah); }
  }
  ob_start(); imagepng($sheet, null, 6); $png = ob_get_clean(); imagedestroy($sheet);
  return ky_png_dpi($png, $dpi);
}

/** Siparisin onerilen etiket adedi (etiket baski penceresi): cikolata adedi; yoksa etiket sayfasi x tabaka; o da yoksa bir tabaka. */
function ky_etiket_oneri_adet(array $s, int $per): int {
  $c = (int)($s['cikolata_adedi'] ?? 0);
  if ($c > 0) return min($c, $per * 20);
  $sy = (int)($s['etiket_sayfa'] ?? 0);
  return $per * max(1, min(20, $sy ?: 1));
}
