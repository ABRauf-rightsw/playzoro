@extends('layout')
@section('content')
@php
    $free = $list('plans')->firstWhere('slug','basic');
    $schedule = $free?->settings;
    $sections = $list('sections')->keyBy('slug');
    $publicNews = $list('announcements')->filter(fn($item) => $item->current() && !$item->settings['plan']);
    $faqValues = [
        '{free_plan}' => $free?->name ?? '',
        '{daily_windows}' => $schedule && $schedule['mining'] ? count($schedule['starts']) : 0,
        '{redemption_status}' => config('zoro.payouts') && $list('settings')->first()->settings['redemption']
            ? __('See your wallet for eligibility and limits.') : __('Cash redemption is currently disabled.'),
    ];
@endphp
<main class="landing">
    <div class="hero" @if($site['background']) style="background-image:url('{{ $site['background'] }}')" @endif>
        <div class="wrap stage">
            <div class="intro">
                <div class="pill"><b></b>{{ $site['eyebrow'] }}</div>
                @php($lines = explode('. ', $site['headline'], 3))
                <h1>@if(count($lines) === 3){{ $lines[0] }}. {{ $lines[1] }}.<br><em>{{ $lines[2] }}</em>@else{{ $site['headline'] }}@endif</h1>
                <p>{{ $site['description']==='Start a mining session, jump into quick games and collect virtual coins. Your next reward is just a play away.'?'Play online games in Pakistan, start timed mining sessions and collect virtual coins.':$site['description'] }}</p>
                <a class="reward-info" href="/guides/coins-and-withdrawals">Pakistan · Coin withdrawal rules ↗</a>
                <div class="flex flex-wrap gap-3 hero-actions">
                    <a class="btn" href="{{ auth()->check()?'/portal':'/register' }}">{{ auth()->check()?__('My dashboard'):$site['primary'] }}<i data-lucide="arrow-right"></i></a>
                    @if($sections->has('how'))<a class="btn ghost" href="#how"><i data-lucide="circle-play"></i>{{ $site['secondary'] }}</a>@endif
                </div>
                <div class="hint"><i data-lucide="shield-check"></i>{{ $site['join_note'] }}<span></span>{{ $site['payment_note'] }}</div>
            </div>
            <x-core/>
        </div>
    </div>
    @if($schedule && $schedule['mining'] && $sections->has('plans-section'))
        <div class="wrap timetable" data-schedule="{{ json_encode($schedule['starts']) }}" data-window="{{ $schedule['window'] }}" data-now="{{ now()->timestamp }}" data-zone="{{ config('zoro.zone') }}">
            <div class="time-heading"><div class="glyph"><i data-lucide="pickaxe"></i></div>
                <div><small>{{ $free->name }} · {{ __('Pakistan time') }}</small><h2>{{ __('Mining schedule') }}</h2></div>
            </div>
            <div class="times">
                @foreach($schedule['starts'] as $time)
                    <div data-slot="{{ $time }}"><span></span><time>{{ date('g:i A',strtotime($time)) }}</time></div>
                @endforeach
            </div>
            <a class="time-action" href="{{ auth()->check()?'/portal/mining':'#plans-section' }}">
                <div><small data-next>{{ __('Daily sessions') }}</small><strong data-countdown>{{ count($schedule['starts']) }}</strong></div>
                <i data-lucide="arrow-up-right"></i>
            </a>
        </div>
    @endif
    <div class="wrap">@include('coin-rate',['rules'=>$list('settings')->first()->settings])</div>
    <x-ad placement="public"/>
    @foreach($sections as $section)
        @continue($section->slug==='news' && $publicNews->isEmpty())
        @continue($section->slug==='games-section' && $list('games')->isEmpty())
        @continue($section->slug==='plans-section' && $list('plans')->isEmpty())
        <section id="{{ $section->slug }}" class="wrap section">
            <div class="section-heading">
                <h2>{{ $section->name }}</h2>
                <p>{{ $section->settings['body'] }}</p>
            </div>
            @switch($section->slug)
            @case('how')
                <div class="steps">
                    @foreach($list('features') as $feature)
                        <article class="step">
                            <div class="row"><i data-lucide="{{ $feature->settings['icon'] }}"></i><small>{{ sprintf('%02d',$loop->iteration) }}</small></div>
                            <h3>{{ $feature->name }}</h3><p>{{ $feature->settings['body'] }}</p>
                        </article>
                    @endforeach
                </div>
                <div class="demo row" x-data="{left:0,done:false,duration:{{ (int)$site['demo_seconds'] }},run(){if(this.left)return;this.left=this.duration;const timer=setInterval(()=>{if(--this.left===0){clearInterval(timer);this.done=true}},1000)}}">
                    <div><strong>{{ $site['demo_title'] }}</strong><small>{{ $site['demo_seconds'] }}s · {{ $site['demo_note'] }}</small></div>
                    <progress x-show="left" x-cloak :value="duration-left" :max="duration"></progress>
                    <button class="ghost" :disabled="left>0" @click="run()"><i data-lucide="circle-play"></i><span x-show="!left&&!done">{{ $site['demo_button'] }}</span><span x-show="left" x-cloak x-text="left+'s'"></span><span x-show="done&&!left" x-cloak>{{ $site['demo_replay'] }}</span></button>
                </div>
                @break
            @case('games-section') @include('games') @break
            @case('plans-section') @include('plans') @break
            @case('stats')
                <div class="numbers">@foreach($stats as $k=>$v)<div><strong>{{ number_format($v) }}</strong><span>{{ __($k) }}</span></div>@endforeach</div>
                @break
            @case('faq')
                <div>@foreach($list('faqs') as $faq)<details><summary>{{ $faq->name }}</summary><p>{{ strtr($faq->settings['body'],$faqValues) }}</p></details>@endforeach</div>
                @break
            @case('contact')
                <div class="row">@if(str_ends_with($site['contact'],'@example.com'))<a href="/portal/support">{{ $site['support_label'] }} ↗</a>@else<a href="mailto:{{ $site['contact'] }}">{{ $site['contact'] }}</a>@endif
                <a class="btn" href="{{ auth()->check()?'/portal':'/register' }}">{{ auth()->check()?__('My dashboard'):$site['primary'] }} <i data-lucide="arrow-right"></i></a></div>
                @break
            @case('news') @include('news') @break
            @endswitch
        </section>
    @endforeach
    <section class="wrap section" id="guides">
        <div class="section-heading"><h2>Games, rewards and online earning in Pakistan</h2>
        <p>Play Zoro coins are virtual points. {{ $faqValues['{redemption_status}'] }} Compare game rewards with paid work before spending money.</p></div>
        <div class="guide-grid">
            @foreach(config('guides') as $slug=>$guideCard)
                <a href="/guides/{{ $slug }}" lang="{{ $guideCard['lang']??'en-PK' }}" dir="{{ isset($guideCard['lang'])?'rtl':'ltr' }}"><h3>{{ $guideCard['title'] }}</h3><p>{{ $guideCard['description'] }}</p></a>
            @endforeach
        </div>
    </section>
</main>
@endsection