// KY Home Ürün Bazlı Üretim Takip Hook
// uretim/index.php içinde </body> öncesine ekleyin:
// <script src="uretim_takip_hook.js"></script>
// Dosyaları Üret işlemi başarılı olduğunda çağırın:
// kyUretimDosyaTakipKaydet();

function kyUretimDosyaTakipSeciliSablonlar(){
  const arr = [];
  document.querySelectorAll('.selected, .secili, input[type="checkbox"]:checked').forEach((el, i)=>{
    const card = el.closest('[data-id], [data-key], .template-card, .sablon-card, .product-card, label, button') || el;
    const key = card.getAttribute('data-id') || card.getAttribute('data-key') || card.textContent.trim() || ('sablon_' + i);
    const ad = card.textContent.trim() || key;
    arr.push({key:String(key).trim(), ad:String(ad).trim()});
  });

  if(arr.length) return arr;

  const url = new URL(location.href);
  const ids = (url.searchParams.get('uretim_sablonlari') || '').split(',').map(x=>x.trim()).filter(Boolean);
  return ids.map(id=>({key:id, ad:id}));
}

function kyUretimDosyaTakipKaydet(){
  const url = new URL(location.href);
  const siparisNo = url.searchParams.get('siparis_no') || '';
  const sablonlar = kyUretimDosyaTakipSeciliSablonlar();

  if(window.parent && siparisNo){
    window.parent.postMessage({
      type:'KY_URETIM_DOSYA_URETILDI',
      siparis_no:siparisNo,
      sablonlar:sablonlar
    }, '*');
  }
}
