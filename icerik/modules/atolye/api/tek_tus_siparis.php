<?php
require_once '../config.php';
require_once __DIR__ . '/../../../app/urun_secim.php';
if (empty($_SESSION['uid']) || ($_SESSION['rol'] ?? '') !== 'admin') { http_response_code(403); echo json_encode(['hata'=>'Yetki yok']); exit; }
header('Content-Type: application/json; charset=utf-8');
$i = json_decode(file_get_contents('php://input'), true) ?: [];
try { $pdo->exec("ALTER TABLE siparisler ADD COLUMN alici_adi VARCHAR(255) NULL DEFAULT NULL"); } catch(Exception $e) {}
try { $pdo->exec("ALTER TABLE siparisler ADD COLUMN telefon VARCHAR(50) NULL DEFAULT NULL"); } catch(Exception $e) {}
try { $pdo->exec("ALTER TABLE siparisler ADD COLUMN adres TEXT NULL"); } catch(Exception $e) {}
try { $pdo->exec("ALTER TABLE siparisler ADD COLUMN whatsapp_raw TEXT NULL"); } catch(Exception $e) {}
try { $pdo->exec("ALTER TABLE siparisler ADD COLUMN web_siparis_no VARCHAR(100) NULL DEFAULT NULL"); } catch(Exception $e) {}
$sn = trim($i['siparis_no'] ?? '');
if ($sn === '') $sn = 'KY-' . date('ymd') . '-' . rand(100,999);
$ma = trim($i['musteri_adi'] ?? '') ?: $sn;
$ut = trim($i['urun_tipi'] ?? '');
$urunId = trim((string)($i['ikas_urun_id'] ?? ''));
if ($urunId !== '') { $ub = ky_urun_bilgi($pdo, $urunId); if (!$ub) { http_response_code(400); echo json_encode(['hata'=>'Seçilen ikas ürünü katalogda yok'], JSON_UNESCAPED_UNICODE); exit; } $ut = $ub['urun_tipi']; }
$detay = trim($i['detaylar'] ?? '');
if (!$ut || !$detay) { http_response_code(400); echo json_encode(['hata'=>'Ürün tipi veya detay eksik']); exit; }
$adimlar = json_encode($i['adimlar'] ?? [], JSON_UNESCAPED_UNICODE);
$durumId = intval($i['durum_id'] ?? 0);
if (!$durumId) {
  try { $q=$pdo->prepare("SELECT id FROM durumlar WHERE LOWER(ad) IN ('hazırlanıyor','hazirlaniyor') ORDER BY id LIMIT 1"); $q->execute(); $durumId=(int)$q->fetchColumn(); } catch(Exception $e) {}
  if (!$durumId) $durumId = 1;
}
try {
  $stmt=$pdo->prepare("INSERT INTO siparisler (siparis_no,musteri_adi,urun_tipi,detaylar,notlar,uyari_notu,oncelik,durum_id,atanan_kullanici_id,adimlar,adim_kullanici,adim_tarih,alici_adi,telefon,adres,whatsapp_raw,web_siparis_no) VALUES (?,?,?,?,?,?,?,?,?,?,'{}','{}',?,?,?,?,?)");
  $stmt->execute([$sn,$ma,$ut,$detay,$i['notlar']??'',$i['uyari_notu']??'',$i['oncelik']??'normal',$durumId,($i['atanan_kullanici_id']??null),$adimlar,$i['alici_adi']??null,$i['telefon']??null,$i['adres']??null,$i['whatsapp_raw']??null,$i['web_siparis_no']??null]);
  $nid = (int)$pdo->lastInsertId(); $urunSonuc = null;
  if ($urunId !== '') { try { $urunSonuc = ky_urun_siparise_uygula($pdo, $nid, $urunId, null, true); } catch (Throwable $e) { error_log('tek_tus urun #' . $nid . ': ' . $e->getMessage()); $urunSonuc = ['hata' => 'Ürün siparişe uygulanamadı; parçaları ve folyoları kontrol edin.']; } }
  echo json_encode(['basarili'=>true,'id'=>$nid,'siparis_no'=>$sn] + ($urunSonuc ? ['urun' => $urunSonuc] : []), JSON_UNESCAPED_UNICODE);
} catch(Exception $e) { error_log('tek_tus_siparis: '.$e->getMessage()); http_response_code(500); echo json_encode(['hata'=>'Sipariş kaydedilemedi.'], JSON_UNESCAPED_UNICODE); }
