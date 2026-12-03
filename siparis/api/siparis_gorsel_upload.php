<?php
if(!isset($_FILES['image'])) exit;
$dir = "../uploads/siparis-gorselleri/";
if(!file_exists($dir)) mkdir($dir, 0777, true);
$name = uniqid().".png";
move_uploaded_file($_FILES['image']['tmp_name'], $dir.$name);
echo json_encode(["ok"=>1]);
