<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pokemon', function (Blueprint $table) {
            $table->unsignedSmallInteger('id')->primary(); // numéro du Pokédex national (1-150)
            $table->string('name', 32);
            $table->string('type', 16);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pokemon');
    }
};
