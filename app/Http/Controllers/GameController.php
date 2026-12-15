<?php

namespace App\Http\Controllers;

use App\Models\Capture;
use App\Models\Game;
use App\Models\Pokemon;
use App\Models\Trainer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GameController extends Controller
{
    public function index(): View
    {
        $trainer = Trainer::current();

        return view('game', [
            'boot' => [
                'pokemon'      => Pokemon::orderBy('id')->get(['id', 'name', 'type']),
                'owned'        => $trainer->captures()->pluck('pokemon_id'),
                'pseudo'       => $trainer->pseudo,
                'difficulties' => collect(Game::DIFFICULTIES)
                    ->map(fn ($d, $key) => ['key' => $key, 'label' => $d[0], 'pairs' => $d[1]])
                    ->values(),
                'leaderboards' => collect(Game::DIFFICULTIES)->keys()
                    ->mapWithKeys(fn ($key) => [$key => $this->leaderboard($key)]),
                'bests'        => $this->bests($trainer),
            ],
        ]);
    }

    /** Début de partie : le SERVEUR choisit la graine et note l'heure de départ. */
    public function start(Request $request): JsonResponse
    {
        $data = $request->validate([
            'difficulty' => ['required', Rule::in(array_keys(Game::DIFFICULTIES))],
            'mode'       => ['required', Rule::in(['solo', 'duo'])],
            'pseudo'     => ['nullable', 'string', 'max:16', 'regex:/^[\pL\pN _.\-]+$/u'],
        ]);

        $trainer = Trainer::current();
        if (! empty($data['pseudo'])) {
            $trainer->update(['pseudo' => trim($data['pseudo'])]);
        }

        $seed = random_int(1, PHP_INT_MAX);
        $game = $trainer->games()->create([
            'difficulty' => $data['difficulty'],
            'mode'       => $data['mode'],
            'seed'       => $seed,
            'started_at' => now(),
        ]);

        return response()->json([
            'game_id' => $game->id,
            'pairs'   => $game->pairs(),
            // la graine 64 bits est coupée en deux u32 pour le moteur Rust
            'seed_lo' => $seed & 0xFFFFFFFF,
            'seed_hi' => $seed >> 32,
        ]);
    }

    /** Fin de partie : validation stricte, temps et points calculés ici. */
    public function finish(Request $request, Game $game): JsonResponse
    {
        $trainer = Trainer::current();
        abort_unless($game->trainer_id === $trainer->id, 403, 'Cette partie ne t\'appartient pas.');
        abort_if($game->finished_at !== null, 409, 'Partie déjà terminée.');

        $pairs = $game->pairs();
        $data = $request->validate([
            'moves'     => ['required', 'integer', "min:$pairs", 'max:5000'],
            'caught'    => ['required', 'array', "size:$pairs"],
            'caught.*'  => ['integer', 'between:1,150', 'distinct'],
        ]);

        // Le chrono vient du serveur : le client ne peut pas déclarer un faux temps.
        $seconds = (int) $game->started_at->diffInSeconds(now());
        abort_if($seconds < $pairs, 422, 'Partie trop rapide pour être humaine.');

        $points = $game->mode === 'solo' ? Game::computePoints($pairs, $data['moves'], $seconds) : null;
        $game->update([
            'finished_at' => now(),
            'moves'       => $data['moves'],
            'seconds'     => $seconds,
            'points'      => $points,
        ]);

        $already = $trainer->captures()->pluck('pokemon_id');
        $new = collect($data['caught'])->diff($already)->values();
        Capture::insertOrIgnore($new->map(fn ($id) => [
            'trainer_id' => $trainer->id, 'pokemon_id' => $id, 'created_at' => now(), 'updated_at' => now(),
        ])->all());

        return response()->json([
            'points'      => $points,
            'seconds'     => $seconds,
            'new'         => $new,
            'dex_count'   => $trainer->captures()->count(),
            'rank'        => $points === null ? null : Game::where('difficulty', $game->difficulty)
                ->where('mode', 'solo')->whereNotNull('points')->where('points', '>', $points)->count() + 1,
            'leaderboard' => $this->leaderboard($game->difficulty),
            'bests'       => $this->bests($trainer),
        ]);
    }

    public function resetDex(): JsonResponse
    {
        $trainer = Trainer::current();
        $trainer->captures()->delete();
        $trainer->games()->delete();

        return response()->json(['ok' => true]);
    }

    private function leaderboard(string $difficulty): Collection
    {
        return Game::with('trainer:id,pseudo')
            ->where('difficulty', $difficulty)->where('mode', 'solo')->whereNotNull('points')
            ->orderByDesc('points')->orderBy('seconds')->limit(10)->get()
            ->map(fn (Game $g) => [
                'pseudo'  => $g->trainer->pseudo ?: 'Dresseur #'.$g->trainer_id,
                'points'  => $g->points,
                'moves'   => $g->moves,
                'seconds' => $g->seconds,
            ]);
    }

    private function bests(Trainer $trainer): Collection
    {
        return $trainer->games()->where('mode', 'solo')->whereNotNull('points')
            ->selectRaw('difficulty, MAX(points) as points')->groupBy('difficulty')
            ->pluck('points', 'difficulty');
    }
}
