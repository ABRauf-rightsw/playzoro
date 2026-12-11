<?php

namespace App\Services;

use App\Models\Catalog;
use Illuminate\Support\Str;

class PublicSeo
{
    public static function url(string $path = ''): string
    {
        return rtrim(config('app.url'), '/').'/'.ltrim($path, '/');
    }

    public static function metadata(Catalog $brand, ?Catalog $page, ?array $guide): array
    {
        $site = $brand->settings;
        $home = request()->routeIs('home');
        $lang = $guide['lang'] ?? 'en-PK';
        $canonical = self::url($home ? '' : request()->path());
        $label = $page?->name ?? $guide['title'] ?? $site['seo'];
        if ($home && $label === 'Play Zoro | Games and virtual rewards') {
            $label = 'Online Games & Virtual Rewards in Pakistan';
        }
        $title = Str::contains($label, $brand->name, true) ? $label : $label.' | '.$brand->name;
        $description = $page ? Str::limit(Str::squish($page->settings['body']), 155) : ($guide['description'] ?? $site['description']);
        if ($home && str_starts_with($description, 'Start a mining session, jump into quick games')) {
            $description = 'Play online games in Pakistan, start timed mining sessions and collect virtual coins. Compare free and paid plans in PKR and check withdrawal rules.';
        }
        $image = $site['share'] ?: '/play-zoro-share.png';
        $image = Str::startsWith($image, 'https://') ? $image : self::url($image);
        $alternates = [];
        if (isset($guide['alternate'])) {
            $other = config('guides.'.$guide['alternate']);
            $alternates = [$lang => $canonical, ($other['lang'] ?? 'en-PK') => self::url('guides/'.$guide['alternate'])];
            $alternates['x-default'] = $alternates['en-PK'];
        }
        $root = self::url();
        $graph = [['@type' => 'WebPage', '@id' => $canonical.'#page', 'url' => $canonical, 'name' => $title, 'description' => $description, 'inLanguage' => $lang, 'isPartOf' => ['@id' => $root.'#website']]];
        $graph[] = ['@type' => 'WebSite', '@id' => $root.'#website', 'url' => $root, 'name' => $brand->name, 'inLanguage' => ['en-PK', 'ur-PK']];
        if (! $home) {
            $graph[0]['breadcrumb'] = ['@id' => $canonical.'#breadcrumb'];
            $graph[] = ['@type' => 'BreadcrumbList', '@id' => $canonical.'#breadcrumb', 'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => $brand->name, 'item' => $root],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $guide['heading'] ?? $label, 'item' => $canonical],
            ]];
        }
        $schema = ['@context' => 'https://schema.org', '@graph' => $graph];

        return compact('title', 'description', 'canonical', 'lang', 'image', 'alternates', 'schema');
    }
}
