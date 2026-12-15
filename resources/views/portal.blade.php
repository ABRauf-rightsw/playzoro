@extends('player')
@section('content')
@php($unread=$me->unreadNotifications()->count())
@if($tab==='overview')
@include('news')
@include('overview')
<x-ad placement="dashboard" :plan="$plan"/>
@endif
@if($tab==='mining')
@include('mining')
@endif
@if(isset($entries) && $tab!=='overview')
@if($tab==='wallet')
@include('coin-rate')
<div class="pz-wallet-summary pz-card">
    @foreach(['Balance'=>$me->wallet->balance,'Total credits'=>$earned,'Total debits'=>$spent] as $key=>$v)
        <div><small>{{ $key }}</small><strong>{{ number_format($v) }}</strong></div>
    @endforeach
</div>
@if($totals->isNotEmpty())
<details><summary>Activity by source</summary>
@foreach($totals as $key=>$v)<div class="line row">{{ str($key)->headline() }}<b>{{ number_format($v) }}</b></div>@endforeach
</details>
@endif
@include('withdrawals')
@endif
<div class="pz-card">@include('player-ledger')</div>
@if($tab!=='overview'){{ $entries->links() }}@endif
@endif
@switch($tab)
@case('plans')@include('request-status')@include('plans')<h3>Membership history</h3>@foreach($history as $m)<p>{{ $m->terms['name'] }} · PKR {{ $m->terms['price'] }} · {{ $m->starts_at->tz(config('zoro.zone'))->format('d M Y') }} · {{ $m->reason }}</p>@endforeach{{ $history->links() }}@break
@case('payments')
@if($list('methods')->count())
<article><h3>Request activation</h3>
<form class="pz-form-grid" method="post" action="/action/payment" enctype="multipart/form-data" x-data="{method:''}">@csrf
<label>Plan<select name="plan">@foreach($list('plans') as $p)@if($p->settings['price'])<option value="{{ $p->id }}" @selected(request('plan')==$p->id)>{{ $p->name }} · PKR {{ $p->settings['price'] }}</option>@endif @endforeach</select></label>
<label>Transfer method<select name="method" x-model="method" required><option value="">Select method</option>@foreach($list('methods') as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select></label>
@foreach($list('methods') as $m)<p x-show="method=='{{ $m->id }}'" x-cloak>{{ $m->settings['details'] }} · Receipt {{ $m->settings['receipt']?'required':'optional' }}</p>@endforeach
<p>Transfer the exact price first. Staff verify each payment before activation. An upgrade {{ $rules['upgrade']==='wait'?'must wait for expiry':'replaces the current plan' }}.</p>
<label>Sender name<input name="sender" required></label><label>Mobile or account<input name="account" required></label><label>Reference (optional)<input name="reference"></label><label>Payment date<input name="paid_on" type="date" required></label><label>Screenshot<input name="receipt" type="file" accept="image/png,image/jpeg,image/webp"></label><label>Remarks<textarea name="remarks"></textarea></label><button>Submit for verification</button></form></article>
@else<div class="pz-card pz-note"><i data-lucide="credit-card"></i><h3>Plan activation</h3><p>To request a membership, select a plan for admin review. No transfer is required to submit a request.</p><a class="btn" href="/portal/plans">Choose a plan</a></div>@endif
@foreach($requests as $item)<article><div class="row"><h3>{{ $item->terms['name'] }} · PKR {{ $item->amount }}</h3>{{ $item->status }}</div><p>{{ $item->decision }}</p>@if($item->receipt)<a href="/file/receipt/{{ $item->id }}">Receipt</a>@endif @if($item->status==='Pending')<x-submit path="/decision/payments/{{ $item->id }}" :fields="['status'=>'Cancelled']">Cancel</x-submit>@endif</article>@endforeach{{ $requests->links() }}@break
@case('games')
<x-ad placement="games" :plan="$plan"/>
@if($game)
    @include('arcade.play')
@else
    @include('games')
@endif
@break
@case('daily')
<div class="pz-streak pz-card"><i data-lucide="zap"></i><b>{{ $metrics['streak'] }} day streak</b><span>{{ $claims->sum('amount') }} / {{ $rules['daily_cap'] }} coins today</span></div>
<div class="pz-card">
@forelse($list('rewards') as $reward)
    @php($s=$reward->settings)
    <div class="pz-task">
        <i data-lucide="{{ $s['icon'] }}"></i>
        <div>
            <b>{{ $reward->name }}</b>
            <div class="pz-points"><strong>+{{ $s['coins'] }} coins</strong><small>{{ $metrics[$s['metric']] }}/{{ $s['target'] }}</small></div>
            <progress aria-label="{{ $reward->name }}" max="{{ $s['target'] }}" value="{{ min($s['target'],$metrics[$s['metric']]) }}"></progress>
        </div>
        @if($claims->contains('reward_id',$reward->id))
            <small>Claimed</small>
        @elseif($s['expires']&&$day>$s['expires'])
            <small>Expired</small>
        @elseif($metrics[$s['metric']]>=$s['target']&&$claims->sum('amount')+$s['coins']<=$rules['daily_cap'])
            <x-submit path="/action/claim" :fields="['id'=>$reward->id]">Claim</x-submit>
        @endif
    </div>
@empty
    <p>No challenges available today.</p>
@endforelse
</div>
@break
@case('leaders')
<div class="pz-card pz-list"><form class="filters"><select aria-label="Category" name="category">@foreach($rules['rankings'] as $c)<option @selected($category===$c)>{{ $c }}</option>@endforeach</select><select aria-label="Period" name="period">@foreach(['day','week','month','all'] as $v)<option @selected($period===$v)>{{ $v }}</option>@endforeach</select><button>Show rankings</button></form>
@forelse($leaders as $leader)<div class="line row"><b>#{{ $loop->iteration }}</b><span class="avatar">{{ mb_substr($leader->user->name,0,1) }}</span>{{ $leader->user->alias }}<strong>{{ $leader->points }}</strong></div>@empty<div class="pz-empty"><i data-lucide="trophy"></i>No rankings yet.</div>@endforelse</div> @break
@case('referrals')
<section class="pz-card pz-note">
    <i data-lucide="users"></i>
    @if($rules['referrals'])
        <h3>Earn {{ number_format($rules['referral_coins']) }} coins per referral</h3>
        <p>Share your link or code. You earn one reward per friend
            @if($rules['qualifying_sessions'])
                after they complete {{ $rules['qualifying_sessions'] }} {{ str('mining session')->plural($rules['qualifying_sessions']) }} that earn coins.
            @else
                when they sign up.
            @endif
            @if(config('zoro.email_verification')) Both accounts must have verified email addresses. @endif
        </p>
        <small>Your referral code</small><strong>{{ $me->code }}</strong>
        <div class="copy-link" style="width:100%;max-width:620px;flex-wrap:wrap" x-data="{label:'Copy link'}">
            <input style="min-width:0;flex:1 1 180px" aria-label="Referral link" x-ref="link" readonly value="{{ route('register',['ref'=>$me->code]) }}">
            <button type="button" x-text="label" @click="async () => { try { await navigator.clipboard.writeText($refs.link.value); label='Copied' } catch { $refs.link.select(); label='Select and copy' } }">Copy link</button>
        </div>
    @else
        <h3>Referrals are paused</h3><p>Your previous rewards remain in your wallet history.</p>
    @endif
</section>
<div class="pz-wallet-summary pz-card">
    <div><small>Invited</small><strong>{{ $friends->total() }}</strong></div>
    <div><small>Rewarded</small><strong>{{ $rewarded }}</strong></div>
    <div><small>Coins earned</small><strong>{{ number_format($earnedCoins) }}</strong></div>
</div>
<section class="pz-card">
    <div class="pz-heading"><h3>Referral history</h3><small>{{ $friends->total()-$rewarded }} pending</small></div>
    @forelse($friends as $f)
        <div class="row line">
            <div><b>{{ $f->friend?->alias ?? 'Former player' }}</b><br><small>Joined {{ $f->created_at->tz(config('zoro.zone'))->format('d M Y') }}</small></div>
            @if($f->rewarded_at)
                <div><strong>+{{ number_format($f->credit?->amount??0) }} coins</strong><br><small>Paid {{ $f->rewarded_at->tz(config('zoro.zone'))->format('d M Y') }}</small></div>
            @elseif(!$rules['referrals'])
                <small>Paused</small>
            @elseif($f->friend?->suspended || !$f->friend)
                <small>Pending</small>
            @elseif(config('zoro.email_verification') && !$f->friend->hasVerifiedEmail())
                <small>Awaiting verification</small>
            @elseif($f->completed_sessions_count < $rules['qualifying_sessions'])
                <small>Pending · {{ $f->completed_sessions_count }}/{{ $rules['qualifying_sessions'] }} sessions</small>
            @else
                <small>Pending review</small>
            @endif
        </div>
    @empty
        <p>No invites yet.</p>
    @endforelse
    {{ $friends->links() }}
</section>
@break
@case('notifications')
@include('news')
<div class="pz-card pz-list">
<div class="pz-session"><h3>{{ $unread }} unread</h3>@if($unread)<x-submit path="/action/read">Mark all read</x-submit>@endif</div>
@forelse($alerts as $a)<div class="line row {{ $a->read_at?'is-read':'' }}"><i data-lucide="bell"></i><div>{{ $a->data['message'] }}<br><small>{{ $a->created_at->tz(config('zoro.zone'))->format('d M Y · H:i') }} PKT</small></div> @if(!$a->read_at)<x-submit path="/action/read" :fields="['id'=>$a->id]" class="ghost">Mark read</x-submit>@endif</div>@empty<div class="pz-empty">No notifications yet.</div>@endforelse</div>{{ $alerts->links() }}@break
@case('profile')
<div class="grid md:grid-cols-2 gap-4"><article><div class="pz-profile"><span class="avatar">@if($me->avatar)<img src="/storage/{{ $me->avatar }}" alt="">@else{{ mb_strtoupper(mb_substr($me->name,0,1)) }}@endif</span><div><h3>{{ $me->email }}</h3><small>{{ $me->phone }}</small></div></div><form method="post" action="/action/profile" enctype="multipart/form-data">@csrf<label>Name<input name="name" value="{{ $me->name }}"></label><label>Avatar<input type="file" name="avatar"></label><label><input type="checkbox" name="private" @checked($me->private)> Hide me from rankings</label><button>Save profile</button></form></article>
<article><h3>Change password</h3><form method="post" action="/action/password">@csrf<label>Current password<input name="current" type="password" required></label><label>New password<input name="password" type="password" required></label><label>Confirm password<input name="password_confirmation" type="password" required></label><button>Change password</button></form></article></div>
@if(config('zoro.email_verification'))
<article><h3>Email sign-in protection</h3><form action="/action/protection" method="post">@csrf<label>Current password<input type="password" name="current" required></label><button>{{ $me->two_factor?'Disable':'Enable' }} email codes</button></form></article>
@endif
<div class="pz-card pz-session"><h3>{{ count($sessions) }} sessions</h3><x-submit path="/action/revoke">Sign out other devices</x-submit></div><h3>Recent sign-ins</h3>@foreach($history as $entry)<p>{{ $entry->created_at->tz(config('zoro.zone')) }} · {{ $entry->ip }}</p>@endforeach @break
@case('support')
<article><h3>Open a support ticket</h3><form class="pz-form-grid" method="post" action="/ticket" enctype="multipart/form-data">@csrf<label>Category<select name="category"><option>Membership</option><option>Payment</option><option>Mining</option><option>Game</option><option>Account</option></select></label><label>Subject<input name="subject" required></label><label>Description<textarea name="message" required></textarea></label><label>Screenshot<input name="attachment" type="file"></label><button>Open ticket</button></form></article>@include('tickets')@break
@endswitch
@if(in_array($tab,['overview','mining']) || ($tab==='games' && isset($game)))
    @include('ad-breaks')
@endif
<div class="md:hidden"><x-ad placement="mobile" :plan="$plan"/></div>
@endsection