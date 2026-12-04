<?php
require_once 'config.php';
if(empty($_SESSION['uid']) || $_SESSION['rol'] !== 'admin'){
    header('Location: giris.php'); exit;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Duyuru Panosu — Atölye</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#f6f7fb;--s1:#fff;--s2:#f9fafc;--s3:#f1f3f9;
  --b1:#e3e7f0;--b2:#cfd6e4;
  --t1:#1b2230;--t2:#4a5668;--t3:#7d8899;
  --acc:#5c35e8;--acc2:#ede9ff;--accb:#4828cc;
  --red:#d42020;--redd:#fff3f3;--redb:#ffd0d0;
  --grn:#16923e;--grnd:#f2fff7;--grnb:#b8f0ce;
  --shadow-sm:0 1px 3px rgba(12,18,28,.06);
  --shadow-md:0 6px 18px rgba(12,18,28,.08);
}
*{box-sizing:border-box;margin:0;padding:0}
body{background:var(--bg);color:var(--t1);font-family:'Inter',sans-serif;font-size:14px}
.hdr{background:var(--s1);border-bottom:1px solid var(--b1);padding:12px 24px;display:flex;align-items:center;justify-content:space-between;box-shadow:var(--shadow-sm)}
.hdr-logo{font-family:'IBM Plex Mono',monospace;font-size:14px;color:var(--t3)}
.hdr-logo b{color:var(--acc)}
.btn{font-family:'IBM Plex Mono',monospace;font-size:12px;padding:7px 14px;background:transparent;border:1px solid var(--b2);color:var(--t2);cursor:pointer;border-radius:7px;text-decoration:none;display:inline-block;transition:all .15s}
.btn:hover{background:var(--s3)}
.btn.prime{background:var(--acc);border-color:var(--acc);color:#fff;font-weight:600}
.btn.prime:hover{background:var(--accb)}
.btn.danger{background:var(--redd);border-color:var(--redb);color:var(--red)}
.icerik{padding:24px;max-width:900px;margin:0 auto}
.duyuru-kart{background:var(--s1);border:1px solid var(--b1);border-radius:12px;padding:18px 20px;margin-bottom:10px;box-shadow:var(--shadow-sm);display:flex;gap:14px;align-items:flex-start}
.duyuru-kart.pasif{opacity:.5}
.duyuru-ic{flex:1}
.duyuru-baslik{font-size:17px;font-weight:700;color:var(--t1);margin-bottom:5px}
.duyuru-icerik{font-size:13px;color:var(--t2);line-height:1.6;white-space:pre-wrap}
.duyuru-meta{font-size:11px;color:var(--t3);font-family:'IBM Plex Mono',monospace;margin-top:8px}
.duyuru-aksiyonlar{display:flex;flex-direction:column;gap:5px;flex-shrink:0}
.overlay{position:fixed;inset:0;background:rgba(26,26,46,.5);z-index:100;display:flex;align-items:center;justify-content:center;padding:20px;backdrop-filter:blur(3px)}
.modal{background:var(--s1);border:1px solid var(--b1);border-radius:14px;padding:26px;width:100%;max-width:520px;box-shadow:var(--shadow-md)}
.modal h2{font-family:'IBM Plex Mono',monospace;font-size:14px;font-weight:700;color:var(--acc);margin-bottom:18px;text-transform:uppercase}
.fg{display:flex;flex-direction:column;gap:4px;margin-bottom:12px}
.fl{font-size:10px;color:var(--t3);font-family:'IBM Plex Mono',monospace;text-transform:uppercase;letter-spacing:.1em}
.fi{font-family:'Inter',sans-serif;font-size:14px;padding:9px 11px;background:var(--s2);border:1.5px solid var(--b2);color:var(--t1);outline:none;border-radius:7px;width:100%;transition:border-color .15s}
.fi:focus{border-color:var(--acc);background:var(--s1)}
textarea.fi{resize:vertical;min-height:100px;line-height:1.6}
.mbtns{display:flex;gap:8px;justify-content:flex-end;margin-top:16px}
.btn-iptl{font-family:'IBM Plex Mono',monospace;font-size:12px;padding:9px 16px;background:transparent;border:1.5px solid var(--b2);color:var(--t2);cursor:pointer;border-radius:7px}
.btn-kaydet{font-family:'IBM Plex Mono',monospace;font-size:12px;padding:9px 20px;background:var(--acc);border:none;color:#fff;font-weight:700;cursor:pointer;border-radius:7px}
.yukluyor{text-align:center;padding:40px;color:var(--t3);font-family:'IBM Plex Mono',monospace}
</style>
<link rel="stylesheet" href="../../assets/ui/eski-uyum.css?v=3"></head>
<body>
<div class="hdr">
  <div class="hdr-logo">⟡ ATÖLYE / <b>DUYURU PANOSU</b></div>
  <div style="display:flex;gap:8px">
    <button class="btn prime" onclick="modalAc()">+ Yeni Duyuru</button>
    <a href="index.php" class="btn">← Sipariş Paneli</a>
    <a href="api/cikis.php" class="btn">Çıkış</a>
  </div>
</div>
<div class="icerik">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
    <h2 style="font-size:18px;font-weight:700">Tüm Duyurular</h2>
    <span style="font-size:12px;color:var(--t3);font-family:monospace">Monitor ekranında canlı görünür</span>
  </div>
  <div id="liste"><div class="yukluyor">yükleniyor...</div></div>
</div>

<div class="overlay" id="modal" style="display:none">
  <div class="modal">
    <h2 id="modal-bas">Yeni Duyuru</h2>
    <input type="hidden" id="m-id">
    <div class="fg"><label class="fl">Başlık</label><input class="fi" id="m-baslik" placeholder="Duyuru başlığı"></div>
    <div class="fg"><label class="fl">İçerik</label><textarea class="fi" id="m-icerik" placeholder="Duyuru metni..." rows="5"></textarea></div>
    <div class="fg"><label class="fl">Popup Süresi (saniye)</label><input class="fi" id="m-sure" type="number" min="3" max="60" value="8" placeholder="8"></div>
    <div class="mbtns">
      <button class="btn-iptl" onclick="modalKapat()">İptal</button>
      <button class="btn-kaydet" onclick="kaydet()">Yayınla</button>
    </div>
  </div>
</div>

<div id="bildirim" style="display:none"></div>
<script>
async function api(m,url,d=null){
  const o={method:m,headers:{'Content-Type':'application/json'}};
  if(d) o.body=JSON.stringify(d);
  return (await fetch(url,o)).json();
}
function bil(msg,tip='ok'){
  const el=document.getElementById('bildirim')||document.createElement('div');
  el.id='bildirim';
  Object.assign(el.style,{position:'fixed',bottom:'20px',right:'20px',padding:'10px 18px',fontSize:'13px',fontFamily:'monospace',zIndex:'999',borderRadius:'6px',display:'block'});
  el.style.background=tip==='ok'?'#f2fff7':'#fff3f3';
  el.style.border=tip==='ok'?'1px solid #b8f0ce':'1px solid #ffd0d0';
  el.style.color=tip==='ok'?'#16923e':'#d42020';
  el.textContent=msg; if(!el.parentNode) document.body.appendChild(el);
  clearTimeout(el._t); el._t=setTimeout(()=>el.style.display='none',3500);
}
async function yukle(){
  const d=await api('GET','api/duyurular.php');
  const el=document.getElementById('liste');
  if(!Array.isArray(d)||!d.length){el.innerHTML='<div class="yukluyor">Duyuru bulunamadı</div>';return;}
  el.innerHTML=d.map(x=>`<div class="duyuru-kart ${x.aktif==0?'pasif':''}">
    <div class="duyuru-ic">
      <div class="duyuru-baslik">${x.baslik}</div>
      <div class="duyuru-icerik">${x.icerik}</div>
      <div class="duyuru-meta">${x.olusturan} · ${x.olusturma?.slice(0,16)||''} · Popup: ${x.popup_sure}sn · ${x.aktif==1?'Aktif':'Pasif'}</div>
    </div>
    <div class="duyuru-aksiyonlar">
      <button class="btn" style="font-size:11px;padding:5px 9px" onclick="duzenle(${x.id})">✏️</button>
      <button class="btn" style="font-size:11px;padding:5px 9px" onclick="aktifToggle(${x.id},${x.aktif})">${x.aktif==1?'Pasif':'Aktif'}</button>
      <button class="btn danger" style="font-size:11px;padding:5px 9px" onclick="sil(${x.id})">Sil</button>
    </div>
  </div>`).join('');
}
function modalAc(d=null){
  document.getElementById('modal-bas').textContent=d?'Duyuru Düzenle':'Yeni Duyuru';
  document.getElementById('m-id').value=d?d.id:'';
  document.getElementById('m-baslik').value=d?d.baslik:'';
  document.getElementById('m-icerik').value=d?d.icerik:'';
  document.getElementById('m-sure').value=d?d.popup_sure:8;
  document.getElementById('modal').style.display='flex';
  setTimeout(()=>document.getElementById('m-baslik').focus(),100);
}
function modalKapat(){document.getElementById('modal').style.display='none';}
async function kaydet(){
  const id=document.getElementById('m-id').value;
  const b=document.getElementById('m-baslik').value.trim();
  const ic=document.getElementById('m-icerik').value.trim();
  const s=parseInt(document.getElementById('m-sure').value)||8;
  if(!b||!ic) return bil('Başlık ve içerik zorunlu','hata');
  let r;
  if(id) r=await api('PUT','api/duyurular.php',{id:parseInt(id),baslik:b,icerik:ic,popup_sure:s});
  else r=await api('POST','api/duyurular.php',{baslik:b,icerik:ic,popup_sure:s});
  if(r.hata) return bil(r.hata,'hata');
  modalKapat(); bil('✓ Duyuru yayınlandı'); yukle();
}
async function duzenle(id){
  const d=await api('GET','api/duyurular.php');
  const x=Array.isArray(d)?d.find(i=>i.id==id):null;
  if(x) modalAc(x);
}
async function aktifToggle(id,aktif){
  await api('PUT','api/duyurular.php',{id,aktif:aktif==1?0:1});
  bil('Güncellendi'); yukle();
}
async function sil(id){
  if(!confirm('Duyuruyu sil?')) return;
  await api('DELETE','api/duyurular.php?id='+id);
  bil('Silindi'); yukle();
}
// Modal dışına tıklayınca kapanmıyor — sadece İptal / Yayınla butonuyla kapanır
yukle();
</script>
</body>
</html>
