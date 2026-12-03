USE buraktur_atolye_panel;

CREATE TABLE IF NOT EXISTS kullanicilar (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kullanici_adi VARCHAR(50) NOT NULL UNIQUE,
  sifre_hash VARCHAR(255) NOT NULL,
  ad_soyad VARCHAR(100),
  rol ENUM('admin','personel') DEFAULT 'personel',
  yetkiler JSON,
  aktif TINYINT(1) DEFAULT 1,
  olusturma DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS urun_sablonlari (
  id INT AUTO_INCREMENT PRIMARY KEY,
  urun_tipi VARCHAR(50) NOT NULL UNIQUE,
  asamalar JSON NOT NULL,
  sira INT DEFAULT 0,
  aktif TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS durumlar (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ad VARCHAR(50) NOT NULL,
  renk VARCHAR(30) DEFAULT '#888',
  ikon VARCHAR(10) DEFAULT '⚪',
  listeden_dus TINYINT(1) DEFAULT 0,
  sira INT DEFAULT 0,
  aktif TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS siparisler (
  id INT AUTO_INCREMENT PRIMARY KEY,
  siparis_no VARCHAR(30) NOT NULL UNIQUE,
  musteri_adi VARCHAR(100) NOT NULL,
  urun_tipi VARCHAR(50) NOT NULL,
  detaylar TEXT,
  notlar TEXT COMMENT 'Çok satırlı sipariş notları',
  uyari_notu TEXT,
  oncelik ENUM('normal','oncelikli','acil','cok_acil') DEFAULT 'normal',
  durum_id INT DEFAULT NULL,
  atanan_kullanici_id INT DEFAULT NULL,
  adimlar JSON,
  adim_kullanici JSON,
  adim_tarih JSON,
  olusturma DATETIME DEFAULT CURRENT_TIMESTAMP,
  guncelleme DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (durum_id) REFERENCES durumlar(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- notlar kolonu yoksa ekle
ALTER TABLE siparisler ADD COLUMN IF NOT EXISTS notlar TEXT COMMENT 'Çok satırlı sipariş notları' AFTER detaylar;
ALTER TABLE siparisler ADD COLUMN IF NOT EXISTS adim_kullanici JSON AFTER adimlar;
ALTER TABLE siparisler ADD COLUMN IF NOT EXISTS adim_tarih JSON AFTER adim_kullanici;

CREATE TABLE IF NOT EXISTS siparis_gecmis (
  id INT AUTO_INCREMENT PRIMARY KEY,
  siparis_id INT NOT NULL,
  kullanici_id INT,
  kullanici_adi VARCHAR(50),
  degisen_alan VARCHAR(100),
  eski_deger TEXT,
  yeni_deger TEXT,
  tarih DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS gonderilenler (
  id INT AUTO_INCREMENT PRIMARY KEY,
  siparis_no VARCHAR(30),
  musteri_adi VARCHAR(100),
  urun_tipi VARCHAR(50),
  detaylar TEXT,
  notlar TEXT,
  uyari_notu TEXT,
  oncelik VARCHAR(20),
  adimlar JSON,
  adim_kullanici JSON,
  onaylayan VARCHAR(50),
  gonderilme DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS sistem_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kullanici_id INT,
  kullanici_adi VARCHAR(50),
  tip VARCHAR(50),
  siparis_id INT,
  aciklama TEXT,
  tarih DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Bildirimler tablosu (anlık bildirimler için)
CREATE TABLE IF NOT EXISTS bildirimler (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tip VARCHAR(30) DEFAULT 'bilgi',
  mesaj TEXT,
  siparis_id INT,
  siparis_no VARCHAR(30),
  olusturan VARCHAR(50),
  tarih DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_tarih (tarih)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Durumlar
INSERT IGNORE INTO durumlar (id,ad,renk,ikon,listeden_dus,sira) VALUES
(1,'Yapılacak','#b8860b','🟡',0,1),
(2,'Hazırlanıyor','#1a6fad','🔵',0,2),
(3,'Hazır','#1a7a3a','🟢',0,3),
(4,'Kargoda','#7a3a9a','🟣',1,4),
(5,'Teslim Edildi','#444','⚫',1,5),
(6,'İptal','#8a2020','🔴',1,6);

-- Ürün şablonları
INSERT IGNORE INTO urun_sablonlari (urun_tipi,asamalar,sira) VALUES
('Buket','[{"id":"ic","label":"İç Hazırlık","icon":"🌸"},{"id":"dis","label":"Dış Sarma","icon":"🌿"},{"id":"ambalaj","label":"Ambalaj","icon":"🎁"},{"id":"fiyat","label":"Fiyat Etiketi","icon":"🏷️"}]',1),
('Tepsi','[{"id":"taban","label":"Taban Hazırlık","icon":"⬜"},{"id":"susler","label":"Süslemeler","icon":"✨"},{"id":"cic","label":"Çiçek Yerleşim","icon":"🌸"},{"id":"ambalaj","label":"Ambalaj","icon":"🎁"}]',2),
('Çikolata','[{"id":"secim","label":"Çikolata Seçimi","icon":"🍫"},{"id":"yaz","label":"Yazı/Baskı","icon":"✍️"},{"id":"ambalaj","label":"Ambalaj","icon":"🎁"}]',3),
('Karma','[{"id":"buket","label":"Buket","icon":"🌸"},{"id":"cikol","label":"Çikolata","icon":"🍫"},{"id":"tepsi","label":"Tepsi","icon":"⬜"},{"id":"ambalaj","label":"Ambalaj","icon":"🎁"}]',4);

-- Kullanıcılar (şifre: 1234)
INSERT IGNORE INTO kullanicilar (kullanici_adi,sifre_hash,ad_soyad,rol,yetkiler) VALUES
('cansu','$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhy2','Cansu','admin','["tam_yetki"]'),
('ahmet','$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhy2','Ahmet','admin','["tam_yetki"]'),
('aleyna','$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhy2','Aleyna','personel','["asama_isle","eksik_duzenle"]'),
('medine','$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhy2','Medine','personel','["asama_isle","eksik_duzenle"]'),
('yagmur','$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhy2','Yağmur','personel','["asama_isle","eksik_duzenle"]'),
('devran','$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhy2','Devran','personel','["asama_isle","eksik_duzenle"]');

UPDATE kullanicilar SET rol='admin', yetkiler='["tam_yetki"]' WHERE kullanici_adi IN('admin','cansu','ahmet');
