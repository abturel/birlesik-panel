<?php require_once 'config.php'; girisKontrol(); ?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=1.0">
<title>Personel Paneli — Atölye</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root {
  --bg:#f0f0f4;--s1:#ffffff;--s2:#f7f7fa;--s3:#eeeeF2;
  --b1:#e4e4ea;--b2:#d0d0d8;--b3:#b8b8c4;
  --t1:#1a1a2e;--t2:#4a4a60;--t3:#9090a8;
  --acc:#5c35e8;--acc2:#ede9ff;--accb:#4828cc;
  --red:#d42020;--redd:#fff0f0;--redb:#ffd0d0;--redbb:#b01818;
  --grn:#16923e;--grnd:#f0fff5;--grnb:#b8f0ce;--grnbb:#127832;
  --ora:#c55010;--orad:#fff8f2;--orab:#ffd8b0;--orabb:#a04010;
  --blu:#1860c8;--blud:#f0f6ff;--blub:#b8d8ff;--blubb:#1050a8;
  --yel:#a07000;--yeld:#fffbf0;--yelb:#ffe8a0;--yelbb:#806000;
  --shadow-sm:0 1px 3px rgba(0,0,0,.07),0 1px 2px rgba(0,0,0,.04);
  --shadow-md:0 4px 14px rgba(0,0,0,.08),0 2px 4px rgba(0,0,0,.04);
  --shadow-lg:0 8px 28px rgba(0,0,0,.10),0 2px 8px rgba(0,0,0,.05);
}
*{box-sizing:border-box;margin:0;padding:0}
body{background:var(--bg);color:var(--t1);font-family:'Inter',sans-serif;min-height:100vh}

/* HEADER */
.hdr{background:var(--s1);border-bottom:1px solid var(--b1);padding:10px 16px;
  position:sticky;top:0;z-index:60;display:flex;align-items:center;justify-content:space-between;
  box-shadow:var(--shadow-sm)}
.hdr-logo{font-family:'IBM Plex Mono',monospace;font-size:12px;color:var(--t3);letter-spacing:.06em}
.hdr-logo b{color:var(--acc)}
.user-pill{display:flex;align-items:center;gap:6px}
.user-av{width:30px;height:30px;border-radius:50%;background:var(--acc2);display:flex;align-items:center;
  justify-content:center;font-size:13px;font-weight:700;color:var(--acc)}
.user-name{font-size:13px;font-weight:500;color:var(--t1)}
.btn-xs{font-size:11px;padding:5px 10px;background:transparent;border:1px solid var(--b2);
  color:var(--t2);cursor:pointer;border-radius:6px;text-decoration:none;display:inline-block;
  font-family:'IBM Plex Mono',monospace}
.btn-xs:hover{background:var(--s3)}

/* BİLDİRİM BANNER */
.notif-bar{background:var(--s1);border-bottom:1px solid var(--b1);padding:0;
  max-height:0;overflow:hidden;transition:max-height .3s,padding .3s}
.notif-bar.aktif{max-height:60px;padding:8px 16px}
.notif-item{display:flex;align-items:center;gap:8px;font-size:12px}
.notif-dot{width:8px;height:8px;border-radius:50%;flex-shrink:0}
.notif-dot.yeni{background:var(--grn)}
.notif-dot.durum{background:var(--blu)}
.notif-dot.asama{background:var(--acc)}
.notif-dot.not{background:var(--yel)}
.notif-dot.gonderildi{background:var(--grn)}
.notif-txt{color:var(--t2);flex:1}
.notif-zaman{font-size:10px;color:var(--t3);font-family:'IBM Plex Mono',monospace}

/* FİLTRELER */
.frow{background:var(--s1);border-bottom:1px solid var(--b1);padding:8px 12px;
  display:flex;gap:6px;overflow-x:auto}
.frow::-webkit-scrollbar{display:none}
.fb{font-size:12px;padding:6px 14px;white-space:nowrap;background:var(--bg);
  border:1px solid var(--b2);color:var(--t2);cursor:pointer;border-radius:20px;font-weight:500;
  flex-shrink:0;transition:all .15s}
.fb:hover{background:var(--s3)}
.fb.ak{border-color:var(--acc);color:var(--acc);background:var(--acc2)}

/* LİSTE */
.list{padding:12px;display:flex;flex-direction:column;gap:10px;padding-bottom:40px}

/* SİPARİŞ KARTI */
.kart{background:var(--s1);border-radius:14px;overflow:visible;box-shadow:var(--shadow-sm);
  border:1px solid var(--b1);transition:box-shadow .2s}
.kart:hover{box-shadow:var(--shadow-md)}
.kart.geciken{border-color:#ffb4b4;background:#fff7f7;box-shadow:0 0 0 2px rgba(224,36,36,.08),var(--shadow-sm)}
.kart-serit.geciken{background:#ff1010!important;animation:pulse-bar 1s infinite}
.geciken-badge{display:inline-flex;align-items:center;gap:4px;margin:6px 0 8px;padding:5px 9px;border-radius:999px;background:#fff1f1;border:1px solid #ffb4b4;color:#d42020;font-family:'IBM Plex Mono',monospace;font-size:11px;font-weight:900}

/* Öncelik şeridi (üst) */
.kart-serit{height:5px;width:100%;border-radius:14px 14px 0 0}
.kart-serit.normal{background:var(--b1)}
.kart-serit.oncelikli{background:var(--blu)}
.kart-serit.acil{background:var(--red)}
.kart-serit.cok_acil{background:#ff1010;animation:pulse-bar 1s infinite}
@keyframes pulse-bar{0%,100%{opacity:1}50%{opacity:.5}}

.kart-ic{padding:14px 16px}

/* ÇİFT İSİMLERİ — EN ÖNEMLİ */
.cift-isimleri{font-size:26px;font-weight:800;color:var(--t1);line-height:1.2;letter-spacing:-.5px;margin-bottom:4px}
.tarih-alani{font-size:15px;font-weight:600;color:var(--t2);margin-bottom:6px}
.musteri-kucuk{font-size:11px;color:var(--t3);font-family:'IBM Plex Mono',monospace}

/* Meta bilgiler */
.meta-row{display:flex;align-items:center;gap:6px;margin-bottom:10px;flex-wrap:wrap}
.urun-chip{font-size:11px;font-weight:600;padding:3px 9px;border-radius:20px;
  background:var(--acc2);color:var(--acc);font-family:'IBM Plex Mono',monospace}
.onc-chip{font-size:11px;font-weight:700;padding:3px 9px;border-radius:20px}
.dur-chip{font-size:11px;font-weight:600;padding:3px 9px;border-radius:20px}

/* UYARI NOTU */
.uyari-kutu{background:var(--yeld);border:1.5px solid var(--yelb);border-radius:8px;
  padding:10px 12px;margin-bottom:10px;display:flex;gap:8px}
.uyari-ikon{font-size:18px;flex-shrink:0}
.uyari-ic{flex:1}
.uyari-baslik{font-size:10px;font-weight:700;color:var(--yelbb);text-transform:uppercase;
  letter-spacing:.08em;margin-bottom:3px;font-family:'IBM Plex Mono',monospace}
.uyari-yazi{font-size:13px;color:var(--yel);font-weight:500;line-height:1.5}

/* NOTLAR */
.notlar-kutu{background:var(--s2);border:1.5px solid var(--b1);border-radius:8px;
  padding:10px 12px;margin-bottom:10px}
.notlar-baslik{font-size:10px;font-weight:700;color:var(--t3);text-transform:uppercase;
  letter-spacing:.08em;margin-bottom:6px;font-family:'IBM Plex Mono',monospace}
.notlar-yazi{font-size:13px;color:var(--t2);line-height:1.7;white-space:pre-wrap;word-break:break-word}

/* AŞAMALAR */
.asamalar-baslik{font-size:10px;font-weight:700;color:var(--t3);text-transform:uppercase;
  letter-spacing:.08em;margin-bottom:8px;font-family:'IBM Plex Mono',monospace}
.asamalar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px}
.asama-btn{display:flex;flex-direction:column;align-items:center;gap:5px;
  background:none;border:none;cursor:pointer;padding:0;min-width:58px}
.asama-daire{width:54px;height:54px;border-radius:50%;
  border:2.5px solid var(--b2);background:var(--s2);
  display:flex;align-items:center;justify-content:center;
  font-size:22px;transition:all .2s;position:relative}
.asama-daire.bitti{background:var(--grnd);border-color:var(--grn)}
.asama-daire.bitti::after{content:'✓';position:absolute;font-size:24px;font-weight:800;color:var(--grn)}
.asama-daire.bitti .asama-ikon{display:none}
.asama-daire.kilitli{background:var(--yeld);border-color:var(--yelb)}
.asama-daire.kilitli::after{content:'🔒';position:absolute;font-size:18px}
.asama-daire.kilitli .asama-ikon{display:none}
.asama-btn:active .asama-daire:not(.kilitli){transform:scale(.88)}
.asama-label{font-size:10px;color:var(--t2);font-weight:600;text-align:center;
  max-width:56px;line-height:1.2}
.asama-kim{font-size:9px;color:var(--acc);font-family:'IBM Plex Mono',monospace;
  text-align:center;max-width:56px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:500}

/* EYLEMLER */
.eylemler{display:flex;gap:8px;align-items:flex-start;flex-wrap:wrap;margin-top:4px}
.btn-gonder{width:100%;padding:12px;margin-top:8px;background:var(--grnd);
  border:2px solid var(--grnb);color:var(--grn);font-weight:700;font-size:13px;
  cursor:pointer;border-radius:10px;transition:all .15s}
.btn-gonder:hover{background:var(--grnb);border-color:var(--grnbb)}

/* NOTLAR TEXTAREA */
.not-wrap{margin-top:8px}
.not-label{font-size:10px;font-weight:700;color:var(--t3);text-transform:uppercase;
  letter-spacing:.08em;margin-bottom:5px;font-family:'IBM Plex Mono',monospace;display:block}
.not-textarea{width:100%;font-size:13px;line-height:1.7;padding:10px 12px;
  background:var(--s2);border:1.5px solid var(--b2);color:var(--t1);border-radius:8px;
  outline:none;resize:vertical;min-height:80px;font-family:'Inter',sans-serif;
  transition:border-color .15s;autocomplete:off}
.not-textarea:focus{border-color:var(--acc);background:var(--s1)}
.not-textarea.dolu{border-color:var(--orabb);background:var(--orad);color:var(--ora)}
.not-textarea::placeholder{color:var(--t3)}

/* ONAY MODAL */
.overlay{position:fixed;inset:0;background:rgba(26,26,46,.6);z-index:200;backdrop-filter:blur(4px);
  display:flex;align-items:flex-end;justify-content:center;padding:0}
.modal{background:var(--s1);border-radius:16px 16px 0 0;padding:24px 20px;width:100%;max-width:440px}
.modal h3{font-size:17px;font-weight:700;color:var(--t1);margin-bottom:6px}
.modal p{font-size:13px;color:var(--t2);line-height:1.6;margin-bottom:20px}
.modal-btns{display:flex;gap:10px}
.btn-iptal{flex:1;padding:13px;background:var(--redd);border:1.5px solid var(--redb);color:var(--red);
  font-weight:700;font-size:13px;cursor:pointer;border-radius:10px}
.btn-onayla{flex:2;padding:13px;background:var(--grnd);border:1.5px solid var(--grnb);color:var(--grn);
  font-weight:700;font-size:13px;cursor:pointer;border-radius:10px}

.yukluyor{text-align:center;padding:60px;color:var(--t3);font-family:'IBM Plex Mono',monospace;font-size:12px}

/* MALZEME EKSİKLERİ / ORTAK NOT PANOSU */
.malzeme-panel{
  margin:12px;
  background:var(--s1);
  border:1px solid var(--b1);
  border-radius:14px;
  box-shadow:var(--shadow-sm);
  overflow:hidden;
}
.malzeme-head{
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:8px;
  padding:12px 14px;
  border-bottom:1px solid var(--b1);
  font-family:'IBM Plex Mono',monospace;
  font-size:12px;
  font-weight:800;
  color:var(--acc);
  text-transform:uppercase;
  letter-spacing:.08em;
  cursor:pointer;
  user-select:none;
}
.malzeme-head-left{
  display:flex;
  align-items:center;
  gap:8px;
  min-width:0;
}
.malzeme-ok{
  width:22px;
  height:22px;
  border-radius:7px;
  background:var(--acc2);
  color:var(--acc);
  display:flex;
  align-items:center;
  justify-content:center;
  font-size:12px;
  font-weight:900;
  transition:transform .18s;
  flex-shrink:0;
}
.malzeme-baslik-text{
  overflow:hidden;
  text-overflow:ellipsis;
  white-space:nowrap;
}
.malzeme-count{
  background:var(--acc2);
  color:var(--acc);
  border:1px solid #d9d0ff;
  border-radius:999px;
  padding:2px 7px;
  font-size:10px;
  font-weight:900;
  letter-spacing:0;
  flex-shrink:0;
}
.malzeme-panel.kapali .malzeme-body{
  display:none;
}
.malzeme-panel.kapali .malzeme-ok{
  transform:rotate(-90deg);
}
.malzeme-panel.kapali .malzeme-head{
  border-bottom:none;
}
.malzeme-body{padding:12px;display:grid;grid-template-columns:1fr;gap:10px}
.malzeme-ekle{display:flex;gap:8px}
.malzeme-ekle textarea{flex:1;min-height:58px;max-height:150px;resize:vertical;border:1.5px solid var(--b2);background:var(--s2);color:var(--t1);border-radius:9px;padding:9px 11px;font-size:13px;line-height:1.55;outline:none;font-family:'Inter',sans-serif}
.malzeme-ekle textarea:focus{border-color:var(--acc);background:var(--s1)}
.malzeme-ekle button{width:82px;border:none;background:var(--acc);color:#fff;font-weight:800;border-radius:9px;cursor:pointer;font-size:12px}
.malzeme-list{height:auto;max-height:none;overflow:visible;display:flex;flex-direction:column;gap:7px;overflow:auto}
.malzeme-item{background:var(--s2);border:1px solid var(--b1);border-radius:10px;padding:9px 10px;display:flex;justify-content:space-between;gap:10px}
.malzeme-text{font-size:13px;line-height:1.55;font-weight:600;color:var(--t1);white-space:pre-wrap;word-break:break-word}
.malzeme-meta{font-family:'IBM Plex Mono',monospace;font-size:9px;color:var(--t3);margin-top:5px}
.malzeme-del{width:26px;height:26px;border:1px solid var(--redb);background:var(--redd);color:var(--red);border-radius:7px;cursor:pointer;font-size:15px;flex-shrink:0}
.malzeme-empty{text-align:center;color:var(--t3);font-family:'IBM Plex Mono',monospace;font-size:12px;padding:12px;border:1px dashed var(--b2);border-radius:10px}

@media (max-width:760px){
  .malzeme-panel{
    margin:8px 12px;
    position:relative;
    z-index:20;
  }
  .malzeme-head{
    padding:10px 12px;
    font-size:11px;
  }
  .malzeme-body{
    padding:10px;
    gap:8px;
  }
  .malzeme-ekle textarea{
    min-height:44px;
    font-size:12px;
    line-height:1.35;
  }
  .malzeme-ekle button{
    width:66px;
  }
  .malzeme-list{
    gap:5px;
  }
  .malzeme-item{
    padding:7px 8px;
  }
  .malzeme-text{
    font-size:12px;
    line-height:1.35;
  }
  .malzeme-meta{
    margin-top:3px;
  }
}



/* EMANET PANELİ */
.emanet-panel{background:var(--s1);border:1px solid var(--b1);border-radius:12px;margin:12px 0;box-shadow:var(--shadow-sm);overflow:hidden}
.emanet-head{padding:11px 13px;background:var(--s2);border-bottom:1px solid var(--b1);display:flex;align-items:center;justify-content:space-between;gap:10px;cursor:pointer}
.emanet-head-left{display:flex;align-items:center;gap:8px;font-weight:900;color:var(--t1)}
.emanet-ok{font-family:'IBM Plex Mono',monospace;color:var(--acc);font-size:15px;transition:.15s}
.emanet-count{font-family:'IBM Plex Mono',monospace;font-size:10px;background:var(--acc2);color:var(--acc);border:1px solid var(--acc);border-radius:999px;padding:2px 7px}
.emanet-panel.kapali .emanet-body{display:none}
.emanet-panel.kapali .emanet-ok{transform:rotate(-90deg)}
.emanet-body{padding:12px;display:grid;grid-template-columns:300px 1fr;gap:12px;align-items:start}
.emanet-form{display:grid;gap:8px;background:var(--s2);border:1px solid var(--b1);border-radius:10px;padding:10px}
.emanet-form input,.emanet-form select{width:100%;border:1.5px solid var(--b2);background:var(--s1);color:var(--t1);border-radius:8px;padding:9px 10px;font-size:13px;outline:none;font-family:'Inter',sans-serif}
.emanet-form input:focus,.emanet-form select:focus{border-color:var(--acc)}
.emanet-form button{border:none;background:var(--acc);color:#fff;font-weight:900;border-radius:9px;padding:10px;cursor:pointer}
.emanet-list{display:flex;flex-direction:column;gap:7px;max-height:320px;overflow:auto}
.emanet-item{background:var(--s2);border:1px solid var(--b1);border-radius:10px;padding:9px 10px;display:flex;justify-content:space-between;gap:10px;align-items:flex-start}
.emanet-item.verdik{border-left:4px solid #f59e0b}.emanet-item.aldik{border-left:4px solid #10b981}
.emanet-title{font-size:13px;font-weight:900;color:var(--t1);line-height:1.35}.emanet-detail{font-size:12px;color:var(--t2);margin-top:3px;line-height:1.45;white-space:pre-wrap;word-break:break-word}.emanet-meta{font-family:'IBM Plex Mono',monospace;font-size:9px;color:var(--t3);margin-top:5px}.emanet-actions{display:flex;gap:5px}.emanet-done,.emanet-del{width:28px;height:28px;border-radius:7px;cursor:pointer;flex-shrink:0}.emanet-done{border:1px solid var(--grnb);background:var(--grnd);color:var(--grn)}.emanet-del{border:1px solid var(--redb);background:var(--redd);color:var(--red)}.emanet-empty{text-align:center;color:var(--t3);font-family:'IBM Plex Mono',monospace;font-size:12px;padding:14px;border:1px dashed var(--b2);border-radius:10px;background:var(--s2)}.emanet-cari-personel-card{background:var(--s1);border:1px solid var(--b1);border-radius:12px;padding:9px;display:grid;gap:7px}.emanet-cari-personel-title{font-size:13px;font-weight:900;color:var(--t1);display:flex;align-items:center;justify-content:space-between;gap:8px}.emanet-cari-personel-title span{font-family:'IBM Plex Mono',monospace;font-size:9px;color:var(--t3);background:var(--s2);border:1px solid var(--b1);border-radius:999px;padding:2px 6px}.emanet-cari-personel-lines{display:grid;gap:6px}.emanet-cari-personel-card .emanet-item{box-shadow:none}

@media(max-width:900px){.emanet-body{grid-template-columns:1fr}.emanet-list{max-height:none}}

/* Eksik malzeme paneli açılınca kendi içinde kaydırma yapmasın, sayfa aşağı doğru uzasın */
.malzeme-panel:not(.kapali) .malzeme-list{
  height:auto !important;
  max-height:none !important;
  overflow:visible !important;
}
.malzeme-panel:not(.kapali) .malzeme-body{
  height:auto !important;
  max-height:none !important;
  overflow:visible !important;
}


/* SİPARİŞ İLERLEME ÇUBUĞU */
.progress-wrap{
  margin:8px 0 10px;
  background:var(--s2);
  border:1px solid var(--b1);
  border-radius:10px;
  padding:7px 8px;
}
.progress-top{
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:8px;
  margin-bottom:6px;
  font-size:11px;
  font-family:'IBM Plex Mono',monospace;
  font-weight:800;
  color:var(--t2);
}
.progress-percent{
  color:var(--acc);
}
.progress-track{
  width:100%;
  height:8px;
  background:#e5e7eb;
  border-radius:999px;
  overflow:hidden;
}
.progress-fill{
  height:100%;
  width:0%;
  background:linear-gradient(90deg,#5b3df5,#22c55e);
  border-radius:999px;
  transition:width .25s ease;
}
.progress-wrap.p100 .progress-fill{
  background:linear-gradient(90deg,#16a34a,#22c55e);
}
.progress-wrap.p0 .progress-fill{
  background:#cbd5e1;
}

@media (max-width:760px){
  .progress-wrap{
    margin:7px 0 8px;
    padding:6px 7px;
  }
  .progress-top{
    font-size:10px;
    margin-bottom:5px;
  }
  .progress-track{
    height:7px;
  }
}


/* BİTMEK ÜZERE UYARISI */
.kart.bitmek-uzere{
  border-color:#f6d487;
  box-shadow:0 0 0 2px rgba(245,158,11,.12), var(--shadow-md);
}
.kart.bitmek-uzere .kart-serit{
  background:#f59e0b !important;
}
.bitmek-badge{
  display:flex;
  align-items:center;
  gap:7px;
  background:#fff8e6;
  border:1px solid #f6d487;
  color:#92400e;
  border-radius:10px;
  padding:8px 10px;
  margin:8px 0 10px;
  font-size:12px;
  font-weight:800;
}
.bitmek-badge small{
  margin-left:auto;
  font-family:'IBM Plex Mono',monospace;
  font-size:10px;
  color:#a16207;
}
@media (max-width:760px){
  .bitmek-badge{padding:7px 8px;font-size:11px}
  .bitmek-badge small{font-size:9px}
}


/* === KY HOME: Personel sıralama admin ile eşitlendi === */
.beklemede-badge{
  display:inline-flex;
  align-items:center;
  gap:5px;
  background:#f4f0ff;
  border:1px solid #d8ccff;
  color:#5c35e8;
  padding:4px 8px;
  border-radius:999px;
  font-family:'IBM Plex Mono',monospace;
  font-size:11px;
  font-weight:900;
  margin-bottom:8px;
}
.kart.beklemede{
  opacity:.72;
  background:#fbf9ff;
}
.kart-serit.beklemede{
  background:#8b5cf6!important;
}
@keyframes personelCokGeciktiFlash{
  0%{box-shadow:0 0 0 rgba(255,0,0,0)}
  50%{box-shadow:0 0 0 4px rgba(255,0,0,.18)}
  100%{box-shadow:0 0 0 rgba(255,0,0,0)}
}
.kart.cok-geciken{
  animation:personelCokGeciktiFlash 1s infinite;
}


/* === KY HOME: Personel WA'da bul === */
.wa-bul-btn{
  display:inline-flex;
  align-items:center;
  justify-content:center;
  gap:4px;
  border:1px solid #bbf7d0;
  background:#ecfdf5;
  color:#047857;
  border-radius:7px;
  padding:5px 8px;
  font-size:11px;
  font-family:'IBM Plex Mono',monospace;
  font-weight:900;
  cursor:pointer;
  margin-top:6px;
}


/* === KY HOME: Personel teslimat bilgileri modalı === */
.detay-bilgi-btn{
  display:inline-flex;
  align-items:center;
  justify-content:center;
  gap:5px;
  border:1px solid #bfdbfe;
  background:#eff6ff;
  color:#1d4ed8;
  border-radius:8px;
  padding:6px 9px;
  font-size:11px;
  font-family:'IBM Plex Mono',monospace;
  font-weight:900;
  cursor:pointer;
  margin-top:6px;
}
.detay-bilgi-btn:hover{background:#dbeafe}
.detay-bilgi-btn.eksik{
  border-color:#fed7aa;
  background:#fff7ed;
  color:#c2410c;
}
.bilgi-modal-grid{
  display:grid;
  grid-template-columns:1fr;
  gap:9px;
}
.bilgi-line{
  background:#f8fafc;
  border:1px solid #e2e8f0;
  border-radius:10px;
  padding:10px 12px;
}
.bilgi-label{
  font-size:10px;
  font-family:'IBM Plex Mono',monospace;
  color:#64748b;
  font-weight:900;
  text-transform:uppercase;
  letter-spacing:.08em;
  margin-bottom:4px;
}
.bilgi-value{
  font-size:14px;
  font-weight:800;
  color:#111827;
  white-space:pre-line;
  word-break:break-word;
}
.bilgi-actions{
  display:flex;
  flex-wrap:wrap;
  gap:7px;
  margin-top:12px;
}
.bilgi-mini-btn{
  border:1px solid #d8ccff;
  background:#f4f0ff;
  color:#5c35e8;
  border-radius:8px;
  padding:8px 10px;
  font-size:12px;
  font-weight:900;
  cursor:pointer;
}



/* === KARGO KUYRUĞU PERSONEL MODAL === */
.kargo-personel-btn{border:1px solid var(--grnb);background:var(--grnd);color:var(--grn);font-weight:900}
.kargo-personel-btn:hover{filter:brightness(.98);transform:translateY(-1px)}
.kargo-modal-overlay{position:fixed;inset:0;background:rgba(15,23,42,.42);z-index:9999;display:none;align-items:center;justify-content:center;padding:18px}
.kargo-modal-box{width:min(1280px,96vw);height:min(86vh,920px);background:#fff;border:1px solid var(--b1);border-radius:18px;box-shadow:0 22px 70px rgba(15,23,42,.25);overflow:hidden;display:flex;flex-direction:column}
.kargo-modal-head{height:54px;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:0 16px;border-bottom:1px solid var(--b1);background:linear-gradient(180deg,#fff,#fbfcff)}
.kargo-modal-title{font-weight:950;color:var(--t1);display:flex;align-items:center;gap:8px}
.kargo-modal-actions{display:flex;align-items:center;gap:8px}
.kargo-modal-actions a,.kargo-modal-actions button{border:1px solid var(--b1);background:#fff;border-radius:10px;padding:8px 11px;font-weight:900;color:var(--t1);text-decoration:none;cursor:pointer}
.kargo-modal-actions button{color:var(--red)}
.kargo-modal-frame{border:0;width:100%;height:100%;background:#f6f7fb}
@media(max-width:768px){.kargo-modal-overlay{padding:0}.kargo-modal-box{width:100vw;height:100vh;border-radius:0}.kargo-modal-head{height:50px}.kargo-modal-actions a{display:none}}


/* === KY HOME: Personel Sipariş Arama === */
.personel-search-wrap{
  padding:12px;
  background:var(--bg);
}
.personel-search-card{
  width:fit-content;
  max-width:calc(100vw - 24px);
  display:flex;
  align-items:center;
  gap:10px;
  background:var(--s1);
  border:1px solid var(--b1);
  border-radius:12px;
  box-shadow:var(--shadow-sm);
  padding:10px 12px;
}
.personel-search-title{
  font-family:'IBM Plex Mono',monospace;
  font-size:12px;
  font-weight:900;
  color:var(--acc);
  white-space:nowrap;
}
#ky-personel-live-search{
  width:310px;
  max-width:68vw;
  padding:9px 10px;
  border:1px solid var(--b2);
  border-radius:8px;
  background:var(--s1);
  color:var(--t1);
  outline:none;
  font-size:13px;
}
#ky-personel-live-search:focus{
  border-color:var(--acc);
  box-shadow:0 0 0 3px rgba(92,53,232,.08);
}

</style>
<style id="pga-style">
/* === KY HOME: Personel Görsel Önizleme Modülü === */
.pga-galeri{margin:6px 0 8px;display:flex;flex-wrap:wrap;gap:6px;align-items:center;background:transparent;border:0;border-left:0;border-radius:0;padding:0;box-shadow:none;min-height:0;transform:translateZ(0);contain:layout paint}
.pga-baslik{display:none!important}
.pga-thumb{width:54px;height:54px;border-radius:9px;object-fit:cover;border:1px solid #e5e7eb;box-shadow:0 1px 4px rgba(0,0,0,.12);cursor:pointer;background:#fff;transition:.12s transform,.12s box-shadow;min-width:54px;min-height:54px;opacity:1!important;image-rendering:auto;backface-visibility:hidden}
.pga-thumb:active,.pga-thumb:hover{transform:scale(1.04);box-shadow:0 4px 14px rgba(124,58,237,.32)}
.pga-overlay{position:fixed;inset:0;background:rgba(15,12,30,.92);z-index:99999;display:none;align-items:center;justify-content:center;padding:14px;box-sizing:border-box;touch-action:none;overscroll-behavior:contain}
.pga-overlay.ak{display:flex}
.pga-box{width:min(980px,100%);max-height:96vh;background:#111827;border:1px solid rgba(255,255,255,.14);border-radius:18px;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 24px 70px rgba(0,0,0,.45)}
.pga-head{display:flex;justify-content:space-between;gap:10px;align-items:center;padding:12px 14px;color:#fff;background:linear-gradient(135deg,#4c1d95,#111827)}
.pga-title{font-weight:900;font-size:15px;line-height:1.35}
.pga-close{border:0;background:#fff;color:#111827;border-radius:10px;padding:8px 12px;font-weight:900;cursor:pointer}
.pga-img-wrap{min-height:260px;max-height:67vh;overflow:hidden;display:flex;align-items:center;justify-content:center;background:#050816;padding:16px;touch-action:none;overscroll-behavior:contain;position:relative}
.pga-img-wrap img{max-width:100%;max-height:63vh;transform-origin:center center;transition:none;border-radius:10px;box-shadow:0 0 0 1px rgba(255,255,255,.08);will-change:transform;user-select:none;-webkit-user-drag:none;touch-action:none}
.pga-note{display:none;margin:12px 14px 14px;background:#4c1d95;color:#fff;border-left:7px solid #facc15;border-radius:14px;padding:13px 14px;white-space:pre-wrap;font-size:15px;line-height:1.5;box-shadow:0 0 0 1px rgba(250,204,21,.25),0 10px 28px rgba(76,29,149,.35)}
.pga-note b{display:block;color:#fde68a;font-size:13px;letter-spacing:.4px;margin-bottom:5px}
.pga-controls{display:flex;gap:8px;justify-content:center;flex-wrap:wrap;padding:0 14px 14px}
.pga-controls button{border:0;border-radius:10px;background:#ede9fe;color:#4c1d95;font-weight:900;padding:8px 12px;cursor:pointer}
@media(max-width:700px){.pga-thumb{width:60px;height:60px}.pga-box{max-height:98vh;border-radius:14px}.pga-img-wrap{max-height:62vh}.pga-note{font-size:14px}.pga-title{font-size:14px}}
.pga-galeri{contain:layout paint}
.pga-thumb{image-rendering:auto;backface-visibility:hidden}


/* KY HOME: Görsel galeri blink azaltma */
.pga-galeri{
  min-height:0;
  transform:translateZ(0);
}
.pga-thumb{
  opacity:1 !important;
}


/* KY HOME: Thumbnail blink son katman */
.pga-galeri{
  content-visibility:auto;
  contain-intrinsic-size:62px;
}
.pga-thumb{
  background:#fff;
  min-width:62px;
  min-height:62px;
}
@media(max-width:700px){
  .pga-thumb{min-width:60px;min-height:60px}
}

</style>

<link rel="stylesheet" href="../../assets/ui/eski-uyum.css?v=3"></head>
<body>
<div style="display:none" aria-hidden="true">
  <input type="text" name="prevent_autofill_u" autocomplete="username" tabindex="-1">
  <input type="password" name="prevent_autofill_p" autocomplete="new-password" tabindex="-1">
</div>

<div class="hdr">
  <div class="hdr-logo">⟡ ATÖLYE / <b>PERSONEL</b></div>
  <div class="user-pill">
    <div class="user-av"><?=mb_substr($_SESSION['ad']??$_SESSION['kadi']??'?',0,1)?></div>
    <div class="user-name"><?=htmlspecialchars($_SESSION['ad']??$_SESSION['kadi'])?></div>
    <a href="api/cikis.php" class="btn-xs">Çıkış</a>
  </div>
</div>

<!-- Bildirim banner -->
<div class="notif-bar" id="notif-bar">
  <div class="notif-item" id="notif-item">
    <div class="notif-dot yeni" id="notif-dot"></div>
    <div class="notif-txt" id="notif-txt">—</div>
    <div class="notif-zaman" id="notif-zaman"></div>
  </div>
</div>

<div class="frow">
  <button class="fb ak" onclick="setF('aktif',this)">Tüm Siparişler</button>
  <button class="fb" onclick="setF('oncelik=acil',this)">🔴 Acil</button>
  <button class="fb" onclick="setF('oncelik=cok_acil',this)">⚡ Çok Acil</button>
  <button class="fb" onclick="setF('uyari=1',this)">⚠️ Uyarılı</button>
  <button class="fb" onclick="setF('benimkiler=1',this)">👤 Bana Atanan</button>
  <button class="fb kargo-personel-btn" onclick="kargoPersonelAc()">📦 Kargo Kuyruğu</button>
</div>


<div class="malzeme-panel" id="malzeme-panel-personel">
  <div class="malzeme-head" onclick="toggleMalzemePanel()">
    <div class="malzeme-head-left">
      <span class="malzeme-ok" id="malzeme-ok">⌄</span>
      <span class="malzeme-baslik-text">Malzeme Eksikleri</span>
      <span class="malzeme-count" id="malzeme-count-personel">0</span>
    </div>
    <button class="btn-xs" onclick="event.stopPropagation(); malzemeNotlariYukle();">Yenile</button>
  </div>
  <div class="malzeme-body">
    <div class="malzeme-ekle">
      <textarea id="malzeme-not-personel" placeholder="Malzeme eksiği veya aklına gelen notu yaz..."></textarea>
      <button onclick="malzemeNotEklePersonel()">Ekle</button>
    </div>
    <div class="malzeme-list" id="malzeme-list-personel"><div class="malzeme-empty">yükleniyor...</div></div>
  </div>
</div>


<div class="emanet-panel" id="emanet-panel-personel">
  <div class="emanet-head" onclick="toggleEmanetPanel()">
    <div class="emanet-head-left">
      <span class="emanet-ok" id="emanet-ok">⌄</span>
      <span>📦 Emanet Defteri</span>
      <span class="emanet-count" id="emanet-count-personel">0</span>
    </div>
    <button class="btn-xs" onclick="event.stopPropagation(); emanetleriYukle();">Yenile</button>
  </div>
  <div class="emanet-body">
    <div class="emanet-form">
      <select id="emanet-tip-personel">
        <option value="verdik">Verilen</option>
        <option value="aldik">Alınan</option>
      </select>
      <input id="emanet-yeni-cari-personel" placeholder="Yeni cari / dükkan adı">
      <button onclick="emanetCariAcPersonel()">Cari Aç</button>
      <select id="emanet-cari-personel"><option value="">Cari / dükkan seç</option></select>
      <input id="emanet-malzeme-personel" placeholder="Ne alındı / verildi?">
      <input id="emanet-kisi-personel" placeholder="Alan ismi">
      <button onclick="emanetEklePersonel()">Emanet Ekle</button>
      <div style="font-size:11px;color:var(--t3);line-height:1.4">Kullanıcı otomatik yazılır. Alan ismini girmen yeterli.</div>
    </div>
    <div class="emanet-list" id="emanet-list-personel"><div class="emanet-empty">yükleniyor...</div></div>
  </div>
</div>


<div class="personel-search-wrap">
  <div class="personel-search-card">
    <div class="personel-search-title">🔍 Sipariş Arama</div>
    <input id="ky-personel-live-search"
      name="ky_personel_search_20260428"
      type="search"
      placeholder="Çift ismi, ürün, not ara..."
      autocomplete="new-password"
      data-lpignore="true"
      data-form-type="other"
      spellcheck="false">
  </div>
</div>

<div class="list" id="list"><div class="yukluyor">yükleniyor...</div></div>

<!-- Gönderme onay modalı -->
<div class="overlay" id="gmodal" style="display:none">
  <div class="modal">
    <h3>📦 Gönderme Onayı</h3>
    <p id="gmodal-txt">Bu işlem siparişi ana listeden kaldıracaktır. Devam etmek istiyor musunuz?</p>
    <div class="modal-btns">
      <button class="btn-iptal" onclick="gIptal()">İptal</button>
      <button class="btn-onayla" onclick="gOnayla()">✓ Evet, Gönderildi</button>
    </div>
  </div>
</div>

<!-- Durum değiştirme onay modalı -->
<div class="overlay" id="dmodal" style="display:none">
  <div class="modal">
    <h3>⚠️ Dikkat</h3>
    <p>Bu işlem siparişi ana listeden kaldıracaktır. Devam etmek istiyor musunuz?</p>
    <div class="modal-btns">
      <button class="btn-iptal" onclick="dIptal()">İptal</button>
      <button class="btn-onayla" onclick="dOnayla()">Evet, Devam Et</button>
    </div>
  </div>
</div>



<!-- Personel Kargo Kuyruğu Modalı -->
<div class="kargo-modal-overlay" id="kargo-personel-modal" onclick="kargoPersonelKapatDis(event)">
  <div class="kargo-modal-box">
    <div class="kargo-modal-head">
      <div class="kargo-modal-title">📦 Kargo Kuyruğu <small style="color:var(--t3);font-weight:800">Hazır ürünler / geri alma ekranı</small></div>
      <div class="kargo-modal-actions">
        <a href="kargo.php" target="_blank">Yeni sekmede aç</a>
        <button type="button" onclick="kargoPersonelKapat()">Kapat</button>
      </div>
    </div>
    <iframe class="kargo-modal-frame" id="kargo-personel-frame" src="about:blank"></iframe>
  </div>
</div>

<script src="inc/ortak.js.php"></script>
<script>
function kargoPersonelAc(){
  const m=document.getElementById('kargo-personel-modal');
  const f=document.getElementById('kargo-personel-frame');
  if(f && (!f.getAttribute('src') || f.getAttribute('src')==='about:blank')) f.setAttribute('src','kargo.php?panel=1&_='+Date.now());
  if(m) m.style.display='flex';
}
function kargoPersonelKapat(){
  const m=document.getElementById('kargo-personel-modal');
  if(m) m.style.display='none';
  if(typeof yukle==='function') yukle();
}
function kargoPersonelKapatDis(e){
  if(e && e.target && e.target.id==='kargo-personel-modal') kargoPersonelKapat();
}
let siparisler=[], durumlar=[], sablonlar=[], filtre='aktif', misT={}, gBkl=null, dBkl=null;
let sonBildirimTarih=new Date(Date.now()-60000).toISOString().slice(0,19).replace('T',' ');

async function init(){
  malzemePanelHazirla();
  emanetPanelHazirla();
  [durumlar,sablonlar]=await Promise.all([getDurumlar(),getSablonlar()]);
  await yukle();
  malzemeNotlariYukle();
  emanetleriYukle();
  setInterval(malzemeNotlariYukle, 6000);
  setInterval(emanetleriYukle, 10000);
  bildirimKontrol();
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



function bilgiDeger(v){
  v = String(v || '').trim();
  return v ? v : '—';
}
function siparisBilgiEksikMi(o){
  if(SESS.rol!=='admin') return false; // personel iletisim bilgisini sunucudan almaz
  return !(String(o.telefon||'').trim()) || !(String(o.adres||'').trim());
}
function waAramaMetniPersonel(o){
  return kyCiftIsimMetni(o);
}
function siparisBilgiModalAc(id){
  const o = siparisler.find(x => String(x.id) === String(id));
  if(!o) return;

  document.getElementById('bilgi-modal-title').textContent = (o.siparis_no || '') + ' — Teslimat / WhatsApp Bilgileri';
  document.getElementById('bilgi-alici').textContent = bilgiDeger(o.alici_adi || o.musteri_adi);
  document.getElementById('bilgi-telefon').textContent = bilgiDeger(o.telefon);
  document.getElementById('bilgi-adres').textContent = bilgiDeger(o.adres);
  document.getElementById('bilgi-webno').textContent = bilgiDeger(o.web_siparis_no);
  document.getElementById('bilgi-wa').textContent = bilgiDeger(o.whatsapp_raw);

  const arama = waAramaMetniPersonel(o);
  document.getElementById('bilgi-wa-kopyala').onclick = function(){
    navigator.clipboard.writeText(arama);
    bil('WA arama metni kopyalandı ✓');
  };
  document.getElementById('bilgi-telefon-kopyala').onclick = function(){
    navigator.clipboard.writeText(o.telefon || '');
    bil('Telefon kopyalandı ✓');
  };
  document.getElementById('bilgi-adres-kopyala').onclick = function(){
    navigator.clipboard.writeText(o.adres || '');
    bil('Adres kopyalandı ✓');
  };

  document.getElementById('bilgi-modal').style.display = 'flex';
}
function siparisBilgiModalKapat(){
  document.getElementById('bilgi-modal').style.display = 'none';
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
  return siparisBeklemedeMi(o) ? '<div class="beklemede-badge">⏸️ Beklemede</div>' : '';
}

async function yukle(){
  let url='api/siparisler.php?filtre=aktif';
  const f=filtre;
  if(f.startsWith('oncelik=')) url='api/siparisler.php?filtre=aktif&oncelik='+f.split('=')[1];
  else if(f==='uyari=1') url='api/siparisler.php?filtre=aktif&uyari=1';
  else if(f==='benimkiler=1') url='api/siparisler.php?filtre=aktif&benimkiler=1';
  const d=await apiFetch('GET',url);
  if(Array.isArray(d)){
    // Açık textareaları koru
    const aktifNotlar={};
    document.querySelectorAll('.not-textarea[data-id]').forEach(ta=>{
      if(document.activeElement===ta) aktifNotlar[ta.dataset.id]=ta.value;
    });
    await kyIsaretleriYukle(d.map(o=>o.id));
    // Personel ana listesinde hazır siparişler görünmez.
    // Hazır olanlar sadece Kargo Kuyruğu modalında/panelinde takip edilir.
    const personelAktifListe = d.filter(o => !siparisHazirMi(o));
    siparisler=siparisGecikmeSirala(personelAktifListe);
    render();
    // Değerleri geri yükle
    Object.entries(aktifNotlar).forEach(([id,val])=>{
      const ta=document.querySelector('.not-textarea[data-id="'+id+'"]');
      if(ta){ ta.value=val; ta.focus(); }
    });
  }
}

// Bildirim kontrolü
async function bildirimKontrol(){
  try{
    const d=await apiFetch('GET','api/bildirimler.php?son='+encodeURIComponent(sonBildirimTarih));
    if(Array.isArray(d)&&d.length>0){
      const son=d[0];
      if(son.olusturan!==SESS.kadi){ // Kendi değişikliklerini gösterme
        const bar=document.getElementById('notif-bar');
        document.getElementById('notif-dot').className='notif-dot '+son.tip;
        document.getElementById('notif-txt').textContent=son.mesaj;
        const t=new Date(son.tarih);
        document.getElementById('notif-zaman').textContent=t.toLocaleTimeString('tr-TR',{hour:'2-digit',minute:'2-digit'});
        bar.classList.add('aktif');
        setTimeout(()=>bar.classList.remove('aktif'),5000);
        // Listeyi yenile (kendi değilse)
        yukle();
      }
      sonBildirimTarih=d[0].tarih;
    }
  }catch(e){}
  setTimeout(bildirimKontrol,3000);
}



function malzemePanelHazirla(){
  const panel=document.getElementById('malzeme-panel-personel');
  if(!panel) return;

  const kayit=localStorage.getItem('personelMalzemePanel');
  if(kayit==='kapali'){
    panel.classList.add('kapali');
  }else if(kayit==='acik'){
    panel.classList.remove('kapali');
  }else if(window.innerWidth<=760){
    panel.classList.add('kapali');
  }
}

function toggleMalzemePanel(){
  const panel=document.getElementById('malzeme-panel-personel');
  if(!panel) return;

  panel.classList.toggle('kapali');
  localStorage.setItem('personelMalzemePanel', panel.classList.contains('kapali') ? 'kapali' : 'acik');
}

function malzemeSayisiYaz(n){
  const c=document.getElementById('malzeme-count-personel');
  if(c) c.textContent=String(n||0);
}

async function malzemeNotlariYukle(){
  const box=document.getElementById('malzeme-list-personel');
  if(!box) return;
  const d=await apiFetch('GET','api/malzeme_notlari.php?limit=40');
  malzemeSayisiYaz(Array.isArray(d) ? d.length : 0);
  if(!Array.isArray(d)||!d.length){box.innerHTML='<div class="malzeme-empty">Henüz malzeme notu yok</div>';return;}
  box.innerHTML=d.map(n=>`<div class="malzeme-item">
    <div>
      <div class="malzeme-text">${String(n.not_metni||'').replace(/</g,'&lt;').replace(/>/g,'&gt;')}</div>
      <div class="malzeme-meta">${esc(n.ekleyen_kullanici||'-')} · ${esc(n.olusturma_tarihi||'')}</div>
    </div>
    <button class="malzeme-del" onclick="malzemeNotSilPersonel(${n.id})" title="Sil">×</button>
  </div>`).join('');
}
async function malzemeNotEklePersonel(){
  const inp=document.getElementById('malzeme-not-personel');
  const val=(inp?.value||'').trim();
  if(!val){bil('Not boş olamaz','hata');return;}
  const r=await apiFetch('POST','api/malzeme_notlari.php',{not_metni:val});
  if(r.hata){bil(r.hata,'hata');return;}
  inp.value='';
  bil('Malzeme notu eklendi ✓');
  malzemeNotlariYukle();
}
async function malzemeNotSilPersonel(id){
  if(!confirm('Bu not silinsin mi?')) return;

  const r = await apiFetch('DELETE','api/malzeme_notlari.php?id=' + encodeURIComponent(id));

  if(r.hata){
    bil(r.hata,'hata');
    return;
  }

  bil('Malzeme notu silindi ✓');
  malzemeNotlariYukle();
}

function emanetPanelHazirla(){
  const panel=document.getElementById('emanet-panel-personel');
  if(!panel) return;
  const kayit=localStorage.getItem('personelEmanetPanel');
  if(kayit === 'kapali') { localStorage.setItem('personelEmanetPanel','acik'); }
  panel.classList.remove('kapali');
}
function toggleEmanetPanel(){
  const panel=document.getElementById('emanet-panel-personel');
  if(!panel) return;
  panel.classList.toggle('kapali');
  localStorage.setItem('personelEmanetPanel', panel.classList.contains('kapali') ? 'kapali' : 'acik');
}
function emanetSayisiYaz(n){
  const c=document.getElementById('emanet-count-personel');
  if(c) c.textContent=n;
}
async function emanetCarileriYuklePersonel(seciliId=''){
  const sel=document.getElementById('emanet-cari-personel');
  if(!sel) return;
  const d=await apiFetch('GET','api/emanetler.php?mode=cariler');
  if(!Array.isArray(d)){sel.innerHTML='<option value="">Cari / dükkan seç</option>';return;}
  sel.innerHTML='<option value="">Cari / dükkan seç</option>'+d.map(c=>`<option value="${c.id}" ${String(c.id)===String(seciliId)?'selected':''}>${esc(c.cari_adi)}${Number(c.acik_sayi)>0?' ('+c.acik_sayi+')':''}</option>`).join('');
}
async function emanetCariAcPersonel(){
  const inp=document.getElementById('emanet-yeni-cari-personel');
  const ad=(inp?.value||'').trim();
  if(!ad){bil('Cari / dükkan adı yaz','hata');return;}
  const r=await apiFetch('POST','api/emanetler.php',{mode:'cari',cari_adi:ad});
  if(r.hata){bil(r.hata,'hata');return;}
  if(inp) inp.value='';
  await emanetCarileriYuklePersonel(r.id);
  bil('Cari açıldı ✓');
}
async function emanetleriYukle(){
  const box=document.getElementById('emanet-list-personel');
  if(!box) return;
  try{
    await emanetCarileriYuklePersonel(document.getElementById('emanet-cari-personel')?.value||'');
    const d=await apiFetch('GET','api/emanetler.php?durum=acik&limit=200&personel=1&_=' + Date.now());
    if(!Array.isArray(d)){
      const hata = d && d.hata ? d.hata : 'API liste döndürmedi';
      box.innerHTML='<div class="emanet-empty">Emanet yüklenemedi: '+esc(hata)+'</div>';
      emanetSayisiYaz(0);
      return;
    }
    const liste=d.filter(e=>!e.durum || String(e.durum).toLowerCase()==='acik');
    emanetSayisiYaz(liste.length);
    if(!liste.length){box.innerHTML='<div class="emanet-empty">Açık emanet yok</div>';return;}
    function tipNorm(e){
      const raw=String(e.islem_tipi_norm || e.islem_tipi || '').toLowerCase();
      return (raw==='aldik' || raw==='alinan' || raw==='alınan') ? 'aldik' : 'verdik';
    }
    const gruplar={};
    liste.forEach(e=>{
      const cari=String(e.cari_adi||e.cari_dukkan||'Cari seçilmedi').trim();
      if(!gruplar[cari]) gruplar[cari]=[];
      gruplar[cari].push(e);
    });
    box.innerHTML=Object.keys(gruplar).sort((a,b)=>a.localeCompare(b,'tr')).map(cari=>{
      const items=gruplar[cari].slice().sort((a,b)=>{
        const av=tipNorm(a)==='aldik'?1:0;
        const bv=tipNorm(b)==='aldik'?1:0;
        if(av!==bv) return av-bv;
        return String(b.olusturma_tarihi||'').localeCompare(String(a.olusturma_tarihi||''));
      });
      const satirlar=items.map(e=>{
        const norm=tipNorm(e);
        const tip=norm==='aldik'?'Alınan':'Verilen';
        return `<div class="emanet-item ${norm}">
          <div>
            <div class="emanet-detail"><b>${esc(tip)}</b> · ${esc(e.malzeme||'')}<br>${esc(e.ekleyen_kullanici||'-')} | ${esc(e.kisi_adi||'-')}</div>
            <div class="emanet-meta">${esc(e.olusturma_tarihi||'')}</div>
          </div>
          <div class="emanet-actions">
            <button class="emanet-done" onclick="emanetKapatPersonel(${e.id})" title="Kapandı">✓</button>
            <button class="emanet-del" onclick="emanetSilPersonel(${e.id})" title="Sil">×</button>
          </div>
        </div>`;
      }).join('');
      return `<div class="emanet-cari-personel-card">
        <div class="emanet-cari-personel-title">${esc(cari)} <span>${items.length} kayıt</span></div>
        <div class="emanet-cari-personel-lines">${satirlar}</div>
      </div>`;
    }).join('');
  }catch(err){
    box.innerHTML='<div class="emanet-empty">Emanet yüklenemedi: '+esc(err.message||String(err))+'</div>';
    emanetSayisiYaz(0);
  }
}
async function emanetEklePersonel(){
  const tip=document.getElementById('emanet-tip-personel')?.value||'verdik';
  const cari_id=(document.getElementById('emanet-cari-personel')?.value||'').trim();
  const malzeme=(document.getElementById('emanet-malzeme-personel')?.value||'').trim();
  const kisi=(document.getElementById('emanet-kisi-personel')?.value||'').trim();
  if(!cari_id||!malzeme||!kisi){bil('Cari, malzeme ve alan ismi zorunlu','hata');return;}
  const r=await apiFetch('POST','api/emanetler.php',{islem_tipi:tip,cari_id:parseInt(cari_id),malzeme:malzeme,kisi_adi:kisi});
  if(r.hata){bil(r.hata,'hata');return;}
  ['emanet-malzeme-personel','emanet-kisi-personel'].forEach(id=>{const x=document.getElementById(id); if(x) x.value='';});
  bil('Emanet kaydı eklendi ✓');
  emanetleriYukle();
}
async function emanetKapatPersonel(id){
  const r=await apiFetch('PUT','api/emanetler.php',{id});
  if(r.hata){bil(r.hata,'hata');return;}
  bil('Emanet kapandı ✓');
  emanetleriYukle();
}
async function emanetSilPersonel(id){
  if(!confirm('Bu emanet kaydı silinsin mi?')) return;
  const r=await apiFetch('DELETE','api/emanetler.php?id='+encodeURIComponent(id));
  if(r.hata){bil(r.hata,'hata');return;}
  bil('Emanet kaydı silindi ✓');
  emanetleriYukle();
}

function getSablon(ut){ return sablonlar.find(s=>s.urun_tipi===ut)||null; }
function getDurum(id){ return durumlar.find(d=>d.id==id)||null; }

// Çift isimlerini ve tarihi ayrıştır (detaylar alanından)
function parseDetay(detaylar){
  if(!detaylar) return {ciftIsim:'',tarih:'',diger:''};
  // "İsim + İsim, Tarih" formatını çözümle
  const parts=detaylar.split(',').map(s=>s.trim());
  let ciftIsim='', tarih='', diger='';
  parts.forEach(p=>{
    if(p.match(/\d{1,2}\s*(ocak|şubat|mart|nisan|mayıs|haziran|temmuz|ağustos|eylül|ekim|kasım|aralık|\d{4})/i)||
       p.match(/\d{1,2}[.\/]\d{1,2}/)){
      tarih=p;
    } else if(p.includes('+')&&!ciftIsim){
      ciftIsim=p;
    } else {
      diger+=(diger?', ':'')+p;
    }
  });
  if(!ciftIsim&&!tarih) ciftIsim=detaylar;
  return {ciftIsim,tarih,diger};
}

async function adimToggle(sipId, stepId){
  if(!yetkiVar('asama_isle')){ bil('Aşama işleme yetkiniz yok.','hata'); return; }
  const sip=siparisler.find(x=>x.id==sipId); if(!sip) return;
  const ad=sip.adimlar||{}, ak=sip.adim_kullanici||{};
  const eskiVal=!!ad[stepId], eskiSahibi=ak[stepId]||null;
  if(eskiVal&&eskiSahibi&&eskiSahibi!==SESS.kadi){
    bil(`Bu aşamayı ${eskiSahibi} işaretledi. Sadece ${eskiSahibi} kaldırabilir.`,'hata'); return;
  }
  const r=await apiFetch('PUT','api/siparisler.php',{id:sipId,adimlar:{[stepId]:!eskiVal}});
  if(r.hata){ bil(r.hata,'hata'); return; }
  // Lokal güncelle
  if(!sip.adimlar) sip.adimlar={};
  sip.adimlar[stepId]=!eskiVal;
  if(!sip.adim_kullanici) sip.adim_kullanici={};
  sip.adim_kullanici[stepId]=!eskiVal?SESS.kadi:null;
  renderKart(sipId);
  bil(!eskiVal?'✓ Tamamlandı':'↩ Geri alındı');
}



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

function progressHtml(o, steps){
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
    <div class="progress-wrap ${cls}">
      <div class="progress-top">
        <span>İlerleme</span>
        <span class="progress-percent">${tamam}/${toplam} · %${yuzde}</span>
      </div>
      <div class="progress-track">
        <div class="progress-fill" style="width:${yuzde}%"></div>
      </div>
    </div>
  `;
}

function renderKart(sipId){
  const sip=siparisler.find(x=>x.id==sipId); if(!sip) return;
  const el=document.querySelector('[data-kart-id="'+sipId+'"]'); if(!el) return;
  el.outerHTML=kartHtml(sip);
}

function notDegis(id,val){
  const s=siparisler.find(x=>x.id==id); if(!s) return;
  s._notGeçici=val;
  const ta=document.querySelector('.not-textarea[data-id="'+id+'"]');
  if(ta) ta.classList.toggle('dolu',!!(val&&val.trim()));
  clearTimeout(misT[id]);
  misT[id]=setTimeout(async()=>{ await apiFetch('PUT','api/siparisler.php',{id,notlar:val}); },900);
}

// Durum onay sistemi
async function durumDegisIste(sipId, durumId){
  const dur=getDurum(durumId);
  if(dur&&dur.listeden_dus){
    dBkl={sipId,durumId};
    document.getElementById('dmodal').style.display='flex'; return;
  }
  await apiFetch('PUT','api/siparisler.php',{id:sipId,durum_id:parseInt(durumId)});
  const s=siparisler.find(x=>x.id==sipId); if(s){ s.durum_id=durumId; renderKart(sipId); }
}
function dIptal(){ document.getElementById('dmodal').style.display='none'; dBkl=null; yukle(); }
async function dOnayla(){
  if(!dBkl) return;
  document.getElementById('dmodal').style.display='none';
  await apiFetch('PUT','api/siparisler.php',{id:dBkl.sipId,durum_id:parseInt(dBkl.durumId)});
  dBkl=null; yukle();
}

function gIste(id,sn,ma){
  gBkl=id;
  document.getElementById('gmodal-txt').textContent=`${sn} — ${ma} siparişi teslim edildi olarak işaretlenecek ve ana listeden kalkacak. Devam etmek istiyor musunuz?`;
  document.getElementById('gmodal').style.display='flex';
}
function gIptal(){ document.getElementById('gmodal').style.display='none'; gBkl=null; }
async function gOnayla(){
  if(!gBkl) return;
  document.getElementById('gmodal').style.display='none';
  await apiFetch('PUT','api/siparisler.php',{id:gBkl,gonder_onayli:true});
  siparisler=siparisler.filter(x=>x.id!=gBkl); gBkl=null;
  render(); bil('✓ Gönderilenler arşivine taşındı');
}

function kartHtml(o){
  const sablon=getSablon(o.urun_tipi);
  const steps=sablon?sablon.asamalar:[];
  const ad=o.adimlar||{}, ak=o.adim_kullanici||{};
  const durum=getDurum(o.durum_id);
  const hasUyari=o.uyari_notu&&o.uyari_notu.trim();
  const hasNot=o.notlar&&o.notlar.trim();
  const det=parseDetay(o.detaylar);

  const stepsHtml=steps.map(st=>{
    const done=!!ad[st.id], kim=done&&ak[st.id]?ak[st.id]:'';
    const kilitli=done&&kim&&kim!==SESS.kadi;
    return `<button class="asama-btn" onclick="adimToggle(${o.id},'${st.id}')">
      <div class="asama-daire ${done?'bitti':''} ${kilitli?'kilitli':''}">
        <span class="asama-ikon">${st.icon}</span>
      </div>
      <div class="asama-label">${st.label}</div>
      <div class="asama-kim">${kim||'&nbsp;'}</div>
    </button>`;
  }).join('');

  const notVal=(o._notGeçici!==undefined?o._notGeçici:(o.notlar||'')).replace(/"/g,'&quot;');
  const notDolu=notVal&&notVal.trim()?'dolu':'';

  const durumOpts=durumlar.map(d=>`<option value="${d.id}" ${o.durum_id==d.id?'selected':''}>${d.ikon} ${d.ad}</option>`).join('');
  const durumBadge=durum?`<span class="dur-chip" style="background:${durum.renk}18;color:${durum.renk}">${durum.ikon} ${durum.ad}</span>`:'';

  const oncCls=o.oncelik||'normal';
  const oncRenk=o.oncelik==='cok_acil'?'#ff1010':o.oncelik==='acil'?'var(--red)':o.oncelik==='oncelikli'?'var(--blu)':'var(--t3)';
  const oncLabel={normal:'Normal',oncelikli:'Öncelikli',acil:'🔴 Acil',cok_acil:'⚡ Çok Acil'}[o.oncelik]||'';

  const gonderBtn=yetkiVar('gonderi_onayla')&&durum&&durum.id==3?
    `<button class="btn-gonder" onclick="gIste(${o.id},${esc(JSON.stringify(String(o.siparis_no)))},${esc(JSON.stringify(o.musteri_adi||''))})">📦 Gönderildi Olarak İşaretle →</button>`:'';

  const geciken=siparisGecikenMi(o);
  const beklemede=siparisBeklemedeMi(o);
  const cokGeciken=siparisCokGecikenMi(o);
  return `<div class="kart ${geciken?'geciken':''} ${beklemede?'beklemede':''} ${cokGeciken?'cok-geciken':''}" data-kart-id="${o.id}">
    <div class="kart-serit ${beklemede?'beklemede':(geciken?'geciken':oncCls)}"></div>
    <div class="kart-ic">
      <div class="musteri-kucuk">${esc(o.musteri_adi||'')} · ${esc(o.siparis_no)}</div><button class="detay-bilgi-btn ${siparisBilgiEksikMi(o)?'eksik':''}" onclick="siparisBilgiModalAc(${o.id})">📇 Bilgiler</button><button class="wa-bul-btn" onclick="kyWaBulKopyala(${o.id})">📋 WA’da Bul</button>
      ${det.ciftIsim?`<div class="cift-isimleri">${esc(det.ciftIsim)}</div>`:''}
      ${det.tarih?`<div class="tarih-alani">📅 ${esc(det.tarih)}</div>`:''}
      ${beklemedeBadge(o)}
      ${gecikenBadge(o)}
      <div class="meta-row">
        <span class="urun-chip">${esc(o.urun_tipi)}</span>
        <span class="onc-chip" style="background:${oncRenk}15;color:${oncRenk}">${oncLabel}</span>
        ${durumBadge}
        ${det.diger?`<span style="font-size:12px;color:var(--t3)">${esc(det.diger)}</span>`:''}
      </div>
      ${hasUyari?`<div class="uyari-kutu">
        <span class="uyari-ikon">⚠️</span>
        <div class="uyari-ic">
          <div class="uyari-baslik">Önemli Uyarı</div>
          <div class="uyari-yazi">${esc(o.uyari_notu)}</div>
        </div>
      </div>`:''}
      ${hasNot?`<div class="notlar-kutu">
        <div class="notlar-baslik">📋 Sipariş Notları</div>
        <div class="notlar-yazi">${(o.notlar||'').replace(/</g,'&lt;').replace(/>/g,'&gt;')}</div>
      </div>`:''}
      <div class="asamalar-baslik">Üretim Aşamaları</div>
      <div class="asamalar">${stepsHtml}</div>
      ${gonderBtn}
      <div class="not-wrap">
        <label class="not-label">📝 Not / Yapılacaklar</label>
        <textarea
          class="not-textarea ${notDolu}"
          data-id="${o.id}"
          autocomplete="nope"
          autocorrect="off"
          spellcheck="false"
          data-form-type="other"
          data-lpignore="true"
          data-1p-ignore
          name="not_alani_${o.id}"
          placeholder="Örn:&#10;- Cam kutu gold olacak&#10;- Etiket kodu: 23&#10;- Tarih eklenmeyecek"
          oninput="notDegis(${o.id},this.value)"
        >${notVal}</textarea>
      </div>
    </div>
  </div>`;
}


function kyPersonelAramaMetni(o){
  let det='';
  try{
    const p=parseDetay(o.detaylar||'');
    det=(p.ciftIsim||'')+' '+(p.tarih||'')+' '+(p.diger||'');
  }catch(e){}
  return [
    o.siparis_no,
    o.musteri_adi,
    o.alici_adi,
    o.urun_tipi,
    o.detaylar,
    det,
    o.notlar,
    o.uyari_notu,
    o.telefon,
    o.adres,
    o.web_siparis_no
  ].join(' ').toLocaleLowerCase('tr-TR');
}
function kyPersonelAramaSorgu(){
  const i=document.getElementById('ky-personel-live-search');
  return i ? String(i.value||'').toLocaleLowerCase('tr-TR').trim() : '';
}

function render(){
  const el=document.getElementById('list');
  const q=kyPersonelAramaSorgu();
  let arr=siparisler;
  if(q){
    arr=siparisler.filter(o=>kyPersonelAramaMetni(o).includes(q));
  }
  if(!arr.length){
    el.innerHTML='<div class="yukluyor">sipariş bulunamadı</div>';
    return;
  }

  /*
    KY HOME akıllı render:
    Görsel galerileri HTML olarak kopyalamak yerine gerçek DOM node olarak
    koruyoruz. Böylece img elementleri yeniden oluşmaz, thumbnail blink ciddi
    şekilde azalır.
  */
  const eskiGaleriler = {};
  el.querySelectorAll('.kart[data-kart-id]').forEach(k=>{
    const id = k.getAttribute('data-kart-id');
    const gal = k.querySelector('.pga-galeri');
    if(id && gal){
      eskiGaleriler[String(id)] = gal;
    }
  });

  const mevcutKaydirma = el.scrollTop || 0;
  el.innerHTML = arr.map(kartHtml).join('');

  Object.keys(eskiGaleriler).forEach(id=>{
    const kart = el.querySelector('.kart[data-kart-id="'+id+'"]');
    if(!kart) return;
    if(kart.querySelector('.pga-galeri')) return;
    const hedef = kart.querySelector('.asamalar-baslik') || kart.querySelector('.not-wrap') || kart.querySelector('.kart-ic');
    if(hedef){
      hedef.insertAdjacentElement('beforebegin', eskiGaleriler[id]);
    }
  });

  try{ el.scrollTop = mevcutKaydirma; }catch(e){}
}

function setF(f,btn){
  filtre=f;
  document.querySelectorAll('.fb').forEach(b=>b.classList.remove('ak'));
  btn.classList.add('ak');
  yukle();
}

// Yenileme kontrolü — not alanı fokuslanınca durur
let yenilemeAktif = true;
let yenilemeTimer = null;

function yenilemeBaslat() {
  if (yenilemeTimer) clearInterval(yenilemeTimer);
  yenilemeTimer = setInterval(() => {
    if (yenilemeAktif) yukle();
  }, 3000);
}

// Not alanı focus/blur eventi — delegasyon ile
document.addEventListener('focusin', e => {
  if (e.target && e.target.classList.contains('not-textarea')) {
    yenilemeAktif = false;
  }
});
document.addEventListener('focusout', e => {
  if (e.target && e.target.classList.contains('not-textarea')) {
    // Blur olunca notu kaydet (debounce zaten var), yenilemeyi geri aç
    yenilemeAktif = true;
  }
});

/* === KY HOME: Personel Görsel Önizleme - sadece görüntüleme plugin === */
let pgaCache = {};
let pgaZoomLevel = 1;
let pgaPanX = 0;
let pgaPanY = 0;
let pgaPinchStart = 0;
let pgaDragStart = null;
function pgaEscape(v){
  return String(v||'').replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});
}
function pgaBaslik(o){
  try{
    const p=parseDetay(o.detaylar||'');
    return [p.ciftIsim||o.musteri_adi||'',p.tarih||'',o.siparis_no||''].filter(Boolean).join(' - ')||'Sipariş Görseli';
  }catch(e){
    return [o.musteri_adi||'',o.siparis_no||''].filter(Boolean).join(' - ')||'Sipariş Görseli';
  }
}
async function pgaYukle(ozelIds){
  const arr=Array.isArray(siparisler)?siparisler:[];
  const ids=(ozelIds&&ozelIds.length?ozelIds:arr.map(o=>o.id)).filter(Boolean);
  if(!ids.length)return;
  try{
    const r=await fetch('api/siparis_gorselleri.php?ids='+encodeURIComponent(ids.join(',')),{credentials:'same-origin'});
    const data=await r.json();
    if(!data||data.hata)return;
    pgaCache=Object.assign({},pgaCache,data);
    ids.forEach(id=>pgaKartaBas(id,data[String(id)]||data[id]||[]));
  }catch(e){console.warn('Personel görselleri yüklenemedi',e);}
}
function pgaKartaBas(id,items){
  const kart=document.querySelector('.kart[data-kart-id="'+id+'"]');
  if(!kart)return;

  const mevcut=kart.querySelector('.pga-galeri');
  const liste=Array.isArray(items)?items:[];
  const imza=liste.map(g=>String(g.id||'')+':'+String(g.dosya_yolu||'')).join('|');

  if(!liste.length){
    if(mevcut) mevcut.remove();
    return;
  }

  // Gerçek thumbnail koruma:
  // Aynı imza varsa DOM'a hiç dokunma. Böylece img src yeniden yüklenmez, blink kesilir.
  if(mevcut && mevcut.dataset.pgaSig===imza){
    return;
  }

  // Eğer galeri var ama yalnızca not gibi görünmeyen veri değiştiyse,
  // mevcut img etiketlerini koruyarak sadece cache'i güncelle.
  if(mevcut){
    const eskiSrc = Array.from(mevcut.querySelectorAll('img.pga-thumb')).map(img=>img.getAttribute('src')||'').join('|');
    const yeniSrc = liste.map(g=>String(g.dosya_yolu||'')).join('|');
    if(eskiSrc===yeniSrc){
      mevcut.dataset.pgaSig=imza;
      return;
    }
  }

  const hedef=kart.querySelector('.asamalar-baslik')||kart.querySelector('.not-wrap')||kart.querySelector('.kart-ic');
  if(!hedef)return;

  const yeni=document.createElement('div');
  yeni.className='pga-galeri';
  yeni.dataset.pgaId=String(id);
  yeni.dataset.pgaSig=imza;

  liste.forEach((g,i)=>{
    const img=document.createElement('img');
    img.className='pga-thumb';
    img.loading='lazy';
    img.decoding='async';
    img.src=String(g.dosya_yolu||'');
    img.alt='Görsel';
    img.onclick=function(ev){ev.stopPropagation();pgaAc(id,i);};
    yeni.appendChild(img);
  });

  if(mevcut){
    mevcut.replaceWith(yeni);
  }else{
    hedef.insertAdjacentElement('beforebegin',yeni);
  }
}
function pgaAc(id,idx){
  const items=pgaCache[String(id)]||pgaCache[id]||[];
  if(!items.length)return;
  const g=items[idx]||items[0];
  const o=(siparisler||[]).find(x=>String(x.id)===String(id))||{};
  const box=document.getElementById('pga-lightbox'),img=document.getElementById('pga-img'),title=document.getElementById('pga-title'),note=document.getElementById('pga-note');
  if(!box||!img||!title||!note)return;
  pgaZoomLevel=1; pgaPanX=0; pgaPanY=0; pgaPinchStart=0; pgaDragStart=null;
  img.src=g.dosya_yolu;
  pgaApplyTransform();
  title.textContent=pgaBaslik(o)+' • Görsel '+(idx+1)+'/'+items.length;
  const nt=g.not_metni||'';
  if(nt){note.style.display='block';note.innerHTML='<b>📌 ÖNEMLİ NOT</b>'+pgaEscape(nt);}else{note.style.display='none';note.innerHTML='';}
  box.classList.add('ak');
  document.body.style.overflow='hidden';
}
function pgaKapat(){
  const box=document.getElementById('pga-lightbox');
  const img=document.getElementById('pga-img');
  if(box) box.classList.remove('ak');
  if(img){ img.src=''; img.style.transform='scale(1)'; }
  pgaZoomLevel=1; pgaPanX=0; pgaPanY=0; pgaPinchStart=0; pgaDragStart=null;
  document.body.style.overflow='';
}
function pgaKapatDis(e){
  if(e && e.target && e.target.id==='pga-lightbox') pgaKapat();
}
function pgaApplyTransform(){
  const img=document.getElementById('pga-img');
  if(!img)return;
  if(pgaZoomLevel<=1.01){pgaZoomLevel=1;pgaPanX=0;pgaPanY=0;}
  img.style.transform='translate('+pgaPanX+'px,'+pgaPanY+'px) scale('+pgaZoomLevel+')';
}
function pgaZoom(delta){
  pgaZoomLevel=Math.max(1,Math.min(5,pgaZoomLevel+delta));
  pgaApplyTransform();
}
function pgaZoomReset(){pgaZoomLevel=1;pgaPanX=0;pgaPanY=0;pgaApplyTransform();}
(function(){
  const once=function(){
    const wrap=document.getElementById('pga-img-wrap');
    if(wrap&&!wrap.dataset.pgaReady){
      wrap.dataset.pgaReady='1';
      wrap.addEventListener('wheel',function(e){
        if(!document.getElementById('pga-lightbox')?.classList.contains('ak'))return;
        e.preventDefault();
        pgaZoom(e.deltaY<0?.28:-.28);
      },{passive:false});
      wrap.addEventListener('touchstart',function(e){
        if(!document.getElementById('pga-lightbox')?.classList.contains('ak'))return;
        if(e.touches&&e.touches.length===2){
          e.preventDefault();
          const dx=e.touches[0].clientX-e.touches[1].clientX,dy=e.touches[0].clientY-e.touches[1].clientY;
          pgaPinchStart=Math.hypot(dx,dy);
          pgaDragStart=null;
        }else if(e.touches&&e.touches.length===1&&pgaZoomLevel>1){
          e.preventDefault();
          pgaDragStart={x:e.touches[0].clientX,y:e.touches[0].clientY,panX:pgaPanX,panY:pgaPanY};
        }
      },{passive:false});
      wrap.addEventListener('touchmove',function(e){
        if(!document.getElementById('pga-lightbox')?.classList.contains('ak'))return;
        if(e.touches&&e.touches.length===2&&pgaPinchStart){
          e.preventDefault();
          const dx=e.touches[0].clientX-e.touches[1].clientX,dy=e.touches[0].clientY-e.touches[1].clientY;
          const now=Math.hypot(dx,dy);
          const fark=(now-pgaPinchStart)/210;
          pgaZoom(fark);
          pgaPinchStart=now;
        }else if(e.touches&&e.touches.length===1&&pgaDragStart&&pgaZoomLevel>1){
          e.preventDefault();
          pgaPanX=pgaDragStart.panX+(e.touches[0].clientX-pgaDragStart.x);
          pgaPanY=pgaDragStart.panY+(e.touches[0].clientY-pgaDragStart.y);
          pgaApplyTransform();
        }
      },{passive:false});
      wrap.addEventListener('touchend',function(e){
        if(!e.touches||e.touches.length===0){pgaPinchStart=0;pgaDragStart=null;}
      },{passive:true});
    }
  };
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',once);else once();
  let pgaDebounceTimer=null;
  function pgaDebounced(ids){
    clearTimeout(pgaDebounceTimer);
    pgaDebounceTimer=setTimeout(()=>pgaYukle(ids),420);
  }
  if(typeof render==='function'){
    const eskiRender=render;
    render=function(){eskiRender();pgaDebounced();};
  }
  if(typeof renderKart==='function'){
    const eskiRenderKart=renderKart;
    renderKart=function(sipId){eskiRenderKart(sipId);pgaDebounced([sipId]);};
  }
})();


yenilemeBaslat();
init();

document.addEventListener('DOMContentLoaded',function(){
  const i=document.getElementById('ky-personel-live-search');
  if(i){
    i.value='';
    i.addEventListener('input',render);
  }
});

</script>

<div class="overlay" id="bilgi-modal" style="display:none">
  <div class="modal" style="max-width:560px">
    <h2 id="bilgi-modal-title">Teslimat / WhatsApp Bilgileri</h2>
    <div class="bilgi-modal-grid">
      <div class="bilgi-line">
        <div class="bilgi-label">Alıcı Adı</div>
        <div class="bilgi-value" id="bilgi-alici">—</div>
      </div>
      <div class="bilgi-line">
        <div class="bilgi-label">Telefon</div>
        <div class="bilgi-value" id="bilgi-telefon">—</div>
      </div>
      <div class="bilgi-line">
        <div class="bilgi-label">Adres</div>
        <div class="bilgi-value" id="bilgi-adres">—</div>
      </div>
      <div class="bilgi-line">
        <div class="bilgi-label">Web Sipariş No</div>
        <div class="bilgi-value" id="bilgi-webno">—</div>
      </div>
      <div class="bilgi-line">
        <div class="bilgi-label">WhatsApp Ham Mesaj</div>
        <div class="bilgi-value" id="bilgi-wa">—</div>
      </div>
    </div>
    <div class="bilgi-actions">
      <button class="bilgi-mini-btn" id="bilgi-wa-kopyala">📋 WA’da Bul Metnini Kopyala</button>
      <button class="bilgi-mini-btn" id="bilgi-telefon-kopyala">📞 Telefonu Kopyala</button>
      <button class="bilgi-mini-btn" id="bilgi-adres-kopyala">📍 Adresi Kopyala</button>
    </div>
    <div class="modal-btns">
      <button class="btn-iptl" onclick="siparisBilgiModalKapat()">Kapat</button>
    </div>
  </div>
</div>

<!-- KY HOME: Personel Görsel Lightbox -->
<div class="pga-overlay" id="pga-lightbox" onclick="pgaKapatDis(event)">
  <div class="pga-box">
    <div class="pga-head">
      <div class="pga-title" id="pga-title">Sipariş Görseli</div>
      <button type="button" class="pga-close" onclick="event.stopPropagation();pgaKapat()">Kapat</button>
    </div>
    <div class="pga-img-wrap" id="pga-img-wrap">
      <img id="pga-img" src="" alt="Sipariş görseli">
    </div>
    <div class="pga-note" id="pga-note"></div>
  </div>
</div>

</body>
</html>
