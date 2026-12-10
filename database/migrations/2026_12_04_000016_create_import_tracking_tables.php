<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('hajj_season_id')->nullable()->constrained('hajj_seasons')->nullOnDelete();
            $table->enum('source_type', [
                'REGULER',
                'MONITORING',
                'PELUNASAN',
                'CADANGAN',
                'ISTITHAAH',
                'VERIFIKASI_VISA',
                'PENGGABUNGAN',
                'MUTASI',
            ])->index();
            $table->string('file_name', 255);
            $table->string('file_path', 255)->nullable();
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('inserted_rows')->default(0);
            $table->unsignedInteger('updated_rows')->default(0);
            $table->unsignedInteger('anomaly_rows')->default(0);
            $table->enum('status', ['PREVIEW', 'PROCESSING', 'COMPLETED', 'FAILED'])->default('PREVIEW')->index();
            $table->timestamps();
        });

        Schema::create('import_anomalies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_batch_id')->constrained('import_batches')->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->string('no_porsi', 30)->nullable()->index();
            $table->enum('anomaly_type', [
                'DUPLICATE_PORSI',
                'NAME_MISMATCH_PELIMPAHAN',
                'INVALID_NIK',
                'INVALID_DATE',
                'INVALID_PHONE',
                'GENDER_MISMATCH',
                'UNKNOWN_KBIHU',
                'OTHER',
            ])->index();
            $table->string('field_name', 80)->nullable();
            $table->text('existing_value')->nullable();
            $table->text('incoming_value')->nullable();
            $table->enum('resolution_status', ['PENDING', 'KEPT_EXISTING', 'OVERWRITTEN', 'IGNORED'])->default('PENDING')->index();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_anomalies');
        Schema::dropIfExists('import_batches');
    }
};
