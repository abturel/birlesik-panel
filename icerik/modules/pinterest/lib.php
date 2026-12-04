<?php
/* KY Home OS — Pinterest Otomasyon Modülü — Çekirdek Kütüphane
   Şifreleme için app/ai_engine.php içindeki ai_encrypt()/ai_decrypt() (APP_SECRET tabanlı) yeniden kullanılır. */
require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/ai_engine.php';

const PNT_API_BASE = 'https://api.pinterest.com/v5';
const PNT_OAUTH_AUTHORIZE = 'https://www.pinterest.com/oauth/';
const PNT_OAUTH_TOKEN = 'https://api.pinterest.com/v5/oauth/token';

/* ---------- Ayarlar ---------- */
function pnt_settings(): array {
  $pdo = db();
  $pdo->exec("INSERT IGNORE INTO pinterest_settings (id) VALUES (1)");
  $row = $pdo->query("SELECT * FROM pinterest_settings WHERE id=1")->fetch();
  return $row ?: [];
}
function pnt_save_settings(array $data): void {
  $allowed = ['sitemap_url','exclude_url_pattern','board_id','board_title','daily_min','daily_max',
              'post_hour_start','post_hour_end','designed_image_enabled','min_repin_days','notify_email','client_id'];
  $sets = []; $vals = [];
  foreach ($allowed as $k) {
    if (array_key_exists($k, $data)) { $sets[] = "$k=?"; $vals[] = $data[$k]; }
  }
  if (isset($data['client_secret']) && $data['client_secret'] !== '') {
    $sets[] = 'client_secret_enc=?'; $vals[] = ai_encrypt($data['client_secret']);
  }
  if (!$sets) return;
  $vals[] = 1;
  db()->prepare('UPDATE pinterest_settings SET '.implode(',', $sets).' WHERE id=?')->execute($vals);
}

/* ---------- HTTP yardımcıları ---------- */
function pnt_http_get(string $url, array $headers = [], int $timeout = 25): array {
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5,
    CURLOPT_TIMEOUT => $timeout, CURLOPT_ENCODING => '', // gzip/deflate otomatik aç
    CURLOPT_HTTPHEADER => array_merge(['User-Agent: KYHomeOS-PinterestBot/1.0'], $headers),
    CURLOPT_SSL_VERIFYPEER => true,
  ]);
  $body = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
  if ($body === false) throw new Exception("HTTP GET hatası ($url): $err");
  return ['code' => $code, 'body' => $body];
}

/* ---------- Sitemap okuma ---------- */
/** sitemap.xml (veya sitemapindex) içinden <loc> linklerini döndürür. İç içe index'leri de takip eder. */
function pnt_fetch_sitemap_urls(string $sitemapUrl, int $depth = 0): array {
  if ($depth > 3) return []; // sonsuz döngüye karşı emniyet
  $res = pnt_http_get($sitemapUrl);
  if ($res['code'] < 200 || $res['code'] >= 300) throw new Exception("Sitemap alınamadı, HTTP {$res['code']}: $sitemapUrl");
  $xmlStr = $res['body'];
  libxml_use_internal_errors(true);
  $xml = simplexml_load_string($xmlStr);
  if ($xml === false) throw new Exception("Sitemap XML olarak ayrıştırılamadı: $sitemapUrl");
  $urls = [];
  if (isset($xml->sitemap)) { // sitemapindex — alt sitemap'leri gez
    foreach ($xml->sitemap as $s) {
      $loc = trim((string)$s->loc);
      if ($loc) { try { $urls = array_merge($urls, pnt_fetch_sitemap_urls($loc, $depth + 1)); } catch (Throwable $e) {} }
    }
  }
  if (isset($xml->url)) {
    foreach ($xml->url as $u) {
      $loc = trim((string)$u->loc);
      if ($loc) $urls[] = $loc;
    }
  }
  return array_values(array_unique($urls));
}

/** Ayarlardaki exclude_url_pattern'e göre ürün olmayan linkleri (blog, kategori, sayfa vb.) eler. */
function pnt_filter_product_urls(array $urls, string $excludePattern = ''): array {
  if (!$excludePattern) return $urls;
  return array_values(array_filter($urls, function($u) use ($excludePattern) {
    return !@preg_match('~'.$excludePattern.'~i', $u);
  }));
}

/* ---------- Ürün sayfasından Open Graph verisi çekme ---------- */
function pnt_fetch_og(string $url): array {
  $res = pnt_http_get($url);
  if ($res['code'] < 200 || $res['code'] >= 300) throw new Exception("Ürün sayfası alınamadı, HTTP {$res['code']}: $url");
  $html = $res['body'];
  $get = function(string $prop) use ($html) {
    if (preg_match('~<meta[^>]+property=["\']'.preg_quote($prop, '~').'["\'][^>]+content=["\']([^"\']*)["\']~i', $html, $m)) return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    if (preg_match('~<meta[^>]+content=["\']([^"\']*)["\'][^>]+property=["\']'.preg_quote($prop, '~').'["\']~i', $html, $m)) return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    return '';
  };
  $title = $get('og:title');
  $image = $get('og:image');
  $desc  = $get('og:description');
  if (!$title && preg_match('~<title>([^<]*)</title>~i', $html, $m)) $title = trim(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'));
  if (!$title || !$image) throw new Exception("Ürün sayfasında og:title/og:image bulunamadı: $url");
  return ['title' => $title, 'image' => $image, 'description' => $desc];
}

/* ---------- AI ile pin metni üretimi ---------- */
/** $product: ['title'=>,'description'=>,'url'=>] — döner: ['title'=>,'description'=>,'keywords'=>] */
function pnt_generate_copy(array $product, array $previousVariations = []): array {
  $vars = [
    'title' => $product['title'] ?? '',
    'description' => $product['description'] ?? '',
    'url' => $product['url'] ?? '',
    'previous_variations' => $previousVariations ? implode(' | ', array_slice($previousVariations, -5)) : 'yok',
  ];
  $res = ai_run_task('pinterest_pin', $vars, 'pinterest');
  $out = trim($res['output']);
  // AI bazen ```json ... ``` içine sarabiliyor; temizle.
  $out = preg_replace('~^```(json)?|```$~m', '', $out);
  $json = json_decode(trim($out), true);
  if (!is_array($json) || empty($json['title'])) {
    // JSON parse edilemezse en azından başlığı ürün başlığından türet, açıklamayı ham çıktı yap
    return ['title' => mb_substr($product['title'] ?? 'KY Home', 0, 90), 'description' => mb_substr($out, 0, 350), 'keywords' => ''];
  }
  return [
    'title' => mb_substr($json['title'], 0, 100),
    'description' => mb_substr($json['description'] ?? '', 0, 500),
    'keywords' => mb_substr($json['keywords'] ?? '', 0, 400),
  ];
}

/* ---------- Pinterest OAuth ---------- */
function pnt_redirect_uri(): string {
  $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
  $host = $_SERVER['HTTP_HOST'] ?? '';
  return $scheme.'://'.$host.'/modules/pinterest/api.php?action=oauth_callback';
}

function pnt_authorize_url(): string {
  $s = pnt_settings();
  if (empty($s['client_id'])) throw new Exception('Önce Client ID / Client Secret gir.');
  $state = bin2hex(random_bytes(16));
  db()->prepare('UPDATE pinterest_settings SET oauth_state=? WHERE id=1')->execute([$state]);
  $params = [
    'client_id' => $s['client_id'],
    'redirect_uri' => pnt_redirect_uri(),
    'response_type' => 'code',
    'scope' => 'boards:read,pins:read,pins:write',
    'state' => $state,
  ];
  return PNT_OAUTH_AUTHORIZE.'?'.http_build_query($params);
}

function pnt_oauth_exchange_code(string $code, string $state): void {
  if (ky_gelistirme()) throw new Exception('Geliştirme kopyası: Pinterest bağlantısı kapalı.');
  $s = pnt_settings();
  if (!$s['oauth_state'] || $state !== $s['oauth_state']) throw new Exception('OAuth state uyuşmuyor, güvenlik nedeniyle işlem durduruldu. Tekrar dene.');
  $secret = ai_decrypt($s['client_secret_enc'] ?? '');
  if (!$secret) throw new Exception('Client Secret tanımlı değil.');
  $ch = curl_init(PNT_OAUTH_TOKEN);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded', 'Authorization: Basic '.base64_encode($s['client_id'].':'.$secret)],
    CURLOPT_POSTFIELDS => http_build_query(['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => pnt_redirect_uri()]),
    CURLOPT_TIMEOUT => 25,
  ]);
  $body = curl_exec($ch); $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  $j = json_decode($body, true);
  if ($httpCode < 200 || $httpCode >= 300 || empty($j['access_token'])) throw new Exception('Pinterest token alınamadı: '.substr($body ?: '', 0, 400));
  $expiresAt = date('Y-m-d H:i:s', time() + (int)($j['expires_in'] ?? 3600) - 60);
  db()->prepare('UPDATE pinterest_settings SET access_token_enc=?, refresh_token_enc=?, token_expires_at=?, oauth_state=NULL, last_error=NULL WHERE id=1')
    ->execute([ai_encrypt($j['access_token']), ai_encrypt($j['refresh_token'] ?? ''), $expiresAt]);
}

function pnt_ensure_token(): string {
  // Gelistirme kopyasi Pinterest'e hic baglanmaz (token yenilemesi canlinin token'ini da gecersiz kilabilir).
  if (ky_gelistirme()) throw new Exception('Geliştirme kopyası: Pinterest bağlantısı kapalı.');
  $s = pnt_settings();
  $token = ai_decrypt($s['access_token_enc'] ?? '');
  if (!$token) throw new Exception('Pinterest hesabı bağlı değil. Ayarlar\'dan bağlan.');
  $expires = $s['token_expires_at'] ? strtotime($s['token_expires_at']) : 0;
  if ($expires && $expires > time()) return $token;
  // süresi dolmuş / dolmak üzere — refresh dene
  $refresh = ai_decrypt($s['refresh_token_enc'] ?? '');
  $secret = ai_decrypt($s['client_secret_enc'] ?? '');
  if (!$refresh || !$secret) throw new Exception('Pinterest token süresi dolmuş ve yenileme bilgisi eksik. Yeniden bağlanman gerekiyor.');
  $ch = curl_init(PNT_OAUTH_TOKEN);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded', 'Authorization: Basic '.base64_encode($s['client_id'].':'.$secret)],
    CURLOPT_POSTFIELDS => http_build_query(['grant_type' => 'refresh_token', 'refresh_token' => $refresh]),
    CURLOPT_TIMEOUT => 25,
  ]);
  $body = curl_exec($ch); $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  $j = json_decode($body, true);
  if ($httpCode < 200 || $httpCode >= 300 || empty($j['access_token'])) {
    db()->prepare('UPDATE pinterest_settings SET last_error=? WHERE id=1')->execute(['Token yenilenemedi: '.substr($body ?: '', 0, 300)]);
    pnt_notify_error('Pinterest token yenileme başarısız oldu. Panelden yeniden bağlanman gerekiyor.');
    throw new Exception('Pinterest token yenilenemedi, yeniden bağlanman gerekiyor.');
  }
  $expiresAt = date('Y-m-d H:i:s', time() + (int)($j['expires_in'] ?? 3600) - 60);
  db()->prepare('UPDATE pinterest_settings SET access_token_enc=?, refresh_token_enc=?, token_expires_at=? WHERE id=1')
    ->execute([ai_encrypt($j['access_token']), ai_encrypt($j['refresh_token'] ?? $refresh), $expiresAt]);
  return $j['access_token'];
}

function pnt_api(string $method, string $path, ?array $body = null): array {
  $token = pnt_ensure_token();
  $ch = curl_init(PNT_API_BASE.$path);
  $opts = [
    CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 40,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer '.$token, 'Content-Type: application/json'],
  ];
  if ($method !== 'GET') { $opts[CURLOPT_CUSTOMREQUEST] = $method; if ($body !== null) $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
  curl_setopt_array($ch, $opts);
  $respBody = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
  if ($respBody === false) throw new Exception('Pinterest API bağlantı hatası: '.$err);
  $json = json_decode($respBody, true);
  if ($code < 200 || $code >= 300) throw new Exception('Pinterest API HTTP '.$code.': '.substr($respBody, 0, 400));
  return is_array($json) ? $json : [];
}

function pnt_list_boards(): array {
  $j = pnt_api('GET', '/boards?page_size=100');
  return $j['items'] ?? [];
}

/** $pin: ['title','description','image_url','board_id','link'] — döner: pinterest_pin_id */
function pnt_create_pin(array $pin): string {
  if (ky_gelistirme()) throw new Exception('Geliştirme kopyası: Pinterest gönderimi kapalı.');
  $payload = [
    'board_id' => $pin['board_id'],
    'title' => $pin['title'],
    'description' => $pin['description'],
    'link' => $pin['link'],
    'media_source' => ['source_type' => 'image_url', 'url' => $pin['image_url']],
  ];
  $j = pnt_api('POST', '/pins', $payload);
  if (empty($j['id'])) throw new Exception('Pinterest pin oluşturuldu ama ID dönmedi: '.json_encode($j, JSON_UNESCAPED_UNICODE));
  return (string)$j['id'];
}

/* ---------- Basit e-posta bildirimi (token/hata durumunda) ---------- */
function pnt_notify_error(string $message): void {
  if (ky_gelistirme()) return; // gelistirme kopyasi e-posta gondermez
  try {
    $s = pnt_settings();
    $to = $s['notify_email'] ?: 'destek@kyhome.com.tr';
    $subject = '[KY Home OS] Pinterest Otomasyonu — Dikkat Gerekiyor';
    $body = "Pinterest otomasyon modülünde bir sorun oluştu:\n\n$message\n\nPanel: (KY Home OS) > Pinterest Otomasyonu ekranından kontrol et.";
    $headers = "Content-Type: text/plain; charset=UTF-8\r\nFrom: KY Home OS <destek@kyhome.com.tr>\r\n";
    @mail($to, $subject, $body, $headers);
  } catch (Throwable $e) { /* bildirim gönderilemese bile ana akış durmasın */ }
}

/* ---------- Günlük taslak üretimi (cron ve panelden "Şimdi Üret" tarafından ortak kullanılır) ---------- */
function pnt_run_generate(bool $force = false): array {
  $log = [];
  $add = function(string $m) use (&$log) { $log[] = date('H:i:s').' '.$m; };
  $pdo = db();
  $settings = pnt_settings();
  $today = date('Y-m-d');

  if (!$force && $settings['last_generate_date'] === $today) {
    $add("Bugün ($today) için taslaklar zaten üretilmiş.");
    return $log;
  }
  if (empty($settings['sitemap_url'])) throw new Exception('Ayarlarda sitemap adresi tanımlı değil.');
  if (empty($settings['board_id'])) throw new Exception('Ayarlarda pano (board) seçilmemiş — önce Pinterest\'e bağlanıp pano seç.');

  $add('Sitemap okunuyor: '.$settings['sitemap_url']);
  $urls = pnt_fetch_sitemap_urls($settings['sitemap_url']);
  $urls = pnt_filter_product_urls($urls, $settings['exclude_url_pattern'] ?? '');
  $add(count($urls).' aday link bulundu.');
  if (!$urls) throw new Exception('Sitemap\'ten hiç link çıkmadı — "elenecek link kalıbı" ayarı çok geniş olabilir.');

  $insStmt = $pdo->prepare('INSERT IGNORE INTO pinterest_products (product_url) VALUES (?)');
  foreach ($urls as $u) { $insStmt->execute([$u]); }

  $minDays = (int)($settings['min_repin_days'] ?: 21);
  $cand = $pdo->prepare(
    "SELECT * FROM pinterest_products
     WHERE product_url IN (".implode(',', array_fill(0, count($urls), '?')).")
       AND (last_pinned_at IS NULL OR last_pinned_at < DATE_SUB(NOW(), INTERVAL ? DAY))
     ORDER BY last_pinned_at IS NOT NULL, last_pinned_at ASC, id ASC
     LIMIT 40"
  );
  $cand->execute(array_merge($urls, [$minDays]));
  $candidates = $cand->fetchAll();
  if (!$candidates) throw new Exception('Uygun aday ürün bulunamadı (hepsi yakın zamanda pinlenmiş olabilir).');

  $count = random_int((int)$settings['daily_min'], max((int)$settings['daily_min'], (int)$settings['daily_max']));
  $count = min($count, count($candidates));
  $add("Bugün için $count pin üretilecek.");

  $hStart = max(0, min(23, (int)$settings['post_hour_start']));
  $hEnd = max($hStart + 1, min(24, (int)$settings['post_hour_end']));
  $windowMinutes = ($hEnd - $hStart) * 60;
  $slot = intdiv($windowMinutes, max(1, $count));

  $picked = array_slice($candidates, 0, $count);
  $done = 0;
  foreach ($picked as $i => $prod) {
    try {
      $add('İşleniyor: '.$prod['product_url']);
      if (empty($prod['title']) || empty($prod['image_url'])) {
        $og = pnt_fetch_og($prod['product_url']);
        $pdo->prepare('UPDATE pinterest_products SET title=?, image_url=?, description=? WHERE id=?')
          ->execute([$og['title'], $og['image'], $og['description'], $prod['id']]);
        $prod['title'] = $og['title']; $prod['image_url'] = $og['image']; $prod['description'] = $og['description'];
      }
      $prevStmt = $pdo->prepare('SELECT title FROM pinterest_pins WHERE product_id=? ORDER BY id DESC LIMIT 5');
      $prevStmt->execute([$prod['id']]);
      $previous = array_column($prevStmt->fetchAll(), 'title');

      $copy = pnt_generate_copy(['title' => $prod['title'], 'description' => $prod['description'], 'url' => $prod['product_url']], $previous);
      $imageUrl = $prod['image_url'];
      $isDesigned = 0; // TODO: designed_image_enabled açıkken AI görsel üretimi buraya bağlanacak

      $minutesInto = $i * $slot + random_int(0, max(1, $slot - 1));
      $schedTime = $today.' '.sprintf('%02d:%02d:00', $hStart + intdiv($minutesInto, 60), $minutesInto % 60);

      $pdo->prepare('INSERT INTO pinterest_pins (product_id,title,description,keywords,image_url,is_designed,board_id,status,scheduled_at) VALUES (?,?,?,?,?,?,?,?,?)')
        ->execute([$prod['id'], $copy['title'], $copy['description'], $copy['keywords'], $imageUrl, $isDesigned, $settings['board_id'], 'taslak', $schedTime]);
      $done++;
      $add('  → taslak oluşturuldu, planlanan saat: '.$schedTime);
    } catch (Throwable $e) {
      $add('  ! HATA (bu ürün atlandı): '.$e->getMessage());
    }
  }
  $pdo->prepare('UPDATE pinterest_settings SET last_generate_date=?, last_error=NULL WHERE id=1')->execute([$today]);
  $add("Bitti. $done taslak oluşturuldu.");
  return $log;
}

/* ---------- Zamanı gelen onaylı pinleri yayınlama (cron ve panelden "Şimdi Yayınla" tarafından ortak kullanılır) ---------- */
function pnt_run_publish(): array {
  $log = [];
  $add = function(string $m) use (&$log) { $log[] = date('H:i:s').' '.$m; };
  if (ky_gelistirme()) { $add('Geliştirme kopyası: Pinterest yayınlama kapalı, hiçbir pin gönderilmedi.'); return $log; }
  $pdo = db();
  $due = $pdo->query(
    "SELECT * FROM pinterest_pins WHERE status='onaylandı' AND scheduled_at <= NOW() AND published_at IS NULL ORDER BY scheduled_at ASC LIMIT 20"
  )->fetchAll();
  if (!$due) { $add('Yayınlanacak pin yok.'); return $log; }
  $add(count($due).' pin yayınlanacak.');
  $prodStmt = $pdo->prepare('SELECT product_url FROM pinterest_products WHERE id=?');
  $authFailCount = 0;
  foreach ($due as $pin) {
    try {
      $prodStmt->execute([$pin['product_id']]);
      $prodUrl = $prodStmt->fetchColumn();
      if (!$prodUrl) throw new Exception('Ürün kaydı bulunamadı (silinmiş olabilir).');
      $pid = pnt_create_pin(['board_id' => $pin['board_id'], 'title' => $pin['title'], 'description' => $pin['description'], 'link' => $prodUrl, 'image_url' => $pin['image_url']]);
      $pdo->prepare("UPDATE pinterest_pins SET status='yayınlandı', published_at=NOW(), pinterest_pin_id=? WHERE id=?")->execute([$pid, $pin['id']]);
      $pdo->prepare('UPDATE pinterest_products SET pin_count=pin_count+1, last_pinned_at=NOW() WHERE id=?')->execute([$pin['product_id']]);
      $add("  ✓ Pin #{$pin['id']} yayınlandı → Pinterest ID: $pid");
    } catch (Throwable $e) {
      $msg = $e->getMessage();
      $pdo->prepare("UPDATE pinterest_pins SET status='hata', error_message=? WHERE id=?")->execute([$msg, $pin['id']]);
      $add("  ✗ Pin #{$pin['id']} hata: $msg");
      if (stripos($msg, 'token') !== false || stripos($msg, 'bağlı değil') !== false || stripos($msg, 'yeniden bağlan') !== false) $authFailCount++;
    }
  }
  if ($authFailCount > 0) pnt_notify_error("Pinterest yayınlama sırasında $authFailCount pin token/bağlantı hatası aldı. Panelden bağlantıyı kontrol et.");
  return $log;
}
