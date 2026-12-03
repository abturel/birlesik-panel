<?php
require_once __DIR__ . '/../config.php';
if(empty($_SESSION['uid'])){ jsonCevap(['ok'=>0,'hata'=>'Oturum gerekli'],401); }
if($_SERVER['REQUEST_METHOD']!=='POST' || !isset($_FILES['image']) || ($_FILES['image']['error']??1)!==UPLOAD_ERR_OK){ jsonCevap(['ok'=>0],400); }
$f=$_FILES['image'];
if($f['size']>8*1024*1024){ jsonCevap(['ok'=>0,'hata'=>'Dosya çok büyük'],413); }
$izinli=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
$mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
if(!isset($izinli[$mime]) || @getimagesize($f['tmp_name'])===false){ jsonCevap(['ok'=>0,'hata'=>'Yalnız görsel'],400); }
$dir=__DIR__."/../uploads/siparis-gorselleri/";
if(!is_dir($dir)) mkdir($dir,0755,true);
$name=bin2hex(random_bytes(12)).".".$izinli[$mime];
if(!move_uploaded_file($f['tmp_name'],$dir.$name)){ jsonCevap(['ok'=>0],500); }
jsonCevap(["ok"=>1]);
