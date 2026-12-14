<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Http\Request;

class EmailVerification
{
    public function handle(Request $request, Closure $next, ?string $mode = null)
    {
        if ($mode === 'screen') {
            if (! config('zoro.email_verification') && $request->is('login-code', 'verify-email', 'verify-email/*')) {
                $request->session()->forget('login_challenge');

                return redirect($request->user() ? ($request->user()->can('staff') ? '/admin' : '/portal') : '/login');
            }

            return $next($request);
        }

        return config('zoro.email_verification')
            ? app(EnsureEmailIsVerified::class)->handle($request, $next)
            : $next($request);
    }
}
