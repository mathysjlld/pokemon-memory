# Memory des 150

Jeu de memory avec les 150 premiers Pokémon. Jeu de fan non officiel, sans but commercial.

**Jouer en ligne : https://mathysjlld.github.io/pokemon-memory/** (version statique, voir plus bas)

## Architecture

| Couche | Techno | Rôle |
|---|---|---|
| Moteur de jeu | **Rust → WebAssembly** (`engine/`) | tirage des Pokémon, mélange, retournement, paires, tours en duo |
| Affichage | JavaScript (`public/js/game.js`) + CSS | dessine le plateau, transmet les clics au moteur |
| Serveur | **Laravel 13** + SQLite | Pokédex, parties, classement, chrono officiel, calcul des points |

Le moteur n'a **aucune dépendance** : il exporte des fonctions `extern "C"` (entiers uniquement), chargées avec `WebAssembly.instantiate`.

## Lancer

```powershell
.\demarrer.ps1          # recompile le .wasm si lib.rs a changé, puis http://127.0.0.1:8000
```

Première installation sur une autre machine : `composer install`, copier `.env.example` en `.env`, `php artisan key:generate`, `php artisan migrate --seed`, et pour Rust : `rustup target add wasm32-unknown-unknown`.

## Tests

```powershell
cd engine; cargo test      # 6 tests du moteur (règles)
php artisan test           # 12 tests Laravel (API, anti-triche, sécurité)
```

## Sécurité (ce qui est en place)

- **Ne jamais faire confiance au client** : la graine de la partie est tirée par le serveur, le temps est mesuré par le serveur (`started_at` → fin), les points sont calculés côté serveur. Une partie ne peut être terminée qu'une fois (409), seulement par son dresseur (403), et pas en moins d'1 s par paire (422).
- **Validation** : coups ≥ nombre de paires, Pokémon distincts entre 1 et 150, pseudo limité à lettres/chiffres/espace/`_.-`.
- **XSS** : affichage via `textContent` uniquement, données initiales injectées avec `@json` (échappe `<`, `>`, `&`, quotes).
- **CSRF** : middleware `PreventRequestForgery` (jeton `X-CSRF-TOKEN` ou `Sec-Fetch-Site: same-origin`) ; une requête d'une autre origine reçoit 419.
- **En-têtes** : CSP stricte (`script-src 'self' 'wasm-unsafe-eval'`, images limitées à PokéAPI), `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`.
- **Identité** : cookie `trainer` d'un an, chiffré et signé (APP_KEY) → impossible d'usurper un autre dresseur en le modifiant.
- **Anti-spam** : `throttle:30,1` sur les routes d'écriture.

Limite connue : le nombre de coups reste déclaré par le client (le serveur vérifie seulement qu'il est plausible). Pour l'éliminer, il faudrait rejouer la partie côté serveur (envoyer la liste des clics et exécuter le même moteur Rust en PHP via FFI ou en natif).

## Version en ligne (GitHub Pages)

GitHub Pages ne sert que des fichiers statiques (pas de PHP). `php artisan pages:export` génère `docs/` à partir de la même vue Blade, du même CSS et du même moteur Rust/WASM ; l'API Laravel y est remplacée par `static/static-backend.js` (Pokédex et classement sauvegardés sur l'appareil, CSP en balise meta). Le classement mondial et l'anti-triche serveur n'existent que dans la version Laravel.
