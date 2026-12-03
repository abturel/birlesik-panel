
/* ═══════════════════════════════════════════════
   SABITLER
═══════════════════════════════════════════════ */
const MM2PX  = 3.7795275591;
const SYMBOLS = ['&','♥','❤','∞','✦','★','◆','•','|','×','♡'];
const LAYOUT_DESC = {
  side_date:'<strong>Yan Yana:</strong> Gelin &amp; Damat — tarih küçük altta',
  stack_date:'<strong>Alt Alta:</strong> Gelin / Damat / Tarih — grup ölçekleme',
  single:'Tek isim, tek satır'
};


const API="";
const FONT_API="";
const FONTS_BASE_URL="";

/* ═══════════════════════════════════════════════
   STATE
═══════════════════════════════════════════════ */
let products      = [];
let selectedProds = new Set();
let filterType    = 'all';
let generatedData = [];
let svgStore      = new Map(); // uid → {svg, wMm, hMm, baseName}
let combinedCutLayout = null; // tek parça kesim planı
let _saveTimer    = null;

// Font deposu: name → { otFont, cssName, sizeKB }
let loadedFonts = {};

const URL_GELIN="";
const URL_DAMAT="";
const URL_TARIH="";
const URL_URUN="";
const URL_SNO="";
const URL_URETIM_SABLONLAR=""; // "buket,cam,kurdele" formatında

/* ═══════════════════════════════════════════════
   FONT YÖNETİMİ — SUNUCU TABANLI (kalıcı)
═══════════════════════════════════════════════ */

// Bir font dosyasını URL'den yükleyip tarayıcıya ve loadedFonts'a ekle
async function loadFontFromUrl(name, url, sizeKB, dosyaAdi){
  try{
    const res  = await fetch(url);
    const buf  = await res.arrayBuffer();
    const font = opentype.parse(buf);
    const blob = new Blob([buf], {type:'font/truetype'});
    const burl = URL.createObjectURL(blob);
    const ff   = new FontFace(name, `url(${burl})`);
    await ff.load();
    document.fonts.add(ff);
    loadedFonts[name] = { otFont: font, cssName: name, sizeKB: sizeKB||0, dosyaAdi: dosyaAdi||'' };
    return true;
  }catch(e){
    console.warn('Font yüklenemedi:', name, e.message);
    return false;
  }
}

// Sunucudaki fontları çek ve tarayıcıya yükle
async function loadFontsFromServer(){
  setInd('Fontlar yükleniyor...');
  try{
    const res  = await fetch(FONT_API);
    const list = await res.json();
    if(!Array.isArray(list) || !list.length){
      setInd(''); renderLoadedFonts(); populateFontSelects(); return;
    }
    let loaded = 0;
    for(const f of list){
      const fontUrl = FONTS_BASE_URL + encodeURIComponent(f.dosya_adi);
      const ok = await loadFontFromUrl(f.font_adi, fontUrl, f.boyut_kb, f.dosya_adi);
      if(ok) loaded++;
    }
    setInd(`✓ ${loaded} font yüklendi`);
    setTimeout(()=>setInd(''), 2000);
  }catch(e){
    console.warn('Font listesi alınamadı:', e.message);
    setInd('⚠ Font listesi alınamadı');
  }
  renderLoadedFonts();
  populateFontSelects();
}

function handleFontDrop(e){
  e.preventDefault();
  document.getElementById('fontDropZone').classList.remove('drag');
  handleFontFiles(e.dataTransfer.files);
}

async function handleFontFiles(files){
  for(const file of files){
    if(!file.name.match(/\.(ttf|otf)$/i)){ showToast(file.name+' desteklenmiyor'); continue; }
    try{
      // 1. opentype.js ile parse et, font adını al
      const buf  = await file.arrayBuffer();
      const font = opentype.parse(buf);
      const name = font.names.fullName?.en
                || font.names.postScriptName?.en
                || file.name.replace(/\.[^.]+$/,'');

      // 2. Tarayıcıya yükle (anında önizleme)
      const blob = new Blob([buf],{type:'font/truetype'});
      const burl = URL.createObjectURL(blob);
      const ff   = new FontFace(name,`url(${burl})`);
      await ff.load();
      document.fonts.add(ff);
      loadedFonts[name] = { otFont: font, cssName: name, sizeKB: Math.round(file.size/1024), dosyaAdi: file.name };

      // 3. Sunucuya yükle (kalıcı)
      const fd = new FormData();
      fd.append('font', file, file.name);
      fd.append('font_adi', name);
      const r = await fetch(FONT_API, {method:'POST', body:fd});
      const d = await r.json();
      if(d.ok) showToast(`✓ "${name}" kaydedildi`);
      else showToast(`"${name}" yüklendi ama sunucuya kaydedilemedi: ${d.hata||'?'}`);

    }catch(err){ showToast('Hata: '+err.message); }
  }
  renderLoadedFonts();
  populateFontSelects();
  livePreview();
}

function renderLoadedFonts(){
  const box  = document.getElementById('loadedFontsList');
  const keys = Object.keys(loadedFonts);
  if(!keys.length){
    box.innerHTML='<div style="color:var(--t3);font-size:13px;padding:.5rem">Henüz font yüklenmedi</div>';
    return;
  }
  box.innerHTML = keys.map(name=>`
    <div class="font-item">
      <div class="fn">${name}</div>
      <div class="fs" style="font-family:'${name}',serif">${name}</div>
      <div class="fk">${loadedFonts[name].sizeKB} KB</div>
      <button class="icon-btn" onclick="removeFont('${name}')" title="Sil">✕</button>
    </div>`).join('');
  const ts = document.getElementById('test-font-sel');
  if(ts) ts.innerHTML = keys.map(n=>`<option value="${n}">${n}</option>`).join('');
}

async function removeFont(name){
  const dosyaAdi = loadedFonts[name]?.dosyaAdi || '';
  delete loadedFonts[name];
  renderLoadedFonts();
  populateFontSelects();
  if(dosyaAdi){
    try{
      await fetch(FONT_API+'?dosya_adi='+encodeURIComponent(dosyaAdi), {method:'DELETE'});
    }catch(e){}
  }
  showToast(`"${name}" silindi`);
}

function testFont(){
  const name = document.getElementById('test-font-sel').value;
  document.getElementById('font-test-area').style.fontFamily=`'${name}',serif`;
}

function populateFontSelects(){
  const keys = Object.keys(loadedFonts);
  const sys  = '(Sistem Fontu — path üretilmez)';
  const opts = [...keys, sys];
  ['f-font-name','f-font-date','f-font-sym','f-pfont-name'].forEach(id=>{
    const el=document.getElementById(id); if(!el) return;
    const cur=el.value;
    el.innerHTML=opts.map(n=>`<option value="${n}">${n}</option>`).join('');
    if(opts.includes(cur)) el.value=cur;
    else if(keys.length) el.value=keys[0]; // ilk fontu seç
  });
}

function updateFontPreview(which){
  const map={
    name:['f-font-name','fp-name','Tuğçe & Oğuz'],
    date:['f-font-date','fp-date','30.05.2026'],
    sym: ['f-font-sym','fp-sym','& ♥ ∞']
  };
  const m=map[which]; if(!m) return;
  const font=document.getElementById(m[0])?.value||'serif';
  const el=document.getElementById(m[1]);
  if(el){ el.style.fontFamily=`'${font}',serif`; el.textContent=m[2]; }
}

function fontLoaded(name){ return !!loadedFonts[name]; }
function getOtFont(name){ return loadedFonts[name]?.otFont||null; }

/* ═══════════════════════════════════════════════
   CANVAS ÖLÇÜM (fallback)
═══════════════════════════════════════════════ */
const _cv=document.createElement('canvas');
const _cx=_cv.getContext('2d');

/* ═══════════════════════════════════════════════
   METİN ÖLÇÜMÜ
   Script/italic fontlarda bounding box kullanır
   (advance width yetmez, glyphlar dışa taşar)
═══════════════════════════════════════════════ */
function measureMm(text, fsMm, fontName, lspMm=0){
  const otFont = getOtFont(fontName);
  const fsPx   = fsMm * MM2PX;
  const lspPx  = lspMm * MM2PX;

  if(otFont){
    const scale  = fsPx / otFont.unitsPerEm;
    const glyphs = otFont.stringToGlyphs(text);

    // advance width toplamı
    let advW = 0;
    glyphs.forEach((g,i)=>{
      advW += (g.advanceWidth||0)*scale;
      if(i < glyphs.length-1) advW += lspPx;
    });

    // bounding box: script fontlarda son harf dışarı taşabilir
    // son glyphın xMax'ını da kontrol et
    let bbMax = advW;
    try{
      // tüm metnin path bbox'ı
      const path = otFont.getPath(text, 0, 0, fsPx);
      const bb   = path.getBoundingBox();
      if(bb && bb.x2 > bbMax) bbMax = bb.x2;
      // taşma payı için biraz daha ekle (%3)
      bbMax = bbMax * 1.03;
    }catch(e){ /* bbox desteklenmiyor, advW kullan */ }

    return Math.max(advW, bbMax) / MM2PX;
  }

  // canvas fallback
  _cx.font = `${fsPx}px "${fontName}",serif`;
  const w   = _cx.measureText(text).width + lspPx*Math.max(text.length-1,0);
  return w / MM2PX;
}

/* ═══════════════════════════════════════════════
   FONT SIZE FIT
   maxFs sadece üst limit — eğer hedef ölçü büyükse
   maxFs'i aşabilir (maxFsHard=true ise geçmez)
═══════════════════════════════════════════════ */
function fitFs(text, targetWmm, maxFs, minFs, fontName, lsp=0, respectMax=false){
  // Önce maxFs ile sığıyor mu bak
  if(respectMax && measureMm(text, maxFs, fontName, lsp) <= targetWmm) return maxFs;
  if(respectMax){
    // maxFs'te sığmıyor, küçült
    let fs = maxFs;
    while(fs > minFs){ if(measureMm(text,fs,fontName,lsp)<=targetWmm) return fs; fs-=0.2; }
    return minFs;
  }
  // respectMax=false: hedef ölçüye tam sığdır (büyüyebilir)
  // Binary search: hedef genişliğe en yakın fs'i bul
  let lo = minFs, hi = Math.max(maxFs, targetWmm * 2); // üst limit genişletilebilir
  let best = minFs;
  for(let i=0;i<60;i++){
    const mid = (lo+hi)/2;
    const w   = measureMm(text, mid, fontName, lsp);
    if(w <= targetWmm){ best=mid; lo=mid; }
    else hi=mid;
    if(hi-lo < 0.02) break;
  }
  return best;
}

// Grup ölçekleme: uzun isim hedefi belirler, kısa isim aynı fs'de kalır
function groupFs(nameA, nameB, targetWmm, maxFs, minFs, fontName, lsp=0){
  const wA = measureMm(nameA, maxFs, fontName, lsp);
  const wB = measureMm(nameB, maxFs, fontName, lsp);
  const longer = wA >= wB ? nameA : nameB;
  return fitFs(longer, targetWmm, maxFs, minFs, fontName, lsp, false);
}

/* ═══════════════════════════════════════════════
   OPENTYPE → PATH
═══════════════════════════════════════════════ */
function otTextToPathData(text, xStartMm, baselineYMm, fsMm, fontName, lspMm=0){
  const otFont = getOtFont(fontName);
  if(!otFont) return {d:null, isPath:false, bbX1:0, bbX2:0, bbY1:0, bbY2:0};
  const fsPx  = fsMm  * MM2PX;
  const xPx   = xStartMm   * MM2PX;
  const yPx   = baselineYMm * MM2PX;
  const lspEm = lspMm > 0 ? (lspMm * MM2PX) / fsPx : 0;
  const path  = otFont.getPath(text, xPx, yPx, fsPx, {letterSpacing: lspEm});
  const d     = path.toPathData(3);
  let bb = {x1:xPx, y1:yPx-fsPx, x2:xPx+fsPx*text.length, y2:yPx};
  try{ const b=path.getBoundingBox(); if(b && isFinite(b.x1)) bb=b; }catch(e){}
  return {d: d||'', isPath:true, bbX1:bb.x1, bbX2:bb.x2, bbY1:bb.y1, bbY2:bb.y2};
}

/* ═══════════════════════════════════════════════
   SVG BUILDER — viewBox path gerçek bbox'ına göre
═══════════════════════════════════════════════ */
function makeSVG(wMm, hMm, elements, allPaths, pathBBoxes){
  // Eğer path bboxları varsa, gerçek içerik alanını hesapla
  let vx=0, vy=0, vw=wMm*MM2PX, vh=hMm*MM2PX;
  if(pathBBoxes && pathBBoxes.length){
    const x1 = Math.min(...pathBBoxes.map(b=>b.x1));
    const y1 = Math.min(...pathBBoxes.map(b=>b.y1));
    const x2 = Math.max(...pathBBoxes.map(b=>b.x2));
    const y2 = Math.max(...pathBBoxes.map(b=>b.y2));
    // Gerçek içerik boyutu
    const pad = 2; // px padding
    vx = x1 - pad;
    vy = y1 - pad;
    vw = (x2 - x1) + pad*2;
    vh = (y2 - y1) + pad*2;
    // mm cinsinden gerçek boyutlar
    wMm = vw / MM2PX;
    hMm = vh / MM2PX;
  }
  const comment = allPaths
    ? '<!-- KESIM HAZIR: tum elemanlar path/curve -->'
    : '<!-- UYARI: font yuklenmedi, text olarak kaldi -->';
  return {
    svg: `<svg xmlns="http://www.w3.org/2000/svg" `
      +`width="${wMm.toFixed(3)}mm" height="${hMm.toFixed(3)}mm" `
      +`viewBox="${vx.toFixed(2)} ${vy.toFixed(2)} ${vw.toFixed(2)} ${vh.toFixed(2)}">\n`
      +`${comment}\n`
      +elements.join('\n')
      +`\n</svg>`,
    wMm,
    hMm
  };
}

// Tek eleman üret (path veya text fallback)
function makeEl(text, xStartMm, baselineYMm, fsMm, fontName, fill, lspMm=0){
  const r = otTextToPathData(text, xStartMm, baselineYMm, fsMm, fontName, lspMm);
  if(r.isPath && r.d){
    return {
      el:`<path d="${r.d}" fill="${fill}"/>`,
      isPath:true,
      bb:{x1:r.bbX1, y1:r.bbY1, x2:r.bbX2, y2:r.bbY2}
    };
  }
  // fallback <text>
  const xPx=(xStartMm*MM2PX).toFixed(2);
  const yPx=(baselineYMm*MM2PX).toFixed(2);
  const fsPx=(fsMm*MM2PX).toFixed(2);
  const lsPx=(lspMm*MM2PX).toFixed(2);
  const esc=text.replace(/&/g,'&amp;').replace(/</g,'&lt;');
  return {
    el:`<text x="${xPx}" y="${yPx}" font-size="${fsPx}" font-family="${fontName},serif" fill="${fill}"${parseFloat(lsPx)?` letter-spacing="${lsPx}"`:''}>${esc}</text>`,
    isPath:false,
    bb:null
  };
}

/* ═══════════════════════════════════════════════
   ANA SVG ÜRETİM FONKSİYONU
═══════════════════════════════════════════════ */
function generateSVG(prod, names){
  const {gelin, damat, tarih} = names;
  const layout    = prod.layout    || 'side_date';
  const fontN     = prod.fontName  || '(Sistem Fontu — path üretilmez)';
  const fontD     = prod.fontDate  || '(Sistem Fontu — path üretilmez)';
  const fontS     = prod.fontSym   || '(Sistem Fontu — path üretilmez)';
  const maxFs     = prod.maxFs     || 14;
  const minFs     = prod.minFs     || 4;
  const lsp       = prod.letterSp  || 0;
  const symRatio  = (prod.symRatio || 60)/100;
  const dateRatio = (prod.dateRatio|| 55)/100;
  const symGap    = prod.symGap    || 2;
  const dateGap   = prod.dateGap   || 2;
  const stackGap  = prod.stackGap  || 2;
  const dateAlign = prod.dateAlign || 'center';
  const stackAlign= prod.stackAlign|| 'center';
  const symbol    = prod.symbol    || '&';
  const sizeMode  = prod.sizeMode  || 'w';
  const sizeVal   = prod.sizeVal   || 80;
  // Toggle'lar — eski şablonlarda undefined gelirse true kabul et
  const symbolEnabled = prod.symbolEnabled !== false;
  const dateEnabled   = prod.dateEnabled   !== false;

  let elements = [];
  let bboxes   = [];
  let allPaths = true;
  let wMm, hMm;

  function addEl(text, xStartMm, baselineYMm, fsMm, fontName, fill, lspMm=0){
    const r = makeEl(text, xStartMm, baselineYMm, fsMm, fontName, fill, lspMm);
    if(!r.isPath) allPaths = false;
    elements.push(r.el);
    if(r.bb) bboxes.push(r.bb);
  }

  if(layout === 'side_date'){
    const hasBoth = !!(gelin && damat);
    const nameA   = gelin||'İsim', nameB = damat||'';

    // ── DOĞRU ÖLÇÜ MANTIĞI ──
    // Hedef: toplam satır genişliği = sizeVal (mm)
    // Sembol genişliği orana göre sabit tutulur,
    // kalan alan isimler arasında paylaşılır.
    // Grup ölçekleme: uzun isim hedefi belirler, kısa isim aynı fs'de kalır.

    const useSymbol = hasBoth && symbolEnabled;
    const useTarih  = dateEnabled && !!tarih;

    let fs;
    if(hasBoth){
      const hiLimit = Math.max(maxFs, sizeVal * 1.5);
      let lo = minFs, hi = hiLimit, best = minFs;
      for(let i=0;i<60;i++){
        const mid   = (lo+hi)/2;
        const gWm   = measureMm(gelin, mid, fontN, lsp);
        const dWm   = measureMm(damat, mid, fontN, lsp);
        const symWm = useSymbol ? measureMm(symbol, mid*symRatio, fontS) : 0;
        const gapW  = useSymbol ? symGap*2+symWm : symGap;
        const total = gWm + gapW + dWm;
        if(total <= sizeVal){ best=mid; lo=mid; }
        else hi=mid;
        if(hi-lo < 0.02) break;
      }
      fs = best;
    } else {
      fs = fitFs(nameA||nameB, sizeVal, maxFs, minFs, fontN, lsp, false);
    }

    const symFs = fs * symRatio;
    const gW    = gelin ? measureMm(gelin,  fs, fontN, lsp) : 0;
    const dW    = damat ? measureMm(damat,  fs, fontN, lsp) : 0;
    const symW  = useSymbol ? measureMm(symbol, symFs, fontS) : 0;
    const rowW  = hasBoth
      ? gW + (useSymbol ? symGap+symW+symGap : symGap) + dW
      : gW||dW;

    const lineH  = fs * 1.15;
    const dfs    = fs * dateRatio;
    const dlineH = dfs * 1.15;

    wMm = rowW;
    hMm = lineH + (useTarih ? dateGap + dlineH : 0);

    const namesBase = lineH * 0.78;

    if(hasBoth){
      let x = 0;
      addEl(gelin, x, namesBase, fs, fontN, '#000000', lsp);
      x += gW;
      if(useSymbol){
        x += symGap;
        addEl(symbol, x, namesBase + fs*0.05, symFs, fontS, '#444444');
        x += symW + symGap;
      } else {
        x += symGap;
      }
      addEl(damat, x, namesBase, fs, fontN, '#000000', lsp);
    } else {
      addEl(nameA||nameB, 0, namesBase, fs, fontN, '#000000', lsp);
    }

    if(useTarih){
      const tW = measureMm(tarih, dfs, fontD);
      const dx = dateAlign==='center' ? (wMm-tW)/2
               : dateAlign==='right'  ? (wMm-tW) : 0;
      addEl(tarih, dx, lineH + dateGap + dlineH*0.78, dfs, fontD, '#555555');
    }

  } else if(layout === 'stack_date'){
    const hasB  = !!damat;
    const nameA = gelin||'İsim', nameB = damat||'';

    // sizeMode='w': yazının en geniş satırı = sizeVal
    // sizeMode='h': toplam yükseklik = sizeVal (fs'i buna göre bul)
    let fs;
    if(sizeMode==='h'){
      // Toplam yükseklik = lineH + (hasB?stackGap+lineH:0) + (tarih?dateGap+dlineH:0)
      // = fs*1.15*(1+hasB) + dateRatio*fs*1.15*(tarih?1:0) + gaps
      // fs için yaklaşık çözüm:
      const lines = 1 + (hasB?1:0) + (tarih?dateRatio:0);
      const gaps  = (hasB?stackGap:0) + (tarih?dateGap:0);
      fs = Math.min(maxFs, Math.max(minFs, (sizeVal - gaps) / (lines * 1.15)));
    } else {
      // sizeMode='w': en uzun isim satırı = sizeVal
      if(hasB) fs = groupFs(nameA, nameB, sizeVal, maxFs, minFs, fontN, lsp);
      else     fs = fitFs(nameA, sizeVal, maxFs, minFs, fontN, lsp);
    }

    const useTarihS  = dateEnabled && !!tarih;
    const useSymbolS = hasB && symbolEnabled;

    const symFs  = fs * symRatio;
    const wA     = measureMm(nameA, fs, fontN, lsp);
    const wB     = hasB ? measureMm(nameB, fs, fontN, lsp) : 0;
    const symWS  = useSymbolS ? measureMm(symbol, symFs, fontS) : 0;
    const symLineH = useSymbolS ? symFs * 1.1 : 0;
    const dfs    = fs * dateRatio;
    const wD     = useTarihS ? measureMm(tarih, dfs, fontD) : 0;
    const lineH  = fs * 1.15;
    const dlineH = dfs * 1.15;

    // Genişlik: en geniş satır (isimler + sembol da dahil)
    wMm = Math.max(wA, wB, symWS, wD);
    hMm = lineH
      + (useSymbolS ? stackGap + symLineH : 0)
      + (hasB ? (useSymbolS ? stackGap : stackGap) + lineH : 0)
      + (useTarihS ? dateGap + dlineH : 0);

    const aX = (w) => stackAlign==='center' ? (wMm-w)/2
                    : stackAlign==='right'  ? (wMm-w) : 0;

    let curBase = lineH * 0.78;
    addEl(nameA, aX(wA), curBase, fs, fontN, '#000000', lsp);

    if(useSymbolS){
      // Sembol isimler arasında ortalı
      curBase += lineH * 0.22 + stackGap + symLineH * 0.72;
      addEl(symbol, aX(symWS), curBase, symFs, fontS, '#444444');
    }

    if(hasB){
      curBase += (useSymbolS ? symLineH * 0.28 : lineH * 0.22) + stackGap + lineH * 0.78;
      addEl(nameB, aX(wB), curBase, fs, fontN, '#000000', lsp);
    }

    if(useTarihS){
      const daX = dateAlign==='center' ? (wMm-wD)/2
                : dateAlign==='right'  ? (wMm-wD) : 0;
      curBase += lineH * 0.22 + dateGap + dlineH * 0.78;
      addEl(tarih, daX, curBase, dfs, fontD, '#555555');
    }

  } else { // single
    const text  = gelin||damat||'İsim';
    const fs    = fitFs(text, sizeVal, maxFs, minFs, fontN, lsp, false);
    const w     = measureMm(text, fs, fontN, lsp);
    const dfs   = fs * dateRatio;
    const wD    = tarih ? measureMm(tarih,dfs,fontD) : 0;
    const lineH = fs*1.15, dlineH=dfs*1.15;

    wMm = Math.max(w, wD);
    hMm = lineH + (tarih ? dateGap+dlineH : 0);

    addEl(text, 0, lineH*0.78, fs, fontN, '#000000', lsp);
    if(dateEnabled && tarih){
      const dx = dateAlign==='center'?(wMm-wD)/2:dateAlign==='right'?(wMm-wD):0;
      addEl(tarih, dx, lineH + dateGap + dlineH*0.78, dfs, fontD, '#555555');
    }
  }

  // makeSVG: path bboxları varsa viewBox'ı gerçek içeriğe göre ayarla (taşmayı önler)
  const built = makeSVG(wMm, hMm, elements, allPaths, bboxes.length ? bboxes : null);
  return {svg: built.svg, wMm: built.wMm, hMm: built.hMm, allPaths};
}

/* ═══════════════════════════════════════════════
   PNG ÜRETİMİ (baskı etiketleri)
═══════════════════════════════════════════════ */
function generatePNG(prod, names){
  const dpi=prod.dpi||300, scale=dpi/25.4;
  const w=Math.round(prod.pw*scale), h=Math.round(prod.ph*scale);
  const canvas=document.createElement('canvas');
  canvas.width=w;canvas.height=h;
  const ctx=canvas.getContext('2d');
  ctx.fillStyle='#fff';ctx.fillRect(0,0,w,h);
  ctx.strokeStyle='#d4af60';ctx.lineWidth=scale*0.8;
  ctx.strokeRect(scale*2,scale*2,w-scale*4,h-scale*4);
  const font=prod.pfontName||'serif';
  let nameFs=(prod.pmaxFs||10)*scale, minFs=(prod.pminFs||4)*scale;
  const fullName=names.gelin&&names.damat?`${names.gelin} & ${names.damat}`:names.gelin||names.damat||'İsim';
  const maxW=prod.pw*scale*0.85;
  while(nameFs>minFs){ctx.font=`500 ${nameFs}px "${font}",serif`;if(ctx.measureText(fullName).width<maxW) break;nameFs-=0.5;}
  ctx.font=`500 ${nameFs}px "${font}",serif`;
  ctx.fillStyle='#1a1a1a';ctx.textAlign='center';ctx.textBaseline='middle';
  ctx.fillText(fullName,w/2,prod.nameY*scale);
  if(names.tarih){ctx.font=`400 ${nameFs*0.65}px "${font}",serif`;ctx.fillStyle='#888';ctx.fillText(names.tarih,w/2,prod.dateY*scale);}
  return canvas.toDataURL('image/png');
}

/* ═══════════════════════════════════════════════
   ÜRÜN GRID
═══════════════════════════════════════════════ */
function renderProducts(){
  const grid=document.getElementById('productsGrid');
  const active=products.filter(p=>p.active);
  grid.innerHTML='';
  if(!active.length){grid.innerHTML='<div style="color:var(--t3);font-size:12px;padding:.5rem">Aktif ürün yok</div>';return;}
  active.forEach(p=>{
    const d=document.createElement('div');
    d.className='product-card'+(selectedProds.has(p.id)?' selected':'');
    d.innerHTML=`<span class="p-icon">${p.icon}</span><div class="p-name">${p.name}</div><div class="p-type">${p.type==='kesim'?'SVG/DXF Kesim':'PNG Baskı'}</div><div class="p-check"></div>`;
    d.onclick=()=>toggleProduct(p.id);
    grid.appendChild(d);
  });
  const c=selectedProds.size;
  document.getElementById('sel-count').textContent=c?`(${c} seçili)`:'';
  checkFontWarn();
}

function toggleProduct(id){
  selectedProds.has(id)?selectedProds.delete(id):selectedProds.add(id);
  renderProducts();
}

function checkFontWarn(){
  const w=document.getElementById('font-warn');
  if(!w) return;
  let needFont=false;
  selectedProds.forEach(id=>{
    const p=products.find(x=>x.id===id);
    if(p&&p.type==='kesim'){
      if(!fontLoaded(p.fontName)||!fontLoaded(p.fontDate)) needFont=true;
    }
  });
  w.style.display=needFont?'block':'none';
}

/* ═══════════════════════════════════════════════
   GENERATE ALL
═══════════════════════════════════════════════ */
function generateAll(){
  if(!selectedProds.size){showToast('Önce ürün seçin');return;}
  const names=getNames();
  if(!names.gelin&&!names.damat){showToast('En az bir isim girin');return;}

  const area=document.getElementById('outputArea');
  area.innerHTML='';
  generatedData=[];

  selectedProds.forEach(id=>{
    const prod=products.find(p=>p.id===id);
    if(!prod) return;
    const safeName=(names.gelin||'')+(names.damat?'_'+names.damat:'');
    const baseName=`${prod.name.replace(/\s+/g,'_')}_${safeName}`;

    const item=document.createElement('div');
    item.className='output-item';

    if(prod.type==='kesim'){
      const {svg,wMm,hMm,allPaths}=generateSVG(prod,names);
      generatedData.push({name:baseName, svgStr:svg, wMm, hMm, allPaths, prodId:id});

      const pathBadge=allPaths
        ?'<span class="path-status ok">✓ Path — Kesime Hazır</span>'
        :'<span class="path-status warn">⚠ Font eksik — text olarak</span>';

      const previewSvg=svg.replace('<svg ','<svg style="background:#fff;display:block" ');
      const uid = 'out_'+Date.now()+'_'+Math.random().toString(36).slice(2);

      item.innerHTML=`
        <div class="output-header">
          <span class="output-label">${prod.icon} ${prod.name} &nbsp; ${pathBadge}</span>
          <div style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:center">
            <span class="badge badge-svg">SVG</span>
            <span class="badge" style="background:var(--bg);color:var(--t2)">${wMm.toFixed(1)} × ${hMm.toFixed(1)} mm</span>
          </div>
        </div>
        <div class="output-preview" id="prev_${uid}">${previewSvg}</div>
        <div class="output-footer" style="flex-wrap:wrap;gap:.5rem">
          <button class="btn btn-secondary btn-sm" onclick="downloadFormat('${uid}','svg')">⬇ SVG</button>
          <button class="btn btn-secondary btn-sm" onclick="downloadFormat('${uid}','dxf')">⬇ DXF</button>
          <button class="btn btn-secondary btn-sm" onclick="downloadFormat('${uid}','png')">⬇ PNG</button>
          ${allPaths?`<button class="btn btn-sm" style="background:var(--grnd);color:var(--grn);border:1px solid var(--grnb)" onclick="unionAndRefresh('${uid}')">⊕ Kontur & Birleştir</button>`:''}
          <span class="hint">${wMm.toFixed(2)} × ${hMm.toFixed(2)} mm</span>
        </div>`;

      // SVG'yi JS Map'te sakla (dataset büyük string'leri kesiyor)
      svgStore.set(uid, {svg, wMm, hMm, baseName});
      item.id = uid;

    } else {
      const pngUrl=generatePNG(prod,names);
      item.innerHTML=`
        <div class="output-header">
          <span class="output-label">${prod.icon} ${prod.name}</span>
          <span class="badge badge-png">PNG · ${prod.dpi} DPI</span>
        </div>
        <div class="output-preview"><img src="${pngUrl}" style="max-width:200px;border-radius:6px;border:1px solid var(--b1)"></div>
        <div class="output-footer">
          <a href="${pngUrl}" download="${baseName}.png" style="text-decoration:none"><button class="btn btn-secondary btn-sm">PNG İndir</button></a>
          <span class="hint">${prod.pw}×${prod.ph} mm · ${prod.dpi} DPI</span>
        </div>`;
    }
    area.appendChild(item);
  });

  const kb=document.getElementById('kaydet-btn');
  if(kb) kb.style.display='inline-flex';
  const cb=document.getElementById('combine-btn');
  if(cb) cb.style.display=generatedData.length?'inline-flex':'none';
  const combinedArea=document.getElementById('combinedOutputArea');
  if(combinedArea) combinedArea.innerHTML='';
  combinedCutLayout=null;
  showToast(`${selectedProds.size} ürün üretildi`);
}

/* ═══════════════════════════════════════════════
   TEK PARÇA KESİM PLANI — 135 MM SABİT GENİŞLİK
═══════════════════════════════════════════════ */
function combineLayout(items, options={}){
  const sheetWidthMm = Number(options.sheetWidthMm ?? 135);
  const gapMm        = Number(options.gapMm ?? 5);
  const marginMm     = Number(options.marginMm ?? 3);
  const allowRotate  = options.allowRotate !== false;
  const usableW      = sheetWidthMm - marginMm * 2;

  if(!Array.isArray(items) || !items.length) throw new Error('Yerleştirilecek SVG bulunamadı.');
  if(usableW <= 0) throw new Error('Kenar boşluğu kesim genişliğinden büyük olamaz.');

  const prepared = items.map((it, idx)=>{
    const w = Number(it.wMm), h = Number(it.hMm);
    if(!Number.isFinite(w) || !Number.isFinite(h) || w <= 0 || h <= 0){
      throw new Error(`${it.name || 'Ürün'} ölçüsü okunamadı.`);
    }
    const can0 = w <= usableW;
    const can90 = allowRotate && h <= usableW;
    if(!can0 && !can90){
      throw new Error(`${it.name || 'Ürün'} 135 mm alana sığmıyor. Ölçü: ${w.toFixed(1)} × ${h.toFixed(1)} mm`);
    }
    return {...it, _idx:idx, _area:w*h, _maxSide:Math.max(w,h)};
  }).sort((a,b)=>(b._maxSide-a._maxSide) || (b._area-a._area));

  const rows = [];
  function orientations(it){
    const arr=[{rot:0,w:Number(it.wMm),h:Number(it.hMm)}];
    if(allowRotate && Math.abs(Number(it.wMm)-Number(it.hMm))>0.001){
      arr.push({rot:90,w:Number(it.hMm),h:Number(it.wMm)});
    }
    return arr.filter(o=>o.w <= usableW + 0.0001);
  }

  for(const it of prepared){
    let best=null;
    for(const row of rows){
      for(const o of orientations(it)){
        const needW=(row.items.length?gapMm:0)+o.w;
        if(row.usedW + needW > usableW + 0.0001) continue;
        const newH=Math.max(row.h,o.h);
        const heightPenalty=newH-row.h;
        const remaining=usableW-(row.usedW+needW);
        const score=heightPenalty*10000+remaining;
        if(!best || score<best.score) best={row,o,needW,newH,score};
      }
    }
    if(best){
      best.row.items.push({it,...best.o});
      best.row.usedW += best.needW;
      best.row.h = best.newH;
    }else{
      const o=orientations(it).sort((a,b)=>(usableW-a.w)-(usableW-b.w) || a.h-b.h)[0];
      rows.push({items:[{it,...o}], usedW:o.w, h:o.h});
    }
  }

  let y=marginMm;
  const placements=[];
  for(const row of rows){
    let x=marginMm;
    for(const p of row.items){
      placements.push({item:p.it,x,y,rot:p.rot,placedW:p.w,placedH:p.h,originalW:Number(p.it.wMm),originalH:Number(p.it.hMm)});
      x += p.w + gapMm;
    }
    y += row.h + gapMm;
  }

  const usedHeightMm = rows.length ? (y - gapMm + marginMm) : marginMm*2;
  const usedPartsArea = items.reduce((sum,it)=>sum + Number(it.wMm)*Number(it.hMm), 0);
  const sheetArea = sheetWidthMm * usedHeightMm;
  const wastePercent = sheetArea>0 ? Math.max(0, ((sheetArea-usedPartsArea)/sheetArea)*100) : 0;

  const svgParts = placements.map((p,i)=>{
    const inner=extractSvgInner(p.item.svgStr);
    const vb=getSvgViewBox(p.item.svgStr,p.item.wMm,p.item.hMm);
    const safeName=escapeXml(p.item.name || `parca-${i+1}`);
    const nested=`<svg x="0" y="0" width="${p.originalW.toFixed(3)}mm" height="${p.originalH.toFixed(3)}mm" viewBox="${vb.x} ${vb.y} ${vb.w} ${vb.h}">${inner}</svg>`;
    const transform = p.rot===90
      ? `translate(${p.x.toFixed(3)},${p.y.toFixed(3)}) rotate(90) translate(0,${(-p.originalH).toFixed(3)})`
      : `translate(${p.x.toFixed(3)},${p.y.toFixed(3)})`;
    return `  <g id="cut_${i+1}" data-name="${safeName}" data-rotate="${p.rot}" transform="${transform}">
    ${nested}
  </g>`;
  });

  const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${sheetWidthMm.toFixed(3)}mm" height="${usedHeightMm.toFixed(3)}mm" viewBox="0 0 ${sheetWidthMm.toFixed(3)} ${usedHeightMm.toFixed(3)}">
`
    + `<!-- TEK PARCA KESIM: genislik ${sheetWidthMm}mm, bosluk ${gapMm}mm, kenar ${marginMm}mm -->
`
    + svgParts.join('\\n')
    + `
</svg>`;

  return {svg, placements, rows, usedHeightMm, usedPartsArea, sheetArea, wastePercent, sheetWidthMm, gapMm, marginMm};
}

function extractSvgInner(svgStr){
  if(!svgStr) return '';
  const doc = new DOMParser().parseFromString(svgStr, 'image/svg+xml');
  const svg = doc.documentElement;
  if(!svg || svg.nodeName.toLowerCase() !== 'svg') return svgStr;
  return Array.from(svg.childNodes)
    .filter(n=>n.nodeType!==8)
    .map(n=>new XMLSerializer().serializeToString(n))
    .join('\\n');
}

function escapeXml(str){
  return String(str).replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

function createCombinedCutLayout(){
  if(!generatedData.length){ showToast('Önce Dosyaları Üret butonuna basın'); return; }
  let layout;
  try{
    layout = combineLayout(generatedData, {sheetWidthMm:135, gapMm:5, marginMm:3, allowRotate:true});
  }catch(e){
    showToast('Tek parça kesim oluşturulamadı: '+e.message);
    return;
  }
  combinedCutLayout = layout;
  renderCombinedCutLayout(layout);
  showToast(`Tek parça kesim hazır · ${layout.usedHeightMm.toFixed(1)} mm`);
}

function renderCombinedCutLayout(layout){
  const area=document.getElementById('combinedOutputArea');
  const uid='combined_cut_layout';
  svgStore.set(uid,{svg:layout.svg,wMm:layout.sheetWidthMm,hMm:layout.usedHeightMm,baseName:'tek-parca-kesim'});
  const rotatedCount=layout.placements.filter(p=>p.rot===90).length;
  const previewSvg=layout.svg.replace('<svg ','<svg style="background:#fff;display:block" ');
  area.innerHTML=`
    <div class="output-item" id="${uid}">
      <div class="output-header">
        <span class="output-label">🧩 Tek Parça Kesim Planı <span class="path-status ok">✓ 135 mm kesime hazır</span></span>
        <div style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:center">
          <span class="badge badge-svg">SVG</span>
          <span class="badge" style="background:var(--bg);color:var(--t2)">${layout.sheetWidthMm.toFixed(0)} × ${layout.usedHeightMm.toFixed(1)} mm</span>
        </div>
      </div>
      <div class="output-preview" id="prev_${uid}">${previewSvg}</div>
      <div class="output-footer" style="flex-wrap:wrap;gap:.5rem">
        <button class="btn btn-secondary btn-sm" onclick="downloadCombinedCutLayout()">⬇ Tek Parça SVG İndir</button>
        <button class="btn btn-secondary btn-sm" onclick="downloadFormat('${uid}','dxf')">⬇ DXF</button>
        <span class="hint">Yükseklik: ${layout.usedHeightMm.toFixed(2)} mm · Fire: ${layout.wastePercent.toFixed(1)}% · Dönen parça: ${rotatedCount}</span>
      </div>
    </div>`;
}

function downloadCombinedCutLayout(){
  if(!combinedCutLayout){ showToast('Önce tek parça kesim oluşturun'); return; }
  triggerDownload(new Blob([combinedCutLayout.svg],{type:'image/svg+xml'}), 'tek-parca-kesim.svg');
}

/* ═══════════════════════════════════════════════
   PROFESYONEL VEKTÖR KONTUR — CLIPPER UNION + OFFSET
═══════════════════════════════════════════════ */

async function unionAndRefresh(uid){
  const store = svgStore.get(uid);
  if(!store){ showToast('Veri bulunamadı'); return; }

  const konturMm = parseFloat(prompt(
    'Kontur kalınlığı (mm)?\n0 = sadece birleşmiş temiz sınır\n0.3 = 0.3mm dışa kontur\nÖnerilen: 0.2 - 0.6',
    '0.3'
  )||'0');

  if(isNaN(konturMm) || konturMm < 0){ showToast('Geçersiz değer'); return; }

  showToast('Vektör kontur hazırlanıyor...');
  await new Promise(r=>setTimeout(r,50));

  try{
    const result = await mergePathsUnion(store.svg, store.wMm, store.hMm, konturMm);
    svgStore.set(uid, {...store, svg:result.svg, wMm:result.wMm, hMm:result.hMm});
    const prev = document.getElementById('prev_'+uid);
    if(prev) prev.innerHTML = result.svg.replace('<svg ','<svg style="background:#fff;display:block" ');
    showToast('✓ Temiz kesim hattı oluşturuldu'+(konturMm>0?` · ${konturMm}mm`:''));
  }catch(e){
    showToast('Hata: '+e.message);
    console.error(e);
  }
}

async function mergePathsUnion(svgStr, wMm, hMm, konturMm){
  if(typeof ClipperLib === 'undefined'){
    throw new Error('Clipper kütüphanesi yüklenemedi. Sayfayı yenileyin.');
  }

  const vb = getSvgViewBox(svgStr, wMm, hMm);
  const konturSvg = konturMm * MM2PX;
  const padSvg = Math.max(3 * MM2PX, konturSvg + (2 * MM2PX));
  const outVb = {
    x: vb.x - padSvg, y: vb.y - padSvg,
    w: vb.w + padSvg * 2, h: vb.h + padSvg * 2
  };

  const SCALE = 1000;
  const SAMPLE_STEP = 0.08;

  const rawPolys = svgToClipperPolygons(svgStr, SAMPLE_STEP, SCALE);
  if(!rawPolys.length) throw new Error('Path bulunamadı');

  const cleaned = [];
  for(const p of rawPolys){
    if(p.length < 3) continue;
    const cp = ClipperLib.Clipper.CleanPolygon(p, Math.max(1, Math.round(0.0015 * MM2PX * SCALE)));
    if(cp.length >= 3 && Math.abs(ClipperLib.Clipper.Area(cp)) > 5) cleaned.push(cp);
  }
  if(!cleaned.length) throw new Error('Temizlenecek alan bulunamadı');

  const c = new ClipperLib.Clipper();
  c.StrictlySimple = true;
  c.AddPaths(cleaned, ClipperLib.PolyType.ptSubject, true);
  const unionTree = new ClipperLib.PolyTree();
  c.Execute(
    ClipperLib.ClipType.ctUnion, unionTree,
    ClipperLib.PolyFillType.pftNonZero, ClipperLib.PolyFillType.pftNonZero
  );

  let unionPaths = ClipperLib.Clipper.PolyTreeToPaths(unionTree)
    .filter(p => p.length >= 3 && Math.abs(ClipperLib.Clipper.Area(p)) > 5);
  if(!unionPaths.length) throw new Error('Birleştirme sonucu boş');

  let finalPaths = unionPaths;
  if(konturSvg > 0){
    const co = new ClipperLib.ClipperOffset(2, Math.round(0.0015 * MM2PX * SCALE));
    co.AddPaths(unionPaths, ClipperLib.JoinType.jtRound, ClipperLib.EndType.etClosedPolygon);
    finalPaths = new ClipperLib.Paths();
    co.Execute(finalPaths, konturSvg * SCALE);
  }

  finalPaths = finalPaths
    .map(p => ClipperLib.Clipper.CleanPolygon(p, Math.max(1, Math.round(0.001 * MM2PX * SCALE))))
    .filter(p => p.length >= 3 && Math.abs(ClipperLib.Clipper.Area(p)) > 20);
  if(!finalPaths.length) throw new Error('Kontur oluşturulamadı');

  const d = clipperPathsToSvgD(finalPaths, SCALE);
  const nwMm = outVb.w / MM2PX;
  const nhMm = outVb.h / MM2PX;

  const outSvg = `<svg xmlns="http://www.w3.org/2000/svg" `
    +`width="${nwMm.toFixed(3)}mm" height="${nhMm.toFixed(3)}mm" `
    +`viewBox="${outVb.x.toFixed(3)} ${outVb.y.toFixed(3)} ${outVb.w.toFixed(3)} ${outVb.h.toFixed(3)}">\n`
    +`<!-- CLIPPER UNION: temiz kesim hattı -->\n`
    +`<path d="${d}" fill="none" stroke="#000000" stroke-width="0.12" `
    +`stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"/>\n`
    +`</svg>`;

  return {svg: outSvg, wMm: nwMm, hMm: nhMm};
}

function getSvgViewBox(svgStr, wMm, hMm){
  const m = svgStr.match(/viewBox="([^"]+)"/);
  if(m){
    const a = m[1].trim().split(/[\s,]+/).map(Number);
    if(a.length===4 && a.every(Number.isFinite)) return {x:a[0],y:a[1],w:a[2],h:a[3]};
  }
  return {x:0,y:0,w:wMm*MM2PX,h:hMm*MM2PX};
}

function svgToClipperPolygons(svgStr, stepPx, scale){
  const parser = new DOMParser();
  const doc = parser.parseFromString(svgStr, 'image/svg+xml');
  const sourcePaths = [...doc.querySelectorAll('path')];
  const polys = [];

  const tempSvg = document.createElementNS('http://www.w3.org/2000/svg','svg');
  tempSvg.setAttribute('width','0'); tempSvg.setAttribute('height','0');
  tempSvg.style.cssText='position:absolute;left:-99999px;top:-99999px;visibility:hidden';
  document.body.appendChild(tempSvg);

  try{
    for(const sp of sourcePaths){
      const d = sp.getAttribute('d');
      if(!d) continue;
      const subs = d.match(/[Mm][^Mm]*/g) || [d];
      for(const subD of subs){
        const path = document.createElementNS('http://www.w3.org/2000/svg','path');
        path.setAttribute('d', subD.trim());
        tempSvg.appendChild(path);
        let len = 0;
        try{ len = path.getTotalLength(); }catch(e){ len=0; }
        if(!isFinite(len)||len<=0){ path.remove(); continue; }
        const n = Math.max(16, Math.ceil(len/stepPx));
        const poly = [];
        let lastX=null,lastY=null;
        for(let i=0;i<n;i++){
          const pt = path.getPointAtLength((len*i)/n);
          const x = Math.round(pt.x*scale);
          const y = Math.round(pt.y*scale);
          if(lastX===x&&lastY===y) continue;
          poly.push({X:x,Y:y});
          lastX=x;lastY=y;
        }
        path.remove();
        if(poly.length>=3) polys.push(poly);
      }
    }
  }finally{ tempSvg.remove(); }

  return polys;
}

function clipperPathsToSvgD(paths, scale){
  return paths.map(poly=>{
    if(!poly||poly.length<3) return '';
    let d='';
    for(let i=0;i<poly.length;i++){
      d+=(i===0?'M':'L')+(poly[i].X/scale).toFixed(3)+' '+(poly[i].Y/scale).toFixed(3)+' ';
    }
    return d+'Z';
  }).filter(Boolean).join(' ');
}

/* ═══════════════════════════════════════════════
   FORMAT İNDİRME
═══════════════════════════════════════════════ */
function downloadFormat(uid, fmt){
  const store = svgStore.get(uid);
  if(!store){ showToast('Veri bulunamadı'); return; }
  const svgStr  = store.svg;
  const wMm     = store.wMm;
  const hMm     = store.hMm;
  const baseName= store.baseName || 'uretim';

  if(fmt==='svg'){
    triggerDownload(new Blob([svgStr],{type:'image/svg+xml'}), baseName+'.svg');
  } else if(fmt==='dxf'){
    const dxf = buildDXF(svgStr, wMm, hMm);
    triggerDownload(new Blob([dxf],{type:'application/dxf'}), baseName+'.dxf');
  } else if(fmt==='png'){
    svgToPng(svgStr, wMm, hMm, 300).then(blob=>{
      triggerDownload(blob, baseName+'.png');
    });
  }
}

function triggerDownload(blob, filename){
  const url = URL.createObjectURL(blob);
  const a   = document.createElement('a');
  a.href    = url;
  a.download= filename;
  a.click();
  setTimeout(()=>URL.revokeObjectURL(url), 1000);
}

/* ═══════════════════════════════════════════════
   SVG → PNG (yüksek çözünürlük)
═══════════════════════════════════════════════ */
function svgToPng(svgStr, wMm, hMm, dpi){
  return new Promise((resolve)=>{
    const scale  = dpi / 25.4; // px per mm at given DPI
    const wPx    = Math.round(wMm * scale);
    const hPx    = Math.round(hMm * scale);
    const canvas = document.createElement('canvas');
    canvas.width = wPx; canvas.height = hPx;
    const ctx    = canvas.getContext('2d');
    ctx.fillStyle= '#ffffff';
    ctx.fillRect(0,0,wPx,hPx);

    // SVG'yi doğru boyuta ölçeklendir
    const scaledSvg = svgStr
      .replace(/width="[^"]*mm"/, `width="${wPx}px"`)
      .replace(/height="[^"]*mm"/, `height="${hPx}px"`);

    const blob = new Blob([scaledSvg],{type:'image/svg+xml'});
    const url  = URL.createObjectURL(blob);
    const img  = new Image();
    img.onload = ()=>{
      ctx.drawImage(img,0,0,wPx,hPx);
      URL.revokeObjectURL(url);
      canvas.toBlob(b=>resolve(b),'image/png');
    };
    img.onerror= ()=>{ URL.revokeObjectURL(url); canvas.toBlob(b=>resolve(b),'image/png'); };
    img.src = url;
  });
}

/* ═══════════════════════════════════════════════
   SVG PATH → DXF (R12, LWPOLYLINE)
═══════════════════════════════════════════════ */
function buildDXF(svgStr, wMm, hMm){
  const pathRe = /d="([^"]+)"/g;
  let m, allD=[];
  while((m=pathRe.exec(svgStr))!==null) allD.push(m[1]);
  if(!allD.length) return '';

  let dxf = '0\nSECTION\n2\nHEADER\n9\n$INSUNITS\n70\n4\n0\nENDSEC\n0\nSECTION\n2\nENTITIES\n';

  for(const d of allD){
    const pts = samplePath(d, 1.5); // her 1.5px'de nokta
    if(pts.length<2) continue;
    // Y eksenini çevir (DXF'de Y yukarı doğru)
    const dxfPts = pts.map(([x,y])=>[x/MM2PX, hMm - y/MM2PX]);
    dxf += `0\nLWPOLYLINE\n8\n0\n70\n1\n90\n${dxfPts.length}\n`;
    for(const [x,y] of dxfPts) dxf += `10\n${x.toFixed(4)}\n20\n${y.toFixed(4)}\n30\n0.0\n`;
  }

  dxf += '0\nENDSEC\n0\nEOF\n';
  return dxf;
}

function samplePath(d, stepPx){
  const cmds = parsePath(d);
  const pts  = [];
  let cx=0,cy=0,sx=0,sy=0,px=0,py=0;
  for(const c of cmds){
    if(c.t==='M'){cx=c.x;cy=c.y;sx=cx;sy=cy;pts.push([cx,cy]);}
    else if(c.t==='L'){sampleLine(cx,cy,c.x,c.y,stepPx,pts);cx=c.x;cy=c.y;}
    else if(c.t==='C'){sampleCubic(cx,cy,c.x1,c.y1,c.x2,c.y2,c.x,c.y,stepPx,pts);px=c.x2;py=c.y2;cx=c.x;cy=c.y;}
    else if(c.t==='S'){const rx=2*cx-px,ry=2*cy-py;sampleCubic(cx,cy,rx,ry,c.x1,c.y1,c.x,c.y,stepPx,pts);px=c.x1;py=c.y1;cx=c.x;cy=c.y;}
    else if(c.t==='Q'){sampleQuad(cx,cy,c.x1,c.y1,c.x,c.y,stepPx,pts);px=c.x1;py=c.y1;cx=c.x;cy=c.y;}
    else if(c.t==='Z'){sampleLine(cx,cy,sx,sy,stepPx,pts);cx=sx;cy=sy;}
  }
  return pts;
}

function sampleLine(x0,y0,x1,y1,step,pts){
  const len=Math.hypot(x1-x0,y1-y0),n=Math.max(1,Math.ceil(len/step));
  for(let i=1;i<=n;i++) pts.push([x0+(x1-x0)*i/n, y0+(y1-y0)*i/n]);
}
function sampleCubic(x0,y0,x1,y1,x2,y2,x3,y3,step,pts){
  const len=Math.hypot(x3-x0,y3-y0)*1.5,n=Math.max(2,Math.ceil(len/step));
  for(let i=1;i<=n;i++){const t=i/n,mt=1-t;pts.push([mt**3*x0+3*mt**2*t*x1+3*mt*t**2*x2+t**3*x3,mt**3*y0+3*mt**2*t*y1+3*mt*t**2*y2+t**3*y3]);}
}
function sampleQuad(x0,y0,x1,y1,x2,y2,step,pts){
  const len=Math.hypot(x2-x0,y2-y0)*1.2,n=Math.max(2,Math.ceil(len/step));
  for(let i=1;i<=n;i++){const t=i/n,mt=1-t;pts.push([mt**2*x0+2*mt*t*x1+t**2*x2,mt**2*y0+2*mt*t*y1+t**2*y2]);}
}

function parsePath(d){
  const cmds=[],re=/([MmLlCcSsQqZz])([^MmLlCcSsQqZz]*)/g;
  let m;
  while((m=re.exec(d))!==null){
    const T=m[1].toUpperCase(),rel=m[1]!==T;
    const ns=m[2].trim().split(/[\s,]+/).map(Number).filter(n=>!isNaN(n));
    if(T==='M'&&ns.length>=2) cmds.push({t:'M',x:ns[0],y:ns[1]});
    else if(T==='L'&&ns.length>=2) cmds.push({t:'L',x:ns[0],y:ns[1]});
    else if(T==='C'&&ns.length>=6) cmds.push({t:'C',x1:ns[0],y1:ns[1],x2:ns[2],y2:ns[3],x:ns[4],y:ns[5]});
    else if(T==='S'&&ns.length>=4) cmds.push({t:'S',x1:ns[0],y1:ns[1],x:ns[2],y:ns[3]});
    else if(T==='Q'&&ns.length>=4) cmds.push({t:'Q',x1:ns[0],y1:ns[1],x:ns[2],y:ns[3]});
    else if(T==='Z') cmds.push({t:'Z'});
  }
  return cmds;
}

function clearOutputs(){
  document.getElementById('outputArea').innerHTML='';
  const combinedArea=document.getElementById('combinedOutputArea'); if(combinedArea) combinedArea.innerHTML='';
  selectedProds.clear();
  generatedData=[];
  combinedCutLayout=null;
  svgStore.clear();
  const kb=document.getElementById('kaydet-btn');if(kb)kb.style.display='none';
  const cb=document.getElementById('combine-btn');if(cb)cb.style.display='none';
  renderProducts();
}

/* ═══════════════════════════════════════════════
   SİPARİŞE KAYDET
═══════════════════════════════════════════════ */
async function dosyalariKaydet(){
  if(!generatedData.length){showToast('Önce dosya üretin');return;}
  let ok=0;
  for(const item of generatedData){
    const svgBlob=new Blob([item.svgStr],{type:'image/svg+xml'});
    const fd=new FormData();
    fd.append('siparis_no',URL_SNO);
    fd.append('dosya',svgBlob,item.name+'.svg');
    fd.append('urun_adi',item.name);
    fd.append('urun_tipi','svg');
    try{const r=await fetch('kaydet.php',{method:'POST',body:fd});const d=await r.json();if(!d.hata)ok++;}catch(e){}
  }
  showToast(ok>0?`${ok} dosya kaydedildi`:'Kayıt başarısız');
}

/* ═══════════════════════════════════════════════
   ŞABLON CRUD
═══════════════════════════════════════════════ */
function renderTemplates(){
  const list=document.getElementById('templatesList');
  const items=products.filter(p=>filterType==='all'||p.type===filterType);
  if(!items.length){list.innerHTML='<div style="color:var(--t3);font-size:13px;padding:.5rem">Şablon bulunamadı</div>';return;}
  list.innerHTML=items.map(p=>`
    <div class="template-card">
      <span style="font-size:20px">${p.icon}</span>
      <div class="template-info">
        <div class="template-name"><span class="status-dot ${p.active?'dot-green':'dot-gray'}"></span>${p.name}</div>
        <div class="template-meta">${p.cat} · ${p.type==='kesim'?`SVG/DXF · ${p.layout||''} · ${p.sizeVal||'?'}mm`:`PNG · ${p.pw}×${p.ph}mm`}</div>
      </div>
      <div class="template-actions">
        <button class="icon-btn" onclick="editTemplate('${p.id}')" title="Düzenle">✏️</button>
        <button class="icon-btn" onclick="toggleActive('${p.id}')" title="${p.active?'Pasife al':'Aktife al'}">${p.active?'⏸':'▶'}</button>
        <button class="icon-btn" onclick="copyTemplate('${p.id}')" title="Kopyala">⧉</button>
        <button class="icon-btn" onclick="deleteTemplate('${p.id}')" title="Sil" style="color:var(--red);border-color:var(--redb)">🗑</button>
      </div>
    </div>`).join('');
}

function filterTemplates(type,el){
  filterType=type;
  document.querySelectorAll('.tab-bar .tab').forEach(t=>t.classList.remove('active'));
  el.classList.add('active');renderTemplates();
}

function toggleActive(id){
  const p=products.find(x=>x.id===id);
  if(p){p.active=!p.active;saveProducts();renderTemplates();renderProducts();}
}

function copyTemplate(id){
  const p=products.find(x=>x.id===id);if(!p)return;
  const copy={...p,id:'p_'+Date.now(),name:p.name+' (Kopya)',active:false};
  products.push(copy);saveProducts();renderTemplates();renderProducts();showToast('Kopyalandı');
}

function deleteTemplate(id){
  const p=products.find(x=>x.id===id);
  if(!p)return;
  if(!confirm(`"${p.name}" şablonunu silmek istiyor musunuz?`))return;
  products=products.filter(x=>x.id!==id);
  saveProducts();renderTemplates();renderProducts();
  showToast(`"${p.name}" silindi`);
}

function deleteCurrentTemplate(){
  const id=document.getElementById('editing-id').value;if(!id)return;
  if(!confirm('Bu şablonu silmek istiyor musunuz?'))return;
  products=products.filter(p=>p.id!==id);
  saveProducts();renderTemplates();renderProducts();
  showPage('sablonlar',document.querySelectorAll('.nav-item')[1]);showToast('Silindi');
}

/* ═══════════════════════════════════════════════
   FORM
═══════════════════════════════════════════════ */
function onTypeChange(){
  const t=document.getElementById('f-type').value;
  document.getElementById('kesim-panel').style.display=t==='kesim'?'block':'none';
  document.getElementById('baski-panel').style.display=t==='baski'?'block':'none';
}
function onLayoutChange(){
  const l = document.getElementById('f-layout')?.value || 'side_date';
  const stackPanel = document.getElementById('stack-panel');
  const descEl     = document.getElementById('layout-desc');
  // stack-panel: sadece stack_date'de görünür
  if(stackPanel) stackPanel.style.display = (l==='stack_date') ? 'block' : 'none';
  if(descEl)     descEl.innerHTML = LAYOUT_DESC[l]||'';
  // Sembol toggle: single modda sembol anlamsız, gizle
  const symEnabledEl = document.getElementById('f-symbol-enabled');
  if(l==='single' && symEnabledEl){
    symEnabledEl.checked = false;
    onSymbolToggle();
    symEnabledEl.closest('label').style.opacity='0.4';
    symEnabledEl.disabled = true;
  } else if(symEnabledEl){
    symEnabledEl.closest('label').style.opacity='1';
    symEnabledEl.disabled = false;
  }
}

function onSymbolToggle(){
  const on = document.getElementById('f-symbol-enabled')?.checked;
  const settings = document.getElementById('symbol-settings');
  if(settings) settings.style.display = on ? 'block' : 'none';
}

function onDateToggle(){
  const on = document.getElementById('f-date-enabled')?.checked;
  const settings = document.getElementById('date-settings');
  if(settings) settings.style.display = on ? 'block' : 'none';
}
function onSizeModeChange(){
  document.getElementById('f-size-calc-label').textContent=
    document.getElementById('f-size-mode').value==='w'?'Yükseklik':'Genişlik';
}
function buildSymbolGrid(){
  document.getElementById('symbolGrid').innerHTML=
    SYMBOLS.map(s=>`<button class="sym-btn" onclick="pickSymbol('${s}',this)">${s}</button>`).join('');
}
function pickSymbol(s,btn){
  document.getElementById('f-symbol').value=s;
  document.querySelectorAll('.sym-btn').forEach(b=>b.classList.remove('active'));
  btn.classList.add('active');livePreview();
}

function readFormToProd(){
  return{
    type:'kesim',
    layout:document.getElementById('f-layout')?.value||'side_date',
    sizeMode:document.getElementById('f-size-mode')?.value||'w',
    sizeVal:parseFloat(document.getElementById('f-size-val')?.value)||80,
    symbolEnabled: document.getElementById('f-symbol-enabled')?.checked ?? true,
    symbol:document.getElementById('f-symbol')?.value||'&',
    symRatio:parseInt(document.getElementById('f-sym-ratio')?.value)||60,
    symGap:parseFloat(document.getElementById('f-sym-gap')?.value)||2,
    nameGap:parseFloat(document.getElementById('f-name-gap')?.value)||3,
    stackGap:parseFloat(document.getElementById('f-stack-gap')?.value)||2,
    stackAlign:document.getElementById('f-stack-align')?.value||'center',
    dateEnabled: document.getElementById('f-date-enabled')?.checked ?? true,
    dateRatio:parseInt(document.getElementById('f-date-ratio')?.value)||55,
    dateGap:parseFloat(document.getElementById('f-date-gap')?.value)||2,
    dateAlign:document.getElementById('f-date-align')?.value||'center',
    fontName:document.getElementById('f-font-name')?.value||'(Sistem Fontu — path üretilmez)',
    fontDate:document.getElementById('f-font-date')?.value||'(Sistem Fontu — path üretilmez)',
    fontSym:document.getElementById('f-font-sym')?.value||'(Sistem Fontu — path üretilmez)',
    maxFs:parseFloat(document.getElementById('f-max-fs')?.value)||14,
    minFs:parseFloat(document.getElementById('f-min-fs')?.value)||4,
    letterSp:parseFloat(document.getElementById('f-letter-sp')?.value)||0,
  };
}

function livePreview(){
  const box=document.getElementById('livePreviewBox');
  const info=document.getElementById('preview-info');
  if(!box) return;
  if(document.getElementById('f-type')?.value!=='kesim'){
    box.innerHTML='<span style="color:var(--t3);font-size:12px">PNG önizleme üretimde görünür</span>';return;
  }
  const g=toTitleCase((document.getElementById('prev-gelin')?.value||'Tuğçe').trim());
  const d=toTitleCase((document.getElementById('prev-damat')?.value||'Oğuz').trim());
  const t=(document.getElementById('prev-tarih')?.value||'30.05.2026').trim();
  try{
    const{svg,wMm,hMm,allPaths}=generateSVG(readFormToProd(),{gelin:g,damat:d,tarih:t});
    const previewSvg=svg.replace('<svg ','<svg style="background:#fff;display:block" ');
    box.innerHTML=previewSvg;
    if(info) info.textContent=`${wMm.toFixed(1)} mm × ${hMm.toFixed(1)} mm  ${allPaths?'✓ path — kesime hazır':'⚠ font yüklü değil'}`;
    const calcEl=document.getElementById('f-size-calc');
    if(calcEl) calcEl.textContent=readFormToProd().sizeMode==='w'?`≈ ${hMm.toFixed(1)} mm`:`≈ ${wMm.toFixed(1)} mm`;
  }catch(e){
    box.innerHTML=`<span style="color:var(--t3);font-size:12px">Hata: ${e.message}</span>`;
  }
}

function saveTemplate(){
  const name=document.getElementById('f-name').value.trim();
  if(!name){showToast('Ürün adı girin');return;}
  const type=document.getElementById('f-type').value;
  const editId=document.getElementById('editing-id').value.trim();

  let prod;
  if(editId){
    prod=products.find(p=>p.id===editId);
    if(!prod){showToast('Şablon bulunamadı, yeni ekleniyor');prod={id:editId};products.push(prod);}
  } else {
    prod={id:'p_'+Date.now()};
    products.push(prod);
  }
  prod.name=name;prod.icon=document.getElementById('f-icon').value||'📄';
  prod.type=type;prod.cat=document.getElementById('f-cat').value;
  prod.active=document.getElementById('f-status').value==='aktif';
  if(type==='kesim'){
    Object.assign(prod,readFormToProd());
    prod.name=name;prod.icon=prod.icon;prod.type=type;prod.cat=prod.cat;prod.active=prod.active;
  }else{
    prod.pw=parseFloat(document.getElementById('f-pw').value)||60;
    prod.ph=parseFloat(document.getElementById('f-ph').value)||40;
    prod.nameY=parseFloat(document.getElementById('f-ny').value)||15;
    prod.dateY=parseFloat(document.getElementById('f-dy').value)||25;
    prod.dpi=parseInt(document.getElementById('f-dpi').value)||300;
    prod.copies=parseInt(document.getElementById('f-copies').value)||1;
    prod.pfontName=document.getElementById('f-pfont-name').value||'serif';
    prod.pmaxFs=parseFloat(document.getElementById('f-pmax-fs').value)||10;
    prod.pminFs=parseFloat(document.getElementById('f-pmin-fs').value)||4;
  }
  saveProducts();renderProducts();renderTemplates();
  showPage('sablonlar',document.querySelectorAll('.nav-item')[1]);
  showToast(editId?'Güncellendi':'Şablon eklendi');
}

function editTemplate(id){
  const p=products.find(x=>x.id===id);if(!p)return;
  document.getElementById('form-title').textContent='Şablon Düzenle';
  document.getElementById('editing-id').value=id;
  document.getElementById('del-btn').style.display='';
  document.getElementById('f-name').value=p.name;
  document.getElementById('f-icon').value=p.icon||'📄';
  document.getElementById('f-type').value=p.type;
  document.getElementById('f-cat').value=p.cat;
  document.getElementById('f-status').value=p.active?'aktif':'pasif';
  onTypeChange();
  if(p.type==='kesim'){
    document.getElementById('f-layout').value=p.layout||'side_date';
    document.getElementById('f-size-mode').value=p.sizeMode||'w';
    document.getElementById('f-size-val').value=p.sizeVal||80;
    document.getElementById('f-symbol').value=p.symbol||'&';
    const symEnabled = p.symbolEnabled !== false;
    document.getElementById('f-symbol-enabled').checked = symEnabled;
    onSymbolToggle();
    document.getElementById('f-sym-ratio').value=p.symRatio||60;
    document.getElementById('f-sym-ratio-val').textContent=(p.symRatio||60)+'%';
    document.getElementById('f-sym-gap').value=p.symGap||2;
    document.getElementById('f-name-gap').value=p.nameGap||3;
    document.getElementById('f-stack-gap').value=p.stackGap||2;
    document.getElementById('f-stack-align').value=p.stackAlign||'center';
    const dtEnabled = p.dateEnabled !== false;
    document.getElementById('f-date-enabled').checked = dtEnabled;
    onDateToggle();
    document.getElementById('f-date-ratio').value=p.dateRatio||55;
    document.getElementById('f-date-ratio-val').textContent=(p.dateRatio||55)+'%';
    document.getElementById('f-date-gap').value=p.dateGap||2;
    document.getElementById('f-date-align').value=p.dateAlign||'center';
    document.getElementById('f-font-name').value=p.fontName||'';
    document.getElementById('f-font-date').value=p.fontDate||'';
    document.getElementById('f-font-sym').value=p.fontSym||'';
    document.getElementById('f-max-fs').value=p.maxFs||14;
    document.getElementById('f-min-fs').value=p.minFs||4;
    document.getElementById('f-letter-sp').value=p.letterSp||0;
    onLayoutChange();onSizeModeChange();
  }else{
    document.getElementById('f-pw').value=p.pw||60;
    document.getElementById('f-ph').value=p.ph||40;
    document.getElementById('f-ny').value=p.nameY||15;
    document.getElementById('f-dy').value=p.dateY||25;
    document.getElementById('f-dpi').value=p.dpi||300;
    document.getElementById('f-copies').value=p.copies||1;
    document.getElementById('f-pfont-name').value=p.pfontName||'';
    document.getElementById('f-pmax-fs').value=p.pmaxFs||10;
    document.getElementById('f-pmin-fs').value=p.pminFs||4;
  }
  livePreview();
  onLayoutChange(); // showPage öncesi bir kez daha — panel görünürlüğü garantile
  showPage('yeni-sablon', document.querySelectorAll('.nav-item')[2], true); // skipReset!
}

function resetForm(){
  document.getElementById('form-title').textContent='Yeni Şablon';
  document.getElementById('editing-id').value='';
  document.getElementById('del-btn').style.display='none';
  document.getElementById('f-name').value='';
  document.getElementById('f-icon').value='💐';
  document.getElementById('f-type').value='kesim';
  document.getElementById('f-layout').value='side_date';
  document.getElementById('f-size-mode').value='w';
  document.getElementById('f-size-val').value='80';
  document.getElementById('f-symbol').value='&';
  document.getElementById('f-symbol-enabled').checked=true; onSymbolToggle();
  document.getElementById('f-date-enabled').checked=true; onDateToggle();
  document.getElementById('f-sym-ratio').value='60';document.getElementById('f-sym-ratio-val').textContent='60%';
  document.getElementById('f-date-ratio').value='55';document.getElementById('f-date-ratio-val').textContent='55%';
  onTypeChange();onLayoutChange();onSizeModeChange();livePreview();
}

/* ═══════════════════════════════════════════════
   DB — LOAD / SAVE
═══════════════════════════════════════════════ */
function defaultProducts(){
  return[
    {id:'buket',name:'Buket Yazısı',type:'kesim',cat:'Buket & Çiçek',icon:'💐',active:true,
     layout:'side_date',sizeMode:'w',sizeVal:80,symbol:'♥',symRatio:65,symGap:2,nameGap:3,
     stackGap:2,stackAlign:'center',dateRatio:50,dateGap:2,dateAlign:'center',
     fontName:'',fontDate:'',fontSym:'',maxFs:14,minFs:5,letterSp:0},
    {id:'cam',name:'Cam Kutu',type:'kesim',cat:'Cam & Kristal',icon:'💎',active:true,
     layout:'stack_date',sizeMode:'w',sizeVal:70,symbol:'&',symRatio:60,symGap:2,nameGap:3,
     stackGap:3,stackAlign:'center',dateRatio:55,dateGap:2.5,dateAlign:'center',
     fontName:'',fontDate:'',fontSym:'',maxFs:16,minFs:5,letterSp:0},
    {id:'kurdele',name:'Kurdele Yazısı',type:'kesim',cat:'Kurdele & Şerit',icon:'🎀',active:true,
     layout:'side_date',sizeMode:'w',sizeVal:200,symbol:'&',symRatio:55,symGap:2,nameGap:3,
     stackGap:2,stackAlign:'center',dateRatio:50,dateGap:2,dateAlign:'center',
     fontName:'',fontDate:'',fontSym:'',maxFs:10,minFs:4,letterSp:0},
    {id:'cikolata',name:'Çikolata Etiketi',type:'baski',cat:'Çikolata',icon:'🍫',active:true,
     pw:60,ph:40,nameY:15,dateY:28,dpi:300,copies:1,pfontName:'',pmaxFs:10,pminFs:4},
  ];
}

async function loadProducts(){
  setInd('Yükleniyor...');
  try{
    const res=await fetch(API);
    const txt=await res.text();
    let arr;
    try{arr=JSON.parse(txt);}catch(e){throw new Error('JSON: '+txt.slice(0,60));}
    if(Array.isArray(arr)&&arr.length){products=arr;setInd('✓ Yüklendi');}
    else{products=defaultProducts();await saveProductsNow();setInd('✓ Varsayılanlar oluşturuldu');}
  }catch(e){products=defaultProducts();setInd('⚠ '+e.message);showToast('DB hatası: '+e.message);}
  setTimeout(()=>setInd(''),2000);
  renderProducts();renderTemplates();
}

function saveProducts(){
  setInd('Kaydediliyor...');
  clearTimeout(_saveTimer);
  _saveTimer=setTimeout(saveProductsNow,700);
}

async function saveProductsNow(){
  try{
    const res=await fetch(API,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({bulk:true,products})});
    const txt=await res.text();
    let d;try{d=JSON.parse(txt);}catch(e){setInd('⚠ Sunucu hatası');showToast('API: '+txt.slice(0,80));return;}
    if(d.ok){setInd('✓ Kaydedildi');setTimeout(()=>setInd(''),1500);}
    else{setInd('⚠ Kayıt hatası');showToast('Hata: '+(d.hata||'bilinmiyor'));}
  }catch(e){setInd('⚠ Bağlantı hatası');showToast('Sunucuya ulaşılamadı');}
}

function setInd(msg){const el=document.getElementById('save-indicator');if(el)el.textContent=msg;}

/* ═══════════════════════════════════════════════
   YARDIMCILAR
═══════════════════════════════════════════════ */
function toTitleCase(s){return s.replace(/\S+/g,w=>w.charAt(0).toUpperCase()+w.slice(1).toLowerCase());}

function getNames(){
  const g=toTitleCase((document.getElementById('gelin').value||'').trim());
  const d=toTitleCase((document.getElementById('damat').value||'').trim());
  const t=(document.getElementById('tarih').value||'').trim();
  return{gelin:g,damat:d,tarih:t};
}

function onNameChange(){
  const{gelin,damat,tarih}=getNames();
  const full=gelin&&damat?`${gelin} & ${damat}`:gelin||damat||'';
  document.getElementById('name-preview').textContent=full?`→ ${full}${tarih?' · '+tarih:''}` : '';
}

function showPage(id,navEl,skipReset){
  document.querySelectorAll('.page').forEach(p=>p.classList.remove('active'));
  document.querySelectorAll('.nav-item').forEach(n=>n.classList.remove('active'));
  document.getElementById('page-'+id).classList.add('active');
  if(navEl)navEl.classList.add('active');
  if(id==='sablonlar')renderTemplates();
  if(id==='yeni-sablon'&&!skipReset)resetForm();
}

function showToast(msg){
  const t=document.getElementById('toast');
  t.textContent=msg;t.classList.add('show');
  clearTimeout(t._tid);t._tid=setTimeout(()=>t.classList.remove('show'),3000);
}

/* ═══════════════════════════════════════════════
   INIT
═══════════════════════════════════════════════ */
async function init(){
  buildSymbolGrid();
  populateFontSelects();
  onNameChange();
  await loadFontsFromServer();
  await loadProducts();
  // URL'den gelen uretim_sablonlari varsa otomatik seç
  if(URL_URETIM_SABLONLAR){
    const ids = URL_URETIM_SABLONLAR.split(',').map(s=>s.trim()).filter(Boolean);
    ids.forEach(id=>{
      // Ürün listesinde bu id'yi bul ve seç
      const p = products.find(x=>x.id===id || String(x.id)===id);
      if(p && p.active) selectedProds.add(p.id);
    });
    if(ids.length) renderProducts();
  }
  if(URL_GELIN||URL_DAMAT)
    setTimeout(()=>showToast(`${URL_GELIN}${URL_DAMAT?' & '+URL_DAMAT:''} yüklendi`),400);
}
init();
