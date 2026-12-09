<?php

namespace App\Http\Controllers;

use App\Enums\RouteType;
use App\Models\CountryRoute;
use App\Models\RoutePoint;
use App\Support\RouteGeometry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoutePlanController extends Controller
{
    /**
     * GET /api/public/route-plan[?simplify=metres] — the whole planned route from start to finish: published countries
     * and their planned, non-concept pieces in order, each with its points in order ([lat, lng, elevation|null]).
     * Meant for tools (e.g. an AI model helping to plan the rest). Public, so the privacy zone around home is always
     * left out, also when logged in. `simplify` (0–5000 m) thins the points; default 0 = every point.
     */
    public function index(Request $request): JsonResponse
    {
        $simplifyM = (int) ($request->validate(['simplify' => ['nullable', 'integer', 'between:0,5000']])['simplify'] ?? 0);

        $routes = CountryRoute::where('type', RouteType::Planned)
            ->join('countries', 'countries.id', '=', 'country_routes.country_id')
            ->where('countries.is_published', true)
            ->orderBy('countries.sort_order')
            ->orderBy('country_routes.sort_order')
            ->orderBy('country_routes.id')
            ->select('country_routes.*')
            ->with('country')
            ->get();

        $zone = RouteGeometry::privacyZone(evenWhenLoggedIn: true);
        $order = 0;
        $pieces = $routes->map(function (CountryRoute $route) use ($zone, $simplifyM, &$order) {
            $points = $route->points()->get(['latitude', 'longitude', 'elevation'])
                ->reject(fn (RoutePoint $p) => $zone && RouteGeometry::haversine([$zone['lat'], $zone['lng']], [$p->latitude, $p->longitude]) < $zone['km'])
                ->map(fn (RoutePoint $p) => [round($p->latitude, 6), round($p->longitude, 6), $p->elevation === null ? null : round($p->elevation, 1)])
                ->values()->all();

            if ($simplifyM > 0) {
                $points = RouteGeometry::simplify($points, $simplifyM / 111_000); // ~111 km per degree
            }

            return [
                'order' => ++$order,
                'country' => ['code' => $route->country->iso_code, 'name' => $route->country->translate('name')],
                'title' => $route->translate('title') ?: $route->name,
                'description' => $route->translate('description') ?: null,
                'distance_km' => $route->distance_km,
                'point_count' => count($points),
                'start' => $points[0] ?? null,
                'end' => $points ? end($points) : null,
                'points' => $points,
            ];
        })->values();

        $last = $pieces->pluck('end')->filter()->last();
        $destination = config('travel.destination');

        return response()->json([
            'about' => 'Planned walking route from the Netherlands to Hanoi, in walking order. Points are [lat, lng, elevation_m|null]. '
                .'Not final: the rest of the route still has to be planned. Points near the start (home) are left out for privacy. '
                .'Too many points? Add ?simplify=200 (metres, 0-5000) for a lighter version that keeps the shape of the route.',
            'generated_at' => now()->toIso8601String(),
            'start' => ['name' => config('travel.start.name'), 'country' => config('travel.start.country')],
            'destination' => $destination,
            'planned_km' => round($pieces->sum('distance_km'), 1),
            'still_to_plan_straight_km' => $last ? round(RouteGeometry::haversine([$last[0], $last[1]], [$destination['lat'], $destination['lng']]), 1) : null,
            'simplified_to_m' => $simplifyM,
            'point_count' => $pieces->sum('point_count'),
            'pieces' => $pieces,
        ]);
    }
}
