<?php
/**
 * api/svg_uretim_takip.php
 */
ob_start();
require_once '../config.php';

if (empty($_SESSION['uid'])) {
    ob_end_clean();
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Oturum yok'], JSON_UNESCAPED_UNICODE);
    exit;
}

ob_end_clean();
header('Content-Type: application/json; charset=utf-8');

/* Tablo garantisi */
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `siparis_svg_uretim_takip` (
        `id`                INT AUTO_INCREMENT PRIMARY KEY,
        `siparis_id`        INT          NOT NULL,
        `siparis_no`        VARCHAR(80)  NULL,
        `urun_key`          VARCHAR(100) NOT NULL,
        `urun_ad`           VARCHAR(255) NULL,
        `svg_sayisi`        INT          NOT NULL DEFAULT 0,
        `son_svg_tarihi`    DATETIME     NULL,
        `son_svg_kullanici` VARCHAR(100) NULL,
        `created_at`        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at`        DATETIME     NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY `uniq_siparis_urun` (`siparis_id`, `urun_key`),
        KEY `idx_siparis_id` (`siparis_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (Exception $e) { /* varsa devam */ }

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Geçersiz JSON: ' . substr($raw, 0, 80)], JSON_UNESCAPED_UNICODE);
    exit;
}

$items = is_array($data['items'] ?? null) ? $data['items'] : [];
if (!$items) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'items boş'], JSON_UNESCAPED_UNICODE);
    exit;
}

$kullanici = $_SESSION['ad'] ?? $_SESSION['kadi'] ?? (string)($_SESSION['uid'] ?? '');
$count  = 0;
$errors = [];

try {
    $stmt = $pdo->prepare("
        INSERT INTO `siparis_svg_uretim_takip`
            (`siparis_id`, `siparis_no`, `urun_key`, `urun_ad`,
             `svg_sayisi`, `son_svg_tarihi`, `son_svg_kullanici`)
        VALUES (?, ?, ?, ?, 1, NOW(), ?)
        ON DUPLICATE KEY UPDATE
            `siparis_no`          = VALUES(`siparis_no`),
            `urun_ad`             = VALUES(`urun_ad`),
            `svg_sayisi`          = `svg_sayisi` + 1,
            `son_svg_tarihi`      = NOW(),
            `son_svg_kullanici`   = VALUES(`son_svg_kullanici`)
    ");

    $pdo->beginTransaction();
    foreach ($items as $idx => $it) {
        $sid = (int)($it['siparis_id'] ?? 0);
        $sno = trim((string)($it['siparis_no'] ?? ''));
        $key = trim((string)($it['urun_key']   ?? ''));
        $ad  = trim((string)($it['urun_ad']    ?? ''));
        if ($sid <= 0 || $key === '') { $errors[] = "Atlandı: id=$sid key=$key"; continue; }
        $stmt->execute([$sid, $sno, $key, $ad, $kullanici]);
        $count++;
    }
    $pdo->commit();

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode([
        'ok'    => false,
        'error' => $e->getMessage(),
        'file'  => basename($e->getFile()) . ':' . $e->getLine(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['ok' => true, 'count' => $count, 'errors' => $errors], JSON_UNESCAPED_UNICODE);
