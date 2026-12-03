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

/** @return array{ok:bool,durum:string,uyari:string} */
function folyo_kalem_senkron(PDO $pdo, int $kalemId): array {
  $st = $pdo->prepare('SELECT * FROM siparis_folyo WHERE id = ?'); $st->execute([$kalemId]); $k = $st->fetch();
  if (!$k) return ['ok' => false, 'durum' => '', 'uyari' => 'Kalem yok.'];
  $st = $pdo->prepare('SELECT musteri_adi, etkinlik_tarihi, metal_renk, etiket_kodu, etiket_sayfa FROM siparisler WHERE id = ?'); $st->execute([(int)$k['siparis_id']]); $s = $st->fetch();
  if (!$s) return ['ok' => false, 'durum' => '', 'uyari' => 'Sipariş yok.'];
  $tur = null;
  if ($k['tur_id']) { $st = $pdo->prepare('SELECT * FROM folyo_tur WHERE id = ?'); $st->execute([(int)$k['tur_id']]); $tur = $st->fetch() ?: null; }
  $sablonId = $tur ? ((string)$k['metin_mod'] === 'isim' && $tur['sablon_tarihsiz_id'] ? (int)$tur['sablon_tarihsiz_id'] : (int)$tur['sablon_id']) : 0;
  $yaz = static function (string $durum, ?int $job) use ($pdo, $kalemId): void { $pdo->prepare('UPDATE siparis_folyo SET durum = ?, job_id = ? WHERE id = ?')->execute([$durum, $job, $kalemId]); };
  $job = null;
  if ($k['job_id']) { $st = $pdo->prepare('SELECT * FROM folyo_jobs WHERE id = ?'); $st->execute([(int)$k['job_id']]); $job = $st->fetch() ?: null; }
  if ($job && $job['status'] === 'cut') { $yaz('kesildi', (int)$job['id']); return ['ok' => true, 'durum' => 'kesildi', 'uyari' => 'Bu folyo zaten kesildi; değişiklik işe yansımadı. Gerekirse folyo modülünde işi listeye geri alın.']; }
  $tm = null;
  if ($sablonId) { $st = $pdo->prepare('SELECT title, data FROM folyo_templates WHERE id = ?'); $st->execute([$sablonId]); $tm = $st->fetch() ?: null; }
  if (!$tm) { // sablon yok: is acilamaz
    if ($job) { $pdo->prepare("DELETE FROM folyo_jobs WHERE id = ? AND status = 'pending'")->execute([(int)$job['id']]); }
    $yaz('bekliyor', null);
    return ['ok' => true, 'durum' => 'bekliyor', 'uyari' => 'Bu tür için folyo şablonu seçilmemiş (Folyo türleri ekranı); iş kuyruğuna düşmedi.'];
  }
  if ($k['metin_mod'] === 'ozel') { $n1 = mb_substr((string)$k['ozel_metin'], 0, 200); $n2 = ''; $tarih = ''; }
  else {
    [$n1, $n2] = folyo_isimler((string)$s['musteri_adi']);
    $tarih = $k['metin_mod'] === 'isim_tarih' && $s['etkinlik_tarihi'] ? date('d.m.Y', strtotime((string)$s['etkinlik_tarihi'])) : '';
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
    $pdo->prepare("UPDATE folyo_jobs SET name1=?, name2=?, date_text=?, template_title=?, template_data=?, quantity=? WHERE id=? AND status='pending'")->execute([$n1, $n2, $tarih, $tm['title'], $dj, $adet, (int)$job['id']]);
    $yaz('kuyrukta', (int)$job['id']);
  } else {
    $pdo->prepare('INSERT INTO folyo_jobs (name1, name2, date_text, template_title, template_data, quantity, siparis_id, siparis_folyo_id) VALUES (?,?,?,?,?,?,?,?)')->execute([$n1, $n2, $tarih, $tm['title'], $dj, $adet, (int)$k['siparis_id'], $kalemId]);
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
  $st = $pdo->prepare('SELECT ad FROM folyo_tur WHERE id = ?'); $st->execute([$turId]); $ad = $st->fetchColumn();
  if ($ad === false) throw new RuntimeException('Folyo türü yok.');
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
        $q = $pdo->prepare('SELECT f.tur_id, f.adet FROM ikas_urun_folyo f JOIN folyo_tur t ON t.id = f.tur_id WHERE f.urun_id = ? AND t.aktif = 1 ORDER BY t.sira, t.id'); $q->execute([$urunId]);
        foreach ($q->fetchAll() as $r) folyo_kalem_ekle($pdo, $sid, (int)$r['tur_id'], 'isim_tarih', null, (int)$r['adet'], 'urun');
        $pdo->prepare('UPDATE ikas_siparis_satir SET folyo_uygulandi = 1 WHERE id = ?')->execute([$satirKayitId]);
      }
    }
    folyo_siparis_senkron($pdo, $sid);
  } catch (Throwable $e) { error_log('folyo_urun_uygula: ' . $e->getMessage()); }
}
