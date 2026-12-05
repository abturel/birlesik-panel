<?php
/**
 * Siparis bazinda folyo kalemleri (klasik ekran). Yalniz BU siparisi etkiler; urunun folyo eslemesi degismez.
 *   GET ?sid=  -> {kalemler, turler}
 *   POST {sid, eylem:'ekle', tur_id, adet}  |  {sid, eylem:'sil', kid}
 * Ayni islemler yeni Siparisler ekraninda da var (icerik/siparisler.php, "Folyo & etiket").
 */
require_once '../config.php';
require_once __DIR__ . '/../../../app/folyo.php';
girisKontrol();
if (($_SESSION['rol'] ?? '') !== 'admin' && !yetkiVar('siparis_ekle')) jsonCevap(['hata' => 'Yetki yok'], 403);
$i = $_SERVER['REQUEST_METHOD'] === 'POST' ? (json_decode(file_get_contents('php://input'), true) ?? []) : $_GET;
$sid = (int)($i['sid'] ?? 0);
$st = $pdo->prepare('SELECT id FROM siparisler WHERE id = ?'); $st->execute([$sid]);
if (!$st->fetchColumn()) jsonCevap(['hata' => 'Sipariş bulunamadı'], 404);
$yanit = static function (array $uyari = []) use ($pdo, $sid) {
  $k = array_map(static fn($r) => ['id' => (int)$r['id'], 'tur' => (string)$r['tur'], 'adet' => (int)$r['adet'], 'kaynak' => (string)$r['kaynak'], 'durum' => (string)$r['durum'],
    'mod' => (string)$r['metin_mod'], 'ozel' => (string)($r['ozel_metin'] ?? '')], folyo_siparis_kalemleri($pdo, $sid));
  $t = array_map(static fn($r) => ['id' => (int)$r['id'], 'ad' => (string)$r['ad']], folyo_turler($pdo));
  jsonCevap(['kalemler' => $k, 'turler' => $t, 'uyari' => $uyari]);
};
if ($_SERVER['REQUEST_METHOD'] === 'GET') $yanit();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonCevap(['hata' => 'Geçersiz istek'], 405);
$uyari = [];
try {
  $pdo->beginTransaction();
  $e = (string)($i['eylem'] ?? '');
  if ($e === 'ekle') {
    folyo_kalem_ekle($pdo, $sid, (int)($i['tur_id'] ?? 0), 'isim_tarih', null, (int)($i['adet'] ?? 1), 'elle');
    $not = 'Folyo eklendi';
  } elseif ($e === 'sil') {
    $kid = (int)($i['kid'] ?? 0);
    $k = $pdo->prepare('SELECT tur FROM siparis_folyo WHERE id = ? AND siparis_id = ?'); $k->execute([$kid, $sid]);
    $tur = $k->fetchColumn();
    if ($tur === false) throw new RuntimeException('Folyo kalemi bulunamadı.');
    $u = folyo_kalem_sil($pdo, $kid); if ($u !== '') $uyari[] = $u;
    $not = 'Folyo çıkarıldı: ' . $tur;
  } else throw new RuntimeException('Geçersiz işlem.');
  $pdo->commit();
  logKaydet($pdo, 'folyo', $sid, $not);
} catch (Throwable $ex) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  jsonCevap(['hata' => $ex instanceof RuntimeException ? $ex->getMessage() : 'İşlem yapılamadı'], 400);
}
$yanit($uyari);
