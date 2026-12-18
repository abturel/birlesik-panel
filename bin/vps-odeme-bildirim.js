#!/usr/bin/env node
'use strict';
/**
 * Odeme bildirimi gonderici — VPS (Ahmet, 18.12.2026). Cron: ~/.local/bin/kypanel-bildirim-tetik.sh (15 dakikada bir).
 *  1) kypanel'in SALT OKUNUR ucundan (icerik/odeme-bildirim-veri.php, X-Tetik-Anahtar) bugunku ozet + ayri mesajlari alir.
 *  2) Masaustu panelin MEVCUT Telegram botuyla gonderir: token + chatId masaustu panel kasasindan (lib/kasa.js) YALNIZ OKUNUR,
 *     hicbir yere yazilmaz/loglanmaz. Bot token'i canli hostinge hic gitmez.
 *  3) Tekrar gondermez: gonderilen anahtarlar ~/.local/state/birlesik-dev/odeme-bildirim.json'da (120 gun).
 *  Ozet: Istanbul saatiyle kypanel Ayarlar > Bildirimler'deki saat (varsayilan 09:00; ODEME_BILDIRIM_SAAT ortam degiskeni onceliklidir) sonrasi, gunde bir. Masaustu panelde "odeme" bildirim turu kapaliysa hic gondermez.
 *  Cikti yalniz sayilar (log'a tedarikci/odeme bilgisi yazilmaz). Secenekler: --kuru (gondermeden metinleri ekrana bas), --saatsiz (saat beklemez).
 */
const fs = require('fs');
const path = require('path');
const EV = process.env.HOME;
const A = {
  url: process.env.KYPANEL_ODEME_URL || 'https://burakturel.com/kypanel/icerik/odeme-bildirim-veri.php',
  anahtar: process.env.KYPANEL_TETIK_DOSYA || path.join(EV, '.config/birlesik-dev/kypanel-tetik.txt'),
  durum: process.env.ODEME_BILDIRIM_DURUM || path.join(EV, '.local/state/birlesik-dev/odeme-bildirim.json'),
  panel: process.env.MASAUSTU_PANEL_DIZIN || path.join(EV, 'projeler/masaustu-panel'),
  kasa: process.env.PANEL_KASA_DOSYASI || path.join(EV, '.config/masaustu-panel/kasa.json'),
  kasaAnahtar: process.env.PANEL_KASA_ANAHTARI || path.join(EV, '.config/masaustu-panel/kasa.anahtar'),
  tg: process.env.PANEL_TELEGRAM_API || 'https://api.telegram.org',
  saat: process.env.ODEME_BILDIRIM_SAAT || '', // bos: kypanel Ayarlar > Bildirimler'deki saat (uc yanitinda 'saat'), o da yoksa 09:00
  enCok: 15,
};
const kuru = process.argv.includes('--kuru');
const saatsiz = process.argv.includes('--saatsiz');
const bekle = (ms) => new Promise((r) => setTimeout(r, ms));
const cik = (o, kod = 0) => { console.log(JSON.stringify(o)); process.exit(kod); };

function istanbulSaat() {
  return new Intl.DateTimeFormat('en-GB', { timeZone: 'Europe/Istanbul', hour: '2-digit', minute: '2-digit', hour12: false }).format(new Date());
}
function durumOku() {
  try { const d = JSON.parse(fs.readFileSync(A.durum, 'utf8')); return d && typeof d.gonderilen === 'object' ? d : { gonderilen: {} }; } catch { return { gonderilen: {} }; }
}
function durumYaz(d) {
  const sinir = Date.now() - 120 * 864e5;
  for (const [k, t] of Object.entries(d.gonderilen)) if (Date.parse(t) < sinir) delete d.gonderilen[k];
  fs.mkdirSync(path.dirname(A.durum), { recursive: true, mode: 0o700 });
  fs.writeFileSync(A.durum + '.tmp', JSON.stringify(d), { mode: 0o600 });
  fs.renameSync(A.durum + '.tmp', A.durum);
}
function bot() {
  const kasa = require(path.join(A.panel, 'lib/kasa')).olustur({ dosya: A.kasa, anahtarDosyasi: A.kasaAnahtar });
  const a = kasa.al('telegram'); // yalniz okuma; kasa.koy/sil cagrilmaz
  if (!a || !a.token || !a.chatId) return null;
  const turAcik = !a.turSurum || !Array.isArray(a.turler) || a.turler.includes('odeme');
  return { token: a.token, chatId: a.chatId, turAcik };
}
async function gonder(b, metin) {
  let r;
  try {
    r = await fetch(`${A.tg}/bot${b.token}/sendMessage`, { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ chat_id: b.chatId, text: String(metin).slice(0, 3900), disable_web_page_preview: true }), signal: AbortSignal.timeout(20000) });
  } catch { throw new Error('telegram_erisilemedi'); }
  let j = {}; try { j = await r.json(); } catch { /* bos */ }
  if (!j.ok) throw new Error(`telegram_${r.status}`); // aciklama/tokene yer verilmez
}

(async () => {
  if (!saatsiz && A.saat && istanbulSaat() < A.saat) cik({ durum: 'saat_gelmedi' });
  let anahtar;
  try { anahtar = fs.readFileSync(A.anahtar, 'utf8').trim(); } catch { cik({ durum: 'anahtar_yok' }, 1); }
  let v;
  try {
    const r = await fetch(A.url, { method: 'POST', headers: { 'X-Tetik-Anahtar': anahtar }, signal: AbortSignal.timeout(60000) });
    if (!r.ok) cik({ durum: 'uc_hata', http: r.status }, 1);
    v = await r.json();
  } catch { cik({ durum: 'uc_erisilemedi' }, 1); }
  if (!v || !v.ok || !v.ozet) cik({ durum: 'uc_gecersiz' }, 1);
  const saat = A.saat || (/^\d\d:\d\d$/.test(v.saat || '') ? v.saat : '09:00');
  if (!saatsiz && istanbulSaat() < saat) cik({ durum: 'saat_gelmedi', saat });
  const liste = [v.ozet, ...(v.ayri || [])];
  const d = durumOku();
  const bekleyen = liste.filter((m) => m && m.anahtar && !d.gonderilen[m.anahtar]).slice(0, A.enCok);
  if (kuru) { for (const m of bekleyen) console.log(`--- ${m.anahtar}\n${m.metin}`); cik({ durum: 'kuru', kalem: v.kalem, bekleyen: bekleyen.length }); }
  if (!bekleyen.length) cik({ durum: 'ok', kalem: v.kalem, gonderilen: 0 });
  let b;
  try { b = bot(); } catch { cik({ durum: 'kasa_okunamadi' }, 1); }
  if (!b) cik({ durum: 'bot_bagli_degil' }, 1);
  if (!b.turAcik) cik({ durum: 'odeme_turu_kapali' });
  let n = 0;
  for (const m of bekleyen) {
    try { await gonder(b, m.metin); } catch (e) { durumYaz(d); cik({ durum: 'gonderim_hata', hata: e.message, gonderilen: n }, 1); }
    d.gonderilen[m.anahtar] = new Date().toISOString(); n++;
    durumYaz(d); // her mesajdan sonra: yarida kesilirse tekrar gitmesin
    await bekle(400);
  }
  cik({ durum: 'ok', kalem: v.kalem, gonderilen: n });
})();
