<?php

namespace App\Services;

use App\Models\Catalog;
use App\Models\Log;
use App\Models\Payment;
use App\Models\PlanRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlanRequestService
{
    public static function submit(Request $request): PlanRequest
    {
        $request->validate(['plan' => 'required|integer']);

        return DB::transaction(function () use ($request) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            $plan = Catalog::live('plans')->findOrFail($request->integer('plan'));
            if ($plan->settings['price'] <= 0 || MembershipService::current($user)->plan_id == $plan->id) {
                throw ValidationException::withMessages(['plan' => 'Select a different paid plan.']);
            }
            $pending = PlanRequest::whereUserId($user->id)->whereStatus('Pending')->first();
            if ($pending && $pending->plan_id == $plan->id) {
                return $pending;
            }
            if ($pending || Payment::whereUserId($user->id)->whereIn('status', ['Pending', 'Under Review'])->exists()) {
                throw ValidationException::withMessages(['plan' => 'You already have an open request. Wait for review or cancel it first.']);
            }
            $item = PlanRequest::create(['user_id' => $user->id, 'plan_id' => $plan->id, 'terms' => $plan->terms(), 'status' => 'Pending']);
            $user->alert($plan->name.' request #'.$item->id.' sent for admin review.');

            return $item;
        }, 3);
    }

    public static function decide(Request $request, int $id): void
    {
        $request->validate(['status' => 'required|in:Approved,Rejected,Cancelled', 'decision' => 'nullable|string|max:500']);
        DB::transaction(function () use ($request, $id) {
            $item = PlanRequest::lockForUpdate()->findOrFail($id);
            $actor = $request->user();
            $cancel = $request->status === 'Cancelled';
            abort_unless($cancel ? $actor->id == $item->user_id : $actor->can('review-plan-request', $item), 403);
            abort_unless($item->status === 'Pending', 409);
            $user = User::lockForUpdate()->findOrFail($item->user_id);
            if ($request->status === 'Approved') {
                $plan = Catalog::live('plans')->find($item->plan_id);
                if (! $plan || $user->suspended || MembershipService::current($user)->plan_id == $item->plan_id) {
                    throw ValidationException::withMessages(['plan' => 'The player or plan is no longer eligible. Reject this request.']);
                }
                MembershipService::assign($user, $item->terms, 'Plan request #'.$id);
            }
            $item->update(['status' => $request->status, 'reviewer_id' => $cancel ? null : $actor->id, 'decision' => $cancel ? null : $request->decision]);
            $message = $item->terms['name'].' request #'.$id.' · '.$item->status;
            Log::create(['user_id' => $actor->id, 'kind' => 'audit', 'action' => $message, 'detail' => $item->decision, 'ip' => $request->ip()]);
            $user->alert(trim($message.' '.$item->decision));
        }, 3);
    }
}
