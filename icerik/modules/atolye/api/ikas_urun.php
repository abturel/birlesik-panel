<?php
/**
 * Elle siparis icin ikas urun katalogu (YALNIZ OKUMA, veritabanindaki katalog; ikas'a istek yok).
 *   GET ?q=metin  -> arama listesi        GET ?id=urunId -> urun + siparise gelecek parcalar / folyolar / kategori
 */
require_once '../config.php';
require_once __DIR__ . '/../../../app/urun_secim.php';
girisKontrol();
if (($_SESSION['rol'] ?? '') !== 'admin' && !yetkiVar('siparis_ekle')) jsonCevap(['hata' => 'Yetki yok'], 403);
if ($_SERVER['REQUEST_METHOD'] !== 'GET') jsonCevap(['hata' => 'Geçersiz istek'], 405);
if (isset($_GET['id'])) {
  $b = ky_urun_bilgi($pdo, (string)$_GET['id']);
  if (!$b) jsonCevap(['hata' => 'ikas ürünü bulunamadı'], 404);
  jsonCevap($b);
}
jsonCevap(ky_urun_ara($pdo, (string)($_GET['q'] ?? '')));
