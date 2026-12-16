<?php

namespace App\Imports;

use App\Models\Pilgrim;
use App\Models\PilgrimMutation;
use App\Services\Workflow\MutationWorkflowService;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class MutationImport extends BaseSheetImport
{
    public function collection(Collection $rows): void
    {
        if ($rows->isEmpty()) {
            return;
        }

        // Mendukung format sheet:
        // 1. Mutasi Antar Kab/Kota 1 baris atau 2 baris header tergabung:
        //    Baris 1: `KD Porsi | Nama | | | Awal | | | Tujuan | Cabang | Bank | Alasan | Tgl Input | No Surat | Tgl Surat`
        //    Baris 2: `| | Kab | Provinsi | Embarkasi | Kab | Provinsi | Embarkasi | ...`
        // 2. Mutasi Antar Provinsi SISKOHAT (`PORSI`, `NAMA`, `STATUS`, `PROP ASAL`, `KAB ASAL`, `EMB ASAL`,
        //    `PROP TUJUAN`, `KAB TUJUAN`, `EMB TUJUAN`, `KAB TGL`, `PROP ASAL TGL`, `PROP TUJUAN TGL`, `PUSAT TGL`, `TTE`)
        [$dataStartIndex, $map] = $this->detectHeaderRow($rows);
        if (empty($map)) {
            return;
        }

        $dataRows = $rows->slice($dataStartIndex);
        $contextName = strtoupper((string) ($this->sheetName ?: $this->batch->file_name));
        $isIncomingSheet = str_contains($contextName, 'MASUK');
        $isCrossProvinceSheet = str_contains($contextName, 'PROVINSI') || str_contains($contextName, 'ANTAR PROV');

        foreach ($dataRows as $row) {
            $noPorsi = $this->sanitizer->cleanNoPorsi($this->col($row, $map, ['kd_porsi', 'no_porsi', 'kode_porsi', 'porsi']));
            if (! $noPorsi) {
                continue;
            }

            $this->batch->increment('total_rows');

            $existing = PilgrimMutation::where('hajj_season_id', $this->hajjSeasonId)
                ->where('no_porsi', $noPorsi)
                ->first();

            if ($this->dryRun) {
                $this->batch->increment($existing ? 'updated_rows' : 'inserted_rows');
                continue;
            }

            $pilgrim = Pilgrim::where('no_porsi', $noPorsi)->first();

            $originCity = $this->sanitizer->cleanText(
                $this->col($row, $map, ['kab_asal', 'kab_kota_asal', 'kota_asal', 'kabupaten_asal', 'kab'])
            ) ?? ($isIncomingSheet ? '-' : 'KOTA PASURUAN');

            $originProvince = $this->sanitizer->cleanText(
                $this->col($row, $map, ['prop_asal', 'prov_asal', 'provinsi_asal', 'propinsi_asal', 'provinsi', 'propinsi'])
            ) ?? ($isIncomingSheet && $isCrossProvinceSheet ? '-' : 'JAWA TIMUR');

            $originEmbarkation = $this->sanitizer->cleanText(
                $this->col($row, $map, ['emb_asal', 'embarkasi_asal', 'embarkasi_awal', 'emb_awal', 'embarkasi'])
            ) ?? 'SUB';

            $destinationCity = $this->sanitizer->cleanText(
                $this->col($row, $map, ['kab_tujuan', 'kab_kota_tujuan', 'kota_tujuan', 'kabupaten_tujuan', 'kab__2'])
            ) ?? ($isIncomingSheet ? 'KOTA PASURUAN' : '-');

            $destinationProvince = $this->sanitizer->cleanText(
                $this->col($row, $map, ['prop_tujuan', 'prov_tujuan', 'provinsi_tujuan', 'propinsi_tujuan', 'provinsi__2', 'propinsi__2'])
            ) ?? ($isIncomingSheet ? 'JAWA TIMUR' : ($isCrossProvinceSheet ? '-' : 'JAWA TIMUR'));

            $destinationEmbarkation = $this->sanitizer->cleanText(
                $this->col($row, $map, ['emb_tujuan', 'tujuan_embarkasi', 'embarkasi_tujuan', 'emb_akhir', 'embarkasi__2'])
            ) ?? 'SUB';

            $rawStatus = $this->sanitizer->cleanText(
                $this->col($row, $map, ['status', 'status_mutasi', 'status_dok', 'status_pengajuan'])
            );
            $mappedStatus = $this->sanitizer->mapMutationStatus($rawStatus);

            $pusatDate = $this->firstParsedDate($row, $map, ['pusat_tgl', 'tgl_pusat']);
            $tteText = $this->sanitizer->cleanText($this->col($row, $map, ['tte']));
            if ($mappedStatus === null && $pusatDate && $tteText) {
                $mappedStatus = 'SELESAI';
            } elseif ($mappedStatus === null && $this->firstParsedDate($row, $map, ['prop_tujuan_tgl', 'prop_asal_tgl'])) {
                $mappedStatus = 'DIPROSES';
            }

            $inputDate = $this->firstParsedDate($row, $map, ['tgl_input', 'kab_tgl', 'tgl_kab', 'tgl_pengajuan', 'prop_asal_tgl']);
            $letterDate = $this->firstParsedDate($row, $map, ['tgl_surat', 'pusat_tgl', 'prop_tujuan_tgl', 'prop_asal_tgl', 'kab_tgl']);

            $letterNo = $this->sanitizer->cleanText($this->col($row, $map, ['no_surat', 'nomor_surat']));
            if ($letterNo && in_array(strtoupper($letterNo), ['DOWNLOAD', 'UNDUH'], true)) {
                $letterNo = null;
            }

            $bankBranch = $this->sanitizer->cleanText($this->col($row, $map, ['cabang', 'cabang_bank']));
            $bankName = $this->sanitizer->cleanText($this->col($row, $map, ['bank', 'nama_bank']));

            $isCrossProvince = $isCrossProvinceSheet
                || (
                    strtoupper($originProvince) !== strtoupper($destinationProvince)
                    && $originProvince !== '-'
                    && $destinationProvince !== '-'
                );

            $rawReason = $this->sanitizer->cleanText($this->col($row, $map, ['alasan', 'keterangan', 'ket']));
            if (! $rawReason) {
                $baseReason = $isCrossProvince ? 'MUTASI ANTAR PROVINSI' : 'PINDAH DOMISILI';
                $rawReason = $rawStatus
                    ? mb_substr("{$baseReason} (" . strtoupper($rawStatus) . ')', 0, 150)
                    : $baseReason;
            }

            $data = [
                'pilgrim_id' => $pilgrim?->id,
                'pilgrim_name' => $this->sanitizer->cleanText($this->col($row, $map, ['nama', 'nama_jamaah', 'nama_jemaah'])) ?? ($pilgrim?->full_name ?? 'TANPA NAMA'),
                'origin_city' => $originCity,
                'origin_province' => $originProvince,
                'origin_embarkation' => $originEmbarkation,
                'destination_city' => $destinationCity,
                'destination_province' => $destinationProvince,
                'destination_embarkation' => $destinationEmbarkation,
                'bank_branch_name' => $bankBranch ?? $existing?->bank_branch_name,
                'bank_name' => $bankName ?? $existing?->bank_name,
                'reason' => $rawReason,
                'input_date' => $inputDate ?? $existing?->input_date,
                'letter_no' => $letterNo ?? $existing?->letter_no,
                'letter_date' => $letterDate ?? $existing?->letter_date,
            ];

            if ($existing) {
                if ($mappedStatus !== null) {
                    $data['status'] = $mappedStatus;
                }
                $existing->update($data);
                $mutationRecord = $existing;
                $this->batch->increment('updated_rows');
            } else {
                $mutationRecord = PilgrimMutation::create(array_merge($data, [
                    'hajj_season_id' => $this->hajjSeasonId,
                    'no_porsi' => $noPorsi,
                    'status' => $mappedStatus ?? 'DIAJUKAN',
                ]));
                $this->batch->increment('inserted_rows');
            }

            app(MutationWorkflowService::class)->syncMutation($mutationRecord);
        }
    }

    /**
     * Cari baris header (termasuk dukungan header 2 baris tergabung seperti Awal/Tujuan -> Kab/Provinsi/Embarkasi)
     * lalu kembalikan indeks baris data pertama beserta peta kolom lengkap.
     *
     * @return array{0: int, 1: array<string, int>}
     */
    protected function detectHeaderRow(Collection $rows): array
    {
        $porsiKeys = ['kd_porsi', 'no_porsi', 'kode_porsi', 'porsi'];
        $maxScan = min(5, $rows->count());
        $headerIndex = 0;
        $map = $this->buildHeaderMap($rows->first());

        for ($i = 0; $i < $maxScan; $i++) {
            $candidate = $this->buildHeaderMap($rows->get($i));
            foreach ($porsiKeys as $key) {
                if (array_key_exists($key, $candidate)) {
                    $headerIndex = $i;
                    $map = $candidate;
                    break 2;
                }
            }
        }

        $dataStartIndex = $headerIndex + 1;

        // Cek apakah baris tepat di bawah header utama adalah baris sub-header (mis. Kab | Provinsi | Embarkasi | Kab | Provinsi | Embarkasi)
        $nextRow = $rows->get($headerIndex + 1);
        if ($nextRow) {
            $nextHasPorsi = (bool) $this->sanitizer->cleanNoPorsi($this->col($nextRow, $map, $porsiKeys));
            if (! $nextHasPorsi) {
                $subMap = $this->buildHeaderMap($nextRow);
                $subIndicators = ['kab', 'provinsi', 'propinsi', 'embarkasi', 'kab_asal', 'kab_tujuan', 'prop_asal', 'prop_tujuan'];
                $hasSubHeader = false;
                foreach ($subIndicators as $indicator) {
                    if (array_key_exists($indicator, $subMap)) {
                        $hasSubHeader = true;
                        break;
                    }
                }

                if ($hasSubHeader) {
                    foreach ($subMap as $key => $colIdx) {
                        if (! array_key_exists($key, $map)) {
                            $map[$key] = $colIdx;
                        }
                    }
                    $dataStartIndex = $headerIndex + 2;
                }
            }
        }

        return [$dataStartIndex, $map];
    }

    protected function firstParsedDate(Collection $row, array $map, array $keys): ?Carbon
    {
        foreach ($keys as $key) {
            if (! array_key_exists($key, $map)) {
                continue;
            }
            $parsed = $this->sanitizer->parseDate($row[$map[$key]] ?? null);
            if ($parsed) {
                return $parsed;
            }
        }

        return null;
    }
}
