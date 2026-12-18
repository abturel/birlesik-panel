<?php
/**
 * Odeme bildirimleri: METIN URETIMI (salt okunur). Gonderim kypanel'de YAPILMAZ.
 * Ahmet (18.12.2026): mevcut masaustu panel Telegram botu kullanilir; bot token'i canli hostinge hic kopyalanmaz.
 *   VPS (bin/vps-odeme-bildirim.js, cron) -> POST odeme-bildirim-veri.php (X-Tetik-Anahtar) -> bu dosyadaki metinler -> masaustu panel kasasindaki botla gonderir.
 *   Hangi mesajin gittigi (tekrar gondermeme) VPS'te tutulur; burada veritabanina yazilmaz.
 * Kaynaklar: tedarikci fatura vadeleri (kalan), verilen cek vadeleri, Odeme Takvimi (ky_payment_items, odenmemis).
 * Metinler duz metin (parse_mode yok), basliklari "💳 Ödemeler" (diger panel bildirimlerinden ayirt edilsin).
 */
require_once __DIR__ . '/tedarikci.php';

const BL_ETIKET = '💳 Ödemeler';
const BL_GEC_TEKRAR = 7;     // vadesi gecen odeme icin ayri mesaj: ilk gun + her 7 gunde bir (ozet her gun listeler)

function bl_tl(?int $k): string { return $k === null ? 'tutar girilmemiş' : number_format($k / 100, 2, ',', '.') . ' ₺'; }
function bl_tarih(string $g): string { $ay = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara']; return (int)substr($g, 8, 2) . ' ' . $ay[(int)substr($g, 5, 2) - 1]; }

/** Odenmemis kalemler (vade <= bugun + 3). Her kalem: anahtar, tur, ad, aciklama, vade, tutar (kurus|null), gun (vade - bugun). */
function bl_kalemler(PDO $pdo, string $bugun): array {
  $son = (new DateTimeImmutable($bugun))->modify('+3 days')->format('Y-m-d'); $k = [];
  $gun = static fn(string $v) => (int)(new DateTimeImmutable($bugun))->diff(new DateTimeImmutable($v))->format('%r%a');
  try {
    foreach (td_vadeler($pdo) as $v) if ($v['kalan'] > 0 && $v['vade'] <= $son)
      $k[] = ['anahtar' => 'tv' . $v['id'], 'tur' => 'Tedarikçi', 'ad' => $v['tedarikci'], 'aciklama' => $v['tur'] === 'devir' ? 'devir' : 'fatura' . ($v['fatura_no'] !== '' ? ' ' . $v['fatura_no'] : ''),
              'vade' => $v['vade'], 'tutar' => $v['kalan'], 'gun' => $gun($v['vade'])];
    $st = $pdo->prepare("SELECT o.id, o.cek_vade, o.tutar_kurus, t.ad FROM tedarikci_odemeler o JOIN tedarikciler t ON t.id = o.tedarikci_id WHERE o.iptal = 0 AND o.yontem = 'cek' AND o.cek_vade BETWEEN ? AND ?");
    $st->execute([$bugun, $son]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $o)
      $k[] = ['anahtar' => 'tc' . $o['id'], 'tur' => 'Çek', 'ad' => $o['ad'], 'aciklama' => 'verilen çek (hesapta bulunsun)', 'vade' => $o['cek_vade'], 'tutar' => (int)$o['tutar_kurus'], 'gun' => $gun($o['cek_vade'])];
  } catch (Throwable $e) { error_log('bildirim tedarikci: ' . $e->getMessage()); }
  try { // Odeme Takvimi (kart, kredi, firma): kalemler takvim acildikca uretilir; bu aralikta olanlar
    $st = $pdo->prepare("SELECT i.id, i.due_date, i.amount_kurus, p.title, p.party, p.kind FROM ky_payment_items i JOIN ky_payment_plans p ON p.id = i.plan_id
      WHERE i.paid_at IS NULL AND p.active = 1 AND i.due_date <= ? ORDER BY i.due_date");
    $st->execute([$son]);
    $tur = ['card' => 'Kart', 'loan' => 'Kredi', 'supplier' => 'Firma', 'other' => 'Ödeme'];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $p)
      $k[] = ['anahtar' => 'kp' . $p['id'], 'tur' => $tur[$p['kind']] ?? 'Ödeme', 'ad' => $p['title'], 'aciklama' => (string)$p['party'], 'vade' => $p['due_date'],
              'tutar' => $p['amount_kurus'] === null ? null : (int)$p['amount_kurus'], 'gun' => $gun($p['due_date'])];
  } catch (Throwable $e) { error_log('bildirim takvim: ' . $e->getMessage()); }
  usort($k, static fn($a, $b) => [$a['vade'], $a['ad']] <=> [$b['vade'], $b['ad']]);
  return $k;
}
function bl_satir(array $x, bool $gunlu = false): string {
  $s = '• ' . $x['ad'] . ' — ' . bl_tl($x['tutar']);
  $ek = array_filter([$x['tur'] !== 'Tedarikçi' ? $x['tur'] : '', $x['aciklama'] !== $x['ad'] ? $x['aciklama'] : '']);
  if ($ek) $s .= ' (' . implode(', ', $ek) . ')';
  if ($gunlu) $s .= ' · ' . bl_tarih($x['vade']) . ($x['gun'] < 0 ? ', ' . (-$x['gun']) . ' gün geçti' : '');
  return $s;
}
function bl_toplam(array $l): string {
  $t = 0; $bos = 0; foreach ($l as $x) { if ($x['tutar'] === null) $bos++; else $t += $x['tutar']; }
  return bl_tl($t) . ($bos ? ' + ' . $bos . ' tutarsız' : '');
}
function bl_ozet_metni(PDO $pdo, string $bugun, ?string $panel = null, ?array $k = null): string {
  $k ??= bl_kalemler($pdo, $bugun);
  $gr = ['gec' => [], 'bugun' => [], 'yarin' => [], 'yakin' => []];
  foreach ($k as $x) $gr[$x['gun'] < 0 ? 'gec' : ($x['gun'] === 0 ? 'bugun' : ($x['gun'] === 1 ? 'yarin' : 'yakin'))][] = $x;
  $m = [BL_ETIKET . ' · Sabah özeti ' . bl_tarih($bugun)];
  $bolum = static function (string $bas, array $l, bool $gunlu) use (&$m) {
    if (!$l) return; $m[] = ''; $m[] = $bas . ' ' . bl_toplam($l);
    foreach (array_slice($l, 0, 12) as $x) $m[] = bl_satir($x, $gunlu);
    if (count($l) > 12) $m[] = '… ve ' . (count($l) - 12) . ' kalem daha';
  };
  $bolum('⚠️ Vadesi geçen:', $gr['gec'], true);
  $bolum('🔔 Bugün:', $gr['bugun'], false);
  $bolum('Yarın:', $gr['yarin'], false);
  $bolum('2–3 gün içinde:', $gr['yakin'], true);
  if (!$k) { $m[] = ''; $m[] = 'Önümüzdeki 3 günde ödenecek bir şey yok. ✅'; }
  try { $o = td_ozet($pdo); if ($o['toplam'] > 0) { $m[] = ''; $m[] = 'Toplam tedarikçi borcu: ' . bl_tl($o['toplam']) . ' (' . $o['tedarikci'] . ' tedarikçi)'; } } catch (Throwable $e) {}
  if ($panel) { $m[] = ''; $m[] = $panel; }
  return implode("\n", $m);
}
/** Ayri mesajlar: bugun vadesi gelen her kalem; vadesi gecen (cek haric) icin 1., 8., 15. ... gun. Anahtar tekildir (VPS tekrar gondermez). */
function bl_ayri_mesajlar(array $k, string $bugun): array {
  $l = [];
  foreach ($k as $x) {
    if ($x['gun'] > 0 || ($x['gun'] < 0 && $x['tur'] === 'Çek')) continue;
    if ($x['gun'] < 0 && ((-$x['gun']) - 1) % BL_GEC_TEKRAR !== 0) continue;
    $l[] = ['anahtar' => ($x['gun'] === 0 ? 'gun:' : 'gec:') . $x['anahtar'] . ':' . $bugun,
            'metin' => BL_ETIKET . ' · ' . ($x['gun'] === 0 ? '🔔 Bugün ödenecek' : '⚠️ Vadesi geçti (' . (-$x['gun']) . ' gün)') . "\n" . bl_satir($x, $x['gun'] < 0)];
  }
  return $l;
}
/** VPS'e verilen paket (salt okunur). */
function bl_veri(PDO $pdo, ?string $panel = null): array {
  $bugun = td_bugun(); $k = bl_kalemler($pdo, $bugun);
  return ['tarih' => $bugun, 'ozet' => ['anahtar' => 'ozet:' . $bugun, 'metin' => bl_ozet_metni($pdo, $bugun, $panel, $k)], 'ayri' => bl_ayri_mesajlar($k, $bugun), 'kalem' => count($k)];
}

/* ---------------- uc anahtari (VPS) ---------------- */
/** storage/bildirim/tetik.sha256 icindeki ozetle karsilastirir (anahtarin kendisi sunucuda tutulmaz). */
function bl_tetik_dogru(string $anahtar): bool {
  $f = dirname(__DIR__) . '/storage/bildirim/tetik.sha256';
  if ($anahtar === '' || !is_file($f)) return false;
  $oz = trim((string)file_get_contents($f));
  return preg_match('/^[a-f0-9]{64}$/', $oz) === 1 && hash_equals($oz, hash('sha256', $anahtar));
}
