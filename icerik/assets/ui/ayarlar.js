/* Ayarlar sayfasi: gruplar, arama, cerceve (modul ayar ekranlari), kucuk ayar kartlari (ayar-api.php). Adres: #grup veya #grup/oge */
(function () {
  var kok = document.getElementById('ay'); if (!kok) return;
  var API = kok.getAttribute('data-api'), CSRF = kok.getAttribute('data-csrf');
  var dugmeler = [].slice.call(kok.querySelectorAll('.ay-gruplar button')), gruplar = [].slice.call(kok.querySelectorAll('.ay-grup'));
  var ara = document.getElementById('ay-ara'), sonuc = kok.querySelector('.ay-sonuc');
  function e(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

  /* ---------- gruplar ve arama ---------- */
  function grupAc(g, ogeId) {
    if (!kok.querySelector('.ay-grup[data-grup="' + g + '"]')) g = gruplar[0].getAttribute('data-grup');
    ara.value = ''; sonuc.hidden = true;
    gruplar.forEach(function (s) { s.hidden = s.getAttribute('data-grup') !== g; s.querySelectorAll('.ay-oge').forEach(function (o) { o.hidden = false; }); });
    dugmeler.forEach(function (b) { var on = b.getAttribute('data-grup') === g; b.classList.toggle('on', on); if (on) b.setAttribute('aria-current', 'true'); else b.removeAttribute('aria-current'); });
    var o = ogeId && document.getElementById('o-' + ogeId);
    if (o) { var gb = o.querySelector('[data-gom]'); if (gb && o.querySelector('.ay-cerceve').hidden) gb.click(); setTimeout(function () { o.scrollIntoView({ block: 'start', behavior: 'smooth' }); }, 50); }
    else if (window.innerWidth < 900) kok.querySelector('.ay-icerik').scrollIntoView({ block: 'start' });
  }
  function hashten() { var h = decodeURIComponent(location.hash.slice(1)).split('/'); grupAc(h[0] || 'genel', h[1]); }
  dugmeler.forEach(function (b) { b.addEventListener('click', function () { var g = b.getAttribute('data-grup'); if (location.hash !== '#' + g) location.hash = g; else grupAc(g); }); });
  window.addEventListener('hashchange', hashten);
  function norm(s) { return s.toLocaleLowerCase('tr').normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/ı/g, 'i'); }
  ara.addEventListener('input', function () {
    var q = norm(ara.value.trim());
    if (!q) return hashten();
    var n = 0, sozler = q.split(/\s+/);
    dugmeler.forEach(function (b) { b.classList.remove('on'); });
    gruplar.forEach(function (s) {
      var var_ = 0;
      s.querySelectorAll('.ay-oge').forEach(function (o) { var t = norm(o.getAttribute('data-ara')), ok = sozler.every(function (w) { return t.indexOf(w) >= 0; }); o.hidden = !ok; if (ok) { var_++; n++; } });
      s.hidden = !var_;
    });
    sonuc.hidden = false; sonuc.textContent = n ? n + ' ayar bulundu' : 'Eşleşen ayar yok. Başka bir sözcük deneyin.';
  });

  /* ---------- cerceve: modul icindeki ayar ekranlari ---------- */
  kok.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-gom]'); if (!b) return;
    var c = b.closest('.ay-oge').querySelector('.ay-cerceve');
    if (!c.hidden) { c.hidden = true; c.innerHTML = ''; b.textContent = 'Aç'; return; }
    var f = document.createElement('iframe'); f.src = b.getAttribute('data-gom'); f.title = b.closest('.ay-oge').querySelector('h3').textContent; f.loading = 'lazy';
    var tikla = b.getAttribute('data-tikla');
    if (tikla) f.addEventListener('load', function () {
      var n = 0, t = setInterval(function () {
        n++; try { var x = f.contentDocument && f.contentDocument.querySelector(tikla); if (x) { x.click(); clearInterval(t); } } catch (er) { clearInterval(t); }
        if (n > 40) clearInterval(t);
      }, 250);
    });
    c.innerHTML = ''; c.appendChild(f); c.hidden = false; b.textContent = 'Kapat';
  });

  /* ---------- kucuk kartlar ---------- */
  function iste(yol, govde) {
    return fetch(API + '?api=' + yol, govde ? { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF }, body: JSON.stringify(govde) } : { credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok || !j.ok) throw new Error(j.hata || 'Kaydedilemedi.'); return j; }); });
  }
  function k(ad) { return kok.querySelector('[data-k="' + ad + '"]'); }
  function msj(el, t, kotu) { var p = el.querySelector('.ay-msj'); if (p) { p.textContent = t; p.className = 'ay-msj' + (kotu ? ' ay-kotu' : ' ay-iyi'); } }
  function kaydet(el, yol, govde, basari) {
    return iste(yol, govde).then(function (d) { ciz(d); msj(k(el), basari); }).catch(function (er) { msj(k(el), er.message, true); });
  }
  function ciz(d) {
    var x;
    if ((x = k('sistem'))) x.innerHTML = '<ul class="ay-liste">'
      + '<li>Ortam: <b>' + (d.sistem.gelistirme ? 'Geliştirme kopyası (VPS) — ikas\'a yazma, e-posta, Pinterest kapalı' : 'Canlı panel') + '</b></li>'
      + '<li>ikas sipariş okuma: <b>' + (d.sistem.ikas_okuma ? 'bağlı' : 'yapılandırılmadı') + '</b></li>'
      + '<li>Telegram ödeme bildirimi: <b>' + (d.bildirim.kurulu ? 'kurulu (VPS)' : 'kurulu değil') + '</b></li>'
      + '<li>PHP ' + e(d.sistem.php) + '</li></ul>'
      + '<p class="ay-not">Firma bilgileri (ünvan, adres) için henüz panelde ayrı bir ayar yok; gerekirse buraya eklenir.</p>';
    if ((x = k('ikas'))) {
      var s = d.ikas.son;
      x.innerHTML = '<ul class="ay-liste"><li>Okuma anahtarı: <b>' + (d.ikas.yapilandirildi ? 'tanımlı · ' + e(d.ikas.magaza) + '.myikas.com · Client ID ' + e(d.ikas.client_id) : 'tanımlı değil') + '</b></li>'
        + (s ? '<li>Son aktarım: <b>' + e(s.zaman) + '</b> ' + (s.ok ? '✓' : '<span class="ay-kotu">✗ hata</span>') + '</li>' : '') + '</ul>'
        + '<p class="ay-not">Okuma anahtarı sunucudaki yapılandırma dosyasındadır (güvenlik için panelden değişmez). Elle çekme ve önizleme: <a href="ikas.php">ikas siparişleri</a>.</p>'
        + '<div class="ay-satir"><label>Aktarım başlangıç tarihi<input type="date" name="tarih" value="' + e(d.ikas.baslangic) + '"></label><button type="button" class="dg dg--ana" data-kay="ikas">Kaydet</button></div>'
        + '<p class="ay-yardim">Boş bırakılırsa sınır yok. Bu tarihten eski ikas siparişleri aktarılmaz.</p><p class="ay-msj"></p>';
    }
    if ((x = k('hazir'))) x.innerHTML = '<label class="ay-tam">Her satıra bir metin (en çok 40 karakter)<textarea rows="6" name="liste">' + e(d.hazir_metin.join('\n')) + '</textarea></label>'
      + '<div class="ay-satir"><button type="button" class="dg dg--ana" data-kay="hazir">Kaydet</button></div><p class="ay-yardim">Etiket baskı ekranındaki “+ Metin” listesinden de hızlıca eklenebilir; ikisi aynı listedir.</p><p class="ay-msj"></p>';
    if ((x = k('kapasite'))) x.innerHTML = '<div class="ay-satir"><label>Bir etiket sayfasına sığan adet<input type="number" min="1" max="500" name="adet" value="' + e(d.kapasite) + '"></label><button type="button" class="dg dg--ana" data-kay="kapasite">Kaydet</button></div><p class="ay-yardim">Çikolata etiketi hesaplarında kullanılır (yeni hesaplamalarda geçerli).</p><p class="ay-msj"></p>';
    if ((x = k('odeme'))) {
      var o = d.odeme, sn = o.sinir;
      x.innerHTML = '<label class="ay-onay"><input type="checkbox" name="kontrol"' + (o.kontrol ? ' checked' : '') + '> Ödeme kontrolü penceresi açık <small>(kapalıyken pencere kendiliğinden açılmaz; üst bardaki uyarı ve liste kalır)</small></label>'
        + '<div class="ay-satir">'
        + '<label>Pencere tekrar (saat)<input type="number" name="tekrar_saat" min="' + sn.tekrar_saat[0] + '" max="' + sn.tekrar_saat[1] + '" value="' + o.tekrar_saat + '"></label>'
        + '<label>Kaç ertelemeden sonra uyarı<input type="number" name="ertele_uyari" min="' + sn.ertele_uyari[0] + '" max="' + sn.ertele_uyari[1] + '" value="' + o.ertele_uyari + '"></label>'
        + '<button type="button" class="dg dg--ana" data-kay="odeme">Kaydet</button></div>'
        + '<p class="ay-yardim">Pencere girişte, günün ilk açılışında ve bu süre geçince çıkar; her zaman kapatılabilir, kapatınca bu süre sonra yeniden hatırlatır. Erteleme sebebi isteğe bağlı, gün sınırı yok.</p>'
        + '<p class="ay-yardim">Tedarikçilerle cari / haftalık çalışıldığı için tedarikçi fatura vadeleri pencerede ve üst barda <b>sorulmaz</b>. Vadesini takip etmek istediğin tedarikçide Tedarikçiler › tedarikçi kartı › <i>Vadeli takip</i> kutusunu işaretle' + (o.vadeli ? ' (şu an ' + o.vadeli + ' tedarikçi)' : ' (şu an hiçbiri)') + '. Verilen çekler her zaman sorulur.</p><p class="ay-msj"></p>';
    }
    if ((x = k('telegram'))) {
      var b = d.bildirim;
      x.innerHTML = '<ul class="ay-liste"><li>Gönderen: <b>VPS\'teki görev, masaüstü panelin mevcut Telegram botu</b> (bot anahtarı bu sunucuda tutulmaz)</li>'
        + '<li>Son kontrol: <b>' + (b.son_cekim ? e(b.son_cekim) : 'henüz yok') + '</b> <small>(her 15 dakikada bir)</small></li></ul>'
        + '<div class="ay-satir"><label>Günlük özet saati<input type="time" name="saat" value="' + e(b.saat) + '"></label><button type="button" class="dg dg--ana" data-kay="telegram">Kaydet</button></div>'
        + '<p class="ay-yardim">Özet ve vadesi geçen ödemelerin sabah tekrarı bu saatten sonra bir kez gönderilir. Bildirim türünü kapatmak: masaüstü panel › Telegram › “Ödemeler”.</p><p class="ay-msj"></p>';
    }
  }
  kok.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-kay]'); if (!b) return;
    var t = b.getAttribute('data-kay'), x = k(t), v = function (n) { return x.querySelector('[name="' + n + '"]').value; };
    if (t === 'ikas') kaydet(t, 'ikas_baslangic', { tarih: v('tarih') }, 'Kaydedildi.');
    if (t === 'hazir') kaydet(t, 'hazir_metin', { liste: v('liste').split('\n') }, 'Liste kaydedildi.');
    if (t === 'kapasite') kaydet(t, 'kapasite', { adet: +v('adet') }, 'Kaydedildi.');
    if (t === 'odeme') kaydet(t, 'odeme_kural', { kontrol: !!(k('odeme').querySelector('[name=kontrol]') || {}).checked, tekrar_saat: +v('tekrar_saat'), ertele_uyari: +v('ertele_uyari') }, 'Kurallar kaydedildi.');
    if (t === 'telegram') kaydet(t, 'bildirim_saat', { saat: v('saat') }, 'Özet saati kaydedildi.');
  });
  /* ---------- ozel alan sablonlari (kategoriye gore; Yeni urun onerisi) ---------- */
  (function () {
    var x = k('oa'); if (!x || !window.KyOzelAlan) return;
    var D = null, ctl = null;
    function ozet(s) {
      return D.tanimlar.map(function (a) {
        var v = s[a.id]; if (!v) return '';
        if (v.o) { var ad = {}; a.secenekler.forEach(function (o) { ad[o.id] = o.ad; }); return a.ad + ': ' + v.o.map(function (i) { return ad[i] || '?'; }).join(', '); }
        return a.ad + ': ' + (v.v === 'true' ? 'Evet' : v.v === 'false' ? 'Hayır' : v.v);
      }).filter(Boolean).join(' · ');
    }
    function liste() {
      var ad = {}; D.kategoriler.forEach(function (c) { ad[c.id] = c.ad; });
      var ids = Object.keys(D.sablonlar);
      x.querySelector('.ay-oa-liste').innerHTML = ids.length ? '<b>Tanımlı şablonlar</b><ul class="ay-liste">' + ids.map(function (i) { return '<li><a href="#" data-oa-sec="' + e(i) + '">' + e(ad[i] || 'silinmiş kategori') + '</a>: ' + e(ozet(D.sablonlar[i])) + '</li>'; }).join('') + '</ul>' : '<p class="ay-yardim">Henüz şablon yok.</p>';
      var sel = x.querySelector('[name=oa_kat]'), v = sel.value;
      sel.innerHTML = '<option value="">— Kategori seç —</option>' + D.kategoriler.map(function (c) { return '<option value="' + e(c.id) + '">' + (D.sablonlar[c.id] ? '✓ ' : '') + e(c.ad) + '</option>'; }).join('');
      sel.value = v;
    }
    function sec() {
      var kat = x.querySelector('[name=oa_kat]').value, g = x.querySelector('.ay-oa-govde');
      g.hidden = !kat; if (!kat) return;
      ctl = KyOzelAlan.ciz(x.querySelector('.ay-oa-alanlar'), D.tanimlar, D.sablonlar[kat] || {}, {});
    }
    function kaydet(secim, basari) {
      var kat = x.querySelector('[name=oa_kat]').value; if (!kat) return;
      iste('oa_sablon', { kat: kat, secim: secim }).then(function (r) { D.sablonlar = r.sablonlar; liste(); if (!Object.keys(secim).length) sec(); msj(x, basari); }).catch(function (er) { msj(x, er.message, true); });
    }
    iste('oa_sablon').then(function (d) {
      D = d; if (Array.isArray(D.sablonlar)) D.sablonlar = {};
      if (d.hata) { x.innerHTML = '<p class="ay-kotu">ikas özel alanları okunamadı: ' + e(d.hata) + '</p>'; return; }
      x.innerHTML = '<p class="ay-yardim">Seçilen kategoride açılan yeni ürünlerde bu değerler <b>öneri</b> olarak gelir (ürün anlatımında açıkça yazan değer önce gelir). Alan ve seçenekler ikas\'tan okunur; ikas\'ta yeni alan/seçenek eklenince burada da görünür (en geç 10 dakika).</p>'
        + '<div class="ay-satir"><label>Kategori<select name="oa_kat"></select></label></div>'
        + '<div class="ay-oa-govde" hidden><div class="ay-oa-alanlar"></div><div class="ay-satir"><button type="button" class="dg dg--ana" data-oa="kaydet">Şablonu kaydet</button><button type="button" class="dg dg--sade" data-oa="temizle">Şablonu kaldır</button></div></div>'
        + '<p class="ay-msj"></p><div class="ay-oa-liste"></div>';
      liste();
      x.querySelector('[name=oa_kat]').onchange = sec;
      x.addEventListener('click', function (ev) {
        var a = ev.target.closest('[data-oa-sec]'); if (a) { ev.preventDefault(); x.querySelector('[name=oa_kat]').value = a.getAttribute('data-oa-sec'); sec(); return; }
        var b = ev.target.closest('[data-oa]'); if (!b) return;
        if (b.getAttribute('data-oa') === 'kaydet') kaydet(ctl.deger(), 'Şablon kaydedildi.');
        else if (confirm('Bu kategorinin özel alan şablonu kaldırılsın mı?')) kaydet({}, 'Şablon kaldırıldı.');
      });
    }).catch(function (er) { x.innerHTML = '<p class="ay-kotu">' + e(er.message) + '</p>'; });
  })();

  iste('durum').then(ciz).catch(function (er) { kok.querySelectorAll('.ay-k').forEach(function (x) { x.innerHTML = '<p class="ay-kotu">' + e(er.message) + '</p>'; }); });
  hashten();
})();
