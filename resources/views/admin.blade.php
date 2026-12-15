@extends('layout')
@section('content')
@if($tab==='dashboard')
@include('operations')
@elseif($tab==='plans')
@include('manage-plans')
@elseif($tab==='health')@foreach($health as $name=>$value)<div class="line row">{{ $name }}<b>{{ $value }}</b></div>@endforeach
@elseif($tab==='coin-rate')
    @include('coin-rate')
    @include('withdrawal-settings')
@elseif($tab==='ads')
    @include('ad-manager')
@elseif($fields)
<p>List fields use commas. Dates and start times use Pakistan time. Image paths come from the media library.</p>
@if(!in_array($tab,['games','site','settings']))<details><summary>＋ Add {{ str($tab)->singular() }}</summary>@include('editor',['item'=>null])</details>@endif
@foreach($items as $item)<details><summary>#{{ $item->id }} · {{ $item->name }} <small>{{ $item->active?'Published':'Disabled' }}</small></summary>
@if($tab==='media')<img class="max-w-48" src="{{ $item->settings['path'] }}" alt="">@endif
@include('editor',['item'=>$item])</details>@endforeach
@else
@if($tab==='referrals')
<article>
    <div class="row"><h3>Referral rewards</h3><strong>{{ $rules['referrals']?'Enabled':'Paused' }}</strong></div>
    <form method="post" action="/admin/referrals">@csrf
        <div class="grid md:grid-cols-2 gap-4">
            <label>Coins per referral<input type="number" name="referral_coins" required min="1" max="1000000" value="{{ old('referral_coins',$rules['referral_coins']) }}"></label>
            <label>Required mining sessions<input type="number" name="qualifying_sessions" required min="0" max="1000" value="{{ old('qualifying_sessions',$rules['qualifying_sessions']) }}"></label>
        </div>
        <small>Set 0 to reward signups. Otherwise, only completed sessions that earned coins count. @if(config('zoro.email_verification'))Both accounts must verify their email.@else Email verification is off. Requiring a session helps limit fake signups. @endif</small>
        <small>Changes apply to new and pending referrals. Recheck an older invite to credit it if eligible. Paid rewards stay unchanged.</small>
        <label><input type="checkbox" name="referrals" value="1" @checked(old('referral_coins')!==null?old('referrals'):$rules['referrals'])> Enable referrals</label>
        <button>Save referral settings</button>
    </form>
</article>
@endif
<form class="filters"><label>Period<select name="period"><option value="">Custom or all</option>@foreach(['today','yesterday','week','month','quarter','year'] as $period)<option value="{{ $period }}" @selected(request('period')===$period)>{{ ucfirst($period) }}</option>@endforeach</select></label>
@if($tab==='users')<label>Account<select name="state"><option value="">Any</option>@foreach(['active','suspended'] as $state)<option @selected(request('state')===$state)>{{ $state }}</option>@endforeach</select></label>@endif
@if($tab==='mining')<label>Session<select name="state"><option value="">Any status</option>@foreach(['running'=>'Mining in progress','waiting'=>'Awaiting settlement','completed'=>'Completed'] as $value=>$title)<option value="{{ $value }}" @selected(request('state')===$value)>{{ $title }}</option>@endforeach</select></label>@endif
@if($tab==='referrals')<label>Reward<select name="state"><option value="">All</option><option value="pending" @selected(request('state')==='pending')>Pending</option><option value="paid" @selected(request('state')==='paid')>Paid</option></select></label>@endif
<label>Search<input name="q" value="{{ request('q') }}"></label>
@foreach(['from','to'] as $key)<label>{{ ucfirst($key) }}<input name="{{ $key }}" type="date" value="{{ request($key) }}"></label>@endforeach
@foreach(['ad_id'=>['ad-events'],'game_id'=>['rounds'],'user_id'=>['plan-requests','payments','memberships','wallets','rounds','mining','transactions','claims','tickets','referrals','redemptions','security','audit'],'plan_id'=>['plan-requests','payments','memberships'],'type'=>['transactions'],'status'=>['plan-requests','payments','rounds','tickets','redemptions']] as $key=>$tabs)@if(in_array($tab,$tabs))<label>{{ str($key)->headline() }}<input name="{{ $key }}" value="{{ request($key) }}"></label>@endif @endforeach
<button>Filter</button><a href="/admin/{{ $tab }}">Reset</a></form>
<div class="row"><small>{{ $rows->total() }} records @if($summary)· {{ $summary }}@endif</small><div class="flex gap-3">@foreach(['csv','xlsx','pdf'] as $ext)<a href="{{ request()->fullUrlWithQuery(['export'=>$ext]) }}">{{ strtoupper($ext) }}</a>@endforeach</div></div>
@if($tab==='tickets')@include('tickets',['tickets'=>$rows])
@else
@forelse($rows as $row)
@if($tab==='referrals')
    <article>
        <div class="row"><b>#{{ $row->user_id }} {{ $row->user?->name }} invited #{{ $row->friend_id }} {{ $row->friend?->name }}</b>
        <strong>{{ $row->rewarded_at?'Paid · +'.number_format($row->credit?->amount??0).' coins':'Pending' }}</strong></div>
        <small>Joined {{ $row->created_at->tz(config('zoro.zone'))->format('d M Y, H:i') }} PKT · {{ $row->completed_sessions_count }} rewarded sessions</small>
        @if($row->rewarded_at)
            <p>Credited {{ $row->rewarded_at->tz(config('zoro.zone'))->format('d M Y, H:i') }} PKT · Transaction #{{ $row->credit?->id }}</p>
        @elseif($rules['referrals'])
            <x-submit path="/admin/referrals" :fields="['review'=>$row->id]" class="ghost">Recheck &amp; credit if eligible</x-submit>
        @endif
    </article>
    @continue
@endif
@if($tab==='redemptions')
    @include('withdrawal-review')
    @continue
@endif
@if($tab==='plan-requests')
    @include('plan-review')
    @continue
@endif
@if($tab==='users')
@php($canCredit=$me->can('wallet') && !$me->is($row) && $row->wallet && ($me->allows('roles') || !count($row->role?->permissions??[])))
@if($canCredit)
<dialog id="credit-{{ $row->id }}" aria-labelledby="credit-title-{{ $row->id }}" style="margin:auto;width:min(92vw,460px);background:#101c20;color:#effffa;border:1px solid #33564f;border-radius:20px;padding:24px;max-height:90dvh;overflow:auto;box-shadow:0 0 0 100vmax #020809b8">
    <h3 id="credit-title-{{ $row->id }}">Add coins</h3>
    <p style="overflow-wrap:anywhere">{{ $row->name }} · {{ $row->email }}</p>
    <form action="/admin/users" method="post" x-data="{amount:'',busy:false}" @submit="busy=true">
        @csrf
        <input type="hidden" name="operation" value="credit">
        <input type="hidden" name="id" value="{{ $row->id }}">
        <input type="hidden" name="nonce" value="{{ Str::uuid() }}">
        <div class="row"><small>Current balance</small><strong>{{ number_format($row->wallet->balance) }} coins</strong></div>
        <label>Coins to add<input type="number" name="amount" min="1" max="1000000" step="1" required autofocus x-model.number="amount" placeholder="e.g. 500"></label>
        <label>Reason<input name="reason" maxlength="300" required placeholder="e.g. Event bonus"></label>
        <div class="row" aria-live="polite"><small>New balance</small><strong x-text="Number.isInteger(amount) && amount>0 && amount<=1000000 ? ({{ (int)$row->wallet->balance }}+amount).toLocaleString('en-US')+' coins' : '—'"></strong></div>
        <div class="row">
            <button type="button" class="ghost" onclick="this.closest('dialog').close()">Cancel</button>
            <button type="submit" :disabled="busy">Confirm credit</button>
        </div>
    </form>
</dialog>
@endif
@php($canMove=$me->can('plans') && !$me->is($row) && ($me->allows('roles') || !count($row->role?->permissions??[])))
@if($canMove)
    @include('assign-plan')
@endif
<details class="person-record"><summary>
    <span><b>{{ $row->name }}</b><small>{{ $row->email }}</small></span>
    <span>{{ $row->role?->name }}<small>#{{ $row->id }} · {{ $row->suspended?'Suspended':'Active' }}</small></span>
    @can('plans')<span>{{ $row->latestMembership?->terms['name']??'No plan' }}<small>{{ $row->latestMembership?->ends_at?->isPast()?'Expired':($row->latestMembership?->ends_at?->tz(config('zoro.zone'))->format('d M Y')??($row->latestMembership?'Unlimited':'—')) }}</small></span>@endcan
    <div class="flex flex-wrap gap-3 items-center">
        @if($canCredit)
            <button type="button" class="ghost" aria-haspopup="dialog" aria-controls="credit-{{ $row->id }}" onclick="event.preventDefault();event.stopPropagation();document.getElementById(this.getAttribute('aria-controls')).showModal()"><i data-lucide="coins"></i>Add coins</button>
        @endif
        @if($canMove)
            <button type="button" aria-haspopup="dialog" aria-controls="move-plan-{{ $row->id }}" onclick="event.preventDefault();event.stopPropagation();document.getElementById(this.getAttribute('aria-controls')).showModal()"><i data-lucide="gem"></i>Assign plan</button>
        @endif
        <strong>Manage <i data-lucide="chevron-down"></i></strong>
    </div>
</summary>
@else
<details><summary>@if($tab==='mining'){{ $row->completed_at?'Completed':($row->due_at->isFuture()?'Mining in progress':'Awaiting settlement') }} · @endif#{{ $row->id }} · {{ $row->name??$row->action??$row->type??$row->status??('Player '.($row->user_id??'')) }} · {{ $row->created_at?->tz(config('zoro.zone'))->format('M d, H:i') }}</summary>
@endif
<dl>@foreach(App\Services\ReportService::row($row) as $key=>$value)<dt>{{ str($key)->headline() }}</dt><dd>{{ $value }}</dd>@endforeach</dl>
@if(in_array($tab,['audit','security']))<p>{{ $row->detail }} · {{ $row->ip }}</p>@endif
@if(in_array($tab,['payments','memberships']))<p>{{ $row->terms['name'] }} · PKR {{ $row->terms['price'] }} · {{ implode(', ',$row->terms['benefits']) }}</p>@endif
@if($tab==='users')<p>{{ $row->role?->name }} @can('wallet') · {{ $row->wallet?->balance }} coins @endcan</p>
<div class="flex flex-wrap gap-3">@foreach(['memberships','mining','rounds','payments','transactions'] as $key)@if(isset($nav[$key]))<a href="/admin/{{ $key }}?user_id={{ $row->id }}">{{ $nav[$key] }}</a>@endif @endforeach</div>
<form action="/admin/users" method="post" x-data="{op:'notify'}">@csrf<input type="hidden" name="id" value="{{ $row->id }}"><input type="hidden" name="nonce" value="{{ Str::uuid() }}">
<label>Action<select name="operation" x-model="op"><option value="notify">Send notification</option><option>{{ $row->suspended?'activate':'suspend' }}</option><option value="revoke">Revoke sessions</option>@can('wallet')<option value="adjust">Adjust coins</option>@endcan @can('plans')<option value="extend">Extend current plan</option>@endcan @can('roles')<option>role</option>@endcan</select></label>
<label x-show="op==='adjust'">Signed coin amount<input name="amount" type="number"></label><label x-show="op==='extend'">Days<input name="days" type="number"></label>

<label x-show="op==='role'">Role<select name="role">@foreach($roles as $role)<option value="{{ $role->id }}">{{ $role->name }}</option>@endforeach</select></label>
<label>Reason or message<input required name="reason"></label><button>Apply action</button></form>
@elseif($tab==='payments')
<p>Account · {{ $row->account }} · {{ $tab==='payments'?$row->method['name']:$row->method }}</p>
@if($row->receipt)<a href="/file/receipt/{{ $row->id }}">Download receipt</a>@endif
@if(in_array($row->status,['Pending','Under Review']))
<form method="post" action="/decision/{{ $tab }}/{{ $row->id }}">@csrf<label>Verification decision<select name="status" required><option value="">Choose after verification</option>@if($row->status==='Pending')<option>Under Review</option>@endif<option>{{ $row->status==='Approved'?'Paid':'Approved' }}</option><option>Rejected</option></select></label><label>Remarks<textarea name="decision" required></textarea></label><button>Record decision</button></form>@endif
@elseif($tab==='roles'&&!in_array($row->name,['Super Administrator','Registered User']))
<form method="post" action="/admin/roles">@csrf<input type="hidden" name="id" value="{{ $row->id }}">@foreach(config('zoro.permissions') as $permission)<label><input type="checkbox" name="permissions[]" value="{{ $permission }}" @checked(in_array($permission,$row->permissions))> {{ $permission }}</label>@endforeach<button>Update permissions</button></form>
@endif</details>
@empty<p>No records match your filters.</p>@endforelse
{{ $rows->links() }}@endif @endif
@endsection