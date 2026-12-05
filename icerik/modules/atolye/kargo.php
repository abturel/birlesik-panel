<?php require_once 'config.php'; if(empty($_SESSION['uid']) || !in_array($_SESSION['rol'], ['admin','personel'], true)){ header('Location: giris.php'); exit; } $embed = isset($_GET['embed']); ?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Kargo / Mağaza Teslim — Atölye</title>
<style>
:root{
  --bg:#f6f7fb;--s1:#fff;--s2:#fafbff;--s3:#eef2f7;
  --b1:#e3e7f0;--b2:#cfd6e4;--t1:#1b2230;--t2:#4a5668;--t3:#7d8899;
  --acc:#5c35e8;--grn:#16923e;--grnd:#f2fff7;--red:#d42020;--redd:#fff3f3;--yel:#8f6900;--yeld:#fffaf0;
  --shadow:0 6px 18px rgba(12,18,28,.08),0 2px 6px rgba(12,18,28,.05);
}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Inter,Arial,sans-serif;background:var(--bg);color:var(--t1);min-height:100vh}
.hdr{position:sticky;top:0;z-index:20;background:var(--s1);border-bottom:1px solid var(--b1);padding:13px 18px;display:flex;align-items:center;gap:12px;box-shadow:0 2px 8px rgba(12,18,28,.04)}
.logo{font-size:14px;font-weight:900;letter-spacing:.04em;color:var(--t2)}
.logo b{color:var(--grn)}
.stats{display:flex;gap:10px;margin-left:auto}
.stat{background:var(--s2);border:1px solid var(--b1);border-radius:12px;padding:7px 12px;min-width:86px;text-align:center}
.stat-n{font-family:monospace;font-size:22px;font-weight:900;color:var(--grn);line-height:1}
.stat-l{font-size:10px;color:var(--t3);letter-spacing:.08em;text-transform:uppercase;margin-top:2px}
.btn{border:1px solid var(--b2);background:#fff;border-radius:8px;padding:9px 12px;font-size:12px;font-weight:800;color:var(--t2);text-decoration:none;cursor:pointer}
.btn:hover{background:var(--s3)}
.btn.prime{background:var(--grn);border-color:var(--grn);color:#fff}
.btn.danger{background:var(--red);border-color:var(--red);color:#fff}
.wrap{max-width:1320px;margin:0 auto;padding:16px}
.topline{display:flex;gap:10px;align-items:center;margin-bottom:14px;flex-wrap:wrap}
.search{flex:1;min-width:220px;border:1px solid var(--b2);border-radius:10px;padding:11px 13px;font-size:14px;background:#fff;outline:none}
.search:focus{border-color:var(--acc)}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:14px}
.card{background:#fff;border:1px solid var(--b1);border-radius:18px;padding:14px;box-shadow:var(--shadow);position:relative;overflow:hidden}
.card:before{content:"";position:absolute;left:0;top:0;bottom:0;width:6px;background:var(--grn)}
.card.acil:before,.card.cok_acil:before{background:var(--red)}
.card.oncelikli:before{background:var(--acc)}
.row1{display:flex;justify-content:space-between;gap:8px;align-items:flex-start}
.no{font-family:monospace;font-size:13px;font-weight:900;color:var(--acc)}
.badge{display:inline-flex;gap:5px;align-items:center;border-radius:999px;padding:5px 8px;font-size:11px;font-weight:900;background:var(--grnd);color:var(--grn);border:1px solid #b8f0ce}
.badge.acil,.badge.cok_acil{background:var(--redd);color:var(--red);border-color:#ffd0d0}
.name{font-size:20px;font-weight:900;line-height:1.25;margin-top:8px;color:var(--t1)}
.urun{font-family:monospace;font-size:12px;font-weight:900;color:var(--t2);margin-top:6px}
.info{display:grid;grid-template-columns:86px 1fr;gap:7px 10px;margin-top:12px;font-size:13px}
.l{font-family:monospace;font-size:10px;font-weight:900;color:var(--t3);text-transform:uppercase;letter-spacing:.06em}
.v{color:var(--t2);line-height:1.35;word-break:break-word}
.note{margin-top:10px;border:1px solid var(--b1);background:var(--s2);border-radius:12px;padding:10px;color:var(--t2);font-size:13px;line-height:1.4;white-space:pre-wrap}
.note.uyari{background:var(--yeld);border-color:#ffe2a0;color:#7a5900;font-weight:700}

.stages{margin-top:12px;border:1px solid var(--b1);background:var(--s2);border-radius:14px;padding:10px}
.stages-head{display:flex;justify-content:space-between;gap:8px;align-items:center;margin-bottom:8px}
.stages-title{font-size:11px;font-weight:900;color:var(--t2);letter-spacing:.06em;text-transform:uppercase}
.stages-hint{font-size:10px;color:var(--t3);font-weight:800;text-align:right}
.stage-list{display:flex;flex-wrap:wrap;gap:8px}
.stage-btn{border:1.5px solid var(--b2);background:#fff;color:var(--t2);border-radius:999px;padding:7px 10px;font-size:12px;font-weight:900;cursor:pointer;display:inline-flex;align-items:center;gap:6px;line-height:1;min-height:34px}
.stage-btn.done{background:var(--grnd);border-color:#86e4a7;color:var(--grn)}
.stage-btn.wait{background:#fff;border-color:var(--b2);color:var(--t3)}
.stage-btn:hover{filter:brightness(.98);transform:translateY(-1px)}
.stage-kim{font-size:9px;font-weight:800;color:var(--acc);margin-left:2px}
.stage-empty{font-size:12px;color:var(--t3);font-weight:800}

.actions{display:flex;gap:8px;margin-top:14px;flex-wrap:wrap}
.actions .btn{flex:1;text-align:center;min-width:128px}
.empty{background:#fff;border:1px dashed var(--b2);border-radius:18px;padding:34px;text-align:center;color:var(--t3);font-weight:800}
.toast{position:fixed;right:16px;bottom:16px;background:#111827;color:#fff;border-radius:12px;padding:12px 14px;font-size:13px;font-weight:800;box-shadow:var(--shadow);display:none;z-index:99}
.toast.ak{display:block}
@media(max-width:760px){
  .hdr{align-items:flex-start;flex-wrap:wrap;padding:12px}
  .stats{order:3;width:100%;margin-left:0}
  .stat{flex:1}
  .wrap{padding:12px}
  .grid{grid-template-columns:1fr}
  .card{border-radius:16px}
  .name{font-size:18px}
  .info{grid-template-columns:76px 1fr}
  .actions .btn{min-width:100%;font-size:14px;padding:12px}
}

body.embed-mode{background:#f6f7fb;min-height:100%}
body.embed-mode .hdr{display:none}
body.embed-mode .wrap{max-width:none;padding:12px 14px 18px}
body.embed-mode .grid{grid-template-columns:repeat(auto-fill,minmax(330px,1fr));gap:14px}
body.embed-mode .card{box-shadow:0 8px 24px rgba(15,23,42,.08)}
body.embed-mode .topline{position:sticky;top:0;z-index:8;background:#f6f7fb;padding-bottom:10px;margin-bottom:12px}
@media(max-width:760px){body.embed-mode .wrap{padding:10px}body.embed-mode .grid{grid-template-columns:1fr}}


/* === KY HOME: Kargo + Mağaza Teslim Akışı === */
.akis-cols{display:grid;grid-template-columns:repeat(4,minmax(280px,1fr));gap:14px;align-items:start}
.akis-col{background:rgba(255,255,255,.62);border:1px solid var(--b1);border-radius:20px;padding:12px;min-height:220px}
.akis-col-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px}
.akis-col-title{font-size:14px;font-weight:950;letter-spacing:.02em}
.akis-count{min-width:28px;text-align:center;border:1px solid var(--b2);border-radius:999px;background:#fff;padding:4px 8px;font-size:12px;font-weight:950}
.akis-col.hazir{border-top:5px solid var(--red)}
.akis-col.paketleme{border-top:5px solid var(--yel)}
.akis-col.onayli{border-top:5px solid var(--grn)}
.akis-col.magaza_teslim{border-top:5px solid var(--blu)}
.akis-col .grid{display:grid;grid-template-columns:1fr;gap:12px}
.card.hazir:before{background:var(--red)}
.card.paketleme:before{background:var(--yel)}
.card.onayli:before{background:var(--grn)}
.card.magaza_teslim:before{background:var(--blu)}
.badge.hazir{background:var(--redd);color:var(--red);border:1px solid var(--redb)}
.badge.paketleme{background:var(--yeld);color:var(--yel);border:1px solid #ffe0a0}
.badge.onayli{background:var(--grnd);color:var(--grn);border:1px solid var(--grnb)}
.badge.magaza_teslim{background:var(--blud);color:var(--blu);border:1px solid var(--blub)}
.actions .btn.ok{background:var(--grnd);border-color:var(--grnb);color:var(--grn)}
.actions .btn.warn{background:var(--yeld);border-color:#ffe0a0;color:var(--yel)}
.actions .btn.shop{background:var(--blud);border-color:var(--blub);color:var(--blu)}
@media(max-width:1500px){.akis-cols{grid-template-columns:repeat(2,minmax(280px,1fr))}}
@media(max-width:900px){.akis-cols{grid-template-columns:1fr}}


/* === KY HOME: Kargo kartları kompakt popup fix === */
.ky-kargo-modal .ky-kargo-box{
  width:min(1500px,98vw)!important;
  height:min(900px,94vh)!important;
}
body.embed-mode .wrap{
  padding:10px!important;
}
body.embed-mode .akis-cols,
.akis-cols{
  gap:10px!important;
}
body.embed-mode .akis-col,
.akis-col{
  padding:9px!important;
  border-radius:16px!important;
}
body.embed-mode .card,
.card{
  padding:10px!important;
  border-radius:14px!important;
}
body.embed-mode .name,
.name{
  font-size:18px!important;
  line-height:1.12!important;
  margin-top:2px!important;
}
body.embed-mode .urun,
.urun{
  font-size:11px!important;
  margin-top:2px!important;
}
body.embed-mode .no,
.no{
  font-size:10px!important;
}
body.embed-mode .badge,
.badge{
  font-size:10px!important;
  padding:5px 7px!important;
  border-radius:12px!important;
}
body.embed-mode .info,
.info{
  grid-template-columns:58px 1fr!important;
  gap:4px 7px!important;
  margin-top:8px!important;
}
body.embed-mode .info .l,
.info .l{
  font-size:8.5px!important;
}
body.embed-mode .info .v,
.info .v{
  font-size:10.5px!important;
  line-height:1.25!important;
}
body.embed-mode .stages,
.stages{
  padding:8px!important;
  margin-top:8px!important;
  border-radius:12px!important;
}
body.embed-mode .stages-head,
.stages-head{
  margin-bottom:6px!important;
}
body.embed-mode .stages-title,
.stages-title{
  font-size:10px!important;
}
body.embed-mode .stages-hint,
.stages-hint{
  font-size:9px!important;
}
body.embed-mode .stage-list,
.stage-list{
  gap:5px!important;
}
body.embed-mode .stage-btn,
.stage-btn{
  padding:6px 8px!important;
  font-size:10px!important;
  border-radius:999px!important;
}
body.embed-mode .stage-kim,
.stage-kim{
  font-size:9px!important;
}
body.embed-mode .actions,
.actions{
  gap:6px!important;
  margin-top:8px!important;
}
body.embed-mode .actions .btn,
.actions .btn{
  padding:8px 9px!important;
  font-size:11px!important;
  min-height:32px!important;
}
body.embed-mode .note,
.note{
  font-size:10px!important;
  padding:8px!important;
  margin-top:7px!important;
}
body.embed-mode .search,
.search{
  padding:10px 12px!important;
  font-size:13px!important;
}
body.embed-mode .btn,
.btn{
  padding:8px 10px!important;
  font-size:11px!important;
}
@media(max-width:1500px){
  .akis-cols{grid-template-columns:repeat(4,minmax(230px,1fr))!important}
}
@media(max-width:1200px){
  .akis-cols{grid-template-columns:repeat(2,minmax(260px,1fr))!important}
}

</style>
<link rel="stylesheet" href="../../assets/ui/eski-uyum.css?v=4"></head>
<body class="<?= $embed ? 'embed-mode' : '' ?>">
<div class="hdr">
  <div class="logo">📦 <b>KARGO / MAĞAZA TESLİM</b></div>
  <?php if($_SESSION['rol']==='admin'): ?><a href="index.php" class="btn">← Admin</a><?php else: ?><a href="personel.php" class="btn">← Personel</a><?php endif; ?>
  <button class="btn" onclick="yukle()">Yenile</button>
  <div class="stats">
    <div class="stat"><div class="stat-n" id="st-hazir">—</div><div class="stat-l">Hazır</div></div>
    <div class="stat"><div class="stat-n" id="st-paketleme" style="color:var(--yel)">—</div><div class="stat-l">Paketleme</div></div>
    <div class="stat"><div class="stat-n" id="st-onayli" style="color:var(--grn)">—</div><div class="stat-l">Onaylı</div></div>
    <div class="stat"><div class="stat-n" id="st-magaza" style="color:var(--blu)">—</div><div class="stat-l">Mağaza Teslim</div></div>
  </div>
</div>

<div class="wrap">
  <div class="topline">
    <input class="search" id="q" placeholder="Çift ismi, telefon, ürün ara..." oninput="render()">
    <button class="btn prime" onclick="yukle()">Listeyi Güncelle</button>
  </div>
  <div id="liste" class="akis-cols">
    <div class="akis-col hazir">
      <div class="akis-col-head"><div class="akis-col-title">Hazır</div><div class="akis-count" id="cnt-hazir">0</div></div>
      <div id="liste-hazir" class="grid"><div class="empty">Yükleniyor...</div></div>
    </div>
    <div class="akis-col paketleme">
      <div class="akis-col-head"><div class="akis-col-title">Paketleme</div><div class="akis-count" id="cnt-paketleme">0</div></div>
      <div id="liste-paketleme" class="grid"><div class="empty">Yükleniyor...</div></div>
    </div>
    <div class="akis-col onayli">
      <div class="akis-col-head"><div class="akis-col-title">Onaylı</div><div class="akis-count" id="cnt-onayli">0</div></div>
      <div id="liste-onayli" class="grid"><div class="empty">Yükleniyor...</div></div>
    </div>
    <div class="akis-col magaza_teslim">
      <div class="akis-col-head"><div class="akis-col-title">Mağaza Teslim</div><div class="akis-count" id="cnt-magaza_teslim">0</div></div>
      <div id="liste-magaza_teslim" class="grid"><div class="empty">Yükleniyor...</div></div>
    </div>
  </div>
</div>

<div class="toast" id="toast"></div>

<script>
const SESS={uid:<?=json_encode($_SESSION['uid']??0)?>,kadi:<?=json_encode($_SESSION['kadi']??'')?>};
let siparisler=[];
let sablonlar=[];

async function api(method,url,data){
  const opt={method,headers:{'Content-Type':'application/json'}};
  if(data) opt.body=JSON.stringify(data);
  const r=await fetch(url,opt);
  let j=null; try{j=await r.json()}catch(e){}
  if(!r.ok || (j&&j.hata)) throw new Error((j&&j.hata)||('HTTP '+r.status));
  return j;
}
function esc(s){return String(s??'').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));}
function toast(t){const el=document.getElementById('toast');el.textContent=t;el.classList.add('ak');setTimeout(()=>el.classList.remove('ak'),2500)}
function akisDurumu(o){
  const v=String(o.kargo_akis||'').toLocaleLowerCase('tr-TR').trim();
  if(v==='paketleme' || v==='paketlendi') return 'paketleme';
  if(v==='onayli' || v==='onaylı') return 'onayli';
  if(v==='magaza_teslim' || v==='magaza teslim' || v==='magazateslim') return 'magaza_teslim';
  return 'hazir';
}
function akisEtiket(k){
  if(k==='paketleme') return 'Paketleme';
  if(k==='onayli') return 'Onaylı';
  if(k==='magaza_teslim') return 'Mağaza Teslim';
  return 'Hazır';
}
function hazirMi(o){
  const ad=String(o.durum_ad||'').toLocaleLowerCase('tr-TR').trim();
  return ad==='hazır' || ad==='hazir' || Number(o.durum_id)===3;
}

function getSablon(urunTipi){
  return (sablonlar||[]).find(s=>s.urun_tipi===urunTipi) || null;
}
/* Siparisin parca/asama listesi: eski siparis -> urun sablonu; sablonsuz (ikas / urunlu elle) -> siparisin kendi parcalari
   (parca_sirasi sirasiyla, sonra adimlar anahtarlari). Yeni ekrandaki ky_parca_idleri ile ayni kural. */
function kyAsamaListesi(o){
  const sl=(typeof sablonlar!=='undefined'&&Array.isArray(sablonlar))?sablonlar:[];
  const s=sl.find(x=>x.urun_tipi===o.urun_tipi);
  if(s&&Array.isArray(s.asamalar)&&s.asamalar.length)return s.asamalar;
  let sira=o.parca_sirasi;if(typeof sira==='string'){try{sira=JSON.parse(sira)}catch(e){sira=null}}
  let adm=o.adimlar;if(typeof adm==='string'){try{adm=JSON.parse(adm)}catch(e){adm={}}}
  const anahtar=Object.keys(adm&&typeof adm==='object'?adm:{});
  const out=[];
  (Array.isArray(sira)?sira:[]).forEach(k=>{k=String(k);if(anahtar.includes(k)&&!out.includes(k))out.push(k);});
  anahtar.forEach(k=>{if(!out.includes(k))out.push(k);});
  return out.map(k=>({id:k,label:k,icon:'•'}));
}
function asamaListesi(o){ return kyAsamaListesi(o); }
function escJs(s){return String(s??'').replace(/\\/g,'\\\\').replace(/'/g,"\\'").replace(/\n/g,'\\n').replace(/\r/g,'');}
function asamalarHtml(o){
  const steps=asamaListesi(o);
  if(!steps.length) return `<div class="stages"><div class="stage-empty">Bu ürün için aşama şablonu bulunamadı.</div></div>`;
  const ad=o.adimlar||{};
  const ak=o.adim_kullanici||{};
  const toplam=steps.length;
  const tamam=steps.filter(st=>!!ad[st.id]).length;
  const list=steps.map(st=>{
    const done=!!ad[st.id];
    const kim=done && ak[st.id] ? String(ak[st.id]) : '';
    return `<button type="button" class="stage-btn ${done?'done':'wait'}" onclick="adimToggle(${Number(o.id)},'${escJs(st.id)}')" title="${esc(st.label||st.id)}${kim?' - '+esc(kim):''}">${done?'✅':'○'} <span>${esc(st.icon||'')}</span><span>${esc(st.label||st.id)}</span>${kim?`<span class="stage-kim">${esc(kim)}</span>`:''}</button>`;
  }).join('');
  return `<div class="stages">
    <div class="stages-head">
      <div class="stages-title">Aşamalar ${tamam}/${toplam}</div>
      <div class="stages-hint">Tik kaldırılırsa ana listeye döner</div>
    </div>
    <div class="stage-list">${list}</div>
  </div>`;
}
function parseDetay(det){
  if(!det) return {ciftIsim:'', tarih:'', diger:''};
  det=String(det).trim();
  let ciftIsim='', tarih='', diger='';
  const tarihMatch=det.match(/(\d{1,2}[.\-/]\d{1,2}[.\-/]\d{2,4})$/);
  if(tarihMatch){
    tarih=tarihMatch[1].trim();
    ciftIsim=det.replace(tarihMatch[1],'').trim().replace(/[,-–]+$/,'').trim();
  }else{
    const parts=det.split(',').map(x=>x.trim()).filter(Boolean);
    parts.forEach(part=>{
      if(/\d{1,2}\s*(ocak|şubat|mart|nisan|mayıs|haziran|temmuz|ağustos|eylül|ekim|kasım|aralık|\d{4})/i.test(part) || /\d{1,2}[.\-/]\d{1,2}[.\-/]\d{2,4}/.test(part)){
        if(!tarih) tarih=part;
      }else if((part.includes('&') || part.includes('+')) && !ciftIsim){
        ciftIsim=part;
      }else{
        diger += (diger?', ':'') + part;
      }
    });
    if(!ciftIsim && !tarih) ciftIsim=det;
  }
  return {ciftIsim,tarih,diger};
}
function detayTarih(detay){
  const d=parseDetay(detay);
  return d.tarih || '';
}
function kyCiftTemizle(x){
  x=String(x||'').replace(/\s+/g,' ').trim();
  x=x.replace(/[\s,;:.-]+$/,'').trim();
  return x;
}
function kyCiftEksikMi(x){
  x=kyCiftTemizle(x);
  return !x || /(&|\+|\bve)$/i.test(x);
}
function kyRawCiftBul(o){
  const raw=String(o.whatsapp_raw||o.raw_whatsapp||o.mesaj||'').trim();
  if(!raw) return '';
  const lines=raw.split(/\n+/).map(x=>kyCiftTemizle(x)).filter(Boolean);
  for(const l of lines){
    if(/\d{1,2}[.\-/]\d{1,2}[.\-/]\d{2,4}/.test(l)) continue;
    if(/[&+]/.test(l) || /\sve\s/i.test(l)) return l;
  }
  return '';
}
function kyAlicidanEksikTamamla(cift,o){
  cift=kyCiftTemizle(cift);
  if(!cift) return '';
  if(!kyCiftEksikMi(cift)) return cift;
  const kaynak=[o.alici_adi,o.musteri_adi,o.ad_soyad,o.isim].map(x=>String(x||'').trim()).find(x=>x && !/^KY[-_]/i.test(x));
  if(!kaynak) return cift;
  const ilkAd=kyCiftTemizle(kaynak.split(/\s+/)[0]||'');
  if(!ilkAd) return cift;
  return kyCiftTemizle(cift+' '+ilkAd);
}
function ciftAdi(o){
  const d=parseDetay(o.detaylar||'');
  const raw=kyRawCiftBul(o);
  const adaylar=[raw,d.ciftIsim,o.cift_isim,o.cift_adi,o.detaylar,o.musteri_adi].filter(Boolean).map(kyCiftTemizle);
  let sec=adaylar.find(x=>x && !kyCiftEksikMi(x) && (/[&+]/.test(x)||/\sve\s/i.test(x))) || adaylar.find(x=>x && !kyCiftEksikMi(x)) || adaylar[0] || '';
  sec=kyAlicidanEksikTamamla(sec,o);
  return sec;
}
function telLink(t){
  const raw=String(t||'').replace(/[^\d+]/g,'');
  return raw ? `<a href="tel:${esc(raw)}" class="btn">📞 Ara</a>` : '';
}
async function yukle(){
  try{
    if(!sablonlar.length){
      try{ const sb=await api('GET','api/sablonlar.php'); sablonlar=Array.isArray(sb)?sb:[]; }catch(e){ console.warn('Şablonlar yüklenemedi:', e.message); }
    }
    const d=await api('GET','api/siparisler.php?filtre=aktif');
    siparisler=(Array.isArray(d)?d:[]).filter(hazirMi);
    render();
  }catch(e){
    document.getElementById('liste').innerHTML=`<div class="empty">Hata: ${esc(e.message)}</div>`;
  }
}
function render(){
  const q=String(document.getElementById('q').value||'').toLocaleLowerCase('tr-TR').trim();
  let arr=siparisler.slice();
  if(q){
    arr=arr.filter(o=>[ciftAdi(o),o.musteri_adi,o.alici_adi,o.siparis_no,o.urun_tipi,o.telefon,o.alici_telefon,o.adres,o.alici_adres,o.detaylar,o.notlar,o.uyari_notu,akisEtiket(akisDurumu(o))].join(' ').toLocaleLowerCase('tr-TR').includes(q));
  }

  const groups={hazir:[],paketleme:[],onayli:[],magaza_teslim:[]};
  arr.forEach(o=>groups[akisDurumu(o)].push(o));

  document.getElementById('st-hazir').textContent=siparisler.filter(o=>akisDurumu(o)==='hazir').length;
  document.getElementById('st-paketleme').textContent=siparisler.filter(o=>akisDurumu(o)==='paketleme').length;
  document.getElementById('st-onayli').textContent=siparisler.filter(o=>akisDurumu(o)==='onayli').length;
  document.getElementById('st-magaza').textContent=siparisler.filter(o=>akisDurumu(o)==='magaza_teslim').length;

  document.getElementById('cnt-hazir').textContent=groups.hazir.length;
  document.getElementById('cnt-paketleme').textContent=groups.paketleme.length;
  document.getElementById('cnt-onayli').textContent=groups.onayli.length;
  document.getElementById('cnt-magaza_teslim').textContent=groups.magaza_teslim.length;

  renderKolon('hazir', groups.hazir);
  renderKolon('paketleme', groups.paketleme);
  renderKolon('onayli', groups.onayli);
  renderKolon('magaza_teslim', groups.magaza_teslim);
}
function renderKolon(tip, arr){
  const liste=document.getElementById('liste-'+tip);
  if(!arr.length){
    const msg = tip==='hazir' ? 'Hazır bekleyen yok.' : (tip==='paketleme' ? 'Paketleme bekleyen yok.' : (tip==='onayli' ? 'Onaylı bekleyen yok.' : 'Mağaza teslim bekleyen yok.'));
    liste.innerHTML='<div class="empty">'+msg+'</div>';
    return;
  }
  liste.innerHTML=arr.map(o=>{
    const tel=o.telefon||o.alici_telefon||'';
    const adres=o.adres||o.alici_adres||'';
    const alici=o.alici_adi||o.musteri_adi||'';
    const det=parseDetay(o.detaylar||'');
    const cift=ciftAdi(o);
    const tarih=det.tarih || '';
    const onc=o.oncelik||'normal';
    const not=o.notlar&&String(o.notlar).trim()?`<div class="note">${esc(o.notlar)}</div>`:'';
    const uy=o.uyari_notu&&String(o.uyari_notu).trim()?`<div class="note uyari">⚠️ ${esc(o.uyari_notu)}</div>`:'';
    const akis=akisDurumu(o);
    let actionBtn='';
    if(akis==='hazir'){
      actionBtn=`<button class="btn warn" onclick="akisGuncelle(${Number(o.id)},'paketleme')">📦 Paketlendi</button>`;
    }else if(akis==='paketleme'){
      actionBtn=`<button class="btn ok" onclick="akisGuncelle(${Number(o.id)},'onayli')">Onaylandı</button>`;
    }else if(akis==='onayli'){
      actionBtn=`<button class="btn danger" onclick="kargoyaVer(${Number(o.id)},'kargo')">🚚 Kargoya Verildi</button><button class="btn shop" onclick="akisGuncelle(${Number(o.id)},'magaza_teslim')">Mağaza Teslim</button>`;
    }else{
      actionBtn=`<button class="btn ok" onclick="kargoyaVer(${Number(o.id)},'magaza_teslim')">✅ Teslim Alındı</button>`;
    }
    return `<div class="card ${esc(onc)} ${akis}" data-id="${o.id}">
      <div class="row1">
        <div>
          <div class="no">${esc(o.siparis_no)}</div>
          <div class="name">${esc(cift||'—')}</div>
          <div class="urun">${esc(o.urun_tipi||'')}</div>
        </div>
        <div class="badge ${akis}">${akisEtiket(akis)}</div>
      </div>
      <div class="info">
        <div class="l">Alıcı</div><div class="v">${esc(alici||'—')}</div>
        <div class="l">Telefon</div><div class="v">${esc(tel||'—')}</div>
        <div class="l">Adres</div><div class="v">${esc(adres||'—')}</div>
        <div class="l">Tarih</div><div class="v">${esc(tarih||'—')}</div>
        <div class="l">Atanan</div><div class="v">${esc(o.atanan_ad||'—')}</div>
      </div>
      ${uy}${not}
      ${asamalarHtml(o)}
      <div class="actions">
        ${telLink(tel)}
        <button class="btn" onclick="detayAc(${Number(o.id)})">👁 Detay</button>
        ${akis!=='hazir'?`<button class="btn" onclick="akisGuncelle(${Number(o.id)},'hazir')">↩ Hazıra Al</button>`:''}
        ${actionBtn}
      </div>
    </div>`;
  }).join('');
}

function detayAc(id){
  const o=siparisler.find(x=>Number(x.id)===Number(id));
  if(!o) return;
  alert(
    'Sipariş: '+(o.siparis_no||'')+
    '\nÇift: '+ciftAdi(o)+
    '\nAlıcı: '+(o.alici_adi||o.musteri_adi||'')+
    '\nÜrün: '+(o.urun_tipi||'')+
    '\nTelefon: '+(o.telefon||'')+
    '\nAdres: '+(o.adres||'')+
    '\n\nDetaylar:\n'+(o.detaylar||'')+
    '\n\nNot:\n'+(o.notlar||'')
  );
}

async function adimToggle(sipId,stepId){
  const o=siparisler.find(x=>Number(x.id)===Number(sipId));
  if(!o) return;
  const simdiki=!!(o.adimlar && o.adimlar[stepId]);
  const yeni=!simdiki;
  if(simdiki){
    const ok=confirm((o.siparis_no||'')+' siparişinde bu aşama geri alınsın mı?\n\nAşama eksik kalacağı için sipariş Hazırlanıyor durumuna döner ve ana listeye geçer.');
    if(!ok) return;
  }
  const tumAsamalar=asamaListesi(o).map(st=>st.id);
  try{
    const r=await api('PUT','api/siparisler.php',{id:sipId,adimlar:{[stepId]:yeni},tum_asamalar:tumAsamalar});
    if(!o.adimlar) o.adimlar={};
    if(!o.adim_kullanici) o.adim_kullanici={};
    o.adimlar[stepId]=yeni;
    o.adim_kullanici[stepId]=yeni?SESS.kadi:null;
    if(r && r.durum_id) o.durum_id=r.durum_id;
    if(r && r.durum_ad) o.durum_ad=r.durum_ad;
    render();
    toast(yeni?'✓ Aşama işaretlendi':'↩ Aşama geri alındı, ana listeye dönecek');
    if(window.parent && window.parent!==window) window.parent.postMessage({type:'kargo-updated'}, '*');
    setTimeout(yukle,300);
  }catch(e){ alert('Hata: '+e.message); }
}

async function akisGuncelle(id, yeni){
  const o=siparisler.find(x=>Number(x.id)===Number(id));
  if(!o) return;
  try{
    await api('PUT','api/siparisler.php',{id:id,kargo_akis:yeni});
    o.kargo_akis=yeni;
    render();
    toast('✓ Akış güncellendi: '+akisEtiket(yeni));
    if(window.parent && window.parent!==window) window.parent.postMessage({type:'kargo-updated'}, '*');
  }catch(e){ alert('Hata: '+e.message); }
}

async function kargoyaVer(id, tip='kargo'){
  const o=siparisler.find(x=>Number(x.id)===Number(id));
  if(!o) return;
  const msg = tip==='magaza_teslim'
    ? ((o.siparis_no||'')+' siparişi teslim alındı olarak gönderilenlere taşınsın mı?')
    : ((o.siparis_no||'')+' siparişi kargoya verildi olarak gönderilenlere taşınsın mı?');
  if(!confirm(msg)) return;
  try{
    await api('PUT','api/siparisler.php',{id:id,gonder_onayli:true,teslim_tipi:tip});
    siparisler=siparisler.filter(x=>Number(x.id)!==Number(id));
    render();
    toast(tip==='magaza_teslim' ? '✓ Teslim alındı ve gönderilenlere taşındı' : '✓ Kargoya verildi ve gönderilenlere taşındı');
    if(window.parent && window.parent!==window) window.parent.postMessage({type:'kargo-updated'}, '*');
  }catch(e){ alert('Hata: '+e.message); }
}
yukle();
setInterval(yukle, 30000);
</script>
</body>
</html>
