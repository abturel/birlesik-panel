function svgDurumOzetHtmlForSiparis(o){
  if(!window.svgCache) return '';
  let map = svgCache[o.id] || {};
  let html = '<div style="margin-top:5px;font-size:11px">';
  for(let k in map){
    let s = map[k];
    let icon = s==0?'⬜':(s==1?'✅':'⚠️');
    html += `<div>${k} ${icon}</div>`;
  }
  html += '</div>';
  return html;
}

async function svgDurumYukle(){
  window.svgCache = {};
  for(let o of siparisler){
    let r = await fetch('api/svg_durum.php?siparis_id='+o.id);
    let d = await r.json();
    svgCache[o.id] = d;
  }
}
