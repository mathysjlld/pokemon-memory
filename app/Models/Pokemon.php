<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pokemon extends Model
{
    protected $table = 'pokemon';
    public $incrementing = false;
    public $timestamps = false;
    protected $fillable = ['id', 'name', 'type'];
}
