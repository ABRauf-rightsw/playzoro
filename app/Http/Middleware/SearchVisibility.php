<?php

namespace App\Http\Middleware;

use App\Services\PublicSeo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SearchVisibility
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('home', 'policy', 'guide')) {
            $path = explode('?', $request->getRequestUri(), 2)[0];
            if ($path !== '/' && str_ends_with($path, '/')) {
                $query = $request->getQueryString();

                return redirect()->to(PublicSeo::url(rtrim($request->path(), '/')).($query ? '?'.$query : ''), 301);
            }

            return $next($request);
        }
        $response = $next($request);
        if (! $request->routeIs('sitemap', 'robots')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }
}
