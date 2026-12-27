<?php

namespace App\Imports;

use App\Models\MahramMerger;
use App\Models\Pilgrim;
use App\Models\PilgrimEnrollment;
use App\Services\Workflow\MahramWorkflowService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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

        $hasCityColumn = array_key_exists('kab_kota', $map)
            || array_key_exists('kabupaten', $map)
            || array_key_exists('kota', $map)
            || array_key_exists('kab', $map)
            || array_key_exists('kabupaten_kota', $map);

        // Pre-load jamaah Mutasi Masuk agar baris dari Kab/Kota asal (sebelum mutasi) tidak menimpa data Kota Pasuruan
        $mutasiMasukPorsi = DB::table('pilgrim_enrollments as e')
            ->join('pilgrims as p', 'p.id', '=', 'e.pilgrim_id')
            ->where('e.hajj_season_id', $this->hajjSeasonId)
            ->whereIn('e.mutation_status', ['MUTASI_MASUK_PROSES', 'MUTASI_MASUK_SELESAI'])
            ->whereNull('p.deleted_at')
            ->pluck('p.no_porsi')
            ->flip()
            ->all();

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

            $city = $this->sanitizer->cleanText($this->col($row, $map, ['kab_kota', 'kabupaten_kota', 'kabupaten', 'kota', 'kab']));

            // File resmi SISKOHAT Berhak Lunas Tahap I sering berisi seluruh Kab/Kota se-Jawa Timur (40.000+ baris).
            // Saring otomatis khusus KOTA PASURUAN (tidak pernah mencocokkan KAB. PASURUAN).
            if ($hasCityColumn && $city !== null && ! $this->isKotaPasuruan($city)) {
                // Jika ternyata no_porsi ini adalah jamaah Mutasi Masuk ke Kota Pasuruan, biarkan utuh terlindungi.
                if (isset($mutasiMasukPorsi[$noPorsi])) {
                    continue;
                }

                continue;
            }

            $this->batch->increment('total_rows');

            if ($this->trackDuplicatePorsi($rowNumber, $noPorsi)) {
                continue;
            }

            $fullName = $this->sanitizer->cleanText($this->col($row, $map, ['nama', 'nama_jamaah', 'nama_jemaah']));
            $address = $this->sanitizer->cleanText($this->col($row, $map, ['alamat']));
            $province = $this->sanitizer->cleanText($this->col($row, $map, ['provinsi', 'propinsi']));
            $rawCategory = $this->sanitizer->cleanText($this->col($row, $map, ['kategori', 'kategori_kuota', 'jenis']));
            $rawStage = $this->sanitizer->cleanText($this->col($row, $map, ['tahap', 'tahap_pelunasan']));

            $quotaCategory = $this->mapEligibleCategory($rawCategory);
            $stage2Reason = $this->mapStage2Reason($rawCategory, $quotaCategory);
            $repaymentStage = $this->mapEligibleStage($rawStage, $quotaCategory, $stage2Reason);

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
                ];

                if ($repaymentStage === 'TAHAP_1') {
                    if ($quotaCategory !== null) {
                        $enrUpdates['quota_category'] = $quotaCategory;
                    }

                    // Urutan import Tahap I & II dibuat aman/idempoten:
                    // Jika jamaah Tahap I ini sudah tercatat lanjut ke Tahap II (GAGAL_SISTEM / PROSES_MCU),
                    // jangan menimpa repayment_stage kembali ke TAHAP_1 ketika file Tahap I diimpor ulang.
                    $isStage1CarryoverToStage2 = $enrollment->repayment_stage === 'TAHAP_2'
                        && in_array($enrollment->stage2_reason, ['GAGAL_SISTEM', 'PROSES_MCU'], true);

                    if (! $isStage1CarryoverToStage2) {
                        $enrUpdates['repayment_stage'] = 'TAHAP_1';
                    }
                } else {
                    $enrUpdates['repayment_stage'] = 'TAHAP_2';

                    if ($quotaCategory !== null) {
                        // Murni Tahap II: CADANGAN / PENGGABUNGAN_MAHRAM / PENDAMPING_LANSIA
                        $enrUpdates['quota_category'] = $quotaCategory;
                        $enrUpdates['stage2_reason'] = $stage2Reason ?? $quotaCategory;
                        $enrUpdates['is_system_failure'] = false;
                    } elseif ($stage2Reason === 'GAGAL_SISTEM') {
                        // Lanjutan Tahap I: GAGAL SISTEM -> pertahankan URUT_PORSI / LANSIA / LUNAS_TUNDA
                        if (! in_array($enrollment->quota_category, ['URUT_PORSI', 'LANSIA', 'LUNAS_TUNDA'], true)) {
                            $enrUpdates['quota_category'] = 'URUT_PORSI';
                        }
                        $enrUpdates['stage2_reason'] = 'GAGAL_SISTEM';
                        $enrUpdates['is_system_failure'] = true;
                    } elseif ($stage2Reason === 'PROSES_MCU') {
                        // Lanjutan Tahap I: PROSES MCU -> pertahankan URUT_PORSI / LANSIA / LUNAS_TUNDA
                        if (! in_array($enrollment->quota_category, ['URUT_PORSI', 'LANSIA', 'LUNAS_TUNDA'], true)) {
                            $enrUpdates['quota_category'] = 'URUT_PORSI';
                        }
                        $enrUpdates['stage2_reason'] = 'PROSES_MCU';
                        $enrUpdates['is_system_failure'] = false;
                    }
                }

                $enrollment->update($enrUpdates);
            } else {
                $isSystemFailure = $stage2Reason === 'GAGAL_SISTEM';

                PilgrimEnrollment::create([
                    'hajj_season_id' => $this->hajjSeasonId,
                    'pilgrim_id' => $pilgrim->id,
                    'quota_category' => $quotaCategory ?? 'URUT_PORSI',
                    'repayment_stage' => $repaymentStage,
                    'is_eligible_repayment' => true,
                    'eligible_verified_at' => $now,
                    'stage2_reason' => $repaymentStage === 'TAHAP_2' ? $stage2Reason : null,
                    'is_system_failure' => $isSystemFailure,
                    'departure_status' => 'BELUM_KONFIRMASI',
                ]);
            }

            if ($repaymentStage === 'TAHAP_2') {
                $stage2EligiblePilgrimIds[] = $pilgrim->id;

                // Lapis 2 (Berhak Lunas Tahap II Kota Pasuruan):
                // Jika jamaah ini muncul di daftar resmi Berhak Lunas Kota Pasuruan sebagai MAHRAM / PENDAMPING LANSIA,
                // pastikan record Penggabungan Mahram terkait (meski Porsi Awalnya luar kota) ditandai berangkat dari Kota Pasuruan
                // agar tidak terhapus apabila file Penggabungan diimpor ulang di kemudian hari.
                if (in_array($quotaCategory, ['PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA'], true)) {
                    $mahramSvc = app(MahramWorkflowService::class);
                    $linkedMergers = MahramMerger::where('hajj_season_id', $this->hajjSeasonId)
                        ->where('merged_no_porsi', $noPorsi)
                        ->get();

                    foreach ($linkedMergers as $linkedMerger) {
                        $mergerUpdates = [];
                        if ($linkedMerger->merged_pilgrim_id !== $pilgrim->id) {
                            $mergerUpdates['merged_pilgrim_id'] = $pilgrim->id;
                        }
                        if ($mahramSvc->isPrimaryOutsideHomeCity($linkedMerger) && ! $linkedMerger->depart_from_home_city) {
                            $mergerUpdates['depart_from_home_city'] = true;
                            $mergerUpdates['home_city_detection_source'] = 'BERHAK_LUNAS';
                        }
                        if (! empty($mergerUpdates)) {
                            $linkedMerger->updateQuietly($mergerUpdates);
                        }
                    }
                }
            } else {
                $stage1EligiblePilgrimIds[] = $pilgrim->id;
            }
        }

        if ($this->dryRun) {
            return;
        }

        $stage1UniqueIds = array_values(array_unique($stage1EligiblePilgrimIds));
        $stage2UniqueIds = array_values(array_unique($stage2EligiblePilgrimIds));

        // Sinkronisasi ketat Tahap I:
        // Semua jamaah kategori Tahap I (URUT_PORSI / LANSIA / LUNAS_TUNDA) selain Mutasi Masuk
        // yang TIDAK ada di file Berhak Lunas Tahap I ditandai is_eligible_repayment = false.
        // (Berlaku baik yang masih TAHAP_1 maupun yang pernah lanjut TAHAP_2, kecuali ikut di daftar Tahap II pada file yang sama).
        if ($hasStage1 && $stage1UniqueIds !== []) {
            $keepStage1Ids = array_values(array_unique(array_merge($stage1UniqueIds, $stage2UniqueIds)));

            PilgrimEnrollment::where('hajj_season_id', $this->hajjSeasonId)
                ->whereIn('quota_category', ['URUT_PORSI', 'LANSIA', 'LUNAS_TUNDA'])
                ->where(function ($q) {
                    $q->whereNull('mutation_status')
                        ->orWhereNotIn('mutation_status', ['MUTASI_MASUK_PROSES', 'MUTASI_MASUK_SELESAI']);
                })
                ->whereNotIn('pilgrim_id', $keepStage1Ids)
                ->update(['is_eligible_repayment' => false]);
        }

        // Sinkronisasi ketat Tahap II:
        // 1. Jamaah murni Tahap II (CADANGAN / PENGGABUNGAN_MAHRAM / PENDAMPING_LANSIA) selain Mutasi Masuk
        //    yang TIDAK ada di file Tahap II ditandai is_eligible_repayment = false.
        // 2. Jamaah Tahap I (URUT_PORSI / LANSIA / LUNAS_TUNDA) yang sebelumnya bertanda TAHAP_2 / GAGAL_SISTEM / PROSES_MCU
        //    tetapi TIDAK ada di file Tahap II TIDAK boleh dihapus dari Berhak Lunas — cukup dikembalikan ke status TAHAP_1 normal.
        if ($hasStage2 && $stage2UniqueIds !== []) {
            PilgrimEnrollment::where('hajj_season_id', $this->hajjSeasonId)
                ->whereIn('quota_category', ['CADANGAN', 'PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA'])
                ->where(function ($q) {
                    $q->whereNull('mutation_status')
                        ->orWhereNotIn('mutation_status', ['MUTASI_MASUK_PROSES', 'MUTASI_MASUK_SELESAI']);
                })
                ->whereNotIn('pilgrim_id', $stage2UniqueIds)
                ->update(['is_eligible_repayment' => false]);

            PilgrimEnrollment::where('hajj_season_id', $this->hajjSeasonId)
                ->whereIn('quota_category', ['URUT_PORSI', 'LANSIA', 'LUNAS_TUNDA'])
                ->where(function ($q) {
                    $q->where('repayment_stage', 'TAHAP_2')
                        ->orWhere('is_system_failure', true)
                        ->orWhereIn('stage2_reason', ['GAGAL_SISTEM', 'PROSES_MCU']);
                })
                ->whereNotIn('pilgrim_id', $stage2UniqueIds)
                ->update([
                    'repayment_stage' => 'TAHAP_1',
                    'stage2_reason' => null,
                    'is_system_failure' => false,
                ]);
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

    protected function isKotaPasuruan(?string $city): bool
    {
        if (! $city) {
            return false;
        }

        return preg_match('/\bKOTA\s+PASURUAN\b/i', trim($city)) === 1;
    }

    protected function mapEligibleCategory(?string $raw): ?string
    {
        if (! $raw) {
            return null;
        }

        $u = strtoupper(trim($raw));

        // GAGAL SISTEM & PROSES MCU bukan kategori kuota baru — keduanya adalah lanjutan jamaah Tahap I (URUT/LANSIA/LUNAS TUNDA)
        if (str_contains($u, 'GAGAL') || str_contains($u, 'MCU')) {
            return null;
        }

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

    protected function mapStage2Reason(?string $rawCategory, ?string $quotaCategory): ?string
    {
        $u = strtoupper(trim((string) $rawCategory));

        if (str_contains($u, 'GAGAL')) {
            return 'GAGAL_SISTEM';
        }
        if (str_contains($u, 'MCU')) {
            return 'PROSES_MCU';
        }
        if (in_array($quotaCategory, ['CADANGAN', 'PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA'], true)) {
            return $quotaCategory;
        }

        return null;
    }

    protected function mapEligibleStage(?string $rawStage, ?string $quotaCategory, ?string $stage2Reason): string
    {
        $u = strtoupper(trim((string) $rawStage));

        if ($u !== '') {
            if (is_numeric($u)) {
                return ((int) round((float) $u)) >= 2 ? 'TAHAP_2' : 'TAHAP_1';
            }
            if (preg_match('/\b(2|II)\b/', $u) === 1 || str_contains($u, 'TAHAP 2') || str_contains($u, 'TAHAP_2')) {
                return 'TAHAP_2';
            }
            if (preg_match('/\b(1|I)\b/', $u) === 1 || str_contains($u, 'TAHAP 1') || str_contains($u, 'TAHAP_1')) {
                return 'TAHAP_1';
            }
        }

        if ($stage2Reason !== null) {
            return 'TAHAP_2';
        }

        return in_array($quotaCategory, ['CADANGAN', 'PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA'], true)
            ? 'TAHAP_2'
            : 'TAHAP_1';
    }
}
