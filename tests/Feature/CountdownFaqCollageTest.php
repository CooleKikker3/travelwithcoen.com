<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Models\Article;
use App\Models\Faq;
use App\Models\GalleryItem;
use App\Models\JourneyDay;
use App\Services\AutoTranslation;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CountdownFaqCollageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_counts_down_to_departure_until_the_first_day_is_visible(): void
    {
        $this->get('/')->assertOk()->assertDontSee('data-countdown=', false);

        $this->travelTo(now()->setDate(2027, 6, 1)->setTime(9, 0));
        Settings::set(['departure_at' => '2027-06-26 07:00:00']); // 09:00 in the Netherlands

        $this->get('/nl')->assertSee('data-countdown="2027-06-26T07:00:00+00:00"', false)
            ->assertSee('data-countdown-part="days" aria-hidden="false">24<', false)
            ->assertSee('Vertrek: zaterdag 26 juni 2027<', false)
            ->assertDontSee('nachtjes slapen')->assertDontSee('09:00 uur');

        // Departed, but visitors still wait for the delay: a note instead of the numbers.
        $this->travelTo(now()->setDate(2027, 6, 27));
        $this->get('/')->assertSee('I have set off!')->assertSee('In 13 days you will be able to see here where I am walking.');

        // Once a day is visible, the status block takes over.
        JourneyDay::create(['date' => '2027-06-26']);
        $this->travelTo(now()->setDate(2027, 7, 20));
        $this->get('/')->assertDontSee('data-countdown=', false);
    }

    public function test_faq_page_shows_public_questions_in_order_with_structured_data(): void
    {
        $this->get('/nl/over')->assertDontSee('Nog vragen?');
        Faq::create(['question' => ['nl' => 'Slaap je in een tent?'], 'answer' => ['nl' => '<p>Meestal wel.</p>'], 'sort_order' => 2]);
        Faq::create(['question' => ['nl' => 'Hoe lang duurt het?'], 'answer' => ['nl' => '<p>Ongeveer anderhalf jaar.</p>'], 'sort_order' => 1]);
        Faq::create(['question' => ['nl' => 'Geheime vraag'], 'answer' => ['nl' => '<p>Nee.</p>'], 'is_public' => false]);

        $this->get('/nl/veelgestelde-vragen')->assertOk()
            ->assertSeeInOrder(['Hoe lang duurt het?', 'Slaap je in een tent?'])
            ->assertDontSee('Geheime vraag')
            ->assertSee('"@type":"FAQPage"', false);
        // The English site shows the Dutch text until it is translated.
        $this->get('/faq')->assertOk()->assertSee('lang="nl"', false)->assertSee('Ongeveer anderhalf jaar.');
        $this->get('/sitemap.xml')->assertSee('/nl/veelgestelde-vragen');
        // The About page links to it once there are questions.
        $this->get('/nl/over')->assertSee('Nog vragen?')->assertSee('/nl/veelgestelde-vragen', false);
    }

    private function collage(array $images, string $layout = 'polaroids'): string
    {
        $config = htmlspecialchars(json_encode(['layout' => $layout, 'images' => $images, 'caption' => 'Een dag op pad']), ENT_QUOTES);

        return "<p>Intro</p><div data-type=\"customBlock\" data-config=\"{$config}\" data-id=\"collage\"></div>";
    }

    public function test_collages_and_half_width_images_render_and_their_photos_join_the_gallery(): void
    {
        Storage::fake('public');
        $half = htmlspecialchars(json_encode(['path' => 'articles/images/c.jpg', 'size' => 'half', 'align' => 'right']), ENT_QUOTES);
        Article::create([
            'type' => ArticleType::Diary, 'title' => ['nl' => 'Collage'], 'status' => ArticleStatus::Published, 'published_at' => now()->subDays(20),
            'body' => ['nl' => $this->collage([
                'a1' => ['path' => 'articles/images/a.jpg', 'caption' => 'Ontbijt'],
                'b2' => ['path' => 'articles/images/b.jpg', 'sensitive' => true],
            ])."<div data-type=\"customBlock\" data-config=\"{$half}\" data-id=\"image\"></div>"],
        ]);

        $this->get('/nl/dagboek/collage')->assertOk()
            ->assertSee('article-collage article-collage--polaroids', false)
            ->assertSee('storage/articles/images/b.jpg', false)
            ->assertSee('<figcaption>Ontbijt</figcaption>', false)
            ->assertSee('Een dag op pad')
            ->assertSee('article-image--half article-image--right', false);

        $this->assertEqualsCanonicalizing(['articles/images/a.jpg', 'articles/images/b.jpg', 'articles/images/c.jpg'], GalleryItem::pluck('path')->all());
        $this->assertTrue(GalleryItem::where('path', 'articles/images/b.jpg')->value('is_sensitive'));
    }

    public function test_captions_in_collages_are_translated(): void
    {
        config(['services.google_translate.key' => 'test-key']);
        Http::fake(['translation.googleapis.com/*' => fn ($request) => Http::response(['data' => [
            'translations' => array_map(fn (string $q) => ['translatedText' => '[EN] '.$q], $request->data()['q']),
        ]])]);

        $html = app(AutoTranslation::class)->translate($this->collage(['a1' => ['path' => 'x.jpg', 'caption' => 'Ontbijt']]), true);

        preg_match('/data-config="([^"]*)"/', $html, $m);
        $config = json_decode(html_entity_decode($m[1]), true);
        $this->assertSame('[EN] Ontbijt', $config['images']['a1']['caption']);
        $this->assertSame('[EN] Een dag op pad', $config['caption']);
        $this->assertSame('x.jpg', $config['images']['a1']['path']);
    }
}
