-- Birlesik semasi (yalniz yapi). bin/sema-dok.php ile uretilir; elle degistirme, migration ekle.
-- Bos veritabanina: php bin/migrate.php --schema

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `admin_todo` (
  `id` int NOT NULL AUTO_INCREMENT,
  `gorev` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `ekleyen_kullanici` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `durum` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL DEFAULT 'bekliyor',
  `olusturma_tarihi` datetime DEFAULT CURRENT_TIMESTAMP,
  `tamamlanma_tarihi` datetime DEFAULT NULL,
  `status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT 'bekliyor',
  `acil` tinyint(1) DEFAULT '0',
  `sabit` tinyint(1) NOT NULL DEFAULT '0',
  `pinned` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_admin_todo_tarih` (`olusturma_tarihi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `ai_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `task_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `provider_slug` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `model_name` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `module` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ok',
  `error_message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `input_chars` int DEFAULT '0',
  `output_chars` int DEFAULT '0',
  `response_ms` int DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ai_memory` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `scope` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'global',
  `title` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tags` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int NOT NULL DEFAULT '100',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_scope_title` (`scope`,`title`),
  KEY `idx_scope_active` (`scope`,`is_active`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ai_prompt_versions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `task_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `snapshot_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_task_key` (`task_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ai_providers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `provider_type` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'openai_compatible',
  `base_url` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `endpoint_path` varchar(300) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `api_key_enc` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `auth_header` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Authorization',
  `auth_prefix` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Bearer',
  `request_template` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `response_path` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `settings_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ai_tasks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `task_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `task_type` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'text',
  `provider_slug` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `model_name` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fallback_provider_slug` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fallback_model_name` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `system_prompt` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `user_template` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `temperature` decimal(3,2) DEFAULT '0.40',
  `max_tokens` int DEFAULT '1200',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `task_key` (`task_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `app_files` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `module` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `public_url` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mime_type` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `size_bytes` bigint unsigned DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `app_modules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `group_name` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Yeni Modüller',
  `icon` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 0xF09FA7A9,
  `entry_path` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `version` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '1.0.0',
  `is_active` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` int NOT NULL DEFAULT '999',
  `is_core` tinyint(1) NOT NULL DEFAULT '0',
  `manifest_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `app_state` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `module` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `item_key` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_module_key` (`module`,`item_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `backup_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `file_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_size` bigint unsigned DEFAULT '0',
  `options_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bildirimler` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tip` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT 'bilgi',
  `mesaj` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `siparis_id` int DEFAULT NULL,
  `siparis_no` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `olusturan` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `tarih` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tarih` (`tarih`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `durumlar` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ad` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `renk` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT '#888',
  `ikon` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT '⚪',
  `listeden_dus` tinyint(1) DEFAULT '0',
  `sira` int DEFAULT '0',
  `aktif` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `duyurular` (
  `id` int NOT NULL AUTO_INCREMENT,
  `baslik` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `icerik` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `popup_sure` int DEFAULT '8',
  `aktif` tinyint(1) DEFAULT '1',
  `olusturan` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `olusturma` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `emanet_cariler` (
  `id` int NOT NULL AUTO_INCREMENT,
  `cari_adi` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `ekleyen_kullanici` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `olusturma_tarihi` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_emanet_cari_adi` (`cari_adi`),
  KEY `idx_emanet_cari_adi` (`cari_adi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `emanetler` (
  `id` int NOT NULL AUTO_INCREMENT,
  `islem_tipi` enum('verdik','aldik') CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL DEFAULT 'verdik',
  `cari_id` int DEFAULT NULL,
  `cari_dukkan` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `malzeme` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `kisi_adi` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `ekleyen_kullanici` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `durum` enum('acik','kapandi') CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL DEFAULT 'acik',
  `olusturma_tarihi` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `kapanma_tarihi` datetime DEFAULT NULL,
  `kapatan_kullanici` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_emanet_durum` (`durum`),
  KEY `idx_emanet_tarih` (`olusturma_tarihi`),
  KEY `idx_emanet_cari_id` (`cari_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `etiket_sablonlari` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kod` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `ad` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `aciklama` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `genislik` int NOT NULL DEFAULT '437',
  `yukseklik` int NOT NULL DEFAULT '437',
  `arka_plan_gold` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `arka_plan_silver` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `font_dosya` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `font_bold` tinyint(1) NOT NULL DEFAULT '0',
  `yazi_rengi_gold` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL DEFAULT '#111111',
  `yazi_rengi_silver` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL DEFAULT '#111111',
  `ayarlar` json DEFAULT NULL,
  `sira` int NOT NULL DEFAULT '99',
  `olusturma` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `guncelleme` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `layout_mode` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL DEFAULT 'inline',
  `show_date` tinyint(1) NOT NULL DEFAULT '1',
  `isim_font_dosya` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `tarih_font_dosya` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `isim_font_bold` tinyint(1) NOT NULL DEFAULT '0',
  `tarih_font_bold` tinyint(1) NOT NULL DEFAULT '0',
  `isim_stroke_width` int NOT NULL DEFAULT '0',
  `tarih_stroke_width` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `kod` (`kod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `etiket_store` (
  `k` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `v` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `folyo_fonts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `filename` varchar(80) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `studyo` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `filename` (`filename`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `folyo_jobs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name1` varchar(200) NOT NULL,
  `name2` varchar(200) NOT NULL DEFAULT '',
  `date_text` varchar(80) NOT NULL DEFAULT '',
  `template_title` varchar(160) NOT NULL,
  `template_data` longtext NOT NULL,
  `quantity` smallint unsigned NOT NULL DEFAULT '1',
  `status` varchar(12) NOT NULL DEFAULT 'pending',
  `cut_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `siparis_id` int DEFAULT NULL,
  `siparis_folyo_id` int DEFAULT NULL,
  `studyo` varchar(20) NOT NULL DEFAULT 'cicek_cikolata',
  PRIMARY KEY (`id`),
  KEY `status_cut` (`status`,`cut_at`),
  KEY `idx_folyo_jobs_siparis` (`siparis_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `folyo_settings` (
  `id` tinyint unsigned NOT NULL,
  `data` longtext NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `folyo_templates` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(160) NOT NULL,
  `data` longtext NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `studyo` varchar(20) NOT NULL DEFAULT 'cicek_cikolata',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `folyo_tur` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ad` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `grup` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL DEFAULT 'genel',
  `ikas_alan` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `sablon_id` int DEFAULT NULL,
  `sablon_tarihsiz_id` int DEFAULT NULL,
  `sablon_n_id` int DEFAULT NULL,
  `sablon_tarihsiz_n_id` int DEFAULT NULL,
  `sira` int NOT NULL DEFAULT '10',
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_folyo_tur_ad` (`ad`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `giris_denemeleri` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `ip` varchar(45) COLLATE utf8mb4_turkish_ci NOT NULL,
  `kullanici` varchar(100) COLLATE utf8mb4_turkish_ci NOT NULL DEFAULT '',
  `zaman` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ip_zaman` (`ip`,`zaman`),
  KEY `kullanici_zaman` (`kullanici`,`zaman`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `gonderilenler` (
  `id` int NOT NULL AUTO_INCREMENT,
  `siparis_no` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `musteri_adi` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `urun_tipi` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `detaylar` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `notlar` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `uyari_notu` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `oncelik` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `adimlar` json DEFAULT NULL,
  `adim_kullanici` json DEFAULT NULL,
  `onaylayan` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `gonderilme` datetime DEFAULT CURRENT_TIMESTAMP,
  `original_siparis_id` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `gunluk_istatistik` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tarih` date NOT NULL,
  `hazirlanan` int NOT NULL DEFAULT '0',
  `kargolanan` int NOT NULL DEFAULT '0',
  `guncelleme` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tarih` (`tarih`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `ikas_alan_esleme` (
  `id` int NOT NULL AUTO_INCREMENT,
  `secenek_adi` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `alan` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `etiket` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ikas_alan_secenek` (`secenek_adi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `ikas_ayar` (
  `anahtar` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `deger` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `guncelleme` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`anahtar`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `ikas_kategori` (
  `id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `ad` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `ikas_kategori_ayar` (
  `ad` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `oncelik` int NOT NULL DEFAULT '500',
  `haric` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`ad`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `ikas_parca_kural` (
  `id` int NOT NULL AUTO_INCREMENT,
  `anahtar` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `parcalar` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `sira` int NOT NULL DEFAULT '10',
  PRIMARY KEY (`id`),
  KEY `idx_ikas_parca_kural_sira` (`sira`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `ikas_siparis_ham` (
  `ikas_order_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `cekildi` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ikas_order_id`),
  KEY `idx_ikas_ham_cekildi` (`cekildi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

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
  `folyo_uygulandi` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ikas_satir` (`ikas_order_id`,`ikas_line_id`),
  KEY `idx_ikas_satir_siparis` (`siparis_id`),
  KEY `idx_ikas_satir_eslesti` (`eslesti`),
  CONSTRAINT `fk_ikas_satir_siparis` FOREIGN KEY (`siparis_id`) REFERENCES `siparisler` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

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
  `urun_turu` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `cikolata_adedi` int DEFAULT NULL,
  `esleme_tarihi` datetime DEFAULT NULL,
  `kategori_idleri` json DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ikas_urun_esleme_tarihi` (`esleme_tarihi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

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

CREATE TABLE IF NOT EXISTS `ikas_urun_folyo` (
  `urun_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `tur_id` int NOT NULL,
  `adet` smallint NOT NULL DEFAULT '1',
  PRIMARY KEY (`urun_id`,`tur_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `ikas_urun_grup_kural` (
  `id` int NOT NULL AUTO_INCREMENT,
  `grup` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `tur` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL DEFAULT 'urun',
  `anahtar` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `sira` int NOT NULL DEFAULT '10',
  PRIMARY KEY (`id`),
  KEY `idx_ikas_urun_grup_kural_sira` (`sira`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `knowledge_chunks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `document_id` bigint unsigned NOT NULL,
  `chunk_order` int NOT NULL DEFAULT '1',
  `content` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_doc_order` (`document_id`,`chunk_order`),
  FULLTEXT KEY `ft_chunk_content` (`content`),
  CONSTRAINT `fk_knowledge_chunks_doc` FOREIGN KEY (`document_id`) REFERENCES `knowledge_documents` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `knowledge_documents` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `scope` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'global',
  `tags` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `file_path` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `original_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_scope_active` (`scope`,`is_active`,`updated_at`),
  FULLTEXT KEY `ft_knowledge_content` (`title`,`tags`,`content`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kullanicilar` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kullanici_adi` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `sifre_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `ad_soyad` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `rol` enum('admin','personel') CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT 'personel',
  `yetkiler` json DEFAULT NULL,
  `aktif` tinyint(1) DEFAULT '1',
  `olusturma` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kullanici_adi` (`kullanici_adi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `ky_label_assets` (
  `file` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `kind` varchar(12) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`file`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ky_label_projects` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `document` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `version` int NOT NULL DEFAULT '1',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `client_key` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `client_key` (`client_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ky_label_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `scene` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `version` int NOT NULL DEFAULT '1',
  `archived` tinyint NOT NULL DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ky_payment_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `plan_id` bigint unsigned NOT NULL,
  `installment_no` smallint unsigned NOT NULL,
  `due_date` date NOT NULL,
  `amount_kurus` bigint unsigned DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plan_installment` (`plan_id`,`installment_no`),
  KEY `due_date` (`due_date`),
  KEY `plan_id` (`plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `ky_payment_plans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(160) NOT NULL,
  `kind` varchar(20) NOT NULL,
  `party` varchar(160) NOT NULL DEFAULT '',
  `color` char(7) NOT NULL DEFAULT '#8b5cf6',
  `notes` text NOT NULL,
  `frequency` varchar(16) NOT NULL,
  `start_date` date NOT NULL,
  `installment_count` smallint unsigned DEFAULT NULL,
  `amount_kurus` bigint unsigned DEFAULT NULL,
  `active` tinyint NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `ky_product_ai_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(100) NOT NULL,
  `gtin` varchar(14) DEFAULT NULL,
  `data` longtext NOT NULL,
  `images` longtext NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `warnings` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  UNIQUE KEY `gtin` (`gtin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `ky_product_ai_settings` (
  `id` int NOT NULL,
  `data` longtext NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `ky_uo_settings` (
  `key` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ky_uo_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `kind` varchar(12) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `color` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `width_mm` decimal(9,2) NOT NULL,
  `height_mm` decimal(9,2) NOT NULL,
  `scene` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `malzeme_notlari` (
  `id` int NOT NULL AUTO_INCREMENT,
  `not_metni` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ekleyen_kullanici` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `olusturma_tarihi` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_olusturma` (`olusturma_tarihi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS `odeme_planlari` (
  `id` int NOT NULL AUTO_INCREMENT,
  `musteri_adi` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `aciklama` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `toplam_tutar` decimal(10,2) NOT NULL,
  `taksit_sayisi` int NOT NULL DEFAULT '1',
  `baslangic_tarihi` date NOT NULL,
  `para_birimi` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT 'TL',
  `olusturan` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `olusturma` datetime DEFAULT CURRENT_TIMESTAMP,
  `guncelleme` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `odeme_taksitleri` (
  `id` int NOT NULL AUTO_INCREMENT,
  `plan_id` int NOT NULL,
  `taksit_no` int NOT NULL,
  `vade_tarihi` date NOT NULL,
  `tutar` decimal(10,2) NOT NULL,
  `durum` enum('bekliyor','odendi','gecikmis') CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT 'bekliyor',
  `odeme_tarihi` datetime DEFAULT NULL,
  `not_alani` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  PRIMARY KEY (`id`),
  KEY `plan_id` (`plan_id`),
  CONSTRAINT `odeme_taksitleri_ibfk_1` FOREIGN KEY (`plan_id`) REFERENCES `odeme_planlari` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `pinterest_pins` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `description` text,
  `keywords` varchar(400) DEFAULT NULL,
  `image_url` varchar(500) NOT NULL COMMENT 'düz ürün görseli ya da tasarlanmış (metin bindirilmiş) görsel',
  `is_designed` tinyint(1) NOT NULL DEFAULT '0',
  `board_id` varchar(80) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'taslak' COMMENT 'taslak | onaylandı | yayınlandı | hata',
  `scheduled_at` datetime NOT NULL,
  `approved_at` datetime DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `pinterest_pin_id` varchar(64) DEFAULT NULL,
  `error_message` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status_sched` (`status`,`scheduled_at`),
  KEY `idx_product` (`product_id`),
  CONSTRAINT `fk_pin_product` FOREIGN KEY (`product_id`) REFERENCES `pinterest_products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `pinterest_products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `product_url` varchar(500) NOT NULL,
  `title` varchar(300) DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `description` text,
  `pin_count` int unsigned NOT NULL DEFAULT '0',
  `last_pinned_at` datetime DEFAULT NULL,
  `first_seen_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_product_url` (`product_url`(255))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `pinterest_settings` (
  `id` tinyint unsigned NOT NULL DEFAULT '1',
  `sitemap_url` varchar(500) DEFAULT NULL,
  `exclude_url_pattern` varchar(300) DEFAULT NULL COMMENT 'ör: /blog/|/kategori/|/sayfa/ — sitemap içindeki ürün olmayan linkleri elemek için regex parçası',
  `board_id` varchar(80) DEFAULT NULL,
  `board_title` varchar(160) DEFAULT NULL,
  `daily_min` tinyint unsigned NOT NULL DEFAULT '3',
  `daily_max` tinyint unsigned NOT NULL DEFAULT '5',
  `post_hour_start` tinyint unsigned NOT NULL DEFAULT '9',
  `post_hour_end` tinyint unsigned NOT NULL DEFAULT '21',
  `designed_image_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `min_repin_days` int unsigned NOT NULL DEFAULT '21' COMMENT 'aynı ürün bu kadar gün geçmeden tekrar sıraya girmez',
  `notify_email` varchar(160) DEFAULT 'destek@kyhome.com.tr',
  `client_id` varchar(120) DEFAULT NULL,
  `client_secret_enc` text,
  `access_token_enc` text,
  `refresh_token_enc` text,
  `token_expires_at` datetime DEFAULT NULL,
  `oauth_state` varchar(64) DEFAULT NULL,
  `last_generate_date` date DEFAULT NULL,
  `last_error` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `ses_komutlari` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tip` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `baslik` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `mesaj` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `olusturan` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `olusturma` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dosya` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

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

CREATE TABLE IF NOT EXISTS `siparis_gecmis` (
  `id` int NOT NULL AUTO_INCREMENT,
  `siparis_id` int NOT NULL,
  `kullanici_id` int DEFAULT NULL,
  `kullanici_adi` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `degisen_alan` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `eski_deger` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `yeni_deger` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `tarih` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `siparis_gorselleri` (
  `id` int NOT NULL AUTO_INCREMENT,
  `siparis_id` int NOT NULL,
  `dosya_yolu` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `not_metni` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ekleyen_kullanici` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `olusturma_tarihi` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_siparis_id` (`siparis_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `siparis_kisisel` (
  `id` int NOT NULL AUTO_INCREMENT,
  `siparis_id` int NOT NULL,
  `alan` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `orijinal` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `duzeltilmis` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `duzelten` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `duzeltme` datetime DEFAULT NULL,
  `guncelleme` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_siparis_kisisel` (`siparis_id`,`alan`),
  CONSTRAINT `fk_siparis_kisisel_siparis` FOREIGN KEY (`siparis_id`) REFERENCES `siparisler` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
CREATE TABLE IF NOT EXISTS `siparis_isaretleri` (
  `id` int NOT NULL AUTO_INCREMENT,
  `siparis_id` int NOT NULL,
  `anahtar` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `deger` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `olusturan` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `olusturma` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `guncelleme` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_sip_anahtar` (`siparis_id`,`anahtar`),
  KEY `idx_siparis_id` (`siparis_id`),
  KEY `idx_anahtar` (`anahtar`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `siparis_parca` (
  `siparis_id` int NOT NULL,
  `parca_id` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `kullanici_id` int NOT NULL,
  `ustlenme` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`siparis_id`,`parca_id`),
  KEY `idx_siparis_parca_kullanici` (`kullanici_id`),
  CONSTRAINT `fk_siparis_parca_siparis` FOREIGN KEY (`siparis_id`) REFERENCES `siparisler` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `siparis_svg_uretim_takip` (
  `id` int NOT NULL AUTO_INCREMENT,
  `siparis_id` int NOT NULL,
  `sablon_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sablon_adi` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `siparis_no` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `uretim_sayisi` int NOT NULL DEFAULT '0',
  `ilk_uretim_tarihi` datetime DEFAULT NULL,
  `son_uretim_tarihi` datetime DEFAULT NULL,
  `son_kullanici_id` int DEFAULT NULL,
  `son_kullanici_adi` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `son_genislik_mm` decimal(10,2) DEFAULT NULL,
  `son_yukseklik_mm` decimal(10,2) DEFAULT NULL,
  `son_kontur_mm` decimal(10,3) DEFAULT NULL,
  `son_batch_id` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `urun_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `urun_ad` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `svg_sayisi` int NOT NULL DEFAULT '0',
  `son_svg_tarihi` datetime DEFAULT NULL,
  `son_svg_kullanici` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_siparis_sablon` (`siparis_id`,`sablon_id`),
  UNIQUE KEY `uniq_siparis_urun` (`siparis_id`,`urun_key`),
  KEY `idx_siparis_id` (`siparis_id`),
  KEY `idx_son_uretim` (`son_uretim_tarihi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `siparis_uretim_durumlari` (
  `id` int NOT NULL AUTO_INCREMENT,
  `siparis_id` int NOT NULL,
  `urun_key` varchar(100) NOT NULL,
  `urun_ad` varchar(255) DEFAULT NULL,
  `svg_sayisi` int NOT NULL DEFAULT '0',
  `son_svg_tarihi` datetime DEFAULT NULL,
  `son_svg_kullanici` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_siparis_urun` (`siparis_id`,`urun_key`),
  KEY `idx_siparis_id` (`siparis_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `siparisler` (
  `id` int NOT NULL AUTO_INCREMENT,
  `siparis_no` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `musteri_adi` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `urun_tipi` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `detaylar` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `etkinlik_tarihi` date DEFAULT NULL,
  `notlar` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `uyari_notu` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `uretim_sablonlari` json DEFAULT NULL COMMENT 'Seçili üretim şablon ID listesi, örn: ["buket","cam","kurdele"]',
  `oncelik` enum('normal','oncelikli','acil','cok_acil') CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT 'normal',
  `durum_id` int DEFAULT NULL,
  `atanan_kullanici_id` int DEFAULT NULL,
  `adimlar` json DEFAULT NULL,
  `adim_kullanici` json DEFAULT NULL,
  `adim_tarih` json DEFAULT NULL,
  `olusturma` datetime DEFAULT CURRENT_TIMESTAMP,
  `guncelleme` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `hazir_sayildi_tarihi` date DEFAULT NULL,
  `beklemede` tinyint(1) NOT NULL DEFAULT '0',
  `bekleme_nedeni` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `bekleme_hatirlatma_tarihi` date DEFAULT NULL,
  `bekleme_notu` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `alici_adi` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `alici_telefon` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `alici_adres` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `web_siparis_no` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `whatsapp_ref` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `telefon` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `adres` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `whatsapp_raw` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `metal_renk` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `kargo_akis` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `etiket_sablon_id` int DEFAULT NULL,
  `manuel_sira` int DEFAULT NULL,
  `etiket_kodu` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `parca_sirasi` json DEFAULT NULL,
  `cikolata_adedi` int DEFAULT NULL,
  `etiket_sayfa` int DEFAULT NULL,
  `etiket_sayfa_elle` tinyint(1) NOT NULL DEFAULT '0',
  `kategori_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `ikas_urun_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `siparis_no` (`siparis_no`),
  KEY `durum_id` (`durum_id`),
  KEY `idx_siparisler_etkinlik_tarihi` (`etkinlik_tarihi`),
  KEY `idx_siparisler_manuel_sira` (`manuel_sira`),
  CONSTRAINT `siparisler_ibfk_1` FOREIGN KEY (`durum_id`) REFERENCES `durumlar` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `sistem_ayarlari` (
  `id` int NOT NULL AUTO_INCREMENT,
  `anahtar` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `deger` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `guncelleme` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_anahtar` (`anahtar`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sistem_log` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kullanici_id` int DEFAULT NULL,
  `kullanici_adi` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `tip` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `siparis_id` int DEFAULT NULL,
  `aciklama` text CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci,
  `tarih` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `uretim_dosya_log` (
  `id` int NOT NULL AUTO_INCREMENT,
  `siparis_no` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sablon_key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sablon_ad` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tekrar_sayisi` int NOT NULL DEFAULT '1',
  `kullanici_id` int DEFAULT NULL,
  `kullanici_adi` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ilk_uretim` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `son_uretim` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_sip_sablon` (`siparis_no`,`sablon_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `uretim_sablonlari` (
  `id` int NOT NULL AUTO_INCREMENT,
  `sablon_id` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `ayarlar` json NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `sira` int NOT NULL DEFAULT '99',
  `olusturan` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `olusturma` datetime DEFAULT CURRENT_TIMESTAMP,
  `guncelleme` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sablon_id` (`sablon_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `urun_dosyalari` (
  `id` int NOT NULL AUTO_INCREMENT,
  `siparis_no` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `dosya_yolu` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `dosya_adi` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `urun_tipi` enum('svg','png') CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT 'svg',
  `olusturan` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci DEFAULT NULL,
  `olusturma` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_siparis_no` (`siparis_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `urun_kategori_varsayilan` (
  `ad` varchar(160) NOT NULL,
  `desi` decimal(6,2) DEFAULT NULL,
  `secenek_set_id` varchar(64) DEFAULT NULL,
  `set_icerikten` tinyint(1) NOT NULL DEFAULT '0',
  `sku_onek` varchar(20) DEFAULT NULL,
  `yazim_notu` text,
  `guncelleme` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ad`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `urun_sablonlari` (
  `id` int NOT NULL AUTO_INCREMENT,
  `urun_tipi` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
  `asamalar` json NOT NULL,
  `sira` int DEFAULT '0',
  `aktif` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `urun_tipi` (`urun_tipi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS `urun_taslak` (
  `id` int NOT NULL AUTO_INCREMENT,
  `durum` varchar(12) NOT NULL DEFAULT 'taslak',
  `kaba_metin` text NOT NULL,
  `fiyat` decimal(10,2) DEFAULT NULL,
  `indirimli_fiyat` decimal(10,2) DEFAULT NULL,
  `desi` decimal(6,2) DEFAULT NULL,
  `secenek_set_id` varchar(64) DEFAULT NULL,
  `kategori_idleri` text,
  `sku` varchar(80) DEFAULT NULL,
  `barkod` varchar(40) DEFAULT NULL,
  `icerik` longtext,
  `gorseller` text,
  `ikas_urun_id` varchar(64) DEFAULT NULL,
  `hata` varchar(500) DEFAULT NULL,
  `olusturan` varchar(60) DEFAULT NULL,
  `olusturma` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `guncelleme` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_urun_taslak_sku` (`sku`),
  KEY `ix_urun_taslak_durum` (`durum`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE `sosyal_paket` (
  `id` int NOT NULL AUTO_INCREMENT,
  `urun_id` varchar(64) NOT NULL,
  `urun_ad` varchar(255) NOT NULL DEFAULT '',
  `sku` varchar(80) DEFAULT NULL,
  `kaynak` varchar(10) NOT NULL DEFAULT 'elle',
  `durum` varchar(14) NOT NULL DEFAULT 'hazirlaniyor',
  `urun` longtext DEFAULT NULL,
  `medya` longtext DEFAULT NULL,
  `ek` longtext DEFAULT NULL,
  `hata` varchar(500) DEFAULT NULL,
  `olusturan` varchar(60) DEFAULT NULL,
  `olusturma` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `guncelleme` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ix_sosyal_paket_urun` (`urun_id`),
  KEY `ix_sosyal_paket_durum` (`durum`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE `sosyal_gonderi` (
  `id` int NOT NULL AUTO_INCREMENT,
  `paket_id` int NOT NULL,
  `platform` varchar(20) NOT NULL,
  `durum` varchar(12) NOT NULL DEFAULT 'taslak',
  `baslik` varchar(255) DEFAULT NULL,
  `metin` text DEFAULT NULL,
  `etiketler` text DEFAULT NULL,
  `link` varchar(500) DEFAULT NULL,
  `zaman` datetime DEFAULT NULL,
  `paylasim` datetime DEFAULT NULL,
  `dis_id` varchar(120) DEFAULT NULL,
  `dis_url` varchar(500) DEFAULT NULL,
  `hata` varchar(500) DEFAULT NULL,
  `kontrol` text DEFAULT NULL,
  `olusturma` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `guncelleme` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_sosyal_gonderi` (`paket_id`,`platform`),
  KEY `ix_sosyal_gonderi_sira` (`durum`,`zaman`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE `kullanici_depo` (
  `kullanici_id` int NOT NULL,
  `anahtar` varchar(120) NOT NULL,
  `deger` longtext NOT NULL,
  `guncelleme` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`kullanici_id`,`anahtar`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE `ortak_depo` (
  `anahtar` varchar(120) NOT NULL,
  `deger` longtext NOT NULL,
  `guncelleyen` varchar(60) DEFAULT NULL,
  `guncelleme` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`anahtar`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 019_tedarikci
CREATE TABLE `tedarikciler` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ad` varchar(160) NOT NULL,
  `yetkili` varchar(120) NOT NULL DEFAULT '',
  `telefon` varchar(40) NOT NULL DEFAULT '',
  `iban` varchar(34) NOT NULL DEFAULT '',
  `vergi_no` varchar(20) NOT NULL DEFAULT '',
  `vergi_dairesi` varchar(80) NOT NULL DEFAULT '',
  `notlar` text DEFAULT NULL,
  `aktif` tinyint NOT NULL DEFAULT '1',
  `olusturma` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `guncelleme` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ad` (`ad`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE `malzemeler` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ad` varchar(160) NOT NULL,
  `birim` varchar(20) NOT NULL DEFAULT 'adet',
  `kdv_orani` decimal(5,2) NOT NULL DEFAULT '20.00',
  `son_fiyat_kurus` bigint DEFAULT NULL,
  `son_tedarikci_id` int DEFAULT NULL,
  `son_alis_tarihi` date DEFAULT NULL,
  `aktif` tinyint NOT NULL DEFAULT '1',
  `olusturma` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ad` (`ad`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE `tedarikci_faturalar` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tedarikci_id` int NOT NULL,
  `tur` varchar(10) NOT NULL DEFAULT 'fatura',
  `tarih` date NOT NULL,
  `fatura_no` varchar(60) NOT NULL DEFAULT '',
  `ara_toplam_kurus` bigint NOT NULL DEFAULT '0',
  `kdv_kurus` bigint NOT NULL DEFAULT '0',
  `toplam_kurus` bigint NOT NULL DEFAULT '0',
  `kdv_dahil` tinyint NOT NULL DEFAULT '0',
  `aciklama` text DEFAULT NULL,
  `iptal` tinyint NOT NULL DEFAULT '0',
  `olusturan` varchar(50) NOT NULL DEFAULT '',
  `olusturma` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `guncelleme` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ted_tarih` (`tedarikci_id`,`tarih`),
  CONSTRAINT `fk_tf_ted` FOREIGN KEY (`tedarikci_id`) REFERENCES `tedarikciler` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE `tedarikci_fatura_vadeleri` (
  `id` int NOT NULL AUTO_INCREMENT,
  `fatura_id` int NOT NULL,
  `vade` date NOT NULL,
  `tutar_kurus` bigint NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_vade` (`vade`),
  KEY `idx_fatura` (`fatura_id`),
  CONSTRAINT `fk_tfv_fatura` FOREIGN KEY (`fatura_id`) REFERENCES `tedarikci_faturalar` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE `tedarikci_fatura_kalemleri` (
  `id` int NOT NULL AUTO_INCREMENT,
  `fatura_id` int NOT NULL,
  `sira` smallint NOT NULL DEFAULT '0',
  `malzeme_id` int DEFAULT NULL,
  `ad` varchar(160) NOT NULL,
  `adet` decimal(12,3) NOT NULL DEFAULT '1.000',
  `birim` varchar(20) NOT NULL DEFAULT 'adet',
  `birim_fiyat_kurus` bigint NOT NULL DEFAULT '0',
  `fiyat_dahil_kurus` bigint DEFAULT NULL,
  `kdv_orani` decimal(5,2) NOT NULL DEFAULT '20.00',
  `tutar_kurus` bigint NOT NULL DEFAULT '0',
  `kdv_kurus` bigint NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_fatura` (`fatura_id`),
  KEY `idx_malzeme` (`malzeme_id`),
  CONSTRAINT `fk_tfk_fatura` FOREIGN KEY (`fatura_id`) REFERENCES `tedarikci_faturalar` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE `tedarikci_odemeler` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tedarikci_id` int NOT NULL,
  `tarih` date NOT NULL,
  `tutar_kurus` bigint NOT NULL,
  `yontem` varchar(10) NOT NULL DEFAULT 'havale',
  `cek_vade` date DEFAULT NULL,
  `aciklama` text DEFAULT NULL,
  `iptal` tinyint NOT NULL DEFAULT '0',
  `olusturan` varchar(50) NOT NULL DEFAULT '',
  `olusturma` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ted_tarih` (`tedarikci_id`,`tarih`),
  KEY `idx_cek` (`cek_vade`),
  CONSTRAINT `fk_to_ted` FOREIGN KEY (`tedarikci_id`) REFERENCES `tedarikciler` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE `tedarikci_odeme_dagilim` (
  `odeme_id` int NOT NULL,
  `fatura_id` int NOT NULL,
  `tutar_kurus` bigint NOT NULL,
  PRIMARY KEY (`odeme_id`,`fatura_id`),
  KEY `idx_fatura` (`fatura_id`),
  CONSTRAINT `fk_tod_odeme` FOREIGN KEY (`odeme_id`) REFERENCES `tedarikci_odemeler` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tod_fatura` FOREIGN KEY (`fatura_id`) REFERENCES `tedarikci_faturalar` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE `tedarikci_ekler` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tur` varchar(10) NOT NULL,
  `ref_id` int NOT NULL,
  `dosya` varchar(40) NOT NULL,
  `ad` varchar(160) NOT NULL DEFAULT '',
  `mime` varchar(40) NOT NULL,
  `boyut` int NOT NULL DEFAULT '0',
  `kaldirildi` tinyint NOT NULL DEFAULT '0',
  `olusturan` varchar(50) NOT NULL DEFAULT '',
  `olusturma` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ref` (`tur`,`ref_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 020_bildirim
CREATE TABLE `bildirim_gonderimleri` (
  `anahtar` varchar(120) NOT NULL,
  `gonderim` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `sonuc` varchar(20) NOT NULL DEFAULT 'ok',
  PRIMARY KEY (`anahtar`),
  KEY `idx_gonderim` (`gonderim`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- 021_odeme_islem
CREATE TABLE `kargo_gonderi` (
  `id` int NOT NULL AUTO_INCREMENT,
  `siparis_id` int DEFAULT NULL,
  `siparis_no` varchar(50) NOT NULL DEFAULT '',
  `kargo_anahtari` varchar(20) NOT NULL,
  `odeme` varchar(9) NOT NULL DEFAULT 'gonderici',
  `ortam` varchar(5) NOT NULL DEFAULT 'canli',
  `durum` varchar(6) NOT NULL DEFAULT 'aktif',
  `alici_ad` varchar(120) NOT NULL DEFAULT '',
  `alici_tel` varchar(20) NOT NULL DEFAULT '',
  `alici_adres` varchar(255) NOT NULL DEFAULT '',
  `il` varchar(40) NOT NULL DEFAULT '',
  `ilce` varchar(60) NOT NULL DEFAULT '',
  `desi` decimal(6,2) NOT NULL DEFAULT '1.00',
  `parca` int NOT NULL DEFAULT '1',
  `aciklama` varchar(200) NOT NULL DEFAULT '',
  `yk_is_no` varchar(30) NOT NULL DEFAULT '',
  `yk_mesaj` varchar(255) NOT NULL DEFAULT '',
  `basim` int NOT NULL DEFAULT '0',
  `olusturan` varchar(50) NOT NULL DEFAULT '',
  `olusturma` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `kapatan` varchar(50) NOT NULL DEFAULT '',
  `kapatma` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kargo_anahtari` (`kargo_anahtari`),
  KEY `idx_siparis` (`siparis_id`,`durum`),
  KEY `idx_durum` (`durum`,`olusturma`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE `odeme_islemleri` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kaynak` varchar(2) NOT NULL,
  `ref_id` int NOT NULL,
  `islem` varchar(10) NOT NULL,
  `baslik` varchar(200) NOT NULL DEFAULT '',
  `tutar_kurus` bigint DEFAULT NULL,
  `eski_tarih` date DEFAULT NULL,
  `yeni_tarih` date DEFAULT NULL,
  `sebep` varchar(500) NOT NULL DEFAULT '',
  `odeme_id` int DEFAULT NULL,
  `ek_id` int DEFAULT NULL,
  `olusturan` varchar(50) NOT NULL DEFAULT '',
  `olusturma` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ref` (`kaynak`,`ref_id`),
  KEY `idx_olusturma` (`olusturma`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
