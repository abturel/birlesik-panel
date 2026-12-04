<?php require __DIR__ . '/../../app/auth.php'; require_login(); header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex'); ?>
<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Pinterest Otomasyonu</title><style>
:root{--bg:#faf7f2;--card:#fff;--ink:#2b2724;--soft:#6f665f;--line:#e7e0d8;--line2:#d8cec3;--rose:#b4566b;--rose2:#8f3d52;--softRose:#f6e9ec;--ok:#3f7d54;--warn:#b0892c;--bad:#a3322a;--shadow:0 1px 2px rgba(43,39,36,.05),0 14px 36px rgba(43,39,36,.08)}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font-family:"Segoe UI",system-ui,Arial,sans-serif;font-size:14px}
.wrap{max-width:1180px;margin:0 auto;padding:22px}
header{display:flex;gap:12px;align-items:flex-end;margin-bottom:16px;flex-wrap:wrap}
h1{margin:0;font-size:24px}.sub{color:var(--soft);margin:4px 0 0}
.tabs{display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap}
.tab{border:1px solid var(--line2);background:#fff;border-radius:11px;padding:9px 14px;font-weight:700;cursor:pointer}
.tab.on{background:var(--rose);border-color:var(--rose);color:#fff}
.panel,.card{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:18px;box-shadow:var(--shadow);margin-bottom:16px}
label.fl{display:block;font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:var(--soft);font-weight:800;margin:12px 0 5px}
input,select,textarea{width:100%;border:1px solid var(--line2);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:14px}
.row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.row3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px}
.btn{border:1px solid var(--line2);background:#fff;border-radius:11px;padding:9px 14px;font-weight:700;cursor:pointer}
.btn.primary{background:var(--rose);border-color:var(--rose);color:#fff}
.btn.ghost{background:transparent}
.btn.sm{padding:5px 10px;font-size:12.5px;border-radius:9px}
.hint,.muted{font-size:12.5px;color:var(--soft);line-height:1.55}
.hint{background:#fcfbf9;border:1px dashed var(--line);padding:10px 12px;border-radius:12px;margin-top:10px}
.badge{display:inline-block;font-size:11px;padding:2px 9px;border-radius:999px;font-weight:800}
.badge.taslak{background:#eee;color:#555}
.badge.onaylandı{background:#e7f0e9;color:var(--ok)}
.badge.yayınlandı{background:#e6f4ea;color:var(--ok)}
.badge.hata{background:#fbe9e7;color:var(--bad)}
.status-dot{display:inline-block;width:9px;height:9px;border-radius:50%;margin-right:6px}
.status-dot.ok{background:var(--ok)}.status-dot.bad{background:var(--bad)}
.pinlist{display:flex;flex-direction:column;gap:10px}
.pin{display:grid;grid-template-columns:70px 1fr auto;gap:12px;align-items:start;border:1px solid var(--line);border-radius:14px;padding:11px;background:#fff}
.pin img{width:70px;height:70px;object-fit:cover;border-radius:10px;background:#f2ede6}
.pin .t{font-weight:800;margin:0 0 3px}
.pin .d{color:var(--soft);font-size:12.5px;line-height:1.5;margin:0 0 4px}
.pin .kw{font-size:11.5px;color:var(--rose2)}
.pin .actions{display:flex;flex-direction:column;gap:6px;align-items:flex-end}
.toast{position:fixed;left:50%;bottom:22px;transform:translateX(-50%);background:#2b2724;color:#fff;padding:10px 15px;border-radius:10px;opacity:0;transition:.2s;z-index:99}
.toast.show{opacity:1}
.log{background:#1d1d1d;color:#c9f7c9;font-family:Consolas,monospace;font-size:12px;padding:12px;border-radius:10px;max-height:260px;overflow:auto;white-space:pre-wrap}
.checkline{display:flex;align-items:center;gap:8px}
.checkline input{width:auto}
</style><link rel="stylesheet" href="../../assets/ui/eski-uyum.css?v=3"></head><body><div class="wrap">
<header><div><h1>📌 Pinterest Otomasyonu</h1><p class="sub">Sitemap'ten ürün çeker, AI ile pin metni üretir; sen onaylarsın, sistem zamanı gelince yayınlar.</p></div></header>
<div class="tabs">
  <div class="tab on" data-tab="ayarlar">Ayarlar</div>
  <div class="tab" data-tab="onay">Taslaklar &amp; Onay</div>
  <div class="tab" data-tab="gecmis">Geçmiş</div>
</div>

<section id="tab-ayarlar">
  <div class="panel">
    <h3 style="margin:0 0 4px">Pinterest Bağlantısı</h3>
    <p class="hint" style="margin-top:6px">
      1) <a href="https://developers.pinterest.com" target="_blank">developers.pinterest.com</a>'dan bir App oluştur (Trial erişim başvurusu).<br>
      2) App'in <b>Client ID</b> ve <b>Client Secret</b>'ını aşağıya gir, kaydet.<br>
      3) Redirect URI olarak App ayarlarına şunu ekle: <code id="redirUri">—</code><br>
      4) "Pinterest'e Bağlan" butonuna tıkla, izin ver.
    </p>
    <div id="connStatus" class="hint"><span class="status-dot bad"></span> Bağlı değil</div>
    <div class="row">
      <div><label class="fl">Client ID</label><input id="client_id"></div>
      <div><label class="fl">Client Secret</label><input id="client_secret" type="password" placeholder="Değiştirmek istemiyorsan boş bırak"></div>
    </div>
    <div class="hint" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
      <button class="btn primary" onclick="saveAndConnect()">Kaydet ve Pinterest'e Bağlan</button>
      <button class="btn ghost" onclick="loadBoards()">Pano Listesini Yenile</button>
    </div>
    <label class="fl">Pano (Board)</label>
    <select id="board_id"><option value="">— Önce bağlan, sonra listele —</option></select>
  </div>

  <div class="panel">
    <h3 style="margin:0 0 10px">Üretim Ayarları</h3>
    <label class="fl">Sitemap Adresi</label>
    <input id="sitemap_url" placeholder="https://kyhome.com.tr/sitemap.xml">
    <label class="fl">Elenecek Link Kalıbı (regex, opsiyonel)</label>
    <input id="exclude_url_pattern" placeholder="/blog/|/kategori/|/sayfa/">
    <div class="row3">
      <div><label class="fl">Günde min pin</label><input id="daily_min" type="number" min="1" value="3"></div>
      <div><label class="fl">Günde max pin</label><input id="daily_max" type="number" min="1" value="5"></div>
      <div><label class="fl">Aynı ürün min tekrar (gün)</label><input id="min_repin_days" type="number" min="1" value="21"></div>
    </div>
    <div class="row">
      <div><label class="fl">Paylaşım başlangıç saati</label><input id="post_hour_start" type="number" min="0" max="23" value="9"></div>
      <div><label class="fl">Paylaşım bitiş saati</label><input id="post_hour_end" type="number" min="1" max="24" value="21"></div>
    </div>
    <div class="checkline" style="margin-top:14px"><input type="checkbox" id="designed_image_enabled"><label for="designed_image_enabled" style="margin:0;font-weight:700">Tasarımlı görsel kullan (üstüne başlık/metin bindirilmiş) — kapalıyken düz ürün fotoğrafı pinlenir</label></div>
    <label class="fl">Sorun bildirimi e-posta adresi</label>
    <input id="notify_email" placeholder="destek@kyhome.com.tr">
    <div class="hint" style="display:flex;gap:10px;align-items:center;margin-top:14px">
      <button class="btn primary" onclick="saveSettings()">Ayarları Kaydet</button>
      <button class="btn ghost" onclick="genNow(false)">Şimdi Üret (test)</button>
      <button class="btn ghost" onclick="genNow(true)">Zorla Yeniden Üret</button>
      <button class="btn ghost" onclick="pubNow()">Şimdi Yayınla (test)</button>
    </div>
    <div id="genLog" class="log" style="display:none;margin-top:10px"></div>
  </div>

  <div class="panel">
    <h3 style="margin:0 0 6px">Sunucu Kurulumu (bir kereye mahsus)</h3>
    <p class="hint">Hosting panelinde (cPanel &gt; Cron Jobs) şu iki görevi ekle:</p>
    <div class="log" style="color:#eee">0 7 * * *   php <b>TAM_YOL</b>/modules/pinterest/cron_generate.php >> <b>TAM_YOL</b>/storage/pinterest_generate.log 2>&1
[her 15 dakika] php <b>TAM_YOL</b>/modules/pinterest/cron_publish.php  >> <b>TAM_YOL</b>/storage/pinterest_publish.log 2>&1</div>
  </div>
</section>

<section id="tab-onay" style="display:none">
  <div class="panel">
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:12px">
      <label class="fl" style="margin:0">Tarih</label>
      <input id="draftDate" type="date" style="width:170px">
      <button class="btn ghost sm" onclick="loadDrafts()">Yenile</button>
      <button class="btn primary" onclick="approveAll()">✅ Bu Günü Onayla (Tümü)</button>
    </div>
    <div id="draftList" class="pinlist"><div class="hint">Yükleniyor…</div></div>
  </div>
</section>

<section id="tab-gecmis" style="display:none">
  <div class="panel">
    <div style="display:flex;gap:10px;margin-bottom:12px">
      <button class="btn ghost sm" onclick="loadHistory('yayınlandı')">Yayınlananlar</button>
      <button class="btn ghost sm" onclick="loadHistory('hata')">Hatalılar</button>
    </div>
    <div id="histList" class="pinlist"><div class="hint">Bir filtre seç.</div></div>
  </div>
</section>

</div><div id="toast" class="toast"></div>
<script>
const $=id=>document.getElementById(id);
function toast(t){$('toast').textContent=t;$('toast').classList.add('show');setTimeout(()=>$('toast').classList.remove('show'),2200)}
function esc(s){return String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]))}
async function api(action, opts={}){
  const url = 'api.php?action='+action;
  const init = opts.method==='POST' ? {method:'POST', body:opts.form} : {};
  const r = await fetch(url, init);
  const j = await r.json();
  if(!j.ok) throw new Error(j.error||'Bilinmeyen hata');
  return j;
}
document.querySelectorAll('.tab').forEach(t=>t.onclick=()=>{
  document.querySelectorAll('.tab').forEach(x=>x.classList.remove('on')); t.classList.add('on');
  ['ayarlar','onay','gecmis'].forEach(id=>$('tab-'+id).style.display = t.dataset.tab===id?'':'none');
  if(t.dataset.tab==='onay') loadDrafts();
});

/* ---------- Ayarlar ---------- */
async function loadSettings(){
  const j = await api('settings_get');
  const s = j.settings;
  ['sitemap_url','exclude_url_pattern','daily_min','daily_max','post_hour_start','post_hour_end','min_repin_days','notify_email','client_id'].forEach(k=>{ if($(k)) $(k).value = s[k] ?? $(k).value; });
  $('designed_image_enabled').checked = !!(+s.designed_image_enabled);
  if(s.board_id){ $('board_id').innerHTML = `<option value="${esc(s.board_id)}">${esc(s.board_title||s.board_id)}</option>`; }
  $('connStatus').innerHTML = s.is_connected ? '<span class="status-dot ok"></span> Pinterest\'e bağlı' : '<span class="status-dot bad"></span> Bağlı değil — aşağıdan bağlan';
  $('redirUri').textContent = location.origin + '/modules/pinterest/api.php?action=oauth_callback';
}
async function saveSettings(){
  const fd = new FormData();
  ['sitemap_url','exclude_url_pattern','daily_min','daily_max','post_hour_start','post_hour_end','min_repin_days','notify_email','client_id','client_secret'].forEach(k=>fd.append(k,$(k).value));
  fd.append('designed_image_enabled', $('designed_image_enabled').checked ? '1':'');
  if($('board_id').value){ fd.append('board_id',$('board_id').value); fd.append('board_title',$('board_id').selectedOptions[0]?.textContent||''); }
  try{ await api('settings_save',{method:'POST',form:fd}); toast('Ayarlar kaydedildi ✓'); }catch(e){ toast('Hata: '+e.message); }
}
async function saveAndConnect(){
  await saveSettings();
  try{ const j = await api('oauth_url'); window.open(j.url, '_blank'); toast('Pinterest sekmesinde izin ver, sonra bu sayfaya dön ve Ayarları yenile.'); }
  catch(e){ toast('Hata: '+e.message); }
}
async function loadBoards(){
  try{ const j = await api('boards'); $('board_id').innerHTML = (j.boards||[]).map(b=>`<option value="${esc(b.id)}">${esc(b.name)}</option>`).join('') || '<option value="">Pano bulunamadı</option>'; toast('Panolar yüklendi'); }
  catch(e){ toast('Hata: '+e.message); }
}
async function genNow(force){
  $('genLog').style.display='block'; $('genLog').textContent='Çalışıyor…';
  const fd=new FormData(); if(force) fd.append('force','1');
  try{ const j=await api('generate_now',{method:'POST',form:fd}); $('genLog').textContent=j.log.join('\n'); toast('Tamamlandı'); }
  catch(e){ $('genLog').textContent='HATA: '+e.message; }
}
async function pubNow(){
  $('genLog').style.display='block'; $('genLog').textContent='Çalışıyor…';
  try{ const j=await api('publish_now',{method:'POST',form:new FormData()}); $('genLog').textContent=j.log.join('\n'); toast('Tamamlandı'); }
  catch(e){ $('genLog').textContent='HATA: '+e.message; }
}

/* ---------- Taslaklar & Onay ---------- */
function pinRow(p, showApprove){
  const img = p.image_url || p.product_image_url || '';
  const badge = `<span class="badge ${p.status}">${esc(p.status)}</span>`;
  const time = p.scheduled_at ? p.scheduled_at.substring(11,16) : '';
  let actions = '';
  if(showApprove) actions += `<button class="btn sm primary" onclick="approveOne(${p.id})">Onayla</button><button class="btn sm ghost" onclick="rejectOne(${p.id})">Sil</button>`;
  if(p.status==='hata') actions += `<div class="hint" style="max-width:220px">${esc(p.error_message||'')}</div>`;
  if(p.pinterest_pin_id) actions += `<a class="btn sm ghost" href="https://pinterest.com/pin/${esc(p.pinterest_pin_id)}" target="_blank">Pinterest'te Aç</a>`;
  return `<div class="pin">
    <img src="${esc(img)}" onerror="this.style.visibility='hidden'">
    <div><p class="t">${esc(p.title)} <span style="font-weight:400;color:var(--soft);font-size:12px">${time?('· '+time):''} ${badge}</span></p>
      <p class="d">${esc(p.description||'')}</p>
      <p class="kw">${esc(p.keywords||'')}</p>
      <p class="hint" style="margin-top:4px;padding:6px 9px"><a href="${esc(p.product_url)}" target="_blank">${esc(p.product_url)}</a></p>
    </div>
    <div class="actions">${actions}</div>
  </div>`;
}
async function loadDrafts(){
  if(!$('draftDate').value) $('draftDate').value = new Date().toISOString().slice(0,10);
  try{
    const j = await api('drafts&status=taslak');
    const date = $('draftDate').value;
    const rows = (j.pins||[]).filter(p=>p.scheduled_at && p.scheduled_at.startsWith(date));
    $('draftList').innerHTML = rows.length ? rows.map(p=>pinRow(p,true)).join('') : '<div class="hint">Bu tarihte taslak yok. "Şimdi Üret" ile oluşturabilirsin (Ayarlar sekmesi).</div>';
  }catch(e){ $('draftList').innerHTML = '<div class="hint">Hata: '+esc(e.message)+'</div>'; }
}
async function approveAll(){
  const fd=new FormData(); fd.append('date', $('draftDate').value || new Date().toISOString().slice(0,10));
  try{ const j = await api('approve_all',{method:'POST',form:fd}); toast(j.count+' pin onaylandı ✓'); loadDrafts(); }
  catch(e){ toast('Hata: '+e.message); }
}
async function approveOne(id){
  const fd=new FormData(); fd.append('id',id);
  try{ await api('approve_one',{method:'POST',form:fd}); toast('Onaylandı ✓'); loadDrafts(); }catch(e){ toast('Hata: '+e.message); }
}
async function rejectOne(id){
  if(!confirm('Bu taslak silinsin mi?')) return;
  const fd=new FormData(); fd.append('id',id);
  try{ await api('reject_one',{method:'POST',form:fd}); toast('Silindi'); loadDrafts(); }catch(e){ toast('Hata: '+e.message); }
}

/* ---------- Geçmiş ---------- */
async function loadHistory(status){
  try{ const j = await api('drafts&status='+encodeURIComponent(status)); $('histList').innerHTML = (j.pins||[]).map(p=>pinRow(p,false)).join('') || '<div class="hint">Kayıt yok.</div>'; }
  catch(e){ $('histList').innerHTML = '<div class="hint">Hata: '+esc(e.message)+'</div>'; }
}

// Pinterest OAuth dönüşünden sonra üst pencere (dashboard) index.php?pinterest=connected ile yeniden yüklenmiş olabilir;
// bu sayfa doğrudan da açılmış olabilir, o yüzden URL parametresini burada da kontrol ediyoruz.
const qp = new URLSearchParams(location.search);
if(qp.get('pinterest')==='connected') toast('Pinterest bağlantısı başarılı ✓');
if(qp.get('pinterest')==='error') toast('Pinterest bağlantı hatası: '+(qp.get('msg')||''));

loadSettings().catch(e=>toast('Ayarlar yüklenemedi: '+e.message));
window.addEventListener('unhandledrejection', e=>{ console.error(e.reason); toast('Beklenmeyen hata: '+(e.reason?.message||e.reason)); });
</script>
</body></html>
