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

  /* ---------------- yonlendirme ---------------- */
  function git(h) { if (location.hash !== '#' + h) location.hash = h; else ciz(); }
  window.addEventListener('hashchange', ciz);
  kok.addEventListener('click', ev => { const b = ev.target.closest('[data-git]'); if (b) { ev.preventDefault(); git(b.dataset.git); } });
  async function ciz() {
    const h = location.hash.slice(1);
    try {
      if (h === 'yeni') return yeniCiz();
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
  }
  let listeFiltre = '';

  /* ---------------- yeni urun ---------------- */
  let yeniDosyalar = [];
  function yeniCiz() {
    yeniDosyalar = [];
    govde.innerHTML = `
    <form class="ue-yeni" novalidate>
      <div class="ue-yeni-sol">
      <div class="ue-adim"><span>1</span><h2>Resimler</h2></div>
      <label class="ue-birak" tabindex="0">
        <input type="file" accept="image/jpeg,image/png,image/webp" multiple hidden>
        <b>Resimleri buraya bırak ya da seç</b><small>JPEG, PNG, WebP · en çok 15 resim · ilk resim kapak olur</small>
      </label>
      <div class="ue-resimler" data-yeni-resim></div>
      <div class="ue-adim"><span>2</span><h2>Ürünü anlat</h2></div>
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
      <div class="ue-katlar ue-katlar--yeni">${V.kategoriler.map(k => `<label class="ue-kcip${+k.haric ? ' ue-kcip--genel' : ''}"><input type="checkbox" name="kategori_idleri[]" value="${e(k.id)}"><span>${e(k.ad)}</span></label>`).join('')}</div>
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
      <div class="ue-dugmeler"><button type="button" class="dg" data-git="">Vazgeç</button><button class="dg dg--ana" type="submit">Kaydet ve içeriği oluştur →</button></div>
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
        if (el.dataset.elle) { kay.textContent = 'elle değiştirildi'; return; }
        let d = v[k] ? v[k].v : '', kaynak = v[k] ? v[k].k : '';
        if (k === 'secenek_set_id' && v.set_icerikten) { d = '__icerik'; kaynak = v.set_icerikten.k; }
        el.value = k === 'desi' ? sayi(d) : d; kay.textContent = kaynak ? '← ' + kaynak : (ids.length ? 'bu kategoride standart yok' : '');
      });
      setAlan();
    };
    f.querySelectorAll('[data-alan]').forEach(el => el.addEventListener('change', () => { el.dataset.elle = '1'; el.closest('label').querySelector('.ue-kaynak').textContent = 'elle değiştirildi'; setAlan(); }));
    f.querySelector('.ue-katlar--yeni').addEventListener('change', doldur);
    f.querySelector('[data-kat-ara]').oninput = ev => { const q = ev.target.value.toLocaleLowerCase('tr'); f.querySelectorAll('.ue-katlar--yeni .ue-kcip').forEach(l => { l.hidden = q && !l.textContent.toLocaleLowerCase('tr').includes(q) && !l.querySelector('input').checked; }); };
    f.querySelector('[data-kat-ara]').addEventListener('keydown', ev => { if (ev.key === 'Enter') ev.preventDefault(); });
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
      const hata = f.querySelector('.ue-hata'), btn = f.querySelector('[type=submit]');
      const fd = new FormData(f);
      if (!yeniDosyalar.length) return void (hata.textContent = 'En az bir resim ekle.');
      if (!fd.getAll('kategori_idleri[]').length) return void (hata.textContent = 'En az bir kategori seç.');
      if (!fd.get('sku_onek')) return void (hata.textContent = 'Kod serisini seç.');
      if (String(fd.get('kaba_metin')).trim().length < 10) return void (hata.textContent = 'Ürünü birkaç cümleyle anlat.');
      if (!String(fd.get('fiyat')).trim()) return void (hata.textContent = 'Satış fiyatını gir.');
      hata.textContent = ''; btn.disabled = true; btn.textContent = 'Kaydediliyor…';
      try {
        const r = await iste('taslak_ac', { form: fd });
        const h2 = await resimYukle(r.id, yeniDosyalar.map(d => d.d), t => { btn.textContent = t; });
        if (h2.length) msj('Bazı resimler eklenmedi: ' + h2.join(', '), 'hata');
        await yukle(); if (h2.length < yeniDosyalar.length) sessionStorage.setItem('ue_ai_' + r.id, '1'); git('t' + r.id);
      } catch (er) { hata.textContent = er.message; btn.disabled = false; btn.textContent = 'Kaydet ve içeriği oluştur →'; }
    };
  }

  /* ---------------- detay / kontrol ---------------- */
  let T = null;
  async function detayCiz(id) {
    T = (await getir('taslak&id=' + id)).taslak;
    const ic = T.icerik || {}, gon = T.durum === 'gonderildi', dis = gon ? 'disabled' : '';
    const sayac = (n, en) => `<small class="ue-say" data-en="${en}"></small>`;
    const s = set(T.secenek_set_id);
    govde.innerHTML = `
    <div class="ue-geri"><a href="#">← Ürünler</a><span class="cip ue-d--${e(T.durum)}">${e(V.durumlar[T.durum] || T.durum)}</span><b>${e(T.sku || '')}</b><span>${e(katAd(T.kategori_idleri).join(', '))}</span></div>
    <div class="ue-detay">
      <section class="ue-sol">
        <div class="ue-resimler ue-resimler--d">${T.gorseller.map((g, i) => `<figure class="ue-resim">${i === 0 ? '<span class="ue-kapak-r">Kapak</span>' : ''}<a href="${resimUrl(T.id, g.f)}" target="_blank" rel="noopener"><img src="${resimUrl(T.id, g.f, 360)}" alt="${i + 1}. resim" loading="lazy"></a>
          ${gon ? '' : `<div><button type="button" data-i="${i}" data-y="-1" aria-label="Sola al" ${i ? '' : 'disabled'}>←</button><button type="button" data-i="${i}" data-y="1" aria-label="Sağa al" ${i < T.gorseller.length - 1 ? '' : 'disabled'}>→</button><button type="button" data-i="${i}" data-sil aria-label="Çıkar">✕</button></div>`}</figure>`).join('')}
          ${gon ? '' : `<label class="ue-resim ue-resim--ekle"><input type="file" accept="image/jpeg,image/png,image/webp" multiple hidden>+ Resim ekle</label>`}</div>
        <details class="ue-kaba" open><summary>Senin anlatımın</summary><p>${e(T.kaba_metin).replace(/\n/g, '<br>')}</p></details>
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
        <label>Ürün adı ${sayac(0, 0)}<input name="baslik" value="${e(ic.baslik)}" maxlength="250"></label>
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
        <details class="ue-seo" ${ic.meta_baslik || ic.meta_aciklama || ic.slug || (ic.etiketler || []).length ? 'open' : ''}><summary>SEO alanları <small>isteğe bağlı — boş bırakırsan ikas kendisi oluşturur</small></summary>
          <label>Meta başlık ${sayac(0, 60)}<input name="meta_baslik" value="${e(ic.meta_baslik)}" maxlength="200"></label>
          <label>Meta açıklama ${sayac(0, 160)}<textarea name="meta_aciklama" rows="3" maxlength="400">${e(ic.meta_aciklama)}</textarea></label>
          <label>Sayfa adresi<span class="ue-slug"><small>kyhome.com.tr/</small><input name="slug" value="${e(ic.slug)}" maxlength="200"></span></label>
          <label>Etiketler <small>noktalı virgülle ayır</small><textarea name="etiketler" rows="2">${e((ic.etiketler || []).join('; '))}</textarea></label>
        </details>
        <div class="ue-kat"><span>Kategoriler</span><input type="search" placeholder="Kategori ara…" data-kat-ara>
          <div class="ue-katlar">${V.kategoriler.map(k => `<label class="ue-kcip"><input type="checkbox" name="kategori_idleri" value="${e(k.id)}" ${T.kategori_idleri.includes(k.id) ? 'checked' : ''}><span>${e(k.ad)}</span></label>`).join('')}</div></div>
        </fieldset>
        <p class="ue-hata" role="alert"></p>
        <div class="ue-dugmeler">
          ${gon ? '' : `<button type="button" class="dg dg--sade" data-sil-taslak>Sil</button><span class="bosluk"></span>
          <button type="submit" class="dg">Kaydet</button><button type="submit" class="dg dg--ana" data-kontrol>Kontrol ettim ✓</button>`}
        </div>
        <div class="ue-ikas">
          <button type="button" class="dg dg--yumusak" data-onizle>ikas'a gidecek veriyi göster</button>
          ${ikasDurum(T, gon)}
          <pre class="ue-pre" hidden></pre>
        </div>
      </form>
    </div>`;
    baglaDetay();
    if (!gon && sessionStorage.getItem('ue_ai_' + T.id) && !ic.baslik) { sessionStorage.removeItem('ue_ai_' + T.id); aiCalistir(); }
  }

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
    const sayaclar = () => f.querySelectorAll('.ue-say').forEach(s => { const el = s.parentElement.querySelector('input,textarea'); const n = el.value.length, en = +s.dataset.en; s.textContent = en ? `${n}/${en}` : `${n} karakter`; s.classList.toggle('fazla', en > 0 && n > en); });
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
    f.querySelector('[data-kat-ara]').oninput = ev => { const q = ev.target.value.toLocaleLowerCase('tr'); f.querySelectorAll('.ue-kcip').forEach(l => { l.hidden = q && !l.textContent.toLocaleLowerCase('tr').includes(q) && !l.querySelector('input').checked; }); };
    let gonderen = null;
    f.querySelectorAll('[type=submit]').forEach(b => b.addEventListener('click', () => { gonderen = b; }));
    f.onsubmit = async ev => {
      ev.preventDefault(); hata.textContent = '';
      const a = formAlan(f); if (gonderen && gonderen.hasAttribute('data-kontrol')) a.kontrol_edildi = 1;
      try {
        T = (await iste('kaydet', { govde: { id: T.id, alan: a } })).taslak;
        msj(T.durum === 'hazir' ? 'Kaydedildi, kontrol edildi ✓' : 'Kaydedildi', 'tamam'); await yukle(); detayCiz(T.id);
      } catch (er) { hata.textContent = er.message; }
    };
    const sil = f.querySelector('[data-sil-taslak]');
    if (sil) sil.onclick = async () => { if (!confirm('Bu taslak silinsin mi? (Resimler sunucuda yedekte kalır.)')) return; try { await iste('sil', { govde: { id: T.id } }); await yukle(); git(''); msj('Taslak silindi'); } catch (er) { hata.textContent = er.message; } };
    const gb = f.querySelector('[data-gonder]');
    if (gb) gb.onclick = async () => {
      if (!confirm(`${T.sku} ikas'ta GİZLİ ürün olarak açılsın mı?\n\nSatışa çıkmaz; ikas panelinde kontrol edip sen yayınlarsın. Gönderdikten sonra bu ekrandan değiştirilemez.`)) return;
      gb.disabled = true; gb.innerHTML = '<span class="ue-don" aria-hidden="true"></span> Gönderiliyor… (resimlerle 1–2 dk)';
      try { const r = await iste('gonder', { govde: { id: T.id } }); await yukle(); await detayCiz(T.id);
        const ik = (r.taslak.icerik || {}).ikas || {}; msj(ik.eksik && ik.eksik.length ? 'ikas\'ta gizli açıldı, ama eksik kaldı: ' + ik.eksik.join(' · ') : 'ikas\'ta gizli ürün açıldı. ikas panelinde kontrol edip yayınla.', ik.eksik && ik.eksik.length ? 'hata' : 'tamam'); }
      catch (er) { hata.textContent = er.message; gb.disabled = false; gb.textContent = 'ikas\'a gönder (gizli)'; }
    };
    f.querySelector('[data-onizle]').onclick = async () => {
      const pre = f.querySelector('.ue-pre');
      try { const r = await getir('onizle&id=' + T.id); pre.textContent = (r.sorunlar.length ? '⚠ Eksik: ' + r.sorunlar.join(', ') + '\n' : '✓ Gönderime hazır\n') + ((r.bilgi || []).length ? 'ℹ ' + r.bilgi.join(', ') + '\n' : '') + ((r.ozel_alanlar || []).length ? '\nÖzel alanlar:\n' + r.ozel_alanlar.map(x => '  • ' + x).join('\n') + '\n' : '') + '\n' + JSON.stringify(r.girdi, null, 2); pre.hidden = false; }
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

  function ikasDurum(T, gon) {
    const ik = (T.icerik || {}).ikas;
    if (gon || T.ikas_urun_id) return `<p class="ue-ipucu ue-ikas-ok">✓ ikas'ta <b>gizli</b> ürün olarak açıldı${ik ? ` (${e(ik.zaman)}, ${e(ik.kim)}; resim ${e(ik.gorsel || '?')}${ik.stok != null ? ', stok ' + e(ik.stok) : ''})` : ''}. ikas panelinde Ürünler'de <b>${e(T.sku || '')}</b> koduyla bulup kontrol et, sonra yayınla.</p>`
      + (T.hata ? `<p class="ue-ipucu ue-ikas-eksik">⚠ Eksik kalanlar: ${e(T.hata)} — ikas panelinden tamamla.</p>` : '');
    if (!V.ikas_yazabilir) return `<button type="button" class="dg" disabled>ikas'a gönder</button><p class="ue-ipucu">${e(V.ikas_neden || 'ikas\'a gönderim kapalı.')} Ayar: <a href="ayarlar.php#siparis-ikas/ikas-yaz">Ayarlar › Siparişler & ikas › ikas ürün yazma</a>.</p>`;
    if (T.durum !== 'hazir') return `<button type="button" class="dg" disabled>ikas'a gönder (gizli)</button><p class="ue-ipucu">Göndermek için önce içeriği kontrol edip <b>Kontrol ettim ✓</b> de. Ürün ikas'ta <b>gizli</b> açılır; sen bakıp yayınlarsın.</p>`;
    return `<button type="button" class="dg dg--ana" data-gonder>ikas'a gönder (gizli)</button><p class="ue-ipucu">Ürün ikas'ta <b>gizli</b> açılır (satışa çıkmaz): resimler, fiyat, stok, kategori ve etiketlerle. ikas panelinde kontrol edip sen yayınlarsın.</p>`;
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
