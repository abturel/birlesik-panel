<?php
/**
 * Yeni urun (ikas): resim + kaba metin + fiyat -> AI icerik -> kontrol -> (Asama 2) ikas'a gonder.
 * Mantik: app/urun_ekle.php. Bu kopyada ikas'a YAZMA yok; "ikas'a gidecek veri" onizlenir.
 *   GET  ?api=liste | taslak&id= | onizle&id= | ayarlar | resim&id=&f=&k=360
 *   POST ?api=taslak_ac (multipart) | resim_ekle (multipart) | resim_sirala | kaydet | ai | sil | tip_kaydet | tip_oner | ayar_kaydet | yenile   (X-CSRF-Token)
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
        $no = null; try { $no = ue_sonraki_no($pdo); } catch (Throwable $e) {}
        $out(['ok' => true, 'taslaklar' => ue_taslaklar($pdo), 'tipler' => ue_tipler($pdo, true), 'setler' => $setler, 'set_hata' => $setHata,
              'kategoriler' => ue_kategoriler($pdo), 'sonraki_no' => $no, 'kilavuz_var' => ue_kilavuz() !== '', 'durumlar' => UE_DURUMLAR,
              'ikas_yazabilir' => ue_ikas_yazabilir()]);
      }
      if ($api === 'taslak') { $t = ue_taslak($pdo, (int)($_GET['id'] ?? 0)); unset($t['olusturan']); $out(['ok' => true, 'taslak' => $t]); }
      if ($api === 'onizle') $out(['ok' => true] + ue_ikas_girdi($pdo, (int)($_GET['id'] ?? 0)));
      if ($api === 'ayarlar') $out(['ok' => true, 'kilavuz' => ue_kilavuz(), 'model' => ue_ayar('ai_model', 'gpt-5-mini'), 'sonraki_no' => ue_sonraki_no($pdo), 'sonraki_no_elle' => (int)ue_ayar('sonraki_no', '0')]);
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
      case 'ai': $out(['ok' => true, 'taslak' => ue_ai_olustur($pdo, $id)]);
      case 'sil': ue_taslak_sil($pdo, $id); $out(['ok' => true]);
      case 'tip_kaydet':
        foreach ((array)($b['tipler'] ?? []) as $t) if (is_array($t)) ue_tip_kaydet($pdo, $t);
        $out(['ok' => true, 'tipler' => ue_tipler($pdo, true)]);
      case 'tip_oner':
        $o = []; foreach ((array)($b['onekler'] ?? []) as $on) if (preg_match('/^[A-Z0-9-]{2,20}$/', (string)$on)) $o[$on] = ue_tip_oneri((string)$on);
        $out(['ok' => true, 'oneri' => $o]);
      case 'ayar_kaydet':
        if (array_key_exists('kilavuz', $b)) ue_kilavuz_yaz((string)$b['kilavuz']);
        if (isset($b['model']) && preg_match('/^[a-z0-9.\-]{3,60}$/i', (string)$b['model'])) ue_ayar_yaz('ai_model', (string)$b['model']);
        if (array_key_exists('sonraki_no', $b)) ue_ayar_yaz('sonraki_no', (string)max(0, min(99999, (int)$b['sonraki_no'])));
        $out(['ok' => true]);
      case 'yenile': ue_setler(true); ue_magaza(true); ue_katalog(true); $out(['ok' => true]);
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
      <div><h1>Yeni ürün</h1><p>Resimleri ekle, ürünü kendi cümlelerinle anlat, fiyatı gir — başlık, açıklama ve SEO alanlarını sistem yazar.</p></div>
      <span class="bosluk"></span>
      <button class="dg" type="button" data-git="ayar">Ayarlar</button>
      <button class="dg dg--ana" type="button" data-git="yeni">+ Yeni ürün</button>
    </header>
    <div class="ue-msj" role="status" aria-live="polite" hidden></div>
    <section id="ue-govde" aria-live="polite"><p class="ue-bos">Yükleniyor…</p></section>
  </div>
  <script src="<?= $v('urun-ekle.js') ?>"></script>
<?php ky_ui_bitir('');
