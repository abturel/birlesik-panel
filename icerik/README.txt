KY HOME OS - Güvenli Dashboard + Modül Yükleyici

Kurulum:
1) Bu klasörü sunucuya yükle.
2) MySQL'de veritabanı oluştur.
3) setup.sql dosyasını veritabanına içe aktar.
4) app/config.php içindeki DB bilgilerini düzenle.
5) Yönetici şifresini app/config.php içinde ADMIN_PASSWORD_HASH olarak ayarla. Yeni hash için:
   php -r "echo password_hash('YeniSifren', PASSWORD_DEFAULT);"

Modül Yükleyici:
- Dashboard > Ayarlar > Modül Yükleyici
- ZIP içinde module.json bulunmalı.
- Sistem modülü modules/modul-adi/ içine açar.
- Modül ilk yüklemede pasif gelir. Aktif edince sol menüye eklenir.
- SQL migration dosyaları otomatik çalıştırılmaz. Güvenlik için önce kontrol edip elle çalıştır.

Örnek module.json:
{
  "slug":"ornek-modul",
  "title":"Örnek Modül",
  "description":"Kısa açıklama",
  "group":"Yeni Modüller",
  "icon":"🧩",
  "entry":"index.html",
  "version":"1.0.0"
}

Güvenlik:
- robots.txt + meta noindex + X-Robots-Tag var.
- Login koruması var.
- ZIP yükleme sadece login sonrası admin ekranında çalışır.
- Zip Slip engeli var, izinli dosya türleri filtrelenir.

RESİM TEMİZLİĞİ
- Dashboard > Ayarlar > Resim Temizliği bölümünden İkas ürün görselleri listelenir.
- Ürünleri İkas'a yükleyip görsellerin panelde göründüğünü kontrol ettikten sonra seçili resimleri silebilirsiniz.
- Toplu silme için 7 günden eski / 30 günden eski seçenekleri eklendi.
- Güvenlik için yalnızca izinli görsel uzantıları listelenir ve klasör dışına çıkış engellenir.

--- Merkezi AI Motoru ---
Ayarlar > Merkezi AI Motoru ekranından sağlayıcı eklenir.
Varsayılan sağlayıcılar: OpenAI, Claude/Anthropic, Kie.ai, Özel API.
Her görev için ana provider + yedek provider seçilebilir.
Örnek görevler: ürün açıklaması, SEO, blog, Meta reklam, görsel üretimi.

Kie.ai veya farklı bir servis kullanmak için:
1) Provider Type: custom_http seç.
2) Base URL gir. Örn: https://api.kie.ai
3) Endpoint Path ve Request Template alanlarını ilgili servisin dokümantasyonuna göre doldur.
4) Response Path alanına metnin döndüğü yolu yaz. Örn: data.result, choices.0.message.content gibi.
5) Görevlerde bu providerı seç.

Güvenlik notu:
APP_SECRET değerini app/config.php içinde kurulumdan sonra mutlaka değiştir. API anahtarları veritabanında bu değerle şifrelenir.

Sistem Yedekleme:
- Dashboard > Ayarlar > Sistem Yedekleme bölümünden veritabanı, modüller ve yüklenen dosyalar ZIP alınabilir.
- Sunucuda PHP ZipArchive eklentisi aktif olmalıdır.
- Yedekler /storage/backups içine kaydedilir ve .htaccess ile web erişimine kapalıdır.
- Yedek ZIP dosyası API anahtarları/ayarlar içerebilir, güvenli saklayın.

Bilgi Deposu eklendi:
- Ayarlar > Bilgi Deposu bölümünden .md veya .txt bilgi dosyası yüklenir.
- Dosyalar storage/knowledge içinde tutulur ve web erişimine kapalıdır.
- Sistem dosyaları parçalara ayırır; AI motoru görev çalışırken ilgili kapsamın (global/ikas/meta/blog vb.) aktif bilgi parçalarını prompta ekler.
- Şimdilik en sağlam format .md ve .txt'dir. PDF/DOCX için ileride dönüştürücü eklenebilir.
