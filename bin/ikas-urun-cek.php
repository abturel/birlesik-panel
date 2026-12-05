<?php
/**
 * ikas urun katalogunu (ad, SKU, ana gorsel URL'si) ikas_urun tablosuna ceker. YALNIZ OKUMA.
 *   php bin/ikas-urun-cek.php
 * listProduct icin ikas ozel uygulamasinda read_products izni gerekir; yoksa son 90 gunun siparislerindeki urunler eklenir.
 * Gorsel indirilmez, yalniz CDN URL'si saklanir. Cikis kodu: 0 basarili, 1 hata.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/icerik/app/ikas.php';
if (ikas_gelistirmede_kapali()) { fwrite(STDERR, "Gelistirme kopyasi: ikas cekme kapali.\n"); exit(0); }
if (!ikas_yapilandirildi()) { fwrite(STDERR, "ikas tanimli degil (IKAS_STORE/IKAS_CLIENT_ID/IKAS_CLIENT_SECRET bos).\n"); exit(0); }
$r = ikas_urunleri_cek();
echo date('Y-m-d H:i:s') . ' ' . ($r['ok'] ? 'TAMAM' : 'HATA') . ' (' . $r['kaynak'] . '): ' . $r['mesaj'] . "\n";
if ($r['ok']) { // urune kategori yeni geldiyse kategorisi bos ikas siparisleri dolsun (yalniz bos olanlar; hicbir sey silinmez)
  try { $k = ky_kategori_doldur(db(), false, true); if ($k['ikas']) echo "  kategori doldurulan ikas siparisi: {$k['ikas']}\n"; }
  catch (Throwable $e) { fwrite(STDERR, 'kategori: ' . $e->getMessage() . "\n"); }
}
exit($r['ok'] ? 0 : 1);
