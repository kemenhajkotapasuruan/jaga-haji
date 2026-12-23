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
        'BERHAK_LUNAS' => 'Data Jamaah Berhak Lunas (SISKOHAT — Tahap I / II, Otomatis Filter Kota Pasuruan)',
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
     * Guess the best source_type based on a sheet name, with optional fallback to file name
     * (useful for SISKOHAT exports whose worksheet is always named "Query result").
     */
    public function guessSourceType(string $sheetName, ?string $fileName = null): ?string
    {
        $guessed = $this->guessSourceTypeFromText($sheetName);
        if ($guessed !== null) {
            return $guessed;
        }

        if ($fileName !== null && $fileName !== '') {
            return $this->guessSourceTypeFromText($fileName);
        }

        return null;
    }

    protected function guessSourceTypeFromText(string $text): ?string
    {
        $upper = strtoupper($text);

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

        // Gunakan pembaca streaming XML ringan untuk file .xlsx besar (seperti file Berhak Lunas / DAM se-Jawa Timur 40.000+ baris)
        // agar proses selesai dalam 2-5 detik dengan pemakaian RAM minimal (aman di shared hosting).
        $ext = strtolower(pathinfo($absoluteFilePath, PATHINFO_EXTENSION));
        $fileSize = @filesize($absoluteFilePath) ?: 0;
        $isLargeOrProvinceExport = $fileSize >= 350_000
            || collect($importersBySheet)->every(fn ($imp) => $imp instanceof BerhakLunasImport || $imp instanceof DamPaymentImport);

        if (
            $ext === 'xlsx'
            && $isLargeOrProvinceExport
            && class_exists(\ZipArchive::class)
            && class_exists(\XMLReader::class)
            && $this->tryImportXlsxStreaming($absoluteFilePath, $importersBySheet)
        ) {
            return;
        }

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

    /**
     * Pembaca streaming XLSX berbasis ZipArchive + XMLReader (hemat memori & 10x lebih cepat dari PhpSpreadsheet)
     * untuk file ekspor SISKOHAT berukuran besar. Mengembalikan false bila struktur tidak standar agar fallback ke PhpSpreadsheet.
     *
     * @param array<int|string, BaseSheetImport> $importersBySheet
     */
    protected function tryImportXlsxStreaming(string $absoluteFilePath, array $importersBySheet): bool
    {
        $zip = new \ZipArchive();
        if ($zip->open($absoluteFilePath) !== true) {
            return false;
        }

        try {
            $wbXml = $zip->getFromName('xl/workbook.xml');
            $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
            if ($wbXml === false || $relsXml === false) {
                $zip->close();
                return false;
            }

            $relsMap = [];
            $relsDoc = @simplexml_load_string($relsXml);
            if ($relsDoc === false) {
                $zip->close();
                return false;
            }
            foreach ($relsDoc->Relationship as $rel) {
                $id = (string) $rel['Id'];
                $target = ltrim((string) $rel['Target'], '/');
                if (! str_starts_with($target, 'xl/')) {
                    $target = 'xl/' . ltrim($target, './');
                }
                $relsMap[$id] = $target;
            }

            $wbDoc = @simplexml_load_string($wbXml);
            if ($wbDoc === false) {
                $zip->close();
                return false;
            }
            $wbDoc->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $sheetsByIndex = [];
            $sheetsByName = [];
            $idx = 0;
            foreach ($wbDoc->xpath('//s:sheets/s:sheet') ?: [] as $sh) {
                $name = (string) $sh['name'];
                $rAttrs = $sh->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $rId = (string) ($rAttrs['id'] ?? '');
                if ($rId !== '' && isset($relsMap[$rId])) {
                    $sheetsByIndex[$idx] = $relsMap[$rId];
                    $sheetsByName[$name] = $relsMap[$rId];
                }
                $idx++;
            }

            // Validasi semua target sheet ada di dalam zip sebelum memproses
            $sheetTargets = [];
            foreach ($importersBySheet as $sheetKey => $importer) {
                $targetPath = is_int($sheetKey)
                    ? ($sheetsByIndex[$sheetKey] ?? $sheetsByIndex[0] ?? null)
                    : ($sheetsByName[(string) $sheetKey] ?? $sheetsByIndex[0] ?? null);

                if (! $targetPath || $zip->locateName($targetPath) === false) {
                    $zip->close();
                    return false;
                }
                $sheetTargets[$sheetKey] = $targetPath;
            }

            // Muat sharedStrings.xml secara streaming
            $sharedStrings = [];
            if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                $tmpSs = tempnam(sys_get_temp_dir(), 'jh_ss_');
                if ($tmpSs !== false) {
                    $ssStream = $zip->getStream('xl/sharedStrings.xml');
                    if ($ssStream !== false) {
                        file_put_contents($tmpSs, $ssStream);
                        fclose($ssStream);

                        $xr = new \XMLReader();
                        if ($xr->open($tmpSs)) {
                            $inSi = false;
                            $buf = '';
                            while ($xr->read()) {
                                if ($xr->nodeType === \XMLReader::ELEMENT && $xr->localName === 'si') {
                                    $inSi = true;
                                    $buf = '';
                                    if ($xr->isEmptyElement) {
                                        $sharedStrings[] = '';
                                        $inSi = false;
                                    }
                                } elseif ($inSi && $xr->nodeType === \XMLReader::ELEMENT && $xr->localName === 't') {
                                    if (! $xr->isEmptyElement) {
                                        $buf .= $xr->readString();
                                    }
                                } elseif ($inSi && $xr->nodeType === \XMLReader::END_ELEMENT && $xr->localName === 'si') {
                                    $sharedStrings[] = $buf;
                                    $inSi = false;
                                }
                            }
                            $xr->close();
                        }
                    }
                    @unlink($tmpSs);
                }
            }

            foreach ($importersBySheet as $sheetKey => $importer) {
                $targetPath = $sheetTargets[$sheetKey];
                $tmpSheet = tempnam(sys_get_temp_dir(), 'jh_sh_');
                if ($tmpSheet === false) {
                    $zip->close();
                    return false;
                }

                $shStream = $zip->getStream($targetPath);
                if ($shStream === false) {
                    @unlink($tmpSheet);
                    $zip->close();
                    return false;
                }

                $outFp = fopen($tmpSheet, 'wb');
                stream_copy_to_stream($shStream, $outFp);
                fclose($shStream);
                fclose($outFp);

                $rows = [];
                $hasUncachedFormula = false;

                $xr = new \XMLReader();
                if (! $xr->open($tmpSheet)) {
                    @unlink($tmpSheet);
                    $zip->close();
                    return false;
                }

                $currentRow = [];
                $maxColInRow = -1;
                $hasAnyInRow = false;
                $inCell = false;
                $cellColIdx = 0;
                $cellType = '';
                $cellHasFormula = false;
                $cellHasValue = false;
                $cellVal = null;

                while ($xr->read()) {
                    $nodeType = $xr->nodeType;
                    $name = $xr->localName;

                    if ($nodeType === \XMLReader::ELEMENT) {
                        if ($name === 'row') {
                            $currentRow = [];
                            $maxColInRow = -1;
                            $hasAnyInRow = false;
                        } elseif ($name === 'c') {
                            $inCell = ! $xr->isEmptyElement;
                            $ref = $xr->getAttribute('r') ?? '';
                            $cellType = $xr->getAttribute('t') ?? '';
                            $cellHasFormula = false;
                            $cellHasValue = false;
                            $cellVal = null;

                            if ($ref !== '') {
                                $cellColIdx = $this->xlsxRefToColIndex($ref);
                            } else {
                                $cellColIdx = $maxColInRow + 1;
                            }
                        } elseif ($inCell && $name === 'f') {
                            $cellHasFormula = true;
                        } elseif ($inCell && $name === 'v') {
                            $rawV = $xr->isEmptyElement ? '' : $xr->readString();
                            $cellHasValue = true;
                            if ($cellType === 's') {
                                $cellVal = $sharedStrings[(int) $rawV] ?? '';
                            } elseif ($cellType === 'b') {
                                $cellVal = $rawV === '1' ? true : false;
                            } else {
                                $cellVal = $rawV;
                            }
                        } elseif ($inCell && $name === 't' && $cellType === 'inlineStr') {
                            $cellHasValue = true;
                            $cellVal = ($cellVal ?? '') . ($xr->isEmptyElement ? '' : $xr->readString());
                        }
                    } elseif ($nodeType === \XMLReader::END_ELEMENT) {
                        if ($name === 'c' && $inCell) {
                            if ($cellHasFormula && ! $cellHasValue) {
                                $hasUncachedFormula = true;
                                break;
                            }
                            if ($cellVal !== null && $cellVal !== '') {
                                $hasAnyInRow = true;
                            }
                            $currentRow[$cellColIdx] = $cellVal;
                            if ($cellColIdx > $maxColInRow) {
                                $maxColInRow = $cellColIdx;
                            }
                            $inCell = false;
                        } elseif ($name === 'row') {
                            if ($hasAnyInRow && $maxColInRow >= 0) {
                                $dense = [];
                                for ($c = 0; $c <= $maxColInRow; $c++) {
                                    $dense[] = $currentRow[$c] ?? null;
                                }
                                $rows[] = collect($dense);
                            }
                        }
                    }
                }

                $xr->close();
                @unlink($tmpSheet);

                if ($hasUncachedFormula) {
                    $zip->close();
                    return false;
                }

                $importer->collection(collect($rows));
                unset($rows);
            }

            $zip->close();
            return true;
        } catch (\Throwable) {
            @$zip->close();
            return false;
        }
    }

    protected function xlsxRefToColIndex(string $cellRef): int
    {
        $idx = 0;
        $len = strlen($cellRef);
        for ($i = 0; $i < $len; $i++) {
            $ch = ord($cellRef[$i]);
            if ($ch >= 65 && $ch <= 90) {
                $idx = $idx * 26 + ($ch - 64);
            } elseif ($ch >= 97 && $ch <= 122) {
                $idx = $idx * 26 + ($ch - 96);
            } else {
                break;
            }
        }

        return max(0, $idx - 1);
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
