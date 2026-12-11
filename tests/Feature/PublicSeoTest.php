<?php

namespace Tests\Feature;

use App\Models\Catalog;
use Tests\TestCase;

class PublicSeoTest extends TestCase
{
    public function test_sitemap_and_canonical_metadata_agree(): void
    {
        $origin = rtrim(config('app.url'), '/');
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.$origin.'/sitemap.xml', false);
        $map = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->getContent());
        $titles = $descriptions = [];
        foreach ($map->url as $entry) {
            $url = (string) $entry->loc;
            $this->assertStringStartsWith($origin.'/', $url);
            $html = $this->get(parse_url($url, PHP_URL_PATH).'?utm_source=test')->assertOk()
                ->assertSee('rel="canonical" href="'.$url.'"', false)->assertDontSee('noindex')->getContent();
            $this->assertSame(1, substr_count($html, '<h1'));
            preg_match('~<title>(.*?)</title>~s', $html, $title);
            preg_match('~<meta name="description" content="([^"]+)"~', $html, $description);
            $this->assertNotContains($title[1], $titles);
            $this->assertNotContains($description[1], $descriptions);
            $titles[] = $title[1];
            $descriptions[] = $description[1];
            preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $html, $json);
            $graph = json_decode($json[1], true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame($url, $graph['@graph'][0]['url']);
        }
        $this->assertCount(1 + Catalog::live('pages')->count() + count(config('guides')), $titles);
    }

    public function test_unpublished_unknown_and_private_paths_stay_out_of_search(): void
    {
        Catalog::item('refund')->update(['active' => false]);
        $this->get('/sitemap.xml')->assertDontSee('/policy/refund')->assertDontSee('/admin')->assertDontSee('/portal');
        $this->get('/policy/refund')->assertNotFound();
        $this->get('/guides/not-a-guide')->assertNotFound();
        foreach (['/admin', '/portal', '/login', '/register', '/file/receipt/1', '/reset-password/secret'] as $path) {
            $this->get($path)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        }
        $this->get('/reset-password/secret')->assertDontSee('rel="canonical"', false);
        $this->get(config('app.url').'/guides/online-earning-pakistan/?src=a')->assertStatus(301)->assertRedirect(config('app.url').'/guides/online-earning-pakistan?src=a');
    }

    public function test_published_content_and_wallet_conditions_are_dynamic(): void
    {
        $page = Catalog::create(['kind' => 'pages', 'slug' => 'fair-play', 'name' => 'Fair play', 'settings' => ['body' => 'Our fair play rules.'], 'active' => true, 'position' => 50]);
        $this->get('/policy/'.$page->slug)->assertSee('Fair play | Play Zoro')->assertSee('Our fair play rules.');
        $this->get('/sitemap.xml')->assertSee('/policy/fair-play');
        $this->get('/guides/online-earning-pakistan')->assertSee('hreflang="ur-PK"', false);
        $this->get('/guides/online-kamai-pakistan')->assertSee('lang="ur-PK"', false)->assertSee('hreflang="en-PK"', false);
        $this->get('/guides/coins-and-withdrawals')->assertSee('Cash redemption is disabled');
        config(['zoro.payouts' => true]);
        $rules = Catalog::item('rules');
        $rules->update(['settings' => array_replace($rules->settings, ['redemption' => true, 'fee_pkr' => 17])]);
        $this->get('/guides/coins-and-withdrawals')->assertSee('PKR 17')->assertDontSee('Cash redemption is disabled');
    }
}
