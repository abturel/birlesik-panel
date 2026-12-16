<?php
/** Folyo kalemi turleri (Kurdele yazisi, Buket yazisi...) + her turun folyo sablonu + etiket sayfa kapasitesi. Yalniz admin. */
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';
require __DIR__ . '/app/ikas.php';

$pdo = db();
$mesaj = (string)($_SESSION['ft_mesaj'] ?? ''); unset($_SESSION['ft_mesaj']);
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  if (!csrf_valid()) { http_response_code(403); exit('Oturum süresi doldu, sayfayı yenileyin.'); }
  $e = (string)($_POST['eylem'] ?? ''); $m = '';
  $sablonVar = static function (int $id) use ($pdo): ?int {
    if ($id <= 0) return null;
    $s = $pdo->prepare('SELECT 1 FROM folyo_templates WHERE id = ?'); $s->execute([$id]);
    return $s->fetchColumn() ? $id : null;
  };
  try {
    if ($e === 'kaydet' || $e === 'ekle') {
      $ad = trim(mb_substr((string)($_POST['ad'] ?? ''), 0, 80));
      if ($ad === '') throw new RuntimeException('Tür adı boş olamaz.');
      $sa = $sablonVar((int)($_POST['sablon_id'] ?? 0)); $st = $sablonVar((int)($_POST['sablon_tarihsiz_id'] ?? 0));
      $sn = $sablonVar((int)($_POST['sablon_n_id'] ?? 0)); $stn = $sablonVar((int)($_POST['sablon_tarihsiz_n_id'] ?? 0)); // isimde N varsa
      $sira = max(0, min(999, (int)($_POST['sira'] ?? 10)));
      $grup = in_array($_POST['grup'] ?? '', ['cicek_cikolata', 'tepsi', 'genel'], true) ? (string)$_POST['grup'] : 'genel';
      $ikasAlan = isset(KY_KISISEL_ALANLAR[$_POST['ikas_alan'] ?? '']) && KY_KISISEL_ALANLAR[$_POST['ikas_alan']][2] === 'metin' ? (string)$_POST['ikas_alan'] : null;
      if ($e === 'ekle') {
        $pdo->prepare('INSERT INTO folyo_tur (ad, grup, ikas_alan, sablon_id, sablon_tarihsiz_id, sablon_n_id, sablon_tarihsiz_n_id, sira) VALUES (?,?,?,?,?,?,?,?)')->execute([$ad, $grup, $ikasAlan, $sa, $st, $sn, $stn, $sira]);
        $m = 'Tür eklendi.';
      } else {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE folyo_tur SET ad = ?, grup = ?, ikas_alan = ?, sablon_id = ?, sablon_tarihsiz_id = ?, sablon_n_id = ?, sablon_tarihsiz_n_id = ?, sira = ?, aktif = ? WHERE id = ?')->execute([$ad, $grup, $ikasAlan, $sa, $st, $sn, $stn, $sira, !empty($_POST['aktif']) ? 1 : 0, $id]);
        // sablon degistiyse kuyruktaki isler yeni sablonla guncellensin
        $k = $pdo->prepare('SELECT DISTINCT siparis_id FROM siparis_folyo WHERE tur_id = ?'); $k->execute([$id]);
        foreach ($k->fetchAll(PDO::FETCH_COLUMN) as $sid) folyo_siparis_senkron($pdo, (int)$sid);
        $m = 'Tür kaydedildi (kuyruktaki işler güncellendi; kesilenlere dokunulmadı).';
      }
    } elseif ($e === 'sil') {
      $id = (int)($_POST['id'] ?? 0);
      $k = $pdo->prepare('SELECT (SELECT COUNT(*) FROM siparis_folyo WHERE tur_id = ?) + (SELECT COUNT(*) FROM ikas_urun_folyo WHERE tur_id = ?)'); $k->execute([$id, $id]);
      if ((int)$k->fetchColumn() > 0) throw new RuntimeException('Bu tür kullanılıyor; silmek yerine "Kullanımda" işaretini kaldırın.');
      $pdo->prepare('DELETE FROM folyo_tur WHERE id = ?')->execute([$id]);
      $m = 'Tür silindi.';
    } elseif ($e === 'sablondan') { // Folyo kesimde yapilmis, kalemi olmayan sablon -> kalem
      $tid = folyo_sablondan_tur($pdo, (int)($_POST['sablon'] ?? 0));
      if ($tid === null) throw new RuntimeException('Şablon bulunamadı.');
      $m = 'Şablon kalem olarak eklendi; Ürün eşlemede seçilebilir.';
    } elseif ($e === 'kapasite') {
      $n = (int)($_POST['kapasite'] ?? 0);
      if ($n < 1 || $n > 500) throw new RuntimeException('Kapasite 1–500 olmalı.');
      ikas_ayar_yaz('etiket_sayfa_kapasite', (string)$n);
      $m = 'Etiket sayfa kapasitesi kaydedildi (yeni hesaplamalarda geçerli).';
    }
  } catch (Throwable $x) { $m = $x instanceof PDOException && str_contains($x->getMessage(), 'Duplicate') ? 'Hata: bu adda bir tür var.' : 'Hata: ' . $x->getMessage(); }
  $_SESSION['ft_mesaj'] = $m;
  header('Location: ' . ky_app_url('folyo-turler.php')); exit;
}

$turler = folyo_turler($pdo, false);
$sablonlar = $pdo->query('SELECT id, title, studyo FROM folyo_templates ORDER BY title')->fetchAll();
$yeniSablon = folyo_turu_olmayan_sablonlar($pdo);
$kap = ikas_etiket_kapasite();
/** Grup ve yazi kaynagi secimleri (tur formu) */
$grupAlan = static function (string $on, array $t): string {
  $h = '<div><label for="g' . $on . '">Grup</label><select id="g' . $on . '" name="grup">';
  foreach (['cicek_cikolata' => 'Çiçek & çikolata', 'tepsi' => 'Tepsi', 'genel' => 'Diğer'] as $k => $a) $h .= '<option value="' . $k . '"' . (($t['grup'] ?? 'genel') === $k ? ' selected' : '') . '>' . $a . '</option>';
  $h .= '</select></div><div><label for="y' . $on . '">Yazı</label><select id="y' . $on . '" name="ikas_alan"><option value="">Çift isimleri (+ tarih)</option>';
  foreach (KY_KISISEL_ALANLAR as $k => [$a, $adlar, $tur]) if ($tur === 'metin') $h .= '<option value="' . $k . '"' . (($t['ikas_alan'] ?? '') === $k ? ' selected' : '') . '>ikas: ' . ky_e($adlar[0]) . '</option>';
  return $h . '</select></div>';
};
$app = static fn(string $p) => ky_e(ky_app_url($p));
/** Sablon secimi stüdyoya gore gruplu; turun grubundaki studyo once gelir (Ahmet, 16.12.2026: iki folyo studyosu) */
$secenek = static function (array $sablonlar, ?int $sec, string $bos, string $grup = 'genel') {
  $h = '<option value="0">' . ky_e($bos) . '</option>';
  $sira = $grup === 'tepsi' ? ['tepsi', 'cicek_cikolata'] : ['cicek_cikolata', 'tepsi'];
  foreach ($sira as $st) {
    $h .= '<optgroup label="' . ($st === 'tepsi' ? 'Tepsi Folyo Stüdyosu' : 'Çiçek-Çikolata Folyo Stüdyosu') . '">';
    foreach ($sablonlar as $s) if ((string)$s['studyo'] === $st) $h .= '<option value="' . (int)$s['id'] . '"' . ((int)$sec === (int)$s['id'] ? ' selected' : '') . '>' . ky_e($s['title']) . '</option>';
    $h .= '</optgroup>';
  }
  return $h;
};
ky_ui_baslat('Folyo türleri', 'etiket', ['alt_aktif' => 'folyo-turler']);
?>
  <link rel="stylesheet" href="<?= $app('assets/ui/ikas-urunler.css') . '?v=' . (int)@filemtime(__DIR__ . '/assets/ui/ikas-urunler.css') ?>">
  <header class="ust"><div><h1>Folyo türleri</h1><p>Ürün eşlemede seçilen folyo kalemleri ve hangi folyo şablonuyla kesileceği.</p></div><span class="bosluk"></span><a class="dg" href="<?= $app('ikas-urunler.php') ?>">Ürün eşleme</a></header>
<?php if ($mesaj !== ''): ?><div class="iku-msj" role="status"><?= ky_e($mesaj) ?></div><?php endif; ?>

  <section class="iku-kutu">
    <h2>Türler</h2>
    <p class="iku-not">Şablonlar iki folyo stüdyosundaki (Tepsi / Çiçek-Çikolata) şablonlardır; listede stüdyoya göre gruplu. “Tarihsiz” şablon seçilmezse tarihsiz istendiğinde aynı şablon tarih boş yazılır.
      <b>İsimde N varsa:</b> çiftin isimlerinden bir kelime N ile başlıyorsa (Nazlı, Ayşe Nur…) bu şablon kullanılır, örneğin Nova yerine Italiano.</p>
<?php foreach ($turler as $t): $tid = (int)$t['id']; ?>
    <form method="post" class="iku-tur">
      <?= csrf_field() ?><input type="hidden" name="eylem" value="kaydet"><input type="hidden" name="id" value="<?= $tid ?>">
      <div><label for="a<?= $tid ?>">Tür adı</label><input id="a<?= $tid ?>" type="text" name="ad" required maxlength="80" value="<?= ky_e($t['ad']) ?>"></div>
      <div><label for="s<?= $tid ?>">Folyo şablonu (isim + tarih)</label><select id="s<?= $tid ?>" name="sablon_id"><?= $secenek($sablonlar, $t['sablon_id'] ? (int)$t['sablon_id'] : null, '— seçilmedi —', (string)$t['grup']) ?></select></div>
      <div><label for="t<?= $tid ?>">Tarihsiz şablon (isteğe bağlı)</label><select id="t<?= $tid ?>" name="sablon_tarihsiz_id"><?= $secenek($sablonlar, $t['sablon_tarihsiz_id'] ? (int)$t['sablon_tarihsiz_id'] : null, '— aynı şablon —', (string)$t['grup']) ?></select></div>
      <div><label for="n<?= $tid ?>">İsimde N varsa</label><select id="n<?= $tid ?>" name="sablon_n_id"><?= $secenek($sablonlar, !empty($t['sablon_n_id']) ? (int)$t['sablon_n_id'] : null, '— aynı şablon —', (string)$t['grup']) ?></select></div>
      <div><label for="m<?= $tid ?>">İsimde N varsa, tarihsiz</label><select id="m<?= $tid ?>" name="sablon_tarihsiz_n_id"><?= $secenek($sablonlar, !empty($t['sablon_tarihsiz_n_id']) ? (int)$t['sablon_tarihsiz_n_id'] : null, '— yukarıdaki kural —', (string)$t['grup']) ?></select></div>
      <?= $grupAlan('t' . $tid, $t) ?>
      <div><label for="r<?= $tid ?>">Sıra</label><input id="r<?= $tid ?>" type="number" name="sira" min="0" max="999" value="<?= (int)$t['sira'] ?>"></div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        <label class="iku-yok" style="margin:0"><input type="checkbox" name="aktif" value="1"<?= (int)$t['aktif'] ? ' checked' : '' ?>> Kullanımda</label>
        <button class="dg dg--yumusak dg--kucuk" type="submit">Kaydet</button>
        <button class="dg dg--sade dg--kucuk" type="submit" name="eylem" value="sil" formnovalidate onclick="return confirm('Bu tür silinsin mi?')">Sil</button>
      </div>
    </form>
<?php endforeach; ?>
    <form method="post" class="iku-tur">
      <?= csrf_field() ?><input type="hidden" name="eylem" value="ekle">
      <div><label for="na">Yeni tür</label><input id="na" type="text" name="ad" required maxlength="80" placeholder="örn. Ayna yazısı"></div>
      <div><label for="ns">Folyo şablonu</label><select id="ns" name="sablon_id"><?= $secenek($sablonlar, null, '— seçilmedi —') ?></select></div>
      <div><label for="nt">Tarihsiz şablon</label><select id="nt" name="sablon_tarihsiz_id"><?= $secenek($sablonlar, null, '— aynı şablon —') ?></select></div>
      <div><label for="nn">İsimde N varsa</label><select id="nn" name="sablon_n_id"><?= $secenek($sablonlar, null, '— aynı şablon —') ?></select></div>
      <div><label for="nm">İsimde N varsa, tarihsiz</label><select id="nm" name="sablon_tarihsiz_n_id"><?= $secenek($sablonlar, null, '— yukarıdaki kural —') ?></select></div>
      <?= $grupAlan('n', ['grup' => 'genel']) ?>
      <div><label for="nr">Sıra</label><input id="nr" type="number" name="sira" min="0" max="999" value="40"></div>
      <div><button class="dg dg--ana dg--kucuk" type="submit">Ekle</button></div>
    </form>
  </section>
<?php if ($yeniSablon): ?>

  <section class="iku-kutu">
    <h2>Kalemi olmayan şablonlar</h2>
    <p class="iku-not">Folyo kesimde yapılmış ama henüz kalem (tür) olarak eklenmemiş şablonlar. Ekleyince Ürün eşlemede ve sipariş penceresinde seçilebilir; adını yukarıdan değiştirebilirsiniz. (Ürün eşlemede doğrudan seçince de kendiliğinden eklenir.)</p>
<?php foreach ($yeniSablon as $ys): ?>
    <form method="post" class="iku-tur">
      <?= csrf_field() ?><input type="hidden" name="eylem" value="sablondan"><input type="hidden" name="sablon" value="<?= (int)$ys['id'] ?>">
      <div><b><?= ky_e($ys['title']) ?></b> <small class="iku-not"><?= ($ys['studyo'] ?? '') === 'tepsi' ? 'Tepsi stüdyosu' : 'Çiçek-çikolata stüdyosu' ?></small></div>
      <div><button class="dg dg--yumusak dg--kucuk" type="submit">Kalem olarak ekle</button></div>
    </form>
<?php endforeach; ?>
  </section>
<?php endif; ?>

  <section class="iku-kutu">
    <h2>Etiket sayfası</h2>
    <form method="post" class="iku-tur">
      <?= csrf_field() ?><input type="hidden" name="eylem" value="kapasite">
      <div><label for="kp">Bir etiket sayfasındaki çikolata etiketi sayısı</label><input id="kp" type="number" name="kapasite" min="1" max="500" value="<?= $kap ?>"></div>
      <div><button class="dg dg--yumusak dg--kucuk" type="submit">Kaydet</button></div>
    </form>
  </section>
<?php ky_ui_bitir('urun'); ?>
