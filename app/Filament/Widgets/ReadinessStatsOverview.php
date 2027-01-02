<?php

namespace App\Filament\Widgets;

use App\Models\HajjSeason;
use App\Models\PilgrimPayment;
use App\Services\Dashboard\ReadinessAnalyticsService;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class ReadinessStatsOverview extends BaseWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 1;

    protected static ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $analytics = app(ReadinessAnalyticsService::class);
        $filters = $this->filters ?? [];
        $season = ! empty($filters['hajj_season_id'])
            ? HajjSeason::find((int) $filters['hajj_season_id'])
            : HajjSeason::active();
        $allocatedQuota = (int) ($season?->allocated_quota ?? 0);
        $user = auth()->user();
        $isCityWide = empty($filters['district_id'])
            && empty($filters['kbihu_id'])
            && empty($filters['quota_category'])
            && ! $user?->isAdminKbihu()
            && ! $user?->isPetugasKua();
        $joined = $analytics->baseJoinedQuery($filters);
        $notOut = ReadinessAnalyticsService::NOT_MUTATED_OUT_SQL;
        $activeNonTunda = ReadinessAnalyticsService::ACTIVE_NON_TUNDA_SQL;
        $damLnSql = PilgrimPayment::DAM_LUAR_NEGERI_SQL;
        $damDnSql = PilgrimPayment::DAM_DALAM_NEGERI_SQL;
        $damPuasaSql = PilgrimPayment::DAM_PUASA_SQL;
        $damIfradSql = PilgrimPayment::DAM_HAJI_IFRAD_SQL;

        $row = (clone $joined)->selectRaw("
            SUM(CASE WHEN {$notOut} THEN 1 ELSE 0 END) AS total_active,
            SUM(CASE WHEN NOT ({$notOut}) THEN 1 ELSE 0 END) AS mutasi_keluar,
            SUM(CASE WHEN {$notOut} AND e.mutation_status IN ('MUTASI_MASUK_PROSES', 'MUTASI_MASUK_SELESAI') THEN 1 ELSE 0 END) AS mutasi_masuk,
            SUM(CASE WHEN {$notOut} AND e.departure_status = 'BERANGKAT' THEN 1 ELSE 0 END) AS berangkat,
            SUM(CASE WHEN {$notOut} AND e.departure_status = 'TUNDA' THEN 1 ELSE 0 END) AS tunda,
            SUM(CASE WHEN {$activeNonTunda} AND h.istithaah_status IN ('MEMENUHI', 'MEMENUHI_DENGAN_PENDAMPINGAN') THEN 1 ELSE 0 END) AS istithaah,
            SUM(CASE WHEN NOT ({$notOut}) AND h.istithaah_status IN ('MEMENUHI', 'MEMENUHI_DENGAN_PENDAMPINGAN') THEN 1 ELSE 0 END) AS istithaah_mut_out,
            SUM(CASE WHEN {$notOut} AND e.departure_status IN ('TUNDA', 'BATAL', 'WAFAT') AND h.istithaah_status IN ('MEMENUHI', 'MEMENUHI_DENGAN_PENDAMPINGAN') THEN 1 ELSE 0 END) AS istithaah_tunda_batal,
            SUM(CASE WHEN h.istithaah_status IN ('MEMENUHI', 'MEMENUHI_DENGAN_PENDAMPINGAN') THEN 1 ELSE 0 END) AS istithaah_all,
            SUM(CASE WHEN {$activeNonTunda} AND pay.payment_status = 'LUNAS' THEN 1 ELSE 0 END) AS lunas,
            SUM(CASE WHEN NOT ({$notOut}) AND pay.payment_status = 'LUNAS' THEN 1 ELSE 0 END) AS lunas_mut_out,
            SUM(CASE WHEN {$notOut} AND e.departure_status IN ('TUNDA', 'BATAL', 'WAFAT') AND pay.payment_status = 'LUNAS' THEN 1 ELSE 0 END) AS lunas_tunda_batal,
            SUM(CASE WHEN {$activeNonTunda} AND pay.dam_status = 'SUDAH' THEN 1 ELSE 0 END) AS dam_sudah,
            SUM(CASE WHEN {$activeNonTunda} AND pay.dam_status = 'SUDAH' AND {$damLnSql} THEN 1 ELSE 0 END) AS dam_luar_negeri,
            SUM(CASE WHEN {$activeNonTunda} AND pay.dam_status = 'SUDAH' AND {$damDnSql} THEN 1 ELSE 0 END) AS dam_dalam_negeri,
            SUM(CASE WHEN {$activeNonTunda} AND pay.dam_status = 'SUDAH' AND {$damPuasaSql} THEN 1 ELSE 0 END) AS dam_puasa,
            SUM(CASE WHEN {$activeNonTunda} AND pay.dam_status = 'SUDAH' AND {$damIfradSql} THEN 1 ELSE 0 END) AS dam_haji_ifrad,
            SUM(CASE WHEN {$notOut} AND (d.passport_status = 'SUDAH' OR d.passport_collected_at IS NOT NULL) THEN 1 ELSE 0 END) AS paspor_terkumpul,
            SUM(CASE WHEN {$notOut} AND e.departure_status = 'BERANGKAT' AND (d.passport_status = 'SUDAH' OR d.passport_collected_at IS NOT NULL) THEN 1 ELSE 0 END) AS paspor_berangkat,
            SUM(CASE WHEN {$notOut} AND d.verification_status = 'TERIMA' AND d.biovisa_status = 'SUDAH' THEN 1 ELSE 0 END) AS visa_terima,
            SUM(CASE WHEN {$notOut}
                AND e.departure_status = 'BERANGKAT'
                AND h.istithaah_status IN ('MEMENUHI', 'MEMENUHI_DENGAN_PENDAMPINGAN')
                AND pay.payment_status = 'LUNAS'
                AND d.verification_status = 'TERIMA'
                AND d.biovisa_status = 'SUDAH'
                THEN 1 ELSE 0 END) AS ready_to_fly
        ")->first();

        $totalActive = (int) ($row->total_active ?? 0);
        $mutasiKeluar = (int) ($row->mutasi_keluar ?? 0);
        $mutasiMasuk = (int) ($row->mutasi_masuk ?? 0);
        $berangkat = (int) ($row->berangkat ?? 0);
        $tunda = (int) ($row->tunda ?? 0);
        $istithaah = (int) ($row->istithaah ?? 0);
        $istithaahAll = (int) ($row->istithaah_all ?? 0);
        $istithaahMutOut = (int) ($row->istithaah_mut_out ?? 0);
        $istithaahTundaBatal = (int) ($row->istithaah_tunda_batal ?? 0);
        $lunas = (int) ($row->lunas ?? 0);
        $lunasMutOut = (int) ($row->lunas_mut_out ?? 0);
        $lunasTundaBatal = (int) ($row->lunas_tunda_batal ?? 0);
        $damSudah = (int) ($row->dam_sudah ?? 0);
        $damLuarNegeri = (int) ($row->dam_luar_negeri ?? 0);
        $damDalamNegeri = (int) ($row->dam_dalam_negeri ?? 0);
        $damPuasa = (int) ($row->dam_puasa ?? 0);
        $damHajiIfrad = (int) ($row->dam_haji_ifrad ?? 0);
        $pasporTerkumpul = (int) ($row->paspor_terkumpul ?? 0);
        $pasporBerangkatTerkumpul = (int) ($row->paspor_berangkat ?? 0);
        $pasporBelumBerangkat = max(0, $berangkat - $pasporBerangkatTerkumpul);
        $visaTerima = (int) ($row->visa_terima ?? 0);
        $readyToFly = (int) ($row->ready_to_fly ?? 0);

        $criticalMitigations = (clone $joined)
            ->join('mitigation_cases as mc', 'mc.enrollment_id', '=', 'e.id')
            ->whereRaw($notOut)
            ->whereIn('mc.status', ['OPEN', 'IN_PROGRESS', 'WAITING_JAMAAH'])
            ->whereIn('mc.severity', ['CRITICAL', 'HIGH'])
            ->count();

        $pctBerangkat = $totalActive > 0 ? round(($berangkat / $totalActive) * 100) : 0;
        $pctLunas = $berangkat > 0 ? round(($lunas / $berangkat) * 100) : 0;
        $useQuotaTarget = $isCityWide && $allocatedQuota > 0;
        $sisaKuota = $useQuotaTarget ? max(0, $allocatedQuota - $lunas) : 0;
        $pctKuotaLunas = $useQuotaTarget ? round(($lunas / $allocatedQuota) * 100) : $pctLunas;
        $pctDam = $lunas > 0 ? round(($damSudah / $lunas) * 100) : ($berangkat > 0 ? round(($damSudah / $berangkat) * 100) : 0);
        $pctPaspor = $berangkat > 0 ? round(($pasporBerangkatTerkumpul / $berangkat) * 100) : 0;

        $istithaahExtras = [];
        if ($istithaahMutOut > 0) {
            $istithaahExtras[] = "Mutasi keluar: +{$istithaahMutOut}";
        }
        if ($istithaahTundaBatal > 0) {
            $istithaahExtras[] = "Tunda/Batal: {$istithaahTundaBatal}";
        }
        $istithaahDesc = 'Hasil Siskohatkes (Aktif)'
            . ($istithaahExtras !== [] ? ' • ' . implode(' • ', $istithaahExtras) : '');

        $lunasExtras = [];
        if ($lunasMutOut > 0) {
            $lunasExtras[] = "Mutasi keluar: +{$lunasMutOut}";
        }
        if ($lunasTundaBatal > 0) {
            $lunasExtras[] = "Tunda/Batal: {$lunasTundaBatal}";
        }
        $lunasBaseDesc = $useQuotaTarget
            ? "Serapan Kuota: {$pctKuotaLunas}% • " . ($sisaKuota > 0 ? "Sisa Kuota: {$sisaKuota}" : 'Kuota Terpenuhi')
            : "{$pctLunas}% dari aktif Berangkat";
        $lunasDesc = $lunasBaseDesc
            . ($lunasExtras !== [] ? ' • ' . implode(' • ', $lunasExtras) : '');

        $berangkatDesc = $useQuotaTarget
            ? "Alokasi Kuota: {$allocatedQuota} • Berhak Lunas: {$totalActive} • Ready: {$readyToFly} • Mutasi: -{$mutasiKeluar} | +{$mutasiMasuk}"
            : "Kuota Aktif: {$totalActive} ({$pctBerangkat}%) • Ready: {$readyToFly} • Mutasi Keluar: -{$mutasiKeluar} | Masuk: +{$mutasiMasuk}";

        $cardClickAttrs = [
            'class' => 'cursor-pointer transition duration-150 hover:ring-2 hover:ring-[#b8941e]/60 hover:shadow-md',
            'title' => 'Klik untuk membuka daftar jamaah sesuai filter di Monitoring Jamaah',
        ];

        return [
            Stat::make('Jamaah Aktif Siap Berangkat', number_format($berangkat))
                ->description($berangkatDesc)
                ->descriptionIcon('heroicon-m-users')
                ->color('primary')
                ->url($analytics->monitoringUrl($filters, [
                    'exclude_mutasi_keluar' => ['isActive' => true],
                    'departure_status' => ['values' => ['BERANGKAT']],
                ]))
                ->extraAttributes($cardClickAttrs),

            Stat::make('Pengumpulan Paspor', number_format($pasporTerkumpul))
                ->description("Aktif Berangkat: {$pasporBerangkatTerkumpul}/{$berangkat} ({$pctPaspor}%) • Belum kumpul: {$pasporBelumBerangkat}")
                ->descriptionIcon('heroicon-m-document-check')
                ->color($pctPaspor >= 80 ? 'success' : 'warning')
                ->url($analytics->monitoringUrl($filters, [
                    'exclude_mutasi_keluar' => ['isActive' => true],
                    'passport_collected' => ['value' => 'SUDAH'],
                ]))
                ->extraAttributes($cardClickAttrs),

            Stat::make('Memenuhi Istithaah', number_format($istithaah))
                ->description($istithaahDesc)
                ->descriptionIcon('heroicon-m-heart')
                ->color('info')
                ->url($analytics->monitoringUrl($filters, [
                    'exclude_mutasi_keluar' => ['isActive' => true],
                    'departure_status' => ['values' => ['BERANGKAT', 'BELUM_KONFIRMASI']],
                    'istithaah' => ['values' => ['MEMENUHI', 'MEMENUHI_DENGAN_PENDAMPINGAN']],
                ]))
                ->extraAttributes($cardClickAttrs),

            Stat::make('Sudah Lunas BPIH', $useQuotaTarget ? number_format($lunas) . ' / ' . number_format($allocatedQuota) : number_format($lunas))
                ->description($lunasDesc)
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success')
                ->url($analytics->monitoringUrl($filters, [
                    'exclude_mutasi_keluar' => ['isActive' => true],
                    'departure_status' => ['values' => ['BERANGKAT', 'BELUM_KONFIRMASI']],
                    'payment_status' => ['value' => 'LUNAS'],
                ]))
                ->extraAttributes($cardClickAttrs),

            Stat::make('Sudah Bayar / Konfirmasi DAM', number_format($damSudah))
                ->description("{$pctDam}% dari Lunas • LN: {$damLuarNegeri} • DN: {$damDalamNegeri} • Puasa: {$damPuasa} • Ifrad: {$damHajiIfrad}")
                ->descriptionIcon('heroicon-m-check-badge')
                ->color($damSudah > 0 ? 'success' : 'gray')
                ->url($analytics->monitoringUrl($filters, [
                    'exclude_mutasi_keluar' => ['isActive' => true],
                    'departure_status' => ['values' => ['BERANGKAT', 'BELUM_KONFIRMASI']],
                    'dam_status' => ['value' => 'SUDAH'],
                ]))
                ->extraAttributes($cardClickAttrs),

            Stat::make('Paspor & BioVisa Terima', number_format($visaTerima))
                ->description('Lolos verifikasi dokumen & BioVisa')
                ->descriptionIcon('heroicon-m-identification')
                ->color('success')
                ->url($analytics->monitoringUrl($filters, [
                    'exclude_mutasi_keluar' => ['isActive' => true],
                    'visa_complete' => ['isActive' => true],
                ]))
                ->extraAttributes($cardClickAttrs),

            Stat::make('Mitigasi Kritis & Tinggi', number_format($criticalMitigations))
                ->description('Kasus aktif perlu tindak lanjut segera')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($criticalMitigations > 0 ? 'danger' : 'success')
                ->url($analytics->monitoringUrl($filters, [
                    'exclude_mutasi_keluar' => ['isActive' => true],
                    'critical_mitigation' => ['isActive' => true],
                ]))
                ->extraAttributes($cardClickAttrs),
        ];
    }
}
