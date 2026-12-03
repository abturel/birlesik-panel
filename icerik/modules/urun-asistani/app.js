'use strict';
const $=id=>document.getElementById(id),esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
let state={items:[],settings:{},fields:[]},selected=new Set(),editing=null,imageOrder=[],queue=Promise.resolve(),loading=0,toastTimer,analyzing=new Set();
const keyStorage='ky_product_ai_key_v1',statusNames={draft:'Analiz bekliyor',analyzed:'Analiz edildi',reviewed:'Düzenlendi'};
function notice(text,error=false){$('notice').textContent=text;$('notice').style.display='block';$('notice').style.background=error?'#ab304a':'#34293c';clearTimeout(toastTimer);toastTimer=setTimeout(()=>$('notice').style.display='none',7500);const d=document.querySelector('dialog[open]');if(d&&error){d.querySelector('.modal-error')?.remove();const p=document.createElement('p');p.className='modal-error';p.textContent=text;d.prepend(p);}}
async function api(action,data=null){const opts=data===null?{}:{method:'POST',headers:{'X-CSRF-Token':window.UA_CSRF},body:data instanceof FormData?data:JSON.stringify(data)};if(data!==null&&!(data instanceof FormData))opts.headers['Content-Type']='application/json';const r=await fetch('api.php?action='+action,opts);if(action==='export'&&r.ok&&r.headers.get('content-type')?.includes('spreadsheetml'))return r.blob();let v;try{v=await r.json();}catch(e){throw new Error('Sunucu yanıtı okunamadı. PHP, yükleme boyutu ve kurulumu kontrol edin.');}if(!r.ok||!v.ok)throw new Error(v.error||'İşlem tamamlanamadı.');return v;}
async function busy(b,fn,form=null){if(b?.disabled)return;if(b)b.disabled=true;if(form)form.querySelector('.form-error').textContent='';try{await fn();}catch(e){if(form)form.querySelector('.form-error').textContent=e.message;notice(e.message,true);}finally{if(b)b.disabled=false;}}
async function load(){const ver=++loading,v=await api('load');if(ver!==loading)return;$('setup').hidden=v.installed;$('app').hidden=!v.installed;if(!v.installed)return;state=v;refreshCategories();selected=new Set([...selected].filter(id=>state.items.some(x=>String(x.id)===id)));const f=$('settingsForm');for(const [key,value] of Object.entries(v.settings))if(f.elements.namedItem(key))f.elements.namedItem(key).value=value;f.elements.base_url.value=v.settings.base_url||(location.origin+location.pathname.replace(/\/[^/]*$/,''));const allowed=['brands','products_cat_associate','unit_price','stok','kdv','desi','statu','kapida_odeme'];$('bulkField').innerHTML=state.fields.filter(x=>allowed.includes(x.key)).map(x=>'<option value="'+x.key+'">'+esc(x.label)+'</option>').join('');render();}
function visible(){const q=$('search').value.toLocaleLowerCase('tr'),s=$('stateFilter').value;return state.items.filter(x=>(!s||x.status===s)&&(!q||(x.code+' '+(x.data.title_tr||'')).toLocaleLowerCase('tr').includes(q)));}
function render(){const list=visible();$('count').textContent=state.items.length;$('selectAll').checked=!!list.length&&list.every(x=>selected.has(String(x.id)));$('productList').innerHTML=list.length?list.map(x=>'<article class="product"><input type="checkbox" data-select="'+x.id+'" '+(selected.has(String(x.id))?'checked':'')+' aria-label="Ürünü seç"><img src="media.php?file='+x.images[0].file+'" alt="'+esc(x.data.title_tr||x.code)+'"><div><span class="badge">'+(analyzing.has(String(x.id))?'Analiz ediliyor…':statusNames[x.status])+'</span><button class="product-title" data-edit="'+x.id+'"><h3>'+esc(x.data.title_tr||'Başlık için analiz et')+'</h3></button><div class="meta">'+esc(x.code)+' · '+x.images.length+' görsel · '+esc(x.data.unit_price?x.data.unit_price+' TL':'Fiyat girilmedi')+' · '+esc(x.data.desi?'Desi '+x.data.desi:'Desi girilmedi')+'</div>'+(x.warnings.length?'<p class="warning">'+esc(x.warnings.join(' · '))+'</p>':'')+(!x.data.gtin?'<p class="warning">GTIN boş</p>':'')+'</div><div class="product-actions"><button data-review="'+x.id+'">Adım adım kontrol</button><button data-edit="'+x.id+'">Düzenle</button><button data-analyze="'+x.id+'" '+(analyzing.has(String(x.id))?'disabled':'')+'>Analiz et</button><button class="danger" data-delete="'+x.id+'">Kaldır</button></div></article>').join(''):'<div class="empty">Henüz ürün yok. Bir ürünün fotoğraflarını birlikte bırak.</div>';}
function selectedItems(){return selected.size?visible().filter(x=>selected.has(String(x.id))):visible();}
function persistKey(){try{if($('rememberKey').checked)localStorage.setItem(keyStorage,$('apiKey').value);else localStorage.removeItem(keyStorage);}catch(e){$('rememberKey').checked=false;notice('Tarayıcı kaydı kullanılamıyor. Anahtar yalnızca bu sayfada tutulacak.',true);}}
try{const key=localStorage.getItem(keyStorage);if(key){$('apiKey').value=key;$('rememberKey').checked=true;}}catch(e){}
$('apiKey').addEventListener('input',persistKey);$('rememberKey').addEventListener('change',persistKey);$('showKey').addEventListener('click',()=>{const hidden=$('apiKey').type==='password';$('apiKey').type=hidden?'text':'password';$('showKey').textContent=hidden?'Gizle':'Göster';});$('clearKey').addEventListener('click',()=>{$('rememberKey').checked=false;$('apiKey').value='';persistKey();notice('Anahtar temizlendi.');});
async function analyze(id){const key=$('apiKey').value.trim();if(!key)throw new Error('Üst alana API anahtarını girin.');id=String(id);if(analyzing.has(id))return;analyzing.add(id);render();try{await api('analyze',{id:Number(id),api_key:key});await load();}finally{analyzing.delete(id);render();}}
async function upload(files,categoryChoice=uploadCategoryChoice()){if(!files.length)return;if(files.length>12)throw new Error('Bir ürüne en fazla 12 görsel ekleyebilirsin.');if(files.some(f=>f.size>10000000)||files.reduce((n,f)=>n+f.size,0)>30000000)throw new Error('Her görsel 10 MB, ürün toplamı 30 MB olabilir.');if(!state.settings.base_url)throw new Error('Önce ortak ürün ayarlarını kaydet.');if(categoryChoice.repeat&&!categoryChoice.category)throw new Error('Aynı kategoride devam etmek için önce kategori seç.');const form=new FormData();if(categoryChoice.category)form.append('category',categoryChoice.category);files.forEach(f=>form.append('images[]',f));$('uploadStatus').textContent='Görseller yükleniyor…';const result=await api('upload',form);await load();$('uploadStatus').textContent='Görseller yüklendi. Ürün kodu atandı.';if($('apiKey').value.trim()){try{$('uploadStatus').textContent='Ürün fotoğrafları birlikte analiz ediliyor…';await analyze(result.id);$('uploadStatus').textContent='Ürün listeye eklendi. Bilgileri kontrol edip düzenleyebilirsin.';}catch(e){$('uploadStatus').textContent='Ürün taslak olarak kaydedildi. Analiz et düğmesiyle yeniden deneyebilirsin.';notice(e.message,true);}}else notice('Ürün kaydedildi. API anahtarı girdikten sonra Analiz et diyebilirsin.');await openReview(result.id,categoryChoice.repeat&&!!categoryChoice.category);}
function enqueue(files){const copy=Array.from(files),choice=uploadCategoryChoice();queue=queue.then(()=>upload(copy,choice)).catch(e=>notice(e.message,true));}
$('fileInput').addEventListener('change',e=>{enqueue(e.target.files);e.target.value='';});$('pickFiles').addEventListener('click',e=>{e.stopPropagation();$('fileInput').click();});$('dropZone').addEventListener('click',e=>{if(e.target.id!=='fileInput')$('fileInput').click();});$('dropZone').addEventListener('keydown',e=>{if(e.target===$('dropZone')&&(e.key==='Enter'||e.key===' ')){e.preventDefault();$('fileInput').click();}});for(const ev of ['dragenter','dragover'])$('dropZone').addEventListener(ev,e=>{e.preventDefault();$('dropZone').classList.add('dragging');});$('dropZone').addEventListener('dragleave',()=>$('dropZone').classList.remove('dragging'));$('dropZone').addEventListener('drop',e=>{e.preventDefault();$('dropZone').classList.remove('dragging');enqueue(e.dataTransfer.files);});window.addEventListener('dragover',e=>e.preventDefault());window.addEventListener('drop',e=>e.preventDefault());
function openEditor(id){const x=state.items.find(x=>String(x.id)===String(id));if(!x)return;editing=String(id);imageOrder=x.images.map(i=>i.file);$('editTitle').textContent=x.code;const omit=['id','picture','products_pictures'];$('editFields').innerHTML=state.fields.filter(f=>!omit.includes(f.key)).map(f=>{const value=x.data[f.key]??'',large=['detail_tr','description_tr','etiket'].includes(f.key);return '<label class="'+(large?'span3':'')+'">'+esc(f.label)+(f.key==='products_cat_associate'?'<select name="'+f.key+'">'+categoryOptions(value)+'</select>':large?'<textarea name="'+f.key+'" rows="'+(f.key==='detail_tr'?5:2)+'">'+esc(value)+'</textarea>':'<input name="'+f.key+'" value="'+esc(value)+'">')+'</label>';}).join('');$('editForm').querySelector('.form-error').textContent='';drawImages();$('editDialog').showModal();}
function drawImages(){$('editImages').innerHTML=imageOrder.map((file,i)=>'<div class="image-card"><img src="media.php?file='+file+'" alt="Ürün fotoğrafı"><div class="cover">'+(i===0?'Kapak görseli':(i+1)+'. görsel')+'</div><button type="button" data-cover="'+i+'">Kapak yap</button><button type="button" data-move="'+i+'" data-dir="-1">←</button><button type="button" data-move="'+i+'" data-dir="1">→</button></div>').join('');}
$('editImages').addEventListener('click',e=>{const b=e.target.closest('button');if(!b)return;if(b.dataset.cover!==undefined){const [file]=imageOrder.splice(Number(b.dataset.cover),1);imageOrder.unshift(file);}if(b.dataset.move!==undefined){const n=Number(b.dataset.move),to=n+Number(b.dataset.dir);if(to>=0&&to<imageOrder.length){const [f]=imageOrder.splice(n,1);imageOrder.splice(to,0,f);}}drawImages();});
$('editForm').addEventListener('submit',e=>{e.preventDefault();busy(e.submitter,async()=>{await api('save',{id:Number(editing),data:Object.fromEntries(new FormData(e.target)),order:imageOrder});$('editDialog').close();await load();notice('Ürün kaydedildi.');},e.target);});
$('productList').addEventListener('change',e=>{if(e.target.dataset.select){const id=e.target.dataset.select;if(e.target.checked)selected.add(id);else selected.delete(id);render();}});$('selectAll').addEventListener('change',e=>{for(const x of visible()){if(e.target.checked)selected.add(String(x.id));else selected.delete(String(x.id));}render();});
$('bulk').addEventListener('click',()=>{if(!selected.size){notice('Önce ürünleri işaretle.',true);return;}$('bulkDialog').showModal();});$('bulkForm').addEventListener('submit',e=>{e.preventDefault();busy(e.submitter,async()=>{const f=e.target,field=f.elements.field.value,value=f.elements.value.value;const rows=selectedItems();let done=0;try{for(const x of rows){await api('save',{id:Number(x.id),data:{...x.data,[field]:value},order:x.images.map(i=>i.file)});done++;}}catch(err){await load();throw new Error(done+' ürün güncellendi. Kalanlar tamamlanamadı: '+err.message);}$('bulkDialog').close();await load();notice(rows.length+' ürün güncellendi.');},e.target);});
$('analyzeSelected').addEventListener('click',()=>busy($('analyzeSelected'),async()=>{const rows=selectedItems();if(!rows.length)throw new Error('Ürün ekleyin.');let failed=0;for(const x of rows){try{await analyze(x.id);}catch(e){failed++;notice(x.code+': '+e.message,true);}}notice(rows.length-failed+' ürün analiz edildi.'+(failed?' '+failed+' ürün yeniden deneme bekliyor.':''),!!failed);}));
$('export').addEventListener('click',()=>busy($('export'),async()=>{const ids=selectedItems().map(x=>Number(x.id));if(!ids.length)throw new Error('Dışa aktarılacak ürün yok.');const blob=await api('export',{ids}),url=URL.createObjectURL(blob),a=document.createElement('a');a.href=url;a.download='urunler-'+new Date().toISOString().slice(0,10)+'.xlsx';a.click();setTimeout(()=>URL.revokeObjectURL(url),5000);notice('Excel indirmesi başlatıldı.');}));
$('settingsForm').addEventListener('submit',e=>{e.preventDefault();busy(e.submitter,async()=>{await api('settings',Object.fromEntries(new FormData(e.target)));await load();notice('Yeni ürünler için ortak ayarlar kaydedildi.');},e.target);});$('install').addEventListener('click',()=>busy($('install'),async()=>{await api('install',{});await load();notice('Kurulum tamamlandı. Ortak ayarları kaydet.');}));$('refresh').addEventListener('click',()=>busy($('refresh'),load));for(const id of ['search','stateFilter'])$(id).addEventListener(id==='search'?'input':'change',render);
document.addEventListener('click',e=>{const b=e.target.closest('button');if(!b)return;if(b.dataset.close)$(b.dataset.close).close();if(b.dataset.review)openReview(b.dataset.review);if(b.dataset.edit)openEditor(b.dataset.edit);if(b.dataset.analyze)busy(b,()=>analyze(b.dataset.analyze));if(b.dataset.delete){if(!confirm('Ürün listeden kaldırılacak. İçe aktarılan ürünlerin görsel bağlantıları korunacak. Devam edilsin mi?'))return;busy(b,async()=>{await api('delete',{id:Number(b.dataset.delete)});await load();});}});
busy(null,load);

const reviewSteps=[
 {key:'title_tr',label:'Ürünün adı ne olsun?',hint:'Görsel analizinin hazırladığı adı kontrol et.',required:true},
 {key:'unit_price',label:'Satış fiyatı kaç TL?',hint:'Ortak ayarındaki fiyat getirildi. Bu ürüne özel değiştirebilirsin.',number:true,required:true},
 {key:'desi',label:'Paket desisi kaç?',hint:'Ortak ayarındaki desi getirildi. Paket ölçülerine göre kontrol et.',number:true,required:true},
 {key:'code',label:'Ürün kodu ne olsun?',hint:'Kod sıradaki numaradan oluşturuldu. İstersen değiştirebilirsin.',required:true},
 {key:'gtin',label:'GTIN / barkod doğru mu?',hint:'Tanımlı barkod serin varsa otomatik doldurulur. Yoksa geçerli 13 haneli barkodu gir veya boş bırak.'},
 {key:'brands',label:'Ürünün markası nedir?',hint:'Ortak ayarındaki marka getirildi.',required:true},
 {key:'products_cat_associate',label:'Hangi kategoriye eklensin?',hint:'Sitedeki kategori adını / yolunu kontrol et.',required:true},
 {key:'stok',label:'Stok adedi kaç?',hint:'Ortak ayarındaki stok getirildi.',number:true,required:true},
 {key:'kdv',label:'KDV oranı kaç?',hint:'Ortak ayarındaki KDV oranını kontrol et.',number:true},
 {key:'detail_tr',label:'Ürün açıklaması nasıl olsun?',hint:'Görsel analizinin hazırladığı açıklamayı düzenleyebilirsin. HTML etiketleri Excel için korunur.',large:true}
];
let review=null;
function openReview(id,skipCategory=false){
 if(review){notice('Önce açık olan ürün kontrolünü tamamla.',true);return Promise.resolve();}
 const item=state.items.find(x=>String(x.id)===String(id));if(!item)return Promise.resolve();
 return new Promise(resolve=>{review={id:Number(id),data:{...item.data},order:item.images.map(x=>x.file),step:0,steps:reviewSteps.filter(f=>!skipCategory||f.key!=='products_cat_associate'),resolve,saving:false};
 $('reviewPhoto').src='media.php?file='+item.images[0].file;
 $('reviewWarnings').textContent=item.warnings.join(' · ');
 reviewLock(false);drawReview();$('reviewDialog').showModal();});
}
function drawReview(){
 const f=review.steps[review.step];$('reviewProgress').textContent=(review.step+1)+' / '+review.steps.length+' · Ürün bilgilerini kontrol et';
 $('reviewLabel').textContent=f.label;$('reviewHint').textContent=f.hint;
 const active=reviewControl(f);for(const id of ['reviewInput','reviewText','reviewCategory']){$(id).hidden=id!==active;$(id).disabled=$(id).hidden;}
 if(active==='reviewCategory')$('reviewCategory').innerHTML=categoryOptions(review.data[f.key]??'');
 const input=$(active);input.value=review.data[f.key]??'';input.required=!!f.required;input.maxLength=f.large?30000:(f.key==='code'?100:2000);
 input.inputMode=f.number?'decimal':f.key==='gtin'?'numeric':'text';
 $('reviewBack').disabled=review.step===0;$('reviewNext').textContent=review.step===review.steps.length-1?'Onayla ve kaydet':'Devam →';
 $('reviewError').textContent='';input.focus();
}
function captureReview(validate=true){
 const f=review.steps[review.step],input=$(reviewControl(f));let value=input.value.trim();
 if(f.number)value=value.replace(',','.');
 if(validate){
 if(f.required&&!value)throw new Error('Devam etmek için bu alanı doldur.');
 if(f.number&&value&&(!/^\d+(\.\d{1,4})?$/.test(value)||Number(value)>100000000))throw new Error('Geçerli, sıfır veya daha büyük bir sayı gir.');
 if(f.key==='kdv'&&Number(value)>100)throw new Error('KDV 0–100 arasında olmalı.');
 if(f.key==='code'&&!/^[A-Za-z0-9_-]{1,100}$/.test(value))throw new Error('Kodda yalnızca harf, sayı, - ve _ kullan.');
 if(f.key==='gtin'&&value){let sum=0;for(let i=0;i<12;i++)sum+=Number(value[i])*(i%2?3:1);if(!/^\d{13}$/.test(value)||(10-sum%10)%10!==Number(value[12]))throw new Error('13 haneli, kontrol basamağı doğru bir GTIN gir veya boş bırak.');}
 }
 review.data[f.key]=value;
}
function reviewLock(on){review.saving=on;for(const id of ['reviewNext','reviewBack','reviewLater'])$(id).disabled=on;$('reviewInput').disabled=on||$('reviewInput').hidden;$('reviewText').disabled=on||$('reviewText').hidden;$('reviewCategory').disabled=on||$('reviewCategory').hidden;}
async function saveReview(){
 const current=review;reviewLock(true);
 try{await api('save',{id:current.id,data:current.data,order:current.order});$('reviewDialog').close();}
 catch(e){$('reviewError').textContent=e.message;}
 finally{if(review===current){reviewLock(false);$('reviewBack').disabled=current.step===0;}}
}
$('reviewForm').addEventListener('submit',async e=>{e.preventDefault();if(!review||review.saving)return;try{captureReview();if(review.step<review.steps.length-1){review.step++;drawReview();}else await saveReview();}catch(e){$('reviewError').textContent=e.message;}});
$('reviewBack').addEventListener('click',()=>{if(!review||review.saving)return;captureReview(false);review.step=Math.max(0,review.step-1);drawReview();});
$('reviewLater').addEventListener('click',()=>{if(!review||review.saving)return;captureReview(false);saveReview();});
$('reviewDialog').addEventListener('cancel',e=>{e.preventDefault();if(review&&!review.saving){captureReview(false);saveReview();}});
$('reviewDialog').addEventListener('close',()=>{if(!review)return;const current=review;review=null;load().catch(e=>notice(e.message,true)).finally(()=>current.resolve());$('uploadStatus').textContent='Ürün bilgileri kaydedildi. Listeden tekrar düzenleyebilirsin.';});

function reviewControl(f){return f.key==='products_cat_associate'?'reviewCategory':f.large?'reviewText':'reviewInput';}
function categoryValues(extra=''){
 return [...new Set([...(state.settings.categories||'').split(/\r?\n/),state.settings.category||'',...state.items.map(x=>x.data.products_cat_associate||''),extra].map(x=>x.trim()).filter(Boolean))].sort((a,b)=>a.localeCompare(b,'tr'));
}
function categoryOptions(value=''){
 return '<option value="">Kategori seç</option>'+categoryValues(value).map(x=>'<option value="'+esc(x)+'" '+(x===value?'selected':'')+'>'+esc(x)+'</option>').join('');
}
function refreshCategories(){
 const value=$('uploadCategory').value||state.settings.category||'';
 $('defaultCategory').innerHTML=categoryOptions(state.settings.category||'');
 $('uploadCategory').innerHTML=categoryOptions(value);$('uploadCategory').value=value;categoryStatus();
}
function uploadCategoryChoice(){return {category:$('uploadCategory').value,repeat:$('sameCategory').checked};}
function categoryStatus(){
 const c=uploadCategoryChoice();$('categoryStatus').textContent=c.repeat?(c.category?'Yeni ürünler “'+c.category+'” kategorisine eklenecek. Kategori adımı atlanacak.':'Önce bir kategori seç.'):'Kategori ürün kontrolünde listeden sorulur. Bu seçim sayfa açık kaldığı sürece geçerlidir.';
}
$('uploadCategory').addEventListener('change',categoryStatus);$('sameCategory').addEventListener('change',categoryStatus);
$('categoryLines').addEventListener('input',()=>{
 const select=$('defaultCategory'),value=select.value;
 const values=[...new Set([...$('categoryLines').value.split(/\r?\n/).map(x=>x.trim()).filter(Boolean),...categoryValues(value)])].sort((a,b)=>a.localeCompare(b,'tr'));
 select.innerHTML='<option value="">Kategori seç</option>'+values.map(x=>'<option value="'+esc(x)+'">'+esc(x)+'</option>').join('');select.value=value;
});
