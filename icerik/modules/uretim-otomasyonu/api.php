<?php
require_once __DIR__.'/lib.php';
header('X-Content-Type-Options: nosniff');
$action=$_GET['action']??'';
try {
 if($action==='status'){uo_json(['ready'=>uo_ready(),'admin'=>uo_admin(),'adminConfigured'=>uo_ready()?boolval(uo_setting('admin_hash')):false]);}
 if($_SERVER['REQUEST_METHOD']!=='POST' && $action!=='list')uo_json(['error'=>'Yöntem geçersiz'],405);
 if($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals((string)uo_csrf(),(string)($_SERVER['HTTP_X_CSRF_TOKEN']??'')))uo_json(['error'=>'CSRF doğrulaması başarısız'],403);
 $input=json_decode(file_get_contents('php://input'),true)??[];
 if($action==='install'){
  if(uo_ready())uo_json(['ok'=>true]);
  $pin=(string)($input['pin']??'');if(strlen($pin)<8)uo_json(['error'=>'İlk yönetici parolası en az 8 karakter olmalı'],422);
  db()->exec('CREATE TABLE IF NOT EXISTS ky_uo_settings (`key` VARCHAR(80) PRIMARY KEY, value TEXT NOT NULL) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
  db()->exec('CREATE TABLE IF NOT EXISTS ky_uo_templates (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, title VARCHAR(150) NOT NULL, kind VARCHAR(12) NOT NULL, color VARCHAR(20) NOT NULL, width_mm DECIMAL(9,2) NOT NULL, height_mm DECIMAL(9,2) NOT NULL, scene LONGTEXT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
  $q=db()->prepare('INSERT INTO ky_uo_settings (`key`,value) VALUES (?,?) ON DUPLICATE KEY UPDATE value=value');$q->execute(['admin_hash',password_hash($pin,PASSWORD_DEFAULT)]);uo_json(['ok'=>true]);
 }
 if(!uo_ready())uo_json(['error'=>'Kurulum gerekli'],409);
 if($action==='login'){$pin=(string)($input['pin']??'');if(password_verify($pin,(string)uo_setting('admin_hash'))){$_SESSION['ky_uo_admin']=true;session_regenerate_id(true);uo_json(['ok'=>true]);}uo_json(['error'=>'Parola hatalı'],403);}
 if($action==='logout'){unset($_SESSION['ky_uo_admin']);uo_json(['ok'=>true]);}
 if($action==='list'){$rows=db()->query('SELECT id,title,kind,color,width_mm,height_mm,scene FROM ky_uo_templates ORDER BY kind,title,id')->fetchAll(PDO::FETCH_ASSOC);foreach($rows as &$row){$row['scene']=json_decode($row['scene'],true)?:[];}uo_json(['templates'=>$rows,'admin'=>uo_admin()]);}
 if(!uo_admin())uo_json(['error'=>'Yönetici yetkisi gerekli'],403);
 if($action==='save'){
  $id=(int)($input['id']??0);$title=trim((string)($input['title']??''));$kind=(string)($input['kind']??'');$color=(string)($input['color']??'Gold');$w=(float)($input['width_mm']??0);$h=(float)($input['height_mm']??0);$scene=$input['scene']??null;
  if(mb_strlen($title)>150||$title===''||!in_array($kind,['folyo','etiket'],true)||!in_array($color,['Gold','Gümüş','Siyah','Beyaz'],true)||$w<5||$w>500||$h<5||$h>1000||!is_array($scene))uo_json(['error'=>'Şablon alanları geçersiz'],422);
  if(count($scene)>60)uo_json(['error'=>'En fazla 60 öğe'],422);
  $clean=[];
  foreach($scene as $e){if(!is_array($e)||!in_array($e['type']??'', ['text','rect'],true))uo_json(['error'=>'Öğe tipi geçersiz'],422);
   $x=(float)($e['x']??0);$y=(float)($e['y']??0);$size=(float)($e['size']??0);if(abs($x)>2000||abs($y)>2000||$size<1||$size>200)uo_json(['error'=>'Öğe ölçüsü geçersiz'],422);
   $fill=(string)($e['fill']??'#000000');if(!preg_match('/^#[0-9a-fA-F]{6}$/',$fill))uo_json(['error'=>'Renk geçersiz'],422);
   $binding=(string)($e['binding']??'static');if(!in_array($binding,['static','name1','name2','names','linked','date','initial1','initial2'],true))uo_json(['error'=>'Alan eşleşmesi geçersiz'],422);
   $font=(string)($e['font']??'serif');if(!in_array($font,['serif','script'],true))uo_json(['error'=>'Font geçersiz'],422);
   $text=mb_substr((string)($e['text']??''),0,200);
   $clean[]=['type'=>$e['type'],'x'=>$x,'y'=>$y,'size'=>$size,'fill'=>$fill,'binding'=>$binding,'font'=>$font,'text'=>$text,'width'=>max(1,min(500,(float)($e['width']??20))),'height'=>max(1,min(1000,(float)($e['height']??10))),'layout'=>in_array(($e['layout']??'vertical'),['horizontal','vertical'],true)?$e['layout']:'vertical','ampRatio'=>max(0.1,min(2,(float)($e['ampRatio']??0.8))),'gap'=>max(0,min(50,(float)($e['gap']??1))),'name2Ratio'=>max(0.2,min(3,(float)($e['name2Ratio']??1))),'ampDx'=>max(-500,min(500,(float)($e['ampDx']??0))),'ampDy'=>max(-500,min(500,(float)($e['ampDy']??0))),'ampFont'=>in_array(($e['ampFont']??$font),['serif','script'],true)?($e['ampFont']??$font):$font];
  }
  $json=json_encode($clean,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  if($id){$q=db()->prepare('UPDATE ky_uo_templates SET title=?,kind=?,color=?,width_mm=?,height_mm=?,scene=? WHERE id=?');$q->execute([$title,$kind,$color,$w,$h,$json,$id]);if(!$q->rowCount()){$q=db()->prepare('SELECT id FROM ky_uo_templates WHERE id=?');$q->execute([$id]);if(!$q->fetch())uo_json(['error'=>'Şablon bulunamadı'],404);}}
  else {$q=db()->prepare('INSERT INTO ky_uo_templates (title,kind,color,width_mm,height_mm,scene) VALUES (?,?,?,?,?,?)');$q->execute([$title,$kind,$color,$w,$h,$json]);$id=(int)db()->lastInsertId();}uo_json(['ok'=>true,'id'=>$id]);
 }
 if($action==='delete'){$q=db()->prepare('DELETE FROM ky_uo_templates WHERE id=?');$q->execute([(int)($input['id']??0)]);uo_json(['ok'=>true]);}
 uo_json(['error'=>'Bilinmeyen işlem'],404);
}catch(Throwable $e){error_log('KY Uretim Otomasyonu: '.$e->getMessage());uo_json(['error'=>'Sunucu işlemi tamamlanamadı'],500);}
