<?php
function es_text($v,int $max=150): string {if(!is_string($v)||mb_strlen($v)>$max||str_contains($v,"\0"))throw new InvalidArgumentException('Metin çok uzun veya geçersiz.');return trim($v);}
function es_number($v,float $min,float $max): float {if(!is_numeric($v)||!is_finite((float)$v)||(float)$v<$min||(float)$v>$max)throw new InvalidArgumentException('Ölçü veya açı sınırlarını kontrol edin.');return (float)$v;}
function es_name($v): string {$s=es_text($v);if($s==='')throw new InvalidArgumentException('Bir isim girin.');return $s;}
function es_file($v,string $kind): string {$s=es_text($v,64);$pattern=$kind==='image'?'/^[a-f0-9]{48}\.(png|jpg|webp)$/':'/^[a-f0-9]{48}\.(ttf|otf)$/';if(!preg_match($pattern,$s))throw new InvalidArgumentException('Dosya kaydı geçersiz.');return $s;}
function es_scene($raw,array $assets): array {
 if(!is_array($raw))throw new InvalidArgumentException('Şablon verisi geçersiz.');
 $bg=$raw['background']??'';if($bg!==''){es_file($bg,'image');if(($assets[$bg]??'')!=='image')throw new InvalidArgumentException('Şablon görseli bulunamadı.');}
 $texts=$raw['texts']??[];if(!is_array($texts)||count($texts)>80)throw new InvalidArgumentException('Bir sayfada en fazla 80 yazı olabilir.');$out=[];$ids=[];
 foreach($texts as $t){if(!is_array($t))throw new InvalidArgumentException('Yazı verisi geçersiz.');$id=es_text($t['id']??'',80);if(!preg_match('/^[a-zA-Z0-9_-]{1,80}$/',$id)||isset($ids[$id]))throw new InvalidArgumentException('Yazı kimliği geçersiz.');$ids[$id]=true;$font=es_text($t['font']??'GreatVibes',80);if(!in_array($font,['GreatVibes','NotoSerif','Arial'],true)){es_file($font,'font');if(($assets[$font]??'')!=='font')throw new InvalidArgumentException('Yazı fontu bulunamadı.');}
 $binding=$t['binding']??'';if(!in_array($binding,['','name1','name2','names','date','initials'],true))throw new InvalidArgumentException('Yazı alanı türü geçersiz.');$color=$t['color']??'';if(!is_string($color)||!preg_match('/^#[a-fA-F0-9]{6}$/',$color))throw new InvalidArgumentException('Renk geçersiz.');$align=$t['align']??'center';if(!in_array($align,['left','center','right'],true))throw new InvalidArgumentException('Hizalama geçersiz.');
 $out[]=['id'=>$id,'locked'=>!empty($t['locked']),'text'=>es_text($t['text']??'',2000),'binding'=>$binding,'x'=>es_number($t['x']??200,-400,800),'y'=>es_number($t['y']??200,-400,800),'size'=>es_number($t['size']??40,3,300),'rotation'=>es_number($t['rotation']??0,-360,360),'lineHeight'=>es_number($t['lineHeight']??1.2,0.5,4),'font'=>$font,'color'=>strtolower($color),'align'=>$align,'bold'=>!empty($t['bold']),'italic'=>!empty($t['italic']),'maxWidth'=>es_number($t['maxWidth']??0,0,800)];
 }
 $images=$raw['images']??[];if(!is_array($images)||count($images)>40)throw new InvalidArgumentException('Bir sayfada en fazla 40 görsel olabilir.');$layers=[];
 foreach($images as $image){if(!is_array($image))throw new InvalidArgumentException('Görsel verisi geçersiz.');$id=es_text($image['id']??'',80);if(!preg_match('/^[a-zA-Z0-9_-]{1,80}$/',$id)||isset($ids[$id]))throw new InvalidArgumentException('Görsel kimliği geçersiz.');$ids[$id]=true;$file=es_file($image['file']??'','image');if(($assets[$file]??'')!=='image')throw new InvalidArgumentException('Görsel bulunamadı.');$layers[]=['id'=>$id,'locked'=>!empty($image['locked']),'file'=>$file,'templateImage'=>!empty($image['templateImage']),'x'=>es_number($image['x']??200,-400,800),'y'=>es_number($image['y']??200,-400,800),'width'=>es_number($image['width']??200,1,1600),'height'=>es_number($image['height']??200,1,1600),'rotation'=>es_number($image['rotation']??0,-360,360)];}
 return ['background'=>$bg,'transparent'=>!empty($raw['transparent']),'texts'=>$out,'images'=>$layers];
}
function es_document($raw,array $assets): array {
 if(!is_array($raw)||!isset($raw['pages'])||!is_array($raw['pages'])||count($raw['pages'])>200)throw new InvalidArgumentException('Çalışma en fazla 200 sayfa olabilir.');$pages=[];$ids=[];
 foreach($raw['pages'] as $p){$id=es_text($p['id']??'',80);if(!preg_match('/^[a-zA-Z0-9_-]{1,80}$/',$id)||isset($ids[$id]))throw new InvalidArgumentException('Sayfa kimliği geçersiz.');$ids[$id]=true;$pages[]=['id'=>$id,'title'=>es_name($p['title']??'Etiket'),'templateId'=>max(0,(int)($p['templateId']??0)),'scene'=>es_scene($p['scene']??null,$assets)];}
 return ['format'=>1,'widthMm'=>40,'heightMm'=>40,'pages'=>$pages];
}
