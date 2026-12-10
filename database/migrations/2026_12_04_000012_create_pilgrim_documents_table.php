<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pilgrim_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->unique()->constrained('pilgrim_enrollments')->cascadeOnDelete();
            $table->enum('passport_status', ['BELUM', 'SUDAH'])->default('BELUM')->index();
            $table->string('passport_no', 30)->nullable()->index();
            $table->date('passport_expired_at')->nullable();
            $table->date('passport_collected_at')->nullable();
            $table->date('passport_sent_at')->nullable();
            $table->enum('passport_sent_status', ['BELUM', 'SUDAH'])->default('BELUM');
            $table->enum('biovisa_status', ['BELUM', 'SUDAH'])->default('BELUM')->index();
            $table->string('biovisa_no', 50)->nullable();
            $table->date('biovisa_at')->nullable();
            $table->boolean('has_endorsement')->default(false);
            $table->boolean('has_payment_doc')->default(false);
            $table->boolean('has_vaccine_meningitis')->default(false);
            $table->boolean('has_vaccine_covid')->default(false);
            $table->boolean('has_kitas')->default(false);
            $table->boolean('has_supporting_doc')->default(false);
            $table->boolean('has_photo')->default(false);
            $table->boolean('doc_uploaded')->default(false);
            $table->string('doc_upload_note', 255)->nullable();
            $table->enum('verification_status', [
                'BELUM_PASPOR',
                'MENUNGGU',
                'TERIMA',
                'DIPERBAIKI',
                'TOLAK',
            ])->default('BELUM_PASPOR')->index();
            $table->date('verified_at')->nullable()->index();
            $table->string('verified_by_name', 100)->nullable();
            $table->text('verification_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pilgrim_documents');
    }
};
