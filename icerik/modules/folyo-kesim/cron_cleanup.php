<?php
// Günlük cron: php /sunucu/yolu/modules/folyo-kesim/cron_cleanup.php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once __DIR__.'/lib.php';
try{echo folyo_clean()." arşiv kaydı silindi.\n";}catch(Throwable $e){fwrite(STDERR,"Folyo temizliği çalışmadı. Veritabanı ve ayarları kontrol edin.\n");exit(1);}
