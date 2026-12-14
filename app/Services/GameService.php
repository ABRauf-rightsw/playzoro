<?php

namespace App\Services;

use App\Models\Catalog;
use App\Models\GameSession;
use App\Models\Log;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GameService
{
    public static function begin(User $user, Catalog $game, int $level)
    {
        return DB::transaction(function () use ($user, $game, $level) {
            $u = User::lockForUpdate()->findOrFail($user->id);
            abort_unless($game->kind === 'games' && $game->active, 404);
            $p = $game->settings;
            $plan = MembershipService::current($u);
            abort_if($p['maintenance'] || ($p['plans'] && ! in_array($plan->plan_id, $p['plans'])), 403);
            $q = GameSession::whereUserId($u->id)->whereGameId($game->id);
            $last = (clone $q)->latest('id')->first();
            abort_if(($last && (($last->status === 'playing' && $last->expires_at->isFuture()) || $last->updated_at->copy()->addSeconds($p['cooldown'])->isFuture())) || $q->where('created_at', '>=', now(config('zoro.zone'))->startOfDay()->utc())->count() >= $p['plays'], 429, 'Round still active, cooldown or daily limit reached.');
            $events = [];
            $slug = $game->slug;
            if (in_array($slug, ['prism', 'orbit'], true)) {
                $events = ArcadeService::challenge($slug, $p['seconds'], $p['difficulty']);
            } elseif ($slug === 'memory') {
                $cards = range(1, 2 + 2 * max($p['difficulty'], min(3, $level)));
                $events = array_merge($cards, $cards);
                shuffle($events);
            } else {
                for ($t = 1800; $t < $p['seconds'] * 1000; $t += max(720, 1550 - 100 * $p['difficulty'] - intdiv($t, 60))) {
                    $events[] = [$t, $slug === 'catch' ? random_int(0, 4) : random_int(0, 1)];
                }
            }
            $token = Str::random(48);
            $seconds = $p['seconds'];
            $adTime = AdPlacement::allowance(MembershipService::terms($plan), $game->id, $seconds);
            GameSession::create(['user_id' => $u->id, 'game_id' => $game->id, 'token' => hash('sha256', $token), 'rules' => $p + ['slug' => $slug], 'challenge' => $events, 'expires_at' => now()->addSeconds($seconds + 15 + $adTime), 'status' => 'playing']);

            return compact('token', 'events', 'seconds', 'slug');
        });
    }

    public static function finish(User $user, string $token, array $moves)
    {
        $result = DB::transaction(function () use ($user, $token, $moves) {
            $u = User::lockForUpdate()->findOrFail($user->id);
            $g = GameSession::whereUserId($u->id)->whereToken(hash('sha256', $token))->lockForUpdate()->firstOrFail();
            abort_unless($g->status === 'playing' && ! $g->expires_at->isPast(), 409);
            $p = $g->rules;
            $duration = $p['seconds'] * 1000;
            $elapsed = $g->created_at->diffInMilliseconds(now());
            try {
                [$score,$end] = self::replay($p['slug'], $g->challenge, $moves, $duration);
                if ($elapsed + 200 < $end) {
                    throw new \DomainException;
                }
            } catch (\DomainException) {
                $g->update(['status' => 'invalid']);
                Log::create(['kind' => 'security', 'action' => 'Invalid replay #'.$g->id, 'user_id' => $u->id, 'ip' => request()->ip()]);

                return null;
            }
            $earned = GameSession::whereUserId($u->id)->whereGameId($g->game_id)->where('updated_at', '>=', now(config('zoro.zone'))->startOfDay()->utc())->sum('reward');
            $reward = $score < $p['minimum'] ? 0 : max(0, min($p['max'], $p['daily'] - $earned, intdiv($score, $p['divisor'])));
            $g->update(compact('score', 'reward') + ['status' => 'finished']);
            if ($reward) {
                WalletService::post($u, $reward, 'game', 'game:'.$g->id);
            }

            return compact('score', 'reward') + ['best' => GameSession::whereUserId($u->id)->whereGameId($g->game_id)->whereStatus('finished')->max('score')];
        });
        abort_if(is_null($result), 422, 'Invalid replay');

        return $result;
    }

    public static function replay(string $slug, array $events, array $moves, int $duration): array
    {
        if (in_array($slug, ['prism', 'orbit'], true)) {
            return ArcadeService::replay($slug, $events, $moves, $duration);
        }
        $last = -1000;
        $pairs = [];
        $open = null;
        $end = $duration;
        $score = 0;
        foreach ($moves as $m) {
            if (! is_array($m) || ! array_is_list($m) || count($m) !== 2 || ! is_int($m[0]) || ! is_int($m[1])) {
                throw new \DomainException;
            }
            [$t,$v] = $m;
            if ($t < 0 || $t > $duration || $t - $last < match ($slug) {
                'runner' => 600,'memory' => 180,default => 65
            }) {
                throw new \DomainException;
            }
            $last = $t;
            if ($slug === 'memory') {
                if (! isset($events[$v]) || isset($pairs[$v]) || $open === $v || $score === 100) {
                    throw new \DomainException;
                }
                if ($open === null) {
                    $open = $v;
                } else {
                    if ($events[$open] === $events[$v]) {
                        $pairs[$open] = $pairs[$v] = true;
                        if (count($pairs) === count($events)) {
                            $score = 100;
                            $end = $t;
                        }
                    }$open = null;
                }
            } elseif ($v < 0 || $v > ($slug === 'runner' ? 0 : 4)) {
                throw new \DomainException;
            }
        }
        if ($slug !== 'memory') {
            $i = 0;
            $lane = 2;
            $jump = -1000;
            foreach ($events as [$t,$v]) {
                while (isset($moves[$i]) && $moves[$i][0] <= $t) {
                    [$jump,$lane] = $moves[$i++];
                }
                if ($slug === 'catch') {
                    $score += ($lane === $v ? 10 : 0);
                } else {
                    $air = $t - $jump >= 80 && $t - $jump <= 510;
                    if (! $v && ! $air) {
                        $end = $t;
                        break;
                    }
                    $score += 2 + ($v && $air ? 10 : 0);
                }
            }
            if ($last > $end) {
                throw new \DomainException;
            }
        }

        return [$moves ? $score : 0, $end];
    }
}
