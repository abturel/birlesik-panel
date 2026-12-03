-- Gercek teslim olcutu musterinin soz/etkinlik tarihi (ilk kez detaylar metninden ayristiriliyordu).
-- etkinlik_tarihi: bos birakilabilir; manuel_sira: Ahmet'in listede one aldigi/sabitledigi sira (1 en ustte), NULL = otomatik.
-- Mevcut kayitlari doldurmak icin migration sonrasi: php bin/etkinlik-tarihi-doldur.php
ALTER TABLE siparisler
  ADD COLUMN etkinlik_tarihi DATE NULL DEFAULT NULL AFTER detaylar,
  ADD COLUMN manuel_sira INT NULL DEFAULT NULL,
  ADD KEY idx_siparisler_etkinlik_tarihi (etkinlik_tarihi),
  ADD KEY idx_siparisler_manuel_sira (manuel_sira);
