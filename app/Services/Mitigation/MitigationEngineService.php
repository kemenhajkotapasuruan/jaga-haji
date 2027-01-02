<?php

namespace App\Services\Mitigation;

use App\Models\MahramMerger;
use App\Models\MitigationCase;
use App\Models\MitigationRule;
use App\Models\PilgrimEnrollment;
use App\Models\PilgrimMutation;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class MitigationEngineService
{
    private ?Collection $rulesCache = null;

    protected function getRules(): Collection
    {
        if ($this->rulesCache === null) {
            $this->rulesCache = MitigationRule::all()->keyBy('rule_code');
        }

        return $this->rulesCache;
    }

    public function clearRulesCache(): void
    {
        $this->rulesCache = null;
    }

    protected function isRuleActive(string $ruleCode): bool
    {
        $rule = $this->getRules()->get($ruleCode);

        return $rule ? (bool) $rule->is_active : true;
    }

    protected function ruleMeta(string $ruleCode, string $defaultCategory, string $defaultSeverity, string $defaultTitle, string $description): array
    {
        $rule = $this->getRules()->get($ruleCode);

        return [
            'category' => $rule?->category ?? $defaultCategory,
            'severity' => $rule?->severity ?? $defaultSeverity,
            'title' => $rule?->name ?? $defaultTitle,
            'description' => $description,
        ];
    }

    protected function ruleThreshold(string $ruleCode, int $default): int
    {
        $rule = $this->getRules()->get($ruleCode);

        return ($rule && $rule->threshold_value !== null) ? (int) $rule->threshold_value : $default;
    }

    /**
     * Evaluasi 11 aturan mitigasi dinamis (termasuk MIT-KEL-01 risiko pasangan/keluarga)
     * untuk 1 kepesertaan jamaah.
     */
    public function evaluateEnrollment(PilgrimEnrollment $enrollment): int
    {
        $enrollment->refresh();
        $enrollment->load(['pilgrim', 'healthRecord', 'payment', 'document', 'hajjSeason']);

        $pilgrim = $enrollment->pilgrim;
        $health = $enrollment->healthRecord;
        $payment = $enrollment->payment;
        $doc = $enrollment->document;
        $season = $enrollment->hajjSeason;
        $isDeparting = $enrollment->departure_status === 'BERANGKAT';
        $isMutatedOutDone = $enrollment->mutation_status === 'MUTASI_KELUAR_SELESAI'
            || ($enrollment->departure_status === 'MUTASI_KELUAR' && $enrollment->mutation_status !== 'MUTASI_KELUAR_PROSES');

        $triggered = [];

        // Jika jamaah sudah resmi selesai MUTASI KELUAR -> seluruh tiket operasional lokal ditutup (dialihkan ke daerah tujuan)
        if ($isMutatedOutDone) {
            MitigationCase::where('enrollment_id', $enrollment->id)
                ->whereIn('status', ['OPEN', 'IN_PROGRESS', 'WAITING_JAMAAH'])
                ->update([
                    'status' => 'RESOLVED',
                    'resolved_at' => now(),
                ]);

            return 0;
        }

        $today = Carbon::today();
        $isPaid = $payment?->payment_status === 'LUNAS';
        $hasDocInput = $doc && ($doc->passport_status === 'SUDAH' || in_array($doc->verification_status, ['TERIMA', 'PROSES', 'DIPERBAIKI'], true));
        $isDocComplete = $doc && $doc->verification_status === 'TERIMA' && $doc->biovisa_status === 'SUDAH';

        // MIT-KES-01: Berangkat tapi Tidak Memenuhi Istithaah
        if ($this->isRuleActive('MIT-KES-01') && $isDeparting && $health?->istithaah_status === 'TIDAK_MEMENUHI') {
            $triggered['MIT-KES-01'] = $this->ruleMeta(
                'MIT-KES-01', 'KESEHATAN', 'CRITICAL',
                'Tidak Memenuhi Syarat Istithaah Kesehatan',
                'Jamaah berstatus Berangkat namun hasil Siskohatkes Tidak Memenuhi Syarat Istithaah. Perlu koordinasi Dinkes, keluarga, evaluasi ulang, tunda, atau pelimpahan porsi.'
            );
        }

        // MIT-KES-02: Berangkat tapi Belum Periksa Istithaah
        if ($this->isRuleActive('MIT-KES-02') && $isDeparting && (! $health || $health->istithaah_status === 'BELUM_PERIKSA')) {
            $triggered['MIT-KES-02'] = $this->ruleMeta(
                'MIT-KES-02', 'KESEHATAN', 'HIGH',
                'Belum Melakukan Pemeriksaan Istithaah',
                'Jamaah terkonfirmasi Berangkat namun belum memiliki hasil pemeriksaan Istithaah kesehatan.'
            );
        }

        // MIT-KES-03: Memenuhi Istithaah Dengan Pendampingan
        if ($this->isRuleActive('MIT-KES-03') && $isDeparting && $health?->istithaah_status === 'MEMENUHI_DENGAN_PENDAMPINGAN') {
            $triggered['MIT-KES-03'] = $this->ruleMeta(
                'MIT-KES-03', 'KESEHATAN', 'MEDIUM',
                'Memerlukan Pendampingan Kesehatan',
                'Jamaah memenuhi syarat Istithaah dengan pendampingan. Pastikan pendamping/mahram dalam 1 kloter dan kebutuhan medis tercatat.'
            );
        }

        // MIT-DOK-01: Verifikasi Paspor/BioVisa Tolak atau Diperbaiki
        if ($this->isRuleActive('MIT-DOK-01') && $doc && in_array($doc->verification_status, ['TOLAK', 'DIPERBAIKI'], true)) {
            $note = $doc->verification_note ?: 'Periksa catatan verifikator pada dokumen paspor/BioVisa.';
            $triggered['MIT-DOK-01'] = $this->ruleMeta(
                'MIT-DOK-01', 'DOKUMEN_VISA', 'CRITICAL',
                "Dokumen Paspor/BioVisa {$doc->verification_status}",
                "Catatan Verifikator ({$doc->verified_by_name}): {$note}"
            );
        }

        // MIT-DOK-02: Berangkat & Lunas tapi Paspor atau BioVisa belum selesai
        if (
            $this->isRuleActive('MIT-DOK-02')
            && $isDeparting
            && $payment?->payment_status === 'LUNAS'
            && (! $doc || $doc->passport_status === 'BELUM' || $doc->biovisa_status === 'BELUM')
        ) {
            $triggered['MIT-DOK-02'] = $this->ruleMeta(
                'MIT-DOK-02', 'DOKUMEN_VISA', 'HIGH',
                'Sudah Lunas Namun Paspor / BioVisa Belum Lengkap',
                'Jamaah sudah melunasi BPIH namun paspor atau perekaman BioVisa belum berstatus Sudah.'
            );
        }

        // MIT-DOK-03: Masa berlaku paspor < ambang bulan (dinamis dari mitigation_rules)
        if ($this->isRuleActive('MIT-DOK-03') && $isDeparting && $doc?->passport_expired_at) {
            $minMonths = $this->ruleThreshold('MIT-DOK-03', 6);
            $seasonYear = $enrollment->hajjSeason?->gregorian_year ?? now()->year + 1;
            $estimatedFlight = Carbon::create($seasonYear, 5, 1);
            if ($doc->passport_expired_at->lt($estimatedFlight->copy()->addMonths($minMonths))) {
                $triggered['MIT-DOK-03'] = $this->ruleMeta(
                    'MIT-DOK-03', 'DOKUMEN_VISA', 'CRITICAL',
                    "Masa Berlaku Paspor Hampir Habis (< {$minMonths} Bulan)",
                    "Paspor {$doc->passport_no} berakhir pada {$doc->passport_expired_at->format('d/m/Y')}. Wajib perpanjangan paspor."
                );
            }
        }

        // MIT-FIN-01: Berangkat & sudah Istithaah tapi Belum Lunas
        if (
            $this->isRuleActive('MIT-FIN-01')
            && $isDeparting
            && in_array($health?->istithaah_status, ['MEMENUHI', 'MEMENUHI_DENGAN_PENDAMPINGAN'], true)
            && (! $payment || $payment->payment_status !== 'LUNAS')
        ) {
            $triggered['MIT-FIN-01'] = $this->ruleMeta(
                'MIT-FIN-01', 'PELUNASAN', 'HIGH',
                'Sudah Istithaah Namun Belum Pelunasan BPIH',
                'Jamaah telah memenuhi syarat Istithaah kesehatan namun belum tercatat melunasi BPIH di BPS.'
            );
        }

        // MIT-DAM-01: Sudah Lunas BPIH (aktif tidak tunda/batal/mutasi) namun Belum Membayar DAM
        if (
            $this->isRuleActive('MIT-DAM-01')
            && $isPaid
            && ! in_array($enrollment->departure_status, ['TUNDA', 'BATAL', 'WAFAT', 'MUTASI_KELUAR'], true)
            && ($payment?->dam_status ?? 'BELUM') !== 'SUDAH'
        ) {
            $triggered['MIT-DAM-01'] = $this->ruleMeta(
                'MIT-DAM-01', 'PELUNASAN', 'HIGH',
                'Sudah Lunas BPIH Namun Belum Tercatat DAM',
                'Jamaah sudah melunasi BPIH namun belum tercatat pembayaran atau konfirmasi pilihan DAM (Luar Negeri, Dalam Negeri/BAZNAS/LAZ, Puasa, atau Haji Ifrad) di SISKOHAT. Mohon koordinasi dengan jamaah / KBIHU.'
            );
        }

        // MIT-DAT-01: Kualitas Data (NIK atau No HP tidak valid)
        if ($this->isRuleActive('MIT-DAT-01') && $isDeparting && $pilgrim && (! $pilgrim->nik_is_valid || ! $pilgrim->phone_is_valid)) {
            $issues = [];
            if (! $pilgrim->nik_is_valid) {
                $issues[] = "NIK tidak valid ({$pilgrim->nik})";
            }
            if (! $pilgrim->phone_is_valid) {
                $issues[] = 'No. HP/WA belum terisi atau tidak valid';
            }

            $triggered['MIT-DAT-01'] = $this->ruleMeta(
                'MIT-DAT-01', 'KUALITAS_DATA', 'MEDIUM',
                'Anomali Data Identitas / Kontak',
                implode('; ', $issues) . '. Perlu verifikasi KTP/KK fisik dan nomor WhatsApp aktif.'
            );
        }

        // MIT-DAT-02: Catatan perbedaan data dokumen (misal BEDA TGL LAHIR)
        if ($this->isRuleActive('MIT-DAT-02') && $doc && $doc->doc_upload_note) {
            $triggered['MIT-DAT-02'] = $this->ruleMeta(
                'MIT-DAT-02', 'KUALITAS_DATA', 'HIGH',
                'Perbedaan Data Dokumen (Perlu Pembetulan / Suket)',
                "Catatan dokumen: {$doc->doc_upload_note}"
            );
        }

        // MIT-LAN-01: Lansia / Usia >= ambang usia dinamis tanpa penggabungan pendamping
        // (Jamaah Cadangan dikecualikan karena tidak memiliki kewenangan mengajukan pendampingan/penggabungan)
        $age = $pilgrim?->age;
        $lansiaAge = $this->ruleThreshold('MIT-LAN-01', 65);
        if (
            $this->isRuleActive('MIT-LAN-01')
            && $isDeparting
            && ! $enrollment->isCadangan()
            && ($enrollment->quota_category === 'LANSIA' || ($age !== null && $age >= $lansiaAge))
        ) {
            $hasMerger = MahramMerger::where('hajj_season_id', $enrollment->hajj_season_id)
                ->where(function ($q) use ($pilgrim) {
                    $q->where('primary_no_porsi', $pilgrim->no_porsi)
                        ->orWhere('merged_no_porsi', $pilgrim->no_porsi);
                })
                ->exists();

            if (! $hasMerger) {
                $triggered['MIT-LAN-01'] = $this->ruleMeta(
                    'MIT-LAN-01', 'LANSIA_PENDAMPINGAN', 'MEDIUM',
                    'Jamaah Lansia Belum Terhubung Pendamping',
                    "Usia jamaah {$age} tahun (ambang {$lansiaAge} th, Kategori: {$enrollment->quota_category}) dan belum memiliki catatan penggabungan pendamping."
                );
            }
        }

        // MIT-KEL-01: Ketimpangan kesiapan pasangan / anggota kelompok keluarga
        // (Jamaah Cadangan dikecualikan karena tidak berwenang penggabungan & siap ditempatkan di kloter manapun)
        if ($this->isRuleActive('MIT-KEL-01') && $isDeparting && ! $enrollment->isCadangan() && $pilgrim?->family_group_id) {
            $familyEnrollments = PilgrimEnrollment::with(['pilgrim', 'healthRecord', 'payment', 'document'])
                ->where('hajj_season_id', $enrollment->hajj_season_id)
                ->where('id', '!=', $enrollment->id)
                ->whereHas('pilgrim', fn ($q) => $q->where('family_group_id', $pilgrim->family_group_id))
                ->get();

            $familyIssues = [];
            foreach ($familyEnrollments as $rel) {
                $name = $rel->pilgrim?->full_name ?? 'Anggota Keluarga';
                if (in_array($rel->departure_status, ['TUNDA', 'BATAL', 'WAFAT'], true)) {
                    $familyIssues[] = "{$name} berstatus {$rel->departure_status}";
                } elseif ($rel->healthRecord?->istithaah_status === 'TIDAK_MEMENUHI') {
                    $familyIssues[] = "{$name} Tidak Memenuhi Istithaah";
                } elseif (in_array($rel->document?->verification_status, ['TOLAK', 'DIPERBAIKI'], true)) {
                    $familyIssues[] = "{$name} Paspor/Visa {$rel->document->verification_status}";
                } elseif ($payment?->payment_status === 'LUNAS' && $rel->payment?->payment_status !== 'LUNAS') {
                    $familyIssues[] = "{$name} Belum Lunas BPIH";
                }
            }

            if (! empty($familyIssues)) {
                $triggered['MIT-KEL-01'] = $this->ruleMeta(
                    'MIT-KEL-01', 'LANSIA_PENDAMPINGAN', 'HIGH',
                    'Ketimpangan Kesiapan Pasangan / Keluarga',
                    'Anggota keluarga terkendala: ' . implode('; ', $familyIssues) . '. Berisiko memicu penundaan keberangkatan bersama.'
                );
            }
        }

        // MIT-THP1-01: Pelunasan Tahap I sesuai SE Musim Aktif
        if (
            $this->isRuleActive('MIT-THP1-01')
            && $isDeparting
            && $enrollment->repayment_stage === 'TAHAP_1'
            && ! $enrollment->is_system_failure
            && $season?->stage1_deadline
            && ! $isPaid
        ) {
            $warnDays = $this->ruleThreshold('MIT-THP1-01', 7);
            $daysLeft = $today->diffInDays($season->stage1_deadline, false);
            if ($daysLeft <= $warnDays) {
                $isOverdue = $daysLeft < 0;
                $stage1DateFmt = $season->stage1_deadline->format('d/m/Y');
                $statusTxt = $isOverdue
                    ? "MELEWATI batas Pelunasan Tahap I ({$stage1DateFmt}, terlambat " . abs($daysLeft) . ' hari)'
                    : "tersisa {$daysLeft} hari menuju batas Pelunasan Tahap I ({$stage1DateFmt})";

                $isSysFailOpen = $season->isSystemFailureProposalOpen($today);
                $sysFailLimit = \App\Models\HajjSeason::formatDateShort($season->systemFailureDeadline());

                $triggered['MIT-THP1-01'] = [
                    'category' => $this->getRules()->get('MIT-THP1-01')?->category ?? 'PELUNASAN',
                    'severity' => $isOverdue ? 'CRITICAL' : ($this->getRules()->get('MIT-THP1-01')?->severity ?? 'HIGH'),
                    'title' => $isOverdue
                        ? ($isSysFailOpen
                            ? 'Pelunasan Tahap I Terlewat — Cek Gagal Sistem / Eskalasi Tahap II'
                            : 'Pelunasan Tahap I Terlewat (Usulan Gagal Sistem Ditutup)')
                        : 'Batas Pelunasan Tahap I Mendekat',
                    'description' => $isSysFailOpen
                        ? "Jamaah berhak lunas Tahap I belum melunasi Bipih; {$statusTxt}. Jika terkendala gagal sistem BPS/Siskohat atau hambatan verifikasi, tandai Gagal Sistem agar masuk kesempatan Pelunasan Tahap II ({$season->stage2PeriodLabel()})."
                        : "Jamaah berhak lunas Tahap I belum melunasi Bipih; {$statusTxt}. Jadwal usulan Gagal Sistem sudah ditutup (batas {$sysFailLimit}); koordinasikan konfirmasi Tunda/Batal atau cek status pelunasan terbaru di SISKOHAT.",
                ];
            }
        }

        // MIT-THP2-01: Batas Entri SISKOHAT Penggabungan & Pendampingan (Tahap II)
        if (
            $this->isRuleActive('MIT-THP2-01')
            && $enrollment->repayment_stage === 'TAHAP_2'
            && in_array($enrollment->departure_status, ['BERANGKAT', 'BELUM_KONFIRMASI'], true)
            && $season?->passport_deadline
            && ! $hasDocInput
        ) {
            $warnDays = $this->ruleThreshold('MIT-THP2-01', 15);
            $daysLeft = $today->diffInDays($season->passport_deadline, false);
            if ($daysLeft <= $warnDays) {
                $isOverdue = $daysLeft < 0;
                $reasonLabel = str_replace('_', ' ', (string) ($enrollment->stage2_reason ?: $enrollment->quota_category));
                $pasporDateFmt = $season->passport_deadline->format('d/m/Y');
                $statusTxt = $isOverdue
                    ? "MELEWATI batas pengumpulan paspor ({$pasporDateFmt})"
                    : "tersisa {$daysLeft} hari menuju batas pengumpulan paspor ({$pasporDateFmt})";

                $triggered['MIT-THP2-01'] = [
                    'category' => $this->getRules()->get('MIT-THP2-01')?->category ?? 'DOKUMEN_VISA',
                    'severity' => $isOverdue ? 'CRITICAL' : ($this->getRules()->get('MIT-THP2-01')?->severity ?? 'HIGH'),
                    'title' => 'Dokumen Paspor Jamaah Tahap II Belum Lengkap',
                    'description' => "Jamaah Tahap II ({$reasonLabel}) belum menyelesaikan input dokumen paspor/verifikasi; {$statusTxt}.",
                ];
            }
        }

        // MIT-SIS-01: Jamaah Gagal Pelunasan Tahap I — Wajib Kawal di Tahap II
        if (
            $this->isRuleActive('MIT-SIS-01')
            && $enrollment->is_system_failure
            && $isDeparting
            && ! $isPaid
        ) {
            $note = $enrollment->system_failure_note ? " Catatan: {$enrollment->system_failure_note}." : '';
            $stage2Range = $season ? $season->stage2PeriodLabel() : 'jadwal Tahap II';
            $triggered['MIT-SIS-01'] = $this->ruleMeta(
                'MIT-SIS-01', 'PELUNASAN', 'HIGH',
                'Gagal Pelunasan Tahap I — Kawal Pelunasan Tahap II',
                "Jamaah mengalami kegagalan pelunasan pada Tahap I dan mendapat kesempatan Pelunasan Tahap II ({$stage2Range}).{$note}"
            );
        }

        // MIT-DEAD-01: Batas Akhir Pelunasan Tahap II (Sesuai SE Musim Aktif)
        if (
            $this->isRuleActive('MIT-DEAD-01')
            && $isDeparting
            && $season?->final_deadline
            && ! $isPaid
        ) {
            $warnDays = $this->ruleThreshold('MIT-DEAD-01', 10);
            $daysLeft = $today->diffInDays($season->final_deadline, false);
            if ($daysLeft <= $warnDays) {
                $isOverdue = $daysLeft < 0;
                $finalLong = \App\Models\HajjSeason::formatDateLong($season->final_deadline);
                $triggered['MIT-DEAD-01'] = [
                    'category' => 'PELUNASAN',
                    'severity' => 'CRITICAL',
                    'title' => $isOverdue
                        ? "MELEWATI Batas Akhir Pelunasan Tahap II ({$finalLong})"
                        : "Darurat H-{$daysLeft} Batas Akhir Pelunasan Tahap II ({$finalLong})",
                    'description' => 'Tahap ' . ($enrollment->repayment_stage === 'TAHAP_2' ? 'II' : 'I') . " — Pelunasan Bipih belum tuntas. Batas akhir pelunasan musim {$season->name}: " . $season->final_deadline->format('d/m/Y') . '.',
                ];
            }
        }

        // MIT-MUT-01: Deteksi Mutasi Keluar / Mutasi Masuk (Sesuai Jadwal Musim)
        if ($this->isRuleActive('MIT-MUT-01') && $pilgrim) {
            $activeMutation = PilgrimMutation::where('hajj_season_id', $enrollment->hajj_season_id)
                ->where('no_porsi', $pilgrim->no_porsi)
                ->whereIn('status', ['DIAJUKAN', 'DIPROSES'])
                ->first();

            if ($activeMutation) {
                $mutDeadline = $season?->mutation_deadline;
                $daysLeft = $mutDeadline ? $today->diffInDays($mutDeadline, false) : 30;
                $isOverdue = $mutDeadline && $daysLeft < 0;
                $hasKloter = filled($enrollment->kloter_id) || filled($enrollment->kloter);
                $dirLabel = $activeMutation->direction === 'MASUK' ? 'Mutasi Masuk' : 'Mutasi Keluar';

                $notes = [];
                if ($activeMutation->direction === 'KELUAR') {
                    $notes[] = "Tujuan {$activeMutation->destination_city} (Surat: {$activeMutation->letter_no})";
                    if ($hasKloter) {
                        $notes[] = "PERHATIAN: masih terdaftar di Kloter {$enrollment->kloter}, segera keluarkan saat mutasi selesai";
                    }
                } else {
                    $notes[] = "Asal {$activeMutation->origin_city} — lengkapi verifikasi domisili Kecamatan/Kelurahan & KBIHU Kota Pasuruan";
                }
                if ($mutDeadline) {
                    $notes[] = $isOverdue
                        ? 'MELEWATI batas mutasi ' . $mutDeadline->format('d/m/Y')
                        : "Batas akhir mutasi: {$mutDeadline->format('d/m/Y')} (H-{$daysLeft})";
                }

                $triggered['MIT-MUT-01'] = [
                    'category' => 'KUALITAS_DATA',
                    'severity' => ($isOverdue || ($activeMutation->direction === 'KELUAR' && $hasKloter)) ? 'CRITICAL' : 'HIGH',
                    'title' => "Proses {$dirLabel} Belum Selesai",
                    'description' => implode('. ', $notes) . '.',
                ];
            }
        }

        // MIT-GAB-01: Deteksi Detail Penggabungan Mahram & Pendampingan Lansia/Disabilitas
        if ($this->isRuleActive('MIT-GAB-01') && $pilgrim) {
            $merger = MahramMerger::where('hajj_season_id', $enrollment->hajj_season_id)
                ->where('merged_no_porsi', $pilgrim->no_porsi)
                ->whereIn('status', ['DIUSULKAN', 'DISETUJUI'])
                ->first();

            if ($merger) {
                $gabIssues = [];
                $severity = 'MEDIUM';

                if ($merger->status === 'DIUSULKAN') {
                    $docDeadline = $season?->stage2_doc_deadline;
                    $daysLeft = $docDeadline ? $today->diffInDays($docDeadline, false) : 15;
                    $gabIssues[] = "Usulan {$merger->merger_type} (Surat {$merger->letter_no}) masih berstatus DIUSULKAN";
                    if ($docDeadline && $daysLeft <= 15) {
                        $severity = $daysLeft < 0 ? 'CRITICAL' : 'HIGH';
                        $gabIssues[] = $daysLeft < 0
                            ? 'MELEWATI batas entri SISKOHAT (' . $docDeadline->format('d/m/Y') . ')'
                            : "sisa {$daysLeft} hari menuju batas entri SISKOHAT (" . $docDeadline->format('d/m/Y') . ')';
                    }
                }

                // Cek syarat utama: apakah Porsi Awal sudah Lunas Tahap I?
                if ($merger->primary_pilgrim_id) {
                    $primaryEnr = PilgrimEnrollment::with('payment')
                        ->where('hajj_season_id', $enrollment->hajj_season_id)
                        ->where('pilgrim_id', $merger->primary_pilgrim_id)
                        ->first();
                    if ($primaryEnr && $primaryEnr->payment?->payment_status !== 'LUNAS') {
                        $severity = 'CRITICAL';
                        $gabIssues[] = "SYARAT TAHAP II BELUM TERPENUHI: Porsi Awal ({$merger->primary_name} / {$merger->primary_no_porsi}) belum Lunas Tahap I";
                    }
                }

                // Cek lintas Kab/Kota / Provinsi (Kepmen 103/2026 wajib mutasi embarkasi pasca lunas)
                $c1 = strtoupper(trim((string) $merger->primary_city));
                $c2 = strtoupper(trim((string) $merger->merged_city));
                if ($c1 !== '' && $c2 !== '' && $c1 !== $c2) {
                    $mutLimitTxt = $season?->mutation_deadline
                        ? 'sebelum ' . \App\Models\HajjSeason::formatDateShort($season->mutation_deadline)
                        : 'sesuai jadwal mutasi musim berjalan';
                    $gabIssues[] = "Penggabungan Lintas Daerah ({$merger->primary_city} ↔ {$merger->merged_city}) — koordinasikan mutasi embarkasi {$mutLimitTxt}";
                    if ($severity === 'MEDIUM') {
                        $severity = 'HIGH';
                    }
                }

                if (! empty($gabIssues)) {
                    $triggered['MIT-GAB-01'] = [
                        'category' => 'LANSIA_PENDAMPINGAN',
                        'severity' => $severity,
                        'title' => 'Tindak Lanjut Penggabungan Mahram / Pendampingan Tahap II',
                        'description' => implode('; ', $gabIssues) . '.',
                    ];
                }
            }
        }

        // Upsert active rules (avoid duplicate if already IN_PROGRESS / WAITING_JAMAAH)
        foreach ($triggered as $ruleCode => $data) {
            $existing = MitigationCase::where('enrollment_id', $enrollment->id)
                ->where('rule_code', $ruleCode)
                ->whereIn('status', ['OPEN', 'IN_PROGRESS', 'WAITING_JAMAAH'])
                ->first();

            if ($existing) {
                $existing->update([
                    'category' => $data['category'],
                    'severity' => $data['severity'],
                    'title' => $data['title'],
                    'description' => $data['description'],
                ]);
            } else {
                MitigationCase::create([
                    'enrollment_id' => $enrollment->id,
                    'rule_code' => $ruleCode,
                    'status' => 'OPEN',
                    'category' => $data['category'],
                    'severity' => $data['severity'],
                    'title' => $data['title'],
                    'description' => $data['description'],
                ]);
            }
        }

        // Auto-resolve rules that are no longer triggered or deactivated
        $autoRuleCodes = [
            'MIT-KES-01', 'MIT-KES-02', 'MIT-KES-03',
            'MIT-DOK-01', 'MIT-DOK-02', 'MIT-DOK-03',
            'MIT-FIN-01', 'MIT-DAM-01', 'MIT-DAT-01', 'MIT-DAT-02', 'MIT-LAN-01',
            'MIT-KEL-01',
            'MIT-THP1-01', 'MIT-THP2-01', 'MIT-SIS-01', 'MIT-DEAD-01',
            'MIT-MUT-01', 'MIT-GAB-01',
        ];

        $resolvedRules = array_diff($autoRuleCodes, array_keys($triggered));
        if (! empty($resolvedRules)) {
            MitigationCase::where('enrollment_id', $enrollment->id)
                ->whereIn('rule_code', $resolvedRules)
                ->whereIn('status', ['OPEN', 'IN_PROGRESS', 'WAITING_JAMAAH'])
                ->update([
                    'status' => 'RESOLVED',
                    'resolved_at' => now(),
                ]);
        }

        return count($triggered);
    }

    public function evaluateSeason(int $seasonId): int
    {
        $this->clearRulesCache();
        $total = 0;

        PilgrimEnrollment::with(['pilgrim', 'healthRecord', 'payment', 'document', 'hajjSeason'])
            ->where('hajj_season_id', $seasonId)
            ->chunkById(100, function ($enrollments) use (&$total) {
                foreach ($enrollments as $enrollment) {
                    $total += $this->evaluateEnrollment($enrollment);
                }
            });

        return $total;
    }
}
