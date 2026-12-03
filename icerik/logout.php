<?php
require __DIR__ . '/app/auth.php';
ky_logout();
header('Location: login.php');
?>
