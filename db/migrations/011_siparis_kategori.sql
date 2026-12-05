-- Siparis kategorisi: Siparisler listesindeki URUN sutunu ikas kategorisinden gelir (secenek A, 05.12.2026).
-- Kategori YALNIZ gorunum/filtre icindir: elle secilmez, urunun ikas kategorisinden dolar. Uretim sablonu (urun_tipi / urun_sablonlari)
-- urun bazli kalir; kategoriden sablon TURETILMEZ.
-- ikas_kategori_ayar: kategori ADIYLA (ikas kimligi magazaya ozel; ad canli/yerel ayni) oncelik ve haric.
--   oncelik: kucuk = once (urun birden cok kategorideyse ilk uygun secilir). haric=1: hic secilmez (genel kategoriler).
--   Tabloda olmayan (yeni gelen) kategoriler secilebilir, oncelik 500 sayilir.
CREATE TABLE IF NOT EXISTS `ikas_kategori_ayar` (
  `ad` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `oncelik` int NOT NULL DEFAULT '500',
  `haric` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`ad`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

INSERT INTO ikas_kategori_ayar (ad, oncelik, haric)
SELECT * FROM (
  SELECT '2''li İsteme Çiçeği ve Çikolatası Setleri' AS a, 10 AS o, 0 AS h
  UNION ALL SELECT '3''lü İsteme Çiçeği ve Çikolatası Setleri', 20, 0
  UNION ALL SELECT '4''lü İsteme Çiçeği ve Çikolatası Setleri', 30, 0
  UNION ALL SELECT 'Söz Tepsili Setler', 40, 0
  UNION ALL SELECT 'İsteme Çiçeği ve Çikolatası Setleri', 50, 0
  UNION ALL SELECT 'İsteme Çiçeği Buketleri', 60, 0
  UNION ALL SELECT 'İsteme Çikolatası', 70, 0
  UNION ALL SELECT 'Anne Gülü ve Kardeş Çiçekleri', 80, 0
  UNION ALL SELECT 'Gelin Buketleri', 90, 0
  UNION ALL SELECT 'Şakayık Buketleri ve Setleri', 100, 0
  UNION ALL SELECT 'Gül Buketleri ve Setleri', 110, 0
  UNION ALL SELECT 'Damat Kahvesi Tepsisi Setleri', 120, 0
  UNION ALL SELECT 'Damat Kahvesi Cezvesi', 130, 0
  UNION ALL SELECT 'Mermer Söz Tepsisi Setleri', 140, 0
  UNION ALL SELECT 'Akrilik Söz Tepsisi Setleri', 150, 0
  UNION ALL SELECT 'Cam Söz Tepsisi Setleri', 160, 0
  UNION ALL SELECT 'Kampanyalı Cam Söz Tepsisi Setleri', 170, 0
  UNION ALL SELECT 'Epoksi Söz Tepsisi Setleri', 180, 0
  UNION ALL SELECT 'Düz Pleksi Söz Tepsisi Setleri', 190, 0
  UNION ALL SELECT 'Taşlı Pleksi Söz Tepsisi Setleri', 200, 0
  UNION ALL SELECT 'Kelebek Model Pleksi Söz Tepsisi Setleri', 210, 0
  UNION ALL SELECT 'İncili Pleksi Söz Tepsisi Setleri', 220, 0
  UNION ALL SELECT 'Pleksi Söz Tepsisi Setleri', 230, 0
  UNION ALL SELECT 'Söz ve Nişan Tepsisi Setleri', 240, 0
  UNION ALL SELECT 'Yüzük Kurdelesi ve Söz Kurdelesi', 300, 0
  UNION ALL SELECT 'Söz Makası Çeşitleri', 310, 0
  UNION ALL SELECT 'Yüzüklük ve Yüzük Kutuları', 320, 0
  UNION ALL SELECT 'Masa Üstü İsimlik', 330, 0
  UNION ALL SELECT 'Kişiye Özel Kolonya Şişesi', 340, 0
  UNION ALL SELECT 'Kişiye Özel Hediyeler', 900, 0
  UNION ALL SELECT 'Genel', 999, 1
  UNION ALL SELECT 'Söz ve Nişan Malzemeleri', 999, 1
  UNION ALL SELECT 'Söz ve Nişan Aksesuarları', 999, 1
  UNION ALL SELECT 'Söz ve Nişan Hediyelikleri', 999, 1
) t WHERE NOT EXISTS (SELECT 1 FROM ikas_kategori_ayar);

ALTER TABLE siparisler ADD COLUMN kategori_id varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NULL DEFAULT NULL;
