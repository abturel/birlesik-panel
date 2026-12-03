<?php
require_once '../config.php'; girisKontrol();
header('Content-Type: application/json; charset=utf-8');

function kyHazirRandomSesDosyasi() {
    $dir = dirname(__DIR__) . '/assets/sounds/hazir';
    if (!is_dir($dir)) return '';
    $files = glob($dir . '/*.{mp3,wav,ogg}', GLOB_BRACE);
    if (!$files || !count($files)) return '';
    $pick = $files[array_rand($files)];
    return 'hazir/' . basename($pick);
}

try{
  $pdo->exec("CREATE TABLE IF NOT EXISTS ses_komutlari (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tip VARCHAR(40) NOT NULL,
    baslik VARCHAR(120) NOT NULL,
    mesaj TEXT NULL,
    dosya VARCHAR(180) NULL,
    olusturan VARCHAR(100) NULL,
    olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci");
  try{$pdo->exec("ALTER TABLE ses_komutlari ADD COLUMN dosya VARCHAR(180) NULL");}catch(Exception $e){}
  $dosya = kyHazirRandomSesDosyasi();
  $pdo->prepare("INSERT INTO ses_komutlari (tip,baslik,mesaj,dosya,olusturan) VALUES (?,?,?,?,?)")
      ->execute(['tamamlandi','✅ Bir İş Daha Tamam','Hazır ürün kutlaması',$dosya,$_SESSION['kadi']??'sistem']);
  jsonCevap(['basarili'=>true,'dosya'=>$dosya]);
}catch(Exception $e){ jsonCevap(['hata'=>$e->getMessage()],500); }
