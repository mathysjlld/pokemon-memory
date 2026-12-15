<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Memory des 150</title>
    <link rel="stylesheet" href="{{ asset('css/game.css') }}">
</head>
<body>

<header class="dex-top">
    <div class="bar">
        <button class="brand" id="logo" aria-label="Accueil">
            <span class="lens" aria-hidden="true"></span>
            <span class="lights" aria-hidden="true"><i></i><i></i><i></i></span>
            <span class="wordmark">MEMORY<small>des 150</small></span>
        </button>
        <nav>
            <button class="btn" id="navMenu">Accueil</button>
            <button class="btn" id="navDex">Pokédex</button>
        </nav>
    </div>
</header>

<main>
    {{-- ACCUEIL --}}
    <section class="screen active" id="screenMenu">
        <div class="hero">
            <div class="panel setup">
                <h1>Attrape-les tous… par paires !</h1>
                <p class="lead">Chaque partie tire des Pokémon au hasard parmi les 150 premiers. Chaque paire trouvée rejoint ton Pokédex.</p>

                <label class="field">
                    <span>Ton nom de dresseur</span>
                    <input id="pseudo" maxlength="16" placeholder="Sacha, Ondine…" autocomplete="nickname">
                </label>

                <fieldset>
                    <legend>Difficulté</legend>
                    <div class="choices" id="diffChoices"></div>
                </fieldset>

                <fieldset>
                    <legend>Mode</legend>
                    <div class="choices">
                        <button class="btn choice" data-mode="solo" aria-pressed="true">Solo</button>
                        <button class="btn choice" data-mode="duo" aria-pressed="false">2 joueurs</button>
                    </div>
                    <div class="names" id="names">
                        <input id="p1" maxlength="16" placeholder="Joueur 1" aria-label="Nom du joueur 1">
                        <input id="p2" maxlength="16" placeholder="Joueur 2" aria-label="Nom du joueur 2">
                    </div>
                </fieldset>

                <button class="btn go" id="startBtn" disabled>Chargement du moteur…</button>
                <p class="engine-info" id="engineInfo"></p>
            </div>

            <aside class="side">
                <div class="panel">
                    <h2>Ton Pokédex</h2>
                    <div class="count"><b id="dexCount">0</b> / 150 attrapés</div>
                    <div class="progress"><div id="dexBar"></div></div>
                    <div class="preview" id="dexPreview"></div>
                </div>
                <div class="panel">
                    <h2>Classement</h2>
                    <div class="tabs" id="lbTabs"></div>
                    <ol class="lb" id="lbList"></ol>
                </div>
            </aside>
        </div>
    </section>

    {{-- JEU --}}
    <section class="screen" id="screenGame">
        <div class="hud" id="hud"></div>
        <div class="board" id="board"></div>
    </section>

    {{-- POKÉDEX --}}
    <section class="screen" id="screenDex">
        <div class="panel dex-head">
            <div>
                <h1>Pokédex</h1>
                <p><b id="dexCount2">0</b> / 150 — une paire trouvée = un Pokémon enregistré</p>
            </div>
            <button class="btn danger" id="resetDex">Réinitialiser</button>
        </div>
        <div class="dex" id="dexGrid"></div>
    </section>
</main>

<div class="modal" id="endModal" role="dialog" aria-modal="true" aria-labelledby="endTitle">
    <div class="box">
        <h2 id="endTitle">Bravo !</h2>
        <p id="endText"></p>
        <div class="stats" id="endStats"></div>
        <div class="caught" id="endCaught"></div>
        <ol class="lb small" id="endLb"></ol>
        <div class="actions">
            <button class="btn go" id="againBtn">Rejouer</button>
            <button class="btn" id="toMenuBtn">Accueil</button>
            <button class="btn" id="toDexBtn">Voir le Pokédex</button>
        </div>
    </div>
</div>

<div class="toast" id="toast" role="status"></div>

<footer>Jeu de fan non officiel, sans but commercial. Pokémon et les noms associés appartiennent à Nintendo, Game Freak et The Pokémon Company. Images : PokéAPI. Moteur de jeu : Rust → WebAssembly · Serveur : Laravel.</footer>

{{-- Données initiales : @json échappe < > & ' " → impossible de sortir de la balise (XSS) --}}
<script type="application/json" id="boot">@json($boot)</script>
<script src="{{ asset('js/game.js') }}" defer></script>
</body>
</html>
