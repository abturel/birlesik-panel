<?php require_once '../config.php'; girisKontrol();
header('Content-Type: application/javascript; charset=utf-8');
$sess=['uid'=>$_SESSION['uid']??0,'kadi'=>$_SESSION['kadi']??'','ad'=>$_SESSION['ad']??'','rol'=>$_SESSION['rol']??'','yetkiler'=>$_SESSION['yetkiler']??[]];
echo 'const SESS='.json_encode($sess,JSON_UNESCAPED_UNICODE).';';
?>
const ONCELIK={
  'normal':   {label:'Normal',     renk:'#555',     bg:'#1a1a1a'},
  'oncelikli':{label:'Öncelikli',  renk:'#1a6fad',  bg:'#001824'},
  'acil':     {label:'Acil',       renk:'#e05555',  bg:'#200e0e'},
  'cok_acil': {label:'Çok Acil',   renk:'#ff2020',  bg:'#2e0000'}
};
const YETKI_LISTESI=[
  {id:'siparis_ekle',    ad:'Sipariş Ekleyebilir'},
  {id:'siparis_duzenle', ad:'Sipariş Düzenleyebilir'},
  {id:'asama_isle',      ad:'Aşama İşleyebilir'},
  {id:'eksik_duzenle',   ad:'Eksik Malzeme Düzenleyebilir'},
  {id:'uyari_duzenle',   ad:'Uyarı Notu Düzenleyebilir'},
  {id:'durum_degistir',  ad:'Durum Değiştirebilir'},
  {id:'gonderi_onayla',  ad:'Gönderme Onaylayabilir'},
  {id:'rapor_gor',       ad:'Raporları Görebilir'},
  {id:'kullanici_yonet', ad:'Kullanıcı Yönetebilir'},
  {id:'durum_yonet',     ad:'Durum Yönetebilir'},
  {id:'sablon_yonet',    ad:'Ürün Şablonu Yönetebilir'},
  {id:'tam_yetki',       ad:'Tam Yetki (Admin)'},
];

function yetkiVar(y){ return SESS.rol==='admin'||SESS.yetkiler.includes('tam_yetki')||SESS.yetkiler.includes(y); }

// HTML güvenli yazım. Personel emanet defteri bunu kullanıyor.
// Bu fonksiyon eksik kalırsa emanet listesi JS hatası verip "yükleniyor..."da kalır.
function esc(v){
  return String(v ?? '')
    .replace(/&/g,'&amp;')
    .replace(/</g,'&lt;')
    .replace(/>/g,'&gt;')
    .replace(/"/g,'&quot;')
    .replace(/'/g,'&#039;');
}

async function apiFetch(method, url, data=null){
  const opts={
    method,
    credentials:'same-origin',
    cache:'no-store',
    headers:{'Content-Type':'application/json','Accept':'application/json'}
  };
  if(data!==null && data!==undefined) opts.body=JSON.stringify(data);
  const r=await fetch(url,opts);
  const txt=await r.text();
  let parsed;
  try{ parsed = txt ? JSON.parse(txt) : null; }
  catch(e){ return {hata:'API JSON dönmedi', status:r.status, raw:txt.slice(0,300)}; }
  if(!r.ok){
    if(parsed && typeof parsed==='object' && !Array.isArray(parsed)){ parsed.status=r.status; return parsed; }
    return {hata:'API hata döndü', status:r.status};
  }
  return parsed;
}

let _sablonCache=null, _durumCache=null;
async function getSablonlar(){ if(!_sablonCache) _sablonCache=await apiFetch('GET','api/sablonlar.php'); return _sablonCache; }
async function getDurumlar(){ if(!_durumCache) _durumCache=await apiFetch('GET','api/durumlar.php'); return _durumCache; }
function resetCache(){ _sablonCache=null; _durumCache=null; }

function bil(msg,tip='ok'){
  const el=document.getElementById('bildirim')||document.createElement('div');
  el.id='bildirim';
  el.style.cssText='position:fixed;bottom:20px;right:20px;padding:11px 20px;font-size:12px;font-family:monospace;z-index:999;border-radius:5px;max-width:320px;word-break:break-word;display:block';
  el.style.background=tip==='ok'?'#0a2414':tip==='hata'?'#200e0e':'#1a1800';
  el.style.border=tip==='ok'?'1px solid #1a7a3a':tip==='hata'?'1px solid #8a2020':'1px solid #7a6000';
  el.style.color=tip==='ok'?'#44cc66':tip==='hata'?'#e05555':'#f0c060';
  el.textContent=msg;
  if(!el.parentNode) document.body.appendChild(el);
  clearTimeout(el._t); el._t=setTimeout(()=>el.style.display='none',3500);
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
