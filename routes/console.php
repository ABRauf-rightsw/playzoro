<?php

use App\Models\GameSession;
use App\Models\Log;
use App\Models\Role;
use App\Models\User;
use App\Services\MembershipService;
use App\Services\MiningService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('zoro:admin {email}', function () {
    $u = User::whereEmail($this->argument('email'))->firstOrFail();
    if (! $this->confirm('Trust '.$u->email.' as Super Administrator?')) {
        return;
    }
    $u->role()->associate(Role::whereName('Super Administrator')->firstOrFail());
    $u->email_verified_at = now();
    $u->save();
    Log::create(['kind' => 'audit', 'action' => 'CLI promotion', 'user_id' => $u->id]);
    $this->info('Administrator activated');
});
Artisan::command('zoro:tick', function () {
    MiningService::complete();
    GameSession::whereStatus('playing')->where('expires_at', '<', now())->update(['status' => 'expired']);
    Cache::put('tick', now(), 3600);
});
Schedule::command('zoro:tick')->everyMinute()->withoutOverlapping(10);
Schedule::call(function () {

    User::whereSuspended(false)->chunkById(100, function ($users) {
        foreach ($users as $u) {
            $m = MembershipService::current($u);
            if ($m->ends_at && $m->ends_at->lte(now()->addDay()) && Cache::add('expiry:'.$m->id, true, 90000)) {
                $u->alert('Your membership expires within 24 hours.');
            }
            foreach (MiningService::windows($u) as $w) {
                if ($w['status'] === 'Available' && Cache::add('window:'.$w['slot'], true, 90000)) {
                    $u->alert('A mining window is open.');
                }
            }
        }
    });
})->name('membership-reminders')->everyFiveMinutes()->withoutOverlapping(15);
Schedule::command('queue:prune-failed --hours=168')->daily();
Schedule::command('auth:clear-resets')->hourly();
