<?php
// /siparisler/uretim/api/fontlar.php

$config = dirname(__DIR__, 2) . '/config.php';
if(!file_exists($config)) die(json_encode(['hata'=>'config.php bulunamadı: '.$config]));
require_once $config;

header('Content-Type: application/json; charset=utf-8');

if(empty($_SESSION['uid']) || $_SESSION['rol'] !== 'admin'){
    http_response_code(403);
    die(json_encode(['hata'=>'Yetkisiz']));
}

// fonts/ klasörü: bu dosyanın bir üst dizini = uretim/
$fontsDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'fonts' . DIRECTORY_SEPARATOR;

// Klasör yoksa oluştur
if(!is_dir($fontsDir)){
    if(!mkdir($fontsDir, 0755, true)){
        // oluşturulamadı — üst dizin izinlerine bak
    }
}

$method = $_SERVER['REQUEST_METHOD'];

// ── GET: fonts/ klasörünü tara ──────────────────────────────
if($method === 'GET'){
    $result = [];

    if(!is_dir($fontsDir)){
        echo json_encode([]);
        exit;
    }

    $files = array_merge(
        glob($fontsDir . '*.ttf') ?: [],
        glob($fontsDir . '*.otf') ?: [],
        glob($fontsDir . '*.TTF') ?: [],
        glob($fontsDir . '*.OTF') ?: []
    );

    foreach($files as $fullPath){
        $dosyaAdi = basename($fullPath);
        $fontAdi  = pathinfo($dosyaAdi, PATHINFO_FILENAME);
        $fontAdi  = str_replace(['_','-'], ' ', $fontAdi);
        $result[] = [
            'font_adi'  => $fontAdi,
            'dosya_adi' => $dosyaAdi,
            'boyut_kb'  => (int)round(filesize($fullPath) / 1024),
        ];
    }

    usort($result, fn($a,$b) => strcmp($a['font_adi'], $b['font_adi']));
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
    exit;
}

// ── POST: Font dosyası yükle ────────────────────────────────
if($method === 'POST'){
    // Debug bilgisi
    $debug = [
        'fonts_dir'    => $fontsDir,
        'dir_exists'   => is_dir($fontsDir),
        'dir_writable' => is_writable($fontsDir),
        'files_key'    => isset($_FILES['font']) ? 'var' : 'yok',
        'upload_error' => $_FILES['font']['error'] ?? 'dosya yok',
        'php_upload_max' => ini_get('upload_max_filesize'),
        'php_post_max'   => ini_get('post_max_size'),
    ];

    if(!isset($_FILES['font'])){
        http_response_code(400);
        die(json_encode(['hata'=>'Font dosyası gönderilmedi', 'debug'=>$debug]));
    }

    $file = $_FILES['font'];

    // PHP upload hata kodları
    if($file['error'] !== UPLOAD_ERR_OK){
        $uploadErrors = [
            1=>'Dosya php.ini upload_max_filesize limitini aşıyor',
            2=>'Dosya HTML form max_file_size limitini aşıyor',
            3=>'Dosya kısmen yüklendi',
            4=>'Dosya yüklenmedi',
            6=>'Geçici klasör yok',
            7=>'Diske yazılamıyor',
            8=>'PHP eklentisi yüklemeyi durdurdu',
        ];
        http_response_code(400);
        die(json_encode([
            'hata'  => $uploadErrors[$file['error']] ?? 'Upload hatası: '.$file['error'],
            'debug' => $debug
        ]));
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if(!in_array($ext, ['ttf','otf'])){
        http_response_code(400);
        die(json_encode(['hata'=>'Sadece .ttf ve .otf kabul edilir']));
    }

    // Klasör yazılabilir mi?
    if(!is_dir($fontsDir)){
        http_response_code(500);
        die(json_encode(['hata'=>'fonts/ klasörü bulunamadı', 'yol'=>$fontsDir, 'debug'=>$debug]));
    }

    if(!is_writable($fontsDir)){
        http_response_code(500);
        die(json_encode(['hata'=>'fonts/ klasörüne yazma izni yok — chmod 755 uretim/fonts/ yapın', 'yol'=>$fontsDir, 'debug'=>$debug]));
    }

    $safeName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', basename($file['name']));
    $target   = $fontsDir . $safeName;

    if(!move_uploaded_file($file['tmp_name'], $target)){
        http_response_code(500);
        die(json_encode(['hata'=>'move_uploaded_file başarısız', 'hedef'=>$target, 'debug'=>$debug]));
    }

    $fontAdi = trim($_POST['font_adi'] ?? pathinfo($safeName, PATHINFO_FILENAME));
    echo json_encode([
        'ok'        => true,
        'font_adi'  => $fontAdi,
        'dosya_adi' => $safeName,
        'boyut_kb'  => (int)round($file['size']/1024),
        'hedef'     => $target,
    ]);
    exit;
}

// ── DELETE: fonts/ klasöründen sil ─────────────────────────
if($method === 'DELETE'){
    $dosyaAdi = basename($_GET['dosya_adi'] ?? '');
    if(!$dosyaAdi){
        http_response_code(400);
        die(json_encode(['hata'=>'dosya_adi zorunlu']));
    }

    $target = $fontsDir . $dosyaAdi;

    // Güvenlik: sadece fonts/ içinde olmalı
    $realTarget  = realpath($target);
    $realFontsDir = realpath($fontsDir);
    if($realTarget && $realFontsDir && strpos($realTarget, $realFontsDir) !== 0){
        http_response_code(403);
        die(json_encode(['hata'=>'Geçersiz yol']));
    }

    if(file_exists($target)) unlink($target);
    echo json_encode(['ok'=>true]);
    exit;
}

http_response_code(405);
echo json_encode(['hata'=>'Geçersiz metod: '.$method]);
