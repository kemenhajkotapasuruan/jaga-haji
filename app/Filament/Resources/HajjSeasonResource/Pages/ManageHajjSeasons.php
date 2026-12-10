<?php

namespace App\Filament\Resources\HajjSeasonResource\Pages;

use App\Filament\Resources\HajjSeasonResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageHajjSeasons extends ManageRecords
{
    protected static string $resource = HajjSeasonResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
