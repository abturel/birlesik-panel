<?php
/**
 * Calisan veritabaninin yapisini (veri yok) db/schema.sql'e yazar.
 *   php bin/schema-dump.php [veritabani]   (varsayilan: icerik/app/config.php DB_NAME)
 * Her tablo CREATE TABLE IF NOT EXISTS olur, AUTO_INCREMENT sayaci atilir.
 * schema_migrations hariç (migrate.php kendisi olusturur).
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$kok = dirname(__DIR__);
require_once $kok . '/icerik/app/config.php';
$name = $argv[1] ?? DB_NAME;
$pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . $name . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$tablolar = array_map(fn($r) => array_values($r)[0], $pdo->query("SHOW FULL TABLES WHERE Table_type='BASE TABLE'")->fetchAll());
sort($tablolar);
$out = "-- Birlesik semasi (yalniz yapi). bin/schema-dump.php ile uretilir; elle degistirme, migration ekle.\n"
     . "-- Bos veritabanina: php bin/migrate.php --schema\n\nSET NAMES utf8mb4;\n\n";
foreach ($tablolar as $t) {
    if ($t === 'schema_migrations') continue;
    $ddl = $pdo->query('SHOW CREATE TABLE `' . $t . '`')->fetch()['Create Table'];
    $ddl = preg_replace('/^CREATE TABLE /', 'CREATE TABLE IF NOT EXISTS ', $ddl);
    $ddl = preg_replace('/ AUTO_INCREMENT=\d+/', '', $ddl);
    $out .= $ddl . ";\n\n";
}
file_put_contents($kok . '/db/schema.sql', $out);
echo count($tablolar) . " tablo yazildi: db/schema.sql\n";
