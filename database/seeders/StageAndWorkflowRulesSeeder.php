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
        // 1. Set Jadwal Resmi Musim Haji 1448 H / 2027 M sesuai SE Dirjen Pelayanan Haji No. S-102/PL/2026
        //    & Kepmen Haji dan Umrah RI No. 95, 97, dan 103 Tahun 2026
        $season = HajjSeason::where('hijri_year', 1448)->where('gregorian_year', 2027)->first() ?? HajjSeason::active();
        if ($season) {
            $season->update([
                'allocated_quota' => 219,
                'default_bpih_amount' => 58146279.00,
                'regulation_ref' => 'SE Dirjen Pelayanan Haji No. S-102/PL/2026 (Kepmen No. 95, 97 & 103 Tahun 2026)',
                'repayment_hours' => '08.00 – 15.00 WIB (Hari Kerja)',
                'repayment_deadline' => '2026-12-10',
                'stage1_start_date' => '2026-11-10',
                'stage1_deadline' => '2026-12-10',
                'stage2_doc_deadline' => '2026-12-14',
                'stage2_start_date' => '2026-12-16',
                'final_deadline' => '2026-12-31',
                'passport_regulation_ref' => 'Menyesuaikan jadwal Kanwil / SE Pengumpulan Paspor musim 1448H/2027M',
                'mutation_regulation_ref' => 'Kepmen No. 103/2026 (mutasi lintas embarkasi pasca lunas) & jadwal SE Mutasi',
            ]);
        }

        // 2. Seed 6 Aturan Mitigasi Dinamis Baru (berlaku dinamis sesuai SE musim aktif)
        $newRules = [
            [
                'rule_code' => 'MIT-THP1-01',
                'name' => 'Batas Pelunasan Tahap I (Sesuai SE Musim Aktif)',
                'category' => 'PELUNASAN',
                'severity' => 'HIGH',
                'threshold_value' => 7,
                'description' => 'Mendeteksi jamaah berhak lunas Tahap I (Lunas Tunda, Urut Porsi, Prioritas Lansia) yang belum melunasi Bipih mendekati atau melewati batas akhir Tahap I pada SE musim berjalan.',
                'is_active' => true,
            ],
            [
                'rule_code' => 'MIT-THP2-01',
                'name' => 'Batas Pengumpulan Paspor Tahap II (Sesuai Jadwal Musim)',
                'category' => 'DOKUMEN_VISA',
                'severity' => 'HIGH',
                'threshold_value' => 15,
                'description' => 'Mendeteksi jamaah Tahap II (Cadangan, Penggabungan Mahram, Pendamping Lansia/Disabilitas, Gagal Sistem) yang dokumen paspornya belum diinput menjelang atau melewati batas pengumpulan paspor musim berjalan.',
                'is_active' => true,
            ],
            [
                'rule_code' => 'MIT-SIS-01',
                'name' => 'Gagal Pelunasan Tahap I — Kawal Pelunasan Tahap II',
                'category' => 'PELUNASAN',
                'severity' => 'HIGH',
                'threshold_value' => null,
                'description' => 'Memantau jamaah yang mengalami kegagalan pelunasan pada Tahap I agar menyelesaikan pelunasan Bipih pada jadwal Tahap II sesuai SE musim berjalan.',
                'is_active' => true,
            ],
            [
                'rule_code' => 'MIT-DEAD-01',
                'name' => 'Batas Akhir Pelunasan Tahap II (Sesuai SE Musim Aktif)',
                'category' => 'PELUNASAN',
                'severity' => 'CRITICAL',
                'threshold_value' => 10,
                'description' => 'Peringatan darurat untuk jamaah Tahap I & II yang belum tuntas pelunasan Bipih menjelang atau melewati batas akhir Pelunasan Tahap II pada SE musim berjalan.',
                'is_active' => true,
            ],
            [
                'rule_code' => 'MIT-MUT-01',
                'name' => 'Pengawalan Mutasi Keluar / Masuk (Sesuai Jadwal Musim)',
                'category' => 'KUALITAS_DATA',
                'severity' => 'HIGH',
                'threshold_value' => null,
                'description' => 'Mendeteksi proses Mutasi Keluar/Masuk (termasuk mutasi lintas embarkasi pendamping pasca lunas) yang belum selesai menjelang batas mutasi musim berjalan atau masih menempel di kloter.',
                'is_active' => true,
            ],
            [
                'rule_code' => 'MIT-GAB-01',
                'name' => 'Pengawalan Penggabungan Mahram, Lansia & Disabilitas',
                'category' => 'LANSIA_PENDAMPINGAN',
                'severity' => 'HIGH',
                'threshold_value' => null,
                'description' => 'Mendeteksi usulan penggabungan/pendampingan yang belum disetujui menjelang batas entri SISKOHAT, syarat Porsi Awal belum Lunas Tahap I, atau penggabungan lintas daerah/provinsi.',
                'is_active' => true,
            ],
            [
                'rule_code' => 'MIT-DAM-01',
                'name' => 'Sudah Lunas BPIH Namun Belum Membayar DAM',
                'category' => 'PELUNASAN',
                'severity' => 'HIGH',
                'threshold_value' => null,
                'description' => 'Mendeteksi jamaah aktif yang sudah berstatus Lunas BPIH namun belum tercatat membayar DAM di SISKOHAT. Kasus otomatis selesai (RESOLVED) setelah data setoran DAM diimpor atau ditandai Sudah.',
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
