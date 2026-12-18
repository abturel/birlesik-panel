<?php
require_once __DIR__ . '/db.php';

function ai_secret_key(): string {
  $secret = defined('APP_SECRET') ? APP_SECRET : 'CHANGE_ME';
  return hash('sha256', $secret, true);
}
function ai_encrypt(?string $plain): ?string {
  if ($plain === null || $plain === '') return null;
  $iv = random_bytes(16);
  $cipher = openssl_encrypt($plain, 'AES-256-CBC', ai_secret_key(), OPENSSL_RAW_DATA, $iv);
  return base64_encode($iv.$cipher);
}
function ai_decrypt(?string $enc): string {
  if (!$enc) return '';
  $raw = base64_decode($enc, true);
  if (!$raw || strlen($raw) < 17) return '';
  $iv = substr($raw, 0, 16);
  $cipher = substr($raw, 16);
  $plain = openssl_decrypt($cipher, 'AES-256-CBC', ai_secret_key(), OPENSSL_RAW_DATA, $iv);
  return $plain ?: '';
}
function ai_json($v){ return json_decode($v ?: '{}', true) ?: []; }
function ai_path_get($data, $path){
  if (!$path) return null;
  foreach(explode('.', $path) as $p){
    if ($p === '') continue;
    if (is_array($data) && array_key_exists($p, $data)) $data = $data[$p];
    else return null;
  }
  return $data;
}
function ai_template(string $tpl, array $vars): string {
  return preg_replace_callback('/{{\s*([a-zA-Z0-9_\.\-]+)\s*}}/', function($m) use ($vars){
    $key=$m[1]; return isset($vars[$key]) ? (is_scalar($vars[$key]) ? (string)$vars[$key] : json_encode($vars[$key], JSON_UNESCAPED_UNICODE)) : '';
  }, $tpl);
}
function ai_http_json(string $url, array $headers, array $payload, int $timeout=90): array {
  $ch = curl_init($url);
  curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_POST=>true, CURLOPT_HTTPHEADER=>$headers, CURLOPT_POSTFIELDS=>json_encode($payload, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES), CURLOPT_TIMEOUT=>$timeout]);
  $body = curl_exec($ch); $err = curl_error($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  if ($body === false) throw new Exception('AI bağlantı hatası: '.$err);
  $json = json_decode($body, true);
  if ($code < 200 || $code >= 300) throw new Exception('AI HTTP '.$code.': '.substr($body,0,500));
  if (!is_array($json)) throw new Exception('AI yanıtı JSON değil: '.substr($body,0,250));
  return $json;
}
function ai_call_provider(array $provider, array $task, array $vars): string {
  $type = $provider['provider_type'];
  $key = ai_decrypt($provider['api_key_enc'] ?? '');
  $base = rtrim($provider['base_url'] ?: '', '/');
  $endpoint = $provider['endpoint_path'] ?: '';
  $model = $task['model_name'] ?: ($vars['model'] ?? '');
  $system = ai_template($task['system_prompt'] ?: '', $vars);
  if(!empty($vars['memory']) && strpos($task['system_prompt'] ?? '', '{{memory}}')===false){ $system = trim($system."\n\nKALICI HAFIZA VE BİLGİ DEPOSU:\n".$vars['memory']); }
  $user = ai_template($task['user_template'] ?: '{{input}}', $vars);
  $max = (int)($task['max_tokens'] ?: 1200);
  $temp = (float)($task['temperature'] ?: 0.4);
  if ($type === 'openai') {
    if (!$key) throw new Exception('OpenAI API anahtarı girilmemiş.');
    $url = $base.($endpoint ?: '/v1/responses');
    $payload = ['model'=>$model, 'input'=>[['role'=>'system','content'=>$system],['role'=>'user','content'=>$user]], 'max_output_tokens'=>$max];
    if (!preg_match('/^(gpt-image|dall-e)/i', (string)$model) && in_array($endpoint, ['', '/v1/responses'], true)) {
      // Metin gorevleri merkezi modelle (Ayarlar); kaldirilmis modelde otomatik yedek (18.12.2026)
      require_once __DIR__ . '/ai_model.php';
      $payload['model'] = ky_ai_model();
      $j = ky_openai_yanit($payload, 90, (string)($task['task_key'] ?? 'gorev'), 'ai_engine', $kullanilan, [$provider, $key]);
    } else $j = ai_http_json($url, ['Content-Type: application/json','Authorization: Bearer '.$key], $payload);
    if (!empty($j['output_text'])) return trim($j['output_text']);
    $out = $j['output'][0]['content'][0]['text'] ?? null;
    if ($out) return trim($out);
    return trim(json_encode($j, JSON_UNESCAPED_UNICODE));
  }
  if ($type === 'anthropic') {
    if (!$key) throw new Exception('Anthropic API anahtarı girilmemiş.');
    $url = $base.($endpoint ?: '/v1/messages');
    $payload = ['model'=>$model ?: 'claude-sonnet-4-6', 'max_tokens'=>$max, 'temperature'=>$temp, 'system'=>$system, 'messages'=>[['role'=>'user','content'=>$user]]];
    $j = ai_http_json($url, ['Content-Type: application/json','x-api-key: '.$key,'anthropic-version: 2023-06-01'], $payload);
    return trim($j['content'][0]['text'] ?? json_encode($j, JSON_UNESCAPED_UNICODE));
  }
  if ($type === 'openai_compatible') {
    if (!$key) throw new Exception('API anahtarı girilmemiş.');
    $url = $base.($endpoint ?: '/v1/chat/completions');
    $payload = ['model'=>$model, 'messages'=>[['role'=>'system','content'=>$system],['role'=>'user','content'=>$user]], 'temperature'=>$temp, 'max_tokens'=>$max];
    $j = ai_http_json($url, ['Content-Type: application/json',($provider['auth_header'] ?: 'Authorization').': '.trim(($provider['auth_prefix'] ?: 'Bearer').' '.$key)], $payload);
    return trim($j['choices'][0]['message']['content'] ?? json_encode($j, JSON_UNESCAPED_UNICODE));
  }
  // custom_http: Kie.ai dahil farklı yapay zekalar için esnek adaptör.
  if ($type === 'custom_http') {
    if (!$base) throw new Exception('Base URL boş.');
    $url = $base.$endpoint;
    $tpl = $provider['request_template'] ?: '{"model":"{{model}}","prompt":"{{input}}"}';
    $vars2 = array_merge($vars, ['model'=>$model,'system'=>$system,'input'=>$user,'prompt'=>$user]);
    $payload = json_decode(ai_template($tpl, $vars2), true);
    if (!is_array($payload)) throw new Exception('Özel API request template JSON değil.');
    $headers = ['Content-Type: application/json'];
    if ($key) $headers[] = ($provider['auth_header'] ?: 'Authorization').': '.trim(($provider['auth_prefix'] ?: 'Bearer').' '.$key);
    $j = ai_http_json($url, $headers, $payload, 120);
    $path = $provider['response_path'] ?: '';
    $val = $path ? ai_path_get($j, $path) : null;
    if (is_string($val)) return trim($val);
    return trim(json_encode($j, JSON_UNESCAPED_UNICODE));
  }
  throw new Exception('Desteklenmeyen provider: '.$type);
}

function ai_memory_text(string $scope='global'): string {
  try{
    $pdo=db();
    $scopes=['global'];
    if($scope && $scope!=='global') $scopes[]=$scope;
    $in=implode(',', array_fill(0,count($scopes),'?'));
    $st=$pdo->prepare("SELECT scope,title,content FROM ai_memory WHERE is_active=1 AND scope IN ($in) ORDER BY scope='global' DESC, sort_order, title");
    $st->execute($scopes);
    $rows=$st->fetchAll();
    $out=[];
    foreach($rows as $r){ $out[]='['.$r['scope'].'] '.$r['title'].': '.$r['content']; }
    return implode("\n", $out);
  }catch(Throwable $e){ return ''; }
}


function ai_knowledge_text(string $scope='global', string $query='', int $limit=8): string {
  try{
    $pdo=db();
    $scopes=['global'];
    if($scope && $scope!=='global') $scopes[]=$scope;
    $in=implode(',', array_fill(0,count($scopes),'?'));
    $params=$scopes;
    $where="d.is_active=1 AND d.scope IN ($in)";
    if(trim($query)!==''){
      $where.=" AND (d.title LIKE ? OR d.tags LIKE ? OR c.content LIKE ?)";
      $like='%'.trim($query).'%'; array_push($params,$like,$like,$like);
    }
    $sql="SELECT d.scope,d.title,d.tags,c.content FROM knowledge_chunks c JOIN knowledge_documents d ON d.id=c.document_id WHERE $where ORDER BY d.scope='global' DESC,d.updated_at DESC,c.chunk_order LIMIT ".max(1,min(20,$limit));
    $st=$pdo->prepare($sql); $st->execute($params);
    $rows=$st->fetchAll();
    if(!$rows && trim($query)!==''){
      $params=$scopes;
      $st=$pdo->prepare("SELECT d.scope,d.title,d.tags,c.content FROM knowledge_chunks c JOIN knowledge_documents d ON d.id=c.document_id WHERE d.is_active=1 AND d.scope IN ($in) ORDER BY d.scope='global' DESC,d.updated_at DESC,c.chunk_order LIMIT ".max(1,min(20,$limit)));
      $st->execute($params); $rows=$st->fetchAll();
    }
    $out=[];
    foreach($rows as $r){ $out[]="[Bilgi Deposu / {$r['scope']}] {$r['title']}\n".$r['content']; }
    return implode("\n\n---\n\n", $out);
  }catch(Throwable $e){ return ''; }
}

function ai_run_task(string $taskKey, array $vars, string $module=''): array {
  $t0=microtime(true); $pdo=db();
  $st=$pdo->prepare('SELECT * FROM ai_tasks WHERE task_key=? AND is_active=1'); $st->execute([$taskKey]); $task=$st->fetch();
  if(!$task) throw new Exception('AI görevi bulunamadı: '.$taskKey);
  $memScope = $vars['memory_scope'] ?? $module ?? 'global';
  if(empty($vars['memory'])) $vars['memory'] = ai_memory_text($memScope);
  if(empty($vars['module_memory']) && $memScope) $vars['module_memory'] = ai_memory_text($memScope);
  if(empty($vars['knowledge'])){
    $q=trim(($vars['title'] ?? '').' '.($vars['topic'] ?? '').' '.($vars['brief'] ?? '').' '.($vars['keywords'] ?? ''));
    $vars['knowledge'] = ai_knowledge_text($memScope, $q, 8);
  }
  if(!empty($vars['knowledge']) && strpos($task['system_prompt'] ?? '', '{{knowledge}}')===false){
    $vars['memory'] = trim(($vars['memory'] ?? '')."

BİLGİ DEPOSU:
".$vars['knowledge']);
  }
  $st=$pdo->prepare('SELECT * FROM ai_providers WHERE slug=? AND is_active=1'); $st->execute([$task['provider_slug']]); $provider=$st->fetch();
  if(!$provider) throw new Exception('AI provider bulunamadı veya pasif: '.$task['provider_slug']);
  try{
    $out = ai_call_provider($provider, $task, $vars);
    $ms=(int)((microtime(true)-$t0)*1000);
    $pdo->prepare('INSERT INTO ai_logs (task_key,provider_slug,model_name,module,status,input_chars,output_chars,response_ms) VALUES (?,?,?,?,?,?,?,?)')->execute([$taskKey,$provider['slug'],$task['model_name'],$module,'ok',strlen(json_encode($vars,JSON_UNESCAPED_UNICODE)),strlen($out),$ms]);
    return ['ok'=>true,'output'=>$out,'provider'=>$provider['slug'],'model'=>$task['model_name'],'ms'=>$ms];
  }catch(Throwable $e){
    if(!empty($task['fallback_provider_slug'])){
      $st=$pdo->prepare('SELECT * FROM ai_providers WHERE slug=? AND is_active=1'); $st->execute([$task['fallback_provider_slug']]); $fb=$st->fetch();
      if($fb){ try{ $task['model_name']=$task['fallback_model_name'] ?: $task['model_name']; $out=ai_call_provider($fb,$task,$vars); $ms=(int)((microtime(true)-$t0)*1000); $pdo->prepare('INSERT INTO ai_logs (task_key,provider_slug,model_name,module,status,input_chars,output_chars,response_ms) VALUES (?,?,?,?,?,?,?,?)')->execute([$taskKey,$fb['slug'],$task['model_name'],$module,'fallback_ok',strlen(json_encode($vars,JSON_UNESCAPED_UNICODE)),strlen($out),$ms]); return ['ok'=>true,'output'=>$out,'provider'=>$fb['slug'],'model'=>$task['model_name'],'ms'=>$ms,'fallback'=>true]; }catch(Throwable $e2){} }
    }
    $ms=(int)((microtime(true)-$t0)*1000); $pdo->prepare('INSERT INTO ai_logs (task_key,provider_slug,model_name,module,status,error_message,response_ms) VALUES (?,?,?,?,?,?,?)')->execute([$taskKey,$provider['slug'],$task['model_name'],$module,'error',$e->getMessage(),$ms]);
    throw $e;
  }
}
?>
