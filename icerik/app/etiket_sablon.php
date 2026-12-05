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

/* ---------------------------------------------------------------------------------------------
 * Arka plan resimleri ve yeni model ekleme (kod gerektirmez).
 *  - Ahmet Canva'dan PNG indirir: tasarim/etiket-sablonlari/KY-17-altin.png, KY-17-gumus.png
 *  - "Klasorden al" (panel) veya bin/etiket-arkaplan-al.php: resmi denetler, atolye uploads'a KOPYALAR
 *    (klasordeki dosya silinmez), sablon yoksa acar, bossa baglar. Farkli resim varsa sormadan degistirmez.
 *  - Sablon acilinca/baglaninca bekleyen ET-NN siparisleri o sablona baglanir (ikas'in hesaplayacagi degerin aynisi).
 * ------------------------------------------------------------------------------------------- */
const KY_ETIKET_EN_KUCUK = 437;   // 37 mm'de 300 dpi
const KY_ETIKET_TUVAL_UST = 750;  // yeni sablon tuvali en fazla (cikti zaten 37 mm)

function ky_etiket_klasor(): string { return dirname(__DIR__, 2) . '/tasarim/etiket-sablonlari'; }
function ky_etiket_atolye_kok(): string { return dirname(__DIR__) . '/modules/atolye'; }
function ky_etiket_bg_mutlak(?string $rel): ?string {
  $rel = trim((string)$rel);
  if ($rel === '') return null;
  $p = $rel[0] === '/' ? $rel : ky_etiket_atolye_kok() . '/' . ltrim($rel, '/');
  return is_file($p) ? $p : null;
}

/** Kod yazimini birlestirir: "ky17", "KY-17", "ky_7" -> KY-17 / KY-07. Gecersizse null. */
function ky_etiket_kod(string $s): ?string {
  return preg_match('/^\s*ky[\s_-]*0*(\d{1,3})\s*$/i', $s, $m) && (int)$m[1] > 0 ? sprintf('KY-%02d', (int)$m[1]) : null;
}

/** Dosya adindan kod + renk: KY-17-altin.png -> ['KY-17','gold']. Turkce harf / gold / silver da olur. */
function ky_etiket_dosya_adi(string $ad): ?array {
  $a = strtr(mb_strtolower($ad, 'UTF-8'), ['ı' => 'i', 'ü' => 'u', 'ş' => 's', 'ğ' => 'g', 'ö' => 'o', 'ç' => 'c', 'i̇' => 'i']);
  if (!preg_match('/^(ky[\s_-]*\d{1,3})[\s_-]+(altin|gold|gumus|silver)\.png$/', $a, $m)) return null;
  $kod = ky_etiket_kod($m[1]);
  return $kod ? [$kod, in_array($m[2], ['altin', 'gold'], true) ? 'gold' : 'silver'] : null;
}

/** PNG denetimi: ['ok'=>bool, 'w', 'h', 'hata'=>string, 'uyari'=>string] */
function ky_etiket_png_denetle(string $yol): array {
  $r = ['ok' => false, 'w' => 0, 'h' => 0, 'hata' => '', 'uyari' => ''];
  if (!is_file($yol)) { $r['hata'] = 'dosya yok'; return $r; }
  if (filesize($yol) > 20 * 1024 * 1024) { $r['hata'] = 'dosya 20 MB\'tan büyük'; return $r; }
  $i = @getimagesize($yol);
  if (!$i || $i[2] !== IMAGETYPE_PNG) { $r['hata'] = 'PNG değil (Canva\'dan PNG olarak indirin)'; return $r; }
  [$w, $h] = $i; $r['w'] = $w; $r['h'] = $h;
  if (abs($w - $h) > max(2, 0.02 * max($w, $h))) { $r['hata'] = "kare değil ({$w}×{$h} px); etiket 37×37 mm kare olmalı"; return $r; }
  if (min($w, $h) < KY_ETIKET_EN_KUCUK) { $r['hata'] = "çözünürlük düşük ({$w}×{$h} px); en az " . KY_ETIKET_EN_KUCUK . ' px (37 mm\'de 300 dpi)'; return $r; }
  if ($w > 6000) $r['uyari'] = 'çok büyük resim; 750–1500 px yeterli';
  $r['ok'] = true;
  return $r;
}

/** Ayar JSON'undaki konum/boyutlari oranla olcekler (tuval degisince yazilar ayni yerde kalsin). */
function ky_etiket_ayar_olcekle(?string $json, float $oran): string {
  $a = json_decode((string)$json, true);
  if (!is_array($a) || abs($oran - 1) < 0.001) return (string)$json;
  foreach ($a as &$v) if (is_array($v)) foreach (['x', 'y', 'size', 'max'] as $f) if (isset($v[$f]) && is_numeric($v[$f])) $v[$f] = (int)round($v[$f] * $oran);
  unset($v);
  return json_encode($a, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

/** Yeni sablon tuvali: resim genisligi, en fazla 750. */
function ky_etiket_tuval(int $w): int { return max(KY_ETIKET_EN_KUCUK, min(KY_ETIKET_TUVAL_UST, $w)); }

/** Sablon yoksa acar (arka plansiz olabilir: listede "arka plan eksik" gorunur). Donus: [id, yeni_mi] */
function ky_etiket_sablon_ac(PDO $pdo, string $kod, int $tuval = KY_ETIKET_TUVAL_UST): array {
  $st = $pdo->prepare('SELECT id FROM etiket_sablonlari WHERE kod = ?'); $st->execute([$kod]);
  if (($id = $st->fetchColumn()) !== false) return [(int)$id, false];
  $pdo->prepare("INSERT INTO etiket_sablonlari (kod, ad, aktif, genislik, yukseklik, ayarlar, sira, layout_mode, show_date) VALUES (?,?,1,?,?,?,99,'inline',1)")
      ->execute([$kod, $kod, $tuval, $tuval, json_encode(ky_etiket_olcekli($tuval))]); // sira 99: mevcutlar gibi (liste kod sirasiyla)
  return [(int)$pdo->lastInsertId(), true];
}

/** Sablonu olmayan acik ET-NN siparislerini bu sablona baglar. Donus: baglanan adet. */
function ky_etiket_siparis_bagla(PDO $pdo, int $sablonId, string $kod): int {
  $no = (int)substr($kod, 3);
  if ($no <= 0) return 0;
  $st = $pdo->prepare('UPDATE siparisler SET etiket_sablon_id = ? WHERE etiket_sablon_id IS NULL AND etiket_kodu = ?');
  $st->execute([$sablonId, sprintf('ET-%02d', $no)]);
  return $st->rowCount();
}

/** Resmi atolye uploads'a kopyalar (kaynak kalir). Donus: goreli yol (uploads/etiket-sablonlari/backgrounds/...) */
function ky_etiket_bg_kopyala(string $kaynak, string $kod, string $renk): string {
  $dir = ky_etiket_atolye_kok() . '/uploads/etiket-sablonlari/backgrounds';
  if (!is_dir($dir) && !@mkdir($dir, 0775, true)) throw new RuntimeException('yükleme klasörü açılamadı');
  $ad = date('YmdHis') . '-' . substr(md5_file($kaynak), 0, 6) . '-' . strtolower($kod) . '-' . ($renk === 'gold' ? 'altin' : 'gumus') . '.png';
  if (!copy($kaynak, "$dir/$ad")) throw new RuntimeException('kopyalanamadı');
  return 'uploads/etiket-sablonlari/backgrounds/' . $ad;
}

/**
 * tasarim/etiket-sablonlari klasorunu tarar. $uygula=false: yalniz rapor. $degistir: farkli resimle degistirilecek dosya adlari.
 * Donus: ['satirlar' => [[dosya, kod, renk, w, h, durum, mesaj]], 'ozet' => [...]]
 * durum: hazir (baglanacak) | bagli (ayni resim zaten bagli) | farkli (mevcut resimden farkli; degistir ile) | hata | yeni_sablon
 */
function ky_etiket_klasor_tara(PDO $pdo, bool $uygula = false, array $degistir = []): array {
  $dir = ky_etiket_klasor(); $sat = [];
  $oz = ['dosya' => 0, 'baglandi' => 0, 'sablon_acildi' => 0, 'siparis_baglandi' => 0, 'hata' => 0, 'farkli' => 0, 'bagli' => 0, 'hazir' => 0];
  $dosyalar = is_dir($dir) ? (glob($dir . '/*.{png,PNG}', GLOB_BRACE) ?: []) : [];
  sort($dosyalar, SORT_NATURAL);
  $sab = $pdo->prepare('SELECT * FROM etiket_sablonlari WHERE kod = ?');
  foreach ($dosyalar as $yol) {
    $ad = basename($yol); $oz['dosya']++;
    $s = ['dosya' => $ad, 'kod' => '', 'renk' => '', 'w' => 0, 'h' => 0, 'durum' => 'hata', 'mesaj' => ''];
    $ad2 = ky_etiket_dosya_adi($ad);
    if (!$ad2) { $s['mesaj'] = 'ad uygun değil: KY-17-altin.png / KY-17-gumus.png biçiminde olmalı'; $sat[] = $s; $oz['hata']++; continue; }
    [$kod, $renk] = $ad2; $s['kod'] = $kod; $s['renk'] = $renk;
    $d = ky_etiket_png_denetle($yol); $s['w'] = $d['w']; $s['h'] = $d['h'];
    if (!$d['ok']) { $s['mesaj'] = $d['hata']; $sat[] = $s; $oz['hata']++; continue; }
    $kol = $renk === 'gold' ? 'arka_plan_gold' : 'arka_plan_silver';
    $sab->execute([$kod]); $t = $sab->fetch(PDO::FETCH_ASSOC) ?: null;
    $mevcut = $t ? ky_etiket_bg_mutlak($t[$kol]) : null;
    if ($mevcut && md5_file($mevcut) === md5_file($yol)) { $s['durum'] = 'bagli'; $s['mesaj'] = 'aynı resim zaten bağlı'; $sat[] = $s; $oz['bagli']++; continue; }
    if ($mevcut && !in_array($ad, $degistir, true)) { $s['durum'] = 'farkli'; $s['mesaj'] = 'şablonda başka resim var; değiştirmek için onaylayın (eskisi silinmez)'; $sat[] = $s; $oz['farkli']++; continue; }
    $s['durum'] = 'hazir'; $s['mesaj'] = trim(($t ? ($mevcut ? 'resim değiştirilecek' : 'şablona bağlanacak') : 'yeni şablon açılacak') . ($d['uyari'] ? '; ' . $d['uyari'] : ''));
    if (!$uygula) { $sat[] = $s; $oz['hazir']++; continue; }
    $pdo->beginTransaction();
    try {
      $bosSablon = !$t || (!ky_etiket_bg_mutlak($t['arka_plan_gold']) && !ky_etiket_bg_mutlak($t['arka_plan_silver']));
      [$id, $yeni] = ky_etiket_sablon_ac($pdo, $kod, ky_etiket_tuval($d['w']));
      if ($yeni) $oz['sablon_acildi']++;
      elseif ($bosSablon) { // arka plansiz yer tutucu: tuvali resme gore ayarla, konum elle ayarlanmadiysa olcekle
        $tv = ky_etiket_tuval($d['w']);
        $q = $pdo->prepare('SELECT ayarlar, genislik FROM etiket_sablonlari WHERE id = ?'); $q->execute([$id]); $r0 = $q->fetch(PDO::FETCH_ASSOC);
        $ayar = ky_etiket_konum_durumu($r0['ayarlar'], (int)$r0['genislik']) === 'ozel'
          ? ky_etiket_ayar_olcekle($r0['ayarlar'], $tv / max(1, (int)$r0['genislik'])) : json_encode(ky_etiket_olcekli($tv));
        if ((int)$r0['genislik'] !== $tv || $ayar !== $r0['ayarlar'])
          $pdo->prepare('UPDATE etiket_sablonlari SET genislik = ?, yukseklik = ?, ayarlar = ? WHERE id = ?')->execute([$tv, $tv, $ayar, $id]);
      }
      $rel = ky_etiket_bg_kopyala($yol, $kod, $renk);
      $pdo->prepare("UPDATE etiket_sablonlari SET $kol = ? WHERE id = ?")->execute([$rel, $id]);
      $oz['siparis_baglandi'] += ky_etiket_siparis_bagla($pdo, $id, $kod);
      $pdo->commit();
      $s['durum'] = 'baglandi'; $s['mesaj'] = ($yeni ? 'yeni şablon açıldı, ' : '') . 'resim bağlandı'; $oz['baglandi']++;
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      $s['durum'] = 'hata'; $s['mesaj'] = 'kaydedilemedi'; $oz['hata']++;
    }
    $sat[] = $s;
  }
  return ['klasor' => 'tasarim/etiket-sablonlari', 'var' => is_dir($dir), 'satirlar' => $sat, 'ozet' => $oz];
}
