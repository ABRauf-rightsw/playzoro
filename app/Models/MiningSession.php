<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MiningSession extends Model
{
    protected $table = 'mining_sessions';

    protected $guarded = ['id'];

    protected $casts = ['due_at' => 'datetime', 'completed_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
