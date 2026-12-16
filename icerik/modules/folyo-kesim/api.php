<?php
require_once __DIR__.'/lib.php';require_once __DIR__.'/../../app/folyo.php';folyo_login();
$action=$_GET['action']??'load';$studyo=folyo_studyo();
if($studyo==='tepsi'){folyo_studyo_tohumla(db());folyo_dogrulama_isaretle(db());} // tepsi studyosunun baslangic sablonlari (bir kez; app/folyo.php)
try {
 if($_SERVER['REQUEST_METHOD']==='POST')verify_csrf();
 elseif(!in_array($action,['load','font','turler'],true))folyo_out(['ok'=>false,'error'=>'POST gerekli.'],405);
 if($action==='turler'){ // dosyadan sablon: bu studyonun folyo kalemleri (kaleme baglamak icin)
  $st=db()->prepare("SELECT t.id, t.ad, t.ikas_alan, t.sablon_id, f.title sablon FROM folyo_tur t LEFT JOIN folyo_templates f ON f.id=t.sablon_id WHERE t.aktif=1 AND t.grup IN (?, 'genel') ORDER BY t.sira, t.id");$st->execute([$studyo]);folyo_out(['ok'=>true,'turler'=>$st->fetchAll()]);
 }
 if($action==='font'){
  $id=(int)($_GET['id']??0);$s=db()->prepare('SELECT filename FROM folyo_fonts WHERE id=?');$s->execute([$id]);$f=$s->fetchColumn();
  if(!$f||!preg_match('/^[a-f0-9]{32}\.(ttf|otf)$/',$f))folyo_out(['ok'=>false,'error'=>'Font bulunamadı.'],404);
  $p=folyo_fonts_dir().'/'.$f;if(!is_file($p))folyo_out(['ok'=>false,'error'=>'Font dosyası eksik.'],404);
  header('Content-Type: application/octet-stream');header('X-Content-Type-Options: nosniff');header('Cache-Control: private, max-age=3600');readfile($p);exit;
 }
 if($action==='load'){
  folyo_clean();$st=db()->prepare('SELECT id,title,data FROM folyo_templates WHERE studyo=? ORDER BY title');$st->execute([$studyo]);$templates=$st->fetchAll();foreach($templates as &$t){$t['data']=folyo_upgrade_template(json_decode($t['data'],true));}unset($t);
  $st=db()->prepare('SELECT * FROM folyo_jobs WHERE studyo=? ORDER BY id DESC');$st->execute([$studyo]);$jobs=$st->fetchAll();foreach($jobs as &$j){$j['template_data']=json_decode($j['template_data'],true);}unset($j);
  folyo_out(['ok'=>true,'settings'=>folyo_settings(),'fonts'=>(function($s){$q=db()->prepare('SELECT id,name FROM folyo_fonts WHERE studyo IS NULL OR studyo=? ORDER BY name');$q->execute([$s]);return $q->fetchAll();})($studyo),'studyo'=>$studyo,'studyo_ad'=>FOLYO_STUDYOLAR[$studyo],'templates'=>$templates,'jobs'=>$jobs]);
 }
 if($action==='font_upload'){
  $f=$_FILES['font']??null;if(!$f||$f['error']!==UPLOAD_ERR_OK)throw new InvalidArgumentException('Font yüklenemedi. Sunucunun dosya boyutu sınırını kontrol edin.');
  if($f['size']>15000000)throw new InvalidArgumentException('Font en fazla 15 MB olabilir.');
  $ext=strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));if(!in_array($ext,['ttf','otf'],true))throw new InvalidArgumentException('TTF veya OTF yükleyin.');
  $signature=file_get_contents($f['tmp_name'],false,null,0,4);if(!in_array($signature,["\x00\x01\x00\x00",'OTTO','true'],true))throw new InvalidArgumentException('Geçerli bir TTF/OTF değil.');
  $name=folyo_string($_POST['name']??pathinfo($f['name'],PATHINFO_FILENAME),120);if(!$name)throw new InvalidArgumentException('Font adı gerekli.');
  $file=bin2hex(random_bytes(16)).'.'.$ext;$path=folyo_fonts_dir().'/'.$file;if(!move_uploaded_file($f['tmp_name'],$path))throw new RuntimeException('Font kaydedilemedi.');
  try{$s=db()->prepare('INSERT INTO folyo_fonts(name,filename,studyo) VALUES(?,?,?)');$s->execute([$name,$file,!empty($_POST['ortak'])?null:$studyo]);}catch(Throwable $e){unlink($path);throw $e;}
  folyo_out(['ok'=>true,'id'=>(int)db()->lastInsertId()]);
 }
 $raw=file_get_contents('php://input');if(strlen($raw)>10000000)throw new InvalidArgumentException('İstek çok büyük.');$v=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
 if($action==='settings'){
  $s=array_merge(folyo_settings(),['width'=>folyo_num($v['width']??140,20,2000),'gap'=>folyo_num($v['gap']??3,0,50),'margin'=>folyo_num($v['margin']??2,0,50),'rotate'=>!empty($v['rotate']),'retention'=>(int)folyo_num($v['retention']??30,1,365)]);
  if($s['margin']*2>=$s['width'])throw new InvalidArgumentException('Kenar payı folyo eninden küçük olmalı.');
  db()->prepare('UPDATE folyo_settings SET data=? WHERE id=?')->execute([json_encode($s),folyo_ayar_id()]);folyo_clean();folyo_out(['ok'=>true]);
 }
 if($action==='organization'){
  if(!is_array($v['groups']??null)||count($v['groups'])>200||!is_array($v['templates']??null)||count($v['templates'])>3000)throw new InvalidArgumentException('Grup veya sıralama geçersiz.');
  $groups=[];foreach($v['groups'] as $g){$g=folyo_string($g,120);if($g!==''&&!in_array($g,$groups,true))$groups[]=$g;}
  db()->beginTransaction();$settings=folyo_settings();$settings['template_groups']=$groups;db()->prepare('UPDATE folyo_settings SET data=? WHERE id=?')->execute([json_encode($settings,JSON_UNESCAPED_UNICODE),folyo_ayar_id()]);
  foreach($v['templates'] as $rank=>$item){$cat=folyo_string($item['category']??'',120);if($cat!==''&&!in_array($cat,$groups,true))throw new InvalidArgumentException('Grup bulunamadı.');$st=db()->prepare('SELECT data FROM folyo_templates WHERE id=?');$st->execute([(int)$item['id']]);$raw=$st->fetchColumn();if(!$raw)throw new InvalidArgumentException('Şablon bulunamadı.');$d=json_decode($raw,true);$d['category']=$cat;$d['rank']=$rank;db()->prepare('UPDATE folyo_templates SET data=? WHERE id=?')->execute([json_encode($d,JSON_UNESCAPED_UNICODE),(int)$item['id']]);}db()->commit();folyo_out(['ok'=>true]);
 }
 if($action==='template_save'){
  $title=folyo_string($v['title']??'',160);if(!$title)throw new InvalidArgumentException('Şablon adı gerekli.');$data=json_encode(folyo_template($v['data']),JSON_UNESCAPED_UNICODE);$id=(int)($v['id']??0);
  if($id){$s=db()->prepare('UPDATE folyo_templates SET title=?,data=? WHERE id=? AND studyo=?');$s->execute([$title,$data,$id,$studyo]);
   // olcu degisince kuyruktaki/bekleyen kalemler yeni olcuyle (kesilmis isler degismez)
   $q=db()->prepare("SELECT k.id FROM siparis_folyo k JOIN folyo_tur t ON t.id=k.tur_id WHERE t.sablon_id=? AND k.durum IN ('bekliyor','kuyrukta')");$q->execute([$id]);foreach($q->fetchAll(PDO::FETCH_COLUMN) as $k)folyo_kalem_senkron(db(),(int)$k);}
  else{$s=db()->prepare('INSERT INTO folyo_templates(title,data,studyo) VALUES(?,?,?)');$s->execute([$title,$data,$studyo]);$id=(int)db()->lastInsertId();}
  folyo_out(['ok'=>true,'id'=>$id]);
 }
 if($action==='tur_bagla'){ // dosyadan sablon: sablonu bir folyo kalemine (ture) bagla; kuyruktaki/bekleyen kalemler yeni sablonla
  $sid=(int)($v['sablon_id']??0);$tid=(int)($v['tur_id']??0);
  $st=db()->prepare('SELECT 1 FROM folyo_templates WHERE id=? AND studyo=?');$st->execute([$sid,$studyo]);if(!$st->fetchColumn())throw new InvalidArgumentException('Şablon bulunamadı.');
  $st=db()->prepare('UPDATE folyo_tur SET sablon_id=? WHERE id=?');$st->execute([$sid,$tid]);if(!$st->rowCount()){$c=db()->prepare('SELECT 1 FROM folyo_tur WHERE id=?');$c->execute([$tid]);if(!$c->fetchColumn())throw new InvalidArgumentException('Kalem bulunamadı.');}
  $q=db()->prepare("SELECT id FROM siparis_folyo WHERE tur_id=? AND durum IN ('bekliyor','kuyrukta')");$q->execute([$tid]);foreach($q->fetchAll(PDO::FETCH_COLUMN) as $k)folyo_kalem_senkron(db(),(int)$k);
  folyo_out(['ok'=>true]);
 }
 if($action==='template_delete'){db()->prepare('DELETE FROM folyo_templates WHERE id=?')->execute([(int)$v['id']]);folyo_out(['ok'=>true]);}
 if($action==='jobs_add'){
  [$a,$b]=folyo_names($v);$date=folyo_string($v['date']??'',80);
  if(empty($v['items'])||count($v['items'])>150)throw new InvalidArgumentException('Şablon seçin.');
  $label=folyo_label($v);$color=folyo_color($v['color']??'gold');$batch=bin2hex(random_bytes(16));db()->beginTransaction();foreach($v['items'] as $i){$qty=(int)folyo_num($i['quantity']??1,1,100);$s=db()->prepare('SELECT title,data FROM folyo_templates WHERE id=?');$s->execute([(int)$i['id']]);$t=$s->fetch();if(!$t)throw new InvalidArgumentException('Şablon bulunamadı.');
   db()->prepare('INSERT INTO folyo_jobs(name1,name2,date_text,template_title,template_data,quantity,studyo) VALUES(?,?,?,?,?,?,?)')->execute([$a,$b,$date,$t['title'],json_encode(array_merge(folyo_upgrade_template(json_decode($t['data'],true)),['source_id'=>(int)$i['id'],'batch_id'=>$batch,'color'=>$color,'label'=>$label]),JSON_UNESCAPED_UNICODE),$qty,$studyo]);
  }db()->commit();folyo_out(['ok'=>true]);
 }
 if($action==='job_update'){
  $q=(int)folyo_num($v['quantity']??1,1,100);[$a,$b]=folyo_names($v);$date=folyo_string($v['date']??'',80);
  $st=db()->prepare("SELECT * FROM folyo_jobs WHERE id=? AND status='pending'");$st->execute([(int)$v['id']]);$old=$st->fetch();if(!$old)throw new InvalidArgumentException('Bekleyen iş bulunamadı.');
  $original=json_decode($old['template_data'],true);$data=$original;$title=$old['template_title'];$batch=$data['batch_id']??null;$color=array_key_exists('color',$v)?folyo_color($v['color']):($data['color']??'');
  if(!empty($v['template_id'])){
   $tid=(int)$v['template_id'];$st=db()->prepare('SELECT title,data FROM folyo_templates WHERE id=?');$st->execute([$tid]);$t=$st->fetch();if(!$t)throw new InvalidArgumentException('Güncel şablon bulunamadı.');
   $data=folyo_upgrade_template(json_decode($t['data'],true));$data['source_id']=$tid;$title=$t['title'];
  }
  if($batch!==null)$data['batch_id']=$batch;$data['color']=$color;$label=array_key_exists('label_code',$v)?folyo_label($v):($original['label']??['code'=>'','pages'=>1]);$data['label']=$label;db()->beginTransaction();
  db()->prepare("UPDATE folyo_jobs SET name1=?,name2=?,date_text=?,quantity=?,template_title=?,template_data=? WHERE id=? AND status='pending'")->execute([$a,$b,$date,$q,$title,json_encode($data,JSON_UNESCAPED_UNICODE),(int)$v['id']]);
  if(array_key_exists('color',$v)||array_key_exists('label_code',$v)){
   $rows=db()->query("SELECT * FROM folyo_jobs WHERE status='pending'")->fetchAll();foreach($rows as $row){$meta=json_decode($row['template_data'],true);$same=$batch!==null?($meta['batch_id']??null)===$batch:(!isset($meta['batch_id'])&&$row['name1']===$old['name1']&&$row['name2']===$old['name2']&&$row['date_text']===$old['date_text']&&$row['created_at']===$old['created_at']);if(!$same)continue;if(array_key_exists('color',$v))$meta['color']=$color;if(array_key_exists('label_code',$v))$meta['label']=$label;db()->prepare('UPDATE folyo_jobs SET template_data=? WHERE id=?')->execute([json_encode($meta,JSON_UNESCAPED_UNICODE),$row['id']]);}
  }db()->commit();
  folyo_out(['ok'=>true]);
 }
 if(in_array($action,['jobs_cut','jobs_restore','jobs_delete'],true)){
  $ids=array_values(array_unique(array_map('intval',$v['ids']??[])));if(!$ids||count($ids)>2000)throw new InvalidArgumentException('Kayıt seçin.');$in=implode(',',array_fill(0,count($ids),'?'));
  $sipler=$action==='jobs_delete'?[]:folyo_is_siparisleri(db(),$ids); // siparise bagli isler: "folyo basildi" isareti esitlenir
  $sql=$action==='jobs_cut'?"UPDATE folyo_jobs SET status='cut',cut_at=UTC_TIMESTAMP() WHERE status='pending' AND id IN ($in)":($action==='jobs_restore'?"UPDATE folyo_jobs SET status='pending',cut_at=NULL WHERE status='cut' AND id IN ($in)":"DELETE FROM folyo_jobs WHERE id IN ($in)");db()->prepare($sql)->execute($ids);
  if($sipler){try{folyo_isaret_esitle(db(),$sipler);}catch(Throwable $e){error_log('folyo_isaret_esitle: '.$e->getMessage());}}
  folyo_out(['ok'=>true]);
 }
 folyo_out(['ok'=>false,'error'=>'İşlem bulunamadı.'],404);
} catch(Throwable $e) {
 try {if(db()->inTransaction())db()->rollBack();} catch(Throwable $ignored) {}
 $msg=$e instanceof PDOException?'Veritabanına erişilemiyor veya modül tabloları eksik. migrations/install.sql dosyasını uygulayın.':$e->getMessage();
 folyo_out(['ok'=>false,'error'=>$msg],$e instanceof InvalidArgumentException?422:500);
}
