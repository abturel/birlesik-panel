<?php
require __DIR__ . '/../app/auth.php'; require_login();
require __DIR__ . '/../app/db.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex');
try{
  $pdo=db(); $action=$_GET['action'] ?? 'list';
  if($action==='list'){
    $scope=$_GET['scope'] ?? '';
    if($scope){$st=$pdo->prepare('SELECT * FROM ai_memory WHERE scope=? ORDER BY sort_order,title');$st->execute([$scope]);$rows=$st->fetchAll();}
    else {$rows=$pdo->query('SELECT * FROM ai_memory ORDER BY scope,sort_order,title')->fetchAll();}
    echo json_encode(['ok'=>true,'items'=>$rows], JSON_UNESCAPED_UNICODE); exit;
  }
  if($action==='save'){
    $id=(int)($_POST['id']??0);
    $scope=preg_replace('/[^a-z0-9_\-]/','',strtolower($_POST['scope']??'global')) ?: 'global';
    $title=trim($_POST['title']??''); if(!$title) throw new Exception('Başlık boş olamaz.');
    $content=trim($_POST['content']??'');
    $tags=trim($_POST['tags']??'');
    $active=(int)($_POST['is_active']??1); $sort=(int)($_POST['sort_order']??100);
    if($id){$pdo->prepare('UPDATE ai_memory SET scope=?,title=?,content=?,tags=?,is_active=?,sort_order=?,updated_at=NOW() WHERE id=?')->execute([$scope,$title,$content,$tags,$active,$sort,$id]);}
    else {$pdo->prepare('INSERT INTO ai_memory (scope,title,content,tags,is_active,sort_order) VALUES (?,?,?,?,?,?)')->execute([$scope,$title,$content,$tags,$active,$sort]);}
    echo json_encode(['ok'=>true], JSON_UNESCAPED_UNICODE); exit;
  }
  if($action==='delete'){
    $id=(int)($_POST['id']??0); if(!$id) throw new Exception('ID yok.');
    $pdo->prepare('DELETE FROM ai_memory WHERE id=?')->execute([$id]);
    echo json_encode(['ok'=>true], JSON_UNESCAPED_UNICODE); exit;
  }
  if($action==='export'){
    $rows=$pdo->query('SELECT scope,title,content,tags,is_active,sort_order FROM ai_memory ORDER BY scope,sort_order,title')->fetchAll();
    echo json_encode(['ok'=>true,'items'=>$rows], JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT); exit;
  }
  if($action==='import'){
    $raw=json_decode(file_get_contents('php://input'),true); $items=$raw['items'] ?? [];
    if(!is_array($items)) throw new Exception('JSON formatı hatalı.');
    $ins=$pdo->prepare('INSERT INTO ai_memory (scope,title,content,tags,is_active,sort_order) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE content=VALUES(content),tags=VALUES(tags),is_active=VALUES(is_active),sort_order=VALUES(sort_order),updated_at=NOW()');
    foreach($items as $it){$ins->execute([$it['scope']??'global',$it['title']??'Başlıksız',$it['content']??'',$it['tags']??'',(int)($it['is_active']??1),(int)($it['sort_order']??100)]);} 
    echo json_encode(['ok'=>true,'count'=>count($items)], JSON_UNESCAPED_UNICODE); exit;
  }
  throw new Exception('Bilinmeyen işlem.');
}catch(Throwable $e){http_response_code(400); echo json_encode(['ok'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);} 
