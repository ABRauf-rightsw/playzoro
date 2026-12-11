<?php

namespace App\Services;

use App\Models\Catalog;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MembershipService
{
    public static function current(User $user)
    {
        $m = $user->memberships()->latest('id')->first();
        if ($m && (! $m->ends_at || $m->ends_at->isFuture())) {
            return $m;
        }

        return DB::transaction(function () use ($user) {
            User::lockForUpdate()->findOrFail($user->id);
            $m = $user->memberships()->latest('id')->first();
            if ($m && (! $m->ends_at || $m->ends_at->isFuture())) {
                return $m;
            }
            if ($m) {
                $user->alert('Membership expired. Basic is now active.');
            }

            return self::assign($user, Catalog::item('basic')->terms(), 'Free assignment');
        });
    }

    public static function assign(User $user, array $terms, string $reason, int $extension = 0)
    {
        return DB::transaction(function () use ($user, $terms, $reason, $extension) {
            User::lockForUpdate()->findOrFail($user->id);
            $old = $user->memberships()->latest('id')->first();
            $start = now();
            $base = now();
            if ($old?->ends_at?->isFuture()) {
                if ($old->plan_id == $terms['id']) {
                    $base = $old->ends_at->copy();
                } elseif (($reason === 'Payment' || str_starts_with($reason, 'Plan request #')) && Catalog::rules()['upgrade'] === 'wait') {
                    abort(409, 'Wait for expiry.');
                }
            }
            $days = $extension ?: $terms['days'];
            $m = $user->memberships()->create(['terms' => $terms, 'plan_id' => $terms['id'], 'starts_at' => $start, 'ends_at' => $days ? $base->addDays($days) : null, 'reason' => $reason]);
            $user->alert($terms['name'].' membership activated.');

            return $m;
        });
    }

    public static function terms(Membership $m)
    {
        return $m->terms['price'] == 0 ? Catalog::item('basic')->terms() : $m->terms;
    }
}
