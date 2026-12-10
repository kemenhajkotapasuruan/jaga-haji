<?php

namespace App\Filament\Resources\MitigationRuleResource\Pages;

use App\Filament\Resources\MitigationRuleResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageMitigationRules extends ManageRecords
{
    protected static string $resource = MitigationRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
