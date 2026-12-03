<?php
// Oturum verilerini JS'e aktar
$sess = [
    'uid' => $_SESSION['uid'] ?? 0,
    'kadi' => $_SESSION['kadi'] ?? '',
    'ad' => $_SESSION['ad'] ?? '',
    'rol' => $_SESSION['rol'] ?? '',
    'yetkiler' => $_SESSION['yetkiler'] ?? [],
];
echo '<script>const SESS='.json_encode($sess, JSON_UNESCAPED_UNICODE).';</script>';
?>
