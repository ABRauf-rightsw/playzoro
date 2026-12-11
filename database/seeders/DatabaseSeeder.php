<?php

namespace Database\Seeders;

use App\Models\Catalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Super Administrator' => ['*'], 'Administrator' => array_values(array_diff(config('zoro.permissions'), ['roles', 'settings'])), 'Finance Manager' => ['finance', 'wallet'], 'Support Manager' => ['support'], 'Content Manager' => ['content'], 'Registered User' => []] as $name => $perms) {
            if (! DB::table('roles')->where('name', $name)->exists()) {
                DB::table('roles')->insert(['name' => $name, 'permissions' => json_encode($perms)]);
            }
        }
        $add = function ($kind, $slug, $name, $settings, $active = true, $position = 0) {
            Catalog::firstOrCreate(compact('slug'), compact('kind', 'name', 'settings', 'active', 'position'));
        };
        $this->call(MembershipPlanSeeder::class);
        $this->call(ArcadeSeeder::class);
        foreach (['Easypaisa', 'JazzCash', 'Bank Transfer'] as $m) {
            $add('methods', str($m)->slug()->toString(), $m, ['details' => '', 'receipt' => false, 'payout' => false], false);
        }
        foreach (['catch' => ['Coin Catcher', 'Catch the falling gold as the pace picks up.', 'coins'], 'memory' => ['Memory Challenge', 'Flip the tiles and find every matching pair.', 'layers'], 'runner' => ['Zoro Runner', 'Jump over barriers and grab coins on the run.', 'zap']] as $slug => [$name,$description,$icon]) {
            $add('games', $slug, $name, compact('description', 'icon') + ['category' => 'Arcade', 'thumbnail' => '', 'difficulty' => 1, 'seconds' => 45, 'max' => 10, 'divisor' => 10, 'daily' => 30, 'plays' => 8, 'cooldown' => 10, 'minimum' => 10, 'plans' => [], 'featured' => true, 'leaderboard' => true, 'maintenance' => false]);
        }
        foreach (['checkin' => ['Daily check-in', 1, 5], 'streak' => ['Seven days in a row', 7, 20], 'mining' => ['Complete three sessions', 3, 10], 'games' => ['Finish two games', 2, 5]] as $metric => [$name,$target,$coins]) {
            $add('rewards', 'daily-'.$metric, $name, compact('metric', 'target', 'coins') + ['icon' => 'award', 'expires' => null]);
        }
        foreach (['public', 'dashboard', 'mining', 'games', 'before', 'after', 'result', 'sidebar', 'mobile'] as $placement) {
            $add('ads', 'ad-'.$placement, ucfirst($placement), compact('placement') + ['banner' => '', 'url' => '', 'from' => null, 'until' => null, 'plans' => []], false);
        }
        $add('site', 'brand', 'Play Zoro', ['headline' => 'Play. Mine. Earn. Repeat.', 'accent' => '#43f5a7', 'description' => 'Activate mining sessions, play quick games and collect virtual coins. Unlock more ways to play with every level.', 'primary' => 'Start playing free', 'secondary' => 'How it works', 'logo' => '/zoro.svg', 'background' => '', 'motion' => true, 'contact' => 'support@example.com', 'footer' => 'Virtual coins are for play. No guaranteed cash value.', 'seo' => 'Play Zoro | Games and virtual rewards', 'share' => '', 'maintenance' => '']);
        $add('settings', 'rules', 'Platform rules', ['referrals' => false, 'referral_coins' => 10, 'qualifying_sessions' => 3, 'daily_cap' => 50, 'rankings' => ['miners', 'gamers', 'scores', 'activity'], 'redemption' => false, 'coins_per_pkr' => 100, 'minimum' => 1000, 'maximum' => 5000, 'daily' => 5000, 'fee_pkr' => 0, 'eligible' => [], 'email' => false, 'upgrade' => 'replace', 'finish_active' => true]);
        foreach ([['pickaxe', 'Activate mining', 'Start a scheduled session, then go offline while the timer runs.'], ['gamepad-2', 'Play mini-games', 'Catch coins, match cards or test your timing in the arena.'], ['gift', 'Collect rewards', 'Check in daily and track every virtual coin in your wallet.']] as [$icon,$name,$body]) {
            $add('features', 'feature-'.$icon, $name, compact('body', 'icon'));
        }
        foreach (['how' => ['How it works', 'Three ways to build your balance.', 'sparkles'], 'games-section' => ['Games Arena', 'Pick a game and beat your best score.', 'gamepad-2'], 'plans-section' => ['Choose your plan', 'All prices in PKR. Paid plans require manual verification.', 'gem'], 'stats' => ['Live activity', 'Totals from the Play Zoro community.', 'activity'], 'faq' => ['Common questions', 'The details behind your rewards.', 'circle-help'], 'news' => ['Announcements', 'Platform updates', 'bell'], 'contact' => ['Get in touch', 'Questions about your account or payment?', 'mail']] as $slug => [$name,$body,$icon]) {
            $add('sections', $slug, $name, compact('body', 'icon'), true, Catalog::whereKind('sections')->count());
        }
        foreach (['How it works' => 'how', 'Games' => 'games-section', 'Memberships' => 'plans-section', 'FAQ' => 'faq'] as $name => $slug) {
            $add('menu', 'nav-'.$slug, $name, ['path' => '/#'.$slug]);
        }
        foreach (['What does mining do?' => 'Start a timed session during a scheduled window. Your device can go offline. No cryptocurrency is mined.', 'Can I play for free?' => 'Yes. Basic membership includes three daily windows and free games.', 'Can I withdraw my coins?' => 'Coins are virtual points. Cash redemption is disabled by default.'] as $name => $body) {
            $add('faqs', 'faq-'.substr(md5($name), 0, 6), $name, compact('body'));
        }
        foreach (['terms' => ['Terms and Conditions', 'Play fairly with one account. Automation, duplicate accounts and false payments may lead to suspension. Games are free. Rewards depend on validated play and daily limits. Contact support to appeal.'], 'privacy' => ['Privacy Policy', 'We store contact details, sign-in history, device and network information, payment evidence and activity to operate accounts and prevent abuse. Authorized staff can review these records. Contact support for access, correction or deletion requests.'], 'rewards' => ['Rewards and Payment Policy', 'Virtual coins are not currency or investments. Redemption is disabled by default. Paid plans unlock the listed benefits only after manual verification. Check the price, duration and daily limits before transferring.'], 'refund' => ['Refund Policy', 'Contact support with your transaction reference for duplicate charges or a paid plan that was never activated. Staff verify the transfer and review eligibility before arranging any refund.']] as $slug => [$name,$body]) {
            $add('pages', $slug, $name, compact('body'));
        }
        $this->call(HomepageSeeder::class);
    }
}
