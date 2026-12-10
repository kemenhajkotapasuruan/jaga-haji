<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Reports\ReportDataService;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    public function test_guest_cannot_download_reports(): void
    {
        $this->get('/reports/export/kbihu/pdf')->assertStatus(302);
        $this->get('/reports/export/mitigation/excel')->assertStatus(302);
    }

    public function test_report_center_page_renders_for_authenticated_roles(): void
    {
        $admin = User::where('email', 'admin@kemenhaj-pasuruan.go.id')->firstOrFail();
        $this->actingAs($admin)->get('/admin/report-center-page')->assertStatus(200);
    }

    public function test_all_four_reports_download_as_excel_and_pdf(): void
    {
        $admin = User::where('email', 'admin@kemenhaj-pasuruan.go.id')->firstOrFail();

        foreach (['kbihu', 'region', 'mitigation', 'readiness'] as $type) {
            // Test Excel (.xlsx)
            $excelResponse = $this->actingAs($admin)->get("/reports/export/{$type}/excel");
            $excelResponse->assertStatus(200);
            $this->assertStringContainsString(
                'spreadsheetml.sheet',
                (string) $excelResponse->headers->get('content-type')
            );

            // Test PDF (.pdf)
            $pdfResponse = $this->actingAs($admin)->get("/reports/export/{$type}/pdf");
            $pdfResponse->assertStatus(200);
            $this->assertStringContainsString(
                'application/pdf',
                (string) $pdfResponse->headers->get('content-type')
            );
            $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());
        }
    }

    public function test_report_data_service_enforces_role_scoping(): void
    {
        $service = app(ReportDataService::class);

        $admin = User::where('email', 'admin@kemenhaj-pasuruan.go.id')->firstOrFail();
        $this->assertCount(34, $service->getRegionRecap([], $admin));

        $kbihuUser = User::where('email', 'admin.assalam@kbihu.test')->firstOrFail();
        $kbihuRows = $service->getKbihuRecap([], $kbihuUser);
        $this->assertCount(1, $kbihuRows);
        $this->assertEquals('KBIHU ASSALAM', $kbihuRows->first()['label']);

        $kuaUser = User::where('email', 'kua.purworejo@kemenhaj-pasuruan.go.id')->firstOrFail();
        $kuaRegionRows = $service->getRegionRecap([], $kuaUser);
        $this->assertCount(7, $kuaRegionRows);
        $this->assertTrue($kuaRegionRows->every(fn ($r) => $r['district_name'] === 'PURWOREJO'));
    }
}
