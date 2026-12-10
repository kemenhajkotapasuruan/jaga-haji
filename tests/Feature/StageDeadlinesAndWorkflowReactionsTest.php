<?php

namespace Tests\Feature;

use App\Models\FamilyGroup;
use App\Models\HajjSeason;
use App\Models\Kloter;
use App\Models\MahramMerger;
use App\Models\MitigationCase;
use App\Models\MitigationRule;
use App\Models\Pilgrim;
use App\Models\PilgrimEnrollment;
use App\Models\PilgrimMutation;
use App\Models\User;
use App\Services\Mitigation\MitigationEngineService;
use App\Services\Workflow\MahramWorkflowService;
use App\Services\Workflow\MutationWorkflowService;
use Tests\TestCase;

class StageDeadlinesAndWorkflowReactionsTest extends TestCase
{
    public function test_four_deadlines_and_17_rules_are_configured_and_visible_on_dashboard_and_landing(): void
    {
        $season = HajjSeason::active();
        $this->assertNotNull($season);
        $this->assertEquals('2026-12-10', $season->stage1_deadline?->format('Y-m-d'));
        $this->assertEquals('2026-12-20', $season->stage2_doc_deadline?->format('Y-m-d'));
        $this->assertEquals('2026-12-31', $season->final_deadline?->format('Y-m-d'));
        $this->assertEquals('2027-01-10', $season->mutation_deadline?->format('Y-m-d'));
        $this->assertGreaterThanOrEqual(17, MitigationRule::count());

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Batas Pelunasan &amp; Dokumen Tahap I', false)
            ->assertSee('Batas Input Dokumen Tahap II')
            ->assertSee('Batas Akhir Mutlak (Tahap I &amp; II)', false)
            ->assertSee('Batas Akhir Proses Mutasi');

        $admin = User::where('email', 'admin@kemenhaj-pasuruan.go.id')->firstOrFail();
        $this->actingAs($admin)
            ->get('/admin')
            ->assertStatus(200)
            ->assertSee('Batas Tahap I (10 Des 2026)')
            ->assertSee('Dokumen Tahap II (20 Des 2026)');
    }

    public function test_stage1_deadline_and_system_failure_escalation_to_stage2(): void
    {
        Pilgrim::withTrashed()->where('no_porsi', '1399900001')->forceDelete();
        $season = HajjSeason::active();
        $pilgrim = Pilgrim::create([
            'no_porsi' => '1399900001',
            'full_name' => 'JAMAAH UJI TAHAP SATU',
            'gender' => 'L',
        ]);
        $enrollment = PilgrimEnrollment::create([
            'hajj_season_id' => $season->id,
            'pilgrim_id' => $pilgrim->id,
            'quota_category' => 'URUT_PORSI',
            'repayment_stage' => 'TAHAP_1',
            'departure_status' => 'BERANGKAT',
        ]);

        try {
            $engine = app(MitigationEngineService::class);
            $engine->evaluateEnrollment($enrollment);

            // Today is 2026-12-05 (H-5 before 2026-12-10), so MIT-THP1-01 MUST trigger!
            $this->assertTrue(
                MitigationCase::where('enrollment_id', $enrollment->id)
                    ->where('rule_code', 'MIT-THP1-01')
                    ->where('status', 'OPEN')
                    ->exists()
            );

            // Escalate as Gagal Sistem -> moves to Tahap II & triggers MIT-SIS-01 + MIT-THP2-01
            $enrollment->update([
                'repayment_stage' => 'TAHAP_2',
                'stage2_reason' => 'GAGAL_SISTEM',
                'is_system_failure' => true,
                'system_failure_note' => 'Gangguan sistem BPS Tahap I',
            ]);
            $engine->evaluateEnrollment($enrollment->fresh());

            $this->assertTrue(
                MitigationCase::where('enrollment_id', $enrollment->id)
                    ->where('rule_code', 'MIT-SIS-01')
                    ->where('status', 'OPEN')
                    ->exists()
            );
            $this->assertTrue(
                MitigationCase::where('enrollment_id', $enrollment->id)
                    ->where('rule_code', 'MIT-THP2-01')
                    ->where('status', 'OPEN')
                    ->exists()
            );
        } finally {
            $enrollment->delete();
            $pilgrim->forceDelete();
        }
    }

    public function test_mutasi_keluar_and_mutasi_masuk_reactions(): void
    {
        Pilgrim::withTrashed()->whereIn('no_porsi', ['1399900002', '1399900003'])->forceDelete();
        $season = HajjSeason::active();
        $kloter = Kloter::first();
        $workflow = app(MutationWorkflowService::class);

        // 1. Test MUTASI KELUAR
        $pOut = Pilgrim::create([
            'no_porsi' => '1399900002',
            'full_name' => 'JAMAAH UJI MUTASI KELUAR',
            'gender' => 'P',
            'city_name' => 'KOTA PASURUAN',
        ]);
        $eOut = PilgrimEnrollment::create([
            'hajj_season_id' => $season->id,
            'pilgrim_id' => $pOut->id,
            'quota_category' => 'URUT_PORSI',
            'departure_status' => 'BERANGKAT',
            'kloter_id' => $kloter?->id,
            'kloter' => $kloter?->code ?? 'SUB-12',
            'rombongan' => '1',
            'regu' => '1',
        ]);

        $mOut = PilgrimMutation::create([
            'hajj_season_id' => $season->id,
            'no_porsi' => '1399900002',
            'pilgrim_name' => 'JAMAAH UJI MUTASI KELUAR',
            'origin_city' => 'KOTA PASURUAN',
            'destination_city' => 'KOTA SURABAYA',
            'reason' => 'PINDAH DOMISILI',
            'letter_no' => 'S-TEST-OUT/2026',
            'status' => 'DIAJUKAN',
        ]);

        // 2. Test MUTASI MASUK (pilgrim doesn't exist yet in Kota Pasuruan!)
        $mIn = PilgrimMutation::create([
            'hajj_season_id' => $season->id,
            'no_porsi' => '1399900003',
            'pilgrim_name' => 'JAMAAH UJI MUTASI MASUK',
            'origin_city' => 'KAB. PASURUAN',
            'destination_city' => 'KOTA PASURUAN',
            'reason' => 'PINDAH DOMISILI',
            'letter_no' => 'S-TEST-IN/2026',
            'status' => 'DIAJUKAN',
        ]);

        try {
            $activeBefore = PilgrimEnrollment::where('hajj_season_id', $season->id)->activeDeparting()->count();

            // While DIAJUKAN: Mutasi Keluar IMMEDIATELY excludes pilgrim from active departing count & opens MIT-MUT-01
            $workflow->syncMutation($mOut);
            $this->assertEquals('KELUAR', $mOut->fresh()->direction);
            $this->assertEquals('MUTASI_KELUAR', $eOut->fresh()->departure_status);
            $this->assertEquals('MUTASI_KELUAR_PROSES', $eOut->fresh()->mutation_status);
            $this->assertEquals($activeBefore - 1, PilgrimEnrollment::where('hajj_season_id', $season->id)->activeDeparting()->count());
            $this->assertTrue(
                MitigationCase::where('enrollment_id', $eOut->id)
                    ->where('rule_code', 'MIT-MUT-01')
                    ->where('status', 'OPEN')
                    ->exists()
            );

            // When SELESAI: status stays MUTASI_KELUAR, Kloter detached, local tickets RESOLVED
            $mOut->update(['status' => 'SELESAI']);
            $workflow->syncMutation($mOut->fresh());
            $eOut->refresh();
            $this->assertEquals('MUTASI_KELUAR', $eOut->departure_status);
            $this->assertEquals('MUTASI_KELUAR_SELESAI', $eOut->mutation_status);
            $this->assertNull($eOut->kloter_id);
            $this->assertNull($eOut->kloter);
            $this->assertEquals(0, $eOut->openMitigationCases()->count());

            // Mutasi Masuk: auto-creates Pilgrim & Enrollment AND immediately counts in activeDeparting()
            $activeBeforeIn = PilgrimEnrollment::where('hajj_season_id', $season->id)->activeDeparting()->count();
            $workflow->syncMutation($mIn);
            $this->assertEquals('MASUK', $mIn->fresh()->direction);
            $pIn = Pilgrim::where('no_porsi', '1399900003')->first();
            $this->assertNotNull($pIn);
            $eIn = PilgrimEnrollment::where('hajj_season_id', $season->id)->where('pilgrim_id', $pIn->id)->first();
            $this->assertNotNull($eIn);
            $this->assertEquals('BERANGKAT', $eIn->departure_status);
            $this->assertEquals('MUTASI_MASUK_PROSES', $eIn->mutation_status);
            $this->assertEquals($activeBeforeIn + 1, PilgrimEnrollment::where('hajj_season_id', $season->id)->activeDeparting()->count());

            // When Mutasi Masuk SELESAI: remains BERANGKAT & city KOTA PASURUAN
            $mIn->update(['status' => 'SELESAI']);
            $workflow->syncMutation($mIn->fresh());
            $this->assertEquals('BERANGKAT', $eIn->fresh()->departure_status);
            $this->assertEquals('MUTASI_MASUK_SELESAI', $eIn->fresh()->mutation_status);
            $this->assertEquals('KOTA PASURUAN', $pIn->fresh()->city_name);
        } finally {
            $mOut->delete();
            $mIn->delete();
            $eOut->delete();
            $pOut->forceDelete();
            Pilgrim::withTrashed()->where('no_porsi', '1399900003')->forceDelete();
        }
    }

    public function test_penggabungan_mahram_and_pendampingan_lansia_reactions(): void
    {
        $season = HajjSeason::active();
        $workflow = app(MahramWorkflowService::class);

        $pPrimary = Pilgrim::create([
            'no_porsi' => '1399900010',
            'full_name' => 'LANSIA PORSI AWAL UJI',
            'gender' => 'P',
            'birth_date' => '1950-05-01',
            'city_name' => 'KOTA PASURUAN',
        ]);
        $ePrimary = PilgrimEnrollment::create([
            'hajj_season_id' => $season->id,
            'pilgrim_id' => $pPrimary->id,
            'quota_category' => 'LANSIA',
            'repayment_stage' => 'TAHAP_1',
            'departure_status' => 'BERANGKAT',
        ]);

        $merger = MahramMerger::create([
            'hajj_season_id' => $season->id,
            'primary_no_porsi' => '1399900010',
            'primary_name' => 'LANSIA PORSI AWAL UJI',
            'primary_city' => 'KOTA PASURUAN',
            'merged_no_porsi' => '1399900011',
            'merged_name' => 'ANAK PENDAMPING UJI',
            'merged_city' => 'KAB. PASURUAN',
            'merger_type' => 'LANSIA_ANAK_KANDUNG',
            'letter_no' => 'S-TEST-MHR/2026',
            'status' => 'DIUSULKAN',
        ]);

        $groupId = null;

        try {
            $res = $workflow->syncMerger($merger);
            $this->assertTrue($res['is_cross_city']);
            $this->assertEquals('PENDAMPING_LANSIA', $res['stage2_reason']);

            $pMerged = Pilgrim::where('no_porsi', '1399900011')->first();
            $this->assertNotNull($pMerged);

            // Both linked into 1 FamilyGroup
            $pPrimary->refresh();
            $this->assertNotNull($pPrimary->family_group_id);
            $this->assertEquals($pPrimary->family_group_id, $pMerged->family_group_id);
            $groupId = $pPrimary->family_group_id;

            // Merged pilgrim placed in Tahap II (PENDAMPING_LANSIA)
            $eMerged = PilgrimEnrollment::where('hajj_season_id', $season->id)->where('pilgrim_id', $pMerged->id)->first();
            $this->assertNotNull($eMerged);
            $this->assertEquals('TAHAP_2', $eMerged->repayment_stage);
            $this->assertEquals('PENDAMPING_LANSIA', $eMerged->stage2_reason);

            // MIT-GAB-01 triggers CRITICAL because Primary is unpaid + cross-city + DIUSULKAN
            $gabCase = MitigationCase::where('enrollment_id', $eMerged->id)
                ->where('rule_code', 'MIT-GAB-01')
                ->where('status', 'OPEN')
                ->first();
            $this->assertNotNull($gabCase);
            $this->assertEquals('CRITICAL', $gabCase->severity);

            // When DISETUJUI -> merged becomes BERANGKAT in Tahap II
            $merger->update(['status' => 'DISETUJUI']);
            $workflow->syncMerger($merger->fresh());
            $this->assertEquals('BERANGKAT', $eMerged->fresh()->departure_status);

            // When DITOLAK -> merged reverts to TUNDA
            $merger->update(['status' => 'DITOLAK']);
            $workflow->syncMerger($merger->fresh());
            $this->assertEquals('TUNDA', $eMerged->fresh()->departure_status);

            // Test OUTBOUND merger: Jamaah Kota Pasuruan merging into Kab. Malang -> MUST NOT be recorded in pilgrims or enrollments
            $outboundMerger = MahramMerger::create([
                'hajj_season_id' => $season->id,
                'primary_no_porsi' => '1399900020',
                'primary_name' => 'JAMAAH LUAR KOTA UJI',
                'primary_city' => 'KAB. M A L A N G',
                'merged_no_porsi' => '1399900021',
                'merged_name' => 'PENGGABUNG PASURUAN KE MALANG',
                'merged_city' => 'KOTA PASURUAN',
                'merger_type' => 'MAHRAM_SUAMI_ISTRI',
                'letter_no' => 'S-TEST-OUTMHR/2026',
                'status' => 'DISETUJUI',
            ]);

            try {
                $outRes = $workflow->syncMerger($outboundMerger);
                $this->assertTrue($outRes['is_outbound']);
                $this->assertNull(Pilgrim::where('no_porsi', '1399900021')->first());
                $this->assertNull($outboundMerger->fresh()->merged_pilgrim_id);
            } finally {
                $outboundMerger->delete();
                Pilgrim::withTrashed()->where('no_porsi', '1399900021')->forceDelete();
            }
        } finally {
            $merger->delete();
            $ePrimary->delete();
            $pPrimary->forceDelete();
            Pilgrim::where('no_porsi', '1399900011')->forceDelete();
            if ($groupId) {
                FamilyGroup::where('id', $groupId)->delete();
            }
        }
    }

    public function test_enrollment_table_filters_verification_istithaah_and_district_work(): void
    {
        $admin = User::where('email', 'admin@kemenhaj-pasuruan.go.id')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/pilgrim-enrollments?tableFilters[hajj_season_id][value]=1&tableFilters[verification][value]=BELUM_PASPOR')
            ->assertStatus(200);

        $this->actingAs($admin)
            ->get('/admin/pilgrim-enrollments?tableFilters[istithaah][value]=BELUM_PERIKSA&tableFilters[district][value]=1')
            ->assertStatus(200);

        $this->actingAs($admin)
            ->get('/admin/pilgrim-enrollments?tableFilters[payment_status][value]=LUNAS')
            ->assertStatus(200);

        $this->actingAs($admin)
            ->get('/admin/pilgrim-enrollments?tableFilters[payment_status][value]=BELUM_LUNAS')
            ->assertStatus(200);

        $this->actingAs($admin)->get('/admin/pilgrims')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/pilgrim-mutations')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/mahram-mergers')->assertStatus(200);
    }
}
