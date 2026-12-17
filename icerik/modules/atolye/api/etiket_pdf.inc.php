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
    $kalip = ky_etiket_kalip(); if (!$kalip) throw new RuntimeException('Kalıp (ARMS + KY) okunamadı; tabaka üretilmedi.');
    $c0 = $t['cell']; $g = $t['gap']; $parca = ["q\n" . $kalip['icerik'] . "\nQ"]; // sabit kalip: ARMS isaretleri + ust/alt KY
    for ($r = 0; $r < $t['rows']; $r++) for ($k = 0; $k < $t['cols']; $k++) {
      $x = $t['mx'] + $k * ($c0 + $g); $yUst = $t['my'] + $r * ($c0 + $g);
      $y = $t['ph'] - $yUst - $c0; // PDF koordinati alttan
      $parca[] = "q {$pt($c0)} 0 0 {$pt($c0)} {$pt($x)} {$pt($y)} cm /Im0 Do Q";
    }
    if (false) { // eski kesim isaretleri: sabit ARMS kalibi varken cizilmez (aracla ayni)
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
      $kids[] = $ekle("<< /Type /Page /Parent $sayfalar 0 R /MediaBox [0 0 {$kalip['w']} {$kalip['h']}] /Resources $res /Contents $st 0 R >>");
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
  $kalip = ky_etiket_kalip(); if (!$kalip) throw new RuntimeException('Kalıp (ARMS + KY) okunamadı; tabaka üretilmedi.');
  ky_etiket_kalip_gd($sheet, $kalip, $dpi); // sabit kalip: ARMS isaretleri + ust/alt KY
  if (false) { // eski kesim isaretleri: sabit kalip varken cizilmez: izgara disinda her kolon/satir sinirinda 4 mm cizgi (1 mm bosluk)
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

/* ===== Sabit kalip ve KY korumasi (16.12.2026, Ahmet) =====
 * Her tabaka (PDF/PNG) ARMS bos sablonunun (etiket-kalip/ky-329x483-arms.pdf) aynisi: ust/alt "KY" (KY Home isareti) her sayfada,
 * yeri/boyutu degismez, kaldirilamaz; etiketler KY'ye ve ARMS isaretlerine binmez. Kalip okunamazsa tabaka URETILMEZ. */
const KY_ETIKET_KY_ALAN = [[160.1, 3.9, 8.8, 5.0], [151.2, 469.2, 8.8, 5.1]]; // mm [x, ustten y, w, h]
const KY_ETIKET_ARMS_ALAN = [[5, 4.5, 20, 1], [4.5, 5, 1, 20], [304, 4.5, 20, 1], [323.5, 5, 1, 20], [4.5, 428, 1, 20], [5, 437.5, 5, 1], [323.5, 428, 1, 20], [319, 437.5, 5, 1]]; // ARMS cubuklari (kaliptan, mm)

/** Kalip PDF'inin tek sayfalik vektor icerigi: ['w'=>pt,'h'=>pt,'icerik'=>string]; yalniz yol/renk komutlari. */
function ky_etiket_kalip(): ?array {
  static $k = false; if ($k !== false) return $k;
  $k = null; $d = @file_get_contents(__DIR__ . '/etiket-kalip/ky-329x483-arms.pdf');
  if ($d === false || !str_starts_with($d, '%PDF')) return null;
  if (!preg_match('~/MediaBox\s*\[\s*([-\d.]+)\s+([-\d.]+)\s+([-\d.]+)\s+([-\d.]+)\s*\]~', $d, $mb) || !preg_match('~/Contents\s+(\d+)\s+0\s+R~', $d, $c)) return null;
  if (!preg_match('~(?:^|[\r\n])' . $c[1] . '\s+0\s+obj\s*<<(.*?)>>\s*stream\r?\n~s', $d, $o, PREG_OFFSET_CAPTURE) || !preg_match('~/Length\s+(\d+)~', $o[1][0], $ln)) return null;
  $ham = substr($d, $o[0][1] + strlen($o[0][0]), (int)$ln[1]);
  if (str_contains($o[1][0], 'FlateDecode')) { $ham = @gzuncompress($ham); if ($ham === false) return null; }
  if (preg_match('~(?:^|\s)(?:Tf|Do|BI|cs|CS|scn|SCN|gs|sh)(?:\s|$)~', $ham)) return null;
  return $k = ['w' => (float)$mb[3] - (float)$mb[1], 'h' => (float)$mb[4] - (float)$mb[2], 'icerik' => trim($ham)];
}

/** Yerlesim KY/ARMS/sayfa denetimi; sorun varsa aciklama, yoksa null. */
function ky_etiket_ky_kontrol(array $t): ?string {
  if (abs($t['pw'] - 329) > 0.5 || abs($t['ph'] - 483) > 0.5) return 'Sayfa ölçüsü kalıpla aynı olmalı (329 × 483 mm).';
  $kes = static fn(array $a, array $b, float $p): bool => $a[0] < $b[0] + $b[2] + $p && $b[0] < $a[0] + $a[2] + $p && $a[1] < $b[1] + $b[3] + $p && $b[1] < $a[1] + $a[3] + $p;
  for ($r = 0; $r < $t['rows']; $r++) for ($k = 0; $k < $t['cols']; $k++) {
    $h = [$t['mx'] + $k * ($t['cell'] + $t['gap']), $t['my'] + $r * ($t['cell'] + $t['gap']), $t['cell'], $t['cell']];
    $yer = 'satır ' . ($r + 1) . ', sütun ' . ($k + 1);
    if ($h[0] < 0 || $h[1] < 0 || $h[0] + $h[2] > $t['pw'] || $h[1] + $h[3] > $t['ph']) return "Etiket sayfa dışına taşıyor ($yer).";
    foreach (KY_ETIKET_KY_ALAN as $a) if ($kes($h, $a, 1)) return "Etiket KY yazısının üstüne biniyor ($yer).";
    foreach (KY_ETIKET_ARMS_ALAN as $a) if ($kes($h, $a, 1)) return "Etiket ARMS işaretinin üstüne biniyor ($yer).";
  }
  return null;
}

/** Kalibin vektor yollarini GD tuvaline doldurur (tabaka PNG). $px: mm -> piksel. */
function ky_etiket_kalip_gd(\GdImage $im, array $kalip, float $dpi): void {
  $s = $dpi / 72; $H = $kalip['h']; $renk = imagecolorallocate($im, 0, 0, 0); $yollar = []; $yol = []; $cur = [0, 0]; $yigin = [];
  $bit = static function () use (&$yol, &$yollar) { if (count($yol) >= 3) $yollar[] = $yol; $yol = []; };
  foreach (preg_split('~\s+~', $kalip['icerik']) as $tok) {
    if ($tok === '') continue;
    if (is_numeric($tok)) { $yigin[] = (float)$tok; continue; }
    $a = $yigin; $yigin = [];
    switch ($tok) {
      case 'rg': $renk = imagecolorallocate($im, (int)round($a[0] * 255), (int)round($a[1] * 255), (int)round($a[2] * 255)); break;
      case 'm': $bit(); $cur = [$a[0], $a[1]]; $yol[] = $cur; break;
      case 'l': $cur = [$a[0], $a[1]]; $yol[] = $cur; break;
      case 'c': [$x0, $y0] = $cur; for ($i = 1; $i <= 12; $i++) { $u = $i / 12; $v = 1 - $u;
          $yol[] = [$v*$v*$v*$x0 + 3*$v*$v*$u*$a[0] + 3*$v*$u*$u*$a[2] + $u*$u*$u*$a[4], $v*$v*$v*$y0 + 3*$v*$v*$u*$a[1] + 3*$v*$u*$u*$a[3] + $u*$u*$u*$a[5]]; }
        $cur = [$a[4], $a[5]]; break;
      case 'h': $bit(); break;
      case 'f*': case 'f': $bit();
        foreach ($yollar as $p) { $n = []; foreach ($p as [$x, $y]) { $n[] = (int)round($x * $s); $n[] = (int)round(($H - $y) * $s); }
          if (max(array_column($p, 1)) > 0) imagefilledpolygon($im, $n, $renk); }
        $yollar = []; break;
    }
  }
}

/* ===== Siparise ozel etiket duzeltmesi (17.12.2026, Ahmet) =====
 * siparis_isaretleri 'etiket_ayar' = {"z":{bolge:{pt,ls,dx,dy,lh,fit}}}: sablona gore FARK (punto pt, harf araligi/kaydirma mm,
 * satir araligi carpan farki, fit 0/1 = sigdir kapali/acik). Sablon degismez; Etiket Sistemi cizimi (modules/etiket ayarliTpl) uygular. */
const KY_ETIKET_AYAR_SINIR = ['pt' => [-30, 30], 'ls' => [-3, 5], 'dx' => [-18, 18], 'dy' => [-18, 18], 'lh' => [-1, 1.5], 'rot' => [-180, 180]];
// sx: yatay olcek carpani (1 = degismez; oran kilidi acik buyutme). rot: derece (saat yonu). g: gruplar [[bolge,...]], kilit: [bolge] (19.12.2026)
function ky_etiket_ayar_temizle($a): ?array {
  if (!is_array($a)) return null;
  $z = [];
  foreach ((is_array($a['z'] ?? null) ? $a['z'] : []) as $k => $v) {
    if (!is_string($k) || !preg_match('/^[A-Za-z][A-Za-z0-9_]{0,23}$/', $k) || !is_array($v) || count($z) >= 24) continue;
    $t = [];
    foreach (KY_ETIKET_AYAR_SINIR as $f => [$min, $max]) {
      if (!isset($v[$f]) || !is_numeric($v[$f])) continue;
      $n = round(max($min, min($max, (float)$v[$f])), 2); if ($n != 0) $t[$f] = $n;
    }
    if (isset($v['f']) && is_string($v['f']) && preg_match('/^[\p{L}\p{N} ._\-]{1,60}$/u', $v['f'])) $t['f'] = $v['f']; // bu sipariste font (20.12.2026)
    if (isset($v['sx']) && is_numeric($v['sx'])) { $sx = round(max(0.3, min(3, (float)$v['sx'])), 3); if (abs($sx - 1) > 0.0005) $t['sx'] = $sx; }
    if (isset($v['fit']) && ($v['fit'] === 0 || $v['fit'] === 1 || $v['fit'] === false || $v['fit'] === true)) $t['fit'] = (int)$v['fit'];
    if (!empty($v['gizle']) && preg_match('/^(text\d{0,3}|sub)$/', $k)) $t['gizle'] = 1; // yalniz sablonun sabit yazilari gizlenebilir
    if ($t) $z[$k] = $t;
  }
  // ek metinler (Etiket baskisi tuvali, 18.12.2026): {id, t, f, pt (mutlak), r ('auto'|#rrggbb), b, i, ls (mm), x (mm, ortaya gore), y (mm, ustten)}
  $ek = []; $gor = [];
  foreach ((is_array($a['ek'] ?? null) ? $a['ek'] : []) as $e) {
    if (!is_array($e) || count($ek) >= 8) continue;
    $id = (string)($e['id'] ?? ''); if (!preg_match('/^[a-z0-9]{1,8}$/', $id) || isset($gor[$id])) continue;
    $t = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)($e['t'] ?? '')) ?? ''); $t = mb_substr($t, 0, 60, 'UTF-8'); if ($t === '') continue;
    $f = (string)($e['f'] ?? ''); if (!preg_match('/^[\p{L}\p{N} ._\-]{1,60}$/u', $f)) $f = 'Playfair Display';
    $r = strtolower((string)($e['r'] ?? 'auto')); if ($r !== 'auto' && !preg_match('/^#[0-9a-f]{6}$/', $r)) $r = 'auto';
    $n = static fn($k, $min, $max, $d) => is_numeric($e[$k] ?? null) ? round(max($min, min($max, (float)$e[$k])), 2) : $d;
    $gor[$id] = 1;
    $ek[] = ['id' => $id, 't' => $t, 'f' => $f, 'pt' => $n('pt', 2, 60, 6), 'r' => $r, 'b' => empty($e['b']) ? 0 : 1, 'i' => empty($e['i']) ? 0 : 1,
             'ls' => $n('ls', -3, 5, 0), 'x' => $n('x', -18.5, 18.5, 0), 'y' => $n('y', 0, 37, 30)];
    $rot = $n('rot', -180, 180, 0); $sx = $n('sx', 0.3, 3, 1);
    if ($rot != 0) $ek[count($ek) - 1]['rot'] = $rot;
    if (abs($sx - 1) > 0.0005) $ek[count($ek) - 1]['sx'] = $sx;
  }
  $anah = static fn($k) => is_string($k) && preg_match('/^(ek_[a-z0-9]{1,8}|[A-Za-z][A-Za-z0-9_]{0,23})$/', $k);
  $g = null; // null: sablonun gruplari gecerli; [] : bu sipariste grup yok
  if (isset($a['g']) && is_array($a['g'])) {
    $g = [];
    foreach ($a['g'] as $grp) {
      if (!is_array($grp) || count($g) >= 12) continue;
      $u = array_values(array_unique(array_filter($grp, $anah))); $u = array_slice($u, 0, 16);
      if (count($u) >= 2) $g[] = $u;
    }
  }
  $kilit = [];
  foreach ((is_array($a['kilit'] ?? null) ? $a['kilit'] : []) as $k) if ($anah($k) && count($kilit) < 32 && !in_array($k, $kilit, true)) $kilit[] = $k;
  if (!$z && !$ek && $g === null && !$kilit) return null;
  $o = ['z' => $z ?: new stdClass()]; // bos z JSON'da {} kalsin (istemci nesne bekler)
  if ($ek) $o['ek'] = $ek;
  if ($g !== null) $o['g'] = $g;
  if ($kilit) $o['kilit'] = $kilit;
  return $o;
}
/** Sik kullanilan ek metinler (Etiket baskisi "+ Metin" listesi; Ahmet duzenler). etiket_store 'kyhome_hazir_metin_v1'. */
const KY_HAZIR_METIN_VARSAYILAN = ['Söz Hatırası', 'Nişan Hatırası', 'İsteme Hatırası', 'Kına Hatırası'];
function ky_etiket_hazir_metin(PDO $pdo): array {
  try { $st = $pdo->prepare("SELECT v FROM etiket_store WHERE k = 'kyhome_hazir_metin_v1'"); $st->execute(); $j = json_decode((string)$st->fetchColumn(), true); }
  catch (Throwable $e) { $j = null; }
  return is_array($j) ? ky_etiket_hazir_metin_temizle($j) : KY_HAZIR_METIN_VARSAYILAN;
}
function ky_etiket_hazir_metin_temizle(array $l): array {
  $o = [];
  foreach ($l as $x) { $x = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)$x) ?? ''); $x = mb_substr($x, 0, 40, 'UTF-8'); if ($x !== '' && !in_array($x, $o, true)) $o[] = $x; if (count($o) >= 20) break; }
  return $o;
}
/** Etiket metinleri (isim/tarih): guncel deger + musterinin orijinali (Siparisler panelindeki duzeltmeyle ayni kayit). */
function ky_etiket_metinler(PDO $pdo, int $sid): array {
  $o = [];
  foreach (ky_kisisel_panel($pdo, $sid) as $r) if (in_array($r['alan'], ['gelin', 'damat', 'tarih'], true))
    $o[] = ['alan' => $r['alan'], 'ad' => $r['etiket'], 'deger' => (string)$r['deger'], 'orijinal' => $r['duzeltildi'] ? (string)$r['orijinal'] : ''];
  return $o;
}
