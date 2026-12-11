<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WalletService
{
    public static function post(User $user, int $amount, string $type, string $reference, ?string $reason = null)
    {
        return DB::transaction(function () use ($user, $amount, $type, $reference, $reason) {
            $wallet = Wallet::whereUserId($user->id)->lockForUpdate()->firstOrFail();
            if ($entry = WalletTransaction::whereReference($reference)->lockForUpdate()->first()) {
                abort_unless($entry->user_id == $user->id && $entry->amount == $amount && $entry->type === $type, 409);

                return $entry;
            }
            if (! $amount || $wallet->balance + $amount < 0) {
                throw ValidationException::withMessages(['amount' => 'Check the amount and available balance.']);
            }
            $wallet->balance += $amount;
            $wallet->save();
            $entry = WalletTransaction::create(compact('amount', 'type', 'reference', 'reason') + ['user_id' => $user->id, 'balance' => $wallet->balance]);
            $user->alert(ucfirst($type).' · '.($amount > 0 ? '+' : '').$amount.' coins');

            return $entry;
        }, 3);
    }
}
