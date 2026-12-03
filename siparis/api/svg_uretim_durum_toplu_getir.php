<?php
/**
 * api/svg_uretim_durum_toplu_getir.php
 * Sipariş ID listesi → {siparis_id => {urun_key => durum}} JSON döner.
 * DB: config.php → $pdo (PDO)
 */
require_once '../config.php';

/* API — redirect yerine JSON 401 */
if (empty($_SESSION['uid'])) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Oturum yok.'], JSON_UNESCAPED_UNICODE);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

/* ── Tablo garantisi ─────────────────────────────────────────── */
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `siparis_svg_uretim_takip` (
            `id`                  INT AUTO_INCREMENT PRIMARY KEY,
            `siparis_id`          INT          NOT NULL,
            `siparis_no`          VARCHAR(80)  NULL,
            `urun_key`            VARCHAR(100) NOT NULL,
            `urun_ad`             VARCHAR(255) NULL,
            `svg_sayisi`          INT          NOT NULL DEFAULT 0,
            `son_svg_tarihi`      DATETIME     NULL,
            `son_svg_kullanici`   VARCHAR(100) NULL,
            `created_at`          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at`          DATETIME     NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY `uniq_siparis_urun` (`siparis_id`, `urun_key`),
            KEY `idx_siparis_id`  (`siparis_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
} catch (Exception $e) { /* Tablo varsa devam */ }

/* ── Giriş ───────────────────────────────────────────────────── */
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true) ?? [];

$ids = array_values(
    array_unique(
        array_filter(
            array_map('intval', $data['siparis_ids'] ?? []),
            fn($v) => $v > 0
        )
    )
);

if (!$ids) {
    echo json_encode(['ok' => true, 'items' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

/* ── Sorgu (dinamik placeholder) ────────────────────────────── */
$ph   = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("
    SELECT `siparis_id`, `siparis_no`, `urun_key`, `urun_ad`,
           `svg_sayisi`, `son_svg_tarihi`, `son_svg_kullanici`
    FROM   `siparis_svg_uretim_takip`
    WHERE  `siparis_id` IN ($ph)
");
$stmt->execute($ids);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ── Yanıt: {siparis_id_str => {urun_key_str => {...}}} ─────── */
$out = [];
foreach ($rows as $r) {
    $sid = (string)(int)$r['siparis_id'];
    $key = (string)$r['urun_key'];
    if (!isset($out[$sid])) $out[$sid] = [];
    $out[$sid][$key] = [
        'siparis_id'        => (int)$r['siparis_id'],
        'siparis_no'        => (string)($r['siparis_no'] ?? ''),
        'urun_key'          => $key,
        'urun_ad'           => (string)($r['urun_ad'] ?? ''),
        'svg_sayisi'        => (int)($r['svg_sayisi'] ?? 0),
        'son_svg_tarihi'    => $r['son_svg_tarihi'] ?? null,
        'son_svg_kullanici' => $r['son_svg_kullanici'] ?? null,
    ];
}

echo json_encode(['ok' => true, 'items' => $out], JSON_UNESCAPED_UNICODE);
