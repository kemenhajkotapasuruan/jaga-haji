<?php

namespace App\Exports;

use App\Exports\Pramanifest\PramanifestBusinessClassSheet;
use App\Exports\Pramanifest\PramanifestPilgrimsSheet;
use App\Exports\Pramanifest\PramanifestReplacementsSheet;
use App\Exports\Pramanifest\PramanifestStructureSheet;
use App\Models\Kloter;
use App\Services\Kloter\PramanifestService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class KloterManifestExport implements WithMultipleSheets
{
    public function __construct(
        protected Kloter $kloter,
        protected Collection $enrollments,
        protected ?array $report = null,
        protected ?Collection $replacements = null
    ) {}

    public function sheets(): array
    {
        $svc = app(PramanifestService::class);
        $report = $this->report ?? $svc->buildComplianceReport($this->kloter);
        $leaderMap = $svc->getKafilahLeaderMap($this->kloter);
        $replacements = $this->replacements ?? $this->kloter->replacements()
            ->with(['replacedEnrollment.pilgrim', 'replacementEnrollment.pilgrim', 'processor'])
            ->orderByDesc('replaced_at')
            ->get();

        return [
            new PramanifestPilgrimsSheet($this->kloter, $this->enrollments, $leaderMap),
            new PramanifestStructureSheet($this->kloter, $report),
            new PramanifestBusinessClassSheet($this->enrollments),
            new PramanifestReplacementsSheet($replacements),
        ];
    }
}
