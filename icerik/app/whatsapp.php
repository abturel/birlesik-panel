<?php
/**
 * Siparisi WhatsApp'a atmak icin hazir paket (Ahmet 26.12.2026): metin + urun resimleri.
 * Yalniz okuma; hicbir yere gonderilmez, loglanmaz. Mesaj kullanicinin cihazinda paylasilir (alici numarasi yok).
 *  - ikas siparisi: ayni ikas siparisinin butun (iptal olmayan) satirlari listelenir. Uretim satiri olanlar paneldeki guncel
 *    (duzeltilmis) bilgilerle, uretimsiz satirlar ikas seceneklerinden.
 *  - Elle girilen siparis: siparisin kendi alanlari.
 * Bos alan yazilmaz. Resim yalniz ikas CDN adresi (ky_gorsel_guvenli).
 */
require_once __DIR__ . '/ana_veri.php';
require_once __DIR__ . '/kisisel.php';

const WA_RESIM_BOYUT = 1080;

/** Telefonu okunur yaz: 0532 123 45 67 (taninmazsa oldugu gibi). */
function wa_tel(string $t): string {
  $t = trim($t); $d = preg_replace('/\D/', '', $t);
  if (str_starts_with($d, '90') && strlen($d) === 12) $d = substr($d, 2);
  if (str_starts_with($d, '0') && strlen($d) === 11) $d = substr($d, 1);
  return strlen($d) === 10 ? '0' . substr($d, 0, 3) . ' ' . substr($d, 3, 3) . ' ' . substr($d, 6, 2) . ' ' . substr($d, 8) : $t;
}

/** WhatsApp bicim isaretlerini (* _ ~ `) degerin icinde etkisizlestirmez; yalniz satir sonlarini teke indirir. */
function wa_tek(string $s): string { return trim(preg_replace('/\s*\R\s*/u', ' ', $s)); }

/** Kucuk ikas resmini paylasim boyutuna cevirir (yalniz guvenli CDN adresi). */
function wa_resim_url(string $u): string {
  $u = ky_gorsel_guvenli($u);
  return $u === '' ? '' : (string)preg_replace('~/image_\d{2,4}\.webp$~', '/image_' . WA_RESIM_BOYUT . '.webp', $u);
}

/** Siparis notlarini ayirir: [satirlar, musteri_notu, adet]. Kimlik (uuid) satirlari atlanir. */
function wa_notlar(string $notlar): array {
  $o = []; $musteri = ''; $adet = null;
  foreach (preg_split('/\R/u', $notlar) ?: [] as $l) {
    $l = trim($l); if ($l === '') continue;
    if (preg_match('/^Müşteri notu:\s*(.*)$/iu', $l, $m)) { $musteri = trim($m[1]); continue; }
    if ($musteri !== '') { $musteri .= ' ' . $l; continue; }
    if (preg_match('/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i', $l)) continue;
    if (preg_match('/^Adet:\s*(\d{1,4})\s*$/iu', $l, $m)) { $adet = (int)$m[1]; continue; }
    $o[] = $l;
  }
  return [$o, $musteri, $adet];
}

/** Paneldeki siparis satirinin kisisellestirme satirlari ("Etiket: deger"). */
function wa_siparis_kisisel(PDO $pdo, array $s, array $notSatirlari): array {
  $o = []; $yazilan = []; // notlarda ayni alanin ikas'taki (duzeltilmemis) kopyasi tekrar yazilmasin
  $ciftVar = trim((string)$s['detaylar']) !== '' || str_contains((string)$s['musteri_adi'], '&'); // ciftsiz ikas siparisinde musteri_adi alici adidir
  foreach (ky_kisisel_panel($pdo, (int)$s['id']) as $k) {
    if (in_array($k['alan'], ['gelin', 'damat'], true) && !$ciftVar) continue;
    $d = trim((string)$k['deger']); if ($d === '') continue;
    $o[] = $k['etiket'] . ': ' . wa_tek($d);
    foreach (array_merge([$k['etiket']], KY_KISISEL_ALANLAR[$k['alan']][1] ?? []) as $a) $yazilan[ikas_norm($a)] = true;
  }
  $notSatirlari = array_filter($notSatirlari, static fn($l) => !preg_match('/^([^:]{2,60}):/u', $l, $m) || !isset($yazilan[ikas_norm($m[1])]));
  $renk = ky_renk_etiketi($s['metal_renk'] ?? null);
  if ($renk !== '') $o[] = 'Konsept rengi: ' . $renk;
  $kod = trim((string)($s['sablon_kod'] ?? '')); $sad = trim((string)($s['sablon_ad'] ?? ''));
  $etk = $kod !== '' ? ($sad !== '' && mb_stripos($sad, $kod) === 0 ? $sad : trim($kod . ' ' . $sad)) : trim((string)($s['etiket_kodu'] ?? ''));
  if ($etk !== '') $o[] = 'Çikolata etiketi: ' . wa_tek($etk);
  foreach ($notSatirlari as $l) $o[] = wa_tek($l);
  $uy = array_filter(array_map('trim', preg_split('/\R/u', (string)$s['uyari_notu']) ?: []), // panelin ic notu (eslesme) mesaja girmez
    static fn($l) => $l !== '' && !preg_match('/^ikas ürünü eşleşmedi:/iu', $l));
  if ($uy) $o[] = 'Not: ' . implode(' · ', $uy);
  return array_values(array_unique($o));
}

/** ikas satirinin secenekleri (uretimsiz satir icin): "Ad: deger"; isaretsiz kutu atlanir, isaretli kutu yalniz ad. */
function wa_ikas_secenekler(array $satir): array {
  $o = [];
  foreach ((array)($satir['options'] ?? []) as $op) {
    $ad = trim((string)($op['name'] ?? '')); if ($ad === '') continue;
    $d = [];
    foreach ((array)($op['values'] ?? []) as $v) {
      $s = trim((string)($v['value'] ?? ($v['name'] ?? ''))); $nm = trim((string)($v['name'] ?? ''));
      if ($nm !== '' && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $s)) $s = $nm;
      if ($s !== '') $d[] = $s;
    }
    $deger = implode(', ', $d); $n = ikas_norm($deger);
    if ($deger === '' || $n === 'false') continue;
    $o[] = $ad . ': ' . ($n === 'true' ? 'Evet' : wa_tek($deger));
  }
  return $o;
}

/**
 * Paket: ['no','metin','urunler'=>[['ad','adet','resim']]] ya da null (siparis yok).
 * resim: siparisin secili ana gorseli (panel adresi) ya da ikas CDN adresi (paylasim boyutu) ya da ''.
 */
function wa_paket(PDO $pdo, int $sid): ?array {
  $sec = 'SELECT s.*, es.kod sablon_kod, es.ad sablon_ad, iu.gorsel_url urun_gorsel, iu.sku urun_sku, ' . KY_ANA_GORSEL_SQL . ' ozel_gorsel FROM siparisler s
            LEFT JOIN etiket_sablonlari es ON es.id = s.etiket_sablon_id LEFT JOIN ikas_urun iu ON iu.id = s.ikas_urun_id';
  $st = $pdo->prepare("$sec WHERE s.id = ?"); $st->execute([$sid]);
  $ana = $st->fetch(PDO::FETCH_ASSOC);
  if (!$ana) return null;

  $q = $pdo->prepare('SELECT ikas_order_id, siparis_no_ikas FROM ikas_siparis_satir WHERE siparis_id = ? ORDER BY id LIMIT 1'); $q->execute([$sid]);
  $ik = $q->fetch(PDO::FETCH_ASSOC) ?: null;

  $urunler = []; $musteriNot = [];
  $ekle = static function (array $s, string $ad, int $adet, string $gorsel, array $notSatirlari, string $sku = '') use ($pdo, &$urunler): void {
    $urunler[] = ['ad' => wa_tek($ad), 'sku' => wa_tek($sku), 'adet' => max(1, $adet), 'resim' => ky_ozel_gorsel_url((string)$s['ozel_gorsel']) ?: wa_resim_url($gorsel), 'satirlar' => wa_siparis_kisisel($pdo, $s, $notSatirlari)];
  };

  if ($ik) {
    $h = $pdo->prepare('SELECT json FROM ikas_siparis_ham WHERE ikas_order_id = ?'); $h->execute([$ik['ikas_order_id']]);
    $ham = json_decode((string)$h->fetchColumn(), true); $ham = is_array($ham) ? $ham : [];
    $hamSatir = [];
    foreach (array_values((array)($ham['orderLineItems'] ?? [])) as $i => $l) $hamSatir[(string)($l['id'] ?? ('s' . $i))] = $l;
    if (trim((string)($ham['note'] ?? '')) !== '') $musteriNot[] = wa_tek((string)$ham['note']);

    $x = $pdo->prepare('SELECT x.ikas_line_id, x.siparis_id, x.urun_id, x.urun_ad, x.urun_sku, iu.gorsel_url FROM ikas_siparis_satir x
                        LEFT JOIN ikas_urun iu ON iu.id = x.urun_id WHERE x.ikas_order_id = ? AND x.iptal = 0 ORDER BY x.id');
    $x->execute([$ik['ikas_order_id']]);
    $sat = $x->fetchAll(PDO::FETCH_ASSOC);
    if (!$sat) { // hepsi iptal: yine de istenen siparis gosterilsin
      $x = $pdo->prepare('SELECT x.ikas_line_id, x.siparis_id, x.urun_id, x.urun_ad, x.urun_sku, iu.gorsel_url FROM ikas_siparis_satir x
                          LEFT JOIN ikas_urun iu ON iu.id = x.urun_id WHERE x.siparis_id = ? ORDER BY x.id LIMIT 1');
      $x->execute([$sid]); $sat = $x->fetchAll(PDO::FETCH_ASSOC);
    }
    $sp = $pdo->prepare("$sec WHERE s.id = ?");
    foreach ($sat as $r) {
      $l = $hamSatir[(string)$r['ikas_line_id']] ?? [];
      $ad = trim((string)$r['urun_ad']) !== '' ? (string)$r['urun_ad'] : (string)($l['variant']['name'] ?? 'Ürün');
      $adet = (int)($l['quantity'] ?? 1);
      if ($r['siparis_id'] !== null) {
        $sp->execute([(int)$r['siparis_id']]); $s = $sp->fetch(PDO::FETCH_ASSOC);
        if ($s) {
          [$notS, $mn, $na] = wa_notlar((string)$s['notlar']);
          if ($mn !== '') $musteriNot[] = $mn;
          $ekle($s, $ad, $l ? $adet : ($na ?? 1), (string)($r['gorsel_url'] ?: $s['urun_gorsel']), $notS, (string)($r['urun_sku'] ?: ($l['variant']['sku'] ?? '')));
          continue;
        }
      }
      $urunler[] = ['ad' => wa_tek($ad), 'sku' => wa_tek((string)($r['urun_sku'] ?: ($l['variant']['sku'] ?? ''))), 'adet' => max(1, $adet), 'resim' => wa_resim_url((string)$r['gorsel_url']), 'satirlar' => $l ? wa_ikas_secenekler($l) : []];
    }
  } else {
    [$notS, $mn, $na] = wa_notlar((string)$ana['notlar']);
    if ($mn !== '') $musteriNot[] = $mn;
    $ekle($ana, trim((string)$ana['urun_tipi']) !== '' ? (string)$ana['urun_tipi'] : 'Ürün', $na ?? 1, (string)$ana['urun_gorsel'], $notS, (string)($ana['urun_sku'] ?? ''));
  }

  /* Metin: Ahmet'in WhatsApp'a elle yazdigi bicim (29.12.2026) -> urun adi, SKU, her alan "Baslik" alt satirda "deger";
     sonra "Sevkiyat Adresi" blogu. Resim + metin tek mesaj (resim aciklamasi). Kalin isaret yok. */
  $no = (string)$ana['siparis_no'];
  $m = [];
  foreach ($urunler as $i => $u) {
    if ($i) $m[] = '';
    $m[] = $u['ad'] . ($u['adet'] > 1 ? ' × ' . $u['adet'] . ' adet' : '');
    if ($u['sku'] !== '') $m[] = $u['sku'];
    foreach ($u['satirlar'] as $l) {
      if (preg_match('/^([^:]{2,60}):\s*(.+)$/u', $l, $x)) { $m[] = trim($x[1]); $m[] = trim($x[2]); }
      else $m[] = $l;
    }
  }
  $musteriNot = array_values(array_unique(array_filter($musteriNot, 'strlen')));
  if ($musteriNot) { $m[] = 'Müşteri Notu'; $m[] = implode(' ', $musteriNot); }

  $alici = wa_tek((string)$ana['alici_adi']);
  $adres = wa_tek((string)($ana['alici_adres'] ?: $ana['adres']));
  $tel = wa_tel((string)($ana['alici_telefon'] ?: $ana['telefon']));
  if ($alici !== '' || $adres !== '' || $tel !== '') {
    $m[] = ''; $m[] = 'Sevkiyat Adresi'; $m[] = '';
    foreach ([$alici, $adres, $tel] as $x) if ($x !== '') $m[] = $x;
  }

  return ['no' => $no, 'metin' => implode("\n", $m),
    'urunler' => array_map(static fn($u) => ['ad' => $u['ad'], 'adet' => $u['adet'], 'resim' => $u['resim']], $urunler)];
}

/**
 * Resim vekili icin: paketteki i. urunun resmini ikas CDN'den indirir. Adres istemciden alinmaz (siparisten hesaplanir).
 * Donus: [icerik, mime] ya da null.
 */
function wa_resim_indir(PDO $pdo, int $sid, int $i): ?array {
  $p = wa_paket($pdo, $sid);
  $u = $p['urunler'][$i]['resim'] ?? '';
  $yerel = ky_atolye_url('uploads/siparis-gorselleri/');
  if ($u !== '' && str_starts_with($u, $yerel)) { // siparise ozel ana gorsel: diskten (yalniz o klasor)
    $yol = ky_ozel_gorsel_yol('uploads/siparis-gorselleri/' . substr($u, strlen($yerel)));
    $f = $yol !== '' ? __DIR__ . '/../modules/atolye/' . $yol : '';
    $bin = $f !== '' && is_file($f) && filesize($f) <= 8 * 1024 * 1024 ? (string)file_get_contents($f) : '';
    $bilgi = $bin !== '' ? @getimagesizefromstring($bin) : false;
    $mime = is_array($bilgi) ? (string)($bilgi['mime'] ?? '') : '';
    return in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) ? [$bin, $mime] : null;
  }
  if ($u === '' || !preg_match('~^https://cdn\.myikas\.com/images/[0-9a-f-]{36}/[0-9a-f-]{36}/image_\d{2,4}\.webp$~i', $u)) return null;
  $ch = curl_init($u);
  $bin = '';
  curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => false, CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15,
    CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_HTTPHEADER => ['Accept: image/jpeg,image/png,image/webp;q=0.8'],
    CURLOPT_WRITEFUNCTION => static function ($c, $parca) use (&$bin) { $bin .= $parca; return strlen($bin) > 8 * 1024 * 1024 ? 0 : strlen($parca); }]);
  if (defined('IKAS_CA_FILE') && IKAS_CA_FILE !== '' && is_file((string)IKAS_CA_FILE)) curl_setopt($ch, CURLOPT_CAINFO, (string)IKAS_CA_FILE);
  $ok = curl_exec($ch); $kod = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); curl_close($ch);
  if (!$ok || $kod !== 200 || $bin === '') return null;
  $bilgi = @getimagesizefromstring($bin);
  $mime = is_array($bilgi) ? (string)($bilgi['mime'] ?? '') : '';
  return in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) ? [$bin, $mime] : null;
}
