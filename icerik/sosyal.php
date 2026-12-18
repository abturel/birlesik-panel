<?php
/**
 * Sosyal medya: ikas urunlerinden platform paketleri (metin + gorsel + Shorts videosu). Mantik: app/sosyal.php, plan: docs/sosyal-medya.md.
 *   GET  ?api=liste | paket&id= | urunler&q= | ayarlar | dosya&id=&f=[&indir=1] | zip&id=&tur=
 *   POST ?api=paket_ac | hazirla | yaz | kaydet | durum | tasarim | renk | arsiv | tara | ayar_kaydet   (X-CSRF-Token)
 */
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/sosyal.php';

$api = (string)($_GET['api'] ?? '');
if ($api !== '') {
  $pdo = db();
  $out = static function (array $d, int $kod = 200): never {
    http_response_code($kod);
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit;
  };
  try {
    if ($api === 'dosya') {
      $id = (int)($_GET['id'] ?? 0); $f = (string)($_GET['f'] ?? ''); $p = sm_dosya_yolu($id, $f);
      if (!$p) { http_response_code(404); exit; }
      header('Content-Type: ' . (str_ends_with($f, '.mp4') ? 'video/mp4' : 'image/jpeg'));
      header('Cache-Control: private, max-age=3600'); header('X-Content-Type-Options: nosniff');
      if (!empty($_GET['indir'])) {
        $st = $pdo->prepare('SELECT sku FROM sosyal_paket WHERE id = ?'); $st->execute([$id]);
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9-]/', '', (string)$st->fetchColumn() ?: 'kyhome') . '-' . $f . '"');
      }
      // video: tarayici ileri sarabilsin
      $boy = filesize($p); header('Accept-Ranges: bytes');
      if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
        $bas = $m[1] === '' ? max(0, $boy - (int)$m[2]) : (int)$m[1]; $son = ($m[1] !== '' && $m[2] !== '') ? min((int)$m[2], $boy - 1) : $boy - 1;
        if ($bas > $son || $bas >= $boy) { http_response_code(416); header("Content-Range: bytes */$boy"); exit; }
        http_response_code(206); header("Content-Range: bytes $bas-$son/$boy"); header('Content-Length: ' . ($son - $bas + 1));
        $fh = fopen($p, 'rb'); fseek($fh, $bas); $kalan = $son - $bas + 1;
        while ($kalan > 0 && !feof($fh)) { $par = fread($fh, min(65536, $kalan)); echo $par; $kalan -= strlen($par); }
        fclose($fh); exit;
      }
      header('Content-Length: ' . $boy); readfile($p); exit;
    }
    if ($api === 'zip') {
      $p = sm_paket($pdo, (int)($_GET['id'] ?? 0)); $tur = (string)($_GET['tur'] ?? 'dikey');
      $dosyalar = $tur === 'video' ? array_filter([$p['medya']['video'] ?? null]) : (array)($p['medya'][$tur] ?? []);
      if (!$dosyalar || !class_exists('ZipArchive')) { http_response_code(404); exit; }
      $tmp = tempnam(sys_get_temp_dir(), 'smz'); $z = new ZipArchive(); $z->open($tmp, ZipArchive::OVERWRITE);
      foreach ($dosyalar as $f) if ($y = sm_dosya_yolu((int)$p['id'], (string)$f)) $z->addFile($y, $f);
      $z->close();
      header('Content-Type: application/zip'); header('Content-Disposition: attachment; filename="' . (preg_replace('/[^A-Za-z0-9-]/', '', (string)$p['sku']) ?: 'kyhome') . '-' . preg_replace('/\W/', '', $tur) . '.zip"');
      header('Content-Length: ' . filesize($tmp)); readfile($tmp); @unlink($tmp); exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
      if ($api === 'liste') $out(['ok' => true, 'paketler' => sm_paketler($pdo, (string)($_GET['f'] ?? '')), 'platformlar' => sm_platformlar(), 'durumlar' => SM_DURUMLAR,
        'olculer' => array_map(static fn($o) => $o[2], SM_OLCULER), 'yayin_acik' => sm_yayin_acik(), 'video_var' => sm_ffmpeg() !== '',
        'ai_oto' => sm_ayar('ai_oto', '0') === '1', 'oto_yeni' => sm_ayar('oto_yeni', '1') === '1', 'tarama' => sm_ayar('tarama_ts', '0') !== '0']);
      if ($api === 'paket') { $p = sm_paket($pdo, (int)($_GET['id'] ?? 0)); unset($p['olusturan']); foreach ($p['gonderiler'] as &$g) $g['tam'] = sm_tam_metin($g); unset($g);
        $p['tasarim_kontrol'] = $p['urun'] ? sm_tasarim_kontrol($p['urun'], $p['ek']) : []; $out(['ok' => true, 'paket' => $p]); }
      if ($api === 'urunler') $out(['ok' => true, 'urunler' => sm_urun_ara($pdo, mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80))]);
      if ($api === 'ayarlar') $out(['ok' => true, 'kurallar' => sm_kurallar(), 'yasak' => implode("\n", sm_yasaklar()), 'model' => ky_ai_model(),
        'site' => sm_magaza_url(), 'oto_yeni' => sm_ayar('oto_yeni', '1') === '1', 'ai_oto' => sm_ayar('ai_oto', '0') === '1', 'platformlar' => sm_platformlar(), 'renkler' => sm_renkler(), 'kullanim' => sm_kullanim(), 'gelistirme' => function_exists('ky_gelistirme') && ky_gelistirme(), 'sistem' => sm_sistem()]);
      $out(['ok' => false, 'hata' => 'bilinmeyen işlem'], 404);
    }
    ky_origin_guard();
    if (!csrf_valid()) $out(['ok' => false, 'hata' => 'Oturum süresi doldu, sayfayı yenileyin.'], 403);
    $b = json_decode((string)file_get_contents('php://input', false, null, 0, 500000), true);
    if (!is_array($b)) $out(['ok' => false, 'hata' => 'geçersiz istek'], 400);
    $id = (int)($b['id'] ?? 0); $kim = (string)($_SESSION['kadi'] ?? '');
    switch ($api) {
      case 'paket_ac':
        $pid = sm_paket_ac($pdo, (string)($b['urun_id'] ?? ''), 'elle', $kim);
        if (sm_paket($pdo, $pid)['durum'] === 'hazirlaniyor') sm_paket_hazirla($pdo, $pid);
        $out(['ok' => true, 'id' => $pid]);
      case 'hazirla': sm_paket_hazirla($pdo, $id); $out(['ok' => true]);
      case 'yaz': $pl = (string)($b['platform'] ?? ''); $out(['ok' => true, 'paket' => sm_metin_yaz($pdo, $id, (string)($b['not'] ?? ''), isset(SM_PLATFORMLAR[$pl]) ? $pl : null)]);
      case 'kaydet': sm_gonderi_kaydet($pdo, (int)($b['gonderi_id'] ?? 0), $b); $out(['ok' => true]);
      case 'durum': sm_gonderi_durum($pdo, (int)($b['gonderi_id'] ?? 0), (string)($b['durum'] ?? ''), ($b['zaman'] ?? '') ?: null, (string)($b['dis_url'] ?? '')); $out(['ok' => true]);
      case 'tasarim': sm_tasarim_kaydet($pdo, $id, $b); $out(['ok' => true]);
      case 'renk': sm_renk_kaydet($pdo, $id, (string)($b['renkler'] ?? '')); $out(['ok' => true]);
      case 'arsiv': sm_paket_arsiv($pdo, $id, !empty($b['geri'])); $out(['ok' => true]);
      case 'tara': $out(['ok' => true] + sm_isle($pdo, true, 2));
      case 'ayar_kaydet':
        if (isset($b['kurallar'])) sm_ayar_yaz('kurallar', mb_substr((string)$b['kurallar'], 0, 8000));
        if (isset($b['yasak'])) sm_ayar_yaz('yasak', mb_substr((string)$b['yasak'], 0, 3000));
        if (isset($b['model']) && preg_match('/^[a-z0-9.\-]{3,60}$/i', (string)$b['model'])) ky_ai_model_yaz((string)$b['model']);
        if (isset($b['site']) && preg_match('#^https://[a-z0-9.\-]+$#i', rtrim((string)$b['site'], '/'))) sm_ayar_yaz('site', rtrim((string)$b['site'], '/'));
        if (isset($b['oto_yeni'])) sm_ayar_yaz('oto_yeni', $b['oto_yeni'] ? '1' : '0');
        if (isset($b['ai_oto'])) sm_ayar_yaz('ai_oto', $b['ai_oto'] ? '1' : '0');
        if (isset($b['platformlar'])) sm_platform_kaydet((array)$b['platformlar']);
        foreach (['renk_bento', 'renk_editoryal', 'renk_story'] as $k) if (isset($b[$k]) && preg_match('/^#[0-9a-f]{6}$/i', (string)$b[$k])) sm_ayar_yaz($k, strtoupper((string)$b[$k]));
        if (isset($b['kullanim']) && trim((string)$b['kullanim']) !== '') sm_ayar_yaz('kullanim', mb_substr(trim((string)$b['kullanim']), 0, 60));
        $out(['ok' => true]);
    }
    $out(['ok' => false, 'hata' => 'bilinmeyen işlem'], 404);
  } catch (RuntimeException $e) {
    $out(['ok' => false, 'hata' => $e->getMessage()], 422);
  } catch (Throwable $e) {
    error_log('sosyal: ' . $e->getMessage());
    $out(['ok' => false, 'hata' => 'Sunucu hatası.'], 500);
  }
}

require __DIR__ . '/app/ui.php';
$v = static fn(string $f) => ky_e(ky_app_url('assets/ui/' . $f)) . '?v=' . (int)@filemtime(__DIR__ . '/assets/ui/' . $f);
ky_ui_baslat('Sosyal medya', 'urun', ['alt_aktif' => 'sosyal']);
?>
  <link rel="stylesheet" href="<?= $v('urun-ekle.css') ?>">
  <link rel="stylesheet" href="<?= $v('sosyal.css') ?>">
  <div id="ue" class="sm" data-csrf="<?= ky_e(csrf_token()) ?>" data-api="<?= ky_e(ky_app_url('sosyal.php')) ?>">
    <header class="ust">
      <div><h1>Sosyal medya</h1><p>ikas ürünlerinden her platform için metin, görsel ve kısa video — ürün fotoğrafı hiç değiştirilmez.</p></div>
      <span class="bosluk"></span>
      <?php if (ky_ui_gomulu()): ?><button class="dg" type="button" data-git="ayar">Ayarlar</button><?php else: ?><a class="dg" href="<?= ky_e(ky_app_url('ayarlar.php#urun-icerik/sosyal')) ?>" title="Ayarlar sayfasında açılır">⚙️ Ayarlar</a><?php endif; ?>
      <button class="dg dg--ana" type="button" data-git="sec">+ Ürün seç</button>
    </header>
    <div class="ue-msj" role="status" aria-live="polite" hidden></div>
    <section id="ue-govde" aria-live="polite"><p class="ue-bos">Yükleniyor…</p></section>
  </div>
  <script src="<?= $v('sosyal.js') ?>"></script>
<?php ky_ui_bitir('');
