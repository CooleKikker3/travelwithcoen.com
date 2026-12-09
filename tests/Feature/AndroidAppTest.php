<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Enums\Role;
use App\Models\AppPhoto;
use App\Models\AppToken;
use App\Models\Article;
use App\Models\Country;
use App\Models\GalleryItem;
use App\Models\JourneyDay;
use App\Models\JourneyEvent;
use App\Models\Translation;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AndroidAppTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['email' => 'coen@example.com', 'password' => 'geheim123', 'role' => Role::Admin]);
    }

    private function token(): string
    {
        return AppToken::issue($this->admin(), 'Pixel');
    }

    public function test_only_admins_can_sign_in_and_get_a_token(): void
    {
        $this->admin();
        User::factory()->create(['email' => 'mam@example.com', 'password' => 'geheim123', 'role' => Role::TrustedViewer]);

        $this->postJson('/api/app/login', ['email' => 'coen@example.com', 'password' => 'fout'])->assertStatus(422);
        $this->postJson('/api/app/login', ['email' => 'mam@example.com', 'password' => 'geheim123'])->assertStatus(422);
        $token = $this->postJson('/api/app/login', ['email' => 'coen@example.com', 'password' => 'geheim123', 'device' => 'Pixel 8'])
            ->assertOk()->assertJsonStructure(['token', 'state' => ['days', 'countries', 'overnight']])->json('token');

        $this->getJson('/api/app/state')->assertStatus(401);
        $this->withToken($token)->getJson('/api/app/state')->assertOk();
        $this->withToken($token)->postJson('/api/app/logout')->assertOk();
        $this->assertSame(0, AppToken::count());
    }

    public function test_the_phone_is_leading_for_journey_days(): void
    {
        $token = $this->token();
        $country = Country::create(['name' => ['nl' => 'Nederland'], 'iso_code' => 'NL', 'status' => 'current']);
        JourneyDay::create(['date' => '2027-07-26', 'type' => 'walk', 'start_location' => 'Oud', 'distance_km' => 10]);

        $response = $this->withToken($token)->postJson('/api/app/sync', ['days' => [
            // Started offline at 08:00 Dutch time, ended later; overwrites what the server had.
            ['date' => '2027-07-26', 'type' => 'walk', 'started_at' => '2027-07-26T08:00:00+02:00', 'ended_at' => '2027-07-26T15:30:00+02:00', 'start_location' => 'Lisse', 'end_location' => 'Haarlem', 'country_id' => $country->id, 'overnight' => 'campsite', 'distance_km' => 21.5],
            ['date' => '2027-07-27', 'type' => 'rest'],
            ['date' => '2027-07-28', 'type' => 'walk', 'started_at' => '2027-07-28T10:00:00+02:00', 'ended_at' => '2027-07-28T09:00:00+02:00'],
        ]])->assertOk();

        $response->assertJsonPath('saved.days', ['2027-07-26', '2027-07-27'])
            ->assertJsonPath('rejected.0.key', '2027-07-28')
            ->assertJsonPath('rejected.0.errors.ended_at.0', 'Aankomst moet na vertrek liggen.');

        $day = JourneyDay::whereDate('date', '2027-07-26')->sole();
        $this->assertSame('Lisse', $day->start_location);
        $this->assertSame('2027-07-26 06:00:00', $day->started_at->utc()->toDateTimeString());
        $this->assertSame(450, $day->walking_minutes);
        $this->assertSame(21.5, $day->distance_km);
        $this->assertSame(2, JourneyDay::count());
        $this->assertSame(['2027-07-27', '2027-07-26'], array_column($response->json('state.days'), 'date'));
    }

    public function test_stories_are_edited_as_blocks_with_photos_from_the_phone(): void
    {
        Storage::fake('public');
        $token = $this->token();
        $story = '8f14e45f-ceea-4e5a-9b1d-3c3f2a1d0e11';
        $photo = '1b4e28ba-2fa1-4d3b-a3f5-ef19b5a7633b';

        // A story naming a photo that is not uploaded yet waits.
        $blocks = [['type' => 'text', 'text' => "Regen.\n\nToen zon & wind."], ['type' => 'photo', 'photo' => $photo, 'caption' => 'Mijn tent'], ['type' => 'heading', 'text' => 'Avond']];
        $this->withToken($token)->postJson('/api/app/sync', ['stories' => [['uuid' => $story, 'title' => 'Eerste dag', 'blocks' => $blocks, 'cover' => ['photo' => $photo]]]])
            ->assertJsonPath('rejected.0.errors.photos.0', 'Er zijn nog foto\'s niet geüpload.');

        $this->withToken($token)->post('/api/app/photos', ['uuid' => $photo, 'for' => 'story', 'photo' => UploadedFile::fake()->image('tent.jpg', 40, 30)])->assertOk();
        // Uploading the same photo again (weak signal, retry) does not store it twice.
        $path = $this->withToken($token)->post('/api/app/photos', ['uuid' => $photo, 'for' => 'story', 'photo' => UploadedFile::fake()->image('tent.jpg')])->json('path');
        $this->assertSame(1, AppPhoto::count());

        $this->withToken($token)->postJson('/api/app/sync', ['stories' => [['uuid' => $story, 'title' => 'Eerste dag', 'excerpt' => 'Nat begin', 'blocks' => $blocks, 'cover' => ['photo' => $photo], 'published' => false]]])
            ->assertJsonPath('saved.stories', [$story]);
        $article = Article::where('client_uuid', $story)->sole();
        $this->assertSame(ArticleStatus::Draft, $article->status);
        $this->assertSame($path, $article->cover_image);
        $this->assertStringStartsWith('<p>Regen.</p><p>Toen zon &amp; wind.</p><div data-type="customBlock"', $article->translate('body', 'nl'));
        $this->assertSame('Mijn tent', GalleryItem::where('article_id', $article->id)->sole()->translate('caption', 'nl'));

        // The state gives it back as blocks; changing only the heading keeps the paragraphs' HTML; then online.
        $state = $this->withToken($token)->getJson('/api/app/state')->json('state.stories.0');
        $this->assertSame(['text', 'photo', 'heading'], array_column($state['blocks'], 'type'));
        $state['blocks'][2]['text'] = 'Nacht';
        $this->withToken($token)->postJson('/api/app/sync', ['stories' => [[...$state, 'published' => true]]])->assertJsonPath('saved.stories', [$story]);
        $article->refresh();
        $this->assertSame(ArticleStatus::Published, $article->status);
        $this->assertNotNull($article->published_at);
        $this->assertStringEndsWith('<h2>Nacht</h2>', $article->translate('body', 'nl'));

        // Stories written in the CMS are editable on the phone too.
        Article::create(['type' => 'preparation', 'title' => ['nl' => 'Uit het beheer'], 'body' => ['nl' => '<p>Hoi</p>'], 'status' => 'draft']);
        $this->assertContains('Uit het beheer', array_column($this->withToken($token)->getJson('/api/app/state')->json('state.stories'), 'title'));
    }

    public function test_photos_for_a_day_go_to_the_gallery_linked_to_that_day(): void
    {
        Storage::fake('public');
        $token = $this->token();
        $day = JourneyDay::create(['date' => '2027-07-26', 'type' => 'walk']);

        $this->withToken($token)->post('/api/app/photos', ['uuid' => '1b4e28ba-2fa1-4d3b-a3f5-ef19b5a7633c', 'for' => 'day', 'date' => '2027-07-26', 'caption' => 'Uitzicht', 'photo' => UploadedFile::fake()->image('a.jpg')])->assertOk();

        $item = GalleryItem::sole();
        $this->assertSame($day->id, $item->journey_day_id);
        $this->assertSame('Uitzicht', $this->withToken($token)->getJson('/api/app/state')->json('state.days.0.photos.0.caption'));
    }

    public function test_version_check_and_admin_page(): void
    {
        Settings::set(['app_apk' => 'app/twc.apk', 'app_version' => '0.2.0', 'app_version_code' => 2]);
        $this->getJson('/api/app/version')->assertOk()->assertJson(['version' => '0.2.0', 'code' => 2])->assertJsonPath('url', fn ($url) => str_ends_with($url, 'app/twc.apk'));

        $this->actingAs($this->admin())->get('/admin/android-app')->assertOk()->assertSee('Download de app (versie 0.2.0)');
    }

    public function test_days_deleted_on_the_phone_are_deleted_and_the_state_lists_all_dates(): void
    {
        $token = $this->token();
        JourneyDay::create(['date' => '2027-07-26', 'type' => 'walk']);
        JourneyDay::create(['date' => '2027-07-27', 'type' => 'walk']);

        $this->withToken($token)->postJson('/api/app/sync', ['deleted_days' => ['2027-07-26', 'nonsense']])
            ->assertJsonPath('saved.deleted_days', ['2027-07-26'])
            ->assertJsonPath('state.day_dates', ['2027-07-27']);
        $this->assertSame(1, JourneyDay::count());
    }

    public function test_private_budget_and_translations_from_the_phone(): void
    {
        $token = $this->token();
        JourneyDay::create(['date' => today()->subDays(2)->toDateString(), 'type' => 'walk']);
        $uuid = '3f2b8c1e-9d4a-4e6b-8f7a-1c2d3e4f5a6b';

        $state = $this->withToken($token)->postJson('/api/app/sync', [
            'budget_daily' => 40,
            'expenses' => [['uuid' => $uuid, 'date' => today()->toDateString(), 'amount' => 12.5, 'note' => 'Brood'], ['uuid' => 'x', 'date' => 'nope', 'amount' => 'a']],
        ])->assertJsonPath('saved.expenses', [$uuid])->assertJsonPath('rejected.0.kind', 'expense')->json('state.budget');
        $this->assertEquals([40, 3, 12.5, 'Brood'], [$state['daily'], $state['days'], $state['spent'], $state['expenses'][0]['note']]);

        $this->withToken($token)->postJson('/api/app/sync', ['deleted_expenses' => [$uuid]])->assertJsonPath('state.budget.spent', 0);
        $this->get('/')->assertDontSee('Brood');

        $article = Article::create(['type' => 'preparation', 'title' => ['nl' => 'Hallo'], 'status' => 'draft']);
        $translation = Translation::updateOrCreate(['translatable_type' => Article::class, 'translatable_id' => $article->id, 'field' => 'title'], ['source' => 'Hallo', 'suggestion' => 'Hello', 'status' => 'ready']);
        $this->withToken($token)->getJson('/api/app/state')->assertJsonPath('state.translations.0.english', 'Hello');
        $this->withToken($token)->postJson('/api/app/sync', ['translations' => [['id' => $translation->id, 'action' => 'approve', 'english' => 'Hi there']]]);
        $this->assertSame('Hi there', $article->fresh()->translate('title', 'en', fallback: false));
    }

    public function test_private_notes_from_the_phone_are_only_seen_by_admins(): void
    {
        $token = $this->token();
        $id = '7f1c2a4e-1111-4222-8333-444455556666';

        $this->withToken($token)->postJson('/api/app/sync', ['notes' => [['uuid' => $id, 'occurred_at' => '2027-08-01T10:00:00Z', 'type' => 'meeting', 'title' => 'Aardige boer', 'description' => 'Kreeg appels', 'latitude' => 52.2, 'longitude' => 4.5]]])
            ->assertJsonPath('saved.notes', [$id])
            ->assertJsonPath('state.notes.0.title', 'Aardige boer');
        $event = JourneyEvent::where('client_uuid', $id)->firstOrFail();
        $this->assertFalse($event->is_public);
        $this->assertSame(0, Translation::count());

        // Never for visitors or family, also not after the tracking delay.
        $this->assertSame(0, JourneyEvent::visibleTo(null)->count());
        $this->assertSame(0, JourneyEvent::visibleTo(User::factory()->create(['role' => Role::TrustedViewer]))->count());
        $this->assertSame(1, JourneyEvent::visibleTo(User::where('role', Role::Admin)->first())->count());

        $this->withToken($token)->postJson('/api/app/sync', ['deleted_notes' => [$id]])->assertJsonPath('state.notes', []);
    }
}
