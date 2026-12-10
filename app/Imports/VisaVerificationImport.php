<?php

namespace App\Imports;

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
            $nikData = $this->sanitizer->cleanNik($this->col($row, $map, 'nik'));

            if ($nikData['anomaly']) {
                $this->reconciliation->logAnomaly($this->batch, $rowNumber, $noPorsi, 'INVALID_NIK', 'nik', null, $this->col($row, $map, 'nik'));
            }

            if ($this->dryRun) {
                $existing = Pilgrim::where('no_porsi', $noPorsi)->first();
                if ($existing) {
                    $this->batch->increment('updated_rows');
                } else {
                    $this->batch->increment('inserted_rows');
                }
                continue;
            }

            $pilgrim = Pilgrim::where('no_porsi', $noPorsi)->first();
            if ($pilgrim) {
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
            } else {
                $pilgrim = Pilgrim::create([
                    'no_porsi' => $noPorsi,
                    'full_name' => $fullName ?? 'TANPA NAMA',
                    'passport_name' => $fullName,
                    'nik' => $nikData['nik'],
                    'nik_is_valid' => $nikData['is_valid'],
                    'birth_date' => $this->sanitizer->parseDate($this->col($row, $map, 'tanggal_lahir')),
                    'city_name' => $this->sanitizer->cleanText($this->col($row, $map, 'kabupaten')) ?? 'KOTA PASURUAN',
                    'province_name' => $this->sanitizer->cleanText($this->col($row, $map, 'propinsi')) ?? 'JAWA TIMUR',
                ]);
                $this->batch->increment('inserted_rows');
            }

            $enrollment = PilgrimEnrollment::firstOrCreate(
                ['hajj_season_id' => $this->hajjSeasonId, 'pilgrim_id' => $pilgrim->id],
                ['quota_category' => 'URUT_PORSI', 'departure_status' => 'BERANGKAT']
            );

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
