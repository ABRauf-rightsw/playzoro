<?php

namespace Database\Seeders;

use App\Models\Catalog;
use Illuminate\Database\Seeder;

class ArcadeSeeder extends Seeder
{
    public function run(): void
    {
        $games = [
            'prism' => ['Prism Rush', 'Swap gems, break whole lines and chain cascading combos.', 'Match 3', 'gem', 75, 40],
            'orbit' => ['Orbit Shift', 'Switch orbital lanes to collect stars and dodge incoming flares.', 'Reflex', 'orbit', 45, 25],
        ];
        foreach ($games as $slug => [$name, $description, $category, $icon, $seconds, $divisor]) {
            Catalog::firstOrCreate(['slug' => $slug], [
                'name' => $name, 'kind' => 'games', 'position' => 0, 'active' => true,
                'settings' => compact('description', 'category', 'icon', 'seconds', 'divisor') + [
                    'thumbnail' => '', 'difficulty' => 1, 'max' => 12, 'daily' => 36, 'plays' => 8,
                    'cooldown' => 10, 'minimum' => $divisor, 'plans' => [], 'featured' => true,
                    'leaderboard' => true, 'maintenance' => false,
                ],
            ]);
        }
    }
}
