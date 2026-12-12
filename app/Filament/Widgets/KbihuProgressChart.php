<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\SyncsDashboardFilters;
use App\Models\Kbihu;
use App\Services\Dashboard\ReadinessAnalyticsService;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class KbihuProgressChart extends ApexChartWidget
{
    use SyncsDashboardFilters;

    protected static ?string $chartId = 'kbihuProgressChart';

    protected static ?string $heading = 'Progres Pelunasan & Status per KBIHU';

    protected static ?int $sort = 3;

    protected static ?string $pollingInterval = '60s';

    protected function getOptions(): array
    {
        $activeNonTunda = ReadinessAnalyticsService::ACTIVE_NON_TUNDA_SQL;
        $rows = app(ReadinessAnalyticsService::class)
            ->baseJoinedQuery($this->filters ?? [])
            ->selectRaw("
                COALESCE(e.kbihu_id, 0) AS kbihu_key,
                COUNT(*) AS total_cnt,
                SUM(CASE WHEN {$activeNonTunda} AND pay.payment_status = 'LUNAS' THEN 1 ELSE 0 END) AS lunas_cnt,
                SUM(CASE WHEN e.departure_status = 'BERANGKAT' AND (pay.id IS NULL OR pay.payment_status != 'LUNAS') THEN 1 ELSE 0 END) AS belum_lunas_cnt,
                SUM(CASE WHEN e.departure_status = 'BELUM_KONFIRMASI' AND (pay.id IS NULL OR pay.payment_status != 'LUNAS') THEN 1 ELSE 0 END) AS belum_konf_cnt,
                SUM(CASE WHEN e.departure_status IN ('TUNDA', 'BATAL', 'WAFAT', 'MUTASI_KELUAR') THEN 1 ELSE 0 END) AS tunda_batal_cnt
            ")
            ->groupByRaw('COALESCE(e.kbihu_id, 0)')
            ->get()
            ->keyBy('kbihu_key');

        $kbihus = Kbihu::orderBy('id')->get();

        $categories = [];
        $lunasData = [];
        $belumLunasBerangkat = [];
        $belumKonfirmasi = [];
        $tundaBatal = [];

        foreach ($kbihus as $kbihu) {
            $r = $rows->get($kbihu->id);
            $categories[] = str_replace('KBIHU ', '', $kbihu->name);
            $lunasData[] = (int) ($r->lunas_cnt ?? 0);
            $belumLunasBerangkat[] = (int) ($r->belum_lunas_cnt ?? 0);
            $belumKonfirmasi[] = (int) ($r->belum_konf_cnt ?? 0);
            $tundaBatal[] = (int) ($r->tunda_batal_cnt ?? 0);
        }

        $noKbihu = $rows->get(0);
        if ($noKbihu && (int) $noKbihu->total_cnt > 0) {
            $categories[] = 'Belum Ada KBIHU';
            $lunasData[] = (int) $noKbihu->lunas_cnt;
            $belumLunasBerangkat[] = (int) $noKbihu->belum_lunas_cnt;
            $belumKonfirmasi[] = (int) $noKbihu->belum_konf_cnt;
            $tundaBatal[] = (int) $noKbihu->tunda_batal_cnt;
        }

        return [
            'chart' => [
                'type' => 'bar',
                'height' => 300,
                'stacked' => true,
            ],
            'series' => [
                ['name' => 'Sudah Lunas', 'data' => $lunasData],
                ['name' => 'Berangkat (Belum Lunas)', 'data' => $belumLunasBerangkat],
                ['name' => 'Belum Konfirmasi', 'data' => $belumKonfirmasi],
                ['name' => 'Tunda / Batal / Mutasi', 'data' => $tundaBatal],
            ],
            'xaxis' => [
                'categories' => $categories,
            ],
            'colors' => ['#0f6938', '#c9a961', '#a8a29e', '#dc2626'],
            'plotOptions' => [
                'bar' => ['borderRadius' => 4],
            ],
            'legend' => ['position' => 'top'],
        ];
    }
}
