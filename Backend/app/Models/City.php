<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class City extends Model
{
    protected $fillable = ['city', 'province'];

    public function venues() {
        return $this->hasMany(Venue::class);
    }
    public function community() {
        return $this->hasMany(Community::class);
    }
    public function openSparring() {
        return $this->hasMany(OpenSparring::class);
    }
}
