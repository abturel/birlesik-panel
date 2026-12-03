-- Ortak giris deneme siniri (IP basina). Dosya tabanli sinirlarin yerini alir.
CREATE TABLE IF NOT EXISTS `giris_denemeleri` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `ip` varchar(45) NOT NULL,
  `kullanici` varchar(100) NOT NULL DEFAULT '',
  `zaman` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ip_zaman` (`ip`,`zaman`),
  KEY `kullanici_zaman` (`kullanici`,`zaman`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
