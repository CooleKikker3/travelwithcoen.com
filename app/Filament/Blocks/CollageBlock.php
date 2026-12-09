<?php

namespace App\Filament\Blocks;

use App\Support\MediaStorage;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Support\Icons\Heroicon;

/**
 * Several photos together in a story: side by side, as a collage (one big, the rest beside it) or as
 * pinned-up polaroids. The photos also appear in the gallery, linked to the article (see ArticleGallerySync).
 */
class CollageBlock extends RichContentCustomBlock
{
    public const LAYOUTS = [
        'row' => 'Naast elkaar',
        'mosaic' => 'Collage (eerste foto groot)',
        'polaroids' => 'Polaroids (scheef opgeprikt)',
    ];

    public static function getId(): string
    {
        return 'collage';
    }

    public static function getLabel(): string
    {
        return 'Fotocollage';
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::OutlinedSquares2x2;
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->modalHeading('Fotocollage')
            ->schema([
                Select::make('layout')->label('Indeling')
                    ->options(self::LAYOUTS)
                    ->default('row')
                    ->selectablePlaceholder(false),
                Repeater::make('images')->label('Foto\'s')
                    ->schema([
                        FileUpload::make('path')->label('Foto')
                            ->image()
                            ->disk(MediaStorage::diskName())
                            // Resize in the browser first: much smaller uploads on a weak connection.
                            ->imageResizeTargetWidth('2400')
                            ->imageResizeTargetHeight('2400')
                            ->imageResizeMode('contain')
                            ->imageResizeUpscale(false)
                            ->directory('articles/images')
                            ->maxSize(20480)
                            ->required(),
                        TextInput::make('caption')->label('Bijschrift (optioneel)')->maxLength(300),
                        TextInput::make('alt')->label('Beschrijving voor schermlezers (optioneel)')->maxLength(300),
                        Toggle::make('sensitive')->label('Gevoelige inhoud'),
                    ])
                    ->minItems(2)
                    ->maxItems(6)
                    ->defaultItems(2)
                    ->reorderable()
                    ->collapsible()
                    ->itemLabel(fn (array $state) => filled($state['caption'] ?? null) ? $state['caption'] : null)
                    ->addActionLabel('Foto toevoegen')
                    ->helperText('2 tot 6 foto\'s. Ze komen ook in de galerij; locatiegegevens worden verwijderd.'),
                TextInput::make('caption')->label('Bijschrift onder de hele collage (optioneel)')->maxLength(300),
            ]);
    }

    /** @return list<array> the photos of a collage config, in order, each like an image block config (path, caption, alt, sensitive) */
    public static function images(array $config): array
    {
        return collect($config['images'] ?? [])
            ->filter(fn ($image) => is_array($image) && ImageBlock::path($image))
            ->values()
            ->all();
    }

    public static function getPreviewLabel(array $config): string
    {
        $count = count(self::images($config));

        return 'Fotocollage: '.$count.' foto\'s, '.mb_strtolower(self::LAYOUTS[$config['layout'] ?? 'row'] ?? '');
    }

    public static function toPreviewHtml(array $config): ?string
    {
        // In the editor: small thumbnails side by side.
        $thumbs = collect(self::images($config))->map(fn (array $image) => '<img src="'.e(MediaStorage::url(ImageBlock::path($image))).'" alt="" style="height: 7rem; width: auto; border-radius: .5rem; object-fit: cover">')->join('');

        return '<div style="display: flex; gap: .5rem; overflow-x: auto">'.$thumbs.'</div>';
    }

    public static function toHtml(array $config, array $data): ?string
    {
        $images = self::images($config);
        if (! $images) {
            return null;
        }

        return view('components.article-collage', [
            'layout' => array_key_exists($config['layout'] ?? '', self::LAYOUTS) ? $config['layout'] : 'row',
            'caption' => $config['caption'] ?? null,
            'images' => collect($images)->map(fn (array $image) => [
                'url' => MediaStorage::url(ImageBlock::path($image)),
                'caption' => $image['caption'] ?? null,
                'alt' => ($image['alt'] ?? null) ?: ($image['caption'] ?? ''),
                'sensitive' => ! empty($image['sensitive']),
            ])->all(),
        ])->render();
    }
}
