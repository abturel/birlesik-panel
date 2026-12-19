<?php
/**
 * Ortak yonetim kabugu (yalniz admin): sol menu, telefonda alt sekme cubugu, "Menu" sayfasi.
 * Tasarim kaynagi: tasarim/ortak.css + ikonlar.js (assets/ui/). Modul sayfalari kendi gorunusuyle
 * ac.php kabugunun icinde acilir (modullere dokunulmaz).
 *
 *   ky_ui_baslat('Baslik', 'siparisler');   // ... govde ...   ky_ui_bitir();
 */
require_once __DIR__ . '/ana_veri.php';

/** Kabuk icinde acilabilen hedefler: anahtar => [baslik, yol(icerik'e gore)]. Yol listesi sabit; kullanicidan gelmez. */
function ky_hedefler(): array {
  static $h = null;
  if ($h !== null) return $h;
  $h = [
    'siparisler'        => ['Siparişler', 'modules/atolye/index.php'],
    'personel'          => ['Personel', 'modules/atolye/index.php'],
    'malzeme'           => ['Malzeme eksikleri', 'modules/atolye/index.php'],
    'emanet'            => ['Emanetler', 'modules/atolye/index.php'],
    'duyurular'         => ['Duyurular', 'modules/atolye/duyurular_yonet.php'],
    'ses'               => ['Ses & motivasyon', 'modules/atolye/ses_yonetimi.php'],
    'atolye-odemeler'   => ['Atölye taksitleri', 'modules/atolye/odemeler.php'],
    'kargo'             => ['Kargo', 'modules/atolye/kargo.php'],
    'ayarlar'           => ['Ayarlar', 'modules/atolye/ayarlar.php'],
    'etiket'            => ['Etiket', 'modules/etiket/index.php'],
    'folyo-kesim'       => ['Çiçek-Çikolata Folyo Stüdyosu', 'modules/folyo-kesim/index.php?studyo=cicek_cikolata'],
    'folyo-tepsi'       => ['Tepsi Folyo Stüdyosu', 'modules/folyo-kesim/index.php?studyo=tepsi'],
    'etiket-studyo'     => ['Etiket stüdyosu', 'modules/etiket-studyo/index.php'],
    'uretim-otomasyonu' => ['Üretim otomasyonu', 'modules/uretim-otomasyonu/index.php'],
    'odeme-takvimi'     => ['Ödemeler', 'modules/odeme-takvimi/index.php'],
    'ikas'              => ['ikas', 'modules/ikas/index.html'],
    'trendyol'          => ['Trendyol', 'modules/trendyol/panel-v2.html'],
    'trendyol-duzenleyici' => ['Trendyol düzenleyici', 'modules/trendyol/urun-duzenleyici.html'],
    'pinterest'         => ['Pinterest', 'modules/pinterest/index.php'],
    'blog'              => ['Blog', 'modules/blog/index.html'],
    'urun-asistani'     => ['Ürün asistanı', 'modules/urun-asistani/index.php'],
    'meta'              => ['Meta reklam', 'modules/meta/index.html'],
    'pazaryeri'         => ['Pazaryeri dönüştürücü', 'modules/pazaryeri/index.html'],
    'ai-hafiza'         => ['AI hafıza sistemi', 'admin/memory.php'],
    'prompt'            => ['Prompt merkezi', 'admin/prompts.php'],
    'bilgi-deposu'      => ['Bilgi deposu', 'admin/knowledge.php'],
    'ai-motoru'         => ['Merkezi AI motoru', 'admin/ai.php'],
    'resim-temizligi'   => ['Resim temizliği', 'admin/images.php'],
    'yedekleme'         => ['Sistem yedekleme', 'admin/backup.php'],
    'modul-yukleyici'   => ['Modül yükleyici', 'admin/modules.php'],
  ];
  return $h;
}

/** Menu agaci. aktif: ana | siparisler | etiket | kargo | odeme | urun | personel | ayar */
function ky_ui_menu(): array {
  $ac = static fn(string $k) => ky_app_url('ac.php?m=' . $k);
  return [
    ['id' => 'ana', 'ad' => 'Ana sayfa', 'ikon' => 'ev', 'href' => ky_app_url('index.php')],
    ['id' => 'siparisler', 'ad' => 'Siparişler', 'ikon' => 'siparis', 'href' => ky_app_url('siparisler.php'), 'say' => 'geciken', 'alt' => [
      ['k' => 'gonderilenler', 'ad' => 'Gönderilenler', 'href' => ky_app_url('gonderilenler.php')],
      ['k' => 'rapor', 'ad' => 'Raporlar', 'href' => ky_app_url('raporlar.php')],
      ['k' => 'gecmis', 'ad' => 'Değişiklik geçmişi', 'href' => ky_app_url('gecmis.php')],
    ]],
    ['id' => 'etiket', 'ad' => 'Etiket & Üretim', 'ikon' => 'etiket', 'href' => ky_app_url('etiket-uretim.php'), 'say' => 'etiket', 'alt' => [
      ['k' => 'etiket', 'ad' => 'Etiket aracı', 'href' => ky_app_url('etiket-araci.php')],
      ['k' => 'folyo-tepsi', 'ad' => 'Tepsi folyo stüdyosu'],
      ['k' => 'folyo-kesim', 'ad' => 'Çiçek-çikolata folyo stüdyosu'],
      ['k' => 'folyo-turler', 'ad' => 'Folyo türleri', 'href' => ky_app_url('folyo-turler.php')],
      ['k' => 'etiket-studyo', 'ad' => 'Etiket stüdyosu'],
      ['k' => 'uretim-otomasyonu', 'ad' => 'Üretim otomasyonu', 'not' => 'geliştirilecek'],
    ]],
    ['id' => 'kargo', 'ad' => 'Kargo', 'ikon' => 'kargo', 'href' => ky_app_url('kargo.php'), 'say' => 'hazir', 'alt' => [
      ['k' => 'kargo', 'ad' => 'Paketleme ve teslim', 'href' => ky_app_url('kargo.php')],
      ['k' => 'kargoya-verilenler', 'ad' => 'Kargoya verilenler', 'href' => ky_app_url('kargoya-verilenler.php')],
    ]],
    ['id' => 'odeme', 'ad' => 'Ödemeler', 'ikon' => 'odeme', 'href' => ky_app_url('odeme-takvimi.php'), 'alt' => [
      ['k' => 'odeme-takvimi', 'ad' => 'Ödeme takvimi', 'href' => ky_app_url('odeme-takvimi.php')],
      ['k' => 'tedarikciler', 'ad' => 'Tedarikçiler', 'href' => ky_app_url('tedarikciler.php')],
      ['k' => 'atolye-odemeler', 'ad' => 'Atölye taksitleri', 'href' => ky_app_url('taksitler.php')],
    ]],
    ['id' => 'urun', 'ad' => 'Ürün & İçerik', 'ikon' => 'urun', 'href' => $ac('ikas'), 'alt' => [
      ['k' => 'urun-ekle', 'ad' => 'Yeni ürün', 'href' => ky_app_url('urun-ekle.php')],
      ['k' => 'ikas', 'ad' => 'ikas'],
      ['k' => 'ikas-siparis', 'ad' => 'ikas siparişleri', 'href' => ky_app_url('ikas.php')],
      ['k' => 'ikas-urun', 'ad' => 'Ürün eşleme', 'href' => ky_app_url('ikas-urunler.php')],
      ['k' => 'trendyol', 'ad' => 'Trendyol'],
      ['k' => 'sosyal', 'ad' => 'Sosyal medya', 'href' => ky_app_url('sosyal.php')],
      ['k' => 'pinterest', 'ad' => 'Pinterest'],
      ['k' => 'blog', 'ad' => 'Blog'],
      ['k' => 'urun-asistani', 'ad' => 'Ürün asistanı'],
    ]],
    ['id' => 'personel', 'ad' => 'Personel', 'ikon' => 'personel', 'href' => $ac('personel'), 'alt' => [
      ['k' => 'personel', 'ad' => 'Kullanıcılar'],
      ['k' => 'malzeme', 'ad' => 'Malzeme eksikleri', 'href' => ky_app_url('malzeme.php')],
      ['k' => 'emanet', 'ad' => 'Emanetler', 'href' => ky_app_url('emanetler.php')],
      ['k' => 'duyurular', 'ad' => 'Duyurular', 'href' => ky_app_url('duyurular.php')],
      ['k' => 'monitor', 'ad' => 'Atölye ekranı', 'href' => ky_app_url('monitor_ayar.php')],
      ['k' => 'ses', 'ad' => 'Ses & motivasyon'],
    ]],
    ['id' => 'ayar', 'ad' => 'Ayarlar', 'ikon' => 'ayar', 'href' => ky_app_url('ayarlar.php')],
  ];
}

/** Ayarlar sayfasinin icinde (iframe) acilan sayfa: ?gomulu=1 -> menu/alt cubuk gizli, odeme bari yok. */
function ky_ui_gomulu(): bool { return ($_GET['gomulu'] ?? '') === '1'; }

function ky_ui_ikon(string $ad, string $sinif = ''): string {
  return '<svg class="i' . ($sinif !== '' ? ' ' . ky_e($sinif) : '') . '" aria-hidden="true"><use href="#i-' . ky_e($ad) . '"/></svg>';
}

function ky_ui_sayaclar(): array {
  try { $o = ky_ana_veri()['ozet']; } catch (Throwable $e) { return []; }
  $et = count(ky_etiket_bekleyenler(ky_ana_veri()['sip']));
  return ['geciken' => $o['geciken'], 'etiket' => $et, 'hazir' => $o['hazir']];
}

function ky_ui_baslat(string $baslik, string $aktif, array $opt = []): void {
  $oturum = (string)($_SESSION['ad'] ?? $_SESSION['kadi'] ?? 'Yönetici');
  $say = ky_ui_sayaclar();
  $cerceve = !empty($opt['cerceve']);
  $gomulu = ky_ui_gomulu();
  $altAktif = (string)($opt['alt_aktif'] ?? '');
  $v = '?v=' . (int)@filemtime(__DIR__ . '/../assets/ui/kabuk.css');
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
<title><?= ky_e($baslik) ?> · KY Home Atölye</title>
<link rel="icon" href="data:,">
<link rel="stylesheet" href="<?= ky_e(ky_app_url('assets/ui/ortak.css')) . '?v=' . (int)@filemtime(__DIR__ . '/../assets/ui/ortak.css') ?>">
<link rel="stylesheet" href="<?= ky_e(ky_app_url('assets/ui/kabuk.css')) . $v ?>">
</head>
<body class="<?= trim(($cerceve ? 'kb-cerceve' : '') . ($gomulu ? ' kb-gomulu' : '')) ?>">
<?php // Odeme uyarisi (yalniz yonetici): ust bar + zorunlu islem penceresi. Hata sayfayi bozmaz. Gomulu (Ayarlar icindeki cerceve) sayfada tekrar gosterilmez.
  if (ky_is_admin() && !$gomulu) { try { require_once __DIR__ . '/odeme_uyari.php'; echo ou_kabuk_html(); } catch (Throwable $e) { error_log('odeme uyari: ' . $e->getMessage()); } } ?>
<script src="<?= ky_e(ky_app_url('assets/ui/ikonlar.js')) ?>"></script>
<div class="kabuk">

<nav class="yan" aria-label="Ana menü">
  <a class="logo" href="<?= ky_e(ky_app_url('index.php')) ?>"><span class="logo-isaret">KY</span><span><b>KY Home</b><small>Atölye paneli</small></span></a>
<?php foreach (ky_ui_menu() as $m): $act = $m['id'] === $aktif; ?>
  <a class="men<?= $act ? ' aktif' : '' ?>" href="<?= ky_e($m['href']) ?>"<?= $act ? ' aria-current="page"' : '' ?>><?= ky_ui_ikon($m['ikon']) ?><?= ky_e($m['ad']) ?><?php
    if (!empty($m['say']) && !empty($say[$m['say']])): ?><span class="sayac<?= $m['say'] === 'geciken' ? ' sayac--gec' : '' ?>"><?= (int)$say[$m['say']] ?></span><?php endif; ?></a>
<?php if (!empty($m['alt']) && $act): // alt menu yalniz acik bolumde (yan menu kisa kalsin; telefonda Menu sayfasi hepsini gosterir) ?>
  <div class="alt-men">
<?php foreach ($m['alt'] as $a): ?>
    <a href="<?= ky_e($a['href'] ?? ky_app_url('ac.php?m=' . $a['k'])) ?>"<?= $altAktif === $a['k'] ? ' class="on"' : '' ?>><?= ky_e($a['ad']) ?><?php if (!empty($a['not'])): ?><span class="not"><?= ky_e($a['not']) ?></span><?php endif; ?></a>
<?php endforeach; ?>
  </div>
<?php endif; endforeach; ?>
  <div class="yan-alt">
    <span class="av av--a"><?= ky_e(mb_strtoupper(mb_substr($oturum, 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
    <div><b><?= ky_e($oturum) ?></b><span>Yönetici</span></div>
    <a class="dg dg--sade dg--ikon" href="<?= ky_e(ky_app_url('logout.php')) ?>" aria-label="Çıkış"><?= ky_ui_ikon('cikis') ?></a>
  </div>
</nav>

<main class="ana">
<?php
}

function ky_ui_bitir(string $aktif = ''): void {
  $say = ky_ui_sayaclar();
  $tab = static fn(string $id, string $ad, string $ikon, string $href) =>
    '<a class="' . ($id === $aktif ? 'aktif' : '') . '" href="' . ky_e($href) . '">' . ky_ui_ikon($ikon) . ky_e($ad) . '</a>';
  ?>
</main>
</div>

<nav class="alt-cubuk" aria-label="Alt menü">
  <?= $tab('ana', 'Ana sayfa', 'ev', ky_app_url('index.php')) ?>
  <?= $tab('siparisler', 'Siparişler', 'siparis', ky_app_url('siparisler.php')) ?>
  <a class="orta<?= $aktif === 'etiket' ? ' aktif' : '' ?>" href="<?= ky_e(ky_app_url('etiket-uretim.php')) ?>" aria-label="Etiket çıkar<?= !empty($say['etiket']) ? ', ' . (int)$say['etiket'] . ' bekliyor' : '' ?>"><i><?= ky_ui_ikon('etiket', 'i-lg') ?><?php if (!empty($say['etiket'])): ?><em><?= (int)$say['etiket'] ?></em><?php endif; ?></i>Etiket</a>
  <?= $tab('kargo', 'Kargo', 'kargo', ky_app_url('kargo.php')) ?>
  <button type="button" class="<?= in_array($aktif, ['odeme', 'urun', 'personel', 'ayar'], true) ? 'aktif' : '' ?>" id="menu-ac" aria-haspopup="dialog" aria-controls="menu-sayfa"><?= ky_ui_ikon('menu') ?>Menü</button>
</nav>

<div class="menu-sayfa" id="menu-sayfa" role="dialog" aria-modal="true" aria-label="Menü" hidden>
  <div class="menu-ust"><b>Menü</b><button type="button" class="dg dg--sade dg--ikon" id="menu-kapat" aria-label="Kapat"><?= ky_ui_ikon('arti') ?></button></div>
  <div class="menu-ic">
<?php foreach (ky_ui_menu() as $m): ?>
    <a class="men" href="<?= ky_e($m['href']) ?>"><?= ky_ui_ikon($m['ikon']) ?><?= ky_e($m['ad']) ?></a>
<?php foreach ($m['alt'] ?? [] as $a): ?>
    <a class="men men--alt" href="<?= ky_e($a['href'] ?? ky_app_url('ac.php?m=' . $a['k'])) ?>"><?= ky_e($a['ad']) ?><?php if (!empty($a['not'])): ?><span class="not"><?= ky_e($a['not']) ?></span><?php endif; ?></a>
<?php endforeach; endforeach; ?>
    <a class="men" href="<?= ky_e(ky_app_url('logout.php')) ?>"><?= ky_ui_ikon('cikis') ?>Çıkış</a>
  </div>
</div>
<script>
(function () {
  var s = document.getElementById('menu-sayfa'), a = document.getElementById('menu-ac'), k = document.getElementById('menu-kapat');
  if (!s || !a) return;
  function ac(v) { s.hidden = !v; document.documentElement.classList.toggle('menu-acik', v); if (v) k.focus(); else a.focus(); }
  a.addEventListener('click', function () { ac(true); });
  k.addEventListener('click', function () { ac(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !s.hidden) ac(false); });
})();
</script>
</body>
</html>
<?php
}
