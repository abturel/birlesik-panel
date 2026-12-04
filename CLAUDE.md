# Birleşik panel (KY Home atölye) — içerik yönetimi + sipariş sistemi

Düz PHP 8.3 · MySQL · Apache (Laragon). Sahibi: Ahmet. İletişim her zaman Türkçe, kısa ve öz; önce iş, sonra kısa rapor.
Güncel durum, migration listesi ve canlı geçiş sırası: **docs/durum.md** (önce onu oku). Envanter: docs/envanter.md, güvenlik denetimi: docs/guvenlik-denetimi.md.

## Kurallar
- Kaynak: GitHub `abturel/birlesik-panel` (özel, `main`). Her değişiklikten sonra commit + push. İki makine: dükkân ve ev; işe başlarken `git pull` + `php bin/migrate.php`.
- Depoya GİRMEYENLER: `icerik/app/config.php`, veritabanı dökümleri (`sql/`, `yedek/`, *.zip — müşteri verisi, KVKK), yüklemeler (`uploads/`, `storage/`), `tasarim/ekran/gercek/` (gerçek veri içeren ekran görüntüleri).
- Şema değişikliği yalnız `db/migrations/NNN_*.sql` ile; sonra `php bin/sema-dok.php` (db/schema.sql'i günceller).
- Canlıya (burakturel.com) yükleme, canlı veritabanı değişikliği, veri silme ve ikas'a yazma: Ahmet'in açık onayı. ikas yalnız OKUNUR.
- Her değişiklikten sonra: değişen PHP'lerde `php -l`, ilgili sayfalar 200, telefon (390 px) ve masaüstünde görsel kontrol.
- Tasarım dili `icerik/assets/ui/` + **docs/tasarim-sistemi.md** (taş grisi zemin, tek vurgu mürdüm #6b2d4c, hap düğmeler; kırmızı YALNIZ gecikmiş işte ve küçük — satır/kart boyanmaz; Ahmet "her şey kırmızı/uyarı gibi" dedi). Eski modül sayfaları `assets/ui/eski-uyum.css` ile aynı görünüme getirilir. Monitör: koyu, liste (sütun değil).
- Personel ekranında fiyat, müşteri telefonu/adresi gösterilmez. Tüm kalıcı veri sunucuda (tarayıcı localStorage'a kalıcı veri yazılmaz).
- Yerelde AVG HTTPS taraması var: ikas için config'te `IKAS_CA_FILE` (C:\laragon\etc\ssl\cacert-yerel.pem); CLI'da `php -d curl.cainfo=...`.

## Evde ilk kurulum
1. `C:\laragon\www` içinde `git clone https://github.com/abturel/birlesik-panel.git birlesik`
2. `icerik/app/config.example.php` → `icerik/app/config.php` (DB_NAME `bt_birlesik`, yerel MySQL root).
3. Veritabanı: Ahmet'in getirdiği şifreli zip'i (`yedek/` klasörüne koyar, şifreyi Ahmet verir) PHP ZipArchive ile aç, `bt_birlesik` olarak içe aktar; açılan .sql'i iş bitince sil. Zip yoksa: `php bin/migrate.php --schema` + `php bin/test-siparis-olustur.php` (sahte veri).
4. `php bin/migrate.php`, sonra http://localhost/birlesik/icerik/ (giriş: `ahmet`, yerel test şifresi — Ahmet biliyor).
