<?php

namespace Tests\Feature;

use App\Models\HajjSeason;
use App\Models\ImportAnomaly;
use App\Models\ImportBatch;
use App\Models\MahramMerger;
use App\Models\Pilgrim;
use App\Models\PilgrimEnrollment;
use App\Models\PilgrimMutation;
use App\Models\User;
use App\Services\Imports\ExcelImportRunnerService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class MultiSheetExcelImportTest extends TestCase
{
    private string $tempXlsxPath = '';

    protected function tearDown(): void
    {
        if ($this->tempXlsxPath && file_exists($this->tempXlsxPath)) {
            @unlink($this->tempXlsxPath);
        }

        // Clean up test-only records (prefix 1999...)
        $testPorsis = ['1999000001', '1999000002', '1999000003', '1999000004', '1999000005'];
        Pilgrim::withTrashed()->whereIn('no_porsi', $testPorsis)->forceDelete();
        MahramMerger::where('primary_no_porsi', '1999000001')->delete();
        PilgrimMutation::where('no_porsi', '1999000001')->delete();
        ImportBatch::where('file_name', 'like', 'test_multisheet_sim_mjh.xlsx%')->delete();

        parent::tearDown();
    }

    private function createMultiSheetWorkbook(): string
    {
        $spreadsheet = new Spreadsheet();

        // Sheet 1: REGULER (with 2 duplicate `Status` columns + duplicate No. Porsi + apostrophe NIK)
        $s1 = $spreadsheet->getActiveSheet();
        $s1->setTitle('Reguler_Estimasi');
        $s1->fromArray([
            ['No.', 'No. Porsi', 'Status', 'No. Spph', 'Tgl Daftar', 'Nama', 'Nama Ayah', 'JK', 'Pekerjaan', 'Pendidikan', 'Tempat Lahir', 'Tgl Lahir', 'Alamat', 'Desa', 'Kecamatan', 'Kode Pos', 'Kab / Kota', 'No. Tlp', 'No. HP', 'Bank', 'Cabang', 'Kode User', 'No. Rek', 'Jml Setoran', 'S. Aktif', 'S. Bayar', 'S. Haji', 'No. KTP', 'KBIHU', 'Status', 'Pelunasan', 'Status Istithaah', 'Paspor & Visa Bio', 'Upload Dokumen'],
            [1, '1999000001', 'Urut Porsi', '130499901', '13/12/2012', 'TEST JAMAAH SATU', 'AYAH SATU', 'L', 'Swasta', 'S1', 'PASURUAN', '15/05/1970', 'JL. PATIMURA NO.1', 'BUGUL KIDUL', 'BUGUL KIDUL', '67121', 'KOTA PASURUAN', '0', '081234567890', 'BANK SYARIAH IND.', 'KC PASURUAN SUDIRMAN', 'Z054S3', '100999111', '25.000.000,00', 'ACTIVE', 'CICIL', 'BELUM', "'3575031505700001", 'KBIHU ASSALAM', 'Berangkat', 'Belum Lunas', 'MEMENUHI SYARAT ISTITHAAH KESEHATAN HAJI', 'Belum Paspor', 'BEDA TGL LAHIR'],
            [2, '1999000001', 'Urut Porsi', '130499902', '13/12/2012', 'DUPLIKAT PORSI', 'AYAH DUP', 'P', 'Swasta', 'S1', 'PASURUAN', '10/01/1975', 'JL. TEST', 'TRAJENG', 'PANGGUNGREJO', '67132', 'KOTA PASURUAN', '0', '1', 'BANK SYARIAH IND.', 'KC PASURUAN SUDIRMAN', 'Z054S3', '100999222', '25.000.000,00', 'ACTIVE', 'CICIL', 'BELUM', "'3575015001750001", 'KBIHU ASSALAM', 'Berangkat', 'Belum Lunas', 'NaN', 'Belum Paspor', ''],
            [3, '1999000002', 'Lansia', '', '2016-10-11', 'TEST LANSIA DUA', 'AYAH DUA', 'P', 'Ibu Rumah Tangga', 'SD', 'PASURUAN', '11\\09\\1955', 'JL. MELATI 2', 'KEBONSARI', 'PANGGUNGREJO', '67114', 'KOTA PASURUAN', '0', '85700011223', 'BANK JATIM', 'CABANG PASURUAN', 'L023D7', '235099999', '25.000.000,00', 'ACTIVE', 'CICIL', 'BELUM', '3575025109550001', 'NON KBIHU', 'Berangkat', 'Belum Lunas', 'NaN', 'Belum Paspor', ''],
        ]);

        // Sheet 2: MONITORING (Indonesian dates + Alasan Tunda + Pelimpahan name mismatch on 1999000001)
        $s2 = $spreadsheet->createSheet();
        $s2->setTitle('Monitoring_Lapangan');
        $s2->fromArray([
            ['Paspor', 'JK', 'Pekerjaan', 'Nama', 'Nama Orangtua', 'No. Porsi', 'Tanggal Pengiriman', 'Status Terkirim', 'Tahun Berangkat', 'Koper', 'No KTP', 'Terakhir Diupdate', 'Tanggal Pengumpulan', 'No. HP', 'Tanggal Biovisa', 'Nama Desa', 'Kecamatan', 'Kode Pos', 'Tanggal Lunas', 'Tanggal Lahir', 'Tgl Daftar', 'Status', 'Alamat', 'KBIHU', 'No', 'Status Berangkat', 'No. Biovisa', 'Regu', 'Alasan Tunda', 'Nama Bank', 'Kloter', 'Lunas', 'Pendidikan', 'Rombongan', 'No. Paspor'],
            ['Sudah', 'L', 'SWASTA', 'TEST PELIMPAHAN NAMA', 'AYAH SATU', '1999000001', '', 'Belum', '2027', 'Sudah', '3575031505700001', '', '2026-09-10', '81234567890', '2026-09-10', 'BUGUL KIDUL', 'BUGUL KIDUL', '67121', '', '15 Mei 1970', '13 Desember 2012', 'Urut Porsi', 'JL. PATIMURA NO.1', 'KBIHU ASSALAM', '901', 'Berangkat', '40999111', '1', '', 'BANK SYARIAH IND.', 'SUB-12', '', 'S1', '2', 'X 9998881'],
        ]);

        // Sheet 3: PELUNASAN BPIH
        $s3 = $spreadsheet->createSheet();
        $s3->setTitle('Pelunasan_BPIH');
        $s3->fromArray([
            ['Nama Bank', 'Kode User', 'Cabang', 'No. Porsi', 'Nama', 'Tgl. Daftar', 'No. Rek', 'No. Telp', 'No. HP', 'Kabupaten', 'Setoran Awal', 'Tgl. Lunas', 'Status', 'Ex Bank', 'EMB', 'Ket. Lunas Tunda', 'Cadangan', 'Jenis Kelamin', 'Biaya BPIH', 'Jumlah Setoran Sebelumnya', 'Jumlah Pelunasan', 'Biaya Visa', 'Nilai Manfaat', 'Tanggal Lahir', 'Pendi', 'Pekerjaan', 'Status Haji', 'Nama Desa', 'Kode P'],
            ['BANK SYARIAH IND.', 'Z054S3', 'KC PASURUAN SUDIRMAN', '1999000001', 'TEST JAMAAH SATU', '13/12/2012', '100999111', '0', '81234567890', 'KOTA PASURUAN', '25.000.000,00', '19/11/2026', 'Sudah Melunasi', '-', 'SUB', '-', '', 'L', '58.146.279,00', '25.000.000,00', '29.723.516,00', ',00', '3.422.763,00', '1970-05-15', 'S1', 'Swasta', 'Belum', 'BUGUL KIDUL', '67121'],
        ]);

        // Sheet 4: CADANGAN (with invalid text NIK + WAFAT in KBIHU column)
        $s4 = $spreadsheet->createSheet();
        $s4->setTitle('Cadangan_1448');
        $s4->fromArray([
            ['TAHUN', 'NO', 'KATEGORI', 'NO PORSI', 'NAMA JEMAAH', 'NAMA AYAH', 'TEMPAT LAHIR', 'TGL LAHIR', 'USIA', 'KODE PROV', 'PROVINSI', 'KODE KAB', 'KABUPATEN/KOTA', 'KODE POS', 'KELURAHAN', 'KECAMATAN', 'STATUS BAYAR', 'JENIS KELAMIN', 'TGL DAFTAR', 'TGL LUNAS', 'KODE BANK', 'NAMA BANK', 'NO REK', 'CABANG BANK', 'KODE PEKERJAAN', 'PEKERJAAN', 'KODE PENDIDIKAN', 'PENDIDIKAN', 'ESTIMASI THN BRKT', 'EMBARKASI', 'RT', 'RW', 'STATUS JEMAAH', 'ALAMAT', 'NAMA PASPOR', 'NO PASPOR', 'GOL DARAH', 'NIK', 'TGL PELIMPAHAN', 'NO HP', 'STATUS', 'KBIHU', 'DOKUMEN VISA & PASPOR'],
            [1448, 1, 'CADANGAN', '1999000003', 'TEST CADANGAN WAFAT', 'AYAH TIGA', 'PASURUAN', '1950-01-01', 76, '1300', 'JAWA TIMUR', '1304', 'KOTA PASURUAN', '67135', 'KARANGKETUG', 'GADINGREJO', 'C', 'L', '2013-02-01', '1900-01-01', '451', 'BANK SYARIAH IND.', '100999333', 'Z054S3', '5', 'SWASTA', '1', 'SD', 2028, 'SUB', '01', '02', 'B', 'JL. TEST 3', '', '0', 'O', 'TEST CADANGAN WAFAT', '', '', 'TUNDA', 'WAFAT', 'Belum Paspor'],
        ]);

        // Sheet 5: ISTITHAAH
        $s5 = $spreadsheet->createSheet();
        $s5->setTitle('Istithaah_Siskohatkes');
        $s5->fromArray([
            ['Kode Porsi', 'Nama', 'Nama Ayah', 'Tanggal Daftar', 'Kabupaten', 'Propinsi', 'Bank', 'Istithaah'],
            ['1999000002', 'TEST LANSIA DUA', 'AYAH DUA', '11/10/2016', 'KOTA PASURUAN', 'JAWA TIMUR', 'BANK JATIM', 'TIDAK MEMENUHI SYARAT ISTITHAAH KESEHATAN HAJI'],
        ]);

        // Sheet 6: VERIFIKASI VISA
        $s6 = $spreadsheet->createSheet();
        $s6->setTitle('Verifikasi_Visa_Paspor');
        $s6->fromArray([
            ['No', 'Kode Porsi', 'Nama', 'NIK', 'Nomor Paspor', 'Tanggal Lahir', 'Umur', 'Status Lunas', 'Tgl Lunas', 'Tgl Paspor Expired', 'Propinsi', 'Kabupaten', 'Paspor', 'Endorsement', 'Pelunasan', 'Vaksin', 'KITAS', 'Dokumen Pendukung', 'Foto', 'Vaksinasi Covid19', 'Tanggal Verifikasi', 'Verifikasi', 'Petugas Verifikasi', 'Keterangan', 'Biovisa'],
            [1, '1999000001', 'TEST JAMAAH SATU', '3575031505700001', 'X9998881', '15/05/1970', 56, 'L', '19/11/2026', '20/08/2031', 'JAWA TIMUR', 'KOTA PASURUAN', 'Sudah', 'Sudah', 'Belum', 'Belum', 'Belum', 'Belum', 'Sudah', 'Belum', '03/12/2026', 'Tolak', 'HESTY', 'Foto terpotong', 'Sudah'],
        ]);

        // Sheet 7: PENGGABUNGAN MAHRAM
        $s7 = $spreadsheet->createSheet();
        $s7->setTitle('Penggabungan_Mahram');
        $s7->fromArray([
            ['NO', 'PROPINSI', 'KD_PORSI_AWAL', 'NAMA_PORSI_AWAL', 'UMUR', 'KABKOTA_PORSI_AWAL', 'ALAMAT_PORSI_AWAL', 'KD_PORSI_GABUNG', 'NAMA_PORSI_GABUNG', 'KABKOTA_PORSI_GABUNG', 'ALAMAT_PORSI_GABUNG', 'TGL_DAFTAR', 'JENIS_GABUNG', 'NO_SURAT', 'TGL_SURAT', 'PTGS_ENTRY', 'TGL_DIUSULKAN', 'STATUS_DOK', 'TGL_DISETUJI', 'APPROVE_USER', 'TGL_TOLAK', 'TOLAK_USER', 'KET', 'DOKUMEN', 'FOTO AWAL', 'FOTO GABUNG'],
            [1, 'JAWA TIMUR', '1999000001', 'TEST JAMAAH SATU', 56, 'KOTA PASURUAN', 'JL. PATIMURA NO.1', '1999000004', 'PASANGAN SATU', 'KOTA PASURUAN', 'JL. PATIMURA NO.1', '2019-01-01', 'MAHRAM SUAMI/ISTRI', 'S-999/KK.16.09/2026', '2026-12-01', 'ALI', '2026-12-02', 'DIUSULKAN', '-', '-', '-', '-', '-', 'Download', 'Download', 'Download'],
        ]);

        // Sheet 8: MUTASI (with duplicate `Kab` and `Provinsi` headers)
        $s8 = $spreadsheet->createSheet();
        $s8->setTitle('Mutasi_Domisili');
        $s8->fromArray([
            ['KD Porsi', 'Nama', 'Kab', 'Provinsi', 'Embarkasi awal', 'Kab', 'Provinsi', 'Tujuan Embarkasi', 'Cabang', 'Bank', 'Alasan', 'Tgl Input', 'No Surat', 'Tgl Surat'],
            ['1999000001', 'TEST JAMAAH SATU', 'KOTA PASURUAN', 'JAWA TIMUR', 'SUB', 'KOTA SURABAYA', 'JAWA TIMUR', 'SUB', 'KC PASURUAN SUDIRMAN', 'BANK SYARIAH IND.', 'PINDAH DOMISILI', '02/12/2026', 'S-888/KK.16.09/2026', '02/12/2026'],
        ]);

        $path = storage_path('app/test_multisheet_sim_mjh.xlsx');
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }

    public function test_multisheet_excel_workbook_dry_run_and_commit_with_reconciliation(): void
    {
        $this->tempXlsxPath = $this->createMultiSheetWorkbook();
        $runner = app(ExcelImportRunnerService::class);
        $season = HajjSeason::active();
        $admin = User::where('email', 'admin@kemenhaj-pasuruan.go.id')->firstOrFail();

        // 1. Auto-detect all 8 sheets & guess source types
        $sheets = $runner->listSheetNames($this->tempXlsxPath);
        $this->assertCount(8, $sheets);

        $mappings = [];
        foreach ($sheets as $sheetName) {
            $guessed = $runner->guessSourceType($sheetName);
            $this->assertNotNull($guessed, "Gagal menebak tipe sheet: {$sheetName}");
            $mappings[] = ['sheet_index' => $sheetName, 'source_type' => $guessed];
        }

        // 2. Dry-Run Preview should NOT insert pilgrims into DB
        $previewBatches = $runner->runWorkbook(
            $this->tempXlsxPath,
            'test_multisheet_sim_mjh.xlsx',
            $season->id,
            $mappings,
            $admin->id,
            overwriteIdentity: false,
            dryRun: true
        );
        $this->assertCount(8, $previewBatches);
        $this->assertNull(Pilgrim::where('no_porsi', '1999000001')->first());

        // 3. Commit full 8-sheet workbook
        $commitBatches = $runner->runWorkbook(
            $this->tempXlsxPath,
            'test_multisheet_sim_mjh.xlsx',
            $season->id,
            $mappings,
            $admin->id,
            overwriteIdentity: false,
            dryRun: false
        );
        $this->assertCount(8, $commitBatches);

        // Verify Pilgrim 1999000001 (merged across Reguler + Monitoring + Pelunasan + Verifikasi Visa)
        $p1 = Pilgrim::where('no_porsi', '1999000001')->firstOrFail();
        $this->assertEquals('3575031505700001', $p1->nik);
        $this->assertTrue($p1->nik_is_valid);
        $this->assertEquals('TEST JAMAAH SATU', $p1->full_name); // Preserved old name because overwriteIdentity = false

        $e1 = PilgrimEnrollment::with(['payment', 'document', 'mitigationCases'])
            ->where('pilgrim_id', $p1->id)
            ->firstOrFail();
        $this->assertEquals('BERANGKAT', $e1->departure_status);
        $this->assertEquals('SUB-12', $e1->kloter);
        $this->assertEquals('LUNAS', $e1->payment->payment_status);
        $this->assertEquals(29723516.00, (float) $e1->payment->repayment_amount);
        $this->assertEquals('TOLAK', $e1->document->verification_status);
        $this->assertEquals('Foto terpotong', $e1->document->verification_note);
        $this->assertTrue($e1->mitigationCases->where('rule_code', 'MIT-DOK-01')->isNotEmpty());

        // Verify Pilgrim 1999000002 (Lansia + Tidak Memenuhi Istithaah -> MIT-KES-01 CRITICAL)
        $p2 = Pilgrim::where('no_porsi', '1999000002')->firstOrFail();
        $e2 = PilgrimEnrollment::with(['healthRecord', 'mitigationCases'])->where('pilgrim_id', $p2->id)->firstOrFail();
        $this->assertEquals('LANSIA', $e2->quota_category);
        $this->assertEquals('TIDAK_MEMENUHI', $e2->healthRecord->istithaah_status);
        $this->assertTrue($e2->mitigationCases->where('rule_code', 'MIT-KES-01')->isNotEmpty());

        // Verify Pilgrim 1999000003 (Cadangan + WAFAT in KBIHU + Invalid text NIK)
        $p3 = Pilgrim::where('no_porsi', '1999000003')->firstOrFail();
        $this->assertFalse($p3->nik_is_valid);
        $e3 = PilgrimEnrollment::where('pilgrim_id', $p3->id)->firstOrFail();
        $this->assertEquals('CADANGAN', $e3->quota_category);
        $this->assertEquals('WAFAT', $e3->departure_status);

        // Verify Mahram Merger & Mutasi (including duplicate Kab origin/destination)
        $this->assertDatabaseHas('mahram_mergers', [
            'primary_no_porsi' => '1999000001',
            'merged_no_porsi' => '1999000004',
            'merger_type' => 'MAHRAM_SUAMI_ISTRI',
        ]);
        $this->assertDatabaseHas('pilgrim_mutations', [
            'no_porsi' => '1999000001',
            'origin_city' => 'KOTA PASURUAN',
            'destination_city' => 'KOTA SURABAYA',
        ]);

        // Verify Anomalies logged cleanly (DUPLICATE_PORSI, NAME_MISMATCH_PELIMPAHAN, INVALID_NIK)
        $batchIds = collect($commitBatches)->pluck('id');
        $this->assertTrue(ImportAnomaly::whereIn('import_batch_id', $batchIds)->where('anomaly_type', 'DUPLICATE_PORSI')->exists());
        $this->assertTrue(ImportAnomaly::whereIn('import_batch_id', $batchIds)->where('anomaly_type', 'NAME_MISMATCH_PELIMPAHAN')->exists());
        $this->assertTrue(ImportAnomaly::whereIn('import_batch_id', $batchIds)->where('anomaly_type', 'INVALID_NIK')->exists());

        // Verify Filament Wizard & Import Batch UI render HTTP 200 for Admin
        $this->actingAs($admin)->get('/admin/import-reconciliation-page')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/import-batches')->assertStatus(200);
        $this->actingAs($admin)->get("/admin/import-batches/{$commitBatches[0]->id}")->assertStatus(200);
    }

    public function test_kbihu_user_cannot_access_import_wizard(): void
    {
        $kbihuUser = User::where('email', 'admin.assalam@kbihu.test')->firstOrFail();
        $this->actingAs($kbihuUser)->get('/admin/import-reconciliation-page')->assertStatus(403);
        $this->actingAs($kbihuUser)->get('/admin/import-batches')->assertStatus(403);
    }
}
