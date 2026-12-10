<?php

namespace App\Filament\Resources\PilgrimEnrollmentResource\Pages;

use App\Filament\Resources\PilgrimEnrollmentResource;
use App\Services\Mitigation\MitigationEngineService;
use Filament\Resources\Pages\CreateRecord;

class CreatePilgrimEnrollment extends CreateRecord
{
    protected static string $resource = PilgrimEnrollmentResource::class;

    protected function afterCreate(): void
    {
        app(MitigationEngineService::class)->evaluateEnrollment($this->record->fresh());
    }
}
