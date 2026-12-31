<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kloters', function (Blueprint $table) {
            if (! Schema::hasColumn('kloters', 'embarkation_name')) {
                $table->string('embarkation_name', 100)->nullable()->after('embarkation_code');
            }
            if (! Schema::hasColumn('kloters', 'airline')) {
                $table->string('airline', 80)->nullable()->after('embarkation_name');
            }
            if (! Schema::hasColumn('kloters', 'officer_seat_count')) {
                $table->unsignedTinyInteger('officer_seat_count')->default(4)->after('capacity');
            }
            if (! Schema::hasColumn('kloters', 'tphd_seat_count')) {
                $table->unsignedTinyInteger('tphd_seat_count')->default(2)->after('officer_seat_count');
            }
            if (! Schema::hasColumn('kloters', 'total_rombongan')) {
                $table->unsignedTinyInteger('total_rombongan')->default(10)->after('tphd_seat_count');
            }
            if (! Schema::hasColumn('kloters', 'total_kafilah')) {
                $table->unsignedTinyInteger('total_kafilah')->default(5)->after('total_rombongan');
            }
            if (! Schema::hasColumn('kloters', 'is_last_kloter')) {
                $table->boolean('is_last_kloter')->default(false)->after('total_kafilah');
            }
            if (! Schema::hasColumn('kloters', 'worship_guide_name')) {
                $table->string('worship_guide_name', 150)->nullable()->after('lead_officer_name');
            }
            if (! Schema::hasColumn('kloters', 'nurse_officer_name')) {
                $table->string('nurse_officer_name', 150)->nullable()->after('medical_officer_name');
            }
            if (! Schema::hasColumn('kloters', 'phd_officer_name')) {
                $table->string('phd_officer_name', 150)->nullable()->after('nurse_officer_name');
            }
            if (! Schema::hasColumn('kloters', 'pramanifest_status')) {
                $table->string('pramanifest_status', 30)->default('DRAFT')->after('phd_officer_name');
            }
            if (! Schema::hasColumn('kloters', 'pramanifest_finalized_at')) {
                $table->timestamp('pramanifest_finalized_at')->nullable()->after('pramanifest_status');
            }
            if (! Schema::hasColumn('kloters', 'pramanifest_finalized_by')) {
                $table->foreignId('pramanifest_finalized_by')->nullable()->after('pramanifest_finalized_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('kloters', 'spma_number')) {
                $table->string('spma_number', 100)->nullable()->after('pramanifest_finalized_by');
            }
            if (! Schema::hasColumn('kloters', 'spma_issued_at')) {
                $table->date('spma_issued_at')->nullable()->after('spma_number');
            }
        });

        Schema::table('pilgrim_enrollments', function (Blueprint $table) {
            if (! Schema::hasColumn('pilgrim_enrollments', 'kafilah')) {
                $table->unsignedTinyInteger('kafilah')->nullable()->after('kloter');
            }
            if (! Schema::hasColumn('pilgrim_enrollments', 'kloter_role')) {
                $table->string('kloter_role', 20)->default('JEMAAH')->after('regu');
            }
            if (! Schema::hasColumn('pilgrim_enrollments', 'seat_order')) {
                $table->unsignedSmallInteger('seat_order')->nullable()->after('kloter_role');
            }
            if (! Schema::hasColumn('pilgrim_enrollments', 'business_class_priority')) {
                $table->string('business_class_priority', 30)->nullable()->after('seat_order');
            }
            if (! Schema::hasColumn('pilgrim_enrollments', 'business_class_companion_for_id')) {
                $table->unsignedBigInteger('business_class_companion_for_id')->nullable()->after('business_class_priority');
            }
            if (! Schema::hasColumn('pilgrim_enrollments', 'is_disability')) {
                $table->boolean('is_disability')->default(false)->after('business_class_companion_for_id');
            }
            if (! Schema::hasColumn('pilgrim_enrollments', 'is_resti')) {
                $table->boolean('is_resti')->default(false)->after('is_disability');
            }
            if (! Schema::hasColumn('pilgrim_enrollments', 'is_delayed_prev_kloter')) {
                $table->boolean('is_delayed_prev_kloter')->default(false)->after('is_resti');
            }
            if (! Schema::hasColumn('pilgrim_enrollments', 'nusuk_card_status')) {
                $table->string('nusuk_card_status', 30)->default('BELUM')->after('is_delayed_prev_kloter');
            }
            if (! Schema::hasColumn('pilgrim_enrollments', 'nusuk_distributed_at')) {
                $table->timestamp('nusuk_distributed_at')->nullable()->after('nusuk_card_status');
            }
        });

        if (! Schema::hasTable('kloter_replacements')) {
            Schema::create('kloter_replacements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kloter_id')->constrained('kloters')->cascadeOnDelete();
                $table->foreignId('hajj_season_id')->constrained('hajj_seasons')->cascadeOnDelete();
                $table->foreignId('replaced_enrollment_id')->constrained('pilgrim_enrollments')->cascadeOnDelete();
                $table->foreignId('replacement_enrollment_id')->constrained('pilgrim_enrollments')->cascadeOnDelete();
                $table->string('reason', 30); // SAKIT, MENINGGAL_DUNIA
                $table->text('reason_notes')->nullable();
                $table->unsignedTinyInteger('kafilah')->nullable();
                $table->string('rombongan', 20)->nullable();
                $table->string('regu', 20)->nullable();
                $table->unsignedSmallInteger('seat_order')->nullable();
                $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('replaced_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kloter_replacements');

        Schema::table('pilgrim_enrollments', function (Blueprint $table) {
            $cols = [
                'kafilah',
                'kloter_role',
                'seat_order',
                'business_class_priority',
                'business_class_companion_for_id',
                'is_disability',
                'is_resti',
                'is_delayed_prev_kloter',
                'nusuk_card_status',
                'nusuk_distributed_at',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('pilgrim_enrollments', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('kloters', function (Blueprint $table) {
            if (Schema::hasColumn('kloters', 'pramanifest_finalized_by')) {
                $table->dropConstrainedForeignId('pramanifest_finalized_by');
            }
            $cols = [
                'embarkation_name',
                'airline',
                'officer_seat_count',
                'tphd_seat_count',
                'total_rombongan',
                'total_kafilah',
                'is_last_kloter',
                'worship_guide_name',
                'nurse_officer_name',
                'phd_officer_name',
                'pramanifest_status',
                'pramanifest_finalized_at',
                'spma_number',
                'spma_issued_at',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('kloters', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
