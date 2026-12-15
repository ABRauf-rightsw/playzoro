@php
    $rate=(int)$rules['coins_per_pkr'];
    $cash=config('zoro.payouts') && $rules['redemption'];
    $picks=$list('games')->filter(fn($g)=>!$g->settings['maintenance'] && (!$g->settings['plans'] || in_array($plan['id'],$g->settings['plans'])))->sortBy(fn($g)=>[$g->settings['featured']?0:1,in_array($g->slug,['prism','orbit'])?0:1,$g->position])->take(3);
@endphp
<div class="pz-pair">
    <section class="pz-balance pz-card">
        <div class="pz-caption">Available balance</div>
        <h2><img src="/coin.svg" alt="">{{ number_format($me->wallet->balance) }} <small>coins</small></h2>
        <div class="pz-rate" x-data="{show:false}">≈ PKR {{ number_format(intdiv($me->wallet->balance*100,$rate)/100,2) }} <span>·</span> {{ number_format($rate) }} {{ $rate===1?'coin':'coins' }} = PKR 1
            <button type="button" aria-label="Coin conversion details" class="pz-info" @click="show=!show" :aria-expanded="show"><i data-lucide="circle-help"></i></button>
            <div x-show="show" x-cloak>100 coins ≈ PKR {{ rtrim(rtrim(number_format(100/$rate,6,'.',','),'0'),'.') }}{{ $cash?' before fees and eligibility checks.':'' }}</div>
        </div>
        @if(!$cash)<small>Reference only · Cash withdrawals disabled</small>@endif
        <div class="pz-actions">
            <a class="btn" href="/portal/wallet"><i data-lucide="wallet"></i>My wallet</a>
            @if($cash && $me->wallet->balance >= $rules['minimum'])
            <a href="/portal/wallet#withdraw">Withdraw coins <i data-lucide="arrow-up-right"></i></a>
            @else
            <a href="/portal/transactions">History <i data-lucide="arrow-up-right"></i></a>
            @endif
        </div>
    </section>
    @include('mining')
</div>
<div class="pz-stats pz-card">
    @foreach([['Today',$dailyTotal,'activity','daily'],['Total credited',$earned,'coins','transactions'],['Game rewards',$totals['game']??0,'gamepad-2','games'],['Level',1+intdiv($earned,100),'award','leaders']] as [$name,$value,$icon,$link])
    <a href="/portal/{{ $link }}"><i data-lucide="{{ $icon }}"></i><div>{{ $name }}<strong>{{ number_format($value) }}</strong></div></a>
    @endforeach
</div>
<div class="pz-pair pz-lower">
    <div>
        @if($picks->isNotEmpty())
        <div class="pz-heading"><h3>Games arena</h3><a href="/portal/games">All games <i data-lucide="arrow-right"></i></a></div>
        <div class="pz-games-list">
            @foreach($picks as $g)
            <a href="/portal/games?game={{ $g->slug }}">
                @if($g->settings['thumbnail'])
                <img src="{{ $g->settings['thumbnail'] }}" alt="">
                @else
                <canvas width="920" height="460" data-art="{{ $g->slug }}" aria-hidden="true"></canvas>
                @endif
                <b>{{ $g->name }}</b><small>{{ $g->settings['seconds'] }}s · Up to {{ $g->settings['max'] }} coins</small>
            </a>
            @endforeach
        </div>
        @endif
        @if($rules['referrals'])
        <a class="pz-reward pz-card" href="/portal/referrals"><i data-lucide="users"></i><b>Invite friends</b><span>{{ number_format($rules['referral_coins']) }} coins per referral</span><i data-lucide="arrow-right"></i></a>
        @endif
        <a class="pz-reward pz-card" href="/portal/daily"><i data-lucide="gift"></i><b>Daily rewards</b><span>View challenges</span><i data-lucide="arrow-right"></i></a>
    </div>
    <div class="pz-card pz-recent">@include('player-ledger')</div>
</div>