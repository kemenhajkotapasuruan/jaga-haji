<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\SyncsDashboardFilters;
use App\Models\Kbihu;
use App\Services\Dashboard\ReadinessAnalyticsService;
use Leandrocfe\FilamentApexCharts\Widgets\ApexChartWidget;

class PassportCollectionChart extends ApexChartWidget
{
    use SyncsDashboardFilters;

    protected static ?string $chartId = 'passportCollectionChart';

    protected static ?string $heading = 'Progres Pengumpulan Paspor per KBIHU';

    protected static ?int $sort = 3;

    protected static ?string $pollingInterval = '60s';

    protected function getSubheading(): ?string
    {
        $notOut = ReadinessAnalyticsService::NOT_MUTATED_OUT_SQL;
        $row = app(ReadinessAnalyticsService::class)
            ->baseJoinedQuery($this->filters ?? [])
            ->whereRaw($notOut)
            ->where('e.departure_status', 'BERANGKAT')
            ->selectRaw("
                COUNT(*) AS berangkat,
                SUM(CASE WHEN d.passport_status = 'SUDAH' OR d.passport_collected_at IS NOT NULL THEN 1 ELSE 0 END) AS collected,
                SUM(CASE WHEN d.verification_status = 'TERIMA' THEN 1 ELSE 0 END) AS accepted
            ")
            ->first();

        $berangkat = (int) ($row->berangkat ?? 0);
        $berangkatCollected = (int) ($row->collected ?? 0);
        $berangkatAccepted = (int) ($row->accepted ?? 0);
        $berangkatPending = max(0, $berangkat - $berangkatCollected);
        $pct = $berangkat > 0 ? round(($berangkatCollected / $berangkat) * 100) : 0;

        return "Aktif Berangkat terkumpul: {$berangkatCollected}/{$berangkat} ({$pct}%) • Terverifikasi Terima: {$berangkatAccepted} • Belum Kumpul: {$berangkatPending}";
    }

    protected function getOptions(): array
    {
        $notOut = ReadinessAnalyticsService::NOT_MUTATED_OUT_SQL;
        $rows = app(ReadinessAnalyticsService::class)
            ->baseJoinedQuery($this->filters ?? [])
            ->whereRaw($notOut)
            ->selectRaw("
                COALESCE(e.kbihu_id, 0) AS kbihu_key,
                COUNT(*) AS total_cnt,
                SUM(CASE WHEN d.passport_status = 'SUDAH' AND d.verification_status = 'TERIMA' THEN 1 ELSE 0 END) AS accepted_cnt,
                SUM(CASE WHEN (d.passport_status = 'SUDAH' OR d.passport_collected_at IS NOT NULL) AND d.verification_status != 'TERIMA' THEN 1 ELSE 0 END) AS other_cnt,
                SUM(CASE WHEN e.departure_status = 'BERANGKAT' AND (d.id IS NULL OR (d.passport_status != 'SUDAH' AND d.passport_collected_at IS NULL)) THEN 1 ELSE 0 END) AS belum_berangkat_cnt,
                SUM(CASE WHEN e.departure_status = 'BELUM_KONFIRMASI' AND (d.id IS NULL OR (d.passport_status != 'SUDAH' AND d.passport_collected_at IS NULL)) THEN 1 ELSE 0 END) AS belum_konf_cnt
            ")
            ->groupByRaw('COALESCE(e.kbihu_id, 0)')
            ->get()
            ->keyBy('kbihu_key');

        $kbihus = Kbihu::orderBy('id')->get();

        $categories = [];
        $acceptedData = [];
        $collectedOtherData = [];
        $belumBerangkatData = [];
        $belumKonfirmasiData = [];

        foreach ($kbihus as $kbihu) {
            $r = $rows->get($kbihu->id);
            $categories[] = str_replace('KBIHU ', '', $kbihu->name);
            $acceptedData[] = (int) ($r->accepted_cnt ?? 0);
            $collectedOtherData[] = (int) ($r->other_cnt ?? 0);
            $belumBerangkatData[] = (int) ($r->belum_berangkat_cnt ?? 0);
            $belumKonfirmasiData[] = (int) ($r->belum_konf_cnt ?? 0);
        }

        $noKbihu = $rows->get(0);
        if ($noKbihu && (int) $noKbihu->total_cnt > 0) {
            $categories[] = 'Belum Ada KBIHU';
            $acceptedData[] = (int) $noKbihu->accepted_cnt;
            $collectedOtherData[] = (int) $noKbihu->other_cnt;
            $belumBerangkatData[] = (int) $noKbihu->belum_berangkat_cnt;
            $belumKonfirmasiData[] = (int) $noKbihu->belum_konf_cnt;
        }

        return [
            'chart' => [
                'type' => 'bar',
                'height' => 300,
                'stacked' => true,
            ],
            'series' => [
                ['name' => 'Paspor Diterima (TERIMA)', 'data' => $acceptedData],
                ['name' => 'Terkumpul (Proses / Perbaikan / Tolak)', 'data' => $collectedOtherData],
                ['name' => 'Belum Kumpul (Berangkat)', 'data' => $belumBerangkatData],
                ['name' => 'Belum Kumpul (Belum Konfirmasi)', 'data' => $belumKonfirmasiData],
            ],
            'xaxis' => [
                'categories' => $categories,
            ],
            'colors' => ['#0f6938', '#c9a961', '#dc2626', '#a8a29e'],
            'plotOptions' => [
                'bar' => ['borderRadius' => 4],
            ],
            'legend' => ['position' => 'top'],
        ];
    }
}
