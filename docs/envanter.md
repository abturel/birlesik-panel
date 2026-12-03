# Birleşik envanter: `icerik` + `siparis` (2026-12-03)

Kapsam: `C:\laragon\www\birlesik` (git: tek commit "İlk durum: içerik + sipariş (canlıdan alındığı hali)").
Yöntem: dosyalar okundu, `php -l` (Laragon PHP 8.3.37) ile 107 PHP dosyası denetlendi: **107/107 sözdizimi temiz**.
SQL dökümlerinden yalnız `CREATE TABLE` yapıları ve satır sayıları alındı, müşteri verisi rapora girmedi. Şifre ve anahtar değerleri yazılmadı.

---

## 0. ACİL (birleştirmeden bağımsız, canlıda hemen bakılmalı)

| # | Bulgu | Yer | Etki |
|---|---|---|---|
| A1 | **İçerik panelinin yönetici şifresi hâlâ varsayılan.** `ADMIN_PASSWORD_HASH`, README'deki ve **giriş sayfasında yazan** varsayılan şifreyle eşleşiyor (yerelde `password_verify` ile doğrulandı). | `icerik/app/config.php`, `icerik/login.php` (ipucu satırı), `icerik/README.txt` | Panel adresini bilen herkes girer. Panelde PHP içeren ZIP modül yüklenebildiği için bu, **sunucuda kod çalıştırma** demektir. |
| A2 | `APP_SECRET` hâlâ yer tutucu değer. | `icerik/app/config.php` | Veritabanındaki AI anahtarları (`ai_providers.api_key_enc`) herkesin bildiği bir anahtarla şifreli; döküm ya da yedek sızarsa anahtarlar çözülür. |
| A3 | **`icerik/yedek.zip` (17 MB) web kökünde** ve içinde `app/config.php` var (DB kullanıcı/şifre). `.htaccess` ZIP'i engellemiyor. | `icerik/yedek.zip` | Canlıda da duruyorsa `…/icerikyonetimxxc/yedek.zip` adresinden indirilebilir. |
| A4 | Oturumsuz dosya yükleme uçları. | `icerik/modules/ikas/upload.php` (görsel; MIME denetimi var, oturum yok), `siparis/api/siparis_gorsel_upload.php` (hiç denetim yok, `.png` adıyla her şeyi yazar) | Diski doldurma / içerik barındırma. |
| A5 | DB şifresi config'te. Canlı DB şifresi ve AI anahtarlarının **değiştirilmesi** önerilir (dosyalar birden çok kopyada dolaştı: yedek.zip, yerel kopya). | `icerik/app/config.php`, `siparis/config.php` | — |

Öneri: A1–A3 için Ahmet'in onayıyla canlıda şifre değişimi + `yedek.zip` silme, birleştirme işinden **önce**.

---

## 1. Sistemler

### 1.1 `icerik` — "KY Home OS" içerik / operasyon paneli
- **Canlı:** `burakturel.com/icerikyonetimxxc` · DB `buraktur_icerikyonetim` (27 tablo, MySQL 8.0.46, sunucu PHP 8.2).
- **Amaç:** KY Home için ürün, pazaryeri, reklam/blog içeriği, merkezi yapay zekâ motoru, etiket/folyo üretim araçları, ödeme takvimi. Kabuk (`index.php`) solda menü + modülleri **iframe** içinde açar; tema seçici (Rose/Atölye/Temiz/Noir) modüllere CSS değişkeni enjekte eder.
- **Giriş/oturum:** tek kullanıcı. Kullanıcı adı + bcrypt hash **config.php'de sabit** (`ADMIN_USER`, `ADMIN_PASSWORD_HASH`); DB'de kullanıcı tablosu yok. `$_SESSION['ky_logged_in']`. Çerez httponly + SameSite=Strict, girişte `session_regenerate_id`. CSRF: `X-CSRF-Token` başlığı (`verify_csrf`). Giriş deneme sınırı yok.
- **Rol modeli:** yok (tek admin). `uretim-otomasyonu` kendi ek "yönetici parolası"nı tutar (`ky_uo_settings`).
- **Yapı:** `app/` (auth, db (PDO), config, module_registry, ai_engine) · `admin/*.php` (ayar ekranları) · `api/*.php` (JSON) · `modules/<slug>/` · `setup.sql` (11 çekirdek tablo).
- **Modül sistemi:** `app_modules` tablosu + ZIP yükleyici (`api/module_manager.php`; `module.json`, Zip-Slip engeli, uzantı izin listesi **php dahil**). Migration'lar otomatik çalışmaz (elle).

**Ana sayfalar / uçlar**

| Yol | İş |
|---|---|
| `login.php` / `logout.php` / `index.php` | Giriş, kabuk (iframe menü) |
| `admin/ai.php` + `api/ai_engine.php` | AI sağlayıcıları (OpenAI, Anthropic, Kie.ai, özel HTTP), görevler, yedek sağlayıcı, loglar |
| `admin/prompts.php` + `api/prompts.php` | Görev istemleri, sürümleri |
| `admin/memory.php` + `api/memory.php` | AI hafızası (marka kuralları) |
| `admin/knowledge.php` + `api/knowledge.php` | Bilgi deposu (.md/.txt → parçalar) |
| `admin/images.php` + `api/image_manager.php` | ikas ürün görsellerini temizleme |
| `admin/backup.php` + `api/backup_manager.php` | DB + dosya ZIP yedeği (`storage/backups`) |
| `admin/modules.php` + `api/module_manager.php` | Modül yükle/aktif-pasif |
| `api/state.php` | Modüller için anahtar-değer JSON deposu (`app_state`) |

**Modüller**

| Modül | Tür | İş | Tablo(lar) | Dış servis |
|---|---|---|---|---|
| ikas (`index.html`, 1,6 MB) | statik HTML/JS | ikas ürün içe aktarım dosyası üretimi | localStorage | OpenAI/Anthropic **tarayıcıdan doğrudan** |
| trendyolEditor / trendyolPanel | statik HTML | Trendyol başlık/açıklama düzenleme | localStorage | OpenAI (tarayıcıdan); Trendyol API çağrısı yok |
| pazaryeri | statik HTML | pazaryeri formatına dönüştürme | — | — |
| meta | statik HTML | reklam metni + görsel | — | OpenAI chat + images (tarayıcıdan) |
| blog | statik HTML | SEO blog | — | OpenAI (tarayıcıdan) |
| etiket (`index.html`, 295 KB) | statik HTML | isim/tarih etiketi, PDF/JPG | — | — |
| atolye | PHP | **kırık kopya**, bkz. §2.2 | — | — |
| pinterest | PHP | sitemap'ten ürün → AI pin metni → zamanlı paylaşım | `pinterest_settings/products/pins` | Pinterest API v5 (OAuth), kyhome.com.tr sitemap, merkezi AI motoru; 2 cron |
| folyo-kesim | PHP + JS (paper.js, opentype.js) | isim listesi → birleşik outline SVG kesim | `folyo_settings/fonts/templates/jobs` | — ; temizlik cron'u |
| etiket-studyo | PHP + JS | 4×4 cm etiket, 300 DPI PNG ZIP | `ky_label_assets/templates/projects` | — |
| uretim-otomasyonu | PHP + JS | şablon + hızlı üretim (etiket PNG / folyo SVG) | `ky_uo_settings/templates` (kod içinde CREATE) | — |
| odeme-takvimi | PHP | firma/kart/kredi ödeme takvimi | `ky_payment_plans/items` | — |
| urun-asistani | PHP | ürün görseli analizi → toplu yükleme Excel'i | `ky_product_ai_settings/items` | OpenAI Responses (sunucudan; anahtar istekte gelir) |

**Tablolar (`buraktur_icerikyonetim`)**

| Tablo | Amaç | Satır |
|---|---|---|
| app_modules | modül kaydı/menü | 14 |
| app_state | modül JSON durumu | 0 |
| app_files | yüklenen dosya kaydı | 0 |
| ai_providers / ai_tasks / ai_logs | AI sağlayıcı (şifreli anahtar), görev, log | 5 / 6 / 4 |
| ai_memory / ai_prompt_versions | AI hafıza, istem sürümleri | 6 / 0 |
| knowledge_documents / knowledge_chunks (FK) | bilgi deposu | 23 / 23 |
| backup_logs | yedek kaydı | 0 |
| folyo_* (4) | folyo kesim | jobs 104, templates 9, fonts 3, settings 1 |
| ky_label_* (3) | etiket stüdyosu | 4 / 4 / 11 |
| ky_uo_* (2) | üretim otomasyonu | 1 / 2 |
| ky_payment_plans / items | ödeme takvimi | 5 / 12 |
| ky_product_ai_* (2) | ürün asistanı | 1 / 5 |
| pinterest_* (3, FK pin→product) | Pinterest | settings 1 |

PHP: README yok; modül KURULUM'ları "PHP 8.0+" der; `str_starts_with` kullanımı → **en az 8.0**, canlı 8.2. Uzantılar: pdo_mysql, mbstring, curl, zip (yedek), gd yok.

### 1.2 `siparis` — Atölye sipariş / üretim paneli
- **Canlı:** `burakturel.com/siparisler` · DB `buraktur_atolye_panel` (26 tablo).
- **Amaç:** KY Home atölyesinde sipariş girişi (WhatsApp metninden ayrıştırma, "tek tuş sipariş"), aşama aşama üretim takibi, personel ekranı, atölye monitörü (sesli bildirim), kargo kuyruğu, gönderilenler arşivi, etiket şablonları + ZIP etiket üretimi, SVG (folyo) üretim aracı, müşteri taksit/ödeme planları, emanet (malzeme alış-veriş) defteri, malzeme eksikleri, duyurular, yapılacaklar.
- **Giriş/oturum:** `kullanicilar` tablosu (bcrypt). `$_SESSION['uid','kadi','ad','rol','yetkiler']`. Çerez 12 saat, path `/`, SameSite=Lax. **`session_regenerate_id` yok, CSRF yok, deneme sınırı yok.**
- **Rol modeli:** `rol` = admin | personel + `yetkiler` JSON: siparis_ekle, siparis_duzenle, asama_isle, eksik_duzenle, uyari_duzenle, durum_degistir, gonderi_onayla, rapor_gor, kullanici_yonet, durum_yonet, sablon_yonet, tam_yetki. Uygulama tutarsız: bazı uçlar yetki, bazıları yalnız `rol==='admin'`, bazıları yalnız oturum kontrol eder.
- **Yapı:** düz PHP, her sayfa kendi HTML+CSS+JS'ini taşır; `config.php` hem ayar hem PDO hem oturum hem yardımcı fonksiyon (`girisKontrol`, `yetkiVar`, `jsonCevap`, `logKaydet`).

**Sayfalar**

| Sayfa | Kim | İş |
|---|---|---|
| `giris.php` | herkes | giriş → admin `index.php`, personel `personel.php` |
| `index.php` (425 KB, 7 924 satır) | admin | sekmeler: Siparişler, Gönderilenler, Raporlar, Ürün Şablonları, Etiket Şablonları, Durumlar, Kullanıcılar, Değişiklik Geçmişi, Malzeme Eksikleri, Emanet, Ayarlar, Üretim |
| `personel.php` (70 KB) | personel | aşama işaretleme, kargo kuyruğu, emanet, notlar |
| `monitor.php` (57 KB) | oturumlu | atölye ekranı, sesli komut, hazır ürünler |
| `kargo.php` | admin/personel | kargo kuyruğu (dış kargo API'si yok) |
| `odemeler.php`, `ayarlar.php`, `duyurular_yonet.php`, `ses_yonetimi.php` | admin | ödeme planları, ayarlar, duyuru, ses |
| `emanetler.php` (kök) | — | `require '../config.php'` → **yanlış yol, kırık** |
| `uretim/index.php` (125 KB) + `uretim/api/*`, `uretim/kaydet.php` | admin | SVG/folyo üretim aracı, şablon ve font yönetimi |

**API uçları (`siparis/api/`)** — hepsi `../config.php`

| Uç | İş | Koruma |
|---|---|---|
| siparisler.php (28 KB) | sipariş CRUD, aşama, durum, arşiv | oturum + yetki |
| gonderilenler, siparis_gecmis, istatistik, rapor | arşiv, geçmiş, sayaç, rapor | oturum (+rapor_gor) |
| durumlar, sablonlar, etiket_sablonlari, sistem_ayarlari | ayar listeleri | oturum + yetki |
| etiket_zip_olustur.php (26 KB) | etiket PNG ZIP üretimi (GD) | oturum |
| siparis_gorselleri, siparis_isaretleri | sipariş görsel/işaret | oturum |
| svg_uretim_takip, svg_uretim_durum_getir, …_toplu_getir, uretim_dosya_log | üretim sayaçları | oturum |
| tek_tus_siparis.php | hızlı sipariş | oturum |
| kullanicilar.php | kullanıcı yönetimi | kullanici_yonet |
| odemeler.php, yaklasan_odemeler_panel.php | taksit planları | admin |
| emanetler, malzeme_notlari, admin_todo, duyurular, bildirimler | yan defterler | oturum |
| ses_gonder, ses_kontrol, ses_yonetimi, hazir_random_ses | monitör sesleri | oturum |
| kargo_durum.php | kargo akışı | admin/personel |
| cikis.php | çıkış | — |
| **siparis_gorsel_upload.php** | görsel yükleme | **yok** (ölü kod gibi, ama erişilebilir) |
| **svg_durum.php** | durum okuma | **yok**; `$db` tanımsız → çalışmaz (ölü kod) |

**Tablolar (`buraktur_atolye_panel`)**

| Tablo | Amaç | Satır |
|---|---|---|
| kullanicilar | personel/admin | 6 |
| siparisler (FK durum_id→durumlar) | aktif siparişler (müşteri, alıcı, telefon, adres, WhatsApp ham metni, aşamalar JSON) | 324 |
| gonderilenler | kargolanan sipariş arşivi (siparişin kopyası) | 232 |
| siparis_gecmis | alan değişiklik geçmişi | 764 |
| siparis_gorselleri / siparis_isaretleri | sipariş görselleri, anahtar-değer işaretler | 305 / 570 |
| siparis_svg_uretim_takip / siparis_uretim_durumlari / uretim_dosya_log / urun_dosyalari | üretim sayaçları ve dosya kayıtları (3–4 tablo aynı işi kısmen tekrarlar) | 490 / – / – / 4 |
| durumlar / urun_sablonlari / uretim_sablonlari / etiket_sablonlari | durumlar, ürün tipi→aşamalar, SVG şablonları, etiket şablonları | 3 / 8 / 5 / 16 |
| odeme_planlari / odeme_taksitleri (FK) | müşteri taksit planı | 1 / 1 |
| emanetler / emanet_cariler | emanet defteri | 54 / 7 |
| bildirimler / duyurular / ses_komutlari / admin_todo / malzeme_notlari | bildirim, duyuru, monitör sesi, yapılacak, eksik | 5 654 / – / 59 / 3 / 2 |
| sistem_log / sistem_ayarlari / gunluk_istatistik | log, ayar, günlük sayaç | 1 249 / 1 / 40 |

`kurulum.sql` yalnız 8 tablo içerir; diğer 18 tablo API dosyalarında çalışma anında `CREATE TABLE IF NOT EXISTS` ile oluşur → kurulum betiği canlıyla uyumsuz.
PHP: en az 8.0 (canlı 8.2). Uzantılar: pdo_mysql, gd, zip, mbstring. Dış servis: **yok** (Google Fonts CSS dışında). Collation karışık: çoğu `utf8mb4_turkish_ci`, bazıları `unicode_ci`, biri `0900_ai_ci`.

---

## 2. Örtüşmeler

### 2.1 Tablo adı çakışması
**Yok.** İki DB'nin tablo adları kesişmiyor (içerik tarafı `ai_*`, `app_*`, `ky_*`, `folyo_*`, `pinterest_*` önekli; sipariş tarafı Türkçe adlar). Tek DB'ye taşımada yeniden adlandırma zorunlu değil.

### 2.2 `icerik/modules/atolye/zip_paket/siparisler` = siparis'in eski, kırık kopyası
| Dosya | Durum |
|---|---|
| `uretim/api/fontlar.php`, `uretim/api/sablonlar.php`, `uretim/kaydet.php` | siparis ile **birebir aynı** (md5) |
| `uretim/index.php` | eski sürüm (82 KB, siparis'te 125 KB) |
| `index.php` | eski sürüm (94 KB, 25.04.2026; siparis'te 425 KB) |
| `config.php`, `giris.php`, `api/` | **yok** → `require 'config.php'` ölümcül hata verir |

Sonuç: menüdeki "Atölye Üretim" modülü (app_modules satırı `atolye`) çalışamaz; ölü kopya. `icerik/kyhome_dashboard_paket/` ise **boş klasör**. İkisi de silinebilir (birleştirmede atölye menüsü gerçek siparis uygulamasına bağlanır).

### 2.3 Kavram örtüşmeleri

| Kavram | icerik | siparis | Not |
|---|---|---|---|
| Kullanıcı | config'te tek admin | `kullanicilar` + rol/yetki | siparis modeli birleşik sistemin temeli olmalı |
| Oturum | PHPSESSID, path `/`, Strict | PHPSESSID, path `/`, Lax | **Aynı alan adında aynı çerezi paylaşıyorlar**: oturum dosyası ortak, anahtarlar farklı (`ky_logged_in` / `uid`). Tek girişe geçişi kolaylaştırır ama bugün çerez ayarları çakışıyor. |
| Etiket üretimi | `etiket` (HTML), `etiket-studyo` (ky_label_*), `uretim-otomasyonu` (etiket PNG) | `etiket_sablonlari` + `etiket_zip_olustur` | **3–4 ayrı etiket aracı** |
| Folyo/SVG kesim | `folyo-kesim` (folyo_jobs: isim+tarih+renk+etiket kodu), `uretim-otomasyonu` (SVG) | `uretim/` + `uretim_sablonlari` + üretim sayaç tabloları | aynı iş; folyo_jobs'taki isimler sipariş bilgisinin **elle yeniden girilmiş** hâli |
| Şablon | folyo_templates, ky_label_templates, ky_uo_templates | uretim_sablonlari, etiket_sablonlari, urun_sablonlari | 6 şablon tablosu |
| Ödeme | `ky_payment_*` (firmanın ödeyeceği: kart, kredi, tedarikçi) | `odeme_*` (müşterinin taksiti) | ad benzer, **iş farklı**; birleştirilmez, adlandırma netleşmeli |
| Ürün | ikas/Trendyol/ürün asistanı (katalog) | `urun_tipi` serbest metin, `urun_sablonlari` (aşamalar) | ortak ürün kimliği (SKU) yok |
| Sipariş | yok | var | web siparişi (`web_siparis_no`) ikas'tan otomatik gelmiyor, elle/WhatsApp ile giriliyor |
| Ayar / log | app_state, ai_logs, backup_logs | sistem_ayarlari, sistem_log | ayrı tutulabilir |
| Fontlar | `storage/folyo/fonts`, etiket-studyo fonts | `uretim/fonts` (13 dosya, aynı font iki yerde: 197 684 baytlık .otf) | tek font deposu kazanç |

---

## 3. Yerelde çalıştırma (Laragon: Apache, PHP 8.3, MySQL 8.4)

**Ön koşul:** PHP uzantıları pdo_mysql, mbstring, curl, zip, gd, fileinfo açık. Apache `AllowOverride All` (her iki `.htaccess` kullanılır). `siparis/.htaccess` Apache 2.2 sözdizimi (`Order/Deny`) kullanır → 2.4'te `mod_access_compat` gerekir (Laragon'da genelde açık) veya `Require all denied`'a çevrilmeli.

**Veritabanı:** iki ayrı yerel DB (`buraktur_icerikyonetim`, `buraktur_atolye_panel`) olarak dökümleri içe aktar. Dökümler gerçek müşteri verisi içerir: yerel kopya da KVKK kapsamında; mümkünse siparis tarafında `siparisler/gonderilenler/bildirimler/sistem_log` için maskeli/anonim kopya kullanılmalı.

**`icerik/app/config.php`** — değişecek sabitler: `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `ADMIN_PASSWORD_HASH` (yeni şifre), `APP_SECRET` (dikkat: değiştirilirse DB'deki şifreli AI anahtarları çözülemez → yerelde anahtarlar Ayarlar'dan yeniden girilir), `UPLOAD_BASE_URL` (boş).

**`siparis/config.php`** — `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `SITE_URL` (canlıda `https://burakturel.com/siparisler`), `DEBUG_MODE` (yerelde true).

**Sabit yollar / adresler**

| Yer | Sabit | Yerelde yapılacak |
|---|---|---|
| `siparis/config.php` `girisKontrol()` | `/siparisler/giris.php` | Klasör adı `siparisler` olmalı **ya da** sabiti göreli yola çevir. Laragon'da en kolayı: `C:\laragon\www\siparisler` → `birlesik\siparis` bağlantısı (junction) veya vhost kökü. |
| `siparis/uretim/api/sablonlar.php` | `/siparisler/config.php` | aynı |
| `siparis/uretim/index.php` | `SITE_URL . '/uretim'` (mutlak URL; iframe için) | `SITE_URL` yerel adres |
| `icerik/modules/pinterest/*` | `https://kyhome.com.tr/sitemap.xml`, site adresi | ayarlardan okunacak; yerelde paylaşım kapalı tutulmalı |
| `icerik/modules/blog`, `pazaryeri` | `kyhome.com.tr` link ve görsel adresleri, WhatsApp numarası | içerik metni; dokunma |
| `icerik/modules/urun-asistani` | ayarlardaki `base_url` (HTTPS modül adresi) | yerel URL |
| Cron | `pinterest/cron_generate.php`, `cron_publish.php`, `folyo-kesim/cron_cleanup.php` (`/home/KULLANICI/...`) | yerelde çalıştırma (canlıya paylaşım yapar) |

**Yerelde dikkat:** Pinterest yayın cron'u ve AI anahtarları canlı hesaplara gider; yerelde `pinterest_settings` ve `ai_providers` anahtarlarını boşalt.

---

## 4. Birleştirme seçenekleri

Bağlam: tek işletme (KY Home), 1 yönetici + ~5 personel, iki uygulama aynı alan adında, ikisi de düz PHP 8 + PDO + MySQL. Asıl ağrı: iki giriş, iki kullanıcı modeli, sipariş bilgisinin üretim araçlarına elle yeniden yazılması, 3–4 kopya etiket/folyo aracı.

### Seçenek A — "Kabuk birleştirme": iki uygulama, tek giriş, iki DB
siparis kodu yerinde kalır; tek giriş sayfası `kullanicilar` tablosuna bakar, oturuma hem `uid/rol/yetkiler` hem `ky_logged_in` yazar. İçerik kabuğu menüsünde "Atölye" → gerçek `siparis/` uygulaması. İçerik paneli `config.php` admin'i yerine `kullanicilar`daki admin rolünü kullanır.
- Kazanç: en az kod değişikliği, geri alınabilir, günlük işi durdurmaz. Oturum zaten aynı çerezde.
- Kayıp: iki DB bağlantısı, iki `config`, etiket/folyo kopyaları yerinde kalır, siparişten üretime veri akışı hâlâ yok.

### Seçenek B — "Modüler monolit": tek uygulama, tek DB, siparis bir modül olur (**önerilen hedef**)
Tek kod tabanı (`icerik` iskeleti: `app/`, `modules/`), tek DB. siparis tabloları önek almadan aynı DB'ye taşınır (çakışma yok). siparis `modules/atolye/` olur; `config.php`'si içerik `app/db.php` + ortak `auth` kullanan ince bir uyum katmanına (`$pdo = db()`, `girisKontrol`, `yetkiVar`) dönüşür, böylece 425 KB'lık sayfalar ilk aşamada **dokunulmadan** çalışır. Sonra folyo/etiket modülleri sipariş satırından beslenir ("bu siparişin etiketini/kesimini üret").
- Kazanç: tek kullanıcı/yetki modeli, tek yedek, tek bağlantı; sipariş→üretim bağlantısı (FK ile `siparis_id`) mümkün; içerik panelindeki yedekleme, modül menüsü, tema zaten var.
- Kayıp: DB birleştirme bir kerelik taşıma işi (collation farkı: turkish_ci vs unicode_ci; sorgular arası JOIN'de dikkat); iki uygulama aynı DB kullanıcısını paylaşır (bir modüldeki açık diğerinin verisine erişir).

### Seçenek C — Sıfırdan yeniden yazım (ör. tek çatı, framework)
Kod kalitesi sorunlarını kökten çözer ama 425 KB'lık iş kuralları (WhatsApp ayrıştırma, çift isim, aşama akışı) belgelenmemiş; atölye her gün kullanıyor. **Önerilmez** (yüksek risk, uzun süre, geri dönüşü zor).

### Öneri: B'ye A üzerinden kademeli geçiş (strangler yaklaşımı)
Gerekçe: A'nın ilk adımları B'nin de ilk adımları; her adım tek başına çalışır ve geri alınabilir. Tek DB, çünkü tablo çakışması yok, aynı sunucu/aynı MySQL ve küçük veri (toplam ~1,6 MB döküm); iki DB'yi ayrı tutmanın tek getirisi (izolasyon) bu ölçekte maliyetine değmez.

**Geçiş sırası**
1. **Acil güvenlik (§0)** — canlıda şifre, `APP_SECRET`, `yedek.zip`, oturumsuz yüklemeler. Ahmet onayı.
2. **Yerel çalışır kopya** (§3) + git'te temel çizgi; `php -l` ve her sayfanın 200 döndüğü bir duman testi listesi.
3. **Ölü kodu temizle:** `icerik/modules/atolye/zip_paket`, `icerik/kyhome_dashboard_paket`, `siparis/uretim/index.zip`, referanssız patch dosyaları (§5). `app_modules.atolye` girişini gerçek siparis adresine çevir.
4. **Ortak oturum çekirdeği:** tek `session_name` (örn. `KYSESS`), tek çerez ayarı, `session_regenerate_id`, CSRF yardımcısı, giriş deneme sınırı. siparis'in `config.php`'si ayar + bağlantı + oturum olarak üçe bölünür (davranış aynı).
5. **Tek giriş (A):** `kullanicilar` tek kaynak; içerik paneli `ADMIN_*` sabitleri yerine `rol=admin` (veya yeni yetki `icerik_yonet`). Personel içerik paneline giremez.
6. **Tek DB (B):** siparis tablolarını `buraktur_icerikyonetim`'e (veya yeni ortak DB'ye) taşı; önce yerelde, sonra canlıda bakım penceresinde (yedek → içe aktar → config'i çevir → duman testi → eski DB bir süre salt okunur dursun). `kurulum.sql`'i canlı yapıdan yeniden üret; çalışma anı `CREATE TABLE`'ları tek migration dosyasına topla.
7. **siparis'i modül yap:** `siparis/` → `modules/atolye/`; uyum katmanıyla aynı sayfalar çalışır. `/siparisler/` sabit yolları göreli yapılır; eski adrese yönlendirme (301) bırakılır.
8. **Sipariş → üretim köprüsü:** folyo-kesim / etiket-studyo'ya "siparişten al" (siparis_id ile); siparis'teki üretim sayaçları tek tabloda toplanır.
9. **Araç sadeleştirme:** etiket (HTML) / etiket-studyo / uretim-otomasyonu / siparis etiket+uretim arasından hangisinin kalacağına **Ahmet ve atölye** karar verir; kalanlar arşivlenir.
10. **index.php'nin parçalanması** (en son, isteğe bağlı): sekme başına dosya + ortak JS; tekrar eden fonksiyonların tek kopyası.

**Riskler**
- Atölye her gün kullanıyor: adım 6–7 bakım penceresi + geri dönüş planı (eski DB ve eski klasör korunur) ister.
- Gizli bağımlılıklar: 425 KB dosyadaki aynı adlı fonksiyonlar (son tanım kazanır) — bölünce davranış değişebilir; adım 10 en sona.
- Collation: turkish_ci/unicode_ci/0900_ai_ci karışık; JOIN'lerde "Illegal mix of collations" hatası. Taşımada tablo bazında korunmalı, ortak sorgularda açık `COLLATE`.
- `APP_SECRET` değişince şifreli AI anahtarları geçersiz olur → anahtarlar yeniden girilir.
- Oturum paylaşımı: çerez adı değişince herkes bir kez çıkış yapar (bilinçli).
- KVKK: tek DB'de müşteri verisi (telefon, adres, WhatsApp ham metni) içerik modülleriyle aynı yetki alanına girer; DB kullanıcı yetkileri ve yedek dosyalarının erişimi gözden geçirilmeli; `bildirimler` (5 654) ve `sistem_log` için saklama süresi yok.
- Modül ZIP yükleyicisi PHP kabul ediyor: tek DB'de bir modül tüm sipariş verisine erişir → yükleyici yalnız `tam_yetki`ye açık olmalı ya da kapatılmalı.

---

## 5. Kod kalitesi sorunları (kısa)

1. **`siparis/index.php` 425 KB / 7 924 satır** tek dosya: 19 `<script>`, 6 `<style>` bloğu; `ikiWaFormaAktar`, `ikiWaAyir`, `ikiCiftParse`, `ikiTeslimatParse`, `ikiTekTusOnizlemeAc`, `ikiWaBulKopyala` **4'er kez** tanımlı, `siparisHazirMi`/`init` 2'şer kez; ~73 "fix/patch" izi ("Kesin Fix", "HARD FIX 2026-05-02"). Üstüne yaz yöntemiyle büyümüş.
2. **Referanssız yama/ölü dosyalar:** `siparis/script_check.js` (68 KB), `svg_patch.js`, `js/tsv_svg_takip_patch.js`, `admin/js/popup_fix.js`, `uretim/uretim_takip_hook.js`, `inc/common.php`, `assets/js/panel.js`, `kontrol.json`, `uretim/index.zip`, `api/svg_durum.php` (tanımsız `$db`), `api/siparis_gorsel_upload.php`.
3. **Kırık sayfa:** `siparis/emanetler.php` (`../config.php` yanlış yol); içerik tarafında `modules/atolye` kopyası.
4. **Şema yönetimi yok:** siparis'te 18 tablo API içinden çalışma anında oluşuyor, `kurulum.sql` 8 tablo; içerikte `uretim-otomasyonu` da kod içinde CREATE yapıyor.
5. **Güvenlik tutarlılığı:** siparis'te CSRF yok, `session_regenerate_id` yok, yetki kontrolü uçlar arasında tutarsız (bazısı yalnız oturum); içerikte giriş deneme sınırı yok, giriş sayfası varsayılan şifreyi gösteriyor; modül yükleyici PHP kabul ediyor.
6. **Tarayıcıda API anahtarı:** ikas, trendyol, meta, blog modülleri OpenAI/Anthropic'i tarayıcıdan doğrudan çağırıyor (anahtar localStorage/girdi) — merkezi AI motoru varken atlanıyor.
7. **Tekrarlanan veri:** `gonderilenler` sipariş satırının kopyası (arşiv tablo yerine durum alanı yeterli); 3–4 üretim sayaç tablosu (`siparis_svg_uretim_takip`, `siparis_uretim_durumlari`, `uretim_dosya_log`, `urun_dosyalari`) aynı işi tutuyor; aynı fontlar iki klasörde.
8. **Büyük statik dosyalar:** `modules/ikas/index.html` 1,6 MB, `modules/etiket/index.html` 295 KB (gömülü veri/görsel olasılığı yüksek).
9. **Kurulum/README eski:** `siparis/README.txt` bir sürüm notu; `.htaccess` Apache 2.2 sözdizimi.
10. **Depo hijyeni:** `icerik/yedek.zip` (17 MB) ve müşteri yüklemeleri çalışma klasöründe (gitignore'da, ama web kökünde).
