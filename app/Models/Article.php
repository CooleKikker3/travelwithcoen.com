<?php

namespace App\Models;

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Filament\Blocks\CollageBlock;
use App\Filament\Blocks\ImageBlock;
use App\Models\Concerns\HasCoverFocus;
use App\Models\Concerns\HasTranslations;
use App\Services\ArticleGallerySync;
use App\Services\ImageProcessor;
use App\Support\MediaStorage;
use App\Support\TrackingPrivacy;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['type', 'title', 'slug', 'excerpt', 'body', 'status', 'published_at', 'country_id', 'journey_day_id', 'cover_image', 'cover_focus', 'tags', 'client_uuid'])]
class Article extends Model
{
    use HasCoverFocus;
    use HasTranslations;

    protected array $translatable = ['title', 'slug', 'excerpt', 'body'];

    protected string $slugSource = 'title';

    /** Coen writes in Dutch first; English is optional (the English site then shows the Dutch text with a note). */
    protected string $mainLocale = 'nl';

    /** Translated automatically to English, checked on the "Vertalingen" page. */
    protected array $autoTranslate = ['title', 'excerpt', 'body'];

    protected function casts(): array
    {
        return [
            'type' => ArticleType::class,
            'status' => ArticleStatus::class,
            'published_at' => 'datetime',
            'tags' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Cover photos get the same treatment as gallery photos: resized, EXIF/GPS removed.
        static::saving(function (Article $article) {
            if ($article->isDirty('cover_image') && $article->cover_image) {
                app(ImageProcessor::class)->process($article->cover_image);
            }
        });

        // Upload details as metadata on the cover file in R2.
        static::saved(function (Article $article) {
            if ($article->cover_image && ($article->wasRecentlyCreated || $article->wasChanged('cover_image'))) {
                MediaStorage::describe($article->cover_image, [
                    'uploaded-at' => now()->toIso8601String(),
                    'uploaded-by' => auth()->user()?->name,
                    'kind' => 'article-cover',
                    'article-id' => $article->id,
                    'article' => $article->translate('title', 'en'),
                ]);
            }
        });

        // Images in the text also appear in the gallery.
        static::saved(fn (Article $article) => app(ArticleGallerySync::class)->sync($article));
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function journeyDay(): BelongsTo
    {
        return $this->belongsTo(JourneyDay::class);
    }

    /** Gallery items linked to this article: uploads and YouTube videos (images in the text are shown there already). */
    public function storyClicks(): HasMany
    {
        return $this->hasMany(StoryClick::class);
    }

    public function gallery(): HasMany
    {
        return $this->hasMany(GalleryItem::class)->where('is_public', true)->where('source', '!=', 'article')->oldest('taken_at');
    }

    /**
     * Published and not scheduled for the future, newest first. Diary stories tell where I am, so visitors
     * only see them after the tracking delay (family and admins right away); preparation stories right away.
     */
    public function scopePublished(Builder $query): Builder
    {
        $cutoff = TrackingPrivacy::cutoff(auth()->user()) ?? now();

        return $query->where('status', ArticleStatus::Published)
            ->where('published_at', '<=', now())
            ->where(fn ($q) => $q->where('type', '!=', ArticleType::Diary)->orWhere('published_at', '<=', $cutoff))
            ->latest('published_at');
    }

    public function url(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return lroute("{$this->type->routePrefix()}.show", $this->translate('slug', $locale), $locale);
    }

    /** Signed link (7 days) that shows this article, also as a draft, the way visitors will see it. Dutch by default. */
    public function previewUrl(string $locale = 'nl'): string
    {
        return \Illuminate\Support\Facades\URL::temporarySignedRoute('article.preview', now()->addDays(7), ['article' => $this->id, 'locale' => $locale]);
    }

    /** Body HTML with image blocks rendered. HTML comes from the admin-only editor. */
    public function bodyHtml(?string $locale = null): string
    {
        $body = $this->translate('body', $locale);

        // An empty body crashes the renderer (e.g. a story that only has a title so far).
        if (blank($body)) {
            return '';
        }

        return RichContentRenderer::make($body)
            ->customBlocks([ImageBlock::class, CollageBlock::class])
            ->toUnsafeHtml();
    }

    /** Words per minute a visitor reads (Dutch words are longer, so a bit slower). */
    private const WORDS_PER_MINUTE = ['nl' => 210, 'en' => 238];

    /** Estimated reading time in whole minutes (at least 1): words in the given language plus ~10 seconds per photo. */
    public function readingMinutes(?string $locale = null): int
    {
        $locale ??= app()->getLocale();
        $text = strip_tags($this->bodyHtml($locale)).' '.$this->translate('excerpt', $locale);
        $words = count(preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY));
        $seconds = $words / (self::WORDS_PER_MINUTE[$locale] ?? 220) * 60 + $this->photoCount($locale) * 10;

        return max(1, (int) round($seconds / 60));
    }

    /** Photos in the text plus linked gallery photos. */
    public function photoCount(?string $locale = null): int
    {
        return substr_count($this->bodyHtml($locale), '<img') + $this->gallery->where('kind', 'image')->count();
    }

    /** Tags as a flat list. */
    public static function allTags(): array
    {
        return static::whereNotNull('tags')->pluck('tags')->flatten()->filter()->unique()->sort()->values()->all();
    }

    public function coverUrl(): ?string
    {
        return $this->cover_image ? MediaStorage::url($this->cover_image) : null;
    }
}
