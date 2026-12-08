@extends('layouts.app')

@section('title', 'Edit Tiket ' . $ticket->ticket_number)
@section('header', 'Koreksi Tiket #' . $ticket->ticket_number)

@section('content')
<div class="max-w-3xl bg-white rounded-2xl border border-slate-200 shadow-sm p-6"
     x-data="{
        hasNoStore: {{ old('has_no_store', $ticket->has_no_store) ? 'true' : 'false' }},
        primaryStoreId: '{{ old('primary_store_id', $ticket->primary_store_id) }}',
        stores: @js($stores->map(fn ($s) => ['id' => (string) $s->id, 'code' => $s->store_code, 'name' => $s->name, 'label' => trim($s->store_code . ' ' . $s->name)])->values()),
        storeCode: @js(old('detected_store_code', $ticket->detected_store_code)),
        storeName: @js(old('store_display_name', $ticket->store_display_name)),
        storeSearch: '',
        storeResultsOpen: false,
        get filteredStores() {
            const query = this.storeSearch.trim().toLocaleLowerCase();
            if (query.length < 2) return [];
            return this.stores.filter(store =>
                store.code.toLocaleLowerCase().includes(query) ||
                store.name.toLocaleLowerCase().includes(query)
            ).slice(0, 10);
        },
        init() {
            const selected = this.stores.find(store => store.id === this.primaryStoreId);
            this.storeSearch = selected ? selected.label : '';
        },
        searchStore() {
            this.primaryStoreId = '';
            this.storeCode = '';
            this.storeName = '';
            this.hasNoStore = false;
            this.storeResultsOpen = true;
        },
        selectStore(store) {
            this.primaryStoreId = store.id;
            this.storeCode = store.code;
            this.storeName = store.label;
            this.storeSearch = store.label;
            this.hasNoStore = false;
            this.storeResultsOpen = false;
        },
        selectStoreByLabel() {
            const selected = this.stores.find(store => store.label === this.storeSearch);
            if (selected) this.selectStore(selected);
        },
        markNoStore() {
            if (this.hasNoStore) {
                this.primaryStoreId = '';
                this.storeSearch = '';
                this.storeCode = '-';
                this.storeName = '-';
            } else {
                this.storeCode = '';
                this.storeName = '';
            }
        }
     }"
>
    <form method="POST" action="{{ route('tickets.update', $ticket) }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="store-search" class="block text-xs font-medium text-slate-700 mb-1">Cari Master Store berdasarkan kode atau nama</label>
                <div class="relative mb-2">
                    <input id="store-search" type="search" x-model="storeSearch" @input="searchStore()" @change="selectStoreByLabel()" @focus="storeResultsOpen = true" @click.outside="storeResultsOpen = false" :disabled="hasNoStore"
                           placeholder="Contoh: CX2I atau nama lokasi..." autocomplete="off"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100">
                    <div x-cloak x-show="storeResultsOpen && !hasNoStore && storeSearch.trim().length >= 2" class="absolute z-20 mt-1 max-h-64 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white py-1 shadow-lg">
                        <template x-for="store in filteredStores" :key="store.id">
                            <button type="button" @mousedown.prevent="selectStore(store)" class="block w-full px-3 py-2 text-left text-sm hover:bg-blue-50">
                                <span class="font-mono font-semibold text-[#182B72]" x-text="store.code"></span>
                                <span class="ml-2 text-slate-700" x-text="store.name"></span>
                            </button>
                        </template>
                        <p x-show="filteredStores.length === 0" class="px-3 py-2 text-sm text-slate-500">Store tidak ditemukan di master customer ini.</p>
                    </div>
                    <p class="mt-1 text-[11px] text-slate-500">Ketik minimal 2 karakter untuk mencari.</p>
                </div>
                <select name="primary_store_id" x-model="primaryStoreId" :disabled="hasNoStore"
                        class="hidden">
                    <option value="">-- Pilih Master Store --</option>
                    @foreach ($stores as $store)
                        <option value="{{ $store->id }}">{{ $store->store_code }} — {{ $store->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end pb-2">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="hidden" name="has_no_store" value="0">
                    <input type="checkbox" name="has_no_store" value="1" x-model="hasNoStore" @change="markNoStore()" class="rounded border-slate-300 text-[#182B72]">
                    <span>Tandai tidak memiliki informasi store (-)</span>
                </label>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kode Store</label>
                <input type="text" name="detected_store_code" x-model="storeCode" :readonly="hasNoStore"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono uppercase">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700 mb-1">Nama Store Tampil</label>
                <input type="text" name="store_display_name" x-model="storeName" :readonly="hasNoStore"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Kategori Masalah</label>
                <select name="category_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="">-- Belum Dikategorikan --</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $ticket->category_id) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Status Validasi</label>
                <select name="validation_status" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="valid" @selected(old('validation_status', $ticket->validation_status) === 'valid')>Valid</option>
                    <option value="needs_validation" @selected(old('validation_status', $ticket->validation_status) === 'needs_validation')>Perlu Validasi</option>
                </select>
            </div>
            <div class="flex items-end pb-2">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="hidden" name="is_sla_eligible" value="0">
                    <input type="checkbox" name="is_sla_eligible" value="1" @checked(old('is_sla_eligible', $ticket->is_sla_eligible)) class="rounded border-slate-300 text-[#182B72]">
                    <span>Hitung dalam SLA</span>
                </label>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Waktu Mulai</label>
                <input type="text" name="started_at" value="{{ old('started_at', $ticket->started_at->format('Y-m-d H:i:s')) }}" required
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Waktu Selesai</label>
                <input type="text" name="finished_at" value="{{ old('finished_at', $ticket->finished_at?->format('Y-m-d H:i:s')) }}"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Durasi (menit)</label>
                <input type="number" name="duration_minutes" min="0" value="{{ old('duration_minutes', $ticket->duration_minutes) }}" required
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
            </div>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Deskripsi Masalah</label>
            <textarea name="problem_summary" rows="2" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('problem_summary', $ticket->problem_summary) }}</textarea>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Penyelesaian</label>
            <textarea name="solution_summary" rows="2" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('solution_summary', $ticket->solution_summary) }}</textarea>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Catatan Validasi (opsional)</label>
            <input type="text" name="validation_notes" value="{{ old('validation_notes', $ticket->validation_notes) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div class="pt-3 flex items-center gap-3">
            <button type="submit" class="px-5 py-2 rounded-xl bg-[#182B72] hover:bg-[#0787A5] btn-primary text-white text-sm font-semibold cursor-pointer">
                Simpan Perubahan
            </button>
            <a href="{{ route('tickets.show', $ticket) }}" class="px-4 py-2 rounded-xl border border-slate-300 text-sm text-slate-700 hover:bg-slate-50">
                Batal
            </a>
        </div>
    </form>
</div>
@endsection

