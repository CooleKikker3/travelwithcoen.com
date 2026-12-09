<?php

namespace App\Http\Controllers\Api;

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Enums\CountryStatus;
use App\Enums\DayType;
use App\Enums\EventType;
use App\Enums\Overnight;
use App\Http\Controllers\Controller;
use App\Models\AppPhoto;
use App\Models\AppToken;
use App\Models\Article;
use App\Models\BudgetExpense;
use App\Models\Country;
use App\Models\GalleryItem;
use App\Models\JourneyDay;
use App\Models\JourneyEvent;
use App\Models\Translation;
use App\Models\User;
use App\Services\AutoTranslation;
use App\Support\CountryLocator;
use App\Support\MediaStorage;
use App\Support\Polyline;
use App\Support\RouteGeometry;
use App\Support\Settings;
use App\Support\SiteVisits;
use App\Support\StoryBlocks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * API of the Android app (mobile/). The phone is leading: it keeps everything offline and sends its changes
 * when there is signal (sync); the server stores them as they are and answers with its current state.
 * Journey days are matched on their date, stories on the phone's id (articles.client_uuid).
 */
class AppController extends Controller
{
    /** Sign in with the admin e-mail and password; returns a token the phone keeps. */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if (! $user || ! $user->isAdmin() || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'E-mailadres of wachtwoord klopt niet.'], 422);
        }

        Log::info('App signed in', ['user' => $user->id, 'device' => $data['device'] ?? null]);

        return response()->json([
            'token' => AppToken::issue($user, $data['device'] ?? 'Android'),
            'name' => $user->name,
            'state' => $this->state(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->attributes->get('app_token')?->delete();

        return response()->json(['ok' => true]);
    }

    /** Everything the app shows: recent days, countries, stories written in the app. */
    public function show(): JsonResponse
    {
        return response()->json(['state' => $this->state()]);
    }

    /**
     * The phone's changes: {days: [...], stories: [...]}. Each item is saved on its own; one that is not
     * valid comes back in "rejected" with the reason, the rest is saved anyway.
     */
    public function sync(Request $request): JsonResponse
    {
        $saved = ['days' => [], 'stories' => [], 'deleted_days' => [], 'expenses' => [], 'notes' => []];
        $rejected = [];

        foreach ((array) $request->input('days', []) as $day) {
            $errors = $this->saveDay((array) $day);
            $errors ? $rejected[] = ['kind' => 'day', 'key' => $day['date'] ?? null, 'errors' => $errors] : $saved['days'][] = $day['date'];
        }
        foreach ((array) $request->input('stories', []) as $story) {
            $errors = $this->saveStory((array) $story);
            $errors ? $rejected[] = ['kind' => 'story', 'key' => $story['uuid'] ?? null, 'errors' => $errors] : $saved['stories'][] = $story['uuid'];
        }
        // Days deleted on the phone (a date that was changed on the phone again is sent in days instead).
        foreach (array_filter((array) $request->input('deleted_days', []), fn ($date) => is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) as $date) {
            JourneyDay::whereDate('date', $date)->get()->each->delete();
            $saved['deleted_days'][] = $date;
        }

        // Expenses of the private budget tracker (phone-made uuids), deleted ones, and the daily budget.
        foreach ((array) $request->input('expenses', []) as $expense) {
            $v = Validator::make((array) $expense, ['uuid' => ['required', 'uuid'], 'date' => ['required', 'date_format:Y-m-d'], 'amount' => ['required', 'numeric', 'between:-100000,100000'], 'note' => ['nullable', 'string', 'max:200']]);
            if ($v->fails()) {
                $rejected[] = ['kind' => 'expense', 'key' => $expense['uuid'] ?? null, 'errors' => $v->errors()->toArray()];

                continue;
            }
            BudgetExpense::updateOrCreate(['uuid' => $expense['uuid']], Arr::only($v->validated(), ['date', 'amount', 'note']));
            $saved['expenses'][] = $expense['uuid'];
        }
        BudgetExpense::whereIn('uuid', array_filter((array) $request->input('deleted_expenses', []), 'is_string'))->delete();
        if ($request->has('budget_daily') && (is_numeric($request->input('budget_daily')) || $request->input('budget_daily') === null)) {
            Settings::set(['budget_daily' => $request->input('budget_daily') === null ? null : round((float) $request->input('budget_daily'), 2)]);
        }
        // Private notes (journey events), matched on the phone's uuid; a location places them on the maps (admins only).
        foreach ((array) $request->input('notes', []) as $note) {
            $v = Validator::make((array) $note, ['uuid' => ['required', 'uuid'], 'occurred_at' => ['required', 'date'], 'type' => ['nullable', Rule::enum(EventType::class)], 'title' => ['required', 'string', 'max:150'], 'description' => ['nullable', 'string', 'max:10000'], 'latitude' => ['nullable', 'numeric', 'between:-90,90'], 'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude']]);
            if ($v->fails()) {
                $rejected[] = ['kind' => 'note', 'key' => $note['uuid'] ?? null, 'errors' => $v->errors()->toArray()];

                continue;
            }
            $data = $v->validated();
            $event = JourneyEvent::firstOrNew(['client_uuid' => $data['uuid']]);
            $event->fill([
                'occurred_at' => Carbon::parse($data['occurred_at']),
                'type' => $data['type'] ?? EventType::Other,
                'title' => ['nl' => $data['title']],
                'description' => ['nl' => $data['description'] ?? null],
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'is_public' => false,
                'country_id' => isset($data['latitude']) ? (app(CountryLocator::class)->locate((float) $data['latitude'], (float) $data['longitude']) ?? $event->country_id) : $event->country_id,
            ])->save();
            $saved['notes'][] = $data['uuid'];
        }
        JourneyEvent::whereIn('client_uuid', array_filter((array) $request->input('deleted_notes', []), 'is_string'))->delete();
        // Translations approved (with the English as edited on the phone, plain texts only) or skipped.
        foreach ((array) $request->input('translations', []) as $action) {
            $translation = Translation::where('status', 'ready')->find($action['id'] ?? 0);
            if (! $translation) {
                continue;
            }
            if (($action['action'] ?? null) === 'approve') {
                app(AutoTranslation::class)->approve($translation, ! $translation->isHtml() && is_string($action['english'] ?? null) && trim($action['english']) !== '' ? $action['english'] : null);
            } elseif (($action['action'] ?? null) === 'skip') {
                $translation->delete();
            }
        }

        return response()->json(['saved' => $saved, 'rejected' => $rejected, 'state' => $this->state()]);
    }

    /** Latest app version for the update check (public: the app also asks before signing in). */
    public function version(): JsonResponse
    {
        $path = Settings::get('app_apk');

        return response()->json([
            'version' => Settings::get('app_version'),
            'code' => (int) Settings::get('app_version_code'),
            'url' => $path ? MediaStorage::url($path) : null,
            'notes' => Settings::get('app_notes'),
        ]);
    }

    /** @return array<string, string[]> validation errors, empty when saved */
    private function saveDay(array $input): array
    {
        $validator = Validator::make($input, [
            'date' => ['required', 'date_format:Y-m-d'],
            'type' => ['required', Rule::enum(DayType::class)],
            'started_at' => ['nullable', 'date'],
            'ended_at' => ['nullable', 'date'],
            'start_location' => ['nullable', 'string', 'max:150'],
            'end_location' => ['nullable', 'string', 'max:150'],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'overnight' => ['nullable', Rule::enum(Overnight::class)],
            'distance_km' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $validator->after(function ($validator) use ($input) {
            if (filled($input['started_at'] ?? null) && filled($input['ended_at'] ?? null) && strtotime($input['ended_at']) <= strtotime($input['started_at'])) {
                $validator->errors()->add('ended_at', 'Aankomst moet na vertrek liggen.');
            }
        });
        if ($validator->fails()) {
            return $validator->errors()->toArray();
        }

        $data = $validator->validated();
        $time = fn (?string $value) => filled($value) ? Carbon::parse($value)->utc() : null;
        // Matched on the date (stored as a datetime by the date cast, so not with firstOrNew).
        $day = JourneyDay::whereDate('date', $data['date'])->first() ?? new JourneyDay(['date' => $data['date']]);
        $day->fill([
            'type' => $data['type'],
            'started_at' => $time($data['started_at'] ?? null),
            'ended_at' => $time($data['ended_at'] ?? null),
            'start_location' => $data['start_location'] ?? null,
            'end_location' => $data['end_location'] ?? null,
            'country_id' => $data['country_id'] ?? null,
            'overnight' => $data['overnight'] ?? null,
            'distance_km' => $data['distance_km'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);
        // Walking time follows the times, unless they did not change.
        if ($day->started_at && $day->ended_at && (! $day->walking_minutes || $day->isDirty(['started_at', 'ended_at']))) {
            $day->walking_minutes = (int) $day->started_at->diffInMinutes($day->ended_at);
        }
        $day->save();

        return [];
    }

    /**
     * A story from the phone (new or changed): title, summary, type, cover, blocks and whether it is online.
     * Photo blocks and the cover may name a photo uploaded from the phone (uuid); such a story waits until
     * the photo is there (the app uploads photos first).
     */
    private function saveStory(array $input): array
    {
        $validator = Validator::make($input, [
            'uuid' => ['required', 'uuid'],
            'title' => ['required', 'string', 'max:200'],
            'excerpt' => ['nullable', 'string', 'max:400'],
            'type' => ['nullable', Rule::enum(ArticleType::class)],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'published' => ['boolean'],
            'cover' => ['nullable', 'array'],
            'cover.photo' => ['nullable', 'uuid'],
            'cover.path' => ['nullable', 'string', 'max:255'],
            'blocks' => ['present', 'array', 'max:300'],
            'blocks.*.type' => ['required', 'in:text,heading,photo,raw'],
        ]);
        if ($validator->fails()) {
            return $validator->errors()->toArray();
        }

        $data = ['blocks' => $input['blocks']] + $validator->validated(); // validated() would keep only blocks.*.type
        $paths = AppPhoto::whereIn('uuid', collect($data['blocks'])->pluck('photo')->push($data['cover']['photo'] ?? null)->filter()->all())->pluck('path', 'uuid');
        $missing = collect($data['blocks'])->pluck('photo')->push($data['cover']['photo'] ?? null)->filter()->reject(fn ($uuid) => $paths->has($uuid));
        if ($missing->isNotEmpty()) {
            return ['photos' => ['Er zijn nog foto\'s niet geüpload.']];
        }

        $article = Article::firstOrNew(['client_uuid' => $data['uuid']]);
        $cover = filled($data['cover']['photo'] ?? null) ? $paths[$data['cover']['photo']] : ($data['cover']['path'] ?? null);
        $article->fill([
            'title' => [...($article->title ?? []), 'nl' => $data['title']],
            'excerpt' => [...($article->excerpt ?? []), 'nl' => $data['excerpt'] ?? null],
            'body' => [...($article->body ?? []), 'nl' => StoryBlocks::toHtml($data['blocks'], fn (string $uuid) => $paths[$uuid] ?? null)],
            'cover_image' => $cover,
            'type' => $data['type'] ?? $article->type ?? ArticleType::Diary,
            'journey_day_id' => filled($data['date'] ?? null) ? JourneyDay::whereDate('date', $data['date'])->value('id') : $article->journey_day_id,
        ]);
        $published = (bool) ($data['published'] ?? false);
        $article->status = $published ? ArticleStatus::Published : ArticleStatus::Draft;
        if ($published && ! $article->published_at) {
            $article->published_at = now();
        }
        if (! $article->exists) {
            $article->country_id = $article->type === ArticleType::Diary ? Country::where('status', CountryStatus::Current)->value('id') : null;
        }
        $article->save();

        return [];
    }

    /**
     * A photo from the phone (already resized and without location data, see app.js). For a story it waits in
     * articles/images until the story names it; for a day it goes straight to the gallery, linked to that day
     * (public only after the tracking delay, like the sleeping-spot photo).
     */
    public function photo(Request $request): JsonResponse
    {
        $data = $request->validate([
            'uuid' => ['required', 'uuid'],
            'photo' => ['required', 'image', 'max:20480'],
            'for' => ['required', 'in:story,day'],
            'date' => ['nullable', 'required_if:for,day', 'date_format:Y-m-d'],
            'caption' => ['nullable', 'string', 'max:300'],
        ]);

        if ($existing = AppPhoto::where('uuid', $data['uuid'])->first()) {
            return response()->json(['uuid' => $existing->uuid, 'path' => $existing->path, 'url' => MediaStorage::url($existing->path)]);
        }

        $path = MediaStorage::disk()->putFileAs($data['for'] === 'day' ? 'gallery' : 'articles/images', $request->file('photo'), Str::ulid().'.jpg');
        $item = null;
        if ($data['for'] === 'day') {
            $day = JourneyDay::whereDate('date', $data['date'])->first();
            $item = GalleryItem::create([
                'path' => $path,
                'source' => 'upload',
                'journey_day_id' => $day?->id,
                'country_id' => $day?->country_id,
                'taken_at' => $day?->ended_at ?? $day?->started_at ?? Carbon::parse($data['date'].' 12:00'),
                'caption' => filled($data['caption'] ?? null) ? ['nl' => $data['caption']] : null,
                'is_public' => true,
            ]);
        }
        $photo = AppPhoto::create(['uuid' => $data['uuid'], 'path' => $path, 'gallery_item_id' => $item?->id]);

        return response()->json(['uuid' => $photo->uuid, 'path' => $path, 'url' => MediaStorage::url($path)]);
    }

    private function state(): array
    {
        App::setLocale('nl');
        $trackedKm = $this->trackedKm();

        return [
            'server_time' => now()->toIso8601String(),
            // Every date the server knows, so the phone can drop days deleted in the CMS (also older than the list below).
            'day_dates' => JourneyDay::orderBy('date')->pluck('date')->map(fn ($date) => $date->toDateString())->values(),
            'days' => JourneyDay::query()->select('journey_days.*')->withNumber()->with(['gallery' => fn ($q) => $q->where('kind', 'image')->orderBy('taken_at')])->latest('date')->limit(120)->get()
                ->map(fn (JourneyDay $day) => [
                    'date' => $day->date->toDateString(),
                    'number' => $day->number(),
                    'type' => $day->type->value,
                    'started_at' => $day->started_at?->toIso8601String(),
                    'ended_at' => $day->ended_at?->toIso8601String(),
                    'start_location' => $day->start_location,
                    'end_location' => $day->end_location,
                    'country_id' => $day->country_id,
                    'overnight' => $day->overnight?->value,
                    'distance_km' => $day->distance_km,
                    'notes' => $day->notes,
                    'tracked_km' => $trackedKm[$day->date->toDateString()] ?? null,
                    'photos' => $day->gallery->map(fn (GalleryItem $item) => ['path' => $item->path, 'url' => MediaStorage::url($item->path), 'caption' => $item->translate('caption', 'nl')])->values(),
                ])->values(),
            // All recent stories, editable on the phone as blocks (StoryBlocks); every story gets a phone id once.
            'stories' => Article::with('journeyDay')->latest('updated_at')->limit(60)->get()
                ->each(fn (Article $article) => $article->client_uuid ?: $article->forceFill(['client_uuid' => (string) Str::uuid()])->saveQuietly())
                ->map(fn (Article $article) => [
                    'uuid' => $article->client_uuid,
                    'title' => $article->translate('title', 'nl'),
                    'excerpt' => $article->translate('excerpt', 'nl', fallback: false),
                    'type' => $article->type->value,
                    'published' => $article->status === ArticleStatus::Published,
                    'published_at' => $article->published_at?->toIso8601String(),
                    'date' => $article->journeyDay?->date->toDateString(),
                    'cover' => $article->cover_image ? ['path' => $article->cover_image, 'url' => MediaStorage::url($article->cover_image)] : null,
                    'blocks' => StoryBlocks::fromHtml($article->translate('body', 'nl')),
                    'url' => $article->status === ArticleStatus::Published ? $article->url('nl') : null,
                    'insta_url' => url('/admin/insta-story?article='.$article->id),
                    'preview_url' => $article->previewUrl(),
                    'updated_at' => $article->updated_at->toIso8601String(),
                ])->values(),
            'countries' => Country::orderBy('sort_order')->get()
                ->map(fn (Country $country) => ['id' => $country->id, 'name' => $country->translate('name', 'nl'), 'flag' => $country->flag()])->values(),
            'current_country_id' => Country::where('status', CountryStatus::Current)->value('id'),
            'overnight' => collect(Overnight::cases())->map(fn (Overnight $o) => ['value' => $o->value, 'label' => $o->getLabel()])->values(),
            'translations' => Translation::where('status', 'ready')->orderBy('id')->limit(60)->get()->map(fn (Translation $t) => [
                'id' => $t->id, 'item' => $t->itemLabel(), 'field' => $t->fieldLabel(), 'html' => $t->isHtml(),
                'source' => $t->isHtml() ? Str::limit(trim(strip_tags(str_replace('</p>', "</p>\n", (string) $t->source))), 1500) : $t->source,
                'english' => $t->isHtml() ? Str::limit(trim(strip_tags(str_replace('</p>', "</p>\n", (string) $t->suggestion))), 1500) : $t->suggestion,
            ])->values(),
            'budget' => $this->budget(),
            // Private notes (journey events); every note gets a phone id once.
            'notes' => JourneyEvent::latest('occurred_at')->limit(100)->get()
                ->each(fn (JourneyEvent $event) => $event->client_uuid ?: $event->forceFill(['client_uuid' => (string) Str::uuid()])->saveQuietly())
                ->map(fn (JourneyEvent $event) => [
                    'uuid' => $event->client_uuid,
                    'occurred_at' => $event->occurred_at->toIso8601String(),
                    'type' => $event->type?->value,
                    'title' => $event->translate('title', 'nl'),
                    'description' => $event->translate('description', 'nl', fallback: false),
                    'latitude' => $event->latitude,
                    'longitude' => $event->longitude,
                ])->values(),
            'note_uuids' => JourneyEvent::whereNotNull('client_uuid')->pluck('client_uuid')->values(),
            'event_types' => collect(EventType::cases())->map(fn (EventType $t) => ['value' => $t->value, 'label' => $t->getLabel()])->values(),
            // Own visitor counter (Statistieken page), just the totals.
            'visitors' => ['today' => SiteVisits::totals(today()->toDateString()), 'week' => SiteVisits::totals(today()->subDays(6)->toDateString())],
            'day_types' => collect(DayType::cases())->map(fn (DayType $t) => ['value' => $t->value, 'label' => $t->getLabel()])->values(),
        ];
    }

    /** Km per day according to the GPS track (walked_lines level 3, ~40 m detail), date => km. */
    private function trackedKm(): array
    {
        $km = [];
        foreach (DB::table('walked_lines')->where('level', 3)->where('day', '>=', now()->subDays(130)->toDateString())->get(['day', 'line']) as $row) {
            $points = Polyline::decode($row->line);
            $sum = 0.0;
            for ($i = 1; $i < count($points); $i++) {
                $sum += RouteGeometry::haversine($points[$i - 1], $points[$i]);
            }
            $date = substr((string) $row->day, 0, 10);
            $km[$date] = round(($km[$date] ?? 0) + $sum, 1);
        }

        return $km;
    }

    /**
     * Private budget: the allowance so far (days since the first journey day, or the first expense, times the daily
     * budget) against what was spent, per day for the chart, plus the latest expenses.
     */
    private function budget(): array
    {
        $daily = Settings::get('budget_daily');
        $perDay = BudgetExpense::selectRaw('date(date) as d, sum(amount) as total')->groupBy('d')->orderBy('d')->pluck('total', 'd');
        $first = JourneyDay::min('date') ?? $perDay->keys()->first();
        $start = $first ? Carbon::parse($first)->startOfDay() : today();
        $series = [];
        $spent = 0.0;
        $outside = (float) $perDay->filter(fn ($total, $d) => $d < $start->toDateString())->sum(); // spent before day 1
        $spent += $outside;
        for ($day = $start->copy(); $day->lte(today()); $day->addDay()) {
            $spent += (float) ($perDay[$day->toDateString()] ?? 0);
            $series[] = [$day->toDateString(), round($spent, 2)];
        }
        $spent += (float) $perDay->filter(fn ($total, $d) => $d > today()->toDateString())->sum();

        return [
            'daily' => $daily === null ? null : (float) $daily,
            'start' => $start->toDateString(),
            'days' => count($series),
            'spent' => round($spent, 2),
            'series' => $series,
            'expenses' => BudgetExpense::latest('date')->latest('id')->limit(150)->get()
                ->map(fn (BudgetExpense $e) => ['uuid' => $e->uuid, 'date' => $e->date->toDateString(), 'amount' => (float) $e->amount, 'note' => $e->note])->values(),
        ];
    }
}
