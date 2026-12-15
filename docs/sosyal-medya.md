# Sosyal medya sistemi

Ekran: **Ürün & İçerik → Sosyal medya** (`icerik/sosyal.php`). Mantık: `icerik/app/sosyal.php`. Zamanlanmış iş: `bin/sosyal-isle.php`. Tablolar: migration `015_sosyal.sql`.

## Ahmet'in kararları (15.12.2026)
- Amaç: SEO ve görünürlük. Otomatik paylaşıma izin veren her platform kullanılır.
- **Meta (Instagram, Facebook, Threads) otomatik gönderilmez.** Paket hazırlanır, Ahmet kopyalayıp kendisi paylaşır.
- Her platformda hem otomatik hem kopyala-yapıştır çalışır; elle ürün de eklenebilir.
- Otomatik paylaşım **canlı panelden** yapılır. VPS geliştirme kopyasında yayın kapalıdır (`sm_yayin_acik()`).
- **Ürün değişmeyecek:** Müşteri görselde ne görüyorsa onu alır.
  - Ürün fotoğrafına yapay zekâ dokunmaz. Görsel ve video yalnız ikas'taki gerçek fotoğraflardan üretilir: ölçüye sığdırma, aynı fotoğrafın bulanık zemini, yakınlaşma, yazı bandı.
  - Yapay zekâ yalnız metin yazar ve yalnız ikas ürün bilgisini kullanır. Fotoğraf gönderilmez.
  - Renk yalnız ikas açıklamasında ya da Ahmet'in pakette onayladığı "Ürünün renkleri" alanında geçiyorsa yazılır.
- Yayınlanan gönderi değiştirilmez. Paket silinmez, arşive alınır.

## Akış
1. **Paketin açılması.** İki yol var:
   - ikas'ta yeni ürün açılır; cron (`bin/sosyal-isle.php`) ya da "Yeni ürünleri tara" düğmesi bulur ve paket açar. Bu, ayar `oto_yeni` açıksa olur.
   - "+ Ürün seç" ile elle eklenir.
2. **Paketin hazırlanması.** Ürün bilgisi ikas'tan okunur (yalnız okuma). En çok 8 fotoğraf 2560 px olarak indirilir. Üretilen medya:
   - Kare (1080), 4:5, Story 9:16, Pinterest 2:3
   - Shorts/Reels/TikTok videosu: 1080×1920, kare başına 3 sn, sonda KY Home kapanış kartı. Videoda fiyat yazmaz, çünkü fiyat sonradan değişir.
   - Süre: ürün başına yaklaşık 35 sn, disk: yaklaşık 6 MB.
3. **Metinlerin yazılması** ("Tüm platformların metnini yaz"). Ücretli OpenAI isteğidir; `ai_oto` açıksa kendiliğinden çalışır. Sonra notla düzeltilebilir.
4. **Kural denetimi.** Her kayıtta çalışır; hata varsa otomatik paylaşım engellenir. Denetlenenler:
   - ürün bilgisinde olmayan renk
   - ikas'takinden farklı fiyat
   - yasak ifadeler
   - platform uzunluk ve etiket sınırları
   - eksik link
   - satışa kapalı ürün
5. **Paylaşım.**
   - Meta: "Metni kopyala", görsel/video indir, sonra "Paylaştım ✓".
   - Otomatik platformlar: "Otomatik paylaş" ile sıraya alınır (Aşama 3).

## Aşamalar
- [x] **1. Temel:** paket, ölçüler, video, metin, kurallar, kopyala-paylaş, ayarlar, sistem kontrolü.
- [ ] **2. Video geliştirme:** telifsiz müzik (`storage/sosyal/muzik/*.mp3`; varsa otomatik kullanılır), farklı şablonlar.
- [ ] **3. Otomatik yayın (canlıda):** YouTube → Pinterest → Google İşletme → TikTok → Bluesky. Hesap bağlama ekranı, token'lar şifreli (`ai_encrypt` gibi), yayın kuyruğu `bin/sosyal-isle.php` içinde.
- [ ] **4. Takvim:** eski ürünlerin sırayla yeniden tanıtımı (en az paylaşılan önce), platform başına saat dağıtımı, izlenme/tıklama istatistiği.

## Canlıya alma listesi
Genel geçiş sırası `docs/durum.md`'de. Sosyal medya için ek adımlar:

1. **Tablolar.** `php bin/migrate.php` 015'i uygular.
2. **Sistem kontrolü.** Panelde *Sosyal medya → Ayarlar → Sistem kontrolü* açılır; hepsi ✓ olmalı.
3. **ffmpeg.** Sistem kontrolünde ✕ ise:
   - Hostingde `/usr/bin/ffmpeg` varsa bir şey yapmaya gerek yok.
   - Yoksa: tek dosyalık ffmpeg sürümünü (johnvansickle.com, amd64 static, md5 doğrulanarak) **web klasörünün dışına** yükle (örn. `~/bin/ffmpeg`, `chmod 755`). `icerik/app/config.php`'ye `define('FFMPEG_YOLU', '/home/KULLANICI/bin/ffmpeg');` ekle.
   - **proc_open kapalıysa** (paylaşımlı hostinglerde olur), **B planı** uygulanır: video VPS'te üretilir. Canlı panel paketi hazırlar ama videoyu VPS'teki işçi üretip canlıya yükler. Bu durumda ayrıca yapılacak.
4. **Cron.** `*/15 * * * * cd /YOL && php bin/sosyal-isle.php >> ~/logs/sosyal.log 2>&1`
   - Video uzun sürdüğü için web isteğine bağlı kalmasın diye cron önerilir.
   - İlk çalışma yalnız işaret koyar; mevcut ürünler yeni sayılmaz.
5. **Ayarlar.**
   - Site adresi (`https://kyhome.com.tr`), kurallar, yasak ifadeler, model.
   - `ai_oto` (metinleri kendiliğinden yazdır) Ahmet karar verene kadar kapalı kalır.
6. **Hesaplar (Aşama 3).** Onay süreleri uzun olduğu için **erken başvurulmalı**:
   - **YouTube:** Google Cloud projesi + YouTube Data API v3 + OAuth izin ekranı. Günlük kota yaklaşık 6 yükleme (10.000 birim, yükleme 1.600); kota artırımı başvuruyla. Doğrulanmamış uygulamanın yüklediği videolar gizli kalabilir; uygulama denetimi gerekir.
   - **Pinterest:** developers.pinterest.com uygulaması. Önce deneme erişimi verilir, sonra standart erişim başvurusu yapılır. Mevcut `modules/pinterest` ile birleştirilir.
   - **Google İşletme Profili:** Business Profile API erişim başvurusu (form). Onay haftalar sürebilir.
   - **TikTok:** Content Posting API. Uygulama denetiminden geçmeden gönderiler yalnız hesap sahibine (gizli) görünür.
   - **Bluesky:** uygulama şifresi (isteğe bağlı).
   - **Meta:** bağlanmaz (karar).
7. **Yayın anahtarı.** Hesaplar bağlanıp ilk gönderiler elle kontrol edilince `sm_yayin` açılır. Önce "Onay beklemeden" kapalı kalır.

## Dikkat
- Gerçek müşteri fotoğrafları (siparişlerden gelen) asla kullanılmaz; yalnız ikas ürün fotoğrafları.
- Müzik yalnız telifsiz olmalı (YouTube Ses Kitaplığı vb.); aksi hâlde YouTube/TikTok videoyu engeller.
- `storage/sosyal/` web'e kapalıdır (`icerik/.htaccess`), git'e girmez.
