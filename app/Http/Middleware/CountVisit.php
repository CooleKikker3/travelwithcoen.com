<?php

namespace App\Http\Middleware;

use App\Support\Bots;
use App\Support\SiteVisits;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Counts public page views in the own visitor counter (SiteVisits); bots, prefetches and admins are skipped. */
class CountVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET') && $response->getStatusCode() === 200 && str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            && ! Bots::is($request) && ! $request->user()?->isAdmin() && ! in_array($request->header('Sec-Purpose') ?? $request->header('Purpose'), ['prefetch', 'prerender'], true)) {
            SiteVisits::record($request);
        }

        return $response;
    }
}
