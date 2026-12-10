<?php

namespace App\Filament\Resources\KloterResource\Pages;

use App\Filament\Resources\KloterResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditKloter extends EditRecord
{
    protected static string $resource = KloterResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
