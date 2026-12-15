<?php

namespace App\Http\Controllers;

use App\Models\Catalog;
use App\Models\GameSession;
use App\Models\Log;
use App\Models\Membership;
use App\Models\MiningSession;
use App\Models\Payment;
use App\Models\PlanRequest;
use App\Models\Redemption;
use App\Models\Referral;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\CatalogService;
use App\Services\MembershipService;
use App\Services\ReferralService;
use App\Services\ReportService;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AdminController
{
    const ACCESS = ['dashboard' => 'staff', 'users' => 'users', 'plans' => 'plans', 'plan-requests' => 'plans', 'memberships' => 'plans', 'mining' => 'plans', 'games' => 'games', 'rounds' => 'games', 'methods' => 'finance', 'payments' => 'finance', 'coin-rate' => 'finance', 'wallets' => 'wallet', 'transactions' => 'wallet', 'redemptions' => 'finance', 'rewards' => 'rewards', 'claims' => 'rewards', 'referrals' => 'rewards', 'ads' => 'content', 'ad-events' => 'content', 'site' => 'content', 'features' => 'content', 'sections' => 'content', 'menu' => 'content', 'pages' => 'content', 'media' => 'content', 'faqs' => 'content', 'announcements' => 'content', 'tickets' => 'support', 'roles' => 'roles', 'security' => 'security', 'audit' => 'security', 'settings' => 'settings', 'health' => 'settings'];

    private function check($tab)
    {
        abort_unless(isset(self::ACCESS[$tab]), 404);
        Gate::authorize(self::ACCESS[$tab]);
    }

    public function show(Request $r, string $tab = 'dashboard')
    {
        $this->check($tab);
        $nav = collect(self::ACCESS)->filter(fn ($p) => Gate::allows($p))->map(fn ($p, $key) => str($key)->replace('-', ' ')->headline());
        $fields = config('zoro.catalog.'.$tab);
        $data = compact('tab', 'nav', 'fields');
        if ($tab === 'coin-rate') {
            $data['rules'] = Catalog::rules();
        } elseif ($fields) {
            $items = Catalog::whereKind($tab)->orderBy('position')->get();
            $data += compact('items');
        } elseif ($tab === 'dashboard') {
            $days = in_array($r->integer('days'), [7, 14, 30]) ? $r->integer('days') : 7;
            $from = now(config('zoro.zone'))->startOfDay()->subDays($days - 1)->utc();
            $metrics = [];
            if (Gate::allows('users') || Gate::allows('reports')) {
                $metrics = ['Users' => User::count(), 'Active accounts' => User::whereSuspended(false)->count(), 'Suspended' => User::whereSuspended(true)->count(), 'New registrations' => User::where('created_at', '>=', $from)->count(), 'Previous period' => User::where('created_at', '>=', $from->copy()->subDays($days))->where('created_at', '<', $from)->count()];
                $current = Membership::whereIn('id', Membership::selectRaw('max(id)')->groupBy('user_id'));
                $paid = (clone $current)->where('plan_id', '!=', Catalog::item('basic')->id)->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))->count();
                $metrics['Basic'] = $current->count() - $paid;
                $metrics['Paid plans'] = $paid;
                $metrics['Expiring in 7 days'] = $current->whereBetween('ends_at', [now(), now()->addWeek()])->count();
            }
            if (Gate::allows('finance')) {
                $metrics['Pending withdrawals'] = Redemption::whereStatus('Pending')->count();
                foreach (['Pending', 'Approved', 'Rejected'] as $s) {
                    $metrics[$s] = Payment::whereStatus($s)->count();
                }
                $metrics['Verified PKR'] = Payment::whereStatus('Approved')->where('updated_at', '>=', $from)->sum('amount');
            }
            if (Gate::allows('plans')) {
                $metrics['Pending plan requests'] = PlanRequest::whereStatus('Pending')->count();
                $metrics += ['Mining now' => MiningSession::whereNull('completed_at')->where('due_at', '>', now())->count(), 'Awaiting settlement' => MiningSession::whereNull('completed_at')->where('due_at', '<=', now())->count(), 'Completed' => MiningSession::whereNotNull('completed_at')->count()];
            }
            if (Gate::allows('games')) {
                $metrics['Games played'] = GameSession::whereStatus('finished')->count();
            }
            if (Gate::allows('wallet')) {
                $metrics['Coins credited'] = WalletTransaction::where('amount', '>', 0)->sum('amount');
            }
            if (Gate::allows('support')) {
                $metrics['Unresolved tickets'] = Ticket::whereNotIn('status', ['Resolved', 'Closed'])->count();
            }
            if (Gate::allows('content')) {
                $metrics['Published pages'] = Catalog::live('pages')->count();
                $metrics['Enabled banners'] = Catalog::live('ads')->count();
            }
            $chart = [];
            if (Gate::allows('reports') || Gate::allows('users')) {
                $dateExpression = DB::connection()->getDriverName() === 'mysql'
                    ? 'DATE(DATE_ADD(created_at, INTERVAL 5 HOUR))'
                    : "date(created_at, '+5 hours')";
                $counts = User::where('created_at', '>=', $from)->selectRaw($dateExpression.' as local_day, COUNT(*) as total')->groupBy('local_day')->pluck('total', 'local_day');
                foreach (range(0, $days - 1) as $i) {
                    $day = $from->copy()->addDays($i);
                    $chart[$day->copy()->tz(config('zoro.zone'))->format('M d')] = $counts[$day->copy()->tz(config('zoro.zone'))->toDateString()] ?? 0;
                }
            }
            $recent = Log::whereKind('audit')->when(! Gate::allows('security'), fn ($q) => $q->whereUserId($r->user()->id))->latest('id')->limit(8)->get();
            $data += compact('metrics', 'days', 'chart', 'recent');
        } elseif ($tab === 'health') {
            $data += ['health' => ['Database' => DB::connection()->getDriverName(), 'Last scheduler tick' => Cache::get('tick')?->diffForHumans() ?? 'Not seen', 'Queued' => DB::table('jobs')->count(), 'Failed' => DB::table('failed_jobs')->count()]];
        } else {
            if ($tab === 'referrals') {
                $data['rules'] = Catalog::rules();
            }
            $q = ReportService::query($r, $tab);
            if ($r->export) {
                $this->audit('Export '.$tab);

                return ReportService::export($q, $r->export);
            }
            $summary = match ($tab) {
                'ad-events' => 'Impressions '.(clone $q)->whereEvent('impression')->count().' · Clicks '.(clone $q)->whereEvent('click')->count(),
                'payments' => 'Verified PKR '.(clone $q)->whereStatus('Approved')->sum('amount'),
                'transactions' => 'Net coins '.(clone $q)->sum('amount'),
                'rounds' => 'Game rewards '.(clone $q)->sum('reward'),
                'mining' => 'Credited '.(clone $q)->whereNotNull('completed_at')->sum('reward'),
                'referrals' => 'Qualified '.(clone $q)->whereNotNull('rewarded_at')->count(),
                default => ''
            };
            $data += ['summary' => $summary, 'rows' => $q->paginate(15)->withQueryString(), 'roles' => Gate::allows('roles') ? Role::all() : collect()];
        }

        return view('admin', $data);
    }

    public function audit($action, $detail = null)
    {
        Log::create(['kind' => 'audit', 'user_id' => auth()->id(), 'action' => $action, 'detail' => $detail, 'ip' => request()->ip()]);
    }

    public function change(Request $r, string $tab)
    {
        $this->check($tab);
        DB::transaction(function () use ($r, $tab) {
            if ($tab === 'referrals') {
                if ($r->has('review')) {
                    $r->validate(['review' => 'required|integer|min:1']);
                    $ref = Referral::findOrFail($r->integer('review'));
                    $paid = ReferralService::reward($ref->friend_id);
                    $this->audit('Reviewed referral #'.$ref->id, $paid ? 'Credited' : 'No change');
                    $r->session()->flash('admin_message', $paid ? 'Referral credited.' : 'No credit issued. Already paid or requirements not met.');

                    return;
                }
                $r->validate(['referrals' => 'nullable|boolean', 'referral_coins' => 'required|'.config('zoro.catalog.settings.referral_coins'), 'qualifying_sessions' => 'required|'.config('zoro.catalog.settings.qualifying_sessions')]);
                $rules = Catalog::whereSlug('rules')->lockForUpdate()->firstOrFail();
                $values = ['referrals' => $r->boolean('referrals'), 'referral_coins' => $r->integer('referral_coins'), 'qualifying_sessions' => $r->integer('qualifying_sessions')];
                $rules->update(['settings' => array_replace($rules->settings, $values)]);
                $this->audit('Updated referral settings', json_encode($values));
                $r->session()->flash('admin_message', $values['referrals'] ? 'Referral rewards enabled.' : 'Referral rewards paused.');

                return;
            }
            if ($tab === 'coin-rate') {
                if ($r->input('operation') === 'withdrawals') {
                    $r->validate(['minimum' => 'required|integer|between:1,10000000', 'maximum' => 'required|integer|gte:minimum|max:10000000', 'daily' => 'required|integer|gte:maximum|max:100000000', 'fee_pkr' => 'required|integer|between:0,1000000', 'redemption' => 'nullable|boolean']);
                    $rules = Catalog::whereSlug('rules')->lockForUpdate()->firstOrFail();
                    $values = ['manual_wallets' => true, 'redemption' => $r->boolean('redemption')];
                    abort_if($values['redemption'] && ! config('zoro.payouts'), 403);
                    foreach (['minimum', 'maximum', 'daily', 'fee_pkr'] as $field) {
                        $values[$field] = $r->integer($field);
                    }
                    if ($values['redemption'] && intdiv($values['minimum'] * 100, $rules->settings['coins_per_pkr']) <= 100 * $values['fee_pkr']) {
                        throw ValidationException::withMessages(['minimum' => 'The minimum must yield a positive payout after fees.']);
                    }
                    $rules->update(['settings' => array_replace($rules->settings, $values)]);
                    $this->audit('Updated manual withdrawals', json_encode($values));

                    return;
                }
                $r->validate(['coins_per_pkr' => 'required|integer|between:1,1000000']);
                $rules = Catalog::whereSlug('rules')->lockForUpdate()->firstOrFail();
                $rate = $r->integer('coins_per_pkr');
                $this->audit('Updated coins per PKR', $rules->settings['coins_per_pkr'].' to '.$rate);
                $rules->update(['settings' => array_replace($rules->settings, ['coins_per_pkr' => $rate])]);

                return;
            }
            if (config('zoro.catalog.'.$tab)) {
                $item = CatalogService::save($r, $tab);
                if ($tab === 'ads') {
                    $r->session()->flash('saved_ad', $item->id);
                    $r->session()->flash('admin_message', 'Ad saved · '.$item->name.' · '.($item->active ? 'Enabled' : 'Off'));
                }
                $this->audit('Saved '.$tab.' #'.$item->id, implode(',', array_keys($item->getChanges())));

                return;
            }
            if ($tab === 'roles') {
                $role = Role::findOrFail($r->integer('id'));
                abort_if(in_array($role->name, ['Super Administrator', 'Registered User']), 403);
                $role->update(['permissions' => array_values(array_intersect(config('zoro.permissions'), $r->input('permissions', [])))]);
                $this->audit('Permissions '.$role->name);

                return;
            }
            abort_unless($tab === 'users', 404);
            $u = User::lockForUpdate()->findOrFail($r->integer('id'));
            $r->validate(['reason' => 'required|string|max:300', 'operation' => 'required|string']);
            $self = $u->is($r->user());
            abort_if(! $r->user()->allows('roles') && count($u->role?->permissions ?? []), 403);
            switch ($r->operation) {
                case 'role':Gate::authorize('roles');
                    abort_if($self, 403);
                    $u->role()->associate(Role::findOrFail($r->integer('role')));
                    $u->save();
                    break;
                case 'credit':
                    Gate::authorize('wallet');
                    abort_if($self, 403);
                    $r->validate(['amount' => 'required|integer|between:1,1000000', 'nonce' => 'required|uuid']);
                    $amount = $r->integer('amount');
                    $entry = WalletService::post($u, $amount, 'admin credit', 'credit:'.$r->user()->id.':'.$r->nonce, $r->reason);
                    if ($entry->wasRecentlyCreated) {
                        $this->audit('Added '.$amount.' coins to user #'.$u->id, 'Transaction #'.$entry->id.' · '.$r->reason);
                    }
                    $r->session()->flash('admin_message', $entry->wasRecentlyCreated
                        ? number_format($amount).' coins added to '.$u->name.'. Balance: '.number_format($entry->balance).' coins.'
                        : 'This credit has already been processed.');

                    return;
                case 'adjust':Gate::authorize('wallet');
                    abort_if($self, 403);
                    $r->validate(['amount' => 'required|integer|between:-1000000,1000000', 'nonce' => 'required|uuid']);
                    WalletService::post($u, $r->integer('amount'), 'adjustment', 'admin:'.$r->nonce, $r->reason);
                    break;
                case 'assign':
                    Gate::authorize('plans');
                    abort_if($self, 403);
                    $r->validate(['plan' => 'required|integer', 'membership_id' => 'required|integer|min:0']);
                    $current = $u->memberships()->latest('id')->first();
                    if ((int) $current?->id !== $r->integer('membership_id')) {
                        throw ValidationException::withMessages(['plan' => 'This membership changed. Review the current plan and try again.']);
                    }
                    $target = Catalog::live('plans')->lockForUpdate()->find($r->integer('plan'));
                    if (! $target || ($current && $current->plan_id == $target->id && (! $current->ends_at || $current->ends_at->isFuture()))) {
                        throw ValidationException::withMessages(['plan' => 'Choose a different published plan.']);
                    }
                    MembershipService::assign($u, $target->terms(), $r->reason);
                    $this->audit('Changed plan for user #'.$u->id, ($current?->terms['name'] ?? 'None').' to '.$target->name.' - '.$r->reason);
                    $r->session()->flash('admin_message', $u->name.' is now on '.$target->name.'.');

                    return;
                case 'extend':Gate::authorize('plans');
                    abort_if($self, 403);
                    $r->validate(['days' => 'required|integer|between:1,3650']);
                    MembershipService::assign($u, MembershipService::current($u)->terms, $r->reason, $r->integer('days'));
                    break;
                case 'notify':$u->alert($r->reason);
                    break;
                case 'suspend':case 'activate':case 'revoke':abort_if($self, 403);
                    if ($r->operation !== 'revoke') {
                        $u->suspended = $r->operation === 'suspend';
                    }$u->setRememberToken(str()->random(60));
                    $u->save();
                    DB::table('sessions')->whereUserId($u->id)->delete();
                    break;
                default:abort(422);
            }
            $this->audit($r->operation.' user #'.$u->id, $r->reason);
        });

        return back()->with('ok', $r->session()->pull('admin_message', 'Changes saved.'));
    }
}
