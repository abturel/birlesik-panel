<?php
require __DIR__ . '/../app/auth.php';
require_login();
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex');

$base = realpath(__DIR__ . '/..');
$folders = [
  'ikas' => [
    'title' => 'İkas ürün resimleri',
    'path' => $base . '/modules/ikas/uploads/ikas-products',
    'url' => 'modules/ikas/uploads/ikas-products'
  ],
  'global' => [
    'title' => 'Genel ürün resimleri',
    'path' => $base . '/uploads/product-images',
    'url' => 'uploads/product-images'
  ]
];
$allowedExt = ['jpg','jpeg','png','webp','gif'];

function fail($msg, $code=400){ http_response_code($code); echo json_encode(['ok'=>false,'error'=>$msg], JSON_UNESCAPED_UNICODE); exit; }
function public_base(){
  $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
  $host = $_SERVER['HTTP_HOST'] ?? '';
  $dir = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/\\');
  return $scheme . '://' . $host . ($dir ? $dir . '/' : '/');
}
function safe_file_path($folderKey, $fileName, $folders){
  if(!isset($folders[$folderKey])) fail('Klasör bulunamadı.');
  $name = basename((string)$fileName);
  if($name === '' || $name === '.' || $name === '..') fail('Dosya adı geçersiz.');
  $dir = $folders[$folderKey]['path'];
  $path = $dir . '/' . $name;
  $realDir = realpath($dir);
  if(!$realDir) fail('Klasör yok.');
  $realFile = realpath($path);
  if(!$realFile || strpos($realFile, $realDir) !== 0) fail('Dosya yolu güvenli değil.');
  return $realFile;
}

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

if($action === 'list'){
  $items = [];
  $totalBytes = 0;
  $now = time();
  foreach($folders as $key=>$f){
    if(!is_dir($f['path'])) @mkdir($f['path'], 0755, true);
    foreach(glob($f['path'].'/*') ?: [] as $path){
      if(!is_file($path)) continue;
      $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
      if(!in_array($ext, $allowedExt, true)) continue;
      $name = basename($path);
      $size = filesize($path) ?: 0;
      $mtime = filemtime($path) ?: 0;
      $totalBytes += $size;
      $items[] = [
        'folder' => $key,
        'folder_title' => $f['title'],
        'name' => $name,
        'size' => $size,
        'size_label' => format_bytes($size),
        'created_at' => date('Y-m-d H:i:s', $mtime),
        'age_days' => floor(($now - $mtime) / 86400),
        'url' => public_base() . $f['url'] . '/' . rawurlencode($name)
      ];
    }
  }
  usort($items, fn($a,$b)=>strcmp($b['created_at'], $a['created_at']));
  echo json_encode(['ok'=>true,'items'=>$items,'count'=>count($items),'total_bytes'=>$totalBytes,'total_label'=>format_bytes($totalBytes)], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}

if($action === 'delete'){
  $payload = json_decode(file_get_contents('php://input'), true) ?: $_POST;
  $files = $payload['files'] ?? [];
  if(!is_array($files) || !count($files)) fail('Silinecek dosya seçilmedi.');
  $deleted = 0; $errors = [];
  foreach($files as $it){
    $folder = $it['folder'] ?? '';
    $name = $it['name'] ?? '';
    try{
      $path = safe_file_path($folder, $name, $folders);
      if(@unlink($path)) $deleted++; else $errors[] = basename($name) . ' silinemedi';
    }catch(Throwable $e){ $errors[] = basename((string)$name) . ': ' . $e->getMessage(); }
  }
  echo json_encode(['ok'=>true,'deleted'=>$deleted,'errors'=>$errors], JSON_UNESCAPED_UNICODE); exit;
}

if($action === 'delete_older'){
  $days = max(1, (int)($_POST['days'] ?? $_GET['days'] ?? 30));
  $cut = time() - ($days * 86400);
  $deleted = 0;
  foreach($folders as $f){
    if(!is_dir($f['path'])) continue;
    foreach(glob($f['path'].'/*') ?: [] as $path){
      if(!is_file($path)) continue;
      $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
      if(!in_array($ext, $allowedExt, true)) continue;
      if((filemtime($path) ?: time()) < $cut && @unlink($path)) $deleted++;
    }
  }
  echo json_encode(['ok'=>true,'deleted'=>$deleted], JSON_UNESCAPED_UNICODE); exit;
}

fail('Bilinmeyen işlem.');

function format_bytes($bytes){
  $bytes = (int)$bytes;
  if($bytes >= 1073741824) return round($bytes/1073741824,2).' GB';
  if($bytes >= 1048576) return round($bytes/1048576,2).' MB';
  if($bytes >= 1024) return round($bytes/1024,1).' KB';
  return $bytes.' B';
}
