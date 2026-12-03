<?php
// KY Home İkas ürün görsel yükleme endpoint'i
// Bu dosyayı HTML dosyasının yanına koyun. Resimler /uploads/ikas-products/ klasörüne kaydedilir.
header('Content-Type: application/json; charset=utf-8');

$uploadDir = __DIR__ . '/uploads/ikas-products/';
$publicDir = 'uploads/ikas-products/';
$maxSize = 8 * 1024 * 1024; // 8 MB
$allowed = [
  'image/jpeg' => 'jpg',
  'image/png'  => 'png',
  'image/webp' => 'webp',
  'image/gif'  => 'gif'
];

if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
  http_response_code(500);
  echo json_encode(['error' => 'uploads/ikas-products klasörü oluşturulamadı.']);
  exit;
}

if (empty($_FILES['images'])) {
  http_response_code(400);
  echo json_encode(['error' => 'Resim dosyası gelmedi.']);
  exit;
}

$files = $_FILES['images'];
$urls = [];
$count = is_array($files['name']) ? count($files['name']) : 0;
$finfo = new finfo(FILEINFO_MIME_TYPE);

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? '';
$basePath = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
$baseUrl = $scheme . '://' . $host . ($basePath ? $basePath . '/' : '/');

for ($i = 0; $i < $count; $i++) {
  if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
  if (($files['size'][$i] ?? 0) > $maxSize) continue;

  $tmp = $files['tmp_name'][$i];
  $mime = $finfo->file($tmp);
  if (!isset($allowed[$mime])) continue;

  $ext = $allowed[$mime];
  $name = 'kyhome-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
  $target = $uploadDir . $name;
  if (move_uploaded_file($tmp, $target)) {
    $urls[] = $baseUrl . $publicDir . $name;
  }
}

if (!$urls) {
  http_response_code(400);
  echo json_encode(['error' => 'Geçerli resim yüklenemedi. JPG, PNG, WEBP veya GIF deneyin.']);
  exit;
}

echo json_encode(['urls' => $urls], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
