<?php
require_once '../config.php';
girisKontrol();

if (($_SESSION['rol'] ?? '') !== 'admin') {
    jsonCevap(['hata' => 'Bu modül sadece adminler içindir'], 403);
}

$m = $_SERVER['REQUEST_METHOD'];
$i = json_decode(file_get_contents('php://input'), true) ?? [];
$kadi = $_SESSION['kadi'] ?? 'sistem';
$ad = $_SESSION['ad'] ?? $kadi;

function todoKolonHazirla($pdo){
    $cols = [];
    $q = $pdo->query("SHOW COLUMNS FROM admin_todo");
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $c) $cols[$c['Field']] = true;

    if (!isset($cols['durum'])) {
        $pdo->exec("ALTER TABLE admin_todo ADD COLUMN durum VARCHAR(20) NOT NULL DEFAULT 'bekliyor' AFTER ekleyen_kullanici");
    }
    if (!isset($cols['acil'])) {
        $pdo->exec("ALTER TABLE admin_todo ADD COLUMN acil TINYINT(1) NOT NULL DEFAULT 0 AFTER durum");
    }
    if (!isset($cols['sabit'])) {
        $pdo->exec("ALTER TABLE admin_todo ADD COLUMN sabit TINYINT(1) NOT NULL DEFAULT 0 AFTER acil");
    }
    if (!isset($cols['tamamlanma_tarihi'])) {
        $pdo->exec("ALTER TABLE admin_todo ADD COLUMN tamamlanma_tarihi DATETIME NULL AFTER olusturma_tarihi");
    }
}

try {
    todoKolonHazirla($pdo);

    if ($m === 'GET') {
        $limit = intval($_GET['limit'] ?? 100);
        if ($limit < 1) $limit = 100;
        if ($limit > 300) $limit = 300;

        $st = $pdo->query("SELECT id, gorev, ekleyen_kullanici, durum, acil, sabit, olusturma_tarihi, tamamlanma_tarihi
                           FROM admin_todo
                           ORDER BY sabit DESC, FIELD(durum,'bekliyor','yapiliyor','bitti'), acil DESC, id DESC
                           LIMIT $limit");
        jsonCevap($st->fetchAll(PDO::FETCH_ASSOC));
    }

    if ($m === 'POST') {
        $gorev = trim($i['gorev'] ?? '');
        $acil = !empty($i['acil']) ? 1 : 0;
        if ($gorev === '') {
            jsonCevap(['hata' => 'Not boş olamaz'], 400);
        }

        $st = $pdo->prepare("INSERT INTO admin_todo (gorev, ekleyen_kullanici, durum, acil, sabit) VALUES (?, ?, 'bekliyor', ?, 0)");
        $st->execute([$gorev, $ad ?: $kadi, $acil]);

        jsonCevap(['basarili' => true, 'id' => $pdo->lastInsertId()]);
    }

    if ($m === 'PUT') {
        $id = intval($i['id'] ?? 0);
        if (!$id) jsonCevap(['hata' => 'ID eksik'], 400);

        $alanlar = [];
        $degerler = [];

        if (isset($i['durum'])) {
            $durum = in_array($i['durum'], ['bekliyor','yapiliyor','bitti'], true) ? $i['durum'] : 'bekliyor';
            $alanlar[] = 'durum=?';
            $degerler[] = $durum;
            $alanlar[] = 'tamamlanma_tarihi=' . ($durum === 'bitti' ? 'NOW()' : 'NULL');
        }
        if (isset($i['acil'])) {
            $alanlar[] = 'acil=?';
            $degerler[] = !empty($i['acil']) ? 1 : 0;
        }
        if (isset($i['sabit'])) {
            $alanlar[] = 'sabit=?';
            $degerler[] = !empty($i['sabit']) ? 1 : 0;
        }
        if (isset($i['gorev'])) {
            $gorev = trim($i['gorev']);
            if ($gorev === '') jsonCevap(['hata' => 'Not boş olamaz'], 400);
            $alanlar[] = 'gorev=?';
            $degerler[] = $gorev;
        }

        if (!$alanlar) jsonCevap(['hata' => 'Güncellenecek alan yok'], 400);
        $degerler[] = $id;
        $st = $pdo->prepare("UPDATE admin_todo SET ".implode(',', $alanlar)." WHERE id=?");
        $st->execute($degerler);

        jsonCevap(['basarili' => true]);
    }

    if ($m === 'DELETE') {
        $id = intval($_GET['id'] ?? ($i['id'] ?? 0));
        if (!$id) {
            jsonCevap(['hata' => 'ID eksik'], 400);
        }

        $st = $pdo->prepare("DELETE FROM admin_todo WHERE id=?");
        $st->execute([$id]);

        jsonCevap(['basarili' => true]);
    }

    jsonCevap(['hata' => 'Geçersiz istek'], 405);
} catch (Exception $e) {
    jsonCevap(['hata' => 'Admin yapılacaklar API hatası: '.$e->getMessage()], 500);
}
