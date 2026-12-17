<?php
/**
 * Siparis hazirlik denetimi + onay kilidi (17.12.2026, yol haritasi madde 2 + 7).
 *  - Her siparis acilista ayni veriden ANINDA denetlenir (dosya uretilip saklanmaz; zamanlanmis gorev gerekmez):
 *    ikas'tan dusen siparis listeye girdigi an durumu belli olur.
 *  - Durum: 'kontrol' (sebep var) | 'hazir' (sebep yok, onaylanmadi) | 'onayli' (kontrol edildi; veri o andan beri degismedi).
 *  - Onay: siparis_isaretleri 'kontrol_onay' = {imza, kim, zaman}. imza = denetlenen verinin ozeti (isim, tarih, kisisel metinler,
 *    urun, notlar, folyo metinleri, etiket ayari). Onaydan sonra veri degisirse onay dusar ve "Onaydan sonra degisti" sebebi cikar.
 *  - Etiket onizleme sonucu (Etiket baskisi penceresi): 'etiket_kontrol' = {imza(satir+ayar), hata, uyari, m[]}; yalniz guncel imzaliysa sayilir.
 *  Sema degismez (siparis_isaretleri). ikas'a yazilmaz.
 */
require_once __DIR__ . '/ana_veri.php';
require_once __DIR__ . '/kisisel.php';

/** Sebep turleri (Kontrol sekmesi suzgeci). */
const KY_HZ_TUR = ['isim' => 'İsim', 'yazim' => 'Yazım', 'tarih' => 'Tarih', 'esleme' => 'Ürün eşleme', 'not' => 'Not', 'teslim' => 'Teslim', 'etiket' => 'Etiket', 'degisti' => 'Onaydan sonra değişti'];
const KY_HZ_EMOJI = '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}\x{2764}]/u';

/** Etiket onizleme imzasi: etiket satiri + siparise ozel ayar. */
function ky_etiket_kontrol_imza(string $satir, ?array $ayar): string {
  return md5($satir . '|' . ($ayar ? json_encode($ayar, JSON_UNESCAPED_UNICODE) : ''));
}

/** Tek metnin yazim sorunlari (folyo/etiket ciktisini bozanlar). */
function ky_hz_metin(string $v, string $tur): array {
  $o = []; $v = (string)$v;
  if ($v === '') return $o;
  if (preg_match(KY_HZ_EMOJI, $v)) $o[] = 'emoji/sembol var (folyoda kesilemez)';
  if (preg_match('/ {2,}|^\s|\s$/u', $v)) $o[] = 'fazla boşluk';
  if ($tur === 'isim') {
    if (preg_match('/\d/u', $v)) $o[] = 'isimde rakam';
    $buyuk = mb_strtoupper($v, 'UTF-8') === $v && preg_match('/\p{L}{3}/u', $v);
    if ($buyuk) $o[] = 'tamamı BÜYÜK harf' . (str_contains($v, 'I') ? ' (I/İ kontrol)' : '');
    elseif (preg_match('/(^|\s)\p{Ll}/u', $v)) $o[] = 'küçük harfle başlıyor';
  }
  return $o;
}

/**
 * Listedeki siparislerin hazirlik durumu. $sip: ky_ana_veri()['sip'] ogeleri.
 * @return array<int, array{durum:string, sebep:array, imza:string, onay:?array}>
 */
function ky_hazirlik_toplu(PDO $pdo, array $sip): array {
  $ids = array_values(array_map(static fn($o) => (int)$o['id'], $sip));
  if (!$ids) return [];
  $in = implode(',', array_fill(0, count($ids), '?'));
  $ks = []; $q = $pdo->prepare("SELECT siparis_id, alan, orijinal, duzeltilmis FROM siparis_kisisel WHERE siparis_id IN ($in)"); $q->execute($ids);
  foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $ks[(int)$r['siparis_id']][$r['alan']] = $r;
  $is = []; $q = $pdo->prepare("SELECT siparis_id, anahtar, deger FROM siparis_isaretleri WHERE anahtar IN ('kontrol_onay','etiket_ayar','etiket_kontrol') AND siparis_id IN ($in)"); $q->execute($ids);
  foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $is[(int)$r['siparis_id']][$r['anahtar']] = json_decode((string)$r['deger'], true);
  $fm = []; $q = $pdo->prepare("SELECT siparis_id, tur, metin_mod, ozel_metin FROM siparis_folyo WHERE siparis_id IN ($in) ORDER BY id"); $q->execute($ids);
  foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $fm[(int)$r['siparis_id']][] = [(string)$r['tur'], (string)$r['metin_mod'], (string)$r['ozel_metin']];
  $mnot = []; $q = $pdo->prepare("SELECT id, notlar FROM siparisler WHERE id IN ($in) AND notlar LIKE '%Müşteri notu:%'"); $q->execute($ids);
  foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) if (preg_match('/^Müşteri notu:\s*(.+)$/imu', (string)$r['notlar'], $m) && trim($m[1]) !== '') $mnot[(int)$r['id']] = trim($m[1]);
  $ikasUrun = []; $q = $pdo->prepare("SELECT s.id, COALESCE(s.ikas_urun_id, (SELECT x.urun_id FROM ikas_siparis_satir x WHERE x.siparis_id = s.id ORDER BY x.id LIMIT 1)) u FROM siparisler s WHERE s.id IN ($in)"); $q->execute($ids);
  foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $ikasUrun[(int)$r['id']] = (string)$r['u'];

  $out = [];
  foreach ($sip as $o) {
    $id = (int)$o['id']; $sb = [];
    $ekle = static function (string $k, string $m, string $git, string $d = 'uyari') use (&$sb): void { $sb[] = ['k' => $k, 'm' => $m, 'git' => $git, 'd' => $d]; };
    $gerek = static fn(string $k) => (bool)array_filter($o['serit'] ?? [], static fn($a) => $a['k'] === $k && $a['durum'] !== 'yok');
    $etiketG = $gerek('etiket'); $folyoG = $gerek('folyo') || !empty($o['folyo_eksik']);
    $kayit = $ks[$id] ?? [];
    $deger = static fn(string $a) => isset($kayit[$a]) ? trim((string)($kayit[$a]['duzeltilmis'] ?? $kayit[$a]['orijinal'] ?? '')) : null;
    [$g, $d] = ky_cift_bol((string)$o['musteri']);

    // isimler (etiket / folyo yazacaksa)
    if ($etiketG || $folyoG) {
      if ($g === '') $ekle('isim', 'İsim yok', 'kisisel', 'hata');
      elseif ($d === '') $ekle('isim', 'Tek isim (eşinin adı yok)', 'kisisel');
      foreach (['gelin' => $g, 'damat' => $d] as $a => $v) foreach (ky_hz_metin($v, 'isim') as $m) $ekle('yazim', KY_KISISEL_ALANLAR[$a][0] . ': ' . $m, 'kisisel');
      // tarih
      $torj = isset($kayit['tarih']) && $kayit['tarih']['duzeltilmis'] === null ? trim((string)$kayit['tarih']['orijinal']) : '';
      if (!$o['tarih']) $ekle('tarih', $torj !== '' ? 'Müşterinin yazdığı tarih okunamadı: “' . mb_strimwidth($torj, 0, 30, '…', 'UTF-8') . '”' : 'Söz tarihi yok', 'kisisel', $torj !== '' ? 'hata' : 'uyari');
    }
    // tepsi / diger kisisel yazilar
    foreach (KY_KISISEL_ALANLAR as $a => [$ad, , $tur]) {
      if ($tur !== 'metin') continue; $v = $deger($a); if ($v === null || $v === '') continue;
      foreach (ky_hz_metin($v, 'metin') as $m) $ekle('yazim', $ad . ': ' . $m, 'kisisel');
    }
    // urun eslemesi
    if (!empty($o['folyo_eksik'])) $ekle('esleme', 'Ürünün folyo eşlemesi yok (ürün başına bir kez)', 'esleme');
    if (!empty($o['parca_eksik'])) $ekle('esleme', 'Ürünün parça eşlemesi yok', 'esleme');
    // notlar
    if (isset($mnot[$id])) $ekle('not', 'Müşteri notu var: “' . mb_strimwidth($mnot[$id], 0, 70, '…', 'UTF-8') . '”', 'not');
    // $o['not']: ikas urun secenek satirlari (not degil) -> sebep sayilmaz; imzada var (degisirse onay duser)
    if ($o['uyari'] !== '') $ekle('not', 'Uyarı notu: “' . mb_strimwidth($o['uyari'], 0, 70, '…', 'UTF-8') . '”', 'not');
    // teslim
    if ($o['fark'] !== null && $o['fark'] <= 1 && empty($o['hazir'])) $ekle('teslim', $o['fark'] < 0 ? 'Teslim tarihi geçti' : ($o['fark'] === 0 ? 'Teslim bugün' : 'Teslim yarın'), 'teslim', $o['fark'] < 0 ? 'hata' : 'uyari');
    // etiket onizleme sonucu (guncel imzaliysa)
    $ayar = isset($is[$id]['etiket_ayar']) ? ky_etiket_ayar_temizle_hz($is[$id]['etiket_ayar']) : null;
    $satir = $etiketG ? ky_etiket_satiri($o) : '';
    $ek = $is[$id]['etiket_kontrol'] ?? null;
    if ($etiketG && is_array($ek) && ($ek['imza'] ?? '') === ky_etiket_kontrol_imza($satir, $ayar)) {
      $h = (int)($ek['hata'] ?? 0); $u = (int)($ek['uyari'] ?? 0); $ilk = trim((string)(($ek['m'] ?? [])[0] ?? ''));
      if ($h || $u) $ekle('etiket', 'Etiket önizlemesi: ' . ($h ? $h . ' sorun' : $u . ' uyarı') . ($ilk !== '' ? ' (' . mb_strimwidth($ilk, 0, 60, '…', 'UTF-8') . ')' : ''), 'etiket', $h ? 'hata' : 'uyari');
    }

    $kisiselVals = []; foreach ($kayit as $a => $r) $kisiselVals[$a] = trim((string)($r['duzeltilmis'] ?? $r['orijinal'] ?? ''));
    ksort($kisiselVals);
    $imza = md5(json_encode([(string)$o['musteri'], (string)$o['tarih'], $kisiselVals, (string)$o['urun'], $ikasUrun[$id] ?? '', (string)$o['sablon_kod'], (string)$o['renk'],
      $o['uyari'], $o['not'], $mnot[$id] ?? '', $fm[$id] ?? [], $ayar], JSON_UNESCAPED_UNICODE));
    $onay = $is[$id]['kontrol_onay'] ?? null; $onay = is_array($onay) && isset($onay['imza']) ? $onay : null;
    if ($onay && $onay['imza'] === $imza) $durum = 'onayli';
    else {
      if ($onay) array_unshift($sb, ['k' => 'degisti', 'm' => 'Onaydan sonra değişti (' . (string)($onay['kim'] ?? '') . ', ' . date('d.m H:i', strtotime((string)($onay['zaman'] ?? 'now'))) . ' onaylamıştı)', 'git' => 'kisisel', 'd' => 'uyari']);
      $durum = $sb ? 'kontrol' : 'hazir';
    }
    usort($sb, static fn($a, $b) => ($a['d'] === 'hata' ? 0 : 1) <=> ($b['d'] === 'hata' ? 0 : 1));
    $out[$id] = ['durum' => $durum, 'sebep' => $sb, 'imza' => $imza, 'onay' => $onay ? ['kim' => (string)($onay['kim'] ?? ''), 'zaman' => (string)($onay['zaman'] ?? '')] : null];
  }
  return $out;
}

/** etiket_ayar temizleyici (modules/atolye/api/etiket_pdf.inc.php ile ayni kural; burada bagimsiz kopya yuklenmesin diye sarmal). */
function ky_etiket_ayar_temizle_hz($a): ?array {
  if (!function_exists('ky_etiket_ayar_temizle')) require_once __DIR__ . '/../modules/atolye/api/etiket_pdf.inc.php';
  return ky_etiket_ayar_temizle($a);
}

/**
 * Onay ver / kaldir. Onay o anki imzayla yazilir (veri sonra degisirse duser).
 * @return int islenen siparis sayisi
 */
function ky_hazirlik_onayla(PDO $pdo, array $ids, bool $onay, string $kadi, int $uid): int {
  $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn($x) => $x > 0)));
  if (!$ids) return 0;
  if (!$onay) {
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("DELETE FROM siparis_isaretleri WHERE anahtar = 'kontrol_onay' AND siparis_id IN ($in)"); $st->execute($ids);
    $n = $st->rowCount();
  } else {
    $hedef = array_flip($ids);
    $sip = array_values(array_filter(ky_ana_veri()['sip'], static fn($o) => isset($hedef[(int)$o['id']])));
    $hz = ky_hazirlik_toplu($pdo, $sip); $n = 0;
    $yaz = $pdo->prepare("INSERT INTO siparis_isaretleri (siparis_id, anahtar, deger, olusturan) VALUES (?, 'kontrol_onay', ?, ?)
      ON DUPLICATE KEY UPDATE deger = VALUES(deger), olusturan = VALUES(olusturan), guncelleme = CURRENT_TIMESTAMP");
    foreach ($hz as $sid => $h) { $yaz->execute([$sid, json_encode(['imza' => $h['imza'], 'kim' => mb_substr($kadi, 0, 60), 'zaman' => date('Y-m-d H:i:s')], JSON_UNESCAPED_UNICODE), mb_substr($kadi, 0, 100)]); $n++; }
  }
  $g = $pdo->prepare('INSERT INTO siparis_gecmis (siparis_id, kullanici_id, kullanici_adi, degisen_alan, eski_deger, yeni_deger) VALUES (?,?,?,?,?,?)');
  foreach ($ids as $sid) { try { $g->execute([$sid, $uid, $kadi, 'Kontrol', $onay ? '' : 'Kontrol edildi', $onay ? 'Kontrol edildi' : 'Onay kaldırıldı']); } catch (Throwable $e) {} }
  return $n;
}
