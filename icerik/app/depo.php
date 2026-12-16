<?php
/**
 * Sunucu deposu: eskiden tarayicida (localStorage) duran kayitlar.
 *  - 'k' = kullaniciya ozel (kullanici_depo): arayuz tercihleri, taslaklar, kisisel API anahtarlari
 *  - 'o' = ortak (ortak_depo): sablonlar, kurallar; yazmak yalniz yonetici
 * Sayfa, ky_depo_boot('grup') ile degerleri sayfaya gomer; assets/ui/ky-depo.js ayni (eszamanli)
 * getItem/setItem/removeItem arayuzunu verir, yazmalari sunucuya yollar ve tarayicidaki eski kopyayi bir kez tasir.
 * Listede olmayan anahtarlar tarayicida kalir (cihaza ozel: monitor ekraninin son duyurusu vb.).
 */
require_once __DIR__ . '/auth.php';

const KY_DEPO_MAX = 20000000; // anahtar basina bayt (Trendyol calisma kitabi buyuk olabilir)
const KY_DEPO_YEDEK = '#yerel-yedek'; // sunucuda farkli deger varken tarayicidan gelen kopya bu ekle saklanir

const KY_DEPO = [
  // Atolye: yonetici ekrani, personel ekrani, ayarlar
  'atolye' => [
    'k' => ['adminSonBildirimTarih', 'adminBildirimSes', 'kyAdminTodoGizli', 'kyAdminPayGizli', 'kyAdminNoteAlerts_v1',
            'kyAdminBildirimPano_v1', 'kyAdminBildirimPanoKaldirilan_v1', 'kyAdminBildirimPanoFiltre', 'kyAdminBildirimPanoAcik',
            'ky_todo_column_width_v1', 'ky_payment_column_width_v1', 'ky_sutun_gizle_v1', 'kyh_ses_ayar', 'kyh_motivasyon_panel_kapali',
            'personelMalzemePanel', 'personelEmanetPanel'],
    'o' => [],
  ],
  // Ana sayfa: etiket yapistirma alani ve secimler
  'ana' => ['k' => ['ana_etiket_liste', 'ana_etiket_secim'], 'o' => []],
  // Ozel model baski taslagi (api/ozel-baski.php yazar; dosyalar storage/ozel-baski/<kullanici>/)
  'ozel-baski' => ['k' => ['ozel_baski'], 'o' => []],
  // Eski ikas yeni urun modulu
  'ikas-eski' => [
    'k' => ['ky_newprod_settings', 'ky_ai_provider', 'ky_openai_key', 'ky_anthropic_key', 'ky_test_mode'],
    'o' => ['ky_product_templates_v3', 'ky_product_templates_v2'],
  ],
  'trendyol' => [
    'k' => ['kyhome_trendyol_draft_v1', 'kyhome_trendyol_wb_v1', 'kyhome_openai_key'],
    'o' => ['kyhome_brand_notes', 'kyhome_standard_block', 'kyhome_title_rules', 'kyhome_trendyol_np_rules', 'trendyol_panel_v2'],
  ],
  'blog' => ['k' => ['kyhome_openai_key'], 'o' => ['kyhome_blog_rules', 'kyhome_blog_links', 'kyhome_blog_imgstyle']],
  'meta' => ['k' => ['kyhome_openai_key'], 'o' => ['kyhome_brand_dna', 'kyhome_meta_spend', 'kyhome_meta_prices']],
  'urun-asistani' => ['k' => ['ky_product_ai_key_v1'], 'o' => []],
];

/** Statik HTML modulu -> grup (modules/_gate.php) */
const KY_DEPO_HTML = [
  'ikas/index.html' => 'ikas-eski',
  'trendyol/urun-duzenleyici.html' => 'trendyol',
  'trendyol/panel-v2.html' => 'trendyol',
  'blog/index.html' => 'blog',
  'meta/index.html' => 'meta',
];

/** anahtar -> 'k'|'o' (yedek ekli anahtarlar da) ; null = bilinmiyor */
function ky_depo_kapsam(string $anahtar): ?string {
  $a = str_ends_with($anahtar, KY_DEPO_YEDEK) ? substr($anahtar, 0, -strlen(KY_DEPO_YEDEK)) : $anahtar;
  foreach (KY_DEPO as $g) {
    if (in_array($a, $g['k'], true)) return 'k';
    if (in_array($a, $g['o'], true)) return 'o';
  }
  return null;
}

/** @return array<string,string> anahtar => deger */
function ky_depo_oku(array $anahtarlar): array {
  $uid = (int)($_SESSION['uid'] ?? 0); $out = [];
  $k = array_values(array_filter($anahtarlar, fn($a) => ky_depo_kapsam($a) === 'k'));
  $o = array_values(array_filter($anahtarlar, fn($a) => ky_depo_kapsam($a) === 'o'));
  if ($k && $uid > 0) {
    $st = db()->prepare('SELECT anahtar, deger FROM kullanici_depo WHERE kullanici_id = ? AND anahtar IN (' . implode(',', array_fill(0, count($k), '?')) . ')');
    $st->execute(array_merge([$uid], $k));
    foreach ($st as $r) $out[$r['anahtar']] = $r['deger'];
  }
  if ($o) {
    $st = db()->prepare('SELECT anahtar, deger FROM ortak_depo WHERE anahtar IN (' . implode(',', array_fill(0, count($o), '?')) . ')');
    $st->execute($o);
    foreach ($st as $r) $out[$r['anahtar']] = $r['deger'];
  }
  return $out;
}

/** Deger null ise siler. Hata: RuntimeException (kullaniciya gosterilebilir metin). */
function ky_depo_yaz(string $anahtar, ?string $deger): void {
  $kap = ky_depo_kapsam($anahtar);
  if ($kap === null) throw new RuntimeException('Bilinmeyen anahtar.');
  if ($deger !== null && strlen($deger) > KY_DEPO_MAX) throw new RuntimeException('Veri çok büyük (en çok 20 MB).');
  if ($kap === 'o') {
    if (!ky_is_admin()) throw new RuntimeException('Ortak kayıtları yalnız yönetici değiştirebilir.');
    if ($deger === null) { db()->prepare('DELETE FROM ortak_depo WHERE anahtar = ?')->execute([$anahtar]); return; }
    db()->prepare('INSERT INTO ortak_depo (anahtar, deger, guncelleyen) VALUES (?,?,?) ON DUPLICATE KEY UPDATE deger = VALUES(deger), guncelleyen = VALUES(guncelleyen)')
        ->execute([$anahtar, $deger, mb_substr((string)($_SESSION['kadi'] ?? ''), 0, 60)]);
    return;
  }
  $uid = (int)($_SESSION['uid'] ?? 0);
  if ($uid <= 0) throw new RuntimeException('Oturum gerekli.');
  if ($deger === null) { db()->prepare('DELETE FROM kullanici_depo WHERE kullanici_id = ? AND anahtar = ?')->execute([$uid, $anahtar]); return; }
  db()->prepare('INSERT INTO kullanici_depo (kullanici_id, anahtar, deger) VALUES (?,?,?) ON DUPLICATE KEY UPDATE deger = VALUES(deger)')
      ->execute([$uid, $anahtar, $deger]);
}

/** Tarayicidaki tasinmis kopyalar silinsin mi? Eski paneller ayni alan adinda calisirken KAPALI (onlarin verisi bozulmasin). */
function ky_depo_yerel_sil(): bool { return defined('DEPO_YEREL_SIL') && DEPO_YEREL_SIL === true; }

/** Sayfaya (head icinde, diger scriptlerden ONCE) depo verisini ve ky-depo.js'i basar. Oturum yoksa yalniz yedek (tarayici) modu. */
function ky_depo_boot(string $grup): string {
  $g = KY_DEPO[$grup] ?? ['k' => [], 'o' => []];
  $kap = [];
  foreach ($g['k'] as $a) $kap[$a] = 'k';
  if (ky_is_admin()) foreach ($g['o'] as $a) $kap[$a] = 'o';
  $v = []; $hata = false;
  if (ky_logged_in() && $kap) {
    try { $v = ky_depo_oku(array_keys($kap)); } catch (Throwable $e) { $hata = true; error_log('depo boot: ' . $e->getMessage()); }
  }
  $boot = ky_logged_in() ? ['api' => ky_app_url('api/depo.php'), 'csrf' => csrf_token(), 'grup' => $grup, 'k' => $kap ?: new stdClass(),
           'v' => $v ?: new stdClass(), 'sil' => ky_depo_yerel_sil(), 'hata' => $hata] : null;
  $js = ky_app_url('assets/ui/ky-depo.js') . '?v=' . (int)@filemtime(__DIR__ . '/../assets/ui/ky-depo.js');
  return '<script>window.__KYDEPO=' . json_encode($boot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) . ';</script>'
       . '<script src="' . htmlspecialchars($js, ENT_QUOTES) . '"></script>';
}
