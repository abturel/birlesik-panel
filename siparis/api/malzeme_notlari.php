<?php
require_once '../config.php';
girisKontrol();

$m = $_SERVER['REQUEST_METHOD'];
$i = json_decode(file_get_contents('php://input'), true) ?? [];

$kadi = $_SESSION['kadi'] ?? 'sistem';
$ad = $_SESSION['ad'] ?? $kadi;

try {
    if ($m === 'GET') {
        $limit = intval($_GET['limit'] ?? 50);
        if ($limit < 1) $limit = 50;
        if ($limit > 200) $limit = 200;

        $st = $pdo->query("SELECT id, not_metni, ekleyen_kullanici, olusturma_tarihi
                           FROM malzeme_notlari
                           ORDER BY id DESC
                           LIMIT $limit");
        jsonCevap($st->fetchAll());
    }

    if ($m === 'POST') {
        $not = trim($i['not_metni'] ?? '');

        if ($not === '') {
            jsonCevap(['hata' => 'Not boş olamaz'], 400);
        }

        $st = $pdo->prepare("INSERT INTO malzeme_notlari (not_metni, ekleyen_kullanici) VALUES (?, ?)");
        $st->execute([$not, $ad ?: $kadi]);

        jsonCevap(['basarili' => true, 'id' => $pdo->lastInsertId()]);
    }

    if ($m === 'DELETE') {
        $id = intval($_GET['id'] ?? ($i['id'] ?? 0));

        if (!$id) {
            jsonCevap(['hata' => 'ID eksik'], 400);
        }

        $st = $pdo->prepare("DELETE FROM malzeme_notlari WHERE id=?");
        $st->execute([$id]);

        jsonCevap(['basarili' => true]);
    }

    jsonCevap(['hata' => 'Geçersiz istek'], 405);

} catch (Exception $e) {
    jsonCevap(['hata' => 'Malzeme notları API hatası: '.$e->getMessage()], 500);
}