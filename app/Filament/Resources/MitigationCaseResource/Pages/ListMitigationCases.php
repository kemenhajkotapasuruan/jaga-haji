<?php

namespace App\Filament\Resources\MitigationCaseResource\Pages;

use App\Filament\Resources\MitigationCaseResource;
use App\Models\HajjSeason;
use App\Services\Mitigation\MitigationEngineService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListMitigationCases extends ListRecords
{
    protected static string $resource = MitigationCaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('re_evaluate')
                ->label('Evaluasi Ulang Mitigasi')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->visible(fn () => auth()->user()?->canManageOperations() ?? false)
                ->requiresConfirmation()
                ->modalHeading('Evaluasi Ulang Seluruh Kasus Mitigasi?')
                ->modalDescription('Sistem akan mengecek ulang seluruh aturan mitigasi aktif (termasuk Lunas Belum Bayar DAM, Paspor, Istithaah, dll.) pada musim haji aktif.')
                ->action(function (): void {
                    $season = HajjSeason::active();
                    if (! $season) {
                        Notification::make()->title('Belum ada musim haji aktif')->warning()->send();

                        return;
                    }

                    $count = app(MitigationEngineService::class)->evaluateSeason($season->id);
                    Notification::make()
                        ->title('Evaluasi Mitigasi Selesai')
                        ->body("Total {$count} kasus mitigasi aktif terdeteksi pada {$season->name}.")
                        ->success()
                        ->send();
                }),
            Actions\CreateAction::make(),
        ];
    }
}
