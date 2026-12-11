<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $table = 'roles';

    protected $guarded = ['id'];

    protected $casts = ['permissions' => 'array'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
