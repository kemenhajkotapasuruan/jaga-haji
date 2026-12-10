<?php

namespace App\Services\Workflow;

use App\Models\FamilyGroup;
use App\Models\HajjSeason;
use App\Models\MahramMerger;
use App\Models\MitigationCase;
use App\Models\Pilgrim;
use App\Models\PilgrimEnrollment;
use App\Services\Mitigation\MitigationEngineService;

class MahramWorkflowService
{
    public const HOME_CITY = 'KOTA PASURUAN';

    public function __construct(
        protected MitigationEngineService $mitigationEngine
    ) {}

    public function normalizeCity(?string $city): string
    {
        $upper = strtoupper(trim((string) $city));
        // Hilangkan spasi berlebih termasuk penulisan seperti "KAB. M A L A N G"
        $collapsed = preg_replace('/\s+/', ' ', $upper) ?? $upper;

        return $collapsed;
    }

    public function isHomeCity(?string $city): bool
    {
        $norm = $this->normalizeCity($city);
        if ($norm === '') {
            return false;
        }

        // Tangani variasi spasi antar huruf seperti "K O T A  P A S U R U A N"
        $compact = str_replace(' ', '', $norm);

        return str_contains($norm, self::HOME_CITY) || str_contains($compact, 'KOTAPASURUAN');
    }

    /**
     * True jika Porsi Awal berada di luar Kota Pasuruan (artinya jamaah Kota Pasuruan
     * mengajukan penggabungan/pendampingan ke Kab/Kota lain -> TIDAK tercatat di Monitoring & Data Jamaah Kota Pasuruan).
     */
    public function isOutboundToOtherCity(MahramMerger $merger): bool
    {
        $primaryCity = $this->normalizeCity($merger->primary_city);

        if ($primaryCity !== '') {
            return ! $this->isHomeCity($primaryCity);
        }

        // Fallback: jika primary_city kosong, cek apakah porsi awal terdaftar di DB Kota Pasuruan
        $cleanPrimary = preg_replace('/\D+/', '', (string) $merger->primary_no_porsi);
        if ($cleanPrimary !== '') {
            $primary = Pilgrim::where('no_porsi', $cleanPrimary)->first();
            if ($primary && filled($primary->city_name)) {
                return ! $this->isHomeCity($primary->city_name);
            }
        }

        return false;
    }

    public function getDirectionLabel(MahramMerger $merger): string
    {
        if ($this->isOutboundToOtherCity($merger)) {
            $dest = trim((string) $merger->primary_city) ?: 'Kab/Kota Lain';

            return "Gabung ke Luar Kota ({$dest})";
        }

        if ($this->isCrossCity($merger)) {
            $src = trim((string) $merger->merged_city) ?: 'Luar Kota';

            return "Masuk dari Luar Kota ({$src})";
        }

        return 'Dalam Kota Pasuruan';
    }

    /**
     * Terapkan reaksi sistem penuh saat usulan Penggabungan Mahram / Pendampingan Lansia
     * dibuat, diimpor, disetujui, atau ditolak.
     */
    public function syncMerger(MahramMerger $merger): array
    {
        $season = $merger->hajjSeason ?? HajjSeason::find($merger->hajj_season_id) ?? HajjSeason::active();
        if (! $season) {
            return ['actions' => []];
        }

        $actions = [];
        $isCompanion = $merger->merger_type === 'LANSIA_ANAK_KANDUNG';
        $stage2Reason = $isCompanion ? 'PENDAMPING_LANSIA' : 'PENGGABUNGAN_MAHRAM';
        $quotaCategory = $isCompanion ? 'PENDAMPING_LANSIA' : 'PENGGABUNGAN_MAHRAM';

        $cleanPrimary = preg_replace('/\D+/', '', (string) $merger->primary_no_porsi);
        $cleanMerged = preg_replace('/\D+/', '', (string) $merger->merged_no_porsi);

        // ATURAN KHUSUS: Jika Jamaah Kota Pasuruan menggabung / mendampingi ke Kab/Kota Lain
        // (Porsi Awal di luar Kota Pasuruan) -> TIDAK dicatat dalam Data Monitoring maupun Data Jamaah.
        if ($this->isOutboundToOtherCity($merger)) {
            $removed = $this->excludeOutboundPilgrim($cleanMerged, $merger->merged_pilgrim_id, $season->id);

            $merger->updateQuietly([
                'primary_no_porsi' => $cleanPrimary !== '' ? $cleanPrimary : $merger->primary_no_porsi,
                'merged_no_porsi' => $cleanMerged !== '' ? $cleanMerged : $merger->merged_no_porsi,
                'primary_pilgrim_id' => null,
                'merged_pilgrim_id' => null,
            ]);

            $dest = trim((string) $merger->primary_city) ?: 'Kab/Kota Lain';
            $actions[] = "Penggabungan/pendampingan ke luar kota ({$dest}) hanya dicatat sebagai arsip layanan dan TIDAK dimasukkan ke Data Monitoring maupun Data Jamaah Kota Pasuruan.";
            if ($removed) {
                $actions[] = 'Data penggabung/pendamping terkait telah dikeluarkan dari Data Monitoring & Data Jamaah.';
            }

            return [
                'is_outbound' => true,
                'is_cross_city' => true,
                'stage2_reason' => $stage2Reason,
                'actions' => $actions,
            ];
        }

        // 1. Cari / tautkan Porsi Awal (Kota Pasuruan) & Porsi Gabung (Dalam Kota atau Luar Kota)
        $primaryPilgrim = $cleanPrimary !== ''
            ? Pilgrim::where('no_porsi', $cleanPrimary)->first()
            : ($merger->primary_pilgrim_id ? Pilgrim::find($merger->primary_pilgrim_id) : null);

        $mergedPilgrim = $cleanMerged !== ''
            ? Pilgrim::where('no_porsi', $cleanMerged)->first()
            : ($merger->merged_pilgrim_id ? Pilgrim::find($merger->merged_pilgrim_id) : null);

        // Jika Porsi Gabung / Pendamping (baik dari dalam Kota Pasuruan maupun luar kota) belum ada di Data Jamaah -> buat otomatis
        if (! $mergedPilgrim && $cleanMerged !== '') {
            $mergedPilgrim = Pilgrim::create([
                'no_porsi' => $cleanMerged,
                'full_name' => $merger->merged_name ?: 'JAMAAH PENGGABUNGAN',
                'address' => $merger->merged_address,
                'city_name' => $merger->merged_city ?: self::HOME_CITY,
                'province_name' => $merger->province_name ?: 'JAWA TIMUR',
                'registered_at' => $merger->merged_registered_at,
            ]);
            $originLabel = $this->isCrossCity($merger) ? "dari luar kota ({$merger->merged_city})" : 'dalam Kota Pasuruan';
            $actions[] = "Data Jamaah porsi gabung/pendamping {$originLabel} ({$cleanMerged}) otomatis dimasukkan ke Data Jamaah.";
        }

        $merger->updateQuietly([
            'primary_no_porsi' => $cleanPrimary !== '' ? $cleanPrimary : $merger->primary_no_porsi,
            'merged_no_porsi' => $cleanMerged !== '' ? $cleanMerged : $merger->merged_no_porsi,
            'primary_pilgrim_id' => $primaryPilgrim?->id,
            'merged_pilgrim_id' => $mergedPilgrim?->id,
        ]);

        // 2. Satukan dalam 1 FamilyGroup agar Kloterisasi menjaga dalam 1 Kloter/Rombongan/Regu & MIT-KEL-01 aktif
        if ($primaryPilgrim && $mergedPilgrim && $merger->status !== 'DITOLAK') {
            $groupId = $primaryPilgrim->family_group_id ?? $mergedPilgrim->family_group_id;
            if (! $groupId) {
                $group = FamilyGroup::firstOrCreate(
                    ['group_code' => 'MHR-' . substr($cleanPrimary ?: $merger->primary_no_porsi, -6)],
                    [
                        'name' => ($isCompanion ? 'Pendampingan Lansia: ' : 'Mahram: ') . $merger->primary_name,
                        'notes' => "Otomatis dari usulan {$merger->merger_type} ({$merger->letter_no})",
                    ]
                );
                $groupId = $group->id;
                $actions[] = "Kelompok keluarga ({$group->group_code}) otomatis dibuat agar tetap 1 kloter/regu.";
            }

            if ($primaryPilgrim->family_group_id !== $groupId) {
                $primaryPilgrim->updateQuietly([
                    'family_group_id' => $groupId,
                    'family_role' => $primaryPilgrim->family_role ?: 'KEPALA_KELUARGA',
                ]);
            }

            $mergedRole = match ($merger->merger_type) {
                'MAHRAM_SUAMI_ISTRI' => 'PASANGAN',
                'LANSIA_ANAK_KANDUNG' => 'PENDAMPING',
                default => 'ANAK',
            };

            if ($mergedPilgrim->family_group_id !== $groupId || ! $mergedPilgrim->family_role) {
                $mergedPilgrim->updateQuietly([
                    'family_group_id' => $groupId,
                    'family_role' => $mergedRole,
                ]);
            }
        }

        // 3. Sinkronkan kepesertaan (PilgrimEnrollment) Porsi Gabung untuk Pelunasan Tahap II di Data Monitoring
        $mergedEnrollment = null;
        if ($mergedPilgrim) {
            $primaryEnrollment = $primaryPilgrim
                ? PilgrimEnrollment::where('hajj_season_id', $season->id)->where('pilgrim_id', $primaryPilgrim->id)->first()
                : null;

            $mergedEnrollment = PilgrimEnrollment::where('hajj_season_id', $season->id)
                ->where('pilgrim_id', $mergedPilgrim->id)
                ->first();

            if (! $mergedEnrollment) {
                $mergedEnrollment = PilgrimEnrollment::create([
                    'hajj_season_id' => $season->id,
                    'pilgrim_id' => $mergedPilgrim->id,
                    'quota_category' => $quotaCategory,
                    'repayment_stage' => 'TAHAP_2',
                    'stage2_reason' => $stage2Reason,
                    'kbihu_id' => $primaryEnrollment?->kbihu_id,
                    'embarkation_code' => $primaryEnrollment?->embarkation_code ?? 'SUB',
                    'departure_status' => $merger->status === 'DISETUJUI' ? 'BERANGKAT' : ($merger->status === 'DITOLAK' ? 'TUNDA' : 'BELUM_KONFIRMASI'),
                    'last_monitored_at' => now(),
                ]);
                $actions[] = "Porsi gabung otomatis dimasukkan ke Data Monitoring Pelunasan Tahap II ({$stage2Reason}).";
            } else {
                $updates = [
                    'quota_category' => $quotaCategory,
                    'repayment_stage' => 'TAHAP_2',
                    'stage2_reason' => $stage2Reason,
                    'last_monitored_at' => now(),
                ];

                if ($merger->status === 'DISETUJUI') {
                    $updates['departure_status'] = 'BERANGKAT';
                    $siskoh = $season->stage2_doc_deadline ? HajjSeason::formatDateShort($season->stage2_doc_deadline) : 'batas SE';
                    $stage2 = $season->stage2PeriodLabel();
                    $actions[] = "Usulan DISETUJUI — porsi gabung aktif BERANGKAT & dibuka untuk Pelunasan Tahap II (entri SISKOHAT maks. {$siskoh}, pelunasan {$stage2}).";
                } elseif ($merger->status === 'DITOLAK') {
                    if (in_array($mergedEnrollment->quota_category, ['PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA'], true)) {
                        $updates['departure_status'] = 'TUNDA';
                        $updates['delay_reason_note'] = trim(($mergedEnrollment->delay_reason_note ? $mergedEnrollment->delay_reason_note . ' | ' : '') . 'Usulan penggabungan/pendampingan ditolak.');
                    }
                    $actions[] = 'Usulan DITOLAK — porsi gabung dialihkan ke status TUNDA dan Porsi Awal dievaluasi ulang.';
                }

                $mergedEnrollment->update($updates);
            }
        }

        // 4. Evaluasi ulang Mitigasi Engine untuk Porsi Awal & Porsi Gabung
        if ($primaryPilgrim) {
            $primaryEnr = PilgrimEnrollment::where('hajj_season_id', $season->id)
                ->where('pilgrim_id', $primaryPilgrim->id)
                ->first();
            if ($primaryEnr) {
                $this->mitigationEngine->evaluateEnrollment($primaryEnr->fresh());
            }
        }

        if ($mergedEnrollment) {
            $this->mitigationEngine->evaluateEnrollment($mergedEnrollment->fresh());
        }

        return [
            'is_outbound' => false,
            'is_cross_city' => $this->isCrossCity($merger),
            'stage2_reason' => $stage2Reason,
            'actions' => $actions,
        ];
    }

    /**
     * Keluarkan porsi gabung/pendamping yang bergabung ke Kab/Kota lain dari Data Monitoring & Data Jamaah.
     */
    protected function excludeOutboundPilgrim(string $cleanMergedPorsi, ?int $mergedPilgrimId, int $seasonId): bool
    {
        $pilgrim = $cleanMergedPorsi !== ''
            ? Pilgrim::where('no_porsi', $cleanMergedPorsi)->first()
            : ($mergedPilgrimId ? Pilgrim::find($mergedPilgrimId) : null);

        if (! $pilgrim) {
            return false;
        }

        $enrollments = PilgrimEnrollment::where('pilgrim_id', $pilgrim->id)
            ->where('hajj_season_id', $seasonId)
            ->get();

        foreach ($enrollments as $enr) {
            MitigationCase::where('enrollment_id', $enr->id)->delete();
            $enr->healthRecord()->delete();
            $enr->payment()->delete();
            $enr->document()->delete();
            $enr->delete();
        }

        // Hapus juga dari Data Jamaah jika tidak memiliki enrollment musim lain / mutasi / pelimpahan
        $hasOtherRecords = PilgrimEnrollment::where('pilgrim_id', $pilgrim->id)->exists()
            || $pilgrim->mutations()->exists()
            || $pilgrim->delegations()->exists();

        if (! $hasOtherRecords) {
            $pilgrim->forceDelete();
        }

        return true;
    }

    public function isCrossCity(MahramMerger $merger): bool
    {
        $c1 = $this->normalizeCity($merger->primary_city);
        $c2 = $this->normalizeCity($merger->merged_city);

        if ($c1 === '' || $c2 === '') {
            return false;
        }

        return $c1 !== $c2;
    }
}
