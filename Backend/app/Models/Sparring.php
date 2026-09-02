<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sparring extends Model
{
    protected $table = 'sparrings';
    protected $fillable = [
        'open_sparring_id',
        'user_id',
        'status',
        'open_sparring_datelist_id',
    ];

    public function openSparring() {
        return $this->belongsTo(OpenSparring::class);
    }
    public function user() {
        return $this->belongsTo(User::class);
    }
    public function openSparringDatelist() {
        return $this->belongsTo(OpenSparringDatelist::class);
    }
}
