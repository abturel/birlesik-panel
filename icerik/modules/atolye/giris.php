<?php
// Eski atolye giris adresi: tek girise yonlendirir (giris formu icerik/login.php).
require_once __DIR__ . '/../../app/auth.php';
header('Location: ' . (ky_logged_in() ? ky_home_url() : ky_app_url('login.php')), true, 302);
exit;
