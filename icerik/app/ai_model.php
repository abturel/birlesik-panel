<?php
/**
 * Merkezi OpenAI metin/gorsel modeli (Ahmet, 18.12.2026 — "gpt-5-mini has been deprecated" hatasi sonrasi).
 *  - Tek ayar: ikas_ayar 'ai_model_genel' (Ayarlar sayfasindan acilir liste; liste OpenAI /v1/models'ten). Kodda model adi sabit yazilmaz.
 *  - Tum sunucu tarafi OpenAI cagrilari ky_openai_yanit() ile: secili model kaldirilmissa sirayla yedek modele gecer,
 *    calisan modeli ayara yazar ve panelde Turkce uyari birakir (ai_model_uyari). Ham JSON hata kullaniciya gosterilmez.
 *  - Tarayicidan cagri yapan eski moduller (blog, meta, trendyol, ikas) modeli ai-model.php?api=model'den alir.
 */
require_once __DIR__ . '/ikas.php';
require_once __DIR__ . '/ai_engine.php';

const KY_AI_VARSAYILAN = 'gpt-5.4-mini';                                  // 18.12.2026: erisilebilen guncel mini (metin + gorsel)
const KY_AI_YEDEKLER = ['gpt-5.4-mini', 'gpt-4.1-mini', 'gpt-4o-mini', 'gpt-5.4-nano'];
const KY_AI_LISTE_SURE = 12 * 3600;                                         // model listesi onbellegi

function ky_ai_model(): string {
  $m = trim((string)ikas_ayar('ai_model_genel', ''));
  return preg_match('/^[a-z0-9][a-z0-9.\-]{2,60}$/i', $m) ? $m : KY_AI_VARSAYILAN;
}
function ky_ai_model_yaz(string $m): void {
  if (!preg_match('/^[a-z0-9][a-z0-9.\-]{2,60}$/i', $m)) throw new RuntimeException('Model adı geçersiz.');
  ikas_ayar_yaz('ai_model_genel', $m);
}
/** Son otomatik gecis uyarisi (Ayarlar'da ve ilgili ekranlarda gosterilir). */
function ky_ai_uyari(): ?array { $u = json_decode((string)ikas_ayar('ai_model_uyari', ''), true); return is_array($u) ? $u : null; }
function ky_ai_uyari_sil(): void { ikas_ayar_yaz('ai_model_uyari', null); }

/** OpenAI saglayicisi + anahtar (Ayarlar → Merkezi AI motoru). */
function ky_ai_saglayici(): array {
  $slug = (string)ikas_ayar('ue_ai_saglayici', 'openai');
  $st = db()->prepare('SELECT * FROM ai_providers WHERE slug = ? AND is_active = 1'); $st->execute([$slug]);
  $p = $st->fetch(PDO::FETCH_ASSOC);
  if (!$p || $p['provider_type'] !== 'openai') throw new RuntimeException('AI sağlayıcısı (OpenAI) bulunamadı: Ayarlar › Ürün & İçerik › Yapay zekâ anahtarları');
  $key = ai_decrypt($p['api_key_enc'] ?? '');
  if ($key === '') throw new RuntimeException('OpenAI anahtarı girilmemiş: Ayarlar › Ürün & İçerik › Yapay zekâ anahtarları');
  return [$p, $key];
}
function ky_ai_taban(array $p): string { return rtrim($p['base_url'] ?: 'https://api.openai.com', '/'); }

/** Ham HTTP: [kod, json|null, ham govde]. Anahtar hicbir yere yazilmaz. */
function ky_ai_http(string $url, string $key, ?array $govde, int $sure): array {
  $ch = curl_init($url);
  $h = ['Authorization: Bearer ' . $key];
  $o = [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $sure, CURLOPT_CONNECTTIMEOUT => 15];
  if ($govde !== null) { $h[] = 'Content-Type: application/json'; $o[CURLOPT_POST] = true; $o[CURLOPT_POSTFIELDS] = json_encode($govde, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
  $o[CURLOPT_HTTPHEADER] = $h;
  if (defined('IKAS_CA_FILE') && IKAS_CA_FILE && is_file(IKAS_CA_FILE)) $o[CURLOPT_CAINFO] = IKAS_CA_FILE;
  curl_setopt_array($ch, $o);
  $b = curl_exec($ch); $kod = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $hata = curl_error($ch); curl_close($ch);
  if ($b === false) throw new RuntimeException('Yapay zekâya bağlanılamadı' . (str_contains(strtolower($hata), 'timed out') ? ' (zaman aşımı)' : '') . '. Biraz sonra tekrar deneyin.');
  $j = json_decode((string)$b, true);
  return [$kod, is_array($j) ? $j : null, (string)$b];
}
/** Model kaynakli hata mi (kaldirilmis / bulunamadi / erisim yok / desteklenmiyor)? */
function ky_ai_model_hatasi(int $kod, ?array $j): bool {
  $e = $j['error'] ?? []; $m = strtolower((string)($e['message'] ?? '')); $c = strtolower((string)($e['code'] ?? ''));
  if ($c === 'model_not_found' || str_contains($m, 'deprecated') || str_contains($m, 'does not exist') || str_contains($m, 'model not found')) return true;
  if ($kod === 404 && str_contains($m, 'model')) return true;
  return ($kod === 400 || $kod === 403) && str_contains($m, 'model') && (str_contains($m, 'not supported') || str_contains($m, 'not have access') || str_contains($m, 'unsupported'));
}
/** Kullaniciya gosterilecek Turkce hata (ham JSON yok). */
function ky_ai_hata_metni(int $kod, ?array $j): string {
  $m = (string)($j['error']['message'] ?? '');
  return match (true) {
    $kod === 401 => 'OpenAI anahtarı geçersiz ya da iptal edilmiş. Ayarlar › Ürün & İçerik › Yapay zekâ anahtarları bölümünden anahtarı yenileyin.',
    $kod === 429 => preg_match('/quota|credit|billing/i', $m . ' ' . (string)($j['error']['code'] ?? '')) ? 'OpenAI hesabında kredi kalmamış. platform.openai.com → Settings → Billing bölümünden bakiye ekleyin; sonra tekrar deneyin.' : 'OpenAI şu an çok yoğun ya da istek sınırı doldu. Bir dakika sonra tekrar deneyin.',
    $kod >= 500 => 'OpenAI şu an yanıt veremiyor (' . $kod . '). Birkaç dakika sonra tekrar deneyin.',
    ky_ai_model_hatasi($kod, $j) => 'Seçili yapay zekâ modeli kullanılamıyor ve yedek modeller de çalışmadı. Ayarlar\'dan başka bir model seçin.',
    $kod === 400 => 'Yapay zekâ isteği reddedildi' . ($m !== '' ? ' (' . mb_substr(preg_replace('/\s+/', ' ', $m), 0, 160) . ')' : '') . '.',
    default => 'Yapay zekâ isteği tamamlanamadı (' . $kod . '). Tekrar deneyin.',
  };
}

/** Erisilebilen metin/gorsel sohbet modelleri (onbellekli). [['id','tarih']] yeniden eskiye. */
function ky_ai_modeller(bool $yenile = false): array {
  $c = json_decode((string)ikas_ayar('ai_model_liste', ''), true);
  if (!$yenile && is_array($c) && time() - (int)($c['zaman'] ?? 0) < KY_AI_LISTE_SURE && !empty($c['liste'])) return $c['liste'];
  [$p, $key] = ky_ai_saglayici();
  [$kod, $j] = ky_ai_http(ky_ai_taban($p) . '/v1/models', $key, null, 30);
  if ($kod !== 200 || !isset($j['data'])) throw new RuntimeException(ky_ai_hata_metni($kod, $j));
  $l = [];
  foreach ($j['data'] as $m) {
    $id = (string)($m['id'] ?? '');
    if (!preg_match('/^(gpt-|o\d)/', $id)) continue;
    if (preg_match('/audio|realtime|tts|transcribe|search|image|embed|instruct|codex|healthcare|live|-\d{4}-\d{2}-\d{2}$|-\d{4}$/i', $id)) continue; // tarihli surumler ve ozel amacli modeller listede yok
    $l[] = ['id' => $id, 'tarih' => date('Y-m-d', (int)($m['created'] ?? 0))];
  }
  usort($l, static fn($a, $b) => [$b['tarih'], $a['id']] <=> [$a['tarih'], $b['id']]);
  ikas_ayar_yaz('ai_model_liste', json_encode(['zaman' => time(), 'liste' => $l]));
  return $l;
}
/** Tarayici modulleri icin gecerli model: secili model listede yoksa (kaldirilmis) yedege gecer, ayara yazar, uyari birakir. */
function ky_ai_model_gecerli(bool $yenile = false): string {
  $m = ky_ai_model();
  try { $var = array_column(ky_ai_modeller($yenile), 'id'); } catch (Throwable $e) { return $m; }
  if (!$var || in_array($m, $var, true)) return $m;
  $y = null;
  foreach (KY_AI_YEDEKLER as $a) if (in_array($a, $var, true)) { $y = $a; break; }
  if (!$y) foreach ($var as $a) if (str_contains($a, 'mini')) { $y = $a; break; }
  if (!$y) return $m;
  ky_ai_model_yaz($y);
  ikas_ayar_yaz('ai_model_uyari', json_encode(['zaman' => date('Y-m-d H:i'), 'eski' => $m, 'yeni' => $y,
    'metin' => '“' . $m . '” modeli artık kullanılamıyor; otomatik olarak “' . $y . '” modeline geçildi. İsterseniz Ayarlar\'dan başka bir model seçin.'], JSON_UNESCAPED_UNICODE));
  return $y;
}
/** Yedek sirasi: secili model, sonra KY_AI_YEDEKLER; liste biliniyorsa yalniz erisilebilenler. */
function ky_ai_aday_modeller(string $secili): array {
  $adaylar = array_values(array_unique(array_merge([$secili], KY_AI_YEDEKLER)));
  try { $var = array_column(ky_ai_modeller(), 'id'); } catch (Throwable $e) { $var = []; }
  if (!$var) return $adaylar;
  $ok = array_values(array_filter($adaylar, static fn($m) => $m === $secili || in_array($m, $var, true)));
  if (count($ok) < 2) foreach ($var as $m) if (str_contains($m, 'mini') && !in_array($m, $ok, true)) { $ok[] = $m; break; } // hicbiri yoksa en yeni mini
  return $ok;
}

/**
 * OpenAI Responses cagrisi (yedekli). $yuk['model'] verilmezse merkezi model. Donus: yanit json; $kullanilan = calisan model.
 * Secili model kaldirilmissa: siradaki yedege gecer, calisan modeli ayara yazar, ai_model_uyari birakir.
 * $modul: ai_logs icin. Hata: RuntimeException (Turkce, kullaniciya gosterilebilir).
 */
function ky_openai_yanit(array $yuk, int $sure, string $gorev, string $modul, ?string &$kullanilan = null, ?array $saglayici = null): array {
  [$p, $key] = $saglayici ?? ky_ai_saglayici();
  $secili = (string)($yuk['model'] ?? '') ?: ky_ai_model();
  $merkezi = ky_ai_model();
  $denenen = []; $son = [0, null];
  foreach (ky_ai_aday_modeller($secili) as $m) {
    $yuk['model'] = $m; $t0 = microtime(true);
    try { [$kod, $j] = ky_ai_http(ky_ai_taban($p) . '/v1/responses', $key, $yuk, $sure); }
    catch (RuntimeException $e) { ky_ai_log($gorev, $p['slug'], $m, $modul, 'error', $e->getMessage(), 0, $t0); throw $e; }
    if ($kod >= 200 && $kod < 300 && is_array($j)) {
      $kullanilan = $m;
      ky_ai_log($gorev, $p['slug'], $m, $modul, 'ok', $denenen ? 'yedek model: ' . implode(', ', $denenen) . ' kullanılamadı' : '', strlen(json_encode($j['output'] ?? '')), $t0);
      if ($denenen && $m !== $merkezi) {
        ky_ai_model_yaz($m);
        ikas_ayar_yaz('ai_model_uyari', json_encode(['zaman' => date('Y-m-d H:i'), 'eski' => $denenen[0], 'yeni' => $m,
          'metin' => '“' . $denenen[0] . '” modeli artık kullanılamıyor; otomatik olarak “' . $m . '” modeline geçildi. İsterseniz Ayarlar\'dan başka bir model seçin.'], JSON_UNESCAPED_UNICODE));
      }
      return $j;
    }
    $mesaj = (string)($j['error']['message'] ?? ''); ky_ai_log($gorev, $p['slug'], $m, $modul, 'error', 'HTTP ' . $kod . ': ' . $mesaj, 0, $t0);
    $son = [$kod, $j];
    if (!ky_ai_model_hatasi($kod, $j)) break; // model disi hata: yedek denemenin anlami yok
    $denenen[] = $m;
  }
  throw new RuntimeException(ky_ai_hata_metni($son[0], $son[1]));
}
/** Yanit metni (output_text). */
function ky_openai_metin(array $j): string {
  $t = $j['output_text'] ?? null;
  if (!$t) foreach ($j['output'] ?? [] as $o) foreach ($o['content'] ?? [] as $c) if (($c['type'] ?? '') === 'output_text') $t = $c['text'];
  return (string)$t;
}
function ky_ai_log(string $gorev, string $sag, string $model, string $modul, string $durum, string $hata, int $n, float $t0): void {
  try { db()->prepare('INSERT INTO ai_logs (task_key,provider_slug,model_name,module,status,error_message,output_chars,response_ms) VALUES (?,?,?,?,?,?,?,?)')
    ->execute([$gorev, $sag, $model, $modul, $durum, mb_substr($hata, 0, 500), $n, (int)((microtime(true) - $t0) * 1000)]); } catch (Throwable $e) {}
}
