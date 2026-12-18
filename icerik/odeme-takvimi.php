<?php
// Odeme takvimi (yeni tasarim, 16.12.2026). Veri ve isleyis degismedi: modules/odeme-takvimi/api.php (ayni uc, ayni CSRF belirteci).
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';
$v = static fn(string $f): string => '?v=' . (int)@filemtime(__DIR__ . '/assets/ui/' . $f);
$app = static fn(string $p): string => ky_e(ky_app_url($p));

ky_ui_baslat('Ödeme takvimi', 'odeme', ['alt_aktif' => 'odeme-takvimi']);
?>
  <link rel="stylesheet" href="<?= $app('assets/ui/liste.css') . $v('liste.css') ?>">
  <link rel="stylesheet" href="<?= $app('assets/ui/odeme-takvimi.css') . $v('odeme-takvimi.css') ?>">
  <header class="ust">
    <div><h1>Ödeme takvimi</h1><p>Kart, kredi ve firma ödemeleri tek bakışta</p></div>
    <div class="ls-ust-eylem">
      <button type="button" class="dg" id="od-yenile">Yenile</button>
      <button type="button" class="dg dg--ana" id="od-ekle"><?= ky_ui_ikon('arti') ?>Ödeme ekle</button>
    </div>
  </header>

  <section class="ls-kutu" id="od-kurulum" hidden>
    <h2>Ödeme takvimini başlat</h2>
    <p class="lp-metin">Bu modülün ödeme tablolarını mevcut veritabanında oluşturur.</p>
    <p><button type="button" class="dg dg--ana" id="od-kur">Kurulumu tamamla</button></p>
  </section>

  <div id="od-ana" hidden>
    <div class="ls-ozet" id="od-ozet" aria-live="polite"></div>

    <div class="ls-arac">
      <div class="od-ay" role="group" aria-label="Ay seçici">
        <button type="button" class="dg dg--sade dg--ikon" id="od-onceki" aria-label="Önceki ay">‹</button>
        <strong id="od-ay-ad"></strong>
        <button type="button" class="dg dg--sade dg--ikon" id="od-sonraki" aria-label="Sonraki ay">›</button>
        <button type="button" class="dg dg--kucuk" id="od-bugun">Bugün</button>
        <input type="month" class="ls-filtre" id="od-ay-sec" min="2000-01" max="2100-12" aria-label="Aya git">
      </div>
      <div class="sekme" role="tablist" aria-label="Para durumu" id="od-sekme">
        <button type="button" role="tab" data-sekme="bekleyen" class="on" aria-selected="true">Bekleyen</button>
        <button type="button" role="tab" data-sekme="gecikmis" aria-selected="false">Gecikmiş</button>
        <button type="button" role="tab" data-sekme="odenen" aria-selected="false">Ödenen</button>
        <button type="button" role="tab" data-sekme="tum" aria-selected="false">Tümü</button>
      </div>
      <div class="sekme" role="tablist" aria-label="Görünüm" id="od-gorunum">
        <button type="button" role="tab" data-gor="liste" class="on" aria-selected="true">Liste</button>
        <button type="button" role="tab" data-gor="takvim" aria-selected="false">Takvim</button>
      </div>
    </div>
    <div class="ls-arac">
      <select class="ls-filtre" id="od-tur" aria-label="Ödeme türü">
        <option value="">Tüm türler</option><option value="card">Kredi kartı</option><option value="loan">Kredi</option><option value="supplier">Firma</option><option value="tedarikci">Tedarikçi (fatura/çek)</option><option value="other">Diğer</option>
      </select>
      <label class="ls-ara"><?= ky_ui_ikon('ara') ?><input type="search" id="od-ara" placeholder="Ödeme veya firma ara…" aria-label="Ödemelerde ara"></label>
    </div>
    <p class="ls-durum" id="od-durum"></p>

    <div id="od-liste-kok">
      <div class="ls-baslik od-baslik" aria-hidden="true"><span>Tarih</span><span>Ödeme</span><span>Tür</span><span class="ls-k--sag">Tutar</span><span>Durum</span><span></span></div>
      <ol class="ls-liste od-liste" id="od-liste"></ol>
    </div>
    <div id="od-takvim-kok" hidden>
      <div class="od-takvim" id="od-takvim"></div>
      <h3 class="ls-grup" id="od-gun-baslik"></h3>
      <ol class="ls-liste od-liste od-liste--gun" id="od-gun"></ol>
    </div>
    <p class="ls-yukleniyor" id="od-yuk">Yükleniyor…</p>
    <p class="ls-bos" id="od-bos" hidden>Bu görünümde ödeme yok.</p>
  </div>

  <script src="<?= $app('assets/ui/liste.js') . $v('liste.js') ?>"></script>
  <script>window.OD = { api: <?= json_encode(ky_app_url('modules/odeme-takvimi/api.php')) ?>, csrf: <?= json_encode(csrf_token()) ?>, tedApi: <?= json_encode(ky_app_url('tedarikciler.php?api=takvim')) ?> };</script>
  <script src="<?= $app('assets/ui/odeme-takvimi.js') . $v('odeme-takvimi.js') ?>"></script>
<?php ky_ui_bitir('odeme');
