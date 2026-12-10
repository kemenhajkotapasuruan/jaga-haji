<?php

namespace Database\Seeders;

use App\Models\HajjSeason;
use App\Models\MahramMerger;
use App\Models\MitigationRule;
use App\Models\PilgrimEnrollment;
use App\Models\PilgrimMutation;
use App\Services\Mitigation\MitigationEngineService;
use App\Services\Workflow\MahramWorkflowService;
use App\Services\Workflow\MutationWorkflowService;
use Illuminate\Database\Seeder;

class StageAndWorkflowRulesSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Set 4 Tanggal Penting pada Musim Haji Aktif (1448 H / 2027 M)
        $season = HajjSeason::where('gregorian_year', 2027)->first() ?? HajjSeason::active();
        if ($season) {
            $season->update([
                'repayment_deadline' => '2026-12-10',
                'stage1_deadline' => '2026-12-10',
                'stage2_doc_deadline' => '2026-12-20',
                'final_deadline' => '2026-12-31',
                'mutation_deadline' => '2027-01-10',
                'passport_deadline' => '2026-12-20',
            ]);
        }

        // 2. Seed 6 Aturan Mitigasi Dinamis Baru (Tahap I, Tahap II, Gagal Sistem, Batas Mutlak, Mutasi, Penggabungan)
        $newRules = [
            [
                'rule_code' => 'MIT-THP1-01',
                'name' => 'Batas Pelunasan & Input Dokumen Tahap I (10 Des 2026)',
                'category' => 'PELUNASAN',
                'severity' => 'HIGH',
                'threshold_value' => 7,
                'description' => 'Mendeteksi jamaah Data Awal Tahap I yang belum lunas atau dokumen belum diinput mendekati/melewati 10 Desember 2026.',
                'is_active' => true,
            ],
            [
                'rule_code' => 'MIT-THP2-01',
                'name' => 'Batas Input Dokumen Pelunasan Tahap II (20 Des 2026)',
                'category' => 'DOKUMEN_VISA',
                'severity' => 'HIGH',
                'threshold_value' => 15,
                'description' => 'Mendeteksi jamaah Tahap II (Cadangan, Penggabungan Mahram, Pendamping Lansia, Gagal Sistem) yang dokumennya belum diinput menjelang 20 Desember 2026.',
                'is_active' => true,
            ],
            [
                'rule_code' => 'MIT-SIS-01',
                'name' => 'Gagal Sistem Tahap I — Kawal Pelunasan Tahap II',
                'category' => 'PELUNASAN',
                'severity' => 'HIGH',
                'threshold_value' => null,
                'description' => 'Memantau jamaah yang mengalami gagal sistem di Tahap I agar menyelesaikan pelunasan & dokumen pada kesempatan Tahap II.',
                'is_active' => true,
            ],
            [
                'rule_code' => 'MIT-DEAD-01',
                'name' => 'Batas Akhir Mutlak Pelunasan & Dokumen (31 Des 2026)',
                'category' => 'PELUNASAN',
                'severity' => 'CRITICAL',
                'threshold_value' => 10,
                'description' => 'Peringatan darurat untuk seluruh jamaah Tahap I & II yang belum tuntas pelunasan atau paspor/BioVisa menjelang batas mutlak 31 Desember 2026.',
                'is_active' => true,
            ],
            [
                'rule_code' => 'MIT-MUT-01',
                'name' => 'Pengawalan Mutasi Keluar / Masuk (Batas 10 Jan 2027)',
                'category' => 'KUALITAS_DATA',
                'severity' => 'HIGH',
                'threshold_value' => null,
                'description' => 'Mendeteksi proses Mutasi Keluar/Masuk yang belum selesai menjelang batas 10 Januari 2027 atau masih menempel di Kloter Kota Pasuruan.',
                'is_active' => true,
            ],
            [
                'rule_code' => 'MIT-GAB-01',
                'name' => 'Pengawalan Penggabungan Mahram & Pendampingan Lansia',
                'category' => 'LANSIA_PENDAMPINGAN',
                'severity' => 'HIGH',
                'threshold_value' => null,
                'description' => 'Mendeteksi usulan penggabungan/pendampingan belum disetujui, syarat Porsi Awal belum Lunas Tahap I, atau penggabungan lintas Kab/Kota.',
                'is_active' => true,
            ],
        ];

        foreach ($newRules as $r) {
            MitigationRule::updateOrCreate(['rule_code' => $r['rule_code']], $r);
        }

        // 3. Klasifikasi ulang existing enrollments:
        //    - URUT_PORSI / LANSIA / LUNAS_TUNDA => TAHAP_1 (kecuali is_system_failure = true => TAHAP_2)
        //    - CADANGAN => TAHAP_2 (stage2_reason = CADANGAN)
        if ($season) {
            PilgrimEnrollment::where('hajj_season_id', $season->id)
                ->where('quota_category', 'CADANGAN')
                ->update([
                    'repayment_stage' => 'TAHAP_2',
                    'stage2_reason' => 'CADANGAN',
                ]);

            PilgrimEnrollment::where('hajj_season_id', $season->id)
                ->whereIn('quota_category', ['URUT_PORSI', 'LANSIA', 'LUNAS_TUNDA'])
                ->where('is_system_failure', false)
                ->update([
                    'repayment_stage' => 'TAHAP_1',
                    'stage2_reason' => null,
                ]);

            // 4. Sinkronkan seluruh data Mutasi & Penggabungan yang ada melalui Workflow Service
            $mutationWorkflow = app(MutationWorkflowService::class);
            foreach (PilgrimMutation::where('hajj_season_id', $season->id)->get() as $m) {
                $mutationWorkflow->syncMutation($m);
            }

            $mahramWorkflow = app(MahramWorkflowService::class);
            foreach (MahramMerger::where('hajj_season_id', $season->id)->get() as $mm) {
                $mahramWorkflow->syncMerger($mm);
            }

            // 5. Jalankan evaluasi ulang Mitigation Engine untuk seluruh musim aktif
            app(MitigationEngineService::class)->evaluateSeason($season->id);
        }
    }
}
