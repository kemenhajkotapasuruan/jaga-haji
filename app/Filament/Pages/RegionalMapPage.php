<?php

namespace App\Filament\Pages;

use App\Models\HajjSeason;
use App\Models\Subdistrict;
use App\Services\Reports\ReportDataService;
use Filament\Pages\Page;

class RegionalMapPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-map';

    protected static ?string $navigationGroup = 'Monitoring & Mitigasi';

    protected static ?string $navigationLabel = 'Peta Sebaran GIS (34 Kel.)';

    protected static ?string $title = 'Peta Interaktif Sebaran & Titik Panas Mitigasi (Kota Pasuruan)';

    protected static ?int $navigationSort = 6;

    protected static string $view = 'filament.pages.regional-map-page';

    public ?int $seasonId = null;

    public function mount(): void
    {
        $this->seasonId = HajjSeason::active()?->id;
    }

    public function getMapPoints(): array
    {
        $service = app(ReportDataService::class);
        $recap = $service->getRegionRecap(['hajj_season_id' => $this->seasonId])->keyBy('subdistrict_name');

        return Subdistrict::with('district')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get()
            ->filter(fn (Subdistrict $s) => $recap->has($s->name))
            ->map(function (Subdistrict $s) use ($recap) {
                $r = $recap->get($s->name);

                return [
                    'name' => $s->name,
                    'district' => $s->district?->name ?? '-',
                    'postal_code' => $s->postal_code ?? '-',
                    'lat' => (float) $s->latitude,
                    'lng' => (float) $s->longitude,
                    'total' => $r['total'],
                    'berangkat' => $r['berangkat'],
                    'tunda' => $r['tunda'],
                    'lunas' => $r['lunas'],
                    'istithaah' => $r['istithaah_memenuhi'],
                    'mitigasi' => $r['mitigasi_aktif'],
                ];
            })
            ->values()
            ->all();
    }
}
