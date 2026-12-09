<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Widgets\SiteVisitors;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class SiteVisitsTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_are_counted_without_bots_or_admins(): void
    {
        $this->withHeaders(['Accept-Language' => 'en', 'CF-IPCountry' => 'DE']);
        $this->withHeader('Referer', 'https://l.instagram.com/?u=x')->get('/')->assertOk();
        $this->withHeader('Referer', 'http://localhost/')->get('/nl')->assertOk(); // same visit, click within the site
        $this->withHeader('User-Agent', 'Googlebot/2.1')->get('/')->assertOk();
        $this->actingAs(User::factory()->create(['role' => Role::Admin]))->get('/')->assertOk();

        $this->assertSame(2, (int) DB::table('site_visits')->sum('views'));
        $this->assertSame(1, (int) DB::table('site_visits')->sum('visits'));
        $this->assertSame(1, DB::table('site_visits')->where(['path' => '/', 'source' => 'instagram', 'country' => 'DE'])->value('visits'));

        $family = User::factory()->create(['role' => Role::TrustedViewer, 'name' => 'Oma']);
        $this->flushSession(); // a new visit, from a normal browser
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Linux; Android 14)', 'Referer' => '']);
        $this->actingAs($family)->get('/nl')->assertOk();
        $this->assertSame(1, $family->fresh()->site_visits);
        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $this->get('/admin/statistics')->assertOk();
        Livewire::test(SiteVisitors::class)->assertSee('eigen teller')->assertSee('Google Analytics')->assertSee('Instagram')->assertSee('Oma')->assertSee('30 dagen')->assertSee('Duitsland');
        $this->assertSame(1, (int) DB::table('user_visits')->where('user_id', $family->id)->value('visits'));
    }
}
