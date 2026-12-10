<?php

namespace App\Imports;

use App\Models\MahramMerger;
use App\Models\Pilgrim;
use App\Services\Workflow\MahramWorkflowService;
use Illuminate\Support\Collection;

class MahramMergerImport extends BaseSheetImport
{
    public function collection(Collection $rows): void
    {
        if ($rows->isEmpty()) {
            return;
        }

        $map = $this->buildHeaderMap($rows->first());
        $dataRows = $rows->slice(1);

        foreach ($dataRows as $idx => $row) {
            $primaryPorsi = $this->sanitizer->cleanNoPorsi($this->col($row, $map, 'kd_porsi_awal'));
            $mergedPorsi = $this->sanitizer->cleanNoPorsi($this->col($row, $map, 'kd_porsi_gabung'));

            if (! $primaryPorsi || ! $mergedPorsi) {
                continue;
            }

            $this->batch->increment('total_rows');

            $existing = MahramMerger::where('hajj_season_id', $this->hajjSeasonId)
                ->where('primary_no_porsi', $primaryPorsi)
                ->where('merged_no_porsi', $mergedPorsi)
                ->first();

            if ($this->dryRun) {
                $this->batch->increment($existing ? 'updated_rows' : 'inserted_rows');
                continue;
            }

            $primaryPilgrim = Pilgrim::where('no_porsi', $primaryPorsi)->first();
            $mergedPilgrim = Pilgrim::where('no_porsi', $mergedPorsi)->first();

            $statusRaw = strtoupper((string) $this->sanitizer->cleanText($this->col($row, $map, 'status_dok')));
            $status = in_array($statusRaw, ['DIUSULKAN', 'DISETUJUI', 'DITOLAK'], true) ? $statusRaw : 'DIUSULKAN';

            $data = [
                'province_name' => $this->sanitizer->cleanText($this->col($row, $map, 'propinsi')) ?? 'JAWA TIMUR',
                'primary_pilgrim_id' => $primaryPilgrim?->id,
                'primary_name' => $this->sanitizer->cleanText($this->col($row, $map, 'nama_porsi_awal')) ?? 'TANPA NAMA',
                'primary_age' => is_numeric($this->col($row, $map, 'umur')) ? (int) $this->col($row, $map, 'umur') : null,
                'primary_city' => $this->sanitizer->cleanText($this->col($row, $map, 'kabkota_porsi_awal')),
                'primary_address' => $this->sanitizer->cleanText($this->col($row, $map, 'alamat_porsi_awal')),
                'merged_pilgrim_id' => $mergedPilgrim?->id,
                'merged_name' => $this->sanitizer->cleanText($this->col($row, $map, 'nama_porsi_gabung')) ?? 'TANPA NAMA',
                'merged_city' => $this->sanitizer->cleanText($this->col($row, $map, 'kabkota_porsi_gabung')),
                'merged_address' => $this->sanitizer->cleanText($this->col($row, $map, 'alamat_porsi_gabung')),
                'merged_registered_at' => $this->sanitizer->parseDate($this->col($row, $map, 'tgl_daftar')),
                'merger_type' => $this->sanitizer->mapMergerType($this->col($row, $map, 'jenis_gabung')),
                'letter_no' => $this->sanitizer->cleanText($this->col($row, $map, 'no_surat')),
                'letter_date' => $this->sanitizer->parseDate($this->col($row, $map, 'tgl_surat')),
                'entered_by' => $this->sanitizer->cleanText($this->col($row, $map, 'ptgs_entry')),
                'proposed_at' => $this->sanitizer->parseDate($this->col($row, $map, 'tgl_diusulkan')),
                'status' => $status,
                'approved_at' => $this->sanitizer->parseDate($this->col($row, $map, 'tgl_disetuji')),
                'approved_by' => $this->sanitizer->cleanText($this->col($row, $map, 'approve_user')),
                'rejected_at' => $this->sanitizer->parseDate($this->col($row, $map, 'tgl_tolak')),
                'rejected_by' => $this->sanitizer->cleanText($this->col($row, $map, 'tolak_user')),
                'notes' => $this->sanitizer->cleanText($this->col($row, $map, 'ket')),
            ];

            if ($existing) {
                $existing->update($data);
                $mergerRecord = $existing;
                $this->batch->increment('updated_rows');
            } else {
                $mergerRecord = MahramMerger::create(array_merge($data, [
                    'hajj_season_id' => $this->hajjSeasonId,
                    'primary_no_porsi' => $primaryPorsi,
                    'merged_no_porsi' => $mergedPorsi,
                ]));
                $this->batch->increment('inserted_rows');
            }

            app(MahramWorkflowService::class)->syncMerger($mergerRecord);
        }
    }
}
