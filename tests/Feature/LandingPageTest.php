<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Kbihu;
use App\Models\Pilgrim;
use App\Models\User;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    public function test_guest_sees_public_dashboard_charts_and_stats_without_any_pilgrim_pii(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee('JAGA HAJI')
            ->assertSee('Jaringan Pemantauan')
            ->assertSee('Dashboard Publik Kesiapan')
            ->assertSee('Jamaah Aktif Siap Berangkat')
            ->assertSee('Memenuhi Istithaah')
            ->assertSee('Sudah Lunas BPIH')
            ->assertSee('Paspor &amp; BioVisa Terima', false)
            ->assertSee('Mitigasi Kritis &amp; Tinggi', false)
            ->assertSee('publicFunnelChart')
            ->assertSee('publicKbihuChart')
            ->assertSee('publicDistrictChart')
            ->assertSee('publicMitigationChart')
            ->assertSee('publicDelayChart')
            ->assertSee('publicTrendChart')
            ->assertSee('Rekapitulasi Wilayah per Kecamatan')
            ->assertSee('Rekapitulasi Progres per KBIHU')
            ->assertSee('/admin/login')
            ->assertSee('/cek-status');

        // Verify ZERO personal pilgrim data (PII) is exposed on landing page
        $samplePilgrims = Pilgrim::take(5)->get();
        $this->assertNotEmpty($samplePilgrims);

        foreach ($samplePilgrims as $pilgrim) {
            if (filled($pilgrim->full_name)) {
                $response->assertDontSee($pilgrim->full_name);
            }
            if (filled($pilgrim->nik)) {
                $response->assertDontSee($pilgrim->nik);
            }
            if (filled($pilgrim->no_porsi)) {
                $response->assertDontSee($pilgrim->no_porsi);
            }
            if (filled($pilgrim->phone_normalized)) {
                $response->assertDontSee($pilgrim->phone_normalized);
            }
        }
    }

    public function test_public_dashboard_filters_by_district_and_kbihu(): void
    {
        $district = District::firstOrFail();
        $kbihu = Kbihu::firstOrFail();

        $this->get("/?district_id={$district->id}&kbihu_id={$kbihu->id}")
            ->assertStatus(200)
            ->assertSee('Reset')
            ->assertSee($district->name)
            ->assertSee($kbihu->name);
    }

    public function test_authenticated_user_sees_dashboard_cta_on_landing_page(): void
    {
        $admin = User::where('email', 'admin@kemenhaj-pasuruan.go.id')->firstOrFail();

        $this->actingAs($admin)
            ->get('/')
            ->assertStatus(200)
            ->assertSee('Masuk Dashboard')
            ->assertSee('/admin');
    }

    public function test_login_page_has_back_to_landing_link(): void
    {
        $this->get('/admin/login')
            ->assertStatus(200)
            ->assertSee('Kembali ke Beranda')
            ->assertSee('Cek Status Jamaah');
    }
}
