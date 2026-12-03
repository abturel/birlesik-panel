-- Etiket araci kalici verisi (tarayici localStorage yerine tek kaynak: sunucu).
-- k: izinli anahtar (api.php beyaz listesi), v: uygulamanin yazdigi ham metin (JSON ya da data URL).
CREATE TABLE IF NOT EXISTS `etiket_store` (
  `k` varchar(64) NOT NULL,
  `v` mediumtext NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` varchar(60) NOT NULL DEFAULT '',
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
UPDATE app_modules SET entry_path='modules/etiket/index.php' WHERE slug='etiket';
