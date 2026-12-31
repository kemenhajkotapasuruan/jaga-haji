<?php

namespace App\Services\Kloter;

use App\Models\Kloter;
use App\Models\KloterReplacement;
use App\Models\MahramMerger;
use App\Models\PilgrimEnrollment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Mesin Pengkloteran & Penyusunan Pramanifest
 * Mengacu pada Surat Edaran Dirjen Pelayanan Haji Kemenhaj RI
 * Nomor: SE-3/PL/2026 Tentang Mekanisme Pengkloteran dan Penyusunan Pramanifest.
 */
class PramanifestService
{
    public const SE_NUMBER = 'SE-3/PL/2026';

    public const MAX_PER_KAFILAH = 94;

    public const MAX_ROMBONGAN_PER_KAFILAH = 2;

    public const MAX_PER_ROMBONGAN = 45; // Termasuk 1 Ketua Rombongan (Karom)

    public const MAX_PER_REGU = 11; // Termasuk 1 Ketua Regu (Karu)

    public const MAX_REGU_PER_ROMBONGAN = 4; // 1 Karom + (4 Regu x 11) = 45 Jemaah

    /**
     * Daftar kapasitas resmi kloter per Embarkasi sesuai SE-3/PL/2026 Ketentuan E.2 & E.4.
     *
     * @var array<string, array{code: string, name: string, airline: string, capacity: int, rombongan: int, kafilah: int}>
     */
    public const EMBARKATION_PRESETS = [
        'SUB' => ['code' => 'SUB', 'name' => 'Embarkasi Surabaya', 'airline' => 'Saudia Airlines', 'capacity' => 380, 'rombongan' => 10, 'kafilah' => 5],
        'DHX' => ['code' => 'DHX', 'name' => 'Embarkasi Dhoho', 'airline' => 'Saudia Airlines', 'capacity' => 380, 'rombongan' => 10, 'kafilah' => 5],
        'BTJ' => ['code' => 'BTJ', 'name' => 'Embarkasi Aceh', 'airline' => 'Garuda Indonesia', 'capacity' => 393, 'rombongan' => 10, 'kafilah' => 5],
        'KNO' => ['code' => 'KNO', 'name' => 'Embarkasi Medan', 'airline' => 'Garuda Indonesia', 'capacity' => 360, 'rombongan' => 8, 'kafilah' => 4],
        'PDG' => ['code' => 'PDG', 'name' => 'Embarkasi Padang', 'airline' => 'Garuda Indonesia', 'capacity' => 393, 'rombongan' => 10, 'kafilah' => 5],
        'BTH' => ['code' => 'BTH', 'name' => 'Embarkasi Batam', 'airline' => 'Saudia Airlines', 'capacity' => 445, 'rombongan' => 10, 'kafilah' => 5],
        'PLM' => ['code' => 'PLM', 'name' => 'Embarkasi Palembang', 'airline' => 'Saudia Airlines', 'capacity' => 445, 'rombongan' => 10, 'kafilah' => 5],
        'JKG' => ['code' => 'JKG', 'name' => 'Embarkasi Jakarta (Garuda Indonesia)', 'airline' => 'Garuda Indonesia', 'capacity' => 393, 'rombongan' => 10, 'kafilah' => 5],
        'JKS' => ['code' => 'JKS', 'name' => 'Embarkasi Jakarta (Saudia Airlines)', 'airline' => 'Saudia Airlines', 'capacity' => 445, 'rombongan' => 10, 'kafilah' => 5],
        'KJT' => ['code' => 'KJT', 'name' => 'Embarkasi Kertajati', 'airline' => 'Saudia Airlines', 'capacity' => 445, 'rombongan' => 10, 'kafilah' => 5],
        'SOC' => ['code' => 'SOC', 'name' => 'Embarkasi Solo', 'airline' => 'Garuda Indonesia', 'capacity' => 360, 'rombongan' => 8, 'kafilah' => 4],
        'YIA' => ['code' => 'YIA', 'name' => 'Embarkasi YIA (Yogyakarta)', 'airline' => 'Garuda Indonesia', 'capacity' => 360, 'rombongan' => 8, 'kafilah' => 4],
        'BDJ' => ['code' => 'BDJ', 'name' => 'Embarkasi Banjarmasin', 'airline' => 'Lion Air / Garuda', 'capacity' => 344, 'rombongan' => 8, 'kafilah' => 4],
        'BPN' => ['code' => 'BPN', 'name' => 'Embarkasi Balikpapan', 'airline' => 'Garuda Indonesia', 'capacity' => 360, 'rombongan' => 8, 'kafilah' => 4],
        'UPG' => ['code' => 'UPG', 'name' => 'Embarkasi Makassar', 'airline' => 'Garuda Indonesia', 'capacity' => 393, 'rombongan' => 10, 'kafilah' => 5],
        'LOP' => ['code' => 'LOP', 'name' => 'Embarkasi Lombok', 'airline' => 'Garuda Indonesia', 'capacity' => 393, 'rombongan' => 10, 'kafilah' => 5],
    ];

    /**
     * @return array<string, string>
     */
    public static function embarkationOptions(): array
    {
        $options = [];
        foreach (self::EMBARKATION_PRESETS as $key => $preset) {
            $options[$key] = "{$preset['name']} ({$preset['code']}) — {$preset['capacity']} seat • {$preset['rombongan']} Romb / {$preset['kafilah']} Kafilah";
        }

        return $options;
    }

    /**
     * Hitung jumlah rombongan & kafilah baku berdasarkan kapasitas pesawat sesuai SE-3/PL/2026 E.4.
     *
     * @return array{rombongan: int, kafilah: int}
     */
    public static function structureForCapacity(int $capacity): array
    {
        if (in_array($capacity, [344, 360], true) || $capacity <= 365) {
            return ['rombongan' => 8, 'kafilah' => 4];
        }

        return ['rombongan' => 10, 'kafilah' => 5];
    }

    /**
     * Hitung nomor Kafilah dari nomor Rombongan (2 rombongan = 1 kafilah: Romb 1-2 -> Kafilah 1, dst.).
     */
    public static function kafilahForRombongan(?int $rombongan): ?int
    {
        if (! $rombongan || $rombongan < 1) {
            return null;
        }

        return (int) ceil($rombongan / self::MAX_ROMBONGAN_PER_KAFILAH);
    }

    /**
     * Pemetaan Pemimpin Kafilah/Group secara merata sesuai tabel SE-3/PL/2026 Ketentuan E.8.
     *
     * @return array<int, array{kafilah: int, label: string, rombongan_range: array<int, int>, role_title: string, officer_name: ?string}>
     */
    public function getKafilahLeaderMap(Kloter $kloter): array
    {
        $totalRombongan = (int) ($kloter->total_rombongan ?: self::structureForCapacity((int) $kloter->capacity)['rombongan']);
        $totalKafilah = (int) ($kloter->total_kafilah ?: intdiv($totalRombongan, 2));

        $definitions = [
            1 => ['role_title' => 'Ketua Kloter', 'officer_name' => $kloter->lead_officer_name],
            2 => ['role_title' => 'Pembimbing Ibadah Kloter', 'officer_name' => $kloter->worship_guide_name],
            3 => ['role_title' => 'Tenaga Kesehatan Kloter (Dokter)', 'officer_name' => $kloter->medical_officer_name],
            4 => ['role_title' => 'Tenaga Kesehatan Kloter (Perawat)', 'officer_name' => $kloter->nurse_officer_name],
            5 => ['role_title' => 'Petugas Haji Daerah (PHD / TPHD)', 'officer_name' => $kloter->phd_officer_name],
        ];

        $map = [];
        for ($k = 1; $k <= min(5, max(4, $totalKafilah)); $k++) {
            $rStart = (($k - 1) * 2) + 1;
            $rEnd = $rStart + 1;
            $map[$k] = [
                'kafilah' => $k,
                'label' => "Kafilah / Group {$k}",
                'rombongan_range' => [$rStart, $rEnd],
                'role_title' => $definitions[$k]['role_title'] ?? 'Petugas Kloter',
                'officer_name' => $definitions[$k]['officer_name'] ?? null,
            ];
        }

        return $map;
    }

    /**
     * Masukkan jemaah siap berangkat (belum berkloter) ke kloter sesuai batas kursi E.7.f
     * dan prioritas Kloter Terakhir E.1.c (Mutasi Masuk & Tertunda kloter sebelumnya).
     *
     * @param  array{only_lunas?: bool, include_cadangan?: bool, max_add?: ?int}  $options
     * @return array{added: int, skipped_capacity: int, max_seats: int, current_count: int}
     */
    public function autoAssignEligiblePilgrims(Kloter $kloter, array $options = []): array
    {
        if ($kloter->isPramanifestFinal()) {
            throw new \RuntimeException('Pramanifest sudah berstatus FINAL Request Visa (SE-3/PL/2026 E.7.d) dan tidak dapat diubah selain melalui mekanisme Batal-Ganti.');
        }

        $onlyLunas = (bool) ($options['only_lunas'] ?? true);
        $includeCadangan = (bool) ($options['include_cadangan'] ?? false);
        $maxAdd = isset($options['max_add']) && (int) $options['max_add'] > 0 ? (int) $options['max_add'] : null;

        $maxSeats = $kloter->maxPilgrimSeats();
        $currentCount = $kloter->enrollments()->count();
        $availableSeats = max(0, $maxSeats - $currentCount);

        if ($availableSeats === 0) {
            return [
                'added' => 0,
                'skipped_capacity' => 0,
                'max_seats' => $maxSeats,
                'current_count' => $currentCount,
            ];
        }

        $query = PilgrimEnrollment::query()
            ->with(['pilgrim', 'payment'])
            ->where('hajj_season_id', $kloter->hajj_season_id)
            ->where('is_eligible_repayment', true)
            ->whereNull('kloter_id')
            ->notMutatedOut()
            ->where('departure_status', 'BERANGKAT');

        if ($onlyLunas) {
            $query->whereHas('payment', fn ($p) => $p->where('payment_status', 'LUNAS'));
        }

        if (! $includeCadangan) {
            $query->where('quota_category', '!=', 'CADANGAN');
        }

        $candidates = $query->get();

        // Urutkan kandidat:
        // - Jika Kloter Terakhir (E.1.c): prioritaskan Mutasi Masuk & Jemaah Tertunda kloter sebelumnya.
        // - Selanjutnya prioritaskan Reguler/Lansia/Penggabungan, baru Cadangan.
        $sorted = $candidates->sortBy(function (PilgrimEnrollment $e) use ($kloter): string {
            $isIncoming = in_array($e->mutation_status, ['MUTASI_MASUK_PROSES', 'MUTASI_MASUK_SELESAI'], true);
            $isDelayedPrev = (bool) $e->is_delayed_prev_kloter;

            $lastKloterPriority = 1;
            if ($kloter->is_last_kloter && ($isIncoming || $isDelayedPrev)) {
                $lastKloterPriority = 0;
            }

            $catRank = match ($e->quota_category) {
                'LUNAS_TUNDA' => 1,
                'LANSIA' => 2,
                'URUT_PORSI' => 3,
                'PENDAMPING_LANSIA' => 4,
                'PENGGABUNGAN_MAHRAM' => 5,
                'CADANGAN' => 9,
                default => 6,
            };

            return sprintf(
                '%d-%d-%06d-%s',
                $lastKloterPriority,
                $catRank,
                $e->pilgrim?->family_group_id ?? 999999,
                $e->pilgrim?->no_porsi ?? '9999999999'
            );
        })->values();

        $limit = $maxAdd !== null ? min($availableSeats, $maxAdd) : $availableSeats;
        $toAdd = $sorted->take($limit);
        $skippedCapacity = max(0, $sorted->count() - $toAdd->count());

        DB::transaction(function () use ($kloter, $toAdd) {
            foreach ($toAdd as $enr) {
                $enr->update([
                    'kloter_id' => $kloter->id,
                    'kloter' => $kloter->code,
                    'embarkation_code' => $kloter->embarkation_code ?: $enr->embarkation_code,
                ]);
            }
        });

        return [
            'added' => $toAdd->count(),
            'skipped_capacity' => $skippedCapacity,
            'max_seats' => $maxSeats,
            'current_count' => $currentCount + $toAdd->count(),
        ];
    }

    /**
     * Susun Otomatis Pramanifest (Kafilah, Rombongan, Regu, Karom/Karu, Prioritas Kelas Bisnis)
     * mengikuti seluruh prioritas SE-3/PL/2026 Ketentuan E.3, E.4, E.5, E.6, dan E.8.
     *
     * @return array{total_arranged: int, rombongan_used: int, kafilah_used: int, karom_assigned: int, karu_assigned: int, business_class_count: int}
     */
    public function autoArrangePramanifest(
        Kloter $kloter,
        int $startRombongan = 1,
        bool $spreadAcrossAllRombongan = false,
        bool $autoAssignLeaders = true,
        bool $autoFlagBusinessClass = true
    ): array {
        if ($kloter->isPramanifestFinal()) {
            throw new \RuntimeException('Pramanifest sudah berstatus FINAL Request Visa (SE-3/PL/2026 E.7.d) dan tidak dapat disusun ulang.');
        }

        $enrollments = $kloter->enrollments()
            ->with(['pilgrim.district', 'pilgrim.subdistrict', 'pilgrim.familyGroup', 'kbihu', 'healthRecord', 'operationalTags'])
            ->get();

        if ($enrollments->isEmpty()) {
            return [
                'total_arranged' => 0,
                'rombongan_used' => 0,
                'kafilah_used' => 0,
                'karom_assigned' => 0,
                'karu_assigned' => 0,
                'business_class_count' => 0,
            ];
        }

        $totalRombonganMax = (int) ($kloter->total_rombongan ?: self::structureForCapacity((int) $kloter->capacity)['rombongan']);
        $startRombongan = max(1, min($startRombongan, $totalRombonganMax));

        // 1. Bangun cluster atomik berdasarkan prioritas penggabungan SE-3/PL/2026 E.5:
        //    a. Pasangan suami istri
        //    b. Anak dengan orang tua kandung / pendamping lansia
        //    c. Saudara kandung / keluarga
        //    d. Kesamaan wilayah administratif (Kab/Kota -> Kecamatan -> Kelurahan)
        //    e. Kesamaan KBIHU
        $clusters = $this->buildPriorityClusters($kloter, $enrollments);

        // 2. Tentukan target kapasitas per rombongan (<= 45) & kafilah (<= 94)
        $availableRombonganCount = max(1, $totalRombonganMax - $startRombongan + 1);
        $totalCount = $enrollments->count();

        if ($spreadAcrossAllRombongan && $totalCount >= $availableRombonganCount) {
            $softRombTarget = min(self::MAX_PER_ROMBONGAN, (int) ceil($totalCount / $availableRombonganCount));
        } else {
            // Mode isi berurutan: isi hingga maks 45/rombongan (atau 44 jika tanpa karom terpisah, dengan tetap menjaga kafilah <= 94)
            $softRombTarget = self::MAX_PER_ROMBONGAN;
        }

        // 3. Tempatkan cluster ke Rombongan (tetap patuh: Rombongan <= 45 & Kafilah <= 94)
        /** @var array<int, array<int, PilgrimEnrollment>> $rombonganBuckets */
        $rombonganBuckets = [];
        /** @var array<int, int> $kafilahCounts */
        $kafilahCounts = [];

        $currentRomb = $startRombongan;

        foreach ($clusters as $cluster) {
            $clusterSize = count($cluster['members']);

            // Jika sebuah cluster terlalu besar (> 45), pecah per potongan <= 45
            $chunks = $clusterSize > self::MAX_PER_ROMBONGAN
                ? array_chunk($cluster['members'], self::MAX_PER_ROMBONGAN)
                : [$cluster['members']];

            foreach ($chunks as $members) {
                $chunkSize = count($members);
                $placed = false;

                // Coba taruh di rombongan mulai dari currentRomb hingga totalRombonganMax
                for ($r = $currentRomb; $r <= $totalRombonganMax; $r++) {
                    $kaf = self::kafilahForRombongan($r);
                    $existingRombCount = count($rombonganBuckets[$r] ?? []);
                    $existingKafCount = $kafilahCounts[$kaf] ?? 0;

                    $limitRomb = ($r < $totalRombonganMax) ? $softRombTarget : self::MAX_PER_ROMBONGAN;
                    if (($existingRombCount + $chunkSize) <= $limitRomb && ($existingKafCount + $chunkSize) <= self::MAX_PER_KAFILAH) {
                        foreach ($members as $m) {
                            $rombonganBuckets[$r][] = $m;
                        }
                        $kafilahCounts[$kaf] = $existingKafCount + $chunkSize;
                        $currentRomb = $r;
                        $placed = true;
                        break;
                    }
                }

                // Fallback: cari rombongan mana saja (dari startRombongan s.d. totalRombonganMax) yang masih punya ruang keras (<= 45 & <= 94)
                if (! $placed) {
                    for ($r = $startRombongan; $r <= $totalRombonganMax; $r++) {
                        $kaf = self::kafilahForRombongan($r);
                        $existingRombCount = count($rombonganBuckets[$r] ?? []);
                        $existingKafCount = $kafilahCounts[$kaf] ?? 0;

                        if (($existingRombCount + $chunkSize) <= self::MAX_PER_ROMBONGAN && ($existingKafCount + $chunkSize) <= self::MAX_PER_KAFILAH) {
                            foreach ($members as $m) {
                                $rombonganBuckets[$r][] = $m;
                            }
                            $kafilahCounts[$kaf] = $existingKafCount + $chunkSize;
                            $placed = true;
                            break;
                        }
                    }
                }

                // Jika masih belum muat sebagai 1 blok utuh, masukkan satu per satu ke rombongan yang paling longgar
                if (! $placed) {
                    foreach ($members as $m) {
                        $bestR = $startRombongan;
                        $minCount = PHP_INT_MAX;
                        for ($r = $startRombongan; $r <= $totalRombonganMax; $r++) {
                            $cnt = count($rombonganBuckets[$r] ?? []);
                            if ($cnt < $minCount) {
                                $minCount = $cnt;
                                $bestR = $r;
                            }
                        }
                        $kaf = self::kafilahForRombongan($bestR);
                        $rombonganBuckets[$bestR][] = $m;
                        $kafilahCounts[$kaf] = ($kafilahCounts[$kaf] ?? 0) + 1;
                    }
                }
            }
        }

        ksort($rombonganBuckets);

        // 4. Susun Karom (1/rombongan), Regu (maks 11/regu, maks 4 regu/rombongan), Karu (1/regu), & Seat Order
        $karomCount = 0;
        $karuCount = 0;
        $seatOrder = 1;
        $updates = [];

        foreach ($rombonganBuckets as $rombNo => $rombMembers) {
            $kafilahNo = self::kafilahForRombongan((int) $rombNo);
            $karomId = null;

            if ($autoAssignLeaders) {
                $karomCandidate = $this->pickBestLeader($rombMembers);
                $karomId = $karomCandidate?->id;
            } else {
                // Pertahankan Karom yang sudah ditetapkan manual sebelumnya jika ada
                foreach ($rombMembers as $m) {
                    if ($m->kloter_role === 'KAROM') {
                        $karomId = $m->id;
                        break;
                    }
                }
            }

            $remainingForRegu = [];
            foreach ($rombMembers as $m) {
                if ($karomId !== null && $m->id === $karomId) {
                    $karomCount++;
                    $updates[$m->id] = [
                        'kafilah' => $kafilahNo,
                        'rombongan' => (string) $rombNo,
                        'regu' => null, // Karom membawahi 4 regu (1 Karom + 4 x 11 = 45 orang sesuai SE-3/PL/2026 E.3.b-c)
                        'kloter_role' => 'KAROM',
                        'seat_order' => $seatOrder++,
                    ];
                } else {
                    $remainingForRegu[] = $m;
                }
            }

            // Bagi sisa jemaah ke dalam Regu (masing-masing maks 11 orang termasuk 1 Karu)
            $reguBuckets = [];
            $reguIndex = 1;
            $reguCount = count($remainingForRegu);
            $numRegus = max(1, min(self::MAX_REGU_PER_ROMBONGAN, (int) ceil($reguCount / self::MAX_PER_REGU)));
            $targetPerRegu = min(self::MAX_PER_REGU, (int) ceil($reguCount / $numRegus));

            foreach ($remainingForRegu as $m) {
                if (count($reguBuckets[$reguIndex] ?? []) >= $targetPerRegu && $reguIndex < $numRegus) {
                    $reguIndex++;
                }
                if (count($reguBuckets[$reguIndex] ?? []) >= self::MAX_PER_REGU) {
                    $reguIndex++;
                }
                $reguBuckets[$reguIndex][] = $m;
            }

            foreach ($reguBuckets as $reguNo => $reguMembers) {
                $karuId = null;
                if ($autoAssignLeaders) {
                    $karuCandidate = $this->pickBestLeader($reguMembers);
                    $karuId = $karuCandidate?->id;
                } else {
                    foreach ($reguMembers as $m) {
                        if ($m->kloter_role === 'KARU') {
                            $karuId = $m->id;
                            break;
                        }
                    }
                }

                // Tempatkan Karu di urutan pertama regu
                usort($reguMembers, fn (PilgrimEnrollment $a, PilgrimEnrollment $b) => ($a->id === $karuId ? 0 : 1) <=> ($b->id === $karuId ? 0 : 1));

                foreach ($reguMembers as $m) {
                    $isKaru = $karuId !== null && $m->id === $karuId;
                    if ($isKaru) {
                        $karuCount++;
                    }
                    $updates[$m->id] = [
                        'kafilah' => $kafilahNo,
                        'rombongan' => (string) $rombNo,
                        'regu' => (string) $reguNo,
                        'kloter_role' => $isKaru ? 'KARU' : 'JEMAAH',
                        'seat_order' => $seatOrder++,
                    ];
                }
            }
        }

        // 5. Simpan seluruh penempatan & opsional tandai Prioritas Kursi Kelas Bisnis (E.6)
        $businessClassCount = 0;

        DB::transaction(function () use ($kloter, $updates, $autoFlagBusinessClass, &$businessClassCount) {
            foreach ($updates as $enrollmentId => $data) {
                PilgrimEnrollment::where('id', $enrollmentId)->update($data);
            }

            if ($autoFlagBusinessClass) {
                $businessClassCount = $this->autoDetectBusinessClassPriorities($kloter);
            }
        });

        $kafilahsUsed = collect($rombonganBuckets)->keys()->map(fn ($r) => self::kafilahForRombongan((int) $r))->unique()->count();

        return [
            'total_arranged' => count($updates),
            'rombongan_used' => count($rombonganBuckets),
            'kafilah_used' => $kafilahsUsed,
            'karom_assigned' => $karomCount,
            'karu_assigned' => $karuCount,
            'business_class_count' => $businessClassCount,
        ];
    }

    /**
     * Deteksi otomatis Prioritas Kursi Kelas Bisnis sesuai SE-3/PL/2026 Ketentuan E.6:
     * a. Jemaah Haji Lansia
     * b. Jemaah dengan Disabilitas
     * c. Jemaah Haji dengan Resiko Tinggi (Resti)
     * d. Satu orang pendamping dari masing-masing kategori di atas.
     */
    public function autoDetectBusinessClassPriorities(Kloter $kloter): int
    {
        $enrollments = $kloter->enrollments()
            ->with(['pilgrim', 'healthRecord', 'operationalTags'])
            ->get();

        if ($enrollments->isEmpty()) {
            return 0;
        }

        $byPilgrimId = $enrollments->keyBy('pilgrim_id');
        $byNoPorsi = $enrollments->keyBy(fn (PilgrimEnrollment $e) => (string) ($e->pilgrim?->no_porsi ?? ''));

        // Ambil relasi MahramMerger untuk menemukan pendamping resmi
        $mergers = MahramMerger::where('hajj_season_id', $kloter->hajj_season_id)
            ->where('status', '!=', 'DITOLAK')
            ->get();

        $partnerMap = []; // enrollment_id => [companion_enrollment_id, ...]
        foreach ($mergers as $m) {
            $e1 = $byNoPorsi->get((string) $m->primary_no_porsi);
            $e2 = $byNoPorsi->get((string) $m->merged_no_porsi);
            if ($e1 && $e2) {
                $partnerMap[$e1->id][] = $e2->id;
                $partnerMap[$e2->id][] = $e1->id;
            }
        }

        $familyMap = [];
        foreach ($enrollments as $e) {
            $fg = $e->pilgrim?->family_group_id;
            if ($fg) {
                $familyMap[$fg][] = $e->id;
            }
        }

        $primaryPriorities = []; // enrollment_id => 'DISABILITAS' | 'RESTI' | 'LANSIA'
        foreach ($enrollments as $e) {
            $tagsText = strtoupper($e->operationalTags->pluck('name')->implode(' '));
            $medNotes = strtoupper((string) ($e->healthRecord?->medical_notes ?? ''));

            $isDisability = (bool) $e->is_disability
                || str_contains($tagsText, 'DISABIL')
                || str_contains($tagsText, 'KURSI RODA')
                || str_contains($tagsText, 'DIFABEL')
                || str_contains($medNotes, 'DISABIL')
                || str_contains($medNotes, 'KURSI RODA');

            $isResti = (bool) $e->is_resti
                || str_contains($tagsText, 'RESTI')
                || str_contains($tagsText, 'RISIKO TINGGI')
                || str_contains($medNotes, 'RESTI')
                || str_contains($medNotes, 'RISIKO TINGGI');

            $age = $e->pilgrim?->age;
            $isLansia = $e->quota_category === 'LANSIA' || ($age !== null && $age >= 65);

            // Urutan prioritas sesuai E.6: Lansia / Disabilitas / Resti
            if ($isDisability) {
                $primaryPriorities[$e->id] = 'DISABILITAS';
            } elseif ($isLansia) {
                $primaryPriorities[$e->id] = 'LANSIA';
            } elseif ($isResti) {
                $primaryPriorities[$e->id] = 'RESTI';
            }
        }

        // Tentukan maksimal 1 pendamping per jemaah prioritas (E.6.d)
        $companions = []; // companion_enrollment_id => primary_enrollment_id
        foreach ($primaryPriorities as $primaryId => $cat) {
            $primaryEnr = $enrollments->firstWhere('id', $primaryId);
            if (! $primaryEnr) {
                continue;
            }

            $candidateIds = $partnerMap[$primaryId] ?? [];
            $fg = $primaryEnr->pilgrim?->family_group_id;
            if ($fg && isset($familyMap[$fg])) {
                foreach ($familyMap[$fg] as $fid) {
                    if ($fid !== $primaryId && ! in_array($fid, $candidateIds, true)) {
                        $candidateIds[] = $fid;
                    }
                }
            }

            foreach ($candidateIds as $candId) {
                if (! isset($primaryPriorities[$candId]) && ! isset($companions[$candId])) {
                    $companions[$candId] = $primaryId;
                    break; // Maksimal 1 orang pendamping (E.6.d)
                }
            }
        }

        $flaggedCount = 0;
        foreach ($enrollments as $e) {
            if (isset($primaryPriorities[$e->id])) {
                $e->update([
                    'business_class_priority' => $primaryPriorities[$e->id],
                    'business_class_companion_for_id' => null,
                ]);
                $flaggedCount++;
            } elseif (isset($companions[$e->id])) {
                $e->update([
                    'business_class_priority' => 'PENDAMPING',
                    'business_class_companion_for_id' => $companions[$e->id],
                ]);
                $flaggedCount++;
            } else {
                if ($e->business_class_priority !== null || $e->business_class_companion_for_id !== null) {
                    $e->update([
                        'business_class_priority' => null,
                        'business_class_companion_for_id' => null,
                    ]);
                }
            }
        }

        return $flaggedCount;
    }

    /**
     * Finalisasi Pramanifest untuk Request Visa (SE-3/PL/2026 Ketentuan E.7.a, E.7.b, E.7.d):
     * Pramanifest yang telah diunggah ke SISKOHAT & diproses request visa bersifat FINAL dan terkunci.
     */
    public function finalizeForVisaRequest(Kloter $kloter, ?int $userId = null, ?string $spmaNumber = null): array
    {
        $report = $this->buildComplianceReport($kloter);

        if ($report['filled_pilgrims'] === 0) {
            throw new \RuntimeException('Tidak dapat memfinalisasi Pramanifest karena belum ada jemaah di kloter ini.');
        }

        if (! empty($report['hard_violations'])) {
            throw new \RuntimeException('Pramanifest belum memenuhi ketentuan SE-3/PL/2026: ' . implode(' | ', $report['hard_violations']));
        }

        $updates = [
            'pramanifest_status' => 'REQUEST_VISA_FINAL',
            'pramanifest_finalized_at' => now(),
            'pramanifest_finalized_by' => $userId,
        ];

        if ($spmaNumber !== null && trim($spmaNumber) !== '') {
            $updates['spma_number'] = trim($spmaNumber);
            $updates['spma_issued_at'] = $kloter->spma_issued_at ?? now()->toDateString();
        }

        $kloter->update($updates);

        return $report;
    }

    /**
     * Mekanisme Batal-Ganti sesuai SE-3/PL/2026 Ketentuan E.7.e:
     * Perubahan data setelah pramanifest final hanya karena jemaah SAKIT atau MENINGGAL_DUNIA.
     */
    public function processBatalGanti(
        Kloter $kloter,
        int $replacedEnrollmentId,
        int $replacementEnrollmentId,
        string $reason,
        ?string $reasonNotes = null,
        ?int $userId = null
    ): KloterReplacement {
        if (! in_array($reason, ['SAKIT', 'MENINGGAL_DUNIA'], true)) {
            throw new \InvalidArgumentException('Alasan Batal-Ganti sesuai SE-3/PL/2026 E.7.e hanya SAKIT atau MENINGGAL_DUNIA.');
        }

        return DB::transaction(function () use ($kloter, $replacedEnrollmentId, $replacementEnrollmentId, $reason, $reasonNotes, $userId) {
            $old = PilgrimEnrollment::where('kloter_id', $kloter->id)->findOrFail($replacedEnrollmentId);
            $new = PilgrimEnrollment::where('hajj_season_id', $kloter->hajj_season_id)
                ->whereNull('kloter_id')
                ->findOrFail($replacementEnrollmentId);

            $kafilah = $old->kafilah;
            $rombongan = $old->rombongan;
            $regu = $old->regu;
            $seatOrder = $old->seat_order;
            $oldRole = $old->kloter_role;

            // 1. Lepas jemaah lama dari kloter & perbarui status keberangkatan (TUNDA jika sakit, WAFAT jika meninggal)
            $oldNotePrefix = $reason === 'MENINGGAL_DUNIA'
                ? 'Batal-Ganti Pramanifest (Meninggal Dunia)'
                : 'Batal-Ganti Pramanifest (Sakit)';

            $old->update([
                'kloter_id' => null,
                'kloter' => null,
                'kafilah' => null,
                'rombongan' => null,
                'regu' => null,
                'kloter_role' => 'JEMAAH',
                'seat_order' => null,
                'business_class_priority' => null,
                'business_class_companion_for_id' => null,
                'departure_status' => $reason === 'MENINGGAL_DUNIA' ? 'WAFAT' : 'TUNDA',
                'delay_reason_note' => trim(($old->delay_reason_note ? $old->delay_reason_note . ' | ' : '') . $oldNotePrefix . ($reasonNotes ? ": {$reasonNotes}" : '')),
                'last_monitored_at' => now(),
            ]);

            // 2. Tempatkan jemaah pengganti tepat pada posisi Kafilah, Rombongan, Regu, & Seat Order yang ditinggalkan
            $new->update([
                'kloter_id' => $kloter->id,
                'kloter' => $kloter->code,
                'embarkation_code' => $kloter->embarkation_code ?: $new->embarkation_code,
                'kafilah' => $kafilah,
                'rombongan' => $rombongan,
                'regu' => $regu,
                'kloter_role' => $oldRole === 'KAROM' || $oldRole === 'KARU' ? 'JEMAAH' : 'JEMAAH',
                'seat_order' => $seatOrder,
                'departure_status' => 'BERANGKAT',
                'last_monitored_at' => now(),
            ]);

            // 3. Catat log audit Batal-Ganti
            return KloterReplacement::create([
                'kloter_id' => $kloter->id,
                'hajj_season_id' => $kloter->hajj_season_id,
                'replaced_enrollment_id' => $old->id,
                'replacement_enrollment_id' => $new->id,
                'reason' => $reason,
                'reason_notes' => $reasonNotes,
                'kafilah' => $kafilah,
                'rombongan' => $rombongan,
                'regu' => $regu,
                'seat_order' => $seatOrder,
                'processed_by' => $userId,
                'replaced_at' => now(),
            ]);
        });
    }

    /**
     * Laporan Audit Kepatuhan SE-3/PL/2026 secara real-time untuk 1 Kloter.
     *
     * @return array<string, mixed>
     */
    public function buildComplianceReport(Kloter $kloter): array
    {
        $enrollments = $kloter->enrollments()
            ->with(['pilgrim', 'kbihu', 'healthRecord', 'payment', 'document'])
            ->orderByRaw('COALESCE(kafilah, 99), CAST(COALESCE(rombongan, 999) AS UNSIGNED), CASE WHEN kloter_role = "KAROM" THEN 0 ELSE 1 END, CAST(COALESCE(regu, 999) AS UNSIGNED), CASE WHEN kloter_role = "KARU" THEN 0 ELSE 1 END, COALESCE(seat_order, 9999)')
            ->get();

        $capacity = (int) $kloter->capacity;
        $officerSeats = (int) ($kloter->officer_seat_count ?? 4);
        $tphdSeats = (int) ($kloter->tphd_seat_count ?? 2);
        $maxPilgrimSeats = $kloter->maxPilgrimSeats();
        $filledPilgrims = $enrollments->count();
        $totalOccupiedSeats = $filledPilgrims + $officerSeats + $tphdSeats;
        $loadFactor = $capacity > 0 ? round(($totalOccupiedSeats / $capacity) * 100, 1) : 0.0;
        $pilgrimFillPct = $maxPilgrimSeats > 0 ? round(($filledPilgrims / $maxPilgrimSeats) * 100, 1) : 0.0;

        $leaderMap = $this->getKafilahLeaderMap($kloter);
        $totalRombongan = (int) ($kloter->total_rombongan ?: self::structureForCapacity($capacity)['rombongan']);

        $hardViolations = [];
        $warnings = [];

        if ($filledPilgrims > $maxPilgrimSeats) {
            $hardViolations[] = "Jumlah jemaah ({$filledPilgrims}) melebihi batas maksimal Pramanifest ({$maxPilgrimSeats} seat = {$capacity} - {$officerSeats} petugas - {$tphdSeats} TPHD) [E.7.f].";
        }

        $unassignedPosition = $enrollments->filter(fn ($e) => blank($e->rombongan))->count();
        if ($unassignedPosition > 0) {
            $warnings[] = "{$unassignedPosition} jemaah belum ditempatkan ke Rombongan/Kafilah. Jalankan 'Susun Otomatis Pramanifest'.";
        }

        // Susun ringkasan per Kafilah & Rombongan
        $kafilahSummary = [];
        foreach ($leaderMap as $kafNo => $meta) {
            $rombRange = $meta['rombongan_range'];
            $kafMembers = $enrollments->filter(function (PilgrimEnrollment $e) use ($kafNo, $rombRange) {
                $r = is_numeric($e->rombongan) ? (int) $e->rombongan : null;
                $k = $e->kafilah ?: self::kafilahForRombongan($r);

                return $k === $kafNo || ($r !== null && in_array($r, $rombRange, true));
            });

            $kafCount = $kafMembers->count();
            if ($kafCount > self::MAX_PER_KAFILAH) {
                $hardViolations[] = "Kafilah {$kafNo} berisi {$kafCount} jemaah (melebihi batas maksimal 94 jemaah) [E.3.a].";
            }

            $rombDetails = [];
            foreach ($rombRange as $rNo) {
                if ($rNo > $totalRombongan) {
                    continue;
                }
                $rMembers = $enrollments->filter(fn ($e) => is_numeric($e->rombongan) && (int) $e->rombongan === $rNo);
                $rCount = $rMembers->count();
                $karoms = $rMembers->where('kloter_role', 'KAROM');

                if ($rCount > self::MAX_PER_ROMBONGAN) {
                    $hardViolations[] = "Rombongan {$rNo} berisi {$rCount} jemaah (melebihi batas maksimal 45 jemaah) [E.3.b].";
                }
                if ($karoms->count() > 1) {
                    $hardViolations[] = "Rombongan {$rNo} memiliki {$karoms->count()} Ketua Rombongan (maksimal 1 Karom) [E.3.b].";
                } elseif ($rCount > 0 && $karoms->isEmpty()) {
                    $warnings[] = "Rombongan {$rNo} ({$rCount} jemaah) belum memiliki Ketua Rombongan (Karom).";
                }

                // Evaluasi per Regu dalam Rombongan ini
                $reguGroups = $rMembers->filter(fn ($e) => filled($e->regu))->groupBy('regu');
                $reguDetails = [];
                foreach ($reguGroups as $reguNo => $reguMembers) {
                    $gCount = $reguMembers->count();
                    $karus = $reguMembers->where('kloter_role', 'KARU');

                    if ($gCount > self::MAX_PER_REGU) {
                        $hardViolations[] = "Rombongan {$rNo} Regu {$reguNo} berisi {$gCount} jemaah (melebihi batas maksimal 11 jemaah) [E.3.c].";
                    }
                    if ($karus->count() > 1) {
                        $hardViolations[] = "Rombongan {$rNo} Regu {$reguNo} memiliki {$karus->count()} Ketua Regu (maksimal 1 Karu) [E.3.c].";
                    } elseif ($gCount > 0 && $karus->isEmpty()) {
                        $warnings[] = "Rombongan {$rNo} Regu {$reguNo} belum memiliki Ketua Regu (Karu).";
                    }

                    $reguDetails[(string) $reguNo] = [
                        'regu' => (string) $reguNo,
                        'count' => $gCount,
                        'karu_name' => $karus->first()?->pilgrim?->full_name,
                        'is_valid' => $gCount <= self::MAX_PER_REGU && $karus->count() <= 1,
                    ];
                }
                ksort($reguDetails, SORT_NATURAL);

                $rombDetails[$rNo] = [
                    'rombongan' => $rNo,
                    'count' => $rCount,
                    'karom_name' => $karoms->first()?->pilgrim?->full_name,
                    'regu_count' => count($reguDetails),
                    'regus' => $reguDetails,
                    'is_valid' => $rCount <= self::MAX_PER_ROMBONGAN && $karoms->count() <= 1,
                ];
            }

            $kafilahSummary[$kafNo] = [
                'kafilah' => $kafNo,
                'label' => $meta['label'],
                'role_title' => $meta['role_title'],
                'officer_name' => $meta['officer_name'],
                'rombongan_range' => $rombRange,
                'count' => $kafCount,
                'is_valid' => $kafCount <= self::MAX_PER_KAFILAH,
                'rombongans' => $rombDetails,
            ];
        }

        // Cek keluarga (FamilyGroup) yang terpisah rombongan di dalam kloter
        $splitFamilies = 0;
        $byFamily = $enrollments->filter(fn ($e) => filled($e->pilgrim?->family_group_id))->groupBy(fn ($e) => $e->pilgrim->family_group_id);
        foreach ($byFamily as $fgId => $members) {
            $distinctRombs = $members->pluck('rombongan')->filter()->unique();
            if ($distinctRombs->count() > 1) {
                $splitFamilies++;
            }
        }
        if ($splitFamilies > 0) {
            $warnings[] = "{$splitFamilies} kelompok keluarga/mahram masih berada di rombongan berbeda [E.5].";
        }

        // Statistik Prioritas Kelas Bisnis (E.6)
        $bizCounts = [
            'LANSIA' => $enrollments->where('business_class_priority', 'LANSIA')->count(),
            'DISABILITAS' => $enrollments->where('business_class_priority', 'DISABILITAS')->count(),
            'RESTI' => $enrollments->where('business_class_priority', 'RESTI')->count(),
            'PENDAMPING' => $enrollments->where('business_class_priority', 'PENDAMPING')->count(),
        ];
        $bizCounts['total'] = array_sum($bizCounts);

        // Statistik Distribusi Kartu Nusuk Masar (E.7.c)
        $nusukCounts = [
            'BELUM' => $enrollments->filter(fn ($e) => ($e->nusuk_card_status ?? 'BELUM') === 'BELUM')->count(),
            'TERBIT' => $enrollments->where('nusuk_card_status', 'TERBIT')->count(),
            'DIDISTRIBUSIKAN_OSS' => $enrollments->where('nusuk_card_status', 'DIDISTRIBUSIKAN_OSS')->count(),
        ];

        $unpaidInKloter = $enrollments->filter(fn ($e) => $e->payment?->payment_status !== 'LUNAS')->count();
        if ($unpaidInKloter > 0) {
            $warnings[] = "{$unpaidInKloter} jemaah di kloter ini belum berstatus LUNAS BPIH.";
        }

        $unverifiedVisa = $enrollments->filter(fn ($e) => $e->document?->verification_status !== 'TERIMA')->count();
        if ($unverifiedVisa > 0) {
            $warnings[] = "{$unverifiedVisa} jemaah belum berstatus TERIMA verifikasi paspor/dokumen.";
        }

        return [
            'capacity' => $capacity,
            'officer_seats' => $officerSeats,
            'tphd_seats' => $tphdSeats,
            'max_pilgrim_seats' => $maxPilgrimSeats,
            'filled_pilgrims' => $filledPilgrims,
            'remaining_pilgrim_seats' => max(0, $maxPilgrimSeats - $filledPilgrims),
            'total_occupied_seats' => $totalOccupiedSeats,
            'load_factor' => $loadFactor,
            'pilgrim_fill_pct' => $pilgrimFillPct,
            'is_compliant' => empty($hardViolations),
            'hard_violations' => $hardViolations,
            'warnings' => $warnings,
            'kafilah_summary' => $kafilahSummary,
            'business_class' => $bizCounts,
            'nusuk_counts' => $nusukCounts,
            'replacements_count' => $kloter->replacements()->count(),
        ];
    }

    /**
     * Membangun cluster jemaah terurut sesuai prioritas penggabungan SE-3/PL/2026 Ketentuan E.5:
     * a. Suami-Istri -> b. Anak-Orang Tua Kandung -> c. Saudara Kandung -> d. Wilayah (Kab/Kota, Kec, Kel) -> e. KBIHU.
     *
     * @param  Collection<int, PilgrimEnrollment>  $enrollments
     * @return array<int, array{priority: int, sort_key: string, members: array<int, PilgrimEnrollment>}>
     */
    protected function buildPriorityClusters(Kloter $kloter, Collection $enrollments): array
    {
        $byId = $enrollments->keyBy('id');
        $byNoPorsi = $enrollments->keyBy(fn (PilgrimEnrollment $e) => (string) ($e->pilgrim?->no_porsi ?? ''));

        // Union-Find sederhana untuk menggabungkan pasangan MahramMerger & FamilyGroup menjadi 1 cluster atomik
        $parent = [];
        $clusterPriority = []; // root_id => 1 (suami-istri), 2 (ortu-anak), 3 (saudara/keluarga), 4 (individu)

        foreach ($enrollments as $e) {
            $parent[$e->id] = $e->id;
            $clusterPriority[$e->id] = 4;
        }

        $find = function (int $x) use (&$parent, &$find): int {
            if ($parent[$x] !== $x) {
                $parent[$x] = $find($parent[$x]);
            }

            return $parent[$x];
        };

        $union = function (int $a, int $b, int $prio) use (&$parent, &$clusterPriority, $find): void {
            $ra = $find($a);
            $rb = $find($b);
            if ($ra !== $rb) {
                $parent[$rb] = $ra;
                $clusterPriority[$ra] = min($clusterPriority[$ra], $clusterPriority[$rb], $prio);
            } else {
                $clusterPriority[$ra] = min($clusterPriority[$ra], $prio);
            }
        };

        // 1. Gabungkan pasangan dari MahramMerger (E.5.a & E.5.b)
        $mergers = MahramMerger::where('hajj_season_id', $kloter->hajj_season_id)
            ->where('status', '!=', 'DITOLAK')
            ->get();

        foreach ($mergers as $m) {
            $e1 = $byNoPorsi->get((string) $m->primary_no_porsi);
            $e2 = $byNoPorsi->get((string) $m->merged_no_porsi);
            if ($e1 && $e2) {
                $prio = match ($m->merger_type) {
                    'MAHRAM_SUAMI_ISTRI' => 1,
                    'MAHRAM_ORTU_ANAK', 'LANSIA_ANAK_KANDUNG' => 2,
                    default => 3,
                };
                $union($e1->id, $e2->id, $prio);
            }
        }

        // 2. Gabungkan anggota FamilyGroup (E.5.a, E.5.b, E.5.c)
        $byFamily = $enrollments->filter(fn ($e) => filled($e->pilgrim?->family_group_id))->groupBy(fn ($e) => $e->pilgrim->family_group_id);
        foreach ($byFamily as $members) {
            if ($members->count() < 2) {
                continue;
            }
            $roles = $members->pluck('pilgrim.family_role')->map(fn ($r) => strtoupper((string) $r))->all();
            $prio = 3; // E.5.c saudara / keluarga
            if (in_array('PASANGAN', $roles, true)) {
                $prio = 1; // E.5.a suami istri
            } elseif (in_array('ANAK', $roles, true) || in_array('PENDAMPING', $roles, true)) {
                $prio = 2; // E.5.b anak & orang tua kandung
            }

            $firstId = $members->first()->id;
            foreach ($members->slice(1) as $other) {
                $union($firstId, $other->id, $prio);
            }
        }

        // Kumpulkan anggota setiap cluster
        $grouped = [];
        foreach ($enrollments as $e) {
            $root = $find($e->id);
            $grouped[$root][] = $e;
        }

        $clusters = [];
        foreach ($grouped as $rootId => $members) {
            // Urutkan anggota di dalam cluster: Kepala Keluarga / Lansia / Porsi terkecil dahulu
            usort($members, function (PilgrimEnrollment $a, PilgrimEnrollment $b): int {
                $roleA = match ($a->pilgrim?->family_role) {
                    'KEPALA_KELUARGA' => 1,
                    'PASANGAN' => 2,
                    'PENDAMPING' => 3,
                    'ANAK' => 4,
                    default => 5,
                };
                $roleB = match ($b->pilgrim?->family_role) {
                    'KEPALA_KELUARGA' => 1,
                    'PASANGAN' => 2,
                    'PENDAMPING' => 3,
                    'ANAK' => 4,
                    default => 5,
                };

                return [$roleA, (string) $a->pilgrim?->no_porsi] <=> [$roleB, (string) $b->pilgrim?->no_porsi];
            });

            $lead = $members[0];
            $isAllCadangan = collect($members)->every(fn (PilgrimEnrollment $m) => $m->isCadangan());
            $prio = $clusterPriority[$rootId] ?? 4;

            // Kunci pengurutan sesuai E.5:
            // Non-cadangan dahulu -> Kesamaan KBIHU / Wilayah (E.5.d: Kab/Kota -> Kec -> Kel, E.5.e: KBIHU)
            // -> Prioritas pasangan/keluarga (E.5.a, b, c) tetap menyatu dalam 1 cluster atomik!
            $cityKey = strtoupper((string) ($lead->pilgrim?->city_name ?? 'KOTA PASURUAN'));
            $distKey = sprintf('%06d', (int) ($lead->pilgrim?->district_id ?? 999999));
            $subdistKey = sprintf('%06d', (int) ($lead->pilgrim?->subdistrict_id ?? 999999));
            $kbihuKey = sprintf('%06d', (int) ($lead->kbihu_id ?? 999999));

            $clusters[] = [
                'priority' => $prio,
                'sort_key' => sprintf(
                    '%d-%s-%s-%s-%s-%d-%s',
                    $isAllCadangan ? 1 : 0,
                    $kbihuKey,
                    $cityKey,
                    $distKey,
                    $subdistKey,
                    $prio,
                    (string) ($lead->pilgrim?->no_porsi ?? '9999999999')
                ),
                'members' => $members,
            ];
        }

        usort($clusters, fn ($a, $b) => strcmp($a['sort_key'], $b['sort_key']));

        return $clusters;
    }

    /**
     * Pilih kandidat Ketua Rombongan (Karom) atau Ketua Regu (Karu) yang sehat,
     * bukan lansia/resti/disabilitas, dan diutamakan non-cadangan usia produktif (25-58 thn).
     *
     * @param  array<int, PilgrimEnrollment>  $members
     */
    protected function pickBestLeader(array $members): ?PilgrimEnrollment
    {
        if (empty($members)) {
            return null;
        }

        $scored = [];
        foreach ($members as $m) {
            $score = 100;
            $age = $m->pilgrim?->age;

            if ($m->isCadangan()) {
                $score -= 40;
            }
            if ($m->is_disability) {
                $score -= 60;
            }
            if ($m->is_resti || $m->healthRecord?->needs_companion || $m->healthRecord?->istithaah_status === 'MEMENUHI_DENGAN_PENDAMPINGAN') {
                $score -= 50;
            }
            if ($m->quota_category === 'LANSIA' || ($age !== null && $age >= 65)) {
                $score -= 50;
            } elseif ($age !== null && $age >= 25 && $age <= 58) {
                $score += 20;
            }
            if ($m->pilgrim?->gender === 'L') {
                $score += 5;
            }
            if ($m->payment?->payment_status === 'LUNAS') {
                $score += 10;
            }

            $scored[] = ['score' => $score, 'enrollment' => $m];
        }

        usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);

        return $scored[0]['enrollment'];
    }
}
