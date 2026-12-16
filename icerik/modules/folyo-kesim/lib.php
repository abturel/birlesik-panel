<?php
require_once __DIR__.'/../../app/auth.php';
require_once __DIR__.'/../../app/db.php';
function folyo_login(): void {
 if (!is_logged_in()) { http_response_code(ky_logged_in()?403:401); if (basename($_SERVER['SCRIPT_NAME'])==='index.php') header('Location: ../../login.php'); else {header('Content-Type: application/json');echo '{"ok":false,"error":"Oturum sona erdi. Ana panelden tekrar giriş yapın."}';} exit; }
}
function folyo_out($data, int $code=200): void {http_response_code($code);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
/** Studyo (Ahmet, 16.12.2026): tepsi | cicek_cikolata. Ayar satiri: 1 = cicek_cikolata, 2 = tepsi. */
const FOLYO_STUDYOLAR=['cicek_cikolata'=>'Çiçek-Çikolata Folyo Stüdyosu','tepsi'=>'Tepsi Folyo Stüdyosu'];
function folyo_studyo(): string {$s=(string)($_GET['studyo']??'');return isset(FOLYO_STUDYOLAR[$s])?$s:'cicek_cikolata';}
function folyo_ayar_id(?string $studyo=null): int {return ($studyo??folyo_studyo())==='tepsi'?2:1;}
function folyo_settings(?string $studyo=null): array {
 $st=db()->prepare('SELECT data FROM folyo_settings WHERE id=?');$st->execute([folyo_ayar_id($studyo)]);
 $v=json_decode($st->fetchColumn()?:'{}',true);
 return array_merge(['width'=>140,'gap'=>3,'margin'=>2,'rotate'=>true,'retention'=>30],$v?:[]);
}
function folyo_num($v,float $lo,float $hi): float {if(!is_numeric($v)||!is_finite((float)$v)||$v<$lo||$v>$hi) throw new InvalidArgumentException('Ölçü veya sayı izin verilen aralıkta değil.');return (float)$v;}
function folyo_string($v,int $limit): string {if(!is_string($v))throw new InvalidArgumentException('Metin geçersiz.');$v=trim($v);if(mb_strlen($v)>$limit)throw new InvalidArgumentException('Metin çok uzun.');return $v;}
const FOLYO_ELLE=['font','size','olcu','maxw','maxh','lh','align','konum','rotation'];
function folyo_template($v): array {
 if(!is_array($v)||!isset($v['nodes'])||!is_array($v['nodes'])||count($v['nodes'])<1||count($v['nodes'])>150)throw new InvalidArgumentException('Şablon 1–150 nesne içermeli.');
 $category=folyo_string($v['category']??'',120);$rank=(int)folyo_num($v['rank']??999999,0,1000000);
 $out=['category'=>$category,'rank'=>$rank,'model'=>(int)($v['model']??1),'scope'=>in_array($v['scope']??'natural',['natural','design','names','longest'],true)?$v['scope']??'natural':'natural','groups'=>[],'axis'=>($v['axis']??'width')==='height'?'height':'width','target'=>folyo_num($v['target']??80,1,3000),'nodes'=>[]];
 if(is_array($v['olcu']??null)){$o=['kilit'=>($v['olcu']['kilit']??true)!==false];foreach(['w','h'] as $k)if(($v['olcu'][$k]??0)>0)$o[$k]=folyo_num($v['olcu'][$k],0.5,3000);if(isset($o['w'])||isset($o['h']))$out['olcu']=$o;} // sablonun elle cikti olcusu
 if(!empty($v['dogrulanmadi']))$out['dogrulanmadi']=1; // tahmini baslangic olcusu; studyoda kaydedilince kalkar
 foreach($v['nodes'] as $n){
  if(!is_array($n))throw new InvalidArgumentException('Nesne geçersiz.');
  $type=$n['type']??'';if(!in_array($type,['text','shape','path'],true))throw new InvalidArgumentException('Nesne türü geçersiz.');
  $q=['id'=>folyo_string((string)($n['id']??bin2hex(random_bytes(6))),80),'type'=>$type,'x'=>folyo_num($n['x']??0,-10000,10000),'y'=>folyo_num($n['y']??0,-10000,10000),'rotation'=>folyo_num($n['rotation']??0,-3600,3600),'size'=>folyo_num($n['size']??10,0.05,3000)];
  if(isset($n['maxw'])&&$n['maxw']!==null&&$n['maxw']!=='')$q['maxw']=folyo_num($n['maxw'],0.5,3000); // dosyadan sablon: azami genislik
  if(in_array($n['align']??'',['start','end'],true))$q['align']=$n['align'];
  // Elle olculer (Ahmet, 16.12.2026): azami boy, satir araligi, kilitsiz en/boy; 'elle' = Ahmet'in elle girdigi ozellikler (SVG guncellemesinde korunur)
  if(isset($n['maxh'])&&$n['maxh']!==null&&$n['maxh']!=='')$q['maxh']=folyo_num($n['maxh'],0.5,3000);
  if(isset($n['lh'])&&$n['lh']!==null&&$n['lh']!=='')$q['lh']=folyo_num($n['lh'],0.5,4);
  if(is_array($n['esnek']??null)){$e=[];foreach(['w','h'] as $k)if(($n['esnek'][$k]??0)>0)$e[$k]=folyo_num($n['esnek'][$k],0.05,3000);if($e)$q['esnek']=$e;}
  if(is_array($n['elle']??null))$q['elle']=array_values(array_intersect(FOLYO_ELLE,array_map('strval',$n['elle'])));
  if(isset($n['alan'])&&is_string($n['alan'])&&preg_match('/^[a-z0-9_]{1,30}$/',$n['alan']))$q['alan']=$n['alan'];
  if($type==='text'){$q['text']=folyo_string($n['text']??'',500);$q['font']=folyo_string((string)($n['font']??'great'),80);}
  elseif($type==='shape'){$q['shape']=($n['shape']??'heart')==='infinity'?'infinity':'heart';}
  else {$q['d']=folyo_string($n['d']??'',1500000);if(!preg_match('/^[MmLlHhVvCcSsQqTtAaZz0-9eE+.,\s\-]+$/',$q['d']))throw new InvalidArgumentException('SVG yol verisi geçersiz.');}
  if(isset($n['measure'])){$q['measure']=['axis'=>($n['measure']['axis']??'width')==='height'?'height':'width','target'=>folyo_num($n['measure']['target']??0,0.05,3000)];}
  $out['nodes'][]=$q;
 }
 $nodeIds=array_column($out['nodes'],'id');if(count(array_unique($nodeIds))!==count($nodeIds))throw new InvalidArgumentException('Nesne kimlikleri benzersiz olmalı.');
 $used=[];if(!is_array($v['groups']??[]))throw new InvalidArgumentException('Gruplar geçersiz.');
 foreach($v['groups']??[] as $g){
  if(!is_array($g)||!is_array($g['ids']??null)||count($g['ids'])<1)throw new InvalidArgumentException('Grup boş olamaz.');
  $ids=[];foreach($g['ids'] as $id){$id=folyo_string((string)$id,80);if(!in_array($id,$nodeIds,true)||in_array($id,$used,true))throw new InvalidArgumentException('Grup üyeleri geçersiz veya iki grupta aynı nesne var.');$ids[]=$id;$used[]=$id;}
  $out['groups'][]=['id'=>folyo_string((string)($g['id']??bin2hex(random_bytes(6))),80),'title'=>folyo_string($g['title']??'Grup',120),'ids'=>$ids,'mode'=>in_array($g['mode']??'natural',['natural','fixed','longest'],true)?$g['mode']??'natural':'natural','axis'=>($g['axis']??'width')==='height'?'height':'width','target'=>folyo_num($g['target']??80,0.05,3000),'layout'=>in_array($g['layout']??'free',['free','row','column'],true)?$g['layout']??'free':'free','gap'=>folyo_num($g['gap']??3,0,100),'x'=>folyo_num($g['x']??80,-10000,10000),'y'=>folyo_num($g['y']??40,-10000,10000),'rotation'=>folyo_num($g['rotation']??0,-3600,3600)];
 }
 if(strlen(json_encode($out))>4000000)throw new InvalidArgumentException('Şablon çok büyük.');return $out;
}
function folyo_clean(): int {
 $days=(int)folyo_settings()['retention'];
 $st=db()->prepare("DELETE FROM folyo_jobs WHERE status='cut' AND studyo=? AND cut_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL ? DAY)");$st->execute([folyo_studyo(),$days]);return $st->rowCount();
}
function folyo_fonts_dir(): string {
 $p=dirname(__DIR__,2).'/storage/folyo/fonts';if(!is_dir($p)&&!mkdir($p,0750,true)&&!is_dir($p))throw new RuntimeException('storage/folyo/fonts klasörüne yazma izni gerekli.');return $p;
}

function folyo_upgrade_template(array $v): array {
 if(($v['model']??1)!==2){$v['model']=2;$v['scope']='natural';$v['groups']=[];}return $v;
}
function folyo_names(array $v): array {
 if(isset($v['names'])){
  $full=folyo_string($v['names'],405);$parts=explode('&',$full);if(count($parts)>2)throw new InvalidArgumentException('İsimleri Cansu & Ahmet biçiminde yazın.');
  $a=folyo_string($parts[0],200);$b=folyo_string($parts[1]??'',200);if(count($parts)===2&&!$b)throw new InvalidArgumentException('& işaretinden sonra ikinci ismi yazın.');
 }else{$a=folyo_string($v['name1']??'',200);$b=folyo_string($v['name2']??'',200);}
 $a=folyo_name_case($a);$b=folyo_name_case($b);if(!$a)throw new InvalidArgumentException('İsim gerekli.');return [$a,$b];
}

function folyo_color($value){if(!is_string($value)||!in_array($value,["gold","silver","black","white",""],true))throw new InvalidArgumentException("Geçerli renk seçin.");return $value;}

function folyo_label(array $v): array {$code=strtoupper(trim(folyo_string($v['label_code']??'',30)));if($code!==''&&!preg_match('/^ET-?[0-9]{1,4}$/',$code))throw new InvalidArgumentException('Etiket kodunu ET-01 veya ET01 şeklinde girin.');if($code!=='')$code='ET-'.preg_replace('/^ET-?/','',$code);return ['code'=>$code,'pages'=>(int)folyo_num($v['label_pages']??1,1,100)];}

function folyo_name_case(string $value): string {$value=str_replace(['I','İ'],['ı','i'],$value);$value=mb_strtolower($value,'UTF-8');return preg_replace_callback('/(^|[\s\-\x{2019}\x{0027}])([\p{L}])/u',function($m){return $m[1].($m[2]==='i'?'İ':($m[2]==='ı'?'I':mb_strtoupper($m[2],'UTF-8')));},$value);}
