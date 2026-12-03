<?php
/**
 * Yerel deneme verisi: 12 sahte siparis (siparis_no 'TEST-' onekli). Uydurma isimler.
 *   php bin/test-siparis-olustur.php         olusturur (varsa once eskilerini siler)
 *   php bin/test-siparis-olustur.php --sil   yalniz TEST- siparislerini siler
 * Yalniz yerel gelistirme icin; canlida calistirmayin.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/icerik/app/db.php';
$pdo = db();
if (in_array(strtolower((string)DB_HOST), ['localhost', '127.0.0.1'], true) === false) { fwrite(STDERR, "Yalniz yerel veritabani.\n"); exit(2); }
$sil = $pdo->prepare("DELETE FROM siparisler WHERE siparis_no LIKE 'TEST-%'");
$sil->execute();
echo "silinen TEST- siparisi: " . $sil->rowCount() . "\n";
if (in_array('--sil', $argv, true)) exit(0);

$durum = static function (string $ad) use ($pdo): int { $s = $pdo->prepare('SELECT id FROM durumlar WHERE ad = ? LIMIT 1'); $s->execute([$ad]); return (int)$s->fetchColumn(); };
$hazirlaniyor = $durum('Hazırlanıyor'); $hazir = $durum('Hazır'); $beklemede = $durum('Beklemede');
$tipler = [];
foreach ($pdo->query('SELECT urun_tipi, asamalar FROM urun_sablonlari WHERE aktif = 1 ORDER BY sira, id') as $r) {
  $a = json_decode((string)$r['asamalar'], true);
  if (is_array($a) && count($a) >= 2) $tipler[] = [$r['urun_tipi'], array_column($a, 'id')];
}
if (!$tipler) { fwrite(STDERR, "Asamali urun sablonu yok.\n"); exit(1); }
$gun = static fn(?int $d): ?string => $d === null ? null : date('Y-m-d', strtotime(($d >= 0 ? '+' : '') . $d . ' days'));
// [cift, gun farki, oncelik, biten parca sayisi, durum, manuel_sira]
$satirlar = [
  ['Deniz & Pelin',   -1, 'normal',    1, 'h', null],   // dun: kirmizi band
  ['Kerem & Sude',     0, 'normal',    0, 'h', null],   // bugun
  ['Tuna & Ece',       2, 'acil',      1, 'h', null],
  ['Arda & Nehir',     5, 'normal',    0, 'h', null],   // turuncu
  ['Mert & Yaren',     6, 'oncelikli', 2, 'h', null],
  ['Berk & Duygu',    18, 'normal',    1, 'h', null],
  ['Onur & Melis',    45, 'normal',    0, 'h', null],
  ['Selim & Asya',   120, 'normal',    0, 'h', 1],       // sabitlenmis: en ustte
  ['Cem & Defne',   null, 'normal',    0, 'h', null],   // tarihsiz: sonda
  ['Baran & Ilgin',   -3, 'normal',    9, 'k', null],   // hazir (tum parcalar tamam)
  ['Kaan & Selin',    10, 'normal',    0, 'b', null],   // beklemede
  ['Emir & Aylin',     1, 'cok_acil',  1, 'h', null],
];
$ek = $pdo->prepare("INSERT INTO siparisler (siparis_no, musteri_adi, urun_tipi, detaylar, etkinlik_tarihi, oncelik, durum_id, adimlar, adim_kullanici, adim_tarih, beklemede, manuel_sira, atanan_kullanici_id, olusturma)
                     VALUES (?,?,?,?,?,?,?,?,'{}','{}',?,?,?,?)");
foreach ($satirlar as $i => [$cift, $d, $onc, $biten, $dr, $manuel]) {
  [$tip, $idler] = $tipler[$i % count($tipler)];
  $adim = []; foreach ($idler as $k => $pid) $adim[$pid] = $k < $biten;
  $t = $gun($d);
  $detay = $cift . ($t ? ' ' . date('d.m.Y', strtotime($t)) : '');
  $ek->execute([sprintf('TEST-%03d', $i + 1), $cift, $tip, $detay, $t, $onc,
    $dr === 'k' ? $hazir : ($dr === 'b' ? $beklemede : $hazirlaniyor), json_encode($adim), $dr === 'b' ? 1 : 0, $manuel,
    [3, 4, 5, null][$i % 4], date('Y-m-d H:i:s', strtotime('-' . (30 - $i) . ' hours'))]);
}
echo count($satirlar) . " TEST- siparisi olusturuldu.\n";
