<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hajj_seasons', function (Blueprint $table) {
            if (! Schema::hasColumn('hajj_seasons', 'regulation_ref')) {
                $table->string('regulation_ref', 255)->nullable()->after('name');
            }
            if (! Schema::hasColumn('hajj_seasons', 'repayment_hours')) {
                $table->string('repayment_hours', 80)->nullable()->after('default_bpih_amount');
            }
            if (! Schema::hasColumn('hajj_seasons', 'stage1_start_date')) {
                $table->date('stage1_start_date')->nullable()->after('repayment_deadline');
            }
            if (! Schema::hasColumn('hajj_seasons', 'stage2_start_date')) {
                $table->date('stage2_start_date')->nullable()->after('stage2_doc_deadline');
            }
            if (! Schema::hasColumn('hajj_seasons', 'passport_regulation_ref')) {
                $table->string('passport_regulation_ref', 255)->nullable()->after('passport_deadline');
            }
            if (! Schema::hasColumn('hajj_seasons', 'mutation_regulation_ref')) {
                $table->string('mutation_regulation_ref', 255)->nullable()->after('mutation_deadline');
            }
        });

        // Sinkronkan Musim Haji 1448 H / 2027 M sesuai SE Dirjen Pelayanan Haji No. S-102/PL/2026
        // & Kepmen Haji dan Umrah RI No. 95, 97, dan 103 Tahun 2026 (berlaku khusus musim 1448H/2027M)
        DB::table('hajj_seasons')
            ->where('hijri_year', 1448)
            ->where('gregorian_year', 2027)
            ->update([
                'default_bpih_amount' => 58146279.00,
                'regulation_ref' => 'SE Dirjen Pelayanan Haji No. S-102/PL/2026 (Kepmen No. 95, 97 & 103 Tahun 2026)',
                'repayment_hours' => '08.00 – 15.00 WIB (Hari Kerja)',
                'repayment_deadline' => '2026-12-10',
                'stage1_start_date' => '2026-11-10',
                'stage1_deadline' => '2026-12-10',
                'stage2_doc_deadline' => '2026-12-14', // Batas entri SISKOHAT penggabungan & pendampingan
                'stage2_start_date' => '2026-12-16',
                'final_deadline' => '2026-12-31',
                'passport_regulation_ref' => 'Menyesuaikan jadwal Kanwil / SE Pengumpulan Paspor musim 1448H/2027M',
                'mutation_regulation_ref' => 'Kepmen No. 103/2026 (mutasi lintas embarkasi pasca lunas) & jadwal SE Mutasi',
                'updated_at' => now(),
            ]);

        // Perbarui deskripsi aturan mitigasi agar dinamis mengikuti SE musim aktif (tanpa tanggal hardcoded)
        $ruleUpdates = [
            'MIT-THP1-01' => [
                'name' => 'Batas Pelunasan Tahap I (Sesuai SE Musim Aktif)',
                'description' => 'Mendeteksi jamaah berhak lunas Tahap I (Lunas Tunda, Urut Porsi, Prioritas Lansia) yang belum melunasi Bipih mendekati atau melewati batas akhir Tahap I pada SE musim berjalan.',
            ],
            'MIT-THP2-01' => [
                'name' => 'Batas Pengumpulan Paspor Tahap II (Sesuai Jadwal Musim)',
                'description' => 'Mendeteksi jamaah Tahap II (Cadangan, Penggabungan Mahram, Pendamping Lansia/Disabilitas, Gagal Sistem) yang dokumen paspornya belum diinput menjelang atau melewati batas pengumpulan paspor musim berjalan.',
            ],
            'MIT-SIS-01' => [
                'name' => 'Gagal Pelunasan Tahap I — Kawal Pelunasan Tahap II',
                'description' => 'Memantau jamaah yang mengalami kegagalan pelunasan pada Tahap I agar menyelesaikan pelunasan Bipih pada jadwal Tahap II sesuai SE musim berjalan.',
            ],
            'MIT-DEAD-01' => [
                'name' => 'Batas Akhir Pelunasan Tahap II (Sesuai SE Musim Aktif)',
                'description' => 'Peringatan darurat untuk jamaah Tahap I & II yang belum tuntas pelunasan Bipih menjelang atau melewati batas akhir Pelunasan Tahap II pada SE musim berjalan.',
            ],
            'MIT-MUT-01' => [
                'name' => 'Pengawalan Mutasi Keluar / Masuk (Sesuai Jadwal Musim)',
                'description' => 'Mendeteksi proses Mutasi Keluar/Masuk (termasuk mutasi lintas embarkasi pendamping pasca lunas) yang belum selesai menjelang batas mutasi musim berjalan atau masih menempel di kloter.',
            ],
            'MIT-GAB-01' => [
                'name' => 'Pengawalan Penggabungan Mahram, Lansia & Disabilitas',
                'description' => 'Mendeteksi usulan penggabungan/pendampingan yang belum disetujui menjelang batas entri SISKOHAT, syarat Porsi Awal belum Lunas Tahap I, atau penggabungan lintas daerah/provinsi.',
            ],
        ];

        foreach ($ruleUpdates as $code => $payload) {
            DB::table('mitigation_rules')
                ->where('rule_code', $code)
                ->update(array_merge($payload, ['updated_at' => now()]));
        }
    }

    public function down(): void
    {
        Schema::table('hajj_seasons', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('hajj_seasons', 'regulation_ref') ? 'regulation_ref' : null,
                Schema::hasColumn('hajj_seasons', 'repayment_hours') ? 'repayment_hours' : null,
                Schema::hasColumn('hajj_seasons', 'stage1_start_date') ? 'stage1_start_date' : null,
                Schema::hasColumn('hajj_seasons', 'stage2_start_date') ? 'stage2_start_date' : null,
                Schema::hasColumn('hajj_seasons', 'passport_regulation_ref') ? 'passport_regulation_ref' : null,
                Schema::hasColumn('hajj_seasons', 'mutation_regulation_ref') ? 'mutation_regulation_ref' : null,
            ]);

            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
