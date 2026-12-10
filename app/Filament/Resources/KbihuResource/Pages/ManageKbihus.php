<?php

namespace App\Filament\Resources\KbihuResource\Pages;

use App\Filament\Resources\KbihuResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageKbihus extends ManageRecords
{
    protected static string $resource = KbihuResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
