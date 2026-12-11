<?php

namespace App\Services;

use App\Models\Catalog;
use App\Models\MiningSession;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MiningService
{
    public static function windows(User $user)
    {
        $m = MembershipService::current($user);
        $p = MembershipService::terms($m);
        $now = now(config('zoro.zone'));
        $day = $now->toDateString();
        $history = MiningSession::whereUserId($user->id)->where(function ($q) use ($day, $p) {
            $q->where('day', $day)->orWhere('due_at', '>', now()->subMinutes($p['cooldown']));
        })->get();
        $active = $history->whereNull('completed_at')->where('due_at', '>', now());
        $left = $p['cap'] - $history->where('day', $day)->sum('reward');
        $blocked = $active->count() >= $p['parallel'] || $history->contains(fn ($h) => $h->due_at->lte(now()) && $h->due_at->copy()->addMinutes($p['cooldown'])->isFuture());
        $out = [];
        foreach ($p['starts'] as $time) {
            $start = $now->copy()->setTimeFromTimeString($time);
            $end = $start->copy()->addMinutes($p['window'])->min($now->copy()->addDay()->startOfDay());
            $slot = $user->id.'-'.$day.'-'.$time;
            $record = $history->firstWhere('slot', $slot);
            $reward = min($left, intdiv($p['coins'] * $p['percent'], 100));
            $status = match (true) {
                (bool) $record => $record->completed_at ? 'Completed' : 'Mining in progress',
                ! $p['mining'] || $reward < 1 => 'Locked',
                $now->lt($start) => 'Upcoming',
                $now->gte($end) && ! $p['recover'] => 'Missed',
                $blocked => 'Locked',default => 'Available'
            };
            $out[$time] = compact('start', 'end', 'slot', 'record', 'reward', 'status', 'day');
        }

        return $out;
    }

    public static function start(User $user, string $time)
    {
        return DB::transaction(function () use ($user, $time) {
            $user = User::lockForUpdate()->findOrFail($user->id);
            $w = self::windows($user)[$time] ?? null;
            abort_unless(! $user->suspended && $w && $w['status'] === 'Available', 409, 'This window is unavailable.');
            $m = MembershipService::current($user);

            return MiningSession::create(['user_id' => $user->id, 'membership_id' => $m->id, 'due_at' => now()->addMinutes(MembershipService::terms($m)['minutes'])] + array_intersect_key($w, array_flip(['slot', 'reward', 'day'])));
        }, 3);
    }

    public static function complete(?User $player = null)
    {
        MiningSession::whereNull('completed_at')->when($player, fn ($q) => $q->whereUserId($player->id))->where('due_at', '<=', now())->chunkById(100, function ($rows) {
            foreach ($rows as $row) {
                DB::transaction(function () use ($row) {
                    $u = User::lockForUpdate()->findOrFail($row->user_id);
                    $r = MiningSession::lockForUpdate()->findOrFail($row->id);
                    if ($r->completed_at || $u->suspended) {
                        return;
                    }
                    $rules = Catalog::rules();
                    if (! $rules['finish_active'] && MembershipService::current($u)->id !== $r->membership_id) {
                        $r->reward = 0;
                    }
                    if ($r->reward) {
                        WalletService::post($u, $r->reward, 'mining', 'mine:'.$r->id);
                    }
                    $r->completed_at = now();
                    $r->save();
                    if ($rules['referrals'] && $u->hasVerifiedEmail() && ($ref = Referral::whereFriendId($u->id)->whereNull('rewarded_at')->lockForUpdate()->first()) && $ref->user_id !== $u->id && ! $ref->user->suspended && $ref->user->hasVerifiedEmail() && MiningSession::whereUserId($u->id)->whereNotNull('completed_at')->where('reward', '>', 0)->count() >= $rules['qualifying_sessions']) {
                        WalletService::post($ref->user, $rules['referral_coins'], 'referral', 'friend:'.$u->id);
                        $ref->update(['rewarded_at' => now()]);
                    }
                }, 3);
            }
        });
    }
}
