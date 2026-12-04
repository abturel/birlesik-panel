<?php
require_once '../config.php';
if(empty($_SESSION['uid']) || $_SESSION['rol'] !== 'admin'){
    http_response_code(403);
    die('<div style="font-family:sans-serif;padding:2rem;color:#d42020">Erişim reddedildi.</div>');
}
$url_gelin   = htmlspecialchars($_GET['gelin']      ?? '', ENT_QUOTES);
$url_damat   = htmlspecialchars($_GET['damat']      ?? '', ENT_QUOTES);
$url_tarih   = htmlspecialchars($_GET['tarih']      ?? '', ENT_QUOTES);
$url_urun    = htmlspecialchars($_GET['urun']       ?? '', ENT_QUOTES);
$url_sno            = htmlspecialchars($_GET['siparis_no']       ?? '', ENT_QUOTES);
$url_musteri        = htmlspecialchars($_GET['musteri']           ?? '', ENT_QUOTES);
$url_uretim_sablon  = htmlspecialchars($_GET['uretim_sablonlari'] ?? '', ENT_QUOTES);
$has_params  = !empty($url_gelin) || !empty($url_damat);
?><!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Üretim<?= $url_sno ? ' — '.$url_sno : '' ?></title>
<script src="https://cdn.jsdelivr.net/npm/opentype.js@1.3.4/dist/opentype.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/clipper-lib@6.4.2/clipper.js"></script>
<style>
:root{
  --bg:#f6f7fb;--s1:#fff;--s2:#fafbff;--s3:#f1f3f9;
  --b1:#e3e7f0;--b2:#cfd6e4;
  --t1:#1b2230;--t2:#4a5668;--t3:#7d8899;
  --acc:#5c35e8;--acc2:#ede9ff;--accb:#4828cc;
  --grn:#16923e;--grnd:#f2fff7;--grnb:#b8f0ce;
  --red:#d42020;--redd:#fff3f3;--redb:#ffd0d0;
  --ora:#c55010;--orad:#fff8f2;--orab:#ffd8b0;
  --blu:#1860c8;--blud:#f0f6ff;--blub:#bbd8ff;
  --yel:#8f6900;--yeld:#fffaf0;--yelb:#ffe2a0;
  --r:8px;--rl:12px;
  --shadow-sm:0 1px 3px rgba(12,18,28,.06);
  --shadow-md:0 4px 16px rgba(12,18,28,.08);
}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',Arial,sans-serif;background:var(--bg);color:var(--t1);font-size:14px;min-height:100vh}
.wrap{display:grid;grid-template-columns:240px 1fr;min-height:100vh}

/* SIDEBAR */
.sidebar{background:var(--s1);border-right:1px solid var(--b1);padding:1.25rem 1rem;display:flex;flex-direction:column;gap:3px;position:sticky;top:0;height:100vh;overflow-y:auto}
.logo{font-size:10px;font-weight:700;color:var(--t3);letter-spacing:.1em;text-transform:uppercase;margin-bottom:1rem;padding-bottom:.75rem;border-bottom:1px solid var(--b1)}
.logo span{display:block;font-size:15px;font-weight:600;color:var(--t1);letter-spacing:0;margin-top:2px}
.nav-item{padding:8px 10px;border-radius:var(--r);cursor:pointer;font-size:13px;color:var(--t2);transition:all .12s;display:flex;align-items:center;gap:8px;user-select:none}
.nav-item:hover{background:var(--s3);color:var(--t1)}
.nav-item.active{background:var(--acc2);color:var(--acc);font-weight:600}
.nav-sep{height:1px;background:var(--b1);margin:.5rem 0}
.nav-label{font-size:10px;color:var(--t3);letter-spacing:.08em;text-transform:uppercase;padding:5px 10px 2px}

/* MAIN */
.main{padding:1.5rem 2rem;overflow-y:auto}
.page{display:none}.page.active{display:block}
.page-title{font-size:17px;font-weight:600;margin-bottom:1.25rem;display:flex;align-items:center;gap:.5rem}

/* CARDS */
.card{background:var(--s1);border:1px solid var(--b1);border-radius:var(--rl);padding:1.1rem 1.4rem;margin-bottom:.9rem;box-shadow:var(--shadow-sm)}
.card-title{font-size:10px;font-weight:700;color:var(--t3);letter-spacing:.08em;text-transform:uppercase;margin-bottom:.9rem}

/* FORM */
.field{margin-bottom:.9rem}.field:last-child{margin-bottom:0}
label{display:block;font-size:11px;color:var(--t2);margin-bottom:4px;font-weight:600}
input[type=text],input[type=number],select{width:100%;padding:8px 10px;border:1px solid var(--b2);border-radius:var(--r);font-size:13px;background:var(--s1);color:var(--t1);outline:none;font-family:inherit;transition:border-color .12s}
input:focus,select:focus{border-color:var(--acc)}
input[type=number]{-moz-appearance:textfield}
input[type=number]::-webkit-outer-spin-button,input[type=number]::-webkit-inner-spin-button{-webkit-appearance:none}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:.9rem}
.row3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:.75rem}

/* PRODUCT GRID */
.products-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:.65rem}
.product-card{background:var(--s1);border:1.5px solid var(--b1);border-radius:var(--rl);padding:.9rem .65rem;cursor:pointer;transition:all .12s;text-align:center;position:relative;user-select:none}
.product-card:hover{border-color:#aaa;transform:translateY(-1px)}
.product-card.selected{border:2px solid var(--acc);background:var(--acc2)}
.p-icon{font-size:22px;margin-bottom:.3rem;display:block;line-height:1}
.p-name{font-size:11px;font-weight:600;line-height:1.3}
.p-type{font-size:9px;color:var(--t3);margin-top:2px}
.p-check{position:absolute;top:6px;right:6px;width:16px;height:16px;background:var(--acc);border-radius:50%;display:none;align-items:center;justify-content:center}
.product-card.selected .p-check{display:flex}
.p-check::after{content:'';width:7px;height:4px;border-left:2px solid #fff;border-bottom:2px solid #fff;transform:rotate(-45deg) translateY(-1px)}

/* BUTTONS */
.btn{padding:9px 16px;border-radius:var(--r);font-size:13px;font-weight:600;cursor:pointer;font-family:inherit;transition:all .12s;border:none;display:inline-flex;align-items:center;gap:6px}
.btn-primary{background:var(--acc);color:#fff}.btn-primary:hover{background:var(--accb)}
.btn-green{background:var(--grnd);color:var(--grn);border:1px solid var(--grnb)}
.btn-secondary{background:transparent;color:var(--t1);border:1px solid var(--b2)}.btn-secondary:hover{background:var(--s3)}
.btn-sm{padding:6px 12px;font-size:12px}
.action-row{display:flex;align-items:center;gap:.65rem;margin-top:1.1rem;flex-wrap:wrap}

/* OUTPUT */
.output-area{margin-top:1.25rem}
.output-item{background:var(--s1);border:1px solid var(--b1);border-radius:var(--rl);margin-bottom:.9rem;overflow:hidden;box-shadow:var(--shadow-sm)}
.output-header{padding:.65rem 1.1rem;border-bottom:1px solid var(--b1);display:flex;align-items:center;justify-content:space-between;gap:.5rem;flex-wrap:wrap}
.output-label{font-size:13px;font-weight:600;display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}
.badge{font-size:10px;padding:3px 9px;border-radius:20px;font-weight:700}
.badge-svg{background:var(--yeld);color:var(--yel)}
.badge-dxf{background:var(--grnd);color:var(--grn)}
.badge-png{background:var(--blud);color:var(--blu)}
.output-preview{padding:1.25rem;display:flex;justify-content:center;align-items:center;background:#d8d8d4;min-height:70px;overflow:auto}
.output-preview svg{max-width:100%;height:auto;background:#fff;display:block}
.output-footer{padding:.65rem 1.1rem;display:flex;gap:.5rem;border-top:1px solid var(--b1);align-items:center;flex-wrap:wrap}
.hint{font-size:11px;color:var(--t3);margin-left:auto}

/* TEMPLATES */
.template-card{background:var(--s1);border:1px solid var(--b1);border-radius:var(--rl);padding:.8rem 1rem;display:flex;align-items:center;gap:.9rem;margin-bottom:.6rem;box-shadow:var(--shadow-sm)}
.template-info{flex:1;min-width:0}
.template-name{font-size:13px;font-weight:600}
.template-meta{font-size:11px;color:var(--t3);margin-top:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.template-actions{display:flex;gap:.35rem;flex-shrink:0}
.icon-btn{width:29px;height:29px;border:1px solid var(--b2);border-radius:var(--r);background:transparent;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:12px;color:var(--t2);transition:all .12s}
.icon-btn:hover{background:var(--s3)}
.status-dot{width:7px;height:7px;border-radius:50%;display:inline-block;margin-right:5px}
.dot-green{background:#16923e}.dot-gray{background:#b4b2a9}
.add-btn{border:1.5px dashed var(--b2);background:transparent;border-radius:var(--rl);padding:.8rem;width:100%;cursor:pointer;font-size:13px;color:var(--t2);transition:all .12s;font-family:inherit;margin-top:.25rem}
.add-btn:hover{border-color:#888;color:var(--t1);background:var(--s3)}

/* TABS */
.tab-bar{display:flex;gap:2px;background:#eef0f5;padding:3px;border-radius:var(--r);margin-bottom:1.1rem;width:fit-content}
.tab{padding:6px 13px;border-radius:6px;cursor:pointer;font-size:12px;color:var(--t2);transition:all .12s;user-select:none;border:none;background:transparent;font-family:inherit}
.tab.active{background:var(--s1);color:var(--t1);font-weight:600;box-shadow:var(--shadow-sm)}

/* RANGE */
input[type=range]{-webkit-appearance:none;height:4px;border-radius:2px;background:#ddd;outline:none;padding:0;border:none}
input[type=range]::-webkit-slider-thumb{-webkit-appearance:none;width:15px;height:15px;border-radius:50%;background:var(--acc);cursor:pointer}

/* INFO / WARN */
.info-box{background:var(--blud);border-radius:var(--r);padding:.65rem .9rem;font-size:12px;color:var(--blu);margin-bottom:.9rem;line-height:1.6;border:1px solid var(--blub)}
.warn-box{background:var(--orad);border-radius:var(--r);padding:.65rem .9rem;font-size:12px;color:var(--ora);line-height:1.6;border:1px solid var(--orab);margin-bottom:.9rem}
.sdiv{height:1px;background:var(--b1);margin:1rem 0}
.font-preview{font-size:14px;margin-top:3px;height:24px;overflow:hidden;color:var(--t2)}
.preview-box{background:#ccc;border-radius:var(--r);padding:1.25rem;display:flex;justify-content:center;align-items:center;min-height:90px;margin-top:.9rem;overflow:auto}
.preview-box svg{max-width:100%;height:auto;background:#fff;display:block}
.symbol-grid{display:flex;flex-wrap:wrap;gap:.35rem;margin-top:.4rem}
.sym-btn{width:32px;height:32px;border:1px solid var(--b2);border-radius:var(--r);background:transparent;font-size:15px;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all .12s}
.sym-btn:hover,.sym-btn.active{background:var(--s3);border-color:#888}
.sym-btn.active{border-color:var(--acc);background:var(--acc2)}

/* PATH STATUS */
.path-status{font-size:10px;padding:3px 8px;border-radius:20px;font-weight:700}
.path-status.ok{background:var(--grnd);color:var(--grn)}
.path-status.warn{background:var(--orad);color:var(--ora)}

/* FONT UPLOAD */
.font-drop-zone{border:2px dashed var(--b2);border-radius:var(--rl);padding:1.5rem;text-align:center;cursor:pointer;transition:all .15s;background:var(--s2)}
.font-drop-zone:hover,.font-drop-zone.drag{border-color:var(--acc);background:var(--acc2)}
.font-drop-zone strong{font-size:14px}
.font-drop-zone p{font-size:12px;color:var(--t3);margin-top:.4rem}
.font-item{display:flex;align-items:center;padding:8px 10px;border:1px solid var(--b1);border-radius:var(--r);margin-bottom:.5rem;background:var(--s1);gap:.75rem}
.font-item .fn{flex:1;font-size:13px;font-weight:600}
.font-item .fs{font-size:18px;flex:2;color:var(--t2);overflow:hidden;white-space:nowrap}
.font-item .fk{font-size:10px;color:var(--t3);white-space:nowrap}

/* SIPARIS BANNER */
.siparis-banner{background:var(--acc2);border:1.5px solid var(--acc);border-radius:var(--rl);padding:.9rem 1.1rem;margin-bottom:1.25rem;display:flex;align-items:center;gap:1rem;flex-wrap:wrap}
.siparis-banner .sno{font-size:12px;font-weight:700;color:var(--acc);font-family:monospace}
.siparis-banner .sname{font-size:15px;font-weight:700}
.siparis-banner .smeta{font-size:12px;color:var(--t2);margin-top:2px}
.clear-btn{margin-left:auto;font-size:11px;padding:5px 10px;border:1px solid var(--acc);background:transparent;color:var(--acc);border-radius:var(--r);cursor:pointer;font-family:inherit}

/* TOAST */
.toast{position:fixed;bottom:1.25rem;right:1.25rem;background:var(--t1);color:#fff;padding:9px 16px;border-radius:var(--r);font-size:13px;opacity:0;transform:translateY(8px);transition:all .2s;z-index:9999;pointer-events:none;max-width:320px}
.toast.show{opacity:1;transform:translateY(0)}
/* CONTOUR MODAL */
.contour-modal-backdrop{position:fixed;inset:0;background:rgba(12,18,28,.42);display:none;align-items:center;justify-content:center;z-index:9998;padding:1rem}
.contour-modal-backdrop.show{display:flex}
.contour-modal{width:min(440px,96vw);background:var(--s1);border:1px solid var(--b1);border-radius:16px;box-shadow:0 18px 60px rgba(12,18,28,.22);padding:1.1rem}
.contour-modal-title{font-size:16px;font-weight:700;margin-bottom:.35rem;display:flex;align-items:center;gap:.45rem}
.contour-modal-desc{font-size:12px;color:var(--t2);line-height:1.55;margin-bottom:.9rem}
.contour-preset-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:.45rem;margin-bottom:.85rem}
.contour-preset{padding:10px 6px;border:1px solid var(--b2);border-radius:10px;background:var(--s2);cursor:pointer;font-weight:700;font-size:13px;color:var(--t1);font-family:inherit;transition:all .12s}
.contour-preset:hover,.contour-preset.active{border-color:var(--acc);background:var(--acc2);color:var(--acc)}
.contour-custom-row{display:grid;grid-template-columns:1fr auto;gap:.5rem;align-items:end;margin-top:.4rem}
.contour-modal-actions{display:flex;justify-content:flex-end;gap:.5rem;margin-top:1rem}
</style>
<link rel="stylesheet" href="../../../assets/ui/eski-uyum.css?v=3"></head>
<body>
<div class="wrap">

<!-- SIDEBAR -->
<aside class="sidebar">
  <div class="logo">✂️ Üretim<span>Kesim &amp; Baskı</span></div>
  <div class="nav-label">Menü</div>
  <div class="nav-item active" onclick="showPage('uretim',this)">
    <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="2" y="2" width="12" height="12" rx="2"/><path d="M5 8h6M8 5v6"/></svg>Üretim
  </div>
  <div class="nav-item" onclick="showPage('sablonlar',this)">
    <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="2" y="2" width="5" height="5" rx="1"/><rect x="9" y="2" width="5" height="5" rx="1"/><rect x="2" y="9" width="5" height="5" rx="1"/><rect x="9" y="9" width="5" height="5" rx="1"/></svg>Şablonlar
  </div>
  <div class="nav-item" onclick="showPage('yeni-sablon',this)">
    <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="8" cy="8" r="6"/><path d="M8 5v6M5 8h6"/></svg>Yeni Şablon
  </div>
  <div class="nav-item" onclick="showPage('fontlar',this)">
    <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 13L7 3l4 10M5 10h4"/></svg>Fontlar
  </div>
  <div class="nav-sep"></div>
  <div class="nav-label">Durum</div>
  <div style="padding:6px 10px;font-size:11px;color:var(--t3)" id="save-indicator"></div>
</aside>

<!-- MAIN -->
<main class="main">

<!-- ─── ÜRETİM ─── -->
<div id="page-uretim" class="page active">
  <div class="page-title">✂️ Üretim</div>

  <?php if($has_params): ?>
  <div class="siparis-banner">
    <div>
      <div class="sno"><?= $url_sno ?></div>
      <div class="sname"><?= $url_gelin ?><?= $url_damat ? ' &amp; '.$url_damat : '' ?></div>
      <div class="smeta"><?= $url_musteri ?><?= $url_tarih ? ' · '.$url_tarih : '' ?></div>
    </div>
    <button class="clear-btn" onclick="window.location.href='index.php'">× Kapat</button>
  </div>
  <?php endif; ?>

  <div class="card">
    <div class="card-title">Müşteri Bilgileri</div>
    <div class="row2">
      <div class="field"><label>Gelin İsmi</label><input type="text" id="gelin" placeholder="Tuğçe" value="<?= $url_gelin ?>" oninput="onNameChange()"></div>
      <div class="field"><label>Damat İsmi</label><input type="text" id="damat" placeholder="Oğuz" value="<?= $url_damat ?>" oninput="onNameChange()"></div>
    </div>
    <div class="field" style="max-width:180px">
      <label>Tarih <span style="font-weight:400;color:var(--t3)">(opsiyonel)</span></label>
      <input type="text" id="tarih" placeholder="01.01.2026" value="<?= $url_tarih ?>" oninput="onNameChange()">
    </div>
    <div id="name-preview" style="font-size:12px;color:var(--t3);margin-top:.25rem;min-height:16px"></div>
  </div>

  <div class="card">
    <div class="card-title">Ürün Seçimi <span id="sel-count" style="font-weight:400;color:var(--t3);margin-left:.5rem"></span></div>
    <div class="products-grid" id="productsGrid"></div>
  </div>

  <div id="font-warn" class="warn-box" style="display:none">
    ⚠️ Seçili şablonun fontu yüklü değil — yazılar <strong>path'e çevrilemez</strong>, kesim makinesi okuyamaz.
    <button onclick="showPage('fontlar',document.querySelectorAll('.nav-item')[3])"
      style="margin-left:.5rem;font-size:11px;padding:3px 8px;border:1px solid var(--ora);background:transparent;color:var(--ora);border-radius:4px;cursor:pointer">
      Fontlara git →
    </button>
  </div>

  <div class="action-row">
    <button class="btn btn-primary" onclick="generateAll()">Dosyaları Üret</button>
    <button class="btn btn-green" id="combine-btn" style="display:none" onclick="createCombinedCutLayout()">🧩 TEK PARÇA KESİM OLUŞTUR</button>
    <button class="btn btn-green" id="compare-btn" style="display:none" onclick="createFireCompareLayout()">🔥 FİRE KARŞILAŞTIR</button>
    <button class="btn btn-secondary btn-sm" onclick="clearOutputs()">Temizle</button>
    <?php if($url_sno): ?>
    <button class="btn btn-green btn-sm" id="kaydet-btn" style="display:none" onclick="dosyalariKaydet()">💾 Siparişe Kaydet</button>
    <?php endif; ?>
  </div>

  <div class="output-area" id="combinedOutputArea"></div>
  <div class="output-area" id="outputArea"></div>
</div>

<!-- ─── ŞABLONLAR ─── -->
<div id="page-sablonlar" class="page">
  <div class="page-title">Şablon Yönetimi</div>
  <div class="tab-bar">
    <button class="tab active" onclick="filterTemplates('all',this)">Tümü</button>
    <button class="tab" onclick="filterTemplates('kesim',this)">Kesim (SVG/DXF)</button>
    <button class="tab" onclick="filterTemplates('baski',this)">Baskı (PNG)</button>
  </div>
  <div id="templatesList"></div>
  <button class="add-btn" onclick="showPage('yeni-sablon',document.querySelectorAll('.nav-item')[2])">+ Yeni Şablon</button>
</div>

<!-- ─── YENİ ŞABLON ─── -->
<div id="page-yeni-sablon" class="page">
  <div class="page-title" id="form-title">Yeni Şablon</div>

  <div class="card">
    <div class="card-title">Genel</div>
    <div class="row3">
      <div class="field"><label>Ürün Adı</label><input type="text" id="f-name" placeholder="Buket Yazısı" oninput="livePreview()"></div>
      <div class="field" style="max-width:80px"><label>İkon</label><input type="text" id="f-icon" value="💐"></div>
      <div class="field"><label>Ürün Tipi</label><select id="f-type" onchange="onTypeChange();livePreview()"><option value="kesim">Kesim — SVG/DXF</option><option value="baski">Baskı — PNG</option></select></div>
    </div>
    <div class="row2">
      <div class="field"><label>Kategori</label><select id="f-cat"><option>Buket &amp; Çiçek</option><option>Cam &amp; Kristal</option><option>Kurdele &amp; Şerit</option><option>Tepsi &amp; Servis</option><option>Etiket &amp; Kart</option><option>Çikolata</option></select></div>
      <div class="field"><label>Durum</label><select id="f-status"><option value="aktif">Aktif</option><option value="pasif">Pasif</option></select></div>
    </div>
  </div>

  <div id="kesim-panel">
    <div class="card">
      <div class="card-title">Ölçü — Yazının Kendisi</div>
      <div class="info-box" style="margin-bottom:.75rem">📐 Yazılan mm değeri = yazının bounding box boyutu. Arka plan veya çerçeve üretilmez.</div>
      <div class="row3">
        <div class="field"><label>Ölçü Modu</label><select id="f-size-mode" onchange="onSizeModeChange();livePreview()"><option value="w">Hedef Genişlik (mm)</option><option value="h">Hedef Yükseklik (mm)</option></select></div>
        <div class="field"><label>Hedef (mm)</label><input type="number" id="f-size-val" value="80" min="5" max="500" oninput="livePreview()"></div>
        <div class="field"><label>Hesaplanan <span id="f-size-calc-label">Yükseklik</span></label><div style="padding:8px 10px;border:1px solid var(--b1);border-radius:var(--r);font-size:13px;color:var(--t3);background:var(--bg)" id="f-size-calc">—</div></div>
      </div>
    </div>

    <div class="card">
      <div class="card-title">Yerleşim</div>
      <div class="field"><label>Düzen</label><select id="f-layout" onchange="onLayoutChange();livePreview()"><option value="side_date">Yan Yana + Tarih Altta</option><option value="stack_date">Alt Alta + Tarih Altta</option><option value="single">Tek Satır</option></select></div>
      <div class="info-box" id="layout-desc" style="margin-bottom:0"></div>
    </div>

    <!-- SEMBOL TOGGLE -->
    <div class="card">
      <div class="card-title" style="margin-bottom:.5rem">Sembol</div>
      <label style="display:flex;align-items:center;gap:.75rem;cursor:pointer;user-select:none;margin-bottom:.75rem">
        <div class="toggle"><input type="checkbox" id="f-symbol-enabled" onchange="onSymbolToggle();livePreview()"><div class="toggle-slider"></div></div>
        <span class="toggle-label">İsimler arasına sembol ekle</span>
      </label>
      <div id="symbol-settings" style="display:none">
        <div class="row2">
          <div class="field">
            <label>Karakter</label>
            <input type="text" id="f-symbol" value="&amp;" maxlength="4" oninput="livePreview()" style="max-width:70px;font-size:18px">
            <div class="symbol-grid" id="symbolGrid"></div>
          </div>
          <div>
            <div class="field"><label>Sembol Oranı <span id="f-sym-ratio-val">60%</span></label><input type="range" id="f-sym-ratio" min="20" max="120" value="60" oninput="document.getElementById('f-sym-ratio-val').textContent=this.value+'%';livePreview()"></div>
            <div class="row2" style="margin-top:.5rem">
              <div class="field"><label>Sembol Boşluğu (mm)</label><input type="number" id="f-sym-gap" value="2" min="0" max="20" step="0.5" oninput="livePreview()"></div>
              <div class="field"><label>İsim Arası (mm)</label><input type="number" id="f-name-gap" value="3" min="0" max="30" step="0.5" oninput="livePreview()"></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="card" id="stack-panel" style="display:none">
      <div class="card-title">Alt Alta</div>
      <div class="row2">
        <div class="field"><label>Satır Arası (mm)</label><input type="number" id="f-stack-gap" value="2" min="0" max="30" step="0.5" oninput="livePreview()"></div>
        <div class="field"><label>Hizalama</label><select id="f-stack-align" onchange="livePreview()"><option value="center">Orta</option><option value="left">Sol</option><option value="right">Sağ</option></select></div>
      </div>
    </div>

    <!-- TARİH TOGGLE -->
    <div class="card">
      <div class="card-title" style="margin-bottom:.5rem">Tarih</div>
      <label style="display:flex;align-items:center;gap:.75rem;cursor:pointer;user-select:none;margin-bottom:.75rem">
        <div class="toggle"><input type="checkbox" id="f-date-enabled" checked onchange="onDateToggle();livePreview()"><div class="toggle-slider"></div></div>
        <span class="toggle-label">Tarih göster</span>
      </label>
      <div id="date-settings">
        <div class="row3">
          <div class="field"><label>Tarih Oranı <span id="f-date-ratio-val">55%</span></label><input type="range" id="f-date-ratio" min="20" max="100" value="55" oninput="document.getElementById('f-date-ratio-val').textContent=this.value+'%';livePreview()"></div>
          <div class="field"><label>Mesafe (mm)</label><input type="number" id="f-date-gap" value="2" min="0" max="30" step="0.5" oninput="livePreview()"></div>
          <div class="field"><label>Hizalama</label><select id="f-date-align" onchange="livePreview()"><option value="center">Orta</option><option value="left">Sol</option><option value="right">Sağ</option></select></div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-title">Font</div>
      <div class="row3">
        <div class="field"><label>İsim Fontu</label><select id="f-font-name" onchange="updateFontPreview('name');livePreview()"></select><div class="font-preview" id="fp-name">Tuğçe &amp; Oğuz</div></div>
        <div class="field"><label>Tarih Fontu</label><select id="f-font-date" onchange="updateFontPreview('date');livePreview()"></select><div class="font-preview" id="fp-date">01.01.2026</div></div>
        <div class="field"><label>Sembol Fontu</label><select id="f-font-sym" onchange="updateFontPreview('sym');livePreview()"></select><div class="font-preview" id="fp-sym">&amp; ♥ ∞</div></div>
      </div>
      <div class="row3" style="margin-top:.5rem">
        <div class="field"><label>Maks Font (mm)</label><input type="number" id="f-max-fs" value="14" min="3" max="100" step="0.5" oninput="livePreview()"></div>
        <div class="field"><label>Min Font (mm)</label><input type="number" id="f-min-fs" value="4" min="1" max="50" step="0.5" oninput="livePreview()"></div>
        <div class="field"><label>Harf Aralığı (mm)</label><input type="number" id="f-letter-sp" value="0" min="-2" max="10" step="0.1" oninput="livePreview()"></div>
      </div>
    </div>

    <div class="card">
      <div class="card-title">Canlı Önizleme <span style="font-weight:400;font-size:10px;color:var(--t3)">— Tuğçe &amp; Oğuz kısa/uzun isim testi</span></div>
      <div class="row3">
        <div class="field"><label>Test Gelin</label><input type="text" id="prev-gelin" value="Tuğçe" oninput="livePreview()"></div>
        <div class="field"><label>Test Damat</label><input type="text" id="prev-damat" value="Oğuz" oninput="livePreview()"></div>
        <div class="field"><label>Test Tarihi</label><input type="text" id="prev-tarih" value="30.05.2026" oninput="livePreview()"></div>
      </div>
      <div class="preview-box" id="livePreviewBox"><span style="color:var(--t3);font-size:12px">Ayarları girin...</span></div>
      <div style="font-size:11px;color:var(--t3);margin-top:.4rem" id="preview-info"></div>
    </div>
  </div><!-- /kesim-panel -->

  <!-- BASKI PANELİ -->
  <div id="baski-panel" style="display:none">
    <div class="card">
      <div class="card-title">Etiket</div>
      <div class="row3">
        <div class="field"><label>Genişlik (mm)</label><input type="number" id="f-pw" value="60" min="10" max="300" oninput="livePreview()"></div>
        <div class="field"><label>Yükseklik (mm)</label><input type="number" id="f-ph" value="40" min="10" max="300" oninput="livePreview()"></div>
        <div class="field"><label>DPI</label><select id="f-dpi"><option>150</option><option selected>300</option><option>600</option></select></div>
      </div>
      <div class="row3">
        <div class="field"><label>İsim Y (mm)</label><input type="number" id="f-ny" value="15" step="0.5" oninput="livePreview()"></div>
        <div class="field"><label>Tarih Y (mm)</label><input type="number" id="f-dy" value="25" step="0.5" oninput="livePreview()"></div>
        <div class="field"><label>Baskı Adedi</label><input type="number" id="f-copies" value="1" min="1" max="50"></div>
      </div>
    </div>
    <div class="card">
      <div class="card-title">Font</div>
      <div class="row3">
        <div class="field"><label>Font</label><select id="f-pfont-name"></select></div>
        <div class="field"><label>Maks Font (mm)</label><input type="number" id="f-pmax-fs" value="10" min="3" max="50" step="0.5"></div>
        <div class="field"><label>Min Font (mm)</label><input type="number" id="f-pmin-fs" value="4" min="1" max="30" step="0.5"></div>
      </div>
    </div>
  </div>

  <div class="action-row">
    <button class="btn btn-primary" onclick="saveTemplate()">Kaydet</button>
    <button class="btn btn-secondary" onclick="showPage('sablonlar',document.querySelectorAll('.nav-item')[1])">İptal</button>
    <button class="btn btn-sm" id="del-btn" style="display:none;margin-left:auto;background:var(--redd);color:var(--red);border:1px solid var(--redb)" onclick="deleteCurrentTemplate()">Sil</button>
  </div>
  <input type="hidden" id="editing-id" value="">
</div>

<!-- ─── FONTLAR ─── -->
<div id="page-fontlar" class="page">
  <div class="page-title">Font Yönetimi</div>
  <div class="info-box">
    <strong>Sunucudan veya bilgisayardan font yükleyin.</strong><br>
    Yüklenen font → opentype.js ile her harf bezier curve'e çevrilir → SVG ve DXF içinde <code>&lt;path&gt;</code> olarak çıkar → SignMaster kesim hattı olarak okur.
  </div>
  <div class="card">
    <div class="card-title">Font Yükle (.ttf / .otf)</div>
    <div class="font-drop-zone" id="fontDropZone"
         onclick="document.getElementById('fontFileInput').click()"
         ondragover="event.preventDefault();this.classList.add('drag')"
         ondragleave="this.classList.remove('drag')"
         ondrop="handleFontDrop(event)">
      <div style="font-size:28px;line-height:1">🖋️</div>
      <strong>Sürükle veya tıkla</strong>
      <p>.ttf veya .otf — birden fazla seçebilirsiniz</p>
    </div>
    <input type="file" id="fontFileInput" accept=".ttf,.otf" multiple style="display:none" onchange="handleFontFiles(this.files)">
  </div>
  <div class="card">
    <div class="card-title">Yüklü Fontlar</div>
    <div id="loadedFontsList"><div style="color:var(--t3);font-size:13px">Henüz font yüklenmedi</div></div>
  </div>
  <div class="card">
    <div class="card-title">Font Testi</div>
    <div class="field" style="max-width:260px"><label>Seç</label><select id="test-font-sel" onchange="testFont()"></select></div>
    <div id="font-test-area" style="font-size:28px;margin-top:.9rem;color:var(--t1);line-height:1.5">Tuğçe &amp; Oğuz — 30.05.2026</div>
  </div>
</div>

</main>
</div>
<div class="contour-modal-backdrop" id="contourModal">
  <div class="contour-modal">
    <div class="contour-modal-title">✂️ Kontur Değeri</div>
    <div class="contour-modal-desc">Tek parça kesim için gerçek kontur kalınlığını seçin. Önerilen değer <strong>0.2 mm</strong>. Daha farklı değer gerekiyorsa elle yazabilirsiniz.</div>
    <div class="contour-preset-grid">
      <button type="button" class="contour-preset" data-val="0.1">0.1</button>
      <button type="button" class="contour-preset active" data-val="0.2">0.2</button>
      <button type="button" class="contour-preset" data-val="0.3">0.3</button>
      <button type="button" class="contour-preset" data-val="0.4">0.4</button>
      <button type="button" class="contour-preset" data-val="0.5">0.5</button>
    </div>
    <div class="contour-custom-row">
      <div class="field" style="margin-bottom:0">
        <label>Elle değer gir (mm)</label>
        <input type="number" id="contourCustomInput" min="0" max="20" step="0.1" value="0.2" inputmode="decimal">
      </div>
      <button type="button" class="btn btn-secondary btn-sm" id="contourZeroBtn">0 = Hızlı</button>
    </div>
    <div class="contour-modal-actions">
      <button type="button" class="btn btn-secondary" id="contourCancelBtn">Vazgeç</button>
      <button type="button" class="btn btn-primary" id="contourOkBtn">Uygula</button>
    </div>
  </div>
</div>
<div class="toast" id="toast"></div>

<script>
/* ═══════════════════════════════════════════════
   SABITLER
═══════════════════════════════════════════════ */
const MM2PX  = 3.7795275591;
const SYMBOLS = ['&','♥','❤','∞','✦','★','◆','•','|','×','♡'];
const LAYOUT_DESC = {
  side_date:'<strong>Yan Yana:</strong> Gelin &amp; Damat — tarih küçük altta',
  stack_date:'<strong>Alt Alta:</strong> Gelin / Damat / Tarih — grup ölçekleme',
  single:'Tek isim, tek satır'
};

<?php
// Absolute URL'ler — iframe içinde relative path çalışmaz
$base = rtrim(SITE_URL, '/');
// SITE_URL = config.php uyum katmanı (…/modules/atolye)
// uretim klasörü: <atolye>/uretim/
$uretim_url = $base . '/uretim';
?>
const API            = <?= json_encode($uretim_url.'/api/sablonlar.php') ?>;
const FONT_API       = <?= json_encode($uretim_url.'/api/fontlar.php') ?>;
const FONTS_BASE_URL = <?= json_encode($uretim_url.'/fonts/') ?>;

/* ═══════════════════════════════════════════════
   STATE
═══════════════════════════════════════════════ */
let products      = [];
let selectedProds = new Set();
let filterType    = 'all';
let generatedData = [];
let svgStore      = new Map(); // uid → {svg, wMm, hMm, baseName}
let combinedCutLayout = null; // tek parça kesim planı
let contourCache  = new Map(); // aynı SVG + aynı kontur değeri tekrar hesaplanmasın
let _saveTimer    = null;

// Font deposu: name → { otFont, cssName, sizeKB }
let loadedFonts = {};

const URL_GELIN = <?= json_encode($url_gelin) ?>;
const URL_DAMAT = <?= json_encode($url_damat) ?>;
const URL_TARIH = <?= json_encode($url_tarih) ?>;
const URL_URUN  = <?= json_encode($url_urun) ?>;
const URL_SNO              = <?= json_encode($url_sno) ?>;
const URL_URETIM_SABLONLAR = <?= json_encode($url_uretim_sablon) ?>; // "buket,cam,kurdele" formatında

/* ═══════════════════════════════════════════════
   FONT YÖNETİMİ — SUNUCU TABANLI (kalıcı)
═══════════════════════════════════════════════ */

// Bir font dosyasını URL'den yükleyip tarayıcıya ve loadedFonts'a ekle
async function loadFontFromUrl(name, url, sizeKB, dosyaAdi){
  try{
    const res  = await fetch(url);
    const buf  = await res.arrayBuffer();
    const font = opentype.parse(buf);
    const blob = new Blob([buf], {type:'font/truetype'});
    const burl = URL.createObjectURL(blob);
    const ff   = new FontFace(name, `url(${burl})`);
    await ff.load();
    document.fonts.add(ff);
    loadedFonts[name] = { otFont: font, cssName: name, sizeKB: sizeKB||0, dosyaAdi: dosyaAdi||'' };
    return true;
  }catch(e){
    console.warn('Font yüklenemedi:', name, e.message);
    return false;
  }
}

// Sunucudaki fontları çek ve tarayıcıya yükle
async function loadFontsFromServer(){
  setInd('Fontlar yükleniyor...');
  try{
    const res  = await fetch(FONT_API);
    const list = await res.json();
    if(!Array.isArray(list) || !list.length){
      setInd(''); renderLoadedFonts(); populateFontSelects(); return;
    }
    let loaded = 0;
    for(const f of list){
      const fontUrl = FONTS_BASE_URL + encodeURIComponent(f.dosya_adi);
      const ok = await loadFontFromUrl(f.font_adi, fontUrl, f.boyut_kb, f.dosya_adi);
      if(ok) loaded++;
    }
    setInd(`✓ ${loaded} font yüklendi`);
    setTimeout(()=>setInd(''), 2000);
  }catch(e){
    console.warn('Font listesi alınamadı:', e.message);
    setInd('⚠ Font listesi alınamadı');
  }
  renderLoadedFonts();
  populateFontSelects();
}

function handleFontDrop(e){
  e.preventDefault();
  document.getElementById('fontDropZone').classList.remove('drag');
  handleFontFiles(e.dataTransfer.files);
}

async function handleFontFiles(files){
  for(const file of files){
    if(!file.name.match(/\.(ttf|otf)$/i)){ showToast(file.name+' desteklenmiyor'); continue; }
    try{
      // 1. opentype.js ile parse et, font adını al
      const buf  = await file.arrayBuffer();
      const font = opentype.parse(buf);
      const name = font.names.fullName?.en
                || font.names.postScriptName?.en
                || file.name.replace(/\.[^.]+$/,'');

      // 2. Tarayıcıya yükle (anında önizleme)
      const blob = new Blob([buf],{type:'font/truetype'});
      const burl = URL.createObjectURL(blob);
      const ff   = new FontFace(name,`url(${burl})`);
      await ff.load();
      document.fonts.add(ff);
      loadedFonts[name] = { otFont: font, cssName: name, sizeKB: Math.round(file.size/1024), dosyaAdi: file.name };

      // 3. Sunucuya yükle (kalıcı)
      const fd = new FormData();
      fd.append('font', file, file.name);
      fd.append('font_adi', name);
      const r = await fetch(FONT_API, {method:'POST', body:fd});
      const d = await r.json();
      if(d.ok) showToast(`✓ "${name}" kaydedildi`);
      else showToast(`"${name}" yüklendi ama sunucuya kaydedilemedi: ${d.hata||'?'}`);

    }catch(err){ showToast('Hata: '+err.message); }
  }
  renderLoadedFonts();
  populateFontSelects();
  livePreview();
}

function renderLoadedFonts(){
  const box  = document.getElementById('loadedFontsList');
  const keys = Object.keys(loadedFonts);
  if(!keys.length){
    box.innerHTML='<div style="color:var(--t3);font-size:13px;padding:.5rem">Henüz font yüklenmedi</div>';
    return;
  }
  box.innerHTML = keys.map(name=>`
    <div class="font-item">
      <div class="fn">${name}</div>
      <div class="fs" style="font-family:'${name}',serif">${name}</div>
      <div class="fk">${loadedFonts[name].sizeKB} KB</div>
      <button class="icon-btn" onclick="removeFont('${name}')" title="Sil">✕</button>
    </div>`).join('');
  const ts = document.getElementById('test-font-sel');
  if(ts) ts.innerHTML = keys.map(n=>`<option value="${n}">${n}</option>`).join('');
}

async function removeFont(name){
  const dosyaAdi = loadedFonts[name]?.dosyaAdi || '';
  delete loadedFonts[name];
  renderLoadedFonts();
  populateFontSelects();
  if(dosyaAdi){
    try{
      await fetch(FONT_API+'?dosya_adi='+encodeURIComponent(dosyaAdi), {method:'DELETE'});
    }catch(e){}
  }
  showToast(`"${name}" silindi`);
}

function testFont(){
  const name = document.getElementById('test-font-sel').value;
  document.getElementById('font-test-area').style.fontFamily=`'${name}',serif`;
}

function populateFontSelects(){
  const keys = Object.keys(loadedFonts);
  const sys  = '(Sistem Fontu — path üretilmez)';
  const opts = [...keys, sys];
  ['f-font-name','f-font-date','f-font-sym','f-pfont-name'].forEach(id=>{
    const el=document.getElementById(id); if(!el) return;
    const cur=el.value;
    el.innerHTML=opts.map(n=>`<option value="${n}">${n}</option>`).join('');
    if(opts.includes(cur)) el.value=cur;
    else if(keys.length) el.value=keys[0]; // ilk fontu seç
  });
}

function updateFontPreview(which){
  const map={
    name:['f-font-name','fp-name','Tuğçe & Oğuz'],
    date:['f-font-date','fp-date','30.05.2026'],
    sym: ['f-font-sym','fp-sym','& ♥ ∞']
  };
  const m=map[which]; if(!m) return;
  const font=document.getElementById(m[0])?.value||'serif';
  const el=document.getElementById(m[1]);
  if(el){ el.style.fontFamily=`'${font}',serif`; el.textContent=m[2]; }
}

function fontLoaded(name){ return !!loadedFonts[name]; }
function getOtFont(name){ return loadedFonts[name]?.otFont||null; }

/* ═══════════════════════════════════════════════
   CANVAS ÖLÇÜM (fallback)
═══════════════════════════════════════════════ */
const _cv=document.createElement('canvas');
const _cx=_cv.getContext('2d');

/* ═══════════════════════════════════════════════
   METİN ÖLÇÜMÜ
   Script/italic fontlarda bounding box kullanır
   (advance width yetmez, glyphlar dışa taşar)
═══════════════════════════════════════════════ */
function measureMm(text, fsMm, fontName, lspMm=0){
  const otFont = getOtFont(fontName);
  const fsPx   = fsMm * MM2PX;
  const lspPx  = lspMm * MM2PX;

  if(otFont){
    const scale  = fsPx / otFont.unitsPerEm;
    const glyphs = otFont.stringToGlyphs(text);

    // advance width toplamı
    let advW = 0;
    glyphs.forEach((g,i)=>{
      advW += (g.advanceWidth||0)*scale;
      if(i < glyphs.length-1) advW += lspPx;
    });

    // bounding box: script fontlarda son harf dışarı taşabilir
    // son glyphın xMax'ını da kontrol et
    let bbMax = advW;
    try{
      // tüm metnin path bbox'ı
      const path = otFont.getPath(text, 0, 0, fsPx);
      const bb   = path.getBoundingBox();
      if(bb && bb.x2 > bbMax) bbMax = bb.x2;
      // taşma payı için biraz daha ekle (%3)
      bbMax = bbMax * 1.03;
    }catch(e){ /* bbox desteklenmiyor, advW kullan */ }

    return Math.max(advW, bbMax) / MM2PX;
  }

  // canvas fallback
  _cx.font = `${fsPx}px "${fontName}",serif`;
  const w   = _cx.measureText(text).width + lspPx*Math.max(text.length-1,0);
  return w / MM2PX;
}

/* ═══════════════════════════════════════════════
   FONT SIZE FIT
   maxFs sadece üst limit — eğer hedef ölçü büyükse
   maxFs'i aşabilir (maxFsHard=true ise geçmez)
═══════════════════════════════════════════════ */
function fitFs(text, targetWmm, maxFs, minFs, fontName, lsp=0, respectMax=false){
  // Önce maxFs ile sığıyor mu bak
  if(respectMax && measureMm(text, maxFs, fontName, lsp) <= targetWmm) return maxFs;
  if(respectMax){
    // maxFs'te sığmıyor, küçült
    let fs = maxFs;
    while(fs > minFs){ if(measureMm(text,fs,fontName,lsp)<=targetWmm) return fs; fs-=0.2; }
    return minFs;
  }
  // respectMax=false: hedef ölçüye tam sığdır (büyüyebilir)
  // Binary search: hedef genişliğe en yakın fs'i bul
  let lo = minFs, hi = Math.max(maxFs, targetWmm * 2); // üst limit genişletilebilir
  let best = minFs;
  for(let i=0;i<60;i++){
    const mid = (lo+hi)/2;
    const w   = measureMm(text, mid, fontName, lsp);
    if(w <= targetWmm){ best=mid; lo=mid; }
    else hi=mid;
    if(hi-lo < 0.02) break;
  }
  return best;
}

// Grup ölçekleme: uzun isim hedefi belirler, kısa isim aynı fs'de kalır
function groupFs(nameA, nameB, targetWmm, maxFs, minFs, fontName, lsp=0){
  const wA = measureMm(nameA, maxFs, fontName, lsp);
  const wB = measureMm(nameB, maxFs, fontName, lsp);
  const longer = wA >= wB ? nameA : nameB;
  return fitFs(longer, targetWmm, maxFs, minFs, fontName, lsp, false);
}

/* ═══════════════════════════════════════════════
   OPENTYPE → PATH
═══════════════════════════════════════════════ */
function otTextToPathData(text, xStartMm, baselineYMm, fsMm, fontName, lspMm=0){
  const otFont = getOtFont(fontName);
  if(!otFont) return {d:null, isPath:false, bbX1:0, bbX2:0, bbY1:0, bbY2:0};
  const fsPx  = fsMm  * MM2PX;
  const xPx   = xStartMm   * MM2PX;
  const yPx   = baselineYMm * MM2PX;
  const lspEm = lspMm > 0 ? (lspMm * MM2PX) / fsPx : 0;
  const path  = otFont.getPath(text, xPx, yPx, fsPx, {letterSpacing: lspEm});
  const d     = path.toPathData(3);
  let bb = {x1:xPx, y1:yPx-fsPx, x2:xPx+fsPx*text.length, y2:yPx};
  try{ const b=path.getBoundingBox(); if(b && isFinite(b.x1)) bb=b; }catch(e){}
  return {d: d||'', isPath:true, bbX1:bb.x1, bbX2:bb.x2, bbY1:bb.y1, bbY2:bb.y2};
}

/* ═══════════════════════════════════════════════
   SVG BUILDER — viewBox path gerçek bbox'ına göre
═══════════════════════════════════════════════ */
function makeSVG(wMm, hMm, elements, allPaths, pathBBoxes){
  // Eğer path bboxları varsa, gerçek içerik alanını hesapla
  let vx=0, vy=0, vw=wMm*MM2PX, vh=hMm*MM2PX;
  if(pathBBoxes && pathBBoxes.length){
    const x1 = Math.min(...pathBBoxes.map(b=>b.x1));
    const y1 = Math.min(...pathBBoxes.map(b=>b.y1));
    const x2 = Math.max(...pathBBoxes.map(b=>b.x2));
    const y2 = Math.max(...pathBBoxes.map(b=>b.y2));
    // Gerçek içerik boyutu
    const pad = 2; // px padding
    vx = x1 - pad;
    vy = y1 - pad;
    vw = (x2 - x1) + pad*2;
    vh = (y2 - y1) + pad*2;
    // mm cinsinden gerçek boyutlar
    wMm = vw / MM2PX;
    hMm = vh / MM2PX;
  }
  const comment = allPaths
    ? '<!-- KESIM HAZIR: tum elemanlar path/curve -->'
    : '<!-- UYARI: font yuklenmedi, text olarak kaldi -->';
  return {
    svg: `<svg xmlns="http://www.w3.org/2000/svg" `
      +`width="${wMm.toFixed(3)}mm" height="${hMm.toFixed(3)}mm" `
      +`viewBox="${vx.toFixed(2)} ${vy.toFixed(2)} ${vw.toFixed(2)} ${vh.toFixed(2)}">\n`
      +`${comment}\n`
      +elements.join('\n')
      +`\n</svg>`,
    wMm,
    hMm
  };
}

// Tek eleman üret (path veya text fallback)
function makeEl(text, xStartMm, baselineYMm, fsMm, fontName, fill, lspMm=0){
  const r = otTextToPathData(text, xStartMm, baselineYMm, fsMm, fontName, lspMm);
  if(r.isPath && r.d){
    return {
      el:`<path d="${r.d}" fill="${fill}"/>`,
      isPath:true,
      bb:{x1:r.bbX1, y1:r.bbY1, x2:r.bbX2, y2:r.bbY2}
    };
  }
  // fallback <text>
  const xPx=(xStartMm*MM2PX).toFixed(2);
  const yPx=(baselineYMm*MM2PX).toFixed(2);
  const fsPx=(fsMm*MM2PX).toFixed(2);
  const lsPx=(lspMm*MM2PX).toFixed(2);
  const esc=text.replace(/&/g,'&amp;').replace(/</g,'&lt;');
  return {
    el:`<text x="${xPx}" y="${yPx}" font-size="${fsPx}" font-family="${fontName},serif" fill="${fill}"${parseFloat(lsPx)?` letter-spacing="${lsPx}"`:''}>${esc}</text>`,
    isPath:false,
    bb:null
  };
}

/* ═══════════════════════════════════════════════
   ANA SVG ÜRETİM FONKSİYONU
═══════════════════════════════════════════════ */
function generateSVG(prod, names){
  const {gelin, damat, tarih} = names;
  const layout    = prod.layout    || 'side_date';
  const fontN     = prod.fontName  || '(Sistem Fontu — path üretilmez)';
  const fontD     = prod.fontDate  || '(Sistem Fontu — path üretilmez)';
  const fontS     = prod.fontSym   || '(Sistem Fontu — path üretilmez)';
  const maxFs     = prod.maxFs     || 14;
  const minFs     = prod.minFs     || 4;
  const lsp       = prod.letterSp  || 0;
  const symRatio  = (prod.symRatio || 60)/100;
  const dateRatio = (prod.dateRatio|| 55)/100;
  const symGap    = prod.symGap    || 2;
  const dateGap   = prod.dateGap   || 2;
  const stackGap  = prod.stackGap  || 2;
  const dateAlign = prod.dateAlign || 'center';
  const stackAlign= prod.stackAlign|| 'center';
  const symbol    = prod.symbol    || '&';
  const sizeMode  = prod.sizeMode  || 'w';
  const sizeVal   = prod.sizeVal   || 80;
  // Toggle'lar — eski şablonlarda undefined gelirse true kabul et
  const symbolEnabled = prod.symbolEnabled !== false;
  const dateEnabled   = prod.dateEnabled   !== false;

  let elements = [];
  let bboxes   = [];
  let allPaths = true;
  let wMm, hMm;

  function addEl(text, xStartMm, baselineYMm, fsMm, fontName, fill, lspMm=0){
    const r = makeEl(text, xStartMm, baselineYMm, fsMm, fontName, fill, lspMm);
    if(!r.isPath) allPaths = false;
    elements.push(r.el);
    if(r.bb) bboxes.push(r.bb);
  }

  if(layout === 'side_date'){
    const hasBoth = !!(gelin && damat);
    const nameA   = gelin||'İsim', nameB = damat||'';

    // ── DOĞRU ÖLÇÜ MANTIĞI ──
    // Hedef: toplam satır genişliği = sizeVal (mm)
    // Sembol genişliği orana göre sabit tutulur,
    // kalan alan isimler arasında paylaşılır.
    // Grup ölçekleme: uzun isim hedefi belirler, kısa isim aynı fs'de kalır.

    const useSymbol = hasBoth && symbolEnabled;
    const useTarih  = dateEnabled && !!tarih;

    let fs;
    if(sizeMode === 'h'){
      // Hedef Yükseklik modu: genişliği değil, toplam grup yüksekliğini sizeVal yapar.
      // side_date yüksekliği = isim satırı + opsiyonel tarih boşluğu + tarih satırı
      const heightUnit = 1.15 + (useTarih ? (dateRatio * 1.15) : 0);
      const fixedGap = useTarih ? dateGap : 0;
      fs = Math.max(minFs, (sizeVal - fixedGap) / heightUnit);
    } else if(hasBoth){
      const hiLimit = Math.max(maxFs, sizeVal * 1.5);
      let lo = minFs, hi = hiLimit, best = minFs;
      for(let i=0;i<60;i++){
        const mid   = (lo+hi)/2;
        const gWm   = measureMm(gelin, mid, fontN, lsp);
        const dWm   = measureMm(damat, mid, fontN, lsp);
        const symWm = useSymbol ? measureMm(symbol, mid*symRatio, fontS) : 0;
        const gapW  = useSymbol ? symGap*2+symWm : symGap;
        const total = gWm + gapW + dWm;
        if(total <= sizeVal){ best=mid; lo=mid; }
        else hi=mid;
        if(hi-lo < 0.02) break;
      }
      fs = best;
    } else {
      fs = fitFs(nameA||nameB, sizeVal, maxFs, minFs, fontN, lsp, false);
    }

    const symFs = fs * symRatio;
    const gW    = gelin ? measureMm(gelin,  fs, fontN, lsp) : 0;
    const dW    = damat ? measureMm(damat,  fs, fontN, lsp) : 0;
    const symW  = useSymbol ? measureMm(symbol, symFs, fontS) : 0;
    const rowW  = hasBoth
      ? gW + (useSymbol ? symGap+symW+symGap : symGap) + dW
      : gW||dW;

    const lineH  = fs * 1.15;
    const dfs    = fs * dateRatio;
    const dlineH = dfs * 1.15;

    wMm = rowW;
    hMm = lineH + (useTarih ? dateGap + dlineH : 0);

    const namesBase = lineH * 0.78;

    if(hasBoth){
      let x = 0;
      addEl(gelin, x, namesBase, fs, fontN, '#000000', lsp);
      x += gW;
      if(useSymbol){
        x += symGap;
        addEl(symbol, x, namesBase + fs*0.05, symFs, fontS, '#444444');
        x += symW + symGap;
      } else {
        x += symGap;
      }
      addEl(damat, x, namesBase, fs, fontN, '#000000', lsp);
    } else {
      addEl(nameA||nameB, 0, namesBase, fs, fontN, '#000000', lsp);
    }

    if(useTarih){
      const tW = measureMm(tarih, dfs, fontD);
      const dx = dateAlign==='center' ? (wMm-tW)/2
               : dateAlign==='right'  ? (wMm-tW) : 0;
      addEl(tarih, dx, lineH + dateGap + dlineH*0.78, dfs, fontD, '#555555');
    }

  } else if(layout === 'stack_date'){
    const hasB  = !!damat;
    const nameA = gelin||'İsim', nameB = damat||'';

    const useTarihS  = dateEnabled && !!tarih;
    const useSymbolS = hasB && symbolEnabled;

    // sizeMode='w': yazının en geniş satırı = sizeVal
    // sizeMode='h': toplam yükseklik = sizeVal (fs'i buna göre bul)
    let fs;
    if(sizeMode==='h'){
      // stack_date yüksekliği: isim satırları + varsa sembol satırı + varsa tarih satırı + sabit boşluklar
      const nameLines = 1 + (hasB ? 1 : 0);
      const symLines = useSymbolS ? symRatio : 0;
      const dateLines = useTarihS ? dateRatio : 0;
      const heightUnit = 1.15 * nameLines + 1.1 * symLines + 1.15 * dateLines;
      const fixedGaps = (hasB ? stackGap : 0) + (useSymbolS ? stackGap : 0) + (useTarihS ? dateGap : 0);
      fs = Math.max(minFs, (sizeVal - fixedGaps) / heightUnit);
    } else {
      // sizeMode='w': en uzun isim satırı = sizeVal
      if(hasB) fs = groupFs(nameA, nameB, sizeVal, maxFs, minFs, fontN, lsp);
      else     fs = fitFs(nameA, sizeVal, maxFs, minFs, fontN, lsp);
    }

    const symFs  = fs * symRatio;
    const wA     = measureMm(nameA, fs, fontN, lsp);
    const wB     = hasB ? measureMm(nameB, fs, fontN, lsp) : 0;
    const symWS  = useSymbolS ? measureMm(symbol, symFs, fontS) : 0;
    const symLineH = useSymbolS ? symFs * 1.1 : 0;
    const dfs    = fs * dateRatio;
    const wD     = useTarihS ? measureMm(tarih, dfs, fontD) : 0;
    const lineH  = fs * 1.15;
    const dlineH = dfs * 1.15;

    // Genişlik: en geniş satır (isimler + sembol da dahil)
    wMm = Math.max(wA, wB, symWS, wD);
    hMm = lineH
      + (useSymbolS ? stackGap + symLineH : 0)
      + (hasB ? (useSymbolS ? stackGap : stackGap) + lineH : 0)
      + (useTarihS ? dateGap + dlineH : 0);

    const aX = (w) => stackAlign==='center' ? (wMm-w)/2
                    : stackAlign==='right'  ? (wMm-w) : 0;

    let curBase = lineH * 0.78;
    addEl(nameA, aX(wA), curBase, fs, fontN, '#000000', lsp);

    if(useSymbolS){
      // Sembol isimler arasında ortalı
      curBase += lineH * 0.22 + stackGap + symLineH * 0.72;
      addEl(symbol, aX(symWS), curBase, symFs, fontS, '#444444');
    }

    if(hasB){
      curBase += (useSymbolS ? symLineH * 0.28 : lineH * 0.22) + stackGap + lineH * 0.78;
      addEl(nameB, aX(wB), curBase, fs, fontN, '#000000', lsp);
    }

    if(useTarihS){
      const daX = dateAlign==='center' ? (wMm-wD)/2
                : dateAlign==='right'  ? (wMm-wD) : 0;
      curBase += lineH * 0.22 + dateGap + dlineH * 0.78;
      addEl(tarih, daX, curBase, dfs, fontD, '#555555');
    }

  } else { // single
    const text  = gelin||damat||'İsim';
    const useTarihSingle = dateEnabled && !!tarih;
    const fs    = sizeMode === 'h'
      ? Math.max(minFs, (sizeVal - (useTarihSingle ? dateGap : 0)) / (1.15 + (useTarihSingle ? dateRatio * 1.15 : 0)))
      : fitFs(text, sizeVal, maxFs, minFs, fontN, lsp, false);
    const w     = measureMm(text, fs, fontN, lsp);
    const dfs   = fs * dateRatio;
    const wD    = tarih ? measureMm(tarih,dfs,fontD) : 0;
    const lineH = fs*1.15, dlineH=dfs*1.15;

    wMm = Math.max(w, wD);
    hMm = lineH + (useTarihSingle ? dateGap+dlineH : 0);

    addEl(text, 0, lineH*0.78, fs, fontN, '#000000', lsp);
    if(dateEnabled && tarih){
      const dx = dateAlign==='center'?(wMm-wD)/2:dateAlign==='right'?(wMm-wD):0;
      addEl(tarih, dx, lineH + dateGap + dlineH*0.78, dfs, fontD, '#555555');
    }
  }

  // makeSVG: path bboxları varsa viewBox'ı gerçek içeriğe göre ayarla (taşmayı önler)
  const built = makeSVG(wMm, hMm, elements, allPaths, bboxes.length ? bboxes : null);
  return {svg: built.svg, wMm: built.wMm, hMm: built.hMm, allPaths};
}

/* ═══════════════════════════════════════════════
   PNG ÜRETİMİ (baskı etiketleri)
═══════════════════════════════════════════════ */
function generatePNG(prod, names){
  const dpi=prod.dpi||300, scale=dpi/25.4;
  const w=Math.round(prod.pw*scale), h=Math.round(prod.ph*scale);
  const canvas=document.createElement('canvas');
  canvas.width=w;canvas.height=h;
  const ctx=canvas.getContext('2d');
  ctx.fillStyle='#fff';ctx.fillRect(0,0,w,h);
  ctx.strokeStyle='#d4af60';ctx.lineWidth=scale*0.8;
  ctx.strokeRect(scale*2,scale*2,w-scale*4,h-scale*4);
  const font=prod.pfontName||'serif';
  let nameFs=(prod.pmaxFs||10)*scale, minFs=(prod.pminFs||4)*scale;
  const fullName=names.gelin&&names.damat?`${names.gelin} & ${names.damat}`:names.gelin||names.damat||'İsim';
  const maxW=prod.pw*scale*0.85;
  while(nameFs>minFs){ctx.font=`500 ${nameFs}px "${font}",serif`;if(ctx.measureText(fullName).width<maxW) break;nameFs-=0.5;}
  ctx.font=`500 ${nameFs}px "${font}",serif`;
  ctx.fillStyle='#1a1a1a';ctx.textAlign='center';ctx.textBaseline='middle';
  ctx.fillText(fullName,w/2,prod.nameY*scale);
  if(names.tarih){ctx.font=`400 ${nameFs*0.65}px "${font}",serif`;ctx.fillStyle='#888';ctx.fillText(names.tarih,w/2,prod.dateY*scale);}
  return canvas.toDataURL('image/png');
}

/* ═══════════════════════════════════════════════
   ÜRÜN GRID
═══════════════════════════════════════════════ */
function renderProducts(){
  const grid=document.getElementById('productsGrid');
  const active=products.filter(p=>p.active);
  grid.innerHTML='';
  if(!active.length){grid.innerHTML='<div style="color:var(--t3);font-size:12px;padding:.5rem">Aktif ürün yok</div>';return;}
  active.forEach(p=>{
    const d=document.createElement('div');
    d.className='product-card'+(selectedProds.has(p.id)?' selected':'');
    d.innerHTML=`<span class="p-icon">${p.icon}</span><div class="p-name">${p.name}</div><div class="p-type">${p.type==='kesim'?'SVG/DXF Kesim':'PNG Baskı'}</div><div class="p-check"></div>`;
    d.onclick=()=>toggleProduct(p.id);
    grid.appendChild(d);
  });
  const c=selectedProds.size;
  document.getElementById('sel-count').textContent=c?`(${c} seçili)`:'';
  checkFontWarn();
}

function toggleProduct(id){
  selectedProds.has(id)?selectedProds.delete(id):selectedProds.add(id);
  renderProducts();
}

function checkFontWarn(){
  const w=document.getElementById('font-warn');
  if(!w) return;
  let needFont=false;
  selectedProds.forEach(id=>{
    const p=products.find(x=>x.id===id);
    if(p&&p.type==='kesim'){
      if(!fontLoaded(p.fontName)||!fontLoaded(p.fontDate)) needFont=true;
    }
  });
  w.style.display=needFont?'block':'none';
}

/* ═══════════════════════════════════════════════
   GENERATE ALL
═══════════════════════════════════════════════ */
function generateAll(){
  if(!selectedProds.size){showToast('Önce ürün seçin');return;}
  const names=getNames();
  if(!names.gelin&&!names.damat){showToast('En az bir isim girin');return;}

  const area=document.getElementById('outputArea');
  area.innerHTML='';
  generatedData=[];
  svgStore.clear();

  for(const id of selectedProds){
    const prod=products.find(p=>p.id===id);
    if(!prod) continue;
    const safeName=(names.gelin||'')+(names.damat?'_'+names.damat:'');
    const baseName=`${prod.name.replace(/\s+/g,'_')}_${safeName}`;

    const item=document.createElement('div');
    item.className='output-item';

    if(prod.type==='kesim'){
      const {svg,wMm,hMm,allPaths}=generateSVG(prod,names);

      // ÖNEMLİ:
      // Dosyaları Üret aşamasında gerçek kontur yapılmaz.
      // Böylece 3 ürün varsa 3 defa ağır kontur çalışmaz.
      // Tek parça kesim butonuna basınca, yerleşmiş tüm plan için 1 defa kontur sorulur ve uygulanır.
      generatedData.push({name:baseName, svgStr:svg, wMm, hMm, allPaths, prodId:id});

      const pathBadge=allPaths
        ?'<span class="path-status ok">✓ Path — Kesime Hazır</span>'
        :'<span class="path-status warn">⚠ Font eksik — text olarak</span>';

      const previewSvg=svg.replace('<svg ','<svg style="background:#fff;display:block" ');
      const uid = 'out_'+Date.now()+'_'+Math.random().toString(36).slice(2);

      item.innerHTML=`
        <div class="output-header">
          <span class="output-label">${prod.icon} ${prod.name} &nbsp; ${pathBadge}</span>
          <div style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:center">
            <span class="badge badge-svg">SVG</span>
            <span class="badge" style="background:var(--bg);color:var(--t2)">${wMm.toFixed(1)} × ${hMm.toFixed(1)} mm</span>
          </div>
        </div>
        <div class="output-preview" id="prev_${uid}">${previewSvg}</div>
        <div class="output-footer" style="flex-wrap:wrap;gap:.5rem">
          <button class="btn btn-secondary btn-sm" onclick="downloadFormat('${uid}','svg')">⬇ SVG</button>
          <button class="btn btn-secondary btn-sm" onclick="downloadFormat('${uid}','dxf')">⬇ DXF</button>
          <button class="btn btn-secondary btn-sm" onclick="downloadFormat('${uid}','png')">⬇ PNG</button>
          ${allPaths?`<button class="btn btn-sm" style="background:var(--grnd);color:var(--grn);border:1px solid var(--grnb)" onclick="unionAndRefresh('${uid}')">⊕ Kontur & Birleştir</button>`:''}
          <span class="hint">${wMm.toFixed(2)} × ${hMm.toFixed(2)} mm</span>
        </div>`;

      svgStore.set(uid, {svg, wMm, hMm, baseName});
      item.id = uid;

    } else {
      const pngUrl=generatePNG(prod,names);
      item.innerHTML=`
        <div class="output-header">
          <span class="output-label">${prod.icon} ${prod.name}</span>
          <span class="badge badge-png">PNG · ${prod.dpi} DPI</span>
        </div>
        <div class="output-preview"><img src="${pngUrl}" style="max-width:200px;border-radius:6px;border:1px solid var(--b1)"></div>
        <div class="output-footer">
          <a href="${pngUrl}" download="${baseName}.png" style="text-decoration:none"><button class="btn btn-secondary btn-sm">PNG İndir</button></a>
          <span class="hint">${prod.pw}×${prod.ph} mm · ${prod.dpi} DPI</span>
        </div>`;
    }
    area.appendChild(item);
  }

  const kb=document.getElementById('kaydet-btn');
  if(kb) kb.style.display='inline-flex';
  const cb=document.getElementById('combine-btn');
  if(cb) cb.style.display=generatedData.length?'inline-flex':'none';
  const fb=document.getElementById('compare-btn');
  if(fb) fb.style.display=generatedData.length?'inline-flex':'none';
  const combinedArea=document.getElementById('combinedOutputArea');
  if(combinedArea) combinedArea.innerHTML='';
  combinedCutLayout=null;
  showToast(`${selectedProds.size} ürün üretildi. Kontur tek parça kesimde sorulacak.`);
}


function addOutline(svgStr){
  if(!svgStr) return '';
  return String(svgStr)
    // Dolgu kesimde gereksiz; tüm pathleri ince siyah kesim hattına çevirir.
    .replace(/fill="[^"]*"/gi, 'fill="none"')
    .replace(/stroke="[^"]*"/gi, 'stroke="#000000"')
    .replace(/stroke-width="[^"]*"/gi, '')
    .replace(/vector-effect="[^"]*"/gi, '')
    .replace(/<path\b/gi, '<path stroke="#000000" stroke-width="0.1" vector-effect="non-scaling-stroke"');
}

/* ═══════════════════════════════════════════════
   TEK PARÇA KESİM PLANI — 135 MM SABİT GENİŞLİK
═══════════════════════════════════════════════ */
function combineLayout(items, options={}){
  const sheetWidthMm = Number(options.sheetWidthMm ?? 135);
  const gapMm        = Number(options.gapMm ?? 5);
  const marginMm     = Number(options.marginMm ?? 3);
  const allowRotate  = options.allowRotate !== false;
  const usableW      = sheetWidthMm - marginMm * 2;
  const BIG_H        = 100000;

  if(!Array.isArray(items) || !items.length) throw new Error('Yerleştirilecek SVG bulunamadı.');
  if(usableW <= 0) throw new Error('Kenar boşluğu kesim genişliğinden büyük olamaz.');

  const prepared = items.map((it, idx)=>{
    const w = Number(it.wMm), h = Number(it.hMm);
    if(!Number.isFinite(w) || !Number.isFinite(h) || w <= 0 || h <= 0){
      throw new Error(`${it.name || 'Ürün'} ölçüsü okunamadı.`);
    }
    const can0  = w <= usableW + 0.0001;
    const can90 = allowRotate && h <= usableW + 0.0001;
    if(!can0 && !can90){
      throw new Error(`${it.name || 'Ürün'} 135 mm alana sığmıyor. Ölçü: ${w.toFixed(1)} × ${h.toFixed(1)} mm`);
    }
    return {...it, _idx:idx, _area:w*h, _maxSide:Math.max(w,h)};
  });

  function orientations(it){
    const arr = [{rot:0, w:Number(it.wMm), h:Number(it.hMm)}];
    if(allowRotate && Math.abs(Number(it.wMm)-Number(it.hMm)) > 0.001){
      arr.push({rot:90, w:Number(it.hMm), h:Number(it.wMm)});
    }
    return arr.filter(o=>o.w <= usableW + 0.0001);
  }

  function rectsOverlap(a,b){
    return !(a.x+a.w <= b.x+0.0001 || b.x+b.w <= a.x+0.0001 || a.y+a.h <= b.y+0.0001 || b.y+b.h <= a.y+0.0001);
  }

  function splitRect(free, used){
    const out = [];
    // Sağ boşluk: yüksekliği serbest bırakıyoruz ki uzun/döndürülmüş parçalar sağ tarafa dikey oturabilsin.
    const rx = used.x + used.w + gapMm;
    if(rx < free.x + free.w - 0.0001){
      out.push({x:rx, y:free.y, w:(free.x+free.w)-rx, h:free.h});
    }
    // Alt boşluk: sadece kullanılan genişliğin altında açılır, böylece sağdaki uzun parça ile çakışmaz.
    const by = used.y + used.h + gapMm;
    if(by < free.y + free.h - 0.0001){
      out.push({x:free.x, y:by, w:used.w, h:(free.y+free.h)-by});
    }
    return out.filter(r=>r.w>0.2 && r.h>0.2);
  }

  function normalizeFreeRects(rects, placed){
    let arr = rects.filter(r=>r.w>0.2 && r.h>0.2 && r.x+r.w <= sheetWidthMm-marginMm+0.0001);
    // Yerleşmiş parçalarla çakışan boşlukları at.
    arr = arr.filter(r=>!placed.some(p=>rectsOverlap(r,{x:p.x,y:p.y,w:p.placedW,h:p.placedH})));
    // Birbirinin içinde kalan boşlukları temizle.
    arr = arr.filter((r,i)=>!arr.some((o,j)=>i!==j && r.x>=o.x-0.0001 && r.y>=o.y-0.0001 && r.x+r.w<=o.x+o.w+0.0001 && r.y+r.h<=o.y+o.h+0.0001));
    arr.sort((a,b)=>(a.y-b.y)||(a.x-b.x)||((a.w*a.h)-(b.w*b.h)));
    return arr.slice(0, 60); // güvenlik: aşırı çoğalmayı engelle
  }

  function greedyPack(order){
    let freeRects = [{x:marginMm, y:marginMm, w:usableW, h:BIG_H}];
    const placed = [];

    for(const it of order){
      let best = null;
      const ors = orientations(it);
      for(let fi=0; fi<freeRects.length; fi++){
        const fr = freeRects[fi];
        for(const o of ors){
          if(o.w > fr.w + 0.0001 || o.h > fr.h + 0.0001) continue;
          const x = fr.x, y = fr.y;
          const newMaxY = Math.max(placed.reduce((m,p)=>Math.max(m,p.y+p.placedH), marginMm), y+o.h);
          const leftoverW = fr.w - o.w;
          const score = newMaxY*100000 + y*1000 + leftoverW;
          if(!best || score < best.score){
            best = {fi, x, y, o, score};
          }
        }
      }
      if(!best) return null;
      const fr = freeRects[best.fi];
      const pl = {
        item:it, x:best.x, y:best.y, rot:best.o.rot,
        placedW:best.o.w, placedH:best.o.h,
        originalW:Number(it.wMm), originalH:Number(it.hMm)
      };
      const nextFree = splitRect(fr, {x:pl.x,y:pl.y,w:pl.placedW,h:pl.placedH});
      freeRects.splice(best.fi,1);
      freeRects.push(...nextFree);
      placed.push(pl);
      freeRects = normalizeFreeRects(freeRects, placed);
    }
    return placed;
  }

  // Küçük işlerde birkaç farklı sıra denenir. Böylece uzun kurdele gibi parçalar sağ boşluğa döndürülerek oturur.
  const orders = [];
  const pushOrder = arr => {
    const key = arr.map(x=>x._idx).join(',');
    if(!orders.some(o=>o.key===key)) orders.push({key, arr});
  };
  pushOrder([...prepared].sort((a,b)=>(b._area-a._area)||(b._maxSide-a._maxSide)));
  pushOrder([...prepared].sort((a,b)=>(b._maxSide-a._maxSide)||(b._area-a._area)));
  pushOrder([...prepared].sort((a,b)=>(b.hMm-a.hMm)||(b._area-a._area)));
  pushOrder([...prepared].sort((a,b)=>(b.wMm-a.wMm)||(b._area-a._area)));
  pushOrder([...prepared]);

  // Ürün sayısı azsa, en iyi sonucu bulmak için permütasyon da dene.
  if(prepared.length <= 7){
    const used = new Array(prepared.length).fill(false);
    const cur = [];
    function perm(){
      if(orders.length > 900) return;
      if(cur.length === prepared.length){ pushOrder(cur.slice()); return; }
      const sorted = prepared.map((x,i)=>({x,i})).sort((a,b)=>(b.x._area-a.x._area));
      for(const {x,i} of sorted){
        if(used[i]) continue;
        used[i]=true; cur.push(x); perm(); cur.pop(); used[i]=false;
        if(orders.length > 900) return;
      }
    }
    perm();
  }

  let placements = null;
  let bestHeight = Infinity;
  let bestWaste = Infinity;
  for(const o of orders){
    const p = greedyPack(o.arr);
    if(!p) continue;
    const h = Math.max(...p.map(x=>x.y+x.placedH)) + marginMm;
    const usedPartsAreaTmp = items.reduce((sum,it)=>sum + Number(it.wMm)*Number(it.hMm), 0);
    const wasteTmp = (sheetWidthMm*h) - usedPartsAreaTmp;
    if(h < bestHeight - 0.001 || (Math.abs(h-bestHeight)<0.001 && wasteTmp < bestWaste)){
      placements = p;
      bestHeight = h;
      bestWaste = wasteTmp;
    }
  }

  if(!placements || !placements.length) throw new Error('Parçalar yerleştirilemedi.');

  // Ekranda yukarıdan aşağı düzenli görünmesi için çıktı sırası konuma göre sıralanır.
  placements.sort((a,b)=>(a.y-b.y)||(a.x-b.x));

  const usedHeightMm = Math.max(...placements.map(p=>p.y+p.placedH)) + marginMm;
  const usedPartsArea = items.reduce((sum,it)=>sum + Number(it.wMm)*Number(it.hMm), 0);
  const sheetArea = sheetWidthMm * usedHeightMm;
  const wastePercent = sheetArea>0 ? Math.max(0, ((sheetArea-usedPartsArea)/sheetArea)*100) : 0;

  const svgParts = placements.map((p,i)=>{
    const inner = extractSvgInner(p.item.svgStr);
    const vb = getSvgViewBox(p.item.svgStr,p.item.wMm,p.item.hMm);
    const safeName = escapeXml(p.item.name || `parca-${i+1}`);

    const sx = Number.isFinite(p.originalW / vb.w) ? (p.originalW / vb.w) : (1 / MM2PX);
    const sy = Number.isFinite(p.originalH / vb.h) ? (p.originalH / vb.h) : (1 / MM2PX);

    let transform;
    if(p.rot === 90){
      transform = `translate(${(p.x + p.originalH).toFixed(3)},${p.y.toFixed(3)}) rotate(90) scale(${sx.toFixed(8)},${sy.toFixed(8)}) translate(${(-vb.x).toFixed(3)},${(-vb.y).toFixed(3)})`;
    }else{
      transform = `translate(${p.x.toFixed(3)},${p.y.toFixed(3)}) scale(${sx.toFixed(8)},${sy.toFixed(8)}) translate(${(-vb.x).toFixed(3)},${(-vb.y).toFixed(3)})`;
    }

    return `  <g id="cut_${i+1}" data-name="${safeName}" data-rotate="${p.rot}" transform="${transform}">
    ${inner}
  </g>`;
  });

  const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${sheetWidthMm.toFixed(3)}mm" height="${usedHeightMm.toFixed(3)}mm" viewBox="0 0 ${sheetWidthMm.toFixed(3)} ${usedHeightMm.toFixed(3)}">
`
    + `<!-- TEK PARCA KESIM: genislik ${sheetWidthMm}mm, bosluk ${gapMm}mm, kenar ${marginMm}mm -->
`
    + svgParts.join('\n')
    + `
</svg>`;

  return {svg, placements, rows:[], usedHeightMm, usedPartsArea, sheetArea, wastePercent, sheetWidthMm, gapMm, marginMm};
}

function extractSvgInner(svgStr){
  if(!svgStr) return '';
  const doc = new DOMParser().parseFromString(svgStr, 'image/svg+xml');
  const svg = doc.documentElement;
  if(!svg || svg.nodeName.toLowerCase() !== 'svg') return svgStr;
  return Array.from(svg.childNodes)
    .filter(n=>n.nodeType!==8)
    .map(n=>new XMLSerializer().serializeToString(n))
    .join('\\n');
}

function escapeXml(str){
  return String(str).replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

function hashStringFast(str){
  // Hızlı küçük hash: cache anahtarı için yeterli. Kripto amaçlı değildir.
  let h = 2166136261;
  for(let i=0; i<str.length; i++){
    h ^= str.charCodeAt(i);
    h = Math.imul(h, 16777619);
  }
  return (h >>> 0).toString(36);
}

function contourCacheKey(item, konturMm, mode){
  const mm = Number(konturMm || 0).toFixed(3);
  return [mode || 'fast', mm, Number(item.wMm).toFixed(3), Number(item.hMm).toFixed(3), hashStringFast(item.svgStr || '')].join('|');
}

function contourYield(){
  return new Promise(r=>setTimeout(r, 0));
}

function askContourValue(defaultValue=0.2){
  return new Promise(resolve=>{
    const modal = document.getElementById('contourModal');
    const input = document.getElementById('contourCustomInput');
    const okBtn = document.getElementById('contourOkBtn');
    const cancelBtn = document.getElementById('contourCancelBtn');
    const zeroBtn = document.getElementById('contourZeroBtn');
    const presets = Array.from(document.querySelectorAll('.contour-preset'));
    if(!modal || !input || !okBtn || !cancelBtn){
      const fallback = prompt('Kontur kalınlığı kaç mm olsun? Önerilen: 0.2', String(defaultValue));
      if(fallback === null) return resolve(null);
      return resolve(parseFloat(String(fallback).replace(',', '.')));
    }

    const setActive = (val)=>{
      input.value = String(val);
      presets.forEach(b=>b.classList.toggle('active', b.dataset.val === String(val)));
      input.focus();
      input.select();
    };

    let closed = false;
    const cleanup = ()=>{
      modal.classList.remove('show');
      okBtn.removeEventListener('click', onOk);
      cancelBtn.removeEventListener('click', onCancel);
      zeroBtn.removeEventListener('click', onZero);
      modal.removeEventListener('click', onBackdrop);
      document.removeEventListener('keydown', onKey);
      presets.forEach(b=>b.removeEventListener('click', onPreset));
    };
    const finish = (value)=>{
      if(closed) return;
      closed = true;
      cleanup();
      resolve(value);
    };
    const onOk = ()=>{
      const v = parseFloat(String(input.value).replace(',', '.'));
      if(!Number.isFinite(v) || v < 0){ showToast('Geçersiz kontur değeri'); return; }
      finish(v);
    };
    const onCancel = ()=>finish(null);
    const onZero = ()=>finish(0);
    const onBackdrop = (e)=>{ if(e.target === modal) finish(null); };
    const onKey = (e)=>{
      if(e.key === 'Escape') finish(null);
      if(e.key === 'Enter') onOk();
    };
    const onPreset = (e)=>setActive(e.currentTarget.dataset.val);

    presets.forEach(b=>b.addEventListener('click', onPreset));
    okBtn.addEventListener('click', onOk);
    cancelBtn.addEventListener('click', onCancel);
    zeroBtn.addEventListener('click', onZero);
    modal.addEventListener('click', onBackdrop);
    document.addEventListener('keydown', onKey);

    setActive(defaultValue);
    modal.classList.add('show');
    setTimeout(()=>{ input.focus(); input.select(); }, 50);
  });
}




async function prepareItemsForLayoutWithContour(konturMm){
  let itemsForLayout = generatedData;
  let konturApplied = false;

  if(konturMm > 0){
    showToast('Kontur bir kez hazırlanıyor, sonra dizilimler karşılaştırılacak...');
    await new Promise(r=>setTimeout(r,40));

    const contoured = [];
    for(let i=0; i<generatedData.length; i++){
      const item = generatedData[i];
      try{
        const cacheKey = contourCacheKey(item, konturMm, 'fast');
        let result = contourCache.get(cacheKey);
        if(!result){
          result = await mergePathsUnion(item.svgStr, item.wMm, item.hMm, konturMm, {exactCanvas:false, mode:'fast'});
          contourCache.set(cacheKey, result);
          if(contourCache.size > 80){
            const firstKey = contourCache.keys().next().value;
            contourCache.delete(firstKey);
          }
        }
        contoured.push({
          ...item,
          svgStr: result.svg,
          wMm: result.wMm,
          hMm: result.hMm,
          konturApplied: true
        });
        if(i % 2 === 0) await contourYield();
      }catch(e){
        console.warn('Ürün konturu oluşturulamadı, hızlı kesim hattı kullanılacak:', item.name, e);
        contoured.push({
          ...item,
          svgStr: addOutline(item.svgStr),
          konturApplied: false
        });
      }
    }
    itemsForLayout = contoured;
    konturApplied = contoured.some(x=>x.konturApplied === true);
  }else{
    itemsForLayout = generatedData.map(item=>({
      ...item,
      svgStr: addOutline(item.svgStr),
      konturApplied: false
    }));
  }
  return {itemsForLayout, konturApplied};
}

async function createFireCompareLayout(){
  if(!generatedData.length){ showToast('Önce Dosyaları Üret butonuna basın'); return; }

  const konturMm = await askContourValue(0.2);
  if(konturMm === null) return;
  if(!Number.isFinite(konturMm) || konturMm < 0){
    showToast('Geçersiz kontur değeri');
    return;
  }

  let prepared;
  try{
    prepared = await prepareItemsForLayoutWithContour(konturMm);
  }catch(e){
    showToast('Kontur hazırlığı başarısız: '+e.message);
    return;
  }

  const configs = [
    {name:'Standart 5mm / 3mm kenar', sheetWidthMm:135, gapMm:5, marginMm:3, allowRotate:true},
    {name:'Sıkı 4mm / 3mm kenar', sheetWidthMm:135, gapMm:4, marginMm:3, allowRotate:true},
    {name:'Sıkı 4mm / 2mm kenar', sheetWidthMm:135, gapMm:4, marginMm:2, allowRotate:true},
    {name:'Ekstra sıkı 3mm / 2mm kenar', sheetWidthMm:135, gapMm:3, marginMm:2, allowRotate:true},
    {name:'Standart 5mm / 2mm kenar', sheetWidthMm:135, gapMm:5, marginMm:2, allowRotate:true},
    {name:'Döndürmesiz kontrol', sheetWidthMm:135, gapMm:5, marginMm:3, allowRotate:false}
  ];

  showToast('Fire karşılaştırılıyor... 6 dizilim deneniyor.');
  await new Promise(r=>setTimeout(r,30));

  const results = [];
  for(const cfg of configs){
    try{
      const layout = combineLayout(prepared.itemsForLayout, cfg);
      layout.compareName = cfg.name;
      layout.compareGapMm = cfg.gapMm;
      layout.compareMarginMm = cfg.marginMm;
      layout.konturMm = konturMm;
      layout.konturApplied = konturMm > 0 && prepared.konturApplied;
      results.push(layout);
    }catch(e){
      console.warn('Dizilim denenemedi:', cfg.name, e.message);
    }
    await contourYield();
  }

  if(!results.length){
    showToast('Karşılaştırma başarısız: uygun dizilim bulunamadı');
    return;
  }

  results.sort((a,b)=>(a.usedHeightMm-b.usedHeightMm)||(a.wastePercent-b.wastePercent));
  const best = results[0];
  best.compareResults = results;
  combinedCutLayout = best;
  renderCombinedCutLayout(best);
  renderFireCompareSummary(best, results);
  showToast(`En iyi dizilim seçildi: ${best.usedHeightMm.toFixed(1)} mm · Fire %${best.wastePercent.toFixed(1)}`);
}

function renderFireCompareSummary(best, results){
  const box = document.getElementById('fireCompareSummary');
  if(!box) return;
  const rows = results.map((r,i)=>`
    <tr style="${i===0?'font-weight:700;color:var(--grn)':''}">
      <td style="padding:4px 6px;border-bottom:1px solid var(--b1)">${i===0?'🏆 ':''}${escapeXml(r.compareName||'Dizilim')}</td>
      <td style="padding:4px 6px;border-bottom:1px solid var(--b1);text-align:right">${r.usedHeightMm.toFixed(1)} mm</td>
      <td style="padding:4px 6px;border-bottom:1px solid var(--b1);text-align:right">%${r.wastePercent.toFixed(1)}</td>
      <td style="padding:4px 6px;border-bottom:1px solid var(--b1);text-align:right">${r.placements.filter(p=>p.rot===90).length}</td>
    </tr>`).join('');
  box.innerHTML = `
    <div style="margin-top:.5rem;padding:.65rem .8rem;background:var(--grnd);border:1px solid var(--grnb);border-radius:var(--r);font-size:12px;color:var(--t2)">
      <strong style="color:var(--grn)">🔥 Fire karşılaştırma sonucu:</strong>
      <span> En iyi: ${escapeXml(best.compareName||'Dizilim')} · ${best.usedHeightMm.toFixed(1)} mm · Fire %${best.wastePercent.toFixed(1)}</span>
      <table style="width:100%;border-collapse:collapse;margin-top:.45rem;font-size:11px">
        <thead><tr style="color:var(--t3)"><th style="text-align:left;padding:4px 6px">Dizilim</th><th style="text-align:right;padding:4px 6px">Yükseklik</th><th style="text-align:right;padding:4px 6px">Fire</th><th style="text-align:right;padding:4px 6px">Dönen</th></tr></thead>
        <tbody>${rows}</tbody>
      </table>
    </div>`;
}

async function createCombinedCutLayout(){
  if(!generatedData.length){ showToast('Önce Dosyaları Üret butonuna basın'); return; }

  const konturMm = await askContourValue(0.2);
  if(konturMm === null) return;
  if(!Number.isFinite(konturMm) || konturMm < 0){
    showToast('Geçersiz kontur değeri');
    return;
  }

  let itemsForLayout = generatedData;
  let konturApplied = false;

  // ÖNEMLİ AKIŞ:
  // Kontur final tek parça SVG üzerinde yapılırsa translate/rotate/scale transformları yüzünden bozulabiliyor.
  // Doğru çözüm: Tek parça butonuna basılınca, önce her ürün kendi orijinal koordinatında gerçek kontura çevrilir,
  // sonra akıllı yerleşim yapılır. Böylece hem hızlıdır hem de yerleşim bozulmaz.
  if(konturMm > 0){
    showToast('Ürün konturları hazırlanıyor... Pürüzsüz hızlı mod aktif.');
    await new Promise(r=>setTimeout(r,40));

    const contoured = [];
    for(let i=0; i<generatedData.length; i++){
      const item = generatedData[i];
      try{
        const cacheKey = contourCacheKey(item, konturMm, 'fast');
        let result = contourCache.get(cacheKey);
        if(!result){
          result = await mergePathsUnion(item.svgStr, item.wMm, item.hMm, konturMm, {exactCanvas:false, mode:'fast'});
          contourCache.set(cacheKey, result);
          // Cache şişmesin, son 80 sonuç yeter.
          if(contourCache.size > 80){
            const firstKey = contourCache.keys().next().value;
            contourCache.delete(firstKey);
          }
        }
        contoured.push({
          ...item,
          svgStr: result.svg,
          wMm: result.wMm,
          hMm: result.hMm,
          konturApplied: true
        });
        if(i % 2 === 0) await contourYield();
      }catch(e){
        console.warn('Ürün konturu oluşturulamadı, hızlı kesim hattı kullanılacak:', item.name, e);
        contoured.push({
          ...item,
          svgStr: addOutline(item.svgStr),
          konturApplied: false
        });
      }
    }
    itemsForLayout = contoured;
    konturApplied = contoured.some(x=>x.konturApplied === true);
  }else{
    itemsForLayout = generatedData.map(item=>({
      ...item,
      svgStr: addOutline(item.svgStr),
      konturApplied: false
    }));
  }

  let layout;
  try{
    layout = combineLayout(itemsForLayout, {sheetWidthMm:135, gapMm:5, marginMm:3, allowRotate:true});
  }catch(e){
    showToast('Tek parça kesim oluşturulamadı: '+e.message);
    return;
  }

  layout.konturMm = konturMm;
  layout.konturApplied = konturMm > 0 && konturApplied;
  combinedCutLayout = layout;
  renderCombinedCutLayout(layout);
  showToast(`Tek parça kesim hazır · ${layout.usedHeightMm.toFixed(1)} mm`);
}


function renderCombinedCutLayout(layout){
  const area=document.getElementById('combinedOutputArea');
  const uid='combined_cut_layout';
  svgStore.set(uid,{svg:layout.svg,wMm:layout.sheetWidthMm,hMm:layout.usedHeightMm,baseName:'tek-parca-kesim'});
  const rotatedCount=layout.placements.filter(p=>p.rot===90).length;
  const previewSvg=layout.svg.replace('<svg ','<svg style="background:#fff;display:block" ');
  area.innerHTML=`
    <div class="output-item" id="${uid}">
      <div class="output-header">
        <span class="output-label">🧩 Tek Parça Kesim Planı <span class="path-status ok">✓ 135 mm kesime hazır</span></span>
        <div style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:center">
          <span class="badge badge-svg">SVG</span>
          <span class="badge" style="background:var(--bg);color:var(--t2)">${layout.sheetWidthMm.toFixed(0)} × ${layout.usedHeightMm.toFixed(1)} mm</span>
        </div>
      </div>
      <div class="output-preview" id="prev_${uid}">${previewSvg}</div>
      <div class="output-footer" style="flex-wrap:wrap;gap:.5rem">
        <button class="btn btn-secondary btn-sm" onclick="downloadCombinedCutLayout()">⬇ Tek Parça SVG İndir</button>
        <button class="btn btn-secondary btn-sm" onclick="downloadFormat('${uid}','dxf')">⬇ DXF</button>
        <span class="path-status ok">${layout.konturMm>0 && layout.konturApplied ? `✓ Gerçek kontur ${layout.konturMm} mm` : `✓ Hızlı kesim hattı`}</span>
        <span class="hint">Yükseklik: ${layout.usedHeightMm.toFixed(2)} mm · Fire: ${layout.wastePercent.toFixed(1)}% · Dönen parça: ${rotatedCount}</span>
      </div>
    </div>
      <div id="fireCompareSummary"></div>
    </div>`;
}

function downloadCombinedCutLayout(){
  const store = svgStore.get('combined_cut_layout');
  if(!store){ showToast('Önce tek parça kesim oluşturun'); return; }
  triggerDownload(new Blob([store.svg],{type:'image/svg+xml'}), 'tek-parca-kesim.svg');
}

/* ═══════════════════════════════════════════════
   PROFESYONEL VEKTÖR KONTUR — CLIPPER UNION + OFFSET
═══════════════════════════════════════════════ */

async function unionAndRefresh(uid){
  const store = svgStore.get(uid);
  if(!store){ showToast('Veri bulunamadı'); return; }

  const konturMm = parseFloat(prompt(
    'Kontur kalınlığı (mm)?\n0 = sadece birleşmiş temiz sınır\n0.3 = 0.3mm dışa kontur\nÖnerilen: 0.2 - 0.6',
    '0.3'
  )||'0');

  if(isNaN(konturMm) || konturMm < 0){ showToast('Geçersiz değer'); return; }

  showToast('Vektör kontur hazırlanıyor...');
  await new Promise(r=>setTimeout(r,50));

  try{
    const result = await mergePathsUnion(store.svg, store.wMm, store.hMm, konturMm);
    svgStore.set(uid, {...store, svg:result.svg, wMm:result.wMm, hMm:result.hMm});
    if(uid === 'combined_cut_layout' && combinedCutLayout){
      combinedCutLayout.svg = result.svg;
      combinedCutLayout.usedHeightMm = result.hMm;
    }
    const prev = document.getElementById('prev_'+uid);
    if(prev) prev.innerHTML = result.svg.replace('<svg ','<svg style="background:#fff;display:block" ');
    showToast('✓ Temiz kesim hattı oluşturuldu'+(konturMm>0?` · ${konturMm}mm`:''));
  }catch(e){
    showToast('Hata: '+e.message);
    console.error(e);
  }
}

async function mergePathsUnion(svgStr, wMm, hMm, konturMm, options={}){
  if(typeof ClipperLib === 'undefined'){
    throw new Error('Clipper kütüphanesi yüklenemedi. Sayfayı yenileyin.');
  }

  const vb = getSvgViewBox(svgStr, wMm, hMm);
  // SVG user unit bazen px, bazen mm olabilir.
  // Tek parça kesim planında viewBox 0 0 135 ... olduğu için 1 user unit = 1 mm.
  // Tekil ürünlerde viewBox px tabanlıdır. Bu yüzden mm -> user unit dönüşümünü dinamik hesaplıyoruz.
  const unitPerMm = (wMm > 0 && vb.w > 0) ? (vb.w / wMm) : MM2PX;
  const konturSvg = konturMm * unitPerMm;
  const exactCanvas = options && options.exactCanvas === true;
  const padSvg = exactCanvas ? 0 : Math.max(3 * unitPerMm, konturSvg + (2 * unitPerMm));
  const outVb = {
    x: vb.x - padSvg, y: vb.y - padSvg,
    w: vb.w + padSvg * 2, h: vb.h + padSvg * 2
  };

  const qualityMode = (options && options.mode) || 'fast';
  const q = {
    // Pürüzsüz hızlı mod: önceki hız denemesinde sampleStepMm çok büyüktü, yuvarlak harflerde köşelenme yaptı.
    // Bu ayarlar 0.2mm konturda kıvrımları korur; cache sayesinde tekrar üretimde hız korunur.
    fast:     { scale: 800,  sampleStepMm: 0.030, cleanMm: 0.0030, finalCleanMm: 0.0022, arcTolMm: 0.010 },
    balanced: { scale: 1100, sampleStepMm: 0.022, cleanMm: 0.0022, finalCleanMm: 0.0016, arcTolMm: 0.007 },
    detail:   { scale: 1500, sampleStepMm: 0.014, cleanMm: 0.0014, finalCleanMm: 0.0010, arcTolMm: 0.004 }
  }[qualityMode] || { scale: 800, sampleStepMm: 0.030, cleanMm: 0.0030, finalCleanMm: 0.0022, arcTolMm: 0.010 };

  const SCALE = q.scale;
  const SAMPLE_STEP = Math.max(0.35, q.sampleStepMm * unitPerMm);

  const rawPolys = svgToClipperPolygons(svgStr, SAMPLE_STEP, SCALE);
  if(!rawPolys.length) throw new Error('Path bulunamadı');

  const cleaned = [];
  for(const p of rawPolys){
    if(p.length < 3) continue;
    const cp = ClipperLib.Clipper.CleanPolygon(p, Math.max(1, Math.round(q.cleanMm * unitPerMm * SCALE)));
    if(cp.length >= 3 && Math.abs(ClipperLib.Clipper.Area(cp)) > 5) cleaned.push(cp);
  }
  if(!cleaned.length) throw new Error('Temizlenecek alan bulunamadı');

  const c = new ClipperLib.Clipper();
  c.StrictlySimple = true;
  c.AddPaths(cleaned, ClipperLib.PolyType.ptSubject, true);
  const unionTree = new ClipperLib.PolyTree();
  c.Execute(
    ClipperLib.ClipType.ctUnion, unionTree,
    ClipperLib.PolyFillType.pftNonZero, ClipperLib.PolyFillType.pftNonZero
  );

  let unionPaths = ClipperLib.Clipper.PolyTreeToPaths(unionTree)
    .filter(p => p.length >= 3 && Math.abs(ClipperLib.Clipper.Area(p)) > 5);
  if(!unionPaths.length) throw new Error('Birleştirme sonucu boş');

  let finalPaths = unionPaths;
  if(konturSvg > 0){
    const co = new ClipperLib.ClipperOffset(2, Math.max(1, Math.round(q.arcTolMm * unitPerMm * SCALE)));
    co.AddPaths(unionPaths, ClipperLib.JoinType.jtRound, ClipperLib.EndType.etClosedPolygon);
    finalPaths = new ClipperLib.Paths();
    co.Execute(finalPaths, konturSvg * SCALE);
  }

  finalPaths = finalPaths
    .map(p => ClipperLib.Clipper.CleanPolygon(p, Math.max(1, Math.round(q.finalCleanMm * unitPerMm * SCALE))))
    .filter(p => p.length >= 3 && Math.abs(ClipperLib.Clipper.Area(p)) > 20);
  if(!finalPaths.length) throw new Error('Kontur oluşturulamadı');

  const d = clipperPathsToSvgD(finalPaths, SCALE);
  const nwMm = outVb.w / unitPerMm;
  const nhMm = outVb.h / unitPerMm;

  const outSvg = `<svg xmlns="http://www.w3.org/2000/svg" `
    +`width="${nwMm.toFixed(3)}mm" height="${nhMm.toFixed(3)}mm" `
    +`viewBox="${outVb.x.toFixed(3)} ${outVb.y.toFixed(3)} ${outVb.w.toFixed(3)} ${outVb.h.toFixed(3)}">\n`
    +`<!-- CLIPPER UNION: temiz kesim hattı -->\n`
    +`<path d="${d}" fill="none" stroke="#000000" stroke-width="0.12" `
    +`stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"/>\n`
    +`</svg>`;

  return {svg: outSvg, wMm: nwMm, hMm: nhMm};
}

function getSvgViewBox(svgStr, wMm, hMm){
  const m = svgStr.match(/viewBox="([^"]+)"/);
  if(m){
    const a = m[1].trim().split(/[\s,]+/).map(Number);
    if(a.length===4 && a.every(Number.isFinite)) return {x:a[0],y:a[1],w:a[2],h:a[3]};
  }
  return {x:0,y:0,w:wMm*MM2PX,h:hMm*MM2PX};
}

function svgToClipperPolygons(svgStr, stepUnit, scale){
  const parser = new DOMParser();
  const doc = parser.parseFromString(svgStr, 'image/svg+xml');
  const svgEl = doc.documentElement;
  if(!svgEl || svgEl.nodeName.toLowerCase() !== 'svg') return [];

  const host = document.createElement('div');
  host.style.cssText = 'position:absolute;left:-99999px;top:-99999px;width:1px;height:1px;overflow:hidden;visibility:hidden;pointer-events:none';

  const imported = document.importNode(svgEl, true);
  imported.removeAttribute('style');
  imported.style.visibility = 'hidden';
  imported.style.overflow = 'visible';
  host.appendChild(imported);
  document.body.appendChild(host);

  const polys = [];

  try{
    // ÖNEMLİ: Tek parça kesim planında path'ler <g transform="translate/rotate/scale"> içindedir.
    // Eski kod sadece d="..." değerini okuyordu, transformları yok sayıyordu.
    // Bu yüzden kontur alınca tüm parçalar eski koordinatına dönüp iç içe geçiyordu.
    // Burada path gerçek DOM içindeyken getCTM() ile translate/rotate/scale dahil gerçek konumu örneklenir.
    const sourcePaths = Array.from(imported.querySelectorAll('path'));

    for(const originalPath of sourcePaths){
      const fullD = originalPath.getAttribute('d');
      if(!fullD) continue;

      // Bir path içinde birden fazla M varsa bunları ayrı poligon gibi işle.
      // Harflerin iç boşlukları ve ayrı çizgileri birbirine düz çizgiyle bağlanmasın.
      const subDs = fullD.match(/[Mm][^Mm]*/g) || [fullD];
      const parent = originalPath.parentNode;

      for(const subD of subDs){
        const path = originalPath.cloneNode(false);
        path.setAttribute('d', subD.trim());
        path.setAttribute('fill', originalPath.getAttribute('fill') || '#000');
        path.setAttribute('stroke', originalPath.getAttribute('stroke') || 'none');
        path.style.visibility = 'hidden';
        parent.insertBefore(path, originalPath);

        let len = 0;
        try{ len = path.getTotalLength(); }catch(e){ len = 0; }
        if(!isFinite(len) || len <= 0){ path.remove(); continue; }

        const m = path.getCTM();
        if(!m){ path.remove(); continue; }

        const n = Math.max(18, Math.ceil(len / Math.max(stepUnit, 0.02)));
        const poly = [];
        let lastX = null, lastY = null;

        for(let i=0;i<n;i++){
          const localPt = path.getPointAtLength((len * i) / n);
          const pt = localPt.matrixTransform(m);
          const x = Math.round(pt.x * scale);
          const y = Math.round(pt.y * scale);
          if(lastX === x && lastY === y) continue;
          poly.push({X:x,Y:y});
          lastX = x; lastY = y;
        }

        path.remove();
        if(poly.length >= 3) polys.push(poly);
      }
    }
  }finally{
    host.remove();
  }

  return polys;
}

function clipperPathsToSvgD(paths, scale){
  return paths.map(poly=>{
    if(!poly||poly.length<3) return '';
    let d='';
    for(let i=0;i<poly.length;i++){
      d+=(i===0?'M':'L')+(poly[i].X/scale).toFixed(3)+' '+(poly[i].Y/scale).toFixed(3)+' ';
    }
    return d+'Z';
  }).filter(Boolean).join(' ');
}

/* ═══════════════════════════════════════════════
   FORMAT İNDİRME
═══════════════════════════════════════════════ */
function downloadFormat(uid, fmt){
  const store = svgStore.get(uid);
  if(!store){ showToast('Veri bulunamadı'); return; }
  const svgStr  = store.svg;
  const wMm     = store.wMm;
  const hMm     = store.hMm;
  const baseName= store.baseName || 'uretim';

  if(fmt==='svg'){
    triggerDownload(new Blob([svgStr],{type:'image/svg+xml'}), baseName+'.svg');
  } else if(fmt==='dxf'){
    const dxf = buildDXF(svgStr, wMm, hMm);
    triggerDownload(new Blob([dxf],{type:'application/dxf'}), baseName+'.dxf');
  } else if(fmt==='png'){
    svgToPng(svgStr, wMm, hMm, 300).then(blob=>{
      triggerDownload(blob, baseName+'.png');
    });
  }
}

function triggerDownload(blob, filename){
  const url = URL.createObjectURL(blob);
  const a   = document.createElement('a');
  a.href    = url;
  a.download= filename;
  a.click();
  setTimeout(()=>URL.revokeObjectURL(url), 1000);
}

/* ═══════════════════════════════════════════════
   SVG → PNG (yüksek çözünürlük)
═══════════════════════════════════════════════ */
function svgToPng(svgStr, wMm, hMm, dpi){
  return new Promise((resolve)=>{
    const scale  = dpi / 25.4; // px per mm at given DPI
    const wPx    = Math.round(wMm * scale);
    const hPx    = Math.round(hMm * scale);
    const canvas = document.createElement('canvas');
    canvas.width = wPx; canvas.height = hPx;
    const ctx    = canvas.getContext('2d');
    ctx.fillStyle= '#ffffff';
    ctx.fillRect(0,0,wPx,hPx);

    // SVG'yi doğru boyuta ölçeklendir
    const scaledSvg = svgStr
      .replace(/width="[^"]*mm"/, `width="${wPx}px"`)
      .replace(/height="[^"]*mm"/, `height="${hPx}px"`);

    const blob = new Blob([scaledSvg],{type:'image/svg+xml'});
    const url  = URL.createObjectURL(blob);
    const img  = new Image();
    img.onload = ()=>{
      ctx.drawImage(img,0,0,wPx,hPx);
      URL.revokeObjectURL(url);
      canvas.toBlob(b=>resolve(b),'image/png');
    };
    img.onerror= ()=>{ URL.revokeObjectURL(url); canvas.toBlob(b=>resolve(b),'image/png'); };
    img.src = url;
  });
}

/* ═══════════════════════════════════════════════
   SVG PATH → DXF (R12, LWPOLYLINE)
═══════════════════════════════════════════════ */
function buildDXF(svgStr, wMm, hMm){
  const pathRe = /d="([^"]+)"/g;
  let m, allD=[];
  while((m=pathRe.exec(svgStr))!==null) allD.push(m[1]);
  if(!allD.length) return '';

  let dxf = '0\nSECTION\n2\nHEADER\n9\n$INSUNITS\n70\n4\n0\nENDSEC\n0\nSECTION\n2\nENTITIES\n';

  for(const d of allD){
    const pts = samplePath(d, 1.5); // her 1.5px'de nokta
    if(pts.length<2) continue;
    // Y eksenini çevir (DXF'de Y yukarı doğru)
    const dxfPts = pts.map(([x,y])=>[x/MM2PX, hMm - y/MM2PX]);
    dxf += `0\nLWPOLYLINE\n8\n0\n70\n1\n90\n${dxfPts.length}\n`;
    for(const [x,y] of dxfPts) dxf += `10\n${x.toFixed(4)}\n20\n${y.toFixed(4)}\n30\n0.0\n`;
  }

  dxf += '0\nENDSEC\n0\nEOF\n';
  return dxf;
}

function samplePath(d, stepPx){
  const cmds = parsePath(d);
  const pts  = [];
  let cx=0,cy=0,sx=0,sy=0,px=0,py=0;
  for(const c of cmds){
    if(c.t==='M'){cx=c.x;cy=c.y;sx=cx;sy=cy;pts.push([cx,cy]);}
    else if(c.t==='L'){sampleLine(cx,cy,c.x,c.y,stepPx,pts);cx=c.x;cy=c.y;}
    else if(c.t==='C'){sampleCubic(cx,cy,c.x1,c.y1,c.x2,c.y2,c.x,c.y,stepPx,pts);px=c.x2;py=c.y2;cx=c.x;cy=c.y;}
    else if(c.t==='S'){const rx=2*cx-px,ry=2*cy-py;sampleCubic(cx,cy,rx,ry,c.x1,c.y1,c.x,c.y,stepPx,pts);px=c.x1;py=c.y1;cx=c.x;cy=c.y;}
    else if(c.t==='Q'){sampleQuad(cx,cy,c.x1,c.y1,c.x,c.y,stepPx,pts);px=c.x1;py=c.y1;cx=c.x;cy=c.y;}
    else if(c.t==='Z'){sampleLine(cx,cy,sx,sy,stepPx,pts);cx=sx;cy=sy;}
  }
  return pts;
}

function sampleLine(x0,y0,x1,y1,step,pts){
  const len=Math.hypot(x1-x0,y1-y0),n=Math.max(1,Math.ceil(len/step));
  for(let i=1;i<=n;i++) pts.push([x0+(x1-x0)*i/n, y0+(y1-y0)*i/n]);
}
function sampleCubic(x0,y0,x1,y1,x2,y2,x3,y3,step,pts){
  const len=Math.hypot(x3-x0,y3-y0)*1.5,n=Math.max(2,Math.ceil(len/step));
  for(let i=1;i<=n;i++){const t=i/n,mt=1-t;pts.push([mt**3*x0+3*mt**2*t*x1+3*mt*t**2*x2+t**3*x3,mt**3*y0+3*mt**2*t*y1+3*mt*t**2*y2+t**3*y3]);}
}
function sampleQuad(x0,y0,x1,y1,x2,y2,step,pts){
  const len=Math.hypot(x2-x0,y2-y0)*1.2,n=Math.max(2,Math.ceil(len/step));
  for(let i=1;i<=n;i++){const t=i/n,mt=1-t;pts.push([mt**2*x0+2*mt*t*x1+t**2*x2,mt**2*y0+2*mt*t*y1+t**2*y2]);}
}

function parsePath(d){
  const cmds=[],re=/([MmLlCcSsQqZz])([^MmLlCcSsQqZz]*)/g;
  let m;
  while((m=re.exec(d))!==null){
    const T=m[1].toUpperCase(),rel=m[1]!==T;
    const ns=m[2].trim().split(/[\s,]+/).map(Number).filter(n=>!isNaN(n));
    if(T==='M'&&ns.length>=2) cmds.push({t:'M',x:ns[0],y:ns[1]});
    else if(T==='L'&&ns.length>=2) cmds.push({t:'L',x:ns[0],y:ns[1]});
    else if(T==='C'&&ns.length>=6) cmds.push({t:'C',x1:ns[0],y1:ns[1],x2:ns[2],y2:ns[3],x:ns[4],y:ns[5]});
    else if(T==='S'&&ns.length>=4) cmds.push({t:'S',x1:ns[0],y1:ns[1],x:ns[2],y:ns[3]});
    else if(T==='Q'&&ns.length>=4) cmds.push({t:'Q',x1:ns[0],y1:ns[1],x:ns[2],y:ns[3]});
    else if(T==='Z') cmds.push({t:'Z'});
  }
  return cmds;
}

function clearOutputs(){
  document.getElementById('outputArea').innerHTML='';
  const combinedArea=document.getElementById('combinedOutputArea'); if(combinedArea) combinedArea.innerHTML='';
  selectedProds.clear();
  generatedData=[];
  combinedCutLayout=null;
  svgStore.clear();
  const kb=document.getElementById('kaydet-btn');if(kb)kb.style.display='none';
  const cb=document.getElementById('combine-btn');if(cb)cb.style.display='none';
  const fb=document.getElementById('compare-btn');if(fb)fb.style.display='none';
  renderProducts();
}

/* ═══════════════════════════════════════════════
   SİPARİŞE KAYDET
═══════════════════════════════════════════════ */
async function dosyalariKaydet(){
  if(!generatedData.length){showToast('Önce dosya üretin');return;}
  let ok=0;
  for(const item of generatedData){
    const svgBlob=new Blob([item.svgStr],{type:'image/svg+xml'});
    const fd=new FormData();
    fd.append('siparis_no',URL_SNO);
    fd.append('dosya',svgBlob,item.name+'.svg');
    fd.append('urun_adi',item.name);
    fd.append('urun_tipi','svg');
    try{const r=await fetch('kaydet.php',{method:'POST',body:fd});const d=await r.json();if(!d.hata)ok++;}catch(e){}
  }
  showToast(ok>0?`${ok} dosya kaydedildi`:'Kayıt başarısız');
}

/* ═══════════════════════════════════════════════
   ŞABLON CRUD
═══════════════════════════════════════════════ */
function renderTemplates(){
  const list=document.getElementById('templatesList');
  const items=products.filter(p=>filterType==='all'||p.type===filterType);
  if(!items.length){list.innerHTML='<div style="color:var(--t3);font-size:13px;padding:.5rem">Şablon bulunamadı</div>';return;}
  list.innerHTML=items.map(p=>`
    <div class="template-card">
      <span style="font-size:20px">${p.icon}</span>
      <div class="template-info">
        <div class="template-name"><span class="status-dot ${p.active?'dot-green':'dot-gray'}"></span>${p.name}</div>
        <div class="template-meta">${p.cat} · ${p.type==='kesim'?`SVG/DXF · ${p.layout||''} · ${p.sizeVal||'?'}mm`:`PNG · ${p.pw}×${p.ph}mm`}</div>
      </div>
      <div class="template-actions">
        <button class="icon-btn" onclick="editTemplate('${p.id}')" title="Düzenle">✏️</button>
        <button class="icon-btn" onclick="toggleActive('${p.id}')" title="${p.active?'Pasife al':'Aktife al'}">${p.active?'⏸':'▶'}</button>
        <button class="icon-btn" onclick="copyTemplate('${p.id}')" title="Kopyala">⧉</button>
        <button class="icon-btn" onclick="deleteTemplate('${p.id}')" title="Sil" style="color:var(--red);border-color:var(--redb)">🗑</button>
      </div>
    </div>`).join('');
}

function filterTemplates(type,el){
  filterType=type;
  document.querySelectorAll('.tab-bar .tab').forEach(t=>t.classList.remove('active'));
  el.classList.add('active');renderTemplates();
}

function toggleActive(id){
  const p=products.find(x=>x.id===id);
  if(p){p.active=!p.active;saveProducts();renderTemplates();renderProducts();}
}

function copyTemplate(id){
  const p=products.find(x=>x.id===id);if(!p)return;
  const copy={...p,id:'p_'+Date.now(),name:p.name+' (Kopya)',active:false};
  products.push(copy);saveProducts();renderTemplates();renderProducts();showToast('Kopyalandı');
}

function deleteTemplate(id){
  const p=products.find(x=>x.id===id);
  if(!p)return;
  if(!confirm(`"${p.name}" şablonunu silmek istiyor musunuz?`))return;
  products=products.filter(x=>x.id!==id);
  saveProducts();renderTemplates();renderProducts();
  showToast(`"${p.name}" silindi`);
}

function deleteCurrentTemplate(){
  const id=document.getElementById('editing-id').value;if(!id)return;
  if(!confirm('Bu şablonu silmek istiyor musunuz?'))return;
  products=products.filter(p=>p.id!==id);
  saveProducts();renderTemplates();renderProducts();
  showPage('sablonlar',document.querySelectorAll('.nav-item')[1]);showToast('Silindi');
}

/* ═══════════════════════════════════════════════
   FORM
═══════════════════════════════════════════════ */
function onTypeChange(){
  const t=document.getElementById('f-type').value;
  document.getElementById('kesim-panel').style.display=t==='kesim'?'block':'none';
  document.getElementById('baski-panel').style.display=t==='baski'?'block':'none';
}
function onLayoutChange(){
  const l = document.getElementById('f-layout')?.value || 'side_date';
  const stackPanel = document.getElementById('stack-panel');
  const descEl     = document.getElementById('layout-desc');
  // stack-panel: sadece stack_date'de görünür
  if(stackPanel) stackPanel.style.display = (l==='stack_date') ? 'block' : 'none';
  if(descEl)     descEl.innerHTML = LAYOUT_DESC[l]||'';
  // Sembol toggle: single modda sembol anlamsız, gizle
  const symEnabledEl = document.getElementById('f-symbol-enabled');
  if(l==='single' && symEnabledEl){
    symEnabledEl.checked = false;
    onSymbolToggle();
    symEnabledEl.closest('label').style.opacity='0.4';
    symEnabledEl.disabled = true;
  } else if(symEnabledEl){
    symEnabledEl.closest('label').style.opacity='1';
    symEnabledEl.disabled = false;
  }
}

function onSymbolToggle(){
  const on = document.getElementById('f-symbol-enabled')?.checked;
  const settings = document.getElementById('symbol-settings');
  if(settings) settings.style.display = on ? 'block' : 'none';
}

function onDateToggle(){
  const on = document.getElementById('f-date-enabled')?.checked;
  const settings = document.getElementById('date-settings');
  if(settings) settings.style.display = on ? 'block' : 'none';
}
function onSizeModeChange(){
  document.getElementById('f-size-calc-label').textContent=
    document.getElementById('f-size-mode').value==='w'?'Yükseklik':'Genişlik';
}
function buildSymbolGrid(){
  document.getElementById('symbolGrid').innerHTML=
    SYMBOLS.map(s=>`<button class="sym-btn" onclick="pickSymbol('${s}',this)">${s}</button>`).join('');
}
function pickSymbol(s,btn){
  document.getElementById('f-symbol').value=s;
  document.querySelectorAll('.sym-btn').forEach(b=>b.classList.remove('active'));
  btn.classList.add('active');livePreview();
}

function readFormToProd(){
  return{
    type:'kesim',
    layout:document.getElementById('f-layout')?.value||'side_date',
    sizeMode:document.getElementById('f-size-mode')?.value||'w',
    sizeVal:parseFloat(document.getElementById('f-size-val')?.value)||80,
    symbolEnabled: document.getElementById('f-symbol-enabled')?.checked ?? true,
    symbol:document.getElementById('f-symbol')?.value||'&',
    symRatio:parseInt(document.getElementById('f-sym-ratio')?.value)||60,
    symGap:parseFloat(document.getElementById('f-sym-gap')?.value)||2,
    nameGap:parseFloat(document.getElementById('f-name-gap')?.value)||3,
    stackGap:parseFloat(document.getElementById('f-stack-gap')?.value)||2,
    stackAlign:document.getElementById('f-stack-align')?.value||'center',
    dateEnabled: document.getElementById('f-date-enabled')?.checked ?? true,
    dateRatio:parseInt(document.getElementById('f-date-ratio')?.value)||55,
    dateGap:parseFloat(document.getElementById('f-date-gap')?.value)||2,
    dateAlign:document.getElementById('f-date-align')?.value||'center',
    fontName:document.getElementById('f-font-name')?.value||'(Sistem Fontu — path üretilmez)',
    fontDate:document.getElementById('f-font-date')?.value||'(Sistem Fontu — path üretilmez)',
    fontSym:document.getElementById('f-font-sym')?.value||'(Sistem Fontu — path üretilmez)',
    maxFs:parseFloat(document.getElementById('f-max-fs')?.value)||14,
    minFs:parseFloat(document.getElementById('f-min-fs')?.value)||4,
    letterSp:parseFloat(document.getElementById('f-letter-sp')?.value)||0,
  };
}

function livePreview(){
  const box=document.getElementById('livePreviewBox');
  const info=document.getElementById('preview-info');
  if(!box) return;
  if(document.getElementById('f-type')?.value!=='kesim'){
    box.innerHTML='<span style="color:var(--t3);font-size:12px">PNG önizleme üretimde görünür</span>';return;
  }
  const g=toTitleCase((document.getElementById('prev-gelin')?.value||'Tuğçe').trim());
  const d=toTitleCase((document.getElementById('prev-damat')?.value||'Oğuz').trim());
  const t=(document.getElementById('prev-tarih')?.value||'30.05.2026').trim();
  try{
    const{svg,wMm,hMm,allPaths}=generateSVG(readFormToProd(),{gelin:g,damat:d,tarih:t});
    const previewSvg=svg.replace('<svg ','<svg style="background:#fff;display:block" ');
    box.innerHTML=previewSvg;
    if(info) info.textContent=`${wMm.toFixed(1)} mm × ${hMm.toFixed(1)} mm  ${allPaths?'✓ path — kesime hazır':'⚠ font yüklü değil'}`;
    const calcEl=document.getElementById('f-size-calc');
    if(calcEl) calcEl.textContent=readFormToProd().sizeMode==='w'?`≈ ${hMm.toFixed(1)} mm`:`≈ ${wMm.toFixed(1)} mm`;
  }catch(e){
    box.innerHTML=`<span style="color:var(--t3);font-size:12px">Hata: ${e.message}</span>`;
  }
}

function saveTemplate(){
  const name=document.getElementById('f-name').value.trim();
  if(!name){showToast('Ürün adı girin');return;}
  const type=document.getElementById('f-type').value;
  const editId=document.getElementById('editing-id').value.trim();

  let prod;
  if(editId){
    prod=products.find(p=>p.id===editId);
    if(!prod){showToast('Şablon bulunamadı, yeni ekleniyor');prod={id:editId};products.push(prod);}
  } else {
    prod={id:'p_'+Date.now()};
    products.push(prod);
  }
  prod.name=name;prod.icon=document.getElementById('f-icon').value||'📄';
  prod.type=type;prod.cat=document.getElementById('f-cat').value;
  prod.active=document.getElementById('f-status').value==='aktif';
  if(type==='kesim'){
    Object.assign(prod,readFormToProd());
    prod.name=name;prod.icon=prod.icon;prod.type=type;prod.cat=prod.cat;prod.active=prod.active;
  }else{
    prod.pw=parseFloat(document.getElementById('f-pw').value)||60;
    prod.ph=parseFloat(document.getElementById('f-ph').value)||40;
    prod.nameY=parseFloat(document.getElementById('f-ny').value)||15;
    prod.dateY=parseFloat(document.getElementById('f-dy').value)||25;
    prod.dpi=parseInt(document.getElementById('f-dpi').value)||300;
    prod.copies=parseInt(document.getElementById('f-copies').value)||1;
    prod.pfontName=document.getElementById('f-pfont-name').value||'serif';
    prod.pmaxFs=parseFloat(document.getElementById('f-pmax-fs').value)||10;
    prod.pminFs=parseFloat(document.getElementById('f-pmin-fs').value)||4;
  }
  saveProducts();renderProducts();renderTemplates();
  showPage('sablonlar',document.querySelectorAll('.nav-item')[1]);
  showToast(editId?'Güncellendi':'Şablon eklendi');
}

function editTemplate(id){
  const p=products.find(x=>x.id===id);if(!p)return;
  document.getElementById('form-title').textContent='Şablon Düzenle';
  document.getElementById('editing-id').value=id;
  document.getElementById('del-btn').style.display='';
  document.getElementById('f-name').value=p.name;
  document.getElementById('f-icon').value=p.icon||'📄';
  document.getElementById('f-type').value=p.type;
  document.getElementById('f-cat').value=p.cat;
  document.getElementById('f-status').value=p.active?'aktif':'pasif';
  onTypeChange();
  if(p.type==='kesim'){
    document.getElementById('f-layout').value=p.layout||'side_date';
    document.getElementById('f-size-mode').value=p.sizeMode||'w';
    document.getElementById('f-size-val').value=p.sizeVal||80;
    document.getElementById('f-symbol').value=p.symbol||'&';
    const symEnabled = p.symbolEnabled !== false;
    document.getElementById('f-symbol-enabled').checked = symEnabled;
    onSymbolToggle();
    document.getElementById('f-sym-ratio').value=p.symRatio||60;
    document.getElementById('f-sym-ratio-val').textContent=(p.symRatio||60)+'%';
    document.getElementById('f-sym-gap').value=p.symGap||2;
    document.getElementById('f-name-gap').value=p.nameGap||3;
    document.getElementById('f-stack-gap').value=p.stackGap||2;
    document.getElementById('f-stack-align').value=p.stackAlign||'center';
    const dtEnabled = p.dateEnabled !== false;
    document.getElementById('f-date-enabled').checked = dtEnabled;
    onDateToggle();
    document.getElementById('f-date-ratio').value=p.dateRatio||55;
    document.getElementById('f-date-ratio-val').textContent=(p.dateRatio||55)+'%';
    document.getElementById('f-date-gap').value=p.dateGap||2;
    document.getElementById('f-date-align').value=p.dateAlign||'center';
    document.getElementById('f-font-name').value=p.fontName||'';
    document.getElementById('f-font-date').value=p.fontDate||'';
    document.getElementById('f-font-sym').value=p.fontSym||'';
    document.getElementById('f-max-fs').value=p.maxFs||14;
    document.getElementById('f-min-fs').value=p.minFs||4;
    document.getElementById('f-letter-sp').value=p.letterSp||0;
    onLayoutChange();onSizeModeChange();
  }else{
    document.getElementById('f-pw').value=p.pw||60;
    document.getElementById('f-ph').value=p.ph||40;
    document.getElementById('f-ny').value=p.nameY||15;
    document.getElementById('f-dy').value=p.dateY||25;
    document.getElementById('f-dpi').value=p.dpi||300;
    document.getElementById('f-copies').value=p.copies||1;
    document.getElementById('f-pfont-name').value=p.pfontName||'';
    document.getElementById('f-pmax-fs').value=p.pmaxFs||10;
    document.getElementById('f-pmin-fs').value=p.pminFs||4;
  }
  livePreview();
  onLayoutChange(); // showPage öncesi bir kez daha — panel görünürlüğü garantile
  showPage('yeni-sablon', document.querySelectorAll('.nav-item')[2], true); // skipReset!
}

function resetForm(){
  document.getElementById('form-title').textContent='Yeni Şablon';
  document.getElementById('editing-id').value='';
  document.getElementById('del-btn').style.display='none';
  document.getElementById('f-name').value='';
  document.getElementById('f-icon').value='💐';
  document.getElementById('f-type').value='kesim';
  document.getElementById('f-layout').value='side_date';
  document.getElementById('f-size-mode').value='w';
  document.getElementById('f-size-val').value='80';
  document.getElementById('f-symbol').value='&';
  document.getElementById('f-symbol-enabled').checked=true; onSymbolToggle();
  document.getElementById('f-date-enabled').checked=true; onDateToggle();
  document.getElementById('f-sym-ratio').value='60';document.getElementById('f-sym-ratio-val').textContent='60%';
  document.getElementById('f-date-ratio').value='55';document.getElementById('f-date-ratio-val').textContent='55%';
  onTypeChange();onLayoutChange();onSizeModeChange();livePreview();
}

/* ═══════════════════════════════════════════════
   DB — LOAD / SAVE
═══════════════════════════════════════════════ */
function defaultProducts(){
  return[
    {id:'buket',name:'Buket Yazısı',type:'kesim',cat:'Buket & Çiçek',icon:'💐',active:true,
     layout:'side_date',sizeMode:'w',sizeVal:80,symbol:'♥',symRatio:65,symGap:2,nameGap:3,
     stackGap:2,stackAlign:'center',dateRatio:50,dateGap:2,dateAlign:'center',
     fontName:'',fontDate:'',fontSym:'',maxFs:14,minFs:5,letterSp:0},
    {id:'cam',name:'Cam Kutu',type:'kesim',cat:'Cam & Kristal',icon:'💎',active:true,
     layout:'stack_date',sizeMode:'w',sizeVal:70,symbol:'&',symRatio:60,symGap:2,nameGap:3,
     stackGap:3,stackAlign:'center',dateRatio:55,dateGap:2.5,dateAlign:'center',
     fontName:'',fontDate:'',fontSym:'',maxFs:16,minFs:5,letterSp:0},
    {id:'kurdele',name:'Kurdele Yazısı',type:'kesim',cat:'Kurdele & Şerit',icon:'🎀',active:true,
     layout:'side_date',sizeMode:'w',sizeVal:200,symbol:'&',symRatio:55,symGap:2,nameGap:3,
     stackGap:2,stackAlign:'center',dateRatio:50,dateGap:2,dateAlign:'center',
     fontName:'',fontDate:'',fontSym:'',maxFs:10,minFs:4,letterSp:0},
    {id:'cikolata',name:'Çikolata Etiketi',type:'baski',cat:'Çikolata',icon:'🍫',active:true,
     pw:60,ph:40,nameY:15,dateY:28,dpi:300,copies:1,pfontName:'',pmaxFs:10,pminFs:4},
  ];
}

async function loadProducts(){
  setInd('Yükleniyor...');
  try{
    const res=await fetch(API);
    const txt=await res.text();
    let arr;
    try{arr=JSON.parse(txt);}catch(e){throw new Error('JSON: '+txt.slice(0,60));}
    if(Array.isArray(arr)&&arr.length){products=arr;setInd('✓ Yüklendi');}
    else{products=defaultProducts();await saveProductsNow();setInd('✓ Varsayılanlar oluşturuldu');}
  }catch(e){products=defaultProducts();setInd('⚠ '+e.message);showToast('DB hatası: '+e.message);}
  setTimeout(()=>setInd(''),2000);
  renderProducts();renderTemplates();
}

function saveProducts(){
  setInd('Kaydediliyor...');
  clearTimeout(_saveTimer);
  _saveTimer=setTimeout(saveProductsNow,700);
}

async function saveProductsNow(){
  try{
    const res=await fetch(API,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({bulk:true,products})});
    const txt=await res.text();
    let d;try{d=JSON.parse(txt);}catch(e){setInd('⚠ Sunucu hatası');showToast('API: '+txt.slice(0,80));return;}
    if(d.ok){setInd('✓ Kaydedildi');setTimeout(()=>setInd(''),1500);}
    else{setInd('⚠ Kayıt hatası');showToast('Hata: '+(d.hata||'bilinmiyor'));}
  }catch(e){setInd('⚠ Bağlantı hatası');showToast('Sunucuya ulaşılamadı');}
}

function setInd(msg){const el=document.getElementById('save-indicator');if(el)el.textContent=msg;}

/* ═══════════════════════════════════════════════
   YARDIMCILAR
═══════════════════════════════════════════════ */
function toTitleCase(s){return s.replace(/\S+/g,w=>w.charAt(0).toUpperCase()+w.slice(1).toLowerCase());}

function getNames(){
  const g=toTitleCase((document.getElementById('gelin').value||'').trim());
  const d=toTitleCase((document.getElementById('damat').value||'').trim());
  const t=(document.getElementById('tarih').value||'').trim();
  return{gelin:g,damat:d,tarih:t};
}

function onNameChange(){
  const{gelin,damat,tarih}=getNames();
  const full=gelin&&damat?`${gelin} & ${damat}`:gelin||damat||'';
  document.getElementById('name-preview').textContent=full?`→ ${full}${tarih?' · '+tarih:''}` : '';
}

function showPage(id,navEl,skipReset){
  document.querySelectorAll('.page').forEach(p=>p.classList.remove('active'));
  document.querySelectorAll('.nav-item').forEach(n=>n.classList.remove('active'));
  document.getElementById('page-'+id).classList.add('active');
  if(navEl)navEl.classList.add('active');
  if(id==='sablonlar')renderTemplates();
  if(id==='yeni-sablon'&&!skipReset)resetForm();
}

function showToast(msg){
  const t=document.getElementById('toast');
  t.textContent=msg;t.classList.add('show');
  clearTimeout(t._tid);t._tid=setTimeout(()=>t.classList.remove('show'),3000);
}

/* ═══════════════════════════════════════════════
   INIT
═══════════════════════════════════════════════ */
async function init(){
  buildSymbolGrid();
  populateFontSelects();
  onNameChange();
  await loadFontsFromServer();
  await loadProducts();
  window._tsvFontsReady = true; // Gizli iframe modunda hazır sinyali
  // URL'den gelen uretim_sablonlari varsa otomatik seç
  if(URL_URETIM_SABLONLAR){
    const ids = URL_URETIM_SABLONLAR.split(',').map(s=>s.trim()).filter(Boolean);
    ids.forEach(id=>{
      // Ürün listesinde bu id'yi bul ve seç
      const p = products.find(x=>x.id===id || String(x.id)===id);
      if(p && p.active) selectedProds.add(p.id);
    });
    if(ids.length) renderProducts();
  }
  if(URL_GELIN||URL_DAMAT)
    setTimeout(()=>showToast(`${URL_GELIN}${URL_DAMAT?' & '+URL_DAMAT:''} yüklendi`),400);
}
init();

/* ══════════════════════════════════════════════════════════════
   TOPLU SİPARİŞ postMessage HANDLER
   index.php'deki tsvIframeSvgIste() çağrısına yanıt verir.
   ══════════════════════════════════════════════════════════════ */
window.addEventListener('message', async function(evt){
  /* Güvenlik: sadece aynı origin */
  if(evt.origin && evt.origin !== window.location.origin) return;
  const msg = evt.data;

  /* ── Direkt üretim isteği (panel açıkken) ─────────────────── */
  if(msg?.type === 'TOPLU_SVG_URET'){
    const {reqId, prod, names} = msg;
    if(typeof generateSVG !== 'function'){
      evt.source?.postMessage({reqId, error:'generateSVG hazır değil — üretim panelinin tam yüklenmesini bekleyin.'}, evt.origin||'*');
      return;
    }
    if(!prod || !prod.id){
      evt.source?.postMessage({reqId, error:'Geçersiz şablon verisi.'}, evt.origin||'*');
      return;
    }
    try{
      /* Şablonu lokal products listesinden al — ID ile eşleştir */
      const localProd = (typeof products !== 'undefined' ? products : []).find(p=>String(p.id)===String(prod.id)) || prod;
      const result = generateSVG(localProd, {
        gelin: names?.gelin || '',
        damat: names?.damat || '',
        tarih: names?.tarih || '',
      });
      evt.source?.postMessage({
        reqId,
        result: {svg: result.svg, wMm: result.wMm, hMm: result.hMm}
      }, evt.origin||'*');
    }catch(e){
      evt.source?.postMessage({reqId, error: e.message}, evt.origin||'*');
    }
    return;
  }

  /* ── Hazır mı? Sorusu ─────────────────────────────────────── */
  if(msg?.type === 'TOPLU_SVG_HAZIR_MI'){
    evt.source?.postMessage({type:'TOPLU_SVG_HAZIR', ok:true}, evt.origin||'*');
    return;
  }

  /* ── Kontur isteği: mergePathsUnion + Clipper ──────────────── */
  if(msg?.type === 'TOPLU_KONTUR_URET'){
    const {reqId, svgStr, wMm, hMm, konturMm, mode} = msg;

    if(typeof mergePathsUnion !== 'function'){
      evt.source?.postMessage({reqId, error:'mergePathsUnion hazır değil — Clipper yüklendi mi?'}, evt.origin||'*');
      return;
    }
    if(typeof ClipperLib === 'undefined'){
      evt.source?.postMessage({reqId, error:'Clipper kütüphanesi yüklenmemiş. Üretim panelini yenileyin.'}, evt.origin||'*');
      return;
    }

    (async()=>{
      try{
        const result = await mergePathsUnion(
          svgStr,
          Number(wMm),
          Number(hMm),
          Number(konturMm) || 0.2,
          {exactCanvas:false, mode: mode||'fast'}
        );
        evt.source?.postMessage({
          reqId,
          result: {svg:result.svg, wMm:result.wMm, hMm:result.hMm}
        }, evt.origin||'*');
      }catch(e){
        evt.source?.postMessage({reqId, error: e.message}, evt.origin||'*');
      }
    })();
    return;
  }
});

/* ── Gizli iframe modu: URL'de _toplu_req=1 varsa çalışır ──── */
(function(){
  const params = new URLSearchParams(window.location.search);
  if(params.get('_toplu_req') !== '1') return;

  const prodId   = params.get('uretim_sablonlari') || '';
  const konturMm = parseFloat(params.get('kontur') || '0') || 0;
  const reqId    = params.get('_req_id') || '';   // benzersiz istek ID'si
  if(!prodId) return;

  const _try = async () => {
    /* Fontlar ve ürünler yüklenene kadar bekle (maks 12 saniye) */
    let tries = 0;
    while(tries < 80){
      const fontsOk = window._tsvFontsReady === true;
      const prodsOk = typeof products !== 'undefined' && products.length > 0;
      if(fontsOk && prodsOk) break;
      await new Promise(r=>setTimeout(r,150));
      tries++;
    }

    const prod = (typeof products!=='undefined'?products:[]).find(p=>String(p.id)===String(prodId));
    if(!prod){
      window.parent?.postMessage({
        type:'TOPLU_SVG_SONUC', prodId, reqId,
        result:null, error:`#${prodId} şablonu bulunamadı`
      }, '*');
      return;
    }

    const names = {
      gelin: params.get('gelin') || '',
      damat: params.get('damat') || '',
      tarih: params.get('tarih') || '',
    };

    if(typeof generateSVG !== 'function'){
      window.parent?.postMessage({
        type:'TOPLU_SVG_SONUC', prodId, reqId,
        result:null, error:'generateSVG fonksiyonu bulunamadı'
      }, '*');
      return;
    }

    try{
      /* 1. SVG üret */
      const r = generateSVG(prod, names);
      let finalSvg = r.svg;
      let finalW   = r.wMm;
      let finalH   = r.hMm;

      /* 2. Kontur uygula (kontur>0 ise ve Clipper hazırsa) */
      if(konturMm > 0 && typeof mergePathsUnion === 'function' && typeof ClipperLib !== 'undefined'){
        try{
          const kr = await mergePathsUnion(r.svg, r.wMm, r.hMm, konturMm, {exactCanvas:false, mode:'fast'});
          finalSvg = kr.svg;
          finalW   = kr.wMm;
          finalH   = kr.hMm;
        }catch(ke){
          /* Kontur başarısız → ham SVG gönder, parent tarafı addOutline uygular */
          console.warn('Gizli iframe kontur hatası:', ke.message);
        }
      }

      window.parent?.postMessage({
        type:'TOPLU_SVG_SONUC', prodId, reqId,
        result:{svg:finalSvg, wMm:finalW, hMm:finalH}
      }, '*');
    }catch(e){
      window.parent?.postMessage({
        type:'TOPLU_SVG_SONUC', prodId, reqId,
        result:null, error:e.message
      }, '*');
    }
  };
  _try();
})();

</script>
</body>
</html>
