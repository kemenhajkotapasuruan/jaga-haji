<?php

namespace App\Services\Reports;

use App\Models\HajjSeason;
use App\Models\Kbihu;
use App\Models\MitigationCase;
use App\Models\PilgrimEnrollment;
use App\Models\Subdistrict;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ReportDataService
{
    public function resolveSeason(?int $seasonId): ?HajjSeason
    {
        return $seasonId ? HajjSeason::find($seasonId) : HajjSeason::active();
    }

    public function baseEnrollmentQuery(array $filters, ?User $user = null): Builder
    {
        $season = $this->resolveSeason(isset($filters['hajj_season_id']) ? (int) $filters['hajj_season_id'] : null);

        $query = PilgrimEnrollment::query()
            ->forUser($user ?? auth()->user())
            ->where('pilgrim_enrollments.is_eligible_repayment', true);

        if ($season) {
            $query->where('hajj_season_id', $season->id);
        }

        if (! empty($filters['district_id'])) {
            $query->whereHas('pilgrim', fn (Builder $q) => $q->where('district_id', $filters['district_id']));
        }

        if (! empty($filters['kbihu_id'])) {
            $query->where('kbihu_id', $filters['kbihu_id']);
        }

        if (! empty($filters['quota_category'])) {
            $query->where('quota_category', $filters['quota_category']);
        }

        return $query;
    }

    /**
     * Rekapitulasi per KBIHU (termasuk baris Tanpa KBIHU jika ada).
     */
    public function getKbihuRecap(array $filters, ?User $user = null): Collection
    {
        $enrollments = $this->baseEnrollmentQuery($filters, $user)
            ->with(['healthRecord', 'payment', 'document'])
            ->withCount('openMitigationCases')
            ->get();

        $kbihus = Kbihu::orderBy('id')->get();
        $userObj = $user ?? auth()->user();

        if ($userObj?->isAdminKbihu() && $userObj->kbihu_id) {
            $kbihus = $kbihus->where('id', $userObj->kbihu_id)->values();
        }

        $grouped = $enrollments->groupBy('kbihu_id');
        $rows = collect();

        foreach ($kbihus as $kbihu) {
            $items = $grouped->get($kbihu->id, collect());
            $rows->push($this->summarizeEnrollmentGroup($kbihu->name, $items));
        }

        $unassigned = $grouped->get('', collect())->merge($grouped->get(null, collect()));
        if ($unassigned->isNotEmpty() && ! $userObj?->isAdminKbihu()) {
            $rows->push($this->summarizeEnrollmentGroup('BELUM DITENTUKAN', $unassigned));
        }

        return $rows;
    }

    /**
     * Rekapitulasi Wilayah: seluruh 34 Kelurahan di 4 Kecamatan Kota Pasuruan.
     */
    public function getRegionRecap(array $filters, ?User $user = null): Collection
    {
        $enrollments = $this->baseEnrollmentQuery($filters, $user)
            ->with(['pilgrim', 'healthRecord', 'payment', 'document'])
            ->withCount('openMitigationCases')
            ->get();

        $userObj = $user ?? auth()->user();
        $subQuery = Subdistrict::with('district')->orderBy('district_id')->orderBy('name');

        if ($userObj?->isPetugasKua() && $userObj->district_id) {
            $subQuery->where('district_id', $userObj->district_id);
        } elseif (! empty($filters['district_id'])) {
            $subQuery->where('district_id', $filters['district_id']);
        }

        $subdistricts = $subQuery->get();
        $groupedBySub = $enrollments->groupBy(fn ($e) => $e->pilgrim?->subdistrict_id);

        return $subdistricts->map(function (Subdistrict $sub) use ($groupedBySub) {
            $items = $groupedBySub->get($sub->id, collect());
            $summary = $this->summarizeEnrollmentGroup($sub->name, $items);

            return array_merge([
                'district_name' => $sub->district?->name ?? '-',
                'subdistrict_name' => $sub->name,
                'postal_code' => $sub->postal_code ?? '-',
            ], $summary);
        });
    }

    /**
     * Daftar Prioritas Kasus Mitigasi Aktif.
     */
    public function getMitigationList(array $filters, ?User $user = null): Collection
    {
        $enrollmentIds = $this->baseEnrollmentQuery($filters, $user)->pluck('id');

        $query = MitigationCase::query()
            ->with(['enrollment.pilgrim.district', 'enrollment.pilgrim.subdistrict', 'enrollment.kbihu', 'assignee'])
            ->whereIn('enrollment_id', $enrollmentIds)
            ->orderByRaw("FIELD(severity, 'CRITICAL', 'HIGH', 'MEDIUM', 'LOW')")
            ->latest();

        if (! empty($filters['mitigation_status'])) {
            if ($filters['mitigation_status'] === 'ACTIVE_ONLY') {
                $query->whereIn('status', ['OPEN', 'IN_PROGRESS', 'WAITING_JAMAAH']);
            } else {
                $query->where('status', $filters['mitigation_status']);
            }
        } else {
            $query->whereIn('status', ['OPEN', 'IN_PROGRESS', 'WAITING_JAMAAH']);
        }

        if (! empty($filters['severity'])) {
            $query->where('severity', $filters['severity']);
        }

        return $query->get();
    }

    /**
     * Daftar Detail Kesiapan Jamaah (5 Tahap).
     */
    public function getPilgrimReadinessList(array $filters, ?User $user = null): Collection
    {
        return $this->baseEnrollmentQuery($filters, $user)
            ->with(['pilgrim.district', 'pilgrim.subdistrict', 'kbihu', 'delayReason', 'healthRecord', 'payment', 'document'])
            ->withCount('openMitigationCases')
            ->get()
            ->sortBy(fn ($e) => $e->pilgrim?->no_porsi)
            ->values();
    }

    /**
     * @param Collection<int, PilgrimEnrollment> $items
     * @return array<string, int|string>
     */
    protected function summarizeEnrollmentGroup(string $label, Collection $items): array
    {
        return [
            'label' => $label,
            'total' => $items->count(),
            'berangkat' => $items->where('departure_status', 'BERANGKAT')->count(),
            'tunda' => $items->where('departure_status', 'TUNDA')->count(),
            'batal_wafat' => $items->whereIn('departure_status', ['BATAL', 'WAFAT'])->count(),
            'belum_konfirmasi' => $items->where('departure_status', 'BELUM_KONFIRMASI')->count(),
            'istithaah_memenuhi' => $items->filter(fn ($e) => in_array($e->healthRecord?->istithaah_status, ['MEMENUHI', 'MEMENUHI_DENGAN_PENDAMPINGAN'], true))->count(),
            'istithaah_tidak' => $items->filter(fn ($e) => $e->healthRecord?->istithaah_status === 'TIDAK_MEMENUHI')->count(),
            'lunas' => $items->filter(fn ($e) => $e->payment?->payment_status === 'LUNAS')->count(),
            'visa_terima' => $items->filter(fn ($e) => $e->document?->verification_status === 'TERIMA' && $e->document?->biovisa_status === 'SUDAH')->count(),
            'visa_tolak_perbaiki' => $items->filter(fn ($e) => in_array($e->document?->verification_status, ['TOLAK', 'DIPERBAIKI'], true))->count(),
            'mitigasi_aktif' => (int) $items->sum('open_mitigation_cases_count'),
        ];
    }
}
