/* Yeni urun (ikas) ekrani. Sunucu: urun-ekle.php?api=... */
(() => {
  'use strict';
  const kok = document.getElementById('ue'); if (!kok) return;
  const API = kok.dataset.api, CSRF = kok.dataset.csrf;
  const govde = document.getElementById('ue-govde'), msjEl = kok.querySelector('.ue-msj');
  let V = { taslaklar: [], setler: [], kategoriler: [], durumlar: {} };

  const e = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const tl = n => n == null || n === '' ? '—' : Number(n).toLocaleString('tr-TR', { maximumFractionDigits: 2 }) + ' ₺';
  const sayi = v => v == null || v === '' ? '' : String(+v);
  const resimUrl = (id, f, k) => `${API}?api=resim&id=${id}&f=${encodeURIComponent(f)}${k ? '&k=' + k : ''}`;
  let msjT;
  function msj(t, tur = '') { msjEl.textContent = t; msjEl.className = 'ue-msj' + (tur ? ' ue-msj--' + tur : ''); msjEl.hidden = !t; clearTimeout(msjT); if (t && tur !== 'hata') msjT = setTimeout(() => { msjEl.hidden = true; }, 6000); }

  async function iste(api, { govde: g, form, get } = {}) {
    const o = { method: get ? 'GET' : 'POST', credentials: 'same-origin', headers: { 'X-CSRF-Token': CSRF, Accept: 'application/json' } };
    if (form) o.body = form; else if (g) { o.headers['Content-Type'] = 'application/json'; o.body = JSON.stringify(g); }
    const r = await fetch(`${API}?api=${api}`, o);
    let j = null; try { j = await r.json(); } catch (_) { }
    if (!r.ok || !j || !j.ok) throw new Error((j && (j.hata || j.error)) || `Bağlantı hatası (${r.status})`);
    return j;
  }
  const getir = (q) => iste(q, { get: true });

  /* Resimler tarayicida kucultulur (en uzun kenar 2400 px, JPEG) ve tek tek yuklenir: sunucu yukleme sinirina takilmaz. */
  async function kucult(d) {
    try {
      const bmp = await createImageBitmap(d), o = Math.min(1, 2400 / Math.max(bmp.width, bmp.height));
      if (o === 1 && d.size < 1.8e6 && d.type === 'image/jpeg') { bmp.close(); return d; }
      const c = document.createElement('canvas'); c.width = Math.round(bmp.width * o); c.height = Math.round(bmp.height * o);
      const x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(bmp, 0, 0, c.width, c.height); bmp.close();
      let b = null; for (const q of [0.9, 0.8, 0.7]) { b = await new Promise(r => c.toBlob(r, 'image/jpeg', q)); if (!b || b.size < 1.9e6) break; } // sunucu siniri 2 MB
      return b ? new File([b], d.name.replace(/\.[a-z0-9]+$/i, '') + '.jpg', { type: 'image/jpeg' }) : d;
    } catch (_) { return d; }
  }
  async function resimYukle(id, dosyalar, bilgi) {
    const hata = [];
    for (let i = 0; i < dosyalar.length; i++) {
      bilgi(`Resim yükleniyor ${i + 1}/${dosyalar.length}…`);
      const fd = new FormData(); fd.append('id', id); const k = await kucult(dosyalar[i]); fd.append('resim[]', k, k.name);
      try { const r = await iste('resim_ekle', { form: fd }); hata.push(...r.hata); } catch (er) { hata.push(dosyalar[i].name + ': ' + er.message); }
    }
    return hata;
  }

  async function yukle() { V = await getir('liste'); }
  const katAd = ids => (ids || []).map(id => (V.kategoriler.find(k => k.id === id) || {}).ad).filter(Boolean);
  const katOzet = ids => { const a = katAd(ids); return a.length ? a[0] + (a.length > 1 ? ` +${a.length - 1}` : '') : '—'; };
  /* Secilen kategorilerden standart bilgiler: her alan oncelik sirasinda (V.kategoriler zaten sirali) ilk dolu kategoriden. Sunucu ue_kat_varsayilan ile ayni. */
  function varsayilan(ids) {
    const o = {};
    for (const k of V.kategoriler) {
      if (!ids.includes(k.id)) continue;
      for (const f of ['sku_onek', 'desi', 'secenek_set_id']) if (o[f] == null && k[f] != null && k[f] !== '' && (f !== 'secenek_set_id' || set(k[f]))) o[f] = { v: k[f], k: k.ad };
      if (!o.set_icerikten && +k.set_icerikten) o.set_icerikten = { v: 1, k: k.ad };
    }
    return o;
  }
  const set = id => V.setler.find(s => s.id === id);

  /* ---------------- kategori agaci (ana kategori > alt kategoriler; ikas parentId) ---------------- */
  const nz = s => String(s ?? '').toLocaleLowerCase('tr').replace(/[çğıöşüâî]/g, c => ({ ç: 'c', ğ: 'g', ı: 'i', ö: 'o', ş: 's', ü: 'u', â: 'a', î: 'i' }[c])).replace(/['’`]/g, '');
  function katAgacHtml(ad, secili) {
    const var_ = new Set(V.kategoriler.map(k => k.id)), cocuk = {};
    V.kategoriler.forEach(k => { const u = k.ust && var_.has(k.ust) ? k.ust : ''; (cocuk[u] = cocuk[u] || []).push(k); });
    const altta = k => (cocuk[k.id] || []).some(c => secili.includes(c.id) || altta(c));
    const dal = k => {
      const alt = cocuk[k.id] || [], acik = altta(k);
      return `<div class="ue-dal" data-ara="${e(nz(k.ad))}"><div class="ue-dal-bas">${alt.length ? `<button type="button" class="ue-ac" aria-expanded="${acik}" aria-label="${e(k.ad)}: alt kategoriler">${acik ? '▾' : '▸'}</button>` : '<span class="ue-ac-bos"></span>'}
        <label class="ue-kcip${+k.haric ? ' ue-kcip--genel' : ''}"><input type="checkbox" name="${ad}" value="${e(k.id)}" ${secili.includes(k.id) ? 'checked' : ''}><span>${e(k.ad)}</span></label>${alt.length ? '<small class="ue-dal-say" data-say></small>' : ''}</div>
        ${alt.length ? `<div class="ue-dal-alt" ${acik ? '' : 'hidden'}>${alt.map(dal).join('')}</div>` : ''}</div>`;
    };
    return `<div class="ue-agac">${(cocuk[''] || []).map(dal).join('')}</div>`;
  }
  function baglaAgac(kap, araEl) {
    const ac = (d, v) => { const b = d.querySelector(':scope > .ue-dal-bas .ue-ac'), alt = d.querySelector(':scope > .ue-dal-alt'); if (!b) return; alt.hidden = !v; b.setAttribute('aria-expanded', v); b.textContent = v ? '▾' : '▸'; };
    const say = () => kap.querySelectorAll('.ue-dal').forEach(d => {
      const s2 = d.querySelector(':scope > .ue-dal-bas [data-say]'); if (!s2) return;
      const alt = d.querySelector(':scope > .ue-dal-alt'), n = alt.querySelectorAll('input:checked').length;
      s2.textContent = alt.querySelectorAll(':scope > .ue-dal').length + ' alt' + (n ? ` · ${n} seçili` : ''); s2.classList.toggle('on', !!n);
    });
    kap.addEventListener('click', ev => { const b = ev.target.closest('.ue-ac'); if (b) ac(b.closest('.ue-dal'), b.getAttribute('aria-expanded') !== 'true'); });
    kap.addEventListener('change', say);
    if (araEl) {
      araEl.oninput = () => {
        const q = nz(araEl.value.trim());
        const gez = (d, ust) => {
          const kendi = !q || ust || d.dataset.ara.includes(q) || d.querySelector(':scope > .ue-dal-bas input').checked;
          let alt = false; d.querySelectorAll(':scope > .ue-dal-alt > .ue-dal').forEach(c => { if (gez(c, q && d.dataset.ara.includes(q))) alt = true; });
          d.hidden = !(kendi || alt); if (q) ac(d, alt); return kendi || alt;
        };
        kap.querySelectorAll('.ue-agac > .ue-dal').forEach(d => gez(d, false));
        if (!q) kap.querySelectorAll('.ue-dal').forEach(d => ac(d, !!d.querySelector(':scope > .ue-dal-alt input:checked')));
      };
      araEl.addEventListener('keydown', ev => { if (ev.key === 'Enter') ev.preventDefault(); });
    }
    say();
    return { isaretle(ids) { kap.querySelectorAll('input[type=checkbox]').forEach(c => { c.checked = ids.includes(c.value); }); kap.querySelectorAll('.ue-dal').forEach(d => ac(d, !!d.querySelector(':scope > .ue-dal-alt input:checked'))); say(); } };
  }

  /* ---------------- benzer urun secici (ikas katalogu; resimler ikas CDN'inden) ---------------- */
  let kaynakL = null;
  const kaynaklar = async () => kaynakL || (kaynakL = (await getir('kaynaklar')).liste);
  const kaynakKart = (u, ek = '') => `<span class="ue-kyn-kart">${u.img ? `<img src="${e(u.img)}" alt="" loading="lazy">` : '<span class="ue-kyn-bos"></span>'}<span class="ue-kyn-g"><b>${e(u.ad)}</b><small>${e(u.sku)} · ${tl(u.ind || u.fiyat)}${u.ind ? ` <s>${tl(u.fiyat)}</s>` : ''}${(u.kat || []).length ? ' · ' + e(katOzet(u.kat)) : ''}</small></span>${ek}</span>`;
  function kaynakSecici(kap, onSec) {
    kap.hidden = false;
    kap.innerHTML = `<input type="search" placeholder="Ürün adı ya da kodu ara (örn. 41 şakayık, CKS-354)…" data-kyn-ara aria-label="Benzer ürün ara"><ul class="ue-kyn-liste"><li class="ue-ipucu">Yükleniyor…</li></ul>`;
    const ara = kap.querySelector('[data-kyn-ara]'), ul = kap.querySelector('ul'); let L = [];
    const ciz3 = () => {
      const q = nz(ara.value.trim()).split(/\s+/).filter(Boolean);
      const S = L.filter(u => { const t = nz(u.ad + ' ' + u.sku); return q.every(w => t.includes(w)); }).slice(0, 30);
      ul.innerHTML = S.length ? S.map(u => `<li><button type="button" data-kyn="${e(u.id)}">${kaynakKart(u)}</button></li>`).join('') : '<li class="ue-ipucu">Eşleşen ürün yok.</li>';
    };
    ara.oninput = ciz3; ara.addEventListener('keydown', ev => { if (ev.key === 'Enter') ev.preventDefault(); });
    ul.onclick = ev => { const b = ev.target.closest('[data-kyn]'); if (b) { kap.hidden = true; onSec(L.find(u => u.id === b.dataset.kyn)); } };
    kaynaklar().then(x => { L = x; ciz3(); }).catch(er => { ul.innerHTML = `<li class="ue-hata">${e(er.message)}</li>`; });
    setTimeout(() => ara.focus(), 0);
  }
  const seriBul = sku => { const m = /^(KYH-[A-Z]+)-/.exec(String(sku || '').toUpperCase()); return m && (V.seriler || {})[m[1]] ? m[1] : ''; };

  /* ---------------- yonlendirme ---------------- */
  function git(h) { if (location.hash !== '#' + h) location.hash = h; else ciz(); }
  window.addEventListener('hashchange', ciz);
  kok.addEventListener('click', ev => { const b = ev.target.closest('[data-git]'); if (b) { ev.preventDefault(); git(b.dataset.git); } });
  async function ciz() {
    const h = location.hash.slice(1);
    try {
      if (h === 'yeni') return yeniCiz();
      if (h === 'toplu') return topluCiz();
      if (h === 'ayar') return await ayarCiz();
      const m = /^t(\d+)$/.exec(h); if (m) return await detayCiz(+m[1]);
      listeCiz();
    } catch (er) { govde.innerHTML = `<p class="ue-bos">${e(er.message)}</p>`; }
  }

  /* ---------------- liste ---------------- */
  function listeCiz() {
    const T = V.taslaklar;
    let h = '';
    if (!V.kilavuz_var) h += `<div class="ue-not">Yazım kılavuzu henüz yüklenmedi. GPT sohbetinden aldığın .md dosyasını <a href="ayarlar.php#urun-icerik/urun-ekle">Ayarlar › Ürün & İçerik</a>'ten ekle; içerikler senin üslubunla yazılsın.</div>`;
    if (V.set_hata) h += `<div class="ue-not">Kişiselleştirme setleri okunamadı: ${e(V.set_hata)}</div>`;
    if (!T.length) h += `<div class="ue-bos"><p>Henüz ürün yok.</p><button class="dg dg--ana" data-git="yeni">+ İlk ürünü ekle</button></div>`;
    else {
      const say = {}; T.forEach(t => { say[t.durum] = (say[t.durum] || 0) + 1; });
      h += `<div class="sekme" role="tablist" aria-label="Duruma göre"><button type="button" class="${listeFiltre ? '' : 'on'}" data-f="">Tümü <b>${T.length}</b></button>${Object.keys(V.durumlar).filter(k => say[k]).map(k => `<button type="button" class="${listeFiltre === k ? 'on' : ''}" data-f="${e(k)}">${e(V.durumlar[k])} <b>${say[k]}</b></button>`).join('')}</div>`;
    }
    const bekleyen = T.filter(t => t.durum === 'taslak' && t.baslik), hazir = T.filter(t => t.durum === 'hazir');
    if (bekleyen.length > 1) h += `<div class="ue-serit"><span><b>${bekleyen.length}</b> ürün kontrol bekliyor</span><a class="dg dg--yumusak" href="#t${bekleyen[0].id}">Kontrole başla →</a><small class="ue-soluk">her üründe "✓ ve sıradaki" ile sırayla geç</small></div>`;
    if (hazir.length && V.ikas_yazabilir) h += `<div class="ue-serit"><span><b>${hazir.length}</b> ürün gönderime hazır</span>${yayinKutu('data-t-yayinla')}<button type="button" class="dg dg--ana" data-toplu-gonder>Hepsini ikas'a gönder</button></div>`;
    const L = listeFiltre ? T.filter(t => t.durum === listeFiltre) : T;
    if (T.length) h += '<div class="ue-liste">' + L.map(t => `
      <a class="ue-kart" href="#t${t.id}">
        <span class="ue-kapak">${t.kapak ? `<img src="${resimUrl(t.id, t.kapak, 360)}" alt="" loading="lazy">` : ''}</span>
        <span class="ue-kart-g">
          <b>${e(t.baslik || 'İçerik bekliyor')}</b>
          <small>${e(t.sku || '')} · ${e(katOzet(t.kategori_idleri))} · ${tl(t.indirimli_fiyat || t.fiyat)}</small>
          <span class="cip ue-d--${e(t.durum)}">${e(V.durumlar[t.durum] || t.durum)}</span>
        </span>
      </a>`).join('') + '</div>';
    govde.innerHTML = h;
    govde.querySelectorAll('.sekme [data-f]').forEach(b => { b.onclick = () => { listeFiltre = b.dataset.f; listeCiz(); }; });
    const tg = govde.querySelector('[data-toplu-gonder]');
    if (tg) tg.onclick = async () => {
      const yk = govde.querySelector('[data-t-yayinla]'), yay = !!(yk && yk.checked), H = V.taslaklar.filter(t => t.durum === 'hazir');
      if (!confirm(`${H.length} ürün ikas'a gönderilsin mi? ${yay ? 'Hepsi HEMEN YAYINLANIR (' + V.yayin.kanallar.join(', ') + ').' : 'Hepsi GİZLİ açılır; ikas panelinde kontrol edip sen yayınlarsın.'}\n\n${H.map(t => '• ' + t.sku + ' ' + t.baslik).join('\n')}\n\nGönderdikten sonra bu ekrandan değiştirilemez. Sayfa açık kalsın (ürün başına 1–2 dk).`)) return;
      tg.disabled = true; let ok = 0; const sorun = [];
      for (let i = 0; i < H.length; i++) {
        tg.innerHTML = `<span class="ue-don" aria-hidden="true"></span> Gönderiliyor ${i + 1}/${H.length}…`;
        try { const r = await iste('gonder', { govde: { id: H[i].id, yayinla: yay } }); ok++; const ik = (r.taslak.icerik || {}).ikas || {}; if ((ik.eksik || []).length) sorun.push(`${H[i].sku}: eksik — ${ik.eksik.join(' · ')}`); }
        catch (er) { sorun.push(`${H[i].sku}: ${er.message}`); }
      }
      await yukle(); listeCiz();
      msj(`${ok}/${H.length} ürün ikas'ta ${yay ? 'açıldı ve yayında' : 'gizli açıldı'}.` + (sorun.length ? ' Sorunlar: ' + sorun.join(' | ') : ''), sorun.length ? 'hata' : 'tamam');
    };
  }

  /* ---------------- toplu ekleme ---------------- */
  /* Her satir bir urun: resimler + (benzer urun YA DA kategori) + fark/anlatim + fiyat. Kaydedince sirayla taslak acilir, resimler yuklenir, istenirse yapay zeka yazar. */
  let TP = [];
  const tpYeni = () => ({ dosyalar: [], kaynak: null, kat: [], metin: '', fiyat: '', ind: '', katAcik: false });
  function topluCiz() {
    if (!TP.length) TP = [tpYeni()];
    govde.innerHTML = `
    <div class="ue-geri"><a href="#">← Ürünler</a></div>
    <section class="ue-panel ue-tp">
      <h2>Toplu ürün ekle</h2>
      <p class="ue-ipucu">Fotoğrafları bir seferde bırak: her fotoğraf bir ürün satırı olur; aynı ürünün diğer fotoğraflarını <b>↑ üsttekine kat</b> ile birleştir. Her ürüne <b>benzer ürün</b> seç (kategori, fiyat, özel alanlar, ad ve açıklama oradan gelir) ya da kategori seçip ürünü anlat.</p>
      <label class="ue-birak" tabindex="0" data-tp-birak><input type="file" accept="image/jpeg,image/png,image/webp" multiple hidden><b>Fotoğrafları buraya bırak ya da seç</b><small>her fotoğraf yeni satır · sonra birleştirebilirsin</small></label>
      <div class="ue-tp-satirlar"></div>
      <div class="ue-dugmeler"><button type="button" class="dg dg--sade" data-tp-ekle>+ Boş satır</button></div>
      <label class="ue-tp-ai"><input type="checkbox" data-tp-ai checked> Kaydedince ad ve açıklamayı yapay zekâyla yaz / farkı uygula <small>(ürün başına küçük OpenAI ücreti)</small></label>
      <p class="ue-hata" role="alert"></p>
      <div class="ue-dugmeler"><button type="button" class="dg" data-tp-temizle>Temizle</button><span class="bosluk"></span><button type="button" class="dg dg--ana" data-tp-kaydet></button></div>
      <ol class="ue-tp-sonuc" hidden></ol>
    </section>`;
    const P = govde.querySelector('.ue-tp'), kap = P.querySelector('.ue-tp-satirlar'), inp = P.querySelector('[data-tp-birak] input'), bir = P.querySelector('[data-tp-birak]');
    const resimOk = d => /^image\/(jpeg|png|webp)$/.test(d.type);
    const ekleSatir = fl => { [...fl].filter(resimOk).forEach(d => { const bos = TP.find(x => !x.dosyalar.length && !x.metin && !x.kaynak); const sat = bos || (TP.push(tpYeni()), TP[TP.length - 1]); sat.dosyalar.push({ d, url: URL.createObjectURL(d) }); }); satirlar(); };
    inp.onchange = () => { ekleSatir(inp.files); inp.value = ''; };
    bir.addEventListener('keydown', ev => { if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); inp.click(); } });
    ['dragenter', 'dragover'].forEach(t => bir.addEventListener(t, ev => { ev.preventDefault(); bir.classList.add('on'); }));
    ['dragleave', 'drop'].forEach(t => bir.addEventListener(t, ev => { ev.preventDefault(); bir.classList.remove('on'); }));
    bir.addEventListener('drop', ev => ekleSatir(ev.dataTransfer.files));
    P.querySelector('[data-tp-ekle]').onclick = () => { TP.push(tpYeni()); satirlar(); };
    P.querySelector('[data-tp-temizle]').onclick = () => { if (TP.some(x => x.dosyalar.length || x.metin) && !confirm('Tüm satırlar temizlensin mi?')) return; TP = [tpYeni()]; satirlar(); };
    const kBtn = P.querySelector('[data-tp-kaydet]');
    function satirlar() {
      kBtn.textContent = `${TP.length} ürünü kaydet →`;
      kap.innerHTML = TP.map((x, i) => `
      <div class="ue-tp-satir" data-i="${i}">
        <div class="ue-tp-no">${i + 1}</div>
        <div class="ue-tp-resim">
          ${x.dosyalar.map((d, j) => `<figure><img src="${d.url}" alt="">${j === 0 ? '<span class="ue-kapak-r">Kapak</span>' : ''}<button type="button" data-r-sil="${j}" aria-label="Resmi çıkar">✕</button></figure>`).join('')}
          <label class="ue-tp-rek"><input type="file" accept="image/jpeg,image/png,image/webp" multiple hidden data-r-ekle>+ resim</label>
          ${i ? '<button type="button" class="dg dg--sade ue-tp-kat" data-kat-ust title="Bu satırın resimlerini üstteki ürüne ekler">↑ üsttekine kat</button>' : ''}
        </div>
        <div class="ue-tp-bilgi">
          ${x.kaynak ? kaynakKart(x.kaynak, '<span class="ue-kyn-dug"><button type="button" class="dg dg--sade" data-kyn-degis>Değiştir</button><button type="button" class="dg dg--sade" data-kyn-kaldir aria-label="Benzer ürünü kaldır">✕</button></span>')
            : `<div class="ue-dugmeler ue-tp-sec"><button type="button" class="dg dg--yumusak" data-kyn-degis>Benzer ürün seç</button><button type="button" class="dg dg--sade" data-kat-ac>${x.kat.length ? 'Kategori: ' + e(katOzet(x.kat)) : 'ya da kategori seç'}</button></div>`}
          ${x.kaynak && i < TP.length - 1 ? '<button type="button" class="ue-tp-alta" data-kyn-alta>Bu benzer ürünü alttaki boş satırlara da ver</button>' : ''}
          <div class="ue-kyn-secici" data-kyn-secici hidden></div>
          ${!x.kaynak && x.katAcik ? `<div class="ue-tp-katlar"><input type="search" placeholder="Kategori ara…" data-kat-ara><div class="ue-katlar">${katAgacHtml('k' + i, x.kat)}</div></div>` : ''}
          <textarea rows="2" maxlength="6000" data-metin placeholder="${x.kaynak ? 'Farkı yaz: beyaz yerine pembe şakayık · 61\'li…' : 'Ürünü anlat: içinde neler var, renk, adet, kutu/tepsi, kişiselleştirme…'}">${e(x.metin)}</textarea>
          <div class="ue-sira"><label>Satış fiyatı (₺)<input data-fiyat inputmode="decimal" value="${e(x.fiyat)}" placeholder="${x.kaynak && x.kaynak.fiyat != null ? e(sayi(x.kaynak.fiyat)) + ' (benzer)' : ''}"></label><label>İndirimli (₺)<input data-ind inputmode="decimal" value="${e(x.ind)}" placeholder="${x.kaynak && x.kaynak.ind != null ? e(sayi(x.kaynak.ind)) + ' (benzer)' : ''}"></label></div>
        </div>
        <button type="button" class="ue-tp-sil" data-satir-sil aria-label="${i + 1}. satırı sil">✕</button>
      </div>`).join('');
      kap.querySelectorAll('.ue-tp-katlar').forEach(k => baglaAgac(k.querySelector('.ue-katlar'), k.querySelector('[data-kat-ara]')));
    }
    kap.addEventListener('input', ev => {
      const r = ev.target.closest('.ue-tp-satir'); if (!r) return; const x = TP[+r.dataset.i];
      if (ev.target.matches('[data-metin]')) x.metin = ev.target.value;
      if (ev.target.matches('[data-fiyat]')) x.fiyat = ev.target.value;
      if (ev.target.matches('[data-ind]')) x.ind = ev.target.value;
    });
    kap.addEventListener('change', ev => {
      const r = ev.target.closest('.ue-tp-satir'); if (!r) return; const i = +r.dataset.i, x = TP[i];
      if (ev.target.matches('[data-r-ekle]')) { [...ev.target.files].filter(resimOk).forEach(d => x.dosyalar.push({ d, url: URL.createObjectURL(d) })); satirlar(); }
      if (ev.target.matches('.ue-tp-katlar input[type=checkbox]')) { x.kat = [...r.querySelectorAll('.ue-tp-katlar input[type=checkbox]:checked')].map(c => c.value); const b = r.querySelector('[data-kat-ac]'); if (b) b.textContent = x.kat.length ? 'Kategori: ' + katOzet(x.kat) : 'ya da kategori seç'; }
    });
    kap.addEventListener('click', ev => {
      const r = ev.target.closest('.ue-tp-satir'); if (!r) return; const i = +r.dataset.i, x = TP[i], b = ev.target.closest('button'); if (!b) return;
      if (b.matches('[data-r-sil]')) { x.dosyalar.splice(+b.dataset.rSil, 1); satirlar(); }
      else if (b.matches('[data-kat-ust]')) { TP[i - 1].dosyalar.push(...x.dosyalar); if (!TP[i - 1].metin && x.metin) TP[i - 1].metin = x.metin; TP.splice(i, 1); satirlar(); }
      else if (b.matches('[data-satir-sil]')) { if ((x.dosyalar.length || x.metin) && !confirm(`${i + 1}. satır silinsin mi?`)) return; TP.splice(i, 1); if (!TP.length) TP = [tpYeni()]; satirlar(); }
      else if (b.matches('[data-kyn-degis]')) kaynakSecici(r.querySelector('[data-kyn-secici]'), u => { x.kaynak = u; x.katAcik = false; satirlar(); });
      else if (b.matches('[data-kyn-kaldir]')) { x.kaynak = null; satirlar(); }
      else if (b.matches('[data-kyn-alta]')) { let n = 0; TP.slice(i + 1).forEach(y => { if (!y.kaynak && !y.kat.length) { y.kaynak = x.kaynak; n++; } }); satirlar(); msj(n ? `${n} satıra verildi.` : 'Alttaki satırların hepsinde zaten benzer ürün ya da kategori var.'); }
      else if (b.matches('[data-kat-ac]')) { x.katAcik = !x.katAcik; satirlar(); }
    });
    kBtn.onclick = async () => {
      const hata = P.querySelector('.ue-hata'); hata.textContent = '';
      const dolu = TP.filter(x => x.dosyalar.length || x.metin.trim() || x.kaynak || x.kat.length);
      if (!dolu.length) return void (hata.textContent = 'Önce fotoğraf ekle.');
      for (const [i, x] of TP.entries()) {
        if (!dolu.includes(x)) continue;
        const n = `${i + 1}. satır: `;
        if (!x.dosyalar.length) return void (hata.textContent = n + 'resim yok.');
        if (!x.kaynak && !x.kat.length) return void (hata.textContent = n + 'benzer ürün ya da kategori seç.');
        if (x.metin.trim().length < (x.kaynak ? 3 : 10)) return void (hata.textContent = n + (x.kaynak ? 'farkı yaz.' : 'ürünü birkaç cümleyle anlat.'));
        if (!x.kaynak && !x.fiyat.trim()) return void (hata.textContent = n + 'satış fiyatını gir.');
        if (!x.kaynak && !varsayilan(x.kat).sku_onek) return void (hata.textContent = n + 'seçilen kategorilerde kod serisi yok (Ayarlar › Kategori standartları) — benzer ürün seç ya da başka kategori ekle.');
      }
      const ai = P.querySelector('[data-tp-ai]').checked;
      if (!confirm(`${dolu.length} ürün taslak olarak kaydedilsin mi?` + (ai ? `\n\nArdından her biri için yapay zekâ çalışır (${dolu.length} istek, ürün başına küçük OpenAI ücreti; ürün başına ~30–60 sn).` : '') + '\n\nBitene kadar sayfa açık kalsın.')) return;
      kBtn.disabled = true; P.querySelectorAll('.ue-tp-satirlar button, .ue-tp-satirlar input, .ue-tp-satirlar textarea, [data-tp-ekle], [data-tp-temizle]').forEach(el => { el.disabled = true; });
      const sonuc = P.querySelector('.ue-tp-sonuc'); sonuc.hidden = false; sonuc.innerHTML = dolu.map(x => `<li>${e(x.kaynak ? x.kaynak.ad : katOzet(x.kat))} — <span>bekliyor</span></li>`).join('');
      const acilan = [];
      for (const [j, x] of dolu.entries()) {
        const li = sonuc.children[j].querySelector('span'), yaz = t => { li.textContent = t; kBtn.textContent = `${j + 1}/${dolu.length}: ${t}`; };
        try {
          yaz('taslak açılıyor…');
          const fd = new FormData(); fd.append('kaba_metin', x.metin.trim());
          if (x.fiyat.trim()) fd.append('fiyat', x.fiyat.trim());
          if (x.ind.trim()) fd.append('indirimli_fiyat', x.ind.trim());
          if (x.kaynak) fd.append('kaynak_id', x.kaynak.id);
          else {
            const v = varsayilan(x.kat); x.kat.forEach(k => fd.append('kategori_idleri[]', k));
            fd.append('sku_onek', v.sku_onek.v); fd.append('desi', v.desi ? sayi(v.desi.v) : ''); fd.append('secenek_set_id', v.set_icerikten ? '__icerik' : (v.secenek_set_id ? v.secenek_set_id.v : ''));
          }
          const r = await iste('taslak_ac', { form: fd }); acilan.push(r.id);
          const h2 = await resimYukle(r.id, x.dosyalar.map(d => d.d), t => yaz(t));
          if (ai && h2.length < x.dosyalar.length) { yaz('yapay zekâ yazıyor…'); await iste('ai', { govde: { id: r.id, not: x.kaynak ? '__fark' : '' } }); }
          li.innerHTML = `<a href="#t${r.id}">taslak açıldı ✓</a>` + (h2.length ? ` <small>(${e(h2.join(', '))})</small>` : '');
          x.tamam = true;
        } catch (er) { li.innerHTML = `<b class="ue-hata-k">${e(er.message)}</b>`; }
      }
      TP = TP.filter(x => !x.tamam); if (!TP.length) TP = [tpYeni()];
      await yukle();
      P.querySelectorAll('[data-tp-birak], .ue-tp-satirlar, [data-tp-ekle], .ue-tp-ai').forEach(el => { el.hidden = true; });
      const tm = P.querySelector('[data-tp-temizle]'); tm.disabled = false; tm.textContent = TP.some(x => x.dosyalar.length) ? 'Kalan satırlara dön' : 'Yeni toplu ekleme'; tm.onclick = () => topluCiz();
      kBtn.disabled = false; kBtn.textContent = 'Kontrole başla →'; kBtn.onclick = () => { const s2 = V.taslaklar.find(t => acilan.includes(t.id) && t.durum === 'taslak'); git(s2 ? 't' + s2.id : ''); };
      msj(`${acilan.length}/${dolu.length} ürün taslak olarak açıldı. Şimdi sırayla kontrol et ("✓ ve sıradaki"), sonra listeden "Hepsini ikas'a gönder".`, acilan.length === dolu.length ? 'tamam' : 'hata');
    };
    satirlar();
  }
  let listeFiltre = '';

  /* ---------------- yeni urun ---------------- */
  let yeniDosyalar = [];
  function yeniCiz() {
    yeniDosyalar = [];
    govde.innerHTML = `
    <p class="ue-ipucu ue-toplu-git">Birden çok ürün mü ekleyeceksin? <a href="#toplu">Toplu ekle →</a></p>
    <form class="ue-yeni" novalidate>
      <div class="ue-yeni-sol">
      <div class="ue-kyn" data-kyn-kutu>
        <div class="ue-kyn-bas"><b>Benzer üründen başla</b> <small>isteğe bağlı — kategori, fiyat, desi, kişiselleştirme, özel alanlar, ad ve açıklama o üründen gelir; sen yeni resimleri ve farkı yazarsın</small></div>
        <div data-kyn-secili></div>
        <button type="button" class="dg dg--yumusak" data-kyn-ac>Benzer ürün seç</button>
        <div class="ue-kyn-secici" data-kyn-secici hidden></div>
        <input type="hidden" name="kaynak_id" value="">
      </div>
      <div class="ue-adim"><span>1</span><h2>Resimler</h2></div>
      <label class="ue-birak" tabindex="0">
        <input type="file" accept="image/jpeg,image/png,image/webp" multiple hidden>
        <b>Resimleri buraya bırak ya da seç</b><small>JPEG, PNG, WebP · en çok 15 resim · ilk resim kapak olur</small>
      </label>
      <div class="ue-resimler" data-yeni-resim></div>
      <div class="ue-adim"><span>2</span><h2 data-anlat-b>Ürünü anlat</h2></div>
      <textarea name="kaba_metin" rows="7" maxlength="6000" placeholder="Resme bakarak kendi cümlelerinle yaz: içinde neler var, renk, malzeme, adet, kutu/tepsi tipi, kişiselleştirme… Örn: 41'li pembe şakayık buketi, cam kutuda 80 çikolata, çikolata etiketlerine çift isimleri yazılıyor, gold konsept."></textarea>

      <div class="ue-adim"><span>3</span><h2>Fiyat</h2></div>
      <div class="ue-sira">
        <label>Satış fiyatı (₺)<input name="fiyat" inputmode="decimal" required placeholder="3750"></label>
        <label>İndirimli fiyat (₺, isteğe bağlı)<input name="indirimli_fiyat" inputmode="decimal" placeholder="3500"></label>
      </div>
      </div>
      <div class="ue-yeni-sag">
      <div class="ue-adim"><span>4</span><h2>Kategoriler</h2><small class="ue-kat-say" data-kat-say></small></div>
      <p class="ue-ipucu">Ürünün sitede görüneceği kategorileri seç (birden çok olabilir). Desi, kişiselleştirme ve kod serisi seçtiğin kategorilerden gelir; aşağıda değiştirebilirsin.</p>
      <input type="search" placeholder="Kategori ara…" data-kat-ara aria-label="Kategori ara">
      <div class="ue-katlar ue-katlar--yeni">${katAgacHtml('kategori_idleri[]', [])}</div>
      <div class="ue-standart" hidden>
        <b>Standart bilgiler</b>
        <div class="ue-sira">
          <label>Kod serisi<select name="sku_onek" data-alan="sku_onek"><option value="">— Seç —</option>${Object.entries(V.seriler || {}).map(([k, v]) => `<option value="${e(k)}">${e(v)}</option>`).join('')}</select><small class="ue-kaynak"></small></label>
          <label>Desi<input name="desi" inputmode="decimal" data-alan="desi"><small class="ue-kaynak"></small></label>
        </div>
        <label>Kişiselleştirme<select name="secenek_set_id" data-alan="secenek_set_id"><option value="">— Yok —</option><option value="__icerik">✨ İçeriğe göre seç (tepsi: yüzüklük / cezve var-yok)</option>${V.setler.map(x => `<option value="${e(x.id)}">${e(x.ad)}</option>`).join('')}</select><small class="ue-kaynak"></small><small class="ue-set-alan"></small></label>
      </div>

      </div>
      <div class="ue-yeni-alt">
      <p class="ue-hata" role="alert"></p>
      <div class="ue-dugmeler"><button type="button" class="dg" data-git="">Vazgeç</button><span class="bosluk"></span><button class="dg" type="submit" data-yalniz hidden>Yalnız kaydet</button><button class="dg dg--ana" type="submit" data-ana>Kaydet ve içeriği oluştur →</button></div>
      </div>
    </form>`;
    const f = govde.querySelector('form'), inp = f.querySelector('input[type=file]'), bir = f.querySelector('.ue-birak'), kutu = f.querySelector('[data-yeni-resim]');
    const ciz2 = () => {
      kutu.innerHTML = yeniDosyalar.map((d, i) => `<figure class="ue-resim">${i === 0 ? '<span class="ue-kapak-r">Kapak</span>' : ''}<img src="${d.url}" alt=""><div>
        <button type="button" data-i="${i}" data-y="-1" aria-label="Sola al" ${i ? '' : 'disabled'}>←</button><button type="button" data-i="${i}" data-y="1" aria-label="Sağa al" ${i < yeniDosyalar.length - 1 ? '' : 'disabled'}>→</button><button type="button" data-i="${i}" data-sil aria-label="Çıkar">✕</button></div></figure>`).join('');
    };
    // kategori -> standart bilgiler (elle degistirilen alanin uzerine yazilmaz)
    const std = f.querySelector('.ue-standart');
    const setAlan = () => { const sl = f.querySelector('[data-alan=secenek_set_id]'), s2 = set(sl.value); sl.closest('label').querySelector('.ue-set-alan').textContent = s2 ? s2.alanlar.map(a => a.ad + (a.zorunlu ? '*' : '')).join(' · ') : (sl.value === '__icerik' ? 'Yapay zekâ anlatımına göre tepsi setlerinden birini seçer; sonra kontrol edersin.' : ''); };
    const doldur = () => {
      const ids = [...f.querySelectorAll('[name="kategori_idleri[]"]:checked')].map(c => c.value);
      std.hidden = !ids.length; const v = varsayilan(ids);
      f.querySelector('[data-kat-say]').textContent = ids.length ? ids.length + ' seçili' : '';
      f.querySelectorAll('[data-alan]').forEach(el => {
        const k = el.dataset.alan, kay = el.closest('label').querySelector('.ue-kaynak');
        if (el.dataset.elle) { kay.textContent = el.dataset.not || 'elle değiştirildi'; return; }
        let d = v[k] ? v[k].v : '', kaynak = v[k] ? v[k].k : '';
        if (k === 'secenek_set_id' && v.set_icerikten) { d = '__icerik'; kaynak = v.set_icerikten.k; }
        el.value = k === 'desi' ? sayi(d) : d; kay.textContent = kaynak ? '← ' + kaynak : (ids.length ? 'bu kategoride standart yok' : '');
      });
      setAlan();
    };
    f.querySelectorAll('[data-alan]').forEach(el => el.addEventListener('change', () => { el.dataset.elle = '1'; el.dataset.not = ''; el.closest('label').querySelector('.ue-kaynak').textContent = 'elle değiştirildi'; setAlan(); }));
    f.querySelector('.ue-katlar--yeni').addEventListener('change', doldur);
    const agac = baglaAgac(f.querySelector('.ue-katlar--yeni'), f.querySelector('[data-kat-ara]'));
    // benzer urunden basla
    const kk = f.querySelector('[data-kyn-kutu]'), kSec = kk.querySelector('[data-kyn-secici]'), kGos = kk.querySelector('[data-kyn-secili]'), kAc = kk.querySelector('[data-kyn-ac]'), kId = f.querySelector('[name=kaynak_id]');
    const anlat = f.querySelector('[name=kaba_metin]'), anlatPh = anlat.placeholder, bAna = f.querySelector('[data-ana]'), bYalniz = f.querySelector('[data-yalniz]');
    const kaynakUygula = u => {
      kId.value = u ? u.id : '';
      kGos.innerHTML = u ? kaynakKart(u, '<span class="ue-kyn-dug"><button type="button" class="dg dg--sade" data-kyn-degis>Değiştir</button><button type="button" class="dg dg--sade" data-kyn-kaldir aria-label="Benzer ürünü kaldır">✕</button></span>') + ((u.kat || []).length ? '' : '<p class="ue-ipucu">Bu üründe kategori yok — sağdan kategori seç.</p>') : '';
      kAc.hidden = !!u; kk.classList.toggle('on', !!u);
      f.querySelector('[data-anlat-b]').textContent = u ? 'Farkı yaz' : 'Ürünü anlat';
      anlat.placeholder = u ? 'Seçtiğin üründen farkı yaz. Örn: beyaz yerine pembe şakayık · 61\'li · çikolata kutusu gold' : anlatPh;
      bAna.textContent = u ? 'Kaydet ve farkı yapay zekâyla uygula →' : 'Kaydet ve içeriği oluştur →'; bYalniz.hidden = !u;
      f.querySelectorAll('[data-alan]').forEach(el => { if (el.dataset.not === '← benzer ürün') { el.dataset.elle = ''; el.dataset.not = ''; } });
      if (u) {
        if ((u.kat || []).length) agac.isaretle(u.kat);
        const koy = (k, v) => { const el = f.querySelector(`[data-alan=${k}]`); if (v == null || v === '' || (k === 'secenek_set_id' && v && !set(v))) return; el.value = v; el.dataset.elle = '1'; el.dataset.not = '← benzer ürün'; };
        koy('sku_onek', seriBul(u.sku)); koy('desi', u.desi != null ? sayi(u.desi) : ''); koy('secenek_set_id', u.set || '');
        if (!u.set) { const el = f.querySelector('[data-alan=secenek_set_id]'); el.value = ''; el.dataset.elle = '1'; el.dataset.not = '← benzer ürün'; }
        if (u.fiyat != null) f.querySelector('[name=fiyat]').value = sayi(u.fiyat);
        f.querySelector('[name=indirimli_fiyat]').value = u.ind != null ? sayi(u.ind) : '';
      }
      doldur();
    };
    kAc.onclick = () => kaynakSecici(kSec, kaynakUygula);
    kGos.addEventListener('click', ev => { if (ev.target.closest('[data-kyn-degis]')) kaynakSecici(kSec, kaynakUygula); if (ev.target.closest('[data-kyn-kaldir]')) kaynakUygula(null); });
    const ekle = fl => { for (const d of fl) { if (!/^image\/(jpeg|png|webp)$/.test(d.type) || yeniDosyalar.length >= 15) continue; yeniDosyalar.push({ d, url: URL.createObjectURL(d) }); } ciz2(); };
    inp.onchange = () => { ekle(inp.files); inp.value = ''; };
    bir.addEventListener('keydown', ev => { if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); inp.click(); } });
    ['dragenter', 'dragover'].forEach(t => bir.addEventListener(t, ev => { ev.preventDefault(); bir.classList.add('on'); }));
    ['dragleave', 'drop'].forEach(t => bir.addEventListener(t, ev => { ev.preventDefault(); bir.classList.remove('on'); }));
    bir.addEventListener('drop', ev => ekle(ev.dataTransfer.files));
    kutu.addEventListener('click', ev => {
      const b = ev.target.closest('button'); if (!b) return; const i = +b.dataset.i;
      if (b.hasAttribute('data-sil')) yeniDosyalar.splice(i, 1);
      else { const j = i + +b.dataset.y; [yeniDosyalar[i], yeniDosyalar[j]] = [yeniDosyalar[j], yeniDosyalar[i]]; }
      ciz2();
    });
    f.onsubmit = async ev => {
      ev.preventDefault();
      const hata = f.querySelector('.ue-hata'), btn = ev.submitter && ev.submitter.matches('[type=submit]') ? ev.submitter : bAna, kaynakli = !!kId.value, eskiYazi = btn.textContent;
      const fd = new FormData(f);
      if (!yeniDosyalar.length) return void (hata.textContent = 'En az bir resim ekle.');
      if (!fd.getAll('kategori_idleri[]').length) return void (hata.textContent = 'En az bir kategori seç.');
      if (!fd.get('sku_onek')) return void (hata.textContent = 'Kod serisini seç.');
      if (String(fd.get('kaba_metin')).trim().length < (kaynakli ? 3 : 10)) return void (hata.textContent = kaynakli ? 'Benzer üründen farkını yaz (örn. beyaz yerine pembe).' : 'Ürünü birkaç cümleyle anlat.');
      if (!String(fd.get('fiyat')).trim()) return void (hata.textContent = 'Satış fiyatını gir.');
      hata.textContent = ''; btn.disabled = true; btn.textContent = 'Kaydediliyor…';
      try {
        const r = await iste('taslak_ac', { form: fd });
        const h2 = await resimYukle(r.id, yeniDosyalar.map(d => d.d), t => { btn.textContent = t; });
        if (h2.length) msj('Bazı resimler eklenmedi: ' + h2.join(', '), 'hata');
        await yukle(); if (h2.length < yeniDosyalar.length && !btn.hasAttribute('data-yalniz')) sessionStorage.setItem((kaynakli ? 'ue_fark_' : 'ue_ai_') + r.id, '1'); git('t' + r.id);
      } catch (er) { hata.textContent = er.message; btn.disabled = false; btn.textContent = eskiYazi; }
    };
  }

  /* ---------------- detay / kontrol ---------------- */
  let T = null;
  async function detayCiz(id) {
    T = (await getir('taslak&id=' + id)).taslak;
    const ic = T.icerik || {}, gon = T.durum === 'gonderildi', dis = gon ? 'disabled' : '';
    const sayac = (n, en, az = 0) => `<small class="ue-say" data-en="${en}" data-az="${az}"></small>`;
    const s = set(T.secenek_set_id);
    govde.innerHTML = `
    <div class="ue-geri"><a href="#">← Ürünler</a><span class="cip ue-d--${e(T.durum)}">${e(V.durumlar[T.durum] || T.durum)}</span><b>${e(T.sku || '')}</b><span>${e(katAd(T.kategori_idleri).join(', '))}</span></div>
    <div class="ue-detay">
      <section class="ue-sol">
        <div class="ue-resimler ue-resimler--d">${T.gorseller.map((g, i) => `<figure class="ue-resim">${i === 0 ? '<span class="ue-kapak-r">Kapak</span>' : ''}<a href="${resimUrl(T.id, g.f)}" target="_blank" rel="noopener"><img src="${resimUrl(T.id, g.f, 360)}" alt="${i + 1}. resim" loading="lazy"></a>
          ${gon ? '' : `<div><button type="button" data-i="${i}" data-y="-1" aria-label="Sola al" ${i ? '' : 'disabled'}>←</button><button type="button" data-i="${i}" data-y="1" aria-label="Sağa al" ${i < T.gorseller.length - 1 ? '' : 'disabled'}>→</button><button type="button" data-i="${i}" data-sil aria-label="Çıkar">✕</button></div>`}</figure>`).join('')}
          ${gon ? '' : `<label class="ue-resim ue-resim--ekle"><input type="file" accept="image/jpeg,image/png,image/webp" multiple hidden>+ Resim ekle</label>`}</div>
        ${ic.kaynak ? `<div class="ue-not ue-kyn-not">Benzer üründen açıldı: <b>${e(ic.kaynak.ad)}</b> <small>(${e(ic.kaynak.sku)})</small>. Kategori, fiyat, özel alanlar, ad ve açıklama oradan geldi.
          ${gon ? '' : `<div class="ue-dugmeler"><button class="dg dg--ana ue-ai" type="button" data-fark>✨ Farkı yapay zekâyla uygula</button><small class="ue-soluk">yazdığın farka göre ad ve açıklamayı günceller (küçük OpenAI ücreti) — ya da sağda elle düzelt</small></div>`}</div>` : ''}
        <details class="ue-kaba" open><summary>${ic.kaynak ? 'Yazdığın fark' : 'Senin anlatımın'}</summary><p>${e(T.kaba_metin).replace(/\n/g, '<br>')}</p></details>
        ${gon ? '' : ic.baslik ? `<div class="ue-duzelt">
          <label>Yapay zekâya düzelttir<textarea data-not rows="2" maxlength="1000" placeholder="Ne değişsin? Örn: başlığı kısalt · 2 anne gülünü ekle · ikinci paragrafı sadeleştir"></textarea></label>
          <button class="dg dg--ana ue-ai" type="button" data-duzelt>✎ Bu notla düzelt</button>
          ${(ic.duzeltmeler || []).length ? `<details class="ue-gecmis"><summary>Önceki düzeltmeler (${ic.duzeltmeler.length})</summary><ul>${ic.duzeltmeler.map(d => `<li>${e(d)}</li>`).join('')}</ul></details>` : ''}
          <button class="dg dg--sade" type="button" data-ai>↻ Baştan yeniden yaz</button>
          <p class="ue-ipucu">Düzeltme, ekrandaki hâli (elle yaptığın değişiklikler dahil) temel alır ve yalnız istediğini değiştirir. Baştan yazmak her şeyi yeniden yazar. Her istek küçük bir OpenAI ücreti.</p></div>`
        : `<button class="dg dg--ana dg--buyuk ue-ai" type="button" data-ai>✨ İçeriği oluştur</button>
        <p class="ue-ipucu">Yapay zekâ resimlere ve anlatımına bakıp ürün adını ve açıklamayı yazar (yazım kılavuzuna göre; OpenAI, ürün başına küçük bir ücret).</p>`}
        ${(ic.uyarilar || []).length ? `<div class="ue-not"><b>Kontrol et:</b><ul>${ic.uyarilar.map(u => `<li>${e(u)}</li>`).join('')}</ul></div>` : ''}
        ${ic.set_onerildi ? `<div class="ue-not">Kişiselleştirme içerikten seçildi: <b>${e(ic.set_onerildi)}</b> — aşağıdan kontrol et.</div>` : ''}
      </section>
      <form class="ue-sag" novalidate>
        <fieldset ${dis}>
        <label>Ürün adı ${sayac(0, 80)}<input name="baslik" value="${e(ic.baslik)}" maxlength="250"></label>
        <div class="ue-rozet" aria-live="polite"></div>
        <label class="ue-aciklama">Açıklama <span class="ue-sekme"><button type="button" data-g="onizle" class="on">Görünüm</button><button type="button" data-g="html">HTML</button></span>
          <div class="ue-onizleme">${ic.aciklama_html || '<p class="ue-soluk">Henüz açıklama yok.</p>'}</div>
          <textarea name="aciklama_html" rows="12" hidden>${e(ic.aciklama_html)}</textarea></label>
        <div class="ue-sira">
          <label>Satış fiyatı (₺)<input name="fiyat" value="${e(sayi(T.fiyat))}" inputmode="decimal"></label>
          <label>İndirimli (₺)<input name="indirimli_fiyat" value="${e(sayi(T.indirimli_fiyat))}" inputmode="decimal"></label>
          <label>Desi<input name="desi" value="${e(sayi(T.desi))}" inputmode="decimal"></label>
        </div>
        <div class="ue-sira">
          <label>Ürün kodu<input name="sku" value="${e(T.sku)}"></label>
          <label>GTIN (barkod)<input name="barkod" value="${e(T.barkod ?? '')}" inputmode="numeric" placeholder="boş bırakılabilir"><small>Geçerli GTIN yoksa boş bırak; ürün koduyla aynı olamaz.</small></label>
        </div>
        <label>Kişiselleştirme<select name="secenek_set_id"><option value="">— Yok —</option>${T.secenek_set_id && !set(T.secenek_set_id) ? `<option value="${e(T.secenek_set_id)}" selected>⚠ ikas'ta bulunamadı (silinmiş olabilir)</option>` : ''}${V.setler.map(x => `<option value="${e(x.id)}" ${x.id === T.secenek_set_id ? 'selected' : ''}>${e(x.ad)}</option>`).join('')}</select>
          <small class="ue-set-alan">${s ? e(s.alanlar.map(a => a.ad + (a.zorunlu ? '*' : '')).join(' · ')) : ''}</small></label>
        <div class="ue-oa">
          <div class="ue-oa-bas"><span>Özel alanlar</span><small class="ue-oa-durum" aria-live="polite"></small></div>
          <p class="ue-ipucu">ikas'taki ürün özel alanları (sitedeki filtreler). ✨ kesikli olanlar öneridir; tıklayarak değiştir, değişiklik hemen kaydedilir.</p>
          ${V.oa_hata ? `<div class="ue-not">Özel alanlar ikas'tan okunamadı: ${e(V.oa_hata)}</div>` : '<div class="ue-oa-alanlar"></div>'}
          ${gon || V.oa_hata ? '' : `<div class="ue-oa-dug"><button type="button" class="dg dg--sade" data-oa-oner>↻ Yeniden öner</button><button type="button" class="dg dg--sade" data-oa-kopya>Benzer üründen kopyala</button></div>
          <div class="ue-oa-benzer" hidden></div>`}
        </div>
        <details class="ue-seo" open><summary>SEO alanları <small>başlık en fazla 60, açıklama 140–155 karakter</small></summary>
          <label>SEO başlığı ${sayac(0, 60)}<input name="meta_baslik" value="${e(ic.meta_baslik)}" maxlength="200"></label>
          <label>SEO açıklaması ${sayac(0, 155, 140)}<textarea name="meta_aciklama" rows="3" maxlength="400">${e(ic.meta_aciklama)}</textarea></label>
          <label>Sayfa adresi <small>boşsa ikas addan oluşturur</small><span class="ue-slug"><small>kyhome.com.tr/</small><input name="slug" value="${e(ic.slug)}" maxlength="200"></span></label>
          <label>Etiketler <small>noktalı virgülle ayır</small><textarea name="etiketler" rows="2">${e((ic.etiketler || []).join('; '))}</textarea></label>
        </details>
        <div class="ue-kat"><span>Kategoriler</span><input type="search" placeholder="Kategori ara…" data-kat-ara>
          <div class="ue-katlar">${katAgacHtml('kategori_idleri', T.kategori_idleri)}</div></div>
        </fieldset>
        <p class="ue-hata" role="alert"></p>
        <div class="ue-dugmeler">
          ${gon ? '' : `<button type="button" class="dg dg--sade" data-sil-taslak>Sil</button><span class="bosluk"></span>
          <button type="submit" class="dg">Kaydet</button><button type="submit" class="dg dg--ana" data-kontrol>Kontrol ettim ✓</button>${siradaki() ? '<button type="submit" class="dg dg--yumusak" data-kontrol data-sonraki title="Kontrol edildi olarak işaretle ve kontrol bekleyen sıradaki ürüne geç">✓ ve sıradaki →</button>' : ''}`}
        </div>
        <div class="ue-ikas">
          <button type="button" class="dg dg--yumusak" data-onizle>ikas'a gidecek veriyi göster</button>
          <div class="ue-kural" aria-live="polite"></div>
          ${ikasDurum(T, gon)}
          <pre class="ue-pre" hidden></pre>
        </div>
      </form>
    </div>`;
    baglaDetay();
    if (!gon) kuralCiz();
    if (!gon && sessionStorage.getItem('ue_ai_' + T.id) && !ic.baslik) { sessionStorage.removeItem('ue_ai_' + T.id); aiCalistir(); }
    else if (!gon && sessionStorage.getItem('ue_fark_' + T.id) && ic.kaynak) { sessionStorage.removeItem('ue_fark_' + T.id); aiCalistir('__fark', govde.querySelector('[data-fark]')); }
  }
  /* kontrol bekleyen sıradaki taslak (icerigi yazilmis, henuz kontrol edilmemis) */
  const siradaki = () => V.taslaklar.find(t => t.durum === 'taslak' && t.baslik && (!T || t.id !== T.id));

  function formAlan(f) {
    const fd = new FormData(f), a = {};
    ['baslik', 'aciklama_html', 'meta_baslik', 'meta_aciklama', 'slug', 'etiketler', 'fiyat', 'indirimli_fiyat', 'desi', 'sku', 'barkod', 'secenek_set_id'].forEach(k => { a[k] = fd.get(k) ?? ''; });
    a.kategori_idleri = fd.getAll('kategori_idleri');
    if (oaCtl) a.ozel_alanlar = oaCtl.deger();
    return a;
  }

  /* ozel alanlar: cipler (ozel-alan.js); degisiklik kisa gecikmeyle yalniz bu alan kaydedilir */
  let oaCtl = null, oaT = null;
  function baglaOzelAlan(f, gon) {
    const kap = f.querySelector('.ue-oa-alanlar'), dur = f.querySelector('.ue-oa-durum'); oaCtl = null;
    if (!kap || !window.KyOzelAlan) return;
    const kaydet = async () => {
      dur.textContent = 'kaydediliyor…';
      try { T = (await iste('kaydet', { govde: { id: T.id, alan: { ozel_alanlar: oaCtl.deger() } } })).taslak; dur.textContent = '✓ kaydedildi'; }
      catch (er) { dur.textContent = ''; msj(er.message, 'hata'); }
    };
    oaCtl = KyOzelAlan.ciz(kap, V.oa_tanim || [], (T.icerik || {}).ozel_alanlar || {}, { kaynak: true, kapali: gon, degisti: () => { clearTimeout(oaT); oaT = setTimeout(kaydet, 500); } });
    const on = f.querySelector('[data-oa-oner]'), ko = f.querySelector('[data-oa-kopya]'), bz = f.querySelector('.ue-oa-benzer');
    if (on) on.onclick = async () => {
      on.disabled = true;
      try { clearTimeout(oaT); const r = await iste('oa_oner', { govde: { id: T.id } }); T = r.taslak; V.oa_tanim = r.oa_tanim; oaCtl = KyOzelAlan.ciz(kap, V.oa_tanim, T.icerik.ozel_alanlar || {}, { kaynak: true, degisti: () => { clearTimeout(oaT); oaT = setTimeout(kaydet, 500); } }); msj('Öneriler yenilendi (elle seçtiklerine dokunulmadı).', 'tamam'); }
      catch (er) { msj(er.message, 'hata'); } finally { on.disabled = false; }
    };
    if (ko) ko.onclick = async () => {
      if (!bz.hidden) { bz.hidden = true; return; }
      bz.hidden = false; bz.innerHTML = '<p class="ue-ipucu">Yükleniyor…</p>';
      try {
        const L = (await getir('oa_benzer&id=' + T.id)).liste;
        if (!L.length) { bz.innerHTML = '<p class="ue-ipucu">Seçili kategorilerde özel alanı dolu ikas ürünü yok.</p>'; return; }
        bz.innerHTML = `<input type="search" placeholder="Ürün ara…" data-bz-ara aria-label="Benzer ürün ara"><ul>${L.map((u, i) => `<li data-ara="${e((u.ad + ' ' + u.sku).toLocaleLowerCase('tr'))}"><button type="button" data-bz="${i}"><b>${e(u.ad)}</b><small>${e(u.sku)} · ${e(u.ozet.join(' · '))}</small></button></li>`).join('')}</ul>`;
        bz.querySelector('[data-bz-ara]').oninput = ev => { const q = ev.target.value.toLocaleLowerCase('tr'); bz.querySelectorAll('li').forEach(li => { li.hidden = q && !li.dataset.ara.includes(q); }); };
        bz.querySelector('[data-bz-ara]').addEventListener('keydown', ev => { if (ev.key === 'Enter') ev.preventDefault(); });
        bz.querySelector('ul').onclick = ev => { const b = ev.target.closest('[data-bz]'); if (!b) return; oaCtl.ayarla(Object.assign(oaCtl.deger(), L[+b.dataset.bz].secim)); bz.hidden = true; msj('Özel alanlar kopyalandı: ' + L[+b.dataset.bz].ad, 'tamam'); kaydet(); };
      } catch (er) { bz.innerHTML = `<p class="ue-hata">${e(er.message)}</p>`; }
    };
  }

  function baglaDetay() {
    const f = govde.querySelector('.ue-sag'), hata = f.querySelector('.ue-hata');
    baglaOzelAlan(f, T.durum === 'gonderildi');
    const sayaclar = () => f.querySelectorAll('.ue-say').forEach(s => { const el = s.parentElement.querySelector('input,textarea'); const n = el.value.length, en = +s.dataset.en; const az = +s.dataset.az || 0; s.textContent = en ? (az ? `${n} (${az}–${en})` : `${n}/${en}`) : `${n} karakter`; s.classList.toggle('fazla', en > 0 && (n > en || (az > 0 && n > 0 && n < az))); });
    const rz = f.querySelector('.ue-rozet'), adIn = f.querySelector('[name=baslik]');
    const rozetCiz = () => { const r = rozetOku(adIn.value); rz.innerHTML = adIn.value.trim() ? `<span class="ue-soluk">Kart rozetleri:</span> ${r.c ? `<span class="cip">${r.c} çiçek</span>` : '<span class="cip ue-rozet-yok">çiçek rozeti yok</span>'} ${r.k ? `<span class="cip">${r.k} çikolata</span>` : '<span class="cip ue-rozet-yok">çikolata rozeti yok</span>'}` : ''; };
    rozetCiz(); adIn.addEventListener('input', rozetCiz);
    sayaclar(); f.addEventListener('input', sayaclar);
    // aciklama gorunum / HTML
    const on = f.querySelector('.ue-onizleme'), ta = f.querySelector('[name=aciklama_html]');
    f.querySelector('.ue-sekme').addEventListener('click', ev => {
      const b = ev.target.closest('button'); if (!b) return;
      f.querySelectorAll('.ue-sekme button').forEach(x => x.classList.toggle('on', x === b));
      const html = b.dataset.g === 'html'; ta.hidden = !html; on.hidden = html;
      if (!html) on.innerHTML = ta.value || '<p class="ue-soluk">Henüz açıklama yok.</p>'; // yalniz kendi kaydimiz; sunucu kaydederken temizler
    });
    f.querySelector('[name=secenek_set_id]').onchange = ev => { const s = set(ev.target.value); f.querySelector('.ue-set-alan').textContent = s ? s.alanlar.map(a => a.ad + (a.zorunlu ? '*' : '')).join(' · ') : ''; };
    baglaAgac(f.querySelector('.ue-katlar'), f.querySelector('[data-kat-ara]'));
    const fk = govde.querySelector('[data-fark]');
    if (fk) fk.onclick = async () => { try { T = (await iste('kaydet', { govde: { id: T.id, alan: formAlan(f) } })).taslak; } catch (er) { return void (hata.textContent = er.message); } aiCalistir('__fark', fk); };
    let gonderen = null;
    f.querySelectorAll('[type=submit]').forEach(b => b.addEventListener('click', () => { gonderen = b; }));
    f.onsubmit = async ev => {
      ev.preventDefault(); hata.textContent = '';
      const a = formAlan(f); if (gonderen && gonderen.hasAttribute('data-kontrol')) a.kontrol_edildi = 1;
      try {
        T = (await iste('kaydet', { govde: { id: T.id, alan: a } })).taslak;
        await yukle();
        const sn = gonderen && gonderen.hasAttribute('data-sonraki') && T.durum === 'hazir' ? siradaki() : null;
        if (sn) { const kalan = V.taslaklar.filter(t => t.durum === 'taslak' && t.baslik).length; msj(`Kontrol edildi ✓ — sıradakine geçildi (${kalan} ürün kontrol bekliyor).`, 'tamam'); git('t' + sn.id); return; }
        msj(T.durum === 'hazir' ? 'Kaydedildi, kontrol edildi ✓' : 'Kaydedildi', 'tamam'); detayCiz(T.id);
      } catch (er) { hata.textContent = er.message; }
    };
    const sil = f.querySelector('[data-sil-taslak]');
    if (sil) sil.onclick = async () => { if (!confirm('Bu taslak silinsin mi? (Resimler sunucuda yedekte kalır.)')) return; try { await iste('sil', { govde: { id: T.id } }); await yukle(); git(''); msj('Taslak silindi'); } catch (er) { hata.textContent = er.message; } };
    const gb = f.querySelector('[data-gonder]'), yk = f.querySelector('[data-yayinla]');
    const gbYazi = () => { if (gb) gb.textContent = yk && yk.checked ? 'ikas\'a gönder ve yayınla' : 'ikas\'a gönder (gizli)'; };
    if (yk) yk.onchange = gbYazi; gbYazi();
    if (gb) gb.onclick = async () => {
      const yay = !!(yk && yk.checked);
      if (!confirm(yay ? `${T.sku} ikas'ta açılıp HEMEN YAYINLANSIN mı? (${(V.yayin || {}).kanallar.join(', ')})\n\nMüşteriler hemen görür. Gönderdikten sonra bu ekrandan değiştirilemez; değişiklik ikas panelinden yapılır.`
        : `${T.sku} ikas'ta GİZLİ ürün olarak açılsın mı?\n\nSatışa çıkmaz; ikas panelinde kontrol edip sen yayınlarsın. Gönderdikten sonra bu ekrandan değiştirilemez.`)) return;
      gb.disabled = true; gb.innerHTML = '<span class="ue-don" aria-hidden="true"></span> Gönderiliyor… (resimlerle 1–2 dk)';
      try { const r = await iste('gonder', { govde: { id: T.id, yayinla: yay } }); await yukle(); await detayCiz(T.id);
        const ik = (r.taslak.icerik || {}).ikas || {}, ne = ik.gizli === false ? 'açıldı ve yayında' : 'gizli açıldı';
        msj(ik.eksik && ik.eksik.length ? `ikas'ta ${ne}, ama eksik kaldı: ` + ik.eksik.join(' · ') : (ik.gizli === false ? 'ikas\'ta açıldı ve yayında ✓' : 'ikas\'ta gizli ürün açıldı. ikas panelinde kontrol edip yayınla.'), ik.eksik && ik.eksik.length ? 'hata' : 'tamam'); }
      catch (er) { hata.textContent = er.message; gb.disabled = false; gbYazi(); }
    };
    f.querySelector('[data-onizle]').onclick = async () => {
      const pre = f.querySelector('.ue-pre');
      try { const yk2 = f.querySelector('[data-yayinla]'); const r = await getir('onizle&id=' + T.id + (yk2 ? '&yayinla=' + (yk2.checked ? 1 : 0) : '')); pre.textContent = (r.sorunlar.length ? '⚠ Eksik: ' + r.sorunlar.join(', ') + '\n' : '✓ Gönderime hazır\n') + ((r.bilgi || []).length ? 'ℹ ' + r.bilgi.join(', ') + '\n' : '') + ((r.ozel_alanlar || []).length ? '\nÖzel alanlar:\n' + r.ozel_alanlar.map(x => '  • ' + x).join('\n') + '\n' : '') + '\n' + JSON.stringify(r.girdi, null, 2); pre.hidden = false; }
      catch (er) { pre.textContent = er.message; pre.hidden = false; }
    };
    const ai = govde.querySelector('[data-ai]'); if (ai) ai.onclick = () => { if (T.icerik.baslik && !confirm('İçerik baştan yazılsın mı? Elle yaptığın metin düzeltmeleri gider.')) return; aiCalistir(); };
    const dz = govde.querySelector('[data-duzelt]');
    if (dz) dz.onclick = async () => {
      const not = govde.querySelector('[data-not]').value.trim(); if (!not) { govde.querySelector('[data-not]').focus(); return msj('Ne değişsin, kısaca yaz.', 'hata'); }
      try { T = (await iste('kaydet', { govde: { id: T.id, alan: formAlan(f) } })).taslak; } catch (er) { return void (hata.textContent = er.message); } // once ekrandaki hali kaydet
      aiCalistir(not, dz);
    };
    // resimler
    const rk = govde.querySelector('.ue-resimler--d');
    rk.addEventListener('click', async ev => {
      const b = ev.target.closest('button'); if (!b) return;
      const sira = T.gorseller.map(g => g.f), i = +b.dataset.i;
      if (b.hasAttribute('data-sil')) { if (!confirm('Resim çıkarılsın mı?')) return; sira.splice(i, 1); }
      else { const j = i + +b.dataset.y; [sira[i], sira[j]] = [sira[j], sira[i]]; }
      try { await iste('resim_sirala', { govde: { id: T.id, sira } }); await yukle(); detayCiz(T.id); } catch (er) { msj(er.message, 'hata'); }
    });
    const ek = rk.querySelector('input[type=file]');
    if (ek) ek.onchange = async () => {
      const h2 = await resimYukle(T.id, [...ek.files], t => msj(t));
      if (h2.length) msj(h2.join(', '), 'hata'); else msj('Resimler eklendi', 'tamam');
      await yukle(); detayCiz(T.id);
    };
  }

  /* Sitedeki rozet okuyucunun (kyhome.com.tr sayiOku) birebir kopyasi; sunucuda app/urun_kural.php ur_rozet. */
  function rozetOku(ad) {
    var r = { c: 0, k: 0 }, re = /(\d{2,3})/g, m;
    while ((m = re.exec(ad))) {
      var n = +m[1], son = ad.slice(m.index + m[1].length, m.index + m[1].length + 48), sn = son.search(/\d{2,3}/); if (sn > -1) son = son.slice(0, sn);
      var ic = son.search(/çikolata/i), fl = son.search(/buket|aranjman|çiçek|gül|şakayık|lilyum|lale|orkide|manolya|papatya/i);
      if (ic > -1 && (fl < 0 || ic < fl)) { if (!r.k) r.k = n; } else if (fl > -1) { if (!r.c) r.c = n; }
    }
    return r;
  }
  /* Site kurallari: kayitli hal uzerinden (onizle); sorun gonderimi durdurur, uyari bakilacak, not bilgi */
  async function kuralCiz() {
    const k = govde.querySelector('.ue-kural'); if (!k) return;
    let r; try { r = await getir('onizle&id=' + T.id); } catch (er) { k.innerHTML = `<p class="ue-ipucu">Kurallar denetlenemedi: ${e(er.message)}</p>`; return; }
    const li = a => a.map(x => `<li>${e(x)}</li>`).join(''), so = (r.kural || {}).set_oneri;
    k.innerHTML = `<div class="ue-not ue-kural-k"><b>Site kuralları</b>${r.kural && r.kural.tur_ad ? ` <small>· ürün tipi: ${e(r.kural.tur_ad)}</small>` : ''}
      ${r.sorunlar.length ? `<p><b>Gönderimden önce düzelt:</b></p><ul>${li(r.sorunlar)}</ul>` : '<p>✓ Gönderimi durduran sorun yok.</p>'}
      ${(r.uyarilar || []).length ? `<p><b>Kontrol et:</b></p><ul>${li(r.uyarilar)}</ul>` : ''}
      ${so && so.id !== T.secenek_set_id ? `<button type="button" class="dg dg--yumusak" data-set-oner="${e(so.id)}">Kişiselleştirme: “${e(so.ad)}” seç</button>` : ''}
      ${(r.set_notlari || []).length ? `<details><summary>ikas'taki sette kurala uymayanlar (${r.set_notlari.length}) — panel değiştirmez</summary><ul>${li(r.set_notlari)}</ul></details>` : ''}
      <small class="ue-soluk">Kaydedilmiş hâle göre; değişiklikten sonra Kaydet.</small></div>`;
    const b = k.querySelector('[data-set-oner]');
    if (b) b.onclick = () => { const sel = govde.querySelector('[name=secenek_set_id]'); sel.value = b.dataset.setOner; sel.dispatchEvent(new Event('change')); msj('Kişiselleştirme seti seçildi; Kaydet ile kaydet.', 'tamam'); };
  }

  function ikasDurum(T, gon) {
    const ik = (T.icerik || {}).ikas;
    if (gon || T.ikas_urun_id) return `<p class="ue-ipucu ue-ikas-ok">✓ ikas'ta ${ik && ik.gizli === false ? '<b>yayında</b> açıldı' : '<b>gizli</b> ürün olarak açıldı'}${ik ? ` (${e(ik.zaman)}, ${e(ik.kim)}; resim ${e(ik.gorsel || '?')}${ik.stok != null ? ', stok ' + e(ik.stok) : ''})` : ''}. ikas panelinde Ürünler'de <b>${e(T.sku || '')}</b> koduyla ${ik && ik.gizli === false ? 'bulabilirsin' : 'bulup kontrol et, sonra yayınla'}.</p>`
      + (T.hata ? `<p class="ue-ipucu ue-ikas-eksik">⚠ Eksik kalanlar: ${e(T.hata)} — ikas panelinden tamamla.</p>` : '');
    if (!V.ikas_yazabilir) return `<button type="button" class="dg" disabled>ikas'a gönder</button><p class="ue-ipucu">${e(V.ikas_neden || 'ikas\'a gönderim kapalı.')} Ayar: <a href="ayarlar.php#siparis-ikas/ikas-yaz">Ayarlar › Siparişler & ikas › ikas ürün yazma</a>.</p>`;
    if (T.durum !== 'hazir') return `<button type="button" class="dg" disabled>ikas'a gönder (gizli)</button><p class="ue-ipucu">Göndermek için önce içeriği kontrol edip <b>Kontrol ettim ✓</b> de. Ürün ikas'ta <b>gizli</b> açılır; sen bakıp yayınlarsın.</p>`;
    return `${yayinKutu()}<button type="button" class="dg dg--ana" data-gonder>ikas'a gönder (gizli)</button><p class="ue-ipucu">Resimler, fiyat, stok, kategori, özel alanlar ve etiketlerle açılır. Yayınla işaretli değilse ikas'ta <b>gizli</b> açılır (satışa çıkmaz), ikas panelinde kontrol edip sen yayınlarsın.</p>`;
  }
  /* "Hemen yayınla" kutusu: Ayarlar › ikas ürün yazma'daki kanallar (varsayılan kyhome) ve varsayılan seçim */
  function yayinKutu(ad = 'data-yayinla') {
    const y = V.yayin || {}; if (!(y.kanallar || []).length) return '';
    return `<label class="ue-yayin"><input type="checkbox" ${ad} ${y.varsayilan ? 'checked' : ''}> Hemen yayınla <small>(${e(y.kanallar.join(', '))})</small></label>`;
  }

  async function aiCalistir(not = '', btn = null) {
    const b = btn || govde.querySelector('[data-ai]'), eski = b ? b.innerHTML : '';
    govde.querySelectorAll('.ue-ai, [data-ai]').forEach(x => { x.disabled = true; });
    if (b) b.innerHTML = '<span class="ue-don" aria-hidden="true"></span> Yazılıyor… (30–60 sn)';
    try { const r = await iste('ai', { govde: { id: T.id, not } }); await yukle(); await detayCiz(T.id);
      msj((not ? 'Düzeltildi — kontrol et.' : 'İçerik hazır — kontrol et, gerekirse düzelt.') + (r && r.ai_uyari ? ' ⚠ ' + r.ai_uyari : ''), r && r.ai_uyari ? 'hata' : 'tamam'); }
    catch (er) { msj(er.message, 'hata'); govde.querySelectorAll('.ue-ai, [data-ai]').forEach(x => { x.disabled = false; }); if (b) b.innerHTML = eski; }
  }

  /* ---------------- ayarlar ---------------- */
  async function ayarCiz() {
    const A = await getir('ayarlar');
    const satir = k => `<tr data-ad="${e(k.ad)}"${+k.haric ? ' class="ue-genel"' : ''}>
      <td><b>${e(k.ad)}</b>${+k.haric ? '<small> genel</small>' : ''}</td>
      <td><select data-k="sku_onek" aria-label="Kod serisi"><option value="">—</option>${Object.entries(V.seriler || {}).map(([s2, ad]) => `<option value="${e(s2)}" ${s2 === k.sku_onek ? 'selected' : ''}>${e(s2.replace('KYH-', ''))}</option>`).join('')}</select></td>
      <td><input data-k="desi" value="${e(sayi(k.desi))}" size="4" inputmode="decimal" aria-label="Desi"></td>
      <td><select data-k="secenek_set_id" aria-label="Kişiselleştirme"><option value="">— Yok —</option>${k.secenek_set_id && !set(k.secenek_set_id) ? `<option value="${e(k.secenek_set_id)}" selected>⚠ ikas'ta bulunamadı (silinmiş olabilir)</option>` : ''}${V.setler.map(x => `<option value="${e(x.id)}" ${x.id === k.secenek_set_id ? 'selected' : ''}>${e(x.ad)}</option>`).join('')}</select>
        <label class="ue-k"><input type="checkbox" data-k="set_icerikten" ${+k.set_icerikten ? 'checked' : ''}> içeriğe göre seç</label></td>
      <td><textarea data-k="yazim_notu" rows="1" aria-label="Yazım notu" placeholder="Bu kategoriye özel not">${e(k.yazim_notu ?? '')}</textarea><small class="ue-oneri"></small></td></tr>`;
    govde.innerHTML = `
    <div class="ue-geri"><a href="#">← Ürünler</a></div>
    <section class="ue-panel">
      <h2>Yazım kılavuzu</h2>
      <p class="ue-ipucu">GPT sohbetinden aldığın kuralları ve örnekleri buraya koy (.md dosyası seç ya da yapıştır). Yapay zekâ her üründe buna uyar.</p>
      <label class="dg dg--yumusak ue-dosya">.md dosyası seç<input type="file" accept=".md,.txt,text/markdown,text/plain" hidden data-md></label>
      <textarea class="ue-md" rows="14" data-kilavuz placeholder="# KY Home yazım kılavuzu …">${e(A.kilavuz)}</textarea>
      <div class="ue-sira">
        <div><b class="ue-alt-b">Sıradaki ürün kodları</b><p class="ue-ipucu">Her seri kendi sırasıyla gider: o seride ikas'ta açılmış son üründen devam eder (Soft TR'den gelen eski numaralar sayılmaz), kullanılmış numara verilmez. Taslakta kodu elle de değiştirebilirsin.</p>
          <div class="ue-kodlar">${Object.entries(A.siradaki || {}).map(([k, v]) => `<span class="cip">${e(v)}</span>`).join('') || '<span class="ue-soluk">ikas kataloğu okunamadı</span>'}</div></div>
        <div><b class="ue-alt-b">Yapay zekâ modeli: ${e(A.model)}</b><p class="ue-ipucu">Bu ayar <a href="ayarlar.php#urun-icerik/ai-model" target="_top">Ayarlar › Ürün & İçerik › Yapay zekâ modeli</a>'ne taşındı (tüm modüller için tek ayar).</p></div>
      </div>
      <p class="ue-hata" role="alert" data-ah></p>
      <div class="ue-dugmeler"><span class="bosluk"></span><button class="dg dg--ana" type="button" data-ayar-kaydet>Kaydet</button></div>
    </section>
    <section class="ue-panel">
      <h2>Kategori standartları</h2>
      <p class="ue-ipucu">Yeni üründe kategori seçince kod serisi, desi ve kişiselleştirme buradan gelir (eklerken değiştirebilirsin). Birden çok kategori seçilirse her bilgi listede <b>üstte olan</b> kategoriden alınır (sıra: Siparişler'deki kategori önceliği). Boş bırakılan bilgi bir sonraki kategoriden gelir. <b>Yazım notu</b> yapay zekâya o kategori için ek bilgi olarak gider (örn. "2 adet anne gülü dahil").</p>
      <div class="ue-tablo"><table><thead><tr><th>Kategori</th><th>Kod serisi</th><th>Desi</th><th>Kişiselleştirme</th><th>Yazım notu</th></tr></thead>
        <tbody>${V.kategoriler.map(satir).join('')}</tbody></table></div>
      <p class="ue-hata" role="alert" data-th></p>
      <div class="ue-dugmeler"><button class="dg dg--yumusak" type="button" data-oner>Mevcut ürünlerden öner</button><button class="dg dg--sade" type="button" data-yenile title="Kategorileri, kişiselleştirme setlerini ve ürün listesini ikas'tan hemen çeker (normalde saatte bir kendiliğinden güncellenir)">ikas'tan yenile</button><span class="bosluk"></span><button class="dg dg--ana" type="button" data-tip-kaydet>Kaydet</button></div>
    </section>`;
    const P = govde;
    P.querySelector('[data-md]').onchange = async ev => { const d = ev.target.files[0]; if (!d) return; if (d.size > 300000) return msj('Dosya çok büyük', 'hata'); P.querySelector('[data-kilavuz]').value = await d.text(); msj('Dosya okundu — Kaydet\'e bas.'); };
    P.querySelector('[data-ayar-kaydet]').onclick = async () => {
      const h = P.querySelector('[data-ah]'); h.textContent = '';
      try { await iste('ayar_kaydet', { govde: { kilavuz: P.querySelector('[data-kilavuz]').value } }); await yukle(); msj('Ayarlar kaydedildi', 'tamam'); }
      catch (er) { h.textContent = er.message; }
    };
    const tbody = P.querySelector('tbody');
    const topla = () => [...tbody.rows].map(tr => {
      const o = { ad: tr.dataset.ad };
      tr.querySelectorAll('[data-k]').forEach(el => { o[el.dataset.k] = el.type === 'checkbox' ? (el.checked ? 1 : 0) : el.value; });
      return o;
    });
    P.querySelector('[data-tip-kaydet]').onclick = async () => {
      const h = P.querySelector('[data-th]'); h.textContent = '';
      try { await iste('kat_kaydet', { govde: { kategoriler: topla() } }); await yukle(); msj('Kategori standartları kaydedildi', 'tamam'); ayarCiz(); } catch (er) { h.textContent = er.message; }
    };
    P.querySelector('[data-oner]').onclick = async ev => {
      const b = ev.target; b.disabled = true; b.textContent = 'Bakılıyor…';
      try {
        const r = await iste('kat_oner', { govde: {} }); let n = 0;
        [...tbody.rows].forEach(tr => {
          const o = r.oneri[tr.dataset.ad], not = tr.querySelector('.ue-oneri'); if (!o) { not.textContent = 'sitede ürünü yok'; return; }
          const bos = k => !tr.querySelector(`[data-k=${k}]`).value;
          if (o.sku_onek && bos('sku_onek')) { tr.querySelector('[data-k=sku_onek]').value = o.sku_onek; n++; }
          if (o.desi != null && bos('desi')) { tr.querySelector('[data-k=desi]').value = sayi(o.desi); n++; }
          if (o.secenek_set_id && bos('secenek_set_id')) { tr.querySelector('[data-k=secenek_set_id]').value = o.secenek_set_id; tr.querySelector('[data-k=set_icerikten]').checked = !!o.set_icerikten; n++; }
          not.textContent = `${o.adet} ürüne bakıldı`;
        });
        msj(n ? `${n} boş alan dolduruldu — kontrol edip Kaydet'e bas.` : 'Doldurulacak boş alan yok (dolu alanlara dokunulmaz).');
      } catch (er) { msj(er.message, 'hata'); }
      b.disabled = false; b.textContent = 'Mevcut ürünlerden öner';
    };
    P.querySelector('[data-yenile]').onclick = async ev => { ev.target.disabled = true; try { const r = await iste('yenile', { govde: {} }); await yukle(); msj(`ikas listeleri yenilendi (${r.kategori} kategori, kişiselleştirme setleri, ürünler)`, 'tamam'); ayarCiz(); } catch (er) { msj(er.message, 'hata'); ev.target.disabled = false; } };
  }

  yukle().then(ciz).catch(er => { govde.innerHTML = `<p class="ue-bos">${e(er.message)}</p>`; });
})();
