"use strict";
// Demó: minden adat a böngészőben marad, a profilok kitaláltak, az "AI" egyszerű szabályok.
const ACTS = {
  "Kávé": ["Kávé a Gozsdu környékén", "Sétás kávézás a Margitszigeten"],
  "Túra": ["Könnyű túra a Normafánál", "Kilátó-séta a János-hegyen"],
  "Kvíz": ["Páros kocsmakvíz a belvárosban", "Társasjáték-kávézó"],
  "Koncert": ["Kis klubkoncert", "Jazz est"],
  "Múzeum": ["Kiállítás a Szépművészetiben", "Múzeumkert és Nemzeti Múzeum"],
  "Főzés": ["Közös főzőtanfolyam", "Piaci kóstoló a Nagycsarnokban"],
  "Kutyás séta": ["Kutyás séta a Városligetben", "Kutyabarát terasz"]
};
const TIMES = ["Hétköznap este", "Szombat", "Vasárnap"];
const PEOPLE = [
  ["p1","Anna",31,"n","☕",["Kávé","Múzeum"],["Szombat","Hétköznap este"],"Építész, a jó eszpresszó híve."],
  ["p2","Dóra",34,"n","🥾",["Túra","Kutyás séta"],["Szombat","Vasárnap"],"Hétvégén az erdőben talál rám a térerő nélkül."],
  ["p3","Eszter",29,"n","🎷",["Koncert","Kvíz"],["Hétköznap este"],"Orvos, aki a jazzben pihen."],
  ["p4","Réka",37,"n","🍲",["Főzés","Kávé"],["Vasárnap"],"A piacon kezdem a vasárnapot."],
  ["p5","Bence",33,"f","🧠",["Kvíz","Kávé"],["Hétköznap este","Szombat"],"Tanár, kvízben verhetetlen (majdnem)."],
  ["p6","Gergő",36,"f","🐕",["Kutyás séta","Túra"],["Vasárnap","Szombat"],"Bodza nevű vizslám dönt, kivel barátkozunk."],
  ["p7","Máté",30,"f","🎸",["Koncert","Múzeum"],["Szombat"],"Programozó és amatőr basszusgitáros."],
  ["p8","Ádám",39,"f","🍳",["Főzés","Kávé"],["Vasárnap","Hétköznap este"],"Kenyeret sütök, és ezt el is mondom."]
].map(a => ({id:a[0],name:a[1],age:a[2],g:a[3],icon:a[4],acts:a[5],times:a[6],bio:a[7]}));
const BAD = /(kurva|hülye|idióta|fasz|küldj (pénzt|képet)|bankszámla|kripto|https?:\/\/|www\.)/i;
const LIFE = 72 * 3600e3, KEY = "randiterv-v1", DAILY = 3;
const fresh = () => ({me:null, day:"", picks:[], seen:[], blocked:[], matches:{}});
let S = fresh();
try { S = Object.assign(fresh(), JSON.parse(localStorage.getItem(KEY)) || {}); } catch (e) {}
let view = "today", open = null, note = "";
const app = document.getElementById("app");
const save = () => { try { localStorage.setItem(KEY, JSON.stringify(S)); } catch (e) {} };
const esc = s => String(s).replace(/[&<>"']/g, c => "&#" + c.charCodeAt(0) + ";");
const person = id => PEOPLE.find(p => p.id === id);
const shared = (a, b) => a.filter(x => b.includes(x));
const score = p => shared(p.acts, S.me.acts).length * 2 + shared(p.times, S.me.times).length;
const chips = (name, list) => `<div class="chips">${list.map(x => `<label><input type="checkbox" name="${name}" value="${x}"> ${x}</label>`).join("")}</div>`;

function picks() {
  const day = new Date().toDateString();
  if (S.day !== day) {
    S.day = day;
    S.picks = PEOPLE.filter(p => (S.me.want === "x" || p.g === S.me.want) && !S.seen.includes(p.id) && !S.blocked.includes(p.id))
      .sort((a, b) => score(b) - score(a)).slice(0, DAILY).map(p => p.id);
    save();
  }
  return S.picks.filter(id => !S.seen.includes(id) && !S.blocked.includes(id)).map(person);
}
function plans(p) {
  const acts = shared(p.acts, S.me.acts), pool = acts.length ? acts : p.acts;
  const when = shared(p.times, S.me.times)[0] || p.times[0];
  return [0, 1, 2].map(i => `${ACTS[pool[i % pool.length]][Math.floor(i / pool.length) % 2]} – ${when.toLowerCase()}`);
}
const state = m => m.date ? "✅ Randi egyeztetve" : Date.now() - m.at > LIFE ? "⌛ Lejárt" : `⏳ ${Math.ceil((LIFE - Date.now() + m.at) / 3600e3)} óra van hátra`;

function onboarding() {
  return `<h1>Randiterv</h1><p>Kevesebb chat, több randi. Budapest, 28–40 év.</p>
  <p class="mut">Demó: a profilok kitaláltak, az adataid csak ebben a böngészőben maradnak.</p>
  <form id="f" class="card">
  <label>Keresztneved<input type="text" name="name" maxlength="30" required></label>
  <label>Életkorod<input type="number" name="age" min="18" max="99" required></label>
  <label>Kit keresel?<select name="want"><option value="n">Nőt</option><option value="f">Férfit</option><option value="x">Bárkit</option></select></label>
  <label>Mit csinálnál szívesen egy randin?</label>${chips("acts", Object.keys(ACTS))}
  <label>Mikor érsz rá?</label>${chips("times", TIMES)}
  <label>Bemutatkozás<textarea name="bio" rows="3" maxlength="200"></textarea></label>
  <button type="button" class="alt" data-do="bio">✨ Segíts megírni</button>
  <label style="font-weight:400"><input type="checkbox" name="ok" required> Elmúltam 18, és elfogadom, hogy a megadott adatokat a demó itt tárolja.</label>
  <p class="err">${esc(note)}</p><button>Kezdjük</button></form>`;
}
function today() {
  const list = picks();
  return `<h1>Mai ajánlásaid</h1><p class="mut">Naponta legfeljebb ${DAILY}. Nincs végtelen húzogatás.</p>` +
    (list.map(p => `<div class="card"><div class="av">${p.icon}</div><h2>${p.name}, ${p.age}</h2><p>${p.bio}</p>
    <p class="mut">Közös program: ${shared(p.acts, S.me.acts).join(", ") || "még nincs"}<br>Közös időpont: ${shared(p.times, S.me.times).join(", ") || "még nincs"}</p>
    <button data-do="like" data-id="${p.id}">Randiznék vele</button><button class="alt" data-do="skip" data-id="${p.id}">Most nem</button></div>`).join("")
    || `<div class="card">Mára elfogytak. Nézd meg a párjaidat, vagy gyere vissza holnap.</div>`);
}
function matches() {
  const ids = Object.keys(S.matches);
  return `<h1>Párjaid</h1>` + (ids.map(id => `<div class="card"><h2>${person(id).icon} ${person(id).name}</h2><p class="mut">${state(S.matches[id])}</p>
  <button data-do="open" data-id="${id}">Megnyitás</button></div>`).join("") || `<div class="card">Még nincs párod.</div>`);
}
function chat() {
  const p = person(open), m = S.matches[open], dead = !m.date && Date.now() - m.at > LIFE;
  const tip = shared(p.acts, S.me.acts)[0] || p.acts[0];
  return `<button class="alt" data-do="nav" data-id="matches">← Vissza</button><h1>${p.icon} ${p.name}</h1><p class="mut">${state(m)}</p>
  <div class="card"><h2>✨ Javasolt programok</h2>${m.date ? `<p>${esc(m.date)}</p>` : dead ? "<p>Ez a pár lejárt.</p>" : plans(p).map((t, i) => `<button class="alt" data-do="date" data-id="${i}">${t}</button>`).join("")}</div>
  <div class="card">${m.log.map(x => `<div class="msg ${x[0] ? "me" : ""}">${esc(x[1])}</div>`).join("") || `<p class="mut">Írj elsőként!</p>`}
  ${dead ? "" : `<form id="c"><input type="text" name="t" maxlength="300" placeholder="Üzenet" autocomplete="off"><p class="err">${esc(note)}</p>
  <button>Küldés</button><button type="button" class="alt" data-do="ice" data-id="${tip}">✨ Beszélgetésindító</button></form>`}</div>
  <button class="alt" data-do="block">Jelentés és tiltás</button>`;
}
function profile() {
  return `<h1>Profilod</h1><div class="card"><h2>${esc(S.me.name)}, ${S.me.age}</h2><p>${esc(S.me.bio)}</p>
  <p class="mut">${S.me.acts.join(", ")}<br>${S.me.times.join(", ")}</p></div>
  <button class="alt" data-do="wipe">Fiók és minden adat törlése</button>`;
}
function render() {
  if (!S.me) { app.innerHTML = onboarding(); return; }
  const tabs = [["today","Ma"],["matches","Párok"],["profile","Profil"]];
  app.innerHTML = `<nav>${tabs.map(t => `<button class="${view === t[0] ? "" : "alt"}" data-do="nav" data-id="${t[0]}">${t[1]}</button>`).join("")}</nav>` +
    ({today, matches, profile, chat})[view]();
}
app.addEventListener("click", e => {
  const b = e.target.closest("[data-do]"); if (!b) return;
  const id = b.dataset.id, act = b.dataset.do;
  if (act === "bio") { // nem rajzolunk újra, hogy a kitöltött mezők megmaradjanak
    const f = b.form, a = new FormData(f).getAll("acts");
    f.bio.value = a.length ? `Szívesen mennék veled: ${a.join(", ").toLowerCase()}. A többit kiderítjük élőben.` : "Jelölj be előbb pár programot!";
    return;
  }
  if (act === "ice") { b.form.t.value = `Szia! Látom, neked is bejön ez: ${id.toLowerCase()}. Van kedvenc helyed?`; return; }
  note = "";
  if (act === "nav") view = id;
  if (act === "skip") S.seen.push(id);
  if (act === "like") { S.seen.push(id); S.matches[id] = {at: Date.now(), log: [], date: ""}; open = id; view = "chat"; } // demó: minden kedvelés kölcsönös
  if (act === "open") { open = id; view = "chat"; }
  if (act === "date") { const m = S.matches[open]; m.date = plans(person(open))[id]; m.log.push([1, "Legyen ez: " + m.date], [0, "Szuper, benne vagyok! 🙂"]); }
  if (act === "block") { S.blocked.push(open); delete S.matches[open]; view = "matches"; }
  if (act === "wipe") {
    if (!b.dataset.sure) { b.dataset.sure = 1; b.textContent = "Biztos? Koppints még egyszer"; return; }
    S = fresh(); view = "today"; try { localStorage.removeItem(KEY); } catch (x) {} render(); return;
  }
  save(); render(); scrollTo(0, 0);
});
app.addEventListener("submit", e => {
  e.preventDefault();
  const d = new FormData(e.target);
  if (e.target.id === "f") {
    const me = {name: d.get("name").trim(), age: +d.get("age"), want: d.get("want"), bio: d.get("bio").trim(), acts: d.getAll("acts"), times: d.getAll("times")};
    const bad = !me.name ? "Add meg a neved." : me.age < 18 ? "Csak 18 év felett." : !me.acts.length || !me.times.length ? "Válassz legalább egy programot és egy időpontot." : BAD.test(me.name + " " + me.bio) ? "A név vagy bemutatkozás tiltott tartalmat tartalmaz." : "";
    if (bad) { e.target.querySelector(".err").textContent = bad; return; }
    S.me = me;
  } else {
    const t = d.get("t").trim(); if (!t) return;
    if (BAD.test(t)) { e.target.querySelector(".err").textContent = "Ezt nem küldjük el: sértő, pénzkérő vagy linket tartalmazó üzenet."; return; }
    const log = S.matches[open].log;
    log.push([1, t]);
    if (log.length === 1) log.push([0, "Szia! Örülök, hogy írtál. Válasszunk programot fentről?"]);
  }
  note = ""; save(); render();
});
render();
