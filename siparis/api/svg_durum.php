<?php
require_once '../config.php';
header('Content-Type: application/json');

$siparis_id = intval($_GET['siparis_id'] ?? 0);

$q = $db->prepare("SELECT urun_key, svg_sayisi FROM siparis_uretim_durumlari WHERE siparis_id=?");
$q->execute([$siparis_id]);

$out = [];
while($r = $q->fetch(PDO::FETCH_ASSOC)){
  $out[$r['urun_key']] = $r['svg_sayisi'];
}

echo json_encode($out);
