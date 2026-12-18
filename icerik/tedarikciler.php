<?php
/**
 * Tedarikciler: dukkanin tedarikci cari hesabi (fatura, odeme, ekstre, bakiye). Mantik: app/tedarikci.php, tablolar: migration 019.
 * Musteri carisi DEGIL; etiket 'Cariler' ile ilgisi yok. Yalniz yonetici.
 *   GET  ?api=liste | takvim | ekstre&id= | fatura&id= | odeme&id= | malzeme&q= | acik&ted=&haric= | ek&id=[&indir=1]
 *   GET  ?api=bildirim (Telegram durumu + bugunku ozet onizlemesi; token donmez)
 *   POST ?api=bildirim_token | bildirim_sohbet | bildirim_ayar | bildirim_test | bildirim_ozet | bildirim_kaldir
 *   POST ?api=tedarikci_kaydet | fatura_kaydet | fatura_iptal | odeme_kaydet | odeme_iptal | ek_kaldir (JSON)  | ek_yukle (multipart)   (X-CSRF-Token)
 */
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/tedarikci.php';
require __DIR__ . '/app/bildirim.php';

$api = (string)($_GET['api'] ?? '');
if ($api !== '') {
  $pdo = db();
  $out = static function (array $d, int $kod = 200): never {
    http_response_code($kod);
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit;
  };
  try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
      $id = (int)($_GET['id'] ?? 0);
      switch ($api) {
        case 'ek':
          $e = td_ek_dosya($pdo, $id); if (!$e) { http_response_code(404); exit; }
          header('Content-Type: ' . $e['mime']); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, no-store');
          header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
          $ad = preg_replace('/[^A-Za-z0-9._-]/', '_', $e['ad']) ?: 'ek';
          header('Content-Disposition: ' . (!empty($_GET['indir']) ? 'attachment' : 'inline') . '; filename="' . $ad . '"');
          header('Content-Length: ' . filesize($e['yol'])); readfile($e['yol']); exit;
        case 'liste': $out(['ok' => true, 'tedarikciler' => td_liste($pdo), 'ozet' => td_ozet($pdo), 'bugun' => td_bugun()]);
        case 'ekstre': $out(['ok' => true] + td_ekstre($pdo, $id));
        case 'fatura': $out(['ok' => true, 'fatura' => td_fatura($pdo, $id)]);
        case 'odeme': $out(['ok' => true, 'odeme' => td_odeme($pdo, $id)]);
        case 'takvim': $out(['ok' => true, 'kalemler' => td_takvim($pdo)]);
        case 'bildirim':
          $on = bl_ozet_metni($pdo, td_bugun());
          $out(['ok' => true, 'durum' => bl_durum(), 'onizleme' => html_entity_decode(strip_tags($on), ENT_QUOTES | ENT_HTML5, 'UTF-8')]);
        case 'malzeme': $out(['ok' => true, 'malzemeler' => td_malzeme_ara($pdo, (string)($_GET['q'] ?? ''))]);
        case 'acik': td_tedarikci($pdo, (int)($_GET['ted'] ?? 0)); $out(['ok' => true, 'faturalar' => td_acik_faturalar($pdo, (int)$_GET['ted'], (int)($_GET['haric'] ?? 0))]);
      }
      $out(['ok' => false, 'hata' => 'bilinmeyen işlem'], 404);
    }
    ky_origin_guard();
    if (!csrf_valid()) $out(['ok' => false, 'hata' => 'Oturum süresi doldu, sayfayı yenileyin.'], 403);
    $kim = (string)($_SESSION['kadi'] ?? '');
    if ($api === 'ek_yukle') {
      $eid = td_ek_yukle($pdo, (string)($_POST['tur'] ?? ''), (int)($_POST['ref'] ?? 0), $_FILES['dosya'] ?? [], $kim);
      $out(['ok' => true, 'id' => $eid]);
    }
    $b = json_decode((string)file_get_contents('php://input', false, null, 0, 500000), true);
    if (!is_array($b)) $out(['ok' => false, 'hata' => 'geçersiz istek'], 400);
    $id = (int)($b['id'] ?? 0);
    switch ($api) {
      case 'tedarikci_kaydet': $out(['ok' => true, 'id' => td_tedarikci_kaydet($pdo, $b)]);
      case 'fatura_kaydet': $out(['ok' => true, 'id' => td_fatura_kaydet($pdo, $b, $kim)]);
      case 'fatura_iptal': td_fatura_iptal($pdo, $id, !empty($b['geri'])); $out(['ok' => true]);
      case 'odeme_kaydet': $out(['ok' => true, 'id' => td_odeme_kaydet($pdo, $b, $kim)]);
      case 'odeme_iptal': td_odeme_iptal($pdo, $id, !empty($b['geri'])); $out(['ok' => true]);
      case 'ek_kaldir': td_ek_kaldir($pdo, $id); $out(['ok' => true]);
      case 'bildirim_token': $out(['ok' => true, 'durum' => bl_token_kaydet((string)($b['token'] ?? ''))]);
      case 'bildirim_sohbet': $out(['ok' => true, 'durum' => bl_sohbet_bul()]);
      case 'bildirim_ayar': $out(['ok' => true, 'durum' => bl_ayar_guncelle($b)]);
      case 'bildirim_test': bl_gonder('🧪 <b>Deneme mesajı</b>' . "\n" . 'KY Home paneli bildirimleri bu sohbete gelecek.'); $out(['ok' => true]);
      case 'bildirim_ozet': bl_gonder(bl_ozet_metni($pdo, td_bugun(), ky_origin() . ky_app_url('tedarikciler.php'))); $out(['ok' => true]);
      case 'bildirim_kaldir': $out(['ok' => true, 'durum' => bl_kaldir()]);
    }
    $out(['ok' => false, 'hata' => 'bilinmeyen işlem'], 404);
  } catch (RuntimeException $e) {
    $out(['ok' => false, 'hata' => $e->getMessage()], 422);
  } catch (Throwable $e) {
    error_log('tedarikci: ' . $e->getMessage());
    $out(['ok' => false, 'hata' => 'Sunucu hatası.'], 500);
  }
}

require __DIR__ . '/app/ui.php';
$v = static fn(string $f) => ky_e(ky_app_url('assets/ui/' . $f)) . '?v=' . (int)@filemtime(__DIR__ . '/assets/ui/' . $f);
ky_ui_baslat('Tedarikçiler', 'odeme', ['alt_aktif' => 'tedarikciler']);
?>
  <link rel="stylesheet" href="<?= $v('liste.css') ?>">
  <link rel="stylesheet" href="<?= $v('tedarikciler.css') ?>">
  <div id="td" data-api="<?= ky_e(ky_app_url('tedarikciler.php')) ?>" data-csrf="<?= ky_e(csrf_token()) ?>">
    <section id="td-liste-kok">
      <header class="ust">
        <div><h1>Tedarikçiler</h1><p>Kime ne kadar borcumuz var · faturalar, ödemeler, ekstre</p></div>
        <div class="ls-ust-eylem td-ust-eylem">
          <button type="button" class="dg dg--sade" data-i="bildirim"><?= ky_ui_ikon('zil') ?>Bildirimler</button>
          <button type="button" class="dg" data-i="tedarikci"><?= ky_ui_ikon('arti') ?>Tedarikçi</button>
          <button type="button" class="dg" data-i="odeme">Ödeme gir</button>
          <button type="button" class="dg dg--ana" data-i="fatura"><?= ky_ui_ikon('arti') ?>Fatura gir</button>
        </div>
      </header>
      <div class="ls-ozet" id="td-ozet" aria-live="polite"></div>
      <div class="ls-arac">
        <div class="sekme" role="tablist" aria-label="Süz" id="td-sekme">
          <button type="button" role="tab" data-sekme="borclu" class="on" aria-selected="true">Borçlu</button>
          <button type="button" role="tab" data-sekme="gecen" aria-selected="false">Vadesi geçen</button>
          <button type="button" role="tab" data-sekme="" aria-selected="false">Tümü</button>
        </div>
        <label class="ls-ara"><?= ky_ui_ikon('ara') ?><input type="search" id="td-ara" placeholder="Tedarikçi, yetkili…" aria-label="Tedarikçilerde ara"></label>
      </div>
      <div class="ls-baslik td-baslik" aria-hidden="true"><span>Tedarikçi</span><span>Son fatura</span><span>Yakın vade</span><span style="text-align:right">Vadesi geçen</span><span style="text-align:right">Bakiye</span></div>
      <ol class="ls-liste td-liste" id="td-liste"></ol>
      <p class="ls-yukleniyor" id="td-yuk">Yükleniyor…</p>
      <p class="ls-bos" id="td-bos" hidden>Bu görünümde tedarikçi yok.</p>
    </section>

    <section id="td-ekstre-kok" hidden></section>
  </div>
  <datalist id="td-malzeme-dl"></datalist>
  <script src="<?= $v('liste.js') ?>"></script>
  <script src="<?= $v('tedarikciler.js') ?>"></script>
<?php ky_ui_bitir('odeme');
