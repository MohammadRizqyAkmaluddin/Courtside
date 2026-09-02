<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Level extends Model
{
    protected $table = 'levels';

    public function community() {
        return $this->hasMany(Community::class);
    }
    public function openSparring() {
        return $this->hasMany(OpenSparring::class);
    }
}
