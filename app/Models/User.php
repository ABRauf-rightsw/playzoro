<?php

namespace App\Models;

use App\Notifications\Update;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory,Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'password', 'code', 'accepted_at'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['password' => 'hashed', 'email_verified_at' => 'datetime'];

    public function memberships()
    {
        return $this->hasMany(Membership::class);
    }

    public function latestMembership()
    {
        return $this->hasOne(Membership::class)->latestOfMany();
    }

    public function wallet()
    {
        return $this->hasOne(Wallet::class);
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function transactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function allows($ability)
    {
        $p = $this->role?->permissions ?? [];

        return ! $this->suspended && (in_array('*', $p, true) || in_array($ability, $p, true));
    }

    public function alert($message)
    {
        $this->notify(new Update($message, Catalog::rules()['email']));
    }

    public function getAliasAttribute()
    {
        return str($this->name)->before(' ').' · '.substr($this->code, -4);
    }
}
