@extends('layouts.app')

@section('title', 'Laporan Bulanan')
@section('header', 'Laporan Performa Bulanan — ' . ($analysis['customer']?->name ?? 'Semua Customer'))

@section('content')
@php
    $filters = $analysis['filters'];
    $kpi = $analysis['kpi'];
    $consistency = $analysis['consistency'];
    $customer = $analysis['customer'];
@endphp

<div class="space-y-6" x-data="{ tab: 'ringkasan' }">
    <!-- Filter & Export Bar -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 flex-1">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Customer</label>
                <select name="customer_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($options['customers'] as $cust)
                        <option value="{{ $cust->id }}" @selected($filters['customer_id'] === $cust->id)>{{ $cust->customer_code }} — {{ $cust->short_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Bulan</label>
                <select name="month" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($options['months'] as $mNum => $mLabel)
                        <option value="{{ $mNum }}" @selected($filters['month'] === $mNum)>{{ $mLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Tahun</label>
                <select name="year" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($options['years'] as $y)
                        <option value="{{ $y }}" @selected($filters['year'] === $y)>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full py-2 px-4 rounded-xl bg-[#182B72] hover:bg-[#0787A5] btn-primary text-white text-sm font-semibold cursor-pointer">
                    Tampilkan di Web
                </button>
            </div>
        </form>

        @if ($customer)
            <a href="{{ route('reports.export', ['customer_id' => $customer->id, 'month' => $filters['month'], 'year' => $filters['year']]) }}"
               class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-[#182B72] hover:bg-[#0787A5] btn-primary text-white text-sm font-semibold transition shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Unduh Excel (.xlsx)
            </a>
        @endif
    </div>

    <!-- Sheet Tabs (Mirroring Workbook Worksheets) -->
    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-2">
        <button type="button" @click="tab = 'ringkasan'"
                :class="tab === 'ringkasan' ? 'bg-[#182B72] text-white' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50'"
                class="px-4 py-2 rounded-xl text-sm font-semibold cursor-pointer">
            1. Ringkasan
        </button>
        <button type="button" @click="tab = 'analisis'"
                :class="tab === 'analisis' ? 'bg-[#182B72] text-white' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50'"
                class="px-4 py-2 rounded-xl text-sm font-semibold cursor-pointer">
            2. Analisis
        </button>
        <button type="button" @click="tab = 'detail'"
                :class="tab === 'detail' ? 'bg-[#182B72] text-white' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50'"
                class="px-4 py-2 rounded-xl text-sm font-semibold cursor-pointer">
            3. Detail Tiket ({{ $analysis['tickets']->count() }})
        </button>
        <button type="button" @click="tab = 'master'"
                :class="tab === 'master' ? 'bg-[#182B72] text-white' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50'"
                class="px-4 py-2 rounded-xl text-sm font-semibold cursor-pointer">
            4. {{ $customer?->master_sheet_name ?? 'Master Store' }} ({{ $masterStores->count() }})
        </button>
    </div>

    <!-- TAB 1: RINGKASAN -->
    <div x-show="tab === 'ringkasan'" class="space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 border-b border-slate-200 pb-4">
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-[#0787A5]">PT. Netciti Persada</div>
                    <h2 class="text-xl font-bold text-[#182B72] mt-1">LAPORAN PERFORMA LAYANAN</h2>
                    <div class="mt-2 text-sm text-slate-700 space-y-0.5">
                        <div>Customer ID: <strong class="font-mono">{{ $customer?->customer_code ?? '-' }}</strong></div>
                        <div>Customer: <strong>{{ $customer?->name ?? '-' }}</strong></div>
                        <div>Periode: <strong>1–{{ $filters['days_in_month'] }} {{ $filters['period_label'] }}</strong></div>
                    </div>
                </div>
                <div class="bg-slate-50 rounded-xl border border-slate-200 p-4 text-xs space-y-1 min-w-[240px]">
                    <div class="font-semibold text-slate-700">Ringkasan SLA & Baseline PDF</div>
                    <div>Tiket SLA Eligible: <strong>{{ $kpi['sla_eligible_tickets'] }}</strong> dari {{ $kpi['total_tickets'] }}</div>
                    <div>Durasi SLA Eligible: <strong>{{ number_format($kpi['sla_duration_minutes']) }} mnt</strong></div>
                    <div>SLA Performance (Eligible): <strong>{{ number_format($kpi['sla_performance_percent'], 2) }}%</strong></div>
                    @if ($analysis['monthly_report'])
                        <div class="pt-1 border-t border-slate-200 text-slate-500">
                            Info PDF Asli: {{ $analysis['monthly_report']->pdf_total_tickets ?? '-' }} tiket / {{ number_format((int) ($analysis['monthly_report']->pdf_total_duration_minutes ?? 0)) }} mnt
                        </div>
                    @endif
                </div>
            </div>

            <!-- 4 KPI Cards mirroring Excel Ringkasan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="rounded-xl bg-[#D9E2F3]/60 border border-blue-200 p-4 text-center">
                    <div class="text-[11px] font-bold uppercase text-[#182B72]">TOTAL TIKET</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($kpi['total_tickets']) }}</div>
                    <div class="mt-1 text-xs text-slate-600">Selama 1 Bulan</div>
                </div>
                <div class="rounded-xl bg-[#D9E2F3]/60 border border-blue-200 p-4 text-center">
                    <div class="text-[11px] font-bold uppercase text-[#182B72]">RATA-RATA TIKET / HARI</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($kpi['avg_tickets_per_day'], 1) }}</div>
                    <div class="mt-1 text-xs text-slate-600">Tiket/Hari Kalender</div>
                </div>
                <div class="rounded-xl bg-[#D9E2F3]/60 border border-blue-200 p-4 text-center">
                    <div class="text-[11px] font-bold uppercase text-[#182B72]">KATEGORI TERBANYAK</div>
                    <div class="mt-1 text-lg font-bold text-slate-900 truncate">{{ $kpi['top_category']['name'] }}</div>
                    <div class="mt-1 text-xs text-slate-600">{{ $kpi['top_category']['count'] }} tiket ({{ $kpi['top_category']['percent'] }}%)</div>
                </div>
                <div class="rounded-xl bg-[#D9E2F3]/60 border border-blue-200 p-4 text-center">
                    <div class="text-[11px] font-bold uppercase text-[#182B72]">STORE TERBANYAK</div>
                    <div class="mt-1 text-sm font-bold text-slate-900 truncate" title="{{ $kpi['top_store']['name'] }}">{{ $kpi['top_store']['name'] }}</div>
                    <div class="mt-1 text-xs text-slate-600">{{ $kpi['top_store']['count'] }} Tiket</div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 2: ANALISIS -->
    <div x-show="tab === 'analisis'" style="display: none;" class="space-y-6">
        <!-- Consistency Box -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-sm font-semibold text-slate-900 mb-3">Pengecekan Konsistensi Data (Single Source of Truth)</h3>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                <div class="p-3 rounded-xl border {{ $consistency['category_ok'] ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' }}">
                    Total Kategori: <strong>{{ $consistency['category_sum'] }}</strong> ({{ $consistency['category_ok'] ? 'OK' : 'Periksa' }})
                </div>
                <div class="p-3 rounded-xl border {{ $consistency['weekly_ok'] ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' }}">
                    Total Mingguan: <strong>{{ $consistency['weekly_sum'] }}</strong> ({{ $consistency['weekly_ok'] ? 'OK' : 'Periksa' }})
                </div>
                <div class="p-3 rounded-xl border {{ $consistency['store_ok'] ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' }}">
                    Total Store: <strong>{{ $consistency['store_sum'] }}</strong> ({{ $consistency['store_ok'] ? 'OK' : 'Periksa' }})
                </div>
                <div class="p-3 rounded-xl border {{ $consistency['daily_ok'] ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' }}">
                    Total Harian: <strong>{{ $consistency['daily_sum'] }}</strong> ({{ $consistency['daily_ok'] ? 'OK' : 'Periksa' }})
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- 1. Kategori -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3 bg-[#182B72] text-white text-sm font-semibold">1. Tiket per Kategori</div>
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Kategori</th>
                            <th class="px-4 py-2.5 text-right">Jumlah Tiket</th>
                            <th class="px-4 py-2.5 text-right">% dari Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($analysis['categories'] as $cat)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-slate-800">{{ $cat['name'] }}</td>
                                <td class="px-4 py-2.5 text-right font-mono">{{ $cat['count'] }}</td>
                                <td class="px-4 py-2.5 text-right font-mono">{{ $cat['percent'] }}%</td>
                            </tr>
                        @endforeach
                        <tr class="bg-[#D9E2F3]/50 font-bold">
                            <td class="px-4 py-2.5">Total</td>
                            <td class="px-4 py-2.5 text-right font-mono">{{ $consistency['category_sum'] }}</td>
                            <td class="px-4 py-2.5 text-right font-mono">100.0%</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- 2. Mingguan -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3 bg-[#182B72] text-white text-sm font-semibold">2. Tiket per Minggu</div>
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Minggu</th>
                            <th class="px-4 py-2.5 text-right">Tiket</th>
                            <th class="px-4 py-2.5 text-right">%</th>
                            <th class="px-4 py-2.5 text-right">Hari</th>
                            <th class="px-4 py-2.5 text-right">Rata/Hari</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($analysis['weeks'] as $w)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-slate-800">{{ $w['label'] }}</td>
                                <td class="px-4 py-2.5 text-right font-mono">{{ $w['count'] }}</td>
                                <td class="px-4 py-2.5 text-right font-mono">{{ $w['percent'] }}%</td>
                                <td class="px-4 py-2.5 text-right font-mono">{{ $w['days'] }}</td>
                                <td class="px-4 py-2.5 text-right font-mono">{{ number_format($w['avg_per_day'], 2) }}</td>
                            </tr>
                        @endforeach
                        <tr class="bg-[#D9E2F3]/50 font-bold">
                            <td class="px-4 py-2.5">Total</td>
                            <td class="px-4 py-2.5 text-right font-mono">{{ $consistency['weekly_sum'] }}</td>
                            <td class="px-4 py-2.5 text-right font-mono">100.0%</td>
                            <td class="px-4 py-2.5 text-right font-mono">{{ $filters['days_in_month'] }}</td>
                            <td class="px-4 py-2.5 text-right font-mono">{{ number_format($kpi['avg_tickets_per_day'], 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- 3. Minggu x Kategori -->
            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
                <div class="px-5 py-3 bg-[#182B72] text-white text-sm font-semibold">3. Tiket per Minggu menurut Kategori</div>
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Minggu</th>
                            @foreach ($analysis['categories'] as $cat)
                                <th class="px-4 py-2.5 text-right">{{ $cat['name'] }}</th>
                            @endforeach
                            <th class="px-4 py-2.5 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($analysis['weeks'] as $w)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-slate-800">{{ $w['label'] }}</td>
                                @foreach ($analysis['categories'] as $cat)
                                    <td class="px-4 py-2.5 text-right font-mono">{{ $w['by_category'][$cat['name']] ?? 0 }}</td>
                                @endforeach
                                <td class="px-4 py-2.5 text-right font-mono font-bold">{{ $w['count'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- 4. Store -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3 bg-[#182B72] text-white text-sm font-semibold">4. Tiket per Store</div>
                <div class="max-h-96 overflow-y-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 uppercase text-slate-600 sticky top-0">
                            <tr>
                                <th class="px-4 py-2.5 text-left">Kode</th>
                                <th class="px-4 py-2.5 text-left">Nama Store</th>
                                <th class="px-4 py-2.5 text-right">Tiket</th>
                                <th class="px-4 py-2.5 text-right">%</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($analysis['stores_all'] as $st)
                                <tr>
                                    <td class="px-4 py-2 font-mono font-semibold">{{ $st['code'] }}</td>
                                    <td class="px-4 py-2">{{ $st['name'] }}</td>
                                    <td class="px-4 py-2 text-right font-mono">{{ $st['count'] }}</td>
                                    <td class="px-4 py-2 text-right font-mono">{{ $st['percent'] }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 5. Harian -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3 bg-[#182B72] text-white text-sm font-semibold">5. Tiket per Hari</div>
                <div class="max-h-96 overflow-y-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 uppercase text-slate-600 sticky top-0">
                            <tr>
                                <th class="px-4 py-2.5 text-left">Tanggal</th>
                                <th class="px-4 py-2.5 text-right">Jumlah Tiket</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($analysis['daily'] as $day)
                                <tr>
                                    <td class="px-4 py-2">{{ $day['label'] }}</td>
                                    <td class="px-4 py-2 text-right font-mono">{{ $day['count'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 3: DETAIL TIKET -->
    <div x-show="tab === 'detail'" style="display: none;" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-xs">
            <thead class="bg-[#182B72] text-white uppercase">
                <tr>
                    <th class="px-3 py-3 text-left">No</th>
                    <th class="px-3 py-3 text-left">No Tiket</th>
                    <th class="px-3 py-3 text-left">Tanggal Mulai</th>
                    <th class="px-3 py-3 text-left">Kode Store</th>
                    <th class="px-3 py-3 text-left">Store</th>
                    <th class="px-3 py-3 text-left">Serial Number Modem</th>
                    <th class="px-3 py-3 text-left">IMEI</th>
                    <th class="px-3 py-3 text-left">MAC Address</th>
                    <th class="px-3 py-3 text-left">Masalah</th>
                    <th class="px-3 py-3 text-left">Penyelesaian</th>
                    <th class="px-3 py-3 text-left">Kategori</th>
                    <th class="px-3 py-3 text-left">Minggu</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($analysis['tickets'] as $idx => $t)
                    @php
                        $weekLabel = '-';
                        $dayNum = (int) $t->started_at->day;
                        foreach ($analysis['weeks'] as $wk) {
                            if ($dayNum >= $wk['start_day'] && $dayNum <= $wk['end_day']) {
                                $weekLabel = $wk['label'];
                                break;
                            }
                        }
                    @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="px-3 py-2.5">{{ $idx + 1 }}</td>
                        <td class="px-3 py-2.5 font-mono">
                            <a href="{{ route('tickets.show', $t) }}" class="text-[#0787A5] hover:underline">{{ $t->ticket_number }}</a>
                        </td>
                        <td class="px-3 py-2.5 whitespace-nowrap">{{ $t->started_at->format('d-M-Y') }}</td>
                        <td class="px-3 py-2.5 font-mono">{{ $t->has_no_store ? '-' : ($t->detected_store_code ?: '-') }}</td>
                        <td class="px-3 py-2.5">{{ $t->has_no_store ? '-' : ($t->store_display_name ?: '-') }}</td>
                        <td class="px-3 py-2.5 font-mono">{{ $t->primaryStore?->serial_number_modem ?? '-' }}</td>
                        <td class="px-3 py-2.5 font-mono">{{ $t->primaryStore?->imei ?? '-' }}</td>
                        <td class="px-3 py-2.5 font-mono">{{ $t->primaryStore?->mac_address ?? '-' }}</td>
                        <td class="px-3 py-2.5 max-w-[240px]">{{ $t->problem_summary }}</td>
                        <td class="px-3 py-2.5 max-w-[240px]">{{ $t->solution_summary }}</td>
                        <td class="px-3 py-2.5 whitespace-nowrap">{{ $t->category?->name ?? 'Belum Dikategorikan' }}</td>
                        <td class="px-3 py-2.5 whitespace-nowrap">{{ $weekLabel }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" class="px-4 py-8 text-center text-slate-500">Belum ada tiket pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- TAB 4: MASTER STORE -->
    <div x-show="tab === 'master'" style="display: none;" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-xs">
            <thead class="bg-[#17375E] text-white uppercase">
                <tr>
                    <th class="px-4 py-3 text-left">NO</th>
                    <th class="px-4 py-3 text-left">CUSTOMER</th>
                    <th class="px-4 py-3 text-left">KODE</th>
                    <th class="px-4 py-3 text-left">LOKASI SITE</th>
                    <th class="px-4 py-3 text-left">SERIAL NUMBER MODEM</th>
                    <th class="px-4 py-3 text-left">IMEI</th>
                    <th class="px-4 py-3 text-left">MAC ADDRESS</th>
                    <th class="px-4 py-3 text-left">KUOTA/BULAN</th>
                    <th class="px-4 py-3 text-left">KETERANGAN</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($masterStores as $idx => $st)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2.5">{{ $idx + 1 }}</td>
                        <td class="px-4 py-2.5 font-semibold">{{ $customer?->short_name }}</td>
                        <td class="px-4 py-2.5 font-mono font-semibold">{{ $st->store_code }}{{ $st->alias_codes ? ' = ' . $st->alias_codes : '' }}</td>
                        <td class="px-4 py-2.5">{{ $st->name }}</td>
                        <td class="px-4 py-2.5 font-mono">{{ $st->serial_number_modem ?? '-' }}</td>
                        <td class="px-4 py-2.5 font-mono">{{ $st->imei ?? '-' }}</td>
                        <td class="px-4 py-2.5 font-mono">{{ $st->mac_address ?? '-' }}</td>
                        <td class="px-4 py-2.5">{{ $st->monthly_quota ?? '-' }}</td>
                        <td class="px-4 py-2.5">{{ $st->notes ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-8 text-center text-slate-500">Belum ada data master store.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

