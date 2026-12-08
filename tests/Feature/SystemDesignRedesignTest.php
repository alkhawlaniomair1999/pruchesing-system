<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SystemDesignRedesignTest extends TestCase
{
    use DatabaseTransactions;

    public function test_login_page_renders_modern_arabic_rtl_layout(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('dir="rtl"', false);
        $response->assertSee('تسجيل الدخول', false);
        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
    }

    public function test_dashboard_renders_executive_kpis_and_recent_operations(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('class="app-topbar"', false);
        $response->assertSee('main.css?v=', false);
        $response->assertSee('script.js?v=', false);
        $response->assertSee('إجمالي الصناديق والبنوك', false);
        $response->assertSee('أرصدة الموردين', false);
        $response->assertSee('مشتريات الشهر الحالي', false);
        $response->assertSee('مبيعات الكواشير', false);
        $response->assertSee('أحدث العمليات اليومية المسجلة', false);
    }

    public function test_system_operations_and_settings_pages_render_cleanly_without_legacy_style_overrides(): void
    {
        $user = User::factory()->create();

        $opsResponse = $this->actingAs($user)->get(route('reports.opreation_sys'));
        $opsResponse->assertOk();
        $opsResponse->assertDontSee('z-index: 1;', false);
        $opsResponse->assertSee('filter-bar-card', false);
        $opsResponse->assertSee('tables-container', false);

        $settingsResponse = $this->actingAs($user)->get(route('settings.index'));
        $settingsResponse->assertOk();
        $settingsResponse->assertSee('بيانات المنشأة وترويسة التقارير', false);
    }
}
