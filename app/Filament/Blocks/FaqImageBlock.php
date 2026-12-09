<?php

namespace App\Filament\Blocks;

/** "Image with caption" in a FAQ answer: same as in articles, but not added to the gallery. */
class FaqImageBlock extends ImageBlock
{
    protected static function directory(): string
    {
        return 'faq/images';
    }

    protected static function uploadHelp(): string
    {
        return 'Staat bij dit antwoord. Locatiegegevens worden verwijderd.';
    }
}
