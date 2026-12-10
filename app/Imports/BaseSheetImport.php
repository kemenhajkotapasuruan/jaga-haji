<?php

namespace App\Imports;

use App\Models\ImportBatch;
use App\Services\Imports\DataSanitizerService;
use App\Services\Imports\ReconciliationService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;

abstract class BaseSheetImport implements ToCollection
{
    protected DataSanitizerService $sanitizer;
    protected ReconciliationService $reconciliation;
    protected array $seenPorsi = [];

    public function __construct(
        protected ImportBatch $batch,
        protected int $hajjSeasonId,
        protected bool $overwriteIdentity = false,
        protected bool $dryRun = false,
        protected array $customColumnMap = [],
        protected ?string $sheetName = null,
    ) {
        $this->sanitizer = app(DataSanitizerService::class);
        $this->reconciliation = app(ReconciliationService::class);
    }

    /**
     * Build a normalized map of headers that preserves duplicate column names
     * as `header` (1st occurrence), `header__2` (2nd occurrence), etc.
     *
     * @return array<string, int>
     */
    protected function buildHeaderMap(Collection $headerRow): array
    {
        $map = [];
        $counts = [];

        foreach ($headerRow as $index => $rawHeader) {
            $norm = $this->normalizeHeader($rawHeader);
            if ($norm === '') {
                continue;
            }

            $counts[$norm] = ($counts[$norm] ?? 0) + 1;
            $key = $counts[$norm] === 1 ? $norm : "{$norm}__{$counts[$norm]}";
            $map[$key] = (int) $index;
        }

        // Apply optional custom column mapping preset (internal_field => excel_header_name)
        foreach ($this->customColumnMap as $internalKey => $excelHeaderName) {
            $normTarget = $this->normalizeHeader($excelHeaderName);
            $normInternal = $this->normalizeHeader($internalKey);
            if ($normTarget !== '' && $normInternal !== '' && array_key_exists($normTarget, $map)) {
                $map[$normInternal] = $map[$normTarget];
            }
        }

        return $map;
    }

    protected function normalizeHeader(mixed $header): string
    {
        $str = strtolower(trim((string) $header));
        $str = preg_replace('/[^a-z0-9]+/', '_', $str);
        return trim($str, '_');
    }

    protected function col(Collection $row, array $map, string|array $keys): mixed
    {
        foreach ((array) $keys as $key) {
            if (array_key_exists($key, $map)) {
                return $row[$map[$key]] ?? null;
            }
        }

        return null;
    }

    protected function trackDuplicatePorsi(int $rowNumber, string $noPorsi): bool
    {
        if (isset($this->seenPorsi[$noPorsi])) {
            $this->reconciliation->logAnomaly(
                $this->batch,
                $rowNumber,
                $noPorsi,
                'DUPLICATE_PORSI',
                'no_porsi',
                "Baris pertama: {$this->seenPorsi[$noPorsi]}",
                "Duplikat di baris: {$rowNumber}"
            );
            return true;
        }

        $this->seenPorsi[$noPorsi] = $rowNumber;
        return false;
    }
}
