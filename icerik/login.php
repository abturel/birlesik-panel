<?php
require __DIR__ . '/app/auth.php';
header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex');
header('Cache-Control: no-store');
// Tek giris sayfasi: yonetici -> icerik paneli, personel -> atolye personel ekrani.
if (ky_logged_in() && $_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . ky_home_url()); exit; }
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (!csrf_valid()) {
    $error='Oturum süresi doldu, sayfayı yenileyip tekrar deneyin.';
  } else {
    $error = ky_login(trim((string)($_POST['username'] ?? '')), (string)($_POST['password'] ?? ''));
    if ($error === null) { header('Location: ' . ky_home_url()); exit; }
  }
}
?>
<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow,noarchive,nosnippet"><title>KY Home OS — Giriş</title>
<style>:root{--bg:#faf7f2;--card:#fff;--ink:#2b2724;--soft:#6f665f;--line:#e7e0d8;--rose:#b4566b;--rose2:#8f3d52;--shadow:0 16px 50px rgba(43,39,36,.12)}*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;background:radial-gradient(900px 500px at 80% -10%,#f6e9ec,transparent 60%),var(--bg);font-family:"Segoe UI",system-ui,Arial,sans-serif;color:var(--ink)}.box{width:min(420px,calc(100% - 32px));background:var(--card);border:1px solid var(--line);border-radius:22px;padding:28px;box-shadow:var(--shadow)}h1{margin:0 0 4px;font-size:24px}.sub{margin:0 0 20px;color:var(--soft);font-size:13px;line-height:1.5}label{display:block;font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--soft);margin:13px 0 6px}input{width:100%;padding:12px 13px;border:1px solid #d8cec3;border-radius:12px;font:inherit}input:focus{outline:3px solid #f6e9ec;border-color:var(--rose)}button{width:100%;margin-top:18px;padding:12px;border:0;border-radius:12px;background:var(--rose);color:#fff;font-weight:800;cursor:pointer}button:hover{background:var(--rose2)}.err{background:#fbeef0;color:#8f3d52;border:1px solid #eccdd4;border-radius:12px;padding:10px 12px;margin-bottom:12px;font-size:13px}.hint{margin-top:12px;color:var(--soft);font-size:12px}</style></head><body><form class="box" method="post"><?=csrf_field()?><h1>KY Home OS</h1><p class="sub">Tek giriş: yönetim paneli ve atölye. Google’a kapalı, oturum korumalı.</p><?php if($error): ?><div class="err"><?=htmlspecialchars($error)?></div><?php endif; ?><label>Kullanıcı adı</label><input name="username" autocomplete="username" required><label>Şifre</label><input name="password" type="password" autocomplete="current-password" required><button>Giriş yap</button></form></body></html>
