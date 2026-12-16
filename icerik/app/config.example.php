<?php
/* KY Home birleşik uygulama ayarları. Kurulum: DB oluştur, php bin/migrate.php --schema, config.example.php dosyasını kopyala. */

define('APP_NAME', 'KY Home OS');
// Giriş artık veritabanındaki `kullanicilar` tablosundan (ADMIN_* sabitleri kullanılmaz).
define('SESSION_NAME', 'KYSESS');
define('SESSION_LIFETIME', 43200); // 12 saat
define('APP_BASE_URL', ''); // boş = otomatik (örn. /birlesik/icerik)

define('DB_HOST', 'localhost');
define('DB_NAME', 'veritabani_adi');
define('DB_USER', 'kullanici');
define('DB_PASS', 'sifre');
define('DB_CHARSET', 'utf8mb4');

define('UPLOAD_BASE_URL', ''); // örn: https://panel.kyhome.com.tr/uploads/product-images/

// AI anahtarlarını veritabanında şifrelemek için kullanılır. Kurulumdan sonra rastgele ve uzun bir değer yap.
define('APP_SECRET', 'UZUN_RASTGELE_DEGER_32+');
// ikas Admin API (yalniz OKUMA). ikas panelinde ozel uygulama (private app) olusturun; kapsam: read_orders.
// IKAS_STORE: magaza adi (xxx.myikas.com icindeki xxx). Bos = ikas aktarimi kapali.
define('IKAS_STORE', '');
define('IKAS_CLIENT_ID', '');
define('IKAS_CLIENT_SECRET', '');
// Istege bagli: CA sertifika paketi (cacert.pem) yolu. Yerel bilgisayarda antivirus HTTPS taramasi yuzunden
// "unable to get local issuer certificate" hatasi alinirsa kullanin; yalniz CURLOPT_CAINFO olur, SSL dogrulamasi kapanmaz.
// Canli sunucuda tanimlamayin / bos birakin.
// define('IKAS_CA_FILE', 'C:/laragon/etc/ssl/cacert.pem');

// YALNIZ VPS gelistirme kopyasinda: ikas cekme, Pinterest gonderimi ve e-posta kapanir (ky_gelistirme()). Canlida TANIMLAMAYIN.
// define('GELISTIRME_KOPYASI', true);
// Gelistirme kopyasinda ikas'tan yalniz OKUMAYI acar (IKAS_* doldurulmali). Pinterest/e-posta yine kapali.
// define('GELISTIRME_IKAS_OKU', true);

// Sosyal medya videosu (Shorts/Reels) icin ffmpeg. Sunucuda /usr/bin/ffmpeg varsa gerekmez; yoksa tek dosyalik surumun yolu
// (web klasorunun DISINDA; ornek: /home/KULLANICI/bin/ffmpeg). Ayrinti: docs/sosyal-medya.md
// define('FFMPEG_YOLU', '/home/KULLANICI/bin/ffmpeg');
// Sosyal medya tasarimlari (HTML sablon -> resim) icin Chromium/Chrome. Yoksa basit cerceveli gorseller uretilir.
// define('CHROMIUM_YOLU', '/home/KULLANICI/opt/chrome-linux64/chrome');

// Tarayicida (localStorage) kalan eski kopyalar sunucuya tasindiktan sonra silinsin mi? Eski paneller ayni alan adinda
// calistigi surece KAPALI kalmali (onlarin verisi bozulmasin); kesin geciste true.
// define('DEPO_YEREL_SIL', true);
