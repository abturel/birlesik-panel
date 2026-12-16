<?php
// Statik HTML modüllerini yalnız oturum açmış yöneticiye sunar (.htaccess yönlendirir).
require __DIR__ . '/../app/auth.php';
require_login();
$rel = str_replace('\\', '/', (string)($_GET['f'] ?? ''));
$base = realpath(__DIR__);
$path = $rel !== '' ? realpath($base . '/' . $rel) : false;
if ($path === false || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !preg_match('/\.html?$/i', $path) || !is_file($path)) {
  http_response_code(404); exit('Bulunamadı');
}
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex');
// Eskiden localStorage'da duran kayitlar sunucu deposuna (app/depo.php): sayfa basina gomulur
require_once __DIR__ . '/../app/depo.php';
$html = (string)file_get_contents($path);
$grup = KY_DEPO_HTML[str_replace('\\', '/', substr($path, strlen($base) + 1))] ?? null;
if ($grup !== null) {
  $boot = ky_depo_boot($grup);
  $html = preg_match('/<head(\s[^>]*)?>/i', $html) ? preg_replace('/<head(\s[^>]*)?>/i', '$0' . str_replace(['\\', '$'], ['\\\\', '\\$'], $boot), $html, 1) : $boot . $html;
}
echo $html;
