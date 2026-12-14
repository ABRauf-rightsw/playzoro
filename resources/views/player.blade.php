<!doctype html>
@php
    $seo=null;
    $icons=['overview'=>'layout-dashboard','mining'=>'pickaxe','games'=>'gamepad-2','wallet'=>'wallet','plans'=>'gem','daily'=>'gift','support'=>'headphones','profile'=>'user','payments'=>'credit-card','leaders'=>'trophy','notifications'=>'bell','referrals'=>'users','transactions'=>'history'];
    $groups=['Play'=>['overview','mining','games','daily','leaders'],'Wallet'=>['wallet','transactions','payments','plans'],'Account'=>['referrals','notifications','profile','support']];

    $date=now(config('zoro.zone'));
@endphp
<html lang="en-PK">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
@include('seo')
@vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="pz {{ $site['motion']?'':'still' }} pz-{{ $tab }}" style="--mint:{{ $site['accent'] }}"
    x-data="{menu:false, slim:false, mobile:matchMedia('(max-width: 980px)').matches,
    close(){this.menu=false; this.$nextTick(()=>this.$refs.open.focus())}}"
    x-init="() => { try{slim=localStorage.getItem('pz-nav')==='compact'}catch{} }"
    @resize.window="mobile=matchMedia('(max-width: 980px)').matches;if(!mobile)menu=false"
    @keydown.escape.window="if(menu)close()" :class="{'pz-slim':slim&&!mobile,'pz-open':menu}">
<a class="pz-skip" href="#content">Skip to content</a>
<div class="pz-shade" @click="close()" aria-hidden="true"></div>
<div class="pz-rail" id="player-navigation" :inert="mobile&&!menu" :role="mobile?'dialog':null" :aria-modal="mobile&&menu" aria-label="Player menu">
    <div class="pz-brand">
        <a class="logo" href="/" aria-label="{{ $brand->name }}"><img src="{{ $site['logo'] }}" alt=""><span>{{ $brand->name }}</span></a>
        <button class="pz-tool pz-mobile" type="button" @click="close()" x-ref="close" aria-label="Close menu"><i data-lucide="x"></i></button>
    </div>
    <nav aria-label="Player sections">
    @foreach($groups as $group=>$keys)
        <div class="pz-group">{{ $group }}</div>
        @foreach($keys as $key)
        <a href="/portal/{{ $key }}" title="{{ $nav[$key] }}" aria-label="{{ $nav[$key] }}" @if($key===$tab) aria-current="page" @endif>
            <i data-lucide="{{ $icons[$key] }}"></i><span>{{ $nav[$key] }}</span>
            @if($key==='notifications' && $unread)<em>{{ $unread }}</em>@endif
        </a>
        @endforeach
    @endforeach
    </nav>
    <div class="pz-rail-extra"><x-ad placement="sidebar" :plan="$plan"/></div>
    <form method="post" action="/logout">@csrf<button title="Log out" aria-label="Log out"><i data-lucide="log-out"></i><span>Log out</span></button></form>
</div>
<div class="pz-stage" :inert="mobile&&menu">
    <header class="pz-top">
        <button class="pz-tool pz-desktop" aria-label="Toggle sidebar" aria-controls="player-navigation" :aria-expanded="!slim" @click="() => { slim=!slim;try{localStorage.setItem('pz-nav',slim?'compact':'full')}catch{} }"><i data-lucide="panel-left"></i></button>
        <button class="pz-tool pz-mobile" x-ref="open" aria-label="Open menu" aria-controls="player-navigation" :aria-expanded="menu" @click="menu=true;$nextTick(()=>$refs.close.focus())"><i data-lucide="menu"></i></button>
        <span class="pz-crumb">{{ $nav[$tab] }}</span>
        <div class="pz-end"></div>
        @can('staff')<a href="/admin">Admin</a>@endcan
        <a class="pz-plan" href="/portal/plans" title="{{ $membership->ends_at?->tz(config('zoro.zone'))->format('d M Y') ?? 'Unlimited' }}"><i data-lucide="gem"></i>{{ $plan['name'] }} plan</a>
        <a class="pz-tool" href="/portal/notifications" aria-label="Notifications ({{ $unread }} unread)"><i data-lucide="bell"></i>@if($unread)<b></b>@endif</a>
        <a class="pz-person" href="/portal/profile" aria-label="Profile settings">
            <span class="avatar">@if($me->avatar)<img src="/storage/{{ $me->avatar }}" alt="">@else{{ mb_strtoupper(mb_substr($me->name,0,1)) }}@endif</span>
            <span>{{ $me->name }}</span>
        </a>
    </header>
    <main class="workspace player-space" id="content">
        @if($site['maintenance'])<div class="notice">{{ $site['maintenance'] }}</div>@endif
        @if(session('ok')||$errors->any())<div role="alert" class="notice">{{ session('ok') ?: $errors->first() }}</div>@endif
        <div class="pz-title">
            <h1>@if($tab==='overview')Welcome back, {{ str($me->name)->before(' ') }}<span>.</span>@else{{ $nav[$tab] }}@endif</h1>
            <time><i data-lucide="calendar-days"></i>{{ $date->format('D, d M Y') }}</time>
        </div>
        @yield('content')
    </main>
    <nav class="pz-dock" aria-label="Quick access">
        @foreach(['overview'=>'Home','mining'=>'Mining','games'=>'Games','wallet'=>'Wallet','daily'=>'Rewards'] as $key=>$label)
        <a href="/portal/{{ $key }}" @if($tab===$key) aria-current="page" @endif><i data-lucide="{{ $icons[$key] }}"></i>{{ $label }}</a>
        @endforeach
    </nav>
</div>
</body></html>