@extends('layout')
@section('content')
@if($tab==='overview')
@include('news')
@include('overview')
@include('coin-rate')
<x-ad placement="dashboard" :plan="$plan"/>
@endif
@if(in_array($tab,['mining','overview']))
@include('mining')
@endif
@if(isset($entries))
@if($tab==='wallet')
@include('coin-rate')
<div class="metrics">@foreach(['Balance'=>$me->wallet->balance,'Total credits'=>$earned,'Total debits'=>$spent]+$totals->all() as $key=>$v)<article>{{ ucfirst($key) }}<h3>{{ number_format($v) }}</h3></article>@endforeach</div>
@if(config('zoro.payouts')&&$rules['redemption'])
<article><h3>Redeem coins</h3><p>{{ $rules['coins_per_pkr'] }} coins per PKR · Fee PKR {{ $rules['fee_pkr'] }}</p><form method="post" action="/action/redeem">@csrf<label>Coins<input name="amount" required type="number"></label><label>Method<select name="method">@foreach($list('methods') as $method)@if($method->settings['payout'])<option value="{{ $method->id }}">{{ $method->name }}</option>@endif @endforeach</select></label><label>Account<input name="account" required></label><button>Reserve and request</button></form></article>
@else<p>Virtual coins have no guaranteed cash value. Redemption is disabled.</p>@endif
@foreach($requests as $item)<div class="line row">{{ $item->amount }} · {{ $item->status }} @if($item->status==='Pending')<x-submit path="/decision/redemptions/{{ $item->id }}" :fields="['status'=>'Cancelled']">Cancel</x-submit>@endif</div>@endforeach
@endif
<div class="row"><h3>Transactions</h3>@if($tab!=='transactions')<a href="/portal/transactions">View all →</a>@endif</div>
@forelse($entries as $e)<div class="line row ledger-row"><span><i data-lucide="{{ ['mining'=>'pickaxe','game'=>'gamepad-2','daily'=>'gift','referral'=>'users'][$e->type]??'wallet' }}"></i><b>{{ str($e->type)->headline() }}</b><small>{{ $e->created_at->tz(config('zoro.zone'))->format('d M Y · H:i') }}</small></span><strong class="{{ $e->amount>0?'positive':'negative' }}">{{ $e->amount>0?'+':'' }}{{ number_format($e->amount) }}</strong></div>@empty<p>No wallet activity yet.</p>@endforelse
@if($tab!=='overview'){{ $entries->links() }}@endif
@endif
@switch($tab)
@case('plans')@include('request-status')@include('plans')<h3>Membership history</h3>@foreach($history as $m)<p>{{ $m->terms['name'] }} · PKR {{ $m->terms['price'] }} · {{ $m->starts_at->tz(config('zoro.zone'))->format('d M Y') }} · {{ $m->reason }}</p>@endforeach{{ $history->links() }}@break
@case('payments')
@if($list('methods')->count())
<article><h3>Request activation</h3>
<form method="post" action="/action/payment" enctype="multipart/form-data" x-data="{method:''}">@csrf
<label>Plan<select name="plan">@foreach($list('plans') as $p)@if($p->settings['price'])<option value="{{ $p->id }}" @selected(request('plan')==$p->id)>{{ $p->name }} · PKR {{ $p->settings['price'] }}</option>@endif @endforeach</select></label>
<label>Transfer method<select name="method" x-model="method" required><option value="">Select method</option>@foreach($list('methods') as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select></label>
@foreach($list('methods') as $m)<p x-show="method=='{{ $m->id }}'" x-cloak>{{ $m->settings['details'] }} · Receipt {{ $m->settings['receipt']?'required':'optional' }}</p>@endforeach
<p>Transfer the exact price first. Staff verify each payment before activation. An upgrade {{ $rules['upgrade']==='wait'?'must wait for expiry':'replaces the current plan' }}.</p>
<label>Sender name<input name="sender" required></label><label>Mobile or account<input name="account" required></label><label>Reference (optional)<input name="reference"></label><label>Payment date<input name="paid_on" type="date" required></label><label>Screenshot<input name="receipt" type="file" accept="image/png,image/jpeg,image/webp"></label><label>Remarks<textarea name="remarks"></textarea></label><button>Submit for verification</button></form></article>
@else<p>To request a membership, select a plan for admin review. No transfer is required to submit a request.</p><a class="btn" href="/portal/plans">Choose a plan</a>@endif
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
<p>{{ $metrics['streak'] }} day streak · {{ $claims->sum('amount') }} / {{ $rules['daily_cap'] }} coins today</p>
@foreach($list('rewards') as $reward)@php($s=$reward->settings)
<article class="row"><i data-lucide="{{ $s['icon'] }}"></i><b>{{ $reward->name }}</b><span>{{ $metrics[$s['metric']] }}/{{ $s['target'] }} · +{{ $s['coins'] }}</span>
@if($claims->contains('reward_id',$reward->id))Claimed @elseif($s['expires']&&$day>$s['expires'])Expired @elseif($metrics[$s['metric']]>=$s['target']&&$claims->sum('amount')+$s['coins']<=$rules['daily_cap'])<x-submit path="/action/claim" :fields="['id'=>$reward->id]">Claim</x-submit>@endif</article>@endforeach @break
@case('leaders')
<form class="filters"><select name="category">@foreach($rules['rankings'] as $c)<option @selected($category===$c)>{{ $c }}</option>@endforeach</select><select name="period">@foreach(['day','week','month','all'] as $v)<option @selected($period===$v)>{{ $v }}</option>@endforeach</select><button>Show rankings</button></form>
@forelse($leaders as $leader)<div class="line row"><b>#{{ $loop->iteration }}</b><span class="avatar">{{ mb_substr($leader->user->name,0,1) }}</span>{{ $leader->user->alias }}<strong>{{ $leader->points }}</strong></div>@empty<p>No rankings yet.</p>@endforelse @break
@case('referrals')
@if($rules['referrals'])<p>Share your link. Both accounts must be verified. Earn {{ $rules['referral_coins'] }} coins after {{ $rules['qualifying_sessions'] }} completed sessions.</p><div class="copy-link" x-data="{label:'Copy link'}"><input aria-label="Referral link" x-ref="link" readonly value="{{ url('/register?ref='.$me->code) }}"><button type="button" x-text="label" @click="async () => { try { await navigator.clipboard.writeText($refs.link.value); label='Copied' } catch { $refs.link.select(); label='Select and copy' } }">Copy link</button></div>@else<p>Referrals are disabled.</p>@endif
<h3>{{ $friends->total() }} referrals</h3>@foreach($friends as $f)<div class="line">{{ $f->friend?->alias ?? 'Former player' }} · {{ $f->rewarded_at?'Qualified':'Pending' }}</div>@endforeach{{ $friends->links() }}@break
@case('notifications')
@include('news')<x-submit path="/action/read">Mark all read</x-submit>
@foreach($alerts as $a)<div class="line row">{{ $a->data['message'] }} @if(!$a->read_at)<x-submit path="/action/read" :fields="['id'=>$a->id]" class="ghost">Mark read</x-submit>@endif</div>@endforeach{{ $alerts->links() }}@break
@case('profile')
<div class="grid md:grid-cols-2 gap-4"><article><h3>{{ $me->email }}</h3><p>{{ $me->phone }}</p><form method="post" action="/action/profile" enctype="multipart/form-data">@csrf<label>Name<input name="name" value="{{ $me->name }}"></label><label>Avatar<input type="file" name="avatar"></label><label><input type="checkbox" name="private" @checked($me->private)> Hide me from rankings</label><button>Save profile</button></form></article>
<article><h3>Change password</h3><form method="post" action="/action/password">@csrf<label>Current password<input name="current" type="password" required></label><label>New password<input name="password" type="password" required></label><label>Confirm password<input name="password_confirmation" type="password" required></label><button>Change password</button></form></article></div>
@if(config('zoro.email_verification'))
<article><h3>Email sign-in protection</h3><form action="/action/protection" method="post">@csrf<label>Current password<input type="password" name="current" required></label><button>{{ $me->two_factor?'Disable':'Enable' }} email codes</button></form></article>
@endif
<h3>{{ count($sessions) }} sessions</h3><x-submit path="/action/revoke">Sign out other devices</x-submit><h3>Recent sign-ins</h3>@foreach($history as $entry)<p>{{ $entry->created_at->tz(config('zoro.zone')) }} · {{ $entry->ip }}</p>@endforeach @break
@case('support')
<article><form method="post" action="/ticket" enctype="multipart/form-data">@csrf<label>Category<select name="category"><option>Membership</option><option>Payment</option><option>Mining</option><option>Game</option><option>Account</option></select></label><label>Subject<input name="subject" required></label><label>Description<textarea name="message" required></textarea></label><label>Screenshot<input name="attachment" type="file"></label><button>Open ticket</button></form></article>@include('tickets')@break
@endswitch
@if(in_array($tab,['overview','mining']) || ($tab==='games' && isset($game)))
    @include('ad-breaks')
@endif
<div class="md:hidden"><x-ad placement="mobile" :plan="$plan"/></div>
@endsection