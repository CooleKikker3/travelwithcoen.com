<?php

namespace App\Filament\Resources\EquipmentItems\RelationManagers;

use App\Filament\Support\TranslatableTabs;
use App\Models\GearReview;
use App\Support\MediaStorage;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** "Hoe bevalt het?": updates with stars on a piece of gear during the journey (GearReview). */
class ReviewsRelationManager extends RelationManager
{
    protected static string $relationship = 'reviews';

    protected static ?string $title = 'Hoe bevalt het? (updates)';

    protected static ?string $modelLabel = 'update';

    protected static ?string $pluralModelLabel = 'updates';

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            DatePicker::make('reviewed_on')->label('Datum')->default(now())->required()->native(false)->displayFormat('j M Y'),
            Radio::make('rating')->label('Sterren')->required()->inline()
                ->options([1 => '★', 2 => '★★', 3 => '★★★', 4 => '★★★★', 5 => '★★★★★']),
            TranslatableTabs::make(fn (string $locale, bool $isDefault) => [
                TextInput::make("title.{$locale}")->label('Kop')->placeholder('bijv. Na 500 km: nog steeds droog')->required($isDefault)->maxLength(150),
                Textarea::make("body.{$locale}")->label('Hoe bevalt het?')->rows(4)->maxLength(3000),
            ], main: 'nl')->columnSpanFull(),
            FileUpload::make('photo')->label('Foto (mag leeg)')
                ->image()
                ->disk(MediaStorage::diskName())
                ->imageResizeTargetWidth('2400')
                ->imageResizeTargetHeight('2400')
                ->imageResizeMode('contain')
                ->imageResizeUpscale(false)
                ->directory('equipment/reviews')
                ->maxSize(8192)
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitle(fn (GearReview $record) => $record->translate('title', 'nl'))
            ->columns([
                TextColumn::make('reviewed_on')->label('Datum')->date('j M Y'),
                TextColumn::make('rating')->label('Sterren')->formatStateUsing(fn (int $state) => str_repeat('★', $state).str_repeat('☆', 5 - $state)),
                TextColumn::make('title')->label('Kop')->state(fn (GearReview $record) => $record->translate('title', 'nl'))->wrap(),
            ])
            ->headerActions([CreateAction::make()->label('Update toevoegen')])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading('Nog geen updates')
            ->emptyStateDescription('Schrijf onderweg kort hoe het bevalt, met sterren. Het gemiddelde staat op de website.');
    }
}
