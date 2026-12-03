<?php
require_once '../config.php';
girisKontrol();

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$mevcutKullanici = $_SESSION['kadi'] ?? '';
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

function ky_bildirim_kolon_var($pdo, $kolon) {
    static $cache = [];
    if (isset($cache[$kolon])) return $cache[$kolon];
    try {
        $st = $pdo->prepare("SHOW COLUMNS FROM bildirimler LIKE ?");
        $st->execute([$kolon]);
        return $cache[$kolon] = (bool)$st->fetch();
    } catch (Throwable $e) {
        return $cache[$kolon] = false;
    }
}

function ky_bildirim_select_sql($where, $limit = 30) {
    return "
        SELECT b.*,
               COALESCE(s.musteri_adi, g.musteri_adi, '') AS musteri_adi,
               COALESCE(s.urun_tipi, g.urun_tipi, '') AS urun_tipi
        FROM bildirimler b
        LEFT JOIN siparisler s ON s.id = b.siparis_id
        LEFT JOIN gonderilenler g ON g.original_siparis_id = b.siparis_id
        WHERE {$where}
        ORDER BY b.tarih DESC
        LIMIT " . intval($limit) . "
    ";
}

switch ($method) {
    case 'GET':
        $olusturanVar = ky_bildirim_kolon_var($pdo, 'olusturan');
        $kendiFiltresi = $olusturanVar ? " AND (b.olusturan IS NULL OR b.olusturan = '' OR b.olusturan <> ?)" : "";

        if (isset($_GET['panel'])) {
            $sql = ky_bildirim_select_sql("b.tarih > DATE_SUB(NOW(), INTERVAL 24 HOUR)" . $kendiFiltresi, 80);
            $r = $pdo->prepare($sql);
            $params = $olusturanVar ? [$mevcutKullanici] : [];
            $r->execute($params);
            jsonCevap($r->fetchAll());
        }

        $sonTarih = $_GET['son'] ?? date('Y-m-d H:i:s', strtotime('-1 hour'));
        if (!$sonTarih || strtotime($sonTarih) === false || strtotime($sonTarih) > time() + 60) {
            $sonTarih = date('Y-m-d H:i:s', strtotime('-24 hours'));
        }

        $sql = ky_bildirim_select_sql("b.tarih > ?" . $kendiFiltresi, 30);
        $r = $pdo->prepare($sql);
        $params = [$sonTarih];
        if ($olusturanVar) $params[] = $mevcutKullanici;
        $r->execute($params);
        jsonCevap($r->fetchAll());
        break;

    case 'POST':
        $tip = $input['tip'] ?? 'bilgi';
        $mesaj = trim($input['mesaj'] ?? '');
        $not = trim($input['not'] ?? '');

        if ($not !== '') {
            $not = preg_replace('/\s+/', ' ', $not);
            $mesaj .= ' | Not: ' . $not;
        }

        $siparis_id = $input['siparis_id'] ?? null;
        $siparis_no = $input['siparis_no'] ?? '';

        if (!$mesaj) {
            jsonCevap(['hata' => 'Mesaj zorunlu'], 400);
        }

        if (ky_bildirim_kolon_var($pdo, 'olusturan')) {
            $pdo->prepare("INSERT INTO bildirimler (tip, mesaj, siparis_id, siparis_no, olusturan) VALUES (?, ?, ?, ?, ?)")
                ->execute([$tip, $mesaj, $siparis_id, $siparis_no, $mevcutKullanici ?: 'sistem']);
        } else {
            $pdo->prepare("INSERT INTO bildirimler (tip, mesaj, siparis_id, siparis_no) VALUES (?, ?, ?, ?)")
                ->execute([$tip, $mesaj, $siparis_id, $siparis_no]);
        }

        $pdo->query("DELETE FROM bildirimler WHERE tarih < DATE_SUB(NOW(), INTERVAL 24 HOUR)");

        jsonCevap(['basarili' => true]);
        break;

    default:
        jsonCevap(['hata' => 'Geçersiz'], 405);
}
