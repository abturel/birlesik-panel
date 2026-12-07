-- Yeni urun ekleme (07.12.2026, Ahmet): resim + kaba metin + fiyat -> AI icerik -> ikas'a urun.
-- urun_kategori_varsayilan: ikas kategorisi (ADIYLA, ikas_kategori_ayar gibi) basina standart bilgiler: desi, kisisellestirme seti
--   (ikas productOptionSet; set_icerikten=1: tepsi gibi icerige gore AI secer), urun kodu serisi, yazim notu. Urun eklerken
--   secilen kategorilerden gelir (ikas_kategori_ayar.oncelik sirasiyla ilk dolu deger), eklerken degistirilebilir.
-- urun_taslak: hazirlanan urunler (ikas'a gonderilene kadar burada; gonderilince ikas_urun_id dolar).
CREATE TABLE IF NOT EXISTS urun_kategori_varsayilan (
  ad varchar(160) NOT NULL,
  desi decimal(6,2) NULL,
  secenek_set_id varchar(64) NULL,
  set_icerikten tinyint(1) NOT NULL DEFAULT 0,
  sku_onek varchar(20) NULL,
  yazim_notu text NULL,
  guncelleme datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (ad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS urun_taslak (
  id int NOT NULL AUTO_INCREMENT,
  durum varchar(12) NOT NULL DEFAULT 'taslak',
  kaba_metin text NOT NULL,
  fiyat decimal(10,2) NULL,
  indirimli_fiyat decimal(10,2) NULL,
  desi decimal(6,2) NULL,
  secenek_set_id varchar(64) NULL,
  kategori_idleri text NULL,
  sku varchar(80) NULL,
  barkod varchar(40) NULL,
  icerik longtext NULL,
  gorseller text NULL,
  ikas_urun_id varchar(64) NULL,
  hata varchar(500) NULL,
  olusturan varchar(60) NULL,
  olusturma datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  guncelleme datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_urun_taslak_sku (sku),
  KEY ix_urun_taslak_durum (durum)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
