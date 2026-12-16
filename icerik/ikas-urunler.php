<?php
/**
 * ikas urun eslemesi (yalniz admin): urun karti -> parcalar, folyo kalemleri, cikolata adedi, "uretim gerekmez".
 * Bir kez eslenir; siparisler gelince parca/folyo/etiket sayfasi otomatik olusur. Mantik: app/ikas.php, app/folyo.php.
 */
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';
require __DIR__ . '/app/ikas.php';

$pdo = db();
$mesaj = (string)($_SESSION['iku_mesaj'] ?? ''); unset($_SESSION['iku_mesaj']);
const IKU_SAYFA = 24;

/** Bu urunun daha once cekilmis siparislerini kayitli ham veriden yeniden isler (ikas'a istek yok). @return int islenen siparis, -1 = aktarim suruyor (kilit alinamadi) */
function iku_siparislere_uygula(PDO $pdo, string $urunId): int {
  $st = $pdo->prepare('SELECT DISTINCT ikas_order_id FROM ikas_siparis_satir WHERE urun_id = ? AND iptal = 0');
  $st->execute([$urunId]);
  $ids = $st->fetchAll(PDO::FETCH_COLUMN);
  if (!$ids) return 0;
  $st = $pdo->prepare('SELECT json FROM ikas_siparis_ham WHERE ikas_order_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
  $st->execute(array_values($ids));
  $liste = [];
  foreach ($st->fetchAll() as $r) { $j = json_decode((string)$r['json'], true); if (is_array($j)) $liste[] = $j; }
  if ($liste && ikas_esitle_kilitli($pdo, $liste) === null) return -1;
  return count($liste);
}

/** Tek urunun eslemesini yazar (islem icinde cagrilir). $folyo: [tur_id => adet] (yalniz var olan turler). */
function iku_esle(PDO $pdo, string $id, bool $yok, array $parca, ?int $cik, array $folyo, string|false $tur = false): void {
  $pdo->prepare('DELETE FROM ikas_urun_folyo WHERE urun_id = ?')->execute([$id]);
  if ($tur !== false) $pdo->prepare('UPDATE ikas_urun SET urun_turu = ? WHERE id = ?')->execute([isset(KY_URUN_TURLERI[$tur]) ? $tur : null, $id]); // '' = otomatik
  $pdo->prepare('UPDATE ikas_urun SET parcalar = ?, uretim_gerekmez = ?, cikolata_adedi = ?, esleme_tarihi = NOW() WHERE id = ?')
      ->execute([$yok || !$parca ? null : json_encode($parca, JSON_UNESCAPED_UNICODE), $yok ? 1 : 0, $yok ? null : $cik, $id]);
  if ($yok) return;
  $ins = $pdo->prepare('INSERT INTO ikas_urun_folyo (urun_id, tur_id, adet) VALUES (?,?,?)');
  foreach ($folyo as $tid => $adet) $ins->execute([$id, (int)$tid, $adet]);
}
/** POST'tan parca listesi (en cok 15), cikolata (bos = null) ve folyo [tur_id => adet] okur. */
function iku_form_oku(PDO $pdo): array {
  $parca = [];
  foreach (array_merge((array)($_POST['parca'] ?? []), ikas_liste_ayir((string)($_POST['parca_yeni'] ?? ''))) as $p) { $p = trim(mb_substr((string)$p, 0, 60)); if ($p !== '' && !in_array($p, $parca, true)) $parca[] = $p; }
  $cik = trim((string)($_POST['cikolata'] ?? '')) === '' ? null : max(0, min(5000, (int)$_POST['cikolata']));
  $tur = $pdo->prepare('SELECT 1 FROM folyo_tur WHERE id = ?'); $folyo = [];
  foreach ((array)($_POST['folyo'] ?? []) as $tid => $_) {
    $tid = (int)$tid; $tur->execute([$tid]); if (!$tur->fetchColumn()) continue;
    $folyo[$tid] = max(1, min(20, (int)($_POST['folyo_adet'][$tid] ?? 1)));
  }
  // Henuz kalemi olmayan folyo sablonu secildiyse: sablon adiyla folyo turu acilir (Folyo turleri ekraninda duzenlenir)
  foreach ((array)($_POST['folyo_sablon'] ?? []) as $sid => $_) {
    $tid = folyo_sablondan_tur($pdo, (int)$sid); if ($tid === null) continue;
    $folyo[$tid] = max(1, min(20, (int)($_POST['folyo_sablon_adet'][$sid] ?? 1)));
  }
  $tur = (string)($_POST['urun_turu'] ?? '__'); // __ = degistirme (toplu), '' = otomatik
  return [array_slice($parca, 0, 15), $cik, $folyo, $tur === '__' ? false : $tur];
}

$donus = static function (string $m) use ($pdo): never {
  $_SESSION['iku_mesaj'] = $m;
  $q = array_filter(['f' => (string)($_POST['f'] ?? ''), 'q' => (string)($_POST['q'] ?? ''), 's' => (string)($_POST['s'] ?? '')], 'strlen');
  $kk = array_values(array_filter(array_map('strval', (array)($_POST['k'] ?? [])), 'strlen')); if ($kk) $q['k'] = $kk;
  $gg = array_values(array_filter(array_map('strval', (array)($_POST['g'] ?? [])), 'strlen')); if ($gg) $q['g'] = $gg;
  header('Location: ' . ky_app_url('ikas-urunler.php') . ($q ? '?' . http_build_query($q) : '') . (isset($_POST['id']) ? '#u-' . rawurlencode((string)$_POST['id']) : '')); exit;
};

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  if (!csrf_valid()) { http_response_code(403); exit('Oturum süresi doldu, sayfayı yenileyin.'); }
  $e = (string)($_POST['eylem'] ?? '');
  $m = '';
  try {
    if ($e === 'cek') {
      $r = ikas_urunleri_cek();
      $m = ($r['ok'] ? 'Ürünler çekildi. ' : 'Ürün çekme başarısız: ') . $r['mesaj'];
    } elseif ($e === 'kaydet' || $e === 'kaldir') {
      $id = (string)($_POST['id'] ?? '');
      $v = $pdo->prepare('SELECT ad FROM ikas_urun WHERE id = ?'); $v->execute([$id]);
      if ($v->fetchColumn() === false) throw new RuntimeException('Ürün bulunamadı.');
      $pdo->beginTransaction();
      if ($e === 'kaldir') {
        $pdo->prepare('DELETE FROM ikas_urun_folyo WHERE urun_id = ?')->execute([$id]);
        $pdo->prepare('UPDATE ikas_urun SET parcalar = NULL, uretim_gerekmez = 0, cikolata_adedi = NULL, esleme_tarihi = NULL WHERE id = ?')->execute([$id]);
      } else {
        [$parca, $cik, $folyo, $tur] = iku_form_oku($pdo);
        iku_esle($pdo, $id, !empty($_POST['uretim_gerekmez']), $parca, $cik, $folyo, $tur);
      }
      $pdo->commit();
      $n = iku_siparislere_uygula($pdo, $id);
      $m = ($e === 'kaldir' ? 'Eşleme kaldırıldı.' : 'Eşleme kaydedildi.') . ($n < 0 ? ' ' . IKAS_KILIT_MESAJ : ($n ? ' ' . $n . ' mevcut sipariş yeniden uygulandı.' : ''));
    } elseif ($e === 'toplu') {
      $ids = array_values(array_unique(array_map('strval', array_slice((array)($_POST['ids'] ?? []), 0, 600))));
      if (!$ids) throw new RuntimeException('Ürün seçilmedi.');
      $st = $pdo->prepare('SELECT id, ad, esleme_tarihi FROM ikas_urun WHERE aktif = 1 AND id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')'); $st->execute($ids);
      $satirlar = $st->fetchAll();
      $atla = !empty($_POST['atla_eslenmis']); $yok = !empty($_POST['uretim_gerekmez']); $oneri = !empty($_POST['cik_oneri']);
      [$parca, $cik, $folyo, $tur] = iku_form_oku($pdo);
      $yazilan = []; $atlanan = 0; $degisen = 0;
      $pdo->beginTransaction();
      foreach ($satirlar as $r) {
        if ($atla && $r['esleme_tarihi'] !== null) { $atlanan++; continue; }
        if ($r['esleme_tarihi'] !== null) $degisen++;
        $c = $oneri ? ikas_cikolata_oneri((string)$r['ad']) : $cik;
        iku_esle($pdo, (string)$r['id'], $yok, $parca, $c, $folyo, $tur);
        $yazilan[] = (string)$r['id'];
      }
      $pdo->commit();
      $n = 0; $kilitli = false;
      foreach ($yazilan as $uid) { $k = iku_siparislere_uygula($pdo, $uid); if ($k < 0) { $kilitli = true; break; } $n += $k; }
      $m = count($yazilan) . ' ürüne uygulandı' . ($degisen ? ' (' . $degisen . ' eşlemesi değişti)' : '') . ($atlanan ? ', ' . $atlanan . ' eşlenmiş ürün atlandı' : '') . '.' . ($kilitli ? ' ' . IKAS_KILIT_MESAJ : ($n ? ' ' . $n . ' mevcut sipariş yeniden uygulandı.' : ''));
    }
  } catch (Throwable $x) { if ($pdo->inTransaction()) $pdo->rollBack(); $m = 'Hata: ' . $x->getMessage(); }
  $donus($m);
}

/* ---------- Liste ---------- */
$f = in_array($_GET['f'] ?? '', ['eslenmedi', 'eslendi', 'folyosuz', 'tum'], true) ? $_GET['f'] : 'eslenmedi';
$q = trim(mb_substr((string)($_GET['q'] ?? ''), 0, 80));
$sayfa = max(1, (int)($_GET['s'] ?? 1));
$say = $pdo->query('SELECT SUM(u.esleme_tarihi IS NULL) yok, SUM(u.esleme_tarihi IS NOT NULL) var, SUM(' . ky_folyo_eksik_urun_sql('u') . ') folyosuz, COUNT(*) tum FROM ikas_urun u WHERE u.aktif = 1')->fetch();
$kos = ['u.aktif = 1']; $par = [];
if ($f === 'eslenmedi') $kos[] = 'u.esleme_tarihi IS NULL'; elseif ($f === 'eslendi') $kos[] = 'u.esleme_tarihi IS NOT NULL'; elseif ($f === 'folyosuz') $kos[] = ky_folyo_eksik_urun_sql('u'); // folyo eslemesi olmayan (uretimsizler haric)
if ($q !== '') { $kos[] = '(u.ad LIKE ? OR u.sku LIKE ?)'; $par[] = '%' . addcslashes($q, '%_\\') . '%'; $par[] = '%' . addcslashes($q, '%_\\') . '%'; }
$st = $pdo->prepare('SELECT u.*, (SELECT COUNT(*) FROM ikas_siparis_satir x WHERE x.urun_id = u.id) siparis_adet FROM ikas_urun u WHERE ' . implode(' AND ', $kos) . ' ORDER BY siparis_adet DESC, u.ad');
$st->execute($par); $hepsi = $st->fetchAll();

/* Gruplar: ad kurallari (ikas_urun_grup_kural) + sanal "Tek ürün" (hicbir set grubunda degil). Ayni turde VEYA, turler arasi VE. */
$grupKural = ikas_grup_kurallari($pdo); $grupDerli = ikas_grup_derle($grupKural);
$grupAd = []; $grupTur = [];
foreach ($grupKural as $k) { $grupAd['g' . $k['id']] = (string)$k['grup']; $grupTur['g' . $k['id']] = (string)$k['tur']; }
$grupAd['tek'] = 'Tek ürün'; $grupTur['tek'] = 'set';
$grupSec = array_values(array_filter(array_unique(array_map('strval', (array)($_GET['g'] ?? []))), static fn($x) => isset($grupAd[$x])));
$katAd = [];
foreach ($pdo->query('SELECT id, ad FROM ikas_kategori ORDER BY ad')->fetchAll() as $r) $katAd[(string)$r['id']] = (string)$r['ad'];
$katAd['yok'] = 'Kategorisiz';
$katSec = array_values(array_filter(array_unique(array_map('strval', (array)($_GET['k'] ?? []))), static fn($x) => isset($katAd[$x])));
$urunKat = [];
foreach ($hepsi as $u) { $kl = json_decode((string)$u['kategori_idleri'], true); $kl = is_array($kl) ? array_values(array_filter(array_map('strval', $kl), static fn($x) => isset($katAd[$x]))) : []; $urunKat[(string)$u['id']] = $kl ?: ['yok']; }
$katSay = [];
foreach ($urunKat as $kl) foreach ($kl as $x) $katSay[$x] = ($katSay[$x] ?? 0) + 1;
$urunGrup = []; $grupSay = [];
foreach ($hepsi as $u) {
  $gl = []; foreach (ikas_urun_gruplari($grupDerli, (string)$u['ad']) as $i) $gl[] = 'g' . $i;
  if (!array_filter($gl, static fn($x) => $grupTur[$x] === 'set')) $gl[] = 'tek';
  $urunGrup[(string)$u['id']] = $gl;
  foreach ($gl as $x) $grupSay[$x] = ($grupSay[$x] ?? 0) + 1;
}
$secTur = [];
foreach ($grupSec as $x) $secTur[$grupTur[$x]][] = $x;
$liste = array_values(array_filter($hepsi, static function ($u) use ($urunGrup, $secTur, $katSec, $urunKat) {
  foreach ($secTur as $xs) if (!array_intersect($xs, $urunGrup[(string)$u['id']])) return false;
  if ($katSec && !array_intersect($katSec, $urunKat[(string)$u['id']])) return false;
  return true;
}));
$toplam = count($liste);
$sayfaSay = max(1, (int)ceil($toplam / IKU_SAYFA)); $sayfa = min($sayfa, $sayfaSay);
$urunler = array_slice($liste, ($sayfa - 1) * IKU_SAYFA, IKU_SAYFA);
$tumIdler = array_map(static fn($u) => (string)$u['id'], $liste);
$eslendiMap = []; foreach ($liste as $u) if ($u['esleme_tarihi'] !== null) $eslendiMap[(string)$u['id']] = 1;
$turler = folyo_turler($pdo);
$yeniSablon = folyo_turu_olmayan_sablonlar($pdo); // Folyo kesimde yapilip henuz kalemi olmayan sablonlar
$folyoMap = [];
foreach ($pdo->query('SELECT urun_id, tur_id, adet FROM ikas_urun_folyo')->fetchAll() as $r) $folyoMap[$r['urun_id']][(int)$r['tur_id']] = (int)$r['adet'];
$parcaSecenek = [];
foreach (ikas_parca_kurallari($pdo) as $k) foreach (ikas_liste_ayir((string)$k['parcalar']) as $p) $parcaSecenek[$p] = true;
foreach (['Buket', 'Çikolata', 'Tepsi', 'Kurdele', 'Ambalaj', 'Damat kahvesi', 'Yüzük kutusu'] as $p) $parcaSecenek[$p] = true;
/* Folyo turleri gruplu: urunun tipine uyan grup acik, digerleri "Diger folyolar" altinda (Ahmet, 16.12.2026) */
const IKU_GRUP_AD = ['tepsi' => 'Tepsi Folyo Stüdyosu', 'cicek_cikolata' => 'Çiçek-Çikolata Folyo Stüdyosu', 'genel' => 'Diğer'];
$turGrup = []; foreach ($turler as $t) $turGrup[(string)($t['grup'] ?: 'genel')][] = $t;
$grupUyar = static fn(?string $tip, string $g): bool => $g === 'genel' || $tip === null || $tip === 'tepsili_set' || $g === $tip;
$kisiselAd = static fn(string $a): string => KY_KISISEL_ALANLAR[$a][1][0] ?? $a;
/** Folyo secim satirlari (grup basliklariyla). $secili [tur_id => adet] */
$folyoSec = static function (?string $tip, array $secili) use ($turGrup, $grupUyar, $kisiselAd): string {
  $ac = ''; $diger = ''; $digerAcik = false;
  foreach (IKU_GRUP_AD as $g => $gad) {
    if (empty($turGrup[$g])) continue;
    $h = '<p class="iku-fgrup">' . ky_e($gad) . '</p>';
    foreach ($turGrup[$g] as $t) {
      $tid = (int)$t['id']; $on = isset($secili[$tid]);
      $h .= '<div class="iku-folyo"><label class="iku-chip"><input type="checkbox" name="folyo[' . $tid . ']" value="1"' . ($on ? ' checked' : '') . '><span>' . ky_e($t['ad']) . '</span></label>'
        . '<label class="iku-adet">Adet <input type="number" name="folyo_adet[' . $tid . ']" min="1" max="20" value="' . ($on ? (int)$secili[$tid] : 1) . '" inputmode="numeric"></label>'
        . ((string)$t['ikas_alan'] !== '' ? '<small class="iku-ipucu">Yazı: müşterinin “' . ky_e($kisiselAd((string)$t['ikas_alan'])) . '” alanı</small>' : '')
        . (!$t['sablon_id'] ? '<small class="iku-uyari">Şablon seçilmemiş</small>' : '<small class="iku-ipucu">Şablon: ' . ky_e((string)$t['sablon_ad']) . '</small>') . '</div>';
      if ($on && !$grupUyar($tip, $g)) $digerAcik = true; // secili olan gizlenmesin
    }
    if ($grupUyar($tip, $g)) $ac .= $h; else $diger .= $h;
  }
  return $ac . ($diger !== '' ? '<details class="iku-fdiger"' . ($digerAcik ? ' open' : '') . '><summary>Diğer folyolar</summary>' . $diger . '</details>' : '');
};
$tipSec = static function (?string $secili, ?string $tahmin, bool $toplu = false): string {
  $h = '<fieldset class="iku-alan" data-uretim><legend>Ürün tipi</legend><select name="urun_turu" aria-label="Ürün tipi">';
  if ($toplu) $h .= '<option value="__">Değiştirme</option>';
  $h .= '<option value="">Otomatik' . ($tahmin ? ' (' . ky_e(KY_URUN_TURLERI[$tahmin]) . ')' : '') . '</option>';
  foreach (KY_URUN_TURLERI as $k => $a) $h .= '<option value="' . $k . '"' . ($secili === $k ? ' selected' : '') . '>' . ky_e($a) . '</option>';
  return $h . '</select><p class="iku-ipucu">Tepsi ürünlerine Buket/Çikolata gibi çiçek-çikolata parçaları eklenmez; folyo yazıları müşterinin ikas’ta yazdığı tepsi/fincan/peçete metninden gelir.</p></fieldset>';
};
$son = explode('|', (string)ikas_ayar('urun_son_cekim', ''));
$kap = ikas_etiket_kapasite();
$app = static fn(string $p) => ky_e(ky_app_url($p));
$link = static function (array $o) use ($f, $q, $sayfa, $grupSec, $katSec): string {
  $p = array_merge(['f' => $f, 'q' => $q, 's' => $sayfa > 1 ? $sayfa : ''], $o);
  $g = array_key_exists('g', $p) ? (array)$p['g'] : $grupSec; unset($p['g']);
  $kk = array_key_exists('k', $p) ? (array)$p['k'] : $katSec; unset($p['k']);
  $p = array_filter($p, 'strlen'); if ($g) $p['g'] = array_values($g); if ($kk) $p['k'] = array_values($kk);
  return ky_e(ky_app_url('ikas-urunler.php') . '?' . http_build_query($p));
};
$kAc = static fn(string $x) => in_array($x, $katSec, true) ? array_values(array_diff($katSec, [$x])) : array_merge($katSec, [$x]);
$katHid = static function () use ($katSec): string { $o = ''; foreach ($katSec as $x) $o .= '<input type="hidden" name="k[]" value="' . ky_e($x) . '">'; return $o; };
$gAc = static fn(string $x) => in_array($x, $grupSec, true) ? array_values(array_diff($grupSec, [$x])) : array_merge($grupSec, [$x]);
$v = static fn(string $f2) => '?v=' . (int)@filemtime(__DIR__ . '/assets/ui/' . $f2);

ky_ui_baslat('Ürün eşleme', 'urun', ['alt_aktif' => 'ikas-urun']);
?>
  <link rel="stylesheet" href="<?= $app('assets/ui/ikas-urunler.css') . $v('ikas-urunler.css') ?>">
  <header class="ust">
    <div>
      <h1>Ürün eşleme</h1>
      <p><b><?= (int)$say['yok'] ?> ürün eşlenmedi</b> · <?= (int)$say['var'] ?> eşlendi · <?= (int)$say['tum'] ?> ürün</p>
    </div>
    <span class="bosluk"></span>
    <a class="dg" href="<?= $app('folyo-turler.php') ?>">Folyo türleri</a>
    <form method="post" class="iku-cek"><?= csrf_field() ?><input type="hidden" name="eylem" value="cek"><button class="dg dg--ana" type="submit"<?= ikas_yapilandirildi() ? '' : ' disabled' ?>>Ürünleri çek</button></form>
  </header>

<?php if ($mesaj !== ''): ?><div class="iku-msj" role="status"><?= ky_e($mesaj) ?></div><?php endif; ?>
  <p class="iku-not">Her ürünü bir kez eşleyin: hangi parçalar yapılır, hangi folyo yazıları kesilir, kaç çikolata var. Sipariş gelince folyo işleri ve çikolata etiketi sayfası kendiliğinden oluşur. Son ürün çekimi: <?= !empty($son[0]) ? ky_e(date('d.m.Y H:i', strtotime($son[0]))) . ' (' . (int)($son[1] ?? 0) . ' ürün, ' . (($son[2] ?? '') === 'api' ? 'ürün listesinden' : 'siparişlerden') . ')' : 'henüz yok' ?>.</p>

  <div class="iku-arac">
    <nav class="iku-sekme" aria-label="Süzgeç">
<?php foreach (['eslenmedi' => ['Eşlenmedi', (int)$say['yok']], 'eslendi' => ['Eşlendi', (int)$say['var']], 'folyosuz' => ['Folyo eşlenmemiş', (int)$say['folyosuz']], 'tum' => ['Tümü', (int)$say['tum']]] as $k => $s): ?>
      <a href="<?= $link(['f' => $k, 's' => '']) ?>" class="<?= $f === $k ? 'on' : '' ?>"<?= $f === $k ? ' aria-current="true"' : '' ?>><?= ky_e($s[0]) ?> <b><?= $s[1] ?></b></a>
<?php endforeach; ?>
    </nav>
    <form method="get" class="iku-ara" role="search"><input type="hidden" name="f" value="<?= ky_e($f) ?>"><?php foreach ($grupSec as $x): ?><input type="hidden" name="g[]" value="<?= ky_e($x) ?>"><?php endforeach; ?><?= $katHid() ?><input type="search" name="q" value="<?= ky_e($q) ?>" placeholder="Ürün adı veya SKU ara" aria-label="Ürün ara"><button class="dg dg--yumusak" type="submit">Ara</button></form>
  </div>

<?php if ($katAd): ?>
  <div class="iku-kats" role="group" aria-label="ikas kategorileri">
<?php foreach ($katAd as $kid => $kad): if (empty($katSay[$kid]) && !in_array($kid, $katSec, true)) continue; ?>
    <a class="iku-gcip<?= in_array($kid, $katSec, true) ? ' on' : '' ?>" href="<?= $link(['k' => $kAc($kid), 's' => '']) ?>" aria-pressed="<?= in_array($kid, $katSec, true) ? 'true' : 'false' ?>"><?= ky_e($kad) ?> <b><?= (int)($katSay[$kid] ?? 0) ?></b></a>
<?php endforeach; ?>
<?php if ($katSec || $grupSec): ?>    <a class="iku-gcip iku-gcip--sade" href="<?= $link(['g' => [], 'k' => [], 's' => '']) ?>">Süzgeci temizle</a><?php endif; ?>
  </div>
<?php endif; ?>
  <details class="iku-diger"<?= $grupSec ? ' open' : '' ?>>
    <summary>Diğer süzgeçler (üründen çıkarılan gruplar)<?= $grupSec ? ' · ' . count($grupSec) . ' seçili' : '' ?></summary>
  <div class="iku-grup" role="group" aria-label="Ürün grupları">
<?php
$gSira = [];
foreach ($grupKural as $k) $gSira[] = 'g' . $k['id'];
array_unshift($gSira, 'tek'); // sanal grup ilk set grubuyla yan yana
usort($gSira, static fn($a, $b) => [['set' => 0, 'urun' => 1, 'adet' => 2][$grupTur[$a]] ?? 3, $a === 'tek' ? 1 : 0] <=> [['set' => 0, 'urun' => 1, 'adet' => 2][$grupTur[$b]] ?? 3, $b === 'tek' ? 1 : 0]);
$oncekiTur = null;
foreach ($gSira as $x):
  if (empty($grupSay[$x]) && !in_array($x, $grupSec, true)) continue;
  if ($oncekiTur !== null && $oncekiTur !== $grupTur[$x]): ?><span class="iku-ayrac" aria-hidden="true"></span><?php endif; $oncekiTur = $grupTur[$x]; ?>
    <a class="iku-gcip<?= in_array($x, $grupSec, true) ? ' on' : '' ?>" href="<?= $link(['g' => $gAc($x), 's' => '']) ?>" aria-pressed="<?= in_array($x, $grupSec, true) ? 'true' : 'false' ?>"><?= ky_e($grupAd[$x]) ?> <b><?= (int)($grupSay[$x] ?? 0) ?></b></a>
<?php endforeach; ?>
  </div>
  </details>

<?php if ($urunler): ?>
  <div class="iku-toplu" id="iku-toplu" data-tum="<?= ky_e(json_encode($tumIdler)) ?>" data-eslendi="<?= ky_e(json_encode((object)$eslendiMap)) ?>">
    <div class="iku-toplu-ust">
      <button type="button" class="dg dg--yumusak" data-sec="tum">Tümünü seç (<?= $toplam ?>)</button>
      <button type="button" class="dg dg--sade" data-sec="temizle">Seçimi temizle</button>
      <span class="iku-secsay" aria-live="polite"><b data-secsay>0</b> seçili</span>
      <button type="button" class="dg dg--ana" data-ac disabled>Seçilenlere uygula</button>
    </div>
    <form method="post" class="iku-form iku-toplu-form" data-toplu-form hidden>
      <?= csrf_field() ?><input type="hidden" name="eylem" value="toplu">
      <input type="hidden" name="f" value="<?= ky_e($f) ?>"><input type="hidden" name="q" value="<?= ky_e($q) ?>"><?= $katHid() ?><input type="hidden" name="s" value="<?= $sayfa > 1 ? $sayfa : '' ?>">
      <?php foreach ($grupSec as $x): ?><input type="hidden" name="g[]" value="<?= ky_e($x) ?>"><?php endforeach; ?>
      <div data-idler></div>
      <label class="iku-yok"><input type="checkbox" name="uretim_gerekmez" value="1" data-yok> Üretim gerekmez</label>
      <?= $tipSec(null, null, true) ?>
      <fieldset class="iku-alan" data-uretim>
        <legend>Parçalar</legend>
        <div class="iku-chipler">
<?php foreach (array_keys($parcaSecenek) as $p): ?>
          <label class="iku-chip"><input type="checkbox" name="parca[]" value="<?= ky_e($p) ?>"><span><?= ky_e($p) ?></span></label>
<?php endforeach; ?>
        </div>
        <input type="text" name="parca_yeni" maxlength="120" placeholder="Başka parça (virgülle)" aria-label="Başka parça">
        <p class="iku-ipucu">Hiç parça seçmezseniz her ürün için ürün adı kuralı çalışır.</p>
      </fieldset>
      <fieldset class="iku-alan" data-uretim>
        <legend>Folyo kalemleri</legend>
        <?= $folyoSec(null, []) ?>
<?php if ($yeniSablon): ?>
        <p class="iku-ipucu">Stüdyolardaki kalemi olmayan şablonlar (seçince kalem olarak eklenir):</p>
<?php endif; ?>
<?php foreach ($yeniSablon as $ys): $ysid = (int)$ys['id']; ?>
        <div class="iku-folyo iku-folyo--yeni">
          <label class="iku-chip"><input type="checkbox" name="folyo_sablon[<?= $ysid ?>]" value="1"><span><?= ky_e($ys['title']) ?> <small><?= ($ys['studyo'] ?? '') === 'tepsi' ? '· tepsi' : '· çiçek-çikolata' ?></small></span></label>
          <label class="iku-adet">Adet <input type="number" name="folyo_sablon_adet[<?= $ysid ?>]" min="1" max="20" value="1" inputmode="numeric"></label>
        </div>
<?php endforeach; ?>
      </fieldset>
      <fieldset class="iku-alan" data-uretim>
        <legend>Çikolata adedi</legend>
        <div class="iku-cik">
          <input type="number" name="cikolata" min="0" max="5000" inputmode="numeric" placeholder="örn. <?= $kap ?>" aria-label="Çikolata adedi" data-cik>
          <label class="iku-adet"><input type="checkbox" name="cik_oneri" value="1" data-cik-oneri> Adından öner (her ürüne kendi önerisi)</label>
        </div>
        <p class="iku-ipucu">“Adından öner” açıksa ad bir sayı önermiyorsa o ürüne çikolata adedi yazılmaz.</p>
      </fieldset>
      <label class="iku-yok"><input type="checkbox" name="atla_eslenmis" value="1" checked data-atla> Zaten eşlenmiş ürünleri atla</label>
      <div class="iku-eylem"><button class="dg dg--ana" type="submit">Uygula</button></div>
    </form>
  </div>
<?php endif; ?>

<?php if (!$urunler): ?><p class="bos-not"><?= $f === 'eslenmedi' && $q === '' ? 'Eşlenmemiş ürün kalmadı.' : 'Bu süzgeçte ürün yok.' ?></p><?php endif; ?>
  <div class="iku-izgara">
<?php foreach ($urunler as $u):
  $uid = (string)$u['id']; $eslendi = $u['esleme_tarihi'] !== null; $ozet = [];
  $mevcut = json_decode((string)$u['parcalar'], true); $mevcut = is_array($mevcut) ? $mevcut : [];
  $oneriParca = ikas_parca_cikar($pdo, (string)$u['ad']);
  $cikOneri = ikas_cikolata_oneri((string)$u['ad']);
  if ($eslendi) {
    if ((int)$u['uretim_gerekmez']) $ozet[] = 'Üretim gerekmez';
    else {
      if (isset(KY_URUN_TURLERI[(string)$u['urun_turu']])) $ozet[] = KY_URUN_TURLERI[(string)$u['urun_turu']];
      $ozet[] = $mevcut ? implode(' + ', $mevcut) : 'Parça: ürün adı kuralı';
      foreach ($turler as $t) if (isset($folyoMap[$uid][(int)$t['id']])) $ozet[] = $t['ad'] . ((int)$folyoMap[$uid][(int)$t['id']] > 1 ? ' ×' . (int)$folyoMap[$uid][(int)$t['id']] : '');
      if ($u['cikolata_adedi'] !== null) $ozet[] = (int)$u['cikolata_adedi'] . ' çikolata';
    }
  }
  $parcaListe = array_keys($parcaSecenek); foreach ($mevcut as $p) if (!in_array($p, $parcaListe, true)) $parcaListe[] = $p;
  $tipKayit = isset(KY_URUN_TURLERI[(string)$u['urun_turu']]) ? (string)$u['urun_turu'] : null;
  $tipTahmin = ky_urun_turu($pdo, $uid, (string)$u['ad']); // kayitli yoksa siparis alanlari / ad
  if ($tipTahmin === 'tepsi' && $oneriParca) $oneriParca = ky_parca_tur_suz($oneriParca, 'tepsi');
  $oneri = (int)$u['uretim_gerekmez'] ? null : ky_urun_oneri($pdo, $uid, (string)$u['ad'], $turler); // siparis alanlarindan oneri (kaydetmez)
  $turAd = []; foreach ($turler as $t) $turAd[(int)$t['id']] = (string)$t['ad'];
?>
    <article class="iku-kart<?= $eslendi ? ' iku-kart--tamam' : '' ?>" id="u-<?= ky_e($uid) ?>">
      <div class="iku-ust">
        <label class="iku-sec"><input type="checkbox" value="<?= ky_e($uid) ?>" data-sec-kart aria-label="Seç: <?= ky_e($u['ad']) ?>"><span aria-hidden="true"></span></label>
        <div class="iku-gorsel"><?php if ($u['gorsel_url']): ?><img src="<?= ky_e($u['gorsel_url']) ?>" alt="" loading="lazy" width="120" height="120" referrerpolicy="no-referrer"><?php else: ?><span aria-hidden="true"><?= ky_e(mb_strtoupper(mb_substr((string)$u['ad'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span><?php endif; ?></div>
        <div class="iku-bilgi">
          <h2><?= ky_e($u['ad']) ?></h2>
          <small><?= ky_e($u['sku'] ?: 'SKU yok') ?> · <?= (int)$u['siparis_adet'] ?> sipariş satırı</small>
          <small class="iku-kategori"><?= ky_e(implode(', ', array_map(static fn($x) => $katAd[$x], $urunKat[$uid]))) ?></small>
          <span class="cip <?= $eslendi ? 'cip--tamam' : 'cip--bugun' ?>"><?= $eslendi ? 'Eşlendi' : 'Eşlenmedi' ?></span>
<?php if ($ozet): ?><p class="iku-ozet"><?= ky_e(implode(' · ', $ozet)) ?></p><?php endif; ?>
        </div>
      </div>
      <details class="iku-detay"<?= !$eslendi && count($urunler) <= 3 ? ' open' : '' ?>>
        <summary><?= $eslendi ? 'Düzenle' : 'Eşle' ?></summary>
        <form method="post" class="iku-form">
          <?= csrf_field() ?><input type="hidden" name="eylem" value="kaydet"><input type="hidden" name="id" value="<?= ky_e($uid) ?>">
          <input type="hidden" name="f" value="<?= ky_e($f) ?>"><input type="hidden" name="q" value="<?= ky_e($q) ?>"><input type="hidden" name="s" value="<?= $sayfa > 1 ? $sayfa : '' ?>"><?= $katHid() ?><?php foreach ($grupSec as $x): ?><input type="hidden" name="g[]" value="<?= ky_e($x) ?>"><?php endforeach; ?>
          <label class="iku-yok"><input type="checkbox" name="uretim_gerekmez" value="1"<?= (int)$u['uretim_gerekmez'] ? ' checked' : '' ?> data-yok> Üretim gerekmez (kart, kargo hizmeti vb.)</label>
<?php if ($oneri): $oneriF = []; foreach ($oneri['folyolar'] as $ft => $fa) if (isset($turAd[$ft])) $oneriF[] = $turAd[$ft] . ($fa > 1 ? ' ×' . $fa : ''); ?>
          <div class="iku-oneri" data-oneri-veri="<?= ky_e(json_encode(['tur' => $oneri['tur'], 'parcalar' => $oneri['parcalar'], 'folyolar' => (object)$oneri['folyolar']], JSON_UNESCAPED_UNICODE)) ?>">
            <p><b>Öneri</b> <small><?= ky_e($oneri['satir'] ? $oneri['satir'] . ' sipariş satırının ikas alanlarından + ürün adı' : 'ürün adından') ?></small></p>
            <p><?= ky_e(implode(' · ', array_filter(['Tip: ' . ($oneri['tur'] ? KY_URUN_TURLERI[$oneri['tur']] : 'emin değil'), $oneri['parcalar'] ? 'Parça: ' . implode(' + ', $oneri['parcalar']) : '', $oneriF ? 'Folyo: ' . implode(', ', $oneriF) : 'Folyo yok']))) ?></p>
<?php foreach (array_slice($oneri['neden'], $oneri['satir'] ? 1 : 0) as $nd): ?>            <p class="iku-ipucu"><?= ky_e($nd) ?></p>
<?php endforeach; ?>
            <button type="button" class="dg dg--yumusak dg--kucuk" data-oneri-doldur>Öneriyi forma doldur</button> <small class="iku-ipucu">Kaydetmeden uygulanmaz.</small>
          </div>
<?php endif; ?>
          <?= $tipSec($tipKayit, $tipKayit ? ky_urun_turu_addan((string)$u['ad']) : $tipTahmin) ?>
          <fieldset class="iku-alan" data-uretim>
            <legend>Parçalar</legend>
            <div class="iku-chipler">
<?php foreach ($parcaListe as $p): ?>
              <label class="iku-chip"><input type="checkbox" name="parca[]" value="<?= ky_e($p) ?>"<?= in_array($p, $mevcut, true) ? ' checked' : '' ?>><span><?= ky_e($p) ?></span></label>
<?php endforeach; ?>
            </div>
            <input type="text" name="parca_yeni" maxlength="120" placeholder="Başka parça (virgülle)" aria-label="Başka parça">
            <p class="iku-ipucu"><?= $oneriParca ? 'Boş bırakırsanız ürün adı kuralı çalışır: <b>' . ky_e(implode(' + ', $oneriParca)) . '</b>' : 'Boş bırakırsanız ürün adı kuralı çalışır; bu ad için kural tutmuyor (ürün “eşleşmedi” kalır).' ?></p>
          </fieldset>
          <fieldset class="iku-alan" data-uretim>
            <legend>Folyo kalemleri</legend>
            <?= $folyoSec($tipTahmin, $folyoMap[$uid] ?? []) ?>
<?php if ($yeniSablon): ?>
            <p class="iku-ipucu">Stüdyolardaki kalemi olmayan şablonlar (seçince kalem olarak eklenir):</p>
<?php endif; ?>
<?php foreach ($yeniSablon as $ys): $ysid = (int)$ys['id']; ?>
            <div class="iku-folyo iku-folyo--yeni">
              <label class="iku-chip"><input type="checkbox" name="folyo_sablon[<?= $ysid ?>]" value="1"><span><?= ky_e($ys['title']) ?> <small><?= ($ys['studyo'] ?? '') === 'tepsi' ? '· tepsi' : '· çiçek-çikolata' ?></small></span></label>
              <label class="iku-adet">Adet <input type="number" name="folyo_sablon_adet[<?= $ysid ?>]" min="1" max="20" value="1" inputmode="numeric"></label>
            </div>
<?php endforeach; ?>
            <p class="iku-ipucu">Varsayılan yazı: çift adı + söz tarihi, renk siparişin konsept rengi. Sipariş ekranından tarihsiz ya da farklı yazı seçilir.</p>
          </fieldset>
          <fieldset class="iku-alan" data-uretim>
            <legend>Çikolata adedi</legend>
            <div class="iku-cik">
              <input type="number" name="cikolata" min="0" max="5000" inputmode="numeric" value="<?= $u['cikolata_adedi'] !== null ? (int)$u['cikolata_adedi'] : '' ?>" placeholder="örn. <?= $kap ?>" aria-label="Çikolata adedi">
<?php if ($cikOneri !== null): ?><button type="button" class="dg dg--sade dg--kucuk" data-oneri="<?= (int)$cikOneri ?>">Öneri: <?= (int)$cikOneri ?></button><?php endif; ?>
            </div>
            <p class="iku-ipucu">Etiket sayfası = (bu adet × satır adedi + “Ekstra Çikolata” seçeneği) ÷ <?= $kap ?>, yukarı yuvarlanır. Çikolata yoksa boş bırakın.</p>
          </fieldset>
          <div class="iku-eylem">
            <button class="dg dg--ana" type="submit">Kaydet</button>
<?php if ($eslendi): ?><button class="dg dg--sade" type="submit" name="eylem" value="kaldir" formnovalidate onclick="return confirm('Bu ürünün eşlemesi kaldırılsın mı?')">Eşlemeyi kaldır</button><?php endif; ?>
          </div>
        </form>
      </details>
    </article>
<?php endforeach; ?>
  </div>

<?php if ($sayfaSay > 1): ?>
  <nav class="iku-sayfa" aria-label="Sayfalar">
<?php if ($sayfa > 1): ?><a class="dg dg--yumusak" href="<?= $link(['s' => $sayfa - 1 > 1 ? $sayfa - 1 : '']) ?>">Önceki</a><?php endif; ?>
    <span><?= $sayfa ?> / <?= $sayfaSay ?></span>
<?php if ($sayfa < $sayfaSay): ?><a class="dg dg--yumusak" href="<?= $link(['s' => $sayfa + 1]) ?>">Sonraki</a><?php endif; ?>
  </nav>
<?php endif; ?>
  <script>
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-oneri]'); if (!b) return;
    b.closest('.iku-cik').querySelector('input[type=number]').value = b.dataset.oneri;
  });
  // Esleme onerisi: formu doldurur (tip, parcalar, folyolar); kaydetmez
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-oneri-doldur]'); if (!b) return;
    var kutu = b.closest('[data-oneri-veri]'), o = JSON.parse(kutu.dataset.oneriVeri), form = b.closest('form');
    var tip = form.querySelector('select[name=urun_turu]'); if (tip && o.tur) tip.value = o.tur;
    form.querySelectorAll('input[name="parca[]"]').forEach(function (c) { c.checked = o.parcalar.indexOf(c.value) >= 0; });
    var bulunmayan = o.parcalar.filter(function (p) { return !form.querySelector('input[name="parca[]"][value="' + CSS.escape(p) + '"]'); });
    var yeni = form.querySelector('input[name=parca_yeni]'); if (yeni) yeni.value = bulunmayan.join(', ');
    form.querySelectorAll('input[name^="folyo["]').forEach(function (c) {
      var id = c.name.slice(6, -1), on = Object.prototype.hasOwnProperty.call(o.folyolar, id); c.checked = on;
      var a = form.querySelector('input[name="folyo_adet[' + id + ']"]'); if (a && on) a.value = o.folyolar[id];
      if (on) { var d = c.closest('details'); if (d) d.open = true; }
    });
    b.textContent = 'Forma dolduruldu: kontrol edip Kaydet';
  });
  document.addEventListener('change', function (e) {
    var y = e.target.closest('[data-yok]'); if (!y) return;
    y.closest('form').querySelectorAll('[data-uretim]').forEach(function (f) { f.disabled = y.checked; });
  });
  document.querySelectorAll('[data-yok]').forEach(function (y) { y.dispatchEvent(new Event('change', { bubbles: true })); });
  (function () {
    var kap = document.getElementById('iku-toplu'); if (!kap) return;
    var tum = JSON.parse(kap.dataset.tum), esl = JSON.parse(kap.dataset.eslendi), sel = new Set();
    var form = kap.querySelector('[data-toplu-form]'), say = kap.querySelector('[data-secsay]'), ac = kap.querySelector('[data-ac]');
    function guncelle() {
      say.textContent = sel.size; ac.disabled = sel.size === 0;
      document.querySelectorAll('[data-sec-kart]').forEach(function (c) { c.checked = sel.has(c.value); });
      if (sel.size === 0) form.hidden = true;
    }
    kap.addEventListener('click', function (e) {
      var b = e.target.closest('[data-sec]'); if (b) { if (b.dataset.sec === 'tum') tum.forEach(function (i) { sel.add(i); }); else sel.clear(); guncelle(); return; }
      if (e.target.closest('[data-ac]')) { form.hidden = !form.hidden; if (!form.hidden) form.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); }
    });
    document.addEventListener('change', function (e) {
      var c = e.target.closest('[data-sec-kart]'); if (!c) return;
      if (c.checked) sel.add(c.value); else sel.delete(c.value); guncelle();
    });
    form.addEventListener('submit', function (e) {
      var atla = form.querySelector('[data-atla]').checked, ids = Array.from(sel), var_ = ids.filter(function (i) { return esl[i]; }).length;
      var yazilacak = atla ? ids.length - var_ : ids.length;
      if (yazilacak === 0) { e.preventDefault(); alert('Seçilenlerin hepsi zaten eşlenmiş; atlanacak.'); return; }
      if (!confirm(yazilacak + ' ürüne uygulanacak; ' + (atla ? var_ + ' eşlenmiş ürün atlanacak.' : 'zaten eşlenmiş ' + var_ + ' ürünün eşlemesi değişecek.'))) { e.preventDefault(); return; }
      var h = form.querySelector('[data-idler]'); h.innerHTML = '';
      ids.forEach(function (i) { var x = document.createElement('input'); x.type = 'hidden'; x.name = 'ids[]'; x.value = i; h.appendChild(x); });
    });
    form.querySelector('[data-cik-oneri]').addEventListener('change', function () { form.querySelector('[data-cik]').disabled = this.checked; });
    guncelle();
  })();
  </script>
<?php ky_ui_bitir('urun'); ?>
