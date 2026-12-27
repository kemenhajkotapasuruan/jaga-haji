<?php

namespace App\Filament\Resources\MahramMergerResource\Pages;

use App\Filament\Resources\MahramMergerResource;
use App\Models\MahramMerger;
use App\Services\Workflow\MahramWorkflowService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageMahramMergers extends ManageRecords
{
    protected static string $resource = MahramMergerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->mutateFormDataUsing(function (array $data): array {
                    if (! empty($data['depart_from_home_city'])) {
                        $data['home_city_detection_source'] = 'MANUAL';
                    }

                    return $data;
                })
                ->after(function (MahramMerger $record) {
                    $res = app(MahramWorkflowService::class)->syncMerger($record->fresh());
                    if (! empty($res['actions'])) {
                        Notification::make()
                            ->title(($res['is_outbound'] ?? false) ? 'Usulan ke Luar Kota Tercatat (Arsip)' : 'Penggabungan Disinkronkan ke Monitoring & Data Jamaah')
                            ->body(implode(' ', $res['actions']))
                            ->color(($res['is_outbound'] ?? false) ? 'warning' : 'success')
                            ->send();
                    }
                }),
        ];
    }
}
