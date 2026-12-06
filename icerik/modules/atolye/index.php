<?php require_once 'config.php'; if(empty($_SESSION['uid'])||$_SESSION['rol']!=='admin'){ header('Location: giris.php'); exit; } ?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Yönetici — Atölye</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#f6f7fb;--s1:#ffffff;--s2:#fafbff;--s3:#f1f3f9;
  --b1:#e3e7f0;--b2:#cfd6e4;--b3:#b8c1d3;
  --t1:#1b2230;--t2:#4a5668;--t3:#7d8899;
  --acc:#5c35e8;--acc2:#ede9ff;--accb:#4828cc;
  --red:#d42020;--redd:#fff3f3;--redb:#ffd0d0;--redbb:#b01818;
  --grn:#16923e;--grnd:#f2fff7;--grnb:#b8f0ce;--grnbb:#127832;
  --ora:#c55010;--orad:#fff8f2;--orab:#ffd8b0;--orabb:#a04010;
  --blu:#1860c8;--blud:#f0f6ff;--blub:#bbd8ff;--blubb:#1050a8;
  --yel:#8f6900;--yeld:#fffaf0;--yelb:#ffe2a0;--yelbb:#806000;
  --shadow-sm:0 1px 3px rgba(12,18,28,.06),0 1px 2px rgba(12,18,28,.04);
  --shadow-md:0 6px 18px rgba(12,18,28,.08),0 2px 6px rgba(12,18,28,.05);
}
*{box-sizing:border-box;margin:0;padding:0}
html{height:100%}
body{background:var(--bg);color:var(--t1);font-family:'Inter',sans-serif;font-size:15px;height:100%;display:flex;flex-direction:column}
.hdr{background:var(--s1);border-bottom:1px solid var(--b1);padding:12px 20px;display:flex;align-items:center;gap:12px;flex-shrink:0;box-shadow:var(--shadow-sm)}
.hdr-logo{font-family:'IBM Plex Mono',monospace;font-size:14px;color:var(--t3);margin-right:6px}
.hdr-logo b{color:var(--acc)}
.stats{display:flex;gap:18px;margin-left:auto}
.stat{text-align:center;cursor:pointer;padding:4px 10px;border-radius:8px;transition:background .15s}
.stat:hover{background:var(--s3)}
.stat-n{font-family:'IBM Plex Mono',monospace;font-size:22px;font-weight:700;color:var(--acc);line-height:1}
.stat-l{font-size:11px;color:var(--t3);text-transform:uppercase;letter-spacing:.1em;margin-top:2px}
.hdr-btns{display:flex;gap:6px;align-items:center}
.btn{font-family:'IBM Plex Mono',monospace;font-size:12px;padding:8px 14px;background:transparent;border:1px solid var(--b2);color:var(--t2);cursor:pointer;border-radius:6px;text-decoration:none;display:inline-block;white-space:nowrap;transition:all .15s}
.btn:hover{background:var(--s3);border-color:var(--b3)}
.btn.prime{background:var(--acc);border-color:var(--acc);color:#fff;font-weight:600}
.btn.prime:hover{background:var(--accb);border-color:var(--accb)}
.notif-banner{background:var(--s1);border-bottom:1px solid var(--b1);padding:0;max-height:0;overflow:hidden;transition:max-height .3s,padding .3s;flex-shrink:0}
.notif-banner.ak{max-height:96px;padding:12px 20px}
.notif-inner{display:flex;align-items:center;gap:10px;font-size:13px}
.ndot{width:8px;height:8px;border-radius:50%;flex-shrink:0}
.ndot.yeni{background:var(--grn)} .ndot.durum{background:var(--blu)} .ndot.asama{background:var(--acc)} .ndot.not{background:var(--yel)} .ndot.gonderildi{background:var(--grn)}
.tabs{display:flex;background:var(--s1);border-bottom:1px solid var(--b1);flex-shrink:0;overflow-x:auto}
.tabs::-webkit-scrollbar{display:none}
.tab{font-family:'IBM Plex Mono',monospace;font-size:12px;padding:12px 16px;background:transparent;border:none;border-bottom:2px solid transparent;color:var(--t3);cursor:pointer;white-space:nowrap;font-weight:500;transition:all .15s}
.tab:hover{color:var(--t1)}
.tab.ak{border-bottom-color:var(--acc);color:var(--acc)}
.tb{display:flex;align-items:center;gap:8px;padding:12px 16px;flex-wrap:wrap;border-bottom:1px solid var(--b1);background:var(--s1);flex-shrink:0}
.filtre-panel{background:var(--s2);border-bottom:1px solid var(--b1);padding:12px 16px;display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end}
.fp-grup{display:flex;flex-direction:column;gap:4px}
.fp-l{font-size:11px;color:var(--t3);font-family:'IBM Plex Mono',monospace;text-transform:uppercase;letter-spacing:.08em}
.fp-i{font-size:13px;padding:7px 9px;background:var(--s1);border:1px solid var(--b2);color:var(--t1);border-radius:5px;outline:none;font-family:'IBM Plex Mono',monospace}
.fp-i:focus{border-color:var(--acc)}
.fp-btn{font-size:12px;padding:8px 14px;background:var(--acc);border:none;color:#fff;font-weight:600;cursor:pointer;border-radius:5px;align-self:flex-end;font-family:'IBM Plex Mono',monospace}
.tbl-wrap{flex:1;overflow:auto;background:var(--bg)}
table{width:100%;border-collapse:separate;border-spacing:0 2px;min-width:1180px;padding:8px 10px;table-layout:fixed}
thead th{font-family:'IBM Plex Mono',monospace;font-size:10px;font-weight:600;color:var(--t3);text-transform:uppercase;letter-spacing:.12em;padding:8px 12px;text-align:left;white-space:nowrap;background:transparent}
tbody tr{background:var(--s1);box-shadow:var(--shadow-sm)}
tbody tr td:first-child{border-radius:12px 0 0 12px}
tbody tr td:last-child{border-radius:0 12px 12px 0}
td{padding:0 12px;vertical-align:middle;border-top:1px solid var(--b1);border-bottom:1px solid var(--b1)}
td:first-child{border-left:1px solid var(--b1)}
td:last-child{border-right:1px solid var(--b1)}
tbody tr{height:auto;min-height:86px;cursor:pointer;transition:box-shadow .15s}
tbody tr:hover{box-shadow:var(--shadow-md)}
tbody tr.r-cok_acil td:first-child{border-left:4px solid #ff1010!important}
tbody tr.r-cok_acil{background:#fff5f5;animation:pulse-row 1.5s infinite}
tbody tr.r-geciken{background:#fff1f1;animation:pulse-row 1.8s infinite}
tbody tr.r-geciken td:first-child{border-left:6px solid #ff1010!important}
.geciken-badge{display:inline-flex;align-items:center;gap:4px;margin-bottom:6px;padding:4px 8px;border-radius:999px;background:#fff1f1;border:1px solid #ffb4b4;color:#d42020;font-family:'IBM Plex Mono',monospace;font-size:10px;font-weight:900}
tbody tr.r-acil td:first-child{border-left:4px solid var(--red)!important}
tbody tr.r-acil{background:#fff8f8}
tbody tr.r-oncelikli td:first-child{border-left:3px solid var(--blu)!important}
@keyframes pulse-row{0%,100%{opacity:1}50%{opacity:.88}}
.c-no{font-family:'IBM Plex Mono',monospace;font-size:13px;font-weight:700;color:var(--acc)}
.c-isim-buyuk{
  font-size:22px;
  font-weight:800;
  color:var(--t1);
  letter-spacing:-.3px;
  line-height:1.25;
  display:flex;align-items:center;gap:6px;flex-wrap:wrap;
  white-space:normal;
  word-break:break-word;
  overflow-wrap:anywhere;
  display:block;
}

.c-tarih{
  display:block;
  font-size:15px;
  font-weight:700;
  color:var(--t2);
  margin-top:6px;
  white-space:normal;
}
.c-urun{
  font-family:'IBM Plex Mono',monospace;
  font-size:13px;font-weight:900;color:var(--t1);
  display:block;margin-bottom:6px;
  letter-spacing:-.2px;line-height:1.3;
}

/* ── Tablo sütun genişlikleri ──────────────────────────────── */
.th-sipno,.td-sipno{width:110px;min-width:100px;padding:8px 14px;vertical-align:middle;text-align:center}
.c-siparis-tarih{font-family:'IBM Plex Mono',monospace;font-size:13px;font-weight:800;color:var(--t1);margin-bottom:5px;letter-spacing:-.2px}
.th-konsept,.td-konsept{width:130px;min-width:120px;padding:8px 14px;vertical-align:middle;text-align:center}
.td-konsept{display:table-cell}
.td-konsept > *{display:block;margin:0 auto}

/* ── Sütun gizle/göster ──────────────────────────────────── */
.col-gizli{display:none!important}
.sutun-toggle-btn{
  display:inline-flex;align-items:center;gap:5px;
  padding:4px 10px;border-radius:6px;cursor:pointer;
  font-family:'IBM Plex Mono',monospace;font-size:10px;font-weight:700;
  border:1.5px solid var(--b2);background:var(--s1);color:var(--t2);
  transition:all .12s;white-space:nowrap;user-select:none;
}
.sutun-toggle-btn:hover{border-color:var(--acc);color:var(--acc);background:var(--acc2)}
.sutun-toggle-btn.gizli{background:var(--s2);color:var(--t3);border-style:dashed}
.sutun-panel{
  display:none;position:absolute;top:100%;right:0;z-index:50;
  background:var(--s1);border:1px solid var(--b1);border-radius:10px;
  box-shadow:0 8px 24px rgba(12,18,28,.12);padding:10px 14px;
  min-width:200px;
}
.sutun-panel.ak{display:block}
.sutun-panel-wrap{position:relative;display:inline-block}
.sutun-panel-bas{font-family:'IBM Plex Mono',monospace;font-size:9px;font-weight:800;
  color:var(--t3);text-transform:uppercase;letter-spacing:.08em;margin-bottom:8px}
.sutun-panel-list{display:flex;flex-direction:column;gap:4px}
.sutun-panel-item{
  display:flex;align-items:center;gap:8px;padding:5px 8px;
  border-radius:6px;cursor:pointer;font-size:12px;font-weight:600;color:var(--t1);
  border:1px solid transparent;transition:all .1s;
}
.sutun-panel-item:hover{background:var(--s2);border-color:var(--b1)}
.sutun-panel-item input[type=checkbox]{
  width:15px;height:15px;accent-color:var(--acc);cursor:pointer;flex-shrink:0;
}
.th-musteri,.td-musteri{width:240px;min-width:180px;padding:10px 10px;vertical-align:middle;text-align:center}
.th-urun,.td-urun{width:180px;min-width:150px;padding:8px 10px;vertical-align:middle;text-align:center}
.th-durum,.td-durum{width:130px;min-width:110px;padding:8px 10px;vertical-align:top;text-align:center}
.th-asama,.td-asama{width:240px;min-width:200px;padding:8px 10px;vertical-align:middle;text-align:center}
.th-not,.td-not{width:280px;min-width:220px;padding:8px 10px;vertical-align:middle;text-align:center;border-right:2px solid var(--b2)}
.th-atanan,.td-atanan{width:110px;min-width:90px;padding:8px 10px;vertical-align:top}
.th-islem,.td-islem{width:80px;min-width:70px;padding:8px 10px;vertical-align:middle;text-align:center}

/* ── Tablo th stilleri ─────────────────────────────────────── */
thead th{
  font-family:'IBM Plex Mono',monospace;font-size:10px;font-weight:700;
  text-transform:uppercase;letter-spacing:.08em;
  color:var(--t3);background:var(--s2);
  padding:8px 10px;border-bottom:2px solid var(--b1);
  position:sticky;top:0;z-index:2;white-space:nowrap;
}
thead th.th-asama{ text-align:center; }
thead th.th-urun{ text-align:center; }
thead th.th-konsept{ text-align:center; }
thead th.th-musteri{ text-align:center; }
thead th.th-durum{ text-align:center; }
thead th.th-not{ border-right:2px solid var(--b2);text-align:center; }
thead th.th-islem{ text-align:center; }
thead th.th-sipno{ text-align:center;border-right:2px solid var(--b2); }
.td-sipno{ border-right:2px solid var(--b2); }

/* ── Satır hover ───────────────────────────────────────────── */
tbody tr{border-bottom:1px solid var(--b1);transition:background .1s}
tbody tr:hover:not(.tsv-secili){background:var(--s2)}

/* ── Uyarı kutusu (not hücresi) ────────────────────────────── */
.uyari-kutu{
  font-size:11px;font-weight:700;line-height:1.4;
  padding:6px 8px;border-radius:6px;margin-bottom:6px;
  background:var(--yeld);border:1px solid var(--yelb);color:var(--yel);
  white-space:pre-line;
}

/* ── İşlem butonları ───────────────────────────────────────── */
.islem-btn{
  display:flex;align-items:center;justify-content:center;
  width:32px;height:28px;border-radius:6px;cursor:pointer;
  font-size:14px;border:1px solid var(--b2);background:var(--s1);
  color:var(--t2);transition:all .12s;
}
.islem-btn:hover{border-color:var(--acc);color:var(--acc);background:var(--acc2)}
.islem-uretim:hover{border-color:var(--grn);color:var(--grn);background:var(--grnd)}
.islem-sil:hover{border-color:var(--red);color:var(--red);background:var(--redd)}

/* ── SVG durum rozetleri daha kompakt ──────────────────────── */
.svgdurum-wrap{margin-top:6px}
.svgdurum-badge{font-size:9px;padding:2px 6px}

/* ── Kesim tik kompakt ─────────────────────────────────────── */
.kesim-tik-wrap{margin-top:6px}
.kesim-tik{font-size:10px;padding:3px 8px}
.kesim-tik-lbl{font-size:8px}

/* ── c-isim-buyuk düzelt (display:block override) ─────────── */
.c-isim-buyuk{display:flex!important;align-items:center;justify-content:center;gap:6px;flex-wrap:wrap;font-size:18px;text-align:center}
.c-tarih{font-size:18px;font-weight:800;margin-top:2px;color:var(--t2);text-align:center;letter-spacing:-.3px;line-height:1.25}

/* ── WA butonu mini ────────────────────────────────────────── */
.wa-bul-btn{
  font-size:10px;padding:2px 6px;margin-top:4px;display:inline-block;
  background:var(--grnd);border:1px solid var(--grnb);color:var(--grn);
  border-radius:4px;cursor:pointer;font-family:'IBM Plex Mono',monospace;font-weight:700;
}
.onc-b{font-family:'IBM Plex Mono',monospace;font-size:11px;font-weight:700;padding:4px 10px;border-radius:20px}
.uyari-indc{font-size:18px;cursor:help;margin-left:2px}
.asmini{display:flex;gap:6px;align-items:center;flex-wrap:wrap;padding:4px 0;justify-content:center}
.as-grp{display:flex;flex-direction:column;align-items:center;gap:3px}
.asc{width:30px;height:30px;border-radius:50%;border:2px solid var(--b2);background:var(--s2);display:flex;align-items:center;justify-content:center;font-size:13px;cursor:pointer;position:relative;transition:all .15s}
.asc.bitti{background:var(--grnd);border-color:var(--grn)}
.asc.bitti::after{content:'✓';position:absolute;font-size:13px;font-weight:800;color:var(--grn)}
.asc.bitti .asicon{display:none}
.asc:hover:not(.bitti){border-color:var(--acc);background:var(--acc2)}
.as-kim{font-size:10px;color:var(--acc);font-family:'IBM Plex Mono',monospace;text-align:center;max-width:36px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:500}
.not-ta{font-size:12px;padding:6px 8px;background:var(--s2);border:1px solid var(--b1);color:var(--t1);border-radius:6px;outline:none;width:100%;resize:vertical;min-height:66px;font-family:Inter,sans-serif;line-height:1.4;transition:all .15s}
.not-ta:focus{border-color:var(--acc);background:var(--s1)}
.not-ta.dolu{border-color:var(--orabb);background:var(--orad);color:var(--ora)}
.ssel{font-family:'IBM Plex Mono',monospace;font-size:11px;padding:6px 8px;background:var(--s1);border:1px solid var(--b2);color:var(--t1);cursor:pointer;outline:none;appearance:none;border-radius:6px;transition:border-color .15s}
.ssel:focus{border-color:var(--acc)}
.del-btn{width:28px;height:28px;background:transparent;border:1px solid var(--b2);color:var(--t3);cursor:pointer;font-size:15px;border-radius:6px;display:flex;align-items:center;justify-content:center;transition:all .15s}
.del-btn:hover{border-color:var(--red);color:var(--red);background:var(--redd)}
.gnd-btn{font-family:'IBM Plex Mono',monospace;font-size:11px;font-weight:600;padding:6px 10px;background:var(--grnd);border:1px solid var(--grnb);color:var(--grn);cursor:pointer;border-radius:6px}
.gnd-btn:hover{background:var(--grnb)}
.duz-btn{font-family:'IBM Plex Mono',monospace;font-size:11px;padding:6px 10px;background:var(--s2);border:1px solid var(--b2);color:var(--t2);cursor:pointer;border-radius:6px}
.sekme{display:none;flex:1;overflow:auto;flex-direction:column}
.sekme.ak{display:flex}
.panel{padding:16px;display:flex;flex-direction:column;gap:10px;overflow-y:auto}
.pkart{background:var(--s1);border:1px solid var(--b1);border-radius:12px;padding:16px;box-shadow:var(--shadow-sm)}
.pkart-bas{font-family:'IBM Plex Mono',monospace;font-size:12px;font-weight:600;color:var(--acc);margin-bottom:12px;text-transform:uppercase;letter-spacing:.08em}
.fgrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px}
.fg{display:flex;flex-direction:column;gap:4px}
.fg.full{grid-column:1/-1}
.fl{font-size:11px;color:var(--t3);font-family:'IBM Plex Mono',monospace;text-transform:uppercase;letter-spacing:.1em}
.fi,.fsel{font-family:'Inter',sans-serif;font-size:14px;padding:10px 12px;background:var(--s2);border:1.5px solid var(--b2);color:var(--t1);outline:none;border-radius:8px;width:100%;appearance:none;transition:border-color .15s}
.fi:focus,.fsel:focus{border-color:var(--acc);background:var(--s1)}
.fi.uyari-fi{border-color:var(--yelb);background:var(--yeld)}
textarea.fi{resize:vertical;min-height:100px;line-height:1.6}
.overlay{position:fixed;inset:0;background:rgba(26,26,46,.5);z-index:100;display:flex;align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(3px)}
.modal{background:var(--s1);border:1px solid var(--b1);border-radius:14px;padding:26px;width:100%;max-width:580px;max-height:92vh;overflow-y:auto;box-shadow:var(--shadow-md)}
.modal h2{font-family:'IBM Plex Mono',monospace;font-size:15px;font-weight:700;color:var(--acc);margin-bottom:18px;text-transform:uppercase}
.modal-btns{display:flex;gap:8px;margin-top:18px;justify-content:flex-end}
.btn-iptl{font-family:'IBM Plex Mono',monospace;font-size:12px;padding:9px 16px;background:transparent;border:1.5px solid var(--b2);color:var(--t2);cursor:pointer;border-radius:7px}
.btn-kaydet{font-family:'IBM Plex Mono',monospace;font-size:12px;padding:9px 20px;background:var(--acc);border:none;color:#fff;font-weight:700;cursor:pointer;border-radius:7px}
.conf-overlay{position:fixed;inset:0;background:rgba(26,26,46,.6);z-index:200;display:flex;align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(4px)}
.conf-modal{background:var(--s1);border:1px solid var(--b1);border-radius:14px;padding:26px;width:100%;max-width:380px;text-align:center;box-shadow:var(--shadow-md)}
.conf-modal h3{font-size:17px;font-weight:700;color:var(--t1);margin-bottom:8px}
.conf-modal p{font-size:13px;color:var(--t2);line-height:1.6;margin-bottom:20px}
.conf-btns{display:flex;gap:10px}
.conf-no{flex:1;padding:12px;background:var(--redd);border:1.5px solid var(--redb);color:var(--red);font-weight:700;font-size:13px;cursor:pointer;border-radius:9px}
.conf-evet{flex:2;padding:12px;background:var(--grnd);border:1.5px solid var(--grnb);color:var(--grn);font-weight:700;font-size:13px;cursor:pointer;border-radius:9px}
.sil-onay-kutu{display:flex;align-items:center;gap:10px;background:var(--redd);border:1.5px solid var(--redb);border-radius:8px;padding:12px 14px;margin-bottom:16px;cursor:pointer;transition:all .15s;user-select:none}
.sil-onay-kutu:hover{background:#ffe0e0}
.sil-onay-kutu input[type=checkbox]{width:18px;height:18px;cursor:pointer;accent-color:var(--red);flex-shrink:0}
.sil-onay-kutu label{font-size:13px;font-weight:600;color:var(--red);cursor:pointer;line-height:1.4}
.sil-btn-disabled{opacity:.35;cursor:not-allowed!important;pointer-events:none}
.rapor-kart{background:var(--s1);border:1px solid var(--b1);border-radius:10px;padding:16px;text-align:center;box-shadow:var(--shadow-sm)}
.rapor-n{font-family:'IBM Plex Mono',monospace;font-size:30px;font-weight:700;color:var(--acc)}
.rapor-l{font-size:11px;color:var(--t3);margin-top:4px;text-transform:uppercase;font-family:'IBM Plex Mono',monospace}
.rapor-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:10px;margin-bottom:14px}
.progress-bar{height:5px;background:var(--b1);border-radius:3px;margin-top:5px;overflow:hidden}
.progress-fill{height:100%;background:var(--grn);border-radius:3px;transition:width .5s}
.ae-list{display:flex;flex-direction:column;gap:6px;margin-bottom:8px}
.ae-row{display:flex;gap:6px;align-items:center}
.ae-row input{flex:1;font-size:12px;padding:6px 8px;background:var(--s2);border:1px solid var(--b2);color:var(--t1);border-radius:5px;outline:none}
.ae-icon{width:56px;text-align:center}
.rm-btn{width:26px;height:26px;background:transparent;border:1px solid var(--b2);color:var(--t3);cursor:pointer;border-radius:4px;font-size:14px;display:flex;align-items:center;justify-content:center}
.add-btn{font-size:11px;padding:7px 14px;background:transparent;border:1.5px dashed var(--b2);color:var(--t3);cursor:pointer;border-radius:6px;font-family:'IBM Plex Mono',monospace;margin-top:4px}
.yetki-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:5px;margin-top:8px}
.yetki-item{display:flex;align-items:center;gap:6px;font-size:12px;color:var(--t1);cursor:pointer;padding:5px 8px;border-radius:5px;border:1px solid var(--b1);transition:all .15s}
.log-row{display:flex;gap:10px;align-items:baseline;padding:8px 0;border-bottom:1px solid var(--b1);font-size:12px}
.log-kim{font-family:'IBM Plex Mono',monospace;font-size:11px;color:var(--acc);min-width:80px;font-weight:600}
.log-tarih{font-size:10px;color:var(--t3);white-space:nowrap;font-family:'IBM Plex Mono',monospace}
.log-txt{color:var(--t2);flex:1}
.yukluyor{text-align:center;padding:40px;color:var(--t3);font-family:'IBM Plex Mono',monospace;font-size:13px}



/* ADMIN TODO / YAPILACAKLAR PANELİ */
.siparis-main{flex:1;min-height:0;display:grid;grid-template-columns:minmax(0,1fr) var(--ky-todo-w,315px) var(--ky-payment-w,315px);gap:10px;padding:0 10px 10px;background:var(--bg);overflow:hidden}
.siparis-main .tbl-wrap{min-width:0;border-radius:0;overflow:auto}
.admin-todo-panel{background:var(--s1);border:1px solid var(--b1);border-radius:12px;box-shadow:var(--shadow-sm);margin-top:8px;display:flex;flex-direction:column;min-height:0;overflow:hidden}
.admin-todo-head{padding:12px 14px 8px;border-bottom:1px solid var(--b1);display:flex;align-items:center;justify-content:space-between;gap:8px}
.admin-todo-title{font-family:'IBM Plex Mono',monospace;font-size:12px;font-weight:800;color:var(--acc);text-transform:uppercase;letter-spacing:.08em}
.admin-todo-sub{font-size:10px;color:var(--t3);margin-top:3px;font-family:'IBM Plex Mono',monospace}
.admin-todo-form{display:flex;gap:6px;padding:10px 12px;border-bottom:1px solid var(--b1);background:var(--s2)}
.admin-todo-input{flex:1;min-width:0;font-size:13px;padding:9px 10px;background:var(--s1);border:1px solid var(--b2);border-radius:8px;outline:none;color:var(--t1);font-family:'Inter',sans-serif}
.admin-todo-input:focus{border-color:var(--acc);box-shadow:0 0 0 3px rgba(92,53,232,.08)}
.admin-todo-add{width:38px;border:none;border-radius:8px;background:var(--acc);color:#fff;font-size:20px;font-weight:800;cursor:pointer;line-height:1}
.admin-todo-add:hover{background:var(--accb)}
.admin-todo-list{padding:8px 10px;display:flex;flex-direction:column;gap:7px;overflow:auto;min-height:0;flex:1}
.admin-todo-item{border:1px solid var(--b1);background:var(--s2);border-radius:10px;padding:9px 9px 8px;display:flex;gap:8px;align-items:flex-start;box-shadow:var(--shadow-sm);position:relative}
.admin-todo-item.acil{border-color:#ffb4b4;background:#fff5f5}
.admin-todo-item.sabit{box-shadow:0 0 0 2px rgba(92,53,232,.10)}
.admin-todo-item.bitti{opacity:.62;background:#f7f7f7}
.admin-todo-item.bitti .admin-todo-text{text-decoration:line-through;color:var(--t3)}
.admin-todo-text{font-size:13px;line-height:1.45;color:var(--t1);font-weight:650;white-space:pre-wrap;word-break:break-word;flex:1}
.admin-todo-meta{font-family:'IBM Plex Mono',monospace;font-size:9px;color:var(--t3);margin-top:5px;display:flex;gap:5px;flex-wrap:wrap;align-items:center}
.admin-todo-badge{font-family:'IBM Plex Mono',monospace;font-size:9px;font-weight:800;border-radius:999px;padding:2px 6px;background:var(--s1);border:1px solid var(--b2);color:var(--t3)}
.admin-todo-badge.acil{background:var(--redd);border-color:var(--redb);color:var(--red)}
.admin-todo-actions{display:flex;gap:4px;flex-wrap:wrap;justify-content:flex-end;width:82px;flex-shrink:0}
.admin-todo-mini{width:24px;height:24px;border:1px solid var(--b2);background:var(--s1);color:var(--t2);border-radius:7px;cursor:pointer;font-size:13px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.admin-todo-mini:hover{border-color:var(--acc);color:var(--acc)}
.admin-todo-mini.ok{border-color:var(--grnb);background:var(--grnd);color:var(--grn)}
.admin-todo-mini.fire{border-color:var(--redb);background:var(--redd);color:var(--red)}
.admin-todo-del{width:24px;height:24px;border:1px solid var(--redb);background:var(--redd);color:var(--red);border-radius:7px;cursor:pointer;font-size:16px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.admin-todo-del:hover{background:#ffe1e1;border-color:var(--red)}
.admin-todo-empty{padding:18px 10px;text-align:center;color:var(--t3);font-family:'IBM Plex Mono',monospace;font-size:11px;border:1px dashed var(--b2);border-radius:10px;background:var(--s2)}
@media/* YAKLAŞAN ÖDEMELER PANELİ */
.admin-payment-panel{background:var(--s1);border:1px solid var(--b1);border-radius:12px;box-shadow:var(--shadow-sm);margin-top:8px;display:flex;flex-direction:column;min-height:0;overflow:hidden}
.admin-payment-head{padding:12px 14px 8px;border-bottom:1px solid var(--b1);display:flex;align-items:center;justify-content:space-between;gap:8px}
.admin-payment-title{font-family:'IBM Plex Mono',monospace;font-size:12px;font-weight:800;color:var(--grn);text-transform:uppercase;letter-spacing:.08em}
.admin-payment-sub{font-size:10px;color:var(--t3);margin-top:3px;font-family:'IBM Plex Mono',monospace}
.admin-payment-list{padding:8px 10px;display:flex;flex-direction:column;gap:7px;overflow:auto;min-height:0;flex:1}
.admin-payment-item{border:1px solid var(--b1);background:var(--s2);border-radius:10px;padding:9px 10px;box-shadow:var(--shadow-sm);border-left:4px solid var(--blu)}
.admin-payment-item.gecikmis{background:var(--redd);border-color:var(--redb);border-left-color:var(--red)}
.admin-payment-item.bugun{background:var(--orad);border-color:var(--orab);border-left-color:var(--ora)}
.admin-payment-item.yarin{background:var(--yeld);border-color:var(--yelb);border-left-color:var(--yel)}
.admin-payment-top{display:flex;align-items:flex-start;justify-content:space-between;gap:8px;margin-bottom:4px}
.admin-payment-name{font-size:13px;font-weight:850;color:var(--t1);line-height:1.25;word-break:break-word}
.admin-payment-money{font-family:'IBM Plex Mono',monospace;font-size:13px;font-weight:900;color:var(--acc);white-space:nowrap}
.admin-payment-desc{font-size:11px;color:var(--t2);line-height:1.35;word-break:break-word}
.admin-payment-meta{font-family:'IBM Plex Mono',monospace;font-size:10px;color:var(--t3);margin-top:6px;display:flex;gap:5px;flex-wrap:wrap;align-items:center}
.admin-payment-badge{font-family:'IBM Plex Mono',monospace;font-size:9px;font-weight:900;border-radius:999px;padding:2px 6px;background:var(--s1);border:1px solid var(--b2);color:var(--t3)}
.admin-payment-badge.red{background:var(--redd);border-color:var(--redb);color:var(--red)}
.admin-payment-badge.orange{background:var(--orad);border-color:var(--orab);color:var(--ora)}
.admin-payment-badge.yellow{background:var(--yeld);border-color:var(--yelb);color:var(--yel)}
.admin-payment-empty{padding:18px 10px;text-align:center;color:var(--t3);font-family:'IBM Plex Mono',monospace;font-size:11px;border:1px dashed var(--b2);border-radius:10px;background:var(--s2)}
@media(max-width:1500px){.siparis-main{grid-template-columns:minmax(0,1fr) var(--ky-todo-w,300px) var(--ky-payment-w,300px)}}
@media(max-width:1200px){.siparis-main{grid-template-columns:1fr}.admin-todo-panel,.admin-payment-panel{max-height:280px}}


/* EMANET MODÜLÜ */
.emanet-grid{display:grid;grid-template-columns:minmax(280px,380px) 1fr;gap:14px;align-items:start}.emanet-form-admin{display:grid;gap:9px}.emanet-form-admin input,.emanet-form-admin select{width:100%;font-size:14px;padding:11px 12px;background:var(--s2);border:1.5px solid var(--b2);border-radius:10px;outline:none;color:var(--t1);font-family:'Inter',sans-serif}.emanet-form-admin input:focus,.emanet-form-admin select:focus{border-color:var(--acc);background:var(--s1)}.emanet-list-admin{display:flex;flex-direction:column;gap:8px}.emanet-item-admin{background:var(--s1);border:1px solid var(--b1);border-radius:12px;padding:12px 14px;box-shadow:var(--shadow-sm);display:flex;gap:12px;align-items:flex-start;justify-content:space-between}.emanet-item-admin.verdik{border-left:4px solid #f59e0b}.emanet-item-admin.aldik{border-left:4px solid #10b981}.emanet-title-admin{font-size:14px;font-weight:900;color:var(--t1)}.emanet-detail-admin{font-size:13px;color:var(--t2);line-height:1.5;margin-top:4px;white-space:pre-wrap;word-break:break-word}.emanet-meta-admin{font-family:'IBM Plex Mono',monospace;font-size:10px;color:var(--t3);margin-top:6px}.emanet-actions-admin{display:flex;gap:6px;flex-shrink:0}.emanet-done-admin,.emanet-del-admin{width:30px;height:30px;border-radius:8px;cursor:pointer}.emanet-done-admin{border:1px solid var(--grnb);background:var(--grnd);color:var(--grn)}.emanet-del-admin{border:1px solid var(--redb);background:var(--redd);color:var(--red)}.emanet-empty-admin{padding:24px;text-align:center;color:var(--t3);font-family:'IBM Plex Mono',monospace;background:var(--s1);border:1px dashed var(--b2);border-radius:12px}.emanet-cari-admin-card{background:var(--s1);border:1px solid var(--b1);border-radius:14px;padding:10px;box-shadow:var(--shadow-sm);display:grid;gap:8px}.emanet-cari-admin-title{font-size:15px;font-weight:900;color:var(--t1);display:flex;align-items:center;justify-content:space-between;gap:10px}.emanet-cari-admin-title span{font-family:'IBM Plex Mono',monospace;font-size:10px;color:var(--t3);background:var(--s2);border:1px solid var(--b1);border-radius:999px;padding:3px 7px}.emanet-cari-admin-lines{display:grid;gap:7px}.emanet-cari-admin-card .emanet-item-admin{box-shadow:none}
@media(max-width:900px){.emanet-grid{grid-template-columns:1fr}}

/* MALZEME EKSİKLERİ / ORTAK NOT PANOSU */
.malzeme-grid{display:grid;grid-template-columns:minmax(280px,420px) 1fr;gap:14px;align-items:start}
.malzeme-form{display:flex;flex-direction:column;gap:10px}
.malzeme-form textarea{min-height:130px;font-size:14px;line-height:1.6;padding:12px;border:1.5px solid var(--b2);border-radius:10px;background:var(--s2);color:var(--t1);resize:vertical;outline:none;font-family:'Inter',sans-serif}
.malzeme-form textarea:focus{border-color:var(--acc);background:var(--s1)}
.malzeme-list{display:flex;flex-direction:column;gap:8px}
.malzeme-item{background:var(--s1);border:1px solid var(--b1);border-radius:12px;padding:12px 14px;box-shadow:var(--shadow-sm);display:flex;gap:12px;align-items:flex-start;justify-content:space-between}
.malzeme-text{font-size:14px;line-height:1.65;color:var(--t1);white-space:pre-wrap;word-break:break-word;font-weight:600}
.malzeme-meta{font-family:'IBM Plex Mono',monospace;font-size:10px;color:var(--t3);margin-top:6px}
.malzeme-empty{padding:24px;text-align:center;color:var(--t3);font-family:'IBM Plex Mono',monospace;background:var(--s1);border:1px dashed var(--b2);border-radius:12px}
.malzeme-del{width:28px;height:28px;border:1px solid var(--redb);background:var(--redd);color:var(--red);border-radius:7px;cursor:pointer;font-size:16px;flex-shrink:0}
@media(max-width:900px){.malzeme-grid{grid-template-columns:1fr}}


/* BİTMEK ÜZERE UYARISI */
tbody tr.bitmek-uzere td{background:#fffaf0}
tbody tr.bitmek-uzere td:first-child{border-left:4px solid #f59e0b!important}
.bitmek-badge{
  display:inline-flex;
  align-items:center;
  gap:6px;
  background:#fff8e6;
  border:1px solid #f6d487;
  color:#92400e;
  border-radius:8px;
  padding:5px 8px;
  margin:4px 0 6px;
  font-family:'IBM Plex Mono',monospace;
  font-size:10px;
  font-weight:800;
}
.bitmek-badge small{color:#a16207;font-size:9px}

/* ADMIN SESLI BILDIRIM */
.btn-sound-on{background:var(--grnd)!important;border-color:var(--grnb)!important;color:var(--grn)!important;font-weight:700}
.btn-sound-off{background:var(--orad)!important;border-color:var(--orab)!important;color:var(--ora)!important;font-weight:700}
.notif-banner.ak.sound-pulse{animation:notifGlow .75s ease-in-out 0s 3}
@keyframes notifGlow{0%,100%{box-shadow:none}50%{box-shadow:0 0 0 4px rgba(92,53,232,.15),0 0 24px rgba(92,53,232,.35)}}

/* ══ TOPLU SİPARİŞ → SVG ══════════════════════════════════ */
th.tsv-cb-th,td.tsv-cb-td{width:34px!important;min-width:34px;padding:0 8px!important;text-align:center;vertical-align:middle}
.tsv-row-cb{width:15px;height:15px;cursor:pointer;accent-color:var(--acc);display:block;margin:auto}
tbody tr.tsv-secili{background:#f0edff!important}
tbody tr.tsv-secili td{border-color:#c4b8ff!important}
.tsv-sayac{display:none;font-family:'IBM Plex Mono',monospace;font-size:11px;font-weight:700;padding:5px 12px;border-radius:20px;background:var(--acc2);color:var(--acc);border:1px solid #c4b8ff;align-items:center;gap:5px}
.tsv-sayac.ak{display:inline-flex}
.btn-tsv{display:none;background:var(--grn);border-color:var(--grnbb);color:#fff;font-weight:700}
.btn-tsv:hover{background:var(--grnbb)}
.btn-tsv.ak{display:inline-flex}
/* Modal */
.tsv-back{position:fixed;inset:0;background:rgba(12,18,28,.54);z-index:99998;display:none;align-items:center;justify-content:center;padding:12px;backdrop-filter:blur(5px)}
.tsv-back.ak{display:flex}
.tsv-modal{background:var(--s1);border:1px solid var(--b1);border-radius:16px;box-shadow:0 28px 72px rgba(12,18,28,.24);width:min(880px,96vw);max-height:92vh;display:flex;flex-direction:column;position:relative;overflow:hidden}
.tsv-head{padding:16px 22px 12px;border-bottom:1px solid var(--b1);display:flex;align-items:center;gap:10px;flex-shrink:0}
.tsv-head h2{font-family:'IBM Plex Mono',monospace;font-size:14px;font-weight:800;color:var(--acc);text-transform:uppercase;letter-spacing:.07em;flex:1;margin:0}
.tsv-body{flex:1;overflow-y:auto;padding:16px 22px}
.tsv-foot{padding:12px 22px;border-top:1px solid var(--b1);display:flex;gap:8px;align-items:center;flex-wrap:wrap;flex-shrink:0;background:var(--s2)}
.tsv-xbtn{width:30px;height:30px;background:transparent;border:1px solid var(--b2);border-radius:8px;cursor:pointer;font-size:16px;color:var(--t3);display:flex;align-items:center;justify-content:center;flex-shrink:0}
.tsv-xbtn:hover{background:var(--redd);border-color:var(--redb);color:var(--red)}
.tsv-sip-list{display:flex;flex-direction:column;gap:6px;margin-bottom:14px}
.tsv-sip-row{background:var(--s2);border:1px solid var(--b1);border-radius:10px;padding:10px 14px;display:flex;align-items:flex-start;gap:12px;flex-wrap:wrap}
.tsv-sip-no{font-family:'IBM Plex Mono',monospace;font-size:12px;font-weight:700;color:var(--acc);min-width:70px;flex-shrink:0;margin-top:2px}
.tsv-sip-isim{font-size:14px;font-weight:800;color:var(--t1)}
.tsv-sip-tarih{font-size:11px;color:var(--t3);margin-top:1px}
.tsv-sb-list{display:flex;gap:5px;flex-wrap:wrap;margin-top:6px}
.tsv-sb{font-size:10px;padding:2px 8px;border-radius:20px;font-family:'IBM Plex Mono',monospace;font-weight:700}
.tsv-sb-ok{background:var(--acc2);color:var(--acc);border:1px solid #c4b8ff}
.tsv-sb-err{background:var(--redd);color:var(--red);border:1px solid var(--redb)}

/* Toplu SVG şablon filtresi */
.tsv-sablon-filter{background:#fff;border:1px solid var(--b1);border-radius:12px;padding:12px 14px;margin-bottom:14px;box-shadow:var(--shadow-sm)}
.tsv-sablon-filter-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:9px;flex-wrap:wrap}
.tsv-sablon-filter-title{font-family:'IBM Plex Mono',monospace;font-size:11px;font-weight:900;color:var(--acc);text-transform:uppercase;letter-spacing:.07em}
.tsv-sablon-filter-help{font-size:11px;color:var(--t3);line-height:1.45;margin-bottom:10px}
.tsv-sablon-filter-actions{display:flex;gap:6px;flex-wrap:wrap}
.tsv-sablon-mini{border:1px solid var(--b2);background:var(--s2);color:var(--t2);border-radius:7px;padding:5px 8px;font-family:'IBM Plex Mono',monospace;font-size:10px;font-weight:900;cursor:pointer}
.tsv-sablon-mini:hover{border-color:var(--acc);color:var(--acc);background:var(--acc2)}
.tsv-sablon-filter-list{display:flex;gap:7px;flex-wrap:wrap}
.tsv-sablon-check{display:inline-flex;align-items:center;gap:7px;border:1.5px solid var(--b2);background:var(--s2);border-radius:999px;padding:7px 10px;cursor:pointer;font-size:12px;font-weight:800;color:var(--t1);user-select:none;transition:all .12s}
.tsv-sablon-check input{accent-color:var(--acc);width:15px;height:15px;margin:0}
.tsv-sablon-check:has(input:checked){border-color:var(--acc);background:var(--acc2);color:var(--acc)}
.tsv-sablon-count{font-family:'IBM Plex Mono',monospace;font-size:10px;color:var(--t3);background:rgba(0,0,0,.06);border-radius:999px;padding:1px 6px}
.tsv-sb-skip{background:#f8fafc;color:#94a3b8;border:1px dashed #cbd5e1}

.tsv-opts{display:grid;grid-template-columns:repeat(auto-fit,minmax(115px,1fr));gap:10px;padding:12px 14px;margin-bottom:14px;background:var(--s2);border:1px solid var(--b1);border-radius:10px}
.tsv-opts .tsv-fg{display:flex;flex-direction:column;gap:4px}
.tsv-opts label{font-size:11px;color:var(--t2);font-weight:600;font-family:'IBM Plex Mono',monospace}
.tsv-opts input[type=number]{padding:7px 9px;border:1px solid var(--b2);border-radius:6px;font-size:13px;background:var(--s1);color:var(--t1);outline:none;font-family:'IBM Plex Mono',monospace;width:100%}
.tsv-opts input[type=number]:focus{border-color:var(--acc)}
.tsv-chkrow{flex-direction:row!important;align-items:center;gap:7px;cursor:pointer;padding-top:16px}
.tsv-chkrow input{width:auto!important;accent-color:var(--acc);margin:0}
.tsv-prog{background:var(--s2);border:1px solid var(--b1);border-radius:10px;padding:12px 14px;margin-bottom:12px;display:none}
.tsv-prog.ak{display:block}
.tsv-prog-txt{font-family:'IBM Plex Mono',monospace;font-size:11px;color:var(--t2);margin-bottom:6px}
.tsv-prog-bg{height:7px;background:var(--b1);border-radius:4px;overflow:hidden}
.tsv-prog-bar{height:100%;background:var(--acc);border-radius:4px;transition:width .25s;width:0%}
.tsv-log{margin-top:8px;font-family:'IBM Plex Mono',monospace;font-size:10.5px;line-height:1.75;color:var(--t3);max-height:110px;overflow-y:auto}
.tsv-log .ok{color:var(--grn)} .tsv-log .er{color:var(--red)} .tsv-log .in{color:var(--acc)}
.tsv-sonuc{display:none}
.tsv-sonuc.ak{display:block}
.tsv-stats{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:10px}
.tsv-st{font-family:'IBM Plex Mono',monospace;font-size:10px;font-weight:700;padding:3px 10px;border-radius:20px}
.tsv-st.dim{background:var(--s2);color:var(--t2);border:1px solid var(--b1)}
.tsv-st.ok{background:var(--grnd);color:var(--grn);border:1px solid var(--grnb)}
.tsv-st.inf{background:var(--acc2);color:var(--acc);border:1px solid #c4b8ff}
.tsv-prev{background:#c8c9ce;border-radius:8px;padding:10px;min-height:80px;overflow:auto;display:flex;align-items:flex-start;justify-content:center}
.tsv-prev svg{background:#fff;display:block;max-width:100%;height:auto}
.tsv-info-box{background:var(--blud);border:1px solid var(--blub);border-radius:8px;padding:10px 14px;font-size:12px;color:var(--blu);line-height:1.6}
/* Kontur seçici */
.tsv-kontur-box{background:var(--s2);border:1px solid var(--b1);border-radius:10px;padding:12px 14px;margin-bottom:14px}
.tsv-kontur-title{font-family:'IBM Plex Mono',monospace;font-size:11px;font-weight:700;color:var(--t2);text-transform:uppercase;letter-spacing:.07em;margin-bottom:10px;display:flex;align-items:center;gap:8px}
.tsv-kontur-presets{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:10px}
.tsv-kp{padding:8px 14px;border:1px solid var(--b2);border-radius:8px;background:var(--s1);cursor:pointer;font-weight:700;font-size:13px;font-family:'IBM Plex Mono',monospace;color:var(--t1);transition:all .12s}
.tsv-kp:hover,.tsv-kp.ak{border-color:var(--acc);background:var(--acc2);color:var(--acc)}
.tsv-kp.sifir{border-color:var(--grnb);color:var(--grn)}
.tsv-kp.sifir.ak,.tsv-kp.sifir:hover{background:var(--grnd);border-color:var(--grn)}
.tsv-kontur-row{display:grid;grid-template-columns:1fr auto;gap:8px;align-items:end}
.tsv-kontur-row label{font-size:11px;color:var(--t2);font-weight:600;font-family:'IBM Plex Mono',monospace;display:block;margin-bottom:4px}
.tsv-kontur-row input{padding:7px 10px;border:1px solid var(--b2);border-radius:6px;font-size:13px;background:var(--s1);color:var(--t1);outline:none;font-family:'IBM Plex Mono',monospace;width:100%}
.tsv-kontur-row input:focus{border-color:var(--acc)}
.tsv-kontur-desc{font-size:11px;color:var(--t3);line-height:1.5;margin-top:8px}
.admin-alert-pop{position:fixed;right:18px;top:82px;z-index:9999;background:#111827;color:#fff;border-radius:18px;padding:16px 18px;box-shadow:0 18px 44px rgba(0,0,0,.34);font-size:15px;max-width:460px;min-width:340px;line-height:1.55;transform:translateY(-8px);opacity:0;transition:all .18s;pointer-events:none;border:1px solid rgba(255,255,255,.10)}
.admin-alert-pop.show{transform:translateY(0);opacity:1}
.admin-alert-pop b{display:block;margin-bottom:7px;color:#fff;font-size:17px}.admin-alert-lines{display:grid;gap:3px}.admin-alert-lines div{display:flex;gap:7px}.admin-alert-lines strong{color:#cbd5e1;min-width:82px}.notif-detail{font-size:14px;line-height:1.35}

/* Bildirimden sipariş açma + sipariş geçmişi mini timeline */
.notif-banner.tiklanabilir{cursor:pointer}
.notif-banner.tiklanabilir:hover{background:var(--s2)}
.admin-alert-pop.show{pointer-events:auto;cursor:pointer}
.admin-alert-pop.show:hover{transform:translateY(0) scale(1.01)}
/* Bildirim panosu: yeni bildirimler kaybolmasın diye küçük, aç/kapa takip alanı */
.ky-bildirim-pano{position:fixed;right:18px;top:132px;width:380px;max-width:calc(100vw - 28px);max-height:62vh;background:var(--s1);border:1px solid var(--b1);border-radius:16px;box-shadow:0 18px 48px rgba(12,18,28,.18);z-index:9998;display:none;overflow:hidden}
.ky-bildirim-pano.ak{display:flex;flex-direction:column}
.ky-bp-head{display:flex;align-items:center;gap:8px;padding:10px 12px;border-bottom:1px solid var(--b1);background:var(--s2)}
.ky-bp-title{font-family:'IBM Plex Mono',monospace;font-size:12px;font-weight:900;color:var(--t1);flex:1}
.ky-bp-count{font-family:'IBM Plex Mono',monospace;font-size:10px;font-weight:900;background:var(--acc);color:#fff;border-radius:999px;padding:3px 7px;min-width:22px;text-align:center}
.ky-bp-close{border:none;background:transparent;color:var(--t3);font-size:18px;cursor:pointer;line-height:1;padding:2px 6px;border-radius:8px}
.ky-bp-close:hover{background:var(--s3);color:var(--t1)}
.ky-bp-filters{display:flex;gap:6px;flex-wrap:wrap;padding:8px 10px;border-bottom:1px solid var(--b1);background:var(--s1)}
.ky-bp-filter{border:1px solid var(--b1);background:var(--s2);color:var(--t2);border-radius:999px;padding:5px 8px;font-size:10px;font-weight:900;cursor:pointer;display:flex;align-items:center;gap:4px;font-family:'IBM Plex Mono',monospace}
.ky-bp-filter:hover{border-color:var(--acc);color:var(--t1)}
.ky-bp-filter.ak{background:var(--acc2);border-color:var(--acc);color:var(--acc)}
.ky-bp-filter .sayi{background:rgba(0,0,0,.08);border-radius:999px;padding:1px 5px;font-size:9px}
.ky-bp-list{overflow:auto;padding:8px;display:flex;flex-direction:column;gap:7px}
.ky-bp-empty{font-size:12px;color:var(--t3);text-align:center;padding:18px 10px}
.ky-bp-item{border:1px solid var(--b1);background:var(--s1);border-radius:12px;padding:9px 10px;display:grid;grid-template-columns:1fr auto;gap:6px;align-items:start}
.ky-bp-item:hover{background:var(--s2)}
.ky-bp-main{cursor:pointer;min-width:0}
.ky-bp-line{font-size:12px;font-weight:800;color:var(--t1);line-height:1.35;word-break:break-word}
.ky-bp-meta{font-family:'IBM Plex Mono',monospace;font-size:10px;color:var(--t3);margin-top:4px}
.ky-bp-remove{border:1px solid var(--b2);background:var(--s2);color:var(--t3);border-radius:8px;cursor:pointer;font-size:12px;width:26px;height:26px;line-height:1}
.ky-bp-remove:hover{border-color:var(--red);color:var(--red);background:var(--redd)}
.ky-bp-dot{display:inline-block;width:7px;height:7px;border-radius:50%;background:var(--acc);margin-right:5px;vertical-align:1px}
.ky-bp-dot.durum{background:var(--blu)}.ky-bp-dot.asama{background:var(--acc)}.ky-bp-dot.not{background:var(--yel)}.ky-bp-dot.gonderildi,.ky-bp-dot.yeni{background:var(--grn)}
.ky-bp-pulse{animation:notifGlow .75s ease-in-out 0s 2}
/* Not alarmı: personel nota önemli bir şey yazınca admin müdahale edene kadar sipariş satırı yanıp söner */
tr.ky-note-alert{position:relative;animation:kyNoteAlertBlink 1.05s ease-in-out infinite;background:#f5f0ff!important;box-shadow:inset 4px 0 0 #7c3aed}
tr.ky-note-alert td{background:rgba(245,240,255,.78)}
tr.ky-note-alert .not-ta{border-color:#7c3aed;background:#faf7ff;box-shadow:0 0 0 3px rgba(124,58,237,.16)}
@keyframes kyNoteAlertBlink{0%,100%{filter:none}50%{filter:brightness(.94);box-shadow:inset 4px 0 0 var(--yel),0 0 0 3px rgba(245,158,11,.20)}}
.ky-note-alert-box{display:flex;align-items:center;justify-content:space-between;gap:6px;margin-bottom:6px;border:1px solid #c4b5fd;background:#f5f0ff;color:#5b21b6;border-radius:9px;padding:6px 7px;font-size:11px;font-weight:900}
.ky-note-seen-btn{border:1px solid #c4b5fd;background:#fff;color:#5b21b6;border-radius:8px;padding:4px 7px;font-size:10px;font-weight:900;cursor:pointer;white-space:nowrap}
.ky-note-seen-btn:hover{background:#ede9fe}
.sip-timeline-box{margin-top:14px;background:var(--s2);border:1px solid var(--b1);border-radius:12px;padding:12px}
.sip-timeline-title{font-size:12px;font-weight:800;color:var(--t2);font-family:'IBM Plex Mono',monospace;text-transform:uppercase;letter-spacing:.08em;margin-bottom:10px}
.sip-timeline{display:flex;flex-direction:column;gap:9px;max-height:220px;overflow:auto;padding-right:4px}
.sip-timeline-item{display:grid;grid-template-columns:22px 1fr;gap:8px;position:relative}
.sip-timeline-item:before{content:"";position:absolute;left:10px;top:22px;bottom:-12px;width:2px;background:var(--b1)}
.sip-timeline-item:last-child:before{display:none}
.sip-timeline-dot{width:22px;height:22px;border-radius:50%;background:var(--acc2);color:var(--acc);display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:900;z-index:1;border:1px solid var(--b1)}
.sip-timeline-card{background:#fff;border:1px solid var(--b1);border-radius:10px;padding:8px 10px;box-shadow:var(--shadow-sm)}
.sip-timeline-top{display:flex;justify-content:space-between;gap:8px;font-size:11px;color:var(--t3);margin-bottom:4px}
.sip-timeline-action{font-size:13px;font-weight:800;color:var(--t1)}
.sip-timeline-detail{font-size:12px;color:var(--t2);margin-top:3px;line-height:1.35;word-break:break-word}
.sip-timeline-empty{font-size:12px;color:var(--t3);padding:6px}


/* === KY HOME: Otomatik sipariş no + WA'da bul === */
.wa-bul-btn{
  display:inline-flex;
  align-items:center;
  justify-content:center;
  gap:4px;
  border:1px solid #bbf7d0;
  background:#ecfdf5;
  color:#047857;
  border-radius:7px;
  padding:4px 7px;
  font-size:10px;
  font-family:'IBM Plex Mono',monospace;
  font-weight:900;
  cursor:pointer;
  margin-top:4px;
}
.wa-bul-btn:hover{
  background:#d1fae5;
}
.auto-no-hint{
  font-size:10px;
  color:var(--t3);
  margin-top:4px;
  font-family:'IBM Plex Mono',monospace;
}


/* === KY HOME: WhatsApp otomatik giriş + teslimat alanları === */
.wa-quick-box{
  background:#f0fdf4;
  border:1px solid #bbf7d0;
  border-radius:10px;
  padding:10px;
  margin:8px 0;
}
.wa-quick-box textarea{
  width:100%;
  min-height:90px;
  resize:vertical;
  border:1px solid #a7f3d0;
  border-radius:8px;
  padding:9px 10px;
  font-size:13px;
  outline:none;
  background:#fff;
}
.wa-quick-actions{
  display:flex;
  flex-wrap:wrap;
  gap:6px;
  margin-top:8px;
}
.wa-btn{
  border:1px solid #86efac;
  background:#dcfce7;
  color:#166534;
  border-radius:8px;
  padding:7px 10px;
  font-size:12px;
  font-weight:800;
  cursor:pointer;
}
.wa-btn.dark{
  background:#16a34a;
  color:#fff;
  border-color:#16a34a;
}
.wa-mini{
  font-size:11px;
  color:#166534;
  margin-top:6px;
  line-height:1.45;
}


/* === KY HOME: Hızlı sipariş formu === */
#sip-modal .modal{
  width:min(1120px,96vw)!important;
  max-width:1120px!important;
  max-height:92vh!important;
  overflow:auto!important;
  padding:18px 22px!important;
}
#sip-modal .fgrid{
  display:grid!important;
  grid-template-columns:repeat(4,minmax(0,1fr))!important;
  gap:9px 12px!important;
}
#sip-modal .fg.full{
  grid-column:span 2!important;
}
#sip-modal .fg.wa-full{
  grid-column:span 2!important;
  grid-row:span 2;
}
#sip-modal .fg.detay-toggle-full{
  grid-column:1 / -1!important;
}
#sip-modal .fl{
  font-size:10px!important;
  margin-bottom:4px!important;
}
#sip-modal .fi,
#sip-modal .fsel{
  min-height:36px!important;
  padding:8px 10px!important;
  font-size:13px!important;
}
#sip-modal textarea.fi{
  min-height:62px!important;
}
#sip-modal #sm-adres{
  min-height:62px!important;
}
#sip-modal #wa-quick-text{
  min-height:108px!important;
  height:108px!important;
}
#sip-modal .wa-quick-box{
  margin:0!important;
  padding:8px!important;
}
#sip-modal .wa-quick-actions{
  margin-top:6px!important;
}
#sip-modal .wa-btn{
  padding:6px 8px!important;
  font-size:11px!important;
}
#sip-modal .wa-mini{
  font-size:10px!important;
  margin-top:5px!important;
}
#sip-modal .modal-btns{
  position:sticky;
  bottom:0;
  background:#fff;
  padding-top:10px;
  z-index:5;
}
#sip-extra-toggle{
  grid-column:1 / -1;
  border:1px solid var(--b2);
  background:var(--s2);
  color:var(--t1);
  border-radius:10px;
  padding:9px 12px;
  font-size:13px;
  font-weight:900;
  cursor:pointer;
  text-align:left;
}
.sip-extra-hidden{
  display:none!important;
}
#sm-asamalar-wrap.sip-extra-hidden,
#sip-modal .sip-extra-block.sip-extra-hidden{
  display:none!important;
}
@media(max-width:900px){
  #sip-modal .fgrid{grid-template-columns:1fr 1fr!important}
  #sip-modal .fg.full,
  #sip-modal .fg.wa-full{grid-column:1 / -1!important}
}

/* === KY HOME: FULL Tek Tuş WhatsApp Sipariş === */
.full-auto-btn{border:1px solid #5b3df5!important;background:#5b3df5!important;color:#fff!important;border-radius:8px;padding:7px 10px;font-size:12px;font-weight:900;cursor:pointer}
.full-auto-btn:hover{filter:brightness(1.05)}
.full-preview-grid{display:grid;grid-template-columns:1fr 1fr;gap:9px;margin-top:8px}.full-preview-card{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:9px 11px}.full-preview-label{font-size:10px;font-family:'IBM Plex Mono',monospace;font-weight:900;color:#64748b;text-transform:uppercase;letter-spacing:.08em;margin-bottom:4px}.full-preview-value{font-size:14px;color:#111827;font-weight:800;white-space:pre-line;word-break:break-word}.full-preview-full{grid-column:1/-1}.full-risk{margin-top:10px;background:#fff7ed;border:1px solid #fed7aa;color:#9a3412;border-radius:10px;padding:9px 11px;font-size:12px;font-weight:800;line-height:1.45}.full-ok{margin-top:10px;background:#ecfdf5;border:1px solid #86efac;color:#166534;border-radius:10px;padding:9px 11px;font-size:12px;font-weight:800}


/* === KY HOME: İki Yapıştırma Alanlı WhatsApp Girişi === */
.iki-wa-box{
  background:#f0fdf4;
  border:1px solid #bbf7d0;
  border-radius:12px;
  padding:10px;
  margin:8px 0;
}
.iki-wa-grid{
  display:grid;
  grid-template-columns:1fr 1fr;
  gap:10px;
}
.iki-wa-box textarea{
  width:100%;
  min-height:90px;
  resize:vertical;
  border:1px solid #a7f3d0;
  border-radius:8px;
  padding:9px 10px;
  font-size:13px;
  outline:none;
  background:#fff;
}
.iki-wa-title{
  font-size:11px;
  font-family:'IBM Plex Mono',monospace;
  font-weight:900;
  color:#166534;
  margin-bottom:5px;
  text-transform:uppercase;
  letter-spacing:.08em;
}
.iki-wa-actions{
  display:flex;
  flex-wrap:wrap;
  gap:6px;
  margin-top:8px;
}
.iki-wa-btn{
  border:1px solid #86efac;
  background:#dcfce7;
  color:#166534;
  border-radius:8px;
  padding:7px 10px;
  font-size:12px;
  font-weight:900;
  cursor:pointer;
}
.iki-wa-btn.primary{
  background:#5b3df5;
  border-color:#5b3df5;
  color:#fff;
}
.iki-wa-preview{
  font-size:11px;
  color:#166534;
  line-height:1.45;
  margin-top:6px;
}
.iki-preview-grid{
  display:grid;
  grid-template-columns:1fr 1fr;
  gap:9px;
  margin-top:8px;
}
.iki-preview-card{
  background:#f8fafc;
  border:1px solid #e2e8f0;
  border-radius:10px;
  padding:9px 11px;
}
.iki-preview-label{
  font-size:10px;
  font-family:'IBM Plex Mono',monospace;
  font-weight:900;
  color:#64748b;
  text-transform:uppercase;
  letter-spacing:.08em;
  margin-bottom:4px;
}
.iki-preview-value{
  font-size:14px;
  color:#111827;
  font-weight:800;
  white-space:pre-line;
  word-break:break-word;
}
.iki-preview-full{grid-column:1/-1}
.iki-risk{
  margin-top:10px;
  background:#fff7ed;
  border:1px solid #fed7aa;
  color:#9a3412;
  border-radius:10px;
  padding:9px 11px;
  font-size:12px;
  font-weight:800;
  line-height:1.45;
}
@media(max-width:800px){
  .iki-wa-grid{grid-template-columns:1fr}
  .iki-preview-grid{grid-template-columns:1fr}
}


/* === KY HOME: İki Alanlı WhatsApp Girişi Zorunlu === */
.iki-wa-box{
  background:#f0fdf4;
  border:1px solid #bbf7d0;
  border-radius:12px;
  padding:10px;
  margin:8px 0;
}
.iki-wa-grid{
  display:grid;
  grid-template-columns:1fr 1fr;
  gap:10px;
}
.iki-wa-title{
  font-size:11px;
  font-family:'IBM Plex Mono',monospace;
  font-weight:900;
  color:#166534;
  margin-bottom:5px;
  text-transform:uppercase;
  letter-spacing:.08em;
}
.iki-wa-box textarea{
  width:100%;
  min-height:92px;
  resize:vertical;
  border:1px solid #a7f3d0;
  border-radius:8px;
  padding:9px 10px;
  font-size:13px;
  outline:none;
  background:#fff;
}
.iki-wa-actions{
  display:flex;
  flex-wrap:wrap;
  gap:6px;
  margin-top:8px;
}
.iki-wa-btn{
  border:1px solid #86efac;
  background:#dcfce7;
  color:#166534;
  border-radius:8px;
  padding:7px 10px;
  font-size:12px;
  font-weight:900;
  cursor:pointer;
}
.iki-wa-btn.primary{
  background:#5b3df5;
  border-color:#5b3df5;
  color:#fff;
}
.iki-wa-preview{
  font-size:11px;
  color:#166534;
  line-height:1.45;
  margin-top:6px;
}
@media(max-width:800px){
  .iki-wa-grid{grid-template-columns:1fr}
}


/* === KY HOME: Görünür İki Alanlı WhatsApp Girişi === */
.iki-wa-box{
  background:#f0fdf4!important;
  border:1px solid #bbf7d0!important;
  border-radius:12px!important;
  padding:10px!important;
  margin:8px 0!important;
}
.iki-wa-grid{
  display:grid!important;
  grid-template-columns:1fr 1fr!important;
  gap:10px!important;
}
.iki-wa-title{
  font-size:11px!important;
  font-family:'IBM Plex Mono',monospace!important;
  font-weight:900!important;
  color:#166534!important;
  margin-bottom:5px!important;
  text-transform:uppercase!important;
  letter-spacing:.08em!important;
}
.iki-wa-box textarea{
  width:100%!important;
  min-height:92px!important;
  resize:vertical!important;
  border:1px solid #a7f3d0!important;
  border-radius:8px!important;
  padding:9px 10px!important;
  font-size:13px!important;
  outline:none!important;
  background:#fff!important;
}
.iki-wa-actions{
  display:flex!important;
  flex-wrap:wrap!important;
  gap:6px!important;
  margin-top:8px!important;
}
.iki-wa-btn{
  border:1px solid #86efac!important;
  background:#dcfce7!important;
  color:#166534!important;
  border-radius:8px!important;
  padding:7px 10px!important;
  font-size:12px!important;
  font-weight:900!important;
  cursor:pointer!important;
}
.iki-wa-btn.primary{
  background:#5b3df5!important;
  border-color:#5b3df5!important;
  color:#fff!important;
}
.iki-wa-preview{
  font-size:11px!important;
  color:#166534!important;
  line-height:1.45!important;
  margin-top:6px!important;
}
@media(max-width:800px){
  .iki-wa-grid{grid-template-columns:1fr!important}
}


/* === KY HOME: Zorunlu Görünen İki Alan WhatsApp === */
#sip-modal .iki-wa-box{
  background:#f0fdf4!important;
  border:1px solid #bbf7d0!important;
  border-radius:12px!important;
  padding:10px!important;
  margin:0!important;
}
#sip-modal .iki-wa-grid{
  display:grid!important;
  grid-template-columns:1fr 1fr!important;
  gap:10px!important;
}
#sip-modal .iki-wa-title{
  font-size:11px!important;
  font-family:'IBM Plex Mono',monospace!important;
  font-weight:900!important;
  color:#166534!important;
  margin-bottom:5px!important;
  text-transform:uppercase!important;
  letter-spacing:.08em!important;
}
#sip-modal .iki-wa-box textarea{
  width:100%!important;
  min-height:108px!important;
  height:108px!important;
  resize:vertical!important;
  border:1px solid #a7f3d0!important;
  border-radius:8px!important;
  padding:9px 10px!important;
  font-size:13px!important;
  outline:none!important;
  background:#fff!important;
}
#sip-modal .iki-wa-actions{
  display:flex!important;
  flex-wrap:wrap!important;
  gap:6px!important;
  margin-top:8px!important;
}
#sip-modal .iki-wa-btn{
  border:1px solid #86efac!important;
  background:#dcfce7!important;
  color:#166534!important;
  border-radius:8px!important;
  padding:6px 8px!important;
  font-size:11px!important;
  font-weight:900!important;
  cursor:pointer!important;
}
#sip-modal .iki-wa-btn.primary{
  background:#5b3df5!important;
  border-color:#5b3df5!important;
  color:#fff!important;
}
#sip-modal .iki-wa-preview{
  font-size:10px!important;
  color:#166534!important;
  line-height:1.45!important;
  margin-top:6px!important;
}
@media(max-width:800px){
  #sip-modal .iki-wa-grid{grid-template-columns:1fr!important}
}


#sip-modal .sip-extra-hidden{display:none!important;}


/* Kargo Kuyruğu ana ekran modalı */
.ky-kargo-modal{display:none;position:fixed;inset:0;z-index:100000;background:rgba(15,23,42,.42);backdrop-filter:blur(3px);padding:28px;align-items:center;justify-content:center}
.ky-kargo-modal.ak{display:flex}
.ky-kargo-box{width:min(1380px,96vw);height:min(860px,92vh);background:var(--s1);border:1px solid var(--b1);border-radius:22px;box-shadow:0 30px 90px rgba(15,23,42,.28);overflow:hidden;display:flex;flex-direction:column}
.ky-kargo-head{height:58px;display:flex;align-items:center;gap:10px;padding:0 16px;border-bottom:1px solid var(--b1);background:linear-gradient(180deg,#fff,#fafbff)}
.ky-kargo-title{font-weight:900;color:var(--grn);font-size:14px;letter-spacing:.02em;display:flex;align-items:center;gap:8px}
.ky-kargo-title small{display:block;color:var(--t3);font-size:10px;font-weight:800;margin-top:2px;letter-spacing:0}
.ky-kargo-spacer{flex:1}
.ky-kargo-head .btn{height:34px;padding:7px 11px;font-size:12px}
.ky-kargo-frame{width:100%;height:100%;border:0;background:#f6f7fb;flex:1}
body.ky-modal-open{overflow:hidden}
@media(max-width:768px){.ky-kargo-modal{padding:0}.ky-kargo-box{width:100vw;height:100vh;border-radius:0}.ky-kargo-head{height:54px;padding:0 10px}.ky-kargo-title small{display:none}.ky-kargo-head .btn{padding:7px 9px}}


/* === Filtre v15: ürün tipi dropdown checkbox === */
.fp-multi{
  position:relative;
  min-width:260px;
}
.fp-multi-btn{
  width:100%;
  min-height:42px;
  border:1px solid var(--b2);
  background:#fff;
  color:var(--t1);
  border-radius:8px;
  padding:8px 12px;
  font-size:13px;
  font-weight:800;
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:8px;
  cursor:pointer;
}
.fp-multi-btn:hover,
.fp-multi.open .fp-multi-btn{
  border-color:var(--acc);
  box-shadow:0 0 0 2px var(--acc2);
}
.fp-multi-menu{
  display:none;
  position:absolute;
  z-index:9999;
  top:calc(100% + 6px);
  left:0;
  min-width:320px;
  max-width:440px;
  max-height:280px;
  overflow:auto;
  background:#fff;
  border:1px solid var(--b2);
  border-radius:12px;
  box-shadow:0 16px 40px rgba(16,24,40,.16);
  padding:8px;
}
.fp-multi.open .fp-multi-menu{
  display:block;
}
.fp-multi-search{
  width:100%;
  border:1px solid var(--b1);
  border-radius:8px;
  padding:8px 10px;
  margin-bottom:8px;
  font-size:12px;
}
.fp-check-item{
  display:flex;
  align-items:center;
  gap:8px;
  padding:8px 9px;
  border-radius:8px;
  font-size:12px;
  font-weight:800;
  cursor:pointer;
  user-select:none;
}
.fp-check-item:hover{
  background:var(--s2);
}
.fp-check-item input{
  width:15px;
  height:15px;
  accent-color:var(--acc);
}
.fp-multi-actions{
  display:flex;
  gap:6px;
  padding-top:8px;
  border-top:1px solid var(--b1);
  margin-top:6px;
}
.fp-mini-btn{
  border:1px solid var(--b1);
  background:#fff;
  color:var(--t2);
  border-radius:7px;
  padding:5px 8px;
  font-size:11px;
  font-weight:900;
  cursor:pointer;
}
.fp-mini-btn:hover{
  border-color:var(--acc);
  color:var(--acc);
}


/* === Sağ paneller ayrı ayrı gizle/göster v18 === */
body.ky-todo-hidden:not(.ky-pay-hidden) .siparis-main{
  grid-template-columns:minmax(0,1fr) var(--ky-payment-w,315px) !important;
}
body.ky-pay-hidden:not(.ky-todo-hidden) .siparis-main{
  grid-template-columns:minmax(0,1fr) var(--ky-todo-w,315px) !important;
}
body.ky-todo-hidden.ky-pay-hidden .siparis-main{
  grid-template-columns:minmax(0,1fr) !important;
}
body.ky-todo-hidden .admin-todo-panel{
  display:none !important;
}
body.ky-pay-hidden .admin-payment-panel{
  display:none !important;
}
.ky-side-restore{
  position:fixed;
  right:12px;
  top:118px;
  z-index:9998;
  display:flex;
  flex-direction:column;
  gap:6px;
  pointer-events:none;
}
.ky-side-restore button{
  display:none;
  pointer-events:auto;
  border:1px solid var(--acc);
  background:var(--acc2);
  color:var(--acc);
  border-radius:9px;
  padding:5px 8px;
  font-size:10px;
  font-weight:900;
  box-shadow:var(--shadow-sm);
  cursor:pointer;
}
body.ky-todo-hidden .ky-side-restore .ky-open-todo,
body.ky-pay-hidden .ky-side-restore .ky-open-pay{
  display:block;
}
.ky-panel-mini-btn{
  border:1px solid var(--b1);
  background:#fff;
  color:var(--t2);
  border-radius:7px;
  padding:4px 7px;
  font-size:9px;
  font-weight:900;
  cursor:pointer;
  white-space:nowrap;
}
.ky-panel-mini-btn:hover{
  border-color:var(--acc);
  color:var(--acc);
}


/* === Üst satır sağ panel geri açma butonları v19 === */
.ky-top-restore-btn{
  display:none;
  border:1px solid var(--acc);
  background:var(--acc2);
  color:var(--acc);
  border-radius:8px;
  padding:5px 9px;
  font-size:10px;
  font-weight:900;
  cursor:pointer;
}
body.ky-todo-hidden .ky-top-open-todo,
body.ky-pay-hidden .ky-top-open-pay{
  display:inline-flex;
  align-items:center;
  gap:4px;
}


/* === KY HOME: canlı arama + üst panel butonları === */
.ky-panel-top-toggle{
  color:var(--grn)!important;
  border-color:var(--grnb)!important;
  font-weight:800!important;
}
.ky-panel-top-toggle.ky-off{
  color:var(--red)!important;
  border-color:var(--redb)!important;
  background:var(--redd)!important;
}


/* === KY HOME: Ürün Tipi Seçim Popup Kesin === */
#urun-tipi-sec-modal{
  display:none;position:fixed;inset:0;z-index:999999;
  background:rgba(15,23,42,.58);align-items:center;justify-content:center;padding:18px;
}
#urun-tipi-sec-modal .utm-box{
  width:min(560px,94vw);background:#fff;border-radius:18px;
  border:1px solid var(--b1);box-shadow:0 28px 80px rgba(15,23,42,.30);overflow:hidden;
}
#urun-tipi-sec-modal .utm-head{padding:18px 22px 8px;font-weight:950;font-size:18px;color:var(--ora)}
#urun-tipi-sec-modal .utm-sub{padding:0 22px 14px;font-size:13px;color:var(--t2);line-height:1.45}
#urun-tipi-sec-modal .utm-list{padding:0 22px 18px;display:flex;flex-wrap:wrap;gap:8px}
#urun-tipi-sec-modal .utm-item{
  display:inline-flex;align-items:center;gap:7px;padding:9px 12px;border:1px solid var(--b2);
  border-radius:10px;background:var(--s2);font-size:13px;font-weight:850;cursor:pointer;
}
#urun-tipi-sec-modal .utm-item:hover{border-color:var(--acc);background:var(--acc2);color:var(--acc)}
#urun-tipi-sec-modal .utm-foot{
  padding:14px 22px;border-top:1px solid var(--b1);background:var(--s2);
  display:flex;justify-content:flex-end;gap:8px;
}



/* === KY HOME: Sipariş Görsel Arşivi (form içi güvenli modül) === */
.sga-box{grid-column:1/-1;background:#fbfaff;border:1.5px dashed #c4b5fd;border-radius:14px;padding:12px;margin-top:4px}
.sga-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:8px}
.sga-title{font-family:'IBM Plex Mono',monospace;font-size:12px;font-weight:900;color:#5b21b6;text-transform:uppercase;letter-spacing:.06em}
.sga-help{font-size:11px;color:#6b7280;line-height:1.45}
.sga-drop{min-height:70px;border:1.5px dashed #a78bfa;border-radius:12px;background:#fff;color:#6d28d9;display:flex;align-items:center;justify-content:center;text-align:center;font-size:13px;font-weight:800;cursor:text;padding:12px;outline:none}
.sga-drop:focus{box-shadow:0 0 0 3px rgba(124,58,237,.12);border-color:#7c3aed}
.sga-actions{display:grid;grid-template-columns:auto 1fr auto auto;gap:8px;align-items:start;margin-top:9px}
.sga-file-btn{display:inline-flex;align-items:center;gap:6px;border:1px solid #c4b5fd;background:#f5f3ff;color:#5b21b6;border-radius:9px;padding:7px 10px;font-family:'IBM Plex Mono',monospace;font-size:11px;font-weight:900;cursor:pointer}
.sga-file-btn input{display:none}
.sga-add-btn,.sga-clear-btn{border:0;border-radius:9px;padding:8px 12px;font-family:'IBM Plex Mono',monospace;font-size:11px;font-weight:900;cursor:pointer}
.sga-add-btn{background:#6d28d9;color:#fff;box-shadow:0 4px 10px rgba(109,40,217,.18)}
.sga-add-btn:disabled{opacity:.55;cursor:not-allowed}
.sga-clear-btn{background:#f5f3ff;color:#5b21b6;border:1px solid #ddd6fe}
.sga-staged{display:flex;align-items:center;gap:10px;justify-content:center;flex-direction:column}
.sga-staged img{max-width:180px;max-height:105px;border-radius:8px;border:1px solid #ddd6fe;object-fit:contain;background:#f8fafc}
.sga-staged span{font-size:11px;color:#6d28d9;font-weight:900}
.sga-note-input{grid-column:2/3;width:100%;min-width:260px;min-height:74px;border:1px solid #ddd6fe;background:#fff;border-radius:10px;padding:10px 12px;font-size:13px;color:#111827;outline:none;resize:vertical;line-height:1.45;font-family:Inter,system-ui,-apple-system,Segoe UI,sans-serif;white-space:pre-wrap}
.sga-note-input:focus{border-color:#7c3aed;box-shadow:0 0 0 3px rgba(124,58,237,.10)}
.sga-list{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
.sga-thumb{position:relative;width:82px;background:#fff;border:1px solid #ddd6fe;border-radius:10px;padding:5px;box-shadow:0 2px 8px rgba(91,33,182,.08)}
.sga-thumb img{width:70px;height:70px;object-fit:cover;border-radius:7px;display:block;cursor:zoom-in;background:#f3f4f6}
.sga-thumb-note{font-size:9px;color:#4b5563;line-height:1.25;margin-top:4px;max-height:34px;overflow:hidden;word-break:break-word;white-space:pre-wrap}
.sga-del{position:absolute;right:-6px;top:-6px;width:20px;height:20px;border-radius:50%;border:1px solid #fecaca;background:#fff1f2;color:#dc2626;font-weight:900;cursor:pointer;font-size:12px;line-height:18px}
.sga-empty{font-size:12px;color:#7c3aed;background:#f5f3ff;border:1px solid #ddd6fe;border-radius:10px;padding:8px 10px;margin-top:8px}
.sga-lightbox{position:fixed;inset:0;background:rgba(15,23,42,.86);z-index:200000;display:none;align-items:center;justify-content:center;padding:18px}
.sga-lightbox.ak{display:flex}
.sga-lightbox-card{width:min(1100px,96vw);height:min(88vh,860px);background:#0f172a;border:1px solid rgba(255,255,255,.15);border-radius:18px;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 28px 80px rgba(0,0,0,.45)}
.sga-lightbox-head{height:52px;display:flex;align-items:center;justify-content:space-between;gap:10px;padding:0 14px;color:#fff;border-bottom:1px solid rgba(255,255,255,.12)}
.sga-lightbox-title{font-size:14px;font-weight:900;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sga-lightbox-actions{display:flex;gap:7px;align-items:center}
.sga-lb-btn{border:1px solid rgba(255,255,255,.18);background:rgba(255,255,255,.08);color:#fff;border-radius:9px;padding:7px 10px;cursor:pointer;font-weight:900}
.sga-lightbox-body{flex:1;display:flex;align-items:center;justify-content:center;overflow:auto;padding:14px;touch-action:pan-x pan-y}
.sga-lightbox-img{max-width:100%;max-height:100%;object-fit:contain;transform-origin:center center;transition:transform .12s}
.sga-lightbox-note{position:relative;color:#fff;background:linear-gradient(135deg,rgba(88,28,135,.96),rgba(124,58,237,.90));border-top:2px solid rgba(253,224,71,.85);border-left:6px solid #fde047;margin:0;padding:16px 18px 16px 54px;font-size:16px;font-weight:700;line-height:1.65;display:none;white-space:pre-wrap;max-height:32vh;overflow:auto;box-shadow:0 -10px 34px rgba(124,58,237,.32),inset 0 0 0 1px rgba(255,255,255,.12)}
.sga-lightbox-note::before{content:'📌';position:absolute;left:16px;top:16px;width:26px;height:26px;border-radius:9px;background:rgba(253,224,71,.95);color:#1e1b4b;display:flex;align-items:center;justify-content:center;font-size:16px;box-shadow:0 6px 16px rgba(0,0,0,.22)}
.sga-lightbox-note::after{content:'ÖNEMLİ NOT';display:block;margin-bottom:7px;color:#fde047;font-family:'IBM Plex Mono',monospace;font-size:12px;font-weight:1000;letter-spacing:.08em;text-transform:uppercase}
@media(max-width:700px){.sga-box{padding:10px}.sga-actions{grid-template-columns:1fr}.sga-file-btn,.sga-add-btn,.sga-clear-btn{width:100%;justify-content:center}.sga-thumb{width:72px}.sga-thumb img{width:60px;height:60px}.sga-lightbox{padding:0}.sga-lightbox-card{width:100vw;height:100vh;border-radius:0}.sga-note-input{grid-column:auto;min-width:100%;min-height:96px;font-size:14px}}
@media(max-width:700px){.sga-lightbox-note{font-size:15px;line-height:1.55;padding:14px 14px 14px 48px;max-height:38vh}.sga-lightbox-note::before{left:13px;top:14px}}


/* === KY HOME: Sipariş kartı görsel önizleme plugin === */
.sga-card-gallery{margin-top:8px;display:flex;gap:6px;flex-wrap:wrap;align-items:center;min-height:0}
.sga-card-thumb{width:48px;height:48px;border-radius:10px;border:1px solid #d8b4fe;background:#faf5ff;object-fit:cover;cursor:pointer;box-shadow:0 2px 7px rgba(88,28,135,.12);transition:transform .12s, box-shadow .12s}
.sga-card-thumb:hover{transform:scale(1.06);box-shadow:0 6px 16px rgba(88,28,135,.22)}
.sga-card-more{height:48px;min-width:48px;border-radius:10px;border:1px solid #d8b4fe;background:#f3e8ff;color:#6d28d9;font-size:11px;font-weight:900;display:flex;align-items:center;justify-content:center;padding:0 6px}
@media(max-width:700px){.sga-card-gallery{gap:5px;margin-top:7px}.sga-card-thumb{width:54px;height:54px;border-radius:11px}.sga-card-more{height:54px;min-width:54px}}


/* === KY HOME: Etiket Şablonları Yönetimi === */
.etk-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px}
.etk-card{background:var(--s1);border:1.5px solid var(--b1);border-radius:14px;padding:14px;box-shadow:0 6px 18px rgba(15,23,42,.05)}
.etk-card.passive{opacity:.58}.etk-card-head{display:flex;justify-content:space-between;gap:10px;align-items:flex-start;margin-bottom:8px}
.etk-kod{font-family:'IBM Plex Mono',monospace;font-size:11px;color:var(--acc);font-weight:900;background:var(--acc2);border:1px solid var(--b2);border-radius:999px;padding:3px 8px;display:inline-block;margin-bottom:6px}
.etk-rozetler{display:flex;flex-wrap:wrap;gap:5px;margin:0 0 8px}.etk-rozet{font-size:11px;padding:2px 8px;border-radius:999px;border:1px dashed var(--b1);color:var(--t2)}.etk-rozet.ok{border-style:solid;color:var(--t3)}
.ekl-liste{list-style:none;margin:0;padding:0;display:grid;gap:6px;max-height:60vh;overflow:auto}.ekl-liste li{border:1px solid var(--b1);border-radius:12px;padding:8px 12px;font-size:13px;line-height:1.5;overflow-wrap:anywhere}.ekl-liste li.ekl-hata{border-style:dashed}.ekl-liste li.ekl-baglandi,.ekl-liste li.ekl-hazir{border-color:var(--b3)}
.etk-ozet{font-size:13px;color:var(--t2);margin:0 0 10px}.etk-eksik{font-size:12.5px;line-height:1.6;color:var(--t2);background:var(--s2);border:1px dashed var(--b1);border-radius:12px;padding:10px 12px;margin:0 0 12px}
.etk-title{font-size:15px;font-weight:900;color:var(--t1)}.etk-meta{font-size:11px;color:var(--t3);line-height:1.55}
.etk-preview{display:flex;gap:8px;margin-top:10px;align-items:center}.etk-preview img{width:120px;height:120px;object-fit:contain;border-radius:10px;border:1px solid var(--b1);background:#fff}
.etk-form-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}.etk-form-grid .full{grid-column:1/-1}
.etk-mini-table{width:100%;border-collapse:collapse;margin-top:8px}.etk-mini-table th,.etk-mini-table td{border-bottom:1px solid var(--b1);padding:5px;text-align:left;font-size:11px}
.etk-mini-table input,.etk-mini-table select{width:100%;border:1px solid var(--b1);border-radius:7px;padding:5px;font-size:11px;background:var(--s1);color:var(--t1)}
@media(max-width:760px){.etk-form-grid{grid-template-columns:1fr}.etk-form-grid .full{grid-column:auto}}

/* === KY HOME: Toplu Etiket ZIP Butonu === */
.btn-etiket{display:none;background:#7c3aed;border-color:#6d28d9;color:#fff;font-weight:800}
.btn-etiket:hover{background:#6d28d9;border-color:#5b21b6}
.btn-etiket.ak{display:inline-flex}

/* Urun secimi (ikas katalogu) + siparis folyolari */
#sm-urun-ara-kutu{position:relative}
.sm-urun-sonuc{margin-top:6px;max-height:260px;overflow:auto;border:1.5px solid var(--b2);border-radius:8px;background:var(--s1)}
.sm-urun-satir{display:flex;gap:10px;align-items:center;width:100%;padding:7px 10px;border:0;border-bottom:1px solid var(--b1);background:none;text-align:left;cursor:pointer;color:var(--t1);font:inherit}
.sm-urun-satir:hover,.sm-urun-satir:focus{background:var(--s2)}
.sm-urun-satir img,.sm-urun-gorselsiz{width:38px;height:38px;border-radius:6px;object-fit:cover;flex:none;background:var(--s3)}
.sm-urun-satir b{display:block;font-size:13px;font-weight:600}.sm-urun-satir small{display:block;font-size:11px;color:var(--t3)}
.sm-urun-bos{padding:10px;font-size:12px;color:var(--t3)}
.sm-urun-kart{display:flex;gap:12px;align-items:flex-start;padding:10px;border:1.5px solid var(--b2);border-radius:8px;background:var(--s2)}
.sm-urun-kart img{width:56px;height:56px;border-radius:8px;object-fit:cover;flex:none}
.sm-urun-bilgi{flex:1;min-width:0}.sm-urun-bilgi b{display:block;font-size:13px}.sm-urun-bilgi small{display:block;font-size:11.5px;color:var(--t2);margin-top:2px}
.sm-urun-not{font-size:11px;color:var(--t3);max-width:140px}
.sm-urun-degistir{flex:none;border:1.5px solid var(--b2);background:var(--s1);color:var(--t1);border-radius:999px;padding:5px 12px;font-size:12px;cursor:pointer}
.sm-urun-degistir:hover{border-color:var(--acc)}
#sm-urun-eski{display:flex;gap:8px;align-items:center}#sm-urun-eski[hidden]{display:none}
.sm-isaretler{display:flex;flex-wrap:wrap;gap:4px;margin-top:5px}
.sm-isaret{display:inline-block;font-size:10.5px;font-weight:600;color:var(--t2);background:var(--s1);border:1px dashed var(--b3);border-radius:999px;padding:1px 8px;white-space:nowrap}
.sm-folyo-satir{display:flex;justify-content:space-between;gap:8px;align-items:center;padding:6px 0;border-bottom:1px solid var(--b1);font-size:12.5px}
.sm-folyo-satir small{display:block;font-size:11px;color:var(--t3)}
.sm-folyo-ekle{display:flex;gap:6px;align-items:center;margin-top:8px}.sm-folyo-ekle .fi{width:70px}
@media(max-width:600px){.sm-urun-kart{flex-wrap:wrap}.sm-folyo-ekle{flex-wrap:wrap}}
</style>

<style>
/* === KY HOME: Yapılacaklar + Yaklaşan Ödemeler kolon genişliği === */
.siparis-main{
  --ky-todo-w: 315px;
  --ky-payment-w: 315px;
  grid-template-columns:minmax(0,1fr) var(--ky-todo-w) var(--ky-payment-w) !important;
}
.ky-col-resize-handle{
  position:fixed;
  width:10px;
  z-index:100;
  cursor:col-resize;
  background:rgba(92,53,232,.04);
  border-radius:10px;
}
/* Modal açıkken resize handle devre dışı */
body.modal-acik .ky-col-resize-handle{
  pointer-events:none !important;
  opacity:0 !important;
}

/* Modal açıkken motivasyon paneli hata mesajlarının üstünü kapatmasın */
body.modal-acik #kyhMotivasyonPanel,
body.sga-lightbox-open #kyhMotivasyonPanel{
  display:none !important;
}
.ky-col-resize-handle:hover,
body.ky-col-resizing .ky-col-resize-handle{
  background:rgba(92,53,232,.28);
}
body.ky-col-resizing{
  cursor:col-resize !important;
  user-select:none !important;
}
@media(max-width:1200px){
  .ky-col-resize-handle{display:none!important}
  .siparis-main{grid-template-columns:1fr!important}
}

/* === Filtre v15: ürün tipi dropdown checkbox === */
.fp-multi{
  position:relative;
  min-width:260px;
}
.fp-multi-btn{
  width:100%;
  min-height:42px;
  border:1px solid var(--b2);
  background:#fff;
  color:var(--t1);
  border-radius:8px;
  padding:8px 12px;
  font-size:13px;
  font-weight:800;
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:8px;
  cursor:pointer;
}
.fp-multi-btn:hover,
.fp-multi.open .fp-multi-btn{
  border-color:var(--acc);
  box-shadow:0 0 0 2px var(--acc2);
}
.fp-multi-menu{
  display:none;
  position:absolute;
  z-index:9999;
  top:calc(100% + 6px);
  left:0;
  min-width:320px;
  max-width:440px;
  max-height:280px;
  overflow:auto;
  background:#fff;
  border:1px solid var(--b2);
  border-radius:12px;
  box-shadow:0 16px 40px rgba(16,24,40,.16);
  padding:8px;
}
.fp-multi.open .fp-multi-menu{
  display:block;
}
.fp-multi-search{
  width:100%;
  border:1px solid var(--b1);
  border-radius:8px;
  padding:8px 10px;
  margin-bottom:8px;
  font-size:12px;
}
.fp-check-item{
  display:flex;
  align-items:center;
  gap:8px;
  padding:8px 9px;
  border-radius:8px;
  font-size:12px;
  font-weight:800;
  cursor:pointer;
  user-select:none;
}
.fp-check-item:hover{
  background:var(--s2);
}
.fp-check-item input{
  width:15px;
  height:15px;
  accent-color:var(--acc);
}
.fp-multi-actions{
  display:flex;
  gap:6px;
  padding-top:8px;
  border-top:1px solid var(--b1);
  margin-top:6px;
}
.fp-mini-btn{
  border:1px solid var(--b1);
  background:#fff;
  color:var(--t2);
  border-radius:7px;
  padding:5px 8px;
  font-size:11px;
  font-weight:900;
  cursor:pointer;
}
.fp-mini-btn:hover{
  border-color:var(--acc);
  color:var(--acc);
}


/* === Sağ paneller ayrı ayrı gizle/göster v18 === */
body.ky-todo-hidden:not(.ky-pay-hidden) .siparis-main{
  grid-template-columns:minmax(0,1fr) var(--ky-payment-w,315px) !important;
}
body.ky-pay-hidden:not(.ky-todo-hidden) .siparis-main{
  grid-template-columns:minmax(0,1fr) var(--ky-todo-w,315px) !important;
}
body.ky-todo-hidden.ky-pay-hidden .siparis-main{
  grid-template-columns:minmax(0,1fr) !important;
}
body.ky-todo-hidden .admin-todo-panel{
  display:none !important;
}
body.ky-pay-hidden .admin-payment-panel{
  display:none !important;
}
.ky-side-restore{
  position:fixed;
  right:12px;
  top:118px;
  z-index:9998;
  display:flex;
  flex-direction:column;
  gap:6px;
  pointer-events:none;
}
.ky-side-restore button{
  display:none;
  pointer-events:auto;
  border:1px solid var(--acc);
  background:var(--acc2);
  color:var(--acc);
  border-radius:9px;
  padding:5px 8px;
  font-size:10px;
  font-weight:900;
  box-shadow:var(--shadow-sm);
  cursor:pointer;
}
body.ky-todo-hidden .ky-side-restore .ky-open-todo,
body.ky-pay-hidden .ky-side-restore .ky-open-pay{
  display:block;
}
.ky-panel-mini-btn{
  border:1px solid var(--b1);
  background:#fff;
  color:var(--t2);
  border-radius:7px;
  padding:4px 7px;
  font-size:9px;
  font-weight:900;
  cursor:pointer;
  white-space:nowrap;
}
.ky-panel-mini-btn:hover{
  border-color:var(--acc);
  color:var(--acc);
}


/* === Üst satır sağ panel geri açma butonları v19 === */
.ky-top-restore-btn{
  display:none;
  border:1px solid var(--acc);
  background:var(--acc2);
  color:var(--acc);
  border-radius:8px;
  padding:5px 9px;
  font-size:10px;
  font-weight:900;
  cursor:pointer;
}
body.ky-todo-hidden .ky-top-open-todo,
body.ky-pay-hidden .ky-top-open-pay{
  display:inline-flex;
  align-items:center;
  gap:4px;
}

</style>


<style>
/* === KY HOME: Gecikme gün ayarı + Beklemede davranışı === */
.gecikme-ayar{
  display:inline-flex;align-items:center;gap:4px;
  background:#fff7ed;border:1px solid #fed7aa;color:#9a3412;
  padding:3px 5px;border-radius:8px;margin-top:5px;
  font-family:'IBM Plex Mono',monospace;font-size:9px;font-weight:800;
}
.gecikme-ayar input{
  width:42px;height:20px;border:1px solid #fdba74;border-radius:5px;
  background:#fff;color:#9a3412;text-align:center;font-size:10px;outline:none;
}
.gecikme-bekle-badge{
  display:inline-flex;align-items:center;gap:5px;
  background:#f4f0ff;border:1px solid #d8ccff;color:#5c35e8;
  padding:3px 7px;border-radius:999px;font-family:'IBM Plex Mono',monospace;
  font-size:9px;font-weight:800;margin-top:4px;
}
@keyframes kyCokGeciktiFlash{
  0%{box-shadow:inset 0 0 0 999px rgba(255,0,0,.04)}
  50%{box-shadow:inset 0 0 0 999px rgba(255,0,0,.20)}
  100%{box-shadow:inset 0 0 0 999px rgba(255,0,0,.04)}
}
.r-cok-geciken td{animation:kyCokGeciktiFlash 1s infinite}
.r-beklemede{opacity:.70;background:#fbf9ff!important}
.r-beklemede td{background:#fbf9ff!important}

/* === KY HOME: SVG ÜRETİM DURUM ROZETLERİ V3 === */
.svgdurum-wrap{display:flex;flex-direction:column;gap:3px;margin-top:8px}
.svgdurum-title{font-family:'IBM Plex Mono',monospace;font-size:9px;font-weight:900;color:var(--t3);letter-spacing:.06em;margin-bottom:1px;text-transform:uppercase}
.svgdurum-badge{display:inline-flex;align-items:center;gap:4px;max-width:100%;font-family:'IBM Plex Mono',monospace;font-size:10px;font-weight:800;line-height:1.2;border-radius:6px;padding:4px 8px;border:1.5px solid var(--b2);background:var(--s2);color:var(--t3);white-space:nowrap;margin-bottom:2px}
.svgdurum-badge.yok{background:#f8fafc;border-color:#e2e8f0;color:#94a3b8}
.svgdurum-badge.var{background:var(--grnd);border-color:var(--grn);color:var(--grn);border-width:1.5px}
.svgdurum-badge.tekrar{background:#fff7ed;border-color:#f97316;color:#ea580c;border-width:1.5px}
/* Metal renk seçici */
.metal-secici{display:flex;gap:6px;flex-wrap:wrap;margin-top:8px}
.metal-btn{display:inline-flex;align-items:center;gap:5px;padding:6px 12px;border-radius:8px;border:2px solid var(--b2);background:var(--s1);font-size:12px;font-weight:700;cursor:pointer;transition:all .15s;color:var(--t2);font-family:'IBM Plex Mono',monospace;line-height:1}
.metal-btn:hover{border-color:var(--acc);color:var(--acc)}
.metal-btn.aktif{border-color:currentColor}
.metal-btn.aktif.gold{background:#fef9e7;border-color:#d4a017;color:#92700a}
.metal-btn.aktif.gumus{background:#f4f6f8;border-color:#8e9eaa;color:#4a5568}
.metal-btn.gold:hover,.metal-btn.gold.aktif{background:#fef9e7;border-color:#d4a017;color:#92700a}
.metal-btn.gumus:hover,.metal-btn.gumus.aktif{background:#f4f6f8;border-color:#8e9eaa;color:#4a5568}
/* Admin tablodaki rozet */
.metal-rozet{
  display:inline-flex;align-items:center;justify-content:center;gap:4px;
  padding:6px 12px;border-radius:8px;
  font-family:'IBM Plex Mono',monospace;font-size:12px;font-weight:900;
  border:2px solid;white-space:nowrap;
  box-shadow:0 2px 8px rgba(0,0,0,.12);
  letter-spacing:.02em;width:100%;
}
/* Metal yönetim paneli */
.metal-yonetim-wrap{background:var(--s2);border:1px solid var(--b1);border-radius:12px;padding:14px 16px;margin-top:16px}
.metal-yonetim-title{font-family:'IBM Plex Mono',monospace;font-size:11px;font-weight:900;color:var(--t2);text-transform:uppercase;letter-spacing:.07em;margin-bottom:10px}
.metal-secenekler-list{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px}
.metal-secenek-item{display:inline-flex;align-items:center;gap:6px;padding:5px 10px;background:var(--s1);border:1px solid var(--b2);border-radius:8px;font-size:12px;font-weight:600;color:var(--t1)}
.metal-secenek-sil{width:18px;height:18px;border:none;background:transparent;color:var(--t3);cursor:pointer;font-size:13px;display:flex;align-items:center;justify-content:center;border-radius:4px;padding:0}
.metal-secenek-sil:hover{background:var(--redd);color:var(--red)}
.metal-ekle-row{display:flex;gap:6px;align-items:center}
.metal-ekle-row input{flex:1;padding:6px 10px;border:1px solid var(--b2);border-radius:7px;font-size:13px;background:var(--s1);color:var(--t1);outline:none;font-family:inherit}
.metal-ekle-row input:focus{border-color:var(--acc)}
/* Folyo Basıldı butonu */
.folyo-btn{
  display:flex;align-items:center;justify-content:center;gap:4px;
  margin-top:6px;padding:5px 8px;border-radius:6px;cursor:pointer;
  font-size:10px;font-weight:800;border:1.5px solid var(--b2);
  background:var(--s1);color:var(--t3);transition:all .15s;
  font-family:'IBM Plex Mono',monospace;user-select:none;width:100%;
}
.folyo-btn:hover{border-color:var(--grn);color:var(--grn);background:var(--grnd)}
.folyo-btn.basildi{background:var(--grnd);border-color:var(--grn);color:var(--grn)}

/* Manuel kesim tik sistemi */
.kesim-tik-wrap{display:flex;flex-wrap:wrap;gap:5px;margin-top:8px}
.kesim-tik-lbl{font-family:'IBM Plex Mono',monospace;font-size:9px;font-weight:900;color:var(--t3);width:100%;letter-spacing:.05em;margin-bottom:1px}
.kesim-tik{display:inline-flex;align-items:center;gap:5px;padding:4px 9px;border-radius:999px;border:1.5px solid var(--b2);background:var(--s1);font-family:'IBM Plex Mono',monospace;font-size:10px;font-weight:700;color:var(--t3);cursor:pointer;user-select:none;transition:all .15s;white-space:nowrap;line-height:1}
.kesim-tik:hover{border-color:var(--acc);color:var(--acc);background:var(--acc2)}
.kesim-tik.kesildi{background:var(--grnd);border-color:var(--grn);color:var(--grn)}
.kesim-tik.kesildi:hover{background:#dcfce7;border-color:#16a34a}

/* === Filtre v15: ürün tipi dropdown checkbox === */
.fp-multi{
  position:relative;
  min-width:260px;
}
.fp-multi-btn{
  width:100%;
  min-height:42px;
  border:1px solid var(--b2);
  background:#fff;
  color:var(--t1);
  border-radius:8px;
  padding:8px 12px;
  font-size:13px;
  font-weight:800;
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:8px;
  cursor:pointer;
}
.fp-multi-btn:hover,
.fp-multi.open .fp-multi-btn{
  border-color:var(--acc);
  box-shadow:0 0 0 2px var(--acc2);
}
.fp-multi-menu{
  display:none;
  position:absolute;
  z-index:9999;
  top:calc(100% + 6px);
  left:0;
  min-width:320px;
  max-width:440px;
  max-height:280px;
  overflow:auto;
  background:#fff;
  border:1px solid var(--b2);
  border-radius:12px;
  box-shadow:0 16px 40px rgba(16,24,40,.16);
  padding:8px;
}
.fp-multi.open .fp-multi-menu{
  display:block;
}
.fp-multi-search{
  width:100%;
  border:1px solid var(--b1);
  border-radius:8px;
  padding:8px 10px;
  margin-bottom:8px;
  font-size:12px;
}
.fp-check-item{
  display:flex;
  align-items:center;
  gap:8px;
  padding:8px 9px;
  border-radius:8px;
  font-size:12px;
  font-weight:800;
  cursor:pointer;
  user-select:none;
}
.fp-check-item:hover{
  background:var(--s2);
}
.fp-check-item input{
  width:15px;
  height:15px;
  accent-color:var(--acc);
}
.fp-multi-actions{
  display:flex;
  gap:6px;
  padding-top:8px;
  border-top:1px solid var(--b1);
  margin-top:6px;
}
.fp-mini-btn{
  border:1px solid var(--b1);
  background:#fff;
  color:var(--t2);
  border-radius:7px;
  padding:5px 8px;
  font-size:11px;
  font-weight:900;
  cursor:pointer;
}
.fp-mini-btn:hover{
  border-color:var(--acc);
  color:var(--acc);
}


/* === Sağ paneller ayrı ayrı gizle/göster v18 === */
body.ky-todo-hidden:not(.ky-pay-hidden) .siparis-main{
  grid-template-columns:minmax(0,1fr) var(--ky-payment-w,315px) !important;
}
body.ky-pay-hidden:not(.ky-todo-hidden) .siparis-main{
  grid-template-columns:minmax(0,1fr) var(--ky-todo-w,315px) !important;
}
body.ky-todo-hidden.ky-pay-hidden .siparis-main{
  grid-template-columns:minmax(0,1fr) !important;
}
body.ky-todo-hidden .admin-todo-panel{
  display:none !important;
}
body.ky-pay-hidden .admin-payment-panel{
  display:none !important;
}
.ky-side-restore{
  position:fixed;
  right:12px;
  top:118px;
  z-index:9998;
  display:flex;
  flex-direction:column;
  gap:6px;
  pointer-events:none;
}
.ky-side-restore button{
  display:none;
  pointer-events:auto;
  border:1px solid var(--acc);
  background:var(--acc2);
  color:var(--acc);
  border-radius:9px;
  padding:5px 8px;
  font-size:10px;
  font-weight:900;
  box-shadow:var(--shadow-sm);
  cursor:pointer;
}
body.ky-todo-hidden .ky-side-restore .ky-open-todo,
body.ky-pay-hidden .ky-side-restore .ky-open-pay{
  display:block;
}
.ky-panel-mini-btn{
  border:1px solid var(--b1);
  background:#fff;
  color:var(--t2);
  border-radius:7px;
  padding:4px 7px;
  font-size:9px;
  font-weight:900;
  cursor:pointer;
  white-space:nowrap;
}
.ky-panel-mini-btn:hover{
  border-color:var(--acc);
  color:var(--acc);
}


/* === Üst satır sağ panel geri açma butonları v19 === */
.ky-top-restore-btn{
  display:none;
  border:1px solid var(--acc);
  background:var(--acc2);
  color:var(--acc);
  border-radius:8px;
  padding:5px 9px;
  font-size:10px;
  font-weight:900;
  cursor:pointer;
}
body.ky-todo-hidden .ky-top-open-todo,
body.ky-pay-hidden .ky-top-open-pay{
  display:inline-flex;
  align-items:center;
  gap:4px;
}

</style>

<style id="ky-kargo-quick-panel-css">
/* Kargo Kuyruğu hızlı paneli - operasyon satırı */
.kargo-quick-wrap{position:relative;display:inline-flex;align-items:center;flex:0 0 auto;z-index:30}
.kargo-quick-btn{display:inline-flex!important;align-items:center!important;gap:7px!important;color:var(--grn)!important;border-color:var(--grnb)!important;background:var(--s1)!important;font-weight:800!important;white-space:nowrap!important;text-decoration:none!important}
.kargo-quick-btn:hover{background:var(--grnd)!important;border-color:var(--grn)!important;color:var(--grn)!important}
.kargo-quick-count{display:inline-flex;align-items:center;justify-content:center;min-width:22px;height:22px;padding:0 7px;border-radius:999px;background:var(--grnd);border:1px solid var(--grnb);color:var(--grn);font-family:'IBM Plex Mono',monospace;font-size:11px;font-weight:900;line-height:1}
.kargo-quick-panel{display:none;position:absolute;top:calc(100% + 8px);left:0;width:390px;max-width:calc(100vw - 24px);background:var(--s1);border:1px solid var(--b1);border-radius:14px;box-shadow:0 18px 45px rgba(15,23,42,.16);padding:10px;z-index:9999;color:var(--t1)}
.kargo-quick-wrap:hover .kargo-quick-panel,.kargo-quick-wrap.ak .kargo-quick-panel{display:block}
.kqp-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;padding-bottom:8px;border-bottom:1px solid var(--b1);margin-bottom:8px}
.kqp-title{font-size:13px;font-weight:900;color:var(--t1);line-height:1.2}
.kqp-title small{display:block;margin-top:2px;font-size:10px;font-weight:700;color:var(--t3)}
.kqp-list{display:flex;flex-direction:column;gap:6px;max-height:310px;overflow:auto;padding-right:2px}
.kqp-item{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 9px;border:1px solid var(--b1);border-radius:10px;background:var(--s2);text-decoration:none!important;color:var(--t1)!important}
.kqp-item:hover{border-color:var(--grnb);background:var(--grnd)}
.kqp-name{font-size:12px;font-weight:900;color:var(--t1);line-height:1.2}
.kqp-meta{font-size:10px;font-weight:700;color:var(--t3);margin-top:2px;line-height:1.25}
.kqp-date{font-size:10px;font-weight:900;color:var(--grn);white-space:nowrap;font-family:'IBM Plex Mono',monospace}
.kqp-empty{padding:10px;border:1px dashed var(--b2);border-radius:10px;background:var(--s2);font-size:12px;color:var(--t3);font-weight:700;text-align:center}
.kqp-foot{padding-top:8px;margin-top:8px;border-top:1px solid var(--b1);text-align:right}
.kqp-foot a{font-size:12px;font-weight:900;color:var(--acc);text-decoration:none}
@media (max-width:768px){.kargo-quick-wrap{position:static}.kargo-quick-panel{position:fixed;left:10px;right:10px;top:120px;width:auto;max-width:none;max-height:70vh;overflow:auto}.kargo-quick-wrap:hover .kargo-quick-panel{display:none}.kargo-quick-wrap.ak .kargo-quick-panel{display:block}}

/* === Filtre v15: ürün tipi dropdown checkbox === */
.fp-multi{
  position:relative;
  min-width:260px;
}
.fp-multi-btn{
  width:100%;
  min-height:42px;
  border:1px solid var(--b2);
  background:#fff;
  color:var(--t1);
  border-radius:8px;
  padding:8px 12px;
  font-size:13px;
  font-weight:800;
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:8px;
  cursor:pointer;
}
.fp-multi-btn:hover,
.fp-multi.open .fp-multi-btn{
  border-color:var(--acc);
  box-shadow:0 0 0 2px var(--acc2);
}
.fp-multi-menu{
  display:none;
  position:absolute;
  z-index:9999;
  top:calc(100% + 6px);
  left:0;
  min-width:320px;
  max-width:440px;
  max-height:280px;
  overflow:auto;
  background:#fff;
  border:1px solid var(--b2);
  border-radius:12px;
  box-shadow:0 16px 40px rgba(16,24,40,.16);
  padding:8px;
}
.fp-multi.open .fp-multi-menu{
  display:block;
}
.fp-multi-search{
  width:100%;
  border:1px solid var(--b1);
  border-radius:8px;
  padding:8px 10px;
  margin-bottom:8px;
  font-size:12px;
}
.fp-check-item{
  display:flex;
  align-items:center;
  gap:8px;
  padding:8px 9px;
  border-radius:8px;
  font-size:12px;
  font-weight:800;
  cursor:pointer;
  user-select:none;
}
.fp-check-item:hover{
  background:var(--s2);
}
.fp-check-item input{
  width:15px;
  height:15px;
  accent-color:var(--acc);
}
.fp-multi-actions{
  display:flex;
  gap:6px;
  padding-top:8px;
  border-top:1px solid var(--b1);
  margin-top:6px;
}
.fp-mini-btn{
  border:1px solid var(--b1);
  background:#fff;
  color:var(--t2);
  border-radius:7px;
  padding:5px 8px;
  font-size:11px;
  font-weight:900;
  cursor:pointer;
}
.fp-mini-btn:hover{
  border-color:var(--acc);
  color:var(--acc);
}


/* === Sağ paneller ayrı ayrı gizle/göster v18 === */
body.ky-todo-hidden:not(.ky-pay-hidden) .siparis-main{
  grid-template-columns:minmax(0,1fr) var(--ky-payment-w,315px) !important;
}
body.ky-pay-hidden:not(.ky-todo-hidden) .siparis-main{
  grid-template-columns:minmax(0,1fr) var(--ky-todo-w,315px) !important;
}
body.ky-todo-hidden.ky-pay-hidden .siparis-main{
  grid-template-columns:minmax(0,1fr) !important;
}
body.ky-todo-hidden .admin-todo-panel{
  display:none !important;
}
body.ky-pay-hidden .admin-payment-panel{
  display:none !important;
}
.ky-side-restore{
  position:fixed;
  right:12px;
  top:118px;
  z-index:9998;
  display:flex;
  flex-direction:column;
  gap:6px;
  pointer-events:none;
}
.ky-side-restore button{
  display:none;
  pointer-events:auto;
  border:1px solid var(--acc);
  background:var(--acc2);
  color:var(--acc);
  border-radius:9px;
  padding:5px 8px;
  font-size:10px;
  font-weight:900;
  box-shadow:var(--shadow-sm);
  cursor:pointer;
}
body.ky-todo-hidden .ky-side-restore .ky-open-todo,
body.ky-pay-hidden .ky-side-restore .ky-open-pay{
  display:block;
}
.ky-panel-mini-btn{
  border:1px solid var(--b1);
  background:#fff;
  color:var(--t2);
  border-radius:7px;
  padding:4px 7px;
  font-size:9px;
  font-weight:900;
  cursor:pointer;
  white-space:nowrap;
}
.ky-panel-mini-btn:hover{
  border-color:var(--acc);
  color:var(--acc);
}


/* === Üst satır sağ panel geri açma butonları v19 === */
.ky-top-restore-btn{
  display:none;
  border:1px solid var(--acc);
  background:var(--acc2);
  color:var(--acc);
  border-radius:8px;
  padding:5px 9px;
  font-size:10px;
  font-weight:900;
  cursor:pointer;
}
body.ky-todo-hidden .ky-top-open-todo,
body.ky-pay-hidden .ky-top-open-pay{
  display:inline-flex;
  align-items:center;
  gap:4px;
}

</style>

<style id="ky-admin-mobile-only">
@media (max-width: 768px){
  html,body{height:auto!important;min-height:100%;overflow-x:hidden!important;background:var(--bg)}
  body{display:block!important;font-size:14px!important}
  .hdr{padding:8px 10px!important;gap:6px!important;flex-wrap:wrap!important;align-items:flex-start!important;position:sticky;top:0;z-index:80}
  .hdr-logo{width:100%!important;font-size:12px!important;margin:0!important}
  .stats{order:2;width:100%!important;margin:0!important;display:flex!important;gap:6px!important;overflow-x:auto!important;padding:2px 0 4px!important;-webkit-overflow-scrolling:touch}
  .stat{min-width:58px!important;padding:5px 7px!important;border:1px solid var(--b1)!important;background:var(--s2)!important}
  .stat-n{font-size:17px!important}.stat-l{font-size:8px!important;letter-spacing:.06em!important}
  .hdr-btns{order:3;width:100%!important;display:flex!important;gap:6px!important;overflow-x:auto!important;padding-bottom:2px!important;-webkit-overflow-scrolling:touch}
  .hdr-btns .btn,.btn{font-size:11px!important;padding:8px 10px!important;min-height:36px!important}
  .notif-banner.ak{padding:8px 10px!important;max-height:120px!important}.notif-inner{font-size:12px!important;align-items:flex-start!important}
  .tabs{position:sticky;top:92px;z-index:70;overflow-x:auto!important;-webkit-overflow-scrolling:touch}.tab{font-size:11px!important;padding:10px 12px!important}
  .tb{padding:8px!important;gap:6px!important;flex-wrap:nowrap!important;overflow-x:auto!important;-webkit-overflow-scrolling:touch}.tb .btn{flex:0 0 auto!important}
  .filtre-panel{padding:8px!important;gap:7px!important;display:flex!important;flex-wrap:nowrap!important;overflow-x:auto!important;-webkit-overflow-scrolling:touch;align-items:flex-end!important}
  .fp-grup{min-width:130px!important;flex:0 0 auto!important}.fp-i{width:100%!important;font-size:12px!important}.fp-btn{flex:0 0 auto!important;min-height:36px!important}
  .sekme{overflow:visible!important}.siparis-main{display:flex!important;flex-direction:column!important;grid-template-columns:none!important;padding:8px!important;gap:10px!important;overflow:visible!important;background:var(--bg)!important}
  .siparis-main .tbl-wrap{width:100%!important;overflow:visible!important;border-radius:0!important;background:transparent!important}
  table{display:block!important;width:100%!important;min-width:0!important;padding:0!important;border-spacing:0!important;table-layout:auto!important}thead{display:none!important}tbody{display:block!important;width:100%!important}
  tbody tr{display:block!important;width:100%!important;height:auto!important;min-height:0!important;margin:0 0 12px!important;padding:12px!important;border:1px solid var(--b1)!important;border-radius:16px!important;box-shadow:var(--shadow-sm)!important;background:var(--s1)!important;position:relative!important;overflow:hidden!important}
  tbody tr:hover{box-shadow:var(--shadow-sm)!important}tbody tr.r-acil,tbody tr.r-cok_acil,tbody tr.r-geciken{background:#fff6f6!important;border-left:5px solid var(--red)!important}tbody tr.r-oncelikli{background:#f6f9ff!important;border-left:5px solid var(--blu)!important}tbody tr.r-beklemede{background:#f7f7f7!important}
  td{display:block!important;width:100%!important;padding:8px 0!important;border:none!important;border-radius:0!important;vertical-align:top!important;background:transparent!important}tbody tr td:first-child,tbody tr td:last-child{border-radius:0!important}
  td::before{display:block!important;margin-bottom:5px!important;font-family:'IBM Plex Mono',monospace!important;font-size:10px!important;font-weight:800!important;color:var(--t3)!important;text-transform:uppercase!important;letter-spacing:.08em!important}
  .tsv-cb-td{position:absolute!important;top:12px!important;left:12px!important;width:auto!important;padding:0!important;z-index:2!important}.tsv-cb-td::before{display:none!important}
  .td-sipno{padding-left:34px!important;border-bottom:1px dashed var(--b1)!important;margin-bottom:4px!important}.td-sipno::before{content:'Sipariş'!important}.td-konsept::before{content:'Konsept / Folyo'!important}.td-musteri::before{content:'Müşteri'!important}.td-urun::before{content:'Ürün'!important}.td-durum::before{content:'Öncelik / Durum'!important}.td-asama::before{content:'Aşamalar'!important}.td-not::before{content:'Not / Uyarı'!important}.td-atanan::before{content:'Atanan'!important}.td-islem::before{content:'İşlem'!important}
  .c-siparis-tarih{font-size:12px!important;margin-bottom:5px!important}.c-isim-buyuk{font-size:18px!important;line-height:1.2!important;margin-bottom:2px!important}.c-tarih{font-size:15px!important}.c-urun{font-size:13px!important;display:inline-block!important;line-height:1.4!important}.uyari-indc{font-size:18px!important}.wa-bul-btn{min-height:30px!important;padding:5px 9px!important}
  .metal-rozet,.folyo-btn,.onc-b,.ssel,.gnd-btn{min-height:34px!important;font-size:12px!important}.ssel{width:100%!important;max-width:100%!important}.td-durum .ssel{min-height:38px!important}
  .asmini{display:flex!important;flex-wrap:wrap!important;gap:8px!important;align-items:flex-start!important}.as-grp{min-width:44px!important}.asc{width:40px!important;height:40px!important;font-size:18px!important}.as-kim{font-size:9px!important;max-width:54px!important;overflow:hidden!important;text-overflow:ellipsis!important}.geciken-badge,.bitmek-badge{font-size:10px!important;margin-bottom:8px!important;white-space:normal!important}
  .td-not .uyari-kutu{font-size:12px!important;line-height:1.4!important;margin-bottom:7px!important}.not-ta{width:100%!important;min-height:64px!important;font-size:13px!important;padding:9px!important;border-radius:9px!important}
  .td-islem>div{display:flex!important;flex-direction:row!important;justify-content:flex-start!important;align-items:center!important;gap:8px!important}.islem-btn{width:42px!important;height:38px!important;font-size:17px!important;border-radius:10px!important}
  .admin-todo-panel,.admin-payment-panel{width:100%!important;max-height:none!important;min-height:0!important;border-radius:14px!important;overflow:hidden!important}.admin-todo-list,.admin-payment-list{max-height:260px!important;overflow:auto!important;-webkit-overflow-scrolling:touch}.admin-todo-form{gap:6px!important}.admin-todo-input{min-height:38px!important;font-size:13px!important}
  .form-grid{grid-template-columns:1fr!important}input,select,textarea,button{font-size:16px}
}

/* === Filtre v15: ürün tipi dropdown checkbox === */
.fp-multi{
  position:relative;
  min-width:260px;
}
.fp-multi-btn{
  width:100%;
  min-height:42px;
  border:1px solid var(--b2);
  background:#fff;
  color:var(--t1);
  border-radius:8px;
  padding:8px 12px;
  font-size:13px;
  font-weight:800;
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:8px;
  cursor:pointer;
}
.fp-multi-btn:hover,
.fp-multi.open .fp-multi-btn{
  border-color:var(--acc);
  box-shadow:0 0 0 2px var(--acc2);
}
.fp-multi-menu{
  display:none;
  position:absolute;
  z-index:9999;
  top:calc(100% + 6px);
  left:0;
  min-width:320px;
  max-width:440px;
  max-height:280px;
  overflow:auto;
  background:#fff;
  border:1px solid var(--b2);
  border-radius:12px;
  box-shadow:0 16px 40px rgba(16,24,40,.16);
  padding:8px;
}
.fp-multi.open .fp-multi-menu{
  display:block;
}
.fp-multi-search{
  width:100%;
  border:1px solid var(--b1);
  border-radius:8px;
  padding:8px 10px;
  margin-bottom:8px;
  font-size:12px;
}
.fp-check-item{
  display:flex;
  align-items:center;
  gap:8px;
  padding:8px 9px;
  border-radius:8px;
  font-size:12px;
  font-weight:800;
  cursor:pointer;
  user-select:none;
}
.fp-check-item:hover{
  background:var(--s2);
}
.fp-check-item input{
  width:15px;
  height:15px;
  accent-color:var(--acc);
}
.fp-multi-actions{
  display:flex;
  gap:6px;
  padding-top:8px;
  border-top:1px solid var(--b1);
  margin-top:6px;
}
.fp-mini-btn{
  border:1px solid var(--b1);
  background:#fff;
  color:var(--t2);
  border-radius:7px;
  padding:5px 8px;
  font-size:11px;
  font-weight:900;
  cursor:pointer;
}
.fp-mini-btn:hover{
  border-color:var(--acc);
  color:var(--acc);
}


/* === Sağ paneller ayrı ayrı gizle/göster v18 === */
body.ky-todo-hidden:not(.ky-pay-hidden) .siparis-main{
  grid-template-columns:minmax(0,1fr) var(--ky-payment-w,315px) !important;
}
body.ky-pay-hidden:not(.ky-todo-hidden) .siparis-main{
  grid-template-columns:minmax(0,1fr) var(--ky-todo-w,315px) !important;
}
body.ky-todo-hidden.ky-pay-hidden .siparis-main{
  grid-template-columns:minmax(0,1fr) !important;
}
body.ky-todo-hidden .admin-todo-panel{
  display:none !important;
}
body.ky-pay-hidden .admin-payment-panel{
  display:none !important;
}
.ky-side-restore{
  position:fixed;
  right:12px;
  top:118px;
  z-index:9998;
  display:flex;
  flex-direction:column;
  gap:6px;
  pointer-events:none;
}
.ky-side-restore button{
  display:none;
  pointer-events:auto;
  border:1px solid var(--acc);
  background:var(--acc2);
  color:var(--acc);
  border-radius:9px;
  padding:5px 8px;
  font-size:10px;
  font-weight:900;
  box-shadow:var(--shadow-sm);
  cursor:pointer;
}
body.ky-todo-hidden .ky-side-restore .ky-open-todo,
body.ky-pay-hidden .ky-side-restore .ky-open-pay{
  display:block;
}
.ky-panel-mini-btn{
  border:1px solid var(--b1);
  background:#fff;
  color:var(--t2);
  border-radius:7px;
  padding:4px 7px;
  font-size:9px;
  font-weight:900;
  cursor:pointer;
  white-space:nowrap;
}
.ky-panel-mini-btn:hover{
  border-color:var(--acc);
  color:var(--acc);
}


/* === Üst satır sağ panel geri açma butonları v19 === */
.ky-top-restore-btn{
  display:none;
  border:1px solid var(--acc);
  background:var(--acc2);
  color:var(--acc);
  border-radius:8px;
  padding:5px 9px;
  font-size:10px;
  font-weight:900;
  cursor:pointer;
}
body.ky-todo-hidden .ky-top-open-todo,
body.ky-pay-hidden .ky-top-open-pay{
  display:inline-flex;
  align-items:center;
  gap:4px;
}


/* === KY HOME: Etiket Görsel Editör (Canva benzeri) === */
.etk-editor-overlay{position:fixed;inset:0;background:rgba(15,23,42,.72);z-index:99999;display:none;align-items:center;justify-content:center;padding:14px}.etk-editor{width:min(1240px,98vw);height:min(860px,96vh);background:#f8fafc;border-radius:18px;box-shadow:0 24px 90px rgba(0,0,0,.35);display:grid;grid-template-rows:auto 1fr;overflow:hidden;color:#111827}.etk-editor-head{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 14px;background:#fff;border-bottom:1px solid #e5e7eb}.etk-editor-title{font-weight:800;font-size:16px}.etk-editor-sub{font-size:11px;color:#64748b;margin-top:2px}.etk-editor-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.etk-editor-actions select,.etk-editor-actions input{height:34px;border:1px solid #d1d5db;border-radius:10px;padding:0 10px;background:#fff}.etk-editor-actions .btn{height:34px}.etk-editor-body{display:grid;grid-template-columns:1fr 285px;min-height:0}.etk-canvas-wrap{position:relative;overflow:auto;background:#eef2f7;display:flex;align-items:flex-start;justify-content:center;padding:30px}.etk-artboard{position:relative;background:#fff;box-shadow:0 15px 45px rgba(15,23,42,.25);border-radius:8px;overflow:hidden;flex:0 0 auto;transform-origin:top center}.etk-artboard img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;user-select:none;pointer-events:none}.etk-placeholder-bg{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#94a3b8;font-size:13px;text-align:center;padding:20px;background:#fff}.etk-textbox{position:absolute;min-width:36px;min-height:20px;border:1px dashed rgba(59,130,246,.75);background:rgba(59,130,246,.06);cursor:move;display:flex;align-items:center;justify-content:center;text-align:center;box-sizing:border-box;padding:2px 4px;color:#111}.etk-textbox.active{border:2px solid #2563eb;background:rgba(37,99,235,.10);box-shadow:0 0 0 3px rgba(37,99,235,.15)}.etk-textbox .label{position:absolute;top:-20px;left:0;background:#2563eb;color:white;font-size:10px;font-weight:700;border-radius:6px;padding:2px 5px;white-space:nowrap}.etk-textbox .handle{position:absolute;width:12px;height:12px;right:-7px;bottom:-7px;background:#2563eb;border:2px solid #fff;border-radius:50%;cursor:nwse-resize;box-shadow:0 1px 5px rgba(0,0,0,.25)}.etk-textbox .anchor-dot{position:absolute;width:8px;height:8px;border-radius:50%;background:#ef4444;border:2px solid #fff;box-shadow:0 1px 5px rgba(0,0,0,.25);transform:translate(-50%,-50%);pointer-events:none}.etk-guide-x,.etk-guide-y{position:absolute;pointer-events:none;background:rgba(239,68,68,.38);z-index:1}.etk-guide-x{width:1px;top:0;bottom:0}.etk-guide-y{height:1px;left:0;right:0}.etk-align-tools{display:grid;grid-template-columns:1fr 1fr;gap:6px;margin:8px 0}.etk-align-tools button{border:1px solid #cbd5e1;background:#f8fafc;border-radius:9px;padding:7px 6px;font-size:11px;font-weight:800;cursor:pointer}.etk-side{background:#fff;border-left:1px solid #e5e7eb;padding:12px;overflow:auto}.etk-side h3{font-size:14px;margin:0 0 8px}.etk-side .hint{font-size:11px;color:#64748b;line-height:1.35;margin-bottom:12px}.etk-prop{margin-bottom:10px}.etk-prop label{display:block;font-size:11px;color:#475569;font-weight:700;margin-bottom:4px}.etk-prop input,.etk-prop select{width:100%;height:34px;border:1px solid #d1d5db;border-radius:10px;padding:0 9px;background:#fff;box-sizing:border-box}.etk-prop-row{display:grid;grid-template-columns:1fr 1fr;gap:8px}.etk-field-list{display:grid;gap:6px;margin:8px 0 12px}.etk-field-btn{border:1px solid #e5e7eb;background:#f8fafc;border-radius:10px;padding:8px;text-align:left;cursor:pointer;font-size:12px}.etk-field-btn.active{border-color:#2563eb;background:#eff6ff;color:#1d4ed8;font-weight:800}.etk-mini-note{font-size:11px;color:#64748b;background:#f8fafc;border:1px dashed #cbd5e1;border-radius:10px;padding:8px;margin-top:8px}@media(max-width:900px){.etk-editor-body{grid-template-columns:1fr}.etk-side{border-left:0;border-top:1px solid #e5e7eb;max-height:300px}.etk-editor{height:96vh}.etk-canvas-wrap{padding:18px}.etk-editor-head{align-items:flex-start;flex-direction:column}}
</style>

<link rel="stylesheet" href="../../assets/ui/eski-uyum.css?v=5"></head>
<body>

<div class="ky-kargo-modal" id="ky-kargo-modal" onclick="if(event.target===this)kargoModalKapat()">
  <div class="ky-kargo-box">
    <div class="ky-kargo-head">
      <div class="ky-kargo-title">📦 Kargo Kuyruğu <small>Hazır ürünler burada paketleme/kargo bekler</small></div>
      <div class="ky-kargo-spacer"></div>
      <button type="button" class="btn" onclick="kargoModalYenile()">Yenile</button>
      <a class="btn" href="kargo.php" target="_blank">Yeni sekme</a>
      <button type="button" class="btn" onclick="kargoModalKapat()">Kapat</button>
    </div>
    <iframe class="ky-kargo-frame" id="ky-kargo-frame" src="about:blank" loading="lazy"></iframe>
  </div>
</div>

<div class="hdr">
  <div class="hdr-logo">⟡ <b>YÖNETİCİ PANELİ</b></div>
  <div class="stats">
    <div class="stat"><div class="stat-n" id="st-toplam">—</div><div class="stat-l">Toplam</div></div>
    <div class="stat"><div class="stat-n" id="st-acil" style="color:var(--red)">—</div><div class="stat-l">Acil</div></div>
    <div class="stat"><div class="stat-n" id="st-geciken" style="color:var(--red)">—</div><div class="stat-l">Geciken</div></div>
    <div class="stat"><div class="stat-n" id="st-uyarili" style="color:var(--yel)">—</div><div class="stat-l">Uyarılı</div></div>
    <div class="stat" onclick="kargoModalAc()" title="Kargo kuyruğunu aç"><div class="stat-n" id="st-hazir" style="color:var(--grn)">—</div><div class="stat-l">Hazır</div></div>
  </div>
  <div class="hdr-btns">
    <a href="odemeler.php" class="btn" style="color:var(--grn);border-color:var(--grnb)">💰 Ödemeler</a>
    <a href="duyurular_yonet.php" class="btn" style="color:var(--acc);border-color:var(--acc2)">📢 Duyurular</a>
    <a href="javascript:void(0)" onclick="kargoModalAc();return false" class="btn" style="color:var(--grn);border-color:var(--grnb);font-weight:700">📦 Kargo Kuyruğu</a>
    <a href="monitor.php" target="_blank" class="btn">📺 Monitör</a>
    <a href="personel.php" target="_blank" class="btn">👷 Personel</a>
    <button type="button" class="btn btn-sound-off" id="admin-sound-btn" onclick="adminBildirimSesiAc()">🔕 Sesi Aç</button>
    <button type="button" class="btn" id="ky-bildirim-pano-btn" onclick="kyBildirimPanoToggle()">🔔 Pano <span id="ky-bildirim-pano-say">0</span></button>
    <button type="button" class="btn ky-panel-top-toggle" id="ky-top-todo-btn" onclick="kyPanelToggle('todo')">📝 Yapılacaklar: Açık</button>
    <button type="button" class="btn ky-panel-top-toggle" id="ky-top-pay-btn" onclick="kyPanelToggle('pay')">💰 Ödeme Planı: Açık</button>
    <span style="font-size:12px;color:var(--t3)">👤 <?=htmlspecialchars($_SESSION['ad']??$_SESSION['kadi'])?></span>
    <a href="api/cikis.php" class="btn">Çıkış</a>
  </div>
</div>

<div class="notif-banner" id="notif-banner">
  <div class="notif-inner">
    <div class="ndot yeni" id="ndot"></div>
    <span id="ntxt" style="color:var(--t2);flex:1"></span>
    <span id="nzaman" style="font-size:10px;color:var(--t3);font-family:'IBM Plex Mono',monospace"></span>
    <button onclick="document.getElementById('notif-banner').classList.remove('ak')" style="background:none;border:none;color:var(--t3);cursor:pointer;font-size:14px;margin-left:8px">×</button>
  </div>
</div>
<div class="admin-alert-pop" id="admin-alert-pop"><b>Yeni işlem</b><span id="admin-alert-pop-text"></span></div>
<div class="ky-bildirim-pano" id="ky-bildirim-pano">
  <div class="ky-bp-head">
    <div class="ky-bp-title">🔔 Bildirim Panosu</div>
    <div class="ky-bp-count" id="ky-bp-count">0</div>
    <button type="button" class="ky-bp-close" onclick="kyBildirimPanoToggle(false)" title="Gizle">×</button>
  </div>
  <div class="ky-bp-filters" id="ky-bp-filters"></div>
  <div class="ky-bp-list" id="ky-bp-list"><div class="ky-bp-empty">Henüz bildirim yok.</div></div>
</div>

<div style="padding:10px 20px">
<input id="ky-live-search" placeholder="Çift ismi ile ara..." style="width:300px;padding:8px;border:1px solid #ccc;border-radius:6px;font-size:13px" type="text" name="ky_no_login_field_20260429_search" autocomplete="off" data-lpignore="true" data-1p-ignore="true" data-bwignore="true" data-form-type="other" inputmode="search" autocorrect="off" autocapitalize="off" spellcheck="false" readonly value="">
</div>
<div class="tabs">
  <button class="tab ak" data-tab="siparisler" onclick="setTab('siparisler',this)">Siparişler</button>
  <button class="tab" data-tab="arsiv" onclick="setTab('arsiv',this)">Gönderilenler</button>
  <button class="tab" data-tab="rapor" onclick="setTab('rapor',this)">Raporlar</button>
  <button class="tab" data-tab="sablonlar" onclick="setTab('sablonlar',this)">Ürün Şablonları</button>
  <button class="tab" data-tab="etiketler" onclick="setTab('etiketler',this)">Etiket Şablonları</button>
  <button class="tab" data-tab="durumlar" onclick="setTab('durumlar',this)">Durumlar</button>
  <button class="tab" data-tab="kullanicilar" onclick="setTab('kullanicilar',this)">Kullanıcılar</button>
  <button class="tab" data-tab="gecmis" onclick="setTab('gecmis',this)">Değişiklik Geçmişi</button>
  <button class="tab" data-tab="malzeme" onclick="setTab('malzeme',this)">Malzeme Eksikleri</button>
  <button class="tab" data-tab="emanet" onclick="setTab('emanet',this)">Emanet</button>
  <button class="tab" data-tab="ayarlar" onclick="setTab('ayarlar',this)" id="tab-ayarlar" style="color:#6d28d9;border-left:1px solid var(--b1)">⚙️ Ayarlar</button>
  <button class="tab" data-tab="uretim" onclick="setTab('uretim',this)" id="tab-uretim" style="color:var(--grn);border-left:1px solid var(--b1)">✂️ Üretim</button>
</div>

<div class="sekme" id="sek-ayarlar">
  <iframe id="ayarlar-frame" src="about:blank" style="width:100%;height:78vh;border:0;background:#f6f7fb;border-radius:0;display:block"></iframe>
</div>

<div class="sekme ak" id="sek-siparisler">
  <div class="tb">
    <button class="btn prime" onclick="sipModalAc()">+ Yeni Sipariş</button>
    <button class="btn" onclick="filtreToggle()">⚙ Filtreler</button>
    <button class="btn" onclick="tsvHepsiniToggle()" id="tsv-hepsini-btn" style="font-size:11px;padding:5px 10px">☑ Tümünü Seç</button>
    <div class="sutun-panel-wrap" id="sutun-panel-wrap">
      <button class="btn" onclick="sutunPanelToggle()" style="font-size:11px;padding:5px 10px" title="Sütunları göster/gizle">⚙ Sütunlar</button>
      <div class="sutun-panel" id="sutun-panel">
        <div class="sutun-panel-bas">Sütunları Göster / Gizle</div>
        <div class="sutun-panel-list" id="sutun-panel-list"></div>
      </div>
    </div>

    <div class="kargo-quick-wrap" id="kargo-quick-wrap">
      <a href="javascript:void(0)" class="btn kargo-quick-btn" id="kargo-quick-btn" onmouseenter="kargoPanelGuncelle()" onclick="kargoModalAc();return false;">
        📦 Kargo Kuyruğu <span class="kargo-quick-count" id="kargo-quick-count">0</span>
      </a>
      <div class="kargo-quick-panel" id="kargo-quick-panel">
        <div class="kqp-head">
          <div class="kqp-title">📦 Hazır Ürünler<small>Paketleme/kargo bekleyenler</small></div>
          <button type="button" class="btn" onclick="kargoPanelToggle()" style="font-size:11px;padding:4px 8px">Kapat</button>
        </div>
        <div class="kqp-list" id="kargo-quick-list"><div class="kqp-empty">Yükleniyor...</div></div>
        <div class="kqp-foot"><a href="javascript:void(0)" onclick="kargoModalAc();return false;">Kargo kuyruğunu panelde aç →</a></div>
      </div>
    </div>
    <span class="tsv-sayac" id="tsv-sayac">0 seçili</span>
    <button class="btn btn-tsv" id="btn-tsv" onclick="tsvModalAc()">✂️ Toplu SVG Üret</button>
    <button class="btn btn-etiket" id="btn-etiket" onclick="etiketZipOlustur()">🏷️ Etiket ZIP</button>
    <div style="display:flex;gap:5px;flex-wrap:wrap;margin-left:auto" id="aktif-flt"></div>
  </div>
  <div class="filtre-panel" id="filtre-panel" style="display:none">
    <div class="fp-grup">
      <div class="fp-l">Öncelik</div>
      <select class="fp-i" id="fp-oncelik" onchange="filtreden()">
        <option value="">Tümü</option>
        <option value="normal">Normal</option>
        <option value="oncelikli">Öncelikli</option>
        <option value="acil">Acil</option>
        <option value="cok_acil">Çok Acil</option>
      </select>
    </div>

    <div class="fp-grup">
      <div class="fp-l">Konsept Rengi</div>
      <select class="fp-i" id="fp-konsept" onchange="filtreden()">
        <option value="">Tümü</option>
      </select>
    </div>
    <div class="fp-grup">
      <div class="fp-l">Folyo</div>
      <select class="fp-i" id="fp-folyo" onchange="filtreden()">
        <option value="">Tümü</option>
        <option value="basildi">Folyo Basıldı</option>
        <option value="basilmadi">Folyo Basılmadı</option>
      </select>
    </div>

    <div class="fp-grup fp-multi" id="fp-urun-multi">
      <div class="fp-l">Ürün</div>
      <button type="button" class="fp-multi-btn" onclick="urunTipiDropdownToggle(event)">
        <span id="fp-urun-ozet">Tümü</span>
        <span>▾</span>
      </button>
      <div class="fp-multi-menu" onclick="event.stopPropagation()">
        <input type="text" class="fp-multi-search" id="fp-urun-ara" placeholder="Ürün ara..." oninput="urunTipiAra(this.value)">
        <div id="fp-urun-list">
          <span style="font-size:12px;color:var(--t3)">Yükleniyor...</span>
        </div>
        <div class="fp-multi-actions">
          <button type="button" class="fp-mini-btn" onclick="urunTipiHepsiniSec()">Tümünü seç</button>
          <button type="button" class="fp-mini-btn" onclick="urunTipiTemizle()">Temizle</button>
          <button type="button" class="fp-mini-btn" onclick="urunTipiDropdownKapat()">Kapat</button>
        </div>
      </div>
    </div>

    <div class="fp-grup">
      <div class="fp-l">Durum</div>
      <select class="fp-i" id="fp-durum" onchange="filtreden()">
        <option value="">Tümü (Aktif)</option>
      </select>
    </div>

    <div class="fp-grup">
      <div class="fp-l">Tarih Başlangıç</div>
      <input type="date" class="fp-i" id="fp-tb" onchange="filtreden()">
    </div>

    <div class="fp-grup">
      <div class="fp-l">Tarih Bitiş</div>
      <input type="date" class="fp-i" id="fp-tbt" onchange="filtreden()">
    </div>

    <div class="fp-grup" style="justify-content:flex-end;gap:6px">
      <label style="display:flex;gap:5px;align-items:center;font-size:11px;color:var(--t2);cursor:pointer"><input type="checkbox" id="fp-uyari" onchange="filtreden()"> Uyarılı</label>
      <label style="display:flex;gap:5px;align-items:center;font-size:11px;color:var(--t2);cursor:pointer"><input type="checkbox" id="fp-benim" onchange="filtreden()"> Benimkiler</label>
    </div>

    <button class="fp-btn" onclick="filtreTemizle()">Temizle</button>
  </div>
  <div class="siparis-main">
    <div class="tbl-wrap">
      <table>
        <thead><tr><th class="tsv-cb-th"><input type="checkbox" id="tsv-master-cb" onchange="tsvMasterCb(this)" style="width:15px;height:15px;cursor:pointer;accent-color:var(--acc)"></th><th class="th-sipno">Sipariş</th><th class="th-konsept">Konsept Rengi</th><th class="th-musteri">Müşteri</th><th class="th-urun">Ürün</th><th class="th-durum">Öncelik / Durum</th><th class="th-asama">Aşamalar</th><th class="th-not">Not</th><th class="th-atanan">Atanan</th><th class="th-islem">İşlem</th></tr></thead>
        <tbody id="tbody"><tr><td colspan="9" class="yukluyor">yükleniyor...</td></tr></tbody>
      </table>
    </div>

    <aside class="admin-todo-panel">
      <div class="admin-todo-head">
        <div>
          <div class="admin-todo-title">📝 Yapılacaklar</div>
          <div class="admin-todo-sub">Sadece admin ekranında görünür</div>
        </div>
        <div style="display:flex;gap:5px;align-items:center">
          <button class="ky-panel-mini-btn" onclick="kyPanelToggle('todo')" title="Sadece yapılacaklar sütununu gizle">Gizle</button>
          <button class="btn" style="padding:6px 8px;font-size:10px" onclick="todoYukle()">Yenile</button>
        </div>
      </div>
      <div class="admin-todo-form">
        <input class="admin-todo-input" id="todo-input" placeholder="Hızlı not ekle..." onkeydown="if(event.key==='Enter'){event.preventDefault();todoEkle();}">
        <button class="admin-todo-mini fire" id="todo-acil-btn" onclick="todoAcilSec()" title="Acil işaretle">🔥</button>
        <button class="admin-todo-add" onclick="todoEkle()" title="Ekle">+</button>
      </div>
      <div class="admin-todo-list" id="todo-list">
        <div class="admin-todo-empty">yükleniyor...</div>
      </div>    </aside>

    <aside class="admin-payment-panel">
      <div class="admin-payment-head">
        <div>
          <div class="admin-payment-title">💰 Yaklaşan Ödemeler</div>
          <div class="admin-payment-sub">Ödeme planlarından otomatik gelir</div>
        </div>
        <div style="display:flex;gap:5px;align-items:center">
          <button class="ky-panel-mini-btn" onclick="kyPanelToggle('pay')" title="Sadece yaklaşan ödemeler sütununu gizle">Gizle</button>
          <button class="btn" style="padding:6px 8px;font-size:10px" onclick="yaklasanOdemeYukle()">Yenile</button>
        </div>
      </div>
      <div class="admin-payment-list" id="yaklasan-odeme-list">
        <div class="admin-payment-empty">yükleniyor...</div>
      </div>
    </aside>
  </div>
</div>

<div class="sekme" id="sek-arsiv"><div class="panel" id="arsiv-panel"><div class="yukluyor">yükleniyor...</div></div></div>
<div class="sekme" id="sek-rapor"><div class="panel">
<div class="pkart">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
    <div class="pkart-bas" style="margin:0">📊 Günlük Üretim Performansı</div>
    <div style="display:flex;gap:6px">
      <button class="btn" onclick="gunlukRapor(3,this)">3 Gün</button>
      <button class="btn prime" id="grf-7" onclick="gunlukRapor(7,this)">7 Gün</button>
      <button class="btn" onclick="gunlukRapor(30,this)">30 Gün</button>
    </div>
  </div>
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px" id="gl-bugun"></div>
  <div id="gl-tablo"></div>
</div>
<div class="rapor-grid" id="rapor-genel"></div><div class="pkart"><div class="pkart-bas">Personel Performansı</div><div id="rapor-personel"><div class="yukluyor">yükleniyor...</div></div></div><div class="pkart"><div class="pkart-bas">Durum Dağılımı</div><div id="rapor-durumlar"></div></div>
</div></div>
<div class="sekme" id="sek-sablonlar">
  <div class="tb">
    <button class="btn prime" onclick="sablonModalAc()">+ Yeni Ürün Tipi</button>
  </div>
  <div class="panel" id="sablon-panel"></div>

  <!-- Konsept Renk Yönetimi -->
  <div class="panel" style="margin-top:12px">
    <div class="metal-yonetim-wrap">
      <div class="metal-yonetim-title">⚙️ Konsept Renk Seçenekleri</div>
      <p style="font-size:12px;color:var(--t3);margin-bottom:10px">Sipariş formunda görünen metal seçeneklerini buradan ekleyip silebilirsiniz.</p>
      <div id="metal-yonetim-icerik"><div class="yukluyor">yükleniyor...</div></div>
    </div>
  </div>
</div>
<div class="sekme" id="sek-etiketler">
  <div class="tb"><button class="btn prime" onclick="etiketSablonModalAc()">+ Yeni Etiket Şablonu</button><button class="btn" onclick="etiketKlasorAc()" title="tasarim/etiket-sablonlari klasöründeki KY-NN-altin.png / KY-NN-gumus.png resimlerini bağlar">📂 Klasörden al</button><button class="btn" onclick="etiketGorselEditorAc()">🎨 Görsel Editör</button><button class="btn" onclick="etiketSablonlariYukle(true)">Yenile</button></div>
  <div class="panel"><div style="font-size:13px;background:#eef2ff;border:1px solid #c7d2fe;color:#1e3a8a;border-radius:10px;padding:10px 12px;margin-bottom:10px"><b>Yazı yerleri artık Etiket Stüdyosu'ndan düzenlenir.</b> Stüdyo'da kaydedince buradaki şablonlar ve sipariş etiketleri otomatik güncellenir; burada yapılan değişiklik Stüdyo'da o şablon tekrar kaydedilince ezilir. <a href="../etiket/index.php" target="_top" style="color:#1e3a8a;font-weight:600">Etiket Stüdyosu → Şablon Yönetimi</a></div><div style="font-size:12px;color:var(--t3);margin-bottom:10px">Her siparişe ayrı etiket şablonu atanabilir. Gold/Gümüş arka planlar siparişteki konsept rengine göre otomatik seçilir.</div><div id="etiket-sablon-panel"><div class="yukluyor">yükleniyor...</div></div></div>
</div>

<div class="sekme" id="sek-durumlar"><div class="tb"><button class="btn prime" onclick="durumModalAc()">+ Yeni Durum</button></div><div class="panel" id="durum-panel"></div></div>
<div class="sekme" id="sek-kullanicilar"><div class="tb"><button class="btn prime" onclick="kulModalAc()">+ Yeni Kullanıcı</button></div><div class="panel" id="kul-panel"></div></div>
<div class="sekme" id="sek-gecmis"><div class="tb"><input type="date" class="fp-i" id="gc-bas"><input type="date" class="fp-i" id="gc-bit"><button class="btn" onclick="gecmisYukle()">Göster</button></div><div class="panel" id="gecmis-panel"></div></div>

<div class="sekme" id="sek-malzeme">
  <div class="tb">
    <button class="btn prime" onclick="malzemeNotEkle()">+ Notu Ekle</button>
    <button class="btn" onclick="malzemeNotlariYukle()">Yenile</button>
  </div>
  <div class="panel">
    <div class="malzeme-grid">
      <div class="pkart">
        <div class="pkart-bas">Malzeme Eksikleri / Ortak Not</div>
        <div class="malzeme-form">
          <textarea id="malzeme-not-input" placeholder="Örn:\n- Gold kurdele azaldı\n- Cam kutu sipariş verilecek\n- Folyo eksik"></textarea>
          <button class="btn prime" onclick="malzemeNotEkle()">Kaydet</button>
        </div>
      </div>
      <div class="pkart">
        <div class="pkart-bas">Son Notlar</div>
        <div class="malzeme-list" id="malzeme-list-admin"><div class="malzeme-empty">yükleniyor...</div></div>
      </div>
    </div>
  </div>
</div>


<div class="sekme" id="sek-emanet">
  <div class="tb">
    <button class="btn prime" onclick="emanetEkleAdmin()">+ Emanet Ekle</button>
    <button class="btn" onclick="emanetleriYukleAdmin()">Yenile</button>
  </div>
  <div class="panel">
    <div class="emanet-grid">
      <div class="pkart">
        <div class="pkart-bas">🏪 Cari / Dükkan Aç</div>
        <div class="emanet-form-admin" style="margin-bottom:12px">
          <input id="emanet-yeni-cari-admin" placeholder="Örn: A Dükkanı / Balme / Pleksi Ustası">
          <button class="btn" onclick="emanetCariAcAdmin()">Cari Aç</button>
        </div>
        <div class="pkart-bas">📦 Emanet Kaydı</div>
        <div class="emanet-form-admin">
          <select id="emanet-tip-admin">
            <option value="verdik">Verilen</option>
            <option value="aldik">Alınan</option>
          </select>
          <select id="emanet-cari-admin"><option value="">Cari / dükkan seç</option></select>
          <input id="emanet-malzeme-admin" placeholder="Ne alındı / verildi?">
          <input id="emanet-kisi-admin" placeholder="Alan ismi">
          <button class="btn prime" onclick="emanetEkleAdmin()">Kaydet</button>
          <div style="font-size:11px;color:var(--t3);line-height:1.4">Kullanıcı otomatik yazılır. Alan ismini girmen yeterli.</div>
        </div>
      </div>
      <div class="pkart">
        <div class="pkart-bas">Açık Emanetler</div>
        <div class="emanet-list-admin" id="emanet-list-admin"><div class="emanet-empty-admin">yükleniyor...</div></div>
      </div>
    </div>
  </div>
</div>

<div class="sekme" id="sek-uretim" style="flex:1;min-height:0">
  <iframe id="uretim-frame" src="" style="width:100%;height:100%;border:none;min-height:calc(100vh - 88px)" allowfullscreen></iframe>
</div>

<div class="overlay" id="sip-modal" style="display:none">
  <div class="modal">
    <h2 id="sip-modal-bas">Yeni Sipariş</h2>
    <input type="hidden" id="sm-id">
    <div class="fgrid">
      <div class="fg"><label class="fl">Sipariş No</label><input class="fi" id="sm-no" placeholder="SIP-001"></div>
      <div class="fg"><label class="fl">Müşteri Adı (opsiyonel)</label><input class="fi" id="sm-musteri" placeholder="Ad Soyad"></div>
      <div class="fg full" id="sm-urun-alani">
        <label class="fl" id="sm-urun-etiket">Ürün (ikas kataloğu)</label>
        <input type="hidden" id="sm-ikas-urun">
        <div id="sm-urun-ara-kutu"><input class="fi" id="sm-urun-ara" placeholder="Ürün adı ya da SKU yaz…" autocomplete="off" oninput="smUrunAra()"><div class="sm-urun-sonuc" id="sm-urun-sonuc" hidden></div></div>
        <div id="sm-urun-secili" hidden></div>
        <div id="sm-urun-eski" hidden><select class="fsel" id="sm-urun" onchange="smUrunDegis()"></select><button type="button" class="sm-urun-degistir" onclick="smEskidenUrune()">ikas ürünü seç</button></div>
      </div>
      <div class="fg"><label class="fl">Öncelik</label><select class="fsel" id="sm-oncelik"><option value="normal">Normal</option><option value="oncelikli">Öncelikli</option><option value="acil">Acil</option><option value="cok_acil">Çok Acil</option></select></div>
      <div class="fg full">
        <label class="fl">⚙️ Konsept Rengi <span style="color:var(--red);font-weight:900">*</span></label>
        <div class="metal-secici" id="sm-metal-secici">
          <!-- JS tarafından doldurulur -->
        </div>
      </div>
      <div class="fg"><label class="fl">Durum</label><select class="fsel" id="sm-durum"></select></div>
      <div class="fg"><label class="fl">Atanan Personel</label><select class="fsel" id="sm-atanan"><option value="">Atanmadı</option></select></div>
      <div class="fg full"><label class="fl">Detaylar (Çift İsimleri, Tarih)</label><input class="fi" id="sm-detay" placeholder="Örn: Ayşe + Mehmet, 20 Haziran"></div>

      <div class="fg"><label class="fl">Web Sipariş No</label><input class="fi" id="sm-web-no" placeholder="Varsa web sitesi sipariş no"></div>
      <div class="fg"><label class="fl">Alıcı Adı</label><input class="fi" id="sm-alici" placeholder="Örn: GAMZE TOKLU"></div>
      <div class="fg"><label class="fl">Telefon</label><input class="fi" id="sm-telefon" placeholder="05xxxxxxxxx"></div>
      <div class="fg full"><label class="fl">Adres</label><textarea class="fi" id="sm-adres" placeholder="Teslimat adresi" rows="2"></textarea></div>
      <div class="fg wa-full">
        <label class="fl">📲 WhatsApp’tan Hızlı Sipariş</label>
        <div class="iki-wa-box">
          <div class="iki-wa-grid">
            <div>
              <div class="iki-wa-title">1) Çift Bilgisi</div>
              <textarea id="iki-wa-cift" placeholder="Buraya sadece çift isim ve tarihi yapıştır:&#10;09.05.2026&#10;Yılmaz & Perihan"></textarea>
            </div>
            <div>
              <div class="iki-wa-title">2) Teslimat Bilgisi</div>
              <textarea id="iki-wa-teslimat" placeholder="Buraya alıcı, adres ve telefonu yapıştır:&#10;GAMZE TOKLU&#10;Yenice mahallesi fatih caddesi...&#10;05422933046"></textarea>
            </div>
          </div>
          <div class="iki-wa-actions">
            <button type="button" class="iki-wa-btn" onclick="ikiWaAyir()">🧠 Bilgileri Ayır</button>
            <button type="button" class="iki-wa-btn" onclick="ikiWaFormaAktar()">⚡ Forma Aktar</button>
            <button type="button" class="iki-wa-btn primary" onclick="ikiTekTusOnizlemeAc()">🚀 Tek Tuş Sipariş</button>
            <button type="button" class="iki-wa-btn" onclick="ikiWaBulKopyala()">📋 WA’da Bul</button>
          </div>
          <div class="iki-wa-preview" id="iki-wa-preview">Çift bilgisi ve teslimat bilgisini ayrı yapıştır. Sistem karıştırmaz.</div>
        </div>
      </div>

      <button type="button" id="sip-extra-toggle" onclick="sipExtraToggle()">▼ Detaylar / Notlar / Aşamalar</button>
      <div class="fg full sip-extra-block sip-extra-hidden"><label class="fl">⚠️ Uyarı Notu (Özel İstek / Değişiklik)</label><textarea class="fi uyari-fi" id="sm-uyari" placeholder="Müşteri değişikliği, özel ölçü, farklı yazı vb..." rows="2"></textarea></div>
      <div class="fg sip-extra-block sip-extra-hidden"><label class="fl">🏷️ Etiket Şablonu</label><select class="fsel" id="sm-etiket-sablon"><option value="">Varsayılan / İlk aktif şablon</option></select></div>
      <div class="fg full sip-extra-block sip-extra-hidden"><label class="fl">📋 Sipariş Notları</label><textarea class="fi" id="sm-notlar" autocomplete="off" data-form-type="other" placeholder="Örn:&#10;- Cam kutu gold olacak&#10;- Etiket kodu: 23&#10;- Tarih eklenmeyecek" rows="4"></textarea></div>

      <div class="fg full sga-box" id="sga-box">
        <div class="sga-head">
          <div>
            <div class="sga-title">📸 Sipariş Görselleri</div>
            <div class="sga-help">Bu alana tıkla, ekran görüntüsünü Ctrl+V ile yapıştır. Önizleme geldikten sonra not yazıp <b>Ekle</b> butonuna bas.</div>
          </div>
        </div>
        <div class="sga-drop" id="sga-drop" contenteditable="true">Buraya tıkla ve Ctrl+V ile görsel yapıştır</div>
        <div class="sga-actions">
          <label class="sga-file-btn">📎 Dosya Seç <input type="file" id="sga-file" accept="image/png,image/jpeg,image/webp"></label>
          <textarea class="sga-note-input" id="sga-note" rows="3" placeholder="Bu görsel için not yaz...&#10;Örn: ödeme dekontu ✅&#10;Müşteri onayı alındı.&#10;Etiket bilgisi: E-23"></textarea>
          <button type="button" class="sga-add-btn" id="sga-add" disabled>➕ Ekle</button>
          <button type="button" class="sga-clear-btn" id="sga-clear">Temizle</button>
        </div>
        <div class="sga-empty" id="sga-empty">Henüz görsel eklenmedi.</div>
        <div class="sga-list" id="sga-list"></div>
      </div>
    </div>
    <div id="sm-asamalar-wrap" class="sip-extra-hidden" style="margin-top:12px"><div class="fl" style="margin-bottom:6px">Parçalar / aşamalar (üründen gelir, istersen değiştir)</div><div id="sm-asamalar-list"></div></div>
    <div id="sm-folyo-wrap" hidden style="margin-top:12px"><div class="fl" style="margin-bottom:6px">Folyolar (yalnız bu sipariş; ürünün eşlemesi değişmez)</div><div class="sm-folyo-liste"></div>
      <div class="sm-folyo-ekle"><select class="fsel" id="sm-folyo-tur"></select><input class="fi" id="sm-folyo-adet" type="number" min="1" max="100" value="1" aria-label="Adet"><button type="button" class="sm-urun-degistir" onclick="smFolyoIslem('ekle')">Folyo ekle</button></div></div>
    <div class="sip-extra-block sip-extra-hidden" style="margin-top:14px">
      <div class="fl" style="margin-bottom:8px">✂️ Üretim Şablonları <span style="font-weight:400;font-size:10px;color:var(--t3)">(üretim ekranında otomatik seçili gelir)</span></div>
      <div id="sm-uretim-sablonlar" style="display:flex;flex-wrap:wrap;gap:6px;padding:10px;background:var(--s2);border:1.5px solid var(--b2);border-radius:8px;min-height:40px">
        <span style="font-size:12px;color:var(--t3)">Şablonlar yükleniyor...</span>
      </div>
    </div>

    <div class="sip-timeline-box" id="sip-timeline-wrap" style="display:none">
      <div class="sip-timeline-title">Sipariş Geçmişi</div>
      <div class="sip-timeline" id="sip-timeline"><div class="sip-timeline-empty">Geçmiş yükleniyor...</div></div>
    </div>
    <div class="modal-btns"><button class="btn-iptl" onclick="sipModalKapat()">İptal</button><button class="btn-kaydet" onclick="sipKaydet()">Kaydet</button></div>
  </div>
</div>


<div class="sga-lightbox" id="sga-lightbox" onclick="sgaLightboxKapat(event)">
  <div class="sga-lightbox-card" onclick="event.stopPropagation()">
    <div class="sga-lightbox-head">
      <div class="sga-lightbox-title" id="sga-lb-title">Sipariş Görseli</div>
      <div class="sga-lightbox-actions">
        <button class="sga-lb-btn" onclick="sgaZoom(-0.25)">−</button>
        <button class="sga-lb-btn" onclick="sgaZoom(0.25)">+</button>
        <button class="sga-lb-btn" onclick="sgaZoomReset()">Sıfırla</button>
        <button class="sga-lb-btn" onclick="sgaLightboxKapat()">Kapat</button>
      </div>
    </div>
    <div class="sga-lightbox-body"><img class="sga-lightbox-img" id="sga-lb-img" src="" alt="Sipariş görseli"></div>
    <div class="sga-lightbox-note" id="sga-lb-note"></div>
  </div>
</div>


<div class="overlay" id="etiket-sablon-modal" style="display:none"><div class="modal" style="max-width:900px"><h2 id="etm-bas">Yeni Etiket Şablonu</h2><input type="hidden" id="etm-id">
  <div class="etk-form-grid">
    <div class="fg"><label class="fl">Kod</label><input class="fi" id="etm-kod" placeholder="KY-01"></div><div class="fg"><label class="fl">Ad</label><input class="fi" id="etm-ad" placeholder="Boş bırakılırsa kod"></div>
    <div class="fg"><label class="fl">Sıra</label><input class="fi" id="etm-sira" type="number" value="99"></div><div class="fg"><label class="fl">Aktif</label><select class="fsel" id="etm-aktif"><option value="1">Aktif</option><option value="0">Pasif</option></select></div>
    <div class="fg"><label class="fl">Genişlik px</label><input class="fi" id="etm-genislik" type="number" placeholder="resimden"></div><div class="fg"><label class="fl">Yükseklik px</label><input class="fi" id="etm-yukseklik" type="number" placeholder="resimden"></div>
    <div class="fg"><label class="fl">Gold Arka Plan PNG</label><input class="fi" id="etm-bg-gold" type="file" accept="image/png"><input type="hidden" id="etm-bg-gold-old"></div><div class="fg"><label class="fl">Gümüş/Siyah Arka Plan PNG</label><input class="fi" id="etm-bg-silver" type="file" accept="image/png"><input type="hidden" id="etm-bg-silver-old"></div>
    <div class="fg full"><label class="fl">Font</label><select class="fsel" id="etm-font"><option value="">Varsayılan font</option></select></div>
    <div class="fg"><label class="fl">Gold Yazı Rengi</label><input class="fi" id="etm-color-gold" value="#111111"></div><div class="fg"><label class="fl">Gümüş Yazı Rengi</label><input class="fi" id="etm-color-silver" value="#111111"></div>
    <div class="fg full"><label class="fl">Yazı Alanları</label><table class="etk-mini-table"><thead><tr><th>Alan</th><th>X</th><th>Y</th><th>Font</th><th>Max</th><th>Hizalama</th></tr></thead><tbody id="etm-ayarlar"></tbody></table></div>
  </div><div class="modal-btns"><button class="btn-iptl" onclick="etiketSablonModalKapat()">İptal</button><button class="btn-kaydet" onclick="etiketSablonKaydet()">Kaydet</button></div>
</div></div>

<div class="overlay" id="etiket-klasor-modal" style="display:none"><div class="modal" style="max-width:820px"><h2>📂 Klasörden al: tasarim/etiket-sablonlari</h2>
  <div id="ekl-govde"></div>
  <div class="modal-btns"><button class="btn-iptl" onclick="document.getElementById('etiket-klasor-modal').style.display='none'">Kapat</button><button class="btn-kaydet" id="ekl-uygula" onclick="etiketKlasorUygula()">Bağla</button></div>
</div></div>

<!-- KY HOME: Etiket Görsel Editör Modalı -->
<div class="etk-editor-overlay" id="etiket-gorsel-editor" style="display:none"><div class="etk-editor"><div class="etk-editor-head"><div><div class="etk-editor-title">🎨 Etiket Görsel Editör</div><div class="etk-editor-sub" id="ege-sub">PNG üzerinde kutuları sürükle, genişlet, fontu ayarla ve kaydet.</div></div><div class="etk-editor-actions"><select id="ege-template" onchange="etiketGorselEditorSablonSec()"></select><select id="ege-bg" onchange="etiketGorselEditorRender()"><option value="gold">Gold PNG</option><option value="silver">Gümüş/Siyah PNG</option></select><button class="btn" onclick="etiketGorselEditorZoom(-0.1)">−</button><button class="btn" onclick="etiketGorselEditorZoom(0.1)">+</button><button class="btn" onclick="etiketGorselEditorReset()">Alanları Sıfırla</button><button class="btn" onclick="etiketGorselEditorTestZip(false)">Bu Şablonu Test Et</button><button class="btn" onclick="etiketGorselEditorTestZip(true)">Tüm Şablonları Test Et</button><button class="btn prime" onclick="etiketGorselEditorKaydet()">Kaydet</button><button class="del-btn" onclick="etiketGorselEditorKapat()">×</button></div></div><div class="etk-editor-body"><div class="etk-canvas-wrap" id="ege-wrap"><div class="etk-artboard" id="ege-artboard"></div></div><div class="etk-side"><h3>Alanlar</h3><div class="hint">Kutuyu tutup taşı. Kırmızı nokta referans noktasıdır. Corel gibi sol/orta/sağ ve üst/orta/alt hizalama kullanabilirsin.</div><div class="etk-field-list" id="ege-field-list"></div><h3>Seçili Alan</h3><div id="ege-props"></div><div class="etk-mini-note">Kutunun genişliği <b>MAX</b> değeridir. Çıktı sistemi aynı API ile çalışır.</div></div></div></div></div>


<div class="overlay" id="sablon-modal" style="display:none"><div class="modal"><h2 id="sbm-bas">Yeni Ürün Şablonu</h2><input type="hidden" id="sbm-id"><div class="fgrid"><div class="fg"><label class="fl">Ürün Adı</label><input class="fi" id="sbm-ad" placeholder="Buket"></div><div class="fg"><label class="fl">Sıra</label><input class="fi" id="sbm-sira" type="number" placeholder="1"></div></div><div style="margin-top:12px"><div class="fl" style="margin-bottom:6px">Aşamalar</div><div class="ae-list" id="sbm-asamalar"></div><button class="add-btn" onclick="sbmEkle()">+ Aşama Ekle</button></div><div class="modal-btns"><button class="btn-iptl" onclick="sablonKapat()">İptal</button><button class="btn-kaydet" onclick="sablonKaydet()">Kaydet</button></div></div></div>
<div class="overlay" id="durum-modal" style="display:none"><div class="modal" style="max-width:420px"><h2 id="dm-bas">Yeni Durum</h2><input type="hidden" id="dm-id"><div class="fgrid"><div class="fg"><label class="fl">Durum Adı</label><input class="fi" id="dm-ad" placeholder="Kargoda"></div><div class="fg"><label class="fl">İkon</label><input class="fi" id="dm-ikon" placeholder="🟡"></div><div class="fg"><label class="fl">Renk</label><input class="fi" id="dm-renk" placeholder="#f0c060"></div><div class="fg"><label class="fl">Sıra</label><input class="fi" id="dm-sira" type="number" placeholder="1"></div></div><label style="display:flex;gap:8px;align-items:center;margin-top:12px;font-size:13px;color:var(--t1);cursor:pointer"><input type="checkbox" id="dm-dus"><span>Bu durum seçilince sipariş <strong>ana listeden kalksın</strong> (arşive gitsin)</span></label><div class="modal-btns"><button class="btn-iptl" onclick="durumKapat()">İptal</button><button class="btn-kaydet" onclick="durumKaydet()">Kaydet</button></div></div></div>
<div class="overlay" id="kul-modal" style="display:none"><div class="modal" style="max-width:500px"><h2 id="km-bas">Yeni Kullanıcı</h2><input type="hidden" id="km-id"><div class="fgrid"><div class="fg"><label class="fl">Kullanıcı Adı</label><input class="fi" id="km-kadi" placeholder="aleyna"></div><div class="fg"><label class="fl">Şifre</label><input class="fi" id="km-sifre" type="password" placeholder="(boş = değişmez)"></div><div class="fg"><label class="fl">Ad Soyad</label><input class="fi" id="km-ad" placeholder="Aleyna"></div><div class="fg"><label class="fl">Rol</label><select class="fsel" id="km-rol" onchange="kmRolDegis()"><option value="personel">Personel</option><option value="admin">Admin</option></select></div></div><div id="km-yetki-wrap"><div class="fl" style="margin-top:12px;margin-bottom:6px">Özel Yetkiler</div><div class="yetki-grid" id="km-yetkiler"></div></div><div class="modal-btns"><button class="btn-iptl" onclick="kulKapat()">İptal</button><button class="btn-kaydet" onclick="kulKaydet()">Kaydet</button></div></div></div>
<div class="conf-overlay" id="conf-modal" style="display:none"><div class="conf-modal"><h3>📦 Gönderme Onayı</h3><p id="conf-txt">Bu işlem siparişi ana listeden kaldıracaktır. Devam etmek istiyor musunuz?</p><div class="conf-btns"><button class="conf-no" onclick="confIptal()">İptal</button><button class="conf-evet" onclick="confOnayla()">✓ Evet, Gönderildi</button></div></div></div>
<div class="conf-overlay" id="dconf-modal" style="display:none"><div class="conf-modal"><h3>⚠️ Dikkat</h3><p>Bu işlem siparişi ana listeden kaldıracaktır. Devam etmek istiyor musunuz?</p><div class="conf-btns"><button class="conf-no" onclick="dconfIptal()">İptal</button><button class="conf-evet" onclick="dconfOnayla()">Evet, Devam Et</button></div></div></div>

<!-- SİL ONAY MODALI -->
<div class="conf-overlay" id="sil-modal" style="display:none">
  <div class="conf-modal">
    <h3 style="color:var(--red)">🗑️ Siparişi Sil</h3>
    <p id="sil-modal-txt" style="margin-bottom:14px">Bu sipariş kalıcı olarak silinecek.</p>
    <div class="sil-onay-kutu" onclick="silOnayToggle()">
      <input type="checkbox" id="sil-onay-cb" onclick="event.stopPropagation();silOnayToggle()">
      <label for="sil-onay-cb">Evet, bu siparişi kalıcı olarak silmek istiyorum</label>
    </div>
    <div class="conf-btns">
      <button class="conf-no" onclick="silIptal()">İptal</button>
      <button class="conf-evet sil-btn-disabled" id="sil-onayla-btn"
        style="background:var(--redd);border-color:var(--redb);color:var(--red)"
        onclick="silOnayla()">🗑️ Kalıcı Olarak Sil</button>
    </div>
  </div>
</div>

<script src="inc/ortak.js.php">
function ikiCiftParse(text){
  text = String(text||'').trim();
  const lines = text.split(/\n+/).map(x=>x.trim()).filter(Boolean);

  // Tarihi tek kez yakala. Aynı tarih metinde birkaç kere geçse bile forma bir kere gider.
  const dateRe = /\b\d{1,2}[.\-/]\d{1,2}[.\-/]\d{2,4}\b/g;
  const dateMatches = text.match(dateRe) || [];
  const tarih = dateMatches.length ? dateMatches[0].replace(/[\/-]/g,'.') : '';

  // Çift ismi bulurken tarihleri satırdan temizle.
  let cift = '';
  for(const rawLine of lines){
    const temizLine = rawLine.replace(dateRe, '').replace(/\s{2,}/g,' ').trim().replace(/^[,\-–]+|[,\-–]+$/g,'').trim();
    if(!temizLine) continue;
    if(/[&+]/.test(temizLine) || /\sve\s/i.test(temizLine)){
      cift = temizLine;
      break;
    }
  }

  // Eğer & / + / ve bulunamazsa, tarih temizlenmiş ilk anlamlı satırı çift alanı kabul et.
  if(!cift){
    for(const rawLine of lines){
      const temizLine = rawLine.replace(dateRe, '').replace(/\s{2,}/g,' ').trim().replace(/^[,\-–]+|[,\-–]+$/g,'').trim();
      if(temizLine){ cift = temizLine; break; }
    }
  }

  cift = kyCiftIsimAmpersandDuzelt(cift);
  return { raw:text, cift, tarih };
}
function ikiTeslimatParse(text){
  text=String(text||'').trim();
  const lines=text.split(/\n+/).map(x=>x.trim()).filter(Boolean);
  const phoneMatch=text.match(/(?:\+?90\s*)?0?5\d[\d\s().-]{8,}/);
  let phone=phoneMatch?phoneMatch[0].replace(/\D/g,''):'';
  if(phone.startsWith('90')) phone=phone.slice(2);
  if(phone.length===10&&phone.startsWith('5')) phone='0'+phone;
  let alici='';
  const upper=lines.find(l=>/^[A-ZÇĞİÖŞÜ\s]{5,}$/.test(l)&&!/\d/.test(l));
  if(upper) alici=upper;
  else alici=lines.find(l=>!/\d{5,}/.test(l)&&!/mah|cad|sok|no:|kat|daire|adres|market|apart|apt|sokak|caddesi|mahallesi/i.test(l))||'';
  const adres=lines.filter(l=>{
    if(phoneMatch&&l.includes(phoneMatch[0]))return false;
    if(l===alici)return false;
    return true;
  }).join(' ');
  return {raw:text,alici,telefon:phone,adres};
}
function ikiWaAyir(){
  const c=ikiCiftParse(document.getElementById('iki-wa-cift')?.value||'');
  const t=ikiTeslimatParse(document.getElementById('iki-wa-teslimat')?.value||'');
  const pv=document.getElementById('iki-wa-preview');
  if(pv){
    pv.innerHTML=`👥 Çift: <b>${esc(c.cift||'-')}</b><br>📅 Tarih: <b>${esc(c.tarih||'-')}</b><br>👤 Alıcı: <b>${esc(t.alici||'-')}</b><br>📞 Telefon: <b>${esc(t.telefon||'⚠️ yok')}</b><br>📍 Adres: <b>${esc(t.adres||'⚠️ yok')}</b>`;
  }
  return {...c,...t,raw:(c.raw||'')+'\n--- TESLİMAT ---\n'+(t.raw||'')};
}
function ikiWaFormaAktar(){
  const d=ikiWaAyir();
  const ciftStd = kyCiftIsimAmpersandDuzelt(d.cift||'');
  const tarihStd = String(d.tarih||'').replace(/[\/-]/g,'.').trim();
  const detayStd = [ciftStd,tarihStd].filter(Boolean).join(' ');

  // Kaynak WhatsApp kutusunda tarihi ismin devamı gibi aynı satıra zorlamıyoruz.
  // Gözle kontrol için çift ve tarih ayrı satırda kalır; forma ise tek detay alanına temiz şekilde aktarılır.
  const waCift = document.getElementById('iki-wa-cift');
  if(waCift && (ciftStd || tarihStd)) {
    waCift.value = [ciftStd, tarihStd].filter(Boolean).join('\n');
  }

  const detayEl = document.getElementById('sm-detay');
  if(detayEl && detayStd) detayEl.value = detayStd;

  const aliciStd = kyAdTitleCase(d.alici||'');
  if(aliciStd)document.getElementById('sm-alici').value=aliciStd;
  if(d.telefon)document.getElementById('sm-telefon').value=d.telefon;
  if(d.adres)document.getElementById('sm-adres').value=d.adres;
  if(aliciStd&&!document.getElementById('sm-musteri').value.trim())document.getElementById('sm-musteri').value=aliciStd;
  if(!d.telefon)document.getElementById('sm-uyari').value='⚠️ Teslimat bilgisinde telefon bulunamadı';

  // Önizleme de anlık standart metinle yenilensin.
  ikiWaAyir();
  bil('Bilgiler forma aktarıldı ve isim standardı düzeltildi ✓');
}
function ikiWaBulKopyala(){
  const c=ikiCiftParse(document.getElementById('iki-wa-cift')?.value||document.getElementById('sm-detay')?.value||'');
  const text=(c.cift||'').trim();
  if(!text){bil('Çift ismi bulunamadı','hata');return;}
  try{
    const ta=document.createElement('textarea');ta.value=text;ta.setAttribute('readonly','');ta.style.position='fixed';ta.style.opacity='0';document.body.appendChild(ta);ta.focus();ta.select();ta.setSelectionRange(0,99999);
    const ok=document.execCommand('copy');document.body.removeChild(ta);
    if(ok){bil('Çift ismi kopyalandı ✓');return;}
  }catch(e){}
  if(navigator.clipboard)navigator.clipboard.writeText(text).then(()=>bil('Çift ismi kopyalandı ✓')).catch(()=>prompt('Kopyala:',text));
  else prompt('Kopyala:',text);
}
function ikiTekTusOnizlemeAc(){
  ikiWaFormaAktar();
  if(typeof sipKaydet === 'function'){
    bil('Bilgiler forma aktarıldı. Kontrol edip Kaydet’e basabilirsin ✓');
  }
}

</script>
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

const YETKI_LIST=[{id:'siparis_ekle',ad:'Sipariş Ekle'},{id:'siparis_duzenle',ad:'Sipariş Düzenle'},{id:'asama_isle',ad:'Aşama İşle'},{id:'eksik_duzenle',ad:'Eksik Düzenle'},{id:'uyari_duzenle',ad:'Uyarı Notu'},{id:'durum_degistir',ad:'Durum Değiştir'},{id:'gonderi_onayla',ad:'Gönderme Onayla'},{id:'rapor_gor',ad:'Rapor Gör'},{id:'kullanici_yonet',ad:'Kullanıcı Yönet'},{id:'durum_yonet',ad:'Durum Yönet'},{id:'sablon_yonet',ad:'Şablon Yönet'},{id:'tam_yetki',ad:'Tam Yetki'}];
const ONCELIK_DATA={normal:{label:'Normal',renk:'#9090a8',bg:'#f5f5f8'},oncelikli:{label:'Öncelikli',renk:'#1860c8',bg:'#f0f6ff'},acil:{label:'🔴 Acil',renk:'#d42020',bg:'#fff0f0'},cok_acil:{label:'⚡ Çok Acil',renk:'#ff1010',bg:'#fff5f5'}};
let siparisler=[],durumlar=[],sablonlar=[],kullanicilar=[],aktifSekme='siparisler';
let aktifFiltre={},gBkl=null,dBkl=null,misT={},sonBildirimTarih=(localStorage.getItem('adminSonBildirimTarih')||new Date(Date.now()-30000).toISOString().slice(0,19).replace('T',' '));
let adminBildirimBooted=false, adminSesAktif=(localStorage.getItem('adminBildirimSes')==='1'), adminAudioCtx=null, adminTitleTimer=null;

function parseDetay(det){
  if(!det) return { ciftIsim:'', tarih:'', diger:'' };

  det = String(det).trim();

  let ciftIsim = '';
  let tarih = '';
  let diger = '';

  // En sonda geçen tarihi yakala
  const tarihMatch = det.match(/(\d{1,2}[.\-/]\d{1,2}[.\-/]\d{2,4})$/);

  if(tarihMatch){
    tarih = tarihMatch[1].trim();
    ciftIsim = det.replace(tarihMatch[1], '').trim().replace(/[,\-–]+$/,'').trim();
  } else {
    const parts = det.split(',').map(s => s.trim()).filter(Boolean);

    parts.forEach(p => {
      if (
        /\d{1,2}\s*(ocak|şubat|mart|nisan|mayıs|haziran|temmuz|ağustos|eylül|ekim|kasım|aralık|\d{4})/i.test(p) ||
        /\d{1,2}[.\-/]\d{1,2}[.\-/]\d{2,4}/.test(p)
      ) {
        if(!tarih) tarih = p;
      } else if ((p.includes('+') || p.includes('&')) && !ciftIsim) {
        ciftIsim = p;
      } else {
        diger += (diger ? ', ' : '') + p;
      }
    });

    if(!ciftIsim && !tarih){
      ciftIsim = det;
    }
  }

  return {
    ciftIsim: ciftIsim,
    tarih: tarih,
    diger: diger
  };
}
function getSablon(ut){return sablonlar.find(s=>s.urun_tipi===ut)||null}

/* === KY HOME: TSV dinamik şablon eşleştirme helper ===
   Şablon ID'leri sabit değildir. Yeni eklenen / silinen üretim şablonları
   uretim_sablonlari tablosundan anlık çekilir ve id/sablon_id/key alanlarıyla eşleşir. */
function tsvNormId(v){return String(v ?? '').trim();}
function tsvProdId(p){return tsvNormId(p?.id || p?.sablon_id || p?.key || p?.urun_key || '');}
function tsvProdBul(sid){
  const key=tsvNormId(sid);
  return (_tsv?.sablonlar || []).find(p => tsvProdId(p) === key || tsvNormId(p?.id) === key || tsvNormId(p?.sablon_id) === key) || null;
}
function tsvIsKesimProd(p){
  const t=String(p?.type || p?.tip || p?.tur || '').toLocaleLowerCase('tr-TR').trim();
  return t==='kesim' || t==='svg' || t==='svg/dxf' || t==='dxf' || t.includes('kesim');
}
function tsvSablonAd(p, fallback=''){
  return String(p?.name || p?.ad || p?.baslik || fallback || '').trim();
}


function kyKargoCiftTemizle(x){x=String(x||'').replace(/\s+/g,' ').trim();return x.replace(/[\s,;:.-]+$/,'').trim();}
function kyKargoCiftEksikMi(x){x=kyKargoCiftTemizle(x);return !x||/(&|\+|\bve)$/i.test(x);}
function kyKargoRawCiftBul(o){const raw=String(o.whatsapp_raw||o.raw_whatsapp||o.mesaj||'').trim();if(!raw)return '';const lines=raw.split(/\n+/).map(kyKargoCiftTemizle).filter(Boolean);for(const l of lines){if(/\d{1,2}[.\-/]\d{1,2}[.\-/]\d{2,4}/.test(l))continue;if(/[&+]/.test(l)||/\sve\s/i.test(l))return l;}return '';}
function kyKargoAlicidanTamamla(cift,o){cift=kyKargoCiftTemizle(cift);if(!kyKargoCiftEksikMi(cift))return cift;const kaynak=[o.alici_adi,o.musteri_adi,o.ad_soyad,o.isim].map(x=>String(x||'').trim()).find(x=>x&&!/^KY[-_]/i.test(x));if(!kaynak)return cift;const ilk=kyKargoCiftTemizle((kaynak.split(/\s+/)[0]||''));return ilk?kyKargoCiftTemizle(cift+' '+ilk):cift;}
function kyKargoCiftAdi(o){const d=parseDetay(o.detaylar||'');const raw=kyKargoRawCiftBul(o);const adaylar=[raw,d.ciftIsim,o.cift_isim,o.cift_adi,o.detaylar,o.musteri_adi].filter(Boolean).map(kyKargoCiftTemizle);let sec=adaylar.find(x=>x&&!kyKargoCiftEksikMi(x)&&(/[&+]/.test(x)||/\sve\s/i.test(x)))||adaylar.find(x=>x&&!kyKargoCiftEksikMi(x))||adaylar[0]||'';return kyKargoAlicidanTamamla(sec,o);}
function getDurum(id){return durumlar.find(d=>d.id==id)||null}
/* === KY HOME: ORTAK VERİTABANI İŞARETLERİ ===
   Folyo basıldı, kesim tikleri ve gecikme günü artık localStorage yerine
   siparis_isaretleri tablosunda tutulur. Ev/dükkan tüm cihazlarda aynı görünür.
*/
window.kyIsaretler = window.kyIsaretler || { folyo:{}, kesim:{}, gecikme:{}, yuklendi:false };

async function kyIsaretleriYukle(ids){
  ids = (ids || []).filter(Boolean);
  if(!ids.length) return;
  try{
    const d = await apiFetch('GET','api/siparis_isaretleri.php?ids='+encodeURIComponent(ids.join(',')));
    if(d && !d.hata){
      window.kyIsaretler.folyo   = d.folyo   || {};
      window.kyIsaretler.kesim   = d.kesim   || {};
      window.kyIsaretler.gecikme = d.gecikme || {};
      window.kyIsaretler.yuklendi = true;
    }
  }catch(e){ console.warn('İşaretler yüklenemedi:', e.message); }
}

async function kyIsaretKaydet(siparisId, anahtar, deger){
  try{
    const r = await apiFetch('POST','api/siparis_isaretleri.php',{siparis_id:parseInt(siparisId,10), anahtar, deger});
    if(r && r.hata) throw new Error(r.hata);
    return true;
  }catch(e){
    bil('Ortak veritabanına kaydedilemedi: '+e.message, 'hata');
    return false;
  }
}

async function kyLocalStorageGocEttir(){
  const flag = 'ky_local_to_db_migrated_v1';
  if(localStorage.getItem(flag)==='1') return;
  const items=[];
  try{
    const folyo = JSON.parse(localStorage.getItem('ky_folyo_basildi_v1')||'{}');
    Object.keys(folyo).forEach(id=>{ if(folyo[id]) items.push({siparis_id:parseInt(id,10), anahtar:'folyo_basildi', deger:1}); });
  }catch(e){}
  try{
    const gec = JSON.parse(localStorage.getItem('ky_gecikme_gunleri_v3')||'{}');
    Object.keys(gec).forEach(id=>{ const v=parseInt(gec[id],10); if(v>0) items.push({siparis_id:parseInt(id,10), anahtar:'gecikme_gun', deger:v}); });
  }catch(e){}
  try{
    const kes = JSON.parse(localStorage.getItem('ky_kesim_tik_v1')||'{}');
    Object.keys(kes).forEach(k=>{
      if(!kes[k]) return;
      const ix = k.indexOf(':');
      if(ix<1) return;
      items.push({siparis_id:parseInt(k.slice(0,ix),10), anahtar:'kesim:'+k.slice(ix+1), deger:1});
    });
  }catch(e){}
  if(items.length){
    try{ await apiFetch('POST','api/siparis_isaretleri.php',{items}); }catch(e){}
  }
  localStorage.setItem(flag,'1');
}

/* === KY HOME: SVG ÜRETİM TAKİBİ — siparis_svg_uretim_takip === */

/* Global cache: {siparis_id_str: {urun_key_str: {svg_sayisi, ...}}} */
window.svgUretimDurumCache = window.svgUretimDurumCache || {};

/* ── Küçük fetch yardımcısı (JSON POST) ──────────────────────── */
async function kySvgPost(url, payload){
  /* apiFetch ile aynı seçenekler — credentials zorunlu, yoksa oturum gitmez */
  const r = await fetch(url, {
    method: 'POST',
    credentials: 'same-origin',
    cache: 'no-store',
    headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
    body: JSON.stringify(payload || {})
  });
  const raw = await r.text();
  let j;
  try { j = JSON.parse(raw); }
  catch(e) {
    throw new Error('SVG API JSON dönmedi (HTTP ' + r.status + '): ' + raw.slice(0, 200));
  }
  if (!r.ok || j?.ok === false) {
    const detay = j?.error || j?.file ? (j.error + (j.file ? ' [' + j.file + ']' : '')) : ('HTTP ' + r.status);
    throw new Error(detay);
  }
  return j;
}

/* ── urun_key üretici: prod.id kullan ───────────────────────── */
function svgUrunKey(prod){
  if (!prod) return '';
  // urun_sablonlari tablosunda: id=INT (benzersiz), urun_tipi=string
  // uretim_sablonlari tablosunda: id=string sablon_id
  // Her iki durumda da id benzersiz — direkt kullan
  return String(prod.id ?? prod.urun_key ?? prod.urun_tipi ?? prod.name ?? '').trim();
}

/* ── Badge HTML ─────────────────────────────────────────────── */
function svgDurumBadgeHtml(prod, durumMap){
  const key  = svgUrunKey(prod);
  const d    = (durumMap && durumMap[key]) ? durumMap[key] : null;
  const ad   = String(prod?.name || prod?.urun_ad || key || 'Ürün')
                 .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
  const sayi = d ? parseInt(d.svg_sayisi || 0, 10) : 0;
  const tarih = d?.son_svg_tarihi ? ' · ' + new Date(d.son_svg_tarihi).toLocaleDateString('tr-TR') : '';

  if (!sayi)
    return `<span class="svgdurum-badge yok" title="${ad}: Henüz SVG oluşturulmadı">⬜ ${ad}</span>`;
  if (sayi > 1)
    return `<span class="svgdurum-badge tekrar" title="${ad}: ${sayi} kez oluşturuldu${tarih}">⚠️ ${ad} ×${sayi}</span>`;
  return `<span class="svgdurum-badge var" title="${ad}: SVG oluşturuldu${tarih}">✅ ${ad}</span>`;
}

/* ── Toplu durum çek (API) ──────────────────────────────────── */
async function svgDurumTopluGetir(siparisIds){
  const ids = Array.from(new Set((siparisIds || []).map(x => parseInt(x, 10)).filter(Boolean)));
  if (!ids.length) { window.svgUretimDurumCache = {}; return {}; }
  try {
    const r = await kySvgPost('api/svg_uretim_durum_toplu_getir.php', {siparis_ids: ids});
    window.svgUretimDurumCache = r.items || {};
    return window.svgUretimDurumCache;
  } catch(e) {
    console.warn('SVG durumları okunamadı:', e.message);
    window.svgUretimDurumCache = {};
    return {};
  }
}

/* ── Sipariş satırındaki rozet HTML ─────────────────────────── */
function svgDurumOzetHtmlForSiparis(o){
  try {
    if (!o || !o.id || typeof tsvSablonIdleri !== 'function') return '';
    const ids      = tsvSablonIdleri(o);
    const sablonlar = (_tsv && Array.isArray(_tsv.sablonlar)) ? _tsv.sablonlar : [];
    if (!ids.length || !sablonlar.length) return '';

    const durumMap = window.svgUretimDurumCache?.[String(o.id)] || {};
    const html = ids.map(sid => {
      const prod = tsvProdBul(sid);
      if (!prod || !tsvIsKesimProd(prod)) return '';
      return svgDurumBadgeHtml(prod, durumMap);
    }).filter(Boolean).join('');

    return html
      ? `<div class="svgdurum-wrap"><div class="svgdurum-title">✂️ SVG</div>${html}</div>`
      : '';
  } catch(e) {
    return '';
  }
}

/* ── Tekrar üretim uyarısı (modal açılmadan önce) ────────────── */
async function tsvSeciliSvgTekrarUyarisi(secili){
  try {
    if (!_tsv.sablonlar) await tsvSablonlarYukle();
    const map = await svgDurumTopluGetir((secili || []).map(o => o.id));
    const tekrarlar = [];

    const aktifSet = (typeof tsvAktifSablonFiltresi === 'function') ? tsvAktifSablonFiltresi() : new Set();
    for (const o of (secili || [])) {
      const ids      = tsvSablonIdleri(o).filter(id => !aktifSet.size || aktifSet.has(String(id)));
      const durumMap = map[String(o.id)] || {};
      for (const sid of ids) {
        const prod = tsvProdBul(sid);
        if (!prod || !tsvIsKesimProd(prod)) continue;
        const d    = durumMap[svgUrunKey(prod)];
        const sayi = d ? parseInt(d.svg_sayisi || 0, 10) : 0;
        if (sayi >= 1)
          tekrarlar.push({siparis_no: o.siparis_no || o.id, urun: prod.name || svgUrunKey(prod), sayi});
      }
    }

    if (!tekrarlar.length) return true;

    const liste = tekrarlar.slice(0, 15)
      .map(x => `• ${x.siparis_no} — ${x.urun} (${x.sayi} kez üretildi)`)
      .join('\n');
    const kalan = tekrarlar.length > 15 ? `\n... ve ${tekrarlar.length - 15} ürün daha` : '';
    return confirm(
      `DİKKAT: Seçili ürünlerden bazıları daha önce SVG oluşturulmuş:\n\n${liste}${kalan}\n\nYine de devam edilsin mi?`
    );
  } catch(e) {
    console.warn('Tekrar kontrol hatası:', e.message);
    return true; /* hata varsa engelleme */
  }
}

/* ── SVG başarılı üretildikten sonra kayıt at ───────────────── */
async function tsvSvgTakipKaydet(items, layout){
  const temiz = (items || []).map(it => ({
    siparis_id: parseInt(it.siparisId || it.siparis_id || 0, 10),
    siparis_no: String(it.sipNo      || it.siparis_no  || ''),
    urun_key:   String(it.urunKey    || it.urun_key    || ''),
    urun_ad:    String(it.urunAd     || it.urun_ad     || it.name || ''),
  })).filter(x => x.siparis_id > 0 && x.urun_key !== '');

  if (!temiz.length) return;

  // Bu session'da zaten kaydedilen siparis+urun çiftlerini tekrar gönderme
  if (!window._tsvKayitGecmis) window._tsvKayitGecmis = new Set();
  const yeniKayitlar = temiz.filter(x => {
    const k = x.siparis_id + ':' + x.urun_key;
    if (window._tsvKayitGecmis.has(k)) return false;
    window._tsvKayitGecmis.add(k);
    return true;
  });

  if (!yeniKayitlar.length) {
    tsvLog('ℹ SVG durumu zaten kaydedildi (tekrar gönderilmedi)', 'in');
    return;
  }

  try {
    const r = await kySvgPost('api/svg_uretim_takip.php', {items: yeniKayitlar});
    tsvLog(`✅ SVG durumları kaydedildi (${r.count ?? yeniKayitlar.length} ürün)`, 'ok');
    await svgDurumTopluGetir((window.siparisler || []).map(o => o.id));
  } catch(e) {
    tsvLog('⚠ SVG durum kaydı başarısız: ' + e.message, 'er');
  }

  // Üretilen siparişleri otomatik "Folyo Basıldı" yap — artık veritabanında ortak tutulur
  try {
    yeniKayitlar.forEach(it => {
      if(it.siparis_id){
        window.kyIsaretler.folyo[String(it.siparis_id)] = 1;
        kyIsaretKaydet(it.siparis_id, 'folyo_basildi', 1);
      }
    });
  } catch(e) {}

  if (typeof renderTbl === 'function') renderTbl();
}


/* ════════════════════════════════════════════════════════════════
   MANüEL KESİM TİK SİSTEMİ
   Veritabanı tabanlı — ev/dükkan tüm cihazlarda ortak görünür.
   Her siparis + şablon id çifti için kesildi/kesilmedi tutar.
   ════════════════════════════════════════════════════════════════ */

const _KESIM_KEY = 'ky_kesim_tik_v1'; // Eski kayıtları göç ettirmek için korunur

function kesimTikHepsiniOku(){
  const flat = {};
  const src = window.kyIsaretler?.kesim || {};
  Object.keys(src).forEach(sipId=>{
    Object.keys(src[sipId] || {}).forEach(sid=>{ if(src[sipId][sid]) flat[sipId+':'+sid]=1; });
  });
  return flat;
}

/* Tek kaydı oku: kesildi mi? */
function kesimTikOku(siparisId, sablonId){
  return !!(window.kyIsaretler?.kesim?.[String(siparisId)]?.[String(sablonId)]);
}

/* Toggle + kaydet */
async function kesimTikToggle(siparisId, sablonId, el){
  const sidKey = String(siparisId);
  const sabKey = String(sablonId);
  if(!window.kyIsaretler.kesim[sidKey]) window.kyIsaretler.kesim[sidKey] = {};
  const yeniDurum = !window.kyIsaretler.kesim[sidKey][sabKey];
  if(yeniDurum) window.kyIsaretler.kesim[sidKey][sabKey] = 1;
  else delete window.kyIsaretler.kesim[sidKey][sabKey];
  kyIsaretKaydet(siparisId, 'kesim:'+sabKey, yeniDurum ? 1 : 0);

  if(yeniDurum){
    el.classList.add('kesildi');
    el.innerHTML = '✂️ ' + el.dataset.ad + ' <span style="opacity:.7;font-size:9px">KESİLDİ</span>';
    el.title = el.dataset.ad + ' — kesildi olarak işaretlendi. Geri almak için tıkla.';
  } else {
    el.classList.remove('kesildi');
    el.innerHTML = '⬜ ' + el.dataset.ad;
    el.title = el.dataset.ad + ' — kesimde işaretle';
  }
}

function kesimTikSifirla(siparisId){
  const src = window.kyIsaretler?.kesim?.[String(siparisId)] || {};
  Object.keys(src).forEach(sid => kyIsaretKaydet(siparisId, 'kesim:'+sid, 0));
  if(window.kyIsaretler?.kesim) delete window.kyIsaretler.kesim[String(siparisId)];
  renderTbl();
}
/* renderTbl içinde ürün hücresine eklenen HTML */
function kesimTikHtmlForSiparis(o){
  if(!o || !o.id || typeof tsvSablonIdleri !== 'function') return '';
  const ids      = tsvSablonIdleri(o);
  const sablonlar = (_tsv && Array.isArray(_tsv.sablonlar)) ? _tsv.sablonlar : [];
  if(!ids.length || !sablonlar.length) return '';

  const tikler = ids.map(sid => {
    const prod = tsvProdBul(sid);
    if(!prod || !tsvIsKesimProd(prod)) return '';
    const kesildi = kesimTikOku(o.id, sid);
    const adSafe  = String(prod.name || sid).replace(/&/g,'&amp;').replace(/"/g,'&quot;');
    const cls     = kesildi ? 'kesim-tik kesildi' : 'kesim-tik';
    const icerik  = kesildi
      ? `✂️ ${adSafe} <span style="opacity:.7;font-size:9px">KESİLDİ</span>`
      : `⬜ ${adSafe}`;
    const title   = kesildi
      ? `${adSafe} — kesildi işaretlendi. Geri almak için tıkla.`
      : `${adSafe} — kesilince tıkla`;
    return `<button class="${cls}"
      data-sipid="${o.id}" data-sid="${sid}" data-ad="${adSafe}"
      title="${title}"
      onclick="kesimTikToggle(${o.id},'${sid}',this)"
    >${icerik}</button>`;
  }).filter(Boolean).join('');

  if(!tikler) return '';
  return `<div class="kesim-tik-wrap">
    <span class="kesim-tik-lbl">✂️ KESİM</span>
    ${tikler}
  </div>`;
}

function kesimTikleriniSifirlaHepsi(){
  if(!confirm('Ekrandaki siparişlerin kesim tikleri silinsin mi?')) return;
  (window.siparisler||[]).forEach(o=>kesimTikSifirla(o.id));
  renderTbl();
  bil('Ekrandaki kesim tikleri sıfırlandı ✓');
}
/* ════════════════════════════════════════════════════════════════
   METAL RENK SİSTEMİ
   - Seçenekler sistem_ayarlari tablosunda 'metal_secenekler' key'i altında saklanır
   - Varsayılan: Gold, Gümüş
   - Admin sayfasında seçenekler yönetilebilir
   ════════════════════════════════════════════════════════════════ */

let _metalSecenekler = null; // [{deger:'gold', etiket:'Gold', renk:'gold'}, ...]

/* Varsayılan seçenekler (API dönmezse) */
const _METAL_VARSAYILAN = [
  {deger:'gold',  etiket:'⚜️ Gold',  renk:'#d4a017', arka:'#fef9e7'},
  {deger:'gumus', etiket:'🩶 Gümüş', renk:'#6b7280', arka:'#f4f6f8'},
];

/* Renk yardımcısı — her seçenek için {renk, arka} döndürür */
function metalRenk(s){
  if(!s) return {renk:'#6b7280', arka:'#f4f6f8'};
  // Direkt renk varsa kullan
  if(s.renk && s.arka) return {renk: s.renk, arka: s.arka};
  // css class'tan fallback
  const fallback = {
    gold:  {renk:'#d4a017', arka:'#fef9e7'},
    gumus: {renk:'#6b7280', arka:'#f4f6f8'},
    diger: {renk:'#5c35e8', arka:'#eef0ff'},
  };
  return fallback[s.css] || fallback.diger;
}

/* API'den metal seçeneklerini çek */
async function metalSecenekleriYukle(force=false){
  if(_metalSecenekler && !force) return _metalSecenekler;
  try{
    const r = await apiFetch('GET','api/sistem_ayarlari.php?anahtar=metal_secenekler');
    if(r && r.deger){
      const eski = JSON.parse(r.deger);
      // Eski format (css tabanlı) → yeni formata migrate et
      const cssFallback = {
        gold:  {renk:'#d4a017', arka:'#fef9e7'},
        gumus: {renk:'#6b7280', arka:'#f4f6f8'},
        diger: {renk:'#5c35e8', arka:'#eef0ff'},
      };
      _metalSecenekler = eski.map(s=>{
        if(s.renk && s.arka) return s; // zaten yeni format
        const fb = cssFallback[s.css] || cssFallback.diger;
        return {deger:s.deger, etiket:s.etiket, renk:fb.renk, arka:fb.arka};
      });
    } else {
      _metalSecenekler = [..._METAL_VARSAYILAN];
    }
  }catch(e){
    _metalSecenekler = [..._METAL_VARSAYILAN];
  }
  return _metalSecenekler;
}

/* Seçenekleri API'ye kaydet */
async function metalSecenekleriKaydet(liste){
  // Ham yanıtı görmek için direkt fetch kullan
  let rawText = '';
  try {
    const resp = await fetch('api/sistem_ayarlari.php', {
      method: 'POST',
      credentials: 'same-origin',
      cache: 'no-store',
      headers: {'Content-Type':'application/json','Accept':'application/json'},
      body: JSON.stringify({anahtar:'metal_secenekler', deger: JSON.stringify(liste)})
    });
    rawText = await resp.text();
    console.log('[sistem_ayarlari] HTTP:', resp.status, 'Yanıt:', rawText.slice(0,300));
    let r;
    try { r = JSON.parse(rawText); } catch(e) {
      throw new Error('JSON parse hatası. Ham yanıt: ' + rawText.slice(0,200));
    }
    if(r && r.hata) throw new Error(r.hata);
    _metalSecenekler = liste;
  } catch(e) {
    if(e.message.includes('JSON parse') || e.message.includes('Ham yanıt')) throw e;
    throw new Error(e.message + (rawText ? ' | Yanıt: ' + rawText.slice(0,100) : ''));
  }
}

/* Aktif metal seçimini oku */
function metalSecimAl(){
  // Sadece sipariş formundaki seçiciyi kontrol et
  const aktif = document.querySelector('#sm-metal-secici .metal-btn.aktif');
  const deger = aktif ? aktif.dataset.deger : null;
  return deger || null; // boş string "" de null say
}

/* Sipariş formundaki metal seçiciyi render et */
async function metalSeciciRender(mevcutDeger){
  const wrap = document.getElementById('sm-metal-secici');
  if(!wrap) return;
  const secenekler = await metalSecenekleriYukle();

  /* Önce boş */
  wrap.innerHTML = '';

  /* Seçilmedi butonu */
  const btnSec = document.createElement('button');
  btnSec.type = 'button';
  btnSec.className = 'metal-btn' + (!mevcutDeger ? ' aktif' : '');
  btnSec.dataset.deger = '';
  btnSec.style.cssText = 'opacity:.55;font-size:11px';
  btnSec.textContent = 'Seçilmedi';
  btnSec.onclick = function(){ metalSecimToggle(this); };
  wrap.appendChild(btnSec);

  /* Her seçenek için */
  secenekler.forEach(s => {
    const aktif = mevcutDeger === s.deger;
    const r = metalRenk(s);
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'metal-btn' + (aktif ? ' aktif' : '');
    btn.dataset.deger = s.deger;
    btn.dataset.renk  = r.renk;
    btn.dataset.arka  = r.arka;
    btn.textContent   = s.etiket;
    if(aktif) btn.style.cssText = 'background:' + r.arka + ';border-color:' + r.renk + ';color:' + r.renk;
    btn.onmouseenter = function(){
      if(!this.classList.contains('aktif'))
        this.style.cssText = 'border-color:' + r.renk + ';color:' + r.renk;
    };
    btn.onmouseleave = function(){
      if(!this.classList.contains('aktif')) this.style.cssText = '';
    };
    btn.onclick = function(){ metalSecimToggle(this); };
    wrap.appendChild(btn);
  });
}

function metalSecimToggle(btn){
  const kapsam = btn.closest('#sm-metal-secici') || btn.closest('.metal-secici');
  if(kapsam){
    kapsam.querySelectorAll('.metal-btn').forEach(b=>{
      b.classList.remove('aktif');
      b.style.cssText = '';
    });
  }
  btn.classList.add('aktif');
  const renk = btn.dataset.renk, arka = btn.dataset.arka;
  if(renk && arka) btn.style.cssText = 'background:' + arka + ';border-color:' + renk + ';color:' + renk;
}

/* Admin tablodaki rozet — inline style, her renk çalışır */
function metalRozetHtml(o){
  if(!o.metal_renk) return '';
  const secenekler = _metalSecenekler || _METAL_VARSAYILAN;
  const s = secenekler.find(x=>x.deger===o.metal_renk);
  const etiket = s ? s.etiket : o.metal_renk;
  const r = metalRenk(s);
  return `<span class="metal-rozet"
    style="background:${r.arka};border-color:${r.renk};color:${r.renk};box-shadow:0 1px 5px ${r.renk}40"
    title="Metal: ${etiket}">${etiket}</span>`;
}

/* ── Metal Yönetim Paneli ─────────────────────────────────────── */
async function metalYonetimPaneliRender(){
  const wrap = document.getElementById('metal-yonetim-icerik');
  if(!wrap) return;
  const secenekler = await metalSecenekleriYukle(true);

  const listHtml = secenekler.map((s,i)=>{
    const r = metalRenk(s);
    return `<div class="metal-secenek-item" data-idx="${i}">
      <span style="display:inline-flex;align-items:center;gap:6px">
        <span style="width:12px;height:12px;border-radius:50%;background:${r.arka};border:2px solid ${r.renk};flex-shrink:0"></span>
        ${s.etiket}
      </span>
      <small style="color:var(--t3);font-family:monospace;font-size:9px">${s.deger}</small>
      <button class="metal-secenek-sil" onclick="metalSecenekSil(${i})" title="Sil">×</button>
    </div>`;
  }).join('');

  wrap.innerHTML = `
    <div class="metal-secenekler-list">${listHtml||'<span style="color:var(--t3);font-size:12px">Seçenek yok</span>'}</div>
    <div class="metal-ekle-row" style="flex-wrap:wrap;gap:7px;align-items:flex-end">
      <div style="flex:1;min-width:140px">
        <div style="font-size:10px;color:var(--t3);margin-bottom:3px">Etiket (emoji + ad)</div>
        <input type="text" id="metal-yeni-etiket" placeholder="Örn: 🌹 Rose Gold" maxlength="40">
      </div>
      <div style="min-width:110px">
        <div style="font-size:10px;color:var(--t3);margin-bottom:3px">Anahtar (tek kelime)</div>
        <input type="text" id="metal-yeni-deger" placeholder="Örn: rose_gold" maxlength="30">
      </div>
      <div>
        <div style="font-size:10px;color:var(--t3);margin-bottom:3px">Yazı / Kenarlık</div>
        <input type="color" id="metal-yeni-renk" value="#b45309"
          style="width:44px;height:34px;padding:2px;border:1px solid var(--b2);border-radius:7px;cursor:pointer">
      </div>
      <div>
        <div style="font-size:10px;color:var(--t3);margin-bottom:3px">Arka Plan</div>
        <input type="color" id="metal-yeni-arka" value="#fef9e7"
          style="width:44px;height:34px;padding:2px;border:1px solid var(--b2);border-radius:7px;cursor:pointer">
      </div>
      <button class="btn prime" onclick="metalSecenekEkle()" style="white-space:nowrap;align-self:flex-end">+ Ekle</button>
    </div>`;
}

async function metalSecenekEkle(){
  const etiket = document.getElementById('metal-yeni-etiket')?.value.trim();
  const deger  = document.getElementById('metal-yeni-deger')?.value.trim().toLowerCase().replace(/\s+/g,'_');
  const renk   = document.getElementById('metal-yeni-renk')?.value || '#6b7280';
  const arka   = document.getElementById('metal-yeni-arka')?.value || '#f4f6f8';
  if(!etiket || !deger){ bil('Etiket ve anahtar zorunlu','hata'); return; }
  if(!/^[a-z0-9_]+$/.test(deger)){ bil('Anahtar sadece harf, rakam ve _ içerebilir','hata'); return; }
  const secenekler = await metalSecenekleriYukle();
  if(secenekler.find(s=>s.deger===deger)){ bil('Bu anahtar zaten var: '+deger,'hata'); return; }
  secenekler.push({deger, etiket, renk, arka});
  try {
    await metalSecenekleriKaydet(secenekler);
    bil('Seçenek eklendi ✓');
    metalYonetimPaneliRender();
    metalSeciciRender(metalSecimAl());
  } catch(e) {
    bil('Kayıt hatası: ' + e.message, 'hata');
  }
}

async function metalSecenekSil(idx){
  const secenekler = await metalSecenekleriYukle();
  if(!confirm('"' + (secenekler[idx]?.etiket||'') + '" silinsin mi?')) return;
  secenekler.splice(idx,1);
  try {
    await metalSecenekleriKaydet(secenekler);
    bil('Silindi ✓');
    metalYonetimPaneliRender();
  } catch(e) {
    bil('Silme hatası: ' + e.message, 'hata');
  }
}



/* ════════════════════════════════════════════════════════════════
   METAL SEÇİM ZORUNLU POPUP
   sipKaydet() metal seçilmemişse bu popup'u açar,
   kullanıcı seçer, sonra kayıt devam eder.
   ════════════════════════════════════════════════════════════════ */

let _metalZorunluSonraKaydet = false;

async function metalZorunluAc(){
  const modal = document.getElementById('metal-zorunlu-modal');
  if(!modal) return;

  /* Seçenekleri doldur */
  const secenekler = await metalSecenekleriYukle();
  const wrap = document.getElementById('mzm-secenekler');
  wrap.innerHTML = '';
  secenekler.forEach(s => {
    const r = metalRenk(s);
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'metal-btn';
    btn.dataset.deger = s.deger;
    btn.dataset.renk  = r.renk;
    btn.dataset.arka  = r.arka;
    btn.textContent   = s.etiket;
    btn.style.cssText = 'font-size:14px;padding:10px 18px;border-radius:10px';
    btn.onmouseenter  = function(){
      if(!this.classList.contains('aktif'))
        this.style.cssText = 'font-size:14px;padding:10px 18px;border-radius:10px;border-color:' + r.renk + ';color:' + r.renk;
    };
    btn.onmouseleave = function(){
      if(!this.classList.contains('aktif'))
        this.style.cssText = 'font-size:14px;padding:10px 18px;border-radius:10px';
    };
    btn.onclick = function(){ metalZorunluSec(this); };
    wrap.appendChild(btn);
  });

  /* Devam butonunu devre dışı bırak */
  const devamBtn = document.getElementById('mzm-devam-btn');
  if(devamBtn){ devamBtn.disabled=true; devamBtn.style.opacity='.5'; devamBtn.style.cursor='not-allowed'; }

  _metalZorunluSonraKaydet = true;
  modal.style.display = 'flex';
}

function metalZorunluSec(btn){
  /* Popup içindeki seçimi temizle */
  document.querySelectorAll('#mzm-secenekler .metal-btn').forEach(b=>{
    b.classList.remove('aktif');
    b.style.cssText = 'font-size:14px;padding:10px 18px;border-radius:10px';
  });
  btn.classList.add('aktif');
  const renk = btn.dataset.renk, arka = btn.dataset.arka;
  if(renk && arka)
    btn.style.cssText = 'font-size:14px;padding:10px 18px;border-radius:10px;background:' + arka + ';border-color:' + renk + ';color:' + renk;

  /* Ana formdaki metal seçiciyi de güncelle — metalSecimToggle ile aynı mantık */
  const anaSecici = document.getElementById('sm-metal-secici');
  if(anaSecici){
    anaSecici.querySelectorAll('.metal-btn').forEach(b=>{
      const aktif = b.dataset.deger === btn.dataset.deger;
      b.classList.toggle('aktif', aktif);
      b.style.cssText = aktif && b.dataset.renk
        ? 'background:' + b.dataset.arka + ';border-color:' + b.dataset.renk + ';color:' + b.dataset.renk
        : '';
    });
  }

  const devamBtn = document.getElementById('mzm-devam-btn');
  if(devamBtn){ devamBtn.disabled=false; devamBtn.style.opacity='1'; devamBtn.style.cursor='pointer'; }
}

function metalZorunluDevam(){
  const secili = document.querySelector('#mzm-secenekler .metal-btn.aktif');
  if(!secili){ bil('Lütfen bir konsept rengi seçin','hata'); return; }
  metalZorunluKapat();
  /* Kısa gecikme: modal kapandıktan sonra kaydet */
  setTimeout(sipKaydet, 80);
}

function metalZorunluIptal(){
  metalZorunluKapat();
}

function metalZorunluKapat(){
  const modal = document.getElementById('metal-zorunlu-modal');
  if(modal) modal.style.display = 'none';
  document.body.classList.remove('modal-acik');
  _metalZorunluSonraKaydet = false;
}


/* ════════════════════════════════════════════════════════════════
   SÜTUN GİZLE / GÖSTER SİSTEMİ
   localStorage'da saklanır — sayfa yenilenince hatırlanır.
   ════════════════════════════════════════════════════════════════ */

/* Sütun tanımları — key, başlık, varsayılan görünür mü */
const _SUTUNLAR = [
  {key:'sipno',   ad:'Sipariş No',      varsayilan:true},
  {key:'konsept', ad:'Konsept Rengi',    varsayilan:true},
  {key:'musteri', ad:'Müşteri / Detay',  varsayilan:true},
  {key:'urun',    ad:'Ürün / SVG',       varsayilan:true},
  {key:'durum',   ad:'Öncelik / Durum',  varsayilan:true},
  {key:'asama',   ad:'Aşamalar',         varsayilan:true},
  {key:'not',     ad:'Not',              varsayilan:true},
  {key:'atanan',  ad:'Atanan',           varsayilan:false},
  {key:'islem',   ad:'İşlem',            varsayilan:true},
];

const _SUTUN_LS = 'ky_sutun_gizle_v1';

function sutunDurumuOku(){
  try{ return JSON.parse(localStorage.getItem(_SUTUN_LS)||'{}'); }catch(e){ return {}; }
}

function sutunGorulurMu(key){
  const kayit = sutunDurumuOku();
  if(key in kayit) return !!kayit[key];
  const tanim = _SUTUNLAR.find(s=>s.key===key);
  return tanim ? tanim.varsayilan : true;
}

function sutunDurumuKaydet(key, gorulur){
  const kayit = sutunDurumuOku();
  kayit[key] = gorulur;
  try{ localStorage.setItem(_SUTUN_LS, JSON.stringify(kayit)); }catch(e){}
}

/* Tüm .th-{key} ve .td-{key} elementlerine col-gizli class'ı uygula */
function sutunlariUygula(){
  _SUTUNLAR.forEach(s=>{
    const gorulur = sutunGorulurMu(s.key);
    document.querySelectorAll('.th-'+s.key+', .td-'+s.key).forEach(el=>{
      el.classList.toggle('col-gizli', !gorulur);
    });
  });
}

/* Panel içeriğini render et */
function sutunPanelRender(){
  const liste = document.getElementById('sutun-panel-list');
  if(!liste) return;
  liste.innerHTML = _SUTUNLAR.map(s=>{
    const gorulur = sutunGorulurMu(s.key);
    return `<label class="sutun-panel-item">
      <input type="checkbox" ${gorulur?'checked':''} onchange="sutunToggle('${s.key}',this.checked)">
      <span>${s.ad}</span>
    </label>`;
  }).join('');
}

/* Checkbox değişince */
function sutunToggle(key, gorulur){
  sutunDurumuKaydet(key, gorulur);
  sutunlariUygula();
}

/* Panel aç/kapat */
function sutunPanelToggle(){
  const panel = document.getElementById('sutun-panel');
  if(!panel) return;
  const acik = panel.classList.toggle('ak');
  if(acik) sutunPanelRender();
}

/* Dışarı tıklayınca kapat */
document.addEventListener('click', e=>{
  const wrap = document.getElementById('sutun-panel-wrap');
  if(wrap && !wrap.contains(e.target)){
    document.getElementById('sutun-panel')?.classList.remove('ak');
  }
});

/* renderTbl sonrası sütunları uygula */
(function patchRenderTblForSutun(){
  function doIt(){
    if(typeof renderTbl!=='function' || renderTbl._sutunOk) return;
    const orig = renderTbl;
    window.renderTbl = function(...a){
      orig.apply(this,a);
      sutunlariUygula();
    };
    window.renderTbl._sutunOk = true;
  }
  if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',()=>setTimeout(doIt,700));
  else setTimeout(doIt,700);
})();

/* İlk yüklemede uygula */
document.addEventListener('DOMContentLoaded', ()=>setTimeout(sutunlariUygula, 800));


/* ══ FOLYO BASILDI — Veritabanı ortak tik ══════════════════ */
const _FOLYO_KEY = 'ky_folyo_basildi_v1'; // Eski kayıtları göç ettirmek için korunur

function folyoOku(siparisId){
  return !!(window.kyIsaretler?.folyo?.[String(siparisId)]);
}

async function folyoToggle(siparisId, btn){
  const key = String(siparisId);
  const yeni = !window.kyIsaretler.folyo[key];
  if(yeni) window.kyIsaretler.folyo[key] = 1;
  else delete window.kyIsaretler.folyo[key];
  btn.classList.toggle('basildi', yeni);
  btn.innerHTML = yeni ? '✂️ Folyo Basıldı' : '⬜ Folyo Basılmadı';
  await kyIsaretKaydet(siparisId, 'folyo_basildi', yeni ? 1 : 0);
}
function folyoBasildiHtml(o){
  const basildi = folyoOku(o.id);
  return `<button class="folyo-btn${basildi?' basildi':''}"
    onclick="folyoToggle(${o.id},this)"
    title="${basildi?'Basıldı — geri almak için tıkla':'Folyo basılınca tıkla'}">
    ${basildi?'✂️ Folyo Basıldı':'⬜ Folyo Basılmadı'}
  </button>`;
}
/* ══════════════════════════════════════════════════════════════ */


/* ── Üretim şablon boş uyarısı ───────────────────────────────── */
let _uretimSablonUyariResolve = null;

async function uretimSablonUyarisiGoster(){
  // Popup'ta şablon listesini doldur
  const liste = document.getElementById('usm-sablon-listesi');
  const kaydetBtn = document.getElementById('usm-kaydet-btn');
  if(liste){
    // uretim_sablonlari tablosundan şablonları yükle (SVG üretim şablonları)
    if(!_tsv.sablonlar) await tsvSablonlarYukle();
    const uretimSablonlar = (_tsv.sablonlar || []).filter(s => s.active !== false);
    liste.innerHTML = uretimSablonlar.map(s =>
      `<label style="display:inline-flex;align-items:center;gap:6px;padding:6px 12px;
        border:1.5px solid var(--b2);border-radius:8px;cursor:pointer;font-size:13px;
        font-weight:600;background:var(--s1);user-select:none">
        <input type="checkbox" class="usm-cb" value="${s.id}"
          style="width:14px;height:14px;accent-color:var(--acc)"
          onchange="usmCheckDegisti()">
        ${s.icon||''} ${s.name||s.id}
      </label>`
    ).join('');
  }
  if(kaydetBtn) kaydetBtn.style.display = 'none';

  return new Promise(resolve => {
    _uretimSablonUyariResolve = resolve;
    document.getElementById('uretim-sablon-uyari-modal').style.display = 'flex';
  });
}

function usmCheckDegisti(){
  const secili = document.querySelectorAll('.usm-cb:checked').length;
  const btn = document.getElementById('usm-kaydet-btn');
  if(btn) btn.style.display = secili ? 'inline-flex' : 'none';
}

function uretimSablonSecKaydet(){
  // Seçilen şablonları ana formdaki checkbox'lara yansıt
  const seciliIds = [...document.querySelectorAll('.usm-cb:checked')].map(cb=>String(cb.value));
  window.__ky_popup_secili_uretim_sablonlari = seciliIds.slice();

  document.querySelectorAll('.uretim-sablon-cb').forEach(cb=>{
    cb.checked = seciliIds.includes(String(cb.value));
  });

  document.getElementById('uretim-sablon-uyari-modal').style.display = 'none';
  if(_uretimSablonUyariResolve){ _uretimSablonUyariResolve(true); _uretimSablonUyariResolve=null; }
}

function uretimSablonUyarisiCevap(devam){
  document.getElementById('uretim-sablon-uyari-modal').style.display = 'none';
  document.body.classList.remove('modal-acik');
  if(_uretimSablonUyariResolve){ _uretimSablonUyariResolve(devam); _uretimSablonUyariResolve=null; }
}

async function kulYukle(){const d=await apiFetch('GET','api/kullanicilar.php');if(Array.isArray(d)){kullanicilar=d;const fpP=document.getElementById('fp-personel');const smA=document.getElementById('sm-atanan');if(fpP)fpP.innerHTML='<option value="">Tümü</option>'+kullanicilar.filter(u=>u.aktif).map(u=>`<option value="${u.id}">${esc(u.ad_soyad||u.kullanici_adi)}</option>`).join('');if(smA)smA.innerHTML='<option value="">Atanmadı</option>'+kullanicilar.filter(u=>u.aktif).map(u=>`<option value="${u.id}">${esc(u.ad_soyad||u.kullanici_adi)}</option>`).join('');renderKullanicilar();}}

function kyPanelsApply(){
  localStorage.removeItem('kyAdminSagPanelGizli');
  const todoHidden = localStorage.getItem('kyAdminTodoGizli') === '1';
  const payHidden  = localStorage.getItem('kyAdminPayGizli') === '1';

  document.body.classList.toggle('ky-todo-hidden', todoHidden);
  document.body.classList.toggle('ky-pay-hidden', payHidden);

  const todoBtn = document.getElementById('ky-top-todo-btn');
  const payBtn  = document.getElementById('ky-top-pay-btn');

  if(todoBtn){
    todoBtn.textContent = todoHidden ? '📝 Yapılacaklar: Kapalı' : '📝 Yapılacaklar: Açık';
    todoBtn.classList.toggle('ky-off', todoHidden);
  }
  if(payBtn){
    payBtn.textContent = payHidden ? '💰 Ödeme Planı: Kapalı' : '💰 Ödeme Planı: Açık';
    payBtn.classList.toggle('ky-off', payHidden);
  }
}
function kyPanelToggle(panel){
  if(panel === 'todo'){
    const yeni = localStorage.getItem('kyAdminTodoGizli') === '1' ? '0' : '1';
    localStorage.setItem('kyAdminTodoGizli', yeni);
  }
  if(panel === 'pay'){
    const yeni = localStorage.getItem('kyAdminPayGizli') === '1' ? '0' : '1';
    localStorage.setItem('kyAdminPayGizli', yeni);
  }
  kyPanelsApply();
}
document.addEventListener('DOMContentLoaded', kyPanelsApply);

async function init(){durumlar=await getDurumlar();sablonlar=await getSablonlar();urunTipiCheckboxRender();const fpD=document.getElementById('fp-durum');if(fpD){fpD.innerHTML='<option value="">Tümü (Aktif)</option><option value="arsiv">Arşiv</option>'+durumlar.map(d=>`<option value="${d.id}">${d.ikon} ${d.ad}</option>`).join('')}await metalSecenekleriYukle();konseptSelectRender();await yukle();todoYukle();yaklasanOdemeYukle();adminSesButonGuncelle();kyBildirimPanoBaslat();bildirimKontrol();}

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
function gecikmeGunGet(id){
  return parseInt(window.kyIsaretler?.gecikme?.[String(id)] || 2, 10) || 2;
}
function gecikmeGunSet(id,val){
  let v = parseInt(val,10);
  if(!v || v < 1) v = 2;
  window.kyIsaretler.gecikme[String(id)] = v;
  kyIsaretKaydet(id, 'gecikme_gun', v);
  renderTbl();
}function gecikmeAyarHtml(o){
  const v = gecikmeGunGet(o.id);
  return `<div class="gecikme-ayar" title="Bu sipariş kaç gün sonra gecikme uyarısı versin?">
    ⏱️ <input type="number" min="1" value="${v}" onclick="event.stopPropagation()" onchange="gecikmeGunSet(${o.id},this.value)"> gün
  </div>`;
}
function beklemedeBadge(o){
  return siparisBeklemedeMi(o) ? '<div class="gecikme-bekle-badge">⏸️ Beklemede</div>' : '';
}
function siparisGecikenMi(o){ return !siparisBeklemedeMi(o) && siparisYasGun(o) >= gecikmeGunGet(o.id) && !siparisHazirMi(o); }
function siparisCokGecikenMi(o){ return siparisGecikenMi(o) && siparisYasGun(o) >= (gecikmeGunGet(o.id) * 2); }
function siparisGecikmeSirala(arr){
  return [...arr].sort((a,b)=>{
    const ba = siparisBeklemedeMi(a) ? 1 : 0;
    const bb = siparisBeklemedeMi(b) ? 1 : 0;
    if(ba !== bb) return ba - bb;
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


function adminSesButonGuncelle(){
  const b=document.getElementById('admin-sound-btn'); if(!b) return;
  b.textContent = adminSesAktif ? '🔔 Ses Açık' : '🔕 Sesi Aç';
  b.classList.toggle('btn-sound-on', adminSesAktif);
  b.classList.toggle('btn-sound-off', !adminSesAktif);
}
async function adminBildirimSesiAc(){
  try{
    if(!adminAudioCtx) adminAudioCtx = new (window.AudioContext||window.webkitAudioContext)();
    if(adminAudioCtx.state==='suspended') await adminAudioCtx.resume();
    adminSesAktif = !adminSesAktif;
    localStorage.setItem('adminBildirimSes', adminSesAktif?'1':'0');
    adminSesButonGuncelle();
    if(adminSesAktif){ adminBildirimSesCal('test'); bil('Sesli bildirim açıldı 🔔'); }
    else bil('Sesli bildirim kapatıldı');
  }catch(e){ bil('Tarayıcı sesi başlatamadı. Sayfaya bir kez tıklayıp tekrar deneyin.','hata'); }
}
function adminBildirimSesCal(tip){
  if(!adminSesAktif) return;
  try{
    // TEK SES MERKEZI: Bildirim/not sesleri artik KYH ses ayar modulunden calar.
    // Eski motivasyon/admin oscillator sesi ile yeni ayar paneli sesi birbirine karismasin diye
    // burada dogrudan dahili frekans uretmek yerine merkezi oynaticiya yonlendiriyoruz.
    const sesTipi = (tip === 'not') ? 'note' : 'normal';
    if(typeof window.kyhPlaySound === 'function'){
      window.kyhPlaySound(sesTipi);
      return;
    }
    if(typeof window.playSound === 'function'){
      window.playSound(sesTipi);
      return;
    }
    // Merkezi modul yuklenmemisse sessiz kalmasin diye cok kisa acil yedek bip.
    if(!adminAudioCtx) adminAudioCtx = new (window.AudioContext||window.webkitAudioContext)();
    const ctx=adminAudioCtx;
    if(ctx.state==='suspended') ctx.resume();
    const osc=ctx.createOscillator();
    const gain=ctx.createGain();
    osc.type='sine';
    osc.frequency.value = sesTipi === 'note' ? 880 : 520;
    gain.gain.setValueAtTime(0.0001, ctx.currentTime);
    gain.gain.exponentialRampToValueAtTime(0.14, ctx.currentTime+0.02);
    gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime+0.22);
    osc.connect(gain); gain.connect(ctx.destination);
    osc.start(); osc.stop(ctx.currentTime+0.24);
  }catch(e){}
}

function bildirimParcala(b){
  const m=String(b.mesaj||''), out={islem:'',siparis:b.siparis_no||'',musteri:b.musteri_adi||'',urun:b.urun_tipi||'',detay:'',not:'',personel:b.olusturan||''};
  m.split('|').forEach(p=>{
    const x=p.trim(); if(!x.includes(':')) return;
    const k=x.split(':')[0].trim().toLowerCase();
    const v=x.substring(x.indexOf(':')+1).trim();
    if(k==='işlem'||k==='islem') out.islem=v;
    else if(k==='sipariş'||k==='siparis') out.siparis=v.replace(/^#/,'');
    else if(k==='müşteri'||k==='musteri') out.musteri=v;
    else if(k==='ürün'||k==='urun') out.urun=v;
    else if(k==='detay') out.detay=v;
    else if(k==='not') out.not=v;
    else if(k==='personel') out.personel=v;
  });
  if(!out.islem) out.islem=m;
  return out;
}
function bildirimKisaMetin(b){
  const x=bildirimParcala(b);
  return `${x.personel||'Personel'} → ${x.islem}${x.siparis?' | #'+x.siparis:''}${x.musteri?' | '+x.musteri:''}${x.not?' | Not: '+x.not:(x.detay?' | '+x.detay:'')}`;
}
function bildirimPopupHtml(b){
  const x=bildirimParcala(b);
  return `<div class="admin-alert-lines">
    <div><strong>👤 Personel</strong><span>${esc(x.personel||'-')}</span></div>
    <div><strong>📦 Sipariş</strong><span>${esc(x.siparis?('#'+x.siparis):'-')}</span></div>
    ${x.musteri?`<div><strong>🧾 Müşteri</strong><span>${esc(x.musteri)}</span></div>`:''}
    ${x.urun?`<div><strong>🎁 Ürün</strong><span>${esc(x.urun)}</span></div>`:''}
    <div><strong>⚙️ İşlem</strong><span>${esc(x.islem||'-')}</span></div>
    ${x.not?`<div><strong>📝 Not</strong><span>${esc(x.not)}</span></div>`:''}
    ${(!x.not&&x.detay)?`<div><strong>📝 Detay</strong><span>${esc(x.detay)}</span></div>`:''}
  </div>`;
}

async function siparisTimelineYukle(id){
  const wrap=document.getElementById('sip-timeline-wrap');
  const box=document.getElementById('sip-timeline');
  if(!wrap||!box||!id) return;
  wrap.style.display='block';
  box.innerHTML='<div class="sip-timeline-empty">Geçmiş yükleniyor...</div>';
  try{
    const d=await apiFetch('GET','api/siparis_gecmis.php?id='+encodeURIComponent(id));
    if(!Array.isArray(d)||!d.length){
      box.innerHTML='<div class="sip-timeline-empty">Bu sipariş için henüz işlem geçmişi yok.</div>';
      return;
    }
    const alanAd={notlar:'Sipariş notu güncellendi',durum_id:'Durum değişti',oncelik:'Öncelik değişti',atanan_kullanici_id:'Personel ataması değişti',detaylar:'Detaylar güncellendi',uyari_notu:'Uyarı notu güncellendi',adimlar:'Üretim aşaması değişti',musteri_adi:'Müşteri bilgisi güncellendi',urun_tipi:'Ürün tipi değişti'};
    box.innerHTML=d.map((g,idx)=>{
      const alan=g.degisen_alan||g.islem||'İşlem';
      const baslik=alanAd[alan]||alan;
      const kim=g.kullanici_adi||g.kullanici||'-';
      const tarih=g.tarih||'';
      let detay='';
      if(g.yeni_deger!==undefined && g.yeni_deger!==null && String(g.yeni_deger)!==''){
        detay='Yeni: '+String(g.yeni_deger);
      }else if(g.eski_deger!==undefined && g.eski_deger!==null && String(g.eski_deger)!==''){
        detay='Önceki: '+String(g.eski_deger);
      }
      return `<div class="sip-timeline-item">
        <div class="sip-timeline-dot">${idx+1}</div>
        <div class="sip-timeline-card">
          <div class="sip-timeline-top"><span>${esc(kim)}</span><span>${esc(tarih)}</span></div>
          <div class="sip-timeline-action">${esc(baslik)}</div>
          ${detay?`<div class="sip-timeline-detail">${esc(detay)}</div>`:''}
        </div>
      </div>`;
    }).join('');
  }catch(e){
    box.innerHTML='<div class="sip-timeline-empty">Geçmiş yüklenemedi.</div>';
  }
}

async function siparisBildirimAc(b){
  const id=b && (b.siparis_id||b.id);
  if(!id) return;
  let o=siparisler.find(x=>String(x.id)===String(id));
  if(!o){
    try{
      const d=await apiFetch('GET','api/siparisler.php?id='+encodeURIComponent(id));
      if(Array.isArray(d)&&d.length){
        o=d[0];
        siparisler=siparisler.filter(x=>String(x.id)!==String(o.id));
        siparisler.unshift(o);
      }
    }catch(e){}
  }
  if(siparisler.find(x=>String(x.id)===String(id))){
    sipDuzenle(id);
    setTimeout(()=>siparisTimelineYukle(id),250);
  }else{
    bil('Sipariş bulunamadı veya arşivde olabilir','hata');
  }
}

const KY_BP_KEY='kyAdminBildirimPano_v1';
const KY_BP_REMOVED_KEY='kyAdminBildirimPanoKaldirilan_v1';
let kyBildirimPano=[];
let kyBildirimPanoKaldirilan=[];
let kyBildirimPanoFiltre='tum';
const KY_NOTE_ALERT_KEY='kyAdminNoteAlerts_v1';
let kyNoteAlerts={};
function kyNoteAlertsYukle(){try{kyNoteAlerts=JSON.parse(localStorage.getItem(KY_NOTE_ALERT_KEY)||'{}')||{};}catch(e){kyNoteAlerts={};}}
function kyNoteAlertsKaydet(){try{localStorage.setItem(KY_NOTE_ALERT_KEY,JSON.stringify(kyNoteAlerts));}catch(e){}}
function kyNoteAlarmVar(id){return !!(id && kyNoteAlerts[String(id)]);}
function kyNoteAlarmEkle(b){
  if(!b||!b.siparis_id) return;
  const x=bildirimParcala(b);
  kyNoteAlerts[String(b.siparis_id)]={tarih:b.tarih||new Date().toISOString(),not:x.not||x.detay||b.mesaj||'',bildirim_id:b.id||''};
  kyNoteAlertsKaydet();
}
function kyNoteAlarmKaldir(id, sessiz=false, yenidenCiz=true){
  if(!id) return;
  if(kyNoteAlerts[String(id)]){delete kyNoteAlerts[String(id)];kyNoteAlertsKaydet();if(yenidenCiz) renderTbl();if(!sessiz) bil('Not alarmı görüldü olarak kapatıldı ✓');}
}
const KY_BP_FILTERS=[
  {key:'tum',ad:'Tümü',ikon:'🔔'},
  {key:'not',ad:'Not',ikon:'📝'},
  {key:'asama',ad:'Aşama',ikon:'⚙️'},
  {key:'durum',ad:'Durum',ikon:'📌'},
  {key:'gonderildi',ad:'Kargo',ikon:'🚚'},
  {key:'yeni',ad:'Yeni',ikon:'✨'},
  {key:'diger',ad:'Diğer',ikon:'•'}
];
function kyBildirimKey(b){return String((b&&b.id)?b.id:((b&&b.tarih)||'')+'|'+((b&&b.mesaj)||''));}
function kyBildirimPanoKaydet(){try{localStorage.setItem(KY_BP_KEY,JSON.stringify(kyBildirimPano.slice(0,80)));localStorage.setItem(KY_BP_REMOVED_KEY,JSON.stringify(kyBildirimPanoKaldirilan.slice(0,300)));}catch(e){}}
function kyBildirimPanoBaslat(){
  kyNoteAlertsYukle();
  try{kyBildirimPano=JSON.parse(localStorage.getItem(KY_BP_KEY)||'[]')||[];}catch(e){kyBildirimPano=[];}
  try{kyBildirimPanoKaldirilan=JSON.parse(localStorage.getItem(KY_BP_REMOVED_KEY)||'[]')||[];}catch(e){kyBildirimPanoKaldirilan=[];}
  try{kyBildirimPanoFiltre=localStorage.getItem('kyAdminBildirimPanoFiltre')||'tum';}catch(e){kyBildirimPanoFiltre='tum';}
  if(!KY_BP_FILTERS.some(f=>f.key===kyBildirimPanoFiltre)) kyBildirimPanoFiltre='tum';
  kyBildirimPanoRender();
  kyBildirimPanoSunucudanYukle();
}
async function kyBildirimPanoSunucudanYukle(){
  try{const d=await apiFetch('GET','api/bildirimler.php?panel=1');if(Array.isArray(d)&&d.length) kyBildirimPanoEkle(d,false);}catch(e){}
}
function kyBildirimPanoEkle(liste, parlat=true){
  const gelen=Array.isArray(liste)?liste:[liste];
  let degisti=false;
  gelen.slice().reverse().forEach(b=>{
    const key=kyBildirimKey(b);
    if(!key||kyBildirimPanoKaldirilan.includes(key)) return;
    if(kyBildirimPano.some(x=>kyBildirimKey(x)===key)) return;
    if(kyBildirimTipGrup(b)==='not') kyNoteAlarmEkle(b);
    kyBildirimPano.unshift(b); degisti=true;
  });
  if(degisti){kyBildirimPano=kyBildirimPano.slice(0,80);kyBildirimPanoKaydet();kyBildirimPanoRender(parlat);}
}
function kyBildirimTipGrup(b){
  const tip=String((b&&b.tip)||'yeni').toLowerCase();
  const metin=String((b&&b.mesaj)||'').toLocaleLowerCase('tr-TR');
  if(tip.includes('not')||metin.includes('not:')||metin.includes('not ')) return 'not';
  if(tip.includes('asama')||tip.includes('aşama')||metin.includes('aşama')||metin.includes('asama')) return 'asama';
  if(tip.includes('durum')||metin.includes('durum')) return 'durum';
  if(tip.includes('gonderildi')||tip.includes('gönderildi')||metin.includes('kargo')||metin.includes('gönderildi')||metin.includes('gonderildi')) return 'gonderildi';
  if(tip.includes('yeni')||metin.includes('yeni')) return 'yeni';
  return 'diger';
}
function kyBildirimPanoFiltrele(key){
  kyBildirimPanoFiltre=key||'tum';
  try{localStorage.setItem('kyAdminBildirimPanoFiltre',kyBildirimPanoFiltre);}catch(e){}
  kyBildirimPanoRender(false);
}
function kyBildirimPanoFiltreRender(){
  const box=document.getElementById('ky-bp-filters'); if(!box) return;
  const say={tum:kyBildirimPano.length,not:0,asama:0,durum:0,gonderildi:0,yeni:0,diger:0};
  kyBildirimPano.forEach(b=>{const g=kyBildirimTipGrup(b); say[g]=(say[g]||0)+1;});
  box.innerHTML=KY_BP_FILTERS.map(f=>`<button type="button" class="ky-bp-filter ${kyBildirimPanoFiltre===f.key?'ak':''}" onclick="kyBildirimPanoFiltrele('${f.key}')">${f.ikon} ${f.ad} <span class="sayi">${say[f.key]||0}</span></button>`).join('');
}
function kyBildirimPanoRender(parlat=false){
  const list=document.getElementById('ky-bp-list'), count=document.getElementById('ky-bp-count'), btnSay=document.getElementById('ky-bildirim-pano-say'), btn=document.getElementById('ky-bildirim-pano-btn');
  if(count) count.textContent=kyBildirimPano.length;
  if(btnSay) btnSay.textContent=kyBildirimPano.length;
  if(btn) btn.classList.toggle('prime',kyBildirimPano.length>0);
  kyBildirimPanoFiltreRender();
  if(!list) return;
  if(!kyBildirimPano.length){list.innerHTML='<div class="ky-bp-empty">Henüz bildirim yok.</div>';return;}
  const gorunen=kyBildirimPano.filter(b=>kyBildirimPanoFiltre==='tum'||kyBildirimTipGrup(b)===kyBildirimPanoFiltre);
  if(!gorunen.length){list.innerHTML='<div class="ky-bp-empty">Bu filtrede bildirim yok.</div>';return;}
  list.innerHTML=gorunen.map(b=>{
    const key=esc(kyBildirimKey(b));
    const tip=esc(b.tip||'yeni');
    let saat='';
    try{saat=new Date(String(b.tarih||'').replace(' ','T')).toLocaleString('tr-TR',{day:'2-digit',month:'2-digit',hour:'2-digit',minute:'2-digit'});}catch(e){saat=b.tarih||'';}
    return `<div class="ky-bp-item" data-key="${key}">
      <div class="ky-bp-main" onclick='kyBildirimPanoAc(${JSON.stringify(kyBildirimKey(b))})'>
        <div class="ky-bp-line"><span class="ky-bp-dot ${tip}"></span>${esc(bildirimKisaMetin(b))}</div>
        <div class="ky-bp-meta">${esc(saat)}</div>
      </div>
      <button type="button" class="ky-bp-remove" onclick='kyBildirimPanoKaldir(${JSON.stringify(kyBildirimKey(b))})' title="Panodan kaldır">×</button>
    </div>`;
  }).join('');
  const pano=document.getElementById('ky-bildirim-pano');
  if(parlat&&pano&&pano.classList.contains('ak')){pano.classList.add('ky-bp-pulse');setTimeout(()=>pano.classList.remove('ky-bp-pulse'),1700);}
}
function kyBildirimPanoToggle(force){
  const pano=document.getElementById('ky-bildirim-pano'); if(!pano) return;
  const ac = typeof force==='boolean' ? force : !pano.classList.contains('ak');
  pano.classList.toggle('ak',ac);
  localStorage.setItem('kyAdminBildirimPanoAcik',ac?'1':'0');
}
function kyBildirimPanoKaldir(key){
  kyBildirimPano=kyBildirimPano.filter(b=>kyBildirimKey(b)!==key);
  if(!kyBildirimPanoKaldirilan.includes(key)) kyBildirimPanoKaldirilan.unshift(key);
  kyBildirimPanoKaydet(); kyBildirimPanoRender();
}
function kyBildirimPanoAc(key){
  const b=kyBildirimPano.find(x=>kyBildirimKey(x)===key);
  if(b&&b.siparis_id) siparisBildirimAc(b);
}
document.addEventListener('DOMContentLoaded',()=>{if(localStorage.getItem('kyAdminBildirimPanoAcik')==='1') kyBildirimPanoToggle(true);});

function adminBildirimPopup(bildirim, tip){
  const pop=document.getElementById('admin-alert-pop');
  const txt=document.getElementById('admin-alert-pop-text');
  if(!pop||!txt) return;
  const bObj=typeof bildirim==="object"?bildirim:{mesaj:bildirim,tip};
  txt.innerHTML=bildirimPopupHtml(bObj);
  pop.onclick=bObj.siparis_id?()=>siparisBildirimAc(bObj):null;
  pop.title=bObj.siparis_id?'Siparişi açmak için tıkla':'';
  pop.classList.add('show');
  clearTimeout(pop._t); pop._t=setTimeout(()=>pop.classList.remove('show'),5200);
}
function adminBaslikUyar(mesaj){
  const eski=document.title;
  let n=0;
  clearInterval(adminTitleTimer);
  adminTitleTimer=setInterval(()=>{ document.title = (++n%2 ? '🔔 Yeni işlem!' : eski); if(n>8){clearInterval(adminTitleTimer);document.title=eski;} },700);
}

async function bildirimKontrol(){
  try{
    const d=await apiFetch('GET','api/bildirimler.php?son='+encodeURIComponent(sonBildirimTarih));
    if(Array.isArray(d)&&d.length>0){
      kyBildirimPanoEkle(d,true);
      const son=d[0], banner=document.getElementById('notif-banner');
      document.getElementById('ndot').className='ndot '+son.tip;
      document.getElementById('ntxt').innerHTML='<span class="notif-detail">'+esc(bildirimKisaMetin(son))+'</span>';
      const t=new Date(son.tarih);
      document.getElementById('nzaman').textContent=t.toLocaleTimeString('tr-TR',{hour:'2-digit',minute:'2-digit'});
      banner.onclick=son.siparis_id?()=>siparisBildirimAc(son):null;
      banner.title=son.siparis_id?'Siparişi açmak için tıkla':'';
      banner.classList.toggle('tiklanabilir',!!son.siparis_id);
      banner.classList.add('ak','sound-pulse');
      clearTimeout(banner._t);
      banner._t=setTimeout(()=>banner.classList.remove('ak','sound-pulse'),6500);

      // İlk açılışta eski bildirime ses çalma. Sonraki tüm personel/admin işlemlerinde çal.
      if(adminBildirimBooted){
        adminBildirimSesCal(kyBildirimTipGrup(son));
        adminBildirimPopup(son, son.tip);
        adminBaslikUyar(son.mesaj);
      }
      adminBildirimBooted=true;
      sonBildirimTarih=d[0].tarih;
      localStorage.setItem('adminSonBildirimTarih', sonBildirimTarih);
      if(aktifSekme==='siparisler') yukle();
    }else{
      adminBildirimBooted=true;
    }
  }catch(e){}
  setTimeout(bildirimKontrol,2500);
}
let tumAktifSiparisler=[];
function siparisHazirMi(o){
  const d=getDurum(o.durum_id);
  const ad=String((d&&d.ad)||o.durum_ad||'').toLocaleLowerCase('tr-TR').trim();
  return ad==='hazır' || ad==='hazir' || Number(o.durum_id)===3;
}


function kargoModalAc(){
  const m=document.getElementById('ky-kargo-modal');
  const f=document.getElementById('ky-kargo-frame');
  if(!m||!f) return;
  if(!f.dataset.loaded){f.src='kargo.php?embed=1'; f.dataset.loaded='1';}
  m.classList.add('ak');
  document.body.classList.add('ky-modal-open');
}
function kargoModalKapat(){
  const m=document.getElementById('ky-kargo-modal');
  if(m) m.classList.remove('ak');
  document.body.classList.remove('ky-modal-open');
  if(typeof yukle==='function') yukle();
}
function kargoModalYenile(){
  const f=document.getElementById('ky-kargo-frame');
  if(f && f.contentWindow) f.contentWindow.location.reload();
}
window.addEventListener('message',function(e){
  if(e && e.data && e.data.type==='kargo-updated'){
    if(typeof yukle==='function') yukle();
    if(typeof kargoPanelGuncelle==='function') kargoPanelGuncelle();
  }
});

function kargoPanelToggle(){const w=document.getElementById('kargo-quick-wrap');if(w)w.classList.toggle('ak')}
function kargoPanelGuncelle(){
  const arr=(Array.isArray(tumAktifSiparisler)?tumAktifSiparisler:[]).filter(o=>siparisHazirMi(o));
  const countEl=document.getElementById('kargo-quick-count');
  if(countEl) countEl.textContent=arr.length;
  const list=document.getElementById('kargo-quick-list');
  if(!list) return;
  if(!arr.length){list.innerHTML='<div class="kqp-empty">Şu an kargo kuyruğunda hazır ürün yok.</div>';return;}
  const sirali=[...arr].sort((a,b)=>String(a.teslim_tarihi||a.olusturma_tarihi||'').localeCompare(String(b.teslim_tarihi||b.olusturma_tarihi||''))).slice(0,8);
  list.innerHTML=sirali.map(o=>{
    const det=parseDetay(o.detaylar||'');
    const ad=esc(kyKargoCiftAdi(o)||'İsimsiz sipariş');
    const urun=esc(urunGorunen(o));
    const no=esc(o.siparis_no||('#'+o.id));
    const tarih=esc(det.tarih||o.teslim_tarihi||o.olusturma_tarihi||'');
    return `<a class="kqp-item" href="javascript:void(0)" onclick="kargoModalAc();return false;"><div><div class="kqp-name">${ad}</div><div class="kqp-meta">${no} • ${urun}</div></div><div class="kqp-date">${tarih}</div></a>`;
  }).join('') + (arr.length>8?`<div class="kqp-empty">+${arr.length-8} hazır sipariş daha var. Tam ekranı aç.</div>`:'');
}

async function yukle(){let url='api/siparisler.php?filtre=aktif';const f=aktifFiltre;if(f.durum_id==='arsiv')url='api/siparisler.php?filtre=arsiv';else if(f.durum_id)url='api/siparisler.php?filtre='+f.durum_id;if(f.oncelik)url+='&oncelik='+f.oncelik;if(f.uyari)url+='&uyari=1';if(f.benimkiler)url+='&benimkiler=1';if(f.tarih_bas)url+='&tarih_bas='+f.tarih_bas;if(f.tarih_bit)url+='&tarih_bit='+f.tarih_bit;const d=await apiFetch('GET',url);if(Array.isArray(d)){
    await kyLocalStorageGocEttir();
    await kyIsaretleriYukle(d.map(o=>o.id));
    tumAktifSiparisler=d;
    urunFiltreListesiGuncelle(d);
    const konseptFiltreli = konseptFiltreUygula(d);
    const folyoFiltreli = folyoFiltreUygula(konseptFiltreli);
    const urunFiltreli = urunTipiFiltreUygula(folyoFiltreli);
    const anaListe = (!f.durum_id && aktifSekme==='siparisler') ? urunFiltreli.filter(o=>!siparisHazirMi(o)) : urunFiltreli;
    siparisler=siparisGecikmeSirala(anaListe);
    try{ renderTbl(); }catch(e){ console.error('renderTbl hatası:',e); }
    updateStats(tumAktifSiparisler);
    setTimeout(async()=>{
      try{
        if(typeof _tsv!=='undefined'&&!_tsv.sablonlar&&typeof tsvSablonlarYukle==='function')
          await tsvSablonlarYukle();
        await svgDurumTopluGetir(siparisler.map(o=>o.id));
        renderTbl();
      }catch(e){ console.warn('SVG durum yükleme hatası:',e.message); }
    }, 100);
  }}
function updateStats(kaynak){const arr=Array.isArray(kaynak)?kaynak:siparisler;document.getElementById('st-toplam').textContent=siparisler.length;document.getElementById('st-acil').textContent=siparisler.filter(o=>o.oncelik==='acil'||o.oncelik==='cok_acil').length;const ge=document.getElementById('st-geciken');if(ge)ge.textContent=siparisler.filter(siparisGecikenMi).length;document.getElementById('st-uyarili').textContent=siparisler.filter(o=>o.uyari_notu&&o.uyari_notu.trim()).length;document.getElementById('st-hazir').textContent=arr.filter(o=>siparisHazirMi(o)).length;kargoPanelGuncelle()}
async function durumDegisIste(sipId,durumId){const d=getDurum(durumId);if(d&&d.listeden_dus){dBkl={sipId,durumId};document.getElementById('dconf-modal').style.display='flex';return}const s=siparisler.find(x=>x.id==sipId);if(s){s.durum_id=durumId;renderTbl()}await apiFetch('PUT','api/siparisler.php',{id:sipId,durum_id:parseInt(durumId)})}
function dconfIptal(){document.getElementById('dconf-modal').style.display='none';dBkl=null;yukle()}
async function dconfOnayla(){if(!dBkl)return;document.getElementById('dconf-modal').style.display='none';await apiFetch('PUT','api/siparisler.php',{id:dBkl.sipId,durum_id:parseInt(dBkl.durumId)});dBkl=null;yukle()}
async function adimToggle(sipId,stepId){const sip=siparisler.find(x=>x.id==sipId);const simdiki=!!(sip&&sip.adimlar&&sip.adimlar[stepId]);const yeni=!simdiki;const r=await apiFetch('PUT','api/siparisler.php',{id:sipId,adimlar:{[stepId]:yeni},tum_asamalar:sip?kyAsamaListesi(sip).map(a=>a.id):undefined});if(r.hata){bil(r.hata,'hata');return;}if(sip){if(!sip.adimlar)sip.adimlar={};sip.adimlar[stepId]=yeni;if(!sip.adim_kullanici)sip.adim_kullanici={};sip.adim_kullanici[stepId]=yeni?SESS.kadi:null}renderTbl();setTimeout(yukle,150)}
async function oncelikDegis(id,onc){const s=siparisler.find(x=>x.id==id);if(s)s.oncelik=onc;await apiFetch('PUT','api/siparisler.php',{id,oncelik:onc});yukle()}
async function atanDegis(id,uid){await apiFetch('PUT','api/siparisler.php',{id,atanan_kullanici_id:uid?parseInt(uid):null})}
function notDegis(id,val){clearTimeout(misT[id]);misT[id]=setTimeout(()=>apiFetch('PUT','api/siparisler.php',{id,notlar:val}),900);kyNoteAlarmKaldir(id,true,false);const tr=document.querySelector('tr[data-sipid="'+id+'"]');if(tr)tr.classList.remove('ky-note-alert');const alarmBox=tr?tr.querySelector('.ky-note-alert-box'):null;if(alarmBox)alarmBox.remove();const ta=document.querySelector('.not-ta[data-id="'+id+'"]');if(ta)ta.classList.toggle('dolu',!!(val&&val.trim()))}
let silBkl = null;

function sipSil(id) {
  const sip = siparisler.find(x => x.id == id);
  const bilgi = sip ? `${sip.siparis_no} — ${sip.musteri_adi || ''}` : `ID: ${id}`;
  silBkl = id;
  document.getElementById('sil-modal-txt').textContent = `"${bilgi}" siparişi kalıcı olarak silinecek. Bu işlem geri alınamaz.`;
  document.getElementById('sil-onay-cb').checked = false;
  document.getElementById('sil-onayla-btn').classList.add('sil-btn-disabled');
  document.getElementById('sil-modal').style.display = 'flex';
}

function silOnayToggle() {
  const cb = document.getElementById('sil-onay-cb');
  const btn = document.getElementById('sil-onayla-btn');
  cb.checked = !cb.checked;
  btn.classList.toggle('sil-btn-disabled', !cb.checked);
}

function silIptal() {
  document.getElementById('sil-modal').style.display = 'none';
  document.getElementById('sil-onay-cb').checked = false;
  document.getElementById('sil-onayla-btn').classList.add('sil-btn-disabled');
  silBkl = null;
}

async function silOnayla() {
  if (!silBkl || !document.getElementById('sil-onay-cb').checked) return;
  document.getElementById('sil-modal').style.display = 'none';
  await apiFetch('DELETE', 'api/siparisler.php?id=' + silBkl);
  silBkl = null;
  yukle();
  bil('Sipariş silindi');
}
function gIste(id,sn,ma){gBkl=id;document.getElementById('conf-txt').textContent=`${sn} — ${ma} siparişi teslim edildi olarak arşive taşınacak.`;document.getElementById('conf-modal').style.display='flex'}
function confIptal(){document.getElementById('conf-modal').style.display='none';gBkl=null}
async function confOnayla(){if(!gBkl)return;document.getElementById('conf-modal').style.display='none';await apiFetch('PUT','api/siparisler.php',{id:gBkl,gonder_onayli:true});gBkl=null;yukle();bil('✓ Arşive taşındı')}

function renderTbl(){const tbody=document.getElementById('tbody');if(!tbody)return;if(!siparisler.length){tbody.innerHTML='<tr><td colspan="10" class="yukluyor">sipariş bulunamadı</td></tr>';return;}tbody.innerHTML=siparisler.map(o=>{const steps=kyAsamaListesi(o),ad=o.adimlar||{},ak=o.adim_kullanici||{},durum=getDurum(o.durum_id),hasUyari=o.uyari_notu&&o.uyari_notu.trim(),hasNot=o.notlar&&o.notlar.trim(),det=parseDetay(o.detaylar||''),onc=ONCELIK_DATA[o.oncelik]||ONCELIK_DATA.normal,geciken=siparisGecikenMi(o),cokGeciken=siparisCokGecikenMi(o),beklemede=siparisBeklemedeMi(o),noteAlarm=kyNoteAlarmVar(o.id),rCls=(noteAlarm?'ky-note-alert ':'')+(geciken?'r-geciken ':'')+(cokGeciken?'r-cok-geciken ':'')+(beklemede?'r-beklemede ':'')+'r-'+o.oncelik;const stHtml=steps.map(st=>{const done=!!ad[st.id],kim=done&&ak[st.id]?ak[st.id]:'';return `<div class="as-grp"><div class="asc ${done?'bitti':''}" onclick="adimToggle(${o.id},'${st.id}')" title="${st.label}${kim?' ('+kim+')':''}"><span class="asicon">${st.icon}</span></div><div class="as-kim">${kim||'&nbsp;'}</div></div>`}).join('');const durHtml=durum?`<select class="ssel" style="font-size:10px;padding:4px 6px" onchange="durumDegisIste(${o.id},this.value)">${durumlar.map(d=>`<option value="${d.id}" ${o.durum_id==d.id?'selected':''}>${d.ikon} ${d.ad}</option>`).join('')}</select>`:'';const gBtn=durum&&durum.id==3?`<button class="gnd-btn" onclick="gIste(${o.id},${esc(JSON.stringify(String(o.siparis_no)))},${esc(JSON.stringify(o.musteri_adi||''))})">📦</button>`:'';const notVal=(o.notlar||'').replace(/</g,'&lt;').replace(/>/g,'&gt;');const atananOpts=`<option value="">—</option>${kullanicilar.filter(u=>u.aktif).map(u=>`<option value="${u.id}" ${o.atanan_kullanici_id==u.id?'selected':''}>${esc(u.ad_soyad||u.kullanici_adi)}</option>`).join('')}`;const uyariSafe=(o.uyari_notu||'').replace(/</g,'&lt;').replace(/>/g,'&gt;');const detayKutusu=det.diger?`<div style="background:var(--s2);border:1px solid var(--b1);border-radius:8px;padding:8px 10px;font-size:12px;color:var(--t2);line-height:1.5;white-space:pre-line;flex:1;min-width:160px">${(det.diger||'').replace(/</g,'&lt;').replace(/>/g,'&gt;')}</div>`:'';return `<tr class="${rCls}" data-sipid="${o.id}">

  <td class="tsv-cb-td" onclick="event.stopPropagation()">
    <input type="checkbox" class="tsv-row-cb" data-id="${o.id}" onchange="tsvCbDegisti()">
  </td>

  <!-- SİPARİŞ NO -->
  <td class="td-sipno">
    ${hasUyari?`<span class="uyari-indc" title="${uyariSafe.replace(/"/g,'&quot;')}">⚠️</span>`:''}
    ${beklemedeBadge(o)}
    <div class="c-siparis-tarih">${o.olusturma ? new Date(o.olusturma).toLocaleDateString('tr-TR',{day:'2-digit',month:'2-digit',year:'numeric'}) : '—'}</div>
    <button class="wa-bul-btn" onclick="kyWaBulKopyala(${o.id})">WA</button>
    ${gecikmeAyarHtml(o)}
  </td>

  <!-- KONSEPT RENGİ -->
  <td class="td-konsept">
    ${o.metal_renk ? metalRozetHtml(o) : '<span style="color:var(--t3);font-size:11px">—</span>'}
    ${folyoBasildiHtml(o)}
  </td>

  <!-- MÜŞTERİ / DETAY -->
  <td class="td-musteri">
    ${det.ciftIsim?`<div class="c-isim-buyuk">${esc(det.ciftIsim)}</div>`:''}
    ${det.tarih?`<div class="c-tarih">${esc(det.tarih)}</div>`:''}
    ${detayKutusu}
  </td>

  <!-- ÜRÜN / SVG / KESİM -->
  <td class="td-urun">
    <span class="c-urun"${o.kategori_ad&&o.kategori_ad!==o.urun_tipi?` title="Üretim şablonu: ${esc(o.urun_tipi||'')}"`:''}>${esc(urunGorunen(o))}</span>${+o.parca_eksik?'<span class="sm-isaret" title="Üründen parça çıkmadı: Ürün eşleme ekranında parçalarını gir">Parça eşlenmemiş</span>':''}${+o.folyo_eksik?'<span class="sm-isaret" title="Ürünün folyo eşlemesi yok: Ürün eşleme ekranında folyolarını gir">Folyo eşlenmemiş</span>':''}
  </td>

  <!-- ÖNCELİK / DURUM / GÖNDERİ -->
  <td class="td-durum">
    <span class="onc-b" style="background:${onc.bg};color:${onc.renk}">${onc.label}</span>
    <select class="ssel" style="margin-top:6px;width:100%" onchange="oncelikDegis(${o.id},this.value)">
      ${Object.entries(ONCELIK_DATA).map(([k,v])=>`<option value="${k}" ${o.oncelik===k?'selected':''}>${v.label}</option>`).join('')}
    </select>
    <div style="margin-top:6px">${durHtml}</div>
    ${gBtn?`<div style="margin-top:4px">${gBtn}</div>`:''}
  </td>

  <!-- AŞAMALAR -->
  <td class="td-asama">
    ${gecikenBadge(o)}${bitmekUzereBadge(o,steps)}
    <div class="asmini">${stHtml}</div>
  </td>

  <!-- NOT / UYARI -->
  <td class="td-not">
    ${noteAlarm?`<div class="ky-note-alert-box"><span>🔊 Yeni not var</span><button type="button" class="ky-note-seen-btn" onclick="kyNoteAlarmKaldir(${o.id})">Görüldü</button></div>`:''}
    ${hasUyari?`<div class="uyari-kutu">⚠️ ${uyariSafe}</div>`:''}
    <textarea class="not-ta ${hasNot?'dolu':''}" data-id="${o.id}"
      autocomplete="off" data-form-type="other"
      placeholder="Not ekle..." rows="2"
      oninput="notDegis(${o.id},this.value)">${notVal}</textarea>
  </td>

  <!-- ATANAN -->
  <td class="td-atanan">
    <select class="ssel" style="width:100%" onchange="atanDegis(${o.id},this.value)">
      ${atananOpts}
    </select>
  </td>

  <!-- İŞLEM -->
  <td class="td-islem">
    <div style="display:flex;flex-direction:column;gap:4px;align-items:center">
      <button class="islem-btn islem-uretim" onclick="uretimAc(${o.id})" title="Üretim Paneli">✂️</button>
      <button class="islem-btn islem-duzenle" onclick="sipDuzenle(${o.id})" title="Düzenle">✏️</button>
      <button class="islem-btn islem-sil" onclick="sipSil(${o.id})" title="Sil">×</button>
    </div>
  </td>

</tr>`}).join('');sgaKartGorselleriniYukle();}

function kyBugunKod(){
  const d = new Date();
  const yy = String(d.getFullYear()).slice(-2);
  const mm = String(d.getMonth()+1).padStart(2,'0');
  const dd = String(d.getDate()).padStart(2,'0');
  return yy + mm + dd;
}
function kyOtomatikSiparisNo(){
  const prefix = 'KY-' + kyBugunKod() + '-';
  let max = 0;
  try{
    (siparisler || []).forEach(s=>{
      const no = String(s.siparis_no || '');
      if(no.startsWith(prefix)){
        const n = parseInt(no.slice(prefix.length), 10);
        if(n > max) max = n;
      }
    });
  }catch(e){}
  return prefix + String(max + 1).padStart(3,'0');
}
function kySiparisNoOtomatikDoldur(){
  const el = document.getElementById('sm-no');
  if(!el) return;
  if(!el.value.trim()){
    el.value = kyOtomatikSiparisNo();
    const hint = document.getElementById('auto-no-hint');
    if(hint) hint.textContent = 'Otomatik oluşturuldu';
  }
}

function kyCiftIsimMetni(o){
  if(!o) return '';
  let det = '';
  try{
    const p = parseDetay(o.detaylar || '');
    det = (p && p.ciftIsim) ? String(p.ciftIsim).trim() : '';
  }catch(e){}
  if(!det){
    det = String(o.detaylar || '')
      .replace(/\b\d{1,2}[.\-/]\d{1,2}[.\-/]\d{2,4}\b/g,'')
      .replace(/Tarih\s*:/gi,'')
      .replace(/\s+/g,' ')
      .trim();
  }
  if(!det){
    det = String(o.musteri_adi || '').trim();
  }
  return det;
}


function kyMobilKopyala(text, successMsg){
  text = String(text || '').trim();
  if(!text){
    if(typeof bil === 'function') bil('Kopyalanacak metin yok','hata');
    else alert('Kopyalanacak metin yok');
    return;
  }

  function ok(){
    if(typeof bil === 'function') bil(successMsg || 'Kopyalandı ✓');
  }

  // iPhone / Android için daha sağlam eski yöntem
  try{
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly','');
    ta.style.position = 'fixed';
    ta.style.top = '0';
    ta.style.left = '0';
    ta.style.width = '1px';
    ta.style.height = '1px';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.focus();
    ta.select();
    ta.setSelectionRange(0, 99999);
    const copied = document.execCommand('copy');
    document.body.removeChild(ta);
    if(copied){ ok(); return; }
  }catch(e){}

  // Modern clipboard fallback
  if(navigator.clipboard && navigator.clipboard.writeText){
    navigator.clipboard.writeText(text).then(ok).catch(function(){
      prompt('WhatsApp grubunda ara:', text);
    });
  }else{
    prompt('WhatsApp grubunda ara:', text);
  }
}

function kyWaAramaMetni(o){
  return kyCiftIsimMetni(o);
}

function kyWaBulKopyala(id){
  const o = (siparisler || []).find(x => String(x.id) === String(id));
  if(!o) return;
  const txt = kyWaAramaMetni(o);
  kyMobilKopyala(txt, 'Çift ismi kopyalandı ✓');
}



function waParse(text){
  text = String(text || '').trim();
  const lines = text.split(/\n+/).map(x=>x.trim()).filter(Boolean);
  const phoneMatch = text.match(/(?:\+?90\s*)?0?5\d[\d\s().-]{8,}/);
  let phone = phoneMatch ? phoneMatch[0].replace(/\D/g,'') : '';
  if(phone.startsWith('90')) phone = phone.slice(2);
  if(phone.length === 10 && phone.startsWith('5')) phone = '0' + phone;

  const dateMatch = text.match(/\b\d{1,2}[.\-/]\d{1,2}[.\-/]\d{2,4}\b/);
  const tarih = dateMatch ? dateMatch[0].replace(/[\/-]/g,'.') : '';

  let cift = '';
  for(const l of lines){
    if(phoneMatch && l.includes(phoneMatch[0])) continue;
    if(dateMatch && l.includes(dateMatch[0])) continue;
    if(/[&+]/.test(l) || /\sve\s/i.test(l)){
      cift = l;
      break;
    }
  }
  if(!cift){
    const possible = lines.find(l => !/\d{5,}/.test(l) && !/mah|cad|sok|no:|kat|daire|adres|market|apart|apt|sokak|caddesi|mahallesi/i.test(l));
    cift = possible || '';
  }

  let alici = '';
  const upperLine = lines.find(l => /^[A-ZÇĞİÖŞÜ\s]{5,}$/.test(l) && !l.includes('&') && !/\d/.test(l));
  if(upperLine) alici = upperLine;

  const address = lines.filter(l => {
    if(phoneMatch && l.includes(phoneMatch[0])) return false;
    if(dateMatch && l.includes(dateMatch[0])) return false;
    if(l === cift) return false;
    if(l === alici) return false;
    return true;
  }).join(' ');

  return {raw:text, phone, tarih, cift, alici, address};
}
function waMesajCoz(){
  const el = document.getElementById('wa-quick-text');
  if(!el) return null;
  const d = waParse(el.value);
  const pv = document.getElementById('wa-quick-preview');
  if(pv){
    pv.innerHTML = `👥 Çift: <b>${esc(d.cift || '-')}</b><br>📅 Tarih: <b>${esc(d.tarih || '-')}</b><br>👤 Alıcı: <b>${esc(d.alici || '-')}</b><br>📞 Telefon: <b>${esc(d.phone || '⚠️ yok')}</b><br>📍 Adres: <b>${esc(d.address || '⚠️ yok')}</b>`;
  }
  return d;
}
function waFormuDoldur(){
  const d = waMesajCoz();
  if(!d) return;
  if(d.cift || d.tarih) document.getElementById('sm-detay').value = [d.cift,d.tarih].filter(Boolean).join(' ');
  if(d.alici) document.getElementById('sm-alici').value = d.alici;
  if(d.phone) document.getElementById('sm-telefon').value = d.phone;
  if(d.address) document.getElementById('sm-adres').value = d.address;
  if(d.alici && !document.getElementById('sm-musteri').value.trim()) document.getElementById('sm-musteri').value = d.alici;
  if(!d.phone) document.getElementById('sm-uyari').value = '⚠️ WhatsApp bilgisinde telefon bulunamadı';
  bil('WhatsApp bilgileri forma aktarıldı ✓');
}

function waAramaKopyalaModal(){
  const d = waMesajCoz();
  if(!d) return;
  const txt = (d.cift || '').trim();
  kyMobilKopyala(txt, 'Çift ismi kopyalandı ✓');
}



function sipExtraToggle(forceOpen){
  const blocks = document.querySelectorAll('#sip-modal .sip-extra-block, #sm-asamalar-wrap');
  const btn = document.getElementById('sip-extra-toggle');
  if(!blocks.length) return;

  let open;
  if(forceOpen === true) open = true;
  else if(forceOpen === false) open = false;
  else open = blocks[0].classList.contains('sip-extra-hidden');

  blocks.forEach(b => {
    b.classList.toggle('sip-extra-hidden', !open);
    if(open){ b.style.display = ''; }
  });

  if(btn){
    btn.textContent = open ? '▲ Detayları Gizle' : '▼ Detaylar / Notlar / Aşamalar';
  }
}

let fullTekTusBekleyen=null;
function fullAutoRaw(){return (document.getElementById('wa-quick-text')?.value||document.getElementById('full-wa-text')?.value||'').trim();}
function fullAutoNo(){if(typeof kyOtomatikSiparisNo==='function'){try{return kyOtomatikSiparisNo()}catch(e){}}const d=new Date(),yy=String(d.getFullYear()).slice(-2),mm=String(d.getMonth()+1).padStart(2,'0'),dd=String(d.getDate()).padStart(2,'0');return 'KY-'+yy+mm+dd+'-'+String(Date.now()).slice(-3)}
function fullAutoParse(text){text=String(text||'').trim();if(typeof waParse==='function'){try{const p=waParse(text);return{raw:p.raw||text,cift:p.cift||'',tarih:p.tarih||'',alici:p.alici||'',telefon:p.phone||p.tel||'',adres:p.address||p.adres||''}}catch(e){}}const lines=text.split(/\n+/).map(x=>x.trim()).filter(Boolean);const pm=text.match(/(?:\+?90\s*)?0?5\d[\d\s().-]{8,}/);let phone=pm?pm[0].replace(/\D/g,''):'';if(phone.startsWith('90'))phone=phone.slice(2);if(phone.length===10&&phone.startsWith('5'))phone='0'+phone;const dm=text.match(/\b\d{1,2}[.\-/]\d{1,2}[.\-/]\d{2,4}\b/);const tarih=dm?dm[0].replace(/[\/-]/g,'.'):'';let cift='';for(const l of lines){if(pm&&l.includes(pm[0]))continue;if(dm&&l.includes(dm[0]))continue;if(/[&+]/.test(l)||/\sve\s/i.test(l)){cift=l;break}}if(!cift)cift=lines.find(l=>!/\d{5,}/.test(l)&&!/mah|cad|sok|no:|kat|daire|adres|market|apart|apt|sokak|caddesi|mahallesi/i.test(l))||'';const alici=lines.find(l=>/^[A-ZÇĞİÖŞÜ\s]{5,}$/.test(l)&&!l.includes('&')&&!/\d/.test(l))||'';const adres=lines.filter(l=>{if(pm&&l.includes(pm[0]))return false;if(dm&&l.includes(dm[0]))return false;if(l===cift||l===alici)return false;return true}).join(' ');return{raw:text,cift,tarih,alici,telefon:phone,adres};}
function fullTekTusOnizlemeAc(){const raw=fullAutoRaw();if(!raw){bil('Önce WhatsApp mesajını yapıştır','hata');return;}const d=fullAutoParse(raw),risk=[];if(!d.cift)risk.push('Çift ismi yok');if(!d.tarih)risk.push('Tarih yok');if(!d.telefon)risk.push('Telefon yok');if(!d.adres)risk.push('Adres yok');fullTekTusBekleyen={siparis_no:fullAutoNo(),musteri_adi:d.alici||d.cift||'WhatsApp Siparişi',urun_tipi:smUrunTipiAl(),ikas_urun_id:(smMod==='urun'?smSeciliUrunId():undefined),detaylar:[d.cift,d.tarih].filter(Boolean).join(' '),oncelik:document.getElementById('sm-oncelik')?.value||'normal',durum_id:parseInt(document.getElementById('sm-durum')?.value||'1',10)||1,atanan_kullanici_id:document.getElementById('sm-atanan')?.value||null,alici_adi:d.alici||'',telefon:d.telefon||'',adres:d.adres||'',whatsapp_raw:d.raw||raw,web_siparis_no:document.getElementById('sm-web-no')?.value||'',notlar:'',uyari_notu:risk.length?'⚠️ Tek tuş kontrol: '+risk.join(', '):''};[['full-o-sipno',fullTekTusBekleyen.siparis_no],['full-o-urun',(smMod==='urun'?(smUrunBilgi&&smSeciliUrunId()?smUrunBilgi.ad:'— (önce ürünü seç)'):fullTekTusBekleyen.urun_tipi)||'—'],['full-o-cift',d.cift||'—'],['full-o-tarih',d.tarih||'—'],['full-o-alici',d.alici||'—'],['full-o-tel',d.telefon||'—'],['full-o-adres',d.adres||'—']].forEach(a=>{const e=document.getElementById(a[0]);if(e)e.textContent=a[1]});const r=document.getElementById('full-o-risk');if(r){r.style.display=risk.length?'block':'none';r.textContent=risk.length?'Kontrol: '+risk.join(' · '):'';}document.getElementById('full-tek-tus-modal').style.display='flex';}
function fullTekTusModalKapat(){document.getElementById('full-tek-tus-modal').style.display='none'}
async function fullTekTusKaydet(){if(!fullTekTusBekleyen)return;if(smMod==='urun'&&!fullTekTusBekleyen.ikas_urun_id){bil('Önce ikas ürününü seç','hata');return;}if(!fullTekTusBekleyen.urun_tipi){bil('Ürün tipi yok','hata');return;}if(!fullTekTusBekleyen.detaylar){bil('Çift/tarih yok','hata');return;}if(!fullTekTusBekleyen.ikas_urun_id){const sablon=typeof getSablon==='function'?getSablon(fullTekTusBekleyen.urun_tipi):null,adimlar={};if(sablon&&Array.isArray(sablon.asamalar))sablon.asamalar.forEach(st=>adimlar[st.id]=false);fullTekTusBekleyen.adimlar=adimlar;}const r=await apiFetch('POST','api/tek_tus_siparis.php',fullTekTusBekleyen);if(r&&r.hata){bil(r.hata,'hata');return;}fullTekTusModalKapat();sipModalKapat();yukle();kyUrunSonucBildir(r,'Tek tuş sipariş oluşturuldu ✓');}


let ikiTekTusBekleyen = null;

function ikiSiparisNoUret(){
  if(typeof kyOtomatikSiparisNo === 'function'){try{return kyOtomatikSiparisNo()}catch(e){}}
  const d=new Date(), yy=String(d.getFullYear()).slice(-2), mm=String(d.getMonth()+1).padStart(2,'0'), dd=String(d.getDate()).padStart(2,'0');
  return 'KY-'+yy+mm+dd+'-'+String(Date.now()).slice(-3);
}
function ikiCiftParse(text){
  text = String(text||'').trim();
  const lines = text.split(/\n+/).map(x=>x.trim()).filter(Boolean);

  // Tarihi tek kez yakala. Aynı tarih metinde birkaç kere geçse bile forma bir kere gider.
  const dateRe = /\b\d{1,2}[.\-/]\d{1,2}[.\-/]\d{2,4}\b/g;
  const dateMatches = text.match(dateRe) || [];
  const tarih = dateMatches.length ? dateMatches[0].replace(/[\/-]/g,'.') : '';

  // Çift ismi bulurken tarihleri satırdan temizle.
  let cift = '';
  for(const rawLine of lines){
    const temizLine = rawLine.replace(dateRe, '').replace(/\s{2,}/g,' ').trim().replace(/^[,\-–]+|[,\-–]+$/g,'').trim();
    if(!temizLine) continue;
    if(/[&+]/.test(temizLine) || /\sve\s/i.test(temizLine)){
      cift = temizLine;
      break;
    }
  }

  // Eğer & / + / ve bulunamazsa, tarih temizlenmiş ilk anlamlı satırı çift alanı kabul et.
  if(!cift){
    for(const rawLine of lines){
      const temizLine = rawLine.replace(dateRe, '').replace(/\s{2,}/g,' ').trim().replace(/^[,\-–]+|[,\-–]+$/g,'').trim();
      if(temizLine){ cift = temizLine; break; }
    }
  }

  cift = kyCiftIsimAmpersandDuzelt(cift);
  return { raw:text, cift, tarih };
}
function ikiTeslimatParse(text){
  text=String(text||'').trim();
  const lines=text.split(/\n+/).map(x=>x.trim()).filter(Boolean);
  const phoneMatch=text.match(/(?:\+?90\s*)?0?5\d[\d\s().-]{8,}/);
  let phone=phoneMatch?phoneMatch[0].replace(/\D/g,''):'';
  if(phone.startsWith('90')) phone=phone.slice(2);
  if(phone.length===10&&phone.startsWith('5')) phone='0'+phone;
  let alici='';
  const upper=lines.find(l=>/^[A-ZÇĞİÖŞÜ\s]{5,}$/.test(l)&&!/\d/.test(l));
  if(upper) alici=upper;
  else alici=lines.find(l=>!/\d{5,}/.test(l)&&!/mah|cad|sok|no:|kat|daire|adres|market|apart|apt|sokak|caddesi|mahallesi/i.test(l))||'';
  const adres=lines.filter(l=>{
    if(phoneMatch&&l.includes(phoneMatch[0]))return false;
    if(l===alici)return false;
    return true;
  }).join(' ');
  return {raw:text,alici,telefon:phone,adres};
}
function ikiWaAyir(){
  const c=ikiCiftParse(document.getElementById('iki-wa-cift')?.value||'');
  const t=ikiTeslimatParse(document.getElementById('iki-wa-teslimat')?.value||'');
  const pv=document.getElementById('iki-wa-preview');
  if(pv){
    pv.innerHTML=`👥 Çift: <b>${esc(c.cift||'-')}</b><br>📅 Tarih: <b>${esc(c.tarih||'-')}</b><br>👤 Alıcı: <b>${esc(t.alici||'-')}</b><br>📞 Telefon: <b>${esc(t.telefon||'⚠️ yok')}</b><br>📍 Adres: <b>${esc(t.adres||'⚠️ yok')}</b>`;
  }
  return {...c,...t,raw:(c.raw||'')+'\\n--- TESLİMAT ---\\n'+(t.raw||'')};
}
function ikiWaFormaAktar(){
  const d=ikiWaAyir();
  const ciftStd = kyCiftIsimAmpersandDuzelt(d.cift||'');
  const tarihStd = String(d.tarih||'').replace(/[\/-]/g,'.').trim();
  const detayStd = [ciftStd,tarihStd].filter(Boolean).join(' ');

  // Kaynak WhatsApp kutusunda tarihi ismin devamı gibi aynı satıra zorlamıyoruz.
  // Gözle kontrol için çift ve tarih ayrı satırda kalır; forma ise tek detay alanına temiz şekilde aktarılır.
  const waCift = document.getElementById('iki-wa-cift');
  if(waCift && (ciftStd || tarihStd)) {
    waCift.value = [ciftStd, tarihStd].filter(Boolean).join('\n');
  }

  const detayEl = document.getElementById('sm-detay');
  if(detayEl && detayStd) detayEl.value = detayStd;

  const aliciStd = kyAdTitleCase(d.alici||'');
  if(aliciStd)document.getElementById('sm-alici').value=aliciStd;
  if(d.telefon)document.getElementById('sm-telefon').value=d.telefon;
  if(d.adres)document.getElementById('sm-adres').value=d.adres;
  if(aliciStd&&!document.getElementById('sm-musteri').value.trim())document.getElementById('sm-musteri').value=aliciStd;
  if(!d.telefon)document.getElementById('sm-uyari').value='⚠️ Teslimat bilgisinde telefon bulunamadı';

  // Önizleme de anlık standart metinle yenilensin.
  ikiWaAyir();
  bil('Bilgiler forma aktarıldı ve isim standardı düzeltildi ✓');
}
function ikiKopyala(text,msg){
  text=String(text||'').trim();
  if(!text){bil('Kopyalanacak metin yok','hata');return;}
  try{
    const ta=document.createElement('textarea');ta.value=text;ta.setAttribute('readonly','');ta.style.position='fixed';ta.style.opacity='0';document.body.appendChild(ta);ta.focus();ta.select();ta.setSelectionRange(0,99999);
    const ok=document.execCommand('copy');document.body.removeChild(ta);
    if(ok){bil(msg||'Kopyalandı ✓');return;}
  }catch(e){}
  if(navigator.clipboard)navigator.clipboard.writeText(text).then(()=>bil(msg||'Kopyalandı ✓')).catch(()=>prompt('Kopyala:',text));
  else prompt('Kopyala:',text);
}
function ikiWaBulKopyala(){
  const c=ikiCiftParse(document.getElementById('iki-wa-cift')?.value||document.getElementById('sm-detay')?.value||'');
  ikiKopyala(c.cift,'Çift ismi kopyalandı ✓');
}
function ikiTekTusOnizlemeAc(){
  const d=ikiWaAyir();
  const risk=[];
  if(!d.cift)risk.push('Çift ismi bulunamadı');
  if(!d.tarih)risk.push('Tarih bulunamadı');
  if(!d.telefon)risk.push('Telefon bulunamadı');
  if(!d.adres)risk.push('Adres bulunamadı');
  ikiTekTusBekleyen={
    siparis_no:ikiSiparisNoUret(),
    musteri_adi:d.alici||d.cift||'WhatsApp Siparişi',
    urun_tipi:smUrunTipiAl(),ikas_urun_id:(smMod==='urun'?smSeciliUrunId():undefined),
    detaylar:[d.cift,d.tarih].filter(Boolean).join(' '),
    oncelik:document.getElementById('sm-oncelik')?.value||'normal',
    durum_id:parseInt(document.getElementById('sm-durum')?.value||'1',10)||1,
    atanan_kullanici_id:document.getElementById('sm-atanan')?.value||null,
    alici_adi:d.alici||'',telefon:d.telefon||'',adres:d.adres||'',whatsapp_raw:d.raw||'',
    web_siparis_no:document.getElementById('sm-web-no')?.value||'',notlar:'',
    uyari_notu:risk.length?'⚠️ Tek tuş sipariş kontrol: '+risk.join(', '):''
  };
  document.getElementById('iki-o-sipno').textContent=ikiTekTusBekleyen.siparis_no;
  document.getElementById('iki-o-urun').textContent=(smMod==='urun'?(smUrunBilgi&&smSeciliUrunId()?smUrunBilgi.ad:'— (önce ürünü seç)'):ikiTekTusBekleyen.urun_tipi)||'—';
  document.getElementById('iki-o-cift').textContent=d.cift||'—';
  document.getElementById('iki-o-tarih').textContent=d.tarih||'—';
  document.getElementById('iki-o-alici').textContent=d.alici||'—';
  document.getElementById('iki-o-tel').textContent=d.telefon||'—';
  document.getElementById('iki-o-adres').textContent=d.adres||'—';
  const riskEl=document.getElementById('iki-o-risk');
  riskEl.style.display=risk.length?'block':'none';
  riskEl.textContent=risk.length?'Kontrol gerekenler: '+risk.join(' · '):'';
  document.getElementById('iki-tek-tus-modal').style.display='flex';
}
function ikiTekTusModalKapat(){document.getElementById('iki-tek-tus-modal').style.display='none'}
async function ikiTekTusKaydet(){
  if(!ikiTekTusBekleyen)return;
  if(smMod==='urun'&&!ikiTekTusBekleyen.ikas_urun_id){bil('Önce ikas ürününü seç','hata');return;}
  if(!ikiTekTusBekleyen.urun_tipi){bil('Ürün tipi bulunamadı','hata');return;}
  if(!ikiTekTusBekleyen.detaylar){bil('Çift ismi/tarih bulunamadı','hata');return;}
  if(!ikiTekTusBekleyen.ikas_urun_id){ // eski sablonlu akis; urunlu sipariste parcalar sunucuda urunden
    const sablon=typeof getSablon==='function'?getSablon(ikiTekTusBekleyen.urun_tipi):null;
    const adimlar={};
    if(sablon&&Array.isArray(sablon.asamalar))sablon.asamalar.forEach(st=>adimlar[st.id]=false);
    ikiTekTusBekleyen.adimlar=adimlar;
  }
  const r=await apiFetch('POST','api/siparisler.php',ikiTekTusBekleyen);
  if(r&&r.hata){bil(r.hata,'hata');return;}
  ikiTekTusModalKapat();sipModalKapat();yukle();kyUrunSonucBildir(r,'Tek tuş sipariş oluşturuldu ✓');
}




/* === KY HOME: Çift isim otomatik standartlaştırma ===
   Kural: ilk taraf kız ismi kabul edilir, sıralama değiştirilmez.
   Yazım: Cansu & Ahmet Burak / baş harfler büyük. */
function kyTrLower(str){
  return String(str||'')
    .replace(/İ/g,'i').replace(/I/g,'ı')
    .replace(/Ğ/g,'ğ').replace(/Ü/g,'ü').replace(/Ş/g,'ş').replace(/Ö/g,'ö').replace(/Ç/g,'ç')
    .toLowerCase();
}
function kyTrUpperChar(ch){
  const m={'i':'İ','ı':'I','ğ':'Ğ','ü':'Ü','ş':'Ş','ö':'Ö','ç':'Ç'};
  return m[ch] || String(ch||'').toUpperCase();
}
function kyAdTitleCase(ad){
  ad = kyTrLower(String(ad||'').replace(/[_]+/g,' ').replace(/\s+/g,' ').trim());
  if(!ad) return '';
  // Boşluk, tire ve apostrof sonrası gelen harfi büyütür: Ayşe Nur / Gül-Sevda
  return ad.replace(/(^|[\s\-'])((?:[a-zğüşıöç]))/g, function(_, sep, ch){
    return sep + kyTrUpperChar(ch);
  });
}
function kyCiftIsimStandardize(cift){
  cift = String(cift||'')
    .replace(/[|]+/g,' & ')
    .replace(/\s*\+\s*/g,' & ')
    .replace(/\s*&\s*/g,' & ')
    .replace(/\s+ve\s+/ig,' & ')
    .replace(/\s+/g,' ')
    .trim();
  if(!cift) return '';

  let parts = cift.split(' & ').map(x=>x.trim()).filter(Boolean);
  if(parts.length >= 2){
    const sol = kyAdTitleCase(parts.shift());
    const sag = kyAdTitleCase(parts.join(' '));
    return [sol, sag].filter(Boolean).join(' & ');
  }

  const words = cift.split(' ').filter(Boolean);
  if(words.length === 2) return kyAdTitleCase(words[0]) + ' & ' + kyAdTitleCase(words[1]);
  if(words.length === 3) return kyAdTitleCase(words.slice(0,1).join(' ')) + ' & ' + kyAdTitleCase(words.slice(1).join(' '));
  if(words.length >= 4){
    const mid = Math.ceil(words.length/2);
    return kyAdTitleCase(words.slice(0,mid).join(' ')) + ' & ' + kyAdTitleCase(words.slice(mid).join(' '));
  }
  return kyAdTitleCase(cift);
}
function kyDetayStandardize(detay){
  detay = String(detay||'').replace(/\s+/g,' ').trim();
  if(!detay) return '';
  let tarih = '';
  let kalan = detay;
  const tarihMatch = kalan.match(/(\d{1,2}[.\-/]\d{1,2}[.\-/]\d{2,4})\s*$/);
  if(tarihMatch){
    tarih = tarihMatch[1].replace(/[\/-]/g,'.');
    kalan = kalan.slice(0, tarihMatch.index).replace(/[,\-–]+$/,'').trim();
  }
  const cift = kyCiftIsimStandardize(kalan);
  return [cift, tarih].filter(Boolean).join(' ');
}
function kySiparisIsimAlanlariniDuzelt(){
  const detayEl=document.getElementById('sm-detay');
  const musteriEl=document.getElementById('sm-musteri');
  const waCiftEl=document.getElementById('iki-wa-cift');
  if(detayEl && detayEl.value.trim()) detayEl.value = kyDetayStandardize(detayEl.value);
  if(waCiftEl && waCiftEl.value.trim()) waCiftEl.value = kyDetayStandardize(waCiftEl.value);
  if(musteriEl && musteriEl.value.trim()) musteriEl.value = kyAdTitleCase(musteriEl.value);
}
function kySiparisIsimEventleriBagla(){
  ['sm-detay','iki-wa-cift','sm-musteri','sm-alici'].forEach(id=>{
    const el=document.getElementById(id);
    if(!el || el.dataset.kyNameStd==='1') return;
    el.dataset.kyNameStd='1';
    el.addEventListener('blur',()=>{
      if(id==='sm-detay' || id==='iki-wa-cift') el.value=kyDetayStandardize(el.value);
      else el.value=kyAdTitleCase(el.value);
    });
  });
}
setTimeout(kySiparisIsimEventleriBagla, 600);

function kyCiftIsimAmpersandDuzelt(cift){
  return kyCiftIsimStandardize(cift);
}


function kyYeniSiparisAlanTemizle(){
  const ids = [
    'sm-id','sm-no','sm-musteri','sm-detay','sm-uyari','sm-notlar',
    'sm-web-no','sm-alici','sm-telefon','sm-adres',
    'iki-wa-cift','iki-wa-teslimat',
    'wa-quick-text','full-wa-text'
  ];

  ids.forEach(id=>{
    const el = document.getElementById(id);
    if(!el) return;
    el.value = '';
  });

  const prevs = ['iki-wa-preview','wa-quick-preview','full-wa-preview'];
  prevs.forEach(id=>{
    const el = document.getElementById(id);
    if(el) el.innerHTML = 'Mesajı yapıştırınca bilgiler ayrılır.';
  });
}



/* === KY HOME: Sipariş Görsel Arşivi - form içi güvenli modül === */
let sgaPendingFiles = [];
let sgaExisting = [];
let sgaZoomLevel = 1;
let sgaStagedFile = null;

function sgaEscape(v){return String(v||'').replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
function sgaAktifSiparisBaslik(){
  const detay = document.getElementById('sm-detay')?.value || '';
  const musteri = document.getElementById('sm-musteri')?.value || '';
  const no = document.getElementById('sm-no')?.value || '';
  return [detay,musteri,no].filter(Boolean).join(' - ') || 'Sipariş Görseli';
}
function sgaReset(){
  sgaPendingFiles = [];
  sgaExisting = [];
  sgaStagedFile = null;
  const note=document.getElementById('sga-note'); if(note) note.value='';
  sgaStagedGoster();
  sgaRender();
}
function sgaRender(){
  const list=document.getElementById('sga-list'), empty=document.getElementById('sga-empty');
  if(!list) return;
  const items=[];
  sgaExisting.forEach((g,idx)=>items.push({tip:'existing',idx,src:g.dosya_yolu,not:g.not_metni||'',id:g.id}));
  sgaPendingFiles.forEach((g,idx)=>items.push({tip:'pending',idx,src:g.preview,not:g.not||'',id:null}));
  if(empty) empty.style.display=items.length?'none':'block';
  list.innerHTML=items.map((g,i)=>`<div class="sga-thumb">
    <button type="button" class="sga-del" title="Sil" onclick="sgaSil('${g.tip}',${g.idx},${g.id||0})">×</button>
    <img src="${sgaEscape(g.src)}" onclick="sgaLightboxAc('${g.tip}',${g.idx})" alt="Görsel">
    ${g.not?`<div class="sga-thumb-note">${sgaEscape(g.not)}</div>`:''}
  </div>`).join('');
}
function sgaDosyaKontrol(file){
  if(!file || !/^image\/(png|jpeg|webp)$/i.test(file.type)){ if(typeof bil==='function') bil('Sadece JPG, PNG veya WEBP görsel eklenebilir','hata'); return false; }
  if(file.size > 6*1024*1024){ if(typeof bil==='function') bil('Görsel 6 MB üzerinde olamaz','hata'); return false; }
  return true;
}
function sgaStagedGoster(){
  const drop=document.getElementById('sga-drop');
  const btn=document.getElementById('sga-add');
  if(btn) btn.disabled = !sgaStagedFile;
  if(!drop) return;
  if(!sgaStagedFile){ drop.innerHTML='Buraya tıkla ve Ctrl+V ile görsel yapıştır'; return; }
  drop.innerHTML = `<div class="sga-staged"><img src="${sgaStagedFile.preview}" alt="Önizleme"><span>Görsel hazır. Not yazıp Ekle butonuna bas.</span></div>`;
}
function sgaDosyaHazirla(file){
  if(!sgaDosyaKontrol(file)) return;
  const reader=new FileReader();
  reader.onload=function(){ sgaStagedFile={file:file, preview:reader.result}; sgaStagedGoster(); };
  reader.readAsDataURL(file);
}
function sgaBekleyenEkle(){
  if(!sgaStagedFile){ if(typeof bil==='function') bil('Önce görsel yapıştır veya dosya seç','hata'); return; }
  const note=(document.getElementById('sga-note')?.value||'').trim();
  sgaPendingFiles.push({file:sgaStagedFile.file,preview:sgaStagedFile.preview,not:note});
  sgaStagedFile=null;
  const n=document.getElementById('sga-note'); if(n)n.value='';
  sgaStagedGoster();
  sgaRender();
  if(typeof bil==='function') bil('Görsel listeye eklendi ✓');
}
function sgaStagedTemizle(){
  sgaStagedFile=null;
  const n=document.getElementById('sga-note'); if(n)n.value='';
  sgaStagedGoster();
}
async function sgaVarOlanlariYukle(siparisId){
  sgaExisting=[];
  if(!siparisId){sgaRender();return;}
  try{
    const d=await apiFetch('GET','api/siparis_gorselleri.php?siparis_id='+encodeURIComponent(siparisId));
    sgaExisting=Array.isArray(d)?d:[];
  }catch(e){ console.warn('Görseller yüklenemedi',e); sgaExisting=[]; }
  sgaRender();
}
async function sgaBekleyenleriYukle(siparisId){
  if(!siparisId || !sgaPendingFiles.length) return true;
  for(const g of sgaPendingFiles){
    const fd=new FormData();
    fd.append('siparis_id', siparisId);
    fd.append('not_metni', g.not||'');
    fd.append('image', g.file);
    const r=await fetch('api/siparis_gorselleri.php',{method:'POST',body:fd,credentials:'same-origin'});
    const j=await r.json().catch(()=>({hata:'Görsel yükleme cevabı okunamadı'}));
    if(!r.ok || j.hata){ if(typeof bil==='function') bil(j.hata||'Görsel yüklenemedi','hata'); return false; }
  }
  sgaPendingFiles=[];
  return true;
}
async function sgaSil(tip, idx, id){
  if(tip==='pending'){ sgaPendingFiles.splice(idx,1); sgaRender(); return; }
  if(!id) return;
  if(!confirm('Bu görsel silinsin mi?')) return;
  const r=await fetch('api/siparis_gorselleri.php?id='+encodeURIComponent(id),{method:'DELETE',credentials:'same-origin'});
  const j=await r.json().catch(()=>({}));
  if(!r.ok || j.hata){ if(typeof bil==='function') bil(j.hata||'Görsel silinemedi','hata'); return; }
  sgaExisting.splice(idx,1); sgaRender();
}
function sgaItemBul(tip, idx){ return tip==='existing' ? sgaExisting[idx] : sgaPendingFiles[idx]; }
function sgaLightboxAc(tip, idx){
  const g=sgaItemBul(tip, idx); if(!g) return;
  const box=document.getElementById('sga-lightbox'), img=document.getElementById('sga-lb-img'), title=document.getElementById('sga-lb-title'), note=document.getElementById('sga-lb-note');
  sgaZoomLevel=1;
  img.src = tip==='existing' ? g.dosya_yolu : g.preview;
  img.style.transform='scale(1)';
  title.textContent=sgaAktifSiparisBaslik();
  const nt = tip==='existing' ? (g.not_metni||'') : (g.not||'');
  if(nt){note.style.display='block';note.textContent=nt;} else {note.style.display='none';note.textContent='';}
  box.classList.add('ak');
  document.body.classList.add('sga-lightbox-open');
}
function sgaLightboxKapat(e){ const box=document.getElementById('sga-lightbox'); if(box) box.classList.remove('ak'); document.body.classList.remove('sga-lightbox-open'); }
function sgaZoom(delta){ const img=document.getElementById('sga-lb-img'); if(!img) return; sgaZoomLevel=Math.max(.4,Math.min(4,sgaZoomLevel+delta)); img.style.transform='scale('+sgaZoomLevel+')'; }
function sgaZoomReset(){ const img=document.getElementById('sga-lb-img'); if(!img) return; sgaZoomLevel=1; img.style.transform='scale(1)'; }


/* === KY HOME: Kart içi görsel önizleme - liste renderına sonradan eklenen güvenli plugin === */
let sgaCardCache = {};
function sgaCardBaslikBul(o){
  try{
    const p=parseDetay(o.detaylar||'');
    return [p.ciftIsim||o.musteri_adi||'', p.tarih||''].filter(Boolean).join(' - ') || o.siparis_no || 'Sipariş Görseli';
  }catch(e){ return (o.musteri_adi||o.siparis_no||'Sipariş Görseli'); }
}
function sgaCardRenderOne(id, items){
  const tr=document.querySelector('tr[data-sipid="'+id+'"]');
  if(!tr) return;
  const td=tr.querySelector('.td-musteri');
  if(!td) return;
  td.querySelector('.sga-card-gallery')?.remove();
  if(!Array.isArray(items)||!items.length) return;
  const o=(siparisler||[]).find(x=>String(x.id)===String(id));
  const title=sgaCardBaslikBul(o||{});
  const max=6;
  const html=items.slice(0,max).map((g,i)=>`<img class="sga-card-thumb" src="${sgaEscape(g.dosya_yolu)}" alt="Görsel" title="Görsel ${i+1}" onclick="event.stopPropagation();sgaCardLightboxAc(${id},${i})">`).join('') + (items.length>max?`<div class="sga-card-more">+${items.length-max}</div>`:'');
  td.insertAdjacentHTML('beforeend', `<div class="sga-card-gallery" data-sga-id="${id}" data-title="${sgaEscape(title)}">${html}</div>`);
}
async function sgaKartGorselleriniYukle(){
  const tbody=document.getElementById('tbody');
  if(!tbody || !Array.isArray(siparisler) || !siparisler.length) return;
  const ids=siparisler.map(o=>o.id).filter(Boolean);
  if(!ids.length) return;
  try{
    const r=await fetch('api/siparis_gorselleri.php?ids='+encodeURIComponent(ids.join(',')),{credentials:'same-origin'});
    const data=await r.json();
    if(!data || data.hata) return;
    sgaCardCache=data;
    ids.forEach(id=>sgaCardRenderOne(id, data[String(id)]||data[id]||[]));
  }catch(e){ console.warn('Kart görselleri yüklenemedi', e); }
}
function sgaCardLightboxAc(siparisId, idx){
  const items=sgaCardCache[String(siparisId)]||sgaCardCache[siparisId]||[];
  if(!items.length) return;
  const g=items[idx]||items[0];
  const o=(siparisler||[]).find(x=>String(x.id)===String(siparisId));
  const box=document.getElementById('sga-lightbox'), img=document.getElementById('sga-lb-img'), title=document.getElementById('sga-lb-title'), note=document.getElementById('sga-lb-note');
  if(!box||!img||!title||!note) return;
  sgaZoomLevel=1;
  img.src=g.dosya_yolu;
  img.style.transform='scale(1)';
  title.textContent=sgaCardBaslikBul(o||{}) + '  •  Görsel ' + (idx+1) + '/' + items.length;
  const nt=g.not_metni||'';
  if(nt){note.style.display='block';note.textContent=nt;} else {note.style.display='none';note.textContent='';}
  box.classList.add('ak');
  document.body.classList.add('sga-lightbox-open');
}

function sgaInitEvents(){
  const drop=document.getElementById('sga-drop');
  if(drop && !drop.dataset.sgaReady){
    drop.dataset.sgaReady='1';
    drop.addEventListener('paste',function(e){
      const items=e.clipboardData&&e.clipboardData.items; if(!items) return;
      let found=false;
      for(let i=0;i<items.length;i++){ if(items[i].type.indexOf('image')!==-1){ found=true; sgaDosyaHazirla(items[i].getAsFile()); break; } }
      if(found){
        e.preventDefault();
        e.stopPropagation();
        if(e.stopImmediatePropagation) e.stopImmediatePropagation();
        sgaStagedGoster();
      }
    });
    drop.addEventListener('focus',function(){ if(drop.innerText.trim().startsWith('Buraya')) drop.innerHTML=''; });
  }
  const file=document.getElementById('sga-file');
  if(file && !file.dataset.sgaReady){
    file.dataset.sgaReady='1';
    file.addEventListener('change',function(){ const f=(file.files||[])[0]; if(f) sgaDosyaHazirla(f); file.value=''; });
  }
  const add=document.getElementById('sga-add');
  if(add && !add.dataset.sgaReady){ add.dataset.sgaReady='1'; add.addEventListener('click',sgaBekleyenEkle); }
  const clear=document.getElementById('sga-clear');
  if(clear && !clear.dataset.sgaReady){ clear.dataset.sgaReady='1'; clear.addEventListener('click',sgaStagedTemizle); }

  const lbBody=document.querySelector('#sga-lightbox .sga-lightbox-body');
  if(lbBody && !lbBody.dataset.sgaWheelReady){
    lbBody.dataset.sgaWheelReady='1';
    lbBody.addEventListener('wheel', function(e){
      const box=document.getElementById('sga-lightbox');
      if(!box || !box.classList.contains('ak')) return;
      e.preventDefault();
      sgaZoom(e.deltaY < 0 ? 0.18 : -0.18);
    }, {passive:false});
  }
}

async function sipModalAc(){ document.body.classList.add('modal-acik');
  kyYeniSiparisAlanTemizle();sgaReset();sgaInitEvents();document.getElementById('sip-modal-bas').textContent='Yeni Sipariş';document.getElementById('sm-id').value='';['sm-no','sm-musteri','sm-detay','sm-uyari','sm-notlar','sm-web-no','sm-alici','sm-telefon','sm-adres','wa-quick-text'].forEach(id=>{const e=document.getElementById(id);if(e)e.value=''});document.getElementById('sm-oncelik').value='normal';document.getElementById('sm-no').disabled=false;kySiparisNoOtomatikDoldur();document.getElementById('sm-urun').innerHTML='<option value="">Ürün tipi seçiniz</option>'+[...new Set(sablonlar.map(s=>s.urun_tipi).filter(Boolean))].map(u=>`<option value="${u}">${u}</option>`).join('');smUrunSifirla();metalSeciciRender(null);etiketSiparisSelectRender(null);document.getElementById('sm-durum').innerHTML=durumlar.map(d=>`<option value="${d.id}">${d.ikon} ${d.ad}</option>`).join('');document.getElementById('sm-atanan').innerHTML='<option value="">Atanmadı</option>'+kullanicilar.filter(u=>u.aktif).map(u=>`<option value="${u.id}">${u.ad_soyad||u.kullanici_adi} (${u.rol})</option>`).join('');smUrunDegis();renderUretimSablonlariCheckbox([]);const tw=document.getElementById('sip-timeline-wrap');const tl=document.getElementById('sip-timeline');if(tw)tw.style.display='none';if(tl)tl.innerHTML='<div class="sip-timeline-empty">Geçmiş yok</div>';document.getElementById('sip-modal').style.display='flex';kySiparisIsimEventleriBagla();kySiparisIsimEventleriBagla();sipExtraToggle(false)}

function renderUretimSablonlariCheckbox(seciliIds){
  const box=document.getElementById('sm-uretim-sablonlar');
  if(!box) return;
  box.innerHTML='<span style="font-size:12px;color:var(--t3)">Yükleniyor...</span>';

  // Relative URL — index.php ile aynı dizinde (siparisler/)
  // uretim/api/sablonlar.php buradan erişilebilir
  const apiUrl = 'uretim/api/sablonlar.php';

  fetch(apiUrl)
    .then(r=>{
      if(!r.ok) throw new Error('HTTP '+r.status);
      return r.json();
    })
    .then(list=>{
      if(!Array.isArray(list)||!list.length){
        box.innerHTML='<span style="font-size:12px;color:var(--t3)">Üretim şablonu yok. Önce üretim panelinden şablon ekleyin.</span>';
        return;
      }
      const aktif = list.filter(s=>s.active!==false);
      if(!aktif.length){
        box.innerHTML='<span style="font-size:12px;color:var(--t3)">Aktif üretim şablonu yok.</span>';
        return;
      }
      box.innerHTML = aktif.map(s=>{
        const sid = String(s.id);
        const checked = seciliIds.map(String).includes(sid) ? 'checked' : '';
        const tip = tsvIsKesimProd(s) ? 'SVG' : 'PNG';
        const icon = s.icon||'📄';
        return `<label style="display:flex;align-items:center;gap:6px;font-size:12px;padding:5px 8px;background:var(--s1);border:1px solid var(--b1);border-radius:6px;cursor:pointer;user-select:none;white-space:nowrap">
          <input type="checkbox" class="uretim-sablon-cb" value="${sid}" ${checked} style="accent-color:var(--acc)">
          <span>${icon} ${s.name}</span>
          <span style="font-size:9px;color:var(--t3);background:var(--s2);padding:1px 5px;border-radius:3px">${tip}</span>
        </label>`;
      }).join('');
    })
    .catch(e=>{
      box.innerHTML=`<span style="font-size:12px;color:var(--red)">⚠ Şablonlar yüklenemedi (${e.message}). Üretim modülü kurulu mu?</span>`;
    });
}
/* === Urun secimi (ikas katalogu) — elle sipariste urun tipi/sablon secilmez (05.12.2026) ===
   Kipler: 'urun' (yeni siparis / urunlu elle siparis), 'ikas' (ikas'tan gelen: urun ikas'tan, degismez), 'eski' (ikas oncesi sablonlu siparis).
   Parcalar urunden gelir (Urun esleme ekrani ya da urun adi kurali); folyo urunun eslemesinden siparise kopyalanir, sonra siparis bazinda eklenip cikarilir. */
let smMod='urun', smUrunBilgi=null, smDuzenlenen=null, _smAraZaman=null, _smAraSira=0;
function smSeciliUrunId(){return (document.getElementById('sm-ikas-urun')?.value||'').trim();}
function smUrunModu(mod){
  smMod=mod;
  const g=(id,v)=>{const e=document.getElementById(id);if(e)e.hidden=!v;};
  g('sm-urun-ara-kutu',mod==='urun'&&!smSeciliUrunId());
  g('sm-urun-secili',mod!=='eski');
  g('sm-urun-eski',mod==='eski');
  const lb=document.getElementById('sm-urun-etiket');
  if(lb)lb.textContent=mod==='eski'?'Ürün tipi (eski sipariş)':(mod==='ikas'?'Ürün (ikas siparişi)':'Ürün (ikas kataloğu)');
}
function smUrunSifirla(){
  smUrunBilgi=null;smDuzenlenen=null;
  const h=document.getElementById('sm-ikas-urun');if(h)h.value='';
  const a=document.getElementById('sm-urun-ara');if(a)a.value='';
  const s=document.getElementById('sm-urun-sonuc');if(s){s.innerHTML='';s.hidden=true;}
  const k=document.getElementById('sm-urun-secili');if(k)k.innerHTML='';
  smParcaKutulari([]);
  smUrunModu('urun');
  smFolyoAlani(null);
}
function smUrunAra(){
  clearTimeout(_smAraZaman);
  const q=(document.getElementById('sm-urun-ara')?.value||'').trim();
  const box=document.getElementById('sm-urun-sonuc');
  if(q.length<2){box.innerHTML='';box.hidden=true;return;}
  _smAraZaman=setTimeout(async()=>{
    const sira=++_smAraSira;
    const r=await apiFetch('GET','api/ikas_urun.php?q='+encodeURIComponent(q));
    if(sira!==_smAraSira)return;
    const l=Array.isArray(r)?r:[];
    box.hidden=false;
    box.innerHTML=l.length?l.map(u=>`<button type="button" class="sm-urun-satir" data-id="${esc(u.id)}">${u.gorsel?`<img src="${esc(u.gorsel)}" alt="" loading="lazy">`:'<span class="sm-urun-gorselsiz"></span>'}<span><b>${esc(u.ad)}</b>${u.sku?`<small>${esc(u.sku)}</small>`:''}${u.aktif?'':'<small>ikas’ta pasif</small>'}</span></button>`).join(''):'<div class="sm-urun-bos">Ürün bulunamadı. Katalog Ürün eşleme ekranından çekilir.</div>';
    box.querySelectorAll('.sm-urun-satir').forEach(b=>b.onclick=()=>smUrunSec(b.dataset.id));
  },250);
}
/* Urun secildi: bilgi + parcalar. duzenle: mevcut siparisin parcalari da listede kalir (isaretleri adimlardan). */
async function smUrunSec(id,opt={}){
  const b=await apiFetch('GET','api/ikas_urun.php?id='+encodeURIComponent(id));
  if(!b||b.hata){bil((b&&b.hata)||'Ürün yüklenemedi','hata');return;}
  smUrunBilgi=b;
  document.getElementById('sm-ikas-urun').value=b.id;
  const s=document.getElementById('sm-urun-sonuc');if(s){s.innerHTML='';s.hidden=true;}
  smUrunModu('urun');
  smSeciliCiz(b);
  let parcalar=Array.isArray(b.parcalar)?b.parcalar.slice():[];
  if(opt.duzenle&&smDuzenlenen){kyAsamaListesi(smDuzenlenen).forEach(a=>{if(!parcalar.includes(a.id))parcalar.push(a.id);});}
  smParcaKutulari(parcalar);
}
function smSeciliCiz(b){
  const k=document.getElementById('sm-urun-secili');if(!k)return;
  const ikas=smMod==='ikas';
  const uyari=[];
  if(b.parca_eksik)uyari.push('<span class="sm-isaret" title="Üründen parça çıkmadı: Ürün eşleme ekranında parçalarını gir">Parça eşlenmemiş</span>');
  if(!ikas&&b.folyo_eksik)uyari.push('<span class="sm-isaret" title="Ürünün folyo eşlemesi yok: siparişe folyo gelmez">Folyo eşlenmemiş</span>');
  const parca=Array.isArray(b.parcalar)&&b.parcalar.length?b.parcalar.join(', '):(b.uretim===false?'Üretim gerekmez':'—');
  const folyo=Array.isArray(b.folyolar)&&b.folyolar.length?b.folyolar.map(f=>(f.adet>1?f.adet+'× ':'')+f.ad).join(', '):'yok';
  k.innerHTML=`<div class="sm-urun-kart">${b.gorsel?`<img src="${esc(b.gorsel)}" alt="">`:''}<div class="sm-urun-bilgi"><b>${esc(b.ad||'')}</b>
    ${b.kategori_ad?`<small>Kategori: ${esc(b.kategori_ad)}</small>`:''}
    ${b.parcalar!==undefined?`<small>Parçalar: ${esc(parca)}${b.parca_kaynak==='kural'?' (ürün adından)':''}</small>`:''}
    ${!ikas&&b.folyolar!==undefined?`<small>${smSeciliUrunId()&&document.getElementById('sm-id').value?'Ürünün folyo eşlemesi':'Gelecek folyolar'}: ${esc(folyo)}</small>`:''}
    ${uyari.length?`<div class="sm-isaretler">${uyari.join('')}</div>`:''}</div>
    ${ikas?'<small class="sm-urun-not">ikas siparişi: ürün ikas’tan gelir.</small>':'<button type="button" class="sm-urun-degistir" onclick="smUrunDegistir()">Değiştir</button>'}</div>`;
}
function smUrunDegistir(){
  document.getElementById('sm-ikas-urun').value='';
  const k=document.getElementById('sm-urun-secili');if(k)k.innerHTML='';
  smUrunModu('urun');
  const a=document.getElementById('sm-urun-ara');if(a){a.value='';a.focus();}
}
/* Eski siparisi urunlu yapmak (istege bagli): eski sablon secimi birakilir, urun aranir. */
function smEskidenUrune(){smUrunModu('urun');const a=document.getElementById('sm-urun-ara');if(a)a.focus();}
function smParcaKutulari(liste){
  const el=document.getElementById('sm-asamalar-list');if(!el)return;
  el.innerHTML=(liste||[]).map(p=>`<label style="display:flex;gap:6px;align-items:center;font-size:12px;padding:3px 0;cursor:pointer;color:var(--t1)"><input type="checkbox" class="sm-cb" data-id="${esc(p)}" data-icon="" data-label="${esc(p)}" checked><span>${esc(p)}</span></label>`).join('');
}
/* Duzenlemede siparisin kipine gore urun alani. */
async function smDuzenleUrunHazirla(o){
  smDuzenlenen=o;
  if(o.ikas_urun_id){
    await smUrunSec(o.ikas_urun_id,{duzenle:true});
  }else if(o.ikas_kaynak_urun){
    smUrunModu('ikas');
    smSeciliCiz({ad:o.ikas_kaynak_urun,kategori_ad:o.kategori_ad||'',parca_eksik:!!+o.parca_eksik});
    smParcaKutulari(kyAsamaListesi(o).map(a=>a.id));
  }else{
    smUrunModu('eski');
    const sel=document.getElementById('sm-urun');
    if(o.urun_tipi&&![...sel.options].some(x=>x.value===o.urun_tipi)){const op=document.createElement('option');op.value=o.urun_tipi;op.textContent=o.urun_tipi;sel.appendChild(op);}
    sel.value=o.urun_tipi||'';
    smUrunDegis();
    if(!document.querySelector('.sm-cb'))smParcaKutulari(kyAsamaListesi(o).map(a=>a.id));
  }
  smFolyoAlani(o.id);
}
/* Kaydette gonderilecek urun tipi (urunlu sipariste sunucu ustune yazar). */
function smUrunTipiAl(){
  if(smMod==='urun')return (smUrunBilgi&&smUrunBilgi.urun_tipi)||'ikas ürünü';
  if(smMod==='ikas')return (smDuzenlenen&&smDuzenlenen.urun_tipi)||'';
  return document.getElementById('sm-urun').value;
}
/* Kayit yanitindaki urun sonucu: folyo / parca bilgisi. */
function kyUrunSonucBildir(r,mesaj){
  const u=r&&r.urun;
  if(u&&u.hata){bil(u.hata,'hata');return;}
  const ek=[];
  if(u&&u.folyo_eklenen)ek.push(u.folyo_eklenen+' folyo üründen geldi');
  if(u&&u.parca_eksik)ek.push('Parça eşlenmemiş');
  else if(u&&u.folyo_eksik)ek.push('Folyo eşlenmemiş');
  bil(mesaj+(ek.length?' · '+ek.join(' · '):''));
}
/* Siparis folyolari (yalniz bu siparis; urunun eslemesi degismez). sid null: alan gizli (yeni sipariste folyo kayittan sonra gelir). */
async function smFolyoAlani(sid){
  const w=document.getElementById('sm-folyo-wrap');if(!w)return;
  if(!sid){w.hidden=true;w.dataset.sid='';return;}
  w.hidden=false;w.dataset.sid=sid;
  const r=await apiFetch('GET','api/siparis_folyo.php?sid='+encodeURIComponent(sid));
  smFolyoCiz(r);
}
function smFolyoCiz(r){
  const w=document.getElementById('sm-folyo-wrap');if(!w)return;
  if(!r||r.hata){w.querySelector('.sm-folyo-liste').innerHTML=`<div class="sm-urun-bos">${esc((r&&r.hata)||'Folyolar yüklenemedi')}</div>`;return;}
  const durum={kesildi:'kesildi',kuyrukta:'kuyrukta',bekliyor:'bekliyor'};
  w.querySelector('.sm-folyo-liste').innerHTML=(r.kalemler||[]).length?r.kalemler.map(k=>`<div class="sm-folyo-satir"><span>${k.adet>1?k.adet+'× ':''}${esc(k.tur)}${k.mod==='ozel'&&k.ozel?' — '+esc(k.ozel):''}<small>${k.kaynak==='elle'?'elle':'üründen'} · ${durum[k.durum]||esc(k.durum)}</small></span><button type="button" class="sm-urun-degistir" onclick="smFolyoIslem('sil',${k.id})">Çıkar</button></div>`).join(''):'<div class="sm-urun-bos">Bu siparişte folyo yok.</div>';
  const sel=w.querySelector('#sm-folyo-tur');
  if(sel&&!sel.options.length)sel.innerHTML=(r.turler||[]).map(t=>`<option value="${t.id}">${esc(t.ad)}</option>`).join('');
  (r.uyari||[]).forEach(u=>bil(u,'hata'));
}
async function smFolyoIslem(eylem,kid){
  const w=document.getElementById('sm-folyo-wrap');const sid=parseInt(w?.dataset.sid||'0',10);if(!sid)return;
  const veri={sid,eylem};
  if(eylem==='sil'){if(!confirm('Bu folyo kalemi yalnız bu siparişten çıkarılsın mı? (Ürünün eşlemesi değişmez)'))return;veri.kid=kid;}
  else{veri.tur_id=parseInt(w.querySelector('#sm-folyo-tur').value,10);veri.adet=parseInt(w.querySelector('#sm-folyo-adet').value,10)||1;}
  const r=await apiFetch('POST','api/siparis_folyo.php',veri);
  if(r&&r.hata){bil(r.hata,'hata');return;}
  smFolyoCiz(r);bil(eylem==='sil'?'Folyo çıkarıldı ✓':'Folyo eklendi ✓');
}
function smUrunDegis(){const ut=document.getElementById('sm-urun').value;if(!ut){document.getElementById('sm-asamalar-list').innerHTML='';return;}const sablon=getSablon(ut),steps=sablon?sablon.asamalar:[];document.getElementById('sm-asamalar-list').innerHTML=steps.map(st=>`<label style="display:flex;gap:6px;align-items:center;font-size:12px;padding:3px 0;cursor:pointer;color:var(--t1)"><input type="checkbox" class="sm-cb" data-id="${st.id}" data-icon="${st.icon}" data-label="${st.label}" checked><span>${st.icon} ${st.label}</span></label>`).join('')}
async function sipDuzenle(id){const o=siparisler.find(x=>x.id==id);if(!o)return;
  // Önce modalı aç (şablonları sıfırlar)
  const mevcutUretimIds = Array.isArray(o.uretim_sablonlari) ? o.uretim_sablonlari.map(String) : (typeof o.uretim_sablonlari==='string'&&o.uretim_sablonlari ? JSON.parse(o.uretim_sablonlari).map(String) : []);
  await sipModalAc();
  document.getElementById('sip-modal-bas').textContent='Siparişi Düzenle';
  document.getElementById('sm-id').value=id;
  document.getElementById('sm-no').value=o.siparis_no;
  document.getElementById('sm-no').disabled=true;
  document.getElementById('sm-musteri').value=o.musteri_adi||'';
  await smDuzenleUrunHazirla(o);
  document.getElementById('sm-oncelik').value=o.oncelik;
  document.getElementById('sm-durum').value=o.durum_id||'';
  document.getElementById('sm-atanan').value=o.atanan_kullanici_id||'';
  document.getElementById('sm-detay').value=o.detaylar||'';
  document.getElementById('sm-uyari').value=o.uyari_notu||'';
  document.getElementById('sm-notlar').value=o.notlar||'';
  if(document.getElementById('sm-web-no'))document.getElementById('sm-web-no').value=o.web_siparis_no||'';
  if(document.getElementById('sm-alici'))document.getElementById('sm-alici').value=o.alici_adi||'';
  if(document.getElementById('sm-telefon'))document.getElementById('sm-telefon').value=o.telefon||'';
  if(document.getElementById('sm-adres'))document.getElementById('sm-adres').value=o.adres||'';
  if(document.getElementById('iki-wa-cift'))document.getElementById('iki-wa-cift').value=o.detaylar||'';
  if(document.getElementById('iki-wa-teslimat'))document.getElementById('iki-wa-teslimat').value=o.whatsapp_raw||'';
  if(document.getElementById('sm-web-no'))document.getElementById('sm-web-no').value=o.web_siparis_no||'';
  if(document.getElementById('sm-alici'))document.getElementById('sm-alici').value=o.alici_adi||'';
  if(document.getElementById('sm-telefon'))document.getElementById('sm-telefon').value=o.telefon||'';
  if(document.getElementById('sm-adres'))document.getElementById('sm-adres').value=o.adres||'';
  if(document.getElementById('wa-quick-text'))document.getElementById('wa-quick-text').value=o.whatsapp_raw||'';
  const mevcutAdimlar=o.adimlar||{};
  document.querySelectorAll('.sm-cb').forEach(cb=>{cb.checked=Object.prototype.hasOwnProperty.call(mevcutAdimlar,cb.dataset.id)});
  // Üretim şablonlarını daha önce seçilmişleri işaretleyerek yükle
  renderUretimSablonlariCheckbox(mevcutUretimIds);
  metalSeciciRender(o.metal_renk||null);etiketSiparisSelectRender(o.etiket_sablon_id||null);
  if((o.uyari_notu&&String(o.uyari_notu).trim())||(o.notlar&&String(o.notlar).trim())) sipExtraToggle(true);
  siparisTimelineYukle(id);
  sgaInitEvents();
  await sgaVarOlanlariYukle(id);
}
function sipModalKapat(){ document.body.classList.remove('modal-acik');document.getElementById('sip-modal').style.display='none';document.getElementById('sm-no').disabled=false;sgaLightboxKapat();sgaReset()}

function kySiparisDetayKontrolEt(){
  const el = document.getElementById('sm-detay');
  if(!el) return true;

  const raw = String(el.value || '').trim();
  if(!raw) return true;

  const tarihMatch = raw.match(/\b\d{1,2}[.\-/]\d{1,2}[.\-/]\d{2,4}\b/);
  const tarih = tarihMatch ? tarihMatch[0] : '';
  let isim = tarih ? raw.replace(tarih, '').trim() : raw;
  isim = isim.replace(/[,\-–|]+$/g,'').trim();

  const duz = kyCiftIsimAmpersandDuzelt(isim);
  if(duz && duz !== isim){
    el.value = [duz, tarih].filter(Boolean).join(' ');
    return true;
  }

  if(duz && !/[&+]/.test(duz) && !/\sve\s/i.test(duz)){
    if(typeof bil === 'function') bil('Çift isimlerinde & olmalı. Örn: Ayşe & Mehmet','hata');
    else alert('Çift isimlerinde & olmalı. Örn: Ayşe & Mehmet');
    return false;
  }
  return true;
}

async function sipKaydet(){
  kySiparisIsimAlanlariniDuzelt();
  if(!kySiparisDetayKontrolEt()) return;let id=document.getElementById('sm-id').value,sn=document.getElementById('sm-no').value.trim(),ma=document.getElementById('sm-musteri').value.trim(),ut=smUrunTipiAl();if(!sn)return bil('Sipariş No zorunlu','hata');if(smMod==='urun'&&!smSeciliUrunId()){bil('ikas ürününü seç','hata');document.getElementById('sm-urun-ara')?.focus();return;}if(smMod==='eski'&&!ut){const devamUrunTipi=await urunTipiSecModalGoster();if(!devamUrunTipi)return;ut=document.getElementById('sm-urun').value;}
  /* Metal zorunlu kontrol */
  if(!metalSecimAl()){ metalZorunluAc(); return; }
  // Seçili üretim şablonları
  let seciliUretimSablonlar=[...document.querySelectorAll('.uretim-sablon-cb:checked')].map(cb=>cb.value);
  /* Üretim şablonu boş uyarısı — zorunlu değil, sadece uyarı */
  if(!seciliUretimSablonlar.length){
    const devamEt = await uretimSablonUyarisiGoster();
    if(!devamEt) return;
    seciliUretimSablonlar=[...document.querySelectorAll('.uretim-sablon-cb:checked')].map(cb=>cb.value);
    if(!seciliUretimSablonlar.length && Array.isArray(window.__ky_popup_secili_uretim_sablonlari)){
      seciliUretimSablonlar = window.__ky_popup_secili_uretim_sablonlari.slice();
    }
  }
  if((!seciliUretimSablonlar.length) && Array.isArray(window.__ky_popup_secili_uretim_sablonlari)){
    seciliUretimSablonlar = window.__ky_popup_secili_uretim_sablonlari.slice();
  }
  const _metal = metalSecimAl(); // null veya 'gold', 'gumus' vb.
  const payload={siparis_no:sn,musteri_adi:kyAdTitleCase(ma)||sn,urun_tipi:ut,ikas_urun_id:(smMod==='urun'?smSeciliUrunId():undefined),oncelik:document.getElementById('sm-oncelik').value,durum_id:parseInt(document.getElementById('sm-durum').value)||1,atanan_kullanici_id:document.getElementById('sm-atanan').value||null,detaylar:kyDetayStandardize(document.getElementById('sm-detay').value),uyari_notu:document.getElementById('sm-uyari').value,notlar:document.getElementById('sm-notlar').value,web_siparis_no:(document.getElementById('sm-web-no')?.value||''),alici_adi:(document.getElementById('sm-alici')?.value||''),telefon:(document.getElementById('sm-telefon')?.value||''),adres:(document.getElementById('sm-adres')?.value||''),whatsapp_raw:(document.getElementById('wa-quick-text')?.value||''),uretim_sablonlari:seciliUretimSablonlar,metal_renk:_metal||'',etiket_sablon_id:(document.getElementById('sm-etiket-sablon')?.value||null)};
  const seciliAdimlar={};document.querySelectorAll('.sm-cb').forEach(cb=>{if(cb.checked)seciliAdimlar[cb.dataset.id]=false});let r;if(id){payload.id=parseInt(id);payload.adimlar_duzenle=seciliAdimlar;r=await apiFetch('PUT','api/siparisler.php',payload)}else{payload.adimlar=seciliAdimlar;r=await apiFetch('POST','api/siparisler.php',payload)}if(r.hata)return bil(r.hata,'hata');const kayitId=id||r.id;if(!(await sgaBekleyenleriYukle(kayitId)))return;sipModalKapat();yukle();kyUrunSonucBildir(r,id?'Güncellendi ✓':'Eklendi ✓')}
function sablonModalAc(s=null){document.getElementById('sbm-bas').textContent=s?'Şablonu Düzenle':'Yeni Ürün Şablonu';document.getElementById('sbm-id').value=s?s.id:'';document.getElementById('sbm-ad').value=s?s.urun_tipi:'';document.getElementById('sbm-sira').value=s?s.sira:'';const list=document.getElementById('sbm-asamalar');list.innerHTML='';(s?s.asamalar:[]).forEach(a=>sbmEkle(a));document.getElementById('sablon-modal').style.display='flex'}
function sablonKapat(){document.getElementById('sablon-modal').style.display='none'}
function sbmEkle(a=null){const row=document.createElement('div');row.className='ae-row';row.innerHTML=`<input placeholder="🌸" class="ae-icon" value="${a?a.icon:''}" data-f="icon"><input placeholder="Aşama adı" value="${a?a.label:''}" data-f="label"><button class="rm-btn" onclick="this.parentNode.remove()">×</button>`;document.getElementById('sbm-asamalar').appendChild(row)}
async function sablonKaydet(){const id=document.getElementById('sbm-id').value,ut=document.getElementById('sbm-ad').value.trim();if(!ut)return bil('Ürün adı zorunlu','hata');const rows=document.querySelectorAll('#sbm-asamalar .ae-row'),asamalar=[];rows.forEach((r,i)=>{const icon=r.querySelector('[data-f=icon]').value.trim()||'⚪',label=r.querySelector('[data-f=label]').value.trim();if(!label)return;asamalar.push({id:'a'+i,label,icon})});if(!asamalar.length)return bil('En az 1 aşama ekle','hata');const payload={urun_tipi:ut,asamalar,sira:parseInt(document.getElementById('sbm-sira').value)||99};let r;if(id){payload.id=parseInt(id);r=await apiFetch('PUT','api/sablonlar.php',payload)}else r=await apiFetch('POST','api/sablonlar.php',payload);if(r.hata)return bil(r.hata,'hata');resetCache();sablonlar=await getSablonlar();sablonKapat();renderSablonlar();bil('Kaydedildi ✓')}
async function sablonSil(id){if(!confirm('Şablonu sil?'))return;await apiFetch('DELETE','api/sablonlar.php?id='+id);resetCache();sablonlar=await getSablonlar();renderSablonlar()}
function renderSablonlar(){document.getElementById('sablon-panel').innerHTML=sablonlar.map(s=>`<div class="pkart"><div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px"><div class="pkart-bas" style="margin:0">${s.urun_tipi}</div><div style="display:flex;gap:6px"><button class="btn" onclick='sablonModalAc(${JSON.stringify(s)})'>✏️ Düzenle</button><button class="del-btn" onclick="sablonSil(${s.id})">×</button></div></div><div style="display:flex;gap:6px;flex-wrap:wrap">${s.asamalar.map(a=>`<span style="background:var(--s2);border:1px solid var(--b1);padding:3px 10px;border-radius:20px;font-size:11px;font-family:monospace">${a.icon} ${a.label}</span>`).join('')}</div></div>`).join('')}
function durumModalAc(d=null){document.getElementById('dm-bas').textContent=d?'Durumu Düzenle':'Yeni Durum';document.getElementById('dm-id').value=d?d.id:'';document.getElementById('dm-ad').value=d?d.ad:'';document.getElementById('dm-ikon').value=d?d.ikon:'⚪';document.getElementById('dm-renk').value=d?d.renk:'#888888';document.getElementById('dm-sira').value=d?d.sira:'';document.getElementById('dm-dus').checked=d?!!d.listeden_dus:false;document.getElementById('durum-modal').style.display='flex'}
function durumKapat(){document.getElementById('durum-modal').style.display='none'}
async function durumKaydet(){const id=document.getElementById('dm-id').value,ad=document.getElementById('dm-ad').value.trim();if(!ad)return bil('Ad zorunlu','hata');const payload={ad,ikon:document.getElementById('dm-ikon').value,renk:document.getElementById('dm-renk').value,sira:parseInt(document.getElementById('dm-sira').value)||99,listeden_dus:document.getElementById('dm-dus').checked?1:0};let r;if(id){payload.id=parseInt(id);r=await apiFetch('PUT','api/durumlar.php',payload)}else r=await apiFetch('POST','api/durumlar.php',payload);if(r.hata)return bil(r.hata,'hata');resetCache();durumlar=await getDurumlar();durumKapat();renderDurumlar();bil('Kaydedildi ✓')}
async function durumSil(id){if(!confirm('Durumu sil?'))return;await apiFetch('DELETE','api/durumlar.php?id='+id);resetCache();durumlar=await getDurumlar();renderDurumlar()}
function renderDurumlar(){document.getElementById('durum-panel').innerHTML=durumlar.map(d=>`<div class="pkart" style="display:flex;align-items:center;justify-content:space-between"><div style="display:flex;align-items:center;gap:10px"><span style="font-size:18px">${d.ikon}</span><div><div style="font-weight:700;color:var(--t1)">${d.ad}</div><div style="font-size:11px;color:var(--t3)">Sıra: ${d.sira}${d.listeden_dus?' • Arşive atar':''}</div></div></div><div style="display:flex;gap:6px"><button class="btn" onclick='durumModalAc(${JSON.stringify(d)})'>✏️ Düzenle</button><button class="del-btn" onclick="durumSil(${d.id})">×</button></div></div>`).join('')}
function kmRolDegis(){document.getElementById('km-yetki-wrap').style.display=document.getElementById('km-rol').value==='personel'?'block':'none'}
function kulModalAc(k=null){document.getElementById('km-bas').textContent=k?'Kullanıcıyı Düzenle':'Yeni Kullanıcı';document.getElementById('km-id').value=k?k.id:'';document.getElementById('km-kadi').value=k?k.kullanici_adi:'';document.getElementById('km-sifre').value='';document.getElementById('km-ad').value=k?k.ad_soyad:'';document.getElementById('km-rol').value=k?k.rol:'personel';document.getElementById('km-yetkiler').innerHTML=YETKI_LIST.map(y=>{const sec=k&&k.yetkiler&&k.yetkiler.includes(y.id)?'checked':'';return `<label class="yetki-item"><input type="checkbox" value="${y.id}" ${sec}> ${y.ad}</label>`}).join('');kmRolDegis();document.getElementById('kul-modal').style.display='flex'}
function kulKapat(){document.getElementById('kul-modal').style.display='none'}
async function kulKaydet(){const id=document.getElementById('km-id').value,kullanici_adi=document.getElementById('km-kadi').value.trim(),sifre=document.getElementById('km-sifre').value,ad_soyad=document.getElementById('km-ad').value.trim(),rol=document.getElementById('km-rol').value;if(!kullanici_adi||!ad_soyad)return bil('Kullanıcı adı ve ad soyad zorunlu','hata');if(!id&&!sifre)return bil('Yeni kullanıcı için şifre zorunlu','hata');const yetkiler=rol==='personel'?[...document.querySelectorAll('#km-yetkiler input:checked')].map(i=>i.value):['tam_yetki'];const payload={kullanici_adi,ad_soyad,rol,yetkiler};if(sifre)payload.sifre=sifre;let r;if(id){payload.id=parseInt(id);r=await apiFetch('PUT','api/kullanicilar.php',payload)}else r=await apiFetch('POST','api/kullanicilar.php',payload);if(r.hata)return bil(r.hata,'hata');resetCache();kullanicilar=await apiFetch('GET','api/kullanicilar.php');kulKapat();renderKullanicilar();bil('Kaydedildi ✓')}
async function kulSil(id){if(!confirm('Kullanıcıyı sil?'))return;await apiFetch('DELETE','api/kullanicilar.php?id='+id);kullanicilar=await apiFetch('GET','api/kullanicilar.php');renderKullanicilar()}
async function kulAktif(id,aktif){await apiFetch('PUT','api/kullanicilar.php',{id,aktif});kullanicilar=await apiFetch('GET','api/kullanicilar.php');renderKullanicilar()}
function renderKullanicilar(){const el=document.getElementById('kul-panel');if(!el)return;el.innerHTML=(kullanicilar||[]).map(k=>`<div class="pkart" style="display:flex;align-items:center;justify-content:space-between"><div><div style="font-weight:700;color:var(--t1)">${esc(k.ad_soyad)} <span style="font-size:11px;color:var(--t3)">(@${esc(k.kullanici_adi)})</span></div><div style="font-size:11px;color:var(--t3)">${k.rol} • ${k.aktif?'Aktif':'Pasif'}</div></div><div style="display:flex;gap:6px;align-items:center"><button class="btn" onclick="kulModalAc(${esc(JSON.stringify(k))})">✏️ Düzenle</button><button class="btn" onclick="kulAktif(${k.id},${k.aktif?0:1})">${k.aktif?'Pasif Yap':'Aktif Yap'}</button><button class="del-btn" onclick="kulSil(${k.id})">×</button></div></div>`).join('')}
async function arsivdanGeriAl(id, siparisNo){
  if(!confirm(`${siparisNo} numaralı sipariş aktif listeye geri alınsın mı?`)) return;

  const r = await apiFetch('PUT', 'api/gonderilenler.php', { id });

  if(r.hata){
    bil(r.hata, 'hata');
    return;
  }

  bil('Sipariş aktif listeye geri alındı ✓');
  arsivYukle();
  if(aktifSekme === 'siparisler') yukle();
}

async function arsivYukle(){
  const panel = document.getElementById('arsiv-panel');
  panel.innerHTML = '<div class="yukluyor">yükleniyor...</div>';

  const d = await apiFetch('GET', 'api/gonderilenler.php');

  if(!Array.isArray(d) || !d.length){
    panel.innerHTML = '<div class="pkart">Arşiv boş</div>';
    return;
  }

  panel.innerHTML = d.map(o => `
    <div class="pkart">
      <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-start">
        <div>
          <div class="pkart-bas" style="margin-bottom:6px">${esc(o.siparis_no)}</div>
          <div style="font-size:15px;font-weight:800;color:var(--t1)">${esc(o.musteri_adi || '')}</div>
          <div style="font-size:12px;color:var(--t2);margin-top:4px">${esc(urunGorunen(o))}</div>
        </div>

        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:8px">
          <div style="font-size:12px;color:var(--t3)">Gönderim: ${esc(o.gonderim_tarihi || '')}</div>
          <button class="btn" onclick="arsivdanGeriAl(${o.id}, ${esc(JSON.stringify(String(o.siparis_no)))})">↩ Geri Al</button>
        </div>
      </div>
    </div>
  `).join('');
}
async function raporYukle(){
  try {
    const [genel, personel] = await Promise.all([
      apiFetch('GET','api/rapor.php?tip=genel'),
      apiFetch('GET','api/rapor.php?tip=personel')
    ]);
    if(genel && !genel.hata){
      document.getElementById('rapor-genel').innerHTML=
        `<div class="rapor-kart"><div class="rapor-n">${genel.aktif||0}</div><div class="rapor-l">Aktif</div></div>`+
        `<div class="rapor-kart"><div class="rapor-n" style="color:var(--red)">${genel.acil||0}</div><div class="rapor-l">Acil</div></div>`+
        `<div class="rapor-kart"><div class="rapor-n" style="color:var(--yel)">${genel.uyarili||0}</div><div class="rapor-l">Uyarılı</div></div>`+
        `<div class="rapor-kart"><div class="rapor-n" style="color:var(--grn)">${genel.arsiv||0}</div><div class="rapor-l">Teslim Edildi</div></div>`;
      const mx=Math.max(...(genel.durumlar||[]).map(d=>parseInt(d.sayi)||0),1);
      document.getElementById('rapor-durumlar').innerHTML=(genel.durumlar||[]).map(d=>
        `<div style="margin-bottom:10px"><div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:3px"><span>${d.ad}</span><span style="font-family:monospace;font-weight:700;color:var(--acc)">${d.sayi}</span></div>`+
        `<div class="progress-bar"><div class="progress-fill" style="width:${Math.round(((parseInt(d.sayi)||0)/mx)*100)}%"></div></div></div>`).join('')||'<div class="yukluyor">veri yok</div>';
    }
    if(Array.isArray(personel)){
      const pm=Math.max(...personel.map(p=>p.asama_sayisi||0),1);
      document.getElementById('rapor-personel').innerHTML=personel.map(p=>
        `<div style="margin-bottom:10px"><div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:3px">`+
        `<span style="font-family:monospace;font-weight:600;color:var(--acc)">${p.kullanici}</span>`+
        `<span style="color:var(--t2)">${p.asama_sayisi||0} aşama</span></div>`+
        `<div class="progress-bar"><div class="progress-fill" style="width:${Math.round(((p.asama_sayisi||0)/pm)*100)}%;background:var(--blu)"></div></div></div>`).join('')||'<div class="yukluyor">veri yok</div>';
    }
  } catch(e){ console.error('rapor hatası',e); }
  gunlukRapor(7);
}

async function gunlukRapor(gun, btn) {
  if(btn){ document.querySelectorAll('.sekme#sek-rapor .btn').forEach(b=>b.classList.remove('prime')); btn.classList.add('prime'); }
  // Bugün özeti
  try {
    const bugun = await apiFetch('GET','api/istatistik.php?tip=bugun');
    document.getElementById('gl-bugun').innerHTML =
      `<div style="background:var(--grnd);border:1.5px solid var(--grnb);border-radius:10px;padding:16px;text-align:center">`+
      `<div style="font-family:'IBM Plex Mono',monospace;font-size:28px;font-weight:700;color:var(--grn)">${bugun.hazirlanan||0}</div>`+
      `<div style="font-size:11px;color:var(--t3);margin-top:4px;text-transform:uppercase;letter-spacing:.08em">Bugün Hazırlanan</div></div>`+
      `<div style="background:var(--blud);border:1.5px solid var(--blub);border-radius:10px;padding:16px;text-align:center">`+
      `<div style="font-family:'IBM Plex Mono',monospace;font-size:28px;font-weight:700;color:var(--blu)">${bugun.kargolanan||0}</div>`+
      `<div style="font-size:11px;color:var(--t3);margin-top:4px;text-transform:uppercase;letter-spacing:.08em">Bugün Kargolanan</div></div>`;
  } catch(e){}
  // Tablo
  try {
    const rows = await apiFetch('GET',`api/istatistik.php?tip=rapor&gun=${gun}`);
    const bugunStr = new Date().toISOString().slice(0,10);
    if(!Array.isArray(rows)||!rows.length){ document.getElementById('gl-tablo').innerHTML='<div class="yukluyor">Henüz veri yok</div>'; return; }
    document.getElementById('gl-tablo').innerHTML =
      `<table style="width:100%;border-collapse:collapse">`+
      `<thead><tr>`+
      `<th style="font-family:'IBM Plex Mono',monospace;font-size:10px;color:var(--t3);text-transform:uppercase;letter-spacing:.1em;padding:6px 10px;text-align:left;border-bottom:2px solid var(--b1)">Tarih</th>`+
      `<th style="font-family:'IBM Plex Mono',monospace;font-size:10px;color:var(--t3);text-transform:uppercase;letter-spacing:.1em;padding:6px 10px;text-align:center;border-bottom:2px solid var(--b1)">Hazırlanan</th>`+
      `<th style="font-family:'IBM Plex Mono',monospace;font-size:10px;color:var(--t3);text-transform:uppercase;letter-spacing:.1em;padding:6px 10px;text-align:center;border-bottom:2px solid var(--b1)">Kargolanan</th>`+
      `<th style="font-family:'IBM Plex Mono',monospace;font-size:10px;color:var(--t3);text-transform:uppercase;letter-spacing:.1em;padding:6px 10px;text-align:center;border-bottom:2px solid var(--b1)">Toplam</th>`+
      `</tr></thead><tbody>`+
      rows.map(r=>{
        const isToday=r.tarih===bugunStr;
        const total=(parseInt(r.hazirlanan)||0)+(parseInt(r.kargolanan)||0);
        const d=new Date(r.tarih+'T00:00:00');
        const ds=d.toLocaleDateString('tr-TR',{weekday:'short',day:'numeric',month:'short'});
        return `<tr style="${isToday?'background:var(--acc2);font-weight:600':''}">`+
          `<td style="padding:9px 10px;border-bottom:1px solid var(--b1);font-size:13px${isToday?';color:var(--acc)':''}">${isToday?'📍 Bugün — ':''}${ds}</td>`+
          `<td style="padding:9px 10px;border-bottom:1px solid var(--b1);text-align:center;font-family:'IBM Plex Mono',monospace;font-size:14px;font-weight:700;color:var(--grn)">${r.hazirlanan||0}</td>`+
          `<td style="padding:9px 10px;border-bottom:1px solid var(--b1);text-align:center;font-family:'IBM Plex Mono',monospace;font-size:14px;font-weight:700;color:var(--blu)">${r.kargolanan||0}</td>`+
          `<td style="padding:9px 10px;border-bottom:1px solid var(--b1);text-align:center;font-family:'IBM Plex Mono',monospace;font-size:14px;font-weight:700;color:var(--acc)">${total}</td>`+
          `</tr>`;
      }).join('')+`</tbody></table>`;
  } catch(e){ document.getElementById('gl-tablo').innerHTML='<div class="yukluyor">Veri alınamadı</div>'; }
}
async function gecmisYukle(){const bas=document.getElementById('gc-bas').value,bit=document.getElementById('gc-bit').value;let url='api/siparis_gecmis.php';const qs=[];if(bas)qs.push('bas='+encodeURIComponent(bas));if(bit)qs.push('bit='+encodeURIComponent(bit));if(qs.length)url+='?'+qs.join('&');const d=await apiFetch('GET',url);document.getElementById('gecmis-panel').innerHTML=(Array.isArray(d)&&d.length)?d.map(g=>`<div class="pkart"><div class="log-row" style="border:none;padding:0"><div class="log-kim">${esc(g.kullanici||'-')}</div><div class="log-txt">${esc(g.islem||'')}</div><div class="log-tarih">${esc(g.tarih||'')}</div></div></div>`).join(''):'<div class="pkart">Kayıt bulunamadı</div>'}

function seciliUrunTipleriAl(){
  return [...document.querySelectorAll('.fp-urun-cb:checked')].map(cb=>cb.value);
}
/* Gorunen urun: ikas kategorisi (yalniz gorunum/filtre); yoksa eski urun_tipi. Uretim sablonu her zaman o.urun_tipi'den. */
function urunGorunen(o){return String((o&&(o.kategori_ad||o.urun_tipi))||'').trim();}
let _urunFiltreDegerleri=null;
function urunFiltreListesiGuncelle(arr){
  const set=new Set((arr||[]).map(urunGorunen).filter(Boolean));
  _urunFiltreDegerleri=[...set].sort((a,b)=>a.localeCompare(b,'tr'));
  const secili=new Set(seciliUrunTipleriAl());
  urunTipiCheckboxRender();
  document.querySelectorAll('.fp-urun-cb').forEach(cb=>{if(secili.has(cb.value))cb.checked=true;});
  urunTipiOzetGuncelle();
}
function urunTipiOzetGuncelle(){
  const el=document.getElementById('fp-urun-ozet');
  if(!el) return;
  const secili=seciliUrunTipleriAl();
  el.textContent = secili.length ? (secili.length+' ürün seçili') : 'Tümü';
}
function urunTipiCheckboxRender(){
  const box=document.getElementById('fp-urun-list');
  if(!box) return;
  const degerler=Array.isArray(_urunFiltreDegerleri)?_urunFiltreDegerleri:[];
  if(!degerler.length){
    box.innerHTML='<span style="font-size:12px;color:var(--t3)">'+(_urunFiltreDegerleri===null?'Yükleniyor...':'Ürün bulunamadı')+'</span>';
    return;
  }
  box.innerHTML=degerler.map(d=>{
    const v=esc(d);
    return `<label class="fp-check-item" data-label="${v.toLocaleLowerCase('tr-TR')}"><input type="checkbox" class="fp-urun-cb" value="${v}" onchange="urunTipiOzetGuncelle();filtreden()"> ${v}</label>`;
  }).join('');
  urunTipiOzetGuncelle();
}
function konseptSelectRender(){
  const sel=document.getElementById('fp-konsept');
  if(!sel) return;
  const secenekler=(_metalSecenekler&&_metalSecenekler.length)?_metalSecenekler:_METAL_VARSAYILAN;
  sel.innerHTML='<option value="">Tümü</option>'+secenekler.map(s=>`<option value="${esc(s.deger||'')}">${esc(s.etiket||s.deger||'')}</option>`).join('');
}
function urunTipiDropdownToggle(e){
  if(e) e.stopPropagation();
  const m=document.getElementById('fp-urun-multi');
  if(m) m.classList.toggle('open');
}
function urunTipiDropdownKapat(){
  const m=document.getElementById('fp-urun-multi');
  if(m) m.classList.remove('open');
}
document.addEventListener('click', function(e){
  const m=document.getElementById('fp-urun-multi');
  if(m && !m.contains(e.target)) m.classList.remove('open');
});
function urunTipiAra(q){
  q=String(q||'').toLocaleLowerCase('tr-TR').trim();
  document.querySelectorAll('#fp-urun-list .fp-check-item').forEach(l=>{
    const t=l.getAttribute('data-label')||'';
    l.style.display = (!q || t.includes(q)) ? 'flex' : 'none';
  });
}
function urunTipiHepsiniSec(){
  document.querySelectorAll('.fp-urun-cb').forEach(cb=>cb.checked=true);
  urunTipiOzetGuncelle();
  filtreden();
}
function urunTipiTemizle(){
  document.querySelectorAll('.fp-urun-cb').forEach(cb=>cb.checked=false);
  urunTipiOzetGuncelle();
  filtreden();
}
function urunTipiFiltreUygula(arr){
  const secili=(aktifFiltre.urun_tipleri||[]).filter(Boolean);
  if(!secili.length) return arr;
  return arr.filter(o=>secili.includes(urunGorunen(o)));
}
function konseptFiltreUygula(arr){
  const k=aktifFiltre.konsept||'';
  if(!k) return arr;
  return arr.filter(o=>String(o.metal_renk||'')===String(k));
}

function folyoFiltreUygula(arr){
  const f = aktifFiltre.folyo || '';
  if(!f) return arr;
  return arr.filter(o=>{
    // Sisteminizde folyo durumu sipariş objesinde bazen alan olarak, bazen UI bilgisinde tutuluyor.
    // Bu yüzden birkaç olası alan birlikte kontrol edilir.
    const raw = String(
      o.folyo_basildi ??
      o.folyo_basilmis ??
      o.folyo ??
      o.folyo_durum ??
      ''
    ).toLocaleLowerCase('tr-TR');

    let basildi = raw === '1' || raw === 'true' || raw === 'basildi' || raw === 'basıldı' || raw === 'evet';

    // Eğer DB alanı boşsa, admin listesinde kullanılan local folyo okuyucu varsa onu kullan.
    try{
      if(!raw && typeof folyoOku === 'function'){
        basildi = !!folyoOku(o.id);
      }
    }catch(e){}

    return f === 'basildi' ? basildi : !basildi;
  });
}

function filtreToggle(){const p=document.getElementById('filtre-panel');p.style.display=p.style.display==='none'?'flex':'none'}
function filtreden(){aktifFiltre={oncelik:document.getElementById('fp-oncelik').value,konsept:document.getElementById('fp-konsept').value,folyo:(document.getElementById('fp-folyo')?.value||''),urun_tipleri:seciliUrunTipleriAl(),durum_id:document.getElementById('fp-durum').value,tarih_bas:document.getElementById('fp-tb').value,tarih_bit:document.getElementById('fp-tbt').value,uyari:document.getElementById('fp-uyari').checked?1:'',benimkiler:document.getElementById('fp-benim').checked?1:''};aktifFiltreGoster();yukle()}
function filtreTemizle(){['fp-oncelik','fp-konsept','fp-folyo','fp-durum','fp-tb','fp-tbt'].forEach(id=>{const e=document.getElementById(id);if(e)e.value=''});document.querySelectorAll('.fp-urun-cb').forEach(cb=>cb.checked=false);urunTipiOzetGuncelle();document.getElementById('fp-uyari').checked=false;document.getElementById('fp-benim').checked=false;aktifFiltre={};aktifFiltreGoster();yukle()}
function aktifFiltreGoster(){const box=document.getElementById('aktif-flt'),et=[];if(aktifFiltre.oncelik)et.push(`Öncelik: ${aktifFiltre.oncelik}`);if(aktifFiltre.konsept)et.push(`Konsept: ${aktifFiltre.konsept}`);if(aktifFiltre.folyo)et.push(aktifFiltre.folyo==='basildi'?'Folyo: Basıldı':'Folyo: Basılmadı');if(aktifFiltre.urun_tipleri&&aktifFiltre.urun_tipleri.length)et.push(`Ürün: ${aktifFiltre.urun_tipleri.length} seçim`);if(aktifFiltre.durum_id)et.push(`Durum: ${aktifFiltre.durum_id}`);if(aktifFiltre.uyari)et.push('Uyarılı');if(aktifFiltre.benimkiler)et.push('Benimkiler');box.innerHTML=et.map(x=>`<span style="background:var(--acc2);color:var(--acc);border:1px solid var(--acc);padding:4px 8px;border-radius:20px;font-size:11px;font-family:'IBM Plex Mono',monospace">${x}</span>`).join('')}


let todoAcilYeni=false;
function esc(v){return String(v??'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;')}
function todoAcilSec(){
  todoAcilYeni=!todoAcilYeni;
  const b=document.getElementById('todo-acil-btn');
  if(b){b.style.opacity=todoAcilYeni?'1':'.45';b.style.transform=todoAcilYeni?'scale(1.05)':'scale(1)'}
}
async function todoYukle(){
  const box=document.getElementById('todo-list');
  if(!box) return;
  try{
    const d=await apiFetch('GET','api/admin_todo.php?limit=100');
    if(!Array.isArray(d)||!d.length){box.innerHTML='<div class="admin-todo-empty">Henüz yapılacak notu yok</div>';return;}
    box.innerHTML=d.map(t=>{
      const txt=esc(t.gorev||'');
      const kim=esc(t.ekleyen_kullanici||'-');
      const tarih=esc(t.olusturma_tarihi||'');
      const durum=t.durum||'bekliyor';
      const acil=parseInt(t.acil||0)===1;
      const sabit=parseInt(t.sabit||0)===1;
      const durumLabel=durum==='bitti'?'Bitti':(durum==='yapiliyor'?'Yapılıyor':'Bekliyor');
      const cls=['admin-todo-item',acil?'acil':'',sabit?'sabit':'',durum==='bitti'?'bitti':''].join(' ');
      const nextDurum=durum==='bekliyor'?'yapiliyor':(durum==='yapiliyor'?'bitti':'bekliyor');
      const durumIcon=durum==='bekliyor'?'▶':(durum==='yapiliyor'?'✓':'↺');
      return `<div class="${cls}">
        <div style="flex:1;min-width:0">
          <div class="admin-todo-text">${txt}</div>
          <div class="admin-todo-meta">
            <span>${kim} · ${tarih}</span>
            ${sabit?'<span class="admin-todo-badge">📌 Sabit</span>':''}
            ${acil?'<span class="admin-todo-badge acil">🔥 Acil</span>':''}
            <span class="admin-todo-badge">${durumLabel}</span>
          </div>
        </div>
        <div class="admin-todo-actions">
          <button class="admin-todo-mini ${durum==='bitti'?'ok':''}" onclick="todoDurum(${t.id},'${nextDurum}')" title="Durum değiştir">${durumIcon}</button>
          <button class="admin-todo-mini ${sabit?'ok':''}" onclick="todoAlan(${t.id},'sabit',${sabit?0:1})" title="Sabitle">📌</button>
          <button class="admin-todo-mini ${acil?'fire':''}" onclick="todoAlan(${t.id},'acil',${acil?0:1})" title="Acil">🔥</button>
          <button class="admin-todo-del" onclick="todoSil(${t.id})" title="Sil">×</button>
        </div>
      </div>`;
    }).join('');
  }catch(e){box.innerHTML='<div class="admin-todo-empty">Yapılacaklar yüklenemedi</div>';}
}
async function todoEkle(){
  const inp=document.getElementById('todo-input');
  const val=(inp?.value||'').trim();
  if(!val){bil('Not boş olamaz','hata');return;}
  const r=await apiFetch('POST','api/admin_todo.php',{gorev:val,acil:todoAcilYeni?1:0});
  if(r.hata){bil(r.hata,'hata');return;}
  inp.value='';
  if(todoAcilYeni) todoAcilSec();
  bil('Yapılacak notu eklendi ✓');
  todoYukle();
}
async function todoDurum(id,durum){
  const r=await apiFetch('PUT','api/admin_todo.php',{id,durum});
  if(r.hata){bil(r.hata,'hata');return;}
  todoYukle();
}
async function todoAlan(id,alan,deger){
  const payload={id}; payload[alan]=deger;
  const r=await apiFetch('PUT','api/admin_todo.php',payload);
  if(r.hata){bil(r.hata,'hata');return;}
  todoYukle();
}
async function todoSil(id){
  const r=await apiFetch('DELETE','api/admin_todo.php?id='+encodeURIComponent(id));
  if(r.hata){bil(r.hata,'hata');return;}
  bil('Yapılacak notu silindi ✓');
  todoYukle();
}

function odemePanelPara(tutar,birim){
  const n=Number(tutar||0);
  const v=n.toLocaleString('tr-TR',{minimumFractionDigits:0,maximumFractionDigits:2});
  return v+' '+(birim||'TL');
}
function odemePanelVadeLabel(gun,tarih){
  gun=parseInt(gun||0);
  if(gun<0) return 'GECİKTİ '+Math.abs(gun)+' gün';
  if(gun===0) return 'BUGÜN';
  if(gun===1) return 'YARIN';
  return gun+' gün kaldı';
}
async function yaklasanOdemeYukle(){
  const box=document.getElementById('yaklasan-odeme-list');
  if(!box) return;
  box.innerHTML='<div class="admin-payment-empty">yükleniyor...</div>';
  try{
    let d=await apiFetch('GET','api/yaklasan_odemeler_panel.php?gun=7&_='+Date.now());
    if(d && d.hata){
      d=await apiFetch('GET','api/odemeler.php?tip=yaklasan&gun=7&_='+Date.now());
    }
    if(!Array.isArray(d)||!d.length){
      box.innerHTML='<div class="admin-payment-empty">Yaklaşan ödeme yok</div>';
      return;
    }
    box.innerHTML=d.map(t=>{
      const gun=(typeof t.gun_farki!=='undefined')?parseInt(t.gun_farki):Math.ceil((new Date((t.vade_tarihi||'').replace(/-/g,'/'))-new Date())/86400000);
      const cls=gun<0?'gecikmis':(gun===0?'bugun':(gun===1?'yarin':''));
      const badgeCls=gun<0?'red':(gun===0?'orange':(gun===1?'yellow':''));
      const musteri=esc(t.musteri_adi||'-');
      const aciklama=esc(t.aciklama||'');
      const tarih=esc(t.vade_tarihi||'');
      const taksit=esc(t.taksit_no||'');
      const durum=esc(t.durum||'bekliyor');
      return `<div class="admin-payment-item ${cls}">
        <div class="admin-payment-top">
          <div class="admin-payment-name">${musteri}</div>
          <div class="admin-payment-money">${odemePanelPara(t.tutar,t.para_birimi)}</div>
        </div>
        <div class="admin-payment-desc">${aciklama?aciklama+' · ':''}Taksit ${taksit}</div>
        <div class="admin-payment-meta">
          <span class="admin-payment-badge ${badgeCls}">${odemePanelVadeLabel(gun,tarih)}</span>
          <span class="admin-payment-badge">${tarih}</span>
          <span class="admin-payment-badge">${durum}</span>
        </div>
      </div>`;
    }).join('');
  }catch(e){
    box.innerHTML='<div class="admin-payment-empty">Ödemeler yüklenemedi</div>';
  }
}


async function emanetCarileriYukleAdmin(seciliId=''){
  const sel=document.getElementById('emanet-cari-admin');
  if(!sel) return;
  const d=await apiFetch('GET','api/emanetler.php?mode=cariler');
  if(!Array.isArray(d)){sel.innerHTML='<option value="">Cari / dükkan seç</option>';return;}
  sel.innerHTML='<option value="">Cari / dükkan seç</option>'+d.map(c=>`<option value="${c.id}" ${String(c.id)===String(seciliId)?'selected':''}>${esc(c.cari_adi)}${Number(c.acik_sayi)>0?' ('+c.acik_sayi+')':''}</option>`).join('');
}
async function emanetCariAcAdmin(){
  const inp=document.getElementById('emanet-yeni-cari-admin');
  const ad=(inp?.value||'').trim();
  if(!ad){bil('Cari / dükkan adı yaz','hata');return;}
  const r=await apiFetch('POST','api/emanetler.php',{mode:'cari',cari_adi:ad});
  if(r.hata){bil(r.hata,'hata');return;}
  if(inp) inp.value='';
  await emanetCarileriYukleAdmin(r.id);
  bil('Cari açıldı ✓');
}
async function emanetleriYukleAdmin(){
  const box=document.getElementById('emanet-list-admin');
  if(!box) return;
  await emanetCarileriYukleAdmin(document.getElementById('emanet-cari-admin')?.value||'');
  const d=await apiFetch('GET','api/emanetler.php?durum=acik&limit=150');
  if(!Array.isArray(d)||!d.length){box.innerHTML='<div class="emanet-empty-admin">Açık emanet yok</div>';return;}

  const gruplar={};
  d.forEach(e=>{
    const cari=(e.cari_adi||e.cari_dukkan||'Cari seçilmedi').trim();
    if(!gruplar[cari]) gruplar[cari]=[];
    gruplar[cari].push(e);
  });

  box.innerHTML=Object.keys(gruplar).map(cari=>{
    const items=gruplar[cari].slice().sort((a,b)=>{
      const av=a.islem_tipi==='aldik'?1:0;
      const bv=b.islem_tipi==='aldik'?1:0;
      if(av!==bv) return av-bv; // Alınanlarımız en altta
      return String(a.olusturma_tarihi||'').localeCompare(String(b.olusturma_tarihi||''));
    });
    const satirlar=items.map(e=>{
      const tip=e.islem_tipi==='aldik'?'Alınan':'Verilen';
      return `<div class="emanet-item-admin ${e.islem_tipi==='aldik'?'aldik':'verdik'}">
        <div>
          <div class="emanet-detail-admin"><b>${esc(tip)}</b> · ${esc(e.malzeme||'')}<br>${esc(e.ekleyen_kullanici||'-')} | ${esc(e.kisi_adi||'-')}</div>
          <div class="emanet-meta-admin">${esc(e.olusturma_tarihi||'')}</div>
        </div>
        <div class="emanet-actions-admin">
          <button class="emanet-done-admin" onclick="emanetKapatAdmin(${e.id})" title="Kapandı">✓</button>
          <button class="emanet-del-admin" onclick="emanetSilAdmin(${e.id})" title="Sil">×</button>
        </div>
      </div>`;
    }).join('');
    return `<div class="emanet-cari-admin-card">
      <div class="emanet-cari-admin-title">${esc(cari)} <span>${items.length} kayıt</span></div>
      <div class="emanet-cari-admin-lines">${satirlar}</div>
    </div>`;
  }).join('');
}
async function emanetEkleAdmin(){
  const tip=document.getElementById('emanet-tip-admin')?.value||'verdik';
  const cari_id=(document.getElementById('emanet-cari-admin')?.value||'').trim();
  const malzeme=(document.getElementById('emanet-malzeme-admin')?.value||'').trim();
  const kisi=(document.getElementById('emanet-kisi-admin')?.value||'').trim();
  if(!cari_id||!malzeme||!kisi){bil('Cari, malzeme ve alan ismi zorunlu','hata');return;}
  const r=await apiFetch('POST','api/emanetler.php',{islem_tipi:tip,cari_id:parseInt(cari_id),malzeme:malzeme,kisi_adi:kisi});
  if(r.hata){bil(r.hata,'hata');return;}
  ['emanet-malzeme-admin','emanet-kisi-admin'].forEach(id=>{const x=document.getElementById(id); if(x) x.value='';});
  bil('Emanet kaydı eklendi ✓');
  emanetleriYukleAdmin();
}
async function emanetKapatAdmin(id){
  const r=await apiFetch('PUT','api/emanetler.php',{id});
  if(r.hata){bil(r.hata,'hata');return;}
  bil('Emanet kapandı ✓');
  emanetleriYukleAdmin();
}
async function emanetSilAdmin(id){
  if(!confirm('Bu emanet kaydı silinsin mi?')) return;
  const r=await apiFetch('DELETE','api/emanetler.php?id='+encodeURIComponent(id));
  if(r.hata){bil(r.hata,'hata');return;}
  bil('Emanet kaydı silindi ✓');
  emanetleriYukleAdmin();
}

async function malzemeNotlariYukle(){
  const box=document.getElementById('malzeme-list-admin');
  if(!box) return;
  const d=await apiFetch('GET','api/malzeme_notlari.php?limit=100');
  if(!Array.isArray(d)||!d.length){box.innerHTML='<div class="malzeme-empty">Henüz malzeme notu yok</div>';return;}
  box.innerHTML=d.map(n=>`<div class="malzeme-item">
    <div>
      <div class="malzeme-text">${String(n.not_metni||'').replace(/</g,'&lt;').replace(/>/g,'&gt;')}</div>
      <div class="malzeme-meta">${esc(n.ekleyen_kullanici||'-')} · ${esc(n.olusturma_tarihi||'')}</div>
    </div>
    <button class="malzeme-del" onclick="malzemeNotSil(${n.id})" title="Sil">×</button>
  </div>`).join('');
}
async function malzemeNotEkle(){
  const inp=document.getElementById('malzeme-not-input');
  const val=(inp?.value||'').trim();
  if(!val){bil('Not boş olamaz','hata');return;}
  const r=await apiFetch('POST','api/malzeme_notlari.php',{not_metni:val});
  if(r.hata){bil(r.hata,'hata');return;}
  inp.value='';
  bil('Malzeme notu eklendi ✓');
  malzemeNotlariYukle();
}
async function malzemeNotSil(id){
  if(!confirm('Bu malzeme notu silinsin mi?')) return;
  const r=await apiFetch('DELETE','api/malzeme_notlari.php?id='+encodeURIComponent(id));
  if(r.hata){bil(r.hata,'hata');return;}
  bil('Malzeme notu silindi ✓');
  malzemeNotlariYukle();
}

function setTab(tab,el){aktifSekme=tab;document.querySelectorAll('.tab').forEach(t=>t.classList.remove('ak'));el.classList.add('ak');document.querySelectorAll('.sekme').forEach(s=>s.classList.remove('ak'));document.getElementById('sek-'+tab).classList.add('ak');if(tab==='arsiv')arsivYukle();if(tab==='rapor')raporYukle();if(tab==='sablonlar'){renderSablonlar();metalYonetimPaneliRender();}if(tab==='etiketler'){etiketSablonlariYukle();}if(tab==='durumlar')renderDurumlar();if(tab==='kullanicilar')renderKullanicilar();if(tab==='gecmis')gecmisYukle();if(tab==='malzeme')malzemeNotlariYukle();if(tab==='emanet')emanetleriYukleAdmin();if(tab==='ayarlar'){const af=document.getElementById('ayarlar-frame');if(af&&!af.dataset.loaded){af.dataset.loaded='1';af.src='ayarlar.php';}}if(tab==='uretim'){const frame=document.getElementById('uretim-frame');if(frame&&!frame.dataset.loaded){frame.dataset.loaded='1';frame.src='uretim/';}}}

function uretimAc(sipId){
  const o=siparisler.find(x=>x.id==sipId);
  if(!o) return;
  const det=parseDetay(o.detaylar||'');
  const parts=det.ciftIsim?det.ciftIsim.split(/[&+]/).map(s=>s.trim()).filter(Boolean):[];
  const gelin=encodeURIComponent(parts[0]||'');
  const damat=encodeURIComponent(parts[1]||'');
  const tarih=encodeURIComponent(det.tarih||'');
  const urun=encodeURIComponent(o.urun_tipi||'');
  const sno=encodeURIComponent(o.siparis_no||'');
  const musteri=encodeURIComponent(o.musteri_adi||'');
  // Seçili üretim şablonları
  let sablonParam='';
  try{
    const ids=Array.isArray(o.uretim_sablonlari)?o.uretim_sablonlari
      :(typeof o.uretim_sablonlari==='string'&&o.uretim_sablonlari?JSON.parse(o.uretim_sablonlari):[]);
    if(ids.length) sablonParam='&uretim_sablonlari='+encodeURIComponent(ids.join(','));
  }catch(e){}
  const url=`uretim/?siparis_no=${sno}&gelin=${gelin}&damat=${damat}&tarih=${tarih}&urun=${urun}&musteri=${musteri}${sablonParam}`;
  const frame=document.getElementById('uretim-frame');
  if(frame){ frame.src=url; frame.dataset.loaded='1'; }
  const tabEl=document.getElementById('tab-uretim');
  if(tabEl) setTab('uretim',tabEl);
}
window.addEventListener('load',async()=>{await kulYukle();await init();});
</script>

<script>
(function(){
  const TODO_KEY = 'ky_todo_column_width_v1';
  const PAY_KEY  = 'ky_payment_column_width_v1';
  const MIN = 220;
  const MAX = 650;
  const GAP = 10;

  function clamp(v){
    v = parseInt(v, 10);
    if(!v) v = 315;
    return Math.max(MIN, Math.min(MAX, v));
  }

  function q(){
    const main = document.querySelector('.siparis-main');
    if(!main) return null;
    const todo = main.querySelector('.admin-todo-panel');
    const pay = main.querySelector('.admin-payment-panel');
    if(!todo || !pay) return null;
    return {main, todo, pay};
  }

  function apply(){
    const els = q();
    if(!els) return;
    const todoW = clamp(localStorage.getItem(TODO_KEY) || 315);
    const payW = clamp(localStorage.getItem(PAY_KEY) || 315);

    els.main.style.setProperty('--ky-todo-w', todoW + 'px');
    els.main.style.setProperty('--ky-payment-w', payW + 'px');
    els.main.style.gridTemplateColumns = 'minmax(0,1fr) ' + todoW + 'px ' + payW + 'px';

    positionHandles();
  }

  function getHandle(id){
    let h = document.getElementById(id);
    if(!h){
      h = document.createElement('div');
      h.id = id;
      h.className = 'ky-col-resize-handle';
      document.body.appendChild(h);
    }
    return h;
  }

  function positionHandles(){
    const els = q();
    if(!els) return;

    const mainR = els.main.getBoundingClientRect();
    const todoR = els.todo.getBoundingClientRect();
    const payR = els.pay.getBoundingClientRect();

    const hTodo = getHandle('kyResizeTodoColumn');
    const hPay  = getHandle('kyResizePaymentColumn');

    const top = Math.max(70, mainR.top);
    const height = Math.max(160, Math.min(window.innerHeight - top - 8, mainR.height));

    hTodo.style.left = Math.round(todoR.left - 5) + 'px';
    hTodo.style.top = Math.round(top) + 'px';
    hTodo.style.height = Math.round(height) + 'px';
    hTodo.title = 'Yapılacaklar sütununu genişlet/daralt';

    hPay.style.left = Math.round(payR.left - 5) + 'px';
    hPay.style.top = Math.round(top) + 'px';
    hPay.style.height = Math.round(height) + 'px';
    hPay.title = 'Yaklaşan Ödemeler sütununu genişlet/daralt';
  }

  function bind(){
    const hTodo = getHandle('kyResizeTodoColumn');
    const hPay  = getHandle('kyResizePaymentColumn');

    if(hTodo.dataset.ready === '1') return;
    hTodo.dataset.ready = '1';
    hPay.dataset.ready = '1';

    let mode = null;

    hTodo.addEventListener('mousedown', function(e){
      mode = 'todo';
      document.body.classList.add('ky-col-resizing');
      e.preventDefault();
      e.stopPropagation();
    });

    hPay.addEventListener('mousedown', function(e){
      mode = 'pay';
      document.body.classList.add('ky-col-resizing');
      e.preventDefault();
      e.stopPropagation();
    });

    document.addEventListener('mousemove', function(e){
      if(!mode) return;
      const els = q();
      if(!els) return;

      const mainR = els.main.getBoundingClientRect();
      const payR = els.pay.getBoundingClientRect();

      if(mode === 'todo'){
        const newTodo = clamp(payR.left - e.clientX - GAP);
        localStorage.setItem(TODO_KEY, String(newTodo));
      }

      if(mode === 'pay'){
        const newPay = clamp(mainR.right - e.clientX);
        localStorage.setItem(PAY_KEY, String(newPay));
      }

      apply();
      e.preventDefault();
    });

    document.addEventListener('mouseup', function(){
      if(!mode) return;
      mode = null;
      document.body.classList.remove('ky-col-resizing');
      apply();
    });

    window.addEventListener('resize', positionHandles);
    window.addEventListener('scroll', positionHandles, true);
  }

  function init(){
    if(!q()) return;
    apply();
    bind();
  }

  if(document.readyState === 'loading'){
    document.addEventListener('DOMContentLoaded', init);
  }else{
    init();
  }

  setInterval(init, 1200);
})();
</script>

<div class="overlay" id="full-tek-tus-modal" style="display:none"><div class="modal" style="max-width:620px"><h2>🚀 Tek Tuş Sipariş Önizleme</h2><div class="full-preview-grid"><div class="full-preview-card"><div class="full-preview-label">Sipariş No</div><div class="full-preview-value" id="full-o-sipno">—</div></div><div class="full-preview-card"><div class="full-preview-label">Ürün</div><div class="full-preview-value" id="full-o-urun">—</div></div><div class="full-preview-card"><div class="full-preview-label">Çift İsim</div><div class="full-preview-value" id="full-o-cift">—</div></div><div class="full-preview-card"><div class="full-preview-label">Tarih</div><div class="full-preview-value" id="full-o-tarih">—</div></div><div class="full-preview-card"><div class="full-preview-label">Alıcı</div><div class="full-preview-value" id="full-o-alici">—</div></div><div class="full-preview-card"><div class="full-preview-label">Telefon</div><div class="full-preview-value" id="full-o-tel">—</div></div><div class="full-preview-card full-preview-full"><div class="full-preview-label">Adres</div><div class="full-preview-value" id="full-o-adres">—</div></div></div><div class="full-risk" id="full-o-risk" style="display:none"></div><div class="full-ok">Kontrol edip onaylarsan sipariş direkt açılır.</div><div class="modal-btns"><button class="btn-iptl" onclick="fullTekTusModalKapat()">Vazgeç</button><button class="btn-kaydet" onclick="fullTekTusKaydet()">Onayla ve Kaydet</button></div></div></div>


<div class="overlay" id="iki-tek-tus-modal" style="display:none">
  <div class="modal" style="max-width:620px">
    <h2>🚀 Tek Tuş Sipariş Önizleme</h2>
    <div class="iki-preview-grid">
      <div class="iki-preview-card"><div class="iki-preview-label">Sipariş No</div><div class="iki-preview-value" id="iki-o-sipno">—</div></div>
      <div class="iki-preview-card"><div class="iki-preview-label">Ürün</div><div class="iki-preview-value" id="iki-o-urun">—</div></div>
      <div class="iki-preview-card"><div class="iki-preview-label">Çift İsim</div><div class="iki-preview-value" id="iki-o-cift">—</div></div>
      <div class="iki-preview-card"><div class="iki-preview-label">Tarih</div><div class="iki-preview-value" id="iki-o-tarih">—</div></div>
      <div class="iki-preview-card"><div class="iki-preview-label">Alıcı</div><div class="iki-preview-value" id="iki-o-alici">—</div></div>
      <div class="iki-preview-card"><div class="iki-preview-label">Telefon</div><div class="iki-preview-value" id="iki-o-tel">—</div></div>
      <div class="iki-preview-card iki-preview-full"><div class="iki-preview-label">Adres</div><div class="iki-preview-value" id="iki-o-adres">—</div></div>
    </div>
    <div class="iki-risk" id="iki-o-risk" style="display:none"></div>
    <div class="modal-btns">
      <button class="btn-iptl" onclick="ikiTekTusModalKapat()">Vazgeç</button>
      <button class="btn-kaydet" onclick="ikiTekTusKaydet()">Onayla ve Kaydet</button>
    </div>
  </div>
</div>


<script>
/* === KY HOME: İki alanlı WhatsApp fonksiyon override === */
function ikiCiftParse(text){
  text = String(text||'').trim();
  const lines = text.split(/\n+/).map(x=>x.trim()).filter(Boolean);

  // Tarihi tek kez yakala. Aynı tarih metinde birkaç kere geçse bile forma bir kere gider.
  const dateRe = /\b\d{1,2}[.\-/]\d{1,2}[.\-/]\d{2,4}\b/g;
  const dateMatches = text.match(dateRe) || [];
  const tarih = dateMatches.length ? dateMatches[0].replace(/[\/-]/g,'.') : '';

  // Çift ismi bulurken tarihleri satırdan temizle.
  let cift = '';
  for(const rawLine of lines){
    const temizLine = rawLine.replace(dateRe, '').replace(/\s{2,}/g,' ').trim().replace(/^[,\-–]+|[,\-–]+$/g,'').trim();
    if(!temizLine) continue;
    if(/[&+]/.test(temizLine) || /\sve\s/i.test(temizLine)){
      cift = temizLine;
      break;
    }
  }

  // Eğer & / + / ve bulunamazsa, tarih temizlenmiş ilk anlamlı satırı çift alanı kabul et.
  if(!cift){
    for(const rawLine of lines){
      const temizLine = rawLine.replace(dateRe, '').replace(/\s{2,}/g,' ').trim().replace(/^[,\-–]+|[,\-–]+$/g,'').trim();
      if(temizLine){ cift = temizLine; break; }
    }
  }

  cift = kyCiftIsimAmpersandDuzelt(cift);
  return { raw:text, cift, tarih };
}
function ikiTeslimatParse(text){
  text=String(text||'').trim();
  const lines=text.split(/\n+/).map(x=>x.trim()).filter(Boolean);
  const phoneMatch=text.match(/(?:\+?90\s*)?0?5\d[\d\s().-]{8,}/);
  let phone=phoneMatch?phoneMatch[0].replace(/\D/g,''):'';
  if(phone.startsWith('90')) phone=phone.slice(2);
  if(phone.length===10&&phone.startsWith('5')) phone='0'+phone;
  let alici='';
  const upper=lines.find(l=>/^[A-ZÇĞİÖŞÜ\s]{5,}$/.test(l)&&!/\d/.test(l));
  if(upper) alici=upper;
  else alici=lines.find(l=>!/\d{5,}/.test(l)&&!/mah|cad|sok|no:|kat|daire|adres|market|apart|apt|sokak|caddesi|mahallesi/i.test(l))||'';
  const adres=lines.filter(l=>{
    if(phoneMatch&&l.includes(phoneMatch[0]))return false;
    if(l===alici)return false;
    return true;
  }).join(' ');
  return {raw:text,alici,telefon:phone,adres};
}
function ikiWaAyir(){
  const c=ikiCiftParse(document.getElementById('iki-wa-cift')?.value||'');
  const t=ikiTeslimatParse(document.getElementById('iki-wa-teslimat')?.value||'');
  const pv=document.getElementById('iki-wa-preview');
  if(pv){
    pv.innerHTML=`👥 Çift: <b>${esc(c.cift||'-')}</b><br>📅 Tarih: <b>${esc(c.tarih||'-')}</b><br>👤 Alıcı: <b>${esc(t.alici||'-')}</b><br>📞 Telefon: <b>${esc(t.telefon||'⚠️ yok')}</b><br>📍 Adres: <b>${esc(t.adres||'⚠️ yok')}</b>`;
  }
  return {...c,...t,raw:(c.raw||'')+'\n--- TESLİMAT ---\n'+(t.raw||'')};
}
function ikiWaFormaAktar(){
  const d=ikiWaAyir();
  const ciftStd = kyCiftIsimAmpersandDuzelt(d.cift||'');
  const tarihStd = String(d.tarih||'').replace(/[\/-]/g,'.').trim();
  const detayStd = [ciftStd,tarihStd].filter(Boolean).join(' ');

  // Kaynak WhatsApp kutusunda tarihi ismin devamı gibi aynı satıra zorlamıyoruz.
  // Gözle kontrol için çift ve tarih ayrı satırda kalır; forma ise tek detay alanına temiz şekilde aktarılır.
  const waCift = document.getElementById('iki-wa-cift');
  if(waCift && (ciftStd || tarihStd)) {
    waCift.value = [ciftStd, tarihStd].filter(Boolean).join('\n');
  }

  const detayEl = document.getElementById('sm-detay');
  if(detayEl && detayStd) detayEl.value = detayStd;

  const aliciStd = kyAdTitleCase(d.alici||'');
  if(aliciStd)document.getElementById('sm-alici').value=aliciStd;
  if(d.telefon)document.getElementById('sm-telefon').value=d.telefon;
  if(d.adres)document.getElementById('sm-adres').value=d.adres;
  if(aliciStd&&!document.getElementById('sm-musteri').value.trim())document.getElementById('sm-musteri').value=aliciStd;
  if(!d.telefon)document.getElementById('sm-uyari').value='⚠️ Teslimat bilgisinde telefon bulunamadı';

  // Önizleme de anlık standart metinle yenilensin.
  ikiWaAyir();
  bil('Bilgiler forma aktarıldı ve isim standardı düzeltildi ✓');
}
function ikiWaBulKopyala(){
  const c=ikiCiftParse(document.getElementById('iki-wa-cift')?.value||document.getElementById('sm-detay')?.value||'');
  const text=(c.cift||'').trim();
  if(!text){bil('Çift ismi bulunamadı','hata');return;}
  const ta=document.createElement('textarea');
  ta.value=text; ta.style.position='fixed'; ta.style.opacity='0';
  document.body.appendChild(ta); ta.focus(); ta.select(); ta.setSelectionRange(0,99999);
  const ok=document.execCommand('copy'); document.body.removeChild(ta);
  if(ok) bil('Çift ismi kopyalandı ✓'); else prompt('Kopyala:',text);
}
function ikiTekTusOnizlemeAc(){
  ikiWaFormaAktar();
  bil('Bilgiler forma aktarıldı. Kontrol edip Kaydet’e basabilirsin ✓');
}
</script>


<script>
/* === KY HOME: İki Alan WhatsApp Net Fonksiyonlar === */
function ikiCiftParse(text){
  text = String(text||'').trim();
  const lines = text.split(/\n+/).map(x=>x.trim()).filter(Boolean);

  // Tarihi tek kez yakala. Aynı tarih metinde birkaç kere geçse bile forma bir kere gider.
  const dateRe = /\b\d{1,2}[.\-/]\d{1,2}[.\-/]\d{2,4}\b/g;
  const dateMatches = text.match(dateRe) || [];
  const tarih = dateMatches.length ? dateMatches[0].replace(/[\/-]/g,'.') : '';

  // Çift ismi bulurken tarihleri satırdan temizle.
  let cift = '';
  for(const rawLine of lines){
    const temizLine = rawLine.replace(dateRe, '').replace(/\s{2,}/g,' ').trim().replace(/^[,\-–]+|[,\-–]+$/g,'').trim();
    if(!temizLine) continue;
    if(/[&+]/.test(temizLine) || /\sve\s/i.test(temizLine)){
      cift = temizLine;
      break;
    }
  }

  // Eğer & / + / ve bulunamazsa, tarih temizlenmiş ilk anlamlı satırı çift alanı kabul et.
  if(!cift){
    for(const rawLine of lines){
      const temizLine = rawLine.replace(dateRe, '').replace(/\s{2,}/g,' ').trim().replace(/^[,\-–]+|[,\-–]+$/g,'').trim();
      if(temizLine){ cift = temizLine; break; }
    }
  }

  cift = kyCiftIsimAmpersandDuzelt(cift);
  return { raw:text, cift, tarih };
}
function ikiTeslimatParse(text){
  text=String(text||'').trim();
  const lines=text.split(/\n+/).map(x=>x.trim()).filter(Boolean);
  const phoneMatch=text.match(/(?:\+?90\s*)?0?5\d[\d\s().-]{8,}/);
  let phone=phoneMatch?phoneMatch[0].replace(/\D/g,''):'';
  if(phone.startsWith('90')) phone=phone.slice(2);
  if(phone.length===10&&phone.startsWith('5')) phone='0'+phone;
  let alici='';
  const upper=lines.find(l=>/^[A-ZÇĞİÖŞÜ\s]{5,}$/.test(l)&&!/\d/.test(l));
  if(upper) alici=upper;
  else alici=lines.find(l=>!/\d{5,}/.test(l)&&!/mah|cad|sok|no:|kat|daire|adres|market|apart|apt|sokak|caddesi|mahallesi/i.test(l))||'';
  const adres=lines.filter(l=>{
    if(phoneMatch&&l.includes(phoneMatch[0]))return false;
    if(l===alici)return false;
    return true;
  }).join(' ');
  return {raw:text,alici,telefon:phone,adres};
}
function ikiWaAyir(){
  const c=ikiCiftParse(document.getElementById('iki-wa-cift')?.value||'');
  const t=ikiTeslimatParse(document.getElementById('iki-wa-teslimat')?.value||'');
  const pv=document.getElementById('iki-wa-preview');
  if(pv){
    pv.innerHTML=`👥 Çift: <b>${esc(c.cift||'-')}</b><br>📅 Tarih: <b>${esc(c.tarih||'-')}</b><br>👤 Alıcı: <b>${esc(t.alici||'-')}</b><br>📞 Telefon: <b>${esc(t.telefon||'⚠️ yok')}</b><br>📍 Adres: <b>${esc(t.adres||'⚠️ yok')}</b>`;
  }
  return {...c,...t,raw:(c.raw||'')+'\n--- TESLİMAT ---\n'+(t.raw||'')};
}
function ikiWaFormaAktar(){
  const d=ikiWaAyir();
  const ciftStd = kyCiftIsimAmpersandDuzelt(d.cift||'');
  const tarihStd = String(d.tarih||'').replace(/[\/-]/g,'.').trim();
  const detayStd = [ciftStd,tarihStd].filter(Boolean).join(' ');

  // Kaynak WhatsApp kutusunda tarihi ismin devamı gibi aynı satıra zorlamıyoruz.
  // Gözle kontrol için çift ve tarih ayrı satırda kalır; forma ise tek detay alanına temiz şekilde aktarılır.
  const waCift = document.getElementById('iki-wa-cift');
  if(waCift && (ciftStd || tarihStd)) {
    waCift.value = [ciftStd, tarihStd].filter(Boolean).join('\n');
  }

  const detayEl = document.getElementById('sm-detay');
  if(detayEl && detayStd) detayEl.value = detayStd;

  const aliciStd = kyAdTitleCase(d.alici||'');
  if(aliciStd)document.getElementById('sm-alici').value=aliciStd;
  if(d.telefon)document.getElementById('sm-telefon').value=d.telefon;
  if(d.adres)document.getElementById('sm-adres').value=d.adres;
  if(aliciStd&&!document.getElementById('sm-musteri').value.trim())document.getElementById('sm-musteri').value=aliciStd;
  if(!d.telefon)document.getElementById('sm-uyari').value='⚠️ Teslimat bilgisinde telefon bulunamadı';

  // Önizleme de anlık standart metinle yenilensin.
  ikiWaAyir();
  bil('Bilgiler forma aktarıldı ve isim standardı düzeltildi ✓');
}
function ikiWaBulKopyala(){
  const c=ikiCiftParse(document.getElementById('iki-wa-cift')?.value||document.getElementById('sm-detay')?.value||'');
  const text=(c.cift||'').trim();
  if(!text){bil('Çift ismi bulunamadı','hata');return;}
  const ta=document.createElement('textarea');
  ta.value=text;ta.style.position='fixed';ta.style.opacity='0';
  document.body.appendChild(ta);ta.focus();ta.select();ta.setSelectionRange(0,99999);
  const ok=document.execCommand('copy');document.body.removeChild(ta);
  if(ok) bil('Çift ismi kopyalandı ✓'); else prompt('Kopyala:',text);
}
function ikiTekTusOnizlemeAc(){
  ikiWaFormaAktar();
  bil('Bilgiler forma aktarıldı. Kontrol edip Kaydet’e basabilirsin ✓');
}

/* ══════════════════════════════════════════════════════════════
   TOPLU SİPARİŞ → TEK SVG  v2.1 — Tam Entegrasyon
   Sipariş listesinden çoklu seçim → uretim iframe → pack → indir
   ══════════════════════════════════════════════════════════════ */
const _tsv = {
  secili:    new Set(),
  sablonlar: null,
  sonuc:     null,
  bekleyen:  new Map(),
  iframeHazir: false,
  hepsiniDurumu: false,
  sablonFilter: null,
};

function tsvCbDegisti(){
  _tsv.secili.clear();
  document.querySelectorAll('.tsv-row-cb:checked').forEach(cb=>{
    _tsv.secili.add(Number(cb.dataset.id));
  });
  tsvUiGuncelle();
}
function tsvMasterCb(el){
  _tsv.hepsiniDurumu=el.checked;
  document.querySelectorAll('.tsv-row-cb').forEach(cb=>{
    cb.checked=el.checked;
    el.checked?_tsv.secili.add(Number(cb.dataset.id)):_tsv.secili.delete(Number(cb.dataset.id));
  });
  tsvUiGuncelle();
}
function tsvHepsiniToggle(){
  _tsv.hepsiniDurumu=!_tsv.hepsiniDurumu;
  const mc=document.getElementById('tsv-master-cb');
  if(mc){mc.checked=_tsv.hepsiniDurumu;tsvMasterCb(mc);}
}
function tsvUiGuncelle(){
  const n=_tsv.secili.size;
  const badge=document.getElementById('tsv-sayac');
  if(badge){badge.textContent=n+' seçili';badge.classList.toggle('ak',n>0);}
  const btn=document.getElementById('btn-tsv');
  if(btn)btn.classList.toggle('ak',n>0);
  const ebtn=document.getElementById('btn-etiket');
  if(ebtn)ebtn.classList.toggle('ak',n>0);
  document.querySelectorAll('.tsv-row-cb').forEach(cb=>{
    cb.closest('tr')?.classList.toggle('tsv-secili',cb.checked);
  });
  const mc=document.getElementById('tsv-master-cb');
  if(mc){
    const total=document.querySelectorAll('.tsv-row-cb').length;
    mc.indeterminate=n>0&&n<total;
    mc.checked=total>0&&n===total;
  }
}

(function patchRenderTbl(){
  function doIt(){
    if(typeof renderTbl!=='function'||renderTbl._tsvOk)return;
    const orig=renderTbl;
    window.renderTbl=function(...a){
      orig.apply(this,a);
      document.querySelectorAll('.tsv-row-cb').forEach(cb=>{
        const id=Number(cb.dataset.id);
        if(_tsv.secili.has(id)){cb.checked=true;cb.closest('tr')?.classList.add('tsv-secili');}
      });
      tsvUiGuncelle();
    };
    window.renderTbl._tsvOk=true;
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',()=>setTimeout(doIt,600));
  else setTimeout(doIt,600);
})();

async function tsvModalAc(){
  if(!_tsv.secili.size){alert('Önce en az bir sipariş seçin.');return;}
  // Her açılışta şablonları yeniden çek: yeni eklenen/çıkarılan ürünler anında gelsin.
  await tsvSablonlarYukle(true);
  const secili=siparisler.filter(o=>_tsv.secili.has(o.id));
  tsvModalIcerikOlustur(secili);
  document.getElementById('tsv-back').classList.add('ak');
}
function tsvModalKapat(){
  document.getElementById('tsv-back').classList.remove('ak');
  document.body.classList.remove('modal-acik');
  // Modal kapanınca kayıt geçmişini sıfırla — bir sonraki üretim temiz başlar
  window._tsvKayitGecmis = new Set();
}


function tsvKesimSablonlariForSecili(secili){
  const map=new Map();
  const counts={};
  (secili||[]).forEach(o=>{
    tsvSablonIdleri(o).forEach(id=>{
      const sid=String(id);
      const prod=tsvProdBul(sid);
      if(!prod || !tsvIsKesimProd(prod)) return;
      if(!map.has(sid)) map.set(sid, prod);
      counts[sid]=(counts[sid]||0)+1;
    });
  });
  return Array.from(map.entries()).map(([id,prod])=>({id,prod,count:counts[id]||0}))
    .sort((a,b)=>(a.prod.name||'').localeCompare((b.prod.name||''),'tr'));
}
function tsvSablonFilterHazirla(secili){
  const list=tsvKesimSablonlariForSecili(secili);
  const allIds=list.map(x=>String(x.id));
  if(!_tsv.sablonFilter || !(_tsv.sablonFilter instanceof Set)){
    _tsv.sablonFilter=new Set(allIds);
  }else{
    const eski=[..._tsv.sablonFilter].filter(id=>allIds.includes(String(id)));
    _tsv.sablonFilter=new Set(eski.length?eski:allIds);
  }
  return list;
}
function tsvAktifSablonFiltresi(){
  const checked=[...document.querySelectorAll('.tsv-sablon-filter-cb:checked')].map(x=>String(x.value));
  if(checked.length){_tsv.sablonFilter=new Set(checked);return _tsv.sablonFilter;}
  return _tsv.sablonFilter instanceof Set ? _tsv.sablonFilter : new Set();
}
function tsvSablonFilterHtml(secili){
  const list=tsvSablonFilterHazirla(secili);
  if(!list.length){
    return `<div class="tsv-sablon-filter"><div class="tsv-sablon-filter-title">✂️ Üretilecek Şablonlar</div><div class="tsv-sablon-filter-help">Seçili siparişlerde kesim tipinde üretim şablonu bulunamadı.</div></div>`;
  }
  const chips=list.map(x=>{
    const checked=_tsv.sablonFilter.has(String(x.id))?'checked':'';
    return `<label class="tsv-sablon-check"><input type="checkbox" class="tsv-sablon-filter-cb" value="${String(x.id).replace(/"/g,'&quot;')}" ${checked} onchange="tsvSablonFilterDegisti()"><span>${x.prod.icon||'✂️'} ${x.prod.name||x.id}</span><span class="tsv-sablon-count">${x.count}</span></label>`;
  }).join('');
  return `<div class="tsv-sablon-filter">
    <div class="tsv-sablon-filter-head">
      <div class="tsv-sablon-filter-title">✂️ Üretilecek Şablonlar</div>
      <div class="tsv-sablon-filter-actions">
        <button type="button" class="tsv-sablon-mini" onclick="tsvSablonFilterHepsi()">Tümünü seç</button>
        <button type="button" class="tsv-sablon-mini" onclick="tsvSablonFilterTemizle()">Temizle</button>
      </div>
    </div>
    <div class="tsv-sablon-filter-help">Toplu üretimde sadece burada işaretli şablonlar kesim planına alınır. Siparişte o şablon yoksa otomatik atlanır.</div>
    <div class="tsv-sablon-filter-list">${chips}</div>
  </div>`;
}
function tsvSablonFilterDegisti(){
  _tsv.sablonFilter=new Set([...document.querySelectorAll('.tsv-sablon-filter-cb:checked')].map(x=>String(x.value)));
}
function tsvSablonFilterHepsi(){
  document.querySelectorAll('.tsv-sablon-filter-cb').forEach(cb=>cb.checked=true);
  tsvSablonFilterDegisti();
}
function tsvSablonFilterTemizle(){
  document.querySelectorAll('.tsv-sablon-filter-cb').forEach(cb=>cb.checked=false);
  tsvSablonFilterDegisti();
}

function tsvModalIcerikOlustur(secili){
  let toplamKesim=0;
  const filterHtml=tsvSablonFilterHtml(secili);
  const aktifSet=_tsv.sablonFilter instanceof Set ? _tsv.sablonFilter : new Set();
  const ozet=secili.map(o=>{
    const det=parseDetay(o.detaylar||'');
    const ids=tsvSablonIdleri(o);
    const sbHtml=ids.length===0
      ?'<span class="tsv-sb tsv-sb-err">Şablon seçilmemiş</span>'
      :ids.map(id=>{
        const s=tsvProdBul(id);
        if(s&&tsvIsKesimProd(s)&&aktifSet.has(String(id)))toplamKesim++;
        if(!s) return `<span class="tsv-sb tsv-sb-err">#${id} bulunamadı</span>`;
        if(tsvIsKesimProd(s) && !aktifSet.has(String(id))) return `<span class="tsv-sb tsv-sb-skip">${s.icon||'🔷'} ${s.name} · atlanacak</span>`;
        return `<span class="tsv-sb tsv-sb-ok">${s.icon||'🔷'} ${s.name}</span>`;
      }).join('');
    return `<div class="tsv-sip-row">
      <span class="tsv-sip-no">${esc(o.siparis_no||'#'+o.id)}</span>
      <div style="flex:1;min-width:0">
        <div class="tsv-sip-isim">${esc(det.ciftIsim||o.musteri_adi||'—')}</div>
        ${det.tarih?`<div class="tsv-sip-tarih">📅 ${esc(det.tarih)}</div>`:''}
        <div class="tsv-sb-list">${sbHtml}</div>
      </div>
    </div>`;
  }).join('');
  const iframeYuklendi=document.getElementById('uretim-frame')?.dataset?.loaded==='1';
  document.getElementById('tsv-modal-body').innerHTML=`
    ${filterHtml}
    <div class="tsv-sip-list">${ozet}</div>
    <div class="tsv-kontur-box">
      <div class="tsv-kontur-title">✂️ Kontur Ayarı <span style="font-weight:400;color:var(--t3)">— Clipper Union vektör kontur</span></div>
      <div class="tsv-kontur-presets">
        <button type="button" class="tsv-kp sifir" data-val="0" onclick="tsvKonturSec(this)">0<br><span style="font-size:9px">Hızlı hat</span></button>
        <button type="button" class="tsv-kp" data-val="0.1" onclick="tsvKonturSec(this)">0.1</button>
        <button type="button" class="tsv-kp ak" data-val="0.2" onclick="tsvKonturSec(this)">0.2 ✓</button>
        <button type="button" class="tsv-kp" data-val="0.3" onclick="tsvKonturSec(this)">0.3</button>
        <button type="button" class="tsv-kp" data-val="0.4" onclick="tsvKonturSec(this)">0.4</button>
        <button type="button" class="tsv-kp" data-val="0.5" onclick="tsvKonturSec(this)">0.5</button>
      </div>
      <div class="tsv-kontur-row">
        <div><label>Elle değer (mm)</label><input type="number" id="tsv-kontur-val" value="0.2" min="0" max="5" step="0.05" oninput="tsvKonturInputDegisti()"></div>
      </div>
      <div class="tsv-kontur-desc">
        <strong>0 mm</strong> = Hızlı kesim hattı (addOutline — fill kaldırılır, ince stroke eklenir).<br>
        <strong>&gt;0 mm</strong> = Gerçek vektör kontur: Clipper.js ile path'ler birleştirilip dışa ofset verilir. Önerilen: <strong>0.2 mm</strong>.
      </div>
    </div>
    <div class="tsv-opts">
      <div class="tsv-fg"><label>Maks. Genişlik (mm)</label><input type="number" id="tsv-maxw" value="135" min="50" max="500"></div>
      <div class="tsv-fg"><label>Boşluk/Gap (mm)</label><input type="number" id="tsv-gap" value="3" min="0" max="20" step="0.5"></div>
      <div class="tsv-fg"><label>Kenar Boşluğu (mm)</label><input type="number" id="tsv-margin" value="3" min="0" max="20" step="0.5"></div>
      <label class="tsv-fg tsv-chkrow"><input type="checkbox" id="tsv-rotate" checked>90° Döndür (fire azalt)</label>
      <label class="tsv-fg tsv-chkrow"><input type="checkbox" id="tsv-debug">Debug çerçeve</label>
    </div>
    <div class="tsv-prog" id="tsv-prog">
      <div class="tsv-prog-txt" id="tsv-prog-txt">Hazırlanıyor...</div>
      <div class="tsv-prog-bg"><div class="tsv-prog-bar" id="tsv-prog-bar"></div></div>
      <div class="tsv-log" id="tsv-log"></div>
    </div>
    <div class="tsv-sonuc" id="tsv-sonuc">
      <div class="tsv-stats" id="tsv-stats"></div>
      <div class="tsv-prev" id="tsv-prev"></div>
    </div>
    <div class="tsv-info-box">
      ℹ️ <strong>${secili.length} sipariş</strong> seçildi · <strong>${toplamKesim} kesim SVG</strong> üretilecek.
      ${!iframeYuklendi?'<br>⚠️ Üretim paneli henüz açılmamış — gizli iframe ile üretilecek, ilk seferinde ~5-10s sürebilir.':'✓ Üretim paneli aktif, fontlar hazır.'}
    </div>`;
  document.getElementById('tsv-indir-btn').style.display='none';
}

async function tsvSablonlarYukle(force=false){
  try{
    const r=await fetch('uretim/api/sablonlar.php?_=' + Date.now(), {cache:'no-store', credentials:'same-origin'});
    const d=await r.json();
    _tsv.sablonlar=Array.isArray(d)
      ? d.filter(p=>p && p.active!==false && p.aktif!==0).map(p=>{
          const q={...p};
          if(!q.id && q.sablon_id) q.id=q.sablon_id;
          if(q.id) q.id=String(q.id).trim();
          return q;
        })
      : [];
  }catch(e){_tsv.sablonlar=[];}
}

function tsvSablonIdleri(o){
  try{
    if(Array.isArray(o.uretim_sablonlari))return o.uretim_sablonlari.map(String);
    if(typeof o.uretim_sablonlari==='string'&&o.uretim_sablonlari.trim())
      return JSON.parse(o.uretim_sablonlari).map(String);
  }catch(e){}
  return[];
}

function tsvIframeSvgIste(frame,prod,names){
  return new Promise((resolve,reject)=>{
    const reqId='tsv_'+Date.now()+'_'+Math.random().toString(36).slice(2);
    const timer=setTimeout(()=>{
      _tsv.bekleyen.delete(reqId);
      reject(new Error(`${prod.name}: üretim paneli 10s içinde yanıt vermedi. Paneli bir kez açık tutun.`));
    },10000);
    _tsv.bekleyen.set(reqId,{resolve,reject,timer});
    frame.contentWindow.postMessage({type:'TOPLU_SVG_URET',reqId,prod,names},'*');
  });
}

function tsvGizliIframeSvg(prod,names){
  return new Promise((resolve,reject)=>{
    // Her istek için benzersiz reqId — prodId çakışmasını önler
    const reqId='gizli_'+Date.now()+'_'+Math.random().toString(36).slice(2);
    let bitti=false;

    const temizle=()=>{
      clearTimeout(timer);
      window.removeEventListener('message',onMsg);
      if(tmp?.parentNode) tmp.parentNode.removeChild(tmp);
    };

    const timer=setTimeout(()=>{
      if(bitti)return; bitti=true; temizle();
      reject(new Error(prod.name+': gizli iframe 16s içinde yanıt vermedi'));
    },16000);

    const onMsg=(evt)=>{
      if(evt.data?.type!=='TOPLU_SVG_SONUC') return;
      if(evt.data?.reqId!==reqId) return; // reqId ile eşleş, prodId değil
      if(bitti) return;
      bitti=true; temizle();
      if(evt.data.error) reject(new Error(evt.data.error));
      else resolve(evt.data.result);
    };
    window.addEventListener('message',onMsg);

    const p=new URLSearchParams({
      gelin:  names.gelin||'',
      damat:  names.damat||'',
      tarih:  names.tarih||'',
      uretim_sablonlari: prod.id,
      _toplu_req: '1',
      _req_id: reqId,          // iframe'e reqId'yi geçir
      kontur: String(names._konturMm||0)
    });
    const tmp=document.createElement('iframe');
    tmp.style.cssText='position:fixed;left:-99999px;top:0;width:1px;height:1px;opacity:0;pointer-events:none';
    tmp.src='uretim/?'+p.toString();
    document.body.appendChild(tmp);
  });
}

async function tsvUret(){
  const secili=siparisler.filter(o=>_tsv.secili.has(o.id));
  if(!secili.length)return;
  const aktifSablonSet=tsvAktifSablonFiltresi();
  if(!aktifSablonSet.size){alert('En az bir üretim şablonu seçmelisin.');return;}
  const tekrarOnay = await tsvSeciliSvgTekrarUyarisi(secili);
  if(!tekrarOnay)return;
  const maxW=parseFloat(document.getElementById('tsv-maxw').value)||135;
  const gap=parseFloat(document.getElementById('tsv-gap').value)||3;
  const margin=parseFloat(document.getElementById('tsv-margin').value)||3;
  const rotate=document.getElementById('tsv-rotate').checked;
  const debug=document.getElementById('tsv-debug').checked;
  document.getElementById('tsv-prog').classList.add('ak');
  document.getElementById('tsv-sonuc').classList.remove('ak');
  document.getElementById('tsv-log').innerHTML='';
  document.getElementById('tsv-prog-bar').style.width='0%';
  document.getElementById('tsv-uret-btn').disabled=true;
  document.getElementById('tsv-indir-btn').style.display='none';
  if(!_tsv.sablonlar)await tsvSablonlarYukle();
  const frame=document.getElementById('uretim-frame');
  const panelAcik=frame&&frame.dataset.loaded==='1';
  const tumItems=[];let islenen=0;
  for(const o of secili){
    const det=parseDetay(o.detaylar||'');
    const parts=det.ciftIsim?det.ciftIsim.split(/[&+]/).map(s=>s.trim()).filter(Boolean):[];
    const names={gelin:parts[0]||'',damat:parts[1]||'',tarih:det.tarih||'',
      _konturMm: parseFloat(document.getElementById('tsv-kontur-val')?.value||'0')||0};
    const tumIds=tsvSablonIdleri(o);
    const ids=tumIds.filter(id=>aktifSablonSet.has(String(id)));
    tsvLog(`📦 ${o.siparis_no} · ${det.ciftIsim||o.musteri_adi} · ${ids.length}/${tumIds.length} şablon`,'in');
    if(!ids.length)tsvLog('  ⏭ Bu siparişte seçili şablon yok, atlandı.','in');
    await tsvYield();
    for(const sid of ids){
      const prod=tsvProdBul(sid);
      if(!prod){tsvLog(`  ⚠ #${sid} şablon bulunamadı`,'er');continue;}
      if(!tsvIsKesimProd(prod)){
        tsvLog(`  ℹ ${prod.icon||''} ${prod.name} — PNG/Baskı tipi olduğu için kesim planına eklenmedi`,'in');
        continue;
      }
      try{
        let result;
        if(panelAcik){result=await tsvIframeSvgIste(frame,prod,names);}
        else{result=await tsvGizliIframeSvg(prod,names);}
        if(!result?.svg)throw new Error('Boş SVG döndü — font eksik olabilir, üretim panelini bir kez açın');
        const baseName=[o.siparis_no,prod.name.replace(/\s+/g,'_'),names.gelin,names.damat].filter(Boolean).join('_');
        const _uk = svgUrunKey(prod);
        const pushItem={svgStr:result.svg,wMm:result.wMm,hMm:result.hMm,name:baseName,sipNo:o.siparis_no,siparisId:o.id,urunKey:_uk,urunAd:prod.name||''};
        tumItems.push(pushItem);
        tsvLog(`  ✓ ${prod.icon||''} ${prod.name} · ${result.wMm.toFixed(1)}×${result.hMm.toFixed(1)}mm`,'ok');
      }catch(e){
        tsvLog(`  ❌ ${prod.name}: ${e.message}`,'er');
      }
      await tsvYield();
    }
    islenen++;
    tsvProg(Math.round(islenen/secili.length*78),`${islenen}/${secili.length} sipariş · ${tumItems.length} SVG`);
  }
  if(!tumItems.length){
    tsvLog('❌ Hiç SVG üretilemedi. Seçili şablonların bu siparişlerde bulunduğunu ve kesim tipinde olduğunu kontrol edin.','er');
    document.getElementById('tsv-uret-btn').disabled=false;return;
  }

  /* ── KONTUR ADIMI ───────────────────────────────────────── */
  // Strateji:
  // - Panel açıksa (frame yüklü): postMessage TOPLU_KONTUR_URET → mergePathsUnion
  // - Panel kapalıysa (gizli iframe kullanıldı): kontur zaten URL'deki ?kontur=N
  //   parametresiyle gizli iframe içinde uygulandı. Burada sadece addOutline yapılır
  //   çünkü gizli iframe kontur başarısız olursa ham SVG döndürür.
  const konturMm = parseFloat(document.getElementById('tsv-kontur-val')?.value ?? '0.2');
  const konturMmSafe = (Number.isFinite(konturMm) && konturMm >= 0) ? konturMm : 0;
  let konturApplied = false;
  let itemsForPack = tumItems;

  const frame2=document.getElementById('uretim-frame');
  const panelAcik2=frame2&&frame2.dataset.loaded==='1';

  if(konturMmSafe > 0 && panelAcik2){
    // Panel açık: postMessage ile her parçaya Clipper kontur uygula
    tsvLog(`\n✂️ ${tumItems.length} parçaya ${konturMmSafe}mm Clipper kontur uygulanıyor...`,'in');
    tsvProg(80,'Kontur hesaplanıyor...');
    const contoured=[];
    for(let ci=0;ci<tumItems.length;ci++){
      const it=tumItems[ci];
      tsvProg(80+Math.round(ci/tumItems.length*10),`Kontur: ${ci+1}/${tumItems.length} — ${it.name}`);
      try{
        const r=await tsvIframeKonturIste(frame2,it,konturMmSafe);
        contoured.push({...it,svgStr:r.svg,wMm:r.wMm,hMm:r.hMm,konturOk:true});
        tsvLog(`  ✓ ${it.name} · ${r.wMm.toFixed(1)}×${r.hMm.toFixed(1)}mm`,'ok');
      }catch(e){
        tsvLog(`  ⚠ ${it.name} kontur hatası: ${e.message} — hızlı hat kullanıldı`,'er');
        contoured.push({...it,svgStr:tsvAddOutline(it.svgStr),konturOk:false});
      }
      await tsvYield();
    }
    itemsForPack=contoured;
    konturApplied=contoured.some(x=>x.konturOk);

  } else if(konturMmSafe > 0 && !panelAcik2){
    // Panel kapalıydı: gizli iframe kontur URL parametresiyle zaten denendi.
    // Gelen SVG'ler ya konturlanmış halde geldi ya da ham (kontur başarısız).
    // Her iki durumda da addOutline ile kesim hattı garantileniyor.
    tsvLog(`\nℹ️ Gizli iframe modu: kontur gizli iframe içinde işlendi (${konturMmSafe}mm).`,'in');
    itemsForPack = tumItems.map(it=>({...it, svgStr: tsvAddOutline(it.svgStr), konturOk:true}));
    konturApplied = true;

  } else {
    // 0mm = Hızlı kesim hattı
    tsvLog('\nℹ️ Hızlı kesim hattı uygulanıyor (kontur=0)...','in');
    itemsForPack = tumItems.map(it=>({...it, svgStr: tsvAddOutline(it.svgStr)}));
  }
  /* ── KONTUR SONU ────────────────────────────────────────── */

  tsvLog(`\n🔧 ${itemsForPack.length} parça ${maxW}mm kesim planına yerleştiriliyor...`,'in');
  tsvProg(94,'Kesim planı hesaplanıyor...');
  await tsvYield();
  let layout;
  try{layout=tsvPackSvgs(itemsForPack,maxW,gap,{margin,allowRotate:rotate,debug});}
  catch(e){tsvLog('❌ Yerleşim hatası: '+e.message,'er');document.getElementById('tsv-uret-btn').disabled=false;return;}
  layout.konturMm=konturMmSafe;
  layout.konturApplied=konturApplied;
  _tsv.sonuc=layout;
  await tsvSvgTakipKaydet(tumItems, layout);
  tsvProg(100,`✓ ${layout.stats.partCount} parça · ${layout.stats.usedHeightMm.toFixed(1)}mm · Fire %${layout.stats.wastePercent.toFixed(1)}`);
  tsvLog(`✓ Kesim planı hazır! ${layout.stats.sheetWidthMm}×${layout.stats.usedHeightMm.toFixed(1)}mm · Fire %${layout.stats.wastePercent.toFixed(1)}`,'ok');
  document.getElementById('tsv-sonuc').classList.add('ak');
  document.getElementById('tsv-prev').innerHTML=layout.svg.replace('<svg ','<svg style="background:#fff;display:block;max-width:100%" ');
  const s=layout.stats;
  document.getElementById('tsv-stats').innerHTML=
    `<span class="tsv-st dim">${s.sheetWidthMm.toFixed(0)}×${s.usedHeightMm.toFixed(1)}mm</span>
     <span class="tsv-st ok">✓ ${s.partCount} parça</span>
     <span class="tsv-st inf">Fire %${s.wastePercent.toFixed(1)}</span>
     <span class="tsv-st dim">${s.rotatedCount} döndürüldü</span>
     <span class="tsv-st dim">${(s.usedAreaMm2/100).toFixed(1)} cm² / ${(s.sheetAreaMm2/100).toFixed(1)} cm²</span>
     <span class="tsv-st ${layout.konturApplied?'ok':'dim'}">${layout.konturMm>0&&layout.konturApplied?'✓ Kontur '+layout.konturMm+'mm':'⚡ Hızlı hat'}</span>`;
  document.getElementById('tsv-indir-btn').style.display='inline-flex';
  document.getElementById('tsv-uret-btn').disabled=false;
}

function tsvIndir(){
  if(!_tsv.sonuc?.svg){alert('Önce SVG üretin.');return;}
  const blob=new Blob([_tsv.sonuc.svg],{type:'image/svg+xml;charset=utf-8'});
  const url=URL.createObjectURL(blob);
  const a=Object.assign(document.createElement('a'),{href:url,download:'toplu_kesim.svg'});
  document.body.appendChild(a);a.click();
  setTimeout(()=>{URL.revokeObjectURL(url);a.remove();},800);
}

window.addEventListener('message',evt=>{
  const msg=evt.data;
  if(msg?.reqId&&_tsv.bekleyen.has(msg.reqId)){
    const{resolve,reject,timer}=_tsv.bekleyen.get(msg.reqId);
    _tsv.bekleyen.delete(msg.reqId);clearTimeout(timer);
    if(msg.error)reject(new Error(msg.error));
    else resolve(msg.result);
  }
  if(msg?.type==='TOPLU_SVG_HAZIR')_tsv.iframeHazir=true;
});

(function(){
  if(typeof uretimAc!=='function')return;
  const _orig=uretimAc;
  window.uretimAc=function(sipId){
    _orig(sipId);
    const fr=document.getElementById('uretim-frame');
    if(fr)fr.addEventListener('load',()=>{
      _tsv.iframeHazir=true;
      fr.contentWindow?.postMessage({type:'TOPLU_SVG_HAZIR_MI'},'*');
    },{once:true});
  };
})();

function tsvLog(msg,cls=''){
  const el=document.getElementById('tsv-log');if(!el)return;
  const d=document.createElement('div');d.className=cls;d.textContent=msg;
  el.appendChild(d);el.scrollTop=el.scrollHeight;
}
function tsvProg(pct,txt){
  const b=document.getElementById('tsv-prog-bar');if(b)b.style.width=Math.min(100,pct)+'%';
  const t=document.getElementById('tsv-prog-txt');if(t)t.textContent=txt;
}
function tsvYield(){return new Promise(r=>setTimeout(r,0));}

/* ── Kontur preset seçici ─────────────────────────────────── */
function tsvKonturSec(btn){
  document.querySelectorAll('.tsv-kp').forEach(b=>b.classList.remove('ak'));
  btn.classList.add('ak');
  const val=btn.dataset.val;
  const inp=document.getElementById('tsv-kontur-val');
  if(inp) inp.value=val;
}
function tsvKonturInputDegisti(){
  const v=parseFloat(document.getElementById('tsv-kontur-val')?.value||'0');
  document.querySelectorAll('.tsv-kp').forEach(b=>{
    b.classList.toggle('ak', parseFloat(b.dataset.val)===v);
  });
}

/* ── addOutline (hızlı kesim hattı — uretim/index.php ile aynı) ── */
function tsvAddOutline(svgStr){
  if(!svgStr)return'';
  return String(svgStr)
    .replace(/fill="[^"]*"/gi,'fill="none"')
    .replace(/stroke="[^"]*"/gi,'stroke="#000000"')
    .replace(/stroke-width="[^"]*"/gi,'')
    .replace(/vector-effect="[^"]*"/gi,'')
    .replace(/<path/gi,'<path stroke="#000000" stroke-width="0.1" vector-effect="non-scaling-stroke"');
}

/* ── Kontur isteği: uretim iframe'ine postMessage gönder ──── */
function tsvIframeKonturIste(frame, item, konturMm){
  return new Promise((resolve,reject)=>{
    const reqId='tsvk_'+Date.now()+'_'+Math.random().toString(36).slice(2);
    const timer=setTimeout(()=>{
      _tsv.bekleyen.delete(reqId);
      reject(new Error('Kontur iframe 15s içinde yanıt vermedi'));
    },15000);
    _tsv.bekleyen.set(reqId,{resolve,reject,timer});
    frame.contentWindow.postMessage({
      type:'TOPLU_KONTUR_URET',
      reqId,
      svgStr: item.svgStr,
      wMm: item.wMm,
      hMm: item.hMm,
      konturMm,
      mode:'fast'
    },'*');
  });
}

/* ══════════════════════════════════════════════════════════════
   MAXRECTS BIN PACKING — tsvPackSvgs v3.0
   Gerçek MaxRects algoritması: boşluklar listesi tutulur, her
   yerleşimden sonra kesişen free rect'ler 4 parçaya bölünür ve
   kapsananlar silinir. Satır mantığı yok, boşlukları doldurur.
   ══════════════════════════════════════════════════════════════ */
(function(){
  const MM2PX = 3.7795275591;
  const EPS   = 1e-4;

  /* ── SVG yardımcıları ──────────────────────────────────────── */
  function _vb(s,w,h){
    const m=s.match(/viewBox\s*=\s*["']([^"']+)["']/);
    if(m){const a=m[1].trim().split(/[\s,]+/).map(Number);
      if(a.length===4&&a.every(Number.isFinite)&&a[2]>0&&a[3]>0)return{x:a[0],y:a[1],w:a[2],h:a[3]};}
    return{x:0,y:0,w:w*MM2PX,h:h*MM2PX};
  }
  function _inner(s){
    if(!s)return'';
    try{const d=new DOMParser().parseFromString(s,'image/svg+xml'),r=d.documentElement;
      if(!r||r.nodeName.toLowerCase()!=='svg')return s;
      return Array.from(r.childNodes).filter(n=>n.nodeType!==8)
        .map(n=>new XMLSerializer().serializeToString(n)).join('\n');
    }catch{return s.replace(/<\/?svg[^>]*>/gi,'');}
  }

  /* ══════════════════════════════════════════════════════════════
     MAXRECTS CORE
     freeRects: boş dikdörtgenler listesi (sınırsız yükseklik)
     Her yerleşimde:
       1. En iyi free rect seç (BSSF skoru: short-side fit + long-side fit)
       2. Parçayı yerleştir
       3. Kesişen tüm free rect'leri 4 potansiyel parçaya böl
       4. Diğer free rect'lerin içinde kalanları sil (maxrects pruning)
     ══════════════════════════════════════════════════════════════ */

  function mrOverlap(a, b){
    return a.x < b.x+b.w-EPS && a.x+a.w > b.x+EPS &&
           a.y < b.y+b.h-EPS && a.y+a.h > b.y+EPS;
  }

  /* Bir free rect'i yerleştirilen parça ile kesiştirip 4 yeni rect üret */
  function mrSplit(fr, used){
    const out = [];
    // Sol
    if(used.x > fr.x+EPS)
      out.push({x:fr.x, y:fr.y, w:used.x-fr.x, h:fr.h});
    // Sağ
    if(used.x+used.w < fr.x+fr.w-EPS)
      out.push({x:used.x+used.w, y:fr.y, w:(fr.x+fr.w)-(used.x+used.w), h:fr.h});
    // Üst
    if(used.y > fr.y+EPS)
      out.push({x:fr.x, y:fr.y, w:fr.w, h:used.y-fr.y});
    // Alt
    if(used.y+used.h < fr.y+fr.h-EPS)
      out.push({x:fr.x, y:used.y+used.h, w:fr.w, h:(fr.y+fr.h)-(used.y+used.h)});
    return out.filter(r=>r.w>0.5&&r.h>0.5);
  }

  /* Diğer bir free rect'in tamamen içinde olan rect'leri sil */
  function mrPrune(freeRects){
    return freeRects.filter((r,i)=>
      !freeRects.some((o,j)=>
        i!==j &&
        o.x<=r.x+EPS && o.y<=r.y+EPS &&
        o.x+o.w>=r.x+r.w-EPS && o.y+o.h>=r.y+r.h-EPS
      )
    );
  }

  /* BSSF skoru: kısa kenar artığı önce, uzun kenar artığı sonra */
  function mrScore(fr, pw, ph){
    const leftoverShort = Math.min(fr.w-pw, fr.h-ph);
    const leftoverLong  = Math.max(fr.w-pw, fr.h-ph);
    return {s: leftoverShort, l: leftoverLong};
  }

  /* Bir sıralama için MaxRects packing — null döner yerleşmezse */
  function mrPack(order, uw, sheetW, mg, gap, allowRotate){
    /* Başlangıçta sonsuz yüksekli tek free rect */
    let freeRects = [{x:mg, y:mg, w:uw, h:1e7}];
    const placed  = [];

    for(const item of order){
      const cands = [{rot:0, pw:item.wMm, ph:item.hMm}];
      if(allowRotate && Math.abs(item.wMm-item.hMm)>EPS)
        cands.push({rot:90, pw:item.hMm, ph:item.wMm});

      let bestScore = null, bestFi = -1, bestCand = null;

      for(let fi=0; fi<freeRects.length; fi++){
        const fr = freeRects[fi];
        for(const c of cands){
          if(c.pw > fr.w+EPS || c.ph > fr.h+EPS) continue;
          /* Gap'i dahil et: parça + gap kadar yer kaplar ama sınır kontrol eder */
          const sc = mrScore(fr, c.pw, c.ph);
          /* Kısa kenar artığı en az → uzun kenar artığı en az → y koordinatı en az */
          if(!bestScore ||
             sc.s < bestScore.s-EPS ||
             (sc.s < bestScore.s+EPS && sc.l < bestScore.l-EPS) ||
             (sc.s < bestScore.s+EPS && sc.l < bestScore.l+EPS && fr.y < freeRects[bestFi].y-EPS)){
            bestScore = sc; bestFi = fi; bestCand = c;
          }
        }
      }

      if(bestFi < 0) return null; /* Bu sırayla sığmadı */

      const fr = freeRects[bestFi];
      const pl = {
        item, x:fr.x, y:fr.y,
        rot:bestCand.rot, pw:bestCand.pw, ph:bestCand.ph,
        ow:item.wMm, oh:item.hMm
      };
      placed.push(pl);

      /* Parça + gap alanı: komşuların bu alandan haberdar olması için */
      const usedRect = {
        x: pl.x,   y: pl.y,
        w: pl.pw + gap, h: pl.ph + gap
      };

      /* Kesişen free rect'leri böl */
      const newFree = [];
      for(const fr2 of freeRects){
        if(mrOverlap(fr2, usedRect)){
          newFree.push(...mrSplit(fr2, usedRect));
        } else {
          newFree.push(fr2);
        }
      }

      /* Prune: içinde kalan küçük rect'leri sil */
      freeRects = mrPrune(newFree.filter(r=>r.w>0.5&&r.h>0.5));
    }

    return placed;
  }

  /* ── Çoklu sıralama denemesi + en iyi seçimi ──────────────── */
  function mrBestPack(items, uw, sheetW, mg, gap, allowRotate){
    const orders = [];
    const seen   = new Set();
    const add = arr=>{
      const k=arr.map(x=>x._i).join(',');
      if(!seen.has(k)){seen.add(k);orders.push(arr);}
    };

    /* Temel sıralamalar */
    add([...items].sort((a,b)=>b._a-a._a||b._ms-a._ms));          // büyük alan önce
    add([...items].sort((a,b)=>b._ms-a._ms||b._a-a._a));          // büyük kenar önce
    add([...items].sort((a,b)=>b.hMm-a.hMm||b._a-a._a));          // uzun önce
    add([...items].sort((a,b)=>b.wMm-a.wMm||b._a-a._a));          // geniş önce
    add([...items].sort((a,b)=>                                    // perimeter büyük önce
      (b.wMm+b.hMm)-(a.wMm+a.hMm)));
    add([...items]);                                                // orijinal sıra

    /* Küçük setlerde seçilmiş permütasyonlar */
    if(items.length<=9){
      const _perm=(arr,lim)=>{
        const r=[],u=new Array(arr.length).fill(false),c=[],s=new Set();
        const go=()=>{
          if(r.length>=lim)return;
          if(c.length===arr.length){const k=c.map(x=>x._i).join(',');if(!s.has(k)){s.add(k);r.push([...c]);}return;}
          for(let i=0;i<arr.length;i++){if(u[i])continue;u[i]=true;c.push(arr[i]);go();c.pop();u[i]=false;if(r.length>=lim)return;}
        };
        go();return r;
      };
      for(const p of _perm(items,720))add(p);
    }

    let bestPls=null, bestH=Infinity, bestWaste=Infinity;
    for(const ord of orders){
      const pls=mrPack(ord,uw,sheetW,mg,gap,allowRotate);
      if(!pls)continue;
      const h=Math.max(...pls.map(p=>p.y+p.ph))+mg;
      const usedA=items.reduce((s,it)=>s+it.wMm*it.hMm,0);
      const waste=sheetW*h-usedA;
      if(h<bestH-EPS||(Math.abs(h-bestH)<EPS&&waste<bestWaste)){
        bestPls=pls; bestH=h; bestWaste=waste;
      }
    }
    return bestPls;
  }

  /* ══════════════════════════════════════════════════════════════
     PUBLIC API
     packSvgs(items, maxWidth, gap, options)
     items: [{svgStr, wMm, hMm, name, sipNo?}]
     ══════════════════════════════════════════════════════════════ */
  window.tsvPackSvgs = function(items, mw, gap, opts){
    mw  = Number(mw)  || 135;
    gap = Number(gap) || 3;
    const mg  = Number(opts?.margin  ?? 3);
    const rot = opts?.allowRotate !== false;
    const dbg = opts?.debug       === true;
    const uw  = mw - mg*2;

    if(!items?.length)     throw new Error('Ürün listesi boş.');
    if(uw <= 0)            throw new Error('Kenar boşluğu genişliği aşıyor.');

    /* Giriş normalizasyonu */
    const pr = items.map((it,i)=>{
      const wMm = Number(it.wMm ?? it.width);
      const hMm = Number(it.hMm ?? it.height);
      if(!Number.isFinite(wMm)||!Number.isFinite(hMm)||wMm<=0||hMm<=0)
        throw new Error(`${it.name||'Ürün #'+(i+1)}: geçersiz ölçü (${wMm}×${hMm}mm).`);
      const canNorm = wMm <= uw+EPS;
      const canRot  = rot && hMm <= uw+EPS;
      if(!canNorm && !canRot)
        throw new Error(`${it.name||'Ürün #'+(i+1)}: ${mw}mm genişliğe sığmıyor (${wMm.toFixed(1)}×${hMm.toFixed(1)}mm).`);
      return {...it, wMm, hMm, _i:i, _a:wMm*hMm, _ms:Math.max(wMm,hMm)};
    });

    /* MaxRects ile en iyi yerleşimi bul */
    const best = mrBestPack(pr, uw, mw, mg, gap, rot);
    if(!best) throw new Error('Parçalar yerleştirilemedi.');

    best.sort((a,b)=>a.y-b.y||a.x-b.x);

    /* İstatistikler */
    const uh  = Math.max(...best.map(p=>p.y+p.ph)) + mg;
    const ua  = pr.reduce((s,it)=>s+it.wMm*it.hMm, 0);
    const sa  = mw*uh;
    const wst = sa>0 ? Math.max(0,(sa-ua)/sa*100) : 0;
    const rn  = best.filter(p=>p.rot===90).length;

    /* SVG parçaları oluştur */
    const parts = best.map((p,i)=>{
      const inn = _inner(p.item.svgStr ?? '');
      const vb  = _vb(p.item.svgStr ?? '', p.item.wMm, p.item.hMm);
      const sx  = p.ow / vb.w;
      const sy  = p.oh / vb.h;
      const nm  = String(p.item.name||`parca-${i+1}`)
                    .replace(/&/g,'&amp;').replace(/"/g,'&quot;');
      const sn  = p.item.sipNo ? `data-siparis="${p.item.sipNo}"` : '';
      let tr;
      if(p.rot===90){
        tr=`translate(${(p.x+p.oh).toFixed(4)},${p.y.toFixed(4)}) rotate(90) `+
           `scale(${sx.toFixed(8)},${sy.toFixed(8)}) `+
           `translate(${(-vb.x).toFixed(4)},${(-vb.y).toFixed(4)})`;
      }else{
        tr=`translate(${p.x.toFixed(4)},${p.y.toFixed(4)}) `+
           `scale(${sx.toFixed(8)},${sy.toFixed(8)}) `+
           `translate(${(-vb.x).toFixed(4)},${(-vb.y).toFixed(4)})`;
      }
      const dr = dbg
        ? `\n  <rect x="${p.x.toFixed(3)}" y="${p.y.toFixed(3)}" `+
          `width="${p.pw.toFixed(3)}" height="${p.ph.toFixed(3)}" `+
          `fill="none" stroke="#e00" stroke-width="0.25" `+
          `stroke-dasharray="1.2 0.8" opacity="0.65" data-part="${i+1}"/>`
        : '';
      return `  <!-- ${i+1}: ${nm} | ${p.pw.toFixed(1)}×${p.ph.toFixed(1)}mm${p.rot===90?' ↻90°':''} -->\n`+
             `  <g id="cut_${i+1}" data-name="${nm}" data-rotate="${p.rot}" ${sn} transform="${tr}">\n`+
             `    ${inn}\n  </g>${dr}`;
    });

    const svg =
      `<svg xmlns="http://www.w3.org/2000/svg"\n`+
      `     width="${mw.toFixed(3)}mm" height="${uh.toFixed(3)}mm"\n`+
      `     viewBox="0 0 ${mw.toFixed(3)} ${uh.toFixed(3)}">\n`+
      `<!--\n`+
      `  TOPLU KESİM — MaxRects Bin Packing\n`+
      `  Genişlik: ${mw}mm | Yükseklik: ${uh.toFixed(2)}mm\n`+
      `  Parça: ${best.length} | Dönen: ${rn} | Fire: %${wst.toFixed(1)}\n`+
      `-->\n`+
      parts.join('\n')+'\n</svg>';

    return {
      svg,
      placements: best,
      stats: {
        sheetWidthMm:  mw,
        usedHeightMm:  uh,
        usedHeight:    uh,
        usedAreaMm2:   ua,
        usedArea:      ua,
        sheetAreaMm2:  sa,
        sheetArea:     sa,
        wastePercent:  wst,
        rotatedCount:  rn,
        partCount:     best.length,
      }
    };
  };
})();

/* === KY HOME: Seçili Siparişlerden Etiket ZIP Oluştur === */
async function etiketZipOlustur(){
  try{
    if(!_tsv || !_tsv.secili || !_tsv.secili.size){
      alert('Önce etiket oluşturulacak siparişleri seçin.');
      return;
    }

    const ids=[..._tsv.secili].map(Number).filter(Boolean);
    if(!ids.length){
      alert('Seçili sipariş bulunamadı.');
      return;
    }

    const tarih = confirm('Etiketlerde tarih yazılsın mı?\\n\\nTamam = Tarih yazılsın\\nİptal = Tarih yazılmasın') ? 1 : 0;

    const btn=document.getElementById('btn-etiket');
    const eskiText=btn?btn.textContent:'';
    if(btn){
      btn.disabled=true;
      btn.textContent='🏷️ Etiket hazırlanıyor...';
    }

    const r=await fetch('api/etiket_zip_olustur.php',{
      method:'POST',
      headers:{'Content-Type':'application/json'},
      credentials:'same-origin',
      body:JSON.stringify({
        ids:ids,
        sablon:'KY-01',
        tarih:tarih
      })
    });

    const ct=(r.headers.get('Content-Type')||'').toLowerCase();

    if(!r.ok || ct.includes('application/json')){
      let msg='Etiket ZIP oluşturulamadı.';
      try{
        const j=await r.json();
        msg=j.hata||msg;
      }catch(e){
        msg=await r.text();
      }
      alert(msg);
      return;
    }

    const blob=await r.blob();
    const url=window.URL.createObjectURL(blob);
    const a=document.createElement('a');
    const tarihStr=new Date().toISOString().slice(0,10);
    a.href=url;
    a.download='etiketler-'+tarihStr+'.zip';
    document.body.appendChild(a);
    a.click();
    setTimeout(()=>{
      window.URL.revokeObjectURL(url);
      a.remove();
    },800);

    if(typeof bil==='function') bil(ids.length+' sipariş için etiket ZIP hazırlandı ✓');
  }catch(e){
    alert('Etiket ZIP hatası: '+(e.message||e));
  }finally{
    const btn=document.getElementById('btn-etiket');
    if(btn){
      btn.disabled=false;
      btn.textContent='🏷️ Etiket ZIP';
    }
  }
}

/* ══ TSV SONU ══════════════════════════════════════════════ */

</script>


<!-- ══ TOPLU SİPARİŞ → SVG MODAL ══════════════════════════════ -->
<div class="tsv-back" id="tsv-back" onclick="if(event.target===this)tsvModalKapat()">
  <div class="tsv-modal">
    <div class="tsv-head">
      <h2>✂️ Toplu Sipariş → Tek Kesim SVG</h2>
      <button class="tsv-xbtn" onclick="tsvModalKapat()" title="Kapat">✕</button>
    </div>
    <div class="tsv-body" id="tsv-modal-body"></div>
    <div class="tsv-foot">
      <button class="btn prime" id="tsv-uret-btn" onclick="tsvUret()">▶ SVG Üret</button>
      <button class="btn" id="tsv-indir-btn" style="display:none;background:var(--grn);border-color:var(--grnbb);color:#fff;font-weight:700" onclick="tsvIndir()">⬇ toplu_kesim.svg İndir</button>
      <button class="btn" onclick="tsvModalKapat()">Kapat</button>
      <span style="font-family:'IBM Plex Mono',monospace;font-size:10px;color:var(--t3);margin-left:auto">135mm · greedy bin-packing · 90° optimizasyon</span>
    </div>
  </div>
</div>
<!-- ════════════════════════════════════════════════════════════ -->

<!-- ══ METAL SEÇİM ZORUNLU POPUP ══════════════════════════════ -->
<div id="metal-zorunlu-modal" style="
  display:none;position:fixed;inset:0;z-index:99999;
  background:rgba(12,18,28,.6);backdrop-filter:blur(4px);
  align-items:center;justify-content:center;padding:16px
">
  <div style="
    background:var(--s1);border:1px solid var(--b1);border-radius:16px;
    box-shadow:0 24px 64px rgba(12,18,28,.22);
    width:min(420px,96vw);padding:0;overflow:hidden
  ">
    <div style="padding:22px 24px 16px;border-bottom:1px solid var(--b1)">
      <div style="font-family:'IBM Plex Mono',monospace;font-size:13px;font-weight:800;color:var(--red);text-transform:uppercase;letter-spacing:.07em;margin-bottom:6px">
        ⚠️ Konsept Rengi Seçilmedi
      </div>
      <div style="font-size:14px;color:var(--t2);line-height:1.5">
        Devam etmek için konsept rengini seçin.
      </div>
    </div>
    <div style="padding:20px 24px">
      <div id="mzm-secenekler" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px"></div>
      <div style="display:flex;gap:8px;justify-content:flex-end">
        <button class="btn" onclick="metalZorunluIptal()" style="color:var(--t3)">İptal</button>
        <button class="btn prime" id="mzm-devam-btn" onclick="metalZorunluDevam()" disabled
          style="opacity:.5;cursor:not-allowed">
          Seç ve Kaydet
        </button>
      </div>
    </div>
  </div>
</div>
<!-- ══════════════════════════════════════════════════════════ -->

<!-- ══ ÜRETİM ŞABLON UYARI POPUP ══════════════════════════════ -->
<div id="uretim-sablon-uyari-modal" style="
  display:none;position:fixed;inset:0;z-index:99999;
  background:rgba(12,18,28,.6);backdrop-filter:blur(4px);
  align-items:center;justify-content:center;padding:16px
">
  <div style="
    background:var(--s1);border:1px solid var(--b1);border-radius:16px;
    box-shadow:0 24px 64px rgba(12,18,28,.22);
    width:min(440px,96vw);padding:0;overflow:hidden
  ">
    <div style="padding:20px 24px 14px;border-bottom:1px solid var(--b1)">
      <div style="font-family:'IBM Plex Mono',monospace;font-size:13px;font-weight:800;color:var(--ora);text-transform:uppercase;letter-spacing:.07em;margin-bottom:6px">
        ⚠️ Üretim Şablonu Seçilmedi
      </div>
      <div style="font-size:13px;color:var(--t2);line-height:1.5;margin-bottom:14px">
        Şimdi seçebilir veya şablon olmadan kaydedebilirsiniz.
      </div>
      <div id="usm-sablon-listesi" style="display:flex;flex-wrap:wrap;gap:8px"></div>
    </div>
    <div style="padding:14px 24px;display:flex;gap:8px;justify-content:flex-end;background:var(--s2)">
      <button class="btn" onclick="uretimSablonUyarisiCevap(false)">İptal</button>
      <button class="btn" onclick="uretimSablonUyarisiCevap(true)" style="color:var(--t3)">Şablon olmadan kaydet</button>
      <button class="btn prime" id="usm-kaydet-btn" onclick="uretimSablonSecKaydet()" style="display:none">Seç ve Kaydet</button>
    </div>
  </div>
</div>
<!-- ═════════════════════════════════════════════════════════════ -->

<script>
document.addEventListener("DOMContentLoaded",function(){
  const inp=document.getElementById("ky-live-search");
  if(!inp) return;

  inp.value="";
  inp.setAttribute("autocomplete","off");

  function kyLiveSearchApply(){
    const q=String(inp.value||"").toLocaleLowerCase("tr-TR").trim();
    document.querySelectorAll("#tbody tr").forEach(tr=>{
      const txt=tr.innerText.toLocaleLowerCase("tr-TR");
      tr.style.display = (!q || txt.includes(q)) ? "" : "none";
    });
  }

  inp.addEventListener("input",kyLiveSearchApply);
  setTimeout(kyLiveSearchApply,300);
});
</script>


<div id="urun-tipi-sec-modal">
  <div class="utm-box">
    <div class="utm-head">⚠️ ÜRÜN TİPİ SEÇİLMEDİ</div>
    <div class="utm-sub">Ürün tipini seçmeden kaydedersen üretim aşamaları yanlış/boş gelebilir.</div>
    <div class="utm-list" id="urun-tipi-sec-list"></div>
    <div class="utm-foot">
      <button type="button" class="btn-iptl" onclick="urunTipiSecModalKapat(false)">İptal</button>
      <button type="button" class="btn-kaydet" onclick="urunTipiSecModalKapat(true)">Seçmeden Kaydet</button>
    </div>
  </div>
</div>


<script>
/* === KY HOME: Ürün Tipi Popup Kesin === */
let _kyUrunTipiResolve = null;

function kyUrunTipleriListe(){
  let arr = [];
  const el = document.getElementById('sm-urun');
  if(el){
    arr = [...el.options].map(o=>String(o.value || '').trim()).filter(Boolean);
  }
  if(!arr.length && Array.isArray(window.sablonlar)){
    arr = [...new Set(window.sablonlar.map(s=>String(s.urun_tipi||'').trim()).filter(Boolean))];
  }
  if(!arr.length){
    arr = ['Çiçek Çikolata 2’li Set','Çiçek Çikolata 3’lü Set','Tek Çikolata','2’li Set + Tepsi','Tepsi'];
  }
  return [...new Set(arr)];
}

function urunTipiSecModalGoster(){
  return new Promise(resolve=>{
    _kyUrunTipiResolve = resolve;
    const modal = document.getElementById('urun-tipi-sec-modal');
    const list = document.getElementById('urun-tipi-sec-list');
    if(!modal || !list){ resolve(true); return; }

    list.innerHTML = kyUrunTipleriListe().map(t=>{
      const safe = String(t).replace(/'/g,"\\'");
      return `<button type="button" class="utm-item" onclick="urunTipiSecModalSec('${safe}')">📦 ${t}</button>`;
    }).join('');

    modal.style.display = 'flex';
  });
}

function urunTipiSecModalSec(v){
  const el = document.getElementById('sm-urun');
  if(el){
    el.value = v;
    el.dispatchEvent(new Event('change', {bubbles:true}));
    if(typeof smUrunDegis === 'function') smUrunDegis();
  }
  urunTipiSecModalKapat(true);
}

function urunTipiSecModalKapat(devam){
  const modal = document.getElementById('urun-tipi-sec-modal');
  if(modal) modal.style.display = 'none';
  if(_kyUrunTipiResolve){
    _kyUrunTipiResolve(!!devam);
    _kyUrunTipiResolve = null;
  }
}
</script>


<script>
/* === KY HOME: Admin Arama Autofill Kesin Fix === */
document.addEventListener("DOMContentLoaded", function(){
  const selectors = [
    '#ky-live-search',
    'input[name="ky_admin_search_no_autofill_20260429"]',
    'input[placeholder*="Çift"]',
    'input[placeholder*="çift"]'
  ];

  function kyAramaInputBul(){
    for(const sel of selectors){
      const el = document.querySelector(sel);
      if(el) return el;
    }
    return null;
  }

  function kyAramaTemizle(){
    const inp = kyAramaInputBul();
    if(!inp) return;
    inp.setAttribute('autocomplete','new-password');
    inp.setAttribute('data-lpignore','true');
    inp.setAttribute('data-form-type','other');
    inp.setAttribute('autocorrect','off');
    inp.setAttribute('autocapitalize','off');
    inp.setAttribute('spellcheck','false');

    if(!inp.dataset.kyUserTyped){
      inp.value = '';
      inp.dispatchEvent(new Event('input', {bubbles:true}));
    }
  }

  const inp = kyAramaInputBul();
  if(inp){
    inp.value = '';
    inp.addEventListener('input', function(){
      inp.dataset.kyUserTyped = '1';
    });
  }

  kyAramaTemizle();
  setTimeout(kyAramaTemizle, 80);
  setTimeout(kyAramaTemizle, 350);
  setTimeout(kyAramaTemizle, 900);
  setTimeout(kyAramaTemizle, 1600);
});
</script>



<!-- KYH Ses Ayar Paneli - Güvenli Fix: MP3 yoksa dahili bip üretir, canlı akışa dokunmaz -->
<script>
(function(){
  if (window.__KYH_SOUND_SETTINGS_LOADED_V2__) return;
  window.__KYH_SOUND_SETTINGS_LOADED_V2__ = true;

  const KYH_SOUND_DEFAULTS = {
    normal: "/assets/sounds/helal.wav",
    note: "/assets/sounds/acil.wav",
    mode: "auto",
    volume: 1
  };

  function kyhGetSoundSettings(){
    try {
      const saved = JSON.parse(localStorage.getItem("kyh_ses_ayar") || "null");
      return Object.assign({}, KYH_SOUND_DEFAULTS, saved || {});
    } catch(e) {
      return Object.assign({}, KYH_SOUND_DEFAULTS);
    }
  }

  function kyhSaveSoundSettings(data){
    localStorage.setItem("kyh_ses_ayar", JSON.stringify(Object.assign({}, KYH_SOUND_DEFAULTS, data || {})));
  }

  function kyhBeep(type){
    try {
      const AudioCtx = window.AudioContext || window.webkitAudioContext;
      if (!AudioCtx) return false;
      const ctx = new AudioCtx();
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = type === "note" ? "square" : "sine";
      osc.frequency.value = type === "note" ? 880 : 520;
      gain.gain.setValueAtTime(0.001, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(type === "note" ? 0.35 : 0.22, ctx.currentTime + 0.02);
      gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + (type === "note" ? 0.45 : 0.25));
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + (type === "note" ? 0.48 : 0.28));
      return true;
    } catch(e) {
      return false;
    }
  }

  window.kyhPlaySound = function(type){
    const settings = kyhGetSoundSettings();
    const key = type === "note" ? "note" : "normal";
    const src = settings[key] || KYH_SOUND_DEFAULTS[key];

    // beep seçiliyse direkt dahili ses üretir. Dosya gerekmez.
    if (settings.mode === "beep") {
      kyhBeep(key);
      return;
    }

    // auto: önce MP3 dener, olmazsa bip'e düşer.
    try {
      const audio = new Audio(src);
      audio.volume = Math.max(0, Math.min(1, parseFloat(settings.volume || 1)));
      const playPromise = audio.play();
      if (playPromise && typeof playPromise.catch === "function") {
        playPromise.catch(function(){ if(settings.mode !== "file") kyhBeep(key); });
      }
    } catch(e) {
      if(settings.mode !== "file") kyhBeep(key);
    }
  };


  (function kyhSoundOldPathFix(){
    try{
      const raw = localStorage.getItem("kyh_ses_ayar");
      if(!raw) return;
      const saved = JSON.parse(raw);
      if(saved && (saved.normal === "/assets/sounds/normal.mp3" || saved.note === "/assets/sounds/note.mp3")){
        kyhSaveSoundSettings(Object.assign({}, saved, {
          normal: saved.normal === "/assets/sounds/normal.mp3" ? KYH_SOUND_DEFAULTS.normal : saved.normal,
          note: saved.note === "/assets/sounds/note.mp3" ? KYH_SOUND_DEFAULTS.note : saved.note,
          mode: saved.mode || "auto"
        }));
      }
    }catch(e){}
  })();

  // Geriye uyumlu çağrı. Eski kod playSound kullanıyorsa çalışır.
  window.playSound = window.kyhPlaySound;

  window.kyhOpenSoundSettings = function(){
    if (document.getElementById("kyhSoundPanel")) return;
    const s = kyhGetSoundSettings();
    const esc = function(v){ return String(v || '').replace(/&/g,'&amp;').replace(/\"/g,'&quot;').replace(/</g,'&lt;'); };

    const panel = document.createElement("div");
    panel.id = "kyhSoundPanel";
    panel.style.cssText = "position:fixed;top:70px;right:18px;width:285px;background:#2e1065;color:#fff;z-index:99999;border-radius:14px;box-shadow:0 12px 35px rgba(0,0,0,.35);padding:14px;font-family:Arial,sans-serif;font-size:13px;";
    panel.innerHTML = `
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
        <strong style="font-size:14px;">🔊 Ses Ayarları</strong>
        <button type="button" id="kyhSoundClose" style="background:rgba(255,255,255,.15);color:#fff;border:0;border-radius:8px;padding:4px 8px;cursor:pointer;">×</button>
      </div>
      <label style="display:block;margin:7px 0 4px;">Çalışma modu</label>
      <select id="kyhSoundMode" style="width:100%;box-sizing:border-box;border:0;border-radius:8px;padding:8px;margin-bottom:8px;">
        <option value="auto" ${s.mode !== 'beep' ? 'selected' : ''}>Otomatik: MP3 varsa çal, yoksa bip</option>
        <option value="beep" ${s.mode === 'beep' ? 'selected' : ''}>Dahili bip: dosyasız test</option>
      </select>
      <label style="display:block;margin:7px 0 4px;">Normal bildirim sesi</label>
      <input id="kyhSoundNormal" value="${esc(s.normal)}" style="width:100%;box-sizing:border-box;border:0;border-radius:8px;padding:8px;margin-bottom:7px;">
      <label style="display:block;margin:7px 0 4px;">Not alarm sesi</label>
      <input id="kyhSoundNote" value="${esc(s.note)}" style="width:100%;box-sizing:border-box;border:0;border-radius:8px;padding:8px;margin-bottom:10px;">
      <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:10px;">
        <button type="button" id="kyhTestNormal" style="background:#7c3aed;color:#fff;border:0;border-radius:8px;padding:7px 9px;cursor:pointer;">Normal Test</button>
        <button type="button" id="kyhTestNote" style="background:#a855f7;color:#fff;border:0;border-radius:8px;padding:7px 9px;cursor:pointer;">Not Test</button>
        <button type="button" id="kyhBeepTest" style="background:#4c1d95;color:#fff;border:0;border-radius:8px;padding:7px 9px;cursor:pointer;">Bip Test</button>
        <button type="button" id="kyhSoundReset" style="background:#ede9fe;color:#2e1065;border:0;border-radius:8px;padding:7px 9px;cursor:pointer;">Motivasyon Seslerine Dön</button>
      </div>
      <div style="display:flex;gap:6px;justify-content:flex-end;">
        <button type="button" id="kyhSoundSave" style="background:#fff;color:#2e1065;border:0;border-radius:8px;padding:8px 10px;font-weight:bold;cursor:pointer;">Kaydet</button>
      </div>
      <div style="margin-top:9px;color:#ddd;font-size:11px;line-height:1.35;">Ses dosyası yoksa bile <b>Dahili bip</b> çalışır. Panel canlı akış koduna dokunmaz.</div>
    `;
    document.body.appendChild(panel);

    document.getElementById("kyhSoundClose").onclick = function(){ panel.remove(); };
    document.getElementById("kyhTestNormal").onclick = function(){ window.kyhPlaySound("normal"); };
    document.getElementById("kyhTestNote").onclick = function(){ window.kyhPlaySound("note"); };
    document.getElementById("kyhBeepTest").onclick = function(){ kyhBeep("note"); };
    document.getElementById("kyhSoundReset").onclick = function(){
      document.getElementById("kyhSoundMode").value = "auto";
      document.getElementById("kyhSoundNormal").value = KYH_SOUND_DEFAULTS.normal;
      document.getElementById("kyhSoundNote").value = KYH_SOUND_DEFAULTS.note;
      kyhSaveSoundSettings(KYH_SOUND_DEFAULTS);
      alert("Sesler motivasyon klasorundeki varsayilan yollara alindi");
    };
    document.getElementById("kyhSoundSave").onclick = function(){
      kyhSaveSoundSettings({
        mode: document.getElementById("kyhSoundMode").value,
        normal: document.getElementById("kyhSoundNormal").value.trim() || KYH_SOUND_DEFAULTS.normal,
        note: document.getElementById("kyhSoundNote").value.trim() || KYH_SOUND_DEFAULTS.note
      });
      panel.remove();
      alert("Ses ayarları kaydedildi");
    };
  };

  // Ayarlar artik ustteki "Ayarlar" sekmesinden yonetilir.
  // Eski yüzen ses butonu bilincli olarak eklenmez; canlı akış ve ses köprüsü korunur.
})();
</script>



<!-- KYH Admin Motivasyon Hızlı Tuşları - Güvenli Geri Getirme -->
<script>
(function(){
  if(window.__kyhMotivasyonHizliTuslari) return;
  window.__kyhMotivasyonHizliTuslari = true;

  function kyhMotEsc(v){
    return String(v == null ? '' : v).replace(/[&<>"']/g, function(m){
      return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m];
    });
  }

  async function kyhMotFetchSounds(){
    const box = document.getElementById('kyhMotivasyonBody');
    if(!box) return;
    box.innerHTML = '<div style="font-size:12px;color:#6b7280;padding:8px;">Ses butonları yükleniyor...</div>';
    try{
      const r = await fetch('api/ses_yonetimi.php?ts=' + Date.now(), {cache:'no-store'});
      const j = await r.json();
      const sounds = (j && Array.isArray(j.sounds)) ? j.sounds.filter(function(s){ return s && s.active !== false; }) : [];
      if(!sounds.length){
        box.innerHTML = '<div style="font-size:12px;color:#991b1b;background:#fee2e2;border-radius:8px;padding:8px;">Aktif motivasyon sesi bulunamadı. Ayarlar > Motivasyon Paneli bölümünden ekleyebilirsin.</div>';
        return;
      }
      box.innerHTML = sounds.map(function(s){
        const key = kyhMotEsc(s.key || s.tip || s.file || '');
        const label = kyhMotEsc(s.label || s.ad || s.key || 'Ses');
        return '<button type="button" class="kyh-mot-btn" data-tip="'+key+'">'+label+'</button>';
      }).join('');
      box.querySelectorAll('.kyh-mot-btn').forEach(function(btn){
        btn.addEventListener('click', function(){ kyhMotSesGonder(this.getAttribute('data-tip'), this); });
      });
    }catch(e){
      box.innerHTML = '<div style="font-size:12px;color:#991b1b;background:#fee2e2;border-radius:8px;padding:8px;">Motivasyon sesleri yüklenemedi. api/ses_yonetimi.php kontrol edilmeli.</div>';
    }
  }

  async function kyhMotSesGonder(tip, btn){
    if(!tip) return;
    const old = btn ? btn.innerHTML : '';
    if(btn){ btn.disabled = true; btn.innerHTML = 'Gönderiliyor...'; }
    try{
      const r = await fetch('api/ses_gonder.php', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body:JSON.stringify({tip:tip})
      });
      let j = {};
      try{ j = await r.json(); }catch(_e){}
      if(j && j.hata){ throw new Error(j.hata); }
      if(typeof bil === 'function') bil('Motivasyon sesi monitöre gönderildi 🎉');
      else alert('Motivasyon sesi gönderildi');
    }catch(e){
      alert('Motivasyon sesi gönderilemedi: ' + (e.message || e));
    }finally{
      if(btn){ btn.disabled = false; btn.innerHTML = old; }
    }
  }

  function kyhMotToggle(){
    const p = document.getElementById('kyhMotivasyonPanel');
    if(!p) return;
    const hidden = p.getAttribute('data-kapali') === '1';
    p.setAttribute('data-kapali', hidden ? '0' : '1');
    const body = document.getElementById('kyhMotivasyonBody');
    const foot = document.getElementById('kyhMotivasyonFoot');
    if(body) body.style.display = hidden ? 'flex' : 'none';
    if(foot) foot.style.display = hidden ? 'flex' : 'none';
    localStorage.setItem('kyh_motivasyon_panel_kapali', hidden ? '0' : '1');
  }

  function kyhMotCreate(){
    if(document.getElementById('kyhMotivasyonPanel')) return;
    const css = document.createElement('style');
    css.id = 'kyhMotivasyonStyle';
    css.textContent = `
      #kyhMotivasyonPanel{position:fixed;right:18px;bottom:18px;width:285px;max-width:calc(100vw - 36px);background:#ffffff;border:1px solid #e5e7eb;border-radius:14px;box-shadow:0 15px 40px rgba(15,23,42,.18);z-index:99980;font-family:Arial,sans-serif;overflow:hidden;}
      #kyhMotivasyonHead{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:10px 11px;background:#f5f3ff;color:#2e1065;border-bottom:1px solid #ede9fe;}
      #kyhMotivasyonHead b{font-size:13px;}
      #kyhMotivasyonHead button{border:0;background:#6b21a8;color:#fff;border-radius:8px;padding:5px 8px;cursor:pointer;font-size:12px;}
      #kyhMotivasyonBody{display:flex;flex-wrap:wrap;gap:7px;padding:10px;max-height:190px;overflow:auto;}
      #kyhMotivasyonBody .kyh-mot-btn{border:0;border-radius:999px;background:#6b21a8;color:#fff;padding:7px 10px;cursor:pointer;font-size:12px;box-shadow:0 3px 8px rgba(107,33,168,.18);}
      #kyhMotivasyonBody .kyh-mot-btn:hover{filter:brightness(1.06);}
      #kyhMotivasyonBody .kyh-mot-btn:disabled{opacity:.65;cursor:wait;}
      #kyhMotivasyonFoot{display:flex;gap:7px;justify-content:flex-end;padding:0 10px 10px;}
      #kyhMotivasyonFoot a,#kyhMotivasyonFoot button{font-size:11px;text-decoration:none;border:1px solid #ddd6fe;background:#faf5ff;color:#4c1d95;border-radius:8px;padding:6px 8px;cursor:pointer;}
    `;
    document.head.appendChild(css);

    const p = document.createElement('div');
    p.id = 'kyhMotivasyonPanel';
    p.innerHTML = `
      <div id="kyhMotivasyonHead"><b>🎉 Motivasyon Sesleri</b><button type="button" id="kyhMotivasyonToggle">Gizle/Aç</button></div>
      <div id="kyhMotivasyonBody"></div>
      <div id="kyhMotivasyonFoot"><button type="button" id="kyhMotivasyonYenile">Yenile</button><a href="ayarlar.php" target="_blank">Ayarlar</a></div>
    `;
    document.body.appendChild(p);
    document.getElementById('kyhMotivasyonToggle').onclick = kyhMotToggle;
    document.getElementById('kyhMotivasyonYenile').onclick = kyhMotFetchSounds;
    if(localStorage.getItem('kyh_motivasyon_panel_kapali') === '1'){
      p.setAttribute('data-kapali','1');
      document.getElementById('kyhMotivasyonBody').style.display='none';
      document.getElementById('kyhMotivasyonFoot').style.display='none';
    }else{
      p.setAttribute('data-kapali','0');
    }
    kyhMotFetchSounds();
  }

  if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', kyhMotCreate);
  else kyhMotCreate();
})();
</script>



<script id="ky-chrome-autofill-hard-block">
(function(){
  function hardBlockAutofill(){
    var search = document.getElementById('ky-live-search');
    if(search){
      search.setAttribute('autocomplete','off');
      search.setAttribute('name','ky_no_login_field_'+Date.now());
      search.setAttribute('data-lpignore','true');
      search.setAttribute('data-1p-ignore','true');
      search.setAttribute('data-bwignore','true');
      search.setAttribute('data-form-type','other');
      if(!search.dataset.userTouched){ search.value = ''; }
      search.addEventListener('focus', function(){
        this.dataset.userTouched = '1';
        this.removeAttribute('readonly');
      }, {once:true});
      search.addEventListener('input', function(){ this.dataset.userTouched = '1'; });
    }
    document.querySelectorAll('input, textarea, select').forEach(function(el){
      if(el.type === 'password') return;
      el.setAttribute('autocomplete','off');
      el.setAttribute('data-lpignore','true');
      el.setAttribute('data-1p-ignore','true');
      el.setAttribute('data-bwignore','true');
      el.setAttribute('data-form-type','other');
    });
    document.querySelectorAll('form').forEach(function(f){
      f.setAttribute('autocomplete','off');
      f.setAttribute('data-lpignore','true');
      f.setAttribute('data-form-type','other');
    });
  }
  document.addEventListener('DOMContentLoaded', hardBlockAutofill);
  setTimeout(hardBlockAutofill, 300);
  setTimeout(hardBlockAutofill, 1200);
})();
</script>



<!-- KY HOME: Görsel popup scroll zoom sert fix -->
<script>
(function(){
  if(window.__sgaGlobalWheelZoomReady) return;
  window.__sgaGlobalWheelZoomReady = true;
  window.addEventListener('wheel', function(e){
    var box = document.getElementById('sga-lightbox');
    var img = document.getElementById('sga-lb-img');
    if(!box || !img || !box.classList.contains('ak')) return;
    // Popup açıkken sayfa scroll yapmasın, tekerlek direkt zoom olsun
    e.preventDefault();
    e.stopPropagation();
    if(typeof sgaZoom === 'function'){
      sgaZoom(e.deltaY < 0 ? 0.22 : -0.22);
    }else{
      window.sgaZoomLevel = Math.max(.4, Math.min(5, (window.sgaZoomLevel || 1) + (e.deltaY < 0 ? 0.22 : -0.22)));
      img.style.transform = 'scale(' + window.sgaZoomLevel + ')';
    }
  }, {passive:false, capture:true});
})();
</script>


<!-- KY HOME: Etiket Şablonları Modülü -->
<script>
let _etiketSablonlari = null;
let _etiketFontlari = null;
const _ETK_DEFAULTS = {
  full:{x:218,y:210,size:30,max:300,align:'center',valign:'baseline',stroke:0,stroke_color:'',active:1,font:''},
  isim1:{x:218,y:174,size:29,max:270,align:'center',valign:'baseline',stroke:0,stroke_color:'',active:0,font:''},
  amp:{x:218,y:215,size:24,max:120,align:'center',valign:'baseline',stroke:0,stroke_color:'',active:0,font:''},
  isim2:{x:218,y:256,size:29,max:270,align:'center',valign:'baseline',stroke:0,stroke_color:'',active:0,font:''},
  tarih:{x:218,y:294,size:17,max:220,align:'center',valign:'baseline',stroke:0,stroke_color:'',active:1,font:'',date_auto_ratio:1,date_ratio:0.65},
  solo:{x:218,y:210,size:30,max:285,align:'center',valign:'baseline',stroke:0,stroke_color:'',active:0,font:''},
  solo_tarih:{x:218,y:250,size:17,max:220,align:'center',valign:'baseline',stroke:0,stroke_color:'',active:0,font:'',date_auto_ratio:1,date_ratio:0.65}
};
async function etiketSablonlariYukle(force=false){
  if(_etiketSablonlari && !force){ etiketSablonPanelRender(); etiketSiparisSelectRender(document.getElementById('sm-etiket-sablon')?.value||null); return _etiketSablonlari; }
  try{
    _etiketSablonlari = await apiFetch('GET','api/etiket_sablonlari.php');
    etiketSablonPanelRender();
    etiketSiparisSelectRender(document.getElementById('sm-etiket-sablon')?.value||null);
    return _etiketSablonlari;
  }catch(e){
    const el=document.getElementById('etiket-sablon-panel'); if(el) el.innerHTML='<div class="pkart">Etiket şablonları yüklenemedi.</div>';
    return [];
  }
}
async function etiketFontlariYukle(){
  if(_etiketFontlari) return _etiketFontlari;
  try{ _etiketFontlari = await apiFetch('GET','api/etiket_sablonlari.php?fonts=1'); }catch(e){ _etiketFontlari=[]; }
  return _etiketFontlari;
}
function etiketSiparisSelectRender(selected){
  const sel=document.getElementById('sm-etiket-sablon'); if(!sel) return;
  const list=Array.isArray(_etiketSablonlari)?_etiketSablonlari.filter(x=>String(x.aktif)==='1'):[];
  sel.innerHTML='<option value="">Varsayılan / İlk aktif şablon</option>'+list.map(s=>`<option value="${esc(s.id)}" ${String(selected||'')===String(s.id)?'selected':''}>${esc(s.kod)} - ${esc(s.ad)}</option>`).join('');
}
function etiketSablonPanelRender(){
  const box=document.getElementById('etiket-sablon-panel'); if(!box) return;
  const list=Array.isArray(_etiketSablonlari)?_etiketSablonlari:[];
  if(!list.length){ box.innerHTML='<div class="pkart">Henüz etiket şablonu yok. + Yeni Etiket Şablonu ile başlayın.</div>'; return; }
  apiFetch('GET','api/etiket_sablonlari.php?eksik=1').then(ek=>{const el=document.getElementById('etiket-eksik'); if(!el) return;
    const ekS=(Array.isArray(ek)?ek:[]).filter(e=>e.sebep!=='arka_plan'), ekB=(Array.isArray(ek)?ek:[]).filter(e=>e.sebep==='arka_plan');
    el.innerHTML=(ekB.length?'<div class="etk-eksik">Arka planı eksik şablonu seçilmiş siparişler (resim gelene kadar etiketi çıkmaz): '+ekB.map(e=>`<b>${esc(e.sablon)}</b> (${Number(e.siparis)} sipariş)`).join(' · ')+'. Resmi <b>✏️</b> ile ya da <b>📂 Klasörden al</b> ile yükleyin.</div>':'')+(ekS.length?'<div class="etk-eksik">Şablonu olmayan etiket kodları (bu siparişlerin etiketi çıkmaz): '+ekS.map(e=>`<b>${esc(e.kod)}</b> → ${esc(e.sablon)} gerekli (${Number(e.siparis)} sipariş)`).join(' · ')+'. <b>+ Yeni Etiket Şablonu</b> ile bu kodla ekleyin.</div>':'');}).catch(()=>{});
  const tamam=list.filter(s=>s.durum&&s.durum.konum_ayarli&&s.durum.gumus_ayri).length, bgEksik=list.filter(s=>s.durum&&s.durum.arka_plan_eksik).length;
  box.innerHTML='<div class="etk-ozet">'+tamam+' / '+list.length+' şablon tamam (konum ayarlı + gümüş resmi var)'+(bgEksik?' · <b>'+bgEksik+' şablonun arka planı eksik</b> (📂 Klasörden al ya da ✏️ ile yükleyin)':'')+'. Önizlemede örnek isim ve tarih var; yazı yanlış yerdeyse 🎨 ile düzeltin.</div><div id="etiket-eksik"></div><div class="etk-grid">'+list.map(s=>{
    // Onizleme: ornek isim + tarihle gercek cikti (altin / gumus); arka plan yoksa bos.
    const v=encodeURIComponent(s.guncelleme||'');
    const on=r=>`<img loading="lazy" src="api/etiket_zip_olustur.php?onizleme=1&template_id=${Number(s.id)}&renk=${r}&v=${v}" title="${r==='silver'?'Gümüş':'Altın'} önizleme" alt="">`;
    const du=s.durum||{};
    const g=(du.gold_var||du.gumus_var)?on('gold'):'';
    const si=du.gumus_var?on('silver'):'';
    const rozet=du.arka_plan_eksik?'<span class="etk-rozet">Arka plan eksik</span>':[du.konum==='ozel'?'<span class="etk-rozet ok">Konum ayarlı</span>':(du.konum==='otomatik'?'<span class="etk-rozet">Otomatik konum: önizlemeden kontrol et</span>':'<span class="etk-rozet">Konum ayarlanmadı</span>'),
      du.gumus_ayri?'<span class="etk-rozet ok">Gümüş resmi var</span>':'<span class="etk-rozet">Gümüş resmi yok</span>'].join('');
    return `<div class="etk-card ${String(s.aktif)==='1'?'':'passive'}"><div class="etk-card-head"><div><span class="etk-kod">${esc(s.kod||'')}</span><div class="etk-title">${esc(s.ad||'')}</div><div class="etk-meta">${s.genislik||437}×${s.yukseklik||437}px · ${String(s.aktif)==='1'?'Aktif':'Pasif'}<br>Font: ${esc((s.font_dosya||'Varsayılan').split('/').pop())}</div></div><div style="display:flex;gap:6px"><button class="btn" title="Görsel Editör" onclick='etiketGorselEditorAc(${JSON.stringify(s).replace(/'/g,"&#39;")})'>🎨</button><button class="btn" onclick='etiketSablonModalAc(${JSON.stringify(s).replace(/'/g,"&#39;")})'>✏️</button><button class="del-btn" onclick="etiketSablonSil(${Number(s.id)})">×</button></div></div><div class="etk-rozetler">${rozet}</div><div class="etk-preview">${g}${si}${(!g&&!si)?`<span class="etk-meta">Arka plan eksik: ${esc(s.kod||'')}-altin.png ve ${esc(s.kod||'')}-gumus.png yükleyin</span>`:''}</div></div>`;
  }).join('')+'</div>';
}
function etiketAyarSatirlariRender(ayarlar){
  const body=document.getElementById('etm-ayarlar'); if(!body) return;
  const labels={isim1:'İsim 1',amp:'&',isim2:'İsim 2',tarih:'Tarih',solo:'Tek İsim',solo_tarih:'Tek İsim Tarih'};
  const keys=['isim1','amp','isim2','tarih','solo','solo_tarih'];
  body.innerHTML=keys.map(k=>{const a=(ayarlar&&ayarlar[k])||_ETK_DEFAULTS[k];return `<tr data-key="${k}"><td>${labels[k]}</td><td><input data-f="x" type="number" value="${a.x}"></td><td><input data-f="y" type="number" value="${a.y}"></td><td><input data-f="size" type="number" value="${a.size}"></td><td><input data-f="max" type="number" value="${a.max}"></td><td><select data-f="align"><option value="center" ${a.align==='center'?'selected':''}>Orta</option><option value="left" ${a.align==='left'?'selected':''}>Sol</option><option value="right" ${a.align==='right'?'selected':''}>Sağ</option></select></td></tr>`}).join('');
}
async function etiketSablonModalAc(s=null){
  await etiketFontlariYukle();
  document.getElementById('etm-bas').textContent=s?'Etiket Şablonunu Düzenle':'Yeni Etiket Şablonu';
  document.getElementById('etm-id').value=s?.id||''; document.getElementById('etm-kod').value=s?.kod||etiketSonrakiKod(); document.getElementById('etm-ad').value=s?.ad||'';
  document.getElementById('etm-sira').value=s?.sira||99; document.getElementById('etm-aktif').value=String(s?.aktif??1); document.getElementById('etm-genislik').value=s?.genislik||''; document.getElementById('etm-yukseklik').value=s?.yukseklik||'';
  document.getElementById('etm-bg-gold-old').value=s?.arka_plan_gold||''; document.getElementById('etm-bg-silver-old').value=s?.arka_plan_silver||''; document.getElementById('etm-color-gold').value=s?.yazi_rengi_gold||'#111111'; document.getElementById('etm-color-silver').value=s?.yazi_rengi_silver||'#111111';
  const fs=document.getElementById('etm-font'); fs.innerHTML='<option value="">Varsayılan font</option>'+(_etiketFontlari||[]).map(f=>`<option value="${esc(f.path)}" ${s?.font_dosya===f.path?'selected':''}>${esc(f.ad)}</option>`).join('');
  ['etm-bg-gold','etm-bg-silver'].forEach(id=>{const e=document.getElementById(id); if(e) e.value='';});
  etiketAyarSatirlariRender(s?.ayarlar||_ETK_DEFAULTS);
  document.getElementById('etiket-sablon-modal').style.display='flex';
}
function etiketSonrakiKod(){const n=(_etiketSablonlari||[]).map(x=>parseInt(String(x.kod||'').replace(/\D+/g,''),10)||0);return 'KY-'+String((n.length?Math.max(...n):0)+1).padStart(2,'0');}
/* Klasorden al: tasarim/etiket-sablonlari icindeki KY-NN-altin.png / KY-NN-gumus.png (once rapor, sonra onayla bagla) */
async function etiketKlasorAc(){
  const m=document.getElementById('etiket-klasor-modal'); m.style.display='flex';
  const b=document.getElementById('ekl-govde'); b.innerHTML='Klasör okunuyor…';
  try{ const r=await apiFetch('GET','api/etiket_sablonlari.php?klasor=1'); if(r&&r.hata) throw new Error(r.hata); etiketKlasorCiz(r,false); }catch(e){ b.textContent='Okunamadı: '+(e.message||e); }
}
const _EKL_DURUM={hazir:'Bağlanacak',bagli:'Zaten bağlı',farkli:'Şablonda başka resim var',hata:'Uygun değil',baglandi:'Bağlandı ✓'};
function etiketKlasorCiz(r,uygulandi){
  const b=document.getElementById('ekl-govde'), sat=r.satirlar||[], o=r.ozet||{};
  if(!r.var||!sat.length){ b.innerHTML='<p class="etk-meta">Klasörde resim yok. Canva\'dan PNG indirip panelin Dosyalar sekmesinden <b>tasarim/etiket-sablonlari/</b> klasörüne yükleyin. Ad: <b>KY-17-altin.png</b>, <b>KY-17-gumus.png</b> (kare, en az 437 px).</p>'; document.getElementById('ekl-uygula').style.display='none'; return; }
  b.innerHTML=(uygulandi?`<p class="etk-ozet">${Number(o.baglandi||0)} resim bağlandı, ${Number(o.sablon_acildi||0)} yeni şablon, ${Number(o.siparis_baglandi||0)} sipariş şablona bağlandı.</p>`:'')+
   '<ul class="ekl-liste">'+sat.map(x=>`<li class="ekl-${esc(x.durum)}"><div><b>${esc(x.dosya)}</b> <span class="etk-meta">${[x.kod,x.renk==='gold'?'Altın':(x.renk==='silver'?'Gümüş':''),x.w?Number(x.w)+'×'+Number(x.h)+' px':''].filter(Boolean).map(esc).join(' · ')}</span></div><div><b>${esc(_EKL_DURUM[x.durum]||x.durum)}</b> <span class="etk-meta">${esc(x.mesaj||'')}</span>${x.durum==='farkli'?` <label class="etk-meta"><input type="checkbox" data-degistir="${esc(x.dosya)}"> bununla değiştir</label>`:''}</div></li>`).join('')+'</ul>';
  const bekleyen=sat.some(x=>x.durum==='hazir'||x.durum==='farkli');
  document.getElementById('ekl-uygula').style.display=bekleyen?'':'none';
}
async function etiketKlasorUygula(){
  const deg=[...document.querySelectorAll('#ekl-govde [data-degistir]:checked')].map(x=>x.dataset.degistir);
  const btn=document.getElementById('ekl-uygula'); btn.disabled=true;
  try{ const r=await apiFetch('POST','api/etiket_sablonlari.php',{eylem:'klasorden_al',degistir:deg}); if(r&&r.hata) throw new Error(r.hata); etiketKlasorCiz(r,true); await etiketSablonlariYukle(true); }
  catch(e){ bil('Bağlanamadı: '+(e.message||e),'hata'); }
  btn.disabled=false;
}
function etiketSablonModalKapat(){document.getElementById('etiket-sablon-modal').style.display='none'}
function etiketAyarTopla(){
  const out={}; document.querySelectorAll('#etm-ayarlar tr').forEach(tr=>{const k=tr.dataset.key;out[k]={};tr.querySelectorAll('[data-f]').forEach(inp=>{const f=inp.dataset.f;out[k][f]=(f==='align')?inp.value:(parseInt(inp.value)||0);});}); return out;
}
async function etiketSablonKaydet(){
  const fd=new FormData(); const id=document.getElementById('etm-id').value; if(id) fd.append('id',id);
  const kod=document.getElementById('etm-kod').value.trim(), ad=document.getElementById('etm-ad').value.trim(); if(!kod){bil('Kod zorunlu (ör. KY-28)','hata');return;}
  [['kod',kod],['ad',ad],['sira',document.getElementById('etm-sira').value||99],['aktif',document.getElementById('etm-aktif').value],['genislik',document.getElementById('etm-genislik').value||(id?437:'')],['yukseklik',document.getElementById('etm-yukseklik').value||(id?437:'')],['font_dosya',document.getElementById('etm-font').value],['arka_plan_gold',document.getElementById('etm-bg-gold-old').value],['arka_plan_silver',document.getElementById('etm-bg-silver-old').value],['yazi_rengi_gold',document.getElementById('etm-color-gold').value||'#111111'],['yazi_rengi_silver',document.getElementById('etm-color-silver').value||'#111111'],['ayarlar',JSON.stringify(etiketAyarTopla())]].forEach(x=>fd.append(x[0],x[1]));
  const gf=document.getElementById('etm-bg-gold').files[0]; if(gf) fd.append('arka_plan_gold_file',gf);
  const sf=document.getElementById('etm-bg-silver').files[0]; if(sf) fd.append('arka_plan_silver_file',sf);
  const r=await fetch('api/etiket_sablonlari.php',{method:id?'POST':'POST',body:fd,credentials:'same-origin'}); const j=await r.json().catch(()=>({hata:'Kayıt cevabı okunamadı'}));
  if(!r.ok||j.hata){bil(j.hata||'Kaydedilemedi','hata');return;}
  etiketSablonModalKapat(); await etiketSablonlariYukle(true); bil('Etiket şablonu kaydedildi ✓'+(j.siparis_baglandi?' · '+j.siparis_baglandi+' sipariş bu şablona bağlandı':''));
}
async function etiketSablonSil(id){if(!confirm('Etiket şablonu silinsin mi?'))return;const r=await apiFetch('DELETE','api/etiket_sablonlari.php?id='+encodeURIComponent(id));await etiketSablonlariYukle(true);bil('Etiket şablonu silindi ✓')}
document.addEventListener('DOMContentLoaded',()=>{etiketSablonlariYukle().catch(()=>{});});
</script>



<!-- KY HOME: Etiket Görsel Editör Script -->
<script>
const EGE_LABELS={full:'Çift isim (yan yana)',isim1:'İsim 1',amp:'&',isim2:'İsim 2',tarih:'Tarih',solo:'Tek İsim',solo_tarih:'Tek İsim Tarih',initial1:'Baş Harf 1',initial2:'Baş Harf 2',initials:'Baş Harfler'};
let ege={sablon:null,ayarlar:{},selected:'isim1',zoom:1,drag:null};
const egeFontCache={};
function etiketGorselEditorDefaults(){return JSON.parse(JSON.stringify(_ETK_DEFAULTS||{}));}
function egeEnsureDefaults(){const d=etiketGorselEditorDefaults();ege.ayarlar=Object.assign({},d,ege.ayarlar||{});const w=parseInt(ege.sablon?.genislik||437),h=parseInt(ege.sablon?.yukseklik||437);const extra={initial1:{x:Math.round(w*0.32),y:Math.round(h*0.22),size:92,max:140,align:'center',valign:'middle',active:0,stroke:0,stroke_color:'',font:''},initial2:{x:Math.round(w*0.68),y:Math.round(h*0.62),size:92,max:140,align:'center',valign:'middle',active:0,stroke:0,stroke_color:'',font:''},initials:{x:Math.round(w*0.5),y:Math.round(h*0.32),size:90,max:260,align:'center',valign:'middle',active:0,stroke:0,stroke_color:'',font:''}};Object.keys(extra).forEach(k=>{if(!ege.ayarlar[k])ege.ayarlar[k]=extra[k];});Object.keys(ege.ayarlar).forEach(k=>{ege.ayarlar[k]=Object.assign({},d[k]||extra[k]||{},ege.ayarlar[k]||{});if(ege.ayarlar[k].stroke===undefined)ege.ayarlar[k].stroke=0;if(ege.ayarlar[k].stroke_color===undefined)ege.ayarlar[k].stroke_color='';if(ege.ayarlar[k].active===undefined)ege.ayarlar[k].active=(d[k]?.active?1:0);if(ege.ayarlar[k].font===undefined)ege.ayarlar[k].font='';if(egeIsDateField(k)){if(ege.ayarlar[k].date_auto_ratio===undefined)ege.ayarlar[k].date_auto_ratio=1;if(ege.ayarlar[k].date_ratio===undefined)ege.ayarlar[k].date_ratio=0.65;}});}
async function etiketGorselEditorAc(s=null){await Promise.all([etiketSablonlariYukle(true),etiketFontlariYukle()]);const list=Array.isArray(_etiketSablonlari)?_etiketSablonlari:[];if(!list.length){bil('Önce bir etiket şablonu oluşturmalısın','hata');return;}ege.sablon=s||list[0];ege.ayarlar=JSON.parse(JSON.stringify(ege.sablon.ayarlar||etiketGorselEditorDefaults()));egeEnsureDefaults();ege.selected=ege.ayarlar.full?'full':(ege.ayarlar.isim1?'isim1':Object.keys(ege.ayarlar)[0]);ege.zoom=1;const sel=document.getElementById('ege-template');sel.innerHTML=list.map(x=>`<option value="${esc(x.id)}" ${String(x.id)===String(ege.sablon.id)?'selected':''}>${esc(x.kod)} - ${esc(x.ad)}</option>`).join('');document.getElementById('etiket-gorsel-editor').style.display='flex';etiketGorselEditorRender();}
function etiketGorselEditorKapat(){document.getElementById('etiket-gorsel-editor').style.display='none';}
function etiketGorselEditorSablonSec(){const id=document.getElementById('ege-template').value;const s=(_etiketSablonlari||[]).find(x=>String(x.id)===String(id));if(s)etiketGorselEditorAc(s);}
function etiketGorselEditorZoom(delta){ege.zoom=Math.max(.35,Math.min(2.2,(ege.zoom||1)+delta));etiketGorselEditorRender();}
function etiketGorselEditorReset(){if(!confirm('Yazı alanları varsayılana dönsün mü?'))return;ege.ayarlar=etiketGorselEditorDefaults();egeEnsureDefaults();etiketGorselEditorRender();}
function egeBgUrl(){const tip=document.getElementById('ege-bg')?.value||'gold';return tip==='silver'?(ege.sablon?.arka_plan_silver||ege.sablon?.arka_plan_gold||''):(ege.sablon?.arka_plan_gold||ege.sablon?.arka_plan_silver||'');}
function egeColor(){const tip=document.getElementById('ege-bg')?.value||'gold';return tip==='silver'?(ege.sablon?.yazi_rengi_silver||'#111111'):(ege.sablon?.yazi_rengi_gold||'#111111');}
function egeSample(k){if(k==='amp')return '&';if(k==='tarih')return '25.05.2026';if(k==='solo')return 'Fatma';if(k==='solo_tarih')return 'Fatma / 08.05.2026';if(k==='full')return 'Fatma & Gürkan';if(k==='isim2')return 'Gürkan';if(k==='initial1')return 'F';if(k==='initial2')return 'G';if(k==='initials')return 'F | G';return 'Fatma';}
function egeFontFamily(path){path=(path||'').trim();if(!path)return '';if(egeFontCache[path])return egeFontCache[path];const name='EGEFont_'+Object.keys(egeFontCache).length;let st=document.getElementById('ege-dynamic-fonts');if(!st){st=document.createElement('style');st.id='ege-dynamic-fonts';document.head.appendChild(st);}const safe=path.replace(/\\/g,'/').replace(/"/g,'%22');st.appendChild(document.createTextNode(`@font-face{font-family:"${name}";src:url("${safe}");font-display:swap;}\n`));egeFontCache[path]=name;return name;}
function egeFieldFontPath(a){return (a&&a.font)?a.font:(ege.sablon?.font_dosya||'');}
function egeFontOptions(sel){const base=ege.sablon?.font_dosya||'';const list=Array.isArray(_etiketFontlari)?_etiketFontlari:[];const rows=['<option value="">Şablon fontu / varsayılan'+(base?' ('+esc(base.split('/').pop())+')':'')+'</option>'];list.forEach(f=>rows.push(`<option value="${esc(f.path)}" ${String(sel||'')===String(f.path)?'selected':''}>${esc(f.ad||f.path)}</option>`));return rows.join('');}
function egeIsDateField(k){return ['tarih','date','solo_tarih','tek_isim_tarih','tekisim_tarih'].includes(String(k||'').toLowerCase());}
function egePrimaryNameSize(){let best=0;Object.keys(ege.ayarlar||{}).forEach(k=>{if(egeIsDateField(k))return;const a=ege.ayarlar[k];if(!a||!parseInt(a.active||0))return;best=Math.max(best,parseFloat(a.size||0)||0);});return best||30;}
function egeEffectiveSize(k,a){let fs=parseFloat(a?.size||18)||18;if(egeIsDateField(k)&&parseInt(a?.date_auto_ratio||0)){const r=Math.max(.25,Math.min(1,parseFloat(a?.date_ratio||0.65)||0.65));fs=Math.max(6,egePrimaryNameSize()*r);}return fs;}
function egeTextShadow(a,z){const sw=Math.max(0,Math.min(6,parseFloat(a.stroke||0)||0));if(!sw)return '';const c=a.stroke_color||egeColor();const step=sw<1?sw:1;const r=Math.max(step,sw);const arr=[];for(let dx=-r;dx<=r+0.001;dx+=step){for(let dy=-r;dy<=r+0.001;dy+=step){if(Math.abs(dx)<0.001&&Math.abs(dy)<0.001)continue;if(Math.sqrt(dx*dx+dy*dy)>(sw+0.35))continue;arr.push(`${(dx*z).toFixed(2)}px ${(dy*z).toFixed(2)}px 0 ${c}`);}}return arr.join(',');}
function etiketGorselEditorRender(){if(!ege.sablon)return;egeEnsureDefaults();const w=parseInt(ege.sablon.genislik||437),h=parseInt(ege.sablon.yukseklik||437),z=ege.zoom||1;document.getElementById('ege-sub').textContent=`${ege.sablon.kod||''} · ${w}×${h}px · Referans noktası + Corel hizalama`;const ab=document.getElementById('ege-artboard');ab.style.width=(w*z)+'px';ab.style.height=(h*z)+'px';ab.innerHTML='';const bg=egeBgUrl();if(bg){const img=document.createElement('img');img.src=bg;ab.appendChild(img);}else{const ph=document.createElement('div');ph.className='etk-placeholder-bg';ph.innerHTML='Bu şablonda PNG arka plan yok.<br>Önce klasik düzenlemeden Gold/Gümüş PNG yükle.';ab.appendChild(ph);}const gx=document.createElement('div');gx.className='etk-guide-x';gx.style.left=(w*z/2)+'px';ab.appendChild(gx);const gy=document.createElement('div');gy.className='etk-guide-y';gy.style.top=(h*z/2)+'px';ab.appendChild(gy);Object.keys(ege.ayarlar||{}).forEach(k=>egeBoxOlustur(k));egeFieldListRender();egePropsRender();}
function egeBoxOlustur(k){const a=ege.ayarlar[k];if(!a)return;if(!parseInt(a.active||0))return;const z=ege.zoom||1;const el=document.createElement('div');el.className='etk-textbox '+(ege.selected===k?'active':'');el.dataset.key=k;const max=parseInt(a.max||120),fs=egeEffectiveSize(k,a),x=parseInt(a.x||0),y=parseInt(a.y||0),h=Math.max(fs*1.65,24),al=a.align||'center',va=a.valign||'baseline';let left=al==='left'?x:(al==='right'?x-max:x-max/2);let top=va==='top'?y:(va==='middle'?y-h/2:(va==='bottom'?y-h:y-fs/1.2));el.style.left=(left*z)+'px';el.style.top=(top*z)+'px';el.style.width=(max*z)+'px';el.style.height=(h*z)+'px';el.style.fontSize=(fs*z)+'px';el.style.color=egeColor();el.style.textShadow=egeTextShadow(a,z);const ff=egeFontFamily(egeFieldFontPath(a));if(ff)el.style.fontFamily=ff;el.style.justifyContent=(al==='left'?'flex-start':al==='right'?'flex-end':'center');el.style.opacity=(parseInt(a.active||0)?'1':'0.35');const dotLeft=al==='left'?0:(al==='right'?100:50);let dotTop=va==='top'?0:(va==='middle'?50:(va==='bottom'?100:62));const fontName=(a.font||'').split('/').pop();el.innerHTML=`<span class="label">${EGE_LABELS[k]||k}${parseInt(a.active||0)?'':' · PASİF'}${fontName?' · '+esc(fontName):''}${parseFloat(a.stroke||0)>0?' · AH '+parseFloat(a.stroke):''}</span><span>${egeSample(k)}</span><span class="anchor-dot" style="left:${dotLeft}%;top:${dotTop}%"></span><span class="handle"></span>`;el.addEventListener('mousedown',e=>egeMouseDown(e,k));document.getElementById('ege-artboard').appendChild(el);}
function egeFieldListRender(){const box=document.getElementById('ege-field-list');box.innerHTML=Object.keys(ege.ayarlar||{}).map(k=>`<button class="etk-field-btn ${ege.selected===k?'active':''}" style="${parseInt(ege.ayarlar[k]?.active||0)?'':'opacity:.45'}" onclick="egeSelect('${k}')">${EGE_LABELS[k]||k}${parseInt(ege.ayarlar[k]?.active||0)?'':' · pasif'}${ege.ayarlar[k]?.font?' · '+esc((ege.ayarlar[k].font||'').split('/').pop()):''}${parseFloat(ege.ayarlar[k]?.stroke||0)>0?' · AH '+parseFloat(ege.ayarlar[k].stroke):''}</button>`).join('');}
function egeSelect(k){ege.selected=k;etiketGorselEditorRender();}
function egeAlignTool(action){
  const k=ege.selected,a=ege.ayarlar?.[k]; if(!a)return;
  const w=parseInt(ege.sablon?.genislik||437),h=parseInt(ege.sablon?.yukseklik||437);
  if(action==='selectedCenter'){a.x=Math.round(w/2);a.align='center';}
  if(action==='selectedMiddle'){a.y=Math.round(h/2);a.valign='middle';}
  if(action==='activeCenter'){Object.values(ege.ayarlar||{}).forEach(o=>{if(o&&parseInt(o.active||0)){o.x=Math.round(w/2);o.align='center';}});}
  if(action==='activeMiddle'){Object.values(ege.ayarlar||{}).forEach(o=>{if(o&&parseInt(o.active||0)){o.y=Math.round(h/2);o.valign='middle';}});}
  if(action==='activeToSelectedX'){Object.values(ege.ayarlar||{}).forEach(o=>{if(o&&parseInt(o.active||0)){o.x=parseInt(a.x||0);o.align=a.align||'center';}});}
  if(action==='dateToNameX'){Object.keys(ege.ayarlar||{}).forEach(key=>{const o=ege.ayarlar[key];if(o&&parseInt(o.active||0)&&egeIsDateField(key)){o.x=parseInt(a.x||0);o.align=a.align||'center';}});}
  etiketGorselEditorRender();
}
function egePropsRender(){const box=document.getElementById('ege-props');const k=ege.selected;const a=ege.ayarlar?.[k];if(!a){box.innerHTML='<div class="hint">Alan seç.</div>';return;}const sc=a.stroke_color||egeColor();const isDate=egeIsDateField(k);const effective=egeEffectiveSize(k,a).toFixed(1);const dateBlock=isDate?`<div class="etk-prop"><label><input type="checkbox" ${parseInt(a.date_auto_ratio??1)?'checked':''} onchange="egeProp('date_auto_ratio',this.checked?1:0)"> Tarih boyutu isimlere orantılı olsun</label></div><div class="etk-prop-row"><div class="etk-prop"><label>Tarih Oranı</label><input type="number" min="25" max="100" step="1" value="${Math.round((parseFloat(a.date_ratio||0.65))*100)}" oninput="egeProp('date_ratio_percent',this.value)"></div><div class="etk-prop"><label>Hesaplanan Boy</label><input type="text" value="${effective}" disabled></div></div>`:'';box.innerHTML=`<div class="etk-prop"><label><input type="checkbox" ${parseInt(a.active||0)?'checked':''} onchange="egeProp('active',this.checked?1:0)"> Çıktıda göster</label></div><div class="etk-align-tools"><button type="button" onclick="egeAlignTool('selectedCenter')">Seçili X Ortala</button><button type="button" onclick="egeAlignTool('selectedMiddle')">Seçili Y Ortala</button><button type="button" onclick="egeAlignTool('activeCenter')">Aktifleri X Ortala</button><button type="button" onclick="egeAlignTool('activeToSelectedX')">Aktifleri Buna Hizala</button><button type="button" onclick="egeAlignTool('dateToNameX')">Tarih X = Seçili</button><button type="button" onclick="egeAlignTool('activeMiddle')">Aktifleri Y Ortala</button></div><div class="etk-prop"><label>Bu Alanın Fontu</label><select onchange="egeProp('font',this.value)">${egeFontOptions(a.font||'')}</select></div><div class="etk-prop-row"><div class="etk-prop"><label>X Referans</label><input type="number" value="${parseInt(a.x||0)}" oninput="egeProp('x',this.value)"></div><div class="etk-prop"><label>Y Referans</label><input type="number" value="${parseInt(a.y||0)}" oninput="egeProp('y',this.value)"></div></div><div class="etk-prop-row"><div class="etk-prop"><label>${isDate?'Manuel Font Boyutu':'Font Boyutu'}</label><input type="number" value="${parseInt(a.size||18)}" oninput="egeProp('size',this.value)"></div><div class="etk-prop"><label>MAX / Genişlik</label><input type="number" value="${parseInt(a.max||120)}" oninput="egeProp('max',this.value)"></div></div>${dateBlock}<div class="etk-prop-row"><div class="etk-prop"><label>Yatay Hizalama</label><select onchange="egeProp('align',this.value)"><option value="center" ${a.align==='center'?'selected':''}>Orta</option><option value="left" ${a.align==='left'?'selected':''}>Sol</option><option value="right" ${a.align==='right'?'selected':''}>Sağ</option></select></div><div class="etk-prop"><label>Dikey Referans</label><select onchange="egeProp('valign',this.value)"><option value="baseline" ${(a.valign||'baseline')==='baseline'?'selected':''}>Yazı Çizgisi</option><option value="top" ${a.valign==='top'?'selected':''}>Üst</option><option value="middle" ${a.valign==='middle'?'selected':''}>Orta</option><option value="bottom" ${a.valign==='bottom'?'selected':''}>Alt</option></select></div></div><div class="etk-prop-row"><div class="etk-prop"><label>Ana Hat / Kalınlık</label><input type="number" min="0" max="6" step="0.25" value="${parseFloat(a.stroke||0)}" oninput="egeProp('stroke',this.value)"></div><div class="etk-prop"><label>Ana Hat Rengi</label><input type="color" value="${esc(sc)}" oninput="egeProp('stroke_color',this.value)"></div></div><div class="etk-mini-note">Kırmızı nokta gerçek referans noktasıdır. Uzun/kısa isimlerde kayma olmaması için genelde <b>Yatay: Orta</b>, <b>Dikey: Orta</b> kullan. Tarihi seçip “Tarih X = Seçili” ile isimle aynı eksene bağlayabilirsin.</div>`;}
function egeProp(f,v){const a=ege.ayarlar[ege.selected];if(!a)return;if(f==='align'||f==='valign'||f==='stroke_color'||f==='font')a[f]=v;else if(f==='date_ratio_percent')a.date_ratio=Math.max(.25,Math.min(1,(parseFloat(v)||65)/100));else if(f==='date_auto_ratio')a.date_auto_ratio=parseInt(v)?1:0;else if(f==='stroke')a[f]=Math.max(0,Math.min(6,parseFloat(v)||0));else if(f==='active')a[f]=parseInt(v)?1:0;else a[f]=(parseInt(v)||0);etiketGorselEditorRender();}
function egeMouseDown(ev,k){ev.preventDefault();ev.stopPropagation();ege.selected=k;const isResize=ev.target.classList.contains('handle');const a=ege.ayarlar[k];const z=ege.zoom||1;ege.drag={k,isResize,sx:ev.clientX,sy:ev.clientY,ox:parseInt(a.x||0),oy:parseInt(a.y||0),om:parseInt(a.max||120)};document.addEventListener('mousemove',egeMouseMove);document.addEventListener('mouseup',egeMouseUp);etiketGorselEditorRender();}
function egeMouseMove(ev){if(!ege.drag)return;const d=ege.drag,a=ege.ayarlar[d.k],z=ege.zoom||1,dx=(ev.clientX-d.sx)/z,dy=(ev.clientY-d.sy)/z;if(d.isResize){a.max=Math.max(30,Math.round(d.om+dx));}else{a.x=Math.round(d.ox+dx);a.y=Math.round(d.oy+dy);}if(ege._raf)return;ege._raf=requestAnimationFrame(()=>{ege._raf=0;if(!ege.drag)return;const ab=document.getElementById('ege-artboard');const eski=ab&&ab.querySelector('.etk-textbox[data-key="'+d.k+'"]');if(eski)eski.remove();egeBoxOlustur(d.k);});}/* surukleme: yalniz tasinan kutu yeniden cizilir (tam cizim her fare hareketinde arka plani ve paneli bastan kuruyordu, yavasti) */
function egeMouseUp(){const surukleniyordu=!!ege.drag;ege.drag=null;if(ege._raf){cancelAnimationFrame(ege._raf);ege._raf=0;}document.removeEventListener('mousemove',egeMouseMove);document.removeEventListener('mouseup',egeMouseUp);if(surukleniyordu)etiketGorselEditorRender();}
async function etiketGorselEditorKaydet(){if(!ege.sablon?.id){bil('Şablon seçilemedi','hata');return false;}egeEnsureDefaults();const fd=new FormData(),s=ege.sablon;[['id',s.id],['kod',s.kod],['ad',s.ad],['sira',s.sira||99],['aktif',s.aktif??1],['genislik',s.genislik||437],['yukseklik',s.yukseklik||437],['font_dosya',s.font_dosya||''],['arka_plan_gold',s.arka_plan_gold||''],['arka_plan_silver',s.arka_plan_silver||''],['yazi_rengi_gold',s.yazi_rengi_gold||'#111111'],['yazi_rengi_silver',s.yazi_rengi_silver||'#111111'],['layout_mode',s.layout_mode||'inline'],['show_date',s.show_date??1],['isim_font_dosya',s.isim_font_dosya||s.font_dosya||''],['tarih_font_dosya',s.tarih_font_dosya||''],['isim_font_bold',s.isim_font_bold||0],['tarih_font_bold',s.tarih_font_bold||0],['isim_stroke_width',s.isim_stroke_width||0],['tarih_stroke_width',s.tarih_stroke_width||0],['ayarlar',JSON.stringify(ege.ayarlar)]].forEach(x=>fd.append(x[0],x[1]));const r=await fetch('api/etiket_sablonlari.php',{method:'POST',body:fd,credentials:'same-origin'});const j=await r.json().catch(()=>({hata:'Kayıt cevabı okunamadı'}));if(!r.ok||j.hata){bil(j.hata||'Görsel ayarlar kaydedilemedi','hata');return false;}await etiketSablonlariYukle(true);const fresh=(_etiketSablonlari||[]).find(x=>String(x.id)===String(s.id));if(fresh){ege.sablon=fresh;ege.ayarlar=JSON.parse(JSON.stringify(fresh.ayarlar||ege.ayarlar));egeEnsureDefaults();}bil('Görsel editör ayarları kaydedildi ✓');etiketGorselEditorRender();return true;}
async function etiketGorselEditorTestZip(tumSablonlar){
  if(!tumSablonlar && !ege.sablon?.id){bil('Önce test edilecek şablonu seç.','hata');return;}
  if(tumSablonlar){ if(!confirm('Tüm aktif etiket şablonları için örnek test ZIP oluşturulsun mu?')) return; }
  else {
    const ok = await etiketGorselEditorKaydet();
    if(!ok) return;
  }
  const payload = {test_mode:1, all_templates:tumSablonlar?1:0, template_id:tumSablonlar?0:parseInt(ege.sablon.id), count:5, tarih:1, sablon:ege.sablon?.kod||'KY-01'};
  try{
    bil(tumSablonlar?'Tüm şablonlar için test ZIP hazırlanıyor...':'Bu şablon için test ZIP hazırlanıyor...');
    const r = await fetch('api/etiket_zip_olustur.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload),credentials:'same-origin'});
    const ct = r.headers.get('content-type')||'';
    if(!r.ok || ct.includes('application/json')){
      const j = await r.json().catch(()=>({hata:'Test ZIP oluşturulamadı'}));
      bil(j.hata||'Test ZIP oluşturulamadı','hata'); return;
    }
    const blob = await r.blob();
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = tumSablonlar ? 'etiket_test_tum_sablonlar.zip' : 'etiket_test_'+(ege.sablon?.kod||'sablon')+'.zip';
    document.body.appendChild(a); a.click(); a.remove();
    setTimeout(()=>URL.revokeObjectURL(url),1500);
    bil('Test ZIP indirildi ✓');
  }catch(err){
    console.error(err); bil('Test ZIP sırasında hata oluştu','hata');
  }
}
</script>


<!-- KY HOME: Akıllı Çift İsim Grubu Patch -->
<style>
.etk-textbox .ege-smart-text{white-space:pre-line;line-height:1.08;text-align:center;width:100%;display:block;}
</style>
<script>
(function(){
  try{
    if(typeof _ETK_DEFAULTS==='object'){
      _ETK_DEFAULTS.smart={x:218,y:230,size:34,max:330,align:'center',valign:'middle',stroke:0,stroke_color:'',active:0,font:'',mode:'auto',line_gap:0.18,amp_ratio:0.72};
    }
    if(typeof EGE_LABELS==='object'){
      EGE_LABELS.smart='Akıllı Çift İsim Grubu';
      EGE_LABELS.smart_couple='Akıllı Çift İsim Grubu';
    }
    window.egeIsSmartField=function(k){return ['smart','smart_couple','akilli','akilli_cift','cift_grup','stack_group'].includes(String(k||'').toLowerCase());};
    const oldEnsure=window.egeEnsureDefaults||egeEnsureDefaults;
    window.egeEnsureDefaults=function(){
      oldEnsure();
      const w=parseInt(ege.sablon?.genislik||437), h=parseInt(ege.sablon?.yukseklik||437);
      if(!ege.ayarlar.smart){
        ege.ayarlar.smart={x:Math.round(w*.5),y:Math.round(h*.53),size:34,max:Math.round(w*.76),align:'center',valign:'middle',active:0,stroke:0,stroke_color:'',font:'',mode:'auto',line_gap:0.18,amp_ratio:0.72};
      }
      ['mode','line_gap','amp_ratio'].forEach(k=>{ if(ege.ayarlar.smart[k]===undefined){ ege.ayarlar.smart[k]= k==='mode'?'auto':(k==='line_gap'?0.18:0.72); }});
    };
    const oldSample=window.egeSample||egeSample;
    window.egeSample=function(k){ if(window.egeIsSmartField(k)) return 'Elif\n&\nMehmet'; return oldSample(k); };
    const oldBox=window.egeBoxOlustur||egeBoxOlustur;
    window.egeBoxOlustur=function(k){
      oldBox(k);
      const el=document.querySelector('.etk-textbox[data-key="'+k+'"]');
      if(el && window.egeIsSmartField(k)){
        const spans=el.querySelectorAll('span');
        if(spans[1]) spans[1].classList.add('ege-smart-text');
      }
    };
    const oldProp=window.egeProp||egeProp;
    window.egeProp=function(f,v){
      const a=ege.ayarlar[ege.selected];
      if(a && window.egeIsSmartField(ege.selected)){
        if(f==='mode') { a.mode=v; return etiketGorselEditorRender(); }
        if(f==='amp_ratio_percent') { a.amp_ratio=Math.max(.4,Math.min(1.2,(parseFloat(v)||72)/100)); return etiketGorselEditorRender(); }
        if(f==='line_gap') { a.line_gap=Math.max(0,Math.min(1,parseFloat(v)||0)); return etiketGorselEditorRender(); }
      }
      return oldProp(f,v);
    };
    const oldProps=window.egePropsRender||egePropsRender;
    window.egePropsRender=function(){
      oldProps();
      const k=ege.selected, a=ege.ayarlar?.[k];
      if(!a || !window.egeIsSmartField(k)) return;
      const box=document.getElementById('ege-props'); if(!box) return;
      const extra=document.createElement('div');
      extra.innerHTML=`<div class="etk-prop-row"><div class="etk-prop"><label>Grup Modu</label><select onchange="egeProp('mode',this.value)"><option value="auto" ${(a.mode||'auto')==='auto'?'selected':''}>Akıllı</option><option value="inline" ${a.mode==='inline'?'selected':''}>Yan yana zorla</option><option value="stacked" ${a.mode==='stacked'?'selected':''}>Alt alta zorla</option></select></div><div class="etk-prop"><label>& Boy Oranı %</label><input type="number" min="40" max="120" step="1" value="${Math.round((parseFloat(a.amp_ratio||0.72))*100)}" oninput="egeProp('amp_ratio_percent',this.value)"></div></div><div class="etk-prop"><label>Satır Aralığı</label><input type="number" min="0" max="1" step="0.05" value="${parseFloat(a.line_gap||0.18)}" oninput="egeProp('line_gap',this.value)"></div><div class="etk-mini-note">Akıllı grup: yan yana sığarsa tek satır; uzun isim veya dengesiz uzunluk varsa otomatik alt alta basar. Bu alanı kullanırken eski İsim 1 / & / İsim 2 alanlarını pasif bırak.</div>`;
      box.insertBefore(extra, box.children[2]||null);
    };
  }catch(e){ console.warn('Akıllı çift isim patch yüklenemedi', e); }
})();
</script>


<!-- KY HOME: Final Temiz Sistem - Pasif Gizle + Grup Modları -->
<script>
(function(){
  try{
    const _oldBoxFinal = window.egeBoxOlustur;
    window.egeBoxOlustur = function(k){
      const a = window.ege && ege.ayarlar ? ege.ayarlar[k] : null;
      if(a && !parseInt(a.active || 0)) return;
      return _oldBoxFinal ? _oldBoxFinal(k) : undefined;
    };
    const _oldSampleFinal = window.egeSample;
    window.egeSample = function(k){
      const a = window.ege && ege.ayarlar ? ege.ayarlar[k] : null;
      if(window.egeIsSmartField && window.egeIsSmartField(k)){
        const mode = (a && a.mode) || 'auto';
        if(mode === 'inline') return 'Fatma & Gürkan';
        if(mode === 'stacked') return 'Fatma\n&\nGürkan';
        return 'Elif\n&\nMehmet';
      }
      return _oldSampleFinal ? _oldSampleFinal(k) : k;
    };
    const _oldPropsFinal = window.egePropsRender;
    window.egePropsRender = function(){
      if(_oldPropsFinal) _oldPropsFinal();
      const k = ege && ege.selected, a = ege && ege.ayarlar ? ege.ayarlar[k] : null;
      if(!a || !(window.egeIsSmartField && window.egeIsSmartField(k))) return;
      const box = document.getElementById('ege-props');
      if(!box || box.dataset.smartFinal === '1') return;
      box.dataset.smartFinal = '1';
      const note = document.createElement('div');
      note.className = 'etk-mini-note';
      note.innerHTML = '<b>Grup modu:</b> Yan yana zorla, alt alta zorla veya akıllı seçebilirsin. Pasif alanlar tasarım yüzeyinde görünmez; sadece sağdaki listede kalır.';
      box.appendChild(note);
    };
  }catch(e){ console.warn('Final temiz sistem patch yüklenemedi', e); }
})();
</script>

<!-- KY HOME: Stable Full Group Modes + True Hidden Passive Fields -->
<script>
(function(){try{
function kyGroupDefaults(){var w=parseInt((ege&&ege.sablon&&ege.sablon.genislik)||437),h=parseInt((ege&&ege.sablon&&ege.sablon.yukseklik)||437);return {group_inline:{x:Math.round(w*.5),y:Math.round(h*.53),size:34,max:Math.round(w*.82),align:'center',valign:'middle',active:0,stroke:0,stroke_color:'',font:'',mode:'inline',line_gap:0.18,amp_ratio:0.72},group_stacked:{x:Math.round(w*.5),y:Math.round(h*.53),size:34,max:Math.round(w*.72),align:'center',valign:'middle',active:0,stroke:0,stroke_color:'',font:'',mode:'stacked',line_gap:0.18,amp_ratio:0.72},group_smart:{x:Math.round(w*.5),y:Math.round(h*.53),size:34,max:Math.round(w*.78),align:'center',valign:'middle',active:0,stroke:0,stroke_color:'',font:'',mode:'auto',line_gap:0.18,amp_ratio:0.72}};}
if(typeof _ETK_DEFAULTS==='object') Object.assign(_ETK_DEFAULTS, kyGroupDefaults());
if(typeof EGE_LABELS==='object') Object.assign(EGE_LABELS,{smart:'Çift İsim Grubu - Akıllı',group_inline:'Çift İsim Grubu - Yan Yana',group_stacked:'Çift İsim Grubu - Alt Alta',group_smart:'Çift İsim Grubu - Akıllı'});
window.egeIsSmartField=function(k){return ['smart','smart_couple','akilli','akilli_cift','cift_grup','stack_group','group_inline','group_stacked','group_smart'].includes(String(k||'').toLowerCase());};
window.egeForcedGroupMode=function(k,a){k=String(k||'').toLowerCase();if(k==='group_inline')return 'inline';if(k==='group_stacked')return 'stacked';if(k==='group_smart')return 'auto';return (a&&a.mode)||'auto';};
var oldEnsure=window.egeEnsureDefaults;window.egeEnsureDefaults=function(){if(oldEnsure)oldEnsure();var defs=kyGroupDefaults();Object.keys(defs).forEach(function(k){ege.ayarlar[k]=Object.assign({},defs[k],ege.ayarlar[k]||{});ege.ayarlar[k].mode=defs[k].mode;});};
var oldSample=window.egeSample;window.egeSample=function(k){var a=(ege&&ege.ayarlar&&ege.ayarlar[k])||{};if(window.egeIsSmartField(k)){var m=window.egeForcedGroupMode(k,a);if(m==='inline')return 'Fatma & Gürkan';if(m==='stacked')return 'Elif\n&\nMehmet';return 'Fatma & Gürkan\nveya\nElif\n&\nMehmet';}return oldSample?oldSample(k):k;};
var oldBox=window.egeBoxOlustur;window.egeBoxOlustur=function(k){var a=ege&&ege.ayarlar?ege.ayarlar[k]:null;if(!a||!parseInt(a.active||0))return;var ret=oldBox?oldBox(k):undefined;var el=document.querySelector('.etk-textbox[data-key="'+k+'"]');if(el&&window.egeIsSmartField(k)){var spans=el.querySelectorAll('span');if(spans[1])spans[1].classList.add('ege-smart-text');var lab=el.querySelector('.label'),m=window.egeForcedGroupMode(k,a),mt=m==='inline'?'YAN YANA':(m==='stacked'?'ALT ALTA':'AKILLI');if(lab)lab.textContent=(EGE_LABELS[k]||k)+' · '+mt;}return ret;};
var oldProp=window.egeProp;window.egeProp=function(f,v){var k=ege&&ege.selected,a=ege&&ege.ayarlar?ege.ayarlar[k]:null;if(a&&window.egeIsSmartField(k)){if(f==='active'){a.active=parseInt(v)?1:0;if(a.active){['full','isim1','amp','isim2','solo','solo_tarih'].forEach(function(x){if(ege.ayarlar[x])ege.ayarlar[x].active=0;});}return etiketGorselEditorRender();}if(f==='mode'){a.mode=v;return etiketGorselEditorRender();}if(f==='amp_ratio_percent'){a.amp_ratio=Math.max(.4,Math.min(1.2,(parseFloat(v)||72)/100));return etiketGorselEditorRender();}if(f==='line_gap'){a.line_gap=Math.max(0,Math.min(1,parseFloat(v)||0));return etiketGorselEditorRender();}}return oldProp?oldProp(f,v):undefined;};
var oldProps=window.egePropsRender;window.egePropsRender=function(){if(oldProps)oldProps();var k=ege&&ege.selected,a=ege&&ege.ayarlar?ege.ayarlar[k]:null;if(!a||!window.egeIsSmartField(k))return;var box=document.getElementById('ege-props');if(!box)return;box.querySelectorAll('[data-ky-group-props="1"]').forEach(function(n){n.remove();});var m=window.egeForcedGroupMode(k,a),fixed=(k==='group_inline'||k==='group_stacked'||k==='group_smart');var wrap=document.createElement('div');wrap.dataset.kyGroupProps='1';wrap.innerHTML='<div class="etk-prop-row"><div class="etk-prop"><label>Grup Modu</label>'+(fixed?'<input type="text" disabled value="'+(m==='inline'?'Yan yana':(m==='stacked'?'Alt alta':'Akıllı'))+'">':'<select onchange="egeProp(\'mode\',this.value)"><option value="auto" '+(m==='auto'?'selected':'')+'>Akıllı</option><option value="inline" '+(m==='inline'?'selected':'')+'>Yan yana</option><option value="stacked" '+(m==='stacked'?'selected':'')+'>Alt alta</option></select>')+'</div><div class="etk-prop"><label>& Boy Oranı %</label><input type="number" min="40" max="120" step="1" value="'+Math.round((parseFloat(a.amp_ratio||0.72))*100)+'" oninput="egeProp(\'amp_ratio_percent\',this.value)"></div></div><div class="etk-prop"><label>Satır Aralığı</label><input type="number" min="0" max="1" step="0.05" value="'+parseFloat(a.line_gap||0.18)+'" oninput="egeProp(\'line_gap\',this.value)"></div><div class="etk-mini-note">Pasif alanlar tasarım yüzeyinde görünmez. Eski İsim 1 / & / İsim 2 alanlarını kapalı bırakıp bu grup alanlarından birini kullan.</div>';box.insertBefore(wrap,box.children[2]||null);};
}catch(e){console.warn('Stable group mode patch yüklenemedi',e);}})();
</script>





<!-- KY HOME: WhatsApp Aktar Güvenli İsim Standardizasyonu - NO AUTO MUTATION -->
<script>
(function(){
  'use strict';

  function kyTRLower(str){
    return String(str||'').replace(/İ/g,'i').replace(/I/g,'ı').toLocaleLowerCase('tr-TR');
  }
  function kyWordTitle(word){
    word = kyTRLower(String(word||'').trim());
    if(!word) return '';
    return word.split(/([\s\-]+)/).map(function(part){
      if(!part.trim() || /^[\s\-]+$/.test(part)) return part;
      return part.charAt(0).toLocaleUpperCase('tr-TR') + part.slice(1);
    }).join('');
  }
  function kyNameTitle(name){
    return String(name||'')
      .replace(/[“”]/g,'')
      .replace(/\s+/g,' ')
      .trim()
      .split(' ')
      .map(kyWordTitle)
      .filter(Boolean)
      .join(' ');
  }
  function kyExtractDate(raw){
    var m = String(raw||'').match(/\b\d{1,2}[.\/-]\d{1,2}[.\/-]\d{2,4}\b/);
    return m ? m[0].replace(/[\/-]/g,'.') : '';
  }

  function kyRemoveDatesFromText(raw){
    return String(raw||'')
      .replace(/\b\d{1,2}[.\/-]\d{1,2}[.\/-]\d{2,4}\b/g, ' ')
      .replace(/\s+/g,' ')
      .trim();
  }
  function kyIsDateOnly(line){
    line = String(line||'').trim();
    return /^\d{1,2}[.\/-]\d{1,2}[.\/-]\d{2,4}$/.test(line);
  }
  function kyLooksLikeName(line){
    line = String(line||'').trim();
    if(!line || kyIsDateOnly(line)) return false;
    if(/\d{5,}/.test(line)) return false;
    if(/mah|cad|sok|no\b|kat\b|daire|adres|apart|apt|sokak|caddesi|mahallesi|göktürk|eyup|istanbul|turkiye/i.test(line)) return false;
    return /[a-zA-ZÇĞİÖŞÜçğıöşü]/.test(line);
  }
  function kyStdCouple(raw){
    raw = String(raw||'');
    var lines = raw.split(/\n+/).map(function(x){return x.trim();}).filter(Boolean);
    var candidates = lines.filter(function(l){ return kyLooksLikeName(l); });
    var line = candidates.find(function(l){ return /[&+]/.test(l) || /\sve\s/i.test(l); }) || candidates[0] || '';
    if(!line) return '';
    line = kyRemoveDatesFromText(line);
    if(!line) return '';
    line = line
      .replace(/\bve\b/ig,' & ')
      .replace(/\+/g,' & ')
      .replace(/\s*&\s*/g,' & ')
      .replace(/\s+/g,' ')
      .trim();
    var parts = line.split(/\s*&\s*/).map(function(x){return x.trim();}).filter(Boolean);
    if(parts.length >= 2){
      var first = kyNameTitle(parts.shift());
      var second = kyNameTitle(parts.join(' '));
      return [first, second].filter(Boolean).join(' & ');
    }
    return kyNameTitle(line);
  }

  window.ikiCiftParse = function(text){
    text = String(text||'').trim();
    return {
      raw: text,
      cift: kyStdCouple(text),
      tarih: kyExtractDate(text)
    };
  };

  // Kaynak WhatsApp kutusunu otomatik değiştirmez. Sadece önizleme ve forma aktarma yapar.
  window.ikiWaAyir = function(){
    var c = window.ikiCiftParse(document.getElementById('iki-wa-cift')?.value || '');
    var t = window.ikiTeslimatParse ? window.ikiTeslimatParse(document.getElementById('iki-wa-teslimat')?.value || '') : {alici:'',telefon:'',adres:'',raw:''};
    var pv = document.getElementById('iki-wa-preview');
    if(pv){
      pv.innerHTML = '👥 Çift: <b>'+(c.cift || '-')+'</b><br>'+
        '📅 Tarih: <b>'+(c.tarih || '-')+'</b><br>'+
        '👤 Alıcı: <b>'+(t.alici || '-')+'</b><br>'+
        '📞 Telefon: <b>'+(t.telefon || '⚠️ yok')+'</b><br>'+
        '📍 Adres: <b>'+(t.adres || '⚠️ yok')+'</b>';
    }
    return Object.assign({}, c, t, {raw:(c.raw||'')+'\n--- TESLİMAT ---\n'+(t.raw||'')});
  };

  window.ikiWaFormaAktar = function(){
    var d = window.ikiWaAyir();
    var ciftStd = kyRemoveDatesFromText(d.cift || '');
    var tarihStd = String(d.tarih || '').replace(/[\/-]/g,'.').trim();
    var detayStd = [ciftStd, tarihStd].filter(Boolean).join(' ');

    var detayEl = document.getElementById('sm-detay');
    if(detayEl){
      detayEl.value = detayStd;
      detayEl.dispatchEvent(new Event('input', {bubbles:true}));
      detayEl.dispatchEvent(new Event('change', {bubbles:true}));
    }

    var aliciStd = window.kyAdTitleCase ? window.kyAdTitleCase(d.alici||'') : kyNameTitle(d.alici||'');
    var el;
    if(aliciStd && (el=document.getElementById('sm-alici'))) el.value = aliciStd;
    if(d.telefon && (el=document.getElementById('sm-telefon'))) el.value = d.telefon;
    if(d.adres && (el=document.getElementById('sm-adres'))) el.value = d.adres;
    var musteri = document.getElementById('sm-musteri');
    if(aliciStd && musteri && !musteri.value.trim()) musteri.value = aliciStd;
    var uyari = document.getElementById('sm-uyari');
    if(!d.telefon && uyari) uyari.value = '⚠️ Teslimat bilgisinde telefon bulunamadı';

    if(window.bil) window.bil('Bilgiler forma aktarıldı ✓');
    return d;
  };

  document.addEventListener('input', function(e){
    if(e.target && (e.target.id === 'iki-wa-cift' || e.target.id === 'iki-wa-teslimat')){
      clearTimeout(window.__kyWaPreviewT);
      window.__kyWaPreviewT = setTimeout(function(){ if(window.ikiWaAyir) window.ikiWaAyir(); }, 120);
    }
  }, true);

  window.kyStdCoupleNameFinal = kyStdCouple;
})();
</script>


<script>
/* === KY HOME WA DATE DUPLICATE HARD FIX 2026-05-02 === */
(function(){
  function titleTr(str){
    return String(str||'').toLocaleLowerCase('tr-TR').replace(/(^|[\s\-'])\S/g,function(ch){return ch.toLocaleUpperCase('tr-TR')}).replace(/\s+/g,' ').trim();
  }
  var DATE_RE = /\b\d{1,2}[.\/-]\d{1,2}[.\/-]\d{2,4}\b/g;
  function firstDate(text){
    var m=String(text||'').match(DATE_RE);
    return m&&m.length ? m[0].replace(/[\/-]/g,'.') : '';
  }
  function removeDates(text){
    return String(text||'').replace(DATE_RE,' ').replace(/\s+/g,' ').replace(/^[,\-–]+|[,\-–]+$/g,'').trim();
  }
  function coupleOnly(text){
    var lines=String(text||'').split(/\n+/).map(function(x){return x.trim();}).filter(Boolean);
    var candidate='';
    for(var i=0;i<lines.length;i++){
      var clean=removeDates(lines[i]);
      if(!clean) continue;
      if(/[&+]/.test(clean) || /\sve\s/i.test(clean)){candidate=clean;break;}
    }
    if(!candidate){
      for(var j=0;j<lines.length;j++){
        var c=removeDates(lines[j]);
        if(c && !/^\d+$/.test(c)){candidate=c;break;}
      }
    }
    candidate=String(candidate||'').replace(/\bve\b/ig,' & ').replace(/\+/g,' & ').replace(/\s*&\s*/g,' & ').replace(/\s+/g,' ').trim();
    if(!candidate) return '';
    var parts=candidate.split(/\s*&\s*/).map(function(x){return x.trim();}).filter(Boolean);
    if(parts.length>=2){
      return titleTr(parts.shift())+' & '+titleTr(parts.join(' '));
    }
    return titleTr(candidate);
  }
  window.ikiCiftParse=function(text){
    text=String(text||'').trim();
    return {raw:text,cift:coupleOnly(text),tarih:firstDate(text)};
  };
  window.ikiWaAyir=function(){
    var c=window.ikiCiftParse(document.getElementById('iki-wa-cift')?.value||'');
    var t=window.ikiTeslimatParse?window.ikiTeslimatParse(document.getElementById('iki-wa-teslimat')?.value||''):{alici:'',telefon:'',adres:'',raw:''};
    var pv=document.getElementById('iki-wa-preview');
    if(pv){
      pv.innerHTML='👥 Çift: <b>'+(c.cift||'-')+'</b><br>📅 Tarih: <b>'+(c.tarih||'-')+'</b><br>👤 Alıcı: <b>'+(t.alici||'-')+'</b><br>📞 Telefon: <b>'+(t.telefon||'⚠️ yok')+'</b><br>📍 Adres: <b>'+(t.adres||'⚠️ yok')+'</b>';
    }
    return Object.assign({},c,t,{raw:(c.raw||'')+'\n--- TESLİMAT ---\n'+(t.raw||'')});
  };
  window.ikiWaFormaAktar=function(){
    var d=window.ikiWaAyir();
    var cift=coupleOnly(d.cift||document.getElementById('iki-wa-cift')?.value||'');
    var tarih=firstDate(d.tarih||document.getElementById('iki-wa-cift')?.value||'');
    var detay=[cift,tarih].filter(Boolean).join(' ');
    var detayEl=document.getElementById('sm-detay');
    if(detayEl){detayEl.value=detay;detayEl.dispatchEvent(new Event('input',{bubbles:true}));detayEl.dispatchEvent(new Event('change',{bubbles:true}));}
    var alici=(window.kyAdTitleCase?window.kyAdTitleCase(d.alici||''):titleTr(d.alici||''));
    var el;
    if(alici && (el=document.getElementById('sm-alici'))) el.value=alici;
    if(d.telefon && (el=document.getElementById('sm-telefon'))) el.value=d.telefon;
    if(d.adres && (el=document.getElementById('sm-adres'))) el.value=d.adres;
    var musteri=document.getElementById('sm-musteri');
    if(alici && musteri && !musteri.value.trim()) musteri.value=alici;
    if(window.bil) window.bil('Bilgiler forma aktarıldı ✓');
    return d;
  };
})();
</script>

</body>
</html>
