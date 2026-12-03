-- Siparis sistemi 07.2026'da birakildi; o doneme ait tum siparisler gonderildi (Ahmet, 03.12.2026).
-- Silinmez: "Arsiv" durumuna alinir (listeden_dus=1), aktif listelerde/sayaclarda gorunmez.
INSERT INTO durumlar (ad, renk, ikon, listeden_dus, sira, aktif)
SELECT 'Arşiv', '#6b6b6b', '📦', 1, 99, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM durumlar WHERE ad = 'Arşiv');

UPDATE siparisler
SET durum_id = (SELECT id FROM (SELECT id FROM durumlar WHERE ad = 'Arşiv' LIMIT 1) d)
WHERE olusturma < '2026-12-01' AND (durum_id IS NULL OR durum_id <> (SELECT id FROM (SELECT id FROM durumlar WHERE ad = 'Arşiv' LIMIT 1) d2));
