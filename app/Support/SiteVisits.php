<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Own visitor counter, next to Google Analytics: counts every visitor (no cookie consent needed, because nothing is
 * stored on the visitor's device beyond the site's own session and no personal data is kept: only totals per day,
 * page, source and device). Less detail than Google, but complete. Shown on the Statistieken page and in the app.
 */
class SiteVisits
{
    public const SOURCES = ['direct' => 'Direct', 'google' => 'Google', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'youtube' => 'YouTube', 'other' => 'Andere websites'];

    public static function record(Request $request): void
    {
        // A visitor = one browser on one day: the first page of the day counts as a visitor, every page as a page view.
        $first = ! $request->hasSession() || $request->session()->get('visit_day') !== today()->toDateString();
        if ($first && $request->hasSession()) {
            $request->session()->put('visit_day', today()->toDateString());
        }

        // Family accounts (logged in, not admins): days they came by, and their last page view.
        if ($user = $request->user()) {
            $user->newQuery()->whereKey($user->getKey())->toBase()->update($first ? ['site_visits' => DB::raw('site_visits + 1'), 'last_visit_at' => now()] : ['last_visit_at' => now()]);
            if ($first) {
                DB::table('user_visits')->upsert([['user_id' => $user->getKey(), 'date' => today()->toDateString(), 'visits' => 1]], ['user_id', 'date'], ['visits' => DB::raw('user_visits.visits + excluded.visits')]);
            }
        }

        DB::table('site_visits')->upsert([[
            'date' => today()->toDateString(),
            'path' => mb_substr('/'.ltrim($request->path(), '/'), 0, 255),
            'source' => self::source($request),
            'device' => preg_match('/Mobi|Android|iPhone|iPad/i', (string) $request->userAgent()) ? 'mobile' : 'desktop',
            'country' => self::country($request),
            'views' => 1,
            'visits' => $first ? 1 : 0, // visitors (per day)
        ]], ['date', 'path', 'source', 'device', 'country'], [
            'views' => DB::raw('site_visits.views + excluded.views'),
            'visits' => DB::raw('site_visits.visits + excluded.visits'),
        ]);
    }

    /** Country of the visitor from Cloudflare (CF-IPCountry, based on the IP address, which is not stored); '' = unknown. */
    public static function country(Request $request): string
    {
        $code = strtoupper((string) $request->header('CF-IPCountry'));

        return preg_match('/^[A-Z]{2}$/', $code) && ! in_array($code, ['XX', 'T1'], true) ? $code : '';
    }

    /** Country name in Dutch with its flag, for the Statistieken page. */
    public static function countryLabel(string $code): string
    {
        if ($code === '') {
            return 'Onbekend';
        }
        $flag = implode('', array_map(fn ($c) => mb_chr(0x1F1E6 + ord($c) - 65), str_split($code)));

        return $flag.' '.(class_exists(\Locale::class) ? \Locale::getDisplayRegion('-'.$code, 'nl') : $code);
    }

    /** Where the visitor came from (the referring site), "site" for a click within this site. */
    public static function source(Request $request): string
    {
        $host = strtolower((string) parse_url((string) $request->headers->get('referer'), PHP_URL_HOST));

        return match (true) {
            $host === '' => 'direct',
            $host === strtolower($request->getHost()) => 'site',
            str_contains($host, 'google.') => 'google',
            str_contains($host, 'instagram.') => 'instagram',
            str_contains($host, 'facebook.') || $host === 'fb.me' => 'facebook',
            str_contains($host, 'youtube.') || $host === 'youtu.be' => 'youtube',
            default => 'other',
        };
    }

    /** Visits (first page of a visit) and page views since a date. @return array{visits: int, views: int} */
    public static function totals(string $since): array
    {
        $row = DB::table('site_visits')->where('date', '>=', $since)->selectRaw('coalesce(sum(visits), 0) as visits, coalesce(sum(views), 0) as views')->first();

        return ['visits' => (int) $row->visits, 'views' => (int) $row->views];
    }
}
