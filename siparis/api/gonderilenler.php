<?php
require_once '../config.php';
girisKontrol();

$m   = $_SERVER['REQUEST_METHOD'];
$i   = json_decode(file_get_contents('php://input'), true) ?? [];
$uid = $_SESSION['uid'] ?? 0;
$kadi = $_SESSION['kadi'] ?? 'sistem';
$rol  = $_SESSION['rol'] ?? '';



function gonderilenSiraKolonuHazirla($pdo) {
    try {
        $pdo->exec("ALTER TABLE gonderilenler ADD COLUMN original_siparis_id INT NULL DEFAULT NULL");
    } catch (Exception $ign) {
        // Kolon zaten varsa hata önemsenmez.
    }
}

function durumIdBul($pdo, $arananlar, $fallback = null) {
    foreach ($arananlar as $aranan) {
        $st = $pdo->prepare("SELECT id FROM durumlar WHERE aktif=1 AND (ad LIKE ? OR ad LIKE ?) ORDER BY sira, id LIMIT 1");
        $st->execute(['%' . $aranan . '%', '%' . str_replace('ı', 'i', $aranan) . '%']);
        $id = $st->fetchColumn();
        if ($id) return (int)$id;
    }
    return $fallback;
}

function bildirimsGonder($pdo, $tip, $mesaj, $sipId = null, $sipNo = '') {
    try {
        $pdo->prepare("INSERT INTO bildirimler (tip,mesaj,siparis_id,siparis_no,olusturan) VALUES (?,?,?,?,?)")
            ->execute([$tip, $mesaj, $sipId, $sipNo, $_SESSION['kadi'] ?? 'sistem']);
    } catch (Exception $e) {
    }
}

switch ($m) {
    case 'GET':
        $st = $pdo->query("SELECT * FROM gonderilenler ORDER BY id DESC");
        $rows = $st->fetchAll();

        foreach ($rows as &$r) {
            $r['adimlar'] = json_decode($r['adimlar'] ?? '{}', true) ?? [];
            $r['adim_kullanici'] = json_decode($r['adim_kullanici'] ?? '{}', true) ?? [];
        }

        jsonCevap($rows);
        break;

    case 'PUT':
        if ($rol !== 'admin') {
            jsonCevap(['hata' => 'Yetki yok'], 403);
        }

        $id = intval($i['id'] ?? 0);
        if (!$id) {
            jsonCevap(['hata' => 'ID eksik'], 400);
        }

        gonderilenSiraKolonuHazirla($pdo);

        $st = $pdo->prepare("SELECT * FROM gonderilenler WHERE id=?");
        $st->execute([$id]);
        $g = $st->fetch(PDO::FETCH_ASSOC);

        if (!$g) {
            jsonCevap(['hata' => 'Gönderilen kayıt bulunamadı'], 404);
        }

        $siparisNo = trim($g['siparis_no'] ?? '');
        if ($siparisNo === '') {
            jsonCevap(['hata' => 'Sipariş numarası boş'], 400);
        }

        $ck = $pdo->prepare("SELECT id FROM siparisler WHERE siparis_no=? LIMIT 1");
        $ck->execute([$siparisNo]);
        $varMi = $ck->fetchColumn();

        if ($varMi) {
            jsonCevap(['hata' => 'Bu sipariş numarası zaten aktif listede mevcut'], 409);
        }

        // Geri alınan sipariş tekrar aktif listeye Hazırlanıyor olarak döner.
        $geriDurumId = durumIdBul($pdo, ['Hazırlanıyor', 'Hazirlaniyor']);
        if (!$geriDurumId) {
            jsonCevap(['hata' => 'Hazırlanıyor durumu bulunamadı. Durumlar panelinden Hazırlanıyor durumunu ekleyin.'], 400);
        }

        try {
            $pdo->beginTransaction();

            $eskiSiparisId = (int)($g['original_siparis_id'] ?? 0);
            $yeniSiparisId = null;

            // Eski sıra korunması için mümkünse eski sipariş ID'si ile geri eklenir.
            // Eğer o ID sonradan başka siparişe verilmişse güvenli şekilde yeni ID ile eklenir.
            if ($eskiSiparisId > 0) {
                try {
                    $pdo->prepare("INSERT INTO siparisler
                        (id,siparis_no,musteri_adi,urun_tipi,detaylar,notlar,uyari_notu,oncelik,durum_id,atanan_kullanici_id,adimlar,adim_kullanici,adim_tarih)
                        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)")
                        ->execute([
                            $eskiSiparisId,
                            $g['siparis_no'],
                            $g['musteri_adi'] ?? '',
                            $g['urun_tipi'] ?? '',
                            $g['detaylar'] ?? '',
                            $g['notlar'] ?? '',
                            $g['uyari_notu'] ?? '',
                            $g['oncelik'] ?? 'normal',
                            $geriDurumId,
                            null,
                            $g['adimlar'] ?? '{}',
                            $g['adim_kullanici'] ?? '{}',
                            '{}'
                        ]);

                    $yeniSiparisId = $eskiSiparisId;
                } catch (Exception $idIgn) {
                    $yeniSiparisId = null;
                }
            }

            if (!$yeniSiparisId) {
                $pdo->prepare("INSERT INTO siparisler
                    (siparis_no,musteri_adi,urun_tipi,detaylar,notlar,uyari_notu,oncelik,durum_id,atanan_kullanici_id,adimlar,adim_kullanici,adim_tarih)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute([
                        $g['siparis_no'],
                        $g['musteri_adi'] ?? '',
                        $g['urun_tipi'] ?? '',
                        $g['detaylar'] ?? '',
                        $g['notlar'] ?? '',
                        $g['uyari_notu'] ?? '',
                        $g['oncelik'] ?? 'normal',
                        $geriDurumId,
                        null,
                        $g['adimlar'] ?? '{}',
                        $g['adim_kullanici'] ?? '{}',
                        '{}'
                    ]);

                $yeniSiparisId = $pdo->lastInsertId();
            }

            $pdo->prepare("DELETE FROM gonderilenler WHERE id=?")->execute([$id]);

            // Gönderilenlerden geri alınınca bugünkü kargo sayacı düşsün.
            try {
                $pdo->prepare("INSERT INTO gunluk_istatistik (tarih, hazirlanan, kargolanan)
                               VALUES (CURDATE(), 0, 0)
                               ON DUPLICATE KEY UPDATE tarih=tarih")->execute();

                $pdo->prepare("UPDATE gunluk_istatistik
                               SET kargolanan = GREATEST(kargolanan - 1, 0)
                               WHERE tarih = CURDATE()")->execute();
            } catch (Exception $ign) {}

            logKaydet($pdo, 'gonderilenden_geri_alindi', $yeniSiparisId, "Arşivden geri alındı: " . $siparisNo);
            bildirimsGonder($pdo, 'yeni', $siparisNo . " siparişi arşivden geri alındı", $yeniSiparisId, $siparisNo);

            $pdo->commit();
            jsonCevap([
                'basarili' => true,
                'mesaj' => 'Sipariş aktif listeye geri alındı',
                'siparis_id' => $yeniSiparisId
            ]);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            jsonCevap(['hata' => 'Geri alma sırasında hata oluştu: ' . $e->getMessage()], 500);
        }
        break;

    default:
        jsonCevap(['hata' => 'Geçersiz istek'], 405);
}