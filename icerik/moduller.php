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

ky_ui_baslat('Ayarlar ve tüm modüller', 'ayar');
?>
  <header class="ust"><div><h1>Ayarlar ve tüm modüller</h1><p>Her modül kendi görünüşüyle bu kabuğun içinde açılır.</p></div></header>
  <section class="ai-ayar" id="ai-ayar" data-api="<?= $app('ai-model.php') ?>" data-csrf="<?= ky_e(csrf_token()) ?>">
    <div class="ai-ayar-bas"><span class="ak-ik"><?= ky_ui_ikon('ayar') ?></span><div><b>Yapay zekâ modeli</b><p>Ürün içeriği, sosyal medya, etiket stüdyosu, ürün asistanı, blog, Meta, Trendyol ve ikas modülleri bu modeli kullanır. Model kaldırılırsa sistem otomatik olarak yedek modele geçer.</p></div></div>
    <p class="ai-uyari" hidden></p>
    <div class="ai-satir"><label>Model<select name="model" disabled><option>Yükleniyor…</option></select></label>
      <button type="button" class="dg dg--ana" data-ai="kaydet" disabled>Kaydet</button><button type="button" class="dg dg--sade" data-ai="yenile">Listeyi yenile</button></div>
    <p class="ai-not"></p>
  </section>
  <?php if (ky_is_admin()): ?>
  <section class="ai-ayar" id="ikas-yaz" data-api="<?= $app('ikas-yaz.php') ?>" data-csrf="<?= ky_e(csrf_token()) ?>">
    <div class="ai-ayar-bas"><span class="ak-ik"><?= ky_ui_ikon('urun') ?></span><div><b>ikas ürün yazma anahtarı</b><p>Yeni ürün ekranındaki “ikas'a gönder” için. ikas'ta açtığın <b>ayrı özel uygulamanın</b> Client ID ve Client Secret'ı. Şifreli saklanır, kaydettikten sonra gösterilmez. Sipariş okuma anahtarı bundan etkilenmez. Ürünler ikas'ta <b>gizli</b> açılır.</p></div></div>
    <div class="iy-govde"><p class="ai-not">Yükleniyor…</p></div>
  </section>
  <script src="<?= $app('assets/ui/ikas-yaz-ayar.js') ?>" defer></script>
  <?php endif; ?>
  <style>
    .iy-bant { margin: 12px 0 0; padding: 9px 12px; border-radius: 10px; background: #fff7ed; border: 1px solid var(--bugun-cizgi); color: var(--bugun); font-size: 13px; font-weight: 600; }
    .iy-durum { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-top: 12px; }
    .iy-durum small { color: var(--soluk); }
    .iy-acik { background: #e0e7ff; color: #1e3a8a; font-weight: 700; }
    .iy-test { margin-top: 12px; padding: 10px 12px; border: 1px solid var(--cizgi); border-radius: 10px; font-size: 13px; }
    .iy-test ul { margin: 6px 0; padding-left: 18px; } .iy-test p { margin: 4px 0 0; color: var(--soluk); }
    .iy-kotu { color: #b91c1c; }
    .iy-form { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; margin-top: 14px; }
    .iy-form > b { flex-basis: 100%; font-size: 13.5px; }
    .iy-form label, .iy-stok { display: flex; flex-direction: column; gap: 4px; font-size: 12.5px; font-weight: 600; color: var(--yazi-2); flex: 1 1 220px; max-width: 340px; }
    .iy-form input, .iy-stok input { font: 14px var(--font); padding: 9px 10px; border: 1px solid var(--cizgi-2); border-radius: var(--k-sm); background: var(--yuzey); }
    .iy-stok { flex: 0 1 150px; }
    .iy-satir { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--cizgi); }
    .iy-anahtar { display: flex; gap: 8px; align-items: center; font-weight: 600; font-size: 14px; padding: 8px 0; }
    .iy-anahtar input { width: 18px; height: 18px; accent-color: #1e3a8a; }
    .iy-msj { margin: 10px 0 0; font-size: 13px; font-weight: 600; }
    .ai-ayar { background: var(--yuzey); border: 1px solid var(--cizgi); border-radius: 16px; padding: 16px 18px; margin: 0 0 22px; box-shadow: var(--golge); }
    .ai-ayar-bas { display: flex; gap: 12px; align-items: flex-start; }
    .ai-ayar-bas p { margin: 2px 0 0; color: var(--soluk); font-size: 13px; }
    .ai-satir { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; margin-top: 12px; }
    .ai-satir label { display: flex; flex-direction: column; gap: 4px; font-size: 12.5px; font-weight: 600; color: var(--yazi-2); flex: 1 1 260px; max-width: 420px; }
    .ai-satir select { font: 14px var(--font); padding: 9px 10px; border: 1px solid var(--cizgi-2); border-radius: var(--k-sm); background: var(--yuzey); }
    .ai-not { margin: 8px 0 0; font-size: 12.5px; color: var(--soluk); }
    .ai-uyari { margin: 12px 0 0; padding: 10px 12px; border-radius: 10px; background: #fff7ed; border: 1px solid var(--bugun-cizgi); color: var(--bugun); font-size: 13.5px; font-weight: 600; display: flex; gap: 10px; align-items: center; }
    .ai-uyari[hidden] { display: none; }
    .ai-uyari button { margin-left: auto; }
  </style>
  <script>
  (function () {
    var k = document.getElementById('ai-ayar'), API = k.getAttribute('data-api'), CSRF = k.getAttribute('data-csrf');
    var sel = k.querySelector('select'), kay = k.querySelector('[data-ai=kaydet]'), not = k.querySelector('.ai-not'), uy = k.querySelector('.ai-uyari');
    function e(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
    function iste(yol, govde) {
      return fetch(API + '?api=' + yol, govde ? { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF }, body: JSON.stringify(govde) } : { credentials: 'same-origin' })
        .then(function (r) { return r.json().then(function (j) { if (!r.ok || !j.ok) throw new Error(j.hata || 'İşlem yapılamadı.'); return j; }); });
    }
    function ciz(d) {
      var l = d.liste || [], var_ = l.some(function (m) { return m.id === d.model; });
      var sec = (var_ || !l.length ? '' : '<option value="' + e(d.model) + '" selected>' + e(d.model) + ' (kullanılamıyor)</option>') +
        l.map(function (m) { var kucuk = /mini|nano/.test(m.id);
          return '<option value="' + e(m.id) + '"' + (m.id === d.model ? ' selected' : '') + '>' + e(m.id) + (m.id === d.varsayilan ? ' — önerilen' : kucuk ? ' (küçük sınıf)' : '') + ' · ' + e(m.tarih) + '</option>'; }).join('');
      sel.innerHTML = sec || '<option value="' + e(d.model) + '">' + e(d.model) + '</option>'; sel.disabled = !l.length; kay.disabled = true;
      not.textContent = d.liste_hata ? d.liste_hata : 'Seçili: ' + d.model + ' · Önerilen: ' + d.varsayilan + ' (ucuz, metin + görsel). Otomatik yedek sırası: ' + d.yedekler.join(' → ') + '.';
      if (d.uyari) { uy.hidden = false; uy.innerHTML = '<span>⚠ ' + e(d.uyari.metin) + ' <small>(' + e(d.uyari.zaman) + ')</small></span><button type="button" class="dg dg--kucuk dg--sade" data-ai="kapat">Tamam</button>'; }
      else uy.hidden = true;
    }
    function hata(x) { not.textContent = x.message; }
    sel.addEventListener('change', function () { kay.disabled = false; });
    k.addEventListener('click', function (ev) {
      var b = ev.target.closest('[data-ai]'); if (!b) return; var i = b.getAttribute('data-ai'); b.disabled = true;
      var p = i === 'kaydet' ? iste('kaydet', { model: sel.value }) : i === 'yenile' ? iste('yenile', {}) : iste('uyari_kapat', {});
      p.then(function (d) { ciz(d); if (i === 'kaydet') not.textContent = 'Kaydedildi: ' + d.model + '. Tüm modüller bu modeli kullanacak.'; }).catch(hata).then(function () { if (i !== 'kaydet') b.disabled = false; });
    });
    iste('durum').then(ciz).catch(hata);
  })();
  </script>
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
