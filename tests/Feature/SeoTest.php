<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Enums\RouteType;
use App\Models\Article;
use App\Models\Country;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    private function description(string $url): string
    {
        preg_match('/<meta name="description" content="([^"]*)"/', $this->get($url)->assertOk()->getContent(), $m);

        return html_entity_decode($m[1] ?? '');
    }

    private function article(array $title, array $extra = []): Article
    {
        return Article::create(array_merge([
            'type' => ArticleType::Preparation, 'title' => $title, 'excerpt' => ['nl' => 'Een korte samenvatting.'],
            'body' => ['nl' => '<p>Tekst.</p>'], 'status' => ArticleStatus::Published, 'published_at' => now()->subDay(),
        ], $extra));
    }

    public function test_every_page_has_its_own_description_in_both_languages(): void
    {
        foreach (['en', 'nl'] as $locale) {
            $descriptions = collect(['home', 'journey', 'stories', 'equipment', 'gallery', 'about', 'privacy'])
                ->map(fn ($page) => $this->description(lroute($page, [], $locale)));

            $this->assertCount(7, $descriptions->unique(), "{$locale}: descriptions are not unique");
            $descriptions->each(fn ($d) => $this->assertLessThanOrEqual(160, mb_strlen($d)));
        }
        $this->assertStringContainsString('Lisse', $this->description('/'));
    }

    public function test_country_pages_describe_themselves_and_empty_ones_stay_out_of_search(): void
    {
        $empty = Country::create(['iso_code' => 'DE', 'name' => ['nl' => 'Duitsland', 'en' => 'Germany'], 'is_published' => true]);
        $planned = Country::create(['iso_code' => 'NL', 'name' => ['nl' => 'Nederland', 'en' => 'Netherlands'], 'is_published' => true]);
        $route = $planned->routes()->create(['type' => RouteType::Planned, 'name' => 'Stuk']);
        $route->points()->create(['latitude' => 52.0, 'longitude' => 5.0, 'sequence' => 0, 'country_id' => $planned->id]);

        $html = $this->get($empty->url('en'))->assertOk()->getContent();
        $this->assertStringContainsString('<meta name="robots" content="noindex">', $html);
        $this->assertStringContainsString('Germany on the walk from Lisse to Hanoi', $this->description($empty->url('en')));

        $html = $this->get($planned->url('nl'))->assertOk()->getContent();
        $this->assertStringNotContainsString('noindex', $html);
        $this->assertStringContainsString('BreadcrumbList', $html);

        $sitemap = $this->get('/sitemap.xml')->getContent();
        $this->assertStringContainsString($planned->url('en'), $sitemap);
        $this->assertStringNotContainsString($empty->url('en'), $sitemap);
        $this->assertStringContainsString(lroute('privacy', [], 'nl'), $sitemap);
    }

    public function test_articles_are_articles_with_structured_data(): void
    {
        $article = $this->article(['nl' => 'Mijn eerste Kennedymars']);
        $html = $this->get($article->url('nl'))->assertOk()->getContent();

        $this->assertStringContainsString('<meta property="og:type" content="article">', $html);
        $this->assertStringContainsString('<meta property="article:published_time"', $html);
        $this->assertStringContainsString('"@type":"BlogPosting"', $html);
        $this->assertStringContainsString('"headline":"Mijn eerste Kennedymars"', $html);
        $this->assertStringContainsString('"inLanguage":"nl"', $html);

        $home = $this->get('/')->getContent();
        $this->assertStringContainsString('"@type":"WebSite"', $home);
        $this->assertStringContainsString('"@type":"Person"', $home);
        $this->assertStringContainsString('<meta property="og:type" content="website">', $home);
    }

    public function test_error_pages_and_admin_are_kept_out_of_search_live_is_in(): void
    {
        $html = $this->get('/nl/bestaat-niet')->assertNotFound()->getContent();
        $this->assertStringContainsString('<meta name="robots" content="noindex">', $html);
        $this->assertStringNotContainsString('rel="canonical"', $html);
        $this->assertStringNotContainsString('rel="alternate" hreflang', $html);

        // Live is public (visitors see the delayed location): in search results and in the sitemap.
        $html = $this->get('/live')->assertOk()->getContent();
        $this->assertStringNotContainsString('noindex', $html);
        $this->assertStringContainsString(lroute('live', [], 'nl'), $this->get('/sitemap.xml')->getContent());
        $this->assertMatchesRegularExpression('/<h1[^>]*>Where is Coen now\?<\/h1>/', $html);

        $this->get('/admin/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/api/public/route-plan')->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_feed_manifest_and_privacy_page(): void
    {
        $this->article(['nl' => 'Over de Alpen', 'en' => 'Over the Alps'], ['excerpt' => ['nl' => 'Hoog & koud.', 'en' => 'High & cold.']]);

        $feed = $this->get('/feed')->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')->getContent();
        $xml = simplexml_load_string($feed);
        $this->assertSame('Over the Alps', (string) $xml->channel->item[0]->title);
        $this->assertSame('High & cold.', (string) $xml->channel->item[0]->description);
        $this->assertSame('Over de Alpen', (string) simplexml_load_string($this->get('/nl/feed')->getContent())->channel->item[0]->title);

        $this->assertStringContainsString('application/rss+xml', $this->get('/')->getContent());
        $this->assertFileExists(public_path('site.webmanifest'));
        $this->assertNotNull(json_decode(file_get_contents(public_path('site.webmanifest'))));

        $this->get('/privacy')->assertOk()->assertSee('Google Analytics')->assertSee('Accept cookies');
        $this->get('/nl/privacy')->assertOk()->assertSee('Autoriteit Persoonsgegevens');
    }

    public function test_a_translated_story_gets_its_own_slug_and_the_old_link_redirects(): void
    {
        $article = $this->article(['nl' => 'De website is live!']);
        $this->assertSame('de-website-is-live', $article->slug['en']);

        $article->update(['title' => ['nl' => 'De website is live!', 'en' => 'The website is live!']]);

        $this->assertSame('the-website-is-live', $article->fresh()->slug['en']);
        $this->assertSame('de-website-is-live', $article->fresh()->slug['nl']);
        $this->get('/preparation/de-website-is-live')->assertRedirect('/preparation/the-website-is-live')->assertStatus(301);
        $this->get('/preparation/the-website-is-live')->assertOk();
        $this->get('/nl/voorbereiding/de-website-is-live')->assertOk();
    }

    public function test_an_empty_gallery_stays_out_of_search_until_it_has_something(): void
    {
        $this->get("/gallery")->assertOk()->assertSee("<meta name=\"robots\" content=\"noindex\">", false);
        $this->get("/sitemap.xml")->assertDontSee("/gallery<", false);

        \App\Models\GalleryItem::create(["path" => "photos/one.jpg", "is_public" => true, "taken_at" => now()->subYear()]);
        $this->get("/gallery")->assertDontSee("content=\"noindex\"", false);
        $this->get("/sitemap.xml")->assertSee("/gallery<", false);
    }
}
