<section class="player-summary">
    <div class="credit-panel">
        <div class="credit-copy">
            <span>Available balance</span>
            <h2>{{ number_format($me->wallet->balance) }} <small>coins</small></h2>
            <a href="/portal/plans">{{ $plan['name'] }} · {{ $membership->ends_at?->tz(config('zoro.zone'))->format('d M Y') ?? 'Unlimited' }} <i data-lucide="chevron-right"></i></a>
        </div>
        <img src="/coin.svg" alt="">
        <div class="credit-actions"><a href="/portal/wallet" class="btn"><i data-lucide="wallet"></i>My wallet</a><a href="/portal/transactions">History <i data-lucide="arrow-up-right"></i></a></div>
    </div>
    <div class="summary-numbers">
        @foreach([['Today',$dailyTotal,'activity'],['Total credited',$earned,'coins'],['Game rewards',$totals['game']??0,'gamepad-2'],['Level',1+intdiv($earned,100),'award']] as [$name,$value,$icon])
            <div><i data-lucide="{{ $icon }}"></i><span>{{ $name }}</span><strong>{{ number_format($value) }}</strong></div>
        @endforeach
    </div>
</section>
<nav aria-label="Quick actions" class="quick-links">
    @foreach(['mining'=>['pickaxe','Mining'],'games'=>['gamepad-2','Games'],'daily'=>['gift','Rewards'],'plans'=>['gem','Plans']] as $key=>[$icon,$label])
        <a href="/portal/{{ $key }}"><i data-lucide="{{ $icon }}"></i>{{ $label }}<i data-lucide="arrow-up-right"></i></a>
    @endforeach
</nav>