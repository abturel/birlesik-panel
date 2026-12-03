<?php
require_once '../config.php';

// Sadece admin
if(empty($_SESSION['uid']) || $_SESSION['rol'] !== 'admin'){
    jsonCevap(['hata'=>'Yetkisiz'], 403);
}

// Sadece POST
if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    jsonCevap(['hata'=>'Geçersiz metod'], 405);
}

$siparis_no = trim($_POST['siparis_no'] ?? '');
$urun_adi   = trim($_POST['urun_adi']   ?? '');
$urun_tipi  = trim($_POST['urun_tipi']  ?? ''); // svg veya png

if(!$siparis_no || !isset($_FILES['dosya'])){
    jsonCevap(['hata'=>'siparis_no ve dosya zorunlu'], 400);
}

// Güvenli klasör yolu
$siparis_no_safe = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $siparis_no);
$upload_dir = __DIR__ . '/../uploads/uretim/' . $siparis_no_safe . '/';

if(!is_dir($upload_dir)){
    if(!mkdir($upload_dir, 0755, true)){
        jsonCevap(['hata'=>'Klasör oluşturulamadı'], 500);
    }
}

// Dosya adı güvenli hale getir
$original_name = basename($_FILES['dosya']['name']);
$safe_name = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $original_name);
$ext = strtolower(pathinfo($safe_name, PATHINFO_EXTENSION));

// Sadece svg ve png kabul et
if(!in_array($ext, ['svg','png'])){
    jsonCevap(['hata'=>'Sadece SVG ve PNG kabul edilir'], 400);
}

$target = $upload_dir . $safe_name;

if(!move_uploaded_file($_FILES['dosya']['tmp_name'], $target)){
    jsonCevap(['hata'=>'Dosya kaydedilemedi'], 500);
}

// Veritabanına kaydet
// Tablo yoksa oluştur (ilk çalışmada)
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `urun_dosyalari` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `siparis_no` VARCHAR(30) COLLATE utf8mb4_turkish_ci NOT NULL,
        `dosya_yolu` VARCHAR(500) COLLATE utf8mb4_turkish_ci NOT NULL,
        `dosya_adi` VARCHAR(255) COLLATE utf8mb4_turkish_ci DEFAULT NULL,
        `urun_tipi` ENUM('svg','png') DEFAULT 'svg',
        `olusturan` VARCHAR(50) COLLATE utf8mb4_turkish_ci DEFAULT NULL,
        `olusturma` DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_siparis_no` (`siparis_no`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci");
} catch(Exception $e){
    // Tablo zaten varsa önemseme
}

$relative_path = 'uploads/uretim/' . $siparis_no_safe . '/' . $safe_name;

try {
    $pdo->prepare("INSERT INTO urun_dosyalari (siparis_no, dosya_yolu, dosya_adi, urun_tipi, olusturan) VALUES (?,?,?,?,?)")
        ->execute([$siparis_no, $relative_path, $urun_adi, $ext, $_SESSION['kadi']??'admin']);
} catch(Exception $e){
    // DB hatası olsa bile dosya kaydedildi, devam et
}

// Log
logKaydet($pdo, 'uretim', null, "Dosya üretildi: {$siparis_no} → {$safe_name}");

jsonCevap([
    'ok' => true,
    'dosya' => $relative_path,
    'siparis_no' => $siparis_no
]);
