<?php
require_once '../config.php'; girisKontrol();
if(($_SESSION['rol']??'')!=='admin') jsonCevap(['hata'=>'Yetki yok'],403); // yalniz admin (personelde tam_yetki olsa bile)
$m=$_SERVER['REQUEST_METHOD']; $benAdmin=(($_SESSION['rol']??'')==='admin'); $i=json_decode(file_get_contents('php://input'),true)??[];
switch($m){
  case 'GET':
    $r=$pdo->query("SELECT id,kullanici_adi,ad_soyad,rol,yetkiler,aktif,olusturma FROM kullanicilar ORDER BY rol,ad_soyad")->fetchAll();
    foreach($r as &$x) $x['yetkiler']=json_decode($x['yetkiler'],true)??[];
    jsonCevap($r); break;
  case 'POST':
    $k=trim($i['kullanici_adi']??''); $s=$i['sifre']??'';
    $a=trim($i['ad_soyad']??''); $r=$i['rol']??'personel';
    $y=$i['yetkiler']??[];
    if(!$k||!$s) jsonCevap(['hata'=>'Kullanıcı adı ve şifre zorunlu'],400);
    if(!in_array($r,['admin','personel'],true)) $r='personel';
    if($r==='admin' && !$benAdmin) jsonCevap(['hata'=>'Admin rolünü yalnız admin verebilir'],403);
    if($r==='admin') $y=['tam_yetki']; elseif(!$benAdmin && is_array($y)) $y=array_values(array_diff($y,['tam_yetki']));
    $hash=password_hash($s,PASSWORD_DEFAULT);
    try{
      $pdo->prepare("INSERT INTO kullanicilar(kullanici_adi,sifre_hash,ad_soyad,rol,yetkiler)VALUES(?,?,?,?,?)")
        ->execute([$k,$hash,$a,$r,json_encode($y,JSON_UNESCAPED_UNICODE)]);
      jsonCevap(['basarili'=>true]);
    } catch(PDOException $e){ jsonCevap(['hata'=>'Bu kullanıcı adı zaten mevcut'],409); }
    break;
  case 'PUT':
    $id=intval($i['id']??0); if(!$id) jsonCevap(['hata'=>'ID eksik'],400);
    $hs=$pdo->prepare('SELECT rol FROM kullanicilar WHERE id=?');$hs->execute([$id]);$hedefRol=$hs->fetchColumn();
    if($hedefRol==='admin' && !$benAdmin) jsonCevap(['hata'=>'Admin hesabını yalnız admin düzenleyebilir'],403);
    if(isset($i['rol']) && !in_array($i['rol'],['admin','personel'],true)) jsonCevap(['hata'=>'Geçersiz rol'],400);
    if(($i['rol']??'')==='admin' && !$benAdmin) jsonCevap(['hata'=>'Admin rolünü yalnız admin verebilir'],403);
    $g=[];$p=[];
    if(isset($i['ad_soyad'])){$g[]='ad_soyad=?';$p[]=$i['ad_soyad'];}
    if(isset($i['rol'])){$g[]='rol=?';$p[]=$i['rol'];}
    if(isset($i['yetkiler'])){
      $y=$i['yetkiler']; if(($i['rol']??'')==='admin') $y=['tam_yetki']; elseif(!$benAdmin && is_array($y)) $y=array_values(array_diff($y,['tam_yetki']));
      $g[]='yetkiler=?';$p[]=json_encode($y,JSON_UNESCAPED_UNICODE);
    }
    if(isset($i['aktif'])){$g[]='aktif=?';$p[]=intval($i['aktif']);}
    if(!empty($i['sifre'])){$g[]='sifre_hash=?';$p[]=password_hash($i['sifre'],PASSWORD_DEFAULT);}
    if(empty($g)) jsonCevap(['hata'=>'Alan yok'],400);
    $p[]=$id; $pdo->prepare("UPDATE kullanicilar SET ".implode(',',$g)." WHERE id=?")->execute($p);
    jsonCevap(['basarili'=>true]); break;
  case 'DELETE':
    $id=intval($_GET['id']??0);
    if($id===$_SESSION['uid']) jsonCevap(['hata'=>'Kendinizi silemezsiniz'],400);
    $hs=$pdo->prepare('SELECT rol FROM kullanicilar WHERE id=?');$hs->execute([$id]);
    if($hs->fetchColumn()==='admin' && !$benAdmin) jsonCevap(['hata'=>'Admin hesabını yalnız admin silebilir'],403);
    $pdo->prepare("DELETE FROM kullanicilar WHERE id=?")->execute([$id]);
    jsonCevap(['basarili'=>true]); break;
  default: jsonCevap(['hata'=>'Geçersiz'],405);
}
