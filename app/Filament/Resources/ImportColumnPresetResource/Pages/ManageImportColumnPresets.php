<?php

namespace App\Filament\Resources\ImportColumnPresetResource\Pages;

use App\Filament\Resources\ImportColumnPresetResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageImportColumnPresets extends ManageRecords
{
    protected static string $resource = ImportColumnPresetResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
