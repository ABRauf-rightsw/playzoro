<?php

namespace App\Http\Controllers;

use App\Models\Catalog;
use App\Models\GameSession;
use App\Models\Log;
use App\Models\MiningSession;
use App\Models\Payment;
use App\Models\PlanRequest;
use App\Models\Redemption;
use App\Models\Referral;
use App\Models\Reply;
use App\Models\Ticket;
use App\Models\WalletTransaction;
use App\Services\DailyRewardService;
use App\Services\GameService;
use App\Services\MembershipService;
use App\Services\MiningService;
use App\Services\PaymentService;
use App\Services\PlanRequestService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class PortalController
{
    public const NAV = ['overview' => 'Overview', 'mining' => 'Mining Center', 'plans' => 'Membership Plans', 'games' => 'Games Arena', 'wallet' => 'My Wallet', 'transactions' => 'Transactions', 'payments' => 'Payment Requests', 'daily' => 'Daily Rewards', 'leaders' => 'Leaderboard', 'referrals' => 'Referrals', 'notifications' => 'Notifications', 'profile' => 'Profile Settings', 'support' => 'Help and Support'];

    public function show(Request $r, string $tab = 'overview')
    {
        abort_unless(isset(self::NAV[$tab]), 404);
        $u = $r->user();
        $membership = MembershipService::current($u);
        $plan = MembershipService::terms($membership);
        $rules = Catalog::rules();
        $today = now(config('zoro.zone'))->startOfDay()->utc();
        $data = compact('membership', 'plan', 'tab', 'rules', 'today') + ['nav' => self::NAV];
        if (in_array($tab, ['overview', 'mining'])) {
            MiningService::complete($u);
            $data += ['windows' => MiningService::windows($u), 'running' => MiningSession::whereUserId($u->id)->whereNull('completed_at')->get()];
        }
        if (in_array($tab, ['overview', 'transactions', 'wallet'])) {
            $q = $u->transactions();
            $data += ['entries' => (clone $q)->latest('id')->paginate($tab === 'overview' ? 5 : 20), 'totals' => (clone $q)->selectRaw('type,sum(amount) as total')->groupBy('type')->pluck('total', 'type'), 'earned' => (clone $q)->where('amount', '>', 0)->sum('amount'), 'spent' => -(clone $q)->where('amount', '<', 0)->sum('amount'), 'dailyTotal' => (clone $q)->where('amount', '>', 0)->where('created_at', '>=', $today)->sum('amount')];
        }
        $data += match ($tab) {
            'games' => ['records' => GameSession::whereUserId($u->id)->selectRaw("game_id, MAX(CASE WHEN status = 'finished' THEN score ELSE 0 END) AS best, SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) AS plays, SUM(CASE WHEN updated_at >= ? THEN reward ELSE 0 END) AS earned", [$today, $today])->groupBy('game_id')->get()->keyBy('game_id'), 'game' => $r->game ? Catalog::live('games')->whereSlug($r->game)->firstOrFail() : null],
            'wallet' => ['channels' => PaymentService::channels($rules), 'remaining' => PaymentService::remaining($u, $rules), 'requests' => Redemption::whereUserId($u->id)->latest('id')->paginate(10, ['*'], 'withdrawals')->withQueryString()->fragment('withdraw')],
            'plans' => ['latestRequest' => PlanRequest::whereUserId($u->id)->latest('id')->first(), 'history' => $u->memberships()->latest('id')->paginate()],
            'payments' => ['requests' => Payment::whereUserId($u->id)->latest('id')->paginate()],
            'daily' => DailyRewardService::progress($u),
            'referrals' => ['friends' => Referral::whereUserId($u->id)->with('friend')->latest()->paginate()],
            'notifications' => ['alerts' => $u->notifications()->paginate()],
            'profile' => ['sessions' => DB::table('sessions')->whereUserId($u->id)->get(), 'history' => Log::whereUserId($u->id)->whereKind('login')->latest()->limit(10)->get()],
            'support' => ['tickets' => Ticket::whereUserId($u->id)->with('replies.user')->latest('updated_at')->paginate()],
            'leaders' => $this->leaders($r, $rules),
            default => []
        };

        return view('portal', $data);
    }

    public function leaders(Request $r, array $rules)
    {
        $category = $r->input('category', $rules['rankings'][0] ?? '');
        $period = $r->input('period', 'week');
        if (! in_array($category, $rules['rankings'], true)) {
            return ['leaders' => collect(), 'category' => '', 'period' => $period];
        }
        $now = now(config('zoro.zone'));
        $start = match ($period) {
            'day' => $now->startOfDay(),'week' => $now->startOfWeek(),'month' => $now->startOfMonth(),default => null
        };
        $q = match ($category) {
            'scores' => GameSession::whereStatus('finished')->whereIn('game_id', Catalog::live('games')->where('settings->leaderboard', true)->pluck('id'))->selectRaw('user_id,max(score) as points'),
            'activity' => WalletTransaction::whereIn('type', ['game', 'daily', 'mining'])->selectRaw('user_id,count(*) as points'),
            default => WalletTransaction::whereType($category === 'miners' ? 'mining' : 'game')->selectRaw('user_id,sum(amount) as points')
        };
        if ($start) {
            $q->where('created_at', '>=', $start->utc());
        }
        $leaders = $q->whereHas('user', fn ($q) => $q->wherePrivate(false)->whereSuspended(false))->with('user')->groupBy('user_id')->orderByDesc('points')->limit(100)->get();

        return compact('leaders', 'period', 'category');
    }

    public function act(Request $r, string $action)
    {
        $u = $r->user();
        switch ($action) {
            case 'request-plan':
                $item = PlanRequestService::submit($r);

                return redirect('/portal/plans')->with('ok', $item->terms['name'].' request #'.$item->id.' is pending admin approval.');
            case 'mine':
                MiningService::start($u, $r->string('time'));

                return back()->with('ok', 'Mining started. You can leave this page while it runs.');
            case 'claim':DailyRewardService::claim($u, Catalog::findOrFail($r->integer('id')));
                break;
            case 'payment':PaymentService::submit($r);
                break;
            case 'redeem':PaymentService::reserve($r);

                return redirect('/portal/wallet#withdraw')->with('ok', 'Withdrawal submitted for manual review. Your coins are reserved.');
            case 'read':$u->unreadNotifications()->when($r->id, fn ($q) => $q->whereKey($r->id))->update(['read_at' => now()]);
                break;
            case 'protection':
                abort_unless(config('zoro.email_verification'), 404);
                $r->validate(['current' => 'required|current_password']);
                $u->two_factor = ! $u->two_factor;
                $u->setRememberToken(str()->random(60));
                $u->save();
                $u->alert('Email sign-in protection changed.');
                DB::table('sessions')->whereUserId($u->id)->where('id', '!=', $r->session()->getId())->delete();
                break;
            case 'profile':
                $u->name = $r->validate(['name' => 'required|string|max:80', 'avatar' => 'nullable|image|mimes:png,jpg,webp|max:1024|dimensions:max_width=2000,max_height=2000'])['name'];
                if ($r->file('avatar')) {
                    $u->avatar = $r->file('avatar')->store('avatars', 'public');
                }
                $u->private = $r->boolean('private');
                $u->save();
                break;
            case 'password':$r->validate(['current' => 'required|current_password', 'password' => 'required|string|confirmed|min:10|max:72']);
                $u->password = $r->password;
                $u->setRememberToken(str()->random(60));
                $u->save();
                $u->alert('Your password was changed.');
            case 'revoke':$u->setRememberToken(str()->random(60));
                $u->save();
                DB::table('sessions')->whereUserId($u->id)->where('id', '!=', $r->session()->getId())->delete();
                break;
            default:abort(404);
        }

        return back()->with('ok', 'Saved successfully.');
    }

    public function play(Request $r, string $id)
    {
        if ($id === 'finish') {
            $r->validate(['token' => 'required|string|size:48', 'moves' => 'present|array|list|max:3000', 'score' => 'prohibited']);

            return GameService::finish($r->user(), $r->token, $r->moves);
        }

        return GameService::begin($r->user(), Catalog::findOrFail($id), $r->integer('level', 1));
    }

    public function ticket(Request $r, ?Ticket $ticket = null)
    {
        $u = $r->user();
        if ($ticket) {
            Gate::authorize('view', $ticket);
            abort_if($ticket->status === 'Closed', 409);
        }
        $r->validate(['message' => 'required_without:close|string|max:4000', 'attachment' => 'nullable|image|mimes:png,jpeg,webp|max:3072']);
        DB::transaction(function () use ($ticket, $u, $r) {
            if (! $ticket) {
                $ticket = Ticket::create($r->validate(['subject' => 'required|string|max:150', 'category' => 'required|string|max:50']) + ['user_id' => $u->id, 'status' => 'Open', 'priority' => 'Normal']);
            }
            $staff = $ticket->user_id !== $u->id;
            if ($r->message) {
                $ticket->replies()->create(['user_id' => $u->id, 'message' => $r->message, 'attachment' => $r->file('attachment')?->store('support', 'local')]);
            }
            if ($staff) {
                $ticket->fill($r->validate(['status' => 'required|in:In Progress,Awaiting User Response,Resolved,Closed', 'priority' => 'required|in:Normal,High,Urgent', 'assigned_id' => 'nullable|integer|exists:users,id']));
                $ticket->user->alert('Ticket #'.$ticket->id.' updated.');
                Log::create(['user_id' => $u->id, 'kind' => 'audit', 'action' => 'Reply to #'.$ticket->id, 'detail' => $ticket->status]);
            } else {
                $ticket->status = $r->close ? 'Closed' : 'Open';
            }
            $ticket->touch();
            $ticket->save();
        });

        return back()->with('ok', 'Ticket updated.');
    }

    public function file(Request $r, string $kind, int $id)
    {
        if ($kind === 'receipt') {
            $item = Payment::findOrFail($id);
            abort_unless($item->user_id === $r->user()->id || $r->user()->allows('finance'), 403);
            $path = $item->receipt;
        } else {
            $item = Reply::findOrFail($id);
            Gate::authorize('view', Ticket::findOrFail($item->ticket_id));
            $path = $item->attachment;
        }
        abort_unless($path, 404);

        return Storage::disk('local')->download($path);
    }
}
