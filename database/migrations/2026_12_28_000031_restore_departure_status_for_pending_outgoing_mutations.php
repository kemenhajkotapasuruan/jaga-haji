<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Pulihkan departure_status jamaah yang mutasi keluarnya masih DIAJUKAN / DIPROSES (MUTASI_KELUAR_PROSES)
        // agar kembali tampil di Monitoring aktif & Dashboard sampai status mutasinya menjadi SELESAI.
        $pendingIds = DB::table('pilgrim_enrollments')
            ->where('mutation_status', 'MUTASI_KELUAR_PROSES')
            ->where('departure_status', 'MUTASI_KELUAR')
            ->pluck('id');

        if ($pendingIds->isEmpty()) {
            return;
        }

        $paidIds = DB::table('pilgrim_payments')
            ->whereIn('enrollment_id', $pendingIds)
            ->where('payment_status', 'LUNAS')
            ->pluck('enrollment_id')
            ->flip();

        foreach ($pendingIds as $enrollmentId) {
            DB::table('pilgrim_enrollments')
                ->where('id', $enrollmentId)
                ->update([
                    'departure_status' => isset($paidIds[$enrollmentId]) ? 'BERANGKAT' : 'BELUM_KONFIRMASI',
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Tidak perlu revert otomatis agar tidak mengganggu status operasional terbaru.
    }
};
