<?php
// Tum moduller + yonetim araclari (eski dashboard izgarasi). Yalniz admin.
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';

$hedefler = ky_hedefler();
$ayarAraclari = ['ai-hafiza' => 'Marka kuralları, ürün standartları ve modül hafızası.', 'prompt' => 'Ürün, SEO, blog, reklam ve görsel istemleri.',
  'bilgi-deposu' => 'MD/TXT bilgi dosyaları; yapay zekâ ilgili parçaları kullanır.', 'ai-motoru' => 'Yazı, SEO, reklam, blog ve görsel için sağlayıcılar.',
  'resim-temizligi' => 'ikas için yüklenen ürün görsellerini kontrol et ve sil.', 'yedekleme' => 'Veritabanı, modüller ve yüklemeleri ZIP olarak yedekle.',
  'modul-yukleyici' => 'ZIP modül yükle, aktif/pasif yönet.'];
$gruplar = [];
foreach (ky_get_modules_guvenli() as $mod) if ($mod['slug'] !== 'atolye') $gruplar[$mod['group_name'] ?: 'Diğer'][] = $mod;
// Atolye alt sayfalari (kabukta ayri ogeler)
$gruplar['Sipariş'] = [
  ['slug' => 'siparisler', 'title' => 'Siparişler', 'description' => 'Atölye sipariş ekranı: üretim aşamaları, kargo, ayarlar.', 'icon' => 'siparis'],
  ['slug' => 'kargo', 'title' => 'Kargo', 'description' => 'Kargoya hazır siparişler ve mağaza teslimleri.', 'icon' => 'kargo'],
  ['slug' => 'ayarlar', 'title' => 'Sipariş ses ayarları', 'description' => 'Atölye bildirim sesleri.', 'icon' => 'ayar'],
];
$ikonEs = ['atolye' => 'siparis', 'etiket' => 'etiket', 'etiket-studyo' => 'etiket', 'folyo-kesim' => 'makas', 'uretim-otomasyonu' => 'yazici', 'odeme-takvimi' => 'takvim',
  'ikas' => 'urun', 'pazaryeri' => 'katman', 'trendyolEditor' => 'magaza', 'trendyolPanel' => 'magaza', 'pinterest' => 'pinterest', 'blog' => 'not', 'meta' => 'zil', 'urun-asistani' => 'kutu'];
$slugHedef = ['atolye' => 'siparisler', 'trendyolEditor' => 'trendyol-duzenleyici', 'trendyolPanel' => 'trendyol'];
$app = static fn(string $p) => ky_e(ky_app_url($p));

function ky_get_modules_guvenli(): array {
  try { require_once __DIR__ . '/app/module_registry.php'; return ky_get_modules(true); } catch (Throwable $e) { return []; }
}

ky_ui_baslat('Tüm modüller', 'ayar');
?>
  <header class="ust"><div><h1>Tüm modüller</h1><p>Her modül kendi görünüşüyle bu kabuğun içinde açılır.</p></div></header>
  <p class="tasindi">⚙️ Tüm ayarlar artık tek sayfada: <a href="<?= $app('ayarlar.php') ?>">Ayarlar</a> (yapay zekâ modeli, ikas anahtarları, etiket, ödeme kuralları…).</p>
  <style>.tasindi { margin: 0 0 18px; padding: 10px 14px; border: 1px solid var(--cizgi); border-radius: 12px; background: var(--yuzey); font-size: 14px; } .tasindi a { color: var(--marka); font-weight: 700; }</style>
<?php foreach ($gruplar as $g => $liste): ?>
  <div class="bas bolum-baslik"><h2><?= ky_e($g) ?></h2></div>
  <div class="kartlar">
<?php foreach ($liste as $mod):
  $k = $slugHedef[$mod['slug']] ?? $mod['slug'];
  if (!isset($hedefler[$k])) continue;
  $ik = $ikonEs[$mod['slug']] ?? ($g === 'Sipariş' ? $mod['icon'] : 'katman'); ?>
    <a class="kart" href="<?= $app('ac.php?m=' . rawurlencode($k)) ?>"><span class="ak-ik"><?= ky_ui_ikon($ik) ?></span><b><?= ky_e($mod['title']) ?></b><p><?= ky_e($mod['description']) ?></p></a>
<?php endforeach; ?>
  </div>
<?php endforeach; ?>
  <div class="bas bolum-baslik"><h2>Yönetim araçları</h2></div>
  <div class="kartlar">
<?php foreach ($ayarAraclari as $k => $acik): ?>
    <a class="kart" href="<?= $app('ac.php?m=' . $k) ?>"><span class="ak-ik"><?= ky_ui_ikon('ayar') ?></span><b><?= ky_e($hedefler[$k][0]) ?></b><p><?= ky_e($acik) ?></p></a>
<?php endforeach; ?>
  </div>
<?php ky_ui_bitir('ayar');
