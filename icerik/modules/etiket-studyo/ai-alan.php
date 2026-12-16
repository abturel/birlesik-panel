<?php
/* Etiket Studyosu "Dosyadan sablon" (PNG/JPG): yapay zeka metin alanlarini TAHMIN eder, Ahmet onaylar/duzeltir.
   Sunucudaki OpenAI anahtariyla (Ayarlar → Merkezi AI motoru; urun ekleme ile ayni saglayici ve model). Gorsel kaydedilmez, loga yazilmaz. */
require_once __DIR__ . '/../../app/urun_ekle.php';

/** @return array{alanlar: list<array{alan:string,metin:string,x:float,y:float,w:float,h:float}>, notlar:string} */
function es_ai_alan(string $dataUrl): array {
  if (!preg_match('#^data:image/(png|jpeg|webp);base64,([A-Za-z0-9+/=]+)$#', $dataUrl, $m)) throw new InvalidArgumentException('Görsel geçersiz.');
  if (strlen($m[2]) > 3000000) throw new InvalidArgumentException('Görsel çok büyük (en fazla ~2 MB).');
  $bin = base64_decode($m[2], true); $info = $bin !== false ? @getimagesizefromstring($bin) : false;
  if (!$info || $info[0] * $info[1] > 4000000) throw new InvalidArgumentException('Görsel okunamadı.');
  [$prov, $key] = ue_ai_saglayici();
  $model = ue_ayar('ai_model', 'gpt-5-mini');
  $sys = 'Sen bir etiket/baskı şablonu çözümleyicisisin. Görsel 4×4 cm kare bir söz/nişan çikolata etiketi ya da baskı şablonudur. '
    . 'Üzerine kişiye özel yazı gelecek yerleri bul: örnek isimler (gelin, damat), "&" ile yazılmış çift adı, tarih, baş harfler ya da boş bırakılmış yazı alanları. '
    . 'Her alan için kutuyu görselin sol üst köşesine göre 0–1 arası oranla ver (x, y sol üst; w, h genişlik/yükseklik). Süs, çiçek ve çerçeveleri alan sayma. '
    . 'alan: gelin | damat | cift (iki isim tek satırda/blokta) | tarih | bas_harf | sabit (değişmeyen yazı, ör. "Söz", "Hoş geldiniz"). metin: görselde yazan (yoksa boş). Türkçe not yaz.';
  $num = ['type' => 'number'];
  $sema = ['type' => 'object', 'additionalProperties' => false, 'required' => ['alanlar', 'notlar'], 'properties' => [
    'alanlar' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['alan', 'metin', 'x', 'y', 'w', 'h'], 'properties' => [
      'alan' => ['type' => 'string', 'enum' => ['gelin', 'damat', 'cift', 'tarih', 'bas_harf', 'sabit']], 'metin' => ['type' => 'string'], 'x' => $num, 'y' => $num, 'w' => $num, 'h' => $num]]],
    'notlar' => ['type' => 'string']]];
  $yuk = ['model' => $model, 'instructions' => $sys, 'store' => false, 'max_output_tokens' => 2000,
    'input' => [['role' => 'user', 'content' => [['type' => 'input_text', 'text' => 'Bu şablondaki yazı alanlarını bul.'], ['type' => 'input_image', 'image_url' => $dataUrl, 'detail' => 'high']]]],
    'text' => ['format' => ['type' => 'json_schema', 'name' => 'etiket_alan', 'strict' => true, 'schema' => $sema]]];
  $t0 = microtime(true);
  $log = static function (string $durum, string $hata = '', int $n = 0) use ($prov, $model, $t0) {
    try { db()->prepare('INSERT INTO ai_logs (task_key,provider_slug,model_name,module,status,error_message,output_chars,response_ms) VALUES (?,?,?,?,?,?,?,?)')
      ->execute(['etiket_alan', $prov['slug'], $model, 'etiket-studyo', $durum, mb_substr($hata, 0, 500), $n, (int)((microtime(true) - $t0) * 1000)]); } catch (Throwable $e) {}
  };
  set_time_limit(120);
  try { $j = ai_http_json(rtrim($prov['base_url'] ?: 'https://api.openai.com', '/') . '/v1/responses', ['Content-Type: application/json', 'Authorization: Bearer ' . $key], $yuk, 100); }
  catch (Throwable $e) { $log('error', $e->getMessage()); throw new RuntimeException('Yapay zekâ yanıt vermedi: ' . mb_substr($e->getMessage(), 0, 160)); }
  $txt = $j['output_text'] ?? null;
  if (!$txt) foreach ($j['output'] ?? [] as $o) foreach ($o['content'] ?? [] as $c) if (($c['type'] ?? '') === 'output_text') $txt = $c['text'];
  $r = json_decode((string)$txt, true);
  if (!is_array($r) || !is_array($r['alanlar'] ?? null)) { $log('error', 'yanıt okunamadı'); throw new RuntimeException('Yapay zekâ yanıtı okunamadı; tekrar deneyin.'); }
  $log('ok', '', strlen((string)$txt));
  $o = [];
  foreach (array_slice($r['alanlar'], 0, 12) as $a) {
    $c = static fn($v) => max(0.0, min(1.0, (float)$v));
    $x = $c($a['x'] ?? 0); $y = $c($a['y'] ?? 0); $w = min(1 - $x, $c($a['w'] ?? 0)); $h = min(1 - $y, $c($a['h'] ?? 0));
    if ($w < 0.02 || $h < 0.01) continue;
    $o[] = ['alan' => in_array($a['alan'] ?? '', ['gelin', 'damat', 'cift', 'tarih', 'bas_harf', 'sabit'], true) ? $a['alan'] : 'sabit',
      'metin' => mb_substr(trim((string)($a['metin'] ?? '')), 0, 120), 'x' => $x, 'y' => $y, 'w' => $w, 'h' => $h];
  }
  return ['alanlar' => $o, 'notlar' => mb_substr(trim((string)($r['notlar'] ?? '')), 0, 400)];
}
