<?php
/**
 * ikas siparis aktarimi (yalniz admin; ikas'a YAZMA yok): baglanti durumu, "Simdi cek", son siparisler,
 * eslesmeyen urunler + urun eslemesi, secenek adi -> alan eslemesi. Mantik: app/ikas.php, cron: bin/ikas-cek.php.
 */
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';
require __DIR__ . '/app/ikas.php';

$pdo = db();
$mesaj = (string)($_SESSION['ikas_mesaj'] ?? ''); unset($_SESSION['ikas_mesaj']);
$ALANLAR = ['metal_renk' => 'Folyo/metal rengi', 'gelin' => 'Gelin ismi', 'damat' => 'Damat ismi', 'tarih' => 'Etkinlik tarihi', 'etiket_var' => 'Etiket isteniyor mu (Evet/Hayır)',
            'etiket_kodu' => 'Etiket kodu (numara eşleşir)', 'detay' => 'Sipariş notlarına satır', 'cikolata_ekstra' => 'Ekstra çikolata (sayı etiket sayfasına eklenir)', 'uyari' => 'Uyarı notu', 'yok' => 'Yoksay'];

/** Belirtilen ikas siparislerini kayitli ham JSON'dan yeniden isler (ikas'a istek yok). */
function ikas_ham_yeniden(PDO $pdo, array $orderIds): bool {
  if (!$orderIds) return true;
  $in = implode(',', array_fill(0, count($orderIds), '?'));
  $st = $pdo->prepare("SELECT json FROM ikas_siparis_ham WHERE ikas_order_id IN ($in)");
  $st->execute(array_values($orderIds));
  $liste = [];
  foreach ($st->fetchAll() as $r) { $j = json_decode((string)$r['json'], true); if (is_array($j)) $liste[] = $j; }
  return !$liste || ikas_esitle_kilitli($pdo, $liste) !== null;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  if (!csrf_valid()) { http_response_code(403); exit('Oturum süresi doldu, sayfayı yenileyin.'); }
  $e = (string)($_POST['eylem'] ?? '');
  $m = '';
  try {
    if ($e === 'cek') {
      $r = ikas_calistir(['gun' => ((int)($_POST['gun'] ?? 0)) > 0 ? min(90, (int)$_POST['gun']) : null]);
      $m = ($r['ok'] ? 'Çekme tamam. ' : 'Çekme başarısız: ') . $r['mesaj'];
      if (!$r['ok'] && ($ip = ikas_hata_ipucu($r['mesaj'])) !== '') $m .= ' ' . $ip;
    } elseif ($e === 'onizle') {
      $r = ikas_calistir(['kuru' => true, 'gun' => ((int)($_POST['gun'] ?? 0)) > 0 ? min(90, (int)$_POST['gun']) : null]);
      $m = ($r['ok'] ? 'Önizleme (hiçbir şey kaydedilmedi): ' : 'Önizleme başarısız: ') . $r['mesaj'];
      if (!$r['ok'] && ($ip = ikas_hata_ipucu($r['mesaj'])) !== '') $m .= ' ' . $ip;
    } elseif ($e === 'baslangic') {
      $t = trim((string)($_POST['baslangic_tarihi'] ?? ''));
      if ($t !== '') {
        $d = DateTime::createFromFormat('!Y-m-d', $t);
        if (!$d || $d->format('Y-m-d') !== $t) throw new RuntimeException('Tarih geçersiz (YYYY-AA-GG).');
      }
      ikas_ayar_yaz('baslangic_tarihi', $t !== '' ? $t : null);
      $m = $t !== '' ? 'Başlangıç tarihi kaydedildi: ' . $t . '.' : 'Başlangıç tarihi temizlendi (sınır yok).';
    } elseif ($e === 'urun_esle') {
      $tip = in_array($_POST['tip'] ?? '', ['urun_id', 'sku', 'ad'], true) ? $_POST['tip'] : 'ad';
      $desen = trim(mb_substr((string)($_POST['desen'] ?? ''), 0, 200));
      $uretim = !empty($_POST['uretim']) ? 1 : 0;
      $sablon = (int)($_POST['sablon'] ?? 0);
      if ($desen === '') throw new RuntimeException('Desen boş.');
      if ($uretim && $sablon <= 0) throw new RuntimeException('Üretim gerektiren ürün için ürün şablonu seçin.');
      if ($sablon > 0) { $v = $pdo->prepare('SELECT 1 FROM urun_sablonlari WHERE id = ?'); $v->execute([$sablon]); if (!$v->fetchColumn()) throw new RuntimeException('Ürün şablonu yok.'); }
      $pdo->prepare('INSERT INTO ikas_urun_esleme (tip, desen, urun_sablon_id, uretim_gerekir, sira) VALUES (?,?,?,?,10)')->execute([$tip, $desen, $uretim ? $sablon : null, $uretim]);
      // bu eslemeden etkilenen, daha once eslesmemis satirlari kayitli ham veriden yeniden isle
      $ids = $pdo->query('SELECT DISTINCT ikas_order_id FROM ikas_siparis_satir WHERE eslesti = 0')->fetchAll(PDO::FETCH_COLUMN);
      $m = ikas_ham_yeniden($pdo, $ids) ? 'Eşleme kaydedildi, eşleşmeyen siparişler yeniden uygulandı.' : 'Eşleme kaydedildi. ' . IKAS_KILIT_MESAJ . '';
    } elseif ($e === 'urun_sil') {
      $pdo->prepare('DELETE FROM ikas_urun_esleme WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
      $m = 'Eşleme silindi.';
    } elseif ($e === 'kural_kaydet') {
      $anahtar = implode(', ', ikas_liste_ayir(mb_substr((string)($_POST['anahtar'] ?? ''), 0, 255)));
      $parcalar = implode(', ', ikas_liste_ayir(mb_substr((string)($_POST['parcalar'] ?? ''), 0, 255)));
      if ($anahtar === '' || $parcalar === '') throw new RuntimeException('Anahtar kelime ve parça boş olamaz.');
      $id = (int)($_POST['id'] ?? 0);
      if ($id > 0) $pdo->prepare('UPDATE ikas_parca_kural SET anahtar = ?, parcalar = ? WHERE id = ?')->execute([$anahtar, $parcalar, $id]);
      else $pdo->prepare('INSERT INTO ikas_parca_kural (anahtar, parcalar, sira) VALUES (?,?,(SELECT COALESCE(MAX(s),0) + 10 FROM (SELECT sira AS s FROM ikas_parca_kural) t))')->execute([$anahtar, $parcalar]);
      $m = 'Parça kuralı kaydedildi (yeni çekmelerde geçerli; mevcut siparişler için "yeniden uygula").';
    } elseif ($e === 'kural_sil') {
      $pdo->prepare('DELETE FROM ikas_parca_kural WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
      $m = 'Parça kuralı silindi.';
    } elseif ($e === 'parca_son') {
      ikas_ayar_yaz('parca_son', trim(mb_substr((string)($_POST['parca_son'] ?? ''), 0, 60)));
      $m = 'Sondaki parça kaydedildi.';
    } elseif ($e === 'kural_uygula') {
      // yalniz ham ikas verisinden; elle degisen alanlara ve ustlenilmis/tamamlanmis parcali siparislere dokunmaz (ikas_siparis_isle)
      $ids = $pdo->query('SELECT DISTINCT ikas_order_id FROM ikas_siparis_satir WHERE uretim_gerekir = 1 AND iptal = 0')->fetchAll(PDO::FETCH_COLUMN);
      $in = $ids ? implode(',', array_fill(0, count($ids), '?')) : "''";
      $st = $pdo->prepare("SELECT json FROM ikas_siparis_ham WHERE ikas_order_id IN ($in)");
      $st->execute(array_values($ids));
      $liste = [];
      foreach ($st->fetchAll() as $r) { $j = json_decode((string)$r['json'], true); if (is_array($j)) $liste[] = $j; }
      $r = $liste ? ikas_esitle_kilitli($pdo, $liste) : ['sayac' => ikas_sayac_bos(), 'hata' => 0, 'siparis' => 0, 'ilk_hata' => ''];
      if ($r === null) throw new RuntimeException(IKAS_KILIT_MESAJ);
      $m = 'Kurallar uygulandı: ' . $r['siparis'] . ' ham sipariş tarandı, ' . $r['sayac']['guncel'] . ' sipariş güncellendi, ' . $r['sayac']['ayni'] . ' değişmedi, ' . $r['sayac']['eslesmedi'] . ' eşleşmeyen kaldı'
         . (count($ids) > $r['siparis'] ? ' (' . (count($ids) - $r['siparis']) . ' siparişin ham verisi yok, atlandı)' : '') . ($r['hata'] ? ' — ' . $r['hata'] . ' HATA: ' . $r['ilk_hata'] : '') . '.';
    } elseif ($e === 'alan_kaydet') {
      $ad = trim(mb_substr((string)($_POST['secenek_adi'] ?? ''), 0, 120));
      $alan = (string)($_POST['alan'] ?? '');
      if ($ad === '' || !isset($ALANLAR[$alan])) throw new RuntimeException('Seçenek adı ya da alan geçersiz.');
      $et = trim(mb_substr((string)($_POST['etiket'] ?? ''), 0, 80));
      $pdo->prepare('INSERT INTO ikas_alan_esleme (secenek_adi, alan, etiket) VALUES (?,?,?) ON DUPLICATE KEY UPDATE alan = VALUES(alan), etiket = VALUES(etiket)')->execute([$ad, $alan, $et !== '' ? $et : null]);
      $m = 'Seçenek eşlemesi kaydedildi (sonraki çekmelerde geçerli).';
    } elseif ($e === 'alan_sil') {
      $pdo->prepare('DELETE FROM ikas_alan_esleme WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
      $m = 'Seçenek eşlemesi silindi.';
    }
  } catch (Throwable $x) { $m = 'Hata: ' . $x->getMessage(); }
  $_SESSION['ikas_mesaj'] = $m;
  header('Location: ' . ky_app_url('ikas.php')); exit;
}

$son = json_decode((string)ikas_ayar('son_sonuc', ''), true);
$sonMs = (int)ikas_ayar('son_basarili_ms', '0');
$baslangic = (string)ikas_ayar('baslangic_tarihi', '');
$tokenBitis = (int)ikas_ayar('token_bitis', '0');
$tanimli = ikas_yapilandirildi();
$eslesmeyen = $pdo->query("SELECT urun_id, urun_sku, urun_ad, COUNT(*) adet, MAX(ikas_guncelleme) son FROM ikas_siparis_satir WHERE eslesti = 0 AND iptal = 0 GROUP BY urun_id, urun_sku, urun_ad ORDER BY son DESC LIMIT 50")->fetchAll();
$sablonlar = $pdo->query('SELECT id, urun_tipi FROM urun_sablonlari WHERE aktif = 1 ORDER BY sira, id')->fetchAll();
$urunEsleme = $pdo->query('SELECT e.*, s.urun_tipi FROM ikas_urun_esleme e LEFT JOIN urun_sablonlari s ON s.id = e.urun_sablon_id ORDER BY e.sira, e.id')->fetchAll();
$alanEsleme = $pdo->query('SELECT * FROM ikas_alan_esleme ORDER BY id')->fetchAll();
$kurallar = ikas_parca_kurallari($pdo);
$parcaSon = (string)ikas_ayar('parca_son', 'Ambalaj');
$siparisler = $pdo->query("SELECT x.ikas_order_id, x.siparis_no_ikas, x.urun_ad, x.eslesti, x.uretim_gerekir, x.iptal, x.ikas_guncelleme, x.son_cekim,
    s.id sid, s.siparis_no, s.musteri_adi, s.alici_adi, s.etkinlik_tarihi, d.ad durum
  FROM ikas_siparis_satir x LEFT JOIN siparisler s ON s.id = x.siparis_id LEFT JOIN durumlar d ON d.id = s.durum_id
  ORDER BY CAST(x.siparis_no_ikas AS UNSIGNED) DESC, x.id ASC LIMIT 30")->fetchAll(); // kontrol icin: en son gelen ikas siparisi ustte (son_cekim her cekimde yenilenir, sira icin kullanilmaz); ayni siparisin satirlari kendi sirasinda
$app = static fn(string $p) => ky_e(ky_app_url($p));

ky_ui_baslat('ikas siparişleri', 'urun', ['alt_aktif' => 'ikas-siparis']);
?>
  <style>
    .ik-kutu { background: var(--yuzey); border: 1px solid var(--cizgi); border-radius: var(--k); padding: var(--b5); margin-bottom: var(--b5); min-width: 0; }
    .ik-kutu h2 { font-size: var(--fs-lg); margin-bottom: var(--b2); }
    .ik-kutu p, .ik-not { color: var(--yazi-2); font-size: var(--fs-sm); margin-bottom: var(--b3); }
    .ik-kutu label { display: block; font-size: var(--fs-sm); font-weight: 600; margin: var(--b2) 0 4px; }
    .ik-kutu input[type=text], .ik-kutu input[type=number], .ik-kutu select { width: 100%; min-height: 44px; border: 1px solid var(--cizgi-2); border-radius: var(--k-sm); padding: 0 12px; font: inherit; background: var(--yuzey); }
    .ik-izgara { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: var(--b3); }
    .ik-satir { display: flex; flex-wrap: wrap; gap: var(--b2) var(--b4); align-items: center; padding: 10px 0; border-top: 1px solid var(--cizgi); font-size: var(--fs-sm); }
    .ik-satir b { flex: 1 1 200px; }
    .ik-satir span { color: var(--soluk); }
    .ik-satir form { margin: 0; }
    .ik-form { border-top: 1px solid var(--cizgi); padding: var(--b3) 0; }
    .ik-msj { background: var(--yarin-50); color: var(--yarin); border-radius: var(--k-sm); padding: 10px 14px; margin-bottom: var(--b4); }
    .ik-uyari { background: var(--bugun-50); color: var(--bugun); border-radius: var(--k-sm); padding: 10px 14px; margin-bottom: var(--b4); font-weight: 600; }
    .ik-onay { display: flex; align-items: center; gap: 8px; font-weight: 600; margin: var(--b2) 0; }
    .ik-onay input { width: 20px; height: 20px; }
    /* Duzen: genis ekranda iki sutun (solda gunluk is: baglanti, eslesmeyen, son siparisler; sagda kurallar/eslemeler) */
    .ik-duzen { display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr); gap: var(--b5); align-items: start; }
    .ik-duzen > div { min-width: 0; }
    .ik-satir b { min-width: 0; overflow-wrap: anywhere; }
    @media (max-width: 1200px) { .ik-duzen { grid-template-columns: minmax(0, 1fr); } }
  </style>
  <header class="ust"><div><h1>ikas siparişleri</h1><p>ikas'taki siparişler otomatik sipariş listesine düşer (yalnız okuma; ikas'a yazılmaz). Her sipariş satırı ayrı bir sipariş olur.</p></div><span class="bosluk"></span><a class="dg dg--ana" href="<?= $app('ikas-urunler.php') ?>">Ürün eşleme</a></header>

  <section class="kpi kpi--4" aria-label="ikas özeti">
    <div class="kpi-k<?= $tanimli ? ' kpi-k--tamam' : ' kpi-k--uyari' ?>"><span class="kpi-ust"><?= ky_ui_ikon('magaza', 'i-sm') ?>Bağlantı</span><b><?= $tanimli ? 'Bağlı' : 'Kapalı' ?></b><small><?= $tanimli ? ky_e(IKAS_STORE) . '.myikas.com · yalnız okuma' : 'config.php ayarı eksik' ?></small></div>
    <div class="kpi-k<?= is_array($son) && empty($son['ok']) ? ' kpi-k--uyari' : '' ?>"><span class="kpi-ust"><?= ky_ui_ikon('saat', 'i-sm') ?>Son çekim</span><b><?= $sonMs ? ky_e(date('H:i', intdiv($sonMs, 1000))) : '—' ?></b><small><?= $sonMs ? ky_e(date('d.m.Y', intdiv($sonMs, 1000))) : 'henüz yok' ?><?= is_array($son) ? ' · ' . (!empty($son['ok']) ? 'tamam' : 'hata') : '' ?></small></div>
    <a class="kpi-k<?= $eslesmeyen ? ' kpi-k--uyari' : '' ?>" href="<?= $eslesmeyen ? '#eslesmeyen' : $app('ikas-urunler.php') ?>"><span class="kpi-ust"><?= ky_ui_ikon('uyari', 'i-sm') ?>Eşleşmeyen ürün</span><b><?= count($eslesmeyen) ?></b><small><?= $eslesmeyen ? 'parçası çıkmadı, eşleyin' : 'hepsi eşleşti' ?></small></a>
    <div class="kpi-k"><span class="kpi-ust"><?= ky_ui_ikon('katman', 'i-sm') ?>Kurallar</span><b><?= count($kurallar) ?></b><small>parça kuralı · <?= count($alanEsleme) ?> seçenek eşlemesi</small></div>
  </section>

<?php if ($mesaj !== ''): ?><div class="ik-msj" role="status"><?= ky_e($mesaj) ?></div><?php endif; ?>
<?php if ($eslesmeyen): ?><div class="ik-uyari">Eşleşmeyen ürün var (<?= count($eslesmeyen) ?>): bu siparişler listeye düştü ama ürün şablonu/aşamaları yok. Aşağıdan eşleyin.</div><?php endif; ?>

  <div class="ik-duzen">
  <div>
  <section class="ik-kutu">
    <h2>Bağlantı</h2>
    <p>
      Durum: <b><?= $tanimli ? 'Yapılandırıldı (' . ky_e(IKAS_STORE) . '.myikas.com)' : 'Yapılandırılmadı' ?></b><?php if (!$tanimli): ?> — <code>app/config.php</code> içinde IKAS_STORE, IKAS_CLIENT_ID, IKAS_CLIENT_SECRET tanımlanmalı.<?php endif; ?><br>
      Erişim anahtarı: <?= $tokenBitis > time() ? 'geçerli (' . ky_e(date('d.m.Y H:i', $tokenBitis)) . ' tarihine kadar)' : 'yok / süresi dolmuş (çekmede otomatik yenilenir)' ?><br>
      Son başarılı çekme: <?= $sonMs ? ky_e(date('d.m.Y H:i', intdiv($sonMs, 1000))) : 'henüz yok' ?><br>
      Son sonuç: <?php if (is_array($son)): ?><b><?= !empty($son['ok']) ? 'Tamam' : 'Hata' ?></b> (<?= ky_e($son['zaman'] ?? '') ?>) — <?= ky_e(trim(($son['mesaj'] ?? '') . ' ' . ikas_hata_ipucu((string)($son['mesaj'] ?? '')))) ?><?php else: ?>henüz çalışmadı<?php endif; ?>
    </p>
    <form method="post" class="ik-izgara" style="align-items:end">
      <?= csrf_field() ?><input type="hidden" name="eylem" value="cek">
      <div><label for="gun">Son kaç gün (boş = son eşitlemeden beri)</label><input id="gun" type="number" name="gun" min="1" max="90" placeholder="örn. 7"></div>
      <div style="display:flex;gap:var(--b2);flex-wrap:wrap">
        <button class="dg dg--ana" type="submit" name="eylem" value="cek"<?= $tanimli ? '' : ' disabled' ?>>Şimdi çek</button>
        <button class="dg dg--yumusak" type="submit" name="eylem" value="onizle"<?= $tanimli ? '' : ' disabled' ?>>Önizle (kaydetmeden)</button>
      </div>
    </form>
    <p class="ik-not" style="margin-top:var(--b3)">Yalnız ikas'ta "gönderilmemiş" (UNFULFILLED) satırlar sipariş olur; gönderilmiş, iptal/iade edilmiş ve başlangıç tarihinden eski satırlar atlanır. "Önizle" ikas'tan okur ama hiçbir şey kaydetmez; kaç satırın açılacağını/atlanacağını gösterir.</p>
    <form method="post" class="ik-izgara" style="align-items:end">
      <?= csrf_field() ?><input type="hidden" name="eylem" value="baslangic">
      <div><label for="bt">Başlangıç tarihi (boş = sınır yok)</label><input id="bt" type="date" name="baslangic_tarihi" value="<?= ky_e($baslangic) ?>" style="width:100%;min-height:44px;border:1px solid var(--cizgi-2);border-radius:var(--k-sm);padding:0 12px;font:inherit"></div>
      <div><button class="dg dg--yumusak" type="submit">Kaydet</button></div>
    </form>
    <p class="ik-not">Bu tarihten önceki ikas siparişleri sisteme alınmaz. İlk çekimden önce ayarlayın.</p>
    <p class="ik-not" style="margin-top:var(--b3)">Otomatik: sunucuda 5 dakikada bir <code>php bin/ikas-cek.php</code> (cron). Ham ikas verisi 180 gün sonra silinir.</p>
  </section>

<?php if ($eslesmeyen): ?>
  <section class="ik-kutu" id="eslesmeyen">
    <h2>Eşleşmeyen ürünler</h2>
    <p>Bu ürünlerden parça çıkmadı. Parçalarını, folyolarını ve çikolata adedini <a href="<?= $app('ikas-urunler.php') ?>">Ürün eşleme</a> ekranında girin
      (ya da "üretim gerekmez" işaretleyin); sonraki çekimde siparişe uygulanır. Ürün şablonu eşlemesi artık kullanılmıyor (eski siparişler etkilenmez).</p>
<?php foreach ($eslesmeyen as $u): ?>
    <div class="ik-satir">
      <b><?= ky_e($u['urun_ad'] ?: '(adsız ürün)') ?></b> <span class="ik-not"><?= (int)$u['adet'] ?> satır · SKU: <?= ky_e($u['urun_sku'] ?: '—') ?></span>
      <a class="dg dg--yumusak dg--kucuk" href="<?= $app('ikas-urunler.php?f=tum&q=' . rawurlencode((string)($u['urun_sku'] !== '' ? $u['urun_sku'] : $u['urun_ad']))) ?>">Ürün eşlemede aç</a>
    </div>
<?php endforeach; ?>
  </section>
<?php endif; ?>

  <section class="ik-kutu">
    <h2>Son çekilen siparişler</h2>
<?php if (!$siparisler): ?><p>Henüz sipariş çekilmedi.</p><?php endif; ?>
<?php foreach ($siparisler as $s): ?>
    <div class="ik-satir">
      <b>ikas <?= ky_e($s['siparis_no_ikas']) ?> · <?= ky_e($s['urun_ad']) ?></b>
<?php if ($s['sid']): ?><span><?= ky_e($s['siparis_no']) ?> · <?= ky_e($s['musteri_adi']) ?><?= trim((string)$s['alici_adi']) !== '' ? ' · Alıcı: ' . ky_e($s['alici_adi']) : '' ?><?= $s['etkinlik_tarihi'] ? ' · ' . ky_e(date('d.m.Y', strtotime($s['etkinlik_tarihi']))) : '' ?> · <?= ky_e($s['durum']) ?></span>
<?php else: ?><span><?= $s['iptal'] ? 'iptal (sipariş açılmadı)' : (!(int)$s['uretim_gerekir'] ? 'üretim gerekmez' : 'sipariş yok') ?></span><?php endif; ?>
<?php if (!(int)$s['eslesti']): ?><span class="cip cip--bugun">eşleşmedi</span><?php endif; ?>
<?php if ($s['iptal']): ?><span class="cip cip--gec">iptal</span><?php endif; ?>
    </div>
<?php endforeach; ?>
  </section>

  </div>
  <div>
  <section class="ik-kutu">
    <h2>Parça kuralları (ürün adından)</h2>
    <p>Açık ürün eşlemesi yoksa ürünün <b>adındaki</b> anahtar kelimelerden parça listesi çıkarılır. Kelime başında eşleşir ve büyük/küçük harf, Türkçe karakter, kesme işareti önemsizdir (“gül” → “gülü”, “annegülü” içinde değil; “anne gülü” varken “gül” ayrıca saymaz). Parçalar bu tablodaki sırayla dizilir, aynı parça bir kez olur. Hiç kural tutmazsa ürün “eşleşmedi” kalır. “Ekstra Çikolata”, “Sunumluk Modeli” gibi seçenekler parça eklemez, yalnız notta görünür.</p>
<?php foreach ($kurallar as $k): ?>
    <form method="post" class="ik-form">
      <?= csrf_field() ?><input type="hidden" name="eylem" value="kural_kaydet"><input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
      <div class="ik-izgara">
        <div><label for="ka<?= (int)$k['id'] ?>">Anahtar kelimeler (virgülle)</label><input id="ka<?= (int)$k['id'] ?>" type="text" name="anahtar" required maxlength="255" value="<?= ky_e($k['anahtar']) ?>"></div>
        <div><label for="kp<?= (int)$k['id'] ?>">Parçalar (virgülle, sıra korunur)</label><input id="kp<?= (int)$k['id'] ?>" type="text" name="parcalar" required maxlength="255" value="<?= ky_e($k['parcalar']) ?>"></div>
      </div>
      <div style="display:flex;gap:var(--b2);margin-top:var(--b2)">
        <button class="dg dg--yumusak dg--kucuk" type="submit">Kaydet</button>
        <button class="dg dg--sade dg--kucuk" type="submit" name="eylem" value="kural_sil" formnovalidate onclick="return confirm('Bu kural silinsin mi?')">Sil</button>
      </div>
    </form>
<?php endforeach; ?>
    <form method="post" class="ik-form">
      <?= csrf_field() ?><input type="hidden" name="eylem" value="kural_kaydet">
      <div class="ik-izgara">
        <div><label for="kya">Yeni kural: anahtar kelimeler</label><input id="kya" type="text" name="anahtar" required maxlength="255" placeholder="örn. mum, fener"></div>
        <div><label for="kyp">Parçalar</label><input id="kyp" type="text" name="parcalar" required maxlength="255" placeholder="örn. Mum"></div>
      </div>
      <button class="dg dg--yumusak dg--kucuk" type="submit" style="margin-top:var(--b2)">Kural ekle</button>
    </form>
    <form method="post" class="ik-form">
      <?= csrf_field() ?><input type="hidden" name="eylem" value="parca_son">
      <div class="ik-izgara" style="align-items:end">
        <div><label for="ps">Her üretim siparişinin sonuna eklenen parça (boş = ekleme)</label><input id="ps" type="text" name="parca_son" maxlength="60" value="<?= ky_e($parcaSon) ?>"></div>
        <div><button class="dg dg--yumusak dg--kucuk" type="submit">Kaydet</button></div>
      </div>
    </form>
    <form method="post" class="ik-form">
      <?= csrf_field() ?><input type="hidden" name="eylem" value="kural_uygula">
      <p class="ik-not">Kayıtlı ham ikas verisinden yeniden hesaplar (ikas’a istek yok). Elle değiştirilmiş alanlara ve parçası üstlenilmiş / tamamlanmış siparişlere dokunmaz; yalnız henüz işlem görmemiş siparişlerin parça listesi yenilenir.</p>
      <button class="dg dg--ana dg--kucuk" type="submit" onclick="return confirm('Kurallar mevcut siparişlere yeniden uygulansın mı?')">Kuralları mevcut siparişlere yeniden uygula</button>
    </form>
  </section>

  <section class="ik-kutu">
    <h2>Ürün eşlemeleri</h2>
    <p>Sırayla bakılır, ilk eşleşen kazanır.</p>
<?php foreach ($urunEsleme as $r): ?>
    <div class="ik-satir">
      <b><?= ['urun_id' => 'Ürün kimliği', 'sku' => 'SKU', 'ad' => 'Ad içerir'][$r['tip']] ?>: <?= ky_e($r['desen']) ?></b>
      <span><?= (int)$r['uretim_gerekir'] ? '→ ' . ky_e($r['urun_tipi'] ?? '(şablon yok)') : 'üretim gerekmez' ?></span>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="eylem" value="urun_sil"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="dg dg--sade dg--kucuk" type="submit">Sil</button></form>
    </div>
<?php endforeach; ?>
<?php if (!$urunEsleme): ?><p>Henüz eşleme yok.</p><?php endif; ?>
  </section>

  <section class="ik-kutu">
    <h2>Seçenek → alan eşlemesi</h2>
    <p>ikas'ta ürün seçeneğinin adı (örn. "Gelin İsmi") hangi sipariş alanına yazılsın. Eşlenmeyen seçenekler "Ad: değer" olarak sipariş notlarına eklenir. Büyük/küçük harf ve Türkçe karakter farkı önemsizdir.</p>
<?php foreach ($alanEsleme as $r): ?>
    <div class="ik-satir">
      <b><?= ky_e($r['secenek_adi']) ?></b>
      <span>→ <?= ky_e($ALANLAR[$r['alan']] ?? $r['alan']) ?><?= $r['etiket'] ? ' (“' . ky_e($r['etiket']) . '”)' : '' ?></span>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="eylem" value="alan_sil"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="dg dg--sade dg--kucuk" type="submit">Sil</button></form>
    </div>
<?php endforeach; ?>
    <form method="post" class="ik-form">
      <?= csrf_field() ?><input type="hidden" name="eylem" value="alan_kaydet">
      <div class="ik-izgara">
        <div><label for="sa">Seçenek adı (ikas)</label><input id="sa" type="text" name="secenek_adi" required maxlength="120"></div>
        <div><label for="al">Alan</label><select id="al" name="alan"><?php foreach ($ALANLAR as $k => $ad): ?><option value="<?= ky_e($k) ?>"><?= ky_e($ad) ?></option><?php endforeach; ?></select></div>
        <div><label for="et">Not satırı etiketi (isteğe bağlı)</label><input id="et" type="text" name="etiket" maxlength="80"></div>
      </div>
      <button class="dg dg--yumusak dg--kucuk" type="submit" style="margin-top:var(--b3)">Ekle / güncelle</button>
    </form>
  </section>
  </div>
  </div>
<?php ky_ui_bitir('urun'); ?>
