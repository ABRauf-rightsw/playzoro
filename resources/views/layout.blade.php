<!doctype html>
@php
    $seo=request()->routeIs('home','guide','policy') ? \App\Services\PublicSeo::metadata($brand,$page??null,$guide??null) : null;
@endphp
<html lang="{{ $seo['lang']??'en-PK' }}"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
@include('seo')
@vite(['resources/css/app.css','resources/js/app.js'])
</head><body style="--mint:{{ $site['accent'] }}" x-data="{menu:false}" @keydown.escape.window="menu=false" class="{{ $site['motion']?'':'still' }} {{ request()->is('/')?'front-page':'' }}">
<header><div class="wrap flex items-center justify-between gap-4">
<a class="logo" href="/"><img src="{{ $site['logo'] }}" width="32" height="32" alt="">{{ $brand->name }}</a>
@if(!isset($nav))
@php
    $targets=$list('sections')->pluck('slug')->push('guides');
    if($list('games')->isEmpty()) $targets=$targets->reject(fn($id)=>$id==='games-section');
    if($list('plans')->isEmpty()) $targets=$targets->reject(fn($id)=>$id==='plans-section');
    if(!$list('announcements')->contains(fn($entry)=>$entry->current() && !$entry->settings['plan'])) $targets=$targets->reject(fn($id)=>$id==='news');
    $menuLinks=$list('menu')->filter(fn($entry)=>!str_starts_with($entry->settings['path'],'/#') || $targets->contains(substr($entry->settings['path'],2)));
@endphp
<nav class="hidden lg:flex gap-8">@foreach($menuLinks as $link)<a href="{{ $link->settings['path'] }}">{{ $link->name }}</a>@endforeach</nav>@endif
<div class="flex gap-3 items-center">
@auth
@if(request()->is('admin*'))
<a class="avatar" href="/admin" aria-label="Admin dashboard">{{ mb_strtoupper(mb_substr($me->name,0,1)) }}</a>
@else
@can('staff')<a class="quiet" href="/admin">Admin</a>@endcan
<a class="relative" href="/portal/notifications" aria-label="Notifications"><i data-lucide="bell"></i><small>{{ $me->unreadNotifications()->count() }}</small></a>
<a class="avatar" href="/portal" aria-label="Dashboard">@if($me->avatar)<img src="/storage/{{ $me->avatar }}" alt="">@else{{ mb_strtoupper(mb_substr($me->name,0,1)) }}@endif</a>
@endif
@else<a class="quiet" href="/login">{{ $site['login'] }}</a><a class="btn small" href="/register">{{ $site['signup'] }} <i data-lucide="arrow-up-right"></i></a>@endauth
<button class="lg:hidden ghost icon" @click="menu=!menu" :aria-expanded="menu" aria-label="Navigation"><i data-lucide="menu"></i></button></div>
</div></header>
<div class="menu-shade" x-show="menu" x-cloak @click="menu=false"></div>
@if(!isset($nav))<div x-show="menu" x-cloak class="drawer lg:hidden">@foreach($menuLinks as $link)<a @click="menu=false" href="{{ $link->settings['path'] }}">{{ $link->name }}</a>@endforeach @auth<form method="post" action="/logout">@csrf<button>Log out</button></form>@endauth</div>@endif
@if($site['maintenance'])<div class="notice">{{ $site['maintenance'] }}</div>@endif
@if(session('ok')||$errors->any())<div @if($errors->any() && request()->is('admin/ads')) style="background:#401f27;color:#ffccd2" @endif role="alert" class="notice">{{ session('ok') ?: $errors->first() }}</div>@endif
@if(isset($nav))
@php($admin=request()->is('admin*'))
<div class="shell wrap"><aside :class="{open:menu}" x-data="{find:''}">
@if($admin)<input type="search" class="nav-filter" x-model="find" placeholder="Find a section" aria-label="Find a section">@endif
<strong>{{ $admin?'Operations':'Player menu' }}</strong>
@foreach($nav as $key=>$label)<a @if($admin) x-show="$el.textContent.toLowerCase().includes(find.trim().toLowerCase())" @endif @if($key===$tab) aria-current="page" @endif class="{{ $key===$tab?'selected':'' }}" href="/{{ $admin?'admin':'portal' }}/{{ $key }}"><i data-lucide="{{ ['overview'=>'layout-dashboard','mining'=>'pickaxe','games'=>'gamepad-2','wallet'=>'wallet','plans'=>'gem','daily'=>'gift','support'=>'headphones','profile'=>'user','payments'=>'credit-card','leaders'=>'trophy','notifications'=>'bell','referrals'=>'users','transactions'=>'history'][$key]??'chevron-right' }}"></i>{{ $label }}</a>@endforeach
<form method="post" action="/logout">@csrf<button class="ghost">Log out</button></form>
@if(!$admin)<x-ad placement="sidebar" :plan="$plan"/>@endif</aside>
<main class="workspace {{ $admin?'staff-space':'player-space' }}"><div class="eyebrow">{{ $admin?'Control room':'Player hub' }} / {{ now(config('zoro.zone'))->format('D, d M') }}</div><h1>{{ $nav[$tab] }}</h1>@yield('content')</main></div>
@if(!$admin)<nav class="bottom lg:hidden">@foreach(['overview'=>'layout-dashboard','mining'=>'pickaxe','games'=>'gamepad-2','wallet'=>'wallet','profile'=>'user'] as $key=>$icon)<a href="/portal/{{ $key }}" class="{{ $tab===$key?'selected':'' }}"><i data-lucide="{{ $icon }}"></i>{{ ucfirst($key) }}</a>@endforeach</nav>@endif
@else
@yield('content')
<footer><div class="wrap row"><div><a class="logo" href="/"><img src="{{ $site['logo'] }}" width="32" height="32" alt="">{{ $brand->name }}</a><p>{{ $site['footer'] }}</p></div><div class="flex gap-4 flex-wrap"><a href="/#guides">Guides</a>@foreach($list('pages') as $p)<a href="/policy/{{ $p->slug }}">{{ $p->name }}</a>@endforeach</div></div></footer>
@endif
</body></html>