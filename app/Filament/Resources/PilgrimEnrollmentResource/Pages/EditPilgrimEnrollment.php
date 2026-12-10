<?php

namespace App\Filament\Resources\PilgrimEnrollmentResource\Pages;

use App\Filament\Resources\PilgrimEnrollmentResource;
use App\Services\Mitigation\MitigationEngineService;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPilgrimEnrollment extends EditRecord
{
    protected static string $resource = PilgrimEnrollmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        app(MitigationEngineService::class)->evaluateEnrollment($this->record->fresh());
    }
}
