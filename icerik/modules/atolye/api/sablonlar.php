<?php
require_once '../config.php'; girisKontrol();
$m=$_SERVER['REQUEST_METHOD']; $i=json_decode(file_get_contents('php://input'),true)??[];
switch($m){
  case 'GET':
    $r=$pdo->query("SELECT * FROM urun_sablonlari WHERE 1=1 ORDER BY sira,urun_tipi")->fetchAll();
    foreach($r as &$x) $x['asamalar']=json_decode($x['asamalar'],true)??[];
    jsonCevap($r); break;
  case 'POST':
    if(($_SESSION['rol']??'')!=='admin') jsonCevap(['hata'=>'Yetki yok'],403);
    $ut=trim($i['urun_tipi']??''); $as=$i['asamalar']??[]; $sira=intval($i['sira']??99);
    if(!$ut||empty($as)) jsonCevap(['hata'=>'Eksik veri'],400);
    try{ $pdo->prepare("INSERT INTO urun_sablonlari(urun_tipi,asamalar,sira)VALUES(?,?,?)")->execute([$ut,json_encode($as,JSON_UNESCAPED_UNICODE),$sira]); jsonCevap(['basarili'=>true,'id'=>$pdo->lastInsertId()]); }
    catch(PDOException $e){ jsonCevap(['hata'=>'Bu ürün tipi zaten var'],409); }
    break;
  case 'PUT':
    if(($_SESSION['rol']??'')!=='admin') jsonCevap(['hata'=>'Yetki yok'],403);
    $id=intval($i['id']??0); if(!$id) jsonCevap(['hata'=>'ID eksik'],400);
    $g=[];$p=[];
    if(isset($i['urun_tipi'])&&$i['urun_tipi']){$g[]='urun_tipi=?';$p[]=$i['urun_tipi'];}
    if(isset($i['asamalar'])){$g[]='asamalar=?';$p[]=json_encode($i['asamalar'],JSON_UNESCAPED_UNICODE);}
    if(isset($i['sira'])){$g[]='sira=?';$p[]=intval($i['sira']);}
    if(empty($g)) jsonCevap(['hata'=>'Alan yok'],400);
    $p[]=$id; $pdo->prepare("UPDATE urun_sablonlari SET ".implode(',',$g)." WHERE id=?")->execute($p);
    jsonCevap(['basarili'=>true]); break;
  case 'DELETE':
    if(($_SESSION['rol']??'')!=='admin') jsonCevap(['hata'=>'Yetki yok'],403);
    $id=intval($_GET['id']??0);
    $pdo->prepare("UPDATE urun_sablonlari SET aktif=0 WHERE id=?")->execute([$id]);
    jsonCevap(['basarili'=>true]); break;
  default: jsonCevap(['hata'=>'Geçersiz'],405);
}
