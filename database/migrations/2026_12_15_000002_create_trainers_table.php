<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Un dresseur = un visiteur, reconnu par sa session (pas de compte ni de mot de passe).
        Schema::create('trainers', function (Blueprint $table) {
            $table->id();
            $table->string('pseudo', 16)->nullable();
            $table->timestamps();
        });

        Schema::create('captures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trainer_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('pokemon_id');
            $table->foreign('pokemon_id')->references('id')->on('pokemon');
            $table->timestamps();
            $table->unique(['trainer_id', 'pokemon_id']); // un Pokémon n'est attrapé qu'une fois
        });

        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trainer_id')->constrained()->cascadeOnDelete();
            $table->string('difficulty', 16);
            $table->string('mode', 8);
            $table->unsignedBigInteger('seed');          // graine donnée par le SERVEUR au moteur Rust
            $table->timestamp('started_at');             // chrono mesuré côté serveur
            $table->timestamp('finished_at')->nullable();
            $table->unsignedSmallInteger('moves')->nullable();
            $table->unsignedInteger('seconds')->nullable();
            $table->unsignedInteger('points')->nullable();
            $table->timestamps();
            $table->index(['difficulty', 'mode', 'points']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('games');
        Schema::dropIfExists('captures');
        Schema::dropIfExists('trainers');
    }
};
