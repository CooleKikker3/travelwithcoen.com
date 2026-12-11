<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Services\ImageProcessor;
use App\Support\MediaStorage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An update on a piece of gear during the journey: date, 1–5 stars, a short title and text (Dutch first, translated
 * automatically), optional photo. The item page shows them as "Hoe bevalt het?" with the average of all stars.
 */
#[Fillable(['equipment_item_id', 'reviewed_on', 'rating', 'title', 'body', 'photo'])]
class GearReview extends Model
{
    use HasTranslations;

    protected array $translatable = ['title', 'body'];

    protected string $mainLocale = 'nl';

    protected array $autoTranslate = ['title', 'body'];

    protected function casts(): array
    {
        return ['reviewed_on' => 'date', 'rating' => 'integer'];
    }

    protected static function booted(): void
    {
        // Same treatment as every upload: resized, EXIF/GPS removed.
        static::saving(function (GearReview $review) {
            if ($review->isDirty('photo') && $review->photo) {
                app(ImageProcessor::class)->process($review->photo);
            }
        });
    }

    public function equipmentItem(): BelongsTo
    {
        return $this->belongsTo(EquipmentItem::class);
    }

    public function photoUrl(): ?string
    {
        return $this->photo ? MediaStorage::url($this->photo) : null;
    }
}
