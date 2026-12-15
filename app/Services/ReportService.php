<?php

namespace App\Services;

use App\Models\AdEvent;
use App\Models\Claim;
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
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportService
{
    const TABLES = ['users' => User::class, 'memberships' => Membership::class, 'plan-requests' => PlanRequest::class, 'payments' => Payment::class, 'redemptions' => Redemption::class, 'wallets' => Wallet::class, 'transactions' => WalletTransaction::class, 'rounds' => GameSession::class, 'mining' => MiningSession::class, 'claims' => Claim::class, 'referrals' => Referral::class, 'security' => Log::class, 'audit' => Log::class, 'ad-events' => AdEvent::class, 'tickets' => Ticket::class, 'roles' => Role::class];

    public static function query(Request $r, string $tab)
    {
        $class = self::TABLES[$tab];
        $q = $class::query();
        if (in_array($tab, ['security', 'audit'])) {
            $q->where('kind', $tab === 'security' ? 'security' : 'audit');
        }
        if ($tab === 'referrals') {
            $q->with(['user', 'friend', 'credit'])->withCount('completedSessions');
            if ($r->state === 'paid') {
                $q->whereNotNull('rewarded_at');
            } elseif ($r->state === 'pending') {
                $q->whereNull('rewarded_at');
            }
        }
        if ($tab === 'redemptions') {
            $q->with('user.wallet');
        }
        if ($tab === 'plan-requests') {
            $q->with('user');
        }
        if ($tab === 'tickets') {
            $q->with('replies.user');
        }
        if ($tab === 'users') {
            $q->with('role', 'wallet', 'latestMembership');
        }
        $columns = \Schema::getColumnListing((new $class)->getTable());
        $r->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d', 'q' => 'nullable|string|max:80', 'type' => 'nullable|string', 'status' => 'nullable|string']);
        $local = now(config('zoro.zone'));
        if ($r->filled('period')) {
            $start = match ($r->period) {
                'today' => $local->copy(),'yesterday' => $local->copy()->subDay(),'week' => $local->copy()->startOfWeek(),'month' => $local->copy()->startOfMonth(),'quarter' => $local->copy()->startOfQuarter(),'year' => $local->copy()->startOfYear(),default => null
            };
            if ($start) {
                $r->merge(['from' => $start->toDateString(), 'to' => ($r->period === 'yesterday' ? $start : $local)->toDateString()]);
            }
        }
        foreach (['from', 'to'] as $key) {
            if ($r->filled($key)) {
                $q->where('created_at', $key === 'from' ? '>=' : '<', Carbon::parse($r->$key, config('zoro.zone'))->addDays($key === 'to' ? 1 : 0)->utc());
            }
        }
        foreach (['status', 'type', 'user_id', 'plan_id'] as $key) {
            if ($r->filled($key) && in_array($key, $columns)) {
                $q->where($key, $r->$key);
            }
        }
        if ($tab === 'mining') {
            match ($r->input('state')) {
                'running' => $q->whereNull('completed_at')->where('due_at', '>', now()),
                'waiting' => $q->whereNull('completed_at')->where('due_at', '<=', now()),
                'completed' => $q->whereNotNull('completed_at'),
                default => null,
            };
        }
        if ($tab === 'ad-events' && $r->filled('ad_id')) {
            $q->where('ad_id', $r->integer('ad_id'));
        }
        if ($tab === 'rounds' && $r->filled('game_id')) {
            $q->where('game_id', $r->integer('game_id'));
        }
        if ($tab === 'users' && in_array($r->state, ['active', 'suspended'])) {
            $q->where('suspended', $r->state === 'suspended');
        }
        if ($r->filled('q')) {
            $q->where(function ($q) use ($columns, $r) {
                if ($q->getModel() instanceof Referral) {
                    foreach (['user', 'friend'] as $relation) {
                        $q->orWhereHas($relation, fn ($player) => $player->where('name', 'like', '%'.$r->q.'%')->orWhere('email', 'like', '%'.$r->q.'%'));
                    }
                }
                if ($q->getModel() instanceof PlanRequest) {
                    $q->whereHas('user', fn ($player) => $player->where('name', 'like', '%'.$r->q.'%')->orWhere('email', 'like', '%'.$r->q.'%'));
                }
                foreach (array_intersect($columns, ['name', 'email', 'phone', 'reference', 'sender', 'subject', 'action', 'id']) as $key) {
                    $q->orWhere($key, 'like', '%'.$r->q.'%');
                }
            });
        }

        return $q->latest('id');
    }

    public static function row($item)
    {
        $row = collect($item->attributesToArray())->except(['password', 'remember_token', 'token', 'challenge', 'rules', 'terms', 'method', 'receipt', 'avatar', 'code', 'account', 'ip', 'detail']);
        if ($item instanceof Referral) {
            $row->put('inviter', $item->user?->name)->put('friend', $item->friend?->name)->put('credited_coins', $item->credit?->amount ?? 0);
        }
        foreach ($row as $key => $v) {
            if (str_ends_with($key, '_at') && $v) {
                $row[$key] = Carbon::parse($v)->tz(config('zoro.zone'))->format('d M Y H:i');
            }
        }

        return $row->map(fn ($v) => is_array($v) ? implode(', ', $v) : (string) $v)->all();
    }

    public static function export($query, string $format)
    {
        abort_unless(in_array($format, ['xlsx', 'csv', 'pdf']), 404);
        $rows = $query->limit(5001)->get()->map(fn ($row) => self::row($row));
        abort_if($rows->count() > 5000, 422, 'Select a smaller range.');
        if ($rows->isNotEmpty()) {
            $rows->prepend(array_keys($rows->first()));
        }
        if ($format === 'pdf') {
            $pdf = new Dompdf;
            $pdf->loadHtml('<style>body{font:10px DejaVu Sans}p{border-bottom:1px solid #ccc;padding:6px;overflow-wrap:anywhere}</style><h1>Play Zoro report</h1>'.$rows->map(fn ($row) => '<p>'.e(implode(' | ', $row)).'</p>')->implode(''));
            $pdf->render();

            return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="report.pdf"']);
        }

        return response()->streamDownload(function () use ($rows, $format) {
            if ($format === 'csv') {
                $out = fopen('php://output', 'w');
                foreach ($rows as $row) {
                    fputcsv($out, array_map(fn ($v) => preg_match('/^[\s=+@-]/', $v) ? "'".$v : $v, $row), ',', '"', '');
                }
            } else {
                $book = new Spreadsheet;
                foreach ($rows as $i => $row) {
                    foreach (array_values($row) as $j => $value) {
                        $book->getActiveSheet()->setCellValueExplicit([$j + 1, $i + 1], $value, DataType::TYPE_STRING);
                    }
                }(new Xlsx($book))->save('php://output');
            }
        }, 'report.'.$format);
    }
}
