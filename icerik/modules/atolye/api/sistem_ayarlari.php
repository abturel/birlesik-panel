<?php
/**
 * api/sistem_ayarlari.php
 */
ob_start(); // Tüm çıktıyı yakala — header'dan önce echo olan şeyleri temizle

require_once '../config.php';

// Oturum kontrolü — redirect yerine JSON 401
if (empty($_SESSION['uid'])) {
    ob_end_clean();
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['hata' => 'Oturum yok'], JSON_UNESCAPED_UNICODE);
    exit;
}

ob_end_clean(); // Temiz başla
header('Content-Type: application/json; charset=utf-8');

$rol  = $_SESSION['rol']  ?? '';
$uid  = $_SESSION['uid']  ?? 0;
$kadi = $_SESSION['kadi'] ?? '';

/* Tablo garantisi */
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `sistem_ayarlari` (
        `id`         INT AUTO_INCREMENT PRIMARY KEY,
        `anahtar`    VARCHAR(100) NOT NULL,
        `deger`      TEXT,
        `guncelleme` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY `uk_anahtar` (`anahtar`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (Exception $e) { /* Tablo varsa devam */ }

$m = $_SERVER['REQUEST_METHOD'];
$i = json_decode(file_get_contents('php://input'), true) ?? [];

/* GET */
if ($m === 'GET') {
    $key = trim($_GET['anahtar'] ?? '');
    try {
        if ($key) {
            $r = $pdo->prepare("SELECT deger FROM sistem_ayarlari WHERE anahtar=?");
            $r->execute([$key]);
            $row = $r->fetch();
            echo json_encode(['deger' => $row ? $row['deger'] : null], JSON_UNESCAPED_UNICODE);
        } else {
            $rows = $pdo->query("SELECT anahtar, deger FROM sistem_ayarlari")->fetchAll();
            $out = [];
            foreach ($rows as $row) $out[$row['anahtar']] = $row['deger'];
            echo json_encode($out, JSON_UNESCAPED_UNICODE);
        }
    } catch (Exception $e) {
        error_log('sistem_ayarlari: ' . $e->getMessage());
        echo json_encode(['deger' => null, 'hata_detay' => 'Ayar okunamadı.'], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

/* POST / PUT */
if ($m === 'POST' || $m === 'PUT') {
    $yetkili = ($rol === 'admin'); // yalniz admin rolu
    if (!$yetkili) {
        http_response_code(403);
        echo json_encode(['hata' => 'Yetki yok (rol: ' . $rol . ')'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $key = trim($i['anahtar'] ?? '');
    $val = $i['deger'] ?? '';

    if (!$key) {
        http_response_code(400);
        echo json_encode(['hata' => 'Anahtar zorunlu'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    try {
        $pdo->prepare("INSERT INTO sistem_ayarlari (anahtar, deger)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE deger = VALUES(deger), guncelleme = NOW()")
            ->execute([$key, is_array($val) ? json_encode($val, JSON_UNESCAPED_UNICODE) : $val]);
        echo json_encode(['basarili' => true], JSON_UNESCAPED_UNICODE);
    } catch (Exception $e) {
        http_response_code(500);
        error_log('sistem_ayarlari: ' . $e->getMessage());
        echo json_encode(['hata' => 'Veritabanı hatası.'], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

http_response_code(405);
echo json_encode(['hata' => 'Desteklenmeyen method: ' . $m], JSON_UNESCAPED_UNICODE);
exit;
