(()=>{'use strict';
const $=id=>document.getElementById(id), S={templates:[],chosen:new Set(),overrides:{},admin:false,edit:null,editIndex:-1,filter:'all',drag:null,fonts:{}};
const clone=o=>JSON.parse(JSON.stringify(o));const ns='http://www.w3.org/2000/svg';
function toast(msg){$('toast').textContent=msg;$('toast').style.display='block';clearTimeout(toast.timer);toast.timer=setTimeout(()=>$('toast').style.display='none',4000)}
async function api(action,payload){let opts=payload===undefined?{}:{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':window.UO_CSRF},body:JSON.stringify(payload)};let r=await fetch('api.php?action='+encodeURIComponent(action),opts);let d=await r.json();if(!r.ok||d.error)throw Error(d.error||'Sunucu hatası');return d;}
function esc(s){return String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));}
function names(){return {name1:$('name1').value.trim(),name2:$('name2').value.trim(),date:$('date').value.trim()};}
function value(e,n){switch(e.binding){case 'name1':return n.name1;case 'name2':return n.name2;case 'names':return [n.name1,n.name2].filter(Boolean).join(' & ');case 'date':return n.date;case 'initial1':return Array.from(n.name1)[0]||'';case 'initial2':return Array.from(n.name2)[0]||'';default:return e.text||'';}}
function textMetrics(text,font,size){const f=window.KY_GLYPHS[font]||window.KY_GLYPHS.serif;let units=0;for(const ch of Array.from(text)){const g=f.glyphs[ch]||f.glyphs['?'];if(g)units+=g.a*f.units;}return {w:units*size/f.units,h:size};}
function pathText(text,font,size,x,y,fill){const f=window.KY_GLYPHS[font]||window.KY_GLYPHS.serif;let advance=0;let paths=[];for(const ch of Array.from(text)){const g=f.glyphs[ch]||f.glyphs['?'];if(!g)continue;if(g.d)paths.push(`<path d="${g.d}" transform="translate(${advance.toFixed(5)} 0)"/>`);advance+=g.a*f.units;}return `<g fill="${fill}" transform="translate(${x} ${y})"><g transform="scale(${size/f.units} ${-size/f.units})">${paths.join('')}</g></g>`;}
function effectiveFont(e,t){return ['linked','name1','name2','names'].includes(e.binding) && t.kind==='folyo' ? (S.fonts[t.id]||e.font) : e.font;}
function fitFactor(e,n,t,forced=null){
 const txt=value(e,n),m=textMetrics(txt,effectiveFont(e,t),Number(e.size)||8);
 return forced===null?Math.min((Number(e.width)||20)/Math.max(m.w,.001),(Number(e.height)||10)/Math.max(m.h,.001)):forced;
}
function itemSvg(e,n,t,scale=null){
 if(e.type==='rect')return `<rect x="${e.x}" y="${e.y}" width="${e.width}" height="${e.height}" fill="${e.fill}"/>`;
 const txt=value(e,n);if(!txt)return '';
 const font=effectiveFont(e,t),factor=fitFactor(e,n,t,scale),m=textMetrics(txt,font,Number(e.size)*factor);
 // x/y represent the TOP-LEFT of the box, not a text baseline.
 // Center actual glyphs in the bounding box, never stretch one axis.
 const x=Number(e.x)+(Number(e.width)-m.w)/2;
 const y=Number(e.y)+(Number(e.height)+m.h)/2;
 return pathText(txt,font,(Number(e.size)||8)*factor,+x.toFixed(4),+y.toFixed(4),e.fill);
}
function linkedScale(t,n,scene){if(t.kind!=='folyo')return 1;const linked=scene.filter(e=>e.type==='text'&&['name1','name2'].includes(e.binding));if(linked.length!==2)return 1;return Math.min(...linked.map(e=>{const m=textMetrics(value(e,n),effectiveFont(e,t),e.size);return Math.min((Number(e.width)||20)/Math.max(m.w,.001),(Number(e.height)||10)/Math.max(m.h,.001));}));}
function renderScene(t,n,scene){const common=linkedScale(t,n,scene);return scene.map(e=>e.binding==='linked'?boxItem(e,n,t):itemSvg(e,n,t,(t.kind==='folyo'&&e.type==='text'&&['name1','name2'].includes(e.binding)&&scene.filter(x=>x.type==='text'&&['name1','name2'].includes(x.binding)).length===2)?common:null)).join('');}
function sceneSvg(t,n,scene){return `<svg xmlns="${ns}" width="${t.width_mm}mm" height="${t.height_mm}mm" viewBox="0 0 ${t.width_mm} ${t.height_mm}">${renderScene(t,n,scene)}</svg>`;}
function svgNode(markup){let doc=new DOMParser().parseFromString(markup,'image/svg+xml');return document.importNode(doc.documentElement,true);}
function templateScene(t){return S.overrides[t.id]||t.scene||[];}
function renderCards(){const n=names();const filtered=S.templates.filter(t=>S.filter==='all'||t.kind===S.filter);$('catalog').replaceChildren();$('adminTemplates').replaceChildren();for(const t of filtered){const tile=document.createElement('article');tile.className='tile'+(S.chosen.has(String(t.id))?' selected':'');const pic=svgNode(sceneSvg(t,n,templateScene(t)));pic.removeAttribute('width');pic.removeAttribute('height');tile.appendChild(pic);let title=document.createElement('h3');title.textContent=t.title;tile.appendChild(title);let info=document.createElement('small');info.textContent=`${t.kind==='folyo'?'Folyo':'Etiket'} · ${t.color} · ${t.width_mm}×${t.height_mm} mm`;tile.appendChild(info);const actions=document.createElement('div');actions.className='actions';let select=document.createElement('button');select.textContent=S.chosen.has(String(t.id))?'✓ Seçildi':'Seç';select.onclick=()=>{S.chosen.has(String(t.id))?S.chosen.delete(String(t.id)):S.chosen.add(String(t.id));renderCards()};let edit=document.createElement('button');edit.textContent='Düzenle';edit.onclick=()=>openEditor(t,false);actions.append(select,edit);if(t.kind==='folyo'){const font=document.createElement('select');font.setAttribute('aria-label',t.title+' yazı fontu');for(const [v,label] of [['serif','Noto Serif'],['script','Great Vibes']]){const opt=document.createElement('option');opt.value=v;opt.textContent=label;font.appendChild(opt)}font.value=S.fonts[t.id]||t.scene.find(e=>e.type==='text'&&e.binding!=='static')?.font||'serif';font.onchange=()=>{S.fonts[t.id]=font.value;renderCards()};tile.appendChild(font)}tile.appendChild(actions);$('catalog').appendChild(tile);
 const adminTile=tile.cloneNode(true);adminTile.querySelector('.actions').replaceChildren();const btn=document.createElement('button');btn.textContent='Şablonu düzenle';btn.onclick=()=>openEditor(t,true);adminTile.querySelector('.actions').append(btn);$('adminTemplates').appendChild(adminTile);
 }let selected=S.templates.filter(t=>S.chosen.has(String(t.id)));$('selectionSummary').textContent=`${selected.length} ürün seçildi · ${selected.filter(t=>t.kind==='folyo').length} folyo · ${selected.filter(t=>t.kind==='etiket').length} etiket`;$('exportFoil').disabled=!selected.some(t=>t.kind==='folyo');$('exportLabels').disabled=!selected.some(t=>t.kind==='etiket');}
function switchTab(which){for(const el of document.querySelectorAll('.view'))el.hidden=el.id!==which;for(const b of document.querySelectorAll('[data-tab]'))b.classList.toggle('active',b.dataset.tab===which)}
function emptyTemplate(kind){const w=kind==='folyo'?130:40,h=kind==='folyo'?35:40;return {id:0,title:kind==='folyo'?'Yeni Folyo':'Yeni Etiket',kind,color:'Gold',width_mm:w,height_mm:h,scene:[{type:'text',binding:'linked',layout:'vertical',ampRatio:.8,name2Ratio:1,ampDx:0,ampDy:0,gap:1,text:'',x:5,y:2,size:9,font:'script',fill:'#000000',width:w-10,height:h-12},{type:'text',binding:'date',text:'',x:5,y:h-8,size:4,font:'serif',fill:'#000000',width:w-10,height:6}]};}
function openEditor(t,master){if(master&&!S.admin){toast('Ana şablon düzenlemek için yönetici girişi gerekli');return;}S.edit=clone(t);if(!master&&S.overrides[t.id])S.edit.scene=clone(S.overrides[t.id]);S.edit.master=master;S.editIndex=-1;$('editorHeading').textContent=master?'Ana Şablon Düzenle':'Sipariş Kopyasını Düzenle';$('tplTitle').value=t.title;$('tplKind').value=t.kind;$('tplColor').value=t.color;$('tplWidth').value=t.width_mm;$('tplHeight').value=t.height_mm;$('saveTemplate').textContent=master?'Şablonu kaydet':'Bu siparişe uygula';$('deleteTemplate').hidden=!master||!t.id;$('editor').showModal();drawEditor();}
function syncTemplate(){if(!S.edit)return;S.edit.title=$('tplTitle').value;S.edit.kind=$('tplKind').value;S.edit.color=$('tplColor').value;S.edit.width_mm=Number($('tplWidth').value);S.edit.height_mm=Number($('tplHeight').value);drawEditor();}

function editorNames(){const n=names();return {name1:n.name1||'Aleyna Nur',name2:n.name2||'Muhammed Emin',date:n.date||'14.11.2026'};}
function boxItem(e,n,t){
 if(e.binding!=='linked')return itemSvg(e,n,t);
 const f=effectiveFont(e,t)||'script',size=Math.max(.1,Number(e.size)||8);
 const ampRatio=Math.max(.1,Math.min(2,Number(e.ampRatio??.8)));
 const name2Ratio=Math.max(.2,Math.min(3,Number(e.name2Ratio??1)));
 const pieces=[{s:n.name1||'',font:f,size},{s:'&',font:e.ampFont||f,size:size*ampRatio},{s:n.name2||'',font:f,size:size*name2Ratio}];
 const gap=Math.max(0,Number(e.gap??1));
 const metrics=pieces.map(p=>textMetrics(p.s,p.font,p.size));
 const horizontal=e.layout==='horizontal';
 const totalW=horizontal?metrics.reduce((v,m)=>v+m.w,0)+2*gap:Math.max(...metrics.map(m=>m.w));
 const totalH=horizontal?Math.max(...metrics.map(m=>m.h)):metrics.reduce((v,m)=>v+m.h,0)+2*gap;
 // Fit to whichever constraint is reached first; scaling above 100% is allowed.
 const scale=Math.min(Number(e.width)/Math.max(.001,totalW),Number(e.height)/Math.max(.001,totalH));
 if(!Number.isFinite(scale)||scale<=0)return '';
 let x=Number(e.x)+(Number(e.width)-totalW*scale)/2;
 let y=Number(e.y)+(Number(e.height)-totalH*scale)/2;
 const ampDx=Number(e.ampDx??0),ampDy=Number(e.ampDy??0);
 let markup='';
 for(let i=0;i<3;i++){
  const p=pieces[i],m=metrics[i];
  const px=(horizontal?x:x+(totalW-m.w)*scale/2)+(i===1?ampDx:0);
  const py=(horizontal?y+(totalH-m.h)*scale/2:y)+(i===1?ampDy:0);
  markup+=pathText(p.s,p.font,p.size*scale,+px.toFixed(5),+(py+m.h*scale).toFixed(5),e.fill);
  if(horizontal)x+=(m.w+gap)*scale;else y+=(m.h+gap)*scale;
 }
 return markup;
}
function editorObjectSvg(e,n,t){
 if(e.binding==='linked')return boxItem(e,n,t);
 return itemSvg(e,n,t,t.kind==='folyo'&&['name1','name2'].includes(e.binding)?linkedScale(t,n,t.scene):null);
}
function drawEditor(){
 const t=S.edit;if(!t)return;
 const svg=$('editorCanvas'),w=Number(t.width_mm)||130,h=Number(t.height_mm)||35;
 svg.replaceChildren();svg.setAttribute('viewBox',`0 0 ${w} ${h}`);
 svg.setAttribute('preserveAspectRatio','xMidYMid meet');
 $('previewCaption').textContent=`${w} × ${h} mm · Tüm öğeler`;
 const n=editorNames();
 svg.classList.toggle('outlinePreview',$('outlinePreview').checked);
 t.scene.forEach((e,i)=>{
   const g=document.createElementNS(ns,'g');g.dataset.index=i;g.style.cursor='move';
   g.innerHTML=editorObjectSvg(e,n,t);
   const box=document.createElementNS(ns,'rect');
   for(const [key,val] of Object.entries({x:e.x,y:e.y,width:e.width,height:e.height}))box.setAttribute(key,val);
   box.setAttribute('fill','transparent');box.setAttribute('stroke',i===S.editIndex?'#087ed4':'#9cb1c8');
   box.setAttribute('stroke-width',i===S.editIndex?.35:.15);box.setAttribute('stroke-dasharray','1.2 1');
   g.appendChild(box);
   if(i===S.editIndex){
     const z=Math.max(.6,Math.min(w,h)*.025);
     for(const [corner,cx,cy] of [['nw',e.x,e.y],['ne',+e.x+ +e.width,e.y],['sw',e.x,+e.y+ +e.height],['se',+e.x+ +e.width,+e.y+ +e.height]]){
       const handle=document.createElementNS(ns,'rect');
       for(const [key,val] of Object.entries({x:cx-z/2,y:cy-z/2,width:z,height:z}))handle.setAttribute(key,val);
       handle.setAttribute('fill','#fff');handle.setAttribute('stroke','#087ed4');handle.setAttribute('stroke-width',.3);
       handle.dataset.handle=corner;handle.style.cursor=corner+'-resize';g.appendChild(handle);
     }
   }
   svg.appendChild(g);
 });
 const layers=$('editorLayers');layers.replaceChildren();
 t.scene.forEach((e,i)=>{
   const b=document.createElement('button');b.type='button';b.className='layerItem'+(i===S.editIndex?' active':'');
   b.textContent=`${i+1}. ${e.binding==='linked'?'Bağlı isimler':e.binding==='date'?'Tarih':e.binding==='name1'?'1. İsim':e.binding==='name2'?'2. İsim':e.text||e.binding}`;
   b.onclick=()=>{S.editIndex=i;drawEditor()};layers.appendChild(b);
 });
 const selected=S.editIndex>=0&&t.scene[S.editIndex];
 $('objectTools').hidden=!selected;
 $('quickMeasures').hidden=!selected;
 $('linkedSettings').hidden=!selected||selected.binding!=='linked';
 if(selected){
   for(const [id,v] of Object.entries({objBinding:selected.binding,objText:selected.text||'',objFont:selected.font,objFill:selected.fill,objX:selected.x,objY:selected.y,objSize:selected.size,objWidth:selected.width,objHeight:selected.height,quickX:selected.x,quickY:selected.y,quickW:selected.width,quickH:selected.height}))$(id).value=v;
   if(selected.binding==='linked'){
     $('linkedLayout').value=selected.layout||'vertical';
     $('ampRatio').value=selected.ampRatio??.8;
     $('ampFont').value=selected.ampFont||selected.font;
     $('linkedGap').value=selected.gap??1;
     $('name2Ratio').value=selected.name2Ratio??1;
     $('ampDx').value=selected.ampDx??0;
     $('ampDy').value=selected.ampDy??0;
   }
 }
}
function svgPoint(ev){let p=$('editorCanvas').createSVGPoint();p.x=ev.clientX;p.y=ev.clientY;const m=$('editorCanvas').getScreenCTM();return m?p.matrixTransform(m.inverse()):{x:0,y:0};}
$('editorCanvas').addEventListener('pointerdown',ev=>{
 const g=ev.target.closest('g[data-index]');
 if(!g){S.editIndex=-1;drawEditor();return;}
 S.editIndex=Number(g.dataset.index);const p=svgPoint(ev),e=S.edit.scene[S.editIndex];
 S.drag={pointer:ev.pointerId,index:S.editIndex,mode:ev.target.dataset.handle||'move',p,original:{x:+e.x,y:+e.y,width:+e.width,height:+e.height}};
 $('editorCanvas').setPointerCapture(ev.pointerId);drawEditor();
});
$('editorCanvas').addEventListener('pointermove',ev=>{
 if(!S.drag||S.drag.pointer!==ev.pointerId)return;
 const p=svgPoint(ev),d=S.drag,o=d.original,e=S.edit.scene[d.index],dx=p.x-d.p.x,dy=p.y-d.p.y;
 if(d.mode==='move'){e.x=+(o.x+dx).toFixed(2);e.y=+(o.y+dy).toFixed(2);}
 else{
   let l=o.x,r=o.x+o.width,top=o.y,bt=o.y+o.height;
   if(d.mode.includes('w'))l=Math.min(r-1,l+dx);
   if(d.mode.includes('e'))r=Math.max(l+1,r+dx);
   if(d.mode.includes('n'))top=Math.min(bt-1,top+dy);
   if(d.mode.includes('s'))bt=Math.max(top+1,bt+dy);
   Object.assign(e,{x:+l.toFixed(2),y:+top.toFixed(2),width:+Math.max(1,r-l).toFixed(2),height:+Math.max(1,bt-top).toFixed(2)});
 }
 drawEditor();
});
for(const event of ['pointerup','pointercancel','lostpointercapture'])$('editorCanvas').addEventListener(event,()=>S.drag=null);
function alignSelected(axis){
 if(S.editIndex<0)return;const e=S.edit.scene[S.editIndex],t=S.edit;
 if(axis==='centerX')e.x=(t.width_mm-e.width)/2;
 if(axis==='centerY')e.y=(t.height_mm-e.height)/2;
 if(axis==='left')e.x=0;if(axis==='right')e.x=t.width_mm-e.width;
 if(axis==='top')e.y=0;if(axis==='bottom')e.y=t.height_mm-e.height;
 e.x=+Number(e.x).toFixed(2);e.y=+Number(e.y).toFixed(2);drawEditor();
}
function removeSelected(){if(!S.edit||S.editIndex<0)return;S.edit.scene.splice(S.editIndex,1);S.editIndex=-1;drawEditor();}
document.addEventListener('keydown',ev=>{
 if(!$('editor').open||S.editIndex<0||ev.ctrlKey||ev.metaKey||ev.altKey)return;
 const el=document.activeElement;
 if(el&&(['INPUT','TEXTAREA','SELECT'].includes(el.tagName)||el.isContentEditable))return;
 if(ev.key==='Delete'||ev.key==='Backspace'){ev.preventDefault();removeSelected();}
});
for(const id of ['quickX','quickY','quickW','quickH']){
 $(id).addEventListener('change',()=>{
   if(S.editIndex<0)return;
   const key={quickX:'x',quickY:'y',quickW:'width',quickH:'height'}[id],v=Number($(id).value);
   if(!Number.isFinite(v)||(key==='width'||key==='height')&&v<=0)return;
   S.edit.scene[S.editIndex][key]=v;drawEditor();
 });
}
for(const [id,key] of Object.entries({linkedLayout:'layout',ampRatio:'ampRatio',ampFont:'ampFont',linkedGap:'gap',name2Ratio:'name2Ratio',ampDx:'ampDx',ampDy:'ampDy'})){
 $(id).addEventListener('change',()=>{
   if(S.editIndex<0)return;
   const e=S.edit.scene[S.editIndex];if(e.binding!=='linked')return;
   e[key]=['ampRatio','gap','name2Ratio','ampDx','ampDy'].includes(key)?Number($(id).value):$(id).value;
   drawEditor();
 });
}
for(const b of document.querySelectorAll('[data-align]'))b.onclick=()=>alignSelected(b.dataset.align);
$('toolbarDelete').onclick=removeSelected;
$('outlinePreview').addEventListener('change',drawEditor);
for(const id of ['tplTitle','tplKind','tplColor','tplWidth','tplHeight'])$(id).addEventListener('change',syncTemplate);
for(const [id,key] of Object.entries({objBinding:'binding',objText:'text',objFont:'font',objFill:'fill',objX:'x',objY:'y',objSize:'size',objWidth:'width',objHeight:'height'}))$(id).addEventListener('change',()=>{if(S.editIndex<0)return;let v=$(id).value;if(['x','y','size','width','height'].includes(key))v=Number(v);if(key==='fill'&&!/^#[\da-f]{6}$/i.test(v)){toast('HEX renk örneği: #000000');return;}S.edit.scene[S.editIndex][key]=v;drawEditor();});
$('addNameBoxes').onclick=()=>{const y=2,w=Math.max(5,S.edit.width_mm-10),h=Math.max(3,(S.edit.height_mm-8)/2);for(const [binding,yy] of [['name1',y],['name2',y+h+2]])S.edit.scene.push({type:'text',binding,text:'',x:5,y:yy,size:Math.min(9,h),font:'script',fill:'#000000',width:w,height:h});S.editIndex=S.edit.scene.length-2;drawEditor();};$('addLinked').onclick=()=>{const t=S.edit;t.scene.push({type:'text',binding:'linked',layout:'vertical',ampRatio:.8,name2Ratio:1,ampDx:0,ampDy:0,gap:1,text:'',x:5,y:2,size:9,font:'script',fill:'#000000',width:Math.max(10,t.width_mm-10),height:Math.max(10,t.height_mm-12)});S.editIndex=t.scene.length-1;drawEditor();};$('addDateBox').onclick=()=>{S.edit.scene.push({type:'text',binding:'date',text:'',x:5,y:Math.max(0,S.edit.height_mm-7),size:4,font:'serif',fill:'#000000',width:Math.max(5,S.edit.width_mm-10),height:6});S.editIndex=S.edit.scene.length-1;drawEditor();};$('addText').onclick=()=>{S.edit.scene.push({type:'text',binding:'static',text:'Yeni yazı',x:5,y:15,size:8,font:'serif',fill:'#000000',width:30,height:10});S.editIndex=S.edit.scene.length-1;drawEditor()};$('addRect').onclick=()=>{S.edit.scene.push({type:'rect',binding:'static',text:'',x:2,y:2,size:4,font:'serif',fill:'#dddddd',width:20,height:10});S.editIndex=S.edit.scene.length-1;drawEditor()};$('removeObject').onclick=()=>{removeSelected()};$('closeEditor').onclick=()=>$('editor').close();
$('saveTemplate').onclick=async()=>{try{syncTemplate();const t=S.edit;if(!t.title.trim()||t.width_mm<5||t.height_mm<5)throw Error('Şablon adı ve ölçüleri gerekli');if(t.master){const data=await api('save',t);t.id=data.id;await load();toast('Şablon kaydedildi')}else{S.overrides[t.id]=clone(t.scene);toast('Değişiklik yalnızca bu üretime uygulandı')} $('editor').close();renderCards()}catch(e){toast(e.message)}};
$('deleteTemplate').onclick=async()=>{if(!S.edit.master||!confirm('Bu şablon silinsin mi?'))return;try{await api('delete',{id:S.edit.id});$('editor').close();await load()}catch(e){toast(e.message)}};
function slug(s){return (s||'uretim').normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-zA-Z0-9_-]+/g,'-').slice(0,50)}
function download(blob,name){const a=document.createElement('a'),url=URL.createObjectURL(blob);a.href=url;a.download=name;document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),3000)}
// Rectangle packing with free-space splitting; 140 mm width and adjustable roll length.
function pack(items,width=140,gap=2){let sorted=items.slice().sort((a,b)=>b.h-a.h||b.w-a.w);let free=[{x:0,y:0,w:width,h:100000}],placed=[];for(const item of sorted){let best=null,score=Infinity;for(let i=0;i<free.length;i++){const f=free[i];if(item.w>f.w||item.h>f.h)continue;const sc=f.y*100000+(f.w-item.w);if(sc<score){score=sc;best={i,f}}}if(!best)throw Error('Folyo 140 mm genişliğe sığmıyor: '+item.title);const {i,f}=best;placed.push({...item,x:f.x,y:f.y});free.splice(i,1);let right={x:f.x+item.w,y:f.y,w:f.w-item.w,h:item.h},bottom={x:f.x,y:f.y+item.h,w:f.w,h:f.h-item.h};if(right.w>0&&right.h>0)free.push(right);if(bottom.w>0&&bottom.h>0)free.push(bottom);}return {placed,height:Math.ceil(Math.max(0,...placed.map(p=>p.y+p.h)))};}
async function exportFoils(){try{let chosen=S.templates.filter(t=>S.chosen.has(String(t.id))&&t.kind==='folyo');if(!chosen.length)throw Error('Folyo seçilmedi');let groups={};for(const t of chosen){let w=Number(t.width_mm),h=Number(t.height_mm);if(w>136)throw Error(t.title+' 140 mm ruloya kenar payıyla sığmıyor');(groups[t.color]??=[]).push({title:t.title,t,w:w+2,h:h+2,scene:templateScene(t)})}let files=[];for(const [color,items] of Object.entries(groups)){let {placed,height}=pack(items,140);let shapes=placed.map(p=>`<g transform="translate(${p.x+1} ${p.y+1})">${renderScene(p.t,names(),p.scene)}</g>`).join('');let svg=`<svg xmlns="${ns}" width="140mm" height="${height}mm" viewBox="0 0 140 ${height}">${shapes}</svg>`;files.push({name:`Folyo/${slug(color)}.svg`,bytes:new TextEncoder().encode(svg)});}download(LabelEngine.zip(files),slug(names().name1+'-'+names().name2)+'-folyo.zip');$('exportReport').textContent=`${files.length} renk grubu SVG hazırlandı. Rulo genişliği 140 mm, parçalar arası en az 2 mm.`;}catch(e){toast(e.message)}}
async function png(t){let w=Math.round(Number(t.width_mm)*300/25.4),h=Math.round(Number(t.height_mm)*300/25.4);if(w>5000||h>5000)throw Error('Etiket baskı ölçüsü çok büyük');let canvas=document.createElement('canvas');canvas.width=w;canvas.height=h;let ctx=canvas.getContext('2d');ctx.fillStyle='white';ctx.fillRect(0,0,w,h);let svg=sceneSvg(t,names(),templateScene(t));let url=URL.createObjectURL(new Blob([svg],{type:'image/svg+xml'}));try{let img=new Image();img.src=url;await img.decode();ctx.drawImage(img,0,0,w,h)}finally{URL.revokeObjectURL(url)}let blob=await new Promise((resolve,reject)=>canvas.toBlob(b=>b?resolve(b):reject(Error('PNG oluşturulamadı')),'image/png'));return LabelEngine.png300(new Uint8Array(await blob.arrayBuffer()));}
async function exportLabels(){try{let chosen=S.templates.filter(t=>S.chosen.has(String(t.id))&&t.kind==='etiket');if(!chosen.length)throw Error('Etiket seçilmedi');let files=[];for(const t of chosen)files.push({name:`Etiket/${slug(t.title)}-${t.id}.png`,bytes:await png(t)});download(LabelEngine.zip(files),slug(names().name1+'-'+names().name2)+'-etiket.zip');$('exportReport').textContent=`${files.length} adet 300 DPI PNG hazırlandı.`;}catch(e){toast(e.message)}}
async function load(){let d=await api('list');S.templates=d.templates;S.admin=d.admin;$('adminLogin').hidden=S.admin;$('adminContent').hidden=!S.admin;renderCards()}
async function boot(){try{let s=await api('status');$('setup').hidden=s.ready;if(!s.ready){for(const v of document.querySelectorAll('.view'))v.hidden=true;return}await load()}catch(e){toast(e.message)}}
$('install').onclick=async()=>{try{await api('install',{pin:$('setupPin').value});location.reload()}catch(e){toast(e.message)}};
$('login').onclick=async()=>{try{await api('login',{pin:$('adminPin').value});await load()}catch(e){toast(e.message)}};
$('logout').onclick=async()=>{await api('logout',{});await load()};
for(const b of document.querySelectorAll('[data-tab]'))b.onclick=()=>switchTab(b.dataset.tab);
for(const b of document.querySelectorAll('[data-filter]'))b.onclick=()=>{S.filter=b.dataset.filter;for(const el of document.querySelectorAll('[data-filter]'))el.classList.toggle('active',el===b);renderCards()};
for(const id of ['name1','name2','date'])$(id).addEventListener('input',renderCards);
$('selectAll').onclick=()=>{S.templates.filter(t=>S.filter==='all'||t.kind===S.filter).forEach(t=>S.chosen.add(String(t.id)));renderCards()};$('selectNone').onclick=()=>{S.chosen.clear();renderCards()};
$('newFoil').onclick=()=>openEditor(emptyTemplate('folyo'),true);$('newLabel').onclick=()=>openEditor(emptyTemplate('etiket'),true);
$('exportFoil').onclick=exportFoils;$('exportLabels').onclick=exportLabels;
boot();
})();
