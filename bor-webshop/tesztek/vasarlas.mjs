// Végponttól végpontig próba. Futtatás: ALAP=http://127.0.0.1:8080 KEPEK=./kepek node vasarlas.mjs
import { createRequire } from 'module'; const { chromium } = createRequire(import.meta.url)('playwright');
const A = process.env.ALAP || 'http://127.0.0.1:8080', K = process.env.KEPEK;
let hiba = 0; const ok = (f, n) => { console.log(f ? '  OK ' : 'HIBA ', n); if (!f) hiba++; };
const b = await chromium.launch(); const kulso = new Set();
const uj = async (o = {}) => { const c = await b.newContext({ viewport: { width: 1360, height: 860 }, locale: 'hu-HU', ...o }); const p = await c.newPage(); p.setDefaultTimeout(15000);
  p.on('request', r => { const h = new URL(r.url()); if (h.protocol.startsWith('http') && !A.includes(h.host)) kulso.add(h.host); }); p.on('pageerror', e => { ok(false, 'JS-hiba: ' + e.message); }); return p; };
const kep = (p, n, full) => K ? p.screenshot({ path: `${K}/${n}.png`, fullPage: !!full }) : 0;
const bank = async p => { try { await p.waitForURL(/sz-demo-bank/, { timeout: 9000 }); } catch (e) { await kep(p, 'hiba', true); console.log('Pénztár hibaüzenet:', await p.locator('.woocommerce-error').allTextContents()); throw e; } };
const var_ = async p => { await p.waitForFunction(() => !document.querySelector('.blockUI')); };
const cim = async (p, email, ceg) => { await p.fill('#billing_email', email); await p.fill('#billing_last_name', 'Próba'); await p.fill('#billing_first_name', 'Anna'); await p.fill('#billing_postcode', '1052'); await p.fill('#billing_city', 'Budapest'); await p.fill('#billing_address_1', 'Kossuth Lajos utca 12.'); await p.fill('#billing_phone', '+36 30 123 4567'); if (ceg) { await p.fill('#billing_company', 'Próba Kft.'); await p.fill('#billing_adoszam', ceg); } await p.waitForTimeout(1200); await var_(p); };

console.log('1. Sütik'); let p = await uj(); await p.goto(A + '/'); await p.waitForTimeout(800); await kep(p, 'kezdo-suti');
ok(await p.isVisible('#sz-suti'), 'sütisáv megjelenik'); ok(!(await p.context().cookies()).some(c => /_ga|_fb/.test(c.name)), 'döntés előtt nincs mérősüti');
await p.click('[data-suti=nem]'); await p.reload(); ok(!(await p.isVisible('#sz-suti')), 'elutasítás megjegyezve'); await kep(p, 'kezdo', true);
await p.click('.lab [data-suti=nyit]'); ok(await p.isVisible('#sz-suti-stat'), 'lábléc: beállítás újranyitható'); await p.click('[data-suti=nem]');
await p.goto(A + '/bolt/'); await kep(p, 'bolt', true);

console.log('2. Vendég vásárlás monogrammal, demó kártyával'); await p.goto(A + '/termek/zselic-nyeregtaska/'); await kep(p, 'termek');
await p.click('.szin-valaszto button[data-ertek=bordo]'); await p.fill('#sz_monogram', 'pa'); await p.waitForTimeout(500);
await p.click('.single_add_to_cart_button'); await p.waitForLoadState(); ok((await p.textContent('.kosar-db')).trim() === '1', 'kosárban 1 termék');
await p.goto(A + '/kosar/'); const kt = await p.textContent('main'); ok(/PA \(egyedi/.test(kt) && /67.400/.test(kt), 'monogram és felár (64 900 + 2 500) a kosárban'); await kep(p, 'kosar', true);
await p.goto(A + '/penztar/'); await cim(p, 'vendeg@example.com', '12345678-1-42'); await kep(p, 'penztar', true);
ok((await p.textContent('#place_order')).includes('Megrendelés fizetési kötelezettséggel'), 'kötelező gombfelirat'); ok(!(await p.isChecked('#terms')) && !(await p.isChecked('#sz_hirlevel')), 'ÁSZF és hírlevél nincs előre bepipálva');
ok(/27|ÁFA/.test(await p.textContent('.order-total')), 'áfa kimutatva');
await p.click('#place_order'); await p.waitForSelector('.woocommerce-error'); const h = await p.textContent('.woocommerce-error'); ok(/adószám hibás/.test(h), 'hibás adószám elutasítva'); ok(/ÁSZF|feltétel|elfogad/i.test(h), 'ÁSZF nélkül nem rendelhető');
await p.fill('#billing_adoszam', '10773381-2-44'); await p.check('#terms'); await p.click('#payment_method_sz_demo_kartya', { force: true }); await p.waitForTimeout(1200); await var_(p);
await p.click('#place_order'); await bank(p); await kep(p, 'bank'); await p.click('button[value=nem]'); await p.waitForLoadState(); ok(/elutasította/.test(await p.textContent('body')), 'elutasított fizetés kezelve');
const ujra = p.url(); await p.goto(ujra); await p.click('#payment_method_sz_demo_kartya', { force: true }).catch(() => {}); const t = await p.$('#terms'); if (t) await t.check(); await p.click('#place_order'); await bank(p); await p.click('button[value=ok]'); await p.waitForLoadState();
ok(/order-received|rendeles/.test(p.url()) && /Próba/.test(await p.textContent('main')), 'sikeres fizetés, visszaigazoló oldal'); await kep(p, 'koszonjuk', true); const rsz = p.url().match(/received\/(\d+)|(\d+)\/\?key/); const n = rsz && (rsz[1] || rsz[2]); 

console.log('3. Online elállás'); await p.goto(A + '/elallas/'); await p.fill('#el_nev', 'Próba Anna'); await p.fill('#el_email', 'vendeg@example.com'); await p.fill('#el_rendeles', String(n)); await p.click('.sz-urlap button'); await p.waitForLoadState();
ok(await p.isVisible('text=Elállás megerősítése'), 'második, megerősítő lépés'); await kep(p, 'elallas'); await p.click('text=Elállás megerősítése'); await p.waitForLoadState(); ok(/Megkaptuk az elállási/.test(await p.textContent('main')), 'elállás rögzítve');

console.log('4. Regisztráció és utánvétes vásárlás'); p = await uj(); await p.goto(A + '/fiokom/'); await p.click('[data-suti=nem]'); await kep(p, 'belepes', true); const em = `vevo${Date.now()}@example.com`;
await p.fill('#reg_email', em); await p.locator('#reg_password').pressSequentially('rovid1'); await p.waitForTimeout(600); ok(await p.isDisabled('[name=register]'), 'gyenge jelszó: a gomb nem kattintható');
await p.evaluate(() => { const f = document.querySelector('form.register'), h = document.createElement('input'); h.type = 'hidden'; h.name = 'register'; h.value = '1'; f.querySelector('[name=register]').remove(); f.append(h); f.submit(); }); await p.waitForSelector('.woocommerce-error'); ok(/legalább 10 karakter/.test(await p.textContent('.woocommerce-error')), 'gyenge jelszót a szerver is elutasítja');
await p.fill('#reg_email', em); await p.locator('#reg_password').pressSequentially('Lovarda-Kanyar-1987'); await p.waitForTimeout(600); await p.click('[name=register]'); await p.waitForLoadState(); ok(await p.isVisible('.woocommerce-MyAccount-navigation'), 'sikeres regisztráció');
await p.goto(A + '/fiokom/adataim/'); await p.click('button[value=export_personal_data]'); await p.waitForLoadState(); ok(/megerősítő linket/.test(await p.textContent('main')), 'GDPR adatkérés elindítva'); await kep(p, 'adataim');
await p.goto(A + '/termek/matra-kartyatarto/'); await p.waitForTimeout(500); await p.click('.single_add_to_cart_button'); await p.waitForLoadState(); await p.goto(A + '/penztar/'); await cim(p, em);
await p.click('label:has-text("Csomagautomata")'); await p.waitForTimeout(1200); await var_(p); ok(await p.isVisible('#sz_automata'), 'automata helyszíne bekérve');
await p.click('label[for=payment_method_cod]'); await p.waitForTimeout(1500); await var_(p); const o = await p.textContent('#order_review'); ok(/Utánvét kezelési díja/.test(o) && /590/.test(o), 'utánvétdíj felszámítva'); ok(/14.780/.test(o), 'végösszeg 12 900 + 1 290 + 590 = 14 780 Ft'); await kep(p, 'penztar-utanvet', true);
await p.check('#terms'); await p.click('#place_order'); await p.waitForSelector('.woocommerce-error'); ok(/csomagautomatába/.test(await p.textContent('.woocommerce-error')), 'automata nélkül nem küldhető el'); await p.fill('#sz_automata', 'Budapest, Deák tér'); await p.click('#place_order'); await p.waitForURL(/received|koszon/); ok(/Deák tér/.test(await p.textContent('main')), 'utánvétes rendelés kész');
await p.goto(A + '/fiokom/'); await p.click('.woocommerce-MyAccount-navigation-link--orders a'); await p.waitForLoadState(); ok(await p.isVisible('text=Elállás a szerződéstől >> nth=0'), 'elállás gomb a rendeléseknél');

console.log('5. 3D nézet és mobil'); p = await uj(); await p.goto(A + '/termek/zselic-nyeregtaska/'); await p.click('[data-suti=nem]'); if (await p.$('[data-3d]')) { await p.click('[data-3d]'); await p.waitForFunction(() => document.querySelector('model-viewer')?.loaded, null, { timeout: 40000 }); ok(true, '3D modell betöltve'); await p.waitForTimeout(1500); await (await p.$('model-viewer')).scrollIntoViewIfNeeded(); await kep(p, '3d'); } else ok(false, 'nincs 3D gomb');
p = await uj({ viewport: { width: 390, height: 844 }, hasTouch: true, isMobile: true }); for (const [u, n] of [['/', 'm-kezdo'], ['/bolt/', 'm-bolt'], ['/termek/duna-aktataska/', 'm-termek']]) { await p.goto(A + u); if (await p.isVisible('#sz-suti')) await p.click('[data-suti=nem]'); ok(await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'mobil, nincs oldalra csúszás: ' + u); await kep(p, n, true); }
ok(kulso.size === 0, 'nincs külső szerver felé hívás ' + [...kulso]); await b.close(); console.log(hiba ? `\n${hiba} HIBA` : '\nMinden próba sikeres.'); process.exit(hiba ? 1 : 0);
