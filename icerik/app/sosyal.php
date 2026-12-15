<?php
declare(strict_types=1);
/**
 * Sosyal medya paketleri: ikas urununden her platform icin metin + gorsel + Shorts videosu.
 *
 * TEMEL KURAL (Ahmet): musteri gorselde ne goruyorsa onu alir. Urun fotografina yapay zeka DOKUNMAZ;
 * gorsel ve video yalniz ikas'taki gercek fotograflardan (olcu uyarlama, bulanik zemin, yakinlasma, yazi) uretilir.
 * Yapay zeka yalniz METIN yazar ve yalniz ikas'taki urun bilgisinden; metinler sm_kontrol ile denetlenir (renk, fiyat, yasak kelime, uzunluk).
 *
 * Yayin: otomatik (YouTube, TikTok, Pinterest, Google Isletme, Bluesky) yalniz CANLIDA ve hesap baglaninca (Asama 3).
 * Meta (Instagram, Facebook, Threads) hic otomatik gitmez: kopyala + indir + "paylastim".
 * Bu kopyada (gelistirme) yayin kapali: sm_yayin_acik() false.
 * Veri: tablolar sosyal_paket, sosyal_gonderi (migration 015); dosyalar storage/sosyal/{paket}/; ayarlar ikas_ayar 'sm_*'.
 */
require_once __DIR__ . '/ikas.php';
require_once __DIR__ . '/ai_engine.php';

const SM_PLATFORMLAR = [
  'youtube'   => ['ad' => 'YouTube Shorts', 'oto' => true,  'meta' => false, 'medya' => 'video', 'baslik' => 100, 'metin' => 4500, 'etiket' => 15, 'link' => true],
  'tiktok'    => ['ad' => 'TikTok',         'oto' => true,  'meta' => false, 'medya' => 'video', 'baslik' => 0,   'metin' => 2200, 'etiket' => 8,  'link' => false],
  'pinterest' => ['ad' => 'Pinterest',      'oto' => true,  'meta' => false, 'medya' => 'pin',   'baslik' => 100, 'metin' => 500,  'etiket' => 0,  'link' => true],
  'google'    => ['ad' => 'Google İşletme', 'oto' => true,  'meta' => false, 'medya' => 'kare',  'baslik' => 0,   'metin' => 1500, 'etiket' => 0,  'link' => true],
  'instagram' => ['ad' => 'Instagram',      'oto' => false, 'meta' => true,  'medya' => 'dikey', 'baslik' => 0,   'metin' => 2200, 'etiket' => 20, 'link' => false],
  'facebook'  => ['ad' => 'Facebook',       'oto' => false, 'meta' => true,  'medya' => 'kare',  'baslik' => 0,   'metin' => 3000, 'etiket' => 5,  'link' => true],
  'threads'   => ['ad' => 'Threads',        'oto' => false, 'meta' => true,  'medya' => 'dikey', 'baslik' => 0,   'metin' => 500,  'etiket' => 1,  'link' => true],
  'bluesky'   => ['ad' => 'Bluesky',        'oto' => true,  'meta' => false, 'medya' => 'kare',  'baslik' => 0,   'metin' => 300,  'etiket' => 3,  'link' => true],
];
const SM_VARSAYILAN_AKTIF = ['youtube', 'tiktok', 'pinterest', 'google', 'instagram', 'facebook'];
/** Medya olculeri: ad => [en, boy, aciklama] */
const SM_OLCULER = [
  'kare'  => [1080, 1080, 'Kare 1:1 (Facebook, Google)'],
  'dikey' => [1080, 1350, 'Dikey 4:5 (Instagram gönderi)'],
  'story' => [1080, 1920, 'Story / Reels kapağı 9:16'],
  'pin'   => [1000, 1500, 'Pinterest 2:3'],
];
const SM_RESIM_EN_COK = 8;
const SM_VIDEO_KARE_SN = 3.0;
const SM_VIDEO_GECIS = 0.6;
const SM_RENKLER = ['kırmızı', 'beyaz', 'pembe', 'pudra', 'mor', 'lila', 'eflatun', 'mavi', 'lacivert', 'turkuaz', 'sarı', 'turuncu', 'yeşil', 'siyah', 'gri',
  'krem', 'ekru', 'bej', 'bordo', 'somon', 'fuşya', 'kahverengi', 'gold', 'altın', 'gümüş', 'rose gold', 'şampanya', 'vizon', 'mint', 'nude'];
const SM_DURUMLAR = ['taslak' => 'Metin yok', 'hazir' => 'Hazır', 'onayli' => 'Sırada', 'yayinlandi' => 'Yayında', 'elle' => 'Paylaşıldı', 'atlandi' => 'Atlandı', 'hata' => 'Hata'];
const SM_VARSAYILAN_KURALLAR = "- Ürünün rengini, çiçek/çikolata adedini, malzemesini ve parçalarını YALNIZ ürün bilgisinde yazdığı gibi anlat; yoksa hiç söyleme.\n- Fiyat yazacaksan yalnız verilen satış fiyatını yaz (indirim varsa indirimli fiyatı). Emin değilsen fiyat yazma.\n- \"altın\" yerine \"gold\" yaz.\n- Kişiye özel hazırlandığını (isim, tarih) vurgula.\n- Abartılı vaat yok (\"en ucuz\", \"bugün kargoda\" gibi).";

function sm_ayar(string $k, ?string $d = null): ?string { return ikas_ayar('sm_' . $k, $d); }
function sm_ayar_yaz(string $k, ?string $v): void { ikas_ayar_yaz('sm_' . $k, $v); }

function sm_dizin(string $alt = ''): string {
  $d = dirname(__DIR__) . '/storage/sosyal' . ($alt !== '' ? '/' . $alt : '');
  if (!is_dir($d) && !@mkdir($d, 0770, true)) throw new RuntimeException('depolama klasörü açılamadı');
  return $d;
}
function sm_font(string $tur = 'bold'): string {
  return __DIR__ . '/fontlar/' . ['bold' => 'NotoSans-Bold.ttf', 'normal' => 'NotoSans-Regular.ttf', 'serif' => 'NotoSerif-Bold.ttf'][$tur];
}
function sm_ffmpeg(): string {
  if (defined('FFMPEG_YOLU') && FFMPEG_YOLU) return (string)FFMPEG_YOLU;
  foreach (['/usr/bin/ffmpeg', '/usr/local/bin/ffmpeg'] as $p) if (is_executable($p)) return $p;
  return '';
}
/** Otomatik yayin yalniz canlida (gelistirme kopyasinda hic) ve sm_yayin ayari acikken. Hesap baglantilari Asama 3. */
function sm_yayin_acik(): bool { return !(function_exists('ky_gelistirme') && ky_gelistirme()) && sm_ayar('yayin', '0') === '1'; }

/** Canliya alirken ve sorun olunca: sunucu bu isi yapabiliyor mu? (Ayarlar'da gorunur; docs/sosyal-medya.md) */
function sm_sistem(): array {
  $o = []; $ek = static function (string $ad, bool $ok, string $not) use (&$o) { $o[] = ['ad' => $ad, 'ok' => $ok, 'not' => $not]; };
  $ff = sm_ffmpeg(); $pf = function_exists('proc_open') && !in_array('proc_open', array_map('trim', explode(',', (string)ini_get('disable_functions'))), true);
  $surum = '';
  if ($ff !== '' && $pf) { $p = @proc_open([$ff, '-version'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pp); if (is_resource($p)) { $surum = (string)strtok((string)stream_get_contents($pp[1]), "\n"); fclose($pp[1]); fclose($pp[2]); proc_close($p); } }
  $ek('Komut çalıştırma (proc_open)', $pf, $pf ? 'açık' : 'hosting kapatmış: video üretilemez (bkz. docs/sosyal-medya.md, B planı)');
  $ek('Video aracı (ffmpeg)', $surum !== '', $surum !== '' ? mb_substr($surum, 0, 60) : ($ff === '' ? 'bulunamadı: config.php FFMPEG_YOLU' : 'çalışmadı: ' . $ff));
  $gd = function_exists('gd_info') ? gd_info() : [];
  $ek('Resim (GD + JPEG + yazı)', !empty($gd['JPEG Support']) && !empty($gd['FreeType Support']), !empty($gd) ? 'GD ' . ($gd['GD Version'] ?? '') : 'GD yok');
  $ek('WebP okuma', !empty($gd['WebP Support']), 'ikas bazı görselleri WebP verir');
  $ek('ZIP (toplu indirme)', class_exists('ZipArchive'), class_exists('ZipArchive') ? 'var' : 'yok: "hepsini indir" çalışmaz');
  try { $d = sm_dizin(); $ok = is_writable($d); } catch (Throwable $e) { $ok = false; }
  $bos = @disk_free_space(dirname(__DIR__) . '/storage');
  $ek('Depolama (storage/sosyal)', $ok, ($ok ? 'yazılabilir' : 'yazılamıyor') . ($bos ? ' · boş alan ' . round($bos / 1073741824, 1) . ' GB (ürün başına ~6 MB)' : ''));
  $ek('Font', is_file(sm_font('bold')), 'app/fontlar');
  $ek('ikas okuma', ikas_yapilandirildi() && !ikas_gelistirmede_kapali(), 'IKAS_* ayarları');
  $son = (int)sm_ayar('tarama_ts', '0');
  $ek('Yeni ürün taraması', $son > 0, $son > 0 ? 'işaret: ' . date('d.m.Y H:i', (int)($son / 1000)) . ' sonrası açılan ürünler yeni sayılır' : 'henüz çalışmadı (cron: bin/sosyal-isle.php)');
  return $o;
}

function sm_platformlar(): array {
  $a = json_decode((string)sm_ayar('platformlar', ''), true); $a = is_array($a) ? $a : [];
  $o = [];
  foreach (SM_PLATFORMLAR as $k => $p) {
    $s = $a[$k] ?? [];
    $o[$k] = $p + ['kod' => $k, 'aktif' => (bool)($s['aktif'] ?? in_array($k, SM_VARSAYILAN_AKTIF, true)),
                   'otomatik' => $p['oto'] && !empty($s['otomatik']), 'onaysiz' => $p['oto'] && !empty($s['onaysiz'])];
  }
  return $o;
}
function sm_platform_kaydet(array $g): void {
  $o = [];
  foreach (SM_PLATFORMLAR as $k => $p) { $s = (array)($g[$k] ?? []); $o[$k] = ['aktif' => !empty($s['aktif']), 'otomatik' => $p['oto'] && !empty($s['otomatik']), 'onaysiz' => $p['oto'] && !empty($s['onaysiz'])]; }
  sm_ayar_yaz('platformlar', json_encode($o));
}
function sm_kurallar(): string { return (string)sm_ayar('kurallar', SM_VARSAYILAN_KURALLAR); }
function sm_yasaklar(): array {
  return array_values(array_filter(array_map('trim', preg_split('/[\n,]+/u', (string)sm_ayar('yasak', "altın\nen ucuz\nbedava")))));
}

/* ---------- ikas (YALNIZ OKUMA) ---------- */

function sm_magaza_url(): string { return rtrim((string)sm_ayar('site', 'https://kyhome.com.tr'), '/'); }

/** Urunun guncel bilgisi: ad, duz metin aciklama, fiyat, link, kategori adlari, resim kimlikleri (sirali). */
function sm_ikas_urun(PDO $pdo, string $id): array {
  if (!preg_match('/^[0-9a-f-]{36}$/i', $id)) throw new RuntimeException('geçersiz ürün');
  $d = ikas_graphql('query { listProduct(id: { eq: "' . $id . '" }) { data { id name createdAt description metaData { slug } categoryIds variants { sku isActive prices { sellPrice discountPrice } images { imageId order isMain isVideo } } } } }');
  $p = $d['listProduct']['data'][0] ?? null;
  if (!$p) throw new RuntimeException('ürün ikas\'ta bulunamadı');
  $v = null; foreach ((array)$p['variants'] as $x) { if ($x['isActive'] ?? false) { $v = $x; break; } } $v ??= $p['variants'][0] ?? [];
  $im = array_values(array_filter((array)($v['images'] ?? []), static fn($i) => empty($i['isVideo']) && !empty($i['imageId'])));
  usort($im, static fn($a, $b) => [empty($b['isMain']), $a['order'] ?? 99] <=> [empty($a['isMain']), $b['order'] ?? 99]);
  $katAd = [];
  if ($p['categoryIds']) {
    $in = implode(',', array_fill(0, count($p['categoryIds']), '?'));
    $st = $pdo->prepare("SELECT id, ad FROM ikas_kategori WHERE id IN ($in)"); $st->execute(array_values($p['categoryIds']));
    $katAd = array_values($st->fetchAll(PDO::FETCH_KEY_PAIR));
  }
  $fiyat = $v['prices'][0]['sellPrice'] ?? null; $ind = $v['prices'][0]['discountPrice'] ?? null;
  $acik = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />'], "\n", (string)$p['description'])), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
  $slug = (string)($p['metaData']['slug'] ?? '');
  return ['id' => $p['id'], 'ad' => trim((string)$p['name']), 'sku' => (string)($v['sku'] ?? ''), 'aciklama' => mb_substr($acik, 0, 4000),
    'fiyat' => $fiyat !== null ? (float)$fiyat : null, 'indirimli' => ($ind !== null && (float)$ind > 0 && (float)$ind < (float)$fiyat) ? (float)$ind : null,
    'link' => $slug !== '' ? sm_magaza_url() . '/' . $slug : '', 'kategoriler' => $katAd, 'aktif' => (bool)($v['isActive'] ?? false),
    'resimler' => array_slice(array_column($im, 'imageId'), 0, SM_RESIM_EN_COK), 'olusturma' => (int)($p['createdAt'] ?? 0), 'okuma' => date('Y-m-d H:i')];
}

/**
 * Yeni urunleri bulur (ikas createdAt > son tarama). Ilk calismada yalniz isaret koyar (eski urunlerle sel olmasin).
 * @return string[] yeni urun kimlikleri
 */
function sm_yeni_urunler(): array {
  $isaret = (int)sm_ayar('tarama_ts', '0'); $en = $isaret; $yeni = []; $sayfa = 1;
  do {
    $d = ikas_graphql('query { listProduct(pagination: { page: ' . $sayfa . ', limit: 50 }) { data { id createdAt variants { isActive } } hasNext } }');
    $b = (array)($d['listProduct'] ?? []);
    foreach ((array)($b['data'] ?? []) as $p) {
      $ts = (int)($p['createdAt'] ?? 0); $en = max($en, $ts);
      $aktif = false; foreach ((array)($p['variants'] ?? []) as $v) $aktif = $aktif || !empty($v['isActive']);
      if ($isaret > 0 && $ts > $isaret && $aktif) $yeni[] = (string)$p['id'];
    }
    $sayfa++;
  } while (!empty($b['hasNext']) && $sayfa <= 40);
  if ($en > 0) sm_ayar_yaz('tarama_ts', (string)$en);
  return $isaret > 0 ? $yeni : [];
}

/* ---------- paket ---------- */

function sm_paket(PDO $pdo, int $id): array {
  $st = $pdo->prepare('SELECT * FROM sosyal_paket WHERE id = ?'); $st->execute([$id]);
  $p = $st->fetch(PDO::FETCH_ASSOC); if (!$p) throw new RuntimeException('paket bulunamadı');
  foreach (['urun', 'medya', 'ek'] as $k) $p[$k] = json_decode((string)($p[$k] ?? ''), true) ?: [];
  $g = $pdo->prepare('SELECT * FROM sosyal_gonderi WHERE paket_id = ? ORDER BY FIELD(platform,' . implode(',', array_map(static fn($k) => "'$k'", array_keys(SM_PLATFORMLAR))) . ')');
  $g->execute([$id]); $p['gonderiler'] = [];
  foreach ($g->fetchAll(PDO::FETCH_ASSOC) as $r) { $r['kontrol'] = json_decode((string)($r['kontrol'] ?? ''), true) ?: []; $r['etiketler'] = json_decode((string)($r['etiketler'] ?? ''), true) ?: []; $p['gonderiler'][] = $r; }
  return $p;
}
function sm_paketler(PDO $pdo, string $filtre = ''): array {
  $w = $filtre === 'arsiv' ? "p.durum = 'arsiv'" : "p.durum <> 'arsiv'";
  $rows = $pdo->query("SELECT p.id, p.urun_id, p.urun_ad, p.sku, p.kaynak, p.durum, p.hata, p.medya, p.olusturma,
      GROUP_CONCAT(CONCAT(g.platform, ':', g.durum) ORDER BY g.id) AS g
    FROM sosyal_paket p LEFT JOIN sosyal_gonderi g ON g.paket_id = p.id WHERE $w GROUP BY p.id ORDER BY p.id DESC LIMIT 300")->fetchAll(PDO::FETCH_ASSOC);
  foreach ($rows as &$r) {
    $m = json_decode((string)$r['medya'], true) ?: []; $r['kapak'] = !empty($m['kare']) ? 'kapak.jpg' : null; $r['video'] = !empty($m['video']); unset($r['medya']);
    $r['g'] = $r['g'] ? array_map(static fn($x) => explode(':', $x, 2), explode(',', $r['g'])) : [];
  }
  return $rows;
}
/** Ayni urun icin arsivlenmemis paket varsa onu dondurur (cift paket acilmaz). */
function sm_paket_ac(PDO $pdo, string $urunId, string $kaynak, string $kim = ''): int {
  $st = $pdo->prepare("SELECT id FROM sosyal_paket WHERE urun_id = ? AND durum <> 'arsiv' ORDER BY id DESC LIMIT 1"); $st->execute([$urunId]);
  if ($v = $st->fetchColumn()) return (int)$v;
  $ad = $pdo->prepare('SELECT ad, sku FROM ikas_urun WHERE id = ?'); $ad->execute([$urunId]); $u = $ad->fetch(PDO::FETCH_ASSOC) ?: ['ad' => '', 'sku' => null];
  $pdo->prepare("INSERT INTO sosyal_paket (urun_id, urun_ad, sku, kaynak, durum, olusturan) VALUES (?,?,?,?, 'hazirlaniyor', ?)")
      ->execute([$urunId, mb_substr((string)$u['ad'], 0, 255), $u['sku'], in_array($kaynak, ['yeni', 'elle', 'tekrar'], true) ? $kaynak : 'elle', $kim ?: null]);
  return (int)$pdo->lastInsertId();
}

/** Urun bilgisini ikas'tan tazeler, fotograflari indirir, tum olculeri ve videoyu uretir, aktif platformlarin gonderi satirlarini acar. */
function sm_paket_hazirla(PDO $pdo, int $id): array {
  @set_time_limit(300);
  $p = sm_paket($pdo, $id);
  try {
    $u = sm_ikas_urun($pdo, $p['urun_id']);
    if (!$u['resimler']) throw new RuntimeException('ürünün ikas\'ta fotoğrafı yok');
    $dir = sm_dizin((string)$id); @mkdir($dir . '/kaynak', 0770, true);
    $mid = (string)ikas_ayar('merchant_id', '');
    $kaynak = [];
    foreach ($u['resimler'] as $i => $im) {
      $hedef = sprintf('%s/kaynak/%02d.jpg', $dir, $i + 1);
      if (!is_file($hedef) || filesize($hedef) < 1000) {
        $ok = false;
        foreach ([2560, 1080] as $b) { $bin = sm_indir((string)ikas_gorsel_url($mid, $im, $b)); if ($bin !== null && @imagecreatefromstring($bin)) { file_put_contents($hedef, $bin); $ok = true; break; } }
        if (!$ok) continue;
      }
      $kaynak[] = $hedef;
    }
    if (!$kaynak) throw new RuntimeException('fotoğraflar indirilemedi');
    $medya = ['kaynak' => array_map('basename', $kaynak)];
    foreach (SM_OLCULER as $ad => [$w, $h]) {
      $medya[$ad] = [];
      foreach ($kaynak as $i => $k) { $f = sprintf('%s-%02d.jpg', $ad, $i + 1); sm_cerceve($k, $w, $h, $dir . '/' . $f); $medya[$ad][] = $f; }
    }
    $kp = imagescale(sm_resim_ac($dir . '/' . $medya['kare'][0]), 360, 360, IMG_BILINEAR_FIXED); if ($kp) imagejpeg($kp, $dir . '/kapak.jpg', 82);
    $yazilar = (array)($p['ek']['video_yazilari'] ?? []);
    $medya['video'] = sm_video($dir, $kaynak, $u, $yazilar);
    $pdo->prepare("UPDATE sosyal_paket SET urun_ad = ?, sku = ?, urun = ?, medya = ?, durum = 'hazir', hata = NULL WHERE id = ?")
        ->execute([mb_substr($u['ad'], 0, 255), $u['sku'] ?: null, json_encode($u, JSON_UNESCAPED_UNICODE), json_encode($medya, JSON_UNESCAPED_UNICODE), $id]);
    $ins = $pdo->prepare("INSERT IGNORE INTO sosyal_gonderi (paket_id, platform, durum, link) VALUES (?,?, 'taslak', ?)");
    foreach (sm_platformlar() as $k => $pl) if ($pl['aktif']) $ins->execute([$id, $k, $pl['link'] ? $u['link'] : null]);
    sm_kontrol_hepsi($pdo, $id);
  } catch (Throwable $e) {
    $pdo->prepare("UPDATE sosyal_paket SET durum = 'hata', hata = ? WHERE id = ?")->execute([mb_substr($e->getMessage(), 0, 500), $id]);
    throw $e instanceof RuntimeException ? $e : new RuntimeException('hazırlanamadı: ' . mb_substr($e->getMessage(), 0, 200));
  }
  return sm_paket($pdo, $id);
}
function sm_indir(string $url): ?string {
  if (!preg_match('#^https://cdn\.myikas\.com/#', $url)) return null;
  $c = curl_init($url);
  curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 40, CURLOPT_FOLLOWLOCATION => false, CURLOPT_MAXFILESIZE => 15 * 1024 * 1024]);
  if (defined('IKAS_CA_FILE') && IKAS_CA_FILE) curl_setopt($c, CURLOPT_CAINFO, IKAS_CA_FILE);
  $b = curl_exec($c); $kod = (int)curl_getinfo($c, CURLINFO_RESPONSE_CODE); curl_close($c);
  return ($kod === 200 && is_string($b) && strlen($b) > 1000) ? $b : null;
}
/** Ahmet'in fotografa bakip onayladigi renkler (ikas aciklamasinda renk yoksa AI renk yazmaz). */
function sm_renk_kaydet(PDO $pdo, int $id, string $renk): void {
  $p = sm_paket($pdo, $id); $ek = $p['ek'];
  $ek['renkler'] = mb_substr(trim(preg_replace('/\s+/u', ' ', $renk)), 0, 200);
  $pdo->prepare('UPDATE sosyal_paket SET ek = ? WHERE id = ?')->execute([json_encode($ek, JSON_UNESCAPED_UNICODE), $id]);
  sm_kontrol_hepsi($pdo, $id);
}
/** Paketi arsive alir (silinmez; dosyalar yerinde kalir). */
function sm_paket_arsiv(PDO $pdo, int $id, bool $geri = false): void {
  $pdo->prepare('UPDATE sosyal_paket SET durum = ? WHERE id = ?')->execute([$geri ? 'hazir' : 'arsiv', $id]);
}

/* ---------- medya (urun pikseli degismez) ---------- */

function sm_resim_ac(string $f) {
  $im = @imagecreatefromstring((string)file_get_contents($f));
  if (!$im) throw new RuntimeException('resim açılamadı');
  if (!imageistruecolor($im)) imagepalettetotruecolor($im);
  return $im;
}
/**
 * Fotografi W x H alana SIGDIRIR (kirpmaz, bozmaz): urun oldugu gibi ortada; bos kalan yer ayni fotografin
 * cok bulanik ve acilmis hali (zemin). Urun pikselleri yalniz olceklenir.
 */
function sm_cerceve(string $kaynak, int $W, int $H, string $hedef, ?callable $ciz = null, float $alanOrani = 1.0): void {
  $src = sm_resim_ac($kaynak); $sw = imagesx($src); $sh = imagesy($src);
  $c = imagecreatetruecolor($W, $H);
  // zemin: kucult -> buyut (ucuz bulaniklik) + beyaz perde
  // kucuk kopya cok kez bulaniklastirilir, kademeli buyutulur (kare kare gorunmesin)
  $o = max($W / $sw, $H / $sh); $kw = max(16, (int)($W / 12)); $kh = max(16, (int)($H / 12));
  $kucuk = imagecreatetruecolor($kw, $kh);
  imagecopyresampled($kucuk, $src, 0, 0, (int)(($sw - $W / $o) / 2), (int)(($sh - $H / $o) / 2), $kw, $kh, (int)($W / $o), (int)($H / $o));
  for ($i = 0; $i < 12; $i++) imagefilter($kucuk, IMG_FILTER_GAUSSIAN_BLUR);
  $ara = imagescale($kucuk, (int)($W / 4), (int)($H / 4), IMG_BILINEAR_FIXED);
  if ($ara) { for ($i = 0; $i < 4; $i++) imagefilter($ara, IMG_FILTER_GAUSSIAN_BLUR); $kucuk = $ara; $kw = imagesx($ara); $kh = imagesy($ara); }
  imagecopyresampled($c, $kucuk, 0, 0, 0, 0, $W, $H, $kw, $kh);
  imagefilledrectangle($c, 0, 0, $W, $H, imagecolorallocatealpha($c, 255, 255, 255, 60));
  // urun: tamami gorunur ($alanOrani 0: yalniz zemin)
  if ($alanOrani > 0) {
  $aw = $W * $alanOrani; $ah = $H * $alanOrani;
  $s = min($aw / $sw, $ah / $sh); $dw = (int)round($sw * $s); $dh = (int)round($sh * $s);
  imagecopyresampled($c, $src, (int)(($W - $dw) / 2), (int)(($H - $dh) / 2), 0, 0, $dw, $dh, $sw, $sh);
  }
  if ($ciz) $ciz($c, $W, $H);
  imagejpeg($c, $hedef, 90);
}
function sm_satirla(string $t, string $font, float $pt, int $en): array {
  $sat = []; $s = '';
  foreach (preg_split('/\s+/u', trim($t)) as $k) {
    $den = $s === '' ? $k : "$s $k"; $b = imagettfbbox($pt, 0, $font, $den);
    if ($s !== '' && ($b[2] - $b[0]) > $en) { $sat[] = $s; $s = $k; } else $s = $den;
  }
  if ($s !== '') $sat[] = $s;
  return $sat;
}
/** Alt bant yazisi (koyu yari saydam serit, beyaz yazi). Urunun ustune degil, kadrajin altina. */
function sm_bant(\GdImage $c, int $W, int $H, string $yazi, float $pt = 50): void {
  $yazi = trim($yazi); if ($yazi === '') return;
  $f = sm_font('bold'); $sat = array_slice(sm_satirla($yazi, $f, $pt, (int)($W * 0.84)), 0, 3);
  $sh = (int)($pt * 1.55); $bh = count($sat) * $sh + (int)($pt * 1.3); $y0 = (int)($H * 0.80) - (int)($bh / 2);
  imagefilledrectangle($c, 0, $y0, $W, $y0 + $bh, imagecolorallocatealpha($c, 15, 23, 42, 40));
  $beyaz = imagecolorallocate($c, 255, 255, 255);
  foreach ($sat as $i => $s) { $b = imagettfbbox($pt, 0, $f, $s); $x = (int)(($W - ($b[2] - $b[0])) / 2); imagettftext($c, $pt, 0, $x, $y0 + (int)($pt * 0.65) + ($i + 1) * $sh - (int)($sh * 0.2), $beyaz, $f, $s); }
}
/** Kapanis karesi: ayni fotografin zemini, ortada beyaz kart: KY Home, urun adi, site. Fiyat YAZILMAZ (sonradan degisir, video eskir). */
function sm_kapanis(string $kaynak, string $hedef, array $u): void {
  sm_cerceve($kaynak, 1080, 1920, $hedef, static function (\GdImage $c, int $W, int $H) use ($u) {
    imagefilledrectangle($c, 0, 0, $W, $H, imagecolorallocatealpha($c, 255, 255, 255, 25));
    $lac = imagecolorallocate($c, 30, 58, 138); $koyu = imagecolorallocate($c, 30, 41, 59); $gri = imagecolorallocate($c, 100, 116, 139);
    $orta = static function (string $s, string $f, float $pt, int $y, $renk) use ($c, $W) { $b = imagettfbbox($pt, 0, $f, $s); imagettftext($c, $pt, 0, (int)(($W - ($b[2] - $b[0])) / 2), $y, $renk, $f, $s); };
    $orta('KY Home', sm_font('serif'), 92, 760, $lac);
    $y = 900; foreach (array_slice(sm_satirla(sm_kisa_ad($u['ad']), sm_font('bold'), 44, 900), 0, 3) as $s) { $orta($s, sm_font('bold'), 44, $y, $koyu); $y += 70; }
    $orta('Kişiye özel hazırlanır', sm_font('normal'), 38, $y + 50, $gri);
    $orta(preg_replace('#^https?://#', '', sm_magaza_url()), sm_font('bold'), 46, $y + 170, $lac);
  }, 0.0);
}
function sm_kisa_ad(string $ad): string { return trim(preg_split('/\s*\|\s*/u', $ad)[0] ?? $ad); }

/**
 * Shorts/Reels/TikTok videosu (1080x1920, 30 fps): her fotograf 3 sn yavas yakinlasma/uzaklasma, yumusak gecis, sonda kapanis karti.
 * Ses: storage/sosyal/muzik/*.mp3 varsa (yalniz TELIFSIZ muzik) biri, yoksa sessiz iz.
 */
function sm_video(string $dir, array $kaynak, array $u, array $yazilar = []): ?string {
  $ff = sm_ffmpeg(); if ($ff === '') return null;
  $kare = array_slice($kaynak, 0, 6); $girdi = [];
  foreach ($kare as $i => $k) {
    $f = sprintf('%s/v-%02d.jpg', $dir, $i + 1);
    $yazi = (string)($yazilar[$i] ?? ($i === 0 ? sm_kisa_ad($u['ad']) : ''));
    sm_cerceve($k, 1080, 1920, $f, static function (\GdImage $c, int $W, int $H) use ($yazi) { sm_bant($c, $W, $H, $yazi); });
    $girdi[] = $f;
  }
  $son = $dir . '/v-son.jpg'; sm_kapanis($kare[0], $son, $u); $girdi[] = $son;
  $D = SM_VIDEO_KARE_SN; $X = SM_VIDEO_GECIS; $n = count($girdi); $toplam = $n * $D - ($n - 1) * $X;
  $arg = [];
  foreach ($girdi as $g) array_push($arg, '-loop', '1', '-framerate', '30', '-t', (string)$D, '-i', $g);
  $muzik = glob(sm_dizin('muzik') . '/*.mp3') ?: [];
  if ($muzik) array_push($arg, '-i', $muzik[array_rand($muzik)]); else array_push($arg, '-f', 'lavfi', '-t', (string)$toplam, '-i', 'anullsrc=r=44100:cl=stereo');
  $fz = []; $kadr = (int)($D * 30);
  foreach ($girdi as $i => $_) {
    $z = $i === $n - 1 ? "1" : ($i % 2 ? "1.08-0.08*on/$kadr" : "1+0.08*on/$kadr");
    $fz[] = "[$i:v]scale=2160:3840,zoompan=z='$z':x='iw/2-(iw/zoom/2)':y='ih/2-(ih/zoom/2)':d=1:s=1080x1920:fps=30,setsar=1,format=yuv420p[v$i]";
  }
  $son = 'v0';
  for ($i = 1; $i < $n; $i++) { $fz[] = "[$son][v$i]xfade=transition=fade:duration=$X:offset=" . round($i * ($D - $X), 2) . "[x$i]"; $son = "x$i"; }
  $fz[] = "[$n:a]atrim=0:$toplam,afade=t=out:st=" . max(0, $toplam - 1.5) . ":d=1.5[a]";
  $cikti = $dir . '/video.mp4'; $gecici = $dir . '/video.tmp.mp4';
  $cmd = array_merge([$ff, '-hide_banner', '-loglevel', 'error', '-y'], $arg, ['-filter_complex', implode(';', $fz), '-map', "[$son]", '-map', '[a]',
    '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '21', '-pix_fmt', 'yuv420p', '-r', '30', '-c:a', 'aac', '-b:a', '128k', '-shortest', '-movflags', '+faststart', '-t', (string)$toplam, $gecici]);
  $p = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
  if (!is_resource($p)) throw new RuntimeException('video aracı çalışmadı');
  $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
  $kod = proc_close($p);
  if ($kod !== 0 || !is_file($gecici) || filesize($gecici) < 10000) { error_log('sosyal video: ' . mb_substr($err, 0, 400)); throw new RuntimeException('video üretilemedi'); }
  rename($gecici, $cikti);
  return 'video.mp4';
}
function sm_dosya_yolu(int $id, string $f): ?string {
  if (!preg_match('/^[a-z0-9-]+\.(jpg|mp4)$/', $f)) return null;
  $p = dirname(__DIR__) . '/storage/sosyal/' . $id . '/' . $f;
  return is_file($p) ? $p : null;
}

/* ---------- metin (yapay zeka) ---------- */

function sm_ai_saglayici(): array {
  $st = db()->prepare("SELECT * FROM ai_providers WHERE slug = ? AND is_active = 1"); $st->execute([(string)sm_ayar('ai_saglayici', 'openai')]);
  $p = $st->fetch(PDO::FETCH_ASSOC);
  if (!$p || $p['provider_type'] !== 'openai') throw new RuntimeException('AI sağlayıcısı (OpenAI) bulunamadı: Ayarlar → Merkezi AI motoru');
  $key = ai_decrypt($p['api_key_enc'] ?? ''); if ($key === '') throw new RuntimeException('OpenAI anahtarı girilmemiş');
  return [$p, $key];
}
/**
 * Tum aktif platformlarin metnini tek istekte yazar. Girdi YALNIZ ikas urun bilgisi (fotograf gonderilmez: model gordugunu degil, yazili olani anlatir).
 * $not dolu: mevcut metinleri temel alip yalniz isteneni degistirir.
 */
function sm_metin_yaz(PDO $pdo, int $id, string $not = '', ?string $tek = null): array {
  $p = sm_paket($pdo, $id); $u = $p['urun'];
  if (!$u) throw new RuntimeException('önce paketi hazırlayın');
  $pl = array_filter(sm_platformlar(), static fn($x) => $x['aktif']);
  $hedef = array_values(array_filter(array_column($p['gonderiler'], 'platform'), static fn($k) => isset($pl[$k]) && ($tek === null || $tek === $k)));
  if (!$hedef) throw new RuntimeException('aktif platform yok');
  [$prov, $key] = sm_ai_saglayici();
  $tl = static fn($v) => $v === null ? '' : number_format((float)$v, 0, ',', '.') . ' TL';
  $plTanim = [];
  foreach ($hedef as $k) {
    $x = SM_PLATFORMLAR[$k];
    $plTanim[] = "- $k ({$x['ad']}): " . ($x['baslik'] ? "başlık en çok {$x['baslik']} karakter; " : 'başlık boş bırak; ') . "metin en çok {$x['metin']} karakter; "
      . ($x['etiket'] ? "{$x['etiket']} etikete kadar (# olmadan, Türkçe karaktersiz küçük harf)" : 'etiket boş dizi') . '; '
      . ['youtube' => 'Shorts başlığı merak uyandırsın, aranan kelimeyi içersin; açıklamada ürün linki için "Ürün: {link}" satırı olsun.',
         'tiktok' => 'kısa, samimi, ilk cümle dikkat çeksin; link yazma ("profildeki linkten" de).',
         'pinterest' => 'başlık aranan ifade + ürün; açıklama 2-3 cümle, anahtar kelimeler doğal.',
         'google' => 'yerel arama için: ürün, kullanım (isteme, söz, nişan), kişiye özel; "Satın al" düğmesi zaten var, link yazma.',
         'instagram' => 'ilk satır dikkat çeksin, 2-4 kısa paragraf, sonda "Sipariş için profildeki linke tıkla"; link yazma.',
         'facebook' => '2-3 kısa paragraf, sonda ürün linki.',
         'threads' => 'tek kısa paragraf, sohbet dili, sonda link.',
         'bluesky' => 'tek cümle + link.'][$k];
  }
  $sys = "Sen KY Home'un (kyhome.com.tr; söz, nişan ve isteme için kişiye özel çiçek, çikolata ve tepsi setleri) sosyal medya editörüsün. Türkçe yazarsın.\n"
    . "EN ÖNEMLİ KURAL: Yalnız aşağıda verilen ürün bilgisini kullan. Bilgide olmayan renk, adet, malzeme, ölçü, parça veya özellik UYDURMA. Müşteri gönderide ne okursa kutudan onu çıkarmalı.\n"
    . "Fiyat yazarsan yalnız verilen fiyatı aynen yaz. Emin olmadığın her şeyi 'uyarilar'a yaz.\n"
    . "Amaç: ürünün aramalarda (Google, YouTube, Pinterest) bulunması ve siteye ziyaret. Anahtar kelimeleri (ör. isteme çiçeği, söz çikolatası, nişan tepsisi, kişiye özel) doğal kullan, art arda yığma. Emojiyi az kullan (en çok 2).\n"
    . "Video yazıları: videonun karelerinin altına çıkacak 2-4 çok kısa yazı (en çok 6 kelime), ilki dikkat çekici, ürünü anlatan; adet/renk yalnız bilgide varsa.\n\n"
    . "=== AHMET'İN KURALLARI ===\n" . sm_kurallar() . "\nYasak ifadeler: " . implode(', ', sm_yasaklar());
  $girdi = "ÜRÜN BİLGİSİ (ikas'tan):\nAd: {$u['ad']}\nKategoriler: " . implode(', ', $u['kategoriler']) . "\nFiyat: " . $tl($u['fiyat'])
    . ($u['indirimli'] ? "\nİndirimli fiyat: " . $tl($u['indirimli']) : '') . "\nLink: {$u['link']}\nAçıklama: {$u['aciklama']}"
    . (trim((string)($p['ek']['renkler'] ?? '')) !== '' ? "\nRenkler (Ahmet fotoğrafa bakıp onayladı; yalnız bunları kullan): " . $p['ek']['renkler'] : "\nRenkler: belirtilmedi — renk YAZMA.")
    . "\n\nPLATFORMLAR:\n" . implode("\n", $plTanim);
  if ($not !== '') {
    $mevcut = [];
    foreach ($p['gonderiler'] as $g) if (in_array($g['platform'], $hedef, true)) $mevcut[$g['platform']] = ['baslik' => $g['baslik'], 'metin' => $g['metin'], 'etiketler' => $g['etiketler']];
    $girdi .= "\n\n=== MEVCUT METİNLER (Ahmet'in düzeltmeleri dahil; bunları temel al) ===\n" . json_encode(['platformlar' => $mevcut, 'video_yazilari' => $p['ek']['video_yazilari'] ?? []], JSON_UNESCAPED_UNICODE)
      . "\n\n=== AHMET'İN DÜZELTME İSTEĞİ ===\n" . mb_substr($not, 0, 1000) . "\nYalnız istenen değişikliği yap; gerisini aynen koru.";
  }
  $str = ['type' => 'string']; $ozel = [];
  foreach ($hedef as $k) $ozel[$k] = ['type' => 'object', 'additionalProperties' => false, 'required' => ['baslik', 'metin', 'etiketler'], 'properties' => ['baslik' => $str, 'metin' => $str, 'etiketler' => ['type' => 'array', 'items' => $str]]];
  $sema = ['type' => 'object', 'additionalProperties' => false, 'required' => ['platformlar', 'video_yazilari', 'uyarilar'], 'properties' => [
    'platformlar' => ['type' => 'object', 'additionalProperties' => false, 'required' => $hedef, 'properties' => $ozel],
    'video_yazilari' => ['type' => 'array', 'items' => $str], 'uyarilar' => ['type' => 'array', 'items' => $str]]];
  $model = (string)sm_ayar('ai_model', 'gpt-5-mini');
  $yuk = ['model' => $model, 'instructions' => $sys, 'input' => [['role' => 'user', 'content' => [['type' => 'input_text', 'text' => $girdi]]]], 'store' => false, 'max_output_tokens' => 8000,
          'text' => ['format' => ['type' => 'json_schema', 'name' => 'sosyal', 'strict' => true, 'schema' => $sema]]];
  $t0 = microtime(true);
  $log = static function (string $d, string $h = '', int $n = 0) use ($pdo, $prov, $model, $t0) {
    try { $pdo->prepare('INSERT INTO ai_logs (task_key,provider_slug,model_name,module,status,error_message,output_chars,response_ms) VALUES (?,?,?,?,?,?,?,?)')
      ->execute(['sosyal_metin', $prov['slug'], $model, 'sosyal', $d, mb_substr($h, 0, 500), $n, (int)((microtime(true) - $t0) * 1000)]); } catch (Throwable $e) {}
  };
  @set_time_limit(200);
  try { $j = ai_http_json(rtrim($prov['base_url'] ?: 'https://api.openai.com', '/') . '/v1/responses', ['Content-Type: application/json', 'Authorization: Bearer ' . $key], $yuk, 180); }
  catch (Throwable $e) { $log('error', $e->getMessage()); throw new RuntimeException('AI hatası: ' . mb_substr($e->getMessage(), 0, 200)); }
  $txt = $j['output_text'] ?? null;
  if (!$txt) foreach ($j['output'] ?? [] as $o) foreach ($o['content'] ?? [] as $c) if (($c['type'] ?? '') === 'output_text') $txt = $c['text'];
  $r = json_decode((string)$txt, true);
  if (!is_array($r)) { $log('error', 'yanıt okunamadı'); throw new RuntimeException('AI yanıtı okunamadı, tekrar deneyin'); }
  $log('ok', '', strlen((string)$txt));
  $up = $pdo->prepare("UPDATE sosyal_gonderi SET baslik = ?, metin = ?, etiketler = ?, durum = IF(durum IN ('taslak','hata','hazir'), 'hazir', durum) WHERE paket_id = ? AND platform = ? AND durum NOT IN ('yayinlandi','elle')");
  foreach ($hedef as $k) {
    $x = (array)($r['platformlar'][$k] ?? []); $lim = SM_PLATFORMLAR[$k];
    $et = array_slice(array_values(array_filter(array_map(static fn($e) => mb_strtolower(trim(ltrim((string)$e, '#')), 'UTF-8'), (array)($x['etiketler'] ?? [])))), 0, max(0, $lim['etiket']));
    $up->execute([$lim['baslik'] ? mb_substr(trim((string)($x['baslik'] ?? '')), 0, 255) : null, trim((string)($x['metin'] ?? '')), json_encode($et, JSON_UNESCAPED_UNICODE), $id, $k]);
  }
  $ek = $p['ek'];
  $vy = array_slice(array_map(static fn($s) => mb_substr(trim((string)$s), 0, 60), (array)($r['video_yazilari'] ?? [])), 0, 4);
  $videoDegisti = $tek === null && $vy && $vy !== ($ek['video_yazilari'] ?? []);
  if ($tek === null) $ek['video_yazilari'] = $vy;
  $ek['uyarilar'] = array_slice(array_map(static fn($s) => mb_substr((string)$s, 0, 300), (array)($r['uyarilar'] ?? [])), 0, 10);
  $ek['ai'] = ['model' => $model, 'zaman' => date('Y-m-d H:i'), 'kullanim' => $j['usage'] ?? null];
  if ($not !== '') $ek['duzeltmeler'] = array_slice(array_merge($ek['duzeltmeler'] ?? [], [date('d.m H:i') . ' — ' . mb_substr($not, 0, 300)]), -10);
  $pdo->prepare('UPDATE sosyal_paket SET ek = ? WHERE id = ?')->execute([json_encode($ek, JSON_UNESCAPED_UNICODE), $id]);
  if ($videoDegisti) { try { sm_video_yenile($pdo, $id); } catch (Throwable $e) { error_log('sosyal video yenile: ' . $e->getMessage()); } }
  sm_kontrol_hepsi($pdo, $id);
  return sm_paket($pdo, $id);
}
/** Video yazilari degisince videoyu yeniden uretir (fotograflar zaten indirilmis). */
function sm_video_yenile(PDO $pdo, int $id): void {
  $p = sm_paket($pdo, $id); $dir = sm_dizin((string)$id);
  $kaynak = array_map(static fn($f) => $dir . '/kaynak/' . $f, (array)($p['medya']['kaynak'] ?? []));
  if (!$kaynak) return;
  $m = $p['medya']; $m['video'] = sm_video($dir, $kaynak, $p['urun'], (array)($p['ek']['video_yazilari'] ?? []));
  $pdo->prepare('UPDATE sosyal_paket SET medya = ? WHERE id = ?')->execute([json_encode($m, JSON_UNESCAPED_UNICODE), $id]);
}

/* ---------- kurallar (her kayitta calisir) ---------- */

function sm_kucuk(string $s): string { return mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], $s), 'UTF-8'); }
/** @return array<int,array{tur:string,mesaj:string}> tur: hata (yayin engellenir) | uyari */
function sm_kontrol(array $g, array $u): array {
  $o = []; $k = $g['platform']; $lim = SM_PLATFORMLAR[$k] ?? null; if (!$lim) return $o;
  $metin = (string)($g['metin'] ?? ''); $baslik = (string)($g['baslik'] ?? ''); $et = is_array($g['etiketler']) ? $g['etiketler'] : (json_decode((string)$g['etiketler'], true) ?: []);
  $hepsi = sm_kucuk($baslik . "\n" . $metin . "\n" . implode(' ', $et));
  if (trim($metin) === '') return [['tur' => 'hata', 'mesaj' => 'Metin yok']];
  // renk: urun bilgisinde gecmeyen renk
  $bilgi = sm_kucuk($u['ad'] . ' ' . $u['aciklama'] . ' ' . ($u['renkler'] ?? ''));
  foreach (SM_RENKLER as $r) {
    $re = '/(?<![\p{L}])' . preg_quote($r, '/') . (mb_strlen($r) <= 4 ? '(?![\p{L}])' : '') . '/u'; // kisa renkler (mor, gri) baska kelimenin basi olmasin
    if (preg_match($re, $hepsi) && !preg_match('/(?<![\p{L}])' . preg_quote($r, '/') . '/u', $bilgi))
      $o[] = ['tur' => 'hata', 'mesaj' => "Ürün bilgisinde olmayan renk: \"$r\" — ürünle aynı mı?"];
  }
  // fiyat: yazilan her tutar guncel fiyat/indirimli fiyat olmali
  if (preg_match_all('/(\d{1,3}(?:[.\s]\d{3})+|\d{3,6})(?:[.,]\d{1,2})?\s*(?:tl|₺|lira)/u', $hepsi, $m)) {
    $gecerli = array_filter([(int)round((float)$u['fiyat']), (int)round((float)$u['indirimli'])]);
    foreach ($m[1] as $t) { $n = (int)preg_replace('/\D/', '', $t); if (!in_array($n, $gecerli, true)) $o[] = ['tur' => 'hata', 'mesaj' => "Fiyat ikas'takiyle aynı değil: $t TL (ikas: " . implode(' / ', array_map(static fn($x) => number_format($x, 0, ',', '.'), $gecerli)) . ')']; }
  }
  foreach (sm_yasaklar() as $y) if ($y !== '' && str_contains($hepsi, sm_kucuk($y))) $o[] = ['tur' => 'uyari', 'mesaj' => "Yasak ifade: \"$y\""];
  if ($lim['baslik'] && mb_strlen($baslik) > $lim['baslik']) $o[] = ['tur' => 'hata', 'mesaj' => "Başlık çok uzun (" . mb_strlen($baslik) . "/{$lim['baslik']})"];
  if ($lim['baslik'] && trim($baslik) === '') $o[] = ['tur' => 'hata', 'mesaj' => 'Başlık yok'];
  $tam = mb_strlen($metin . ($et ? "\n\n" . implode(' ', array_map(static fn($e) => '#' . $e, $et)) : ''));
  if ($tam > $lim['metin']) $o[] = ['tur' => 'hata', 'mesaj' => "Metin çok uzun ($tam/{$lim['metin']})"];
  if ($lim['link'] && trim((string)($g['link'] ?? '')) === '' && !str_contains($metin, 'http')) $o[] = ['tur' => 'uyari', 'mesaj' => 'Ürün linki yok'];
  if (!($u['aktif'] ?? true)) $o[] = ['tur' => 'hata', 'mesaj' => 'Ürün ikas\'ta satışa kapalı'];
  return $o;
}
function sm_kontrol_hepsi(PDO $pdo, int $id): void {
  $p = sm_paket($pdo, $id); $st = $pdo->prepare('UPDATE sosyal_gonderi SET kontrol = ? WHERE id = ?');
  $u = $p['urun'] + ['renkler' => (string)($p['ek']['renkler'] ?? '')];
  foreach ($p['gonderiler'] as $g) $st->execute([json_encode(sm_kontrol($g, $u), JSON_UNESCAPED_UNICODE), $g['id']]);
}
/** Paylasima hazir metin: metin + etiketler (#). */
function sm_tam_metin(array $g): string {
  $et = is_array($g['etiketler']) ? $g['etiketler'] : (json_decode((string)$g['etiketler'], true) ?: []);
  return rtrim((string)$g['metin']) . ($et ? "\n\n" . implode(' ', array_map(static fn($e) => '#' . $e, $et)) : '');
}

function sm_gonderi_kaydet(PDO $pdo, int $gid, array $d): array {
  $st = $pdo->prepare('SELECT * FROM sosyal_gonderi WHERE id = ?'); $st->execute([$gid]); $g = $st->fetch(PDO::FETCH_ASSOC);
  if (!$g) throw new RuntimeException('gönderi bulunamadı');
  if ($g['durum'] === 'yayinlandi') throw new RuntimeException('yayınlanmış gönderi değiştirilemez');
  $et = array_slice(array_values(array_filter(array_map(static fn($e) => mb_strtolower(trim(ltrim($e, '#')), 'UTF-8'), preg_split('/[\s,]+/u', (string)($d['etiketler'] ?? ''))))), 0, 30);
  $link = trim((string)($d['link'] ?? ''));
  if ($link !== '' && !preg_match('#^https://#', $link)) throw new RuntimeException('link https:// ile başlamalı');
  $metin = trim((string)($d['metin'] ?? ''));
  $pdo->prepare("UPDATE sosyal_gonderi SET baslik = ?, metin = ?, etiketler = ?, link = ?, durum = IF(durum IN ('taslak','hazir'), IF(? = '', 'taslak', 'hazir'), durum) WHERE id = ?")
      ->execute([mb_substr(trim((string)($d['baslik'] ?? '')), 0, 255) ?: null, $metin, json_encode($et, JSON_UNESCAPED_UNICODE), $link ?: null, $metin, $gid]);
  sm_kontrol_hepsi($pdo, (int)$g['paket_id']);
  return sm_paket($pdo, (int)$g['paket_id']);
}
/** Durum: elle (paylastim), atlandi, hazir (geri al), onayli (otomatik sira; kurallarda hata varsa olmaz). */
function sm_gonderi_durum(PDO $pdo, int $gid, string $durum, ?string $zaman = null, string $disUrl = ''): array {
  $st = $pdo->prepare('SELECT * FROM sosyal_gonderi WHERE id = ?'); $st->execute([$gid]); $g = $st->fetch(PDO::FETCH_ASSOC);
  if (!$g) throw new RuntimeException('gönderi bulunamadı');
  if ($g['durum'] === 'yayinlandi') throw new RuntimeException('yayınlanmış gönderi');
  if (!in_array($durum, ['elle', 'atlandi', 'hazir', 'onayli'], true)) throw new RuntimeException('geçersiz durum');
  if ($durum === 'onayli') {
    if (!(SM_PLATFORMLAR[$g['platform']]['oto'] ?? false)) throw new RuntimeException('Bu platforma otomatik gönderim yok (kopyala ve paylaş)');
    foreach (json_decode((string)$g['kontrol'], true) ?: [] as $k) if ($k['tur'] === 'hata') throw new RuntimeException('Önce kural hatalarını düzeltin: ' . $k['mesaj']);
  }
  if ($durum === 'hazir' && trim((string)$g['metin']) === '') $durum = 'taslak';
  $z = null;
  if ($durum === 'onayli') { $t = $zaman ? strtotime($zaman) : time(); if (!$t) throw new RuntimeException('geçersiz zaman'); $z = date('Y-m-d H:i:00', max($t, time())); }
  if ($disUrl !== '' && !preg_match('#^https://#', $disUrl)) $disUrl = '';
  $pdo->prepare('UPDATE sosyal_gonderi SET durum = ?, zaman = ?, dis_url = COALESCE(NULLIF(?, \'\'), dis_url), paylasim = IF(? = \'elle\', NOW(), paylasim) WHERE id = ?')
      ->execute([$durum, $z, $disUrl, $durum, $gid]);
  return sm_paket($pdo, (int)$g['paket_id']);
}

/** Elle ekleme listesi: ikas urunleri + son paylasim. */
function sm_urun_ara(PDO $pdo, string $q): array {
  $w = 'u.aktif = 1'; $a = [];
  if ($q !== '') { $w .= ' AND (u.ad LIKE ? OR u.sku LIKE ?)'; $a = ['%' . $q . '%', '%' . $q . '%']; }
  $st = $pdo->prepare("SELECT u.id, u.ad, u.sku, u.gorsel_url, (SELECT MAX(p.olusturma) FROM sosyal_paket p WHERE p.urun_id = u.id) AS son_paket,
      (SELECT p.id FROM sosyal_paket p WHERE p.urun_id = u.id AND p.durum <> 'arsiv' ORDER BY p.id DESC LIMIT 1) AS paket_id
    FROM ikas_urun u WHERE $w ORDER BY son_paket IS NOT NULL, son_paket, u.ad LIMIT 60");
  $st->execute($a); return $st->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Zamanlanmis isler (cron: bin/sosyal-isle.php; panelde "Yeni ürünleri tara"):
 * 1) yeni urun -> paket (ayar oto_yeni), 2) hazirlanmamis paketler, 3) ayar ai_oto ise metinler, 4) yayin (Asama 3; yalniz canlida).
 */
function sm_isle(PDO $pdo, bool $tara = true, int $enCok = 3): array {
  $r = ['yeni' => 0, 'hazirlanan' => 0, 'metin' => 0, 'hata' => []];
  if ($tara && sm_ayar('oto_yeni', '1') === '1') {
    foreach (sm_yeni_urunler() as $uid) { sm_paket_ac($pdo, $uid, 'yeni'); $r['yeni']++; }
  }
  $ids = $pdo->query("SELECT id FROM sosyal_paket WHERE durum = 'hazirlaniyor' ORDER BY id LIMIT " . max(1, $enCok))->fetchAll(PDO::FETCH_COLUMN);
  foreach ($ids as $id) {
    try { sm_paket_hazirla($pdo, (int)$id); $r['hazirlanan']++;
      if (sm_ayar('ai_oto', '0') === '1') { sm_metin_yaz($pdo, (int)$id); $r['metin']++; }
    } catch (Throwable $e) { $r['hata'][] = "#$id " . $e->getMessage(); }
  }
  return $r;
}
