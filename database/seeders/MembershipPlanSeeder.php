<?php

namespace Database\Seeders;

use App\Models\Catalog;
use Illuminate\Database\Seeder;

class MembershipPlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            'basic' => ['Basic', 0, 10, [10, 12, 15]],
            'premium' => ['Premium', 100, 15, [8, 10, 12, 15, 18, 21]],
            'pro' => ['Pro', 250, 20, range(6, 22, 2)],
            'elite' => ['Elite', 500, 25, range(0, 22, 2)],
            'ultimate' => ['Ultimate', 1000, 30, range(0, 23)],
        ];

        foreach ($plans as $slug => [$name, $price, $coins, $hours]) {
            Catalog::firstOrCreate(['slug' => $slug], [
                'kind' => 'plans',
                'name' => $name,
                'position' => count($hours),
                'active' => true,
                'settings' => [
                    'price' => $price,
                    'description' => $price ? 'More daily mining windows' : 'A free start, every day',
                    'icon' => 'gem',
                    'color' => $price ? '#ffc961' : '#36f6a5',
                    'starts' => array_map(fn (int $hour): string => sprintf('%02d:00', $hour), $hours),
                    'minutes' => 60,
                    'window' => 60,
                    'coins' => $coins,
                    'percent' => 100,
                    'days' => $price ? 30 : 0,
                    'cap' => $coins * count($hours),
                    'parallel' => 1,
                    'cooldown' => 0,
                    'recover' => false,
                    'mining' => true,
                    'benefits' => ['Games Arena', 'Daily check-ins', ...($price ? ['Ad-free experience'] : [])],
                    'featured' => $slug === 'premium',
                    'ads' => ! $price,
                ],
            ]);
        }
    }
}
