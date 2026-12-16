<?php require_once 'config.php'; if(empty($_SESSION['uid'])||($_SESSION['rol']??'')!=='admin'){ header('Location:giris.php'); exit; } ?>
<!doctype html>
<html lang="tr">
<head>
<?php require_once __DIR__ . '/../../app/depo.php'; echo ky_depo_boot('atolye'); ?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Ayarlar</title>
<style>
:root{--bg:#f6f7fb;--card:#fff;--line:#e3e7f0;--txt:#1b2230;--muted:#7d8899;--mor:#6d28d9;--mor2:#ede9fe;--green:#16923e;--red:#d42020;--orange:#d97706}
*{box-sizing:border-box}body{margin:0;background:var(--bg);font-family:Arial,Helvetica,sans-serif;color:var(--txt)}
.wrap{padding:16px}.head{display:flex;align-items:center;gap:10px;margin-bottom:14px}.title{font-size:20px;font-weight:900;color:#2e1065}.sub{font-size:12px;color:var(--muted);line-height:1.45}.sp{flex:1}
.pills{display:flex;gap:8px;flex-wrap:wrap;margin:12px 0}.pill{border:1px solid var(--line);background:#fff;color:#4a5668;border-radius:999px;padding:9px 13px;font-weight:800;cursor:pointer}.pill.ak{background:var(--mor);color:#fff;border-color:var(--mor)}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}.card{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:15px;box-shadow:0 8px 24px rgba(20,25,35,.05)}.card h2{margin:0 0 8px;font-size:17px}.hint{font-size:12px;color:var(--muted);line-height:1.45;margin-bottom:12px}
label{font-size:12px;font-weight:800;color:#4a5668;display:block;margin:9px 0 5px}input,select,textarea{width:100%;border:1px solid #cfd6e4;border-radius:9px;padding:10px;background:#fff;color:var(--txt)}textarea{min-height:68px;resize:vertical}.row{display:grid;grid-template-columns:90px 1fr 130px 68px 42px;gap:8px;margin-bottom:8px;align-items:center}.mot{display:grid;grid-template-columns:1fr 42px;gap:8px;margin-bottom:8px}.btn{border:1px solid #cfd6e4;background:#fff;border-radius:9px;padding:9px 12px;font-weight:800;cursor:pointer;color:#4a5668}.btn.prime{background:var(--mor);border-color:var(--mor);color:#fff}.btn.ok{background:#f2fff7;border-color:#b8f0ce;color:var(--green)}.btn.red{background:#fff3f3;border-color:#ffd0d0;color:var(--red)}.btn.warn{background:#fff7ed;border-color:#fed7aa;color:var(--orange)}.btns{display:flex;gap:8px;flex-wrap:wrap}.status{font-size:12px;margin-top:10px;color:var(--muted)}.sek{display:none}.sek.ak{display:block}.testBtns{display:flex;gap:6px;flex-wrap:wrap;margin-top:10px}.testBtns button{font-size:12px;padding:7px 9px}.mini{font-size:11px;color:var(--muted);margin-top:6px;line-height:1.35}
@media(max-width:1000px){.grid{grid-template-columns:1fr}.row{grid-template-columns:1fr}.wrap{padding:10px}}
</style>
<link rel="stylesheet" href="../../assets/ui/eski-uyum.css?v=5"></head>
<body>
<div class="wrap">
  <div class="head">
    <div><div class="title">⚙️ Ayarlar</div><div class="sub">Motivasyon paneli ve bildirim sesleri tek çatı altında. Canlı akış koduna dokunmadan çalışır.</div></div>
    <div class="sp"></div>
    <button class="btn prime" onclick="tumunuKaydet()">Kaydet</button>
  </div>

  <div class="pills">
    <button class="pill ak" id="p-bildirim" onclick="sekme('bildirim')">🔔 Bildirim Sesleri</button>
    <button class="pill" id="p-motivasyon" onclick="sekme('motivasyon')">🎉 Motivasyon Paneli</button>
  </div>

  <div class="sek ak" id="sek-bildirim">
    <div class="grid">
      <div class="card">
        <h2>🔔 Admin Bildirim Sesleri</h2>
        <div class="hint">Admin paneldeki normal bildirim ve önemli not alarmı buradan yönetilir. Dosya yolu aynı origin içinden çalışır.</div>
        <label>Çalışma modu</label>
        <select id="snd-mode">
          <option value="auto">Otomatik: dosya varsa çal, yoksa bip</option>
          <option value="file">Sadece dosya sesi</option>
          <option value="beep">Sadece dahili bip</option>
        </select>
        <label>Normal bildirim sesi</label>
        <input id="snd-normal" placeholder="/assets/sounds/helal.wav">
        <label>Not alarm sesi</label>
        <input id="snd-note" placeholder="/assets/sounds/acil.wav">
        <label>Ses seviyesi</label>
        <select id="snd-volume">
          <option value="0.35">Düşük</option>
          <option value="0.65">Orta</option>
          <option value="1">Yüksek</option>
        </select>
        <div class="btns" style="margin-top:12px">
          <button class="btn" onclick="testBildirim('normal')">Normal Test</button>
          <button class="btn warn" onclick="testBildirim('note')">Not Alarm Test</button>
          <button class="btn" onclick="beep('note')">Bip Test</button>
          <button class="btn ok" onclick="bildirimVarsayilan()">Varsayılana Dön</button>
        </div>
        <div class="mini">Varsayılan: <b>/assets/sounds/helal.wav</b> ve <b>/assets/sounds/acil.wav</b></div>
        <div class="status" id="snd-status"></div>
      </div>
      <div class="card">
        <h2>🧭 Ses Sistemi Notları</h2>
        <div class="hint">Bu bölüm eski motivasyon sesiyle yeni bildirim sesinin birbirine karışmasını engeller. Admin panel bildirimleri <b>kyh_ses_ayar</b> ayarını okur.</div>
        <ul class="hint" style="margin-top:0;line-height:1.8">
          <li>Normal personel/admin işlemleri: Normal bildirim sesi</li>
          <li>Personel nota detay yazarsa: Not alarm sesi</li>
          <li>Dosya bulunamazsa: otomatik bip yedeği</li>
          <li>Motivasyon butonları ayrı sistemden monitöre gönderilir</li>
        </ul>
      </div>
    </div>
  </div>

  <div class="sek" id="sek-motivasyon">
    <div class="grid">
      <div class="card">
        <h2>🎛️ Motivasyon Ses Butonları</h2>
        <div class="hint">Ses dosyaları <b>assets/sounds/</b> klasöründe olmalı. Dosya alanına örnek: <b>alkis.wav</b>, <b>helal.wav</b>, <b>acil.wav</b></div>
        <div id="sounds"><div class="hint">Yükleniyor...</div></div>
        <div class="btns" style="margin-top:10px"><button class="btn ok" onclick="sesEkle()">+ Yeni Ses</button><button class="btn prime" onclick="motKaydet()">Motivasyonu Kaydet</button></div>
        <div class="testBtns" id="tests"></div>
      </div>
      <div class="card">
        <h2>💬 Motivasyon Mesajları</h2>
        <div class="hint">Monitor/motivasyon mesajları burada tutulur.</div>
        <div id="mots"><div class="hint">Yükleniyor...</div></div>
        <button class="btn ok" onclick="motEkle()">+ Mesaj</button>
      </div>
    </div>
  </div>
</div>
<script>
const SOUND_DEFAULTS={mode:'auto',normal:'/assets/sounds/helal.wav',note:'/assets/sounds/acil.wav',volume:1};
let sounds=[],motivations=[];
function esc(s){return String(s??'').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));}
function sekme(k){document.querySelectorAll('.sek').forEach(x=>x.classList.remove('ak'));document.querySelectorAll('.pill').forEach(x=>x.classList.remove('ak'));document.getElementById('sek-'+k).classList.add('ak');document.getElementById('p-'+k).classList.add('ak');if(k==='motivasyon'&&!window.__motLoaded){window.__motLoaded=true;motYukle();}}
function getBildirimSettings(){try{return Object.assign({},SOUND_DEFAULTS,JSON.parse(KYDepo.getItem('kyh_ses_ayar')||'{}'));}catch(e){return Object.assign({},SOUND_DEFAULTS);}}
function loadBildirim(){const s=getBildirimSettings();document.getElementById('snd-mode').value=s.mode||'auto';document.getElementById('snd-normal').value=s.normal||SOUND_DEFAULTS.normal;document.getElementById('snd-note').value=s.note||SOUND_DEFAULTS.note;document.getElementById('snd-volume').value=String(s.volume||1);}
function saveBildirim(){const data={mode:document.getElementById('snd-mode').value,normal:document.getElementById('snd-normal').value.trim()||SOUND_DEFAULTS.normal,note:document.getElementById('snd-note').value.trim()||SOUND_DEFAULTS.note,volume:parseFloat(document.getElementById('snd-volume').value||'1')};KYDepo.setItem('kyh_ses_ayar',JSON.stringify(data));document.getElementById('snd-status').textContent='Bildirim ses ayarları kaydedildi.';return data;}
function bildirimVarsayilan(){document.getElementById('snd-mode').value='auto';document.getElementById('snd-normal').value=SOUND_DEFAULTS.normal;document.getElementById('snd-note').value=SOUND_DEFAULTS.note;document.getElementById('snd-volume').value='1';saveBildirim();}
function beep(type){try{const C=window.AudioContext||window.webkitAudioContext;const ctx=new C();const osc=ctx.createOscillator();const gain=ctx.createGain();osc.type='sine';osc.frequency.value=type==='note'?880:520;gain.gain.value=0.14;osc.connect(gain);gain.connect(ctx.destination);osc.start();setTimeout(()=>{try{osc.stop();ctx.close();}catch(e){}},type==='note'?320:180);}catch(e){alert('Tarayıcı ses başlatamadı. Sayfaya bir kez tıklayıp tekrar deneyin.');}}
function testBildirim(type){const s=saveBildirim();if(s.mode==='beep'){beep(type);return;}const src=type==='note'?s.note:s.normal;const a=new Audio(src);a.volume=parseFloat(s.volume||1);a.play().catch(()=>{if(s.mode==='auto')beep(type);else alert('Ses dosyası çalınamadı: '+src);});}
async function motYukle(){try{let j=await fetch('api/ses_yonetimi.php').then(r=>r.json());sounds=j.sounds||[];motivations=j.motivations||[];motRender();}catch(e){document.getElementById('sounds').innerHTML='<div class="hint">Motivasyon verisi yüklenemedi.</div>';}}
function motRender(){document.getElementById('sounds').innerHTML=sounds.map((s,i)=>`<div class="row"><input value="${esc(s.key)}" onchange="sounds[${i}].key=this.value.trim()" placeholder="anahtar"><input value="${esc(s.label)}" onchange="sounds[${i}].label=this.value" placeholder="Buton adı"><input value="${esc(s.file||'')}" onchange="sounds[${i}].file=this.value.trim();sounds[${i}].type='file'" placeholder="ses.wav / ses.mp3"><label><input type="checkbox" ${s.active?'checked':''} onchange="sounds[${i}].active=this.checked"> Aktif</label><button class="btn red" onclick="sounds.splice(${i},1);motRender()">×</button></div>`).join('')||'<div class="hint">Ses butonu yok.</div>';document.getElementById('mots').innerHTML=motivations.map((m,i)=>`<div class="mot"><textarea onchange="motivations[${i}]=this.value">${esc(m)}</textarea><button class="btn red" onclick="motivations.splice(${i},1);motRender()">×</button></div>`).join('')||'<div class="hint">Motivasyon mesajı yok.</div>';document.getElementById('tests').innerHTML=sounds.filter(s=>s.active).map(s=>`<button class="btn" onclick="testMotSes('${esc(s.key)}')">${esc(s.label)}</button>`).join('');}
function sesEkle(){sounds.push({key:'ses_'+Date.now(),label:'🔊 Yeni Ses',type:'file',file:'',active:true});motRender();}
function motEkle(){motivations.push('');motRender();}
async function motKaydet(){let j=await fetch('api/ses_yonetimi.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({sounds,motivations})}).then(r=>r.json()); if(j.hata)alert(j.hata); else alert('Motivasyon ayarları kaydedildi'); motYukle();}
async function testMotSes(key){await fetch('api/ses_gonder.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({tip:key})});}
async function tumunuKaydet(){saveBildirim();if(document.getElementById('sek-motivasyon').classList.contains('ak')) await motKaydet();else alert('Bildirim ses ayarları kaydedildi');}
loadBildirim();
</script>
</body>
</html>
