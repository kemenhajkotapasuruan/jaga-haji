<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('whatsapp_settings', 'min_delay_seconds')) {
                $table->unsignedSmallInteger('min_delay_seconds')->default(12)->after('reminder_days_before_deadline');
            }
            if (! Schema::hasColumn('whatsapp_settings', 'max_delay_seconds')) {
                $table->unsignedSmallInteger('max_delay_seconds')->default(25)->after('min_delay_seconds');
            }
            if (! Schema::hasColumn('whatsapp_settings', 'batch_limit')) {
                $table->unsignedSmallInteger('batch_limit')->default(25)->after('max_delay_seconds');
            }
            if (! Schema::hasColumn('whatsapp_settings', 'daily_limit')) {
                $table->unsignedSmallInteger('daily_limit')->default(100)->after('batch_limit');
            }
            if (! Schema::hasColumn('whatsapp_settings', 'rest_every_messages')) {
                $table->unsignedSmallInteger('rest_every_messages')->default(20)->after('daily_limit');
            }
            if (! Schema::hasColumn('whatsapp_settings', 'rest_minutes')) {
                $table->unsignedSmallInteger('rest_minutes')->default(5)->after('rest_every_messages');
            }
            if (! Schema::hasColumn('whatsapp_settings', 'cooldown_hours')) {
                $table->unsignedSmallInteger('cooldown_hours')->default(24)->after('rest_minutes');
            }
            if (! Schema::hasColumn('whatsapp_settings', 'working_hours_only')) {
                $table->boolean('working_hours_only')->default(true)->after('cooldown_hours');
            }
            if (! Schema::hasColumn('whatsapp_settings', 'working_hour_start')) {
                $table->string('working_hour_start', 5)->default('08:00')->after('working_hours_only');
            }
            if (! Schema::hasColumn('whatsapp_settings', 'working_hour_end')) {
                $table->string('working_hour_end', 5)->default('16:00')->after('working_hour_start');
            }
            if (! Schema::hasColumn('whatsapp_settings', 'append_opt_in_footer')) {
                $table->boolean('append_opt_in_footer')->default(true)->after('working_hour_end');
            }
            if (! Schema::hasColumn('whatsapp_settings', 'is_queue_paused')) {
                $table->boolean('is_queue_paused')->default(false)->after('append_opt_in_footer');
            }
            if (! Schema::hasColumn('whatsapp_settings', 'consecutive_failures')) {
                $table->unsignedTinyInteger('consecutive_failures')->default(0)->after('is_queue_paused');
            }
        });

        DB::statement("ALTER TABLE whatsapp_broadcast_logs MODIFY COLUMN status VARCHAR(20) NOT NULL DEFAULT 'SIMULATED'");

        Schema::table('whatsapp_broadcast_logs', function (Blueprint $table) {
            if (! Schema::hasColumn('whatsapp_broadcast_logs', 'scheduled_at')) {
                $table->timestamp('scheduled_at')->nullable()->index()->after('provider_response');
            }
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_broadcast_logs', function (Blueprint $table) {
            if (Schema::hasColumn('whatsapp_broadcast_logs', 'scheduled_at')) {
                $table->dropColumn('scheduled_at');
            }
        });

        Schema::table('whatsapp_settings', function (Blueprint $table) {
            $cols = [
                'min_delay_seconds',
                'max_delay_seconds',
                'batch_limit',
                'daily_limit',
                'rest_every_messages',
                'rest_minutes',
                'cooldown_hours',
                'working_hours_only',
                'working_hour_start',
                'working_hour_end',
                'append_opt_in_footer',
                'is_queue_paused',
                'consecutive_failures',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('whatsapp_settings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
