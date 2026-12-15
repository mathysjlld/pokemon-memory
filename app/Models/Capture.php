<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Capture extends Model
{
    protected $fillable = ['trainer_id', 'pokemon_id'];
}
