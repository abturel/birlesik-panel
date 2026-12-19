# Birleşik (KY Home OS) — durum notu

Son güncelleme: 03.12.2026. Ahmet ve yeni bir oturum için kısa özet.

## Amaç
KY Home (söz/nişan hediye setleri) için tek panel: eski "içerik yönetimi" ve "atölye sipariş" uygulamaları tek veritabanı (`bt_birlesik`), tek giriş ve tek menüde birleşti. ikas'tan gelen siparişler (yalnız OKUMA) otomatik sipariş listesine düşer; ürün bir kez eşlenince parçalar, folyo kesim işleri ve çikolata etiketi sayfa sayısı kendiliğinden oluşur. Atölye personeli kendi ekranından parça üstlenir, Ahmet siparişleri aciliyete göre yönetir.

## Yerel adresler ve hesaplar
- Yönetim paneli: http://localhost/birlesik/icerik/ (admin: `ahmet`; ayrıca `cansu`). Personel: aleyna, medine, yagmur, devran (rol personel).
- Siparişler: /icerik/siparisler.php · ikas: /icerik/ikas.php · Ürün eşleme: /icerik/ikas-urunler.php · Folyo türleri: /icerik/folyo-turler.php · Folyo kesim: /icerik/modules/folyo-kesim/ · Monitör: /icerik/monitor.php
- Veritabanı: `bt_birlesik` (Laragon MySQL, root, şifresiz). Yerel test şifresi config'te değil, Ahmet biliyor.
- Şema dökümü: `php bin/sema-dok.php` (db/schema.sql). Migration: `php bin/migrate.php` (db/migrations).
- PHP: `C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.exe`. Yerelde AVG HTTPS taraması yüzünden CLI'dan ikas'a: `php -d curl.cainfo=C:\laragon\etc\ssl\cacert-yerel.pem bin\ikas-cek.php`.

## Tamamlananlar (git log + son tur)
- İlk durum: içerik + sipariş uygulamaları canlıdan alındı; envanter ve güvenlik denetimi raporları.
- 1. paket güvenlik: modül yükleyici kilidi + CSRF, SQL enjeksiyonu, XSS kaçışı, oturumsuz yüklemeler, giriş deneme sınırı.
- Altyapı: tek DB, tek oturum/giriş (`kullanicilar`), migration + şema aracı, sipariş modülü `modules/atolye`.
- Yeni arayüz: admin kabuğu (menü, telefon alt çubuğu), ana sayfa, etiket çıkarma (Etiket Sistemi Toplu Liste), modül çerçevesi (`ac.php`).
- Sipariş önceliği (etkinlik tarihi, sabitleme), yeni siparişler ekranı (sürükle-bırak), personel ekranı (parça üstlen/tamam), atölye monitörü (tek liste).
- ikas sipariş aktarımı: token + GraphQL, alan eşlemesi, her sipariş satırı ayrı sipariş, çift kayıt yok, elle değişiklik ezilmez, iptal → Arşiv, yalnız UNFULFILLED üretime, başlangıç tarihi, kuru çalıştırma, `bin/ikas-cek.php`.
- Ürün adından parça kuralları (008), kural ekranı, "yeniden uygula".
- BU TUR (migration 009):
  - ikas ürün kataloğu `ikas_urun` (ad, SKU, görsel URL'si — indirme yok). "Ürünleri çek" düğmesi + `bin/ikas-urun-cek.php`. Görsel CDN adresi `cdn.myikas.com/images/{merchantId}/{imageId}/image_360.webp` (dokümanda yok, canlıda 200 doğrulandı). **ikas anahtarında `read_products` izni yok** (listProduct UNAUTHORIZED): şimdilik son 90 günün siparişlerinde geçen 284 ürün çekildi; tüm katalog için ikas'ta özel uygulamaya `read_products` izni verilmeli.
  - Ürün eşleme ekranı: kart ızgarası, Eşlenmedi/Eşlendi/Tümü, arama, parçalar, folyo kalemleri (+adet), çikolata adedi (adından öneri), "üretim gerekmez". Kayıtta o ürünün mevcut siparişleri yeniden uygulanır.
  - Folyo kalemleri: türler (Kurdele yazısı, Buket yazısı, Katlı/sunumluk yazısı + eklenebilir) → folyo şablonu; sipariş açılınca `siparis_folyo` + folyo modülünün iş kuyruğuna (`folyo_jobs`, `siparis_id` bağıyla) otomatik düşer. Varsayılan yazı: çift adı + söz tarihi, renk = konsept rengi. Sipariş ekranında "Folyo & etiket": Tarihsiz, Farklı yazı, Adet, Sil, + Folyo ekle; kesilmiş işe değişiklik uyarı verir.
  - Çikolata etiketi sayfa sayısı: toplam = ürün çikolata adedi × satır adedi + "Ekstra Çikolata" sayısı; sayfa = ⌈toplam ÷ 80⌉ (kapasite Folyo türleri ekranında). "Çikolata Etiketi Seç = Hayır" ise sayfa yok. Sipariş satırında ve ana sayfa etiket bekleyenlerde görünür, elle değiştirilir (`siparisler.etiket_sayfa`, `etiket_sayfa_elle`); folyo işinin etiket listesine de sayfa olarak geçer. Etiket aracının çizim koduna dokunulmadı.
  - "Konsept Regi" (ikas yazım hatası) de folyo/metal rengine eşlenir.

## Migration listesi
001 giriş denemeleri · 002 atölye menü · 003 etiket store · 004 eski siparişleri arşivle · 005 etkinlik tarihi + manuel sıra · 006 parça üstlenme/monitör · 007 ikas sipariş aktarımı · 008 ikas parça kuralları · 009 ikas ürün kataloğu + folyo kalemleri + etiket sayfası · 010–013 (db/migrations) · 014 yeni ürün ekleme (urun_kategori_varsayilan, urun_taslak) · 015 sosyal medya (sosyal_paket, sosyal_gonderi) · 016 sunucu deposu (kullanici_depo, ortak_depo: eskiden localStorage'da duranlar; anahtar listesi icerik/app/depo.php) · 019 tedarikçiler (cari, fatura/vade, ödeme/dağılım, ekler) · 020 bildirim_gonderimleri (kullanılmıyor; gönderim VPS'te) · 021 odeme_islemleri (ödeme uyarısı: Ödendi / Kısmi / Ertele geçmişi) · 022 kargo_gonderi (Yurtiçi gönderileri; aktif gönderisi olan sipariş listelerden düşer).

## Ahmet'ten beklenenler
1. Ürün eşleme ekranında ürünleri eşlemek (parçalar, folyo kalemleri, çikolata adedi). Şu an yalnız 2 TEST eşlemesi var (aşağıda); Ahmet görüp düzeltsin/kaldırsın.
2. Folyo türleri ekranında her türün folyo şablonunu doğrulamak (varsayılanlar tahmindir: Kurdele→Buket Kurdelesi/Tarihsiz, Buket→Buket İsmi Nova, Katlı→Katlı Kurdelesi Nova).
3. ikas özel uygulamasına `read_products` izni vermek (tüm katalog + güncel görseller için).
4. Yerel `icerik/app/config.php` içine (web'den "Ürünleri çek"/"Şimdi çek" çalışsın diye): `define('IKAS_CA_FILE','C:\\laragon\\etc\\ssl\\cacert-yerel.pem');` — canlıda gerekmez.
5. Canlı geçişte Etiket Sistemi'nde (tarayıcıdaki eski veriyi) "içe aktar" bandını kullanmak.
- Test eşlemeleri (silinmedi): "101 Şakayık & Lilyum Buketi ve Katlı Sunumluk 80 Çikolata 2'li Set" → Buket + Çikolata, Buket yazısı + Katlı yazısı, 80 çikolata (sipariş 3379: 2 folyo işi). "İsim Baskılı İncili Yüzük Kurdelesi" → Kurdele, Kurdele yazısı (siparişler 3360-1, 3382).

## Açık işler
- Bağımsız güvenlik denetimi + kod denetimi (ürün eşleme, folyo, siparis_folyo yazma uçları yeni; denetlenmedi).
- Otomatik etiket/folyo dosya üretimi (şimdilik folyo işi kuyruğa düşer, SVG'yi folyo modülünden indirmek gerekir; etiket sayfa sayısı veride durur ama Etiket Sistemi'ne otomatik gönderilmez).
- Canlıya geçiş planı: yedek (dosya + DB) → `birlestir-db` → `php bin/migrate.php` → `app/config.php` (DB, IKAS_*, APP_BASE_URL) → test (giriş, siparişler, ikas "Önizle", ürün çek) → cron: `*/5 * * * * php bin/ikas-cek.php` (+ günde bir `bin/ikas-urun-cek.php`).
- Sosyal medya canlıya alma (ffmpeg, cron `bin/sosyal-isle.php`, sistem kontrolü, hesap başvuruları): **docs/sosyal-medya.md → Canlıya alma listesi**.
- GitHub deposu: Ahmet isteyince.

## Bilinen riskler
- ikas anahtarı yalnız sipariş okuyabiliyor; ürün listesi izin gelene kadar siparişlerden türetiliyor (katalogda hiç sipariş almamış ürün yok).
- Görsel CDN adresi resmî dokümanda değil; ikas değiştirirse kartlarda görsel boş kalır (ad/eşleme etkilenmez).
- Folyo modülü kesilmiş (arşivdeki) işi sipariş değişikliğinden etkilemez; sipariş ekranı uyarır. Modülde kuyruktaki iş elle silinirse sipariş ekranında "Şablon yok/kuyrukta değil" görünür, kalem yeniden kaydedilince iş yeniden açılır.
- Konsept rengi "Rose" folyoda karşılığı yok: iş "Renk seçilmedi" ile düşer.
- Çikolata adedi ürün adından yalnız öneri; "2'li set" gibi belirsizlikte Ahmet elle girer.
- Yerel AVG HTTPS taraması: IKAS_CA_FILE olmadan web'den ikas'a bağlanılamaz (CLI için `-d curl.cainfo`).
- Personel 403 kontrolü yeni sayfalarda `require_login()` ile (ikas.php ile aynı kapı); yerelde personel şifresi bilinmediği için tarayıcıyla denenmedi.
