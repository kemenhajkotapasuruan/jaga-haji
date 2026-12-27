<?php

namespace App\Services\Workflow;

use App\Models\FamilyGroup;
use App\Models\HajjSeason;
use App\Models\MahramMerger;
use App\Models\MitigationCase;
use App\Models\Pilgrim;
use App\Models\PilgrimEnrollment;
use App\Models\PilgrimMutation;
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
     * Cek apakah Kab/Kota Porsi Awal aslinya berada di luar Kota Pasuruan.
     */
    public function isPrimaryOutsideHomeCity(MahramMerger $merger): bool
    {
        $primaryCity = $this->normalizeCity($merger->primary_city);

        if ($primaryCity !== '') {
            return ! $this->isHomeCity($primaryCity);
        }

        $cleanPrimary = preg_replace('/\D+/', '', (string) $merger->primary_no_porsi);
        if ($cleanPrimary !== '') {
            $primary = Pilgrim::where('no_porsi', $cleanPrimary)->first();
            if ($primary && filled($primary->city_name)) {
                return ! $this->isHomeCity($primary->city_name);
            }
        }

        return false;
    }

    /**
     * Lapis 1: Cek apakah Porsi Awal (yang asalnya luar kota) memiliki Mutasi Masuk aktif ke Kota Pasuruan.
     */
    public function hasPrimaryIncomingMutation(MahramMerger $merger): bool
    {
        $cleanPrimary = preg_replace('/\D+/', '', (string) $merger->primary_no_porsi);
        if ($cleanPrimary === '') {
            return false;
        }

        $seasonId = $merger->hajj_season_id ?: HajjSeason::active()?->id;

        $hasMutation = PilgrimMutation::query()
            ->when($seasonId, fn ($q) => $q->where('hajj_season_id', $seasonId))
            ->where('no_porsi', $cleanPrimary)
            ->where('direction', 'MASUK')
            ->where('status', '!=', 'DITOLAK')
            ->exists();

        if ($hasMutation) {
            return true;
        }

        return PilgrimEnrollment::query()
            ->when($seasonId, fn ($q) => $q->where('hajj_season_id', $seasonId))
            ->whereIn('mutation_status', ['MUTASI_MASUK_PROSES', 'MUTASI_MASUK_SELESAI'])
            ->whereHas('pilgrim', fn ($p) => $p->where('no_porsi', $cleanPrimary))
            ->exists();
    }

    /**
     * Lapis 2: Cek apakah Porsi Gabung sudah terverifikasi masuk Daftar Berhak Lunas Kota Pasuruan (SISKOHAT).
     */
    public function hasMergedEligibleInHomeCity(MahramMerger $merger): bool
    {
        $cleanMerged = preg_replace('/\D+/', '', (string) $merger->merged_no_porsi);
        if ($cleanMerged === '') {
            return false;
        }

        $seasonId = $merger->hajj_season_id ?: HajjSeason::active()?->id;

        return PilgrimEnrollment::query()
            ->when($seasonId, fn ($q) => $q->where('hajj_season_id', $seasonId))
            ->where('is_eligible_repayment', true)
            ->whereNotNull('eligible_verified_at')
            ->whereHas('pilgrim', fn ($p) => $p->where('no_porsi', $cleanMerged))
            ->exists();
    }

    /**
     * Tentukan sumber deteksi jika Porsi Awal asalnya luar kota tetapi tetap berangkat dari Kota Pasuruan:
     * - 'MUTASI_MASUK' : Porsi Awal tercatat Mutasi Masuk ke Kota Pasuruan
     * - 'BERHAK_LUNAS' : Porsi Gabung masuk daftar Berhak Lunas Tahap II Kota Pasuruan
     * - 'MANUAL'       : Ditandai eksplisit oleh petugas melalui toggle "Berangkat dari Kota Pasuruan"
     */
    public function detectHomeDepartureSource(MahramMerger $merger): ?string
    {
        if (! $this->isPrimaryOutsideHomeCity($merger)) {
            return null;
        }

        if ($this->hasPrimaryIncomingMutation($merger)) {
            return 'MUTASI_MASUK';
        }

        if ($this->hasMergedEligibleInHomeCity($merger)) {
            return 'BERHAK_LUNAS';
        }

        if ((bool) $merger->depart_from_home_city) {
            return $merger->home_city_detection_source ?: 'MANUAL';
        }

        return null;
    }

    /**
     * True jika Porsi Awal asalnya luar kota namun terdeteksi/ditandai berangkat dari Kota Pasuruan.
     */
    public function isHomeDepartureOverride(MahramMerger $merger): bool
    {
        return $this->detectHomeDepartureSource($merger) !== null;
    }

    /**
     * True jika Porsi Awal berada di luar Kota Pasuruan DAN TIDAK ada sinyal berangkat dari Kota Pasuruan
     * (tidak ditandai manual, Porsi Awal tidak Mutasi Masuk, dan Porsi Gabung tidak ada di Berhak Lunas Kota Pasuruan).
     */
    public function isOutboundToOtherCity(MahramMerger $merger): bool
    {
        if (! $this->isPrimaryOutsideHomeCity($merger)) {
            return false;
        }

        return $this->detectHomeDepartureSource($merger) === null;
    }

    public function getDirectionLabel(MahramMerger $merger): string
    {
        if ($this->isOutboundToOtherCity($merger)) {
            $dest = trim((string) $merger->primary_city) ?: 'Kab/Kota Lain';

            return "Gabung ke Luar Kota ({$dest})";
        }

        $overrideSource = $this->detectHomeDepartureSource($merger);
        if ($overrideSource !== null) {
            $primaryOrigin = trim((string) $merger->primary_city) ?: 'Luar Kota';
            $viaLabel = match ($overrideSource) {
                'MUTASI_MASUK' => 'via Mutasi Masuk Porsi Awal',
                'BERHAK_LUNAS' => 'via Berhak Lunas Kota Pasuruan',
                default => 'ditandai petugas',
            };

            return "Porsi Awal {$primaryOrigin} → Berangkat dari Kota Pasuruan ({$viaLabel})";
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

        // Evaluasi 3 lapis deteksi untuk Porsi Awal Luar Kota yang berangkat dari Kota Pasuruan
        $overrideSource = $this->detectHomeDepartureSource($merger);

        if ($overrideSource !== null) {
            if (! $merger->depart_from_home_city || $merger->home_city_detection_source !== $overrideSource) {
                $merger->updateQuietly([
                    'depart_from_home_city' => true,
                    'home_city_detection_source' => $overrideSource,
                ]);
                $merger->depart_from_home_city = true;
                $merger->home_city_detection_source = $overrideSource;
            }
            $viaText = match ($overrideSource) {
                'MUTASI_MASUK' => 'Porsi Awal tercatat Mutasi Masuk ke Kota Pasuruan',
                'BERHAK_LUNAS' => 'Porsi Gabung masuk daftar resmi Berhak Lunas Tahap II Kota Pasuruan',
                default => 'ditandai Berangkat dari Kota Pasuruan oleh petugas',
            };
            $actions[] = "Terdeteksi berangkat dari Kota Pasuruan ({$viaText}) — tetap dicatat sebagai Jamaah Kota Pasuruan di Data Jamaah & Monitoring.";
        } elseif (! $this->isPrimaryOutsideHomeCity($merger) && ($merger->depart_from_home_city || $merger->home_city_detection_source !== null)) {
            $merger->updateQuietly([
                'depart_from_home_city' => false,
                'home_city_detection_source' => null,
            ]);
        }

        // ATURAN KHUSUS: Jika Jamaah Kota Pasuruan menggabung / mendampingi ke Kab/Kota Lain
        // (Porsi Awal di luar Kota Pasuruan dan TIDAK ada sinyal berangkat dari Kota Pasuruan)
        // -> TIDAK dicatat dalam Data Monitoring maupun Data Jamaah.
        if ($this->isOutboundToOtherCity($merger)) {
            $removed = $this->excludeOutboundPilgrim($cleanMerged, $merger->merged_pilgrim_id, $season->id);

            $merger->updateQuietly([
                'primary_no_porsi' => $cleanPrimary !== '' ? $cleanPrimary : $merger->primary_no_porsi,
                'merged_no_porsi' => $cleanMerged !== '' ? $cleanMerged : $merger->merged_no_porsi,
                'primary_pilgrim_id' => null,
                'merged_pilgrim_id' => null,
                'depart_from_home_city' => false,
                'home_city_detection_source' => null,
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

        // 1. Cari / tautkan Porsi Awal & Porsi Gabung
        $primaryPilgrim = $cleanPrimary !== ''
            ? Pilgrim::where('no_porsi', $cleanPrimary)->first()
            : ($merger->primary_pilgrim_id ? Pilgrim::find($merger->primary_pilgrim_id) : null);

        $mergedPilgrim = $cleanMerged !== ''
            ? Pilgrim::where('no_porsi', $cleanMerged)->first()
            : ($merger->merged_pilgrim_id ? Pilgrim::find($merger->merged_pilgrim_id) : null);

        // Jika Porsi Gabung / Pendamping belum ada di Data Jamaah -> buat otomatis
        if (! $mergedPilgrim && $cleanMerged !== '') {
            $mergedPilgrim = Pilgrim::create([
                'no_porsi' => $cleanMerged,
                'full_name' => $merger->merged_name ?: 'JAMAAH PENGGABUNGAN',
                'address' => $merger->merged_address,
                'city_name' => $overrideSource !== null ? self::HOME_CITY : ($merger->merged_city ?: self::HOME_CITY),
                'province_name' => $merger->province_name ?: 'JAWA TIMUR',
                'registered_at' => $merger->merged_registered_at,
            ]);
            $originLabel = $overrideSource !== null
                ? 'berangkat dari Kota Pasuruan'
                : ($this->isCrossCity($merger) ? "dari luar kota ({$merger->merged_city})" : 'dalam Kota Pasuruan');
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
                    'is_eligible_repayment' => $merger->status !== 'DITOLAK',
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
                    $updates['is_eligible_repayment'] = true;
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
            'is_home_override' => $overrideSource !== null,
            'detection_source' => $overrideSource,
            'stage2_reason' => $stage2Reason,
            'actions' => $actions,
        ];
    }

    /**
     * Sinkronisasi balik dari MutationWorkflowService:
     * Ketika Porsi Awal (dari luar kota) tercatat Mutasi Masuk ke Kota Pasuruan (atau dibatalkan/dihapus),
     * otomatis perbarui semua usulan Penggabungan Mahram / Pendamping Lansia yang mengacu ke Porsi Awal tersebut.
     *
     * @return array<int, string>
     */
    public function syncByPrimaryMutation(string $noPorsi, int $hajjSeasonId, bool $isIncomingActive): array
    {
        $cleanPorsi = preg_replace('/\D+/', '', $noPorsi);
        if ($cleanPorsi === '') {
            return [];
        }

        $mergers = MahramMerger::where('hajj_season_id', $hajjSeasonId)
            ->where('primary_no_porsi', $cleanPorsi)
            ->get();

        if ($mergers->isEmpty()) {
            return [];
        }

        $allActions = [];

        foreach ($mergers as $merger) {
            if ($isIncomingActive) {
                if ($this->isPrimaryOutsideHomeCity($merger)) {
                    $merger->updateQuietly([
                        'depart_from_home_city' => true,
                        'home_city_detection_source' => 'MUTASI_MASUK',
                    ]);
                }
            } elseif ($merger->home_city_detection_source === 'MUTASI_MASUK') {
                $merger->updateQuietly([
                    'depart_from_home_city' => false,
                    'home_city_detection_source' => null,
                ]);
            }

            $res = $this->syncMerger($merger->fresh());
            foreach ($res['actions'] ?? [] as $msg) {
                $allActions[] = "[Penggabungan {$merger->merged_no_porsi}] {$msg}";
            }
        }

        return $allActions;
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
