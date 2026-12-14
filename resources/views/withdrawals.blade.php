@php
    $balance=$me->wallet->balance;
    $limit=min($remaining,$balance,$rules['maximum']);
    $minimum=max($rules['minimum'],intdiv($rules['fee_pkr']*$rules['coins_per_pkr']*100+$rules['coins_per_pkr']+99,100));
@endphp
<article id="withdraw">
<div class="row"><h3>Withdraw coins</h3><strong>{{ number_format($balance) }} available</strong></div>
<p>Minimum {{ number_format($minimum) }} coins · Daily limit {{ number_format($rules['daily']) }} · Fee PKR {{ $rules['fee_pkr'] }}</p>
@if(!config('zoro.payouts') || !$rules['redemption'] || $channels->isEmpty())
<p>Withdrawals are currently disabled.</p>
@elseif($rules['eligible'] && !in_array($membership->plan_id,$rules['eligible']))
<p>Your current plan is not eligible for withdrawals.</p>
@elseif($balance<$minimum)
<progress value="{{ $balance }}" max="{{ $minimum }}"></progress>
<p>Earn {{ number_format($minimum-$balance) }} more coins to unlock withdrawals.</p>
@elseif($remaining<$minimum)
<p>Your daily allowance resets at midnight Pakistan time.</p>
@elseif($limit<$minimum)
<p>Withdrawals are unavailable at the current rate.</p>
@else
<form method="post" action="/action/redeem" x-data="{coins:{{ (int)old('amount',$minimum) }},busy:false}" @submit="busy=true">@csrf
<div class="metrics">
<label>Coins (up to {{ number_format($limit) }})<input type="number" name="amount" required min="{{ $minimum }}" max="{{ $limit }}" value="{{ $minimum }}" x-model.number="coins"></label>
<label>Mobile wallet<select name="method" required><option value="">Select wallet</option>@foreach($channels as $id=>$name)<option value="{{ $id }}" @selected(old('method')==$id)>{{ $name }}</option>@endforeach</select></label>
<label>Wallet number<input name="account" type="tel" placeholder="03001234567" pattern="(0|[+]92)3[0-9]{9}" required maxlength="13" value="{{ old('account') }}"></label>
</div>
<div class="row"><h3 aria-live="polite">You receive PKR <span x-text="(Math.max(0,Math.floor(coins*100/{{ $rules['coins_per_pkr'] }})-{{ $rules['fee_pkr']*100 }})/100).toFixed(2)"></span></h3><button :disabled="busy">Request withdrawal</button></div>
<small>Check your number carefully. Coins are reserved until staff send your payment. Cancel before review to get your coins back.</small>
</form>
@endif
</article>
@if($requests->count())
<h3>Withdrawal history</h3>
@foreach($requests as $item)
<article>
<div class="row"><strong>#{{ $item->id }} · {{ $item->method }} · {{ $item->account }}</strong><strong>{{ $item->status }}</strong></div>
<p>{{ number_format($item->amount) }} coins → PKR {{ number_format($item->paisa/100,2) }} · {{ $item->created_at->timezone(config('zoro.zone'))->format('d M Y, h:i A') }} PKT</p>
@if($item->transfer_reference)<p>Transfer ID · {{ $item->transfer_reference }}</p>@endif
@if($item->decision)<p>{{ $item->decision }}</p>@endif
@if($item->status==='Pending')<x-submit path="/decision/redemptions/{{ $item->id }}" :fields="['status'=>'Cancelled']">Cancel withdrawal</x-submit>@endif
</article>
@endforeach
{{ $requests->links() }}
@endif