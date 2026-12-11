<?php

namespace App\Services;

use App\Models\Catalog;
use App\Models\Claim;
use App\Models\GameSession;
use App\Models\MiningSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DailyRewardService
{
    public static function progress(User $u)
    {
        $today = now(config('zoro.zone'))->startOfDay();
        $day = $today->toDateString();
        $claims = Claim::whereUserId($u->id)->where('day', $day)->get();
        $dates = Claim::whereUserId($u->id)->whereRewardId(Catalog::item('daily-checkin')->id)->latest('day')->pluck('day')->flip();
        $cursor = $today->copy();
        if (! isset($dates[$day])) {
            $cursor->subDay();
        }$streak = 0;
        while (isset($dates[$cursor->toDateString()])) {
            $streak++;
            $cursor->subDay();
        }
        $metrics = ['checkin' => 1, 'streak' => $streak, 'mining' => MiningSession::whereUserId($u->id)->where('completed_at', '>=', $today->copy()->utc())->count(), 'games' => GameSession::whereUserId($u->id)->whereStatus('finished')->where('updated_at', '>=', $today->copy()->utc())->count()];

        return compact('day', 'claims', 'metrics');
    }

    public static function claim(User $user, Catalog $reward)
    {
        DB::transaction(function () use ($user, $reward) {
            $u = User::lockForUpdate()->findOrFail($user->id);
            abort_unless($reward->kind === 'rewards' && $reward->active, 404);
            ['day' => $day,'claims' => $claims,'metrics' => $metrics] = self::progress($u);
            $s = $reward->settings;
            abort_if($claims->contains('reward_id', $reward->id) || $metrics[$s['metric']] < $s['target'] || ($s['expires'] && $day > $s['expires']) || $claims->sum('amount') + $s['coins'] > Catalog::rules()['daily_cap'], 409);
            $reference = $u->id.'-'.$day.'-'.$reward->id;
            Claim::create(compact('day', 'reference') + ['user_id' => $u->id, 'reward_id' => $reward->id, 'amount' => $s['coins']]);
            WalletService::post($u, $s['coins'], 'daily', 'daily:'.$reference);
        });
    }
}
