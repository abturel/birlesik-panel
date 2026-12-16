<?php
/**
 * Siparis kisisellestirme alanlari + urun tipi (Ahmet, 16.12.2026).
 *  - Urun tipleri: cicek_cikolata (A: KYH-CKS...), tepsi (B: KYH-TPS..., pleksi/akrilik/cam/mermer/epoksi, damat kahvesi tepsisi),
 *    tepsili_set (C = A + B). Tip once siparis satirindaki ikas alanlarindan (tepsi yazisi / cikolata etiketi), sonra urun
 *    eslemesindeki secimden, en son urun adindan bulunur. Tepsi siparisine cicek-cikolata parcasi (Buket, Cikolata...) eklenmez.
 *  - Kisisellestirme: musterinin ikas'ta yazdigi deger (orijinal) ve admin duzeltmesi ayri saklanir (siparis_kisisel).
 *    Isim/tarih duzeltmesi siparisin musteri_adi / etkinlik_tarihi alanina yazilir (etiket, folyo, PDF hep oradan okur);
 *    tepsi yazilari ilgili folyo kaleminin metnidir. ikas'a yazilmaz; ikas senkronu yalniz orijinali gunceller.
 */
require_once __DIR__ . '/ikas.php';
require_once __DIR__ . '/folyo.php';

/** alan => [etiket, ikas secenek adlari, tur: isim|tarih|metin] */
const KY_KISISEL_ALANLAR = [
  'gelin' => ['Gelin ismi', ['Gelin İsmi'], 'isim'],
  'damat' => ['Damat ismi', ['Damat İsmi'], 'isim'],
  'tarih' => ['Tarih', ['Tarih', 'Tarih Bilgisi'], 'tarih'],
  'soz_tepsisi' => ['Söz tepsisi yazısı', ['Söz Tepsisi Yazısı'], 'metin'],
  'damat_tepsisi' => ['Damat tepsisi yazısı', ['Damat Tepsisi Yazısı'], 'metin'],
  'fincan_bardagi' => ['Fincan bardağı yazısı', ['Fincan Bardağı Yazısı'], 'metin'],
  'fincan_tabagi' => ['Fincan tabağı', ['Fincan Tabağı'], 'metin'],
  'damat_pecetesi' => ['Damat peçetesi', ['Damat Peçetesi'], 'metin'],
  'cezve' => ['Cezve yazısı', ['Cezve Yazısı'], 'metin'],
  'kutu_1' => ['Yüzük kutusu 1', ['Kutu 1'], 'metin'], // Kisiye Ozel Harfli Yuzuk Kutusu (2 kutu)
  'kutu_2' => ['Yüzük kutusu 2', ['Kutu 2'], 'metin'],
];
const KY_TEPSI_ALANLARI = ['soz_tepsisi', 'damat_tepsisi', 'fincan_bardagi', 'fincan_tabagi', 'damat_pecetesi', 'cezve'];
const KY_CIKOLATA_SECENEK = ['Çikolata Etiketi Seç', 'Çikolata Etiketi', 'Çikolata Sunumluğu Seçimi', 'Sunumluk Modeli', 'Ekstra Çikolata'];
/** Tepsi siparisinde olmayan (cicek-cikolata) parcalar */
const KY_CICEK_PARCALAR = ['Buket', 'Çikolata', 'Anne gülü', 'Kurdele'];
const KY_URUN_TURLERI = ['cicek_cikolata' => 'Çiçek & çikolata', 'tepsi' => 'Tepsi', 'tepsili_set' => 'Tepsili set (çiçek-çikolata + tepsi)'];

/** ikas satir seceneklerinden: [norm(ad) => deger] (CHOICE icin okunur ad). */
function ky_satir_secenekleri(array $satir): array {
  $o = [];
  foreach ((array)($satir['options'] ?? []) as $op) {
    $ad = trim((string)($op['name'] ?? '')); if ($ad === '') continue;
    $d = [];
    foreach ((array)($op['values'] ?? []) as $v) {
      $s = trim((string)($v['value'] ?? ($v['name'] ?? ''))); $nm = trim((string)($v['name'] ?? ''));
      if ($nm !== '' && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $s)) $s = $nm;
      if ($s !== '') $d[] = $s;
    }
    $o[ikas_norm($ad)] = implode(', ', $d);
  }
  return $o;
}

/** Satirin kisisellestirme degerleri [alan => deger] (bos ve isaretsiz atlanir). "Çift İsimleri" gelin/damat yoksa bolunur. */
function ky_satir_kisisel(array $satir): array {
  $sec = ky_satir_secenekleri($satir); $o = [];
  foreach (KY_KISISEL_ALANLAR as $k => [, $adlar]) foreach ($adlar as $a) {
    $v = trim((string)($sec[ikas_norm($a)] ?? ''));
    if ($v !== '' && !in_array(ikas_norm($v), ['false', 'true'], true)) { $o[$k] = $v; break; }
  }
  $cift = trim((string)($sec[ikas_norm('Çift İsimleri')] ?? ''));
  if ($cift !== '' && !isset($o['gelin']) && !isset($o['damat'])) {
    $p = preg_split('/\s*(?:&|\bve\b|\+|,|-)\s*/iu', $cift, 2) ?: [$cift];
    $o['gelin'] = trim($p[0]); if (isset($p[1]) && trim($p[1]) !== '') $o['damat'] = trim($p[1]);
  }
  return $o;
}

/** Satirin tipi ikas alanlarindan: tepsi yazisi + cikolata alani = tepsili_set; yalniz biri = o; hic = null. */
function ky_satir_turu(array $satir): ?string {
  $sec = ky_satir_secenekleri($satir);
  $tepsi = false; foreach (KY_TEPSI_ALANLARI as $k) foreach (KY_KISISEL_ALANLAR[$k][1] as $a) if (array_key_exists(ikas_norm($a), $sec)) $tepsi = true;
  $cik = false; foreach (KY_CIKOLATA_SECENEK as $a) if (array_key_exists(ikas_norm($a), $sec)) $cik = true;
  return $tepsi && $cik ? 'tepsili_set' : ($tepsi ? 'tepsi' : ($cik ? 'cicek_cikolata' : null));
}

/** Urun adindan tip (emin degilse null). "Beyaz Çiçekli Pleksi Tepsi" tepsidir: cicek suslemesi buket sayilmaz. */
function ky_urun_turu_addan(string $ad): ?string {
  $n = ikas_norm($ad);
  $tepsi = (bool)preg_match('/tepsi|damat kahve|fincan/u', $n);
  $cicek = (bool)preg_match('/buket|aranjman|cikolata|sunumluk|madlen|cam kutu|(?<!\d)\d{2,3}\D{0,25}(gul|lale|sakayik|lilyum|orkide)/u', $n);
  return $tepsi && $cicek ? 'tepsili_set' : ($tepsi ? 'tepsi' : ($cicek ? 'cicek_cikolata' : null));
}

/** Urunun tipi: eslemede secilen > son siparis satirinin ikas alanlari > urun adi. */
function ky_urun_turu(PDO $pdo, string $urunId, string $ad = ''): ?string {
  if ($urunId !== '') {
    $st = $pdo->prepare('SELECT urun_turu, ad FROM ikas_urun WHERE id = ?'); $st->execute([$urunId]); $u = $st->fetch(PDO::FETCH_ASSOC);
    if ($u) { if (isset(KY_URUN_TURLERI[(string)$u['urun_turu']])) return (string)$u['urun_turu']; if ($ad === '') $ad = (string)$u['ad']; }
    $st = $pdo->prepare('SELECT x.ikas_order_id, x.ikas_line_id FROM ikas_siparis_satir x WHERE x.urun_id = ? ORDER BY x.id DESC LIMIT 1'); $st->execute([$urunId]);
    if (($r = $st->fetch(PDO::FETCH_ASSOC)) && ($l = ky_ham_satir($pdo, (string)$r['ikas_order_id'], (string)$r['ikas_line_id'])) && ($t = ky_satir_turu($l)) !== null) return $t;
  }
  return ky_urun_turu_addan($ad);
}

/** Siparis satirinin tipi: eslemede secilen > satirin ikas alanlari > urun adi. */
function ky_satir_urun_turu(PDO $pdo, string $urunId, string $ad, array $satir): ?string {
  if ($urunId !== '') { $st = $pdo->prepare('SELECT urun_turu FROM ikas_urun WHERE id = ?'); $st->execute([$urunId]); $t = (string)$st->fetchColumn(); if (isset(KY_URUN_TURLERI[$t])) return $t; }
  return ky_satir_turu($satir) ?? ky_urun_turu_addan($ad);
}

/** Tepsi siparisinden cicek-cikolata parcalarini cikarir (Tepsi yoksa ekler). Diger tiplerde liste aynen kalir. */
function ky_parca_tur_suz(?array $parcalar, ?string $tur): ?array {
  if ($parcalar === null || $tur !== 'tepsi') return $parcalar;
  $p = array_values(array_filter($parcalar, static fn($x) => !in_array((string)$x, KY_CICEK_PARCALAR, true)));
  if (!in_array('Tepsi', $p, true)) array_unshift($p, 'Tepsi');
  return $p;
}

/** ikas_siparis_ham'dan tek satir (yoksa null). */
function ky_ham_satir(PDO $pdo, string $oid, string $lid): ?array {
  $st = $pdo->prepare('SELECT json FROM ikas_siparis_ham WHERE ikas_order_id = ?'); $st->execute([$oid]);
  $j = json_decode((string)$st->fetchColumn(), true); if (!is_array($j)) return null;
  foreach (array_values((array)($j['orderLineItems'] ?? [])) as $i => $l) if ((string)($l['id'] ?? ('s' . $i)) === $lid) return $l;
  return null;
}

/** Siparisin ikas satiri (ilk). */
function ky_siparis_ham_satir(PDO $pdo, int $sid): ?array {
  $st = $pdo->prepare('SELECT ikas_order_id, ikas_line_id FROM ikas_siparis_satir WHERE siparis_id = ? ORDER BY id LIMIT 1'); $st->execute([$sid]);
  $r = $st->fetch(PDO::FETCH_ASSOC);
  return $r ? ky_ham_satir($pdo, (string)$r['ikas_order_id'], (string)$r['ikas_line_id']) : null;
}

/** ikas degerlerini 'orijinal' olarak yazar; duzeltmeye dokunmaz. $satir null ise ham kayittan okunur. */
function ky_kisisel_esitle(PDO $pdo, int $sid, ?array $satir = null): void {
  $satir = $satir ?? ky_siparis_ham_satir($pdo, $sid); if (!$satir) return;
  $ins = $pdo->prepare('INSERT INTO siparis_kisisel (siparis_id, alan, orijinal) VALUES (?,?,?) ON DUPLICATE KEY UPDATE orijinal = VALUES(orijinal)');
  foreach (ky_satir_kisisel($satir) as $k => $v) $ins->execute([$sid, $k, mb_substr($v, 0, 2000)]);
}

/** Siparisin kisisel satirlari [alan => [orijinal, duzeltilmis, duzelten, duzeltme]]. */
function ky_kisisel_kayitlar(PDO $pdo, int $sid): array {
  $st = $pdo->prepare('SELECT alan, orijinal, duzeltilmis, duzelten, duzeltme FROM siparis_kisisel WHERE siparis_id = ?'); $st->execute([$sid]);
  $o = []; foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $o[(string)$r['alan']] = $r;
  return $o;
}

/** Ciktida kullanilan deger: duzeltilmis, yoksa orijinal. */
function ky_kisisel_metin(PDO $pdo, int $sid, string $alan): string {
  $r = ky_kisisel_kayitlar($pdo, $sid)[$alan] ?? null;
  return $r ? trim((string)($r['duzeltilmis'] ?? $r['orijinal'] ?? '')) : '';
}

/** Musteri adini gelin / damat'a boler. */
function ky_cift_bol(string $ad): array {
  $p = preg_split('/\s+&\s+|\s*&\s*/u', trim($ad), 2) ?: [''];
  return [trim($p[0] ?? ''), trim($p[1] ?? '')];
}

/** Panel icin alan listesi: isim/tarih her zaman (siparisteki guncel deger), tepsi yazilari kayit varsa. */
function ky_kisisel_panel(PDO $pdo, int $sid): array {
  $st = $pdo->prepare('SELECT musteri_adi, etkinlik_tarihi FROM siparisler WHERE id = ?'); $st->execute([$sid]); $s = $st->fetch(PDO::FETCH_ASSOC);
  if (!$s) return [];
  $k = ky_kisisel_kayitlar($pdo, $sid);
  if (!$k && ky_siparis_ham_satir($pdo, $sid)) { ky_kisisel_esitle($pdo, $sid); $k = ky_kisisel_kayitlar($pdo, $sid); }
  [$g, $d] = ky_cift_bol((string)$s['musteri_adi']);
  $guncel = ['gelin' => $g, 'damat' => $d, 'tarih' => $s['etkinlik_tarihi'] ? date('d.m.Y', strtotime((string)$s['etkinlik_tarihi'])) : ''];
  $o = [];
  foreach (KY_KISISEL_ALANLAR as $alan => [$etiket, , $tur]) {
    $r = $k[$alan] ?? null;
    if (!isset($guncel[$alan]) && !$r) continue;
    $o[] = ['alan' => $alan, 'etiket' => $etiket, 'tur' => $tur, 'deger' => $guncel[$alan] ?? trim((string)($r['duzeltilmis'] ?? $r['orijinal'] ?? '')),
      'orijinal' => $r ? (string)($r['orijinal'] ?? '') : '', 'duzeltildi' => $r && $r['duzeltilmis'] !== null,
      'duzelten' => $r ? (string)($r['duzelten'] ?? '') : '', 'zaman' => $r ? (string)($r['duzeltme'] ?? '') : ''];
  }
  return $o;
}

/** Folyo turlerinden bu alanin metnini kullananlar (id listesi). */
function ky_kisisel_turleri(PDO $pdo, string $alan): array {
  $st = $pdo->prepare('SELECT id FROM folyo_tur WHERE ikas_alan = ?'); $st->execute([$alan]);
  return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * Admin duzeltmesi. Orijinal korunur; cikti kaynagi guncellenir; daha once cikarilmis etiket/folyo varsa yeniden cikarilacak
 * hale getirilir (kesilmis is kuyruga geri, 'basildi' isareti 0) ve uyari doner. Gecmise kim/ne yazilir.
 * @return array{uyari:string[], degisti:bool}
 */
function ky_kisisel_duzelt(PDO $pdo, int $sid, string $alan, string $deger, string $kadi, int $uid): array {
  if (!isset(KY_KISISEL_ALANLAR[$alan])) throw new RuntimeException('Bilinmeyen alan.');
  [$etiket, , $tur] = KY_KISISEL_ALANLAR[$alan];
  $deger = trim(preg_replace('/[ \t]+/u', ' ', str_replace(["\r\n", "\r"], "\n", $deger)));
  if (mb_strlen($deger) > 500) throw new RuntimeException('Metin çok uzun.');
  $st = $pdo->prepare('SELECT musteri_adi, etkinlik_tarihi, detaylar FROM siparisler WHERE id = ? FOR UPDATE'); $st->execute([$sid]); $s = $st->fetch(PDO::FETCH_ASSOC);
  if (!$s) throw new RuntimeException('Sipariş bulunamadı.');
  $uyari = []; $isimTarih = $tur !== 'metin';
  $kayit = ky_kisisel_kayitlar($pdo, $sid)[$alan] ?? null;

  if ($isimTarih) {
    [$g, $d] = ky_cift_bol((string)$s['musteri_adi']);
    $ymd = $s['etkinlik_tarihi'] ? (string)$s['etkinlik_tarihi'] : null;
    $eski = $alan === 'gelin' ? $g : ($alan === 'damat' ? $d : ($ymd ? date('d.m.Y', strtotime($ymd)) : ''));
    if ($alan === 'gelin') $g = $deger; elseif ($alan === 'damat') $d = $deger;
    else {
      if ($deger === '') $ymd = null;
      else { $ymd = ky_detay_ayristir('x ' . $deger)['tarih'] ?? null; if (!$ymd) throw new RuntimeException('Tarih okunamadı; gg.aa.yyyy yazın.'); $deger = date('d.m.Y', strtotime($ymd)); }
    }
    if ($deger === $eski) return ['uyari' => [], 'degisti' => false];
    $ad = $alan === 'tarih' ? (string)$s['musteri_adi'] : ky_cift_isim_standardize(trim($g . ' & ' . $d, ' &'));
    if ($ad === '') throw new RuntimeException('İsim boş olamaz.');
    $det = ky_detay_standardize($ad . ($ymd ? ' ' . date('d.m.Y', strtotime($ymd)) : ''));
    $pdo->prepare('UPDATE siparisler SET musteri_adi = ?, etkinlik_tarihi = ?, detaylar = ? WHERE id = ?')->execute([mb_substr($ad, 0, 100), $ymd, $det, $sid]);
  } else {
    $eski = $kayit ? trim((string)($kayit['duzeltilmis'] ?? $kayit['orijinal'] ?? '')) : '';
    if ($deger === $eski) return ['uyari' => [], 'degisti' => false];
  }
  // kayit: orijinal yoksa (elle siparis) ilk deger orijinal sayilir
  $pdo->prepare('INSERT INTO siparis_kisisel (siparis_id, alan, orijinal, duzeltilmis, duzelten, duzeltme) VALUES (?,?,?,?,?,NOW())
    ON DUPLICATE KEY UPDATE duzeltilmis = VALUES(duzeltilmis), duzelten = VALUES(duzelten), duzeltme = NOW()')->execute([$sid, $alan, $kayit ? $kayit['orijinal'] : $eski, $deger, mb_substr($kadi, 0, 60)]);
  $pdo->prepare('INSERT INTO siparis_gecmis (siparis_id, kullanici_id, kullanici_adi, degisen_alan, eski_deger, yeni_deger) VALUES (?,?,?,?,?,?)')
      ->execute([$sid, $uid, $kadi, 'Düzeltme: ' . $etiket, $eski, $deger]);

  // etkilenen folyo kalemleri: isim/tarih -> isim(+tarih) yazan kalemler; metin -> bu alanin turleri
  if ($isimTarih) {
    $q = $pdo->prepare("SELECT id, job_id, tur FROM siparis_folyo WHERE siparis_id = ? AND metin_mod <> 'ozel'" . ($alan === 'tarih' ? " AND metin_mod = 'isim_tarih'" : '')); $q->execute([$sid]);
  } else {
    $tl = ky_kisisel_turleri($pdo, $alan);
    $kal = []; if ($tl) { $q = $pdo->prepare('SELECT id, job_id, tur, metin_mod, kaynak FROM siparis_folyo WHERE siparis_id = ? AND tur_id IN (' . implode(',', $tl) . ')'); $q->execute([$sid]); $kal = $q->fetchAll(PDO::FETCH_ASSOC); }
    foreach ($kal as $k) if ($deger !== '') $pdo->prepare("UPDATE siparis_folyo SET metin_mod = 'ozel', ozel_metin = ? WHERE id = ?")->execute([mb_substr($deger, 0, 200), (int)$k['id']]);
    if (!$kal && $deger !== '') { // urun eslemesinde bu alanin turu var ama kalem yok (metin sonradan girildi): kalemi ac
      $u = $pdo->prepare('SELECT f.tur_id, f.adet FROM siparisler s JOIN ikas_urun_folyo f ON f.urun_id = COALESCE(s.ikas_urun_id, (SELECT x.urun_id FROM ikas_siparis_satir x WHERE x.siparis_id = s.id ORDER BY x.id LIMIT 1))
        JOIN folyo_tur t ON t.id = f.tur_id AND t.aktif = 1 WHERE s.id = ? AND t.ikas_alan = ?'); $u->execute([$sid, $alan]);
      foreach ($u->fetchAll(PDO::FETCH_ASSOC) as $r) { folyo_kalem_ekle($pdo, $sid, (int)$r['tur_id'], 'ozel', $deger, (int)$r['adet'], 'urun'); $uyari[] = 'Folyo kalemi eklendi.'; }
    }
    $q = $pdo->prepare('SELECT id, job_id, tur FROM siparis_folyo WHERE siparis_id = ? AND ' . ($tl ? 'tur_id IN (' . implode(',', $tl) . ')' : '0')); $q->execute([$sid]);
  }
  // daha once kesilmis is: yeni metinle yeniden cikarilmali -> kuyruga geri (sablon verisi senkronda guncellenir)
  $yeniden = [];
  $kesik = $pdo->prepare("SELECT status FROM folyo_jobs WHERE id = ?");
  $geri = $pdo->prepare("UPDATE folyo_jobs SET status = 'pending', cut_at = NULL WHERE id = ? AND status = 'cut'");
  foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $k) {
    if (!$k['job_id']) continue;
    $kesik->execute([(int)$k['job_id']]);
    if ($kesik->fetchColumn() === 'cut') { $geri->execute([(int)$k['job_id']]); $yeniden[] = (string)$k['tur']; }
  }
  folyo_siparis_senkron($pdo, $sid); // bekleyen islerin metni yenilenir
  $isaret = $pdo->prepare("INSERT INTO siparis_isaretleri (siparis_id, anahtar, deger, olusturan) VALUES (?, ?, '0', ?)
    ON DUPLICATE KEY UPDATE deger = '0', olusturan = VALUES(olusturan), guncelleme = CURRENT_TIMESTAMP");
  $oku = $pdo->prepare("SELECT deger FROM siparis_isaretleri WHERE siparis_id = ? AND anahtar = ?");
  if ($yeniden) {
    $oku->execute([$sid, 'folyo_basildi']);
    if ($oku->fetchColumn() === '1') $isaret->execute([$sid, 'folyo_basildi', mb_substr($kadi, 0, 100)]);
    $uyari[] = 'Daha önce kesilmiş folyo yeniden çıkarılmalı: ' . implode(', ', array_unique($yeniden)) . '.';
  }
  if ($isimTarih) { // etiket isim ve tarihi gosterir
    $oku->execute([$sid, 'etiket_basildi']);
    if ($oku->fetchColumn() === '1') { $isaret->execute([$sid, 'etiket_basildi', mb_substr($kadi, 0, 100)]); $uyari[] = 'Etiket daha önce basılmıştı; yeniden çıkarılmalı.'; }
  }
  if ($yeniden || ($isimTarih && in_array('Etiket daha önce basılmıştı; yeniden çıkarılmalı.', $uyari, true)))
    $pdo->prepare('INSERT INTO siparis_gecmis (siparis_id, kullanici_id, kullanici_adi, degisen_alan, eski_deger, yeni_deger) VALUES (?,?,?,?,?,?)')
        ->execute([$sid, $uid, $kadi, 'Yeniden çıkarılmalı', '', implode(' ', $uyari)]);
  return ['uyari' => $uyari, 'degisti' => true];
}

/**
 * Acik tepsi siparislerinde (yalniz tepsi tipi) yanlis atanmis cicek-cikolata kalem/folyo/etiketini duzeltir (Ahmet, 16.12.2026).
 *  - Parca: urunun acik parca eslemesi yoksa, baslanmamis Buket/Cikolata/Anne gulu/Kurdele parcalari cikarilir.
 *  - Folyo: urunden gelmis (kaynak urun), kesilmemis cicek-cikolata folyo kalemleri silinir. Elle eklenenlere dokunulmaz.
 *  - Etiket: cikolata alani olmayan, elle girilmemis ve basilmamis cikolata etiketi sayfasi kaldirilir.
 *  - Tum acik ikas siparislerinin kisisellestirme orijinalleri doldurulur.
 * $kuru: hicbir sey yazilmaz. @return array<int,string> satir basina ozet
 */
function ky_tepsi_duzelt(PDO $pdo, bool $kuru = true): array {
  $rapor = [];
  $sip = $pdo->query("SELECT s.id, s.siparis_no, s.urun_tipi, s.adimlar, s.adim_kullanici, s.adim_tarih, s.etiket_sayfa, s.etiket_sayfa_elle, s.cikolata_adedi,
      x.ikas_order_id, x.ikas_line_id, x.urun_id, x.urun_ad
    FROM siparisler s JOIN durumlar d ON d.id = s.durum_id AND d.listeden_dus = 0
    JOIN ikas_siparis_satir x ON x.id = (SELECT MIN(y.id) FROM ikas_siparis_satir y WHERE y.siparis_id = s.id) ORDER BY s.id")->fetchAll(PDO::FETCH_ASSOC);
  $basla = $pdo->prepare('SELECT 1 FROM siparis_parca WHERE siparis_id = ? AND parca_id = ?');
  $esl = $pdo->prepare('SELECT esleme_tarihi IS NOT NULL AND parcalar IS NOT NULL AND JSON_LENGTH(parcalar) > 0 FROM ikas_urun WHERE id = ?');
  $fol = $pdo->prepare("SELECT f.id, f.tur, j.status FROM siparis_folyo f JOIN folyo_tur t ON t.id = f.tur_id LEFT JOIN folyo_jobs j ON j.id = f.job_id
    WHERE f.siparis_id = ? AND f.kaynak = 'urun' AND t.grup = 'cicek_cikolata'");
  $etk = $pdo->prepare("SELECT deger FROM siparis_isaretleri WHERE siparis_id = ? AND anahtar = 'etiket_basildi'");
  foreach ($sip as $s) {
    $sid = (int)$s['id'];
    $l = ky_ham_satir($pdo, (string)$s['ikas_order_id'], (string)$s['ikas_line_id']);
    if (!$kuru && $l) ky_kisisel_esitle($pdo, $sid, $l);
    if (!$l) continue;
    $tur = ky_satir_urun_turu($pdo, (string)$s['urun_id'], (string)$s['urun_ad'], $l);
    if ($tur !== 'tepsi') continue;
    $ne = [];
    // parcalar
    $esl->execute([(string)$s['urun_id']]);
    $adm = json_decode((string)$s['adimlar'], true);
    if (!(int)$esl->fetchColumn() && is_array($adm)) {
      $cik = [];
      foreach ($adm as $p => $v) {
        if (!in_array((string)$p, KY_CICEK_PARCALAR, true)) continue;
        $basla->execute([$sid, (string)$p]);
        if ($v === true || $v === 1 || $v === '1' || $basla->fetchColumn()) { $ne[] = $p . ' başlamış, dokunulmadı'; continue; }
        $cik[] = (string)$p;
      }
      if ($cik) {
        $yeni = array_values(array_filter(array_keys($adm), static fn($p) => !in_array((string)$p, $cik, true)));
        if (!in_array('Tepsi', $yeni, true)) array_unshift($yeni, 'Tepsi');
        $ak = json_decode((string)$s['adim_kullanici'], true) ?: []; $at = json_decode((string)$s['adim_tarih'], true) ?: [];
        $yA = $yK = $yT = [];
        foreach ($yeni as $p) { $yA[$p] = $adm[$p] ?? false; if (isset($ak[$p])) $yK[$p] = $ak[$p]; if (isset($at[$p])) $yT[$p] = $at[$p]; }
        $ut = ikas_parca_tipi($pdo, $yeni);
        if (!$kuru) {
          $enc = static fn($a) => json_encode((object)$a, JSON_UNESCAPED_UNICODE);
          $pdo->prepare('UPDATE siparisler SET adimlar = ?, adim_kullanici = ?, adim_tarih = ?, parca_sirasi = ?, urun_tipi = ? WHERE id = ?')
              ->execute([$enc($yA), $enc($yK), $enc($yT), json_encode($yeni, JSON_UNESCAPED_UNICODE), $ut, $sid]);
          // ikas senkronu bu degeri "ikas'in degeri" bilsin (elle degisiklik sanilip kilitlenmesin)
          $pdo->prepare("UPDATE ikas_siparis_satir SET son_degerler = JSON_SET(COALESCE(son_degerler, '{}'), '$.urun_tipi', ?) WHERE siparis_id = ?")->execute([$ut, $sid]);
          $pdo->prepare('INSERT INTO siparis_gecmis (siparis_id, kullanici_adi, degisen_alan, eski_deger, yeni_deger) VALUES (?,?,?,?,?)')
              ->execute([$sid, 'sistem', 'Tepsi düzeltmesi: kalemler', implode(', ', array_keys($adm)), implode(', ', $yeni)]);
        }
        $ne[] = 'kalem çıkarıldı: ' . implode(', ', $cik) . ' → ' . implode(' + ', $yeni);
      }
    }
    // folyo
    $fol->execute([$sid]);
    foreach ($fol->fetchAll(PDO::FETCH_ASSOC) as $f) {
      if ($f['status'] === 'cut') { $ne[] = $f['tur'] . ' folyosu kesilmiş, dokunulmadı'; continue; }
      if (!$kuru) {
        folyo_kalem_sil($pdo, (int)$f['id']);
        $pdo->prepare('INSERT INTO siparis_gecmis (siparis_id, kullanici_adi, degisen_alan, eski_deger, yeni_deger) VALUES (?,?,?,?,?)')
            ->execute([$sid, 'sistem', 'Tepsi düzeltmesi: folyo', $f['tur'], 'silindi']);
      }
      $ne[] = 'folyo silindi: ' . $f['tur'];
    }
    // cikolata etiketi
    $etk->execute([$sid]);
    if ($s['etiket_sayfa'] !== null && !(int)$s['etiket_sayfa_elle'] && $etk->fetchColumn() !== '1' && ky_satir_turu($l) !== 'tepsili_set') {
      if (!$kuru) {
        $pdo->prepare('UPDATE siparisler SET etiket_sayfa = NULL, cikolata_adedi = NULL WHERE id = ?')->execute([$sid]);
        $pdo->prepare('INSERT INTO siparis_gecmis (siparis_id, kullanici_adi, degisen_alan, eski_deger, yeni_deger) VALUES (?,?,?,?,?)')
            ->execute([$sid, 'sistem', 'Tepsi düzeltmesi: çikolata etiketi', $s['etiket_sayfa'] . ' sayfa', 'kaldırıldı']);
      }
      $ne[] = 'çikolata etiketi kaldırıldı (' . $s['etiket_sayfa'] . ' sayfa)';
    }
    if ($ne) $rapor[$sid] = $s['siparis_no'] . ' · ' . mb_substr((string)$s['urun_ad'], 0, 50) . ': ' . implode('; ', $ne);
  }
  return $rapor;
}

/**
 * Urun esleme ONERISI (Ahmet, 16.12.2026; kaydetmez, Ahmet onaylar): urunun son siparis satirlarindaki ikas alan ADLARI
 * (degerler okunmaz) + urun adi -> tip, parcalar, folyo kalemleri (iki studyo). Atolyenin mevcut eslemeleri ornek alindi:
 * cicek + katli sunumluk = Buket yazisi + Katli/sunumluk yazisi; tepsi = musterinin yazdigi her alan icin bir tepsi folyosu.
 * @return array{tur:?string,parcalar:string[],folyolar:array<int,int>,neden:string[],satir:int}|null
 */
function ky_urun_oneri(PDO $pdo, string $urunId, string $ad, ?array $turler = null): ?array {
  $alan = []; $sunum = []; $satir = 0;
  if ($urunId !== '') {
    $st = $pdo->prepare('SELECT ikas_order_id, ikas_line_id FROM ikas_siparis_satir WHERE urun_id = ? ORDER BY id DESC LIMIT 6'); $st->execute([$urunId]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
      $l = ky_ham_satir($pdo, (string)$r['ikas_order_id'], (string)$r['ikas_line_id']); if (!$l) continue;
      $satir++;
      foreach (ky_satir_secenekleri($l) as $k => $v) { $alan[$k] = true; if ($k === ikas_norm('Sunumluk Modeli')) $sunum[] = ikas_norm((string)$v); }
    }
  }
  $n = ikas_norm($ad);
  $var = static fn(string $a): bool => isset($alan[ikas_norm($a)]);
  $tepsiAlan = []; foreach (KY_KISISEL_ALANLAR as $k => [$et, $adlar, $tip]) if ($tip === 'metin') foreach ($adlar as $a) if ($var($a)) $tepsiAlan[$k] = true;
  $cikAlan = false; foreach (KY_CIKOLATA_SECENEK as $a) if ($var($a)) $cikAlan = true;
  $tepsiVar = (bool)array_intersect_key($tepsiAlan, array_flip(KY_TEPSI_ALANLARI));
  $neden = [];
  $tur = $tepsiVar && $cikAlan ? 'tepsili_set' : ($tepsiVar ? 'tepsi' : ($cikAlan ? 'cicek_cikolata' : ky_urun_turu_addan($ad)));
  if ($satir) $neden[] = $satir . ' sipariş satırının ikas alanlarından';
  if (!$tepsiVar && preg_match('/tepsi/u', $n) && $cikAlan) $neden[] = 'Adında tepsi geçiyor ama ikas’ta tepsi yazısı alanı yok: tepsiye yazı gerekiyorsa tipi “Tepsili set” yapın';
  // Parcalar
  $p = [];
  $cicekAd = (bool)preg_match('/buket|aranjman|sakayik|gul|lilyum|gonca|cicek|lale|orkide|manolya/u', $n);
  if ($tur !== 'tepsi' && $cicekAd) $p[] = 'Buket';
  if ($tur !== 'tepsi' && ($cikAlan || preg_match('/cikolata|sunumluk|cam kutu|madlen/u', $n))) $p[] = 'Çikolata';
  if ($tur === 'tepsi' || $tur === 'tepsili_set' || ($tepsiVar && preg_match('/tepsi/u', $n))) $p[] = 'Tepsi';
  if (isset($tepsiAlan['fincan_bardagi']) || isset($tepsiAlan['fincan_tabagi']) || isset($tepsiAlan['damat_pecetesi']) || preg_match('/kahve/u', $n)) $p[] = 'Damat kahvesi';
  if (preg_match('/yuzuk/u', $n) && !preg_match('/kurdele/u', $n) || isset($tepsiAlan['kutu_1'])) $p[] = 'Yüzük kutusu';
  if (preg_match('/kurdele/u', $n)) $p[] = 'Kurdele';
  if (preg_match('/ayna/u', $n)) $p[] = 'Ayna yazısı';
  $p = array_values(array_unique($p));
  // Folyolar: tur adlari / ikas alanlari
  $turler ??= folyo_turler($pdo);
  $adId = []; $alanId = [];
  foreach ($turler as $t) { $adId[ikas_norm((string)$t['ad'])] = (int)$t['id']; if ((string)$t['ikas_alan'] !== '') $alanId[(string)$t['ikas_alan']] = (int)$t['id']; }
  $f = [];
  foreach (array_keys($tepsiAlan) as $k) if (isset($alanId[$k])) $f[$alanId[$k]] = 1;
  if ($tur !== 'tepsi') {
    if (in_array('Buket', $p, true) && isset($adId[ikas_norm('Buket yazısı')])) $f[$adId[ikas_norm('Buket yazısı')]] = 1;
    $katli = (bool)preg_match('/katli|sunumluk/u', $n);
    if ($katli && isset($adId[ikas_norm('Katlı/sunumluk yazısı')])) $f[$adId[ikas_norm('Katlı/sunumluk yazısı')]] = 1;
    elseif ($sunum && in_array('Çikolata', $p, true)) $neden[] = 'Sunumluk modeli siparişte seçiliyor (cam kutu / katlı); katlı/sunumluk folyosu seçime göre siparişte eklenir';
  }
  if (in_array('Kurdele', $p, true) && isset($adId[ikas_norm('Kurdele yazısı')])) $f[$adId[ikas_norm('Kurdele yazısı')]] = 1;
  if (isset($tepsiAlan['fincan_bardagi'])) $neden[] = 'Fincan bardağı adedi 1 önerildi; sette 2 bardak varsa 2 yapın';
  if (!$p && !$f && $tur === null) return null;
  return ['tur' => $tur, 'parcalar' => $p, 'folyolar' => $f, 'neden' => $neden, 'satir' => $satir];
}

