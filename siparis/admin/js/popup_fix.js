
// POPUP SABLON FIX
document.addEventListener("click", function(){
  setTimeout(() => {
    const popup = document.querySelector('.modal, .popup, [role="dialog"]');
    if(!popup) return;

    const wrap = popup.querySelector('[data-sablonlar], .sablon-list, .modal-body');
    if(!wrap) return;

    if(window.sablonlar && window.sablonlar.length){
      wrap.innerHTML = window.sablonlar.map(s => `
        <label style="display:inline-flex;gap:6px;margin:4px;padding:6px 10px;border:1px solid #ddd;border-radius:8px;cursor:pointer">
          <input type="checkbox" value="${s.id}" checked>
          ${s.ikon || '🧩'} ${s.ad || s.baslik || 'Şablon'}
        </label>
      `).join('');
    }
  },200);
});
