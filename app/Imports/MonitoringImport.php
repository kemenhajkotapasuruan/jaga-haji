<?php

namespace App\Imports;

use App\Models\Pilgrim;
use App\Models\PilgrimDocument;
use App\Models\PilgrimEnrollment;
use App\Models\PilgrimPayment;
use Illuminate\Support\Collection;

class MonitoringImport extends BaseSheetImport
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

            $fullName = $this->sanitizer->cleanText($this->col($row, $map, 'nama'));
            $gender = $this->sanitizer->cleanGender($this->col($row, $map, 'jk'));
            $rawNik = $this->col($row, $map, ['no_ktp', 'nik']);
            $hasIncomingNik = $this->sanitizer->cleanText($rawNik) !== null;
            $nikData = $hasIncomingNik ? $this->sanitizer->cleanNik($rawNik) : ['nik' => null, 'is_valid' => false, 'anomaly' => null];
            $phoneData = $this->sanitizer->cleanPhone($this->col($row, $map, 'no_hp'));
            $region = $this->sanitizer->resolveRegion(
                $this->col($row, $map, 'nama_desa'),
                $this->col($row, $map, 'kecamatan')
            );
            $kbihuData = $this->sanitizer->resolveKbihu($this->col($row, $map, 'kbihu'));

            $existing = Pilgrim::where('no_porsi', $noPorsi)->first();
            $alreadyHasValidNik = (bool) ($existing && $existing->nik_is_valid && filled($existing->nik));
            if (! $alreadyHasValidNik && $hasIncomingNik && $nikData['anomaly']) {
                $this->reconciliation->logAnomaly($this->batch, $rowNumber, $noPorsi, 'INVALID_NIK', 'nik', $existing?->nik, $rawNik);
            }

            if ($this->dryRun) {
                if ($existing) {
                    $this->reconciliation->checkIdentityConflicts($this->batch, $rowNumber, $existing, $fullName, $gender, false);
                    $this->batch->increment('updated_rows');
                } else {
                    $this->batch->increment('inserted_rows');
                }
                continue;
            }

            $pilgrim = $existing;
            $attrs = array_filter([
                'father_name' => $this->sanitizer->cleanText($this->col($row, $map, 'nama_orangtua')),
                'occupation' => $this->sanitizer->cleanText($this->col($row, $map, 'pekerjaan')),
                'education' => $this->sanitizer->cleanText($this->col($row, $map, 'pendidikan')),
                'birth_date' => $this->sanitizer->parseDate($this->col($row, $map, 'tanggal_lahir')),
                'registered_at' => $this->sanitizer->parseDate($this->col($row, $map, 'tgl_daftar')),
                'address' => $this->sanitizer->cleanText($this->col($row, $map, 'alamat')),
                'subdistrict_id' => $region['subdistrict_id'],
                'raw_subdistrict' => $region['raw_subdistrict'],
                'district_id' => $region['district_id'],
                'postal_code' => $this->sanitizer->cleanPostalCode($this->col($row, $map, 'kode_pos')),
            ], fn ($v) => $v !== null);

            if ($nikData['is_valid']) {
                $attrs['nik'] = $nikData['nik'];
                $attrs['nik_is_valid'] = true;
            }
            if ($phoneData['is_valid']) {
                $attrs['phone_mobile'] = $phoneData['phone'];
                $attrs['phone_is_valid'] = true;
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

            $alasanTunda = $this->sanitizer->cleanText($this->col($row, $map, 'alasan_tunda'));
            $depStatus = $this->sanitizer->mapDepartureStatus($this->col($row, $map, 'status_berangkat'));
            $enrollmentData = array_filter([
                'quota_category' => $this->sanitizer->mapQuotaCategory($this->col($row, $map, 'status'), 'URUT_PORSI'),
                'estimated_departure_year' => is_numeric($this->col($row, $map, 'tahun_berangkat')) ? (int) $this->col($row, $map, 'tahun_berangkat') : null,
                'kbihu_id' => $kbihuData['kbihu_id'],
                'departure_status' => $depStatus,
                'delay_reason_id' => $this->sanitizer->resolveDelayReasonId($alasanTunda),
                'delay_reason_note' => $alasanTunda,
                'kloter' => $this->sanitizer->cleanText($this->col($row, $map, 'kloter')),
                'rombongan' => $this->sanitizer->cleanText($this->col($row, $map, 'rombongan')),
                'regu' => $this->sanitizer->cleanText($this->col($row, $map, 'regu')),
                'suitcase_status' => $this->sanitizer->cleanText($this->col($row, $map, 'koper')),
                'monitoring_sheet_no' => is_numeric($this->col($row, $map, 'no')) ? (int) $this->col($row, $map, 'no') : null,
                'last_monitored_at' => now(),
            ], fn ($v) => $v !== null);

            $enrollment = PilgrimEnrollment::updateOrCreate(
                ['hajj_season_id' => $this->hajjSeasonId, 'pilgrim_id' => $pilgrim->id],
                $enrollmentData
            );

            $tglLunas = $this->sanitizer->parseDate($this->col($row, $map, 'tanggal_lunas'));
            $lunasRaw = $this->sanitizer->cleanText($this->col($row, $map, 'lunas'));
            if ($tglLunas || ($lunasRaw && $this->sanitizer->parseYesNo($lunasRaw))) {
                PilgrimPayment::updateOrCreate(
                    ['enrollment_id' => $enrollment->id],
                    array_filter([
                        'payment_status' => 'LUNAS',
                        'siskohat_pay_code' => 'L',
                        'paid_at' => $tglLunas,
                    ], fn ($v) => $v !== null)
                );
            }

            $pasporStatus = $this->sanitizer->parseYesNo($this->col($row, $map, 'paspor')) ? 'SUDAH' : null;
            $noPaspor = $this->sanitizer->cleanPassportNo($this->col($row, $map, 'no_paspor'));
            $noBiovisa = $this->sanitizer->cleanText($this->col($row, $map, 'no_biovisa'));
            $tglBiovisa = $this->sanitizer->parseDate($this->col($row, $map, 'tanggal_biovisa'));
            $tglKumpul = $this->sanitizer->parseDate($this->col($row, $map, 'tanggal_pengumpulan'));
            $tglKirim = $this->sanitizer->parseDate($this->col($row, $map, 'tanggal_pengiriman'));
            $statusKirim = $this->sanitizer->cleanText($this->col($row, $map, 'status_terkirim'));

            if ($pasporStatus || $noPaspor || $noBiovisa || $tglKumpul) {
                PilgrimDocument::updateOrCreate(
                    ['enrollment_id' => $enrollment->id],
                    array_filter([
                        'passport_status' => ($pasporStatus === 'SUDAH' || $noPaspor) ? 'SUDAH' : null,
                        'passport_no' => $noPaspor,
                        'passport_collected_at' => $tglKumpul,
                        'passport_sent_at' => $tglKirim,
                        'passport_sent_status' => $statusKirim ? ($this->sanitizer->parseYesNo($statusKirim) ? 'SUDAH' : 'BELUM') : null,
                        'biovisa_status' => ($noBiovisa || $tglBiovisa) ? 'SUDAH' : null,
                        'biovisa_no' => $noBiovisa,
                        'biovisa_at' => $tglBiovisa,
                    ], fn ($v) => $v !== null)
                );
            }
        }
    }
}
