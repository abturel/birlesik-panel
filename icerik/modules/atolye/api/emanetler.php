<?php
require_once '../config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

// API çağrılarında login sayfasına yönlendirme yapma.
// Personel paneli fetch ile çağırdığı için her durumda JSON cevap dönsün.
if (empty($_SESSION['uid'])) {
    jsonCevap(['hata' => 'giriş yok'], 403);
}

// Admin ve personel emanet defterini kullanabilir; rol kilidine takılmasın.
$m = $_SERVER['REQUEST_METHOD'];
$i = json_decode(file_get_contents('php://input'), true) ?? [];
$kadi = $_SESSION['kadi'] ?? 'sistem';
$ad = $_SESSION['ad'] ?? $kadi;
$aktifKullanici = $ad ?: $kadi;

function emanetColumnExists($pdo, $table, $column) {
    try {
        $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $st->execute([$column]);
        return (bool)$st->fetch();
    } catch (Exception $e) { return false; }
}

function emanetEnsureSchema($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS emanet_cariler (
        id INT AUTO_INCREMENT PRIMARY KEY,
        cari_adi VARCHAR(255) NOT NULL UNIQUE,
        ekleyen_kullanici VARCHAR(100) NULL,
        olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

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
        kapatan_kullanici VARCHAR(100) NULL,
        INDEX idx_emanet_durum (durum),
        INDEX idx_emanet_cari (cari_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $cols = [
        'islem_tipi' => "ALTER TABLE emanetler ADD COLUMN islem_tipi VARCHAR(30) NOT NULL DEFAULT 'verdik' AFTER id",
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

    // Eski kayıtlar varsa cari tablosuna bağla.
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
    $tip = strtolower(trim((string)$tip));
    if (in_array($tip, ['aldik','alinan','alınan','biz aldik','biz aldık'], true)) return 'aldik';
    return 'verdik';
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

function emanetBildirimAt($pdo, $tip, $mesaj, $olusturan) {
    try {
        $pdo->prepare("INSERT INTO bildirimler (tip, mesaj, siparis_id, siparis_no, olusturan) VALUES (?, ?, NULL, '', ?)")
            ->execute([$tip, $mesaj, $olusturan]);
    } catch (Exception $e) {
        // Bildirim tablosu yoksa emanet işlemini bozma.
    }
}

try {
    emanetEnsureSchema($pdo);

    if ($m === 'GET') {
        $mode = $_GET['mode'] ?? 'liste';

        if ($mode === 'cariler') {
            $st = $pdo->query("SELECT c.id, c.cari_adi, c.olusturma_tarihi,
                COUNT(e.id) AS acik_sayi
                FROM emanet_cariler c
                LEFT JOIN emanetler e ON e.cari_id = c.id AND COALESCE(e.durum,'acik') = 'acik'
                GROUP BY c.id, c.cari_adi, c.olusturma_tarihi
                ORDER BY c.cari_adi ASC");
            jsonCevap($st->fetchAll());
        }

        $limit = intval($_GET['limit'] ?? 50);
        if ($limit < 1) $limit = 50;
        if ($limit > 300) $limit = 300;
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

        $sql = "SELECT e.*, COALESCE(c.cari_adi, e.cari_dukkan) AS cari_adi,
                CASE WHEN LOWER(e.islem_tipi) IN ('aldik','alinan','alınan') THEN 'aldik' ELSE 'verdik' END AS islem_tipi_norm
                FROM emanetler e
                LEFT JOIN emanet_cariler c ON c.id = e.cari_id
                $whereSql
                ORDER BY COALESCE(e.durum,'acik')='acik' DESC,
                         COALESCE(c.cari_adi, e.cari_dukkan) ASC,
                         CASE WHEN LOWER(e.islem_tipi) IN ('aldik','alinan','alınan') THEN 1 ELSE 0 END ASC,
                         e.id DESC
                LIMIT $limit";
        $st = $pdo->prepare($sql);
        $st->execute($params);
        jsonCevap($st->fetchAll());
    }

    if ($m === 'POST') {
        $mode = $i['mode'] ?? 'emanet';

        if ($mode === 'cari') {
            $cari_adi = trim($i['cari_adi'] ?? $i['cari_dukkan'] ?? '');
            if ($cari_adi === '') jsonCevap(['hata' => 'Cari / dükkan adı zorunlu'], 400);
            $id = emanetCariBulVeyaAc($pdo, $cari_adi, $aktifKullanici);
            emanetBildirimAt($pdo, 'not', "Yeni emanet carisi açıldı: $cari_adi", $kadi);
            jsonCevap(['basarili' => true, 'id' => $id]);
        }

        $islem_tipi = emanetTipNormalize($i['islem_tipi'] ?? 'verdik');
        $cari_id = intval($i['cari_id'] ?? 0);
        $cari_dukkan = trim($i['cari_dukkan'] ?? $i['cari_adi'] ?? '');
        $malzeme = trim($i['malzeme'] ?? '');
        $kisi_adi = trim($i['kisi_adi'] ?? '');

        if ($cari_id <= 0) $cari_id = emanetCariBulVeyaAc($pdo, $cari_dukkan, $aktifKullanici);
        if ($cari_dukkan === '' && $cari_id) {
            $st = $pdo->prepare("SELECT cari_adi FROM emanet_cariler WHERE id=?");
            $st->execute([$cari_id]);
            $cari_dukkan = $st->fetchColumn() ?: '';
        }
        if (!$cari_id || $cari_dukkan === '' || $malzeme === '' || $kisi_adi === '') {
            jsonCevap(['hata' => 'Cari/dükkan, malzeme ve alan/veren kişi zorunlu'], 400);
        }

        $st = $pdo->prepare("INSERT INTO emanetler (islem_tipi, cari_id, cari_dukkan, malzeme, kisi_adi, ekleyen_kullanici, durum) VALUES (?, ?, ?, ?, ?, ?, 'acik')");
        $st->execute([$islem_tipi, $cari_id, $cari_dukkan, $malzeme, $kisi_adi, $aktifKullanici]);
        $id = intval($pdo->lastInsertId());
        $tipText = $islem_tipi === 'aldik' ? 'Alınan' : 'Verilen';
        emanetBildirimAt($pdo, 'not', "Emanet eklendi: $tipText · $cari_dukkan · $malzeme", $kadi);
        jsonCevap(['basarili' => true, 'id' => $id, 'veren_kullanici' => $aktifKullanici]);
    }

    if ($m === 'PUT') {
        $mode = $i['mode'] ?? '';

        if ($mode === 'cari_update') {
            $id = intval($i['id'] ?? $i['cari_id'] ?? 0);
            $cari_adi = trim($i['cari_adi'] ?? $i['cari_dukkan'] ?? '');
            if (!$id || $cari_adi === '') jsonCevap(['hata' => 'Cari ID ve yeni cari adı zorunlu'], 400);
            $st = $pdo->prepare("UPDATE emanet_cariler SET cari_adi=? WHERE id=?");
            $st->execute([$cari_adi, $id]);
            $st = $pdo->prepare("UPDATE emanetler SET cari_dukkan=? WHERE cari_id=?");
            $st->execute([$cari_adi, $id]);
            emanetBildirimAt($pdo, 'not', "Emanet carisi güncellendi: $cari_adi", $kadi);
            jsonCevap(['basarili' => true]);
        }

        if ($mode === 'emanet_update' || $mode === 'guncelle') {
            $id = intval($i['id'] ?? 0);
            if (!$id) jsonCevap(['hata' => 'ID eksik'], 400);
            $islem_tipi = emanetTipNormalize($i['islem_tipi'] ?? 'verdik');
            $cari_id = intval($i['cari_id'] ?? 0);
            $cari_dukkan = trim($i['cari_dukkan'] ?? $i['cari_adi'] ?? '');
            $malzeme = trim($i['malzeme'] ?? '');
            $kisi_adi = trim($i['kisi_adi'] ?? '');
            if ($cari_id <= 0) $cari_id = emanetCariBulVeyaAc($pdo, $cari_dukkan, $aktifKullanici);
            if ($cari_dukkan === '' && $cari_id) {
                $st = $pdo->prepare("SELECT cari_adi FROM emanet_cariler WHERE id=?");
                $st->execute([$cari_id]);
                $cari_dukkan = $st->fetchColumn() ?: '';
            }
            if (!$cari_id || $cari_dukkan === '' || $malzeme === '' || $kisi_adi === '') {
                jsonCevap(['hata' => 'Cari/dükkan, malzeme ve alan ismi zorunlu'], 400);
            }
            $st = $pdo->prepare("UPDATE emanetler SET islem_tipi=?, cari_id=?, cari_dukkan=?, malzeme=?, kisi_adi=? WHERE id=?");
            $st->execute([$islem_tipi, $cari_id, $cari_dukkan, $malzeme, $kisi_adi, $id]);
            emanetBildirimAt($pdo, 'not', "Emanet güncellendi: $cari_dukkan · $malzeme", $kadi);
            jsonCevap(['basarili' => true]);
        }

        $id = intval($i['id'] ?? 0);
        if (!$id) jsonCevap(['hata' => 'ID eksik'], 400);
        $st = $pdo->prepare("SELECT COALESCE(c.cari_adi, e.cari_dukkan) AS cari_adi, e.malzeme FROM emanetler e LEFT JOIN emanet_cariler c ON c.id=e.cari_id WHERE e.id=?");
        $st->execute([$id]);
        $row = $st->fetch() ?: [];
        $st = $pdo->prepare("UPDATE emanetler SET durum='kapandi', kapanma_tarihi=NOW(), kapatan_kullanici=? WHERE id=?");
        $st->execute([$aktifKullanici, $id]);
        emanetBildirimAt($pdo, 'not', 'Emanet kapandı: '.(($row['cari_adi'] ?? '')).' · '.(($row['malzeme'] ?? '')), $kadi);
        jsonCevap(['basarili' => true]);
    }

    if ($m === 'DELETE') {
        $id = intval($_GET['id'] ?? ($i['id'] ?? 0));
        if (!$id) jsonCevap(['hata' => 'ID eksik'], 400);
        $st = $pdo->prepare("SELECT COALESCE(c.cari_adi, e.cari_dukkan) AS cari_adi, e.malzeme FROM emanetler e LEFT JOIN emanet_cariler c ON c.id=e.cari_id WHERE e.id=?");
        $st->execute([$id]);
        $row = $st->fetch() ?: [];
        $st = $pdo->prepare("DELETE FROM emanetler WHERE id=?");
        $st->execute([$id]);
        emanetBildirimAt($pdo, 'not', 'Emanet silindi: '.(($row['cari_adi'] ?? '')).' · '.(($row['malzeme'] ?? '')), $kadi);
        jsonCevap(['basarili' => true]);
    }

    jsonCevap(['hata' => 'Geçersiz istek'], 405);
} catch (Exception $e) {
    jsonCevap(['hata' => 'Emanet API hatası: '.$e->getMessage()], 500);
}
