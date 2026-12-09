<?php

namespace App\Filament\Resources\JourneyEvents\Schemas;

use App\Enums\EventType;
use App\Filament\Support\Options;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class JourneyEventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title.nl')->label('Wat')->required()->maxLength(150),
                Textarea::make('description.nl')->label('Notitie')->rows(5)->autosize(),
                DateTimePicker::make('occurred_at')->label('Wanneer')->required()->default(now()),
                Select::make('type')->label('Soort')->options(EventType::class)->required(),
                Select::make('country_id')->label('Land')->options(fn () => Options::countries())->searchable(),
                TextInput::make('latitude')->label('Breedtegraad')->numeric()->minValue(-90)->maxValue(90)->helperText('Optioneel: toont de gebeurtenis op de kaarten (alleen voor jou).'),
                TextInput::make('longitude')->label('Lengtegraad')->numeric()->minValue(-180)->maxValue(180),
            ]);
    }
}
