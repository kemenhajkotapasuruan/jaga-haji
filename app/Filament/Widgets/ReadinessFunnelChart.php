<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\SyncsDashboardFilters;
use App\Services\Dashboard\ReadinessAnalyticsService;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class ReadinessFunnelChart extends ApexChartWidget
{
    use SyncsDashboardFilters;

    protected static ?string $chartId = 'readinessFunnelChart';

    protected static ?string $heading = 'Pipeline Kesiapan Keberangkatan (5 Tahap)';

    protected static ?int $sort = 2;

    protected static ?string $pollingInterval = '60s';

    protected function getOptions(): array
    {
        $base = app(ReadinessAnalyticsService::class)->baseEnrollmentQuery($this->filters ?? []);
        $activeBase = (clone $base)->notMutatedOut();

        $total = (clone $activeBase)->count();
        $berangkat = (clone $activeBase)->where('departure_status', 'BERANGKAT')->count();
        $istithaah = (clone $activeBase)
            ->whereNotIn('departure_status', ['TUNDA', 'BATAL', 'WAFAT'])
            ->whereHas('healthRecord', fn ($q) => $q->whereIn('istithaah_status', ['MEMENUHI', 'MEMENUHI_DENGAN_PENDAMPINGAN']))
            ->count();
        $lunas = (clone $activeBase)
            ->whereNotIn('departure_status', ['TUNDA', 'BATAL', 'WAFAT'])
            ->whereHas('payment', fn ($q) => $q->where('payment_status', 'LUNAS'))
            ->count();
        $visa = (clone $activeBase)
            ->whereHas('document', fn ($q) => $q->where('verification_status', 'TERIMA')->where('biovisa_status', 'SUDAH'))
            ->count();
        $ready = (clone $activeBase)
            ->where('departure_status', 'BERANGKAT')
            ->whereHas('healthRecord', fn ($q) => $q->whereIn('istithaah_status', ['MEMENUHI', 'MEMENUHI_DENGAN_PENDAMPINGAN']))
            ->whereHas('payment', fn ($q) => $q->where('payment_status', 'LUNAS'))
            ->whereHas('document', fn ($q) => $q->where('verification_status', 'TERIMA')->where('biovisa_status', 'SUDAH'))
            ->count();

        return [
            'chart' => [
                'type' => 'bar',
                'height' => 300,
                'toolbar' => ['show' => true],
            ],
            'series' => [
                [
                    'name' => 'Jumlah Jamaah',
                    'data' => [$total, $berangkat, $istithaah, $lunas, $visa, $ready],
                ],
            ],
            'xaxis' => [
                'categories' => [
                    'Total Kuota Aktif',
                    'Aktif Berangkat',
                    'Istithaah Memenuhi',
                    'Lunas BPIH',
                    'Paspor & BioVisa Terima',
                    'Siap Berangkat (Ready)',
                ],
            ],
            'plotOptions' => [
                'bar' => [
                    'horizontal' => true,
                    'borderRadius' => 6,
                    'distributed' => true,
                ],
            ],
            'colors' => ['#57534e', '#b8925a', '#c9a961', '#b8941e', '#1a8f4f', '#0f6938'],
            'legend' => ['show' => false],
            'dataLabels' => ['enabled' => true],
        ];
    }
}
