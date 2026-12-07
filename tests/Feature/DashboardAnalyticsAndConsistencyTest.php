<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\ImportHistory;
use App\Models\User;
use App\Services\ReportAnalyticsService;
use Database\Seeders\CategoryAndRuleSeeder;
use Database\Seeders\CustomerAndStoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class DashboardAnalyticsAndConsistencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            CategoryAndRuleSeeder::class,
            CustomerAndStoreSeeder::class,
        ]);
    }

    public function test_dashboard_and_analytics_service_keep_100_percent_consistency_across_all_breakdowns(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $this->actingAs($admin);

        $pdfPath = base_path('public/Rekap M2M Bulan November/MAP/6637000001_2026-11-01 MAP.pdf');
        $uploaded = new UploadedFile($pdfPath, '6637000001_2026-11-01 MAP.pdf', 'application/pdf', null, true);

        $this->post('/imports', ['pdf_file' => $uploaded])->assertRedirect();
        $history = ImportHistory::query()->latest('id')->firstOrFail();
        $map = Customer::query()->where('customer_code', '6637000001')->firstOrFail();

        $this->post(route('imports.commit', $history), [
            'customer_id' => $map->id,
            'payload_json' => json_encode($history->preview_payload['rows']),
        ])->assertRedirect();

        /** @var ReportAnalyticsService $analytics */
        $analytics = app(ReportAnalyticsService::class);
        $result = $analytics->analyze([
            'year' => 2026,
            'month' => 11,
            'customer_id' => $map->id,
        ]);

        $this->assertSame(174, $result['kpi']['total_tickets']);
        $this->assertSame(67791, $result['kpi']['total_duration_minutes']);
        $this->assertTrue($result['consistency']['category_ok']);
        $this->assertTrue($result['consistency']['weekly_ok']);
        $this->assertTrue($result['consistency']['store_ok']);
        $this->assertTrue($result['consistency']['daily_ok']);

        // Verify all 6 calendar week buckets of November 2026 (including 1 Nov and 30 Nov)
        $weekLabels = array_column($result['weeks'], 'label');
        $this->assertSame(['1 Nov', '2-8 Nov', '9-15 Nov', '16-22 Nov', '23-29 Nov', '30 Nov'], $weekLabels);
        $this->assertSame(3, $result['weeks'][0]['count']);
        $this->assertSame(14, $result['weeks'][5]['count']);

        // Render dashboard page with filters
        $this->get(route('dashboard', ['year' => 2026, 'month' => 11, 'customer_id' => $map->id]))
            ->assertOk()
            ->assertSee('174')
            ->assertSee('67,791')
            ->assertSee('Sinyal Operator');
    }
}

