<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Catalog extends Model
{
    protected $table = 'catalog';

    protected $guarded = ['id'];

    protected $casts = ['settings' => 'array', 'active' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function live($kind)
    {
        return static::whereKind($kind)->whereActive(true)->orderBy('position')->orderBy('id');
    }

    public static function item($slug)
    {
        return static::whereSlug($slug)->firstOrFail();
    }

    public static function rules()
    {
        return static::item('rules')->settings;
    }

    public function current()
    {
        $s = $this->settings;
        $time = now(config('zoro.zone'));

        return (empty($s['from']) || $time->gte($s['from'])) && (empty($s['until']) || $time->lt($s['until']));
    }

    public function terms()
    {
        return ['name' => $this->name, 'id' => $this->id] + $this->settings;
    }
}
