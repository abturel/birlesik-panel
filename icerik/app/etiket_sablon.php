<?php
/**
 * Etiket sablonu (etiket_sablonlari) yardimcilari. Sablon koordinatlari genislik x yukseklik tuvalinde (KY-01: 437).
 * Varsayilan alan konumlari 437'lik tuval icindir; daha buyuk tuvalde (750) ayni oranla olceklenir (otomatik baslangic konumu).
 */
const KY_ETIKET_TEMEL = [
  'full' => ['x' => 218, 'y' => 210, 'size' => 30, 'max' => 300],
  'isim1' => ['x' => 218, 'y' => 174, 'size' => 29, 'max' => 270],
  'amp' => ['x' => 218, 'y' => 215, 'size' => 24, 'max' => 120],
  'isim2' => ['x' => 218, 'y' => 256, 'size' => 29, 'max' => 270],
  'tarih' => ['x' => 218, 'y' => 294, 'size' => 17, 'max' => 220],
  'solo' => ['x' => 218, 'y' => 210, 'size' => 30, 'max' => 285],
  'solo_tarih' => ['x' => 218, 'y' => 250, 'size' => 17, 'max' => 220],
];

/** 437 tabanli varsayilan konumlarin $w tuvaline olceklenmisi. */
function ky_etiket_olcekli(int $w): array {
  $o = max(1, $w) / 437; $r = [];
  foreach (KY_ETIKET_TEMEL as $k => $v) foreach ($v as $f => $n) $r[$k][$f] = (int)round($n * $o);
  return $r;
}

/** 'ozel' (elle ayarlanmis) | 'otomatik' (olcekli baslangic) | 'varsayilan' (437 varsayilani; buyuk tuvalde yanlis yere duser) */
function ky_etiket_konum_durumu(?string $ayarJson, int $w): string {
  $a = json_decode((string)$ayarJson, true);
  if (!is_array($a)) return 'varsayilan';
  $esit = static function (array $ref) use ($a): bool {
    foreach ($a as $k => $v) {
      if (!is_array($v)) continue;
      if (!isset($ref[$k])) { if (!empty($v['active'])) return false; continue; } // aktif ozel alan (smart, initials...) = elle ayar
      foreach (['x', 'y', 'size'] as $f) if ((int)round((float)($v[$f] ?? 0)) !== $ref[$k][$f]) return false;
    }
    return true;
  };
  if ($esit(KY_ETIKET_TEMEL)) return 'varsayilan';
  if ($w !== 437 && $esit(ky_etiket_olcekli($w))) return 'otomatik';
  return 'ozel';
}
