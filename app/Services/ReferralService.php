<?php

namespace App\Services;

use App\Models\Catalog;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReferralService
{
    public static function invite(User $friend, ?string $code): void
    {
        if (! $code || ! Catalog::rules()['referrals']) {
            return;
        }
        $owner = User::whereCode($code)->first() ?? User::whereCode(strtoupper($code))->first();
        if (! $owner || $owner->suspended || $owner->is($friend)) {
            throw ValidationException::withMessages(['ref' => 'This referral code is unavailable.']);
        }
        Referral::create(['user_id' => $owner->id, 'friend_id' => $friend->id]);
        self::reward($friend->id);
    }

    public static function reward(int $friendId): bool
    {
        return DB::transaction(function () use ($friendId) {
            $ref = Referral::whereFriendId($friendId)->whereNull('rewarded_at')->lockForUpdate()->first();
            if (! $ref || $ref->user_id == $friendId) {
                return false;
            }
            $rules = Catalog::rules();
            if (! $rules['referrals']) {
                return false;
            }
            $owner = $ref->user;
            $friend = $ref->friend;
            if (! $owner || ! $friend || $owner->suspended || $friend->suspended) {
                return false;
            }
            if (config('zoro.email_verification') && (! $owner->hasVerifiedEmail() || ! $friend->hasVerifiedEmail())) {
                return false;
            }
            if ($rules['qualifying_sessions'] && $ref->completedSessions()->count() < $rules['qualifying_sessions']) {
                return false;
            }
            WalletService::post($owner, $rules['referral_coins'], 'referral', $ref->creditReference);
            $ref->update(['rewarded_at' => now()]);

            return true;
        }, 3);
    }

    public static function verified(User $player): void
    {
        if (! Catalog::rules()['referrals']) {
            return;
        }
        self::reward($player->id);
        Referral::whereUserId($player->id)->whereNull('rewarded_at')->chunkById(100, function ($refs) {
            foreach ($refs as $ref) {
                self::reward($ref->friend_id);
            }
        });
    }

    public static function dashboard(User $player): array
    {
        if (! $player->code) {
            DB::transaction(function () use ($player) {
                $user = User::lockForUpdate()->findOrFail($player->id);
                if (! $user->code) {
                    $user->update(['code' => Str::upper(Str::random(12))]);
                }
                $player->code = $user->code;
            });
        }
        $query = Referral::whereUserId($player->id);

        return [
            'rewarded' => (clone $query)->whereNotNull('rewarded_at')->count(),
            'earnedCoins' => $player->transactions()->whereType('referral')->sum('amount'),
            'friends' => $query->with(['friend', 'credit'])->withCount('completedSessions')->latest('id')->paginate(15),
        ];
    }
}
