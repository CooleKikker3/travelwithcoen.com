<?php

namespace App\Models;

use App\Enums\EventType;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['occurred_at', 'type', 'title', 'description', 'country_id', 'latitude', 'longitude', 'is_public', 'client_uuid'])]
class JourneyEvent extends Model
{
    use HasTranslations;

    protected array $translatable = ['title', 'description'];

    /** Written in Dutch first; English is optional (falls back to Dutch). */
    protected string $mainLocale = 'nl';

    protected string $slugSource = 'title';

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'type' => EventType::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'is_public' => 'boolean',
        ];
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /** Events are private notes for the road: only admins see them (also on the maps), never visitors or family. */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        return $user?->isAdmin() ? $query : $query->whereRaw('1 = 0');
    }

    // Events have no slug column.
    protected function fillMissingSlugs(): void {}
}
