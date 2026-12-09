<?php

namespace App\Filament\Resources\Faqs\Pages;

use App\Filament\Resources\Faqs\FaqResource;
use App\Models\Faq;
use Filament\Resources\Pages\CreateRecord;

class CreateFaq extends CreateRecord
{
    protected static string $resource = FaqResource::class;

    /** New questions go to the bottom of the list. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data + ['sort_order' => (int) Faq::max('sort_order') + 1];
    }
}
