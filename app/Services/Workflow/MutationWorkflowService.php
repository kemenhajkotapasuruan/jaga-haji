<?php

namespace App\Services\Workflow;

use App\Models\HajjSeason;
use App\Models\MitigationCase;
use App\Models\Pilgrim;
use App\Models\PilgrimEnrollment;
use App\Models\PilgrimMutation;
use App\Services\Mitigation\MitigationEngineService;

class MutationWorkflowService
{
    public const HOME_CITY = 'KOTA PASURUAN';

    public function __construct(
        protected MitigationEngineService $mitigationEngine
    ) {}

    /**
     * Deteksi otomatis arah mutasi berdasarkan Kota Asal & Kota Tujuan terhadap Kota Pasuruan.
     */
    public function detectDirection(?string $originCity, ?string $destinationCity): string
    {
        $origin = strtoupper(trim((string) $originCity));
        $dest = strtoupper(trim((string) $destinationCity));

        $originIsHome = str_contains($origin, self::HOME_CITY);
        $destIsHome = str_contains($dest, self::HOME_CITY);

        if ($destIsHome && ! $originIsHome) {
            return 'MASUK';
        }

        return 'KELUAR';
    }

    /**
     * Terapkan reaksi sistem penuh saat data Mutasi dibuat, diimpor, atau diubah statusnya.
     */
    public function syncMutation(PilgrimMutation $mutation): array
    {
        $season = $mutation->hajjSeason ?? HajjSeason::find($mutation->hajj_season_id) ?? HajjSeason::active();
        $cleanPorsi = preg_replace('/\D+/', '', (string) $mutation->no_porsi);
        $direction = $this->detectDirection($mutation->origin_city, $mutation->destination_city);

        $deadline = $season?->mutation_deadline;
        $refDate = $mutation->input_date ?? now();
        $isPastDeadline = $deadline
            ? ($refDate->gt($deadline) || (in_array($mutation->status, ['DIAJUKAN', 'DIPROSES'], true) && now()->gt($deadline)))
            : false;

        $pilgrim = $cleanPorsi !== ''
            ? Pilgrim::where('no_porsi', $cleanPorsi)->first()
            : ($mutation->pilgrim_id ? Pilgrim::find($mutation->pilgrim_id) : null);

        // Jika MUTASI MASUK dan belum ada data jamaah di DB Kota Pasuruan -> buat profil & kepesertaan otomatis
        if ($direction === 'MASUK' && ! $pilgrim && $cleanPorsi !== '') {
            $pilgrim = Pilgrim::create([
                'no_porsi' => $cleanPorsi,
                'full_name' => $mutation->pilgrim_name ?: 'JAMAAH MUTASI MASUK',
                'city_name' => $mutation->status === 'SELESAI' ? self::HOME_CITY : ($mutation->origin_city ?: self::HOME_CITY),
                'province_name' => $mutation->destination_province ?: 'JAWA TIMUR',
            ]);
        }

        $mutation->updateQuietly([
            'no_porsi' => $cleanPorsi !== '' ? $cleanPorsi : $mutation->no_porsi,
            'direction' => $direction,
            'pilgrim_id' => $pilgrim?->id,
            'is_past_deadline' => $isPastDeadline,
        ]);

        if (! $pilgrim || ! $season) {
            return ['direction' => $direction, 'actions' => ['Data mutasi tercatat tanpa enrollment terkait.']];
        }

        $enrollment = PilgrimEnrollment::where('hajj_season_id', $season->id)
            ->where('pilgrim_id', $pilgrim->id)
            ->first();

        if (! $enrollment && $direction === 'MASUK') {
            $enrollment = PilgrimEnrollment::create([
                'hajj_season_id' => $season->id,
                'pilgrim_id' => $pilgrim->id,
                'quota_category' => 'URUT_PORSI',
                'repayment_stage' => 'TAHAP_1',
                'is_eligible_repayment' => $mutation->status !== 'DITOLAK',
                'embarkation_code' => $mutation->destination_embarkation ?: 'SUB',
                'departure_status' => $mutation->status === 'DITOLAK' ? 'BATAL' : 'BERANGKAT',
                'mutation_status' => $mutation->status === 'SELESAI'
                    ? 'MUTASI_MASUK_SELESAI'
                    : ($mutation->status === 'DITOLAK' ? 'NONE' : 'MUTASI_MASUK_PROSES'),
                'last_monitored_at' => now(),
            ]);
        }

        $actions = [];

        if ($enrollment) {
            if ($direction === 'KELUAR') {
                $actions = $this->applyOutgoingReaction($mutation, $enrollment);
            } else {
                $actions = $this->applyIncomingReaction($mutation, $pilgrim, $enrollment);
            }

            $this->mitigationEngine->evaluateEnrollment($enrollment->fresh());
        }

        // Lapis 1 (Lintas Layanan): Jika jamaah ini Mutasi Masuk ke Kota Pasuruan dan menjadi Porsi Awal
        // pada usulan Penggabungan Mahram / Pendamping Lansia, otomatis aktifkan porsi penggabungnya di Kota Pasuruan.
        if ($direction === 'MASUK' && $cleanPorsi !== '') {
            $mergerActions = app(MahramWorkflowService::class)->syncByPrimaryMutation(
                $cleanPorsi,
                $season->id,
                $mutation->status !== 'DITOLAK'
            );
            $actions = array_merge($actions, $mergerActions);
        }

        return [
            'direction' => $direction,
            'is_past_deadline' => $isPastDeadline,
            'actions' => $actions,
        ];
    }

    protected function applyOutgoingReaction(PilgrimMutation $mutation, PilgrimEnrollment $enrollment): array
    {
        $actions = [];

        if ($mutation->status === 'SELESAI') {
            $hadKloter = filled($enrollment->kloter_id) || filled($enrollment->kloter);

            $enrollment->update([
                'departure_status' => 'MUTASI_KELUAR',
                'mutation_status' => 'MUTASI_KELUAR_SELESAI',
                'kloter_id' => null,
                'kloter' => null,
                'rombongan' => null,
                'regu' => null,
                'last_monitored_at' => now(),
            ]);
            $actions[] = "Status keberangkatan diubah ke MUTASI_KELUAR (dikeluarkan dari kuota aktif Kota Pasuruan).";

            if ($hadKloter) {
                $actions[] = "Kursi Kloter/Rombongan/Regu otomatis dilepas dari manifest Kota Pasuruan.";
            }

            $resolved = MitigationCase::where('enrollment_id', $enrollment->id)
                ->whereIn('status', ['OPEN', 'IN_PROGRESS', 'WAITING_JAMAAH'])
                ->update([
                    'status' => 'RESOLVED',
                    'resolved_at' => now(),
                ]);

            if ($resolved > 0) {
                $actions[] = "{$resolved} tiket mitigasi terbuka otomatis ditutup (dialihkan ke {$mutation->destination_city}).";
            }
        } elseif ($mutation->status === 'DITOLAK') {
            $enrollment->update([
                'mutation_status' => 'NONE',
                'departure_status' => $enrollment->departure_status === 'MUTASI_KELUAR' ? 'BERANGKAT' : $enrollment->departure_status,
            ]);
            $actions[] = "Mutasi keluar ditolak — status jamaah dikembalikan ke kuota aktif Kota Pasuruan.";
        } else {
            $updates = [
                'mutation_status' => 'MUTASI_KELUAR_PROSES',
                'last_monitored_at' => now(),
            ];

            // Selama status mutasi keluar masih DIAJUKAN / DIPROSES, jamaah tetap aktif di Monitoring
            // & tidak dikeluarkan dari kuota Kota Pasuruan sampai statusnya menjadi SELESAI.
            if ($enrollment->departure_status === 'MUTASI_KELUAR') {
                $isPaid = $enrollment->payment?->payment_status === 'LUNAS';
                $updates['departure_status'] = $isPaid ? 'BERANGKAT' : 'BELUM_KONFIRMASI';
            }

            $enrollment->update($updates);
            $actions[] = "Mutasi keluar (tujuan: {$mutation->destination_city}) berstatus {$mutation->status} — jamaah tetap tampil di Monitoring aktif & kuota Kota Pasuruan sampai status mutasi menjadi SELESAI.";
        }

        return $actions;
    }

    protected function applyIncomingReaction(PilgrimMutation $mutation, Pilgrim $pilgrim, PilgrimEnrollment $enrollment): array
    {
        $actions = [];

        if ($mutation->status === 'SELESAI') {
            $pilgrim->update([
                'city_name' => self::HOME_CITY,
                'province_name' => $mutation->destination_province ?: 'JAWA TIMUR',
            ]);

            $enrollment->update([
                'departure_status' => 'BERANGKAT',
                'mutation_status' => 'MUTASI_MASUK_SELESAI',
                'is_eligible_repayment' => true,
                'embarkation_code' => $mutation->destination_embarkation ?: 'SUB',
                'last_monitored_at' => now(),
            ]);
            $actions[] = 'Jamaah resmi masuk kuota aktif Kota Pasuruan (BERANGKAT), terhitung realtime di Dashboard & siap masuk kloterisasi.';
        } elseif ($mutation->status === 'DITOLAK') {
            $enrollment->update([
                'mutation_status' => 'NONE',
                'departure_status' => 'BATAL',
                'is_eligible_repayment' => false,
            ]);
            $actions[] = 'Mutasi masuk ditolak — jamaah tidak masuk kuota keberangkatan Kota Pasuruan.';
        } else {
            $enrollment->update([
                'departure_status' => 'BERANGKAT',
                'mutation_status' => 'MUTASI_MASUK_PROSES',
                'is_eligible_repayment' => true,
                'embarkation_code' => $mutation->destination_embarkation ?: ($enrollment->embarkation_code ?: 'SUB'),
                'last_monitored_at' => now(),
            ]);
            $actions[] = "Mutasi Masuk tercatat (asal: {$mutation->origin_city}) — langsung terhitung sebagai Jamaah Aktif Siap Berangkat di Dashboard secara realtime & dipantau kelengkapan dokumen sebelum 10 Jan 2027.";
        }

        return $actions;
    }

    /**
     * Kembalikan status kepesertaan jamaah di Monitoring saat catatan mutasi dihapus.
     */
    public function revertMutation(PilgrimMutation $mutation): array
    {
        $seasonId = $mutation->hajj_season_id ?: HajjSeason::active()?->id;
        $pilgrimId = $mutation->pilgrim_id
            ?: Pilgrim::where('no_porsi', preg_replace('/\D+/', '', (string) $mutation->no_porsi))->value('id');

        if (! $pilgrimId || ! $seasonId) {
            return [];
        }

        $other = PilgrimMutation::where('hajj_season_id', $seasonId)
            ->where('pilgrim_id', $pilgrimId)
            ->where('id', '!=', $mutation->id)
            ->latest('id')
            ->first();

        if ($other) {
            return $this->syncMutation($other)['actions'] ?? [];
        }

        $enrollment = PilgrimEnrollment::where('hajj_season_id', $seasonId)
            ->where('pilgrim_id', $pilgrimId)
            ->first();

        if (! $enrollment) {
            return [];
        }

        $updates = [
            'mutation_status' => 'NONE',
            'last_monitored_at' => now(),
        ];

        if ($enrollment->departure_status === 'MUTASI_KELUAR') {
            $updates['departure_status'] = 'BELUM_KONFIRMASI';
        }

        $enrollment->update($updates);
        $this->mitigationEngine->evaluateEnrollment($enrollment->fresh());

        $actions = ['Status mutasi pada Monitoring dikembalikan ke normal (NONE) dan tiket mitigasi dievaluasi ulang.'];

        if ($mutation->direction === 'MASUK') {
            $cleanPorsi = preg_replace('/\D+/', '', (string) $mutation->no_porsi);
            if ($cleanPorsi !== '') {
                $mergerActions = app(MahramWorkflowService::class)->syncByPrimaryMutation($cleanPorsi, $seasonId, false);
                $actions = array_merge($actions, $mergerActions);
            }
        }

        return $actions;
    }
}
