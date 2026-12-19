<?php
/**
 * AYARLAR — tum ayarlar tek sayfada (Ahmet 18.12.2026). Yalniz yonetici.
 * Liste: app/ayar_kayit.php (yeni ayar eklenince oraya da eklenir). Kucuk ayarlar burada duzenlenir (ayar-api.php, ai-model.php, ikas-yaz.php);
 * modul icindeki buyuk ayar ekranlari cerceve icinde acilir. Adres: ayarlar.php#grup veya #grup/oge.
 */
require __DIR__ . '/app/auth.php';
require_login();
if (!ky_is_admin()) { header('Location: ' . ky_app_url('index.php')); exit; }
require __DIR__ . '/app/ui.php';
require __DIR__ . '/app/ayar_kayit.php';

$app = static fn(string $p) => ky_e(ky_app_url($p));
$csrf = ky_e(csrf_token());
$gruplar = ky_ayar_gruplari();
$ogeler = [];
foreach (ky_ayar_ogeleri() as $o) $ogeler[$o['grup']][] = $o;
$v = static fn(string $f) => '?v=' . (int)@filemtime(__DIR__ . '/' . $f);

/** Dogrudan duzenlenen kartlarin govdesi. */
$kart = static function (string $id) use ($app, $csrf): string {
  return match ($id) {
    'sistem-durum' => '<div class="ay-k" data-k="sistem"><p class="ay-not">Yükleniyor…</p></div>',
    'ikas-baglanti' => '<div class="ay-k" data-k="ikas"><p class="ay-not">Yükleniyor…</p></div>',
    'ikas-yaz' => '<div id="ikas-yaz" data-api="' . $app('ikas-yaz.php') . '" data-csrf="' . $csrf . '"><div class="iy-govde"><p class="ay-not">Yükleniyor…</p></div></div>',
    'ai-model' => '<div id="ai-ayar" data-api="' . $app('ai-model.php') . '" data-csrf="' . $csrf . '"><p class="ai-uyari" hidden></p>'
      . '<div class="ai-satir"><label>Model<select name="model" disabled><option>Yükleniyor…</option></select></label>'
      . '<button type="button" class="dg dg--ana" data-ai="kaydet" disabled>Kaydet</button><button type="button" class="dg dg--sade" data-ai="yenile">Listeyi yenile</button></div><p class="ai-not"></p></div>',
    'hazir-metin' => '<div class="ay-k" data-k="hazir"><p class="ay-not">Yükleniyor…</p></div>',
    'etiket-kapasite' => '<div class="ay-k" data-k="kapasite"><p class="ay-not">Yükleniyor…</p></div>',
    'odeme-kural' => '<div class="ay-k" data-k="odeme"><p class="ay-not">Yükleniyor…</p></div>',
    'telegram' => '<div class="ay-k" data-k="telegram"><p class="ay-not">Yükleniyor…</p></div>',
    'kargo' => '<div id="kargo-ayar" data-api="' . $app('kargo-api.php') . '" data-csrf="' . $csrf . '"><div class="kg-govde"><p class="ay-not">Yükleniyor…</p></div></div>',
    'oa-sablon' => '<div class="ay-oa" data-k="oa"><p class="ay-not">Yükleniyor…</p></div>',
    default => '',
  };
};

ky_ui_baslat('Ayarlar', 'ayar');
?>
  <link rel="stylesheet" href="<?= $app('assets/ui/ayarlar.css') . $v('assets/ui/ayarlar.css') ?>">
  <header class="ust"><div><h1>Ayarlar</h1><p>Panelin bütün ayarları burada. Soldan bir grup seç ya da ara.</p></div></header>
  <div class="ay-ara"><?= ky_ui_ikon('ara') ?><input type="search" id="ay-ara" placeholder="Ayar ara… (ör. model, ikas, ertele, font)" autocomplete="off" aria-label="Ayar ara"></div>
  <div class="ay" id="ay" data-api="<?= $app('ayar-api.php') ?>" data-csrf="<?= $csrf ?>" data-kok="<?= $app('') ?>">
    <nav class="ay-gruplar" aria-label="Ayar grupları">
<?php foreach ($gruplar as $g => [$ad, $ikon]): ?>
      <button type="button" data-grup="<?= ky_e($g) ?>"><?= ky_ui_ikon($ikon) ?><span><?= ky_e($ad) ?></span><small><?= count($ogeler[$g] ?? []) ?></small></button>
<?php endforeach; ?>
    </nav>
    <div class="ay-icerik">
      <p class="ay-sonuc" hidden></p>
<?php foreach ($gruplar as $g => [$ad, $ikon, $acik]): ?>
      <section class="ay-grup" data-grup="<?= ky_e($g) ?>" hidden>
        <div class="ay-grup-bas"><h2><?= ky_e($ad) ?></h2><p><?= ky_e($acik) ?></p></div>
<?php foreach ($ogeler[$g] ?? [] as $o): $ara = mb_strtolower($o['baslik'] . ' ' . $o['aciklama'] . ' ' . ($o['ara'] ?? '') . ' ' . $ad, 'UTF-8'); ?>
        <article class="ay-oge" id="o-<?= ky_e($o['id']) ?>" data-ara="<?= ky_e($ara) ?>">
          <div class="ay-oge-bas"><div><h3><?= ky_e($o['baslik']) ?></h3><p><?= ky_e($o['aciklama']) ?></p></div>
<?php if ($o['tur'] === 'gom'): ?>
            <div class="ay-oge-dg"><button type="button" class="dg" data-gom="<?= $app($o['src']) ?>" data-tikla="<?= ky_e($o['tikla'] ?? '') ?>">Aç</button><a class="dg dg--sade" href="<?= $app($o['src']) ?>" target="_blank" rel="noopener" aria-label="Yeni sekmede aç"><?= ky_ui_ikon('ok', 'i-sm') ?></a></div>
<?php endif; ?>
          </div>
<?php if ($o['tur'] === 'kart'): ?>
          <?= $kart($o['id']) ?>
<?php else: ?>
          <div class="ay-cerceve" hidden></div>
<?php endif; ?>
        </article>
<?php endforeach; ?>
      </section>
<?php endforeach; ?>
    </div>
  </div>
  <link rel="stylesheet" href="<?= $app('assets/ui/ozel-alan.css') . $v('assets/ui/ozel-alan.css') ?>">
  <script src="<?= $app('assets/ui/ozel-alan.js') . $v('assets/ui/ozel-alan.js') ?>" defer></script>
  <script src="<?= $app('assets/ui/ayarlar.js') . $v('assets/ui/ayarlar.js') ?>" defer></script>
  <script src="<?= $app('assets/ui/ai-model-ayar.js') . $v('assets/ui/ai-model-ayar.js') ?>" defer></script>
  <script src="<?= $app('assets/ui/ikas-yaz-ayar.js') . $v('assets/ui/ikas-yaz-ayar.js') ?>" defer></script>
  <link rel="stylesheet" href="<?= $app('assets/ui/kargo.css') . $v('assets/ui/kargo.css') ?>">
  <script src="<?= $app('assets/ui/kargo-ayar.js') . $v('assets/ui/kargo-ayar.js') ?>" defer></script>
<?php ky_ui_bitir('ayar');
