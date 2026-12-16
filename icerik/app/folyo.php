<?php
/**
 * Siparis folyo kalemleri (siparis_folyo) <-> folyo-kesim modulunun is kuyrugu (folyo_jobs).
 * Modulun cizim/kesim koduna dokunulmaz; yalniz folyo_jobs satirlari yazilir (siparis_id / siparis_folyo_id bagi migration 009).
 * Is kuyrukta (pending) iken siparis degisince is guncellenir; kesildi (cut) ise DEGISTIRILMEZ, uyari doner.
 */
require_once __DIR__ . '/db.php';

const FOLYO_MODLAR = ['isim_tarih' => 'İsim + tarih', 'isim' => 'Yalnız isim (tarihsiz)', 'ozel' => 'Farklı yazı'];

function folyo_renk_esle(?string $metal): string {
  return ['gold' => 'gold', 'gumus' => 'silver'][(string)$metal] ?? ''; // rose: folyoda karsiligi yok -> "renk secilmedi"
}
/** Turkce bas harf buyuk isim duzeltme ("AYŞE yılmaz" -> "Ayşe Yılmaz"). */
function folyo_isim_duzelt(string $s): string {
  $s = mb_strtolower(strtr(trim($s), ['I' => 'ı', 'İ' => 'i']), 'UTF-8');
  return preg_replace_callback('/(^|[\s\-\'’])(\p{L})/u', static fn($m) => $m[1] . ($m[2] === 'i' ? 'İ' : ($m[2] === 'ı' ? 'I' : mb_strtoupper($m[2], 'UTF-8'))), $s);
}
/** "Cansu & Ahmet" -> [Cansu, Ahmet]; tek isim -> [isim, '']. */
function folyo_isimler(string $musteri): array {
  $p = array_values(array_filter(array_map('trim', explode('&', $musteri)), 'strlen'));
  $a = folyo_isim_duzelt($p[0] ?? ''); $b = folyo_isim_duzelt(implode(' ', array_slice($p, 1)));
  return [mb_substr($a, 0, 200), mb_substr($b, 0, 200)];
}

function folyo_turler(PDO $pdo, bool $yalnizAktif = true): array {
  return $pdo->query('SELECT t.*, a.title sablon_ad, b.title sablon_tarihsiz_ad FROM folyo_tur t LEFT JOIN folyo_templates a ON a.id = t.sablon_id LEFT JOIN folyo_templates b ON b.id = t.sablon_tarihsiz_id' . ($yalnizAktif ? ' WHERE t.aktif = 1' : '') . ' ORDER BY t.sira, t.id')->fetchAll();
}

/** Metinde N ile baslayan kelime var mi (Nova el yazisinda N sorunlu; Ahmet 05.12.2026). "Ayse Nur", "nazli" da sayilir. */
function folyo_n_var(string $metin): bool {
  return (bool)preg_match('/(?:^|[^\p{L}])[Nn]/u', trim($metin));
}

/**
 * Turun bu kalem icin sablonu: tarihsiz istenip tarihsiz sablon varsa o; isimde N varsa ve N sablonu tanimliysa N sablonu
 * (tarihsizde once tarihsiz N sablonu, yoksa N sablonu yalniz tarihsiz sablon da tanimli degilse).
 */
function folyo_tur_sablonu(array $tur, bool $tarihsiz, bool $nVar): int {
  $normal = $tarihsiz && $tur['sablon_tarihsiz_id'] ? (int)$tur['sablon_tarihsiz_id'] : (int)$tur['sablon_id'];
  if (!$nVar) return $normal;
  if ($tarihsiz && !empty($tur['sablon_tarihsiz_n_id'])) return (int)$tur['sablon_tarihsiz_n_id'];
  if (!empty($tur['sablon_n_id']) && (!$tarihsiz || !$tur['sablon_tarihsiz_id'])) return (int)$tur['sablon_n_id'];
  return $normal;
}

/** @return array{ok:bool,durum:string,uyari:string} */
function folyo_kalem_senkron(PDO $pdo, int $kalemId): array {
  $st = $pdo->prepare('SELECT * FROM siparis_folyo WHERE id = ?'); $st->execute([$kalemId]); $k = $st->fetch();
  if (!$k) return ['ok' => false, 'durum' => '', 'uyari' => 'Kalem yok.'];
  $st = $pdo->prepare('SELECT musteri_adi, etkinlik_tarihi, metal_renk, etiket_kodu, etiket_sayfa FROM siparisler WHERE id = ?'); $st->execute([(int)$k['siparis_id']]); $s = $st->fetch();
  if (!$s) return ['ok' => false, 'durum' => '', 'uyari' => 'Sipariş yok.'];
  $tur = null;
  if ($k['tur_id']) { $st = $pdo->prepare('SELECT * FROM folyo_tur WHERE id = ?'); $st->execute([(int)$k['tur_id']]); $tur = $st->fetch() ?: null; }
  // Yazilacak metin (sablon secimi N kuralina gore buna bakar)
  if ($k['metin_mod'] === 'ozel') { $n1 = mb_substr((string)$k['ozel_metin'], 0, 200); $n2 = ''; $tarih = ''; }
  else {
    [$n1, $n2] = folyo_isimler((string)$s['musteri_adi']);
    $tarih = $k['metin_mod'] === 'isim_tarih' && $s['etkinlik_tarihi'] ? date('d.m.Y', strtotime((string)$s['etkinlik_tarihi'])) : '';
  }
  $sablonId = $tur ? folyo_tur_sablonu($tur, (string)$k['metin_mod'] === 'isim', folyo_n_var($n1 . ' ' . $n2)) : 0;
  $yaz = static function (string $durum, ?int $job) use ($pdo, $kalemId): void { $pdo->prepare('UPDATE siparis_folyo SET durum = ?, job_id = ? WHERE id = ?')->execute([$durum, $job, $kalemId]); };
  $job = null;
  if ($k['job_id']) { $st = $pdo->prepare('SELECT * FROM folyo_jobs WHERE id = ?'); $st->execute([(int)$k['job_id']]); $job = $st->fetch() ?: null; }
  if ($job && $job['status'] === 'cut') { $yaz('kesildi', (int)$job['id']); return ['ok' => true, 'durum' => 'kesildi', 'uyari' => 'Bu folyo zaten kesildi; değişiklik işe yansımadı. Gerekirse folyo modülünde işi listeye geri alın.']; }
  $tm = null;
  if ($sablonId) { $st = $pdo->prepare('SELECT title, data, studyo FROM folyo_templates WHERE id = ?'); $st->execute([$sablonId]); $tm = $st->fetch() ?: null; }
  if (!$tm) { // sablon yok: is acilamaz
    if ($job) { $pdo->prepare("DELETE FROM folyo_jobs WHERE id = ? AND status = 'pending'")->execute([(int)$job['id']]); }
    $yaz('bekliyor', null);
    return ['ok' => true, 'durum' => 'bekliyor', 'uyari' => 'Bu tür için folyo şablonu seçilmemiş (Folyo türleri ekranı); iş kuyruğuna düşmedi.'];
  }
  if ($n1 === '') return ['ok' => true, 'durum' => 'bekliyor', 'uyari' => 'Yazılacak metin boş.'];
  $d = json_decode((string)$tm['data'], true) ?: [];
  if (($d['model'] ?? 1) !== 2) { $d['model'] = 2; $d['scope'] = 'natural'; $d['groups'] = []; }
  $kod = trim((string)$s['etiket_kodu']);
  $d['source_id'] = $sablonId; $d['batch_id'] = 'sip' . (int)$k['siparis_id']; $d['color'] = $k['renk'] !== null && $k['renk'] !== '' ? $k['renk'] : folyo_renk_esle($s['metal_renk']); // kalem rengi bos = siparisin konsept rengi
  $d['label'] = ['code' => $kod, 'pages' => max(1, min(100, (int)$s['etiket_sayfa']))]; // folyo modulunun etiket listesi: kod + sayfa
  $dj = json_encode($d, JSON_UNESCAPED_UNICODE);
  $adet = max(1, min(100, (int)$k['adet']));
  if ($job) {
    $pdo->prepare("UPDATE folyo_jobs SET name1=?, name2=?, date_text=?, template_title=?, template_data=?, quantity=?, studyo=? WHERE id=? AND status='pending'")->execute([$n1, $n2, $tarih, $tm['title'], $dj, $adet, (string)$tm['studyo'], (int)$job['id']]);
    $yaz('kuyrukta', (int)$job['id']);
  } else {
    $pdo->prepare('INSERT INTO folyo_jobs (name1, name2, date_text, template_title, template_data, quantity, siparis_id, siparis_folyo_id, studyo) VALUES (?,?,?,?,?,?,?,?,?)')->execute([$n1, $n2, $tarih, $tm['title'], $dj, $adet, (int)$k['siparis_id'], $kalemId, (string)$tm['studyo']]);
    $yaz('kuyrukta', (int)$pdo->lastInsertId());
  }
  return ['ok' => true, 'durum' => 'kuyrukta', 'uyari' => ''];
}

/** Siparisin tum kalemlerini isle yansit. @return string[] uyarilar */
function folyo_siparis_senkron(PDO $pdo, int $sid): array {
  $u = [];
  try {
    $st = $pdo->prepare('SELECT id, tur FROM siparis_folyo WHERE siparis_id = ? ORDER BY id'); $st->execute([$sid]);
    foreach ($st->fetchAll() as $k) { $r = folyo_kalem_senkron($pdo, (int)$k['id']); if ($r['uyari'] !== '') $u[] = $k['tur'] . ': ' . $r['uyari']; }
  } catch (Throwable $e) { error_log('folyo_siparis_senkron: ' . $e->getMessage()); $u[] = 'Folyo kuyruğuna yazılamadı.'; }
  return $u;
}

function folyo_kalem_ekle(PDO $pdo, int $sid, int $turId, string $mod, ?string $ozel, int $adet, string $kaynak, ?string $renk = null): int {
  $st = $pdo->prepare('SELECT ad, ikas_alan FROM folyo_tur WHERE id = ?'); $st->execute([$turId]); $tr = $st->fetch();
  if ($tr === false) throw new RuntimeException('Folyo türü yok.');
  $ad = $tr['ad'];
  if ((string)$tr['ikas_alan'] === 'fincan_bardagi') $adet = 1; // Ahmet, 16.12.2026: fincan bardagi her zaman 1 adet
  if (!isset(FOLYO_MODLAR[$mod])) $mod = 'isim_tarih';
  if ($mod === 'ozel' && trim((string)$ozel) === '') throw new RuntimeException('Farklı yazı boş olamaz.');
  $pdo->prepare('INSERT INTO siparis_folyo (siparis_id, tur_id, tur, metin_mod, ozel_metin, renk, adet, kaynak) VALUES (?,?,?,?,?,?,?,?)')
      ->execute([$sid, $turId, $ad, $mod, $mod === 'ozel' ? mb_substr(trim((string)$ozel), 0, 200) : null, $renk, max(1, min(100, $adet)), $kaynak]);
  $id = (int)$pdo->lastInsertId();
  folyo_kalem_senkron($pdo, $id);
  return $id;
}

function folyo_kalem_sil(PDO $pdo, int $id): string {
  $st = $pdo->prepare('SELECT job_id FROM siparis_folyo WHERE id = ?'); $st->execute([$id]); $j = $st->fetchColumn();
  $uyari = '';
  if ($j) {
    $d = $pdo->prepare("DELETE FROM folyo_jobs WHERE id = ? AND status = 'pending'"); $d->execute([(int)$j]);
    if (!$d->rowCount()) $uyari = 'Folyo işi zaten kesilmiş; kesim arşivinde kaldı.';
  }
  $pdo->prepare('DELETE FROM siparis_folyo WHERE id = ?')->execute([$id]);
  return $uyari;
}

/** Siparisin kalemleri (canli is durumuyla). */
function folyo_siparis_kalemleri(PDO $pdo, int $sid): array {
  $st = $pdo->prepare("SELECT f.*, j.status job_durum FROM siparis_folyo f LEFT JOIN folyo_jobs j ON j.id = f.job_id WHERE f.siparis_id = ? ORDER BY f.id");
  $st->execute([$sid]);
  $o = [];
  foreach ($st->fetchAll() as $k) {
    if ($k['job_durum'] === 'cut') $k['durum'] = 'kesildi'; elseif ($k['job_durum'] === 'pending') $k['durum'] = 'kuyrukta'; else $k['durum'] = 'bekliyor';
    $o[] = $k;
  }
  return $o;
}

/** Urunun folyo kalemlerini siparise bir kez uygular (silinen geri gelmez), sonra mevcut kalemleri senkronlar. */
function folyo_urun_uygula(PDO $pdo, int $sid, string $urunId, int $satirKayitId): void {
  try {
    $st = $pdo->prepare('SELECT folyo_uygulandi FROM ikas_siparis_satir WHERE id = ?'); $st->execute([$satirKayitId]);
    if (!(int)$st->fetchColumn()) {
      $u = $pdo->prepare('SELECT esleme_tarihi FROM ikas_urun WHERE id = ?'); $u->execute([$urunId]);
      if ($u->fetchColumn()) {
        $q = $pdo->prepare('SELECT f.tur_id, f.adet, t.ikas_alan FROM ikas_urun_folyo f JOIN folyo_tur t ON t.id = f.tur_id WHERE f.urun_id = ? AND t.aktif = 1 ORDER BY t.sira, t.id'); $q->execute([$urunId]);
        foreach ($q->fetchAll() as $r) {
          if ((string)$r['ikas_alan'] !== '') { // metni ikas kisisellestirme alanindan (orn. Soz Tepsisi Yazisi); musteri yazmadiysa kalem acilmaz
            $m = function_exists('ky_kisisel_metin') ? ky_kisisel_metin($pdo, $sid, (string)$r['ikas_alan']) : '';
            if ($m !== '') folyo_kalem_ekle($pdo, $sid, (int)$r['tur_id'], 'ozel', $m, (int)$r['adet'], 'urun');
            continue;
          }
          folyo_kalem_ekle($pdo, $sid, (int)$r['tur_id'], 'isim_tarih', null, (int)$r['adet'], 'urun');
        }
        $pdo->prepare('UPDATE ikas_siparis_satir SET folyo_uygulandi = 1 WHERE id = ?')->execute([$satirKayitId]);
      }
    }
    folyo_siparis_senkron($pdo, $sid);
  } catch (Throwable $e) { error_log('folyo_urun_uygula: ' . $e->getMessage()); }
}

/*
 * Folyo kaydi birlesik (05.12.2026): iki kayit vardi -> kesim kuyrugundaki is (folyo_jobs.status) ve
 * klasik ekrandaki elle "folyo basildi" isareti (siparis_isaretleri folyo_basildi). Artik birbirini gunceller.
 * Hicbir satir silinmez: isaret geri alinirken deger '0' yazilir (yalniz otomatik yazilmissa).
 */
const FOLYO_OTO_KADI = 'folyo kesim';

/** Is id'lerinden siparis id'leri. */
function folyo_is_siparisleri(PDO $pdo, array $jobIds): array {
  $jobIds = array_values(array_filter(array_map('intval', $jobIds)));
  if (!$jobIds) return [];
  $st = $pdo->prepare('SELECT DISTINCT siparis_id FROM folyo_jobs WHERE siparis_id IS NOT NULL AND id IN (' . implode(',', array_fill(0, count($jobIds), '?')) . ')');
  $st->execute($jobIds);
  return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

/** Kesim modulunde is kesildi / geri alindi -> siparisin "folyo basildi" isareti ve kalem durumu. */
function folyo_isaret_esitle(PDO $pdo, array $sids): void {
  $say = $pdo->prepare("SELECT COUNT(*) toplam, SUM(j.status = 'cut') kesik FROM siparis_folyo f JOIN folyo_jobs j ON j.id = f.job_id WHERE f.siparis_id = ?");
  $oku = $pdo->prepare("SELECT deger, olusturan FROM siparis_isaretleri WHERE siparis_id = ? AND anahtar = 'folyo_basildi'");
  $yaz = $pdo->prepare("INSERT INTO siparis_isaretleri (siparis_id, anahtar, deger, olusturan) VALUES (?, 'folyo_basildi', ?, ?)
                        ON DUPLICATE KEY UPDATE deger = VALUES(deger), olusturan = VALUES(olusturan), guncelleme = CURRENT_TIMESTAMP");
  foreach (array_unique(array_map('intval', $sids)) as $sid) {
    if ($sid <= 0) continue;
    folyo_siparis_senkron($pdo, $sid); // siparis_folyo.durum (kesildi / kuyrukta)
    $say->execute([$sid]); $c = $say->fetch(PDO::FETCH_ASSOC);
    if (!(int)$c['toplam']) continue;
    $oku->execute([$sid]); $i = $oku->fetch(PDO::FETCH_ASSOC) ?: null;
    if ((int)$c['kesik'] >= (int)$c['toplam']) { if (!$i || $i['deger'] !== '1') $yaz->execute([$sid, '1', FOLYO_OTO_KADI]); }
    elseif ($i && $i['deger'] === '1' && $i['olusturan'] === FOLYO_OTO_KADI) $yaz->execute([$sid, '0', FOLYO_OTO_KADI]);
  }
}

/** Klasik ekranda "folyo basildi" isaretlendi (true) / kaldirildi (false) -> siparisin kuyruktaki isleri kesildi / kuyruga geri. */
function folyo_elle_isaret(PDO $pdo, int $sid, bool $basildi): int {
  $sql = $basildi ? "UPDATE folyo_jobs SET status = 'cut', cut_at = UTC_TIMESTAMP() WHERE siparis_id = ? AND status = 'pending'"
                  : "UPDATE folyo_jobs SET status = 'pending', cut_at = NULL WHERE siparis_id = ? AND status = 'cut'";
  $st = $pdo->prepare($sql); $st->execute([$sid]);
  folyo_siparis_senkron($pdo, $sid);
  return $st->rowCount();
}

/** Hicbir folyo turune (kalemine) bagli olmayan folyo sablonlari: Urun eslemede "yeni kalem" olarak secilebilir. [{id, title}] */
function folyo_turu_olmayan_sablonlar(PDO $pdo): array {
  return $pdo->query('SELECT f.id, f.title, f.studyo FROM folyo_templates f WHERE NOT EXISTS (SELECT 1 FROM folyo_tur t WHERE t.sablon_id = f.id OR t.sablon_tarihsiz_id = f.id) ORDER BY f.title')->fetchAll();
}

/** Sablondan folyo turu: bu sablona bagli tur varsa onu, yoksa sablon adiyla yeni tur acar (aktif). Donus: tur id; sablon yoksa null. */
function folyo_sablondan_tur(PDO $pdo, int $sablonId): ?int {
  $s = $pdo->prepare('SELECT title, studyo FROM folyo_templates WHERE id = ?'); $s->execute([$sablonId]); $sb = $s->fetch();
  if (!$sb) return null; $ad = $sb['title'];
  $t = $pdo->prepare('SELECT id FROM folyo_tur WHERE sablon_id = ? ORDER BY aktif DESC, id LIMIT 1'); $t->execute([$sablonId]);
  if (($id = $t->fetchColumn()) !== false) { $pdo->prepare('UPDATE folyo_tur SET aktif = 1 WHERE id = ?')->execute([(int)$id]); return (int)$id; }
  $sira = (int)$pdo->query('SELECT COALESCE(MAX(sira), 0) + 10 FROM folyo_tur')->fetchColumn();
  $ad = mb_substr(trim((string)$ad) ?: ('Şablon ' . $sablonId), 0, 70); $var = $pdo->prepare('SELECT 1 FROM folyo_tur WHERE ad = ?');
  for ($i = 1, $aday = $ad; $var->execute([$aday]) && $var->fetchColumn(); $i++) $aday = $ad . ' (' . ($i + 1) . ')'; // ad benzersiz
  $pdo->prepare('INSERT INTO folyo_tur (ad, sablon_id, sira, grup) VALUES (?,?,?,?)')->execute([$aday, $sablonId, min(999, $sira), (string)$sb['studyo']]);
  return (int)$pdo->lastInsertId();
}

/** Folyo studyolari (Ahmet, 16.12.2026): Tepsi Folyo Studyosu ilk acilista baslangic sablonlari (bir kez; ayar 2'de 'tohum').
 *  Her tepsi folyo turu icin tek yazi nesnesi ({isimler} = musterinin ikas'ta yazdigi / duzeltilmis metin, cok satir olabilir).
 *  Olculer baslangic: atolyede kontrol edilip studyoda duzeltilir. Sablonu olmayan tepsi turune baglanir. */
const FOLYO_TEPSI_TOHUM = [ // ikas_alan|ad => [eksen, mm]
  'soz_tepsisi' => ['width', 80], 'damat_tepsisi' => ['width', 80], 'fincan_bardagi' => ['width', 40], 'fincan_tabagi' => ['width', 50],
  'damat_pecetesi' => ['width', 60], 'cezve' => ['width', 40], 'kutu_1' => ['height', 12], 'kutu_2' => ['height', 12],
];
function folyo_studyo_tohumla(PDO $pdo): void {
  try {
    $ayar = json_decode((string)$pdo->query('SELECT data FROM folyo_settings WHERE id = 2')->fetchColumn() ?: 'null', true);
    if (!is_array($ayar) || !empty($ayar['tohum'])) return;
    $pdo->beginTransaction();
    $kilit = json_decode((string)$pdo->query('SELECT data FROM folyo_settings WHERE id = 2 FOR UPDATE')->fetchColumn() ?: '{}', true);
    if (!empty($kilit['tohum'])) { $pdo->commit(); return; }
    $font = $pdo->query("SELECT id FROM folyo_fonts WHERE name = 'Nova' ORDER BY id LIMIT 1")->fetchColumn();
    $font = $font !== false ? (string)$font : 'great';
    $turler = $pdo->query("SELECT id, ad, ikas_alan, sablon_id FROM folyo_tur WHERE grup = 'tepsi' ORDER BY sira, id")->fetchAll();
    $rank = 0;
    foreach ($turler as $t) {
      $olcu = FOLYO_TEPSI_TOHUM[(string)$t['ikas_alan']] ?? FOLYO_TEPSI_TOHUM[(string)$t['ad']] ?? null;
      if (!$olcu) continue;
      $veri = ['category' => 'Tepsi', 'rank' => $rank++, 'dogrulanmadi' => 1, 'model' => 2, 'scope' => 'natural', 'groups' => [], 'axis' => 'width', 'target' => 80,
        'nodes' => [['id' => bin2hex(random_bytes(8)), 'type' => 'text', 'x' => 80, 'y' => 40, 'rotation' => 0, 'size' => 22, 'text' => '{isimler}', 'font' => $font,
          'measure' => ['axis' => $olcu[0], 'target' => $olcu[1]]]]];
      $pdo->prepare("INSERT INTO folyo_templates (title, data, studyo) VALUES (?, ?, 'tepsi')")->execute([(string)$t['ad'], json_encode($veri, JSON_UNESCAPED_UNICODE)]);
      $sid = (int)$pdo->lastInsertId();
      if (!$t['sablon_id']) $pdo->prepare('UPDATE folyo_tur SET sablon_id = ? WHERE id = ? AND sablon_id IS NULL')->execute([$sid, (int)$t['id']]);
    }
    $kilit['tohum'] = 1; $kilit['template_groups'] = ['Tepsi'];
    $pdo->prepare('UPDATE folyo_settings SET data = ? WHERE id = 2')->execute([json_encode($kilit, JSON_UNESCAPED_UNICODE)]);
    $pdo->commit();
    // Sablonu yokken acilmis (bekliyor) tepsi kalemleri artik kuyruga girer
    $bek = $pdo->query("SELECT k.id FROM siparis_folyo k JOIN folyo_tur t ON t.id = k.tur_id WHERE t.grup = 'tepsi' AND k.durum = 'bekliyor'")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($bek as $kid) folyo_kalem_senkron($pdo, (int)$kid);
  } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); error_log('folyo_studyo_tohumla: ' . $e->getMessage()); }
}

/** Tahmini olcuyle acilmis tepsi baslangic sablonlarina 'olcu dogrulanmadi' isareti (bir kez; ayar 2'de 'dogrulama').
 *  Tanima: tohumdaki tek {isimler} nesnesi (x 80, y 40, boyut 22, sabit en/boy) ve hic elle duzenlenmemis. Ahmet studyoda kaydedince isaret kalkar. */
function folyo_dogrulama_isaretle(PDO $pdo): void {
  try {
    $ayar = json_decode((string)$pdo->query('SELECT data FROM folyo_settings WHERE id = 2')->fetchColumn() ?: 'null', true);
    if (!is_array($ayar) || !empty($ayar['dogrulama'])) return;
    foreach ($pdo->query("SELECT id, data FROM folyo_templates WHERE studyo = 'tepsi'")->fetchAll() as $r) {
      $d = json_decode((string)$r['data'], true); $n = $d['nodes'] ?? [];
      if (!is_array($d) || count($n) !== 1 || ($n[0]['text'] ?? '') !== '{isimler}' || (float)($n[0]['x'] ?? 0) != 80 || (float)($n[0]['y'] ?? 0) != 40 || (float)($n[0]['size'] ?? 0) != 22 || empty($n[0]['measure']) || !empty($n[0]['elle']) || !empty($d['dogrulanmadi'])) continue;
      $d['dogrulanmadi'] = 1;
      $pdo->prepare('UPDATE folyo_templates SET data = ? WHERE id = ?')->execute([json_encode($d, JSON_UNESCAPED_UNICODE), (int)$r['id']]);
    }
    $ayar['dogrulama'] = 1;
    $pdo->prepare('UPDATE folyo_settings SET data = ? WHERE id = 2')->execute([json_encode($ayar, JSON_UNESCAPED_UNICODE)]);
  } catch (Throwable $e) { error_log('folyo_dogrulama_isaretle: ' . $e->getMessage()); }
}

/** Iki studyonun kesim ayarlari (sipariş ciktilari): ['cicek_cikolata' => [width,gap,margin,rotate], 'tepsi' => ...] */
function folyo_ayarlar(PDO $pdo): array {
  $o = [];
  foreach ($pdo->query('SELECT id, data FROM folyo_settings WHERE id IN (1, 2)')->fetchAll() as $r) {
    $a = json_decode((string)$r['data'], true); $a = array_merge(['width' => 140, 'gap' => 3, 'margin' => 2, 'rotate' => true], is_array($a) ? $a : []);
    $o[(int)$r['id'] === 2 ? 'tepsi' : 'cicek_cikolata'] = ['width' => (float)$a['width'], 'gap' => (float)$a['gap'], 'margin' => (float)$a['margin'], 'rotate' => (bool)$a['rotate']];
  }
  $o['cicek_cikolata'] ??= ['width' => 140.0, 'gap' => 3.0, 'margin' => 2.0, 'rotate' => true];
  $o['tepsi'] ??= $o['cicek_cikolata'];
  return $o;
}
