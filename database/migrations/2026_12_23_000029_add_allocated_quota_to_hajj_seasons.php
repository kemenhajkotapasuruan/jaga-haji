<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hajj_seasons', function (Blueprint $table) {
            if (! Schema::hasColumn('hajj_seasons', 'allocated_quota')) {
                $table->unsignedInteger('allocated_quota')
                    ->nullable()
                    ->after('name')
                    ->comment('Alokasi kuota resmi haji reguler Kota Pasuruan untuk musim ini');
            }
        });

        // Set alokasi kuota resmi Kota Pasuruan = 219 untuk musim aktif / 1448 H (2027 M)
        if (Schema::hasTable('hajj_seasons')) {
            $updated = DB::table('hajj_seasons')
                ->where('is_active', true)
                ->whereNull('allocated_quota')
                ->update(['allocated_quota' => 219]);

            if ($updated === 0) {
                DB::table('hajj_seasons')
                    ->where('hijri_year', 1448)
                    ->whereNull('allocated_quota')
                    ->update(['allocated_quota' => 219]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('hajj_seasons', function (Blueprint $table) {
            if (Schema::hasColumn('hajj_seasons', 'allocated_quota')) {
                $table->dropColumn('allocated_quota');
            }
        });
    }
};
