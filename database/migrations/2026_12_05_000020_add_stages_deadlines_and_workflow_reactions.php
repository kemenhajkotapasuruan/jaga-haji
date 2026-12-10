<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. 4 Tanggal Penting di hajj_seasons
        Schema::table('hajj_seasons', function (Blueprint $table) {
            $table->date('stage1_deadline')->nullable()->after('repayment_deadline');       // 10 Des 2026
            $table->date('stage2_doc_deadline')->nullable()->after('stage1_deadline');      // 20 Des 2026
            $table->date('final_deadline')->nullable()->after('stage2_doc_deadline');       // 31 Des 2026
            $table->date('mutation_deadline')->nullable()->after('final_deadline');         // 10 Jan 2027
        });

        // 2. Perluas quota_category & departure_status agar fleksibel (PENGGABUNGAN_MAHRAM, PENDAMPING_LANSIA, MUTASI_KELUAR)
        DB::statement("ALTER TABLE pilgrim_enrollments MODIFY quota_category VARCHAR(35) NOT NULL DEFAULT 'URUT_PORSI'");
        DB::statement("ALTER TABLE pilgrim_enrollments MODIFY departure_status VARCHAR(35) NOT NULL DEFAULT 'BELUM_KONFIRMASI'");

        // 3. Kolom Tahap Pelunasan (Tahap I / Tahap II), Gagal Sistem, dan Status Mutasi pada pilgrim_enrollments
        Schema::table('pilgrim_enrollments', function (Blueprint $table) {
            $table->string('repayment_stage', 20)->default('TAHAP_1')->after('quota_category')->index();
            $table->string('stage2_reason', 40)->nullable()->after('repayment_stage')->index();
            $table->boolean('is_system_failure')->default(false)->after('stage2_reason')->index();
            $table->text('system_failure_note')->nullable()->after('is_system_failure');
            $table->string('mutation_status', 35)->default('NONE')->after('departure_status')->index();
        });

        // 4. Arah Mutasi (KELUAR / MASUK) pada pilgrim_mutations
        Schema::table('pilgrim_mutations', function (Blueprint $table) {
            $table->string('direction', 20)->default('KELUAR')->after('pilgrim_name')->index();
            $table->boolean('is_past_deadline')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('pilgrim_mutations', function (Blueprint $table) {
            $table->dropColumn(['direction', 'is_past_deadline']);
        });

        Schema::table('pilgrim_enrollments', function (Blueprint $table) {
            $table->dropColumn(['repayment_stage', 'stage2_reason', 'is_system_failure', 'system_failure_note', 'mutation_status']);
        });

        Schema::table('hajj_seasons', function (Blueprint $table) {
            $table->dropColumn(['stage1_deadline', 'stage2_doc_deadline', 'final_deadline', 'mutation_deadline']);
        });
    }
};
