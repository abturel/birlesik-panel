<?php
require_once 'config.php';
$hata='';
// Giriş deneme sınırı: IP başına 15 dk içinde 8 hatalı deneme (dosya tabanlı, sys temp)
function gdFile(){ return sys_get_temp_dir().DIRECTORY_SEPARATOR.'atolye_giris_'.sha1($_SERVER['REMOTE_ADDR']??'x').'.json'; }
function gdList(){ $d=is_file(gdFile())?json_decode((string)@file_get_contents(gdFile()),true):[]; $n=time(); return array_values(array_filter(is_array($d)?$d:[],fn($t)=>is_int($t)&&$t>$n-900)); }
if($_SERVER['REQUEST_METHOD']==='POST'){
  $k=trim($_POST['k']??''); $s=$_POST['s']??'';
  if(count(gdList())>=8){ $hata='Çok fazla hatalı deneme. 15 dakika sonra tekrar deneyin.'; }
  elseif($k&&$s){
    $st=$pdo->prepare("SELECT * FROM kullanicilar WHERE kullanici_adi=? AND aktif=1");
    $st->execute([$k]); $u=$st->fetch();
    if($u&&password_verify($s,$u['sifre_hash'])){
      @unlink(gdFile()); session_regenerate_id(true);
      $_SESSION['uid']=$u['id']; $_SESSION['kadi']=$u['kullanici_adi'];
      $_SESSION['ad']=$u['ad_soyad']; $_SESSION['rol']=$u['rol'];
      $_SESSION['yetkiler']=json_decode($u['yetkiler'],true)??[];
      header('Location: '.($u['rol']==='admin'?'index.php':'personel.php')); exit;
    } else { $l=gdList(); $l[]=time(); @file_put_contents(gdFile(),json_encode($l),LOCK_EX); usleep(400000); $hata='Kullanıcı adı veya şifre hatalı.'; }
  } else { $hata='Tüm alanları doldurun.'; }
}
?><!DOCTYPE html>
<html lang="tr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Giriş — Atölye</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;600&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{background:#f0f0f4;color:#1a1a2e;font-family:'Inter',sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh}
.box{background:#fff;border:1px solid #e4e4ec;border-radius:16px;padding:44px 40px;width:380px;box-shadow:0 8px 32px rgba(0,0,0,.08)}
.logo{font-family:'IBM Plex Mono',monospace;font-size:14px;color:#9090a8;letter-spacing:.08em;margin-bottom:32px;text-align:center}
.logo b{color:#5c35e8}
label{font-size:11px;color:#9090a8;text-transform:uppercase;letter-spacing:.1em;display:block;margin-bottom:6px;font-family:'IBM Plex Mono',monospace}
input[type=text],input[type=password]{width:100%;padding:12px 14px;background:#f7f7fb;border:1.5px solid #e4e4ec;color:#1a1a2e;font-size:14px;margin-bottom:16px;outline:none;border-radius:8px;font-family:'Inter',sans-serif;transition:border-color .15s}
input:focus{border-color:#5c35e8;background:#fff}
button{width:100%;padding:13px;background:#5c35e8;border:none;color:#fff;font-weight:700;font-size:14px;cursor:pointer;border-radius:9px;font-family:'IBM Plex Mono',monospace;letter-spacing:.04em;transition:background .15s}
button:hover{background:#4828cc}
.err{background:#fff0f0;border:1.5px solid #ffd0d0;color:#d42020;padding:10px 12px;font-size:12px;margin-bottom:16px;border-radius:7px}
</style></head><body>
<div class="box">
  <div class="logo">⟡ ATÖLYE / <b>SİSTEM</b></div>
  <?php if($hata): ?><div class="err"><?=htmlspecialchars($hata)?></div><?php endif; ?>
  <form method="POST" autocomplete="on">
    <label>Kullanıcı Adı</label>
    <input type="text" name="k" autocomplete="username" autofocus required>
    <label>Şifre</label>
    <input type="password" name="s" autocomplete="current-password" required>
    <button type="submit">Giriş Yap →</button>
  </form>
</div>
</body></html>
