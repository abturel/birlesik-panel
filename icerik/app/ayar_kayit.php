<?php
/**
 * TUM AYARLARIN LISTESI (Ahmet 18.12.2026: ayarlar tek "Ayarlar" sayfasinda). Yeni bir ayar eklenince BURAYA da eklenir.
 * Ogeler:
 *   tur 'kart' : ayarlar.php icinde dogrudan duzenlenir (kart = ayarlar.php'deki kart kimligi; kayit ayar-api.php / ilgili API).
 *   tur 'gom'  : ayar ekrani buyuk bir modulun icinde; Ayarlar sayfasinda cerceve (iframe) olarak acilir.
 *                src icerik/'e gore sabit yol (kullanicidan gelmez); kabuk sayfalarinda ?gomulu=1 (menusuz). tikla: yuklenince tiklanacak sekme/dugme.
 *   ara        : arama icin ek sozcukler.
 */
function ky_ayar_gruplari(): array {
  return [
    'genel' => ['Genel', 'ev', 'Kullanıcılar, yetkiler ve sistem durumu.'],
    'siparis-ikas' => ['Siparişler & ikas', 'siparis', 'ikas bağlantısı, yazma anahtarı, sipariş durumları, şablonlar.'],
    'etiket-folyo' => ['Etiket & Folyo', 'etiket', 'Etiket kalıbı, fontlar, şablonlar, folyo stüdyoları.'],
    'urun-icerik' => ['Ürün & İçerik', 'urun', 'Yapay zekâ modeli ve anahtarları, yazım kılavuzu, sosyal medya.'],
    'kargo' => ['Kargo', 'kargo', 'Yurtiçi Kargo bağlantısı, gönderici bilgisi, varsayılan desi.'],
    'odeme' => ['Ödemeler & Tedarikçiler', 'odeme', 'Ödeme kontrolü penceresi (aç/kapa) ve erteleme kuralları.'],
    'bildirim' => ['Bildirimler', 'zil', 'Telegram ödeme bildirimleri, sipariş sesleri.'],
    'personel' => ['Personel & Monitör', 'personel', 'Atölye ekranı anahtarları, ses ve motivasyon.'],
    'sistem' => ['Sistem', 'ayar', 'Yedek, modüller, resim temizliği, tüm modüller.'],
  ];
}

function ky_ayar_ogeleri(): array {
  $at = 'modules/atolye/index.php';
  return [
    // Genel
    ['id' => 'kullanicilar', 'grup' => 'genel', 'baslik' => 'Kullanıcılar ve yetkiler', 'aciklama' => 'Yönetici/personel hesapları, şifreler, roller.', 'tur' => 'gom', 'src' => $at, 'tikla' => '.tab[data-tab="kullanicilar"]', 'ara' => 'kullanıcı personel rol şifre yetki hesap'],
    ['id' => 'sistem-durum', 'grup' => 'genel', 'baslik' => 'Sistem durumu', 'aciklama' => 'Ortam, bağlantılar ve anahtarların durumu (salt okunur).', 'tur' => 'kart', 'ara' => 'firma ortam canlı geliştirme php sürüm'],
    // Siparisler & ikas
    ['id' => 'ikas-baglanti', 'grup' => 'siparis-ikas', 'baslik' => 'ikas sipariş okuma', 'aciklama' => 'Okuma anahtarının durumu ve sipariş aktarımının başlangıç tarihi.', 'tur' => 'kart', 'ara' => 'ikas senkron okuma başlangıç tarihi client'],
    ['id' => 'ikas-yaz', 'grup' => 'siparis-ikas', 'baslik' => 'ikas ürün yazma', 'aciklama' => 'Yeni ürün → ikas\'a gönder: ayrı anahtar, bağlantı testi, gönderme aç/kapa, yeni ürün stoğu, hemen yayınla (kanallar, varsayılan).', 'tur' => 'kart', 'ara' => 'ikas yazma gönder anahtar client secret stok yayınla yayın kanal görünür gizli'],
    ['id' => 'ikas-kural', 'grup' => 'siparis-ikas', 'baslik' => 'ikas parça kuralları ve eşlemeler', 'aciklama' => 'Ürün adından parça çıkarma kuralları, ürün ve alan eşlemeleri.', 'tur' => 'gom', 'src' => 'ikas.php?gomulu=1', 'ara' => 'parça kural eşleme alan seçenek'],
    ['id' => 'durumlar', 'grup' => 'siparis-ikas', 'baslik' => 'Sipariş durumları', 'aciklama' => 'Üretim aşamaları/durum listesi.', 'tur' => 'gom', 'src' => $at, 'tikla' => '.tab[data-tab="durumlar"]', 'ara' => 'durum aşama'],
    ['id' => 'urun-sablon', 'grup' => 'siparis-ikas', 'baslik' => 'Ürün şablonları ve metal seçenekleri', 'aciklama' => 'Sipariş girişindeki ürün şablonları; metal renk seçenekleri.', 'tur' => 'gom', 'src' => $at, 'tikla' => '.tab[data-tab="sablonlar"]', 'ara' => 'şablon metal altın gümüş'],
    // Etiket & Folyo
    ['id' => 'etiket-kalip', 'grup' => 'etiket-folyo', 'baslik' => 'Etiket kalıbı ve baskı sayfası', 'aciklama' => 'Kalıp (ARMS/KY), sayfa düzeni, şablon kütüphanesi.', 'tur' => 'gom', 'src' => 'modules/etiket/index.php', 'tikla' => '.tab[data-tab="sablon"]', 'ara' => 'kalıp arms sayfa baskı şablon a4'],
    ['id' => 'etiket-font', 'grup' => 'etiket-folyo', 'baslik' => 'Etiket fontları', 'aciklama' => 'Yüklü yazı tipleri.', 'tur' => 'gom', 'src' => 'modules/etiket/index.php', 'tikla' => '.tab[data-tab="fontlar"]', 'ara' => 'font yazı tipi'],
    ['id' => 'etiket-sablonlari', 'grup' => 'etiket-folyo', 'baslik' => 'Etiket şablonları (varsayılanlar)', 'aciklama' => 'Ürün tipine göre etiket şablonu ve varsayılan konumlar.', 'tur' => 'gom', 'src' => $at, 'tikla' => '.tab[data-tab="etiketler"]', 'ara' => 'şablon varsayılan konum'],
    ['id' => 'hazir-metin', 'grup' => 'etiket-folyo', 'baslik' => 'Ekstra metin listesi', 'aciklama' => 'Etiket baskısındaki "+ Metin" kısa listesi.', 'tur' => 'kart', 'ara' => 'hazır metin ekstra ek'],
    ['id' => 'etiket-kapasite', 'grup' => 'etiket-folyo', 'baslik' => 'Etiket sayfa kapasitesi', 'aciklama' => 'Bir etiket sayfasına sığan çikolata adedi.', 'tur' => 'kart', 'ara' => 'kapasite çikolata sayfa'],
    ['id' => 'folyo-turler', 'grup' => 'etiket-folyo', 'baslik' => 'Folyo türleri', 'aciklama' => 'Kurdele/buket yazısı türleri ve folyo şablonları.', 'tur' => 'gom', 'src' => 'folyo-turler.php?gomulu=1', 'ara' => 'folyo tür kurdele'],
    ['id' => 'folyo-ck', 'grup' => 'etiket-folyo', 'baslik' => 'Çiçek-çikolata folyo stüdyosu ayarları', 'aciklama' => 'Rulo genişliği, boşluk, kenar, döndürme, saklama süresi.', 'tur' => 'gom', 'src' => 'modules/folyo-kesim/index.php?studyo=cicek_cikolata', 'tikla' => '#openSettings', 'ara' => 'folyo kesim rulo genişlik'],
    ['id' => 'folyo-tepsi', 'grup' => 'etiket-folyo', 'baslik' => 'Tepsi folyo stüdyosu ayarları', 'aciklama' => 'Rulo genişliği, boşluk, kenar, döndürme, saklama süresi.', 'tur' => 'gom', 'src' => 'modules/folyo-kesim/index.php?studyo=tepsi', 'tikla' => '#openSettings', 'ara' => 'folyo kesim tepsi rulo'],
    // Urun & Icerik
    ['id' => 'ai-model', 'grup' => 'urun-icerik', 'baslik' => 'Yapay zekâ modeli', 'aciklama' => 'Tüm modüllerin kullandığı model; kaldırılırsa otomatik yedek.', 'tur' => 'kart', 'ara' => 'ai openai gpt model yapay zeka'],
    ['id' => 'oa-sablon', 'grup' => 'urun-icerik', 'baslik' => 'Özel alan şablonları (kategoriye göre)', 'aciklama' => 'Yeni üründe ikas özel alanlarının (Renk, Set Çeşidi, Çiçek Adedi…) kategoriye göre hazır gelen değerleri.', 'tur' => 'kart', 'ara' => 'özel alan şablon renk set çeşidi çiçek adedi cinsi kampanyalı ikas attribute filtre'],
    ['id' => 'ai-motoru', 'grup' => 'urun-icerik', 'baslik' => 'Yapay zekâ anahtarları ve görevler', 'aciklama' => 'Sağlayıcılar (OpenAI, Anthropic…) ve API anahtarları, görev ayarları.', 'tur' => 'gom', 'src' => 'admin/ai.php', 'ara' => 'api anahtar key openai anthropic sağlayıcı görev'],
    ['id' => 'urun-ekle', 'grup' => 'urun-icerik', 'baslik' => 'Yeni ürün: yazım kılavuzu ve kategori standartları', 'aciklama' => 'Ürün açıklama kılavuzu (.md), kategori varsayılanları, ikas listelerini yenileme.', 'tur' => 'gom', 'src' => 'urun-ekle.php?gomulu=1#ayar', 'ara' => 'kılavuz yazım kategori desi sku'],
    ['id' => 'sosyal', 'grup' => 'urun-icerik', 'baslik' => 'Sosyal medya ayarları', 'aciklama' => 'Kurallar, yasak sözcükler, platformlar, otomatik metin.', 'tur' => 'gom', 'src' => 'sosyal.php?gomulu=1#ayar', 'ara' => 'instagram facebook kural yasak platform'],
    ['id' => 'pinterest', 'grup' => 'urun-icerik', 'baslik' => 'Pinterest', 'aciklama' => 'Pano, günlük pin sayısı, saatler, bağlantı.', 'tur' => 'gom', 'src' => 'modules/pinterest/index.php', 'tikla' => '.tab[data-tab="ayarlar"]', 'ara' => 'pin pano board'],
    ['id' => 'urun-asistani', 'grup' => 'urun-icerik', 'baslik' => 'Ürün asistanı ortak ayarları', 'aciklama' => 'Marka, KDV, desi, SKU öneki, istem.', 'tur' => 'gom', 'src' => 'modules/urun-asistani/index.php', 'ara' => 'kdv sku marka'],
    ['id' => 'prompt', 'grup' => 'urun-icerik', 'baslik' => 'İstemler (prompt merkezi)', 'aciklama' => 'Ürün, SEO, blog, reklam ve görsel istemleri.', 'tur' => 'gom', 'src' => 'admin/prompts.php', 'ara' => 'prompt istem seo'],
    ['id' => 'ai-hafiza', 'grup' => 'urun-icerik', 'baslik' => 'AI hafıza ve bilgi deposu', 'aciklama' => 'Marka kuralları, ürün standartları; bilgi dosyaları.', 'tur' => 'gom', 'src' => 'admin/memory.php', 'ara' => 'hafıza marka kural bilgi deposu'],
    ['id' => 'bilgi-deposu', 'grup' => 'urun-icerik', 'baslik' => 'Bilgi deposu dosyaları', 'aciklama' => 'MD/TXT bilgi dosyaları.', 'tur' => 'gom', 'src' => 'admin/knowledge.php', 'ara' => 'bilgi dosya md'],
    // Kargo
    ['id' => 'kargo', 'grup' => 'kargo', 'baslik' => 'Yurtiçi Kargo', 'aciklama' => 'Web servis kullanıcı adı/şifre (gönderici ödemeli, alıcı ödemeli), cari kod, test/canlı, bağlantı testi; etikette görünen gönderici bilgisi; varsayılan desi.', 'tur' => 'kart', 'ara' => 'yurtiçi yurtici kargo api web servis kullanıcı şifre cari kod müşteri kodu gönderici alıcı ödemeli desi etiket barkod test canlı selfservis'],
    // Odemeler
    ['id' => 'odeme-kural', 'grup' => 'odeme', 'baslik' => 'Ödeme uyarısı kuralları', 'aciklama' => 'Ödeme kontrolü penceresi aç/kapa, tekrar süresi, çok erteleme uyarısı; cari tedarikçiler sorulmaz.', 'tur' => 'kart', 'ara' => 'ödeme kontrolü pencere aç kapat ertele zorunlu saat uyarı tedarikçi cari haftalık vadeli'],
    // Bildirimler
    ['id' => 'telegram', 'grup' => 'bildirim', 'baslik' => 'Telegram ödeme bildirimleri', 'aciklama' => 'Günlük özet saati ve gönderim durumu.', 'tur' => 'kart', 'ara' => 'telegram bot özet sabah saat'],
    ['id' => 'siparis-ses', 'grup' => 'bildirim', 'baslik' => 'Sipariş bildirim sesleri', 'aciklama' => 'Yönetici ekranındaki yeni sipariş/bildirim sesleri (kişisel).', 'tur' => 'gom', 'src' => 'modules/atolye/ayarlar.php', 'ara' => 'ses bildirim ses düzeyi'],
    // Personel & Monitor
    ['id' => 'monitor', 'grup' => 'personel', 'baslik' => 'Atölye ekranı (monitör) anahtarları', 'aciklama' => 'Monitör erişim bağlantıları: üret / iptal.', 'tur' => 'gom', 'src' => 'monitor_ayar.php?gomulu=1', 'ara' => 'monitör ekran tv anahtar'],
    ['id' => 'ses-motivasyon', 'grup' => 'personel', 'baslik' => 'Ses ve motivasyon mesajları', 'aciklama' => 'Personel ekranındaki ses düğmeleri ve mesajlar.', 'tur' => 'gom', 'src' => 'modules/atolye/ses_yonetimi.php', 'ara' => 'motivasyon ses düğme'],
    // Sistem
    ['id' => 'yedek', 'grup' => 'sistem', 'baslik' => 'Yedekleme', 'aciklama' => 'Veritabanı, modüller ve yüklemeleri ZIP olarak yedekle.', 'tur' => 'gom', 'src' => 'admin/backup.php', 'ara' => 'yedek zip'],
    ['id' => 'modul', 'grup' => 'sistem', 'baslik' => 'Modül yükleyici', 'aciklama' => 'Modül yükle, aç/kapa.', 'tur' => 'gom', 'src' => 'admin/modules.php', 'ara' => 'modül zip aktif pasif'],
    ['id' => 'resim', 'grup' => 'sistem', 'baslik' => 'Resim temizliği', 'aciklama' => 'ikas için yüklenen ürün görsellerini kontrol et ve sil.', 'tur' => 'gom', 'src' => 'admin/images.php', 'ara' => 'resim görsel temizlik'],
    ['id' => 'uretim-oto', 'grup' => 'sistem', 'baslik' => 'Üretim otomasyonu yönetimi', 'aciklama' => 'Modülün yönetici şifresi.', 'tur' => 'gom', 'src' => 'modules/uretim-otomasyonu/index.php', 'tikla' => 'button[data-tab="admin"]', 'ara' => 'otomasyon şifre'],
    ['id' => 'tum-moduller', 'grup' => 'sistem', 'baslik' => 'Tüm modüller', 'aciklama' => 'Bütün modüllerin listesi (eski "Ayarlar ve tüm modüller" sayfası).', 'tur' => 'gom', 'src' => 'moduller.php?gomulu=1', 'ara' => 'modül liste'],
  ];
}
