<?php
/* KY Home OS — Pinterest günlük taslak üretme cron'u.
   Kurulum: hosting panelinde (cPanel > Cron Jobs) günde 1 kez, sabah erken bir saatte çalıştır. Örnek:
   0 7 * * *  php /home/KULLANICI/public_html/cron/pinterest_generate.php >> /home/KULLANICI/public_html/storage/pinterest_generate.log 2>&1
   Manuel test: php cron_generate.php  |  bugün zaten üretildiyse bile tekrar üretmek için: php cron_generate.php --force */
if (php_sapi_name() !== 'cli') { http_response_code(403); exit('Bu dosya sadece komut satırından (cron) çalıştırılabilir.'); }
require_once __DIR__ . '/lib.php';
$force = in_array('--force', $argv ?? [], true);
try {
  foreach (pnt_run_generate($force) as $line) echo "[$line]\n";
} catch (Throwable $e) {
  echo '['.date('H:i:s').'] GENEL HATA: '.$e->getMessage()."\n";
  try { db()->prepare('UPDATE pinterest_settings SET last_error=? WHERE id=1')->execute([$e->getMessage()]); } catch (Throwable $e2) {}
  pnt_notify_error("Taslak üretimi başarısız oldu:\n\n".$e->getMessage());
  exit(1);
}
