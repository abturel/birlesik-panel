-- Sosyal medya paketleri (15.12.2026, Ahmet): ikas urununden her platform icin metin + gorsel + Shorts videosu.
-- Kural: urun fotografina AI dokunmaz (yalniz gercek fotograflar); AI yalniz metin yazar, metinler kurallarla denetlenir.
-- sosyal_paket: bir urun icin hazirlanan paket (urun = ikas'tan okunan anlik bilgi, medya = uretilen dosyalar, ek = video yazilari / AI bilgisi).
--   durum: hazirlaniyor | hazir | hata | arsiv (silinmez, arsive alinir). kaynak: yeni (ikas'ta yeni urun) | elle | tekrar.
-- sosyal_gonderi: paket x platform. durum: taslak | hazir | onayli (otomatik sira, zaman) | yayinlandi | elle (Ahmet paylasti) | atlandi | hata.
--   Meta (instagram, facebook, threads) hic otomatik gonderilmez. kontrol = kural denetimi sonucu (JSON).
CREATE TABLE IF NOT EXISTS sosyal_paket (
  id int NOT NULL AUTO_INCREMENT,
  urun_id varchar(64) NOT NULL,
  urun_ad varchar(255) NOT NULL DEFAULT '',
  sku varchar(80) NULL,
  kaynak varchar(10) NOT NULL DEFAULT 'elle',
  durum varchar(14) NOT NULL DEFAULT 'hazirlaniyor',
  urun longtext NULL,
  medya longtext NULL,
  ek longtext NULL,
  hata varchar(500) NULL,
  olusturan varchar(60) NULL,
  olusturma datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  guncelleme datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_sosyal_paket_urun (urun_id),
  KEY ix_sosyal_paket_durum (durum)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS sosyal_gonderi (
  id int NOT NULL AUTO_INCREMENT,
  paket_id int NOT NULL,
  platform varchar(20) NOT NULL,
  durum varchar(12) NOT NULL DEFAULT 'taslak',
  baslik varchar(255) NULL,
  metin text NULL,
  etiketler text NULL,
  link varchar(500) NULL,
  zaman datetime NULL,
  paylasim datetime NULL,
  dis_id varchar(120) NULL,
  dis_url varchar(500) NULL,
  hata varchar(500) NULL,
  kontrol text NULL,
  olusturma datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  guncelleme datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_sosyal_gonderi (paket_id, platform),
  KEY ix_sosyal_gonderi_sira (durum, zaman)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
