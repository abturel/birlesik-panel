/* Yeni siparis / siparis duzenle (siparis-yeni.php). Kayit: modules/atolye/api/siparisler.php (klasikle ayni kurallar). */
(() => {
  'use strict';
  const C = JSON.parse(document.getElementById('sy-veri').textContent);
  const S = C.siparis; // duzenlemede dolu
  const f = document.getElementById('sy');
  const $ = s => f.querySelector(s);
  const e = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const ikon = ad => `<svg class="i" aria-hidden="true"><use href="#i-${ad}"/></svg>`;

  async function api(yol, { metod = 'GET', govde = null, form = null } = {}) {
    const o = { method: metod, credentials: 'same-origin', headers: { Accept: 'application/json' } };
    if (form) o.body = form; else if (govde) { o.headers['Content-Type'] = 'application/json'; o.body = JSON.stringify(govde); }
    const r = await fetch(C.api + yol, o);
    let j = null; try { j = await r.json(); } catch (_) { }
    if (!r.ok || !j || j.hata) throw new Error((j && (j.hata || j.error)) || `Bağlantı hatası (${r.status})`);
    return j;
  }

  /* ---------- durum ---------- */
  const D = {
    urun: null,          // ky_urun_bilgi
    elle: false,         // urun listede yok, ad elle
    parcalar: [],        // [{id, ad, secili, bitti}]
    folyolar: [],        // yeni: [{tur_id, ad, adet, urun}] · duzenle: [{kid, tur_id, ad, adet, durum}]
    gorseller: [],       // yeni: [{dosya, url, not}] · duzenle: mevcutlar + yeni yuklemeler
    metal: '', oncelik: 'normal', parcaDegisti: false,
  };

  /* ---------- secenekler ---------- */
  const doldurSec = (el, liste, secili) => { liste.forEach(x => { const o = new Option(x.ad, x.id); if (String(x.id) === String(secili ?? '')) o.selected = true; el.add(o); }); };
  const durumListe = C.durumlar.filter(d => !d.dus || (S && d.id === S.durum_id));
  doldurSec($('#sy-durum'), durumListe, S ? S.durum_id : C.hazirlaniyor);
  doldurSec($('#sy-atanan'), C.kisiler, S ? S.atanan_kullanici_id : '');
  doldurSec($('#sy-etiket'), C.etiketler, S ? S.etiket_sablon_id : '');
  doldurSec($('[data-folyo-tur]'), C.folyo_tur, '');

  const hapCiz = (kok, liste, deger, ad) => {
    kok.innerHTML = liste.map(x => `<button type="button" role="radio" aria-checked="${x.deger === deger}" class="${x.deger === deger ? 'on' : ''}" data-v="${e(x.deger)}">${e(x.etiket)}</button>`).join('');
    kok.onclick = ev => { const b = ev.target.closest('button'); if (!b) return; D[ad] = b.dataset.v; hapCiz(kok, liste, D[ad], ad); bilgiCiz(); };
  };
  const ONCELIK = [{ deger: 'normal', etiket: 'Normal' }, { deger: 'oncelikli', etiket: 'Öncelikli' }, { deger: 'acil', etiket: 'Acil' }, { deger: 'cok_acil', etiket: 'Çok acil' }];

  /* ---------- urun arama ---------- */
  const ara = $('#sy-ara'), sonuc = $('#sy-sonuc');
  let araT = null, araNo = 0, sonucListe = [], secIdx = -1;
  ara.addEventListener('input', () => {
    clearTimeout(araT); const q = ara.value.trim();
    if (q.length < 2) { sonuc.hidden = true; return; }
    araT = setTimeout(async () => {
      const no = ++araNo;
      try {
        const r = await api('ikas_urun.php?q=' + encodeURIComponent(q));
        if (no !== araNo) return;
        sonucListe = r; secIdx = -1;
        sonuc.innerHTML = r.length ? r.map((u, i) => `<button type="button" role="option" class="sy-sn" data-i="${i}">
            <span class="sy-sn-g">${u.gorsel ? `<img src="${e(u.gorsel)}" alt="" loading="lazy">` : ikon('urun')}</span>
            <span class="sy-sn-m"><b>${e(u.ad)}</b><small>${e(u.sku || 'SKU yok')}${u.aktif ? '' : ' · satışta değil'}</small></span>
            ${u.eslendi ? '<span class="cip cip--tamam">eşlendi</span>' : '<span class="cip">kuraldan</span>'}</button>`).join('')
          : '<p class="sy-sn-bos">Bu adla ürün yok. Ürün eşlemede ikas ürünlerinin güncel olduğundan emin ol ya da ürün adını elle yaz.</p>';
        sonuc.hidden = false;
      } catch (er) { sonuc.innerHTML = `<p class="sy-sn-bos">${e(er.message)}</p>`; sonuc.hidden = false; }
    }, 220);
  });
  ara.addEventListener('keydown', ev => {
    const b = [...sonuc.querySelectorAll('.sy-sn')]; if (sonuc.hidden || !b.length) { if (ev.key === 'Enter') ev.preventDefault(); return; }
    if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') { ev.preventDefault(); secIdx = (secIdx + (ev.key === 'ArrowDown' ? 1 : -1) + b.length) % b.length; b.forEach((x, i) => x.classList.toggle('on', i === secIdx)); b[secIdx].scrollIntoView({ block: 'nearest' }); }
    else if (ev.key === 'Enter') { ev.preventDefault(); if (secIdx >= 0) urunSec(sonucListe[secIdx].id); }
    else if (ev.key === 'Escape') sonuc.hidden = true;
  });
  sonuc.addEventListener('click', ev => { const b = ev.target.closest('.sy-sn'); if (b) urunSec(sonucListe[+b.dataset.i].id); });
  document.addEventListener('click', ev => { if (!ev.target.closest('[data-ara-kutu]')) sonuc.hidden = true; });

  async function urunSec(id) {
    sonuc.hidden = true; ara.value = '';
    try {
      const u = await api('ikas_urun.php?id=' + encodeURIComponent(id));
      if (S && S.folyolar.length && !confirm('Ürün değişsin mi? Parçalar yeni ürüne göre yenilenir (biten parçaların ilerlemesi korunur). Siparişteki folyolara dokunulmaz.')) return;
      D.urun = u; D.elle = false; D.parcaDegisti = !!S;
      D.parcalar = (u.parcalar || []).map(p => ({ id: p, ad: p, secili: true, bitti: !!(S && S.parcalar.find(x => x.id === p && x.bitti)) }));
      if (!S) D.folyolar = (u.folyolar || []).map(x => ({ tur_id: x.tur_id, ad: x.ad, adet: x.adet, urun: true }));
      urunCiz(); parcaCiz(); folyoCiz(); bilgiCiz();
    } catch (er) { hata(er.message); }
  }

  function urunCiz() {
    const kutu = $('[data-urun]'), u = D.urun;
    $('[data-ara-kutu]').hidden = !!u;
    $('[data-elle-ac]').hidden = !!u || D.elle;
    $('[data-elle-kutu]').hidden = !D.elle;
    $('[data-urun-durum]').textContent = u ? (u.eslendi ? 'ürün eşlemesinden' : 'ad kuralından') : '';
    if (!u) { kutu.hidden = true; kutu.innerHTML = ''; return; }
    const esleme = C.esleme + '?f=tum&q=' + encodeURIComponent(u.sku || u.ad);
    kutu.hidden = false;
    kutu.innerHTML = `
      <span class="sy-urun-g">${u.gorsel ? `<img src="${e(u.gorsel)}" alt="">` : ikon('urun')}</span>
      <div class="sy-urun-m">
        <b>${e(u.ad)}</b>
        <div class="sy-etiketler">
          ${u.sku ? `<span class="cip">${e(u.sku)}</span>` : ''}
          ${u.kategori_ad ? `<span class="cip cip--marka">${e(u.kategori_ad)}</span>` : '<span class="cip">kategori yok</span>'}
          ${u.cikolata_adedi != null ? `<span class="cip">${u.cikolata_adedi} çikolata</span>` : ''}
          ${!u.uretim ? '<span class="cip cip--bugun">üretim gerekmez</span>' : u.parca_eksik ? '<span class="cip cip--bugun">parça tanımsız</span>' : ''}
        </div>
        <small>Siparişte görünecek ad: <b>${e(u.urun_tipi)}</b> · <a href="${e(esleme)}" target="_blank" rel="noopener">Ürün eşlemede aç</a></small>
      </div>
      <button type="button" class="dg dg--sade dg--kucuk" data-degistir>Değiştir</button>`;
    kutu.querySelector('[data-degistir]').onclick = () => { $('[data-ara-kutu]').hidden = false; ara.focus(); };
  }
  $('[data-elle]').onclick = () => { D.elle = true; urunCiz(); $('#sy-urun-tipi').focus(); bilgiCiz(); };

  function parcaCiz() {
    const k = $('[data-parca-kutu]'); k.hidden = !D.parcalar.length;
    $('[data-parcalar]').innerHTML = D.parcalar.map((p, i) => `<label class="sy-cip${p.secili ? ' on' : ''}"><input type="checkbox" data-p="${i}" ${p.secili ? 'checked' : ''}><span>${ikon('tik')}${e(p.ad)}${p.bitti ? ' <small>bitti</small>' : ''}</span></label>`).join('');
  }
  $('[data-parcalar]').addEventListener('change', ev => {
    const i = ev.target.dataset.p; if (i == null) return;
    const p = D.parcalar[+i];
    if (!ev.target.checked && p.bitti && !confirm(`"${p.ad}" bitmiş görünüyor. Çıkarılırsa bu parçanın ilerlemesi siler. Devam?`)) { ev.target.checked = true; return; }
    p.secili = ev.target.checked; D.parcaDegisti = true; parcaCiz(); bilgiCiz();
  });

  /* ---------- folyolar ---------- */
  const durumYazi = { bekliyor: 'bekliyor', kuyrukta: 'kesim kuyruğunda', kesildi: 'kesildi' };
  function folyoCiz() {
    const k = $('[data-folyolar]');
    k.innerHTML = D.folyolar.length ? D.folyolar.map((x, i) => `<div class="sy-folyo">
        <span class="sy-folyo-ik">${ikon('makas')}</span>
        <span class="sy-folyo-ad"><b>${e(x.ad)}</b><small>${S ? e(durumYazi[x.durum] || x.durum || '') : x.urun ? 'üründen' : 'elle eklendi'}</small></span>
        ${S ? `<span class="sy-folyo-adet">${x.adet} adet</span>` : `<input type="number" min="1" max="100" value="${x.adet}" data-fa="${i}" aria-label="${e(x.ad)} adet">`}
        <button type="button" class="sy-x" data-fs="${i}" aria-label="${e(x.ad)} folyosunu çıkar">${ikon('arti')}</button></div>`).join('')
      : '<p class="sy-bos">Folyo yok.' + (D.urun && D.urun.folyo_eksik ? ' Bu ürünün folyo eşlemesi tanımlı değil.' : '') + '</p>';
    $('[data-folyo-not]').textContent = S ? 'yalnız bu sipariş · eklenen/çıkarılan hemen kaydedilir · ürünün genel eşlemesi değişmez' : 'yalnız bu sipariş için · ürünün genel eşlemesi değişmez';
  }
  $('[data-folyolar]').addEventListener('input', ev => { const i = ev.target.dataset.fa; if (i != null) D.folyolar[+i].adet = Math.max(1, Math.min(100, +ev.target.value || 1)); });
  $('[data-folyolar]').addEventListener('click', async ev => {
    const b = ev.target.closest('[data-fs]'); if (!b) return; const x = D.folyolar[+b.dataset.fs];
    if (S) {
      if (!confirm(`"${x.ad}" folyosu bu siparişten çıkarılsın mı?`)) return;
      try { const r = await api('siparis_folyo.php', { metod: 'POST', govde: { sid: S.id, eylem: 'sil', kid: x.kid } }); folyoYenile(r); if (r.uyari && r.uyari.length) bildir(r.uyari.join(' ')); }
      catch (er) { hata(er.message); }
    } else { D.folyolar.splice(+b.dataset.fs, 1); folyoCiz(); bilgiCiz(); }
  });
  $('[data-folyo-ekle]').onclick = async () => {
    const sel = $('[data-folyo-tur]'), tid = +sel.value, adet = Math.max(1, Math.min(100, +$('[data-folyo-adet]').value || 1));
    if (!tid) { sel.focus(); return; }
    const ad = sel.options[sel.selectedIndex].text;
    if (S) {
      try { folyoYenile(await api('siparis_folyo.php', { metod: 'POST', govde: { sid: S.id, eylem: 'ekle', tur_id: tid, adet } })); bildir(ad + ' eklendi'); }
      catch (er) { hata(er.message); }
    } else {
      const var_ = D.folyolar.find(x => x.tur_id === tid);
      if (var_) var_.adet = Math.min(100, var_.adet + adet); else D.folyolar.push({ tur_id: tid, ad, adet, urun: !!(D.urun && (D.urun.folyolar || []).some(y => y.tur_id === tid)) });
      folyoCiz(); bilgiCiz();
    }
    sel.value = ''; $('[data-folyo-adet]').value = 1;
  };
  function folyoYenile(r) { D.folyolar = (r.kalemler || []).map(k => ({ kid: k.id, tur_id: 0, ad: k.tur, adet: k.adet, durum: k.durum })); folyoCiz(); bilgiCiz(); }

  /* ---------- gorseller ---------- */
  const gKutu = $('[data-gorseller]'), birak = $('[data-birak]'), dosyaIn = $('[data-dosya]');
  function gorselCiz() {
    gKutu.innerHTML = D.gorseller.map((g, i) => `<figure class="sy-g">
        <a href="${e(g.url)}" target="_blank" rel="noopener"><img src="${e(g.url)}" alt="Sipariş görseli ${i + 1}"></a>
        <figcaption>${g.id ? `<span>${e(g.not || 'not yok')}</span>` : `<input placeholder="Not (örn. dekont, müşteri onayı)" value="${e(g.not)}" data-gn="${i}" maxlength="500">`}</figcaption>
        <button type="button" class="sy-x" data-gs="${i}" aria-label="Görseli kaldır">${ikon('arti')}</button>
        <button type="button" class="sy-ana-b${g.ana ? ' on' : ''}" data-ga="${i}" aria-pressed="${g.ana ? 'true' : 'false'}" title="Listede, personel ekranında ve WhatsApp'ta ürün resmi yerine bu görünür">${g.ana ? ikon('tik') + 'Ana görsel' : 'Ana görsel yap'}</button></figure>`).join('');
    const n = f.querySelector('[data-ana-not]'); if (n) n.hidden = !D.gorseller.length;
  }
  // Ana gorsel (migration 023): ikas resmi yerine gosterilir; ikas'tan yeniden cekim degistirmez. gid 0 = kaldir (ikas resmi)
  const gAna = (sid, gid) => { const fd = new FormData(); fd.append('siparis_id', sid); fd.append('eylem', 'ana'); fd.append('gorsel_id', gid); return api('siparis_gorselleri.php', { metod: 'POST', form: fd }); };
  const gEkle = async dosyalar => {
    for (const d of dosyalar) {
      if (!/^image\/(jpeg|png|webp)$/.test(d.type)) { hata('Yalnız JPG, PNG veya WebP.'); continue; }
      if (d.size > 6 * 1024 * 1024) { hata(d.name + ': 6 MB üzerinde.'); continue; }
      if (S) { // duzenlemede hemen yuklenir
        try { await gYukle(S.id, d, ''); bildir('Görsel eklendi'); } catch (er) { hata(er.message); }
      } else D.gorseller.push({ dosya: d, url: URL.createObjectURL(d), not: '' });
    }
    if (S) await gMevcut(); else gorselCiz();
  };
  const gYukle = (sid, d, not) => { const fd = new FormData(); fd.append('siparis_id', sid); fd.append('image', d, d.name || 'gorsel.png'); fd.append('not_metni', not); return api('siparis_gorselleri.php', { metod: 'POST', form: fd }); };
  async function gMevcut() {
    try {
      const r = await api('siparis_gorselleri.php?siparis_id=' + S.id);
      const l = Array.isArray(r) ? r : (r.gorseller || r.data || []);
      D.gorseller = l.map(g => ({ id: g.id, url: C.atolye + String(g.dosya_yolu || '').replace(/^\/+/, ''), not: g.not_metni || '', ana: +g.ana === 1 }));
      gorselCiz(); bilgiCiz();
    } catch (_) { }
  }
  gKutu.addEventListener('input', ev => { const i = ev.target.dataset.gn; if (i != null) D.gorseller[+i].not = ev.target.value; });
  gKutu.addEventListener('click', async ev => {
    const a = ev.target.closest('[data-ga]');
    if (a) {
      const g = D.gorseller[+a.dataset.ga], yeni = !g.ana;
      if (g.id) { // duzenleme: hemen kaydedilir
        a.disabled = true;
        try { await gAna(S.id, yeni ? g.id : 0); bildir(yeni ? 'Ana görsel seçildi' : 'Ana görsel kaldırıldı · ikas resmi kullanılacak'); await gMevcut(); } catch (er) { hata(er.message); a.disabled = false; }
      } else { D.gorseller.forEach(x => { x.ana = false; }); g.ana = yeni; gorselCiz(); }
      return;
    }
    const b = ev.target.closest('[data-gs]'); if (!b) return; const g = D.gorseller[+b.dataset.gs];
    if (g.id) { if (!confirm('Görsel siparişten silinsin mi?')) return; try { await api('siparis_gorselleri.php?id=' + g.id, { metod: 'DELETE' }); await gMevcut(); } catch (er) { hata(er.message); } }
    else { D.gorseller.splice(+b.dataset.gs, 1); gorselCiz(); }
  });
  birak.addEventListener('click', () => dosyaIn.click());
  birak.addEventListener('keydown', ev => { if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); dosyaIn.click(); } });
  dosyaIn.onchange = () => { gEkle([...dosyaIn.files]); dosyaIn.value = ''; };
  ['dragenter', 'dragover'].forEach(t => birak.addEventListener(t, ev => { ev.preventDefault(); birak.classList.add('on'); }));
  ['dragleave', 'drop'].forEach(t => birak.addEventListener(t, ev => { ev.preventDefault(); birak.classList.remove('on'); }));
  birak.addEventListener('drop', ev => gEkle([...ev.dataTransfer.files]));
  document.addEventListener('paste', ev => {
    if (ev.target.closest && ev.target.closest('input, textarea')) return;
    const d = [...(ev.clipboardData?.files || [])].filter(x => x.type.startsWith('image/'));
    if (d.length) { ev.preventDefault(); gEkle(d); }
  });

  /* ---------- ozet / mesaj ---------- */
  const hataEl = $('[data-hata]');
  function hata(t) { hataEl.textContent = t || ''; if (t) hataEl.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); }
  let bildirT; function bildir(t) { hataEl.textContent = ''; const b = $('[data-bilgi]'); b.dataset.msj = t; bilgiCiz(); clearTimeout(bildirT); bildirT = setTimeout(() => { delete b.dataset.msj; bilgiCiz(); }, 2600); }
  function bilgiCiz() {
    const b = $('[data-bilgi]'), secili = D.parcalar.filter(p => p.secili).length;
    const urun = D.urun ? D.urun.urun_tipi : D.elle ? ($('#sy-urun-tipi').value.trim() || '—') : (S ? S.urun_tipi : '—');
    b.innerHTML = `${b.dataset.msj ? `<p class="sy-msj">${ikon('tik')}${e(b.dataset.msj)}</p>` : ''}
      <dl><dt>Ürün</dt><dd>${e(urun)}</dd><dt>Parça</dt><dd>${secili || '—'}</dd><dt>Folyo</dt><dd>${D.folyolar.length ? D.folyolar.reduce((t, x) => t + (+x.adet || 1), 0) + ' adet' : '—'}</dd><dt>Görsel</dt><dd>${D.gorseller.length || '—'}</dd></dl>`;
  }
  $('#sy-urun-tipi').addEventListener('input', bilgiCiz);

  /* ---------- baslangic ---------- */
  const ymdTr = ymd => { const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(ymd || ''); return m ? `${m[3]}.${m[2]}.${m[1]}` : ''; };
  const ilk = {};
  if (S) {
    $('#sy-no').value = S.siparis_no; $('#sy-no').readOnly = true;
    $('#sy-cift').value = S.musteri_adi; $('#sy-tarih').value = S.etkinlik_tarihi || '';
    $('#sy-alici').value = S.alici_adi; $('#sy-tel').value = S.telefon; $('#sy-adres').value = S.adres; $('#sy-web').value = S.web_siparis_no;
    $('#sy-uyari').value = S.uyari_notu; $('#sy-notlar').value = S.notlar;
    D.metal = S.metal_renk || ''; D.oncelik = S.oncelik || 'normal';
    D.urun = S.urun; D.parcalar = S.parcalar.map(p => ({ ...p, secili: true }));
    if (S.urun && Array.isArray(S.urun.parcalar)) S.urun.parcalar.forEach(p => { if (!D.parcalar.some(x => x.id === p)) D.parcalar.push({ id: p, ad: p, secili: false, bitti: false }); }); // urunde olup sipariste olmayan parca: yeniden eklenebilsin
    D.folyolar = S.folyolar;
    if (!S.urun) { $('#sy-urun-tipi').value = S.urun_tipi; }
    gMevcut();
  } else {
    $('#sy-no').value = C.siradaki_no;
    if (C.metal.length === 1) D.metal = C.metal[0].deger;
  }
  hapCiz($('[data-metal]'), C.metal, D.metal, 'metal');
  hapCiz($('[data-oncelik]'), ONCELIK, D.oncelik, 'oncelik');
  if (S && !S.urun) D.elle = true; // eski / elle siparis: ad duzenlenebilir, istenirse ikas urunu secilir
  urunCiz(); parcaCiz(); folyoCiz(); gorselCiz(); bilgiCiz();
  // ilk degerler (duzenlemede yalniz degisen alan gonderilir)
  const alanlar = { musteri_adi: '#sy-cift', etkinlik_tarihi: '#sy-tarih', alici_adi: '#sy-alici', telefon: '#sy-tel', adres: '#sy-adres', web_siparis_no: '#sy-web', uyari_notu: '#sy-uyari', notlar: '#sy-notlar', durum_id: '#sy-durum', atanan_kullanici_id: '#sy-atanan', etiket_sablon_id: '#sy-etiket', urun_tipi: '#sy-urun-tipi' };
  Object.entries(alanlar).forEach(([k, s]) => { ilk[k] = $(s).value; });
  ilk.metal_renk = D.metal; ilk.oncelik = D.oncelik;

  /* ---------- kaydet ---------- */
  f.addEventListener('submit', async ev => {
    ev.preventDefault(); hata('');
    const cift = $('#sy-cift').value.trim().replace(/\s+/g, ' ');
    const no = $('#sy-no').value.trim();
    if (!D.urun && !D.elle && !S) { hata('Ürünü listeden seç (ya da "Ürün adını elle yaz").'); ara.focus(); return; }
    if (D.elle && !D.urun && !$('#sy-urun-tipi').value.trim()) { hata('Ürün adını yaz.'); $('#sy-urun-tipi').focus(); return; }
    if (!cift) { hata('Çift isimlerini yaz.'); $('#sy-cift').focus(); return; }
    let ciftD = cift.replace(/\s*(\+|\bve\b)\s*/i, ' & ');
    if (!/&/.test(ciftD)) { hata('Çift isimlerinde & olmalı. Örn: Ayşe & Mehmet'); $('#sy-cift').focus(); return; }
    ciftD = ciftD.replace(/\s*&\s*/, ' & '); $('#sy-cift').value = ciftD;
    if (!no) { hata('Sipariş no boş olamaz.'); $('#sy-no').focus(); return; }
    if (!D.metal) { hata('Konsept rengini seç.'); $('[data-metal] button')?.focus(); return; }
    if (D.urun && D.urun.uretim && D.parcalar.length && !D.parcalar.some(p => p.secili)) { hata('En az bir parça seçili olmalı.'); return; }

    const tarih = $('#sy-tarih').value;
    const deger = {
      musteri_adi: ciftD, etkinlik_tarihi: tarih, alici_adi: $('#sy-alici').value.trim(), telefon: $('#sy-tel').value.trim(), adres: $('#sy-adres').value.trim(),
      web_siparis_no: $('#sy-web').value.trim(), uyari_notu: $('#sy-uyari').value.trim(), notlar: $('#sy-notlar').value.trim(),
      durum_id: $('#sy-durum').value, atanan_kullanici_id: $('#sy-atanan').value, etiket_sablon_id: $('#sy-etiket').value,
      metal_renk: D.metal, oncelik: D.oncelik, urun_tipi: $('#sy-urun-tipi').value.trim(),
    };
    const detay = (ciftD + (tarih ? ' ' + ymdTr(tarih) : '')).trim();
    const adimlar = {}; D.parcalar.filter(p => p.secili).forEach(p => { adimlar[p.id] = false; });
    const btn = $('[data-kaydet]'), eskiB = btn.innerHTML; btn.disabled = true; btn.textContent = 'Kaydediliyor…';
    try {
      let sid, r;
      if (S) {
        const p = { id: S.id };
        Object.keys(deger).forEach(k => { if (k === 'urun_tipi' || (k === 'durum_id' && !deger[k])) return; if (String(deger[k]) !== String(ilk[k] ?? '')) p[k] = deger[k]; });
        if (!D.urun && D.elle && deger.urun_tipi && deger.urun_tipi !== ilk.urun_tipi) p.urun_tipi = deger.urun_tipi;
        if (p.musteri_adi !== undefined || p.etkinlik_tarihi !== undefined) p.detaylar = detay;
        if (D.urun && D.urun.id !== S.ikas_urun_id) p.ikas_urun_id = D.urun.id;
        if (D.parcaDegisti && D.parcalar.length) p.adimlar_duzenle = adimlar;
        if (Object.keys(p).length === 1) { bildir('Değişiklik yok'); btn.disabled = false; btn.innerHTML = eskiB; return; }
        if (p.oncelik === undefined) p.oncelik = D.oncelik; // API genel guncellemede en az bir alan ister (ayni deger: gecmise yazilmaz)
        r = await api('siparisler.php', { metod: 'PUT', govde: p });
        sid = S.id;
      } else {
        const p = {
          siparis_no: no, musteri_adi: ciftD, detaylar: detay, etkinlik_tarihi: tarih || '',
          urun_tipi: D.urun ? D.urun.urun_tipi : deger.urun_tipi, ikas_urun_id: D.urun ? D.urun.id : undefined,
          oncelik: D.oncelik, durum_id: +deger.durum_id || C.hazirlaniyor, atanan_kullanici_id: deger.atanan_kullanici_id || null,
          uyari_notu: deger.uyari_notu, notlar: deger.notlar, web_siparis_no: deger.web_siparis_no, alici_adi: deger.alici_adi, telefon: deger.telefon, adres: deger.adres,
          metal_renk: D.metal, etiket_sablon_id: deger.etiket_sablon_id || null,
          adimlar, folyo_listesi: D.folyolar.map(x => ({ tur_id: x.tur_id, adet: x.adet })),
        };
        r = await api('siparisler.php', { metod: 'POST', govde: p });
        sid = r.id;
        const gh = [];
        for (let i = 0; i < D.gorseller.length; i++) {
          btn.textContent = `Görsel yükleniyor ${i + 1}/${D.gorseller.length}…`;
          try {
            const y = await gYukle(sid, D.gorseller[i].dosya, D.gorseller[i].not);
            if (D.gorseller[i].ana && y.id) await gAna(sid, y.id);
          } catch (er) { gh.push(er.message); }
        }
        if (gh.length) r.gorsel_hata = gh;
      }
      tamam(sid, r);
    } catch (er) { hata(er.message); btn.disabled = false; btn.innerHTML = eskiB; }
  });

  function tamam(sid, r) {
    const u = r.urun || {}, uy = [];
    if (u.hata) uy.push(u.hata);
    if (u.parca_eksik) uy.push('Ürünün parçaları tanımlı değil; Ürün eşlemeden parçalarını gir.');
    if (r.gorsel_hata) uy.push('Bazı görseller yüklenmedi: ' + r.gorsel_hata.join(', '));
    const k = document.querySelector('[data-tamam]');
    f.hidden = true; k.hidden = false;
    k.innerHTML = `<section class="sy-kutu sy-bitti">
      <span class="sy-bitti-ik">${ikon('tik')}</span>
      <h2>${S ? 'Sipariş güncellendi' : 'Sipariş kaydedildi'}</h2>
      <p><b>${e($('#sy-no').value)}</b> · ${e($('#sy-cift').value)}</p>
      ${uy.length ? `<ul class="sy-uyarilar">${uy.map(x => `<li>${e(x)}</li>`).join('')}</ul>` : ''}
      <div class="sy-kaydet"><a class="dg" href="${e(C.liste)}">Siparişlere dön</a><a class="dg" href="${e(C.yeni)}?id=${sid}">Düzenle</a>${S ? '' : `<a class="dg dg--ana" href="${e(C.yeni)}">${ikon('arti')}Yeni sipariş</a>`}</div>
    </section>`;
    window.scrollTo({ top: 0 });
  }
})();
