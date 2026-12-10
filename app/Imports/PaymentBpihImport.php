<?php

namespace App\Imports;

use App\Models\Pilgrim;
use App\Models\PilgrimEnrollment;
use App\Models\PilgrimPayment;
use Illuminate\Support\Collection;

class PaymentBpihImport extends BaseSheetImport
{
    public function collection(Collection $rows): void
    {
        if ($rows->isEmpty()) {
            return;
        }

        $map = $this->buildHeaderMap($rows->first());
        $dataRows = $rows->slice(1);
        $map = $this->autoAdjustShiftedColumns($map, $dataRows);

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
            $gender = $this->sanitizer->cleanGender($this->col($row, $map, 'jenis_kelamin'));
            $phoneData = $this->sanitizer->cleanPhone($this->col($row, $map, 'no_hp'));
            $region = $this->sanitizer->resolveRegion($this->col($row, $map, 'nama_desa'), null);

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
            $attrs = array_filter([
                'birth_date' => $this->sanitizer->parseDate($this->col($row, $map, 'tanggal_lahir')),
                'registered_at' => $this->sanitizer->parseDate($this->col($row, $map, 'tgl_daftar')),
                'education' => ($edu = $this->sanitizer->cleanText($this->col($row, $map, ['pendi', 'pendidikan']))) ? mb_substr($edu, 0, 50) : null,
                'occupation' => ($occ = $this->sanitizer->cleanText($this->col($row, $map, 'pekerjaan'))) ? mb_substr($occ, 0, 100) : null,
                'phone_home' => ($tel = $this->sanitizer->cleanText($this->col($row, $map, 'no_telp'))) ? mb_substr($tel, 0, 30) : null,
                'subdistrict_id' => $region['subdistrict_id'],
                'district_id' => $region['district_id'],
                'postal_code' => $this->sanitizer->cleanPostalCode($this->col($row, $map, ['kode_p', 'kode_pos'])),
            ], fn ($v) => $v !== null);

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

            $branchId = $this->sanitizer->resolveBankBranch(
                $this->col($row, $map, 'nama_bank'),
                $this->col($row, $map, 'cabang'),
                $this->col($row, $map, 'kode_user')
            );

            $delayedYear = $this->sanitizer->cleanText($this->col($row, $map, 'ket_lunas_tunda'));
            $isReserve = $this->sanitizer->cleanText($this->col($row, $map, 'cadangan')) !== null;
            $statusStr = strtoupper((string) $this->sanitizer->cleanText($this->col($row, $map, 'status')));
            $isLunas = str_contains($statusStr, 'LUNAS');

            $enrollment = PilgrimEnrollment::updateOrCreate(
                ['hajj_season_id' => $this->hajjSeasonId, 'pilgrim_id' => $pilgrim->id],
                array_filter([
                    'bank_branch_id' => $branchId,
                    'bank_account_no' => $this->sanitizer->cleanText($this->col($row, $map, 'no_rek')),
                    'embarkation_code' => $this->sanitizer->cleanText($this->col($row, $map, 'emb')) ?? 'SUB',
                    'quota_category' => $delayedYear ? 'LUNAS_TUNDA' : null,
                ], fn ($v) => $v !== null)
            );

            // Jika sudah LUNAS dan status keberangkatan masih BELUM_KONFIRMASI (serta bukan mutasi keluar),
            // otomatis naikkan ke BERANGKAT agar langsung terhitung di agregat Rencana Berangkat & 100% Siap Terbang.
            if (
                $isLunas
                && ($enrollment->departure_status === 'BELUM_KONFIRMASI' || empty($enrollment->departure_status))
                && ! in_array($enrollment->mutation_status, ['MUTASI_KELUAR_PROSES', 'MUTASI_KELUAR_SELESAI'], true)
            ) {
                $enrollment->update([
                    'departure_status' => 'BERANGKAT',
                    'last_monitored_at' => now(),
                ]);
            }

            PilgrimPayment::updateOrCreate(
                ['enrollment_id' => $enrollment->id],
                array_filter([
                    'payment_status' => $isLunas ? 'LUNAS' : 'BELUM_LUNAS',
                    'siskohat_pay_code' => $isLunas ? 'L' : 'C',
                    'initial_deposit' => $this->sanitizer->parseRupiah($this->col($row, $map, 'setoran_awal')),
                    'bpih_cost' => $this->sanitizer->parseRupiah($this->col($row, $map, 'biaya_bpih')),
                    'previous_deposit' => $this->sanitizer->parseRupiah($this->col($row, $map, 'jumlah_setoran_sebelumnya')),
                    'repayment_amount' => $this->sanitizer->parseRupiah($this->col($row, $map, 'jumlah_pelunasan')),
                    'visa_fee' => $this->sanitizer->parseRupiah($this->col($row, $map, 'biaya_visa')) ?? 0,
                    'benefit_value' => $this->sanitizer->parseRupiah($this->col($row, $map, 'nilai_manfaat')),
                    'paid_at' => $this->sanitizer->parseDate($this->col($row, $map, 'tgl_lunas')),
                    'delayed_paid_year' => $delayedYear,
                    'ex_bank' => $this->sanitizer->cleanText($this->col($row, $map, 'ex_bank')),
                    'is_reserve_payment' => $isReserve,
                ], fn ($v) => $v !== null)
            );
        }
    }

    /**
     * Deteksi otomatis bila file ekspor SISKOHAT LUNAS memiliki 1 kolom sisipan tanpa header
     * tepat setelah `No. Porsi` (mis. nomor urut 2-4 digit di kolom `Nama`), sehingga kolom
     * `Nama` s.d. `Kode Pos` bergeser +1 ke kanan.
     *
     * @param  array<string, int>  $map
     * @return array<string, int>
     */
    protected function autoAdjustShiftedColumns(array $map, Collection $dataRows): array
    {
        if (! isset($map['nama'], $map['tgl_daftar'])) {
            return $map;
        }

        $namaIdx = $map['nama'];
        $tglIdx = $map['tgl_daftar'];
        if ($tglIdx !== $namaIdx + 1) {
            return $map;
        }

        $checked = 0;
        $shiftedMatches = 0;

        foreach ($dataRows->take(15) as $row) {
            $noPorsi = $this->sanitizer->cleanNoPorsi($this->col($row, $map, ['no_porsi', 'kode_porsi']));
            if (! $noPorsi) {
                continue;
            }
            $checked++;

            $atNama = trim((string) ($row[$namaIdx] ?? ''));
            $atTgl = trim((string) ($row[$tglIdx] ?? ''));
            $atNext = $row[$tglIdx + 1] ?? null;

            $namaLooksNumeric = ($atNama === '' || ctype_digit($atNama));
            $tglLooksLikeName = ($atTgl !== '' && preg_match('/[A-Za-z]{3,}/', $atTgl) && ! $this->sanitizer->parseDate($atTgl));
            $nextLooksLikeDate = $this->sanitizer->parseDate($atNext) !== null;

            if ($namaLooksNumeric && $tglLooksLikeName && $nextLooksLikeDate) {
                $shiftedMatches++;
            }
        }

        if ($checked > 0 && $shiftedMatches >= max(1, (int) ceil($checked * 0.6))) {
            foreach ($map as $key => $colIndex) {
                if ($colIndex >= $namaIdx) {
                    $map[$key] = $colIndex + 1;
                }
            }
        }

        return $map;
    }
}
