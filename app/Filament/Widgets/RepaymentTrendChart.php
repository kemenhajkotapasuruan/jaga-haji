<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\SyncsDashboardFilters;
use App\Models\PilgrimDocument;
use App\Models\PilgrimPayment;
use App\Services\Dashboard\ReadinessAnalyticsService;
use Illuminate\Support\Facades\DB;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class RepaymentTrendChart extends ApexChartWidget
{
    use SyncsDashboardFilters;

    protected static ?string $chartId = 'repaymentTrendChart';

    protected static ?string $heading = 'Tren Pelunasan BPIH & Verifikasi Paspor';

    protected static ?int $sort = 6;

    protected static ?string $pollingInterval = '60s';

    protected function getOptions(): array
    {
        $enrollmentIds = app(ReadinessAnalyticsService::class)
            ->baseEnrollmentQuery($this->filters ?? [])
            ->notMutatedOut()
            ->whereNotIn('departure_status', ['TUNDA', 'BATAL', 'WAFAT'])
            ->pluck('id');

        $paidByDate = PilgrimPayment::whereIn('enrollment_id', $enrollmentIds)
            ->where('payment_status', 'LUNAS')
            ->whereNotNull('paid_at')
            ->select(DB::raw('DATE(paid_at) as dt'), DB::raw('COUNT(*) as total'))
            ->groupBy('dt')
            ->pluck('total', 'dt')
            ->toArray();

        $verifByDate = PilgrimDocument::whereIn('enrollment_id', $enrollmentIds)
            ->whereNotNull('verified_at')
            ->select(DB::raw('DATE(verified_at) as dt'), DB::raw('COUNT(*) as total'))
            ->groupBy('dt')
            ->pluck('total', 'dt')
            ->toArray();

        $allDates = array_unique(array_merge(array_keys($paidByDate), array_keys($verifByDate)));
        sort($allDates);

        $paidSeries = [];
        $verifSeries = [];
        foreach ($allDates as $d) {
            $paidSeries[] = (int) ($paidByDate[$d] ?? 0);
            $verifSeries[] = (int) ($verifByDate[$d] ?? 0);
        }

        return [
            'chart' => [
                'type' => 'area',
                'height' => 290,
            ],
            'series' => [
                ['name' => 'Pelunasan BPIH', 'data' => $paidSeries],
                ['name' => 'Verifikasi Paspor/Visa', 'data' => $verifSeries],
            ],
            'xaxis' => [
                'categories' => $allDates,
            ],
            'colors' => ['#b8941e', '#0f6938'],
            'stroke' => ['curve' => 'smooth', 'width' => 2],
            'fill' => [
                'type' => 'gradient',
                'gradient' => ['opacityFrom' => 0.4, 'opacityTo' => 0.05],
            ],
            'legend' => ['position' => 'top'],
        ];
    }
}
