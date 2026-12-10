<?php

namespace App\Services\Imports;

use App\Models\ImportAnomaly;
use App\Models\ImportBatch;
use App\Models\Pilgrim;

class ReconciliationService
{
    public function logAnomaly(
        ImportBatch $batch,
        int $rowNumber,
        ?string $noPorsi,
        string $anomalyType,
        ?string $fieldName = null,
        mixed $existingValue = null,
        mixed $incomingValue = null
    ): ImportAnomaly {
        $batch->increment('anomaly_rows');

        return ImportAnomaly::create([
            'import_batch_id' => $batch->id,
            'row_number' => $rowNumber,
            'no_porsi' => $noPorsi,
            'anomaly_type' => $anomalyType,
            'field_name' => $fieldName,
            'existing_value' => $existingValue !== null ? (string) $existingValue : null,
            'incoming_value' => $incomingValue !== null ? (string) $incomingValue : null,
            'resolution_status' => 'PENDING',
        ]);
    }

    /**
     * Checks if incoming Name or Gender conflicts with an existing Pilgrim record
     * (commonly happens due to Pelimpahan Porsi or input typo across Excel sheets).
     */
    public function checkIdentityConflicts(
        ImportBatch $batch,
        int $rowNumber,
        Pilgrim $existing,
        ?string $incomingName,
        ?string $incomingGender,
        bool $overwriteIdentity = false
    ): array {
        $updates = [];

        if ($incomingName) {
            $normExisting = $this->normalizeComparableName($existing->full_name);
            $normIncoming = $this->normalizeComparableName($incomingName);

            if ($normExisting !== $normIncoming) {
                $this->logAnomaly(
                    $batch,
                    $rowNumber,
                    $existing->no_porsi,
                    'NAME_MISMATCH_PELIMPAHAN',
                    'full_name',
                    $existing->full_name,
                    $incomingName
                );

                if ($overwriteIdentity) {
                    $updates['full_name'] = $incomingName;
                }
            }
        }

        if ($incomingGender && $existing->gender && $existing->gender !== $incomingGender) {
            $this->logAnomaly(
                $batch,
                $rowNumber,
                $existing->no_porsi,
                'GENDER_MISMATCH',
                'gender',
                $existing->gender,
                $incomingGender
            );

            if ($overwriteIdentity) {
                $updates['gender'] = $incomingGender;
            }
        } elseif ($incomingGender && ! $existing->gender) {
            $updates['gender'] = $incomingGender;
        }

        return $updates;
    }

    private function normalizeComparableName(string $name): string
    {
        $clean = strtoupper(str_replace(["'", '`', '.', ',', ' '], '', $name));
        return $clean;
    }
}
