<?php

use App\Models\Article;
use App\Models\CountryRoute;
use App\Models\EquipmentItem;
use App\Models\Faq;
use App\Models\GalleryItem;
use App\Models\TrackingPoint;
use App\Services\AutoTranslation;
use App\Services\GarminMapShare;
use App\Services\TrackingRecorder;
use App\Services\YouTubeSync;
use App\Support\CountryLocator;
use App\Support\MediaStorage;
use App\Support\Settings;
use App\Support\TestData;
use App\Support\WalkedTrack;
use Aws\S3\Exception\S3Exception;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pull new videos from the configured YouTube channel (needs the scheduler: `php artisan schedule:work` locally, cron in production).
Artisan::command('youtube:sync', function (YouTubeSync $sync) {
    $this->info($sync->sync().' new videos added.');
})->purpose('Sync videos from the configured YouTube channel');

Schedule::command('youtube:sync')->hourly()->withoutOverlapping();

// Check the media storage (local disk or R2): write, read, public URL, delete a small test file.
Artisan::command('media:check', function () {
    $disk = MediaStorage::diskName();
    $path = 'healthcheck/'.Str::random(8).'.txt';
    $this->info("Media disk: {$disk}");

    try {
        MediaStorage::disk()->put($path, 'ok');
        $this->line('Write: ok');
        $this->line('Read: '.(MediaStorage::disk()->get($path) === 'ok' ? 'ok' : 'FAILED'));
        $url = MediaStorage::url($path);
        $public = rescue(fn () => Http::timeout(15)->get($url)->body() === 'ok', false, report: false);
        $this->line("Public URL: {$url} → ".($public ? 'ok' : 'not reachable (check R2_URL / public access)'));
        MediaStorage::disk()->delete($path);
        $this->line('Delete: ok');
    } catch (Throwable $e) {
        $this->error('Failed: '.$e->getMessage());

        return 1;
    }
})->purpose('Check that the media storage (local or Cloudflare R2) works');

// Add upload metadata to gallery files that were stored in R2 before metadata existed.
Artisan::command('media:describe', function () {
    $items = GalleryItem::whereNotNull('path')->get();
    $items->each(fn ($item) => MediaStorage::describe($item->path, $item->storageMetadata()));
    $this->info($items->count().' files described on disk "'.MediaStorage::diskName().'".');
})->purpose('Write upload metadata onto existing media files in R2');

// The CMS loads existing uploads in the browser for their preview; R2 must allow that (CORS),
// otherwise image fields keep showing "Loading". Run again after adding a domain.
Artisan::command('media:cors {origins?* : Extra allowed origins, e.g. https://travelwithcoen.com}', function () {
    $disk = MediaStorage::disk();
    if (! method_exists($disk, 'getClient')) {
        return $this->warn('Media are stored locally: no CORS needed.');
    }

    $origins = array_values(array_unique([config('app.url'), 'http://localhost:8000', 'http://127.0.0.1:8000', ...$this->argument('origins')]));
    $rule = ['AllowedOrigins' => $origins, 'AllowedMethods' => ['GET', 'HEAD'], 'AllowedHeaders' => ['*'], 'MaxAgeSeconds' => 3600];

    try {
        $disk->getClient()->putBucketCors([
            'Bucket' => config('filesystems.disks.r2.bucket'),
            'CORSConfiguration' => ['CORSRules' => [$rule]],
        ]);
    } catch (S3Exception $e) {
        // The usual R2 token (Object Read & Write) may not change bucket settings: set it in the dashboard.
        $this->warn('Not allowed with this R2 token ('.$e->getAwsErrorCode().'). In Cloudflare: R2 > bucket > Settings > CORS policy, paste:');

        return $this->line(json_encode([$rule], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
    $this->info('R2 allows the CMS to load media from: '.implode(', ', $origins));
})->purpose('Allow the site (CMS previews) to load media from the R2 bucket');

// Files removed or replaced on the site stay in storage; this deletes the ones nothing refers to any more.
// Only files older than a week: time to undo mistakes, and uploads that were never saved are cleaned up too.
Artisan::command('media:prune {--dry-run : Only list what would be deleted} {--days=7}', function () {
    $disk = MediaStorage::disk();
    $cutoff = now()->subDays((int) $this->option('days'))->getTimestamp();

    $used = collect([
        ...GalleryItem::whereNotNull('path')->pluck('path'),
        ...Article::whereNotNull('cover_image')->pluck('cover_image'),
        ...EquipmentItem::whereNotNull('cover_image')->pluck('cover_image'),
        ...\App\Models\GearReview::whereNotNull('photo')->pluck('photo'),
        Settings::get('home_image'),
        Settings::get('about_image'),
        Settings::get('gear_image'),
        Settings::get('gear_cover_image'),
        ...EquipmentItem::whereNotNull('product_image')->pluck('product_image'),
        ...array_values(Settings::get('home_image_variants') ?? []),
    ])->filter()->flip();
    // Images placed in article text are referenced inside the (JSON) body.
    $bodies = Article::pluck('body')->merge(EquipmentItem::pluck('body'))->merge(Faq::pluck('answer'))->map(fn ($body) => json_encode($body, JSON_UNESCAPED_SLASHES))->join("\n");

    $orphans = collect(['articles/images', 'articles/covers', 'equipment/covers', 'equipment/products', 'equipment/images', 'equipment/reviews', 'faq/images', 'gallery', 'site'])
        ->flatMap(fn ($directory) => $disk->allFiles($directory))
        ->reject(fn ($path) => $used->has($path) || str_contains($bodies, $path))
        ->filter(fn ($path) => $disk->lastModified($path) < $cutoff)
        ->values();

    foreach ($orphans as $path) {
        $this->line(($this->option('dry-run') ? 'Would delete: ' : 'Deleted: ').$path);
    }
    if (! $this->option('dry-run')) {
        $disk->delete($orphans->all());
        Log::info('Unused media deleted', ['files' => $orphans->all()]);
    }
    $this->info($orphans->count().' unused file(s)'.($this->option('dry-run') ? ' found.' : ' deleted.'));
})->purpose('Delete media files that are no longer used anywhere on the site');

Schedule::command('media:prune')->weeklyOn(1, '04:00')->withoutOverlapping();

// Weekly copy of the database to R2, off the server (only the newest copy is kept; see DatabaseBackup).
Artisan::command('backup:r2', function () {
    if ((config('filesystems.disks.'.MediaStorage::diskName().'.driver')) !== 's3') {
        $this->error('R2 is not enabled: a backup on the public disk would be visible to everyone.');

        return 1;
    }
    $path = \App\Support\DatabaseBackup::store(MediaStorage::disk());
    Log::info('Database backup stored in R2', ['path' => $path]);
    $this->info('Backup stored: '.$path);
})->purpose('Put an encrypted copy of the database in R2 and remove the older copy');

Schedule::command('backup:r2')->weeklyOn(0, '03:30')->withoutOverlapping();

Artisan::command('backup:from-r2 {target : Where to write the SQLite file}', function () {
    $path = \App\Support\DatabaseBackup::restoreTo(MediaStorage::disk(), $this->argument('target'));
    $this->info('Restored '.$path.' to '.$this->argument('target'));
})->purpose('Download the newest database backup from R2 and decrypt it to a file');

// Assign every route point and GPS point to the country it lies in (CountryLocator); run after adding a country.
Artisan::command('geo:countries', function () {
    $locator = app(CountryLocator::class);

    CountryRoute::withoutGlobalScope(CountryRoute::PUBLISHED)->with('points')->get()->each(fn ($route) => $route->replacePoints(
        $route->points->map(fn ($p) => ['lat' => (float) $p->latitude, 'lng' => (float) $p->longitude, 'ele' => $p->elevation, 'time' => $p->recorded_at])->all()
    ));

    $points = TrackingPoint::orderBy('recorded_at')->get(['id', 'latitude', 'longitude', 'country_id']);
    $countries = $locator->locateAll($points->map(fn ($p) => [(float) $p->latitude, (float) $p->longitude])->all(), $points->first()?->country_id);
    $points->each(fn ($p, $i) => $p->country_id === $countries[$i] ?: TrackingPoint::whereKey($p->id)->update(['country_id' => $countries[$i]]));
    app(TrackingRecorder::class)->updateCurrentCountry();
    WalkedTrack::rebuildAll(); // their countries may have changed

    $this->info(CountryRoute::count().' route pieces and '.$points->count().' GPS points assigned to countries.');
})->purpose('Assign route and GPS points to the country they lie in');
Schedule::command('geo:countries')->weeklyOn(1, '04:30')->withoutOverlapping();

// Files uploaded before every R2 write got a cache lifetime (config/filesystems.php): add it, keeping their metadata.
Artisan::command('media:cache-headers', function () {
    $disk = MediaStorage::disk();
    if (! method_exists($disk, 'getClient')) {
        return $this->warn('Media are stored locally: nothing to do.');
    }
    $client = $disk->getClient();
    $bucket = config('filesystems.disks.r2.bucket');
    $fixed = 0;

    foreach (['articles/images', 'articles/covers', 'equipment/covers', 'equipment/products', 'equipment/images', 'equipment/reviews', 'faq/images', 'gallery', 'site'] as $directory) {
        foreach ($disk->allFiles($directory) as $path) {
            $head = $client->headObject(['Bucket' => $bucket, 'Key' => $path]);
            if (str_contains((string) ($head['CacheControl'] ?? ''), 'max-age')) {
                continue;
            }
            $client->copyObject([
                'Bucket' => $bucket,
                'Key' => $path,
                'CopySource' => $bucket.'/'.str_replace('%2F', '/', rawurlencode($path)),
                'MetadataDirective' => 'REPLACE',
                'Metadata' => $head['Metadata'] ?? [],
                'ContentType' => $head['ContentType'] ?? 'application/octet-stream',
                'CacheControl' => 'public, max-age=31536000, immutable',
            ]);
            $fixed++;
        }
    }

    $this->info("{$fixed} file(s) given a cache lifetime of one year.");
})->purpose('Give existing media files in R2 a long browser cache lifetime');

// Garmin inReach: new positions from the MapShare feed (GARMIN_MAPSHARE_URL). The device sends every 10 min or more.
Artisan::command('garmin:sync', function () {
    if (blank(config('travel.garmin.mapshare_url'))) {
        return $this->warn('No GARMIN_MAPSHARE_URL set.');
    }
    $this->info(app(GarminMapShare::class)->sync().' new position(s) from Garmin.');
})->purpose('Fetch new Garmin inReach positions from MapShare');
Schedule::command('garmin:sync')->everyTenMinutes()->withoutOverlapping();

// Dutch texts → English suggestions, to check on the "Vertalingen" page (App\Services\AutoTranslation).
Artisan::command('translations:run', function () {
    $this->info(app(AutoTranslation::class)->run().' texts translated.');
})->purpose('Translate the queued Dutch texts to English (to be checked in the admin)');

Artisan::command('translations:queue-missing', function () {
    $this->info(app(AutoTranslation::class)->queueMissing().' texts queued for translation.');
})->purpose('Queue all Dutch texts that have no English yet');

Schedule::command('translations:run')->everyMinute()->withoutOverlapping();

// Test data for trying out and performance checks (see App\Support\TestData). Never on the live site.
Artisan::command('testdata:add {days=60 : Number of journey days} {--interval=10 : Minutes between GPS points (e.g. 0.5)}', function () {
    if (app()->isProduction() && ! $this->confirm('This is the live site. Add test data anyway?')) {
        return;
    }
    ['days' => $days, 'points' => $points] = app(TestData::class)->add((int) $this->argument('days'), max(0.1, (float) $this->option('interval')));
    $this->info("{$days} test days with {$points} GPS points added. Remove with: php artisan testdata:remove");
})->purpose('Add test journey days with GPS points (Lisse → Istanbul)');

Artisan::command('testdata:remove', function () {
    ['days' => $days, 'points' => $points] = app(TestData::class)->remove();
    $this->info("{$days} test days and {$points} GPS points removed.");
})->purpose('Remove all test journey days and GPS points');

// The walked route by level of detail (walked_lines) is kept up to date automatically; this rebuilds it all.
Artisan::command('track:rebuild', function () {
    $this->info(WalkedTrack::rebuildAll().' day(s) of walked route rebuilt.');
})->purpose('Rebuild the stored walked route (all levels of detail)');

// Publishes a new version of the Android app (mobile/): uploads the APK and sets the version the app compares
// with its own (it then offers the update). Same as "Android-app > Nieuwe versie uploaden" in the CMS.
Artisan::command('app:release {apk : Path to the signed APK} {version : e.g. 0.1.0} {code : versionCode from build.gradle} {--notes= : What is new}', function () {
    if (! is_file($apk = $this->argument('apk'))) {
        $this->error('File not found: '.$apk);

        return 1;
    }
    if ((int) $this->argument('code') <= (int) Settings::get('app_version_code')) {
        $this->error('The code must be higher than the current one ('.Settings::get('app_version_code').').');

        return 1;
    }

    $path = 'app/travelwithcoen-'.$this->argument('version').'-'.Str::random(6).'.apk';
    MediaStorage::disk()->put($path, file_get_contents($apk));
    Settings::set([
        'app_apk' => $path,
        'app_version' => $this->argument('version'),
        'app_version_code' => (int) $this->argument('code'),
        'app_notes' => $this->option('notes'),
    ]);
    $this->info('Version '.$this->argument('version').' published: '.MediaStorage::url($path));
})->purpose('Publish a new version of the Android app');
