<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OpenSparring extends Model
{
    protected $table = 'open_sparrings'; 
    protected $fillable = [
        'user_id',
        'status',
        'venue_id',
        'sport_type_id',
        'city_id'
    ];

    public function user() {
        return $this->belongsTo(User::class);
    }
    public function datelist() {
        return $this->hasMany(OpenSparringDatelist::class);
    }
    public function sparring() {
        return $this->hasOne(Sparring::class);
    }
    public function venue() {
        return $this->belongsTo(Venue::class);
    }
    public function sportType() {
        return $this->belongsTo(SportType::class);
    }
    public function city() {
        return $this->belongsTo(City::class);
    }
    public function level() {
        return $this->belongsTo(Level::class);
    }

}
