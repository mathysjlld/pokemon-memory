<?php

namespace App\Console\Commands;

use App\Models\Game;
use App\Models\Pokemon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Génère la version statique du jeu dans docs/ (servie par GitHub Pages).
 * Même vue Blade, même CSS, même moteur Rust/WASM ; l'API Laravel est
 * remplacée par static/static-backend.js (sauvegarde locale).
 */
class ExportPages extends Command
{
    protected $signature = 'pages:export {--out=docs}';
    protected $description = 'Exporte la version statique (GitHub Pages) du Memory des 150';

    public function handle(): int
    {
        $out = base_path($this->option('out'));
        $wasm = public_path('wasm/memory_engine.wasm');
        if (! File::exists($wasm)) {
            $this->error('Moteur absent : lance engine/build.ps1 d\'abord.');

            return self::FAILURE;
        }

        File::deleteDirectory($out);
        File::ensureDirectoryExists("$out/css");
        File::ensureDirectoryExists("$out/js");
        File::ensureDirectoryExists("$out/wasm");

        $html = view('game', ['boot' => [
            'pokemon'      => Pokemon::orderBy('id')->get(['id', 'name', 'type']),
            'owned'        => [],
            'pseudo'       => null,
            'difficulties' => collect(Game::DIFFICULTIES)
                ->map(fn ($d, $key) => ['key' => $key, 'label' => $d[0], 'pairs' => $d[1]])->values(),
            'leaderboards' => (object) [],
            'bests'        => (object) [],
        ]])->render();

        $base = rtrim(asset(''), '/').'/';
        $csp = "default-src 'self'; script-src 'self' 'wasm-unsafe-eval'; style-src 'self'; "
             ."img-src 'self' https://raw.githubusercontent.com data:; connect-src 'self'; object-src 'none'; base-uri 'self'";

        $html = str_replace($base, '', $html); // URLs absolues -> relatives
        $html = preg_replace('#\s*<meta name="csrf-token"[^>]*>#', '', $html);
        $html = str_replace(
            '<meta name="viewport"',
            '<meta http-equiv="Content-Security-Policy" content="'.$csp.'">'."\n    ".'<meta name="viewport"',
            $html
        );
        $html = str_replace(
            '<script src="js/game.js" defer></script>',
            '<script src="js/static-backend.js" defer></script>'."\n".'<script src="js/game.js" defer></script>',
            $html
        );
        $html = str_replace('<h2>Classement</h2>', '<h2>Classement (cet appareil)</h2>', $html);
        $html = str_replace('Serveur : Laravel.', 'Version en ligne : sauvegarde sur cet appareil.', $html);

        File::put("$out/index.html", $html);
        File::copy(public_path('css/game.css'), "$out/css/game.css");
        File::copy(public_path('js/game.js'), "$out/js/game.js");
        File::copy(base_path('static/static-backend.js'), "$out/js/static-backend.js");
        File::copy($wasm, "$out/wasm/memory_engine.wasm");
        File::put("$out/.nojekyll", ''); // GitHub Pages : servir les fichiers tels quels

        $this->info("Export OK -> $out");

        return self::SUCCESS;
    }
}
