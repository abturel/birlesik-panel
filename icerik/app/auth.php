<?php
/**
 * Ortak cekirdek: tek oturum, tek giris, tek kullanici kaynagi (`kullanicilar` tablosu).
 * Hem icerik paneli hem atolye (siparis) modulu bunu kullanir.
 *
 * Oturum anahtarlari (atolye ile uyumlu): uid, kadi, ad, rol (admin|personel), yetkiler[].
 * Yonetim paneli (icerik) icin ky_logged_in/ky_user YALNIZ rol=admin iken yazilir.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

defined('SESSION_NAME') || define('SESSION_NAME', 'KYSESS');
defined('SESSION_LIFETIME') || define('SESSION_LIFETIME', 60 * 60 * 12);

function ky_https(): bool {
  return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
      || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function ky_session_start(): void {
  if (session_status() === PHP_SESSION_ACTIVE) return;
  ini_set('session.gc_maxlifetime', (string)SESSION_LIFETIME);
  ini_set('session.use_strict_mode', '1');
  ini_set('session.use_only_cookies', '1');
  session_name(SESSION_NAME);
  session_set_cookie_params([
    'lifetime' => SESSION_LIFETIME,
    'path'     => '/',
    'secure'   => ky_https(),
    'httponly' => true,
    'samesite' => 'Lax',
  ]);
  session_start();
}
ky_session_start();

/* Oturumdaki kullaniciyi en cok 60 sn'de bir DB'den tazele (aktif, rol, yetkiler); pasifse oturumu kapat. */
function ky_refresh_user(): void {
  if (empty($_SESSION['uid'])) return;
  $now = time();
  if ($now - (int)($_SESSION['_ky_chk'] ?? 0) < 60) return;
  try {
    $st = db()->prepare('SELECT kullanici_adi, ad_soyad, rol, yetkiler, aktif FROM kullanicilar WHERE id=?');
    $st->execute([(int)$_SESSION['uid']]);
    $u = $st->fetch();
  } catch (Throwable $e) { return; } // DB hatasinda mevcut oturum korunur, sonraki istekte tekrar denenir
  if (!$u || (int)$u['aktif'] !== 1) { $_SESSION = []; return; }
  $_SESSION['kadi'] = $u['kullanici_adi'];
  $_SESSION['ad'] = $u['ad_soyad'];
  $_SESSION['rol'] = $u['rol'];
  $y = json_decode((string)$u['yetkiler'], true);
  $_SESSION['yetkiler'] = is_array($y) ? $y : [];
  if ($u['rol'] === 'admin') { $_SESSION['ky_logged_in'] = true; $_SESSION['ky_user'] = $u['kullanici_adi']; }
  else { unset($_SESSION['ky_logged_in'], $_SESSION['ky_user']); }
  $_SESSION['_ky_chk'] = $now;
}
ky_refresh_user();

/* ---------- Adresler ---------- */
/** Uygulama kok adresi (icerik klasoru) -> "/birlesik/icerik". APP_BASE_URL ile ezilebilir. */
function ky_app_url(string $path = ''): string {
  static $base = null;
  if ($base === null) {
    if (defined('APP_BASE_URL') && APP_BASE_URL !== '') {
      $base = rtrim(APP_BASE_URL, '/');
    } else {
      $root = str_replace('\\', '/', (string)realpath(dirname(__DIR__)));
      $dr = str_replace('\\', '/', (string)realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? '')));
      $base = ($dr !== '' && stripos($root, $dr) === 0) ? substr($root, strlen($dr)) : '';
    }
  }
  return $base . '/' . ltrim($path, '/');
}
function ky_atolye_url(string $path = ''): string { return ky_app_url('modules/atolye/' . ltrim($path, '/')); }
function ky_origin(): string {
  return (ky_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

/* ---------- Kullanici ---------- */
function ky_logged_in(): bool { return !empty($_SESSION['uid']); }
function ky_is_admin(): bool { return ky_logged_in() && ($_SESSION['rol'] ?? '') === 'admin'; }
function ky_has_permission(string $yetki): bool {
  $y = $_SESSION['yetkiler'] ?? [];
  // tam_yetki yalniz rol=admin icin gecerli (personelde kayitli olsa bile yok sayilir).
  if (!is_array($y)) return false;
  if (ky_is_admin() && in_array('tam_yetki', $y, true)) return true;
  return $yetki !== 'tam_yetki' && in_array($yetki, $y, true);
}
/** Icerik modulleri (ve ZIP modul yukleyici gibi tehlikeli islemler) icin: yonetici + tam_yetki. */
function ky_is_super(): bool { return ky_is_admin() && ky_has_permission('tam_yetki'); }
/** Icerik paneli oturumu: yalniz admin rolu. (Eski adi korunur; tum icerik modulleri bunu kullanir.) */
function is_logged_in(): bool { return ky_is_admin(); }

function ky_home_url(): string {
  return ky_is_admin() ? ky_app_url('index.php') : ky_app_url('personel.php');
}

function ky_wants_html(): bool {
  $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
  return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
      && stripos($accept, 'text/html') !== false
      && strpos((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/api') === false;
}

function require_login(): void {
  if (is_logged_in()) return;
  if (ky_logged_in()) { // personel: icerik paneline giremez
    if (ky_wants_html()) { header('Location: ' . ky_app_url('personel.php')); exit; }
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Yetkisiz.']); exit;
  }
  if (ky_wants_html()) { header('Location: ' . ky_app_url('login.php')); exit; }
  http_response_code(401);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(['ok' => false, 'error' => 'Oturum gerekli.']); exit;
}

/* ---------- CSRF ---------- */
function csrf_token(): string {
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
  return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES) . '">'; }
function csrf_valid(): bool {
  $t = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? '');
  return is_string($t) && $t !== '' && hash_equals($_SESSION['csrf'] ?? '', $t);
}
function verify_csrf(): void {
  if (!csrf_valid()) { http_response_code(403); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit; }
}
/**
 * Eski sayfalar icin belirtecsiz koruma: durum degistiren istekte Origin/Referer varsa
 * bu sunucunun adresiyle ayni olmali (SameSite=Lax cerezle birlikte). Header yoksa (curl vb.) gecer.
 */
function ky_origin_guard(): void {
  if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD', 'OPTIONS'], true)) return;
  $src = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
  if ($src === '') return;
  $h = parse_url($src, PHP_URL_HOST); $p = parse_url($src, PHP_URL_PORT);
  $kaynak = strtolower((string)$h . ($p ? ':' . $p : ''));
  if ($kaynak !== strtolower((string)($_SERVER['HTTP_HOST'] ?? ''))) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'hata' => 'Geçersiz istek kaynağı.'], JSON_UNESCAPED_UNICODE); exit;
  }
}

/* ---------- Giris deneme siniri (veritabani, IP basina) ---------- */
function ky_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? 'x'), 0, 45); }
/** Tur: '' = personel/admin girisi; 'monitor-anahtar' = monitor anahtari denemeleri (giris sayacindan ayri). */
function ky_throttle_blocked(int $max = 8, int $window = 900, string $tur = ''): bool {
  try {
    $cond = $tur === '' ? "kullanici <> 'monitor-anahtar'" : 'kullanici = ?';
    $st = db()->prepare("SELECT COUNT(*) FROM giris_denemeleri WHERE ip=? AND zaman > (NOW() - INTERVAL ? SECOND) AND $cond");
    $st->execute($tur === '' ? [ky_ip(), $window] : [ky_ip(), $window, $tur]);
    return (int)$st->fetchColumn() >= $max;
  } catch (Throwable $e) { return true; } // fail-closed
}
function ky_throttle_fail(string $kullanici = ''): void {
  try {
    db()->prepare('INSERT INTO giris_denemeleri (ip, kullanici) VALUES (?,?)')->execute([ky_ip(), mb_substr($kullanici, 0, 100)]);
    if (random_int(1, 50) === 1) db()->exec('DELETE FROM giris_denemeleri WHERE zaman < (NOW() - INTERVAL 2 DAY)');
  } catch (Throwable $e) {}
}
function ky_throttle_clear(): void {
  try { db()->prepare("DELETE FROM giris_denemeleri WHERE ip=? AND kullanici <> 'monitor-anahtar'")->execute([ky_ip()]); } catch (Throwable $e) {}
}

/* ---------- Giris / cikis ---------- */
/** Basariliysa null, aksi halde hata metni doner. */
function ky_login(string $kadi, string $sifre): ?string {
  if (ky_throttle_blocked()) return 'Çok fazla hatalı deneme. 15 dakika sonra tekrar deneyin.';
  if ($kadi === '' || $sifre === '') return 'Tüm alanları doldurun.';
  $st = db()->prepare('SELECT * FROM kullanicilar WHERE kullanici_adi=? AND aktif=1');
  $st->execute([$kadi]);
  $u = $st->fetch();
  $hash = $u ? (string)$u['sifre_hash'] : '$2y$10$usesomesillystringforsaltuQ8o7qQe3Zr0dZpXg0yZc2Q1m6bYy';
  if (!$u || !password_verify($sifre, $hash)) {
    ky_throttle_fail($kadi); usleep(400000);
    return 'Kullanıcı adı veya şifre hatalı.';
  }
  ky_throttle_clear();
  session_regenerate_id(true);
  $_SESSION = [];
  $_SESSION['uid'] = (int)$u['id'];
  $_SESSION['kadi'] = $u['kullanici_adi'];
  $_SESSION['ad'] = $u['ad_soyad'];
  $_SESSION['rol'] = $u['rol'];
  $y = json_decode((string)$u['yetkiler'], true);
  $_SESSION['yetkiler'] = is_array($y) ? $y : [];
  if ($u['rol'] === 'admin') { $_SESSION['ky_logged_in'] = true; $_SESSION['ky_user'] = $u['kullanici_adi']; }
  csrf_token();
  return null;
}
function ky_logout(): void {
  $_SESSION = [];
  if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $p['path'], 'domain' => $p['domain'],
      'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
  }
  if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
}
?>
