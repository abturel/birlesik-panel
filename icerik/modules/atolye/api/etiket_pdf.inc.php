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

/* ===================== Kalipli baski (16.12.2026) =====================
 * Etiketler yazicida 329x483 mm kaliba basilir, kesicide (SignMaster CUT+ARMS, Teneth TK740A) ARMS isaretleriyle kesilir.
 * Kalip: etiket-kalip/ky-329x483-arms.pdf (SignMaster'dan alinan bos sablon: ARMS isaretleri + ust/alt "KY"). Icerigi vektor olarak
 * her sayfaya aynen konur (olcek %100). Siparis basina etiket adedi kadar hucre dolar, kalan hucre bos kalir, tasarsa sonraki sayfa.
 * Kesim dosyasi ayni yerlesimden: PDF (SignMaster'in kendi "CutContour" ayirma rengi) ya da DXF (mm, sayfanin sol alt kosesi 0,0). */

/** Kalip PDF'inin tek sayfalik icerigi: ['w'=>pt,'h'=>pt,'icerik'=>string]. Yalniz yol/renk komutlari kabul edilir (yazi tipi, gorsel yok). */
function ky_etiket_kalip(?string $yol = null): ?array {
  $yol ??= __DIR__ . '/etiket-kalip/ky-329x483-arms.pdf';
  $d = @file_get_contents($yol);
  if ($d === false || !str_starts_with($d, '%PDF')) return null;
  if (!preg_match('~/MediaBox\s*\[\s*([-\d.]+)\s+([-\d.]+)\s+([-\d.]+)\s+([-\d.]+)\s*\]~', $d, $mb)) return null;
  if (!preg_match('~/Contents\s+(\d+)\s+0\s+R~', $d, $c)) return null;
  if (!preg_match('~(?:^|[\r\n])' . $c[1] . '\s+0\s+obj\s*<<(.*?)>>\s*stream\r?\n~s', $d, $o, PREG_OFFSET_CAPTURE)) return null;
  $bas = $o[0][1] + strlen($o[0][0]);
  if (!preg_match('~/Length\s+(\d+)~', $o[1][0], $ln)) return null;
  $ham = substr($d, $bas, (int)$ln[1]);
  if (str_contains($o[1][0], 'FlateDecode')) { $ham = @gzuncompress($ham); if ($ham === false) return null; }
  // guvenlik/dogruluk: kaynak gerektiren komut (Tf yazi, Do gorsel, BI satir ici gorsel, cs/CS renk uzayi adi) varsa kullanma
  if (preg_match('~(?:^|\s)(?:Tf|Do|BI|cs|CS|scn|SCN|gs|sh)(?:\s|$)~', $ham)) return null;
  return ['w' => (float)$mb[3] - (float)$mb[1], 'h' => (float)$mb[4] - (float)$mb[2], 'icerik' => trim($ham)];
}

/**
 * Hucre yerlesimi. $adetler: [cikti indeksi => etiket adedi]. $yerlesim: 'sayfa' (her siparis yeni sayfada) | 'satir' (art arda, yeni satirdan).
 * @return array sayfa listesi; her sayfa [[i, hucre], ...] (hucre 0..cols*rows-1, soldan saga, yukaridan asagi)
 */
function ky_etiket_yerlesim(array $adetler, array $t, string $yerlesim = 'sayfa'): array {
  $per = $t['cols'] * $t['rows']; $sayfalar = []; $s = -1; $h = $per; // h: siradaki bos hucre
  foreach ($adetler as $i => $n) {
    $n = max(0, (int)$n); if ($n === 0) continue;
    if ($yerlesim === 'satir') { if ($h % $t['cols']) $h += $t['cols'] - $h % $t['cols']; }
    else $h = $per;
    for ($k = 0; $k < $n; $k++) {
      if ($h >= $per) { $sayfalar[] = []; $s = count($sayfalar) - 1; $h = 0; }
      $sayfalar[$s][] = [$i, $h++];
    }
  }
  return $sayfalar;
}

/** Hucrenin sol-alt kosesi (mm, PDF koordinati: alttan). */
function ky_etiket_hucre(array $t, int $h): array {
  $r = intdiv($h, $t['cols']); $k = $h % $t['cols'];
  return [$t['mx'] + $k * ($t['cell'] + $t['gap']), $t['ph'] - $t['my'] - $r * ($t['cell'] + $t['gap']) - $t['cell']];
}

/** Kesim ayari (etiket_store kyhome_kesim_v1): sekil kare|yuvarlak|daire, olcu mm (hucre icinde ortali), kose mm. */
function ky_etiket_kesim_ayar(PDO $pdo, array $t): array {
  $v = ['sekil' => 'kare', 'olcu' => $t['cell'], 'kose' => 3, 'bicim' => 'pdf'];
  try {
    $st = $pdo->prepare("SELECT v FROM etiket_store WHERE k = 'kyhome_kesim_v1'"); $st->execute();
    $j = json_decode((string)$st->fetchColumn(), true);
    if (is_array($j)) $v = array_merge($v, array_intersect_key($j, $v));
  } catch (Throwable $e) {}
  return ky_etiket_kesim_temizle($v, $t);
}
function ky_etiket_kesim_temizle(array $v, array $t): array {
  return [
    'sekil' => in_array($v['sekil'] ?? '', ['kare', 'yuvarlak', 'daire'], true) ? $v['sekil'] : 'kare',
    'olcu' => round(max(5, min($t['cell'], (float)($v['olcu'] ?? $t['cell']))), 2),
    'kose' => round(max(0, min($t['cell'] / 2, (float)($v['kose'] ?? 3))), 2),
    'bicim' => ($v['bicim'] ?? '') === 'dxf' ? 'dxf' : 'pdf',
  ];
}

/** Bir hucrenin kesim yolu, PDF yol komutlari (pt). */
function ky_etiket_kontur_pdf(array $t, array $k, int $h): string {
  $pt = static fn(float $mm): string => rtrim(rtrim(number_format($mm * 72 / 25.4, 3, '.', ''), '0'), '.');
  [$x0, $y0] = ky_etiket_hucre($t, $h); $o = $k['olcu']; $x = $x0 + ($t['cell'] - $o) / 2; $y = $y0 + ($t['cell'] - $o) / 2;
  $K = 0.5523; // ceyrek daire bezier katsayisi
  $r = $k['sekil'] === 'daire' ? $o / 2 : ($k['sekil'] === 'yuvarlak' ? min($k['kose'], $o / 2) : 0);
  if ($r <= 0) return "{$pt($x)} {$pt($y)} {$pt($o)} {$pt($o)} re";
  $x1 = $x + $o; $y1 = $y + $o; $c = $r * $K;
  return "{$pt($x + $r)} {$pt($y)} m {$pt($x1 - $r)} {$pt($y)} l {$pt($x1 - $r + $c)} {$pt($y)} {$pt($x1)} {$pt($y + $r - $c)} {$pt($x1)} {$pt($y + $r)} c "
    . "{$pt($x1)} {$pt($y1 - $r)} l {$pt($x1)} {$pt($y1 - $r + $c)} {$pt($x1 - $r + $c)} {$pt($y1)} {$pt($x1 - $r)} {$pt($y1)} c "
    . "{$pt($x + $r)} {$pt($y1)} l {$pt($x + $r - $c)} {$pt($y1)} {$pt($x)} {$pt($y1 - $r + $c)} {$pt($x)} {$pt($y1 - $r)} c "
    . "{$pt($x)} {$pt($y + $r)} l {$pt($x)} {$pt($y + $r - $c)} {$pt($x + $r - $c)} {$pt($y)} {$pt($x + $r)} {$pt($y)} c h";
}

/** Yalin PDF yazici: nesne govdeleri -> bayt. $katalogEk: katalog sozlugune eklenecek metin. */
function ky_pdf_yaz(array $obj, int $katalog, int $sayfalar, array $kids, string $katalogEk = ''): string {
  $obj[$katalog - 1] = "<< /Type /Catalog /Pages $sayfalar 0 R$katalogEk >>";
  $obj[$sayfalar - 1] = '<< /Type /Pages /Kids [' . implode(' ', array_map(static fn($k) => "$k 0 R", $kids)) . '] /Count ' . count($kids) . ' >>';
  $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n"; $ofs = [];
  foreach ($obj as $i => $g) { $ofs[] = strlen($out); $out .= ($i + 1) . " 0 obj\n$g\nendobj\n"; }
  $x = strlen($out);
  $out .= "xref\n0 " . (count($obj) + 1) . "\n0000000000 65535 f \n";
  foreach ($ofs as $o) $out .= sprintf("%010d 00000 n \n", $o);
  return $out . "trailer\n<< /Size " . (count($obj) + 1) . " /Root $katalog 0 R >>\nstartxref\n$x\n%%EOF\n";
}

/**
 * Kalipli baski PDF'i. $cikti: [{jpg,w,h}], $sayfalar: ky_etiket_yerlesim(). Sayfa = kalip olcusu; kalip icerigi aynen, etiketler hucrelere.
 * Yazdirma: /PrintScaling /None (gercek boyut), /PickTrayByPDFSize.
 */
function ky_etiket_pdf_kalip(array $cikti, array $t, array $sayfalar, ?array $kalip): string {
  $pt = static fn(float $mm): string => rtrim(rtrim(number_format($mm * 72 / 25.4, 3, '.', ''), '0'), '.');
  $obj = []; $ekle = static function (string $g) use (&$obj): int { $obj[] = $g; return count($obj); };
  $katalog = $ekle(''); $sayfaKok = $ekle(''); $kids = []; $img = [];
  $pw = $kalip ? $kalip['w'] : (float)$pt($t['pw']); $ph = $kalip ? $kalip['h'] : (float)$pt($t['ph']);
  foreach ($sayfalar as $hucreler) {
    $res = []; $p = [];
    if ($kalip) $p[] = "q\n" . $kalip['icerik'] . "\nQ";
    foreach ($hucreler as [$i, $h]) {
      if (!isset($img[$i])) { $c = $cikti[$i]; $img[$i] = $ekle("<< /Type /XObject /Subtype /Image /Width {$c['w']} /Height {$c['h']} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length " . strlen($c['jpg']) . " >>\nstream\n" . $c['jpg'] . "\nendstream"); }
      $res[$i] = "/Im$i {$img[$i]} 0 R";
      [$x, $y] = ky_etiket_hucre($t, $h);
      $p[] = "q {$pt($t['cell'])} 0 0 {$pt($t['cell'])} {$pt($x)} {$pt($y)} cm /Im$i Do Q";
    }
    $icerik = implode("\n", $p);
    $st = $ekle('<< /Length ' . strlen($icerik) . " >>\nstream\n$icerik\nendstream");
    $kids[] = $ekle("<< /Type /Page /Parent $sayfaKok 0 R /MediaBox [0 0 $pw $ph] /Resources << /XObject << " . implode(' ', $res) . " >> >> /Contents $st 0 R >>");
  }
  return ky_pdf_yaz($obj, $katalog, $sayfaKok, $kids, ' /ViewerPreferences << /PrintScaling /None /PickTrayByPDFSize true >>');
}

/** Kesim PDF'i (tek sayfa): yalniz kesim yollari, SignMaster'in "CutContour" ayirma renginde ince cizgi; sayfa kalip olcusunde. */
function ky_etiket_kesim_pdf(array $t, array $hucreler, array $k, ?array $kalip): string {
  $pt = static fn(float $mm): string => rtrim(rtrim(number_format($mm * 72 / 25.4, 3, '.', ''), '0'), '.');
  $obj = []; $ekle = static function (string $g) use (&$obj): int { $obj[] = $g; return count($obj); };
  $katalog = $ekle(''); $sayfaKok = $ekle('');
  $pw = $kalip ? $kalip['w'] : (float)$pt($t['pw']); $ph = $kalip ? $kalip['h'] : (float)$pt($t['ph']);
  $p = ['/CS1 CS 1 SCN 0.25 w'];
  $gor = [];
  foreach ($hucreler as [, $h]) { if (isset($gor[$h])) continue; $gor[$h] = 1; $p[] = ky_etiket_kontur_pdf($t, $k, $h) . ' S'; }
  $icerik = implode("\n", $p);
  $st = $ekle('<< /Length ' . strlen($icerik) . " >>\nstream\n$icerik\nendstream");
  $cs = '/CS1 [/Separation /CutContour /DeviceCMYK << /C0 [0 0 0 0] /C1 [0 1 0 0] /Domain [0 1] /FunctionType 2 /N 1 /Range [0 1 0 1 0 1 0 1] >>]';
  $kid = $ekle("<< /Type /Page /Parent $sayfaKok 0 R /MediaBox [0 0 $pw $ph] /Resources << /ColorSpace << $cs >> >> /Contents $st 0 R >>");
  return ky_pdf_yaz($obj, $katalog, $sayfaKok, [$kid]);
}

/** Kesim DXF'i (R12, mm; 0,0 = sayfanin sol alt kosesi). Katman KESIM: konturlar. Katman SAYFA: 329x483 cerceve (hizalama icin; kesmeyin). */
function ky_etiket_kesim_dxf(array $t, array $hucreler, array $k): string {
  $f = static fn(float $v): string => rtrim(rtrim(number_format($v, 4, '.', ''), '0'), '.') ?: '0';
  $L = ["0\nSECTION\n2\nHEADER\n9\n\$ACADVER\n1\nAC1009\n9\n\$INSUNITS\n70\n4\n0\nENDSEC",
        "0\nSECTION\n2\nTABLES\n0\nTABLE\n2\nLAYER\n70\n2\n0\nLAYER\n2\nKESIM\n70\n0\n62\n6\n6\nCONTINUOUS\n0\nLAYER\n2\nSAYFA\n70\n0\n62\n8\n6\nCONTINUOUS\n0\nENDTAB\n0\nENDSEC",
        "0\nSECTION\n2\nENTITIES"];
  $poly = static function (string $kat, array $noktalar) use ($f): string { // [[x,y,bulge],...] kapali
    $s = "0\nPOLYLINE\n8\n$kat\n66\n1\n70\n1\n10\n0\n20\n0\n30\n0";
    foreach ($noktalar as $n) $s .= "\n0\nVERTEX\n8\n$kat\n10\n{$f($n[0])}\n20\n{$f($n[1])}\n30\n0" . (!empty($n[2]) ? "\n42\n{$f($n[2])}" : '');
    return $s . "\n0\nSEQEND\n8\n$kat";
  };
  $L[] = $poly('SAYFA', [[0, 0], [$t['pw'], 0], [$t['pw'], $t['ph']], [0, $t['ph']]]);
  $gor = []; $B = tan(M_PI / 8); // 90 derecelik yay icin bulge
  foreach ($hucreler as [, $h]) {
    if (isset($gor[$h])) continue; $gor[$h] = 1;
    [$x0, $y0] = ky_etiket_hucre($t, $h); $o = $k['olcu']; $x = $x0 + ($t['cell'] - $o) / 2; $y = $y0 + ($t['cell'] - $o) / 2;
    if ($k['sekil'] === 'daire') { $L[] = "0\nCIRCLE\n8\nKESIM\n10\n{$f($x + $o / 2)}\n20\n{$f($y + $o / 2)}\n30\n0\n40\n{$f($o / 2)}"; continue; }
    $r = $k['sekil'] === 'yuvarlak' ? min($k['kose'], $o / 2) : 0; $x1 = $x + $o; $y1 = $y + $o;
    $L[] = $r <= 0 ? $poly('KESIM', [[$x, $y], [$x1, $y], [$x1, $y1], [$x, $y1]])
      : $poly('KESIM', [[$x + $r, $y], [$x1 - $r, $y, $B], [$x1, $y + $r], [$x1, $y1 - $r, $B], [$x1 - $r, $y1], [$x + $r, $y1, $B], [$x, $y1 - $r], [$x, $y + $r, $B]]);
  }
  $L[] = "0\nENDSEC\n0\nEOF";
  return str_replace("\n", "\r\n", implode("\n", $L)) . "\r\n";
}

/** Siparisin onerilen etiket adedi: cikolata adedi; yoksa etiket sayfasi x tabaka; o da yoksa bir tabaka. */
function ky_etiket_oneri_adet(array $s, int $per): int {
  $c = (int)($s['cikolata_adedi'] ?? 0);
  if ($c > 0) return min($c, $per * 20);
  $sy = (int)($s['etiket_sayfa'] ?? 0);
  return $per * max(1, min(20, $sy ?: 1));
}
