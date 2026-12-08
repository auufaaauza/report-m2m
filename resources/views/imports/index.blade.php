@extends('layouts.app')

@section('title', 'Import PDF Laporan')
@section('header', 'Upload & Riwayat Import PDF SLA')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Upload PDF Form -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6" x-data="{ submitting: false, fileName: '' }">
        <h2 class="text-base font-semibold text-slate-900">Upload Laporan PDF Bulanan</h2>
        <p class="mt-1 text-xs text-slate-500">
            Sistem mengekstrak customer, periode, nomor tiket, durasi, mencocokkan kode store, dan menyiapkan preview validasi sebelum disimpan permanen.
        </p>

        <form method="POST" action="{{ route('imports.upload') }}" enctype="multipart/form-data" @submit="submitting = true" class="mt-5 space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1.5">File Laporan SLA (PDF, maks. 20 MB)</label>
                <label class="flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-slate-50/70 p-6 text-center cursor-pointer hover:border-[#0787A5] hover:bg-blue-50/30 transition">
                    <svg class="w-8 h-8 text-[#0787A5] mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                    </svg>
                    <span class="text-sm font-medium text-slate-700" x-text="fileName || 'Pilih file PDF dari komputer'"></span>
                    <span class="mt-1 text-xs text-slate-400">Contoh: 6637000001_2026-11-01 MAP.pdf</span>
                    <input
                        type="file"
                        name="pdf_file"
                        accept="application/pdf,.pdf"
                        required
                        @change="fileName = $event.target.files[0]?.name || ''"
                        class="hidden"
                    >
                </label>
            </div>

            <div>
                <label for="customer_id" class="block text-xs font-medium text-slate-700 mb-1">Override Customer (Opsional)</label>
                <select id="customer_id" name="customer_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Deteksi otomatis dari Customer ID di PDF</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}">{{ $customer->customer_code }} — {{ $customer->name }} ({{ $customer->short_name }})</option>
                    @endforeach
                </select>
            </div>

            <button
                type="submit"
                :disabled="submitting"
                class="w-full py-2.5 px-4 rounded-xl bg-[#182B72] hover:bg-[#0787A5] btn-primary disabled:opacity-60 text-white text-sm font-semibold transition flex items-center justify-center gap-2 cursor-pointer"
            >
                <svg x-show="submitting" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24" style="display: none;">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span x-text="submitting ? 'Sedang mengekstrak PDF...' : 'Proses & Preview Data'"></span>
            </button>
        </form>
    </div>

    <!-- Import History -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm">
        <div class="p-5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-base font-semibold text-slate-900">Riwayat Import PDF</h2>
            <span class="text-xs text-slate-500">Total {{ $histories->total() }} riwayat</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">File PDF</th>
                        <th class="px-4 py-3 text-left font-semibold">Customer & Periode</th>
                        <th class="px-4 py-3 text-center font-semibold">Tiket</th>
                        <th class="px-4 py-3 text-left font-semibold">Status</th>
                        <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($histories as $history)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3.5">
                                <div class="font-medium text-slate-900 truncate max-w-[210px]" title="{{ $history->original_filename }}">
                                    {{ $history->original_filename }}
                                </div>
                                <div class="text-xs text-slate-400">
                                    {{ $history->pdf_pages }} hal &middot; oleh {{ $history->uploader?->name ?? '-' }} &middot; {{ $history->created_at->format('d M Y H:i') }}
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-medium text-slate-800">{{ $history->customer?->short_name ?? 'Belum teridentifikasi' }}</div>
                                <div class="text-xs text-slate-500">
                                    {{ $history->monthlyReport?->period_label ?? ($history->preview_payload['metadata']['period_label'] ?? '-') }}
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <div class="font-semibold text-slate-900">{{ $history->extracted_count }}</div>
                                <div class="text-[11px] text-slate-500">
                                    <span class="text-emerald-600">{{ $history->valid_count }}V</span> /
                                    <span class="text-amber-600">{{ $history->needs_validation_count }}P</span> /
                                    <span class="text-rose-600">{{ $history->duplicate_count }}D</span>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                @if ($history->status === 'committed')
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">Tersimpan</span>
                                @elseif ($history->status === 'preview')
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700">Menunggu Validasi</span>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600">{{ ucfirst($history->status) }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                @if ($history->status === 'preview')
                                    <a href="{{ route('imports.preview', $history) }}" class="text-xs font-semibold text-[#0787A5] hover:underline">Lanjut Preview</a>
                                @elseif ($history->monthlyReport)
                                    <a href="{{ route('reports.index', ['customer_id' => $history->customer_id, 'month' => $history->monthlyReport->period_month, 'year' => $history->monthlyReport->period_year]) }}" class="text-xs font-semibold text-[#182B72] hover:underline">Lihat Laporan</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                                Belum ada riwayat import PDF. Mulai dengan mengunggah file PDF di panel sebelah kiri.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-200">
            {{ $histories->links() }}
        </div>
    </div>
</div>
@endsection

