@extends('layouts.app')

@section('title', 'Data Tiket')
@section('header', 'Data Tiket Gangguan & Aktivitas')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm">
    <form method="GET" action="{{ route('tickets.index') }}" class="p-5 border-b border-slate-200 space-y-4">
        <div>
            <h2 class="text-sm font-semibold text-slate-900">Filter tiket</h2>
            <p class="mt-1 text-xs text-slate-500">Cari tiket, pilih cakupan, lalu atur tanggal dan urutannya.</p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
            <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Nomor tiket, store, atau ringkasan masalah"
                   aria-label="Cari tiket berdasarkan nomor, store, atau masalah" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm xl:col-span-2">

            <select name="category_id" aria-label="Filter kategori" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua kategori</option>
                <option value="uncategorized" @selected($filters['category_id'] === 'uncategorized')>Belum dikategorikan</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected($filters['category_id'] === $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>

            <select name="sla" aria-label="Filter status SLA" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua tiket (SLA apa pun)</option>
                <option value="eligible" @selected($filters['sla'] === 'eligible')>Masuk SLA</option>
                <option value="non_sla" @selected($filters['sla'] === 'non_sla')>Di luar SLA</option>
            </select>

            <label class="text-xs font-medium text-slate-600">Tanggal mulai dari
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-normal">
            </label>
            <label class="text-xs font-medium text-slate-600">Tanggal mulai sampai
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-normal">
            </label>

            <select name="sort_choice" aria-label="Urutkan tiket" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <option value="duration_desc" @selected($filters['sort_choice'] === 'duration_desc')>Durasi gangguan: terlama dulu</option>
                <option value="duration_asc" @selected($filters['sort_choice'] === 'duration_asc')>Durasi gangguan: tercepat dulu</option>
                <option value="started_at_desc" @selected($filters['sort_choice'] === 'started_at_desc')>Tanggal mulai: terbaru dulu</option>
                <option value="started_at_asc" @selected($filters['sort_choice'] === 'started_at_asc')>Tanggal mulai: terlama dulu</option>
                <option value="ticket_number_asc" @selected($filters['sort_choice'] === 'ticket_number_asc')>Nomor tiket: urut naik</option>
            </select>
        </div>

        <details class="rounded-xl border border-slate-200 px-4 py-3" @if ($filters['reason'] !== '' || $filters['customer_id'] !== null || $filters['store_id'] !== null || $filters['validation_status'] !== null) open @endif>
            <summary class="cursor-pointer text-sm font-medium text-slate-700">Filter lainnya (opsional)</summary>
            <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
                <input type="text" name="reason" value="{{ $filters['reason'] }}" placeholder="Kata dalam alasan gangguan"
                       aria-label="Cari kata dalam alasan gangguan" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <select name="customer_id" aria-label="Filter pelanggan" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua pelanggan</option>
                    @foreach ($customers as $cust)
                        <option value="{{ $cust->id }}" @selected($filters['customer_id'] === $cust->id)>{{ $cust->short_name }} &mdash; {{ $cust->name }}</option>
                    @endforeach
                </select>
                <select name="store_id" aria-label="Filter store" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua store</option>
                    @foreach ($stores as $st)
                        <option value="{{ $st->id }}" @selected($filters['store_id'] === $st->id)>{{ $st->store_code }} &mdash; {{ $st->name }}</option>
                    @endforeach
                </select>
                <select name="validation_status" aria-label="Filter status pemeriksaan" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua status pemeriksaan</option>
                    <option value="valid" @selected($filters['validation_status'] === 'valid')>Sudah diperiksa</option>
                    <option value="needs_validation" @selected($filters['validation_status'] === 'needs_validation')>Perlu diperiksa</option>
                </select>
            </div>
        </details>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#182B72] hover:bg-[#0787A5] btn-primary text-white text-sm font-medium cursor-pointer">
                Terapkan filter
            </button>
            @if (array_filter(array_diff_key($filters, ['sort' => true, 'direction' => true, 'sort_choice' => true])))
                <span class="text-xs text-slate-500">{{ $tickets->total() }} tiket ditemukan.</span>
                <a href="{{ route('tickets.index') }}" class="text-[#0787A5] hover:underline text-sm font-medium">Reset filter</a>
            @endif
        </div>
    </form>

    <form id="bulkEditSelectionForm" method="POST" action="{{ route('tickets.bulk-edit') }}" class="px-5 py-3 border-b border-slate-200 flex items-center justify-between gap-3">
        @csrf
        <p class="text-xs text-slate-500">Pilih tiket pada halaman ini untuk mengedit beberapa baris sekaligus (maksimal 100 tiket).</p>
        <button type="submit" class="shrink-0 px-4 py-2 rounded-xl bg-[#182B72] hover:bg-[#0787A5] btn-primary text-white text-sm font-medium disabled:opacity-50 cursor-pointer" onclick="return document.querySelectorAll('.ticket-bulk-select:checked').length > 0 || (alert('Pilih setidaknya satu tiket.'), false)">
            Edit Pilihan
        </button>
    </form>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold"><input type="checkbox" aria-label="Pilih semua tiket pada halaman ini" onclick="document.querySelectorAll('.ticket-bulk-select').forEach((checkbox) => checkbox.checked = this.checked)"></th>
                    <th class="px-4 py-3 text-left font-semibold">
                        <a href="{{ route('tickets.index', array_merge(request()->except('sort_choice'), ['sort' => 'ticket_number', 'direction' => $filters['sort'] === 'ticket_number' && $filters['direction'] === 'asc' ? 'desc' : 'asc'])) }}" class="hover:text-[#182B72]">
                            No Tiket
                        </a>
                    </th>
                    <th class="px-4 py-3 text-left font-semibold">Customer</th>
                    <th class="px-4 py-3 text-left font-semibold">
                        <a href="{{ route('tickets.index', array_merge(request()->except('sort_choice'), ['sort' => 'started_at', 'direction' => $filters['sort'] === 'started_at' && $filters['direction'] === 'asc' ? 'desc' : 'asc'])) }}" class="hover:text-[#182B72]">
                            Tanggal Mulai
                        </a>
                    </th>
                    <th class="px-4 py-3 text-left font-semibold">Store</th>
                    <th class="px-4 py-3 text-left font-semibold">Masalah & Penyelesaian</th>
                    <th class="px-4 py-3 text-left font-semibold">Kategori & SLA</th>
                    <th class="px-4 py-3 text-right font-semibold">
                        <a href="{{ route('tickets.index', array_merge(request()->except('sort_choice'), ['sort' => 'duration_minutes', 'direction' => $filters['sort'] === 'duration_minutes' && $filters['direction'] === 'asc' ? 'desc' : 'asc'])) }}" class="hover:text-[#182B72]">
                            Durasi
                        </a>
                    </th>
                    <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($tickets as $ticket)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3"><input class="ticket-bulk-select rounded border-slate-300" type="checkbox" form="bulkEditSelectionForm" name="ticket_ids[]" value="{{ $ticket->id }}" aria-label="Pilih tiket {{ $ticket->ticket_number }}"></td>
                        <td class="px-4 py-3 font-mono font-semibold text-slate-900 whitespace-nowrap">
                            <a href="{{ route('tickets.show', array_merge(['ticket' => $ticket], request()->query())) }}" class="text-[#0787A5] hover:underline">{{ $ticket->ticket_number }}</a>
                            <span class="block text-[11px] font-sans font-normal text-slate-400">Hal. {{ $ticket->source_page }}</span>
                        </td>
                        <td class="px-4 py-3 text-xs font-semibold text-[#182B72]">{{ $ticket->customer?->short_name ?? '-' }}</td>
                        <td class="px-4 py-3 text-slate-700 whitespace-nowrap">
                            {{ $ticket->started_at->format('d M Y') }}
                            <span class="block text-[11px] text-slate-400">{{ $ticket->started_at->format('H:i:s') }}</span>
                        </td>
                        <td class="px-4 py-3 max-w-[200px]">
                            @if ($ticket->has_no_store)
                                <span class="inline-flex px-2 py-0.5 rounded-md text-xs bg-slate-100 text-slate-600">Tanpa Store (-)</span>
                            @else
                                <span class="font-mono text-xs font-semibold text-slate-900">{{ $ticket->detected_store_code }}</span>
                                <span class="block text-xs text-slate-600 truncate" title="{{ $ticket->store_display_name }}">{{ $ticket->store_display_name }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 max-w-[280px]">
                            <div class="text-xs text-slate-900 line-clamp-2">{{ $ticket->problem_summary }}</div>
                            <div class="text-[11px] text-slate-500 line-clamp-1 mt-0.5">{{ $ticket->solution_summary }}</div>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap space-y-1">
                            @if ($ticket->category)
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium text-white" style="background-color: {{ $ticket->category->color }}">
                                    {{ $ticket->category->name }}
                                </span>
                            @else
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">Belum Dikategorikan</span>
                            @endif
                            <div class="flex items-center gap-1">
                                @if ($ticket->is_sla_eligible)
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-[#0787A5]">SLA</span>
                                @else
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-medium bg-slate-100 text-slate-500">Non-SLA</span>
                                @endif
                                @if ($ticket->validation_status === 'needs_validation')
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-700">Validasi</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3 text-right font-mono text-slate-800 whitespace-nowrap">
                            {{ number_format($ticket->duration_minutes) }} mnt
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-2 text-xs">
                            <a href="{{ route('tickets.show', array_merge(['ticket' => $ticket], request()->query())) }}" class="text-slate-600 hover:underline">Detail</a>
                            <a href="{{ route('tickets.edit', $ticket) }}" class="text-[#0787A5] hover:underline font-medium">Edit</a>
                            <form method="POST" action="{{ route('tickets.destroy', $ticket) }}" class="inline" onsubmit="return confirm('Hapus tiket {{ $ticket->ticket_number }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-600 hover:underline cursor-pointer">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-10 text-center text-slate-500">
                            Belum ada data tiket yang sesuai filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="p-4 border-t border-slate-200">
        {{ $tickets->links() }}
    </div>
</div>
@endsection

