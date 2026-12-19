<?php
/**
 * Yurtici Kargo gonderisi + 10x10 termal etiket (Ahmet 19.12.2026). Tablo: kargo_gonderi (migration 022).
 * - Siparis listesinden secilen siparise Yurtici KOPS web servisinde (SOAP, ShippingOrderDispatcherServices) gonderi acilir:
 *   createShipment (kargo anahtari = etiketteki barkod), cancelShipment, queryShipment (baglanti testi / yanitsiz kalan gonderiyi sorgulama).
 * - Ayarlar (ikas_ayar): kargo_ortam test|canli; kullanici/sifre odeme tipine gore (gonderici ödemeli zorunlu, alici ödemeli istege bagli;
 *   ai_encrypt ile sifreli, yanitlarda donmez); kargo_cari_kod; kargo_gonderici (JSON); kargo_desi; kargo_test_{gk,ak} (son test).
 * - Test ortami: Yurtici'nin test sunucusu + YKTEST/YK; alicinin adi/telefonu/adresi YERINE sahte bilgi gider (il/ilce gercek).
 * - Gelistirme kopyasinda (ky_gelistirme) HICBIR istek Yurtici'ye gitmez: yerlesik sahte sunucu yanit verir (ortam 'sahte').
 *   CLI testinde $GLOBALS['YK_SAHTE_HTTP'] = fn(string $islem, array $alanlar): string (SOAP yaniti) ile degistirilebilir.
 * - Musteri adi/telefonu/adresi loglara yazilmaz; hata kaydinda yalniz Yurtici mesaji tutulur.
 */
require_once __DIR__ . '/ikas.php';
require_once __DIR__ . '/ai_engine.php';
require_once __DIR__ . '/folyo.php';
require_once __DIR__ . '/kargo_haric.php';

const YK_NS = 'http://yurticikargo.com.tr/ShippingOrderDispatcherServices';
const YK_YOL = '/KOPSWebServices/ShippingOrderDispatcherServices';
/** Adresler sirayla denenir; ilk calisan bağlantı testinde kaydedilir (kargo_url_{ortam}). http yedegi sifreyi sifresiz tasir: yalniz https olmazsa. */
const YK_ADRES = [
  'canli' => ['https://ws.yurticikargo.com' . YK_YOL, 'http://webservices.yurticikargo.com:8080' . YK_YOL],
  'test' => ['https://testws.yurticikargo.com' . YK_YOL, 'http://testwebservices.yurticikargo.com:9090' . YK_YOL],
];
const YK_TEST_KULLANICI = ['YKTEST', 'YK'];
const YK_ODEME = ['gonderici' => 'Gönderici ödemeli', 'alici' => 'Alıcı ödemeli'];

const KG_ILLER = ['Adana', 'Adıyaman', 'Afyonkarahisar', 'Ağrı', 'Aksaray', 'Amasya', 'Ankara', 'Antalya', 'Ardahan', 'Artvin', 'Aydın', 'Balıkesir',
  'Bartın', 'Batman', 'Bayburt', 'Bilecik', 'Bingöl', 'Bitlis', 'Bolu', 'Burdur', 'Bursa', 'Çanakkale', 'Çankırı', 'Çorum', 'Denizli', 'Diyarbakır',
  'Düzce', 'Edirne', 'Elazığ', 'Erzincan', 'Erzurum', 'Eskişehir', 'Gaziantep', 'Giresun', 'Gümüşhane', 'Hakkari', 'Hatay', 'Iğdır', 'Isparta',
  'İstanbul', 'İzmir', 'Kahramanmaraş', 'Karabük', 'Karaman', 'Kars', 'Kastamonu', 'Kayseri', 'Kilis', 'Kırıkkale', 'Kırklareli', 'Kırşehir', 'Kocaeli',
  'Konya', 'Kütahya', 'Malatya', 'Manisa', 'Mardin', 'Mersin', 'Muğla', 'Muş', 'Nevşehir', 'Niğde', 'Ordu', 'Osmaniye', 'Rize', 'Sakarya', 'Samsun',
  'Şanlıurfa', 'Siirt', 'Sinop', 'Şırnak', 'Sivas', 'Tekirdağ', 'Tokat', 'Trabzon', 'Tunceli', 'Uşak', 'Van', 'Yalova', 'Yozgat', 'Zonguldak'];

/* ---------------- Ayarlar ---------------- */

function kg_ortam(): string {
  if (ky_gelistirme()) return 'sahte';
  return ikas_ayar('kargo_ortam', 'test') === 'canli' ? 'canli' : 'test';
}
function kg_kullanici(string $odeme): array {
  $o = $odeme === 'alici' ? 'ak' : 'gk';
  return [ai_decrypt(ikas_ayar("kargo_{$o}_kul_enc", '')), ai_decrypt(ikas_ayar("kargo_{$o}_sifre_enc", ''))];
}
function kg_tanimli(string $odeme): bool { [$k, $s] = kg_kullanici($odeme); return $k !== '' && $s !== ''; }
/** Bu odeme tipiyle gonderi acilabilir mi (test ortaminda YKTEST her iki tip icin kullanilir). */
function kg_odeme_acik(string $odeme): bool { return kg_ortam() !== 'canli' || kg_tanimli($odeme); }

function kg_gonderici(): array {
  $j = json_decode((string)ikas_ayar('kargo_gonderici', ''), true);
  $j = is_array($j) ? $j : [];
  $o = [];
  foreach (['unvan', 'tel', 'adres', 'ilce', 'il'] as $k) $o[$k] = trim((string)($j[$k] ?? ''));
  return $o;
}
function kg_desi(): float { $d = (float)ikas_ayar('kargo_desi', '1'); return $d > 0 && $d <= 500 ? $d : 1.0; }
function kg_test_sonucu(string $odeme): ?array { $j = json_decode((string)ikas_ayar('kargo_test_' . ($odeme === 'alici' ? 'ak' : 'gk'), ''), true); return is_array($j) ? $j : null; }
function kg_maske(string $s): string { return $s === '' ? '' : mb_substr($s, 0, 2) . str_repeat('•', 5); }

function kg_durum(): array {
  $kul = [];
  foreach (['gonderici', 'alici'] as $od) { [$k] = kg_kullanici($od); $kul[$od] = ['tanimli' => kg_tanimli($od), 'maske' => kg_maske($k), 'test' => kg_test_sonucu($od), 'acik' => kg_odeme_acik($od)]; }
  $g = kg_gonderici();
  $eksik = [];
  if ($g['unvan'] === '') $eksik[] = 'gönderici ünvanı';
  if ($g['tel'] === '') $eksik[] = 'gönderici telefonu';
  if (kg_ortam() === 'canli' && !kg_tanimli('gonderici')) $eksik[] = 'gönderici ödemeli kullanıcı adı/şifre';
  return ['ortam' => kg_ortam(), 'ortam_ayar' => ikas_ayar('kargo_ortam', 'test') === 'canli' ? 'canli' : 'test', 'gelistirme' => ky_gelistirme(),
          'kullanici' => $kul, 'cari_kod' => (string)ikas_ayar('kargo_cari_kod', ''), 'gonderici' => $g, 'desi' => kg_desi(),
          'eksik' => $eksik, 'hazir' => !$eksik, 'iller' => KG_ILLER, 'kaydeden' => (string)ikas_ayar('kargo_kaydeden', '')];
}

function kg_ayar_kaydet(array $b, string $kim): void {
  $ortam = ($b['ortam'] ?? 'test') === 'canli' ? 'canli' : 'test';
  if ($ortam === 'canli' && !ky_gelistirme()) {
    $yeniGk = trim((string)($b['gk_kul'] ?? '')) !== '';
    if (!kg_tanimli('gonderici') && !$yeniGk) throw new RuntimeException('Canlıya geçmek için önce gönderici ödemeli kullanıcı adı ve şifresini girin.');
  }
  foreach (['gk' => 'Gönderici ödemeli', 'ak' => 'Alıcı ödemeli'] as $o => $ad) {
    $k = trim((string)($b[$o . '_kul'] ?? '')); $s = (string)($b[$o . '_sifre'] ?? '');
    if ($k === '' && $s === '') continue; // degismedi
    if ($k === '' || trim($s) === '') throw new RuntimeException("$ad: kullanıcı adı ve şifre birlikte girilmeli.");
    if (!preg_match('/^[\p{L}0-9._@\-]{2,60}$/u', $k)) throw new RuntimeException("$ad: kullanıcı adı geçersiz.");
    if (mb_strlen($s) > 100) throw new RuntimeException("$ad: şifre çok uzun.");
    ikas_ayar_yaz("kargo_{$o}_kul_enc", ai_encrypt($k));
    ikas_ayar_yaz("kargo_{$o}_sifre_enc", ai_encrypt($s));
    ikas_ayar_yaz("kargo_test_$o", null);
  }
  $g = (array)($b['gonderici'] ?? []);
  $temiz = static fn($v, int $n) => mb_substr(trim(preg_replace('/\s+/u', ' ', (string)$v)), 0, $n);
  $gon = ['unvan' => $temiz($g['unvan'] ?? '', 80), 'tel' => $temiz($g['tel'] ?? '', 20), 'adres' => $temiz($g['adres'] ?? '', 200),
          'ilce' => $temiz($g['ilce'] ?? '', 40), 'il' => $temiz($g['il'] ?? '', 40)];
  if ($gon['il'] !== '' && !in_array($gon['il'], KG_ILLER, true)) throw new RuntimeException('Gönderici ili listeden seçilmeli.');
  ikas_ayar_yaz('kargo_gonderici', json_encode($gon, JSON_UNESCAPED_UNICODE));
  $cari = $temiz($b['cari_kod'] ?? '', 30);
  if ($cari !== '' && !preg_match('/^[A-Za-z0-9\-]{1,30}$/', $cari)) throw new RuntimeException('Cari kod yalnız harf/rakam olmalı.');
  ikas_ayar_yaz('kargo_cari_kod', $cari);
  $desi = (float)str_replace(',', '.', (string)($b['desi'] ?? '1'));
  if ($desi <= 0 || $desi > 500) throw new RuntimeException('Varsayılan desi 0–500 arasında olmalı.');
  ikas_ayar_yaz('kargo_desi', rtrim(rtrim(number_format($desi, 2, '.', ''), '0'), '.'));
  ikas_ayar_yaz('kargo_ortam', $ortam);
  ikas_ayar_yaz('kargo_kaydeden', $kim . ' · ' . date('Y-m-d H:i'));
}
function kg_kullanici_sil(string $odeme): void {
  $o = $odeme === 'alici' ? 'ak' : 'gk';
  foreach (["kargo_{$o}_kul_enc", "kargo_{$o}_sifre_enc", "kargo_test_$o"] as $k) ikas_ayar_yaz($k, null);
  if ($o === 'gk') ikas_ayar_yaz('kargo_ortam', 'test');
}

/* ---------------- SOAP ---------------- */

function kg_xml(string $s): string { return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/** Alanlar ['ad' => deger | ['ad' => deger,...]] -> XML (sira korunur). */
function kg_xml_alanlar(array $a): string {
  $x = '';
  foreach ($a as $k => $v) $x .= '<' . $k . '>' . (is_array($v) ? kg_xml_alanlar($v) : kg_xml((string)$v)) . '</' . $k . '>';
  return $x;
}

/** Ham SOAP cagrisi. Donus: ['xml' => string]. Hata: RuntimeException (mesajda kullanici bilgisi yok). */
function kg_soap(string $islem, array $alanlar, ?string $ortam = null): string {
  $ortam ??= kg_ortam();
  if (isset($GLOBALS['YK_SAHTE_HTTP']) && is_callable($GLOBALS['YK_SAHTE_HTTP'])) return (string)($GLOBALS['YK_SAHTE_HTTP'])($islem, $alanlar);
  if ($ortam === 'sahte' || ky_gelistirme()) return kg_sahte_sunucu($islem, $alanlar);
  $govde = '<?xml version="1.0" encoding="UTF-8"?><soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ship="' . YK_NS . '">'
    . '<soapenv:Header/><soapenv:Body><ship:' . $islem . '>' . kg_xml_alanlar($alanlar) . '</ship:' . $islem . '></soapenv:Body></soapenv:Envelope>';
  $kayitli = (string)ikas_ayar('kargo_url_' . $ortam, '');
  $adresler = YK_ADRES[$ortam];
  if ($kayitli !== '' && in_array($kayitli, $adresler, true)) $adresler = array_values(array_unique([$kayitli, ...$adresler]));
  $son = '';
  foreach ($adresler as $url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $govde, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 40,
      CURLOPT_HTTPHEADER => ['Content-Type: text/xml; charset=utf-8', 'SOAPAction: ""']]);
    if (defined('IKAS_CA_FILE') && IKAS_CA_FILE && is_file(IKAS_CA_FILE)) curl_setopt($ch, CURLOPT_CAINFO, IKAS_CA_FILE);
    $yanit = curl_exec($ch); $kod = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $hata = curl_errno($ch); curl_close($ch);
    if ($yanit !== false && $kod > 0 && str_contains((string)$yanit, 'Envelope')) {
      if ($kayitli !== $url) ikas_ayar_yaz('kargo_url_' . $ortam, $url);
      return (string)$yanit;
    }
    // Baglanti kurulamadiysa (istek gitmedi) siradakine gec; istek gidip anlamsiz yanit geldiyse tekrar deneme (cift gonderi olmasin)
    $son = $hata ? 'bağlantı kurulamadı (' . $hata . ')' : 'beklenmeyen yanıt (HTTP ' . $kod . ')';
    if (!$hata || !in_array($hata, [6, 7, 28, 35, 60], true) || ($hata === 28 && $islem === 'createShipment')) break;
  }
  throw new RuntimeException('Yurtiçi\'ne ulaşılamadı: ' . $son . '.');
}

/** SOAP yanitindan duz alanlar: ilk gorulen outFlag/outResult/errCode/errMessage/jobId/... ve detay listesi. */
function kg_yanit(string $xml): array {
  $d = new DOMDocument();
  if (!@$d->loadXML($xml, LIBXML_NONET)) throw new RuntimeException('Yurtiçi yanıtı okunamadı.');
  $xp = new DOMXPath($d);
  $tek = static function (string $ad, ?DOMNode $kok = null) use ($xp): string {
    $n = $xp->query('.//*[local-name()="' . $ad . '"]', $kok ?? $xp->document->documentElement);
    return $n && $n->length ? trim($n->item(0)->textContent) : '';
  };
  $o = [];
  foreach (['outFlag', 'outResult', 'errCode', 'errMessage', 'jobId', 'count', 'faultstring'] as $k) $o[$k] = $tek($k);
  $o['detay'] = [];
  foreach ($xp->query('//*[local-name()="shippingOrderDetailVO" or local-name()="shippingCancelDetailVO" or local-name()="shippingDeliveryDetailVO"]') as $n) {
    $r = [];
    foreach (['cargoKey', 'invoiceKey', 'errCode', 'errMessage', 'operationCode', 'operationMessage', 'operationStatus', 'jobId', 'docId'] as $k) $r[$k] = $tek($k, $n);
    $o['detay'][] = $r;
  }
  return $o;
}
/** Yurtici hata metni (varsa). Basari: ''. outFlag 0 + "Başarılı" yine de detayda hata saklayabilir. */
function kg_hata(array $y): string {
  if ($y['faultstring'] !== '') return $y['faultstring'];
  foreach ($y['detay'] as $r) if ($r['errCode'] !== '' && $r['errCode'] !== '0') return trim($r['errMessage'] . ' (' . $r['errCode'] . ')');
  if ($y['outFlag'] !== '' && $y['outFlag'] !== '0') return trim(($y['errMessage'] ?: $y['outResult']) . ($y['errCode'] !== '' && $y['errCode'] !== '0' ? ' (' . $y['errCode'] . ')' : ''));
  if ($y['outFlag'] === '' && !$y['detay']) return 'Yurtiçi yanıtı beklenmeyen biçimde.';
  return '';
}

function kg_kimlik(string $odeme, string $ortam): array {
  if ($ortam !== 'canli') return YK_TEST_KULLANICI;
  [$k, $s] = kg_kullanici($odeme);
  if ($k === '' || $s === '') throw new RuntimeException(YK_ODEME[$odeme] . ' için Yurtiçi kullanıcı adı/şifresi girilmedi (Ayarlar › Kargo).');
  return [$k, $s];
}

/** Zararsiz baglanti testi: girilen kullanici/sifreyle CANLI sunucuda var olmayan bir anahtari sorgular (gonderi acmaz; ortam test olsa da
 *  kendi bilgileriniz denensin diye). Kullanici/sifre hataliysa Yurtici bunu soyler. Gelistirme kopyasinda sahte sunucu. */
function kg_test(string $odeme): array {
  $ortam = ky_gelistirme() ? 'sahte' : 'canli';
  $zaman = date('Y-m-d H:i');
  try {
    if (!kg_tanimli($odeme)) throw new RuntimeException('Önce kullanıcı adı ve şifreyi girip kaydedin.');
    [$k, $s] = kg_kimlik($odeme, $ortam);
    $y = kg_yanit(kg_soap('queryShipment', ['wsUserName' => $k, 'wsPassword' => $s, 'wsLanguage' => 'TR', 'keys' => 'KYBAGLANTITESTI0', 'keyType' => '0',
      'addHistoricalData' => 'false', 'onlyTracking' => 'false'], $ortam));
    $mesaj = implode(' · ', array_unique(array_filter(array_map('trim', [$y['outResult'], $y['errMessage'], ...array_map(static fn($r) => $r['errMessage'] ?: $r['operationMessage'], $y['detay'])]), 'strlen')));
    $yetki = (bool)preg_match('/şifre|sifre|kullanıcı|kullanici|yetki|password|user|auth|login/iu', $mesaj) && !preg_match('/bulunama|not found|kayıt yok/iu', $mesaj);
    $ok = !$yetki && $y['faultstring'] === '';
    $not = $ok ? 'Kullanıcı adı ve şifre kabul edildi (deneme sorgusu: ' . ($mesaj ?: 'yanıt alındı') . ').' : 'Yurtiçi kabul etmedi: ' . ($mesaj ?: $y['faultstring']);
  } catch (RuntimeException $e) { $ok = false; $not = $e->getMessage(); }
  $r = ['ok' => $ok, 'zaman' => $zaman, 'ortam' => $ortam, 'not' => mb_substr($not, 0, 300)];
  ikas_ayar_yaz('kargo_test_' . ($odeme === 'alici' ? 'ak' : 'gk'), json_encode($r, JSON_UNESCAPED_UNICODE));
  return $r;
}

/** Gelistirme kopyasi: Yurtici'ye gitmeyen sahte sunucu (yanit bicimi gercekle ayni alan adlari). Aciklama 'HATA' iceriyorsa hata dondurur. */
function kg_sahte_sunucu(string $islem, array $a): string {
  $ns = YK_NS;
  $sar = static fn(string $ic) => '<?xml version="1.0" encoding="UTF-8"?><S:Envelope xmlns:S="http://schemas.xmlsoap.org/soap/envelope/"><S:Body><ns2:' . $islem
    . 'Response xmlns:ns2="' . $ns . '"><' . 'ShippingOrderResultVO>' . $ic . '</ShippingOrderResultVO></ns2:' . $islem . 'Response></S:Body></S:Envelope>';
  if ($islem === 'createShipment') {
    $vo = $a['ShippingOrderVO'] ?? []; $key = (string)($vo['cargoKey'] ?? '');
    if (str_contains($key, 'HATA') || str_contains((string)($vo['description'] ?? ''), 'HATA'))
      return $sar('<outFlag>1</outFlag><outResult>Hata</outResult><count>1</count><shippingOrderDetailVO><cargoKey>' . kg_xml($key) . '</cargoKey><errCode>60020</errCode><errMessage>Alıcı adresi geçersiz (sahte)</errMessage></shippingOrderDetailVO>');
    return $sar('<outFlag>0</outFlag><outResult>Başarılı</outResult><count>1</count><jobId>' . random_int(100000, 999999) . '</jobId><shippingOrderDetailVO><cargoKey>' . kg_xml($key) . '</cargoKey><invoiceKey>' . kg_xml((string)($vo['invoiceKey'] ?? '')) . '</invoiceKey><errCode>0</errCode></shippingOrderDetailVO>');
  }
  if ($islem === 'cancelShipment')
    return $sar('<outFlag>0</outFlag><outResult>Başarılı</outResult><count>1</count><shippingCancelDetailVO><cargoKey>' . kg_xml((string)($a['cargoKeys'] ?? '')) . '</cargoKey><operationCode>1</operationCode><operationMessage>İptal edildi</operationMessage><operationStatus>CNL</operationStatus><errCode>0</errCode></shippingCancelDetailVO>');
  if ($islem === 'queryShipment') {
    $key = (string)($a['keys'] ?? '');
    if (str_starts_with($key, 'KYBAGLANTI')) return $sar('<outFlag>0</outFlag><outResult>Başarılı</outResult><count>1</count><shippingDeliveryDetailVO><cargoKey>' . kg_xml($key) . '</cargoKey><errCode>82519</errCode><errMessage>Kayıt bulunamadı</errMessage></shippingDeliveryDetailVO>');
    return $sar('<outFlag>0</outFlag><outResult>Başarılı</outResult><count>1</count><shippingDeliveryDetailVO><cargoKey>' . kg_xml($key) . '</cargoKey><operationCode>0</operationCode><operationMessage>Kargo teslimatı bekleniyor</operationMessage><operationStatus>NOP</operationStatus><errCode>0</errCode></shippingDeliveryDetailVO>');
  }
  return $sar('<outFlag>1</outFlag><outResult>Bilinmeyen işlem</outResult>');
}

/* ---------------- Siparis -> gonderi bilgisi ---------------- */

function kg_norm(string $s): string {
  $s = mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], $s), 'UTF-8');
  return trim(preg_replace('/\s+/u', ' ', strtr($s, ['ı' => 'i', 'ğ' => 'g', 'ü' => 'u', 'ş' => 's', 'ö' => 'o', 'ç' => 'c', 'â' => 'a', 'î' => 'i', 'û' => 'u'])));
}
function kg_il_bul(string $s): string {
  $n = kg_norm($s);
  foreach (KG_ILLER as $il) if (kg_norm($il) === $n) return $il;
  if (in_array($n, ['afyon'], true)) return 'Afyonkarahisar';
  if (in_array($n, ['maras', 'k.maras', 'k. maras'], true)) return 'Kahramanmaraş';
  if (in_array($n, ['urfa'], true)) return 'Şanlıurfa';
  if (in_array($n, ['icel'], true)) return 'Mersin';
  if (in_array($n, ['antep'], true)) return 'Gaziantep';
  return '';
}
function kg_buyuk(string $s): string { return mb_strtoupper(str_replace(['i', 'ı'], ['İ', 'I'], $s), 'UTF-8'); }
function kg_baslik(string $s): string {
  $s = trim(preg_replace('/\s+/u', ' ', $s));
  return $s === '' ? '' : mb_convert_case(mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], $s), 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
}

/**
 * Adres metninden il/ilce ayirir. ikas bicimi: "satir1, satir2, ilce, il, posta". Serbest metinde "ilce / il" ya da metindeki il adi aranir.
 * Donus: [adres (il/ilce cikarilmis), ilce, il]. Bulamazsa ilgili alan bos (kontrol penceresinde secilir).
 */
function kg_adres_ayir(string $metin): array {
  $t = trim(preg_replace('/\s+/u', ' ', $metin));
  if ($t === '') return ['', '', ''];
  $p = array_values(array_filter(array_map('trim', explode(',', $t)), 'strlen'));
  if ($p && preg_match('/^\d{5}$/', end($p))) array_pop($p);
  if (count($p) >= 2 && ($il = kg_il_bul(end($p))) !== '') {
    array_pop($p);
    $ilce = count($p) >= 2 && mb_strlen(end($p)) <= 30 && !preg_match('/\d/', end($p)) ? kg_baslik(array_pop($p)) : '';
    return [implode(', ', $p), $ilce, $il];
  }
  if (preg_match('/^(.*?)[,\s]+([\p{L}. ]{2,30})\s*\/\s*([\p{L}. ]{2,20})\s*\.?$/u', $t, $m) && ($il = kg_il_bul($m[3])) !== '')
    return [trim($m[1], ' ,'), kg_baslik($m[2]), $il];
  $il = '';
  foreach (preg_split('/[\s,\/\-]+/u', $t) as $k) if (($b = kg_il_bul($k)) !== '') $il = $b; // son gecen il
  return [$t, '', $il];
}

/** Telefon: Yurtici icin 10 hane (alan kodu dahil, basta 0 yok). Gecersizse ''. */
function kg_tel(string $t): string {
  $d = preg_replace('/\D/', '', $t);
  if (str_starts_with($d, '90') && strlen($d) === 12) $d = substr($d, 2);
  if (str_starts_with($d, '0') && strlen($d) === 11) $d = substr($d, 1);
  return strlen($d) === 10 ? $d : '';
}
function kg_tel_goster(string $d): string { return strlen($d) === 10 ? '0' . substr($d, 0, 3) . ' ' . substr($d, 3, 3) . ' ' . substr($d, 6, 2) . ' ' . substr($d, 8) : $d; }

/** Aciklama: siparisin cift isimleri ("Ayşe & Mehmet"). */
function kg_cift(string $musteri): string {
  [$a, $b] = folyo_isimler($musteri);
  return mb_substr(trim($a . ($b !== '' ? ' & ' . $b : '')), 0, 100);
}

/** Siparisin urunu icin desi: ikas katalog onbelleginde (Yeni urun ekrani, storage/urun-ekle/onbellek/katalog.json; ikas'a istek atmaz)
 *  urunun desisi varsa o, yoksa null (Ayarlar'daki varsayilan kullanilir). */
function kg_urun_desi(PDO $pdo, int $sid): ?float {
  static $harita = null;
  try {
    if ($harita === null) {
      $harita = [];
      $p = dirname(__DIR__) . '/storage/urun-ekle/onbellek/katalog.json';
      $k = is_file($p) ? json_decode((string)file_get_contents($p), true) : null;
      foreach (is_array($k) ? $k : [] as $u) if (($u['sku'] ?? '') !== '' && (float)($u['desi'] ?? 0) > 0) $harita[(string)$u['sku']] = (float)$u['desi'];
    }
    if (!$harita) return null;
    $q = $pdo->prepare('SELECT iu.sku FROM siparisler s JOIN ikas_urun iu ON iu.id = COALESCE(s.ikas_urun_id, (SELECT x.urun_id FROM ikas_siparis_satir x WHERE x.siparis_id = s.id ORDER BY x.id LIMIT 1)) WHERE s.id = ?');
    $q->execute([$sid]); $sku = (string)$q->fetchColumn();
    return $harita[$sku] ?? null;
  } catch (Throwable $e) { return null; }
}

/** Kontrol penceresi icin taslak: secili siparislerin alici/adres/desi/aciklama onerileri + sorunlar. */
function kg_taslaklar(PDO $pdo, array $ids): array {
  if (!$ids) return [];
  $in = implode(',', array_fill(0, count($ids), '?'));
  $q = $pdo->prepare("SELECT id, siparis_no, musteri_adi, alici_adi, alici_telefon, alici_adres, telefon, adres, urun_tipi FROM siparisler WHERE id IN ($in)");
  $q->execute($ids);
  $aktif = [];
  if (kg_tablo_var($pdo)) { $a = $pdo->prepare("SELECT siparis_id, kargo_anahtari FROM kargo_gonderi WHERE durum = 'aktif' AND siparis_id IN ($in)"); $a->execute($ids); foreach ($a as $r) $aktif[(int)$r['siparis_id']] = $r['kargo_anahtari']; }
  $desi = kg_desi(); $o = [];
  foreach ($q as $s) {
    $adresMetin = trim((string)($s['alici_adres'] ?: $s['adres']));
    [$adres, $ilce, $il] = kg_adres_ayir($adresMetin);
    $t = ['id' => (int)$s['id'], 'siparis_no' => (string)$s['siparis_no'], 'urun' => (string)$s['urun_tipi'],
      'ad' => kg_baslik((string)$s['alici_adi']), 'tel' => kg_tel_goster(kg_tel((string)($s['alici_telefon'] ?: $s['telefon']))),
      'adres' => $adres, 'ilce' => $ilce, 'il' => $il, 'desi' => kg_urun_desi($pdo, (int)$s['id']) ?? $desi, 'parca' => 1,
      'odeme' => 'gonderici', 'aciklama' => kg_cift((string)$s['musteri_adi']), 'mevcut' => $aktif[(int)$s['id']] ?? ''];
    $t['sorun'] = kg_denetle($t);
    $o[] = $t;
  }
  usort($o, static fn($a, $b) => array_search($a['id'], $ids) <=> array_search($b['id'], $ids));
  return $o;
}

/** Yurtici'nin kurallarina gore eksikler (alan => mesaj). */
function kg_denetle(array $t): array {
  $s = [];
  $ad = trim((string)($t['ad'] ?? ''));
  if (mb_strlen($ad) < 5 || preg_match_all('/\p{L}/u', $ad) < 4) $s['ad'] = 'Alıcı adı en az 5 karakter olmalı.';
  if (kg_tel((string)($t['tel'] ?? '')) === '') $s['tel'] = 'Telefon 10 haneli olmalı (5xx…).';
  $adr = trim((string)($t['adres'] ?? ''));
  if (mb_strlen($adr) < 5) $s['adres'] = 'Adres en az 5 karakter olmalı.';
  elseif (mb_strlen($adr) > 200) $s['adres'] = 'Adres en çok 200 karakter olmalı.';
  if (!in_array((string)($t['il'] ?? ''), KG_ILLER, true)) $s['il'] = 'İl seçin.';
  if (mb_strlen(trim((string)($t['ilce'] ?? ''))) < 2) $s['ilce'] = 'İlçe yazın.';
  $d = (float)($t['desi'] ?? 0); if ($d <= 0 || $d > 500) $s['desi'] = 'Desi 0–500.';
  $p = (int)($t['parca'] ?? 0); if ($p < 1 || $p > 20) $s['parca'] = 'Parça 1–20.';
  if (!isset(YK_ODEME[$t['odeme'] ?? ''])) $s['odeme'] = 'Ödeme tipi seçin.';
  elseif (!kg_odeme_acik($t['odeme'])) $s['odeme'] = YK_ODEME[$t['odeme']] . ' için Yurtiçi kullanıcısı girilmedi (Ayarlar › Kargo).';
  if (mb_strlen((string)($t['aciklama'] ?? '')) > 200) $s['aciklama'] = 'Açıklama en çok 200 karakter.';
  return $s;
}

/* ---------------- Gonderi ac / iptal / sorgula ---------------- */

function kg_satir(PDO $pdo, int $gid): ?array { $q = $pdo->prepare('SELECT * FROM kargo_gonderi WHERE id = ?'); $q->execute([$gid]); return $q->fetch() ?: null; }

/**
 * Tek siparis icin Yurtici gonderisi acar. $t: kontrol penceresinden gelen (duzeltilmis) bilgiler.
 * Donus: ['ok'=>bool, 'gonderi_id', 'anahtar', 'hata', 'belirsiz'(yanit alinamadi: Yurtici'de acilmis olabilir)].
 */
function kg_gonderi_ac(PDO $pdo, int $sid, array $t, string $kim): array {
  if (!kg_tablo_var($pdo)) throw new RuntimeException('Kargo tablosu yok (migration 022 uygulanmalı).');
  $q = $pdo->prepare('SELECT id, siparis_no FROM siparisler WHERE id = ?'); $q->execute([$sid]); $sip = $q->fetch();
  if (!$sip) return ['ok' => false, 'hata' => 'Sipariş bulunamadı.'];
  $t = ['ad' => kg_baslik(mb_substr((string)($t['ad'] ?? ''), 0, 120)), 'tel' => (string)($t['tel'] ?? ''), 'adres' => trim(preg_replace('/\s+/u', ' ', (string)($t['adres'] ?? ''))),
        'il' => (string)($t['il'] ?? ''), 'ilce' => kg_baslik(mb_substr((string)($t['ilce'] ?? ''), 0, 60)), 'desi' => round((float)str_replace(',', '.', (string)($t['desi'] ?? 0)), 2),
        'parca' => (int)($t['parca'] ?? 1), 'odeme' => (string)($t['odeme'] ?? 'gonderici'), 'aciklama' => trim(preg_replace('/\s+/u', ' ', (string)($t['aciklama'] ?? '')))];
  if ($s = kg_denetle($t)) return ['ok' => false, 'hata' => implode(' ', $s)];
  $ortam = kg_ortam();
  [$kul, $sif] = kg_kimlik($t['odeme'], $ortam);
  $tel = kg_tel($t['tel']);

  // Ayni siparise ikinci aktif gonderi acilmasin (kilitle + denetle)
  $pdo->beginTransaction();
  $pdo->prepare('SELECT id FROM siparisler WHERE id = ? FOR UPDATE')->execute([$sid]);
  $v = $pdo->prepare("SELECT kargo_anahtari FROM kargo_gonderi WHERE siparis_id = ? AND durum = 'aktif' LIMIT 1"); $v->execute([$sid]);
  if ($var = $v->fetchColumn()) { $pdo->rollBack(); return ['ok' => false, 'hata' => 'Bu siparişin açık gönderisi var (' . $var . ').']; }
  $pdo->prepare("INSERT INTO kargo_gonderi (siparis_id, siparis_no, kargo_anahtari, odeme, ortam, durum, alici_ad, alici_tel, alici_adres, il, ilce, desi, parca, aciklama, olusturan)
    VALUES (?,?,?,?,?,'bekle',?,?,?,?,?,?,?,?,?)")
    ->execute([$sid, (string)$sip['siparis_no'], 'GEC' . bin2hex(random_bytes(6)), $t['odeme'], $ortam, $t['ad'], $tel, $t['adres'], $t['il'], $t['ilce'], $t['desi'], $t['parca'], mb_substr($t['aciklama'], 0, 200), $kim]);
  $gid = (int)$pdo->lastInsertId();
  // Kargo anahtari: KY + yymmdd + id (5) [+ test/sahte: T + 3 rastgele; test sunucusu herkesle ortak]
  $anahtar = 'KY' . date('ymd') . str_pad((string)($gid % 100000), 5, '0', STR_PAD_LEFT) . ($ortam === 'canli' ? '' : 'T' . random_int(100, 999));
  $pdo->prepare('UPDATE kargo_gonderi SET kargo_anahtari = ? WHERE id = ?')->execute([$anahtar, $gid]);
  $pdo->commit();

  $test = $ortam !== 'canli'; // test/sahte: musteri bilgisi Yurtici'ye gitmez
  $vo = ['cargoKey' => $anahtar, 'invoiceKey' => $anahtar,
    'receiverCustName' => $test ? 'Test Alıcı Deneme' : $t['ad'],
    'receiverAddress' => $test ? 'Deneme Mahallesi Test Sokak No 1' : $t['adres'],
    'cityName' => $t['il'], 'townName' => $t['ilce'],
    'receiverPhone1' => $test ? '5000000000' : $tel,
    'desi' => number_format($t['desi'], 2, '.', ''), 'cargoCount' => (string)$t['parca'],
    'description' => $t['aciklama']];
  try {
    $y = kg_yanit(kg_soap('createShipment', ['wsUserName' => $kul, 'wsPassword' => $sif, 'userLanguage' => 'TR', 'ShippingOrderVO' => $vo], $ortam));
  } catch (RuntimeException $e) {
    $belirsiz = str_contains($e->getMessage(), '(28)') || str_contains($e->getMessage(), 'beklenmeyen');
    $pdo->prepare("UPDATE kargo_gonderi SET durum = 'hata', yk_mesaj = ? WHERE id = ?")->execute([mb_substr(($belirsiz ? 'YANITSIZ: ' : '') . $e->getMessage(), 0, 255), $gid]);
    return ['ok' => false, 'gonderi_id' => $gid, 'anahtar' => $anahtar, 'belirsiz' => $belirsiz,
            'hata' => $e->getMessage() . ($belirsiz ? ' Gönderi Yurtiçi\'nde açılmış olabilir: Kargoya verilenler › Hatalılar\'dan "Yurtiçi\'nde sorgula".' : '')];
  }
  $hata = kg_hata($y);
  if ($hata !== '') {
    $pdo->prepare("UPDATE kargo_gonderi SET durum = 'hata', yk_mesaj = ? WHERE id = ?")->execute([mb_substr($hata, 0, 255), $gid]);
    return ['ok' => false, 'gonderi_id' => $gid, 'anahtar' => $anahtar, 'hata' => 'Yurtiçi: ' . $hata];
  }
  $pdo->prepare("UPDATE kargo_gonderi SET durum = 'aktif', yk_is_no = ?, yk_mesaj = ? WHERE id = ?")->execute([mb_substr($y['jobId'], 0, 30), mb_substr($y['outResult'], 0, 255), $gid]);
  kg_gecmis($pdo, $sid, 'kargo', '', $anahtar . ' (' . YK_ODEME[$t['odeme']] . ($ortam !== 'canli' ? ', ' . $ortam : '') . ')');
  return ['ok' => true, 'gonderi_id' => $gid, 'anahtar' => $anahtar];
}

/** Yurtici'de iptal; basarili ya da Yurtici'de hic yoksa (82519) durum 'iptal' olur ve siparis listeye doner. */
function kg_iptal(PDO $pdo, int $gid, string $kim): array {
  $g = kg_satir($pdo, $gid);
  if (!$g || !in_array($g['durum'], ['aktif', 'hata'], true)) return ['ok' => false, 'hata' => 'Gönderi bulunamadı ya da zaten kapalı.'];
  [$kul, $sif] = kg_kimlik($g['odeme'], $g['ortam']);
  $y = kg_yanit(kg_soap('cancelShipment', ['wsUserName' => $kul, 'wsPassword' => $sif, 'userLanguage' => 'TR', 'cargoKeys' => $g['kargo_anahtari']], $g['ortam']));
  $hata = kg_hata($y);
  $yok = (bool)preg_match('/82519|bulunama/iu', $hata);
  if ($hata !== '' && !$yok) return ['ok' => false, 'hata' => 'Yurtiçi iptal etmedi: ' . $hata . ' (Kargo şubeye teslim edildiyse iptal edilemez.)'];
  $pdo->prepare("UPDATE kargo_gonderi SET durum = 'iptal', kapatan = ?, kapatma = NOW(), yk_mesaj = ? WHERE id = ?")->execute([$kim, $yok ? 'Yurtiçi\'nde kayıt yok' : 'İptal edildi', $gid]);
  if ($g['siparis_id']) kg_gecmis($pdo, (int)$g['siparis_id'], 'kargo', $g['kargo_anahtari'], 'iptal');
  return ['ok' => true];
}

/** Yanitsiz/hatali kalan gonderiyi Yurtici'de sorgular: varsa aktif yapar. */
function kg_sorgula(PDO $pdo, int $gid): array {
  $g = kg_satir($pdo, $gid);
  if (!$g || $g['durum'] !== 'hata') return ['ok' => false, 'hata' => 'Yalnız hatalı gönderi sorgulanır.'];
  [$kul, $sif] = kg_kimlik($g['odeme'], $g['ortam']);
  $y = kg_yanit(kg_soap('queryShipment', ['wsUserName' => $kul, 'wsPassword' => $sif, 'wsLanguage' => 'TR', 'keys' => $g['kargo_anahtari'], 'keyType' => '0',
    'addHistoricalData' => 'false', 'onlyTracking' => 'false'], $g['ortam']));
  $hata = kg_hata($y);
  if ($hata === '' && $y['detay']) {
    $v = $pdo->prepare("SELECT 1 FROM kargo_gonderi WHERE siparis_id = ? AND durum = 'aktif' AND id <> ?"); $v->execute([$g['siparis_id'], $gid]);
    if ($v->fetchColumn()) return ['ok' => false, 'hata' => 'Yurtiçi\'nde kayıtlı, ama siparişin başka açık gönderisi de var: birini iptal edin.'];
    $pdo->prepare("UPDATE kargo_gonderi SET durum = 'aktif', yk_mesaj = 'Sorgu: Yurtiçi\'nde kayıtlı' WHERE id = ?")->execute([$gid]);
    return ['ok' => true, 'bulundu' => true];
  }
  if (preg_match('/82519|bulunama/iu', $hata)) {
    $pdo->prepare("UPDATE kargo_gonderi SET durum = 'iptal', kapatma = NOW(), yk_mesaj = 'Yurtiçi\'nde kayıt yok (açılmamış)' WHERE id = ?")->execute([$gid]);
    return ['ok' => true, 'bulundu' => false];
  }
  return ['ok' => false, 'hata' => 'Yurtiçi: ' . $hata];
}

function kg_gecmis(PDO $pdo, int $sid, string $alan, string $eski, string $yeni): void {
  try {
    $pdo->prepare('INSERT INTO siparis_gecmis (siparis_id, kullanici_id, kullanici_adi, degisen_alan, eski_deger, yeni_deger) VALUES (?,?,?,?,?,?)')
        ->execute([$sid, (int)($_SESSION['uid'] ?? 0), (string)($_SESSION['kadi'] ?? ''), $alan, $eski, $yeni]);
  } catch (Throwable $e) {}
}

/** Kargoya verilenler: aktif + hatali (+ son 30 gunun iptal/arsivi). Siparisi silinmis (Gonderilenlere tasinmis) aktif gonderi arsive cekilir. */
function kg_liste(PDO $pdo): array {
  if (!kg_tablo_var($pdo)) return [];
  $pdo->exec("UPDATE kargo_gonderi g LEFT JOIN siparisler s ON s.id = g.siparis_id SET g.durum = 'arsiv', g.kapatma = COALESCE(g.kapatma, NOW())
    WHERE g.durum = 'aktif' AND s.id IS NULL");
  $q = $pdo->query("SELECT g.id, g.siparis_id, g.siparis_no, g.kargo_anahtari, g.odeme, g.ortam, g.durum, g.alici_ad, g.il, g.ilce, g.desi, g.parca, g.aciklama,
      g.yk_mesaj, g.basim, g.olusturan, g.olusturma, g.kapatan, g.kapatma, s.urun_tipi
    FROM kargo_gonderi g LEFT JOIN siparisler s ON s.id = g.siparis_id
    WHERE g.durum IN ('aktif','hata') OR (g.durum IN ('iptal','arsiv') AND g.olusturma >= NOW() - INTERVAL 30 DAY)
    ORDER BY FIELD(g.durum,'hata','aktif','arsiv','iptal'), g.id DESC LIMIT 500");
  return array_map(static function ($r) {
    return ['id' => (int)$r['id'], 'siparis_id' => $r['siparis_id'] === null ? null : (int)$r['siparis_id'], 'siparis_no' => $r['siparis_no'], 'anahtar' => $r['kargo_anahtari'],
      'odeme' => $r['odeme'], 'ortam' => $r['ortam'], 'durum' => $r['durum'], 'alici' => $r['alici_ad'], 'il' => $r['il'], 'ilce' => $r['ilce'],
      'desi' => (float)$r['desi'], 'parca' => (int)$r['parca'], 'aciklama' => $r['aciklama'], 'mesaj' => $r['yk_mesaj'], 'basim' => (int)$r['basim'],
      'olusturan' => $r['olusturan'], 'olusturma' => $r['olusturma'], 'kapatan' => $r['kapatan'], 'kapatma' => $r['kapatma'], 'urun' => (string)$r['urun_tipi']];
  }, $q->fetchAll());
}

/* ---------------- Etiket: Code 128 (B) barkod SVG ---------------- */

const KG_C128 = ['212222','222122','222221','121223','121322','131222','122213','122312','132212','221213','221312','231212','112232','122132','122231','113222',
  '123122','123221','223211','221132','221231','213212','223112','312131','311222','321122','321221','312212','322112','322211','212123','212321','232121',
  '111323','131123','131321','112313','132113','132311','211313','231113','231311','112133','112331','132131','113123','113321','133121','313121','211331',
  '231131','213113','213311','213131','311123','311321','331121','312113','312311','332111','314111','221411','431111','111224','111422','121124','121421',
  '141122','141221','112214','112412','122114','122411','142112','142211','241211','221114','413111','241112','134111','111242','121142','121241','114212',
  '124112','124211','411212','421112','421211','212141','214121','412121','111143','111341','131141','114113','114311','411113','411311','113141','114131',
  '311141','411131','211412','211214','211232','2331112'];

/** Code128-B SVG (ASCII 32-126). Modul 0,375 mm = 203 dpi termal yazicida tam 3 nokta (cubuklar bulanmaz); 10 modul sessiz bolge. */
function kg_barkod_svg(string $metin, float $yukMm = 16, float $modulMm = 0.375): string {
  $metin = preg_replace('/[^\x20-\x7E]/', '', $metin);
  $kodlar = [104]; $top = 104;
  foreach (str_split($metin) as $i => $c) { $v = ord($c) - 32; $kodlar[] = $v; $top += $v * ($i + 1); }
  $kodlar[] = $top % 103; $kodlar[] = 106;
  $x = 10; $cubuk = '';
  foreach ($kodlar as $k) {
    $desen = KG_C128[$k];
    for ($i = 0; $i < strlen($desen); $i++) { $w = (int)$desen[$i]; if ($i % 2 === 0) $cubuk .= '<rect x="' . $x . '" y="0" width="' . $w . '" height="10"/>'; $x += $w; }
  }
  $gen = $x + 10;
  return '<svg class="kb-barkod" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $gen . ' 10" preserveAspectRatio="none" shape-rendering="crispEdges" style="width:'
    . round($gen * $modulMm, 3) . 'mm;height:' . $yukMm . 'mm" role="img" aria-label="Barkod ' . kg_xml($metin) . '">' . $cubuk . '</svg>';
}
