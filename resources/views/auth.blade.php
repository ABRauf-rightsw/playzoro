@extends('layout')
@section('content')
@php($mode=request()->route()->getName())
@php($title=['challenge'=>'Confirm sign-in','login'=>'Welcome back','register'=>'Create your account','password.request'=>'Forgot password?','password.reset'=>'Choose a new password','verification.notice'=>'Verify your email'][$mode])
<main class="auth wrap"><article><div class="auth-emblem"><img src="{{ $site['logo'] }}" alt=""></div><div class="eyebrow">{{ $brand->name }} / Account</div><h1>{{ $title }}</h1>
@if($mode==='challenge')<form method="post" action="/login-code">@csrf<label>Six-digit code sent to your email<input name="code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required></label><button>Verify and sign in</button></form><a href="/login">Return to sign-in</a>
@elseif($mode==='verification.notice')<p>Open the verification link sent to {{ $me->email }} to unlock your portal.</p><form method="post" action="/verify-email">@csrf<button>Resend link</button></form><form action="/logout" method="post">@csrf<button class="ghost">Log out</button></form>
@else
<form method="post" action="{{ $mode==='password.reset'?'/reset-password':url()->current() }}">@csrf
@if($mode==='register')<label>Full name<input name="name" required value="{{ old('name') }}" autocomplete="name"></label><label>Pakistani mobile<input type="tel" placeholder="03XX XXXXXXX" name="phone" required value="{{ old('phone') }}"></label>@endif
@if($mode==='password.reset')<input type="hidden" name="token" value="{{ request()->route('token') }}">@endif
<label>Email<input type="email" required name="email" autocomplete="email" value="{{ old('email',request('email')) }}"></label>
@if($mode!=='password.request')<div class="password-box" x-data="{visible:false}"><label for="account-password">Password</label><input id="account-password" type="password" :type="visible?'text':'password'" required name="password" autocomplete="{{ $mode==='login'?'current-password':'new-password' }}"><button type="button" x-cloak @click="visible=!visible" :aria-pressed="visible" x-text="visible?'Hide':'Show'"></button></div>@endif
@if(in_array($mode,['register','password.reset']))<label>Confirm password<input name="password_confirmation" type="password" required></label><small>Use at least 10 characters.</small>@endif
@if($mode==='register')@if($list('settings')->firstWhere('slug','rules')?->settings['referrals']??false)<label>Referral code (optional)<input name="ref" value="{{ old('ref',is_string(request('ref'))?request('ref'):'') }}" maxlength="64" autocapitalize="characters"></label>@endif<label><input type="checkbox" name="terms" required> I accept the <a href="/policy/terms">Terms and Conditions</a></label>@endif
@if($mode==='login')<div class="row"><label><input type="checkbox" name="remember"> Remember me</label><a href="/forgot-password">Forgot password?</a></div>@endif
<button>{{ ['login'=>'Log in','register'=>'Create account','password.request'=>'Send reset link','password.reset'=>'Save password'][$mode] }} <i data-lucide="arrow-right"></i></button></form>
<p>@if($mode==='login')New to Play Zoro? <a href="/register">Register free</a>@else<a href="/login">Back to login</a>@endif</p>
@endif</article></main>@endsection