/* Siparisler: satira tiklayinca sagdan detay paneli. Listede olmayanlar burada: parca ilerlemesi, notlar, folyolar + ciktilari,
   odeme, gecmis, duzenle. Parca verisi sayfadaki JSON'dan; notlar/folyo/gecmis siparisler.php eylem=detay (yalniz okuma).
   Cikti butonlari satirdakiyle ayni (siparis-cikti.js). Metinler kacirilir; kalici veri tarayicida tutulmaz. */
(function () {
  'use strict';
  var dlg = document.getElementById('dp'), ic = document.getElementById('dp-ic'), veriEl = document.getElementById('sp-panel');
  var csrfEl = document.getElementById('sp-aktif');
  if (!dlg || !ic || !veriEl || !csrfEl) return;
  var V = JSON.parse(veriEl.textContent), acikId = 0, istekNo = 0, sonVeri = null, yenile = false;
  var e = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var ikon = function (ad) { return '<svg class="i" aria-hidden="true"><use href="#i-' + ad + '"/></svg>'; };
  var PARCA = { tamam: ['tamam', 'ok'], ustlendi: ['yapılıyor', 'yap'], bosta: ['bekliyor', 'bek'] };
  var FOLYO = { bekliyor: 'bekliyor', kuyrukta: 'kesim kuyruğunda', kesildi: 'kesildi' };
  var ALAN = { musteri_adi: 'Çift', detaylar: 'Detay', etkinlik_tarihi: 'Tarih', notlar: 'Notlar', uyari_notu: 'Uyarı notu', oncelik: 'Öncelik', durum_id: 'Durum',
    atanan_kullanici_id: 'Atanan', metal_renk: 'Konsept rengi', etiket_sablon_id: 'Etiket şablonu', urun_tipi: 'Ürün', ikas_urun: 'ikas ürünü', folyo: 'Folyo', manuel_sira: 'Sıra' };
  function zaman(t) { var m = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/.exec(t || ''); return m ? m[3] + '.' + m[2] + ' ' + m[4] + ':' + m[5] : ''; }

  function post(veri) {
    var f = new URLSearchParams(); Object.keys(veri).forEach(function (k) { f.append(k, veri[k]); });
    return fetch(location.pathname, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-Token': csrfEl.dataset.csrf, Accept: 'application/json' }, body: f })
      .then(function (r) { return r.json().catch(function () { return { ok: false, hata: 'Yanıt okunamadı.' }; }); })
      .then(function (j) { if (!j.ok) throw new Error(j.hata || 'Yüklenemedi.'); return j; });
  }

  /* Hazırlık denetimi (app/hazirlik.php): sebepler + onay kilidi. Sebep tıklanınca ilgili düzeltmeye gider. */
  var GIT = { kisisel: 'Düzelt', esleme: 'Eşlemeye git', not: 'Notu oku', etiket: 'Etiketi önizle' };
  function hazirlikHtml(o) {
    var z = o.hz; if (!z) return '';
    var ust = z.durum === 'onayli' ? '<p class="dp-hz-d dp-hz-d--onayli">✓ Kontrol edildi' + (z.onay ? ' · ' + e(z.onay.kim) + ' · ' + e(zaman(z.onay.zaman)) : '') + '</p>' :
      (z.durum === 'hazir' ? '<p class="dp-hz-d dp-hz-d--hazir">Denetimde sorun yok — onay bekliyor</p>' : '');
    var l = z.sebep.length && z.durum !== 'onayli' ? '<ul class="dp-hz">' + z.sebep.map(function (x) {
      return '<li class="dp-hz-s dp-hz-s--' + (x.d === 'hata' ? 'hata' : 'uyari') + '"><span>' + e(x.m) + '</span>' + (GIT[x.git] ? '<button type="button" class="dg dg--kucuk dg--yumusak" data-hz-git="' + e(x.git) + '">' + GIT[x.git] + '</button>' : '') + '</li>';
    }).join('') + '</ul>' : '';
    var btn = z.durum === 'onayli' ? '<button type="button" class="dg dg--kucuk dg--sade" data-hz-onay="0">Onayı kaldır</button>' :
      '<button type="button" class="dg dg--kucuk dg--ana" data-hz-onay="1">✓ Kontrol edildi</button>';
    return bolum(z.durum === 'kontrol' ? 'Kontrol bekliyor' : 'Hazırlık', ust + l + '<div class="dp-hz-alt">' + btn + '<p class="dp-hz-msj" aria-live="polite"></p></div>',
      z.durum === 'kontrol' ? z.sebep.length + ' madde' : '');
  }
  function hzGit(git) {
    if (git === 'etiket') { var id = acikId; dlg.close(); if (window.kyEtiketBaski) window.kyEtiketBaski.ac([id], { bitti: function () { location.reload(); } }); return; }
    if (git === 'esleme') { var a = document.querySelector('.sp[data-id="' + acikId + '"] .ci--eksik'); location.href = a ? a.href : V.esleme; return; }
    var hedef = document.getElementById(git === 'not' ? 'dp-notlar' : 'dp-ks');
    if (hedef) { hedef.scrollIntoView({ behavior: 'smooth', block: 'start' }); var i = hedef.querySelector('[data-ks-in]'); if (i && git === 'kisisel') setTimeout(function () { i.focus({ preventScroll: true }); }, 350); }
  }

  function bolum(baslik, govde, ek) { return '<section class="dp-b"><h3>' + baslik + (ek ? '<small>' + ek + '</small>' : '') + '</h3>' + govde + '</section>'; }

  function ciz(id, d) {
    var o = V.siparis[id]; if (!o) return;
    var biten = o.parcalar.filter(function (p) { return p.durum === 'tamam'; }).length;
    var h = '<header class="dp-ust">' +
      '<span class="dp-g">' + (o.gorsel ? '<img src="' + e(o.gorsel) + '" alt="">' : ikon('urun')) + '</span>' +
      '<div class="dp-ust-m"><h2 id="dp-ad">' + e(o.ad) + '</h2><p>' + e(d ? d.no : '') + (o.ikas ? ' · <span class="sr-ik">' + ikon('magaza') + '</span> ikas' + (d && d.ikas_no ? ' ' + e(d.ikas_no) : '') : '') + '</p></div>' +
      '<button type="button" class="dg dg--sade dg--ikon dp-kapat" aria-label="Kapat">×</button></header>';
    h += '<div class="dp-ozet"><span class="rz ' + e(o.rozet[0]) + '">' + e(o.rozet[1]) + '</span>' + (o.tarih ? '<span>' + e(o.tarih) + '</span>' : '') +
      '<span class="cip">' + e(o.asama) + '</span>' + (o.oncelik !== 'normal' ? '<span class="sr-onc sr-onc--' + e(o.oncelik) + '">' + e(o.oncelik.replace('_', ' ')) + '</span>' : '') + '</div>';
    h += hazirlikHtml(o);
    h += '<dl class="dp-dl"><dt>Ürün</dt><dd>' + e(o.urun) + (o.kategori ? '<small>' + e(o.kategori) + '</small>' : '') + '</dd>' +
      '<dt>Atanan</dt><dd>' + (o.atanan ? e(o.atanan) : '<span class="soluk">Atanmadı</span>') + '</dd>' +
      '<dt>Konsept</dt><dd>' + e(o.renk || '—') + '</dd>' +
      (d && o.etiket_gerek ? '<dt>Etiket</dt><dd>' + e(d.etiket.sablon || 'varsayılan şablon') + (d.etiket.sayfa != null ? ' · ' + d.etiket.sayfa + ' sayfa' : '') + (d.etiket.cikolata != null ? ' · ' + d.etiket.cikolata + ' çikolata' : '') + '</dd>' : '') + '</dl>';

    // kalemler (parca ilerlemesi)
    h += bolum('Kalemler', o.parcalar.length ? '<ul class="dp-parca">' + o.parcalar.map(function (p) {
      var t = PARCA[p.durum] || ['', 'bek'];
      return '<li class="dp-p dp-p--' + t[1] + '"><span class="dp-p-ik">' + (p.durum === 'tamam' ? ikon('tik') : '') + '</span><b>' + e(p.ad) + '</b><small>' + e(t[0]) + (p.kim ? ' · ' + e(p.kim) : '') + (p.zaman ? ' · ' + e(zaman(p.zaman)) : '') + '</small></li>';
    }).join('') + '</ul>' : '<p class="dp-bos">Parça tanımı yok.</p>', o.parcalar.length ? biten + '/' + o.parcalar.length + ' tamam' : '');

    if (!d) { ic.innerHTML = h + '<p class="dp-bos">Yükleniyor…</p>'; return; }
    sonVeri = d;
    h += bolum('Kişiselleştirme', '<div id="dp-ks">' + kisiselHtml(d.kisisel) + '</div>', 'düzeltme çıktılara yansır, ikas\'a yazılmaz');

    // notlar
    var not = '';
    if (d.uyari) not += '<p class="dp-uyari">' + ikon('uyari') + '<span>' + e(d.uyari).replace(/\n/g, '<br>') + '</span></p>';
    if (d.musteri_notu) not += '<blockquote class="dp-musteri"><small>Müşteri notu</small>' + e(d.musteri_notu) + '</blockquote>';
    if (d.notlar.length) not += '<ul class="dp-not">' + d.notlar.map(function (n) { return '<li>' + e(n) + '</li>'; }).join('') + '</ul>';
    h += '<div id="dp-notlar">' + bolum('Notlar', not || '<p class="dp-bos">Not yok.</p>') + '</div>';

    // folyolar + cikti
    var satirCikti = document.querySelector('.sp-cikti[data-sid="' + id + '"]');
    var etiketOk = satirCikti && satirCikti.querySelector('[data-ck=etiket].ci--ok');
    var c = '<div class="sp-cikti dp-cikti" data-sid="' + id + '" data-no="' + e(d.no) + '">' +
      (o.etiket_gerek ? '<button type="button" class="ck' + (etiketOk ? ' ck--ok' : '') + '" data-ck="etiket">' + ikon(etiketOk ? 'tik' : 'etiket') + 'Etiket</button>' : '');
    d.kalemler.forEach(function (k) {
      var ok = k.durum === 'kesildi';
      c += '<button type="button" class="ck' + (ok ? ' ck--ok' : '') + '" data-ck="folyo" aria-label="' + e(k.tur) + '" data-kalem="' + k.id + '"' + (k.is ? '' : ' disabled data-bos') + '>' + ikon(ok ? 'tik' : 'makas') + e(k.tur) + (k.adet > 1 ? ' <small>×' + k.adet + '</small>' : '') + '</button>';
    });
    if (d.kalemler.some(function (k) { return k.is; })) c += '<button type="button" class="ck ck--tumu" data-ck="tumu">' + ikon('indir') + 'Tümü</button>';
    c += '</div>';
    var fl = d.kalemler.length ? '<ul class="dp-folyo">' + d.kalemler.map(function (k) {
      return '<li><b>' + e(k.tur) + (k.adet > 1 ? ' ×' + k.adet : '') + '</b><small>' + e(k.metin) + ' · ' + e(FOLYO[k.durum] || k.durum) + (k.is ? '' : ' · iş oluşmadı') + '</small></li>';
    }).join('') + '</ul>' : (satirCikti && satirCikti.querySelector('.ci--eksik') ? '<p class="dp-uyari">' + ikon('uyari') + '<span>Ürünün folyo eşlemesi yok. <a href="' + e(satirCikti.querySelector('.ci--eksik').getAttribute('href')) + '">Ürün eşlemede aç →</a></span></p>' : '<p class="dp-bos">Folyo yok.</p>');
    h += bolum('Folyolar ve çıktı', c + fl + '<button type="button" class="dg dg--kucuk dg--yumusak dp-ayar" data-folyo-panel>' + ikon('ayar') + 'Folyo & etiket ayarı</button>');

    // odeme
    h += bolum('Ödeme', '<p class="dp-bos">Ödeme bilgisi ikas\'tan henüz çekilmiyor' + (d.web_no ? ' · web sipariş no: ' + e(d.web_no) : '') + '.</p>');

    // gecmis
    h += bolum('Geçmiş', '<ol class="dp-gecmis">' + d.gecmis.map(function (g) {
      var a = ALAN[g.alan] || g.alan, ye = g.alan === 'folyo' || !g.eski ? e(g.yeni) : e(g.eski) + ' → ' + e(g.yeni);
      return '<li><small>' + e(zaman(g.zaman)) + (g.kim ? ' · ' + e(g.kim) : '') + '</small><span><b>' + e(a) + '</b> ' + ye + '</span></li>';
    }).join('') + '<li><small>' + e(zaman(d.olusturma)) + '</small><span><b>Oluşturuldu</b></span></li></ol>');

    h += '<footer class="dp-alt"><button type="button" class="dg" data-wa="' + id + '">' + ikon('whatsapp') + 'WhatsApp’a at</button><a class="dg dg--ana" href="' + e(V.duzenle + id) + '">' + ikon('siparis') + 'Düzenle</a></footer>';
    ic.innerHTML = h;
  }

  /* ---- Kisisellestirme: duzeltme + oneriler (otomatik uygulanmaz) ---- */
  var AYLAR = { ocak: 1, subat: 2, şubat: 2, mart: 3, nisan: 4, mayis: 5, mayıs: 5, haziran: 6, temmuz: 7, agustos: 8, ağustos: 8, eylul: 9, eylül: 9, ekim: 10, kasim: 11, kasım: 11, aralik: 12, aralık: 12 };
  function iki(n) { return (n < 10 ? '0' : '') + n; }
  function tarihNorm(v) {
    var m = /^(\d{1,2})\s*[.\/\-\s]\s*(\d{1,2})\s*[.\/\-\s]\s*(\d{2}|\d{4})$/.exec(v), g, a, y;
    if (m) { g = +m[1]; a = +m[2]; y = +m[3]; }
    else if ((m = /^(\d{1,2})\s+([a-zçğıöşüİ]+)\s+(\d{4})$/i.exec(v)) && AYLAR[m[2].toLocaleLowerCase('tr')]) { g = +m[1]; a = AYLAR[m[2].toLocaleLowerCase('tr')]; y = +m[3]; }
    else return null;
    if (y < 100) y += 2000;
    if (g < 1 || g > 31 || a < 1 || a > 12) return null;
    return iki(g) + '.' + iki(a) + '.' + y;
  }
  function basBuyuk(v) { // Turkce: her kelimenin ilk harfi buyuk, kalani kucuk (I->ı, İ->i)
    return v.split(' ').map(function (w) { if (!w) return w; var k = w.toLocaleLowerCase('tr'); return k.charAt(0).toLocaleUpperCase('tr') + k.slice(1); }).join(' ');
  }
  function oneriler(tur, v) {
    // Emoji / sembol (🤍 ♥ ✨) folyo fontunda yok, SVG uretilemez: bosluga cevrilir (Sude🤍Ali -> Sude Ali)
    var emo = /[\p{Extended_Pictographic}\u2600-\u27BF\uFE0F\u200D]/u.test(v);
    var t = (emo ? v.replace(/[\p{Extended_Pictographic}\u2600-\u27BF\uFE0F\u200D]+/gu, ' ') : v);
    var o = []; t = t.replace(/[ \t]+/g, ' ').replace(/ *\n */g, '\n').trim().replace(/\s*&\s*/g, ' & ').replace(/\s+([,.;:!?])/g, '$1');
    if (emo) o.push(['Emoji/sembol folyoda kesilemez, kaldır', t]); else if (t !== v) o.push(['Fazla boşluk', t]);
    if (tur === 'isim' && t) {
      var b = basBuyuk(t); if (b !== t) o.push(['Baş harf büyük', b]);
      if (/I/.test(t) && t === t.toLocaleUpperCase('tr')) { var b2 = basBuyuk(t.replace(/I/g, 'İ')); if (b2 !== b) o.push(['İ/I: İ olabilir', b2]); }
      if (/[a-zçğıöşü]/.test(t) && /(^|\s)i/.test(t)) { /* kucuk i ile baslayan isim: baş harf önerisi İ verir */ }
    }
    if (tur === 'tarih' && t) { var d = tarihNorm(t); if (d && d !== t) o.push(['gg.aa.yyyy', d]); else if (!d) o.push(['Tarih okunamadı; gg.aa.yyyy yazın', null]); }
    if (tur === 'metin' && t && t === t.toLocaleLowerCase('tr') && /[a-zçğıöşü]/.test(t)) o.push(['Baş harf büyük', basBuyuk(t)]);
    if (tur === 'metin' && t && t === t.toLocaleUpperCase('tr') && /I/.test(t) && /[A-ZÇĞÖŞÜ]{3}/.test(t)) o.push(['İ/I kontrol: İ olabilir', t.replace(/I/g, 'İ')]);
    return o;
  }
  function kisiselSatir(k) {
    var uzun = k.tur === 'metin' && (k.deger.length > 28 || /\n/.test(k.deger));
    var gir = uzun ? '<textarea rows="2" data-ks-in>' + e(k.deger) + '</textarea>' : '<input type="text" value="' + e(k.deger) + '" data-ks-in' + (k.tur === 'tarih' ? ' inputmode="numeric" placeholder="gg.aa.yyyy"' : '') + '>';
    var orj = k.orijinal && (k.duzeltildi || k.orijinal.trim() !== k.deger.trim()) ? '<p class="dp-ks-o">Müşterinin yazdığı (orijinal): <b>' + e(k.orijinal) + '</b></p>' : '';
    var on = oneriHtml(k.tur, k.deger);
    return '<li data-ks="' + e(k.alan) + '" data-tur="' + e(k.tur) + '"><label>' + e(k.etiket) + (k.duzeltildi ? ' <span class="sr-duz" title="' + e((k.duzelten || '') + ' ' + zaman(k.zaman)) + '">✎ düzeltildi</span>' : '') + '</label>' +
      '<div class="dp-ks-g">' + gir + '<button type="button" class="dg dg--kucuk dg--ana" data-ks-kaydet hidden>Kaydet</button></div>' + orj +
      '<div class="dp-ks-oneri"' + (on ? '' : ' hidden') + '>' + (on ? 'Öneri: ' + on : '') + '</div><p class="dp-ks-msj" aria-live="polite" hidden></p></li>';
  }
  function oneriHtml(tur, v) {
    return oneriler(tur, v).map(function (x) { return x[1] === null ? '<span>' + e(x[0]) + '</span>' : '<button type="button" data-ks-oneri="' + e(x[1]) + '" title="Kutuya yaz (kaydetmez)">' + e(x[0]) + ': ' + e(x[1].length > 40 ? x[1].slice(0, 40) + '…' : x[1]) + '</button>'; }).join('');
  }
  function kisiselHtml(liste) { return liste && liste.length ? '<ul class="dp-ks">' + liste.map(kisiselSatir).join('') + '</ul>' : '<p class="dp-bos">Kişiselleştirme alanı yok.</p>'; }
  ic.addEventListener('input', function (ev) {
    var inp = ev.target.closest('[data-ks-in]'); if (!inp) return;
    var li = inp.closest('[data-ks]'), k = (sonVeri.kisisel || []).filter(function (x) { return x.alan === li.dataset.ks; })[0];
    li.querySelector('[data-ks-kaydet]').hidden = !k || inp.value === k.deger;
    var ob = li.querySelector('.dp-ks-oneri'), on = oneriHtml(li.dataset.tur, inp.value); // yazdikca oneri
    ob.hidden = !on; ob.innerHTML = on ? 'Öneri: ' + on : '';
  });
  function ksKaydet(li) {
    var inp = li.querySelector('[data-ks-in]'), b = li.querySelector('[data-ks-kaydet]'), msj = li.querySelector('.dp-ks-msj');
    b.disabled = true; b.textContent = 'Kaydediliyor…';
    post({ eylem: 'kisisel', id: String(acikId), alan: li.dataset.ks, deger: inp.value }).then(function (r) {
      sonVeri.kisisel = r.kisisel; if (r.degisti) yenile = true;
      if (r.degisti && r.uyari.length) { // cikti durumu degisti (kuyruga geri / etiket isareti): satirdaki dugmeler ve panel sunucudan
        document.querySelectorAll('.sp-cikti[data-sid="' + acikId + '"] .ci--ok').forEach(function (x) { x.classList.remove('ci--ok'); });
        return post({ eylem: 'detay', id: String(acikId) }).then(function (d) { ciz(acikId, d); return r; });
      }
      return r;
    }).then(function (r) {
      var kutu = document.getElementById('dp-ks'); kutu.innerHTML = kisiselHtml(r.kisisel);
      var yeni = kutu.querySelector('[data-ks="' + li.dataset.ks + '"] .dp-ks-msj');
      yeni.hidden = false; yeni.textContent = r.degisti ? 'Kaydedildi.' + (r.uyari.length ? ' ' + r.uyari.join(' ') : '') + ' Liste panel kapanınca yenilenir.' : 'Değişiklik yok.';
      if (r.uyari.length) yeni.classList.add('dp-ks-msj--uyari');
    }).catch(function (x) { b.disabled = false; b.textContent = 'Kaydet'; msj.hidden = false; msj.className = 'dp-ks-msj dp-ks-msj--uyari'; msj.textContent = x.message; });
  }
  ic.addEventListener('keydown', function (ev) { if (ev.key === 'Enter' && ev.target.matches('input[data-ks-in]')) { ev.preventDefault(); var li = ev.target.closest('[data-ks]'); if (!li.querySelector('[data-ks-kaydet]').hidden) ksKaydet(li); } });

  window.kyPanel = function (id) {
    if (!V.siparis[id]) return;
    acikId = id; var no = ++istekNo;
    document.querySelectorAll('.sp.secili').forEach(function (x) { x.classList.remove('secili'); });
    var li = document.querySelector('.sp[data-id="' + id + '"]'); if (li) li.classList.add('secili');
    ciz(id, null); if (!dlg.open) dlg.showModal();
    post({ eylem: 'detay', id: String(id) }).then(function (d) { if (no === istekNo) ciz(id, d); })
      .catch(function (x) { if (no === istekNo) ic.insertAdjacentHTML('beforeend', '<p class="dp-uyari">' + e(x.message) + '</p>'); });
  };
  ic.addEventListener('click', function (ev) {
    if (ev.target.closest('.dp-kapat')) { dlg.close(); return; }
    var ob = ev.target.closest('[data-ks-oneri]');
    if (ob) { var li = ob.closest('[data-ks]'), inp = li.querySelector('[data-ks-in]'); inp.value = ob.dataset.ksOneri; inp.dispatchEvent(new Event('input', { bubbles: true })); inp.focus(); return; }
    var kb = ev.target.closest('[data-ks-kaydet]'); if (kb) { ksKaydet(kb.closest('[data-ks]')); return; }
    var hg = ev.target.closest('[data-hz-git]'); if (hg) { hzGit(hg.dataset.hzGit); return; }
    var ho = ev.target.closest('[data-hz-onay]');
    if (ho) {
      ho.disabled = true; var msj = ic.querySelector('.dp-hz-msj');
      post({ eylem: 'hazirlik', ids: String(acikId), onay: ho.dataset.hzOnay }).then(function () { msj.textContent = ho.dataset.hzOnay === '1' ? 'Kaydedildi; liste kapanınca yenilenir.' : 'Onay kaldırıldı.'; yenile = true; })
        .catch(function (x) { msj.textContent = x.message; ho.disabled = false; });
      return;
    }
    if (ev.target.closest('[data-folyo-panel]')) { // mevcut Folyo & etiket penceresi (siparis-folyo.js) satirdaki dugmeyle acilir
      var b = document.querySelector('.sp[data-id="' + acikId + '"] [data-folyo]'); dlg.close(); if (b) b.click();
    }
  });
  dlg.addEventListener('click', function (ev) { if (ev.target === dlg) dlg.close(); });
  dlg.addEventListener('close', function () {
    document.querySelectorAll('.sp.secili').forEach(function (x) { x.classList.remove('secili'); });
    if (yenile) location.reload(); // duzeltme sonrasi liste (isim, ✎, cikti durumu) sunucudan
  });
})();
