<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Game extends Model
{
    /** Difficultés : clé => [libellé, nombre de paires]. Doit correspondre au front. */
    public const DIFFICULTIES = [
        'facile'    => ['Facile', 6],
        'normal'    => ['Normal', 10],
        'difficile' => ['Difficile', 15],
        'expert'    => ['Expert', 21],
        'maitre'    => ['Maître', 32],
    ];

    protected $fillable = ['difficulty', 'mode', 'seed', 'started_at', 'finished_at', 'moves', 'seconds', 'points'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }

    public function pairs(): int
    {
        return self::DIFFICULTIES[$this->difficulty][1];
    }

    /**
     * Points calculés UNIQUEMENT côté serveur (le client pourrait mentir).
     * Précision (paires / coups) + bonus de rapidité.
     */
    public static function computePoints(int $pairs, int $moves, int $seconds): int
    {
        $precision = (int) round($pairs * 100 * $pairs / max($moves, $pairs));
        $speed = max(0, $pairs * 8 - $seconds) * 5;

        return $precision + $speed;
    }
}
