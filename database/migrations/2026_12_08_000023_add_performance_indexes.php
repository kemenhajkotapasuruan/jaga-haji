<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected function addIndexIfMissing(string $table, array $columns, string $indexName): void
    {
        $exists = DB::select(
            'SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
            [$table, $indexName]
        );

        if (empty($exists)) {
            Schema::table($table, function (Blueprint $t) use ($columns, $indexName) {
                $t->index($columns, $indexName);
            });
        }
    }

    public function up(): void
    {
        $this->addIndexIfMissing('pilgrim_enrollments', ['hajj_season_id', 'departure_status', 'mutation_status'], 'idx_enr_season_dep_mut');
        $this->addIndexIfMissing('pilgrim_enrollments', ['hajj_season_id', 'quota_category', 'stage2_reason'], 'idx_enr_season_quota_s2');
        $this->addIndexIfMissing('pilgrim_enrollments', ['hajj_season_id', 'kbihu_id'], 'idx_enr_season_kbihu');
        $this->addIndexIfMissing('mitigation_cases', ['enrollment_id', 'status', 'severity'], 'idx_mc_enr_status_sev');
        $this->addIndexIfMissing('mitigation_cases', ['status', 'category', 'severity'], 'idx_mc_status_cat_sev');
        $this->addIndexIfMissing('pilgrim_mutations', ['hajj_season_id', 'direction', 'status'], 'idx_mut_season_dir_status');
        $this->addIndexIfMissing('pilgrims', ['district_id', 'deleted_at'], 'idx_pilgrims_district_del');
    }

    public function down(): void
    {
        $drops = [
            'pilgrim_enrollments' => ['idx_enr_season_dep_mut', 'idx_enr_season_quota_s2', 'idx_enr_season_kbihu'],
            'mitigation_cases' => ['idx_mc_enr_status_sev', 'idx_mc_status_cat_sev'],
            'pilgrim_mutations' => ['idx_mut_season_dir_status'],
            'pilgrims' => ['idx_pilgrims_district_del'],
        ];

        foreach ($drops as $table => $indexes) {
            foreach ($indexes as $indexName) {
                $exists = DB::select(
                    'SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
                    [$table, $indexName]
                );
                if (! empty($exists)) {
                    Schema::table($table, fn (Blueprint $t) => $t->dropIndex($indexName));
                }
            }
        }
    }
};

