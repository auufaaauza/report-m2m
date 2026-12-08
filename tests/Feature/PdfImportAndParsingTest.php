<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\ImportHistory;
use App\Models\Ticket;
use App\Models\User;
use App\Services\PdfReportParserService;
use Database\Seeders\CategoryAndRuleSeeder;
use Database\Seeders\CustomerAndStoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PdfImportAndParsingTest extends TestCase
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

    public function test_pdf_parser_extracts_all_four_real_november_2026_reports_accurately(): void
    {
        $parser = app(PdfReportParserService::class);
        $base = base_path('public/Rekap M2M Bulan November');

        $expectations = [
            ["{$base}/MAP/6637000001_2026-11-01 MAP.pdf", '6637000001', 174, 67791],
            ["{$base}/FTL/6637000002_2026-11-01 FTL.pdf", '6637000002', 4, 477],
            ["{$base}/MGI/6637000003_2026-11-01 MGI.pdf", '6637000003', 1, 264],
            ["{$base}/PAL/6637000004_2026-11-01 PAL.pdf", '6637000004', 22, 3147],
        ];

        foreach ($expectations as [$path, $customerCode, $expectedCount, $expectedDuration]) {
            $result = $parser->parse($path);
            $this->assertSame($customerCode, $result['metadata']['customer_code']);
            $this->assertCount($expectedCount, $result['tickets']);
            $actualDuration = array_sum(array_column($result['tickets'], 'duration_minutes'));
            $this->assertSame($expectedDuration, $actualDuration);
            foreach ($result['tickets'] as $t) {
                $this->assertFalse($t['parse_error'], "Ticket {$t['ticket_number']} had parse_error");
                $this->assertNotNull($t['started_at']);
            }
        }
    }

    public function test_upload_preview_correction_commit_and_duplicate_prevention_flow(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $this->actingAs($admin);

        $pdfPath = base_path('public/Rekap M2M Bulan November/FTL/6637000002_2026-11-01 FTL.pdf');
        $uploaded = new UploadedFile($pdfPath, '6637000002_2026-11-01 FTL.pdf', 'application/pdf', null, true);

        $response = $this->post('/imports', [
            'pdf_file' => $uploaded,
        ]);

        $history = ImportHistory::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('imports.preview', $history));
        $this->assertSame('preview', $history->status);
        $this->assertSame(4, $history->extracted_count);

        $ftl = Customer::query()->where('customer_code', '6637000002')->firstOrFail();
        $kuotaCategory = Category::query()->where('name', 'Kuota')->firstOrFail();

        // Admin edits row 0 before committing
        $rows = $history->preview_payload['rows'];
        $rows[0]['category_id'] = $kuotaCategory->id;
        $rows[0]['problem_summary'] = 'Koreksi admin: Link down store FQ29';

        $this->post(route('imports.commit', $history), [
            'customer_id' => $ftl->id,
            'payload_json' => json_encode($rows),
        ])->assertRedirect();

        $this->assertSame('committed', $history->fresh()->status);
        $this->assertDatabaseCount('tickets', 4);
        $this->assertDatabaseHas('tickets', [
            'ticket_number' => '262310707',
            'category_id' => $kuotaCategory->id,
            'problem_summary' => 'Koreksi admin: Link down store FQ29',
            'detected_store_code' => 'FQ29',
            'is_sla_eligible' => true,
        ]);

        // Re-uploading the same PDF must detect all 4 tickets as duplicates and prevent re-inserting
        $uploadedAgain = new UploadedFile($pdfPath, '6637000002_2026-11-01 FTL.pdf', 'application/pdf', null, true);
        $this->post('/imports', ['pdf_file' => $uploadedAgain])->assertRedirect();

        $secondHistory = ImportHistory::query()->latest('id')->firstOrFail();
        $this->assertSame(4, $secondHistory->duplicate_count);

        $this->post(route('imports.commit', $secondHistory), [
            'customer_id' => $ftl->id,
            'payload_json' => json_encode($secondHistory->preview_payload['rows']),
        ])->assertRedirect();

        $this->assertSame(4, Ticket::query()->where('customer_id', $ftl->id)->count());
    }

    public function test_map_pdf_classifies_quota_priority_and_isolates_no_store_and_sla_flags(): void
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

        $this->assertSame(174, Ticket::query()->where('customer_id', $map->id)->count());

        // Ticket #1 (262300072): "storeCX2I" is an OCR variant of CX2L; quota issue is classified as Kuota.
        $t1 = Ticket::query()->where('ticket_number', '262300072')->firstOrFail();
        $this->assertSame('CX2L', $t1->detected_store_code);
        $this->assertSame('Kuota', $t1->category?->name);
        $this->assertFalse($t1->has_no_store);
        $this->assertNotEmpty($t1->raw_text);
        $this->assertSame(1, $t1->source_page);

        // Ticket #169 (262311082): double ticket -> Sisi Pelanggan & NOT SLA eligible
        $t169 = Ticket::query()->where('ticket_number', '262311082')->firstOrFail();
        $this->assertSame('Sisi Pelanggan', $t169->category?->name);
        $this->assertFalse($t169->is_sla_eligible);
        $this->assertSame(18, $t169->source_page);

        // Ticket #170 (262311084): no store code -> has_no_store=true & needs_validation
        $t170 = Ticket::query()->where('ticket_number', '262311084')->firstOrFail();
        $this->assertTrue($t170->has_no_store);
        $this->assertSame('-', $t170->detected_store_code);
        $this->assertSame('needs_validation', $t170->validation_status);
    }
}

