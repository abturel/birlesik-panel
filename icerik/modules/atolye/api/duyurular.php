<?php
require_once '../config.php';
girisKontrol();

$m = $_SERVER['REQUEST_METHOD'];
$i = json_decode(file_get_contents('php://input'), true) ?? [];

switch($m) {

case 'GET':
    $tip = $_GET['tip'] ?? 'liste';

    if($tip === 'son') {
        // Monitor/polling için — son X saniyede eklenen duyuru
        $sn = $_GET['son_id'] ?? 0;
        $row = $pdo->prepare("SELECT * FROM duyurular WHERE aktif=1 AND id > ? ORDER BY id DESC LIMIT 1");
        $row->execute([intval($sn)]);
        $d = $row->fetch();
        jsonCevap($d ?: null);
    }

    // Liste
    $rows = $pdo->query("SELECT * FROM duyurular ORDER BY id DESC LIMIT 100")->fetchAll();
    jsonCevap($rows);
    break;

case 'POST':
    if($_SESSION['rol'] !== 'admin') jsonCevap(['hata'=>'Yetki yok'],403);
    $b = trim($i['baslik'] ?? '');
    $ic = trim($i['icerik'] ?? '');
    $ps = intval($i['popup_sure'] ?? 8);
    if(!$b || !$ic) jsonCevap(['hata'=>'Başlık ve içerik zorunlu'],400);
    $pdo->prepare("INSERT INTO duyurular (baslik,icerik,popup_sure,olusturan) VALUES(?,?,?,?)")
        ->execute([$b,$ic,$ps,$_SESSION['kadi']]);
    jsonCevap(['basarili'=>true,'id'=>$pdo->lastInsertId()]);
    break;

case 'PUT':
    if($_SESSION['rol'] !== 'admin') jsonCevap(['hata'=>'Yetki yok'],403);
    $id = intval($i['id'] ?? 0);
    if(!$id) jsonCevap(['hata'=>'ID eksik'],400);
    $g=[]; $p=[];
    if(isset($i['baslik'])){$g[]='baslik=?';$p[]=$i['baslik'];}
    if(isset($i['icerik'])){$g[]='icerik=?';$p[]=$i['icerik'];}
    if(isset($i['popup_sure'])){$g[]='popup_sure=?';$p[]=intval($i['popup_sure']);}
    if(isset($i['aktif'])){$g[]='aktif=?';$p[]=intval($i['aktif']);}
    if(empty($g)) jsonCevap(['hata'=>'Alan yok'],400);
    $p[]=$id;
    $pdo->prepare("UPDATE duyurular SET ".implode(',',$g)." WHERE id=?")->execute($p);
    jsonCevap(['basarili'=>true]);
    break;

case 'DELETE':
    if($_SESSION['rol'] !== 'admin') jsonCevap(['hata'=>'Yetki yok'],403);
    $id = intval($_GET['id'] ?? 0);
    $pdo->prepare("DELETE FROM duyurular WHERE id=?")->execute([$id]);
    jsonCevap(['basarili'=>true]);
    break;

default:
    jsonCevap(['hata'=>'Geçersiz'],405);
}
