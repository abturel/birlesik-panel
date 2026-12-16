-- Urun tipine gore kalem/folyo (Ahmet, 16.12.2026): tepsi siparislerine cicek-cikolata varsayilani gelmesin.
--  folyo_tur.grup: cicek_cikolata | tepsi | genel (Urun eslemede gruplu gosterilir)
--  folyo_tur.ikas_alan: metni ikas kisisellestirme alanindan gelen tur (siparis_kisisel.alan; orn. soz_tepsisi). Bos = isim + tarih.
--  ikas_urun.urun_turu: cicek_cikolata | tepsi | tepsili_set; NULL = otomatik (siparis alanlarindan / urun adindan)
ALTER TABLE folyo_tur ADD COLUMN grup varchar(20) NOT NULL DEFAULT 'genel' AFTER ad;
ALTER TABLE folyo_tur ADD COLUMN ikas_alan varchar(40) NULL DEFAULT NULL AFTER grup;
UPDATE folyo_tur SET grup = 'cicek_cikolata' WHERE ad IN ('Kurdele yazısı', 'Buket yazısı', 'Katlı/sunumluk yazısı');
INSERT IGNORE INTO folyo_tur (ad, grup, ikas_alan, sira, aktif) VALUES
  ('Söz tepsisi yazısı', 'tepsi', 'soz_tepsisi', 50, 1),
  ('Damat tepsisi yazısı', 'tepsi', 'damat_tepsisi', 51, 1),
  ('Fincan bardağı yazısı', 'tepsi', 'fincan_bardagi', 52, 1),
  ('Fincan tabağı yazısı', 'tepsi', 'fincan_tabagi', 53, 1),
  ('Damat peçetesi', 'tepsi', 'damat_pecetesi', 54, 1),
  ('Cezve yazısı', 'tepsi', 'cezve', 55, 1),
  ('Yüzük kutusu baş harfleri', 'tepsi', NULL, 56, 1);
ALTER TABLE ikas_urun ADD COLUMN urun_turu varchar(20) NULL DEFAULT NULL AFTER uretim_gerekmez;

-- Siparisin kisisellestirme alanlari (Ahmet, 16.12.2026): musterinin ikas'ta yazdigi (orijinal) ve admin duzeltmesi ayri.
-- Ciktilar duzeltilmisi (yoksa orijinali) kullanir; ikas senkronu yalniz orijinali gunceller, duzeltmeyi ezmez. ikas'a yazilmaz.
CREATE TABLE IF NOT EXISTS siparis_kisisel (
  id int NOT NULL AUTO_INCREMENT,
  siparis_id int NOT NULL,
  alan varchar(40) NOT NULL,
  orijinal text NULL,
  duzeltilmis text NULL,
  duzelten varchar(60) NULL DEFAULT NULL,
  duzeltme datetime NULL DEFAULT NULL,
  guncelleme datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_siparis_kisisel (siparis_id, alan),
  CONSTRAINT fk_siparis_kisisel_siparis FOREIGN KEY (siparis_id) REFERENCES siparisler (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
