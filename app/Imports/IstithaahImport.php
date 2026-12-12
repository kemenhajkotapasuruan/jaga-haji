<?php

namespace App\Imports;

use App\Models\Pilgrim;
use App\Models\PilgrimEnrollment;
use App\Models\PilgrimHealthRecord;
use Illuminate\Support\Collection;

class IstithaahImport extends BaseSheetImport
{
    public function collection(Collection $rows): void
    {
        if ($rows->isEmpty()) {
            return;
        }

        $map = $this->buildHeaderMap($rows->first());
        $dataRows = $rows->slice(1);

        foreach ($dataRows as $idx => $row) {
            $rowNumber = $idx + 2;
            $noPorsi = $this->sanitizer->cleanNoPorsi($this->col($row, $map, ['kode_porsi', 'no_porsi']));
            if (! $noPorsi) {
                continue;
            }

            $this->batch->increment('total_rows');

            if ($this->trackDuplicatePorsi($rowNumber, $noPorsi)) {
                continue;
            }

            $fullName = $this->sanitizer->cleanText($this->col($row, $map, 'nama'));
            $rawIstithaah = $this->sanitizer->cleanText($this->col($row, $map, ['istithaah', 'status_istithaah']));
            $mappedIstithaah = $this->sanitizer->mapIstithaahStatus($rawIstithaah) ?? 'BELUM_PERIKSA';

            $pilgrim = Pilgrim::where('no_porsi', $noPorsi)->first();
            $enrollment = $pilgrim
                ? PilgrimEnrollment::where('hajj_season_id', $this->hajjSeasonId)
                    ->where('pilgrim_id', $pilgrim->id)
                    ->first()
                : null;

            // File Istithaah HANYA memperbarui jamaah yang sudah terdaftar di Data Jamaah musim ini.
            if (! $pilgrim || ! $enrollment) {
                $this->reconciliation->logAnomaly(
                    $this->batch,
                    $rowNumber,
                    $noPorsi,
                    'OTHER',
                    'no_porsi',
                    $fullName,
                    'Dilewati: nomor porsi belum terdaftar di Data Jamaah musim ini (tidak otomatis ditambah ke Urut Porsi)'
                );
                continue;
            }

            if ($this->dryRun) {
                $this->reconciliation->checkIdentityConflicts($this->batch, $rowNumber, $pilgrim, $fullName, null, false);
                $this->batch->increment('updated_rows');
                continue;
            }

            $conflictUpdates = $this->reconciliation->checkIdentityConflicts($this->batch, $rowNumber, $pilgrim, $fullName, null, $this->overwriteIdentity);
            if (! empty($conflictUpdates)) {
                $pilgrim->update($conflictUpdates);
            }
            $this->batch->increment('updated_rows');

            PilgrimHealthRecord::updateOrCreate(
                ['enrollment_id' => $enrollment->id],
                [
                    'istithaah_status' => $mappedIstithaah,
                    'raw_istithaah_text' => $rawIstithaah,
                    'needs_companion' => $mappedIstithaah === 'MEMENUHI_DENGAN_PENDAMPINGAN',
                    'synced_at' => now(),
                ]
            );
        }
    }
}
