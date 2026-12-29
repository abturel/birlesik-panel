<?php
require_once '../config.php';
girisKontrol();

header('Content-Type: application/json; charset=utf-8');

function sga_json($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function sga_table_hazirla($pdo) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS siparis_gorselleri (
            id INT NOT NULL AUTO_INCREMENT,
            siparis_id INT NOT NULL,
            dosya_yolu VARCHAR(255) NOT NULL,
            not_metni TEXT NULL,
            ekleyen_kullanici VARCHAR(100) NULL,
            olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_siparis_id (siparis_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e) {}

    // Eski tabloda eksik kolon varsa güvenli şekilde ekle.
    try { $pdo->exec("ALTER TABLE siparis_gorselleri ADD COLUMN ekleyen_kullanici VARCHAR(100) NULL"); } catch (Throwable $e) {}
    try { $pdo->exec("ALTER TABLE siparis_gorselleri ADD COLUMN olusturma_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP"); } catch (Throwable $e) {}
    try { $pdo->exec("ALTER TABLE siparis_gorselleri ADD INDEX idx_siparis_id (siparis_id)"); } catch (Throwable $e) {}
}

function sga_upload_dir() {
    $rel = 'uploads/siparis-gorselleri/';
    $abs = dirname(__DIR__) . '/' . $rel;
    if (!is_dir($abs)) {
        @mkdir($abs, 0775, true);
    }
    if (!is_dir($abs) || !is_writable($abs)) {
        sga_json(['hata' => 'Görsel klasörü yazılabilir değil: ' . $rel], 500);
    }
    return [$abs, $rel];
}

function sga_ext_bul($file) {
    $name = strtolower($file['name'] ?? '');
    $type = strtolower($file['type'] ?? '');
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowed, true)) {
        if (strpos($type, 'png') !== false) $ext = 'png';
        elseif (strpos($type, 'jpeg') !== false || strpos($type, 'jpg') !== false) $ext = 'jpg';
        elseif (strpos($type, 'webp') !== false) $ext = 'webp';
    }
    if (!in_array($ext, $allowed, true)) return false;
    return $ext === 'jpeg' ? 'jpg' : $ext;
}

try {
    sga_table_hazirla($pdo);
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        // Kart üstü toplu görsel çekme: ?ids=1,2,3
        if (!empty($_GET['ids'])) {
            $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $_GET['ids'])))));
            if (!$ids) sga_json([]);
            $in = implode(',', array_fill(0, count($ids), '?'));
            $st = $pdo->prepare("SELECT id, siparis_id, dosya_yolu, not_metni, ekleyen_kullanici, olusturma_tarihi
                                 FROM siparis_gorselleri
                                 WHERE siparis_id IN ($in)
                                 ORDER BY id ASC");
            $st->execute($ids);
            $out = [];
            foreach ($ids as $id) $out[(string)$id] = [];
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                $out[(string)$r['siparis_id']][] = $r;
            }
            sga_json($out);
        }

        // Sipariş formu içi tek sipariş görselleri: ?siparis_id=123
        $siparisId = (int)($_GET['siparis_id'] ?? 0);
        if ($siparisId > 0) {
            $st = $pdo->prepare("SELECT id, siparis_id, dosya_yolu, not_metni, ekleyen_kullanici, olusturma_tarihi
                                 FROM siparis_gorselleri
                                 WHERE siparis_id=?
                                 ORDER BY id ASC");
            $st->execute([$siparisId]);
            $liste = $st->fetchAll(PDO::FETCH_ASSOC);
            $ana = 0; // siparise ozel ana gorsel (migration 023)
            try { $a = $pdo->prepare("SELECT ana_gorsel_id FROM siparisler WHERE id=?"); $a->execute([$siparisId]); $ana = (int)$a->fetchColumn(); } catch (Throwable $e) {}
            foreach ($liste as &$g) $g['ana'] = (int)$g['id'] === $ana ? 1 : 0;
            unset($g);
            sga_json($liste);
        }

        sga_json([]);
    }

    if ($method === 'POST') {
        $siparisId = (int)($_POST['siparis_id'] ?? 0);
        if ($siparisId <= 0) sga_json(['hata' => 'Sipariş ID bulunamadı.'], 400);

        // Ana gorsel sec / kaldir (gorsel_id=0): listede, personelde, WhatsApp'ta ikas resmi yerine gosterilir. ikas cekimi dokunmaz.
        if (($_POST['eylem'] ?? '') === 'ana') {
            $gid = (int)($_POST['gorsel_id'] ?? 0);
            if ($gid > 0) {
                $c = $pdo->prepare("SELECT 1 FROM siparis_gorselleri WHERE id=? AND siparis_id=?");
                $c->execute([$gid, $siparisId]);
                if (!$c->fetchColumn()) sga_json(['hata' => 'Görsel bu siparişe ait değil.'], 400);
            }
            $pdo->prepare("UPDATE siparisler SET ana_gorsel_id=? WHERE id=?")->execute([$gid > 0 ? $gid : null, $siparisId]);
            try { logKaydet($pdo, 'siparis_ana_gorsel', $siparisId, $gid > 0 ? 'Ana görsel seçildi' : 'Ana görsel kaldırıldı (ikas resmi)'); } catch (Throwable $e) {}
            sga_json(['ok' => 1, 'ana' => $gid]);
        }
        if (empty($_FILES['image']) || !is_uploaded_file($_FILES['image']['tmp_name'])) {
            sga_json(['hata' => 'Yüklenecek görsel bulunamadı.'], 400);
        }

        $file = $_FILES['image'];
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            sga_json(['hata' => 'Görsel yükleme hatası. Kod: ' . (int)$file['error']], 400);
        }
        if (($file['size'] ?? 0) > 6 * 1024 * 1024) {
            sga_json(['hata' => 'Görsel 6 MB üzerinde olamaz.'], 400);
        }

        $ext = sga_ext_bul($file);
        if (!$ext) sga_json(['hata' => 'Sadece JPG, PNG veya WEBP görsel eklenebilir.'], 400);

        [$absDir, $relDir] = sga_upload_dir();
        $name = 'siparis_' . $siparisId . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $absPath = $absDir . $name;
        $relPath = $relDir . $name;

        if (!move_uploaded_file($file['tmp_name'], $absPath)) {
            sga_json(['hata' => 'Görsel dosyası klasöre kaydedilemedi.'], 500);
        }
        @chmod($absPath, 0644);

        $not = trim((string)($_POST['not_metni'] ?? ''));
        $ekleyen = $_SESSION['kadi'] ?? ($_SESSION['uid'] ?? 'sistem');

        $st = $pdo->prepare("INSERT INTO siparis_gorselleri (siparis_id, dosya_yolu, not_metni, ekleyen_kullanici, olusturma_tarihi)
                             VALUES (?, ?, ?, ?, NOW())");
        $st->execute([$siparisId, $relPath, $not, (string)$ekleyen]);
        $id = (int)$pdo->lastInsertId();

        try { logKaydet($pdo, 'siparis_gorsel_eklendi', $siparisId, 'Sipariş görseli eklendi'); } catch (Throwable $e) {}

        sga_json([
            'ok' => 1,
            'id' => $id,
            'siparis_id' => $siparisId,
            'dosya_yolu' => $relPath,
            'not_metni' => $not,
            'ekleyen_kullanici' => (string)$ekleyen,
            'olusturma_tarihi' => date('Y-m-d H:i:s')
        ]);
    }

    if ($method === 'DELETE') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) sga_json(['hata' => 'Silinecek görsel bulunamadı.'], 400);

        $st = $pdo->prepare("SELECT id, siparis_id, dosya_yolu FROM siparis_gorselleri WHERE id=? LIMIT 1");
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) sga_json(['ok' => 1]);

        $pdo->prepare("DELETE FROM siparis_gorselleri WHERE id=?")->execute([$id]);
        try { $pdo->prepare("UPDATE siparisler SET ana_gorsel_id=NULL WHERE id=? AND ana_gorsel_id=?")->execute([(int)$row['siparis_id'], $id]); } catch (Throwable $e) {}

        $path = dirname(__DIR__) . '/' . ltrim((string)$row['dosya_yolu'], '/');
        $base = realpath(dirname(__DIR__) . '/uploads/siparis-gorselleri');
        $real = realpath($path);
        if ($base && $real && strpos($real, $base) === 0 && is_file($real)) {
            @unlink($real);
        }

        try { logKaydet($pdo, 'siparis_gorsel_silindi', (int)$row['siparis_id'], 'Sipariş görseli silindi'); } catch (Throwable $e) {}
        sga_json(['ok' => 1]);
    }

    sga_json(['hata' => 'Desteklenmeyen istek.'], 405);
} catch (Throwable $e) {
    sga_json(['hata' => DEBUG_MODE ? $e->getMessage() : 'Görsel işlemi sırasında hata oluştu.'], 500);
}
