// Hirdetésképek készítése. node keszit.mjs <tiszta képek mappája> <célmappa>   – a szövegeket lent lehet átírni
import { createRequire } from 'module'; import { fileURLToPath, pathToFileURL } from 'url'; import path from 'path'; import fs from 'fs';
const { chromium } = createRequire(import.meta.url)('playwright'), [be, ki] = process.argv.slice(2).map(x => path.resolve(x)), H = path.dirname(fileURLToPath(import.meta.url));
const M = { '1x1': [1080, 1080], '4x5': [1080, 1350], '9x16': [1080, 1920], szeles: [1200, 628] };
const HIRD = [
	['boltiv', ['1x1', '4x5', '9x16'], 'Bőrtáskák magyar műhelyből', 'Kézzel szabva, viaszolt cérnával varrva.', 'Megnézem'],
	['lebeg', ['1x1', '4x5', '9x16', 'szeles'], 'Táska, pénztárca, öv. Egy műhelyből.', '', 'Irány a bolt'],
	['apro', ['1x1'], 'Ajándék, monogrammal', 'Pénztárca, kártyatartó, öv.', '']];
const b = await chromium.launch(); fs.mkdirSync(ki, { recursive: true });
for (const [n, F, cim, alcim, gomb] of HIRD) for (const f of F) { const kep = `${be}/${n}-${f}.jpg`; if (!fs.existsSync(kep)) { console.log('hiányzik:', kep); continue; }
	const p = await b.newPage({ viewport: { width: M[f][0], height: M[f][1] } }); await p.goto(pathToFileURL(H + '/hirdetes.html') + '?' + new URLSearchParams({ f, cim, alcim, gomb: n === 'lebeg' && f === '1x1' ? '' : gomb, le: n === 'lebeg' && f !== 'szeles' ? (f === '1x1' ? 5 : 8) : 0, kep: pathToFileURL(kep) })); await p.evaluate(() => document.fonts.ready); await p.waitForTimeout(150); await p.screenshot({ path: `${ki}/${n}-${f}.png` }); await p.close(); }
await b.close();
