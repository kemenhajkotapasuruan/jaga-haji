<?php

namespace Tests\Feature;

use App\Models\FamilyGroup;
use App\Models\HajjSeason;
use App\Models\ImportBatch;
use App\Models\ImportColumnPreset;
use App\Models\Kloter;
use App\Models\MitigationCase;
use App\Models\MitigationRule;
use App\Models\OperationalTag;
use App\Models\Pilgrim;
use App\Models\PilgrimEnrollment;
use App\Models\PilgrimFile;
use App\Models\Subdistrict;
use App\Models\User;
use App\Models\WhatsappBroadcastLog;
use App\Services\Imports\ExcelImportRunnerService;
use App\Services\Mitigation\MitigationEngineService;
use App\Services\Notification\WhatsappGatewayService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AdvancedFeaturesTest extends TestCase
{
    public function test_feature_1_dynamic_mitigation_rules_control_engine(): void
    {
        $admin = User::where('email', 'admin@kemenhaj-pasuruan.go.id')->firstOrFail();
        $this->actingAs($admin)->get('/admin/mitigation-rules')->assertStatus(200);
        $this->assertGreaterThanOrEqual(17, MitigationRule::count());

        // Deactivate MIT-KES-01 temporarily and verify engine resolves/skips it
        $rule = MitigationRule::where('rule_code', 'MIT-KES-01')->firstOrFail();
        $enr = PilgrimEnrollment::whereHas('healthRecord', fn ($q) => $q->where('istithaah_status', 'TIDAK_MEMENUHI'))
            ->where('departure_status', 'BERANGKAT')
            ->firstOrFail();

        $engine = app(MitigationEngineService::class);
        $rule->update(['is_active' => false]);
        $engine->clearRulesCache();
        $engine->evaluateEnrollment($enr);

        $this->assertFalse(
            MitigationCase::where('enrollment_id', $enr->id)
                ->where('rule_code', 'MIT-KES-01')
                ->whereIn('status', ['OPEN', 'IN_PROGRESS'])
                ->exists()
        );

        // Restore rule
        $rule->update(['is_active' => true]);
        $engine->clearRulesCache();
        $engine->evaluateEnrollment($enr);

        $this->assertTrue(
            MitigationCase::where('enrollment_id', $enr->id)
                ->where('rule_code', 'MIT-KES-01')
                ->where('status', 'OPEN')
                ->exists()
        );
    }

    public function test_feature_2_dynamic_column_preset_maps_custom_excel_headers(): void
    {
        $admin = User::where('email', 'admin@kemenhaj-pasuruan.go.id')->firstOrFail();
        $this->actingAs($admin)->get('/admin/import-column-presets')->assertStatus(200);

        $preset = ImportColumnPreset::create([
            'name' => 'Test Custom Header Preset',
            'source_type' => 'ISTITHAAH',
            'column_map' => [
                'kode_porsi' => 'NOMOR_PORSI_BARU',
                'nama' => 'NAMA_LENGKAP_BARU',
                'istithaah' => 'HASIL_KESEHATAN_BARU',
            ],
        ]);

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray([
            ['NOMOR_PORSI_BARU', 'NAMA_LENGKAP_BARU', 'HASIL_KESEHATAN_BARU'],
            ['1300578259', 'YULMINA', 'MEMENUHI SYARAT ISTITHAAH KESEHATAN HAJI DENGAN PENDAMPINGAN'],
        ]);
        $path = storage_path('app/test_preset_custom.xlsx');
        (new Xlsx($spreadsheet))->save($path);

        try {
            $batches = app(ExcelImportRunnerService::class)->runWorkbook(
                $path,
                'test_preset_custom.xlsx',
                HajjSeason::active()->id,
                [['sheet_index' => 0, 'source_type' => 'ISTITHAAH', 'preset_id' => $preset->id]],
                $admin->id,
                dryRun: true
            );
            $this->assertEquals(1, $batches[0]->total_rows);
            $this->assertEquals(1, $batches[0]->updated_rows);
        } finally {
            @unlink($path);
            ImportBatch::where('file_name', 'like', 'test_preset_custom.xlsx%')->delete();
            $preset->delete();
        }
    }

    public function test_feature_3_and_4_operational_tags_and_360_pilgrim_profile(): void
    {
        $admin = User::where('email', 'admin@kemenhaj-pasuruan.go.id')->firstOrFail();
        $this->actingAs($admin)->get('/admin/operational-tags')->assertStatus(200);
        $this->assertGreaterThanOrEqual(6, OperationalTag::count());

        $pilgrim = Pilgrim::where('no_porsi', '1300708575')->firstOrFail();
        $this->actingAs($admin)->get('/admin/pilgrims')->assertStatus(200);
        $this->actingAs($admin)->get("/admin/pilgrims/{$pilgrim->id}")->assertStatus(200);
    }

    public function test_feature_5_family_grouping_triggers_mit_kel_01_rule(): void
    {
        $admin = User::where('email', 'admin@kemenhaj-pasuruan.go.id')->firstOrFail();
        $this->actingAs($admin)->get('/admin/family-groups')->assertStatus(200);

        $pReady = Pilgrim::where('no_porsi', '1300617284')->firstOrFail(); // Berangkat + Lunas
        $pBlocked = Pilgrim::where('no_porsi', '1300703269')->firstOrFail(); // Tidak Memenuhi Istithaah

        $group = FamilyGroup::create([
            'group_code' => 'KEL-TEST-99',
            'name' => 'Keluarga Uji Pasangan',
        ]);

        try {
            $pReady->update(['family_group_id' => $group->id, 'family_role' => 'KEPALA_KELUARGA']);
            $pBlocked->update(['family_group_id' => $group->id, 'family_role' => 'PASANGAN']);

            $enrReady = PilgrimEnrollment::where('pilgrim_id', $pReady->id)->firstOrFail();
            app(MitigationEngineService::class)->evaluateEnrollment($enrReady);

            $this->assertTrue(
                MitigationCase::where('enrollment_id', $enrReady->id)
                    ->where('rule_code', 'MIT-KEL-01')
                    ->where('status', 'OPEN')
                    ->exists()
            );
        } finally {
            $pReady->update(['family_group_id' => null, 'family_role' => null]);
            $pBlocked->update(['family_group_id' => null, 'family_role' => null]);
            MitigationCase::where('rule_code', 'MIT-KEL-01')->delete();
            $group->delete();
        }
    }

    public function test_feature_6_private_document_vault_requires_signed_url(): void
    {
        $admin = User::where('email', 'admin@kemenhaj-pasuruan.go.id')->firstOrFail();
        $pilgrim = Pilgrim::where('no_porsi', '1300578259')->firstOrFail();

        $relPath = 'private/vault/test_ktp_sample.txt';
        Storage::disk('local')->put($relPath, 'DOKUMEN PRIVAT TEST');

        $file = PilgrimFile::create([
            'pilgrim_id' => $pilgrim->id,
            'document_type' => 'KTP',
            'title' => 'Test KTP Privat',
            'file_path' => $relPath,
            'uploaded_by' => $admin->id,
        ]);

        try {
            // Unsigned request must be rejected (403)
            $this->actingAs($admin)->get("/private/files/{$file->id}")->assertStatus(403);

            // Signed URL must succeed (200)
            $signedUrl = URL::temporarySignedRoute('private.files.show', now()->addMinutes(5), ['file' => $file->id]);
            $this->actingAs($admin)->get($signedUrl)->assertStatus(200);
        } finally {
            $file->delete();
            Storage::disk('local')->delete($relPath);
        }
    }

    public function test_feature_7_kloterisasi_and_kloter_manifest_exports(): void
    {
        $admin = User::where('email', 'admin@kemenhaj-pasuruan.go.id')->firstOrFail();
        $kloter = Kloter::where('code', 'SUB-12')->firstOrFail();

        $this->actingAs($admin)->get('/admin/kloters')->assertStatus(200);
        $this->actingAs($admin)->get("/admin/kloters/{$kloter->id}/edit")->assertStatus(200);

        $excel = $this->actingAs($admin)->get("/reports/kloter/{$kloter->id}/excel");
        $excel->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $excel->headers->get('content-type'));

        $pdf = $this->actingAs($admin)->get("/reports/kloter/{$kloter->id}/pdf");
        $pdf->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
    }

    public function test_feature_8_gis_map_renders_with_34_subdistrict_coordinates(): void
    {
        $admin = User::where('email', 'admin@kemenhaj-pasuruan.go.id')->firstOrFail();
        $this->assertEquals(34, Subdistrict::whereNotNull('latitude')->whereNotNull('longitude')->count());
        $this->actingAs($admin)->get('/admin/regional-map-page')
            ->assertStatus(200)
            ->assertSee('pasuruan-gis-map');
    }

    public function test_feature_9_whatsapp_broadcast_and_scheduler_command(): void
    {
        $admin = User::where('email', 'admin@kemenhaj-pasuruan.go.id')->firstOrFail();
        $this->actingAs($admin)->get('/admin/whatsapp-broadcast-page')->assertStatus(200);

        $count = app(WhatsappGatewayService::class)->broadcastBySegment('MITIGASI_KRITIS', HajjSeason::active()->id, null, $admin->id);
        $this->assertGreaterThan(0, $count);
        $this->assertGreaterThan(0, WhatsappBroadcastLog::where('status', 'SIMULATED')->count());

        $this->artisan('sim:send-reminders --force')->assertSuccessful();

        // Clean up simulated test logs
        WhatsappBroadcastLog::where('status', 'SIMULATED')->delete();
    }

    public function test_feature_10_public_self_service_portal_verifies_identity_and_hides_nik(): void
    {
        $this->get('/cek-status')->assertStatus(200);

        // Wrong birth date should fail verification
        $this->post('/cek-status', [
            'no_porsi' => '1300578259',
            'birth_date' => '1999-01-01',
        ])->assertSessionHasErrors('no_porsi');

        // Correct No. Porsi + Birth Date shows progress WITHOUT exposing NIK
        $response = $this->post('/cek-status', [
            'no_porsi' => '1300578259',
            'birth_date' => '1974-03-10',
        ]);
        $response->assertStatus(200)
            ->assertSee('YULMINA')
            ->assertSee('LUNAS')
            ->assertDontSee('3575035003740002');
    }

    public function test_mitigation_case_edit_page_renders_cleanly(): void
    {
        $admin = User::where('email', 'admin@kemenhaj-pasuruan.go.id')->firstOrFail();
        $case = MitigationCase::firstOrFail();

        $this->actingAs($admin)
            ->get("/admin/mitigation-cases/{$case->id}/edit")
            ->assertStatus(200);
    }
}
