<?php
// Statik HTML modüllerini yalnız oturum açmış yöneticiye sunar (.htaccess yönlendirir).
require __DIR__ . '/../app/auth.php';
if (!is_logged_in()) { header('Location: ' . dirname(dirname((string)$_SERVER['SCRIPT_NAME'])) . '/login.php', true, 302); exit; }
$rel = str_replace('\\', '/', (string)($_GET['f'] ?? ''));
$base = realpath(__DIR__);
$path = $rel !== '' ? realpath($base . '/' . $rel) : false;
if ($path === false || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !preg_match('/\.html?$/i', $path) || !is_file($path)) {
  http_response_code(404); exit('Bulunamadı');
}
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex');
readfile($path);
