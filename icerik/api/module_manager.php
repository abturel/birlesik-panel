<?php
require __DIR__ . '/../app/auth.php';
require_login();
require __DIR__ . '/../app/module_registry.php';
// Yalnız tek yönetici hesabı var (ky_user = ADMIN_USER). Durum değiştiren işlemlerde CSRF zorunlu.
if(empty($_SESSION['ky_user']) || !hash_equals(ADMIN_USER,(string)$_SESSION['ky_user'])){http_response_code(403);echo json_encode(['ok'=>false,'error'=>'Yetkisiz.']);exit;}
if(($_GET['action']??'list')!=='list') verify_csrf();
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex');
function out($a,$code=200){http_response_code($code);echo json_encode($a,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function slugify($s){$s=mb_strtolower(trim($s),'UTF-8');$map=['ç'=>'c','ğ'=>'g','ı'=>'i','ö'=>'o','ş'=>'s','ü'=>'u'];$s=strtr($s,$map);$s=preg_replace('/[^a-z0-9_-]+/','-',$s);$s=trim($s,'-');return $s?:'modul';}
function safe_path($p){$p=str_replace('\\','/',$p);if($p===''||str_starts_with($p,'/')||preg_match('#(^|/)\.\.(/|$)#',$p)) return false;return $p;}
function ext_ok($name){$ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));$allowed=['html','htm','css','js','json','png','jpg','jpeg','webp','gif','svg','txt','md','pdf','xlsx','xls','csv','xml','woff','woff2','ttf','otf'];return in_array($ext,$allowed,true);}
$action=$_GET['action']??'list';
try{
  if(!ky_modules_table_ready()) out(['ok'=>false,'error'=>'app_modules tablosu yok. setup.sql dosyasını veritabanına içe aktar.'],500);
  ky_seed_core_modules();
  if($action==='list') out(['ok'=>true,'modules'=>ky_get_modules(false)]);
  if($action==='toggle'){
    $slug=slugify($_POST['slug']??''); $val=(int)($_POST['is_active']??0);
    $st=db()->prepare('UPDATE app_modules SET is_active=:a, updated_at=NOW() WHERE slug=:s');$st->execute([':a'=>$val?1:0,':s'=>$slug]);
    out(['ok'=>true]);
  }
  if($action==='deactivate'){
    $slug=slugify($_POST['slug']??'');
    $st=db()->prepare('UPDATE app_modules SET is_active=0, updated_at=NOW() WHERE slug=:s AND is_core=0');$st->execute([':s'=>$slug]);
    out(['ok'=>true]);
  }
  if($action==='upload'){
    if(empty($_FILES['zip']['tmp_name'])) out(['ok'=>false,'error'=>'ZIP bulunamadı.'],400);
    $zip=new ZipArchive();
    if($zip->open($_FILES['zip']['tmp_name'])!==true) out(['ok'=>false,'error'=>'ZIP açılamadı.'],400);
    $manifestRaw=null; $prefix='';
    for($i=0;$i<$zip->numFiles;$i++){
      $n=$zip->getNameIndex($i); $clean=safe_path($n); if(!$clean) continue;
      if(basename($clean)==='module.json'){$manifestRaw=$zip->getFromIndex($i);$dir=dirname($clean);$prefix=($dir==='.'?'':$dir.'/');break;}
    }
    if(!$manifestRaw){$zip->close();out(['ok'=>false,'error'=>'ZIP içinde module.json bulunamadı.'],400);}    
    $man=json_decode($manifestRaw,true); if(!is_array($man)) { $zip->close(); out(['ok'=>false,'error'=>'module.json geçerli JSON değil.'],400); }
    $slug=slugify($man['slug'] ?? $man['name'] ?? $man['title'] ?? 'modul');
    $title=trim($man['title'] ?? $man['name'] ?? $slug);
    $group=trim($man['group'] ?? $man['group_name'] ?? 'Yeni Modüller');
    $icon=trim($man['icon'] ?? '🧩');
    $desc=trim($man['description'] ?? 'Yüklenen modül.');
    $entry=safe_path($man['entry'] ?? 'index.html'); if(!$entry) { $zip->close(); out(['ok'=>false,'error'=>'entry yolu güvenli değil.'],400); }
    $targetBase=realpath(__DIR__.'/../modules'); if(!$targetBase) { mkdir(__DIR__.'/../modules',0755,true); $targetBase=realpath(__DIR__.'/../modules'); }
    $target=$targetBase.'/'.$slug; if(!defined('MODULE_UPLOAD_ENABLED') || MODULE_UPLOAD_ENABLED!==true){ $zip->close(); out(['ok'=>false,'error'=>'Modül yükleme kapalı (config: MODULE_UPLOAD_ENABLED).'],403); }
    if(is_dir($target) || in_array($slug,array_column(ky_get_modules(false),'slug'),true)){ $zip->close(); out(['ok'=>false,'error'=>'Bu adda bir modül zaten var; üzerine yazılamaz: '.$slug],409); }
    mkdir($target,0755,true);
    $files=0;
    for($i=0;$i<$zip->numFiles;$i++){
      $name=$zip->getNameIndex($i); $clean=safe_path($name); if(!$clean) { $zip->close(); out(['ok'=>false,'error'=>'Güvensiz dosya yolu: '.$name],400); }
      if($prefix && str_starts_with($clean,$prefix)) $rel=substr($clean,strlen($prefix)); else $rel=$clean;
      if($rel==='' || str_ends_with($rel,'/')) continue;
      if(!ext_ok($rel)) { $zip->close(); out(['ok'=>false,'error'=>'İzin verilmeyen dosya türü: '.$rel],400); }
      if(str_contains($rel,'..')||preg_match('#(^|/)\.#',$rel)){ $zip->close(); out(['ok'=>false,'error'=>'Güvensiz dosya yolu: '.$rel],400); }
      $dest=$target.'/'.$rel; $destDir=dirname($dest); if(!is_dir($destDir)) mkdir($destDir,0755,true);
      copy('zip://'.$_FILES['zip']['tmp_name'].'#'.$name,$dest); $files++;
    }
    $zip->close();
    $entryPath='modules/'.$slug.'/'.$entry;
    $st=db()->prepare('INSERT INTO app_modules (slug,title,description,group_name,icon,entry_path,version,is_active,sort_order,is_core,manifest_json) VALUES (:slug,:title,:description,:group_name,:icon,:entry_path,:version,0,999,0,:manifest_json) ON DUPLICATE KEY UPDATE title=VALUES(title),description=VALUES(description),group_name=VALUES(group_name),icon=VALUES(icon),entry_path=VALUES(entry_path),version=VALUES(version),is_active=0,is_core=0,manifest_json=VALUES(manifest_json),updated_at=NOW()');
    $st->execute([':slug'=>$slug,':title'=>$title,':description'=>$desc,':group_name'=>$group,':icon'=>$icon,':entry_path'=>$entryPath,':version'=>($man['version']??'1.0.0'),':manifest_json'=>json_encode($man,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)]);
    out(['ok'=>true,'module'=>['slug'=>$slug,'title'=>$title,'entry_path'=>$entryPath,'files'=>$files]]);
  }
  out(['ok'=>false,'error'=>'Bilinmeyen işlem.'],404);
}catch(Throwable $e){ out(['ok'=>false,'error'=>$e->getMessage()],500); }
