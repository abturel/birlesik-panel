<?php
/**
 * Odeme uyarisi + zorunlu islem (Ahmet, 18.12.2026). YALNIZ yonetici; personel/monitor ekranlarina hic girmez.
 *  Kaynaklar (tek liste): tv tedarikci fatura vadesi · tc verilen cek · kp Odeme Takvimi kalemi · ta Atolye taksiti (musteri tahsilati).
 *  Ust bar (tum kabuk sayfalari): vadesi gecen (kirmizi) / bugun (turuncu); tiklayinca liste.
 *  Odeme kontrolu penceresi: girişte, gunun ilk acilisinda ve N saatte bir acilir; ZORLAMAZ (Ahmet 19.12.2026): her zaman kapatilabilir,
 *  kapatilinca N saat sonra yeniden hatirlatir. Ayarlar'dan tamamen kapatilabilir (ou_kontrol).
 *  Tedarikci fatura vadeleri yalniz "Vadeli takip" isaretli tedarikcilerde pencereye/ust bara girer (td_vadeli_idleri; cari/haftalik calisilanlar sorulmaz).
 *  Ertele: gercek vade degisir (yarin ya da sonrasi; ust sinir yok, sebep istege bagli); gecmis odeme_islemleri'nde (migration 021).
 */
require_once __DIR__ . '/tedarikci.php';
require_once __DIR__ . '/ikas.php'; // ikas_ayar (kurallar)

// Kurallar Ayarlar > Odemeler & Tedarikciler'den degisir (ikas_ayar ou_*); sabitler varsayilandir.
const OU_TEKRAR_SAAT = 3;         // pencere en gec kac saatte bir yeniden
const OU_ERTELE_UYARI = 2;        // bundan fazla ertelenen odemede uyari
const OU_AYAR_SINIR = ['tekrar_saat' => [1, 24, OU_TEKRAR_SAAT], 'ertele_uyari' => [1, 10, OU_ERTELE_UYARI]];
function ou_ayar(string $k): int {
  [$en, $ek, $v] = OU_AYAR_SINIR[$k]; $x = ikas_ayar('ou_' . $k);
  return $x === null || $x === '' ? $v : max($en, min($ek, (int)$x));
}
/** Odeme kontrolu penceresi acik mi (Ayarlar > Odemeler & Tedarikciler; varsayilan acik). Kapaliyken ust bar ve liste calisir, pencere kendiliginden acilmaz. */
function ou_kontrol_acik(): bool { return ikas_ayar('ou_kontrol', '1') !== '0'; }
function ou_tekrar_saat(): int { return ou_ayar('tekrar_saat'); }
function ou_ertele_uyari(): int { return ou_ayar('ertele_uyari'); }
const OU_TUR = ['tv' => 'Tedarikçi', 'tc' => 'Çek', 'kp' => 'Ödeme planı', 'ta' => 'Atölye taksiti'];
const OU_PLAN_TUR = ['card' => 'Kart', 'loan' => 'Kredi', 'supplier' => 'Firma', 'other' => 'Ödeme'];

function ou_gun(string $bugun, string $v): int { return (int)(new DateTimeImmutable($bugun))->diff(new DateTimeImmutable($v))->format('%r%a'); }

/**
 * Acik kalemler (vade <= bugun + $ileri). Her kalem:
 *  anahtar (kaynak+id), kaynak, ref_id, tur, ad, aciklama, vade, gun, tutar (kurus|null), birim ('TL'|'USD'..), gelir (tahsilat mi),
 *  kismi (kismi odeme yapilabilir mi), erteleme (sayi), url
 */
function ou_kalemler(PDO $pdo, string $bugun, int $ileri = 0): array {
  $son = (new DateTimeImmutable($bugun))->modify("+$ileri days")->format('Y-m-d'); $k = [];
  $ekle = static function (array $x) use (&$k, $bugun) { $x['gun'] = ou_gun($bugun, $x['vade']); $x['anahtar'] = $x['kaynak'] . $x['ref_id']; $k[] = $x; };
  try {
    $vadeli = td_vadeli_idleri();
    foreach (td_vadeler($pdo) as $v) if ($v['kalan'] > 0 && $v['vade'] <= $son)
      $ekle(['kaynak' => 'tv', 'ref_id' => $v['id'], 'tur' => 'Tedarikçi', 'ad' => $v['tedarikci'], 'aciklama' => $v['tur'] === 'devir' ? 'devir' : 'fatura' . ($v['fatura_no'] !== '' ? ' ' . $v['fatura_no'] : ''),
             'vade' => $v['vade'], 'tutar' => $v['kalan'], 'birim' => 'TL', 'gelir' => false, 'kismi' => true, 'fatura_id' => $v['fatura_id'], 'tedarikci_id' => $v['tedarikci_id'],
             'cari' => !in_array((int)$v['tedarikci_id'], $vadeli, true), // cari/haftalik: pencere ve ust bar sormaz, listede gorunur
             'url' => ky_app_url('tedarikciler.php?t=' . $v['tedarikci_id'] . '&f=' . $v['fatura_id'])]);
    $st = $pdo->prepare("SELECT o.id, o.cek_vade, o.tutar_kurus, o.tedarikci_id, t.ad FROM tedarikci_odemeler o JOIN tedarikciler t ON t.id = o.tedarikci_id
      WHERE o.iptal = 0 AND o.yontem = 'cek' AND o.cek_vade <= ? AND NOT EXISTS (SELECT 1 FROM odeme_islemleri i WHERE i.kaynak = 'tc' AND i.ref_id = o.id AND i.islem = 'odendi')");
    $st->execute([$son]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $o)
      $ekle(['kaynak' => 'tc', 'ref_id' => (int)$o['id'], 'tur' => 'Çek', 'ad' => $o['ad'], 'aciklama' => 'verilen çek · hesapta karşılığı olmalı', 'vade' => $o['cek_vade'],
             'tutar' => (int)$o['tutar_kurus'], 'birim' => 'TL', 'gelir' => false, 'kismi' => false, 'url' => ky_app_url('tedarikciler.php?t=' . $o['tedarikci_id'] . '&o=' . $o['id'])]);
  } catch (Throwable $e) { error_log('odeme uyari tedarikci: ' . $e->getMessage()); }
  try {
    $st = $pdo->prepare("SELECT i.id, i.due_date, i.amount_kurus, p.title, p.party, p.kind FROM ky_payment_items i JOIN ky_payment_plans p ON p.id = i.plan_id
      WHERE i.paid_at IS NULL AND p.active = 1 AND i.due_date <= ?");
    $st->execute([$son]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $p)
      $ekle(['kaynak' => 'kp', 'ref_id' => (int)$p['id'], 'tur' => OU_PLAN_TUR[$p['kind']] ?? 'Ödeme', 'ad' => $p['title'], 'aciklama' => $p['party'] !== $p['title'] ? (string)$p['party'] : '',
             'vade' => $p['due_date'], 'tutar' => $p['amount_kurus'] === null ? null : (int)$p['amount_kurus'], 'birim' => 'TL', 'gelir' => false, 'kismi' => $p['amount_kurus'] !== null,
             'url' => ky_app_url('odeme-takvimi.php')]);
  } catch (Throwable $e) { error_log('odeme uyari takvim: ' . $e->getMessage()); }
  try {
    $st = $pdo->prepare("SELECT t.id, t.plan_id, t.taksit_no, t.vade_tarihi, t.tutar, p.musteri_adi, p.taksit_sayisi, p.para_birimi FROM odeme_taksitleri t JOIN odeme_planlari p ON p.id = t.plan_id
      WHERE t.durum <> 'odendi' AND t.vade_tarihi <= ?");
    $st->execute([$son]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $t)
      $ekle(['kaynak' => 'ta', 'ref_id' => (int)$t['id'], 'tur' => 'Atölye taksiti', 'ad' => $t['musteri_adi'], 'aciklama' => 'tahsilat · ' . $t['taksit_no'] . '/' . $t['taksit_sayisi'] . '. taksit',
             'vade' => $t['vade_tarihi'], 'tutar' => (int)round((float)$t['tutar'] * 100), 'birim' => strtoupper((string)($t['para_birimi'] ?: 'TL')) === 'TRY' ? 'TL' : strtoupper((string)($t['para_birimi'] ?: 'TL')),
             'gelir' => true, 'kismi' => true, 'plan_id' => (int)$t['plan_id'], 'url' => ky_app_url('taksitler.php')]);
  } catch (Throwable $e) { error_log('odeme uyari taksit: ' . $e->getMessage()); }
  if ($k) { // erteleme sayilari
    try {
      $say = [];
      foreach ($pdo->query("SELECT CONCAT(kaynak, ref_id) a, COUNT(*) n FROM odeme_islemleri WHERE islem = 'ertele' GROUP BY kaynak, ref_id") as $r) $say[$r['a']] = (int)$r['n'];
      foreach ($k as &$x) $x['erteleme'] = $say[$x['anahtar']] ?? 0;
      unset($x);
    } catch (Throwable $e) { foreach ($k as &$x) $x['erteleme'] = 0; unset($x); }
  }
  usort($k, static fn($a, $b) => [$a['vade'], $a['gelir'], $a['ad']] <=> [$b['vade'], $b['gelir'], $b['ad']]);
  return $k;
}

/** Bar ozeti: odeme (gider) ve tahsilat ayri; toplam yalniz TL gider. */
function ou_ozet(array $k): array {
  $o = ['gec' => 0, 'gec_tl' => 0, 'bugun' => 0, 'bugun_tl' => 0, 'tahsil_gec' => 0, 'tahsil_bugun' => 0, 'sayi' => 0];
  foreach ($k as $x) {
    if ($x['gun'] > 0 || !empty($x['cari'])) continue; $o['sayi']++;
    if ($x['gelir']) { $o[$x['gun'] < 0 ? 'tahsil_gec' : 'tahsil_bugun']++; continue; }
    $a = $x['gun'] < 0 ? 'gec' : 'bugun'; $o[$a]++; if ($x['birim'] === 'TL') $o[$a . '_tl'] += (int)$x['tutar'];
  }
  return $o;
}
function ou_tl(int $k): string { return number_format($k / 100, $k % 100 ? 2 : 0, ',', '.') . ' TL'; }
function ou_bar_metni(array $o): string {
  $p = [];
  if ($o['gec']) $p[] = $o['gec'] . ' ödeme vadesi geçti · ' . ou_tl($o['gec_tl']);
  if ($o['bugun']) $p[] = $o['bugun'] . ' ödeme bugün' . ($o['bugun_tl'] ? ' · ' . ou_tl($o['bugun_tl']) : '');
  if ($o['tahsil_gec']) $p[] = $o['tahsil_gec'] . ' tahsilat gecikti';
  if ($o['tahsil_bugun']) $p[] = $o['tahsil_bugun'] . ' tahsilat bugün';
  return implode(' · ', $p);
}

/* ---------------- zorunlu tur (oturum) ---------------- */
/** Bu turda islenmesi gereken kalemler (vadesi gelen/gecen; bu turda secim yapilanlar haric). */
function ou_tur_kalemleri(array $k): array {
  $isl = $_SESSION['ou']['islenen'] ?? [];
  return array_values(array_filter($k, static fn($x) => $x['gun'] <= 0 && empty($x['cari']) && !in_array($x['anahtar'], $isl, true)));
}
/** Zorunlu pencere simdi acilmali mi: giriste (son yok), gunun ilk acilisi, ou_tekrar_saat() gectiyse — ya da yarim kalan tur. */
function ou_zorunlu_mu(array $k): bool {
  if (!ky_is_admin() || !ou_kontrol_acik() || !ou_tur_kalemleri($k)) return false;
  $s = $_SESSION['ou'] ?? [];
  if (!empty($s['islenen'])) return true; // yarim kalan tur
  $son = (int)($s['son'] ?? 0); if (!$son) return true;
  $tz = new DateTimeZone('Europe/Istanbul');
  return (new DateTimeImmutable('@' . $son))->setTimezone($tz)->format('Y-m-d') !== td_bugun() || time() - $son >= ou_tekrar_saat() * 3600;
}
/** Pencere kapatildi: tur biter, ou_tekrar_saat() sonra yeniden hatirlatir. */
function ou_tur_kapat(): void { $_SESSION['ou'] = ['son' => time(), 'islenen' => []]; }
function ou_tur_isle(string $anahtar, array $k): void {
  $_SESSION['ou']['islenen'] = array_values(array_unique(array_merge($_SESSION['ou']['islenen'] ?? [], [$anahtar])));
  if (!ou_tur_kalemleri($k)) $_SESSION['ou'] = ['son' => time(), 'islenen' => []];
}

/* ---------------- islemler ---------------- */
function ou_bul(PDO $pdo, string $anahtar): array {
  foreach (ou_kalemler($pdo, td_bugun(), 3650) as $x) if ($x['anahtar'] === $anahtar) return $x;
  throw new RuntimeException('Bu ödeme artık açık değil (başka biri işlemiş olabilir). Liste yenilendi.');
}
function ou_kayit(PDO $pdo, array $x, string $islem, array $d, string $kim): int {
  $pdo->prepare('INSERT INTO odeme_islemleri (kaynak, ref_id, islem, baslik, tutar_kurus, eski_tarih, yeni_tarih, sebep, odeme_id, ek_id, olusturan) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
    ->execute([$x['kaynak'], $x['ref_id'], $islem, mb_substr($x['ad'] . ($x['aciklama'] !== '' ? ' · ' . $x['aciklama'] : ''), 0, 200), $d['tutar'] ?? null, $d['eski'] ?? null, $d['yeni'] ?? null,
               mb_substr((string)($d['sebep'] ?? ''), 0, 500), $d['odeme_id'] ?? null, $d['ek_id'] ?? null, mb_substr($kim, 0, 50)]);
  return (int)$pdo->lastInsertId();
}
/**
 * Odendi / Kismi. $b: anahtar, tutar (kismi ya da tutarsiz plan kaleminde), tarih, yontem + cek_vade (tedarikci), aciklama. $dosya: dekont (istege bagli).
 * Donus: odeme_islemleri id.
 */
function ou_odendi(PDO $pdo, array $b, ?array $dosya, string $kim, bool $kismi): int {
  $x = ou_bul($pdo, (string)($b['anahtar'] ?? ''));
  $tarih = td_tarih($b['tarih'] ?? td_bugun(), 'Ödeme tarihi');
  if ($tarih > td_bugun()) throw new RuntimeException('Ödeme tarihi ileri bir gün olamaz.');
  $ac = td_metin($b['aciklama'] ?? '', 500, 'Açıklama');
  if ($kismi && !$x['kismi']) throw new RuntimeException('Bu ödemede kısmi ödeme girilemez.');
  $tutar = $x['tutar'];
  if ($kismi || $tutar === null) {
    $tutar = td_kurus($b['tutar'] ?? '', 'Ödenen tutar');
    if ($tutar <= 0) throw new RuntimeException('Ödenen tutarı girin.');
    if ($kismi && $tutar >= (int)$x['tutar']) throw new RuntimeException('Kısmi tutar kalan tutardan (' . ou_tl((int)$x['tutar']) . ') az olmalı; tamamı ödendiyse "Ödendi"yi seçin.');
  }
  $dekontVar = $dosya && ($dosya['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
  if ($dekontVar) td_ek_kontrol($dosya); // kotu dosyada odeme hic kaydedilmesin
  $odemeId = null; $ekId = null;
  switch ($x['kaynak']) {
    case 'tv':
      $odemeId = td_odeme_kaydet($pdo, ['tedarikci_id' => $x['tedarikci_id'], 'tarih' => $tarih, 'tutar' => $tutar / 100, 'yontem' => $b['yontem'] ?? '', 'cek_vade' => $b['cek_vade'] ?? '',
        'aciklama' => $ac !== '' ? $ac : ($kismi ? 'Kısmi ödeme (vade uyarısından)' : 'Vade uyarısından'), 'dagilim' => [['fatura_id' => $x['fatura_id'], 'tutar' => $tutar / 100]]], $kim);
      if ($dekontVar) $ekId = td_ek_yukle($pdo, 'odeme', $odemeId, $dosya, $kim);
      break;
    case 'tc':
      if ($dekontVar) $ekId = td_ek_yukle($pdo, 'odeme', $x['ref_id'], $dosya, $kim);
      $odemeId = $x['ref_id'];
      break;
    case 'kp':
      $pdo->beginTransaction();
      try {
        $st = $pdo->prepare('SELECT amount_kurus, paid_at FROM ky_payment_items WHERE id = ? FOR UPDATE'); $st->execute([$x['ref_id']]); $r = $st->fetch(PDO::FETCH_ASSOC);
        if (!$r || $r['paid_at']) throw new RuntimeException('Bu ödeme zaten ödendi işaretlenmiş.');
        if ($kismi) $pdo->prepare('UPDATE ky_payment_items SET amount_kurus = ? WHERE id = ?')->execute([(int)$r['amount_kurus'] - $tutar, $x['ref_id']]);
        else $pdo->prepare('UPDATE ky_payment_items SET paid_at = ?, amount_kurus = COALESCE(amount_kurus, ?) WHERE id = ?')->execute([gmdate('Y-m-d H:i:s'), $tutar, $x['ref_id']]);
        $pdo->commit();
      } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
      if ($dekontVar) $ekId = td_ek_yukle($pdo, 'plan', $x['ref_id'], $dosya, $kim);
      break;
    case 'ta':
      $pdo->beginTransaction();
      try {
        $st = $pdo->prepare('SELECT * FROM odeme_taksitleri WHERE id = ? FOR UPDATE'); $st->execute([$x['ref_id']]); $r = $st->fetch(PDO::FETCH_ASSOC);
        if (!$r || $r['durum'] === 'odendi') throw new RuntimeException('Bu taksit zaten ödendi işaretlenmiş.');
        $not = trim((string)$r['not_alani']); $ek = ($kismi ? 'Kısmi tahsilat ' : 'Tahsil edildi ') . date('d.m.Y', strtotime($tarih)) . ($ac !== '' ? ': ' . $ac : '');
        if ($kismi) { // taksit ikiye bolunur: odenen kisim kapanir, kalan ayni vadeyle acik kalir (plan toplami degismez)
          $kalan = (int)$x['tutar'] - $tutar;
          $pdo->prepare("UPDATE odeme_taksitleri SET tutar = ?, durum = 'odendi', odeme_tarihi = ?, not_alani = ? WHERE id = ?")->execute([$tutar / 100, $tarih . ' 12:00:00', trim($not . "\n" . $ek), $x['ref_id']]);
          $pdo->prepare('INSERT INTO odeme_taksitleri (plan_id, taksit_no, vade_tarihi, tutar, durum, not_alani) VALUES (?,?,?,?,?,?)')
            ->execute([$r['plan_id'], $r['taksit_no'], $r['vade_tarihi'], $kalan / 100, $r['vade_tarihi'] < td_bugun() ? 'gecikmis' : 'bekliyor', 'Kalan (kısmi tahsilattan sonra)']);
        } else {
          $pdo->prepare("UPDATE odeme_taksitleri SET durum = 'odendi', odeme_tarihi = ?, not_alani = ? WHERE id = ?")->execute([$tarih . ' 12:00:00', trim($not . "\n" . $ek), $x['ref_id']]);
        }
        $pdo->commit();
      } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
      if ($dekontVar) $ekId = td_ek_yukle($pdo, 'taksit', $x['ref_id'], $dosya, $kim);
      break;
  }
  return ou_kayit($pdo, $x, $kismi ? 'kismi' : 'odendi', ['tutar' => $tutar, 'sebep' => $ac, 'odeme_id' => $odemeId, 'ek_id' => $ekId, 'eski' => $x['vade']], $kim);
}
/** Ertele: yeni tarih (yarin ya da sonrasi; ust sinir yok), sebep istege bagli. Gercek vade degisir. */
function ou_ertele(PDO $pdo, array $b, string $kim): array {
  $x = ou_bul($pdo, (string)($b['anahtar'] ?? ''));
  $yeni = td_tarih($b['yeni_tarih'] ?? '', 'Yeni tarih'); $bugun = td_bugun();
  if ($yeni <= $bugun) throw new RuntimeException('Yeni tarih yarın ya da sonrası olmalı.');
  $sebep = td_metin(trim((string)($b['sebep'] ?? '')), 500, 'Sebep');
  $pdo->beginTransaction();
  try {
    $n = match ($x['kaynak']) {
      'tv' => $pdo->prepare('UPDATE tedarikci_fatura_vadeleri SET vade = ? WHERE id = ?'),
      'tc' => $pdo->prepare("UPDATE tedarikci_odemeler SET cek_vade = ? WHERE id = ? AND yontem = 'cek' AND iptal = 0"),
      'kp' => $pdo->prepare('UPDATE ky_payment_items SET due_date = ? WHERE id = ? AND paid_at IS NULL'),
      'ta' => $pdo->prepare("UPDATE odeme_taksitleri SET vade_tarihi = ?, durum = 'bekliyor' WHERE id = ? AND durum <> 'odendi'"),
    };
    $n->execute([$yeni, $x['ref_id']]);
    if ($n->rowCount() !== 1) throw new RuntimeException('Ödeme güncellenemedi (başka biri işlemiş olabilir).');
    $id = ou_kayit($pdo, $x, 'ertele', ['eski' => $x['vade'], 'yeni' => $yeni, 'sebep' => $sebep], $kim);
    $pdo->commit();
  } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
  return ['id' => $id, 'sayi' => $x['erteleme'] + 1];
}
/** Islem gecmisi (son N gun ya da tek kalem). */
function ou_gecmis(PDO $pdo, ?string $anahtar = null, int $gun = 90): array {
  if ($anahtar !== null) {
    if (!preg_match('/^(tv|tc|kp|ta)(\d+)$/', $anahtar, $m)) return [];
    $st = $pdo->prepare('SELECT * FROM odeme_islemleri WHERE kaynak = ? AND ref_id = ? ORDER BY id DESC LIMIT 50'); $st->execute([$m[1], (int)$m[2]]);
  } else {
    $st = $pdo->prepare('SELECT * FROM odeme_islemleri WHERE olusturma >= NOW() - INTERVAL ? DAY ORDER BY id DESC LIMIT 300'); $st->execute([$gun]);
  }
  $say = [];
  foreach ($pdo->query("SELECT CONCAT(kaynak, ref_id) a, COUNT(*) n FROM odeme_islemleri WHERE islem = 'ertele' GROUP BY kaynak, ref_id") as $r) $say[$r['a']] = (int)$r['n'];
  return array_map(static fn($r) => ['id' => (int)$r['id'], 'anahtar' => $r['kaynak'] . $r['ref_id'], 'tur' => OU_TUR[$r['kaynak']] ?? $r['kaynak'], 'islem' => $r['islem'], 'baslik' => $r['baslik'],
    'tutar' => $r['tutar_kurus'] === null ? null : (int)$r['tutar_kurus'], 'eski' => $r['eski_tarih'], 'yeni' => $r['yeni_tarih'], 'sebep' => $r['sebep'], 'ek_id' => $r['ek_id'] ? (int)$r['ek_id'] : null,
    'kim' => $r['olusturan'], 'zaman' => $r['olusturma'], 'erteleme' => $say[$r['kaynak'] . $r['ref_id']] ?? 0], $st->fetchAll(PDO::FETCH_ASSOC));
}

/* ---------------- kabuk (ust bar + pencere) ---------------- */
/** ky_ui_baslat cagirir: yonetici degilse ya da hic acik kalem yoksa bos. Hata olursa sayfayi asla bozmaz. */
function ou_kabuk_html(): string {
  if (!ky_is_admin()) return '';
  try {
    $pdo = db(); $k = ou_kalemler($pdo, td_bugun()); $o = ou_ozet($k);
    if (!$o['sayi']) return '';
    $zor = ou_zorunlu_mu($k);
    $sinif = ($o['gec'] || $o['tahsil_gec']) ? 'ou-bar--gec' : 'ou-bar--bugun';
    $v = static fn(string $f): string => ky_e(ky_app_url('assets/ui/' . $f)) . '?v=' . (int)@filemtime(__DIR__ . '/../assets/ui/' . $f);
    return '<link rel="stylesheet" href="' . $v('odeme-uyari.css') . '">'
      . '<button type="button" class="ou-bar ' . $sinif . '" id="ou-bar" data-api="' . ky_e(ky_app_url('odeme-uyari.php')) . '" data-ek="' . ky_e(ky_app_url('tedarikciler.php?api=ek&id=')) . '" data-csrf="' . ky_e(csrf_token()) . '"'
      . ' data-zorunlu="' . ($zor ? '1' : '0') . '" data-tekrar="' . ou_tekrar_saat() . '" data-ertele-uyari="' . ou_ertele_uyari() . '" data-bugun="' . ky_e(td_bugun()) . '">'
      . '<span class="ou-bar-i" aria-hidden="true">!</span><span class="ou-bar-m">' . ky_e(ou_bar_metni($o)) . '</span><span class="ou-bar-a">İşlem yap ›</span></button>'
      . '<script src="' . $v('odeme-uyari.js') . '" defer></script>';
  } catch (Throwable $e) { error_log('odeme uyari bar: ' . $e->getMessage()); return ''; }
}
