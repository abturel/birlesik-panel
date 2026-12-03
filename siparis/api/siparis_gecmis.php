<?php
require_once '../config.php';
girisKontrol();

$id = intval($_GET['id'] ?? 0);
if (!$id) jsonCevap([]);

try {
    $r = $pdo->prepare("SELECT * FROM siparis_gecmis WHERE siparis_id=? ORDER BY tarih ASC, id ASC LIMIT 100");
    $r->execute([$id]);
    jsonCevap($r->fetchAll());
} catch(Exception $e) {
    jsonCevap([]);
}
