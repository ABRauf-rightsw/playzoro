<?php

namespace App\Providers;

use App\Models\Catalog;
use App\Models\Log;
use App\Models\PlanRequest;
use App\Models\User;
use App\Services\ReferralService;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('staff', fn ($u) => ! $u->suspended && count($u->role?->permissions ?? []));
        foreach (config('zoro.permissions') as $p) {
            Gate::define($p, fn ($u) => $u->allows($p));
        }
        Gate::define('review-plan-request', fn (User $user, PlanRequest $item) => $user->can('plans')
            && ($user->id != $item->user_id || in_array($user->role?->name, ['Administrator', 'Super Administrator'], true)));
        Event::listen(Verified::class, function ($event) {
            ReferralService::verified($event->user);
        });
        Event::listen(Login::class, function ($event) {
            Log::create(['user_id' => $event->user->id, 'kind' => 'login', 'action' => 'Signed in', 'ip' => request()->ip(), 'detail' => substr(request()->userAgent() ?? '', 0, 200)]);
        });
        View::composer(['layout', 'home', 'guide', 'portal', 'admin', 'auth', 'page', 'components.ad'], function ($view) {
            $attributes = request()->attributes;
            if (! $attributes->has('published_catalog')) {
                $attributes->set('published_catalog', Catalog::whereActive(true)->orderBy('position')->orderBy('id')->get()->groupBy('kind'));
            }
            $catalog = $attributes->get('published_catalog');
            $brand = $catalog['site']->first();
            $view->with(['brand' => $brand, 'site' => $brand->settings, 'list' => fn ($kind) => $catalog->get($kind, collect()), 'me' => auth()->user()]);
        });
    }
}
