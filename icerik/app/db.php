<?php
require_once __DIR__ . '/config.php';
date_default_timezone_set(defined('APP_TZ') ? APP_TZ : 'Europe/Istanbul');

/** Ortak baglanti fabrikasi. $opts, varsayilan PDO ayarlarini ezer (atolye uyum katmani kendi ayarlarini verir). */
function ky_connect(array $opts = []): PDO {
  $dsn = 'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset='.(defined('DB_CHARSET') ? DB_CHARSET : 'utf8mb4');
  $pdo = new PDO($dsn, DB_USER, DB_PASS, $opts + [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
  // PHP ve MySQL ayni saat diliminde (NOW()/CURRENT_TIMESTAMP ile date() tutarli)
  $pdo->exec("SET time_zone = '" . (new DateTime())->format('P') . "'");
  return $pdo;
}

function db(): PDO {
  static $pdo = null;
  if ($pdo) return $pdo;
  $pdo = ky_connect();
  return $pdo;
}
?>
