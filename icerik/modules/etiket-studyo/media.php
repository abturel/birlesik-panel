<?php
require_once __DIR__.'/lib.php';es_login();
$name=$_GET['file']??'';
if(!is_string($name)||!preg_match('/^[a-f0-9]{48}\.(png|jpg|webp|ttf|otf)$/',$name)){http_response_code(404);exit;}
$path=es_dir().'/'.$name;if(!is_file($path)){http_response_code(404);exit;}
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
$ext=pathinfo($name,PATHINFO_EXTENSION);header('Content-Type: '.['jpg'=>'image/jpeg','webp'=>'image/webp','png'=>'image/png','ttf'=>'font/ttf','otf'=>'font/otf'][$ext]);header('X-Content-Type-Options: nosniff');header('Cache-Control: private, max-age=86400');header('Content-Length: '.filesize($path));readfile($path);
