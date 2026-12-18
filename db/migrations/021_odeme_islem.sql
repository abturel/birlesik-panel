-- Odeme uyarisi / zorunlu islem (Ahmet, 18.12.2026): vadesi gelen/gecen odemelerde yapilan Odendi / Kismi / Ertele kayitlari (gecmis).
--  kaynak: tv = tedarikci fatura vadesi (tedarikci_fatura_vadeleri.id), tc = verilen cek (tedarikci_odemeler.id),
--          kp = odeme takvimi kalemi (ky_payment_items.id), ta = atolye taksiti (odeme_taksitleri.id)
--  Ertele gercek vadeyi degistirir; eski/yeni tarih + zorunlu sebep burada kalir (ayni odeme 2+ kez ertelenince uyari).
CREATE TABLE IF NOT EXISTS odeme_islemleri (
  id int NOT NULL AUTO_INCREMENT,
  kaynak varchar(2) NOT NULL,
  ref_id int NOT NULL,
  islem varchar(10) NOT NULL,
  baslik varchar(200) NOT NULL DEFAULT '',
  tutar_kurus bigint DEFAULT NULL,
  eski_tarih date DEFAULT NULL,
  yeni_tarih date DEFAULT NULL,
  sebep varchar(500) NOT NULL DEFAULT '',
  odeme_id int DEFAULT NULL,
  ek_id int DEFAULT NULL,
  olusturan varchar(50) NOT NULL DEFAULT '',
  olusturma datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ref (kaynak, ref_id),
  KEY idx_olusturma (olusturma)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
