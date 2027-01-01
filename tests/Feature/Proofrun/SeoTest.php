<?php

namespace Tests\Feature\Proofrun;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.ssr.enabled' => false, 'app.url' => 'https://proofrun.test', 'app.name' => 'Proofrun']);
    }

    public function test_the_landing_page_carries_its_search_tags_in_the_html(): void
    {
        $response = $this->get('/')->assertOk();

        $response->assertHeaderMissing('X-Robots-Tag');
        $response->assertSee('<title data-inertia>Proofrun - AI browser testing after every deploy</title>', false);
        $response->assertSee('<meta name="description" content="Proofrun is automated QA for merged pull requests.', false);
        $response->assertSee('<meta name="robots" content="index, follow, max-image-preview:large">', false);
        $response->assertSee('<link rel="canonical" href="https://proofrun.test/">', false);
        $response->assertSee('<meta property="og:url" content="https://proofrun.test/">', false);
        $response->assertSee('<meta property="og:image" content="https://proofrun.test/images/social-card.png">', false);
        $response->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
        $response->assertSee('<link rel="manifest" href="/site.webmanifest">', false);
    }

    public function test_the_canonical_address_comes_from_the_app_url_and_drops_the_query(): void
    {
        $this->get('http://other.test/?ref=somewhere')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="https://proofrun.test/">', false);
    }

    public function test_the_landing_page_describes_the_software_as_structured_data(): void
    {
        preg_match('#<script type="application/ld\+json">(.+?)</script>#s', $this->get('/')->getContent(), $matches);

        $graph = collect(json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR)['@graph'])->keyBy('@type');

        $this->assertSame(['Organization', 'WebSite', 'SoftwareApplication', 'FAQPage'], $graph->keys()->all());
        $this->assertSame('https://proofrun.test/', $graph['WebSite']['url']);
        $this->assertSame('DeveloperApplication', $graph['SoftwareApplication']['applicationCategory']);
        $this->assertSame('0', $graph['SoftwareApplication']['offers']['price']);
        $this->assertArrayNotHasKey('aggregateRating', $graph['SoftwareApplication']);
        $this->assertArrayNotHasKey('review', $graph['SoftwareApplication']);
        $this->assertSame(array_column(config('seo.faq'), 'question'), array_column($graph['FAQPage']['mainEntity'], 'name'));
    }

    public function test_the_how_it_works_page_is_open_to_search(): void
    {
        $this->get('/how-it-works')
            ->assertOk()
            ->assertHeaderMissing('X-Robots-Tag')
            ->assertSee('<link rel="canonical" href="https://proofrun.test/how-it-works">', false)
            ->assertDontSee('"FAQPage"', false);
    }

    public function test_sign_in_pages_are_kept_out_of_search(): void
    {
        foreach (['/login' => 'Proofrun - Log in', '/register' => 'Proofrun - Register', '/forgot-password' => 'Proofrun'] as $path => $title) {
            $this->get($path)
                ->assertOk()
                ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
                ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
                ->assertSee("<title data-inertia>{$title}</title>", false)
                ->assertDontSee('application/ld+json', false);
        }
    }

    public function test_logged_in_pages_are_kept_out_of_search(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['/dashboard', '/settings/profile'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
                ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        }
    }

    public function test_redirects_to_sign_in_are_kept_out_of_search(): void
    {
        $this->get('/dashboard')->assertRedirect('/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_robots_txt_allows_crawling_and_names_the_sitemap(): void
    {
        $response = $this->get('/robots.txt')->assertOk();

        $this->assertStringStartsWith('text/plain', $response->headers->get('Content-Type'));
        $this->assertFalse($response->headers->has('X-Robots-Tag'));
        $this->assertEmpty($response->headers->getCookies());
        $response->assertSee("User-agent: *\nAllow: /\nDisallow: /api/", false);
        $response->assertSee('Sitemap: https://proofrun.test/sitemap.xml', false);
        $this->assertFileDoesNotExist(public_path('robots.txt'));
    }

    public function test_the_sitemap_lists_only_public_pages(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk();

        $this->assertStringStartsWith('application/xml', $response->headers->get('Content-Type'));

        $xml = simplexml_load_string($response->getContent());

        $this->assertSame(['https://proofrun.test/', 'https://proofrun.test/how-it-works'], array_map(fn ($url) => (string) $url->loc, iterator_to_array($xml->url, false)));
    }

    public function test_the_social_image_and_manifest_icons_exist(): void
    {
        [$width, $height] = getimagesize(public_path(config('seo.image.path')));

        $this->assertSame([config('seo.image.width'), config('seo.image.height')], [$width, $height]);

        $manifest = json_decode(file_get_contents(public_path('site.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path($icon['src']));
        }
    }

    public function test_no_starter_kit_names_are_left_in_the_rendered_page(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertStringNotContainsStringIgnoringCase('blueprint', $html);
        $this->assertStringNotContainsStringIgnoringCase('laravel', preg_replace('#<script.*?</script>#s', '', $html));
    }
}
