<?php

namespace App\Filament\Resources\FamilyGroupResource\Pages;

use App\Filament\Resources\FamilyGroupResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageFamilyGroups extends ManageRecords
{
    protected static string $resource = FamilyGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
