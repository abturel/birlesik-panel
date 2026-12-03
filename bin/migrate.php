<?php
/**
 * Basit, tekrar calistirilabilir migration calistiricisi.
 *   php bin/migrate.php             bekleyen db/migrations/NNN_*.sql dosyalarini uygular
 *   php bin/migrate.php --schema    bos veritabanina db/schema.sql yukler, tum migration'lari uygulanmis sayar
 *   php bin/migrate.php --durum     uygulanmis / bekleyen listesi
 * Baglanti: icerik/app/config.php (DB_*). Ortam degiskenleri KY_DB_HOST/NAME/USER/PASS ile ezilebilir.
 * Uygulanan surumler `schema_migrations` tablosunda tutulur. Migration dosyalari tekrar calisabilir
 * olmali (IF NOT EXISTS vb.); her dosya bir kez uygulanir. Deyimler ';' + satir sonu ile ayrilir.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$kok = dirname(__DIR__);
$cfg = $kok . '/icerik/app/config.php';
if (is_file($cfg)) require_once $cfg;
$host = getenv('KY_DB_HOST') ?: (defined('DB_HOST') ? DB_HOST : 'localhost');
$name = getenv('KY_DB_NAME') ?: (defined('DB_NAME') ? DB_NAME : '');
$user = getenv('KY_DB_USER') ?: (defined('DB_USER') ? DB_USER : 'root');
$pass = getenv('KY_DB_PASS') !== false ? getenv('KY_DB_PASS') : (defined('DB_PASS') ? DB_PASS : '');
if ($name === '') { fwrite(STDERR, "Veritabani adi yok (config veya KY_DB_NAME).\n"); exit(2); }
$pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

function sql_parcala(string $sql): array {
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    $out = [];
    foreach (preg_split('/;\s*(?:\r?\n|$)/', $sql) as $s) { $s = trim($s); if ($s !== '') $out[] = $s; }
    return $out;
}
$dosyalar = glob($kok . '/db/migrations/*.sql') ?: [];
sort($dosyalar);
$surum = fn(string $f) => basename($f, '.sql');

$pdo->exec("CREATE TABLE IF NOT EXISTS schema_migrations (versiyon varchar(100) NOT NULL PRIMARY KEY, uygulandi datetime NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci");
$uygulanan = array_column($pdo->query('SELECT versiyon FROM schema_migrations')->fetchAll(), 'versiyon');
$arg = $argv[1] ?? '';

if ($arg === '--durum') {
    foreach ($dosyalar as $f) echo (in_array($surum($f), $uygulanan, true) ? '[x] ' : '[ ] ') . $surum($f) . "\n";
    exit(0);
}
if ($arg === '--schema') {
    $n = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=" . $pdo->quote($name) . " AND table_name<>'schema_migrations'")->fetchColumn();
    if ($n > 0) { fwrite(STDERR, "Veritabani bos degil ($n tablo); --schema yuklenmedi.\n"); exit(1); }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach (sql_parcala((string)file_get_contents($kok . '/db/schema.sql')) as $s) $pdo->exec($s);
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    $ins = $pdo->prepare('INSERT IGNORE INTO schema_migrations (versiyon) VALUES (?)');
    foreach ($dosyalar as $f) $ins->execute([$surum($f)]);
    echo "schema.sql yuklendi, " . count($dosyalar) . " migration uygulanmis sayildi.\n";
    exit(0);
}
$bekleyen = array_filter($dosyalar, fn($f) => !in_array($surum($f), $uygulanan, true));
if (!$bekleyen) { echo "Bekleyen migration yok.\n"; exit(0); }
foreach ($bekleyen as $f) {
    try {
        foreach (sql_parcala((string)file_get_contents($f)) as $s) $pdo->exec($s);
        $pdo->prepare('INSERT INTO schema_migrations (versiyon) VALUES (?)')->execute([$surum($f)]);
        echo "Uygulandi: " . $surum($f) . "\n";
    } catch (Throwable $e) {
        fwrite(STDERR, "HATA " . $surum($f) . ": " . $e->getMessage() . "\n"); exit(1);
    }
}
