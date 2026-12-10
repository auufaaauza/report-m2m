@extends('layouts.app')

@section('title', 'Detail Tiket ' . $ticket->ticket_number)
@section('header', 'Detail Tiket #' . $ticket->ticket_number)

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('tickets.index', request()->query()) }}" class="text-sm text-slate-600 hover:text-[#182B72]">&larr; Kembali ke hasil filter</a>
        <div class="flex items-center gap-2">
            <a href="{{ route('tickets.edit', $ticket) }}" class="px-4 py-2 rounded-xl bg-[#182B72] hover:bg-[#0787A5] btn-primary text-white text-xs font-semibold">Edit & Validasi Tiket</a>
            <form method="POST" action="{{ route('tickets.destroy', $ticket) }}" onsubmit="return confirm('Hapus tiket ini secara permanen?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-4 py-2 rounded-xl border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-semibold cursor-pointer">Hapus</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Processed Data -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
            <h2 class="text-base font-semibold text-slate-900 border-b border-slate-100 pb-3">Data Terolah (Database)</h2>
            <dl class="grid grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="text-xs text-slate-500">Customer</dt>
                    <dd class="font-medium text-slate-900">{{ $ticket->customer?->name }} ({{ $ticket->customer?->customer_code }})</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Laporan Bulanan</dt>
                    <dd class="font-medium text-slate-900">{{ $ticket->monthlyReport?->period_label ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Waktu Mulai</dt>
                    <dd class="font-mono text-slate-900">{{ $ticket->started_at->format('d M Y H:i:s') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Waktu Selesai & Durasi</dt>
                    <dd class="font-mono text-slate-900">{{ $ticket->finished_at?->format('d M Y H:i:s') ?? '-' }} ({{ number_format($ticket->duration_minutes) }} mnt)</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Kode & Nama Store</dt>
                    <dd class="font-medium text-slate-900">
                        {{ $ticket->has_no_store ? 'Tanpa Store (-)' : $ticket->store_display_name }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Kategori & Status SLA</dt>
                    <dd class="flex flex-wrap items-center gap-2 mt-0.5">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-800">{{ $ticket->category?->name ?? 'Belum Dikategorikan' }}</span>
                        <span class="px-2 py-0.5 rounded text-xs font-semibold {{ $ticket->is_sla_eligible ? 'bg-blue-50 text-[#0787A5]' : 'bg-slate-100 text-slate-500' }}">
                            {{ $ticket->is_sla_eligible ? 'SLA Eligible' : 'Non-SLA' }}
                        </span>
                    </dd>
                </div>
                <div class="col-span-2">
                    <dt class="text-xs text-slate-500">Masalah (Ringkas)</dt>
                    <dd class="mt-1 p-3 rounded-xl bg-slate-50 text-slate-800 text-xs">{{ $ticket->problem_summary }}</dd>
                </div>
                <div class="col-span-2">
                    <dt class="text-xs text-slate-500">Penyelesaian (Ringkas)</dt>
                    <dd class="mt-1 p-3 rounded-xl bg-slate-50 text-slate-800 text-xs">{{ $ticket->solution_summary }}</dd>
                </div>
            </dl>
        </div>

        <!-- Raw PDF Data for Audit -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-base font-semibold text-slate-900">Audit Teks Asli PDF</h2>
                <span class="text-xs font-mono text-slate-500">Halaman Sumber: {{ $ticket->source_page }}</span>
            </div>

            <div class="space-y-3 text-xs">
                <div>
                    <div class="font-semibold text-slate-600 mb-1">Problem (Raw PDF):</div>
                    <pre class="p-3 rounded-xl bg-slate-50 border border-slate-200 whitespace-pre-wrap font-sans text-slate-800">{{ $ticket->raw_problem ?: '-' }}</pre>
                </div>
                <div>
                    <div class="font-semibold text-slate-600 mb-1">Reason (Raw PDF):</div>
                    <pre class="p-3 rounded-xl bg-slate-50 border border-slate-200 whitespace-pre-wrap font-sans text-slate-800">{{ $ticket->raw_reason ?: '-' }}</pre>
                </div>
                <div>
                    <div class="font-semibold text-slate-600 mb-1">Solution (Raw PDF):</div>
                    <pre class="p-3 rounded-xl bg-slate-50 border border-slate-200 whitespace-pre-wrap font-sans text-slate-800">{{ $ticket->raw_solution ?: '-' }}</pre>
                </div>
                <div>
                    <div class="font-semibold text-slate-600 mb-1">Full Raw Block:</div>
                    <pre class="p-3 rounded-xl bg-slate-900 text-slate-100 whitespace-pre-wrap font-mono text-[11px]">{{ $ticket->raw_text ?: '-' }}</pre>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

