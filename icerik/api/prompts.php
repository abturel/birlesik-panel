<?php
require __DIR__ . '/../app/auth.php'; require_login();
require __DIR__ . '/../app/db.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex');
try{
  $pdo=db(); $action=$_GET['action'] ?? 'list';
  if($action==='list'){
    $tasks=$pdo->query('SELECT * FROM ai_tasks ORDER BY task_type,title')->fetchAll();
    $providers=$pdo->query('SELECT slug,title,provider_type,is_active FROM ai_providers ORDER BY title')->fetchAll();
    echo json_encode(['ok'=>true,'tasks'=>$tasks,'providers'=>$providers], JSON_UNESCAPED_UNICODE); exit;
  }
  if($action==='save'){
    $id=(int)($_POST['id']??0); $key=preg_replace('/[^a-z0-9_\-]/','',strtolower($_POST['task_key']??'')); if(!$key) throw new Exception('Görev kodu boş.');
    $vals=[$key,$_POST['title']??$key,$_POST['task_type']??'text',$_POST['provider_slug']??'',$_POST['model_name']??'',$_POST['fallback_provider_slug']??'',$_POST['fallback_model_name']??'',$_POST['system_prompt']??'',$_POST['user_template']??'',(float)($_POST['temperature']??0.4),(int)($_POST['max_tokens']??1200),(int)($_POST['is_active']??1)];
    if($id){
      $old=$pdo->prepare('SELECT * FROM ai_tasks WHERE id=?'); $old->execute([$id]); $prev=$old->fetch();
      if($prev){$pdo->prepare('INSERT INTO ai_prompt_versions (task_key,snapshot_json,created_by) VALUES (?,?,?)')->execute([$prev['task_key'],json_encode($prev,JSON_UNESCAPED_UNICODE),$_SESSION['ky_user']??'admin']);}
      $pdo->prepare('UPDATE ai_tasks SET task_key=?,title=?,task_type=?,provider_slug=?,model_name=?,fallback_provider_slug=?,fallback_model_name=?,system_prompt=?,user_template=?,temperature=?,max_tokens=?,is_active=?,updated_at=NOW() WHERE id=?')->execute(array_merge($vals,[$id]));
    } else {
      $pdo->prepare('INSERT INTO ai_tasks (task_key,title,task_type,provider_slug,model_name,fallback_provider_slug,fallback_model_name,system_prompt,user_template,temperature,max_tokens,is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')->execute($vals);
    }
    echo json_encode(['ok'=>true], JSON_UNESCAPED_UNICODE); exit;
  }
  if($action==='versions'){
    $task=$_GET['task_key']??''; $st=$pdo->prepare('SELECT * FROM ai_prompt_versions WHERE task_key=? ORDER BY id DESC LIMIT 20'); $st->execute([$task]);
    echo json_encode(['ok'=>true,'versions'=>$st->fetchAll()], JSON_UNESCAPED_UNICODE); exit;
  }
  if($action==='delete'){
    $id=(int)($_POST['id']??0); if(!$id) throw new Exception('ID yok.');
    $pdo->prepare('DELETE FROM ai_tasks WHERE id=?')->execute([$id]); echo json_encode(['ok'=>true], JSON_UNESCAPED_UNICODE); exit;
  }
  throw new Exception('Bilinmeyen işlem.');
}catch(Throwable $e){http_response_code(400); echo json_encode(['ok'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);} 
