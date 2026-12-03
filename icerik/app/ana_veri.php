<?php
/**
 * Admin ana sayfasi ve kabuk icin sunucu tarafi veri (yalniz okuma).
 * Kaynak: siparisler (+ durumlar, kullanicilar, etiket_sablonlari, siparis_isaretleri, urun_sablonlari).
 * Teslim tarihi ayri bir alan degil: `detaylar` metninin sonundaki tarih (or. "Emre & Havva 20.08.2026").
 * Tarayici belleginde kalici veri tutulmaz.
 */
require_once __DIR__ . '/db.php';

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

/** "Emre & Havva 20.08.2026" -> ['cift' => 'Emre & Havva', 'tarih' => '2026-08-20'|null] */
function ky_detay_ayristir(string $det, string $yedekAd = ''): array {
  $det = trim(preg_replace('/\s+/u', ' ', $det));
  $tarih = null; $kalan = $det;
  $re = '/(\d{1,2})[.\-\/](\d{1,2})[.\-\/](\d{2,4})/';
  if (preg_match_all($re, $det, $hepsi, PREG_OFFSET_CAPTURE | PREG_SET_ORDER)) {
    $son = end($hepsi); // en sondaki tarih
    [$g, $a, $y] = [(int)$son[1][0], (int)$son[2][0], (int)$son[3][0]];
    if ($y < 100) $y += 2000;
    if (checkdate($a, $g, $y)) $tarih = sprintf('%04d-%02d-%02d', $y, $a, $g);
    $kalan = trim(substr($det, 0, $son[0][1]) . ' ' . substr($det, $son[0][1] + strlen($son[0][0])));
  }
  $cift = trim(preg_replace('/[,\-–\s]+$/u', '', $kalan));
  if ($cift === '' || !preg_match('/[&+]|\sve\s/iu', $cift)) {
    // detayda cift yoksa musteri adi (otomatik "KY-..." kodlari cift sayilmaz)
    if ($yedekAd !== '' && !preg_match('/^ky-\d/i', $yedekAd)) $cift = $cift !== '' ? $cift : $yedekAd;
  }
  $cift = preg_replace('/\s*[+]\s*/u', ' & ', $cift);
  return ['cift' => $cift, 'tarih' => $tarih];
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
  // asama etiketleri: urun tipi -> [adim_id => etiket]
  $asama = [];
  foreach ($pdo->query('SELECT urun_tipi, asamalar FROM urun_sablonlari') as $r) {
    $j = json_decode((string)$r['asamalar'], true);
    if (!is_array($j)) continue;
    foreach ($j as $a) if (isset($a['id'], $a['label'])) $asama[$r['urun_tipi']][$a['id']] = (string)$a['label'];
  }

  $sql = "SELECT s.id, s.siparis_no, s.musteri_adi, s.urun_tipi, s.detaylar, s.uyari_notu, s.durum_id, s.adimlar,
                 s.atanan_kullanici_id, s.metal_renk, s.beklemede, s.web_siparis_no, s.whatsapp_raw,
                 d.ad AS durum_ad, u.ad_soyad AS atanan, es.kod AS sablon_kod,
                 EXISTS(SELECT 1 FROM siparis_isaretleri i WHERE i.siparis_id = s.id AND i.anahtar = 'folyo_basildi' AND i.deger = '1') AS folyo
          FROM siparisler s
          LEFT JOIN durumlar d ON d.id = s.durum_id
          LEFT JOIN kullanicilar u ON u.id = s.atanan_kullanici_id
          LEFT JOIN etiket_sablonlari es ON es.id = s.etiket_sablon_id
          WHERE d.listeden_dus IS NULL OR d.listeden_dus = 0";
  $bugun = new DateTimeImmutable('today');
  $sip = [];
  foreach ($pdo->query($sql) as $r) {
    $ay = ky_detay_ayristir((string)$r['detaylar'], (string)$r['musteri_adi']);
    $fark = null;
    if ($ay['tarih']) $fark = (int)$bugun->diff(new DateTimeImmutable($ay['tarih']))->format('%r%a');
    $adm = json_decode((string)$r['adimlar'], true);
    $adm = is_array($adm) ? $adm : [];
    $toplam = count($adm); $biten = 0; $siradaki = '';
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
    $kod = preg_match('/^ET-\d{1,3}$/i', (string)$r['sablon_kod']) ? strtoupper($r['sablon_kod']) : '';
    $sip[] = [
      'id' => (int)$r['id'], 'no' => (string)$r['siparis_no'], 'cift' => $ay['cift'], 'musteri' => (string)$r['musteri_adi'],
      'urun' => (string)$r['urun_tipi'], 'uyari' => trim((string)$r['uyari_notu']), 'tarih' => $ay['tarih'], 'fark' => $fark,
      'toplam' => $toplam, 'biten' => $biten, 'asama' => $asamaAd, 'hazir' => $hazir, 'bekle' => $bekle, 'folyo' => (bool)$r['folyo'],
      'atanan' => (string)$r['atanan'], 'atanan_id' => (int)$r['atanan_kullanici_id'],
      'kaynak' => trim((string)$r['whatsapp_raw']) !== '' ? 'WhatsApp' : (trim((string)$r['web_siparis_no']) !== '' ? 'Web' : ''),
      'sablon_kod' => $kod, 'renk' => ky_renk_etiketi($r['metal_renk']),
    ];
  }

  // Siralama: yaklasan (tarih artan) once, sonra gecikenler (en yeni gecikmis once), tarihsizler en sonda
  $sirala = static function (array $a, array $b): int {
    $ka = $a['fark'] === null ? 2 : ($a['fark'] >= 0 ? 0 : 1);
    $kb = $b['fark'] === null ? 2 : ($b['fark'] >= 0 ? 0 : 1);
    if ($ka !== $kb) return $ka <=> $kb;
    if ($ka === 0) return $a['fark'] <=> $b['fark'];
    if ($ka === 1) return $b['fark'] <=> $a['fark'];
    return $a['id'] <=> $b['id'];
  };
  usort($sip, $sirala);

  $ozet = ['aktif' => count($sip), 'geciken' => 0, 'bugun' => 0, 'yarin' => 0, 'tarihsiz' => 0,
           'sirada' => 0, 'uretimde' => 0, 'folyo_bekleyen' => 0, 'beklemede' => 0, 'hazir' => 0, 'etiket_bekleyen' => 0, 'etiket_eksik' => 0];
  foreach ($sip as $o) {
    if ($o['fark'] === null) $ozet['tarihsiz']++;
    elseif ($o['fark'] < 0) $ozet['geciken']++;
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

/** Etiket bekleyenler: aktif, beklemede degil, folyosu/etiketi basilmamis (isaret yoksa), cift adi var. */
function ky_etiket_bekleyenler(array $sip): array {
  return array_values(array_filter($sip, static fn($o) => !$o['bekle'] && !$o['folyo'] && $o['cift'] !== ''));
}

function ky_gecikme_cip(?int $fark, ?string $tarih): array {
  if ($fark === null) return ['', 'Tarih yok'];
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
