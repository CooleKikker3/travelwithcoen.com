<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Crawlers and link previews: not counted as visits (story clicks, article views). */
class Bots
{
    private const PATTERN = '/bot|crawl|spider|preview|facebookexternalhit|meta-external|slurp|curl|wget|python|headless|monitor|uptime|lighthouse|scan|http-client|go-http|java\/|okhttp|axios|node-fetch|whatsapp|telegram|discord|slack|skype|embedly|vkshare|feed|rss/i';

    public static function is(Request $request): bool
    {
        return (bool) preg_match(self::PATTERN, (string) $request->userAgent());
    }
}
