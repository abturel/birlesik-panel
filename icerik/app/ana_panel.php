<?php
/**
 * Ana sayfa kontrol paneli: siparis ozetine (ana_veri.php) ek olarak eski atolye modullerinden yalniz OKUMA.
 * Her bolum kendi try/catch'inde; bir tablo yoksa ya da bozuksa o kart bos gorunur, sayfa calisir.
 */
require_once __DIR__ . '/ana_veri.php';

function ky_panel_veri(array $sip): array {
  $pdo = db(); $v = [];
  $guvenli = static function (callable $f, $bos) { try { return $f(); } catch (Throwable $e) { error_log('ana panel: ' . $e->getMessage()); return $bos; } };

  // Yapilacaklar (admin_todo): bitmemisler, sabit/acil once
  $v['todo'] = $guvenli(fn() => $pdo->query("SELECT id, gorev, acil, (sabit = 1 OR pinned = 1) AS sabit, olusturma_tarihi FROM admin_todo
      WHERE COALESCE(NULLIF(status, ''), durum, 'bekliyor') NOT IN ('tamamlandi', 'tamam', 'bitti', 'done')
      ORDER BY (sabit = 1 OR pinned = 1) DESC, acil DESC, olusturma_tarihi DESC")->fetchAll(), []);

  // Emanet: acik kayitlar (verdik / aldik)
  $v['emanet'] = $guvenli(function () use ($pdo) {
    $r = $pdo->query("SELECT SUM(islem_tipi = 'verdik') AS verdik, SUM(islem_tipi = 'aldik') AS aldik, COUNT(DISTINCT COALESCE(cari_id, cari_dukkan)) AS cari
                      FROM emanetler WHERE durum = 'acik'")->fetch();
    return ['verdik' => (int)$r['verdik'], 'aldik' => (int)$r['aldik'], 'cari' => (int)$r['cari']];
  }, ['verdik' => 0, 'aldik' => 0, 'cari' => 0]);

  // Malzeme eksikleri (personelin yazdigi notlar)
  $v['malzeme'] = $guvenli(fn() => $pdo->query('SELECT not_metni, ekleyen_kullanici, olusturma_tarihi FROM malzeme_notlari ORDER BY olusturma_tarihi DESC')->fetchAll(), []);

  // Son bildirimler
  $v['bildirim'] = $guvenli(fn() => $pdo->query("SELECT tip, mesaj, siparis_no, tarih FROM bildirimler ORDER BY id DESC LIMIT 5")->fetchAll(), []);
  $v['bildirim_bugun'] = $guvenli(fn() => (int)$pdo->query('SELECT COUNT(*) FROM bildirimler WHERE tarih >= CURDATE()')->fetchColumn(), 0);

  // Son 7 gun: hazirlanan / kargolanan (gunluk_istatistik) + bugun kargolanan (gonderilenler)
  $v['hafta'] = $guvenli(function () use ($pdo) {
    $g = [];
    for ($i = 6; $i >= 0; $i--) { $t = date('Y-m-d', strtotime("-$i day")); $g[$t] = ['hazirlanan' => 0, 'kargolanan' => 0]; }
    $st = $pdo->query("SELECT tarih, hazirlanan, kargolanan FROM gunluk_istatistik WHERE tarih >= CURDATE() - INTERVAL 6 DAY");
    foreach ($st as $r) if (isset($g[$r['tarih']])) $g[$r['tarih']] = ['hazirlanan' => (int)$r['hazirlanan'], 'kargolanan' => (int)$r['kargolanan']];
    return $g;
  }, []);
  $v['gonderilen_bugun'] = $guvenli(fn() => (int)$pdo->query('SELECT COUNT(*) FROM gonderilenler WHERE gonderilme >= CURDATE()')->fetchColumn(), 0);
  $v['gonderilen_hafta'] = $guvenli(fn() => (int)$pdo->query('SELECT COUNT(*) FROM gonderilenler WHERE gonderilme >= CURDATE() - INTERVAL 6 DAY')->fetchColumn(), 0);

  // Duyurular (monitor)
  $v['duyuru'] = $guvenli(fn() => (int)$pdo->query('SELECT COUNT(*) FROM duyurular WHERE aktif = 1')->fetchColumn(), 0);

  // Atolye taksitleri (odeme_taksitleri) - odeme takvimine ek
  $v['taksit'] = $guvenli(function () use ($pdo) {
    $r = $pdo->query("SELECT SUM(vade_tarihi < CURDATE()) AS gec, SUM(vade_tarihi BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY) AS yakin, COUNT(*) AS acik
                      FROM odeme_taksitleri WHERE durum <> 'odendi'")->fetch();
    return ['gec' => (int)$r['gec'], 'yakin' => (int)$r['yakin'], 'acik' => (int)$r['acik']];
  }, ['gec' => 0, 'yakin' => 0, 'acik' => 0]);

  // Tedarikci borclari (migration 019)
  $v['tedarikci'] = $guvenli(function () use ($pdo) { require_once __DIR__ . '/tedarikci.php'; return td_panel($pdo); },
    ['toplam' => 0, 'gecen' => 0, 'hafta' => 0, 'gecen_sayi' => 0, 'tedarikci' => 0, 'gec_adet' => 0, 'yakin_adet' => 0, 'en_yakin' => null]);

  // ikas son cekim
  $v['ikas'] = $guvenli(function () use ($pdo) {
    $st = $pdo->query("SELECT anahtar, deger FROM ikas_ayar WHERE anahtar IN ('son_sonuc', 'son_basarili_ms', 'urun_son_cekim')");
    $a = []; foreach ($st as $r) $a[$r['anahtar']] = (string)$r['deger'];
    $s = json_decode($a['son_sonuc'] ?? '', true);
    return ['zaman' => is_array($s) ? (string)($s['zaman'] ?? '') : '', 'ok' => is_array($s) ? !empty($s['ok']) : null,
            'basarili' => !empty($a['son_basarili_ms']) ? date('Y-m-d H:i', (int)((int)$a['son_basarili_ms'] / 1000)) : '',
            'urun' => explode('|', $a['urun_son_cekim'] ?? '')[0] ?? ''];
  }, ['zaman' => '', 'ok' => null, 'basarili' => '', 'urun' => '']);

  // Sosyal medya paketleri
  $v['sosyal'] = $guvenli(function () use ($pdo) {
    $r = $pdo->query("SELECT SUM(durum = 'hazir') AS hazir, SUM(durum = 'hata') AS hata FROM sosyal_paket")->fetch();
    $g = (int)$pdo->query("SELECT COUNT(*) FROM sosyal_gonderi WHERE durum IN ('hazir', 'onayli', 'taslak')")->fetchColumn();
    return ['hazir' => (int)$r['hazir'], 'hata' => (int)$r['hata'], 'bekleyen' => $g];
  }, ['hazir' => 0, 'hata' => 0, 'bekleyen' => 0]);

  // Personel: acik islerin kime atandigi (siparis ozetinden)
  $p = [];
  foreach ($sip as $o) {
    if ($o['hazir']) continue;
    $k = $o['atanan'] !== '' ? $o['atanan'] : '';
    $p[$k] ??= ['ad' => $k, 'id' => (int)$o['atanan_id'], 'is' => 0, 'geciken' => 0, 'bugun' => 0];
    $p[$k]['is']++;
    if ($o['geciken']) $p[$k]['geciken']++;
    if ($o['fark'] === 0) $p[$k]['bugun']++;
  }
  uasort($p, static fn($a, $b) => [$a['ad'] === '', -$a['is']] <=> [$b['ad'] === '', -$b['is']]);
  $v['personel'] = array_values($p);
  return $v;
}

/** "2026-12-16 13:10" -> "bugün 13:10" / "dün 09:12" / "14.12 18:00" */
function ky_zaman_kisa(string $z): string {
  if ($z === '' || ($t = strtotime($z)) === false) return '—';
  $g = date('Y-m-d', $t);
  if ($g === date('Y-m-d')) return 'bugün ' . date('H:i', $t);
  if ($g === date('Y-m-d', strtotime('-1 day'))) return 'dün ' . date('H:i', $t);
  return date('d.m H:i', $t);
}
