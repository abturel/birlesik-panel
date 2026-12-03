<?php
require __DIR__ . '/app/auth.php';
header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex');
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $u = trim($_POST['username'] ?? '');
  $p = $_POST['password'] ?? '';
  if (login_throttle_blocked()) {
    $error='Çok fazla hatalı deneme. 15 dakika sonra tekrar deneyin.';
  } elseif (hash_equals(ADMIN_USER, $u) && password_verify($p, ADMIN_PASSWORD_HASH)) {
    login_throttle_clear();
    session_regenerate_id(true);
    $_SESSION['ky_logged_in'] = true;
    $_SESSION['ky_user'] = $u;
    csrf_token();
    header('Location: index.php'); exit;
  } else {
    login_throttle_fail(); usleep(400000);
    $error='Kullanıcı adı veya şifre hatalı.';
  }
}
?>
<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow,noarchive,nosnippet"><title>KY Home OS — Giriş</title>
<style>:root{--bg:#faf7f2;--card:#fff;--ink:#2b2724;--soft:#6f665f;--line:#e7e0d8;--rose:#b4566b;--rose2:#8f3d52;--shadow:0 16px 50px rgba(43,39,36,.12)}*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;background:radial-gradient(900px 500px at 80% -10%,#f6e9ec,transparent 60%),var(--bg);font-family:"Segoe UI",system-ui,Arial,sans-serif;color:var(--ink)}.box{width:min(420px,calc(100% - 32px));background:var(--card);border:1px solid var(--line);border-radius:22px;padding:28px;box-shadow:var(--shadow)}h1{margin:0 0 4px;font-size:24px}.sub{margin:0 0 20px;color:var(--soft);font-size:13px;line-height:1.5}label{display:block;font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--soft);margin:13px 0 6px}input{width:100%;padding:12px 13px;border:1px solid #d8cec3;border-radius:12px;font:inherit}input:focus{outline:3px solid #f6e9ec;border-color:var(--rose)}button{width:100%;margin-top:18px;padding:12px;border:0;border-radius:12px;background:var(--rose);color:#fff;font-weight:800;cursor:pointer}button:hover{background:var(--rose2)}.err{background:#fbeef0;color:#8f3d52;border:1px solid #eccdd4;border-radius:12px;padding:10px 12px;margin-bottom:12px;font-size:13px}.hint{margin-top:12px;color:var(--soft);font-size:12px}</style></head><body><form class="box" method="post"><h1>KY Home OS</h1><p class="sub">Operasyon paneli. Google’a kapalı, oturum korumalı giriş.</p><?php if($error): ?><div class="err"><?=htmlspecialchars($error)?></div><?php endif; ?><label>Kullanıcı adı</label><input name="username" autocomplete="username" required><label>Şifre</label><input name="password" type="password" autocomplete="current-password" required><button>Giriş yap</button></form></body></html>
