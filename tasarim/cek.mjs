// Taslak ekran görüntüleri: node tasarim/cek.mjs [dosya-adı-süzgeci]
// playwright(-core): npx önbelleği ya da PW ortam değişkeni (node_modules klasörü).
import { createRequire } from 'node:module';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const kok = path.dirname(fileURLToPath(import.meta.url));
const adaylar = [process.env.PW].filter(Boolean);
const npx = path.join(os.homedir(), 'AppData/Local/npm-cache/_npx');
if (fs.existsSync(npx)) for (const d of fs.readdirSync(npx)) adaylar.push(path.join(npx, d, 'node_modules'));
let pw = null;
for (const c of adaylar) {
  for (const m of ['playwright', 'playwright-core']) {
    try { pw = createRequire(path.join(c, 'x.js'))(m); break; } catch {}
  }
  if (pw) break;
}
if (!pw) { console.error('playwright bulunamadı (npx playwright --version)'); process.exit(1); }

const isler = [
  ['admin-masaustu', 1440, 900, false],
  ['admin-telefon', 390, 844, true],
  ['monitor', 1920, 1080, false],
  ['personel-telefon', 390, 844, true],
];
const suz = process.argv[2] || '';
const tarayici = await pw.chromium.launch();
for (const [ad, w, h, mobil] of isler) {
  if (suz && !ad.includes(suz)) continue;
  const ctx = await tarayici.newContext({ viewport: { width: w, height: h }, deviceScaleFactor: mobil ? 2 : 1, isMobile: mobil, hasTouch: mobil });
  const p = await ctx.newPage();
  await p.goto(pathToFileURL(path.join(kok, ad + '.html')).href);
  await p.waitForTimeout(150);
  const sw = await p.evaluate(() => document.documentElement.scrollWidth);
  await p.screenshot({ path: path.join(kok, 'ekran', ad + '.png') });
  await p.addStyleTag({ content: '.alt-cubuk{position:static!important}body{padding-bottom:0!important}' });
  await p.screenshot({ path: path.join(kok, 'ekran', ad + '-tam.png'), fullPage: true });
  console.log(ad, w + 'x' + h, 'scrollWidth=' + sw);
  await ctx.close();
}
await tarayici.close();
