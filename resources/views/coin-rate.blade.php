@php
    $rate=(int)$rules['coins_per_pkr'];
    $cash=config('zoro.payouts') && $rules['redemption'];
    $example=rtrim(rtrim(number_format(100/$rate,6,'.',','),'0'),'.');
@endphp
<section class="coin-exchange">
    <div class="exchange-unit">
        <img src="/coin.svg" width="46" height="46" alt="">
        <div><small>Coin reference rate</small><h3>{{ number_format($rate) }} {{ $rate===1?'coin':'coins' }} = PKR 1</h3></div>
    </div>
    <div><small>100 coins</small><strong>≈ PKR {{ $example }}</strong></div>
    @if(in_array($tab??'',['overview','wallet']))
        <div><small>Your balance · {{ number_format($me->wallet->balance) }} coins</small><strong>≈ PKR {{ number_format(intdiv($me->wallet->balance*100,$rate)/100,2) }}</strong></div>
    @endif
    <small>{{ $cash?'Before fees and eligibility checks.':'Reference only · Cash withdrawals disabled' }}</small>
</section>
@if(($tab??'')==='coin-rate')
    <article x-data="{rate:{{ $rate }}}">
        <h3>Set the coin rate</h3>
        <form action="/admin/coin-rate" method="post">@csrf
            <label>Coins per 1 PKR<input name="coins_per_pkr" type="number" min="1" max="1000000" required x-model.number="rate"></label>
            <p x-show="rate>=1 && rate<=1000000">100 coins ≈ PKR <b x-text="(100/rate).toLocaleString('en-PK',{maximumFractionDigits:6})"></b></p>
            <p>Changing the rate updates estimates and future redemption requests. Existing coin balances stay the same. This does not enable cash withdrawals.</p>
            <button>Save coin rate</button>
        </form>
    </article>
@endif