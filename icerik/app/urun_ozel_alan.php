<?php
/**
 * ikas urun OZEL ALANLARI (ProductAttribute: Kampanyali Urun, Renk, Set Cesidi, Cicek Adedi, Cicek Cinsi ...) — Ahmet 18.12.2026.
 * Tanimlar ikas'tan okunur (okuma anahtari yeter: listProductAttribute), 10 dk onbellek: ikas'ta eklenen alan/secenek kendiliginden gelir.
 * Taslakta: icerik['ozel_alanlar'] = { alanId: { o:[secenekId...], v:'metin', k:'anlatim'|'sablon'|'kategori'|'kopya'|'elle' } }.
 * Oneri (ucretsiz, kural tabanli; OpenAI yok): anlatim + baslik + kategori adlari > kategori sablonu (Ayarlar) > ayni kategorideki ikas urunlerinin cogunlugu.
 * Gonderim: saveProduct.attributes = [{productAttributeId, productAttributeOptionId | value}] (ue_ikas_girdi).
 */
require_once __DIR__ . '/ikas.php';
require_once __DIR__ . '/urun_kural.php';

const OA_SECIMLI = ['CHOICE', 'MULTIPLE_CHOICE', 'COLOR_THUMBNAIL_MULTIPLE_CHOICE'];
const OA_ONERI_KAYNAK = ['anlatim', 'sablon', 'kategori'];
const OA_KAYNAKLAR = ['anlatim', 'sablon', 'kategori', 'kopya', 'elle'];

/** [{id, ad, tip, coklu, tur: cip|evethayir|metin|sayi|yok, secenekler:[{id, ad}]}] — ikas sirasinda.
 *  Site kurali: "Kampanyalı Ürün" kullanilmaz (oneri, kopya, gonderim ve ekranda yok; ikas'taki tanima dokunulmaz). */
function oa_tanimlar(bool $yenile = false): array {
  return array_values(array_filter(oa_tanimlar_ham($yenile), static fn($a) => !in_array(ikas_norm($a['ad']), ['kampanyali urun'], true)));
}
/** Kullanilmayan ozel alanlarin id'leri (eski taslaktaki secimi sorun sayilmaz, gonderilmez). */
function oa_kullanilmaz_idler(): array {
  try { return array_column(array_filter(oa_tanimlar_ham(), static fn($a) => in_array(ikas_norm($a['ad']), ['kampanyali urun'], true)), 'id'); } catch (Throwable $e) { return []; }
}
function oa_tanimlar_ham(bool $yenile = false): array {
  return ue_onbellek('ozel-alanlar', 600, static function () {
    $o = [];
    foreach (ikas_graphql('{ listProductAttribute { id name type deleted options { id name deleted } } }')['listProductAttribute'] ?? [] as $a) {
      if (!empty($a['deleted']) || empty($a['id'])) continue;
      $tip = (string)$a['type'];
      $tur = in_array($tip, OA_SECIMLI, true) ? 'cip' : ['BOOLEAN' => 'evethayir', 'TEXT' => 'metin', 'NUMERIC' => 'sayi'][$tip] ?? 'yok';
      $sec = [];
      foreach ($a['options'] ?? [] as $s) if (empty($s['deleted']) && !empty($s['id'])) $sec[] = ['id' => (string)$s['id'], 'ad' => trim((string)$s['name'])];
      $o[] = ['id' => (string)$a['id'], 'ad' => trim((string)$a['name']), 'tip' => $tip, 'coklu' => $tip !== 'CHOICE', 'tur' => $tur, 'secenekler' => $sec];
    }
    return $o;
  }, $yenile);
}

/** Gelen secimi tanimlara gore temizler (bilinmeyen alan/secenek atilir; tek secimde en cok 1). */
function oa_temizle($secim, array $tanim, bool $kaynakla = true): array {
  $o = []; if (!is_array($secim)) return $o;
  foreach ($tanim as $a) {
    $x = $secim[$a['id']] ?? null; if (!is_array($x)) continue;
    $r = [];
    if ($a['tur'] === 'cip') {
      $gec = array_column($a['secenekler'], 'id');
      $r['o'] = array_values(array_unique(array_filter(array_map('strval', (array)($x['o'] ?? [])), static fn($s) => in_array($s, $gec, true))));
      if (!$a['coklu']) $r['o'] = array_slice($r['o'], 0, 1);
      if (!$r['o']) continue;
    } elseif ($a['tur'] === 'evethayir') {
      $v = (string)($x['v'] ?? ''); if (!in_array($v, ['true', 'false'], true)) continue; $r['v'] = $v;
    } elseif ($a['tur'] === 'metin' || $a['tur'] === 'sayi') {
      $v = trim(mb_substr((string)($x['v'] ?? ''), 0, 500)); if ($v === '') continue;
      if ($a['tur'] === 'sayi') { $v = str_replace(',', '.', $v); if (!is_numeric($v)) throw new RuntimeException($a['ad'] . ' sayı olmalı'); }
      $r['v'] = $v;
    } else continue;
    if ($kaynakla) $r['k'] = in_array($x['k'] ?? '', OA_KAYNAKLAR, true) ? $x['k'] : 'elle';
    $o[$a['id']] = $r;
  }
  return $o;
}

/** Okunur ozet: ["Çiçek Cinsi: Şakayık", ...] */
function oa_ozet(array $secim, array $tanim): array {
  $o = [];
  foreach ($tanim as $a) {
    $x = $secim[$a['id']] ?? null; if (!$x) continue;
    if (!empty($x['o'])) { $ad = array_column($a['secenekler'], 'ad', 'id'); $o[] = $a['ad'] . ': ' . implode(', ', array_map(static fn($s) => $ad[$s] ?? '?', $x['o'])); }
    elseif (isset($x['v'])) $o[] = $a['ad'] . ': ' . ($a['tur'] === 'evethayir' ? ($x['v'] === 'true' ? 'Evet' : 'Hayır') : $x['v']);
  }
  return $o;
}

/** saveProduct.attributes */
function oa_ikas_girdi(array $secim, array $tanim): array {
  $o = [];
  foreach (oa_temizle($secim, $tanim, false) as $id => $x) {
    if (!empty($x['o'])) foreach ($x['o'] as $s) $o[] = ['productAttributeId' => $id, 'productAttributeOptionId' => $s];
    elseif (isset($x['v'])) $o[] = ['productAttributeId' => $id, 'value' => $x['v']];
  }
  return $o;
}

/** ikas urununun attributes listesi -> secim */
function oa_ikastan(array $liste): array {
  $o = [];
  foreach ($liste as $x) {
    $id = (string)($x[0] ?? $x['productAttributeId'] ?? ''); if ($id === '') continue;
    $s = $x[1] ?? $x['productAttributeOptionId'] ?? null; $v = $x[2] ?? $x['value'] ?? null;
    if ($s) $o[$id]['o'][] = (string)$s; elseif ($v !== null && $v !== '') $o[$id]['v'] = (string)$v;
  }
  return $o;
}

/* ---------- kategori sablonlari (Ayarlar > Urun & Icerik > Ozel alan sablonlari) ---------- */
function oa_sablonlar(): array { $j = json_decode((string)ikas_ayar('ue_oa_sablon', ''), true); return is_array($j) ? $j : []; }
function oa_sablon_kaydet(string $katId, $secim): array {
  if (!preg_match('/^[A-Za-z0-9-]{1,64}$/', $katId)) throw new RuntimeException('kategori geçersiz');
  $s = oa_sablonlar(); $t = oa_temizle($secim, oa_tanimlar(), false);
  if ($t) $s[$katId] = $t; else unset($s[$katId]);
  ikas_ayar_yaz('ue_oa_sablon', $s ? json_encode($s, JSON_UNESCAPED_UNICODE) : null);
  return $s;
}

/* ---------- oneri ---------- */
/** Kucuk harf, Turkce harfsiz, noktalama -> bosluk; basta/sonda bosluk. */
function oa_norm(string $s): string { return ' ' . trim(preg_replace('/[^a-z0-9]+/', ' ', ikas_norm($s))) . ' '; }

/** Anlatimdan secim: alan basina eslesen secenekler. Bilesik secenek ("Şakayık, Lilyum") tum parcalari geciyorsa secilir; kapsanan tekliler dusulur. */
function oa_metinden(string $metin, array $tanim, bool $cikarim = true): array {
  $m = oa_norm($metin);
  $m = preg_replace('/ \d+ (adet )?(cikolata|cikolatali|truf)/', ' $2', $m);   // "80 çikolata": çiçek adedi değil
  $m = preg_replace('/ (\d+ )?anne gul\w*/', ' ', $m);                      // "2 anne gülü": çiçek cinsi/adedi değil
  $m = preg_replace('/ [a-z0-9]+ (li |lu )?yerine /', ' ', $m);             // "beyaz yerine pembe": eskisi sayılmaz (benzer üründen farkı)
  $m = strtr($m, [' pudra ' => ' pudra pembe ', ' krem ' => ' krem beyaz ', ' ekru ' => ' ekru beyaz ', ' bordo ' => ' bordo kirmizi ']); // renk karsiliklari (Pudra=Pembe ...)
  $o = [];
  foreach ($tanim as $a) {
    if ($a['tur'] !== 'cip' || !$a['secenekler']) continue;
    $parca = [];
    foreach ($a['secenekler'] as $s) foreach (explode(',', $s['ad']) as $p) { $p = trim(oa_norm($p)); if ($p !== '') $parca[$p] = true; }
    $parca = array_keys($parca); usort($parca, static fn($x, $y) => strlen($y) <=> strlen($x));
    $w = $m; $bulunan = [];
    foreach ($parca as $p) {
      $p = (string)$p;
      if (preg_match('/^(\d+) l[iu] set$/', $p, $n) || preg_match('/^(\d+)l[iu] set$/', $p, $n)) $re = '/(?<![0-9])' . $n[1] . ' ?l[iu](?![a-z])/';
      elseif (ctype_digit($p)) $re = '/(?<![0-9])' . $p . '(?![0-9])/';
      else $re = '/(?<![a-z0-9])' . str_replace(' ', ' +', preg_quote($p, '/')) . '/';
      if (preg_match($re, $w)) { $bulunan[$p] = true; $w = preg_replace($re, ' ', $w); }
    }
    $aday = [];
    foreach ($a['secenekler'] as $s) {
      $ps = array_values(array_filter(array_map(static fn($p) => trim(oa_norm($p)), explode(',', $s['ad']))));
      if ($ps && !array_diff($ps, array_keys($bulunan))) $aday[] = ['id' => $s['id'], 'p' => $ps];
    }
    if (!$aday) continue;
    $kalan = array_values(array_filter($aday, static function ($x) use ($aday) {
      foreach ($aday as $y) if (count($y['p']) > count($x['p']) && !array_diff($x['p'], $y['p'])) return false;
      return true;
    }));
    usort($kalan, static fn($x, $y) => count($y['p']) <=> count($x['p']));
    $o[$a['id']] = ['o' => array_column($a['coklu'] ? $kalan : array_slice($kalan, 0, 1), 'id'), 'k' => 'anlatim'];
  }
  // Set Çeşidi: içerikten (çiçek + çikolata + söz tepsisi = Komple Söz Seti, 4'lü değil — açıkça yazılsa da; sunum sayısına göre 2'li/3'lü/4'lü; yalnız buket / yalnız çikolata).
  // "İsteme tepsisi" çikolata sunumudur, söz tepsisi değil. Yalniz farki anlatan metinde ($cikarim=false) yapilmaz.
  if ($cikarim) foreach ($tanim as $a) {
    if (!str_contains(oa_norm($a['ad']), ' set cesidi ')) continue;
    $p = ur_parcalar($metin);
    $komple = $p['cicek'] && $p['cikolata'] && $p['soz_tepsi'];
    if (isset($o[$a['id']]) && !$komple) continue;
    $hedef = $komple ? 'komple soz seti' : ($p['cicek'] && $p['cikolata'] ? [1 => '2li set', 2 => '3lu set'][$p['sunum_adet']] ?? ($p['sunum_adet'] >= 3 ? '4lu set' : '2li set')
      : ($p['cicek'] && !$p['soz_tepsi'] ? 'sadece buket' : ($p['cikolata'] && !$p['soz_tepsi'] ? 'sadece cikolata' : null)));
    if ($hedef) foreach ($a['secenekler'] as $s) if (trim(oa_norm($s['ad'])) === $hedef) $o[$a['id']] = ['o' => [$s['id']], 'k' => 'anlatim'];
  }
  return $o;
}

/** Ayni kategorideki ikas urunlerinde %60+ ayni deger varsa (en az 3 urun). Kategori ortak urun yoksa tum katalog. */
function oa_kategoriden(array $katIdleri, array $tanim): array {
  $kat = ue_katalog(); $grup = array_filter($kat, static fn($u) => array_intersect($u['kat'] ?? [], $katIdleri));
  if (count($grup) < 3) $grup = $kat;
  $n = count($grup); if ($n < 3) return [];
  $o = [];
  foreach ($tanim as $a) {
    if ($a['tur'] !== 'cip' || trim(oa_norm($a['ad'])) === 'renk') continue; // renk tahmin edilmez: anlatimda yoksa kullanici secer (Ahmet 22.12.2026)
    $say = [];
    foreach ($grup as $u) { $s = oa_ikastan($u['oa'] ?? [])[$a['id']]['o'] ?? []; if (!$s) continue; sort($s); $k = implode('|', $s); $say[$k] = ($say[$k] ?? 0) + 1; }
    if (!$say) continue; arsort($say); $k = (string)array_key_first($say);
    if ($say[$k] >= 0.6 * $n) $o[$a['id']] = ['o' => explode('|', $k), 'k' => 'kategori'];
  }
  return oa_temizle($o, $tanim);
}

/** Secilen kategorilerin sablonu: oncelik sirasinda ilk dolu kategori kazanir. */
function oa_sablondan(PDO $pdo, array $katIdleri, array $tanim): array {
  $s = oa_sablonlar(); $o = [];
  foreach (ue_kat_liste($pdo) as $k) {
    if (!in_array($k['id'], $katIdleri, true) || empty($s[$k['id']])) continue;
    foreach ($s[$k['id']] as $id => $x) if (!isset($o[$id])) $o[$id] = $x + ['k' => 'sablon'];
  }
  foreach ($o as &$x) $x['k'] = 'sablon'; unset($x);
  return oa_temizle($o, $tanim);
}

/** Taslak icin oneri (elle/kopya alanlara dokunmaz). */
function oa_oner(PDO $pdo, array $t, array $tanim): array {
  $katAd = array_column(ue_kategoriler($pdo), 'ad', 'id');
  $metin = $t['kaba_metin'] . "\n" . ($t['icerik']['baslik'] ?? '') . "\n" . implode("\n", array_map(static fn($k) => $katAd[$k] ?? '', $t['kategori_idleri']));
  $kat = []; try { $kat = oa_kategoriden($t['kategori_idleri'], $tanim); } catch (Throwable $e) {}
  $yeni = oa_metinden($metin, $tanim) + oa_sablondan($pdo, $t['kategori_idleri'], $tanim) + $kat;
  $eski = (array)($t['icerik']['ozel_alanlar'] ?? []);
  foreach ($eski as $id => $x) if (!in_array($x['k'] ?? 'elle', OA_ONERI_KAYNAK, true)) $yeni[$id] = $x;
  return oa_temizle($yeni, $tanim);
}

/** Oneriyi taslaga yazar (gonderilmis taslaga dokunmaz). Hata olursa sessiz: oneri yardimci bir ozellik. */
function oa_oner_kaydet(PDO $pdo, int $id): void {
  try {
    $t = ue_taslak($pdo, $id); if ($t['durum'] === 'gonderildi') return;
    $ic = $t['icerik']; $ic['ozel_alanlar'] = oa_oner($pdo, $t, oa_tanimlar());
    $pdo->prepare('UPDATE urun_taslak SET icerik = ? WHERE id = ?')->execute([json_encode($ic, JSON_UNESCAPED_UNICODE), $id]);
  } catch (Throwable $e) { error_log('oa_oner: ' . get_class($e)); }
}

/** Benzer ikas urunleri (ortak kategori sayisina, sonra yeniye gore): [{ad, ortak, secim, ozet}] */
function oa_benzer(PDO $pdo, array $t, array $tanim, int $en = 40): array {
  $o = [];
  foreach (ue_katalog() as $u) {
    $ortak = count(array_intersect($u['kat'] ?? [], $t['kategori_idleri'])); if (!$ortak || empty($u['oa'])) continue;
    $s = oa_temizle(array_map(static fn($x) => $x + ['k' => 'kopya'], oa_ikastan($u['oa'])), $tanim); if (!$s) continue;
    $o[] = ['ad' => (string)($u['ad'] ?? $u['sku']), 'sku' => $u['sku'], 'ortak' => $ortak, 'ts' => $u['ts'], 'secim' => $s, 'ozet' => oa_ozet($s, $tanim)];
  }
  usort($o, static fn($a, $b) => [$b['ortak'], $b['ts']] <=> [$a['ortak'], $a['ts']]);
  return array_map(static function ($x) { unset($x['ts']); return $x; }, array_slice($o, 0, $en));
}
