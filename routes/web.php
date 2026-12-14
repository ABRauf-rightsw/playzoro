<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PublicPageController;
use App\Http\Middleware\Active;
use App\Http\Middleware\EmailVerification;
use App\Models\AdEvent;
use App\Models\Catalog;
use App\Models\GameSession;
use App\Models\MiningSession;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\PlanRequestService;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('home', ['stats' => ['Players' => User::count(), 'Sessions completed' => MiningSession::whereNotNull('completed_at')->count(), 'Games played' => GameSession::whereStatus('finished')->count()]]))->name('home');
Route::get('/policy/{slug}', fn ($slug) => view('page', ['page' => Catalog::live('pages')->whereSlug($slug)->firstOrFail()]))->name('policy');
Route::get('/guides/{slug}', [PublicPageController::class, 'guide'])->name('guide');
Route::get('/sitemap.xml', [PublicPageController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [PublicPageController::class, 'robots'])->name('robots');
Route::post('/ad/{ad}/{event}', function (Request $r, Catalog $ad, string $event) {
    abort_unless($ad->kind === 'ads' && $ad->active && $ad->current() && in_array($event, ['click', 'impression']), 404);
    $visitor = hash('sha256', $r->session()->getId().now()->format('Y-m-d-H'));
    AdEvent::firstOrCreate(compact('visitor', 'event') + ['ad_id' => $ad->id]);

    return response()->noContent();
})->middleware('throttle:30,1');
Route::middleware([EmailVerification::class.':screen', 'guest'])->group(function () {
    Route::post('/login-code', [AuthController::class, 'challenge'])->middleware('throttle:6,1');
    foreach (['login-code' => 'challenge', 'login' => 'login', 'register' => 'register', 'forgot-password' => 'password.request', 'reset-password/{token}' => 'password.reset'] as $path => $name) {
        Route::view($path, 'auth')->name($name);
    }
    foreach (['login' => 'login', 'register' => 'register', 'forgot-password' => 'forgot', 'reset-password' => 'reset'] as $path => $method) {
        Route::post($path, [AuthController::class, $method])->middleware('throttle:10,1');
    }
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth');
Route::middleware(['auth', Active::class, EmailVerification::class.':screen'])->group(function () {
    Route::view('/verify-email', 'auth')->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', function (EmailVerificationRequest $r) {
        $r->fulfill();

        return redirect('/portal');
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/verify-email', function (Request $r) {
        $r->user()->sendEmailVerificationNotification();

        return back()->with('ok', 'Verification sent.');
    })->middleware('throttle:3,1')->name('verification.send');
    Route::middleware([EmailVerification::class, 'throttle:100,1'])->group(function () {
        Route::get('/portal/{tab?}', [PortalController::class, 'show'])->name('dashboard');
        Route::post('/action/{action}', [PortalController::class, 'act'])->middleware('throttle:30,1');
        Route::post('/play/{id}', [PortalController::class, 'play'])->middleware('throttle:20,1,arcade-');
        Route::post('/ticket/{ticket?}', [PortalController::class, 'ticket']);
        Route::get('/file/{kind}/{id}', [PortalController::class, 'file']);
        Route::post('/plan-requests/{id}/decision', function (Request $request, int $id) {
            PlanRequestService::decide($request, $id);

            return back()->with('ok', 'Plan request updated.');
        })->whereNumber('id');
        Route::post('/decision/{kind}/{id}', function (Request $request, $kind, $id) {
            PaymentService::decide($request, $kind, $id);

            return back()->with('ok', 'Request updated.');
        })->whereIn('kind', ['payments', 'redemptions']);
        Route::get('/admin/{tab?}', [AdminController::class, 'show'])->middleware('can:staff');
        Route::post('/admin/{tab}', [AdminController::class, 'change'])->middleware('can:staff');
    });
});
