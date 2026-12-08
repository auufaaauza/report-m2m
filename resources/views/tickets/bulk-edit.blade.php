@extends('layouts.app')

@section('title', 'Edit Banyak Tiket')
@section('header', 'Edit Banyak Tiket')

@section('content')
<form method="POST" action="{{ route('tickets.bulk-update') }}" class="space-y-4">
    @csrf
    @method('PUT')

    @if ($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
            Periksa kembali isian tiket. {{ $errors->first() }}
        </div>
    @endif

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div>
            <p class="font-semibold text-slate-900">{{ $tickets->count() }} tiket dipilih</p>
            <p class="text-xs text-slate-500">Perubahan disimpan bersama dalam satu transaksi.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('tickets.index') }}" class="rounded-xl border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-xl bg-[#182B72] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0787A5] btn-primary">Simpan Semua Perubahan</button>
        </div>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-[1500px] divide-y divide-slate-200 text-xs">
            <thead class="bg-[#182B72] text-left uppercase text-white">
                <tr>
                    <th class="px-3 py-3">Tiket / Customer</th>
                    <th class="px-3 py-3">Tanggal & Durasi</th>
                    <th class="px-3 py-3">Store</th>
                    <th class="px-3 py-3">Masalah & Penyelesaian</th>
                    <th class="px-3 py-3">Kategori</th>
                    <th class="px-3 py-3">SLA & Validasi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($tickets as $ticket)
                    <tr class="align-top hover:bg-slate-50/70">
                        <td class="space-y-1 px-3 py-3">
                            <input type="hidden" name="tickets[{{ $ticket->id }}][id]" value="{{ $ticket->id }}">
                            <div class="font-mono font-semibold text-slate-900">{{ $ticket->ticket_number }}</div>
                            <div class="text-slate-500">{{ $ticket->customer?->short_name ?? '-' }} · Hal. {{ $ticket->source_page }}</div>
                        </td>
                        <td class="min-w-48 space-y-2 px-3 py-3">
                            <label class="block text-slate-500">Mulai
                                <input type="datetime-local" name="tickets[{{ $ticket->id }}][started_at]" value="{{ $ticket->started_at?->format('Y-m-d\\TH:i') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-1.5 text-slate-800">
                            </label>
                            <label class="block text-slate-500">Selesai
                                <input type="datetime-local" name="tickets[{{ $ticket->id }}][finished_at]" value="{{ $ticket->finished_at?->format('Y-m-d\\TH:i') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-1.5 text-slate-800">
                            </label>
                            <label class="block text-slate-500">Durasi (menit)
                                <input type="number" min="0" name="tickets[{{ $ticket->id }}][duration_minutes]" value="{{ $ticket->duration_minutes }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-1.5 text-slate-800">
                            </label>
                        </td>
                        <td class="min-w-52 px-3 py-3">
                            <select name="tickets[{{ $ticket->id }}][primary_store_id]" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-slate-800">
                                <option value="">Tanpa Store</option>
                                @foreach ($storesByCustomer->get($ticket->customer_id, collect()) as $store)
                                    <option value="{{ $store->id }}" @selected((int) $ticket->primary_store_id === (int) $store->id)>{{ $store->store_code }} — {{ $store->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="min-w-72 space-y-2 px-3 py-3">
                            <label class="block text-slate-500">Masalah
                                <textarea name="tickets[{{ $ticket->id }}][problem_summary]" required rows="3" class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-1.5 text-slate-800">{{ $ticket->problem_summary }}</textarea>
                            </label>
                            <label class="block text-slate-500">Penyelesaian
                                <textarea name="tickets[{{ $ticket->id }}][solution_summary]" required rows="3" class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-1.5 text-slate-800">{{ $ticket->solution_summary }}</textarea>
                            </label>
                        </td>
                        <td class="min-w-44 px-3 py-3">
                            <select name="tickets[{{ $ticket->id }}][category_id]" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-slate-800">
                                <option value="">Belum dikategorikan</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected($ticket->category_id === $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="min-w-40 space-y-2 px-3 py-3">
                            <label class="block text-slate-500">Perhitungan SLA
                                <select name="tickets[{{ $ticket->id }}][is_sla_eligible]" class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-2 text-slate-800">
                                    <option value="1" @selected($ticket->is_sla_eligible)>Eligible</option>
                                    <option value="0" @selected(! $ticket->is_sla_eligible)>Non-SLA</option>
                                </select>
                            </label>
                            <label class="block text-slate-500">Status validasi
                                <select name="tickets[{{ $ticket->id }}][validation_status]" class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-2 text-slate-800">
                                    <option value="valid" @selected($ticket->validation_status === 'valid')>Valid</option>
                                    <option value="needs_validation" @selected($ticket->validation_status === 'needs_validation')>Perlu validasi</option>
                                </select>
                            </label>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="flex justify-end">
        <button type="submit" class="rounded-xl bg-[#182B72] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#0787A5] btn-primary">Simpan Semua Perubahan</button>
    </div>
</form>
@endsection
