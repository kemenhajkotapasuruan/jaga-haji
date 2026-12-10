<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\SyncsDashboardFilters;
use App\Models\DelayReason;
use App\Services\Dashboard\ReadinessAnalyticsService;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class DelayReasonChart extends ApexChartWidget
{
    use SyncsDashboardFilters;

    protected static ?string $chartId = 'delayReasonChart';

    protected static ?string $heading = 'Distribusi Alasan Tunda / Batal';

    protected static ?int $sort = 5;

    protected static ?string $pollingInterval = '60s';

    protected function getOptions(): array
    {
        $base = app(ReadinessAnalyticsService::class)->baseEnrollmentQuery($this->filters ?? []);

        $reasons = DelayReason::all();
        $labels = [];
        $series = [];

        foreach ($reasons as $reason) {
            $count = (clone $base)
                ->whereIn('departure_status', ['TUNDA', 'BATAL', 'WAFAT'])
                ->where('delay_reason_id', $reason->id)
                ->count();

            if ($count > 0) {
                $labels[] = $reason->name;
                $series[] = $count;
            }
        }

        $noReason = (clone $base)
            ->whereIn('departure_status', ['TUNDA', 'BATAL', 'WAFAT'])
            ->whereNull('delay_reason_id')
            ->count();
        if ($noReason > 0) {
            $labels[] = 'Alasan Belum Diisi';
            $series[] = $noReason;
        }

        if (empty($series)) {
            $labels = ['Belum Ada Data Tunda'];
            $series = [0];
        }

        return [
            'chart' => [
                'type' => 'donut',
                'height' => 290,
            ],
            'series' => $series,
            'labels' => $labels,
            'colors' => ['#c9a961', '#b8941e', '#1a1410', '#dc2626', '#0f6938', '#b8925a', '#78716c'],
            'legend' => ['position' => 'bottom'],
        ];
    }
}
