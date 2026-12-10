<?php

namespace App\Filament\Resources\MitigationCaseResource\Pages;

use App\Filament\Resources\MitigationCaseResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListMitigationCases extends ListRecords
{
    protected static string $resource = MitigationCaseResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
