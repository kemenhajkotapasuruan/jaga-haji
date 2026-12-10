<?php

namespace App\Imports;

use App\Models\Pilgrim;
use App\Models\PilgrimDocument;
use App\Models\PilgrimEnrollment;
use App\Models\PilgrimPayment;
use Illuminate\Support\Collection;

class ReservePilgrimImport extends BaseSheetImport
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
            $noPorsi = $this->sanitizer->cleanNoPorsi($this->col($row, $map, 'no_porsi'));
            if (! $noPorsi) {
                continue;
            }

            $this->batch->increment('total_rows');

            if ($this->trackDuplicatePorsi($rowNumber, $noPorsi)) {
                continue;
            }

            $fullName = $this->sanitizer->cleanText($this->col($row, $map, 'nama_jemaah'));
            $gender = $this->sanitizer->cleanGender($this->col($row, $map, 'jenis_kelamin'));
            $nikData = $this->sanitizer->cleanNik($this->col($row, $map, 'nik'));
            $phoneData = $this->sanitizer->cleanPhone($this->col($row, $map, 'no_hp'));
            $region = $this->sanitizer->resolveRegion(
                $this->col($row, $map, 'kelurahan'),
                $this->col($row, $map, 'kecamatan')
            );
            $kbihuData = $this->sanitizer->resolveKbihu($this->col($row, $map, 'kbihu'));

            if ($nikData['anomaly']) {
                $this->reconciliation->logAnomaly($this->batch, $rowNumber, $noPorsi, 'INVALID_NIK', 'nik', null, $this->col($row, $map, 'nik'));
            }
            if ($kbihuData['unknown']) {
                $this->reconciliation->logAnomaly($this->batch, $rowNumber, $noPorsi, 'UNKNOWN_KBIHU', 'kbihu', null, $kbihuData['unknown']);
            }

            if ($this->dryRun) {
                $existing = Pilgrim::where('no_porsi', $noPorsi)->first();
                if ($existing) {
                    $this->reconciliation->checkIdentityConflicts($this->batch, $rowNumber, $existing, $fullName, $gender, false);
                    $this->batch->increment('updated_rows');
                } else {
                    $this->batch->increment('inserted_rows');
                }
                continue;
            }

            $bloodRaw = strtoupper((string) $this->sanitizer->cleanText($this->col($row, $map, 'gol_darah')));
            $bloodType = in_array($bloodRaw, ['A', 'B', 'AB', 'O', 'X'], true) ? $bloodRaw : null;

            $pilgrim = Pilgrim::where('no_porsi', $noPorsi)->first();
            $attrs = array_filter([
                'father_name' => $this->sanitizer->cleanText($this->col($row, $map, 'nama_ayah')),
                'passport_name' => $this->sanitizer->cleanText($this->col($row, $map, 'nama_paspor')),
                'birth_place' => $this->sanitizer->cleanText($this->col($row, $map, 'tempat_lahir')),
                'birth_date' => $this->sanitizer->parseDate($this->col($row, $map, 'tgl_lahir')),
                'blood_type' => $bloodType,
                'occupation_code' => $this->sanitizer->cleanText($this->col($row, $map, 'kode_pekerjaan')),
                'occupation' => $this->sanitizer->cleanText($this->col($row, $map, 'pekerjaan')),
                'education_code' => $this->sanitizer->cleanText($this->col($row, $map, 'kode_pendidikan')),
                'education' => $this->sanitizer->cleanText($this->col($row, $map, 'pendidikan')),
                'address' => $this->sanitizer->cleanText($this->col($row, $map, 'alamat')),
                'rt' => $this->sanitizer->cleanText($this->col($row, $map, 'rt')),
                'rw' => $this->sanitizer->cleanText($this->col($row, $map, 'rw')),
                'subdistrict_id' => $region['subdistrict_id'],
                'raw_subdistrict' => $region['raw_subdistrict'],
                'district_id' => $region['district_id'],
                'postal_code' => $this->sanitizer->cleanPostalCode($this->col($row, $map, 'kode_pos')),
                'city_name' => $this->sanitizer->cleanText($this->col($row, $map, 'kabupaten_kota')) ?? 'KOTA PASURUAN',
                'province_name' => $this->sanitizer->cleanText($this->col($row, $map, 'provinsi')) ?? 'JAWA TIMUR',
                'registered_at' => $this->sanitizer->parseDate($this->col($row, $map, 'tgl_daftar')),
                'delegated_at' => $this->sanitizer->parseDate($this->col($row, $map, 'tgl_pelimpahan')),
                'siskohat_active_status' => $this->sanitizer->cleanText($this->col($row, $map, 'status_jemaah')) ?? 'B',
            ], fn ($v) => $v !== null);

            if ($nikData['is_valid'] || ! $pilgrim?->nik_is_valid) {
                $attrs['nik'] = $nikData['nik'];
                $attrs['nik_is_valid'] = $nikData['is_valid'];
            }
            if ($phoneData['is_valid'] || ! $pilgrim?->phone_is_valid) {
                $attrs['phone_mobile'] = $phoneData['phone'];
                $attrs['phone_is_valid'] = $phoneData['is_valid'];
            }

            if ($pilgrim) {
                $conflictUpdates = $this->reconciliation->checkIdentityConflicts($this->batch, $rowNumber, $pilgrim, $fullName, $gender, $this->overwriteIdentity);
                $pilgrim->update(array_merge($attrs, $conflictUpdates));
                $this->batch->increment('updated_rows');
            } else {
                $pilgrim = Pilgrim::create(array_merge($attrs, [
                    'no_porsi' => $noPorsi,
                    'full_name' => $fullName ?? 'TANPA NAMA',
                    'gender' => $gender,
                ]));
                $this->batch->increment('inserted_rows');
            }

            $depStatus = $kbihuData['is_wafat']
                ? 'WAFAT'
                : ($this->sanitizer->mapDepartureStatus($this->col($row, $map, 'status')) ?? 'BELUM_KONFIRMASI');

            $branchId = $this->sanitizer->resolveBankBranch(
                $this->col($row, $map, 'nama_bank'),
                null,
                $this->col($row, $map, 'cabang_bank'),
                $this->col($row, $map, 'kode_bank')
            );

            $enrollment = PilgrimEnrollment::updateOrCreate(
                ['hajj_season_id' => $this->hajjSeasonId, 'pilgrim_id' => $pilgrim->id],
                array_filter([
                    'quota_category' => 'CADANGAN',
                    'repayment_stage' => 'TAHAP_2',
                    'stage2_reason' => 'CADANGAN',
                    'estimated_departure_year' => is_numeric($this->col($row, $map, 'estimasi_thn_brkt')) ? (int) $this->col($row, $map, 'estimasi_thn_brkt') : null,
                    'embarkation_code' => $this->sanitizer->cleanText($this->col($row, $map, 'embarkasi')) ?? 'SUB',
                    'kbihu_id' => $kbihuData['kbihu_id'],
                    'bank_branch_id' => $branchId,
                    'bank_account_no' => $this->sanitizer->cleanText($this->col($row, $map, 'no_rek')),
                    'departure_status' => $depStatus,
                    'delay_reason_id' => $kbihuData['is_wafat'] ? $this->sanitizer->resolveDelayReasonId('WAFAT') : null,
                    'last_monitored_at' => now(),
                ], fn ($v) => $v !== null)
            );

            $payCode = strtoupper((string) $this->sanitizer->cleanText($this->col($row, $map, 'status_bayar')));
            PilgrimPayment::updateOrCreate(
                ['enrollment_id' => $enrollment->id],
                array_filter([
                    'payment_status' => $payCode === 'L' ? 'LUNAS' : 'BELUM_LUNAS',
                    'siskohat_pay_code' => $payCode === 'L' ? 'L' : 'C',
                    'paid_at' => $this->sanitizer->parseDate($this->col($row, $map, 'tgl_lunas')),
                ], fn ($v) => $v !== null)
            );

            $verif = $this->sanitizer->mapVerificationStatus($this->col($row, $map, 'dokumen_visa_paspor'));
            $noPaspor = $this->sanitizer->cleanPassportNo($this->col($row, $map, 'no_paspor'));
            PilgrimDocument::updateOrCreate(
                ['enrollment_id' => $enrollment->id],
                array_filter([
                    'passport_no' => $noPaspor,
                    'passport_status' => ($noPaspor || in_array($verif, ['TERIMA', 'TOLAK', 'DIPERBAIKI'], true)) ? 'SUDAH' : 'BELUM',
                    'verification_status' => $verif ?? 'BELUM_PASPOR',
                ], fn ($v) => $v !== null)
            );
        }
    }
}
