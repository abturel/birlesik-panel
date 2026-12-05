<?php
require_once 'config.php';
if (empty($_SESSION['uid'])) {
    header('Location: giris.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>KY Home / Sipariş Takip</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=IBM+Plex+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#f5f7fb;
  --card:#ffffff;
  --line:#dfe5ef;
  --text:#1f2937;
  --muted:#7b8798;
  --purple:#5b3df5;

  --red:#e02424;
  --red-bg:#fff1f1;

  --orange:#d97706;
  --orange-bg:#fff7ed;

  --blue:#1982e4;
  --blue-bg:#eef7ff;

  --green:#1f9d55;
  --green-bg:#eefcf4;

  --yellow:#a16207;
  --yellow-bg:#fff8e6;
  --yellow-line:#f6d487;

  --gray:#6b7280;
  --gray-bg:#f3f4f6;

  --soft:#f8fafc;
  --shadow:0 4px 14px rgba(15,23,42,.06);
}
*{box-sizing:border-box;margin:0;padding:0}
html,body{height:100%}
body{
  background:var(--bg);
  color:var(--text);
  font-family:'Inter',sans-serif;
  min-height:100vh;
  display:flex;
  flex-direction:column;
}
.topbar{
  background:var(--card);
  border-bottom:1px solid var(--line);
  display:flex;
  align-items:center;
  justify-content:space-between;
  padding:16px 24px;
  box-shadow:var(--shadow);
}
.brand{
  font-family:'IBM Plex Mono',monospace;
  font-size:28px;
  font-weight:700;
  color:var(--purple);
  letter-spacing:.02em;
}
.brand small{
  color:var(--muted);
  font-weight:600;
}
.stats{
  display:flex;
  align-items:center;
  gap:34px;
}
.stat{
  text-align:center;
  min-width:88px;
}
.stat-n{
  font-family:'IBM Plex Mono',monospace;
  font-size:42px;
  line-height:1;
  font-weight:800;
}
.stat-l{
  margin-top:4px;
  font-family:'IBM Plex Mono',monospace;
  font-size:12px;
  color:var(--muted);
  text-transform:uppercase;
  letter-spacing:.12em;
}
.clock{
  text-align:right;
  min-width:220px;
}
.clock-time{
  font-family:'IBM Plex Mono',monospace;
  font-size:44px;
  line-height:1;
  font-weight:800;
  color:var(--purple);
}
.clock-date{
  margin-top:6px;
  font-size:16px;
  color:var(--muted);
  font-weight:600;
}

.wrap{
  flex:1;
  padding:18px 16px 24px;
  overflow:auto;
}
table{
  width:100%;
  min-width:1220px;
  border-collapse:separate;
  border-spacing:0 6px;
  table-layout:fixed;
}
thead th{
  text-align:left;
  padding:10px 14px;
  color:var(--muted);
  font-family:'IBM Plex Mono',monospace;
  font-size:13px;
  text-transform:uppercase;
  letter-spacing:.12em;
  font-weight:700;
}
tbody tr{
  background:var(--card);
  box-shadow:var(--shadow);
}
tbody td{
  padding:8px 10px;
  border-top:1px solid var(--line);
  border-bottom:1px solid var(--line);
  vertical-align:middle;
}
tbody td:first-child{
  border-left:1px solid var(--line);
  border-radius:16px 0 0 16px;
}
tbody td:last-child{
  border-right:1px solid var(--line);
  border-radius:0 16px 16px 0;
}

tr.r-cok_acil td:first-child{border-left:6px solid #ff1f1f}
tr.r-acil td:first-child{border-left:6px solid var(--red)}
tr.r-oncelikli td:first-child{border-left:6px solid var(--blue)}

tr.r-cok_acil td{background:#fff1f1}
tr.r-geciken td{background:#fff1f1!important}
tr.r-geciken td:first-child{border-left:6px solid #ff1010!important}
tr.r-geciken{animation:alarm-row 1.4s infinite}
@keyframes alarm-row{0%,100%{filter:none}50%{filter:brightness(.97)}}
tr.r-acil td{background:#fff6f6}
tr.r-oncelikli td{background:#f3f8ff}

.col-warn{width:250px}
.col-detail{width:300px}
.col-urun{width:95px}
.col-oncelik{width:160px}
.col-asama{width:350px}
.col-note{width:300px}

.warncell{
  text-align:left;
  vertical-align:middle;
  width:250px;
  min-width:250px;
  max-width:250px;
}
.warn-inline{
  display:flex;
  align-items:center;
  gap:8px;
  width:100%;
}
.warnicon{
  width:40px;
  height:40px;
  min-width:40px;
  flex:0 0 40px;
  color:#ff1f1f;
  animation:alarm 0.9s infinite;
}
.warn-text{
  display:block;
  color:var(--red);
  font-size:14px;
  font-weight:900;
  line-height:1.25;
  white-space:normal;
  word-break:break-word;
  overflow:visible;
}

.warn-mini-box{
  background:var(--red-bg);
  border:1px solid #f5b5b5;
  color:var(--red);
  border-radius:10px;
  padding:6px 10px;
  font-size:13px;
  font-weight:800;
  line-height:1.3;
  width:100%;
  box-shadow:0 2px 6px rgba(224,36,36,.08);
}
@keyframes alarm{
  0%{transform:scale(1);opacity:1}
  50%{transform:scale(1.18);opacity:.45}
  100%{transform:scale(1);opacity:1}
}

.nameWrap{
  display:flex;
  flex-direction:column;
  align-items:center;
  justify-content:center;
  text-align:center;
}
.names{
  font-size:22px;
  line-height:1.16;
  font-weight:900;
  color:var(--text);
  white-space:normal;
  word-break:break-word;
  text-align:center;
}
.customer{
  margin-top:4px;
  font-size:20px;
  line-height:1.18;
  color:var(--text);
  font-weight:900;
  font-family:'Inter',sans-serif;
  white-space:normal;
  text-align:center;
}

.urun-chip{
  display:inline-flex;
  align-items:center;
  justify-content:center;
  padding:7px 12px;
  border:1px solid var(--line);
  border-radius:999px;
  font-size:16px;
  font-weight:700;
  background:var(--soft);
}

.badge{
  display:inline-flex;
  align-items:center;
  gap:8px;
  padding:7px 12px;
  border-radius:999px;
  font-size:16px;
  font-weight:800;
  line-height:1;
}
.badge .dot{
  width:10px;
  height:10px;
  border-radius:50%;
  flex-shrink:0;
}

.badge.red{background:var(--red-bg);color:var(--red)}
.badge.red .dot{background:var(--red)}

.badge.orange{background:var(--orange-bg);color:var(--orange)}
.badge.orange .dot{background:var(--orange)}

.badge.blue{background:var(--blue-bg);color:var(--blue)}
.badge.blue .dot{background:var(--blue)}

.badge.green{background:var(--green-bg);color:var(--green)}
.badge.green .dot{background:var(--green)}

.badge.yellow{background:var(--yellow-bg);color:var(--yellow)}
.badge.yellow .dot{background:var(--yellow)}

.badge.gray{background:var(--gray-bg);color:var(--gray)}
.badge.gray .dot{background:var(--gray)}
.geciken-badge{display:inline-flex;align-items:center;justify-content:center;margin-bottom:8px;padding:6px 10px;border-radius:999px;background:#fff1f1;border:1px solid #f5b5b5;color:#e02424;font-size:14px;font-weight:900;font-family:'IBM Plex Mono',monospace}

.status-stack{
  display:flex;
  flex-direction:column;
  gap:6px;
}

.asama-cell{
  text-align:center;
}
.steps{
  display:flex;
  align-items:flex-start;
  justify-content:center;
  gap:8px;
  flex-wrap:wrap;
}
.step{
  display:flex;
  flex-direction:column;
  align-items:center;
  gap:4px;
  min-width:54px;
}
.step-circle{
  width:40px;
  height:40px;
  border-radius:50%;
  border:3px solid #b8c3d6;
  background:#fff;
  display:flex;
  align-items:center;
  justify-content:center;
  font-size:19px;
  font-weight:800;
}
.step.done .step-circle{
  border-color:var(--green);
  background:var(--green-bg);
  color:var(--green);
}
.step-label{
  text-align:center;
  font-size:9px;
  line-height:1.15;
  color:var(--muted);
  font-family:'IBM Plex Mono',monospace;
  text-transform:uppercase;
  min-height:20px;
}
.step-user{
  text-align:center;
  font-size:10px;
  line-height:1.1;
  color:var(--purple);
  font-family:'IBM Plex Mono',monospace;
  font-weight:700;
}

.note-flex{
  display:flex;
  gap:6px;
  align-items:stretch;
}
.note-box,
.warn-box{
  flex:1;
  min-height:58px;
  border-radius:10px;
  padding:8px 10px;
  white-space:pre-line;
  word-break:break-word;
}
.warn-box{
  background:var(--yellow-bg);
  border:1px solid var(--yellow-line);
  color:var(--yellow);
  font-size:14px;
  font-weight:800;
  line-height:1.35;
}
.note-box{
  background:#eef2f7;
  border:1px solid var(--line);
  color:#374151;
  font-size:14px;
  font-weight:700;
  line-height:1.35;
}
.empty-box{
  opacity:.55;
}

/* SAĞ YAN PANELLER — siparişleri bozmadan */
.monitor-main-grid{
  display:grid;
  grid-template-columns:minmax(0,1fr) 220px 220px 220px;
  gap:14px;
  align-items:start;
}
.orders-area{
  min-width:0;
  overflow-x:auto;
  padding-bottom:4px;
}
.side-column{
  background:#fff;
  border:1px solid var(--line);
  border-radius:16px;
  box-shadow:var(--shadow);
  padding:12px;
  min-height:360px;
}
.side-title{
  font-family:'IBM Plex Mono',monospace;
  font-size:15px;
  font-weight:900;
  color:var(--purple);
  margin-bottom:8px;
}
.side-sub{
  font-family:'IBM Plex Mono',monospace;
  font-size:10px;
  color:var(--muted);
  margin-bottom:10px;
}
.malzeme-side-list{
  display:flex;
  flex-direction:column;
  gap:6px;
}
.malzeme-side-item{
  background:transparent;
  border:none;
  color:#374151;
  border-radius:0;
  padding:2px 0;
  font-size:13px;
  line-height:1.2;
  font-weight:700;
  white-space:pre-line;
  word-break:break-word;
}

.malzeme-side-item:not(:last-child){
  border-bottom:1px solid #e5e7eb;
  padding-bottom:4px;
  margin-bottom:4px;
}
.malzeme-side-meta{
  margin-top:1px;
  font-size:9px;
  color:#9ca3af;
  font-family:'IBM Plex Mono',monospace;
  font-weight:600;
}
.side-empty{
  background:#f8fafc;
  border:1px dashed #cbd5e1;
  color:#7b8798;
  border-radius:9px;
  padding:12px;
  font-size:13px;
  font-weight:800;
  text-align:center;
}
.emanet-side-list{display:flex;flex-direction:column;gap:10px;max-height:calc(100vh - 300px);overflow:auto;padding-right:2px}
.emanet-cari-card{background:#ffffff;border:1px solid rgba(15,23,42,.18);border-radius:14px;padding:10px 11px;color:#111827;font-weight:900;box-shadow:0 6px 18px rgba(0,0,0,.16);border-left:5px solid #6366f1}
.emanet-cari-card.renk-0{border-left-color:#f59e0b}.emanet-cari-card.renk-1{border-left-color:#10b981}.emanet-cari-card.renk-2{border-left-color:#3b82f6}.emanet-cari-card.renk-3{border-left-color:#ec4899}.emanet-cari-card.renk-4{border-left-color:#8b5cf6}.emanet-cari-card.renk-5{border-left-color:#ef4444}
.emanet-cari-title{font-size:16px;line-height:1.2;margin-bottom:7px;color:#0f172a;display:flex;justify-content:space-between;align-items:center;gap:8px}
.emanet-cari-count{font-size:10px;font-weight:900;color:#475569;background:#f1f5f9;border:1px solid #dbe3ef;border-radius:999px;padding:2px 7px;white-space:nowrap}
.emanet-cari-lines{display:flex;flex-direction:column;gap:7px}
.emanet-cari-line{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:7px 8px;font-size:12px;line-height:1.35;color:#334155;font-weight:800;word-break:break-word}
.emanet-cari-line.aldik{background:#ecfdf5;border-color:#bbf7d0}.emanet-cari-line.verdik{background:#fffbeb;border-color:#fde68a}
.emanet-cari-main{color:#1f2937}.emanet-cari-person{color:#475569;margin-top:2px}.emanet-cari-meta{font-family:'IBM Plex Mono',monospace;font-size:10px;color:#64748b;margin-top:3px}


.emanet-box{
  background:#f8fafc;
  border:1px dashed #cbd5e1;
  color:#7b8798;
  border-radius:9px;
  padding:12px;
  font-size:13px;
  font-weight:800;
  line-height:1.45;
}
@media (max-width:1700px){
  .monitor-main-grid{
    grid-template-columns:minmax(0,1fr) 200px 200px 200px;
    gap:10px;
  }
  .malzeme-side-item{font-size:13px}
}

.footer{
  border-top:1px solid var(--line);
  background:var(--card);
  padding:8px 14px;
  display:flex;
  justify-content:space-between;
  align-items:center;
  font-family:'IBM Plex Mono',monospace;
  font-size:12px;
  color:var(--muted);
}
.live{
  display:flex;
  align-items:center;
  gap:8px;
}
.live-dot{
  width:8px;
  height:8px;
  border-radius:50%;
  background:#6ccf8f;
}
.sound-status{
  margin-left:14px;
  font-family:'IBM Plex Mono',monospace;
  font-size:12px;
  color:var(--muted);
}
.yukleniyor{
  text-align:center;
  padding:60px 20px;
  font-family:'IBM Plex Mono',monospace;
  color:var(--muted);
  font-size:18px;
}
.bos{
  text-align:center;
  padding:80px 20px;
  font-size:28px;
  color:var(--muted);
  font-weight:800;
}
@media (max-width:1700px){
  .names{font-size:24px}
  .customer{font-size:24px}
  .warn-box,.note-box{font-size:15px}
  .badge{font-size:16px}
  .urun-chip{font-size:16px}
}

/* GÜNLÜK SAYAÇLAR — hafif ayraç */
.stat.gunluk { border-left: 2px solid var(--line); padding-left: 18px; }

/* DUYURU ÜST ALAN */
.duyuru-ust {
  background: linear-gradient(135deg, #1a004e 0%, #2e0880 55%, #1a004e 100%);
  padding: 12px 24px;
  flex-shrink: 0;
  border-bottom: 3px solid #5b3df5;
}
.duyuru-ust-ic { display: flex; gap: 10px; align-items: stretch; }
.duyuru-kart-ust {
  background: rgba(255,255,255,.09);
  border: 1px solid rgba(255,255,255,.18);
  border-radius: 9px;
  padding: 10px 14px;
  flex: 1;
  min-width: 0;
  position: relative;
}
.duyuru-kart-ust:first-child { background: rgba(255,255,255,.15); border-color: rgba(255,255,255,.32); }
.duyuru-kart-ust-baslik { font-size: 14px; font-weight: 800; color: #fff; margin-bottom: 4px; line-height: 1.3; }
.duyuru-kart-ust-icerik { font-size: 12px; color: rgba(255,255,255,.8); line-height: 1.5; white-space: pre-wrap; word-break: break-word; }
.duyuru-kart-ust-zaman { font-size: 10px; color: rgba(255,255,255,.45); font-family: 'IBM Plex Mono', monospace; margin-top: 6px; }
.duyuru-kart-ust-yeni { position: absolute; top: 7px; right: 9px; background: #5b3df5; color: #fff;
  font-size: 9px; font-family: 'IBM Plex Mono', monospace; font-weight: 700; padding: 2px 6px; border-radius: 20px; }
.duyuru-ust-bos { color: rgba(255,255,255,.35); font-size: 13px; padding: 14px; width: 100%; text-align: center; }

/* DUYURU POPUP */
.duyuru-popup-overlay {
  position: fixed; inset: 0; background: rgba(15,10,40,.72);
  z-index: 1000; display: flex; align-items: center; justify-content: center;
  backdrop-filter: blur(8px); animation: dpFadeIn .35s ease;
}
.duyuru-popup {
  background: #fff; border-radius: 22px; padding: 44px 50px; max-width: 640px; width: 90%;
  box-shadow: 0 28px 90px rgba(0,0,0,.28); animation: dpZoom .4s cubic-bezier(.34,1.56,.64,1);
  text-align: center; position: relative; overflow: hidden;
}
.duyuru-popup-ikon { font-size: 52px; margin-bottom: 14px; display: block; animation: dpBounce .65s ease .25s both; }
.duyuru-popup-baslik { font-size: 30px; font-weight: 900; color: #1f2937; margin-bottom: 12px; line-height: 1.2; }
.duyuru-popup-icerik { font-size: 16px; color: #4b5563; line-height: 1.75; white-space: pre-wrap; }
.duyuru-popup-kapat { position: absolute; top: 14px; right: 16px; font-size: 20px; background: none; border: none;
  cursor: pointer; color: #9ca3af; line-height: 1; }
.duyuru-popup-sure { position: absolute; bottom: 0; left: 0; height: 5px; background: #5b3df5; border-radius: 0 0 22px 22px; }
@keyframes dpFadeIn { from { opacity: 0; } to { opacity: 1; } }
@keyframes dpZoom { from { opacity: 0; transform: scale(.8); } to { opacity: 1; transform: scale(1); } }
@keyframes dpBounce { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-12px)} }


@media (max-width:1100px){
  .monitor-main-grid{
    grid-template-columns:1fr;
  }
  .side-column{
    min-height:auto;
  }
}

/* SİPARİŞ SATIRLARI HİZA DÜZELTME */
tbody tr{
  height:auto;
}
tbody td{
  min-height:76px;
  height:auto;
}
.nameWrap{
  min-height:56px;
}
.urun-chip{
  min-width:74px;
}
.status-stack{
  width:150px;
}
.badge{
  width:150px;
  justify-content:flex-start;
}
.asama-cell{
  overflow:hidden;
}
.steps{
  flex-wrap:nowrap;
  justify-content:center;
  align-items:center;
  gap:7px;
  min-height:56px;
}
.step{
  min-width:48px;
  max-width:48px;
}
.step-circle{
  flex:0 0 auto;
}
.step-label{
  width:54px;
  overflow:hidden;
  text-overflow:ellipsis;
  white-space:nowrap;
}
.note-flex{
  min-height:58px;
  height:auto;
}
.warn-box,
.note-box{
  min-height:58px;
  height:auto;
  overflow:visible;
}
.side-column{
  position:relative;
  top:0;
  align-self:flex-start;
}
.monitor-main-grid{
  align-items:flex-start;
}


/* MONITOR MİNİ İLERLEME ÇUBUĞU */
.mon-progress{
  width:100%;
  max-width:240px;
  margin:0 auto 6px;
}
.mon-progress-top{
  display:flex;
  justify-content:space-between;
  align-items:center;
  gap:8px;
  margin-bottom:3px;
  font-family:'IBM Plex Mono',monospace;
  font-size:9px;
  font-weight:800;
  color:var(--muted);
}
.mon-progress-percent{
  color:var(--purple);
}
.mon-progress-track{
  width:100%;
  height:6px;
  border-radius:999px;
  overflow:hidden;
  background:#e5e7eb;
}
.mon-progress-fill{
  height:100%;
  width:0%;
  border-radius:999px;
  background:linear-gradient(90deg,#5b3df5,#22c55e);
  transition:width .25s ease;
}
.mon-progress.p100 .mon-progress-fill{
  background:linear-gradient(90deg,#16a34a,#22c55e);
}
.mon-progress.p0 .mon-progress-fill{
  background:#cbd5e1;
}


/* MONITOR BİTMEK ÜZERE UYARISI */
tbody tr.bitmek-uzere td{background:#fffaf0!important}
tbody tr.bitmek-uzere td:first-child{border-left:6px solid #f59e0b!important}
.mon-bitmek-badge{
  display:inline-flex;
  align-items:center;
  justify-content:center;
  gap:5px;
  background:#fff8e6;
  border:1px solid #f6d487;
  color:#92400e;
  border-radius:999px;
  padding:4px 8px;
  margin:0 auto 5px;
  font-family:'IBM Plex Mono',monospace;
  font-size:9px;
  font-weight:900;
  animation:bitPulse 1.2s infinite;
}
@keyframes bitPulse{0%,100%{opacity:1}50%{opacity:.58}}


/* HAZIR OLDU KUTLAMA EFEKTİ */
tbody tr.hazir-kutlama td{
  animation:hazirGlow 1.4s ease-in-out 0s 4;
}
tbody tr.hazir-kutlama td:first-child{
  border-left:6px solid #22c55e !important;
}
.hazir-kutlama-badge{
  display:inline-flex;
  align-items:center;
  justify-content:center;
  gap:5px;
  background:#eefcf4;
  border:1px solid #9be7b4;
  color:#15803d;
  border-radius:999px;
  padding:4px 8px;
  margin:0 auto 5px;
  font-family:'IBM Plex Mono',monospace;
  font-size:9px;
  font-weight:900;
  animation:hazirBadgePulse .85s infinite;
}
@keyframes hazirGlow{
  0%{background:#ffffff}
  35%{background:#dcfce7}
  70%{background:#f0fdf4}
  100%{background:#ffffff}
}
@keyframes hazirBadgePulse{
  0%,100%{transform:scale(1);opacity:1}
  50%{transform:scale(1.08);opacity:.72}
}


/* === KY HOME: Monitor gecikme günü + bekleme modu === */
.gecikme-bekle-badge{
  display:inline-flex;
  align-items:center;
  gap:5px;
  background:#f4f0ff;
  border:1px solid #d8ccff;
  color:#5c35e8;
  padding:4px 8px;
  border-radius:999px;
  font-family:'IBM Plex Mono',monospace;
  font-size:12px;
  font-weight:900;
  margin:0 auto 8px;
}
.r-beklemede td{
  background:#fbf9ff!important;
  opacity:.74;
}
.r-beklemede td:first-child{
  border-left:6px solid #8b5cf6!important;
}
@keyframes monitorCokGeciktiFlash{
  0%{box-shadow:inset 0 0 0 999px rgba(255,0,0,.04)}
  50%{box-shadow:inset 0 0 0 999px rgba(255,0,0,.20)}
  100%{box-shadow:inset 0 0 0 999px rgba(255,0,0,.04)}
}
tr.r-cok-geciken td{
  animation:monitorCokGeciktiFlash 1s infinite;
}



/* === MONİTÖR HAZIR ÜRÜNLER KOLONU === */
.hazir-side-list{display:flex;flex-direction:column;gap:8px;max-height:calc(100vh - 310px);overflow:auto;padding-right:2px}
.hazir-side-item{border:1px solid #bbf7d0;background:#f0fdf4;border-left:5px solid #16a34a;border-radius:12px;padding:9px 10px;box-shadow:0 4px 14px rgba(22,163,74,.08)}
.hazir-side-name{font-size:14px;font-weight:950;color:#052e16;line-height:1.25;word-break:break-word}
.hazir-side-meta{font-family:'IBM Plex Mono',monospace;font-size:10px;color:#166534;margin-top:4px;line-height:1.35}
.hazir-side-date{font-family:'IBM Plex Mono',monospace;font-size:11px;font-weight:900;color:#05833b;margin-top:5px}
.hazir-side-empty{text-align:center;color:var(--t3);font-family:'IBM Plex Mono',monospace;font-size:12px;padding:14px;border:1px dashed var(--b2);border-radius:10px;background:var(--s2)}
@media(max-width:1100px){.hazir-side-list{max-height:none}}


/* === KY HOME: Monitör Motivasyon + Ses === */
.ky-motivasyon-bar{margin:10px 14px;padding:12px 16px;border:1px solid rgba(92,53,232,.22);border-radius:14px;background:linear-gradient(135deg,rgba(92,53,232,.08),rgba(22,146,62,.08));color:#1b2230;font-size:18px;font-weight:900;text-align:center;box-shadow:0 6px 18px rgba(12,18,28,.07)}
.ky-ses-pop{position:fixed;left:50%;top:22px;transform:translateX(-50%) translateY(-12px);z-index:99999;opacity:0;pointer-events:none;background:#111827;color:#fff;border-radius:18px;padding:16px 22px;font-size:24px;font-weight:950;box-shadow:0 22px 60px rgba(0,0,0,.34);transition:all .18s ease}
.ky-ses-pop.ak{opacity:1;transform:translateX(-50%) translateY(0)}
.ky-ready-flash{animation:kyReadyFlash .7s ease-in-out 0s 2}@keyframes kyReadyFlash{0%,100%{filter:none}50%{filter:drop-shadow(0 0 18px rgba(22,146,62,.55))}}

/* === KY HOME: Monitör Motivasyon Yönetilebilir === */.ky-motivasyon-bar{margin:10px 14px;padding:12px 16px;border:1px solid rgba(92,53,232,.22);border-radius:14px;background:linear-gradient(135deg,rgba(92,53,232,.08),rgba(22,146,62,.08));color:#1b2230;font-size:18px;font-weight:900;text-align:center}.ky-ses-pop{position:fixed;left:50%;top:22px;transform:translateX(-50%) translateY(-12px);z-index:99999;opacity:0;pointer-events:none;background:#111827;color:#fff;border-radius:18px;padding:16px 22px;font-size:24px;font-weight:950;box-shadow:0 22px 60px rgba(0,0,0,.34);transition:all .18s}.ky-ses-pop.ak{opacity:1;transform:translateX(-50%) translateY(0)}
/* === KY HOME: Gerçek Ses Player === */.ky-ses-pop{position:fixed;left:50%;top:22px;transform:translateX(-50%) translateY(-12px);z-index:99999;opacity:0;pointer-events:none;background:#111827;color:#fff;border-radius:18px;padding:16px 22px;font-size:24px;font-weight:950;box-shadow:0 22px 60px rgba(0,0,0,.34);transition:all .18s}.ky-ses-pop.ak{opacity:1;transform:translateX(-50%) translateY(0)}.ky-motivasyon-bar{margin:10px 14px;padding:12px 16px;border:1px solid rgba(92,53,232,.22);border-radius:14px;background:linear-gradient(135deg,rgba(92,53,232,.08),rgba(22,146,62,.08));color:#1b2230;font-size:18px;font-weight:900;text-align:center}

/* === KY HOME: Monitor İlk Görsel Mini Thumbnail === */
.mon-name-line{display:flex;align-items:center;justify-content:center;gap:8px;width:100%}
.mon-gorsel-ilk{width:38px;height:38px;min-width:38px;border-radius:9px;background:#eef2f7 center/cover no-repeat;border:1px solid #dbe3ef;box-shadow:0 1px 4px rgba(15,23,42,.12);display:none}
.mon-gorsel-ilk.var{display:inline-block}
@media(max-width:1400px){.mon-gorsel-ilk{width:32px;height:32px;min-width:32px;border-radius:8px}}


/* === KY HOME: Monitor Görsel Ayrı Sütun === */
.col-img{width:64px}
.mon-img-cell{text-align:center;vertical-align:middle}
.mon-gorsel-ilk{
  width:44px;
  height:44px;
  min-width:44px;
  border-radius:10px;
  background:#eef2f7 center/cover no-repeat;
  border:1px solid #dbe3ef;
  box-shadow:0 1px 4px rgba(15,23,42,.12);
  display:inline-block;
  opacity:0;
  visibility:hidden;
}
.mon-gorsel-ilk.var{
  opacity:1;
  visibility:visible;
}
.mon-name-line{display:block}
@media(max-width:1400px){
  .col-img{width:54px}
  .mon-gorsel-ilk{width:36px;height:36px;min-width:36px;border-radius:8px}
}


/* === KY HOME: Monitor Thumbnail Blink Full Fix === */
.mon-img-cell{
  width:64px;
  min-width:64px;
}
.mon-gorsel-ilk{
  transition:none!important;
  transform:translateZ(0);
  backface-visibility:hidden;
  will-change:auto;
}

</style>
</head>
<body>
<div id="ky-motivasyon" class="ky-motivasyon-bar">Bugün çıkan her paket, bir çiftin en özel gününe gidiyor.</div><div id="ky-ses-pop" class="ky-ses-pop"></div>

<div class="topbar">
  <div class="brand">⟡ <small>KY HOME /</small> SİPARİŞ TAKİP</div>

  <div class="stats">
    <div class="stat">
      <div class="stat-n" id="st-toplam" style="color:var(--purple)">0</div>
      <div class="stat-l">Toplam</div>
    </div>
    <div class="stat">
      <div class="stat-n" id="st-acil" style="color:var(--red)">0</div>
      <div class="stat-l">Acil</div>
    </div>
    <div class="stat">
      <div class="stat-n" id="st-geciken" style="color:var(--red)">0</div>
      <div class="stat-l">Geciken</div>
    </div>
    <div class="stat">
      <div class="stat-n" id="st-uyarili" style="color:#b7791f">0</div>
      <div class="stat-l">Uyarılı</div>
    </div>
    <div class="stat">
      <div class="stat-n" id="st-hazir" style="color:var(--green)">0</div>
      <div class="stat-l">Hazır</div>
    </div>
    <div class="stat gunluk">
      <div class="stat-n" id="st-gun-hazir" style="color:#0891b2">0</div>
      <div class="stat-l">Bugün Hazır</div>
    </div>
    <div class="stat gunluk">
      <div class="stat-n" id="st-gun-kargo" style="color:#d97706">0</div>
      <div class="stat-l">Bugün Kargo</div>
    </div>
  </div>

  <div class="clock">
    <div class="clock-time" id="clock-time">--:--:--</div>
    <div class="clock-date" id="clock-date">--</div>
  </div>
</div>

<div class="duyuru-ust" id="duyuru-ust">
  <div class="duyuru-ust-ic" id="duyuru-ust-ic">
    <span class="duyuru-ust-bos">📢 Yükleniyor...</span>
  </div>
</div>

<div class="duyuru-popup-overlay" id="duyuru-popup" style="display:none">
  <div class="duyuru-popup">
    <button class="duyuru-popup-kapat" onclick="duyuruKapat()">×</button>
    <span class="duyuru-popup-ikon">📢</span>
    <div class="duyuru-popup-baslik" id="popup-baslik"></div>
    <div class="duyuru-popup-icerik" id="popup-icerik"></div>
    <div class="duyuru-popup-sure" id="popup-sure-bar"></div>
  </div>
</div>

<div class="wrap">
  <div class="monitor-main-grid">
    <div class="orders-area">
      <table>
        <tbody id="tbody">
      <tr><td colspan="7" class="yukleniyor">yükleniyor...</td></tr>
    </tbody>
  </table>
    </div>

    <aside class="side-column hazir-side-column">
      <div class="side-title">📦 Hazır Ürünler</div>
      <div class="side-sub">Paketleme/kargo bekleyenler</div>
      <div class="hazir-side-list" id="hazir-monitor-list"><div class="hazir-side-empty">yükleniyor...</div></div>
    </aside>

    <aside class="side-column">
      <div class="side-title">📌 Eksik Liste</div>
      <div class="side-sub">Malzeme eksikleri / ortak notlar</div>
      <div class="malzeme-side-list" id="malzeme-monitor-list">
        <div class="side-empty">yükleniyor...</div>
      </div>
    </aside>

    <aside class="side-column">
      <div class="side-title">📦 Emanet</div>
      <div class="side-sub">Açık emanet kayıtları</div>
      <div class="emanet-side-list" id="emanet-monitor-list"><div class="side-empty">yükleniyor...</div></div>
    </aside>
  </div>
</div>

<div class="footer">
  <div class="live">
    <span class="live-dot"></span> canlı bağlantı aktif
    <span class="sound-status" id="sound-status">ses hazır değil</span>
  </div>
  <div id="last-update">son: --:--:--</div>
</div>

<script>

function bitmekUzereBilgi(o, steps){
  let realSteps = Array.isArray(steps) ? steps : [];

  if(!realSteps.length && typeof sablonlar !== 'undefined'){
    realSteps = kyAsamaListesi(o);
  }

  const toplam = realSteps.length;
  const adimlar = o.adimlar || {};
  let tamam = 0;

  if(toplam > 0){
    realSteps.forEach(st=>{
      if(adimlar && adimlar[st.id]) tamam++;
    });
  }

  const kalan = Math.max(toplam - tamam, 0);

  return {
    toplam,
    tamam,
    kalan,
    bitmekUzere: toplam > 1 && kalan === 1,
    tamamlandi: toplam > 0 && kalan === 0
  };
}

function bitmekUzereBadge(o, steps){
  const b = bitmekUzereBilgi(o, steps);
  if(!b.bitmekUzere) return '';

  return `
    <div class="bitmek-badge">
      <span>⚠️</span>
      <strong>Bitmek üzere</strong>
      <small>Son ${b.kalan} aşama kaldı</small>
    </div>
  `;
}

const ONCELIK_DATA = {
  normal:     { label:'Normal', cls:'gray'   },
  oncelikli:  { label:'Öncelikli', cls:'blue' },
  acil:       { label:'Acil', cls:'orange'   },
  cok_acil:   { label:'Çok Acil', cls:'red'  }
};

let siparisler = [];
let sablonlar = [];
let durumlar = [];
let previousPriorityMap = {};
let previousReadyMap = {};
let newlyReadyIds = new Set();
let audioCtx = null;
let audioUnlocked = false;

async function apiGet(url){
  const r = await fetch(url, { credentials:'same-origin' });
  return await r.json();
}

function esc(str){
  return String(str || '')
    .replace(/&/g,'&amp;')
    .replace(/</g,'&lt;')
    .replace(/>/g,'&gt;');
}

function parseDetay(det){
  if(!det) return { ciftIsim:'', tarih:'', diger:'' };

  det = String(det).trim();

  let ciftIsim = det;
  let tarih = '';
  let diger = '';

  const tarihMatch = det.match(/(.*?)(\d{1,2}[.\-/]\d{1,2}[.\-/]\d{2,4})$/);

  if(tarihMatch){
    ciftIsim = tarihMatch[1].trim().replace(/[,\-–]+$/,'').trim();
    tarih = tarihMatch[2].trim();
  }

  return { ciftIsim, tarih, diger };
}


function siparisYasGun(o){
  const raw = String(o.olusturma || o.olusturma_tarihi || o.created_at || '').trim();
  if(!raw) return 0;
  const dt = new Date(raw.replace(' ', 'T'));
  if(isNaN(dt.getTime())) return 0;
  const today = new Date();
  const a = new Date(today.getFullYear(), today.getMonth(), today.getDate());
  const b = new Date(dt.getFullYear(), dt.getMonth(), dt.getDate());
  return Math.max(0, Math.floor((a - b) / 86400000));
}
function siparisHazirMi(o){
  const d = getDurum(o.durum_id);
  const ad = String(d?.ad || '').trim().toLocaleLowerCase('tr-TR');
  return Number(o.durum_id) === 3 || ad === 'hazır' || ad === 'hazir';
}
function siparisBeklemedeMi(o){
  const d = getDurum(o.durum_id);
  const ad = String(d?.ad || '').trim().toLocaleLowerCase('tr-TR');
  return ad.includes('bekle');
}
window.kyIsaretler = window.kyIsaretler || { gecikme:{}, yuklendi:false };
async function kyIsaretleriYukle(ids){
  ids = (ids || []).filter(Boolean);
  if(!ids.length) return;
  try{
    const url = 'api/siparis_isaretleri.php?ids='+encodeURIComponent(ids.join(','));
    let d;
    if(typeof apiFetch === 'function') d = await apiFetch('GET', url);
    else if(typeof apiGet === 'function') d = await apiGet(url);
    else d = await (await fetch(url,{credentials:'same-origin',cache:'no-store'})).json();
    if(d && !d.hata){
      window.kyIsaretler.gecikme = d.gecikme || {};
      window.kyIsaretler.yuklendi = true;
    }
  }catch(e){ console.warn('Gecikme işaretleri yüklenemedi:', e.message); }
}
function gecikmeGunGet(id){
  return parseInt(window.kyIsaretler?.gecikme?.[String(id)] || 2, 10) || 2;
}
function siparisGecikenMi(o){
  return !siparisBeklemedeMi(o) && siparisYasGun(o) >= gecikmeGunGet(o.id) && !siparisHazirMi(o);
}
function siparisCokGecikenMi(o){
  return siparisGecikenMi(o) && siparisYasGun(o) >= (gecikmeGunGet(o.id) * 2);
}
function siparisGecikmeSirala(arr){
  return [...arr].sort((a,b)=>{
    const ba = siparisBeklemedeMi(a) ? 1 : 0;
    const bb = siparisBeklemedeMi(b) ? 1 : 0;
    if(ba !== bb) return ba - bb; // beklemede olanlar en alta
    const ga = siparisGecikenMi(a) ? 1 : 0;
    const gb = siparisGecikenMi(b) ? 1 : 0;
    if(ga !== gb) return gb - ga;
    if(ga && gb) return siparisYasGun(b) - siparisYasGun(a);
    return 0;
  });
}
function gecikenBadge(o){
  if(!siparisGecikenMi(o)) return '';
  const gun = siparisYasGun(o);
  const limit = gecikmeGunGet(o.id);
  const alarm = siparisCokGecikenMi(o) ? ' 🚨' : '';
  return `<div class=\"geciken-badge\">⏰ ${gun} gün geçti / limit ${limit}${alarm}</div>`;
}
function beklemedeBadge(o){
  return siparisBeklemedeMi(o) ? '<div class="gecikme-bekle-badge">⏸️ Beklemede</div>' : '';
}

/* Siparisin parca/asama listesi: eski siparis -> urun sablonu; sablonsuz (ikas / urunlu elle) -> siparisin kendi parcalari
   (parca_sirasi sirasiyla, sonra adimlar anahtarlari). Yeni ekrandaki ky_parca_idleri ile ayni kural. */
function kyAsamaListesi(o){
  const sl=(typeof sablonlar!=='undefined'&&Array.isArray(sablonlar))?sablonlar:[];
  const s=sl.find(x=>x.urun_tipi===o.urun_tipi);
  if(s&&Array.isArray(s.asamalar)&&s.asamalar.length)return s.asamalar;
  let sira=o.parca_sirasi;if(typeof sira==='string'){try{sira=JSON.parse(sira)}catch(e){sira=null}}
  let adm=o.adimlar;if(typeof adm==='string'){try{adm=JSON.parse(adm)}catch(e){adm={}}}
  const anahtar=Object.keys(adm&&typeof adm==='object'?adm:{});
  const out=[];
  (Array.isArray(sira)?sira:[]).forEach(k=>{k=String(k);if(anahtar.includes(k)&&!out.includes(k))out.push(k);});
  anahtar.forEach(k=>{if(!out.includes(k))out.push(k);});
  return out.map(k=>({id:k,label:k,icon:'•'}));
}
function getSablon(urunTipi){
  return sablonlar.find(s => s.urun_tipi === urunTipi) || null;
}
function getDurum(id){
  return durumlar.find(d => Number(d.id) === Number(id)) || null;
}

function getDurumBadge(durum){
  const adRaw = String(durum?.ad || '').trim();
  const ad = adRaw.toLocaleLowerCase('tr-TR');

  if (ad === 'hazırlanıyor' || ad === 'hazirlaniyor') {
    return { cls: 'blue', label: durum.ad };
  }
  if (ad === 'hazır' || ad === 'hazir') {
    return { cls: 'green', label: durum.ad };
  }
  if (ad === 'beklemede' || ad === 'bekleme') {
    return { cls: 'yellow', label: durum.ad };
  }
  return { cls: 'gray', label: durum?.ad || '' };
}

function renderStats(){
  document.getElementById('st-toplam').textContent = siparisler.length;
  document.getElementById('st-acil').textContent = siparisler.filter(x => x.oncelik === 'acil' || x.oncelik === 'cok_acil').length;
  const ge=document.getElementById('st-geciken'); if(ge) ge.textContent = siparisler.filter(siparisGecikenMi).length;
  document.getElementById('st-uyarili').textContent = siparisler.filter(x => x.uyari_notu && String(x.uyari_notu).trim()).length;
  document.getElementById('st-hazir').textContent = siparisler.filter(x => {
    const d = getDurum(x.durum_id);
    const ad = String(d?.ad || '').trim().toLocaleLowerCase('tr-TR');
    return ad === 'hazır' || ad === 'hazir';
  }).length;
}

async function gunlukStatsYukle() {
  try {
    const d = await apiGet('api/istatistik.php?tip=bugun');
    document.getElementById('st-gun-hazir').textContent = d.hazirlanan || 0;
    document.getElementById('st-gun-kargo').textContent = d.kargolanan || 0;
  } catch(e) {}
}

// ---- DUYURU SİSTEMİ ----
let sonDuyuruId = parseInt(localStorage.getItem('monSonDuyuruId') || '0');
let popupAcik = false;

function duyuruSesiCal() {
  try {
    const ctx = new (window.AudioContext || window.webkitAudioContext)();
    [[880, 0, 0.18], [1108, 0.22, 0.42]].forEach(([freq, s, e]) => {
      const osc = ctx.createOscillator(), gain = ctx.createGain();
      osc.connect(gain); gain.connect(ctx.destination);
      osc.type = 'sine'; osc.frequency.value = freq;
      gain.gain.setValueAtTime(0, ctx.currentTime + s);
      gain.gain.linearRampToValueAtTime(0.2, ctx.currentTime + s + 0.04);
      gain.gain.linearRampToValueAtTime(0, ctx.currentTime + e);
      osc.start(ctx.currentTime + s);
      osc.stop(ctx.currentTime + e + 0.05);
    });
  } catch(e) {}
}

function duyuruKapat() {
  document.getElementById('duyuru-popup').style.display = 'none';
  popupAcik = false;
}

function duyuruPopupGoster(d) {
  if (popupAcik) return;
  const sure = (parseInt(d.popup_sure) || 8) * 1000;
  popupAcik = true;
  document.getElementById('popup-baslik').textContent = d.baslik;
  document.getElementById('popup-icerik').textContent = d.icerik;
  const popup = document.getElementById('duyuru-popup');
  const bar = document.getElementById('popup-sure-bar');
  popup.style.display = 'flex';
  bar.style.transition = 'none'; bar.style.width = '100%';
  requestAnimationFrame(() => {
    bar.style.transition = `width ${sure}ms linear`; bar.style.width = '0%';
  });
  setTimeout(() => { popup.style.display = 'none'; popupAcik = false; }, sure);
  duyuruSesiCal();
}

async function duyurularYukle() {
  try {
    const liste = await apiGet('api/duyurular.php');
    if (!Array.isArray(liste)) return;
    const aktifler = liste.filter(d => parseInt(d.aktif) === 1);
    // Üst alan — son 3
    const ust = aktifler.slice(0, 3);
    const ic = document.getElementById('duyuru-ust-ic');
    ic.innerHTML = ust.length ? ust.map((d, i) =>
      `<div class="duyuru-kart-ust">
        ${i === 0 ? '<span class="duyuru-kart-ust-yeni">YENİ</span>' : ''}
        <div class="duyuru-kart-ust-baslik">📢 ${d.baslik}</div>
        <div class="duyuru-kart-ust-icerik">${d.icerik}</div>
        <div class="duyuru-kart-ust-zaman">${new Date(d.olusturma).toLocaleString('tr-TR',{day:'2-digit',month:'short',hour:'2-digit',minute:'2-digit'})}</div>
      </div>`).join('') : '<span class="duyuru-ust-bos">📢 Henüz duyuru yok</span>';
    // Yeni duyuru popup
    if (aktifler.length > 0) {
      const en_yeni = aktifler[0];
      if (parseInt(en_yeni.id) > sonDuyuruId) {
        sonDuyuruId = parseInt(en_yeni.id);
        localStorage.setItem('monSonDuyuruId', sonDuyuruId);
        duyuruPopupGoster(en_yeni);
      }
    }
  } catch(e) {}
}

function renderWarningIcon(){
  return `
    <svg class="warnicon" viewBox="0 0 24 24" aria-hidden="true">
      <path d="M12 2L2 20h20L12 2z" fill="none" stroke="currentColor" stroke-width="2"/>
      <line x1="12" y1="8" x2="12" y2="13" stroke="currentColor" stroke-width="2"/>
      <circle cx="12" cy="17" r="1.5" fill="currentColor"/>
    </svg>
  `;
}



function monitorBitmekBadge(o, steps){
  const b = bitmekUzereBilgi(o, steps);
  if(!b.bitmekUzere) return '';
  return `<div class="mon-bitmek-badge">⚠️ Son aşama</div>`;
}

function renderMonitorProgress(o, steps){
  const toplam = Array.isArray(steps) ? steps.length : 0;
  const adimlar = o.adimlar || {};
  let tamam = 0;

  if(toplam > 0){
    steps.forEach(st => {
      if(adimlar && adimlar[st.id]) tamam++;
    });
  }

  const yuzde = toplam > 0 ? Math.round((tamam / toplam) * 100) : 0;
  const cls = yuzde === 100 ? 'p100' : (yuzde === 0 ? 'p0' : '');

  return `
    <div class="mon-progress ${cls}">
      <div class="mon-progress-top">
        <span>${tamam}/${toplam}</span>
        <span class="mon-progress-percent">%${yuzde}</span>
      </div>
      <div class="mon-progress-track">
        <div class="mon-progress-fill" style="width:${yuzde}%"></div>
      </div>
    </div>
  `;
}


function isSiparisReady(o, steps){
  const toplam = Array.isArray(steps) ? steps.length : 0;
  if(toplam <= 0) return false;

  const adimlar = o.adimlar || {};
  return steps.every(st => adimlar && adimlar[st.id]);
}

function renderHazirKutlamaBadge(o, steps){
  if(!newlyReadyIds || !newlyReadyIds.has(String(o.id))) return '';
  return `<div class="hazir-kutlama-badge">🎉 Hazır oldu</div>`;
}

function hazirSesiCal(){
  if(!audioCtx || !audioUnlocked) return;

  beep(660, 0.12, 0.00, 'triangle', 0.055);
  beep(880, 0.14, 0.14, 'triangle', 0.055);
  beep(990, 0.18, 0.30, 'triangle', 0.06);
}


function renderHazirMonitorList(){
  const box = document.getElementById('hazir-monitor-list');
  if(!box) return;
  if(!hazirSiparisler.length){
    box.innerHTML = '<div class="hazir-side-empty">Hazır/kargo bekleyen ürün yok</div>';
    return;
  }
  box.innerHTML = hazirSiparisler.map(o=>{
    const det = parseDetay(o.detaylar || '');
    const isim = det.ciftIsim || o.musteri_adi || o.siparis_no || '-';
    const tarih = det.tarih || o.tarih || '';
    return `<div class="hazir-side-item">
      <div class="hazir-side-name">${esc(isim)}</div>
      <div class="hazir-side-meta">${esc(o.siparis_no || '')} · ${esc(o.urun_tipi || '')}</div>
      ${tarih ? `<div class="hazir-side-date">${esc(tarih)}</div>` : ''}
    </div>`;
  }).join('');
}

function renderTable(){
  const tbody = document.getElementById('tbody');

  if(!siparisler.length){
    tbody.innerHTML = `<tr><td colspan="7" class="bos">aktif sipariş yok</td></tr>`;
    return;
  }

  tbody.innerHTML = siparisler.map(o => {
    const det = parseDetay(o.detaylar || '');
    const steps = kyAsamaListesi(o);
    const adimlar = o.adimlar || {};
    const adimKullanici = o.adim_kullanici || {};
    const durum = getDurum(o.durum_id);
    const durumBadge = getDurumBadge(durum);
    const onc = ONCELIK_DATA[o.oncelik] || ONCELIK_DATA.normal;
    const geciken=siparisGecikenMi(o);
    const beklemede=siparisBeklemedeMi(o);
    const cokGeciken=siparisCokGecikenMi(o);
    const rowCls = `${geciken ? 'r-geciken ' : ''}${cokGeciken ? 'r-cok-geciken ' : ''}${beklemede ? 'r-beklemede ' : ''}r-${o.oncelik}`;
    const uyari = String(o.uyari_notu || '').trim();
    const notlar = String(o.notlar || '').trim();

    const stepsHtml = steps.map(st => {
      const done = !!adimlar[st.id];
      const user = done ? (adimKullanici[st.id] || '') : '';
      return `
        <div class="step ${done ? 'done' : ''}">
          <div class="step-circle">${done ? '✓' : esc(st.icon || '○')}</div>
          <div class="step-label">${esc(st.label || '')}</div>
          <div class="step-user">${esc(user)}</div>
        </div>
      `;
    }).join('');

    return `
      <tr data-mon-id="${o.id}" class="${rowCls} ${bitmekUzereBilgi(o, steps).bitmekUzere ? 'bitmek-uzere' : ''} ${newlyReadyIds.has(String(o.id)) ? 'hazir-kutlama' : ''}">
        <td class="warncell">
          ${
            uyari
              ? `<div class="warn-inline">${renderWarningIcon()}<div class="warn-mini-box">${esc(uyari)}</div></div>`
              : ``
          }
        </td>

        <td class="mon-img-cell">
          <span class="mon-gorsel-ilk" data-mon-gorsel-id="${o.id}"></span>
        </td>

        <td>
          <div class="nameWrap">
            <div class="names">${esc(det.ciftIsim)}</div>
            ${det.tarih ? `<div class="customer">${esc(det.tarih)}</div>` : ``}
          </div>
        </td>

        <td>
          <div class="urun-chip">${esc(o.urun_tipi || '')}</div>
        </td>

        <td>
          <div class="status-stack">
            ${beklemedeBadge(o)}
            <div class="badge ${onc.cls}">
              <span class="dot"></span>
              <span>${esc(onc.label)}</span>
            </div>
            ${
              durum ? `
                <div class="badge ${durumBadge.cls}">
                  <span class="dot"></span>
                  <span>${esc(durumBadge.label)}</span>
                </div>
              ` : ''
            }
          </div>
        </td>

        <td class="asama-cell">
          ${gecikenBadge(o)}
          ${renderHazirKutlamaBadge(o, steps)}
          ${monitorBitmekBadge(o, steps)}
          ${renderMonitorProgress(o, steps)}
          <div class="steps">${stepsHtml}</div>
        </td>

        <td>
  <div class="note-flex">
    
    ${notlar ? `<div class="note-box">${esc(notlar)}</div>` : ''}

  </div>
</td>
      </tr>
    `;
  }).join('');
}


async function malzemeMonitorYukle(){
  const box = document.getElementById('malzeme-monitor-list');
  if(!box) return;

  try{
    const d = await apiGet('api/malzeme_notlari.php?limit=8');

    if(!Array.isArray(d) || !d.length){
      box.innerHTML = '<div class="side-empty">Şu an malzeme eksiği yok</div>';
      return;
    }

    box.innerHTML = d.map(n => `
      <div class="malzeme-side-item">
        ${esc(n.not_metni || '')}
        <div class="malzeme-side-meta">${esc(n.ekleyen_kullanici || '-')} · ${esc(n.olusturma_tarihi || '')}</div>
      </div>
    `).join('');
  }catch(e){
    box.innerHTML = '<div class="side-empty">Malzeme notları alınamadı</div>';
  }
}

async function emanetMonitorYukle(){
  const box = document.getElementById('emanet-monitor-list');
  if(!box) return;
  try{
    const d = await apiGet('api/emanetler.php?durum=acik&limit=80');
    if(!Array.isArray(d) || !d.length){
      box.innerHTML = '<div class="side-empty">Açık emanet yok</div>';
      return;
    }

    const gruplar = {};
    d.forEach(e => {
      const cari = (e.cari_adi || e.cari_dukkan || 'Cari seçilmedi').trim();
      if(!gruplar[cari]) gruplar[cari] = [];
      gruplar[cari].push(e);
    });

    box.innerHTML = Object.keys(gruplar).map((cari, idx) => {
      const items = gruplar[cari].slice().sort((a,b)=>{
        const av = a.islem_tipi === 'aldik' ? 1 : 0;
        const bv = b.islem_tipi === 'aldik' ? 1 : 0;
        if(av !== bv) return av - bv; // Alınanlarımız en altta
        return String(a.olusturma_tarihi||'').localeCompare(String(b.olusturma_tarihi||''));
      });
      const satirlar = items.map(e => {
        const tip = e.islem_tipi === 'aldik' ? 'Alınan' : 'Verilen';
        const cls = e.islem_tipi === 'aldik' ? 'aldik' : 'verdik';
        return `<div class="emanet-cari-line ${cls}">
          <div class="emanet-cari-main"><b>${esc(tip)}</b> · ${esc(e.malzeme || '')}</div>
          <div class="emanet-cari-person">${esc(e.ekleyen_kullanici || '-')} | ${esc(e.kisi_adi || '-')}</div>
          <div class="emanet-cari-meta">${esc(e.olusturma_tarihi || '')}</div>
        </div>`;
      }).join('');

      return `<div class="emanet-cari-card renk-${idx % 6}">
        <div class="emanet-cari-title"><span>${esc(cari)}</span><span class="emanet-cari-count">${items.length} kayıt</span></div>
        <div class="emanet-cari-lines">${satirlar}</div>
      </div>`;
    }).join('');
  }catch(e){
    box.innerHTML = '<div class="side-empty">Emanetler alınamadı</div>';
  }
}

/* SES SİSTEMİ */
function initAudio(){
  try{
    if(!audioCtx){
      audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    }
    if(audioCtx.state === 'suspended'){
      audioCtx.resume();
    }
    audioUnlocked = true;
    document.getElementById('sound-status').textContent = 'ses aktif';
  }catch(e){
    document.getElementById('sound-status').textContent = 'ses açılamadı';
  }
}

function beep(freq = 440, duration = 0.15, delay = 0, type = 'sine', volume = 0.05){
  if(!audioCtx || !audioUnlocked) return;
  const now = audioCtx.currentTime + delay;
  const osc = audioCtx.createOscillator();
  const gain = audioCtx.createGain();

  osc.type = type;
  osc.frequency.setValueAtTime(freq, now);

  gain.gain.setValueAtTime(0.0001, now);
  gain.gain.exponentialRampToValueAtTime(volume, now + 0.02);
  gain.gain.exponentialRampToValueAtTime(0.0001, now + duration);

  osc.connect(gain);
  gain.connect(audioCtx.destination);

  osc.start(now);
  osc.stop(now + duration + 0.03);
}

function playOncelikliSound(){
  beep(620, 0.12, 0.00, 'triangle', 0.05);
  beep(760, 0.12, 0.16, 'triangle', 0.05);
}

function playAcilSound(){
  beep(720, 0.15, 0.00, 'square', 0.06);
  beep(720, 0.15, 0.20, 'square', 0.06);
  beep(880, 0.18, 0.40, 'square', 0.06);
}

function playCokAcilSound(){
  beep(900, 0.12, 0.00, 'sawtooth', 0.07);
  beep(700, 0.12, 0.14, 'sawtooth', 0.07);
  beep(1000, 0.12, 0.28, 'sawtooth', 0.07);
  beep(700, 0.12, 0.42, 'sawtooth', 0.07);
  beep(1100, 0.18, 0.56, 'sawtooth', 0.08);
}

function handlePrioritySounds(newList){
  const newMap = {};
  const newlyOncelikli = [];
  const newlyAcil = [];
  const newlyCokAcil = [];

  newList.forEach(item => {
    newMap[item.id] = item.oncelik;

    if(!previousPriorityMap[item.id]){
      if(item.oncelik === 'oncelikli') newlyOncelikli.push(item.id);
      if(item.oncelik === 'acil') newlyAcil.push(item.id);
      if(item.oncelik === 'cok_acil') newlyCokAcil.push(item.id);
    } else if(previousPriorityMap[item.id] !== item.oncelik){
      if(item.oncelik === 'oncelikli') newlyOncelikli.push(item.id);
      if(item.oncelik === 'acil') newlyAcil.push(item.id);
      if(item.oncelik === 'cok_acil') newlyCokAcil.push(item.id);
    }
  });

  if(audioUnlocked){
    if(newlyOncelikli.length) playOncelikliSound();
    if(newlyAcil.length) setTimeout(playAcilSound, newlyOncelikli.length ? 500 : 0);
    if(newlyCokAcil.length) setTimeout(playCokAcilSound, (newlyOncelikli.length || newlyAcil.length) ? 1200 : 0);
  }

  previousPriorityMap = newMap;
}


function handleReadySounds(newList){
  const newMap = {};
  const yeniHazirlar = [];

  newList.forEach(item => {
    const steps = kyAsamaListesi(item);
    const ready = isSiparisReady(item, steps);

    newMap[item.id] = ready;

    if(previousReadyMap[item.id] !== undefined && !previousReadyMap[item.id] && ready){
      yeniHazirlar.push(String(item.id));
    }
  });

  newlyReadyIds = new Set(yeniHazirlar);

  if(audioUnlocked && yeniHazirlar.length){
    hazirSesiCal();
  }

  previousReadyMap = newMap;
}


/* === KY HOME: Monitor İlk Görsel Plugin === */
let kyMonitorGorselCache = {};
let kyMonitorGorselTimer = null;

function kyMonitorGorselUygula(){
  document.querySelectorAll('[data-mon-gorsel-id]').forEach(el=>{
    const id = String(el.getAttribute('data-mon-gorsel-id') || '');
    const src = kyMonitorGorselCache[id];

    if(src){
      if(el.dataset.src !== src){
        // Görsel değiştiyse önce belleğe al, sonra background değiştir. Blink böyle kesilir.
        const onceki = el.dataset.src || '';
        const img = new Image();
        img.onload = function(){
          el.style.backgroundImage = 'url("' + src.replace(/"/g, '\\"') + '")';
          el.dataset.src = src;
          if(!el.classList.contains('var')) el.classList.add('var');
        };
        img.onerror = function(){
          if(!onceki){
            el.classList.remove('var');
            el.style.backgroundImage = '';
            delete el.dataset.src;
          }
        };
        img.src = src;
      }else{
        if(!el.classList.contains('var')) el.classList.add('var');
      }
    }else{
      if(el.classList.contains('var')) el.classList.remove('var');
      if(el.dataset.src){
        el.style.backgroundImage = '';
        delete el.dataset.src;
      }
    }
  });
}

async function kyMonitorGorselYukle(){
  const ids = (siparisler || []).map(o=>o.id).filter(Boolean);
  if(!ids.length) return;
  try{
    const r = await fetch('api/siparis_gorselleri.php?ids=' + encodeURIComponent(ids.join(',')), {
      credentials:'same-origin',
      cache:'no-store'
    });
    const data = await r.json();
    if(!data || data.hata) return;

    const yeniCache = {};
    ids.forEach(id=>{
      const arr = data[String(id)] || data[id] || [];
      if(Array.isArray(arr) && arr.length && arr[0].dosya_yolu){
        yeniCache[String(id)] = String(arr[0].dosya_yolu);
      }
    });

    kyMonitorGorselCache = yeniCache;
    kyMonitorGorselUygula();
  }catch(e){
    console.warn('Monitor görselleri alınamadı:', e.message || e);
  }
}

function kyMonitorGorselPlanla(){ clearTimeout(kyMonitorGorselTimer); kyMonitorGorselTimer = setTimeout(kyMonitorGorselYukle, 30); }

async function loadData(){
  try{
    const [sip, sab, dur] = await Promise.all([
      apiGet('api/siparisler.php?filtre=aktif'),
      apiGet('api/sablonlar.php'),
      apiGet('api/durumlar.php')
    ]);

    const newSiparisler = Array.isArray(sip) ? sip : [];
    sablonlar = Array.isArray(sab) ? sab : [];
    durumlar = Array.isArray(dur) ? dur : [];

    await kyIsaretleriYukle(newSiparisler.map(o=>o.id));

    handlePrioritySounds(newSiparisler);
    handleReadySounds(newSiparisler);

    hazirSiparisler = newSiparisler.filter(siparisHazirMi);
    siparisler = siparisGecikmeSirala(newSiparisler.filter(x => !siparisHazirMi(x)));

    renderStats();
    renderHazirMonitorList();
    renderTable();
    kyMonitorGorselUygula();
    kyMonitorGorselYukle();
    gunlukStatsYukle();

    const now = new Date();
    document.getElementById('last-update').textContent = 'son: ' + now.toLocaleTimeString('tr-TR');
  }catch(e){
    document.getElementById('tbody').innerHTML = `<tr><td colspan="7" class="bos">veriler alınamadı</td></tr>`;
  }
}

function tickClock(){
  const now = new Date();
  document.getElementById('clock-time').textContent = now.toLocaleTimeString('tr-TR');
  document.getElementById('clock-date').textContent = now.toLocaleDateString('tr-TR', {
    day:'numeric',
    month:'long',
    weekday:'long'
  });
}

tickClock();
setInterval(tickClock, 1000);

window.addEventListener('click', initAudio, { once:true });
window.addEventListener('touchstart', initAudio, { once:true });

loadData();
malzemeMonitorYukle();
emanetMonitorYukle();
setInterval(loadData, 5000);
setInterval(malzemeMonitorYukle, 5000);
setInterval(emanetMonitorYukle, 7000);
duyurularYukle();
setInterval(duyurularYukle, 10000);
</script>

<script>
(function(){
let kySonSesId=Number(localStorage.getItem('kySonSesId')||0);
const sesMap={alkis:{label:'👏 Alkış!',freq:[520,660,780],dur:.16},helal:{label:'🔥 Helal!',freq:[440,660,880],dur:.18},basari:{label:'🏆 Başarı!',freq:[523,659,784,1046],dur:.14},komik:{label:'😂 Komik efekt!',freq:[330,250,390,220],dur:.13},acil:{label:'🚨 Acil uyarı!',freq:[880,880,440,440],dur:.18},tamamlandi:{label:'✅ Bir iş daha tamam!',freq:[523,659,784],dur:.16}};
function kyPop(text){const p=document.getElementById('ky-ses-pop'); if(!p)return; p.textContent=text; p.classList.add('ak'); document.body.classList.add('ky-ready-flash'); setTimeout(()=>p.classList.remove('ak'),1700); setTimeout(()=>document.body.classList.remove('ky-ready-flash'),1600);}
function kyBeep(tip){const cfg=sesMap[tip]||sesMap.basari; kyPop(cfg.label); try{const AC=window.AudioContext||window.webkitAudioContext; const ctx=new AC(); let t=ctx.currentTime; cfg.freq.forEach(f=>{const osc=ctx.createOscillator(); const gain=ctx.createGain(); osc.type=tip==='komik'?'square':'sine'; osc.frequency.setValueAtTime(f,t); gain.gain.setValueAtTime(.0001,t); gain.gain.exponentialRampToValueAtTime(tip==='acil'?.22:.16,t+.02); gain.gain.exponentialRampToValueAtTime(.0001,t+cfg.dur); osc.connect(gain); gain.connect(ctx.destination); osc.start(t); osc.stop(t+cfg.dur+.02); t+=cfg.dur+.035;}); setTimeout(()=>ctx.close&&ctx.close(),1800);}catch(e){console.warn('Ses çalınamadı',e);}}
function kyMotivasyonYukle(){fetch('data/motivasyon.json?'+Date.now()).then(r=>r.json()).then(list=>{if(!Array.isArray(list)||!list.length)return; const now=new Date(); const start=new Date(now.getFullYear(),0,0); const gun=Math.floor((now-start)/86400000); const el=document.getElementById('ky-motivasyon'); if(el)el.textContent=list[gun%list.length];}).catch(()=>{});}
function kySesKontrol(){fetch('api/ses_kontrol.php?son='+kySonSesId+'&_='+Date.now()).then(r=>r.json()).then(list=>{if(!Array.isArray(list))return; list.forEach(ev=>{kySonSesId=Math.max(kySonSesId,Number(ev.id||0)); localStorage.setItem('kySonSesId',String(kySonSesId)); kyBeep(ev.tip);});}).catch(()=>{});}
kyMotivasyonYukle(); setInterval(kyMotivasyonYukle,3600000); setTimeout(kySesKontrol,1000); setInterval(kySesKontrol,1500);
})();
</script>

<script>(function(){if(window.__ky_ses_monitor_dynamic)return;window.__ky_ses_monitor_dynamic=true;let son=Number(localStorage.getItem('kySonSesId')||0);let labels={};function pop(t){const p=document.getElementById('ky-ses-pop');if(!p)return;p.textContent=t;p.classList.add('ak');setTimeout(()=>p.classList.remove('ak'),1600)}function beep(tip,label){pop(label||tip);try{const AC=window.AudioContext||window.webkitAudioContext,ctx=new AC(),maps={acil:[880,520,880],komik:[330,240,390],alkis:[520,660,780],helal:[440,660,880],basari:[523,659,784],tamamlandi:[523,659,784]},arr=maps[tip]||[523,659,784];let t=ctx.currentTime;arr.forEach(f=>{const o=ctx.createOscillator(),g=ctx.createGain();o.type=tip==='komik'?'square':'sine';o.frequency.setValueAtTime(f,t);g.gain.setValueAtTime(.0001,t);g.gain.exponentialRampToValueAtTime(tip==='acil'?.22:.15,t+.02);g.gain.exponentialRampToValueAtTime(.0001,t+.16);o.connect(g);g.connect(ctx.destination);o.start(t);o.stop(t+.18);t+=.19});setTimeout(()=>ctx.close&&ctx.close(),1500)}catch(e){}}function load(){fetch('api/ses_yonetimi.php?_='+Date.now()).then(r=>r.json()).then(j=>{labels={};(j.sounds||[]).forEach(s=>labels[s.key]=s.label);const list=j.motivations||[];if(list.length){const d=new Date(),start=new Date(d.getFullYear(),0,0),gun=Math.floor((d-start)/86400000),el=document.getElementById('ky-motivasyon');if(el)el.textContent=list[gun%list.length]}}).catch(()=>{})}function check(){fetch('api/ses_kontrol.php?son='+son+'&_='+Date.now()).then(r=>r.json()).then(list=>{if(!Array.isArray(list))return;list.forEach(ev=>{son=Math.max(son,Number(ev.id||0));localStorage.setItem('kySonSesId',String(son));beep(ev.tip,ev.baslik||labels[ev.tip]||ev.tip)})}).catch(()=>{})}load();setInterval(load,60000);setTimeout(check,1000);setInterval(check,1500)})();</script>
<script>(function(){if(window.__ky_real_sound_player)return;window.__ky_real_sound_player=true;let son=Number(localStorage.getItem('kySonSesId')||0);function pop(t){const p=document.getElementById('ky-ses-pop');if(!p)return;p.textContent=t;p.classList.add('ak');setTimeout(()=>p.classList.remove('ak'),1600)}function beep(){try{const AC=window.AudioContext||window.webkitAudioContext,ctx=new AC();let t=ctx.currentTime;[523,659,784].forEach(f=>{const o=ctx.createOscillator(),g=ctx.createGain();o.frequency.value=f;g.gain.setValueAtTime(.0001,t);g.gain.exponentialRampToValueAtTime(.15,t+.02);g.gain.exponentialRampToValueAtTime(.0001,t+.16);o.connect(g);g.connect(ctx.destination);o.start(t);o.stop(t+.18);t+=.19});setTimeout(()=>ctx.close&&ctx.close(),1200)}catch(e){}}function play(ev){pop(ev.baslik||ev.tip);if(ev.dosya){const a=new Audio('assets/sounds/'+ev.dosya);a.volume=.85;a.play().catch(()=>beep());}else beep()}function loadMot(){fetch('data/motivasyon.json?_='+Date.now()).then(r=>r.json()).then(list=>{if(Array.isArray(list)&&list.length){const d=new Date(),start=new Date(d.getFullYear(),0,0),gun=Math.floor((d-start)/86400000),el=document.getElementById('ky-motivasyon');if(el)el.textContent=list[gun%list.length]}}).catch(()=>{})}function check(){fetch('api/ses_kontrol.php?son='+son+'&_='+Date.now()).then(r=>r.json()).then(list=>{if(!Array.isArray(list))return;list.forEach(ev=>{son=Math.max(son,Number(ev.id||0));localStorage.setItem('kySonSesId',String(son));play(ev)})}).catch(()=>{})}loadMot();setInterval(loadMot,60000);setTimeout(check,1000);setInterval(check,1500)})();</script>
</body>
</html>