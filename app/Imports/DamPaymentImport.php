<?php

namespace App\Imports;

use App\Models\PilgrimPayment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DamPaymentImport extends BaseSheetImport
{
    public function collection(Collection $rows): void
    {
        if ($rows->isEmpty()) {
            return;
        }

        [$headerIndex, $map] = $this->detectHeaderRow($rows);
        if (empty($map)) {
            return;
        }

        // Pre-load semua no_porsi => enrollment_id milik musim ini dalam 1 query (O(1) lookup).
        // File MONITORING_DAM SISKOHAT mencakup seluruh Kab/Kota se-Jawa Timur (ribuan baris),
        // sehingga baris Kab/Kota lain dilewati instan tanpa query berulang atau spam anomali.
        $enrollmentMap = DB::table('pilgrim_enrollments as e')
            ->join('pilgrims as p', 'p.id', '=', 'e.pilgrim_id')
            ->where('e.hajj_season_id', $this->hajjSeasonId)
            ->whereNull('p.deleted_at')
            ->pluck('e.id', 'p.no_porsi')
            ->all();

        $dataRows = $rows->slice($headerIndex + 1);

        foreach ($dataRows as $idx => $row) {
            $rowNumber = $headerIndex + $idx + 2;
            $noPorsi = $this->sanitizer->cleanNoPorsi($this->col($row, $map, ['no_porsi', 'kode_porsi', 'kd_porsi', 'porsi']));
            if (! $noPorsi) {
                continue;
            }

            $enrollmentId = $enrollmentMap[$noPorsi] ?? null;

            if (! $enrollmentId) {
                $kabupaten = $this->sanitizer->cleanText($this->col($row, $map, ['kabupaten', 'kab_kota', 'kota', 'kab']));
                if ($this->isKotaPasuruan($kabupaten)) {
                    $this->batch->increment('total_rows');
                    $nama = $this->sanitizer->cleanText($this->col($row, $map, ['nama', 'nama_jamaah', 'nama_jemaah']));
                    $this->reconciliation->logAnomaly(
                        $this->batch,
                        $rowNumber,
                        $noPorsi,
                        'OTHER',
                        'no_porsi',
                        'Tidak ditemukan di Monitoring musim ini',
                        'Jamaah KOTA PASURUAN (' . ($nama ?? '-') . ') sudah setor DAM di SISKOHAT tetapi belum terdaftar di Monitoring musim ini.'
                    );
                }
                // Baris Kab/Kota lain di Jawa Timur dilewati secara diam-diam.
                continue;
            }

            $this->batch->increment('total_rows');

            if ($this->trackDuplicatePorsi($rowNumber, $noPorsi)) {
                continue;
            }

            if ($this->dryRun) {
                $this->batch->increment('updated_rows');
                continue;
            }

            $confirmCode = $this->sanitizer->cleanText($this->col($row, $map, ['kode_konfirm', 'kode_konfirmasi', 'kd_konfirm', 'kode_bayar']));
            $damType = $this->sanitizer->cleanText($this->col($row, $map, ['tipe_dam', 'jenis_dam', 'lembaga_dam', 'penyalur_dam']));
            $bankDam = $this->sanitizer->cleanText($this->col($row, $map, ['bank_setoran_dam', 'bank_dam', 'bps_dam']));
            $depositorName = $this->sanitizer->cleanText($this->col($row, $map, ['nama_penyetor', 'penyetor']));
            $referenceNote = $this->sanitizer->cleanText($this->col($row, $map, ['keterangan', 'ref', 'referensi', 'catatan']));
            $paidAt = $this->sanitizer->parseDate($this->col($row, $map, [
                'tangal_setor_dam',
                'tanggal_setor_dam',
                'tgl_setor_dam',
                'tanggal_bayar_dam',
                'tgl_bayar_dam',
            ]));
            $handedToLazAt = $this->sanitizer->parseDate($this->col($row, $map, [
                'tanggal_menyerahkan_dam_ke_laz',
                'tangal_menyerahkan_dam_ke_laz',
                'tgl_serah_laz',
                'tgl_menyerahkan_dam_ke_laz',
            ]));
            $distributedByLazAt = $this->sanitizer->parseDate($this->col($row, $map, [
                'tanggal_dam_menyalurkan_laz',
                'tangal_dam_menyalurkan_laz',
                'tgl_salur_laz',
                'tgl_dam_menyalurkan_laz',
            ]));
            $receiptNo = $this->sanitizer->cleanText($this->col($row, $map, ['tanda_terima', 'no_tanda_terima', 'bukti_terima']));
            $sourceFile = $this->sanitizer->cleanText($this->col($row, $map, ['sumber_file', 'source_file']));

            $payload = [
                'dam_status' => 'SUDAH',
            ];

            if ($confirmCode !== null) {
                $payload['dam_confirm_code'] = mb_substr($confirmCode, 0, 40);
            }
            if ($damType !== null) {
                $payload['dam_type'] = mb_substr($damType, 0, 120);
                // Pilihan non-tunai (PUASA / HAJI IFRAD) di SISKOHAT mengirim "null" pada kolom Bank & LAZ;
                // pastikan nilai lama tidak tersisa jika jamaah sebelumnya tercatat di jalur lain.
                $damCategory = PilgrimPayment::classifyDamType($damType);
                if (in_array($damCategory, [PilgrimPayment::DAM_CATEGORY_PUASA, PilgrimPayment::DAM_CATEGORY_HAJI_IFRAD], true)) {
                    $payload['dam_bank_name'] = null;
                    $payload['dam_handed_to_laz_at'] = null;
                    $payload['dam_distributed_by_laz_at'] = null;
                }
            }
            if ($bankDam !== null) {
                $payload['dam_bank_name'] = mb_substr($bankDam, 0, 100);
            }
            if ($depositorName !== null) {
                $payload['dam_depositor_name'] = mb_substr($depositorName, 0, 150);
            }
            if ($referenceNote !== null) {
                $payload['dam_reference_note'] = mb_substr($referenceNote, 0, 255);
            }
            if ($paidAt !== null) {
                $payload['dam_paid_at'] = $paidAt;
            }
            if ($handedToLazAt !== null) {
                $payload['dam_handed_to_laz_at'] = $handedToLazAt;
            }
            if ($distributedByLazAt !== null) {
                $payload['dam_distributed_by_laz_at'] = $distributedByLazAt;
            }
            if ($receiptNo !== null) {
                $payload['dam_receipt_no'] = mb_substr($receiptNo, 0, 120);
            }
            if ($sourceFile !== null) {
                $payload['dam_source_file'] = mb_substr($sourceFile, 0, 150);
            }

            PilgrimPayment::updateOrCreate(
                ['enrollment_id' => $enrollmentId],
                $payload
            );

            $this->batch->increment('updated_rows');
        }
    }

    /**
     * @return array{0: int, 1: array<string, int>}
     */
    protected function detectHeaderRow(Collection $rows): array
    {
        $porsiKeys = ['no_porsi', 'kode_porsi', 'kd_porsi', 'porsi'];
        $maxScan = min(5, $rows->count());

        for ($i = 0; $i < $maxScan; $i++) {
            $candidate = $this->buildHeaderMap($rows->get($i));
            foreach ($porsiKeys as $key) {
                if (array_key_exists($key, $candidate)) {
                    return [$i, $candidate];
                }
            }
        }

        return [0, $this->buildHeaderMap($rows->first())];
    }

    protected function isKotaPasuruan(?string $kabupaten): bool
    {
        if (! $kabupaten) {
            return false;
        }

        return preg_match('/\bKOTA\s+PASURUAN\b/i', trim($kabupaten)) === 1;
    }
}
