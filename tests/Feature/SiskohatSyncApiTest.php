<?php

namespace Tests\Feature;

use App\Models\HajjSeason;
use App\Models\ImportBatch;
use App\Models\MahramMerger;
use App\Models\Pilgrim;
use App\Models\PilgrimDocument;
use App\Models\PilgrimEnrollment;
use App\Models\PilgrimHealthRecord;
use App\Models\PilgrimMutation;
use App\Models\PilgrimPayment;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class SiskohatSyncApiTest extends TestCase
{
    private array $testPorsis = ['1998000001', '1998000002'];

    protected function tearDown(): void
    {
        $pilgrimIds = Pilgrim::withTrashed()->whereIn('no_porsi', $this->testPorsis)->pluck('id');
        if ($pilgrimIds->isNotEmpty()) {
            $enrollmentIds = PilgrimEnrollment::whereIn('pilgrim_id', $pilgrimIds)->pluck('id');
            PilgrimPayment::whereIn('enrollment_id', $enrollmentIds)->delete();
            PilgrimHealthRecord::whereIn('enrollment_id', $enrollmentIds)->delete();
            PilgrimDocument::whereIn('enrollment_id', $enrollmentIds)->delete();
            PilgrimEnrollment::whereIn('id', $enrollmentIds)->delete();
            Pilgrim::withTrashed()->whereIn('id', $pilgrimIds)->forceDelete();
        }

        MahramMerger::whereIn('primary_no_porsi', $this->testPorsis)->delete();
        PilgrimMutation::whereIn('no_porsi', $this->testPorsis)->delete();
        ImportBatch::where('file_name', 'like', 'TEST_SISKOHAT_SYNC_%')->delete();

        parent::tearDown();
    }

    public function test_status_endpoint_returns_active_season_and_enforces_token_when_configured(): void
    {
        config()->set('services.siskohat_sync.enabled', true);
        config()->set('services.siskohat_sync.token', 'rahasia-sync-12345678901234567890');

        $this->getJson('/api/siskohat-sync/status')
            ->assertStatus(401);

        $this->withHeader('X-Siskohat-Sync-Token', 'rahasia-sync-12345678901234567890')
            ->getJson('/api/siskohat-sync/status')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonStructure([
                'ok',
                'active_season' => ['id', 'name', 'hijri_year'],
                'latest_batches' => ['PELUNASAN', 'VERIFIKASI_VISA', 'ISTITHAAH', 'MUTASI', 'PENGGABUNGAN'],
            ]);
    }

    public function test_remote_sync_requires_allow_remote_and_strong_token(): void
    {
        config()->set('services.siskohat_sync.enabled', true);
        config()->set('services.siskohat_sync.allow_remote', false);
        config()->set('services.siskohat_sync.token', 'token-production-super-aman-32chars!');

        $this->withServerVariables(['REMOTE_ADDR' => '103.10.20.30'])
            ->withHeader('X-Siskohat-Sync-Token', 'token-production-super-aman-32chars!')
            ->getJson('/api/siskohat-sync/status')
            ->assertStatus(403);

        config()->set('services.siskohat_sync.allow_remote', true);

        $this->withServerVariables(['REMOTE_ADDR' => '103.10.20.30'])
            ->withHeader('X-Siskohat-Sync-Token', 'token-production-super-aman-32chars!')
            ->getJson('/api/siskohat-sync/status')
            ->assertOk()
            ->assertJsonPath('ok', true);
    }

    public function test_import_rows_supports_all_five_siskohat_modules(): void
    {
        config()->set('services.siskohat_sync.enabled', true);
        config()->set('services.siskohat_sync.token', '');

        $season = HajjSeason::active();
        $this->assertNotNull($season, 'Active HajjSeason is required for test.');

        // 1. PELUNASAN (creates pilgrim + enrollment + payment)
        $this->postJson('/api/siskohat-sync/import-rows', [
            'source_type' => 'PELUNASAN',
            'file_name' => 'TEST_SISKOHAT_SYNC_PELUNASAN',
            'run_mitigation' => false,
            'rows' => [
                ['Nama Bank', 'Kode User', 'Cabang', 'No. Porsi', 'Nama', 'Tgl. Daftar', 'No. Rek', 'No. Telp', 'No. HP', 'Kabupaten', 'Setoran Awal', 'Tgl. Lunas', 'Status', 'Ex Bank', 'EMB', 'Ket. Lunas Tunda', 'Cadangan', 'Jenis Kelamin', 'Biaya BPIH', 'Jumlah Setoran Sebelumnya', 'Jumlah Pelunasan', 'Biaya Visa', 'Nilai Manfaat', 'Tanggal Lahir', 'Pendi', 'Pekerjaan', 'Nama Desa', 'Kode P'],
                ['BANK SYARIAH IND.', 'Z054S3', 'KC PASURUAN', '1998000001', 'TEST SYNC SATU', '13/12/2012', '100888111', '0', '081234567890', 'KOTA PASURUAN', '25.000.000,00', '22/12/2026', 'Sudah Melunasi', '-', 'SUB', '-', '', 'L', '58.146.279,00', '25.000.000,00', '29.723.516,00', '0', '3.422.763,00', '1970-05-15', 'S1', 'Swasta', 'BUGUL KIDUL', '67121'],
            ],
        ])->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('batch.total_rows', 1)
            ->assertJsonPath('batch.inserted_rows', 1);

        // 2. VERIFIKASI_VISA (Monitoring Dokumen)
        $this->postJson('/api/siskohat-sync/import-rows', [
            'source_type' => 'VERIFIKASI_VISA',
            'file_name' => 'TEST_SISKOHAT_SYNC_DOKUMEN',
            'run_mitigation' => false,
            'rows' => [
                ['No', 'Kode Porsi', 'Nama', 'NIK', 'Nomor Paspor', 'Status Lunas', 'Tgl Lunas', 'Tgl Paspor Expired', 'Paspor', 'Endorsement', 'Vaksin', 'KITAS', 'Dokumen Pendukung', 'Foto', 'Vaksinasi Covid19', 'Tanggal Verifikasi', 'Verifikasi', 'Petugas Verifikasi', 'Keterangan', 'Biovisa'],
                [1, '1998000001', 'TEST SYNC SATU', '3575031505700009', 'E8887776', 'L', '22/12/2026', '20/08/2031', 'Sudah', 'Sudah', 'Sudah', 'Belum', 'Sudah', 'Sudah', 'Belum', '22/12/2026', 'Terima', 'ADMIN', '-', 'Sudah'],
            ],
        ])->assertOk()
            ->assertJsonPath('batch.updated_rows', 1);

        // 3. ISTITHAAH
        $this->postJson('/api/siskohat-sync/import-rows', [
            'source_type' => 'ISTITHAAH',
            'file_name' => 'TEST_SISKOHAT_SYNC_ISTITHAAH',
            'run_mitigation' => false,
            'rows' => [
                ['Kode Porsi', 'Nama', 'Nama Ayah', 'Tanggal Daftar', 'Kabupaten', 'Propinsi', 'Bank', 'Istithaah'],
                ['1998000001', 'TEST SYNC SATU', 'AYAH', '13/12/2012', 'KOTA PASURUAN', 'JAWA TIMUR', 'BSI', 'MEMENUHI SYARAT ISTITHAAH KESEHATAN HAJI'],
            ],
        ])->assertOk()
            ->assertJsonPath('batch.updated_rows', 1);

        // 4. MUTASI (2-row header Antar Kab/Kota)
        $this->postJson('/api/siskohat-sync/import-rows', [
            'source_type' => 'MUTASI',
            'file_name' => 'TEST_SISKOHAT_SYNC_MUTASI',
            'sheet_name' => 'MUTASI KELUAR ANTAR KAB/KOTA',
            'run_mitigation' => false,
            'rows' => [
                ['KD Porsi', 'Nama', 'Awal', '', '', 'Tujuan', '', '', 'Cabang', 'Bank', 'Alasan', 'Tgl Input', 'No Surat', 'Tgl Surat'],
                ['', '', 'Kab', 'Provinsi', 'Embarkasi', 'Kab', 'Provinsi', 'Embarkasi', '', '', '', '', '', ''],
                ['1998000001', 'TEST SYNC SATU', 'KOTA PASURUAN', 'JAWA TIMUR', 'SUB', 'KOTA MALANG', 'JAWA TIMUR', 'SUB', 'KC PASURUAN', 'BSI', 'PINDAH DOMISILI', '22/12/2026', 'S-01/2026', '22/12/2026'],
            ],
        ])->assertOk()
            ->assertJsonPath('batch.inserted_rows', 1);

        // 5. PENGGABUNGAN
        $this->postJson('/api/siskohat-sync/import-rows', [
            'source_type' => 'PENGGABUNGAN',
            'file_name' => 'TEST_SISKOHAT_SYNC_PENGGABUNGAN',
            'run_mitigation' => false,
            'rows' => [
                ['NO', 'PROPINSI', 'KD_PORSI_AWAL', 'NAMA_PORSI_AWAL', 'UMUR', 'KABKOTA_PORSI_AWAL', 'ALAMAT_PORSI_AWAL', 'KD_PORSI_GABUNG', 'NAMA_PORSI_GABUNG', 'KABKOTA_PORSI_GABUNG', 'ALAMAT_PORSI_GABUNG', 'TGL_DAFTAR', 'JENIS_GABUNG', 'NO_SURAT', 'TGL_SURAT', 'PTGS_ENTRY', 'TGL_DIUSULKAN', 'STATUS_DOK'],
                [1, 'JAWA TIMUR', '1998000001', 'TEST SYNC SATU', 56, 'KOTA PASURUAN', 'JL. TEST', '1998000002', 'PASANGAN TEST', 'KOTA PASURUAN', 'JL. TEST', '2018-01-01', 'MAHRAM SUAMI/ISTRI', 'S-02/2026', '2026-12-22', 'OPERATOR', '2026-12-22', 'DIUSULKAN'],
            ],
        ])->assertOk()
            ->assertJsonPath('batch.inserted_rows', 1);

        // Verify database state
        $pilgrim = Pilgrim::where('no_porsi', '1998000001')->firstOrFail();
        $enrollment = PilgrimEnrollment::where('hajj_season_id', $season->id)->where('pilgrim_id', $pilgrim->id)->firstOrFail();

        $this->assertEquals('LUNAS', $enrollment->payment?->payment_status);
        $this->assertEquals('E8887776', $enrollment->document?->passport_no);
        $this->assertEquals('MEMENUHI', $enrollment->healthRecord?->istithaah_status);
        $this->assertTrue(PilgrimMutation::where('no_porsi', '1998000001')->exists());
        $this->assertTrue(MahramMerger::where('primary_no_porsi', '1998000001')->where('merged_no_porsi', '1998000002')->exists());
    }

    public function test_import_file_accepts_excel_export_from_siskohat(): void
    {
        config()->set('services.siskohat_sync.enabled', true);
        config()->set('services.siskohat_sync.token', '');

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray([
            ['PORSI', 'NAMA', 'STATUS', 'PROP ASAL', 'KAB ASAL', 'EMB ASAL', 'PROP TUJUAN', 'KAB TUJUAN', 'EMB TUJUAN', 'KAB TGL'],
            ['1998000002', 'TEST MUTASI PROV', 'APPROVAL PROVINSI', 'JAWA TIMUR', 'KOTA PASURUAN', 'SUB', 'DKI JAKARTA', 'JAKARTA SELATAN', 'JKG', '22/12/2026'],
        ]);

        $tmpFile = tempnam(sys_get_temp_dir(), 'siskohat_mutasi_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmpFile);

        try {
            $uploaded = new UploadedFile(
                $tmpFile,
                'TEST_SISKOHAT_SYNC_MUTASI_ANTAR_PROV.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $this->post('/api/siskohat-sync/import-file', [
                'source_type' => 'MUTASI',
                'sheet_name' => 'MUTASI ANTAR PROVINSI',
                'run_mitigation' => '0',
                'file' => $uploaded,
            ])->assertOk()
                ->assertJsonPath('ok', true)
                ->assertJsonPath('batch.inserted_rows', 1);

            $mutation = PilgrimMutation::where('no_porsi', '1998000002')->first();
            $this->assertNotNull($mutation);
            $this->assertEquals('DKI JAKARTA', $mutation->destination_province);
        } finally {
            @unlink($tmpFile);
        }
    }
}
