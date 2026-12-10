<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Store;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $dateFilters = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $search = trim((string) $request->query('search', ''));
        $reason = trim((string) $request->query('reason', ''));
        $customerId = $request->integer('customer_id') ?: null;
        $uncategorizedFilter = $request->query('category_id') === 'uncategorized';
        $categoryId = $request->integer('category_id') ?: null;
        $storeId = $request->integer('store_id') ?: null;
        $month = $request->integer('month') ?: null;
        $year = $request->integer('year') ?: null;
        $dateFrom = $dateFilters['date_from'] ?? null;
        $dateTo = $dateFilters['date_to'] ?? null;
        $validationStatus = $request->query('validation_status');
        $slaFilter = $request->query('sla');
        $noStoreFilter = $request->boolean('has_no_store');
        $sortChoices = [
            'duration_desc' => ['duration_minutes', 'desc'],
            'duration_asc' => ['duration_minutes', 'asc'],
            'started_at_desc' => ['started_at', 'desc'],
            'started_at_asc' => ['started_at', 'asc'],
            'ticket_number_asc' => ['ticket_number', 'asc'],
        ];
        $sortChoice = (string) $request->query('sort_choice', '');
        $sort = (string) $request->query('sort', 'started_at');
        $direction = strtolower((string) $request->query('direction', 'desc')) === 'asc' ? 'asc' : 'desc';

        if (isset($sortChoices[$sortChoice])) {
            [$sort, $direction] = $sortChoices[$sortChoice];
        } else {
            $sortChoice = match ([$sort, $direction]) {
                ['duration_minutes', 'desc'] => 'duration_desc',
                ['duration_minutes', 'asc'] => 'duration_asc',
                ['started_at', 'asc'] => 'started_at_asc',
                ['ticket_number', 'asc'] => 'ticket_number_asc',
                default => 'started_at_desc',
            };
        }

        $allowedSorts = ['ticket_number', 'started_at', 'duration_minutes', 'detected_store_code', 'validation_status'];
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'started_at';
        }

        $tickets = Ticket::query()
            ->with(['customer', 'category', 'primaryStore', 'monthlyReport'])
            ->when($customerId !== null, fn ($q) => $q->where('customer_id', $customerId))
            ->when($uncategorizedFilter, fn ($q) => $q->whereNull('category_id'))
            ->when(! $uncategorizedFilter && $categoryId !== null, fn ($q) => $q->where('category_id', $categoryId))
            ->when($storeId !== null, function ($q) use ($storeId): void {
                $q->where(function ($sub) use ($storeId): void {
                    $sub->where('primary_store_id', $storeId)
                        ->orWhereHas('stores', fn ($sq) => $sq->where('stores.id', $storeId));
                });
            })
            ->when($month !== null && $year !== null, function ($q) use ($month, $year): void {
                $q->whereHas('monthlyReport', function ($rq) use ($month, $year): void {
                    $rq->where('period_month', $month)->where('period_year', $year);
                });
            })
            ->when($dateFrom, fn ($q) => $q->whereDate('started_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('started_at', '<=', $dateTo))
            ->when(in_array($validationStatus, ['valid', 'needs_validation'], true), fn ($q) => $q->where('validation_status', $validationStatus))
            ->when($slaFilter === 'eligible', fn ($q) => $q->where('is_sla_eligible', true))
            ->when($slaFilter === 'non_sla', fn ($q) => $q->where('is_sla_eligible', false))
            ->when($noStoreFilter, fn ($q) => $q->where('has_no_store', true))
            ->when($reason !== '', fn ($q) => $q->where('raw_reason', 'like', "%{$reason}%"))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('ticket_number', 'like', "%{$search}%")
                        ->orWhere('detected_store_code', 'like', "%{$search}%")
                        ->orWhere('store_display_name', 'like', "%{$search}%")
                        ->orWhere('problem_summary', 'like', "%{$search}%")
                        ->orWhere('solution_summary', 'like', "%{$search}%");
                });
            })
            ->orderBy($sort, $direction)
            ->when($sort !== 'started_at', fn ($q) => $q->orderBy('started_at', 'desc'))
            ->orderBy('id', 'asc')
            ->paginate(25)
            ->withQueryString();

        return view('tickets.index', [
            'tickets' => $tickets,
            'customers' => Customer::query()->orderBy('customer_code')->get(),
            'categories' => Category::query()->orderBy('sort_order')->get(),
            'stores' => Store::query()
                ->when($customerId !== null, fn ($q) => $q->where('customer_id', $customerId))
                ->orderBy('store_code')
                ->get(),
            'filters' => [
                'search' => $search,
                'reason' => $reason,
                'customer_id' => $customerId,
                'category_id' => $uncategorizedFilter ? 'uncategorized' : $categoryId,
                'store_id' => $storeId,
                'month' => $month,
                'year' => $year,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'validation_status' => $validationStatus,
                'sla' => $slaFilter,
                'has_no_store' => $noStoreFilter,
                'sort' => $sort,
                'direction' => $direction,
                'sort_choice' => $sortChoice,
            ],
        ]);
    }

    public function show(Ticket $ticket): View
    {
        $ticket->load(['customer', 'category', 'primaryStore', 'stores', 'monthlyReport', 'importHistory', 'validator']);

        return view('tickets.show', [
            'ticket' => $ticket,
        ]);
    }

    public function bulkEdit(Request $request): View|RedirectResponse
    {
        $validated = $request->validate([
            'ticket_ids' => ['required', 'array', 'min:1', 'max:100'],
            'ticket_ids.*' => ['required', 'integer', 'distinct', 'exists:tickets,id'],
        ]);

        $tickets = Ticket::query()
            ->with(['customer', 'category', 'primaryStore'])
            ->whereIn('id', $validated['ticket_ids'])
            ->orderBy('started_at')
            ->get();

        if ($tickets->isEmpty()) {
            return redirect()->route('tickets.index')->withErrors(['ticket_ids' => 'Pilih setidaknya satu tiket.']);
        }

        $storesByCustomer = Store::query()
            ->where('is_active', true)
            ->whereIn('customer_id', $tickets->pluck('customer_id')->unique())
            ->orderBy('store_code')
            ->get()
            ->groupBy('customer_id');

        return view('tickets.bulk-edit', [
            'tickets' => $tickets,
            'categories' => Category::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'storesByCustomer' => $storesByCustomer,
        ]);
    }

    public function bulkUpdate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tickets' => ['required', 'array', 'min:1', 'max:100'],
            'tickets.*.id' => ['required', 'integer', 'distinct', 'exists:tickets,id'],
            'tickets.*.primary_store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'tickets.*.category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'tickets.*.problem_summary' => ['required', 'string', 'max:2000'],
            'tickets.*.solution_summary' => ['required', 'string', 'max:2000'],
            'tickets.*.started_at' => ['required', 'date'],
            'tickets.*.finished_at' => ['nullable', 'date'],
            'tickets.*.duration_minutes' => ['required', 'integer', 'min:0'],
            'tickets.*.is_sla_eligible' => ['required', 'boolean'],
            'tickets.*.validation_status' => ['required', Rule::in(['valid', 'needs_validation'])],
        ]);

        $tickets = Ticket::query()
            ->whereIn('id', collect($validated['tickets'])->pluck('id'))
            ->get()
            ->keyBy('id');

        if ($tickets->count() !== count($validated['tickets'])) {
            throw ValidationException::withMessages(['tickets' => 'Daftar tiket berubah. Muat ulang halaman lalu coba lagi.']);
        }

        foreach ($validated['tickets'] as $row) {
            if (empty($row['primary_store_id'])) {
                continue;
            }

            $store = Store::query()->find($row['primary_store_id']);
            if (! $store || (int) $store->customer_id !== (int) $tickets[$row['id']]->customer_id) {
                throw ValidationException::withMessages([
                    "tickets.{$row['id']}.primary_store_id" => 'Store harus berasal dari customer tiket tersebut.',
                ]);
            }
        }

        DB::transaction(function () use ($validated, $tickets, $request): void {
            foreach ($validated['tickets'] as $row) {
                $ticket = $tickets[$row['id']];
                $store = ! empty($row['primary_store_id']) ? Store::query()->find($row['primary_store_id']) : null;

                $ticket->update([
                    'primary_store_id' => $store?->id,
                    'detected_store_code' => $store?->store_code ?? '-',
                    'store_display_name' => $store ? trim($store->store_code . ' ' . $store->name) : '-',
                    'has_no_store' => $store === null,
                    'category_id' => $row['category_id'] ?: null,
                    'problem_summary' => $row['problem_summary'],
                    'solution_summary' => $row['solution_summary'],
                    'started_at' => Carbon::parse($row['started_at']),
                    'finished_at' => ! empty($row['finished_at']) ? Carbon::parse($row['finished_at']) : null,
                    'duration_minutes' => (int) $row['duration_minutes'],
                    'is_sla_eligible' => (bool) $row['is_sla_eligible'],
                    'validation_status' => $row['validation_status'],
                    'validated_by' => $request->user()?->id,
                    'validated_at' => now(),
                ]);

                if ($store) {
                    $ticket->stores()->sync([$store->id => ['is_primary' => true]]);
                } else {
                    $ticket->stores()->detach();
                }
            }
        });

        return redirect()->route('tickets.index')->with('success', count($validated['tickets']) . ' tiket berhasil diperbarui.');
    }

    public function edit(Ticket $ticket): View
    {
        $ticket->load(['customer', 'category', 'primaryStore', 'stores', 'monthlyReport']);

        $stores = Store::query()
            ->where('customer_id', $ticket->customer_id)
            ->where('is_active', true)
            ->orderBy('store_code')
            ->get();

        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return view('tickets.edit', [
            'ticket' => $ticket,
            'stores' => $stores,
            'categories' => $categories,
        ]);
    }

    public function update(Request $request, Ticket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'exists:categories,id'],
            'primary_store_id' => ['nullable', 'exists:stores,id'],
            'detected_store_code' => ['nullable', 'string', 'max:40'],
            'store_display_name' => ['nullable', 'string', 'max:255'],
            'has_no_store' => ['sometimes', 'boolean'],
            'problem_summary' => ['required', 'string', 'max:2000'],
            'solution_summary' => ['required', 'string', 'max:2000'],
            'started_at' => ['required', 'date'],
            'finished_at' => ['nullable', 'date'],
            'duration_minutes' => ['required', 'integer', 'min:0'],
            'is_sla_eligible' => ['sometimes', 'boolean'],
            'validation_status' => ['required', Rule::in(['valid', 'needs_validation'])],
            'validation_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $hasNoStore = $request->boolean('has_no_store');
        $primaryStoreId = $hasNoStore ? null : ($validated['primary_store_id'] ?: null);
        $detectedCode = $hasNoStore ? '-' : strtoupper(trim((string) ($validated['detected_store_code'] ?? '')));
        $storeDisplay = $hasNoStore ? '-' : trim((string) ($validated['store_display_name'] ?? ''));

        if (! $hasNoStore && $primaryStoreId) {
            $store = Store::query()->find($primaryStoreId);
            if ($store) {
                $detectedCode = $store->store_code;
                if ($storeDisplay === '' || $storeDisplay === '-') {
                    $storeDisplay = trim($store->store_code . ' ' . $store->name);
                }
            }
        }

        $ticket->update([
            'category_id' => $validated['category_id'] ?: null,
            'primary_store_id' => $primaryStoreId,
            'detected_store_code' => $detectedCode !== '' ? $detectedCode : '-',
            'store_display_name' => $storeDisplay !== '' ? $storeDisplay : '-',
            'has_no_store' => $hasNoStore,
            'problem_summary' => $validated['problem_summary'],
            'solution_summary' => $validated['solution_summary'],
            'started_at' => Carbon::parse($validated['started_at']),
            'finished_at' => ! empty($validated['finished_at']) ? Carbon::parse($validated['finished_at']) : null,
            'duration_minutes' => (int) $validated['duration_minutes'],
            'is_sla_eligible' => $request->boolean('is_sla_eligible'),
            'validation_status' => $validated['validation_status'],
            'validation_notes' => $validated['validation_notes'] ?? null,
            'validated_by' => $request->user()?->id,
            'validated_at' => now(),
        ]);

        if ($primaryStoreId) {
            $ticket->stores()->sync([$primaryStoreId => ['is_primary' => true]]);
        } else {
            $ticket->stores()->detach();
        }

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', "Tiket {$ticket->ticket_number} berhasil diperbarui.");
    }

    public function destroy(Ticket $ticket): RedirectResponse
    {
        $number = $ticket->ticket_number;
        $ticket->delete();

        return redirect()
            ->route('tickets.index')
            ->with('success', "Tiket {$number} berhasil dihapus.");
    }
}

