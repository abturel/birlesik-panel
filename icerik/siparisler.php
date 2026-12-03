<?php
// Siparis listesi (yalniz admin): etkinlik tarihine gore acil siparisler en ustte; Ahmet one alabilir / sirayi degistirebilir.
// Siralama tek kuraldan gelir (app/siparis_kural.php). Eski ekran: ac.php?m=siparisler ("Klasik gorunum").
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';
require __DIR__ . '/app/parca.php';

/* ---------- Yazma islemleri: yalniz POST + CSRF, parametreli sorgu ---------- */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  $cik = static function (array $d, int $kod = 200): never { http_response_code($kod); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; };
  if (!csrf_valid()) $cik(['ok' => false, 'hata' => 'Oturum süresi doldu, sayfayı yenileyin.'], 403);
  $pdo = db();
  $eylem = (string)($_POST['eylem'] ?? '');
  $id = (int)($_POST['id'] ?? 0);
  $gecmis = static function (int $sid, string $alan, $eski, $yeni) use ($pdo): void {
    try {
      $pdo->prepare('INSERT INTO siparis_gecmis (siparis_id, kullanici_id, kullanici_adi, degisen_alan, eski_deger, yeni_deger) VALUES (?,?,?,?,?,?)')
          ->execute([$sid, (int)($_SESSION['uid'] ?? 0), (string)($_SESSION['kadi'] ?? ''), $alan, (string)$eski, (string)$yeni]);
    } catch (Throwable $e) { /* gecmis yazilamasa da islem surer */ }
  };
  try {
    if ($eylem === 'sirala') {
      // ids: gorunen sirayla siparis id'leri; n: bastan kac tanesi sabitlenecek (kalanlarin sabiti kalkar)
      $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)($_POST['ids'] ?? ''))), static fn($x) => $x > 0)));
      $n = max(0, min(count($ids), (int)($_POST['n'] ?? 0)));
      if (!$ids || count($ids) > 1000) $cik(['ok' => false, 'hata' => 'Geçersiz liste.'], 400);
      $pdo->beginTransaction();
      $st = $pdo->prepare('UPDATE siparisler SET manuel_sira = ? WHERE id = ?');
      foreach ($ids as $k => $sid) $st->execute([$k < $n ? $k + 1 : null, $sid]);
      $pdo->commit();
      $cik(['ok' => true]);
    }
    if ($id <= 0) $cik(['ok' => false, 'hata' => 'Sipariş yok.'], 400);
    $var = $pdo->prepare('SELECT oncelik, etkinlik_tarihi, detaylar FROM siparisler WHERE id = ?');
    $var->execute([$id]);
    $eski = $var->fetch();
    if (!$eski) $cik(['ok' => false, 'hata' => 'Sipariş bulunamadı.'], 404);

    if ($eylem === 'sabitle') {            // en uste: mevcut sabitleri bir asagi it, bunu 1 yap
      $pdo->beginTransaction();
      $pdo->prepare('UPDATE siparisler SET manuel_sira = manuel_sira + 1 WHERE manuel_sira IS NOT NULL AND id <> ?')->execute([$id]);
      $pdo->prepare('UPDATE siparisler SET manuel_sira = 1 WHERE id = ?')->execute([$id]);
      $pdo->commit();
      $cik(['ok' => true]);
    }
    if ($eylem === 'kaldir') {
      $pdo->prepare('UPDATE siparisler SET manuel_sira = NULL WHERE id = ?')->execute([$id]);
      $cik(['ok' => true]);
    }
    if ($eylem === 'oncelik') {
      $d = (string)($_POST['deger'] ?? '');
      if (!isset(KY_ONCELIK_SIRA[$d])) $cik(['ok' => false, 'hata' => 'Geçersiz öncelik.'], 400);
      $pdo->prepare('UPDATE siparisler SET oncelik = ? WHERE id = ?')->execute([$d, $id]);
      $gecmis($id, 'oncelik', $eski['oncelik'], $d);
      $cik(['ok' => true]);
    }
    if ($eylem === 'tarih') {
      $t = ky_tarih_gecerli($_POST['tarih'] ?? '');
      if ($t === null) $cik(['ok' => false, 'hata' => 'Geçerli bir tarih seçin.'], 400);
      // detaylar metnindeki tarih de guncellenir: eski ekran ve sutun ayni kalsin
      $pdo->prepare('UPDATE siparisler SET etkinlik_tarihi = ?, detaylar = ? WHERE id = ?')
          ->execute([$t, ky_detay_tarih_guncelle((string)$eski['detaylar'], $t), $id]);
      $gecmis($id, 'etkinlik_tarihi', $eski['etkinlik_tarihi'], $t);
      $cik(['ok' => true]);
    }
    $cik(['ok' => false, 'hata' => 'Bilinmeyen işlem.'], 400);
  } catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('siparisler.php: ' . $e->getMessage());
    $cik(['ok' => false, 'hata' => 'Kaydedilemedi.'], 500);
  }
}

/* ---------- Liste ---------- */
$veri = ky_ana_veri();
$veri['sip'] = ky_parca_zenginlestir($veri['sip']); // parca durumu: tamam / kim yapiyor / bosta (personel ekrani ve monitorle ayni kaynak)
$aktif = array_values(array_filter($veri['sip'], static fn($o) => !$o['bekle']));
$bekle = array_values(array_filter($veri['sip'], static fn($o) => $o['bekle']));
$sevEkle = static fn(array $g): array => array_map(static function (array $o): array { $o['sev'] = ky_aciliyet($o['fark'], $o['oncelik'], $o['hazir']); return $o; }, $g);
$aktif = $sevEkle($aktif); $bekle = $sevEkle($bekle);
$acil = count(array_filter($aktif, static fn($o) => $o['sev'] === 0 || $o['manuel_sira'] !== null)); // sabitlenenler de acil sekmesinde
$hafta = count(array_filter($aktif, static fn($o) => $o['sev'] <= 1 || $o['manuel_sira'] !== null));
$sekmeler = ['acil' => ['Acil', $acil], 'hafta' => ['Bu hafta', $hafta], 'tumu' => ['Tümü', count($aktif)], 'beklemede' => ['Beklemede', count($bekle)]];
$ilk = (string)($_GET['sekme'] ?? '');
if (!isset($sekmeler[$ilk])) $ilk = $acil > 0 ? 'acil' : 'tumu';
$app = static fn(string $p) => ky_e(ky_app_url($p));
$v = static fn(string $f) => '?v=' . (int)@filemtime(__DIR__ . '/assets/ui/' . $f);

/** Kalan gun rozeti: [sinif, yazi] */
$rozet = static function (array $o): array {
  $f = $o['fark'];
  if ($f === null) return ['rz--yok', 'Tarih yok'];
  if ($o['hazir']) return ['rz--tamam', 'Kargoya hazır'];
  if ($f < 0) return ['rz--kirmizi', min(99, -$f) . ' gün geçti'];
  if ($f === 0) return ['rz--kirmizi', 'Bugün'];
  if ($f === 1) return ['rz--kirmizi', 'Yarın'];
  if ($f <= 2) return ['rz--kirmizi', $f . ' gün kaldı'];
  if ($f <= 7) return ['rz--turuncu', $f . ' gün kaldı'];
  return ['rz--mavi', $f . ' gün kaldı'];
};

$satir = static function (array $o) use ($app, $rozet): void {
  [$rs, $ry] = $rozet($o);
  $sabit = $o['manuel_sira'] !== null;
  $ad = $o['cift'] !== '' ? $o['cift'] : $o['musteri'];
  $tamam = count(array_filter($o['parcalar'], static fn($p) => $p['tamam']));
  ?>
        <li class="sp sp--<?= (int)$o['sev'] ?><?= $sabit ? ' sp--sabit' : '' ?>" data-id="<?= (int)$o['id'] ?>" data-sabit="<?= $sabit ? 1 : 0 ?>" data-sev="<?= (int)$o['sev'] ?>" draggable="false">
          <button type="button" class="sp-tut" data-tut aria-label="Sürükleyerek sırala: <?= ky_e($ad) ?>" title="Sürükleyerek sırala"><span></span><span></span><span></span></button>
          <div class="sp-ad">
            <b><?= ky_e($ad) ?></b><?php if ($sabit): ?> <span class="cip cip--marka">Sabit</span><?php endif; ?>
            <small><?= ky_e($o['urun']) ?> · <?= ky_e($o['no']) ?><?php if ($o['uyari'] !== ''): ?> · <em class="sp-uyari"><?= ky_e(mb_strimwidth($o['uyari'], 0, 60, '…', 'UTF-8')) ?></em><?php endif; ?></small>
          </div>
          <div class="sp-tarih">
            <span class="rz <?= $rs ?>"><?= ky_e($ry) ?></span>
            <span class="sp-tarih-duz">
              <button type="button" class="sp-tarih-btn" data-tarih-ac title="Etkinlik tarihini değiştir"><?= $o['tarih'] ? ky_e(ky_tarih_tr($o['tarih'])) : 'Tarih ekle' ?></button>
              <input type="date" class="sp-tarih-in" value="<?= ky_e((string)$o['tarih']) ?>" aria-label="Etkinlik tarihi" hidden>
            </span>
          </div>
          <div class="sp-onc">
            <select data-oncelik aria-label="Öncelik">
<?php foreach (KY_ONCELIK_AD as $k => $y): ?>
              <option value="<?= $k ?>"<?= $o['oncelik'] === $k ? ' selected' : '' ?>><?= ky_e($y) ?></option>
<?php endforeach; ?>
            </select>
          </div>
          <div class="sp-par" aria-label="Parçalar: <?= $tamam ?>/<?= count($o['parcalar']) ?> tamam">
<?php if (!$o['parcalar']): ?>
            <span class="par par--yok">Parça tanımı yok</span>
<?php endif; foreach ($o['parcalar'] as $p): ?>
            <span class="par <?= ['tamam' => 'par--ok', 'ustlendi' => 'par--yap', 'bosta' => 'par--bek'][$p['durum']] ?>"><?= ky_e($p['ad']) ?><?= $p['durum'] === 'ustlendi' ? ' · ' . ky_e($p['kim']) : '' ?><span class="gizli"><?= ['tamam' => ' tamam', 'ustlendi' => ' yapılıyor', 'bosta' => ' boşta'][$p['durum']] ?></span></span>
<?php endforeach; ?>
            <?php if ($o['parcalar']): ?><span class="par-say"><?= $tamam ?>/<?= count($o['parcalar']) ?></span><?php endif; ?>
          </div>
          <button type="button" class="sp-menu-btn" data-menu aria-expanded="false" aria-label="İşlemler: <?= ky_e($ad) ?>">⋯<span>İşlemler</span></button>
          <div class="sp-kisi"><?= $o['atanan'] !== '' ? ky_e($o['atanan']) : '<span class="soluk">Atanmadı</span>' ?></div>
          <div class="sp-eylem">
            <button type="button" class="dg dg--kucuk sp-yon" data-yon="-1" aria-label="Yukarı taşı">Yukarı</button>
            <button type="button" class="dg dg--kucuk sp-yon" data-yon="1" aria-label="Aşağı taşı">Aşağı</button>
            <button type="button" class="dg dg--kucuk <?= $sabit ? '' : 'dg--yumusak' ?>" data-sabit-btn><?= $sabit ? 'Sabiti kaldır' : 'En üste sabitle' ?></button>
            <a class="dg dg--kucuk" href="<?= $app('ac.php?m=siparisler&duzenle=' . (int)$o['id']) ?>">Düzenle</a>
          </div>
        </li>
<?php
};

ky_ui_baslat('Siparişler', 'siparisler');
?>
  <link rel="stylesheet" href="<?= $app('assets/ui/siparisler.css') . $v('siparisler.css') ?>">
  <header class="ust">
    <div>
      <h1>Siparişler</h1>
      <p><b><?= $acil ?> acil</b> · <?= count($aktif) ?> açık sipariş</p>
    </div>
    <span class="bosluk"></span>
    <a class="dg sp-klasik" href="<?= $app('ac.php?m=siparisler') ?>">Klasik görünüm</a>
    <a class="dg dg--yeni dg--ana" href="<?= $app('ac.php?m=siparisler&yeni=1') ?>">Yeni sipariş</a>
  </header>

  <div class="sekme" role="tablist" aria-label="Sipariş grupları" id="sp-sekme">
<?php foreach ($sekmeler as $k => $s): ?>
    <button type="button" role="tab" data-sekme="<?= $k ?>" class="<?= $k === $ilk ? 'on' : '' ?>" aria-selected="<?= $k === $ilk ? 'true' : 'false' ?>"><?= ky_e($s[0]) ?> <b><?= (int)$s[1] ?></b></button>
<?php endforeach; ?>
  </div>
  <p class="sp-not" id="sp-not">Kırmızı: 2 gün içinde. Turuncu: 7 gün içinde. Elle sıraladıkların “Sabit” kalır.</p>
  <p class="sp-durum" id="sp-durum" role="status" aria-live="polite" hidden></p>

  <ol class="sp-liste" id="sp-aktif" data-csrf="<?= ky_e(csrf_token()) ?>">
<?php foreach ($aktif as $o) $satir($o); ?>
  </ol>
  <ol class="sp-liste" id="sp-bekle" hidden>
<?php foreach ($bekle as $o) $satir($o); ?>
  </ol>
  <p class="bos-not" id="sp-bos" hidden>Bu grupta sipariş yok.</p>
  <p class="sp-alt-link"><a href="<?= $app('ac.php?m=siparisler') ?>">Klasik görünüm</a></p>
  <script src="<?= $app('assets/ui/siparisler.js') . $v('siparisler.js') ?>"></script>
<?php ky_ui_bitir('siparisler');
