-- Elle girilen siparislerde urun ikas katalogundan secilir (05.12.2026). Secilen urun burada tutulur:
-- parcalar (uretim adimlari), folyo kalemleri, cikolata etiketi ve kategori bu urunun eslemesinden gelir; urun sablonu (urun_tipi) secilmez.
-- ikas'tan gelen siparislerde urun ikas_siparis_satir'dadir; bu alan bos kalir. Eski siparisler bos kalir (degismez).
ALTER TABLE siparisler ADD COLUMN ikas_urun_id varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NULL DEFAULT NULL;
