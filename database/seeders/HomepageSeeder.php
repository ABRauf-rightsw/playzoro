<?php

namespace Database\Seeders;

use App\Models\Catalog;
use Illuminate\Database\Seeder;

class HomepageSeeder extends Seeder
{
    public function run(): void
    {
        $brand = Catalog::item('brand');
        $settings = $brand->settings + [
            'eyebrow' => 'Virtual rewards arcade',
            'join_note' => 'Free to join',
            'payment_note' => 'No payment required',
            'signup' => 'Get started',
            'login' => 'Log in',
            'demo_title' => 'Try a mining session',
            'demo_note' => 'Practice only. No coins awarded.',
            'demo_seconds' => 10,
            'demo_button' => 'Start demo',
            'demo_replay' => 'Run again',
            'support_label' => 'Open a support ticket',
            'featured_label' => 'Featured',
            'plan_button' => 'Select plan',
            'free_button' => 'Start free',
            'game_button' => 'Play game',
        ];
        if ($settings['description'] === 'Activate mining sessions, play quick games and collect virtual coins. Unlock more ways to play with every level.') {
            $settings['description'] = 'Start a mining session, jump into quick games and collect virtual coins. Your next reward is just a play away.';
        }
        $brand->update(['settings' => $settings]);

        foreach ([
            'faq-0506b7' => ['Yes. Basic membership includes three daily windows and free games.', 'Yes. {free_plan} includes {daily_windows} daily mining windows and free games.'],
            'faq-7dd583' => ['Coins are virtual points. Cash redemption is disabled by default.', 'Coins are virtual points with no guaranteed cash value. {redemption_status}'],
            'how' => ['Three ways to build your balance.', 'Build your balance at your own pace.'],
        ] as $slug => [$original,$replacement]) {
            $entry = Catalog::whereSlug($slug)->first();
            if ($entry && $entry->settings['body'] === $original) {
                $entry->update(['settings' => array_replace($entry->settings, ['body' => $replacement])]);
            }
        }
    }
}
