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
?>
