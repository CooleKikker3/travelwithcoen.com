<?php

namespace App\Http\Controllers;

use App\Enums\RouteType;
use App\Models\CountryRoute;
use App\Models\RoutePoint;
use App\Support\RouteGeometry;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoutePlanController extends Controller
{
    /**
     * GET /api/public/route-plan[?simplify=metres][&format=text] — the whole planned route from start to finish: published countries
     * and their planned, non-concept pieces in order, each with its points in order ([lat, lng, elevation|null]).
     * Meant for tools (e.g. an AI model helping to plan the rest). Public, so the privacy zone around home is always
     * left out, also when logged in. `simplify` (0–5000 m) thins the points; default 0 = every point.
     */
    public function index(Request $request): Response
    {
        $data = $request->validate([
            'simplify' => ['nullable', 'integer', 'between:0,5000'],
            'format' => ['nullable', 'in:json,text'],
        ]);
        $format = $data['format'] ?? 'json';
        // Plain text is read by web viewers that cut long pages off: lighter by default (simplify=0 still gives every point).
        $simplifyM = (int) ($data['simplify'] ?? ($format === 'text' ? 200 : 0));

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
                'rough' => $route->is_rough, // only an approximate direction ("globale route"), not the real path
                'distance_km' => $route->distance_km,
                'point_count' => count($points),
                'start' => $points[0] ?? null,
                'end' => $points ? end($points) : null,
                'points' => $points,
            ];
        })->values();

        $last = $pieces->pluck('end')->filter()->last();
        $destination = config('travel.destination');

        $plan = [
            'about' => 'Planned walking route from the Netherlands to Hanoi, in walking order. Points are [lat, lng, elevation_m|null]. '
                .'Not final: the rest of the route still has to be planned. Points near the start (home) are left out for privacy. '
                .'Too many points? Add ?simplify=200 (metres, 0-5000) for a lighter version that keeps the shape of the route. '
                .'Reading this in a web viewer that cuts it off? Use ?format=text for a plain-text version with one point per line.',
            'generated_at' => now()->toIso8601String(),
            'start' => ['name' => config('travel.start.name'), 'country' => config('travel.start.country')],
            'destination' => $destination,
            'planned_km' => round($pieces->sum('distance_km'), 1),
            'still_to_plan_straight_km' => $last ? round(RouteGeometry::haversine([$last[0], $last[1]], [$destination['lat'], $destination['lng']]), 1) : null,
            'simplified_to_m' => $simplifyM,
            'point_count' => $pieces->sum('point_count'),
            'pieces' => $pieces,
        ];

        return $format === 'text'
            ? response($this->text($plan), 200, ['Content-Type' => 'text/plain; charset=utf-8'])
            : response()->json($plan);
    }

    /**
     * The same plan as plain text with short lines: AI agents that read pages through a web viewer often only see the
     * start of one long JSON line. Summary first, then one point per line with the km walked along the plan.
     */
    private function text(array $plan): string
    {
        $coord = fn (array $p) => sprintf('%.5f, %.5f', $p[0], $p[1]).($p[2] === null ? '' : sprintf(' (%d m)', $p[2]));
        $lines = [
            'TRAVEL WITH COEN - PLANNED WALKING ROUTE (NOT FINAL)',
            '',
            'A walk on foot from '.$plan['start']['name'].' ('.$plan['start']['country'].', the Netherlands) to '
                .$plan['destination']['name'].' ('.$plan['destination']['country'].').',
            'Only the first part is planned in detail; everything after the last point below still has to be planned.',
            'Points within about 1 km of the start (home) are left out for privacy.',
            '',
            'Planned so far: '.$plan['planned_km'].' km in '.count($plan['pieces']).' pieces.',
            'Still to plan: '.($plan['still_to_plan_straight_km'] ?? '?').' km in a straight line from the last planned point to '
                .$plan['destination']['name'].' ('.$plan['destination']['lat'].', '.$plan['destination']['lng'].').',
            'Points: '.$plan['point_count'].($plan['simplified_to_m'] ? ', simplified to about '.$plan['simplified_to_m'].' m' : ', every point').'.',
            'Generated: '.$plan['generated_at'].'.',
            '',
            'PIECES (in walking order)',
        ];
        foreach ($plan['pieces'] as $piece) {
            $lines[] = $piece['order'].'. '.$piece['title'].' - '.$piece['country']['name'].' ('.$piece['country']['code'].') - '.round($piece['distance_km'], 1).' km'.($piece['rough'] ? ' (rough direction only, not the real path)' : '')
                .($piece['start'] ? ' - from '.$coord($piece['start']).' to '.$coord($piece['end']) : '');
            if ($piece['description']) {
                $lines[] = '   '.preg_replace('/\s+/', ' ', strip_tags($piece['description']));
            }
        }

        $lines[] = '';
        $lines[] = 'POINTS (km along the plan | latitude, longitude). The km are straight lines between the points shown, so a little less than the real distance; a gap between two pieces counts as a straight line too.';
        [$km, $previous] = [0.0, null];
        foreach ($plan['pieces'] as $piece) {
            $lines[] = '';
            $lines[] = '# '.$piece['order'].'. '.$piece['title'].' ('.$piece['country']['code'].')';
            foreach ($piece['points'] as $point) {
                $km += $previous ? RouteGeometry::haversine([$previous[0], $previous[1]], [$point[0], $point[1]]) : 0;
                $lines[] = sprintf('km %.1f | ', $km).$coord($point);
                $previous = $point;
            }
        }

        return implode("\n", $lines)."\n";
    }
}
