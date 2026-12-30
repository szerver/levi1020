"use strict";
// Demó: minden adat a böngészőben marad, a profilok kitaláltak, az "AI" egyszerű szabályok, a fizetés nem valódi.
const ACTS = { // programtípus: [ikon, randihelyek Budapesten]
  "Kávézás": ["☕", ["New York Kávéház", "Gerbeaud, Vörösmarty tér", "Sétálókávé a Margitszigeten", "Kelet Kávézó, Bartók Béla út", "Ruszwurm cukrászda, Vár"]],
  "Vacsora": ["🍽️", ["Gozsdu udvar éttermei", "Karaván street food udvar", "Vacsora a Ráday utcában", "Dunaparti terasz a Bálnánál", "Nagy Vásárcsarnok-kóstoló, majd vacsora"]],
  "Bulizás": ["🪩", ["Szimpla Kert", "Instant-Fogas", "Akvárium Klub", "A38 Hajó", "Dürer Kert"]],
  "Múzeum": ["🖼️", ["Szépművészeti Múzeum", "Magyar Nemzeti Múzeum", "Ludwig Múzeum", "Néprajzi Múzeum tetőkert", "Magyar Zene Háza"]],
  "Sport": ["🏃", ["Közös futás a Margitszigeten", "Falmászó terem", "Evezés a Római-parton", "Korcsolya vagy csónak a Városligetben", "Bowling este"]],
  "Túra": ["🥾", ["Normafa séta", "János-hegyi Erzsébet-kilátó", "Hármashatár-hegy naplementekor", "Gellért-hegy és Citadella környéke", "Róka-hegyi túra"]],
  "Koncert": ["🎷", ["Budapest Jazz Club", "Müpa koncert", "A38 Hajó koncert", "Akvárium élőzene", "Magyar Zene Háza koncert"]],
  "Mozi & színház": ["🎭", ["Puskin mozi", "Művész mozi", "Örkény Színház", "Vígszínház", "Kertmozi este"]],
  "Játék": ["🎲", ["Páros kocsmakvíz", "Társasjáték-kávézó", "Szabadulószoba", "Retro játéktermi múzeum", "Biliárd vagy darts"]],
  "Wellness": ["♨️", ["Széchenyi fürdő", "Rudas fürdő éjszakai fürdőzés", "Lukács fürdő", "Palatinus strand", "Veli Bej fürdő"]],
  "Kutyás séta": ["🐕", ["Városliget", "Kopaszi-gát", "Népsziget", "Margitsziget", "Kutyabarát terasz"]]
};
const TIMES = ["Hétköznap este", "Szombat", "Vasárnap"];
const DIST = ["Buda", "Belváros", "Pest külső", "Agglomeráció"];
const BAD = /(kurva|hülye|idióta|fasz|küldj (pénzt|képet)|bankszámla|kripto|https?:\/\/|www\.)/i;
const LIFE = 72 * 3600e3, KEY = "randiterv-v1", FREE = {swipe: 25, rec: 5}, PREM = {swipe: Infinity, rec: 15};

const keys = Object.keys(ACTS);
const NAMES = {n: "Anna Dóra Eszter Réka Zsófi Lili Petra Nóra Katalin Judit Ágnes Vera Hanna Boglárka Ildikó Márta Gabi Fanni Luca Erika".split(" "),
               f: "Bence Gergő Máté Ádám Péter Tamás László Zoltán Dávid Balázs András Gábor Csaba István Márk Levente Attila Norbert Krisztián Ferenc".split(" ")};
const BIOS = ["Jó beszélgetés mindenekelőtt.", "Spontán programokra mindig kapható vagyok.", "Aki megnevettet, fél nyert ügy.", "Nyugalmat és őszinteséget keresek.", "Szeretek új helyeket felfedezni.", "A hétvégém akkor jó, ha kimozdulok."];
const PEOPLE = [];
["n", "f"].forEach((g, gi) => NAMES[g].forEach((name, i) => [0, 1, 2, 3, 4, 5, 6, 7].forEach(r => { // 320 kitalált profil, 18–65 év
  const n = i * 8 + r, s = n * 7 + gi * 3;
  PEOPLE.push({id: g + n, name, g, age: 18 + (n * 13 + gi * 5) % 48, area: DIST[s % 4], bio: BIOS[s % BIOS.length],
    acts: [...new Set([keys[s % keys.length], keys[(s + 3 + r) % keys.length], keys[(n + 7) % keys.length]])],
    times: [...new Set([TIMES[n % 3], TIMES[(n + 1 + r) % 3]])], likesYou: s % 3 === 0, verified: n % 4 !== 0,
    icon: (g === "n" ? ["👩", "👩‍🦰", "👱‍♀️", "👩‍🦱"] : ["👨", "🧔", "👱‍♂️", "👨‍🦱"])[n % 4]});
})));

const fresh = () => ({me: null, day: "", used: 0, recs: null, seen: [], blocked: [], matches: {}, premium: false, streak: 0, last: "", bonus: 0});
let S = fresh();
try { S = Object.assign(fresh(), JSON.parse(localStorage.getItem(KEY)) || {}); } catch (e) {}
if (S.me && !S.me.min) { // első verzió adatainak átalakítása
  const old = {"Kávé": "Kávézás", "Kvíz": "Játék", "Főzés": "Vacsora"};
  S.me.acts = S.me.acts.map(a => old[a] || a); S.me.min = 18; S.me.max = 65; S.me.area = DIST[1]; S.matches = {}; S.seen = []; S.blocked = [];
}
let view = "swipe", open = null, note = "", pop = null, photo = "";
const app = document.getElementById("app");
const save = () => { try { localStorage.setItem(KEY, JSON.stringify(S)); } catch (e) {} };
const esc = s => String(s).replace(/[&<>"']/g, c => "&#" + c.charCodeAt(0) + ";");
const person = id => PEOPLE.find(p => p.id === id);
const shared = (a, b) => a.filter(x => b.includes(x));
const limit = () => S.premium ? PREM : FREE;
const left = () => limit().swipe + S.bonus - S.used;
const pct = p => Math.min(99, 40 + shared(p.acts, S.me.acts).length * 17 + shared(p.times, S.me.times).length * 7 + (p.area === S.me.area ? 6 : 0));
const fits = p => (S.me.want === "x" || p.g === S.me.want) && p.age >= S.me.min && p.age <= S.me.max && !S.blocked.includes(p.id) && !S.matches[p.id];
const pool = () => PEOPLE.filter(p => fits(p) && !S.seen.includes(p.id));

function newDay() {
  const d = new Date(), today = d.toDateString();
  if (S.day === today) return;
  d.setDate(d.getDate() - 1);
  S.streak = S.last === d.toDateString() ? S.streak + 1 : 1;
  S.bonus = Math.min(S.streak - 1, 7) * 2; // napi sorozat jutalma
  S.day = S.last = today; S.used = 0; S.recs = null; save();
}
function recs() {
  if (!S.recs || S.recs.length < limit().rec) {
    const have = S.recs || [];
    S.recs = have.concat(pool().filter(p => !have.includes(p.id)).sort((a, b) => pct(b) - pct(a)).slice(0, limit().rec - have.length).map(p => p.id));
    save();
  }
  return S.recs.map(person).filter(p => fits(p) && !S.seen.includes(p.id));
}
function plans(p) {
  const common = shared(p.acts, S.me.acts), types = common.length ? common : p.acts;
  const seed = +p.id.slice(1);
  return [0, 1, 2, 3, 4].map(i => { const t = types[i % types.length]; return {t, place: ACTS[t][1][(seed + Math.floor(i / types.length)) % 5], when: shared(p.times, S.me.times)[0] || p.times[0]}; });
}
const state = m => m.date ? "✅ Randi egyeztetve" : Date.now() - m.at > LIFE ? "⌛ Lejárt" : `⏳ ${Math.ceil((LIFE - Date.now() + m.at) / 3600e3)} óra van hátra`;
const pills = p => p.acts.map(a => `<span class="pill ${S.me.acts.includes(a) ? "hit" : ""}">${ACTS[a][0]} ${a}</span>`).join("");
const card = p => `<div class="photo">${p.icon}</div><h2>${p.name}, ${p.age} ${p.verified ? "✔️" : ""}</h2><p class="mut">${pct(p)}% egyezés · ${p.area}</p><p>${p.bio}</p>${pills(p)}`;
const chips = (name, list, on) => `<div class="chips">${list.map(x => `<label><input type="checkbox" name="${name}" value="${x}" ${on.includes(x) ? "checked" : ""}> ${ACTS[x] ? ACTS[x][0] : ""} ${x}</label>`).join("")}</div>`;
const opts = (list, cur) => list.map(([v, t]) => `<option value="${v}" ${v === cur ? "selected" : ""}>${t}</option>`).join("");

function form() {
  const m = S.me || {name: "", age: "", want: "n", min: "", max: "", area: DIST[1], acts: [], times: [], bio: ""};
  return `${S.me ? "<h1>Profilod szerkesztése</h1>" : `<h1>Randiterv</h1><p>Találd meg, akivel tényleg elmész valahova. 18–65 év.</p><p class="mut">Demó: a profilok kitaláltak, az adataid csak ebben a böngészőben maradnak.</p>`}
  <form id="f" class="card">
  <label>Keresztneved<input type="text" id="name" name="name" maxlength="30" value="${esc(m.name)}"></label>
  <label>Életkorod (18–65)<input type="number" id="age" name="age" min="18" max="65" value="${m.age}"></label>
  <label>Környék<select name="area" id="area">${opts(DIST.map(d => [d, d]), m.area)}</select></label>
  <label>Kit keresel?<select name="want" id="want">${opts([["n", "Nőt"], ["f", "Férfit"], ["x", "Bárkit"]], m.want)}</select></label>
  <p class="mut">Keresett kor: ha üresen hagyod, a korodhoz képest ±8 év.</p><div class="row"><label>Kortól<input type="number" id="min" name="min" min="18" max="65" value="${m.min}"></label><label>Korig<input type="number" id="max" name="max" min="18" max="65" value="${m.max}"></label></div>
  <label>Milyen programokat szeretsz? (legalább 2)</label>${chips("acts", keys, m.acts)}
  <label>Mikor érsz rá?</label>${chips("times", TIMES, m.times)}
  <label>Fotó (nem kötelező)<input type="file" id="ph" accept="image/*"></label>
  <label>Bemutatkozás<textarea id="bio" name="bio" rows="3" maxlength="200">${esc(m.bio)}</textarea></label>
  <button type="button" class="alt" data-do="bio">✨ Segíts megírni</button>
  ${S.me ? "" : `<label style="font-weight:400"><input type="checkbox" name="ok" id="ok"> Elmúltam 18, és elfogadom, hogy a megadott adatokat a demó itt tárolja.</label>`}
  <p class="err"></p><button>${S.me ? "Mentés" : "Kezdjük"}</button></form>`;
}
function swipe() {
  const head = `<p class="mut">🔥 ${S.streak}. napod egymás után${S.bonus ? ` · +${S.bonus} bónusz húzás` : ""} · ${left() === Infinity ? "korlátlan" : Math.max(0, left())} húzás</p>`;
  if (left() <= 0) return head + `<div class="card"><h2>Mára elfogytak a húzások</h2><p>Holnap újak jönnek, a sorozatodért bónusszal.</p><button data-do="nav" data-id="premium">⭐ Prémium: korlátlan</button></div>`;
  const list = pool().sort((a, b) => (+a.id.slice(1) * 37 % 101) - (+b.id.slice(1) * 37 % 101)), p = list[0];
  if (!p) return head + `<div class="card">Nincs több profil ezekkel a szűrőkkel. Tágítsd a korhatárt a profilodban.</div>`;
  return head + `<div class="card swipe" data-id="${p.id}">${card(p)}</div><p class="mut">Húzd jobbra, ha tetszik, balra, ha nem.</p>
  <div class="row"><button class="alt" data-do="skip" data-id="${p.id}">✖ Nem</button><button data-do="like" data-id="${p.id}">❤ Tetszik</button></div>`;
}
function recsView() {
  const list = recs();
  return `<h1>Neked ajánlott</h1><p class="mut">Napi ${limit().rec} válogatott ajánlás a programjaid alapján. Nem fogyaszt húzást.</p>` +
    (list.map(p => `<div class="card">${card(p)}<div class="row"><button class="alt" data-do="rskip" data-id="${p.id}">Most nem</button><button data-do="rlike" data-id="${p.id}">Randiznék vele</button></div></div>`).join("") || `<div class="card">Mára végignézted mindet.</div>`) +
    (S.premium ? "" : `<div class="card"><h2>⭐ Még 10 ajánlás</h2><button data-do="nav" data-id="premium">Prémium megnézése</button></div>`);
}
function matches() {
  const ids = Object.keys(S.matches), fans = pool().filter(p => p.likesYou);
  return `<h1>Párjaid</h1><div class="card"><h2>👀 ${fans.length} embernek tetszel (demó)</h2>` +
    (S.premium ? fans.slice(0, 6).map(p => `<button class="alt plan" data-do="rlike" data-id="${p.id}">${p.icon} ${p.name}, ${p.age} – párosítás</button>`).join("")
      : `<p class="blur" aria-hidden="true">👩 👨 👩‍🦱 🧔 👱‍♀️</p><button data-do="nav" data-id="premium">⭐ Nézd meg, kik azok</button>`) + `</div>` +
    (ids.map(id => `<div class="card"><h2>${person(id).icon} ${person(id).name}, ${person(id).age}</h2><p class="mut">${state(S.matches[id])}</p><button data-do="open" data-id="${id}">Megnyitás</button></div>`).join("") || `<div class="card">Még nincs párod. Húzz vagy nézd meg az ajánlottakat!</div>`);
}
function chat() {
  const p = person(open), m = S.matches[open], dead = !m.date && Date.now() - m.at > LIFE;
  return `<button class="alt" data-do="nav" data-id="matches">← Vissza</button><h1>${p.icon} ${p.name}</h1><p class="mut">${state(m)}</p>
  <div class="card"><h2>✨ 5 randihely nektek</h2>${m.date ? `<p>${esc(m.date)}</p>` : dead ? "<p>Ez a pár lejárt.</p>" : plans(p).map((x, i) => `<button class="alt plan" data-do="date" data-id="${i}">${ACTS[x.t][0]} <b>${x.place}</b><br><small>${x.t} · ${x.when.toLowerCase()}</small></button>`).join("") + `<p class="mut">Példahelyek. Nyitvatartást, árat indulás előtt ellenőrizni kell.</p>`}</div>
  <div class="card">${m.log.map(x => `<div class="msg ${x[0] ? "me" : ""}">${esc(x[1])}</div>`).join("") || `<p class="mut">Írj elsőként!</p>`}
  ${dead ? "" : `<form id="c"><input type="text" id="t" name="t" maxlength="300" placeholder="Üzenet" autocomplete="off"><p class="err">${esc(note)}</p>
  <button>Küldés</button><button type="button" class="alt" data-do="ice" data-id="${shared(p.acts, S.me.acts)[0] || p.acts[0]}">✨ Beszélgetésindító</button></form>`}</div>
  <button class="alt" data-do="block">Jelentés és tiltás</button>`;
}
function premium() {
  return `<h1>⭐ Prémium</h1><div class="card"><p>✔ Korlátlan húzás (ingyen: ${FREE.swipe}/nap)<br>✔ ${PREM.rec} ajánlás naponta (ingyen: ${FREE.rec})<br>✔ Látod, kinek tetszel</p>
  ${S.premium ? `<p><b>A prémium aktív (demó).</b></p><button class="alt" data-do="prem">Lemondás</button>` : `<h2>3 990 Ft / hó <small class="mut">(mintaár)</small></h2><button data-do="prem">Demó aktiválás</button><p class="mut">Nem valódi fizetés: nem kérünk kártyaadatot, és nem vonunk le pénzt.</p>`}</div>`;
}
function profile() {
  return `<h1>Profilod</h1><div class="card">${S.me.photo ? `<img class="photo" src="${S.me.photo}" alt="Saját fotó">` : ""}<h2>${esc(S.me.name)}, ${S.me.age}</h2><p>${esc(S.me.bio)}</p>${pills(S.me)}
  <p class="mut">${S.me.times.join(", ")} · ${S.me.area}<br>Keresett kor: ${S.me.min}–${S.me.max}</p></div>
  <button data-do="nav" data-id="edit">Szerkesztés</button><button class="alt" data-do="wipe">Fiók és minden adat törlése</button>`;
}
function render() {
  if (!S.me) { app.innerHTML = form(); return; }
  newDay();
  const tabs = [["swipe", "Felfedezés"], ["recs", "Ajánlott"], ["matches", `Párok (${Object.keys(S.matches).length})`], ["premium", "⭐"], ["profile", "Profil"]];
  app.innerHTML = `<nav>${tabs.map(t => `<button class="${view === t[0] ? "" : "alt"}" data-do="nav" data-id="${t[0]}">${t[1]}</button>`).join("")}</nav>` +
    ({swipe, recs: recsView, matches, premium, profile, edit: form, chat})[view]() +
    (pop ? `<div class="pop"><div class="card"><div class="av">🎉</div><h1>Ez egy pár!</h1><p>${person(pop).name} is kedvel téged.</p><button data-do="open" data-id="${pop}">5 randihely megnézése</button><button class="alt" data-do="close">Tovább húzok</button></div></div>` : "");
}
function like(id, swiped) {
  S.seen.push(id);
  if (swiped) S.used++;
  if (person(id).likesYou) { S.matches[id] = {at: Date.now(), log: [], date: ""}; pop = id; } // demó: a profilok harmada viszontkedvel
}
function act(name, id, el) {
  if (name === "bio") {
    const f = el.form, a = new FormData(f).getAll("acts");
    f.bio.value = a.length ? `Szívesen mennék veled: ${a.join(", ").toLowerCase()}. A többit kiderítjük élőben.` : "Jelölj be előbb pár programot!";
    return;
  }
  if (name === "ice") { el.form.t.value = `Szia! Látom, neked is bejön ez: ${id.toLowerCase()}. Van kedvenc helyed?`; return; }
  if (name === "wipe") {
    if (!el.dataset.sure) { el.dataset.sure = 1; el.textContent = "Biztos? Koppints még egyszer"; return; }
    S = fresh(); view = "swipe"; photo = ""; try { localStorage.removeItem(KEY); } catch (x) {} render(); return;
  }
  note = "";
  if (name === "nav") view = id;
  if (name === "skip") { S.seen.push(id); S.used++; }
  if (name === "like") like(id, true);
  if (name === "rskip") S.seen.push(id);
  if (name === "rlike") like(id, false);
  if (name === "close") pop = null;
  if (name === "open") { open = id; view = "chat"; pop = null; }
  if (name === "date") { const m = S.matches[open], x = plans(person(open))[id]; m.date = `${x.place} (${x.t}) – ${x.when.toLowerCase()}`; m.log.push([1, "Legyen ez: " + m.date], [0, "Szuper, benne vagyok! 🙂"]); }
  if (name === "block") { S.blocked.push(open); delete S.matches[open]; view = "matches"; }
  if (name === "prem") S.premium = !S.premium;
  save(); render();
  if (["nav", "open", "block"].includes(name)) scrollTo(0, 0);
}
app.addEventListener("click", e => { const b = e.target.closest("[data-do]"); if (b) act(b.dataset.do, b.dataset.id, b); });
let drag = null;
app.addEventListener("pointerdown", e => { const c = e.target.closest(".swipe"); if (c) drag = {c, x: e.clientX}; });
addEventListener("pointermove", e => { if (drag) drag.c.style.transform = `translateX(${e.clientX - drag.x}px) rotate(${(e.clientX - drag.x) / 25}deg)`; });
addEventListener("pointerup", e => { if (!drag) return; const d = e.clientX - drag.x, c = drag.c; drag = null; if (Math.abs(d) > 90) act(d > 0 ? "like" : "skip", c.dataset.id); else c.style.transform = ""; });
addEventListener("pointercancel", () => { if (drag) drag.c.style.transform = ""; drag = null; });
app.addEventListener("change", e => { // saját fotó kicsinyítése
  const file = e.target.id === "ph" && e.target.files[0]; if (!file) return;
  const img = new Image(), url = URL.createObjectURL(file);
  img.onload = () => { const c = document.createElement("canvas"), k = Math.min(1, 600 / Math.max(img.width, img.height)); c.width = img.width * k; c.height = img.height * k; c.getContext("2d").drawImage(img, 0, 0, c.width, c.height); photo = c.toDataURL("image/jpeg", .8); URL.revokeObjectURL(url); };
  img.src = url;
});
app.addEventListener("submit", e => {
  e.preventDefault();
  const d = new FormData(e.target);
  if (e.target.id === "f") {
    const me = {name: d.get("name").trim(), age: +d.get("age"), area: d.get("area"), want: d.get("want"), min: +d.get("min") || Math.max(18, +d.get("age") - 8), max: +d.get("max") || Math.min(65, +d.get("age") + 8), bio: d.get("bio").trim(), acts: d.getAll("acts"), times: d.getAll("times"), photo: photo || (S.me && S.me.photo) || ""};
    const bad = !me.name ? "Add meg a neved." : me.age < 18 || me.age > 65 ? "Az app 18 és 65 év között használható." : me.min < 18 || me.max > 65 || me.min > me.max ? "A keresett kor 18–65 között legyen." : me.acts.length < 2 ? "Válassz legalább 2 programot." : !me.times.length ? "Válassz időpontot." : !S.me && !d.get("ok") ? "Az induláshoz fogadd el a feltételt." : BAD.test(me.name + " " + me.bio) ? "A név vagy bemutatkozás tiltott tartalmat tartalmaz." : "";
    if (bad) { e.target.querySelector(".err").textContent = bad; return; }
    view = S.me ? "profile" : "swipe"; S.me = me; S.recs = null;
  } else {
    const t = d.get("t").trim(); if (!t) return;
    if (BAD.test(t)) { e.target.querySelector(".err").textContent = "Ezt nem küldjük el: sértő, pénzkérő vagy linket tartalmazó üzenet."; return; }
    const log = S.matches[open].log;
    log.push([1, t]);
    if (log.length === 1) log.push([0, "Szia! Örülök, hogy írtál. Válasszunk helyet fentről?"]);
  }
  note = ""; save(); render(); scrollTo(0, 0);
});
render();
