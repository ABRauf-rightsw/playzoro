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

    public static function reserve(Request $r)
    {
        $rules = Catalog::rules();
        abort_unless($rules['redemption'] && config('zoro.payouts'), 403);
        $r->validate(['amount' => 'required|integer|between:'.$rules['minimum'].','.$rules['maximum'], 'account' => 'required|string|max:100']);
        $method = Catalog::live('methods')->findOrFail($r->integer('method'));
        abort_unless($method->settings['payout'], 403);
        DB::transaction(function () use ($r, $rules, $method) {
            $u = User::lockForUpdate()->findOrFail($r->user()->id);
            abort_if($rules['eligible'] && ! in_array(MembershipService::current($u)->plan_id, $rules['eligible']), 403);
            $amount = $r->integer('amount');
            $paisa = intdiv($amount * 100, $rules['coins_per_pkr']) - 100 * $rules['fee_pkr'];
            abort_if($paisa <= 0 || Redemption::whereUserId($u->id)->where('created_at', '>=', now(config('zoro.zone'))->startOfDay()->utc())->sum('amount') + $amount > $rules['daily'], 422);
            $item = Redemption::create(compact('amount', 'paisa') + ['account' => $r->account, 'method' => $method->name, 'user_id' => $u->id, 'status' => 'Pending']);
            WalletService::post($u, -$amount, 'reservation', 'reserve:'.$item->id);
        });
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
            abort_unless(in_array($r->status, $allowed), 409);
            if (! $redeem) {
                $item->decision = $r->decision;
                if ($r->status === 'Approved') {
                    MembershipService::assign($item->user, $item->terms, 'Payment');
                }
            } elseif (in_array($r->status, ['Rejected', 'Cancelled'])) {
                WalletService::post($item->user, $item->amount, 'release', 'release:'.$id);
            } else {
                abort_unless(config('zoro.payouts') && Catalog::rules()['redemption'], 403);
            }
            $item->status = $r->status;
            $item->save();
            $message = $kind.' #'.$id.' · '.$item->status;
            Log::create(['user_id' => $r->user()->id, 'kind' => 'audit', 'action' => $message, 'detail' => $r->decision, 'ip' => $r->ip()]);
            $item->user->alert($message.' '.$r->decision);
        }, 3);
    }
}
