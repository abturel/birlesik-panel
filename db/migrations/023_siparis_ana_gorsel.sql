-- Siparise ozel ana gorsel (Ahmet, 29.12.2026): siparisin yuklenen gorsellerinden (siparis_gorselleri) biri ana gorsel secilirse
-- liste, detay paneli, personel ekrani, monitor ve WhatsApp'ta ikas urun resmi yerine o gosterilir. Bos ise ikas resmi.
-- ikas aktarimi bu sutuna dokunmaz (IKAS_ALAN_LISTESI'nde degil); yeniden cekimde secim korunur.
ALTER TABLE siparisler ADD COLUMN ana_gorsel_id INT NULL DEFAULT NULL;
