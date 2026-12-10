<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\SyncsDashboardFilters;
use App\Models\MitigationCase;
use App\Services\Dashboard\ReadinessAnalyticsService;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class MitigationRadarChart extends ApexChartWidget
{
    use SyncsDashboardFilters;

    protected static ?string $chartId = 'mitigationRadarChart';

    protected static ?string $heading = 'Radar Kasus Mitigasi Aktif per Kategori';

    protected static ?int $sort = 7;

    protected static ?string $pollingInterval = '60s';

    protected function getOptions(): array
    {
        $enrollmentIds = app(ReadinessAnalyticsService::class)
            ->baseEnrollmentQuery($this->filters ?? [])
            ->notMutatedOut()
            ->pluck('id');

        $categories = [
            'KESEHATAN' => 'Kesehatan / Istithaah',
            'DOKUMEN_VISA' => 'Dokumen & BioVisa',
            'PELUNASAN' => 'Pelunasan BPIH',
            'KUALITAS_DATA' => 'Kualitas Data (NIK/HP)',
            'LANSIA_PENDAMPINGAN' => 'Pendamping Lansia',
            'KELUARGA_MAHRAM' => 'Keluarga & Mahram',
        ];

        $critical = [];
        $high = [];
        $medium = [];

        foreach (array_keys($categories) as $cat) {
            $q = MitigationCase::whereIn('enrollment_id', $enrollmentIds)
                ->whereIn('status', ['OPEN', 'IN_PROGRESS', 'WAITING_JAMAAH'])
                ->where('category', $cat);

            $critical[] = (clone $q)->where('severity', 'CRITICAL')->count();
            $high[] = (clone $q)->where('severity', 'HIGH')->count();
            $medium[] = (clone $q)->whereIn('severity', ['MEDIUM', 'LOW'])->count();
        }

        return [
            'chart' => [
                'type' => 'bar',
                'height' => 290,
                'stacked' => true,
            ],
            'series' => [
                ['name' => 'Kritis', 'data' => $critical],
                ['name' => 'Tinggi', 'data' => $high],
                ['name' => 'Sedang / Rendah', 'data' => $medium],
            ],
            'xaxis' => [
                'categories' => array_values($categories),
            ],
            'colors' => ['#dc2626', '#d97706', '#c9a961'],
            'plotOptions' => [
                'bar' => ['borderRadius' => 4],
            ],
            'legend' => ['position' => 'top'],
        ];
    }
}
