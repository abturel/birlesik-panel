<?php
require_once '../config.php';
ky_logout();
header('Location: ' . ky_app_url('login.php'));
exit;
