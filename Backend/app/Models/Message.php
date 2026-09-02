<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $table = 'messages';
    protected $fillable = [
        'conversation_id',
        'sender_id',
        'type',
        'is_read',
        'message',
        'sparring_id'
    ];

    public function conversation() {
        return $this->belongsTo(Conversation::class);
    }
    public function sender() {
        return $this->belongsTo(User::class, 'sender_id');
    }
    public function sparring() {
        return $this->belongsTo(Sparring::class);
    }
}
