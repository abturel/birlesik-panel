<?php
require_once '../config.php';
if (empty($_SESSION['uid']) || ($_SESSION['rol'] ?? '') !== 'admin') {
    jsonCevap(['hata' => 'Yetkisiz erişim'], 403);
}

try {
    $gun = intval($_GET['gun'] ?? 7);
    if ($gun < 1) $gun = 7;
    if ($gun > 30) $gun = 30;

    // Bekleyen ama tarihi geçmiş taksitleri ödeme sistemindeki mantıkla güncelle.
    $pdo->query("UPDATE odeme_taksitleri SET durum='gecikmis' WHERE durum='bekliyor' AND vade_tarihi < CURDATE()");

    $st = $pdo->prepare("SELECT
            t.id,
            t.plan_id,
            t.taksit_no,
            t.vade_tarihi,
            t.tutar,
            t.durum,
            DATEDIFF(t.vade_tarihi, CURDATE()) AS gun_farki,
            p.musteri_adi,
            p.aciklama,
            p.para_birimi
        FROM odeme_taksitleri t
        JOIN odeme_planlari p ON p.id = t.plan_id
        WHERE t.durum IN ('bekliyor','gecikmis')
          AND t.vade_tarihi <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
        ORDER BY
          CASE WHEN t.vade_tarihi < CURDATE() THEN 0 ELSE 1 END ASC,
          t.vade_tarihi ASC,
          t.id ASC
        LIMIT 30");
    $st->execute([$gun]);
    jsonCevap($st->fetchAll());
} catch (Exception $e) {
    jsonCevap(['hata' => 'Yaklaşan ödemeler alınamadı: '.$e->getMessage()], 500);
}
