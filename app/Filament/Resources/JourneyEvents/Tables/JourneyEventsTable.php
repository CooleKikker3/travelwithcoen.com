<?php

namespace App\Filament\Resources\JourneyEvents\Tables;

use App\Models\JourneyEvent;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class JourneyEventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('occurred_at', 'desc')
            ->columns([
                TextColumn::make('occurred_at')->label('Wanneer')->dateTime('j M Y, H:i')->sortable(),
                TextColumn::make('title')->label('Wat')->state(fn (JourneyEvent $record) => $record->translate('title', 'nl'))
                    ->description(fn (JourneyEvent $record) => str($record->translate('description', 'nl'))->limit(120))->wrap(),
                TextColumn::make('type')->label('Soort')->badge(),
                TextColumn::make('country.iso_code')->label('Land'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
