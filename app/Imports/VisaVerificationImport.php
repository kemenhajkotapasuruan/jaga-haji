<?php

namespace App\Imports;

use App\Models\MahramMerger;
use App\Models\Pilgrim;
use App\Models\PilgrimDocument;
use App\Models\PilgrimEnrollment;
use App\Models\PilgrimPayment;
use Illuminate\Support\Collection;

class VisaVerificationImport extends BaseSheetImport
{
    public function collection(Collection $rows): void
    {
        if ($rows->isEmpty()) {
            return;
        }

        $map = $this->buildHeaderMap($rows->first());
        $dataRows = $rows->slice(1);

        foreach ($dataRows as $idx => $row) {
            $rowNumber = $idx + 2;
            $noPorsi = $this->sanitizer->cleanNoPorsi($this->col($row, $map, ['kode_porsi', 'no_porsi']));
            if (! $noPorsi) {
                continue;
            }

            $this->batch->increment('total_rows');

            if ($this->trackDuplicatePorsi($rowNumber, $noPorsi)) {
                continue;
            }

            $fullName = $this->sanitizer->cleanText($this->col($row, $map, 'nama'));
            $rawNik = $this->col($row, $map, ['nik', 'no_ktp']);
            $hasIncomingNik = $this->sanitizer->cleanText($rawNik) !== null;
            $nikData = $hasIncomingNik ? $this->sanitizer->cleanNik($rawNik) : ['nik' => null, 'is_valid' => false, 'anomaly' => null];

            $pilgrim = Pilgrim::where('no_porsi', $noPorsi)->first();
            $enrollment = $pilgrim
                ? PilgrimEnrollment::where('hajj_season_id', $this->hajjSeasonId)
                    ->where('pilgrim_id', $pilgrim->id)
                    ->first()
                : null;

            // File Paspor & Visa HANYA memperbarui jamaah yang sudah terdaftar di Data Jamaah musim ini.
            // Jangan membuat jamaah URUT_PORSI baru agar penggabungan ke luar kota / porsi luar tidak mengotori kuota.
            if (! $pilgrim || ! $enrollment) {
                $isOutboundMerger = MahramMerger::where('hajj_season_id', $this->hajjSeasonId)
                    ->where('merged_no_porsi', $noPorsi)
                    ->exists();
                $reason = $isOutboundMerger
                    ? 'Dilewati: porsi Penggabungan Mahram/Pendamping ke luar kota (bukan kuota Urut Porsi Kota Pasuruan)'
                    : 'Dilewati: nomor porsi belum terdaftar di Data Jamaah musim ini (tidak otomatis ditambah ke Urut Porsi)';
                $this->reconciliation->logAnomaly($this->batch, $rowNumber, $noPorsi, 'OTHER', 'no_porsi', $fullName, $reason);
                continue;
            }

            // Jangan laporkan anomali NIK jika Data Jamaah sudah punya NIK valid,
            // atau jika file Paspor & Visa tidak menyertakan/mengosongkan kolom NIK.
            $alreadyHasValidNik = (bool) ($pilgrim->nik_is_valid && filled($pilgrim->nik));
            if (! $alreadyHasValidNik && $hasIncomingNik && $nikData['anomaly']) {
                $this->reconciliation->logAnomaly($this->batch, $rowNumber, $noPorsi, 'INVALID_NIK', 'nik', $pilgrim->nik, $rawNik);
            }

            if ($this->dryRun) {
                $this->batch->increment('updated_rows');
                continue;
            }

            $updates = [];
            if ($fullName && ! $pilgrim->passport_name) {
                $updates['passport_name'] = $fullName;
            }
            if ($nikData['is_valid'] && ! $pilgrim->nik_is_valid) {
                $updates['nik'] = $nikData['nik'];
                $updates['nik_is_valid'] = true;
            }
            if (! empty($updates)) {
                $pilgrim->update($updates);
            }
            $this->batch->increment('updated_rows');

            $statusLunas = strtoupper((string) $this->sanitizer->cleanText($this->col($row, $map, 'status_lunas')));
            $tglLunas = $this->sanitizer->parseDate($this->col($row, $map, 'tgl_lunas'));
            if ($statusLunas === 'L') {
                PilgrimPayment::updateOrCreate(
                    ['enrollment_id' => $enrollment->id],
                    array_filter([
                        'payment_status' => 'LUNAS',
                        'siskohat_pay_code' => 'L',
                        'paid_at' => $tglLunas,
                    ], fn ($v) => $v !== null)
                );
            }

            $verifStatus = $this->sanitizer->mapVerificationStatus($this->col($row, $map, 'verifikasi')) ?? 'MENUNGGU';
            $passportNo = $this->sanitizer->cleanPassportNo($this->col($row, $map, 'nomor_paspor'));
            $hasPassport = $this->sanitizer->parseYesNo($this->col($row, $map, 'paspor')) || (bool) $passportNo;
            $verifiedAt = $this->sanitizer->parseDate($this->col($row, $map, 'tanggal_verifikasi'));
            $existingDoc = PilgrimDocument::where('enrollment_id', $enrollment->id)->first();

            PilgrimDocument::updateOrCreate(
                ['enrollment_id' => $enrollment->id],
                [
                    'passport_status' => $hasPassport ? 'SUDAH' : 'BELUM',
                    'passport_no' => $passportNo,
                    'passport_expired_at' => $this->sanitizer->parseDate($this->col($row, $map, 'tgl_paspor_expired')),
                    'passport_collected_at' => $existingDoc?->passport_collected_at ?? ($hasPassport ? ($verifiedAt ?? now()->toDateString()) : null),
                    'biovisa_status' => $this->sanitizer->parseYesNo($this->col($row, $map, 'biovisa')) ? 'SUDAH' : 'BELUM',
                    'has_endorsement' => $this->sanitizer->parseYesNo($this->col($row, $map, 'endorsement')),
                    'has_payment_doc' => $this->sanitizer->parseYesNo($this->col($row, $map, 'pelunasan')),
                    'has_vaccine_meningitis' => $this->sanitizer->parseYesNo($this->col($row, $map, 'vaksin')),
                    'has_vaccine_covid' => $this->sanitizer->parseYesNo($this->col($row, $map, 'vaksinasi_covid19')),
                    'has_kitas' => $this->sanitizer->parseYesNo($this->col($row, $map, 'kitas')),
                    'has_supporting_doc' => $this->sanitizer->parseYesNo($this->col($row, $map, 'dokumen_pendukung')),
                    'has_photo' => $this->sanitizer->parseYesNo($this->col($row, $map, 'foto')),
                    'doc_uploaded' => true,
                    'verification_status' => $verifStatus,
                    'verified_at' => $verifiedAt,
                    'verified_by_name' => $this->sanitizer->cleanText($this->col($row, $map, 'petugas_verifikasi')),
                    'verification_note' => $this->sanitizer->cleanText($this->col($row, $map, 'keterangan')),
                ]
            );
        }
    }
}
