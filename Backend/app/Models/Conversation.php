<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    protected $table = 'conversations';

    public function participants() {
        return $this->hasMany(ConversationParticipant::class);
    }
    public function messages() {
        return $this->hasMany(Message::class)->oldest();
    }
    public function users() {
        return $this->belongsToMany(
            User::class,
            'conversation_participants'
        );
    }
    public function lastMessage()
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }
}
