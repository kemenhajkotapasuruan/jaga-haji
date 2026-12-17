<?php

namespace App\Imports;

use App\Models\Pilgrim;
use App\Models\PilgrimEnrollment;
use Illuminate\Support\Collection;

class BerhakLunasImport extends BaseSheetImport
{
    public function collection(Collection $rows): void
    {
        if ($rows->isEmpty()) {
            return;
        }

        [$headerIndex, $map] = $this->detectHeaderRow($rows);
        if (empty($map)) {
            return;
        }

        $dataRows = $rows->slice($headerIndex + 1);
        $now = now();

        $stage1EligiblePilgrimIds = [];
        $stage2EligiblePilgrimIds = [];
        $hasStage1 = false;
        $hasStage2 = false;

        foreach ($dataRows as $idx => $row) {
            $rowNumber = $headerIndex + $idx + 2;
            $noPorsi = $this->sanitizer->cleanNoPorsi($this->col($row, $map, ['no_porsi', 'kode_porsi', 'kd_porsi', 'porsi']));
            if (! $noPorsi) {
                continue;
            }

            $this->batch->increment('total_rows');

            if ($this->trackDuplicatePorsi($rowNumber, $noPorsi)) {
                continue;
            }

            $fullName = $this->sanitizer->cleanText($this->col($row, $map, ['nama', 'nama_jamaah', 'nama_jemaah']));
            $address = $this->sanitizer->cleanText($this->col($row, $map, ['alamat']));
            $province = $this->sanitizer->cleanText($this->col($row, $map, ['provinsi', 'propinsi']));
            $city = $this->sanitizer->cleanText($this->col($row, $map, ['kab_kota', 'kabupaten', 'kota', 'kab']));
            $rawCategory = $this->sanitizer->cleanText($this->col($row, $map, ['kategori', 'kategori_kuota', 'jenis']));
            $rawStage = $this->sanitizer->cleanText($this->col($row, $map, ['tahap', 'tahap_pelunasan']));

            $quotaCategory = $this->mapEligibleCategory($rawCategory);
            $repaymentStage = $this->mapEligibleStage($rawStage, $quotaCategory);

            if ($repaymentStage === 'TAHAP_2') {
                $hasStage2 = true;
            } else {
                $hasStage1 = true;
            }

            $pilgrim = Pilgrim::where('no_porsi', $noPorsi)->first();

            if ($this->dryRun) {
                $this->batch->increment($pilgrim ? 'updated_rows' : 'inserted_rows');
                continue;
            }

            if ($pilgrim) {
                $updates = [];
                if ($fullName && (! $pilgrim->full_name || $pilgrim->full_name === 'TANPA NAMA')) {
                    $updates['full_name'] = $fullName;
                }
                if ($address && ! $pilgrim->address) {
                    $updates['address'] = $address;
                }
                if (! empty($updates)) {
                    $pilgrim->update($updates);
                }
                $this->batch->increment('updated_rows');
            } else {
                $pilgrim = Pilgrim::create([
                    'no_porsi' => $noPorsi,
                    'full_name' => $fullName ?? 'TANPA NAMA',
                    'address' => $address,
                    'city_name' => $city ?? 'KOTA PASURUAN',
                    'province_name' => $province ?? 'JAWA TIMUR',
                ]);
                $this->batch->increment('inserted_rows');
            }

            $enrollment = PilgrimEnrollment::where('hajj_season_id', $this->hajjSeasonId)
                ->where('pilgrim_id', $pilgrim->id)
                ->first();

            if ($enrollment) {
                $enrUpdates = [
                    'is_eligible_repayment' => true,
                    'eligible_verified_at' => $now,
                    'repayment_stage' => $repaymentStage,
                ];
                if ($quotaCategory !== null) {
                    $enrUpdates['quota_category'] = $quotaCategory;
                }
                if ($repaymentStage === 'TAHAP_2' && ! $enrollment->stage2_reason && in_array($quotaCategory, ['CADANGAN', 'PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA'], true)) {
                    $enrUpdates['stage2_reason'] = $quotaCategory;
                }
                $enrollment->update($enrUpdates);
            } else {
                PilgrimEnrollment::create([
                    'hajj_season_id' => $this->hajjSeasonId,
                    'pilgrim_id' => $pilgrim->id,
                    'quota_category' => $quotaCategory ?? 'URUT_PORSI',
                    'repayment_stage' => $repaymentStage,
                    'is_eligible_repayment' => true,
                    'eligible_verified_at' => $now,
                    'stage2_reason' => ($repaymentStage === 'TAHAP_2' && in_array($quotaCategory, ['CADANGAN', 'PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA'], true))
                        ? $quotaCategory
                        : null,
                    'departure_status' => 'BELUM_KONFIRMASI',
                ]);
            }

            if ($repaymentStage === 'TAHAP_2') {
                $stage2EligiblePilgrimIds[] = $pilgrim->id;
            } else {
                $stage1EligiblePilgrimIds[] = $pilgrim->id;
            }
        }

        if ($this->dryRun) {
            return;
        }

        // Sinkronisasi ketat per Tahap:
        // - Jika mengimpor Berhak Lunas Tahap 1 -> jamaah Tahap 1 lain yang TIDAK ada di file ini ditandai is_eligible_repayment = false
        //   (Tahap 2: Cadangan / Penggabungan / Pendamping dan Mutasi Masuk tetap dibiarkan utuh tidak disentuh).
        if ($hasStage1 && $stage1EligiblePilgrimIds !== []) {
            PilgrimEnrollment::where('hajj_season_id', $this->hajjSeasonId)
                ->where('repayment_stage', 'TAHAP_1')
                ->whereIn('quota_category', ['URUT_PORSI', 'LANSIA', 'LUNAS_TUNDA'])
                ->where(function ($q) {
                    $q->whereNull('mutation_status')
                        ->orWhereNotIn('mutation_status', ['MUTASI_MASUK_PROSES', 'MUTASI_MASUK_SELESAI']);
                })
                ->whereNotIn('pilgrim_id', array_values(array_unique($stage1EligiblePilgrimIds)))
                ->update(['is_eligible_repayment' => false]);
        }

        // - Jika mengimpor Berhak Lunas Tahap 2 -> jamaah Tahap 2 lain yang TIDAK ada di file ini ditandai is_eligible_repayment = false
        //   (Tahap 1 dan Mutasi Masuk tetap utuh tidak disentuh).
        if ($hasStage2 && $stage2EligiblePilgrimIds !== []) {
            PilgrimEnrollment::where('hajj_season_id', $this->hajjSeasonId)
                ->where('repayment_stage', 'TAHAP_2')
                ->where(function ($q) {
                    $q->whereNull('mutation_status')
                        ->orWhereNotIn('mutation_status', ['MUTASI_MASUK_PROSES', 'MUTASI_MASUK_SELESAI']);
                })
                ->whereNotIn('pilgrim_id', array_values(array_unique($stage2EligiblePilgrimIds)))
                ->update(['is_eligible_repayment' => false]);
        }
    }

    /**
     * @return array{0: int, 1: array<string, int>}
     */
    protected function detectHeaderRow(Collection $rows): array
    {
        $porsiKeys = ['no_porsi', 'kode_porsi', 'kd_porsi', 'porsi'];
        $maxScan = min(5, $rows->count());

        for ($i = 0; $i < $maxScan; $i++) {
            $candidate = $this->buildHeaderMap($rows->get($i));
            foreach ($porsiKeys as $key) {
                if (array_key_exists($key, $candidate)) {
                    return [$i, $candidate];
                }
            }
        }

        return [0, $this->buildHeaderMap($rows->first())];
    }

    protected function mapEligibleCategory(?string $raw): ?string
    {
        if (! $raw) {
            return null;
        }

        $u = strtoupper(trim($raw));

        return match (true) {
            str_contains($u, 'LUNAS TUNDA') || str_contains($u, 'TUNDA') => 'LUNAS_TUNDA',
            str_contains($u, 'PENDAMPING') => 'PENDAMPING_LANSIA',
            str_contains($u, 'GABUNG') || str_contains($u, 'MAHRAM') => 'PENGGABUNGAN_MAHRAM',
            str_contains($u, 'CADANG') => 'CADANGAN',
            str_contains($u, 'LANSIA') || str_contains($u, 'PLANSIA') => 'LANSIA',
            str_contains($u, 'URUT') || str_contains($u, 'REGULER') => 'URUT_PORSI',
            default => null,
        };
    }

    protected function mapEligibleStage(?string $rawStage, ?string $quotaCategory): string
    {
        $u = strtoupper(trim((string) $rawStage));
        if (str_contains($u, '2') || str_contains($u, 'II')) {
            return 'TAHAP_2';
        }
        if (str_contains($u, '1') || str_contains($u, 'I')) {
            return 'TAHAP_1';
        }

        return in_array($quotaCategory, ['CADANGAN', 'PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA'], true)
            ? 'TAHAP_2'
            : 'TAHAP_1';
    }
}
