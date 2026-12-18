<?php
/**
 * Odeme bildirimleri: METIN URETIMI (salt okunur). Gonderim kypanel'de YAPILMAZ.
 * Ahmet (18.12.2026): mevcut masaustu panel Telegram botu kullanilir; bot token'i canli hostinge hic kopyalanmaz.
 *   VPS (bin/vps-odeme-bildirim.js, cron) -> POST odeme-bildirim-veri.php (X-Tetik-Anahtar) -> bu dosyadaki metinler -> masaustu panel kasasindaki botla gonderir.
 *   Hangi mesajin gittigi (tekrar gondermeme) VPS'te tutulur; burada veritabanina yazilmaz.
 * Kaynaklar: app/odeme_uyari.php (tedarikci vadeleri, cekler, Odeme Takvimi, Atolye taksitleri) — panel bari ile ayni.
 * Metinler duz metin (parse_mode yok), basliklari "💳 Ödemeler" (diger panel bildirimlerinden ayirt edilsin).
 */
require_once __DIR__ . '/odeme_uyari.php';

const BL_ETIKET = '💳 Ödemeler';

function bl_tl(?int $k): string { return $k === null ? 'tutar girilmemiş' : number_format($k / 100, 2, ',', '.') . ' ₺'; }
function bl_tarih(string $g): string { $ay = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara']; return (int)substr($g, 8, 2) . ' ' . $ay[(int)substr($g, 5, 2) - 1]; }

/**
 * Acik kalemler (vade <= bugun + 3): app/odeme_uyari.php ile AYNI liste (panel ust bari / zorunlu pencere ile tutarli).
 * Atolye taksitlerinde (musteri tahsilati) musteri adi Telegram'a GITMEZ (KVKK): "Müşteri taksiti · plan #N".
 */
function bl_kalemler(PDO $pdo, string $bugun): array {
  return array_map(static function (array $x): array {
    if ($x['kaynak'] === 'ta') { $x['ad'] = 'Müşteri taksiti'; $x['aciklama'] = 'plan #' . ($x['plan_id'] ?? '?') . ' · ' . preg_replace('/^tahsilat · /', '', $x['aciklama']); }
    if ($x['kaynak'] === 'kp') $x['tur'] = $x['tur'] === 'Ödeme' ? 'Ödeme planı' : $x['tur'];
    return $x;
  }, ou_kalemler($pdo, $bugun, 3));
}
function bl_satir(array $x, bool $gunlu = false): string {
  $s = '• ' . $x['ad'] . ' — ' . bl_tl($x['tutar']);
  $ek = array_filter([$x['tur'] !== 'Tedarikçi' ? $x['tur'] : '', $x['aciklama'] !== $x['ad'] ? $x['aciklama'] : '']);
  if ($ek) $s .= ' (' . implode(', ', $ek) . ')';
  if ($gunlu) $s .= ' · ' . bl_tarih($x['vade']) . ($x['gun'] < 0 ? ', ' . (-$x['gun']) . ' gün geçti' : '');
  if (!empty($x['erteleme'])) $s .= ' · ' . $x['erteleme'] . ' kez ertelendi' . ($x['erteleme'] > ou_ertele_uyari() ? ' ⚠️' : '');
  return $s;
}
function bl_toplam(array $l): string {
  $t = 0; $bos = 0; foreach ($l as $x) { if ($x['gelir']) continue; if ($x['tutar'] === null) $bos++; else $t += $x['tutar']; }
  return bl_tl($t) . ($bos ? ' + ' . $bos . ' tutarsız' : '');
}
function bl_ozet_metni(PDO $pdo, string $bugun, ?string $panel = null, ?array $k = null): string {
  $k ??= bl_kalemler($pdo, $bugun);
  $gr = ['gec' => [], 'bugun' => [], 'yarin' => [], 'yakin' => []];
  $tah = [];
  foreach ($k as $x) { if ($x['gelir']) { $tah[] = $x; continue; } $gr[$x['gun'] < 0 ? 'gec' : ($x['gun'] === 0 ? 'bugun' : ($x['gun'] === 1 ? 'yarin' : 'yakin'))][] = $x; }
  $m = [BL_ETIKET . ' · Sabah özeti ' . bl_tarih($bugun)];
  $bar = ou_bar_metni(ou_ozet($k)); if ($bar !== '') $m[] = $bar;
  $bolum = static function (string $bas, array $l, bool $gunlu) use (&$m) {
    if (!$l) return; $m[] = ''; $m[] = $bas . ' ' . bl_toplam($l);
    foreach (array_slice($l, 0, 12) as $x) $m[] = bl_satir($x, $gunlu);
    if (count($l) > 12) $m[] = '… ve ' . (count($l) - 12) . ' kalem daha';
  };
  $bolum('⚠️ Vadesi geçen:', $gr['gec'], true);
  $bolum('🔔 Bugün:', $gr['bugun'], false);
  $bolum('Yarın:', $gr['yarin'], false);
  $bolum('2–3 gün içinde:', $gr['yakin'], true);
  if ($tah) { $m[] = ''; $m[] = '💰 Tahsilat (atölye taksitleri):'; foreach (array_slice($tah, 0, 12) as $x) $m[] = bl_satir($x, true); }
  if (!$k) { $m[] = ''; $m[] = 'Önümüzdeki 3 günde ödenecek bir şey yok. ✅'; }
  try { $o = td_ozet($pdo); if ($o['toplam'] > 0) { $m[] = ''; $m[] = 'Toplam tedarikçi borcu: ' . bl_tl($o['toplam']) . ' (' . $o['tedarikci'] . ' tedarikçi)'; } } catch (Throwable $e) {}
  if ($panel) { $m[] = ''; $m[] = $panel; }
  return implode("\n", $m);
}
/** Ayri mesajlar: bugun vadesi gelen her kalem + vadesi gecen ve islem yapilmamis HER kalem HER SABAH (anahtar gune ozel; VPS ayni gun tekrar gondermez). */
function bl_ayri_mesajlar(array $k, string $bugun): array {
  $l = [];
  foreach ($k as $x) {
    if ($x['gun'] > 0) continue;
    $bas = $x['gun'] === 0 ? '🔔 Bugün ' . ($x['gelir'] ? 'tahsil edilecek' : 'ödenecek') : '⚠️ ' . ($x['gelir'] ? 'Tahsilat gecikti' : 'Vadesi geçti') . ' (' . (-$x['gun']) . ' gün) · işlem bekliyor';
    $l[] = ['anahtar' => ($x['gun'] === 0 ? 'gun:' : 'gec:') . $x['anahtar'] . ':' . $bugun,
            'metin' => BL_ETIKET . ' · ' . $bas . "\n" . bl_satir($x, $x['gun'] < 0) . "\nPanelde Ödendi / Kısmi / Ertele seçin."];
  }
  return $l;
}
/** VPS'e verilen paket (salt okunur). */
function bl_veri(PDO $pdo, ?string $panel = null): array {
  $bugun = td_bugun(); $k = bl_kalemler($pdo, $bugun);
  return ['saat' => bl_ozet_saat(), 'tarih' => $bugun, 'ozet' => ['anahtar' => 'ozet:' . $bugun, 'metin' => bl_ozet_metni($pdo, $bugun, $panel, $k)], 'ayri' => bl_ayri_mesajlar($k, $bugun), 'kalem' => count($k)];
}

/** Gunluk ozetin gonderilecegi saat (Istanbul). Ayarlar > Bildirimler'den; VPS gorevi bu ucun yanitindan okur. */
function bl_ozet_saat(): string {
  $s = function_exists('ikas_ayar') ? (string)ikas_ayar('bl_ozet_saat', '') : '';
  return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $s) ? $s : '09:00';
}
/** VPS'in son veri cekimi (yalniz zaman; storage/bildirim/son-cekim.txt). */
function bl_son_cekim(?string $yaz = null): ?string {
  $f = dirname(__DIR__) . '/storage/bildirim/son-cekim.txt';
  if ($yaz !== null) { @file_put_contents($f, $yaz, LOCK_EX); return $yaz; }
  return is_file($f) ? trim((string)file_get_contents($f)) : null;
}
function bl_tetik_kurulu(): bool { return is_file(dirname(__DIR__) . '/storage/bildirim/tetik.sha256'); }

/* ---------------- uc anahtari (VPS) ---------------- */
/** storage/bildirim/tetik.sha256 icindeki ozetle karsilastirir (anahtarin kendisi sunucuda tutulmaz). */
function bl_tetik_dogru(string $anahtar): bool {
  $f = dirname(__DIR__) . '/storage/bildirim/tetik.sha256';
  if ($anahtar === '' || !is_file($f)) return false;
  $oz = trim((string)file_get_contents($f));
  return preg_match('/^[a-f0-9]{64}$/', $oz) === 1 && hash_equals($oz, hash('sha256', $anahtar));
}
