<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mahram_mergers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hajj_season_id')->constrained('hajj_seasons')->cascadeOnDelete();
            $table->string('province_name', 100)->default('JAWA TIMUR');
            $table->string('primary_no_porsi', 20)->index();
            $table->foreignId('primary_pilgrim_id')->nullable()->constrained('pilgrims')->nullOnDelete();
            $table->string('primary_name', 150);
            $table->unsignedTinyInteger('primary_age')->nullable();
            $table->string('primary_city', 100)->nullable();
            $table->text('primary_address')->nullable();
            $table->string('merged_no_porsi', 20)->index();
            $table->foreignId('merged_pilgrim_id')->nullable()->constrained('pilgrims')->nullOnDelete();
            $table->string('merged_name', 150);
            $table->string('merged_city', 100)->nullable();
            $table->text('merged_address')->nullable();
            $table->date('merged_registered_at')->nullable();
            $table->enum('merger_type', [
                'MAHRAM_SUAMI_ISTRI',
                'MAHRAM_ORTU_ANAK',
                'LANSIA_ANAK_KANDUNG',
                'LAINNYA',
            ])->default('MAHRAM_SUAMI_ISTRI')->index();
            $table->string('letter_no', 100)->nullable();
            $table->date('letter_date')->nullable();
            $table->string('entered_by', 100)->nullable();
            $table->date('proposed_at')->nullable();
            $table->enum('status', ['DIUSULKAN', 'DISETUJUI', 'DITOLAK'])->default('DIUSULKAN')->index();
            $table->date('approved_at')->nullable();
            $table->string('approved_by', 100)->nullable();
            $table->date('rejected_at')->nullable();
            $table->string('rejected_by', 100)->nullable();
            $table->text('notes')->nullable();
            $table->string('document_path', 255)->nullable();
            $table->string('primary_photo_path', 255)->nullable();
            $table->string('merged_photo_path', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mahram_mergers');
    }
};
