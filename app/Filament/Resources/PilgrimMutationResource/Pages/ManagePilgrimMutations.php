<?php

namespace App\Filament\Resources\PilgrimMutationResource\Pages;

use App\Filament\Resources\PilgrimMutationResource;
use App\Models\HajjSeason;
use App\Models\PilgrimMutation;
use App\Services\Workflow\MutationWorkflowService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

class ManagePilgrimMutations extends ManageRecords
{
    protected static string $resource = PilgrimMutationResource::class;

    public function getTitle(): string | Htmlable
    {
        return match ($this->activeTab) {
            'keluar_kabkota' => 'Mutasi Keluar Kab/Kota',
            'masuk_kabkota' => 'Mutasi Masuk Kab/Kota',
            'keluar_provinsi' => 'Mutasi Keluar Antar Provinsi',
            'masuk_provinsi' => 'Mutasi Masuk Antar Provinsi',
            default => 'Mutasi',
        };
    }

    public function getTabs(): array
    {
        $counts = PilgrimMutationResource::getSubmenuCounts();

        return [
            'semua' => Tab::make('Semua Mutasi')
                ->badge($counts['total']),

            'keluar_kabkota' => Tab::make('Keluar Kab/Kota')
                ->badge($counts['keluar_kabkota'])
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => PilgrimMutationResource::applySubmenuScope($query, 'keluar_kabkota')),

            'masuk_kabkota' => Tab::make('Masuk Kab/Kota')
                ->badge($counts['masuk_kabkota'])
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => PilgrimMutationResource::applySubmenuScope($query, 'masuk_kabkota')),

            'keluar_provinsi' => Tab::make('Keluar Antar Provinsi')
                ->badge($counts['keluar_provinsi'])
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => PilgrimMutationResource::applySubmenuScope($query, 'keluar_provinsi')),

            'masuk_provinsi' => Tab::make('Masuk Antar Provinsi')
                ->badge($counts['masuk_provinsi'])
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => PilgrimMutationResource::applySubmenuScope($query, 'masuk_provinsi')),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->fillForm(function (): array {
                    $defaults = [
                        'hajj_season_id' => HajjSeason::active()?->id,
                        'reason' => 'PINDAH DOMISILI',
                        'origin_embarkation' => 'SUB',
                        'destination_embarkation' => 'SUB',
                        'input_date' => now()->toDateString(),
                        'status' => 'DIAJUKAN',
                    ];

                    return match ($this->activeTab) {
                        'masuk_kabkota' => array_merge($defaults, [
                            'direction' => 'MASUK',
                            'origin_city' => '',
                            'origin_province' => 'JAWA TIMUR',
                            'destination_city' => 'KOTA PASURUAN',
                            'destination_province' => 'JAWA TIMUR',
                        ]),
                        'keluar_provinsi' => array_merge($defaults, [
                            'direction' => 'KELUAR',
                            'origin_city' => 'KOTA PASURUAN',
                            'origin_province' => 'JAWA TIMUR',
                            'destination_city' => '',
                            'destination_province' => '',
                        ]),
                        'masuk_provinsi' => array_merge($defaults, [
                            'direction' => 'MASUK',
                            'origin_city' => '',
                            'origin_province' => '',
                            'destination_city' => 'KOTA PASURUAN',
                            'destination_province' => 'JAWA TIMUR',
                        ]),
                        default => array_merge($defaults, [
                            'direction' => 'KELUAR',
                            'origin_city' => 'KOTA PASURUAN',
                            'origin_province' => 'JAWA TIMUR',
                            'destination_city' => '',
                            'destination_province' => 'JAWA TIMUR',
                        ]),
                    };
                })
                ->after(function (PilgrimMutation $record) {
                    $result = app(MutationWorkflowService::class)->syncMutation($record->fresh());
                    if (! empty($result['actions'])) {
                        Notification::make()
                            ->title('Mutasi Tercatat & Disinkronkan')
                            ->body(implode(' ', $result['actions']))
                            ->success()
                            ->send();
                    }
                }),
        ];
    }
}
