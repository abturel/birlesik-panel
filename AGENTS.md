# Birleşik panel (KY Home atölye) — içerik yönetimi + sipariş sistemi

Düz PHP 8.3 · MySQL · Apache (Laragon). Sahibi: Ahmet. İletişim her zaman Türkçe, kısa ve öz; önce iş, sonra kısa rapor.
Güncel durum, migration listesi ve canlı geçiş sırası: **docs/durum.md** (önce onu oku). Envanter: docs/envanter.md, güvenlik denetimi: docs/guvenlik-denetimi.md.

## Kurallar
- Kaynak: GitHub `abturel/birlesik-panel` (özel, `main`). Commit serbest; GitHub push ve canliya yukleme yalnizca Ahmet onayiyla. İki makine: dükkân ve ev; işe başlarken `git pull` + `php bin/migrate.php`.
- Depoya GİRMEYENLER: `icerik/app/config.php`, veritabanı dökümleri (`sql/`, `yedek/`, *.zip — müşteri verisi, KVKK), yüklemeler (`uploads/`, `storage/`), `tasarim/ekran/gercek/` (gerçek veri içeren ekran görüntüleri).
- Şema değişikliği yalnız `db/migrations/NNN_*.sql` ile; sonra `php bin/sema-dok.php` (db/schema.sql'i günceller).
- Canlıya (burakturel.com) yükleme, canlı veritabanı değişikliği, veri silme ve ikas'a yazma: Ahmet'in açık onayı. ikas yalnız OKUNUR.
- Canli sunucuya yukleme ve GitHub push yalnizca Ahmet'in acik onayiyla; canlida dosya silen hicbir komut kullanilmaz; once yedek alinir.
- Her değişiklikten sonra: değişen PHP'lerde `php -l`, ilgili sayfalar 200, telefon (390 px) ve masaüstünde görsel kontrol.
- Tasarım dili `icerik/assets/ui/` + **docs/tasarim-sistemi.md** (soğuk açık gri zemin, tek vurgu lacivert #1e3a8a, hap düğmeler; kırmızı YALNIZ gecikmiş işte ve küçük — satır/kart boyanmaz; Ahmet "her şey kırmızı/uyarı gibi" dedi). Eski modül sayfaları `assets/ui/eski-uyum.css` ile aynı görünüme getirilir. Monitör: koyu, liste (sütun değil).
- **Ayarlar tek sayfada** (Ahmet 18.12.2026): `icerik/ayarlar.php` (gruplar + arama). Her YENİ ayar `icerik/app/ayar_kayit.php` listesine eklenir: küçük ayar → ayarlar.php'de kart (`ayar-api.php`), büyük modül ayar ekranı → `gom` (iframe; kabuk sayfalarında `?gomulu=1`). Modüllerin içine yeni dağınık ayar formu konmaz; eski yerde yalnız "Ayarlar › Grup'a taşındı" bağlantısı kalır. Değerler mevcut anahtarlarda kalır (taşıma yalnız arayüz).
- Personel ekranında fiyat, müşteri telefonu/adresi gösterilmez. Tüm kalıcı veri sunucuda (tarayıcı localStorage'a kalıcı veri yazılmaz).
- Yerelde AVG HTTPS taraması var: ikas için config'te `IKAS_CA_FILE` (C:\laragon\etc\ssl\cacert-yerel.pem); CLI'da `php -d curl.cainfo=...`.

## Evde ilk kurulum
1. `C:\laragon\www` içinde `git clone https://github.com/abturel/birlesik-panel.git birlesik`
2. `icerik/app/config.example.php` → `icerik/app/config.php` (DB_NAME `bt_birlesik`, yerel MySQL root).
3. Veritabanı: Ahmet'in getirdiği şifreli zip'i (`yedek/` klasörüne koyar, şifreyi Ahmet verir) PHP ZipArchive ile aç, `bt_birlesik` olarak içe aktar; açılan .sql'i iş bitince sil. Zip yoksa: `php bin/migrate.php --schema` + `php bin/test-siparis-olustur.php` (sahte veri).
4. `php bin/migrate.php`, sonra http://localhost/birlesik/icerik/ (giriş: `ahmet`, yerel test şifresi — Ahmet biliyor).

## VPS geliştirme kopyası (bu klasör)
Bu VPS kopyasıdır. Push öncesi HER ZAMAN Ahmet'e sor. Bu kopyada Pinterest gönderimi ve e-posta kapalıdır; cron YALNIZ ikas okuması (Ahmet, 05.12.2026) ve kypanel bildirim tetiği (Ahmet, 18.12.2026) için açık; ikas'tan yalnız OKUMA açık (Ahmet, 05.12.2026: gerçek veriyle test), ikas'a asla yazılmaz. OpenAI'ye ücretli istek atan işlemleri Ahmet'e sormadan çalıştırma. sql/, yedek/ ve gerçek müşteri görüntüleri asla web'e açılmaz, loglara yazılmaz.
- Kurulum: `sudo bash ~/kurulum/birlesik-dev.sh` (Apache 127.0.0.1:8081 → tailscale serve :8444, yalnız /icerik/ ve /siparisler/ açık). DB: `bt_birlesik_dev`, bilgiler `~/.config/birlesik-dev/` (600); istemci: `mariadb --defaults-extra-file=~/.config/birlesik-dev/my.cnf`.
- Kapatma: config'te `GELISTIRME_KOPYASI=true` (`ky_gelistirme()`: Pinterest token/pin/yayın, pnt_notify_error kapalı; ikas da kapalı) + Apache `sendmail_path=/bin/false`. ikas okuma yalnız `GELISTIRME_IKAS_OKU=true` + IKAS_* dolu iken açılır (`ikas_gelistirmede_kapali()`). Canlı config'e bu sabitler girmez. Elle çekim: `php bin/ikas-cek.php` (önce `--kuru`), `php bin/ikas-urun-cek.php`.
- ikas cron (ahmet crontab'ı): siparişler 5 dakikada bir, ürün kataloğu saatte bir (:17) → `~/.local/bin/birlesik-ikas-cron.sh siparis|urun` (flock ile tek kopya, CLI'da sendmail kapalı). Log: `~/.local/state/birlesik-dev/ikas-cron.log` (yalnız sayılar). Durdurmak: `crontab -e` ile iki satırı yorumla.
- Ödeme bildirimleri (canlıda cron yok; Ahmet 18.12.2026): `*/15 * * * * ~/.local/bin/kypanel-bildirim-tetik.sh` → `bin/vps-odeme-bildirim.js`: kypanel'in salt okunur ucundan (`icerik/odeme-bildirim-veri.php`, X-Tetik-Anahtar; anahtar `~/.config/birlesik-dev/kypanel-tetik.txt`, canlıda yalnız sha256'sı `storage/bildirim/tetik.sha256`) metinleri alır, **masaüstü panelin mevcut Telegram botuyla** gönderir (token/chatId masaüstü panel kasasından yalnız okunur; canlı hostinge bot token'ı GİRMEZ). Başlık "💳 Ödemeler". Tekrar gönderilmeyenler: `~/.local/state/birlesik-dev/odeme-bildirim.json`. Log: `bildirim-cron.log` (yalnız sayılar). Elle: `node bin/vps-odeme-bildirim.js --kuru --saatsiz`. `bildirim-tetik.php` kullanım dışı (boş 404); 020 tablosu `bildirim_gonderimleri` kullanılmıyor.
- ikas'a ürün YAZMA (Ahmet 18.12.2026): yalnız canlıda, `app/ikas_yaz.php` (ayrı özel uygulama anahtarı, ikas_ayar'da şifreli; Ayarlar'daki aç/kapa; varsayılan kapalı). Yeni ürün gizli (PASSIVE) açılır; "Hemen yayınla" seçilirse Ayarlar'daki kanallarda (varsayılan kyhome) VISIBLE (Ahmet 19.12.2026). Sonra güncellenmez. Benzer üründen yeni ürün / toplu ekleme: `app/urun_kaynak.php` (kaynak ürün yalnız okunur). Geliştirme kopyasında `ky_gelistirme()` ile HER ZAMAN kapalı; test yalnız CLI sahte sunucuyla (`$GLOBALS['IY_SAHTE_HTTP']`).
- Ürün ekleme site kuralları (Ahmet 22.12.2026): `app/urun_kural.php` (`ur_denetle`): ad ≤80, emoji/"tören"/akrilik yok, kart rozeti addan (`ur_rozet` = sitedeki sayiOku; JS kopyası urun-ekle.js `rozetOku`), Komple = çiçek+çikolata+söz tepsisi (4'lü değil), tipe göre MEVCUT set (`UR_TUR_SET`; 4'lü otomatik bağlanmaz), "Sunumluk Seçilebilir" etiketi sete/4'lüye göre, "çok satan" gönderilmez, "Kampanyalı Ürün" kullanılmaz, SEO başlık ≤60 / açıklama 140-155. Çikolata adedi farkı yalnız bilgi notu. ikas setlerindeki kural dışı şeyler yalnız listelenir.
- Yurtiçi Kargo (Ahmet 19.12.2026): `app/kargo.php` + `kargo-api.php`, `kargo-etiket.php` (10x10 termal, Code128), `kargoya-verilenler.php`, migration 022 `kargo_gonderi`. Siparişler › seçim › "Kargo etiketi": KOPS SOAP createShipment (açıklama = çift isimleri, ödeme sipariş başına gönderici/alıcı; desi girilmez, şubede ölçülür, API alanına sabit 1 gider), aktif gönderisi olan sipariş listelerden düşer (`app/kargo_haric.php`). Ayarlar › Kargo: kullanıcı/şifre ai_encrypt (ödeme tipine göre iki çift), test/canlı (varsayılan test; testte alıcı kişisel bilgisi Yurtiçi'ne gitmez). Geliştirme kopyasında HER ZAMAN sahte sunucu (VPS'ten Yurtiçi portlarına zaten erişim yok); CLI testi `$GLOBALS['YK_SAHTE_HTTP']`.
- Satır sonu: `core.autocrlf input` (depo LF).
- VPS'te `php bin/sema-dok.php` ÇALIŞTIRMA: MariaDB biçiminde yazar (int(11), JSON→longtext) ve dükkân/ev MySQL 8'de `--schema`'yı bozabilir. Burada migration'ı db/schema.sql'e MySQL biçiminde elle yansıt; tam döküm Laragon'da alınır.
- Canlı config yedekleri (`*.canli.bak.php`) web klasöründe tutulmaz; VPS'te `~/.config/birlesik-dev/` altında (600). Kod bunları yüklemez.

## Ajanlar arası devir (Claude / Codex)
- Ana kural dosyası AGENTS.md'dir; CLAUDE.md yalnızca `@AGENTS.md` satırıyla onu içe aktarır. Kuralları buraya yaz.
- Oturum başında `.panel/devir.md`'yi oku; her anlamlı adımdan sonra güncelle ve gerekiyorsa commit at.
- devir.md bölümleri: Hedef, Şu an yapılan, Biten adımlar, Sıradaki adımlar, Kararlar, Dikkat. Kısa tut; git dışıdır (müşteri verisi yazma).
