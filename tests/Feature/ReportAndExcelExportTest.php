<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\ImportHistory;
use App\Models\Store;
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
        $store = Store::query()->where('customer_id', $map->id)->where('store_code', 'CX2L')->firstOrFail();
        $store->update([
            'serial_number_modem' => 'NBCHAC90KP4C777777',
            'imei' => '864414041399999',
            'mac_address' => 'FC83C6140999',
        ]);

        $this->post(route('imports.commit', $history), [
            'customer_id' => $map->id,
        ])->assertRedirect();

        // Check web report view
        $this->get(route('reports.index', ['customer_id' => $map->id, 'month' => 11, 'year' => 2026]))
            ->assertOk()
            ->assertSee('LAPORAN PERFORMA LAYANAN')
            ->assertSee('174')
            ->assertSee('30 Nov')
            ->assertSee('NBCHAC90KP4C777777')
            ->assertSee('864414041399999')
            ->assertSee('FC83C6140999');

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
        $detailRow = 6;
        while ((int) $detail->getCell("C{$detailRow}")->getValue() !== 262300072 && $detailRow <= $detail->getHighestDataRow()) {
            $detailRow++;
        }
        $this->assertSame('NBCHAC90KP4C777777', $detail->getCell("K{$detailRow}")->getValue());
        $this->assertSame('864414041399999', $detail->getCell("L{$detailRow}")->getValue());
        $this->assertSame('FC83C6140999', $detail->getCell("M{$detailRow}")->getValue());

        $masterStores = $spreadsheet->getSheetByName('MAP Sport');
        $masterRow = 6;
        while ($masterStores->getCell("D{$masterRow}")->getValue() !== $store->store_code && $masterRow <= $masterStores->getHighestDataRow()) {
            $masterRow++;
        }
        $this->assertSame('NBCHAC90KP4C777777', $masterStores->getCell("F{$masterRow}")->getValue());
        $this->assertSame('864414041399999', $masterStores->getCell("G{$masterRow}")->getValue());
        $this->assertSame('FC83C6140999', $masterStores->getCell("H{$masterRow}")->getValue());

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

    public function test_master_data_spreadsheet_can_be_downloaded_and_imported_for_many_stores(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $this->actingAs($admin);

        $this->get(route('stores.import-template'))
            ->assertOk()
            ->assertDownload('Template List Smart M2M.xlsx');

        $map = Customer::query()->where('customer_code', '6637000001')->firstOrFail();
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('MAP Sport');
        $headers = ['NO', 'SERIAL NUMBER MODEM', 'IMEI', 'MAC ADDRESS', 'CUSTOMER', 'KODE', 'LOKASI SITE', 'Kuota Awal', 'LIVE', 'Status Perangkat'];
        foreach ($headers as $index => $header) {
            $sheet->setCellValue(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index + 1) . '5', $header);
        }

        $sheet->fromArray([1, 'NBCHAC90KP4C777701', '864414041390001', 'FC83C6140ABC', 'MAP', 'BLK01', 'Bulk Store One', '50 Gb', '', 'Active'], null, 'A6');
        $sheet->fromArray([2, 'NBCHAC90KP4C777702', '864414041390002', 'FC83C6140ABC', '6637000001', 'CX66', 'CROCS - Updated Site Name', '100 Gb', '', 'Active'], null, 'A7');

        $path = tempnam(sys_get_temp_dir(), 'master-import-');
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save($path);
        $file = new UploadedFile($path, 'master-import.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->post(route('stores.import'), ['file' => $file])
            ->assertRedirect()
            ->assertSessionHas('success', 'Import selesai: 1 store baru ditambahkan dan 1 store diperbarui.');

        $this->assertDatabaseHas('stores', [
            'customer_id' => $map->id,
            'store_code' => 'BLK01',
            'serial_number_modem' => 'NBCHAC90KP4C777701',
            'imei' => '864414041390001',
            'mac_address' => 'FC83C6140ABC',
        ]);
        $this->assertDatabaseHas('stores', [
            'customer_id' => $map->id,
            'store_code' => 'CX66',
            'name' => 'CROCS - Updated Site Name',
            'serial_number_modem' => 'NBCHAC90KP4C777702',
            'imei' => '864414041390002',
            'mac_address' => 'FC83C6140ABC',
        ]);

        @unlink($path);
    }
}

