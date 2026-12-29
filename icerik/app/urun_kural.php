<?php
/**
 * Site kurallari (Ahmet 22.12.2026; kaynak: ~/projeler/urun-ajani/urun-kurallari.md ile ayni): yeni urun ikas'a gitmeden once denetlenir.
 * - Ad: en fazla 80 karakter, emoji / "tören" / "akrilik" yok; kart rozetleri addan okunur (ur_rozet = sitedeki sayiOku'nun birebir karsiligi).
 * - Marka her zaman KY Home (ue_magaza). Etiket: sunumluk secimi olan sete birebir "Sunumluk Seçilebilir"; "çok satan" panelden eklenmez.
 * - Kategori zorunlu; cicek + cikolata + soz tepsisi = Komple Söz Setleri (4'lu degil). Akrilik yok, Pleksi.
 * - Kisisellestirme: urun tipine gore MEVCUT set (UR_TUR_SET adlari); panel set / secenek olusturmaz. Setteki kural disi seyler yalniz listelenir.
 * - SEO: baslik <= 60, aciklama 140-155 karakter.
 * Denetim sonucu: sorun (gonderimi durdurur) / uyari (gondermeden once bak) / bilgi (ikas'taki setle ilgili not; panel degistirmez).
 */

const UR_AD_EN_COK = 80;
const UR_SEO_BASLIK = 60;
const UR_SEO_ACIKLAMA = [140, 155];
const UR_SUNUMLUK_ETIKET = 'Sunumluk Seçilebilir';
const UR_YASAK_ETIKET = ['cok satan'];             // ikas_norm bicimi
const UR_KULLANILMAZ_OA = ['kampanyali urun'];      // ozel alan (ikas_norm)
const UR_RENKLER = ['Beyaz', 'Pembe', 'Kırmızı', 'Mavi', 'Kahve', 'Lila', 'Karışık'];
const UR_TUR_AD = ['ikili' => "2'li set", 'uclu' => "3'lü set", 'dortlu' => "4'lü set", 'komple' => 'Komple söz seti', 'buket' => 'Tek buket',
                   'cikolata' => 'Yalnız çikolata', 'tepsi' => 'Söz tepsisi seti'];
const UR_CICEKLI = ['ikili', 'uclu', 'dortlu', 'komple', 'buket'];
const UR_CIKOLATALI = ['ikili', 'uclu', 'dortlu', 'komple', 'cikolata'];
/** Urun tipi -> ikas'taki MEVCUT kisisellestirme seti (ad, birebir; katalogdaki urunlerin cogunlugu, 22.12.2026). */
/** 4'lu: sablon 2'li/3'luden farkli (Ahmet 22.12.2026) -> mevcut 4'lu urunlerde bagli setten bulunur (ur_dortlu_set); emin olunamazsa baglanmaz. */
const UR_TUR_SET = ['ikili' => 'Test Çiçek Çikolata', 'uclu' => 'Test 2 Çiçek Çikolata İki Sunumluk Seçimi',
                    'komple' => 'Test Çiçek Çikolata', 'buket' => 'Tek Buket', 'cikolata' => 'Çiçek Çikolata Kiselleştirmeleri',
                    'tepsi' => 'Tepsi Seti Yüzüklük Yok Cezve Yok', 'tepsi_cezve' => 'Tepsi Seti Yüzüklük Yok Cezve Var', 'tepsi_resim' => 'Tepsi Seti Resimli'];
/** Sitenin adindan tanidigi secenekler (yazim birebir). */
const UR_SITE_SECENEK = ['Konsept Rengi', 'Gelin İsmi', 'Damat İsmi', 'Tarih', 'Çikolata Etiketi Seç', 'Çikolata Etiketi', 'Çikolata Sunumluğu Seçimi', 'Sunumluk Modeli',
                         'Kendi Etiketim', 'Ekstra Çikolata', 'Ekstra Anne Gülü', 'Sipariş Hakkında Detaylar'];
const UR_TEPSI_SECENEK = ['Söz Tepsisi Yazısı', 'Damat Tepsisi Yazısı', 'Fincan Bardağı Yazısı', 'Fincan Tabağı', 'Damat Peçetesi'];
const UR_EKSTRA_CIKOLATA_20 = 260; // her 20 adet

/** Sitedeki rozet okuyucunun (kyhome.com.tr, ikas Scriptler, sayiOku) birebir karsiligi. c: cicek rozeti, k: cikolata rozeti; 0 = rozet cikmaz.
 *  JS kopyasi: assets/ui/urun-ekle.js (rozetOku). */
function ur_rozet(string $ad): array {
  $r = ['c' => 0, 'k' => 0];
  if (!preg_match_all('/\d{2,3}/u', $ad, $m, PREG_OFFSET_CAPTURE)) return $r;
  foreach ($m[0] as [$sayi, $bayt]) {
    $son = mb_substr(substr($ad, $bayt + strlen($sayi)), 0, 48);
    if (preg_match('/\d{2,3}/u', $son, $x, PREG_OFFSET_CAPTURE)) $son = substr($son, 0, $x[0][1]);
    $ic = preg_match('/çikolata/iu', $son, $y, PREG_OFFSET_CAPTURE) ? $y[0][1] : -1;
    $fl = preg_match('/buket|aranjman|çiçek|gül|şakayık|lilyum|lale|orkide|manolya|papatya/iu', $son, $y, PREG_OFFSET_CAPTURE) ? $y[0][1] : -1;
    if ($ic > -1 && ($fl < 0 || $ic < $fl)) { if (!$r['k']) $r['k'] = (int)$sayi; }
    elseif ($fl > -1) { if (!$r['c']) $r['c'] = (int)$sayi; }
  }
  return $r;
}

/** Karsilastirma icin: kucuk harf, Turkce harfsiz, noktalama -> bosluk, basta/sonda bosluk. */
function ur_norm(string $s): string { return ' ' . trim(preg_replace('/[^a-z0-9]+/', ' ', ikas_norm($s))) . ' '; }

/** Metindeki icerik parcalari (anne gulu cicek sayilmaz; "isteme tepsisi" cikolata sunumudur, soz tepsisi degil). */
function ur_parcalar(string $metin): array {
  $m = preg_replace('/ (\d+ )?anne gul\w*/', ' ', ur_norm($metin));
  $sunum = [];
  if (preg_match('/ cam kutu/', $m)) $sunum['cam_kutu'] = 80;
  if (preg_match('/ sunumluk/', preg_replace('/ sunumluk secilebilir/', ' ', $m))) $sunum['sunumluk'] = preg_match('/ (iki|2) (adet )?sunumluk/', $m) ? 160 : 80; // her sunumluk 80; "iki sunumluk" 160 ("2 katlı sunumluk" tek sunumluktur)
  if (preg_match('/ isteme tepsi/', $m)) $sunum['isteme_tepsisi'] = 36;
  return [
    'cicek' => (bool)preg_match('/ (buket|aranjman|cicek|gul|gonca|sakayik|lilyum|manolya|lale|orkide|papatya)/', $m),
    'cikolata' => (bool)($sunum || preg_match('/ (cikolata|madlen|truf)/', $m)),
    'soz_tepsi' => (bool)preg_match('/(?<!isteme) tepsi/', $m),
    'cezve' => (bool)preg_match('/ cezve/', $m),
    'resimli' => (bool)preg_match('/ (resimli|fotografli) /', $m),
    'sunum' => $sunum,
    'sunum_adet' => count($sunum) + (($sunum['sunumluk'] ?? 0) === 160 ? 1 : 0), // "iki sunumluk" iki sunumdur
  ];
}

/** Urun tipi: once icerik, sonra kategori, sonra Set Cesidi secimi, sonra anlatim.
 *  4'lu (Ahmet 29.12.2026) = cicek + 1 sunumluk + 1 isteme tepsisi (ya da 2. sunumluk) + soz tepsi seti -> cicek + cikolata + soz tepsisi
 *  ve en az 2 cikolata sunumu. Komple = cicek + cikolata (tek sunum) + soz tepsisi. */
function ur_tur(string $metin, array $katAdlari, ?string $setCesidi = null): ?string {
  $p = ur_parcalar($metin);
  if ($p['cicek'] && $p['cikolata'] && $p['soz_tepsi']) return $p['sunum_adet'] >= 2 ? 'dortlu' : 'komple';
  $k = ur_norm(implode(' | ', $katAdlari));
  if (str_contains($k, ' komple soz setleri ')) return 'komple';
  foreach (['2li' => 'ikili', '3lu' => 'uclu', '4lu' => 'dortlu'] as $on => $t) if (str_contains($k, " $on isteme cicegi ve cikolatasi")) return $t;
  if (preg_match('/ (soz tepsisi|damat kahvesi tepsisi|soz ve nisan tepsisi)/', $k)) return 'tepsi';
  if (preg_match('/ (isteme cicegi buketleri|gelin buketleri) /', $k)) return 'buket';
  if (str_contains($k, ' isteme cikolatasi ')) return 'cikolata';
  $s = $setCesidi !== null ? trim(ur_norm($setCesidi)) : '';
  $esle = ['2li set' => 'ikili', '3lu set' => 'uclu', '4lu set' => 'dortlu', 'komple soz seti' => 'komple', 'sadece buket' => 'buket', 'sadece cikolata' => 'cikolata'];
  if (isset($esle[$s])) return $esle[$s];
  if ($p['cicek'] && $p['cikolata']) return $p['sunum_adet'] >= 3 ? 'dortlu' : ($p['sunum_adet'] === 2 ? 'uclu' : 'ikili');
  if ($p['cicek']) return 'buket';
  if ($p['cikolata']) return 'cikolata';
  if ($p['soz_tepsi']) return 'tepsi';
  return null;
}

/** Beklenen toplam cikolata: anlatimda sayi varsa o (60 madlen + 20 dolgulu = 80), yoksa sunumlardan (cam kutu / sunumluk 80, isteme tepsisi 36). */
function ur_cikolata_beklenen(string $not, string $metin): array {
  if (preg_match_all('/(?<![0-9])(\d{1,4}) (?:adet )?(?:sutlu )?(?:madlen|dolgulu|cikolata|truf)/', ur_norm($not), $m) && $m[1]) {
    $s = array_map('intval', $m[1]); $top = array_sum($s);
    foreach ($s as $x) if ($x * 2 === $top) return [$x, 'not']; // "60 madlen + 20 dolgulu = 80 çikolata"
    return [$top, 'not'];
  }
  $p = ur_parcalar($metin);
  return $p['sunum'] ? [array_sum($p['sunum']), 'sunum'] : [null, ''];
}

/** Ozel alan tanimindan secili Set Cesidi adi (varsa). */
function ur_set_cesidi(array $ozelAlan, array $tanim): ?string {
  foreach ($tanim as $a) if (trim(ur_norm($a['ad'])) === 'set cesidi' && !empty($ozelAlan[$a['id']]['o'])) {
    $ad = array_column($a['secenekler'], 'ad', 'id'); return $ad[$ozelAlan[$a['id']]['o'][0]] ?? null;
  }
  return null;
}

/** Tip icin beklenen MEVCUT set (ikas'ta adiyla bulunur). [id|null, ad|null] */
function ur_set_oneri(?string $tur, string $metin, array $setler): array {
  if (!$tur) return [null, null];
  $anahtar = $tur;
  if ($tur === 'tepsi') { $p = ur_parcalar($metin); $anahtar = $p['resimli'] ? 'tepsi_resim' : ($p['cezve'] ? 'tepsi_cezve' : 'tepsi'); }
  if ($tur === 'dortlu') return ur_dortlu_set($setler);
  $ad = UR_TUR_SET[$anahtar] ?? null; if (!$ad) return [null, null];
  foreach ($setler as $s) if (ikas_norm($s['ad']) === ikas_norm($ad)) return [$s['id'], $s['ad']];
  return [null, $ad];
}

/** Mevcut 4'lu urunlerde (kategori ya da Set Cesidi 4'lu) bagli set: tek ve 2'li/3'lu setlerinden farkliysa o; degilse [null, null] (kullanici secer). */
function ur_dortlu_set(array $setler): array {
  $say = [];
  try {
    $katAd = []; foreach (db()->query('SELECT id, ad FROM ikas_kategori')->fetchAll(PDO::FETCH_NUM) as [$i, $a]) $katAd[$i] = $a;
    $tanim = oa_tanimlar();
    foreach (ue_katalog() as $u) {
      $k = ur_norm(implode(' | ', array_map(static fn($x) => $katAd[$x] ?? '', $u['kat'] ?? [])));
      $sc = ur_set_cesidi(oa_ikastan($u['oa'] ?? []), $tanim);
      if ((str_contains($k, ' 4lu isteme cicegi') || ($sc !== null && trim(ur_norm($sc)) === '4lu set')) && !empty($u['set'])) $say[$u['set']] = ($say[$u['set']] ?? 0) + 1;
    }
  } catch (Throwable $e) { return [null, null]; }
  if (count($say) !== 1) return [null, null];
  $id = (string)array_key_first($say); $ad = null;
  foreach ($setler as $s) if ($s['id'] === $id) $ad = $s['ad'];
  if (!$ad || in_array(ikas_norm($ad), [ikas_norm(UR_TUR_SET['ikili']), ikas_norm(UR_TUR_SET['uclu'])], true)) return [null, null];
  return [$id, $ad];
}

function ur_sunumluk_var(?array $set): bool {
  if (!$set) return false;
  foreach ($set['alanlar'] as $a) if (in_array(ikas_norm($a['ad']), [ikas_norm('Çikolata Sunumluğu Seçimi'), ikas_norm('Sunumluk Modeli')], true)) return true;
  return false;
}

/** ikas'a gidecek etiketler: "çok satan" cikar, "Sunumluk Seçilebilir" yalniz sunumluk secimi olan sette ya da 4'lu sette (birebir yazim). */
function ur_etiketler(array $etiketler, ?array $set, ?string $tur = null): array {
  $o = [];
  foreach ($etiketler as $x) {
    $n = ikas_norm((string)$x);
    if ($n === '' || in_array($n, UR_YASAK_ETIKET, true) || $n === ikas_norm(UR_SUNUMLUK_ETIKET)) continue;
    $o[] = (string)$x;
  }
  if (ur_sunumluk_var($set) || $tur === 'dortlu') $o[] = UR_SUNUMLUK_ETIKET;
  return $o;
}

/** Bir kisisellestirme setinin site kurallarina uygunlugu (yalniz LISTELENIR; panel ikas'taki seti degistirmez). */
function ur_set_denetim(array $set, ?string $tur): array {
  $not = []; $ad = $set['ad'];
  $bil = array_map('ikas_norm', array_merge(UR_SITE_SECENEK, UR_TEPSI_SECENEK, ['Etiket Görselinizi Yükleyin']));
  $tepsili = $tur === 'tepsi' || $tur === 'komple';
  $konsept = null;
  foreach ($set['alanlar'] as $a) {
    $n = ikas_norm($a['ad']);
    if ($n === ikas_norm('Konsept Rengi')) $konsept = $a;
    if (in_array($tur, UR_CICEKLI, true) || in_array($tur, UR_CIKOLATALI, true) || $tur === 'tepsi')
      if (!in_array($n, $bil, true)) $not[] = "\"$ad\" setinde site adı tanımıyor: \"{$a['ad']}\"";
    if ($tur === 'tepsi' && in_array($n, [ikas_norm('Gelin İsmi'), ikas_norm('Damat İsmi')], true) && !$a['zorunlu']) $not[] = "\"$ad\": tepside \"{$a['ad']}\" zorunlu olmalı (ikas'ta isteğe bağlı)";
    foreach ($a['degerler'] ?? [] as $d) {
      if (preg_match('/\d\s*(tl|₺)|₺|\(\+?\d+/iu', $d['ad'])) $not[] = "\"$ad\" › {$a['ad']}: değer adında fiyat var (\"{$d['ad']}\"); fark seçeneğin fiyat alanında durmalı";
      if ($n === ikas_norm('Sunumluk Modeli') && !preg_match('/\d+\s*x\s*\d+$/iu', $d['ad'])) $not[] = "\"$ad\" › Sunumluk Modeli: \"{$d['ad']}\" ölçüsüz (biçim: Model adı 30x20)";
      if ($n === ikas_norm('Ekstra Çikolata')) {
        if (!preg_match('/^\+(\d+)\b/u', $d['ad'], $x)) $not[] = "\"$ad\" › Ekstra Çikolata: \"{$d['ad']}\" +20/+40/+60/+80/+100 biçiminde değil";
        elseif (abs((float)($d['fiyat'] ?? 0) - (int)$x[1] / 20 * UR_EKSTRA_CIKOLATA_20) > 0.01) $not[] = "\"$ad\" › Ekstra Çikolata {$d['ad']}: fiyat " . (float)($d['fiyat'] ?? 0) . ' TL, olması gereken ' . ((int)$x[1] / 20 * UR_EKSTRA_CIKOLATA_20) . ' TL';
      }
    }
  }
  if ($tur && $tur !== 'cikolata' || $tepsili) {
    if (!$konsept) $not[] = "\"$ad\" setinde Konsept Rengi yok";
    else {
      if (!$konsept['zorunlu']) $not[] = "\"$ad\": Konsept Rengi zorunlu olmalı";
      $dv = array_map(static fn($d) => $d['ad'], $konsept['degerler'] ?? []);
      if ($dv && array_map('ikas_norm', $dv) !== [ikas_norm('Gold'), ikas_norm('Gümüş')]) $not[] = "\"$ad\" › Konsept Rengi değerleri \"" . implode(', ', $dv) . "\" (olması gereken: Gold, Gümüş)";
    }
  }
  return array_values(array_unique($not));
}

/** ikas "Renk" ozel alani: coklu secim ve 7 renk. Fark varsa listelenir (degistirilmez). */
function ur_renk_denetim(array $tanimHam): array {
  foreach ($tanimHam as $a) if (trim(ur_norm($a['ad'])) === 'renk') {
    $not = [];
    if ($a['tip'] !== 'MULTIPLE_CHOICE') $not[] = 'ikas Renk özelliği çoklu seçim değil (' . $a['tip'] . ')';
    $var = array_column($a['secenekler'], 'ad');
    $eksik = array_diff(array_map('ikas_norm', UR_RENKLER), array_map('ikas_norm', $var));
    $fazla = array_diff(array_map('ikas_norm', $var), array_map('ikas_norm', UR_RENKLER));
    if ($eksik) $not[] = 'ikas Renk özelliğinde eksik: ' . implode(', ', array_intersect_key(UR_RENKLER, $eksik));
    if ($fazla) $not[] = 'ikas Renk özelliğinde fazladan: ' . implode(', ', array_intersect_key($var, $fazla));
    return $not;
  }
  return ['ikas\'ta Renk özelliği bulunamadı'];
}

/**
 * Taslagin tam denetimi. $t: ue_taslak(); $ic: icerik; $setler: ue_setler(); $katAd: [id => ad]; $tanim: oa_tanimlar().
 * Donus: tur, rozet, beklenen cikolata, set onerisi, sorun[], uyari[], bilgi[].
 */
function ur_denetle(array $t, array $setler, array $katAd, array $tanim): array {
  $ic = $t['icerik']; $ad = trim((string)($ic['baslik'] ?? '')); $sorun = []; $uyari = []; $bilgi = [];
  $katAdlari = array_values(array_filter(array_map(static fn($k) => $katAd[$k] ?? null, $t['kategori_idleri'])));
  $metin = $t['kaba_metin'] . "\n" . $ad;
  $setCesidi = ur_set_cesidi((array)($ic['ozel_alanlar'] ?? []), $tanim);
  $tur = ur_tur($metin, $katAdlari, $setCesidi);
  $rozet = ur_rozet($ad);
  // Ad
  if (mb_strlen($ad) > UR_AD_EN_COK) $sorun[] = 'ürün adı ' . mb_strlen($ad) . ' karakter (en fazla ' . UR_AD_EN_COK . ')';
  if (preg_match('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}]/u', $ad)) $sorun[] = 'ürün adında emoji var';
  if (preg_match('/(^|[^\p{L}])tören/iu', $ad)) $sorun[] = 'ürün adında "tören" geçiyor';
  if (preg_match('/\d\s*(tl|₺)\b|₺/iu', $ad)) $sorun[] = 'ürün adında fiyat var';
  foreach (['ürün adı' => $ad, 'açıklama' => strip_tags((string)($ic['aciklama_html'] ?? '')), 'SEO başlığı' => (string)($ic['meta_baslik'] ?? ''), 'SEO açıklaması' => (string)($ic['meta_aciklama'] ?? '')] as $yer => $s)
    if (preg_match('/akrilik/iu', $s)) $sorun[] = "$yer: \"akrilik\" yerine \"pleksi\" yazın";
  if ($ad !== '' && $tur) {
    if (in_array($tur, UR_CICEKLI, true) && !$rozet['c']) $uyari[] = 'addan çiçek rozeti okunmuyor: çiçek adedi (2-3 haneli) ve hemen ardından çiçek kelimesi gelmeli, araya yalnız renk girer (ör. "41\'li Beyaz Gül Buketi")';
    if (in_array($tur, UR_CIKOLATALI, true) && !$rozet['k']) $uyari[] = 'addan çikolata rozeti okunmuyor: toplam tek sayı + "çikolata" (ör. "80 Çikolatalı")';
    if ($tur === 'buket' && $rozet['k']) $uyari[] = 'tek bukette çikolata yazılmaz';
  }
  if (preg_match('/madlen|dolgulu/iu', $ad)) $uyari[] = 'adda madlen/dolgulu ayrımı olmaz; yalnız toplam çikolata (60 madlen + 20 dolgulu = "80 Çikolatalı")';
  [$bek, $bekK] = in_array($tur, UR_CIKOLATALI, true) ? ur_cikolata_beklenen($t['kaba_metin'], $metin) : [null, ''];
  if ($bek && $rozet['k'] && $rozet['k'] !== $bek) // adda / notta yazilan gecerlidir: gonderim durmaz, yalniz not
    $bilgi[] = "Çikolata: adda {$rozet['k']}, " . ($bekK === 'not' ? "anlatımda $bek" : "standart $bek (her sunumluk / cam kutu 80, isteme tepsisi 36)") . ' — doğruysa böyle kalabilir';
  // Kategori
  if (!$t['kategori_idleri']) $sorun[] = 'kategori seçilmedi (sitedeki sorular kategoriye bağlı)';
  foreach ($katAdlari as $k) if (preg_match('/akrilik/iu', $k)) $sorun[] = "\"$k\" seçilemez: akrilik ürün Pleksi kategorisine girer";
  if ($tur === 'komple') {
    if (!array_filter($katAdlari, static fn($k) => str_contains(ur_norm($k), ' komple soz setleri '))) $sorun[] = 'çiçek + çikolata + tepsi: kategori "Komple Söz Setleri" olmalı';
    foreach ($katAdlari as $k) if (preg_match('/^ 4lu /', ur_norm($k))) $sorun[] = "Komple set \"$k\" kategorisine konmaz";
    if ($setCesidi !== null && trim(ur_norm($setCesidi)) !== 'komple soz seti') $uyari[] = "Set Çeşidi \"$setCesidi\" seçili; bu ürün Komple Söz Seti";
  }
  // Kisisellestirme
  $set = null; foreach ($setler as $s) if ($s['id'] === $t['secenek_set_id']) $set = $s;
  [$onId, $onAd] = ur_set_oneri($tur, $metin, $setler);
  if ($onAd && !$onId) $uyari[] = "\"$onAd\" kişiselleştirme seti ikas'ta bulunamadı (panel set oluşturmaz)";
  if ($tur === 'dortlu' && !$onId) $uyari[] = "4'lü set: kişiselleştirme şablonu otomatik bulunamadı (mevcut 4'lü ürünlerdeki set 2'li ile aynı); seti sen seç";
  // Renk: ana renk belli degilse Karisik; secilmemisse kullanici secer
  foreach ($tanim as $a) if (trim(ur_norm($a['ad'])) === 'renk' && empty(($ic['ozel_alanlar'] ?? [])[$a['id']]['o'])) $uyari[] = 'Renk seçilmedi: ürünün renklerini seç (ana renk belli değilse Karışık)';
  if ($onId && $t['secenek_set_id'] !== $onId) $uyari[] = 'kişiselleştirme: ' . (UR_TUR_AD[$tur] ?? $tur) . " için mevcut set \"$onAd\"" . ($set ? " (seçili: \"{$set['ad']}\")" : ' (seçili değil)');
  if (!$t['secenek_set_id'] && in_array($tur, ['ikili', 'uclu', 'dortlu', 'komple', 'buket', 'tepsi'], true)) $uyari[] = 'kişiselleştirme seti seçilmedi';
  if ($set) foreach (ur_set_denetim($set, $tur) as $n) $bilgi[] = $n;
  // SEO
  $mb = trim((string)($ic['meta_baslik'] ?? '')); $ma = trim((string)($ic['meta_aciklama'] ?? ''));
  if ($mb === '') $sorun[] = 'SEO başlığı boş (en fazla ' . UR_SEO_BASLIK . ' karakter)';
  elseif (mb_strlen($mb) > UR_SEO_BASLIK) $sorun[] = 'SEO başlığı ' . mb_strlen($mb) . ' karakter (en fazla ' . UR_SEO_BASLIK . ')';
  if ($ma === '') $sorun[] = 'SEO açıklaması boş (' . UR_SEO_ACIKLAMA[0] . '-' . UR_SEO_ACIKLAMA[1] . ' karakter)';
  elseif (mb_strlen($ma) < UR_SEO_ACIKLAMA[0] || mb_strlen($ma) > UR_SEO_ACIKLAMA[1]) $sorun[] = 'SEO açıklaması ' . mb_strlen($ma) . ' karakter (' . UR_SEO_ACIKLAMA[0] . '-' . UR_SEO_ACIKLAMA[1] . ' olmalı)';
  // Etiket
  foreach ((array)($ic['etiketler'] ?? []) as $e) {
    if (preg_match('/akrilik/iu', (string)$e)) $sorun[] = "etiket \"$e\": akrilik yerine pleksi";
    if (in_array(ikas_norm((string)$e), UR_YASAK_ETIKET, true)) $bilgi[] = "\"$e\" etiketi panelden gönderilmez";
  }
  return ['tur' => $tur, 'tur_ad' => $tur ? UR_TUR_AD[$tur] : null, 'rozet' => $rozet, 'cikolata_beklenen' => $bek, 'set_oneri' => $onId ? ['id' => $onId, 'ad' => $onAd] : null,
          'sunumluk' => ur_sunumluk_var($set) || $tur === 'dortlu', 'sorun' => array_values(array_unique($sorun)), 'uyari' => array_values(array_unique($uyari)), 'bilgi' => array_values(array_unique($bilgi))];
}

/** AI'ya verilen kurallar (ad, cikolata, kategori, SEO). */
function ur_ai_kurallari(): string {
  return "SİTE KURALLARI (kesin):\n"
    . "- Ürün adı en fazla 80 karakter; emoji, \"tören\" ve fiyat yok. Akrilik yazma, pleksi yaz. Marka KY Home (adda tekrar etme).\n"
    . "- Karttaki rozetler addan okunur. Çiçek adedi rakamla (2-3 hane) yazılır ve hemen ardından çiçek kelimesi gelir (buket, aranjman, çiçek, gül, şakayık, lilyum, lale, orkide, manolya, papatya); araya yalnızca renk girebilir. Örnek: \"41'li Beyaz Gül Buketi\".\n"
    . "- Çikolata toplamı tek sayı + \"çikolata\" kelimesi: \"80 Çikolatalı\". Madlen/dolgulu ayrımı (60 madlen + 20 dolgulu) adda yazılmaz, açıklamada yazılır.\n"
    . "- Çikolata adedi: her sunumluk ve cam kutu 80 (iki sunumluk 160), isteme tepsisi 36; anlatımdaki farklı adet önceliklidir. Adet bilinmiyorsa uydurma, 'uyarilar'a yaz.\n"
    . "- Doğru ad örneği: \"41'li Beyaz Gül Buketi ve 80 Çikolatalı Cam Kutu 2'li Set\". Çiçek + çikolata (tek sunum) + söz tepsisi Komple Söz Seti'dir; çiçek + sunumluk + isteme tepsisi (ya da ikinci sunumluk) + söz tepsi seti 4'lü settir.\n"
    . "- SEO başlığı (meta_baslik) en fazla 60 karakter; SEO açıklaması (meta_aciklama) 140-155 karakter, ürüne özgü ve doğal.\n";
}
