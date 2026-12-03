<?php
require_once __DIR__ . '/config.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
  ini_set('session.cookie_httponly', '1');
  ini_set('session.cookie_samesite', 'Strict');
  if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ini_set('session.cookie_secure', '1');
  session_start();
}
function is_logged_in(): bool { return !empty($_SESSION['ky_logged_in']); }
function require_login(): void {
  if (!is_logged_in()) { header('Location: login.php'); exit; }
}
function csrf_token(): string {
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
  return $_SESSION['csrf'];
}
function verify_csrf(): void {
  $h = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
  if (!$h || !hash_equals($_SESSION['csrf'] ?? '', $h)) {
    http_response_code(403); echo json_encode(['ok'=>false,'error'=>'CSRF']); exit;
  }
}

// Giriş deneme sınırı (IP başına, dosya tabanlı): 15 dk içinde 8 hatalı deneme
function login_throttle_file(): string {
  $dir = __DIR__ . '/../storage/ratelimit';
  if (!is_dir($dir)) @mkdir($dir, 0755, true);
  return $dir . '/login_' . sha1($_SERVER['REMOTE_ADDR'] ?? 'x') . '.json';
}
function login_throttle_blocked(int $max = 8, int $window = 900): bool {
  $f = login_throttle_file();
  $d = is_file($f) ? json_decode((string)@file_get_contents($f), true) : [];
  $now = time();
  $d = array_values(array_filter(is_array($d) ? $d : [], fn($t) => is_int($t) && $t > $now - $window));
  return count($d) >= $max;
}
function login_throttle_fail(int $window = 900): void {
  $f = login_throttle_file();
  $d = is_file($f) ? json_decode((string)@file_get_contents($f), true) : [];
  $now = time();
  $d = array_values(array_filter(is_array($d) ? $d : [], fn($t) => is_int($t) && $t > $now - $window));
  $d[] = $now;
  @file_put_contents($f, json_encode($d), LOCK_EX);
}
function login_throttle_clear(): void { @unlink(login_throttle_file()); }
?>
