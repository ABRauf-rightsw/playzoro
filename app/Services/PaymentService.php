<?php

namespace App\Services;

use App\Models\Catalog;
use App\Models\Log;
use App\Models\Payment;
use App\Models\PlanRequest;
use App\Models\Redemption;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public static function submit(Request $r)
    {
        $plan = Catalog::live('plans')->findOrFail($r->integer('plan'));
        $method = Catalog::live('methods')->findOrFail($r->integer('method'));
        abort_unless($plan->settings['price'] > 0 && filled($method->settings['details']), 422);
        $r->merge(['reference' => filled($r->reference) ? strtoupper(trim((string) $r->reference)) : null]);
        $data = $r->validate(['sender' => 'required|string|max:100', 'account' => 'required|string|max:100', 'reference' => 'nullable|alpha_dash:ascii|max:100|unique:payments', 'remarks' => 'nullable|string|max:1500', 'paid_on' => 'required|date_format:Y-m-d|before_or_equal:'.now(config('zoro.zone'))->toDateString(), 'receipt' => ($method->settings['receipt'] ? 'required' : 'nullable').'|image|mimes:png,jpg,jpeg,webp|max:3072']);
        DB::transaction(function () use ($r, $data, $plan, $method) {
            $u = User::lockForUpdate()->findOrFail($r->user()->id);
            if (PlanRequest::whereUserId($u->id)->whereStatus('Pending')->exists()) {
                throw ValidationException::withMessages(['plan' => 'A plan request is already pending. Check Membership Plans before submitting a transfer.']);
            }
            abort_if(Payment::whereUserId($u->id)->whereIn('status', ['Pending', 'Under Review'])->exists(), 409, 'An open request already exists.');
            $data['receipt'] = $r->file('receipt')?->store('receipts', 'local');
            Payment::create($data + ['user_id' => $u->id, 'plan_id' => $plan->id, 'method_id' => $method->id, 'terms' => $plan->terms(), 'method' => $method->terms(), 'amount' => $plan->settings['price'], 'status' => 'Pending']);
            $u->alert('Payment request submitted.');
        });
    }

    public static function channels(array $rules)
    {
        $methods = Catalog::whereKind('methods')->whereIn('slug', ['easypaisa', 'jazzcash']);
        if (empty($rules['manual_wallets'])) {
            $methods->whereActive(true)->where('settings->payout', true);
        }

        return $methods->get()->mapWithKeys(fn ($method) => [$method->id => $method->slug === 'jazzcash' ? 'JazzCash' : 'EasyPaisa']);
    }

    public static function remaining(User $user, array $rules): int
    {
        $used = Redemption::whereUserId($user->id)->whereNotIn('status', ['Rejected', 'Cancelled'])
            ->where('created_at', '>=', now(config('zoro.zone'))->startOfDay()->utc())->sum('amount');

        return max(0, $rules['daily'] - $used);
    }

    public static function reserve(Request $r)
    {
        DB::transaction(function () use ($r) {
            $u = User::lockForUpdate()->findOrFail($r->user()->id);
            $rules = Catalog::whereSlug('rules')->sharedLock()->firstOrFail()->settings;
            abort_unless($rules['redemption'] && config('zoro.payouts'), 403);
            abort_if($rules['eligible'] && ! in_array(MembershipService::current($u)->plan_id, $rules['eligible']), 403);
            $channels = self::channels($rules);
            $r->validate([
                'amount' => 'required|integer|between:'.$rules['minimum'].','.$rules['maximum'],
                'account' => ['required', 'string', 'regex:/^(?:0|\+92)3[0-9]{9}$/D'],
                'method' => ['required', 'integer', Rule::in($channels->keys()->all())],
            ], ['account.regex' => 'Enter a wallet number like 03001234567 or +923001234567.']);
            $amount = $r->integer('amount');
            $paisa = intdiv($amount * 100, $rules['coins_per_pkr']) - 100 * $rules['fee_pkr'];
            if ($paisa <= 0 || $amount > self::remaining($u, $rules)) {
                throw ValidationException::withMessages(['amount' => 'Check your daily limit and ensure the payout exceeds the fee.']);
            }
            $item = Redemption::create(compact('amount', 'paisa') + [
                'account' => '0'.substr($r->account, -10), 'method' => $channels[$r->integer('method')],
                'user_id' => $u->id, 'status' => 'Pending', 'coins_per_pkr' => $rules['coins_per_pkr'], 'fee_pkr' => $rules['fee_pkr'],
            ]);
            $entry = WalletService::post($u, -$amount, 'reservation', 'reserve:'.$item->id);
            $item->update(['balance_before' => $entry->balance + $amount]);
        }, 3);
    }

    public static function decide(Request $r, string $kind, int $id)
    {
        $redeem = $kind === 'redemptions';
        $cancel = $r->status === 'Cancelled';
        if (! $cancel) {
            abort_unless($r->user()->allows('finance'), 403);
        }
        $r->validate(['status' => 'required|in:Under Review,Approved,Rejected,Cancelled,Paid', 'decision' => 'nullable|string|max:1000']);
        DB::transaction(function () use ($redeem, $r, $id, $kind, $cancel) {
            $item = ($redeem ? Redemption::query() : Payment::query())->lockForUpdate()->findOrFail($id);
            abort_if($cancel ? $item->user_id !== $r->user()->id : $item->user_id === $r->user()->id, 403);
            $allowed = match ($item->status) {
                'Pending' => ['Under Review', 'Approved', 'Rejected', 'Cancelled'],'Under Review' => ['Approved', 'Rejected'],'Approved' => $redeem ? ['Paid', 'Rejected'] : [],default => []
            };
            if ($redeem) {
                $allowed = match ($item->status) {
                    'Pending' => ['Under Review', 'Rejected', 'Cancelled'],
                    'Under Review','Approved' => $item->reviewer_id ? ['Paid', 'Rejected'] : ['Under Review', 'Rejected'],
                    default => [],
                };
            }
            abort_unless(in_array($r->status, $allowed), 409);
            if ($redeem && ! $cancel) {
                abort_if($item->reviewer_id && $item->reviewer_id != $r->user()->id, 403);
                $item->reviewer_id = $r->user()->id;
                $item->decision = $r->decision;
                if ($r->status === 'Paid') {
                    $r->merge(['transfer_reference' => strtoupper($r->string('transfer_reference')->toString())]);
                    $r->validate(['transferred' => 'accepted', 'transfer_reference' => ['required', 'string', 'regex:/^[A-Z0-9][A-Z0-9_-]{2,79}$/D', 'unique:redemptions,transfer_reference']]);
                    $item->transfer_reference = $r->transfer_reference;
                }
            }
            if (! $redeem) {
                $item->decision = $r->decision;
                if ($r->status === 'Approved') {
                    MembershipService::assign($item->user, $item->terms, 'Payment');
                }
            } elseif (in_array($r->status, ['Rejected', 'Cancelled'])) {
                WalletService::post($item->user, $item->amount, 'release', 'release:'.$id);
            } else {
                abort_unless(config('zoro.payouts') && ($r->status === 'Paid' || Catalog::rules()['redemption']), 403);
            }
            $item->status = $r->status;
            $item->save();
            $message = $kind.' #'.$id.' · '.$item->status;
            Log::create(['user_id' => $r->user()->id, 'kind' => 'audit', 'action' => $message, 'detail' => $r->decision, 'ip' => $r->ip()]);
            $item->user->alert($message.' '.$r->decision);
        }, 3);
    }
}
