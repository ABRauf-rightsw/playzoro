<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Claim extends Model
{
    protected $table = 'claims';

    protected $guarded = ['id'];

    protected $casts = [];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
