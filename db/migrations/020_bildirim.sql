-- Telefon bildirimleri (Telegram; Ahmet, 18.12.2026): ayni bildirim iki kez gitmesin diye gonderim kaydi.
--  anahtar: ozet:YYYY-MM-DD | gun:<kalem>:YYYY-MM-DD | gec:<kalem>:YYYY-MM-DD | test:<zaman>. Token/sohbet ayarlari DB'de DEGIL: storage/bildirim (web'e kapali).
CREATE TABLE IF NOT EXISTS bildirim_gonderimleri (
  anahtar varchar(120) NOT NULL,
  gonderim datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sonuc varchar(20) NOT NULL DEFAULT 'ok',
  PRIMARY KEY (anahtar),
  KEY idx_gonderim (gonderim)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
