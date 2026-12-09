<?php

namespace App\Models\Concerns;

use App\Services\AutoTranslation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Stores translatable fields as JSON objects keyed by locale ({"en": "...", "nl": "..."}).
 *
 * Models define:
 *  - $translatable: the translatable attributes
 *  - $slugSource:   the attribute a missing slug is generated from
 *  - $mainLocale:   optional, the language the content is written in first (default: the site's default locale)
 *  - $autoTranslate: optional, fields translated automatically from Dutch (App\Services\AutoTranslation)
 */
trait HasTranslations
{
    public function initializeHasTranslations(): void
    {
        $this->mergeCasts(array_fill_keys($this->translatable, 'array') + ($this->keepsOldSlugs() ? ['old_slugs' => 'array'] : []));
    }

    public static function bootHasTranslations(): void
    {
        static::saving(fn ($model) => $model->fillMissingSlugs());
        // No return value: a listener returning false would stop the model's other saved/deleted listeners.
        static::saved(function ($model): void {
            if ($model->autoTranslateFields()) {
                app(AutoTranslation::class)->queueModel($model);
            }
        });
        static::deleted(function ($model): void {
            if ($model->autoTranslateFields()) {
                app(AutoTranslation::class)->forget($model);
            }
        });
    }

    /** @return list<string> fields translated automatically from Dutch to English */
    public function autoTranslateFields(): array
    {
        return property_exists($this, 'autoTranslate') ? $this->autoTranslate : [];
    }

    /**
     * The value in the given locale; when it is empty, the value in the main language, then in any other language.
     */
    public function translate(string $attribute, ?string $locale = null, bool $fallback = true): ?string
    {
        $values = $this->getAttribute($attribute) ?? [];
        $locales = $fallback ? [$locale ?? app()->getLocale(), ...$this->fallbackLocales()] : [$locale ?? app()->getLocale()];

        foreach ($locales as $candidate) {
            if (! static::isEmptyText($values[$candidate] ?? null)) {
                return $values[$candidate];
            }
        }

        return null;
    }

    /** The language the content was written in: the main language if filled, otherwise the first filled one. */
    public function originalLocale(): string
    {
        return collect($this->fallbackLocales())->first(fn (string $locale) => $this->isTranslated($locale)) ?? $this->fallbackLocales()[0];
    }

    /** @return list<string> main language first, then the site default, then the rest */
    protected function fallbackLocales(): array
    {
        $main = property_exists($this, 'mainLocale') ? $this->mainLocale : config('app.fallback_locale');

        return array_values(array_unique([$main, config('app.fallback_locale'), ...array_keys(config('travel.locales'))]));
    }

    /**
     * Whether the model has its own (non-fallback) content in the given locale.
     */
    /** Empty, or only empty paragraphs/line breaks (the rich text editor saves an empty tab as "<p></p>"). */
    public static function isEmptyText(mixed $value): bool
    {
        return ! is_string($value) || preg_replace('/<\/?(p|br)\b[^>]*>|&nbsp;|\s/iu', '', $value) === '';
    }

    public function isTranslated(string $locale): bool
    {
        return filled($this->translate($this->slugSource, $locale, fallback: false));
    }

    /** Also finds a model by a slug it had before (old_slugs), so old links can redirect (301) to the current one. */
    public function scopeWhereSlug(Builder $query, string $slug, string $locale): Builder
    {
        if (! $this->keepsOldSlugs()) {
            return $query->where("slug->{$locale}", $slug);
        }

        // Slugs only contain a-z, 0-9 and "-": safe inside LIKE. Works on SQLite and MySQL alike.
        return $query->where(fn (Builder $query) => $query->where("slug->{$locale}", $slug)
            ->orWhere("old_slugs->{$locale}", 'like', '%"'.$slug.'"%'));
    }

    /** Models with their own page in every language (translatable slug) remember their previous slugs. */
    protected function keepsOldSlugs(): bool
    {
        return in_array('slug', $this->translatable, true);
    }

    /** Fill missing slugs and give translated languages their own slug (also used by the old_slugs migration). */
    public function refreshSlugs(): void
    {
        $this->fillMissingSlugs();
    }

    protected function fillMissingSlugs(): void
    {
        // Models without their own page (e.g. route pieces) have no slug.
        if (! property_exists($this, 'slugSource')) {
            return;
        }

        $slugs = $this->slug ?? [];
        $original = $this->originalLocale();

        foreach (array_keys(config('travel.locales')) as $locale) {
            $source = $this->translate($this->slugSource, $locale);

            // A language that got its own text, but still has the slug made from the original language (e.g. an English
            // story on /preparation/de-website-is-live): give it its own slug and keep the old one for a 301 redirect.
            $own = $this->translate($this->slugSource, $locale, fallback: false);
            if ($this->keepsOldSlugs() && $locale !== $original && filled($own) && filled($slugs[$locale] ?? null)
                && $slugs[$locale] === ($slugs[$original] ?? null) && Str::slug($own) !== '' && ! str_starts_with($slugs[$locale], Str::slug($own))) {
                $old = $this->old_slugs ?? [];
                $old[$locale] = array_values(array_unique([...($old[$locale] ?? []), $slugs[$locale]]));
                $this->old_slugs = $old;
                $slugs[$locale] = $this->uniqueSlug(Str::slug($own), $locale);

                continue;
            }

            if (blank($slugs[$locale] ?? null) && filled($source)) {
                $slugs[$locale] = $this->uniqueSlug(Str::slug($source), $locale);
            }
        }

        $this->slug = $slugs;
    }

    protected function uniqueSlug(string $base, string $locale): string
    {
        $slug = $base;

        for ($i = 2; static::whereSlug($slug, $locale)->whereKeyNot($this->getKey())->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
