<?php

namespace App\Services\Imports;

use App\Imports\BaseSheetImport;
use App\Imports\BerhakLunasImport;
use App\Imports\DamPaymentImport;
use App\Imports\IstithaahImport;
use App\Imports\MahramMergerImport;
use App\Imports\MonitoringImport;
use App\Imports\MultiSheetWorkbookImport;
use App\Imports\MutationImport;
use App\Imports\PaymentBpihImport;
use App\Imports\RegularPilgrimImport;
use App\Imports\ReservePilgrimImport;
use App\Imports\VisaVerificationImport;
use App\Models\ImportBatch;
use App\Models\ImportColumnPreset;
use App\Services\Mitigation\MitigationEngineService;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ExcelImportRunnerService
{
    public const SOURCE_TYPES = [
        'BERHAK_LUNAS' => 'Data Jamaah Berhak Lunas (SISKOHAT — Tahap I / II)',
        'REGULER' => 'Data Estimasi Reguler / Lansia / Lunas Tunda',
        'MONITORING' => 'Data Monitoring Lapangan (Paspor, BioVisa, Alasan Tunda, Kloter)',
        'PELUNASAN' => 'Data Pelunasan BPIH (BPS-BPIH)',
        'DAM' => 'Data Pembayaran DAM (SISKOHAT — Otomatis Filter Kota Pasuruan)',
        'CADANGAN' => 'Data Jamaah Cadangan',
        'ISTITHAAH' => 'Data Istithaah Kesehatan (Siskohatkes)',
        'VERIFIKASI_VISA' => 'Data Verifikasi Dokumen, Paspor & BioVisa',
        'PENGGABUNGAN' => 'Data Usulan Penggabungan Mahram / Pendamping Lansia',
        'MUTASI' => 'Data Mutasi (Keluar/Masuk Kab/Kota & Antar Provinsi)',
    ];

    /**
     * Inspect worksheet names of an uploaded Excel/CSV file.
     *
     * @return array<int, string>
     */
    public function listSheetNames(string $absoluteFilePath): array
    {
        $ext = strtolower(pathinfo($absoluteFilePath, PATHINFO_EXTENSION));
        if ($ext === 'csv') {
            return [0 => 'Sheet1 (CSV)'];
        }

        $reader = IOFactory::createReaderForFile($absoluteFilePath);
        $reader->setReadDataOnly(true);
        $names = $reader->listWorksheetNames($absoluteFilePath);

        return array_values($names);
    }

    /**
     * Guess the best source_type based on a sheet name.
     */
    public function guessSourceType(string $sheetName): ?string
    {
        $upper = strtoupper($sheetName);

        return match (true) {
            str_contains($upper, 'BERHAK') => 'BERHAK_LUNAS',
            str_contains($upper, 'DAM') => 'DAM',
            str_contains($upper, 'ISTITHAAH') || str_contains($upper, 'ISTITAAH') || str_contains($upper, 'KESEHATAN') => 'ISTITHAAH',
            str_contains($upper, 'LUNAS') || str_contains($upper, 'BPIH') => 'PELUNASAN',
            str_contains($upper, 'CADANGAN') => 'CADANGAN',
            str_contains($upper, 'VERIF') || str_contains($upper, 'VISA') || str_contains($upper, 'PASPOR') => 'VERIFIKASI_VISA',
            str_contains($upper, 'GABUNG') || str_contains($upper, 'MAHRAM') || str_contains($upper, 'PENDAMPING') => 'PENGGABUNGAN',
            str_contains($upper, 'MUTASI') || str_contains($upper, 'PINDAH') || str_contains($upper, 'ANTAR PROV') || str_contains($upper, 'PROVINSI') => 'MUTASI',
            str_contains($upper, 'MONITOR') || str_contains($upper, 'LAPANGAN') || str_contains($upper, 'DATA JAMAAH') => 'MONITORING',
            str_contains($upper, 'REGULER') || str_contains($upper, 'ESTIMASI') || str_contains($upper, 'PORSI') || str_contains($upper, 'DATA AWAL') => 'REGULER',
            default => null,
        };
    }

    /**
     * Execute one or more sheet mappings from a single uploaded workbook/CSV.
     *
     * @param array<int, array{sheet_index: int|string, source_type: string}> $sheetMappings
     * @return array<int, ImportBatch>
     */
    public function runWorkbook(
        string $absoluteFilePath,
        string $originalFileName,
        int $hajjSeasonId,
        array $sheetMappings,
        ?int $userId = null,
        bool $overwriteIdentity = false,
        bool $dryRun = false,
        bool $runMitigationAfter = true
    ): array {
        $batches = [];
        $importersBySheet = [];
        $isCsv = strtolower(pathinfo($absoluteFilePath, PATHINFO_EXTENSION)) === 'csv';

        foreach ($sheetMappings as $mapping) {
            $sourceType = $mapping['source_type'];
            $sheetKey = $mapping['sheet_index'];
            $presetId = $mapping['preset_id'] ?? null;
            $customColumnMap = $presetId ? (ImportColumnPreset::find($presetId)?->column_map ?? []) : [];

            $batch = ImportBatch::create([
                'user_id' => $userId,
                'hajj_season_id' => $hajjSeasonId,
                'source_type' => $sourceType,
                'file_name' => $originalFileName . (is_string($sheetKey) ? " [{$sheetKey}]" : ''),
                'file_path' => $absoluteFilePath,
                'status' => $dryRun ? 'PREVIEW' : 'PROCESSING',
            ]);

            $sheetName = is_string($sheetKey) ? $sheetKey : null;
            $importer = $this->makeImporter($sourceType, $batch, $hajjSeasonId, $overwriteIdentity, $dryRun, $customColumnMap, $sheetName);
            $batches[] = $batch;
            $importersBySheet[$sheetKey] = $importer;
        }

        try {
            DB::transaction(function () use ($absoluteFilePath, $importersBySheet, $isCsv) {
                if ($isCsv) {
                    Excel::import(reset($importersBySheet), $absoluteFilePath);
                } else {
                    $this->importExcelSheetsWithCalculatedValues($absoluteFilePath, $importersBySheet);
                }
            });

            foreach ($batches as $batch) {
                $batch->refresh();
                $batch->update(['status' => $dryRun ? 'PREVIEW' : 'COMPLETED']);
            }

            if (! $dryRun && $runMitigationAfter) {
                app(MitigationEngineService::class)->evaluateSeason($hajjSeasonId);
            }
        } catch (\Throwable $e) {
            foreach ($batches as $batch) {
                $batch->update(['status' => 'FAILED']);
            }
            throw $e;
        }

        return $batches;
    }

    /**
     * Execute an import directly from a 2D array of rows (e.g. live table data synced from SISKOHAT).
     *
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function runRows(
        array $rows,
        string $sourceType,
        string $originalFileName,
        int $hajjSeasonId,
        ?int $userId = null,
        bool $overwriteIdentity = false,
        bool $dryRun = false,
        bool $runMitigationAfter = true,
        ?string $sheetName = null,
        ?int $presetId = null
    ): ImportBatch {
        @set_time_limit(180);

        $customColumnMap = $presetId ? (ImportColumnPreset::find($presetId)?->column_map ?? []) : [];

        $batch = ImportBatch::create([
            'user_id' => $userId,
            'hajj_season_id' => $hajjSeasonId,
            'source_type' => $sourceType,
            'file_name' => $originalFileName . ($sheetName ? " [{$sheetName}]" : ''),
            'file_path' => 'siskohat-live-sync',
            'status' => $dryRun ? 'PREVIEW' : 'PROCESSING',
        ]);

        $importer = $this->makeImporter(
            $sourceType,
            $batch,
            $hajjSeasonId,
            $overwriteIdentity,
            $dryRun,
            $customColumnMap,
            $sheetName
        );

        try {
            DB::transaction(function () use ($rows, $importer) {
                $collectionRows = [];
                foreach ($rows as $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $hasAnyValue = false;
                    foreach ($row as $cell) {
                        if ($cell !== null && $cell !== '') {
                            $hasAnyValue = true;
                            break;
                        }
                    }
                    if ($hasAnyValue) {
                        $collectionRows[] = collect(array_values($row));
                    }
                }

                $importer->collection(collect($collectionRows));
            });

            $batch->refresh();
            $batch->update(['status' => $dryRun ? 'PREVIEW' : 'COMPLETED']);

            if (! $dryRun && $runMitigationAfter) {
                app(MitigationEngineService::class)->evaluateSeason($hajjSeasonId);
            }
        } catch (\Throwable $e) {
            $batch->update(['status' => 'FAILED']);
            throw $e;
        }

        return $batch;
    }

    /**
     * Baca worksheet Excel dengan mengambil nilai hasil kalkulasi formula (VLOOKUP, dll.)
     * menggunakan cached value Excel (getOldCalculatedValue) agar tidak membaca string `=VLOOKUP(...)`.
     *
     * @param array<int|string, BaseSheetImport> $importersBySheet
     */
    protected function importExcelSheetsWithCalculatedValues(string $absoluteFilePath, array $importersBySheet): void
    {
        @set_time_limit(180);

        $reader = IOFactory::createReaderForFile($absoluteFilePath);
        $reader->setReadDataOnly(true);

        $stringSheetNames = array_values(array_filter(array_keys($importersBySheet), fn ($k) => is_string($k)));
        if (count($stringSheetNames) === count($importersBySheet) && $stringSheetNames !== []) {
            $reader->setLoadSheetsOnly($stringSheetNames);
        }

        $spreadsheet = $reader->load($absoluteFilePath);

        foreach ($importersBySheet as $sheetKey => $importer) {
            $worksheet = is_int($sheetKey)
                ? $spreadsheet->getSheet($sheetKey)
                : ($spreadsheet->getSheetByName((string) $sheetKey) ?? $spreadsheet->getSheet(0));

            $rows = [];
            $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($worksheet->getHighestColumn());

            foreach ($worksheet->getRowIterator() as $row) {
                $rowIndex = $row->getRowIndex();
                $rowValues = [];
                $hasAnyValue = false;

                for ($colIdx = 1; $colIdx <= $highestColumnIndex; $colIdx++) {
                    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
                    $cell = $worksheet->getCell($colLetter . $rowIndex);

                    if ($cell->isFormula()) {
                        $val = $cell->getOldCalculatedValue();
                        if ($val === null) {
                            try {
                                $val = $cell->getCalculatedValue();
                            } catch (\Throwable) {
                                $val = null;
                            }
                        }
                    } else {
                        $val = $cell->getValue();
                    }

                    if ($val !== null && $val !== '') {
                        $hasAnyValue = true;
                    }
                    $rowValues[] = $val;
                }

                if ($hasAnyValue) {
                    $rows[] = collect($rowValues);
                }
            }

            $importer->collection(collect($rows));
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
    }

    protected function makeImporter(
        string $sourceType,
        ImportBatch $batch,
        int $hajjSeasonId,
        bool $overwriteIdentity,
        bool $dryRun,
        array $customColumnMap = [],
        ?string $sheetName = null
    ): BaseSheetImport {
        return match ($sourceType) {
            'BERHAK_LUNAS' => new BerhakLunasImport($batch, $hajjSeasonId, $overwriteIdentity, $dryRun, $customColumnMap, $sheetName),
            'REGULER' => new RegularPilgrimImport($batch, $hajjSeasonId, $overwriteIdentity, $dryRun, $customColumnMap, $sheetName),
            'MONITORING' => new MonitoringImport($batch, $hajjSeasonId, $overwriteIdentity, $dryRun, $customColumnMap, $sheetName),
            'PELUNASAN' => new PaymentBpihImport($batch, $hajjSeasonId, $overwriteIdentity, $dryRun, $customColumnMap, $sheetName),
            'DAM' => new DamPaymentImport($batch, $hajjSeasonId, $overwriteIdentity, $dryRun, $customColumnMap, $sheetName),
            'CADANGAN' => new ReservePilgrimImport($batch, $hajjSeasonId, $overwriteIdentity, $dryRun, $customColumnMap, $sheetName),
            'ISTITHAAH' => new IstithaahImport($batch, $hajjSeasonId, $overwriteIdentity, $dryRun, $customColumnMap, $sheetName),
            'VERIFIKASI_VISA' => new VisaVerificationImport($batch, $hajjSeasonId, $overwriteIdentity, $dryRun, $customColumnMap, $sheetName),
            'PENGGABUNGAN' => new MahramMergerImport($batch, $hajjSeasonId, $overwriteIdentity, $dryRun, $customColumnMap, $sheetName),
            'MUTASI' => new MutationImport($batch, $hajjSeasonId, $overwriteIdentity, $dryRun, $customColumnMap, $sheetName),
            default => throw new \InvalidArgumentException("Sumber import tidak dikenal: {$sourceType}"),
        };
    }
}
