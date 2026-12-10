<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\SyncsDashboardFilters;
use App\Models\District;
use App\Services\Dashboard\ReadinessAnalyticsService;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class DistrictDistributionChart extends ApexChartWidget
{
    use SyncsDashboardFilters;

    protected static ?string $chartId = 'districtDistributionChart';

    protected static ?string $heading = 'Sebaran Jamaah per Kecamatan (Kota Pasuruan)';

    protected static ?int $sort = 4;

    protected static ?string $pollingInterval = '60s';

    protected function getOptions(): array
    {
        $rows = app(ReadinessAnalyticsService::class)
            ->baseJoinedQuery($this->filters ?? [])
            ->whereNotNull('p.district_id')
            ->selectRaw("
                p.district_id,
                SUM(CASE WHEN e.departure_status = 'BERANGKAT' THEN 1 ELSE 0 END) AS berangkat_cnt,
                SUM(CASE WHEN e.departure_status = 'BELUM_KONFIRMASI' THEN 1 ELSE 0 END) AS belum_konf_cnt,
                SUM(CASE WHEN e.departure_status = 'TUNDA' THEN 1 ELSE 0 END) AS tunda_cnt,
                SUM(CASE WHEN e.departure_status IN ('BATAL', 'WAFAT', 'MUTASI_KELUAR') THEN 1 ELSE 0 END) AS batal_cnt
            ")
            ->groupBy('p.district_id')
            ->get()
            ->keyBy('district_id');

        $districts = District::orderBy('name')->get();

        $categories = [];
        $berangkat = [];
        $belumKonf = [];
        $tunda = [];
        $batalWafat = [];

        foreach ($districts as $district) {
            $r = $rows->get($district->id);
            $categories[] = $district->name;
            $berangkat[] = (int) ($r->berangkat_cnt ?? 0);
            $belumKonf[] = (int) ($r->belum_konf_cnt ?? 0);
            $tunda[] = (int) ($r->tunda_cnt ?? 0);
            $batalWafat[] = (int) ($r->batal_cnt ?? 0);
        }

        return [
            'chart' => [
                'type' => 'bar',
                'height' => 290,
            ],
            'series' => [
                ['name' => 'Berangkat', 'data' => $berangkat],
                ['name' => 'Belum Konfirmasi', 'data' => $belumKonf],
                ['name' => 'Tunda', 'data' => $tunda],
                ['name' => 'Batal / Wafat / Mutasi', 'data' => $batalWafat],
            ],
            'xaxis' => [
                'categories' => $categories,
            ],
            'colors' => ['#0f6938', '#a8a29e', '#c9a961', '#57534e'],
            'plotOptions' => [
                'bar' => ['borderRadius' => 4, 'columnWidth' => '55%'],
            ],
            'legend' => ['position' => 'top'],
        ];
    }
}
