<?php
/**
 * Siparis kategorisi (Siparisler listesindeki URUN sutunu). YALNIZ gorunum/filtre: elle secilmez,
 * urunun ikas kategorisinden dolar. Uretim sablonu (urun_tipi / urun_sablonlari) urun bazli kalir; buradan TURETILMEZ.
 * Kaynak: ikas_kategori + ikas_kategori_ayar (ADA gore oncelik / haric; migration 011). Kurali:
 *   urun birden cok kategorideyse haric olmayan ve onceligi en kucuk olan secilir (tabloda olmayan = 500).
 * Hicbir veri silinmez; yalniz kategori_id BOS olan siparisler doldurulur.
 */
require_once __DIR__ . '/db.php';

const KY_KATEGORI_VARSAYILAN_ONCELIK = 500;

/**
 * Eski (ikas oncesi, elle girilmis) siparislerin urun_tipi -> kategori ADI. Tek seferlik veri eslemesi; sablon bagi DEGIL.
 * Ahmet'in onayladiklari (05.12.2026). Digerleri (2'li Set + Tepsi, Tek Buket, Cikolata, Tek Cikolata, Tepsi, Karma) bekliyor.
 */
const KY_KATEGORI_ESKI_ESLEME = [
  "Çiçek Çikolata 2'li Set" => "2'li İsteme Çiçeği ve Çikolatası Setleri",
  "Çiçek Çikolata 3'lü Set" => "3'lü İsteme Çiçeği ve Çikolatası Setleri",
];

/** Secilebilir kategoriler, oncelik sirasiyla (filtre icin): [{id, ad, oncelik}] */
function ky_kategori_listesi(PDO $pdo): array {
  return $pdo->query('SELECT k.id, k.ad, COALESCE(a.oncelik, ' . KY_KATEGORI_VARSAYILAN_ONCELIK . ') oncelik
    FROM ikas_kategori k LEFT JOIN ikas_kategori_ayar a ON a.ad = k.ad
    WHERE COALESCE(a.haric, 0) = 0 ORDER BY oncelik, k.ad')->fetchAll(PDO::FETCH_ASSOC);
}

/** ikas kategori kimliklerinden en oncelikli secilebilir olan; yoksa null. */
function ky_kategori_sec(PDO $pdo, array $kimlikler): ?string {
  $kimlikler = array_values(array_unique(array_filter(array_map('strval', $kimlikler), static fn($v) => $v !== '')));
  if (!$kimlikler) return null;
  $yer = implode(',', array_fill(0, count($kimlikler), '?'));
  $st = $pdo->prepare("SELECT k.id FROM ikas_kategori k LEFT JOIN ikas_kategori_ayar a ON a.ad = k.ad
    WHERE k.id IN ($yer) AND COALESCE(a.haric, 0) = 0 ORDER BY COALESCE(a.oncelik, " . KY_KATEGORI_VARSAYILAN_ONCELIK . "), k.ad LIMIT 1");
  $st->execute($kimlikler);
  $v = $st->fetchColumn();
  return $v === false ? null : (string)$v;
}

/** Bir ikas urununun kategorisi. */
function ky_kategori_urun(PDO $pdo, string $urunId): ?string {
  if ($urunId === '') return null;
  $st = $pdo->prepare('SELECT kategori_idleri FROM ikas_urun WHERE id = ?');
  $st->execute([$urunId]);
  $d = json_decode((string)$st->fetchColumn(), true);
  return is_array($d) ? ky_kategori_sec($pdo, $d) : null;
}

/** ikas siparisinin kategorisi: siparise bagli ikas satir(lar)inin urun kategorilerinden. */
function ky_kategori_ikas_siparis(PDO $pdo, int $sid): ?string {
  $st = $pdo->prepare('SELECT u.kategori_idleri FROM ikas_siparis_satir x JOIN ikas_urun u ON u.id = x.urun_id WHERE x.siparis_id = ? ORDER BY x.id');
  $st->execute([$sid]);
  $ids = [];
  foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $j) { $d = json_decode((string)$j, true); if (is_array($d)) $ids = array_merge($ids, $d); }
  return ky_kategori_sec($pdo, $ids);
}

/**
 * kategori_id BOS olan siparisleri doldurur: ikas siparisi -> urun kategorisi; eski elle siparis -> KY_KATEGORI_ESKI_ESLEME.
 * $kuru: yazmadan say. $yalnizIkas: yalniz ikas siparisleri (aktarim sonrasi). Donus: ['ikas' => n, 'eski' => n, 'eslesmedi' => ['urun_tipi' => adet], 'eslesmedi_ikas' => ['urun_tipi' => adet]]
 */
function ky_kategori_doldur(PDO $pdo, bool $kuru = false, bool $yalnizIkas = false): array {
  $r = ['ikas' => 0, 'eski' => 0, 'eslesmedi' => [], 'eslesmedi_ikas' => []];
  $yaz = $pdo->prepare('UPDATE siparisler SET kategori_id = ? WHERE id = ? AND kategori_id IS NULL');
  $adla = $pdo->prepare('SELECT id FROM ikas_kategori WHERE ad = ? LIMIT 1');
  $eski = [];
  foreach (KY_KATEGORI_ESKI_ESLEME as $ut => $ad) { $adla->execute([$ad]); $v = $adla->fetchColumn(); if ($v !== false) $eski[$ut] = (string)$v; }
  $rows = $pdo->query('SELECT s.id, s.urun_tipi, EXISTS(SELECT 1 FROM ikas_siparis_satir x WHERE x.siparis_id = s.id) ikas
    FROM siparisler s WHERE s.kategori_id IS NULL ORDER BY s.id')->fetchAll(PDO::FETCH_ASSOC);
  foreach ($rows as $s) {
    $sid = (int)$s['id']; $ut = (string)$s['urun_tipi'];
    if ((int)$s['ikas'] === 1) {
      $kid = ky_kategori_ikas_siparis($pdo, $sid);
      if ($kid === null) { $r['eslesmedi_ikas'][$ut] = ($r['eslesmedi_ikas'][$ut] ?? 0) + 1; continue; }
      $r['ikas']++;
    } else {
      if ($yalnizIkas) continue; // ikas aktarimindan cagrilinca elle siparislere dokunulmaz
      $kid = $eski[$ut] ?? null;
      if ($kid === null) { $r['eslesmedi'][$ut] = ($r['eslesmedi'][$ut] ?? 0) + 1; continue; }
      $r['eski']++;
    }
    if (!$kuru) $yaz->execute([$kid, $sid]);
  }
  arsort($r['eslesmedi']); arsort($r['eslesmedi_ikas']);
  return $r;
}
