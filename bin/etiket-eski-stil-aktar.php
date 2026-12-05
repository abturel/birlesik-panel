<?php
/**
 * Eski Etiket Sistemi'nin (modules/etiket/index.php DEFAULTS, ET-01..27) yerlesik model ayarlarini
 * (isim alt alta/yan yana, tarih var/yok, altin yazi rengi, konum/boyut) etiket_sablonlari'na aktarir.
 * YALNIZ konumu elle ayarlanmamis ve arka plani olmayan sablonlara yazar (--monogram: arka planli monogram sablonlari da; --kod=KY-06,KY-08 ile sinirla).
 *   php bin/etiket-eski-stil-aktar.php --kuru   yalniz rapor
 *   php bin/etiket-eski-stil-aktar.php          uygula
 * Hicbir sey silinmez. Monogram (bas harf) ve "Nisan Hatirasi" gibi ek satirlar aktarilmaz (raporda not).
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/icerik/app/db.php';
require_once dirname(__DIR__) . '/icerik/app/etiket_sablon.php';
$pdo = db(); $kuru = in_array('--kuru', $argv, true);
$src = file_get_contents(dirname(__DIR__) . '/icerik/modules/etiket/index.php');
$i = strpos($src, 'const DEFAULTS='); if ($i === false) exit("DEFAULTS bulunamadi\n");
$i += strlen('const DEFAULTS='); $j = strpos($src, '];', $i);
$def = json_decode(substr($src, $i, $j - $i + 1), true); if (!is_array($def)) exit("DEFAULTS okunamadi\n");
$monoDahil = in_array('--monogram', $argv, true); $zorla = in_array('--zorla', $argv, true); // arka plani olan ama konumu elle ayarlanmamis monogram sablonlarina da uygula
$sadece = []; foreach ($argv as $x) if (str_starts_with($x, '--kod=')) $sadece = array_map('ky_etiket_kod', explode(',', substr($x, 6)));
// Eski aracin fontlari (modules/etiket/fonts, OFL); yol atolye klasorune gore
$FONT = ['Dancing Script' => '../etiket/fonts/If2cXTr6YS-zF4S-kcSWSVi_sxjsohD9F50Ruu7B1i0HTQ.ttf',
  'Playfair Display' => '../etiket/fonts/nuFvD-vYSZviVYUb_rj3ij__anPXJzDwcbmjWBN2PKebukDQ.ttf',
  'Playfair Display 700' => '../etiket/fonts/nuFvD-vYSZviVYUb_rj3ij__anPXJzDwcbmjWBN2PKeiukDQ.ttf',
  'Great Vibes' => '../etiket/fonts/RWmMoKWR9v4ksMfaWd_JN-XC.ttf', 'Allura' => '../etiket/fonts/9oRPNYsQpS4zjuAPjA.ttf',
  'Parisienne' => '../etiket/fonts/E21i_d3kivvAkxhLEVZpcy8.ttf', 'Cormorant Garamond' => '../etiket/fonts/co3umX5slCNuHLi8bLeY9MK7whWMhyjypVO7abI26QOD_iE9GnM.ttf'];
$fontYol = static function (array $z) use ($FONT): string { $f = (string)($z['font'] ?? ''); return $FONT[$f . ' ' . ($z['weight'] ?? '')] ?? ($FONT[$f] ?? ''); };
// Katalog gorsellerinden (ET-NN) olculen monogram yerlesimi (W'ye oran): bas harfler [x, y, boy], isim ve tarih satiri y.
// Eski aracin DEFAULTS'u tum monogramlarda ayni genel degeri tasiyor; katalogdaki tasarima gore duzeltildi.
$KATALOG = [
  6  => ['i1' => [0.34, 0.40, 0.25], 'i2' => [0.66, 0.40, 0.25], 'ad' => 0.74, 'tr' => 0.83],
  8  => ['i1' => [0.42, 0.30, 0.22], 'i2' => [0.56, 0.46, 0.22], 'ad' => 0.735, 'tr' => 0.84, 'if' => 'Great Vibes', 'af' => 'Playfair Display', 'amax' => 0.5],
  9  => ['i1' => [0.33, 0.24, 0.30], 'i2' => [0.62, 0.44, 0.30], 'ad' => 0.69, 'tr' => 0.88],
  11 => ['i1' => [0.33, 0.25, 0.19], 'i2' => [0.63, 0.53, 0.19], 'ad' => 0.75, 'tr' => 0.86],
  12 => ['i1' => [0.35, 0.26, 0.17], 'i2' => [0.63, 0.53, 0.17], 'ad' => 0.74, 'tr' => 0.84],
  13 => ['i1' => [0.25, 0.30, 0.27], 'i2' => [0.75, 0.30, 0.27], 'ad' => 0.71, 'tr' => 0.84, 'af' => 'Playfair Display'],
  14 => ['i1' => [0.33, 0.23, 0.19], 'i2' => [0.60, 0.53, 0.19], 'ad' => 0.80, 'tr' => 0.90],
];
$st = $pdo->prepare('SELECT * FROM etiket_sablonlari WHERE kod = ?');
foreach ($def as $d) {
  $no = (int)substr((string)$d['code'], 2); if ($no < 1) continue;
  $kod = sprintf('KY-%02d', $no); if ($sadece && !in_array($kod, $sadece, true)) continue;
  $st->execute([$kod]); $t = $st->fetch(PDO::FETCH_ASSOC);
  $z = $d['zones'] ?? []; $n = $z['names'] ?? null; $dt = $z['date'] ?? null; $mono = isset($z['init1'], $z['init2']);
  $not = isset($z['sub']) ? ['ek satır "' . ($z['sub']['text'] ?? '') . '" aktarılmadı (🎨 ile serbest yazı eklenebilir)'] : [];
  if (!$t) { echo "$kod: şablon yok, atlandı\n"; continue; }
  $bg = ky_etiket_bg_mutlak($t['arka_plan_gold']) || ky_etiket_bg_mutlak($t['arka_plan_silver']);
  $konum = ky_etiket_konum_durumu($t['ayarlar'], (int)$t['genislik']);
  if ($zorla && $sadece) $konum = 'otomatik'; // --zorla yalniz --kod ile: bu betigin yazdigi ayari yeniden yazmak icin
  if ($konum === 'ozel' || ($bg && !($monoDahil && $mono))) { echo "$kod: " . ($konum === 'ozel' ? 'konumu elle ayarlı' : 'arka planı var') . ', dokunulmadı' . ($mono ? ' (katalogda monogram)' : '') . "\n"; continue; }
  if (!$n) { echo "$kod: isim alanı yok, atlandı\n"; continue; }
  $W = (int)$t['genislik'] ?: 750; $c = $W / 2;
  $px = static fn(float $f): int => (int)round($f * $W);
  $pt = static fn(float $f): int => (int)round($f * $W * 0.75); // canvas px -> GD punto
  $alan = static fn(array $zz, float $x, float $y, int $size, int $max, bool $aktif = true) =>
    ['x' => (int)round($x), 'y' => (int)round($y), 'size' => $size, 'max' => $max, 'align' => 'center', 'valign' => 'middle', 'font' => $fontYol($zz)] + ($aktif ? [] : ['active' => 0]);
  $a = ky_etiket_olcekli($W); foreach ($a as &$v) $v += ['align' => 'center', 'valign' => 'middle']; unset($v);
  $yigin = ($n['layout'] ?? 'stacked') !== 'inline'; $cx = $c + ($n['dx'] ?? 0) * $W; $y = $n['y'] * $W; $mx = $px($n['maxW'] ?? 0.66);
  if ($yigin) {
    $ara = ($n['lh'] ?? 1.05) * $n['size'] * $W;
    $a['isim1'] = $alan($n, $cx, $y - $ara, $pt($n['size']), $mx);
    $a['amp'] = $alan($n, $cx, $y, $pt($n['size'] * 0.62), $px(0.2));
    $a['isim2'] = $alan($n, $cx, $y + $ara, $pt($n['size']), $mx);
  } else $a['full'] = $alan($n, $cx, $y, $pt($n['size']), $mx);
  $a['solo'] = $alan($n, $cx, $y, $pt($n['size']), $mx);
  if ($dt) { $a['tarih'] = $alan($dt, $c + ($dt['dx'] ?? 0) * $W, $dt['y'] * $W, $pt($dt['size']), $px(0.6)); $a['solo_tarih'] = $a['tarih']; }
  if ($mono) { // bas harfler: yalniz aktif alanlar cizilir
    foreach (['init1' => 'initial1', 'init2' => 'initial2'] as $ek => $yk) { $zz = $z[$ek]; $a[$yk] = $alan($zz, $c + ($zz['dx'] ?? 0) * $W, $zz['y'] * $W, $pt($zz['size']), $px(0.3)) + ['active' => 1]; }
    foreach ($a as $k => &$v) if (!isset($v['active'])) $v['active'] = in_array($k, $yigin ? ['isim1', 'amp', 'isim2', 'tarih'] : ['full', 'tarih'], true) ? (($k === 'tarih' && !$dt) ? 0 : 1) : 0; unset($v);
  }
  if ($mono && isset($KATALOG[$no])) { // katalog yerlesimi
    $K = $KATALOG[$no]; $iz = ['font' => $K['if'] ?? 'Playfair Display', 'weight' => 700];
    $a['initial1'] = $alan($iz, $K['i1'][0] * $W, $K['i1'][1] * $W, $pt($K['i1'][2]), $px(0.35)) + ['active' => 1];
    $a['initial2'] = $alan($iz, $K['i2'][0] * $W, $K['i2'][1] * $W, $pt($K['i2'][2]), $px(0.35)) + ['active' => 1];
    $a['full'] = ['y' => (int)round($K['ad'] * $W), 'max' => $px($K['amax'] ?? 0.8)] + (isset($K['af']) ? ['font' => $fontYol(['font' => $K['af'], 'weight' => 600]), 'size' => $pt(0.07)] : []) + $a['full'];
    if ($dt) $a['tarih'] = ['y' => (int)round($K['tr'] * $W)] + $a['tarih'];
  }
  foreach (['tarih', 'solo_tarih'] as $k) if (isset($a[$k])) $a[$k]['date_auto_ratio'] = 0; // tarih boyu isme bagli kuculmesin
  $altin = strtolower((string)($n['color'] ?? '')) === '#b0892c';
  echo "$kod: " . ($mono ? 'monogram + ' : '') . ($yigin ? 'isimler alt alta' : 'isimler yan yana') . ', ' . ($dt ? 'tarihli' : 'tarihsiz') . ', yazı ' . ($altin ? 'altın' : 'siyah') . ($bg ? ' (arka planlı)' : '') . ($not ? ' — ' . implode('; ', $not) : '') . ($kuru ? ' [kuru]' : ' ✓') . "\n";
  if (!$kuru) $pdo->prepare('UPDATE etiket_sablonlari SET layout_mode = ?, show_date = ?, yazi_rengi_gold = ?, ayarlar = ? WHERE id = ?')
      ->execute([$yigin ? 'stacked' : 'inline', $dt ? 1 : 0, $altin ? '#bd9c59' : '#111111', json_encode($a, JSON_UNESCAPED_SLASHES), $t['id']]);
}
