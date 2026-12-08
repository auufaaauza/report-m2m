@extends('layouts.app')

@section('title', 'Preview & Validasi Import PDF')
@section('header', 'Preview & Validasi Ekstraksi PDF')

@section('content')
<div
    x-data="{
        customerId: '{{ old('customer_id', $importHistory->customer_id) }}',
        rows: @js($rows),
        storesByCustomer: @js($storesByCustomer),
        filterMode: 'all',
        rawModalOpen: false,
        activeRawRow: null,
        submitting: false,
        get activeStores() {
            return this.storesByCustomer[this.customerId] || [];
        },
        get filteredRows() {
            if (this.filterMode === 'needs_validation') {
                return this.rows.filter(r => r.validation_status === 'needs_validation' && !r.skip_import);
            }
            if (this.filterMode === 'duplicate') {
                return this.rows.filter(r => r.is_duplicate);
            }
            if (this.filterMode === 'no_store') {
                return this.rows.filter(r => r.has_no_store);
            }
            return this.rows;
        },
        applyStoreCode(row) {
            const code = (row.detected_store_code || '').trim().toUpperCase();
            if (!code || code === '-') {
                row.has_no_store = true;
                row.store_display_name = '-';
                return;
            }
            row.has_no_store = false;
            const found = this.activeStores.find(s => s.code === code);
            if (found) {
                row.store_display_name = found.label;
                row.primary_store_id = found.id;
            }
        },
        toggleNoStore(row) {
            if (row.has_no_store) {
                row.detected_store_code = '-';
                row.store_display_name = '-';
                row.primary_store_id = null;
            }
        },
        openRaw(row) {
            this.activeRawRow = row;
            this.rawModalOpen = true;
        },
        submitImport(e) {
            if (!this.customerId) {
                e.preventDefault();
                alert('Pilih Customer terlebih dahulu sebelum menyimpan.');
                return;
            }
            this.submitting = true;
            this.$refs.payloadInput.value = JSON.stringify(this.rows.map(r => ({
                ticket_number: r.ticket_number,
                detected_store_code: r.detected_store_code,
                store_display_name: r.store_display_name,
                has_no_store: !!r.has_no_store,
                problem_summary: r.problem_summary,
                solution_summary: r.solution_summary,
                category_id: r.category_id,
                started_at: r.started_at,
                finished_at: r.finished_at,
                duration_minutes: r.duration_minutes,
                is_sla_eligible: !!r.is_sla_eligible,
                skip_import: !!r.skip_import
            })));
        }
    }"
    class="space-y-5"
>
    <!-- Summary Metadata Card -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-[#0787A5]">{{ $importHistory->original_filename }}</div>
                <h2 class="mt-1 text-lg font-bold text-slate-900">
                    {{ $metadata['customer_name'] ?? 'Customer belum teridentifikasi' }}
                    <span class="text-sm font-mono font-normal text-slate-500">({{ $metadata['customer_code'] ?? '-' }})</span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Periode PDF: <strong class="text-slate-700">{{ $metadata['period_label'] ?? '-' }}</strong>
                    ({{ $metadata['period_from'] ?? '-' }} s/d {{ $metadata['period_thru'] ?? '-' }}) &middot;
                    {{ $importHistory->pdf_pages }} halaman &middot;
                    Info PDF: {{ $metadata['pdf_total_tickets'] ?? '-' }} tiket / {{ number_format((int) ($metadata['pdf_total_duration_minutes'] ?? 0)) }} menit
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <button type="button" @click="filterMode = 'all'"
                        :class="filterMode === 'all' ? 'bg-[#182B72] text-white' : 'bg-slate-100 text-slate-700'"
                        class="px-3 py-1.5 rounded-lg font-medium cursor-pointer">
                    Semua ({{ count($rows) }})
                </button>
                <button type="button" @click="filterMode = 'needs_validation'"
                        :class="filterMode === 'needs_validation' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-800'"
                        class="px-3 py-1.5 rounded-lg font-medium cursor-pointer">
                    Perlu Validasi ({{ $importHistory->needs_validation_count }})
                </button>
                <button type="button" @click="filterMode = 'no_store'"
                        :class="filterMode === 'no_store' ? 'bg-slate-700 text-white' : 'bg-slate-100 text-slate-700'"
                        class="px-3 py-1.5 rounded-lg font-medium cursor-pointer">
                    Tanpa Store
                </button>
                <button type="button" @click="filterMode = 'duplicate'"
                        :class="filterMode === 'duplicate' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-700'"
                        class="px-3 py-1.5 rounded-lg font-medium cursor-pointer">
                    Duplikat ({{ $importHistory->duplicate_count }})
                </button>
            </div>
        </div>

        <form method="POST" action="{{ route('imports.commit', $importHistory) }}" @submit="submitImport($event)" class="mt-4 pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            @csrf
            <input type="hidden" name="payload_json" x-ref="payloadInput">

            <div class="flex items-center gap-2">
                <label class="text-xs font-semibold text-slate-700 whitespace-nowrap">Customer Tujuan:</label>
                <select name="customer_id" x-model="customerId" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="">-- Pilih Customer --</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}">{{ $customer->customer_code }} — {{ $customer->name }} ({{ $customer->short_name }})</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    :disabled="submitting"
                    class="px-5 py-2.5 rounded-xl bg-[#182B72] hover:bg-[#0787A5] btn-primary disabled:opacity-60 text-white text-sm font-semibold transition cursor-pointer"
                >
                    <span x-text="submitting ? 'Menyimpan...' : 'Simpan Permanen ke Database'"></span>
                </button>
            </div>
        </form>
        <div class="mt-2 flex justify-end">
            <form method="POST" action="{{ route('imports.cancel', $importHistory) }}" onsubmit="return confirm('Batalkan preview import ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-xs text-slate-500 hover:text-rose-600 cursor-pointer">Batalkan Preview</button>
            </form>
        </div>
    </div>

    <!-- Datalist for store codes -->
    <datalist id="customer-stores-datalist">
        <template x-for="st in activeStores" :key="st.id">
            <option :value="st.code" x-text="st.label"></option>
        </template>
    </datalist>

    <!-- Editable Preview Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-[#182B72] text-white uppercase">
                    <tr>
                        <th class="px-3 py-3 text-left">Skip</th>
                        <th class="px-3 py-3 text-left">No / Tiket / Hal</th>
                        <th class="px-3 py-3 text-left">Mulai & Durasi</th>
                        <th class="px-3 py-3 text-left">Kode & Nama Store</th>
                        <th class="px-3 py-3 text-left">Masalah & Penyelesaian</th>
                        <th class="px-3 py-3 text-left">Kategori & SLA</th>
                        <th class="px-3 py-3 text-center">Audit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="row in filteredRows" :key="row.row_index">
                        <tr :class="row.is_duplicate ? 'bg-rose-50/40' : (row.validation_status === 'needs_validation' ? 'bg-amber-50/40' : 'hover:bg-slate-50')">
                            <td class="px-3 py-3 align-top">
                                <input type="checkbox" x-model="row.skip_import" class="rounded border-slate-300 text-rose-600">
                                <div x-show="row.is_duplicate" class="mt-1 text-[10px] font-semibold text-rose-600">DUPLIKAT</div>
                            </td>
                            <td class="px-3 py-3 align-top whitespace-nowrap">
                                <div class="text-[11px] text-slate-400">#<span x-text="row.sequence_no ?? '-'"></span> &middot; Hal <span x-text="row.source_page"></span></div>
                                <input type="text" x-model="row.ticket_number" class="mt-1 w-24 rounded-lg border border-slate-300 px-2 py-1 font-mono text-xs">
                            </td>
                            <td class="px-3 py-3 align-top space-y-1.5">
                                <input type="text" x-model="row.started_at" class="w-36 rounded-lg border border-slate-300 px-2 py-1 font-mono text-[11px]" placeholder="YYYY-MM-DD HH:MM:SS">
                                <div class="flex items-center gap-1">
                                    <input type="number" min="0" x-model.number="row.duration_minutes" class="w-20 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                    <span class="text-slate-500">mnt</span>
                                </div>
                            </td>
                            <td class="px-3 py-3 align-top space-y-1.5 min-w-[210px]">
                                <div class="flex items-center gap-1.5">
                                    <input type="text" list="customer-stores-datalist" x-model="row.detected_store_code" @change="applyStoreCode(row)" :disabled="row.has_no_store"
                                           class="w-20 rounded-lg border border-slate-300 px-2 py-1 font-mono uppercase text-xs disabled:bg-slate-100">
                                    <label class="inline-flex items-center gap-1 text-[11px] text-slate-600 whitespace-nowrap">
                                        <input type="checkbox" x-model="row.has_no_store" @change="toggleNoStore(row)" class="rounded border-slate-300">
                                        Tanpa Store
                                    </label>
                                </div>
                                <input type="text" x-model="row.store_display_name" :disabled="row.has_no_store"
                                       class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs disabled:bg-slate-100">
                            </td>
                            <td class="px-3 py-3 align-top space-y-1.5 min-w-[260px]">
                                <input type="text" x-model="row.problem_summary" class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs" placeholder="Masalah">
                                <input type="text" x-model="row.solution_summary" class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs" placeholder="Penyelesaian">
                            </td>
                            <td class="px-3 py-3 align-top space-y-1.5 min-w-[160px]">
                                <select x-model="row.category_id" class="w-full rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                    <option value="">-- Perlu Validasi --</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                                    @endforeach
                                </select>
                                <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-700">
                                    <input type="checkbox" x-model="row.is_sla_eligible" class="rounded border-slate-300 text-[#182B72]">
                                    <span>Hitung SLA</span>
                                </label>
                                <div x-show="row.validation_notes" x-text="row.validation_notes" class="text-[10px] text-amber-700 leading-tight"></div>
                            </td>
                            <td class="px-3 py-3 align-top text-center">
                                <button type="button" @click="openRaw(row)" class="px-2.5 py-1 rounded-lg border border-slate-300 text-[11px] text-slate-700 hover:bg-slate-100 cursor-pointer">
                                    Teks PDF
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Raw PDF Text Modal -->
    <div x-show="rawModalOpen" x-transition class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4" style="display: none;">
        <div @click.outside="rawModalOpen = false" class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h3 class="text-base font-semibold text-slate-900">
                    Teks Asli PDF — Tiket <span class="font-mono" x-text="activeRawRow?.ticket_number"></span>
                    (Halaman <span x-text="activeRawRow?.source_page"></span>)
                </h3>
                <button type="button" @click="rawModalOpen = false" class="text-slate-400 hover:text-slate-700 text-lg">&times;</button>
            </div>
            <div class="space-y-3 text-xs">
                <div>
                    <div class="font-semibold text-slate-600 mb-1">Problem (Raw):</div>
                    <pre class="bg-slate-50 border border-slate-200 rounded-xl p-3 whitespace-pre-wrap font-sans text-slate-800" x-text="activeRawRow?.raw_problem || '-'"></pre>
                </div>
                <div>
                    <div class="font-semibold text-slate-600 mb-1">Reason (Raw):</div>
                    <pre class="bg-slate-50 border border-slate-200 rounded-xl p-3 whitespace-pre-wrap font-sans text-slate-800" x-text="activeRawRow?.raw_reason || '-'"></pre>
                </div>
                <div>
                    <div class="font-semibold text-slate-600 mb-1">Solution (Raw):</div>
                    <pre class="bg-slate-50 border border-slate-200 rounded-xl p-3 whitespace-pre-wrap font-sans text-slate-800" x-text="activeRawRow?.raw_solution || '-'"></pre>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

