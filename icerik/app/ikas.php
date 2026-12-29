<?php
/**
 * ikas -> siparis aktarimi (YALNIZ OKUMA; ikas'a hicbir sey yazilmaz).
 * Bagimlilik: db.php (+ siparis_kural.php). Oturum/HTML yok; bin/ikas-cek.php ve icerik/ikas.php kullanir.
 *
 * API (https://ikas.dev/docs, 03.12.2026 okundu):
 *  DOGRULANDI  token  POST https://{magaza}.myikas.com/api/admin/oauth/token  (form: grant_type=client_credentials,
 *              client_id, client_secret) -> {access_token, token_type:"Bearer", expires_in:14400}
 *  DOGRULANDI  GraphQL POST https://api.myikas.com/api/v1/admin/graphql, Authorization: Bearer <token>
 *              (v2 adresi de var: /api/v2/admin/graphql; v1 dokumanda kalir, ikas_graphql_url() ile degistirilebilir)
 *  DOGRULANDI  listOrder(orderedAt, updatedAt: DateFilterInput, status, orderNumber, search, sort, pagination: PaginationInput)
 *              -> OrderPaginationResponse { data [...] }; Order: id orderNumber note orderedAt cancelledAt cancelReason status
 *              customer{firstName lastName fullName phone} shippingAddress{firstName lastName addressLine1 addressLine2
 *              city{code id name} district phone ...} orderLineItems{id quantity status variant{id productId name sku}
 *              options{name productOptionId type values{name price value}}}
 *  DOGRULANDI  izin kapsami: read_orders (private app olusturulurken secilir)
 *  DOGRULANDI  (gercek ikas, ilk cekim 03.12.2026) updatedAt: {gte: <ms>} filtresi ve pagination {page, limit} sayfalama calisir.
 *              Satir alanlari: id, status, options, variant, quantity. Satir durumlari: UNFULFILLED, FULFILLED, DELIVERED,
 *              CANCELLED, REFUNDED; siparis durumlari: CREATED, CANCELLED, REFUNDED, PARTIALLY_REFUNDED.
 *  DOGRULANMADI  yanitta count/hasNext (yoksa sayfa doluluguna bakilir), district'in nesne mi metin mi oldugu (ikisi de
 *              karsilanir), hiz siniri. Filtre reddedilirse filtresiz cekilip istemcide suzulur.
 *
 * Uretim kurali: yalniz satir durumu UNFULFILLED olan (siparis iptal/iade degil) satirlardan siparis acilir. FULFILLED/DELIVERED
 * satirlar acmaz; daha once acilmis satir ikas'ta gonderilirse sistemdeki siparis Arsiv'e alinir. Ayar 'baslangic_tarihi'
 * (YYYY-MM-DD): bu tarihten once verilen (orderedAt) siparisler hic ice alinmaz.
 * Istege bagli config sabiti IKAS_CA_FILE: yalniz CURLOPT_CAINFO olarak kullanilir (SSL dogrulamasi asla kapatilmaz).
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/siparis_kural.php';
require_once __DIR__ . '/folyo.php';
require_once __DIR__ . '/kategori.php';

defined('IKAS_STORE') || define('IKAS_STORE', '');
defined('IKAS_CLIENT_ID') || define('IKAS_CLIENT_ID', '');
defined('IKAS_CLIENT_SECRET') || define('IKAS_CLIENT_SECRET', '');

const IKAS_SAYFA = 50;
const IKAS_MAX_SAYFA = 40;

class IkasHata extends RuntimeException {}

/** Cron/elle cekme ile ayni kilit (ikas_cek) altinda ikas_esitle; kilit alinamazsa (aktarim suruyor) null doner. */
function ikas_esitle_kilitli(PDO $pdo, array $siparisler): ?array {
  if (!(int)$pdo->query("SELECT GET_LOCK('ikas_cek', 0)")->fetchColumn()) return null;
  try { return ikas_esitle($pdo, $siparisler); }
  finally { $pdo->query("SELECT RELEASE_LOCK('ikas_cek')")->fetchColumn(); }
}
const IKAS_KILIT_MESAJ = 'Aktarım sürüyor, biraz sonra deneyin.';

function ikas_yapilandirildi(): bool {
  return preg_match('/^[a-z0-9-]{1,60}$/i', (string)IKAS_STORE) === 1 && IKAS_CLIENT_ID !== '' && IKAS_CLIENT_SECRET !== '';
}
function ikas_graphql_url(): string { return 'https://api.myikas.com/api/v1/admin/graphql'; }
function ikas_token_url(): string { return 'https://' . strtolower((string)IKAS_STORE) . '.myikas.com/api/admin/oauth/token'; }

/* ---------- Ayar (anahtar/deger) ---------- */
function ikas_ayar(string $k, ?string $varsayilan = null): ?string {
  $st = db()->prepare('SELECT deger FROM ikas_ayar WHERE anahtar = ?');
  $st->execute([$k]);
  $v = $st->fetchColumn();
  return $v === false ? $varsayilan : ($v === null ? $varsayilan : (string)$v);
}
function ikas_ayar_yaz(string $k, ?string $v): void {
  db()->prepare('INSERT INTO ikas_ayar (anahtar, deger) VALUES (?, ?) ON DUPLICATE KEY UPDATE deger = VALUES(deger)')->execute([$k, $v]);
}

/* ---------- HTTP ---------- */
/** @return array{0:int,1:string,2:string,3:array} durum kodu, govde, curl hatasi, yanit basliklari */
/** Gelistirme kopyasinda ikas kapali; yalniz config'te GELISTIRME_IKAS_OKU=true ise OKUMA acilir. Canlida etkisiz. */
function ikas_gelistirmede_kapali(): bool {
  return ky_gelistirme() && !(defined('GELISTIRME_IKAS_OKU') && GELISTIRME_IKAS_OKU === true);
}
function ikas_http(string $url, array $basliklar, string $govde, int $zamanAsimi = 30): array {
  // Gelistirme kopyasi (okuma acik degilse) ikas'a hic baglanmaz (cagiranlar bunu ag hatasi olarak gosterir).
  if (ikas_gelistirmede_kapali()) return [0, '', 'Gelistirme kopyasi: ikas baglantisi kapali.', []];
  $ch = curl_init($url);
  $yb = [];
  if (defined('IKAS_CA_FILE') && IKAS_CA_FILE !== '' && is_file((string)IKAS_CA_FILE)) curl_setopt($ch, CURLOPT_CAINFO, (string)IKAS_CA_FILE);
  curl_setopt_array($ch, [
    CURLOPT_POST => true, CURLOPT_POSTFIELDS => $govde, CURLOPT_HTTPHEADER => $basliklar,
    CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => $zamanAsimi,
    CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
    CURLOPT_HEADERFUNCTION => static function ($c, $h) use (&$yb) {
      $p = explode(':', $h, 2); if (count($p) === 2) $yb[strtolower(trim($p[0]))] = trim($p[1]); return strlen($h);
    },
  ]);
  $out = curl_exec($ch);
  $hata = $out === false ? curl_error($ch) : '';
  $kod = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
  curl_close($ch);
  return [$kod, $out === false ? '' : (string)$out, $hata, $yb];
}

/* ---------- Token (DB onbellegi) ---------- */
function ikas_token(bool $zorla = false): string {
  if (!ikas_yapilandirildi()) throw new IkasHata('IKAS_STORE / IKAS_CLIENT_ID / IKAS_CLIENT_SECRET tanimli degil (app/config.php).');
  if (!$zorla) {
    $t = ikas_ayar('access_token'); $b = (int)ikas_ayar('token_bitis', '0');
    if ($t && $b - 300 > time()) return $t;
  }
  $govde = http_build_query(['grant_type' => 'client_credentials', 'client_id' => IKAS_CLIENT_ID, 'client_secret' => IKAS_CLIENT_SECRET]);
  [$kod, $yanit, $hata] = ikas_http(ikas_token_url(), ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'], $govde, 20);
  if ($hata !== '') throw new IkasHata('Token alinamadi (ag): ' . $hata);
  $j = json_decode($yanit, true);
  if ($kod !== 200 || !is_array($j) || empty($j['access_token'])) throw new IkasHata('Token alinamadi (HTTP ' . $kod . '). Magaza adi/anahtarlari kontrol edin.');
  ikas_ayar_yaz('access_token', (string)$j['access_token']);
  ikas_ayar_yaz('token_bitis', (string)(time() + (int)($j['expires_in'] ?? 14400)));
  return (string)$j['access_token'];
}

/** GraphQL cagrisi: 401'de token yenile, 429/5xx/ag hatasinda ustel beklemeyle 3 deneme. @return array data */
function ikas_graphql(string $sorgu, array $degiskenler = []): array {
  $govde = json_encode(['query' => $sorgu, 'variables' => (object)$degiskenler], JSON_UNESCAPED_UNICODE);
  $son = ''; $tokenYenilendi = false;
  for ($d = 1; $d <= 3; $d++) {
    $tok = ikas_token();
    [$kod, $yanit, $hata, $yb] = ikas_http(ikas_graphql_url(), ['Content-Type: application/json', 'Accept: application/json', 'Authorization: Bearer ' . $tok], (string)$govde, 45);
    if ($kod === 401 && !$tokenYenilendi) { $tokenYenilendi = true; ikas_token(true); $d--; continue; }
    if ($hata !== '' || $kod === 429 || $kod >= 500) {
      $son = $hata !== '' ? 'ag: ' . $hata : 'HTTP ' . $kod;
      $bekle = $kod === 429 && isset($yb['retry-after']) ? min(30, max(1, (int)$yb['retry-after'])) : $d * $d * 2;
      if ($d < 3) sleep($bekle);
      continue;
    }
    $j = json_decode($yanit, true);
    if (!is_array($j)) throw new IkasHata('ikas yaniti okunamadi (HTTP ' . $kod . ').');
    if (!empty($j['errors'])) {
      $m = (string)($j['errors'][0]['message'] ?? 'bilinmeyen hata');
      throw new IkasHata('ikas GraphQL hatasi: ' . mb_substr($m, 0, 300));
    }
    if ($kod >= 400) throw new IkasHata('ikas HTTP ' . $kod);
    return (array)($j['data'] ?? []);
  }
  throw new IkasHata('ikas ulasilamadi (' . $son . ').');
}

const IKAS_ALANLAR = 'id orderNumber note orderedAt updatedAt cancelledAt cancelReason status
  customer { firstName lastName fullName phone }
  shippingAddress { firstName lastName addressLine1 addressLine2 city { name } district { name } postalCode phone }
  orderLineItems { id quantity status variant { id productId name sku mainImageId } options { name productOptionId type values { name value } } }';

/**
 * updatedAt >= $sonMs olan siparisleri sayfalayarak ceker. Filtre DOGRULANMADI: reddedilirse filtresiz cekip suzer.
 * @return array<int,array> ikas siparis dizileri
 */
function ikas_siparisleri_cek(int $sonMs): array {
  $topla = static function (?int $filtreMs): array {
    $liste = [];
    for ($sayfa = 1; $sayfa <= IKAS_MAX_SAYFA; $sayfa++) {
      $arg = 'pagination: { page: ' . $sayfa . ', limit: ' . IKAS_SAYFA . ' }' . ($filtreMs !== null ? ', updatedAt: { gte: ' . $filtreMs . ' }' : '');
      $d = ikas_graphql('query { listOrder(' . $arg . ') { data { ' . IKAS_ALANLAR . ' } count hasNext } }');
      $blok = $d['listOrder'] ?? [];
      $sat = (array)($blok['data'] ?? []);
      foreach ($sat as $o) $liste[] = $o;
      $devam = array_key_exists('hasNext', $blok) ? (bool)$blok['hasNext'] : count($sat) >= IKAS_SAYFA;
      if (!$sat || !$devam) break;
    }
    return $liste;
  };
  try {
    return $topla($sonMs);
  } catch (IkasHata $e) {
    if (stripos($e->getMessage(), 'GraphQL') === false) throw $e;
    $tum = $topla(null); // filtre / sayfalama / alan semasi reddedilmis olabilir
    return array_values(array_filter($tum, static fn($o) => ikas_zaman_ms($o['updatedAt'] ?? ($o['orderedAt'] ?? null)) >= $sonMs));
  }
}

/** Baglanti hatasi iletisine anlasilir Turkce ipucu (bos donerse ipucu yok). */
function ikas_hata_ipucu(string $mesaj): string {
  if (stripos($mesaj, 'local issuer certificate') !== false || stripos($mesaj, 'SSL certificate problem') !== false)
    return 'İpucu: bu bilgisayarda HTTPS sertifikası doğrulanamıyor (genellikle antivirüsün HTTPS taraması yüzünden). Sertifika paketini app/config.php içinde IKAS_CA_FILE ile gösterin (bkz. config.example.php). SSL doğrulaması kapatılmaz; canlı sunucuda bu ayar gerekmez.';
  return '';
}

/** Baslangic tarihi ayari (YYYY-MM-DD) -> ms (yerel gun basi) ya da null (sinir yok). */
function ikas_baslangic_ms(): ?int {
  $t = trim((string)ikas_ayar('baslangic_tarihi', ''));
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $t)) return null;
  $x = strtotime($t . ' 00:00:00');
  return $x ? $x * 1000 : null;
}
function ikas_sayac_bos(): array {
  return ['yeni' => 0, 'guncel' => 0, 'ayni' => 0, 'uretimsiz' => 0, 'eslesmedi' => 0, 'iptal' => 0, 'gonderilmis' => 0, 'arsive_gonderildi' => 0, 'tarih_oncesi' => 0, 'diger' => 0];
}
/** Satir ikas'ta gonderildi mi (FULFILLED/DELIVERED)? */
function ikas_gonderildi_mi(array $satir): bool { return in_array(strtoupper((string)($satir['status'] ?? '')), ['FULFILLED', 'DELIVERED'], true); }

/** ikas zaman damgasi (ms/sn/ISO) -> ms. */
function ikas_zaman_ms($v): int {
  if ($v === null || $v === '') return 0;
  if (is_numeric($v)) { $n = (float)$v; return (int)($n > 1e11 ? $n : $n * 1000); }
  $t = strtotime((string)$v);
  return $t ? $t * 1000 : 0;
}
function ikas_zaman_sql($v): ?string { $ms = ikas_zaman_ms($v); return $ms ? date('Y-m-d H:i:s', intdiv($ms, 1000)) : null; }

/* ---------- Eslemeler ---------- */
/** Turkce duyarsiz karsilastirma anahtari. */
function ikas_norm(string $s): string {
  $s = str_replace(["'", '’', '‘', '`', '´'], '', $s); // 101'li = 101’li = 101li
  $s = strtr($s, ['İ' => 'i', 'I' => 'ı']);
  $s = mb_strtolower($s, 'UTF-8');
  $s = strtr($s, ['ı' => 'i', 'ğ' => 'g', 'ü' => 'u', 'ş' => 's', 'ö' => 'o', 'ç' => 'c', 'â' => 'a', 'î' => 'i', 'û' => 'u']);
  return trim(preg_replace('/\s+/u', ' ', $s));
}

function ikas_alan_esleme_yukle(PDO $pdo): array {
  $m = [];
  // bos tablo (ornegin schema.sql ile kurulum): varsayilan secenek eslemelerini yaz
  if (!(int)$pdo->query('SELECT COUNT(*) FROM ikas_alan_esleme')->fetchColumn()) {
    $ins = $pdo->prepare('INSERT IGNORE INTO ikas_alan_esleme (secenek_adi, alan, etiket) VALUES (?,?,?)');
    foreach ([['Konsept Rengi', 'metal_renk', null], ['Konsept Regi', 'metal_renk', null], ['Gelin İsmi', 'gelin', null], ['Damat İsmi', 'damat', null], ['Tarih', 'tarih', null], ['Çikolata Etiketi Seç', 'etiket_var', null], ['Çikolata Etiketi', 'etiket_kodu', null], ['Çikolata Sunumluğu Seçimi', 'detay', 'Sunumluk'], ['Sunumluk Modeli', 'detay', 'Sunumluk modeli'], ['Ekstra Çikolata', 'cikolata_ekstra', 'Ekstra çikolata'], ['Sipariş Hakkında Detaylar', 'uyari', null]] as $r) $ins->execute($r);
  }
  foreach ($pdo->query('SELECT secenek_adi, alan, etiket FROM ikas_alan_esleme') as $r) $m[ikas_norm((string)$r['secenek_adi'])] = ['alan' => (string)$r['alan'], 'etiket' => (string)($r['etiket'] ?? ''), 'ad' => (string)$r['secenek_adi']];
  return $m;
}

/** @return array{0:?int,1:bool,2:bool} [urun_sablon_id, uretim_gerekir, eslesti] */
function ikas_urun_esle(PDO $pdo, string $urunId, string $sku, string $ad): array {
  foreach ($pdo->query('SELECT tip, desen, urun_sablon_id, uretim_gerekir FROM ikas_urun_esleme ORDER BY sira, id') as $r) {
    $d = (string)$r['desen']; $ok = false;
    if ($r['tip'] === 'urun_id') $ok = $urunId !== '' && $urunId === $d;
    elseif ($r['tip'] === 'sku') $ok = $sku !== '' && strcasecmp($sku, $d) === 0;
    else $ok = $d !== '' && str_contains(ikas_norm($ad), ikas_norm($d));
    if (!$ok) continue;
    if (!(int)$r['uretim_gerekir']) return [null, false, true];
    return $r['urun_sablon_id'] ? [(int)$r['urun_sablon_id'], true, true] : [null, true, false];
  }
  return [null, true, false];
}

function ikas_etiket_sablonlari(PDO $pdo): array {
  $m = [];
  foreach ($pdo->query('SELECT id, kod FROM etiket_sablonlari WHERE aktif = 1 ORDER BY id') as $r)
    if (preg_match('/(\d{1,3})\s*$/', (string)$r['kod'], $x) && !isset($m[(int)$x[1]])) $m[(int)$x[1]] = (int)$r['id'];
  return $m;
}

/** Ilk adimlar: sablondaki her asama = false. */
function ikas_adimlar_baslat(PDO $pdo, string $urunTipi): string {
  $st = $pdo->prepare('SELECT asamalar FROM urun_sablonlari WHERE urun_tipi = ?');
  $st->execute([$urunTipi]);
  $j = json_decode((string)$st->fetchColumn(), true);
  $a = [];
  if (is_array($j)) foreach ($j as $x) if (isset($x['id'])) $a[(string)$x['id']] = false;
  return json_encode((object)$a, JSON_UNESCAPED_UNICODE);
}

/* ---------- Urun adindan parca cikarma (kural motoru) ---------- */
/** @return array<int,array{id:int,anahtar:string,parcalar:string,sira:int}> */
function ikas_parca_kurallari(PDO $pdo): array {
  return $pdo->query('SELECT id, anahtar, parcalar, sira FROM ikas_parca_kural ORDER BY sira, id')->fetchAll();
}
/** "a, b ,c" -> ['a','b','c'] (bos/yinelenen atilir). */
function ikas_liste_ayir(string $s): array {
  $o = [];
  foreach (explode(',', $s) as $x) { $x = trim(preg_replace('/\s+/u', ' ', $x)); if ($x !== '' && !in_array($x, $o, true)) $o[] = $x; }
  return $o;
}
/**
 * Urun adindan parca listesi. Anahtar kelime, kelime BASINDA eslesir ("gul" -> "gulu"; "annegulu" icinde degil).
 * En uzun anahtar once tuketilir: "anne gulu" eslesince ayni yerde "gul" (Buket) tetiklenmez. Cikti sirasi kural satir sirasi,
 * ayni parca bir kez; sonda ayar 'parca_son' (varsayilan Ambalaj). Hic kural tutmazsa null.
 * @return ?array<int,string>
 */
function ikas_parca_cikar(PDO $pdo, string $ad): ?array {
  $kurallar = ikas_parca_kurallari($pdo);
  $anahtarlar = [];
  foreach ($kurallar as $i => $k) foreach (ikas_liste_ayir((string)$k['anahtar']) as $w) { $n = ikas_norm($w); if ($n !== '') $anahtarlar[] = [$n, $i]; }
  usort($anahtarlar, static fn($a, $b) => mb_strlen($b[0]) <=> mb_strlen($a[0]));
  $metin = ' ' . ikas_norm($ad) . ' ';
  $tutan = [];
  foreach ($anahtarlar as [$n, $i]) {
    $re = '/(?<![\p{L}\p{N}])' . preg_quote($n, '/') . '/u';
    if (preg_match($re, $metin)) { $tutan[$i] = true; $metin = preg_replace($re, ' ', $metin); }
  }
  if (!$tutan) return null;
  $p = [];
  foreach ($kurallar as $i => $k) if (isset($tutan[$i])) foreach (ikas_liste_ayir((string)$k['parcalar']) as $x) if (!in_array($x, $p, true)) $p[] = $x;
  $son = trim((string)ikas_ayar('parca_son', 'Ambalaj'));
  if ($son !== '' && !in_array($son, $p, true)) $p[] = $son;
  return $p ?: null;
}
/** Kisa urun adi: ilk 2 parca ("Buket + Cikolata"); sablonla ayni adli bir urun tipi varsa karismasin diye " (ikas)" eklenir. */
function ikas_parca_tipi(PDO $pdo, array $parcalar): string {
  $t = mb_substr(implode(' + ', array_slice($parcalar, 0, 2)), 0, 50);
  $st = $pdo->prepare('SELECT 1 FROM urun_sablonlari WHERE urun_tipi = ?');
  $st->execute([$t]);
  return $st->fetchColumn() ? mb_substr($t, 0, 43) . ' (ikas)' : $t;
}
/** Ilk adimlar: parca listesi verildiyse her parca = false (parca adi = anahtar; sablon gerekmez), yoksa sablon asamalari. */
function ikas_adimlar_hazirla(PDO $pdo, string $urunTipi, ?array $parcalar): string {
  if ($parcalar === null) return ikas_adimlar_baslat($pdo, $urunTipi);
  $a = []; foreach ($parcalar as $p) $a[(string)$p] = false;
  return json_encode((object)$a, JSON_UNESCAPED_UNICODE);
}
/** Parca ilerlemesi var mi: tamamlanmis parca ya da ustlenilmis parca. */
function ikas_parca_ilerleme_var(PDO $pdo, int $sid, $adimlarJson): bool {
  $adm = json_decode((string)$adimlarJson, true);
  if (is_array($adm) && array_filter($adm, static fn($x) => $x === true || $x === 1 || $x === '1')) return true;
  $st = $pdo->prepare('SELECT 1 FROM siparis_parca WHERE siparis_id = ? LIMIT 1');
  $st->execute([$sid]);
  return (bool)$st->fetchColumn();
}

/* ---------- Urun katalogu (ikas_urun) ---------- */
/** CDN adresi (DOGRULANDI 03.12.2026, 200 image/webp): https://cdn.myikas.com/images/{merchantId}/{imageId}/image_{360|540|...}.webp. Dokumanda yazmaz; merchantId getMerchant{id}. */
function ikas_gorsel_url(string $merchantId, ?string $imageId, int $boyut = 360): ?string {
  if ($merchantId === '' || $imageId === null || $imageId === '' || !preg_match('/^[0-9a-f-]{36}$/i', $merchantId) || !preg_match('/^[0-9a-f-]{36}$/i', $imageId)) return null;
  return 'https://cdn.myikas.com/images/' . strtolower($merchantId) . '/' . strtolower($imageId) . '/image_' . $boyut . '.webp';
}
function ikas_merchant_id(bool $api = false): string {
  $m = (string)ikas_ayar('merchant_id', '');
  if ($m === '' && $api) {
    $d = ikas_graphql('query { getMerchant { id } }');
    $m = (string)($d['getMerchant']['id'] ?? '');
    if ($m !== '') ikas_ayar_yaz('merchant_id', $m);
  }
  return $m;
}
function ikas_urun_kaydet(PDO $pdo, string $id, string $ad, ?string $sku, ?string $gorsel, string $kaynak, bool $aktif = true, ?array $kategoriler = null): void {
  $pdo->prepare('INSERT INTO ikas_urun (id, ad, sku, gorsel_url, aktif, kaynak, kategori_idleri) VALUES (?,?,?,?,?,?,?)
    ON DUPLICATE KEY UPDATE ad = VALUES(ad), sku = COALESCE(NULLIF(VALUES(sku), ""), sku), gorsel_url = COALESCE(VALUES(gorsel_url), gorsel_url),
      aktif = VALUES(aktif), son_cekim = NOW(), kaynak = IF(VALUES(kaynak) = "api", "api", kaynak), kategori_idleri = COALESCE(VALUES(kategori_idleri), kategori_idleri)')
      ->execute([mb_substr($id, 0, 64), mb_substr($ad !== '' ? $ad : 'ikas ürünü', 0, 255), $sku !== null ? mb_substr($sku, 0, 80) : null, $gorsel, $aktif ? 1 : 0, $kaynak, $kategoriler === null ? null : json_encode(array_values($kategoriler))]);
}
/** Siparis satirindan urun satirini bulur/acar (ad+gorsel guncellenir). @return ?array ikas_urun satiri */
function ikas_urun_gor(PDO $pdo, string $id, string $ad, string $sku, string $imageId): ?array {
  try {
    ikas_urun_kaydet($pdo, $id, $ad, $sku, ikas_gorsel_url(ikas_merchant_id(), $imageId), 'siparis');
    $st = $pdo->prepare('SELECT * FROM ikas_urun WHERE id = ?'); $st->execute([$id]);
    return $st->fetch() ?: null;
  } catch (Throwable $e) { error_log('ikas_urun_gor: ' . $e->getMessage()); return null; }
}
function ikas_folyo_uygula(PDO $pdo, int $sid, string $urunId, string $oid, string $lid): void {
  $st = $pdo->prepare('SELECT id FROM ikas_siparis_satir WHERE ikas_order_id = ? AND ikas_line_id = ?'); $st->execute([$oid, $lid]);
  $kid = (int)$st->fetchColumn();
  try { ky_kisisel_esitle($pdo, $sid, ky_ham_satir($pdo, $oid, $lid)); } catch (Throwable $e) { error_log('ky_kisisel_esitle: ' . $e->getMessage()); } // orijinal; duzeltme ezilmez
  if ($kid > 0 && $urunId !== '') folyo_urun_uygula($pdo, $sid, $urunId, $kid);
}

/**
 * Urunleri ceker (YALNIZ OKUMA). 1) listProduct (izin read_products gerekir). 2) izin yoksa: son 90 gunun siparislerindeki urunler
 * (variant.mainImageId ile gorsel). @return array{ok:bool,mesaj:string,adet:int,kaynak:string}
 */
function ikas_urunleri_cek(): array {
  $pdo = db();
  if (!(int)$pdo->query("SELECT GET_LOCK('ikas_urun_cek', 0)")->fetchColumn()) return ['ok' => false, 'mesaj' => 'Başka bir ürün çekme çalışıyor.', 'adet' => 0, 'kaynak' => ''];
  try {
    $mid = ikas_merchant_id(true);
    $adet = 0; $kaynak = 'api'; $uyari = '';
    try {
      for ($sayfa = 1; $sayfa <= IKAS_MAX_SAYFA; $sayfa++) {
        $d = ikas_graphql('query { listProduct(pagination: { page: ' . $sayfa . ', limit: ' . IKAS_SAYFA . ' }) { data { id name categoryIds variants { sku isActive images { imageId isMain order isVideo } } } count hasNext } }');
        $blok = (array)($d['listProduct'] ?? []); $sat = (array)($blok['data'] ?? []);
        foreach ($sat as $p) {
          $pid = (string)($p['id'] ?? ''); if ($pid === '') continue;
          $sku = ''; $img = null; $aktif = false; $en = PHP_INT_MAX;
          foreach ((array)($p['variants'] ?? []) as $v) {
            if ($sku === '' && trim((string)($v['sku'] ?? '')) !== '') $sku = trim((string)$v['sku']);
            if (!empty($v['isActive'])) $aktif = true;
            foreach ((array)($v['images'] ?? []) as $im) {
              if (!empty($im['isVideo']) || empty($im['imageId'])) continue;
              $sira = !empty($im['isMain']) ? -1 : (float)($im['order'] ?? 999);
              if ($sira < $en) { $en = $sira; $img = (string)$im['imageId']; }
            }
          }
          ikas_urun_kaydet($pdo, $pid, (string)($p['name'] ?? ''), $sku, ikas_gorsel_url($mid, $img), 'api', $aktif || empty($p['variants']), isset($p['categoryIds']) ? array_map('strval', (array)$p['categoryIds']) : null);
          $adet++;
        }
        $devam = array_key_exists('hasNext', $blok) ? (bool)$blok['hasNext'] : count($sat) >= IKAS_SAYFA;
        if (!$sat || !$devam) break;
      }
    } catch (IkasHata $e) {
      if (stripos($e->getMessage(), 'UNAUTHORIZED') === false || $adet > 0) throw $e;
      $kaynak = 'siparis'; // read_products izni yok
      $uyari = ' ikas anahtarında "ürünleri oku" (read_products) izni yok: yalnız son 90 günün siparişlerinde geçen ürünler eklendi. Tüm katalog için ikas → Uygulamalar → özel uygulamaya read_products izni verin.';
      $gorulen = [];
      foreach (ikas_siparisleri_cek((time() - 90 * 86400) * 1000) as $o) foreach ((array)($o['orderLineItems'] ?? []) as $l) {
        $v = (array)($l['variant'] ?? []); $pid = (string)($v['productId'] ?? ''); if ($pid === '') continue;
        $gorulen[$pid] = [(string)($v['name'] ?? ''), (string)($v['sku'] ?? ''), (string)($v['mainImageId'] ?? '')];
      }
      foreach ($gorulen as $pid => [$ad, $sku, $im]) { ikas_urun_kaydet($pdo, (string)$pid, $ad, $sku, ikas_gorsel_url($mid, $im), 'siparis'); $adet++; }
    }
    if ($kaynak === 'api') { // kategori adlari (read_categories izni yoksa sessizce atlanir)
      try {
        $d = ikas_graphql('query { listCategory { id name } }');
        foreach ((array)($d['listCategory'] ?? []) as $k) { if (!empty($k['id'])) $pdo->prepare('INSERT INTO ikas_kategori (id, ad) VALUES (?,?) ON DUPLICATE KEY UPDATE ad = VALUES(ad)')->execute([mb_substr((string)$k['id'], 0, 64), mb_substr((string)($k['name'] ?? ''), 0, 160)]); }
      } catch (Throwable $e) { error_log('ikas kategori: ' . $e->getMessage()); }
    }
    ikas_ayar_yaz('urun_son_cekim', date('Y-m-d H:i:s') . '|' . $adet . '|' . $kaynak);
    return ['ok' => true, 'mesaj' => $adet . ' ürün çekildi.' . $uyari, 'adet' => $adet, 'kaynak' => $kaynak];
  } catch (Throwable $e) {
    return ['ok' => false, 'mesaj' => ($e instanceof IkasHata ? $e->getMessage() : 'Beklenmeyen hata: ' . $e->getMessage()) . ' ' . ikas_hata_ipucu($e->getMessage()), 'adet' => 0, 'kaynak' => ''];
  } finally { $pdo->query("SELECT RELEASE_LOCK('ikas_urun_cek')")->fetchColumn(); }
}

/* ---------- Urun adindan suzgec gruplari (ikas_urun_grup_kural) ---------- */
/** @return array<int,array{id:int,grup:string,tur:string,anahtar:string,sira:int}> */
function ikas_grup_kurallari(PDO $pdo): array {
  return $pdo->query('SELECT id, grup, tur, anahtar, sira FROM ikas_urun_grup_kural ORDER BY sira, id')->fetchAll();
}
/** Kurallari bir kez derler: [[id, [regex...]]]. */
function ikas_grup_derle(array $kurallar): array {
  $o = [];
  foreach ($kurallar as $k) {
    $re = [];
    foreach (ikas_liste_ayir((string)$k['anahtar']) as $w) { $n = ikas_norm($w); if ($n !== '') $re[] = '/(?<![\p{L}\p{N}])' . preg_quote($n, '/') . (preg_match('/\d$/', $n) ? '(?!\p{N})' : '') . '/u'; }
    $o[(int)$k['id']] = $re;
  }
  return $o;
}
/** Urun adinin girdigi grup kural kimlikleri (birden fazla olabilir). @return int[] */
function ikas_urun_gruplari(array $derli, string $ad): array {
  $m = ' ' . ikas_norm($ad) . ' '; $r = [];
  foreach ($derli as $id => $res) foreach ($res as $re) if (preg_match($re, $m)) { $r[] = $id; break; }
  return $r;
}

/* ---------- Cikolata etiketi sayfasi ---------- */
function ikas_etiket_kapasite(): int { return max(1, min(500, (int)ikas_ayar('etiket_sayfa_kapasite', '80'))); }
/** Urun adindan cikolata adedi ONERISI ("80 Çikolata", "70 Çikolatalı", "Sunumluk 80", "2'li sunumluk" = 2 x kapasite). Emin degilse null; Ahmet elle duzeltir. */
function ikas_cikolata_oneri(string $ad): ?int {
  $n = ikas_norm($ad);
  if (preg_match('/(?<!\d)(\d{1,3})\s*(?:li\s*)?(?:(?:cam kutu|sunumluk|ayakli sunumluk)\s*)?cikolata/', $n, $m) && (int)$m[1] >= 2) return (int)$m[1];
  if (preg_match('/sunumluk\s*(\d{2,3})(?!\d)/', $n, $m)) return (int)$m[1];
  if (preg_match('/(?<!\d)([2-9])\s*li\s*sunumluk/', $n, $m)) return (int)$m[1] * ikas_etiket_kapasite();
  return null;
}
/** @return array{0:?int,1:?int} [toplam cikolata, etiket sayfasi]. Etiket istenmiyorsa (Hayir) sayfa yok. */
function ikas_etiket_hesapla(?int $urunAdedi, int $satirAdet, int $ekstra, ?bool $etiketVar): array {
  $toplam = (int)$urunAdedi * max(1, $satirAdet) + max(0, $ekstra);
  if ($toplam <= 0) return [null, null];
  if ($etiketVar === false) return [$toplam, null];
  return [$toplam, (int)ceil($toplam / ikas_etiket_kapasite())];
}

/* ---------- Siparis satirini alanlara cevirme (saf; veritabani yok) ---------- */
function ikas_metal_renk(string $v): ?string {
  $n = ikas_norm($v);
  if (str_contains($n, 'rose')) return 'rose';
  if (str_contains($n, 'gold') || str_contains($n, 'altin')) return 'gold';
  if (str_contains($n, 'gumus') || str_contains($n, 'silver')) return 'gumus';
  return null;
}

function ikas_adres_metni(array $a): string {
  $il = is_array($a['city'] ?? null) ? ($a['city']['name'] ?? '') : ($a['city'] ?? '');
  $ilce = is_array($a['district'] ?? null) ? ($a['district']['name'] ?? '') : ($a['district'] ?? '');
  $p = array_filter([trim((string)($a['addressLine1'] ?? '')), trim((string)($a['addressLine2'] ?? '')), trim((string)$ilce), trim((string)$il), trim((string)($a['postalCode'] ?? ''))], 'strlen');
  return implode(', ', $p);
}

/**
 * @param array $esleme ikas_alan_esleme_yukle()
 * @return array alanlar: musteri_adi, detaylar, notlar, uyari_notu, metal_renk, etiket_kodu, etkinlik_tarihi, alici_*, web_siparis_no, etiket_no(?int), bilinmeyen(secenek adlari)
 */
function ikas_satir_alanlari(array $siparis, array $satir, array $esleme): array {
  $gelin = $damat = $tarih = $renk = $uyari = ''; $etiketVar = null; $etiketNo = null; $detay = []; $ekstraCik = 0;
  foreach ((array)($satir['options'] ?? []) as $o) {
    $ad = trim((string)($o['name'] ?? ''));
    $degerler = [];
    foreach ((array)($o['values'] ?? []) as $v) {
      $s = trim((string)($v['value'] ?? ($v['name'] ?? '')));
      $nm = trim((string)($v['name'] ?? ''));
      if ($nm !== '' && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $s)) $s = $nm; // CHOICE: value ikas kimligi, okunur olan name
      if ($s !== '') $degerler[] = $s;
    }
    $deger = implode(', ', $degerler);
    if ($ad === '' || $deger === '') continue;
    $e = $esleme[ikas_norm($ad)] ?? null;
    $alan = $e['alan'] ?? 'detay';
    switch ($alan) {
      case 'metal_renk': $renk = $deger; break;
      case 'gelin': $gelin = $deger; break;
      case 'damat': $damat = $deger; break;
      case 'tarih': $tarih = $deger; break;
      case 'etiket_var': $etiketVar = in_array(ikas_norm($deger), ['evet', 'var', 'yes', 'true'], true); break;
      case 'etiket_kodu': if (preg_match('/(\d{1,3})\s*$/', $deger, $m)) $etiketNo = (int)$m[1]; break;
      case 'uyari': $uyari = $deger; break;
      case 'yok': break;
      case 'cikolata_ekstra': // "+80 Çikolata", "+100 Çikolata": ilk sayi etiket sayfasina eklenir; satir yine notlarda gorunur
        if (preg_match('/(\d{1,4})/', $deger, $cm)) $ekstraCik += (int)$cm[1];
        $etkc = ($e['etiket'] ?? '') !== '' ? $e['etiket'] : $ad;
        if (ikas_norm($deger) !== 'false') $detay[] = $etkc . ': ' . $deger;
        break;
      default:
        $etk = ($e['etiket'] ?? '') !== '' ? $e['etiket'] : $ad;
        $dn = ikas_norm($deger);
        if ($dn === 'false') break; // isaretsiz kutu
        $detay[] = $dn === 'true' ? $etk : $etk . ': ' . $deger; // isaretli kutu: yalniz etiket
    }
  }
  if ($etiketVar === false) $etiketNo = null;

  $cift = ky_cift_isim_standardize(trim($gelin . ' & ' . $damat, ' &'));
  $alici = (array)($siparis['shippingAddress'] ?? []);
  $musteri = (array)($siparis['customer'] ?? []);
  $aliciAd = trim(trim((string)($alici['firstName'] ?? '')) . ' ' . trim((string)($alici['lastName'] ?? '')));
  $musteriAd = trim((string)($musteri['fullName'] ?? '')) ?: trim(trim((string)($musteri['firstName'] ?? '')) . ' ' . trim((string)($musteri['lastName'] ?? '')));
  $ad = $cift !== '' ? $cift : ky_ad_title_case($aliciAd !== '' ? $aliciAd : $musteriAd);
  if ($ad === '') $ad = 'ikas ' . (string)($siparis['orderNumber'] ?? '');

  $ymd = null;
  if ($tarih !== '') $ymd = ky_detay_ayristir('x ' . $tarih)['tarih'];
  $detaylar = ky_detay_standardize($cift !== '' ? $cift . ($ymd ? ' ' . date('d.m.Y', strtotime($ymd)) : '') : '');

  $notlar = $detay;
  $adet = (int)($satir['quantity'] ?? 1);
  if ($adet > 1) array_unshift($notlar, 'Adet: ' . $adet);
  if (trim((string)($siparis['note'] ?? '')) !== '') $notlar[] = 'Müşteri notu: ' . trim(preg_replace('/\s*[\r\n]+\s*/u', ' ', (string)$siparis['note']));

  return [
    'musteri_adi' => mb_substr($ad, 0, 100), 'detaylar' => $detaylar, 'notlar' => implode("\n", $notlar), 'uyari_notu' => $uyari,
    'metal_renk' => $renk !== '' ? ikas_metal_renk($renk) : null,
    'etiket_kodu' => $etiketNo !== null ? sprintf('ET-%02d', $etiketNo) : null, 'etiket_no' => $etiketNo,
    'etiket_var' => $etiketVar, 'cikolata_ekstra' => $ekstraCik,
    'etkinlik_tarihi' => $ymd,
    'alici_adi' => $aliciAd !== '' ? ky_ad_title_case($aliciAd) : null,
    'alici_telefon' => trim((string)($alici['phone'] ?? '')) ?: (trim((string)($musteri['phone'] ?? '')) ?: null),
    'alici_adres' => ikas_adres_metni($alici) ?: null,
    'web_siparis_no' => (string)($siparis['orderNumber'] ?? ''),
  ];
}

function ikas_iptal_mi(array $siparis, array $satir): bool {
  if (!empty($siparis['cancelledAt'])) return true;
  foreach ([(string)($siparis['status'] ?? ''), (string)($satir['status'] ?? '')] as $s)
    if ($s !== '' && preg_match('/CANCEL|REFUND/i', $s)) return true;
  return false;
}

/* ---------- Eslestirme + yazma ---------- */
const IKAS_ALAN_LISTESI = ['musteri_adi', 'urun_tipi', 'detaylar', 'notlar', 'uyari_notu', 'metal_renk', 'etiket_sablon_id', 'etiket_kodu', 'etkinlik_tarihi', 'alici_adi', 'alici_telefon', 'alici_adres', 'web_siparis_no', 'cikolata_adedi', 'etiket_sayfa'];

function ikas_durum_id(PDO $pdo, string $tur): int {
  $st = $tur === 'arsiv'
    ? $pdo->query("SELECT id FROM durumlar WHERE listeden_dus = 1 ORDER BY (ad LIKE 'Ar%') DESC, id LIMIT 1")
    : $pdo->query("SELECT id FROM durumlar WHERE ad LIKE 'Haz%rlan%yor' ORDER BY id LIMIT 1");
  return (int)$st->fetchColumn();
}

function ikas_bildir(PDO $pdo, string $mesaj, ?int $sipId = null, string $sipNo = ''): void {
  try { $pdo->prepare('INSERT INTO bildirimler (tip, mesaj, siparis_id, siparis_no, olusturan) VALUES (?,?,?,?,?)')->execute(['uyari', $mesaj, $sipId, mb_substr($sipNo, 0, 30), 'ikas']); } catch (Throwable $e) {}
}
function ikas_gecmis(PDO $pdo, int $sid, string $metin): void {
  try { $pdo->prepare('INSERT INTO siparis_gecmis (siparis_id, kullanici_id, kullanici_adi, degisen_alan, eski_deger, yeni_deger) VALUES (?,0,?,?,?,?)')->execute([$sid, 'ikas', 'ikas', '', mb_substr($metin, 0, 250)]); } catch (Throwable $e) {}
}

/** Benzersiz siparis_no: ikas no (+ satir eki); baska kayitla cakisirsa "-K" eki. */
function ikas_siparis_no(PDO $pdo, string $no, int $satirSira, int $satirSayisi): string {
  $aday = mb_substr($satirSayisi > 1 ? $no . '-' . ($satirSira + 1) : $no, 0, 26);
  $st = $pdo->prepare('SELECT 1 FROM siparisler WHERE siparis_no = ?');
  for ($i = 0; $i < 5; $i++) {
    $dene = $i === 0 ? $aday : $aday . '-K' . ($i > 1 ? $i : '');
    $st->execute([$dene]);
    if (!$st->fetchColumn()) return $dene;
  }
  return $aday . '-' . bin2hex(random_bytes(2));
}

/**
 * Tek ikas siparisini isler. @return array sayac degisimleri ['yeni'=>n,'guncel'=>n,'ayni'=>n,'uretimsiz'=>n,'eslesmedi'=>n,'iptal'=>n]
 */
function ikas_siparis_isle(PDO $pdo, array $o, array $esleme, array $etiketSablon, array $durum, ?int $baslangicMs = null): array {
  $say = ikas_sayac_bos();
  $oid = (string)($o['id'] ?? '');
  if ($oid === '') return $say;
  if ($baslangicMs !== null) { $ob = ikas_zaman_ms($o['orderedAt'] ?? null); if ($ob > 0 && $ob < $baslangicMs) { $say['tarih_oncesi'] += count((array)($o['orderLineItems'] ?? [])); return $say; } }
  $pdo->prepare('REPLACE INTO ikas_siparis_ham (ikas_order_id, json, cekildi) VALUES (?,?,NOW())')->execute([$oid, json_encode($o, JSON_UNESCAPED_UNICODE)]);
  $satirlar = array_values((array)($o['orderLineItems'] ?? []));
  $no = (string)($o['orderNumber'] ?? $oid);
  $bul = $pdo->prepare('SELECT * FROM ikas_siparis_satir WHERE ikas_order_id = ? AND ikas_line_id = ?');

  foreach ($satirlar as $sira => $l) {
    $lid = (string)($l['id'] ?? ('s' . $sira));
    $v = (array)($l['variant'] ?? []);
    $urunId = (string)($v['productId'] ?? ''); $sku = (string)($v['sku'] ?? ''); $urunAd = (string)($v['name'] ?? '');
    $ur = $urunId !== '' ? ikas_urun_gor($pdo, $urunId, $urunAd, $sku, (string)($v['mainImageId'] ?? '')) : null; // katalog satiri (yoksa acilir)
    $urunAcik = $ur && $ur['esleme_tarihi'] !== null; // Ahmet bu urunu "Urun esleme" ekraninda eslemis
    $parcalar = null;
    if ($urunAcik && (int)$ur['uretim_gerekmez']) { $sablonId = null; $uretim = false; $eslesti = true; }
    else {
      [$sablonId, $uretim, $eslesti] = ikas_urun_esle($pdo, $urunId, $sku, $urunAd);
      $acikParca = $urunAcik ? json_decode((string)$ur['parcalar'], true) : null;
      if ($urunAcik && is_array($acikParca) && $acikParca) { $parcalar = array_values(array_map('strval', $acikParca)); $sablonId = null; $uretim = true; $eslesti = true; } // ekrandaki acik eslemenin onceligi var
      elseif ($uretim && !$eslesti && ($parcalar = ikas_parca_cikar($pdo, $urunAd)) !== null) { // acik esleme yoksa urun adindan kural
        $eslesti = true;
        $parcalar = ky_parca_tur_suz($parcalar, ky_satir_urun_turu($pdo, $urunId, $urunAd, $l)); // tepsiye cicek-cikolata parcasi eklenmez
      }
    }
    $iptal = ikas_iptal_mi($o, $l);
    $bul->execute([$oid, $lid]);
    $kayit = $bul->fetch();
    $ikasGunc = ikas_zaman_sql($o['updatedAt'] ?? null);

    if (!$uretim) {
      if (!$kayit) { $pdo->prepare('INSERT INTO ikas_siparis_satir (ikas_order_id, ikas_line_id, siparis_no_ikas, urun_id, urun_sku, urun_ad, eslesti, uretim_gerekir, iptal, ikas_guncelleme) VALUES (?,?,?,?,?,?,1,0,?,?)')->execute([$oid, $lid, $no, $urunId, $sku, mb_substr($urunAd, 0, 255), $iptal ? 1 : 0, $ikasGunc]); }
      else { $pdo->prepare('UPDATE ikas_siparis_satir SET eslesti=1, uretim_gerekir=0, iptal=?, son_cekim=NOW(), ikas_guncelleme=? WHERE id=?')->execute([$iptal ? 1 : 0, $ikasGunc, $kayit['id']]); }
      $say['uretimsiz']++;
      continue;
    }

    // --- uretim gerektiren satir ---
    $a = ikas_satir_alanlari($o, $l, $esleme);
    $a['urun_tipi'] = $parcalar !== null ? ikas_parca_tipi($pdo, $parcalar) : ($eslesti ? (string)$pdo->query('SELECT urun_tipi FROM urun_sablonlari WHERE id = ' . (int)$sablonId)->fetchColumn() : mb_substr($urunAd !== '' ? $urunAd : 'ikas ürünü', 0, 50));
    if ($eslesti && $a['urun_tipi'] === '') { $eslesti = false; $a['urun_tipi'] = mb_substr($urunAd !== '' ? $urunAd : 'ikas ürünü', 0, 50); }
    [$a['cikolata_adedi'], $a['etiket_sayfa']] = ikas_etiket_hesapla($urunAcik && $ur['cikolata_adedi'] !== null ? (int)$ur['cikolata_adedi'] : null, (int)($l['quantity'] ?? 1), (int)$a['cikolata_ekstra'], $a['etiket_var']);
    $a['etiket_sablon_id'] = $a['etiket_no'] !== null ? ($etiketSablon[$a['etiket_no']] ?? null) : null;
    $yeni = []; foreach (IKAS_ALAN_LISTESI as $f) $yeni[$f] = $a[$f] ?? null;
    if (!$eslesti) $yeni['uyari_notu'] = trim('ikas ürünü eşleşmedi: ' . $urunAd . ($yeni['uyari_notu'] ? "\n" . $yeni['uyari_notu'] : ''));

    if (!$kayit) {
      if ($iptal) { // hic uretilmemis iptal siparis: kayit ac, siparis acma
        $pdo->prepare('INSERT INTO ikas_siparis_satir (ikas_order_id, ikas_line_id, siparis_no_ikas, urun_id, urun_sku, urun_ad, eslesti, uretim_gerekir, iptal, ikas_guncelleme) VALUES (?,?,?,?,?,?,?,1,1,?)')->execute([$oid, $lid, $no, $urunId, $sku, mb_substr($urunAd, 0, 255), $eslesti ? 1 : 0, $ikasGunc]);
        $say['iptal']++; continue;
      }
      if (ikas_gonderildi_mi($l)) { $say['gonderilmis']++; continue; } // zaten gonderilmis: uretime dusmez
      if (strtoupper((string)($l['status'] ?? '')) !== 'UNFULFILLED') { $say['diger']++; continue; }
      $sn = ikas_siparis_no($pdo, $no, $sira, count($satirlar));
      $cols = array_merge(['siparis_no'], IKAS_ALAN_LISTESI, ['oncelik', 'durum_id', 'adimlar', 'adim_kullanici', 'adim_tarih']);
      $vals = array_merge([$sn], array_values($yeni), ['normal', $durum['hazirlaniyor'], $eslesti ? ikas_adimlar_hazirla($pdo, $yeni['urun_tipi'], $parcalar) : '{}', '{}', '{}']);
      $pdo->prepare('INSERT INTO siparisler (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')')->execute($vals);
      $sid = (int)$pdo->lastInsertId();
      if ($eslesti && $parcalar !== null) $pdo->prepare('UPDATE siparisler SET parca_sirasi = ? WHERE id = ?')->execute([json_encode($parcalar, JSON_UNESCAPED_UNICODE), $sid]);
      $pdo->prepare('INSERT INTO ikas_siparis_satir (ikas_order_id, ikas_line_id, siparis_id, siparis_no_ikas, urun_id, urun_sku, urun_ad, eslesti, uretim_gerekir, iptal, son_degerler, ikas_guncelleme) VALUES (?,?,?,?,?,?,?,?,1,0,?,?)')
          ->execute([$oid, $lid, $sid, $no, $urunId, $sku, mb_substr($urunAd, 0, 255), $eslesti ? 1 : 0, json_encode($yeni, JSON_UNESCAPED_UNICODE), $ikasGunc]);
      ikas_gecmis($pdo, $sid, 'ikas siparişinden oluşturuldu (' . $no . ')');
      ikas_folyo_uygula($pdo, $sid, $urunId, $oid, $lid);
      if (!$eslesti) { $say['eslesmedi']++; ikas_bildir($pdo, 'ikas siparişi ' . $no . ': ürün eşleşmedi (' . $urunAd . '). Admin → ikas siparişleri', $sid, $sn); }
      $say['yeni']++;
      continue;
    }

    // --- var olan kayit ---
    $sid = (int)$kayit['siparis_id'];
    if ($sid <= 0) {
      if ((int)$kayit['uretim_gerekir'] === 1) { continue; } // siparis sonradan silinmis: yeniden acma
      if ($iptal) { $pdo->prepare('UPDATE ikas_siparis_satir SET iptal=1, son_cekim=NOW() WHERE id=?')->execute([$kayit['id']]); continue; }
      if (ikas_gonderildi_mi($l)) { $say['gonderilmis']++; continue; }
      if (strtoupper((string)($l['status'] ?? '')) !== 'UNFULFILLED') { $say['diger']++; continue; }
      // onceden uretimsiz sayilan satir artik uretim gerektiriyor: siparis ac
      $sn = ikas_siparis_no($pdo, $no, $sira, count($satirlar));
      $cols = array_merge(['siparis_no'], IKAS_ALAN_LISTESI, ['oncelik', 'durum_id', 'adimlar', 'adim_kullanici', 'adim_tarih']);
      $vals = array_merge([$sn], array_values($yeni), ['normal', $durum['hazirlaniyor'], $eslesti ? ikas_adimlar_hazirla($pdo, $yeni['urun_tipi'], $parcalar) : '{}', '{}', '{}']);
      $pdo->prepare('INSERT INTO siparisler (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')')->execute($vals);
      $sid = (int)$pdo->lastInsertId();
      if ($eslesti && $parcalar !== null) $pdo->prepare('UPDATE siparisler SET parca_sirasi = ? WHERE id = ?')->execute([json_encode($parcalar, JSON_UNESCAPED_UNICODE), $sid]);
      $pdo->prepare('UPDATE ikas_siparis_satir SET siparis_id=?, eslesti=?, uretim_gerekir=1, son_degerler=?, son_cekim=NOW(), ikas_guncelleme=? WHERE id=?')->execute([$sid, $eslesti ? 1 : 0, json_encode($yeni, JSON_UNESCAPED_UNICODE), $ikasGunc, $kayit['id']]);
      ikas_gecmis($pdo, $sid, 'ikas siparişinden oluşturuldu (' . $no . ')');
      ikas_folyo_uygula($pdo, $sid, $urunId, $oid, $lid);
      $say['yeni']++; continue;
    }
    $sq = $pdo->prepare('SELECT * FROM siparisler WHERE id = ?'); $sq->execute([$sid]); $s = $sq->fetch();
    if (!$s) { continue; }
    $son = json_decode((string)$kayit['son_degerler'], true); $son = is_array($son) ? $son : [];
    $guncel = []; $yazilan = $son;

    if ($iptal) {
      if (!(int)$kayit['iptal']) {
        $adm = json_decode((string)$s['adimlar'], true); $basladi = is_array($adm) && in_array(true, array_map(static fn($x) => $x === true || $x === 1 || $x === '1', $adm), true);
        $say['iptal']++;
        if (!$basladi) {
          $pdo->prepare('UPDATE siparisler SET durum_id = ? WHERE id = ?')->execute([$durum['arsiv'], $sid]);
          ikas_gecmis($pdo, $sid, 'ikas siparişi iptal/iade: üretim başlamamıştı, arşive alındı');
        } else {
          $uy = trim((string)$s['uyari_notu']); $ek = 'İPTAL/İADE (ikas): üretim başlamıştı, kontrol edin.';
          $pdo->prepare('UPDATE siparisler SET uyari_notu = ? WHERE id = ?')->execute([trim($uy . "\n" . $ek), $sid]);
          $yazilan['uyari_notu'] = trim((string)($son['uyari_notu'] ?? '') . "\n" . $ek); // elle degisiklik sayilmasin
          ikas_bildir($pdo, 'ikas siparişi ' . $no . ' iptal/iade edildi ama üretim başlamıştı.', $sid, (string)$s['siparis_no']);
          ikas_gecmis($pdo, $sid, 'ikas siparişi iptal/iade: üretim başlamıştı, uyarı eklendi');
        }
        $pdo->prepare('UPDATE ikas_siparis_satir SET iptal=1, son_degerler=?, son_cekim=NOW(), ikas_guncelleme=? WHERE id=?')->execute([json_encode($yazilan, JSON_UNESCAPED_UNICODE), $ikasGunc, $kayit['id']]);
      }
      continue;
    }

    if (ikas_gonderildi_mi($l)) { // acilmis satir ikas'ta gonderildi: bir kez Arsiv'e al (elle geri alinirsa tekrar etme)
      if (empty($son['_gonderildi'])) {
        if ((int)$s['durum_id'] !== $durum['arsiv']) $pdo->prepare('UPDATE siparisler SET durum_id = ? WHERE id = ?')->execute([$durum['arsiv'], $sid]);
        ikas_gecmis($pdo, $sid, "ikas'ta gönderildi, arşive alındı");
        $yazilan['_gonderildi'] = 1;
        $pdo->prepare('UPDATE ikas_siparis_satir SET son_degerler=?, son_cekim=NOW(), ikas_guncelleme=? WHERE id=?')->execute([json_encode($yazilan, JSON_UNESCAPED_UNICODE), $ikasGunc, $kayit['id']]);
        $say['arsive_gonderildi']++;
      } else $say['ayni']++;
      continue;
    }

    foreach (IKAS_ALAN_LISTESI as $f) {
      if ($f === 'etiket_sayfa' && (int)$s['etiket_sayfa_elle']) continue; // elle girilen etiket sayfasi ezilmez
      $simdi = $s[$f]; $yenisi = $yeni[$f];
      if ((string)$simdi === (string)$yenisi) { $yazilan[$f] = $yenisi; continue; }
      $eskiIkas = array_key_exists($f, $son) ? $son[$f] : null;
      if ((string)$simdi !== (string)$eskiIkas) continue; // elle degistirilmis: ezme
      $guncel[$f] = $yenisi; $yazilan[$f] = $yenisi;
    }
    if (isset($guncel['urun_tipi'])) {
      if (!ikas_parca_ilerleme_var($pdo, $sid, $s['adimlar'])) $guncel['adimlar'] = $eslesti ? ikas_adimlar_hazirla($pdo, $yeni['urun_tipi'], $parcalar) : '{}'; // islem gormemis: parca listesini yenile
    }
    if ($eslesti && !isset($guncel['adimlar'])) { // sablon sonradan eslesti, asamalar henuz yok
      $adm0 = json_decode((string)$s['adimlar'], true);
      if (!is_array($adm0) || !$adm0) $guncel['adimlar'] = ikas_adimlar_hazirla($pdo, (string)($guncel['urun_tipi'] ?? $s['urun_tipi']), $parcalar);
    }
    if ($eslesti && $parcalar !== null && !isset($guncel['adimlar']) && (string)$s['urun_tipi'] === (string)$yeni['urun_tipi'] && !ikas_parca_ilerleme_var($pdo, $sid, $s['adimlar'])) {
      // kural tablosu degisti, urun tipi ayni kaldi (elle degistirilmemis): parca listesi farkliysa yenile
      if (json_decode((string)($s['parca_sirasi'] ?? 'null'), true) !== $parcalar) $guncel['adimlar'] = ikas_adimlar_hazirla($pdo, (string)$yeni['urun_tipi'], $parcalar);
    }
    if (isset($guncel['adimlar'])) $guncel['parca_sirasi'] = ($eslesti && $parcalar !== null) ? json_encode($parcalar, JSON_UNESCAPED_UNICODE) : null;
    if ($guncel) {
      $pdo->prepare('UPDATE siparisler SET ' . implode(',', array_map(static fn($f) => "$f = ?", array_keys($guncel))) . ' WHERE id = ?')->execute(array_merge(array_values($guncel), [$sid]));
      ikas_gecmis($pdo, $sid, 'ikas verisiyle güncellendi: ' . implode(', ', array_diff(array_keys($guncel), ['adimlar', 'parca_sirasi'])));
      $say['guncel']++;
    } else $say['ayni']++;
    if (!$eslesti) $say['eslesmedi']++;
    $pdo->prepare('UPDATE ikas_siparis_satir SET eslesti=?, son_degerler=?, urun_id=?, urun_sku=?, urun_ad=?, son_cekim=NOW(), ikas_guncelleme=? WHERE id=?')
        ->execute([$eslesti ? 1 : 0, json_encode($yazilan, JSON_UNESCAPED_UNICODE), $urunId, $sku, mb_substr($urunAd, 0, 255), $ikasGunc, $kayit['id']]);
    ikas_folyo_uygula($pdo, $sid, $urunId, $oid, $lid); // urun folyo kalemleri (bir kez) + degisen isim/tarih/renk is kuyruguna
  }
  return $say;
}

/**
 * Siparis listesini isler (tek islemde; $kuru ise geri alinir). Kilit cagirana aittir.
 * @return array{sayac:array,hata:int,siparis:int}
 */
function ikas_esitle(PDO $pdo, array $siparisler, bool $kuru = false): array {
  $esleme = ikas_alan_esleme_yukle($pdo); $etiket = ikas_etiket_sablonlari($pdo);
  $durum = ['hazirlaniyor' => ikas_durum_id($pdo, 'haz'), 'arsiv' => ikas_durum_id($pdo, 'arsiv')];
  if (!$durum['hazirlaniyor'] || !$durum['arsiv']) throw new IkasHata('Hazırlanıyor / Arşiv durumu bulunamadı.');
  $top = ikas_sayac_bos(); $hata = 0; $ilk = ''; $bas = ikas_baslangic_ms();
  foreach ($siparisler as $o) {
    $pdo->beginTransaction();
    try {
      foreach (ikas_siparis_isle($pdo, (array)$o, $esleme, $etiket, $durum, $bas) as $k => $n) $top[$k] += $n;
      $kuru ? $pdo->rollBack() : $pdo->commit();
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      $hata++; if ($ilk === '') $ilk = $e->getMessage();
    }
  }
  // Gorunen urun cesidi: kategorisi bos ikas siparislerine urunun ikas kategorisi (yalniz gorunum; sablona dokunmaz)
  if (!$kuru) { try { ky_kategori_doldur($pdo, false, true); } catch (Throwable $e) { error_log('kategori: ' . $e->getMessage()); } }
  return ['sayac' => $top, 'hata' => $hata, 'siparis' => count($siparisler), 'ilk_hata' => $ilk];
}

/** KVKK: 180 gunden eski ham ikas verisini siler. @return int silinen */
function ikas_ham_temizle(PDO $pdo, int $gun = 180): int {
  $st = $pdo->prepare('DELETE FROM ikas_siparis_ham WHERE cekildi < (NOW() - INTERVAL ? DAY)');
  $st->execute([$gun]);
  return $st->rowCount();
}

/**
 * Tam tur: kilit + (API'den ya da dosyadan) cekme + esitleme + sonuc kaydi. CLI ve admin "Simdi cek" ortak kullanir.
 * @param array $o ['gun'=>?int, 'dosya'=>?string, 'kuru'=>bool]
 * @return array{ok:bool,mesaj:string,sayac?:array,siparis?:int}
 */
function ikas_calistir(array $o = []): array {
  $pdo = db(); $kuru = !empty($o['kuru']);
  $kilit = $pdo->query("SELECT GET_LOCK('ikas_cek', 0)")->fetchColumn();
  if (!(int)$kilit) return ['ok' => false, 'mesaj' => 'Başka bir çekme çalışıyor.'];
  try {
    if (!empty($o['dosya'])) {
      $j = json_decode((string)@file_get_contents((string)$o['dosya']), true);
      if (!is_array($j)) throw new IkasHata('Dosya okunamadı / geçerli JSON değil.');
      $liste = $j['data']['listOrder']['data'] ?? ($j['listOrder']['data'] ?? ($j['data'] ?? $j));
      if (!is_array($liste) || (!empty($liste) && array_keys($liste) !== range(0, count($liste) - 1))) throw new IkasHata('Dosyada sipariş listesi bulunamadı.');
    } else {
      $gun = isset($o['gun']) ? max(1, (int)$o['gun']) : null;
      $sonMs = (int)ikas_ayar('son_basarili_ms', '0');
      $basMs = $gun !== null || $sonMs === 0 ? (time() - ($gun ?? 30) * 86400) * 1000 : $sonMs - 15 * 60 * 1000; // son esitlemeden 15 dk geriye ortusme
      $baslangic = (int)(microtime(true) * 1000);
      try { ikas_merchant_id(true); } catch (Throwable $e) { error_log('ikas merchant: ' . $e->getMessage()); } // urun resmi adresi icin (canlida urun katalogu cekilmemis olabilir; yalniz okuma)
      $liste = ikas_siparisleri_cek($basMs);
    }
    $r = ikas_esitle($pdo, $liste, $kuru);
    $silinen = $kuru ? 0 : ikas_ham_temizle($pdo);
    $ok = $r['hata'] === 0;
    $c = $r['sayac'];
    $mesaj = $r['siparis'] . ' sipariş okundu: ' . $c['yeni'] . ' satır ' . ($kuru ? 'açılacak' : 'açıldı') . ', ' . $c['guncel'] . ' güncellendi, ' . $c['ayni'] . ' aynı, ' . $c['gonderilmis'] . ' gönderilmiş (atlandı), ' . $c['arsive_gonderildi'] . " ikas'ta gönderildi (arşive alındı), " . $c['tarih_oncesi'] . ' başlangıç tarihinden önce (atlandı), ' . $c['iptal'] . ' iptal/iade, ' . $c['uretimsiz'] . ' üretimsiz satır, ' . $c['diger'] . ' diğer durum (atlandı), ' . $c['eslesmedi'] . ' eşleşmeyen'
           . ($r['hata'] ? ' — ' . $r['hata'] . ' siparişte HATA: ' . mb_substr($r['ilk_hata'], 0, 200) : '') . ($kuru ? ' [kuru çalıştırma, kaydedilmedi]' : '');
    if (!$kuru) {
      if (empty($o['dosya']) && $ok) ikas_ayar_yaz('son_basarili_ms', (string)$baslangic);
      ikas_ayar_yaz('son_sonuc', json_encode(['zaman' => date('Y-m-d H:i:s'), 'ok' => $ok, 'mesaj' => $mesaj, 'kaynak' => empty($o['dosya']) ? 'ikas' : 'dosya', 'ham_silinen' => $silinen], JSON_UNESCAPED_UNICODE));
    }
    return ['ok' => $ok, 'mesaj' => $mesaj, 'sayac' => $r['sayac'], 'siparis' => $r['siparis']];
  } catch (Throwable $e) {
    $mesaj = $e instanceof IkasHata ? $e->getMessage() : 'Beklenmeyen hata: ' . $e->getMessage();
    if (!$kuru) { try { ikas_ayar_yaz('son_sonuc', json_encode(['zaman' => date('Y-m-d H:i:s'), 'ok' => false, 'mesaj' => $mesaj], JSON_UNESCAPED_UNICODE)); } catch (Throwable $x) {} }
    return ['ok' => false, 'mesaj' => $mesaj];
  } finally {
    $pdo->query("SELECT RELEASE_LOCK('ikas_cek')")->fetchColumn();
  }
}

require_once __DIR__ . '/kisisel.php'; // urun tipi + kisisellestirme (ky_*)
