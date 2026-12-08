<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Store;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class MasterDataImportController extends Controller
{
    /**
     * @var list<string>
     */
    private const TEMPLATE_HEADERS = [
        'NO',
        'SERIAL NUMBER MODEM',
        'IMEI',
        'MAC ADDRESS',
        'CUSTOMER',
        'KODE',
        'LOKASI SITE',
        'Kuota Awal',
        'LIVE',
        'Status Perangkat',
    ];

    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('MAP Sport');
        $sheet->mergeCells('B2:J2');
        $sheet->setCellValue('B2', 'MAP SPORT - SMART M2M');
        $sheet->getStyle('B2:J2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => '182B72']],
            'alignment' => ['vertical' => 'center'],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(28);
        $sheet->setCellValue('B4', 'CUSTOMER harus memakai short name atau kode customer yang sudah terdaftar.');
        $sheet->mergeCells('B4:J4');
        $sheet->getStyle('B4')->getFont()->setItalic(true)->getColor()->setRGB('64748B');

        foreach (self::TEMPLATE_HEADERS as $index => $header) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValue("{$column}5", $header);
        }

        $sheet->getStyle('A5:J5')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '17375E']],
            'alignment' => ['vertical' => 'center', 'wrapText' => true],
        ]);
        $sheet->getRowDimension(5)->setRowHeight(30);
        foreach ([
            'A' => 8,
            'B' => 26,
            'C' => 19,
            'D' => 18,
            'E' => 20,
            'F' => 15,
            'G' => 48,
            'H' => 15,
            'I' => 14,
            'J' => 20,
        ] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $sheet->freezePane('A6');
        $sheet->setAutoFilter('A5:J5');

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(
            static function () use ($writer): void {
                $writer->save('php://output');
            },
            'Template List Smart M2M.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
        ]);

        try {
            $result = $this->importWorkbook($validated['file']);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'file' => 'File Excel tidak dapat dibaca. Gunakan template List Smart M2M yang tersedia.',
            ]);
        }

        return back()->with(
            'success',
            "Import selesai: {$result['created']} store baru ditambahkan dan {$result['updated']} store diperbarui.",
        );
    }

    /**
     * @return array{created: int, updated: int}
     */
    private function importWorkbook(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getSheetByName('MAP Sport') ?? $spreadsheet->getSheet(0);
        $headerColumns = $this->readHeaderColumns($sheet);

        foreach (['SERIAL NUMBER MODEM', 'IMEI', 'MAC ADDRESS', 'CUSTOMER', 'KODE', 'LOKASI SITE'] as $requiredHeader) {
            if (! isset($headerColumns[$requiredHeader])) {
                $this->fail("Kolom {$requiredHeader} tidak ditemukan pada baris 5.");
            }
        }

        /** @var EloquentCollection<int, Customer> $customers */
        $customers = Customer::query()->get();
        /** @var EloquentCollection<int, Store> $stores */
        $stores = Store::query()->get();
        $items = [];
        $seenTargets = [];
        $seenIdentifiers = ['serial_number_modem' => [], 'imei' => []];
        $lastRow = $sheet->getHighestDataRow();

        for ($rowNumber = 6; $rowNumber <= $lastRow; $rowNumber++) {
            $values = [];
            foreach ($headerColumns as $header => $columnIndex) {
                $values[$header] = trim($this->readCell($sheet, $columnIndex, $rowNumber));
            }

            if (count(array_filter($values, static fn (string $value): bool => $value !== '')) === 0) {
                continue;
            }

            $customerValue = mb_strtoupper($values['CUSTOMER'] ?? '');
            $customerMatches = $customers->filter(static fn (Customer $customer): bool =>
                mb_strtoupper($customer->short_name) === $customerValue
                || mb_strtoupper($customer->customer_code) === $customerValue
            );

            if ($customerMatches->count() !== 1) {
                $this->fail("Baris {$rowNumber}: CUSTOMER '{$values['CUSTOMER']}' tidak ditemukan atau tidak unik. Gunakan customer yang sudah ada.");
            }

            /** @var Customer $customer */
            $customer = $customerMatches->first();
            $sourceCodes = $this->splitStoreCodes($values['KODE'] ?? '');
            if ($sourceCodes === []) {
                $this->fail("Baris {$rowNumber}: KODE wajib diisi.");
            }

            $customerStores = $stores->where('customer_id', $customer->id);
            $storeMatches = $customerStores->filter(function (Store $store) use ($sourceCodes): bool {
                $knownCodes = [mb_strtoupper($store->store_code), ...$this->splitStoreCodes((string) $store->alias_codes)];

                return count(array_intersect($sourceCodes, $knownCodes)) > 0;
            });

            if ($storeMatches->count() > 1) {
                $this->fail("Baris {$rowNumber}: KODE '{$values['KODE']}' cocok ke lebih dari satu store.");
            }

            /** @var Store|null $store */
            $store = $storeMatches->first();
            if (! $store && count($sourceCodes) > 1) {
                $this->fail("Baris {$rowNumber}: KODE gabungan '{$values['KODE']}' belum ada di master. Masukkan satu kode store untuk membuat store baru.");
            }

            $storeCode = $store?->store_code ?? $sourceCodes[0];
            $targetKey = $customer->id . ':' . mb_strtoupper($storeCode);
            if (isset($seenTargets[$targetKey])) {
                $this->fail("Baris {$rowNumber}: Store {$storeCode} muncul lebih dari sekali dalam file.");
            }
            $seenTargets[$targetKey] = true;

            $serialNumber = $this->normalizeSerialNumber($values['SERIAL NUMBER MODEM'] ?? '', $rowNumber);
            $imei = $this->normalizeImei($values['IMEI'] ?? '', $rowNumber);
            $macAddress = $this->normalizeMacAddress($values['MAC ADDRESS'] ?? '', $rowNumber);
            if (! $store && trim($values['LOKASI SITE'] ?? '') === '') {
                $this->fail("Baris {$rowNumber}: LOKASI SITE wajib diisi untuk store baru.");
            }

            foreach (['serial_number_modem' => $serialNumber, 'imei' => $imei] as $field => $identifier) {
                if ($identifier === null) {
                    continue;
                }

                if (isset($seenIdentifiers[$field][$identifier])) {
                    $this->fail("Baris {$rowNumber}: {$field} duplikat dengan baris {$seenIdentifiers[$field][$identifier]}.");
                }
                $seenIdentifiers[$field][$identifier] = $rowNumber;

            }

            $items[] = [
                'row_number' => $rowNumber,
                'customer_id' => $customer->id,
                'store' => $store,
                'store_code' => $storeCode,
                'name' => trim($values['LOKASI SITE'] ?? ''),
                'monthly_quota' => trim($values['KUOTA AWAL'] ?? ''),
                'serial_number_modem' => $serialNumber,
                'imei' => $imei,
                'mac_address' => $macAddress,
            ];
        }

        if ($items === []) {
            $this->fail('Tidak ada baris data yang bisa diimpor. Isi data mulai dari baris 6.');
        }

        foreach (['serial_number_modem', 'imei'] as $field) {
            $identifiers = array_values(array_unique(array_filter(array_map(
                static fn (array $item): ?string => $item[$field],
                $items,
            ))));
            if ($identifiers === []) {
                continue;
            }

            $existingIdentifiers = Store::query()
                ->whereIn($field, $identifiers)
                ->get(['id', $field]);

            foreach ($existingIdentifiers as $existingStore) {
                foreach ($items as $item) {
                    if ($item[$field] === $existingStore->{$field} && $item['store']?->id !== $existingStore->id) {
                        $this->fail("Baris {$item['row_number']}: {$field} {$item[$field]} sudah dipakai store lain.");
                    }
                }
            }
        }

        $created = 0;
        $updated = 0;
        DB::transaction(function () use ($items, &$created, &$updated): void {
            foreach ($items as $item) {
                /** @var Store $store */
                $store = $item['store'] ?? new Store([
                    'customer_id' => $item['customer_id'],
                    'store_code' => $item['store_code'],
                    'name' => $item['name'],
                    'monthly_quota' => $item['monthly_quota'] ?: null,
                    'is_active' => true,
                ]);

                if ($item['store'] instanceof Store) {
                    if ($item['name'] !== '') {
                        $store->name = $item['name'];
                    }
                    if ($item['monthly_quota'] !== '') {
                        $store->monthly_quota = $item['monthly_quota'];
                    }
                    $updated++;
                } else {
                    $created++;
                }

                foreach (['serial_number_modem', 'imei', 'mac_address'] as $field) {
                    if ($item[$field] !== null) {
                        $store->{$field} = $item[$field];
                    }
                }

                $store->save();
            }
        });

        return ['created' => $created, 'updated' => $updated];
    }

    /**
     * @return array<string, int>
     */
    private function readHeaderColumns(Worksheet $sheet): array
    {
        $columns = [];
        $lastColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        for ($columnIndex = 1; $columnIndex <= $lastColumn; $columnIndex++) {
            $header = mb_strtoupper(trim($this->readCell($sheet, $columnIndex, 5)));
            if ($header !== '') {
                $columns[$header] = $columnIndex;
            }
        }

        return $columns;
    }

    private function readCell(Worksheet $sheet, int $columnIndex, int $rowNumber): string
    {
        return trim((string) $sheet->getCell(Coordinate::stringFromColumnIndex($columnIndex) . $rowNumber)->getFormattedValue());
    }

    /**
     * @return list<string>
     */
    private function splitStoreCodes(string $value): array
    {
        $codes = preg_split('/\s*[=&,]\s*/', mb_strtoupper(trim($value))) ?: [];

        return array_values(array_filter(array_map('trim', $codes), static fn (string $code): bool => $code !== ''));
    }

    private function normalizeSerialNumber(string $value, int $rowNumber): ?string
    {
        $value = mb_strtoupper(trim($value));
        if ($value === '') {
            return null;
        }

        preg_match_all('/[A-Z0-9]{10,}/', $value, $matches);
        $serialMatches = $matches[0] ?? [];
        $serialNumber = $serialMatches === [] ? $value : $serialMatches[array_key_last($serialMatches)];

        return $this->validateIdentifier($serialNumber, 'SERIAL NUMBER MODEM', 50, $rowNumber);
    }

    private function normalizeImei(string $value, int $rowNumber): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        preg_match_all('/\d{15}/', $value, $matches);
        $imeiMatches = $matches[0] ?? [];
        $imei = $imeiMatches === [] ? null : $imeiMatches[array_key_last($imeiMatches)];
        if (! is_string($imei)) {
            $this->fail("Baris {$rowNumber}: IMEI harus berisi 15 digit.");
        }

        return $imei;
    }

    private function normalizeMacAddress(string $value, int $rowNumber): ?string
    {
        $value = mb_strtoupper(trim($value));
        if ($value === '') {
            return null;
        }

        preg_match_all('/[A-F0-9]{12}/', $value, $matches);
        if (($matches[0] ?? []) === []) {
            preg_match_all('/[A-Z0-9]{12}/', $value, $matches);
        }

        $macMatches = $matches[0] ?? [];
        $macAddress = $macMatches === [] ? null : $macMatches[array_key_last($macMatches)];
        if (! is_string($macAddress)) {
            $compactValue = preg_replace('/\s+/', '', $value) ?? '';
            $macAddress = preg_match('/^[A-Z0-9]{12}$/', $compactValue) === 1 ? $compactValue : null;
        }

        if ($macAddress === null) {
            $this->fail("Baris {$rowNumber}: MAC ADDRESS harus berisi 12 karakter.");
        }

        return $macAddress;
    }

    private function validateIdentifier(string $value, string $label, int $maxLength, int $rowNumber): string
    {
        if (mb_strlen($value) > $maxLength) {
            $this->fail("Baris {$rowNumber}: {$label} maksimal {$maxLength} karakter.");
        }

        return $value;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
