<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cookie;

class Trainer extends Model
{
    protected $fillable = ['pseudo'];

    public function captures(): HasMany
    {
        return $this->hasMany(Capture::class);
    }

    public function games(): HasMany
    {
        return $this->hasMany(Game::class);
    }

    /** Durée du cookie dresseur : 1 an (en minutes). */
    public const COOKIE_MINUTES = 60 * 24 * 365;

    /**
     * Dresseur du visiteur, créé à la première visite.
     * L'identifiant est gardé dans la session ET dans un cookie longue durée « trainer ».
     * Ce cookie est chiffré + signé par le middleware EncryptCookies (APP_KEY) :
     * le modifier pour usurper un autre dresseur le rend invalide.
     */
    public static function current(): self
    {
        $id = session('trainer_id') ?? request()->cookie('trainer');
        $trainer = is_numeric($id) ? self::find((int) $id) : null;
        if (! $trainer) {
            $trainer = self::create();
            session()->regenerate(); // nouvel identifiant de session (anti fixation de session)
        }
        session(['trainer_id' => $trainer->id]);
        Cookie::queue(Cookie::make('trainer', (string) $trainer->id, self::COOKIE_MINUTES, httpOnly: true, sameSite: 'lax'));

        return $trainer;
    }
}
