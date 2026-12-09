<?php

namespace App\Filament\Blocks;

use App\Support\MediaStorage;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

/**
 * "Image with caption" block for article texts. Images placed this way also appear
 * in the gallery, linked to the article (see ArticleGallerySync).
 */
class ImageBlock extends RichContentCustomBlock
{
    /** How wide the image is in the text; half and quarter can float left/right with the text beside them. */
    public const SIZES = ['full' => 'Volle breedte', 'half' => 'Half breed', 'quarter' => 'Kwart breed'];

    public const ALIGNS = ['left' => 'Links', 'right' => 'Rechts', 'center' => 'Midden (geen tekst ernaast)'];

    public static function getId(): string
    {
        return 'image';
    }

    public static function getLabel(): string
    {
        return 'Afbeelding met bijschrift';
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::OutlinedPhoto;
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->modalHeading('Afbeelding')
            ->schema([
                FileUpload::make('path')
                    ->label('Afbeelding')
                    ->image()
                    ->disk(MediaStorage::diskName())
                    // Resize in the browser first: much smaller uploads on a weak connection.
                    ->imageResizeTargetWidth('2400')
                    ->imageResizeTargetHeight('2400')
                    ->imageResizeMode('contain')
                    ->imageResizeUpscale(false)
                    ->directory(static::directory())
                    ->maxSize(20480)
                    ->required()
                    ->helperText(static::uploadHelp()),
                TextInput::make('caption')->label('Bijschrift')
                    ->placeholder('bijv. Lopen over een zandweg bij Berlijn')
                    ->maxLength(300),
                TextInput::make('alt')
                    ->label('Beschrijving voor schermlezers (optioneel)')
                    ->maxLength(300),
                Grid::make(2)->schema([
                    Select::make('size')->label('Breedte')
                        ->options(self::SIZES)
                        ->default('full')
                        ->selectablePlaceholder(false)
                        ->live(),
                    Select::make('align')->label('Plaats')
                        ->options(self::ALIGNS)
                        ->default('left')
                        ->selectablePlaceholder(false)
                        ->helperText('Links of rechts: de tekst loopt ernaast door.')
                        ->visible(fn (Get $get) => ($get('size') ?? 'full') !== 'full'),
                ]),
                Toggle::make('sensitive')
                    ->label('Gevoelige inhoud')
                    ->helperText('Bijv. een blessure: vervaagd met een waarschuwing tot de lezer hem wil zien.'),
            ]);
    }

    /** Where uploaded images go (media:prune keeps the ones still used). */
    protected static function directory(): string
    {
        return 'articles/images';
    }

    protected static function uploadHelp(): string
    {
        return 'Komt ook in de galerij. Locatiegegevens worden verwijderd.';
    }

    public static function getPreviewLabel(array $config): string
    {
        $size = $config['size'] ?? 'full';
        $where = $size === 'full' ? '' : ' ('.mb_strtolower(self::SIZES[$size] ?? $size).', '.mb_strtolower(self::ALIGNS[$config['align'] ?? 'left'] ?? '').')';

        return (empty($config['sensitive']) ? 'Afbeelding' : 'Afbeelding (gevoelig)').$where.(filled($config['caption'] ?? null) ? ': '.$config['caption'] : '');
    }

    public static function toPreviewHtml(array $config): ?string
    {
        return self::render($config, 'max-height: 14rem');
    }

    public static function toHtml(array $config, array $data): ?string
    {
        return self::render($config);
    }

    /** The stored path of an image block config (FileUpload may keep it as an array). */
    public static function path(array $config): ?string
    {
        $path = $config['path'] ?? null;

        return is_array($path) ? (array_values($path)[0] ?? null) : $path;
    }

    private static function render(array $config, ?string $imageStyle = null): ?string
    {
        if (! $path = self::path($config)) {
            return null;
        }

        return view('components.article-image', [
            'url' => MediaStorage::url($path),
            'caption' => $config['caption'] ?? null,
            'alt' => $config['alt'] ?? $config['caption'] ?? '',
            'imageStyle' => $imageStyle,
            'size' => array_key_exists($config['size'] ?? '', self::SIZES) ? $config['size'] : 'full',
            'align' => array_key_exists($config['align'] ?? '', self::ALIGNS) ? $config['align'] : 'left',
            // Blurred in the editor preview too, so it is clear which images carry a warning.
            'sensitive' => ! empty($config['sensitive']),
        ])->render();
    }
}
