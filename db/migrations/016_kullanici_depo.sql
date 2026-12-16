-- Tarayicida (localStorage) tutulan kayitlar sunucuya: kullaniciya ozel (arayuz tercihleri, taslaklar, anahtarlar)
-- ve ortak (sablonlar, kurallar). Anahtarlar beyaz listededir: icerik/app/depo.php. Ozel model baski dosyalari storage/ozel-baski/.
CREATE TABLE IF NOT EXISTS kullanici_depo (
  kullanici_id int NOT NULL,
  anahtar varchar(120) NOT NULL,
  deger longtext NOT NULL,
  guncelleme datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (kullanici_id, anahtar)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS ortak_depo (
  anahtar varchar(120) NOT NULL,
  deger longtext NOT NULL,
  guncelleyen varchar(60) DEFAULT NULL,
  guncelleme datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (anahtar)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
