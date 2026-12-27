<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahram_mergers', function (Blueprint $table) {
            if (! Schema::hasColumn('mahram_mergers', 'depart_from_home_city')) {
                $table->boolean('depart_from_home_city')
                    ->default(false)
                    ->after('merged_registered_at');
            }

            if (! Schema::hasColumn('mahram_mergers', 'home_city_detection_source')) {
                $table->string('home_city_detection_source', 40)
                    ->nullable()
                    ->after('depart_from_home_city');
            }
        });
    }

    public function down(): void
    {
        Schema::table('mahram_mergers', function (Blueprint $table) {
            if (Schema::hasColumn('mahram_mergers', 'home_city_detection_source')) {
                $table->dropColumn('home_city_detection_source');
            }

            if (Schema::hasColumn('mahram_mergers', 'depart_from_home_city')) {
                $table->dropColumn('depart_from_home_city');
            }
        });
    }
};
