<?php
/**
 * Siparis kurallari: etkinlik tarihi ayristirma + tek siralama kurali.
 * Bagimlilik YOK (db/oturum yok); hem yeni arayuz (ana_veri.php, siparisler.php) hem eski API
 * (modules/atolye/api/siparisler.php) hem de bin/ betikleri ayni dosyayi kullanir.
 * Gercek teslim olcutu musterinin soz/etkinlik tarihidir: detaylar metninin sonundaki tarih
 * ("Emre & Havva 20.08.2026") -> siparisler.etkinlik_tarihi.
 */

/** "Emre & Havva 20.08.2026" -> ['cift' => 'Emre & Havva', 'tarih' => '2026-08-20'|null] */
function ky_detay_ayristir(string $det, string $yedekAd = ''): array {
  $det = trim(preg_replace('/\s+/u', ' ', $det));
  $tarih = null; $kalan = $det;
  $re = '/(\d{1,2})[.\-\/](\d{1,2})[.\-\/](\d{2,4})/';
  if (preg_match_all($re, $det, $hepsi, PREG_OFFSET_CAPTURE | PREG_SET_ORDER)) {
    $son = end($hepsi); // en sondaki tarih
    [$g, $a, $y] = [(int)$son[1][0], (int)$son[2][0], (int)$son[3][0]];
    if ($y < 100) $y += 2000;
    if (checkdate($a, $g, $y)) $tarih = sprintf('%04d-%02d-%02d', $y, $a, $g);
    $kalan = trim(substr($det, 0, $son[0][1]) . ' ' . substr($det, $son[0][1] + strlen($son[0][0])));
  }
  $cift = trim(preg_replace('/[,\-–\s]+$/u', '', $kalan));
  if ($cift === '' || !preg_match('/[&+]|\sve\s/iu', $cift)) {
    // detayda cift yoksa musteri adi (otomatik "KY-..." kodlari cift sayilmaz)
    if ($yedekAd !== '' && !preg_match('/^ky-\d/i', $yedekAd)) $cift = $cift !== '' ? $cift : $yedekAd;
  }
  $cift = preg_replace('/\s*[+]\s*/u', ' & ', $cift);
  return ['cift' => $cift, 'tarih' => $tarih];
}

/** Detay metninden etkinlik tarihi (YYYY-MM-DD) ya da null. Tek kaynak: eski API + ana sayfa + doldurma betigi. */
function ky_etkinlik_tarihi_detaydan(?string $detay): ?string {
  return ky_detay_ayristir((string)$detay)['tarih'];
}

/** Disaridan gelen tarihi dogrular: gecerli YYYY-MM-DD -> aynisi, bos/gecersiz -> null. */
function ky_tarih_gecerli($t): ?string {
  $t = trim((string)$t);
  if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $t, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return null;
  return $t;
}

/** Detay metnindeki sondaki tarihi yeni tarihle degistirir (yoksa sona ekler), metin ve sutun tutarli kalsin diye. */
function ky_detay_tarih_guncelle(string $detay, string $ymd): string {
  $yeni = date('d.m.Y', strtotime($ymd));
  $detay = trim($detay);
  if (preg_match_all('/\d{1,2}[.\-\/]\d{1,2}[.\-\/]\d{2,4}/', $detay, $h, PREG_OFFSET_CAPTURE) && ky_etkinlik_tarihi_detaydan($detay) !== null) {
    $son = end($h[0]);
    return trim(substr($detay, 0, $son[1]) . $yeni . substr($detay, $son[1] + strlen($son[0])));
  }
  return trim($detay . ' ' . $yeni);
}

const KY_ONCELIK_SIRA = ['cok_acil' => 0, 'acil' => 1, 'oncelikli' => 2, 'normal' => 3];
const KY_ONCELIK_AD = ['cok_acil' => 'Çok acil', 'acil' => 'Acil', 'oncelikli' => 'Öncelikli', 'normal' => 'Normal'];

/**
 * Aciliyet seviyesi: 0 kirmizi (gecmis/bugun/<=2 gun ya da cok_acil), 1 turuncu (<=7 gun ya da acil),
 * 2 normal, 3 tarihsiz ve normal. Hazir (uretimi bitmis) siparis tarih yuzunden kirmiziya dusmez.
 */
function ky_aciliyet(?int $fark, string $oncelik, bool $hazir = false): int {
  $t = $fark === null ? 3 : ($fark <= 2 ? 0 : ($fark <= 7 ? 1 : 2));
  if ($hazir) $t = max($t, 2);
  $o = ['cok_acil' => 0, 'acil' => 1][$oncelik] ?? 3;
  if ($hazir) $o = 3;
  return min($t, $o);
}

/**
 * TEK siralama kurali (her yerde bu cagrilir). Her oge: id, manuel_sira (?int), oncelik, fark (?int gun),
 * hazir (bool), bekle (bool), olusturma (string).
 *  (a) manuel_sira dolu olanlar en ustte, kendi sirasiyla;
 *  (b) sonra aciliyet seviyesi (oncelik + kalan gun birlikte), seviye icinde etkinlik tarihi artan
 *      (tarihsizler sonda), sonra oncelik, sonra olusturma;
 *  (c) tarihsiz-normal olanlar en sonda, olusturma tarihine gore.
 * @return array{aktif: array, beklemede: array} beklemede olanlar ayri grup (ayni kural kendi icinde).
 */
function ky_siparis_sirala(array $liste): array {
  $cmp = static function (array $a, array $b): int {
    $ma = $a['manuel_sira'] ?? null; $mb = $b['manuel_sira'] ?? null;
    if ($ma !== null || $mb !== null) {
      if ($ma === null) return 1;
      if ($mb === null) return -1;
      if ($ma !== $mb) return $ma <=> $mb;
      return $a['id'] <=> $b['id'];
    }
    $la = ky_aciliyet($a['fark'], (string)$a['oncelik'], !empty($a['hazir']));
    $lb = ky_aciliyet($b['fark'], (string)$b['oncelik'], !empty($b['hazir']));
    if ($la !== $lb) return $la <=> $lb;
    $fa = $a['fark']; $fb = $b['fark'];
    if (($fa === null) !== ($fb === null)) return $fa === null ? 1 : -1;
    if ($fa !== null && $fa !== $fb) return $fa <=> $fb;
    $oa = KY_ONCELIK_SIRA[$a['oncelik']] ?? 3; $ob = KY_ONCELIK_SIRA[$b['oncelik']] ?? 3;
    if ($oa !== $ob) return $oa <=> $ob;
    $c = strcmp((string)($a['olusturma'] ?? ''), (string)($b['olusturma'] ?? ''));
    return $c !== 0 ? $c : $a['id'] <=> $b['id'];
  };
  $aktif = []; $bekle = [];
  foreach ($liste as $o) { if (!empty($o['bekle'])) $bekle[] = $o; else $aktif[] = $o; }
  usort($aktif, $cmp); usort($bekle, $cmp);
  return ['aktif' => $aktif, 'beklemede' => $bekle];
}

/* === KY HOME: Sipariş isim standardı ===
   Sıralama değiştirilmez: ilk taraf kız ismi kabul edilir.
   Yazım standardı: Cansu & Ahmet Burak */
function ky_tr_lower($s) {
    $s = strtr((string)$s, ['İ'=>'i','I'=>'ı','Ğ'=>'ğ','Ü'=>'ü','Ş'=>'ş','Ö'=>'ö','Ç'=>'ç']);
    return mb_strtolower($s, 'UTF-8');
}
function ky_tr_upper_char($ch) {
    $map = ['i'=>'İ','ı'=>'I','ğ'=>'Ğ','ü'=>'Ü','ş'=>'Ş','ö'=>'Ö','ç'=>'Ç'];
    return $map[$ch] ?? mb_strtoupper($ch, 'UTF-8');
}
function ky_ad_title_case($ad) {
    $ad = trim(preg_replace('/\s+/u', ' ', str_replace('_', ' ', (string)$ad)));
    if ($ad === '') return '';
    $ad = ky_tr_lower($ad);
    return preg_replace_callback('/(^|[\s\-\x{2019}\'])([a-zğüşıöç])/u', function($m) {
        return $m[1] . ky_tr_upper_char($m[2]);
    }, $ad);
}
function ky_cift_isim_standardize($cift) {
    $cift = trim(preg_replace('/\s+/u', ' ', (string)$cift));
    if ($cift === '') return '';
    $cift = preg_replace('/\s*[+&|]\s*/u', ' & ', $cift);
    $cift = preg_replace('/\s+ve\s+/iu', ' & ', $cift);
    $parts = array_values(array_filter(array_map('trim', explode(' & ', $cift)), 'strlen'));
    if (count($parts) >= 2) {
        $sol = ky_ad_title_case(array_shift($parts));
        $sag = ky_ad_title_case(implode(' ', $parts));
        return trim($sol . ' & ' . $sag);
    }
    $words = preg_split('/\s+/u', $cift, -1, PREG_SPLIT_NO_EMPTY);
    $n = count($words);
    if ($n === 2) return ky_ad_title_case($words[0]) . ' & ' . ky_ad_title_case($words[1]);
    if ($n === 3) return ky_ad_title_case($words[0]) . ' & ' . ky_ad_title_case($words[1] . ' ' . $words[2]);
    if ($n >= 4) {
        $mid = (int)ceil($n / 2);
        return ky_ad_title_case(implode(' ', array_slice($words,0,$mid))) . ' & ' . ky_ad_title_case(implode(' ', array_slice($words,$mid)));
    }
    return ky_ad_title_case($cift);
}
function ky_detay_standardize($detay) {
    $detay = trim(preg_replace('/\s+/u', ' ', (string)$detay));
    if ($detay === '') return '';
    $tarih = '';
    $kalan = $detay;
    if (preg_match('/(\d{1,2}[.\-\/]\d{1,2}[.\-\/]\d{2,4})\s*$/u', $kalan, $m, PREG_OFFSET_CAPTURE)) {
        $tarih = str_replace(['/', '-'], '.', $m[1][0]);
        $kalan = trim(preg_replace('/[,\-–]+$/u', '', substr($kalan, 0, $m[1][1])));
    }
    $cift = ky_cift_isim_standardize($kalan);
    return trim($cift . ($tarih ? ' ' . $tarih : ''));
}

/**
 * "Parca eslenmemis" (SQL ifadesi, siparis tablosu takma adi s): ikas urunlu siparis (ikas'tan gelen ya da elle ikas urunu secilen)
 * uretim gerektiriyor ama hic parcasi yok. Eski (sablonlu / ikas oncesi) siparislere dokunmaz.
 */
const KY_PARCA_EKSIK_SQL = "((s.ikas_urun_id IS NOT NULL OR EXISTS(SELECT 1 FROM ikas_siparis_satir px WHERE px.siparis_id = s.id))
  AND (s.adimlar IS NULL OR TRIM(s.adimlar) IN ('', '{}', '[]', 'null'))
  AND NOT EXISTS(SELECT 1 FROM urun_sablonlari pus WHERE pus.urun_tipi = s.urun_tipi)
  AND NOT EXISTS(SELECT 1 FROM ikas_urun piu WHERE piu.id = s.ikas_urun_id AND piu.esleme_tarihi IS NOT NULL AND piu.uretim_gerekmez = 1))";

/** "Folyo eslenmemis" urun kosulu (SQL; $u = ikas_urun takma adi): uretim isteyen urunun aktif folyo eslemesi yok. */
function ky_folyo_eksik_urun_sql(string $u): string {
  return "(NOT ($u.esleme_tarihi IS NOT NULL AND $u.uretim_gerekmez = 1)
    AND NOT ($u.esleme_tarihi IS NOT NULL AND EXISTS(SELECT 1 FROM ikas_urun_folyo ff JOIN folyo_tur ft ON ft.id = ff.tur_id AND ft.aktif = 1 WHERE ff.urun_id = $u.id)))";
}
/**
 * "Folyo eslenmemis" siparis (SQL, takma ad s): siparisin ikas urunu (elle secilen ya da ikas satirindaki) var ve o urunun folyo eslemesi yok.
 * Eski (urunsuz) siparislerde cikmaz. Siparise elle folyo eklenmis olsa da gorunur: isaret urunun eslemesi icindir.
 */
define('KY_FOLYO_EKSIK_SQL', "EXISTS(SELECT 1 FROM ikas_urun fu WHERE fu.id = COALESCE(s.ikas_urun_id,
    (SELECT fx.urun_id FROM ikas_siparis_satir fx WHERE fx.siparis_id = s.id ORDER BY fx.id LIMIT 1)) AND " . ky_folyo_eksik_urun_sql('fu') . ")");
