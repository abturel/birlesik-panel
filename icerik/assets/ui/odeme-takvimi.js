/* Odeme takvimi (yeni tasarim). Veri: modules/odeme-takvimi/api.php (load/create/paid/edit/schedule/appearance/stop/install). Kalici veri tarayicida tutulmaz.
   Tedarikci fatura vadeleri ve cek vadeleri (tedarikciler.php?api=takvim) salt okunur eklenir (x.ted); tiklaninca Tedarikciler'de acilir. */
(function () {
  'use strict';
  var L = window.KyListe, CFG = window.OD, esc = L.esc;
  var $ = function (id) { return document.getElementById(id); };
  var TUR = { card: 'Kredi kartı', loan: 'Kredi taksiti', supplier: 'Firma ödemesi', tedarikci: 'Tedarikçi', other: 'Diğer ödeme' };
  var AYLAR = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
  var GUNLER = ['Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz'];

  /* ---- tarih / para ---- */
  function day(s) { return new Date(s + 'T12:00:00Z'); }
  function iso(d) { return d.toISOString().slice(0, 10); }
  function add(s, n) { var d = day(s); d.setUTCDate(d.getUTCDate() + n); return iso(d); }
  function monthShift(m, n) { var d = day(m + '-01'); d.setUTCMonth(d.getUTCMonth() + n); return iso(d).slice(0, 7); }
  function week(s) { var off = (day(s).getUTCDay() + 6) % 7, st = add(s, -off); return { start: st, end: add(st, 6) }; }
  function cells(m) {
    var start = week(m + '-01').start, end = add(monthShift(m, 1) + '-01', -1);
    var n = Math.ceil(((day(end) - day(start)) / 86400000 + 1) / 7) * 7, r = [];
    for (var i = 0; i < n; i++) r.push(add(start, i));
    return r;
  }
  function due(start, idx) {
    var m = monthShift(start.slice(0, 7), idx), last = Number(add(monthShift(m, 1) + '-01', -1).slice(8));
    return m + '-' + String(Math.min(Number(start.slice(8)), last)).padStart(2, '0');
  }
  function monthsBetween(a, b) { return (Number(b.slice(0, 4)) - Number(a.slice(0, 4))) * 12 + Number(b.slice(5, 7)) - Number(a.slice(5, 7)) + 1; }
  function tl(kurus) { return L.para(Number(kurus) / 100); }
  function ayAd(m) { return AYLAR[Number(m.slice(5, 7)) - 1] + ' ' + m.slice(0, 4); }
  function localToday() { return new Intl.DateTimeFormat('sv-SE', { timeZone: 'Europe/Istanbul', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date()); }
  function sum(list) {
    return list.reduce(function (s, x) { if (x.amount_kurus === null) s.bos++; else s.t += Number(x.amount_kurus); return s; }, { t: 0, bos: 0 });
  }
  function sumTxt(s) { return tl(s.t) + (s.bos ? ' + ' + s.bos + ' tutarsız' : ''); }
  function renk(c) { return /^#[0-9a-fA-F]{6}$/.test(c || '') ? c : '#1e3a8a'; }
  function tutarTxt(x) { return x.amount_kurus === null ? '<span class="od-bekl">Tutar bekleniyor</span>' : esc(tl(x.amount_kurus)); }

  /* ---- durum ---- */
  var today = localToday(), month = today.slice(0, 7), items = [], tab = 'bekleyen', gor = 'liste', secGun = today, acikId = null, mesgul = {};
  function durum(x) { return x.paid_at ? 'odendi' : x.due_date < today ? 'gecikti' : x.due_date === today ? 'bugun' : 'bekliyor'; }
  function cip(x) {
    var d = durum(x);
    return d === 'odendi' ? '<span class="cip cip--tamam">Ödendi</span>' : d === 'gecikti' ? '<span class="cip cip--gec">Gecikti</span>' : d === 'bugun' ? '<span class="cip cip--bugun">Bugün</span>' : '<span class="cip">Bekliyor</span>';
  }
  function bul(id) { return items.find(function (x) { return String(x.id) === String(id); }); }

  /* ---- API ---- */
  function api(action, veri) {
    if (veri === undefined) return L.api('GET', CFG.api + '?action=' + action + '&month=' + encodeURIComponent(month));
    return L.api('POST', CFG.api + '?action=' + action, veri, { 'X-CSRF-Token': CFG.csrf });
  }
  function tedYukle() { return CFG.tedApi ? L.api('GET', CFG.tedApi).then(function (d) { return d.kalemler || []; }).catch(function () { return []; }) : Promise.resolve([]); }
  function yukle() {
    return Promise.all([api('load'), tedYukle()]).then(function (r) {
      var v = r[0]; v.items = (v.items || []).concat(v.installed ? r[1] : []);
      $('od-yuk').hidden = true;
      $('od-kurulum').hidden = !!v.installed; $('od-ana').hidden = !v.installed; $('od-ekle').disabled = !v.installed;
      if (!v.installed) return;
      today = v.today; items = v.items || []; ciz();
      if (acikId && bul(acikId) && document.querySelector('dialog.lp[open]')) detay(acikId); else if (acikId && !bul(acikId)) { L.panel.kapat(); acikId = null; }
    }).catch(function (e) { $('od-yuk').hidden = false; $('od-yuk').textContent = e.message; });
  }
  function islem(btn, fn, okMsg) {
    if (btn && btn.disabled) return Promise.resolve();
    if (btn) btn.disabled = true;
    return fn().then(function () { if (okMsg) L.bildir(okMsg); return yukle(); })
      .catch(function (e) { L.bildir(e.message, true); var h = document.querySelector('.lp .lp-hata'); if (h) h.textContent = e.message; })
      .then(function () { if (btn) btn.disabled = false; });
  }

  /* ---- suzme ---- */
  function temel() {
    var q = $('od-ara').value.trim().toLocaleLowerCase('tr'), tur = $('od-tur').value;
    return items.filter(function (x) { return (!tur || x.kind === tur) && (!q || (x.title + ' ' + x.party).toLocaleLowerCase('tr').indexOf(q) >= 0); });
  }
  function sekmeUygula(list, aydaMi) {
    return list.filter(function (x) {
      if (tab === 'gecikmis') return !x.paid_at && x.due_date < today;
      if (aydaMi && x.due_date.slice(0, 7) !== month) return false;
      if (tab === 'bekleyen') return !x.paid_at;
      if (tab === 'odenen') return !!x.paid_at;
      return true;
    });
  }

  /* ---- cizim ---- */
  function satir(x) {
    var d = durum(x), sinif = d === 'gecikti' ? ' ls--gec' : d === 'bugun' ? ' ls--bugun' : d === 'odendi' ? ' ls--soluk' : '';
    var alt = [x.party, x.frequency === 'installments' ? x.installment_no + '/' + x.installment_count + '. taksit' : x.frequency === 'monthly' ? 'Aylık' : ''].filter(Boolean).join(' · ');
    return '<li class="ls-satir' + sinif + '" tabindex="0" data-ac="' + x.id + '">' +
      '<span class="ls-k ls-tutar">' + esc(L.tarih(x.due_date)) + '</span>' +
      '<span class="ls-a"><span class="od-ad"><i class="od-nokta" style="background:' + renk(x.color) + '"></i><b title="' + esc(x.title) + '">' + esc(x.title) + '</b></span>' + (alt ? '<small>' + esc(alt) + '</small>' : '') + '</span>' +
      '<span class="ls-k ls-m-gizle">' + esc(TUR[x.kind] || x.kind) + '</span>' +
      '<span class="ls-k ls-k--sag ls-tutar">' + tutarTxt(x) + '</span>' +
      '<span class="ls-k">' + cip(x) + '</span>' +
      '<span class="ls-eylem">' + (x.ted ? '<a class="dg dg--kucuk" href="' + esc(x.url) + '">' + (x.paid_at || String(x.id).slice(0, 2) === 'tc' ? 'Aç' : 'Öde') + '</a>' : '<button type="button" class="dg dg--kucuk" data-od-odendi="' + x.id + '">' + (x.paid_at ? 'Geri al' : 'Ödendi') + '</button>') + '</span></li>';
  }
  function ozet(list) {
    var hafta = week(today), buAy = list.filter(function (x) { return x.due_date.slice(0, 7) === month; });
    var kalan = sum(buAy.filter(function (x) { return !x.paid_at; })), odenen = sum(buAy.filter(function (x) { return x.paid_at; }));
    var gec = sum(list.filter(function (x) { return !x.paid_at && x.due_date < today; }));
    var bug = sum(list.filter(function (x) { return !x.paid_at && x.due_date === today; }));
    var hf = sum(list.filter(function (x) { return !x.paid_at && x.due_date >= hafta.start && x.due_date <= hafta.end; }));
    function k(sinif, deger, ad, alt) { return '<div class="ls-kart' + sinif + '"><b>' + esc(deger) + '</b><span>' + esc(ad) + '</span>' + (alt ? '<span>' + esc(alt) + '</span>' : '') + '</div>'; }
    $('od-ozet').innerHTML =
      k('', sumTxt(sum(buAy)), ayAd(month) + ' toplam') +
      k('', sumTxt(kalan), 'Bekleyen (' + ayAd(month) + ')') +
      k(' ls-kart--tamam', sumTxt(odenen), 'Ödenen (' + ayAd(month) + ')') +
      k(gec.t || gec.bos ? ' ls-kart--gec' : '', sumTxt(gec), 'Gecikmiş') +
      k('', sumTxt(bug), 'Bugün ödenecek') +
      k('', sumTxt(hf), 'Bu hafta ödenecek');
  }
  function ciz() {
    var base = temel();
    ozet(base);
    $('od-ay-ad').textContent = ayAd(month); $('od-ay-sec').value = month;
    var list = sekmeUygula(base, true), top = sum(list);
    $('od-durum').textContent = list.length + ' ödeme · ' + sumTxt(top) + (tab === 'gecikmis' ? ' · tüm aylardaki geciken ödemeler' : '');
    $('od-liste-kok').hidden = gor !== 'liste'; $('od-takvim-kok').hidden = gor !== 'takvim';
    if (gor === 'liste') {
      $('od-liste').innerHTML = list.map(satir).join('');
      $('od-bos').hidden = list.length > 0;
    } else {
      $('od-bos').hidden = true; takvim(list);
    }
  }
  function takvim(list) {
    var gunler = cells(month);
    $('od-takvim').innerHTML = GUNLER.map(function (g) { return '<div class="od-hg">' + g + '</div>'; }).join('') + gunler.map(function (g) {
      var o = list.filter(function (x) { return x.due_date === g; }), bek = sum(o.filter(function (x) { return !x.paid_at; }));
      return '<div class="od-gun' + (g.slice(0, 7) !== month ? ' od-gun--dis' : '') + (g === today ? ' od-gun--bugun' : '') + (g === secGun ? ' od-gun--sec' : '') + '" data-gun="' + g + '">' +
        '<div class="od-gun-ust"><span class="od-gun-no">' + Number(g.slice(8)) + '</span><span class="od-gun-top">' + (o.length && (bek.t || bek.bos) ? esc(tl(bek.t)) + (bek.bos ? ' +?' : '') : '') + '</span></div>' +
        o.slice(0, 3).map(function (x) {
          var d = durum(x);
          return '<button type="button" class="od-chip' + (d === 'gecikti' ? ' od-chip--gec' : '') + (d === 'odendi' ? ' od-chip--odendi' : '') + '" style="border-left-color:' + renk(x.color) + '" data-od-ac="' + x.id + '" title="' + esc(x.title) + '"><span>' + esc(x.title) + '</span></button>';
        }).join('') + (o.length > 3 ? '<span class="od-gun-top">+' + (o.length - 3) + ' daha</span>' : '') +
        (o.length ? '<span class="od-say">' + o.length + '</span>' : '') + '</div>';
    }).join('');
    var sec = list.filter(function (x) { return x.due_date === secGun; });
    $('od-gun-baslik').textContent = L.tarih(secGun) + ' · ' + (sec.length ? sec.length + ' ödeme' : 'ödeme yok');
    $('od-gun').innerHTML = sec.map(satir).join('');
  }

  /* ---- detay paneli ---- */
  function planListe(x) {
    var list = items.filter(function (j) { return String(j.plan_id) === String(x.plan_id); }).sort(function (a, b) { return a.installment_no - b.installment_no; });
    var bek = list.filter(function (j) { return !j.paid_at; });
    var metin = x.frequency === 'monthly' ? 'Her ay tekrarlanır · süresiz' : x.frequency === 'installments' ? x.installment_no + '/' + x.installment_count + '. taksit · ' + bek.length + ' taksit kaldı' : 'Tek seferlik ödeme';
    var h = '<div class="lp-b"><h3>Plan</h3><p class="lp-metin">' + esc(metin) + '<br>' + (x.frequency === 'monthly' ? 'Oluşturulan dönemlerde kalan: ' : 'Kalan toplam: ') + esc(sumTxt(sum(bek))) + '</p>';
    if (x.frequency !== 'once') h += '<ul class="lp-liste od-plan">' + list.map(function (j) {
      return '<li class="' + (String(j.id) === String(x.id) ? 'od-bu' : '') + '"><span>' + j.installment_no + '. · ' + esc(L.tarih(j.due_date)) + (j.paid_at ? ' <small>ödendi</small>' : '') + '</span><span>' + (j.amount_kurus === null ? '<small>Tutar bekleniyor</small>' : esc(tl(j.amount_kurus))) + '</span></li>';
    }).join('') + '</ul>';
    return h + '</div>';
  }
  function detay(id) {
    var x = bul(id); if (!x) return;
    if (x.ted) { location.href = x.url; return; } // tedarikci kalemi: fatura/odeme Tedarikciler sayfasinda
    acikId = String(x.id);
    var son = items.find(function (j) { return String(j.plan_id) === String(x.plan_id) && Number(j.installment_no) === Number(x.installment_count); });
    var aktif = Number(x.active) === 1, kapali = x.paid_at ? ' disabled' : '';
    var html = L.panel.ust(x.title, esc(TUR[x.kind] || '') + (x.party ? ' · ' + esc(x.party) : '')) +
      '<div>' + cip(x) + '</div>' +
      '<dl class="lp-dl"><dt>Vade</dt><dd>' + esc(L.tarih(x.due_date)) + '</dd><dt>Tutar</dt><dd>' + tutarTxt(x) + '</dd>' +
      (x.paid_at ? '<dt>Ödendi</dt><dd>' + esc(L.tarih(x.paid_at, true)) + '</dd>' : '') +
      (x.notes ? '<dt>Not</dt><dd>' + esc(x.notes) + '</dd>' : '') + '</dl>' +
      '<p class="lp-hata" role="alert"></p>' +
      '<div class="lp-b"><h3>Bu ödeme</h3><form class="lp-form" data-od-form="edit"><div class="od-ikili">' +
      '<label>Tarih<input type="date" name="date" min="2000-01-01" max="2100-12-31" required value="' + esc(x.due_date) + '"' + kapali + '></label>' +
      '<label>Tutar (TL)<input type="number" name="amount" min="0.01" max="9999999999.99" step="0.01" placeholder="Tutar bekleniyor" value="' + (x.amount_kurus === null ? '' : (Number(x.amount_kurus) / 100).toFixed(2)) + '"' + kapali + '></label></div>' +
      (x.paid_at ? '<small>Düzenlemeden önce ödendi işaretini geri alın.</small>' : '') +
      '<div><button type="submit" class="dg"' + kapali + '>Tarih / tutarı kaydet</button></div></form></div>' +
      planListe(x) +
      '<div class="lp-b"><h3>Plan bilgileri</h3><form class="lp-form" data-od-form="appearance">' +
      '<label>Plan adı<input name="title" maxlength="160" required value="' + esc(x.title) + '"></label>' +
      '<label>Banka / firma<input name="party" maxlength="160" value="' + esc(x.party) + '"></label>' +
      '<label>Plan rengi<input type="color" name="color" value="' + renk(x.color) + '"></label>' +
      '<label>Not<textarea name="notes" maxlength="4000" rows="2">' + esc(x.notes) + '</textarea></label>' +
      '<small>Ad, renk ve not planın tüm ödemelerine uygulanır.</small><div><button type="submit" class="dg">Plan bilgilerini kaydet</button></div></form></div>' +
      '<div class="lp-b"><h3>Plan tarihleri</h3><form class="lp-form" data-od-form="schedule"' + (aktif ? '' : ' inert') + '><div class="od-ikili">' +
      '<label>İlk ödeme tarihi<input type="date" name="date" min="2000-01-01" max="2100-12-31" required value="' + esc(x.start_date || x.due_date) + '"></label>' +
      '<label>Tekrarlama<select name="frequency"><option value="once"' + (x.frequency === 'once' ? ' selected' : '') + '>Tek seferlik</option><option value="monthly"' + (x.frequency === 'monthly' ? ' selected' : '') + '>Her ay</option><option value="installments"' + (x.frequency === 'installments' ? ' selected' : '') + '>Taksitli</option></select></label>' +
      '<label data-od-say>Toplam taksit<input type="number" name="count" min="2" max="360" value="' + (x.installment_count || 12) + '"></label>' +
      '<label data-od-son>Son ödeme tarihi<input type="date" name="end_date" min="2000-01-01" max="2100-12-31" value="' + (x.frequency === 'once' ? '' : esc(son ? son.due_date : '')) + '"></label></div>' +
      '<small>Bekleyen ödeme tarihlerini günceller; ödenmiş kayıtlar ve mevcut taksit tutarları korunur.</small><div><button type="submit" class="dg">Plan tarihlerini güncelle</button></div></form></div>' +
      '<div class="lp-alt"><button type="button" class="dg" data-lp-kapat>Kapat</button>' +
      '<button type="button" class="dg dg--ana" data-lp-odendi>' + (x.paid_at ? 'Ödendi işaretini geri al' : 'Ödendi işaretle') + '</button>' +
      (aktif ? '<button type="button" class="dg od-tehlike" data-lp-sil>Planı sil / kapat</button>' : '') + '</div>';
    L.panel.ac(html, function (k) {
      var bayrak = k.querySelector('[data-lp-odendi]');
      bayrak.addEventListener('click', function () { odendiDegistir(x.id, bayrak); });
      var sil = k.querySelector('[data-lp-sil]');
      if (sil) sil.addEventListener('click', function () {
        if (!L.onayla('“' + x.title + '” planının tüm bekleyen ödemeleri kaldırılacak; ödenmiş kayıtlar korunacak. Devam edilsin mi?')) return;
        islem(sil, function () { return api('stop', { id: Number(x.plan_id) }).then(function () { L.panel.kapat(); acikId = null; }); }, 'Plan kapatıldı. Ödenmiş kayıtlar korundu.');
      });
      k.querySelector('[data-od-form=edit]').addEventListener('submit', function (e) {
        e.preventDefault(); var d = formVeri(e.target);
        islem(e.submitter, function () { return api('edit', { id: Number(x.id), date: d.date, amount: d.amount }); }, 'Bu ödeme güncellendi.');
      });
      k.querySelector('[data-od-form=appearance]').addEventListener('submit', function (e) {
        e.preventDefault(); var d = formVeri(e.target); d.id = Number(x.plan_id);
        islem(e.submitter, function () { return api('appearance', d); }, 'Plan bilgileri güncellendi.');
      });
      var sf = k.querySelector('[data-od-form=schedule]');
      zamanForm(sf);
      sf.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!L.onayla('Bu planın bekleyen ödeme tarihleri yeniden düzenlenecek. Ödenmiş kayıtlar korunacak. Devam edilsin mi?')) return;
        var d = formVeri(sf); d.id = Number(x.plan_id);
        islem(e.submitter, function () { return api('schedule', d); }, 'Planın ödeme tarihleri güncellendi.');
      });
    });
  }
  function formVeri(f) { var o = {}; new FormData(f).forEach(function (v, k) { o[k] = v; }); return o; }
  /* Tekrarlama / taksit sayisi / son tarih iliskisi (klasikle ayni) */
  function zamanForm(f) {
    var fr = f.elements.frequency, say = f.elements.count, son = f.elements.end_date, bas = f.elements.date;
    function gorun() {
      var m = fr.value;
      f.querySelector('[data-od-say]').hidden = m !== 'installments'; f.querySelector('[data-od-son]').hidden = m === 'once'; son.disabled = m === 'once';
    }
    function sonHesapla() { var n = Number(say.value); if (fr.value === 'installments' && bas.value && Number.isInteger(n) && n >= 2 && n <= 360) son.value = due(bas.value, n - 1); }
    fr.addEventListener('change', function () { gorun(); if (fr.value === 'installments') sonHesapla(); else son.value = ''; });
    say.addEventListener('change', sonHesapla); bas.addEventListener('change', sonHesapla);
    son.addEventListener('change', function () { if (fr.value === 'installments' && bas.value && son.value && son.value >= bas.value) say.value = monthsBetween(bas.value, son.value); });
    gorun();
  }
  function odendiDegistir(id, btn) {
    var x = bul(id); if (!x || mesgul[id] || x.ted) return;
    if (!x.paid_at && x.amount_kurus === null) { detay(id); L.bildir('Önce bu ödemenin tutarını girin.', true); return; }
    mesgul[id] = 1;
    islem(btn, function () { return api('paid', { id: Number(id), paid: !x.paid_at }); }).then(function () { delete mesgul[id]; });
  }

  /* ---- yeni odeme ---- */
  function yeni() {
    var html = L.panel.ust('Ödeme ekle', 'Yeni ödeme planı') +
      '<p class="lp-hata" role="alert"></p><form class="lp-form" id="od-yeni-form">' +
      '<label>Ödeme adı<input name="title" required maxlength="160" placeholder="Örn. Garanti kredi kartı"></label>' +
      '<div class="od-ikili"><label>Ödeme türü<select name="kind"><option value="card">Kredi kartı</option><option value="loan">Kredi</option><option value="supplier">Firma ödemesi</option><option value="other">Diğer</option></select></label>' +
      '<label>Banka / firma<input name="party" maxlength="160" placeholder="İsteğe bağlı"></label>' +
      '<label>Tutar (TL)<input name="amount" type="number" min="0.01" max="9999999999.99" step="0.01" placeholder="Belli değilse boş"></label>' +
      '<label>İlk ödeme tarihi<input name="date" type="date" min="2000-01-01" max="2100-12-31" required value="' + today + '"></label>' +
      '<label>Tekrarlama<select name="frequency"><option value="once">Tek seferlik</option><option value="monthly" selected>Her ay (bitiş isteğe bağlı)</option><option value="installments">Taksitli</option></select></label>' +
      '<label data-od-say>Taksit sayısı<input name="count" type="number" value="12" min="2" max="360"></label>' +
      '<label data-od-son>Son ödeme tarihi (isteğe bağlı)<input name="end_date" type="date" min="2000-01-01" max="2100-12-31"></label>' +
      '<label>Takvim rengi<input name="color" type="color" value="#1e3a8a"></label></div>' +
      '<small>Son tarih boşsa aylık ödeme süresiz sürer. Tutar her ödeme içindir; ayda o gün yoksa ayın son günü kullanılır.</small>' +
      '<label>Not<textarea name="notes" rows="2" maxlength="4000"></textarea></label>' +
      '<div class="lp-alt"><button type="button" class="dg" data-lp-kapat>Vazgeç</button><button type="submit" class="dg dg--ana">Ödemeyi kaydet</button></div></form>';
    acikId = null;
    L.panel.ac(html, function (k) {
      var f = k.querySelector('#od-yeni-form');
      zamanForm(f);
      f.elements.kind.addEventListener('change', function () {
        f.elements.frequency.value = f.elements.kind.value === 'card' ? 'monthly' : f.elements.kind.value === 'loan' ? 'installments' : 'once';
        f.elements.frequency.dispatchEvent(new Event('change'));
      });
      f.addEventListener('submit', function (e) {
        e.preventDefault(); var d = formVeri(f);
        islem(e.submitter, function () {
          return api('create', d).then(function () { month = d.date.slice(0, 7); secGun = d.date; L.panel.kapat(); });
        }, 'Ödeme planı kaydedildi.');
      });
    });
  }

  /* ---- olaylar ---- */
  function git(m) { if (m < '2000-01' || m > '2100-12') return; month = m; yukle(); }
  $('od-onceki').addEventListener('click', function () { git(monthShift(month, -1)); });
  $('od-sonraki').addEventListener('click', function () { git(monthShift(month, 1)); });
  $('od-bugun').addEventListener('click', function () { secGun = today; git(today.slice(0, 7)); });
  $('od-ay-sec').addEventListener('change', function (e) { if (e.target.value) git(e.target.value); });
  $('od-sekme').addEventListener('click', function (e) {
    var b = e.target.closest('[data-sekme]'); if (!b) return; tab = b.getAttribute('data-sekme');
    this.querySelectorAll('[data-sekme]').forEach(function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-selected', on ? 'true' : 'false'); });
    ciz();
  });
  $('od-gorunum').addEventListener('click', function (e) {
    var b = e.target.closest('[data-gor]'); if (!b) return; gor = b.getAttribute('data-gor');
    this.querySelectorAll('[data-gor]').forEach(function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-selected', on ? 'true' : 'false'); });
    ciz();
  });
  $('od-tur').addEventListener('change', ciz); $('od-ara').addEventListener('input', ciz);
  $('od-yenile').addEventListener('click', function () { islem(this, function () { return Promise.resolve(); }); });
  $('od-ekle').addEventListener('click', yeni);
  $('od-kur').addEventListener('click', function () { islem(this, function () { return api('install', {}); }, 'Ödeme takvimi kullanıma hazır.'); });
  function tikla(e) {
    var o = e.target.closest('[data-od-odendi]'); if (o) { odendiDegistir(o.getAttribute('data-od-odendi'), o); return; }
    var c = e.target.closest('[data-od-ac]'); if (c) { e.stopPropagation(); detay(c.getAttribute('data-od-ac')); }
  }
  $('od-liste').addEventListener('click', tikla); $('od-gun').addEventListener('click', tikla);
  $('od-takvim').addEventListener('click', function (e) {
    tikla(e); if (e.target.closest('[data-od-ac]')) return;
    var g = e.target.closest('[data-gun]'); if (g) { secGun = g.getAttribute('data-gun'); ciz(); }
  });
  L.satirAc($('od-liste'), detay); L.satirAc($('od-gun'), detay);
  setInterval(function () { if (localToday() !== today) yukle(); }, 60000);
  yukle();
})();
