<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\ImportHistory;
use App\Models\Store;
use App\Models\User;
use App\Services\PdfImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class ImportController extends Controller
{
    public function __construct(
        private readonly PdfImportService $importService,
    ) {}

    public function index(): View
    {
        $histories = ImportHistory::query()
            ->with(['customer', 'uploader', 'monthlyReport'])
            ->latest()
            ->paginate(15);

        $customers = Customer::query()->where('is_active', true)->orderBy('customer_code')->get();

        return view('imports.index', [
            'histories' => $histories,
            'customers' => $customers,
        ]);
    }

    public function upload(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pdf_file' => ['required', 'file', 'mimes:pdf', 'max:20480'],
            'customer_id' => ['nullable', 'exists:customers,id'],
        ], [
            'pdf_file.required' => 'Pilih file laporan PDF terlebih dahulu.',
            'pdf_file.mimes' => 'Format file harus berupa PDF.',
            'pdf_file.max' => 'Ukuran file PDF maksimal 20 MB.',
        ]);

        try {
            /** @var User $admin */
            $admin = $request->user();
            $history = $this->importService->createPreviewFromUpload(
                $request->file('pdf_file'),
                $admin,
                isset($validated['customer_id']) ? (int) $validated['customer_id'] : null,
            );

            return redirect()
                ->route('imports.preview', $history)
                ->with('success', "Berhasil mengekstrak {$history->extracted_count} tiket dari PDF ({$history->pdf_pages} halaman). Silakan periksa & validasi sebelum menyimpan.");
        } catch (Throwable $e) {
            return back()->withErrors(['pdf_file' => 'Gagal memproses PDF: ' . $e->getMessage()]);
        }
    }

    public function preview(ImportHistory $importHistory): View|RedirectResponse
    {
        if ($importHistory->status === 'committed') {
            return redirect()
                ->route('tickets.index', ['import_history_id' => $importHistory->id])
                ->with('warning', 'Import ini sudah disimpan ke database.');
        }

        $payload = $importHistory->preview_payload ?? [];
        $customers = Customer::query()->where('is_active', true)->orderBy('customer_code')->get();
        $categories = Category::query()->where('is_active', true)->orderBy('sort_order')->get();

        $storesByCustomer = Store::query()
            ->where('is_active', true)
            ->orderBy('store_code')
            ->get()
            ->groupBy('customer_id')
            ->map(fn ($group) => $group->map(fn (Store $s): array => [
                'id' => $s->id,
                'code' => $s->store_code,
                'label' => trim($s->store_code . ' ' . $s->name),
            ])->values())
            ->all();

        return view('imports.preview', [
            'importHistory' => $importHistory,
            'metadata' => $payload['metadata'] ?? [],
            'rows' => $payload['rows'] ?? [],
            'customers' => $customers,
            'categories' => $categories,
            'storesByCustomer' => $storesByCustomer,
        ]);
    }

    public function commit(Request $request, ImportHistory $importHistory): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'payload_json' => ['nullable', 'string'],
            'rows' => ['nullable', 'array'],
        ]);

        $editedRows = [];
        if (! empty($validated['payload_json'])) {
            $decoded = json_decode($validated['payload_json'], true);
            if (is_array($decoded)) {
                $editedRows = $decoded;
            }
        } elseif (is_array($request->input('rows'))) {
            $editedRows = $request->input('rows');
        }

        try {
            /** @var User $admin */
            $admin = $request->user();
            $report = $this->importService->commitPreview(
                $importHistory,
                (int) $validated['customer_id'],
                $editedRows,
                $admin,
            );

            return redirect()
                ->route('reports.index', [
                    'customer_id' => $report->customer_id,
                    'month' => $report->period_month,
                    'year' => $report->period_year,
                ])
                ->with('success', "Import berhasil disimpan untuk {$report->period_label} ({$importHistory->fresh()->valid_count} valid, {$importHistory->fresh()->needs_validation_count} perlu validasi, {$importHistory->fresh()->duplicate_count} dilewati/duplikat).");
        } catch (Throwable $e) {
            return back()->withErrors(['commit' => 'Gagal menyimpan data import: ' . $e->getMessage()]);
        }
    }

    public function cancel(ImportHistory $importHistory): RedirectResponse
    {
        if ($importHistory->status === 'preview') {
            $importHistory->update(['status' => 'cancelled']);
        }

        return redirect()
            ->route('imports.index')
            ->with('success', 'Preview import dibatalkan.');
    }
}

