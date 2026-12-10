<?php

namespace Tests\Feature;

use App\Models\PilgrimEnrollment;
use App\Models\User;
use Tests\TestCase;

class RbacAndUserManagementTest extends TestCase
{
    public function test_super_admin_has_full_access_including_user_management(): void
    {
        $admin = User::where('email', 'admin@kemenhaj-pasuruan.go.id')->firstOrFail();

        $this->actingAs($admin)->get('/admin/users')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/hajj-seasons')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/pilgrim-enrollments/create')->assertStatus(200);
    }

    public function test_operator_phu_cannot_access_user_management_but_can_operate_data(): void
    {
        $operator = User::where('email', 'verifikator@kemenhaj-pasuruan.go.id')->firstOrFail();

        $this->actingAs($operator)->get('/admin/users')->assertStatus(403);
        $this->actingAs($operator)->get('/admin/pilgrim-enrollments/create')->assertStatus(200);
        $this->actingAs($operator)->get('/admin/import-reconciliation-page')->assertStatus(200);
        $this->actingAs($operator)->get('/admin/kbihus')->assertStatus(200);
    }

    public function test_petugas_kua_is_restricted_to_monitoring_mitigation_and_reports(): void
    {
        $kua = User::where('email', 'kua.purworejo@kemenhaj-pasuruan.go.id')->firstOrFail();

        $this->actingAs($kua)->get('/admin')->assertStatus(200);
        $this->actingAs($kua)->get('/admin/pilgrim-enrollments')->assertStatus(200);
        $this->actingAs($kua)->get('/admin/mitigation-cases')->assertStatus(200);
        $this->actingAs($kua)->get('/admin/report-center-page')->assertStatus(200);

        $this->actingAs($kua)->get('/admin/users')->assertStatus(403);
        $this->actingAs($kua)->get('/admin/kbihus')->assertStatus(403);
        $this->actingAs($kua)->get('/admin/mahram-mergers')->assertStatus(403);
        $this->actingAs($kua)->get('/admin/import-reconciliation-page')->assertStatus(403);
        $this->actingAs($kua)->get('/admin/pilgrim-enrollments/create')->assertStatus(403);
    }

    public function test_admin_kbihu_is_read_only_on_enrollments_and_blocked_from_admin_menus(): void
    {
        $kbihu = User::where('email', 'admin.assalam@kbihu.test')->firstOrFail();
        $enrollment = PilgrimEnrollment::where('kbihu_id', $kbihu->kbihu_id)->firstOrFail();

        $this->actingAs($kbihu)->get('/admin')->assertStatus(200);
        $this->actingAs($kbihu)->get('/admin/pilgrim-enrollments')->assertStatus(200);
        $this->actingAs($kbihu)->get('/admin/mitigation-cases')->assertStatus(200);
        $this->actingAs($kbihu)->get('/admin/report-center-page')->assertStatus(200);

        $this->actingAs($kbihu)->get('/admin/users')->assertStatus(403);
        $this->actingAs($kbihu)->get('/admin/districts')->assertStatus(403);
        $this->actingAs($kbihu)->get('/admin/pilgrim-mutations')->assertStatus(403);
        $this->actingAs($kbihu)->get('/admin/pilgrim-enrollments/create')->assertStatus(403);
        $this->actingAs($kbihu)->get("/admin/pilgrim-enrollments/{$enrollment->id}/edit")->assertStatus(403);
    }

    public function test_pimpinan_is_strictly_read_only(): void
    {
        $pimpinan = User::where('email', 'pimpinan@kemenhaj-pasuruan.go.id')->firstOrFail();
        $enrollment = PilgrimEnrollment::firstOrFail();

        $this->actingAs($pimpinan)->get('/admin')->assertStatus(200);
        $this->actingAs($pimpinan)->get('/admin/pilgrim-enrollments')->assertStatus(200);
        $this->actingAs($pimpinan)->get('/admin/mitigation-cases')->assertStatus(200);
        $this->actingAs($pimpinan)->get('/admin/mahram-mergers')->assertStatus(200);
        $this->actingAs($pimpinan)->get('/admin/kbihus')->assertStatus(200);
        $this->actingAs($pimpinan)->get('/admin/report-center-page')->assertStatus(200);

        $this->actingAs($pimpinan)->get('/admin/users')->assertStatus(403);
        $this->actingAs($pimpinan)->get('/admin/import-reconciliation-page')->assertStatus(403);
        $this->actingAs($pimpinan)->get('/admin/pilgrim-enrollments/create')->assertStatus(403);
        $this->actingAs($pimpinan)->get("/admin/pilgrim-enrollments/{$enrollment->id}/edit")->assertStatus(403);
        $this->actingAs($pimpinan)->get('/admin/mitigation-cases/create')->assertStatus(403);
    }

    public function test_inactive_user_cannot_access_panel(): void
    {
        $inactive = new User(['is_active' => false, 'role' => 'operator_phu']);
        $panel = filament()->getPanel('admin');

        $this->assertFalse($inactive->canAccessPanel($panel));
    }
}
