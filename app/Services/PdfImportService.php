<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\ImportHistory;
use App\Models\MonthlyReport;
use App\Models\Store;
use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PdfImportService
{
    public function __construct(
        private readonly PdfReportParserService $parser,
        private readonly StoreMatcherService $storeMatcher,
        private readonly TicketClassifierService $classifier,
    ) {}

    public function createPreviewFromUpload(UploadedFile $file, User $admin, ?int $overrideCustomerId = null): ImportHistory
    {
        $storedPath = $file->store('imports', 'local');
        if ($storedPath === false) {
            throw new RuntimeException('Gagal menyimpan file PDF yang diunggah.');
        }

        $absolutePath = storage_path('app/private/' . $storedPath);
        if (! is_file($absolutePath)) {
            $absolutePath = storage_path('app/' . $storedPath);
        }

        $fileHash = hash_file('sha256', $absolutePath) ?: null;
        $parsed = $this->parser->parse($absolutePath);
        $meta = $parsed['metadata'];

        $customer = $this->resolveCustomer($overrideCustomerId, $meta['customer_code'] ?? null);

        $existingReport = null;
        $existingTicketNumbers = [];
        if ($customer) {
            $existingReport = MonthlyReport::query()
                ->where('customer_id', $customer->id)
                ->where('period_year', $meta['period_year'])
                ->where('period_month', $meta['period_month'])
                ->first();

            if ($existingReport) {
                $existingTicketNumbers = Ticket::query()
                    ->where('customer_id', $customer->id)
                    ->where('monthly_report_id', $existingReport->id)
                    ->pluck('ticket_number')
                    ->mapWithKeys(fn (string $num): array => [$num => true])
                    ->all();
            }
        }

        $seenInPdf = [];
        $rows = [];
        $validCount = 0;
        $needsValidationCount = 0;
        $duplicateCount = 0;

        foreach ($parsed['tickets'] as $idx => $ticketData) {
            $ticketNumber = (string) $ticketData['ticket_number'];
            $isDuplicate = isset($existingTicketNumbers[$ticketNumber]) || isset($seenInPdf[$ticketNumber]);
            $seenInPdf[$ticketNumber] = true;

            $storeMatch = $this->storeMatcher->match(
                $customer,
                (string) ($ticketData['raw_problem'] ?? ''),
                (string) ($ticketData['raw_reason'] ?? ''),
                (string) ($ticketData['raw_solution'] ?? ''),
            );

            $classification = $this->classifier->classify($ticketData, $storeMatch['has_no_store']);

            $status = $isDuplicate ? 'duplicate' : $classification['validation_status'];
            if ($isDuplicate) {
                $duplicateCount++;
            } elseif ($status === 'valid') {
                $validCount++;
            } else {
                $needsValidationCount++;
            }

            $rows[] = [
                'row_index' => $idx,
                'sequence_no' => $ticketData['sequence_no'],
                'ticket_number' => $ticketNumber,
                'source_page' => $ticketData['source_page'],
                'started_at' => $ticketData['started_at'],
                'finished_at' => $ticketData['finished_at'],
                'duration_minutes' => $ticketData['duration_minutes'],
                'raw_problem' => $ticketData['raw_problem'],
                'raw_reason' => $ticketData['raw_reason'],
                'raw_solution' => $ticketData['raw_solution'],
                'raw_text' => $ticketData['raw_text'],
                'problem_summary' => $classification['problem_summary'],
                'solution_summary' => $classification['solution_summary'],
                'category_id' => $classification['category_id'],
                'primary_store_id' => $storeMatch['primary_store_id'],
                'store_ids' => $storeMatch['store_ids'],
                'detected_store_code' => $storeMatch['detected_store_code'],
                'store_display_name' => $storeMatch['store_display_name'],
                'has_no_store' => $storeMatch['has_no_store'],
                'is_sla_eligible' => $classification['is_sla_eligible'],
                'sla_classification_note' => $classification['sla_classification_note'],
                'validation_status' => $status,
                'validation_notes' => $isDuplicate
                    ? 'Nomor tiket sudah ada di laporan customer & periode ini.'
                    : $classification['validation_notes'],
                'is_duplicate' => $isDuplicate,
                'skip_import' => $isDuplicate,
            ];
        }

        return ImportHistory::query()->create([
            'monthly_report_id' => $existingReport?->id,
            'customer_id' => $customer?->id,
            'uploaded_by' => $admin->id,
            'original_filename' => $file->getClientOriginalName(),
            'stored_path' => $storedPath,
            'file_hash' => $fileHash,
            'file_size' => (int) $file->getSize(),
            'pdf_pages' => $parsed['pages'],
            'extracted_count' => count($rows),
            'valid_count' => $validCount,
            'needs_validation_count' => $needsValidationCount,
            'duplicate_count' => $duplicateCount,
            'status' => 'preview',
            'preview_payload' => [
                'metadata' => $meta,
                'rows' => $rows,
            ],
        ]);
    }

    /**
     * Commit staged preview tickets into database inside an atomic transaction.
     *
     * @param  array<int|string, array<string, mixed>>  $editedRows
     */
    public function commitPreview(ImportHistory $importHistory, int $customerId, array $editedRows, User $admin): MonthlyReport
    {
        if ($importHistory->status === 'committed') {
            throw new RuntimeException('Import ini sudah pernah disimpan ke database.');
        }

        $payload = $importHistory->preview_payload ?? [];
        $meta = $payload['metadata'] ?? [];
        $originalRows = $payload['rows'] ?? [];

        if ($originalRows === []) {
            throw new RuntimeException('Tidak ada data tiket yang dapat disimpan dari preview ini.');
        }

        $customer = Customer::query()->findOrFail($customerId);

        return DB::transaction(function () use ($importHistory, $customer, $meta, $originalRows, $editedRows, $admin): MonthlyReport {
            $periodYear = (int) ($meta['period_year'] ?? now()->year);
            $periodMonth = (int) ($meta['period_month'] ?? now()->month);
            $from = $meta['period_from'] ?? Carbon::create($periodYear, $periodMonth, 1)->toDateString();
            $thru = $meta['period_thru'] ?? Carbon::create($periodYear, $periodMonth, 1)->endOfMonth()->toDateString();

            $report = MonthlyReport::query()->firstOrCreate(
                [
                    'customer_id' => $customer->id,
                    'period_year' => $periodYear,
                    'period_month' => $periodMonth,
                ],
                [
                    'period_label' => $meta['period_label'] ?? Carbon::create($periodYear, $periodMonth, 1)->translatedFormat('F Y'),
                    'period_from' => $from,
                    'period_thru' => $thru,
                    'pdf_total_tickets' => $meta['pdf_total_tickets'] ?? null,
                    'pdf_total_duration_minutes' => $meta['pdf_total_duration_minutes'] ?? null,
                    'pdf_performance_percent' => $meta['pdf_performance_percent'] ?? null,
                    'sla_goal_percent' => config('ticket_analytics.sla_goal_percent', 99.0),
                    'status' => 'finalized',
                    'created_by' => $admin->id,
                ],
            );

            $existingNumbers = Ticket::query()
                ->where('customer_id', $customer->id)
                ->where('monthly_report_id', $report->id)
                ->pluck('ticket_number')
                ->flip()
                ->all();

            $storesByCode = Store::query()
                ->where('customer_id', $customer->id)
                ->get()
                ->keyBy(fn (Store $s): string => strtoupper($s->store_code));

            $savedValid = 0;
            $savedNeedsVal = 0;
            $skippedDup = 0;

            foreach ($originalRows as $index => $orig) {
                $edit = $editedRows[$index] ?? [];
                $skip = ! empty($edit['skip_import']) || ! empty($orig['is_duplicate']);
                $ticketNumber = trim((string) ($edit['ticket_number'] ?? $orig['ticket_number']));

                if ($skip || $ticketNumber === '' || isset($existingNumbers[$ticketNumber])) {
                    $skippedDup++;

                    continue;
                }

                $existingNumbers[$ticketNumber] = true;

                $hasNoStore = ! empty($edit['has_no_store']);
                $storeCode = strtoupper(trim((string) ($edit['detected_store_code'] ?? $orig['detected_store_code'] ?? '-')));
                $storeDisplay = trim((string) ($edit['store_display_name'] ?? $orig['store_display_name'] ?? '-'));
                $primaryStoreId = $orig['primary_store_id'] ?? null;
                $storeIds = $orig['store_ids'] ?? [];

                if ($hasNoStore || $storeCode === '' || $storeCode === '-') {
                    $hasNoStore = true;
                    $storeCode = '-';
                    $storeDisplay = '-';
                    $primaryStoreId = null;
                    $storeIds = [];
                } elseif (isset($storesByCode[$storeCode])) {
                    $matchedStore = $storesByCode[$storeCode];
                    $primaryStoreId = $matchedStore->id;
                    if (! in_array($matchedStore->id, $storeIds, true)) {
                        $storeIds = [$matchedStore->id];
                    }
                    if ($storeDisplay === '' || $storeDisplay === '-') {
                        $storeDisplay = trim($matchedStore->store_code . ' ' . $matchedStore->name);
                    }
                }

                $categoryId = ! empty($edit['category_id']) ? (int) $edit['category_id'] : ($orig['category_id'] ?? null);
                $startedAt = $this->parseSafeDatetime((string) ($edit['started_at'] ?? $orig['started_at'] ?? ''));
                $finishedAt = $this->parseSafeDatetime((string) ($edit['finished_at'] ?? $orig['finished_at'] ?? ''));
                $duration = max(0, (int) ($edit['duration_minutes'] ?? $orig['duration_minutes'] ?? 0));

                if ($startedAt === null) {
                    $startedAt = Carbon::parse($from)->startOfDay();
                    $needsValidation = true;
                } else {
                    $needsValidation = $categoryId === null || $hasNoStore;
                }

                $validationStatus = $needsValidation ? 'needs_validation' : 'valid';
                if ($validationStatus === 'valid') {
                    $savedValid++;
                } else {
                    $savedNeedsVal++;
                }

                $ticket = Ticket::query()->create([
                    'monthly_report_id' => $report->id,
                    'customer_id' => $customer->id,
                    'import_history_id' => $importHistory->id,
                    'category_id' => $categoryId,
                    'primary_store_id' => $primaryStoreId,
                    'sequence_no' => $orig['sequence_no'] ?? null,
                    'ticket_number' => $ticketNumber,
                    'started_at' => $startedAt,
                    'finished_at' => $finishedAt,
                    'duration_minutes' => $duration,
                    'source_page' => (int) ($orig['source_page'] ?? 1),
                    'raw_problem' => $orig['raw_problem'] ?? null,
                    'raw_reason' => $orig['raw_reason'] ?? null,
                    'raw_solution' => $orig['raw_solution'] ?? null,
                    'raw_text' => $orig['raw_text'] ?? null,
                    'problem_summary' => trim((string) ($edit['problem_summary'] ?? $orig['problem_summary'] ?? '-')),
                    'solution_summary' => trim((string) ($edit['solution_summary'] ?? $orig['solution_summary'] ?? '-')),
                    'detected_store_code' => $storeCode,
                    'store_display_name' => $storeDisplay,
                    'has_no_store' => $hasNoStore,
                    'is_sla_eligible' => ! empty($edit['is_sla_eligible']),
                    'sla_classification_note' => $orig['sla_classification_note'] ?? null,
                    'validation_status' => $validationStatus,
                    'validation_notes' => $orig['validation_notes'] ?? null,
                    'validated_by' => $validationStatus === 'valid' ? $admin->id : null,
                    'validated_at' => $validationStatus === 'valid' ? now() : null,
                ]);

                if ($storeIds !== []) {
                    $pivot = [];
                    foreach ($storeIds as $storeId) {
                        $pivot[(int) $storeId] = ['is_primary' => ((int) $storeId === (int) $primaryStoreId)];
                    }
                    $ticket->stores()->sync($pivot);
                }
            }

            $importHistory->update([
                'monthly_report_id' => $report->id,
                'customer_id' => $customer->id,
                'valid_count' => $savedValid,
                'needs_validation_count' => $savedNeedsVal,
                'duplicate_count' => $skippedDup,
                'status' => 'committed',
                'committed_at' => now(),
            ]);

            return $report;
        });
    }

    private function resolveCustomer(?int $overrideCustomerId, ?string $customerCode): ?Customer
    {
        if ($overrideCustomerId) {
            return Customer::query()->find($overrideCustomerId);
        }

        if ($customerCode) {
            return Customer::query()->where('customer_code', $customerCode)->first();
        }

        return null;
    }

    private function parseSafeDatetime(string $value): ?Carbon
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        try {
            return Carbon::parse($trimmed);
        } catch (\Throwable) {
            return null;
        }
    }
}

