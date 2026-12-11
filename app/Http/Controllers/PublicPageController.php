<?php

namespace App\Http\Controllers;

use App\Models\Catalog;
use App\Services\PublicSeo;

class PublicPageController extends Controller
{
    public function guide(string $slug)
    {
        $guide = config('guides')[$slug] ?? null;
        abort_unless($guide, 404);

        return view('guide', compact('guide', 'slug'));
    }

    public function sitemap()
    {
        $urls = [PublicSeo::url()];
        foreach (array_keys(config('guides')) as $slug) {
            $urls[] = PublicSeo::url('guides/'.$slug);
        }
        foreach (Catalog::live('pages')->pluck('slug') as $slug) {
            $urls[] = PublicSeo::url('policy/'.$slug);
        }

        return response()->view('sitemap', compact('urls'), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots()
    {
        return response()->view('robots', ['sitemap' => PublicSeo::url('sitemap.xml')], 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
