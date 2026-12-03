<?php
/**
 * Iki veritabanini (icerik + atolye) tek hedef veritabanina tasir.
 *
 * Kullanim:
 *   php bin/birlestir-db.php --icerik=bt_icerik --atolye=bt_atolye --hedef=bt_birlesik \
 *        [--host=localhost] [--user=root] [--pass=...] [--olustur] [--kuru]
 *   Sifre icin ortam degiskeni de kullanilabilir: DB_PASS=... php bin/birlestir-db.php ...
 *
 * Davranis:
 *  - Kaynaklara yalniz okuma yapar; hicbirini degistirmez.
 *  - Hedef bos degilse dokunmaz. Hedefte beklenen tum tablolar zaten varsa ve satir sayilari
 *    kaynakla ayniysa "zaten tasindi" der ve 0 ile cikar (tekrar calistirilabilir).
 *    Kismen dolu hedefte hata verip cikar (veri ezilmez).
 *  - Tablo yapisi SHOW CREATE TABLE ile birebir alinir (collation'lar korunur), AUTO_INCREMENT
 *    sayaclari korunur, veri 500'luk gruplarla kopyalanir, sonunda satir sayilari karsilastirilir.
 *  - Hata olursa bu calismada olusturulan tablolar silinir.
 *  - Iki kaynakta ayni adli tablo varsa durur.
 *  - Sonrasinda: php bin/migrate.php  (schema_migrations + yeni tablolar)
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$o = getopt('', ['host::', 'user::', 'pass::', 'icerik:', 'atolye:', 'hedef:', 'olustur', 'kuru']);
$host = $o['host'] ?? 'localhost';
$user = $o['user'] ?? 'root';
$pass = $o['pass'] ?? (getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
foreach (['icerik', 'atolye', 'hedef'] as $k) {
    if (empty($o[$k])) { fwrite(STDERR, "Eksik parametre: --$k\n"); exit(2); }
}
$kaynaklar = [$o['icerik'], $o['atolye']];
$hedef = $o['hedef'];
if (in_array($hedef, $kaynaklar, true)) { fwrite(STDERR, "Hedef, kaynaklardan biri olamaz.\n"); exit(2); }
foreach (array_merge($kaynaklar, [$hedef]) as $d) {
    if (!preg_match('/^[A-Za-z0-9_]+$/', $d)) { fwrite(STDERR, "Gecersiz veritabani adi: $d\n"); exit(2); }
}
$kuru = isset($o['kuru']);

function baglan(string $host, string $user, string $pass, ?string $db = null): PDO {
    $dsn = "mysql:host=$host;charset=utf8mb4" . ($db ? ";dbname=$db" : '');
    return new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => false,
    ]);
}
function q(string $id): string { return '`' . str_replace('`', '``', $id) . '`'; }
function tablolar(PDO $p, string $db): array {
    $st = $p->prepare("SELECT table_name FROM information_schema.tables WHERE table_schema=? AND table_type='BASE TABLE' ORDER BY table_name");
    $st->execute([$db]);
    return array_map(fn($r) => array_values($r)[0], $st->fetchAll());
}
function say(PDO $p, string $db, string $t): int {
    return (int)$p->query('SELECT COUNT(*) FROM ' . q($db) . '.' . q($t))->fetchColumn();
}

try {
    $srv = baglan($host, $user, $pass);
    $srv->exec("SET SESSION sql_mode='NO_AUTO_VALUE_ON_ZERO'");
    $var = array_column($srv->query('SHOW DATABASES')->fetchAll(), 'Database');
    foreach ($kaynaklar as $d) {
        if (!in_array($d, $var, true)) { fwrite(STDERR, "Kaynak veritabani yok: $d\n"); exit(1); }
    }
    $kaynakTablo = []; // tablo => kaynak db
    foreach ($kaynaklar as $d) {
        foreach (tablolar($srv, $d) as $t) {
            if (isset($kaynakTablo[$t])) { fwrite(STDERR, "Cakisan tablo adi ($t): $kaynakTablo[$t] ve $d. Durduruldu.\n"); exit(1); }
            $kaynakTablo[$t] = $d;
        }
    }
    echo "Kaynak: " . count($kaynakTablo) . " tablo\n";

    $hedefVar = in_array($hedef, $var, true);
    if (!$hedefVar) {
        if (!isset($o['olustur'])) { fwrite(STDERR, "Hedef veritabani yok: $hedef (olusturmak icin --olustur)\n"); exit(1); }
        if ($kuru) { echo "[kuru] Hedef olusturulacak: $hedef\n"; }
        else { $srv->exec('CREATE DATABASE ' . q($hedef) . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci'); echo "Hedef olusturuldu: $hedef\n"; }
    }
    $mevcut = $hedefVar ? tablolar($srv, $hedef) : [];

    if ($mevcut) {
        $eksik = array_diff(array_keys($kaynakTablo), $mevcut);
        if (!$eksik) {
            $fark = [];
            foreach ($kaynakTablo as $t => $d) {
                if (say($srv, $d, $t) !== say($srv, $hedef, $t)) $fark[] = $t;
            }
            if (!$fark) { echo "Hedef zaten tasinmis ve satir sayilari kaynakla ayni. Yapilacak is yok.\n"; exit(0); }
            fwrite(STDERR, "Hedef dolu ve kaynakla farkli (" . implode(',', $fark) . "). Veri ezilmedi.\n"); exit(1);
        }
        fwrite(STDERR, "Hedef bos degil (" . count($mevcut) . " tablo, " . count($eksik) . " beklenen tablo eksik). Veri ezilmedi.\n"); exit(1);
    }
    if ($kuru) { echo "[kuru] Hedef bos; " . count($kaynakTablo) . " tablo kopyalanacak.\n"; exit(0); }

    $h = baglan($host, $user, $pass, $hedef);
    $h->exec("SET SESSION sql_mode='NO_AUTO_VALUE_ON_ZERO'");
    $h->exec('SET FOREIGN_KEY_CHECKS=0');
    $olusan = [];
    try {
        foreach ($kaynakTablo as $t => $d) {
            $r = $srv->query('SHOW CREATE TABLE ' . q($d) . '.' . q($t))->fetch();
            $ddl = $r['Create Table'];
            $h->exec($ddl);
            $olusan[] = $t;
        }
        foreach ($kaynakTablo as $t => $d) {
            $sel = $srv->query('SELECT * FROM ' . q($d) . '.' . q($t));
            $cols = null; $grup = [];
            $yaz = function (array $satirlar) use ($h, $t, &$cols) {
                $ph = '(' . implode(',', array_fill(0, count($cols), '?')) . ')';
                $sql = 'INSERT INTO ' . q($t) . ' (' . implode(',', array_map('q', $cols)) . ') VALUES '
                     . implode(',', array_fill(0, count($satirlar), $ph));
                $h->prepare($sql)->execute(array_merge(...array_map('array_values', $satirlar)));
            };
            while ($row = $sel->fetch()) {
                if ($cols === null) $cols = array_keys($row);
                $grup[] = $row;
                if (count($grup) >= 500) { $yaz($grup); $grup = []; }
            }
            if ($grup) $yaz($grup);
        }
    } catch (Throwable $e) {
        $h->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach (array_reverse($olusan) as $t) { try { $h->exec('DROP TABLE IF EXISTS ' . q($t)); } catch (Throwable $x) {} }
        fwrite(STDERR, "Hata, bu calismada olusan tablolar silindi: " . $e->getMessage() . "\n");
        exit(1);
    }
    $h->exec('SET FOREIGN_KEY_CHECKS=1');

    $hata = 0;
    foreach ($kaynakTablo as $t => $d) {
        $a = say($srv, $d, $t); $b = say($srv, $hedef, $t);
        if ($a !== $b) { $hata++; fwrite(STDERR, "SATIR FARKI $t: kaynak=$a hedef=$b\n"); }
    }
    echo $hata ? "DOGRULAMA BASARISIZ ($hata tablo)\n" : "Tamam: " . count($kaynakTablo) . " tablo tasindi, tum satir sayilari esit.\n";
    echo "Sonraki adim: php bin/migrate.php\n";
    exit($hata ? 1 : 0);
} catch (Throwable $e) {
    fwrite(STDERR, 'Hata: ' . $e->getMessage() . "\n");
    exit(1);
}
