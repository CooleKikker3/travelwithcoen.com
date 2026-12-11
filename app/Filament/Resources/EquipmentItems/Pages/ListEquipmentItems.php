<?php

namespace App\Filament\Resources\EquipmentItems\Pages;

use App\Filament\Resources\EquipmentItems\EquipmentItemResource;
use App\Filament\Support\ViewOnSite;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEquipmentItems extends ListRecords
{
    protected static string $resource = EquipmentItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewOnSite::page('equipment'),
            CreateAction::make(),
        ];
    }
}
