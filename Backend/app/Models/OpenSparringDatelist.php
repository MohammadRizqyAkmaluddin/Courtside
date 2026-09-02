<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OpenSparringDatelist extends Model
{
    protected $table = 'open_sparring_datelists';
    protected $fillable = ['open_sparring_id', 'date'];

    public $timestamps = false;

    public function openSparring() {
        return $this->belongsTo(OpenSparring::class);
    }
    public function sparring() {
        return $this->hasOne(Sparring::class);
    }
}
