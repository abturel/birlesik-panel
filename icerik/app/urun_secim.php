<?php
/**
 * Urun secimi (elle girilen siparis) ve siparise urun uygulama. Tek kaynak: ikas urunu (Ahmet, 05.12.2026).
 *  - Parcalar (uretim adimlari): urunun acik eslemesi (Urun esleme ekrani) -> yoksa urun adindan parca kurali.
 *    ikas siparisleriyle AYNI kural (app/ikas.php ikas_siparis_isle).
 *  - Folyo: urunun folyo eslemesi siparise BIR KEZ kopyalanir; sonra siparis bazinda eklenip cikarilir
 *    (urunun genel eslemesi degismez).
 *  - Kategori: urunun ikas kategorisi (app/kategori.php). Cikolata etiketi: urunun cikolata adedi.
 *  - Urun sablonu (urun_sablonlari) yeni siparislerde kullanilmaz; eski siparisler aynen kalir.
 */
require_once __DIR__ . '/ikas.php';

/** Urun bilgisi + siparise ne gelecegi (onizleme ve uygulama ayni yerden). null: urun yok. */
function ky_urun_bilgi(PDO $pdo, string $urunId): ?array {
  if ($urunId === '') return null;
  $st = $pdo->prepare('SELECT * FROM ikas_urun WHERE id = ?');
  $st->execute([$urunId]);
  $u = $st->fetch(PDO::FETCH_ASSOC);
  if (!$u) return null;
  $eslendi = $u['esleme_tarihi'] !== null;
  $uretim = !($eslendi && (int)$u['uretim_gerekmez']);
  $parcalar = null; $kaynak = '';
  if ($uretim) {
    $acik = $eslendi ? json_decode((string)$u['parcalar'], true) : null;
    if (is_array($acik) && $acik) { $parcalar = array_values(array_map('strval', $acik)); $kaynak = 'esleme'; }
    elseif (($p = ikas_parca_cikar($pdo, (string)$u['ad'])) !== null) { $parcalar = ky_parca_tur_suz($p, ky_urun_turu($pdo, $urunId, (string)$u['ad'])); $kaynak = 'kural'; }
  }
  $folyo = [];
  if ($eslendi) {
    $q = $pdo->prepare('SELECT f.tur_id, f.adet, t.ad, t.ikas_alan FROM ikas_urun_folyo f JOIN folyo_tur t ON t.id = f.tur_id WHERE f.urun_id = ? AND t.aktif = 1 ORDER BY t.sira, t.id');
    $q->execute([$urunId]);
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $folyo[] = ['tur_id' => (int)$r['tur_id'], 'ad' => (string)$r['ad'], 'adet' => (int)$r['adet'], 'ikas_alan' => (string)$r['ikas_alan']];
  }
  $kid = ky_kategori_urun($pdo, $urunId); $kad = '';
  if ($kid !== null) { $k = $pdo->prepare('SELECT ad FROM ikas_kategori WHERE id = ?'); $k->execute([$kid]); $kad = (string)$k->fetchColumn(); }
  $ad = (string)$u['ad'];
  return [
    'id' => (string)$u['id'], 'ad' => $ad, 'sku' => (string)$u['sku'], 'gorsel' => (string)$u['gorsel_url'],
    'eslendi' => $eslendi, 'uretim' => $uretim,
    'parcalar' => $parcalar, 'parca_kaynak' => $kaynak, 'parca_eksik' => $uretim && $parcalar === null,
    'folyolar' => $folyo, 'folyo_eksik' => !$folyo,
    'cikolata_adedi' => $u['cikolata_adedi'] !== null ? (int)$u['cikolata_adedi'] : null,
    'kategori_id' => $kid, 'kategori_ad' => $kad,
    'urun_tipi' => $parcalar ? ikas_parca_tipi($pdo, $parcalar) : mb_substr($ad !== '' ? $ad : 'ikas ürünü', 0, 50),
  ];
}

/** Katalog arama (ad / SKU). Aktif urunler once. */
function ky_urun_ara(PDO $pdo, string $q, int $limit = 20): array {
  $q = trim($q);
  if (mb_strlen($q) < 2) return [];
  $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
  $st = $pdo->prepare('SELECT id, ad, sku, gorsel_url, aktif, esleme_tarihi IS NOT NULL eslendi FROM ikas_urun
    WHERE ad LIKE ? OR sku LIKE ? ORDER BY aktif DESC, ad LIMIT ' . max(1, min(50, $limit)));
  $st->execute([$like, $like]);
  return array_map(static fn($r) => ['id' => (string)$r['id'], 'ad' => (string)$r['ad'], 'sku' => (string)$r['sku'],
    'gorsel' => (string)$r['gorsel_url'], 'aktif' => (bool)$r['aktif'], 'eslendi' => (bool)$r['eslendi']], $st->fetchAll(PDO::FETCH_ASSOC));
}

/**
 * Urunu siparise uygular: ikas_urun_id, urun_tipi (parca adi), kategori, parcalar (adimlar + parca_sirasi; ayni adli parcanin
 * ilerlemesi korunur), cikolata etiketi (elle girilmediyse) ve $folyo ise urunun folyo kalemleri. Hicbir sey silinmez:
 * folyo yalniz EKLENIR; listeden cikan parcanin ilerlemesi adimlardan duser (eski Asama duzenle davranisi).
 * $secili: kullanicinin isaretledigi parcalar (null = urunun tum parcalari).
 * @return array{parca_eksik:bool, folyo_eklenen:int, folyo_eksik:bool}
 */
function ky_urun_siparise_uygula(PDO $pdo, int $sid, string $urunId, ?array $secili = null, bool $folyo = true): array {
  $b = ky_urun_bilgi($pdo, $urunId);
  if (!$b) throw new RuntimeException('ikas ürünü bulunamadı.');
  $st = $pdo->prepare('SELECT adimlar, adim_kullanici, adim_tarih, etiket_sayfa_elle FROM siparisler WHERE id = ?');
  $st->execute([$sid]);
  $s = $st->fetch(PDO::FETCH_ASSOC);
  if (!$s) throw new RuntimeException('Sipariş bulunamadı.');
  $parcalar = $b['parcalar'] ?? [];
  if ($secili !== null) { $secili = array_map('strval', $secili); $parcalar = array_values(array_filter($parcalar, static fn($p) => in_array($p, $secili, true))); }
  $j = static fn($v) => is_array($x = json_decode((string)$v, true)) ? $x : [];
  $ad = $j($s['adimlar']); $ak = $j($s['adim_kullanici']); $at = $j($s['adim_tarih']);
  $yAd = []; $yAk = []; $yAt = [];
  foreach ($parcalar as $p) { $yAd[$p] = $ad[$p] ?? false; $yAk[$p] = $ak[$p] ?? null; $yAt[$p] = $at[$p] ?? null; }
  $enc = static fn($a) => json_encode((object)$a, JSON_UNESCAPED_UNICODE);
  $pdo->prepare('UPDATE siparisler SET ikas_urun_id = ?, urun_tipi = ?, kategori_id = ?, adimlar = ?, adim_kullanici = ?, adim_tarih = ?, parca_sirasi = ? WHERE id = ?')
      ->execute([$b['id'], $b['urun_tipi'], $b['kategori_id'], $enc($yAd), $enc($yAk), $enc($yAt), $parcalar ? json_encode($parcalar, JSON_UNESCAPED_UNICODE) : null, $sid]);
  if (!(int)$s['etiket_sayfa_elle']) {
    [$c, $e] = ikas_etiket_hesapla($b['cikolata_adedi'], 1, 0, null);
    $pdo->prepare('UPDATE siparisler SET cikolata_adedi = ?, etiket_sayfa = ? WHERE id = ?')->execute([$c, $e, $sid]);
  }
  $n = 0;
  if ($folyo) {
    foreach ($b['folyolar'] as $f) { // ikas alanli turde (tepsi yazisi) siparisin metni varsa o; yoksa isim + tarih (panelden duzeltilir)
      $m = $f['ikas_alan'] !== '' ? ky_kisisel_metin($pdo, $sid, $f['ikas_alan']) : '';
      folyo_kalem_ekle($pdo, $sid, $f['tur_id'], $m !== '' ? 'ozel' : 'isim_tarih', $m !== '' ? $m : null, $f['adet'], 'urun'); $n++;
    }
    folyo_siparis_senkron($pdo, $sid);
  }
  return ['parca_eksik' => $b['parca_eksik'], 'folyo_eklenen' => $n, 'folyo_eksik' => $b['folyo_eksik']];
}
