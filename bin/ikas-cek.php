<?php
/**
 * ikas siparislerini (yalniz OKUMA) siparis sistemine aktarir. Cron: her 5 dakikada bir.
 *   php bin/ikas-cek.php                 son esitlemeden beri (ilk calismada son 30 gun)
 *   php bin/ikas-cek.php --gun 7         son 7 gunun siparisleri
 *   php bin/ikas-cek.php --kuru          kaydetmeden dene: kac satir acilacak / atlanacak (gonderilmis, tarih oncesi, iptal) yazar
 *   php bin/ikas-cek.php --dosya yol.json   ikas'a baglanmadan, JSON dosyasindan (test)
 * Ust uste binme: veritabani kilidi (GET_LOCK). Cikis kodu: 0 basarili, 1 hata, 3 baska calisma var.
 * Ayrica 180 gunden eski ham ikas verisini siler (KVKK).
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/icerik/app/ikas.php';
$o = ['kuru' => in_array('--kuru', $argv, true)];
foreach ($argv as $i => $a) {
  if ($a === '--gun' && isset($argv[$i + 1])) $o['gun'] = (int)$argv[$i + 1];
  if ($a === '--dosya' && isset($argv[$i + 1])) $o['dosya'] = $argv[$i + 1];
}
if (empty($o['dosya']) && ikas_gelistirmede_kapali()) { fwrite(STDERR, "Gelistirme kopyasi: ikas cekme kapali; cikiliyor.\n"); exit(0); }
if (empty($o['dosya']) && !ikas_yapilandirildi()) { fwrite(STDERR, "ikas tanimli degil (IKAS_STORE/IKAS_CLIENT_ID/IKAS_CLIENT_SECRET bos); cikiliyor.\n"); exit(0); }
$r = ikas_calistir($o);
echo date('Y-m-d H:i:s') . ' ' . ($r['ok'] ? 'TAMAM' : 'HATA') . ': ' . $r['mesaj'] . "\n";
if (!empty($r["sayac"])) { $c = $r["sayac"]; echo "  " . ($o["kuru"] ? "açılacak" : "açılan") . " satır: {$c["yeni"]}
  gönderilmiş, atlandı: {$c["gonderilmis"]}
  başlangıç tarihi öncesi, atlandı: {$c["tarih_oncesi"]}
  iptal/iade: {$c["iptal"]}
  diğer durum, atlandı: {$c["diger"]}
  ikas'ta gönderildi, arşive alınan: {$c["arsive_gonderildi"]}
  güncellenen: {$c["guncel"]}, aynı: {$c["ayni"]}, üretimsiz: {$c["uretimsiz"]}, eşleşmeyen: {$c["eslesmedi"]}
"; }
exit($r['ok'] ? 0 : (str_contains($r['mesaj'], 'çalışıyor') ? 3 : 1));
