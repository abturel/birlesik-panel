/* Tedarikciler sayfasi (tedarikciler.php). Veri sunucuda; tutarlar kurus (int). KyListe (liste.js) ile. */
(function () {
  'use strict';
  var L = window.KyListe, E = L.esc;
  var kok = document.getElementById('td'), API = kok.getAttribute('data-api'), CSRF = kok.getAttribute('data-csrf');
  var YONTEM = { nakit: 'Nakit', havale: 'Havale/EFT', kart: 'Kredi kartı', cek: 'Çek' };
  var KDVLER = [0, 1, 10, 20];
  var liste = document.getElementById('td-liste'), bos = document.getElementById('td-bos');
  var listeKok = document.getElementById('td-liste-kok'), ekstreKok = document.getElementById('td-ekstre-kok');
  var TED = [], BUGUN = '', ekstreId = 0;

  /* ---------- yardimcilar ---------- */
  function tl(k) { var n = (Number(k) || 0) / 100; return n.toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ₺'; }
  function tlKisa(k) { var n = (Number(k) || 0) / 100; return n.toLocaleString('tr-TR', { minimumFractionDigits: n % 1 ? 2 : 0, maximumFractionDigits: 2 }) + ' ₺'; }
  function girdiTl(k) { return k ? ((Number(k) || 0) / 100).toFixed(2).replace('.', ',') : ''; }
  /* "1.234,56" | "1234.56" -> kurus (NaN gecersiz) */
  function kurus(s) {
    s = String(s == null ? '' : s).replace(/\s|₺|TL/g, ''); if (s === '') return NaN;
    if (s.indexOf(',') >= 0) s = s.replace(/\./g, '').replace(',', '.');
    if (!/^\d+(\.\d{1,2})?$/.test(s)) return NaN;
    return Math.round(parseFloat(s) * 100);
  }
  function sayi(s) { s = String(s == null ? '' : s).replace(',', '.').trim(); return s === '' ? NaN : Number(s); }
  function api(m, yol, veri) { return L.api(m, API + '?api=' + yol, veri, m === 'GET' ? null : { 'X-CSRF-Token': CSRF }); }
  function hata(k, m) { var h = k.querySelector('.lp-hata'); if (h) { h.textContent = m || ''; h.hidden = !m; if (m) h.scrollIntoView({ block: 'nearest' }); } }
  /* L.panel ayni .lp-ic'i yeniden kullanir; dinleyiciler birikmesin diye her panel yeni bir ic kapta. */
  function panelAc(html) { var ic = L.panel.ac('<div class="td-p">' + html + '</div>'); return ic.firstChild; }
  function genis(k, on) { var d = k.closest('dialog'); if (d) d.classList.toggle('lp--genis', !!on); }
  function vadeCip(v, kalan) {
    if (!kalan) return '<span class="cip cip--tamam">Ödendi</span>';
    var g = L.gunFark(v); if (g === null) return '';
    if (g < 0) return '<span class="cip cip--gec">' + (-g) + ' gün geçti</span>';
    if (g === 0) return '<span class="cip cip--bugun">Bugün</span>';
    if (g <= 2) return '<span class="cip cip--bugun">' + g + ' gün</span>';
    if (g <= 7) return '<span class="cip cip--yarin">' + g + ' gün</span>';
    return '';
  }
  function tedSecenek(sec) {
    return TED.filter(function (t) { return t.aktif || t.id === sec; }).map(function (t) { return '<option value="' + t.id + '"' + (t.id === sec ? ' selected' : '') + '>' + E(t.ad) + '</option>'; }).join('');
  }
  function ekHtml(ekler, tur, ref) {
    return '<div class="lp-b"><h3>Ekler</h3><ul class="lp-liste td-ekler">' + (ekler.length ? ekler.map(function (e) {
      return '<li><a href="' + E(API + '?api=ek&id=' + e.id) + '" target="_blank" rel="noopener">' + E(e.ad || 'ek') + '</a><span><small>' + Math.max(1, Math.round(e.boyut / 1024)) + ' KB</small> ' +
        '<button type="button" class="dg dg--kucuk dg--sade" data-ek-kaldir="' + e.id + '">Kaldır</button></span></li>';
    }).join('') : '<li><small>Ek yok.</small></li>') + '</ul>' +
      '<label class="dg dg--kucuk td-ek-ekle">Fatura / dekont ekle (PDF, JPG, PNG)<input type="file" accept="application/pdf,image/jpeg,image/png,image/webp" multiple hidden data-ek-tur="' + tur + '" data-ek-ref="' + ref + '"></label></div>';
  }
  function ekYukle(tur, ref, dosyalar) {
    var p = Promise.resolve();
    Array.prototype.forEach.call(dosyalar || [], function (f) {
      p = p.then(function () { var fd = new FormData(); fd.append('tur', tur); fd.append('ref', ref); fd.append('dosya', f); return api('POST', 'ek_yukle', fd); });
    });
    return p;
  }
  function ekOlaylari(k, sonra) {
    k.addEventListener('change', function (e) {
      var i = e.target.closest('[data-ek-tur]'); if (!i || !i.files.length) return;
      ekYukle(i.getAttribute('data-ek-tur'), i.getAttribute('data-ek-ref'), i.files).then(function () { L.bildir('Ek yüklendi.'); sonra(); }).catch(function (x) { L.bildir(x.message, true); });
    });
    k.addEventListener('click', function (e) {
      var b = e.target.closest('[data-ek-kaldir]'); if (!b) return;
      if (!L.onayla('Bu ek listeden kaldırılsın mı? (Dosya sunucuda saklanmaya devam eder.)')) return;
      api('POST', 'ek_kaldir', { id: +b.getAttribute('data-ek-kaldir') }).then(function () { L.bildir('Ek kaldırıldı.'); sonra(); }).catch(function (x) { L.bildir(x.message, true); });
    });
  }

  /* ---------- ana liste ---------- */
  function yukle() {
    return api('GET', 'liste').then(function (d) {
      TED = d.tedarikciler || []; BUGUN = d.bugun || ''; document.getElementById('td-yuk').hidden = true;
      ozetCiz(d.ozet || {}); listeCiz();
    }).catch(function (e) { var y = document.getElementById('td-yuk'); y.hidden = false; y.textContent = e.message; });
  }
  function ozetCiz(o) {
    document.getElementById('td-ozet').innerHTML =
      '<div class="ls-kart"><b>' + E(tlKisa(o.toplam)) + '</b><span>Toplam borç (' + (o.tedarikci || 0) + ' tedarikçi)</span></div>' +
      '<div class="ls-kart' + (o.gecen ? ' ls-kart--gec' : '') + '"><b>' + E(tlKisa(o.gecen)) + '</b><span>Vadesi geçen' + (o.gecen_sayi ? ' (' + o.gecen_sayi + ')' : '') + '</span></div>' +
      '<div class="ls-kart"><b>' + E(tlKisa(o.hafta)) + '</b><span>Bu hafta ödenecek</span></div>';
  }
  var f = L.filtre({ liste: liste, ara: document.getElementById('td-ara'), sekmeler: document.getElementById('td-sekme'), bos: bos, ilkSekme: 'borclu' });
  function listeCiz() {
    liste.innerHTML = TED.map(function (t) {
      var sek = t.gecen > 0 ? 'gecen borclu' : (t.bakiye > 0 ? 'borclu' : 'diger');
      return '<li class="ls-satir' + (t.gecen > 0 ? ' ls--gec' : '') + (t.aktif ? '' : ' ls--soluk') + '" tabindex="0" data-ac="' + t.id + '" data-sekme="' + sek + '" data-ara="' + E(t.ad + ' ' + (t.yetkili || '')) + '">' +
        '<span class="ls-a"><b title="' + E(t.ad) + '">' + E(t.ad) + '</b>' + (t.yetkili || !t.aktif ? '<small>' + E(t.yetkili || '') + (t.aktif ? '' : ' · pasif') + '</small>' : '') + '</span>' +
        '<span class="ls-k">' + (t.son_fatura ? E(L.tarih(t.son_fatura)) : '—') + '</span>' +
        '<span class="ls-k">' + (t.yakin_vade ? E(L.tarih(t.yakin_vade)) + ' ' + (t.hafta ? '<small>' + E(tlKisa(t.hafta)) + '</small>' : '') : '—') + '</span>' +
        '<span class="ls-k ls-k--sag">' + (t.gecen > 0 ? '<span class="td-gec">' + E(tl(t.gecen)) + '</span>' : '<span class="ls-m-gizle">—</span>') + '</span>' +
        '<span class="ls-k ls-k--sag ls-tutar">' + E(tl(t.bakiye)) + (t.bakiye < 0 ? ' <small>avans</small>' : '') + '</span></li>';
    }).join('');
    f.uygula();
    // filtre data-sekme tam esitlik ister: borclu sekmesi gecikmisleri de gostersin
    var s = f.sekme();
    if (s === 'borclu' || s === 'gecen') {
      var q = (document.getElementById('td-ara').value || '').trim(), n = 0;
      Array.prototype.forEach.call(liste.children, function (li) {
        var ok = li.getAttribute('data-sekme').split(' ').indexOf(s) >= 0 && (!q || norm(li.getAttribute('data-ara')).indexOf(norm(q)) >= 0);
        li.hidden = !ok; if (ok) n++;
      });
      bos.hidden = n > 0;
    }
  }
  function norm(s) { return String(s || '').toLocaleLowerCase('tr').normalize('NFD').replace(/[̀-ͯ]/g, ''); }
  document.getElementById('td-sekme').addEventListener('click', function () { setTimeout(listeCiz, 0); });
  document.getElementById('td-ara').addEventListener('input', function () { setTimeout(listeCiz, 0); });
  L.satirAc(liste, function (id) { ekstreAc(+id); });
  listeKok.querySelector('.td-ust-eylem').addEventListener('click', function (e) {
    var b = e.target.closest('[data-i]'); if (!b) return; var i = b.getAttribute('data-i');
    if (i === 'bildirim') return bildirimPanel();
    if (i === 'tedarikci') tedarikciForm(null);
    else if (!TED.length) { L.bildir('Önce bir tedarikçi ekleyin.', true); tedarikciForm(null); }
    else if (i === 'fatura') faturaForm({}, 'fatura');
    else if (i === 'odeme') odemeForm({});
  });

  /* ---------- ekstre ---------- */
  function ekstreAc(id, gecmis) {
    ekstreId = id;
    if (gecmis !== false) history.pushState({ t: id }, '', '?t=' + id);
    return api('GET', 'ekstre&id=' + id).then(function (d) { listeKok.hidden = true; ekstreKok.hidden = false; ekstreCiz(d); window.scrollTo(0, 0); })
      .catch(function (e) { L.bildir(e.message, true); });
  }
  function listeyeDon(gecmis) {
    ekstreId = 0; ekstreKok.hidden = true; listeKok.hidden = false;
    if (gecmis !== false) history.pushState({}, '', location.pathname);
    yukle();
  }
  window.addEventListener('popstate', function () {
    var m = /[?&]t=(\d+)/.exec(location.search);
    if (m) ekstreAc(+m[1], false); else listeyeDon(false);
  });
  function yenile() {
    var p = yukle(); if (ekstreId) p = p.then(function () { return api('GET', 'ekstre&id=' + ekstreId).then(ekstreCiz); });
    return p;
  }
  function ekstreCiz(d) {
    var t = d.tedarikci, hs = d.hareketler || [];
    var toplamAlim = hs.reduce(function (a, h) { return a + h.borc; }, 0), toplamOdeme = hs.reduce(function (a, h) { return a + h.alacak; }, 0);
    var bilgi = [];
    if (t.yetkili) bilgi.push(E(t.yetkili));
    if (t.telefon) bilgi.push('<a href="tel:' + E(String(t.telefon).replace(/[^\d+]/g, '')) + '">' + E(t.telefon) + '</a>');
    if (t.vergi_no) bilgi.push('VKN ' + E(t.vergi_no) + (t.vergi_dairesi ? ' · ' + E(t.vergi_dairesi) : ''));
    ekstreKok.innerHTML =
      '<header class="ust td-ekstre-ust"><button type="button" class="dg dg--sade dg--ikon td-yazdirma" data-i="geri" aria-label="Listeye dön">‹</button>' +
        '<div><span class="ust-yazi">Tedarikçi ekstresi</span><h1>' + E(t.ad) + (+t.aktif ? '' : ' <span class="cip">pasif</span>') + '</h1><p>' + bilgi.join(' · ') + '</p>' +
        (t.iban ? '<p class="td-iban"><span>' + E(String(t.iban).replace(/(.{4})/g, '$1 ').trim()) + '</span> <button type="button" class="dg dg--kucuk dg--sade td-yazdirma" data-i="iban">Kopyala</button></p>' : '') + '</div>' +
        '<div class="ls-ust-eylem td-ust-eylem td-yazdirma"><button type="button" class="dg" data-i="duzenle">Kartı düzenle</button><button type="button" class="dg" data-i="devir">Devir gir</button>' +
        '<button type="button" class="dg" data-i="yazdir">' + '<svg class="i" aria-hidden="true"><use href="#i-yazici"/></svg>Yazdır</button>' +
        '<button type="button" class="dg" data-i="odeme">Ödeme gir</button><button type="button" class="dg dg--ana" data-i="fatura">Fatura gir</button></div></header>' +
      '<div class="ls-ozet">' +
        '<div class="ls-kart"><b>' + E(tl(d.bakiye)) + '</b><span>' + (d.bakiye < 0 ? 'Avans (fazla ödeme)' : 'Kalan borç') + '</span></div>' +
        '<div class="ls-kart' + (d.gecen ? ' ls-kart--gec' : '') + '"><b>' + E(tl(d.gecen)) + '</b><span>Vadesi geçen</span></div>' +
        '<div class="ls-kart"><b>' + E(tl(d.hafta)) + '</b><span>Bu hafta</span></div>' +
        '<div class="ls-kart"><b>' + E(tlKisa(toplamAlim)) + '</b><span>Toplam alım</span></div>' +
        '<div class="ls-kart"><b>' + E(tlKisa(toplamOdeme)) + '</b><span>Toplam ödeme</span></div></div>' +
      (d.vadeler && d.vadeler.length ? '<h2 class="td-h2">Açık vadeler</h2><div class="ls-baslik td-vade-baslik" aria-hidden="true"><span>Vade</span><span>Fatura</span><span style="text-align:right">Kalan</span><span>Durum</span></div><ol class="ls-liste td-vade-liste">' +
        d.vadeler.map(function (v) {
          var g = L.gunFark(v.vade);
          return '<li class="ls-satir' + (g !== null && g < 0 ? ' ls--gec' : (g !== null && g <= 2 ? ' ls--bugun' : '')) + '" tabindex="0" data-ac="f' + v.fatura_id + '">' +
            '<span class="ls-k">' + E(L.tarih(v.vade)) + '</span><span class="ls-a"><b>' + E(v.tur === 'devir' ? 'Devir' : (v.fatura_no || 'Fatura')) + '</b></span>' +
            '<span class="ls-k ls-k--sag ls-tutar">' + E(tl(v.kalan)) + (v.kalan !== v.tutar ? ' <small>/ ' + E(tlKisa(v.tutar)) + '</small>' : '') + '</span><span class="ls-k">' + vadeCip(v.vade, v.kalan) + '</span></li>';
        }).join('') + '</ol>' : '') +
      '<h2 class="td-h2">Hareketler</h2>' +
      (hs.length ? '<div class="ls-baslik td-hr-baslik" aria-hidden="true"><span>Tarih</span><span>İşlem</span><span style="text-align:right">Borç</span><span style="text-align:right">Ödeme</span><span style="text-align:right">Bakiye</span></div><ol class="ls-liste td-hr-liste">' +
        hs.map(function (h) {
          var fat = h.hareket === 'fatura', ad = fat ? (h.tur === 'devir' ? 'Devir / açılış' : 'Fatura' + (h.no ? ' ' + h.no : '')) : YONTEM[h.tur] + ' ödeme';
          var alt = fat && h.tur !== 'devir' ? (h.kalan ? 'kalan ' + tlKisa(h.kalan) : 'kapandı') : '';
          if (h.cek_vade) alt = 'çek vadesi ' + L.tarih(h.cek_vade);
          if (h.aciklama) alt = (alt ? alt + ' · ' : '') + h.aciklama;
          return '<li class="ls-satir" tabindex="0" data-ac="' + (fat ? 'f' : 'o') + h.id + '">' +
            '<span class="ls-k">' + E(L.tarih(h.tarih)) + '</span>' +
            '<span class="ls-a"><b>' + E(ad) + (h.ek ? ' <span class="td-ek-say" title="' + h.ek + ' ek">📎' + (h.ek > 1 ? h.ek : '') + '</span>' : '') + '</b>' + (alt ? '<small>' + E(alt) + '</small>' : '') + '</span>' +
            '<span class="ls-k ls-k--sag">' + (h.borc ? E(tl(h.borc)) : '') + '</span>' +
            '<span class="ls-k ls-k--sag">' + (h.alacak ? E(tl(h.alacak)) : '') + '</span>' +
            '<span class="ls-k ls-k--sag ls-tutar">' + E(tl(h.bakiye)) + '</span></li>';
        }).join('') + '</ol>' : '<p class="ls-bos">Henüz hareket yok. Açılış borcu için “Devir gir”, alımlar için “Fatura gir”.</p>') +
      '<p class="td-yazdir-alt">KY Home · ' + E(t.ad) + ' ekstresi · ' + E(L.tarih(BUGUN || new Date().toISOString().slice(0, 10))) + '</p>';
    ekstreKok.querySelector('.td-ekstre-ust').addEventListener('click', function (e) {
      var b = e.target.closest('[data-i]'); if (!b) return; var i = b.getAttribute('data-i');
      if (i === 'geri') listeyeDon();
      else if (i === 'duzenle') tedarikciForm(t);
      else if (i === 'devir') faturaForm({ tedarikci_id: t.id }, 'devir');
      else if (i === 'fatura') faturaForm({ tedarikci_id: t.id }, 'fatura');
      else if (i === 'odeme') odemeForm({ tedarikci_id: t.id });
      else if (i === 'yazdir') window.print();
      else if (i === 'iban') { (navigator.clipboard ? navigator.clipboard.writeText(t.iban) : Promise.reject()).then(function () { L.bildir('IBAN kopyalandı.'); }, function () { L.bildir('Kopyalanamadı.', true); }); }
    });
    Array.prototype.forEach.call(ekstreKok.querySelectorAll('.ls-liste'), function (ol) {
      L.satirAc(ol, function (k) { if (k[0] === 'f') faturaPanel(+k.slice(1)); else odemePanel(+k.slice(1)); });
    });
  }

  /* ---------- tedarikci formu ---------- */
  function tedarikciForm(t) {
    t = t || {};
    var k = panelAc(L.panel.ust(t.id ? 'Tedarikçi kartı' : 'Yeni tedarikçi', t.id ? E(t.ad) : 'Ad zorunlu, diğerleri isteğe bağlı') +
      '<form class="lp-form" autocomplete="off">' +
      '<label>Firma adı<input name="ad" required maxlength="160" value="' + E(t.ad || '') + '"></label>' +
      '<div class="lp-ikili"><label>Yetkili<input name="yetkili" maxlength="120" value="' + E(t.yetkili || '') + '"></label>' +
      '<label>Telefon<input name="telefon" type="tel" maxlength="40" value="' + E(t.telefon || '') + '"></label></div>' +
      '<label>IBAN<input name="iban" maxlength="40" placeholder="TR00 0000 0000 0000 0000 0000 00" value="' + E(t.iban || '') + '" spellcheck="false"></label>' +
      '<div class="lp-ikili"><label>Vergi no<input name="vergi_no" inputmode="numeric" maxlength="11" value="' + E(t.vergi_no || '') + '"></label>' +
      '<label>Vergi dairesi<input name="vergi_dairesi" maxlength="80" value="' + E(t.vergi_dairesi || '') + '"></label></div>' +
      '<label>Not<textarea name="notlar" maxlength="4000">' + E(t.notlar || '') + '</textarea></label>' +
      (t.id ? '<label class="td-onay"><input type="checkbox" name="pasif"' + (+t.aktif ? '' : ' checked') + '> Pasif (artık çalışmıyoruz; listede soluk görünür)</label>' : '') +
      '<p class="lp-hata" hidden></p>' +
      '<div class="lp-alt"><button type="submit" class="dg dg--ana">Kaydet</button><button type="button" class="dg" data-lp-kapat>Vazgeç</button></div></form>');
    genis(k, false);
    k.querySelector('form').addEventListener('submit', function (e) {
      e.preventDefault(); var fm = e.target, btn = e.submitter; if (btn) btn.disabled = true;
      api('POST', 'tedarikci_kaydet', { id: t.id || 0, ad: fm.ad.value, yetkili: fm.yetkili.value, telefon: fm.telefon.value, iban: fm.iban.value, vergi_no: fm.vergi_no.value,
        vergi_dairesi: fm.vergi_dairesi.value, notlar: fm.notlar.value, pasif: fm.pasif ? fm.pasif.checked : false })
        .then(function (r) { L.panel.kapat(); L.bildir('Tedarikçi kaydedildi.'); return t.id ? yenile() : yukle().then(function () { return ekstreAc(r.id); }); })
        .catch(function (x) { hata(k, x.message); if (btn) btn.disabled = false; });
    });
  }

  /* ---------- fatura ---------- */
  var MALZ = {}; // ad (kucuk) -> malzeme
  var malzT;
  function malzemeAra(q) {
    clearTimeout(malzT);
    malzT = setTimeout(function () {
      api('GET', 'malzeme&q=' + encodeURIComponent(q)).then(function (d) {
        var dl = document.getElementById('td-malzeme-dl');
        dl.innerHTML = (d.malzemeler || []).map(function (m) { MALZ[norm(m.ad)] = m; return '<option value="' + E(m.ad) + '">' + (m.son_fiyat_kurus != null ? E(tl(m.son_fiyat_kurus) + ' / ' + m.birim) : '') + '</option>'; }).join('');
      }).catch(function () {});
    }, 180);
  }
  function kalemSatir(x, dahil) {
    x = x || {};
    var fiyat = dahil && x.fiyat_dahil_kurus != null ? x.fiyat_dahil_kurus : x.birim_fiyat_kurus;
    var oran = x.kdv_orani != null ? +x.kdv_orani : 20;
    var kd = KDVLER.indexOf(oran) < 0 ? KDVLER.concat([oran]) : KDVLER;
    return '<div class="td-kalem">' +
      '<label class="td-k-ad">Ürün / malzeme<input name="k_ad" list="td-malzeme-dl" maxlength="160" value="' + E(x.ad || '') + '" autocomplete="off"></label>' +
      '<label class="td-k-adet">Adet<input name="k_adet" inputmode="decimal" value="' + E(x.adet != null ? String(+x.adet).replace('.', ',') : '1') + '"></label>' +
      '<label class="td-k-birim">Birim<input name="k_birim" maxlength="20" value="' + E(x.birim || 'adet') + '" list="td-birim-dl"></label>' +
      '<label class="td-k-fiyat"><span>Birim fiyat (KDV <span class="td-fiyat-tur">' + (dahil ? 'dahil' : 'hariç') + '</span>)</span><input name="k_fiyat" inputmode="decimal" value="' + E(fiyat != null ? girdiTl(fiyat) : '') + '"></label>' +
      '<label class="td-k-kdv">KDV %<select name="k_kdv">' + kd.map(function (o) { return '<option' + (o === oran ? ' selected' : '') + '>' + o + '</option>'; }).join('') + '</select></label>' +
      '<span class="td-k-tutar ls-tutar" aria-live="polite"></span>' +
      '<button type="button" class="dg dg--sade dg--ikon td-k-sil" aria-label="Kalemi sil">×</button>' +
      '<small class="td-k-not"></small></div>';
  }
  function faturaForm(x, tur) {
    x = x || {}; tur = x.tur || tur || 'fatura';
    var devir = tur === 'devir', duz = !!x.id;
    var ted = +(x.tedarikci_id || ekstreId || (TED[0] && TED[0].id) || 0);
    var vadeler = (x.vadeler || []).map(function (v) { return { vade: v.vade, tutar: v.tutar != null ? v.tutar : v.tutar_kurus }; });
    var tekVade = vadeler.length <= 1, dahil0 = +x.kdv_dahil === 1;
    var k = panelAc(L.panel.ust(duz ? (devir ? 'Devri düzenle' : 'Faturayı düzenle') : (devir ? 'Devir / açılış borcu' : 'Fatura gir'),
        devir ? 'Bu tedarikçiye bugüne kadarki borcu tek satır olarak girin' : 'Birim fiyatlar KDV hariç girilir; KDV dahil girmek için anahtarı açın') +
      '<form class="lp-form" autocomplete="off">' +
      '<label>Tedarikçi<select name="ted"' + (duz ? ' disabled' : '') + '>' + tedSecenek(ted) + '</select></label>' +
      '<div class="lp-ikili"><label>' + (devir ? 'Tarih' : 'Fatura tarihi') + '<input type="date" name="tarih" required value="' + E(x.tarih || BUGUN) + '"></label>' +
      (devir ? '<label>Tutar (₺)<input name="toplam" inputmode="decimal" required value="' + E(girdiTl(x.toplam_kurus)) + '"></label>' :
        '<label>Fatura no<input name="no" maxlength="60" value="' + E(x.fatura_no || '') + '"></label>') + '</div>' +
      (devir ? '' : '<div class="lp-b"><div class="td-kalem-ust"><h3>Kalemler</h3><label class="td-onay td-dahil"><input type="checkbox" name="kdv_dahil"' + (dahil0 ? ' checked' : '') + '> Fiyatlar KDV dahil</label></div>' +
        '<div class="td-kalemler">' + ((x.kalemler && x.kalemler.length ? x.kalemler : [{}]).map(function (kk) { return kalemSatir(kk, dahil0); }).join('')) + '</div>' +
        '<button type="button" class="dg dg--kucuk" data-i="kalem-ekle">+ Kalem ekle</button>' +
        '<dl class="td-toplam"><dt>Ara toplam</dt><dd data-t="ara">—</dd><dt>KDV</dt><dd data-t="kdv">—</dd><dt>Toplam</dt><dd data-t="top">—</dd></dl></div>') +
      '<div class="lp-b"><h3>Vade</h3>' +
        '<div class="td-vade-tek"' + (tekVade ? '' : ' hidden') + '><label>Vade tarihi (ödeme günü)<input type="date" name="vade" value="' + E((vadeler[0] && vadeler[0].vade) || x.tarih || BUGUN) + '"></label>' +
        '<div class="td-hizli">' + [0, 15, 30, 45, 60, 90].map(function (g) { return '<button type="button" class="dg dg--kucuk dg--yumusak" data-gun="' + g + '">' + (g ? g + ' gün' : 'Peşin') + '</button>'; }).join('') + '</div>' +
        '<button type="button" class="dg dg--kucuk dg--sade" data-i="bol">Birden çok vadeye böl (taksit)</button></div>' +
        '<div class="td-vade-cok"' + (tekVade ? ' hidden' : '') + '><div class="td-vadeler">' + (tekVade ? '' : vadeler.map(vadeSatir).join('')) + '</div>' +
        '<div class="td-hizli"><button type="button" class="dg dg--kucuk" data-i="vade-ekle">+ Vade ekle</button><button type="button" class="dg dg--kucuk dg--yumusak" data-i="esit">Eşit böl</button>' +
        '<button type="button" class="dg dg--kucuk dg--sade" data-i="tek">Tek vade</button></div><small class="td-vade-not"></small></div></div>' +
      '<label>Açıklama<textarea name="aciklama" maxlength="2000">' + E(x.aciklama || '') + '</textarea></label>' +
      (duz ? '' : '<label>Fatura görseli / PDF (isteğe bağlı)<input type="file" name="ek" accept="application/pdf,image/jpeg,image/png,image/webp" multiple></label>') +
      '<p class="lp-hata" hidden></p>' +
      '<div class="lp-alt"><button type="submit" class="dg dg--ana">Kaydet</button><button type="button" class="dg" data-lp-kapat>Vazgeç</button></div></form>');
    genis(k, !devir);
    var fm = k.querySelector('form'), toplamK = 0;
    function dahilMi() { return !!(fm.kdv_dahil && fm.kdv_dahil.checked); }
    /* satir: {t: KDV haric tutar, kd: KDV, bf: KDV haric birim fiyat} — sunucu (td_fatura_kaydet) ile ayni yuvarlama */
    function satirHesap(adet, fiyat, o) {
      if (!(adet > 0) || !(fiyat >= 0)) return { t: 0, kd: 0, bf: NaN, brut: 0 };
      if (dahilMi()) { var brut = Math.round(adet * fiyat), t = Math.round(brut * 100 / (100 + o)); return { t: t, kd: brut - t, bf: Math.round(fiyat * 100 / (100 + o)), brut: brut }; }
      var t2 = Math.round(adet * fiyat), kd2 = Math.round(t2 * o / 100); return { t: t2, kd: kd2, bf: fiyat, brut: t2 + kd2 };
    }
    function vadeSatir(v) {
      return '<div class="td-vade"><input type="date" name="v_tarih" value="' + E(v && v.vade || '') + '" aria-label="Vade tarihi"><input name="v_tutar" inputmode="decimal" placeholder="Tutar" value="' + E(v && v.tutar ? girdiTl(v.tutar) : '') + '" aria-label="Vade tutarı">' +
        '<button type="button" class="dg dg--sade dg--ikon" data-i="vade-sil" aria-label="Vadeyi sil">×</button></div>';
    }
    function hesapla() {
      if (devir) { toplamK = kurus(fm.toplam.value) || 0; vadeNot(); return; }
      var ara = 0, kdv = 0;
      Array.prototype.forEach.call(k.querySelectorAll('.td-kalem'), function (r) {
        var adet = sayi(r.querySelector('[name=k_adet]').value), o = +r.querySelector('[name=k_kdv]').value;
        var h = satirHesap(adet, kurus(r.querySelector('[name=k_fiyat]').value), o);
        r.querySelector('.td-k-tutar').textContent = h.t ? tl(dahilMi() ? h.brut : h.t) : '';
        if (r.querySelector('[name=k_ad]').value.trim()) { ara += h.t; kdv += h.kd; }
      });
      toplamK = ara + kdv;
      k.querySelector('[data-t=ara]').textContent = tl(ara); k.querySelector('[data-t=kdv]').textContent = tl(kdv); k.querySelector('[data-t=top]').textContent = tl(toplamK);
      vadeNot();
    }
    function vadeNot() {
      var n = k.querySelector('.td-vade-not'); if (!n || k.querySelector('.td-vade-cok').hidden) return;
      var s = 0; Array.prototype.forEach.call(k.querySelectorAll('[name=v_tutar]'), function (i) { s += kurus(i.value) || 0; });
      n.textContent = 'Vadeler toplamı ' + tl(s) + (s === toplamK ? ' ✓' : ' · fatura toplamı ' + tl(toplamK) + ' (fark ' + tl(toplamK - s) + ')');
      n.classList.toggle('td-uyari', s !== toplamK);
    }
    function malzemeDoldur(r) {
      var ad = r.querySelector('[name=k_ad]'), m = MALZ[norm(ad.value.trim())], not = r.querySelector('.td-k-not');
      if (!m) { not.textContent = ''; return; }
      var fi = r.querySelector('[name=k_fiyat]');
      if (!fi.value && m.son_fiyat_kurus != null) fi.value = girdiTl(dahilMi() ? Math.round(m.son_fiyat_kurus * (100 + (+m.kdv_orani || 0)) / 100) : m.son_fiyat_kurus);
      var bi = r.querySelector('[name=k_birim]'); if ((!bi.value || bi.value === 'adet') && m.birim) bi.value = m.birim;
      var kd = r.querySelector('[name=k_kdv]'); if (m.kdv_orani != null && !r.getAttribute('data-kdv-elle')) {
        var o = String(+m.kdv_orani); if (!Array.prototype.some.call(kd.options, function (op) { return op.value === o; })) kd.insertAdjacentHTML('beforeend', '<option>' + o + '</option>'); kd.value = o; }
      fiyatNot(r);
    }
    function fiyatNot(r) {
      var m = MALZ[norm(r.querySelector('[name=k_ad]').value.trim())], not = r.querySelector('.td-k-not'); if (!m || m.son_fiyat_kurus == null) { not.textContent = ''; return; }
      var bf = kurus(r.querySelector('[name=k_fiyat]').value), o = +r.querySelector('[name=k_kdv]').value;
      if (dahilMi() && bf > 0) bf = Math.round(bf * 100 / (100 + o));
      var s = 'Son alış ' + tl(m.son_fiyat_kurus) + ' + KDV / ' + m.birim + (m.son_tedarikci ? ' · ' + m.son_tedarikci : '') + (m.son_alis_tarihi ? ' · ' + L.tarih(m.son_alis_tarihi) : '');
      if (bf > 0 && m.son_fiyat_kurus > 0 && bf !== m.son_fiyat_kurus) { var y = Math.round((bf - m.son_fiyat_kurus) / m.son_fiyat_kurus * 1000) / 10; s += ' · ' + (y > 0 ? '+' : '') + String(y).replace('.', ',') + '%'; }
      not.textContent = s; not.classList.toggle('td-uyari', bf > m.son_fiyat_kurus * 1.1);
    }
    k.addEventListener('input', function (e) {
      var r = e.target.closest('.td-kalem');
      if (r && e.target.name === 'k_ad') { if (e.target.value.trim().length >= 1) malzemeAra(e.target.value.trim()); malzemeDoldur(r); }
      if (r && e.target.name === 'k_fiyat') fiyatNot(r);
      hesapla();
    });
    k.addEventListener('change', function (e) {
      if (e.target.name === 'kdv_dahil') { // girilmis fiyatlari yeni ture cevir (toplam degismesin)
        var d = e.target.checked;
        Array.prototype.forEach.call(k.querySelectorAll('.td-kalem'), function (r) {
          var fi = r.querySelector('[name=k_fiyat]'), v = kurus(fi.value), o = +r.querySelector('[name=k_kdv]').value;
          if (v >= 0) fi.value = girdiTl(d ? Math.round(v * (100 + o) / 100) : Math.round(v * 100 / (100 + o)));
          r.querySelector('.td-fiyat-tur').textContent = d ? 'dahil' : 'hariç'; fiyatNot(r);
        });
        hesapla(); return;
      }
      var r = e.target.closest('.td-kalem'); if (r && e.target.name === 'k_kdv') r.setAttribute('data-kdv-elle', '1'); if (r && e.target.name === 'k_ad') malzemeDoldur(r); hesapla(); });
    k.addEventListener('click', function (e) {
      var g = e.target.closest('[data-gun]');
      if (g) { var d = new Date((fm.tarih.value || BUGUN) + 'T12:00:00'); d.setDate(d.getDate() + +g.getAttribute('data-gun')); fm.vade.value = d.toISOString().slice(0, 10); return; }
      var sil = e.target.closest('.td-k-sil');
      if (sil) { if (k.querySelectorAll('.td-kalem').length > 1) sil.closest('.td-kalem').remove(); else sil.closest('.td-kalem').querySelectorAll('input').forEach(function (inp) { inp.value = inp.name === 'k_adet' ? '1' : inp.name === 'k_birim' ? 'adet' : ''; }); hesapla(); return; }
      var b = e.target.closest('[data-i]'); if (!b) return; var i = b.getAttribute('data-i');
      if (i === 'kalem-ekle') { k.querySelector('.td-kalemler').insertAdjacentHTML('beforeend', kalemSatir({}, dahilMi())); var son = k.querySelector('.td-kalem:last-child [name=k_ad]'); son.focus(); }
      else if (i === 'bol') { k.querySelector('.td-vade-tek').hidden = true; k.querySelector('.td-vade-cok').hidden = false; var vl = k.querySelector('.td-vadeler'); if (!vl.children.length) { vl.innerHTML = vadeSatir({ vade: fm.vade.value, tutar: toplamK }); } vadeNot(); }
      else if (i === 'tek') { k.querySelector('.td-vade-tek').hidden = false; k.querySelector('.td-vade-cok').hidden = true; var ilk = k.querySelector('[name=v_tarih]'); if (ilk && ilk.value) fm.vade.value = ilk.value; }
      else if (i === 'vade-ekle') {
        var ts = k.querySelectorAll('[name=v_tarih]'), son2 = ts.length ? ts[ts.length - 1].value : (fm.vade.value || BUGUN), d2 = new Date(son2 + 'T12:00:00'); d2.setMonth(d2.getMonth() + 1);
        k.querySelector('.td-vadeler').insertAdjacentHTML('beforeend', vadeSatir({ vade: d2.toISOString().slice(0, 10) })); vadeNot();
      }
      else if (i === 'vade-sil') { b.closest('.td-vade').remove(); vadeNot(); }
      else if (i === 'esit') {
        var ins = k.querySelectorAll('[name=v_tutar]'), n = ins.length; if (!n) return;
        var par = Math.floor(toplamK / n); Array.prototype.forEach.call(ins, function (inp, j) { inp.value = girdiTl(j === n - 1 ? toplamK - par * (n - 1) : par); }); vadeNot();
      }
    });
    Array.prototype.forEach.call(k.querySelectorAll('.td-kalem'), function (r) { if (r.querySelector('[name=k_ad]').value) { malzemeAra(r.querySelector('[name=k_ad]').value); } });
    hesapla();
    fm.addEventListener('submit', function (e) {
      e.preventDefault(); hata(k, '');
      var veri = { id: x.id || 0, tedarikci_id: +fm.ted.value, tur: tur, tarih: fm.tarih.value, aciklama: fm.aciklama.value };
      if (devir) { if (!(kurus(fm.toplam.value) > 0)) return hata(k, 'Devir tutarını girin.'); veri.toplam = fm.toplam.value; }
      else {
        veri.fatura_no = fm.no.value; veri.kalemler = []; veri.kdv_dahil = dahilMi() ? 1 : 0;
        var bozuk = '';
        Array.prototype.forEach.call(k.querySelectorAll('.td-kalem'), function (r, j) {
          var ad = r.querySelector('[name=k_ad]').value.trim(); if (!ad) return;
          var adet = r.querySelector('[name=k_adet]').value, bf = r.querySelector('[name=k_fiyat]').value;
          if (!(sayi(adet) > 0)) bozuk = bozuk || (j + 1) + '. kalemin adedi geçersiz.';
          if (isNaN(kurus(bf))) bozuk = bozuk || (j + 1) + '. kalemin birim fiyatı geçersiz.';
          veri.kalemler.push({ ad: ad, adet: adet, birim: r.querySelector('[name=k_birim]').value, birim_fiyat: bf, kdv: r.querySelector('[name=k_kdv]').value });
        });
        if (bozuk) return hata(k, bozuk);
        if (!veri.kalemler.length) return hata(k, 'En az bir kalem girin.');
      }
      if (!k.querySelector('.td-vade-cok').hidden) {
        veri.vadeler = Array.prototype.map.call(k.querySelectorAll('.td-vade'), function (r) { return { vade: r.querySelector('[name=v_tarih]').value, tutar: r.querySelector('[name=v_tutar]').value }; });
      } else veri.vade_tarihi = fm.vade.value;
      var btn = e.submitter; if (btn) btn.disabled = true;
      var gonder = function (ayni) { if (ayni) veri.ayni_no_tamam = 1; return api('POST', 'fatura_kaydet', veri); };
      gonder(false).catch(function (x2) {
        if (/aynı numaralı/.test(x2.message) && L.onayla(x2.message + '\nYine de kaydedilsin mi?')) return gonder(true);
        throw x2;
      }).then(function (r) {
        var dos = fm.ek && fm.ek.files; return (dos && dos.length ? ekYukle('fatura', r.id, dos).catch(function (x3) { L.bildir('Fatura kaydedildi ama ek yüklenemedi: ' + x3.message, true); }) : Promise.resolve()).then(function () { return r; });
      }).then(function (r) {
        L.bildir(devir ? 'Devir kaydedildi.' : 'Fatura kaydedildi.');
        if (ekstreId === veri.tedarikci_id) return yenile().then(function () { faturaPanel(r.id); });
        return yukle().then(function () { return ekstreAc(veri.tedarikci_id); }).then(function () { faturaPanel(r.id); });
      }).catch(function (x2) { hata(k, x2.message); if (btn) btn.disabled = false; });
    });
  }
  function faturaPanel(id) {
    return api('GET', 'fatura&id=' + id).then(function (d) {
      var f = d.fatura, devir = f.tur === 'devir', iptal = +f.iptal === 1, kalan = f.toplam_kurus - f.odenen;
      var k = panelAc(L.panel.ust(devir ? 'Devir / açılış' : 'Fatura ' + (f.fatura_no || ''), E(f.tedarikci) + ' · ' + E(L.tarih(f.tarih)) + (iptal ? ' · <span class="cip">iptal</span>' : '')) +
        '<dl class="lp-dl"><dt>Toplam</dt><dd><b class="ls-tutar">' + E(tl(f.toplam_kurus)) + '</b>' + (devir ? '' : ' <small>(KDV ' + E(tl(f.kdv_kurus)) + ')</small>') + '</dd>' +
        '<dt>Ödenen</dt><dd>' + E(tl(f.odenen)) + '</dd><dt>Kalan</dt><dd><b class="ls-tutar">' + E(tl(kalan)) + '</b></dd>' +
        (f.aciklama ? '<dt>Açıklama</dt><dd class="lp-metin">' + E(f.aciklama) + '</dd>' : '') + '<dt>Giren</dt><dd>' + E(f.olusturan || '—') + '</dd></dl>' +
        (devir ? '' : '<div class="lp-b"><h3>Kalemler</h3><ul class="lp-liste">' + f.kalemler.map(function (x) {
          return '<li><span>' + E(x.ad) + '<br><small>' + E(String(+x.adet).replace('.', ',')) + ' ' + E(x.birim) + ' × ' + E(tl(+f.kdv_dahil && x.fiyat_dahil_kurus != null ? x.fiyat_dahil_kurus : x.birim_fiyat_kurus)) + (+f.kdv_dahil ? ' (KDV dahil)' : '') + ' · KDV %' + E(+x.kdv_orani) + '</small></span><span class="ls-tutar">' + E(tl(+x.tutar_kurus + +x.kdv_kurus)) + '</span></li>';
        }).join('') + '</ul></div>') +
        '<div class="lp-b"><h3>Vade' + (f.vadeler.length > 1 ? 'ler' : '') + '</h3><ul class="lp-liste">' + f.vadeler.map(function (v) {
          var kal = v.kalan != null ? v.kalan : v.tutar;
          return '<li><span>' + E(L.tarih(v.vade)) + ' ' + (iptal ? '' : vadeCip(v.vade, kal)) + '</span><span class="ls-tutar">' + E(tl(v.tutar)) + (kal && kal !== +v.tutar ? ' <small>kalan ' + E(tlKisa(kal)) + '</small>' : '') + '</span></li>';
        }).join('') + '</ul></div>' +
        (f.odemeler.length ? '<div class="lp-b"><h3>Sayılan ödemeler</h3><ul class="lp-liste">' + f.odemeler.map(function (o) {
          return '<li><span>' + E(L.tarih(o.tarih)) + ' · ' + E(YONTEM[o.yontem] || o.yontem) + ' <button type="button" class="dg dg--kucuk dg--sade" data-odeme="' + o.odeme_id + '">Aç</button></span><span class="ls-tutar">' + E(tl(o.tutar_kurus)) + '</span></li>';
        }).join('') + '</ul></div>' : '') +
        ekHtml(f.ekler, 'fatura', f.id) +
        '<div class="lp-alt">' + (iptal ? '<button type="button" class="dg" data-i="geri">İptali geri al</button>' :
          (kalan > 0 ? '<button type="button" class="dg dg--ana" data-i="ode">Ödeme gir</button>' : '') + '<button type="button" class="dg" data-i="duzenle">Düzenle</button><button type="button" class="dg" data-i="iptal">İptal et</button>') + '</div>');
      genis(k, false);
      ekOlaylari(k, function () { faturaPanel(id); yenile(); });
      k.querySelector('.lp-alt').addEventListener('click', function (e) {
        var b = e.target.closest('[data-i]'); if (!b) return; var i = b.getAttribute('data-i');
        if (i === 'ode') odemeForm({ tedarikci_id: +f.tedarikci_id, fatura: f, tutar: kalan });
        else if (i === 'duzenle') faturaForm(Object.assign({}, f, { vadeler: f.vadeler }), f.tur);
        else if (i === 'iptal') {
          if (!L.onayla((devir ? 'Devir' : 'Fatura') + ' iptal edilsin mi? Ekstreden çıkar' + (f.odemeler.length ? '; bu faturaya sayılan ödemeler avansa döner (başka faturaya sayabilirsiniz).' : '.'))) return;
          api('POST', 'fatura_iptal', { id: f.id }).then(function () { L.bildir('İptal edildi.'); L.panel.kapat(); yenile(); }).catch(function (x) { L.bildir(x.message, true); });
        } else if (i === 'geri') api('POST', 'fatura_iptal', { id: f.id, geri: 1 }).then(function () { L.bildir('Geri alındı.'); faturaPanel(id); yenile(); }).catch(function (x) { L.bildir(x.message, true); });
      });
      k.addEventListener('click', function (e) { var o = e.target.closest('[data-odeme]'); if (o) odemePanel(+o.getAttribute('data-odeme')); });
    }).catch(function (e) { L.bildir(e.message, true); });
  }

  /* ---------- odeme ---------- */
  function odemeForm(x) {
    x = x || {}; var duz = !!x.id;
    var ted = +(x.tedarikci_id || ekstreId || (TED[0] && TED[0].id) || 0);
    var dagMap = {}; (x.dagilim || []).forEach(function (d) { dagMap[d.fatura_id] = +d.tutar_kurus; });
    if (x.fatura) dagMap[x.fatura.id] = x.tutar;
    var elle = duz ? (x.dagilim || []).length > 0 : !!x.fatura;
    var k = panelAc(L.panel.ust(duz ? 'Ödemeyi düzenle' : 'Ödeme gir', 'Tedarikçiye yapılan ödeme') +
      '<form class="lp-form" autocomplete="off">' +
      '<label>Tedarikçi<select name="ted"' + (duz ? ' disabled' : '') + '>' + tedSecenek(ted) + '</select></label>' +
      '<div class="lp-ikili"><label>Tarih<input type="date" name="tarih" required value="' + E(x.tarih || BUGUN) + '"></label>' +
      '<label>Tutar (₺)<input name="tutar" inputmode="decimal" required value="' + E(x.tutar_kurus ? girdiTl(x.tutar_kurus) : (x.tutar ? girdiTl(x.tutar) : '')) + '"></label></div>' +
      '<div class="lp-ikili"><label>Yöntem<select name="yontem">' + Object.keys(YONTEM).map(function (y) { return '<option value="' + y + '"' + ((x.yontem || 'havale') === y ? ' selected' : '') + '>' + YONTEM[y] + '</option>'; }).join('') + '</select></label>' +
      '<label class="td-cek"' + ((x.yontem === 'cek') ? '' : ' hidden') + '>Çek vadesi<input type="date" name="cek_vade" value="' + E(x.cek_vade || '') + '"></label></div>' +
      '<div class="lp-b"><h3>Hangi faturaya sayılsın?</h3>' +
        '<label class="td-onay"><input type="radio" name="dag" value="oto"' + (elle ? '' : ' checked') + '> Otomatik: en eski vadeden başlayarak</label>' +
        '<label class="td-onay"><input type="radio" name="dag" value="elle"' + (elle ? ' checked' : '') + '> Faturaları kendim seçeyim</label>' +
        '<div class="td-dag" hidden><p class="ls-yukleniyor">Açık faturalar yükleniyor…</p></div><small class="td-dag-not"></small></div>' +
      '<label>Açıklama<textarea name="aciklama" maxlength="2000">' + E(x.aciklama || '') + '</textarea></label>' +
      (duz ? '' : '<label>Dekont (isteğe bağlı)<input type="file" name="ek" accept="application/pdf,image/jpeg,image/png,image/webp" multiple></label>') +
      '<p class="lp-hata" hidden></p>' +
      '<div class="lp-alt"><button type="submit" class="dg dg--ana">Kaydet</button><button type="button" class="dg" data-lp-kapat>Vazgeç</button></div></form>');
    genis(k, false);
    var fm = k.querySelector('form'), acik = [];
    function acikYukle() {
      var kut = k.querySelector('.td-dag');
      api('GET', 'acik&ted=' + fm.ted.value + '&haric=' + (x.id || 0)).then(function (d) {
        acik = d.faturalar || [];
        kut.innerHTML = acik.length ? acik.map(function (f) {
          return '<label class="td-dag-satir"><span><b>' + E(f.tur === 'devir' ? 'Devir' : (f.fatura_no || 'Fatura')) + '</b> <small>' + E(L.tarih(f.tarih)) + (f.ilk_vade ? ' · vade ' + E(L.tarih(f.ilk_vade)) : '') + ' · kalan ' + E(tl(f.kalan)) + '</small></span>' +
            '<input name="dag_' + f.id + '" inputmode="decimal" placeholder="0" value="' + E(dagMap[f.id] ? girdiTl(Math.min(dagMap[f.id], f.kalan)) : '') + '" data-kalan="' + f.kalan + '"></label>';
        }).join('') + '<button type="button" class="dg dg--kucuk dg--yumusak" data-i="doldur">Tutarı sırayla dağıt</button>' : '<p class="td-dag-bos">Açık fatura yok; ödeme avans olarak kalır.</p>';
        dagNot();
      }).catch(function (e) { kut.textContent = e.message; });
    }
    function dagNot() {
      var n = k.querySelector('.td-dag-not'), t = kurus(fm.tutar.value) || 0;
      if (fm.dag.value !== 'elle') {
        var kalanAcik = acik.reduce(function (a, f) { return a + f.kalan; }, 0);
        n.textContent = acik.length ? (t > kalanAcik ? 'Açık faturalar ' + tl(kalanAcik) + '; artan ' + tl(t - kalanAcik) + ' avans kalır.' : '') : ''; n.classList.remove('td-uyari'); return;
      }
      var s = 0; Array.prototype.forEach.call(k.querySelectorAll('[name^=dag_]'), function (i) { s += kurus(i.value) || 0; });
      n.textContent = 'Faturalara sayılan ' + tl(s) + ' / ödeme ' + tl(t) + (s < t ? ' · ' + tl(t - s) + ' avans kalır' : '');
      n.classList.toggle('td-uyari', s > t);
    }
    function dagGoster() { k.querySelector('.td-dag').hidden = fm.dag.value !== 'elle'; dagNot(); }
    fm.ted.addEventListener('change', function () { dagMap = {}; acikYukle(); });
    fm.yontem.addEventListener('change', function () { k.querySelector('.td-cek').hidden = fm.yontem.value !== 'cek'; });
    k.addEventListener('change', function (e) { if (e.target.name === 'dag') dagGoster(); });
    k.addEventListener('input', dagNot);
    k.addEventListener('click', function (e) {
      if (!e.target.closest('[data-i=doldur]')) return;
      var kal = kurus(fm.tutar.value) || 0;
      Array.prototype.forEach.call(k.querySelectorAll('[name^=dag_]'), function (i) { var p = Math.min(kal, +i.getAttribute('data-kalan')); i.value = p > 0 ? girdiTl(p) : ''; kal -= p; });
      dagNot();
    });
    acikYukle(); dagGoster();
    fm.addEventListener('submit', function (e) {
      e.preventDefault(); hata(k, '');
      if (!(kurus(fm.tutar.value) > 0)) return hata(k, 'Tutarı girin.');
      if (fm.yontem.value === 'cek' && !fm.cek_vade.value) return hata(k, 'Çek vadesini girin.');
      var veri = { id: x.id || 0, tedarikci_id: +fm.ted.value, tarih: fm.tarih.value, tutar: fm.tutar.value, yontem: fm.yontem.value, cek_vade: fm.cek_vade.value, aciklama: fm.aciklama.value, dagilim: 'oto' };
      if (fm.dag.value === 'elle') {
        veri.dagilim = [];
        Array.prototype.forEach.call(k.querySelectorAll('[name^=dag_]'), function (i) { if (i.value.trim()) veri.dagilim.push({ fatura_id: +i.name.slice(4), tutar: i.value }); });
      }
      var btn = e.submitter; if (btn) btn.disabled = true;
      api('POST', 'odeme_kaydet', veri).then(function (r) {
        var dos = fm.ek && fm.ek.files; return (dos && dos.length ? ekYukle('odeme', r.id, dos).catch(function (x3) { L.bildir('Ödeme kaydedildi ama dekont yüklenemedi: ' + x3.message, true); }) : Promise.resolve()).then(function () { return r; });
      }).then(function (r) {
        L.bildir('Ödeme kaydedildi.');
        if (ekstreId === veri.tedarikci_id) return yenile().then(function () { odemePanel(r.id); });
        return yukle().then(function () { return ekstreAc(veri.tedarikci_id); }).then(function () { odemePanel(r.id); });
      }).catch(function (x2) { hata(k, x2.message); if (btn) btn.disabled = false; });
    });
  }
  function odemePanel(id) {
    return api('GET', 'odeme&id=' + id).then(function (d) {
      var o = d.odeme, iptal = +o.iptal === 1, say = o.dagilim.reduce(function (a, x) { return a + +x.tutar_kurus; }, 0);
      var k = panelAc(L.panel.ust(YONTEM[o.yontem] + ' ödeme', E(o.tedarikci) + ' · ' + E(L.tarih(o.tarih)) + (iptal ? ' · <span class="cip">iptal</span>' : '')) +
        '<dl class="lp-dl"><dt>Tutar</dt><dd><b class="ls-tutar">' + E(tl(o.tutar_kurus)) + '</b></dd>' +
        (o.cek_vade ? '<dt>Çek vadesi</dt><dd>' + E(L.tarih(o.cek_vade)) + '</dd>' : '') +
        (o.aciklama ? '<dt>Açıklama</dt><dd class="lp-metin">' + E(o.aciklama) + '</dd>' : '') +
        (+o.tutar_kurus > say ? '<dt>Avans</dt><dd>' + E(tl(o.tutar_kurus - say)) + ' <small>(faturaya sayılmadı)</small></dd>' : '') + '<dt>Giren</dt><dd>' + E(o.olusturan || '—') + '</dd></dl>' +
        '<div class="lp-b"><h3>Sayıldığı faturalar</h3><ul class="lp-liste">' + (o.dagilim.length ? o.dagilim.map(function (x) {
          return '<li><span>' + E(x.tur === 'devir' ? 'Devir' : (x.fatura_no || 'Fatura')) + ' <small>' + E(L.tarih(x.tarih)) + '</small> <button type="button" class="dg dg--kucuk dg--sade" data-fatura="' + x.fatura_id + '">Aç</button></span><span class="ls-tutar">' + E(tl(x.tutar_kurus)) + '</span></li>';
        }).join('') : '<li><small>Faturaya sayılmadı (avans).</small></li>') + '</ul></div>' +
        ekHtml(o.ekler, 'odeme', o.id) +
        '<div class="lp-alt">' + (iptal ? '<button type="button" class="dg" data-i="geri">İptali geri al</button>' : '<button type="button" class="dg" data-i="duzenle">Düzenle</button><button type="button" class="dg" data-i="iptal">İptal et</button>') + '</div>');
      genis(k, false);
      ekOlaylari(k, function () { odemePanel(id); yenile(); });
      k.addEventListener('click', function (e) {
        var fa = e.target.closest('[data-fatura]'); if (fa) return faturaPanel(+fa.getAttribute('data-fatura'));
        var b = e.target.closest('.lp-alt [data-i]'); if (!b) return; var i = b.getAttribute('data-i');
        if (i === 'duzenle') odemeForm(o);
        else if (i === 'iptal') { if (!L.onayla('Ödeme iptal edilsin mi? Ekstreden çıkar, faturalar yeniden açık görünür.')) return; api('POST', 'odeme_iptal', { id: o.id }).then(function () { L.bildir('İptal edildi.'); L.panel.kapat(); yenile(); }).catch(function (x) { L.bildir(x.message, true); }); }
        else if (i === 'geri') api('POST', 'odeme_iptal', { id: o.id, geri: 1 }).then(function () { L.bildir('Geri alındı.'); odemePanel(id); yenile(); }).catch(function (x) { L.bildir(x.message, true); });
      });
    }).catch(function (e) { L.bildir(e.message, true); });
  }

  /* ---------- telefon bildirimi (Telegram) ---------- */
  function bildirimPanel() {
    return api('GET', 'bildirim').then(function (d) {
      var s = d.durum, adim1, adim2;
      adim1 = s.token_var
        ? '<p class="td-bl-ok">✓ Bot anahtarı kayıtlı <small>(…' + E(s.token_son) + (s.bot ? ' · @' + E(s.bot) : '') + ')</small> <button type="button" class="dg dg--kucuk dg--sade" data-b="degis">Değiştir</button></p><form class="lp-form td-bl-token" hidden>'
        : '<form class="lp-form td-bl-token">';
      adim1 += '<label>BotFather\'ın verdiği bot anahtarı (token)<input type="password" name="token" autocomplete="off" spellcheck="false" placeholder="123456789:AA…"></label>' +
        '<div><button type="submit" class="dg dg--ana">Anahtarı kaydet ve dene</button></div><small>Anahtar sunucuda saklanır, ekranda gösterilmez, kayıtlara yazılmaz.</small></form>';
      adim2 = !s.token_var ? '<p class="td-bl-pasif">Önce 1. adım.</p>' : s.bagli
        ? '<p class="td-bl-ok">✓ Bağlı: ' + E(s.ad || 'Telegram sohbeti') + ' <button type="button" class="dg dg--kucuk dg--sade" data-b="sohbet">Yeniden bul</button></p>'
        : '<p>Telegram\'da <b>' + (s.bot ? '@' + E(s.bot) : 'botunuzu') + '</b> açın, <b>Başlat</b> (/start) düğmesine basın. Sonra:</p><div><button type="button" class="dg dg--ana" data-b="sohbet">Sohbeti bul ve bağla</button></div>';
      var k = panelAc(L.panel.ust('Telefon bildirimleri', 'Telegram · her sabah özet + günü gelen/geçen ödeme için ayrı mesaj') +
        (s.gelistirme ? '<p class="td-uyari">Bu geliştirme kopyası: Telegram gönderimi kapalı. Kurulumu canlı panelde (kypanel) yapın.</p>' : '') +
        '<div class="lp-b"><h3>1. Bot anahtarı</h3>' + adim1 + '</div>' +
        '<div class="lp-b"><h3>2. Sohbeti bağla</h3>' + adim2 + '</div>' +
        '<div class="lp-b"><h3>3. Ayarlar</h3><form class="lp-form td-bl-ayar"><label class="td-onay"><input type="checkbox" name="acik"' + (s.acik ? ' checked' : '') + '> Bildirimler açık</label>' +
          '<label>Sabah özeti saati<input type="time" name="saat" value="' + E(s.saat) + '" step="300" style="max-width:160px"></label>' +
          '<div><button type="submit" class="dg">Ayarları kaydet</button></div>' +
          '<small>Özet bir kez gider; günü gelen her ödeme için ayrı mesaj, vadesi geçenler için ilk gün ve sonra haftada bir hatırlatma. Son özet: ' + (s.son_ozet ? E(L.tarih(s.son_ozet, true)) : 'henüz yok') + '</small></form></div>' +
        '<div class="lp-b"><h3>Bugünkü özet (önizleme)</h3><pre class="td-bl-onizle">' + E(d.onizleme) + '</pre></div>' +
        '<p class="lp-hata" hidden></p>' +
        '<div class="lp-alt">' + (s.bagli ? '<button type="button" class="dg" data-b="test">Deneme mesajı</button><button type="button" class="dg" data-b="ozet">Özeti şimdi gönder</button>' : '') +
          (s.token_var ? '<button type="button" class="dg" data-b="kaldir">Bağlantıyı kaldır</button>' : '') + '<button type="button" class="dg" data-lp-kapat>Kapat</button></div>');
      genis(k, false);
      function islem(yol, veri, mesaj, btn) {
        hata(k, ''); if (btn) btn.disabled = true;
        return api('POST', yol, veri || {}).then(function () { L.bildir(mesaj); return bildirimPanel(); })
          .catch(function (x) { hata(k, x.message); if (btn) btn.disabled = false; });
      }
      k.querySelector('.td-bl-token').addEventListener('submit', function (e) {
        e.preventDefault(); var t = e.target.token.value.trim(); if (!t) return hata(k, 'Anahtarı yapıştırın.');
        islem('bildirim_token', { token: t }, 'Bot anahtarı kaydedildi.', e.submitter); e.target.token.value = '';
      });
      k.querySelector('.td-bl-ayar').addEventListener('submit', function (e) {
        e.preventDefault(); islem('bildirim_ayar', { acik: e.target.acik.checked, saat: e.target.saat.value }, 'Ayarlar kaydedildi.', e.submitter);
      });
      k.addEventListener('click', function (e) {
        var b = e.target.closest('[data-b]'); if (!b) return; var i = b.getAttribute('data-b');
        if (i === 'degis') { k.querySelector('.td-bl-token').hidden = false; k.querySelector('[name=token]').focus(); }
        else if (i === 'sohbet') islem('bildirim_sohbet', {}, 'Telegram sohbeti bağlandı; telefonunuza onay mesajı gitti.', b);
        else if (i === 'test') islem('bildirim_test', {}, 'Deneme mesajı gönderildi.', b);
        else if (i === 'ozet') islem('bildirim_ozet', {}, 'Özet gönderildi.', b);
        else if (i === 'kaldir') { if (L.onayla('Telegram bağlantısı kaldırılsın mı? Bildirim gelmez.')) islem('bildirim_kaldir', {}, 'Bağlantı kaldırıldı.', b); }
      });
    }).catch(function (e) { L.bildir(e.message, true); });
  }

  /* ---------- acilis ---------- */
  document.body.insertAdjacentHTML('beforeend', '<datalist id="td-birim-dl"><option>adet</option><option>paket</option><option>kutu</option><option>kg</option><option>gr</option><option>metre</option><option>rulo</option><option>top</option><option>litre</option><option>koli</option><option>takım</option></datalist>');
  var ilk = /[?&]t=(\d+)/.exec(location.search), yeni = /[?&]yeni=(fatura|odeme)/.exec(location.search), malz = /[?&]malzeme=([^&]+)/.exec(location.search);
  var fAc = /[?&]f=(\d+)/.exec(location.search), oAc = /[?&]o=(\d+)/.exec(location.search); // takvimden: fatura / cek odemesi
  yukle().then(function () {
    if (ilk) return ekstreAc(+ilk[1], false);
  }).then(function () {
    if (fAc) faturaPanel(+fAc[1]); else if (oAc) odemePanel(+oAc[1]);
    if (!yeni || !TED.length) return;
    if (yeni[1] === 'odeme') odemeForm({});
    else { // malzeme eksiklerinden "Alim gir": kalem adi + hafizadaki son fiyat/birim/KDV
      var ad = malz ? decodeURIComponent(malz[1].replace(/\+/g, ' ')) : '';
      if (!ad) return faturaForm({}, 'fatura');
      return api('GET', 'malzeme&q=' + encodeURIComponent(ad)).catch(function () { return {}; }).then(function (d) {
        (d.malzemeler || []).forEach(function (m) { MALZ[norm(m.ad)] = m; });
        faturaForm({ kalemler: [{ ad: ad }] }, 'fatura');
        var r = document.querySelector('.td-kalem'); if (r && MALZ[norm(ad)]) r.querySelector('[name=k_ad]').dispatchEvent(new Event('change', { bubbles: true }));
      });
    }
  });
})();
