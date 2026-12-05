/* Siparis penceresi: folyo kalemleri (tarihsiz / farkli yazi / sil / ekle) + cikolata etiketi sayfa sayisi.
   siparisler.php'ye CSRF'li POST; degisiklik folyo is kuyruguna aninda yansir. Metinler textContent ile yazilir (XSS yok). */
(function () {
  'use strict';
  var dlg = document.getElementById('fy-dlg'), ic = document.getElementById('fy-ic'), liste = document.getElementById('sp-aktif');
  if (!dlg || !ic || !liste) return;
  var csrf = liste.getAttribute('data-csrf'), sid = 0, ad = '', son = null, mesaj = '';
  var DURUM = { kuyrukta: ['Kuyrukta', 'cip--yarin'], kesildi: ['Kesildi', 'cip--tamam'], bekliyor: ['Şablon yok', 'cip--bugun'] };

  function h(tag, at, kids) {
    var e = document.createElement(tag);
    for (var k in (at || {})) { if (k === 'text') e.textContent = at[k]; else if (k === 'class') e.className = at[k]; else if (at[k] !== false && at[k] != null) e.setAttribute(k, at[k]); }
    (kids || []).forEach(function (c) { if (c) e.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return e;
  }
  /* Etiket sablonu secimi (etiket PDF'i bu sablondan cikar). ikas'ta secilmis kod sablonsuzsa uyari. */
  function etiketSablon(e) {
    if (!e.sablonlar) return null;
    var sec = h('select', { 'aria-label': 'Etiket şablonu' }, [h('option', { value: '', text: '— şablon seçilmedi —' })].concat(e.sablonlar.map(function (t) {
      var o = h('option', { value: String(t.id), text: t.kod + (t.ad && t.ad !== t.kod ? ' · ' + t.ad : '') + (t.bg_eksik ? ' (arka plan eksik)' : '') }); if (e.sablon_id === t.id) o.selected = true; return o; })));
    sec.addEventListener('change', function () { islem({ eylem: 'etiket_sablon', sablon_id: sec.value }, sec.value ? 'Etiket şablonu kaydedildi.' : 'Şablon kaldırıldı.'); });
    var secili = e.sablonlar.filter(function (t) { return t.id === e.sablon_id; })[0];
    var not = secili && secili.bg_eksik ? secili.kod + ' şablonunun arka plan resmi henüz yüklenmedi; resim gelene kadar bu siparişin etiketi PDF\'e çıkmaz.' : !e.sablon_id ? (e.kod ? e.kod + ' kodu için şablon yok: Etiket Şablonları ekranında ' + e.kod.replace('ET-', 'KY-') + ' eklenmeli ya da buradan seçin.' : 'Şablon seçilmezse bu siparişin etiketi PDF\'e çıkmaz.') : '';
    return h('div', {}, [h('div', { class: 'fy-satir' }, [h('label', {}, [h('span', { text: 'Etiket şablonu' }), sec])]), not ? h('p', { class: 'fy-not', text: not }) : null]);
  }
  function gonder(veri) {
    var f = new URLSearchParams(); veri.id = sid; for (var k in veri) f.append(k, veri[k]);
    return fetch(location.pathname, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf, 'Accept': 'application/json' }, body: f })
      .then(function (r) { return r.json().catch(function () { return { ok: false, hata: 'Yanıt okunamadı.' }; }); })
      .then(function (j) { if (!j.ok) throw new Error(j.hata || 'Kaydedilemedi.'); return j; });
  }
  function islem(veri, ok) {
    mesaj = 'Kaydediliyor…'; ciz();
    gonder(veri).then(function (j) { son = j; mesaj = (j.uyari && j.uyari.length) ? j.uyari.join(' ') : (ok || 'Kaydedildi.'); ciz(); })
      .catch(function (e) { mesaj = e.message; ciz(); });
  }
  function onayKesildi(k) { return k.durum !== 'kesildi' || confirm('Bu folyo zaten kesildi; değişiklik kesilmiş işe yansımaz. Yine de kaydedilsin mi?'); }

  function kalemSatiri(k) {
    var d = DURUM[k.durum] || DURUM.bekliyor;
    var tarihsiz = h('input', { type: 'checkbox', id: 'fy-t' + k.id, checked: k.mod === 'isim' ? 'checked' : false, disabled: k.mod === 'ozel' ? 'disabled' : false });
    var farkli = h('input', { type: 'checkbox', id: 'fy-o' + k.id, checked: k.mod === 'ozel' ? 'checked' : false });
    var metin = h('input', { type: 'text', maxlength: '200', value: k.ozel, placeholder: 'Folyoya yazılacak metin', 'aria-label': 'Farklı yazı', hidden: k.mod === 'ozel' ? false : 'hidden' });
    var adet = h('input', { type: 'number', min: '1', max: '100', value: String(k.adet), 'aria-label': 'Adet' });
    function kaydet() {
      var mod = farkli.checked ? 'ozel' : (tarihsiz.checked ? 'isim' : 'isim_tarih');
      if (!onayKesildi(k)) return;
      islem({ eylem: 'folyo_guncelle', kid: k.id, mod: mod, ozel: metin.value, adet: adet.value }, 'Folyo işine yansıdı.');
    }
    tarihsiz.addEventListener('change', kaydet);
    farkli.addEventListener('change', function () { metin.hidden = !farkli.checked; tarihsiz.disabled = farkli.checked; if (farkli.checked) metin.focus(); else kaydet(); });
    adet.addEventListener('change', kaydet);
    var kaydetBtn = h('button', { type: 'button', class: 'dg dg--yumusak dg--kucuk', text: 'Yazıyı kaydet', hidden: k.mod === 'ozel' ? false : 'hidden' });
    kaydetBtn.addEventListener('click', kaydet);
    farkli.addEventListener('change', function () { kaydetBtn.hidden = !farkli.checked; });
    var sil = h('button', { type: 'button', class: 'dg dg--sade dg--kucuk', text: 'Sil' });
    sil.addEventListener('click', function () { if (confirm(k.tur + ' folyosu silinsin mi?')) islem({ eylem: 'folyo_sil', kid: k.id }, 'Silindi.'); });
    return h('li', { class: 'fy-kalem' }, [
      h('div', { class: 'fy-kalem-ust' }, [h('b', { text: k.tur }), h('span', { class: 'cip ' + d[1], text: d[0] }), k.kaynak === 'elle' ? h('span', { class: 'cip', text: 'elle eklendi' }) : null]),
      h('p', { class: 'fy-metin', text: k.metin || '(boş)' }),
      h('div', { class: 'fy-ayar' }, [
        h('label', { class: 'fy-sec', for: 'fy-t' + k.id }, [tarihsiz, h('span', { text: 'Tarihsiz' })]),
        h('label', { class: 'fy-sec', for: 'fy-o' + k.id }, [farkli, h('span', { text: 'Farklı yazı' })]),
        h('label', { class: 'fy-adet' }, [h('span', { text: 'Adet' }), adet]),
        sil
      ]),
      h('div', { class: 'fy-farkli' }, [metin, kaydetBtn])
    ]);
  }

  function ciz() {
    ic.textContent = '';
    if (!son) { ic.appendChild(h('p', { text: 'Yükleniyor…' })); return; }
    var kapat = h('button', { type: 'button', class: 'dg dg--sade dg--ikon', 'aria-label': 'Kapat', text: '×' });
    kapat.addEventListener('click', function () { dlg.close(); });
    ic.appendChild(h('div', { class: 'fy-ust' }, [h('div', {}, [h('h2', { id: 'fy-baslik', text: ad }), h('small', { text: 'Folyo ve çikolata etiketi' + (son.renk ? ' · ' + son.renk : '') })]), kapat]));
    if (mesaj) ic.appendChild(h('p', { class: 'fy-msj', role: 'status', text: mesaj }));

    /* etiket sayfasi */
    var e = son.etiket, sayfa = h('input', { type: 'number', min: '0', max: '200', value: e.sayfa === null ? '' : String(e.sayfa), 'aria-label': 'Etiket sayfası', placeholder: '—' });
    var kb = h('button', { type: 'button', class: 'dg dg--yumusak dg--kucuk', text: 'Kaydet' });
    kb.addEventListener('click', function () { islem({ eylem: 'etiket_sayfa', sayfa: sayfa.value === '' ? '0' : sayfa.value }, 'Etiket sayfası kaydedildi.'); });
    var ot = h('button', { type: 'button', class: 'dg dg--sade dg--kucuk', text: 'Otomatiğe dön', hidden: e.elle ? false : 'hidden' });
    ot.addEventListener('click', function () { islem({ eylem: 'etiket_sayfa', sayfa: '' }, 'Otomatik hesaba dönüldü.'); });
    ic.appendChild(h('section', { class: 'fy-bolum' }, [
      h('h3', { text: 'Çikolata etiketi' }),
      h('p', { class: 'fy-not', text: e.cikolata ? 'Toplam ' + e.cikolata + ' çikolata ÷ ' + e.kapasite + ' = ' + Math.ceil(e.cikolata / e.kapasite) + ' sayfa (otomatik hesap).' : 'Çikolata adedi bilinmiyor (ürün eşlemede çikolata adedi girilmemiş) ya da çikolata yok.' }),
      h('div', { class: 'fy-satir' }, [h('label', {}, [h('span', { text: 'Etiket sayfası' }), sayfa]), kb, ot, e.elle ? h('span', { class: 'cip cip--marka', text: 'elle girildi' }) : null]),
      etiketSablon(e)
    ]));

    /* folyo kalemleri */
    var ul = h('ul', { class: 'fy-liste' }, son.kalemler.map(kalemSatiri));
    if (!son.kalemler.length) ul = h('p', { class: 'fy-not', text: 'Bu siparişte folyo kalemi yok. Ürün eşlemede folyo kalemleri seçilirse otomatik gelir; ya da aşağıdan ekleyin.' });
    var tur = h('select', { 'aria-label': 'Folyo türü' }, son.turler.map(function (t) { return h('option', { value: String(t.id), text: t.ad }); }));
    var mod = h('select', { 'aria-label': 'Yazı' }, [h('option', { value: 'isim_tarih', text: 'İsim + tarih' }), h('option', { value: 'isim', text: 'Tarihsiz' }), h('option', { value: 'ozel', text: 'Farklı yazı' })]);
    var oz = h('input', { type: 'text', maxlength: '200', placeholder: 'Farklı yazı', 'aria-label': 'Farklı yazı metni', hidden: 'hidden' });
    mod.addEventListener('change', function () { oz.hidden = mod.value !== 'ozel'; });
    var ekle = h('button', { type: 'button', class: 'dg dg--ana dg--kucuk', text: '+ Folyo ekle' });
    ekle.addEventListener('click', function () { islem({ eylem: 'folyo_ekle', tur_id: tur.value, mod: mod.value, ozel: oz.value, adet: 1 }, 'Folyo eklendi ve iş kuyruğuna düştü.'); });
    ic.appendChild(h('section', { class: 'fy-bolum' }, [h('h3', { text: 'Folyo kalemleri' }), ul, h('div', { class: 'fy-ekle' }, [tur, mod, oz, ekle])]));
  }

  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-folyo]'); if (!b) return;
    var li = b.closest('.sp'); sid = +li.dataset.id; ad = b.dataset.ad || ''; son = null; mesaj = '';
    ciz(); if (!dlg.open) dlg.showModal();
    gonder({ eylem: 'folyo' }).then(function (j) { son = j; ciz(); }).catch(function (x) { mesaj = x.message; son = { kalemler: [], turler: [], etiket: { cikolata: null, sayfa: null, elle: false, kapasite: 80 }, renk: '' }; ciz(); });
  });
  dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
  dlg.addEventListener('close', function () { if (son) location.reload(); }); // satirdaki rozetler tazelensin
})();
