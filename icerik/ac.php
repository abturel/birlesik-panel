<?php
// Moduller kabuk icinde (iframe) acilir; modul dosyalarina dokunulmaz. Yalniz admin.
// Hedefler sabit listeden gelir (ky_hedefler); kullanicidan yol alinmaz.
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/ui.php';

$hedefler = ky_hedefler();
$m = (string)($_GET['m'] ?? '');
if (!isset($hedefler[$m]) || !is_file(__DIR__ . '/' . strtok($hedefler[$m][1], '?'))) {
  http_response_code(404);
  header('Content-Type: text/plain; charset=utf-8');
  echo 'Modül bulunamadı.';
  exit;
}

// Anasayfadan etiket listesi: sunucu oturumunda tek seferlik tutulur (tarayici belleginde degil).
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  // Etiket bekleyenler: "geri al" (etiket_basildi isaretini kaldirir) -> ana sayfaya don
  if ($m === 'etiket' && csrf_valid() && ($_POST['eylem'] ?? '') === 'geri_al') {
    ky_etiket_isaretle(array_filter(explode(',', (string)($_POST['ids'] ?? '')), 'ctype_digit'), false, (string)($_SESSION['kadi'] ?? ''));
    header('Location: ' . ky_app_url('etiket-uretim.php'), true, 303);
    exit;
  }
  if ($m === 'etiket' && csrf_valid() && is_string($_POST['liste'] ?? null)) {
    $l = preg_replace('/[^\P{C}\n]+/u', '', str_replace(["\r\n", "\r"], "\n", $_POST['liste']));
    $l = trim(mb_substr((string)$l, 0, 20000));
    if ($l !== '') {
      $_SESSION['etiket_prefill'] = $l;
      // Ana sayfadan gonderilen siparisler: etiket_basildi isareti
      if (is_string($_POST['ids'] ?? null)) ky_etiket_isaretle(array_filter(explode(',', $_POST['ids']), 'ctype_digit'), true, (string)($_SESSION['kadi'] ?? ''));
    }
  }
  header('Location: ' . ky_app_url('ac.php?m=' . rawurlencode($m)), true, 303);
  exit;
}

$menuId = [
  'siparisler' => 'siparisler', 'personel' => 'personel', 'kargo' => 'kargo',
  'malzeme' => 'personel', 'emanet' => 'personel', 'duyurular' => 'personel', 'ses' => 'personel', 'atolye-odemeler' => 'odeme',
  'etiket' => 'etiket', 'folyo-kesim' => 'etiket', 'folyo-tepsi' => 'etiket', 'etiket-studyo' => 'etiket', 'uretim-otomasyonu' => 'etiket',
  'odeme-takvimi' => 'odeme',
  'ikas' => 'urun', 'trendyol' => 'urun', 'trendyol-duzenleyici' => 'urun', 'pinterest' => 'urun', 'blog' => 'urun',
  'urun-asistani' => 'urun', 'meta' => 'urun', 'pazaryeri' => 'urun',
][$m] ?? 'ayar';

// Klasik modullerin yeni tasarimli sayfalari (16.12.2026): eski ac.php adresleri (ana sayfa, yer imleri) yeni sayfaya gider.
// Etiket araci POST'u (ustte, oturuma on doldurma) aynen calisir; ardindan gelen GET buraya duser.
$yeniSayfa = ['kargo' => 'kargo.php', 'odeme-takvimi' => 'odeme-takvimi.php', 'atolye-odemeler' => 'taksitler.php', 'malzeme' => 'malzeme.php',
  'emanet' => 'emanetler.php', 'duyurular' => 'duyurular.php', 'etiket' => 'etiket-araci.php'][$m] ?? null;
if ($m === 'siparisler' && empty($_GET['bildirim'])) { // bildirim panosu henuz yalniz eski ekranda
  $sk = (string)($_GET['sekme'] ?? '');
  $yeniSayfa = ['arsiv' => 'gonderilenler.php', 'rapor' => 'raporlar.php', 'gecmis' => 'gecmis.php', 'malzeme' => 'malzeme.php', 'emanet' => 'emanetler.php'][$sk]
    ?? (empty($_GET['yeni']) && empty($_GET['duzenle']) ? 'siparisler.php' . (trim((string)($_GET['ara'] ?? '')) !== '' ? '?ara=' . rawurlencode(mb_substr(trim((string)$_GET['ara']), 0, 60)) : '') : null);
}
if ($yeniSayfa !== null) { header('Location: ' . ky_app_url($yeniSayfa), true, 302); exit; }

// Yeni sipariş ve düzenleme artık yeni ekranda (klasik görünüme gitmez)
if ($m === 'siparisler' && !empty($_GET['yeni'])) { header('Location: ' . ky_app_url('siparis-yeni.php')); exit; }
if ($m === 'siparisler' && (int)($_GET['duzenle'] ?? 0) > 0) { header('Location: ' . ky_app_url('siparis-yeni.php?id=' . (int)$_GET['duzenle'])); exit; }
$ara = mb_substr(trim((string)($_GET['ara'] ?? '')), 0, 60);
$sekme = preg_match('/^[a-z_]{1,30}$/', (string)($_GET['sekme'] ?? '')) ? (string)$_GET['sekme'] : '';
if ($m === 'personel' && $sekme === '') $sekme = 'kullanicilar';
if (in_array($m, ['malzeme', 'emanet'], true) && $sekme === '') $sekme = $m; // klasik gorunumun ilgili sekmesi
$kanca = ['ara' => $ara, 'yeni' => !empty($_GET['yeni']) && $m === 'siparisler', 'bildirim' => !empty($_GET['bildirim']) && $m === 'siparisler', 'sekme' => $sekme,
          'duzenle' => $m === 'siparisler' ? max(0, (int)($_GET['duzenle'] ?? 0)) : 0];
$kancaJson = json_encode($kanca, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
$src = ky_app_url($hedefler[$m][1]);
// Siparisler listesinden secili siparislerin folyosu: ?m=folyo-kesim&sip=1,2,3 (yalniz rakam ve virgul)
if (($m === 'folyo-kesim' || $m === 'folyo-tepsi') && preg_match('/^\d{1,9}(,\d{1,9}){0,199}$/', (string)($_GET['sip'] ?? ''))) $src .= (str_contains($src, '?') ? '&' : '?') . 'sip=' . $_GET['sip'];

$altAktif = $m === 'siparisler' ? (['arsiv' => 'gonderilenler', 'rapor' => 'rapor', 'gecmis' => 'gecmis'][$sekme] ?? 'siparisler') : $m;
ky_ui_baslat($hedefler[$m][0], $menuId, ['cerceve' => true, 'alt_aktif' => $altAktif]);
?>
  <div class="cerceve-ust">
    <b><?= ky_e($hedefler[$m][0]) ?></b><span class="bosluk"></span>
    <a href="<?= ky_e($src) ?>" target="_blank" rel="noopener">Yeni sekmede aç<?= ky_ui_ikon('ok', 'i-sm') ?></a>
  </div>
  <iframe class="cerceve" id="cerceve" src="<?= ky_e($src) ?>" title="<?= ky_e($hedefler[$m][0]) ?>"></iframe>
<script>
(function () {
  var k = <?= $kancaJson ?>, f = document.getElementById('cerceve');
  if (!k.ara && !k.yeni && !k.bildirim && !k.sekme && !k.duzenle) return;
  var yapildi = {};
  f.addEventListener('load', function () {
    var n = 0, t = setInterval(function () {
      n++;
      try {
        var w = f.contentWindow, d = f.contentDocument;
        if (!w || !d || !d.body) return;
        if (k.sekme && !yapildi.sekme) { var b = d.querySelector('.tab[data-tab="' + k.sekme + '"]'); if (b) { b.click(); yapildi.sekme = 1; } }
        if (k.yeni && !yapildi.yeni && typeof w.sipModalAc === 'function') { w.sipModalAc(); yapildi.yeni = 1; }
        if (k.duzenle && !yapildi.duzenle && typeof w.sipDuzenle === 'function' && w.eval("typeof siparisler!=='undefined' && siparisler.some(function(x){return x.id==" + k.duzenle + "})")) { w.sipDuzenle(k.duzenle); yapildi.duzenle = 1; }
        if (k.bildirim && !yapildi.bildirim && typeof w.kyBildirimPanoToggle === 'function') { w.kyBildirimPanoToggle(true); yapildi.bildirim = 1; }
        var s = d.getElementById('ky-live-search');
        if (k.ara && !yapildi.ara && s && w.eval("typeof tumAktifSiparisler!=='undefined' && tumAktifSiparisler.length>0")) {
          s.value = k.ara; s.dispatchEvent(new Event('input', { bubbles: true })); s.dispatchEvent(new Event('keyup', { bubbles: true })); yapildi.ara = 1;
        }
      } catch (e) { clearInterval(t); return; }
      var bitti = (!k.sekme || yapildi.sekme) && (!k.yeni || yapildi.yeni) && (!k.bildirim || yapildi.bildirim) && (!k.ara || yapildi.ara) && (!k.duzenle || yapildi.duzenle);
      if (bitti || n > 40) clearInterval(t);
    }, 250);
  });
})();
</script>
<?php ky_ui_bitir($menuId);
