<?php
/**
 * Yeni urun (ikas): resim + kaba metin + fiyat -> AI icerik -> kontrol -> (Asama 2) ikas'a gonder.
 * Mantik: app/urun_ekle.php. ikas'a yazma: ?api=gonder (yalniz yonetici; app/ikas_yaz.php ac/kapa, gelistirmede kapali).
 *   GET  ?api=liste | taslak&id= | onizle&id=[&yayinla=0|1] | oa_benzer&id= | kaynaklar | ayarlar | resim&id=&f=&k=360
 *   taslak_ac: kaynak_id verilirse (benzer urunden) bos alanlar o ikas urununden gelir (app/urun_kaynak.php). gonder {id, yayinla}.
 *   POST ?api=taslak_ac (multipart) | resim_ekle (multipart) | resim_sirala | kaydet | ai | oa_oner | gonder | sil | kat_kaydet | kat_oner | ayar_kaydet | yenile   (X-CSRF-Token)
 */
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/urun_ekle.php';

$api = (string)($_GET['api'] ?? '');
if ($api !== '') {
  $pdo = db();
  $out = static function (array $d, int $kod = 200): never {
    http_response_code($kod);
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit;
  };
  try {
    if ($api === 'resim') {
      $id = (int)($_GET['id'] ?? 0); $f = (string)($_GET['f'] ?? ''); $k = (int)($_GET['k'] ?? 0);
      $p = $k > 0 ? ue_kucuk($id, $f, min(1600, max(120, $k))) : ue_resim_yolu($id, $f);
      if (!$p) { http_response_code(404); exit; }
      header('Content-Type: ' . (['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][pathinfo($p, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
      header('Cache-Control: private, max-age=86400'); header('X-Content-Type-Options: nosniff');
      readfile($p); exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
      if ($api === 'liste') {
        $setler = []; $setHata = '';
        try { $setler = ue_setler(); } catch (Throwable $e) { $setHata = ikas_hata_ipucu($e->getMessage()) ?: 'ikas\'a ulaşılamadı'; }
        $yayin = ['varsayilan' => iy_yayin_varsayilan(), 'kanallar' => []];
        try { $m = ue_magaza(); $ids = iy_yayin_kanallari($m['kanallar']); $yayin['kanallar'] = array_values(array_map(static fn($k) => $k['name'], array_filter($m['kanallar'], static fn($k) => in_array($k['id'], $ids, true)))); } catch (Throwable $e) {}
        $oa = []; $oaHata = '';
        try { $oa = oa_tanimlar(); } catch (Throwable $e) { $oaHata = ikas_hata_ipucu($e->getMessage()) ?: 'ikas\'a ulaşılamadı'; }
        $out(['ok' => true, 'oa_tanim' => $oa, 'oa_hata' => $oaHata, 'taslaklar' => ue_taslaklar($pdo), 'seriler' => UE_SERILER, 'setler' => $setler, 'set_hata' => $setHata,
              'kategoriler' => ue_kat_liste($pdo), 'kilavuz_var' => ue_kilavuz() !== '', 'durumlar' => UE_DURUMLAR,
              'ikas_yazabilir' => ue_ikas_yazabilir(), 'ikas_neden' => iy_durum()['neden'], 'ikas_magaza' => (string)IKAS_STORE, 'yayin' => $yayin]);
      }
      if ($api === 'taslak') {
        $t = ue_taslak($pdo, (int)($_GET['id'] ?? 0));
        if (!array_key_exists('ozel_alanlar', $t['icerik']) && $t['durum'] !== 'gonderildi') { oa_oner_kaydet($pdo, $t['id']); $t = ue_taslak($pdo, $t['id']); } // eski taslak: ilk acilista oneri
        unset($t['olusturan']); $out(['ok' => true, 'taslak' => $t]);
      }
      if ($api === 'oa_benzer') { $t = ue_taslak($pdo, (int)($_GET['id'] ?? 0)); $out(['ok' => true, 'liste' => oa_benzer($pdo, $t, oa_tanimlar())]); }
      if ($api === 'onizle') $out(['ok' => true] + ue_ikas_girdi($pdo, (int)($_GET['id'] ?? 0), isset($_GET['yayinla']) ? $_GET['yayinla'] === '1' : null));
      if ($api === 'kaynaklar') $out(['ok' => true, 'liste' => uk_liste()]);
      if ($api === 'ayarlar') {
        $kod = []; $d = null; try { $d = ue_seri_durumu($pdo); } catch (Throwable $e) {}
        if ($d) foreach (array_keys(UE_SERILER) as $on) $kod[$on] = ue_sonraki_kod($pdo, $on, $d);
        $out(['ok' => true, 'kilavuz' => ue_kilavuz(), 'model' => ky_ai_model(), 'siradaki' => $kod]);
      }
      $out(['ok' => false, 'hata' => 'bilinmeyen işlem'], 404);
    }
    ky_origin_guard();
    if (!csrf_valid()) $out(['ok' => false, 'hata' => 'Oturum süresi doldu, sayfayı yenileyin.'], 403);
    $kim = (string)($_SESSION['kadi'] ?? '');
    $dosyalar = static function (): array {
      $f = $_FILES['resim'] ?? null; if (!$f || !is_array($f['name'])) return [];
      $o = []; foreach ($f['name'] as $i => $n) $o[] = ['name' => $n, 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
      return $o;
    };
    if ($api === 'taslak_ac') {
      $id = ue_taslak_ac($pdo, $_POST, $kim);
      $r = ue_resim_ekle($pdo, $id, $dosyalar());
      $out(['ok' => true, 'id' => $id, 'uyari' => $r['hata']]);
    }
    if ($api === 'resim_ekle') { $r = ue_resim_ekle($pdo, (int)($_POST['id'] ?? 0), $dosyalar()); $out(['ok' => true] + $r); }
    $b = json_decode((string)file_get_contents('php://input', false, null, 0, 2000000), true);
    if (!is_array($b)) $out(['ok' => false, 'hata' => 'geçersiz istek'], 400);
    $id = (int)($b['id'] ?? 0);
    switch ($api) {
      case 'resim_sirala': $out(['ok' => true, 'gorseller' => ue_resim_sirala($pdo, $id, array_map('strval', (array)($b['sira'] ?? [])))]);
      case 'kaydet': ue_taslak_kaydet($pdo, $id, (array)($b['alan'] ?? [])); $out(['ok' => true, 'taslak' => ue_taslak($pdo, $id)]);
      case 'ai':
        $tt = ue_ai_olustur($pdo, $id, (string)($b['not'] ?? ''));
        $uy = ky_ai_uyari(); // bu istekte otomatik yedek modele gecildiyse kullaniciya soylenir
        $out(['ok' => true, 'taslak' => $tt, 'ai_uyari' => $uy && strtotime($uy['zaman']) >= time() - 600 ? $uy['metin'] : null]);
      case 'gonder':
        if (!ky_is_admin()) $out(['ok' => false, 'hata' => 'ikas\'a gönderim yalnız yöneticide.'], 403);
        $out(['ok' => true, 'taslak' => ue_ikas_gonder($pdo, $id, $kim, array_key_exists('yayinla', $b) ? !empty($b['yayinla']) : null)]);
      case 'oa_oner':
        $t = ue_taslak($pdo, $id); if ($t['durum'] === 'gonderildi') throw new RuntimeException('ikas\'a gönderilmiş ürün');
        $ic = $t['icerik']; $ic['ozel_alanlar'] = oa_oner($pdo, $t, oa_tanimlar(true));
        $pdo->prepare('UPDATE urun_taslak SET icerik = ? WHERE id = ?')->execute([json_encode($ic, JSON_UNESCAPED_UNICODE), $id]);
        $out(['ok' => true, 'taslak' => ue_taslak($pdo, $id), 'oa_tanim' => oa_tanimlar()]);
      case 'sil': ue_taslak_sil($pdo, $id); $out(['ok' => true]);
      case 'kat_kaydet': ue_kat_kaydet($pdo, (array)($b['kategoriler'] ?? [])); $out(['ok' => true, 'kategoriler' => ue_kat_liste($pdo)]);
      case 'kat_oner': $out(['ok' => true, 'oneri' => ue_kat_oneri($pdo)]);
      case 'ayar_kaydet':
        if (array_key_exists('kilavuz', $b)) ue_kilavuz_yaz((string)$b['kilavuz']);
        if (isset($b['model']) && preg_match('/^[a-z0-9.\-]{3,60}$/i', (string)$b['model'])) ky_ai_model_yaz((string)$b['model']);
        $out(['ok' => true]);
      case 'yenile': $n = ue_kategori_yenile($pdo); ue_setler(true); ue_magaza(true); ue_katalog(true); oa_tanimlar(true); $out(['ok' => true, 'kategori' => $n]);
    }
    $out(['ok' => false, 'hata' => 'bilinmeyen işlem'], 404);
  } catch (RuntimeException $e) {
    $out(['ok' => false, 'hata' => $e->getMessage()], 422);
  } catch (Throwable $e) {
    error_log('urun-ekle: ' . $e->getMessage());
    $out(['ok' => false, 'hata' => 'Sunucu hatası.'], 500);
  }
}

require __DIR__ . '/app/ui.php';
$v = static fn(string $f) => ky_e(ky_app_url('assets/ui/' . $f)) . '?v=' . (int)@filemtime(__DIR__ . '/assets/ui/' . $f);
ky_ui_baslat('Yeni ürün', 'urun', ['alt_aktif' => 'urun-ekle']);
?>
  <link rel="stylesheet" href="<?= $v('urun-ekle.css') ?>">
  <div id="ue" data-csrf="<?= ky_e(csrf_token()) ?>" data-api="<?= ky_e(ky_app_url('urun-ekle.php')) ?>">
    <header class="ust">
      <div><h1>Yeni ürün</h1><p>Resimleri ekle, ürünü kendi cümlelerinle anlat, fiyatı gir — ürün adını ve açıklamayı sistem yazar.</p></div>
      <span class="bosluk"></span>
      <?php if (ky_ui_gomulu()): ?><button class="dg" type="button" data-git="ayar">Ayarlar</button><?php else: ?><a class="dg" href="<?= ky_e(ky_app_url('ayarlar.php#urun-icerik/urun-ekle')) ?>" title="Ayarlar sayfasında açılır">⚙️ Ayarlar</a><?php endif; ?>
      <button class="dg" type="button" data-git="toplu">Toplu ekle</button>
      <button class="dg dg--ana" type="button" data-git="yeni">+ Yeni ürün</button>
    </header>
    <div class="ue-msj" role="status" aria-live="polite" hidden></div>
    <section id="ue-govde" aria-live="polite"><p class="ue-bos">Yükleniyor…</p></section>
  </div>
  <link rel="stylesheet" href="<?= $v('ozel-alan.css') ?>">
  <script src="<?= $v('ozel-alan.js') ?>"></script>
  <script src="<?= $v('urun-ekle.js') ?>"></script>
<?php ky_ui_bitir('');
