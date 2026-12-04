<?php
require_once 'config.php';
if(empty($_SESSION['uid']) || $_SESSION['rol'] !== 'admin'){
    header('Location: giris.php'); exit;
}
// Gecikmiş taksitleri otomatik güncelle
try { $pdo->query("UPDATE odeme_taksitleri SET durum='gecikmis' WHERE durum='bekliyor' AND vade_tarihi < CURDATE()"); } catch(Exception $e){}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Ödeme Planları — Atölye</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#f6f7fb;--s1:#fff;--s2:#f9fafc;--s3:#f1f3f9;
  --b1:#e3e7f0;--b2:#cfd6e4;--b3:#b8c1d3;
  --t1:#1b2230;--t2:#4a5668;--t3:#7d8899;
  --acc:#5c35e8;--acc2:#ede9ff;--accb:#4828cc;
  --red:#d42020;--redd:#fff3f3;--redb:#ffd0d0;
  --grn:#16923e;--grnd:#f2fff7;--grnb:#b8f0ce;
  --ora:#c55010;--orad:#fff8f2;--orab:#ffd8b0;
  --blu:#1860c8;--blud:#f0f6ff;--blub:#bbd8ff;
  --yel:#8f6900;--yeld:#fffaf0;--yelb:#ffe2a0;
  --shadow-sm:0 1px 3px rgba(12,18,28,.06),0 1px 2px rgba(12,18,28,.04);
  --shadow-md:0 6px 18px rgba(12,18,28,.08),0 2px 6px rgba(12,18,28,.05);
}
*{box-sizing:border-box;margin:0;padding:0}
body{background:var(--bg);color:var(--t1);font-family:'Inter',sans-serif;font-size:14px;min-height:100vh}
.hdr{background:var(--s1);border-bottom:1px solid var(--b1);padding:12px 24px;display:flex;align-items:center;justify-content:space-between;box-shadow:var(--shadow-sm);position:sticky;top:0;z-index:50}
.hdr-logo{font-family:'IBM Plex Mono',monospace;font-size:14px;color:var(--t3)}
.hdr-logo b{color:var(--acc)}
.hdr-nav{display:flex;gap:8px;align-items:center}
.btn{font-family:'IBM Plex Mono',monospace;font-size:12px;padding:7px 14px;background:transparent;border:1px solid var(--b2);color:var(--t2);cursor:pointer;border-radius:7px;text-decoration:none;display:inline-block;transition:all .15s}
.btn:hover{background:var(--s3)}
.btn.prime{background:var(--acc);border-color:var(--acc);color:#fff;font-weight:600}
.btn.prime:hover{background:var(--accb)}
.btn.danger{background:var(--redd);border-color:var(--redb);color:var(--red)}
.btn.success{background:var(--grnd);border-color:var(--grnb);color:var(--grn)}

/* ÖZET KARTLAR */
.ozet{display:grid;grid-template-columns:repeat(5,1fr);gap:12px;padding:20px 24px 0}
.ozet-kart{background:var(--s1);border:1px solid var(--b1);border-radius:12px;padding:16px;box-shadow:var(--shadow-sm);text-align:center}
.ozet-n{font-family:'IBM Plex Mono',monospace;font-size:22px;font-weight:700;line-height:1}
.ozet-l{font-size:11px;color:var(--t3);margin-top:5px;text-transform:uppercase;letter-spacing:.08em}

/* SEKMELER */
.tabs{display:flex;gap:0;background:var(--s1);border-bottom:1px solid var(--b1);padding:0 24px;margin-top:20px}
.tab{font-family:'IBM Plex Mono',monospace;font-size:12px;padding:11px 16px;background:transparent;border:none;border-bottom:2px solid transparent;color:var(--t3);cursor:pointer;white-space:nowrap;font-weight:500;transition:all .15s}
.tab:hover{color:var(--t1)}
.tab.ak{border-bottom-color:var(--acc);color:var(--acc)}
.sekme{display:none;padding:20px 24px}
.sekme.ak{display:block}

/* YAKLASAN ÖDEMELER */
.yaklasan-grid{display:grid;gap:8px}
.yak-kart{background:var(--s1);border:1px solid var(--b1);border-radius:10px;padding:14px 16px;display:flex;align-items:center;gap:14px;box-shadow:var(--shadow-sm)}
.yak-kart.bugun{border-left:4px solid var(--red);background:var(--redd)}
.yak-kart.yarin{border-left:4px solid var(--ora);background:var(--orad)}
.yak-kart.bu_hafta{border-left:4px solid var(--yel)}
.yak-tarih{font-family:'IBM Plex Mono',monospace;font-size:12px;font-weight:600;color:var(--t2);min-width:80px}
.yak-musteri{font-size:15px;font-weight:700;flex:1}
.yak-aciklama{font-size:12px;color:var(--t3)}
.yak-tutar{font-family:'IBM Plex Mono',monospace;font-size:16px;font-weight:700;color:var(--acc);min-width:100px;text-align:right}

/* PLAN LİSTESİ */
.plan-tablo{width:100%;border-collapse:separate;border-spacing:0 5px}
.plan-tablo thead th{font-family:'IBM Plex Mono',monospace;font-size:10px;font-weight:600;color:var(--t3);text-transform:uppercase;letter-spacing:.1em;padding:6px 12px;text-align:left;background:transparent}
.plan-tablo tbody tr{background:var(--s1);box-shadow:var(--shadow-sm);cursor:pointer;transition:box-shadow .15s}
.plan-tablo tbody tr:hover{box-shadow:var(--shadow-md)}
.plan-tablo td{padding:12px;vertical-align:middle;border-top:1px solid var(--b1);border-bottom:1px solid var(--b1)}
.plan-tablo td:first-child{border-left:1px solid var(--b1);border-radius:10px 0 0 10px}
.plan-tablo td:last-child{border-right:1px solid var(--b1);border-radius:0 10px 10px 0}
.plan-tablo tr.has-gecikmis td:first-child{border-left:3px solid var(--red)!important}

/* TAKVİM */
.takvim-nav{display:flex;align-items:center;gap:12px;margin-bottom:16px}
.takvim-nav h3{font-size:18px;font-weight:700;flex:1}
.takvim-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:4px}
.takvim-gun-hdr{text-align:center;font-family:'IBM Plex Mono',monospace;font-size:10px;font-weight:600;color:var(--t3);padding:6px;text-transform:uppercase}
.takvim-gun{background:var(--s1);border:1px solid var(--b1);border-radius:8px;padding:8px;min-height:110px;height:auto;cursor:pointer;transition:box-shadow .15s;vertical-align:top}
.takvim-gun:hover{box-shadow:var(--shadow-md)}
.takvim-gun.bos{background:transparent;border-color:transparent;cursor:default;pointer-events:none}
.takvim-gun.bugun{border-color:var(--acc);border-width:2px;background:var(--acc2)}
.takvim-gun-no{font-family:'IBM Plex Mono',monospace;font-size:13px;font-weight:700;color:var(--t2);margin-bottom:5px;line-height:1}
.takvim-gun.bugun .takvim-gun-no{color:var(--acc)}
/* ÖDEME KARTI — ellipsis YOK, tam görünür */
.takvim-odeme-kart{border-radius:5px;padding:5px 7px;margin-top:4px;font-size:11px;font-weight:500;line-height:1.45;white-space:normal;word-break:break-word;overflow:visible}
.takvim-odeme-kart .od-musteri{font-weight:700;font-size:12px;color:inherit;display:block}
.takvim-odeme-kart .od-tutar{font-family:'IBM Plex Mono',monospace;font-size:12px;font-weight:700;display:block;margin-top:1px}
.takvim-odeme-kart .od-taksit{font-size:10px;opacity:.75;display:block}
.chip-bekliyor{background:var(--blud);color:var(--blu)}
.chip-odendi{background:var(--grnd);color:var(--grn)}
.chip-gecikmis{background:var(--redd);color:var(--red)}

/* PLAN DETAY */
.detay-panel{background:var(--s1);border:1px solid var(--b1);border-radius:12px;padding:20px;box-shadow:var(--shadow-sm)}
.detay-baslik{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px}
.taksit-tablo{width:100%;border-collapse:collapse}
.taksit-tablo th{font-family:'IBM Plex Mono',monospace;font-size:10px;color:var(--t3);text-transform:uppercase;letter-spacing:.08em;padding:7px 10px;text-align:left;border-bottom:2px solid var(--b1)}
.taksit-tablo td{padding:10px;border-bottom:1px solid var(--b1);vertical-align:middle}
.taksit-tablo tr.odendi-row{opacity:.55}
.taksit-tablo tr.gecikmis-row{background:#fff5f5}
.durum-badge{font-size:11px;font-weight:600;padding:3px 9px;border-radius:20px;font-family:'IBM Plex Mono',monospace;white-space:nowrap}
.durum-bekliyor{background:var(--blud);color:var(--blu)}
.durum-odendi{background:var(--grnd);color:var(--grn)}
.durum-gecikmis{background:var(--redd);color:var(--red)}

/* MODAL */
.overlay{position:fixed;inset:0;background:rgba(26,26,46,.5);z-index:100;display:flex;align-items:center;justify-content:center;padding:20px;backdrop-filter:blur(3px)}
.modal{background:var(--s1);border:1px solid var(--b1);border-radius:14px;padding:26px;width:100%;max-width:520px;max-height:90vh;overflow-y:auto;box-shadow:var(--shadow-md)}
.modal h2{font-family:'IBM Plex Mono',monospace;font-size:14px;font-weight:700;color:var(--acc);margin-bottom:18px;text-transform:uppercase}
.fgrid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.fg{display:flex;flex-direction:column;gap:4px}
.fg.full{grid-column:1/-1}
.fl{font-size:10px;color:var(--t3);font-family:'IBM Plex Mono',monospace;text-transform:uppercase;letter-spacing:.1em}
.fi,.fsel{font-family:'Inter',sans-serif;font-size:14px;padding:9px 11px;background:var(--s2);border:1.5px solid var(--b2);color:var(--t1);outline:none;border-radius:7px;width:100%;appearance:none;transition:border-color .15s}
.fi:focus,.fsel:focus{border-color:var(--acc);background:var(--s1)}
.mbtns{display:flex;gap:8px;justify-content:flex-end;margin-top:16px}
.btn-iptl{font-family:'IBM Plex Mono',monospace;font-size:12px;padding:9px 16px;background:transparent;border:1.5px solid var(--b2);color:var(--t2);cursor:pointer;border-radius:7px}
.btn-kaydet{font-family:'IBM Plex Mono',monospace;font-size:12px;padding:9px 20px;background:var(--acc);border:none;color:#fff;font-weight:700;cursor:pointer;border-radius:7px}

.yukluyor{text-align:center;padding:40px;color:var(--t3);font-family:'IBM Plex Mono',monospace;font-size:12px}
</style>
<link rel="stylesheet" href="../../assets/ui/eski-uyum.css?v=3"></head>
<body>
<div class="hdr">
  <div class="hdr-logo">⟡ ATÖLYE / <b>ÖDEME PLANLARI</b></div>
  <div class="hdr-nav">
    <button class="btn prime" onclick="planModalAc()">+ Yeni Plan</button>
    <a href="index.php" class="btn">← Sipariş Paneli</a>
    <a href="api/cikis.php" class="btn">Çıkış</a>
  </div>
</div>

<!-- ÖZET -->
<div class="ozet">
  <div class="ozet-kart"><div class="ozet-n" id="oz-toplam" style="color:var(--acc)">—</div><div class="ozet-l">Toplam Alacak</div></div>
  <div class="ozet-kart"><div class="ozet-n" id="oz-tahsil" style="color:var(--grn)">—</div><div class="ozet-l">Tahsil Edildi</div></div>
  <div class="ozet-kart"><div class="ozet-n" id="oz-bekleyen" style="color:var(--blu)">—</div><div class="ozet-l">Bekleyen</div></div>
  <div class="ozet-kart"><div class="ozet-n" id="oz-gecikmis" style="color:var(--red)">—</div><div class="ozet-l">Gecikmiş</div></div>
  <div class="ozet-kart"><div class="ozet-n" id="oz-yaklasan" style="color:var(--yel)">—</div><div class="ozet-l">7 Gün İçinde</div></div>
</div>

<div class="tabs">
  <button class="tab ak" onclick="setTab('yaklasan',this)">Yaklaşan Ödemeler</button>
  <button class="tab" onclick="setTab('planlar',this)">Tüm Planlar</button>
  <button class="tab" onclick="setTab('takvim',this)">Takvim</button>
</div>

<!-- YAKLASAN -->
<div class="sekme ak" id="sek-yaklasan">
  <div style="display:flex;gap:8px;margin-bottom:14px">
    <button class="btn ak-filtre" data-gun="0" onclick="setYakFlt(0,this)">Bugün</button>
    <button class="btn ak-filtre" data-gun="1" onclick="setYakFlt(1,this)">Yarın</button>
    <button class="btn ak-filtre" data-gun="3" onclick="setYakFlt(3,this)">3 Gün</button>
    <button class="btn ak-filtre prime" data-gun="7" onclick="setYakFlt(7,this)">7 Gün</button>
    <button class="btn ak-filtre" data-gun="30" onclick="setYakFlt(30,this)">30 Gün</button>
  </div>
  <div class="yaklasan-grid" id="yaklasan-list"><div class="yukluyor">yükleniyor...</div></div>
</div>

<!-- PLANLAR -->
<div class="sekme" id="sek-planlar">
  <div id="plan-detay-wrap" style="display:none;margin-bottom:20px"></div>
  <table class="plan-tablo">
    <thead><tr>
      <th>Müşteri</th>
      <th>Açıklama</th>
      <th>Toplam</th>
      <th>Tahsil</th>
      <th>Bekleyen</th>
      <th>Gecikmiş</th>
      <th>Taksit</th>
      <th>İşlem</th>
    </tr></thead>
    <tbody id="plan-tbody"><tr><td colspan="8" class="yukluyor">yükleniyor...</td></tr></tbody>
  </table>
</div>

<!-- TAKVİM -->
<div class="sekme" id="sek-takvim">
  <div class="takvim-nav">
    <button class="btn" onclick="takvimAy(-1)">← Önceki</button>
    <h3 id="takvim-baslik">—</h3>
    <button class="btn" onclick="takvimAy(1)">Sonraki →</button>
  </div>
  <div class="takvim-grid" id="takvim-hdrler">
    <div class="takvim-gun-hdr">Pzt</div><div class="takvim-gun-hdr">Sal</div>
    <div class="takvim-gun-hdr">Çar</div><div class="takvim-gun-hdr">Per</div>
    <div class="takvim-gun-hdr">Cum</div><div class="takvim-gun-hdr">Cmt</div>
    <div class="takvim-gun-hdr">Paz</div>
  </div>
  <div class="takvim-grid" id="takvim-gunler" style="margin-top:4px"></div>
</div>

<!-- YENİ PLAN MODAL -->
<div class="overlay" id="plan-modal" style="display:none">
  <div class="modal">
    <h2>Yeni Ödeme Planı</h2>
    <div class="fgrid">
      <div class="fg full"><label class="fl">Müşteri Adı</label><input class="fi" id="pm-musteri" placeholder="Ad Soyad"></div>
      <div class="fg full"><label class="fl">Açıklama</label><input class="fi" id="pm-aciklama" placeholder="Sipariş / hizmet açıklaması"></div>
      <div class="fg"><label class="fl">Toplam Tutar</label><input class="fi" id="pm-tutar" type="number" step="0.01" placeholder="5000"></div>
      <div class="fg"><label class="fl">Para Birimi</label>
        <select class="fsel" id="pm-pb"><option value="TL">TL</option><option value="USD">USD</option><option value="EUR">EUR</option></select>
      </div>
      <div class="fg"><label class="fl">Taksit Sayısı</label><input class="fi" id="pm-taksit" type="number" min="1" max="60" value="1" placeholder="1"></div>
      <div class="fg"><label class="fl">İlk Vade Tarihi</label><input class="fi" id="pm-baslangic" type="date"></div>
    </div>
    <div id="pm-onizleme" style="margin-top:12px;background:var(--s2);border:1px solid var(--b1);border-radius:8px;padding:12px;font-size:12px;color:var(--t2);display:none"></div>
    <div class="mbtns">
      <button class="btn-iptl" onclick="planModalKapat()">İptal</button>
      <button class="btn-kaydet" onclick="planKaydet()">Oluştur</button>
    </div>
  </div>
</div>

<!-- TAKSİT DÜZENLE MODAL -->
<div class="overlay" id="taksit-modal" style="display:none">
  <div class="modal" style="max-width:420px">
    <h2>Taksit Düzenle</h2>
    <input type="hidden" id="tm-id">
    <div class="fgrid">
      <div class="fg"><label class="fl">Vade Tarihi</label><input class="fi" id="tm-vade" type="date"></div>
      <div class="fg"><label class="fl">Tutar</label><input class="fi" id="tm-tutar" type="number" step="0.01"></div>
      <div class="fg full"><label class="fl">Not</label><input class="fi" id="tm-not" placeholder="Açıklama..."></div>
    </div>
    <div class="mbtns">
      <button class="btn-iptl" onclick="taksitModalKapat()">İptal</button>
      <button class="btn-kaydet" onclick="taksitKaydet()">Kaydet</button>
    </div>
  </div>
</div>

<div id="bildirim" style="display:none"></div>

<script>
let aktifSekme='yaklasan', yakFlt=7;
let takvimYil=new Date().getFullYear(), takvimAyNo=new Date().getMonth()+1;
const AYLAR=['','Ocak','Şubat','Mart','Nisan','Mayıs','Haziran','Temmuz','Ağustos','Eylül','Ekim','Kasım','Aralık'];
const bugun=new Date().toISOString().slice(0,10);

function para(v,pb='TL'){return Number(v||0).toLocaleString('tr-TR',{minimumFractionDigits:2,maximumFractionDigits:2})+' '+pb}

async function api(m,url,d=null){
  const o={method:m,headers:{'Content-Type':'application/json'}};
  if(d) o.body=JSON.stringify(d);
  const r=await fetch(url,o); return r.json();
}

function bil(msg,tip='ok'){
  const el=document.getElementById('bildirim')||document.createElement('div');
  el.id='bildirim';
  Object.assign(el.style,{position:'fixed',bottom:'20px',right:'20px',padding:'10px 18px',fontSize:'13px',fontFamily:'monospace',zIndex:'999',borderRadius:'6px',display:'block',maxWidth:'320px'});
  el.style.background=tip==='ok'?'#f2fff7':tip==='hata'?'#fff3f3':'#fffaf0';
  el.style.border=tip==='ok'?'1px solid #b8f0ce':tip==='hata'?'1px solid #ffd0d0':'1px solid #ffe2a0';
  el.style.color=tip==='ok'?'#16923e':tip==='hata'?'#d42020':'#8f6900';
  el.textContent=msg;
  if(!el.parentNode) document.body.appendChild(el);
  clearTimeout(el._t); el._t=setTimeout(()=>el.style.display='none',3500);
}

// ÖZET
async function ozet(){
  const d=await api('GET','api/odemeler.php?tip=ozet');
  document.getElementById('oz-toplam').textContent=para(d.toplam);
  document.getElementById('oz-tahsil').textContent=para(d.tahsil);
  document.getElementById('oz-bekleyen').textContent=para(d.bekleyen);
  document.getElementById('oz-gecikmis').textContent=para(d.gecikmis);
  document.getElementById('oz-yaklasan').textContent=d.yaklasan;
}

// YAKLASAN
async function yaklesanYukle(){
  const d=await api('GET','api/odemeler.php?tip=yaklasan&gun='+yakFlt);
  const el=document.getElementById('yaklasan-list');
  if(!Array.isArray(d)||!d.length){el.innerHTML='<div class="yukluyor">Bu aralıkta yaklaşan ödeme yok</div>';return;}
  el.innerHTML=d.map(t=>{
    const vade=t.vade_tarihi;
    const yarin=new Date(bugun); yarin.setDate(yarin.getDate()+1);
    const yarinStr=yarin.toISOString().slice(0,10);
    const cls=vade===bugun?'bugun':vade===yarinStr?'yarin':'bu_hafta';
    const vadeLbl=vade===bugun?'BUGÜN':vade===yarinStr?'YARIN':vade;
    return `<div class="yak-kart ${cls}">
      <div class="yak-tarih">${vadeLbl}</div>
      <div style="flex:1"><div class="yak-musteri">${t.musteri_adi}</div><div class="yak-aciklama">${t.aciklama||''} — Taksit ${t.taksit_no}</div></div>
      <div class="yak-tutar">${para(t.tutar,t.para_birimi)}</div>
      <button class="btn success" style="font-size:11px;padding:6px 10px" onclick="taksitOde(${t.id})">✓ Ödendi</button>
    </div>`;
  }).join('');
}

function setYakFlt(g,btn){
  yakFlt=g;
  document.querySelectorAll('.ak-filtre').forEach(b=>b.classList.remove('prime'));
  btn.classList.add('prime');
  yaklesanYukle();
}

// PLAN LİSTESİ
async function planlarYukle(){
  const d=await api('GET','api/odemeler.php');
  const tb=document.getElementById('plan-tbody');
  if(!Array.isArray(d)||!d.length){tb.innerHTML='<tr><td colspan="8" class="yukluyor">Plan bulunamadı</td></tr>';return;}
  tb.innerHTML=d.map(p=>`<tr class="${p.gecikmis_sayi>0?'has-gecikmis':''}" onclick="planDetayGoster(${p.id})">
    <td><div style="font-size:15px;font-weight:700">${p.musteri_adi}</div><div style="font-size:11px;color:var(--t3)">${p.olusturma?.slice(0,10)||''}</div></td>
    <td style="font-size:13px;color:var(--t2)">${p.aciklama||'—'}</td>
    <td><span style="font-family:monospace;font-weight:700;color:var(--acc)">${para(p.toplam_tutar,p.para_birimi)}</span></td>
    <td><span style="color:var(--grn);font-weight:600">${para(p.tahsil_edilen,p.para_birimi)}</span></td>
    <td><span style="color:var(--blu)">${para(p.bekleyen,p.para_birimi)}</span></td>
    <td>${p.gecikmis_sayi>0?`<span style="color:var(--red);font-weight:700">${para(p.gecikmis,p.para_birimi)}</span>`:'<span style="color:var(--t3)">—</span>'}</td>
    <td style="font-family:monospace;font-size:13px">${p.taksit_sayisi} taksit</td>
    <td onclick="event.stopPropagation()">
      <button class="btn danger" style="font-size:11px;padding:5px 9px" onclick="planSil(${p.id},'${p.musteri_adi.replace(/'/g,"\\'")}')">Sil</button>
    </td>
  </tr>`).join('');
}

async function planDetayGoster(pid){
  const d=await api('GET','api/odemeler.php?tip=plan_detay&plan_id='+pid);
  const wrap=document.getElementById('plan-detay-wrap');
  const taksitler=(d.taksitler||[]).map(t=>`<tr class="${t.durum==='odendi'?'odendi-row':t.durum==='gecikmis'?'gecikmis-row':''}">
    <td style="font-family:monospace;font-size:12px">${t.taksit_no}</td>
    <td style="font-family:monospace;font-size:13px">${t.vade_tarihi}</td>
    <td style="font-weight:700;font-family:monospace">${para(t.tutar)}</td>
    <td><span class="durum-badge durum-${t.durum}">${t.durum==='bekliyor'?'Bekliyor':t.durum==='odendi'?'Ödendi':'Gecikmiş'}</span></td>
    <td style="font-size:11px;color:var(--t3)">${t.odeme_tarihi?.slice(0,10)||'—'}</td>
    <td style="font-size:12px;color:var(--t2)">${t.not_alani||''}</td>
    <td style="display:flex;gap:5px;padding:8px">
      ${t.durum!=='odendi'?`<button class="btn success" style="font-size:10px;padding:4px 8px" onclick="taksitOde(${t.id})">✓</button>`:''}
      ${t.durum==='odendi'?`<button class="btn" style="font-size:10px;padding:4px 8px" onclick="taksitGeriAl(${t.id})">↩</button>`:''}
      <button class="btn" style="font-size:10px;padding:4px 8px" onclick="taksitModalAc(${t.id},'${t.vade_tarihi}',${t.tutar},'${(t.not_alani||'').replace(/'/g,"\\'")}')">✏️</button>
      <button class="btn danger" style="font-size:10px;padding:4px 8px" onclick="taksitSil(${t.id})">×</button>
    </td>
  </tr>`).join('');

  wrap.style.display='block';
  wrap.innerHTML=`<div class="detay-panel">
    <div class="detay-baslik">
      <div>
        <div style="font-size:20px;font-weight:800">${d.musteri_adi}</div>
        <div style="font-size:13px;color:var(--t2);margin-top:3px">${d.aciklama||''}</div>
      </div>
      <div style="display:flex;gap:24px;text-align:center">
        <div><div style="font-family:monospace;font-size:18px;font-weight:700;color:var(--acc)">${para(d.toplam_tutar,d.para_birimi)}</div><div style="font-size:10px;color:var(--t3)">TOPLAM</div></div>
      </div>
      <button class="btn" onclick="document.getElementById('plan-detay-wrap').style.display='none'">× Kapat</button>
    </div>
    <table class="taksit-tablo">
      <thead><tr><th>#</th><th>Vade</th><th>Tutar</th><th>Durum</th><th>Ödeme Tar.</th><th>Not</th><th>İşlem</th></tr></thead>
      <tbody>${taksitler}</tbody>
    </table>
  </div>`;
}

async function taksitOde(id){
  await api('PUT','api/odemeler.php',{aksiyon:'taksit_durum',taksit_id:id,durum:'odendi'});
  bil('✓ Ödeme kaydedildi'); ozet(); yaklesanYukle(); planlarYukle();
}
async function taksitGeriAl(id){
  await api('PUT','api/odemeler.php',{aksiyon:'taksit_durum',taksit_id:id,durum:'bekliyor'});
  bil('↩ Geri alındı'); ozet(); planlarYukle();
}
async function taksitSil(id){
  if(!confirm('Bu taksiti sil?')) return;
  await api('DELETE','api/odemeler.php?tip=taksit&id='+id);
  bil('Silindi'); planlarYukle();
}
async function planSil(id,ad){
  if(!confirm(ad+' planını ve tüm taksitlerini sil?')) return;
  await api('DELETE','api/odemeler.php?tip=plan&id='+id);
  bil('Plan silindi'); ozet(); planlarYukle();
  document.getElementById('plan-detay-wrap').style.display='none';
}

// TAKVİM
async function takvimYukle(){
  const d=await api('GET',`api/odemeler.php?tip=takvim&yil=${takvimYil}&ay=${takvimAyNo}`);
  document.getElementById('takvim-baslik').textContent=AYLAR[takvimAyNo]+' '+takvimYil;
  const ilkGun=new Date(takvimYil,takvimAyNo-1,1).getDay();
  const bosluk=(ilkGun===0)?6:ilkGun-1;
  const sonGun=new Date(takvimYil,takvimAyNo,0).getDate();
  // Ödemeleri güne göre grupla
  const odMap={};
  (d||[]).forEach(t=>{
    const g=parseInt(t.vade_tarihi.slice(8,10));
    if(!odMap[g]) odMap[g]=[];
    odMap[g].push(t);
  });
  let html='';
  for(let b=0;b<bosluk;b++) html+=`<div class="takvim-gun bos"></div>`;
  for(let g=1;g<=sonGun;g++){
    const dt=`${takvimYil}-${String(takvimAyNo).padStart(2,'0')}-${String(g).padStart(2,'0')}`;
    const isBugun=dt===bugun;
    const kartlar=(odMap[g]||[]).map(t=>`<div class="takvim-odeme-kart chip-${t.durum}">
        <span class="od-musteri">${t.musteri_adi}</span>
        <span class="od-tutar">${para(t.tutar,t.para_birimi||'TL')}</span>
        <span class="od-taksit">Taksit ${t.taksit_no}${t.durum==='gecikmis'?' · GECİKMİŞ':t.durum==='odendi'?' · Ödendi':''}</span>
      </div>`).join('');
    html+=`<div class="takvim-gun ${isBugun?'bugun':''}"><div class="takvim-gun-no">${g}</div>${kartlar}</div>`;
  }
  document.getElementById('takvim-gunler').innerHTML=html;
}
function takvimAy(d){
  takvimAyNo+=d;
  if(takvimAyNo>12){takvimAyNo=1;takvimYil++;}
  if(takvimAyNo<1){takvimAyNo=12;takvimYil--;}
  takvimYukle();
}

// PLAN MODAL
function planModalAc(){
  document.getElementById('pm-musteri').value='';
  document.getElementById('pm-aciklama').value='';
  document.getElementById('pm-tutar').value='';
  document.getElementById('pm-taksit').value='1';
  document.getElementById('pm-baslangic').value=bugun;
  document.getElementById('pm-onizleme').style.display='none';
  document.getElementById('plan-modal').style.display='flex';
  setTimeout(()=>document.getElementById('pm-musteri').focus(),100);
}
function planModalKapat(){document.getElementById('plan-modal').style.display='none';}

// Önizleme hesapla
['pm-tutar','pm-taksit','pm-pb'].forEach(id=>{
  const el=document.getElementById(id);
  if(el) el.addEventListener('input',planOnizle);
});
function planOnizle(){
  const tt=parseFloat(document.getElementById('pm-tutar').value)||0;
  const ts=parseInt(document.getElementById('pm-taksit').value)||1;
  const pb=document.getElementById('pm-pb').value;
  const onz=document.getElementById('pm-onizleme');
  if(tt>0&&ts>0){
    const aylik=Math.round((tt/ts)*100)/100;
    onz.style.display='block';
    onz.innerHTML=`<b>${ts} taksit</b> × ${para(aylik,pb)} = ${para(tt,pb)} toplam (aylık)`;
  }
}

async function planKaydet(){
  const ma=document.getElementById('pm-musteri').value.trim();
  const tt=parseFloat(document.getElementById('pm-tutar').value);
  const ts=parseInt(document.getElementById('pm-taksit').value);
  const bt=document.getElementById('pm-baslangic').value;
  if(!ma||!tt||!ts||!bt) return bil('Tüm alanları doldurun','hata');
  const r=await api('POST','api/odemeler.php',{
    aksiyon:'plan',musteri_adi:ma,
    aciklama:document.getElementById('pm-aciklama').value,
    toplam_tutar:tt,taksit_sayisi:ts,baslangic_tarihi:bt,
    para_birimi:document.getElementById('pm-pb').value
  });
  if(r.hata) return bil(r.hata,'hata');
  planModalKapat(); bil('✓ Plan oluşturuldu');
  ozet(); planlarYukle(); yaklesanYukle();
}

// TAKSİT MODAL
function taksitModalAc(id,vade,tutar,not){
  document.getElementById('tm-id').value=id;
  document.getElementById('tm-vade').value=vade;
  document.getElementById('tm-tutar').value=tutar;
  document.getElementById('tm-not').value=not;
  document.getElementById('taksit-modal').style.display='flex';
}
function taksitModalKapat(){document.getElementById('taksit-modal').style.display='none';}
async function taksitKaydet(){
  const id=document.getElementById('tm-id').value;
  const vt=document.getElementById('tm-vade').value;
  const tur=document.getElementById('tm-tutar').value;
  const not=document.getElementById('tm-not').value;
  if(!vt||!tur) return bil('Tarih ve tutar zorunlu','hata');
  await api('PUT','api/odemeler.php',{aksiyon:'taksit_duzenle',taksit_id:id,vade_tarihi:vt,tutar:parseFloat(tur),not_alani:not});
  taksitModalKapat(); bil('✓ Güncellendi');
  planlarYukle();
}

function setTab(id,btn){
  aktifSekme=id;
  document.querySelectorAll('.tab').forEach(t=>t.classList.remove('ak'));
  btn.classList.add('ak');
  document.querySelectorAll('.sekme').forEach(s=>s.classList.remove('ak'));
  document.getElementById('sek-'+id).classList.add('ak');
  if(id==='planlar') planlarYukle();
  if(id==='takvim') takvimYukle();
}

// Modal dışına tıklayınca kapanmıyor — sadece butonlarla kapanır

// İlk yüklem
ozet(); yaklesanYukle(); planlarYukle();
</script>
</body>
</html>
