<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mitigation_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained('pilgrim_enrollments')->cascadeOnDelete();
            $table->string('rule_code', 30)->default('MANUAL')->index();
            $table->enum('category', [
                'KESEHATAN',
                'DOKUMEN_VISA',
                'PELUNASAN',
                'KUALITAS_DATA',
                'LANSIA_PENDAMPINGAN',
            ])->index();
            $table->enum('severity', ['CRITICAL', 'HIGH', 'MEDIUM', 'LOW'])->default('MEDIUM')->index();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->enum('status', ['OPEN', 'IN_PROGRESS', 'WAITING_JAMAAH', 'RESOLVED', 'CLOSED'])->default('OPEN')->index();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['enrollment_id', 'rule_code', 'status'], 'idx_mitigation_enrollment_rule_status');
        });

        Schema::create('mitigation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mitigation_case_id')->constrained('mitigation_cases')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('action_type', [
                'CALL',
                'WHATSAPP',
                'VISIT',
                'COORDINATION_KBIHU',
                'DOCUMENT_UPLOAD',
                'STATUS_CHANGE',
            ])->default('STATUS_CHANGE');
            $table->text('notes');
            $table->string('attachment_path', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mitigation_logs');
        Schema::dropIfExists('mitigation_cases');
    }
};
