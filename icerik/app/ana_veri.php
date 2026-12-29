<?php
/**
 * Admin ana sayfasi ve kabuk icin sunucu tarafi veri (yalniz okuma).
 * Kaynak: siparisler (+ durumlar, kullanicilar, etiket_sablonlari, siparis_isaretleri, urun_sablonlari).
 * Teslim olcutu musterinin etkinlik tarihi: siparisler.etkinlik_tarihi (bos ise `detaylar` sonundaki tarih, or. "Emre & Havva 20.08.2026").
 * Siralama tek yerde: siparis_kural.php ky_siparis_sirala().
 * Tarayici belleginde kalici veri tutulmaz.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/kargo_haric.php';
require_once __DIR__ . '/siparis_kural.php'; // ky_detay_ayristir, ky_siparis_sirala

function ky_e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

const KY_AYLAR = ['', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
const KY_GUNLER = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];

function ky_selam(): string {
  $h = (int)date('G');
  return $h < 6 ? 'İyi geceler' : ($h < 12 ? 'Günaydın' : ($h < 18 ? 'İyi günler' : 'İyi akşamlar'));
}
function ky_bugun_yazi(): string {
  return KY_GUNLER[(int)date('w')] . ', ' . (int)date('j') . ' ' . KY_AYLAR[(int)date('n')];
}

function ky_tarih_tr(?string $ymd): string {
  return $ymd ? date('d.m.Y', strtotime($ymd)) : '';
}
function ky_tarih_kisa(?string $ymd): string {
  if (!$ymd) return '';
  $t = strtotime($ymd);
  return (int)date('j', $t) . ' ' . KY_AYLAR[(int)date('n', $t)];
}

function ky_renk_etiketi(?string $m): string {
  $m = strtolower(trim((string)$m));
  return ['gold' => 'Gold', 'altin' => 'Gold', 'gumus' => 'Gümüş', 'silver' => 'Gümüş', 'rose' => 'Rose Gold', 'rosegold' => 'Rose Gold'][$m] ?? '';
}

/** Sablonsuz siparis parca sirasi: parca_sirasi (JSON dizi) varsa o, adimlarda olmayan eklenmez; kalanlar adimlar sirasiyla. */
function ky_parca_sirasi(?string $sirasiJson, array $adm): array {
  $s = json_decode((string)$sirasiJson, true);
  $o = [];
  if (is_array($s)) foreach ($s as $p) if (array_key_exists((string)$p, $adm) && !in_array((string)$p, $o, true)) $o[] = (string)$p;
  foreach (array_keys($adm) as $k) if (!in_array((string)$k, $o, true)) $o[] = (string)$k;
  return $o;
}

/** ikas notlarindan okunur satirlar (yalniz ikas siparisinde). UUID/kimlik satirlari ve serbest "Müşteri notu" (telefon/adres icerebilir) gosterilmez. */
function ky_ikas_not_satirlari(string $n): array {
  $o = [];
  foreach (preg_split('/\R/u', $n) ?: [] as $l) {
    $l = trim($l);
    // "Müşteri notu:" her zaman son eklenir; çok satırlı notun devamı da dahil bundan sonrası gösterilmez.
    if (preg_match('/^Müşteri notu:/iu', $l)) break;
    if ($l === '' || preg_match('/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i', $l)) continue;
    $o[] = $l;
  }
  return $o;
}
/** ikas CDN gorsel adresi mi (baska adres kabul edilmez). */
function ky_gorsel_guvenli(string $u): string {
  return preg_match('~^https://cdn\.myikas\.com/images/[0-9a-f-]{36}/[0-9a-f-]{36}/image_\d{2,4}\.webp$~i', $u) ? $u : '';
}
/** Siparise ozel ana gorsel (siparis_gorselleri.dosya_yolu) -> adres; yalniz siparis-gorselleri klasoru (migration 023). */
function ky_ozel_gorsel_yol(string $yol): string {
  return preg_match('~^uploads/siparis-gorselleri/[A-Za-z0-9._-]+\.(jpe?g|png|webp)$~i', $yol) ? $yol : '';
}
function ky_ozel_gorsel_url(string $yol): string {
  $yol = ky_ozel_gorsel_yol($yol);
  return $yol === '' ? '' : ky_atolye_url($yol);
}
/** SQL parcasi: siparisin secili ana gorselinin yolu (s takma adi; siparise ait olmayan secim yok sayilir). */
const KY_ANA_GORSEL_SQL = '(SELECT g.dosya_yolu FROM siparis_gorselleri g WHERE g.id = s.ana_gorsel_id AND g.siparis_id = s.id)';
/** Kucuk urun resmi kutusu; resim yoksa urun adinin bas harfi (kirik resim yok). */
function ky_urun_gorsel(string $url, string $ad, int $px = 44, string $sinif = ''): string {
  $ilk = mb_strtoupper(mb_substr(trim($ad) !== '' ? trim($ad) : '?', 0, 1, 'UTF-8'), 'UTF-8');
  $ic = $url !== '' ? '<img src="' . ky_e($url) . '" alt="' . ky_e($ad) . '" width="' . $px . '" height="' . $px . '" loading="lazy" decoding="async">' : '<span aria-hidden="true">' . ky_e($ilk) . '</span>';
  return '<span class="ug' . ($url === '' ? ' ug--yok' : '') . ($sinif !== '' ? ' ' . $sinif : '') . '" style="--ug:' . $px . 'px"' . ($url !== '' ? ' data-buyuk="' . ky_e($url) . '" data-ad="' . ky_e($ad) . '"' : '') . '>' . $ic . '</span>';
}
/** Etiket aracinin Toplu Liste satiri: "ET-01 / Ayşe & Ahmet / 16.11.2026 / Gold" (kod yoksa kod alani yazilmaz). */
function ky_etiket_satiri(array $o): string {
  $p = [];
  if ($o['sablon_kod'] !== '') $p[] = $o['sablon_kod'];
  $p[] = $o['cift'];
  if ($o['tarih']) $p[] = ky_tarih_tr($o['tarih']);
  if ($o['renk'] !== '') $p[] = $o['renk'];
  return implode(' / ', $p);
}

/**
 * Tum aktif (arsivde olmayan) siparisler + turetilmis alanlar. Istek basina bir kez.
 * @return array{sip: array, ozet: array}
 */
function ky_ana_veri(): array {
  static $cache = null;
  if ($cache !== null) return $cache;

  $pdo = db();
  ky_isaret_tablo($pdo);
  // asama etiketleri: urun tipi -> [adim_id => etiket]
  $asama = [];
  $asamaSira = []; // urun tipi -> [adim_id, ...] (sablon sirasi)
  foreach ($pdo->query('SELECT urun_tipi, asamalar FROM urun_sablonlari') as $r) {
    $j = json_decode((string)$r['asamalar'], true);
    if (!is_array($j)) continue;
    foreach ($j as $a) if (isset($a['id'], $a['label'])) $asamaSira[$r['urun_tipi']][] = (string)$a['id'];
    foreach ($j as $a) if (isset($a['id'], $a['label'])) $asama[$r['urun_tipi']][$a['id']] = (string)$a['label'];
  }

  $sql = "SELECT s.id, s.siparis_no, s.musteri_adi, s.urun_tipi, s.detaylar, s.uyari_notu, s.durum_id, s.adimlar,
                 s.atanan_kullanici_id, s.adim_kullanici, s.adim_tarih, s.oncelik, s.etkinlik_tarihi, s.manuel_sira, s.olusturma, s.metal_renk, s.beklemede, s.web_siparis_no, s.whatsapp_raw, s.etiket_kodu, s.parca_sirasi, s.etiket_sayfa, s.etiket_sayfa_elle, s.kargo_akis, s.etiket_sablon_id, s.cikolata_adedi,
                 (SELECT COUNT(*) FROM siparis_folyo f WHERE f.siparis_id = s.id) AS folyo_say,
                 (SELECT COUNT(*) FROM siparis_folyo f JOIN folyo_jobs j ON j.id = f.job_id AND j.status = 'cut' WHERE f.siparis_id = s.id) AS folyo_kesildi,
                 CASE WHEN EXISTS(SELECT 1 FROM ikas_siparis_satir x WHERE x.siparis_id = s.id) THEN s.notlar ELSE NULL END AS ikas_notlar,
                 EXISTS(SELECT 1 FROM ikas_siparis_satir x WHERE x.siparis_id = s.id) AS ikas_var,
                 " . KY_PARCA_EKSIK_SQL . " AS parca_eksik,
                 " . KY_FOLYO_EKSIK_SQL . " AS folyo_eksik,
                 " . KY_ANA_GORSEL_SQL . " AS ozel_gorsel,
                 (SELECT CAST(JSON_EXTRACT(h.json, '$.orderedAt') AS UNSIGNED) FROM ikas_siparis_satir x JOIN ikas_siparis_ham h ON h.ikas_order_id = x.ikas_order_id WHERE x.siparis_id = s.id ORDER BY x.id LIMIT 1) AS ikas_ms,
                 (SELECT iu.gorsel_url FROM ikas_siparis_satir x JOIN ikas_urun iu ON iu.id = x.urun_id WHERE x.siparis_id = s.id AND CHAR_LENGTH(iu.gorsel_url) > 0 ORDER BY x.id LIMIT 1) AS urun_gorsel,
                 d.ad AS durum_ad, u.ad_soyad AS atanan, es.kod AS sablon_kod, ik.ad AS kategori_ad,
                 EXISTS(SELECT 1 FROM siparis_isaretleri i WHERE i.siparis_id = s.id AND i.anahtar = 'folyo_basildi' AND i.deger = '1') AS folyo,
                 EXISTS(SELECT 1 FROM siparis_isaretleri i WHERE i.siparis_id = s.id AND i.anahtar = 'etiket_basildi' AND i.deger = '1') AS etiket,
                 (SELECT i.guncelleme FROM siparis_isaretleri i WHERE i.siparis_id = s.id AND i.anahtar = 'etiket_basildi' AND i.deger = '1') AS etiket_ts
          FROM siparisler s
          LEFT JOIN durumlar d ON d.id = s.durum_id
          LEFT JOIN kullanicilar u ON u.id = s.atanan_kullanici_id
          LEFT JOIN etiket_sablonlari es ON es.id = s.etiket_sablon_id
          LEFT JOIN ikas_kategori ik ON ik.id = s.kategori_id
          WHERE (d.listeden_dus IS NULL OR d.listeden_dus = 0)" . kg_liste_haric_sql($pdo);
  $bugun = new DateTimeImmutable('today');
  $sip = [];
  foreach ($pdo->query($sql) as $r) {
    $ay = ky_detay_ayristir((string)$r['detaylar'], (string)$r['musteri_adi']);
    $fark = null;
    $tarih = $r['etkinlik_tarihi'] ?: $ay['tarih']; // sutun once, yoksa detaydan ayristirilan
    if ($tarih) $fark = (int)$bugun->diff(new DateTimeImmutable($tarih))->format('%r%a');
    $adm = json_decode((string)$r['adimlar'], true);
    $adm = is_array($adm) ? $adm : [];
    $akd = json_decode((string)$r['adim_kullanici'], true); $akd = is_array($akd) ? $akd : [];
    $atr = json_decode((string)$r['adim_tarih'], true); $atr = is_array($atr) ? $atr : [];
    $toplam = count($adm); $biten = 0; $siradaki = '';
    $parcalar = [];
    foreach (($asamaSira[$r['urun_tipi']] ?? ky_parca_sirasi($r['parca_sirasi'], $adm)) as $pid) {
      $parcalar[] = ['id' => (string)$pid, 'ad' => $asama[$r['urun_tipi']][$pid] ?? (string)$pid, 'tamam' => in_array($adm[$pid] ?? false, [true, 1, '1'], true),
                     'tamam_kadi' => (string)($akd[$pid] ?? ''), 'tamam_zaman' => (string)($atr[$pid] ?? '')];
    }
    foreach ($adm as $k => $v) {
      if ($v === true || $v === 1 || $v === '1') $biten++;
      elseif ($siradaki === '') $siradaki = $asama[$r['urun_tipi']][$k] ?? '';
    }
    $durumAd = mb_strtolower((string)$r['durum_ad'], 'UTF-8');
    $hazir = (int)$r['durum_id'] === 3 || $durumAd === 'hazır';
    $bekle = (int)$r['beklemede'] === 1 || str_contains($durumAd, 'bekle');
    if ($hazir) $asamaAd = 'Kargoya hazır';
    elseif ($bekle) $asamaAd = 'Beklemede';
    elseif ($biten === 0) $asamaAd = 'Sırada';
    else $asamaAd = $siradaki !== '' ? $siradaki : 'Üretimde';
    $kod = preg_match('/^ET-\d{1,3}$/i', (string)$r['sablon_kod']) ? strtoupper($r['sablon_kod']) : (preg_match('/^ET-\d{1,3}$/', (string)$r['etiket_kodu']) ? (string)$r['etiket_kodu'] : ''); // etiket_kodu: ikas aktarimi
    $sip[] = [
      'id' => (int)$r['id'], 'no' => (string)$r['siparis_no'], 'cift' => $ay['cift'], 'musteri' => (string)$r['musteri_adi'],
      'urun' => (string)$r['urun_tipi'], 'uyari' => trim((string)$r['uyari_notu']), 'tarih' => $tarih, 'fark' => $fark,
      'oncelik' => (string)($r['oncelik'] ?: 'normal'), 'manuel_sira' => $r['manuel_sira'] === null ? null : (int)$r['manuel_sira'],
      'olusturma' => (string)$r['olusturma'], 'parcalar' => $parcalar,
      'toplam' => $toplam, 'biten' => $biten, 'asama' => $asamaAd, 'hazir' => $hazir, 'bekle' => $bekle, 'folyo' => (bool)$r['folyo'],
      'etiket' => (bool)$r['etiket'], 'etiket_ts' => (string)$r['etiket_ts'],
      'geciken' => !$hazir && $fark !== null && $fark < 0,
      'atanan' => (string)$r['atanan'], 'atanan_id' => (int)$r['atanan_kullanici_id'],
      'kategori' => (string)($r['kategori_ad'] ?? ''), // gorunen urun cesidi (ikas kategorisi); bos ise 'urun' (uretim sablonu) gosterilir
      'parca_eksik' => (bool)$r['parca_eksik'],
      'folyo_eksik' => (bool)$r['folyo_eksik'], // siparisin ikas urununun folyo eslemesi yok (Urun esleme ekraninda girilir) // ikas urunlu siparis uretim istiyor ama parcasi yok (Urun esleme ekraninda girilir)
      'ikas' => (bool)$r['ikas_var'], // siparis ikas aktarimindan mi acildi (degilse elle girildi)
      'kaynak' => trim((string)$r['whatsapp_raw']) !== '' ? 'WhatsApp' : (trim((string)$r['web_siparis_no']) !== '' ? 'Web' : ''),
      'not' => ky_ikas_not_satirlari((string)$r['ikas_notlar']),
      'sablon_kod' => $kod, 'renk' => ky_renk_etiketi($r['metal_renk']),
      'etiket_sayfa' => $r['etiket_sayfa'] === null ? null : (int)$r['etiket_sayfa'], 'etiket_sayfa_elle' => (bool)$r['etiket_sayfa_elle'], 'cikolata' => $r['cikolata_adedi'] === null ? null : (int)$r['cikolata_adedi'],
      'folyo_say' => (int)$r['folyo_say'], 'folyo_kesildi' => (int)$r['folyo_kesildi'],
      'gorsel' => ky_ozel_gorsel_url((string)$r['ozel_gorsel']) ?: ky_gorsel_guvenli((string)$r['urun_gorsel']), // secilen ana gorsel, yoksa ikas resmi
      'kargo_akis' => (string)$r['kargo_akis'],
      // 'Son gelen' sekmesi (Ahmet 29.12.2026): ikas'ta verilme zamani (ikas sirasi), elle sipariste olusturma; unix saniye
      'gelis' => (int)$r['ikas_ms'] > 0 ? intdiv((int)$r['ikas_ms'], 1000) : (int)strtotime((string)$r['olusturma']),
    ];
    $sip[count($sip) - 1]['serit'] = ky_is_seridi($sip[count($sip) - 1], $r['etiket_sablon_id'] !== null);
  }

  // Tek siralama kurali (siparis_kural.php): sabitlenenler, aciliyet, tarih; beklemede olanlar sonda
  $g = ky_siparis_sirala($sip);
  $sip = array_merge($g['aktif'], $g['beklemede']);

  $ozet = ['aktif' => count($sip), 'geciken' => 0, 'bugun' => 0, 'yarin' => 0, 'tarihsiz' => 0,
           'sirada' => 0, 'uretimde' => 0, 'folyo_bekleyen' => 0, 'beklemede' => 0, 'hazir' => 0, 'etiket_bekleyen' => 0, 'etiket_eksik' => 0];
  foreach ($sip as $o) {
    if ($o['fark'] === null) $ozet['tarihsiz']++;
    elseif ($o['geciken']) $ozet['geciken']++;
    elseif ($o['fark'] === 0) $ozet['bugun']++;
    elseif ($o['fark'] === 1) $ozet['yarin']++;
    if ($o['hazir']) $ozet['hazir']++;
    elseif ($o['bekle']) $ozet['beklemede']++;
    elseif ($o['biten'] === 0) $ozet['sirada']++;
    else $ozet['uretimde']++;
    if (!$o['hazir'] && !$o['bekle'] && !$o['folyo']) $ozet['folyo_bekleyen']++;
  }
  $cache = ['sip' => $sip, 'ozet' => $ozet];
  return $cache;
}

/**
 * Is seridi (yalniz gosterim; mevcut veriden): Etiket -> Folyo -> Hazir -> Paket -> Kargo.
 * Her adim: ['k' => anahtar, 'ad' => yazi, 'durum' => 'tamam'|'sirada'|'bekliyor'|'yok', 'bilgi' => kisa ek].
 * 'yok': siparis bu adimi gerektirmiyor (etiketi / folyosu yok). 'sirada': yapilmamis ilk gerekli adim.
 * Paket: kargo ekranindaki "Paketlendi" (kargo_akis paketleme/onayli/magaza_teslim). Kargo: kargoya verilen siparis listeden duser.
 */
function ky_is_seridi(array $o, bool $etiketSablonu = false): array {
  $ak = mb_strtolower(trim((string)($o['kargo_akis'] ?? '')), 'UTF-8');
  $paket = in_array($ak, ['paketleme', 'paketlendi', 'onayli', 'onaylı', 'magaza_teslim'], true);
  $etiketGerek = ($o['etiket_sayfa'] ?? null) !== null || ($o['sablon_kod'] ?? '') !== '' || $etiketSablonu || !empty($o['etiket']);
  $fs = (int)($o['folyo_say'] ?? 0); $fk = (int)($o['folyo_kesildi'] ?? 0);
  $folyoGerek = $fs > 0 || !empty($o['folyo']);
  $folyoTamam = !empty($o['folyo']) || ($fs > 0 && $fk >= $fs); // isaret ve kesim kuyrugu birlesik (app/folyo.php)
  $adim = [
    ['k' => 'etiket', 'ad' => 'Etiket', 'gerek' => $etiketGerek, 'tamam' => !empty($o['etiket']), 'bilgi' => ($o['etiket_sayfa'] ?? null) !== null ? $o['etiket_sayfa'] . ' sf' : ''],
    ['k' => 'folyo', 'ad' => 'Folyo', 'gerek' => $folyoGerek, 'tamam' => $folyoTamam, 'bilgi' => $fs > 0 ? $fk . '/' . $fs : ''],
    ['k' => 'hazir', 'ad' => 'Hazır', 'gerek' => true, 'tamam' => !empty($o['hazir']) || $paket, 'bilgi' => ($o['toplam'] ?? 0) > 0 && empty($o['hazir']) ? $o['biten'] . '/' . $o['toplam'] : ''],
    ['k' => 'paket', 'ad' => 'Paket', 'gerek' => true, 'tamam' => $paket, 'bilgi' => ''],
    ['k' => 'kargo', 'ad' => 'Kargo', 'gerek' => true, 'tamam' => false, 'bilgi' => ''],
  ];
  $out = []; $sira = false;
  foreach ($adim as $a) {
    $d = !$a['gerek'] ? 'yok' : ($a['tamam'] ? 'tamam' : ($sira ? 'bekliyor' : 'sirada'));
    if ($d === 'sirada') $sira = true;
    $out[] = ['k' => $a['k'], 'ad' => $a['ad'], 'durum' => $d, 'bilgi' => $a['bilgi']];
  }
  return $out;
}

/** Seridin siradaki adimi (yoksa null). */
function ky_serit_siradaki(array $serit): ?array {
  foreach ($serit as $a) if ($a['durum'] === 'sirada') return $a;
  return null;
}

/** Is seridi HTML'i (Yeni Siparisler, personel). Kirmizi yok; tamam soluk, sirada vurgulu. */
function ky_serit_html(array $serit, string $sinif = ''): string {
  $h = '<ol class="is-serit' . ($sinif !== '' ? ' ' . $sinif : '') . '" aria-label="İş sırası">';
  foreach ($serit as $a) {
    if ($a['durum'] === 'yok') continue;
    $ek = $a['durum'] === 'tamam' ? ' ✓' : ($a['bilgi'] !== '' ? ' ' . $a['bilgi'] : '');
    $baslik = ['tamam' => 'tamam', 'sirada' => 'sıradaki iş', 'bekliyor' => 'bekliyor'][$a['durum']];
    $h .= '<li class="is-serit-a is-serit-a--' . $a['durum'] . '" title="' . ky_e($a['ad'] . ': ' . $baslik) . '">' . ky_e($a['ad']) . ky_e($ek) . '</li>';
  }
  return $h . '</ol>';
}

/** Etiket bekleyenler: aktif, beklemede degil, folyosu/etiketi basilmamis (isaret yoksa), cift adi var. */
function ky_etiket_bekleyenler(array $sip): array {
  return array_values(array_filter($sip, static fn($o) => !$o['bekle'] && !$o['etiket'] && $o['cift'] !== ''));
}

/** Etiket araci icin gonderilmis (etiket_basildi) siparisler, en son gonderilen once. */
function ky_etiket_gonderilenler(array $sip): array {
  $l = array_values(array_filter($sip, static fn($o) => $o['etiket']));
  usort($l, static fn($a, $b) => strcmp($b['etiket_ts'], $a['etiket_ts']));
  return $l;
}

function ky_isaret_tablo(PDO $pdo): void {
  static $ok = false;
  if ($ok) return;
  $pdo->exec("CREATE TABLE IF NOT EXISTS siparis_isaretleri (
    id INT NOT NULL AUTO_INCREMENT, siparis_id INT NOT NULL, anahtar VARCHAR(120) NOT NULL, deger TEXT NULL,
    olusturan VARCHAR(100) NULL, olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    guncelleme DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uniq_sip_anahtar (siparis_id, anahtar), KEY idx_siparis_id (siparis_id), KEY idx_anahtar (anahtar)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci");
  $ok = true;
}

/** etiket_basildi isareti yaz / geri al. Yalniz var olan siparis id'leri. */
function ky_etiket_isaretle(array $ids, bool $deger, string $kadi): int {
  $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn($x) => $x > 0)));
  $ids = array_slice($ids, 0, 200);
  if (!$ids) return 0;
  $pdo = db(); ky_isaret_tablo($pdo);
  $n = 0;
  $var = $pdo->prepare('SELECT 1 FROM siparisler WHERE id = ?');
  $yaz = $pdo->prepare("INSERT INTO siparis_isaretleri (siparis_id, anahtar, deger, olusturan) VALUES (?, 'etiket_basildi', ?, ?)
                        ON DUPLICATE KEY UPDATE deger = VALUES(deger), olusturan = VALUES(olusturan), guncelleme = CURRENT_TIMESTAMP");
  foreach ($ids as $id) {
    $var->execute([$id]);
    if (!$var->fetchColumn()) continue;
    $yaz->execute([$id, $deger ? '1' : '0', mb_substr($kadi, 0, 100)]);
    $n++;
  }
  return $n;
}

/** Etiket aracinin cari listesi (sunucu: etiket_store kyhome_cariler_v1) -> [{id,name,price}] */
function ky_cariler(): array {
  try {
    $st = db()->prepare("SELECT v FROM etiket_store WHERE k = 'kyhome_cariler_v1'");
    $st->execute();
    $j = json_decode((string)$st->fetchColumn(), true);
  } catch (Throwable $e) { return []; }
  if (!is_array($j)) return [];
  $o = [];
  foreach ($j as $c) if (is_array($c) && !empty($c['id']) && isset($c['name'])) $o[] = ['id' => (string)$c['id'], 'name' => (string)$c['name'], 'price' => (float)($c['price'] ?? 0)];
  usort($o, static fn($a, $b) => strcasecmp($a['name'], $b['name']));
  return $o;
}


function ky_gecikme_cip(?int $fark, ?string $tarih, bool $hazir = false): array {
  if ($fark === null) return ['', 'Tarih yok'];
  if ($hazir && $fark < 0) return ['cip--tamam', 'Kargoya hazır'];
  if ($fark < 0) return ['cip--gec', ($fark < -99 ? '99+' : (string)-$fark) . ' gün gecikti'];
  if ($fark === 0) return ['cip--bugun', 'Bugün'];
  if ($fark === 1) return ['cip--yarin', 'Yarın'];
  return ['', ky_tarih_kisa($tarih)];
}

/** Ust arama: siparis no, cift/musteri adi, web siparis no (LIKE joker karakterleri kacirilir). */
function ky_siparis_ara(string $q, int $limit = 12): array {
  $q = trim(mb_substr($q, 0, 60));
  if ($q === '') return [];
  $esc = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
  $st = db()->prepare("SELECT id, siparis_no, musteri_adi, urun_tipi, detaylar FROM siparisler
                       WHERE siparis_no LIKE ? OR musteri_adi LIKE ? OR detaylar LIKE ? OR web_siparis_no LIKE ?
                       ORDER BY id DESC LIMIT " . (int)$limit);
  $st->execute([$esc, $esc, $esc, $esc]);
  return $st->fetchAll();
}

/** Odeme takvimi: odenmemis + aktif plan; gecikmis ve 7 gun icindeki taksit sayisi, en yakin vade. */
function ky_odeme_ozeti(): array {
  try {
    $r = db()->query("SELECT SUM(i.due_date < CURDATE()) AS gec, SUM(i.due_date >= CURDATE() AND i.due_date <= CURDATE() + INTERVAL 7 DAY) AS yakin,
                             MIN(CASE WHEN i.due_date >= CURDATE() THEN i.due_date END) AS en_yakin
                      FROM ky_payment_items i JOIN ky_payment_plans p ON p.id = i.plan_id
                      WHERE i.paid_at IS NULL AND p.active = 1")->fetch();
    return ['gec' => (int)($r['gec'] ?? 0), 'yakin' => (int)($r['yakin'] ?? 0), 'en_yakin' => $r['en_yakin'] ?? null];
  } catch (Throwable $e) { return ['gec' => 0, 'yakin' => 0, 'en_yakin' => null]; }
}
