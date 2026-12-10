<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pilgrim_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hajj_season_id')->constrained('hajj_seasons')->cascadeOnDelete();
            $table->foreignId('pilgrim_id')->constrained('pilgrims')->cascadeOnDelete();
            $table->enum('quota_category', ['URUT_PORSI', 'LANSIA', 'LUNAS_TUNDA', 'CADANGAN'])->default('URUT_PORSI')->index();
            $table->unsignedSmallInteger('estimated_departure_year')->nullable()->index();
            $table->string('embarkation_code', 10)->default('SUB');
            $table->foreignId('kbihu_id')->nullable()->constrained('kbihus')->nullOnDelete();
            $table->foreignId('bank_branch_id')->nullable()->constrained('bank_branches')->nullOnDelete();
            $table->string('bank_account_no', 50)->nullable();
            $table->enum('departure_status', ['BELUM_KONFIRMASI', 'BERANGKAT', 'TUNDA', 'BATAL', 'WAFAT'])->default('BELUM_KONFIRMASI')->index();
            $table->foreignId('delay_reason_id')->nullable()->constrained('delay_reasons')->nullOnDelete();
            $table->text('delay_reason_note')->nullable();
            $table->string('kloter', 20)->nullable()->index();
            $table->string('rombongan', 20)->nullable();
            $table->string('regu', 20)->nullable();
            $table->string('suitcase_status', 50)->nullable();
            $table->integer('monitoring_sheet_no')->nullable();
            $table->timestamp('last_monitored_at')->nullable();
            $table->timestamps();

            $table->unique(['hajj_season_id', 'pilgrim_id']);
            $table->index(['hajj_season_id', 'departure_status', 'quota_category'], 'idx_enrollments_season_status_cat');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pilgrim_enrollments');
    }
};
