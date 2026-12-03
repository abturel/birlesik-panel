<?php
/**
 * Parca modeli: bir siparisin parcalari (buket, cikolata, tepsi, ambalaj...) paralel yapilir, herkes her parcayi yapabilir.
 *  - Parca tanimi: urun_sablonlari.asamalar ([{id,label}]); TAMAM bilgisi siparisler.adimlar / adim_kullanici / adim_tarih
 *    (eski ekranlar okumaya devam eder).
 *  - "Kim yapiyor" (ustlenme): siparis_parca tablosu, (siparis_id, parca_id) birincil anahtar -> ayni parca iki kisiye gitmez.
 *  - Her islem siparis_gecmis'e yazilir (parca_ustlen / parca_tamam / parca_geri_ustlen / parca_geri_tamam).
 * Durumlar: 'bosta' | 'ustlendi' | 'tamam'.
 */
require_once __DIR__ . '/ana_veri.php';

/** Kullanici adi / id -> gorunen ilk ad. Istek basina bir kez. */
function ky_kullanici_adlari(): array {
  static $c = null;
  if ($c !== null) return $c;
  $c = ['id' => [], 'kadi' => []];
  foreach (db()->query('SELECT id, kullanici_adi, ad_soyad FROM kullanicilar') as $u) {
    $ad = trim((string)$u['ad_soyad']) !== '' ? trim((string)$u['ad_soyad']) : (string)$u['kullanici_adi'];
    $ilk = explode(' ', $ad)[0];
    $c['id'][(int)$u['id']] = $ilk;
    $c['kadi'][(string)$u['kullanici_adi']] = $ilk;
  }
  return $c;
}

/** Siparislere parca durumu ekler: parcalar[i]['durum','kim','kim_id','zaman']. $sip = ky_ana_veri()['sip'] ogeleri. */
function ky_parca_zenginlestir(array $sip): array {
  if (!$sip) return $sip;
  $ids = array_map(static fn($o) => (int)$o['id'], $sip);
  $in = implode(',', array_fill(0, count($ids), '?'));
  $st = db()->prepare("SELECT siparis_id, parca_id, kullanici_id, ustlenme FROM siparis_parca WHERE siparis_id IN ($in)");
  $st->execute($ids);
  $uy = [];
  foreach ($st as $r) $uy[(int)$r['siparis_id']][(string)$r['parca_id']] = $r;
  $ad = ky_kullanici_adlari();
  foreach ($sip as &$o) {
    foreach ($o['parcalar'] as &$p) {
      $row = $uy[$o['id']][$p['id']] ?? null;
      if ($p['tamam']) {
        $p['durum'] = 'tamam';
        $p['kim'] = $ad['kadi'][$p['tamam_kadi']] ?? $p['tamam_kadi'];
        $p['kim_id'] = $row ? (int)$row['kullanici_id'] : 0;
        $p['zaman'] = $p['tamam_zaman'];
      } elseif ($row) {
        $p['durum'] = 'ustlendi';
        $p['kim'] = $ad['id'][(int)$row['kullanici_id']] ?? '?';
        $p['kim_id'] = (int)$row['kullanici_id'];
        $p['zaman'] = (string)$row['ustlenme'];
      } else {
        $p['durum'] = 'bosta'; $p['kim'] = ''; $p['kim_id'] = 0; $p['zaman'] = '';
      }
    }
    unset($p);
  }
  unset($o);
  return $sip;
}

/** Aktif (hazir olmayan, beklemede olmayan) siparisler, ky_siparis_sirala sirasiyla, parca durumuyla. */
function ky_parca_aktif_siparisler(): array {
  $l = array_values(array_filter(ky_ana_veri()['sip'], static fn($o) => !$o['bekle'] && !$o['hazir'] && $o['parcalar']));
  return ky_parca_zenginlestir($l);
}

/** Parca idleri: sablon varsa sablon sirasi, yoksa adimlar anahtarlari. */
function ky_parca_idleri(PDO $pdo, string $urunTipi, array $adimlar): array {
  $st = $pdo->prepare('SELECT asamalar FROM urun_sablonlari WHERE urun_tipi = ? LIMIT 1');
  $st->execute([$urunTipi]);
  $j = json_decode((string)$st->fetchColumn(), true);
  $ids = [];
  if (is_array($j)) foreach ($j as $a) if (isset($a['id'], $a['label'])) $ids[(string)$a['id']] = (string)$a['label'];
  if (!$ids) foreach (array_keys($adimlar) as $k) $ids[(string)$k] = (string)$k;
  return $ids; // id => etiket
}

function ky_parca_durum_id(PDO $pdo, array $adlar): int {
  $in = implode(',', array_fill(0, count($adlar), '?'));
  $st = $pdo->prepare("SELECT id FROM durumlar WHERE ad IN ($in) LIMIT 1");
  $st->execute($adlar);
  return (int)$st->fetchColumn();
}

/**
 * Parca islemi: 'ustlen' | 'tamam' | 'geri_al'. $kisi = ['id','kadi','ad','admin'].
 * Tek islem tek transaction; siparis satiri FOR UPDATE ile kilitlenir, ustlenme (siparis_id,parca_id) PK ile korunur.
 * @return array{ok: bool, hata?: string, kod?: int, mesaj?: string}
 */
function ky_parca_islem(PDO $pdo, string $eylem, int $sid, string $pid, array $kisi): array {
  $red = static fn(string $m, int $kod = 409): array => ['ok' => false, 'hata' => $m, 'kod' => $kod];
  if ($sid <= 0 || $pid === '' || !in_array($eylem, ['ustlen', 'tamam', 'geri_al'], true)) return $red('Geçersiz istek.', 400);
  $gecmis = $pdo->prepare('INSERT INTO siparis_gecmis (siparis_id, kullanici_id, kullanici_adi, degisen_alan, eski_deger, yeni_deger) VALUES (?,?,?,?,?,?)');
  try {
    $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT s.adimlar, s.adim_kullanici, s.adim_tarih, s.urun_tipi, s.durum_id, s.beklemede, d.listeden_dus
                         FROM siparisler s LEFT JOIN durumlar d ON d.id = s.durum_id WHERE s.id = ? FOR UPDATE');
    $st->execute([$sid]);
    $s = $st->fetch();
    if (!$s) { $pdo->rollBack(); return $red('Sipariş bulunamadı.', 404); }
    $adm = json_decode((string)$s['adimlar'], true); $adm = is_array($adm) ? $adm : [];
    $akd = json_decode((string)$s['adim_kullanici'], true); $akd = is_array($akd) ? $akd : [];
    $atr = json_decode((string)$s['adim_tarih'], true); $atr = is_array($atr) ? $atr : [];
    $parcalar = ky_parca_idleri($pdo, (string)$s['urun_tipi'], $adm);
    if (!isset($parcalar[$pid])) { $pdo->rollBack(); return $red('Parça bulunamadı.', 404); }
    $etiket = $parcalar[$pid];
    $tamam = in_array($adm[$pid] ?? false, [true, 1, '1'], true);
    $st = $pdo->prepare('SELECT kullanici_id FROM siparis_parca WHERE siparis_id = ? AND parca_id = ? FOR UPDATE');
    $st->execute([$sid, $pid]);
    $sahip = $st->fetchColumn(); $sahip = $sahip === false ? null : (int)$sahip;
    $ad = ky_kullanici_adlari();
    $kimAd = static fn(?int $id): string => $id === null ? '?' : ($ad['id'][$id] ?? '?');
    $benim = $kisi['admin'] ? null : (int)$kisi['id'];
    $hazirId = ky_parca_durum_id($pdo, ['Hazır', 'Hazir']);
    $hazirlaniyorId = ky_parca_durum_id($pdo, ['Hazırlanıyor', 'Hazirlaniyor']);
    $yeniDurum = (int)$s['durum_id']; $mesaj = '';

    if ($eylem !== 'geri_al' && ((int)$s['beklemede'] === 1 || (int)$s['listeden_dus'] === 1)) { $pdo->rollBack(); return $red('Bu sipariş şu an beklemede.'); }

    if ($eylem === 'ustlen') {
      if ($tamam) { $pdo->rollBack(); return $red('Bu parça zaten tamam.'); }
      if ($sahip !== null) { $pdo->rollBack(); return $red($sahip === (int)$kisi['id'] ? 'Bu parçayı zaten sen yapıyorsun.' : $kimAd($sahip) . ' bu parçayı yapıyor.'); }
      $pdo->prepare('INSERT INTO siparis_parca (siparis_id, parca_id, kullanici_id) VALUES (?,?,?)')->execute([$sid, $pid, (int)$kisi['id']]);
      $gecmis->execute([$sid, (int)$kisi['id'], $kisi['kadi'], 'parca_ustlen', $pid, $etiket]);
      $mesaj = $etiket . ' sende.';
    } elseif ($eylem === 'tamam') {
      if ($tamam) { $pdo->rollBack(); return $red('Bu parça zaten tamam.'); }
      if ($sahip === null) { if (!$kisi['admin']) { $pdo->rollBack(); return $red('Önce "Ben yapıyorum" ile parçayı üstlen.'); } }
      elseif ($benim !== null && $sahip !== $benim) { $pdo->rollBack(); return $red($kimAd($sahip) . ' bu parçayı yapıyor.'); }
      $adm[$pid] = true; $akd[$pid] = $kisi['kadi']; $atr[$pid] = date('Y-m-d H:i:s');
      $gecmis->execute([$sid, (int)$kisi['id'], $kisi['kadi'], 'parca_tamam', $pid, $etiket]);
      $mesaj = $etiket . ' tamam.';
    } else { // geri_al
      if ($tamam) {
        if ($benim !== null && ($akd[$pid] ?? '') !== $kisi['kadi']) { $pdo->rollBack(); return $red('Bu parçayı ' . ($ad['kadi'][$akd[$pid] ?? ''] ?? 'başkası') . ' tamamladı; yalnız o geri alabilir.'); }
        $adm[$pid] = false; $akd[$pid] = null; $atr[$pid] = null;
        $gecmis->execute([$sid, (int)$kisi['id'], $kisi['kadi'], 'parca_geri_tamam', $pid, $etiket]);
        $mesaj = $etiket . ' tamamı geri alındı.';
      } elseif ($sahip !== null) {
        if ($benim !== null && $sahip !== $benim) { $pdo->rollBack(); return $red($kimAd($sahip) . ' bu parçayı yapıyor; yalnız o geri alabilir.'); }
        $pdo->prepare('DELETE FROM siparis_parca WHERE siparis_id = ? AND parca_id = ? AND kullanici_id = ?')->execute([$sid, $pid, $sahip]);
        $gecmis->execute([$sid, (int)$kisi['id'], $kisi['kadi'], 'parca_geri_ustlen', $pid, $etiket]);
        $mesaj = $etiket . ' boşa alındı.';
      } else { $pdo->rollBack(); return $red('Geri alınacak bir işlem yok.'); }
    }

    if ($eylem !== 'ustlen') {
      // tamam bilgisi eski ekranlarla ayni alanlara (adimlar/adim_kullanici/adim_tarih) + eski API'nin Hazir/Hazirlaniyor kurali
      $tumTamam = true;
      foreach (array_keys($parcalar) as $k) if (!in_array($adm[$k] ?? false, [true, 1, '1'], true)) { $tumTamam = false; break; }
      $eskiHazir = $hazirId > 0 && (int)$s['durum_id'] === $hazirId;
      if ($tumTamam && $hazirId > 0) $yeniDurum = $hazirId;
      elseif ($eskiHazir && $hazirlaniyorId > 0) $yeniDurum = $hazirlaniyorId;
      elseif (!$tumTamam && $hazirlaniyorId > 0 && (int)$s['durum_id'] !== $hazirlaniyorId && !$eskiHazir) $yeniDurum = $hazirlaniyorId;
      $pdo->prepare('UPDATE siparisler SET adimlar = ?, adim_kullanici = ?, adim_tarih = ?, durum_id = ?, kargo_akis = ? WHERE id = ?')
          ->execute([json_encode($adm, JSON_UNESCAPED_UNICODE), json_encode($akd, JSON_UNESCAPED_UNICODE), json_encode($atr, JSON_UNESCAPED_UNICODE),
                     $yeniDurum, $tumTamam ? 'hazir' : null, $sid]);
      $yeniHazir = $hazirId > 0 && $yeniDurum === $hazirId;
      if ($eskiHazir !== $yeniHazir) {
        try {
          $pdo->exec('INSERT INTO gunluk_istatistik (tarih, hazirlanan, kargolanan) VALUES (CURDATE(), 0, 0) ON DUPLICATE KEY UPDATE tarih = tarih');
          $pdo->exec($yeniHazir ? 'UPDATE gunluk_istatistik SET hazirlanan = hazirlanan + 1 WHERE tarih = CURDATE()'
                                : 'UPDATE gunluk_istatistik SET hazirlanan = GREATEST(hazirlanan - 1, 0) WHERE tarih = CURDATE()');
        } catch (Throwable $e) { /* istatistik yazilamasa da islem surer */ }
      }
    }
    $pdo->commit();
    return ['ok' => true, 'mesaj' => $mesaj];
  } catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('ky_parca_islem: ' . $e->getMessage());
    return $red('Kaydedilemedi.', 500);
  }
}

/** Bugun tamamlanan parcalar (tum siparisler, arsiv dahil), en yeni once. */
function ky_parca_bugun(): array {
  $pdo = db();
  $bugun = date('Y-m-d');
  $tip = [];
  foreach ($pdo->query('SELECT urun_tipi, asamalar FROM urun_sablonlari') as $r) {
    $j = json_decode((string)$r['asamalar'], true);
    if (is_array($j)) foreach ($j as $a) if (isset($a['id'], $a['label'])) $tip[$r['urun_tipi']][(string)$a['id']] = (string)$a['label'];
  }
  $ad = ky_kullanici_adlari();
  $out = [];
  $q = $pdo->prepare('SELECT id, siparis_no, musteri_adi, detaylar, urun_tipi, adim_kullanici, adim_tarih FROM siparisler WHERE guncelleme >= ? AND adim_tarih IS NOT NULL');
  $q->execute([$bugun . ' 00:00:00']);
  foreach ($q as $r) {
    $atr = json_decode((string)$r['adim_tarih'], true); $akd = json_decode((string)$r['adim_kullanici'], true);
    if (!is_array($atr)) continue; $akd = is_array($akd) ? $akd : [];
    $ay = ky_detay_ayristir((string)$r['detaylar'], (string)$r['musteri_adi']);
    foreach ($atr as $pid => $z) {
      if (!is_string($z) || strncmp($z, $bugun, 10) !== 0) continue;
      $out[] = ['sid' => (int)$r['id'], 'pid' => (string)$pid, 'cift' => $ay['cift'] !== '' ? $ay['cift'] : (string)$r['musteri_adi'], 'urun' => (string)$r['urun_tipi'],
                'parca' => $tip[$r['urun_tipi']][$pid] ?? (string)$pid, 'kadi' => (string)($akd[$pid] ?? ''), 'kim' => $ad['kadi'][(string)($akd[$pid] ?? '')] ?? (string)($akd[$pid] ?? ''), 'zaman' => $z];
    }
  }
  usort($out, static fn($a, $b) => strcmp($b['zaman'], $a['zaman']));
  return $out;
}

/* ---------- Atolye monitoru: 6 ortak sutun ve parca-etiketi eslemesi ---------- */

const KY_MONITOR_SUTUNLAR = ['sira' => 'Sırada', 'etiket' => 'Etiket', 'folyo' => 'Folyo', 'montaj' => 'Montaj', 'paket' => 'Paket', 'kargo' => 'Kargo'];
/** Parca etiketinde gecen anahtar kelimeler (kucuk harf, ilk eslesen kazanir). Bos kalan: 'montaj'. Ahmet bunu monitor_ayar.php'den degistirir. */
const KY_MONITOR_ESLEME_VARSAYILAN = [
  'etiket' => ['yazı', 'yazi', 'baskı', 'baski', 'etiket', 'isim'],
  'folyo'  => ['folyo'],
  'paket'  => ['ambalaj', 'paket', 'kutu'],
  'montaj' => ['buket', 'hazırlık', 'hazıırlık', 'hazirlik', 'çikolata', 'cikolata', 'tepsi', 'montaj', 'kurdele', 'set'],
];

/** Kayitli eslemeyi (app_state monitor/esleme) varsayilanla birlestirip doner: sutun => [anahtar kelimeler]. */
function ky_monitor_esleme(): array {
  static $c = null;
  if ($c !== null) return $c;
  $c = KY_MONITOR_ESLEME_VARSAYILAN;
  try {
    $st = db()->prepare("SELECT data_json FROM app_state WHERE module = 'monitor' AND item_key = 'esleme'");
    $st->execute();
    $j = json_decode((string)$st->fetchColumn(), true);
    if (is_array($j)) foreach (['etiket', 'folyo', 'montaj', 'paket'] as $k) if (isset($j[$k]) && is_array($j[$k])) $c[$k] = array_values(array_filter(array_map('trim', array_map('strval', $j[$k])), 'strlen'));
  } catch (Throwable $e) {}
  return $c;
}

/** Parca etiketi -> sutun anahtari (etiket|folyo|montaj|paket). Eslesmeyen: montaj. */
function ky_monitor_parca_sutun(string $etiket): string {
  $e = mb_strtolower($etiket, 'UTF-8');
  foreach (['etiket', 'folyo', 'paket', 'montaj'] as $k) { // montaj en sonda: 'set' gibi genel kelimeler digerlerini ezmesin
    foreach (ky_monitor_esleme()[$k] as $kw) if ($kw !== '' && mb_strpos($e, mb_strtolower($kw, 'UTF-8')) !== false) return $k;
  }
  return 'montaj';
}

/**
 * Siparis -> sutun. Hicbir parcaya baslanmamis: sira; hepsi tamam (ya da hazir): kargo;
 * aksi halde tamam olmayan parcalardan, uzerinde calisilanlar (yoksa tamamlar disindakiler) arasinda
 * sutun sirasinda (etiket<folyo<montaj<paket) en erken olani.
 */
function ky_monitor_siparis_sutun(array $o): string {
  if ($o['hazir']) return 'kargo';
  $p = $o['parcalar'];
  if (!$p) return 'sira';
  $kalan = array_values(array_filter($p, static fn($x) => $x['durum'] !== 'tamam'));
  if (!$kalan) return 'kargo';
  $basladi = count($kalan) < count($p) || array_filter($kalan, static fn($x) => $x['durum'] === 'ustlendi');
  if (!$basladi) return 'sira';
  $isleniyor = array_values(array_filter($kalan, static fn($x) => $x['durum'] === 'ustlendi'));
  $aday = $isleniyor ?: $kalan;
  $sira = ['etiket' => 0, 'folyo' => 1, 'montaj' => 2, 'paket' => 3];
  $en = 'paket';
  foreach ($aday as $x) { $k = ky_monitor_parca_sutun($x['ad']); if ($sira[$k] < $sira[$en]) $en = $k; }
  return $en;
}

/** Monitor anahtari gecerli mi (SHA-256 ozetiyle); gecerliyse son kullanimi dakikada bir gunceller. */
function ky_monitor_anahtar_gecerli(string $k): bool {
  if (!preg_match('/^[a-f0-9]{40,64}$/', $k)) return false;
  try {
    $h = hash('sha256', $k);
    $st = db()->prepare('SELECT id FROM monitor_anahtarlari WHERE anahtar_hash = ? AND iptal = 0');
    $st->execute([$h]);
    $id = $st->fetchColumn();
    if (!$id) return false;
    db()->prepare('UPDATE monitor_anahtarlari SET son_kullanim = NOW() WHERE id = ? AND (son_kullanim IS NULL OR son_kullanim < NOW() - INTERVAL 60 SECOND)')->execute([$id]);
    return true;
  } catch (Throwable $e) { return false; }
}
