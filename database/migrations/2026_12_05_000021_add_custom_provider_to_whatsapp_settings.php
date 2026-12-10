<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE whatsapp_settings MODIFY COLUMN provider VARCHAR(40) NOT NULL DEFAULT 'SIMULATION'");

        Schema::table('whatsapp_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('whatsapp_settings', 'http_method')) {
                $table->string('http_method', 15)->default('POST_JSON')->after('sender_number');
            }
            if (! Schema::hasColumn('whatsapp_settings', 'auth_type')) {
                $table->string('auth_type', 30)->default('BODY_API_KEY')->after('http_method');
            }
            if (! Schema::hasColumn('whatsapp_settings', 'phone_field')) {
                $table->string('phone_field', 40)->default('number')->after('auth_type');
            }
            if (! Schema::hasColumn('whatsapp_settings', 'message_field')) {
                $table->string('message_field', 40)->default('message')->after('phone_field');
            }
            if (! Schema::hasColumn('whatsapp_settings', 'token_field')) {
                $table->string('token_field', 40)->default('api_key')->after('message_field');
            }
            if (! Schema::hasColumn('whatsapp_settings', 'sender_field')) {
                $table->string('sender_field', 40)->nullable()->default('sender')->after('token_field');
            }
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_settings', function (Blueprint $table) {
            foreach (['http_method', 'auth_type', 'phone_field', 'message_field', 'token_field', 'sender_field'] as $col) {
                if (Schema::hasColumn('whatsapp_settings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
