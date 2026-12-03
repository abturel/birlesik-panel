<?php
require __DIR__ . '/../app/auth.php'; require_login();
require __DIR__ . '/../app/ai_engine.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex');
$action=$_GET['action'] ?? '';
function ai_provider_defaults($type){
  $type=strtolower(trim($type ?: 'openai'));
  if($type==='openai') return [
    'slug'=>'openai','title'=>'OpenAI','provider_type'=>'openai','base_url'=>'https://api.openai.com','endpoint_path'=>'/v1/responses','auth_header'=>'Authorization','auth_prefix'=>'Bearer','request_template'=>'','response_path'=>'output_text','is_active'=>1
  ];
  if($type==='anthropic') return [
    'slug'=>'anthropic','title'=>'Claude / Anthropic','provider_type'=>'anthropic','base_url'=>'https://api.anthropic.com','endpoint_path'=>'/v1/messages','auth_header'=>'x-api-key','auth_prefix'=>'','request_template'=>'','response_path'=>'content.0.text','is_active'=>1
  ];
  if($type==='kie') return [
    'slug'=>'kie','title'=>'Kie.ai','provider_type'=>'custom_http','base_url'=>'https://api.kie.ai','endpoint_path'=>'','auth_header'=>'Authorization','auth_prefix'=>'Bearer','request_template'=>'','response_path'=>'','is_active'=>1
  ];
  if($type==='openai_compatible') return [
    'slug'=>'openai_compatible','title'=>'OpenAI Compatible','provider_type'=>'openai_compatible','base_url'=>'','endpoint_path'=>'/v1/chat/completions','auth_header'=>'Authorization','auth_prefix'=>'Bearer','request_template'=>'','response_path'=>'choices.0.message.content','is_active'=>1
  ];
  return ['slug'=>'custom','title'=>'Özel API','provider_type'=>'custom_http','base_url'=>'','endpoint_path'=>'','auth_header'=>'Authorization','auth_prefix'=>'Bearer','request_template'=>'{"model":"{{model}}","prompt":"{{input}}"}','response_path'=>'','is_active'=>1];
}
try{
  $pdo=db();
  if($action==='list'){
    $providers=$pdo->query("SELECT id,slug,title,provider_type,base_url,endpoint_path,auth_header,auth_prefix,response_path,is_active,created_at,updated_at, IF(api_key_enc IS NULL OR api_key_enc='',0,1) has_key FROM ai_providers ORDER BY title")->fetchAll();
    $tasks=$pdo->query("SELECT * FROM ai_tasks ORDER BY task_type,title")->fetchAll();
    $logs=$pdo->query("SELECT * FROM ai_logs ORDER BY id DESC LIMIT 30")->fetchAll();
    echo json_encode(['ok'=>true,'providers'=>$providers,'tasks'=>$tasks,'logs'=>$logs], JSON_UNESCAPED_UNICODE); exit;
  }
  if($action==='preset'){
    $type=$_GET['type'] ?? 'openai';
    echo json_encode(['ok'=>true,'preset'=>ai_provider_defaults($type)], JSON_UNESCAPED_UNICODE); exit;
  }
  if($action==='quick_save_provider'){
    $raw=json_decode(file_get_contents('php://input'),true) ?: [];
    $type=strtolower(trim($raw['provider_type'] ?? 'openai'));
    $apiKey=trim($raw['api_key'] ?? '');
    $slug=preg_replace('/[^a-z0-9_\-]/','',strtolower($raw['slug'] ?? $type));
    $d=ai_provider_defaults($type);
    if($type==='kie') $slug='kie';
    if($type==='anthropic') $slug='anthropic';
    if($type==='openai') $slug='openai';
    $d['slug']=$slug;
    if(!empty($raw['title'])) $d['title']=$raw['title'];
    if(!empty($raw['base_url'])) $d['base_url']=$raw['base_url'];
    if(array_key_exists('endpoint_path',$raw) && $raw['endpoint_path']!=='') $d['endpoint_path']=$raw['endpoint_path'];
    if(array_key_exists('request_template',$raw)) $d['request_template']=$raw['request_template'];
    if(array_key_exists('response_path',$raw)) $d['response_path']=$raw['response_path'];
    if(!$slug) throw new Exception('Provider adı boş.');
    $exists=$pdo->prepare('SELECT id,api_key_enc FROM ai_providers WHERE slug=?'); $exists->execute([$slug]); $old=$exists->fetch();
    $apiEnc = $apiKey!=='' ? ai_encrypt($apiKey) : ($old['api_key_enc'] ?? '');
    if($old){
      $pdo->prepare('UPDATE ai_providers SET title=?,provider_type=?,base_url=?,endpoint_path=?,auth_header=?,auth_prefix=?,request_template=?,response_path=?,is_active=?,api_key_enc=?,updated_at=NOW() WHERE slug=?')
        ->execute([$d['title'],$d['provider_type'],$d['base_url'],$d['endpoint_path'],$d['auth_header'],$d['auth_prefix'],$d['request_template'],$d['response_path'],1,$apiEnc,$slug]);
    }else{
      $pdo->prepare('INSERT INTO ai_providers (slug,title,provider_type,base_url,endpoint_path,auth_header,auth_prefix,request_template,response_path,is_active,api_key_enc) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$slug,$d['title'],$d['provider_type'],$d['base_url'],$d['endpoint_path'],$d['auth_header'],$d['auth_prefix'],$d['request_template'],$d['response_path'],1,$apiEnc]);
    }
    echo json_encode(['ok'=>true,'slug'=>$slug,'has_key'=>$apiEnc!==''?1:0], JSON_UNESCAPED_UNICODE); exit;
  }
  if($action==='save_provider'){
    $id=(int)($_POST['id']??0);
    $providerType=$_POST['provider_type']??'openai';
    $d=ai_provider_defaults($providerType);
    $slug=preg_replace('/[^a-z0-9_\-]/','',strtolower($_POST['slug']??$d['slug']));
    if(!$slug) throw new Exception('Provider slug boş.');
    $title=trim($_POST['title']??'') ?: $d['title'];
    $ptype=$_POST['provider_type']??$d['provider_type'];
    // Kie formda custom_http olarak gelebilir, özel alanları bozmadan kaydet.
    $base=$_POST['base_url']??$d['base_url'];
    $endpoint=$_POST['endpoint_path']??$d['endpoint_path'];
    $authH=$_POST['auth_header']??$d['auth_header'];
    $authP=$_POST['auth_prefix']??$d['auth_prefix'];
    $tpl=$_POST['request_template']??$d['request_template'];
    $resp=$_POST['response_path']??$d['response_path'];
    $active=(int)($_POST['is_active']??1);
    $apiKey=trim($_POST['api_key']??'');
    $fields=[$slug,$title,$ptype,$base,$endpoint,$authH,$authP,$tpl,$resp,$active];
    if($id){
      if($apiKey!==''){
        $sql="UPDATE ai_providers SET slug=?,title=?,provider_type=?,base_url=?,endpoint_path=?,auth_header=?,auth_prefix=?,request_template=?,response_path=?,is_active=?,api_key_enc=?,updated_at=NOW() WHERE id=?";
        $pdo->prepare($sql)->execute(array_merge($fields,[ai_encrypt($apiKey),$id]));
      } else {
        $sql="UPDATE ai_providers SET slug=?,title=?,provider_type=?,base_url=?,endpoint_path=?,auth_header=?,auth_prefix=?,request_template=?,response_path=?,is_active=?,updated_at=NOW() WHERE id=?";
        $pdo->prepare($sql)->execute(array_merge($fields,[$id]));
      }
    } else {
      $exists=$pdo->prepare('SELECT id,api_key_enc FROM ai_providers WHERE slug=?'); $exists->execute([$slug]); $old=$exists->fetch();
      if($old){
        $apiEnc = $apiKey!=='' ? ai_encrypt($apiKey) : ($old['api_key_enc'] ?? '');
        $pdo->prepare('UPDATE ai_providers SET title=?,provider_type=?,base_url=?,endpoint_path=?,auth_header=?,auth_prefix=?,request_template=?,response_path=?,is_active=?,api_key_enc=?,updated_at=NOW() WHERE slug=?')
          ->execute([$title,$ptype,$base,$endpoint,$authH,$authP,$tpl,$resp,$active,$apiEnc,$slug]);
      } else {
        $sql="INSERT INTO ai_providers (slug,title,provider_type,base_url,endpoint_path,auth_header,auth_prefix,request_template,response_path,is_active,api_key_enc) VALUES (?,?,?,?,?,?,?,?,?,?,?)";
        $pdo->prepare($sql)->execute(array_merge($fields,[ai_encrypt($apiKey)]));
      }
    }
    echo json_encode(['ok'=>true], JSON_UNESCAPED_UNICODE); exit;
  }
  if($action==='save_task'){
    $id=(int)($_POST['id']??0); $key=preg_replace('/[^a-z0-9_\-]/','',strtolower($_POST['task_key']??'')); if(!$key) throw new Exception('Görev anahtarı boş.');
    $vals=[$key,$_POST['title']??$key,$_POST['task_type']??'text',$_POST['provider_slug']??'',$_POST['model_name']??'',$_POST['fallback_provider_slug']??'',$_POST['fallback_model_name']??'',$_POST['system_prompt']??'',$_POST['user_template']??'',(float)($_POST['temperature']??0.4),(int)($_POST['max_tokens']??1200),(int)($_POST['is_active']??1)];
    if($id){$pdo->prepare("UPDATE ai_tasks SET task_key=?,title=?,task_type=?,provider_slug=?,model_name=?,fallback_provider_slug=?,fallback_model_name=?,system_prompt=?,user_template=?,temperature=?,max_tokens=?,is_active=?,updated_at=NOW() WHERE id=?")->execute(array_merge($vals,[$id]));}
    else {$pdo->prepare("INSERT INTO ai_tasks (task_key,title,task_type,provider_slug,model_name,fallback_provider_slug,fallback_model_name,system_prompt,user_template,temperature,max_tokens,is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)")->execute($vals);} 
    echo json_encode(['ok'=>true], JSON_UNESCAPED_UNICODE); exit;
  }
  if($action==='run'){
    $raw=json_decode(file_get_contents('php://input'),true) ?: [];
    $task=$raw['task_key'] ?? 'product_description'; $vars=$raw['vars'] ?? []; $module=$raw['module'] ?? 'test';
    $res=ai_run_task($task, is_array($vars)?$vars:[], $module);
    echo json_encode($res, JSON_UNESCAPED_UNICODE); exit;
  }
  throw new Exception('Bilinmeyen işlem.');
}catch(Throwable $e){ http_response_code(400); echo json_encode(['ok'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE); }
?>
