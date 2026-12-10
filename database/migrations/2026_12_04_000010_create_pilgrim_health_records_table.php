<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pilgrim_health_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->unique()->constrained('pilgrim_enrollments')->cascadeOnDelete();
            $table->enum('istithaah_status', [
                'BELUM_PERIKSA',
                'MEMENUHI',
                'MEMENUHI_DENGAN_PENDAMPINGAN',
                'TIDAK_MEMENUHI',
            ])->default('BELUM_PERIKSA')->index();
            $table->string('raw_istithaah_text', 255)->nullable();
            $table->boolean('needs_companion')->default(false)->index();
            $table->text('medical_notes')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pilgrim_health_records');
    }
};
