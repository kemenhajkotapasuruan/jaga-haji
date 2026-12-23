<?php

use App\Models\HajjSeason;
use App\Services\Mitigation\MitigationEngineService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mitigation_rules')) {
            $now = now();
            DB::table('mitigation_rules')->updateOrInsert(
                ['rule_code' => 'MIT-DAM-01'],
                [
                    'name' => 'Sudah Lunas BPIH Namun Belum Membayar DAM',
                    'category' => 'PELUNASAN',
                    'severity' => 'HIGH',
                    'threshold_value' => null,
                    'description' => 'Mendeteksi jamaah aktif yang sudah berstatus Lunas BPIH namun belum tercatat membayar DAM di SISKOHAT. Kasus otomatis selesai (RESOLVED) setelah data setoran DAM diimpor atau ditandai Sudah.',
                    'wa_template' => "Assalamu'alaikum Bapak/Ibu {nama} (No. Porsi {no_porsi}), Anda sudah tercatat Lunas BPIH namun pembayaran DAM belum tercatat di SISKOHAT. Mohon segera menyelesaikan pembayaran DAM melalui bank/lembaga resmi atau berkoordinasi dengan Kemenhaj Kota Pasuruan / KBIHU.",
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        // Evaluasi otomatis musim aktif agar kasus MIT-DAM-01 langsung terbentuk pasca deploy
        if (Schema::hasTable('hajj_seasons') && Schema::hasTable('mitigation_cases')) {
            $activeSeason = HajjSeason::active();
            if ($activeSeason) {
                app(MitigationEngineService::class)->evaluateSeason($activeSeason->id);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('mitigation_cases')) {
            DB::table('mitigation_cases')->where('rule_code', 'MIT-DAM-01')->delete();
        }
        if (Schema::hasTable('mitigation_rules')) {
            DB::table('mitigation_rules')->where('rule_code', 'MIT-DAM-01')->delete();
        }
    }
};
