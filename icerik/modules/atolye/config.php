<?php
/**
 * Atolye (siparis) modulu uyum katmani.
 * Eski sayfalar `require 'config.php'` ile $pdo, girisKontrol(), yetkiVar(), jsonCevap(), logKaydet()
 * bekler; hepsi aynen korunur, ama baglanti, oturum, cerez ve kullanici kaynagi ortak cekirdekten
 * (icerik/app/auth.php) gelir. Gizli bilgi icermez; ayarlar icerik/app/config.php'dedir.
 */
require_once __DIR__ . '/../../app/auth.php'; // oturum (KYSESS), db, csrf, giris siniri

defined('DEBUG_MODE') || define('DEBUG_MODE', false);
// Mutlak adres (uretim aracinin iframe'i icin); yol ayari: icerik/app/config.php APP_BASE_URL
if (!defined('SITE_URL')) define('SITE_URL', ky_origin() . rtrim(ky_atolye_url(''), '/'));

try {
    $pdo = ky_connect([
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    if (DEBUG_MODE) die("DB: ".$e->getMessage());
    die(json_encode(['hata'=>'Sunucu hatası.']));
}

ky_origin_guard(); // durum degistiren isteklerde kaynak denetimi (CSRF'e karsi)

function girisKontrol($yetki=null){
    if(empty($_SESSION['uid']) || ($yetki && !yetkiVar($yetki))){ header('Location: '.ky_app_url('login.php')); exit; }
}

function yetkiVar($yetki){
    return ky_has_permission((string)$yetki);
}

function jsonCevap($data,$kod=200){
    http_response_code($kod);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}

function logKaydet($pdo, $tip, $siparis_id=null, $aciklama=''){
    try {
        $pdo->prepare("INSERT INTO sistem_log (kullanici_id, kullanici_adi, tip, siparis_id, aciklama) VALUES (?,?,?,?,?)")
            ->execute([$_SESSION['uid']??0, $_SESSION['kadi']??'sistem', $tip, $siparis_id, $aciklama]);
    } catch(Exception $e){}
}
