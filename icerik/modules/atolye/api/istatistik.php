<?php
require_once '../config.php';
girisKontrol();

// Bugün için satır garantile
try {
    $pdo->prepare("INSERT IGNORE INTO gunluk_istatistik (tarih) VALUES (CURDATE())")->execute();
} catch(Exception $e){}

$m = $_SERVER['REQUEST_METHOD'];

if ($m === 'GET') {
    $tip = $_GET['tip'] ?? 'bugun';

    if ($tip === 'bugun') {
        $row = $pdo->query("SELECT * FROM gunluk_istatistik WHERE tarih = CURDATE()")->fetch();
        jsonCevap($row ?: ['tarih' => date('Y-m-d'), 'hazirlanan' => 0, 'kargolanan' => 0]);
    }

    if ($tip === 'rapor') {
        $gun = min(90, intval($_GET['gun'] ?? 7));
        $st  = $pdo->prepare(
            "SELECT * FROM gunluk_istatistik
             WHERE tarih >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
             ORDER BY tarih DESC"
        );
        $st->execute([$gun]);
        jsonCevap($st->fetchAll());
    }
    jsonCevap([]);
}

if ($m === 'PUT') {
    $i   = json_decode(file_get_contents('php://input'), true) ?? [];
    $tip = $i['tip'] ?? '';
    if (!in_array($tip, ['hazirlanan', 'kargolanan'])) jsonCevap(['hata' => 'Geçersiz'], 400);
    $pdo->prepare(
        "INSERT INTO gunluk_istatistik (tarih, $tip) VALUES (CURDATE(), 1)
         ON DUPLICATE KEY UPDATE $tip = $tip + 1"
    )->execute();
    jsonCevap(['basarili' => true]);
}

jsonCevap(['hata' => 'Geçersiz'], 405);
