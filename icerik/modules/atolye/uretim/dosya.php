<?php
/**
 * Uretim dosyalarini (SVG/PNG) yalniz oturumlu kullaniciya sunar.
 * Kullanim: dosya.php?f=<siparis_no_klasoru>/<dosya_adi>  (uploads/uretim altindan, beyaz listeli).
 */
require_once '../config.php';
if (empty($_SESSION['uid'])) { http_response_code(401); exit; }

$f = (string)($_GET['f'] ?? '');
if (!preg_match('#^([A-Za-z0-9_\-]{1,60})/([A-Za-z0-9_\-.]{1,200})$#', $f, $m) || strpos($m[2], '..') !== false) { http_response_code(400); exit; }
$ext = strtolower(pathinfo($m[2], PATHINFO_EXTENSION));
if (!in_array($ext, ['svg', 'png'], true)) { http_response_code(400); exit; }

$kok = realpath(__DIR__ . '/../uploads/uretim');
$yol = $kok ? realpath($kok . '/' . $m[1] . '/' . $m[2]) : false;
if (!$yol || strpos($yol, $kok . DIRECTORY_SEPARATOR) !== 0 || !is_file($yol)) { http_response_code(404); exit; }

header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'");
header('Cache-Control: private, max-age=300');
header('Content-Type: ' . ($ext === 'svg' ? 'image/svg+xml' : 'image/png'));
header('Content-Length: ' . filesize($yol));
readfile($yol);
