<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdEvent extends Model
{
    protected $table = 'ad_events';

    protected $guarded = ['id'];

    protected $casts = [];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
