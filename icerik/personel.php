<?php
/**
 * Personel telefon ekrani (tasarim/personel-telefon.html, "parca" mantigiyla).
 * Bir siparisin parcalari paralel yapilir, herkes her parcayi yapabilir: "Ben yapiyorum" (ustlen) -> "Tamam" -> gerekirse "Geri al".
 * Yetki: rol personel (ya da admin) yeter; tam_yetki dikkate alinmaz. Fiyat, musteri telefonu ve adresi bu ekranda YOK
 * (yalniz cift adi, urun, soz tarihi, uyari notu, parca durumu secilir). Eski ekran: modules/atolye/personel.php ("Klasik").
 */
require __DIR__ . '/app/auth.php';
require __DIR__ . '/app/parca.php';

$json = static function (array $d, int $kod = 200): never {
  http_response_code($kod);
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  echo json_encode($d, JSON_UNESCAPED_UNICODE); exit;
};
if (!ky_logged_in()) {
  if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') $json(['ok' => false, 'hata' => 'Oturum bitti, tekrar giriş yapın.'], 401);
  header('Location: ' . ky_app_url('login.php')); exit;
}
$ben = ['id' => (int)$_SESSION['uid'], 'kadi' => (string)($_SESSION['kadi'] ?? ''), 'ad' => (string)($_SESSION['ad'] ?? $_SESSION['kadi'] ?? ''), 'admin' => ky_is_admin()];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  if (!csrf_valid()) $json(['ok' => false, 'hata' => 'Oturum süresi doldu, sayfayı yenileyin.'], 403);
  $r = ky_parca_islem(db(), (string)($_POST['eylem'] ?? ''), (int)($_POST['sid'] ?? 0), (string)($_POST['pid'] ?? ''), $ben);
  $json($r, $r['ok'] ? 200 : ($r['kod'] ?? 409));
}

/* ---------- Veri ---------- */
$aktif = ky_parca_aktif_siparisler();   // ky_siparis_sirala sirasi (acil en ustte)
$bugun = ky_parca_bugun();
$islerim = []; $bekleyen = [];
foreach ($aktif as $o) {
  $benimUstlendi = array_filter($o['parcalar'], static fn($p) => $p['durum'] === 'ustlendi' && $p['kim_id'] === $GLOBALS['ben']['id']);
  $bosta = array_filter($o['parcalar'], static fn($p) => $p['durum'] === 'bosta');
  if ($benimUstlendi) $islerim[] = $o; elseif ($bosta) $bekleyen[] = $o;
}
$benimParca = 0; $benimGec = 0;
foreach ($islerim as $o) {
  foreach ($o['parcalar'] as $p) if ($p['durum'] === 'ustlendi' && $p['kim_id'] === $ben['id']) $benimParca++;
  if ($o['geciken']) $benimGec++;
}
$bekleyenGoster = array_slice($bekleyen, 0, 40);
$ilkAd = explode(' ', trim($ben['ad']))[0];
$app = static fn(string $p) => ky_e(ky_app_url($p));
$v = static fn(string $f) => '?v=' . (int)@filemtime(__DIR__ . '/assets/ui/' . $f);

/** Kalan gun cipi: [sinif, yazi] */
$cip = static function (array $o): array {
  $f = $o['fark'];
  if ($f === null) return ['', 'Tarih yok'];
  if ($f < 0) return ['cip--gec', min(99, -$f) . ' gün gecikti'];
  if ($f === 0) return ['cip--bugun', 'Bugün'];
  if ($f === 1) return ['cip--bugun', 'Yarın'];
  if ($f <= 7) return ['cip--yarin', $f . ' gün kaldı'];
  return ['', $f . ' gün kaldı'];
};
$dugme = static function (string $eylem, array $o, array $p, string $yazi, string $sinif) use ($app): string {
  return '<button type="button" class="dg ' . $sinif . '" data-eylem="' . $eylem . '" data-sid="' . (int)$o['id'] . '" data-pid="' . ky_e($p['id']) . '">' . $yazi . '</button>';
};

/** Siparis karti. $detay: islerim kartinda buyuk baslik; bekleyende kompakt. */
$kart = static function (array $o, bool $benimki) use ($cip, $dugme, $ben): void {
  [$cs, $cy] = $cip($o);
  $ad = $o['cift'] !== '' ? $o['cift'] : $o['musteri'];
  $satirlar = []; $ozet = [];
  foreach ($o['parcalar'] as $p) {
    $benimP = $p['kim_id'] === $ben['id'] && $p['kim_id'] !== 0;
    $islem = $p['durum'] === 'bosta' || $benimP || $ben['admin'];
    if ($islem) $satirlar[] = $p;
    else $ozet[] = $p;
  }
  ?>
    <article class="pk<?= $benimki ? ' pk--benim' : '' ?><?= $o['geciken'] ? ' pk--gec' : '' ?>" data-sid="<?= (int)$o['id'] ?>">
      <div class="pk-ust">
        <span class="cip <?= $cs ?>"><?php if ($o['geciken']): ?><svg class="i"><use href="#i-uyari"/></svg><?php endif; ?><?= ky_e($cy) ?></span>
        <span class="pk-tarih"><?= $o['tarih'] ? ky_e(ky_tarih_tr($o['tarih'])) : '' ?></span>
        <span class="pk-no">#<?= ky_e($o['no']) ?></span>
      </div>
      <div class="pk-baslik">
        <?= ky_urun_gorsel($o['gorsel'], $o['urun'], 64, 'ug--pk') ?>
        <div class="pk-baslik-m"><h3><?= ky_e($ad) ?></h3>
        <p class="pk-urun"><?= ky_e($o['urun']) ?></p></div>
      </div>
      <?= ky_serit_html($o['serit'] ?? [], 'is-serit--pk') ?>
<?php if ($o['uyari'] !== ''): ?>
      <div class="pk-uyari"><svg class="i"><use href="#i-not"/></svg><span><?= ky_e($o['uyari']) ?></span></div>
<?php endif; ?>
<?php if ($o['not']): ?>
      <div class="pk-not"><?= ky_e(implode("\n", array_slice($o['not'], 0, 3))) ?>
<?php if (count($o['not']) > 3): ?>
        <details><summary>devamı</summary><?= ky_e(implode("\n", array_slice($o['not'], 3))) ?></details>
<?php endif; ?>
      </div>
<?php endif; ?>
<?php if ($ozet): ?>
      <p class="pk-ozet"><?php foreach ($ozet as $k => $p): ?><span class="pk-oz pk-oz--<?= $p['durum'] ?>"><?= ky_e($p['ad']) ?>: <?= $p['durum'] === 'tamam' ? 'tamam' . ($p['kim'] !== '' ? ' · ' . ky_e($p['kim']) : '') : ky_e($p['kim']) . ' yapıyor' ?></span><?php endforeach; ?></p>
<?php endif; ?>
      <ul class="pk-parca">
<?php foreach ($satirlar as $p): $benimP = $p['kim_id'] === $ben['id'] && $p['kim_id'] !== 0; ?>
        <li class="pp pp--<?= $p['durum'] ?>">
          <span class="pp-ad"><?= ky_e($p['ad']) ?><small><?php
            if ($p['durum'] === 'bosta') echo 'Boşta';
            elseif ($p['durum'] === 'ustlendi') echo $benimP ? 'Sende' : ky_e($p['kim']) . ' yapıyor';
            else echo 'Tamam' . ($p['kim'] !== '' ? ' · ' . ky_e($p['kim']) : ''); ?></small></span>
          <span class="pp-eylem">
<?php if ($p['durum'] === 'bosta'): ?>
            <?= $dugme('ustlen', $o, $p, 'Ben yapıyorum', 'dg--yumusak') ?>
<?php elseif ($p['durum'] === 'ustlendi'): ?>
<?php if ($benimP || $ben['admin']): ?>
            <?= $dugme('tamam', $o, $p, '<svg class="i i-sm"><use href="#i-tik"/></svg>Tamam', 'dg--ana') ?>
            <?= $dugme('geri_al', $o, $p, 'Geri al', 'dg--kucuk dg--sade') ?>
<?php endif; ?>
<?php else: ?>
            <svg class="i pp-tik"><use href="#i-tik"/></svg>
            <?= $dugme('geri_al', $o, $p, 'Geri al', 'dg--kucuk dg--sade') ?>
<?php endif; ?>
          </span>
        </li>
<?php endforeach; ?>
      </ul>
    </article>
<?php
};

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex');
?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex,nofollow">
<meta name="theme-color" content="#ffffff">
<title>İşlerim · KY Home Atölye</title>
<link rel="icon" href="data:,">
<link rel="stylesheet" href="<?= $app('assets/ui/ortak.css') . $v('ortak.css') ?>">
<link rel="stylesheet" href="<?= $app('assets/ui/personel.css') . $v('personel.css') ?>">
</head>
<body>
<script src="<?= $app('assets/ui/ikonlar.js') ?>"></script>
<div class="sayfa" id="sayfa" data-csrf="<?= ky_e(csrf_token()) ?>" data-url="<?= $app('personel.php') ?>">
  <header class="ust" id="ust">
    <span class="av av--e"><?= ky_e(mb_strtoupper(mb_substr($ilkAd, 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
    <div>
      <h1>Merhaba <?= ky_e($ilkAd) ?></h1>
      <p id="ust-ozet"><?= $benimParca > 0 ? 'Üstünde <b>' . $benimParca . ' parça</b> var' . ($benimGec > 0 ? ' · <b class="gec">' . $benimGec . ' sipariş gecikmede</b>' : '') : 'Şu an üstünde iş yok' ?></p>
    </div>
  </header>

  <div class="sekme" id="sekme" role="tablist" aria-label="İşler">
    <button type="button" role="tab" data-sekme="is" class="on" aria-selected="true">İşlerim <b><?= count($islerim) ?></b></button>
    <button type="button" role="tab" data-sekme="biten" aria-selected="false">Bugün bitenler <b><?= count($bugun) ?></b></button>
  </div>

  <div id="icerik">
    <section class="pano" data-pano="is">
      <div class="bas"><h2>İşlerim</h2><span class="say"><?= count($islerim) ?> sipariş</span></div>
<?php if (!$islerim): ?>
      <p class="bos">Üstünde iş yok. Aşağıdaki bekleyen işlerden bir parça seç: “Ben yapıyorum”.</p>
<?php endif; foreach ($islerim as $o) $kart($o, true); ?>

      <div class="bas bas--ikinci"><h2>Bekleyen işler</h2><span class="say"><?= count($bekleyen) ?> sipariş · acil olan en üstte</span></div>
<?php if (!$bekleyen): ?>
      <p class="bos">Boşta parça yok.</p>
<?php endif; foreach ($bekleyenGoster as $o) $kart($o, false); ?>
<?php if (count($bekleyen) > count($bekleyenGoster)): ?>
      <p class="bos">+<?= count($bekleyen) - count($bekleyenGoster) ?> sipariş daha var (acil olanlar yukarıda).</p>
<?php endif; ?>
    </section>

    <section class="pano" data-pano="biten" hidden>
      <div class="bas"><h2>Bugün bitenler</h2><span class="say"><?= count($bugun) ?> parça</span></div>
<?php if (!$bugun): ?>
      <p class="bos">Bugün henüz biten parça yok.</p>
<?php endif; foreach ($bugun as $b): $benim = $b['kadi'] === $ben['kadi']; ?>
      <div class="bt">
        <span class="bt-tik"><svg class="i"><use href="#i-tik"/></svg></span>
        <div class="bt-ad"><b><?= ky_e($b['cift']) ?></b><small><?= ky_e($b['parca']) ?> · <?= ky_e($b['urun']) ?></small></div>
        <div class="bt-kim"><?= $benim ? 'Sen' : ky_e($b['kim']) ?><small><?= ky_e(substr($b['zaman'], 11, 5)) ?></small></div>
<?php if ($benim || $ben['admin']): ?>
        <button type="button" class="dg dg--kucuk dg--sade" data-eylem="geri_al" data-sid="<?= (int)$b['sid'] ?>" data-pid="<?= ky_e($b['pid']) ?>">Geri al</button>
<?php endif; ?>
      </div>
<?php endforeach; ?>
    </section>
  </div>
</div>

<div class="toast" id="toast" role="status" aria-live="polite" hidden><span id="toast-yazi"></span><button type="button" id="toast-geri" class="dg dg--kucuk" hidden>Geri al</button></div>

<nav class="alt-cubuk" aria-label="Alt menü">
  <button type="button" data-sekme="is" class="aktif"><svg class="i"><use href="#i-siparis"/></svg>İşlerim</button>
  <button type="button" data-sekme="biten"><svg class="i"><use href="#i-tik"/></svg>Bitenler</button>
  <a href="<?= $app('modules/atolye/personel.php') ?>"><svg class="i"><use href="#i-sira"/></svg>Klasik</a>
  <a href="<?= $app($ben['admin'] ? 'index.php' : 'logout.php') ?>"><svg class="i"><use href="#i-<?= $ben['admin'] ? 'ev' : 'cikis' ?>"/></svg><?= $ben['admin'] ? 'Panel' : 'Çıkış' ?></a>
</nav>
<script src="<?= $app('assets/ui/gorsel.js') ?>"></script>
<script src="<?= $app('assets/ui/personel.js') . $v('personel.js') ?>"></script>
</body>
</html>
