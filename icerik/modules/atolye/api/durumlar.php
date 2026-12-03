<?php
require_once '../config.php'; girisKontrol();
$m=$_SERVER['REQUEST_METHOD']; $i=json_decode(file_get_contents('php://input'),true)??[];
switch($m){
  case 'GET':
    jsonCevap($pdo->query("SELECT * FROM durumlar WHERE aktif=1 ORDER BY sira,ad")->fetchAll()); break;
  case 'POST':
    if(($_SESSION['rol']??'')!=='admin') jsonCevap(['hata'=>'Yetki yok'],403);
    $ad=trim($i['ad']??''); if(!$ad) jsonCevap(['hata'=>'Ad zorunlu'],400);
    $pdo->prepare("INSERT INTO durumlar(ad,renk,ikon,listeden_dus,sira)VALUES(?,?,?,?,?)")
      ->execute([$ad,$i['renk']??'#888',$i['ikon']??'⚪',$i['listeden_dus']??0,intval($i['sira']??99)]);
    jsonCevap(['basarili'=>true,'id'=>$pdo->lastInsertId()]); break;
  case 'PUT':
    if(($_SESSION['rol']??'')!=='admin') jsonCevap(['hata'=>'Yetki yok'],403);
    $id=intval($i['id']??0); if(!$id) jsonCevap(['hata'=>'ID eksik'],400);
    $g=[];$p=[];
    foreach(['ad','renk','ikon'] as $f){ if(isset($i[$f])){$g[]="$f=?";$p[]=$i[$f];} }
    foreach(['listeden_dus','sira'] as $f){ if(isset($i[$f])){$g[]="$f=?";$p[]=intval($i[$f]);} }
    if(empty($g)) jsonCevap(['hata'=>'Alan yok'],400);
    $p[]=$id; $pdo->prepare("UPDATE durumlar SET ".implode(',',$g)." WHERE id=?")->execute($p);
    jsonCevap(['basarili'=>true]); break;
  case 'DELETE':
    if(($_SESSION['rol']??'')!=='admin') jsonCevap(['hata'=>'Yetki yok'],403);
    $id=intval($_GET['id']??0);
    $pdo->prepare("UPDATE durumlar SET aktif=0 WHERE id=?")->execute([$id]);
    jsonCevap(['basarili'=>true]); break;
  default: jsonCevap(['hata'=>'Geçersiz'],405);
}
