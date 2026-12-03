-- Parca ustlenme: bir siparisin parcalarini (buket, cikolata, tepsi, ambalaj...) kimin yaptigi.
-- Neden ayri tablo (JSON degil): (siparis_id, parca_id) PRIMARY KEY ayni parcanin ayni anda iki kisiye gitmesini
-- veritabani duzeyinde engeller; JSON sutunda oku-degistir-yaz yarisi olurdu. TAMAM bilgisi eskisi gibi
-- siparisler.adimlar / adim_kullanici / adim_tarih'e yazilir (eski ekranlar okumaya devam eder);
-- bu tablo yalniz "kim yapiyor" (tamam olmamis) bilgisini tutar.
CREATE TABLE IF NOT EXISTS `siparis_parca` (
  `siparis_id` int NOT NULL,
  `parca_id` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `kullanici_id` int NOT NULL,
  `ustlenme` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`siparis_id`,`parca_id`),
  KEY `idx_siparis_parca_kullanici` (`kullanici_id`),
  CONSTRAINT `fk_siparis_parca_siparis` FOREIGN KEY (`siparis_id`) REFERENCES `siparisler` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Atolye monitoru icin salt-okunur anahtarlar (yalniz SHA-256 ozeti saklanir; anahtar bir kez gosterilir).
CREATE TABLE IF NOT EXISTS `monitor_anahtarlari` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ad` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `anahtar_hash` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `olusturan` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `olusturma` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `son_kullanim` datetime DEFAULT NULL,
  `iptal` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_monitor_anahtar_hash` (`anahtar_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
