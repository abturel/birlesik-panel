<?php
// Public, unguessable image URL: no session or database required.
$file=$_GET['file']??'';if(!is_string($file)||!preg_match('/^[a-f0-9]{48}\.(jpg|png|webp)$/',$file)){http_response_code(404);exit;}
$path=dirname(__DIR__,2).'/storage/urun-asistani/'.$file;if(!is_file($path)){http_response_code(404);exit;}$ext=pathinfo($file,PATHINFO_EXTENSION);header('Content-Type: image/'.($ext==='jpg'?'jpeg':$ext));header('X-Content-Type-Options: nosniff');header('Content-Security-Policy: default-src \'none\'');header('Cache-Control: public,max-age=31536000,immutable');header('Content-Length: '.filesize($path));readfile($path);
