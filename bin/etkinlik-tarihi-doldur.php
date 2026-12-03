<?php
/**
 * Tek seferlik: siparisler.etkinlik_tarihi bos olan kayitlari detaylar metninden doldurur.
 * Ayni ayristirma fonksiyonu kullanilir (icerik/app/siparis_kural.php). Tekrar calistirilabilir;
 * dolu tarihe dokunmaz.  php bin/etkinlik-tarihi-doldur.php [--dene]   (--dene: yazmadan sayar)
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/icerik/app/db.php';
require_once dirname(__DIR__) . '/icerik/app/siparis_kural.php';
$dene = in_array('--dene', $argv, true);
$pdo = db();
$yaz = $pdo->prepare('UPDATE siparisler SET etkinlik_tarihi = ? WHERE id = ? AND etkinlik_tarihi IS NULL');
$n = 0; $yok = 0; $toplam = 0;
foreach ($pdo->query('SELECT id, detaylar FROM siparisler WHERE etkinlik_tarihi IS NULL') as $r) {
  $toplam++;
  $t = ky_etkinlik_tarihi_detaydan((string)$r['detaylar']);
  if ($t === null) { $yok++; continue; }
  if (!$dene) $yaz->execute([$t, (int)$r['id']]);
  $n++;
}
echo ($dene ? '[deneme] ' : '') . "bos kayit: $toplam, doldurulan: $n, detayda tarih bulunamayan: $yok\n";
