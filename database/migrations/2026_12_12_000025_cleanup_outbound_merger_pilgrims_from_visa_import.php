<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Bersihkan 3 jamaah Penggabungan Mahram ke Luar Kota yang tidak sengaja masuk sebagai URUT_PORSI
        // dari import Paspor & Visa (Laporan 20, 12 Des 2026) — arsip mahram_mergers tetap dipertahankan utuh.
        $targetPorsi = [
            '1300947054', // YANIS ARTASARI (gabung ke Kab. Pasuruan)
            '1301619978', // MAHENDRO KUNTARTO (gabung ke Kab. Pasuruan)
            '1300799329', // ELEN LELYANA (gabung ke Kab. Pacitan)
        ];

        DB::transaction(function () use ($targetPorsi) {
            $pilgrimIds = DB::table('pilgrims as p')
                ->join('pilgrim_enrollments as e', 'e.pilgrim_id', '=', 'p.id')
                ->whereIn('p.no_porsi', $targetPorsi)
                ->where('e.quota_category', 'URUT_PORSI')
                ->whereNull('p.no_spph')
                ->pluck('p.id')
                ->unique()
                ->values()
                ->all();

            if ($pilgrimIds === []) {
                return;
            }

            $enrollmentIds = DB::table('pilgrim_enrollments')
                ->whereIn('pilgrim_id', $pilgrimIds)
                ->pluck('id')
                ->all();

            // Lepaskan relasi di arsip mahram_mergers tanpa menghapus catatan usulannya
            DB::table('mahram_mergers')
                ->whereIn('merged_pilgrim_id', $pilgrimIds)
                ->update(['merged_pilgrim_id' => null]);

            if ($enrollmentIds !== []) {
                $caseIds = DB::table('mitigation_cases')
                    ->whereIn('enrollment_id', $enrollmentIds)
                    ->pluck('id')
                    ->all();

                if ($caseIds !== []) {
                    DB::table('mitigation_logs')->whereIn('mitigation_case_id', $caseIds)->delete();
                }

                DB::table('mitigation_cases')->whereIn('enrollment_id', $enrollmentIds)->delete();
                DB::table('enrollment_operational_tag')->whereIn('pilgrim_enrollment_id', $enrollmentIds)->delete();
                DB::table('pilgrim_documents')->whereIn('enrollment_id', $enrollmentIds)->delete();
                DB::table('pilgrim_health_records')->whereIn('enrollment_id', $enrollmentIds)->delete();
                DB::table('pilgrim_payments')->whereIn('enrollment_id', $enrollmentIds)->delete();
                DB::table('whatsapp_broadcast_logs')->whereIn('enrollment_id', $enrollmentIds)->delete();
                DB::table('pilgrim_enrollments')->whereIn('id', $enrollmentIds)->delete();
            }

            DB::table('pilgrim_files')->whereIn('pilgrim_id', $pilgrimIds)->delete();
            DB::table('pilgrim_delegations')->whereIn('pilgrim_id', $pilgrimIds)->delete();
            DB::table('pilgrims')->whereIn('id', $pilgrimIds)->delete();
        });
    }

    public function down(): void
    {
        // Pembersihan data tidak di-rollback otomatis
    }
};
