<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mitigation_rules', function (Blueprint $table) {
            $table->id();
            $table->string('rule_code', 30)->unique();
            $table->string('name', 150);
            $table->enum('category', [
                'KESEHATAN',
                'DOKUMEN_VISA',
                'PELUNASAN',
                'KUALITAS_DATA',
                'LANSIA_PENDAMPINGAN',
            ]);
            $table->enum('severity', ['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'])->default('MEDIUM');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('threshold_value')->nullable()->comment('Misal: batas usia lansia (65) atau bulan expired paspor (6)');
            $table->text('description')->nullable();
            $table->text('wa_template')->nullable();
            $table->timestamps();
        });

        Schema::create('import_column_presets', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->enum('source_type', [
                'REGULER', 'MONITORING', 'PELUNASAN', 'CADANGAN',
                'ISTITHAAH', 'VERIFIKASI_VISA', 'PENGGABUNGAN', 'MUTASI',
            ])->index();
            $table->json('column_map')->comment('Mapping: internal_field => excel_header_name');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('operational_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('slug', 80)->unique();
            $table->string('color', 30)->default('primary');
            $table->string('description', 200)->nullable();
            $table->timestamps();
        });

        Schema::create('enrollment_operational_tag', function (Blueprint $table) {
            $table->foreignId('pilgrim_enrollment_id')->constrained('pilgrim_enrollments')->cascadeOnDelete();
            $table->foreignId('operational_tag_id')->constrained('operational_tags')->cascadeOnDelete();
            $table->primary(['pilgrim_enrollment_id', 'operational_tag_id'], 'pk_enrollment_op_tag');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollment_operational_tag');
        Schema::dropIfExists('operational_tags');
        Schema::dropIfExists('import_column_presets');
        Schema::dropIfExists('mitigation_rules');
    }
};
