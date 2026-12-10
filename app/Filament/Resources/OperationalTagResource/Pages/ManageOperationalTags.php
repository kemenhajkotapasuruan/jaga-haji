<?php

namespace App\Filament\Resources\OperationalTagResource\Pages;

use App\Filament\Resources\OperationalTagResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageOperationalTags extends ManageRecords
{
    protected static string $resource = OperationalTagResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
