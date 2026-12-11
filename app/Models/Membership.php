<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Membership extends Model
{
    protected $table = 'memberships';

    protected $guarded = ['id'];

    protected $casts = ['terms' => 'array', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
