<?php
/**
 * Benzer urunden yeni urun (Ahmet 19.12.2026): ikas'taki bir urun secilir; kategori, fiyat, desi, kisisellestirme seti, kod serisi,
 * ozel alanlar, ad ve aciklama ondan gelir. Ahmet yalniz yeni resimleri ve farki yazar ("beyaz yerine pembe").
 * ikas'tan yalniz OKUNUR (kaynak urune dokunulmaz). Resimler kopyalanmaz (yeni urunun resmi yuklenir).
 * Kullanan: app/urun_ekle.php (ue_taslak_ac kaynak_id), urun-ekle.php?api=kaynaklar.
 */

/** ikas magaza (merchant) numarasi: CDN resim adresi icin. Okunamazsa null (liste resimsiz gosterilir). */
function uk_merchant(): ?string {
  try {
    $m = (string)(ue_onbellek('merchant', 30 * 86400, static fn() => ['id' => (string)(ikas_graphql('{ getMerchant { id } }')['getMerchant']['id'] ?? '')])['id'] ?? '');
    return preg_match('/^[a-f0-9-]{36}$/', $m) ? $m : null;
  } catch (Throwable $e) { return null; }
}
function uk_resim_url(?string $img, ?string $m, int $en = 180): ?string {
  return $m && $img && preg_match('/^[a-f0-9-]{36}$/', $img) ? "https://cdn.myikas.com/images/$m/$img/image_$en.webp" : null;
}

/** Secici listesi (yeniden eskiye): [{id, ad, sku, kat, fiyat, ind, img}] */
function uk_liste(): array {
  $m = uk_merchant(); $o = [];
  foreach (ue_katalog() as $u) {
    if (empty($u['id'])) continue;
    $o[] = ['id' => $u['id'], 'ad' => (string)$u['ad'], 'sku' => (string)$u['sku'], 'kat' => $u['kat'] ?? [], 'fiyat' => $u['fiyat'] ?? null, 'ind' => $u['ind'] ?? null,
            'desi' => $u['desi'] ?? null, 'set' => $u['set'] ?? null, 'img' => uk_resim_url($u['img'] ?? null, $m), 'ts' => (int)($u['ts'] ?? 0)];
  }
  usort($o, static fn($a, $b) => $b['ts'] <=> $a['ts']);
  return array_map(static function ($x) { unset($x['ts']); return $x; }, $o);
}

/** Kaynak urun ayrintisi (ikas'tan taze okunur). */
function uk_oku(string $id): array {
  if (!preg_match('/^[A-Za-z0-9-]{1,64}$/', $id)) throw new RuntimeException('kaynak ürün geçersiz');
  $d = ikas_graphql('{ listProduct(id:{eq:"' . $id . '"}, pagination:{limit:1,page:1}){ data{ id name description categoryIds productOptionSetId attributes{ productAttributeId productAttributeOptionId value } variants{ sku weight prices{ sellPrice discountPrice } } } } }')['listProduct']['data'][0] ?? null;
  if (!$d || (string)($d['id'] ?? '') !== $id) throw new RuntimeException('kaynak ürün ikas\'ta bulunamadı (silinmiş olabilir)');
  $v = $d['variants'][0] ?? []; $p = $v['prices'][0] ?? [];
  return ['id' => $id, 'ad' => mb_substr(trim((string)($d['name'] ?? '')), 0, 250), 'aciklama' => (string)($d['description'] ?? ''), 'kat' => array_values(array_map('strval', $d['categoryIds'] ?? [])),
          'set' => $d['productOptionSetId'] ?? null, 'desi' => $v['weight'] ?? null, 'sku' => (string)($v['sku'] ?? ''), 'fiyat' => $p['sellPrice'] ?? null, 'ind' => $p['discountPrice'] ?? null,
          'oa' => array_map(static fn($x) => [(string)$x['productAttributeId'], $x['productAttributeOptionId'] ?? null, $x['value'] ?? null], $d['attributes'] ?? [])];
}

/** Kaynak urun kodundan kod serisi (KYH-CKS-354 -> KYH-CKS; eski onekler ue_seri_esle ile). */
function uk_seri(string $sku): ?string {
  if (!preg_match('/^(KYH-[A-Z]+)-/', strtoupper($sku), $x)) return null;
  return isset(UE_SERILER[$x[1]]) ? $x[1] : ue_seri_esle($x[1]);
}

/** Taslak acilirken: formda bos birakilan standart bilgileri kaynaktan doldurur. Formda acikca verilen deger (kategori, set, desi, fiyat) kazanir. */
function uk_forma(array $d, array $k): array {
  if (empty($d['kategori_idleri'])) $d['kategori_idleri'] = $k['kat'];
  if ((string)($d['sku_onek'] ?? '') === '') $d['sku_onek'] = uk_seri($k['sku']) ?? '';
  if (!array_key_exists('desi', $d) || (string)$d['desi'] === '') $d['desi'] = $k['desi'] !== null ? (string)$k['desi'] : '';
  if (!array_key_exists('secenek_set_id', $d)) $d['secenek_set_id'] = (string)($k['set'] ?? '');
  if ((string)($d['fiyat'] ?? '') === '') {
    $d['fiyat'] = $k['fiyat'] !== null ? (string)$k['fiyat'] : '';
    if ((string)($d['indirimli_fiyat'] ?? '') === '') $d['indirimli_fiyat'] = $k['ind'] !== null ? (string)$k['ind'] : '';
  }
  return $d;
}

/** Yeni taslagin icerigi: ad + aciklama kaynaktan; ozel alanlar kaynaktan (kopya), farkta gecen alanlar anlatimdan (oneri, isaretli). */
function uk_icerik(array $k, string $fark): array {
  $ic = ['kaynak' => ['id' => $k['id'], 'ad' => $k['ad'], 'sku' => $k['sku']], 'baslik' => $k['ad'], 'aciklama_html' => ue_html_temizle($k['aciklama'])];
  try {
    $tan = oa_tanimlar();
    $s = oa_temizle(array_map(static fn($x) => $x + ['k' => 'kopya'], oa_ikastan($k['oa'])), $tan);
    foreach (oa_metinden($fark, $tan, false) as $aid => $x) $s[$aid] = $x + ['k' => 'anlatim'];
    $ic['ozel_alanlar'] = oa_temizle($s, $tan);
  } catch (Throwable $e) {}
  return $ic;
}

/** Gonderim kontrolu: ad, ikas'taki bir urunun adiyla ayniysa (kaynaktan kopyalanip degistirilmemis) gonderilmez. */
function uk_ad_cakisma(string $ad): ?string {
  $n = ikas_norm(trim($ad)); if ($n === '') return null;
  foreach (ue_katalog() as $u) if (ikas_norm(trim((string)$u['ad'])) === $n) return (string)$u['sku'];
  return null;
}
