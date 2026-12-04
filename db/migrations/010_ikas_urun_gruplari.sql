-- Urun esleme ekraninda suzgec gruplari: urun ADINDAN otomatik gruplar (duzenlenebilir anahtar kelime tablosu) + ikas kategorileri (read_products/read_categories izni olursa).
-- tur: set (2'li/3'lu set), urun (buket, cikolata...), adet (cikolata adedi). Anahtar kelime kelime BASINDA eslesir (Turkce harf/kesme duyarsiz); rakamla bitenler tam sayi eslesir.
CREATE TABLE IF NOT EXISTS `ikas_urun_grup_kural` (
  `id` int NOT NULL AUTO_INCREMENT,
  `grup` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `tur` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL DEFAULT 'urun',
  `anahtar` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `sira` int NOT NULL DEFAULT '10',
  PRIMARY KEY (`id`),
  KEY `idx_ikas_urun_grup_kural_sira` (`sira`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
INSERT INTO ikas_urun_grup_kural (grup, tur, anahtar, sira)
SELECT * FROM (
  SELECT '2''li set' AS g, 'set' AS t, '2li, 2 li, ikili' AS a, 10 AS s
  UNION ALL SELECT '3''lü set', 'set', '3lu, 3 lu, uclu, seti 3', 20
  UNION ALL SELECT 'Buket/Aranjman', 'urun', 'buket, aranjman, cicek', 110
  UNION ALL SELECT 'Çikolata/Sunumluk', 'urun', 'cikolata, sunumluk, cam kutu', 120
  UNION ALL SELECT 'Tepsi', 'urun', 'tepsi', 130
  UNION ALL SELECT 'Kurdele', 'urun', 'kurdele', 140
  UNION ALL SELECT 'Ayna yazısı', 'urun', 'ayna', 150
  UNION ALL SELECT 'Kavanoz', 'urun', 'kavanoz', 160
  UNION ALL SELECT 'Anne gülü', 'urun', 'anne gul, annegul', 170
  UNION ALL SELECT 'Damat kahvesi', 'urun', 'kahve', 180
  UNION ALL SELECT '70 çikolata', 'adet', '70 cikolata, 70 cam kutu, sunumluk 70, 70 adet, 70 parca', 210
  UNION ALL SELECT '80 çikolata', 'adet', '80 cikolata, 80 cam kutu, sunumluk 80, 80 adet, 80 parca', 220
  UNION ALL SELECT '100 çikolata', 'adet', '100 cikolata, 100 cam kutu, sunumluk 100, 100 adet, 100 parca', 230
) t WHERE NOT EXISTS (SELECT 1 FROM ikas_urun_grup_kural);
CREATE TABLE IF NOT EXISTS `ikas_kategori` (
  `id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `ad` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
ALTER TABLE ikas_urun ADD COLUMN kategori_idleri JSON NULL DEFAULT NULL;
