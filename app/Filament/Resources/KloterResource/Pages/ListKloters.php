<?php

namespace App\Filament\Resources\KloterResource\Pages;

use App\Filament\Resources\KloterResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListKloters extends ListRecords
{
    protected static string $resource = KloterResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
