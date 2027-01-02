<?php

namespace App\Http\Controllers;

use App\Models\DelayReason;
use App\Models\District;
use App\Models\HajjSeason;
use App\Models\Kbihu;
use App\Models\Kloter;
use App\Models\MitigationRule;
use App\Models\PilgrimPayment;
use App\Models\Subdistrict;
use App\Services\Dashboard\ReadinessAnalyticsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LandingController extends Controller
{
    public function index(Request $request)
    {
        $seasons = HajjSeason::orderByDesc('hijri_year')->get();
        $activeSeason = $seasons->firstWhere('id', (int) $request->integer('season_id'))
            ?? HajjSeason::active();

        $selectedDistrictId = $request->filled('district_id') ? (int) $request->integer('district_id') : null;
        $selectedKbihuId = $request->filled('kbihu_id') ? (int) $request->integer('kbihu_id') : null;
        $selectedQuotaGroup = (string) $request->query('quota_group', 'all');
        if (! in_array($selectedQuotaGroup, ['all', 'urut_porsi_lansia', 'cadangan', 'penggabungan'], true)) {
            $selectedQuotaGroup = 'all';
        }

        $baseJoin = DB::table('pilgrim_enrollments as e')
            ->join('pilgrims as p', function ($join) {
                $join->on('p.id', '=', 'e.pilgrim_id')->whereNull('p.deleted_at');
            })
            ->leftJoin('pilgrim_health_records as h', 'h.enrollment_id', '=', 'e.id')
            ->leftJoin('pilgrim_payments as pay', 'pay.enrollment_id', '=', 'e.id')
            ->leftJoin('pilgrim_documents as d', 'd.enrollment_id', '=', 'e.id')
            ->where('e.is_eligible_repayment', true);

        if ($activeSeason) {
            $baseJoin->where('e.hajj_season_id', $activeSeason->id);
        }
        if ($selectedDistrictId) {
            $baseJoin->where('p.district_id', $selectedDistrictId);
        }
        if ($selectedKbihuId) {
            $baseJoin->where('e.kbihu_id', $selectedKbihuId);
        }

        $notOut = ReadinessAnalyticsService::NOT_MUTATED_OUT_SQL;
        $isPenggabunganSql = "(e.quota_category IN ('PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA') OR COALESCE(e.stage2_reason, '') IN ('PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA'))";
        $isUrutPorsiSql = "(e.quota_category IN ('URUT_PORSI', 'LANSIA', 'LUNAS_TUNDA') AND NOT {$isPenggabunganSql})";
        $isCadanganSql = "(e.quota_category = 'CADANGAN' AND NOT {$isPenggabunganSql})";

        // Hitung jumlah badge untuk 4 Tab Switcher (tetap utuh sebelum disaring oleh quota_group)
        $tabRow = (clone $baseJoin)->selectRaw("
            SUM(CASE WHEN {$notOut} THEN 1 ELSE 0 END) AS all_cnt,
            SUM(CASE WHEN {$notOut} AND {$isUrutPorsiSql} THEN 1 ELSE 0 END) AS urut_cnt,
            SUM(CASE WHEN {$notOut} AND {$isCadanganSql} THEN 1 ELSE 0 END) AS cad_cnt,
            SUM(CASE WHEN {$notOut} AND {$isPenggabunganSql} THEN 1 ELSE 0 END) AS gab_cnt
        ")->first();

        $quotaTabs = [
            'all' => (int) ($tabRow->all_cnt ?? 0),
            'urut_porsi_lansia' => (int) ($tabRow->urut_cnt ?? 0),
            'cadangan' => (int) ($tabRow->cad_cnt ?? 0),
            'penggabungan' => (int) ($tabRow->gab_cnt ?? 0),
        ];

        $quotaGroupSql = match ($selectedQuotaGroup) {
            'urut_porsi_lansia' => $isUrutPorsiSql,
            'cadangan' => $isCadanganSql,
            'penggabungan' => $isPenggabunganSql,
            default => null,
        };

        if ($quotaGroupSql !== null) {
            $baseJoin->whereRaw($quotaGroupSql);
        }

        $lansiaCutoff = now()->subYears(65)->toDateString();
        $activeNonTunda = ReadinessAnalyticsService::ACTIVE_NON_TUNDA_SQL;

        $damLnSql = PilgrimPayment::DAM_LUAR_NEGERI_SQL;
        $damDnSql = PilgrimPayment::DAM_DALAM_NEGERI_SQL;
        $damPuasaSql = PilgrimPayment::DAM_PUASA_SQL;
        $damIfradSql = PilgrimPayment::DAM_HAJI_IFRAD_SQL;

        // 1. Single aggregate query for ALL KPIs, Demographics, and Split Breakdown (Urut Porsi/Lansia vs Cadangan vs Penggabungan)
        $kpi = (clone $baseJoin)->selectRaw("
            SUM(CASE WHEN {$notOut} THEN 1 ELSE 0 END) AS total_active,
            SUM(CASE WHEN {$notOut} AND e.departure_status = 'BERANGKAT' THEN 1 ELSE 0 END) AS berangkat,
            SUM(CASE WHEN {$notOut} AND e.departure_status = 'BELUM_KONFIRMASI' THEN 1 ELSE 0 END) AS belum_konfirmasi,
            SUM(CASE WHEN {$notOut} AND e.departure_status = 'TUNDA' THEN 1 ELSE 0 END) AS tunda,
            SUM(CASE WHEN {$notOut} AND e.departure_status IN ('BATAL', 'WAFAT') THEN 1 ELSE 0 END) AS batal_wafat,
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
                THEN 1 ELSE 0 END) AS ready_to_fly,
            SUM(CASE WHEN {$notOut} AND p.gender = 'L' THEN 1 ELSE 0 END) AS male_count,
            SUM(CASE WHEN {$notOut} AND p.gender = 'P' THEN 1 ELSE 0 END) AS female_count,
            SUM(CASE WHEN {$notOut} AND p.birth_date IS NOT NULL AND DATE(p.birth_date) <= ? THEN 1 ELSE 0 END) AS lansia_count,
            SUM(CASE WHEN {$notOut} AND {$isUrutPorsiSql} THEN 1 ELSE 0 END) AS reguler_count,
            SUM(CASE WHEN {$notOut} AND {$isCadanganSql} THEN 1 ELSE 0 END) AS cadangan_count,
            SUM(CASE WHEN {$notOut} AND e.repayment_stage = 'TAHAP_1' THEN 1 ELSE 0 END) AS tahap1_count,
            SUM(CASE WHEN {$notOut} AND e.repayment_stage = 'TAHAP_2' THEN 1 ELSE 0 END) AS tahap2_count,
            SUM(CASE WHEN {$notOut} AND e.is_system_failure = 1 THEN 1 ELSE 0 END) AS gagal_sistem_count,
            SUM(CASE WHEN {$notOut} AND e.departure_status = 'BERANGKAT' AND {$isUrutPorsiSql} THEN 1 ELSE 0 END) AS reg_berangkat,
            SUM(CASE WHEN {$notOut} AND e.departure_status = 'BERANGKAT' AND {$isCadanganSql} THEN 1 ELSE 0 END) AS cad_berangkat,
            SUM(CASE WHEN {$notOut} AND e.departure_status = 'BERANGKAT' AND {$isPenggabunganSql} THEN 1 ELSE 0 END) AS gab_berangkat,
            SUM(CASE WHEN {$activeNonTunda} AND h.istithaah_status IN ('MEMENUHI', 'MEMENUHI_DENGAN_PENDAMPINGAN') AND {$isUrutPorsiSql} THEN 1 ELSE 0 END) AS reg_istithaah,
            SUM(CASE WHEN {$activeNonTunda} AND h.istithaah_status IN ('MEMENUHI', 'MEMENUHI_DENGAN_PENDAMPINGAN') AND {$isCadanganSql} THEN 1 ELSE 0 END) AS cad_istithaah,
            SUM(CASE WHEN {$activeNonTunda} AND h.istithaah_status IN ('MEMENUHI', 'MEMENUHI_DENGAN_PENDAMPINGAN') AND {$isPenggabunganSql} THEN 1 ELSE 0 END) AS gab_istithaah,
            SUM(CASE WHEN {$activeNonTunda} AND pay.payment_status = 'LUNAS' AND {$isUrutPorsiSql} THEN 1 ELSE 0 END) AS reg_lunas,
            SUM(CASE WHEN {$activeNonTunda} AND pay.payment_status = 'LUNAS' AND {$isCadanganSql} THEN 1 ELSE 0 END) AS cad_lunas,
            SUM(CASE WHEN {$activeNonTunda} AND pay.payment_status = 'LUNAS' AND {$isPenggabunganSql} THEN 1 ELSE 0 END) AS gab_lunas,
            SUM(CASE WHEN {$notOut} AND (d.passport_status = 'SUDAH' OR d.passport_collected_at IS NOT NULL) AND {$isUrutPorsiSql} THEN 1 ELSE 0 END) AS reg_paspor,
            SUM(CASE WHEN {$notOut} AND (d.passport_status = 'SUDAH' OR d.passport_collected_at IS NOT NULL) AND {$isCadanganSql} THEN 1 ELSE 0 END) AS cad_paspor,
            SUM(CASE WHEN {$notOut} AND (d.passport_status = 'SUDAH' OR d.passport_collected_at IS NOT NULL) AND {$isPenggabunganSql} THEN 1 ELSE 0 END) AS gab_paspor,
            SUM(CASE WHEN {$notOut} AND d.verification_status = 'TERIMA' AND d.biovisa_status = 'SUDAH' AND {$isUrutPorsiSql} THEN 1 ELSE 0 END) AS reg_visa,
            SUM(CASE WHEN {$notOut} AND d.verification_status = 'TERIMA' AND d.biovisa_status = 'SUDAH' AND {$isCadanganSql} THEN 1 ELSE 0 END) AS cad_visa,
            SUM(CASE WHEN {$notOut} AND d.verification_status = 'TERIMA' AND d.biovisa_status = 'SUDAH' AND {$isPenggabunganSql} THEN 1 ELSE 0 END) AS gab_visa,
            SUM(CASE WHEN {$notOut} AND e.departure_status = 'BERANGKAT' AND h.istithaah_status IN ('MEMENUHI', 'MEMENUHI_DENGAN_PENDAMPINGAN') AND pay.payment_status = 'LUNAS' AND d.verification_status = 'TERIMA' AND d.biovisa_status = 'SUDAH' AND {$isUrutPorsiSql} THEN 1 ELSE 0 END) AS reg_ready,
            SUM(CASE WHEN {$notOut} AND e.departure_status = 'BERANGKAT' AND h.istithaah_status IN ('MEMENUHI', 'MEMENUHI_DENGAN_PENDAMPINGAN') AND pay.payment_status = 'LUNAS' AND d.verification_status = 'TERIMA' AND d.biovisa_status = 'SUDAH' AND {$isCadanganSql} THEN 1 ELSE 0 END) AS cad_ready,
            SUM(CASE WHEN {$notOut} AND e.departure_status = 'BERANGKAT' AND h.istithaah_status IN ('MEMENUHI', 'MEMENUHI_DENGAN_PENDAMPINGAN') AND pay.payment_status = 'LUNAS' AND d.verification_status = 'TERIMA' AND d.biovisa_status = 'SUDAH' AND {$isPenggabunganSql} THEN 1 ELSE 0 END) AS gab_ready
        ", [$lansiaCutoff])->first();

        $total = (int) ($kpi->total_active ?? 0);
        $berangkat = (int) ($kpi->berangkat ?? 0);
        $belumKonfirmasi = (int) ($kpi->belum_konfirmasi ?? 0);
        $tunda = (int) ($kpi->tunda ?? 0);
        $batalWafat = (int) ($kpi->batal_wafat ?? 0);
        $istithaah = (int) ($kpi->istithaah ?? 0);
        $istithaahAll = (int) ($kpi->istithaah_all ?? 0);
        $istithaahMutOut = (int) ($kpi->istithaah_mut_out ?? 0);
        $istithaahTundaBatal = (int) ($kpi->istithaah_tunda_batal ?? 0);
        $lunas = (int) ($kpi->lunas ?? 0);
        $lunasMutOut = (int) ($kpi->lunas_mut_out ?? 0);
        $lunasTundaBatal = (int) ($kpi->lunas_tunda_batal ?? 0);
        $damSudah = (int) ($kpi->dam_sudah ?? 0);
        $damLuarNegeri = (int) ($kpi->dam_luar_negeri ?? 0);
        $damDalamNegeri = (int) ($kpi->dam_dalam_negeri ?? 0);
        $damPuasa = (int) ($kpi->dam_puasa ?? 0);
        $damHajiIfrad = (int) ($kpi->dam_haji_ifrad ?? 0);
        $pasporTerkumpul = (int) ($kpi->paspor_terkumpul ?? 0);
        $pasporBerangkatTerkumpul = (int) ($kpi->paspor_berangkat ?? 0);
        $pasporBelumBerangkat = max(0, $berangkat - $pasporBerangkatTerkumpul);
        $visaTerima = (int) ($kpi->visa_terima ?? 0);
        $readyToFly = (int) ($kpi->ready_to_fly ?? 0);
        $jamaahPendampingan = max(0, $berangkat - $readyToFly);

        $allocatedQuota = (int) ($activeSeason?->allocated_quota ?? 0);
        $isCityWideAll = ! $selectedDistrictId && ! $selectedKbihuId && $selectedQuotaGroup === 'all';
        $sisaKuota = $allocatedQuota > 0 ? max(0, $allocatedQuota - $lunas) : 0;
        $pctKuotaLunas = $allocatedQuota > 0 ? (int) round(($lunas / $allocatedQuota) * 100) : 0;

        $pctBerangkat = $total > 0 ? (int) round(($berangkat / $total) * 100) : 0;
        $pctIstithaah = $berangkat > 0 ? (int) round(($istithaah / $berangkat) * 100) : 0;
        $pctLunas = $berangkat > 0 ? (int) round(($lunas / $berangkat) * 100) : 0;
        $pctDam = $lunas > 0 ? (int) round(($damSudah / $lunas) * 100) : ($berangkat > 0 ? (int) round(($damSudah / $berangkat) * 100) : 0);
        $pctPaspor = $berangkat > 0 ? (int) round(($pasporBerangkatTerkumpul / $berangkat) * 100) : 0;
        $pctVisa = $berangkat > 0 ? (int) round(($visaTerima / $berangkat) * 100) : 0;
        $pctReady = $berangkat > 0 ? (int) round(($readyToFly / $berangkat) * 100) : 0;

        // 2. Chart 1: Readiness Funnel
        $funnelChart = [
            'categories' => [
                'Total Terdata',
                'Konfirmasi Berangkat',
                'Memenuhi Istithaah',
                'Sudah Lunas BPIH',
                'Paspor & BioVisa Terima',
                'Siap Berangkat (Ready)',
            ],
            'data' => [$total, $berangkat, $istithaah, $lunas, $visaTerima, $readyToFly],
        ];

        // 3. Single GROUP BY query for BOTH KBIHU Progress AND Passport Collection (replaces 70+ queries)
        $kbihus = Kbihu::orderBy('id')->get();
        $kbihuRows = (clone $baseJoin)
            ->selectRaw("
                COALESCE(e.kbihu_id, 0) AS kbihu_key,
                COUNT(*) AS k_total,
                SUM(CASE WHEN e.departure_status = 'BERANGKAT' THEN 1 ELSE 0 END) AS k_berangkat,
                SUM(CASE WHEN {$activeNonTunda} AND pay.payment_status = 'LUNAS' THEN 1 ELSE 0 END) AS k_lunas,
                SUM(CASE WHEN e.departure_status = 'BERANGKAT' AND (pay.id IS NULL OR pay.payment_status != 'LUNAS') THEN 1 ELSE 0 END) AS k_belum_lunas,
                SUM(CASE WHEN e.departure_status = 'BELUM_KONFIRMASI' AND (pay.id IS NULL OR pay.payment_status != 'LUNAS') THEN 1 ELSE 0 END) AS k_belum_konf,
                SUM(CASE WHEN e.departure_status IN ('TUNDA', 'BATAL', 'WAFAT', 'MUTASI_KELUAR') THEN 1 ELSE 0 END) AS k_tunda_batal,
                SUM(CASE WHEN {$notOut} THEN 1 ELSE 0 END) AS k_active_total,
                SUM(CASE WHEN {$notOut} AND d.passport_status = 'SUDAH' AND d.verification_status = 'TERIMA' THEN 1 ELSE 0 END) AS p_accepted,
                SUM(CASE WHEN {$notOut} AND (d.passport_status = 'SUDAH' OR d.passport_collected_at IS NOT NULL) AND d.verification_status != 'TERIMA' THEN 1 ELSE 0 END) AS p_other,
                SUM(CASE WHEN {$notOut} AND e.departure_status = 'BERANGKAT' AND (d.id IS NULL OR (d.passport_status != 'SUDAH' AND d.passport_collected_at IS NULL)) THEN 1 ELSE 0 END) AS p_belum_berangkat,
                SUM(CASE WHEN {$notOut} AND e.departure_status = 'BELUM_KONFIRMASI' AND (d.id IS NULL OR (d.passport_status != 'SUDAH' AND d.passport_collected_at IS NULL)) THEN 1 ELSE 0 END) AS p_belum_konf
            ")
            ->groupByRaw('COALESCE(e.kbihu_id, 0)')
            ->get()
            ->keyBy('kbihu_key');

        $kbihuCategories = [];
        $kbihuLunas = [];
        $kbihuBelumLunas = [];
        $kbihuBelumKonf = [];
        $kbihuTundaBatal = [];
        $kbihuSummary = [];

        $pasporCategories = [];
        $pasporAccepted = [];
        $pasporOther = [];
        $pasporBelumBerangkatList = [];
        $pasporBelumKonfList = [];

        foreach ($kbihus as $kbihu) {
            $r = $kbihuRows->get($kbihu->id);
            $kTotal = (int) ($r->k_total ?? 0);
            $kBerangkat = (int) ($r->k_berangkat ?? 0);
            $kLunas = (int) ($r->k_lunas ?? 0);
            $kBelum = (int) ($r->k_belum_lunas ?? 0);
            $kBelumKonf = (int) ($r->k_belum_konf ?? 0);
            $kTunda = (int) ($r->k_tunda_batal ?? 0);
            $shortName = str_replace('KBIHU ', '', $kbihu->name);

            $kbihuCategories[] = $shortName;
            $kbihuLunas[] = $kLunas;
            $kbihuBelumLunas[] = $kBelum;
            $kbihuBelumKonf[] = $kBelumKonf;
            $kbihuTundaBatal[] = $kTunda;

            $kbihuSummary[] = [
                'name' => $kbihu->name,
                'total' => $kTotal,
                'berangkat' => $kBerangkat,
                'lunas' => $kLunas,
                'tunda' => $kTunda,
                'pct_lunas' => $kBerangkat > 0 ? (int) round(($kLunas / max($kBerangkat, $kLunas)) * 100) : ($kLunas > 0 ? 100 : 0),
            ];

            $pasporCategories[] = $shortName;
            $pasporAccepted[] = (int) ($r->p_accepted ?? 0);
            $pasporOther[] = (int) ($r->p_other ?? 0);
            $pasporBelumBerangkatList[] = (int) ($r->p_belum_berangkat ?? 0);
            $pasporBelumKonfList[] = (int) ($r->p_belum_konf ?? 0);
        }

        $noKbihuRow = $kbihuRows->get(0);
        if ($noKbihuRow && (int) $noKbihuRow->k_total > 0) {
            $nkBerangkat = (int) $noKbihuRow->k_berangkat;
            $nkLunas = (int) $noKbihuRow->k_lunas;

            $kbihuCategories[] = 'Belum Ada KBIHU';
            $kbihuLunas[] = $nkLunas;
            $kbihuBelumLunas[] = (int) $noKbihuRow->k_belum_lunas;
            $kbihuBelumKonf[] = (int) $noKbihuRow->k_belum_konf;
            $kbihuTundaBatal[] = (int) $noKbihuRow->k_tunda_batal;

            $kbihuSummary[] = [
                'name' => 'Belum Terpetakan KBIHU',
                'total' => (int) $noKbihuRow->k_total,
                'berangkat' => $nkBerangkat,
                'lunas' => $nkLunas,
                'tunda' => (int) $noKbihuRow->k_tunda_batal,
                'pct_lunas' => $nkBerangkat > 0 ? (int) round(($nkLunas / max($nkBerangkat, $nkLunas)) * 100) : ($nkLunas > 0 ? 100 : 0),
            ];
        }
        if ($noKbihuRow && (int) $noKbihuRow->k_active_total > 0) {
            $pasporCategories[] = 'Belum Ada KBIHU';
            $pasporAccepted[] = (int) $noKbihuRow->p_accepted;
            $pasporOther[] = (int) $noKbihuRow->p_other;
            $pasporBelumBerangkatList[] = (int) $noKbihuRow->p_belum_berangkat;
            $pasporBelumKonfList[] = (int) $noKbihuRow->p_belum_konf;
        }

        $kbihuChart = [
            'categories' => $kbihuCategories,
            'lunas' => $kbihuLunas,
            'belum_lunas' => $kbihuBelumLunas,
            'belum_konf' => $kbihuBelumKonf,
            'tunda_batal' => $kbihuTundaBatal,
        ];

        $passportChart = [
            'categories' => $pasporCategories,
            'accepted' => $pasporAccepted,
            'other' => $pasporOther,
            'belum_berangkat' => $pasporBelumBerangkatList,
            'belum_konf' => $pasporBelumKonfList,
        ];

        // 4. Single GROUP BY query for District Distribution + 1 query for District Mitigations (replaces 40+ queries)
        $districts = District::orderBy('name')->get();
        $districtRows = (clone $baseJoin)
            ->selectRaw("
                p.district_id,
                COUNT(*) AS d_total,
                SUM(CASE WHEN e.departure_status = 'BERANGKAT' THEN 1 ELSE 0 END) AS d_berangkat,
                SUM(CASE WHEN e.departure_status = 'BELUM_KONFIRMASI' THEN 1 ELSE 0 END) AS d_belum_konf,
                SUM(CASE WHEN e.departure_status = 'TUNDA' THEN 1 ELSE 0 END) AS d_tunda,
                SUM(CASE WHEN e.departure_status IN ('BATAL', 'WAFAT', 'MUTASI_KELUAR') THEN 1 ELSE 0 END) AS d_batal,
                SUM(CASE WHEN {$notOut} AND h.istithaah_status IN ('MEMENUHI', 'MEMENUHI_DENGAN_PENDAMPINGAN') THEN 1 ELSE 0 END) AS d_istithaah,
                SUM(CASE WHEN {$activeNonTunda} AND pay.payment_status = 'LUNAS' THEN 1 ELSE 0 END) AS d_lunas
            ")
            ->whereNotNull('p.district_id')
            ->groupBy('p.district_id')
            ->get()
            ->keyBy('district_id');

        $districtMitigationCounts = DB::table('mitigation_cases as mc')
            ->join('pilgrim_enrollments as e', 'e.id', '=', 'mc.enrollment_id')
            ->join('pilgrims as p', function ($join) {
                $join->on('p.id', '=', 'e.pilgrim_id')->whereNull('p.deleted_at');
            })
            ->where('e.is_eligible_repayment', true)
            ->whereIn('mc.status', ['OPEN', 'IN_PROGRESS', 'WAITING_JAMAAH'])
            ->when($activeSeason, fn ($q) => $q->where('e.hajj_season_id', $activeSeason->id))
            ->when($selectedDistrictId, fn ($q) => $q->where('p.district_id', $selectedDistrictId))
            ->when($selectedKbihuId, fn ($q) => $q->where('e.kbihu_id', $selectedKbihuId))
            ->when($quotaGroupSql, fn ($q) => $q->whereRaw($quotaGroupSql))
            ->whereNotNull('p.district_id')
            ->selectRaw('p.district_id, COUNT(*) AS cnt')
            ->groupBy('p.district_id')
            ->pluck('cnt', 'district_id');

        $districtCategories = [];
        $districtBerangkat = [];
        $districtBelumKonf = [];
        $districtTunda = [];
        $districtBatal = [];
        $districtSummary = [];

        foreach ($districts as $district) {
            $r = $districtRows->get($district->id);
            $dTotal = (int) ($r->d_total ?? 0);
            $dBerangkat = (int) ($r->d_berangkat ?? 0);
            $dBelumKonf = (int) ($r->d_belum_konf ?? 0);
            $dTunda = (int) ($r->d_tunda ?? 0);
            $dBatal = (int) ($r->d_batal ?? 0);

            $districtCategories[] = $district->name;
            $districtBerangkat[] = $dBerangkat;
            $districtBelumKonf[] = $dBelumKonf;
            $districtTunda[] = $dTunda;
            $districtBatal[] = $dBatal;

            $districtSummary[] = [
                'name' => $district->name,
                'total' => $dTotal,
                'berangkat' => $dBerangkat,
                'tunda' => $dTunda,
                'istithaah' => (int) ($r->d_istithaah ?? 0),
                'lunas' => (int) ($r->d_lunas ?? 0),
                'mitigasi' => (int) ($districtMitigationCounts[$district->id] ?? 0),
            ];
        }

        $districtChart = [
            'categories' => $districtCategories,
            'berangkat' => $districtBerangkat,
            'belum_konf' => $districtBelumKonf,
            'tunda' => $districtTunda,
            'batal_wafat' => $districtBatal,
        ];

        // 5. Single GROUP BY query for Mitigation Radar + Critical/High total (replaces 20 queries)
        $mitigationCategories = [
            'KESEHATAN' => 'Kesehatan',
            'DOKUMEN_VISA' => 'Dokumen & Visa',
            'PELUNASAN' => 'Pelunasan BPIH',
            'KUALITAS_DATA' => 'Kualitas Data',
            'LANSIA_PENDAMPINGAN' => 'Lansia',
            'KELUARGA_MAHRAM' => 'Keluarga/Mahram',
        ];

        $mitRows = DB::table('mitigation_cases as mc')
            ->join('pilgrim_enrollments as e', 'e.id', '=', 'mc.enrollment_id')
            ->join('pilgrims as p', function ($join) {
                $join->on('p.id', '=', 'e.pilgrim_id')->whereNull('p.deleted_at');
            })
            ->where('e.is_eligible_repayment', true)
            ->whereRaw($notOut)
            ->whereIn('mc.status', ['OPEN', 'IN_PROGRESS', 'WAITING_JAMAAH'])
            ->when($activeSeason, fn ($q) => $q->where('e.hajj_season_id', $activeSeason->id))
            ->when($selectedDistrictId, fn ($q) => $q->where('p.district_id', $selectedDistrictId))
            ->when($selectedKbihuId, fn ($q) => $q->where('e.kbihu_id', $selectedKbihuId))
            ->when($quotaGroupSql, fn ($q) => $q->whereRaw($quotaGroupSql))
            ->selectRaw("
                mc.category,
                SUM(CASE WHEN mc.severity = 'CRITICAL' THEN 1 ELSE 0 END) AS crit_cnt,
                SUM(CASE WHEN mc.severity = 'HIGH' THEN 1 ELSE 0 END) AS high_cnt,
                SUM(CASE WHEN mc.severity IN ('MEDIUM', 'LOW') THEN 1 ELSE 0 END) AS med_cnt
            ")
            ->groupBy('mc.category')
            ->get()
            ->keyBy('category');

        $criticalMitigations = 0;
        foreach ($mitRows as $mr) {
            $criticalMitigations += (int) $mr->crit_cnt + (int) $mr->high_cnt;
        }

        $mitCritical = [];
        $mitHigh = [];
        $mitMedium = [];
        foreach (array_keys($mitigationCategories) as $cat) {
            $mr = $mitRows->get($cat);
            $mitCritical[] = (int) ($mr->crit_cnt ?? 0);
            $mitHigh[] = (int) ($mr->high_cnt ?? 0);
            $mitMedium[] = (int) ($mr->med_cnt ?? 0);
        }

        $mitigationChart = [
            'categories' => array_values($mitigationCategories),
            'critical' => $mitCritical,
            'high' => $mitHigh,
            'medium' => $mitMedium,
        ];

        // 6. Single GROUP BY query for Delay Reasons Donut (replaces 10 queries)
        $delayCounts = (clone $baseJoin)
            ->whereIn('e.departure_status', ['TUNDA', 'BATAL', 'WAFAT'])
            ->selectRaw('COALESCE(e.delay_reason_id, 0) AS reason_key, COUNT(*) AS cnt')
            ->groupByRaw('COALESCE(e.delay_reason_id, 0)')
            ->pluck('cnt', 'reason_key');

        $delayLabels = [];
        $delaySeries = [];
        foreach (DelayReason::all() as $reason) {
            $count = (int) ($delayCounts[$reason->id] ?? 0);
            if ($count > 0) {
                $delayLabels[] = $reason->name;
                $delaySeries[] = $count;
            }
        }
        $noReasonCount = (int) ($delayCounts[0] ?? 0);
        if ($noReasonCount > 0) {
            $delayLabels[] = 'Alasan Belum Diisi';
            $delaySeries[] = $noReasonCount;
        }
        if (empty($delaySeries)) {
            $delayLabels = ['Belum Ada Data Tunda'];
            $delaySeries = [1];
            $delayHasData = false;
        } else {
            $delayHasData = true;
        }

        $delayChart = [
            'labels' => $delayLabels,
            'series' => $delaySeries,
            'has_data' => $delayHasData,
        ];

        // 7. Chart 6: Repayment & Verification Trend (2 lightweight indexed queries)
        $paidByDate = (clone $baseJoin)
            ->whereRaw($activeNonTunda)
            ->where('pay.payment_status', 'LUNAS')
            ->whereNotNull('pay.paid_at')
            ->selectRaw('DATE(pay.paid_at) AS dt, COUNT(*) AS total')
            ->groupBy('dt')
            ->pluck('total', 'dt')
            ->toArray();

        $verifByDate = (clone $baseJoin)
            ->whereRaw($notOut)
            ->whereNotNull('d.verified_at')
            ->selectRaw('DATE(d.verified_at) AS dt, COUNT(*) AS total')
            ->groupBy('dt')
            ->pluck('total', 'dt')
            ->toArray();

        $allDates = array_unique(array_merge(array_keys($paidByDate), array_keys($verifByDate)));
        sort($allDates);

        $trendChart = [
            'dates' => $allDates,
            'paid' => array_map(fn ($d) => (int) ($paidByDate[$d] ?? 0), $allDates),
            'verified' => array_map(fn ($d) => (int) ($verifByDate[$d] ?? 0), $allDates),
        ];

        // 8. Mutations & Kloter summary (1 single query for mutations)
        $mutSummary = $activeSeason
            ? DB::table('pilgrim_mutations')
                ->where('hajj_season_id', $activeSeason->id)
                ->where('status', '!=', 'DITOLAK')
                ->selectRaw("
                    SUM(CASE WHEN direction = 'KELUAR' AND status = 'SELESAI' THEN 1 ELSE 0 END) AS keluar,
                    SUM(CASE WHEN direction = 'MASUK' THEN 1 ELSE 0 END) AS masuk
                ")
                ->first()
            : null;
        $mutasiKeluarCount = (int) ($mutSummary->keluar ?? 0);
        $mutasiMasukCount = (int) ($mutSummary->masuk ?? 0);
        $kloterCount = $activeSeason ? Kloter::where('hajj_season_id', $activeSeason->id)->count() : 0;

        $today = Carbon::today();
        $buildDeadline = function (?Carbon $date, string $title, string $subtitle, ?string $dateRangeOverride = null) use ($today): array {
            $days = $date ? $today->diffInDays($date, false) : null;

            return [
                'title' => $title,
                'subtitle' => $subtitle,
                'date_fmt' => $dateRangeOverride ?? ($date ? HajjSeason::formatDateShort($date) : 'Sesuai SE Musim'),
                'days_left' => $days,
                'badge' => $days === null ? 'Fleksibel' : ($days < 0 ? 'Lewat ' . abs($days) . ' hari' : ($days === 0 ? 'Hari Ini' : "H-{$days}")),
                'urgent' => $days !== null && $days <= 7,
            ];
        };

        $hoursNote = $activeSeason?->repayment_hours ? " • {$activeSeason->repayment_hours}" : '';
        $deadlines = [
            $buildDeadline(
                $activeSeason?->stage1_deadline,
                'Pelunasan Tahap I',
                "Lunas Tunda, Urut Porsi, P. Lansia{$hoursNote}",
                $activeSeason?->stage1_deadline ? $activeSeason->stage1PeriodLabel() : null
            ),
            $buildDeadline(
                $activeSeason?->stage2_doc_deadline,
                'Entri Gabung & Pendampingan',
                'Batas entri SISKOHAT (Lansia, Disabilitas, Mahram/Keluarga)',
                $activeSeason?->stage2_doc_deadline ? 'Maks. ' . HajjSeason::formatDateShort($activeSeason->stage2_doc_deadline) : null
            ),
            $buildDeadline(
                $activeSeason?->final_deadline,
                'Pelunasan Tahap II',
                "Gagal Thp I, Gabung/Damping, Cadangan, KBIHU{$hoursNote}",
                $activeSeason?->final_deadline ? $activeSeason->stage2PeriodLabel() : null
            ),
            $buildDeadline(
                $activeSeason?->passport_deadline,
                'Pengumpulan Dokumen Paspor',
                $activeSeason?->passport_regulation_ref ?: 'Mengikuti jadwal Kanwil / SE Pengumpulan Paspor'
            ),
            $buildDeadline(
                $activeSeason?->mutation_deadline,
                'Batas Proses Mutasi',
                "Keluar: {$mutasiKeluarCount} | Masuk: {$mutasiMasukCount}"
            ),
        ];

        $stats = [
            'allocated_quota' => $allocatedQuota,
            'is_city_wide_all' => $isCityWideAll,
            'sisa_kuota' => $sisaKuota,
            'pct_kuota_lunas' => $pctKuotaLunas,
            'total_jamaah' => $total,
            'berangkat' => $berangkat,
            'belum_konfirmasi' => $belumKonfirmasi,
            'tunda' => $tunda,
            'batal_wafat' => $batalWafat,
            'pct_berangkat' => $pctBerangkat,
            'istithaah' => $istithaah,
            'istithaah_all' => $istithaahAll,
            'istithaah_mut_out' => $istithaahMutOut,
            'istithaah_tunda_batal' => $istithaahTundaBatal,
            'pct_istithaah' => $pctIstithaah,
            'lunas' => $lunas,
            'lunas_mut_out' => $lunasMutOut,
            'lunas_tunda_batal' => $lunasTundaBatal,
            'pct_lunas' => $pctLunas,
            'dam_sudah' => $damSudah,
            'dam_luar_negeri' => $damLuarNegeri,
            'dam_dalam_negeri' => $damDalamNegeri,
            'dam_puasa' => $damPuasa,
            'dam_haji_ifrad' => $damHajiIfrad,
            'pct_dam' => $pctDam,
            'paspor_terkumpul' => $pasporTerkumpul,
            'paspor_berangkat' => $pasporBerangkatTerkumpul,
            'paspor_belum' => $pasporBelumBerangkat,
            'pct_paspor' => $pctPaspor,
            'visa_terima' => $visaTerima,
            'pct_visa' => $pctVisa,
            'ready_to_fly' => $readyToFly,
            'pct_ready' => $pctReady,
            'critical_mitigations' => $criticalMitigations,
            'jamaah_pendampingan' => $jamaahPendampingan,
            'districts' => $districts->count(),
            'subdistricts' => Subdistrict::count(),
            'kbihus' => $kbihus->count(),
            'kloters' => $kloterCount,
            'active_rules' => MitigationRule::where('is_active', true)->count(),
            'male' => (int) ($kpi->male_count ?? 0),
            'female' => (int) ($kpi->female_count ?? 0),
            'lansia' => (int) ($kpi->lansia_count ?? 0),
            'reguler' => (int) ($kpi->reguler_count ?? 0),
            'cadangan' => (int) ($kpi->cadangan_count ?? 0),
            'tahap1' => (int) ($kpi->tahap1_count ?? 0),
            'tahap2' => (int) ($kpi->tahap2_count ?? 0),
            'gagal_sistem' => (int) ($kpi->gagal_sistem_count ?? 0),
            'mutasi_keluar' => $mutasiKeluarCount,
            'mutasi_masuk' => $mutasiMasukCount,
            'split' => [
                'berangkat' => ['reg' => (int) ($kpi->reg_berangkat ?? 0), 'cad' => (int) ($kpi->cad_berangkat ?? 0), 'gab' => (int) ($kpi->gab_berangkat ?? 0)],
                'istithaah' => ['reg' => (int) ($kpi->reg_istithaah ?? 0), 'cad' => (int) ($kpi->cad_istithaah ?? 0), 'gab' => (int) ($kpi->gab_istithaah ?? 0)],
                'lunas' => ['reg' => (int) ($kpi->reg_lunas ?? 0), 'cad' => (int) ($kpi->cad_lunas ?? 0), 'gab' => (int) ($kpi->gab_lunas ?? 0)],
                'paspor' => ['reg' => (int) ($kpi->reg_paspor ?? 0), 'cad' => (int) ($kpi->cad_paspor ?? 0), 'gab' => (int) ($kpi->gab_paspor ?? 0)],
                'visa' => ['reg' => (int) ($kpi->reg_visa ?? 0), 'cad' => (int) ($kpi->cad_visa ?? 0), 'gab' => (int) ($kpi->gab_visa ?? 0)],
                'ready' => ['reg' => (int) ($kpi->reg_ready ?? 0), 'cad' => (int) ($kpi->cad_ready ?? 0), 'gab' => (int) ($kpi->gab_ready ?? 0)],
            ],
        ];

        if ($request->query('format') === 'json' || $request->expectsJson()) {
            return response()->json([
                'updated_at' => now()->format('H:i:s'),
                'selectedQuotaGroup' => $selectedQuotaGroup,
                'quotaTabs' => $quotaTabs,
                'stats' => $stats,
                'funnelChart' => $funnelChart,
                'kbihuChart' => $kbihuChart,
                'passportChart' => $passportChart,
                'districtChart' => $districtChart,
                'mitigationChart' => $mitigationChart,
                'delayChart' => $delayChart,
                'trendChart' => $trendChart,
            ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        }

        return response()
            ->view('landing', [
                'seasons' => $seasons,
                'season' => $activeSeason,
                'districts' => $districts,
                'kbihus' => $kbihus,
                'selectedDistrictId' => $selectedDistrictId,
                'selectedKbihuId' => $selectedKbihuId,
                'selectedQuotaGroup' => $selectedQuotaGroup,
                'quotaTabs' => $quotaTabs,
                'stats' => $stats,
                'deadlines' => $deadlines,
                'funnelChart' => $funnelChart,
                'kbihuChart' => $kbihuChart,
                'passportChart' => $passportChart,
                'districtChart' => $districtChart,
                'mitigationChart' => $mitigationChart,
                'delayChart' => $delayChart,
                'trendChart' => $trendChart,
                'districtSummary' => $districtSummary,
                'kbihuSummary' => $kbihuSummary,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
