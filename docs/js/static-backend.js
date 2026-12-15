"use strict";
/*
 * Backend local pour la version statique (GitHub Pages, sans PHP).
 * Reproduit l'API du GameController Laravel, mais tout est sauvegardé
 * dans le localStorage de l'appareil : Pokédex et classement sont LOCAUX.
 * (Ici le client est son propre serveur : aucune protection anti-triche n'a de sens.)
 */
(() => {
  const DIFFS = { facile: 6, normal: 10, difficile: 15, expert: 21, maitre: 32 };
  const KEY = "m150.static";
  const PSEUDO_RE = /^[\p{L}\p{N} _.\-]{1,16}$/u;

  function load() {
    try {
      const d = JSON.parse(localStorage.getItem(KEY));
      if (d && Array.isArray(d.owned) && typeof d.games === "object") return d;
    } catch {}
    return { owned: [], games: {}, pseudo: null };
  }
  const save = d => { try { localStorage.setItem(KEY, JSON.stringify(d)); } catch {} };
  let db = load();
  let current = null; // partie en cours (en mémoire)

  // même formule que Game::computePoints() côté Laravel
  const points = (pairs, moves, seconds) =>
    Math.round(pairs * 100 * pairs / Math.max(moves, pairs)) + Math.max(0, pairs * 8 - seconds) * 5;

  const board = diff => (db.games[diff] || []).slice().sort((a, b) => b.points - a.points || a.seconds - b.seconds).slice(0, 10);
  const fail = msg => { throw new Error(msg); };

  window.memoryBackend = {
    boot() {
      return {
        owned: db.owned,
        pseudo: db.pseudo,
        leaderboards: Object.fromEntries(Object.keys(DIFFS).map(k => [k, board(k)])),
      };
    },

    async handle(method, url, body) {
      if (method === "POST" && url === "/parties") {
        if (!(body.difficulty in DIFFS) || !["solo", "duo"].includes(body.mode)) fail("Paramètres invalides.");
        if (body.pseudo) { if (!PSEUDO_RE.test(body.pseudo)) fail("Pseudo invalide."); db.pseudo = body.pseudo; save(db); }
        const seed = crypto.getRandomValues(new Uint32Array(2));
        current = { id: Date.now(), difficulty: body.difficulty, mode: body.mode, startedAt: performance.now() };
        return { game_id: current.id, pairs: DIFFS[body.difficulty], seed_lo: seed[0], seed_hi: seed[1] || 1 };
      }

      const m = url.match(/^\/parties\/(\d+)\/fin$/);
      if (method === "POST" && m) {
        if (!current || String(current.id) !== m[1]) fail("Partie inconnue.");
        const g = current; current = null;
        const pairs = DIFFS[g.difficulty];
        const seconds = Math.floor((performance.now() - g.startedAt) / 1000);
        const owned = new Set(db.owned);
        const fresh = body.caught.filter(id => Number.isInteger(id) && id >= 1 && id <= 150 && !owned.has(id));
        db.owned = [...owned, ...fresh];

        let pts = null, rank = null;
        if (g.mode === "solo") {
          pts = points(pairs, body.moves, seconds);
          (db.games[g.difficulty] ||= []).push({ pseudo: db.pseudo || "Moi", points: pts, moves: body.moves, seconds });
          db.games[g.difficulty] = db.games[g.difficulty]
            .sort((a, b) => b.points - a.points || a.seconds - b.seconds).slice(0, 50); // on garde les 50 meilleures
          rank = db.games[g.difficulty].filter(r => r.points > pts).length + 1;
        }
        save(db);
        return { points: pts, seconds, new: fresh, dex_count: db.owned.length, rank, leaderboard: board(g.difficulty) };
      }

      if (method === "DELETE" && url === "/pokedex") {
        db = { owned: [], games: {}, pseudo: db.pseudo }; save(db);
        return { ok: true };
      }
      fail("Route inconnue.");
    },
  };
})();
