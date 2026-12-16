<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pilgrim_enrollments', function (Blueprint $table) {
            if (! Schema::hasColumn('pilgrim_enrollments', 'is_eligible_repayment')) {
                $table->boolean('is_eligible_repayment')->default(true)->after('repayment_stage')->index();
            }
            if (! Schema::hasColumn('pilgrim_enrollments', 'eligible_verified_at')) {
                $table->timestamp('eligible_verified_at')->nullable()->after('is_eligible_repayment');
            }
        });

        // Perluas kolom source_type dari ENUM menjadi VARCHAR(40) agar mendukung 'BERHAK_LUNAS' di MySQL 8 & MariaDB
        DB::statement("ALTER TABLE `import_batches` MODIFY COLUMN `source_type` VARCHAR(40) NOT NULL");
        DB::statement("ALTER TABLE `import_column_presets` MODIFY COLUMN `source_type` VARCHAR(40) NOT NULL");
    }

    public function down(): void
    {
        Schema::table('pilgrim_enrollments', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('pilgrim_enrollments', 'eligible_verified_at') ? 'eligible_verified_at' : null,
                Schema::hasColumn('pilgrim_enrollments', 'is_eligible_repayment') ? 'is_eligible_repayment' : null,
            ]);
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
