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
2. **Paketin hazırlanması.** Ürün bilgisi ikas'tan okunur (yalnız okuma). En çok 8 fotoğraf 2560 px olarak indirilir (dosya adı ikas görsel kimliğiyle; ana fotoğraf önce). Tasarımlar `app/sosyal_tasarim.php` şablonlarıyla (HTML/CSS, Outfit fontu, KY Home logosu) Chromium'da resme çevrilir. Ahmet 15.12.2026'da bu tasarımları onayladı. Üretilen medya:
   - **Gönderi 4:5:** bento (ana foto + ikinci foto + "Kişiye özel" kartı + özellik etiketleri) ve editoryal (renkli zemin, eğik çerçeve, rozet)
   - **Kare 1:1** (Facebook, Google) ve **Pinterest 2:3**
   - **Story 9:16:** her fotoğraf için bir tane; o fotoğrafın başlık ve alt yazısıyla
   - **Video:** Shorts/Reels/TikTok; story slaytlarından, slayt başına 3,2 sn, sonda KY Home kapanış kartı. Videoda fiyat yazmaz, çünkü fiyat sonradan değişir.
   - **Tasarım yazıları:** özellik etiketleri (en çok 3) ile her fotoğrafın başlık/alt yazısı ve "story ve videoda kullan" seçeneği. Yapay zekâ yazar ya da Ahmet düzeltir. Yazılardaki her sayı ürün bilgisinde geçmeli, geçmiyorsa uyarı çıkar. Fotoğraflar değişince foto yazıları sıfırlanır.
   - **Renkler:** Ayarlar → Tasarım (bento, editoryal, story). Kullanım satırı da oradan ayarlanır ("Söz · Nişan · İsteme").
   - Süre: ürün başına yaklaşık 45 sn, disk: yaklaşık 8 MB.
   - Chromium yoksa basit çerçeveli görseller üretilir (B planı).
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
3b. **Chromium (tasarımlar için).** Sistem kontrolünde "Tasarım aracı" ✕ ise:
   - Chrome for Testing linux64'ü web klasörünün dışına aç (yaklaşık 400 MB). `config.php`'ye `define('CHROMIUM_YOLU', '/home/KULLANICI/opt/chrome-linux64/chrome');` ekle.
   - Paylaşımlı hostingde çalışmazsa (bellek ya da süreç sınırı), tasarımlar VPS'te üretilir; bkz. B planı.
   - VPS'te Chromium `~/.local/opt/chromium-1255/chrome` yolunda.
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
