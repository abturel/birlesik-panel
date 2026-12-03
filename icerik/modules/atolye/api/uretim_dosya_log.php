<?php
require_once '../config.php';
if (empty($_SESSION['uid'])) {
  http_response_code(401);
  echo json_encode(['hata'=>'Giriş gerekli'], JSON_UNESCAPED_UNICODE);
  exit;
}
header('Content-Type: application/json; charset=utf-8');

try {
  $pdo->exec("CREATE TABLE IF NOT EXISTS uretim_dosya_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    siparis_no VARCHAR(100) NOT NULL,
    sablon_key VARCHAR(255) NOT NULL,
    sablon_ad VARCHAR(255) NOT NULL,
    tekrar_sayisi INT NOT NULL DEFAULT 1,
    kullanici_id INT NULL,
    kullanici_adi VARCHAR(255) NULL,
    ilk_uretim DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    son_uretim DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_sip_sablon (siparis_no, sablon_key)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch(Exception $e) {}

$method = $_SERVER['REQUEST_METHOD'];
$uid = $_SESSION['uid'] ?? null;
$kadi = $_SESSION['ad_soyad'] ?? ($_SESSION['kadi'] ?? ($_SESSION['kullanici_adi'] ?? 'Kullanıcı'));

if ($method === 'GET') {
  $siparis_no = trim($_GET['siparis_no'] ?? '');
  if ($siparis_no === '') { echo json_encode([]); exit; }
  $st = $pdo->prepare("SELECT * FROM uretim_dosya_log WHERE siparis_no=? ORDER BY sablon_ad ASC");
  $st->execute([$siparis_no]);
  echo json_encode($st->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);
  exit;
}

if ($method === 'POST') {
  $i = json_decode(file_get_contents('php://input'), true);
  if (!$i) { $i = $_POST; }

  $siparis_no = trim($i['siparis_no'] ?? '');
  $sablonlar = $i['sablonlar'] ?? [];

  if ($siparis_no === '') { echo json_encode(['hata'=>'Sipariş no yok'], JSON_UNESCAPED_UNICODE); exit; }
  if (!is_array($sablonlar) || !count($sablonlar)) { echo json_encode(['hata'=>'Şablon yok'], JSON_UNESCAPED_UNICODE); exit; }

  foreach ($sablonlar as $s) {
    if (is_string($s)) {
      $key = trim($s);
      $ad = trim($s);
    } else {
      $key = trim($s['key'] ?? $s['id'] ?? $s['ad'] ?? '');
      $ad = trim($s['ad'] ?? $s['label'] ?? $s['key'] ?? $key);
    }
    if ($key === '') continue;

    $st = $pdo->prepare("INSERT INTO uretim_dosya_log
      (siparis_no, sablon_key, sablon_ad, kullanici_id, kullanici_adi, ilk_uretim, son_uretim, tekrar_sayisi)
      VALUES (?, ?, ?, ?, ?, NOW(), NOW(), 1)
      ON DUPLICATE KEY UPDATE
        sablon_ad=VALUES(sablon_ad),
        kullanici_id=VALUES(kullanici_id),
        kullanici_adi=VALUES(kullanici_adi),
        son_uretim=NOW(),
        tekrar_sayisi=tekrar_sayisi+1");
    $st->execute([$siparis_no, $key, $ad, $uid, $kadi]);
  }

  echo json_encode(['ok'=>1], JSON_UNESCAPED_UNICODE);
  exit;
}

echo json_encode(['hata'=>'Geçersiz istek'], JSON_UNESCAPED_UNICODE);
