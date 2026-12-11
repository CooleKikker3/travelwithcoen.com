<?php

namespace App\Models;

use App\Enums\CountryStatus;
use App\Enums\RouteType;
use App\Models\Concerns\HasTranslations;
use App\Support\RouteGeometry;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;

#[Fillable(['iso_code', 'name', 'slug', 'intro', 'story', 'status', 'sort_order', 'is_published'])]
class Country extends Model
{
    use HasTranslations;

    protected array $translatable = ['name', 'slug', 'intro', 'story'];

    /** Written in Dutch first; English is optional (falls back to Dutch). */
    protected string $mainLocale = 'nl';

    /** Translated automatically to English, checked on the "Vertalingen" page. */
    protected array $autoTranslate = ['name', 'intro', 'story'];

    protected string $slugSource = 'name';

    protected function casts(): array
    {
        return [
            'status' => CountryStatus::class,
            'is_published' => 'boolean',
        ];
    }

    /** The country Coen is in now (set from the newest GPS point), if any. */
    public static function current(): ?self
    {
        return static::where('status', CountryStatus::Current)->first();
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    protected static function booted(): void
    {
        // A new country (or a changed country code) changes which points lie where: re-assign after the response.
        static::saved(function (Country $country) {
            if ($country->wasRecentlyCreated || $country->wasChanged('iso_code')) {
                dispatch(fn () => Artisan::call('geo:countries'))->afterResponse();
            }
        });
    }

    /** Route pieces made for this country (route planner, admin tabs). */
    public function routes(): HasMany
    {
        return $this->hasMany(CountryRoute::class)->orderBy('sort_order');
    }

    /** Every route piece with a part in this country (also pieces made for a neighbour that cross the border). */
    /** The status for visitors; a country not walked yet says how far its route is planned. */
    public function statusLabel(): string
    {
        if ($this->status !== CountryStatus::Tentative) {
            return $this->status->getLabel();
        }
        $planned = fn (bool $rough) => RoutePoint::where('country_id', $this->id)->whereHas('route', fn ($query) => $query->where('type', RouteType::Planned)->where('is_rough', $rough))->exists();

        // Only a rough route ("globale route") through this country: roughly planned.
        return match (true) {
            ! $planned(false) => $planned(true) ? __('countries.planning.rough') : __('countries.planning.none'),
            RouteGeometry::lastPlannedPoint()?->country_id === $this->id => __('countries.planning.partly'),
            default => __('countries.planning.full'),
        };
    }

    public function routesThrough(): Collection
    {
        return CountryRoute::whereHas('points', fn ($q) => $q->where('country_id', $this->id))
            ->orWhere(fn ($q) => $q->where('country_id', $this->id)->whereNull('country_km'))
            ->orderBy('sort_order')->get();
    }

    public function days(): HasMany
    {
        return $this->hasMany(JourneyDay::class);
    }

    public function gallery(): HasMany
    {
        return $this->hasMany(GalleryItem::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderBy('sort_order');
    }

    /**
     * Nothing to read or see yet: no intro or story, no published stories, no route through it and no public photos.
     * Such pages get noindex and stay out of the sitemap until there is content.
     */
    public function hasNoContent(): bool
    {
        return blank(strip_tags((string) $this->translate('intro'))) && blank(strip_tags((string) $this->translate('story')))
            && ! $this->articles()->published()->exists()
            && ! RoutePoint::where('country_id', $this->id)->exists()
            && ! $this->routes()->whereHas('points')->exists()
            && ! $this->gallery()->public()->exists();
    }

    /** Flag emoji derived from the ISO 3166-1 alpha-2 code. */
    public function flag(): string
    {
        return implode('', array_map(
            fn ($char) => mb_chr(0x1F1E6 + ord($char) - ord('A')),
            str_split(strtoupper($this->iso_code))
        ));
    }

    public function url(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return lroute('countries.show', $this->translate('slug', $locale), $locale);
    }
}
