<?php
/**
 * Ayarlar sayfasindaki dogrudan duzenlenen kucuk ayarlar (yalniz yonetici). Degerler mevcut anahtarlarda kalir (tasima = yalniz arayuz).
 *   GET  ?api=durum | oa_sablon (ikas ozel alan tanimlari + kategoriler + kategori sablonlari)
 *   POST ?api=ikas_baslangic {tarih} | kapasite {adet} | hazir_metin {liste[]} | odeme_kural {kontrol, tekrar_saat, ertele_uyari} | bildirim_saat {saat} | oa_sablon {kat, secim}
 * Yapay zeka modeli: ai-model.php; ikas yazma: ikas-yaz.php.
 */
require __DIR__ . '/app/auth.php';
require_login();
require_once __DIR__ . '/app/ikas.php';
require_once __DIR__ . '/app/bildirim.php';
require_once __DIR__ . '/modules/atolye/api/etiket_pdf.inc.php';
$out = static function (array $d, int $kod = 200): never {
  http_response_code($kod); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
  echo json_encode($d, JSON_UNESCAPED_UNICODE); exit;
};
if (!ky_is_admin()) $out(['ok' => false, 'hata' => 'Yalnız yönetici.'], 403);
$pdo = db();
$durum = static function () use ($pdo): array {
  $maske = static fn(string $s) => $s === '' ? '' : str_repeat('•', 6) . substr($s, -4);
  return ['ok' => true,
    'ikas' => ['yapilandirildi' => ikas_yapilandirildi(), 'magaza' => (string)IKAS_STORE, 'client_id' => $maske((string)IKAS_CLIENT_ID),
               'baslangic' => (string)ikas_ayar('baslangic_tarihi', ''), 'son' => (static function () { $j = json_decode((string)ikas_ayar('son_sonuc', ''), true); return is_array($j) ? ['zaman' => (string)($j['zaman'] ?? ''), 'ok' => !empty($j['ok'])] : null; })()],
    'kapasite' => ikas_etiket_kapasite(),
    'hazir_metin' => ky_etiket_hazir_metin($pdo),
    'odeme' => ['kontrol' => ou_kontrol_acik(), 'tekrar_saat' => ou_tekrar_saat(), 'ertele_uyari' => ou_ertele_uyari(), 'sinir' => OU_AYAR_SINIR, 'vadeli' => count(td_vadeli_idleri())],
    'bildirim' => ['saat' => bl_ozet_saat(), 'son_cekim' => bl_son_cekim(), 'kurulu' => bl_tetik_kurulu()],
    'sistem' => ['gelistirme' => ky_gelistirme(), 'php' => PHP_VERSION, 'ikas_okuma' => ikas_yapilandirildi()],
  ];
};
$api = (string)($_GET['api'] ?? '');
try {
  if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($api === 'durum') $out($durum());
    if ($api === 'oa_sablon') {
      require_once __DIR__ . '/app/urun_ekle.php';
      $tan = []; $hata = '';
      try { $tan = oa_tanimlar(); } catch (Throwable $e) { $hata = ikas_hata_ipucu($e->getMessage()) ?: 'ikas\'a ulaşılamadı'; }
      $out(['ok' => true, 'tanimlar' => $tan, 'hata' => $hata, 'kategoriler' => ue_kategoriler($pdo), 'sablonlar' => (object)oa_sablonlar()]);
    }
    $out(['ok' => false, 'hata' => 'bilinmeyen işlem'], 404);
  }
  ky_origin_guard();
  if (!csrf_valid()) $out(['ok' => false, 'hata' => 'Oturum süresi doldu, sayfayı yenileyin.'], 403);
  $b = json_decode((string)file_get_contents('php://input', false, null, 0, 20000), true) ?: [];
  switch ($api) {
    case 'ikas_baslangic':
      $t = trim((string)($b['tarih'] ?? ''));
      if ($t !== '') { $d = DateTime::createFromFormat('!Y-m-d', $t); if (!$d || $d->format('Y-m-d') !== $t) throw new RuntimeException('Tarih geçersiz.'); }
      ikas_ayar_yaz('baslangic_tarihi', $t !== '' ? $t : null); break;
    case 'kapasite':
      $n = (int)($b['adet'] ?? 0); if ($n < 1 || $n > 500) throw new RuntimeException('Kapasite 1–500 olmalı.');
      ikas_ayar_yaz('etiket_sayfa_kapasite', (string)$n); break;
    case 'hazir_metin':
      $l = ky_etiket_hazir_metin_temizle(is_array($b['liste'] ?? null) ? $b['liste'] : []);
      $pdo->prepare("INSERT INTO etiket_store (k, v, updated_by) VALUES ('kyhome_hazir_metin_v1', ?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v), updated_by = VALUES(updated_by)")
          ->execute([json_encode($l, JSON_UNESCAPED_UNICODE), mb_substr((string)($_SESSION['kadi'] ?? ''), 0, 60)]); break;
    case 'odeme_kural':
      if (array_key_exists('kontrol', $b)) ikas_ayar_yaz('ou_kontrol', !empty($b['kontrol']) ? '1' : '0');
      foreach (OU_AYAR_SINIR as $k => [$en, $ek]) {
        if (!isset($b[$k])) continue;
        $n = (int)$b[$k]; if ($n < $en || $n > $ek) throw new RuntimeException("Değer {$en}–{$ek} arasında olmalı.");
        ikas_ayar_yaz('ou_' . $k, (string)$n);
      } break;
    case 'oa_sablon':
      require_once __DIR__ . '/app/urun_ekle.php';
      if (!in_array((string)($b['kat'] ?? ''), array_column(ue_kategoriler($pdo), 'id'), true)) throw new RuntimeException('Kategori bulunamadı.');
      $s = oa_sablon_kaydet((string)$b['kat'], $b['secim'] ?? []);
      $out(['ok' => true, 'sablonlar' => (object)$s]);
    case 'bildirim_saat':
      $s = trim((string)($b['saat'] ?? '')); if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $s)) throw new RuntimeException('Saat SS:DD biçiminde olmalı.');
      ikas_ayar_yaz('bl_ozet_saat', $s); break;
    default: $out(['ok' => false, 'hata' => 'bilinmeyen işlem'], 404);
  }
  $out($durum());
} catch (RuntimeException $e) {
  $out(['ok' => false, 'hata' => $e->getMessage()], 422);
} catch (Throwable $e) {
  error_log('ayar-api: ' . get_class($e));
  $out(['ok' => false, 'hata' => 'Sunucu hatası.'], 500);
}
