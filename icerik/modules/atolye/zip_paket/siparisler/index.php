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
.notif-banner.ak{max-height:56px;padding:10px 20px}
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
.c-urun{font-family:'IBM Plex Mono',monospace;font-size:13px;color:var(--t2)}
.onc-b{font-family:'IBM Plex Mono',monospace;font-size:11px;font-weight:700;padding:4px 10px;border-radius:20px}
.uyari-indc{font-size:18px;cursor:help;margin-left:2px}
.asmini{display:flex;gap:6px;align-items:flex-start;flex-wrap:wrap;padding:8px 0}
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
.siparis-main{flex:1;min-height:0;display:grid;grid-template-columns:minmax(0,1fr) 315px 315px;gap:10px;padding:0 10px 10px;background:var(--bg);overflow:hidden}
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
@media(max-width:1500px){.siparis-main{grid-template-columns:minmax(0,1fr) 300px 300px}}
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

</style>
</head>
<body>
<div class="hdr">
  <div class="hdr-logo">⟡ <b>YÖNETİCİ PANELİ</b></div>
  <div class="stats">
    <div class="stat"><div class="stat-n" id="st-toplam">—</div><div class="stat-l">Toplam</div></div>
    <div class="stat"><div class="stat-n" id="st-acil" style="color:var(--red)">—</div><div class="stat-l">Acil</div></div>
    <div class="stat"><div class="stat-n" id="st-geciken" style="color:var(--red)">—</div><div class="stat-l">Geciken</div></div>
    <div class="stat"><div class="stat-n" id="st-uyarili" style="color:var(--yel)">—</div><div class="stat-l">Uyarılı</div></div>
    <div class="stat"><div class="stat-n" id="st-hazir" style="color:var(--grn)">—</div><div class="stat-l">Hazır</div></div>
  </div>
  <div class="hdr-btns">
    <a href="odemeler.php" class="btn" style="color:var(--grn);border-color:var(--grnb)">💰 Ödemeler</a>
    <a href="duyurular_yonet.php" class="btn" style="color:var(--acc);border-color:var(--acc2)">📢 Duyurular</a>
    <a href="monitor.php" target="_blank" class="btn">📺 Monitör</a>
    <a href="personel.php" target="_blank" class="btn">👷 Personel</a>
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

<div class="tabs">
  <button class="tab ak" data-tab="siparisler" onclick="setTab('siparisler',this)">Siparişler</button>
  <button class="tab" data-tab="arsiv" onclick="setTab('arsiv',this)">Gönderilenler</button>
  <button class="tab" data-tab="rapor" onclick="setTab('rapor',this)">Raporlar</button>
  <button class="tab" data-tab="sablonlar" onclick="setTab('sablonlar',this)">Ürün Şablonları</button>
  <button class="tab" data-tab="durumlar" onclick="setTab('durumlar',this)">Durumlar</button>
  <button class="tab" data-tab="kullanicilar" onclick="setTab('kullanicilar',this)">Kullanıcılar</button>
  <button class="tab" data-tab="gecmis" onclick="setTab('gecmis',this)">Değişiklik Geçmişi</button>
  <button class="tab" data-tab="malzeme" onclick="setTab('malzeme',this)">Malzeme Eksikleri</button>
  <button class="tab" data-tab="emanet" onclick="setTab('emanet',this)">Emanet</button>
  <button class="tab" data-tab="uretim" onclick="setTab('uretim',this)" id="tab-uretim" style="color:var(--grn);border-left:1px solid var(--b1)">✂️ Üretim</button>
</div>

<div class="sekme ak" id="sek-siparisler">
  <div class="tb">
    <button class="btn prime" onclick="sipModalAc()">+ Yeni Sipariş</button>
    <button class="btn" onclick="filtreToggle()">⚙ Filtreler</button>
    <div style="display:flex;gap:5px;flex-wrap:wrap;margin-left:auto" id="aktif-flt"></div>
  </div>
  <div class="filtre-panel" id="filtre-panel" style="display:none">
    <div class="fp-grup"><div class="fp-l">Öncelik</div><select class="fp-i" id="fp-oncelik" onchange="filtreden()"><option value="">Tümü</option><option value="normal">Normal</option><option value="oncelikli">Öncelikli</option><option value="acil">Acil</option><option value="cok_acil">Çok Acil</option></select></div>
    <div class="fp-grup"><div class="fp-l">Ürün Tipi</div><select class="fp-i" id="fp-urun" onchange="filtreden()"><option value="">Tümü</option></select></div>
    <div class="fp-grup"><div class="fp-l">Durum</div><select class="fp-i" id="fp-durum" onchange="filtreden()"><option value="">Tümü (Aktif)</option></select></div>
    <div class="fp-grup"><div class="fp-l">Personel</div><select class="fp-i" id="fp-personel" onchange="filtreden()"><option value="">Tümü</option></select></div>
    <div class="fp-grup"><div class="fp-l">Aşama</div><select class="fp-i" id="fp-asama" onchange="filtreden()"><option value="">Tümü</option></select></div>
    <div class="fp-grup"><div class="fp-l">Aşama Durumu</div><select class="fp-i" id="fp-asama-dur" onchange="filtreden()"><option value="">—</option><option value="tamamlandi">Tamamlandı</option><option value="bekliyor">Bekliyor</option></select></div>
    <div class="fp-grup"><div class="fp-l">Tarih Başlangıç</div><input type="date" class="fp-i" id="fp-tb" onchange="filtreden()"></div>
    <div class="fp-grup"><div class="fp-l">Tarih Bitiş</div><input type="date" class="fp-i" id="fp-tbt" onchange="filtreden()"></div>
    <div class="fp-grup" style="justify-content:flex-end;gap:6px">
      <label style="display:flex;gap:5px;align-items:center;font-size:11px;color:var(--t2);cursor:pointer"><input type="checkbox" id="fp-uyari" onchange="filtreden()"> Uyarılı</label>
      <label style="display:flex;gap:5px;align-items:center;font-size:11px;color:var(--t2);cursor:pointer"><input type="checkbox" id="fp-benim" onchange="filtreden()"> Benimkiler</label>
    </div>
    <button class="fp-btn" onclick="filtreTemizle()">Temizle</button>
  </div>
  <div class="siparis-main">
    <div class="tbl-wrap">
      <table>
        <thead><tr><th style="width:90px">Sipariş</th><th style="width:330px">Müşteri / Detay</th><th style="width:80px">Ürün</th><th style="width:95px">Öncelik</th><th style="width:120px">Durum</th><th style="width:260px">Aşamalar</th><th style="width:390px">Notlar</th><th style="width:110px">Atanan</th><th style="width:78px">İşlem</th></tr></thead>
        <tbody id="tbody"><tr><td colspan="9" class="yukluyor">yükleniyor...</td></tr></tbody>
      </table>
    </div>

    <aside class="admin-todo-panel">
      <div class="admin-todo-head">
        <div>
          <div class="admin-todo-title">📝 Yapılacaklar</div>
          <div class="admin-todo-sub">Sadece admin ekranında görünür</div>
        </div>
        <button class="btn" style="padding:6px 8px;font-size:10px" onclick="todoYukle()">Yenile</button>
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
        <button class="btn" style="padding:6px 8px;font-size:10px" onclick="yaklasanOdemeYukle()">Yenile</button>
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
<div class="sekme" id="sek-sablonlar"><div class="tb"><button class="btn prime" onclick="sablonModalAc()">+ Yeni Ürün Tipi</button></div><div class="panel" id="sablon-panel"></div></div>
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
      <div class="fg"><label class="fl">Ürün Tipi</label><select class="fsel" id="sm-urun" onchange="smUrunDegis()"></select></div>
      <div class="fg"><label class="fl">Öncelik</label><select class="fsel" id="sm-oncelik"><option value="normal">Normal</option><option value="oncelikli">Öncelikli</option><option value="acil">Acil</option><option value="cok_acil">Çok Acil</option></select></div>
      <div class="fg"><label class="fl">Durum</label><select class="fsel" id="sm-durum"></select></div>
      <div class="fg"><label class="fl">Atanan Personel</label><select class="fsel" id="sm-atanan"><option value="">Atanmadı</option></select></div>
      <div class="fg full"><label class="fl">Detaylar (Çift İsimleri, Tarih)</label><input class="fi" id="sm-detay" placeholder="Örn: Ayşe + Mehmet, 20 Haziran"></div>
      <div class="fg full"><label class="fl">⚠️ Uyarı Notu (Özel İstek / Değişiklik)</label><textarea class="fi uyari-fi" id="sm-uyari" placeholder="Müşteri değişikliği, özel ölçü, farklı yazı vb..." rows="2"></textarea></div>
      <div class="fg full"><label class="fl">📋 Sipariş Notları</label><textarea class="fi" id="sm-notlar" autocomplete="off" data-form-type="other" placeholder="Örn:&#10;- Cam kutu gold olacak&#10;- Etiket kodu: 23&#10;- Tarih eklenmeyecek" rows="4"></textarea></div>
    </div>
    <div id="sm-asamalar-wrap" style="margin-top:12px"><div class="fl" style="margin-bottom:6px">Aşamalar (ürün tipine göre gelir, istersen değiştir)</div><div id="sm-asamalar-list"></div></div>
    <div class="modal-btns"><button class="btn-iptl" onclick="sipModalKapat()">İptal</button><button class="btn-kaydet" onclick="sipKaydet()">Kaydet</button></div>
  </div>
</div>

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

<script src="inc/ortak.js.php"></script>
<script>

function bitmekUzereBilgi(o, steps){
  let realSteps = Array.isArray(steps) ? steps : [];

  if(!realSteps.length && typeof sablonlar !== 'undefined'){
    const sablon = sablonlar.find(s => s.urun_tipi === o.urun_tipi);
    realSteps = sablon && Array.isArray(sablon.asamalar) ? sablon.asamalar : [];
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
let aktifFiltre={},gBkl=null,dBkl=null,misT={},sonBildirimTarih=new Date(Date.now()-60000).toISOString().slice(0,19).replace('T',' ');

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
function getDurum(id){return durumlar.find(d=>d.id==id)||null}

async function kulYukle(){const d=await apiFetch('GET','api/kullanicilar.php');if(Array.isArray(d)){kullanicilar=d;const fpP=document.getElementById('fp-personel');const smA=document.getElementById('sm-atanan');if(fpP)fpP.innerHTML='<option value="">Tümü</option>'+kullanicilar.filter(u=>u.aktif).map(u=>`<option value="${u.id}">${u.ad_soyad||u.kullanici_adi}</option>`).join('');if(smA)smA.innerHTML='<option value="">Atanmadı</option>'+kullanicilar.filter(u=>u.aktif).map(u=>`<option value="${u.id}">${u.ad_soyad||u.kullanici_adi}</option>`).join('');renderKullanicilar();}}
async function init(){durumlar=await getDurumlar();sablonlar=await getSablonlar();const fpU=document.getElementById('fp-urun');if(fpU){fpU.innerHTML='<option value="">Tümü</option>'+sablonlar.map(s=>`<option value="${s.urun_tipi}">${s.urun_tipi}</option>`).join('')}const fpD=document.getElementById('fp-durum');if(fpD){fpD.innerHTML='<option value="">Tümü (Aktif)</option><option value="arsiv">Arşiv</option>'+durumlar.map(d=>`<option value="${d.id}">${d.ikon} ${d.ad}</option>`).join('')}const fpA=document.getElementById('fp-asama');if(fpA){const uniq=[];sablonlar.forEach(s=>(s.asamalar||[]).forEach(a=>{if(!uniq.find(x=>x.id===a.id))uniq.push(a)}));fpA.innerHTML='<option value="">Tümü</option>'+uniq.map(a=>`<option value="${a.id}">${a.icon} ${a.label}</option>`).join('')}await yukle();todoYukle();yaklasanOdemeYukle();bildirimKontrol();}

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
function siparisGecikenMi(o){ return siparisYasGun(o) >= 2 && !siparisHazirMi(o); }
function siparisGecikmeSirala(arr){
  return [...arr].sort((a,b)=>{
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
  return `<div class=\"geciken-badge\">⏰ ${gun} gün gecikti</div>`;
}

async function bildirimKontrol(){try{const d=await apiFetch('GET','api/bildirimler.php?son='+encodeURIComponent(sonBildirimTarih));if(Array.isArray(d)&&d.length>0){const son=d[0],banner=document.getElementById('notif-banner');document.getElementById('ndot').className='ndot '+son.tip;document.getElementById('ntxt').textContent=son.mesaj;const t=new Date(son.tarih);document.getElementById('nzaman').textContent=t.toLocaleTimeString('tr-TR',{hour:'2-digit',minute:'2-digit'});banner.classList.add('ak');clearTimeout(banner._t);banner._t=setTimeout(()=>banner.classList.remove('ak'),6000);sonBildirimTarih=d[0].tarih;if(aktifSekme==='siparisler')yukle();}}catch(e){}setTimeout(bildirimKontrol,3000)}
async function yukle(){let url='api/siparisler.php?filtre=aktif';const f=aktifFiltre;if(f.durum_id==='arsiv')url='api/siparisler.php?filtre=arsiv';else if(f.durum_id)url='api/siparisler.php?filtre='+f.durum_id;if(f.oncelik)url+='&oncelik='+f.oncelik;if(f.urun_tipi)url+='&urun_tipi='+f.urun_tipi;if(f.atanan)url+='&atanan='+f.atanan;if(f.uyari)url+='&uyari=1';if(f.benimkiler)url+='&benimkiler=1';if(f.asama_id)url+='&asama_id='+f.asama_id+'&asama_durum='+(f.asama_durum||'tamamlandi');if(f.tarih_bas)url+='&tarih_bas='+f.tarih_bas;if(f.tarih_bit)url+='&tarih_bit='+f.tarih_bit;const d=await apiFetch('GET',url);if(Array.isArray(d)){siparisler=siparisGecikmeSirala(d);renderTbl();updateStats();}}
function updateStats(){document.getElementById('st-toplam').textContent=siparisler.length;document.getElementById('st-acil').textContent=siparisler.filter(o=>o.oncelik==='acil'||o.oncelik==='cok_acil').length;const ge=document.getElementById('st-geciken');if(ge)ge.textContent=siparisler.filter(siparisGecikenMi).length;document.getElementById('st-uyarili').textContent=siparisler.filter(o=>o.uyari_notu&&o.uyari_notu.trim()).length;document.getElementById('st-hazir').textContent=siparisler.filter(o=>{const d=getDurum(o.durum_id);return d&&d.id==3}).length}
async function durumDegisIste(sipId,durumId){const d=getDurum(durumId);if(d&&d.listeden_dus){dBkl={sipId,durumId};document.getElementById('dconf-modal').style.display='flex';return}const s=siparisler.find(x=>x.id==sipId);if(s){s.durum_id=durumId;renderTbl()}await apiFetch('PUT','api/siparisler.php',{id:sipId,durum_id:parseInt(durumId)})}
function dconfIptal(){document.getElementById('dconf-modal').style.display='none';dBkl=null;yukle()}
async function dconfOnayla(){if(!dBkl)return;document.getElementById('dconf-modal').style.display='none';await apiFetch('PUT','api/siparisler.php',{id:dBkl.sipId,durum_id:parseInt(dBkl.durumId)});dBkl=null;yukle()}
async function adimToggle(sipId,stepId){const sip=siparisler.find(x=>x.id==sipId);const simdiki=!!(sip&&sip.adimlar&&sip.adimlar[stepId]);const yeni=!simdiki;const r=await apiFetch('PUT','api/siparisler.php',{id:sipId,adimlar:{[stepId]:yeni}});if(r.hata){bil(r.hata,'hata');return;}if(sip){if(!sip.adimlar)sip.adimlar={};sip.adimlar[stepId]=yeni;if(!sip.adim_kullanici)sip.adim_kullanici={};sip.adim_kullanici[stepId]=yeni?SESS.kadi:null}renderTbl();setTimeout(yukle,150)}
async function oncelikDegis(id,onc){const s=siparisler.find(x=>x.id==id);if(s)s.oncelik=onc;await apiFetch('PUT','api/siparisler.php',{id,oncelik:onc});yukle()}
async function atanDegis(id,uid){await apiFetch('PUT','api/siparisler.php',{id,atanan_kullanici_id:uid?parseInt(uid):null})}
function notDegis(id,val){clearTimeout(misT[id]);misT[id]=setTimeout(()=>apiFetch('PUT','api/siparisler.php',{id,notlar:val}),900);const ta=document.querySelector('.not-ta[data-id="'+id+'"]');if(ta)ta.classList.toggle('dolu',!!(val&&val.trim()))}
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

function renderTbl(){const tbody=document.getElementById('tbody');if(!tbody)return;if(!siparisler.length){tbody.innerHTML='<tr><td colspan="9" class="yukluyor">sipariş bulunamadı</td></tr>';return;}tbody.innerHTML=siparisler.map(o=>{const sablon=getSablon(o.urun_tipi),steps=sablon?sablon.asamalar:[],ad=o.adimlar||{},ak=o.adim_kullanici||{},durum=getDurum(o.durum_id),hasUyari=o.uyari_notu&&o.uyari_notu.trim(),hasNot=o.notlar&&o.notlar.trim(),det=parseDetay(o.detaylar||''),onc=ONCELIK_DATA[o.oncelik]||ONCELIK_DATA.normal,geciken=siparisGecikenMi(o),rCls=(geciken?'r-geciken ':'')+'r-'+o.oncelik;const stHtml=steps.map(st=>{const done=!!ad[st.id],kim=done&&ak[st.id]?ak[st.id]:'';return `<div class="as-grp"><div class="asc ${done?'bitti':''}" onclick="adimToggle(${o.id},'${st.id}')" title="${st.label}${kim?' ('+kim+')':''}"><span class="asicon">${st.icon}</span></div><div class="as-kim">${kim||'&nbsp;'}</div></div>`}).join('');const durHtml=durum?`<select class="ssel" style="font-size:10px;padding:4px 6px" onchange="durumDegisIste(${o.id},this.value)">${durumlar.map(d=>`<option value="${d.id}" ${o.durum_id==d.id?'selected':''}>${d.ikon} ${d.ad}</option>`).join('')}</select>`:'';const gBtn=durum&&durum.id==3?`<button class="gnd-btn" onclick="gIste(${o.id},'${o.siparis_no}','${(o.musteri_adi||'').replace(/'/g,"\\'")}')">📦</button>`:'';const notVal=(o.notlar||'').replace(/</g,'&lt;').replace(/>/g,'&gt;');const atananOpts=`<option value="">—</option>${kullanicilar.filter(u=>u.aktif).map(u=>`<option value="${u.id}" ${o.atanan_kullanici_id==u.id?'selected':''}>${u.ad_soyad||u.kullanici_adi}</option>`).join('')}`;const uyariSafe=(o.uyari_notu||'').replace(/</g,'&lt;').replace(/>/g,'&gt;');const detayKutusu=(det.tarih||det.diger)?`<div style="background:var(--s2);border:1px solid var(--b1);border-radius:8px;padding:8px 10px;font-size:12px;color:var(--t2);line-height:1.5;white-space:pre-line;flex:1;min-width:160px">${det.tarih?`Tarih: ${det.tarih}${det.diger?'\n':''}`:''}${(det.diger||'').replace(/</g,'&lt;').replace(/>/g,'&gt;')}</div>`:'';return `<tr class="${rCls}"><td style="padding:10px 12px;width:90px"><div class="c-no">${o.siparis_no}</div>${hasUyari?`<div style="margin-top:4px"><span class="uyari-indc" title="${uyariSafe.replace(/"/g,'&quot;')}">⚠️</span></div>`:''}</td><td style="padding:10px 12px;width:330px">${det.ciftIsim?`<div class="c-isim-buyuk">${det.ciftIsim}</div>`:''}${det.tarih?`<div class="c-tarih">📅 ${det.tarih}</div>`:''}</td><td style="width:80px"><span class="c-urun">${o.urun_tipi}</span></td><td style="width:95px"><span class="onc-b" style="background:${onc.bg};color:${onc.renk}">${onc.label}</span><br><select class="ssel" style="margin-top:5px;font-size:10px;width:78px" onchange="oncelikDegis(${o.id},this.value)">${Object.entries(ONCELIK_DATA).map(([k,v])=>`<option value="${k}" ${o.oncelik===k?'selected':''}>${v.label}</option>`).join('')}</select></td><td style="width:120px">${durHtml}<div style="margin-top:4px">${gBtn}</div></td><td style="width:260px">${gecikenBadge(o)}${bitmekUzereBadge(o, steps)}
              <div class="asmini">${stHtml}</div></td><td style="width:390px;padding:10px 12px;vertical-align:top"><div style="display:flex;gap:8px;align-items:flex-start;flex-wrap:wrap">${hasUyari?`<div style="background:var(--yeld);border:1px solid var(--yelb);color:var(--yel);padding:8px 10px;border-radius:8px;font-size:12px;font-weight:700;line-height:1.5;white-space:pre-line;flex:1;min-width:160px">⚠️ ${uyariSafe}</div>`:''}${detayKutusu}</div><div style="margin-top:8px"><textarea class="not-ta ${hasNot?'dolu':''}" data-id="${o.id}" autocomplete="off" data-form-type="other" placeholder="Not ekle..." oninput="notDegis(${o.id},this.value)" rows="3">${notVal}</textarea></div></td><td style="width:110px"><select class="ssel" style="width:100%" onchange="atanDegis(${o.id},this.value)">${atananOpts}</select></td><td style="display:flex;align-items:center;gap:4px;padding:8px 12px;flex-wrap:wrap;width:78px"><button class="duz-btn" onclick="uretimAc(${o.id})" title="Üretim Paneli" style="background:var(--grnd);border-color:var(--grnb);color:var(--grn)">✂️</button><button class="duz-btn" onclick="sipDuzenle(${o.id})" title="Düzenle">✏️</button><button class="del-btn" onclick="sipSil(${o.id})" title="Sil">×</button></td></tr>`}).join('')}
async function sipModalAc(){document.getElementById('sip-modal-bas').textContent='Yeni Sipariş';document.getElementById('sm-id').value='';['sm-no','sm-musteri','sm-detay','sm-uyari','sm-notlar'].forEach(id=>document.getElementById(id).value='');document.getElementById('sm-oncelik').value='normal';document.getElementById('sm-no').disabled=false;document.getElementById('sm-urun').innerHTML=sablonlar.map(s=>`<option value="${s.urun_tipi}">${s.urun_tipi}</option>`).join('');document.getElementById('sm-durum').innerHTML=durumlar.map(d=>`<option value="${d.id}">${d.ikon} ${d.ad}</option>`).join('');document.getElementById('sm-atanan').innerHTML='<option value="">Atanmadı</option>'+kullanicilar.filter(u=>u.aktif).map(u=>`<option value="${u.id}">${u.ad_soyad||u.kullanici_adi} (${u.rol})</option>`).join('');smUrunDegis();document.getElementById('sip-modal').style.display='flex'}
function smUrunDegis(){const ut=document.getElementById('sm-urun').value,sablon=getSablon(ut),steps=sablon?sablon.asamalar:[];document.getElementById('sm-asamalar-list').innerHTML=steps.map(st=>`<label style="display:flex;gap:6px;align-items:center;font-size:12px;padding:3px 0;cursor:pointer;color:var(--t1)"><input type="checkbox" class="sm-cb" data-id="${st.id}" data-icon="${st.icon}" data-label="${st.label}" checked><span>${st.icon} ${st.label}</span></label>`).join('')}
async function sipDuzenle(id){const o=siparisler.find(x=>x.id==id);if(!o)return;await sipModalAc();document.getElementById('sip-modal-bas').textContent='Siparişi Düzenle';document.getElementById('sm-id').value=id;document.getElementById('sm-no').value=o.siparis_no;document.getElementById('sm-no').disabled=true;document.getElementById('sm-musteri').value=o.musteri_adi||'';document.getElementById('sm-urun').value=o.urun_tipi;smUrunDegis();document.getElementById('sm-oncelik').value=o.oncelik;document.getElementById('sm-durum').value=o.durum_id||'';document.getElementById('sm-atanan').value=o.atanan_kullanici_id||'';document.getElementById('sm-detay').value=o.detaylar||'';document.getElementById('sm-uyari').value=o.uyari_notu||'';document.getElementById('sm-notlar').value=o.notlar||'';const mevcutAdimlar=o.adimlar||{};document.querySelectorAll('.sm-cb').forEach(cb=>{cb.checked=Object.prototype.hasOwnProperty.call(mevcutAdimlar,cb.dataset.id)})}
function sipModalKapat(){document.getElementById('sip-modal').style.display='none';document.getElementById('sm-no').disabled=false}
async function sipKaydet(){const id=document.getElementById('sm-id').value,sn=document.getElementById('sm-no').value.trim(),ma=document.getElementById('sm-musteri').value.trim(),ut=document.getElementById('sm-urun').value;if(!sn)return bil('Sipariş No zorunlu','hata');const payload={siparis_no:sn,musteri_adi:ma||sn,urun_tipi:ut,oncelik:document.getElementById('sm-oncelik').value,durum_id:parseInt(document.getElementById('sm-durum').value)||1,atanan_kullanici_id:document.getElementById('sm-atanan').value||null,detaylar:document.getElementById('sm-detay').value,uyari_notu:document.getElementById('sm-uyari').value,notlar:document.getElementById('sm-notlar').value};const seciliAdimlar={};document.querySelectorAll('.sm-cb').forEach(cb=>{if(cb.checked)seciliAdimlar[cb.dataset.id]=false});let r;if(id){payload.id=parseInt(id);payload.adimlar_duzenle=seciliAdimlar;r=await apiFetch('PUT','api/siparisler.php',payload)}else{payload.adimlar=seciliAdimlar;r=await apiFetch('POST','api/siparisler.php',payload)}if(r.hata)return bil(r.hata,'hata');sipModalKapat();yukle();bil(id?'Güncellendi ✓':'Eklendi ✓')}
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
function renderKullanicilar(){const el=document.getElementById('kul-panel');if(!el)return;el.innerHTML=(kullanicilar||[]).map(k=>`<div class="pkart" style="display:flex;align-items:center;justify-content:space-between"><div><div style="font-weight:700;color:var(--t1)">${k.ad_soyad} <span style="font-size:11px;color:var(--t3)">(@${k.kullanici_adi})</span></div><div style="font-size:11px;color:var(--t3)">${k.rol} • ${k.aktif?'Aktif':'Pasif'}</div></div><div style="display:flex;gap:6px;align-items:center"><button class="btn" onclick='kulModalAc(${JSON.stringify(k)})'>✏️ Düzenle</button><button class="btn" onclick="kulAktif(${k.id},${k.aktif?0:1})">${k.aktif?'Pasif Yap':'Aktif Yap'}</button><button class="del-btn" onclick="kulSil(${k.id})">×</button></div></div>`).join('')}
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
          <div class="pkart-bas" style="margin-bottom:6px">${o.siparis_no}</div>
          <div style="font-size:15px;font-weight:800;color:var(--t1)">${o.musteri_adi || ''}</div>
          <div style="font-size:12px;color:var(--t2);margin-top:4px">${o.urun_tipi || ''}</div>
        </div>

        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:8px">
          <div style="font-size:12px;color:var(--t3)">Gönderim: ${o.gonderim_tarihi || ''}</div>
          <button class="btn" onclick="arsivdanGeriAl(${o.id}, '${String(o.siparis_no).replace(/'/g, "\\'")}')">↩ Geri Al</button>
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
async function gecmisYukle(){const bas=document.getElementById('gc-bas').value,bit=document.getElementById('gc-bit').value;let url='api/siparis_gecmis.php';const qs=[];if(bas)qs.push('bas='+encodeURIComponent(bas));if(bit)qs.push('bit='+encodeURIComponent(bit));if(qs.length)url+='?'+qs.join('&');const d=await apiFetch('GET',url);document.getElementById('gecmis-panel').innerHTML=(Array.isArray(d)&&d.length)?d.map(g=>`<div class="pkart"><div class="log-row" style="border:none;padding:0"><div class="log-kim">${g.kullanici||'-'}</div><div class="log-txt">${g.islem||''}</div><div class="log-tarih">${g.tarih||''}</div></div></div>`).join(''):'<div class="pkart">Kayıt bulunamadı</div>'}
function filtreToggle(){const p=document.getElementById('filtre-panel');p.style.display=p.style.display==='none'?'flex':'none'}
function filtreden(){aktifFiltre={oncelik:document.getElementById('fp-oncelik').value,urun_tipi:document.getElementById('fp-urun').value,durum_id:document.getElementById('fp-durum').value,atanan:document.getElementById('fp-personel').value,asama_id:document.getElementById('fp-asama').value,asama_durum:document.getElementById('fp-asama-dur').value,tarih_bas:document.getElementById('fp-tb').value,tarih_bit:document.getElementById('fp-tbt').value,uyari:document.getElementById('fp-uyari').checked?1:'',benimkiler:document.getElementById('fp-benim').checked?1:''};aktifFiltreGoster();yukle()}
function filtreTemizle(){['fp-oncelik','fp-urun','fp-durum','fp-personel','fp-asama','fp-asama-dur','fp-tb','fp-tbt'].forEach(id=>document.getElementById(id).value='');document.getElementById('fp-uyari').checked=false;document.getElementById('fp-benim').checked=false;aktifFiltre={};aktifFiltreGoster();yukle()}
function aktifFiltreGoster(){const box=document.getElementById('aktif-flt'),et=[];if(aktifFiltre.oncelik)et.push(`Öncelik: ${aktifFiltre.oncelik}`);if(aktifFiltre.urun_tipi)et.push(`Ürün: ${aktifFiltre.urun_tipi}`);if(aktifFiltre.durum_id)et.push(`Durum: ${aktifFiltre.durum_id}`);if(aktifFiltre.atanan)et.push(`Atanan: ${aktifFiltre.atanan}`);if(aktifFiltre.uyari)et.push('Uyarılı');if(aktifFiltre.benimkiler)et.push('Benimkiler');box.innerHTML=et.map(x=>`<span style="background:var(--acc2);color:var(--acc);border:1px solid var(--acc);padding:4px 8px;border-radius:20px;font-size:11px;font-family:'IBM Plex Mono',monospace">${x}</span>`).join('')}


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
      <div class="malzeme-meta">${n.ekleyen_kullanici||'-'} · ${n.olusturma_tarihi||''}</div>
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

function setTab(tab,el){aktifSekme=tab;document.querySelectorAll('.tab').forEach(t=>t.classList.remove('ak'));el.classList.add('ak');document.querySelectorAll('.sekme').forEach(s=>s.classList.remove('ak'));document.getElementById('sek-'+tab).classList.add('ak');if(tab==='arsiv')arsivYukle();if(tab==='rapor')raporYukle();if(tab==='sablonlar')renderSablonlar();if(tab==='durumlar')renderDurumlar();if(tab==='kullanicilar')renderKullanicilar();if(tab==='gecmis')gecmisYukle();if(tab==='malzeme')malzemeNotlariYukle();if(tab==='emanet')emanetleriYukleAdmin();if(tab==='uretim'){const frame=document.getElementById('uretim-frame');if(frame&&!frame.dataset.loaded){frame.dataset.loaded='1';frame.src='uretim/';}}}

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
  const url=`uretim/?siparis_no=${sno}&gelin=${gelin}&damat=${damat}&tarih=${tarih}&urun=${urun}&musteri=${musteri}`;
  const frame=document.getElementById('uretim-frame');
  if(frame){ frame.src=url; frame.dataset.loaded='1'; }
  const tabEl=document.getElementById('tab-uretim');
  if(tabEl) setTab('uretim',tabEl);
}
window.addEventListener('load',async()=>{await kulYukle();await init();});
</script>
</body>
</html>
