<?php
/**
 * Yeni siparis / siparis duzenle (yeni tasarim; klasik gorunume gitmez).
 * Kayit klasik sipariş API'sine gider (modules/atolye/api/siparisler.php): ayni kurallar, gecmis, bildirim, urun uygulama.
 *  - Urun: ikas katalogu + Urun esleme (modules/atolye/api/ikas_urun.php). Secilince parcalar, folyolar, kategori, cikolata adedi urunden.
 *  - Folyolar siparis bazinda eklenip cikarilir (yeni sipariste folyo_listesi; duzenlemede siparis_folyo.php). Urunun genel eslemesi degismez.
 *  - Elle girilenler: cift isimleri, tarih, alici, notlar, oncelik, konsept rengi, etiket sablonu, gorseller.
 *  - Ana gorsel (migration 023): yuklenen gorsellerden biri secilirse ikas urun resmi yerine gosterilir (siparis_gorselleri.php eylem=ana).
 */
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';
require_once __DIR__ . '/app/urun_secim.php'; // ikas.php + folyo.php

$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$s = null;
if ($id > 0) {
  $st = $pdo->prepare('SELECT * FROM siparisler WHERE id = ?');
  $st->execute([$id]);
  $s = $st->fetch(PDO::FETCH_ASSOC) ?: null;
  if (!$s) { header('Location: ' . ky_app_url('siparisler.php')); exit; }
}

/* Secenek listeleri (yalniz okuma) */
$durumlar = array_map(static fn($r) => ['id' => (int)$r['id'], 'ad' => (string)$r['ad'], 'dus' => (int)$r['listeden_dus']],
  $pdo->query('SELECT id, ad, listeden_dus FROM durumlar ORDER BY sira, id')->fetchAll(PDO::FETCH_ASSOC));
$kisiler = array_map(static fn($r) => ['id' => (int)$r['id'], 'ad' => (string)($r['ad_soyad'] ?: $r['kullanici_adi'])],
  $pdo->query('SELECT id, ad_soyad, kullanici_adi FROM kullanicilar WHERE aktif = 1 ORDER BY ad_soyad')->fetchAll(PDO::FETCH_ASSOC));
$etiketler = array_map(static fn($r) => ['id' => (int)$r['id'], 'ad' => (string)($r['ad'] ?: $r['kod'])],
  $pdo->query('SELECT id, kod, ad FROM etiket_sablonlari WHERE aktif = 1 ORDER BY sira, id')->fetchAll(PDO::FETCH_ASSOC));
$metal = [];
try {
  $m = $pdo->prepare('SELECT deger FROM sistem_ayarlari WHERE anahtar = ?'); $m->execute(['metal_secenekler']);
  $j = json_decode((string)$m->fetchColumn(), true);
  if (is_array($j)) foreach ($j as $x) if (!empty($x['deger'])) $metal[] = ['deger' => (string)$x['deger'], 'etiket' => trim(preg_replace('/^[^\p{L}\p{N}]+/u', '', (string)($x['etiket'] ?? $x['deger'])))];
} catch (Throwable $e) {}
if (!$metal) $metal = [['deger' => 'gold', 'etiket' => 'Gold'], ['deger' => 'gumus', 'etiket' => 'Gümüş']];
$folyoTur = array_map(static fn($r) => ['id' => (int)$r['id'], 'ad' => (string)$r['ad']], folyo_turler($pdo));

/* Siradaki siparis no (klasikle ayni bicim: KY-yyAAgg-NNN); kayitta benzersizlik API'de denetlenir */
$onek = 'KY-' . date('ymd') . '-';
$enb = 0;
foreach (['siparisler', 'gonderilenler'] as $t) {
  try {
    $q = $pdo->prepare("SELECT siparis_no FROM $t WHERE siparis_no LIKE ?"); $q->execute([$onek . '%']);
    foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $no) $enb = max($enb, (int)substr((string)$no, strlen($onek)));
  } catch (Throwable $e) {}
}
$siradakiNo = $onek . str_pad((string)($enb + 1), 3, '0', STR_PAD_LEFT);

/* Duzenleme: mevcut siparis, urun, parcalar, folyolar */
$veri = null;
if ($s) {
  $adim = json_decode((string)$s['adimlar'], true); $adim = is_array($adim) ? $adim : [];
  $etiketAd = [];
  $sb = $pdo->prepare('SELECT asamalar FROM urun_sablonlari WHERE urun_tipi = ?'); $sb->execute([(string)$s['urun_tipi']]);
  $as = json_decode((string)$sb->fetchColumn(), true);
  if (is_array($as)) foreach ($as as $a) if (is_array($a) && isset($a['id'])) $etiketAd[(string)$a['id']] = trim((string)($a['label'] ?? $a['id']));
  $parca = [];
  foreach ($adim as $k => $v) $parca[] = ['id' => (string)$k, 'ad' => $etiketAd[(string)$k] ?? (string)$k, 'bitti' => $v === true || $v === 1 || $v === '1'];
  $folyo = array_map(static fn($k) => ['kid' => (int)$k['id'], 'tur_id' => (int)$k['tur_id'], 'ad' => (string)$k['tur'], 'adet' => (int)$k['adet'], 'durum' => (string)$k['durum']],
    folyo_siparis_kalemleri($pdo, (int)$s['id']));
  $veri = [
    'id' => (int)$s['id'], 'siparis_no' => (string)$s['siparis_no'], 'musteri_adi' => (string)$s['musteri_adi'], 'urun_tipi' => (string)$s['urun_tipi'],
    'detaylar' => (string)$s['detaylar'], 'etkinlik_tarihi' => (string)($s['etkinlik_tarihi'] ?? ''), 'notlar' => (string)$s['notlar'], 'uyari_notu' => (string)$s['uyari_notu'],
    'oncelik' => (string)($s['oncelik'] ?: 'normal'), 'durum_id' => (int)$s['durum_id'], 'atanan_kullanici_id' => $s['atanan_kullanici_id'] !== null ? (int)$s['atanan_kullanici_id'] : null,
    'alici_adi' => (string)$s['alici_adi'], 'telefon' => (string)($s['telefon'] ?: $s['alici_telefon']), 'adres' => (string)($s['adres'] ?: $s['alici_adres']),
    'web_siparis_no' => (string)$s['web_siparis_no'], 'metal_renk' => (string)$s['metal_renk'], 'etiket_sablon_id' => $s['etiket_sablon_id'] !== null ? (int)$s['etiket_sablon_id'] : null,
    'ikas_urun_id' => (string)($s['ikas_urun_id'] ?? ''), 'urun' => !empty($s['ikas_urun_id']) ? ky_urun_bilgi($pdo, (string)$s['ikas_urun_id']) : null,
    'parcalar' => $parca, 'folyolar' => $folyo,
  ];
}

$hazirlaniyor = 0;
foreach ($durumlar as $d) if ($hazirlaniyor === 0 && in_array(mb_strtolower($d['ad']), ['hazırlanıyor', 'hazirlaniyor'], true)) $hazirlaniyor = $d['id'];

$cfg = [
  'api' => ky_atolye_url('api/'), 'atolye' => ky_atolye_url(''), 'liste' => ky_app_url('siparisler.php'), 'esleme' => ky_app_url('ikas-urunler.php'),
  'yeni' => ky_app_url('siparis-yeni.php'), 'siradaki_no' => $siradakiNo, 'hazirlaniyor' => $hazirlaniyor,
  'durumlar' => $durumlar, 'kisiler' => $kisiler, 'etiketler' => $etiketler, 'metal' => $metal, 'folyo_tur' => $folyoTur, 'siparis' => $veri,
];
$v = static fn(string $f) => ky_e(ky_app_url('assets/ui/' . $f)) . '?v=' . (int)@filemtime(__DIR__ . '/assets/ui/' . $f);
ky_ui_baslat($s ? 'Siparişi düzenle' : 'Yeni sipariş', 'siparisler');
?>
  <link rel="stylesheet" href="<?= $v('siparis-yeni.css') ?>">
  <header class="ust">
    <div>
      <h1><?= $s ? 'Siparişi düzenle' : 'Yeni sipariş' ?></h1>
      <p><?= $s ? '<b>' . ky_e($s['siparis_no']) . '</b> · ' . ky_e($s['musteri_adi']) : 'Ürünü listeden seç; parçalar, folyolar ve kategori üründen gelir. İsimleri, tarihi ve notları sen yaz.' ?></p>
    </div>
    <span class="bosluk"></span>
    <a class="dg" href="<?= ky_e(ky_app_url('siparisler.php')) ?>"><?= ky_ui_ikon('siparis') ?>Siparişler</a>
  </header>

  <form class="sy" id="sy" novalidate>
    <div class="sy-ana">
      <section class="sy-kutu" aria-labelledby="sy-b1">
        <div class="sy-bas"><span class="sy-n">1</span><h2 id="sy-b1">Ürün</h2><small class="sy-ek" data-urun-durum></small></div>
        <div class="sy-ara" data-ara-kutu>
          <span class="sy-ara-ik"><?= ky_ui_ikon('ara') ?></span>
          <input type="search" id="sy-ara" placeholder="Ürün adı ya da SKU yaz… (örn. şakayık, KYH-CKS)" autocomplete="off" aria-label="Ürün ara" aria-controls="sy-sonuc">
          <div class="sy-sonuc" id="sy-sonuc" role="listbox" hidden></div>
        </div>
        <div class="sy-urun" data-urun hidden></div>
        <p class="sy-ipucu" data-elle-ac>Ürün listede yok mu? <button type="button" class="sy-link" data-elle>Ürün adını elle yaz</button></p>
        <label class="sy-alan" data-elle-kutu hidden>Ürün adı (elle)<input id="sy-urun-tipi" maxlength="50" placeholder="örn. Buket + Çikolata"><small>Parça ve folyo üründen gelmez; aşağıdan ekleyebilirsin.</small></label>

        <div class="sy-alt" data-parca-kutu hidden>
          <h3>Parçalar <small>üretimde yapılacak işler · bu siparişte istemediğini kaldır</small></h3>
          <div class="sy-cipler" data-parcalar></div>
        </div>
        <div class="sy-alt" data-folyo-kutu>
          <h3>Folyolar <small data-folyo-not>yalnız bu sipariş için · ürünün genel eşlemesi değişmez</small></h3>
          <div class="sy-folyolar" data-folyolar></div>
          <div class="sy-folyo-ekle">
            <select data-folyo-tur aria-label="Folyo türü"><option value="">Folyo ekle…</option></select>
            <input type="number" min="1" max="100" value="1" data-folyo-adet aria-label="Adet">
            <button type="button" class="dg dg--yumusak dg--kucuk" data-folyo-ekle><?= ky_ui_ikon('arti') ?>Ekle</button>
          </div>
        </div>
      </section>

      <section class="sy-kutu" aria-labelledby="sy-b2">
        <div class="sy-bas"><span class="sy-n">2</span><h2 id="sy-b2">Çift ve tarih</h2></div>
        <div class="sy-iki">
          <label class="sy-alan">Çift isimleri<input id="sy-cift" maxlength="100" placeholder="Ayşe & Mehmet" autocomplete="off" required><small>İki isim arasına &amp; koy. Folyo ve etiketlere bu yazılır.</small></label>
          <label class="sy-alan">Tarih<input id="sy-tarih" type="date"><small>Söz / nişan tarihi; teslim sırası buna göre.</small></label>
        </div>
      </section>

      <section class="sy-kutu" aria-labelledby="sy-b3">
        <div class="sy-bas"><span class="sy-n">3</span><h2 id="sy-b3">Teslimat</h2><small class="sy-ek">personel ekranında görünmez</small></div>
        <div class="sy-iki">
          <label class="sy-alan">Alıcı adı<input id="sy-alici" maxlength="255" autocomplete="off"></label>
          <label class="sy-alan">Telefon<input id="sy-tel" type="tel" maxlength="40" placeholder="05xx xxx xx xx" autocomplete="off"></label>
        </div>
        <label class="sy-alan">Adres<textarea id="sy-adres" rows="2"></textarea></label>
        <label class="sy-alan sy-yarim">Web sipariş no<input id="sy-web" maxlength="120" placeholder="varsa"></label>
      </section>

      <section class="sy-kutu" aria-labelledby="sy-b4">
        <div class="sy-bas"><span class="sy-n">4</span><h2 id="sy-b4">Notlar ve görseller</h2></div>
        <div class="sy-iki">
          <label class="sy-alan">Uyarı notu <small class="sy-amber">özel istek, değişiklik</small><textarea id="sy-uyari" rows="3" placeholder="Müşteri değişikliği, özel ölçü, farklı yazı…"></textarea></label>
          <label class="sy-alan">Sipariş notları<textarea id="sy-notlar" rows="3" placeholder="- Cam kutu gold olacak&#10;- Etiket kodu: 23"></textarea></label>
        </div>
        <div class="sy-gorsel">
          <div class="sy-birak" tabindex="0" data-birak><?= ky_ui_ikon('arti') ?><b>Görsel ekle</b><small>Bırak, seç ya da Ctrl+V ile yapıştır · JPG, PNG, WebP</small><input type="file" accept="image/jpeg,image/png,image/webp" multiple hidden data-dosya></div>
          <div class="sy-gorseller" data-gorseller></div>
          <p class="sy-ipucu" data-ana-not hidden>Ürün resmi yanlışsa bir görseli <b>Ana görsel</b> seç: listede, personel ekranında ve WhatsApp'ta ikas resminin yerine o görünür. ikas'tan yeniden çekim bu seçimi değiştirmez; seçim yoksa ikas resmi kullanılır.</p>
        </div>
      </section>
    </div>

    <aside class="sy-yan">
      <section class="sy-kutu sy-ozet">
        <h2>Sipariş</h2>
        <label class="sy-alan">Sipariş no<input id="sy-no" maxlength="30" required></label>
        <div class="sy-alan"><span>Konsept rengi</span><div class="sy-hap" data-metal role="radiogroup" aria-label="Konsept rengi"></div></div>
        <div class="sy-alan"><span>Öncelik</span><div class="sy-hap" data-oncelik role="radiogroup" aria-label="Öncelik"></div></div>
        <label class="sy-alan">Durum<select id="sy-durum"></select></label>
        <label class="sy-alan">Atanan<select id="sy-atanan"><option value="">Atanmadı</option></select></label>
        <label class="sy-alan">Etiket şablonu<select id="sy-etiket"><option value="">Varsayılan</option></select></label>
        <div class="sy-bilgi" data-bilgi></div>
        <p class="sy-hata" role="alert" data-hata></p>
        <div class="sy-kaydet">
          <a class="dg" href="<?= ky_e(ky_app_url('siparisler.php')) ?>">Vazgeç</a>
          <button type="submit" class="dg dg--ana" data-kaydet><?= ky_ui_ikon('tik') ?><?= $s ? 'Kaydet' : 'Siparişi kaydet' ?></button>
        </div>
      </section>
    </aside>
  </form>
  <div class="sy-tamam" data-tamam hidden></div>
  <script type="application/json" id="sy-veri"><?= json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
  <script src="<?= $v('siparis-yeni.js') ?>"></script>
<?php ky_ui_bitir('siparisler');
