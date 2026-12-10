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

            if ($this->dryRun) {
                $existing = Pilgrim::where('no_porsi', $noPorsi)->first();
                if ($existing) {
                    $this->reconciliation->checkIdentityConflicts($this->batch, $rowNumber, $existing, $fullName, null, false);
                    $this->batch->increment('updated_rows');
                } else {
                    $this->batch->increment('inserted_rows');
                }
                continue;
            }

            $pilgrim = Pilgrim::where('no_porsi', $noPorsi)->first();
            if ($pilgrim) {
                $conflictUpdates = $this->reconciliation->checkIdentityConflicts($this->batch, $rowNumber, $pilgrim, $fullName, null, $this->overwriteIdentity);
                if (! empty($conflictUpdates)) {
                    $pilgrim->update($conflictUpdates);
                }
                $this->batch->increment('updated_rows');
            } else {
                $pilgrim = Pilgrim::create([
                    'no_porsi' => $noPorsi,
                    'full_name' => $fullName ?? 'TANPA NAMA',
                    'father_name' => $this->sanitizer->cleanText($this->col($row, $map, 'nama_ayah')),
                    'registered_at' => $this->sanitizer->parseDate($this->col($row, $map, 'tanggal_daftar')),
                    'city_name' => $this->sanitizer->cleanText($this->col($row, $map, 'kabupaten')) ?? 'KOTA PASURUAN',
                    'province_name' => $this->sanitizer->cleanText($this->col($row, $map, 'propinsi')) ?? 'JAWA TIMUR',
                ]);
                $this->batch->increment('inserted_rows');
            }

            $enrollment = PilgrimEnrollment::firstOrCreate(
                ['hajj_season_id' => $this->hajjSeasonId, 'pilgrim_id' => $pilgrim->id],
                ['quota_category' => 'URUT_PORSI', 'departure_status' => 'BELUM_KONFIRMASI']
            );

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
