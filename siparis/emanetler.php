<?php
require_once '../config.php';

if (!function_exists('jsonCevap')) {
    function jsonCevap($data, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if (function_exists('girisKontrol')) {
    girisKontrol();
} else {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['uid'])) jsonCevap(['hata' => 'Oturum yok'], 401);
}

$pdoConn = null;
if (isset($pdo) && $pdo instanceof PDO) $pdoConn = $pdo;
elseif (isset($db) && $db instanceof PDO) $pdoConn = $db;
elseif (isset($conn) && $conn instanceof PDO) $pdoConn = $conn;
if (!$pdoConn) jsonCevap(['hata' => 'Veritabanı bağlantısı bulunamadı'], 500);

$m = $_SERVER['REQUEST_METHOD'];
$i = json_decode(file_get_contents('php://input'), true) ?? [];
$kadi = $_SESSION['kadi'] ?? 'sistem';
$ad = $_SESSION['ad'] ?? $kadi;
$aktifKullanici = trim($ad ?: $kadi) ?: 'sistem';

function emanetColumnExists($pdo, $table, $column) {
    try {
        $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $st->execute([$column]);
        return (bool)$st->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) { return false; }
}

function emanetCariBulVeyaAc($pdo, $cariAd, $aktifKullanici) {
    $cariAd = trim((string)$cariAd);
    if ($cariAd === '') return null;
    $st = $pdo->prepare("SELECT id FROM emanet_cariler WHERE cari_adi = ? LIMIT 1");
    $st->execute([$cariAd]);
    $id = $st->fetchColumn();
    if ($id) return intval($id);
    $st = $pdo->prepare("INSERT INTO emanet_cariler (cari_adi, ekleyen_kullanici) VALUES (?, ?)");
    $st->execute([$cariAd, $aktifKullanici]);
    return intval($pdo->lastInsertId());
}

function emanetEnsureSchema($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS emanet_cariler (
        id INT AUTO_INCREMENT PRIMARY KEY,
        cari_adi VARCHAR(255) NOT NULL UNIQUE,
        ekleyen_kullanici VARCHAR(100) NULL,
        olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS emanetler (
        id INT AUTO_INCREMENT PRIMARY KEY,
        islem_tipi VARCHAR(30) NOT NULL DEFAULT 'verdik',
        cari_id INT NULL,
        cari_dukkan VARCHAR(255) NULL,
        malzeme TEXT NOT NULL,
        kisi_adi VARCHAR(255) NULL,
        ekleyen_kullanici VARCHAR(100) NULL,
        durum VARCHAR(30) DEFAULT 'acik',
        olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP,
        kapanma_tarihi DATETIME NULL,
        kapatan_kullanici VARCHAR(100) NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci");

    $cols = [
        'cari_id' => "ALTER TABLE emanetler ADD COLUMN cari_id INT NULL AFTER islem_tipi",
        'cari_dukkan' => "ALTER TABLE emanetler ADD COLUMN cari_dukkan VARCHAR(255) NULL AFTER cari_id",
        'malzeme' => "ALTER TABLE emanetler ADD COLUMN malzeme TEXT NOT NULL AFTER cari_dukkan",
        'kisi_adi' => "ALTER TABLE emanetler ADD COLUMN kisi_adi VARCHAR(255) NULL AFTER malzeme",
        'ekleyen_kullanici' => "ALTER TABLE emanetler ADD COLUMN ekleyen_kullanici VARCHAR(100) NULL AFTER kisi_adi",
        'durum' => "ALTER TABLE emanetler ADD COLUMN durum VARCHAR(30) DEFAULT 'acik' AFTER ekleyen_kullanici",
        'olusturma_tarihi' => "ALTER TABLE emanetler ADD COLUMN olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP AFTER durum",
        'kapanma_tarihi' => "ALTER TABLE emanetler ADD COLUMN kapanma_tarihi DATETIME NULL AFTER olusturma_tarihi",
        'kapatan_kullanici' => "ALTER TABLE emanetler ADD COLUMN kapatan_kullanici VARCHAR(100) NULL AFTER kapanma_tarihi"
    ];
    foreach ($cols as $col => $sql) {
        if (!emanetColumnExists($pdo, 'emanetler', $col)) {
            try { $pdo->exec($sql); } catch (Exception $e) {}
        }
    }

    try {
        $rows = $pdo->query("SELECT DISTINCT cari_dukkan FROM emanetler WHERE (cari_id IS NULL OR cari_id=0) AND cari_dukkan IS NOT NULL AND TRIM(cari_dukkan)<>''")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($rows as $cari) {
            $id = emanetCariBulVeyaAc($pdo, $cari, 'sistem');
            $st = $pdo->prepare("UPDATE emanetler SET cari_id=? WHERE (cari_id IS NULL OR cari_id=0) AND cari_dukkan=?");
            $st->execute([$id, $cari]);
        }
    } catch (Exception $e) {}
}

function emanetTipNormalize($tip) {
    $tip = mb_strtolower(trim((string)$tip), 'UTF-8');
    $tip = str_replace(['ı','İ'], ['i','i'], $tip);
    return (strpos($tip, 'al') !== false) ? 'aldik' : 'verdik';
}

try {
    emanetEnsureSchema($pdoConn);

    if ($m === 'GET') {
        $mode = $_GET['mode'] ?? 'liste';
        if ($mode === 'cariler') {
            $st = $pdoConn->query("SELECT c.id, c.cari_adi, c.olusturma_tarihi,
                COUNT(e.id) AS acik_sayi
                FROM emanet_cariler c
                LEFT JOIN emanetler e ON e.cari_id = c.id AND COALESCE(e.durum,'acik') = 'acik'
                GROUP BY c.id, c.cari_adi, c.olusturma_tarihi
                ORDER BY c.cari_adi ASC");
            jsonCevap($st->fetchAll(PDO::FETCH_ASSOC));
        }

        $limit = intval($_GET['limit'] ?? 150);
        if ($limit < 1) $limit = 150;
        if ($limit > 500) $limit = 500;
        $durum = $_GET['durum'] ?? 'acik';
        $cariId = intval($_GET['cari_id'] ?? 0);
        $where = [];
        $params = [];
        if ($durum !== 'tum') {
            $where[] = "COALESCE(e.durum,'acik') = ?";
            $params[] = $durum === 'kapandi' ? 'kapandi' : 'acik';
        }
        if ($cariId > 0) {
            $where[] = "e.cari_id = ?";
            $params[] = $cariId;
        }
        $whereSql = $where ? ('WHERE '.implode(' AND ', $where)) : '';

        $sql = "SELECT 
                    e.id,
                    CASE WHEN LOWER(REPLACE(e.islem_tipi,'ı','i')) LIKE '%al%' THEN 'aldik' ELSE 'verdik' END AS islem_tipi,
                    CASE WHEN LOWER(REPLACE(e.islem_tipi,'ı','i')) LIKE '%al%' THEN 'aldik' ELSE 'verdik' END AS islem_tipi_norm,
                    e.cari_id,
                    COALESCE(c.cari_adi, e.cari_dukkan, 'Cari seçilmedi') AS cari_adi,
                    COALESCE(e.cari_dukkan, c.cari_adi, 'Cari seçilmedi') AS cari_dukkan,
                    e.malzeme,
                    e.kisi_adi,
                    e.ekleyen_kullanici,
                    COALESCE(e.durum,'acik') AS durum,
                    e.olusturma_tarihi,
                    e.kapanma_tarihi,
                    e.kapatan_kullanici
                FROM emanetler e
                LEFT JOIN emanet_cariler c ON c.id = e.cari_id
                $whereSql
                ORDER BY 
                    COALESCE(c.cari_adi, e.cari_dukkan, 'Cari seçilmedi') ASC,
                    CASE WHEN LOWER(REPLACE(e.islem_tipi,'ı','i')) LIKE '%al%' THEN 1 ELSE 0 END ASC,
                    e.id DESC
                LIMIT $limit";
        $st = $pdoConn->prepare($sql);
        $st->execute($params);
        jsonCevap($st->fetchAll(PDO::FETCH_ASSOC));
    }

    if ($m === 'POST') {
        $mode = $i['mode'] ?? 'emanet';
        if ($mode === 'cari') {
            $cari_adi = trim($i['cari_adi'] ?? $i['cari_dukkan'] ?? '');
            if ($cari_adi === '') jsonCevap(['hata' => 'Cari / dükkan adı zorunlu'], 400);
            $id = emanetCariBulVeyaAc($pdoConn, $cari_adi, $aktifKullanici);
            jsonCevap(['basarili' => true, 'id' => $id]);
        }
        $islem_tipi = emanetTipNormalize($i['islem_tipi'] ?? 'verdik');
        $cari_id = intval($i['cari_id'] ?? 0);
        $cari_dukkan = trim($i['cari_dukkan'] ?? $i['cari_adi'] ?? '');
        $malzeme = trim($i['malzeme'] ?? '');
        $kisi_adi = trim($i['kisi_adi'] ?? '');

        if ($cari_id > 0 && $cari_dukkan === '') {
            $st = $pdoConn->prepare("SELECT cari_adi FROM emanet_cariler WHERE id=?");
            $st->execute([$cari_id]);
            $cari_dukkan = $st->fetchColumn() ?: '';
        }
        if ($cari_id <= 0 && $cari_dukkan !== '') {
            $cari_id = emanetCariBulVeyaAc($pdoConn, $cari_dukkan, $aktifKullanici);
        }
        if (!$cari_id || $cari_dukkan === '' || $malzeme === '' || $kisi_adi === '') {
            jsonCevap(['hata' => 'Cari/dükkan, malzeme ve alan ismi zorunlu'], 400);
        }
        $st = $pdoConn->prepare("INSERT INTO emanetler (islem_tipi, cari_id, cari_dukkan, malzeme, kisi_adi, ekleyen_kullanici, durum) VALUES (?, ?, ?, ?, ?, ?, 'acik')");
        $st->execute([$islem_tipi, $cari_id, $cari_dukkan, $malzeme, $kisi_adi, $aktifKullanici]);
        jsonCevap(['basarili' => true, 'id' => $pdoConn->lastInsertId(), 'veren_kullanici' => $aktifKullanici]);
    }

    if ($m === 'PUT') {
        $id = intval($i['id'] ?? 0);
        if (!$id) jsonCevap(['hata' => 'ID eksik'], 400);
        $st = $pdoConn->prepare("UPDATE emanetler SET durum='kapandi', kapanma_tarihi=NOW(), kapatan_kullanici=? WHERE id=?");
        $st->execute([$aktifKullanici, $id]);
        jsonCevap(['basarili' => true]);
    }

    if ($m === 'DELETE') {
        $id = intval($_GET['id'] ?? ($i['id'] ?? 0));
        if (!$id) jsonCevap(['hata' => 'ID eksik'], 400);
        $st = $pdoConn->prepare("DELETE FROM emanetler WHERE id=?");
        $st->execute([$id]);
        jsonCevap(['basarili' => true]);
    }

    jsonCevap(['hata' => 'Geçersiz istek'], 405);
} catch (Exception $e) {
    jsonCevap(['hata' => 'Emanet API hatası: '.$e->getMessage()], 500);
}
