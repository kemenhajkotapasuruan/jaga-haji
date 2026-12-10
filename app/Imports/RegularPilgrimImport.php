<?php

namespace App\Imports;

use App\Models\Pilgrim;
use App\Models\PilgrimDocument;
use App\Models\PilgrimEnrollment;
use App\Models\PilgrimHealthRecord;
use App\Models\PilgrimPayment;
use Illuminate\Support\Collection;

class RegularPilgrimImport extends BaseSheetImport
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
            $noPorsi = $this->sanitizer->cleanNoPorsi($this->col($row, $map, ['no_porsi', 'kode_porsi']));

            if (! $noPorsi) {
                continue;
            }

            $this->batch->increment('total_rows');

            if ($this->trackDuplicatePorsi($rowNumber, $noPorsi)) {
                continue;
            }

            $fullName = $this->sanitizer->cleanText($this->col($row, $map, 'nama'));
            $gender = $this->sanitizer->cleanGender($this->col($row, $map, ['jk', 'jenis_kelamin']));
            $nikData = $this->sanitizer->cleanNik($this->col($row, $map, ['no_ktp', 'nik']));
            $phoneData = $this->sanitizer->cleanPhone($this->col($row, $map, 'no_hp'));
            $region = $this->sanitizer->resolveRegion(
                $this->col($row, $map, ['desa', 'kelurahan']),
                $this->col($row, $map, 'kecamatan')
            );
            $kbihuData = $this->sanitizer->resolveKbihu($this->col($row, $map, 'kbihu'));

            if ($nikData['anomaly']) {
                $this->reconciliation->logAnomaly($this->batch, $rowNumber, $noPorsi, 'INVALID_NIK', 'nik', null, $this->col($row, $map, ['no_ktp', 'nik']));
            }
            if (! $phoneData['is_valid'] && $this->col($row, $map, 'no_hp') !== null && trim((string) $this->col($row, $map, 'no_hp')) !== '') {
                $this->reconciliation->logAnomaly($this->batch, $rowNumber, $noPorsi, 'INVALID_PHONE', 'phone_mobile', null, $this->col($row, $map, 'no_hp'));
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

            $pilgrim = Pilgrim::where('no_porsi', $noPorsi)->first();
            $pilgrimAttrs = [
                'no_spph' => $this->sanitizer->cleanText($this->col($row, $map, 'no_spph')),
                'father_name' => $this->sanitizer->cleanText($this->col($row, $map, 'nama_ayah')),
                'occupation' => $this->sanitizer->cleanText($this->col($row, $map, 'pekerjaan')),
                'education' => $this->sanitizer->cleanText($this->col($row, $map, 'pendidikan')),
                'birth_place' => $this->sanitizer->cleanText($this->col($row, $map, 'tempat_lahir')),
                'birth_date' => $this->sanitizer->parseDate($this->col($row, $map, 'tgl_lahir')),
                'address' => $this->sanitizer->cleanText($this->col($row, $map, 'alamat')),
                'subdistrict_id' => $region['subdistrict_id'],
                'raw_subdistrict' => $region['raw_subdistrict'],
                'district_id' => $region['district_id'],
                'postal_code' => $this->sanitizer->cleanPostalCode($this->col($row, $map, 'kode_pos')),
                'city_name' => $this->sanitizer->cleanText($this->col($row, $map, 'kab_kota')) ?? 'KOTA PASURUAN',
                'phone_home' => $this->sanitizer->cleanText($this->col($row, $map, 'no_tlp')),
                'registered_at' => $this->sanitizer->parseDate($this->col($row, $map, 'tgl_daftar')),
                'siskohat_active_status' => $this->sanitizer->cleanText($this->col($row, $map, 's_aktif')) ?? 'ACTIVE',
                'hajj_history_status' => strtoupper((string) $this->sanitizer->cleanText($this->col($row, $map, 's_haji'))) === 'SUDAH' ? 'SUDAH' : 'BELUM',
            ];

            if ($nikData['is_valid'] || ! $pilgrim?->nik_is_valid) {
                $pilgrimAttrs['nik'] = $nikData['nik'];
                $pilgrimAttrs['nik_is_valid'] = $nikData['is_valid'];
            }
            if ($phoneData['is_valid'] || ! $pilgrim?->phone_is_valid) {
                $pilgrimAttrs['phone_mobile'] = $phoneData['phone'];
                $pilgrimAttrs['phone_is_valid'] = $phoneData['is_valid'];
            }

            if ($pilgrim) {
                $conflictUpdates = $this->reconciliation->checkIdentityConflicts($this->batch, $rowNumber, $pilgrim, $fullName, $gender, $this->overwriteIdentity);
                $pilgrim->update(array_merge(array_filter($pilgrimAttrs, fn ($v) => $v !== null), $conflictUpdates));
                $this->batch->increment('updated_rows');
            } else {
                $pilgrim = Pilgrim::create(array_merge($pilgrimAttrs, [
                    'no_porsi' => $noPorsi,
                    'full_name' => $fullName ?? 'TANPA NAMA',
                    'gender' => $gender,
                ]));
                $this->batch->increment('inserted_rows');
            }

            $quotaCat = $this->sanitizer->mapQuotaCategory($this->col($row, $map, 'status'), 'URUT_PORSI');
            $depStatus = $kbihuData['is_wafat']
                ? 'WAFAT'
                : ($this->sanitizer->mapDepartureStatus($this->col($row, $map, 'status__2')) ?? 'BELUM_KONFIRMASI');

            $branchId = $this->sanitizer->resolveBankBranch(
                $this->col($row, $map, 'bank'),
                $this->col($row, $map, 'cabang'),
                $this->col($row, $map, 'kode_user')
            );

            $enrollment = PilgrimEnrollment::updateOrCreate(
                ['hajj_season_id' => $this->hajjSeasonId, 'pilgrim_id' => $pilgrim->id],
                array_filter([
                    'quota_category' => $quotaCat,
                    'kbihu_id' => $kbihuData['kbihu_id'],
                    'bank_branch_id' => $branchId,
                    'bank_account_no' => $this->sanitizer->cleanText($this->col($row, $map, 'no_rek')),
                    'departure_status' => $depStatus,
                    'last_monitored_at' => now(),
                ], fn ($v) => $v !== null)
            );

            $istithaah = $this->sanitizer->mapIstithaahStatus($this->col($row, $map, 'status_istithaah'));
            PilgrimHealthRecord::updateOrCreate(
                ['enrollment_id' => $enrollment->id],
                array_filter([
                    'istithaah_status' => $istithaah ?? 'BELUM_PERIKSA',
                    'raw_istithaah_text' => $this->sanitizer->cleanText($this->col($row, $map, 'status_istithaah')),
                    'needs_companion' => $istithaah === 'MEMENUHI_DENGAN_PENDAMPINGAN',
                    'synced_at' => now(),
                ], fn ($v) => $v !== null)
            );

            $pelunasanRaw = strtoupper((string) $this->sanitizer->cleanText($this->col($row, $map, 'pelunasan')));
            $sBayarRaw = strtoupper((string) $this->sanitizer->cleanText($this->col($row, $map, 's_bayar')));
            $isLunas = $pelunasanRaw === 'LUNAS' || $sBayarRaw === 'LUNAS';
            PilgrimPayment::updateOrCreate(
                ['enrollment_id' => $enrollment->id],
                [
                    'payment_status' => $isLunas ? 'LUNAS' : 'BELUM_LUNAS',
                    'siskohat_pay_code' => $isLunas ? 'L' : 'C',
                    'initial_deposit' => $this->sanitizer->parseRupiah($this->col($row, $map, 'jml_setoran')) ?? 25000000,
                ]
            );

            $verif = $this->sanitizer->mapVerificationStatus($this->col($row, $map, 'paspor_visa_bio'));
            $uploadRaw = $this->sanitizer->cleanText($this->col($row, $map, 'upload_dokumen'));
            $isUploaded = $uploadRaw !== null && strtoupper($uploadRaw) === 'V';
            $uploadNote = ($uploadRaw !== null && strtoupper($uploadRaw) !== 'V') ? $uploadRaw : null;

            PilgrimDocument::updateOrCreate(
                ['enrollment_id' => $enrollment->id],
                array_filter([
                    'verification_status' => $verif ?? 'BELUM_PASPOR',
                    'passport_status' => in_array($verif, ['TERIMA', 'TOLAK', 'DIPERBAIKI'], true) ? 'SUDAH' : 'BELUM',
                    'doc_uploaded' => $isUploaded,
                    'doc_upload_note' => $uploadNote,
                ], fn ($v) => $v !== null)
            );
        }
    }
}
