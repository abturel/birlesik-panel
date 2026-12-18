-- Tedarikci cari hesap (Ahmet, 18.12.2026): dukkanin tedarikcileri, alim faturalari, odemeler, ekstre.
-- Musteri carisi DEGIL; etiket islerindeki 'Cariler' (etiket_store) ile ilgisi yok. Tutarlar kurus (bigint), Odeme Takvimi gibi.
--  tur: fatura | devir (acilis bakiyesi; kalemsiz). Silme yok: fatura/odeme 'iptal' ile cikar (ekstrede gorunmez).
--  Kalemlerde birim fiyat KDV HARIC; kdv_kurus satir bazinda yuvarlanir. kdv_dahil=1: fiyat KDV dahil girildi (fiyat_dahil_kurus);
--  satir brutu = adet x dahil fiyat, haric = brut/(1+oran), KDV = brut - haric (toplam kurusu kurusuna tutar). Vadeler: bir faturanin bir ya da daha cok vadesi.
--  Odeme dagilimi faturaya; faturanin vadeleri en eskiden doldurulur. Dagitilmayan odeme bakiyeden duser (avans).
CREATE TABLE IF NOT EXISTS tedarikciler (
  id int NOT NULL AUTO_INCREMENT,
  ad varchar(160) NOT NULL,
  yetkili varchar(120) NOT NULL DEFAULT '',
  telefon varchar(40) NOT NULL DEFAULT '',
  iban varchar(34) NOT NULL DEFAULT '',
  vergi_no varchar(20) NOT NULL DEFAULT '',
  vergi_dairesi varchar(80) NOT NULL DEFAULT '',
  notlar text,
  aktif tinyint NOT NULL DEFAULT 1,
  olusturma datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  guncelleme datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ad (ad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS malzemeler (
  id int NOT NULL AUTO_INCREMENT,
  ad varchar(160) NOT NULL,
  birim varchar(20) NOT NULL DEFAULT 'adet',
  kdv_orani decimal(5,2) NOT NULL DEFAULT 20.00,
  son_fiyat_kurus bigint DEFAULT NULL,
  son_tedarikci_id int DEFAULT NULL,
  son_alis_tarihi date DEFAULT NULL,
  aktif tinyint NOT NULL DEFAULT 1,
  olusturma datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ad (ad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS tedarikci_faturalar (
  id int NOT NULL AUTO_INCREMENT,
  tedarikci_id int NOT NULL,
  tur varchar(10) NOT NULL DEFAULT 'fatura',
  tarih date NOT NULL,
  fatura_no varchar(60) NOT NULL DEFAULT '',
  ara_toplam_kurus bigint NOT NULL DEFAULT 0,
  kdv_kurus bigint NOT NULL DEFAULT 0,
  toplam_kurus bigint NOT NULL DEFAULT 0,
  kdv_dahil tinyint NOT NULL DEFAULT 0,
  aciklama text,
  iptal tinyint NOT NULL DEFAULT 0,
  olusturan varchar(50) NOT NULL DEFAULT '',
  olusturma datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  guncelleme datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ted_tarih (tedarikci_id, tarih),
  CONSTRAINT fk_tf_ted FOREIGN KEY (tedarikci_id) REFERENCES tedarikciler (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS tedarikci_fatura_vadeleri (
  id int NOT NULL AUTO_INCREMENT,
  fatura_id int NOT NULL,
  vade date NOT NULL,
  tutar_kurus bigint NOT NULL,
  PRIMARY KEY (id),
  KEY idx_vade (vade),
  KEY idx_fatura (fatura_id),
  CONSTRAINT fk_tfv_fatura FOREIGN KEY (fatura_id) REFERENCES tedarikci_faturalar (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS tedarikci_fatura_kalemleri (
  id int NOT NULL AUTO_INCREMENT,
  fatura_id int NOT NULL,
  sira smallint NOT NULL DEFAULT 0,
  malzeme_id int DEFAULT NULL,
  ad varchar(160) NOT NULL,
  adet decimal(12,3) NOT NULL DEFAULT 1.000,
  birim varchar(20) NOT NULL DEFAULT 'adet',
  birim_fiyat_kurus bigint NOT NULL DEFAULT 0,
  fiyat_dahil_kurus bigint DEFAULT NULL,
  kdv_orani decimal(5,2) NOT NULL DEFAULT 20.00,
  tutar_kurus bigint NOT NULL DEFAULT 0,
  kdv_kurus bigint NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_fatura (fatura_id),
  KEY idx_malzeme (malzeme_id),
  CONSTRAINT fk_tfk_fatura FOREIGN KEY (fatura_id) REFERENCES tedarikci_faturalar (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS tedarikci_odemeler (
  id int NOT NULL AUTO_INCREMENT,
  tedarikci_id int NOT NULL,
  tarih date NOT NULL,
  tutar_kurus bigint NOT NULL,
  yontem varchar(10) NOT NULL DEFAULT 'havale',
  cek_vade date DEFAULT NULL,
  aciklama text,
  iptal tinyint NOT NULL DEFAULT 0,
  olusturan varchar(50) NOT NULL DEFAULT '',
  olusturma datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ted_tarih (tedarikci_id, tarih),
  KEY idx_cek (cek_vade),
  CONSTRAINT fk_to_ted FOREIGN KEY (tedarikci_id) REFERENCES tedarikciler (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS tedarikci_odeme_dagilim (
  odeme_id int NOT NULL,
  fatura_id int NOT NULL,
  tutar_kurus bigint NOT NULL,
  PRIMARY KEY (odeme_id, fatura_id),
  KEY idx_fatura (fatura_id),
  CONSTRAINT fk_tod_odeme FOREIGN KEY (odeme_id) REFERENCES tedarikci_odemeler (id) ON DELETE CASCADE,
  CONSTRAINT fk_tod_fatura FOREIGN KEY (fatura_id) REFERENCES tedarikci_faturalar (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS tedarikci_ekler (
  id int NOT NULL AUTO_INCREMENT,
  tur varchar(10) NOT NULL,
  ref_id int NOT NULL,
  dosya varchar(40) NOT NULL,
  ad varchar(160) NOT NULL DEFAULT '',
  mime varchar(40) NOT NULL,
  boyut int NOT NULL DEFAULT 0,
  kaldirildi tinyint NOT NULL DEFAULT 0,
  olusturan varchar(50) NOT NULL DEFAULT '',
  olusturma datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ref (tur, ref_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
