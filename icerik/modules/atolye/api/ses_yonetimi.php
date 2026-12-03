<?php
require_once '../config.php'; girisKontrol();
header('Content-Type: application/json; charset=utf-8');
$base=dirname(__DIR__).'/data'; if(!is_dir($base)) @mkdir($base,0755,true);
$soundsFile=$base.'/ses_butonlari.json'; $motFile=$base.'/motivasyon.json';
$defS=[
 ['key'=>'alkis','label'=>'👏 Alkış','type'=>'file','file'=>'alkis.wav','active'=>true],
 ['key'=>'helal','label'=>'🔥 Helal','type'=>'file','file'=>'helal.wav','active'=>true],
 ['key'=>'basari','label'=>'🏆 Başarı','type'=>'file','file'=>'basari.wav','active'=>true],
 ['key'=>'komik','label'=>'😂 Komik','type'=>'file','file'=>'komik.wav','active'=>true],
 ['key'=>'acil','label'=>'🚨 Acil','type'=>'file','file'=>'acil.wav','active'=>true],
 ['key'=>'tamamlandi','label'=>'✅ Bir İş Daha Tamam','type'=>'file','file'=>'tamamlandi.wav','active'=>true]
];
$defM=['Bugün çıkan her paket, bir çiftin en özel gününe gidiyor. Hadi tertemiz iş çıkaralım.'];
function rj($f,$d){ if(!file_exists($f)){file_put_contents($f,json_encode($d,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)); return $d;} $x=json_decode(file_get_contents($f),true); return is_array($x)?$x:$d; }
function wj($f,$d){ file_put_contents($f,json_encode($d,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)); }
if($_SERVER['REQUEST_METHOD']==='GET') jsonCevap(['sounds'=>rj($soundsFile,$defS),'motivations'=>rj($motFile,$defM)]);
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(($_SESSION['rol']??'')!=='admin') jsonCevap(['hata'=>'Yetki yok'],403);
 $i=json_decode(file_get_contents('php://input'),true)??[];
 if(isset($i['sounds']) && is_array($i['sounds'])){
  $c=[]; foreach($i['sounds'] as $s){
   $key=preg_replace('/[^a-zA-Z0-9_\-]/','',$s['key']??'');
   $label=trim($s['label']??'');
   $type=($s['type']??'file')==='beep'?'beep':'file';
   $file=preg_replace('/[^a-zA-Z0-9_\.\-]/','',$s['file']??'');
   if($key&&$label)$c[]=['key'=>$key,'label'=>$label,'type'=>$type,'file'=>$file,'active'=>!empty($s['active'])];
  } wj($soundsFile,$c);
 }
 if(isset($i['motivations']) && is_array($i['motivations'])){
  $m=[]; foreach($i['motivations'] as $x){$x=trim((string)$x); if($x!=='')$m[]=$x;} wj($motFile,$m);
 }
 jsonCevap(['basarili'=>true]);
}
jsonCevap(['hata'=>'Geçersiz istek'],405);
