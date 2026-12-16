<?php
// Siparis listesi (yalniz admin): etkinlik tarihine gore acil siparisler en ustte; Ahmet one alabilir / sirayi degistirebilir.
// Siralama tek kuraldan gelir (app/siparis_kural.php). Eski ekran: ac.php?m=siparisler ("Klasik gorunum").
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';
require __DIR__ . '/app/parca.php';
require __DIR__ . '/app/folyo.php';
require_once __DIR__ . '/app/ikas.php';
require_once __DIR__ . '/app/etiket_sablon.php';

/** Folyo + etiket sayfasi penceresi icin siparis durumu. */
function sp_folyo_yanit(PDO $pdo, int $sid, array $uyari = []): array {
  $st = $pdo->prepare('SELECT musteri_adi, etkinlik_tarihi, metal_renk, cikolata_adedi, etiket_sayfa, etiket_sayfa_elle, etiket_sablon_id, etiket_kodu FROM siparisler WHERE id = ?');
  $st->execute([$sid]); $s = $st->fetch();
  [$n1, $n2] = folyo_isimler((string)$s['musteri_adi']);
  $cift = trim($n1 . ($n2 !== '' ? ' & ' . $n2 : ''));
  $tarih = $s['etkinlik_tarihi'] ? date('d.m.Y', strtotime((string)$s['etkinlik_tarihi'])) : '';
  $kalem = [];
  foreach (folyo_siparis_kalemleri($pdo, $sid) as $k) {
    $metin = $k['metin_mod'] === 'ozel' ? (string)$k['ozel_metin'] : trim($cift . ($k['metin_mod'] === 'isim_tarih' && $tarih !== '' ? ' ' . $tarih : ''));
    $kalem[] = ['id' => (int)$k['id'], 'tur' => $k['tur'], 'mod' => $k['metin_mod'], 'ozel' => (string)$k['ozel_metin'], 'adet' => (int)$k['adet'], 'durum' => $k['durum'], 'kaynak' => $k['kaynak'], 'metin' => $metin];
  }
  $tur = array_map(static fn($t) => ['id' => (int)$t['id'], 'ad' => $t['ad']], folyo_turler($pdo));
  return ['ok' => true, 'cift' => $cift, 'renk' => ky_renk_etiketi($s['metal_renk']), 'tarih' => $tarih, 'kalemler' => $kalem, 'turler' => $tur, 'uyari' => array_values($uyari),
          'etiket' => ['cikolata' => $s['cikolata_adedi'] === null ? null : (int)$s['cikolata_adedi'], 'sayfa' => $s['etiket_sayfa'] === null ? null : (int)$s['etiket_sayfa'], 'elle' => (bool)$s['etiket_sayfa_elle'], 'kapasite' => ikas_etiket_kapasite(),
          'sablon_id' => $s['etiket_sablon_id'] === null ? null : (int)$s['etiket_sablon_id'], 'kod' => (string)$s['etiket_kodu'],
          'sablonlar' => array_map(static fn($r) => ['id' => (int)$r['id'], 'kod' => (string)$r['kod'], 'ad' => (string)$r['ad'],
            'bg_eksik' => !ky_etiket_bg_mutlak($r['arka_plan_gold']) && !ky_etiket_bg_mutlak($r['arka_plan_silver'])],
            $pdo->query('SELECT id, kod, ad, arka_plan_gold, arka_plan_silver FROM etiket_sablonlari WHERE aktif = 1 ORDER BY sira, id')->fetchAll())]];
}

/* ---------- Yazma islemleri: yalniz POST + CSRF, parametreli sorgu ---------- */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  $cik = static function (array $d, int $kod = 200): never { http_response_code($kod); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; };
  if (!csrf_valid()) $cik(['ok' => false, 'hata' => 'Oturum süresi doldu, sayfayı yenileyin.'], 403);
  $pdo = db();
  $eylem = (string)($_POST['eylem'] ?? '');
  $id = (int)($_POST['id'] ?? 0);
  $gecmis = static function (int $sid, string $alan, $eski, $yeni) use ($pdo): void {
    try {
      $pdo->prepare('INSERT INTO siparis_gecmis (siparis_id, kullanici_id, kullanici_adi, degisen_alan, eski_deger, yeni_deger) VALUES (?,?,?,?,?,?)')
          ->execute([$sid, (int)($_SESSION['uid'] ?? 0), (string)($_SESSION['kadi'] ?? ''), $alan, (string)$eski, (string)$yeni]);
    } catch (Throwable $e) { /* gecmis yazilamasa da islem surer */ }
  };
  try {
    if ($eylem === 'sirala') {
      // ids: gorunen sirayla siparis id'leri; n: bastan kac tanesi sabitlenecek (kalanlarin sabiti kalkar)
      $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)($_POST['ids'] ?? ''))), static fn($x) => $x > 0)));
      $n = max(0, min(count($ids), (int)($_POST['n'] ?? 0)));
      if (!$ids || count($ids) > 1000) $cik(['ok' => false, 'hata' => 'Geçersiz liste.'], 400);
      $pdo->beginTransaction();
      $st = $pdo->prepare('UPDATE siparisler SET manuel_sira = ? WHERE id = ?');
      foreach ($ids as $k => $sid) $st->execute([$k < $n ? $k + 1 : null, $sid]);
      $pdo->commit();
      $cik(['ok' => true]);
    }
    if ($eylem === 'folyo_cikti' || $eylem === 'folyo_kesildi') {
      // Siparisten dogrudan folyo ciktisi (Ahmet 05.12.2026: kuyruk karistirici). Secili siparislerin folyo isleri (kesilmis olanlar da:
      // yeniden cikti) doner; SVG tarayicida folyo kesim modulunun motoruyla yerlestirilir. Indirilince isler 'kesildi' olur.
      $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)($_POST['ids'] ?? ''))), static fn($x) => $x > 0)));
      if (!$ids || count($ids) > 300) $cik(['ok' => false, 'hata' => 'Sipariş seçin (en fazla 300).'], 400);
      $in = implode(',', array_fill(0, count($ids), '?'));
      if ($eylem === 'folyo_kesildi') {
        $jids = array_values(array_filter(array_map('intval', explode(',', (string)($_POST['isler'] ?? ''))), static fn($x) => $x > 0));
        if (!$jids) $cik(['ok' => false, 'hata' => 'İş yok.'], 400);
        $jin = implode(',', array_fill(0, count($jids), '?'));
        $pdo->prepare("UPDATE folyo_jobs SET status='cut', cut_at=UTC_TIMESTAMP() WHERE status='pending' AND id IN ($jin) AND siparis_id IN ($in)")->execute([...$jids, ...$ids]);
        folyo_isaret_esitle($pdo, $ids); // siparis_folyo.durum -> kesildi + hepsi kesildiyse 'folyo basildi' isareti (kesim moduluyle ayni)
        $cik(['ok' => true]);
      }
      $uyari = [];
      foreach ($ids as $sid) foreach (folyo_siparis_senkron($pdo, $sid) as $u) $uyari[$sid][] = $u; // isim/tarih/sablon guncel
      $kalem = count($ids) === 1 ? (int)($_POST['kalem'] ?? 0) : 0; // satirdaki tek folyo butonu: yalniz o kalem
      $st = $pdo->prepare("SELECT j.id, j.siparis_id, f.id AS kalem_id, f.tur, j.name1, j.name2, j.date_text, j.template_title, j.template_data, j.quantity, j.status
        FROM siparis_folyo f JOIN folyo_jobs j ON j.id = f.job_id WHERE f.siparis_id IN ($in)" . ($kalem > 0 ? ' AND f.id = ?' : '') . " ORDER BY f.siparis_id, f.id");
      $st->execute($kalem > 0 ? [...$ids, $kalem] : $ids);
      $isler = []; $var = [];
      foreach ($st->fetchAll() as $j) { $j['template_data'] = json_decode((string)$j['template_data'], true); $isler[] = $j; $var[(int)$j['siparis_id']] = true; }
      $no = $pdo->prepare("SELECT id, siparis_no FROM siparisler WHERE id IN ($in)"); $no->execute($ids);
      $eksik = [];
      foreach ($no->fetchAll() as $r) if (empty($var[(int)$r['id']])) $eksik[] = $r['siparis_no'] . (isset($uyari[(int)$r['id']]) ? ' (' . implode(' ', $uyari[(int)$r['id']]) . ')' : ' (folyo kalemi yok)');
      $ayar = json_decode((string)$pdo->query('SELECT data FROM folyo_settings WHERE id = 1')->fetchColumn() ?: '{}', true);
      $ayar = array_merge(['width' => 140, 'gap' => 3, 'margin' => 2, 'rotate' => true], is_array($ayar) ? $ayar : []);
      $cik(['ok' => true, 'isler' => $isler, 'eksik' => $eksik, 'ayar' => ['width' => (float)$ayar['width'], 'gap' => (float)$ayar['gap'], 'margin' => (float)$ayar['margin'], 'rotate' => (bool)$ayar['rotate']]]);
    }
    if ($id <= 0) $cik(['ok' => false, 'hata' => 'Sipariş yok.'], 400);
    $var = $pdo->prepare('SELECT oncelik, etkinlik_tarihi, detaylar, etiket_sayfa, ikas_urun_id FROM siparisler WHERE id = ?');
    $var->execute([$id]);
    $eski = $var->fetch();
    if (!$eski) $cik(['ok' => false, 'hata' => 'Sipariş bulunamadı.'], 404);

    if ($eylem === 'sabitle') {            // en uste: mevcut sabitleri bir asagi it, bunu 1 yap
      $pdo->beginTransaction();
      $pdo->prepare('UPDATE siparisler SET manuel_sira = manuel_sira + 1 WHERE manuel_sira IS NOT NULL AND id <> ?')->execute([$id]);
      $pdo->prepare('UPDATE siparisler SET manuel_sira = 1 WHERE id = ?')->execute([$id]);
      $pdo->commit();
      $cik(['ok' => true]);
    }
    if ($eylem === 'kaldir') {
      $pdo->prepare('UPDATE siparisler SET manuel_sira = NULL WHERE id = ?')->execute([$id]);
      $cik(['ok' => true]);
    }
    if ($eylem === 'oncelik') {
      $d = (string)($_POST['deger'] ?? '');
      if (!isset(KY_ONCELIK_SIRA[$d])) $cik(['ok' => false, 'hata' => 'Geçersiz öncelik.'], 400);
      $pdo->prepare('UPDATE siparisler SET oncelik = ? WHERE id = ?')->execute([$d, $id]);
      $gecmis($id, 'oncelik', $eski['oncelik'], $d);
      $cik(['ok' => true]);
    }
    if ($eylem === 'tarih') {
      $t = ky_tarih_gecerli($_POST['tarih'] ?? '');
      if ($t === null) $cik(['ok' => false, 'hata' => 'Geçerli bir tarih seçin.'], 400);
      // detaylar metnindeki tarih de guncellenir: eski ekran ve sutun ayni kalsin
      $pdo->prepare('UPDATE siparisler SET etkinlik_tarihi = ?, detaylar = ? WHERE id = ?')
          ->execute([$t, ky_detay_tarih_guncelle((string)$eski['detaylar'], $t), $id]);
      $gecmis($id, 'etkinlik_tarihi', $eski['etkinlik_tarihi'], $t);
      folyo_siparis_senkron($pdo, $id); // kuyruktaki folyo islerinin tarihi de degissin
      $cik(['ok' => true]);
    }
    if ($eylem === 'etiket_sablon') { // etiket sablonu (Etiket Sablonlari); bos = sablonsuz. Etiket kodu (ET-NN) da sablon numarasiyla guncellenir.
      $tid = (int)($_POST['sablon_id'] ?? 0); $kod = null;
      if ($tid > 0) {
        $t = $pdo->prepare('SELECT kod FROM etiket_sablonlari WHERE id = ? AND aktif = 1'); $t->execute([$tid]); $tk = $t->fetchColumn();
        if ($tk === false) $cik(['ok' => false, 'hata' => 'Etiket şablonu bulunamadı.'], 400);
        if (preg_match('/(\d{1,3})\s*$/', (string)$tk, $m)) $kod = sprintf('ET-%02d', (int)$m[1]);
      }
      $o = $pdo->prepare('SELECT etiket_sablon_id, etiket_kodu FROM siparisler WHERE id = ?'); $o->execute([$id]); $ok = $o->fetch();
      $pdo->prepare('UPDATE siparisler SET etiket_sablon_id = ?, etiket_kodu = ? WHERE id = ?')->execute([$tid > 0 ? $tid : null, $tid > 0 ? $kod : $ok['etiket_kodu'], $id]);
      $gecmis($id, 'etiket_sablon_id', (string)$ok['etiket_sablon_id'], $tid > 0 ? (string)$tid : '');
      folyo_siparis_senkron($pdo, $id); // folyo isi etiket kodunu tasir
      $cik(sp_folyo_yanit($pdo, $id));
    }
    if ($eylem === 'folyo_sablonlar') {
      // Tek siparis "Folyo SVG" penceresi: tum folyo sablonlari bu siparisin isim/tarihiyle tarayicida cizilir; secilenler tek SVG.
      $st = $pdo->prepare('SELECT siparis_no, musteri_adi, etkinlik_tarihi, metal_renk FROM siparisler WHERE id = ?'); $st->execute([$id]); $s = $st->fetch();
      if (!$s) $cik(['ok' => false, 'hata' => 'Sipariş yok.'], 404);
      folyo_siparis_senkron($pdo, $id); // siparisin kalemleri guncel sablonla (N kurali dahil)
      [$n1, $n2] = folyo_isimler((string)$s['musteri_adi']);
      $sablonlar = [];
      foreach ($pdo->query('SELECT id, title, data FROM folyo_templates ORDER BY title')->fetchAll() as $t) {
        $d = json_decode((string)$t['data'], true); if (!is_array($d) || empty($d['nodes'])) continue;
        if (($d['model'] ?? 1) !== 2) { $d['model'] = 2; $d['scope'] = 'natural'; $d['groups'] = []; }
        $sablonlar[] = ['id' => (int)$t['id'], 'ad' => (string)$t['title'], 'grup' => (string)($d['category'] ?? ''), 'sira' => (int)($d['rank'] ?? 999999), 'data' => $d];
      }
      usort($sablonlar, static fn($a, $b) => [$a['grup'] === '' ? 1 : 0, $a['grup'], $a['sira'], $a['ad']] <=> [$b['grup'] === '' ? 1 : 0, $b['grup'], $b['sira'], $b['ad']]);
      $kalem = []; // siparisin folyo kalemleri: hangi sablon, kac adet, bekleyen is
      $q = $pdo->prepare("SELECT f.tur, f.adet, f.metin_mod, j.id job_id, j.status, j.template_data FROM siparis_folyo f LEFT JOIN folyo_jobs j ON j.id = f.job_id WHERE f.siparis_id = ? ORDER BY f.id");
      $q->execute([$id]);
      foreach ($q->fetchAll() as $k) {
        $d = json_decode((string)$k['template_data'], true);
        $kalem[] = ['tur' => (string)$k['tur'], 'sablon_id' => (int)($d['source_id'] ?? 0), 'adet' => (int)$k['adet'], 'tarihsiz' => $k['metin_mod'] === 'isim',
          'job_id' => $k['job_id'] ? (int)$k['job_id'] : null, 'kesildi' => $k['status'] === 'cut'];
      }
      $ayar = json_decode((string)$pdo->query('SELECT data FROM folyo_settings WHERE id = 1')->fetchColumn() ?: '{}', true);
      $ayar = array_merge(['width' => 140, 'gap' => 3, 'margin' => 2, 'rotate' => true], is_array($ayar) ? $ayar : []);
      $cik(['ok' => true, 'no' => (string)$s['siparis_no'], 'isim1' => $n1, 'isim2' => $n2,
        'tarih' => $s['etkinlik_tarihi'] ? date('d.m.Y', strtotime((string)$s['etkinlik_tarihi'])) : '', 'renk' => folyo_renk_esle($s['metal_renk']),
        'sablonlar' => $sablonlar, 'kalemler' => $kalem,
        'ayar' => ['width' => (float)$ayar['width'], 'gap' => (float)$ayar['gap'], 'margin' => (float)$ayar['margin'], 'rotate' => (bool)$ayar['rotate']]]);
    }
    if (in_array($eylem, ['folyo', 'folyo_ekle', 'folyo_guncelle', 'folyo_sil', 'etiket_sayfa'], true)) {
      $uyari = [];
      if ($eylem !== 'folyo') {
        $pdo->beginTransaction();
        if ($eylem === 'folyo_ekle') {
          folyo_kalem_ekle($pdo, $id, (int)($_POST['tur_id'] ?? 0), (string)($_POST['mod'] ?? 'isim_tarih'), (string)($_POST['ozel'] ?? ''), (int)($_POST['adet'] ?? 1), 'elle');
        } elseif ($eylem === 'etiket_sayfa') {
          $ham = trim((string)($_POST['sayfa'] ?? ''));
          if ($ham === '') { // otomatige don: ikas'tan hesaplanan son deger
            $o = $pdo->prepare('SELECT son_degerler FROM ikas_siparis_satir WHERE siparis_id = ? ORDER BY id LIMIT 1'); $o->execute([$id]);
            $sd = json_decode((string)$o->fetchColumn(), true);
            $oto = is_array($sd) && isset($sd['etiket_sayfa']) ? (int)$sd['etiket_sayfa'] : null;
            if (!is_array($sd) && !empty($eski['ikas_urun_id'])) { // elle girilen urunlu siparis: urunun cikolata adedinden
              require_once __DIR__ . '/app/urun_secim.php';
              $ub = ky_urun_bilgi($pdo, (string)$eski['ikas_urun_id']);
              $oto = $ub ? ikas_etiket_hesapla($ub['cikolata_adedi'], 1, 0, null)[1] : null;
            }
            $pdo->prepare('UPDATE siparisler SET etiket_sayfa = ?, etiket_sayfa_elle = 0 WHERE id = ?')->execute([$oto, $id]);
            $gecmis($id, 'etiket_sayfa', $eski['etiket_sayfa'] ?? '', 'otomatik');
          } else {
            $n = (int)$ham; if ($n < 0 || $n > 200) throw new RuntimeException('Sayfa sayısı 0–200 olmalı.');
            $pdo->prepare('UPDATE siparisler SET etiket_sayfa = ?, etiket_sayfa_elle = 1 WHERE id = ?')->execute([$n, $id]);
            $gecmis($id, 'etiket_sayfa', '', (string)$n);
          }
        } else {
          $kid = (int)($_POST['kid'] ?? 0);
          $k = $pdo->prepare('SELECT id FROM siparis_folyo WHERE id = ? AND siparis_id = ?'); $k->execute([$kid, $id]);
          if (!$k->fetchColumn()) throw new RuntimeException('Folyo kalemi bulunamadı.');
          if ($eylem === 'folyo_sil') { $u = folyo_kalem_sil($pdo, $kid); if ($u !== '') $uyari[] = $u; }
          else {
            $mod = (string)($_POST['mod'] ?? 'isim_tarih'); $ozel = trim(mb_substr((string)($_POST['ozel'] ?? ''), 0, 200));
            if (!isset(FOLYO_MODLAR[$mod])) throw new RuntimeException('Geçersiz yazı türü.');
            if ($mod === 'ozel' && $ozel === '') throw new RuntimeException('Farklı yazı boş olamaz.');
            $pdo->prepare('UPDATE siparis_folyo SET metin_mod = ?, ozel_metin = ?, adet = ? WHERE id = ?')->execute([$mod, $mod === 'ozel' ? $ozel : null, max(1, min(100, (int)($_POST['adet'] ?? 1))), $kid]);
            $r = folyo_kalem_senkron($pdo, $kid); if ($r['uyari'] !== '') $uyari[] = $r['uyari'];
            $gecmis($id, 'folyo', '', 'Folyo kalemi değişti (' . ($mod === 'ozel' ? 'farklı yazı' : ($mod === 'isim' ? 'tarihsiz' : 'isim + tarih')) . ')');
          }
        }
        if ($eylem === 'etiket_sayfa') folyo_siparis_senkron($pdo, $id); // folyo isi etiket sayfasini tasir
        $pdo->commit();
      }
      $cik(sp_folyo_yanit($pdo, $id, $uyari));
    }
    $cik(['ok' => false, 'hata' => 'Bilinmeyen işlem.'], 400);
  } catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('siparisler.php: ' . $e->getMessage());
    $cik(['ok' => false, 'hata' => $e instanceof RuntimeException ? $e->getMessage() : 'Kaydedilemedi.'], $e instanceof RuntimeException ? 422 : 500);
  }
}

/* ---------- Liste ---------- */
$veri = ky_ana_veri();
$veri['sip'] = ky_parca_zenginlestir($veri['sip']); // parca durumu: tamam / kim yapiyor / bosta (personel ekrani ve monitorle ayni kaynak)
$aktif = array_values(array_filter($veri['sip'], static fn($o) => !$o['bekle']));
$bekle = array_values(array_filter($veri['sip'], static fn($o) => $o['bekle']));
$sevEkle = static fn(array $g): array => array_map(static function (array $o): array { $o['sev'] = ky_aciliyet($o['fark'], $o['oncelik'], $o['hazir']); return $o; }, $g);
$aktif = $sevEkle($aktif); $bekle = $sevEkle($bekle);
$acil = count(array_filter($aktif, static fn($o) => $o['sev'] === 0 || $o['manuel_sira'] !== null)); // sabitlenenler de acil sekmesinde
$hafta = count(array_filter($aktif, static fn($o) => $o['sev'] <= 1 || $o['manuel_sira'] !== null));
$sekmeler = ['acil' => ['Acil', $acil], 'hafta' => ['Bu hafta', $hafta], 'tumu' => ['Tümü', count($aktif)], 'beklemede' => ['Beklemede', count($bekle)]];
$ilk = (string)($_GET['sekme'] ?? '');
if (!isset($sekmeler[$ilk])) $ilk = $acil > 0 ? 'acil' : 'tumu';
/* Satirdaki cikti butonlari: siparisin folyo kalemleri (is durumuyla) ve "Folyo eslenmemis" icin urunun esleme aramasi */
$kalemler = []; $eslemeAra = [];
$tumId = array_map(static fn($o) => (int)$o['id'], $veri['sip']);
if ($tumId) {
  $pdo = db(); $inL = implode(',', array_fill(0, count($tumId), '?'));
  $q = $pdo->prepare("SELECT f.id, f.siparis_id, f.tur, f.adet, f.job_id, j.status FROM siparis_folyo f LEFT JOIN folyo_jobs j ON j.id = f.job_id WHERE f.siparis_id IN ($inL) ORDER BY f.siparis_id, f.id");
  $q->execute($tumId);
  foreach ($q->fetchAll() as $k) $kalemler[(int)$k['siparis_id']][] = ['id' => (int)$k['id'], 'tur' => (string)$k['tur'], 'adet' => (int)$k['adet'], 'is' => (int)$k['job_id'] > 0, 'kesildi' => $k['status'] === 'cut'];
  $eksikId = array_values(array_map(static fn($o) => (int)$o['id'], array_filter($veri['sip'], static fn($o) => $o['folyo_eksik'])));
  if ($eksikId) {
    $inE = implode(',', array_fill(0, count($eksikId), '?'));
    $q = $pdo->prepare("SELECT s.id, iu.sku, iu.ad FROM siparisler s JOIN ikas_urun iu ON iu.id = COALESCE(s.ikas_urun_id,
      (SELECT x.urun_id FROM ikas_siparis_satir x WHERE x.siparis_id = s.id ORDER BY x.id LIMIT 1)) WHERE s.id IN ($inE)");
    $q->execute($eksikId);
    foreach ($q->fetchAll() as $r) $eslemeAra[(int)$r['id']] = trim((string)$r['sku']) !== '' ? (string)$r['sku'] : (string)$r['ad'];
  }
}
$app = static fn(string $p) => ky_e(ky_app_url($p));
$v = static fn(string $f) => '?v=' . (int)@filemtime(__DIR__ . '/assets/ui/' . $f);

/** Kalan gun rozeti: [sinif, yazi] */
$rozet = static function (array $o): array {
  $f = $o['fark'];
  if ($f === null) return ['rz--yok', 'Tarih yok'];
  if ($o['hazir']) return ['rz--tamam', 'Kargoya hazır'];
  if ($f < 0) return ['rz--gec', min(99, -$f) . ' gün geçti'];
  if ($f === 0) return ['rz--yakin', 'Bugün'];
  if ($f === 1) return ['rz--yakin', 'Yarın'];
  if ($f <= 2) return ['rz--yakin', $f . ' gün kaldı'];
  if ($f <= 7) return ['rz--hafta', $f . ' gün kaldı'];
  return ['rz--sonra', $f . ' gün kaldı'];
};

$satir = static function (array $o) use ($app, $rozet, $kalemler, $eslemeAra): void {
  [$rs, $ry] = $rozet($o);
  $sabit = $o['manuel_sira'] !== null;
  $ad = $o['cift'] !== '' ? $o['cift'] : $o['musteri'];
  $tamam = count(array_filter($o['parcalar'], static fn($p) => $p['tamam']));
  ?>
        <li class="sp sp--<?= (int)$o['sev'] ?><?= $sabit ? ' sp--sabit' : '' ?><?= ($o['fark'] !== null && $o['fark'] < 0 && !$o['hazir']) ? ' sp--gec' : '' ?>" data-id="<?= (int)$o['id'] ?>" data-sabit="<?= $sabit ? 1 : 0 ?>" data-sev="<?= (int)$o['sev'] ?>" draggable="false">
          <button type="button" class="sp-tut" data-tut aria-label="Sürükleyerek sırala: <?= ky_e($ad) ?>" title="Sürükleyerek sırala"><span></span><span></span><span></span></button>
          <div class="sp-ad">
            <label class="sp-sec" title="Seç (toplu folyo / etiket)"><input type="checkbox" data-sec value="<?= (int)$o['id'] ?>" aria-label="Seç: <?= ky_e($ad) ?>"></label>
            <?= ky_urun_gorsel($o['gorsel'], $o['urun'], 44, 'ug--sp') ?>
            <div class="sp-ad-m">
            <b><?= ky_e($ad) ?></b> <?php if ($o['ikas']): ?><span class="sp-kaynak sp-kaynak--ikas" title="ikas'tan geldi"><?= ky_ui_ikon('magaza') ?>ikas</span><?php else: ?><span class="sp-kaynak" title="Elle girildi<?= $o['kaynak'] !== '' ? ' (' . ky_e($o['kaynak']) . ')' : '' ?>"><?= ky_ui_ikon('kalem') ?>Elle</span><?php endif; ?><?php if ($sabit): ?> <span class="cip cip--marka">Sabit</span><?php endif; ?>
            <small><?= ky_e($o['kategori'] !== '' ? $o['kategori'] : $o['urun']) ?> · <?= ky_e($o['no']) ?><?php if ($o['uyari'] !== ''): ?> · <em class="sp-uyari"><?= ky_e(mb_strimwidth($o['uyari'], 0, 60, '…', 'UTF-8')) ?></em><?php endif; ?>
            <?php if ($o['parca_eksik']): ?><span class="sp-mini sp-mini--isaret" title="Üründen parça çıkmadı: Ürün eşleme ekranında parçalarını gir">Parça eşlenmemiş</span><?php endif; ?>
</small>
            </div>
          </div>
          <div class="sp-tarih">
            <span class="rz <?= $rs ?>"><?= ky_e($ry) ?></span>
            <span class="sp-tarih-duz">
              <button type="button" class="sp-tarih-btn" data-tarih-ac title="Etkinlik tarihini değiştir"><?= $o['tarih'] ? ky_e(ky_tarih_tr($o['tarih'])) : 'Tarih ekle' ?></button>
              <input type="date" class="sp-tarih-in" value="<?= ky_e((string)$o['tarih']) ?>" aria-label="Etkinlik tarihi" hidden>
            </span>
          </div>
          <div class="sp-onc">
            <select data-oncelik aria-label="Öncelik">
<?php foreach (KY_ONCELIK_AD as $k => $y): ?>
              <option value="<?= $k ?>"<?= $o['oncelik'] === $k ? ' selected' : '' ?>><?= ky_e($y) ?></option>
<?php endforeach; ?>
            </select>
          </div>
          <div class="sp-par" aria-label="Parçalar: <?= $tamam ?>/<?= count($o['parcalar']) ?> tamam">
<?php if (!$o['parcalar']): ?>
            <span class="par par--yok">Parça tanımı yok</span>
<?php endif; foreach ($o['parcalar'] as $p): ?>
            <span class="par <?= ['tamam' => 'par--ok', 'ustlendi' => 'par--yap', 'bosta' => 'par--bek'][$p['durum']] ?>"><?= ky_e($p['ad']) ?><?= $p['durum'] === 'ustlendi' ? ' · ' . ky_e($p['kim']) : '' ?><span class="gizli"><?= ['tamam' => ' tamam', 'ustlendi' => ' yapılıyor', 'bosta' => ' boşta'][$p['durum']] ?></span></span>
<?php endforeach; ?>
            <?php if ($o['parcalar']): ?><span class="par-say"><?= $tamam ?>/<?= count($o['parcalar']) ?></span><?php endif; ?>
          </div>
          <button type="button" class="sp-menu-btn" data-menu aria-expanded="false" aria-label="İşlemler: <?= ky_e($ad) ?>">⋯<span>İşlemler</span></button>
          <div class="sp-kisi"><?= $o['atanan'] !== '' ? ky_e($o['atanan']) : '<span class="soluk">Atanmadı</span>' ?></div>
          <div class="sp-eylem">
            <button type="button" class="dg dg--kucuk sp-yon" data-yon="-1" aria-label="Yukarı taşı">Yukarı</button>
            <button type="button" class="dg dg--kucuk sp-yon" data-yon="1" aria-label="Aşağı taşı">Aşağı</button>
            <button type="button" class="dg dg--kucuk <?= $sabit ? '' : 'dg--yumusak' ?>" data-sabit-btn><?= $sabit ? 'Sabiti kaldır' : 'En üste sabitle' ?></button>
            <a class="dg dg--kucuk" href="<?= $app('siparis-yeni.php?id=' . (int)$o['id']) ?>">Düzenle</a>
          </div>
          <?= ky_serit_html($o['serit'], 'sp-serit') ?>
<?php $kl = $kalemler[(int)$o['id']] ?? []; $ciktiSay = 1 + count(array_filter($kl, static fn($k) => $k['is'])); ?>
          <div class="sp-cikti" data-no="<?= ky_e($o['no']) ?>" role="group" aria-label="Çıktı: <?= ky_e($ad) ?>">
            <span class="sp-cikti-bas">Çıktı</span>
            <button type="button" class="ck<?= $o['etiket'] ? ' ck--ok' : '' ?>" data-ck="etiket" title="Bu siparişin etiketini PDF (baskı tabakası) olarak indir; 'etiket basıldı' işaretlenir"><?= ky_ui_ikon($o['etiket'] ? 'tik' : 'etiket') ?>Etiket</button>
<?php foreach ($kl as $k): ?>
            <button type="button" class="ck<?= $k['kesildi'] ? ' ck--ok' : '' ?>" data-ck="folyo" data-kalem="<?= $k['id'] ?>"<?= $k['is'] ? '' : ' disabled' ?> title="<?= $k['is'] ? 'Yalnız bu folyoyu SVG olarak indir; kesildi sayılır' : 'Folyo işi oluşmadı (isim/şablon eksik olabilir): Ayarla' ?>"><?= ky_ui_ikon($k['kesildi'] ? 'tik' : 'makas') ?><?= ky_e($k['tur']) ?><?= $k['adet'] > 1 ? ' <small>×' . $k['adet'] . '</small>' : '' ?></button>
<?php endforeach; ?>
<?php if ($ciktiSay > 1): ?>
            <button type="button" class="ck ck--tumu" data-ck="tumu" title="Etiketi ve bütün folyoları birlikte indir"><?= ky_ui_ikon('indir') ?>Tümü</button>
<?php endif; ?>
<?php if ($o['folyo_eksik']): ?>
            <a class="ck ck--eksik" href="<?= $app('ikas-urunler.php?f=tum&q=' . rawurlencode($eslemeAra[(int)$o['id']] ?? $o['urun'])) ?>" title="Ürünün folyo eşlemesi yok: Ürün eşlemede folyolarını gir"><?= ky_ui_ikon('uyari') ?>Folyo eşlenmemiş<?= ky_ui_ikon('sag') ?></a>
<?php endif; ?>
            <button type="button" class="ck ck--sade" data-folyo data-ad="<?= ky_e($ad) ?>" title="Folyo yazısı, adet, etiket sayfası ve şablonu"><?= ky_ui_ikon('ayar') ?>Ayarla</button>
          </div>
        </li>
<?php
};

ky_ui_baslat('Siparişler', 'siparisler');
?>
  <link rel="stylesheet" href="<?= $app('assets/ui/siparisler.css') . $v('siparisler.css') ?>">
  <header class="ust">
    <div>
      <h1>Siparişler</h1>
      <p><b><?= $acil ?> acil</b> · <?= count($aktif) ?> açık sipariş</p>
    </div>
    <span class="bosluk"></span>
    <a class="dg sp-klasik" href="<?= $app('ac.php?m=siparisler') ?>">Klasik görünüm</a>
    <a class="dg dg--yeni dg--ana" href="<?= $app('siparis-yeni.php') ?>">Yeni sipariş</a>
  </header>

  <div class="sekme" role="tablist" aria-label="Sipariş grupları" id="sp-sekme">
<?php foreach ($sekmeler as $k => $s): ?>
    <button type="button" role="tab" data-sekme="<?= $k ?>" class="<?= $k === $ilk ? 'on' : '' ?>" aria-selected="<?= $k === $ilk ? 'true' : 'false' ?>"><?= ky_e($s[0]) ?> <b><?= (int)$s[1] ?></b></button>
<?php endforeach; ?>
  </div>
  <p class="sp-not" id="sp-not">Kırmızı kenar: gecikti. Turuncu kenar: 2 gün içinde ya da çok acil. Elle sıraladıkların “Sabit” kalır. Kaynak: mağaza simgesi ikas'tan geldi, kalem elle girildi.</p>
  <p class="sp-durum" id="sp-durum" role="status" aria-live="polite" hidden></p>

  <ol class="sp-liste" id="sp-aktif" data-csrf="<?= ky_e(csrf_token()) ?>">
<?php foreach ($aktif as $o) $satir($o); ?>
  </ol>
  <ol class="sp-liste" id="sp-bekle" hidden>
<?php foreach ($bekle as $o) $satir($o); ?>
  </ol>
  <p class="bos-not" id="sp-bos" hidden>Bu grupta sipariş yok.</p>
  <div class="sp-secim" id="sp-secim" hidden data-folyo-kok="<?= $app('modules/folyo-kesim/') ?>" data-etiket-url="<?= $app('modules/atolye/api/etiket_zip_olustur.php') ?>">
    <b id="sp-secim-say">0 seçili</b>
    <button type="button" class="dg dg--kucuk dg--ana" data-secim="folyo" title="Seçili siparişlerin folyo yazıları tek SVG'de yerleşir (SignMaster). Gold ve gümüş ayrı dosya. İndirince 'folyo kesildi' işaretlenir; tekrar gerekirse yine seçip indirin.">Folyo SVG</button>
    <button type="button" class="dg dg--kucuk" data-secim="etiket" title="Seçili siparişlerin etiketleri, etiket şablonlarından, baskı tabakası PDF'i olarak (etiket sayfası kadar). İndirince 'etiket basıldı' işaretlenir.">Etiket PDF (tabaka)</button>
    <button type="button" class="dg dg--kucuk" data-secim="etiket-tek" title="Her siparişe tek etiket, etiket ölçüsünde sayfa (etiket yazıcısı)">Etiket PDF (tek tek)</button>
    <button type="button" class="dg dg--kucuk" data-secim="etiket-png" title="Tabaka PDF'i ile aynı yerleşim, PNG resim (300 dpi). Siparişe bir tabaka; birden çok siparişte ZIP.">Etiket PNG (tabaka)</button>
    <button type="button" class="dg dg--kucuk" data-secim="etiket-png-tek" title="Her siparişe tek etiket PNG'si (37 mm ölçüsü dosyada kayıtlı). Birden çok siparişte ZIP.">Etiket PNG (tek tek)</button>
    <button type="button" class="dg dg--kucuk dg--sade" data-secim="temizle">Seçimi temizle</button>
  </div>
  <p class="sp-alt-link"><a href="<?= $app('ac.php?m=siparisler') ?>">Klasik görünüm</a></p>
  <script src="<?= $app('assets/ui/gorsel.js') ?>"></script>
  <script src="<?= $app('assets/ui/siparisler.js') . $v('siparisler.js') ?>"></script>
  <dialog class="gl" id="gl-dlg" aria-label="Ürün görseli"><form method="dialog"><img id="gl-img" alt="" width="360" height="360"><p id="gl-ad"></p><button class="dg dg--kucuk">Kapat</button></form></dialog>
  <dialog class="fy" id="fy-dlg" aria-labelledby="fy-baslik"><div class="fy-ic" id="fy-ic"></div></dialog>
  <dialog class="fy fs" id="fs-dlg" aria-labelledby="fs-baslik"><div class="fy-ic" id="fs-ic"></div></dialog>
  <script src="<?= $app('assets/ui/siparis-folyo.js') . $v('siparis-folyo.js') ?>"></script>
  <script src="<?= $app('assets/ui/siparis-folyo-svg.js') . $v('siparis-folyo-svg.js') ?>"></script>
  <script src="<?= $app('assets/ui/siparis-secim.js') . $v('siparis-secim.js') ?>"></script>
  <script src="<?= $app('assets/ui/siparis-cikti.js') . $v('siparis-cikti.js') ?>"></script>
<?php ky_ui_bitir('siparisler');
