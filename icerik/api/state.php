<?php
require_once __DIR__ . '/../app/auth.php';
require_login();
require_once __DIR__ . '/../app/db.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex');
$method = $_SERVER['REQUEST_METHOD'];
$module = preg_replace('/[^a-zA-Z0-9_\-]/','', $_GET['module'] ?? 'global');
$key = preg_replace('/[^a-zA-Z0-9_\-]/','', $_GET['key'] ?? 'default');
try {
  if ($method === 'GET') {
    $st=db()->prepare('SELECT data_json, updated_at FROM app_state WHERE module=? AND item_key=? LIMIT 1');
    $st->execute([$module,$key]); $r=$st->fetch();
    echo json_encode(['ok'=>true,'data'=>$r?json_decode($r['data_json'],true):null,'updated_at'=>$r['updated_at']??null]); exit;
  }
  if ($method === 'POST') {
    verify_csrf();
    $raw=file_get_contents('php://input');
    json_decode($raw, true); if (json_last_error() !== JSON_ERROR_NONE) throw new Exception('Geçersiz JSON');
    $st=db()->prepare('INSERT INTO app_state(module,item_key,data_json) VALUES(?,?,?) ON DUPLICATE KEY UPDATE data_json=VALUES(data_json), updated_at=CURRENT_TIMESTAMP');
    $st->execute([$module,$key,$raw]);
    echo json_encode(['ok'=>true]); exit;
  }
  http_response_code(405); echo json_encode(['ok'=>false,'error'=>'Method']);
} catch(Throwable $e) { http_response_code(500); echo json_encode(['ok'=>false,'error'=>$e->getMessage()]); }
?>
