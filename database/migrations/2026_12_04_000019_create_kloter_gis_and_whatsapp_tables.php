<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kloters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hajj_season_id')->constrained('hajj_seasons')->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('embarkation_code', 10)->default('SUB');
            $table->string('flight_no', 50)->nullable();
            $table->dateTime('departure_at')->nullable();
            $table->unsignedSmallInteger('capacity')->default(371);
            $table->string('lead_officer_name', 150)->nullable()->comment('TPHI / Ketua Kloter');
            $table->string('medical_officer_name', 150)->nullable()->comment('TKHI / Tim Kesehatan');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['hajj_season_id', 'code']);
        });

        Schema::table('pilgrim_enrollments', function (Blueprint $table) {
            $table->foreignId('kloter_id')->nullable()->after('delay_reason_note')->constrained('kloters')->nullOnDelete();
            $table->boolean('has_suitcase')->default(false)->after('suitcase_status');
            $table->boolean('has_uniform')->default(false)->after('has_suitcase');
            $table->boolean('has_bracelet')->default(false)->after('has_uniform');
            $table->boolean('has_manasik_book')->default(false)->after('has_bracelet');
        });

        Schema::table('subdistricts', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('postal_code');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });

        Schema::create('whatsapp_settings', function (Blueprint $table) {
            $table->id();
            $table->enum('provider', ['SIMULATION', 'FONNTE', 'WABLAS', 'WA_CLOUD_API'])->default('SIMULATION');
            $table->string('api_url', 255)->nullable();
            $table->text('api_token')->nullable();
            $table->string('sender_number', 30)->nullable();
            $table->boolean('is_enabled')->default(false);
            $table->unsignedTinyInteger('reminder_days_before_deadline')->default(14);
            $table->text('repayment_reminder_template')->nullable();
            $table->text('passport_reminder_template')->nullable();
            $table->timestamps();
        });

        Schema::create('whatsapp_broadcast_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('enrollment_id')->nullable()->constrained('pilgrim_enrollments')->nullOnDelete();
            $table->string('recipient_name', 150);
            $table->string('recipient_phone', 30);
            $table->string('category', 50)->default('MANUAL')->index();
            $table->text('message');
            $table->enum('status', ['SIMULATED', 'SENT', 'FAILED'])->default('SIMULATED')->index();
            $table->text('provider_response')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_broadcast_logs');
        Schema::dropIfExists('whatsapp_settings');
        Schema::table('subdistricts', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });
        Schema::table('pilgrim_enrollments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kloter_id');
            $table->dropColumn(['has_suitcase', 'has_uniform', 'has_bracelet', 'has_manasik_book']);
        });
        Schema::dropIfExists('kloters');
    }
};
