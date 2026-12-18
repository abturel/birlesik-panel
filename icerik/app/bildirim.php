<?php
/**
 * Telefon bildirimi (Telegram). Her sabah ozet (varsayilan 09:00, Istanbul) + bugun vadesi gelen ve vadesi gecen her odeme icin ayri mesaj.
 * Kaynaklar: tedarikci fatura vadeleri (kalan), verilen cek vadeleri, Odeme Takvimi (ky_payment_items, odenmemis).
 * Tetik: bildirim-tetik.php (VPS cron'u gizli anahtarla cagirir; canlida cron yok). Ayni bildirim iki kez gitmez (bildirim_gonderimleri, migration 020).
 * Ayarlar (token, sohbet) storage/bildirim/telegram.json'da (web'e kapali; DB dokumune ve git'e girmez). Token hicbir yere yazdirilmaz/loglanmaz.
 * Gelistirme kopyasinda gonderim kapali (GELISTIRME_TELEGRAM tanimli degilse).
 */
require_once __DIR__ . '/tedarikci.php';

const BL_GEC_TEKRAR = 7;     // vadesi gecen odeme icin ayri mesaj: ilk gun + her 7 gunde bir (ozet her gun listeler)
const BL_AYRI_EN_COK = 15;   // bir calismada en cok ayri mesaj

function bl_dizin(): string {
  $d = dirname(__DIR__) . '/storage/bildirim';
  if (!is_dir($d) && !@mkdir($d, 0770, true)) throw new RuntimeException('Bildirim ayar klasörü açılamadı (storage yazılabilir olmalı).');
  $kok = dirname(__DIR__) . '/storage/.htaccess';
  if (!is_file($kok)) @file_put_contents($kok, "Require all denied\n");
  if (!is_file("$d/.htaccess")) @file_put_contents("$d/.htaccess", "Require all denied\n");
  return $d;
}
function bl_ayar(): array {
  $f = dirname(__DIR__) . '/storage/bildirim/telegram.json';
  $a = is_file($f) ? json_decode((string)file_get_contents($f), true) : null;
  return (is_array($a) ? $a : []) + ['token' => '', 'bot' => '', 'chat_id' => '', 'ad' => '', 'acik' => true, 'saat' => '09:00'];
}
function bl_ayar_yaz(array $a): void {
  $f = bl_dizin() . '/telegram.json';
  if (file_put_contents($f . '.tmp', json_encode($a, JSON_UNESCAPED_UNICODE), LOCK_EX) === false || !rename($f . '.tmp', $f)) throw new RuntimeException('Bildirim ayarı kaydedilemedi.');
  @chmod($f, 0600);
}
/** Ekranda gosterilecek durum (token yok; yalniz son 4 hane). */
function bl_durum(): array {
  $a = bl_ayar();
  return ['token_var' => $a['token'] !== '', 'token_son' => $a['token'] !== '' ? substr($a['token'], -4) : '', 'bot' => $a['bot'], 'bagli' => $a['chat_id'] !== '',
          'ad' => $a['ad'], 'acik' => (bool)$a['acik'], 'saat' => $a['saat'], 'gelistirme' => ky_gelistirme() && !defined('GELISTIRME_TELEGRAM'),
          'son_ozet' => bl_son('ozet:%')];
}
function bl_son(string $desen): ?string {
  try { $st = db()->prepare("SELECT MAX(gonderim) FROM bildirim_gonderimleri WHERE anahtar LIKE ? AND sonuc = 'ok'"); $st->execute([$desen]); return $st->fetchColumn() ?: null; }
  catch (Throwable $e) { return null; }
}

/** Telegram Bot API cagrisi. Hata mesajinda token gecmez. */
function bl_tg(string $yontem, array $p = [], ?string $token = null): array {
  if (ky_gelistirme() && !defined('GELISTIRME_TELEGRAM')) throw new RuntimeException('Geliştirme kopyasında Telegram kapalı.');
  $token ??= bl_ayar()['token'];
  if ($token === '') throw new RuntimeException('Telegram bot anahtarı girilmemiş.');
  $taban = defined('TELEGRAM_API_TABAN') ? TELEGRAM_API_TABAN : 'https://api.telegram.org';
  $ch = curl_init($taban . '/bot' . $token . '/' . $yontem);
  curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($p, JSON_UNESCAPED_UNICODE), CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 8]);
  if (defined('IKAS_CA_FILE') && IKAS_CA_FILE && is_file(IKAS_CA_FILE)) curl_setopt($ch, CURLOPT_CAINFO, IKAS_CA_FILE);
  $g = curl_exec($ch); $kod = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $hata = curl_error($ch); curl_close($ch);
  if ($g === false) throw new RuntimeException('Telegram\'a bağlanılamadı' . ($hata !== '' ? ' (' . preg_replace('#bot[^/\s]+#', 'bot***', $hata) . ')' : '') . '.');
  $j = json_decode((string)$g, true);
  if (!is_array($j) || empty($j['ok'])) {
    $ac = is_array($j) ? (string)($j['description'] ?? '') : '';
    if ($kod === 401 || $kod === 404) throw new RuntimeException('Bot anahtarı geçersiz (Telegram reddetti).');
    if ($kod === 403) throw new RuntimeException('Bot bu sohbete yazamıyor: botu engellemiş ya da /start yazmamış olabilirsiniz.');
    throw new RuntimeException('Telegram hatası' . ($ac !== '' ? ': ' . mb_substr($ac, 0, 120) : ' (' . $kod . ')') . '.');
  }
  return $j;
}
function bl_gonder(string $metin): void {
  $a = bl_ayar(); if ($a['chat_id'] === '') throw new RuntimeException('Telegram sohbeti bağlanmamış.');
  bl_tg('sendMessage', ['chat_id' => $a['chat_id'], 'text' => $metin, 'parse_mode' => 'HTML', 'disable_web_page_preview' => true]);
}

/* ---------------- ayar akisi (panel) ---------------- */
function bl_token_kaydet(string $token): array {
  $token = trim($token);
  if (!preg_match('/^\d{5,15}:[A-Za-z0-9_-]{30,60}$/', $token)) throw new RuntimeException('Bot anahtarı biçimi tanınmadı. BotFather\'ın verdiği "123456789:ABC…" satırının tamamını yapıştırın.');
  $me = bl_tg('getMe', [], $token)['result'] ?? [];
  $a = bl_ayar(); $yeni = $a['token'] !== $token;
  $a['token'] = $token; $a['bot'] = (string)($me['username'] ?? '');
  if ($yeni) { $a['chat_id'] = ''; $a['ad'] = ''; }
  bl_ayar_yaz($a);
  return bl_durum();
}
/** Bota son yazilan ozel mesajdan sohbeti bulur (Ahmet botuna /start yazdiktan sonra). */
function bl_sohbet_bul(): array {
  $g = bl_tg('getUpdates', ['limit' => 50, 'timeout' => 0, 'allowed_updates' => ['message']])['result'] ?? [];
  $son = null;
  foreach ($g as $u) { $m = $u['message'] ?? null; if (is_array($m) && ($m['chat']['type'] ?? '') === 'private') $son = $m; }
  if (!$son) throw new RuntimeException('Bota gelen mesaj bulunamadı. Telegram\'da botunuzu açıp /start yazın, sonra tekrar deneyin.');
  $a = bl_ayar(); $a['chat_id'] = (string)$son['chat']['id'];
  $a['ad'] = trim(($son['chat']['first_name'] ?? '') . ' ' . ($son['chat']['last_name'] ?? '')) ?: (string)($son['chat']['username'] ?? '');
  bl_ayar_yaz($a);
  bl_gonder('✅ <b>KY Home paneli bağlandı.</b>' . "\n" . 'Her sabah ' . bl_e($a['saat']) . '\'da ödeme özeti, vadesi gelen ödemeler için ayrı mesaj gelecek.');
  return bl_durum();
}
function bl_ayar_guncelle(array $b): array {
  $a = bl_ayar();
  if (isset($b['acik'])) $a['acik'] = (bool)$b['acik'];
  if (isset($b['saat'])) { $s = (string)$b['saat']; if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $s)) throw new RuntimeException('Saat SS:DD biçiminde olmalı.'); $a['saat'] = $s; }
  bl_ayar_yaz($a);
  return bl_durum();
}
function bl_kaldir(): array { bl_ayar_yaz(['token' => '', 'bot' => '', 'chat_id' => '', 'ad' => '', 'acik' => true, 'saat' => bl_ayar()['saat']]); return bl_durum(); }

/* ---------------- icerik ---------------- */
function bl_e(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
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
  $s = '• <b>' . bl_e($x['ad']) . '</b> — ' . bl_tl($x['tutar']);
  $ek = array_filter([$x['tur'] !== 'Tedarikçi' ? $x['tur'] : '', $x['aciklama'] !== $x['ad'] ? $x['aciklama'] : '']);
  if ($ek) $s .= ' <i>(' . bl_e(implode(', ', $ek)) . ')</i>';
  if ($gunlu) $s .= ' · ' . bl_tarih($x['vade']) . ($x['gun'] < 0 ? ', ' . (-$x['gun']) . ' gün geçti' : '');
  return $s;
}
function bl_toplam(array $l): string {
  $t = 0; $bos = 0; foreach ($l as $x) { if ($x['tutar'] === null) $bos++; else $t += $x['tutar']; }
  return bl_tl($t) . ($bos ? ' + ' . $bos . ' tutarsız' : '');
}
function bl_ozet_metni(PDO $pdo, string $bugun, ?string $panel = null): string {
  $k = bl_kalemler($pdo, $bugun);
  $gr = ['gec' => [], 'bugun' => [], 'yarin' => [], 'yakin' => []];
  foreach ($k as $x) $gr[$x['gun'] < 0 ? 'gec' : ($x['gun'] === 0 ? 'bugun' : ($x['gun'] === 1 ? 'yarin' : 'yakin'))][] = $x;
  $m = ['☀️ <b>Ödeme özeti · ' . bl_tarih($bugun) . '</b>'];
  $bolum = static function (string $bas, array $l, bool $gunlu) use (&$m) {
    if (!$l) return; $m[] = ''; $m[] = $bas . ' <b>' . bl_toplam($l) . '</b>';
    foreach (array_slice($l, 0, 12) as $x) $m[] = bl_satir($x, $gunlu);
    if (count($l) > 12) $m[] = '… ve ' . (count($l) - 12) . ' kalem daha';
  };
  $bolum('⚠️ Vadesi geçen:', $gr['gec'], true);
  $bolum('🔔 Bugün:', $gr['bugun'], false);
  $bolum('Yarın:', $gr['yarin'], false);
  $bolum('2–3 gün içinde:', $gr['yakin'], true);
  if (!$k) { $m[] = ''; $m[] = 'Önümüzdeki 3 günde ödenecek bir şey yok. ✅'; }
  try { $o = td_ozet($pdo); if ($o['toplam'] > 0) { $m[] = ''; $m[] = 'Toplam tedarikçi borcu: <b>' . bl_tl($o['toplam']) . '</b> (' . $o['tedarikci'] . ' tedarikçi)'; } } catch (Throwable $e) {}
  if ($panel) $m[] = "\n" . '<a href="' . bl_e($panel) . '">Panelde aç</a>';
  return implode("\n", $m);
}

/**
 * Zamanlanmis calisma (bildirim-tetik.php). Saat geldiyse ve bugun gonderilmediyse: ozet + bugun/gecen kalemler icin ayri mesajlar.
 * Donus: yalniz sayilar (log'a musteri/tedarikci bilgisi yazilmaz).
 */
function bl_calistir(PDO $pdo, ?string $panel = null, ?DateTimeImmutable $simdi = null): array {
  $a = bl_ayar();
  if ($a['token'] === '' || $a['chat_id'] === '') return ['durum' => 'kurulmadi'];
  if (!$a['acik']) return ['durum' => 'kapali'];
  $simdi ??= new DateTimeImmutable('now', new DateTimeZone('Europe/Istanbul'));
  $bugun = $simdi->format('Y-m-d');
  if ($simdi->format('H:i') < $a['saat']) return ['durum' => 'saat_gelmedi'];
  $kayit = $pdo->prepare('INSERT IGNORE INTO bildirim_gonderimleri (anahtar, sonuc) VALUES (?, ?)');
  $alindi = static function (string $an) use ($kayit): bool { $kayit->execute([$an, 'ok']); return $kayit->rowCount() === 1; }; // kilit: ilk alan gonderir
  $geri = $pdo->prepare('DELETE FROM bildirim_gonderimleri WHERE anahtar = ?');
  $n = ['durum' => 'ok', 'ozet' => 0, 'ayri' => 0, 'hata' => 0];
  if ($alindi('ozet:' . $bugun)) {
    try { bl_gonder(bl_ozet_metni($pdo, $bugun, $panel)); $n['ozet'] = 1; }
    catch (Throwable $e) { $geri->execute(['ozet:' . $bugun]); $n['hata']++; $n['mesaj'] = $e->getMessage(); return $n; } // sonraki tetikte yeniden dener
  }
  foreach (bl_kalemler($pdo, $bugun) as $x) {
    if ($n['ayri'] >= BL_AYRI_EN_COK) break;
    if ($x['gun'] > 0 || ($x['gun'] < 0 && $x['tur'] === 'Çek')) continue;
    if ($x['gun'] < 0 && ((-$x['gun']) - 1) % BL_GEC_TEKRAR !== 0) continue; // gecende: 1., 8., 15. gun...
    $an = ($x['gun'] === 0 ? 'gun:' : 'gec:') . $x['anahtar'] . ':' . $bugun;
    if (!$alindi($an)) continue;
    $bas = $x['gun'] === 0 ? '🔔 <b>Bugün ödenecek</b>' : '⚠️ <b>Vadesi geçti</b> (' . (-$x['gun']) . ' gün)';
    try { bl_gonder($bas . "\n" . bl_satir($x, $x['gun'] < 0)); $n['ayri']++; usleep(400000); }
    catch (Throwable $e) { $geri->execute([$an]); $n['hata']++; $n['mesaj'] = $e->getMessage(); break; }
  }
  try { $pdo->exec("DELETE FROM bildirim_gonderimleri WHERE gonderim < NOW() - INTERVAL 120 DAY"); } catch (Throwable $e) {}
  return $n;
}

/* ---------------- tetik anahtari (VPS cron) ---------------- */
/** storage/bildirim/tetik.sha256 icindeki ozetle karsilastirir (anahtarin kendisi sunucuda tutulmaz). */
function bl_tetik_dogru(string $anahtar): bool {
  $f = dirname(__DIR__) . '/storage/bildirim/tetik.sha256';
  if ($anahtar === '' || !is_file($f)) return false;
  $oz = trim((string)file_get_contents($f));
  return preg_match('/^[a-f0-9]{64}$/', $oz) === 1 && hash_equals($oz, hash('sha256', $anahtar));
}
