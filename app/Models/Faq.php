<?php

namespace App\Models;

use App\Filament\Blocks\FaqImageBlock;
use App\Models\Concerns\HasTranslations;
use App\Services\ArticleGallerySync;
use App\Services\ImageProcessor;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A frequently asked question on the FAQ page: question and answer (rich text, photos via FaqImageBlock),
 * written in Dutch first, ordered by hand in the CMS.
 */
#[Fillable(['question', 'answer', 'is_public', 'sort_order'])]
class Faq extends Model
{
    use HasTranslations;

    protected array $translatable = ['question', 'answer'];

    protected string $mainLocale = 'nl';

    /** Translated automatically to English, checked on the "Vertalingen" page. */
    protected array $autoTranslate = ['question', 'answer'];

    protected function casts(): array
    {
        return ['is_public' => 'boolean'];
    }

    protected static function booted(): void
    {
        // Photos new in the answer are re-encoded (resized, EXIF/GPS removed), like every upload.
        static::saved(function (Faq $faq) {
            $paths = fn (?array $answer) => collect($answer ?? [])->filter(fn ($html) => is_string($html))
                ->flatMap(fn (string $html) => app(ArticleGallerySync::class)->imagePaths($html))->unique();
            $old = $faq->getOriginal('answer');
            $paths($faq->answer)->diff($paths(is_array($old) ? $old : json_decode((string) $old, true)))
                ->each(fn (string $path) => app(ImageProcessor::class)->process($path));
        });
    }

    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_public', true)->orderBy('sort_order')->orderBy('id');
    }

    /** The answer with its photos as HTML (from the admin-only editor). */
    public function answerHtml(?string $locale = null): string
    {
        $answer = $this->translate('answer', $locale);

        return self::isEmptyText($answer) ? '' : RichContentRenderer::make($answer)->customBlocks([FaqImageBlock::class])->toUnsafeHtml();
    }
}
