<?php
require_once '../config.php';
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['uid'])) {
  http_response_code(401);
  echo json_encode(['ok'=>false,'error'=>'Oturum yok'], JSON_UNESCAPED_UNICODE);
  exit;
}

$pdoConn = null;
if (isset($db) && $db instanceof PDO) $pdoConn = $db;
else if (isset($pdo) && $pdo instanceof PDO) $pdoConn = $pdo;
else if (isset($conn) && $conn instanceof PDO) $pdoConn = $conn;

if (!$pdoConn) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'PDO bağlantısı bulunamadı. config.php içinde $db veya $pdo bekleniyor.'], JSON_UNESCAPED_UNICODE);
  exit;
}

$siparisId = isset($_GET['siparis_id']) ? intval($_GET['siparis_id']) : 0;
if ($siparisId <= 0) {
  echo json_encode(['ok'=>false,'error'=>'Geçersiz sipariş id'], JSON_UNESCAPED_UNICODE);
  exit;
}

try {
  $q = $pdoConn->prepare("
    SELECT urun_key, urun_ad, svg_sayisi, son_svg_tarihi, son_svg_kullanici
    FROM siparis_uretim_durumlari
    WHERE siparis_id = ?
  ");
  $q->execute([$siparisId]);

  $out = [];
  while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
    $out[(string)$r['urun_key']] = [
      'urun_key' => (string)$r['urun_key'],
      'urun_ad' => (string)($r['urun_ad'] ?? ''),
      'svg_sayisi' => intval($r['svg_sayisi'] ?? 0),
      'son_svg_tarihi' => $r['son_svg_tarihi'] ?? null,
      'son_svg_kullanici' => $r['son_svg_kullanici'] ?? null
    ];
  }

  echo json_encode(['ok'=>true,'items'=>$out], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
