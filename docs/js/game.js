"use strict";
/*
 * Memory des 150 — couche d'affichage.
 * Les règles sont dans le moteur Rust (public/wasm/memory_engine.wasm),
 * la sauvegarde, le chrono officiel et les points sont calculés par Laravel.
 */

// ---------- Données envoyées par Laravel ----------
const BOOT = JSON.parse(document.getElementById("boot").textContent);
// Version statique (GitHub Pages) : pas de serveur, static-backend.js remplace l'API Laravel
const BACKEND = window.memoryBackend || null;
if (BACKEND) Object.assign(BOOT, BACKEND.boot());
const POKEMON = new Map(BOOT.pokemon.map(p => [p.id, p]));
const DIFFS = BOOT.difficulties;
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content ?? "";
let owned = new Set(BOOT.owned);
let leaderboards = BOOT.leaderboards;

const TYPE_LABEL = {
  plante: "Plante", feu: "Feu", eau: "Eau", insecte: "Insecte", normal: "Normal", poison: "Poison",
  electrik: "Électrik", sol: "Sol", fee: "Fée", combat: "Combat", psy: "Psy", roche: "Roche",
  spectre: "Spectre", glace: "Glace", dragon: "Dragon",
};
const img = id => `https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/${id}.png`;
const pad = n => "#" + String(n).padStart(3, "0");
const nameOf = id => POKEMON.get(id)?.name ?? "?";
const typeColor = id => `var(--t-${POKEMON.get(id)?.type ?? "normal"})`;

// ---------- Helpers DOM (jamais d'innerHTML avec des données) ----------
const $ = id => document.getElementById(id);
function el(tag, cls, text) {
  const e = document.createElement(tag);
  if (cls) e.className = cls;
  if (text !== undefined) e.textContent = text;
  return e;
}
function pokeImg(id, alt) {
  const i = el("img"); i.src = img(id); i.alt = alt ?? nameOf(id); i.loading = "lazy"; i.draggable = false;
  return i;
}
const fmtTime = s => `${Math.floor(s / 60)}:${String(s % 60).padStart(2, "0")}`;
let toastT;
function toast(msg) {
  const t = $("toast"); t.textContent = msg; t.classList.add("show");
  clearTimeout(toastT); toastT = setTimeout(() => t.classList.remove("show"), 1500);
}
const prefs = {
  get() { try { return JSON.parse(localStorage.getItem("m150.prefs")) || {}; } catch { return {}; } },
  set(v) { try { localStorage.setItem("m150.prefs", JSON.stringify(v)); } catch {} },
};

// ---------- API Laravel ----------
async function api(method, url, body) {
  if (BACKEND) return BACKEND.handle(method, url, body);
  const res = await fetch(url, {
    method,
    headers: { "Content-Type": "application/json", "Accept": "application/json", "X-CSRF-TOKEN": CSRF },
    body: body ? JSON.stringify(body) : undefined,
    credentials: "same-origin",
  });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new Error(data.message || `Erreur ${res.status}`);
  return data;
}

// ---------- Moteur Rust / WebAssembly ----------
let engine = null;
async function loadEngine() {
  const url = "wasm/memory_engine.wasm"; // relatif : marche sous / et sous /pokemon-memory/
  let result;
  try {
    result = await WebAssembly.instantiateStreaming(fetch(url), {});
  } catch {
    // repli si le serveur n'envoie pas le type MIME application/wasm
    const bytes = await (await fetch(url)).arrayBuffer();
    result = await WebAssembly.instantiate(bytes, {});
  }
  engine = result.instance.exports;
}
const FLIP = { INVALID: -1, FIRST: 1, MATCH: 2, MISS: 3, WIN: 4 };

// ---------- Navigation ----------
function show(id) {
  document.querySelectorAll(".screen").forEach(s => s.classList.toggle("active", s.id === id));
  if (id !== "screenGame") stopTimer();
  if (id === "screenMenu") renderMenu();
  if (id === "screenDex") renderDex();
  window.scrollTo(0, 0);
}
$("logo").onclick = $("navMenu").onclick = () => show("screenMenu");
$("navDex").onclick = () => show("screenDex");

// ---------- Accueil ----------
const settings = Object.assign({ diff: "normal", mode: "solo", lbTab: "normal" }, prefs.get());
if (!DIFFS.some(d => d.key === settings.diff)) settings.diff = "normal";
if (!["solo", "duo"].includes(settings.mode)) settings.mode = "solo";
if (!DIFFS.some(d => d.key === settings.lbTab)) settings.lbTab = settings.diff;
$("pseudo").value = BOOT.pseudo || "";

DIFFS.forEach(d => {
  const b = el("button", "btn choice", d.label);
  b.dataset.diff = d.key;
  b.appendChild(el("small", "", `${d.pairs} paires`));
  b.onclick = () => { settings.diff = d.key; settings.lbTab = d.key; syncChoices(); renderLeaderboard(); };
  $("diffChoices").appendChild(b);

  const t = el("button", "", d.label);
  t.dataset.tab = d.key;
  t.onclick = () => { settings.lbTab = d.key; syncChoices(); renderLeaderboard(); };
  $("lbTabs").appendChild(t);
});
document.querySelectorAll("[data-mode]").forEach(b => b.onclick = () => { settings.mode = b.dataset.mode; syncChoices(); });

function syncChoices() {
  document.querySelectorAll("[data-diff]").forEach(b => b.setAttribute("aria-pressed", b.dataset.diff === settings.diff));
  document.querySelectorAll("[data-mode]").forEach(b => b.setAttribute("aria-pressed", b.dataset.mode === settings.mode));
  document.querySelectorAll("[data-tab]").forEach(b => b.setAttribute("aria-pressed", b.dataset.tab === settings.lbTab));
  $("names").classList.toggle("show", settings.mode === "duo");
  prefs.set(settings);
}

function fillLeaderboard(list, rows) {
  list.replaceChildren();
  const me = $("pseudo").value.trim();
  if (!rows || !rows.length) { list.appendChild(el("li", "empty", "Personne pour l'instant. À toi de jouer !")); return; }
  rows.forEach(r => {
    const li = el("li", me && r.pseudo === me ? "me" : "");
    li.appendChild(el("span", "who", r.pseudo));
    li.appendChild(el("span", "det", `${r.moves} coups · ${fmtTime(r.seconds)}`));
    li.appendChild(el("span", "pts", `${r.points} pts`));
    list.appendChild(li);
  });
}
function renderLeaderboard() { fillLeaderboard($("lbList"), leaderboards[settings.lbTab]); }

function renderMenu() {
  $("dexCount").textContent = owned.size;
  $("dexBar").style.width = (owned.size / 150 * 100) + "%";
  const prev = $("dexPreview"); prev.replaceChildren();
  [...owned].slice(-14).reverse().forEach(id => prev.appendChild(pokeImg(id)));
  if (!owned.size) prev.textContent = "Aucun Pokémon pour l'instant. Lance une partie !";
  syncChoices();
  renderLeaderboard();
}

// ---------- Partie ----------
let game = null, timerId = null;
function stopTimer() { clearInterval(timerId); timerId = null; }

function preload(ids) {
  return Promise.all(ids.map(id => new Promise(res => {
    const i = new Image(); i.onload = i.onerror = () => res(); i.src = img(id);
  })));
}

async function startGame() {
  const duo = settings.mode === "duo";
  const token = Symbol();
  game = { token };
  show("screenGame");
  stopTimer();
  $("hud").replaceChildren();
  const board = $("board");
  board.style.gridTemplateColumns = "1fr"; board.style.maxWidth = "none";
  board.replaceChildren(el("div", "loading", "Préparation des Pokéballs…"));

  let srv;
  try {
    srv = await api("POST", "/parties", { difficulty: settings.diff, mode: settings.mode, pseudo: $("pseudo").value.trim() || null });
  } catch (e) {
    board.replaceChildren(el("div", "loading", "Impossible de démarrer : " + e.message));
    return;
  }

  // Le moteur Rust tire les Pokémon avec la graine donnée par le serveur
  engine.clear_owned();
  owned.forEach(id => engine.set_owned(id));
  engine.new_game(srv.pairs, duo ? 2 : 1, srv.seed_lo, srv.seed_hi);
  const pairs = engine.pairs();
  const picked = Array.from({ length: pairs }, (_, i) => engine.picked(i));
  const cards = Array.from({ length: engine.card_count() }, (_, i) => engine.card_pokemon(i));

  Object.assign(game, {
    id: srv.game_id, duo, pairs, picked, cards, nodes: [], open: [], newOnes: [], time: 0, started: false,
    diff: DIFFS.find(d => d.key === settings.diff),
    names: duo ? [$("p1").value.trim() || "Joueur 1", $("p2").value.trim() || "Joueur 2"] : null,
  });

  await preload(picked);
  if (game.token !== token) return; // partie relancée entre-temps
  buildBoard();
  renderHud();
}

function buildBoard() {
  const board = $("board"); board.replaceChildren();
  const COLS = { 6: 4, 10: 5, 15: 6, 21: 7, 32: 8 };
  const cols = window.innerWidth < 600 ? 4 : (COLS[game.pairs] || 6);
  board.style.gridTemplateColumns = `repeat(${cols}, 1fr)`;
  board.style.maxWidth = (cols * 130) + "px";
  game.cards.forEach((id, idx) => {
    const b = el("button", "card");
    b.setAttribute("aria-label", "Carte face cachée");
    const inner = el("div", "inner");
    const front = el("div", "face front");
    front.style.setProperty("--tc", typeColor(id));
    front.appendChild(el("div", "no", pad(id)));
    const im = pokeImg(id, ""); im.loading = "eager"; im.onerror = () => im.remove();
    front.appendChild(im);
    front.appendChild(el("div", "nm", nameOf(id)));
    inner.append(el("div", "face back"), front);
    b.appendChild(inner);
    b.onclick = () => onFlip(idx);
    game.nodes.push(b);
    board.appendChild(b);
  });
}

function renderHud() {
  const hud = $("hud"); hud.replaceChildren();
  const box = (label, value, cls) => {
    const d = el("div", cls || ""); d.appendChild(el("span", "", label)); d.appendChild(el("b", "", value)); return d;
  };
  if (game.duo) {
    const turn = engine.current_player();
    game.names.forEach((n, i) => hud.appendChild(box(n, String(engine.player_score(i)), "player" + (i === turn ? " on" : ""))));
  } else {
    hud.appendChild(box("Coups", String(engine.moves())));
    hud.appendChild(box("Temps", fmtTime(game.time)));
  }
  hud.appendChild(box("Paires", `${engine.found()} / ${game.pairs}`));
  const act = el("div", "acts");
  const r = el("button", "btn", "Recommencer"); r.onclick = startGame;
  const q = el("button", "btn", "Quitter"); q.onclick = () => show("screenMenu");
  act.append(r, q);
  hud.appendChild(act);
}

function onFlip(idx) {
  const r = engine.flip(idx);
  if (r === FLIP.INVALID) return;
  if (!game.started) {
    game.started = true;
    timerId = setInterval(() => { game.time++; if (!game.duo) renderHud(); }, 1000);
  }
  const node = game.nodes[idx];
  node.classList.add("flipped");
  node.setAttribute("aria-label", nameOf(game.cards[idx]));
  game.open.push(idx);

  if (r === FLIP.FIRST) return;
  const [a, b] = game.open; game.open = [];
  if (r === FLIP.MATCH || r === FLIP.WIN) {
    const id = game.cards[a];
    [a, b].forEach(i => game.nodes[i].classList.add("matched"));
    const isNew = !owned.has(id);
    if (isNew) game.newOnes.push(id);
    toast(`${nameOf(id)} ${isNew ? "rejoint ton Pokédex !" : "est attrapé !"}`);
    renderHud();
    if (r === FLIP.WIN) setTimeout(endGame, 650);
  } else { // FLIP.MISS : le moteur est verrouillé jusqu'à hide()
    [a, b].forEach(i => game.nodes[i].classList.add("miss"));
    renderHud();
    setTimeout(() => {
      [a, b].forEach(i => { game.nodes[i].classList.remove("flipped", "miss"); game.nodes[i].setAttribute("aria-label", "Carte face cachée"); });
      engine.hide();
      renderHud();
    }, 900);
  }
}

async function endGame() {
  stopTimer();
  const g = game;
  let res;
  try {
    res = await api("POST", `/parties/${g.id}/fin`, { moves: engine.moves(), caught: g.picked });
  } catch (e) {
    $("endTitle").textContent = "Partie non enregistrée";
    $("endText").textContent = e.message;
    $("endStats").replaceChildren(); $("endCaught").replaceChildren(); $("endLb").replaceChildren();
    $("endModal").classList.add("show");
    return;
  }
  res.new.forEach(id => owned.add(id));
  leaderboards[g.diff.key] = res.leaderboard;

  const stats = $("endStats"); stats.replaceChildren();
  const stat = (label, v) => { const d = el("div"); d.appendChild(el("b", "", v)); d.appendChild(el("span", "", label)); stats.appendChild(d); };
  const moves = engine.moves();

  if (g.duo) {
    const [s1, s2] = [engine.player_score(0), engine.player_score(1)];
    $("endTitle").textContent = s1 === s2 ? "Égalité !" : `${s1 > s2 ? g.names[0] : g.names[1]} gagne !`;
    stat(g.names[0], String(s1)); stat(g.names[1], String(s2)); stat("Temps", fmtTime(res.seconds));
    $("endLb").replaceChildren();
  } else {
    $("endTitle").textContent = moves === g.pairs ? "Sans faute !" : res.rank === 1 ? "Meilleur dresseur !" : "Bravo !";
    stat("Points", String(res.points)); stat("Coups", String(moves)); stat("Temps", fmtTime(res.seconds));
    stat("Classement", `${res.rank}ᵉ`);
    fillLeaderboard($("endLb"), res.leaderboard);
  }
  $("endText").textContent = `${g.diff.label} · ${g.pairs} paires · ${res.new.length} nouveau(x) Pokémon (${res.dex_count}/150)`;

  const caught = $("endCaught"); caught.replaceChildren();
  g.picked.forEach(id => {
    const f = el("figure");
    const i = pokeImg(id); i.style.setProperty("--tc", typeColor(id));
    f.appendChild(i);
    const isNew = res.new.includes(id);
    f.appendChild(el("figcaption", isNew ? "new" : "", (isNew ? "★ " : "") + nameOf(id)));
    caught.appendChild(f);
  });
  $("endModal").classList.add("show");
  $("againBtn").focus();
}

function closeModal() { $("endModal").classList.remove("show"); }
$("againBtn").onclick = () => { closeModal(); startGame(); };
$("toMenuBtn").onclick = () => { closeModal(); show("screenMenu"); };
$("toDexBtn").onclick = () => { closeModal(); show("screenDex"); };
$("startBtn").onclick = startGame;
document.addEventListener("keydown", e => {
  if (e.key === "Escape" && $("endModal").classList.contains("show")) { closeModal(); show("screenMenu"); }
});

// ---------- Pokédex ----------
function renderDex() {
  $("dexCount2").textContent = owned.size;
  const grid = $("dexGrid"); grid.replaceChildren();
  BOOT.pokemon.forEach(p => {
    const known = owned.has(p.id);
    const c = el("div", "cell" + (known ? "" : " unknown"));
    if (known) c.style.setProperty("--tc", typeColor(p.id));
    c.appendChild(el("div", "no", pad(p.id)));
    c.appendChild(pokeImg(p.id, known ? p.name : "Inconnu"));
    c.appendChild(el("div", "nm", known ? p.name : "???"));
    if (known) c.appendChild(el("div", "ty", TYPE_LABEL[p.type] || p.type));
    grid.appendChild(c);
  });
}
$("resetDex").onclick = async () => {
  if (!confirm("Effacer ton Pokédex et tes parties ?")) return;
  try { await api("DELETE", "/pokedex"); } catch (e) { toast(e.message); return; }
  owned = new Set();
  renderDex();
};

// ---------- Démarrage ----------
renderMenu();
loadEngine().then(() => {
  $("startBtn").disabled = false;
  $("startBtn").textContent = "Lancer la partie";
  $("engineInfo").textContent = "Moteur Rust/WebAssembly chargé ✓";
}).catch(e => {
  $("startBtn").textContent = "Moteur indisponible";
  $("engineInfo").textContent = "Erreur WebAssembly : " + e.message;
});
