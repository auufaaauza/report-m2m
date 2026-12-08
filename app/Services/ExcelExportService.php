<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Store;
use App\Models\Ticket;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use RuntimeException;

class ExcelExportService
{
    public function __construct(
        private readonly ReportAnalyticsService $analytics,
    ) {}

    /**
     * Generate an XLSX file from the original template and return the path to the generated file.
     *
     * @param  array{year?: int|null, month?: int|null, customer_id: int, store_id?: int|null, category_id?: int|null}  $filters
     */
    public function export(array $filters): string
    {
        $templatePath = (string) config('ticket_analytics.excel_template_path');
        if (! is_file($templatePath)) {
            throw new RuntimeException("Template Excel tidak ditemukan di {$templatePath}");
        }

        $analysis = $this->analytics->analyze([
            ...$filters,
            'include_tickets' => true,
        ]);

        /** @var Customer|null $customer */
        $customer = $analysis['customer'];
        if (! $customer) {
            throw new RuntimeException('Customer wajib dipilih untuk melakukan export Excel.');
        }

        $reader = IOFactory::createReaderForFile($templatePath);
        $reader->setIncludeCharts(true);
        $spreadsheet = $reader->load($templatePath);

        $year = (int) $analysis['filters']['year'];
        $month = (int) $analysis['filters']['month'];
        $daysInMonth = (int) $analysis['filters']['days_in_month'];
        $monthNameId = $this->indonesianMonthName($month);

        /** @var \Illuminate\Support\Collection<int, Ticket> $tickets */
        $tickets = $analysis['tickets'];
        $ticketEndRow = max(6, 5 + $tickets->count());

        $this->populateDetailSheet($spreadsheet, $customer, $tickets, $year, $month, $daysInMonth, $monthNameId, $analysis['weeks']);
        $analisisLayout = $this->populateAnalisisSheet($spreadsheet, $analysis, $year, $month, $daysInMonth, $monthNameId, $ticketEndRow);
        $this->populateHelperSheet($spreadsheet, $customer, $ticketEndRow);
        $this->populateMasterStoreSheet($spreadsheet, $customer);
        $this->populateRingkasanSheet($spreadsheet, $customer, $year, $daysInMonth, $monthNameId, $analisisLayout);

        $exportDir = storage_path('app/private/exports');
        if (! is_dir($exportDir)) {
            mkdir($exportDir, 0775, true);
        }

        $safeShort = preg_replace('/[^A-Za-z0-9_-]+/', '_', $customer->short_name) ?: 'Customer';
        $outputPath = "{$exportDir}/{$customer->customer_code}_{$safeShort}_Laporan_Performa_{$monthNameId}_{$year}_" . uniqid() . '.xlsx';

        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->setIncludeCharts(true);
        $writer->setPreCalculateFormulas(false);
        $writer->setForceFullCalc(true);
        $writer->save($outputPath);

        return $outputPath;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Ticket>  $tickets
     * @param  array<int, array<string, mixed>>  $weeks
     */
    private function populateDetailSheet(
        Spreadsheet $spreadsheet,
        Customer $customer,
        $tickets,
        int $year,
        int $month,
        int $daysInMonth,
        string $monthNameId,
        array $weeks,
    ): void {
        $sheet = $spreadsheet->getSheetByName('Detail Tiket');
        if (! $sheet) {
            return;
        }

        $sheet->setCellValue('B2', "Detail Tiket - Monthly Report, 1-{$daysInMonth} {$monthNameId} {$year}");
        $sheet->setCellValue('B3', "CID {$customer->customer_code} {$customer->name}");
        $sheet->setCellValue('K5', 'Serial Number Modem');
        $sheet->setCellValue('L5', 'IMEI');
        $sheet->setCellValue('M5', 'MAC Address');
        $sheet->duplicateStyle($sheet->getStyle('J5'), 'K5:M5');

        $existingMax = max(250, $sheet->getHighestDataRow());
        for ($r = 6; $r <= $existingMax; $r++) {
            foreach (range('B', 'M') as $col) {
                $sheet->setCellValue("{$col}{$r}", null);
            }
        }

        $styleTemplateRange = 'B6:J6';
        $sheet->getColumnDimension('K')->setWidth(25);
        $sheet->getColumnDimension('L')->setWidth(18);
        $sheet->getColumnDimension('M')->setWidth(18);
        $row = 6;
        foreach ($tickets as $idx => $ticket) {
            if ($row > 6) {
                $sheet->duplicateStyle($sheet->getStyle($styleTemplateRange), "B{$row}:J{$row}");
            }
            $sheet->duplicateStyle($sheet->getStyle('J6'), "K{$row}:M{$row}");

            $storeLabel = $ticket->has_no_store ? '-' : ($ticket->store_display_name ?: '-');
            $categoryLabel = $ticket->category?->name ?? 'Belum Dikategorikan';
            $excelDate = ExcelDate::PHPToExcel($ticket->started_at->copy()->startOfDay());

            $sheet->setCellValue("B{$row}", $idx + 1);
            $sheet->setCellValue("C{$row}", is_numeric($ticket->ticket_number) ? (int) $ticket->ticket_number : $ticket->ticket_number);
            $sheet->setCellValue("D{$row}", $excelDate);
            $sheet->getStyle("D{$row}")->getNumberFormat()->setFormatCode('dd-mmm-yyyy');
            $sheet->setCellValue("E{$row}", "=LEFT(F{$row},FIND(\" \",F{$row}&\" \")-1)");
            $sheet->setCellValue("F{$row}", $storeLabel);
            $sheet->setCellValue("G{$row}", $ticket->problem_summary ?: '-');
            $sheet->setCellValue("H{$row}", $ticket->solution_summary ?: '-');
            $sheet->setCellValue("I{$row}", $categoryLabel);
            $sheet->setCellValue("J{$row}", $this->buildWeekIfFormula($row, $year, $month, $weeks));
            $sheet->setCellValueExplicit("K{$row}", $ticket->primaryStore?->serial_number_modem ?? '-', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("L{$row}", $ticket->primaryStore?->imei ?? '-', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("M{$row}", $ticket->primaryStore?->mac_address ?? '-', DataType::TYPE_STRING);

            $row++;
        }

        $lastTicketRow = max(6, $row - 1);
        $sheet->setAutoFilter("B5:M{$lastTicketRow}");
        $sheet->getPageSetup()->setPrintArea("B2:M{$lastTicketRow}");
    }

    /**
     * @param  array<string, mixed>  $analysis
     * @return array<string, int>
     */
    private function populateAnalisisSheet(
        Spreadsheet $spreadsheet,
        array $analysis,
        int $year,
        int $month,
        int $daysInMonth,
        string $monthNameId,
        int $ticketEndRow,
    ): array {
        $sheet = $spreadsheet->getSheetByName('Analisis');
        if (! $sheet) {
            throw new RuntimeException('Worksheet Analisis tidak ditemukan di template.');
        }

        $sheet->setCellValue('B1', 'ANALISIS DATA TIKET — ' . mb_strtoupper($monthNameId) . " {$year}");

        // Clear left side (B5:H160) & daily side (J5:K42) values before writing dynamic tables
        $maxClearRow = max(160, $sheet->getHighestDataRow() + 10);
        for ($r = 5; $r <= $maxClearRow; $r++) {
            foreach (['B', 'C', 'D', 'E', 'F', 'G', 'H'] as $col) {
                $sheet->setCellValue("{$col}{$r}", null);
            }
        }
        for ($r = 5; $r <= 42; $r++) {
            $sheet->setCellValue("J{$r}", null);
            $sheet->setCellValue("K{$r}", null);
        }

        $catStart = 5;
        $categories = $analysis['categories'];
        $catCount = max(1, count($categories));
        $catEnd = $catStart + $catCount - 1;
        $catTotalRow = $catEnd + 1;

        foreach ($categories as $i => $cat) {
            $r = $catStart + $i;
            $sheet->setCellValue("B{$r}", $cat['name']);
            $sheet->setCellValue("C{$r}", "=COUNTIF('Detail Tiket'!\$I\$6:\$I\${$ticketEndRow},B{$r})");
            $sheet->setCellValue("D{$r}", "=IF(\$C\${$catTotalRow}=0,0,C{$r}/\$C\${$catTotalRow})");
            $sheet->getStyle("C{$r}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("D{$r}")->getNumberFormat()->setFormatCode('0.0%');
        }
        $sheet->setCellValue("B{$catTotalRow}", 'Total');
        $sheet->setCellValue("C{$catTotalRow}", "=SUM(C{$catStart}:C{$catEnd})");
        $sheet->setCellValue("D{$catTotalRow}", "=SUM(D{$catStart}:D{$catEnd})");
        $sheet->getStyle("C{$catTotalRow}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("D{$catTotalRow}")->getNumberFormat()->setFormatCode('0.0%');
        $this->styleTotalRow($sheet, "B{$catTotalRow}:D{$catTotalRow}");

        // Table 2: Tiket per Minggu
        $wTitleRow = $catTotalRow + 3;
        $wHeaderRow = $wTitleRow + 1;
        $wStart = $wHeaderRow + 1;
        $weeks = $analysis['weeks'];
        $wEnd = $wStart + count($weeks) - 1;
        $wTotalRow = $wEnd + 1;

        $sheet->setCellValue("B{$wTitleRow}", '2. Tiket per Minggu');
        $sheet->setCellValue("B{$wHeaderRow}", 'Minggu');
        $sheet->setCellValue("C{$wHeaderRow}", 'Jumlah Tiket');
        $sheet->setCellValue("D{$wHeaderRow}", '% dari Total');
        $sheet->setCellValue("E{$wHeaderRow}", 'Jumlah Hari');
        $sheet->setCellValue("F{$wHeaderRow}", 'Rata-rata / Hari');
        $this->styleHeaderRow($sheet, "B{$wHeaderRow}:F{$wHeaderRow}");

        foreach ($weeks as $i => $week) {
            $r = $wStart + $i;
            $sheet->setCellValue("B{$r}", $week['label']);
            $startDate = sprintf('DATE(%d,%d,%d)', $year, $month, $week['start_day']);
            $endDateExclusive = sprintf('DATE(%d,%d,%d)', $year, $month, $week['end_day'] + 1);
            $sheet->setCellValue(
                "C{$r}",
                "=COUNTIFS('Detail Tiket'!\$D\$6:\$D\${$ticketEndRow},\">=\"&{$startDate},'Detail Tiket'!\$D\$6:\$D\${$ticketEndRow},\"<\"&{$endDateExclusive})",
            );
            $sheet->setCellValue("D{$r}", "=IF(\$C\${$wTotalRow}=0,0,C{$r}/\$C\${$wTotalRow})");
            $sheet->setCellValue("E{$r}", $week['days']);
            $sheet->setCellValue("F{$r}", "=IF(E{$r}=0,0,C{$r}/E{$r})");
            $sheet->getStyle("C{$r}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("D{$r}")->getNumberFormat()->setFormatCode('0.0%');
            $sheet->getStyle("F{$r}")->getNumberFormat()->setFormatCode('0.00');
        }
        $sheet->setCellValue("B{$wTotalRow}", 'Total');
        $sheet->setCellValue("C{$wTotalRow}", "=SUM(C{$wStart}:C{$wEnd})");
        $sheet->setCellValue("D{$wTotalRow}", "=SUM(D{$wStart}:D{$wEnd})");
        $sheet->setCellValue("E{$wTotalRow}", "=SUM(E{$wStart}:E{$wEnd})");
        $sheet->setCellValue("F{$wTotalRow}", "=IF(E{$wTotalRow}=0,0,C{$wTotalRow}/E{$wTotalRow})");
        $sheet->getStyle("C{$wTotalRow}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("D{$wTotalRow}")->getNumberFormat()->setFormatCode('0.0%');
        $sheet->getStyle("F{$wTotalRow}")->getNumberFormat()->setFormatCode('0.00');
        $this->styleTotalRow($sheet, "B{$wTotalRow}:F{$wTotalRow}");

        // Table 3: Tiket per Minggu menurut Kategori
        $wkTitleRow = $wTotalRow + 3;
        $wkHeaderRow = $wkTitleRow + 1;
        $wkStart = $wkHeaderRow + 1;
        $wkEnd = $wkStart + count($weeks) - 1;
        $wkTotalRow = $wkEnd + 1;

        $sheet->setCellValue("B{$wkTitleRow}", '3. Tiket per Minggu menurut Kategori');
        $sheet->setCellValue("B{$wkHeaderRow}", 'Minggu');

        $lastCatColIdx = 2 + $catCount; // C=3 ..
        $totalColLetter = Coordinate::stringFromColumnIndex($lastCatColIdx + 1);
        for ($i = 0; $i < $catCount; $i++) {
            $colLetter = Coordinate::stringFromColumnIndex(3 + $i);
            $catRefRow = $catStart + $i;
            $sheet->setCellValue("{$colLetter}{$wkHeaderRow}", "=\$B\${$catRefRow}");
        }
        $sheet->setCellValue("{$totalColLetter}{$wkHeaderRow}", 'Total');
        $this->styleHeaderRow($sheet, "B{$wkHeaderRow}:{$totalColLetter}{$wkHeaderRow}");

        $lastCatColLetter = Coordinate::stringFromColumnIndex($lastCatColIdx);
        foreach ($weeks as $i => $week) {
            $r = $wkStart + $i;
            $wRefRow = $wStart + $i;
            $sheet->setCellValue("B{$r}", "=B{$wRefRow}");
            $startDate = sprintf('DATE(%d,%d,%d)', $year, $month, $week['start_day']);
            $endDateExclusive = sprintf('DATE(%d,%d,%d)', $year, $month, $week['end_day'] + 1);
            for ($c = 0; $c < $catCount; $c++) {
                $colLetter = Coordinate::stringFromColumnIndex(3 + $c);
                $sheet->setCellValue(
                    "{$colLetter}{$r}",
                    "=COUNTIFS('Detail Tiket'!\$D\$6:\$D\${$ticketEndRow},\">=\"&{$startDate},'Detail Tiket'!\$D\$6:\$D\${$ticketEndRow},\"<\"&{$endDateExclusive},'Detail Tiket'!\$I\$6:\$I\${$ticketEndRow},{$colLetter}\${$wkHeaderRow})",
                );
                $sheet->getStyle("{$colLetter}{$r}")->getNumberFormat()->setFormatCode('#,##0');
            }
            $sheet->setCellValue("{$totalColLetter}{$r}", "=SUM(C{$r}:{$lastCatColLetter}{$r})");
            $sheet->getStyle("{$totalColLetter}{$r}")->getNumberFormat()->setFormatCode('#,##0');
        }
        $sheet->setCellValue("B{$wkTotalRow}", 'Total');
        for ($c = 0; $c <= $catCount; $c++) {
            $colLetter = Coordinate::stringFromColumnIndex(3 + $c);
            $sheet->setCellValue("{$colLetter}{$wkTotalRow}", "=SUM({$colLetter}{$wkStart}:{$colLetter}{$wkEnd})");
            $sheet->getStyle("{$colLetter}{$wkTotalRow}")->getNumberFormat()->setFormatCode('#,##0');
        }
        $this->styleTotalRow($sheet, "B{$wkTotalRow}:{$totalColLetter}{$wkTotalRow}");

        // Table 4: Tiket per Store
        $storeTitleRow = $wkTotalRow + 3;
        $storeHeaderRow = $storeTitleRow + 1;
        $storeStart = $storeHeaderRow + 1;
        $storesAll = $analysis['stores_all'];
        $storeEnd = $storesAll === [] ? $storeStart : $storeStart + count($storesAll) - 1;
        $storeTotalRow = $storeEnd + 1;

        $sheet->setCellValue("B{$storeTitleRow}", '4. Tiket per Store (dikelompokkan berdasarkan Kode Store)');
        $sheet->setCellValue("B{$storeHeaderRow}", 'Kode Store');
        $sheet->setCellValue("C{$storeHeaderRow}", 'Nama Store (representatif)');
        $sheet->setCellValue("D{$storeHeaderRow}", 'Jumlah Tiket');
        $sheet->setCellValue("E{$storeHeaderRow}", '% dari Total');
        $this->styleHeaderRow($sheet, "B{$storeHeaderRow}:E{$storeHeaderRow}");

        $recurringEndRow = $storeStart;
        $hasRecurring = false;
        if ($storesAll === []) {
            $sheet->setCellValue("B{$storeStart}", '-');
            $sheet->setCellValue("C{$storeStart}", '-');
            $sheet->setCellValue("D{$storeStart}", 0);
            $sheet->setCellValue("E{$storeStart}", 0);
        } else {
            foreach ($storesAll as $i => $st) {
                $r = $storeStart + $i;
                $sheet->setCellValue("B{$r}", $st['code']);
                $sheet->setCellValue("C{$r}", $st['name']);
                $sheet->setCellValue("D{$r}", "=COUNTIF('Detail Tiket'!\$E\$6:\$E\${$ticketEndRow},B{$r})");
                $sheet->setCellValue("E{$r}", "=IF(\$D\${$storeTotalRow}=0,0,D{$r}/\$D\${$storeTotalRow})");
                $sheet->getStyle("D{$r}")->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle("E{$r}")->getNumberFormat()->setFormatCode('0.0%');

                if (! $st['has_no_store'] && $st['count'] >= 2) {
                    $recurringEndRow = $r;
                    $hasRecurring = true;
                }
            }
        }
        $sheet->setCellValue("B{$storeTotalRow}", 'Total');
        $sheet->setCellValue("D{$storeTotalRow}", "=SUM(D{$storeStart}:D{$storeEnd})");
        $sheet->setCellValue("E{$storeTotalRow}", "=SUM(E{$storeStart}:E{$storeEnd})");
        $sheet->getStyle("D{$storeTotalRow}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("E{$storeTotalRow}")->getNumberFormat()->setFormatCode('0.0%');
        $this->styleTotalRow($sheet, "B{$storeTotalRow}:E{$storeTotalRow}");

        // Table 5: Tiket per Hari (Columns J:K)
        $dailyStart = 5;
        $dailyEnd = $dailyStart + $daysInMonth - 1;
        $dailyTotalRow = $dailyEnd + 1;

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $r = $dailyStart + $d - 1;
            $dateObj = Carbon::create($year, $month, $d)->startOfDay();
            $sheet->setCellValue("J{$r}", ExcelDate::PHPToExcel($dateObj));
            $sheet->getStyle("J{$r}")->getNumberFormat()->setFormatCode('d-mmm-yy');
            $sheet->setCellValue("K{$r}", "=COUNTIF('Detail Tiket'!\$D\$6:\$D\${$ticketEndRow},J{$r})");
            $sheet->getStyle("K{$r}")->getNumberFormat()->setFormatCode('#,##0');
        }
        $sheet->setCellValue("J{$dailyTotalRow}", 'Total');
        $sheet->setCellValue("K{$dailyTotalRow}", "=SUM(K{$dailyStart}:K{$dailyEnd})");
        $sheet->getStyle("K{$dailyTotalRow}")->getNumberFormat()->setFormatCode('#,##0');
        $this->styleTotalRow($sheet, "J{$dailyTotalRow}:K{$dailyTotalRow}");

        // Data Consistency Verification Block (M4:N8)
        $sheet->setCellValue('N4', "=COUNTA('Detail Tiket'!\$C\$6:\$C\${$ticketEndRow})");
        $sheet->setCellValue('N5', "=IF(C{$catTotalRow}=\$N\$4,\"OK\",\"Periksa\")");
        $sheet->setCellValue('N6', "=IF(C{$wTotalRow}=\$N\$4,\"OK\",\"Periksa\")");
        $sheet->setCellValue('N7', "=IF(D{$storeTotalRow}=\$N\$4,\"OK\",\"Periksa\")");
        $sheet->setCellValue('N8', "=IF(K{$dailyTotalRow}=\$N\$4,\"OK\",\"Periksa\")");

        return [
            'catStart' => $catStart,
            'catEnd' => $catEnd,
            'catTotalRow' => $catTotalRow,
            'wStart' => $wStart,
            'wEnd' => $wEnd,
            'wTotalRow' => $wTotalRow,
            'wkHeaderRow' => $wkHeaderRow,
            'wkStart' => $wkStart,
            'wkEnd' => $wkEnd,
            'catCount' => $catCount,
            'storeStart' => $storeStart,
            'storeEnd' => $storeEnd,
            'storeTotalRow' => $storeTotalRow,
            'recurringEndRow' => $hasRecurring ? $recurringEndRow : $storeStart,
            'dailyStart' => $dailyStart,
            'dailyEnd' => $dailyEnd,
            'dailyTotalRow' => $dailyTotalRow,
        ];
    }

    private function populateHelperSheet(Spreadsheet $spreadsheet, Customer $customer, int $ticketEndRow): void
    {
        $sheet = $spreadsheet->getSheetByName('Sheet1');
        if (! $sheet) {
            return;
        }

        $maxClear = max(250, $sheet->getHighestDataRow() + 5);
        for ($r = 9; $r <= $maxClear; $r++) {
            $sheet->setCellValue("H{$r}", null);
            $sheet->setCellValue("I{$r}", null);
            $sheet->setCellValue("J{$r}", null);
        }

        $stores = Store::query()
            ->where('customer_id', $customer->id)
            ->orderBy('store_code')
            ->get();

        $r = 9;
        foreach ($stores as $store) {
            $sheet->setCellValue("I{$r}", trim($store->store_code . ' ' . $store->name));
            $sheet->setCellValue("H{$r}", "=LEFT(I{$r},FIND(\" \",I{$r}&\" \")-1)");
            $sheet->setCellValue("J{$r}", "=COUNTIF('Detail Tiket'!\$E\$6:\$E\${$ticketEndRow},H{$r})");
            $r++;
        }
    }

    private function populateMasterStoreSheet(Spreadsheet $spreadsheet, Customer $customer): void
    {
        $sheet = $spreadsheet->getSheetByName('MAP Sport');
        if (! $sheet) {
            return;
        }

        $targetTitle = mb_substr($customer->master_sheet_name ?: $customer->short_name, 0, 31);
        if ($targetTitle !== '' && $targetTitle !== 'MAP Sport') {
            $sheet->setTitle($targetTitle);
        }

        $sheet->setCellValue('B2', "{$customer->customer_code}_{$customer->name}");

        $maxClear = max(300, $sheet->getHighestDataRow() + 5);
        $sheet->setCellValue('B5', 'NO');
        $sheet->setCellValue('C5', 'CUSTOMER');
        $sheet->setCellValue('D5', 'KODE');
        $sheet->setCellValue('E5', 'LOKASI SITE');
        $sheet->setCellValue('F5', 'SERIAL NUMBER MODEM');
        $sheet->setCellValue('G5', 'IMEI');
        $sheet->setCellValue('H5', 'MAC ADDRESS');
        $sheet->setCellValue('I5', 'KUOTA/BULAN');
        $sheet->setCellValue('J5', 'KETERANGAN');
        $sheet->duplicateStyle($sheet->getStyle('G5'), 'H5:J5');

        for ($r = 6; $r <= $maxClear; $r++) {
            foreach (range('B', 'J') as $col) {
                $sheet->setCellValue("{$col}{$r}", null);
            }
        }

        $sheet->getColumnDimension('F')->setWidth(25);
        $sheet->getColumnDimension('G')->setWidth(18);
        $sheet->getColumnDimension('H')->setWidth(18);
        $sheet->getColumnDimension('I')->setWidth(15);
        $sheet->getColumnDimension('J')->setWidth(32);

        $stores = Store::query()
            ->where('customer_id', $customer->id)
            ->orderBy('id')
            ->get();

        $row = 6;
        foreach ($stores as $idx => $store) {
            $codeLabel = $store->alias_codes
                ? "{$store->store_code} = " . str_replace(',', ' = ', $store->alias_codes)
                : $store->store_code;

            $sheet->setCellValue("B{$row}", $idx + 1);
            $sheet->setCellValue("C{$row}", $customer->short_name);
            $sheet->setCellValue("D{$row}", $codeLabel);
            $sheet->setCellValue("E{$row}", $store->name);
            $sheet->setCellValueExplicit("F{$row}", $store->serial_number_modem ?? '', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("G{$row}", $store->imei ?? '', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("H{$row}", $store->mac_address ?? '', DataType::TYPE_STRING);
            $sheet->setCellValue("I{$row}", $store->monthly_quota ?? '');
            $sheet->setCellValue("J{$row}", $store->notes ?? '');
            $sheet->duplicateStyle($sheet->getStyle("G{$row}"), "H{$row}:J{$row}");
            $row++;
        }

        $lastStoreRow = max(6, $row - 1);
        $sheet->setAutoFilter("B5:J{$lastStoreRow}");
        $sheet->getPageSetup()->setPrintArea("A1:J{$lastStoreRow}");
    }

    /**
     * @param  array<string, int>  $layout
     */
    private function populateRingkasanSheet(
        Spreadsheet $spreadsheet,
        Customer $customer,
        int $year,
        int $daysInMonth,
        string $monthNameId,
        array $layout,
    ): void {
        $sheet = $spreadsheet->getSheetByName('Ringkasan');
        if (! $sheet) {
            return;
        }

        $catStart = $layout['catStart'];
        $catEnd = $layout['catEnd'];
        $catTotalRow = $layout['catTotalRow'];
        $wStart = $layout['wStart'];
        $wEnd = $layout['wEnd'];
        $wkHeaderRow = $layout['wkHeaderRow'];
        $wkStart = $layout['wkStart'];
        $wkEnd = $layout['wkEnd'];
        $catCount = $layout['catCount'];
        $storeStart = $layout['storeStart'];
        $storeEnd = $layout['storeEnd'];
        $recurringEndRow = $layout['recurringEndRow'];
        $dailyStart = $layout['dailyStart'];
        $dailyEnd = $layout['dailyEnd'];

        $sheet->setCellValue('C8', is_numeric($customer->customer_code) ? (int) $customer->customer_code : $customer->customer_code);
        $sheet->setCellValue('C9', mb_strtoupper($customer->name));
        $sheet->setCellValue('C10', ExcelDate::PHPToExcel(Carbon::now()->startOfDay()));
        $sheet->setCellValue('B13', "Periode:  1–{$daysInMonth} {$monthNameId} {$year}");

        $sheet->setCellValue('B16', "=Analisis!C{$catTotalRow}");
        $sheet->setCellValue('E16', "=ROUND(Analisis!C{$catTotalRow}/{$daysInMonth},1)");
        $sheet->setCellValue('H16', "=INDEX(Analisis!B{$catStart}:B{$catEnd},MATCH(MAX(Analisis!C{$catStart}:C{$catEnd}),Analisis!C{$catStart}:C{$catEnd},0))");
        $sheet->setCellValue('H17', "=MAX(Analisis!C{$catStart}:C{$catEnd})&\" tiket (\"&ROUND(MAX(Analisis!D{$catStart}:D{$catEnd})*100,1)&\"%)\"");
        $sheet->setCellValue('K16', "=INDEX(Analisis!C{$storeStart}:C{$storeEnd},MATCH(MAX(Analisis!D{$storeStart}:D{$storeEnd}),Analisis!D{$storeStart}:D{$storeEnd},0))");
        $sheet->setCellValue('K17', "=MAX(Analisis!D{$storeStart}:D{$storeEnd})&\" Tiket\"");

        // Update all 5 native charts' data ranges dynamically
        $charts = $sheet->getChartCollection();
        if ($charts instanceof \ArrayObject || is_array($charts)) {
            foreach ($charts as $idx => $chart) {
                $plotArea = $chart->getPlotArea();
                if (! $plotArea) {
                    continue;
                }

                $groups = $plotArea->getPlotGroup();
                if (! isset($groups[0])) {
                    continue;
                }
                $group = $groups[0];

                if ($idx === 0) {
                    // Chart 1: Komposisi Tiket/Kategori
                    $this->setSingleSeriesRanges(
                        $group,
                        'Analisis!$C$4',
                        "Analisis!\$B\${$catStart}:\$B\${$catEnd}",
                        "Analisis!\$C\${$catStart}:\$C\${$catEnd}",
                    );
                } elseif ($idx === 1) {
                    // Chart 2: Jumlah Tiket/Minggu (including 30 Nov)
                    $wHeaderRow = $wStart - 1;
                    $this->setSingleSeriesRanges(
                        $group,
                        "Analisis!\$C\${$wHeaderRow}",
                        "Analisis!\$B\${$wStart}:\$B\${$wEnd}",
                        "Analisis!\$C\${$wStart}:\$C\${$wEnd}",
                    );
                } elseif ($idx === 2) {
                    // Chart 3: Tiket/Minggu Sesuai Kategori (stacked)
                    $labels = [];
                    $cats = [];
                    $vals = [];
                    for ($c = 0; $c < $catCount; $c++) {
                        $col = Coordinate::stringFromColumnIndex(3 + $c);
                        $labels[] = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "Analisis!\${$col}\${$wkHeaderRow}", null, 1);
                        $cats[] = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "Analisis!\$B\${$wkStart}:\$B\${$wkEnd}", null, ($wkEnd - $wkStart) + 1);
                        $vals[] = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, "Analisis!\${$col}\${$wkStart}:\${$col}\${$wkEnd}", null, ($wkEnd - $wkStart) + 1);
                    }
                    $groups[0] = new \PhpOffice\PhpSpreadsheet\Chart\DataSeries(
                        $group->getPlotType(),
                        $group->getPlotGrouping(),
                        range(0, $catCount - 1),
                        $labels,
                        $cats,
                        $vals,
                        $group->getPlotDirection(),
                        $group->getSmoothLine(),
                        $group->getPlotStyle(),
                    );
                    $plotArea->setPlotSeries($groups);
                } elseif ($idx === 3) {
                    // Chart 4: Store Dengan Gangguan Berulang (>=2 tiket)
                    $sHeaderRow = $storeStart - 1;
                    $this->setSingleSeriesRanges(
                        $group,
                        "Analisis!\$D\${$sHeaderRow}",
                        "Analisis!\$C\${$storeStart}:\$C\${$recurringEndRow}",
                        "Analisis!\$D\${$storeStart}:\$D\${$recurringEndRow}",
                    );
                } elseif ($idx === 4) {
                    // Chart 5: Tren Jumlah Tiket Harian
                    $this->setSingleSeriesRanges(
                        $group,
                        'Analisis!$K$4',
                        "Analisis!\$J\${$dailyStart}:\$J\${$dailyEnd}",
                        "Analisis!\$K\${$dailyStart}:\$K\${$dailyEnd}",
                    );
                }
            }
        }
    }

    private function setSingleSeriesRanges(
        \PhpOffice\PhpSpreadsheet\Chart\DataSeries $group,
        string $labelSource,
        string $categorySource,
        string $valueSource,
    ): void {
        $labels = $group->getPlotLabels();
        $categories = $group->getPlotCategories();
        $values = $group->getPlotValues();

        if (isset($labels[0])) {
            $labels[0]->setDataSource($labelSource);
        }
        if (isset($categories[0])) {
            $categories[0]->setDataSource($categorySource);
        }
        if (isset($values[0])) {
            $values[0]->setDataSource($valueSource);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $weeks
     */
    private function buildWeekIfFormula(int $row, int $year, int $month, array $weeks): string
    {
        $expr = '';
        $closings = '';
        foreach ($weeks as $week) {
            $endDay = (int) $week['end_day'];
            $label = $week['label'];
            $expr .= "IF(D{$row}<=DATE({$year},{$month},{$endDay}),\"{$label}\",";
            $closings .= ')';
        }

        return '=' . $expr . '""' . $closings;
    }

    private function styleHeaderRow(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1F3864'],
            ],
        ]);
    }

    private function styleTotalRow(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'D9E2F3'],
            ],
        ]);
    }

    private function indonesianMonthName(int $month): string
    {
        return match ($month) {
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
            default => 'Bulan',
        };
    }
}

