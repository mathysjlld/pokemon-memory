<?php

use App\Http\Controllers\GameController;
use Illuminate\Support\Facades\Route;

Route::get('/', [GameController::class, 'index'])->name('home');

// Limite : 30 requêtes / minute / IP sur les écritures (anti-spam du classement)
Route::middleware('throttle:30,1')->group(function () {
    Route::post('/parties', [GameController::class, 'start'])->name('games.start');
    Route::post('/parties/{game}/fin', [GameController::class, 'finish'])->name('games.finish');
    Route::delete('/pokedex', [GameController::class, 'resetDex'])->name('pokedex.reset');
});
