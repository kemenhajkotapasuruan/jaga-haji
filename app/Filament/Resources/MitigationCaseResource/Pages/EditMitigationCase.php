<?php

namespace App\Filament\Resources\MitigationCaseResource\Pages;

use App\Filament\Resources\MitigationCaseResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditMitigationCase extends EditRecord
{
    protected static string $resource = MitigationCaseResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
