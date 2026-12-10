<?php

namespace Tests\Feature;

use App\Models\Bank;
use App\Models\District;
use App\Models\Kbihu;
use App\Models\MitigationCase;
use App\Models\PilgrimEnrollment;
use App\Models\Subdistrict;
use App\Models\User;
use Tests\TestCase;

class SimMjhSmokeTest extends TestCase
{
    public function test_master_data_and_mitigation_engine_are_seeded_correctly(): void
    {
        $this->assertEquals(4, District::count());
        $this->assertEquals(34, Subdistrict::count());
        $this->assertEquals(7, Kbihu::count());
        $this->assertEquals(5, Bank::count());
        $this->assertGreaterThan(0, PilgrimEnrollment::count());
        $this->assertGreaterThan(0, MitigationCase::where('severity', 'CRITICAL')->count());
        $this->assertGreaterThan(0, MitigationCase::where('severity', 'HIGH')->count());
    }

    public function test_super_admin_can_access_dashboard_and_all_resources(): void
    {
        $admin = User::where('email', 'admin@kemenhaj-pasuruan.go.id')->firstOrFail();

        $routes = [
            '/admin',
            '/admin/pilgrim-enrollments',
            '/admin/mitigation-cases',
            '/admin/mahram-mergers',
            '/admin/pilgrim-mutations',
            '/admin/hajj-seasons',
            '/admin/kbihus',
            '/admin/districts',
        ];

        foreach ($routes as $route) {
            $response = $this->actingAs($admin)->get($route);
            $response->assertStatus(200);
        }
    }

    public function test_role_scoping_for_kbihu_and_kua_users(): void
    {
        $kbihuUser = User::where('email', 'admin.assalam@kbihu.test')->firstOrFail();
        $scopedKbihu = PilgrimEnrollment::forUser($kbihuUser)->get();
        $this->assertGreaterThan(0, $scopedKbihu->count());
        $this->assertTrue($scopedKbihu->every(fn ($e) => $e->kbihu_id === $kbihuUser->kbihu_id));

        $kuaUser = User::where('email', 'kua.purworejo@kemenhaj-pasuruan.go.id')->firstOrFail();
        $scopedKua = PilgrimEnrollment::forUser($kuaUser)->with('pilgrim')->get();
        $this->assertGreaterThan(0, $scopedKua->count());
        $this->assertTrue($scopedKua->every(fn ($e) => $e->pilgrim->district_id === $kuaUser->district_id));
    }
}
