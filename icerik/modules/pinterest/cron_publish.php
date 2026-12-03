<?php
/* KY Home OS — Pinterest yayınlama cron'u.
   Kurulum: hosting panelinde HER 10-15 DAKİKADA BİR çalıştır. Örnek cron ifadesi (yıldız-slash-15 yıldız yıldız yıldız yıldız):
   [her 15 dakika]  php /home/KULLANICI/public_html/cron/pinterest_publish.php >> /home/KULLANICI/public_html/storage/pinterest_publish.log 2>&1
   ÖNEMLİ (Pinterest kuralı): "onaylandı" durumuna SADECE panelden insan onayıyla geçilir (bkz admin/pinterest.php),
   bu script kendi kendine hiçbir pini onaylamaz — sadece zaten onaylanmış ve zamanı gelmiş olanı gönderir. */
if (php_sapi_name() !== 'cli') { http_response_code(403); exit('Bu dosya sadece komut satırından (cron) çalıştırılabilir.'); }
require_once __DIR__ . '/lib.php';
try {
  foreach (pnt_run_publish() as $line) echo "[$line]\n";
} catch (Throwable $e) {
  echo '['.date('H:i:s').'] GENEL HATA: '.$e->getMessage()."\n";
  pnt_notify_error("Pinterest yayınlama cron'u genel hata verdi:\n\n".$e->getMessage());
  exit(1);
}
