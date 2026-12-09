<?php

namespace App\Http\Controllers\Api;

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Enums\CountryStatus;
use App\Enums\DayType;
use App\Enums\Overnight;
use App\Http\Controllers\Controller;
use App\Models\AppToken;
use App\Models\Article;
use App\Models\Country;
use App\Models\JourneyDay;
use App\Models\User;
use App\Support\MediaStorage;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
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
        $saved = ['days' => [], 'stories' => []];
        $rejected = [];

        foreach ((array) $request->input('days', []) as $day) {
            $errors = $this->saveDay((array) $day);
            $errors ? $rejected[] = ['kind' => 'day', 'key' => $day['date'] ?? null, 'errors' => $errors] : $saved['days'][] = $day['date'];
        }
        foreach ((array) $request->input('stories', []) as $story) {
            $errors = $this->saveStory((array) $story);
            $errors ? $rejected[] = ['kind' => 'story', 'key' => $story['uuid'] ?? null, 'errors' => $errors] : $saved['stories'][] = $story['uuid'];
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

    /** A story written in the app becomes a draft diary story; once published in the CMS the phone can no longer change it. */
    private function saveStory(array $input): array
    {
        $validator = Validator::make($input, [
            'uuid' => ['required', 'uuid'],
            'title' => ['required', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:50000'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        if ($validator->fails()) {
            return $validator->errors()->toArray();
        }

        $data = $validator->validated();
        $article = Article::firstOrNew(['client_uuid' => $data['uuid']]);
        if ($article->exists && $article->status !== ArticleStatus::Draft) {
            return ['status' => ['Dit verhaal is al gepubliceerd; pas het aan in het beheer.']];
        }

        $paragraphs = collect(preg_split('/\R\s*\R/', trim($data['body'] ?? '')))->filter()
            ->map(fn (string $p) => '<p>'.nl2br(e(trim($p)), false).'</p>')->join('');
        $article->fill([
            'title' => ['nl' => $data['title']],
            'body' => ['nl' => $paragraphs ?: '<p></p>'],
            'journey_day_id' => filled($data['date'] ?? null) ? JourneyDay::whereDate('date', $data['date'])->value('id') : $article->journey_day_id,
        ]);
        if (! $article->exists) {
            $article->fill([
                'type' => ArticleType::Diary,
                'status' => ArticleStatus::Draft,
                'country_id' => Country::where('status', CountryStatus::Current)->value('id'),
            ]);
        }
        $article->save();

        return [];
    }

    private function state(): array
    {
        App::setLocale('nl');

        return [
            'server_time' => now()->toIso8601String(),
            'days' => JourneyDay::query()->select('journey_days.*')->withNumber()->latest('date')->limit(120)->get()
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
                ])->values(),
            'stories' => Article::whereNotNull('client_uuid')->latest()->limit(50)->get()
                ->map(fn (Article $article) => [
                    'uuid' => $article->client_uuid,
                    'title' => $article->translate('title', 'nl'),
                    'published' => $article->status === ArticleStatus::Published,
                ])->values(),
            'countries' => Country::orderBy('sort_order')->get()
                ->map(fn (Country $country) => ['id' => $country->id, 'name' => $country->translate('name', 'nl'), 'flag' => $country->flag()])->values(),
            'current_country_id' => Country::where('status', CountryStatus::Current)->value('id'),
            'overnight' => collect(Overnight::cases())->map(fn (Overnight $o) => ['value' => $o->value, 'label' => $o->getLabel()])->values(),
            'day_types' => collect(DayType::cases())->map(fn (DayType $t) => ['value' => $t->value, 'label' => $t->getLabel()])->values(),
        ];
    }
}
