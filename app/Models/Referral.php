<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Referral extends Model
{
    protected $table = 'referrals';

    protected $guarded = ['id'];

    protected $casts = ['rewarded_at' => 'datetime'];

    public function completedSessions(): HasMany
    {
        return $this->hasMany(MiningSession::class, 'user_id', 'friend_id')->whereNotNull('completed_at')->where('reward', '>', 0);
    }

    public function getCreditReferenceAttribute(): string
    {
        return 'friend:'.$this->friend_id;
    }

    public function credit(): HasOne
    {
        return $this->hasOne(WalletTransaction::class, 'reference', 'creditReference')->whereType('referral');
    }

    public function friend()
    {
        return $this->belongsTo(User::class, 'friend_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
