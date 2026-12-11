<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $table = 'payments';

    protected $guarded = ['id'];

    protected $casts = ['terms' => 'array', 'method' => 'array', 'paid_on' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
