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
<link rel="stylesheet" href="<?= htmlspecialchars(ky_app_url('assets/ui/ortak.css')) ?>?v=<?= (int)@filemtime(__DIR__ . '/assets/ui/ortak.css') ?>"><style>body{min-height:100vh;display:grid;place-items:center;padding:16px}.box{width:min(400px,100%);background:var(--yuzey);border:1px solid var(--cizgi);border-radius:var(--k-lg);padding:28px;box-shadow:var(--golge)}.logo{display:flex;align-items:center;gap:10px;margin-bottom:20px}.logo i{width:36px;height:36px;border-radius:11px;background:var(--marka);color:#fff;display:grid;place-items:center;font:700 13px/1 var(--font-baslik);font-style:normal}h1{font-size:var(--fs-lg);font-weight:650}.sub{margin:2px 0 0;color:var(--soluk);font-size:var(--fs-sm);line-height:1.5}label{display:block;font-size:var(--fs-sm);font-weight:600;color:var(--yazi-2);margin:14px 0 6px}input{width:100%;min-height:44px;padding:0 14px;border:1px solid var(--cizgi-2);border-radius:var(--k-sm);background:var(--yuzey);font:inherit;color:var(--yazi)}input:focus{outline:none;border-color:var(--marka);box-shadow:var(--odak)}button{width:100%;margin-top:20px;min-height:46px;border:0;border-radius:var(--hap);background:var(--marka);color:#fff;font-weight:600;cursor:pointer;transition:background var(--gecis)}button:hover{background:var(--marka-koyu)}.err{background:var(--gec-50);color:var(--gec);border:1px solid var(--gec-200);border-radius:var(--k-sm);padding:10px 12px;margin-bottom:12px;font-size:var(--fs-sm)}</style></head><body><form class="box" method="post"><?=csrf_field()?><div class="logo"><i>KY</i><div><h1>KY Home</h1><p class="sub">Yönetim paneli ve atölye girişi</p></div></div><?php if($error): ?><div class="err"><?=htmlspecialchars($error)?></div><?php endif; ?><label>Kullanıcı adı</label><input name="username" autocomplete="username" required><label>Şifre</label><input name="password" type="password" autocomplete="current-password" required><button>Giriş yap</button></form></body></html>
