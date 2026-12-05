-- Nova el yazisinda N harfi sorunlu (05.12.2026, Ahmet): ciftin isimlerinden biri N ile basliyorsa folyo bu turun
-- "N sablonu" ile kesilir (orn. Buket Ismi Nova -> Buket Ismi Italiano). Bos = her zaman normal sablon.
ALTER TABLE folyo_tur ADD COLUMN sablon_n_id int NULL DEFAULT NULL AFTER sablon_tarihsiz_id;
ALTER TABLE folyo_tur ADD COLUMN sablon_tarihsiz_n_id int NULL DEFAULT NULL AFTER sablon_n_id;
