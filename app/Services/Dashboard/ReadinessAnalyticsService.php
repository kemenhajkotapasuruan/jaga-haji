<?php

namespace App\Services\Dashboard;

use App\Filament\Resources\PilgrimEnrollmentResource;
use App\Models\HajjSeason;
use App\Models\PilgrimEnrollment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

class ReadinessAnalyticsService
{
    public const NOT_MUTATED_OUT_SQL = "((e.mutation_status IS NULL OR e.mutation_status != 'MUTASI_KELUAR_SELESAI') AND (e.departure_status != 'MUTASI_KELUAR' OR e.mutation_status = 'MUTASI_KELUAR_PROSES'))";

    public const ACTIVE_NON_TUNDA_SQL = "(e.departure_status NOT IN ('TUNDA', 'BATAL', 'WAFAT') AND (e.mutation_status IS NULL OR e.mutation_status != 'MUTASI_KELUAR_SELESAI') AND (e.departure_status != 'MUTASI_KELUAR' OR e.mutation_status = 'MUTASI_KELUAR_PROSES'))";

    public function baseEnrollmentQuery(array $filters = []): Builder
    {
        $seasonId = $filters['hajj_season_id'] ?? HajjSeason::active()?->id;

        $query = PilgrimEnrollment::query()
            ->forUser(auth()->user())
            ->where('pilgrim_enrollments.is_eligible_repayment', true);

        if ($seasonId) {
            $query->where('pilgrim_enrollments.hajj_season_id', $seasonId);
        }

        if (! empty($filters['district_id'])) {
            $query->whereHas('pilgrim', fn (Builder $q) => $q->where('district_id', $filters['district_id']));
        }

        if (! empty($filters['kbihu_id'])) {
            $query->where('pilgrim_enrollments.kbihu_id', $filters['kbihu_id']);
        }

        if (! empty($filters['quota_category'])) {
            $query->where('pilgrim_enrollments.quota_category', $filters['quota_category']);
        }

        return $query;
    }

    /**
     * Query gabungan berkecepatan tinggi untuk agregasi Dashboard (1 query menggantikan puluhan loop).
     */
    public function baseJoinedQuery(array $filters = []): QueryBuilder
    {
        $seasonId = $filters['hajj_season_id'] ?? HajjSeason::active()?->id;
        $user = auth()->user();

        $query = DB::table('pilgrim_enrollments as e')
            ->join('pilgrims as p', function ($join) {
                $join->on('p.id', '=', 'e.pilgrim_id')->whereNull('p.deleted_at');
            })
            ->leftJoin('pilgrim_health_records as h', 'h.enrollment_id', '=', 'e.id')
            ->leftJoin('pilgrim_payments as pay', 'pay.enrollment_id', '=', 'e.id')
            ->leftJoin('pilgrim_documents as d', 'd.enrollment_id', '=', 'e.id')
            ->where('e.is_eligible_repayment', true);

        if ($user?->isAdminKbihu() && $user->kbihu_id) {
            $query->where('e.kbihu_id', $user->kbihu_id);
        } elseif ($user?->isPetugasKua() && $user->district_id) {
            $query->where('p.district_id', $user->district_id);
        }

        if ($seasonId) {
            $query->where('e.hajj_season_id', $seasonId);
        }

        if (! empty($filters['district_id'])) {
            $query->where('p.district_id', $filters['district_id']);
        }

        if (! empty($filters['kbihu_id'])) {
            $query->where('e.kbihu_id', $filters['kbihu_id']);
        }

        if (! empty($filters['quota_category'])) {
            $query->where('e.quota_category', $filters['quota_category']);
        }

        return $query;
    }

    /**
     * Bangun URL menuju halaman Monitoring Jamaah dengan seluruh filter Dashboard aktif
     * ditambah filter khusus kartu yang diklik (klik kartu -> langsung tampil jamaah persis sesuai angka).
     */
    public function monitoringUrl(array $dashboardFilters = [], array $extraTableFilters = [], ?string $activeTab = null): string
    {
        $tableFilters = [
            'is_eligible_repayment' => ['value' => '1'],
        ];

        $seasonId = $dashboardFilters['hajj_season_id'] ?? HajjSeason::active()?->id;
        if (filled($seasonId)) {
            $tableFilters['hajj_season_id'] = ['value' => (string) $seasonId];
        }

        if (! empty($dashboardFilters['district_id'])) {
            $tableFilters['district'] = ['values' => [(string) $dashboardFilters['district_id']]];
        }

        if (! empty($dashboardFilters['kbihu_id'])) {
            $tableFilters['kbihu_id'] = ['values' => [(string) $dashboardFilters['kbihu_id']]];
        }

        if (! empty($dashboardFilters['quota_category'])) {
            $tableFilters['quota_category'] = ['values' => [(string) $dashboardFilters['quota_category']]];
        }

        foreach ($extraTableFilters as $key => $val) {
            $tableFilters[$key] = $val;
        }

        $params = ['tableFilters' => $tableFilters];
        if (filled($activeTab)) {
            $params['activeTab'] = $activeTab;
        }

        return PilgrimEnrollmentResource::getUrl('index', $params);
    }
}
