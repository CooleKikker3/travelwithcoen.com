<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Enums\Role;
use App\Models\AppToken;
use App\Models\Article;
use App\Models\Country;
use App\Models\JourneyDay;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_stories_from_the_phone_become_drafts_until_published(): void
    {
        $token = $this->token();
        $uuid = '8f14e45f-ceea-4e5a-9b1d-3c3f2a1d0e11';

        $this->withToken($token)->postJson('/api/app/sync', ['stories' => [['uuid' => $uuid, 'title' => 'Eerste dag', 'body' => "Regen.\n\nToen zon & wind."]]])
            ->assertJsonPath('saved.stories', [$uuid]);
        $article = Article::where('client_uuid', $uuid)->sole();
        $this->assertSame(ArticleStatus::Draft, $article->status);
        $this->assertSame('<p>Regen.</p><p>Toen zon &amp; wind.</p>', $article->translate('body', 'nl'));

        $article->update(['status' => ArticleStatus::Published, 'published_at' => now()]);
        $this->withToken($token)->postJson('/api/app/sync', ['stories' => [['uuid' => $uuid, 'title' => 'Overschreven']]])
            ->assertJsonPath('rejected.0.kind', 'story')
            ->assertJsonPath('state.stories.0.published', true);
        $this->assertSame('Eerste dag', $article->fresh()->translate('title', 'nl'));
    }

    public function test_version_check_and_admin_page(): void
    {
        Settings::set(['app_apk' => 'app/twc.apk', 'app_version' => '0.2.0', 'app_version_code' => 2]);
        $this->getJson('/api/app/version')->assertOk()->assertJson(['version' => '0.2.0', 'code' => 2])->assertJsonPath('url', fn ($url) => str_ends_with($url, 'app/twc.apk'));

        $this->actingAs($this->admin())->get('/admin/android-app')->assertOk()->assertSee('Download de app (versie 0.2.0)');
    }
}
