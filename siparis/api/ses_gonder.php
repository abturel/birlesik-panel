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

$i=json_decode(file_get_contents('php://input'),true)??[];
$tip=preg_replace('/[^a-zA-Z0-9_\-]/','',trim($i['tip']??'')); if(!$tip) jsonCevap(['hata'=>'Ses tipi boş'],400);
$base=dirname(__DIR__).'/data'; $sf=$base.'/ses_butonlari.json'; $sounds=file_exists($sf)?json_decode(file_get_contents($sf),true):[];
$label=$tip; $aktif=true; $file=''; $stype='file';
if(is_array($sounds)){ foreach($sounds as $s){ if(($s['key']??'')===$tip){$label=$s['label']??$tip; $aktif=!empty($s['active']); $file=$s['file']??''; $stype=$s['type']??'file'; break;}}}
if(!$aktif) jsonCevap(['hata'=>'Bu ses butonu pasif'],400);
try{
 $pdo->exec("CREATE TABLE IF NOT EXISTS ses_komutlari (id INT AUTO_INCREMENT PRIMARY KEY, tip VARCHAR(40) NOT NULL, baslik VARCHAR(120) NOT NULL, mesaj TEXT NULL, dosya VARCHAR(180) NULL, olusturan VARCHAR(100) NULL, olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci");
 try{$pdo->exec("ALTER TABLE ses_komutlari ADD COLUMN dosya VARCHAR(180) NULL");}catch(Exception $e){}
 $dosya = ($stype==='file') ? $file : '';
 if($tip === 'tamamlandi'){ $rnd = kyHazirRandomSesDosyasi(); if($rnd) $dosya = $rnd; }
 $pdo->prepare("INSERT INTO ses_komutlari (tip,baslik,mesaj,dosya,olusturan) VALUES (?,?,?,?,?)")->execute([$tip,$label,trim($i['mesaj']??''),$dosya,$_SESSION['kadi']??'sistem']);
 jsonCevap(['basarili'=>true,'id'=>$pdo->lastInsertId()]);
}catch(Exception $e){jsonCevap(['hata'=>$e->getMessage()],500);}
