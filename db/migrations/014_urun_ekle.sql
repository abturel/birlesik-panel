-- Yeni urun ekleme (06.12.2026, Ahmet): resim + kaba metin + fiyat -> AI icerik -> ikas'a urun.
-- urun_tipi: kategori, kisisellestirme (ikas productOptionSet), desi, kod oneki varsayilanlari.
-- urun_taslak: hazirlanan urunler (ikas'a gonderilene kadar burada; gonderilince ikas_urun_id dolar).
CREATE TABLE IF NOT EXISTS urun_tipi (
  id int NOT NULL AUTO_INCREMENT,
  ad varchar(120) NOT NULL,
  sku_onek varchar(20) NOT NULL,
  kategori_idleri text NULL,
  secenek_set_id varchar(64) NULL,
  set_icerikten tinyint(1) NOT NULL DEFAULT 0,
  desi decimal(6,2) NULL,
  yazim_notu text NULL,
  sira int NOT NULL DEFAULT 0,
  aktif tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS urun_taslak (
  id int NOT NULL AUTO_INCREMENT,
  durum varchar(12) NOT NULL DEFAULT 'taslak',
  tip_id int NULL,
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

INSERT INTO urun_tipi (ad, sku_onek, set_icerikten, desi, sira)
SELECT * FROM (SELECT 'Çiçek & çikolata seti' a, 'KYH-SET' b, 0 c, 25 d, 1 e UNION ALL
  SELECT 'Söz / nişan tepsi seti', 'KYH-TPS', 1, 25, 2 UNION ALL
  SELECT 'Tek tepsi (cam, mermer, epoksi)', 'KYH-TEP', 1, 20, 3 UNION ALL
  SELECT 'Pleksi tepsi seti', 'KYH-PLX', 1, 25, 4 UNION ALL
  SELECT 'Buket', 'KYH-BKT', 0, 25, 5 UNION ALL
  SELECT 'Gelin buketi', 'KYH-GLN', 0, 20, 6 UNION ALL
  SELECT 'İsteme çikolatası', 'KYH-CKL', 0, 20, 7 UNION ALL
  SELECT 'Damat fincanı', 'KYH-FNC', 0, 10, 8 UNION ALL
  SELECT 'Söz makası', 'KYH-MKS', 0, 5, 9 UNION ALL
  SELECT 'Yüzük kutusu / yüzüklük', 'KYH-YZK', 0, 5, 10 UNION ALL
  SELECT 'Yüzük kurdelesi', 'KYH-KRD', 0, 5, 11 UNION ALL
  SELECT 'Aksesuar', 'KYH-AKS', 0, 5, 12 UNION ALL
  SELECT 'Hediyelik', 'KYH-HDY', 0, 10, 13) t
WHERE NOT EXISTS (SELECT 1 FROM urun_tipi);
