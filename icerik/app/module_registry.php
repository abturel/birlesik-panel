<?php
require_once __DIR__ . '/db.php';
function ky_default_modules(): array {
  return [
    ['slug'=>'ikas','title'=>'İkas Ürün Fabrikası','description'=>'Şablon seç, başlık/fiyat/resim gir, yeni ürün çıktısı al.','group_name'=>'Ürün & Pazaryeri','icon'=>'🌸','entry_path'=>'modules/ikas/index.html','is_active'=>1,'sort_order'=>10,'is_core'=>1],
    ['slug'=>'trendyolEditor','title'=>'Trendyol Düzenleyici','description'=>'Ürün başlık ve açıklamalarını düzenle.','group_name'=>'Ürün & Pazaryeri','icon'=>'🛒','entry_path'=>'modules/trendyol/urun-duzenleyici.html','is_active'=>1,'sort_order'=>20,'is_core'=>1],
    ['slug'=>'trendyolPanel','title'=>'Trendyol Panel','description'=>'Trendyol satıcı paneli arayüzü.','group_name'=>'Ürün & Pazaryeri','icon'=>'📦','entry_path'=>'modules/trendyol/panel-v2.html','is_active'=>1,'sort_order'=>30,'is_core'=>1],
    ['slug'=>'pazaryeri','title'=>'Pazaryeri Dönüştürücü','description'=>'Ürünleri farklı pazaryeri formatlarına hazırla.','group_name'=>'Ürün & Pazaryeri','icon'=>'🔁','entry_path'=>'modules/pazaryeri/index.html','is_active'=>1,'sort_order'=>40,'is_core'=>1],
    ['slug'=>'meta','title'=>'Meta Reklam','description'=>'Reklam metni ve kreatif pipeline.','group_name'=>'İçerik & Reklam','icon'=>'📣','entry_path'=>'modules/meta/index.html','is_active'=>1,'sort_order'=>50,'is_core'=>1],
    ['slug'=>'blog','title'=>'Blog Modülü','description'=>'SEO blog ve HTML içerik üretimi.','group_name'=>'İçerik & Reklam','icon'=>'✍️','entry_path'=>'modules/blog/index.html','is_active'=>1,'sort_order'=>60,'is_core'=>1],
    ['slug'=>'etiket','title'=>'Etiket Sistemi','description'=>'İsim/tarih etiketleri, toplu üretim ve PDF/JPG çıktı.','group_name'=>'Üretim','icon'=>'🏷️','entry_path'=>'modules/etiket/index.html','is_active'=>1,'sort_order'=>70,'is_core'=>1],
    ['slug'=>'atolye','title'=>'Atölye Üretim','description'=>'Sipariş ve üretim paneli. PHP sunucuda çalışır.','group_name'=>'Üretim','icon'=>'🏭','entry_path'=>'modules/atolye/zip_paket/siparisler/index.php','is_active'=>1,'sort_order'=>80,'is_core'=>1],
  ];
}
function ky_modules_table_ready(): bool {
  try { db()->query("SELECT 1 FROM app_modules LIMIT 1"); return true; }
  catch (Throwable $e) { return false; }
}
function ky_seed_core_modules(): void {
  if(!ky_modules_table_ready()) return;
  $sql = "INSERT INTO app_modules (slug,title,description,group_name,icon,entry_path,is_active,sort_order,is_core) VALUES (:slug,:title,:description,:group_name,:icon,:entry_path,:is_active,:sort_order,:is_core) ON DUPLICATE KEY UPDATE title=VALUES(title), description=VALUES(description), group_name=VALUES(group_name), icon=VALUES(icon), entry_path=VALUES(entry_path), sort_order=VALUES(sort_order), is_core=VALUES(is_core)";
  $st = db()->prepare($sql);
  foreach(ky_default_modules() as $m){ $st->execute($m); }
}
function ky_get_modules(bool $activeOnly=true): array {
  if(!ky_modules_table_ready()) return ky_default_modules();
  ky_seed_core_modules();
  $where = $activeOnly ? "WHERE is_active=1" : "";
  $q = db()->query("SELECT slug,title,description,group_name,icon,entry_path,is_active,sort_order,is_core,version,created_at,updated_at FROM app_modules $where ORDER BY sort_order ASC, title ASC");
  return $q->fetchAll();
}
?>
