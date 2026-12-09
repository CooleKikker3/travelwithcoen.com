<?php

use App\Enums\ArticleType;
use App\Http\Controllers\Api\AppController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\CountryController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\RoutePlanController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\ArticlePreviewController;
use App\Http\Controllers\StoryLinkController;
use App\Http\Controllers\TrackingController;
use App\Http\Middleware\AppTokenAuth;
use App\Http\Middleware\CountVisit;
use Illuminate\Support\Facades\Route;

/*
 * Public routes are registered once per locale, with translated URL segments (lang/{locale}/routes.php):
 *   English (default)  /diary          route name "diary.index"
 *   Dutch              /nl/dagboek     route name "nl.diary.index"
 * Use lroute() to link to the current locale.
 */
$publicRoutes = fn (string $locale) => function () use ($locale) {
    $segment = fn (string $key) => trans("routes.{$key}", [], $locale);

    Route::get('/', HomeController::class)->name('home');
    Route::view($segment('about'), 'pages.about')->name('about');

    Route::get($segment('journey'), [CountryController::class, 'index'])->name('journey');
    Route::get($segment('countries').'/{slug}', [CountryController::class, 'show'])->name('countries.show');
    Route::get($segment('live'), [TrackingController::class, 'live'])->name('live');
    // The public statistics page was removed; keep old links working.
    Route::get($segment('statistics'), fn () => redirect(lroute('journey'), 301));
    Route::get($segment('equipment'), [PageController::class, 'equipment'])->name('equipment');
    Route::get($segment('equipment').'/{slug}', [PageController::class, 'equipmentItem'])->name('equipment.show');
    Route::get($segment('gallery'), [PageController::class, 'gallery'])->name('gallery');

    Route::get($segment('stories'), [ArticleController::class, 'stories'])->name('stories');
    Route::get($segment('diary'), [ArticleController::class, 'index'])->defaults('type', ArticleType::Diary->value)->name('diary.index');
    Route::get($segment('diary').'/{slug}', [ArticleController::class, 'show'])->defaults('type', ArticleType::Diary->value)->name('diary.show');

    Route::get($segment('preparation'), [ArticleController::class, 'index'])->defaults('type', ArticleType::Preparation->value)->name('preparation.index');
    Route::get($segment('preparation').'/{slug}', [ArticleController::class, 'show'])->defaults('type', ArticleType::Preparation->value)->name('preparation.show');

    Route::view($segment('privacy'), 'pages.privacy')->name('privacy');
    Route::get($segment('faq'), [PageController::class, 'faq'])->name('faq');
    // RSS feed of the latest stories, per language.
    Route::get($segment('feed'), FeedController::class)->name('feed');

    Route::get($segment('login'), [LoginController::class, 'show'])->middleware('guest')->name('login');
    Route::post($segment('login'), [LoginController::class, 'store'])->middleware(['guest', 'throttle:5,1']);
    Route::post($segment('logout'), [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
};

foreach (array_keys(config('travel.locales')) as $locale) {
    $locale === config('app.fallback_locale')
        ? Route::middleware(["locale:{$locale}", 'coming-soon', CountVisit::class])->group($publicRoutes($locale))
        : Route::prefix($locale)->name("{$locale}.")->middleware(["locale:{$locale}", 'coming-soon', CountVisit::class])->group($publicRoutes($locale));
}

// Link in an Instagram story's link sticker: counts the click and redirects to the article (InstaStory).
Route::get('s/{article}/{locale}', StoryLinkController::class)->whereNumber('article')->whereIn('locale', ['en', 'nl'])->name('story.link');

// Preview of an article (also drafts) as visitors will see it: signed link from the CMS / app.
Route::get('preview/{article}/{locale}', ArticlePreviewController::class)->whereNumber('article')->whereIn('locale', ['en', 'nl'])->middleware('signed')->name('article.preview');

Route::get('sitemap.xml', SitemapController::class)->middleware(['locale:en', 'coming-soon'])->name('sitemap');
// robots.txt as a route, so it can point search engines to the sitemap with the full (environment) URL.
Route::get('robots.txt', fn () => response(
    "User-agent: *\nDisallow: /admin\nAllow: /api/public/route-plan\nDisallow: /api/\n\nSitemap: ".route('sitemap')."\n", 200, ['Content-Type' => 'text/plain'],
));

// Tracking API. Privacy is enforced here on the server, never in the browser.
Route::prefix('api')->name('api.')->group(function () {
    Route::get('public/tracking', [TrackingController::class, 'publicIndex'])->middleware('throttle:60,1')->name('tracking.public');
    Route::get('public/route-plan', [RoutePlanController::class, 'index'])->middleware('throttle:30,1')->name('route-plan.public');
    Route::get('private/tracking', [TrackingController::class, 'privateIndex'])->middleware(['auth', 'can:see-live-tracking', 'throttle:120,1'])->name('tracking.private');
    Route::get('track', [TrackingController::class, 'track'])->middleware('throttle:240,1')->name('track');
    Route::post('tracking', [TrackingController::class, 'ingest'])->middleware('throttle:60,1')->name('tracking.ingest');

    // Android app (mobile/): sign in once, then sync with a bearer token. Admins only.
    Route::prefix('app')->name('app.')->group(function () {
        Route::get('version', [AppController::class, 'version'])->middleware('throttle:60,1')->name('version');
        Route::post('login', [AppController::class, 'login'])->middleware('throttle:10,1')->name('login');
        Route::middleware([AppTokenAuth::class, 'throttle:120,1'])->group(function () {
            Route::get('state', [AppController::class, 'show'])->name('state');
            Route::post('sync', [AppController::class, 'sync'])->name('sync');
            Route::post('photos', [AppController::class, 'photo'])->name('photos');
            Route::post('logout', [AppController::class, 'logout'])->name('logout');
        });
    });
});
