<?php

namespace App\Filament\Resources\PilgrimResource\Pages;

use App\Filament\Resources\PilgrimResource;
use App\Models\HajjSeason;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

class ListPilgrims extends ListRecords
{
    protected static string $resource = PilgrimResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTitle(): string | Htmlable
    {
        return match ($this->activeTab) {
            'urut_porsi_lansia' => 'Data Jamaah — Urut Porsi & P.Lansia',
            'cadangan' => 'Data Jamaah — Cadangan',
            'penggabungan_pendampingan' => 'Data Jamaah — Penggabungan / Pendampingan',
            'mutasi_keluar' => 'Data Jamaah — Mutasi Keluar',
            'mutasi_masuk' => 'Data Jamaah — Mutasi Masuk',
            default => 'Data Jamaah',
        };
    }

    public function getTabs(): array
    {
        $activeSeasonId = HajjSeason::active()?->id;
        $counts = PilgrimResource::getSubmenuCounts($activeSeasonId);

        return [
            'semua' => Tab::make('Semua Jamaah')
                ->badge($counts['total']),

            'urut_porsi_lansia' => Tab::make('Urut Porsi & P.Lansia')
                ->badge($counts['urut_porsi_lansia'])
                ->badgeColor('primary')
                ->modifyQueryUsing(fn (Builder $query) => PilgrimResource::applySubmenuScope($query, 'urut_porsi_lansia', $activeSeasonId)),

            'cadangan' => Tab::make('Cadangan')
                ->badge($counts['cadangan'])
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => PilgrimResource::applySubmenuScope($query, 'cadangan', $activeSeasonId)),

            'penggabungan_pendampingan' => Tab::make('Penggabungan / Pendampingan')
                ->badge($counts['penggabungan_pendampingan'])
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => PilgrimResource::applySubmenuScope($query, 'penggabungan_pendampingan', $activeSeasonId)),

            'mutasi_keluar' => Tab::make('Mutasi Keluar')
                ->badge($counts['mutasi_keluar'])
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => PilgrimResource::applySubmenuScope($query, 'mutasi_keluar', $activeSeasonId)),

            'mutasi_masuk' => Tab::make('Mutasi Masuk')
                ->badge($counts['mutasi_masuk'])
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => PilgrimResource::applySubmenuScope($query, 'mutasi_masuk', $activeSeasonId)),
        ];
    }
}
