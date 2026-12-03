-- ikas urun katalogu + urun eslemesi (parca / folyo kalemi / cikolata adedi) + siparis folyo kalemleri + etiket sayfa sayisi.
-- ikas_urun: id = ikas urun kimligi. esleme_tarihi dolu = Ahmet bu urunu eslemis ("Eslendi"). parcalar JSON dizi (bos = urun adi kurali calisir).
CREATE TABLE IF NOT EXISTS `ikas_urun` (
  `id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `ad` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `sku` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `gorsel_url` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `kaynak` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL DEFAULT 'api',
  `son_cekim` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `parcalar` json DEFAULT NULL,
  `uretim_gerekmez` tinyint(1) NOT NULL DEFAULT '0',
  `cikolata_adedi` int DEFAULT NULL,
  `esleme_tarihi` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ikas_urun_esleme_tarihi` (`esleme_tarihi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Folyo kalemi turleri (Kurdele yazisi...). sablon_id: folyo_templates kaydi (isim+tarih); sablon_tarihsiz_id: tarihsiz sablon (bos = ayni sablon, tarih bos).
CREATE TABLE IF NOT EXISTS `folyo_tur` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ad` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `sablon_id` int DEFAULT NULL,
  `sablon_tarihsiz_id` int DEFAULT NULL,
  `sira` int NOT NULL DEFAULT '10',
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_folyo_tur_ad` (`ad`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
INSERT IGNORE INTO folyo_tur (ad, sira, sablon_id, sablon_tarihsiz_id) VALUES
 ('Kurdele yazısı', 10, (SELECT id FROM folyo_templates WHERE title = 'Buket Kurdelesi' LIMIT 1), (SELECT id FROM folyo_templates WHERE title = 'Buket Kurdelesi Tarihsiz' LIMIT 1)),
 ('Buket yazısı', 20, (SELECT id FROM folyo_templates WHERE title = 'Buket İsmi Nova' LIMIT 1), NULL),
 ('Katlı/sunumluk yazısı', 30, (SELECT id FROM folyo_templates WHERE title = 'Katlı Kurdelesi Nova' LIMIT 1), NULL);

-- Urunun folyo kalemleri (eslemede bir kez girilir).
CREATE TABLE IF NOT EXISTS `ikas_urun_folyo` (
  `urun_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `tur_id` int NOT NULL,
  `adet` smallint NOT NULL DEFAULT '1',
  PRIMARY KEY (`urun_id`,`tur_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Siparisin folyo kalemleri. metin_mod: isim_tarih | isim (tarihsiz) | ozel (ozel_metin). kaynak: urun | elle.
-- durum: bekliyor (is acilamadi: sablon yok) | kuyrukta | kesildi. job_id: folyo_jobs.id (folyo modulunun is kuyrugu).
CREATE TABLE IF NOT EXISTS `siparis_folyo` (
  `id` int NOT NULL AUTO_INCREMENT,
  `siparis_id` int NOT NULL,
  `tur_id` int DEFAULT NULL,
  `tur` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `metin_mod` enum('isim_tarih','isim','ozel') CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL DEFAULT 'isim_tarih',
  `ozel_metin` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `renk` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `adet` smallint NOT NULL DEFAULT '1',
  `kaynak` varchar(6) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL DEFAULT 'urun',
  `durum` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL DEFAULT 'bekliyor',
  `job_id` int unsigned DEFAULT NULL,
  `olusturma` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_siparis_folyo_siparis` (`siparis_id`),
  CONSTRAINT `fk_siparis_folyo_siparis` FOREIGN KEY (`siparis_id`) REFERENCES `siparisler` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Folyo modulunun is kuyrugu: yalniz VERI baglari (modul kodu degismez).
ALTER TABLE folyo_jobs ADD COLUMN siparis_id INT NULL DEFAULT NULL, ADD COLUMN siparis_folyo_id INT NULL DEFAULT NULL, ADD INDEX idx_folyo_jobs_siparis (siparis_id);

-- ikas satirina folyo kalemleri bir kez uygulandi isareti (silinen kalem geri gelmesin).
ALTER TABLE ikas_siparis_satir ADD COLUMN folyo_uygulandi TINYINT(1) NOT NULL DEFAULT 0;

-- Cikolata etiketi: toplam cikolata adedi ve etiket sayfasi (sayfa kapasitesi ayar etiket_sayfa_kapasite, varsayilan 80). Elle degisen sayfa ezilmez.
ALTER TABLE siparisler ADD COLUMN cikolata_adedi INT NULL DEFAULT NULL, ADD COLUMN etiket_sayfa INT NULL DEFAULT NULL, ADD COLUMN etiket_sayfa_elle TINYINT(1) NOT NULL DEFAULT 0;
INSERT IGNORE INTO ikas_ayar (anahtar, deger) VALUES ('etiket_sayfa_kapasite', '80');

-- Secenek eslemeleri: "Konsept Regi" (ikas'taki yazim hatasi) de folyo/metal rengi; "Ekstra Cikolata" sayisi etiket sayfasina eklenir.
INSERT IGNORE INTO ikas_alan_esleme (secenek_adi, alan, etiket) VALUES ('Konsept Regi', 'metal_renk', NULL);
UPDATE ikas_alan_esleme SET alan = 'cikolata_ekstra' WHERE secenek_adi = 'Ekstra Çikolata' AND alan = 'detay';
