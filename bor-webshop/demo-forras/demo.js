{
const T = ADAT.termekek, SZ = ADAT.szinek, M = document.getElementById('tartalom');
const ft = n => new Intl.NumberFormat('hu-HU', { maximumFractionDigits: 0, useGrouping: 'always' }).format(n) + ' Ft';
const e = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const tar = { be(k, a) { try { return JSON.parse(localStorage.getItem(k)) ?? a; } catch (x) { return a; } }, ki(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (x) { } } };
let kosar = tar.be('szirony-kosar', []).filter(s => T[s.t]), fiok = tar.be('szirony-fiok', null), rend = tar.be('szirony-rend', []), nyitott = null, mezok = {}, uzenet = '';
const MONO = 2500, INGYEN = 40000;
const kep = (t, s, n) => `kepek/${t}-${s}${n ? '-' + n : ''}.jpg`;
const egyseg = s => T[s.t].ar + (s.m ? MONO : 0), reszossz = () => kosar.reduce((a, s) => a + egyseg(s) * s.n, 0);
function ment() { tar.ki('szirony-kosar', kosar); const n = kosar.reduce((a, s) => a + s.n, 0), b = document.querySelector('.kosar-db'); b.textContent = n; b.hidden = !n; document.getElementById('fiok-felirat').textContent = fiok ? 'Fiókom' : 'Belépés'; }
const kartya = k => `<li class="product"><a href="#termek-${k}"><div class="kep"><img src="${kep(k, T[k].szin[0])}" alt="${T[k].nev}" loading="lazy" width="900" height="900"><img class="kep2" src="${kep(k, T[k].szin[0], 2)}" alt="" loading="lazy"></div><h2 class="woocommerce-loop-product__title">${T[k].nev}</h2><span class="price">${ft(T[k].ar)}</span><span class="szinek" role="img" aria-label="${T[k].szin.length} színben">${T[k].szin.map(s => `<i style="background:${SZ[s][1]}"></i>`).join('')}</span></a></li>`;
const racs = f => `<ul class="products">${Object.keys(T).filter(f).map(kartya).join('')}</ul>`;
const KAT = { bolt: 'Minden termék', taskak: 'Táskák', penztarcak: 'Pénztárcák', ovek: 'Övek' };

const L = {
	kezdo: () => `<section class="nyito"><picture><source media="(max-width:800px)" srcset="kepek/hero-mobil.jpg"><img src="kepek/hero.jpg" width="2400" height="1200" alt="Konyakszínű bőr aktatáska, nyeregtáska és homokszínű vödörtáska bordó boltív előtt"></picture><div class="nyito-szoveg"><h1>Bőrtáskák magyar műhelyből</h1><p>Kézzel szabott, viaszolt cérnával varrott táskák, pénztárcák és övek, kis szériában.</p><a class="gomb gomb-vilagos" href="#taskak">Megnézem a táskákat</a></div></section>
<section class="szakasz keret"><div class="szakasz-fej"><h2>Táskák</h2><a href="#taskak">Minden táska</a></div>${racs(k => T[k].kat === 'taskak')}</section>
<section class="korbe"><div class="korbe-kep"><video src="kepek/forgo-taska.mp4" poster="kepek/forgo-poszter.jpg" autoplay muted loop playsinline aria-label="A Zselic nyeregtáska körbeforog"></video></div><div class="korbe-szoveg"><h2>Nézd meg minden oldalról</h2><p>A termékoldalakon 3D-ben forgathatod a táskákat: látod a varrást, a csatot és a hátoldalt is, mielőtt döntesz.</p><a class="gomb gomb-vilagos" href="#termek-zselic">Zselic nyeregtáska 3D-ben</a></div></section>
<section class="szakasz keret"><div class="szakasz-fej"><h2>Így készül</h2><a href="#rolunk">A műhelyről</a></div><ol class="lepesek"><li><h3>Szabás</h3><p>A sablon a bőr hibátlan részére kerül, kézzel vágjuk körbe.</p></li><li><h3>Vékonyítás</h3><p>A hajtásoknál elvékonyítjuk a bőrt, hogy szépen forduljon.</p></li><li><h3>Varrás</h3><p>Viaszolt cérnával, egyenletes öltésekkel fogjuk össze.</p></li><li><h3>Élfestés</h3><p>Az éleket csiszoljuk, festjük, majd fényesre dörzsöljük.</p></li></ol></section>
<section class="kiskepes"><img src="kepek/apro.jpg" width="1600" height="1000" alt="Bőr pénztárcák, kártyatartó és öv olívazöld háttér előtt" loading="lazy"></section>
<section class="szakasz keret"><div class="szakasz-fej"><h2>Pénztárcák és övek</h2><a href="#penztarcak">Minden pénztárca</a></div>${racs(k => T[k].kat !== 'taskak')}</section>
<section class="monogram"><div class="keret"><div><h2>Monogrammal is kérheted</h2><p>A táskákba és pénztárcákba legfeljebb három betűt nyomunk. A termékoldalon írd be, a felárat azonnal látod. A monogramos darab egyedi, ezért nem küldhető vissza.</p></div><b aria-hidden="true">KA</b></div></section>`,
	lista: k => `<div class="keret lap"><h1>${KAT[k]}</h1><nav class="kat-sor" aria-label="Kategóriák">${Object.keys(KAT).map(x => `<a href="#${x}"${x === k ? ' aria-current="page"' : ''}>${KAT[x]}</a>`).join('')}</nav>${racs(x => k === 'bolt' || T[x].kat === k)}</div>`,
	termek(k) {
		const t = T[k]; if (!nyitott || nyitott.t !== k) nyitott = { t: k, s: t.szin[0], kep: '' };
		return `<div class="keret lap"><div class="termek"><div><img class="nagy" src="${kep(k, nyitott.s, nyitott.kep)}" alt="${t.nev}, ${SZ[nyitott.s][0].toLowerCase()}" width="1000" height="1000">${nyitott.s === t.szin[0] ? `<div class="kisk">${['', 2].map(n => `<button type="button" data-kep="${n}" aria-pressed="${n === nyitott.kep}" aria-label="${n ? 'Másik nézet' : 'Első nézet'}"><img src="${kep(k, t.szin[0], n)}" alt=""></button>`).join('')}</div>` : ''}<div class="sz-3d"><button type="button" class="sz-gomb" data-3d="${k}">Körbeforgatom 3D-ben</button></div></div>
<div class="adat"><h1>${t.nev}</h1><p class="ar">${ft(t.ar)}</p><p>${t.leiras}</p><b>Szín: ${SZ[nyitott.s][0]}</b><div class="szin-valaszto">${t.szin.map(s => `<button type="button" data-szin="${s}" aria-pressed="${s === nyitott.s}"><i style="background:${SZ[s][1]}"></i>${SZ[s][0]}</button>`).join('')}</div>
<form data-u="kosarba">${t.mono ? `<div class="sz-monogram"><label for="monogram">Monogram, legfeljebb 3 betű (+${ft(MONO)}, nem kötelező)</label><input id="monogram" maxlength="3" pattern="[A-Za-zÁÉÍÓÖŐÚÜŰáéíóöőúüű]{1,3}" title="1–3 betű" autocomplete="off"><small>A monogrammal ellátott termék egyedi, ezért arra nem vonatkozik a 14 napos elállási jog.</small></div>` : ''}<div class="vesz"><input id="db" type="number" min="1" max="5" value="1" aria-label="Mennyiség"><button class="gomb">Kosárba teszem</button></div></form>
<details open><summary>Részletek</summary><p>Méret: ${t.meret}<br>Anyag: marhabőr, viaszolt cérna, sárgaréz szerelék</p></details><details><summary>Szállítás és elállás</summary><p>1–3 munkanap, ${ft(INGYEN)} felett ingyenes házhozszállítás. Az átvételtől számított 14 napon belül indokolás nélkül elállhatsz: <a href="#elallas">Elállás a szerződéstől</a>.</p></details><details><summary>Gyártó, biztonság, ápolás</summary><p>Itt jelennek meg a gyártó adatai (kötelező uniós tájékoztatás). Tartsd távol tartós nedvességtől és közvetlen hőtől. Apró fémalkatrészeket tartalmaz, kisgyermektől tartsd távol.</p></details></div></div>
<section class="related"><h2>Illik hozzá</h2>${racs(x => x !== k && Object.keys(T).filter(y => y !== k && T[y].kat !== t.kat).slice(0, 4).includes(x))}</section></div>`;
	},
	kosar: () => `<div class="keret lap"><h1>Kosár</h1>${kosar.length ? `<div class="ketto"><div>${kosar.map((s, i) => `<div class="sor"><img src="${kep(s.t, s.s)}" alt=""><div><h3><a href="#termek-${s.t}">${T[s.t].nev}</a></h3><p>${SZ[s.s][0]}${s.m ? ` · Monogram: ${e(s.m)} (egyedi, nem visszaküldhető)` : ''}</p><span class="db"><button type="button" data-db="${i},-1" aria-label="Kevesebb">−</button><span style="min-width:28px;text-align:center">${s.n}</span><button type="button" data-db="${i},1" aria-label="Több">+</button></span><button type="button" class="torol" data-db="${i},-99">Eltávolítás</button></div><div class="jobb">${ft(egyseg(s) * s.n)}</div></div>`).join('')}</div><div class="ossz"><dl><dt>Részösszeg</dt><dd>${ft(reszossz())}</dd></dl><p>${reszossz() >= INGYEN ? 'A házhozszállítás ingyenes.' : `Még ${ft(INGYEN - reszossz())}, és ingyenes a házhozszállítás.`}</p><a class="gomb" href="#penztar">Tovább a pénztárhoz</a></div></div>` : '<p>Még üres a kosarad.</p><a class="gomb" href="#bolt">Körülnézek a boltban</a>'}</div>`,
	penztar() {
		if (!kosar.length) return L.kosar();
		return `<div class="keret lap"><h1>Pénztár</h1>${uzenet ? `<p class="sz-hiba" role="alert">${uzenet}</p>` : ''}${fiok ? '' : '<p>Vendégként is vásárolhatsz. Van már fiókod? <a href="#fiok">Belépés</a></p>'}<form class="ketto" data-u="rendel"><div><fieldset><legend>Számlázási adatok</legend><div class="mezok">
<label class="teljes">E-mail-cím<input id="p-email" type="email" required autocomplete="email" value="${fiok ? e(fiok.email) : ''}"></label><label>Vezetéknév<input id="p-vnev" required autocomplete="family-name"></label><label>Keresztnév<input id="p-knev" required autocomplete="given-name"></label><label>Irányítószám<input id="p-irsz" required inputmode="numeric" pattern="[1-9][0-9]{3}" title="Négy számjegy, pl. 1052" autocomplete="postal-code"></label><label>Település<input id="p-varos" required autocomplete="address-level2"></label><label class="teljes">Utca, házszám<input id="p-utca" required autocomplete="street-address"></label><label class="teljes">Telefonszám<input id="p-tel" type="tel" required pattern="[+0-9 \\/()\\-]{8,20}" title="Példa: +36 30 555 0123" autocomplete="tel"></label><label>Cégnév (nem kötelező)<input id="p-ceg" autocomplete="organization"></label><label>Adószám (céges számlához)<input id="p-ado" pattern="\\d{8}-?[1-5]-?\\d{2}" title="12345678-1-42"></label></div></fieldset>
<fieldset class="valaszt"><legend>Szállítás</legend>${szall().map((x, i) => `<label><input type="radio" name="szall" id="sz-${x[0]}" value="${x[0]}"${i ? '' : ' checked'}><span>${x[1]} – ${x[2] ? ft(x[2]) : 'ingyenes'}</span></label>`).join('')}<div id="automata" hidden class="mezok"><label class="teljes">Melyik automatába kéred?<input id="p-automata"></label></div></fieldset>
${fiok ? '' : '<fieldset class="valaszt"><label><input type="checkbox" id="p-fiok"><span>Fiókot is kérek, hogy lássam a rendeléseimet</span></label></fieldset>'}</div>
<div class="ossz"><legend>Rendelésed</legend><dl id="osszeg"></dl><fieldset class="valaszt"><label><input type="radio" name="fiz" id="f-kartya" value="kartya" checked><span>Bankkártya<small>Élesben Barion, SimplePay vagy Stripe. Itt szimulált bankoldal.</small></span></label><label><input type="radio" name="fiz" id="f-utalas" value="utalas"><span>Banki átutalás</span></label><label><input type="radio" name="fiz" id="f-utanvet" value="utanvet"><span>Utánvét<small>+590 Ft kezelési díj</small></span></label></fieldset><div class="valaszt"><label><input type="checkbox" id="p-aszf" required><span>Elolvastam és elfogadom az <a href="#aszf">ÁSZF-et</a>, és megismertem az <a href="#adatkezelesi-tajekoztato">adatkezelési tájékoztatót</a>.</span></label><label><input type="checkbox" id="p-hirl"><span>Szeretnék e-mailt kapni új termékekről. Bármikor leiratkozhatok. (nem kötelező)</span></label></div><button class="gomb">Megrendelés fizetési kötelezettséggel</button></div></form></div>`;
	},
	bank: () => { const r = rend[0]; return r && r.all === 'Fizetésre vár' ? `<div class="bank"><h1 style="font-size:28px">Demó bankoldal</h1>Ez egy szimuláció. Valódi pénzmozgás nincs, kártyaadatot nem kérünk.<b>${ft(r.ossz)}</b>Rendelés: ${r.sz}<button type="button" class="gomb" data-bank="1">Sikeres fizetés</button><button type="button" class="gomb" data-bank="0">Elutasított fizetés</button></div>` : L.kosar(); },
	kesz: () => { const r = rend[0]; return r ? `<div class="keret lap"><div class="sz-uzenet"><h1>Köszönjük a rendelésed</h1><p>Rendelésszám: <b>${r.sz}</b><br>Végösszeg: <b>${ft(r.ossz)}</b><br>Állapot: ${r.all}</p><p>${r.fiz === 'utalas' ? 'Élesben itt jelenik meg a bankszámlaszám, és e-mailben is megkapod.' : 'Élesben most e-mailben is megkapnád a visszaigazolást.'}</p><a class="gomb" href="#elallas">Kipróbálom az elállást</a></div></div>` : L.kosar(); },
	fiok: () => fiok ? `<div class="keret lap"><h1>Fiókom</h1><p>Belépve: ${e(fiok.email)} <button type="button" class="torol" data-ki>Kilépés</button></p><h2>Rendeléseim</h2>${rend.length ? rend.map(r => `<div class="sor" style="grid-template-columns:minmax(0,1fr) auto"><div><h3>${r.sz}</h3><p>${r.all} · ${ft(r.ossz)}</p></div><a href="#elallas">Elállás a szerződéstől</a></div>`).join('') : '<p>Még nincs rendelésed.</p>'}<h2 style="margin-top:48px">Adataim (GDPR)</h2><p>Kérheted a tárolt adataid másolatát vagy törlését. Élesben a kérést e-mailben kell megerősíteni.</p><p><button type="button" class="gomb" data-gdpr="masolat">Adataim másolatát kérem</button> <button type="button" class="gomb" data-gdpr="torles">Adataim törlését kérem</button></p><div id="gdpr" role="status"></div></div>`
		: `<div class="keret lap"><h1>Belépés vagy regisztráció</h1><form data-u="fiok" class="sz-urlap"><p><label for="r-email">E-mail-cím</label><input id="r-email" type="email" required autocomplete="email"></p><p><label for="r-jelszo">Jelszó (legalább 10 karakter, betű és szám)</label><input id="r-jelszo" type="password" required minlength="10" pattern="(?=.*[A-Za-zÀ-ž])(?=.*[^A-Za-zÀ-ž]).{10,}" title="Legalább 10 karakter, betűvel és számmal vagy írásjellel" autocomplete="off"></p><p>Demó: találj ki egyet, ne a valódi jelszavadat írd be. Sehova nem mentjük.</p><button class="gomb">Tovább</button></form></div>`,
	elallas: () => `<div class="keret lap"><h1>Elállás a szerződéstől</h1><div class="lap-szoveg"><p>Az átvételtől számított 14 napon belül indokolás nélkül elállhatsz a vásárlástól, akár csak egyes termékek esetében is.</p>${L.elUrlap()}<p>A monogrammal ellátott, egyedi termékekre az elállási jog nem vonatkozik.</p></div></div>`,
	elUrlap() {
		const E = mezok.el;
		if (E && E.kesz) return `<div class="sz-uzenet" role="status"><h2>Megkaptuk az elállási nyilatkozatod</h2><p>Beérkezés: <b>${E.kesz}</b>. Élesben az átvételi elismervényt azonnal elküldjük ide: <b>${e(E.email)}</b>.</p></div>`;
		if (E) return `<form class="sz-urlap" data-u="el2"><h2>Ellenőrizd, majd erősítsd meg</h2><dl><dt>Név</dt><dd>${e(E.nev)}</dd><dt>E-mail-cím</dt><dd>${e(E.email)}</dd><dt>Rendelésszám</dt><dd>${e(E.rend)}</dd></dl><button class="gomb">Elállás megerősítése</button></form>`;
		return `<form class="sz-urlap" data-u="el1"><p><label for="el-nev">Név</label><input id="el-nev" required autocomplete="name"></p><p><label for="el-email">E-mail-cím</label><input id="el-email" type="email" required autocomplete="email"></p><p><label for="el-rend">Rendelésszám</label><input id="el-rend" required value="${rend[0] ? rend[0].sz : ''}"></p><button class="gomb">Tovább a megerősítéshez</button></form>`;
	},
	oldal: k => `<div class="keret lap"><h1>${ADAT.oldalak[k][0]}</h1><div class="lap-szoveg">${ADAT.oldalak[k][1]}</div></div>`
};
function szall() { return [reszossz() >= INGYEN ? ['hazhoz', 'Házhozszállítás futárral', 0] : ['hazhoz', 'Házhozszállítás futárral', 1990], ['automata', 'Csomagautomata', 1290], ['szemelyes', 'Személyes átvétel a műhelyben', 0]]; }
function osszeg() {
	const d = document.getElementById('osszeg'); if (!d) return 0;
	const s = szall().find(x => x[0] === document.querySelector('[name=szall]:checked').value), u = document.getElementById('f-utanvet').checked ? 590 : 0, v = reszossz() + s[2] + u;
	d.innerHTML = kosar.map(x => `<dt>${T[x.t].nev} × ${x.n}</dt><dd>${ft(egyseg(x) * x.n)}</dd>`).join('') + `<dt>${s[1]}</dt><dd>${s[2] ? ft(s[2]) : 'ingyenes'}</dd>${u ? `<dt>Utánvét díja</dt><dd>${ft(u)}</dd>` : ''}<dt class="vegso">Összesen</dt><dd class="vegso">${ft(v)}</dd><dt>ebből áfa (27%)</dt><dd>${ft(v - v / 1.27)}</dd>`;
	const a = document.getElementById('automata'); a.hidden = s[0] !== 'automata'; document.getElementById('p-automata').required = !a.hidden; return v;
}
let regi = null;
function rajz(fel) {
	const h = decodeURIComponent(location.hash.slice(1)) || 'kezdo'; if (h === 'tartalom') { M.focus(); return; }
	if (h !== 'elallas') mezok.el = null; if (h !== 'penztar') uzenet = '';
	const t = h.startsWith('termek-') && T[h.slice(7)] ? h.slice(7) : 0;
	document.body.classList.toggle('home', h === 'kezdo' || !(t || KAT[h] || ADAT.oldalak[h] || L[h]));
	M.innerHTML = t ? L.termek(t) : KAT[h] ? L.lista(h) : ADAT.oldalak[h] ? L.oldal(h) : ['kosar', 'penztar', 'bank', 'kesz', 'fiok', 'elallas'].includes(h) ? L[h]() : L.kezdo();
	M.querySelectorAll('input[id]').forEach(i => { if (i.type !== 'password' && i.id !== 'db' && mezok[i.id] !== undefined) { if (/checkbox|radio/.test(i.type)) i.checked = mezok[i.id]; else i.value = mezok[i.id]; } });
	osszeg(); ment(); document.querySelector('.fej nav').classList.remove('nyitva'); if (fel !== false && regi !== h) scrollTo(0, 0); regi = h;
	const v = M.querySelector('video'); if (v && matchMedia('(prefers-reduced-motion: reduce)').matches) { v.pause(); v.removeAttribute('autoplay'); v.controls = true; }
}
const megy = h => { if (location.hash === '#' + h) rajz(); else location.hash = h; };
addEventListener('hashchange', () => rajz());
M.addEventListener('input', x => { const i = x.target; if (i.id && i.type !== 'password') { if (i.type === 'radio') document.getElementsByName(i.name).forEach(r => mezok[r.id] = r.checked); else mezok[i.id] = i.type === 'checkbox' ? i.checked : i.value; } osszeg(); });
document.addEventListener('submit', x => {
	x.preventDefault(); const u = x.target.dataset.u, g = i => (document.getElementById(i)?.value || '').trim();
	if (u === 'kosarba') { const m = g('monogram').toUpperCase(), n = +g('db') || 1, v = kosar.find(s => s.t === nyitott.t && s.s === nyitott.s && s.m === m); v ? v.n = Math.min(5, v.n + n) : kosar.push({ t: nyitott.t, s: nyitott.s, m, n }); delete mezok.monogram; megy('kosar'); }
	if (u === 'rendel') {
		const fiz = document.querySelector('[name=fiz]:checked').value; if (document.getElementById('p-fiok')?.checked) { fiok = { email: g('p-email') }; tar.ki('szirony-fiok', fiok); }
		rend = rend.filter(r => r.all !== 'Fizetésre vár'); rend.unshift({ sz: 'SZ-' + (1001 + rend.length), ossz: osszeg(), fiz, all: fiz === 'kartya' ? 'Fizetésre vár' : fiz === 'utalas' ? 'Utalásra vár' : 'Feldolgozás alatt' }); tar.ki('szirony-rend', rend);
		if (fiz === 'kartya') megy('bank'); else { kosar = []; megy('kesz'); }
	}
	if (u === 'fiok') { fiok = { email: g('r-email') }; tar.ki('szirony-fiok', fiok); rajz(); }
	if (u === 'el1') { mezok.el = { nev: g('el-nev'), email: g('el-email'), rend: g('el-rend') }; rajz(); }
	if (u === 'el2') { mezok.el.kesz = new Date().toLocaleString('hu-HU'); rajz(); }
});
document.addEventListener('click', x => {
	const b = x.target.closest('button'); if (!b) return; const d = b.dataset;
	if (b.className === 'menu-gomb') b.setAttribute('aria-expanded', document.querySelector('.fej nav').classList.toggle('nyitva'));
	if (d.szin) { nyitott.s = d.szin; nyitott.kep = ''; rajz(false); }
	if (d.kep !== undefined) { nyitott.kep = d.kep ? 2 : ''; rajz(false); }
	if (d.db) { const [i, n] = d.db.split(',').map(Number); kosar[i].n = Math.min(5, kosar[i].n + n); if (kosar[i].n < 1) kosar.splice(i, 1); rajz(false); }
	if (d.bank) { if (d.bank === '1') { rend[0].all = 'Fizetve, feldolgozás alatt'; kosar = []; tar.ki('szirony-rend', rend); megy('kesz'); } else { uzenet = 'A bank elutasította a fizetést. Próbáld újra, vagy válassz másik fizetési módot.'; megy('penztar'); } }
	if ('ki' in d) { fiok = null; tar.ki('szirony-fiok', null); rajz(); }
	if (d.gdpr) document.getElementById('gdpr').innerHTML = '<p class="sz-uzenet">Demó: élesben most kapnád meg a megerősítő linket e-mailben.</p>';
	if (d['3d']) harom(b, d['3d']);
	if (d.suti) suti(d.suti);
});
async function harom(b, k) {
	b.disabled = true; b.textContent = 'Betöltés…';
	try {
		if (!customElements.get('model-viewer')) await import('./model-viewer.min.js');
		const r = await fetch(`3d/${k}.${ADAT.glb}`); if (!r.ok) throw 0; const n = +r.headers.get('content-length'), o = r.body.getReader(), c = []; let kap = 0;
		for (; ;) { const { done, value } = await o.read(); if (done) break; c.push(value); kap += value.length; b.textContent = `Betöltés: ${(kap / 1048576).toFixed(1)} MB`; }
		const m = document.createElement('model-viewer'); m.src = URL.createObjectURL(new Blob(c, { type: 'model/gltf-binary' })); m.alt = T[k].nev + ' 3D modellje';
		for (const [a, v] of Object.entries({ 'camera-controls': '', 'touch-action': 'pan-y', 'shadow-intensity': '1', exposure: '1.05', 'tone-mapping': 'aces', 'camera-orbit': '-25deg 78deg auto' })) m.setAttribute(a, v);
		if (!matchMedia('(prefers-reduced-motion: reduce)').matches) m.setAttribute('auto-rotate', ''); b.replaceWith(m);
	} catch (x) { b.disabled = false; b.textContent = 'Nem sikerült betölteni – próbáld újra'; }
}
const sd = document.getElementById('sz-suti');
function suti(t) {
	const r = document.getElementById('sz-suti-reszlet');
	if (t === 'reszlet') r.hidden = !r.hidden; else if (t === 'nyit') { sd.hidden = false; r.hidden = false; } else { tar.ki('szirony-suti', t); sd.hidden = true; }
}
if (!tar.be('szirony-suti', 0)) sd.hidden = false;
window.claude?.hot?.snapshot?.(() => ({ m: mezok, n: nyitott }));
const indul = d => { if (d && d.m) { mezok = d.m; nyitott = d.n; } rajz(); };
window.claude?.hot?.ready ? window.claude.hot.ready(indul) : indul(window.claude?.hot?.data);
}
