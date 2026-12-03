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

/** Bu urunun daha once cekilmis siparislerini kayitli ham veriden yeniden isler (ikas'a istek yok). @return int islenen siparis */
function iku_siparislere_uygula(PDO $pdo, string $urunId): int {
  $st = $pdo->prepare('SELECT DISTINCT ikas_order_id FROM ikas_siparis_satir WHERE urun_id = ? AND iptal = 0');
  $st->execute([$urunId]);
  $ids = $st->fetchAll(PDO::FETCH_COLUMN);
  if (!$ids) return 0;
  $st = $pdo->prepare('SELECT json FROM ikas_siparis_ham WHERE ikas_order_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
  $st->execute(array_values($ids));
  $liste = [];
  foreach ($st->fetchAll() as $r) { $j = json_decode((string)$r['json'], true); if (is_array($j)) $liste[] = $j; }
  if ($liste) ikas_esitle($pdo, $liste);
  return count($liste);
}

$donus = static function (string $m) use ($pdo): never {
  $_SESSION['iku_mesaj'] = $m;
  $q = array_filter(['f' => (string)($_POST['f'] ?? ''), 'q' => (string)($_POST['q'] ?? ''), 's' => (string)($_POST['s'] ?? '')], 'strlen');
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
      $pdo->prepare('DELETE FROM ikas_urun_folyo WHERE urun_id = ?')->execute([$id]);
      if ($e === 'kaldir') {
        $pdo->prepare('UPDATE ikas_urun SET parcalar = NULL, uretim_gerekmez = 0, cikolata_adedi = NULL, esleme_tarihi = NULL WHERE id = ?')->execute([$id]);
      } else {
        $yok = !empty($_POST['uretim_gerekmez']);
        $parca = [];
        foreach (array_merge((array)($_POST['parca'] ?? []), ikas_liste_ayir((string)($_POST['parca_yeni'] ?? ''))) as $p) { $p = trim(mb_substr((string)$p, 0, 60)); if ($p !== '' && !in_array($p, $parca, true)) $parca[] = $p; }
        $parca = array_slice($parca, 0, 15);
        $cik = trim((string)($_POST['cikolata'] ?? '')) === '' ? null : max(0, min(5000, (int)$_POST['cikolata']));
        $pdo->prepare('UPDATE ikas_urun SET parcalar = ?, uretim_gerekmez = ?, cikolata_adedi = ?, esleme_tarihi = NOW() WHERE id = ?')
            ->execute([$yok || !$parca ? null : json_encode($parca, JSON_UNESCAPED_UNICODE), $yok ? 1 : 0, $yok ? null : $cik, $id]);
        if (!$yok) {
          $tur = $pdo->prepare('SELECT 1 FROM folyo_tur WHERE id = ?'); $ins = $pdo->prepare('INSERT INTO ikas_urun_folyo (urun_id, tur_id, adet) VALUES (?,?,?)');
          foreach ((array)($_POST['folyo'] ?? []) as $tid => $_) {
            $tid = (int)$tid; $tur->execute([$tid]); if (!$tur->fetchColumn()) continue;
            $ins->execute([$id, $tid, max(1, min(20, (int)($_POST['folyo_adet'][$tid] ?? 1)))]);
          }
        }
      }
      $pdo->commit();
      $n = iku_siparislere_uygula($pdo, $id);
      $m = ($e === 'kaldir' ? 'Eşleme kaldırıldı.' : 'Eşleme kaydedildi.') . ($n ? ' ' . $n . ' mevcut sipariş yeniden uygulandı.' : '');
    }
  } catch (Throwable $x) { if ($pdo->inTransaction()) $pdo->rollBack(); $m = 'Hata: ' . $x->getMessage(); }
  $donus($m);
}

/* ---------- Liste ---------- */
$f = in_array($_GET['f'] ?? '', ['eslenmedi', 'eslendi', 'tum'], true) ? $_GET['f'] : 'eslenmedi';
$q = trim(mb_substr((string)($_GET['q'] ?? ''), 0, 80));
$sayfa = max(1, (int)($_GET['s'] ?? 1));
$say = $pdo->query('SELECT SUM(esleme_tarihi IS NULL) yok, SUM(esleme_tarihi IS NOT NULL) var, COUNT(*) tum FROM ikas_urun WHERE aktif = 1')->fetch();
$kos = ['aktif = 1']; $par = [];
if ($f === 'eslenmedi') $kos[] = 'esleme_tarihi IS NULL'; elseif ($f === 'eslendi') $kos[] = 'esleme_tarihi IS NOT NULL';
if ($q !== '') { $kos[] = '(ad LIKE ? OR sku LIKE ?)'; $par[] = '%' . addcslashes($q, '%_\\') . '%'; $par[] = '%' . addcslashes($q, '%_\\') . '%'; }
$st = $pdo->prepare('SELECT COUNT(*) FROM ikas_urun WHERE ' . implode(' AND ', $kos)); $st->execute($par); $toplam = (int)$st->fetchColumn();
$sayfaSay = max(1, (int)ceil($toplam / IKU_SAYFA)); $sayfa = min($sayfa, $sayfaSay);
$st = $pdo->prepare('SELECT u.*, (SELECT COUNT(*) FROM ikas_siparis_satir x WHERE x.urun_id = u.id) siparis_adet FROM ikas_urun u WHERE ' . implode(' AND ', $kos) . ' ORDER BY siparis_adet DESC, ad LIMIT ' . IKU_SAYFA . ' OFFSET ' . (($sayfa - 1) * IKU_SAYFA));
$st->execute($par); $urunler = $st->fetchAll();
$turler = folyo_turler($pdo);
$folyoMap = [];
foreach ($pdo->query('SELECT urun_id, tur_id, adet FROM ikas_urun_folyo')->fetchAll() as $r) $folyoMap[$r['urun_id']][(int)$r['tur_id']] = (int)$r['adet'];
$parcaSecenek = [];
foreach (ikas_parca_kurallari($pdo) as $k) foreach (ikas_liste_ayir((string)$k['parcalar']) as $p) $parcaSecenek[$p] = true;
foreach (['Buket', 'Çikolata', 'Tepsi', 'Kurdele', 'Ambalaj'] as $p) $parcaSecenek[$p] = true;
$son = explode('|', (string)ikas_ayar('urun_son_cekim', ''));
$kap = ikas_etiket_kapasite();
$app = static fn(string $p) => ky_e(ky_app_url($p));
$link = static fn(array $o) => ky_e(ky_app_url('ikas-urunler.php') . '?' . http_build_query(array_filter(array_merge(['f' => $f, 'q' => $q, 's' => $sayfa > 1 ? $sayfa : ''], $o), 'strlen')));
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
<?php foreach (['eslenmedi' => ['Eşlenmedi', (int)$say['yok']], 'eslendi' => ['Eşlendi', (int)$say['var']], 'tum' => ['Tümü', (int)$say['tum']]] as $k => $s): ?>
      <a href="<?= $link(['f' => $k, 's' => '']) ?>" class="<?= $f === $k ? 'on' : '' ?>"<?= $f === $k ? ' aria-current="true"' : '' ?>><?= ky_e($s[0]) ?> <b><?= $s[1] ?></b></a>
<?php endforeach; ?>
    </nav>
    <form method="get" class="iku-ara" role="search"><input type="hidden" name="f" value="<?= ky_e($f) ?>"><input type="search" name="q" value="<?= ky_e($q) ?>" placeholder="Ürün adı veya SKU ara" aria-label="Ürün ara"><button class="dg dg--yumusak" type="submit">Ara</button></form>
  </div>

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
      $ozet[] = $mevcut ? implode(' + ', $mevcut) : 'Parça: ürün adı kuralı';
      foreach ($turler as $t) if (isset($folyoMap[$uid][(int)$t['id']])) $ozet[] = $t['ad'] . ((int)$folyoMap[$uid][(int)$t['id']] > 1 ? ' ×' . (int)$folyoMap[$uid][(int)$t['id']] : '');
      if ($u['cikolata_adedi'] !== null) $ozet[] = (int)$u['cikolata_adedi'] . ' çikolata';
    }
  }
  $parcaListe = array_keys($parcaSecenek); foreach ($mevcut as $p) if (!in_array($p, $parcaListe, true)) $parcaListe[] = $p;
?>
    <article class="iku-kart<?= $eslendi ? ' iku-kart--tamam' : '' ?>" id="u-<?= ky_e($uid) ?>">
      <div class="iku-ust">
        <div class="iku-gorsel"><?php if ($u['gorsel_url']): ?><img src="<?= ky_e($u['gorsel_url']) ?>" alt="" loading="lazy" width="120" height="120" referrerpolicy="no-referrer"><?php else: ?><span aria-hidden="true"><?= ky_e(mb_strtoupper(mb_substr((string)$u['ad'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span><?php endif; ?></div>
        <div class="iku-bilgi">
          <h2><?= ky_e($u['ad']) ?></h2>
          <small><?= ky_e($u['sku'] ?: 'SKU yok') ?> · <?= (int)$u['siparis_adet'] ?> sipariş satırı</small>
          <span class="cip <?= $eslendi ? 'cip--tamam' : 'cip--bugun' ?>"><?= $eslendi ? 'Eşlendi' : 'Eşlenmedi' ?></span>
<?php if ($ozet): ?><p class="iku-ozet"><?= ky_e(implode(' · ', $ozet)) ?></p><?php endif; ?>
        </div>
      </div>
      <details class="iku-detay"<?= !$eslendi && count($urunler) <= 3 ? ' open' : '' ?>>
        <summary><?= $eslendi ? 'Düzenle' : 'Eşle' ?></summary>
        <form method="post" class="iku-form">
          <?= csrf_field() ?><input type="hidden" name="eylem" value="kaydet"><input type="hidden" name="id" value="<?= ky_e($uid) ?>">
          <input type="hidden" name="f" value="<?= ky_e($f) ?>"><input type="hidden" name="q" value="<?= ky_e($q) ?>"><input type="hidden" name="s" value="<?= $sayfa > 1 ? $sayfa : '' ?>">
          <label class="iku-yok"><input type="checkbox" name="uretim_gerekmez" value="1"<?= (int)$u['uretim_gerekmez'] ? ' checked' : '' ?> data-yok> Üretim gerekmez (kart, kargo hizmeti vb.)</label>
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
<?php foreach ($turler as $t): $tid = (int)$t['id']; $secili = isset($folyoMap[$uid][$tid]); ?>
            <div class="iku-folyo">
              <label class="iku-chip"><input type="checkbox" name="folyo[<?= $tid ?>]" value="1"<?= $secili ? ' checked' : '' ?>><span><?= ky_e($t['ad']) ?></span></label>
              <label class="iku-adet">Adet <input type="number" name="folyo_adet[<?= $tid ?>]" min="1" max="20" value="<?= $secili ? (int)$folyoMap[$uid][$tid] : 1 ?>" inputmode="numeric"></label>
<?php if (!$t['sablon_id']): ?><small class="iku-uyari">Şablon seçilmemiş</small><?php endif; ?>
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
  document.addEventListener('change', function (e) {
    var y = e.target.closest('[data-yok]'); if (!y) return;
    y.closest('form').querySelectorAll('[data-uretim]').forEach(function (f) { f.disabled = y.checked; });
  });
  document.querySelectorAll('[data-yok]').forEach(function (y) { y.dispatchEvent(new Event('change', { bubbles: true })); });
  </script>
<?php ky_ui_bitir('urun'); ?>
