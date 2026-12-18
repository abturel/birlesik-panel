/* Sosyal medya ekrani. Sunucu: sosyal.php?api=... */
(() => {
  'use strict';
  const kok = document.getElementById('ue'); if (!kok) return;
  const API = kok.dataset.api, CSRF = kok.dataset.csrf;
  const govde = document.getElementById('ue-govde'), msjEl = kok.querySelector('.ue-msj');
  let V = { paketler: [], platformlar: {}, durumlar: {} }, P = null, filtre = '';

  const e = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const tl = n => n == null || n === '' ? '—' : Number(n).toLocaleString('tr-TR', { maximumFractionDigits: 2 }) + ' ₺';
  const dosya = (id, f, indir) => `${API}?api=dosya&id=${id}&f=${encodeURIComponent(f)}${indir ? '&indir=1' : ''}`;
  let msjT;
  function msj(t, tur = '') { msjEl.textContent = t; msjEl.className = 'ue-msj' + (tur ? ' ue-msj--' + tur : ''); msjEl.hidden = !t; clearTimeout(msjT); if (t && tur !== 'hata') msjT = setTimeout(() => { msjEl.hidden = true; }, 6000); }
  async function iste(api, { govde: g, get, q = '' } = {}) {
    const o = { method: get ? 'GET' : 'POST', credentials: 'same-origin', headers: { 'X-CSRF-Token': CSRF, Accept: 'application/json' } };
    if (g) { o.headers['Content-Type'] = 'application/json'; o.body = JSON.stringify(g); }
    const r = await fetch(`${API}?api=${api}${q}`, o);
    let j = null; try { j = await r.json(); } catch (_) { }
    if (!r.ok || !j || !j.ok) throw new Error((j && (j.hata || j.error)) || `Bağlantı hatası (${r.status})`);
    return j;
  }
  const getir = (api, q = '') => iste(api, { get: true, q });
  const bekle = (b, t) => { b.disabled = true; b.dataset.eski = b.innerHTML; b.innerHTML = `<span class="ue-don" aria-hidden="true"></span> ${e(t)}`; };
  const birak = b => { b.disabled = false; if (b.dataset.eski) b.innerHTML = b.dataset.eski; };
  async function kopyala(t) {
    try { await navigator.clipboard.writeText(t); return true; }
    catch (_) { const a = document.createElement('textarea'); a.value = t; document.body.appendChild(a); a.select(); const ok = document.execCommand('copy'); a.remove(); return ok; }
  }
  const pAd = k => (V.platformlar[k] || {}).ad || k;
  const dCip = d => `<span class="cip sm-d sm-d--${e(d)}">${e(V.durumlar[d] || d)}</span>`;

  async function yukle() { V = await getir('liste', filtre ? '&f=' + filtre : ''); }

  /* ---------- liste ---------- */
  function listeCiz() {
    const L = V.paketler;
    govde.innerHTML = `
      <div class="sm-bar">
        <div class="sm-sekme" role="tablist"><button type="button" role="tab" aria-selected="${!filtre}" data-f="">Paketler</button><button type="button" role="tab" aria-selected="${filtre === 'arsiv'}" data-f="arsiv">Arşiv</button></div>
        <span class="bosluk"></span>
        <button class="dg dg--yumusak" type="button" data-tara>Yeni ürünleri tara</button>
      </div>
      ${!V.tarama ? `<div class="ue-not">ikas'ta yeni açılan ürünler için paket kendiliğinden hazırlanır. İlk taramada mevcut ürünler <b>yeni sayılmaz</b>; eski ürünleri <a href="#sec">+ Ürün seç</a> ile eklersin.</div>` : ''}
      ${!V.video_var ? `<div class="ue-not">Video aracı (ffmpeg) bu sunucuda bulunamadı: paketler videosuz hazırlanır.</div>` : ''}
      ${L.length ? `<div class="ue-liste">${L.map(p => `
        <a class="ue-kart" href="#p${p.id}">
          <div class="ue-kapak">${p.kapak ? `<img src="${dosya(p.id, p.kapak)}" alt="" loading="lazy">` : ''}</div>
          <div class="ue-kart-g"><b>${e(p.urun_ad || 'Ürün')}</b>
            <small>${e(p.sku || '')} · ${p.kaynak === 'yeni' ? 'yeni ürün' : 'elle eklendi'}${p.video ? ' · video' : ''}</small>
            ${p.durum === 'hazirlaniyor' ? '<span class="cip sm-d sm-d--taslak">Hazırlanıyor</span>' : p.durum === 'hata' ? '<span class="cip sm-d sm-d--hata">Hazırlanamadı</span>' : ''}
            <div class="sm-noktalar">${p.g.map(([k, d]) => `<span class="sm-nokta sm-d--${e(d)}" title="${e(pAd(k))}: ${e(V.durumlar[d] || d)}">${e(pAd(k).slice(0, 2))}</span>`).join('')}</div>
          </div></a>`).join('')}</div>`
        : `<p class="ue-bos">${filtre ? 'Arşiv boş.' : 'Henüz paket yok. <a href="#sec">+ Ürün seç</a> ile başla.'}</p>`}`;
    govde.querySelectorAll('[data-f]').forEach(b => b.onclick = async () => { filtre = b.dataset.f; await yukle(); listeCiz(); });
    govde.querySelector('[data-tara]').onclick = async ev => {
      const b = ev.currentTarget; bekle(b, 'Taranıyor…');
      try { const r = await iste('tara', { govde: {} }); await yukle(); listeCiz(); msj(r.yeni ? `${r.yeni} yeni ürün bulundu, ${r.hazirlanan} paket hazırlandı.` : (V.tarama ? 'Yeni ürün yok.' : 'İşaret kondu: bundan sonra açılan ürünler yeni sayılacak.'), 'tamam'); if (r.hata.length) msj(r.hata.join(' · '), 'hata'); }
      catch (er) { msj(er.message, 'hata'); birak(b); }
    };
  }

  /* ---------- urun sec ---------- */
  async function secCiz() {
    govde.innerHTML = `<div class="ue-geri"><a href="#">← Paketler</a></div>
      <section class="ue-panel"><h2>Ürün seç</h2><p class="ue-ipucu">Hiç paylaşılmamış ürünler önce gelir. Paket hazırlamak 30–60 sn sürer (fotoğraflar ikas'tan alınır, video üretilir). Metinleri sonra yapay zekâya yazdırırsın.</p>
      <input type="search" placeholder="Ürün adı veya kodu…" data-ara aria-label="Ürün ara"><div class="sm-urunler" data-l><p class="ue-bos">Yükleniyor…</p></div></section>`;
    const l = govde.querySelector('[data-l]'); let t;
    const ciz = async q => {
      try {
        const r = await getir('urunler', '&q=' + encodeURIComponent(q));
        l.innerHTML = r.urunler.length ? r.urunler.map(u => `<div class="sm-urun">
          <img src="${e(u.gorsel_url || '')}" alt="" loading="lazy"><div><b>${e(u.ad)}</b><small>${e(u.sku || '')}${u.son_paket ? ' · son paket ' + e(u.son_paket.slice(0, 10).split('-').reverse().join('.')) : ' · hiç paylaşılmadı'}</small></div>
          ${u.paket_id ? `<a class="dg dg--sade" href="#p${u.paket_id}">Paketi aç</a>` : `<button class="dg dg--ana" type="button" data-ac="${e(u.id)}">Paket hazırla</button>`}</div>`).join('') : '<p class="ue-bos">Ürün bulunamadı.</p>';
      } catch (er) { l.innerHTML = `<p class="ue-hata">${e(er.message)}</p>`; }
    };
    govde.querySelector('[data-ara]').oninput = ev => { clearTimeout(t); t = setTimeout(() => ciz(ev.target.value.trim()), 250); };
    l.onclick = async ev => {
      const b = ev.target.closest('[data-ac]'); if (!b) return;
      l.querySelectorAll('[data-ac]').forEach(x => { x.disabled = true; }); bekle(b, 'Hazırlanıyor…');
      try { const r = await iste('paket_ac', { govde: { urun_id: b.dataset.ac } }); await yukle(); location.hash = '#p' + r.id; }
      catch (er) { msj(er.message, 'hata'); l.querySelectorAll('[data-ac]').forEach(x => { x.disabled = false; }); birak(b); }
    };
    ciz('');
  }

  /* ---------- paket ---------- */
  async function paketCiz(id) {
    govde.innerHTML = '<p class="ue-bos">Yükleniyor…</p>';
    try { P = (await getir('paket', '&id=' + id)).paket; } catch (er) { govde.innerHTML = `<p class="ue-hata">${e(er.message)}</p>`; return; }
    const u = P.urun || {}, m = P.medya || {}, ek = P.ek || {}, metinVar = P.gonderiler.some(g => (g.metin || '').trim());
    const ark = P.durum === 'arsiv';
    govde.innerHTML = `
      <div class="ue-geri"><a href="#">← Paketler</a><b>${e(P.sku || '')}</b><span>${e(P.urun_ad)}</span>${u.link ? `<a href="${e(u.link)}" target="_blank" rel="noopener">sitede gör ↗</a>` : ''}</div>
      ${P.durum === 'hata' ? `<div class="ue-not"><b>Hazırlanamadı:</b> ${e(P.hata || '')} <button class="dg dg--sade" type="button" data-hazirla>Tekrar dene</button></div>` : ''}
      ${P.durum === 'hazirlaniyor' ? `<div class="ue-not">Paket hazırlanmayı bekliyor. <button class="dg dg--ana" type="button" data-hazirla>Şimdi hazırla</button></div>` : ''}
      <div class="sm-izgara">
        <section class="ue-panel sm-sol">
          <h2>Ürün</h2>
          <p class="sm-bilgi">${tl(u.indirimli || u.fiyat)}${u.indirimli ? ` <s>${tl(u.fiyat)}</s>` : ''} · ${e((u.kategoriler || []).join(', '))}${u.aktif === false ? ' · <b>ikas\'ta satışa kapalı</b>' : ''}<br><small class="ue-soluk">ikas'tan okundu: ${e(u.okuma || '—')}</small></p>
          <form class="sm-renk" data-renk><label>Ürünün renkleri <small class="ue-soluk">(fotoğrafa bakıp sen yaz; yapay zekâ yalnız bunları kullanır)</small><input name="renkler" value="${e(ek.renkler || '')}" placeholder="örn. pudra pembe, beyaz, gold"></label><button class="dg dg--sade" type="submit">Kaydet</button></form>
          ${(m.kaynak || []).length ? `<details class="sm-tas" ${P.tasarim_kontrol.length ? 'open' : ''}><summary>Tasarım yazıları</summary>
            <form data-tas>
              <label>Özellik etiketleri <small class="ue-soluk">(virgülle, en çok 3; yalnız üründe gerçekten olan)</small><input name="oz" value="${e((ek.ozellikler || []).join(', '))}"></label>
              ${m.kaynak.map((f, i) => { const y = (ek.fotolar || [])[i] || { b: '', a: '', kullan: true }; return `<div class="sm-foto">
                <img src="${dosya(P.id, 'kaynak/' + f)}" alt="" loading="lazy">
                <div><input name="b${i}" value="${e(y.b)}" placeholder="Başlık (story / video)" aria-label="${i + 1}. fotoğraf başlığı"><input name="a${i}" value="${e(y.a)}" placeholder="Alt yazı" aria-label="${i + 1}. fotoğraf alt yazısı">
                <label class="ue-k"><input type="checkbox" name="k${i}" ${y.kullan !== false ? 'checked' : ''}> story ve videoda kullan</label></div></div>`; }).join('')}
              ${P.tasarim_kontrol.length ? `<ul class="sm-kontrol">${P.tasarim_kontrol.map(x => `<li>! ${e(x)}</li>`).join('')}</ul>` : ''}
              <button class="dg dg--ana" type="submit">Kaydet ve tasarımları yenile</button>
            </form></details>` : ''}
          ${m.video ? `<h3>Kısa video <small class="ue-soluk">(Shorts · Reels · TikTok)</small></h3><video class="sm-video" controls playsinline preload="metadata" ${(m.story || []).length ? `poster="${dosya(P.id, m.story[0])}"` : ''} src="${dosya(P.id, m.video)}"></video>
            <div class="sm-dl"><a class="dg dg--sade" href="${dosya(P.id, m.video, 1)}">Videoyu indir</a></div>` : ''}
          ${Object.entries(V.olculer || {}).filter(([k]) => (m[k] || []).length).map(([k, ad]) => `
            <h3>${e(ad)}</h3><div class="sm-resimler">${m[k].map(f => `<a href="${dosya(P.id, f, 1)}" title="İndir"><img src="${dosya(P.id, f)}" alt="" loading="lazy"></a>`).join('')}</div>
            <div class="sm-dl"><a class="dg dg--sade" href="${API}?api=zip&id=${P.id}&tur=${k}">Hepsini indir (${m[k].length})</a></div>`).join('')}
          <p class="ue-ipucu">Görseller ikas'taki fotoğrafların kendisi: yalnız ölçüye sığdırılır, boşluklar aynı fotoğrafın bulanık hâliyle doldurulur. Ürüne dokunulmaz.</p>
          ${P.durum !== 'hazirlaniyor' ? `<button class="dg dg--sade" type="button" data-hazirla>↻ ikas'tan yeniden hazırla</button>` : ''}
          <button class="dg dg--sade" type="button" data-arsiv>${ark ? 'Arşivden çıkar' : 'Arşive al'}</button>
        </section>
        <section class="sm-sag">
          ${P.durum === 'hazir' || ark ? `<div class="ue-panel sm-ai">
            ${metinVar ? `<label>Yapay zekâya düzelttir<textarea data-not rows="2" maxlength="1000" placeholder="Ne değişsin? Örn: Instagram metnini kısalt · YouTube başlığına 'isteme çiçeği' ekle"></textarea></label>
              <div class="ue-dugmeler"><button class="dg dg--ana" type="button" data-duzelt>✎ Bu notla düzelt</button><button class="dg dg--sade" type="button" data-yaz>↻ Baştan yaz</button></div>`
              : `<button class="dg dg--ana dg--buyuk ue-ai" type="button" data-yaz>✨ Tüm platformların metnini yaz</button>`}
            <p class="ue-ipucu">Yapay zekâ yalnız ikas'taki ürün bilgisini kullanır; her metin kurallara göre denetlenir (renk, fiyat, yasak ifade, uzunluk). Her istek küçük bir OpenAI ücreti.</p>
            ${(ek.uyarilar || []).length ? `<div class="ue-not"><b>Kontrol et:</b><ul>${ek.uyarilar.map(x => `<li>${e(x)}</li>`).join('')}</ul></div>` : ''}
            ${(ek.duzeltmeler || []).length ? `<details class="ue-gecmis"><summary>Önceki düzeltmeler (${ek.duzeltmeler.length})</summary><ul>${ek.duzeltmeler.map(d => `<li>${e(d)}</li>`).join('')}</ul></details>` : ''}
          </div>` : ''}
          ${P.gonderiler.map(gonderiKart).join('')}
        </section>
      </div>`;
    baglaPaket();
  }
  function gonderiKart(g) {
    const pl = V.platformlar[g.platform] || {}, kilit = g.durum === 'yayinlandi', hata = (g.kontrol || []).filter(k => k.tur === 'hata');
    const medya = { video: 'video', pin: 'Pinterest görseli', kare: 'kare görsel', dikey: '4:5 görsel' }[pl.medya] || '';
    return `<form class="ue-panel sm-g" data-g="${g.id}" novalidate>
      <div class="sm-g-ust"><h2>${e(pl.ad || g.platform)}</h2>${pl.meta ? '<span class="cip">kopyala · paylaş</span>' : `<span class="cip">${pl.otomatik ? 'otomatik' : 'otomatik kapalı'}</span>`}<span class="bosluk"></span>${dCip(g.durum)}</div>
      ${(g.kontrol || []).length && (g.metin || '').trim() ? `<ul class="sm-kontrol">${g.kontrol.map(k => `<li class="sm-k--${e(k.tur)}">${k.tur === 'hata' ? '✕' : '!'} ${e(k.mesaj)}</li>`).join('')}</ul>` : (g.metin ? '<p class="sm-temiz">✓ Kurallara uygun</p>' : '')}
      ${pl.baslik ? `<label>Başlık <small data-say="baslik">${(g.baslik || '').length}/${pl.baslik}</small><input name="baslik" value="${e(g.baslik || '')}" ${kilit ? 'readonly' : ''}></label>` : ''}
      <label>Metin <small data-say="metin"></small><textarea name="metin" rows="6" ${kilit ? 'readonly' : ''}>${e(g.metin || '')}</textarea></label>
      ${pl.etiket ? `<label>Etiketler <small>(boşlukla ayır, en çok ${pl.etiket})</small><input name="etiketler" value="${e((g.etiketler || []).map(x => '#' + x).join(' '))}" ${kilit ? 'readonly' : ''}></label>` : ''}
      ${pl.link ? `<label>Link<input name="link" value="${e(g.link || '')}" inputmode="url" ${kilit ? 'readonly' : ''}></label>` : ''}
      ${g.dis_url ? `<p class="ue-ipucu">Paylaşım: <a href="${e(g.dis_url)}" target="_blank" rel="noopener">${e(g.dis_url)}</a></p>` : ''}
      <div class="ue-dugmeler">
        ${kilit ? '' : `<button class="dg" type="submit">Kaydet</button>`}
        <button class="dg dg--ana" type="button" data-kopya>Metni kopyala</button>
        ${medya ? `<a class="dg dg--sade" href="${pl.medya === 'video' ? (P.medya.video ? dosya(P.id, P.medya.video, 1) : '#') : `${API}?api=zip&id=${P.id}&tur=${pl.medya}`}">${e(medya)} indir</a>` : ''}
        ${g.platform === 'instagram' && P.medya.video ? `<a class="dg dg--sade" href="${dosya(P.id, P.medya.video, 1)}">Reels videosu</a>` : ''}
        <span class="bosluk"></span>
        ${['elle', 'atlandi', 'onayli'].includes(g.durum) ? `<button class="dg dg--sade" type="button" data-durum="hazir">Geri al</button>` : kilit ? '' : `
          <button class="dg dg--sade" type="button" data-durum="atlandi">Atla</button>
          <button class="dg dg--yumusak" type="button" data-durum="elle">Paylaştım ✓</button>
          ${pl.oto ? `<button class="dg dg--yumusak" type="button" data-durum="onayli" ${!V.yayin_acik || hata.length || !pl.otomatik ? 'disabled' : ''} title="${!V.yayin_acik ? 'Otomatik paylaşım canlı panelde, hesap bağlanınca açılır' : !pl.otomatik ? 'Ayarlar’da bu platform için otomatiği aç' : hata.length ? 'Önce kural hatalarını düzelt' : 'Sıraya al'}">Otomatik paylaş</button>` : ''}`}
      </div>
      <p class="ue-hata" role="alert"></p>
    </form>`;
  }
  function baglaPaket() {
    const yaz = async (b, not = '', platform = '') => {
      if (!not && P.gonderiler.some(g => (g.metin || '').trim()) && !confirm('Tüm metinler baştan yazılsın mı? Elle yaptığın düzeltmeler gider.')) return;
      govde.querySelectorAll('[data-yaz],[data-duzelt]').forEach(x => { x.disabled = true; }); bekle(b, 'Yazılıyor… (30–60 sn)');
      try { await iste('yaz', { govde: { id: P.id, not, platform } }); msj(not ? 'Düzeltildi — kontrol et.' : 'Metinler hazır — kontrol et.', 'tamam'); await yukle(); paketCiz(P.id); }
      catch (er) { msj(er.message, 'hata'); govde.querySelectorAll('[data-yaz],[data-duzelt]').forEach(x => { x.disabled = false; }); birak(b); }
    };
    govde.querySelectorAll('[data-yaz]').forEach(b => b.onclick = () => yaz(b));
    const dz = govde.querySelector('[data-duzelt]');
    if (dz) dz.onclick = () => { const n = govde.querySelector('[data-not]').value.trim(); if (!n) { govde.querySelector('[data-not]').focus(); return msj('Ne değişsin, kısaca yaz.', 'hata'); } yaz(dz, n); };
    govde.querySelectorAll('[data-hazirla]').forEach(b => b.onclick = async () => {
      if (P.durum === 'hazir' && !confirm('Fotoğraflar ve video ikas\'tan yeniden hazırlansın mı? Metinler kalır.')) return;
      bekle(b, 'Hazırlanıyor… (30–60 sn)');
      try { await iste('hazirla', { govde: { id: P.id } }); msj('Hazırlandı.', 'tamam'); await yukle(); paketCiz(P.id); } catch (er) { msj(er.message, 'hata'); birak(b); }
    });
    const tf = govde.querySelector('[data-tas]');
    if (tf) tf.onsubmit = async ev => {
      ev.preventDefault(); const b = tf.querySelector('[type=submit]'); bekle(b, 'Tasarımlar yenileniyor… (30–60 sn)');
      const fotolar = (P.medya.kaynak || []).map((_, i) => ({ b: tf['b' + i].value, a: tf['a' + i].value, kullan: tf['k' + i].checked }));
      try { await iste('tasarim', { govde: { id: P.id, ozellikler: tf.oz.value.split(',').map(x => x.trim()).filter(Boolean), fotolar } }); msj('Tasarımlar yenilendi.', 'tamam'); paketCiz(P.id); }
      catch (er) { msj(er.message, 'hata'); birak(b); }
    };
    const rf = govde.querySelector('[data-renk]');
    if (rf) rf.onsubmit = async ev => { ev.preventDefault(); try { await iste('renk', { govde: { id: P.id, renkler: rf.renkler.value } }); msj('Renkler kaydedildi, metinler yeniden denetlendi.', 'tamam'); paketCiz(P.id); } catch (er) { msj(er.message, 'hata'); } };
    const ar = govde.querySelector('[data-arsiv]');
    if (ar) ar.onclick = async () => { try { await iste('arsiv', { govde: { id: P.id, geri: P.durum === 'arsiv' } }); await yukle(); location.hash = ''; } catch (er) { msj(er.message, 'hata'); } };
    govde.querySelectorAll('form[data-g]').forEach(f => {
      const g = P.gonderiler.find(x => x.id == f.dataset.g), pl = V.platformlar[g.platform] || {}, h = f.querySelector('.ue-hata');
      const say = () => {
        const t = f.metin.value.length + (f.etiketler && f.etiketler.value.trim() ? f.etiketler.value.trim().length + 2 : 0);
        const s = f.querySelector('[data-say=metin]'); s.textContent = `${t}/${pl.metin}`; s.classList.toggle('sm-asim', t > pl.metin);
        const sb = f.querySelector('[data-say=baslik]'); if (sb) { sb.textContent = `${f.baslik.value.length}/${pl.baslik}`; sb.classList.toggle('sm-asim', f.baslik.value.length > pl.baslik); }
      };
      say(); f.addEventListener('input', say);
      const veri = () => ({ gonderi_id: g.id, baslik: f.baslik ? f.baslik.value : '', metin: f.metin.value, etiketler: f.etiketler ? f.etiketler.value : '', link: f.link ? f.link.value : '' });
      const kaydet = async () => { await iste('kaydet', { govde: veri() }); };
      f.onsubmit = async ev => { ev.preventDefault(); h.textContent = ''; try { await kaydet(); msj(pl.ad + ' kaydedildi.', 'tamam'); await yukle(); paketCiz(P.id); } catch (er) { h.textContent = er.message; } };
      f.querySelector('[data-kopya]').onclick = async () => {
        const et = f.etiketler ? f.etiketler.value.trim().split(/[\s,]+/).filter(Boolean).map(x => '#' + x.replace(/^#/, '')) : [];
        const t = (f.baslik && f.baslik.value.trim() && !pl.meta ? f.baslik.value.trim() + '\n\n' : '') + f.metin.value.trim() + (f.link && f.link.value && !f.metin.value.includes(f.link.value) ? '\n\n' + f.link.value : '') + (et.length ? '\n\n' + et.join(' ') : '');
        msj(await kopyala(t) ? `${pl.ad} metni kopyalandı.` : 'Kopyalanamadı.', 'tamam');
      };
      f.querySelectorAll('[data-durum]').forEach(b => b.onclick = async () => {
        h.textContent = ''; const d = b.dataset.durum; let dis = '';
        try {
          if (d !== 'hazir' && d !== 'atlandi' && !g.durum.match(/elle|atlandi|onayli/)) await kaydet();
          if (d === 'elle') { dis = (prompt(`${pl.ad} paylaşımının linki (isteğe bağlı, boş bırakabilirsin):`, '') || '').trim(); }
          await iste('durum', { govde: { gonderi_id: g.id, durum: d, dis_url: dis } }); await yukle(); paketCiz(P.id);
        } catch (er) { h.textContent = er.message; }
      });
    });
  }

  /* ---------- ayarlar ---------- */
  async function ayarCiz() {
    govde.innerHTML = '<p class="ue-bos">Yükleniyor…</p>';
    let A; try { A = await getir('ayarlar'); } catch (er) { govde.innerHTML = `<p class="ue-hata">${e(er.message)}</p>`; return; }
    govde.innerHTML = `<div class="ue-geri"><a href="#">← Paketler</a></div>
      <section class="ue-panel"><h2>Platformlar</h2>
        <p class="ue-ipucu">Kapalı platform için metin yazılmaz. Meta (Instagram, Facebook, Threads) hiçbir zaman otomatik paylaşılmaz: hazır metin ve görseli kopyalayıp sen paylaşırsın. ${A.gelistirme ? '<b>Bu geliştirme kopyasında otomatik paylaşım kapalı</b>; canlı panelde, hesaplar bağlanınca açılır.' : ''}</p>
        <div class="ue-tablo"><table><thead><tr><th>Platform</th><th>Kullan</th><th>Otomatik paylaş</th><th>Onay beklemeden</th></tr></thead><tbody>
          ${Object.entries(A.platformlar).map(([k, p]) => `<tr data-p="${k}"><td><b>${e(p.ad)}</b></td>
            <td><input type="checkbox" data-k="aktif" ${p.aktif ? 'checked' : ''} aria-label="${e(p.ad)} kullan"></td>
            ${p.oto ? `<td><input type="checkbox" data-k="otomatik" ${p.otomatik ? 'checked' : ''} aria-label="${e(p.ad)} otomatik"></td><td><input type="checkbox" data-k="onaysiz" ${p.onaysiz ? 'checked' : ''} aria-label="${e(p.ad)} onaysız"></td>`
              : `<td colspan="2" class="ue-soluk">kopyala · paylaş${p.meta ? ' (Meta)' : ''}</td>`}</tr>`).join('')}
        </tbody></table></div>
        <p class="ue-ipucu"><b>Onay beklemeden</b>: kurallara takılmayan gönderi senin onayın olmadan sıraya girer. İlk haftalar kapalı tutmanı öneririm.</p>
      </section>
      <section class="ue-panel"><h2>Otomatik hazırlama</h2>
        <label class="ue-k"><input type="checkbox" data-a="oto_yeni" ${A.oto_yeni ? 'checked' : ''}> ikas'ta yeni ürün açılınca paketi (görseller + video) kendiliğinden hazırla</label>
        <label class="ue-k"><input type="checkbox" data-a="ai_oto" ${A.ai_oto ? 'checked' : ''}> Metinleri de yapay zekâya kendiliğinden yazdır <small class="ue-soluk">(her yeni ürün için küçük bir OpenAI ücreti)</small></label>
      </section>
      <section class="ue-panel"><h2>Kurallar</h2>
        <p class="ue-ipucu">Yapay zekâ her metinde bu kurallara uyar. Ayrıca sistem her metni kendisi denetler: <b>ürün bilgisinde olmayan renk</b>, <b>ikas'takinden farklı fiyat</b>, aşağıdaki yasak ifadeler ve platform uzunluk sınırları. Hatalı gönderi otomatik paylaşılmaz.</p>
        <label>Kurallar (her satıra bir kural)<textarea data-a="kurallar" rows="8">${e(A.kurallar)}</textarea></label>
        <label>Yasak ifadeler (her satıra bir tane)<textarea data-a="yasak" rows="4">${e(A.yasak)}</textarea></label>
        <div class="ue-sira"><label>Site adresi<input data-a="site" value="${e(A.site)}"></label><p class="ue-ipucu">Yapay zekâ modeli (<b>${e(A.model)}</b>) <a href="ayarlar.php#urun-icerik/ai-model" target="_top">Ayarlar › Ürün & İçerik</a>'e taşındı.</p></div>
      </section>
      <section class="ue-panel"><h2>Tasarım</h2>
        <p class="ue-ipucu">Görsellerin vurgu renkleri ve üstte yazan kullanım satırı. Değiştirince yeni paketlerde geçerli olur; mevcut bir paket için pakette “Kaydet ve tasarımları yenile”.</p>
        <div class="ue-sira sm-renkler">
          <label>Bento gönderi<input type="color" data-a="renk_bento" value="${e(A.renkler.bento)}"></label>
          <label>Editoryal gönderi<input type="color" data-a="renk_editoryal" value="${e(A.renkler.editoryal)}"></label>
          <label>Story ve video<input type="color" data-a="renk_story" value="${e(A.renkler.story)}"></label>
        </div>
        <label>Kullanım satırı<input data-a="kullanim" value="${e(A.kullanim)}" maxlength="60"></label>
      </section>
      <p class="ue-hata" role="alert" data-h></p>
      <div class="ue-dugmeler"><span class="bosluk"></span><button class="dg dg--ana" type="button" data-kaydet>Kaydet</button></div>
      <section class="ue-panel sm-sistem"><h2>Sistem kontrolü</h2><p class="ue-ipucu">Canlıya alınca buraya bak: hepsi ✓ olmalı. Eksik olan için ne yapılacağı docs/sosyal-medya.md'de yazılı.</p>
        <ul>${A.sistem.map(x => `<li class="${x.ok ? 'ok' : ''}"><b>${x.ok ? '✓' : '✕'} ${e(x.ad)}</b> <span>${e(x.not)}</span></li>`).join('')}</ul></section>`;
    govde.querySelector('[data-kaydet]').onclick = async () => {
      const o = { platformlar: {} };
      govde.querySelectorAll('tr[data-p]').forEach(tr => { const x = {}; tr.querySelectorAll('[data-k]').forEach(c => { x[c.dataset.k] = c.checked; }); o.platformlar[tr.dataset.p] = x; });
      govde.querySelectorAll('[data-a]').forEach(el => { o[el.dataset.a] = el.type === 'checkbox' ? el.checked : el.value; });
      try { await iste('ayar_kaydet', { govde: o }); await yukle(); msj('Ayarlar kaydedildi.', 'tamam'); } catch (er) { govde.querySelector('[data-h]').textContent = er.message; }
    };
  }

  kok.querySelectorAll('[data-git]').forEach(b => b.onclick = () => { location.hash = '#' + b.dataset.git; });
  async function yonlen() {
    const h = location.hash.slice(1); window.scrollTo(0, 0);
    try { if (!V.platformlar || !Object.keys(V.platformlar).length) await yukle(); } catch (er) { govde.innerHTML = `<p class="ue-hata">${e(er.message)}</p>`; return; }
    if (h === 'sec') return secCiz();
    if (h === 'ayar') return ayarCiz();
    if (/^p\d+$/.test(h)) return paketCiz(+h.slice(1));
    await yukle(); listeCiz();
  }
  window.addEventListener('hashchange', yonlen); yonlen();
})();
