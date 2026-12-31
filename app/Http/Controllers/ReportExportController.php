<?php

namespace App\Http\Controllers;

use App\Exports\KbihuRecapExport;
use App\Exports\KloterManifestExport;
use App\Exports\MahramMergerExport;
use App\Exports\MitigationPriorityExport;
use App\Exports\PilgrimMutationExport;
use App\Exports\PilgrimReadinessExport;
use App\Exports\RegionRecapExport;
use App\Models\Kloter;
use App\Models\MahramMerger;
use App\Models\PilgrimMutation;
use App\Services\Kloter\PramanifestService;
use App\Services\Reports\ReportDataService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class ReportExportController extends Controller
{
    public function export(Request $request, string $type, string $format, ReportDataService $reportService): Response
    {
        abort_unless(in_array($type, ['kbihu', 'region', 'mitigation', 'readiness', 'mergers', 'mutations'], true), 404);
        abort_unless(in_array($format, ['excel', 'pdf'], true), 404);

        $filters = $request->only([
            'hajj_season_id',
            'district_id',
            'kbihu_id',
            'quota_category',
            'severity',
            'mitigation_status',
        ]);

        $season = $reportService->resolveSeason(isset($filters['hajj_season_id']) ? (int) $filters['hajj_season_id'] : null);
        $seasonSlug = $season ? $season->hijri_year . 'H' : 'semua';
        $dateSlug = now()->format('Ymd');
        $printedBy = auth()->user()?->name ?? 'Sistem';
        $printedAt = now()->format('d/m/Y H:i');

        if ($type === 'kbihu') {
            $rows = $reportService->getKbihuRecap($filters);
            $filename = "rekap-kbihu-{$seasonSlug}-{$dateSlug}";

            if ($format === 'excel') {
                return Excel::download(new KbihuRecapExport($rows), "{$filename}.xlsx");
            }

            return Pdf::loadView('reports.pdf.kbihu-recap', [
                'title' => 'Laporan Rekapitulasi Kesiapan Jamaah Haji per KBIHU',
                'season' => $season,
                'rows' => $rows,
                'printedBy' => $printedBy,
                'printedAt' => $printedAt,
            ])->setPaper('a4', 'landscape')->download("{$filename}.pdf");
        }

        if ($type === 'region') {
            $rows = $reportService->getRegionRecap($filters);
            $filename = "rekap-wilayah-34-kelurahan-{$seasonSlug}-{$dateSlug}";

            if ($format === 'excel') {
                return Excel::download(new RegionRecapExport($rows), "{$filename}.xlsx");
            }

            return Pdf::loadView('reports.pdf.region-recap', [
                'title' => 'Laporan Rekapitulasi Jamaah Haji per Wilayah (Kecamatan & Kelurahan)',
                'season' => $season,
                'rows' => $rows,
                'printedBy' => $printedBy,
                'printedAt' => $printedAt,
            ])->setPaper('a4', 'landscape')->download("{$filename}.pdf");
        }

        if ($type === 'mitigation') {
            $cases = $reportService->getMitigationList($filters);
            $filename = "daftar-prioritas-mitigasi-{$seasonSlug}-{$dateSlug}";

            if ($format === 'excel') {
                return Excel::download(new MitigationPriorityExport($cases), "{$filename}.xlsx");
            }

            return Pdf::loadView('reports.pdf.mitigation-priority', [
                'title' => 'Daftar Prioritas Kasus Mitigasi Jamaah Haji',
                'season' => $season,
                'cases' => $cases,
                'printedBy' => $printedBy,
                'printedAt' => $printedAt,
            ])->setPaper('a4', 'landscape')->download("{$filename}.pdf");
        }

        if ($type === 'mergers') {
            abort_unless($format === 'excel', 404);
            $mergers = MahramMerger::with(['hajjSeason', 'primaryPilgrim', 'mergedPilgrim'])
                ->when($season, fn ($q) => $q->where('hajj_season_id', $season->id))
                ->orderBy('id')
                ->get();
            $filename = "penggabungan-pendampingan-{$seasonSlug}-{$dateSlug}.xlsx";

            return Excel::download(new MahramMergerExport($mergers), $filename);
        }

        if ($type === 'mutations') {
            abort_unless($format === 'excel', 404);
            $mutations = PilgrimMutation::with(['hajjSeason', 'pilgrim'])
                ->when($season, fn ($q) => $q->where('hajj_season_id', $season->id))
                ->orderBy('id')
                ->get();
            $filename = "mutasi-jamaah-{$seasonSlug}-{$dateSlug}.xlsx";

            return Excel::download(new PilgrimMutationExport($mutations), $filename);
        }

        // readiness
        $enrollments = $reportService->getPilgrimReadinessList($filters);
        $filename = "daftar-kesiapan-jamaah-{$seasonSlug}-{$dateSlug}";

        if ($format === 'excel') {
            return Excel::download(new PilgrimReadinessExport($enrollments), "{$filename}.xlsx");
        }

        return Pdf::loadView('reports.pdf.pilgrim-readiness', [
            'title' => 'Daftar Detail Kesiapan Keberangkatan Jamaah Haji (5 Tahap)',
            'season' => $season,
            'enrollments' => $enrollments,
            'printedBy' => $printedBy,
            'printedAt' => $printedAt,
        ])->setPaper('a4', 'landscape')->download("{$filename}.pdf");
    }

    public function kloterManifest(Kloter $kloter, string $format): Response
    {
        abort_unless(in_array($format, ['excel', 'pdf'], true), 404);
        abort_unless(auth()->user()?->canViewMasterData(), 403);

        $enrollments = $kloter->enrollments()
            ->with(['pilgrim.district', 'pilgrim.subdistrict', 'pilgrim.familyGroup', 'kbihu', 'healthRecord', 'payment', 'document', 'operationalTags', 'businessClassCompanionFor.pilgrim'])
            ->orderByRaw('COALESCE(kafilah, 99), CAST(COALESCE(rombongan, 999) AS UNSIGNED), CASE WHEN kloter_role = "KAROM" THEN 0 ELSE 1 END, CAST(COALESCE(regu, 999) AS UNSIGNED), CASE WHEN kloter_role = "KARU" THEN 0 ELSE 1 END, COALESCE(seat_order, 9999)')
            ->get();

        $report = app(PramanifestService::class)->buildComplianceReport($kloter);
        $replacements = $kloter->replacements()
            ->with(['replacedEnrollment.pilgrim', 'replacementEnrollment.pilgrim', 'processor'])
            ->orderByDesc('replaced_at')
            ->get();

        $filename = 'pramanifest-se3-' . strtolower($kloter->code) . '-' . now()->format('Ymd');

        if ($format === 'excel') {
            return Excel::download(new KloterManifestExport($kloter, $enrollments, $report, $replacements), "{$filename}.xlsx");
        }

        return Pdf::loadView('reports.pdf.kloter-manifest', [
            'title' => "Pramanifest Kloter {$kloter->code} (SE-3/PL/2026)",
            'season' => $kloter->hajjSeason,
            'kloter' => $kloter,
            'enrollments' => $enrollments,
            'report' => $report,
            'replacements' => $replacements,
            'printedBy' => auth()->user()?->name ?? 'Sistem',
            'printedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'landscape')->download("{$filename}.pdf");
    }
}
