<?php
require_once '../config.php';
// Sadece admin
if(empty($_SESSION['uid']) || $_SESSION['rol'] !== 'admin') jsonCevap(['hata'=>'Yetkisiz erişim'],403);

$m = $_SERVER['REQUEST_METHOD'];
$i = json_decode(file_get_contents('php://input'), true) ?? [];

switch($m) {

// ============ LİSTELE ============
case 'GET':
    $tip = $_GET['tip'] ?? 'planlar';

    if($tip === 'ozet') {
        $toplam   = $pdo->query("SELECT COALESCE(SUM(tutar),0) FROM odeme_taksitleri")->fetchColumn();
        $tahsil   = $pdo->query("SELECT COALESCE(SUM(tutar),0) FROM odeme_taksitleri WHERE durum='odendi'")->fetchColumn();
        $bekleyen = $pdo->query("SELECT COALESCE(SUM(tutar),0) FROM odeme_taksitleri WHERE durum='bekliyor'")->fetchColumn();
        $gecikmis = $pdo->query("SELECT COALESCE(SUM(tutar),0) FROM odeme_taksitleri WHERE durum='gecikmis'")->fetchColumn();
        $yaklasan = $pdo->query("SELECT COUNT(*) FROM odeme_taksitleri WHERE durum='bekliyor' AND vade_tarihi BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 7 DAY)")->fetchColumn();
        jsonCevap(compact('toplam','tahsil','bekleyen','gecikmis','yaklasan'));
    }

    if($tip === 'yaklasan') {
        $gun = intval($_GET['gun'] ?? 7);
        $rows = $pdo->prepare(
            "SELECT t.*, p.musteri_adi, p.aciklama, p.para_birimi
             FROM odeme_taksitleri t
             JOIN odeme_planlari p ON t.plan_id = p.id
             WHERE t.durum='bekliyor' AND t.vade_tarihi BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL ? DAY)
             ORDER BY t.vade_tarihi ASC"
        );
        $rows->execute([$gun]);
        jsonCevap($rows->fetchAll());
    }

    if($tip === 'takvim') {
        $yil = intval($_GET['yil'] ?? date('Y'));
        $ay  = intval($_GET['ay']  ?? date('n'));
        $rows = $pdo->prepare(
            "SELECT t.*, p.musteri_adi, p.para_birimi
             FROM odeme_taksitleri t
             JOIN odeme_planlari p ON t.plan_id = p.id
             WHERE YEAR(t.vade_tarihi)=? AND MONTH(t.vade_tarihi)=?
             ORDER BY t.vade_tarihi ASC"
        );
        $rows->execute([$yil,$ay]);
        jsonCevap($rows->fetchAll());
    }

    if($tip === 'plan_detay') {
        $pid = intval($_GET['plan_id'] ?? 0);
        $plan = $pdo->prepare("SELECT * FROM odeme_planlari WHERE id=?");
        $plan->execute([$pid]);
        $p = $plan->fetch();
        if(!$p) jsonCevap(['hata'=>'Bulunamadı'],404);
        $taksitler = $pdo->prepare("SELECT * FROM odeme_taksitleri WHERE plan_id=? ORDER BY taksit_no");
        $taksitler->execute([$pid]);
        $p['taksitler'] = $taksitler->fetchAll();
        jsonCevap($p);
    }

    // Tüm planlar
    $rows = $pdo->query(
        "SELECT p.*,
         COUNT(t.id) as taksit_toplam,
         SUM(CASE WHEN t.durum='odendi' THEN t.tutar ELSE 0 END) as tahsil_edilen,
         SUM(CASE WHEN t.durum='bekliyor' THEN t.tutar ELSE 0 END) as bekleyen,
         SUM(CASE WHEN t.durum='gecikmis' THEN t.tutar ELSE 0 END) as gecikmis,
         COUNT(CASE WHEN t.durum='gecikmis' THEN 1 END) as gecikmis_sayi
         FROM odeme_planlari p
         LEFT JOIN odeme_taksitleri t ON p.id=t.plan_id
         GROUP BY p.id ORDER BY p.olusturma DESC"
    )->fetchAll();
    jsonCevap($rows);
    break;

// ============ YENİ PLAN + TAKSİTLER ============
case 'POST':
    $aksiyon = $i['aksiyon'] ?? 'plan';

    if($aksiyon === 'plan') {
        $ma   = trim($i['musteri_adi'] ?? '');
        $ac   = trim($i['aciklama'] ?? '');
        $tt   = floatval($i['toplam_tutar'] ?? 0);
        $ts   = intval($i['taksit_sayisi'] ?? 1);
        $bt   = $i['baslangic_tarihi'] ?? date('Y-m-d');
        $pb   = $i['para_birimi'] ?? 'TL';

        if(!$ma || $tt <= 0 || $ts < 1) jsonCevap(['hata'=>'Zorunlu alanlar eksik'],400);

        $pdo->beginTransaction();
        try {
            $pdo->prepare("INSERT INTO odeme_planlari (musteri_adi,aciklama,toplam_tutar,taksit_sayisi,baslangic_tarihi,para_birimi,olusturan) VALUES(?,?,?,?,?,?,?)")
                ->execute([$ma,$ac,$tt,$ts,$bt,$pb,$_SESSION['kadi']]);
            $pid = $pdo->lastInsertId();

            // Taksitleri otomatik oluştur
            $taksit_tutar = round($tt / $ts, 2);
            $fark = round($tt - ($taksit_tutar * $ts), 2); // son taksit fark

            $tarih = new DateTime($bt);
            for($x = 1; $x <= $ts; $x++) {
                $tutar = ($x === $ts) ? $taksit_tutar + $fark : $taksit_tutar;
                $pdo->prepare("INSERT INTO odeme_taksitleri (plan_id,taksit_no,vade_tarihi,tutar) VALUES(?,?,?,?)")
                    ->execute([$pid, $x, $tarih->format('Y-m-d'), $tutar]);
                $tarih->modify('+1 month');
            }
            $pdo->commit();
            jsonCevap(['basarili'=>true,'plan_id'=>$pid]);
        } catch(Exception $e) {
            $pdo->rollBack();
            jsonCevap(['hata'=>'Kayıt hatası: '.$e->getMessage()],500);
        }
    }

    if($aksiyon === 'taksit_olustur') {
        // Manuel tek taksit ekleme
        $pid = intval($i['plan_id'] ?? 0);
        $vt  = $i['vade_tarihi'] ?? '';
        $tur = floatval($i['tutar'] ?? 0);
        if(!$pid || !$vt || $tur <= 0) jsonCevap(['hata'=>'Eksik veri'],400);
        $no = $pdo->prepare("SELECT COALESCE(MAX(taksit_no),0)+1 FROM odeme_taksitleri WHERE plan_id=?");
        $no->execute([$pid]);
        $yeni_no = $no->fetchColumn();
        $pdo->prepare("INSERT INTO odeme_taksitleri (plan_id,taksit_no,vade_tarihi,tutar) VALUES(?,?,?,?)")
            ->execute([$pid,$yeni_no,$vt,$tur]);
        jsonCevap(['basarili'=>true]);
    }
    break;

// ============ GÜNCELLE ============
case 'PUT':
    $aksiyon = $i['aksiyon'] ?? 'taksit';

    if($aksiyon === 'taksit_durum') {
        $tid = intval($i['taksit_id'] ?? 0);
        $dur = $i['durum'] ?? 'odendi';
        if(!in_array($dur,['bekliyor','odendi','gecikmis'])) jsonCevap(['hata'=>'Geçersiz durum'],400);
        $od = ($dur==='odendi') ? date('Y-m-d H:i:s') : null;
        $pdo->prepare("UPDATE odeme_taksitleri SET durum=?, odeme_tarihi=? WHERE id=?")
            ->execute([$dur,$od,$tid]);
        jsonCevap(['basarili'=>true]);
    }

    if($aksiyon === 'taksit_duzenle') {
        $tid = intval($i['taksit_id'] ?? 0);
        $vt  = $i['vade_tarihi'] ?? '';
        $tur = floatval($i['tutar'] ?? 0);
        $not = $i['not_alani'] ?? '';
        $pdo->prepare("UPDATE odeme_taksitleri SET vade_tarihi=?, tutar=?, not_alani=? WHERE id=?")
            ->execute([$vt,$tur,$not,$tid]);
        jsonCevap(['basarili'=>true]);
    }

    if($aksiyon === 'plan_duzenle') {
        $pid = intval($i['plan_id'] ?? 0);
        $pdo->prepare("UPDATE odeme_planlari SET musteri_adi=?, aciklama=?, para_birimi=? WHERE id=?")
            ->execute([$i['musteri_adi']??'',$i['aciklama']??'',$i['para_birimi']??'TL',$pid]);
        jsonCevap(['basarili'=>true]);
    }

    // Gecikmiş taksitleri otomatik işaretle
    if($aksiyon === 'gecikmis_guncelle') {
        $pdo->query("UPDATE odeme_taksitleri SET durum='gecikmis' WHERE durum='bekliyor' AND vade_tarihi < CURDATE()");
        jsonCevap(['basarili'=>true]);
    }
    break;

// ============ SİL ============
case 'DELETE':
    $tip = $_GET['tip'] ?? 'taksit';
    $id  = intval($_GET['id'] ?? 0);
    if(!$id) jsonCevap(['hata'=>'ID eksik'],400);
    if($tip === 'plan') {
        $pdo->prepare("DELETE FROM odeme_planlari WHERE id=?")->execute([$id]);
    } else {
        $pdo->prepare("DELETE FROM odeme_taksitleri WHERE id=?")->execute([$id]);
    }
    jsonCevap(['basarili'=>true]);
    break;

default:
    jsonCevap(['hata'=>'Geçersiz'],405);
}
