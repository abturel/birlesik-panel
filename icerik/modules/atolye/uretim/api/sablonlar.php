<?php
// Yol: <atolye>/uretim/api/sablonlar.php
// config.php: <atolye>/config.php (ortak cekirdek uyum katmani)

$config = dirname(__DIR__, 2) . '/config.php';
if(!file_exists($config)){
    http_response_code(500);
    die(json_encode(['hata'=>'config.php bulunamadı: '.$config]));
}
require_once $config;

header('Content-Type: application/json; charset=utf-8');

if(empty($_SESSION['uid']) || $_SESSION['rol'] !== 'admin'){
    http_response_code(403);
    die(json_encode(['hata'=>'Yetkisiz']));
}

// Tablo yoksa oluştur
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `uretim_sablonlari` (
        `id`          INT AUTO_INCREMENT PRIMARY KEY,
        `sablon_id`   VARCHAR(60)  COLLATE utf8mb4_turkish_ci NOT NULL,
        `ayarlar`     LONGTEXT     NOT NULL,
        `aktif`       TINYINT(1)   NOT NULL DEFAULT 1,
        `sira`        INT          NOT NULL DEFAULT 99,
        `olusturan`   VARCHAR(50)  COLLATE utf8mb4_turkish_ci DEFAULT NULL,
        `olusturma`   DATETIME     DEFAULT CURRENT_TIMESTAMP,
        `guncelleme`  DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY `uk_sablon_id` (`sablon_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci");
} catch(Exception $e){
    // Tablo zaten varsa devam et
}

$method = $_SERVER['REQUEST_METHOD'];

// ── GET ──────────────────────────────────────────────────────
if($method === 'GET'){
    try {
        $rows = $pdo->query(
            "SELECT sablon_id, ayarlar, aktif, sira FROM uretim_sablonlari ORDER BY sira ASC, id ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach($rows as $r){
            $ayarlar = json_decode($r['ayarlar'], true);
            if(!is_array($ayarlar)) continue;
            $ayarlar['active'] = (bool)$r['aktif'];
            $ayarlar['sira']   = (int)$r['sira'];
            $result[] = $ayarlar;
        }
        echo json_encode($result, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    } catch(Exception $e){
        http_response_code(500);
        echo json_encode(['hata'=>$e->getMessage()]);
    }
    exit;
}

// ── POST: Toplu kayıt veya tekil ekle ────────────────────────
if($method === 'POST'){
    $raw  = file_get_contents('php://input');
    $data = json_decode($raw, true);

    if(json_last_error() !== JSON_ERROR_NONE){
        http_response_code(400);
        die(json_encode(['hata'=>'JSON parse hatası: '.json_last_error_msg()]));
    }

    // Toplu kayıt (tüm ürün listesi yeniden yazılır)
    if(!empty($data['bulk']) && isset($data['products']) && is_array($data['products'])){
        try {
            $pdo->beginTransaction();
            $pdo->exec("DELETE FROM uretim_sablonlari");
            $stmt = $pdo->prepare(
                "INSERT INTO uretim_sablonlari (sablon_id, ayarlar, aktif, sira, olusturan)
                 VALUES (?, ?, ?, ?, ?)"
            );
            foreach($data['products'] as $i => $prod){
                if(empty($prod['id'])) $prod['id'] = 'p_'.uniqid();
                $sid   = $prod['id'];
                $aktif = isset($prod['active']) ? (int)(bool)$prod['active'] : 1;
                $json  = json_encode($prod, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
                $stmt->execute([$sid, $json, $aktif, $i, $_SESSION['kadi']??'admin']);
            }
            $pdo->commit();
            echo json_encode(['ok'=>true,'count'=>count($data['products'])]);
        } catch(Exception $e){
            $pdo->rollBack();
            http_response_code(500);
            echo json_encode(['hata'=>$e->getMessage()]);
        }
        exit;
    }

    // Tekil ekle / güncelle
    $prod = $data;
    if(empty($prod['id'])) $prod['id'] = 'p_'.uniqid();
    $sid   = $prod['id'];
    $aktif = isset($prod['active']) ? (int)(bool)$prod['active'] : 1;
    $sira  = (int)($prod['sira'] ?? 99);
    $json  = json_encode($prod, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);

    try {
        $pdo->prepare(
            "INSERT INTO uretim_sablonlari (sablon_id, ayarlar, aktif, sira, olusturan)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE ayarlar=VALUES(ayarlar), aktif=VALUES(aktif),
                                     sira=VALUES(sira), guncelleme=NOW()"
        )->execute([$sid, $json, $aktif, $sira, $_SESSION['kadi']??'admin']);
        echo json_encode(['ok'=>true,'id'=>$sid]);
    } catch(Exception $e){
        http_response_code(500);
        echo json_encode(['hata'=>$e->getMessage()]);
    }
    exit;
}

// ── DELETE ───────────────────────────────────────────────────
if($method === 'DELETE'){
    $sid = $_GET['id'] ?? '';
    if(!$sid){ http_response_code(400); die(json_encode(['hata'=>'id zorunlu'])); }
    try {
        $pdo->prepare("DELETE FROM uretim_sablonlari WHERE sablon_id=?")->execute([$sid]);
        echo json_encode(['ok'=>true]);
    } catch(Exception $e){
        http_response_code(500);
        echo json_encode(['hata'=>$e->getMessage()]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['hata'=>'Geçersiz metod: '.$method]);
