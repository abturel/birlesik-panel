<?php
// Etiket araci (16.12.2026): eski etiket sistemi (modules/etiket) yeni panel kabugunda tam sayfa acilir.
// Cizim, sablonlar, cariler ve cikti mantigi degismedi; ?gomulu=1 yalniz gorunum (logo yok, tam genislik, lacivert vurgu).
// Ana sayfa / Etiket & Uretim'den gelen liste on doldurmasi ac.php?m=etiket POST'u ile oturuma yazilir, burada okunur.
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';

ky_ui_baslat('Etiket aracı', 'etiket', ['cerceve' => true, 'alt_aktif' => 'etiket']);
?>
  <iframe class="cerceve" id="cerceve" src="<?= ky_e(ky_app_url('modules/etiket/index.php?gomulu=1')) ?>" title="Etiket aracı"></iframe>
<?php ky_ui_bitir('etiket');
