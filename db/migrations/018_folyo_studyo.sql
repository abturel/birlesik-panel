-- Iki folyo studyosu (Ahmet, 16.12.2026): Tepsi Folyo Studyosu + Cicek-Cikolata Folyo Studyosu. Tek motor (modules/folyo-kesim),
-- sablonlar / fontlar / ayarlar / kesim listesi studyoya gore ayrilir; uretim takibi (folyo_jobs <-> siparis_folyo) ortak.
--  studyo: cicek_cikolata | tepsi. Font studyo NULL = iki studyoda da kullanilir (mevcut fontlar ortak kalir).
--  folyo_settings id 1 = cicek_cikolata (eski), id 2 = tepsi.
ALTER TABLE folyo_templates ADD COLUMN studyo varchar(20) NOT NULL DEFAULT 'cicek_cikolata';
ALTER TABLE folyo_fonts ADD COLUMN studyo varchar(20) NULL DEFAULT NULL;
ALTER TABLE folyo_jobs ADD COLUMN studyo varchar(20) NOT NULL DEFAULT 'cicek_cikolata';
INSERT IGNORE INTO folyo_settings (id, data) SELECT 2, JSON_SET(JSON_REMOVE(data, '$.template_groups'), '$.template_groups', JSON_ARRAY()) FROM folyo_settings WHERE id = 1;
-- Yuzuk kutusu yazilari ikas'ta 'Kutu 1' / 'Kutu 2' alanlarinda (Kisiye Ozel Harfli Yuzuk Kutusu): iki ayri folyo
UPDATE folyo_tur SET ikas_alan = 'kutu_1', ad = 'Yüzük kutusu 1 yazısı' WHERE ad = 'Yüzük kutusu baş harfleri' AND ikas_alan IS NULL;
INSERT IGNORE INTO folyo_tur (ad, grup, ikas_alan, sira) VALUES ('Yüzük kutusu 2 yazısı', 'tepsi', 'kutu_2', 57);
