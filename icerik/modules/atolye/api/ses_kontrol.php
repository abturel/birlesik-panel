<?php
require_once '../config.php'; girisKontrol();
header('Content-Type: application/json; charset=utf-8');
$son=intval($_GET['son']??0);
try{
 $pdo->exec("CREATE TABLE IF NOT EXISTS ses_komutlari (id INT AUTO_INCREMENT PRIMARY KEY, tip VARCHAR(40) NOT NULL, baslik VARCHAR(120) NOT NULL, mesaj TEXT NULL, dosya VARCHAR(180) NULL, olusturan VARCHAR(100) NULL, olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci");
 try{$pdo->exec("ALTER TABLE ses_komutlari ADD COLUMN dosya VARCHAR(180) NULL");}catch(Exception $e){}
 $st=$pdo->prepare("SELECT id,tip,baslik,mesaj,dosya,olusturan,olusturma FROM ses_komutlari WHERE id>? ORDER BY id ASC LIMIT 5"); $st->execute([$son]); jsonCevap($st->fetchAll());
}catch(Exception $e){jsonCevap(['hata'=>$e->getMessage()],500);}
