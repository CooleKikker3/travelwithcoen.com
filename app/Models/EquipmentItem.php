<?php

namespace App\Models;

use App\Enums\EquipmentCategory;
use App\Filament\Blocks\GearImageBlock;
use App\Models\Concerns\HasCoverFocus;
use App\Models\Concerns\HasTranslations;
use App\Services\ArticleGallerySync;
use App\Services\ImageProcessor;
use App\Support\MediaStorage;
use App\Support\Settings;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A piece of gear, with its own page like an article: cover photo, short and long description (photos between
 * the text via GearImageBlock) and free specifications ([{label, value}], e.g. "Gewicht: 1150 g").
 */
#[Fillable(['category', 'name', 'slug', 'brand', 'model', 'excerpt', 'cover_image', 'cover_focus', 'specs', 'body', 'is_public', 'sort_order', 'replaced_on', 'replaced_by_id', 'product_image'])]
class EquipmentItem extends Model
{
    use HasCoverFocus;
    use HasTranslations;

    protected array $translatable = ['name', 'slug', 'excerpt', 'body'];

    /** Written in Dutch first; English is optional (falls back to Dutch). */
    protected string $mainLocale = 'nl';

    /** Translated automatically to English, checked on the "Vertalingen" page. */
    protected array $autoTranslate = ['name', 'excerpt', 'body'];

    protected string $slugSource = 'name';

    protected function casts(): array
    {
        return [
            'category' => EquipmentCategory::class,
            'specs' => 'array',
            'is_public' => 'boolean',
            'replaced_on' => 'date',
        ];
    }

    protected static function booted(): void
    {
        // The cover and photos new in the long description are re-encoded (resized, EXIF/GPS removed), like gallery photos.
        static::saving(function (EquipmentItem $item) {
            foreach (['cover_image', 'product_image'] as $photo) {
                if ($item->isDirty($photo) && $item->{$photo}) {
                    app(ImageProcessor::class)->process($item->{$photo});
                }
            }
        });
        static::saved(function (EquipmentItem $item) {
            $paths = fn (?array $body) => collect($body ?? [])->filter(fn ($html) => is_string($html))
                ->flatMap(fn (string $html) => app(ArticleGallerySync::class)->imageBlocks($html))
                ->map(fn (array $config) => GearImageBlock::path($config))->filter()->unique();
            $old = $item->getOriginal('body');
            $paths($item->body)->diff($paths(is_array($old) ? $old : json_decode((string) $old, true)))
                ->each(fn (string $path) => app(ImageProcessor::class)->process($path));
        });
    }

    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_public', true)->orderBy('sort_order');
    }

    public function url(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return lroute('equipment.show', $this->translate('slug', $locale), $locale);
    }

    /** Updates during the journey, newest first. */
    public function reviews(): HasMany
    {
        return $this->hasMany(GearReview::class)->latest('reviewed_on')->latest('id');
    }

    /** Average stars over all updates (one decimal), or null without updates. */
    public function averageRating(): ?float
    {
        $average = $this->relationLoaded('reviews') ? $this->reviews->avg('rating') : $this->reviews()->avg('rating');

        return $average === null ? null : round((float) $average, 1);
    }

    /** The item that replaced this one on the road (only when it is public). */
    public function replacedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaced_by_id');
    }

    public function isReplaced(): bool
    {
        return $this->replaced_on !== null;
    }

    public function coverUrl(): ?string
    {
        return $this->cover_image ? MediaStorage::url($this->cover_image) : null;
    }

    /** The product photo (whole, as a polaroid beside the title and on the card). */
    public function productUrl(): ?string
    {
        return $this->product_image ? MediaStorage::url($this->product_image) : null;
    }

    /** The big photo behind the page header: its own cover, else the default from the settings (gear_cover_image). */
    public function headerImageUrl(): ?string
    {
        return $this->coverUrl() ?? (($path = Settings::get('gear_cover_image')) ? MediaStorage::url($path) : null);
    }

    /** The long description with its photos as HTML (from the admin-only editor). */
    public function bodyHtml(?string $locale = null): string
    {
        $body = $this->translate('body', $locale);

        return blank($body) ? '' : RichContentRenderer::make($body)->customBlocks([GearImageBlock::class])->toUnsafeHtml();
    }

    /** @return list<array{label: string, value: string}> filled specifications */
    public function specList(): array
    {
        return collect($this->specs ?? [])->filter(fn ($spec) => filled($spec['label'] ?? null) && filled($spec['value'] ?? null))->values()->all();
    }
}
