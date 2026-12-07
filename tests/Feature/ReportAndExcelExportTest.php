<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\ImportHistory;
use App\Models\User;
use App\Services\ExcelExportService;
use Database\Seeders\CategoryAndRuleSeeder;
use Database\Seeders\CustomerAndStoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReportAndExcelExportTest extends TestCase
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

    public function test_web_report_and_xlsx_export_preserve_template_formulas_and_include_30_nov(): void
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

        // Check web report view
        $this->get(route('reports.index', ['customer_id' => $map->id, 'month' => 11, 'year' => 2026]))
            ->assertOk()
            ->assertSee('LAPORAN PERFORMA LAYANAN')
            ->assertSee('174')
            ->assertSee('30 Nov');

        // Export XLSX and reload workbook to verify sheets, formulas, values, and charts
        /** @var ExcelExportService $exporter */
        $exporter = app(ExcelExportService::class);
        $exportedPath = $exporter->export([
            'customer_id' => $map->id,
            'month' => 11,
            'year' => 2026,
        ]);

        $this->assertFileExists($exportedPath);

        $reader = IOFactory::createReaderForFile($exportedPath);
        $reader->setIncludeCharts(true);
        $spreadsheet = $reader->load($exportedPath);

        $sheetTitles = $spreadsheet->getSheetNames();
        $this->assertSame(['Ringkasan', 'Analisis', 'Sheet1', 'Detail Tiket', 'MAP Sport'], $sheetTitles);

        // Verify Detail Tiket row 6..179 (174 tickets)
        $detail = $spreadsheet->getSheetByName('Detail Tiket');
        $this->assertSame(1, $detail->getCell('B6')->getValue());
        $this->assertSame(262300072, $detail->getCell('C6')->getValue());
        $this->assertSame(174, $detail->getCell('B179')->getValue());
        $this->assertSame('30 Nov', $detail->getCell('J179')->getCalculatedValue());

        // Verify Analisis calculations and Pengecekan Data == OK
        $analisis = $spreadsheet->getSheetByName('Analisis');
        $this->assertSame(174, $analisis->getCell('N4')->getCalculatedValue());
        $this->assertSame('OK', $analisis->getCell('N5')->getCalculatedValue());
        $this->assertSame('OK', $analisis->getCell('N6')->getCalculatedValue());
        $this->assertSame('OK', $analisis->getCell('N7')->getCalculatedValue());
        $this->assertSame('OK', $analisis->getCell('N8')->getCalculatedValue());
        $this->assertSame(14, $analisis->getCell('C20')->getCalculatedValue());

        // Verify Ringkasan Chart 2 (Jumlah Tiket/Minggu) covers B15:B20 (includes 30 Nov!)
        $ringkasan = $spreadsheet->getSheetByName('Ringkasan');
        $charts = $ringkasan->getChartCollection();
        $this->assertCount(5, $charts);
        $chart2CatSource = $charts[1]->getPlotArea()->getPlotGroup()[0]->getPlotCategories()[0]->getDataSource();
        $this->assertSame('Analisis!$B$15:$B$20', $chart2CatSource);

        @unlink($exportedPath);
    }
}

