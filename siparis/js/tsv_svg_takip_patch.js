/* === KY HOME: Ürün Bazlı SVG Oluşturuldu / Tekrar Oluşturuldu Takibi ===
   Bu bloğu index.php içinde TSV scriptlerinden SONRA yapıştır.
   Ek olarak tsvUret içinde aşağıdaki iki küçük değişikliği yap.
*/

window._tsvSvgTakip = window._tsvSvgTakip || {
  map: {},
  batchId: null
};

function tsvSvgTakipKey(siparisId, sablonId){
  return String(siparisId) + '::' + String(sablonId);
}

async function tsvSvgTakipYukle(siparisIds){
  siparisIds = [...new Set((siparisIds || []).map(Number).filter(Boolean))];
  window._tsvSvgTakip.map = {};
  if(!siparisIds.length) return {};
  try{
    const d = await apiFetch('GET', 'api/svg_uretim_takip.php?siparis_ids=' + encodeURIComponent(siparisIds.join(',')));
    if(Array.isArray(d)){
      d.forEach(r => {
        window._tsvSvgTakip.map[tsvSvgTakipKey(r.siparis_id, r.sablon_id)] = r;
      });
    }
  }catch(e){
    console.warn('SVG takip okunamadı:', e);
  }
  return window._tsvSvgTakip.map;
}

function tsvSvgTakipBadge(siparisId, sablonId){
  const r = window._tsvSvgTakip.map[tsvSvgTakipKey(siparisId, sablonId)];
  if(!r) return '<span class="tsv-svg-badge new">⬜ SVG yok</span>';
  const n = parseInt(r.uretim_sayisi || 0, 10);
  if(n > 1) return `<span class="tsv-svg-badge again">⚠ ${n} kez SVG</span>`;
  return '<span class="tsv-svg-badge done">✅ SVG oluşturuldu</span>';
}

async function tsvSvgTakipKaydet(items, layout){
  const temiz = (items || [])
    .filter(x => x && x.siparisId && x.sablonId)
    .map(x => ({
      siparis_id: x.siparisId,
      siparis_no: x.sipNo || '',
      sablon_id: String(x.sablonId),
      sablon_adi: x.sablonName || x.name || '',
      w_mm: x.wMm || null,
      h_mm: x.hMm || null
    }));

  if(!temiz.length) return;

  const batchId = 'svg_' + new Date().toISOString().replace(/[-:TZ.]/g,'').slice(0,14);
  window._tsvSvgTakip.batchId = batchId;

  const konturMm = parseFloat(layout?.konturMm || document.getElementById('tsv-kontur-val')?.value || '0') || 0;

  try{
    const r = await apiFetch('POST', 'api/svg_uretim_takip.php', {
      batch_id: batchId,
      kontur_mm: konturMm,
      items: temiz
    });
    if(r && !r.hata){
      tsvLog(`💾 SVG takip kaydı işlendi: ${r.adet || temiz.length} ürün`, 'ok');
      await tsvSvgTakipYukle([...new Set(temiz.map(x => x.siparis_id))]);
    }else{
      tsvLog('⚠ SVG takip kaydı yapılamadı: ' + (r?.hata || 'bilinmeyen hata'), 'er');
    }
  }catch(e){
    tsvLog('⚠ SVG takip API hatası: ' + e.message, 'er');
  }
}

/* Modal açıldığında takipleri yükle ve rozetleri sonradan işle */
(function(){
  if(typeof tsvModalAc !== 'function') return;
  const _origModalAc = tsvModalAc;
  window.tsvModalAc = async function(){
    if(!_tsv.secili.size){alert('Önce en az bir sipariş seçin.');return;}
    const ids = [..._tsv.secili];
    await tsvSvgTakipYukle(ids);
    return _origModalAc.apply(this, arguments);
  };
})();

/* Modal özetindeki şablon rozetlerini SVG takip rozetleriyle zenginleştir */
(function(){
  if(typeof tsvModalIcerikOlustur !== 'function') return;
  const _orig = tsvModalIcerikOlustur;
  window.tsvModalIcerikOlustur = function(secili){
    _orig.apply(this, arguments);
    setTimeout(() => {
      try{
        document.querySelectorAll('.tsv-sip-row').forEach((row, idx) => {
          const o = secili[idx];
          if(!o) return;
          row.querySelectorAll('.tsv-sb-ok').forEach((badge) => {
            const txt = badge.textContent || '';
            const ids = tsvSablonIdleri(o);
            const found = ids.find(id => {
              const s = (_tsv.sablonlar || []).find(p => String(p.id) === String(id));
              return s && txt.includes(s.name);
            });
            if(found){
              badge.insertAdjacentHTML('afterend', ' ' + tsvSvgTakipBadge(o.id, found));
            }
          });
        });
      }catch(e){}
    }, 50);
  };
})();

/* Stil */
(function(){
  if(document.getElementById('ky-svg-takip-style')) return;
  const st = document.createElement('style');
  st.id = 'ky-svg-takip-style';
  st.textContent = `
    .tsv-svg-badge{
      display:inline-flex;
      align-items:center;
      gap:4px;
      margin-left:4px;
      padding:2px 7px;
      border-radius:999px;
      font-family:'IBM Plex Mono',monospace;
      font-size:10px;
      font-weight:900;
      border:1px solid var(--b2);
      background:var(--s1);
      color:var(--t3);
      vertical-align:middle;
    }
    .tsv-svg-badge.new{background:#f8fafc;color:#64748b;border-color:#cbd5e1}
    .tsv-svg-badge.done{background:var(--grnd);color:var(--grn);border-color:var(--grnb)}
    .tsv-svg-badge.again{background:var(--orad);color:var(--ora);border-color:var(--orab)}
  `;
  document.head.appendChild(st);
})();
