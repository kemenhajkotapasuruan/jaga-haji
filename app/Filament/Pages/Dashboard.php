<?php

namespace App\Filament\Pages;

use App\Models\District;
use App\Models\HajjSeason;
use App\Models\Kbihu;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?string $title = 'Dashboard Monitoring & Mitigasi Haji';

    public function filtersForm(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Filter Dashboard')
                    ->columns(4)
                    ->compact()
                    ->schema([
                        Select::make('hajj_season_id')
                            ->label('Musim Haji')
                            ->options(fn () => HajjSeason::orderByDesc('hijri_year')->pluck('name', 'id'))
                            ->default(fn () => HajjSeason::active()?->id)
                            ->placeholder('Semua Musim'),
                        Select::make('district_id')
                            ->label('Kecamatan')
                            ->options(fn () => District::orderBy('name')->pluck('name', 'id'))
                            ->placeholder('Semua Kecamatan')
                            ->visible(fn () => ! auth()->user()?->isPetugasKua()),
                        Select::make('kbihu_id')
                            ->label('KBIHU')
                            ->options(fn () => Kbihu::orderBy('name')->pluck('name', 'id'))
                            ->placeholder('Semua KBIHU')
                            ->visible(fn () => ! auth()->user()?->isAdminKbihu()),
                        Select::make('quota_category')
                            ->label('Kategori Kuota')
                            ->options([
                                'URUT_PORSI' => 'Urut Porsi (Reguler — Tahap I)',
                                'LANSIA' => 'Prioritas Lansia (Tahap I)',
                                'LUNAS_TUNDA' => 'Lunas Tunda (Tahap I)',
                                'CADANGAN' => 'Cadangan (Tahap II)',
                                'PENGGABUNGAN_MAHRAM' => 'Penggabungan Mahram (Tahap II)',
                                'PENDAMPING_LANSIA' => 'Pendamping Lansia (Tahap II)',
                            ])
                            ->placeholder('Semua Kategori'),
                    ]),
            ]);
    }
}
