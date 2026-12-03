-- ikas urun ADINDAN parca cikaran kural motoru (acik urun eslemesi yoksa). Her satir: anahtar kelimeler (virgulle) -> parcalar (virgulle).
-- Anahtar kelime kelime BASINDA eslesir (Turkce harf/kesme duyarsiz): "gul" -> "gulu" ama "annegulu" icinde degil. Cikti sirasi: satir sirasi.
CREATE TABLE IF NOT EXISTS `ikas_parca_kural` (
  `id` int NOT NULL AUTO_INCREMENT,
  `anahtar` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `parcalar` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `sira` int NOT NULL DEFAULT '10',
  PRIMARY KEY (`id`),
  KEY `idx_ikas_parca_kural_sira` (`sira`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
INSERT INTO ikas_parca_kural (anahtar, parcalar, sira)
SELECT * FROM (
  SELECT 'buket, aranjman, çiçek, gül, şakayık, lilyum, gonca' AS a, 'Buket' AS p, 10 AS s
  UNION ALL SELECT 'çikolata, sunumluk, cam kutu, madlen', 'Çikolata', 20
  UNION ALL SELECT 'tepsi', 'Tepsi', 30
  UNION ALL SELECT 'kurdele', 'Kurdele', 40
  UNION ALL SELECT 'ayna yazısı', 'Ayna yazısı', 50
  UNION ALL SELECT 'kavanoz', 'Bal kavanozu', 60
  UNION ALL SELECT 'kahve', 'Damat kahvesi', 70
  UNION ALL SELECT 'anne gülü, annegülü', 'Anne gülü', 80
) t WHERE NOT EXISTS (SELECT 1 FROM ikas_parca_kural);
INSERT IGNORE INTO ikas_ayar (anahtar, deger) VALUES ('parca_son', 'Ambalaj');
-- Sablonsuz (kuraldan gelen) siparislerde parca SIRASI: adimlar JSON'u MySQL'de anahtarlari yeniden siralar, bu yuzden sira burada (dizi) tutulur.
ALTER TABLE siparisler ADD COLUMN parca_sirasi JSON NULL DEFAULT NULL;
