<?php

namespace App\Filament\Widgets;

use App\Models\HajjSeason;
use App\Models\MahramMerger;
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

    protected function resolveSeason(): ?HajjSeason
    {
        $seasonId = $this->filters['hajj_season_id'] ?? null;

        return $seasonId ? HajjSeason::find($seasonId) : HajjSeason::active();
    }

    protected function getHeading(): ?string
    {
        $season = $this->resolveSeason();
        $seasonName = $season?->name ?? 'Musim Haji Aktif';

        return "Jadwal Kritis & Countdown ({$seasonName})";
    }

    protected function getDescription(): ?string
    {
        $season = $this->resolveSeason();
        if (! $season) {
            return null;
        }

        $parts = [];
        if ($season->regulation_ref) {
            $parts[] = "Dasar: {$season->regulation_ref}";
        }
        if ($season->repayment_hours) {
            $parts[] = "Jam Pelunasan: {$season->repayment_hours}";
        }

        return $parts !== [] ? implode(' • ', $parts) : 'Jadwal berlaku khusus untuk tahun keberangkatan musim ini.';
    }

    protected function getStats(): array
    {
        $season = $this->resolveSeason();
        $base = app(ReadinessAnalyticsService::class)->baseEnrollmentQuery($this->filters ?? []);
        $today = Carbon::today();

        // 1. Pelunasan Tahap I (berhak lunas Tahap I yang belum LUNAS)
        $thp1Pending = (clone $base)
            ->where('repayment_stage', 'TAHAP_1')
            ->where('departure_status', 'BERANGKAT')
            ->where(function ($q) {
                $q->whereDoesntHave('payment')
                    ->orWhereHas('payment', fn ($p) => $p->where('payment_status', '!=', 'LUNAS'));
            })
            ->count();

        // 2. Entri SISKOHAT Penggabungan & Pendampingan (Lansia, Disabilitas, Mahram/Keluarga)
        $mergerQuery = MahramMerger::query();
        if ($season) {
            $mergerQuery->where('hajj_season_id', $season->id);
        }
        $mergerTotal = (clone $mergerQuery)->count();
        $mergerPending = (clone $mergerQuery)->where('status', 'DIUSULKAN')->count();

        // 3. Pelunasan Tahap II (seluruh jamaah aktif Tahap I & II yang belum LUNAS)
        $thp2Total = (clone $base)->where('repayment_stage', 'TAHAP_2')->count();
        $finalUnpaid = (clone $base)
            ->where('departure_status', 'BERANGKAT')
            ->where(function ($q) {
                $q->whereDoesntHave('payment')
                    ->orWhereHas('payment', fn ($p) => $p->where('payment_status', '!=', 'LUNAS'));
            })
            ->count();

        // 4. Pengumpulan Paspor & Mutasi
        $pasporPending = (clone $base)
            ->where('departure_status', 'BERANGKAT')
            ->where(function ($q) {
                $q->whereDoesntHave('document')
                    ->orWhereHas('document', fn ($d) => $d->where('passport_status', '!=', 'SUDAH'));
            })
            ->count();

        $mutQuery = PilgrimMutation::query();
        if ($season) {
            $mutQuery->where('hajj_season_id', $season->id);
        }
        $mutPending = (clone $mutQuery)->whereIn('status', ['DIAJUKAN', 'DIPROSES'])->count();
        $mutOut = (clone $mutQuery)->where('direction', 'KELUAR')->count();
        $mutIn = (clone $mutQuery)->where('direction', 'MASUK')->count();

        $fmtCountdown = function (?Carbon $date) use ($today): array {
            if (! $date) {
                return ['label' => 'Sesuai SE Musim', 'color' => 'gray'];
            }
            $dateText = HajjSeason::formatDateShort($date);
            $days = $today->diffInDays($date, false);
            if ($days < 0) {
                return ['label' => 'LEWAT ' . abs($days) . " hari ({$dateText})", 'color' => 'danger'];
            }
            if ($days === 0) {
                return ['label' => "HARI INI ({$dateText})", 'color' => 'danger'];
            }
            if ($days <= 7) {
                return ['label' => "H-{$days} ({$dateText})", 'color' => 'warning'];
            }

            return ['label' => "H-{$days} ({$dateText})", 'color' => 'info'];
        };

        $d1 = $fmtCountdown($season?->stage1_deadline);
        $d2 = $fmtCountdown($season?->stage2_doc_deadline);
        $d3 = $fmtCountdown($season?->final_deadline);
        $dPaspor = $fmtCountdown($season?->passport_deadline);

        $stage1Range = $season?->stage1PeriodLabel() ?? 'Belum diatur';
        $stage2Range = $season?->stage2PeriodLabel() ?? 'Belum diatur';
        $mutDateLabel = $season?->mutation_deadline ? HajjSeason::formatDateShort($season->mutation_deadline) : 'Sesuai SE';

        $analytics = app(ReadinessAnalyticsService::class);
        $filters = $this->filters ?? [];
        $cardClickAttrs = [
            'class' => 'cursor-pointer transition duration-150 hover:ring-2 hover:ring-[#b8941e]/60 hover:shadow-md',
            'title' => 'Klik untuk membuka daftar jamaah terkait di Monitoring Jamaah',
        ];

        return [
            Stat::make("Pelunasan Tahap I ({$stage1Range})", $d1['label'])
                ->description("Tahap I belum lunas Bipih: {$thp1Pending} jamaah")
                ->descriptionIcon('heroicon-m-clock')
                ->color($thp1Pending > 0 ? $d1['color'] : 'success')
                ->url($analytics->monitoringUrl($filters, [
                    'exclude_mutasi_keluar' => ['isActive' => true],
                    'repayment_stage' => ['value' => 'TAHAP_1'],
                    'departure_status' => ['values' => ['BERANGKAT']],
                    'payment_status' => ['value' => 'BELUM_LUNAS'],
                ]))
                ->extraAttributes($cardClickAttrs),

            Stat::make('Entri Gabung & Pendamping (SISKOHAT)', $d2['label'])
                ->description("Usulan menunggu proses: {$mergerPending} dari {$mergerTotal} pengajuan")
                ->descriptionIcon('heroicon-m-user-group')
                ->color($mergerPending > 0 ? $d2['color'] : 'success')
                ->url($analytics->monitoringUrl($filters, [], 'penggabungan_pendampingan'))
                ->extraAttributes($cardClickAttrs),

            Stat::make("Pelunasan Tahap II ({$stage2Range})", $d3['label'])
                ->description("Total Tahap II: {$thp2Total} • Belum lunas (Thp I & II): {$finalUnpaid}")
                ->descriptionIcon('heroicon-m-exclamation-circle')
                ->color($finalUnpaid > 0 ? $d3['color'] : 'success')
                ->url($analytics->monitoringUrl($filters, [
                    'exclude_mutasi_keluar' => ['isActive' => true],
                    'departure_status' => ['values' => ['BERANGKAT']],
                    'payment_status' => ['value' => 'BELUM_LUNAS'],
                ]))
                ->extraAttributes($cardClickAttrs),

            Stat::make('Paspor & Mutasi', $dPaspor['label'])
                ->description("Paspor belum: {$pasporPending} • Mutasi: {$mutPending} proses ({$mutOut} klr/{$mutIn} msk, batas {$mutDateLabel})")
                ->descriptionIcon('heroicon-m-identification')
                ->color(($pasporPending > 0 || $mutPending > 0) ? $dPaspor['color'] : 'success')
                ->url($analytics->monitoringUrl($filters, [
                    'exclude_mutasi_keluar' => ['isActive' => true],
                    'departure_status' => ['values' => ['BERANGKAT']],
                    'passport_collected' => ['value' => 'BELUM'],
                ]))
                ->extraAttributes($cardClickAttrs),
        ];
    }
}
