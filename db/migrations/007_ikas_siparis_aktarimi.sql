-- ikas (Admin API, yalniz OKUMA) siparis aktarimi.
-- siparisler: etiket kodu ("ET-06" bicimi; onek onemsiz, numara esler). Sablon bulunursa etiket_sablon_id de dolar.
ALTER TABLE siparisler ADD COLUMN etiket_kodu VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NULL DEFAULT NULL;

-- Her ikas siparis SATIRI icin bir kayit: (ikas_order_id, ikas_line_id) tekil -> tekrar cekmede cift kayit olmaz.
-- son_degerler: ikas'tan en son yazdigimiz alan degerleri; siparis alani bundan farkliysa Ahmet elle degistirmistir, ezilmez.
-- siparis_id NULL: uretim gerektirmeyen satir (kayit tutulur, siparis acilmaz).
CREATE TABLE IF NOT EXISTS `ikas_siparis_satir` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ikas_order_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `ikas_line_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `siparis_id` int DEFAULT NULL,
  `siparis_no_ikas` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `urun_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `urun_sku` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `urun_ad` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `eslesti` tinyint(1) NOT NULL DEFAULT '0',
  `uretim_gerekir` tinyint(1) NOT NULL DEFAULT '1',
  `iptal` tinyint(1) NOT NULL DEFAULT '0',
  `son_degerler` json DEFAULT NULL,
  `ikas_guncelleme` datetime DEFAULT NULL,
  `ilk_cekim` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `son_cekim` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ikas_satir` (`ikas_order_id`,`ikas_line_id`),
  KEY `idx_ikas_satir_siparis` (`siparis_id`),
  KEY `idx_ikas_satir_eslesti` (`eslesti`),
  CONSTRAINT `fk_ikas_satir_siparis` FOREIGN KEY (`siparis_id`) REFERENCES `siparisler` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Ham ikas JSON'u (KVKK: 180 gun sonra silinir; bin/ikas-cek.php her calismada temizler).
CREATE TABLE IF NOT EXISTS `ikas_siparis_ham` (
  `ikas_order_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `cekildi` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ikas_order_id`),
  KEY `idx_ikas_ham_cekildi` (`cekildi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Urun -> urun sablonu eslemesi. tip: urun_id | sku | ad (ad: icerir, buyuk/kucuk harf fark etmez). Ilk eslesen (sira) kazanir.
CREATE TABLE IF NOT EXISTS `ikas_urun_esleme` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tip` enum('urun_id','sku','ad') CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL DEFAULT 'ad',
  `desen` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `urun_sablon_id` int DEFAULT NULL,
  `uretim_gerekir` tinyint(1) NOT NULL DEFAULT '1',
  `sira` int NOT NULL DEFAULT '10',
  PRIMARY KEY (`id`),
  KEY `idx_ikas_urun_esleme_sira` (`sira`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Secenek adi -> siparis alani. alan: metal_renk | gelin | damat | tarih | etiket_var | etiket_kodu | detay | uyari | yok
-- (detay: etiketiyle "Ad: deger" satiri olarak siparis notlarina yazilir)
CREATE TABLE IF NOT EXISTS `ikas_alan_esleme` (
  `id` int NOT NULL AUTO_INCREMENT,
  `secenek_adi` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `alan` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `etiket` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ikas_alan_secenek` (`secenek_adi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
INSERT IGNORE INTO ikas_alan_esleme (secenek_adi, alan, etiket) VALUES
 ('Konsept Rengi', 'metal_renk', NULL),
 ('Gelin İsmi', 'gelin', NULL),
 ('Damat İsmi', 'damat', NULL),
 ('Tarih', 'tarih', NULL),
 ('Çikolata Etiketi Seç', 'etiket_var', NULL),
 ('Çikolata Etiketi', 'etiket_kodu', NULL),
 ('Çikolata Sunumluğu Seçimi', 'detay', 'Sunumluk'),
 ('Sunumluk Modeli', 'detay', 'Sunumluk modeli'),
 ('Ekstra Çikolata', 'detay', 'Ekstra çikolata'),
 ('Sipariş Hakkında Detaylar', 'uyari', NULL);

-- Anahtar/deger: erisim belirteci onbellegi (access_token, bitis), son eslesme zamani ve sonucu.
CREATE TABLE IF NOT EXISTS `ikas_ayar` (
  `anahtar` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `deger` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `guncelleme` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`anahtar`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
