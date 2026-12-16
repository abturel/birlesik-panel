/* Folyo geometry: all coordinates are millimetres; no SVG text is exported. */
(function(root){
'use strict';
const scope=new paper.PaperScope();scope.setup(new scope.Size(1000,1000));
const fonts=new Map();
const SHAPES={heart:'M50 90 C35 75 0 52 0 28 C0 0 34 -8 50 15 C66 -8 100 0 100 28 C100 52 65 75 50 90 Z',infinity:'M50 39 C35 13 0 13 0 48 C0 83 35 83 50 57 C65 83 100 83 100 48 C100 13 65 13 50 39 Z M42 48 C30 30 10 27 10 48 C10 69 30 66 42 48 Z M58 48 C70 66 90 69 90 48 C90 27 70 30 58 48 Z'};
function path(d){return scope.PathItem.create(d);}
function normalize(p){const b=p.bounds;p.translate(new scope.Point(-b.x,-b.y));return p;}
function center(p,x,y){p.position=new scope.Point(x,y);return p;}
function union(items){
 let out=null;
 for(const p of items){if(!p||!p.bounds.width||!p.bounds.height){if(p)p.remove();continue;}
  p.fillColor='black';p.strokeColor=null;
  if(!out){out=p;continue;}
  const next=out.unite(p,{insert:false});out.remove();p.remove();out=next;
 }
 if(!out)throw new Error('Kesilecek kapalı bir şekil bulunamadı.');out.fillColor='black';out.strokeColor=null;return out;
}
async function font(id){
 id=String(id);if(fonts.has(id))return fonts.get(id);
 const url=id==='great'?'fonts/GreatVibes-Regular.ttf':id==='serif'?'fonts/NotoSerif-Regular.ttf':'api.php?action=font&id='+encodeURIComponent(id);
 const r=await fetch(url);if(!r.ok)throw new Error('Font yüklenemedi: '+id);const f=opentype.parse(await r.arrayBuffer());fonts.set(id,f);return f;
}
function setFont(id,f){fonts.set(String(id),f);}
function basHarf(s){const c=String(s||'').trim().charAt(0);return c?c.toLocaleUpperCase('tr'):'';}
function replace(text,v){text=text.replace(/\{bas1\}/g,basHarf(v.name1)).replace(/\{bas2\}/g,basHarf(v.name2));return text.replace(/\{isimler\}/g,v.names||[v.name1,v.name2].filter(Boolean).join(' & ')).replace(/\{isim1\}/g,v.name1||'').replace(/\{isim2\}/g,v.name2||'').replace(/\{tarih\}/g,v.date||'');}
function textPath(f,text,size,weld,lh,align){
 for(const ch of text){if(!/\s/.test(ch)&&f.charToGlyphIndex(ch)===0)throw new Error('Seçilen font bu karakteri içermiyor: '+ch);}
 // Cok satirli yazi (tepsi yazilari, ikas TEXT_AREA): satirlar nesnenin hizasina gore (varsayilan orta), satir araligi lh x boyut (varsayilan 1.25).
 const lines=String(text).split(/\r?\n/).map(t=>t.trim()).filter(Boolean),L=lh>0?lh:1.25;
 const list=[];lines.forEach((ln,i)=>{const w=lines.length>1?f.getAdvanceWidth(ln,size,{kerning:true}):0,x0=lines.length>1?(align==='start'?0:align==='end'?-w:-w/2):0;f.forEachGlyph(ln,x0,i*size*L,size,{kerning:true},(glyph,x,y,s)=>{const d=glyph.getPath(x,y,s).toPathData(6);if(d)list.push(path(d));});});
 if(!list.length)return null;
 let p;if(weld)p=union(list);else{p=new scope.Group(list);}
 return p;
}
async function nodeGeometry(n,v,weld=false){
 let p=null,raw=null;
 if(n.type==='text'){const text=replace(n.text,v);if(!text.trim())return null;p=textPath(await font(n.font),text,n.size,weld,n.lh,n.align);if(!p)return null;raw={width:p.bounds.width,height:p.bounds.height};}
 else{p=path(n.type==='shape'?SHAPES[n.shape]:n.d);if(n.type==='shape'&&p.reorient)p.reorient();if(!p.bounds.width||!p.bounds.height){p.remove();return null;}p.scale(n.size/p.bounds.width);raw={width:p.bounds.width,height:p.bounds.height};}
 p.fillColor='black';p.strokeColor=null;center(p,n.x,n.y);p.rotate(n.rotation||0);
 let ratio=1;
 // Elle olcu (Ahmet): oran kilidi kapaliyken en ve boy ayri (esnek {w,h}); kilitliyken tek yon (measure)
 if(n.esnek&&(n.esnek.w>0||n.esnek.h>0)){const sx=n.esnek.w>0?n.esnek.w/p.bounds.width:1,sy=n.esnek.h>0?n.esnek.h/p.bounds.height:1;if(!isFinite(sx)||!isFinite(sy)||sx<=0||sy<=0)throw new Error('Nesne ölçüsü geçersiz.');p.scale(sx,sy);ratio=Math.sqrt(sx*sy);}
 else if(n.measure){const dim=n.measure.axis==='height'?'height':'width';ratio=n.measure.target/p.bounds[dim];if(!isFinite(ratio)||ratio<=0)throw new Error('Nesne ölçüsü geçersiz.');p.scale(ratio);}
 // Azami en / boy: uzun isim orantili kuculur, kisa isim buyumez (kucultme effectiveSize'a yazilmaz: ornek isme gore kalici kuculme olmasin)
 const fit=Math.min(1,n.maxw>0?n.maxw/p.bounds.width:1,n.maxh>0?n.maxh/p.bounds.height:1);if(fit<1)p.scale(fit);
 // Sol/sag hiza: x = hiza noktasi
 if(n.align==='start')p.translate(new scope.Point(n.x-p.bounds.left,0));else if(n.align==='end')p.translate(new scope.Point(n.x-p.bounds.right,0));
 return {item:p,raw,effectiveSize:n.size*ratio,rotation:n.rotation||0};
}
async function renderLegacy(template,v,weld=true){
 scope.activate();const parts=[];let reference=0,longestWidth=0;
 try {
  for(const n of template.nodes){const g=await nodeGeometry(n,v,weld);if(!g)continue;parts.push(g.item);
   if(n.type==='text'&&/\{isim[12]\}/.test(n.text)){
    const f=await font(n.font);
    for(const key of ['name1','name2']){
     if(!n.text.includes(key==='name1'?'{isim1}':'{isim2}')||!v[key])continue;
     const r=textPath(f,v[key],n.size,false);if(!r)continue;
     if(r.bounds.width>longestWidth){longestWidth=r.bounds.width;reference=r.bounds[template.axis==='height'?'height':'width'];}r.remove();
    }
   }
  }
  if(!parts.length)throw new Error('Şablon boş.');
  let p=weld?union(parts):new scope.Group(parts);const ratio=template.target/(reference||p.bounds[template.axis==='height'?'height':'width']);
  if(!Number.isFinite(ratio)||ratio<=0){p.remove();throw new Error('Şablon ölçüsü geçersiz.');}
  p.scale(ratio);normalize(p);return {item:p,width:p.bounds.width,height:p.bounds.height,scale:ratio};
 } catch(e){for(const p of parts)p.remove();throw e;}
}
function upgrade(template){
 const t=JSON.parse(JSON.stringify(template));if(t.model!==2){t.model=2;t.scope='natural';t.groups=[];}t.groups=t.groups||[];t.scope=t.scope||'natural';return t;
}
function entriesBounds(entries){
 if(!entries.length)return null;
 return entries.reduce((b,e)=>b?b.unite(e.item.bounds):e.item.bounds.clone(),null);
}
function transformEntries(entries,ratio,origin,rotation=0,dx=0,dy=0){
 for(const e of entries){e.item.scale(ratio,origin);e.effectiveSize*=ratio;if(rotation){e.item.rotate(rotation,origin);e.rotation+=rotation;}e.item.translate(new scope.Point(dx,dy));}
}
async function longestDimension(entries,v,axis){
 let width=0,dim=0;
 for(const e of entries){const n=e.node;if(n.type!=='text')continue;const f=await font(n.font);
  for(const [key,token] of [['name1','{isim1}'],['name2','{isim2}']]){if(!v[key]||(!n.text.includes(token)&&!n.text.includes('{isimler}')))continue;const p=textPath(f,v[key],e.effectiveSize,false);if(p){if(p.bounds.width>width){width=p.bounds.width;dim=p.bounds[axis];}p.remove();}}
 }return dim;
}
async function compose(template,v,weld=false){
 scope.activate();const entries=[];
 try{
  for(const n of template.nodes){const g=await nodeGeometry(n,v,weld);if(g)entries.push({...g,node:n});}
  if(!entries.length)throw new Error('Şablon boş.');
  async function measure(list,mode,axis,target){
   const b=entriesBounds(list);if(!b)return;
   const ref=mode==='longest'?(await longestDimension(list,v,axis)||b[axis]):b[axis];
   if(mode!=='natural'){const ratio=target/ref;if(!isFinite(ratio)||ratio<=0)throw new Error('Grup ölçüsü geçersiz.');transformEntries(list,ratio,b.center);}
  }
  for(const group of template.groups||[]){
   const list=entries.filter(e=>group.ids.includes(e.node.id));let b=entriesBounds(list);if(!b)continue;
   if(group.layout==='row'||group.layout==='column'){
    const row=group.layout==='row';let pos=0;
    for(const e of list){const eb=e.item.bounds;e.item.position=new scope.Point(row?pos+eb.width/2:0,row?0:pos+eb.height/2);pos+=(row?eb.width:eb.height)+(group.gap??3);}
    b=entriesBounds(list);
   }
   const origin=b.center;transformEntries(list,1,origin,group.rotation||0);
   await measure(list,group.mode||'natural',group.axis||'width',group.target||80);
   b=entriesBounds(list);transformEntries(list,1,b.center,0,(group.x??origin.x)-b.center.x,(group.y??origin.y)-b.center.y);
  }
  const scopeType=template.scope||'natural',axis=template.axis==='height'?'height':'width';
  if(scopeType==='names')await measure(entries.filter(e=>e.node.type==='text'&&(/\{isim[12]\}|\{isimler\}/.test(e.node.text)||e.node.text.trim()==='&')),'fixed',axis,template.target);
  else if(scopeType==='design'||scopeType==='longest')await measure(entries,scopeType==='longest'?'longest':'fixed',axis,template.target);
  return {entries,bounds:entriesBounds(entries)};
 }catch(e){entries.forEach(p=>p.item.remove());throw e;}
}
/* Sablonun elle girilen cikti olcusu (olcu {w,h,kilit}): en son uygulanir. Kilitli: tek yon (en oncelikli), oran korunur; kilit kapali: en ve boy ayri. */
function olcuUygula(p,t){const o=t&&t.olcu;if(!o||!(o.w>0||o.h>0))return;const b=p.bounds;if(!b.width||!b.height)return;let sx=o.w>0?o.w/b.width:null,sy=o.h>0?o.h/b.height:null;
 if(o.kilit!==false){const k=sx||sy;sx=sy=k;}else{sx=sx||1;sy=sy||1;}p.scale(sx,sy);}
async function render(template,v,weld=true){
 if(template.model!==2)return renderLegacy(template,v,weld);
 const g=await compose(template,v,weld);let p;
 try{p=weld?union(g.entries.map(e=>e.item)):new scope.Group(g.entries.map(e=>e.item));olcuUygula(p,template);normalize(p);return {item:p,width:p.bounds.width,height:p.bounds.height,scale:1};}
 catch(e){g.entries.forEach(e=>e.item.remove());throw e;}
}
function itemData(p){
 const list=[];function visit(q){if(q instanceof scope.Path||q instanceof scope.CompoundPath){list.push(q.pathData);}else if(q.children)q.children.forEach(visit);}visit(p);return list.join(' ');
}
function svg(paths,w,h){return '<?xml version="1.0" encoding="UTF-8"?>\n<svg xmlns="http://www.w3.org/2000/svg" width="'+w.toFixed(4)+'mm" height="'+h.toFixed(4)+'mm" viewBox="0 0 '+w.toFixed(4)+' '+h.toFixed(4)+'">\n'+paths.map(d=>'<path d="'+d+'" fill="black" fill-rule="nonzero" stroke="none"/>').join('\n')+'\n</svg>';}
/* mm cetvelli onizleme: ust ve sol cetvel (1 / 5 / 10 mm), cizim gercek olcude; ekranda kutuya sigar. */
function cetvelSvg(paths,w,h){
 const P=Math.max(4,Math.min(10,Math.max(w,h)*.05)),fs=P*.36,adim=Math.max(w,h)>400?10:1,t=[];
 for(let x=0;x<=w+1e-6;x+=adim){const i=Math.round(x),uz=i%10===0?P*.6:i%5===0?P*.38:P*.2;t.push('<line x1="'+x+'" y1="'+(-uz)+'" x2="'+x+'" y2="0"/>');if(i%10===0&&i>0&&(w<250||i%50===0))t.push('<text x="'+x+'" y="'+(-P*.66)+'" text-anchor="middle">'+i+'</text>');}
 for(let y=0;y<=h+1e-6;y+=adim){const i=Math.round(y),uz=i%10===0?P*.6:i%5===0?P*.38:P*.2;t.push('<line x1="'+(-uz)+'" y1="'+y+'" x2="0" y2="'+y+'"/>');if(i%10===0&&i>0&&(h<250||i%50===0))t.push('<text x="'+(-P*.68)+'" y="'+(y+fs*.35)+'" text-anchor="end">'+i+'</text>');}
 return '<svg xmlns="http://www.w3.org/2000/svg" class="cetvelli" viewBox="'+(-P-fs)+' '+(-P-fs*.4)+' '+(w+P+fs+2)+' '+(h+P+fs*.4+2)+'" role="img" aria-label="'+w.toFixed(1)+' × '+h.toFixed(1)+' mm önizleme">'
  +'<rect x="0" y="0" width="'+w+'" height="'+h+'" fill="#fff" stroke="#cbd5e1" stroke-width="'+(P*.03)+'" stroke-dasharray="'+(P*.15)+'"/>'
  +'<g stroke="#64748b" stroke-width="'+(P*.035)+'">'+t.filter(x=>x[1]==='l').join('')+'</g><g fill="#475569" font-size="'+fs+'" font-family="sans-serif">'+t.filter(x=>x[1]==='t').join('')+'</g>'
  +paths.map(d=>'<path d="'+d+'" fill="#111" fill-rule="nonzero"/>').join('')+'</svg>';
}
function orientations(a,rotate,usable){const o=[];if(a.width<=usable+1e-6)o.push({w:a.width,h:a.height,rotated:false});if(rotate&&a.height<=usable+1e-6&&Math.abs(a.width-a.height)>1e-7)o.push({w:a.height,h:a.width,rotated:true});return o;}
/* Multi-start bottom-left rectangle nesting; clearance checked by padded boxes. */
function place(order,settings){
 const usable=settings.width-2*settings.margin,gap=settings.gap;let result=[],bottom=0;
 for(const a of order){let best=null;
  const os=orientations(a,settings.rotate,usable);if(!os.length)throw new Error(a.label+' — tasarım: '+a.width.toFixed(2)+' × '+a.height.toFixed(2)+' mm. Kullanılabilir folyo eni: '+usable.toFixed(2)+' mm (toplam '+settings.width+' mm, kenar payı '+settings.margin+' mm). '+(settings.rotate?'İki yönde de sığmıyor.':'90° döndürme kapalı.')+(a.legacy?' Bu iş eski ölçü kuralıyla kayıtlı; Düzenle bölümünden güncel şablonu uygulayın.':''));
  const ys=[...new Set([0,...result.map(p=>p.y+p.h+gap)])].sort((a,b)=>a-b);
  for(const o of os)for(const y of ys){
   if(best&&Math.max(bottom,y+o.h)>best.score[0]+1e-6)continue;
   const blocks=result.filter(p=>y<p.y+p.h+gap-1e-6&&y+o.h+gap>p.y+1e-6).sort((a,b)=>a.x-b.x);
   let x=0;for(const p of blocks){if(x+o.w+gap<=p.x+1e-6)break;if(x<p.x+p.w+gap-1e-6)x=p.x+p.w+gap;}
   if(x+o.w>usable+1e-6)continue;
   const score=[Math.max(bottom,y+o.h),y,x,o.rotated?1:0];
   if(!best||score.some((v,i)=>v<best.score[i]&&score.slice(0,i).every((v,j)=>Math.abs(v-best.score[j])<1e-6)))best={...o,x,y,a,score};
  }
  if(!best)throw new Error('Yerleşim oluşturulamadı.');result.push(best);bottom=Math.max(bottom,best.y+best.h);
 }
 return {placements:result,length:bottom+2*settings.margin};
}
function pack(items,s){
 if(!items.length)throw new Error('Kesim listesi boş.');if(items.length>500)throw new Error('Tek çıktı en fazla 500 parça olabilir. Listeyi bölerek kesin.');
 const orders=[items.slice().sort((a,b)=>b.width*b.height-a.width*a.height),items.slice().sort((a,b)=>Math.max(b.width,b.height)-Math.max(a.width,a.height)),items.slice().sort((a,b)=>Math.min(b.width,b.height)-Math.min(a.width,a.height))];
 let best=null;for(const order of orders){const r=place(order,s);if(!best||r.length<best.length)best=r;}
 return best;
}
async function batch(jobs,s,onProgress){
 scope.activate();const items=[],owned=[];
 try{
  const count=jobs.reduce((n,j)=>n+Number(j.quantity),0);if(count>500)throw new Error('En fazla 500 parça seçin.');
  for(let i=0;i<jobs.length;i++){const j=jobs[i];const g=await render(j.template_data,{name1:j.name1,name2:j.name2,date:j.date_text});owned.push(g.item);
   for(let k=0;k<Number(j.quantity);k++)items.push({...g,label:j.name1+' / '+j.template_title,id:j.id,legacy:j.template_data.model!==2});if(onProgress)onProgress(i+1,jobs.length);await new Promise(r=>setTimeout(r,0));
  }
  const r=pack(items,s);const paths=[];
  for(const p of r.placements){const copy=p.a.item.clone({insert:false});if(p.rotated)copy.rotate(90);normalize(copy);copy.translate(new scope.Point(p.x+s.margin,p.y+s.margin));paths.push(itemData(copy));copy.remove();}
  return {...r,svg:svg(paths,s.width,r.length),count:items.length,paths};
 }finally{owned.forEach(p=>p.remove());}
}
function safeSvg(raw){
 if(raw.length>4000000||/<!DOCTYPE|<!ENTITY/i.test(raw))throw new Error('SVG çok büyük veya desteklenmeyen içerik taşıyor.');
 const doc=new DOMParser().parseFromString(raw,'image/svg+xml');if(doc.querySelector('parsererror')||doc.documentElement.localName!=='svg')throw new Error('Geçerli bir SVG seçin.');
 const allowed=new Set(['svg','g','path','rect','circle','ellipse','polygon','polyline','line','text','tspan','title','desc']);
 const attrs=new Set(['xmlns','width','height','viewBox','x','y','dx','dy','d','points','cx','cy','r','rx','ry','x1','x2','y1','y2','transform','fill','fill-rule','stroke','stroke-width','font-family','font-size','font-weight','text-anchor','id']);
 for(const el of [doc.documentElement,...doc.documentElement.querySelectorAll('*')]){
  if(!allowed.has(el.localName))throw new Error('SVG içinde desteklenmeyen öğe: '+el.localName+'. Efekt, resim ve kırpma öğelerini kaldırıp yeniden kaydedin.');
  const style=el.getAttribute('style');if(style){for(const pair of style.split(';')){const [k,...vs]=pair.split(':');if(attrs.has(k.trim()))el.setAttribute(k.trim(),vs.join(':').trim());}}
  for(const a of [...el.attributes]){if(!attrs.has(a.name))el.removeAttribute(a.name);else if(/url\s*\(|javascript:|https?:|data:/i.test(a.value)&&a.name!=='xmlns')throw new Error('SVG dış kaynak içeremez.');}
 }
 return doc.documentElement;
}
function importSvg(raw,fontId,opt){opt=opt||{};let atlanan=0;
 scope.activate();const el=safeSvg(raw);const vb=(el.getAttribute('viewBox')||'').trim().split(/[ ,]+/).map(Number);
 let physical=el.getAttribute('width')||'';let factor=1;
 const m=physical.match(/^([\d.]+)(mm|cm|in|pt|px)?$/);if(m){const unit={mm:1,cm:10,in:25.4,pt:25.4/72,px:25.4/96};const mm=Number(m[1])*(unit[m[2]||'px']);factor=mm/(vb.length===4?vb[2]:Number(m[1]));}
 else factor=25.4/96;
 if(vb.length===4){el.setAttribute('width',vb[2]);el.setAttribute('height',vb[3]);}
 const imported=scope.project.importSVG(el,{insert:false,expandShapes:true,applyMatrix:true});const nodes=[];
 try{
  function walk(item){
   if(item instanceof scope.PointText){
    const b=item.bounds;nodes.push({id:crypto.randomUUID(),type:'text',text:item.content,font:String(fontId),size:Math.max(.1,item.fontSize*factor),x:b.center.x*factor,y:b.center.y*factor,rotation:item.rotation||0});
   }else if(item instanceof scope.Path||item instanceof scope.CompoundPath){
    const acik=(item instanceof scope.Path&&!item.closed)||(item instanceof scope.CompoundPath&&item.children.some(p=>!p.closed)),kontur=item.strokeColor&&item.strokeWidth>0&&!item.fillColor;
    if((acik||kontur)&&opt.atla){atlanan++;return;} // dosyadan sablon: kesilemeyen sekil atlanir, sayisi bildirilir
    if(acik)throw new Error('SVG açık çizgi içeriyor. Çizgileri önce kapalı şekle dönüştürün.');
    // Reject outlines that are strokes: converting a stroke requires geometry expansion.
    if(kontur)throw new Error('SVG yalnızca çizgi kalınlığı içeriyor. Çizgiyi yola dönüştürün.');
    const p=item.clone({insert:false});p.transform(item.parent?item.parent.globalMatrix:new scope.Matrix());p.scale(factor,new scope.Point(0,0));const b=p.bounds;
    if(b.width>1e-6&&b.height>1e-6){normalize(p);nodes.push({id:crypto.randomUUID(),type:'path',d:p.pathData,size:b.width,x:b.center.x,y:b.center.y,rotation:0});}p.remove();
   }else if(item.children)item.children.forEach(walk);
  }walk(imported);if(opt.atla){nodes.atlanan=atlanan;if(nodes.length>140)throw new Error('SVG en fazla 140 şekil içerebilir; süsleri birleştirip (Birleştir/Combine) yeniden kaydedin.');return nodes;}if(!nodes.length)throw new Error('SVG içinde kullanılabilir nesne yok.');if(nodes.length>150)throw new Error('SVG en fazla 150 nesne içerebilir.');return nodes;
 }finally{imported.remove();}
}
root.FolyoEngine={scope,compose,upgrade,entriesBounds,font,setFont,replace,nodeGeometry,render,itemData,svg,cetvelSvg,olcuUygula,pack,batch,importSvg,safeSvg,union,path};
})(typeof window!=='undefined'?window:globalThis);
