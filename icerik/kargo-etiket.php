<?php
/**
 * Yurtici kargo etiketi, 10x10 cm termal (Xprinter). ?ids=gonderi id listesi; ?yazdir=1 acilinca yazdirma penceresi + basim sayaci.
 * Parca sayisi kadar etiket (ayni barkod, "Parça 1/2"). Yalniz yonetici (alici adresi/telefonu icerir).
 */
require __DIR__ . '/app/auth.php';
require_login();
require __DIR__ . '/app/kargo.php';
require __DIR__ . '/app/ui.php';
if (!ky_is_admin()) { http_response_code(403); exit('Yalnız yönetici.'); }
header('Cache-Control: no-store');
$pdo = db();
$ids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)($_GET['ids'] ?? ''))), static fn($x) => $x > 0)));
$satir = [];
if ($ids && count($ids) <= 200 && kg_tablo_var($pdo)) {
  $q = $pdo->prepare("SELECT * FROM kargo_gonderi WHERE id IN (" . implode(',', array_fill(0, count($ids), '?')) . ") AND durum IN ('aktif','arsiv')");
  $q->execute($ids);
  $hepsi = []; foreach ($q as $r) $hepsi[(int)$r['id']] = $r;
  foreach ($ids as $i) if (isset($hepsi[$i])) $satir[] = $hepsi[$i];
}
$g = kg_gonderici();
$yazdir = !empty($_GET['yazdir']);
?><!doctype html>
<html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kargo etiketi (<?= count($satir) ?>)</title>
<style>
  @page { size: 100mm 100mm; margin: 0; }
  * { box-sizing: border-box; }
  html, body { margin: 0; padding: 0; background: #e5e7eb; color: #000; font-family: Arial, "Helvetica Neue", Helvetica, sans-serif; }
  .ust { position: sticky; top: 0; display: flex; gap: 10px; align-items: center; flex-wrap: wrap; padding: 10px 14px; background: #fff; border-bottom: 1px solid #d1d5db; font-size: 14px; }
  .ust button { font: inherit; padding: 8px 16px; border-radius: 999px; border: 1px solid #1e3a8a; background: #1e3a8a; color: #fff; cursor: pointer; }
  .ust small { color: #4b5563; }
  .sayfalar { display: flex; flex-wrap: wrap; gap: 12px; padding: 14px; justify-content: center; }
  .et { width: 100mm; height: 100mm; background: #fff; padding: 3mm; display: flex; flex-direction: column; overflow: hidden; position: relative; box-shadow: 0 1px 4px rgba(0,0,0,.25); }
  .et-bas { display: flex; justify-content: space-between; align-items: center; border-bottom: .5mm solid #000; padding-bottom: 1.2mm; }
  .et-bas b { font-size: 4.6mm; letter-spacing: .2mm; }
  .et-odeme { font-size: 3.2mm; font-weight: 700; border: .4mm solid #000; padding: .6mm 1.6mm; }
  .et-odeme.alici { background: #000; color: #fff; }
  .et-gon { font-size: 2.6mm; line-height: 1.25; padding: 1.2mm 0; border-bottom: .3mm solid #000; }
  .et-gon span { font-weight: 700; }
  .et-alici { flex: 1; padding: 1.4mm 0 1mm; min-height: 0; }
  .et-k { font-size: 2.4mm; font-weight: 700; letter-spacing: .3mm; }
  .et-ad { font-size: 4.4mm; font-weight: 700; line-height: 1.15; margin: .4mm 0 .6mm; }
  .et-adres { font-size: 3mm; line-height: 1.25; max-height: 11.4mm; overflow: hidden; }
  .et-il { font-size: 4.8mm; font-weight: 700; margin-top: .8mm; text-transform: uppercase; }
  .et-tel { font-size: 3mm; margin-top: .4mm; }
  .et-barkod { text-align: center; border-top: .3mm solid #000; padding-top: 1.4mm; }
  .et-barkod svg { display: block; margin: 0 auto; fill: #000; }
  .et-barkod .no { font: 700 3.6mm "Courier New", monospace; letter-spacing: .8mm; margin-top: .6mm; }
  .et-alt { display: flex; justify-content: space-between; gap: 2mm; font-size: 2.6mm; border-top: .3mm solid #000; padding-top: 1mm; margin-top: 1mm; }
  .et-alt b { font-size: 2.8mm; }
  .et-not { font-size: 2.8mm; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .et-test { position: absolute; top: 40mm; left: -6mm; right: -6mm; transform: rotate(-18deg); text-align: center; font: 700 9mm Arial, sans-serif; color: rgba(0,0,0,.28);
             border: 1mm solid rgba(0,0,0,.28); padding: 1mm 0; pointer-events: none; }
  .bos { padding: 40px; text-align: center; font-size: 15px; }
  @media print {
    html, body { background: #fff; }
    .ust { display: none; }
    .sayfalar { display: block; padding: 0; }
    .et { box-shadow: none; page-break-after: always; break-after: page; }
    .et:last-child { page-break-after: auto; break-after: auto; }
  }
</style></head><body>
<div class="ust">
  <button type="button" onclick="window.print()">Yazdır</button>
  <span><?= count($satir) ?> gönderi · 10×10 cm</span>
  <small>Yazıcı ayarı: kağıt 100×100 mm, kenar boşluğu yok, ölçek %100 (sayfaya sığdır kapalı).</small>
</div>
<?php if (!$satir): ?>
  <p class="bos">Basılacak gönderi bulunamadı (iptal edilmiş olabilir).</p>
<?php else: ?>
<div class="sayfalar">
<?php foreach ($satir as $s): $n = max(1, (int)$s['parca']); for ($p = 1; $p <= $n; $p++):
  $gonIl = trim($g['ilce'] . ($g['ilce'] !== '' && $g['il'] !== '' ? ' / ' : '') . $g['il']); ?>
  <section class="et">
    <?php if ($s['ortam'] !== 'canli'): ?><div class="et-test">TEST · GEÇERSİZ</div><?php endif; ?>
    <div class="et-bas"><b>YURTİÇİ KARGO</b><span class="et-odeme<?= $s['odeme'] === 'alici' ? ' alici' : '' ?>"><?= ky_e(kg_buyuk(YK_ODEME[$s['odeme']] ?? '')) ?></span></div>
    <div class="et-gon"><span>GÖNDEREN:</span> <?= ky_e($g['unvan']) ?><?= $g['tel'] !== '' ? ' · ' . ky_e($g['tel']) : '' ?><br><?= ky_e(trim($g['adres'] . ($gonIl !== '' ? ' ' . $gonIl : ''))) ?></div>
    <div class="et-alici">
      <div class="et-k">ALICI</div>
      <div class="et-ad"><?= ky_e($s['alici_ad']) ?></div>
      <div class="et-adres"><?= ky_e($s['alici_adres']) ?></div>
      <div class="et-il"><?= ky_e(kg_buyuk($s['ilce'] . ' / ' . $s['il'])) ?></div>
      <div class="et-tel">Tel: <?= ky_e(kg_tel_goster($s['alici_tel'])) ?></div>
    </div>
    <div class="et-barkod"><?= kg_barkod_svg($s['kargo_anahtari']) ?><div class="no"><?= ky_e($s['kargo_anahtari']) ?></div></div>
    <div class="et-alt"><span>Sipariş <b><?= ky_e($s['siparis_no']) ?></b></span><span>Desi <b><?= ky_e(rtrim(rtrim(number_format((float)$s['desi'], 2, ',', ''), '0'), ',')) ?></b></span><span>Parça <b><?= $p ?>/<?= $n ?></b></span><span><?= ky_e(date('d.m.Y', strtotime($s['olusturma']))) ?></span></div>
    <?php if ($s['aciklama'] !== ''): ?><div class="et-not"><?= ky_e($s['aciklama']) ?></div><?php endif; ?>
  </section>
<?php endfor; endforeach; ?>
</div>
<?php endif; ?>
<?php if ($yazdir && $satir): ?>
<script>
  (function () {
    fetch(<?= json_encode(ky_app_url('kargo-api.php?api=basildi')) ?>, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': <?= json_encode(csrf_token()) ?> },
      body: JSON.stringify({ ids: <?= json_encode(array_map(static fn($s) => (int)$s['id'], $satir)) ?> }) }).catch(function () {});
    window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });
  })();
</script>
<?php endif; ?>
</body></html>
