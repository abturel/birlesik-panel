<?php
require_once '../config.php';
header('Content-Type: application/json; charset=utf-8');

function cevap($d,$c=200){ http_response_code($c); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
if (empty($_SESSION['uid']) || !in_array($_SESSION['rol'] ?? '', ['admin','personel'], true)) cevap(['hata'=>'Yetki yok'],403);
if ($_SERVER['REQUEST_METHOD'] !== 'PUT') cevap(['hata'=>'Geçersiz istek'],405);
$in=json_decode(file_get_contents('php://input'),true) ?: [];
$id=(int)($in['id'] ?? 0);
$asama=trim((string)($in['kargo_asama'] ?? ''));
$izinli=['hazir','paketlendi','onaylandi'];
if(!$id || !in_array($asama,$izinli,true)) cevap(['hata'=>'Eksik veya geçersiz veri'],400);

try{
  $cols=$pdo->query("SHOW COLUMNS FROM siparisler LIKE 'kargo_asama'")->fetch();
  if(!$cols){
    $pdo->exec("ALTER TABLE siparisler ADD COLUMN kargo_asama VARCHAR(20) NOT NULL DEFAULT 'hazir' AFTER metal_renk");
  }
  $cols2=$pdo->query("SHOW COLUMNS FROM siparisler LIKE 'kargo_asama_guncelleme'")->fetch();
  if(!$cols2){
    $pdo->exec("ALTER TABLE siparisler ADD COLUMN kargo_asama_guncelleme DATETIME NULL AFTER kargo_asama");
  }

  $s=$pdo->prepare("SELECT siparis_no,kargo_asama FROM siparisler WHERE id=?");
  $s->execute([$id]);
  $sip=$s->fetch(PDO::FETCH_ASSOC);
  if(!$sip) cevap(['hata'=>'Sipariş bulunamadı'],404);

  $pdo->prepare("UPDATE siparisler SET kargo_asama=?, kargo_asama_guncelleme=NOW() WHERE id=?")->execute([$asama,$id]);

  try{
    $kadi=$_SESSION['kadi'] ?? 'sistem';
    $etiket=['hazir'=>'Hazır','paketlendi'=>'Paketlendi','onaylandi'=>'Onaylandı'][$asama] ?? $asama;
    $pdo->prepare("INSERT INTO bildirimler (tip,mesaj,siparis_id,siparis_no,olusturan) VALUES (?,?,?,?,?)")
      ->execute(['durum', ($sip['siparis_no'] ?? '')." kargo akışı: ".$etiket." (".$kadi.")", $id, $sip['siparis_no'] ?? '', $kadi]);
  }catch(Exception $e){}

  cevap(['basarili'=>true,'kargo_asama'=>$asama]);
}catch(Exception $e){ cevap(['hata'=>$e->getMessage()],500); }
