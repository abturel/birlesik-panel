<?php
require __DIR__ . '/../app/auth.php';
require_login();
require __DIR__ . '/../app/db.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex');

function kj($arr){ echo json_encode($arr, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
function kslug($s){ $s=mb_strtolower($s ?: 'bilgi-dosyasi','UTF-8'); $map=['ı'=>'i','ğ'=>'g','ü'=>'u','ş'=>'s','ö'=>'o','ç'=>'c']; $s=strtr($s,$map); $s=preg_replace('/[^a-z0-9]+/','-',$s); return trim($s,'-') ?: 'bilgi-dosyasi'; }
function ktext($s){ return trim(str_replace(["\r\n","\r"],"\n", (string)$s)); }
function kchunks($text,$max=3500){
  $text=ktext($text); if($text==='') return [];
  $parts=preg_split('/\n(?=#{1,6}\s+)/u',$text,-1,PREG_SPLIT_NO_EMPTY);
  if(!$parts || count($parts)<2){ $parts=preg_split('/\n\s*\n/u',$text,-1,PREG_SPLIT_NO_EMPTY); }
  $chunks=[]; $buf='';
  foreach($parts as $p){ $p=trim($p); if($p==='') continue; if(mb_strlen($buf.'\n\n'.$p,'UTF-8')>$max && $buf!==''){ $chunks[]=$buf; $buf=$p; } else { $buf=$buf?($buf."\n\n".$p):$p; } }
  if($buf) $chunks[]=$buf;
  $out=[];
  foreach($chunks as $c){ if(mb_strlen($c,'UTF-8')<=$max){ $out[]=$c; continue; } $len=mb_strlen($c,'UTF-8'); for($i=0;$i<$len;$i+=$max){ $out[]=mb_substr($c,$i,$max,'UTF-8'); } }
  return $out;
}

function infer_scope_from_name($name){
  $n=mb_strtolower($name,'UTF-8');
  $map=['ı'=>'i','ğ'=>'g','ü'=>'u','ş'=>'s','ö'=>'o','ç'=>'c']; $n=strtr($n,$map);
  if(str_contains($n,'ikas')) return 'ikas';
  if(str_contains($n,'trendyol')) return 'trendyol';
  if(str_contains($n,'meta') || str_contains($n,'reklam') || str_contains($n,'hook')) return 'meta';
  if(str_contains($n,'blog')) return 'blog';
  if(str_contains($n,'seo')) return 'seo';
  if(str_contains($n,'etiket')) return 'etiket';
  if(str_contains($n,'kargo') || str_contains($n,'iade') || str_contains($n,'siparis') || str_contains($n,'whatsapp') || str_contains($n,'operasyon')) return 'operasyon';
  if(str_contains($n,'urun') || str_contains($n,'kategori') || str_contains($n,'kod')) return 'ikas';
  return 'global';
}
function nice_title_from_filename($name){
  $base=pathinfo($name, PATHINFO_FILENAME);
  $base=str_replace(['_','-'], ' ', $base);
  $base=preg_replace('/\s+/', ' ', trim($base));
  return mb_convert_case($base ?: 'Bilgi Dosyası', MB_CASE_TITLE, 'UTF-8');
}
function safe_zip_entry($name){
  $name=str_replace('\\','/',$name);
  if($name==='' || str_ends_with($name,'/')) return false;
  if(str_contains($name,'../') || str_starts_with($name,'/') || preg_match('/^[A-Za-z]:/', $name)) return false;
  return $name;
}
function save_content_as_file($content,$orig,$slug,$ext){
  $dir=realpath(__DIR__.'/../storage/knowledge') ?: (__DIR__.'/../storage/knowledge'); if(!is_dir($dir)) mkdir($dir,0755,true);
  $name=$slug.'-'.date('Ymd-His').'-'.substr(bin2hex(random_bytes(3)),0,6).'.'.$ext;
  $path=$dir.'/'.$name;
  if(file_put_contents($path,$content)===false) throw new Exception('Dosya kaydedilemedi: '.$orig);
  return ['storage/knowledge/'.$name,$path];
}
function insert_knowledge_doc($pdo,$title,$scope,$tags,$notes,$filePath,$orig,$ext,$content,$active=1){
  $pdo->prepare('INSERT INTO knowledge_documents (title,scope,tags,notes,file_path,original_name,file_type,content,is_active) VALUES (?,?,?,?,?,?,?,?,?)')->execute([$title,$scope,$tags,$notes,$filePath,$orig,$ext,ktext($content),(int)$active]);
  $id=(int)$pdo->lastInsertId();
  $chunks=kchunks($content); $ins=$pdo->prepare('INSERT INTO knowledge_chunks (document_id,chunk_order,content) VALUES (?,?,?)');
  foreach($chunks as $i=>$c){$ins->execute([$id,$i+1,$c]);}
  return $id;
}

function save_doc_file($file,$slug){
  $dir=realpath(__DIR__.'/../storage/knowledge') ?: (__DIR__.'/../storage/knowledge'); if(!is_dir($dir)) mkdir($dir,0755,true);
  $ext=strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
  if(!in_array($ext,['md','txt'],true)) throw new Exception('Şimdilik sadece .md ve .txt bilgi dosyası yükle.');
  if(($file['size'] ?? 0) > 5*1024*1024) throw new Exception('Dosya 5MB üstünde olamaz.');
  $name=$slug.'-'.date('Ymd-His').'-'.substr(bin2hex(random_bytes(3)),0,6).'.'.$ext;
  $path=$dir.'/'.$name;
  if(!move_uploaded_file($file['tmp_name'],$path)) throw new Exception('Dosya kaydedilemedi.');
  return [$path, 'storage/knowledge/'.$name, $ext];
}
try{
  $pdo=db(); $action=$_GET['action'] ?? 'list';
  if($action==='list'){
    $scope=$_GET['scope'] ?? '';
    if($scope){ $st=$pdo->prepare('SELECT * FROM knowledge_documents WHERE scope=? ORDER BY is_active DESC, updated_at DESC, title'); $st->execute([$scope]); }
    else { $st=$pdo->query('SELECT * FROM knowledge_documents ORDER BY is_active DESC, scope, updated_at DESC, title'); }
    $items=$st->fetchAll();
    foreach($items as &$it){ $c=$pdo->prepare('SELECT COUNT(*) FROM knowledge_chunks WHERE document_id=?'); $c->execute([$it['id']]); $it['chunk_count']=(int)$c->fetchColumn(); }
    kj(['ok'=>true,'items'=>$items]);
  }
  if($action==='get'){
    $id=(int)($_GET['id']??0); if(!$id) throw new Exception('ID yok.');
    $st=$pdo->prepare('SELECT * FROM knowledge_documents WHERE id=?'); $st->execute([$id]); $doc=$st->fetch(); if(!$doc) throw new Exception('Dosya bulunamadı.');
    $ch=$pdo->prepare('SELECT * FROM knowledge_chunks WHERE document_id=? ORDER BY chunk_order'); $ch->execute([$id]);
    kj(['ok'=>true,'doc'=>$doc,'chunks'=>$ch->fetchAll()]);
  }
  if($action==='save'){
    $id=(int)($_POST['id']??0); $title=trim($_POST['title']??''); if(!$title) throw new Exception('Başlık boş olamaz.');
    $scope=preg_replace('/[^a-z0-9_\-]/','',strtolower($_POST['scope']??'global')) ?: 'global';
    $tags=trim($_POST['tags']??''); $active=(int)($_POST['is_active']??1); $notes=trim($_POST['notes']??'');
    $content=''; $filePath=''; $ext='txt'; $orig='';
    if(isset($_FILES['file']) && is_uploaded_file($_FILES['file']['tmp_name'])){
      $orig=$_FILES['file']['name']; $slug=kslug($title); [$abs,$filePath,$ext]=save_doc_file($_FILES['file'],$slug); $content=file_get_contents($abs); if($content===false) throw new Exception('Dosya okunamadı.');
    } else { $content=trim($_POST['content']??''); }
    if($id){
      if($content!==''){
        $pdo->prepare('UPDATE knowledge_documents SET title=?,scope=?,tags=?,notes=?,file_path=COALESCE(NULLIF(?,""),file_path),original_name=COALESCE(NULLIF(?,""),original_name),file_type=COALESCE(NULLIF(?,""),file_type),content=?,is_active=?,updated_at=NOW() WHERE id=?')->execute([$title,$scope,$tags,$notes,$filePath,$orig,$ext,ktext($content),$active,$id]);
        $pdo->prepare('DELETE FROM knowledge_chunks WHERE document_id=?')->execute([$id]);
        $chunks=kchunks($content); $ins=$pdo->prepare('INSERT INTO knowledge_chunks (document_id,chunk_order,content) VALUES (?,?,?)'); foreach($chunks as $i=>$c){$ins->execute([$id,$i+1,$c]);}
      } else {
        $pdo->prepare('UPDATE knowledge_documents SET title=?,scope=?,tags=?,notes=?,is_active=?,updated_at=NOW() WHERE id=?')->execute([$title,$scope,$tags,$notes,$active,$id]);
      }
    } else {
      if($content==='') throw new Exception('Dosya seç veya içerik yaz.');
      $pdo->prepare('INSERT INTO knowledge_documents (title,scope,tags,notes,file_path,original_name,file_type,content,is_active) VALUES (?,?,?,?,?,?,?,?,?)')->execute([$title,$scope,$tags,$notes,$filePath,$orig,$ext,ktext($content),$active]);
      $id=(int)$pdo->lastInsertId(); $chunks=kchunks($content); $ins=$pdo->prepare('INSERT INTO knowledge_chunks (document_id,chunk_order,content) VALUES (?,?,?)'); foreach($chunks as $i=>$c){$ins->execute([$id,$i+1,$c]);}
    }
    kj(['ok'=>true,'id'=>$id]);
  }
  if($action==='import_zip'){
    if(!class_exists('ZipArchive')) throw new Exception('Sunucuda PHP ZipArchive kapalı. Hosting panelinden zip eklentisini açtırman gerekir.');
    if(!isset($_FILES['zip']) || !is_uploaded_file($_FILES['zip']['tmp_name'])) throw new Exception('ZIP dosyası seçilmedi.');
    $zipFile=$_FILES['zip'];
    if(($zipFile['size'] ?? 0) > 20*1024*1024) throw new Exception('Bilgi paketi 20MB üstünde olamaz.');
    $ext=strtolower(pathinfo($zipFile['name'], PATHINFO_EXTENSION));
    if($ext!=='zip') throw new Exception('Sadece .zip bilgi paketi yüklenebilir.');
    $defaultScope=preg_replace('/[^a-z0-9_\-]/','',strtolower($_POST['scope']??''));
    $defaultTags=trim($_POST['tags']??'');
    $active=(int)($_POST['is_active']??1);
    $replace=(int)($_POST['replace_same_title']??0);
    $zip=new ZipArchive();
    if($zip->open($zipFile['tmp_name'])!==true) throw new Exception('ZIP açılamadı.');
    $found=[]; $imported=[]; $skipped=[]; $deleted=0;
    $pdo->beginTransaction();
    try{
      for($i=0;$i<$zip->numFiles;$i++){
        $stat=$zip->statIndex($i); $name=safe_zip_entry($stat['name'] ?? ''); if(!$name) continue;
        $e=strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if(!in_array($e,['md','txt'],true)) { $skipped[]=['file'=>$name,'reason'=>'md/txt değil']; continue; }
        if(($stat['size'] ?? 0) > 5*1024*1024){ $skipped[]=['file'=>$name,'reason'=>'5MB üstü']; continue; }
        $content=$zip->getFromIndex($i);
        if($content===false || trim($content)===''){ $skipped[]=['file'=>$name,'reason'=>'boş/okunamadı']; continue; }
        // Basit UTF-8 temizlik
        if(!mb_check_encoding($content,'UTF-8')) $content=mb_convert_encoding($content,'UTF-8','UTF-8, ISO-8859-9, Windows-1254, ISO-8859-1');
        $title=nice_title_from_filename($name);
        $scope=$defaultScope ?: infer_scope_from_name($name);
        $tags=$defaultTags ?: str_replace(['/', '\\', '_', '-'], ',', pathinfo($name, PATHINFO_FILENAME));
        $notes='Knowledge Base ZIP içe aktarımı: '.$zipFile['name'];
        if($replace){
          $st=$pdo->prepare('SELECT id,file_path FROM knowledge_documents WHERE title=? AND scope=?'); $st->execute([$title,$scope]);
          $rowsOld=$st->fetchAll();
          foreach($rowsOld as $old){
            if(!empty($old['file_path'])){ $abs=realpath(__DIR__.'/../'.$old['file_path']); $base=realpath(__DIR__.'/../storage/knowledge'); if($abs && $base && str_starts_with($abs,$base) && is_file($abs)) @unlink($abs); }
            $pdo->prepare('DELETE FROM knowledge_documents WHERE id=?')->execute([(int)$old['id']]); $deleted++;
          }
        }
        [$rel,$abs]=save_content_as_file($content,$name,kslug($title),$e);
        $id=insert_knowledge_doc($pdo,$title,$scope,$tags,$notes,$rel,$name,$e,$content,$active);
        $imported[]=['id'=>$id,'file'=>$name,'title'=>$title,'scope'=>$scope];
      }
      $pdo->commit();
    }catch(Throwable $e){ $pdo->rollBack(); throw $e; }
    $zip->close();
    kj(['ok'=>true,'imported'=>$imported,'skipped'=>$skipped,'deleted'=>$deleted,'count'=>count($imported)]);
  }

  if($action==='delete'){
    $id=(int)($_POST['id']??0); if(!$id) throw new Exception('ID yok.');
    $st=$pdo->prepare('SELECT file_path FROM knowledge_documents WHERE id=?'); $st->execute([$id]); $fp=$st->fetchColumn();
    $pdo->prepare('DELETE FROM knowledge_documents WHERE id=?')->execute([$id]);
    if($fp){ $abs=realpath(__DIR__.'/../'.$fp); $base=realpath(__DIR__.'/../storage/knowledge'); if($abs && $base && str_starts_with($abs,$base) && is_file($abs)) @unlink($abs); }
    kj(['ok'=>true]);
  }
  if($action==='toggle'){
    $id=(int)($_POST['id']??0); $active=(int)($_POST['is_active']??1); if(!$id) throw new Exception('ID yok.');
    $pdo->prepare('UPDATE knowledge_documents SET is_active=?,updated_at=NOW() WHERE id=?')->execute([$active,$id]); kj(['ok'=>true]);
  }
  if($action==='search'){
    $scope=$_GET['scope'] ?? 'global'; $q=trim($_GET['q'] ?? ''); $limit=max(1,min(20,(int)($_GET['limit']??8)));
    $scopes=['global']; if($scope && $scope!=='global') $scopes[]=$scope; $in=implode(',',array_fill(0,count($scopes),'?'));
    $params=$scopes; $where="d.is_active=1 AND d.scope IN ($in)";
    if($q!==''){ $where.=' AND (d.title LIKE ? OR d.tags LIKE ? OR c.content LIKE ?)'; $like='%'.$q.'%'; array_push($params,$like,$like,$like); }
    $sql="SELECT d.title,d.scope,d.tags,c.content FROM knowledge_chunks c JOIN knowledge_documents d ON d.id=c.document_id WHERE $where ORDER BY d.scope='global' DESC,d.updated_at DESC,c.chunk_order LIMIT $limit";
    $st=$pdo->prepare($sql); $st->execute($params); kj(['ok'=>true,'items'=>$st->fetchAll()]);
  }
  throw new Exception('Bilinmeyen işlem.');
}catch(Throwable $e){ http_response_code(400); kj(['ok'=>false,'error'=>$e->getMessage()]); }
