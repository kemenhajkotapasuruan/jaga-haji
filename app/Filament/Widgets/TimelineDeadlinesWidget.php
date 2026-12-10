<?php

namespace App\Filament\Widgets;

use App\Models\HajjSeason;
use App\Models\PilgrimMutation;
use App\Services\Dashboard\ReadinessAnalyticsService;
use Carbon\Carbon;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TimelineDeadlinesWidget extends BaseWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected static ?string $pollingInterval = '30s';

    protected function getHeading(): ?string
    {
        return 'Jadwal Kritis & Countdown Batas Waktu (Tahap I, Tahap II & Mutasi)';
    }

    protected function getStats(): array
    {
        $seasonId = $this->filters['hajj_season_id'] ?? null;
        $season = $seasonId ? HajjSeason::find($seasonId) : HajjSeason::active();
        $base = app(ReadinessAnalyticsService::class)->baseEnrollmentQuery($this->filters ?? []);
        $today = Carbon::today();

        // 1. Tahap I (10 Des 2026)
        $thp1Pending = (clone $base)
            ->where('repayment_stage', 'TAHAP_1')
            ->where('departure_status', 'BERANGKAT')
            ->where(function ($q) {
                $q->whereDoesntHave('payment')
                    ->orWhereHas('payment', fn ($p) => $p->where('payment_status', '!=', 'LUNAS'))
                    ->orWhereDoesntHave('document')
                    ->orWhereHas('document', fn ($d) => $d->where('passport_status', '!=', 'SUDAH'));
            })
            ->count();

        // 2. Tahap II Input Dokumen (20 Des 2026)
        $thp2Total = (clone $base)->where('repayment_stage', 'TAHAP_2')->count();
        $thp2DocPending = (clone $base)
            ->where('repayment_stage', 'TAHAP_2')
            ->whereIn('departure_status', ['BERANGKAT', 'BELUM_KONFIRMASI'])
            ->where(function ($q) {
                $q->whereDoesntHave('document')
                    ->orWhereHas('document', fn ($d) => $d->where('passport_status', '!=', 'SUDAH'));
            })
            ->count();

        // 3. Batas Mutlak (31 Des 2026)
        $finalPending = (clone $base)
            ->where('departure_status', 'BERANGKAT')
            ->where(function ($q) {
                $q->whereDoesntHave('payment')
                    ->orWhereHas('payment', fn ($p) => $p->where('payment_status', '!=', 'LUNAS'))
                    ->orWhereDoesntHave('document')
                    ->orWhereHas('document', fn ($d) => $d->where('verification_status', '!=', 'TERIMA')->orWhere('biovisa_status', '!=', 'SUDAH'));
            })
            ->count();

        // 4. Mutasi (10 Jan 2027)
        $mutQuery = PilgrimMutation::query();
        if ($season) {
            $mutQuery->where('hajj_season_id', $season->id);
        }
        $mutPending = (clone $mutQuery)->whereIn('status', ['DIAJUKAN', 'DIPROSES'])->count();
        $mutOut = (clone $mutQuery)->where('direction', 'KELUAR')->count();
        $mutIn = (clone $mutQuery)->where('direction', 'MASUK')->count();

        $fmtCountdown = function (?Carbon $date) use ($today): array {
            if (! $date) {
                return ['label' => 'Belum diatur', 'color' => 'gray'];
            }
            $days = $today->diffInDays($date, false);
            if ($days < 0) {
                return ['label' => 'LEWAT ' . abs($days) . ' hari (' . $date->format('d M Y') . ')', 'color' => 'danger'];
            }
            if ($days === 0) {
                return ['label' => 'HARI INI (' . $date->format('d M Y') . ')', 'color' => 'danger'];
            }
            if ($days <= 7) {
                return ['label' => "H-{$days} (" . $date->format('d M Y') . ')', 'color' => 'warning'];
            }

            return ['label' => "H-{$days} (" . $date->format('d M Y') . ')', 'color' => 'info'];
        };

        $d1 = $fmtCountdown($season?->stage1_deadline);
        $d2 = $fmtCountdown($season?->stage2_doc_deadline);
        $d3 = $fmtCountdown($season?->final_deadline);
        $d4 = $fmtCountdown($season?->mutation_deadline);

        return [
            Stat::make('Batas Tahap I (10 Des 2026)', $d1['label'])
                ->description("Tahap I (Data Awal) belum tuntas: {$thp1Pending} jamaah")
                ->descriptionIcon('heroicon-m-clock')
                ->color($thp1Pending > 0 ? $d1['color'] : 'success'),

            Stat::make('Dokumen Tahap II (20 Des 2026)', $d2['label'])
                ->description("Total Tahap II: {$thp2Total} • Dokumen belum input: {$thp2DocPending}")
                ->descriptionIcon('heroicon-m-document-text')
                ->color($thp2DocPending > 0 ? $d2['color'] : 'success'),

            Stat::make('Batas Mutlak (31 Des 2026)', $d3['label'])
                ->description("Tahap I & II belum 100% tuntas: {$finalPending} jamaah")
                ->descriptionIcon('heroicon-m-exclamation-circle')
                ->color($finalPending > 0 ? 'danger' : 'success'),

            Stat::make('Batas Mutasi (10 Jan 2027)', $d4['label'])
                ->description("Proses: {$mutPending} • Keluar: {$mutOut} | Masuk: {$mutIn}")
                ->descriptionIcon('heroicon-m-arrows-right-left')
                ->color($mutPending > 0 ? $d4['color'] : 'success'),
        ];
    }
}
