<?php
require_once __DIR__.'/lib.php';es_login();$newFile=null;
try{
 $action=$_GET['action']??'load';
 if($_SERVER['REQUEST_METHOD']==='GET'){
  if($action==='load'){if(!es_ready())es_out(['ok'=>true,'installed'=>false]);$templates=db()->query('SELECT * FROM ky_label_templates WHERE archived=0 ORDER BY name')->fetchAll();foreach($templates as &$t){$t['scene']=json_decode($t['scene'],true);}unset($t);es_out(['ok'=>true,'installed'=>true,'templates'=>$templates,'fonts'=>db()->query("SELECT file,name FROM ky_label_assets WHERE kind='font' ORDER BY name")->fetchAll(),'projects'=>db()->query('SELECT id,name,version,updated_at FROM ky_label_projects ORDER BY updated_at DESC,id DESC')->fetchAll()]);}
  if($action==='project'){$st=db()->prepare('SELECT * FROM ky_label_projects WHERE id=?');$st->execute([(int)($_GET['id']??0)]);$row=$st->fetch();if(!$row)throw new InvalidArgumentException('Çalışma bulunamadı.');$row['document']=json_decode($row['document'],true);es_out(['ok'=>true,'project'=>$row]);}
  throw new InvalidArgumentException('İşlem bulunamadı.');
 }
 if($_SERVER['REQUEST_METHOD']!=='POST')es_out(['ok'=>false,'error'=>'Yöntem desteklenmiyor.'],405);
 $token=$_SERVER['HTTP_X_CSRF_TOKEN']??'';if(!$token||!hash_equals(csrf_token(),$token))es_out(['ok'=>false,'error'=>'Oturumu yenileyin.'],403);
 $upload=in_array($action,['template_upload','font_upload','image_upload'],true);if($upload)$v=$_POST;else{$body=file_get_contents('php://input');if(strlen($body)>6000000)throw new InvalidArgumentException('Çalışma verisi çok büyük.');$v=json_decode($body,true);}if(!is_array($v))throw new InvalidArgumentException('İstek geçersiz.');
 if($action==='install'){foreach(explode(';',file_get_contents(__DIR__.'/migrations/install.sql')) as $q)if(trim($q))db()->exec($q);es_upgrade();es_out(['ok'=>true]);}
 if(!es_ready())throw new InvalidArgumentException('Önce kurulumu tamamlayın.');
 if($action==='ai_alan'){require_once __DIR__.'/ai-alan.php';try{$r=es_ai_alan((string)($v['image']??''));}catch(RuntimeException $e){es_out(['ok'=>false,'error'=>$e->getMessage()],400);}es_out(['ok'=>true]+$r);} // dosyadan sablon: PNG/JPG alan tahmini (ucretli; yalniz dugmeyle)
 if($upload){
  $name=es_name($v['name']??'');$file=$_FILES['file']??null;if(!$file||is_array($file['tmp_name'])||$file['error']!==UPLOAD_ERR_OK||$file['size']>10000000||$file['size']<12)throw new InvalidArgumentException('Dosya yüklenemedi. En fazla 10 MB kullanın.');
  $kind=$action==='font_upload'?'font':'image';
  if($kind==='image'){$info=@getimagesize($file['tmp_name']);$ext=[IMAGETYPE_PNG=>'png',IMAGETYPE_JPEG=>'jpg',IMAGETYPE_WEBP=>'webp'][$info[2]??0]??null;if(!$info||!$ext||$info[0]*$info[1]>16000000||($action==='template_upload'&&$ext!=='png'))throw new InvalidArgumentException('En fazla 16 megapiksel PNG, JPEG veya WebP yükleyin. Şablon zemininde PNG kullanın.');}
  else{$h=fopen($file['tmp_name'],'rb');$sig=fread($h,4);fclose($h);if(!in_array($sig,["\x00\x01\x00\x00",'OTTO'],true))throw new InvalidArgumentException('Geçerli bir TTF veya OTF font yükleyin.');$ext=$sig==='OTTO'?'otf':'ttf';}
  if(!is_dir(es_dir())&&!mkdir(es_dir(),0750,true))throw new RuntimeException('storage');$stored=bin2hex(random_bytes(24)).'.'.$ext;$newFile=es_dir().'/'.$stored;if(!move_uploaded_file($file['tmp_name'],$newFile))throw new RuntimeException('upload');
  db()->beginTransaction();db()->prepare('INSERT INTO ky_label_assets(file,kind,name) VALUES(?,?,?)')->execute([$stored,$kind,$name]);
  if($action==='template_upload'){$raw=json_decode($v['scene']??'{}',true);if(!is_array($raw))throw new InvalidArgumentException('Şablon verisi geçersiz.');$raw['background']=$stored;$scene=es_scene($raw,es_assets());db()->prepare('INSERT INTO ky_label_templates(name,scene) VALUES(?,?)')->execute([$name,json_encode($scene,JSON_UNESCAPED_UNICODE)]);$id=(int)db()->lastInsertId();}
  db()->commit();$newFile=null;es_out(['ok'=>true,'id'=>$id??null,'file'=>$stored,'width'=>$info[0]??null,'height'=>$info[1]??null]);
 }
 if($action==='template_save'){
  db()->beginTransaction();$name=es_name($v['name']??'');$scene=es_scene($v['scene']??null,es_assets());$id=(int)($v['id']??0);
  if($id){$st=db()->prepare('UPDATE ky_label_templates SET name=?,scene=?,version=version+1 WHERE id=? AND version=? AND archived=0');$st->execute([$name,json_encode($scene,JSON_UNESCAPED_UNICODE),$id,es_version($v['version']??null)]);if(!$st->rowCount()){$check=db()->prepare('SELECT name,scene FROM ky_label_templates WHERE id=? AND archived=0');$check->execute([$id]);$current=$check->fetch();if(!$current||$current['name']!==$name||$current['scene']!==json_encode($scene,JSON_UNESCAPED_UNICODE)){db()->rollBack();es_out(['ok'=>false,'error'=>'Şablon başka bir ekranda değişmiş. Listeyi yenileyip tekrar deneyin.'],409);}}}
  else{db()->prepare('INSERT INTO ky_label_templates(name,scene) VALUES(?,?)')->execute([$name,json_encode($scene,JSON_UNESCAPED_UNICODE)]);$id=(int)db()->lastInsertId();}
  $get=db()->prepare('SELECT version FROM ky_label_templates WHERE id=?');$get->execute([$id]);$version=(int)$get->fetchColumn();db()->commit();es_out(['ok'=>true,'id'=>$id,'version'=>$version]);
 }
 if($action==='template_archive'){$st=db()->prepare('UPDATE ky_label_templates SET archived=1,version=version+1 WHERE id=? AND version=?');$st->execute([(int)($v['id']??0),es_version($v['version']??null)]);if(!$st->rowCount())es_out(['ok'=>false,'error'=>'Şablon değişmiş. Listeyi yenileyin.'],409);es_out(['ok'=>true]);}
 if($action==='project_save'){
  $name=es_name($v['name']??'');$doc=es_document($v['document']??null,es_assets());$json=json_encode($doc,JSON_UNESCAPED_UNICODE);if(strlen($json)>5000000)throw new InvalidArgumentException('Çalışma çok büyük. Sayfaları ayrı çalışmalara bölün.');$id=(int)($v['id']??0);$key=es_text($v['client_key']??'',80);if(!preg_match('/^[a-zA-Z0-9_-]{1,80}$/',$key))throw new InvalidArgumentException('Çalışma kimliği geçersiz.');
  db()->beginTransaction();
  if($id){$version=es_version($v['version']??null);$st=db()->prepare('SELECT * FROM ky_label_projects WHERE id=? FOR UPDATE');$st->execute([$id]);$row=$st->fetch();if(!$row)throw new InvalidArgumentException('Çalışma bulunamadı.');if((int)$row['version']!==$version){if($row['name']!==$name||$row['document']!==$json){db()->rollBack();es_out(['ok'=>false,'error'=>'Çalışma başka bir ekranda değişti. Otomatik kayıt durdu; değişikliklerin burada korunuyor. Kopya kaydet ile ayrı kaydet.'],409);}$version=(int)$row['version'];}else{$version++;db()->prepare('UPDATE ky_label_projects SET name=?,document=?,version=? WHERE id=?')->execute([$name,$json,$version,$id]);}}
  else{db()->prepare('INSERT INTO ky_label_projects(client_key,name,document) VALUES(?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)')->execute([$key,$name,$json]);$id=(int)db()->lastInsertId();$st=db()->prepare('SELECT name,document,version FROM ky_label_projects WHERE id=? FOR UPDATE');$st->execute([$id]);$row=$st->fetch();if($row['name']!==$name||$row['document']!==$json){db()->rollBack();es_out(['ok'=>false,'error'=>'Bu taslak daha önce kaydedilmiş. Kopya kaydet ile ayrı bir çalışma oluştur.'],409);}$version=(int)$row['version'];}
  db()->commit();es_out(['ok'=>true,'id'=>$id,'version'=>$version]);
 }
 throw new InvalidArgumentException('İşlem bulunamadı.');
}catch(Throwable $e){try{if(db()->inTransaction())db()->rollBack();}catch(Throwable $ignored){}if($newFile&&is_file($newFile))unlink($newFile);es_out(['ok'=>false,'error'=>$e instanceof InvalidArgumentException?$e->getMessage():($e instanceof PDOException&&$e->getCode()==='23000'?'Bu şablon adı zaten var. Farklı bir ad girin.':'İşlem tamamlanamadı. Sunucu kurulumu, yükleme sınırı ve klasör izinlerini kontrol edin.')],400);}
