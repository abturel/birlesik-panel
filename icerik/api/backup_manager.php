<?php
require __DIR__ . '/../app/auth.php';
require_login();
require __DIR__ . '/../app/db.php';
header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex');

$action = $_GET['action'] ?? 'list';
$backupDir = realpath(__DIR__ . '/../storage/backups') ?: (__DIR__ . '/../storage/backups');
if (!is_dir($backupDir)) @mkdir($backupDir, 0755, true);

function j($arr){ header('Content-Type: application/json; charset=utf-8'); echo json_encode($arr, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
function safe_backup_name($n){ return preg_match('/^kyhome-backup-[0-9]{8}-[0-9]{6}-[a-f0-9]{6}\.zip$/', $n); }
function rr_files($dir){
  if(!is_dir($dir)) return [];
  $out=[]; $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
  foreach($it as $f){ if($f->isFile()) $out[]=$f->getPathname(); }
  return $out;
}
function add_dir_to_zip($zip,$dir,$prefix,$exclude=[]){
  $base=realpath($dir); if(!$base) return;
  foreach(rr_files($base) as $file){
    $rel=str_replace('\\','/',substr($file, strlen($base)+1));
    foreach($exclude as $bad){ if(str_starts_with($rel,$bad)) continue 2; }
    $zip->addFile($file, trim($prefix,'/').'/'.$rel);
  }
}
function sql_quote($v){
  if($v===null) return 'NULL';
  return db()->quote((string)$v);
}
function create_db_dump(){
  $pdo=db(); $dbName=DB_NAME; $sql="-- KY Home OS Backup\n-- Database: {$dbName}\n-- Created: ".date('Y-m-d H:i:s')."\n\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";
  $tables=$pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
  foreach($tables as $trow){
    $table=$trow[0];
    $cr=$pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
    $sql.="\nDROP TABLE IF EXISTS `{$table}`;\n".$cr[1].";\n\n";
    $stmt=$pdo->query("SELECT * FROM `{$table}`");
    while($row=$stmt->fetch(PDO::FETCH_ASSOC)){
      $cols=array_map(fn($c)=>"`".str_replace('`','``',$c)."`", array_keys($row));
      $vals=array_map('sql_quote', array_values($row));
      $sql.="INSERT INTO `{$table}` (".implode(',',$cols).") VALUES (".implode(',',$vals).");\n";
    }
  }
  $sql.="\nSET FOREIGN_KEY_CHECKS=1;\n";
  return $sql;
}
function backup_list($dir){
  $files=glob($dir.'/kyhome-backup-*.zip') ?: [];
  rsort($files);
  $items=[];
  foreach($files as $f){ $items[]=['name'=>basename($f),'size'=>filesize($f),'created'=>date('Y-m-d H:i:s', filemtime($f))]; }
  return $items;
}
try{
  if($action==='list') j(['ok'=>true,'items'=>backup_list($backupDir)]);
  if($action==='download'){
    $name=$_GET['file'] ?? ''; if(!safe_backup_name($name)) { http_response_code(400); exit('Bad file'); }
    $path=$backupDir.'/'.$name; if(!is_file($path)){ http_response_code(404); exit('Not found'); }
    header('Content-Type: application/zip'); header('Content-Length: '.filesize($path)); header('Content-Disposition: attachment; filename="'.$name.'"'); readfile($path); exit;
  }
  if($action==='delete'){
    $name=$_POST['file'] ?? ''; if(!safe_backup_name($name)) j(['ok'=>false,'error'=>'Geçersiz dosya adı']);
    $path=$backupDir.'/'.$name; if(is_file($path)) unlink($path);
    j(['ok'=>true,'items'=>backup_list($backupDir)]);
  }
  if($action==='create'){
    if(!class_exists('ZipArchive')) j(['ok'=>false,'error'=>'Sunucuda ZipArchive açık değil. PHP zip eklentisini aktif etmen gerekiyor.']);
    $opts=json_decode(file_get_contents('php://input'), true) ?: [];
    $includeDb=!empty($opts['db']); $includeModules=!empty($opts['modules']); $includeUploads=!empty($opts['uploads']); $includeApp=!empty($opts['app']);
    $name='kyhome-backup-'.date('Ymd-His').'-'.substr(bin2hex(random_bytes(3)),0,6).'.zip';
    $path=$backupDir.'/'.$name; $zip=new ZipArchive();
    if($zip->open($path, ZipArchive::CREATE)!==true) j(['ok'=>false,'error'=>'Backup ZIP oluşturulamadı.']);
    $meta=['created_at'=>date('c'),'app'=>'KY Home OS','options'=>$opts,'warning'=>'Bu dosya veritabanı, modüller ve API ayarlarını içerebilir. Güvenli yerde saklayın.'];
    $zip->addFromString('backup-meta.json', json_encode($meta, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
    if($includeDb) $zip->addFromString('database/kyhome-os-backup.sql', create_db_dump());
    $root=realpath(__DIR__.'/..');
    if($includeModules){ add_dir_to_zip($zip, $root.'/modules', 'modules'); add_dir_to_zip($zip, $root.'/module_uploads', 'module_uploads'); }
    if($includeUploads){ add_dir_to_zip($zip, $root.'/uploads', 'uploads'); add_dir_to_zip($zip, $root.'/storage/knowledge', 'storage/knowledge'); }
    if($includeApp){
      add_dir_to_zip($zip, $root.'/app', 'app'); add_dir_to_zip($zip, $root.'/api', 'api'); add_dir_to_zip($zip, $root.'/admin', 'admin');
      foreach(['index.php','login.php','logout.php','setup.sql','.htaccess','robots.txt','README.txt'] as $f){ if(is_file($root.'/'.$f)) $zip->addFile($root.'/'.$f, $f); }
    }
    $zip->close();
    try{ db()->prepare("INSERT INTO backup_logs (file_name,file_size,options_json,created_by) VALUES (?,?,?,?)")->execute([$name, filesize($path), json_encode($opts, JSON_UNESCAPED_UNICODE), $_SESSION['ky_user'] ?? 'admin']); }catch(Throwable $e){}
    j(['ok'=>true,'file'=>$name,'size'=>filesize($path),'items'=>backup_list($backupDir)]);
  }
  j(['ok'=>false,'error'=>'Bilinmeyen işlem']);
}catch(Throwable $e){ j(['ok'=>false,'error'=>$e->getMessage()]); }
