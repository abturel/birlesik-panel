<?php
/**
 * ikas'a YAZMA (yalniz yeni urun acma; Ahmet 18.12.2026). Okuma anahtari (config IKAS_*) degismez.
 * - Ayri ozel uygulama anahtari: ikas_ayar 'ikas_yaz_id_enc' / 'ikas_yaz_secret_enc' (AES, ai_encrypt). Kaydedildikten sonra gosterilmez.
 * - Gonderme ayri aç/kapa: 'ikas_yaz_acik' (varsayilan kapali). Gelistirme kopyasinda HER ZAMAN kapali (ky_gelistirme()).
 * - Mutasyonlar tekrar denenmez (ayni urun iki kez acilmasin); yalniz 401'de token yenilenir.
 */
require_once __DIR__ . '/ikas.php';
require_once __DIR__ . '/ai_engine.php';

const IY_GORSEL_URL = 'https://api.myikas.com/api/v1/admin/product/upload/image';
const IY_STOK_VARSAYILAN = 999; // mevcut ikas urunlerindeki deger

function iy_anahtar(): array {
  return [ai_decrypt(ikas_ayar('ikas_yaz_id_enc', '')), ai_decrypt(ikas_ayar('ikas_yaz_secret_enc', ''))];
}
function iy_tanimli(): bool {
  [$i, $s] = iy_anahtar();
  return $i !== '' && $s !== '' && preg_match('/^[a-z0-9-]{1,60}$/i', (string)IKAS_STORE) === 1;
}
function iy_acik(): bool { return ikas_ayar('ikas_yaz_acik', '0') === '1'; }
/** Gonderim mumkun mu? Gelistirme kopyasinda asla. */
function iy_yazabilir(): bool { return !ky_gelistirme() && iy_tanimli() && iy_acik(); }
function iy_stok(): int { return max(0, min(100000, (int)ikas_ayar('ikas_yaz_stok', (string)IY_STOK_VARSAYILAN))); }
function iy_test_sonucu(): ?array { $j = json_decode((string)ikas_ayar('ikas_yaz_test', ''), true); return is_array($j) ? $j : null; }

function iy_maske(string $s): string { return $s === '' ? '' : str_repeat('•', 6) . mb_substr($s, -4); }

function iy_durum(): array {
  [$i] = iy_anahtar();
  $neden = ky_gelistirme() ? 'Bu geliştirme kopyası: ikas\'a yazma her zaman kapalı.'
    : (!iy_tanimli() ? 'Yazma anahtarı girilmedi.' : (!iy_acik() ? 'Gönderme kapalı (Ayarlar\'dan açılır).' : ''));
  return ['tanimli' => iy_tanimli(), 'id_maske' => iy_maske($i), 'acik' => iy_acik(), 'gelistirme' => ky_gelistirme(),
          'yazabilir' => iy_yazabilir(), 'neden' => $neden, 'stok' => iy_stok(), 'test' => iy_test_sonucu(),
          'magaza' => (string)IKAS_STORE, 'kaydeden' => ikas_ayar('ikas_yaz_kaydeden', ''), 'yayin_varsayilan' => iy_yayin_varsayilan(), 'yayin_ayar' => iy_yayin_ayar()];
}

function iy_anahtar_kaydet(string $id, string $secret, string $kim): void {
  $id = trim($id); $secret = trim($secret);
  foreach ([[$id, 'Client ID'], [$secret, 'Client Secret']] as [$v, $ad])
    if (!preg_match('/^[A-Za-z0-9._\-]{8,200}$/', $v)) throw new RuntimeException("$ad biçimi geçersiz (boşluksuz, 8–200 karakter olmalı).");
  if (!preg_match('/^[a-z0-9-]{1,60}$/i', (string)IKAS_STORE)) throw new RuntimeException('Mağaza adı (IKAS_STORE) tanımlı değil.');
  ikas_ayar_yaz('ikas_yaz_id_enc', ai_encrypt($id));
  ikas_ayar_yaz('ikas_yaz_secret_enc', ai_encrypt($secret));
  ikas_ayar_yaz('ikas_yaz_kaydeden', $kim . ' · ' . date('Y-m-d H:i'));
  foreach (['ikas_yaz_token_enc', 'ikas_yaz_token_bitis', 'ikas_yaz_test'] as $k) ikas_ayar_yaz($k, null);
  ikas_ayar_yaz('ikas_yaz_acik', '0'); // yeni anahtarla gonderim yeniden elle acilir
}
function iy_anahtar_sil(): void {
  foreach (['ikas_yaz_id_enc', 'ikas_yaz_secret_enc', 'ikas_yaz_token_enc', 'ikas_yaz_token_bitis', 'ikas_yaz_test', 'ikas_yaz_kaydeden'] as $k) ikas_ayar_yaz($k, null);
  ikas_ayar_yaz('ikas_yaz_acik', '0');
}
function iy_ac_kapa(bool $ac): void {
  if ($ac) {
    if (ky_gelistirme()) throw new RuntimeException('Geliştirme kopyasında ikas\'a yazma açılamaz.');
    if (!iy_tanimli()) throw new RuntimeException('Önce yazma anahtarını girin.');
    $t = iy_test_sonucu(); if (!$t || empty($t['ok'])) throw new RuntimeException('Önce bağlantı testi başarılı olmalı.');
  }
  ikas_ayar_yaz('ikas_yaz_acik', $ac ? '1' : '0');
}
/** Yayina alma (Ahmet 19.12.2026): "Gönder ve yayınla" secilirse bu kanallarda VISIBLE acilir. Ayar yoksa: STOREFRONT turundeki kanallar (kyhome). */
function iy_yayin_ayar(): ?array { $j = json_decode((string)ikas_ayar('ikas_yaz_yayin_kanal', ''), true); return is_array($j) ? array_values(array_filter($j, 'is_string')) : null; }
function iy_yayin_kanallari(array $kanallar): array {
  $a = iy_yayin_ayar(); $o = [];
  foreach ($kanallar as $k) { $id = (string)($k['id'] ?? ''); if ($id === '' || $id === 'ADMIN' || ($k['type'] ?? '') === 'ADMIN') continue;
    if ($a === null ? ($k['type'] ?? '') === 'STOREFRONT' : in_array($id, $a, true)) $o[] = $id; }
  return $o;
}
function iy_yayin_varsayilan(): bool { return ikas_ayar('ikas_yaz_yayin', '0') === '1'; }
function iy_yayin_yaz(array $kanalIdleri, bool $varsayilan): void {
  $k = array_values(array_unique(array_filter(array_map('strval', $kanalIdleri), static fn($x) => preg_match('/^[A-Za-z0-9-]{1,64}$/', $x) && $x !== 'ADMIN')));
  ikas_ayar_yaz('ikas_yaz_yayin_kanal', json_encode($k));
  ikas_ayar_yaz('ikas_yaz_yayin', $varsayilan ? '1' : '0');
}
function iy_stok_yaz(int $n): void {
  if ($n < 0 || $n > 100000) throw new RuntimeException('Stok 0–100000 arası olmalı.');
  ikas_ayar_yaz('ikas_yaz_stok', (string)$n);
}

/* ---------- baglanti ---------- */
/** Tum yazma istekleri buradan gecer. Komut satiri testinde (yalniz CLI) sahte sunucu baglanabilir; web isteginde etkisiz. */
function iy_http(string $url, array $bas, string $govde, int $sure = 30): array {
  if (PHP_SAPI === 'cli' && isset($GLOBALS['IY_SAHTE_HTTP']) && is_callable($GLOBALS['IY_SAHTE_HTTP'])) return ($GLOBALS['IY_SAHTE_HTTP'])($url, $bas, $govde);
  return ikas_http($url, $bas, $govde, $sure);
}
function iy_kapali_mi(): void { if (ky_gelistirme()) throw new IkasHata('Geliştirme kopyası: ikas\'a yazma kapalı.'); }

function iy_token(bool $zorla = false): string {
  iy_kapali_mi();
  [$id, $sec] = iy_anahtar(); if ($id === '' || $sec === '') throw new IkasHata('ikas yazma anahtarı girilmedi.');
  if (!$zorla) { $t = ai_decrypt(ikas_ayar('ikas_yaz_token_enc', '')); if ($t !== '' && (int)ikas_ayar('ikas_yaz_token_bitis', '0') - 300 > time()) return $t; }
  [$kod, $yanit, $hata] = iy_http(ikas_token_url(), ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'],
    http_build_query(['grant_type' => 'client_credentials', 'client_id' => $id, 'client_secret' => $sec]), 20);
  if ($hata !== '') throw new IkasHata('ikas\'a ulaşılamadı (ağ).');
  $j = json_decode($yanit, true);
  if ($kod !== 200 || !is_array($j) || empty($j['access_token']))
    throw new IkasHata($kod === 400 || $kod === 401 ? 'ikas anahtarı kabul etmedi: Client ID / Client Secret yanlış ya da uygulama silinmiş.' : 'ikas oturum açılamadı (HTTP ' . $kod . ').');
  ikas_ayar_yaz('ikas_yaz_token_enc', ai_encrypt((string)$j['access_token']));
  ikas_ayar_yaz('ikas_yaz_token_bitis', (string)(time() + (int)($j['expires_in'] ?? 14400)));
  return (string)$j['access_token'];
}

/** @param bool $okuma true: 429/5xx'te tekrar dener. Mutasyonlarda false (cift kayit olmasin; yalniz 429 tekrar denenir). */
function iy_graphql(string $sorgu, array $deg = [], bool $okuma = true): array {
  $govde = (string)json_encode(['query' => $sorgu, 'variables' => (object)$deg], JSON_UNESCAPED_UNICODE);
  $yenilendi = false;
  for ($d = 1; $d <= 3; $d++) {
    [$kod, $yanit, $hata, $yb] = iy_http(ikas_graphql_url(), ['Content-Type: application/json', 'Accept: application/json', 'Authorization: Bearer ' . iy_token()], $govde, 60);
    if ($kod === 401 && !$yenilendi) { $yenilendi = true; iy_token(true); $d--; continue; }
    if ($kod === 429 || ($okuma && ($hata !== '' || $kod >= 500))) { if ($d < 3) sleep($kod === 429 && isset($yb['retry-after']) ? min(20, max(1, (int)$yb['retry-after'])) : $d * 2); continue; }
    if ($hata !== '') throw new IkasHata('ikas yanıt vermedi (ağ). İşlem yapılmış olabilir: ikas panelinde kontrol edin.');
    $j = json_decode($yanit, true);
    if (!is_array($j)) throw new IkasHata('ikas yanıtı okunamadı (HTTP ' . $kod . ').');
    if (!empty($j['errors'])) {
      $m = (string)($j['errors'][0]['message'] ?? '');
      throw new IkasHata(stripos($m, 'UNAUTHORIZED') !== false ? 'ikas yetki vermedi (UNAUTHORIZED): özel uygulamada gerekli izin işaretli değil.' : 'ikas hatası: ' . mb_substr($m, 0, 300));
    }
    if ($kod >= 400) throw new IkasHata('ikas HTTP ' . $kod);
    return (array)($j['data'] ?? []);
  }
  throw new IkasHata('ikas şu an yoğun ya da ulaşılamıyor; biraz sonra tekrar deneyin.');
}

/** Zararsiz okuma testi: oturum + izinlerin okunabildigi listeler. Sonuc kaydedilir, panelde gosterilir. */
function iy_test(): array {
  $adim = []; $ok = true;
  try { iy_token(true); $adim[] = ['ad' => 'Oturum (anahtar)', 'ok' => true, 'not' => 'ikas anahtarı kabul etti']; }
  catch (Throwable $e) { $adim[] = ['ad' => 'Oturum (anahtar)', 'ok' => false, 'not' => $e->getMessage()]; $ok = false; }
  if ($ok) {
    $kontrol = [
      'Ürünler' => ['{ listProduct(pagination:{limit:1,page:1}) { count } }', fn($r) => 'katalogda ' . (int)($r['listProduct']['count'] ?? 0) . ' ürün'],
      'Kategoriler' => ['{ listCategory { id } }', fn($r) => count($r['listCategory'] ?? []) . ' kategori'],
      'Ürün etiketleri' => ['{ listProductTag { id } }', fn($r) => count($r['listProductTag'] ?? []) . ' etiket'],
      'Stok lokasyonları' => ['{ listStockLocation { id name } }', fn($r) => count($r['listStockLocation'] ?? []) . ' lokasyon: ' . implode(', ', array_map(fn($x) => (string)$x['name'], array_slice($r['listStockLocation'] ?? [], 0, 3)))],
      'Satış kanalları' => ['{ listSalesChannel { id name } }', fn($r) => implode(', ', array_map(fn($x) => (string)$x['name'], $r['listSalesChannel'] ?? []))],
    ];
    foreach ($kontrol as $ad => [$q, $f]) {
      try { $adim[] = ['ad' => $ad, 'ok' => true, 'not' => $f(iy_graphql($q))]; }
      catch (Throwable $e) { $adim[] = ['ad' => $ad, 'ok' => false, 'not' => $e->getMessage()]; $ok = false; }
    }
  }
  $r = ['ok' => $ok, 'zaman' => date('Y-m-d H:i'), 'adimlar' => $adim,
        'not' => $ok ? 'Okuma izinleri tamam. Yazma izni (ürün açma, görsel) ilk gönderimde doğrulanır.' : 'Eksik izin ya da yanlış anahtar: ikas\'taki özel uygulamanın izinlerini kontrol edin.'];
  ikas_ayar_yaz('ikas_yaz_test', json_encode($r, JSON_UNESCAPED_UNICODE));
  if (!$ok) ikas_ayar_yaz('ikas_yaz_acik', '0');
  return $r;
}

/* ---------- yazma adimlari ---------- */
/** Etiket adlarini id'ye cevirir; olmayani acar. */
function iy_etiket_idleri(array $adlar): array {
  $o = [];
  foreach ($adlar as $ad) {
    $ad = trim((string)$ad); if ($ad === '') continue;
    $var = iy_graphql('query($n:String){ listProductTag(name:{eq:$n}) { id name } }', ['n' => $ad])['listProductTag'] ?? [];
    $id = null; foreach ($var as $t) if (ikas_norm((string)$t['name']) === ikas_norm($ad)) { $id = $t['id']; break; }
    $id ??= iy_graphql('mutation($i:ProductTagInput!){ saveProductTag(input:$i) { id } }', ['i' => ['name' => $ad]], false)['saveProductTag']['id'] ?? null;
    if ($id) $o[] = (string)$id;
  }
  return array_values(array_unique($o));
}

function iy_stok_lokasyonu(): ?string {
  $l = iy_graphql('{ listStockLocation { id name type } }')['listStockLocation'] ?? [];
  return $l ? (string)$l[0]['id'] : null;
}

/** REST gorsel yukleme (UploadProductImageInput: variantIds, base64|url, order, isMain). */
function iy_gorsel_yukle(string $varyantId, string $dosya, int $sira, bool $ana): void {
  $b64 = base64_encode((string)file_get_contents($dosya));
  $govde = (string)json_encode(['productImage' => ['variantIds' => [$varyantId], 'base64' => $b64, 'order' => $sira, 'isMain' => $ana]]);
  for ($d = 1; $d <= 2; $d++) {
    [$kod, $yanit, $hata] = iy_http(IY_GORSEL_URL, ['Content-Type: application/json', 'Accept: application/json', 'Authorization: Bearer ' . iy_token($d > 1)], $govde, 120);
    if ($kod === 401 && $d === 1) continue;
    if ($hata !== '') throw new IkasHata('ağ hatası');
    if ($kod >= 200 && $kod < 300) return;
    $j = json_decode($yanit, true);
    throw new IkasHata('HTTP ' . $kod . (is_array($j) && !empty($j['message']) ? ': ' . mb_substr((string)$j['message'], 0, 150) : ''));
  }
}
