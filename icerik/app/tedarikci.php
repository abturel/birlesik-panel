<?php
/**
 * Tedarikci cari hesap (migration 019). Sayfa + API: tedarikciler.php. Yalniz yonetici (require_login).
 * Tutarlar kurus (int). Bakiye > 0 = tedarikciye borcumuz. Silme yok: fatura/odeme iptal edilir.
 * Odeme dagilimi faturaya yazilir; faturanin vadeleri en eskiden doldurulur (td_acik_vadeler).
 * Musteri carisi DEGIL; etiket 'Cariler' ile ilgisi yok.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/ikas.php'; // ikas_ayar (odeme kontrolu: vadeli takip edilen tedarikciler)

const TD_YONTEMLER = ['nakit' => 'Nakit', 'havale' => 'Havale/EFT', 'kart' => 'Kredi kartı', 'cek' => 'Çek'];
const TD_EK_BOYUT = 10 * 1024 * 1024;
const TD_EK_MIME = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

function td_bugun(): string { return (new DateTimeImmutable('now', new DateTimeZone('Europe/Istanbul')))->format('Y-m-d'); }

function td_metin($v, int $max, string $alan = 'Metin'): string {
  if ($v === null) return '';
  if (!is_string($v) && !is_numeric($v)) throw new RuntimeException("$alan geçersiz.");
  $v = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string)$v) ?? '');
  if (mb_strlen($v) > $max) throw new RuntimeException("$alan en çok $max karakter olabilir.");
  return $v;
}
function td_tarih($s, string $alan = 'Tarih'): string {
  $s = is_string($s) ? trim($s) : '';
  $d = DateTimeImmutable::createFromFormat('!Y-m-d', $s);
  if (!$d || $d->format('Y-m-d') !== $s || $s < '2000-01-01' || $s > '2100-12-31') throw new RuntimeException("$alan geçersiz.");
  return $s;
}
/** "1.234,56" / "1234.56" / 1234.5 -> kurus. $sifir: 0 kabul. */
function td_kurus($v, string $alan = 'Tutar', bool $sifir = false): int {
  if (is_int($v) || is_float($v)) $s = number_format((float)$v, 2, '.', '');
  else {
    $s = str_replace([' ', '₺', 'TL'], '', trim((string)$v));
    if (str_contains($s, ',')) $s = str_replace(['.', ','], ['', '.'], $s);
  }
  if (!preg_match('/^\d{1,12}(\.\d{1,2})?$/', $s)) throw new RuntimeException("$alan geçersiz (en çok iki ondalık).");
  [$a, $b] = array_pad(explode('.', $s), 2, '');
  $n = (int)$a * 100 + (int)str_pad($b, 2, '0');
  if ($n < ($sifir ? 0 : 1)) throw new RuntimeException("$alan sıfırdan büyük olmalı.");
  return $n;
}
function td_ondalik($v, string $alan, float $min, float $max, int $hane = 3): float {
  $s = is_string($v) ? str_replace(',', '.', trim($v)) : $v;
  if (!is_numeric($s)) throw new RuntimeException("$alan geçersiz.");
  $f = round((float)$s, $hane);
  if ($f < $min || $f > $max) throw new RuntimeException("{$alan} {$min}–{$max} arasında olmalı.");
  return $f;
}
function td_iban(string $v): string {
  $v = strtoupper(preg_replace('/\s+/', '', $v));
  if ($v === '') return '';
  if (!preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/', $v) || (str_starts_with($v, 'TR') && strlen($v) !== 26)) throw new RuntimeException('IBAN biçimi geçersiz.');
  $r = substr($v, 4) . substr($v, 0, 4); $sayi = '';
  foreach (str_split($r) as $c) $sayi .= ctype_alpha($c) ? (string)(ord($c) - 55) : $c;
  $mod = 0; foreach (str_split($sayi, 7) as $p) $mod = (int)(($mod . $p) % 97);
  if ($mod !== 1) throw new RuntimeException('IBAN kontrol hanesi tutmuyor; numarayı kontrol edin.');
  return $v;
}

/* ---------------- tedarikci ---------------- */
function td_tedarikci(PDO $pdo, int $id): array {
  $st = $pdo->prepare('SELECT * FROM tedarikciler WHERE id = ?'); $st->execute([$id]);
  $t = $st->fetch(PDO::FETCH_ASSOC); if (!$t) throw new RuntimeException('Tedarikçi bulunamadı.');
  $t['vadeli'] = in_array((int)$t['id'], td_vadeli_idleri(), true);
  return $t;
}
/** Odeme kontrolu (Ahmet 19.12.2026): tedarikcilerle cari / haftalik calisilir; vadesi kesin degil. Varsayilan: tedarikci vadesi pencerede SORULMAZ.
 *  Yalniz "Vadeli takip" isaretli tedarikcilerin fatura vadeleri odeme kontrolune ve ust bara girer. ikas_ayar 'ou_vadeli_tedarikci' (JSON id listesi). Cekler her zaman girer. */
function td_vadeli_idleri(): array { $j = json_decode((string)ikas_ayar('ou_vadeli_tedarikci', ''), true); return is_array($j) ? array_values(array_map('intval', $j)) : []; }
function td_vadeli_yaz(int $id, bool $vadeli): void {
  $l = array_values(array_diff(td_vadeli_idleri(), [$id])); if ($vadeli) $l[] = $id;
  ikas_ayar_yaz('ou_vadeli_tedarikci', json_encode($l));
}
function td_tedarikci_kaydet(PDO $pdo, array $b): int {
  $ad = td_metin($b['ad'] ?? '', 160, 'Ad'); if ($ad === '') throw new RuntimeException('Tedarikçi adı gerekli.');
  $vno = td_metin($b['vergi_no'] ?? '', 20, 'Vergi no');
  if ($vno !== '' && !preg_match('/^\d{10,11}$/', $vno)) throw new RuntimeException('Vergi no 10 (VKN) ya da 11 (TCKN) haneli olmalı.');
  $v = [$ad, td_metin($b['yetkili'] ?? '', 120, 'Yetkili'), td_metin($b['telefon'] ?? '', 40, 'Telefon'), td_iban(td_metin($b['iban'] ?? '', 50, 'IBAN')),
        $vno, td_metin($b['vergi_dairesi'] ?? '', 80, 'Vergi dairesi'), td_metin($b['notlar'] ?? '', 4000, 'Not'), empty($b['pasif']) ? 1 : 0];
  $id = (int)($b['id'] ?? 0);
  if ($id > 0) {
    td_tedarikci($pdo, $id);
    $pdo->prepare('UPDATE tedarikciler SET ad=?, yetkili=?, telefon=?, iban=?, vergi_no=?, vergi_dairesi=?, notlar=?, aktif=? WHERE id=?')->execute([...$v, $id]);
    if (array_key_exists('vadeli', $b)) td_vadeli_yaz($id, !empty($b['vadeli']));
    return $id;
  }
  $st = $pdo->prepare('SELECT id FROM tedarikciler WHERE ad = ?'); $st->execute([$ad]);
  if ($st->fetchColumn()) throw new RuntimeException('Bu adla bir tedarikçi zaten var.');
  $pdo->prepare('INSERT INTO tedarikciler (ad, yetkili, telefon, iban, vergi_no, vergi_dairesi, notlar, aktif) VALUES (?,?,?,?,?,?,?,?)')->execute($v);
  $yeni = (int)$pdo->lastInsertId();
  if (!empty($b['vadeli'])) td_vadeli_yaz($yeni, true);
  return $yeni;
}

/* ---------------- hesap ---------------- */
/** Iptal edilmemis faturalarin vadeleri, odenen kismi en eski vadeden dusulmus. $tedId null = hepsi. */
function td_vadeler(PDO $pdo, ?int $tedId = null, ?int $faturaId = null): array {
  $w = 'f.iptal = 0'; $p = [];
  if ($tedId) { $w .= ' AND f.tedarikci_id = ?'; $p[] = $tedId; }
  if ($faturaId) { $w .= ' AND f.id = ?'; $p[] = $faturaId; }
  $st = $pdo->prepare("SELECT v.id, v.fatura_id, v.vade, v.tutar_kurus, f.tedarikci_id, f.fatura_no, f.tur, t.ad AS tedarikci,
      COALESCE((SELECT SUM(d.tutar_kurus) FROM tedarikci_odeme_dagilim d JOIN tedarikci_odemeler o ON o.id = d.odeme_id AND o.iptal = 0 WHERE d.fatura_id = f.id), 0) AS odenen
    FROM tedarikci_fatura_vadeleri v JOIN tedarikci_faturalar f ON f.id = v.fatura_id JOIN tedarikciler t ON t.id = f.tedarikci_id
    WHERE $w ORDER BY v.fatura_id, v.vade, v.id");
  $st->execute($p);
  $out = []; $kalanOdenen = [];
  foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $fid = (int)$r['fatura_id'];
    if (!isset($kalanOdenen[$fid])) $kalanOdenen[$fid] = (int)$r['odenen'];
    $dus = min((int)$r['tutar_kurus'], $kalanOdenen[$fid]); $kalanOdenen[$fid] -= $dus;
    $out[] = ['id' => (int)$r['id'], 'fatura_id' => $fid, 'tedarikci_id' => (int)$r['tedarikci_id'], 'tedarikci' => $r['tedarikci'], 'fatura_no' => $r['fatura_no'], 'tur' => $r['tur'],
              'vade' => $r['vade'], 'tutar' => (int)$r['tutar_kurus'], 'kalan' => (int)$r['tutar_kurus'] - $dus];
  }
  usort($out, static fn($a, $b) => [$a['vade'], $a['fatura_id']] <=> [$b['vade'], $b['fatura_id']]);
  return $out;
}
/** Faturanin dagitilmis (odenmis) toplami; $haricOdeme: duzenlenen odemenin kendi payi sayilmaz. */
function td_fatura_odenen(PDO $pdo, int $fid, int $haricOdeme = 0): int {
  $st = $pdo->prepare('SELECT COALESCE(SUM(d.tutar_kurus),0) FROM tedarikci_odeme_dagilim d JOIN tedarikci_odemeler o ON o.id = d.odeme_id AND o.iptal = 0 WHERE d.fatura_id = ? AND d.odeme_id <> ?');
  $st->execute([$fid, $haricOdeme]); return (int)$st->fetchColumn();
}

/** Ana liste: tedarikci + borc/odeme/bakiye/vadesi gecen/bu hafta. */
function td_liste(PDO $pdo): array {
  $rows = $pdo->query("SELECT t.id, t.ad, t.yetkili, t.telefon, t.aktif,
      COALESCE((SELECT SUM(toplam_kurus) FROM tedarikci_faturalar f WHERE f.tedarikci_id = t.id AND f.iptal = 0), 0) AS borc,
      COALESCE((SELECT SUM(tutar_kurus) FROM tedarikci_odemeler o WHERE o.tedarikci_id = t.id AND o.iptal = 0), 0) AS odeme,
      (SELECT MAX(tarih) FROM tedarikci_faturalar f WHERE f.tedarikci_id = t.id AND f.iptal = 0) AS son_fatura
    FROM tedarikciler t ORDER BY t.ad")->fetchAll(PDO::FETCH_ASSOC);
  $bugun = td_bugun(); $hafta = (new DateTimeImmutable($bugun))->modify('+7 days')->format('Y-m-d');
  $ek = [];
  foreach (td_vadeler($pdo) as $v) {
    if ($v['kalan'] <= 0) continue;
    $e = &$ek[$v['tedarikci_id']]; $e ??= ['gecen' => 0, 'hafta' => 0, 'yakin' => null];
    if ($v['vade'] < $bugun) $e['gecen'] += $v['kalan']; elseif ($v['vade'] <= $hafta) $e['hafta'] += $v['kalan'];
    if ($v['vade'] >= $bugun && ($e['yakin'] === null || $v['vade'] < $e['yakin'])) $e['yakin'] = $v['vade'];
    unset($e);
  }
  foreach ($rows as &$r) {
    $r['id'] = (int)$r['id']; $r['aktif'] = (int)$r['aktif']; $r['borc'] = (int)$r['borc']; $r['odeme'] = (int)$r['odeme'];
    $r['bakiye'] = $r['borc'] - $r['odeme'];
    $e = $ek[$r['id']] ?? ['gecen' => 0, 'hafta' => 0, 'yakin' => null];
    // avans (dagitilmamis odeme) varsa vadesi gecen bakiyeyi asamaz
    $r['gecen'] = min($e['gecen'], max(0, $r['bakiye'])); $r['hafta'] = min($e['hafta'], max(0, $r['bakiye'] - $r['gecen'])); $r['yakin_vade'] = $e['yakin'];
  }
  return $rows;
}
function td_ozet(PDO $pdo): array {
  $o = ['toplam' => 0, 'gecen' => 0, 'hafta' => 0, 'gecen_sayi' => 0, 'tedarikci' => 0];
  foreach (td_liste($pdo) as $r) {
    if ($r['bakiye'] > 0) { $o['toplam'] += $r['bakiye']; $o['tedarikci']++; }
    $o['gecen'] += $r['gecen']; $o['hafta'] += $r['hafta']; if ($r['gecen'] > 0) $o['gecen_sayi']++;
  }
  return $o;
}

/** Ekstre: tarih sirali borc (fatura/devir) ve alacak (odeme) hareketleri + yuruyen bakiye. */
function td_ekstre(PDO $pdo, int $id): array {
  $t = td_tedarikci($pdo, $id);
  $st = $pdo->prepare("SELECT 'fatura' AS hareket, id, tur, tarih, fatura_no AS no, aciklama, toplam_kurus AS tutar, olusturma, NULL AS cek_vade FROM tedarikci_faturalar WHERE tedarikci_id = ? AND iptal = 0
    UNION ALL SELECT 'odeme', id, yontem, tarih, '', aciklama, tutar_kurus, olusturma, cek_vade FROM tedarikci_odemeler WHERE tedarikci_id = ? AND iptal = 0
    ORDER BY tarih, olusturma, id");
  $st->execute([$id, $id]);
  $bakiye = 0; $satir = [];
  foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $tut = (int)$r['tutar']; $borc = $r['hareket'] === 'fatura';
    $bakiye += $borc ? $tut : -$tut;
    $satir[] = ['hareket' => $r['hareket'], 'id' => (int)$r['id'], 'tur' => $r['tur'], 'tarih' => $r['tarih'], 'no' => $r['no'], 'aciklama' => (string)$r['aciklama'],
                'borc' => $borc ? $tut : 0, 'alacak' => $borc ? 0 : $tut, 'bakiye' => $bakiye, 'cek_vade' => $r['cek_vade']];
  }
  // fatura bazinda kalan (vadelerden)
  $kalan = []; $vadeler = td_vadeler($pdo, $id);
  foreach ($vadeler as $v) { $kalan[$v['fatura_id']] = ($kalan[$v['fatura_id']] ?? 0) + $v['kalan']; }
  foreach ($satir as &$s) if ($s['hareket'] === 'fatura') $s['kalan'] = $kalan[$s['id']] ?? 0;
  unset($s);
  $ekSay = [];
  foreach ($pdo->query("SELECT tur, ref_id, COUNT(*) n FROM tedarikci_ekler WHERE kaldirildi = 0 GROUP BY tur, ref_id")->fetchAll(PDO::FETCH_ASSOC) as $e) $ekSay[$e['tur'] . $e['ref_id']] = (int)$e['n'];
  foreach ($satir as &$s) $s['ek'] = $ekSay[$s['hareket'] . $s['id']] ?? 0;
  unset($s);
  $liste = array_values(array_filter(td_liste($pdo), static fn($r) => $r['id'] === $id))[0] ?? [];
  return ['tedarikci' => $t, 'hareketler' => $satir, 'bakiye' => $bakiye, 'vadeler' => array_values(array_filter($vadeler, static fn($v) => $v['kalan'] > 0)),
          'gecen' => $liste['gecen'] ?? 0, 'hafta' => $liste['hafta'] ?? 0];
}

/**
 * Odeme takvimi icin salt okunur kalemler (assets/ui/odeme-takvimi.js birlestirir): fatura vadeleri (kalan; kapanmissa odendi)
 * ve verilen ceklerin vadeleri (vadesi gecmis cek odendi sayilir). Alanlar takvimin ky_payment_items bicimine benzer.
 */
function td_takvim(PDO $pdo): array {
  $bugun = td_bugun(); $url = static fn(int $t, string $ek) => ky_app_url('tedarikciler.php?t=' . $t . $ek); $out = [];
  foreach (td_vadeler($pdo) as $v) {
    $kismi = $v['kalan'] > 0 && $v['kalan'] < $v['tutar'];
    $out[] = ['id' => 'tv' . $v['id'], 'ted' => 1, 'kind' => 'tedarikci', 'title' => $v['tedarikci'], 'color' => '#155e75',
      'party' => ($v['tur'] === 'devir' ? 'Devir' : 'Fatura' . ($v['fatura_no'] !== '' ? ' ' . $v['fatura_no'] : '')) . ($kismi ? ' · toplam ' . number_format($v['tutar'] / 100, 2, ',', '.') . ' ₺' : ''),
      'due_date' => $v['vade'], 'amount_kurus' => $v['kalan'] > 0 ? $v['kalan'] : $v['tutar'], 'paid_at' => $v['kalan'] > 0 ? null : $v['vade'],
      'frequency' => 'once', 'notes' => '', 'url' => $url($v['tedarikci_id'], '&f=' . $v['fatura_id'])];
  }
  $st = $pdo->query("SELECT o.id, o.tedarikci_id, o.cek_vade, o.tutar_kurus, t.ad FROM tedarikci_odemeler o JOIN tedarikciler t ON t.id = o.tedarikci_id WHERE o.iptal = 0 AND o.yontem = 'cek' AND o.cek_vade IS NOT NULL");
  foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $o) {
    $out[] = ['id' => 'tc' . $o['id'], 'ted' => 1, 'kind' => 'tedarikci', 'title' => $o['ad'], 'color' => '#475569', 'party' => 'Verilen çek',
      'due_date' => $o['cek_vade'], 'amount_kurus' => (int)$o['tutar_kurus'], 'paid_at' => $o['cek_vade'] < $bugun ? $o['cek_vade'] : null,
      'frequency' => 'once', 'notes' => '', 'url' => $url((int)$o['tedarikci_id'], '&o=' . $o['id'])];
  }
  return $out;
}
/** Kontrol paneli: borc ozeti + acik vade sayilari (vadesi gecen / 7 gun icinde). */
function td_panel(PDO $pdo): array {
  $o = td_ozet($pdo); $bugun = td_bugun(); $hafta = (new DateTimeImmutable($bugun))->modify('+7 days')->format('Y-m-d');
  $o['gec_adet'] = 0; $o['yakin_adet'] = 0; $o['en_yakin'] = null;
  foreach (td_vadeler($pdo) as $v) {
    if ($v['kalan'] <= 0) continue;
    if ($v['vade'] < $bugun) $o['gec_adet']++; elseif ($v['vade'] <= $hafta) $o['yakin_adet']++;
    if ($v['vade'] >= $bugun && ($o['en_yakin'] === null || $v['vade'] < $o['en_yakin'])) $o['en_yakin'] = $v['vade'];
  }
  return $o;
}

/* ---------------- fatura ---------------- */
function td_fatura(PDO $pdo, int $id): array {
  $st = $pdo->prepare('SELECT f.*, t.ad AS tedarikci FROM tedarikci_faturalar f JOIN tedarikciler t ON t.id = f.tedarikci_id WHERE f.id = ?'); $st->execute([$id]);
  $f = $st->fetch(PDO::FETCH_ASSOC); if (!$f) throw new RuntimeException('Fatura bulunamadı.');
  $k = $pdo->prepare('SELECT * FROM tedarikci_fatura_kalemleri WHERE fatura_id = ? ORDER BY sira, id'); $k->execute([$id]);
  $f['kalemler'] = $k->fetchAll(PDO::FETCH_ASSOC);
  $f['vadeler'] = td_vadeler($pdo, null, $id);
  if ((int)$f['iptal'] === 1) { $v = $pdo->prepare('SELECT id, vade, tutar_kurus AS tutar FROM tedarikci_fatura_vadeleri WHERE fatura_id = ? ORDER BY vade'); $v->execute([$id]); $f['vadeler'] = $v->fetchAll(PDO::FETCH_ASSOC); }
  $d = $pdo->prepare('SELECT d.odeme_id, d.tutar_kurus, o.tarih, o.yontem FROM tedarikci_odeme_dagilim d JOIN tedarikci_odemeler o ON o.id = d.odeme_id AND o.iptal = 0 WHERE d.fatura_id = ? ORDER BY o.tarih');
  $d->execute([$id]); $f['odemeler'] = $d->fetchAll(PDO::FETCH_ASSOC);
  $f['odenen'] = array_sum(array_map(static fn($x) => (int)$x['tutar_kurus'], $f['odemeler']));
  $f['ekler'] = td_ekler($pdo, 'fatura', $id);
  return $f;
}

/**
 * Fatura / devir kaydet. $b: id?, tedarikci_id, tur (fatura|devir), tarih, fatura_no, aciklama,
 *   kalemler: [{ad, adet, birim, birim_fiyat, kdv}] (fatura), toplam (devir), vadeler: [{vade, tutar}] (bos = tek vade: vade_tarihi || tarih).
 */
function td_fatura_kaydet(PDO $pdo, array $b, string $kim): int {
  $tedId = (int)($b['tedarikci_id'] ?? 0); td_tedarikci($pdo, $tedId);
  $tur = ($b['tur'] ?? 'fatura') === 'devir' ? 'devir' : 'fatura';
  $tarih = td_tarih($b['tarih'] ?? '', 'Fatura tarihi');
  $no = td_metin($b['fatura_no'] ?? '', 60, 'Fatura no'); $ac = td_metin($b['aciklama'] ?? '', 2000, 'Açıklama');
  $kalemler = []; $ara = 0; $kdv = 0; $dahil = $tur === 'fatura' && !empty($b['kdv_dahil']);
  if ($tur === 'fatura') {
    foreach (array_values((array)($b['kalemler'] ?? [])) as $i => $k) {
      if (!is_array($k)) continue;
      $ad = td_metin($k['ad'] ?? '', 160, 'Kalem adı'); if ($ad === '') continue;
      $sat = ($i + 1) . '. kalem';
      $adet = td_ondalik($k['adet'] ?? 1, "$sat adet", 0.001, 999999);
      $fiyat = td_kurus($k['birim_fiyat'] ?? '', "$sat birim fiyat", true);
      $oran = td_ondalik($k['kdv'] ?? 20, "$sat KDV %", 0, 100, 2);
      if ($dahil) { // girilen fiyat KDV dahil: satir brutu korunur, KDV icinden ayrilir
        $brut = (int)round($adet * $fiyat); $tutar = (int)round($brut * 100 / (100 + $oran)); $kd = $brut - $tutar;
        $bf = (int)round($fiyat * 100 / (100 + $oran));
      } else { $bf = $fiyat; $tutar = (int)round($adet * $bf); $kd = (int)round($tutar * $oran / 100); }
      $kalemler[] = ['ad' => $ad, 'adet' => $adet, 'birim' => td_metin($k['birim'] ?? 'adet', 20, "$sat birim") ?: 'adet', 'bf' => $bf, 'fd' => $dahil ? $fiyat : null, 'oran' => $oran, 'tutar' => $tutar, 'kdv' => $kd];
      $ara += $tutar; $kdv += $kd;
    }
    if (!$kalemler) throw new RuntimeException('En az bir kalem girin.');
    if (count($kalemler) > 200) throw new RuntimeException('En çok 200 kalem.');
    $toplam = $ara + $kdv;
    if ($toplam <= 0) throw new RuntimeException('Fatura toplamı sıfır olamaz.');
  } else {
    $toplam = td_kurus($b['toplam'] ?? '', 'Devir tutarı'); $ara = $toplam;
    if ($no === '') $no = 'Devir';
  }
  // vadeler
  $vadeler = [];
  foreach ((array)($b['vadeler'] ?? []) as $v) {
    if (!is_array($v) || (($v['vade'] ?? '') === '' && ($v['tutar'] ?? '') === '')) continue;
    $vadeler[] = ['vade' => td_tarih($v['vade'] ?? '', 'Vade tarihi'), 'tutar' => td_kurus($v['tutar'] ?? '', 'Vade tutarı')];
  }
  if (!$vadeler) $vadeler = [['vade' => td_tarih(($b['vade_tarihi'] ?? '') ?: $tarih, 'Vade tarihi'), 'tutar' => $toplam]];
  if (count($vadeler) > 60) throw new RuntimeException('En çok 60 vade.');
  $vt = array_sum(array_column($vadeler, 'tutar'));
  if ($vt !== $toplam) throw new RuntimeException('Vade tutarlarının toplamı (' . number_format($vt / 100, 2, ',', '.') . ') fatura toplamına (' . number_format($toplam / 100, 2, ',', '.') . ') eşit olmalı.');
  foreach ($vadeler as $v) if ($v['vade'] < $tarih) throw new RuntimeException('Vade tarihi fatura tarihinden önce olamaz.');

  $id = (int)($b['id'] ?? 0);
  $pdo->beginTransaction();
  try {
    if ($id > 0) {
      $st = $pdo->prepare('SELECT * FROM tedarikci_faturalar WHERE id = ? FOR UPDATE'); $st->execute([$id]); $eski = $st->fetch(PDO::FETCH_ASSOC);
      if (!$eski) throw new RuntimeException('Fatura bulunamadı.');
      if ((int)$eski['iptal']) throw new RuntimeException('İptal edilmiş fatura düzenlenemez.');
      if ((int)$eski['tedarikci_id'] !== $tedId) throw new RuntimeException('Faturanın tedarikçisi değiştirilemez.');
      $od = td_fatura_odenen($pdo, $id);
      if ($od > $toplam) throw new RuntimeException('Bu faturaya ' . number_format($od / 100, 2, ',', '.') . ' TL ödeme sayılmış; toplam bunun altına inemez.');
      $pdo->prepare('UPDATE tedarikci_faturalar SET tur=?, tarih=?, fatura_no=?, ara_toplam_kurus=?, kdv_kurus=?, toplam_kurus=?, kdv_dahil=?, aciklama=? WHERE id=?')
          ->execute([$tur, $tarih, $no, $ara, $kdv, $toplam, $dahil ? 1 : 0, $ac, $id]);
      $pdo->prepare('DELETE FROM tedarikci_fatura_kalemleri WHERE fatura_id = ?')->execute([$id]);
      $pdo->prepare('DELETE FROM tedarikci_fatura_vadeleri WHERE fatura_id = ?')->execute([$id]);
    } else {
      if ($no !== '' && $tur === 'fatura') {
        $st = $pdo->prepare("SELECT id FROM tedarikci_faturalar WHERE tedarikci_id = ? AND fatura_no = ? AND iptal = 0 AND tur = 'fatura'"); $st->execute([$tedId, $no]);
        if ($st->fetchColumn() && empty($b['ayni_no_tamam'])) throw new RuntimeException('Bu tedarikçide aynı numaralı bir fatura zaten var.');
      }
      $pdo->prepare('INSERT INTO tedarikci_faturalar (tedarikci_id, tur, tarih, fatura_no, ara_toplam_kurus, kdv_kurus, toplam_kurus, kdv_dahil, aciklama, olusturan) VALUES (?,?,?,?,?,?,?,?,?,?)')
          ->execute([$tedId, $tur, $tarih, $no, $ara, $kdv, $toplam, $dahil ? 1 : 0, $ac, mb_substr($kim, 0, 50)]);
      $id = (int)$pdo->lastInsertId();
    }
    $iv = $pdo->prepare('INSERT INTO tedarikci_fatura_vadeleri (fatura_id, vade, tutar_kurus) VALUES (?,?,?)');
    foreach ($vadeler as $v) $iv->execute([$id, $v['vade'], $v['tutar']]);
    $ik = $pdo->prepare('INSERT INTO tedarikci_fatura_kalemleri (fatura_id, sira, malzeme_id, ad, adet, birim, birim_fiyat_kurus, fiyat_dahil_kurus, kdv_orani, tutar_kurus, kdv_kurus) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    foreach ($kalemler as $i => $k) {
      $mid = td_malzeme_isle($pdo, $k, $tedId, $tarih);
      $ik->execute([$id, $i, $mid, $k['ad'], $k['adet'], $k['birim'], $k['bf'], $k['fd'], $k['oran'], $k['tutar'], $k['kdv']]);
    }
    $pdo->commit();
  } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
  return $id;
}
/** Malzeme listesi + son alis fiyati hafizasi (ada gore, buyuk/kucuk harf duyarsiz). */
function td_malzeme_isle(PDO $pdo, array $k, int $tedId, string $tarih): int {
  $st = $pdo->prepare('SELECT id, son_alis_tarihi FROM malzemeler WHERE ad = ?'); $st->execute([$k['ad']]); $m = $st->fetch(PDO::FETCH_ASSOC);
  if (!$m) {
    $pdo->prepare('INSERT INTO malzemeler (ad, birim, kdv_orani, son_fiyat_kurus, son_tedarikci_id, son_alis_tarihi) VALUES (?,?,?,?,?,?)')
        ->execute([$k['ad'], $k['birim'], $k['oran'], $k['bf'], $tedId, $tarih]);
    return (int)$pdo->lastInsertId();
  }
  if ($m['son_alis_tarihi'] === null || $tarih >= $m['son_alis_tarihi'])
    $pdo->prepare('UPDATE malzemeler SET son_fiyat_kurus=?, son_tedarikci_id=?, son_alis_tarihi=?, birim=?, kdv_orani=? WHERE id=?')
        ->execute([$k['bf'], $tedId, $tarih, $k['birim'], $k['oran'], $m['id']]);
  return (int)$m['id'];
}
function td_malzeme_ara(PDO $pdo, string $q, int $limit = 12): array {
  $q = mb_substr(trim($q), 0, 60);
  $st = $pdo->prepare("SELECT m.id, m.ad, m.birim, m.kdv_orani, m.son_fiyat_kurus, m.son_alis_tarihi, t.ad AS son_tedarikci
    FROM malzemeler m LEFT JOIN tedarikciler t ON t.id = m.son_tedarikci_id WHERE m.aktif = 1 AND m.ad LIKE ? ORDER BY (m.ad LIKE ?) DESC, m.son_alis_tarihi DESC, m.ad LIMIT " . (int)$limit);
  $esc = addcslashes($q, '%_\\');
  $st->execute(['%' . $esc . '%', $esc . '%']);
  return $st->fetchAll(PDO::FETCH_ASSOC);
}
function td_fatura_iptal(PDO $pdo, int $id, bool $geri = false): void {
  $f = td_fatura($pdo, $id);
  $pdo->beginTransaction();
  try {
    if (!$geri) $pdo->prepare('DELETE FROM tedarikci_odeme_dagilim WHERE fatura_id = ?')->execute([$id]); // odemeler avansa doner
    $pdo->prepare('UPDATE tedarikci_faturalar SET iptal = ? WHERE id = ?')->execute([$geri ? 0 : 1, $id]);
    $pdo->commit();
  } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
}

/* ---------------- odeme ---------------- */
function td_odeme(PDO $pdo, int $id): array {
  $st = $pdo->prepare('SELECT o.*, t.ad AS tedarikci FROM tedarikci_odemeler o JOIN tedarikciler t ON t.id = o.tedarikci_id WHERE o.id = ?'); $st->execute([$id]);
  $o = $st->fetch(PDO::FETCH_ASSOC); if (!$o) throw new RuntimeException('Ödeme bulunamadı.');
  $d = $pdo->prepare('SELECT d.fatura_id, d.tutar_kurus, f.fatura_no, f.tarih, f.tur FROM tedarikci_odeme_dagilim d JOIN tedarikci_faturalar f ON f.id = d.fatura_id WHERE d.odeme_id = ? ORDER BY f.tarih');
  $d->execute([$id]); $o['dagilim'] = $d->fetchAll(PDO::FETCH_ASSOC);
  $o['ekler'] = td_ekler($pdo, 'odeme', $id);
  return $o;
}
/** Acik faturalar (kalan > 0), en eski vadeye gore. $haricOdeme: duzenlenen odemenin payi acik sayilir. */
function td_acik_faturalar(PDO $pdo, int $tedId, int $haricOdeme = 0): array {
  $st = $pdo->prepare("SELECT f.id, f.tur, f.tarih, f.fatura_no, f.toplam_kurus, (SELECT MIN(vade) FROM tedarikci_fatura_vadeleri v WHERE v.fatura_id = f.id) AS ilk_vade
    FROM tedarikci_faturalar f WHERE f.tedarikci_id = ? AND f.iptal = 0 ORDER BY ilk_vade, f.tarih, f.id");
  $st->execute([$tedId]); $out = [];
  foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $f) {
    $kalan = (int)$f['toplam_kurus'] - td_fatura_odenen($pdo, (int)$f['id'], $haricOdeme);
    if ($kalan > 0) { $f['kalan'] = $kalan; $f['id'] = (int)$f['id']; $out[] = $f; }
  }
  return $out;
}
/**
 * $b: id?, tedarikci_id, tarih, tutar, yontem, cek_vade, aciklama, dagilim: 'oto' | [{fatura_id, tutar}]
 * oto: en eski vadeli acik faturadan baslayarak doldurur; artan kisim avans (dagitilmamis) kalir.
 */
function td_odeme_kaydet(PDO $pdo, array $b, string $kim): int {
  $tedId = (int)($b['tedarikci_id'] ?? 0); td_tedarikci($pdo, $tedId);
  $tarih = td_tarih($b['tarih'] ?? '', 'Ödeme tarihi'); $tutar = td_kurus($b['tutar'] ?? '', 'Ödeme tutarı');
  $yontem = (string)($b['yontem'] ?? ''); if (!isset(TD_YONTEMLER[$yontem])) throw new RuntimeException('Ödeme yöntemi seçin.');
  $cek = null; if ($yontem === 'cek') $cek = td_tarih($b['cek_vade'] ?? '', 'Çek vadesi');
  $ac = td_metin($b['aciklama'] ?? '', 2000, 'Açıklama');
  $id = (int)($b['id'] ?? 0);
  $pdo->beginTransaction();
  try {
    if ($id > 0) {
      $st = $pdo->prepare('SELECT * FROM tedarikci_odemeler WHERE id = ? FOR UPDATE'); $st->execute([$id]); $o = $st->fetch(PDO::FETCH_ASSOC);
      if (!$o) throw new RuntimeException('Ödeme bulunamadı.');
      if ((int)$o['iptal']) throw new RuntimeException('İptal edilmiş ödeme düzenlenemez.');
      if ((int)$o['tedarikci_id'] !== $tedId) throw new RuntimeException('Ödemenin tedarikçisi değiştirilemez.');
    }
    $acik = []; foreach (td_acik_faturalar($pdo, $tedId, $id) as $f) $acik[$f['id']] = $f;
    $dag = [];
    if (($b['dagilim'] ?? 'oto') === 'oto') {
      $kal = $tutar;
      foreach ($acik as $f) { if ($kal <= 0) break; $p = min($kal, $f['kalan']); $dag[$f['id']] = $p; $kal -= $p; }
    } else {
      foreach ((array)$b['dagilim'] as $d) {
        if (!is_array($d)) continue; $fid = (int)($d['fatura_id'] ?? 0);
        if (($d['tutar'] ?? '') === '' || $d['tutar'] === 0 || $d['tutar'] === '0') continue;
        if (!isset($acik[$fid])) throw new RuntimeException('Seçilen fatura bu tedarikçinin açık faturası değil.');
        $p = td_kurus($d['tutar'], 'Faturaya sayılan tutar');
        if ($p > $acik[$fid]['kalan']) throw new RuntimeException(($acik[$fid]['fatura_no'] ?: 'Fatura') . ' için en çok ' . number_format($acik[$fid]['kalan'] / 100, 2, ',', '.') . ' TL sayılabilir.');
        $dag[$fid] = ($dag[$fid] ?? 0) + $p;
      }
      if (array_sum($dag) > $tutar) throw new RuntimeException('Faturalara sayılan toplam ödeme tutarını aşıyor.');
    }
    if ($id > 0) {
      $pdo->prepare('UPDATE tedarikci_odemeler SET tarih=?, tutar_kurus=?, yontem=?, cek_vade=?, aciklama=? WHERE id=?')->execute([$tarih, $tutar, $yontem, $cek, $ac, $id]);
      $pdo->prepare('DELETE FROM tedarikci_odeme_dagilim WHERE odeme_id = ?')->execute([$id]);
    } else {
      $pdo->prepare('INSERT INTO tedarikci_odemeler (tedarikci_id, tarih, tutar_kurus, yontem, cek_vade, aciklama, olusturan) VALUES (?,?,?,?,?,?,?)')
          ->execute([$tedId, $tarih, $tutar, $yontem, $cek, $ac, mb_substr($kim, 0, 50)]);
      $id = (int)$pdo->lastInsertId();
    }
    $ins = $pdo->prepare('INSERT INTO tedarikci_odeme_dagilim (odeme_id, fatura_id, tutar_kurus) VALUES (?,?,?)');
    foreach ($dag as $fid => $p) if ($p > 0) $ins->execute([$id, $fid, $p]);
    $pdo->commit();
  } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
  return $id;
}
function td_odeme_iptal(PDO $pdo, int $id, bool $geri = false): void {
  $o = td_odeme($pdo, $id);
  if ($geri) {
    // geri alirken dagilim hala gecerli mi (faturalar baska odemeyle kapanmis olabilir)
    foreach ($o['dagilim'] as $d) {
      $st = $pdo->prepare('SELECT toplam_kurus, iptal FROM tedarikci_faturalar WHERE id = ?'); $st->execute([$d['fatura_id']]); $f = $st->fetch(PDO::FETCH_ASSOC);
      if (!$f || (int)$f['iptal'] || td_fatura_odenen($pdo, (int)$d['fatura_id'], $id) + (int)$d['tutar_kurus'] > (int)$f['toplam_kurus']) {
        $pdo->prepare('DELETE FROM tedarikci_odeme_dagilim WHERE odeme_id = ? AND fatura_id = ?')->execute([$id, $d['fatura_id']]);
      }
    }
  }
  $pdo->prepare('UPDATE tedarikci_odemeler SET iptal = ? WHERE id = ?')->execute([$geri ? 0 : 1, $id]);
}

/* ---------------- ekler (storage/tedarikci, web'e kapali) ---------------- */
function td_dizin(): string {
  $d = dirname(__DIR__) . '/storage/tedarikci';
  if (!is_dir($d) && !@mkdir($d, 0770, true)) throw new RuntimeException('Ek klasörü açılamadı.');
  $kok = dirname(__DIR__) . '/storage/.htaccess';
  if (!is_file($kok)) @file_put_contents($kok, "Require all denied\n");
  if (!is_file("$d/.htaccess")) @file_put_contents("$d/.htaccess", "Require all denied\n");
  return $d;
}
function td_ekler(PDO $pdo, string $tur, int $ref): array {
  $st = $pdo->prepare('SELECT id, ad, mime, boyut, olusturma FROM tedarikci_ekler WHERE tur = ? AND ref_id = ? AND kaldirildi = 0 ORDER BY id'); $st->execute([$tur, $ref]);
  return $st->fetchAll(PDO::FETCH_ASSOC);
}
/** Yuklenen dosyayi kaydetmeden denetler; MIME doner. (Odeme uyarisi: odeme kaydindan ONCE cagrilir.) */
function td_ek_kontrol(array $dosya): string {
  if (($dosya['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($dosya['tmp_name'] ?? '')) throw new RuntimeException('Dosya yüklenemedi.');
  if ((int)$dosya['size'] > TD_EK_BOYUT) throw new RuntimeException('Dosya en çok 10 MB olabilir.');
  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($dosya['tmp_name']);
  if (!isset(TD_EK_MIME[$mime])) throw new RuntimeException('Yalnız PDF, JPG, PNG ya da WEBP eklenebilir.');
  return $mime;
}
/** tur: fatura | odeme (tedarikci) | plan (Odeme Takvimi kalemi) | taksit (Atolye taksiti) — son ikisi odeme uyarisindan dekont; ref'i cagiran dogrular. */
function td_ek_yukle(PDO $pdo, string $tur, int $ref, array $dosya, string $kim): int {
  if (!in_array($tur, ['fatura', 'odeme', 'plan', 'taksit'], true)) throw new RuntimeException('Ek türü geçersiz.');
  if ($tur === 'fatura') td_fatura($pdo, $ref); elseif ($tur === 'odeme') td_odeme($pdo, $ref);
  $mime = td_ek_kontrol($dosya);
  $ad = bin2hex(random_bytes(8)) . '.' . TD_EK_MIME[$mime];
  if (!move_uploaded_file($dosya['tmp_name'], td_dizin() . '/' . $ad)) throw new RuntimeException('Dosya kaydedilemedi.');
  $orj = mb_substr(preg_replace('/[^\p{L}\p{N} ._()-]/u', '_', (string)($dosya['name'] ?? 'ek')), 0, 160);
  $pdo->prepare('INSERT INTO tedarikci_ekler (tur, ref_id, dosya, ad, mime, boyut, olusturan) VALUES (?,?,?,?,?,?,?)')
      ->execute([$tur, $ref, $ad, $orj, $mime, (int)$dosya['size'], mb_substr($kim, 0, 50)]);
  return (int)$pdo->lastInsertId();
}
/** Ek dosyasi (yol, mime, ad) ya da null. */
function td_ek_dosya(PDO $pdo, int $id): ?array {
  $st = $pdo->prepare('SELECT * FROM tedarikci_ekler WHERE id = ? AND kaldirildi = 0'); $st->execute([$id]); $e = $st->fetch(PDO::FETCH_ASSOC);
  if (!$e || !preg_match('/^[a-f0-9]{16}\.(pdf|jpg|png|webp)$/', $e['dosya'])) return null;
  $p = dirname(__DIR__) . '/storage/tedarikci/' . $e['dosya'];
  return is_file($p) ? ['yol' => $p, 'mime' => $e['mime'], 'ad' => $e['ad']] : null;
}
/** Eki listeden kaldirir; dosya silinmez (storage/tedarikci'de kalir). */
function td_ek_kaldir(PDO $pdo, int $id): void {
  $pdo->prepare('UPDATE tedarikci_ekler SET kaldirildi = 1 WHERE id = ?')->execute([$id]);
}
