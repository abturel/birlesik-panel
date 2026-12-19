-- Yurtici Kargo gonderileri (Ahmet, 19.12.2026): siparis listesinden secilen siparise Yurtici web servisinde gonderi acilir,
-- 10x10 termal etiket panelden basilir. Aktif gonderisi olan siparis listelerden duser, "Kargoya verilenler" sayfasinda gorunur.
--  kargo_anahtari = Yurtici cargoKey (etiketteki barkod; benzersiz). durum: aktif | iptal (Yurtici'de iptal edildi) | arsiv (Gonderilenlere tasindi)
--  odeme: gonderici | alici. ortam: canli | test (Yurtici test sunucusu) | sahte (gelistirme kopyasi, Yurtici'ye gidilmez)
--  Alici bilgileri etiketi yeniden basmak icin tutulur (siparis arsivlenince de etiket basilabilsin).
CREATE TABLE IF NOT EXISTS kargo_gonderi (
  id int NOT NULL AUTO_INCREMENT,
  siparis_id int DEFAULT NULL,
  siparis_no varchar(50) NOT NULL DEFAULT '',
  kargo_anahtari varchar(20) NOT NULL,
  odeme varchar(9) NOT NULL DEFAULT 'gonderici',
  ortam varchar(5) NOT NULL DEFAULT 'canli',
  durum varchar(6) NOT NULL DEFAULT 'aktif',
  alici_ad varchar(120) NOT NULL DEFAULT '',
  alici_tel varchar(20) NOT NULL DEFAULT '',
  alici_adres varchar(255) NOT NULL DEFAULT '',
  il varchar(40) NOT NULL DEFAULT '',
  ilce varchar(60) NOT NULL DEFAULT '',
  desi decimal(6,2) NOT NULL DEFAULT 1.00,
  parca int NOT NULL DEFAULT 1,
  aciklama varchar(200) NOT NULL DEFAULT '',
  yk_is_no varchar(30) NOT NULL DEFAULT '',
  yk_mesaj varchar(255) NOT NULL DEFAULT '',
  basim int NOT NULL DEFAULT 0,
  olusturan varchar(50) NOT NULL DEFAULT '',
  olusturma datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  kapatan varchar(50) NOT NULL DEFAULT '',
  kapatma datetime DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_kargo_anahtari (kargo_anahtari),
  KEY idx_siparis (siparis_id, durum),
  KEY idx_durum (durum, olusturma)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
