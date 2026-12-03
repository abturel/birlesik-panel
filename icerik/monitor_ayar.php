<?php
/**
 * Atolye monitoru ayarlari (yalniz admin): monitor cihazi icin salt-okunur anahtar uret/iptal et,
 * parca etiketi -> sutun eslemesi. Duyurular: modules/atolye/duyurular_yonet.php (mevcut yonetim ekrani).
 * Anahtar yalniz uretildigi anda gosterilir; veritabaninda SHA-256 ozeti tutulur.
 */
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';
require __DIR__ . '/app/parca.php';

$pdo = db();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  if (!csrf_valid()) { http_response_code(403); exit('Oturum süresi doldu, sayfayı yenileyin.'); }
  $e = (string)($_POST['eylem'] ?? '');
  if ($e === 'uret') {
    $ad = trim(mb_substr((string)($_POST['ad'] ?? ''), 0, 80)) ?: 'Atölye monitörü';
    $anahtar = bin2hex(random_bytes(24)); // 48 hane
    $pdo->prepare('INSERT INTO monitor_anahtarlari (ad, anahtar_hash, olusturan) VALUES (?,?,?)')->execute([$ad, hash('sha256', $anahtar), (string)($_SESSION['kadi'] ?? '')]);
    $_SESSION['monitor_yeni'] = $anahtar;
  } elseif ($e === 'iptal') {
    $pdo->prepare('UPDATE monitor_anahtarlari SET iptal = 1 WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
  } elseif ($e === 'esleme') {
    $j = [];
    foreach (['etiket', 'folyo', 'montaj', 'paket'] as $k) {
      $j[$k] = array_values(array_filter(array_map('trim', explode(',', mb_substr((string)($_POST['kw_' . $k] ?? ''), 0, 500))), 'strlen'));
    }
    $pdo->prepare("INSERT INTO app_state (module, item_key, data_json) VALUES ('monitor', 'esleme', ?) ON DUPLICATE KEY UPDATE data_json = VALUES(data_json)")
        ->execute([json_encode($j, JSON_UNESCAPED_UNICODE)]);
  } elseif ($e === 'esleme_sifirla') {
    $pdo->prepare("DELETE FROM app_state WHERE module = 'monitor' AND item_key = 'esleme'")->execute();
  }
  header('Location: ' . ky_app_url('monitor_ayar.php')); exit;
}

$yeni = (string)($_SESSION['monitor_yeni'] ?? ''); unset($_SESSION['monitor_yeni']);
$anahtarlar = $pdo->query('SELECT id, ad, olusturma, son_kullanim, iptal FROM monitor_anahtarlari ORDER BY id DESC')->fetchAll();
$esleme = ky_monitor_esleme();
$app = static fn(string $p) => ky_e(ky_app_url($p));

ky_ui_baslat('Monitör ayarları', 'ayar');
?>
  <style>
    .ma-kutu { background: #fff; border: 1px solid var(--cizgi); border-radius: var(--k); padding: var(--b5); margin-bottom: var(--b5); max-width: 760px; }
    .ma-kutu h2 { font-size: var(--fs-lg); margin-bottom: var(--b2); }
    .ma-kutu p { color: var(--yazi-2); font-size: var(--fs-sm); margin-bottom: var(--b3); }
    .ma-kutu label { display: block; font-size: var(--fs-sm); font-weight: 600; margin: var(--b3) 0 4px; }
    .ma-kutu input[type=text] { width: 100%; min-height: 44px; border: 1px solid var(--cizgi-2); border-radius: var(--k-sm); padding: 0 12px; font: inherit; }
    .ma-url { display: block; width: 100%; padding: 12px; background: var(--tamam-50); border-radius: var(--k-sm); font: 600 13px/1.4 ui-monospace, Consolas, monospace; word-break: break-all; margin: var(--b2) 0; }
    .ma-satir { display: flex; align-items: center; gap: var(--b3); padding: 10px 0; border-top: 1px solid var(--cizgi); flex-wrap: wrap; }
    .ma-satir b { flex: 1 1 160px; }
    .ma-satir span { color: var(--soluk); font-size: var(--fs-sm); }
    .ma-satir form { margin: 0; }
  </style>
  <header class="ust"><div><h1>Monitör ayarları</h1><p>Atölye ekranı: <a href="<?= $app('monitor.php') ?>" target="_blank" rel="noopener"><b>monitor.php</b></a> · duyurular: <a href="<?= $app('modules/atolye/duyurular_yonet.php') ?>"><b>Duyuru panosu</b></a></p></div></header>

<?php if ($yeni !== ''): ?>
  <section class="ma-kutu">
    <h2>Yeni monitör anahtarı</h2>
    <p>Bu adresi monitör cihazının tarayıcısına yazın. Anahtar <b>yalnız şimdi</b> gösterilir; kaybederseniz yenisini üretin.</p>
    <code class="ma-url"><?= ky_e(ky_origin() . ky_app_url('monitor.php') . '?k=' . $yeni) ?></code>
  </section>
<?php endif; ?>

  <section class="ma-kutu">
    <h2>Monitör anahtarları</h2>
    <p>Anahtarla yalnız monitör verisi okunur (müşteri telefonu, adres ve fiyat yoktur). Giriş gerekmez; iptal edince o cihaz kapanır.</p>
<?php foreach ($anahtarlar as $a): ?>
    <div class="ma-satir">
      <b><?= ky_e($a['ad']) ?></b>
      <span><?= (int)$a['iptal'] ? 'İptal edildi' : 'Etkin' ?> · <?= ky_e(date('d.m.Y', strtotime($a['olusturma']))) ?> · son kullanım: <?= $a['son_kullanim'] ? ky_e(date('d.m.Y H:i', strtotime($a['son_kullanim']))) : 'hiç' ?></span>
<?php if (!(int)$a['iptal']): ?>
      <form method="post" onsubmit="return confirm('Bu anahtar iptal edilsin mi?')"><?= csrf_field() ?><input type="hidden" name="eylem" value="iptal"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="dg dg--kucuk">İptal et</button></form>
<?php endif; ?>
    </div>
<?php endforeach; ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="eylem" value="uret">
      <label for="ma-ad">Yeni anahtar (cihaz adı)</label>
      <input type="text" id="ma-ad" name="ad" maxlength="80" placeholder="Atölye TV">
      <p style="margin-top:12px"><button class="dg dg--ana">Anahtar üret</button></p>
    </form>
  </section>

  <section class="ma-kutu">
    <h2>Parça → sütun eşlemesi</h2>
    <p>Monitördeki sütun, siparişin parçasına göre belirlenir: hiçbir parçaya başlanmamışsa <b>Sırada</b>, hepsi tamamsa <b>Kargo</b>; arada, üstünde çalışılan (yoksa kalan) parçaların en erken sütunu. Parça adında aşağıdaki kelimelerden biri geçerse o sütuna girer (virgülle ayırın); hiçbiri geçmezse <b>Montaj</b>.</p>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="eylem" value="esleme">
<?php foreach (['etiket' => 'Etiket', 'folyo' => 'Folyo', 'montaj' => 'Montaj', 'paket' => 'Paket'] as $k => $ad): ?>
      <label for="kw-<?= $k ?>"><?= $ad ?></label>
      <input type="text" id="kw-<?= $k ?>" name="kw_<?= $k ?>" value="<?= ky_e(implode(', ', $esleme[$k])) ?>">
<?php endforeach; ?>
      <p style="margin-top:12px"><button class="dg dg--ana">Kaydet</button></p>
    </form>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="eylem" value="esleme_sifirla"><button class="dg dg--kucuk">Varsayılana dön</button></form>
  </section>
<?php ky_ui_bitir('ayar');
