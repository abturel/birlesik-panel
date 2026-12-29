<?php
// Siparis listesi (yalniz admin): etkinlik tarihine gore acil siparisler en ustte; Ahmet one alabilir / sirayi degistirebilir.
// Siralama tek kuraldan gelir (app/siparis_kural.php). Eski ekran artik menude yok (ac.php?m=siparisler buraya yonlenir).
// ?ara=... ile arama kutusu dolu acilir (ana sayfadaki sonuc baglantilari).
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';
require __DIR__ . '/app/parca.php';
require __DIR__ . '/app/folyo.php';
require_once __DIR__ . '/app/ikas.php';
require_once __DIR__ . '/app/etiket_sablon.php';
require_once __DIR__ . '/app/hazirlik.php';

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
      $st = $pdo->prepare("SELECT j.id, j.siparis_id, f.id AS kalem_id, f.tur, j.name1, j.name2, j.date_text, j.template_title, j.template_data, j.quantity, j.status, j.studyo
        FROM siparis_folyo f JOIN folyo_jobs j ON j.id = f.job_id WHERE f.siparis_id IN ($in)" . ($kalem > 0 ? ' AND f.id = ?' : '') . " ORDER BY f.siparis_id, f.id");
      $st->execute($kalem > 0 ? [...$ids, $kalem] : $ids);
      $isler = []; $var = [];
      foreach ($st->fetchAll() as $j) { $j['template_data'] = json_decode((string)$j['template_data'], true); $isler[] = $j; $var[(int)$j['siparis_id']] = true; }
      $no = $pdo->prepare("SELECT id, siparis_no FROM siparisler WHERE id IN ($in)"); $no->execute($ids);
      $eksik = [];
      foreach ($no->fetchAll() as $r) if (empty($var[(int)$r['id']])) $eksik[] = $r['siparis_no'] . (isset($uyari[(int)$r['id']]) ? ' (' . implode(' ', $uyari[(int)$r['id']]) . ')' : ' (folyo kalemi yok)');
      $ayarlar = folyo_ayarlar($pdo); // her is kendi studyosunun (tepsi / cicek-cikolata) ruloya yerlesim ayariyla
      $cik(['ok' => true, 'isler' => $isler, 'eksik' => $eksik, 'ayar' => $ayarlar['cicek_cikolata'], 'ayarlar' => $ayarlar]);
    }
    if ($eylem === 'hazirlik') { // "Kontrol edildi" onayi (onay kilidi, app/hazirlik.php) ya da onayi kaldir; toplu
      $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)($_POST['ids'] ?? ''))), static fn($x) => $x > 0)));
      if (!$ids || count($ids) > 500) $cik(['ok' => false, 'hata' => 'Seçili sipariş yok.'], 400);
      $n = ky_hazirlik_onayla($pdo, $ids, ($_POST['onay'] ?? '1') === '1', (string)($_SESSION['kadi'] ?? ''), (int)($_SESSION['uid'] ?? 0));
      $cik(['ok' => true, 'adet' => $n]);
    }
    if ($id <= 0) $cik(['ok' => false, 'hata' => 'Sipariş yok.'], 400);
    if ($eylem === 'detay') { // sag panel (yalniz okuma): notlar, folyo kalemleri, gecmis, kaynak
      $st = $pdo->prepare('SELECT s.siparis_no, s.notlar, s.uyari_notu, s.detaylar, s.olusturma, s.web_siparis_no, s.etiket_sayfa, s.cikolata_adedi, s.metal_renk,
          es.kod sablon, (SELECT x.siparis_no_ikas FROM ikas_siparis_satir x WHERE x.siparis_id = s.id ORDER BY x.id LIMIT 1) ikas_no
        FROM siparisler s LEFT JOIN etiket_sablonlari es ON es.id = s.etiket_sablon_id WHERE s.id = ?');
      $st->execute([$id]); $d = $st->fetch();
      if (!$d) $cik(['ok' => false, 'hata' => 'Sipariş bulunamadı.'], 404);
      $notlar = []; $musteri = '';
      foreach (preg_split('/\R/u', (string)$d['notlar']) ?: [] as $l) {
        $l = trim($l); if ($l === '') continue;
        if (preg_match('/^Müşteri notu:\s*(.*)$/iu', $l, $m)) { $musteri = trim($m[1]); continue; }
        if ($musteri !== '') { $musteri .= ' ' . $l; continue; }
        if (preg_match('/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i', $l)) continue;
        $notlar[] = $l;
      }
      $k = array_map(static fn($r) => ['id' => (int)$r['id'], 'tur' => (string)$r['tur'], 'adet' => (int)$r['adet'], 'durum' => (string)$r['durum'], 'is' => (int)$r['job_id'] > 0,
        'metin' => $r['metin_mod'] === 'ozel' ? (string)$r['ozel_metin'] : ($r['metin_mod'] === 'isim' ? 'isim (tarihsiz)' : 'isim + tarih')], folyo_siparis_kalemleri($pdo, $id));
      $g = $pdo->prepare('SELECT kullanici_adi, degisen_alan, eski_deger, yeni_deger, tarih FROM siparis_gecmis WHERE siparis_id = ? ORDER BY id DESC LIMIT 25');
      $g->execute([$id]);
      $gec = array_map(static fn($r) => ['kim' => (string)$r['kullanici_adi'], 'alan' => (string)$r['degisen_alan'], 'eski' => mb_strimwidth((string)$r['eski_deger'], 0, 80, '…', 'UTF-8'),
        'yeni' => mb_strimwidth((string)$r['yeni_deger'], 0, 120, '…', 'UTF-8'), 'zaman' => (string)$r['tarih']], $g->fetchAll());
      $cik(['ok' => true, 'no' => (string)$d['siparis_no'], 'ikas_no' => (string)$d['ikas_no'], 'web_no' => (string)$d['web_siparis_no'], 'olusturma' => (string)$d['olusturma'],
        'notlar' => $notlar, 'musteri_notu' => $musteri, 'uyari' => trim((string)$d['uyari_notu']), 'detay' => (string)$d['detaylar'],
        'etiket' => ['sablon' => (string)$d['sablon'], 'sayfa' => $d['etiket_sayfa'] === null ? null : (int)$d['etiket_sayfa'], 'cikolata' => $d['cikolata_adedi'] === null ? null : (int)$d['cikolata_adedi']],
        'renk' => ky_renk_etiketi($d['metal_renk']), 'kalemler' => $k, 'gecmis' => $gec, 'kisisel' => ky_kisisel_panel($pdo, $id)]);
    }
    if ($eylem === 'kisisel') { // admin duzeltmesi: orijinal korunur, ciktilar duzeltilmisi kullanir; ikas'a yazilmaz (app/kisisel.php)
      $pdo->beginTransaction();
      try { $r = ky_kisisel_duzelt($pdo, $id, (string)($_POST['alan'] ?? ''), (string)($_POST['deger'] ?? ''), (string)($_SESSION['kadi'] ?? ''), (int)($_SESSION['uid'] ?? 0)); $pdo->commit(); }
      catch (Throwable $x) { if ($pdo->inTransaction()) $pdo->rollBack(); $cik(['ok' => false, 'hata' => $x instanceof RuntimeException ? $x->getMessage() : 'Kaydedilemedi.'], 400); }
      $cik(['ok' => true, 'degisti' => $r['degisti'], 'uyari' => $r['uyari'], 'kisisel' => ky_kisisel_panel($pdo, $id)]);
    }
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
      foreach ($pdo->query('SELECT id, title, data, studyo FROM folyo_templates ORDER BY title')->fetchAll() as $t) {
        $d = json_decode((string)$t['data'], true); if (!is_array($d) || empty($d['nodes'])) continue;
        if (($d['model'] ?? 1) !== 2) { $d['model'] = 2; $d['scope'] = 'natural'; $d['groups'] = []; }
        $sablonlar[] = ['id' => (int)$t['id'], 'ad' => (string)$t['title'], 'studyo' => (string)$t['studyo'], 'grup' => ($t['studyo'] === 'tepsi' ? 'Tepsi · ' : '') . (string)($d['category'] ?? ''), 'sira' => (int)($d['rank'] ?? 999999), 'data' => $d];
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
      $ayarlar = folyo_ayarlar($pdo);
      $cik(['ok' => true, 'no' => (string)$s['siparis_no'], 'isim1' => $n1, 'isim2' => $n2,
        'tarih' => $s['etkinlik_tarihi'] ? date('d.m.Y', strtotime((string)$s['etkinlik_tarihi'])) : '', 'renk' => folyo_renk_esle($s['metal_renk']),
        'sablonlar' => $sablonlar, 'kalemler' => $kalem,
        'ayar' => $ayarlar['cicek_cikolata'], 'ayarlar' => $ayarlar]);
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
/* Hazirlik denetimi (madde 2 + 7): uretimdeki siparisler icin anlik; kargoya hazir olanlar denetlenmez */
$hz = ky_hazirlik_toplu(db(), array_values(array_filter($aktif, static fn($o) => !$o['hazir'])));
$hzSay = ['kontrol' => 0, 'hazir' => 0, 'onayli' => 0]; $hzTur = [];
foreach ($hz as $h) { $hzSay[$h['durum']]++; if ($h['durum'] === 'kontrol') foreach (array_unique(array_column($h['sebep'], 'k')) as $k) $hzTur[$k] = ($hzTur[$k] ?? 0) + 1; }
$sekmeler = ['son' => ['Son gelen', count($aktif)], 'acil' => ['Acil', $acil], 'hafta' => ['Bu hafta', $hafta], 'kontrol' => ['Kontrol bekliyor', $hzSay['kontrol']], 'hazirk' => ['Hazır', $hzSay['hazir']],
             'tumu' => ['Tümü', count($aktif)], 'beklemede' => ['Beklemede', count($bekle)]];
$ilk = (string)($_GET['sekme'] ?? '');
if (!isset($sekmeler[$ilk])) $ilk = 'son'; // ilk acilan: ikas sirasi, son gelen en ustte (Ahmet 29.12.2026)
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
/* Admin duzeltmesi yapilmis siparisler: listede ✎ isareti (alan adlariyla) */
$duzeltme = [];
if ($tumId) {
  $q = db()->prepare('SELECT siparis_id, alan FROM siparis_kisisel WHERE duzeltilmis IS NOT NULL AND siparis_id IN (' . implode(',', array_fill(0, count($tumId), '?')) . ')');
  $q->execute($tumId);
  foreach ($q->fetchAll() as $r) $duzeltme[(int)$r['siparis_id']][] = KY_KISISEL_ALANLAR[$r['alan']][0] ?? $r['alan'];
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

/* Panel ve toplu islem icin secenekler (yalniz okuma) */
$durumSec = db()->query('SELECT id, ad FROM durumlar WHERE listeden_dus = 0 ORDER BY sira, id')->fetchAll();
$kisiSec = db()->query('SELECT id, COALESCE(NULLIF(ad_soyad, ""), kullanici_adi) ad FROM kullanicilar WHERE aktif = 1 ORDER BY ad')->fetchAll();
$panel = []; // sag panel: parca ilerlemesi (listede gorunmez)

/** Asama: Etiket -> Hazir -> Paket -> Kargo tek ilerleme (folyo cikti ikonlarinda). [adimlar, yazi] */
$asama = static function (array $o): array {
  $ad = ['etiket' => 'Etiket', 'hazir' => 'Üretim', 'paket' => 'Paket', 'kargo' => 'Kargo'];
  $adim = []; $yazi = '';
  foreach ($o['serit'] as $a) {
    if (!isset($ad[$a['k']])) continue;
    $adim[] = ['ad' => $a['k'] === 'hazir' ? 'Hazır' : $ad[$a['k']], 'durum' => $a['durum']];
    if ($yazi === '' && $a['durum'] === 'sirada') $yazi = $ad[$a['k']] . ($a['k'] === 'hazir' && $o['toplam'] > 0 ? ' ' . $o['biten'] . '/' . $o['toplam'] : '');
  }
  if ($o['bekle']) $yazi = 'Beklemede';
  elseif ($o['hazir'] && $yazi === '') $yazi = 'Kargoya hazır';
  return [$adim, $yazi !== '' ? $yazi : 'Sırada'];
};

$satir = static function (array $o) use ($app, $rozet, $kalemler, $eslemeAra, $asama, $duzeltme, $hz, &$panel): void {
  $h = $hz[(int)$o['id']] ?? null;
  [$rs, $ry] = $rozet($o);
  [$adim, $asamaYazi] = $asama($o);
  $sabit = $o['manuel_sira'] !== null;
  $ad = $o['cift'] !== '' ? $o['cift'] : $o['musteri'];
  $urun = $o['kategori'] !== '' ? $o['kategori'] : $o['urun'];
  $kl = $kalemler[(int)$o['id']] ?? [];
  $notVar = $o['uyari'] !== '' || $o['not'];
  $panel[(int)$o['id']] = ['ad' => $ad, 'urun' => $o['urun'], 'kategori' => $o['kategori'], 'tarih' => $o['tarih'] ? ky_tarih_tr($o['tarih']) : '', 'rozet' => [$rs, $ry],
    'asama' => $asamaYazi, 'etiket_gerek' => (bool)array_filter($o['serit'], static fn($a) => $a['k'] === 'etiket' && $a['durum'] !== 'yok'), 'atanan' => $o['atanan'], 'gorsel' => $o['gorsel'], 'renk' => $o['renk'], 'oncelik' => $o['oncelik'], 'ikas' => $o['ikas'],
    'parcalar' => array_map(static fn($p) => ['ad' => $p['ad'], 'durum' => $p['durum'], 'kim' => $p['kim'], 'zaman' => $p['zaman']], $o['parcalar']),
    'hz' => $h ? ['durum' => $h['durum'], 'sebep' => $h['sebep'], 'onay' => $h['onay']] : null];
  $ara = mb_strtolower($ad . ' ' . $o['musteri'] . ' ' . $o['no'] . ' ' . $urun . ' ' . $o['urun'] . ' ' . $o['atanan'], 'UTF-8');
  ?>
        <li class="sp sp--<?= (int)$o['sev'] ?><?= $sabit ? ' sp--sabit' : '' ?><?= ($o['fark'] !== null && $o['fark'] < 0 && !$o['hazir']) ? ' sp--gec' : '' ?>" data-id="<?= (int)$o['id'] ?>" data-sabit="<?= $sabit ? 1 : 0 ?>" data-sev="<?= (int)$o['sev'] ?>" data-gelis="<?= (int)$o['gelis'] ?>" data-hz="<?= ky_e($h['durum'] ?? '') ?>" data-hzk="<?= ky_e($h ? implode(' ', array_unique(array_column($h['sebep'], 'k'))) : '') ?>" data-ara="<?= ky_e($ara) ?>" tabindex="0" aria-label="<?= ky_e($ad) ?>: ayrıntıları aç">
          <button type="button" class="sp-tut" data-tut aria-label="Sürükleyerek sırala: <?= ky_e($ad) ?>" title="Sürükleyerek sırala"><span></span><span></span><span></span></button>
          <label class="sp-sec" title="Seç (toplu işlem)"><input type="checkbox" data-sec value="<?= (int)$o['id'] ?>" aria-label="Seç: <?= ky_e($ad) ?>"></label>
          <div class="sr-ad">
            <b><?= ky_e($ad) ?></b>
            <?php if ($o['ikas']): ?><span class="sr-ik" title="ikas'tan geldi"><?= ky_ui_ikon('magaza') ?></span><?php endif; ?>
            <?php if ($notVar): ?><span class="sr-not" title="<?= ky_e(mb_strimwidth(trim($o['uyari'] . ' ' . implode(' · ', $o['not'])), 0, 160, '…', 'UTF-8')) ?>" aria-label="Not var">💬</span><?php endif; ?>
            <?php if ($o['oncelik'] !== 'normal'): ?><span class="sr-onc sr-onc--<?= ky_e($o['oncelik']) ?>"><?= ky_e(KY_ONCELIK_AD[$o['oncelik']] ?? $o['oncelik']) ?></span><?php endif; ?>
            <?php if ($sabit): ?><span class="sr-sabit" title="En üste sabitlendi">Sabit</span><?php endif; ?>
            <?php if ($h && $h['durum'] === 'kontrol'): $hh = count(array_filter($h['sebep'], static fn($x) => $x['d'] === 'hata')); ?><span class="sr-hz sr-hz--kontrol" title="Kontrol bekliyor: <?= ky_e(implode(' · ', array_column($h['sebep'], 'm'))) ?>">Kontrol · <?= count($h['sebep']) ?></span>
            <?php elseif ($h && $h['durum'] === 'onayli'): ?><span class="sr-hz sr-hz--onayli" title="Kontrol edildi: <?= ky_e($h['onay']['kim'] . ' ' . date('d.m H:i', strtotime($h['onay']['zaman']))) ?>">✓ Kontrol edildi</span>
            <?php elseif ($h && $h['durum'] === 'hazir'): ?><span class="sr-hz sr-hz--hazir" title="Denetimde sorun yok; onay bekliyor">Hazır</span>
            <?php endif; ?>
            <?php if (!empty($duzeltme[(int)$o['id']])): ?><span class="sr-duz" title="Düzeltildi: <?= ky_e(implode(', ', $duzeltme[(int)$o['id']])) ?>">✎ düzeltildi</span><?php endif; ?>
            <small><?= ky_e($o['no']) ?><?php if ($o['gelis'] > 0): ?> · <span title="<?= $o['ikas'] ? 'ikas\'ta verildi' : 'Panelde açıldı' ?>"><?= date('d.m H:i', $o['gelis']) ?></span><?php endif; ?></small>
          </div>
          <div class="sr-urun" title="<?= ky_e($o['urun']) ?>"><?= ky_urun_gorsel($o['gorsel'], $urun, 40, 'ug--sr') ?><span><?= ky_e($urun) ?></span></div>
          <div class="sr-teslim"><span class="rz <?= $rs ?>"><?= ky_e($ry) ?></span><small><?= $o['tarih'] ? ky_e(ky_tarih_tr($o['tarih'])) : '' ?></small></div>
          <div class="sr-asama" title="<?= ky_e(implode(' → ', array_map(static fn($a) => $a['ad'] . ($a['durum'] === 'tamam' ? ' ✓' : ''), array_filter($adim, static fn($a) => $a['durum'] !== 'yok')))) ?>">
            <span class="ilr"><?php foreach ($adim as $a): ?><i class="ilr-<?= ky_e($a['durum']) ?>"></i><?php endforeach; ?></span>
            <small><?= ky_e($asamaYazi) ?></small>
          </div>
          <div class="sr-kisi"><?php if ($o['atanan'] !== ''): ?><span class="sr-av"><?= ky_e(mb_strtoupper(mb_substr($o['atanan'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span><span class="sr-kisi-ad"><?= ky_e($o['atanan']) ?></span><?php else: ?><span class="soluk">—</span><?php endif; ?></div>
          <div class="sp-cikti sr-cikti" data-sid="<?= (int)$o['id'] ?>" data-no="<?= ky_e($o['no']) ?>" role="group" aria-label="Çıktı">
<?php $etiketGerek = (bool)array_filter($o['serit'], static fn($a) => $a['k'] === 'etiket' && $a['durum'] !== 'yok'); if ($etiketGerek): ?>
            <button type="button" class="ci<?= $o['etiket'] ? ' ci--ok' : '' ?>" data-ck="etiket" title="Etiket<?= $o['etiket'] ? ' (basıldı)' : '' ?> — PDF indir" aria-label="Etiket"><?= ky_ui_ikon('etiket') ?></button>
<?php endif; ?>
<?php foreach ($kl as $k): ?>
            <button type="button" class="ci<?= $k['kesildi'] ? ' ci--ok' : '' ?>" data-ck="folyo" data-kalem="<?= $k['id'] ?>"<?= $k['is'] ? '' : ' disabled data-bos' ?> title="<?= ky_e($k['tur']) . ($k['adet'] > 1 ? ' ×' . $k['adet'] : '') . ($k['kesildi'] ? ' (kesildi)' : '') . ($k['is'] ? ' — SVG indir' : ' — iş oluşmadı') ?>" aria-label="<?= ky_e($k['tur']) ?>"><?= ky_ui_ikon('makas') ?></button>
<?php endforeach; ?>
            <button type="button" class="ci ci--wa" data-wa="<?= (int)$o['id'] ?>" title="WhatsApp'a at: resim, ürün, kişiselleştirme, alıcı ve adres" aria-label="WhatsApp'a at"><?= ky_ui_ikon('whatsapp') ?></button>
<?php if ($o['folyo_eksik']): ?>
            <a class="ci ci--eksik" href="<?= $app('ikas-urunler.php?f=tum&q=' . rawurlencode($eslemeAra[(int)$o['id']] ?? $o['urun'])) ?>" title="Folyo eşlenmemiş — Ürün eşlemede aç" aria-label="Folyo eşlenmemiş"><?= ky_ui_ikon('uyari') ?></a>
<?php endif; ?>
          </div>
          <div class="sr-menu">
            <button type="button" class="sr-menu-btn" data-menu aria-expanded="false" aria-haspopup="true" aria-label="İşlemler: <?= ky_e($ad) ?>">⋯</button>
            <div class="sr-menu-ic" role="menu" hidden>
              <label class="sr-menu-onc">Öncelik
                <select data-oncelik aria-label="Öncelik">
<?php foreach (KY_ONCELIK_AD as $k => $y): ?>
                  <option value="<?= $k ?>"<?= $o['oncelik'] === $k ? ' selected' : '' ?>><?= ky_e($y) ?></option>
<?php endforeach; ?>
                </select></label>
              <label class="sr-menu-onc">Söz tarihi<input type="date" class="sp-tarih-in" value="<?= ky_e((string)$o['tarih']) ?>" aria-label="Etkinlik tarihi"></label>
              <button type="button" role="menuitem" data-sabit-btn><?= ky_ui_ikon('sira') ?><?= $sabit ? 'Sabiti kaldır' : 'En üste sabitle' ?></button>
              <button type="button" role="menuitem" class="sp-yon" data-yon="-1">↑ Yukarı taşı</button>
              <button type="button" role="menuitem" class="sp-yon" data-yon="1">↓ Aşağı taşı</button>
              <button type="button" role="menuitem" data-folyo data-ad="<?= ky_e($ad) ?>"><?= ky_ui_ikon('ayar') ?>Folyo &amp; etiket ayarı</button>
              <a role="menuitem" href="<?= $app('siparis-yeni.php?id=' . (int)$o['id']) ?>"><?= ky_ui_ikon('siparis') ?>Düzenle</a>
            </div>
          </div>
        </li>
<?php
};

ky_ui_baslat('Siparişler', 'siparisler');
?>
  <link rel="stylesheet" href="<?= $app('assets/ui/siparisler.css') . $v('siparisler.css') ?>">
  <link rel="stylesheet" href="<?= $app('assets/ui/kargo.css') . $v('kargo.css') ?>">
  <header class="ust">
    <div>
      <h1>Siparişler</h1>
      <p><b><?= $acil ?> acil</b> · <?= count($aktif) ?> açık sipariş</p>
    </div>
    <span class="bosluk"></span>
    <a class="dg dg--yeni dg--ana" href="<?= $app('siparis-yeni.php') ?>"><?= ky_ui_ikon('arti') ?>Yeni sipariş</a>
  </header>

  <div class="sp-arac">
    <div class="sekme" role="tablist" aria-label="Sipariş grupları" id="sp-sekme">
<?php foreach ($sekmeler as $k => $s): ?>
      <button type="button" role="tab" data-sekme="<?= $k ?>" class="<?= $k === $ilk ? 'on' : '' ?>" aria-selected="<?= $k === $ilk ? 'true' : 'false' ?>"><?= ky_e($s[0]) ?> <b><?= (int)$s[1] ?></b></button>
<?php endforeach; ?>
    </div>
    <label class="sp-ara"><?= ky_ui_ikon('ara') ?><input type="search" id="sp-ara" value="<?= ky_e(mb_substr(trim((string)($_GET['ara'] ?? '')), 0, 60)) ?>" placeholder="Çift, sipariş no, ürün, kişi…" aria-label="Siparişlerde ara" autocomplete="off"></label>
  </div>
  <div class="sp-hz-arac" id="sp-hz-arac" hidden>
    <div class="sp-hz-tur" id="sp-hz-tur" role="group" aria-label="Kontrol sebebi">
      <button type="button" class="on" data-hzk-sec="">Hepsi <b><?= (int)$hzSay['kontrol'] ?></b></button>
<?php foreach (KY_HZ_TUR as $k => $ad): if (empty($hzTur[$k])) continue; ?>
      <button type="button" data-hzk-sec="<?= ky_e($k) ?>"><?= ky_e($ad) ?> <b><?= (int)$hzTur[$k] ?></b></button>
<?php endforeach; ?>
    </div>
    <button type="button" class="dg dg--kucuk dg--ana" id="sp-hz-onayla" hidden>Görünenlerin hepsini “Kontrol edildi” yap</button>
  </div>
  <p class="sp-durum" id="sp-durum" role="status" aria-live="polite" hidden></p>

  <div class="sp-baslik" aria-hidden="true"><span></span><span></span><span>Çift / sipariş</span><span>Ürün</span><span>Teslim</span><span>Aşama</span><span>Atanan</span><span>Çıktı</span><span></span></div>
  <ol class="sp-liste" id="sp-aktif" data-csrf="<?= ky_e(csrf_token()) ?>" data-wa-api="<?= $app('siparis-whatsapp.php') ?>">
<?php foreach ($aktif as $o) $satir($o); ?>
  </ol>
  <ol class="sp-liste" id="sp-bekle" hidden>
<?php foreach ($bekle as $o) $satir($o); ?>
  </ol>
  <p class="bos-not" id="sp-bos" hidden>Bu grupta sipariş yok.</p>

  <div class="sp-secim" id="sp-secim" hidden data-folyo-kok="<?= $app('modules/folyo-kesim/') ?>" data-etiket-url="<?= $app('modules/atolye/api/etiket_zip_olustur.php') ?>" data-api="<?= $app('modules/atolye/api/siparisler.php') ?>" data-kargo-api="<?= $app('kargo-api.php') ?>" data-kargo-etiket="<?= $app('kargo-etiket.php') ?>" data-kargo-ayar="<?= $app('ayarlar.php#kargo') ?>" data-csrf="<?= ky_e(csrf_token()) ?>">
    <b id="sp-secim-say">0 seçili</b>
    <button type="button" class="dg dg--kucuk dg--ana" data-secim="etiket" title="Seçili siparişlerin etiketleri kalıba dizilmiş baskı PDF'i (indir / yazdır); 'etiket basıldı' işaretlenir"><?= ky_ui_ikon('etiket') ?>Etiket çıkar</button>
    <button type="button" class="dg dg--kucuk dg--ana" data-secim="folyo" title="Seçili siparişlerin folyoları tek SVG'de (renk başına dosya); 'kesildi' işaretlenir"><?= ky_ui_ikon('makas') ?>Folyo çıkar</button>
    <button type="button" class="dg dg--kucuk dg--ana" data-kargo title="Seçili siparişlere Yurtiçi Kargo gönderisi açılır, 10×10 etiket basılır; siparişler listeden düşer (Kargo › Kargoya verilenler)"><?= ky_ui_ikon('kargo') ?>Kargo etiketi</button>
    <select class="sp-secim-sec" data-toplu="durum_id" aria-label="Aşama değiştir"><option value="">Aşama değiştir…</option><?php foreach ($durumSec as $d): ?><option value="<?= (int)$d['id'] ?>"><?= ky_e($d['ad']) ?></option><?php endforeach; ?></select>
    <select class="sp-secim-sec" data-toplu="atanan_kullanici_id" aria-label="Kişi ata"><option value="">Kişi ata…</option><option value="0">Atamayı kaldır</option><?php foreach ($kisiSec as $kk): ?><option value="<?= (int)$kk['id'] ?>"><?= ky_e($kk['ad']) ?></option><?php endforeach; ?></select>
    <details class="sp-secim-diger"><summary>Diğer etiket biçimleri</summary><div>
      <button type="button" class="dg dg--kucuk" data-secim="etiket-tek">PDF (tek tek)</button>
      <button type="button" class="dg dg--kucuk" data-secim="etiket-png">PNG (tabaka)</button>
      <button type="button" class="dg dg--kucuk" data-secim="etiket-png-tek">PNG (tek tek)</button></div></details>
    <button type="button" class="dg dg--kucuk" data-secim="onayla" title="Seçili siparişler denetlendi: kim ve saat kaydedilir; isim, tarih, not ya da etiket ayarı sonra değişirse onay düşer">✓ Kontrol edildi</button>
    <button type="button" class="dg dg--kucuk dg--sade" data-secim="temizle">Seçimi temizle</button>
  </div>

  <dialog class="dp" id="dp" aria-labelledby="dp-ad"><div class="dp-ic" id="dp-ic"></div></dialog>
  <script type="application/json" id="sp-panel"><?= json_encode(['siparis' => $panel, 'duzenle' => ky_app_url('siparis-yeni.php?id='), 'esleme' => ky_app_url('ikas-urunler.php')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
  <script src="<?= $app('assets/ui/gorsel.js') ?>"></script>
  <script src="<?= $app('assets/ui/siparisler.js') . $v('siparisler.js') ?>"></script>
  <dialog class="gl" id="gl-dlg" aria-label="Ürün görseli"><form method="dialog"><img id="gl-img" alt="" width="360" height="360"><p id="gl-ad"></p><button class="dg dg--kucuk">Kapat</button></form></dialog>
  <dialog class="fy" id="fy-dlg" aria-labelledby="fy-baslik"><div class="fy-ic" id="fy-ic"></div></dialog>
  <dialog class="fy fs" id="fs-dlg" aria-labelledby="fs-baslik"><div class="fy-ic" id="fs-ic"></div></dialog>
  <script src="<?= $app('assets/ui/siparis-folyo.js') . $v('siparis-folyo.js') ?>"></script>
  <script src="<?= $app('assets/ui/siparis-folyo-svg.js') . $v('siparis-folyo-svg.js') ?>"></script>
  <script src="<?= $app('assets/ui/etiket-baski.js') . $v('etiket-baski.js') ?>" data-kontrol="1" data-api="<?= $app('modules/atolye/api/etiket_zip_olustur.php') ?>" data-arac="<?= $app('modules/etiket/index.php') ?>"></script>
  <script src="<?= $app('assets/ui/siparis-secim.js') . $v('siparis-secim.js') ?>"></script>
  <script src="<?= $app('assets/ui/kargo-gonder.js') . $v('kargo-gonder.js') ?>"></script>
  <script src="<?= $app('assets/ui/siparis-cikti.js') . $v('siparis-cikti.js') ?>"></script>
  <script src="<?= $app('assets/ui/siparis-panel.js') . $v('siparis-panel.js') ?>"></script>
  <script src="<?= $app('assets/ui/siparis-whatsapp.js') . $v('siparis-whatsapp.js') ?>"></script>
<?php ky_ui_bitir('siparisler');
