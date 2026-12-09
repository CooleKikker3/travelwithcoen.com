<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\RouteType;
use App\Models\Country;
use App\Models\CountryRoute;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoutePlanApiTest extends TestCase
{
    use RefreshDatabase;

    private function piece(Country $country, int $sort, float $lat, int $count = 5, array $extra = []): CountryRoute
    {
        $route = $country->routes()->create(['type' => RouteType::Planned, 'name' => "Piece {$lat}", 'sort_order' => $sort] + $extra);
        foreach (range(0, $count - 1) as $i) {
            $route->points()->create(['latitude' => $lat, 'longitude' => 5.0 + $i / 10, 'sequence' => $i]);
        }

        return $route;
    }

    public function test_the_planned_route_comes_in_walking_order_without_concepts_and_hidden_countries(): void
    {
        config(['travel.privacy_radius_m' => 0]);
        $nl = Country::create(['iso_code' => 'NL', 'name' => ['nl' => 'Nederland'], 'is_published' => true, 'sort_order' => 1]);
        $de = Country::create(['iso_code' => 'DE', 'name' => ['nl' => 'Duitsland'], 'is_published' => true, 'sort_order' => 2]);
        $hidden = Country::create(['iso_code' => 'PL', 'name' => ['nl' => 'Polen'], 'is_published' => false, 'sort_order' => 3]);

        $this->piece($de, 1, 51.0);
        $this->piece($nl, 2, 52.1);
        $this->piece($nl, 1, 52.0);
        $this->piece($nl, 3, 52.2, extra: ['is_draft' => true]);
        $this->piece($hidden, 1, 50.0);
        $nl->routes()->create(['type' => RouteType::Actual, 'name' => 'Walked']);

        $response = $this->getJson('/api/public/route-plan')->assertOk();

        $this->assertEquals([52.0, 52.1, 51.0], array_map(fn ($p) => $p['start'][0], $response->json('pieces')));
        $this->assertSame(['NL', 'NL', 'DE'], array_column(array_column($response->json('pieces'), 'country'), 'code'));
        $this->assertEquals([5.0, 5.1, 5.2, 5.3, 5.4], array_column($response->json('pieces.0.points'), 1));
        $this->assertSame(15, $response->json('point_count'));
        $this->assertNotNull($response->json('still_to_plan_straight_km'));
    }

    public function test_points_around_home_are_left_out_even_when_logged_in(): void
    {
        config(['travel.privacy_radius_m' => 1000]);
        $nl = Country::create(['iso_code' => 'NL', 'name' => ['nl' => 'Nederland'], 'is_published' => true]);
        $route = $nl->routes()->create(['type' => RouteType::Planned, 'name' => 'Home']);
        foreach ([0, 0.001, 0.002, 0.05, 0.1] as $i => $dLat) { // ~0, 110, 220 m, then 5.5 and 11 km from home
            $route->points()->create(['latitude' => 52.0 + $dLat, 'longitude' => 4.5, 'sequence' => $i]);
        }

        $this->actingAs(User::factory()->create(['role' => Role::Admin]));
        $points = $this->getJson('/api/public/route-plan')->assertOk()->json('pieces.0.points');

        $this->assertEquals([52.05, 52.1], array_column($points, 0));
    }

    public function test_points_can_be_simplified(): void
    {
        config(['travel.privacy_radius_m' => 0]);
        $nl = Country::create(['iso_code' => 'NL', 'name' => ['nl' => 'Nederland'], 'is_published' => true]);
        $this->piece($nl, 1, 52.0, count: 50); // a straight line: only the two ends are needed

        $this->getJson('/api/public/route-plan?simplify=100')->assertOk()->assertJsonPath('pieces.0.point_count', 2);
        $this->getJson('/api/public/route-plan?simplify=99999')->assertStatus(422);
    }

    public function test_there_is_a_plain_text_version_for_web_viewers(): void
    {
        config(['travel.privacy_radius_m' => 0]);
        $nl = Country::create(['iso_code' => 'NL', 'name' => ['nl' => 'Nederland'], 'is_published' => true]);
        $this->piece($nl, 1, 52.0, count: 50);

        $text = $this->get('/api/public/route-plan?format=text')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=utf-8')->getContent();
        $this->assertStringContainsString('PLANNED WALKING ROUTE', $text);
        $this->assertStringContainsString('km 0.0 | 52.00000, 5.00000', $text);
        $this->assertSame(2, substr_count($text, "\nkm ")); // simplified by default: a straight line keeps its two ends

        $all = $this->get('/api/public/route-plan?format=text&simplify=0')->getContent();
        $this->assertSame(50, substr_count($all, "\nkm "));
    }
}
