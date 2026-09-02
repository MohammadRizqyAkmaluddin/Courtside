<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'phone', 'bod', 'profile_image', 'last_seen'];

    protected $hidden = ['password'];

    protected $casts = [
        'last_seen' => 'datetime',
    ];

    public function city() {
        return $this->belongsTo(City::class);
    }
    public function community() {
        return $this->hasMany(Community::class);
    }
    public function member() {
        return $this->hasMany(CommunityMember::class);
    }
    public function refundCredit() {
        return $this->hasOne(UserRefundCredit::class);
    }
    public function transferRequest() {
        return $this->hasOne(UserCreditTransferRequest::class);
    }
    public function openSparring() {
        return $this->hasMany(OpenSparring::class);
    }
    public function sparring() {
        return $this->hasMany(Sparring::class);
    }
    public function conversationParticipants() {
        return $this->hasMany(ConversationParticipant::class);
    }
    public function conversations() {
        return $this->belongsToMany(
            Conversation::class,
            'conversation_participants'
        );
    }
    public function sentMessages() {
        return $this->hasMany(Message::class, 'sender_id');
    }
    

    protected $appends = ['profile_image_url'];

    public function getProfileImageUrlAttribute()
    {
        if ($this->profile_image) {
            return asset('storage/profile/' . $this->profile_image);
        }

        return asset('storage/profile/empty.jpg');
    }
}

