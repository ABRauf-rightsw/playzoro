<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Models\Catalog;
use App\Models\Log;
use App\Models\Referral;
use App\Models\Role;
use App\Models\User;
use App\Notifications\LoginCode;
use App\Services\MembershipService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController
{
    public function register(RegisterRequest $r)
    {
        $u = DB::transaction(function () use ($r) {
            $u = User::create($r->safe()->only('name', 'email', 'phone', 'password') + ['code' => Str::upper(Str::random(12)), 'accepted_at' => now()]);
            $u->role()->associate(Role::whereName('Registered User')->firstOrFail());
            $u->save();
            $u->wallet()->create();
            MembershipService::current($u);
            if ($r->ref && Catalog::rules()['referrals']) {
                $owner = User::whereCode($r->ref)->whereSuspended(false)->firstOrFail();
                abort_if($owner->is($u), 422);
                Referral::create(['user_id' => $owner->id, 'friend_id' => $u->id]);
            }

            return $u;
        });
        if (config('zoro.email_verification')) {
            event(new Registered($u));
        }
        Auth::login($u);
        $r->session()->regenerate();

        return redirect('/portal');
    }

    public function login(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        $key = 'login:'.hash('sha256', strtolower($data['email']).$r->ip());
        abort_if(RateLimiter::tooManyAttempts($key, 5), 429);
        $challenge = false;
        $loggedIn = Auth::attemptWhen($data + ['suspended' => false], function ($user) use (&$challenge) {
            $challenge = config('zoro.email_verification') && $user->two_factor;

            return ! $challenge;
        }, $r->boolean('remember'));
        if ($challenge) {
            $user = User::whereEmail($data['email'])->firstOrFail();
            RateLimiter::hit($key, 300);
            $r->session()->regenerate();
            $code = (string) random_int(100000, 999999);
            $r->session()->put('login_challenge', ['user' => $user->id, 'setup' => $this->needsAdminSetup($user), 'hash' => hash_hmac('sha256', $code, $user->password), 'expires' => now()->addMinutes(5)->timestamp, 'remember' => $r->boolean('remember'), 'key' => $key]);
            $user->notify(new LoginCode($code));

            return redirect('/login-code');
        }
        if (! $loggedIn) {
            RateLimiter::hit($key, 300);
            Log::create(['kind' => 'security', 'action' => 'Failed login', 'ip' => $r->ip(), 'user_id' => User::whereEmail($r->email)->value('id')]);

            return back()->withErrors(['email' => 'Check your credentials or account status.']);
        }
        RateLimiter::clear($key);
        $r->session()->forget('login_challenge');
        $r->session()->regenerate();
        if (! config('zoro.email_verification') && $r->user()->can('staff')) {
            $r->session()->forget('url.intended');

            return redirect('/admin');
        }

        return redirect()->intended($r->user()->can('staff') ? '/admin' : '/portal');
    }

    private function needsAdminSetup(User $user): bool
    {
        return ! $user->hasVerifiedEmail() && $user->can('staff')
            && Log::whereUserId($user->id)->whereKind('audit')->where('action', 'Production administrator created')->exists();
    }

    public function challenge(Request $r)
    {
        $data = $r->session()->get('login_challenge');
        abort_unless($data && $data['expires'] > now()->timestamp, 403);
        $u = User::whereSuspended(false)->findOrFail($data['user']);
        $r->validate(['code' => 'required|digits:6']);
        $key = 'otp:'.$u->id;
        abort_if(RateLimiter::tooManyAttempts($key, 5), 429);
        if (! hash_equals($data['hash'], hash_hmac('sha256', $r->code, $u->password))) {
            RateLimiter::hit($key, 300);

            return back()->withErrors(['code' => 'Code did not match.']);
        }
        $r->session()->forget('login_challenge');
        RateLimiter::clear($key);
        RateLimiter::clear($data['key']);
        if (($data['setup'] ?? false) && $this->needsAdminSetup($u)) {
            $r->session()->regenerate();

            return redirect()->route('password.reset', ['token' => Password::createToken($u), 'email' => $u->email])
                ->with('ok', 'Email confirmed. Set a new password before signing in.');
        }
        Auth::login($u, $data['remember']);
        $r->session()->regenerate();

        return redirect()->intended($r->user()->can('staff') ? '/admin' : '/portal');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/');
    }

    public function forgot(Request $r)
    {
        Password::sendResetLink($r->validate(['email' => 'required|email']));

        return back()->with('ok', 'If the account exists, check your email.');
    }

    public function reset(Request $r)
    {
        $status = Password::reset($r->validate(['email' => 'required|email', 'token' => 'required|string', 'password' => 'required|string|min:10|max:72|confirmed']), function ($u, $pass) {
            if ($u->two_factor && $this->needsAdminSetup($u)) {
                $u->email_verified_at = now();
            }
            $u->forceFill(['password' => $pass, 'remember_token' => Str::random(60)])->save();
            DB::table('sessions')->whereUserId($u->id)->delete();
            event(new PasswordReset($u));
        });

        return $status === Password::PASSWORD_RESET ? redirect('/login')->with('ok', __($status)) : back()->withErrors(['email' => __($status)]);
    }
}
