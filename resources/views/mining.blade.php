@php
    $slots = collect($windows);
    $available = $slots->where('status', 'Available');
    $zone = config('zoro.zone');
    $now = now($zone);
    $next = $slots->pluck('start')->filter(fn($t) => $t->gt($now))->min() ?? $now->copy()->addDay()->setTimeFromTimeString($plan['starts'][0]);
    $done = $slots->where('status', 'Completed')->count();
    $changes = $slots->pluck('end')->merge([$next, $now->copy()->addDay()->startOfDay()]);
    foreach ($slots as $slot) {
        if ($slot['record']) $changes->push($slot['record']->due_at->copy()->addMinutes($plan['cooldown']));
    }
    $refresh = $changes->filter(fn($t) => $t->gt($now))->min();
@endphp
@if($tab==='overview')
<section class="pz-mine pz-card" data-mining data-now="{{ $now->timestamp }}" data-refresh="{{ $refresh->timestamp }}">
    <div class="pz-heading"><h3><i data-lucide="pickaxe"></i> Mining</h3><a href="/portal/mining">Schedule <i data-lucide="chevron-right"></i></a></div>
    @foreach($running as $run)
        @php($left=max(0,$run->due_at->timestamp-$now->timestamp))
        @php($duration=max(1,$run->due_at->timestamp-$run->created_at->timestamp))
        <small>Mining in progress · +{{ $run->reward }} coins</small>
        <strong role="timer" data-due="{{ $run->due_at->timestamp }}" data-duration="{{ $duration }}">{{ sprintf('%02d:%02d',intdiv($left,60),$left%60) }}</strong>
        <progress aria-label="Session progress" value="{{ max(0,$duration-$left) }}" max="{{ $duration }}"></progress>
    @endforeach
    @if($available->isNotEmpty())
        <strong>Ready to mine</strong>
        <small>{{ $plan['minutes'] }} min · +{{ $available->first()['reward'] }} coins</small>
        <x-submit path="/action/mine" :fields="['time'=>$available->keys()->first()]"><i data-lucide="circle-play"></i>Start mining</x-submit>
    @elseif($running->isEmpty())
        @if($plan['mining'])
        <small>{{ $done===count($windows)?'All sessions complete · ':'' }}Next session {{ $next->isSameDay($now)?'today':'tomorrow' }}</small>
        <strong>{{ $next->format('h:i A') }} <small>PKT</small></strong>
        <a href="/portal/mining" class="btn ghost">View mining windows <i data-lucide="arrow-right"></i></a>
        @else
        <strong>Mining disabled</strong><a href="/portal/plans">View plans</a>
        @endif
    @endif
    <div class="pz-slots" aria-label="{{ $done }} of {{ count($windows) }} complete">
        @foreach($windows as $key=>$w)<a href="/portal/mining" title="{{ $key }} PKT · {{ $w['status'] }}" aria-label="{{ $key }} PKT · {{ $w['status'] }}" data-state="{{ $w['status'] }}"></a>@endforeach
        <small>{{ $done }}/{{ count($windows) }} today</small>
    </div>
</section>
@else
<section class="mining-console {{ $tab==='overview'?'compact':'' }}" data-mining data-now="{{ $now->timestamp }}" data-refresh="{{ $refresh->timestamp }}">
    @if($tab==='mining')
        <div class="mine {{ $running->isNotEmpty()?'energized':'' }}"><x-core/></div>
    @endif
    <div class="mine-controls">
        <div class="mine-kicker"><i data-lucide="pickaxe"></i>{{ $plan['name'] }} · Mining session</div>
        @foreach($running as $run)
            @php($left=max(0,$run->due_at->timestamp-$now->timestamp))
            @php($duration=max(1,$run->due_at->timestamp-$run->created_at->timestamp))
            <div class="mine-run">
                <div class="mine-label"><b>Mining in progress</b><span>+{{ $run->reward }} coins</span></div>
                <div class="mine-time" role="timer" data-due="{{ $run->due_at->timestamp }}" data-duration="{{ $duration }}">{{ sprintf('%02d:%02d',intdiv($left,60),$left%60) }}</div>
                <progress aria-label="Session progress" value="{{ max(0,$duration-$left) }}" max="{{ $duration }}"></progress>
                <div class="mine-label"><small>Started {{ $run->created_at->tz($zone)->format('H:i:s') }}</small><small>Ends {{ $run->due_at->tz($zone)->format('H:i:s') }} PKT</small></div>
            </div>
        @endforeach
        @if($available->isNotEmpty())
            <h2>{{ $running->isEmpty()?'Ready to mine':'Another session available' }}</h2>
            <p>{{ $plan['minutes'] }} min · {{ $available->first()['reward'] }} coins · {{ $available->keys()->first() }} slot</p>
            <x-submit path="/action/mine" :fields="['time'=>$available->keys()->first()]"><i data-lucide="circle-play"></i>Start mining</x-submit>
        @elseif($running->isEmpty())
            <h2>{{ !$plan['mining']?'Mining disabled':($done===count($windows)?'All sessions complete':($done?'Session complete':'Not started')) }}</h2>
            @if($plan['mining'])
                <p>{{ $plan['minutes'] }} min per session · Next window {{ $next->isSameDay($now)?'today':'tomorrow' }} at {{ $next->format('H:i') }} PKT</p>
            @endif
            <button type="button" disabled><i data-lucide="circle-play"></i>Start mining</button>
        @endif
    </div>
</section>
@if($tab==='mining')<x-ad placement="mining" :plan="$plan"/>@endif
<div class="pz-card pz-schedule">
<div class="row"><h3>Mining windows</h3><small>Pakistan time · {{ $plan['minutes'] }} min per session</small></div>
<progress value="{{ $done }}" max="{{ count($windows) }}" aria-label="Sessions completed today"></progress>
<p>{{ $done }} of {{ count($windows) }} complete · {{ $available->count() }} available</p>
@foreach($windows as $key=>$w)
    <div class="row line"><b>{{ $key }} – {{ $w['end']->format('H:i') }}</b><span>{{ $w['status'] }} · {{ $w['record']?->reward??max(0,$w['reward']) }} coins</span>
        @if($w['status']==='Available' && $key!==$available->keys()->first())
            <x-submit path="/action/mine" :fields="['time'=>$key]">Start mining</x-submit>
        @endif
    </div>
@endforeach
</div>
@endif